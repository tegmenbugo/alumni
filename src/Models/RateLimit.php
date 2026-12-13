<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Env;
use PDO;

/**
 * RateLimit Model · IP bazlı istek sınırlama (ddd.md Bölüm 4.10 - rate_limits, Kural 9.11)
 *
 * Kayıt ve şifre sıfırlama istekleri e-posta gönderir; tek bir IP'den gelen toplu istekler
 * Mailtrap kotasını tüketebilir veya başkalarının adreslerine istenmeyen e-posta yollatabilirdi.
 *   - register: IP başına saatte RATE_LIMIT_REGISTER_PER_HOUR başarılı kayıt (varsayılan 5)
 *   - reset:    IP başına 15 dakikada RATE_LIMIT_RESET_PER_15MIN istek (varsayılan 5)
 * IP, LoginAttempt::clientIp() ile bulunur (Coolify proxy'si arkasında gerçek istemci IP'si).
 * Bir günden eski kayıtlar yeni kayıt eklenirken temizlenir.
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class RateLimit
{
    private static bool $tableChecked = false;

    /** [eylem => [ortam değişkeni, varsayılan sınır, pencere (saniye)]] */
    private const RULES = [
        'register' => ['RATE_LIMIT_REGISTER_PER_HOUR', 5, 3600],
        'reset'    => ['RATE_LIMIT_RESET_PER_15MIN', 5, 900],
        'verify'   => ['RATE_LIMIT_VERIFY_PER_15MIN', 5, 900],
        // Site içi mesaj: anahtar IP değil kullanıcıdır ("user:<id>"), toplu mesaj (spam) engellenir
        'message'  => ['RATE_LIMIT_MESSAGES_PER_10MIN', 20, 600],
    ];

    private static function getDb(): PDO
    {
        return Database::connect();
    }

    /** rate_limits tablosunu garanti eder (migrasyon 018 ile aynı şema) */
    private static function ensureTable(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;
        $db = self::getDb();
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $db->exec("CREATE TABLE IF NOT EXISTS rate_limits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                action VARCHAR(40) NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                created_at DATETIME NOT NULL
            )");
            $db->exec("CREATE INDEX IF NOT EXISTS idx_rate_limits_lookup ON rate_limits(action, ip_address, created_at)");
        } else {
            $db->exec("CREATE TABLE IF NOT EXISTS rate_limits (
                id INT AUTO_INCREMENT PRIMARY KEY,
                action VARCHAR(40) NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                created_at DATETIME NOT NULL,
                INDEX idx_rate_limits_lookup (action, ip_address, created_at)
            )");
        }
    }

    private static function rule(string $action): array
    {
        [$envKey, $default, $window] = self::RULES[$action];
        $limit = (int)Env::get($envKey, $default);
        return [$limit > 0 ? $limit : $default, $window];
    }

    /**
     * Sınır aşıldıysa beklenmesi gereken saniye, aşılmadıysa 0.
     */
    public static function retryAfter(string $action, string $ip): int
    {
        self::ensureTable();
        [$limit, $window] = self::rule($action);
        $stmt = self::getDb()->prepare("
            SELECT COUNT(*) AS c, MIN(created_at) AS oldest FROM rate_limits
            WHERE action = :action AND ip_address = :ip AND created_at > :since
        ");
        $stmt->execute([':action' => $action, ':ip' => $ip, ':since' => date('Y-m-d H:i:s', time() - $window)]);
        $row = $stmt->fetch() ?: ['c' => 0, 'oldest' => null];
        if ((int)$row['c'] < $limit) {
            return 0;
        }
        $oldest = strtotime((string)$row['oldest']) ?: time();
        return max(60, $oldest + $window - time());
    }

    /** Bir isteği sayar */
    public static function hit(string $action, string $ip): void
    {
        self::ensureTable();
        $db = self::getDb();
        $db->prepare("INSERT INTO rate_limits (action, ip_address, created_at) VALUES (:action, :ip, :now)")
           ->execute([':action' => $action, ':ip' => $ip, ':now' => date('Y-m-d H:i:s')]);
        $db->prepare("DELETE FROM rate_limits WHERE created_at < :old")
           ->execute([':old' => date('Y-m-d H:i:s', time() - 86400)]);
    }
}
