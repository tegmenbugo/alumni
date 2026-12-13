<?php
namespace App\Controllers;

use App\Models\User;
use App\Models\LoginAttempt;
use App\Models\RateLimit;
use App\Core\View;
use App\Core\Response;
use App\Middlewares\AuthMiddleware;
use App\Services\MailtrapService;
use App\Services\PasswordResetService;
use App\Services\EmailVerificationService;

/**
 * AuthController (Kimlik Doğrulama ve Kayıt Denetleyicisi)
 * ddd.md Bölüm 8 (Auth & RBAC) kurallarına uygun kullanıcı kaydı, giriş, çıkış
 * ve şifre sıfırlama (Web & REST API) işlemlerini yönetir.
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming - Hafta 09 & Hafta 12
 */
class AuthController
{
    // =========================================================================
    // KAYIT İŞLEMLERİ (REGISTRATION) - Hafta 09 Görev 2
    // =========================================================================

    /**
     * GET /register - Kayıt Ol (Register) sayfasını görüntüler.
     */
    public function showRegister(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        View::render('auth/register', [
            'errors'         => [],
            'old'            => [],
            'registeredUser' => null,
            'message'        => null,
        ]);
    }

    /**
     * POST /register - Web formundan gelen yeni kullanıcı kaydını işler.
     */
    public function register(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $input = $_POST;
        $errors = User::validateRegistration($input, true);

        if (!empty($errors)) {
            // Ayrıcalık yükseltme girişimi (admin/faculty) varsa 403, diğer validation hatalarında 422 dön
            $attemptedRole = trim($input['role'] ?? '');
            $statusCode = in_array($attemptedRole, ['admin', 'faculty'], true) ? 403 : 422;
            http_response_code($statusCode);

            View::render('auth/register', [
                'errors'         => $errors,
                'old'            => $input,
                'registeredUser' => null,
                'message'        => __('Kayıt tamamlanamadı. Lütfen formdaki hatalı alanları kontrol ediniz.'),
            ]);
            return;
        }

        // Hafta 14: IP başına kayıt sınırı (her kayıt e-posta gönderir)
        $clientIp = LoginAttempt::clientIp();
        $wait = RateLimit::retryAfter('register', $clientIp);
        if ($wait > 0) {
            http_response_code(429);
            header('Retry-After: ' . $wait);
            View::render('auth/register', [
                'errors'         => ['rate' => __('Bu bağlantıdan kısa sürede çok fazla hesap oluşturuldu. Lütfen {wait} sonra tekrar deneyin.', ['wait' => LoginAttempt::humanWait($wait)])],
                'old'            => $input,
                'registeredUser' => null,
                'message'        => __('Kayıt şu an tamamlanamıyor.'),
            ]);
            return;
        }

        $newUser = User::register($input);
        RateLimit::hit('register', $clientIp);

        // Mailtrap Dış Servisi üzerinden Hoş Geldiniz e-postası gönder
        // Hafta 14: hoş geldin e-postası doğrulama bağlantısını da içerir
        EmailVerificationService::send($newUser);

        // Oturum bilgisini güvenli şekilde kaydet (password_hash asla eklenmez)
        $_SESSION['user'] = [
            'id'     => $newUser['id'],
            'name'   => $newUser['name'],
            'email'  => $newUser['email'],
            'role'   => $newUser['role'],
            'status' => $newUser['status'],
        ];

        http_response_code(201);
        View::render('auth/register', [
            'errors'         => [],
            'old'            => [],
            'registeredUser' => $newUser,
            'message'        => __('Hoş geldiniz {name}! Hesabınız \'{role}\' rolüyle başarıyla oluşturuldu.', ['name' => $newUser['name'], 'role' => $newUser['role']]),
        ]);
    }

    /**
     * POST /api/auth/register - JSON REST API üzerinden kullanıcı kaydı (Postman / Swagger testleri için)
     */
    public function apiRegister(): void
    {
        $raw = \App\Core\Security::requestBody();
        if (trim($raw) === '') {
            Response::json([
                'error'   => 'Boş istek gövdesi (Empty request body)',
                'message' => 'Kayıt işlemi için JSON formatında veri gönderilmelidir.'
            ], 400);
            return;
        }

        $data = json_decode($raw, true);
        if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
            Response::json([
                'error'   => 'Geçersiz JSON sözdizimi',
                'message' => json_last_error_msg()
            ], 400);
            return;
        }

        $errors = User::validateRegistration($data, false);
        if (!empty($errors)) {
            $attemptedRole = trim($data['role'] ?? '');
            $statusCode = in_array($attemptedRole, ['admin', 'faculty'], true) ? 403 : 422;

            Response::json([
                'error'   => $statusCode === 403 ? 'Yetkisiz Rol Seçimi (Forbidden Role Escalation)' : 'Doğrulama Hatası (Validation Failed)',
                'message' => 'Kayıt verileri ddd.md Bölüm 8 yetkilendirme ve doğrulama kurallarına uymuyor.',
                'errors'  => $errors
            ], $statusCode);
            return;
        }

        $clientIp = LoginAttempt::clientIp();
        $wait = RateLimit::retryAfter('register', $clientIp);
        if ($wait > 0) {
            header('Retry-After: ' . $wait);
            Response::json([
                'error'       => 'Çok Fazla İstek (429 Too Many Requests)',
                'message'     => 'Bu IP adresinden kısa sürede çok fazla hesap oluşturuldu. ' . LoginAttempt::humanWait($wait) . ' sonra tekrar deneyiniz.',
                'retry_after' => $wait,
            ], 429);
            return;
        }

        $newUser = User::register($data);
        RateLimit::hit('register', $clientIp);
        $mailResult = EmailVerificationService::send($newUser) ?? MailtrapService::sendWelcomeEmail($newUser);

        Response::json([
            'message' => 'Kullanıcı kaydı başarıyla oluşturuldu.',
            'user'    => $newUser,
            'mail'    => $mailResult,
        ], 201);
    }

    // =========================================================================
    // GİRİŞ İŞLEMLERİ (LOGIN) - Hafta 09 Görev 3
    // =========================================================================

    /**
     * GET /login - Giriş Yap sayfasını görüntüler.
     */
    public function showLogin(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $success = null;
        if (!empty($_GET['logout'])) {
            $success = __('Oturumunuz başarıyla kapatıldı. Tekrar giriş yapabilirsiniz.');
        } elseif (!empty($_GET['reset'])) {
            $success = __('Parolanız başarıyla güncellendi. Yeni parolanızla giriş yapabilirsiniz.');
        } elseif (!empty($_GET['deleted'])) {
            $success = __('Hesabınız ve tüm verileriniz silindi.');
        } elseif (!empty($_GET['verified'])) {
            $success = __('E-posta adresiniz doğrulandı. Giriş yapabilirsiniz.');
        }

        View::render('auth/login', [
            'error'       => null,
            'success'     => $success,
            'old'         => [],
            'currentUser' => AuthMiddleware::user(),
        ]);
    }

    /**
     * POST /login - Web formundan gelen e-posta ve parola ile kullanıcı girişini işler.
     *
     * Kimlik Doğrulama Akışı:
     * 1. E-posta ve parolayı al
     * 2. User::authenticate() ile Bcrypt doğrulaması yap
     * 3. Hesap durumunu kontrol et (active, pending, suspended)
     * 4. Oturum bilgilerini $_SESSION['user'] içine yaz
     * 5. Redirect target varsa oraya, yoksa / adresine yönlendir
     */
    public function login(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $email    = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        // 1. Boşluk Kontrolü
        if ($email === '' || $password === '') {
            http_response_code(422);
            View::render('auth/login', [
                'error'   => __('E-posta ve parola alanları zorunludur.'),
                'success' => null,
                'old'     => ['email' => $email],
            ]);
            return;
        }

        // 2. Brute-Force Koruması (ddd.md Kural 9.7): çok fazla hatalı deneme varsa geçici kilit
        $clientIp = LoginAttempt::clientIp();
        $wait = LoginAttempt::lockoutSeconds($email, $clientIp);
        if ($wait > 0) {
            http_response_code(429);
            header('Retry-After: ' . $wait);
            View::render('auth/login', [
                'error'   => __('Çok fazla hatalı giriş denemesi yapıldı. Güvenliğiniz için giriş {wait} boyunca kilitlendi. Parolanızı hatırlamıyorsanız "Şifremi unuttum" bağlantısını kullanabilirsiniz.', ['wait' => LoginAttempt::humanWait($wait)]),
                'success' => null,
                'old'     => ['email' => $email],
            ]);
            return;
        }

        // 3. Kimlik Doğrulama (Bcrypt)
        $user = User::authenticate($email, $password);

        if (!$user) {
            LoginAttempt::recordFailure($email, $clientIp);
            http_response_code(401);
            View::render('auth/login', [
                'error'   => __('Geçersiz e-posta adresi veya parola. Lütfen bilgilerinizi kontrol ediniz.'),
                'success' => null,
                'old'     => ['email' => $email],
            ]);
            return;
        }

        // 3b. Hesap Durumu Kontrolü (ddd.md Bölüm 8.4 - Status Enforcement)
        $status = $user['status'] ?? 'active';
        if ($status === 'suspended') {
            http_response_code(403);
            View::render('auth/login', [
                'error'   => __('Hesabınız yönetici tarafından askıya alınmıştır (suspended). Destek için sistem yöneticisiyle iletişime geçiniz.'),
                'success' => null,
                'old'     => ['email' => $email],
            ]);
            return;
        }

        if ($status === 'pending') {
            http_response_code(403);
            View::render('auth/login', [
                'error'   => __('Hesabınız henüz onaylanmamıştır (pending). Lütfen e-posta doğrulamasını tamamlayınız veya yönetici onayını bekleyiniz.'),
                'success' => null,
                'old'     => ['email' => $email],
            ]);
            return;
        }

        // 4. Oturum Bilgilerini Kaydet (password_hash asla eklenmez)
        LoginAttempt::clear($email);
        // Hafta 14: mezuniyet yılı geçtiyse öğrenci hesabı girişte "mezun" olur (rol oturuma doğru yazılsın)
        if (User::syncGraduationRoles((int)$user['id']) > 0) {
            $user = User::find((int)$user['id']) ?? $user;
        }
        $_SESSION['user'] = [
            'id'     => (int)$user['id'],
            'name'   => $user['name'],
            'email'  => $user['email'],
            'role'   => $user['role'],
            'status' => $user['status'],
        ];

        // Oturum sabitleme saldırısına karşı Session ID yenile
        session_regenerate_id(true);

        // 5. Yönlendirme: form'dan gelen redirect_to veya kullanıcıya özel /dashboard
        $redirectTo = trim($_POST['redirect_to'] ?? '');
        if ($redirectTo === '' || str_starts_with($redirectTo, '//') || str_starts_with($redirectTo, 'http')) {
            $redirectTo = '/dashboard';
        }

        header('Location: ' . $redirectTo);
        exit;
    }

    // =========================================================================
    // ÇIKIŞ İŞLEMLERİ (LOGOUT) - Hafta 09 Görev 3
    // =========================================================================

    /**
     * GET /logout - Kullanıcı oturumunu sonlandırır ve ana sayfaya yönlendirir.
     */
    public function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // Oturum verilerini temizle
        unset($_SESSION['user']);
        $_SESSION = [];

        // Session çerezini sil
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }

        // Session'ı yok et
        session_destroy();

        // Kullanıcıya çıkış bilgilendirmesi ile login sayfasına yönlendir
        header('Location: /login?logout=1');
        exit;
    }

    // =========================================================================
    // REST API GİRİŞ / ÇIKIŞ (API LOGIN & LOGOUT) - Hafta 09
    // =========================================================================

    /**
     * POST /api/auth/login - JSON REST API üzerinden giriş (Postman / Swagger testleri için)
     */
    public function apiLogin(): void
    {
        $raw = \App\Core\Security::requestBody();
        if (trim($raw) === '') {
            Response::json([
                'error'   => 'Boş istek gövdesi (Empty request body)',
                'message' => 'Giriş işlemi için JSON formatında e-posta ve parola gönderilmelidir.'
            ], 400);
            return;
        }

        $data = json_decode($raw, true);
        if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
            Response::json([
                'error'   => 'Geçersiz JSON sözdizimi',
                'message' => json_last_error_msg()
            ], 400);
            return;
        }

        $email    = trim($data['email'] ?? '');
        $password = (string)($data['password'] ?? '');

        if ($email === '' || $password === '') {
            Response::json([
                'error'   => 'Eksik Kimlik Bilgisi (Missing Credentials)',
                'message' => 'E-posta (email) ve parola (password) alanları zorunludur.'
            ], 422);
            return;
        }

        // Brute-Force Koruması (ddd.md Kural 9.7)
        $clientIp = LoginAttempt::clientIp();
        $wait = LoginAttempt::lockoutSeconds($email, $clientIp);
        if ($wait > 0) {
            header('Retry-After: ' . $wait);
            Response::json([
                'error'       => 'Çok Fazla Deneme (429 Too Many Requests)',
                'message'     => 'Çok fazla hatalı giriş denemesi yapıldı. ' . LoginAttempt::humanWait($wait) . ' sonra tekrar deneyiniz.',
                'retry_after' => $wait
            ], 429);
            return;
        }

        $user = User::authenticate($email, $password);
        if (!$user) {
            LoginAttempt::recordFailure($email, $clientIp);
            Response::json([
                'error'   => 'Kimlik Doğrulama Başarısız (401 Unauthorized)',
                'message' => 'Geçersiz e-posta adresi veya parola.'
            ], 401);
            return;
        }

        // Hesap durumu kontrolü
        $status = $user['status'] ?? 'active';
        if (in_array($status, ['suspended', 'pending'], true)) {
            $msg = $status === 'suspended'
                ? 'Hesap askıya alınmıştır (suspended). Tüm işlemler kilitlidir.'
                : 'Hesap henüz onaylanmamıştır (pending). Lütfen doğrulamayı tamamlayınız.';
            Response::json([
                'error'   => 'Hesap Erişim Engeli (403 Forbidden)',
                'message' => $msg,
                'status'  => $status
            ], 403);
            return;
        }

        LoginAttempt::clear($email);

        // API tarafında da session başlat (Postman cookie jar kullanıyorsa)
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (User::syncGraduationRoles((int)$user['id']) > 0) {
            $user = User::find((int)$user['id']) ?? $user;
        }
        $_SESSION['user'] = [
            'id'     => (int)$user['id'],
            'name'   => $user['name'],
            'email'  => $user['email'],
            'role'   => $user['role'],
            'status' => $user['status'],
        ];
        session_regenerate_id(true);

        Response::json([
            'message'    => "Giriş başarılı. Hoş geldiniz {$user['name']}!",
            'user'       => $user,
            'session_id' => session_id()
        ], 200);
    }

    /**
     * POST /api/auth/logout - JSON REST API üzerinden çıkış
     */
    public function apiLogout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $wasLoggedIn = isset($_SESSION['user']);
        $userName = $_SESSION['user']['name'] ?? 'Bilinmeyen';

        unset($_SESSION['user']);
        $_SESSION = [];
        session_destroy();

        if ($wasLoggedIn) {
            Response::json([
                'message' => "Oturum başarıyla sonlandırıldı. Güle güle {$userName}!"
            ], 200);
        } else {
            Response::json([
                'message' => 'Zaten oturum açılmamış durumdasınız.'
            ], 200);
        }
    }

    /**
     * GET /api/auth/me - Oturum açmış mevcut kullanıcının profil ve rol bilgisini döner.
     */
    public function apiMe(): void
    {
        $user = AuthMiddleware::requireAuth(true);

        Response::json([
            'authenticated' => true,
            'user'          => $user,
            'permissions'   => [
                'can_post_job' => AuthMiddleware::canPostJob($user),
                'can_apply'    => in_array($user['role'] ?? '', ['student', 'alumnus'], true),
                'is_admin'     => ($user['role'] ?? '') === 'admin',
            ]
        ], 200);
    }

    // =========================================================================
    // ŞİFRE SIFIRLAMA (RESET PASSWORD) - Hafta 12 Görev 5
    // İş mantığı PasswordResetService (Service Layer) içindedir.
    // =========================================================================

    /**
     * GET /forgot-password - "Şifremi Unuttum" formunu görüntüler.
     */
    public function showForgotPassword(): void
    {
        View::render('auth/forgot_password', [
            'errors'  => [],
            'old'     => [],
            'message' => null,
        ]);
    }

    /**
     * POST /forgot-password - Sıfırlama bağlantısını e-postayla gönderir.
     * Hesap gizliliği gereği e-posta kayıtlı olsun ya da olmasın aynı mesaj gösterilir.
     */
    public function forgotPassword(): void
    {
        $email  = trim($_POST['email'] ?? '');

        // Hafta 14: IP başına şifre sıfırlama isteği sınırı (her istek e-posta gönderebilir)
        $clientIp = LoginAttempt::clientIp();
        $wait = RateLimit::retryAfter('reset', $clientIp);
        if ($wait > 0) {
            http_response_code(429);
            header('Retry-After: ' . $wait);
            View::render('auth/forgot_password', [
                'errors'  => ['email' => __('Kısa sürede çok fazla şifre sıfırlama isteği gönderildi. Lütfen {wait} sonra tekrar deneyin.', ['wait' => LoginAttempt::humanWait($wait)])],
                'old'     => ['email' => $email],
                'message' => null,
            ]);
            return;
        }
        RateLimit::hit('reset', $clientIp);

        $result = PasswordResetService::requestReset($email, $clientIp);

        if (!$result['ok']) {
            http_response_code(422);
            View::render('auth/forgot_password', [
                'errors'  => $result['errors'] ?? [],
                'old'     => ['email' => $email],
                'message' => null,
            ]);
            return;
        }

        View::render('auth/forgot_password', [
            'errors'  => [],
            'old'     => [],
            'message' => $result['message'],
        ]);
    }

    /**
     * GET /reset-password?token=... - Yeni parola formunu görüntüler (token geçerliyse).
     */
    public function showResetPassword(): void
    {
        $token = trim((string)($_GET['token'] ?? ''));
        $valid = $token !== '' && PasswordResetService::isTokenValid($token);

        if (!$valid) {
            http_response_code(400);
        }

        View::render('auth/reset_password', [
            'token'        => $valid ? $token : '',
            'tokenInvalid' => !$valid,
            'errors'       => [],
            'message'      => null,
        ]);
    }

    /**
     * POST /reset-password - Token ile yeni parolayı kaydeder ve /login sayfasına yönlendirir.
     */
    public function resetPassword(): void
    {
        $token  = trim((string)($_POST['token'] ?? ''));
        $result = PasswordResetService::resetPassword(
            $token,
            (string)($_POST['password'] ?? ''),
            (string)($_POST['password_confirm'] ?? '')
        );

        if ($result['ok']) {
            header('Location: /login?reset=1');
            exit;
        }

        http_response_code($result['status']);
        $tokenInvalid = $result['status'] !== 422;

        View::render('auth/reset_password', [
            'token'        => $tokenInvalid ? '' : $token,
            'tokenInvalid' => $tokenInvalid,
            'errors'       => $result['errors'] ?? [],
            'message'      => $result['message'],
        ]);
    }

    /**
     * POST /api/auth/forgot-password - JSON REST API üzerinden sıfırlama talebi.
     */
    public function apiForgotPassword(): void
    {
        $data = $this->readJsonBody();
        $clientIp = LoginAttempt::clientIp();
        $wait = RateLimit::retryAfter('reset', $clientIp);
        if ($wait > 0) {
            header('Retry-After: ' . $wait);
            Response::json([
                'error'       => 'Çok Fazla İstek (429 Too Many Requests)',
                'message'     => 'Kısa sürede çok fazla şifre sıfırlama isteği gönderildi. ' . LoginAttempt::humanWait($wait) . ' sonra tekrar deneyiniz.',
                'retry_after' => $wait,
            ], 429);
            return;
        }
        RateLimit::hit('reset', $clientIp);
        $result = PasswordResetService::requestReset((string)($data['email'] ?? ''), $clientIp);

        if (!$result['ok']) {
            Response::json([
                'error'   => 'Doğrulama Hatası (Validation Failed)',
                'message' => $result['message'],
                'errors'  => $result['errors'] ?? [],
            ], 422);
            return;
        }

        // 'sent' alanı bilinçli olarak döndürülmez (hesap gizliliği)
        Response::json(['message' => $result['message']], 200);
    }

    /**
     * POST /api/auth/reset-password - JSON REST API üzerinden token ile yeni parola belirleme.
     */
    public function apiResetPassword(): void
    {
        $data = $this->readJsonBody();
        $result = PasswordResetService::resetPassword(
            (string)($data['token'] ?? ''),
            (string)($data['password'] ?? ''),
            (string)($data['password_confirm'] ?? '')
        );

        $payload = ['message' => $result['message']];
        if (!$result['ok']) {
            $payload = ['error' => 'Şifre Sıfırlama Başarısız'] + $payload;
            if (!empty($result['errors'])) {
                $payload['errors'] = $result['errors'];
            }
        }

        Response::json($payload, $result['status']);
    }

    /**
     * JSON istek gövdesini okur; boş veya geçersizse 400 döner.
     */
    private function readJsonBody(): array
    {
        $raw = \App\Core\Security::requestBody();
        if (trim((string)$raw) === '') {
            Response::json([
                'error'   => 'Boş istek gövdesi (Empty request body)',
                'message' => 'İstek JSON formatında gönderilmelidir.'
            ], 400);
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            Response::json([
                'error'   => 'Geçersiz JSON sözdizimi',
                'message' => json_last_error_msg()
            ], 400);
        }

        return $data;
    }
}
