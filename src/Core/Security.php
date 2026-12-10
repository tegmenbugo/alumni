<?php
namespace App\Core;

use App\Middlewares\AuthMiddleware;

/**
 * Security (Canlı Ortam Güvenlik Katmanı)
 * Front controller (index.php) tarafından her istekte, rotalar çalışmadan ÖNCE çağrılır.
 *
 *   1. Güvenli oturum çerezi : HttpOnly, SameSite=Lax, HTTPS'te Secure, strict mode
 *   2. Güvenlik başlıkları   : nosniff, clickjacking koruması, Referrer-Policy, HSTS (HTTPS'te)
 *   3. CSRF koruması         : Web formları gizli token taşır; API isteklerinde Origin kontrol edilir
 *
 * ddd.md Kural 9.7 - 9.8 · Doç. Dr. Emre Akadal · YBSB3001 Web Programming - Hafta 13
 */
class Security
{
    public const CSRF_FIELD = '_csrf';

    /**
     * İstek HTTPS üzerinden mi geldi? Canlıda TLS'i Traefik sonlandırır ve uygulamaya
     * düz HTTP ile iletir; bu durumda X-Forwarded-Proto başlığına (yalnızca iç ağdaki
     * vekil sunucudan geliyorsa) güvenilir.
     */
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        $remote = $_SERVER['REMOTE_ADDR'] ?? '';
        $fromPrivateProxy = filter_var(
            $remote,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;

        return $fromPrivateProxy
            && strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    /**
     * İstek gövdesi (JSON API'leri için). Üst düzeyde dizi olarak gelen değerler boş metne çevrilir
     * ({"email":["a"]} eskiden 500 üretiyordu). Geçersiz JSON olduğu gibi döner; böylece mevcut
     * "geçersiz JSON" hata yanıtları değişmez.
     */
    public static function requestBody(): string
    {
        static $body = null;
        if ($body !== null) {
            return $body;
        }
        $raw = (string)file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (!is_array($data) || array_is_list($data)) {
            return $body = $raw;
        }
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = '';
            }
        }
        return $body = (string)json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Form ve sorgu parametrelerini normalleştirir: hiçbir form alanı dizi beklemediği için
     * dizi olarak gelen üst düzey değerler (?q[]=a, email[]=x) boş metne çevrilir.
     * Böylece trim()/strlen() gibi metin işlemleri TypeError (500) üretmez; CSRF ve dil
     * kontrolleri de bu değerleri okumadan önce çalışır.
     */
    public static function normalizeRequestInput(): void
    {
        foreach (['_GET', '_POST'] as $bag) {
            foreach ($GLOBALS[$bag] as $key => $value) {
                if (is_array($value)) {
                    $GLOBALS[$bag][$key] = '';
                }
            }
        }
        foreach ($_REQUEST as $key => $value) {
            if (is_array($value)) {
                $_REQUEST[$key] = '';
            }
        }
    }

    /**
     * Oturum çerezini güvenli ayarlarla yapılandırır ve oturumu başlatır.
     */
    public static function startSecureSession(): void
    {
        if (session_status() !== PHP_SESSION_NONE || PHP_SAPI === 'cli') {
            return;
        }

        // Healthcheck her 30 saniyede bir çağrılır; gereksiz oturum dosyası oluşturmasın
        if (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) === '/api/health') {
            return;
        }

        ini_set('session.use_strict_mode', '1');   // Uydurma oturum kimliklerini reddet
        ini_set('session.use_only_cookies', '1');  // Oturum kimliği URL'de taşınmaz
        ini_set('session.cookie_httponly', '1');   // JavaScript çereze erişemez (XSS ile çalınamaz)

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',                   // Başka sitelerden gelen POST isteklerinde çerez gönderilmez
        ]);

        session_start();
    }

    /**
     * Tarayıcı tarafı güvenlik başlıkları.
     */
    public static function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header_remove('X-Powered-By');

        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    // ---------------------------------------------------------------------
    // CSRF (Cross-Site Request Forgery) Koruması
    // ---------------------------------------------------------------------

    /**
     * Oturuma özel CSRF token'ı (yoksa üretir).
     */
    public static function csrfToken(): string
    {
        AuthMiddleware::startSession();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Formlara eklenecek gizli alan: <?= \App\Core\Security::csrfField() ?>
     */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="' . self::CSRF_FIELD . '" value="'
            . htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Durum değiştiren (POST/PUT/PATCH/DELETE) istekleri doğrular.
     *   - Web formları: gizli _csrf alanı oturumdaki token ile eşleşmeli.
     *   - /api/* uçları: JSON gövdesi ile çalışır; tarayıcıdan geliyorsa Origin başlığı
     *     sitenin kendi adresi olmalı (Postman / curl Origin göndermez ve etkilenmez).
     */
    public static function verifyCsrf(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        if (str_starts_with($path, '/api/')) {
            $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
            if ($origin !== '' && strcasecmp((string)parse_url($origin, PHP_URL_HOST), self::requestHost()) !== 0) {
                Response::json([
                    'error'   => 'Geçersiz Kaynak (403 Forbidden - Cross-Origin)',
                    'message' => 'Bu API başka bir web sitesinden çağrılamaz.'
                ], 403);
            }
            return;
        }

        $sent = $_POST[self::CSRF_FIELD] ?? '';
        $expected = $_SESSION['csrf_token'] ?? '';

        if (!is_string($sent) || $sent === '' || !is_string($expected) || $expected === ''
            || !hash_equals($expected, $sent)) {
            // 403: Apache tanımadığı 419 (Page Expired) kodunu 500'e çevirdiği için standart kod kullanılır
            http_response_code(403);
            View::render('errors/403', [
                'reason'       => __('Güvenlik doğrulaması (CSRF) başarısız oldu. Sayfa çok uzun süre açık kalmış veya form başka bir siteden gönderilmiş olabilir. Lütfen sayfayı yenileyip işlemi tekrar deneyiniz.'),
                'currentRole'  => AuthMiddleware::role(),
                'allowedRoles' => [],
            ]);
        }
    }

    private static function requestHost(): string
    {
        $host = (string)($_SERVER['HTTP_HOST'] ?? '');
        return strtolower((string)preg_replace('/:\d+$/', '', $host));
    }
}
