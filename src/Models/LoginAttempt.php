<?php
namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * LoginAttempt Model (Brute-Force / Parola Tahmini Koruması)
 * Başarısız giriş denemelerini kaydeder ve belirli bir eşiği aşan e-posta / IP adreslerini
 * geçici olarak kilitler (ddd.md Bölüm 4.9 - login_attempts, Kural 9.7).
 *
 * Kurallar:
 *   - Aynı e-posta için 15 dakikada 5 başarısız deneme  → o e-posta 15 dakika kilitlenir.
 *   - Aynı IP adresinden 15 dakikada 20 başarısız deneme → o IP 15 dakika kilitlenir
 *     (bir saldırganın farklı e-postaları sırayla denemesini engeller).
 *   - Başarılı girişte o e-postanın deneme geçmişi temizlenir.
 *   - Parola kayıtları asla tutulmaz; yalnızca e-posta, IP ve zaman saklanır.
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming - Hafta 13 (Canlı Ortam Güvenliği)
 */
class LoginAttempt
{
    public const MAX_PER_EMAIL = 5;
    public const MAX_PER_IP = 20;
    public const WINDOW_MINUTES = 15;

    private static bool $tableChecked = false;

    private static function getDb(): PDO
    {
        return Database::connect();
    }

    /**
     * login_attempts tablosunun varlığını garanti eder (migrasyon 014 ile aynı şema).
     */
    public static function ensureTable(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;

        $db = self::getDb();
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $db->exec("
                CREATE TABLE IF NOT EXISTS login_attempts (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    email VARCHAR(255) NOT NULL,
                    ip_address VARCHAR(45) NOT NULL,
                    attempted_at DATETIME NOT NULL
                )
            ");
            $db->exec("CREATE INDEX IF NOT EXISTS idx_login_attempts_email ON login_attempts(email, attempted_at)");
            $db->exec("CREATE INDEX IF NOT EXISTS idx_login_attempts_ip ON login_attempts(ip_address, attempted_at)");
        } else {
            $db->exec("
                CREATE TABLE IF NOT EXISTS login_attempts (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    email VARCHAR(255) NOT NULL,
                    ip_address VARCHAR(45) NOT NULL,
                    attempted_at DATETIME NOT NULL,
                    INDEX idx_login_attempts_email (email, attempted_at),
                    INDEX idx_login_attempts_ip (ip_address, attempted_at)
                )
            ");
        }
    }

    /**
     * İsteği yapan istemcinin IP adresi.
     * Canlıda uygulama Traefik vekil sunucusunun arkasında çalışır; bu durumda REMOTE_ADDR
     * vekilin iç ağ adresidir ve gerçek adres X-Forwarded-For başlığının EN SAĞINDAKİ değeridir
     * (vekilin kendisinin eklediği değer; soldaki değerler istemci tarafından uydurulabilir).
     */
    public static function clientIp(): string
    {
        $remote = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';

        $isPrivateProxy = filter_var(
            $remote,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;

        if ($forwarded !== '' && $isPrivateProxy) {
            $parts = array_map('trim', explode(',', $forwarded));
            $last = end($parts);
            if ($last !== false && filter_var($last, FILTER_VALIDATE_IP)) {
                return $last;
            }
        }

        return $remote;
    }

    private static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private static function windowStart(): string
    {
        return date('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60);
    }

    /**
     * Kilit varsa kaç saniye sonra yeniden denenebileceğini, yoksa 0 döner.
     */
    public static function lockoutSeconds(string $email, string $ip): int
    {
        self::ensureTable();
        $db = self::getDb();
        $since = self::windowStart();
        $email = self::normalizeEmail($email);

        $checks = [
            ['email = :v', $email, self::MAX_PER_EMAIL],
            ['ip_address = :v', $ip, self::MAX_PER_IP],
        ];

        $wait = 0;
        foreach ($checks as [$where, $value, $limit]) {
            $stmt = $db->prepare("
                SELECT COUNT(*) AS cnt, MIN(attempted_at) AS oldest
                FROM (
                    SELECT attempted_at FROM login_attempts
                    WHERE {$where} AND attempted_at >= :since
                    ORDER BY attempted_at DESC
                    LIMIT {$limit}
                ) recent
            ");
            $stmt->execute([':v' => $value, ':since' => $since]);
            $row = $stmt->fetch();

            if ((int)($row['cnt'] ?? 0) >= $limit && !empty($row['oldest'])) {
                // Son N denemenin en eskisi pencereden çıktığında kilit açılır
                $unlockAt = strtotime($row['oldest']) + self::WINDOW_MINUTES * 60;
                $wait = max($wait, $unlockAt - time());
            }
        }

        return max(0, $wait);
    }

    public static function recordFailure(string $email, string $ip): void
    {
        self::ensureTable();
        $db = self::getDb();
        $stmt = $db->prepare("
            INSERT INTO login_attempts (email, ip_address, attempted_at)
            VALUES (:email, :ip, :at)
        ");
        $stmt->execute([
            ':email' => self::normalizeEmail($email),
            ':ip'    => $ip,
            ':at'    => date('Y-m-d H:i:s'),
        ]);

        // Tablonun şişmemesi için 1 günden eski kayıtları ara sıra temizle
        if (random_int(1, 50) === 1) {
            $db->prepare("DELETE FROM login_attempts WHERE attempted_at < :old")
               ->execute([':old' => date('Y-m-d H:i:s', time() - 86400)]);
        }
    }

    public static function clear(string $email): void
    {
        self::ensureTable();
        $stmt = self::getDb()->prepare("DELETE FROM login_attempts WHERE email = :email");
        $stmt->execute([':email' => self::normalizeEmail($email)]);
    }

    /**
     * Kullanıcıya gösterilecek "x dakika" metni.
     */
    public static function humanWait(int $seconds): string
    {
        $minutes = max(1, (int)ceil($seconds / 60));
        return __('{n} dakika', ['n' => $minutes]);
    }
}
