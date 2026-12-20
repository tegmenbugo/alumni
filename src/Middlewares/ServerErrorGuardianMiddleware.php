<?php
namespace App\Middlewares;

use App\Core\Response;
use Throwable;

/**
 * ServerErrorGuardianMiddleware (5xx Guardian)
 * Sunucuda oluşabilecek 500'lü (500, 502, 503) tüm istisnaları, veritabanı çökmelerini
 * ve çalışma zamanı (runtime) fatal hatalarını yakalayan, gerekçeli (reason) hata üreten
 * ve hatanın tam dökümünü logs/error.logs dosyasına kaydeden koruyucu ara katman.
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming - Hafta 07 (Görev 5 & 6)
 */
class ServerErrorGuardianMiddleware
{
    private static bool $registered = false;

    /**
     * Global Exception ve Error işleyicilerini sisteme kaydeder.
     */
    public static function register(): void
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        // 1. Yakalanmamış tüm Exception / Throwable hatalarını yakala
        set_exception_handler(function (Throwable $e) {
            self::handleException($e);
        });

        // 2. Standart PHP hatalarını ErrorException'a çevir (Fatal/Warning ayrımı)
        set_error_handler(function ($severity, $message, $file, $line) {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        // 3. Script kapanışında Fatal Error (E_ERROR, E_PARSE vb.) kontrolü
        register_shutdown_function(function () {
            $error = error_get_last();
            if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE], true)) {
                self::handleFatal($error['message'], $error['file'], $error['line']);
            }
        });
    }

    /**
     * Throwable türündeki tüm 500 hatalarını ele alır.
     */
    public static function handleException(Throwable $e, int $statusCode = 500): void
    {
        $errorId = 'ERR-' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 8));
        $analysis = self::analyzeReason($e);

        // logs/error.logs dosyasına tam stack trace ile kaydet
        self::logToFile($errorId, $analysis, $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString());

        self::renderResponse($statusCode, $errorId, $analysis, $e->getMessage());
    }

    /**
     * Fatal PHP hatalarını yakalayıp 500 gerekçesine dönüştürür.
     */
    public static function handleFatal(string $message, string $file, int $line): void
    {
        $errorId = 'FATAL-' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 8));
        $analysis = [
            'category' => 'FATAL_CORE_ERROR',
            'reason'   => 'PHP çekirdeğinde kritik bir çalışma zamanı (Fatal Error) oluştu.'
        ];

        self::logToFile($errorId, $analysis, $message, $file, $line, '');
        self::renderResponse(500, $errorId, $analysis, $message);
    }

    /**
     * Hatanın kaynağını analiz ederek kullanıcıya sunulacak gerekçeyi (reason) belirler.
     */
    private static function analyzeReason(Throwable $e): array
    {
        $class = get_class($e);
        $msg = $e->getMessage();

        // 1. Veritabanı ve PDO Hataları
        if ($e instanceof \PDOException || str_contains($class, 'PDO') || str_contains(strtolower($msg), 'sql')) {
            return [
                'category' => 'DATABASE_ENGINE_ERROR',
                'reason'   => 'Veritabanı motoru sorguyu yürütemedi veya bağlantı kesintisi yaşandı. (Database Integrity / Connectivity Failure)'
            ];
        }

        // 2. Bellek veya Kaynak Aşımı Hataları
        if (str_contains(strtolower($msg), 'memory') || str_contains(strtolower($msg), 'maximum execution time')) {
            return [
                'category' => 'RESOURCE_EXHAUSTION',
                'reason'   => 'Sunucu işlem zamanı veya bellek sınırı aşıldı.'
            ];
        }

        // 3. Eksik Sınıf / Metot / Dosya Hataları
        if ($e instanceof \Error && (str_contains($msg, 'Call to undefined') || str_contains($msg, 'Class not found'))) {
            return [
                'category' => 'APPLICATION_LOGIC_ERROR',
                'reason'   => 'Uygulama kodu içinde tanımlanmamış bir sınıf veya fonksiyon çağrıldı.'
            ];
        }

        // 4. Genel 500 İstisnası
        return [
            'category' => 'UNHANDLED_SERVER_EXCEPTION',
            'reason'   => 'Sunucu tarafında işlenemeyen beklenmeyen bir iç istisna (Unhandled Internal Exception) meydana geldi.'
        ];
    }

    /**
     * logs/error.logs ve logs/error.log dosyasına detaylı teknik döküm yazar.
     */
    private static function logToFile(string $errorId, array $analysis, string $message, string $file, int $line, string $trace): void
    {
        $logDir = LoggerMiddleware::getLogDirectory();
        $date = date('Y-m-d H:i:s');
        $method = $_SERVER['REQUEST_METHOD'] ?? 'CLI';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $entry = sprintf(
            "================================================================================\n" .
            "[%s] [5xx GUARDIAN] ID: %s | STATUS: 500\n" .
            "CLIENT IP: %s | METHOD: %s | ROUTE: %s\n" .
            "CATEGORY: %s\n" .
            "REASON: %s\n" .
            "MESSAGE: %s\n" .
            "FILE: %s:%d\n" .
            "STACK TRACE:\n%s\n" .
            "================================================================================\n\n",
            $date,
            $errorId,
            $ip,
            $method,
            $uri,
            $analysis['category'],
            $analysis['reason'],
            $message,
            $file,
            $line,
            $trace
        );

        LoggerMiddleware::append($logDir . '/error.logs', $entry);
        LoggerMiddleware::append($logDir . '/error.log', $entry);
    }

    /**
     * İstemciye (API için JSON, Tarayıcı için HTML) gerekçeli 500 yanıtı döner.
     */
    private static function renderResponse(int $statusCode, string $errorId, array $analysis, string $rawMessage): void
    {
        http_response_code($statusCode);

        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $isApi = str_starts_with($uri, '/api/') 
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        // Geliştirme ortamında (APP_DEBUG=true) detaylı mesajı göster, değilse gizle
        $debug = getenv('APP_DEBUG') === 'true' || getenv('APP_DEBUG') === '1';

        if ($isApi) {
            $response = [
                'status'          => $statusCode,
                'error'           => 'Internal Server Error',
                'guardian'        => 'ServerErrorGuardianMiddleware (5xx Guardian)',
                'error_id'        => $errorId,
                'reason'          => $analysis['reason'],
                'reason_category' => $analysis['category'],
                'message'         => 'Sunucu bu isteği işlerken beklenmeyen bir hatayla karşılaştı. Detaylar sistem günlüğüne (logs/error.logs) kaydedildi.',
                'timestamp'       => date('Y-m-d H:i:s'),
                'support_note'    => "Lütfen hata referans numarasını ({$errorId}) sistem yöneticisine iletiniz."
            ];

            if ($debug) {
                $response['debug_detail'] = $rawMessage;
            }

            Response::json($response, $statusCode);
            exit;
        }

        // Web Tarayıcısı için Zengin 5xx Guardian Sayfası
        self::renderHtmlView($statusCode, $errorId, $analysis, $debug ? $rawMessage : null);
        exit;
    }

    /**
     * Web arayüzü için Bootstrap 5xx Guardian görünümü
     */
    private static function renderHtmlView(int $statusCode, string $errorId, array $analysis, ?string $debugDetail): void
    {
        $safeErrorId = htmlspecialchars($errorId, ENT_QUOTES, 'UTF-8');
        $safeReason = htmlspecialchars($analysis['reason'], ENT_QUOTES, 'UTF-8');
        $safeCategory = htmlspecialchars($analysis['category'], ENT_QUOTES, 'UTF-8');
        $time = \App\Core\Clock::now()->format('d.m.Y H:i'); // İstanbul saati (ddd.md 9.18)

        $debugHtml = '';
        if ($debugDetail !== null) {
            $safeDebug = htmlspecialchars($debugDetail, ENT_QUOTES, 'UTF-8');
            $debugHtml = <<<HTML
            <div class="debug">
                <strong>Hata Detayı (APP_DEBUG=true):</strong><br>{$safeDebug}
            </div>
HTML;
        }

        // Hafta 14 sadeleştirme: emojiler ve sunucudaki günlük dosyasının yolu kullanıcıya gösterilmez.
        // Sayfa kendi içinde biçimlenir (uygulama hata verdiği için görünüm katmanına güvenilmez); sitenin
        // lacivert-altın paleti ve takip numarası korunur, ayrıntılar logs/error.logs'a yazılmaya devam eder.
        echo <<<HTML
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>{$statusCode} Sunucu Hatası · Alumni Tracking System</title>
    <link rel="icon" href="/assets/img/favicon.svg?v=2" type="image/svg+xml">
    <style>
        :root { --navy: #1e3a8a; --ink: #0f172a; --gold: #c9a24b; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f8fafc; color: var(--ink); font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
        .hero { background: linear-gradient(135deg, #0b1630 0%, var(--navy) 100%); color: #fff; text-align: center; padding: 56px 20px 96px; }
        .eyebrow { font-size: 0.75rem; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: var(--gold); }
        .code { font-family: Georgia, "Times New Roman", serif; font-size: clamp(4rem, 12vw, 6.5rem); line-height: 1; margin: 10px 0 12px; }
        .code span { color: var(--gold); }
        h1 { font-family: Georgia, "Times New Roman", serif; font-weight: 600; font-size: 1.6rem; margin: 0 0 8px; }
        .hero p { margin: 0; opacity: 0.75; font-size: 0.92rem; }
        .card { max-width: 640px; margin: -56px auto 48px; background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); padding: 32px; position: relative; }
        .note { background: #fdfaf2; border: 1px solid rgba(201, 162, 75, 0.35); border-left: 4px solid var(--gold); border-radius: 12px; padding: 16px 18px; font-size: 0.92rem; }
        .note strong { display: block; margin-bottom: 4px; }
        .meta { display: flex; flex-wrap: wrap; gap: 6px 18px; margin-top: 16px; font-size: 0.82rem; color: #64748b; }
        .meta b { color: var(--ink); font-weight: 600; }
        .debug { margin-top: 16px; padding: 14px; background: #0f172a; color: #fecaca; font-family: ui-monospace, Menlo, monospace; font-size: 0.8rem; border-radius: 10px; white-space: pre-wrap; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; margin-top: 24px; padding-top: 18px; border-top: 1px solid #e2e8f0; }
        .btn { display: inline-block; padding: 8px 16px; border-radius: 8px; font-size: 0.88rem; font-weight: 600; text-decoration: none; border: 1px solid var(--navy); }
        .btn-primary { background: var(--navy); color: #fff; }
        .btn-outline { color: var(--navy); background: #fff; }
    </style>
</head>
<body>
    <header class="hero">
        <div class="eyebrow">Sunucu hatası</div>
        <div class="code" aria-hidden="true">5<span>0</span>0</div>
        <h1>Beklenmeyen bir sorun oluştu</h1>
        <p>İşleminiz tamamlanamadı. Lütfen birkaç dakika sonra tekrar deneyin.</p>
    </header>
    <main class="card">
        <div class="note" role="alert">
            <strong>Ne oldu?</strong>
            {$safeReason}
        </div>
        <div class="meta">
            <span>Takip numarası: <b>{$safeErrorId}</b></span>
            <span>Kategori: <b>{$safeCategory}</b></span>
            <span>Zaman: <b>{$time}</b></span>
        </div>
        {$debugHtml}
        <div class="actions">
            <a href="javascript:location.reload()" class="btn btn-outline">Yeniden Dene</a>
            <a href="/jobs" class="btn btn-outline">İlanlar</a>
            <a href="/" class="btn btn-primary">Ana Sayfa</a>
        </div>
    </main>
</body>
</html>
HTML;
    }
}
