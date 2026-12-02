<?php
namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * PasswordReset Model (MVC - Model Katmanı)
 * Şifre sıfırlama token'larının kalıcılığını yönetir (ddd.md Bölüm 4.8 - password_resets).
 *
 * Güvenlik kuralları:
 *   - Düz token asla veritabanına yazılmaz; yalnızca SHA-256 özeti (token_hash) saklanır.
 *   - Token tek kullanımlıktır (used_at dolunca geçersiz).
 *   - Token süresi dolunca (expires_at) geçersizdir.
 *   - Yeni token üretildiğinde kullanıcının önceki kullanılmamış token'ları iptal edilir.
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming - Hafta 10
 */
class PasswordReset
{
    private const MIGRATION_NAME = '012_create_password_resets_table.sql';

    private static bool $tableChecked = false;

    private static function getDb(): PDO
    {
        return Database::connect();
    }

    private static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    private static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    /**
     * password_resets tablosunun varlığını garanti eder.
     * 007 (tohum veri) migrasyonu bilinçli olarak beklemede tutulduğu için `php migrate.php`
     * çalıştırılmadan da (User::ensureAuthColumns() ile aynı yaklaşım) yalnızca 012 güvenle uygulanır.
     */
    public static function ensureTable(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;

        $db = self::getDb();
        $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $db->exec("
                CREATE TABLE IF NOT EXISTS password_resets (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NOT NULL,
                    token_hash VARCHAR(64) NOT NULL UNIQUE,
                    expires_at DATETIME NOT NULL,
                    used_at DATETIME,
                    requested_ip VARCHAR(45),
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                )
            ");
            $db->exec("CREATE INDEX IF NOT EXISTS idx_password_resets_user ON password_resets(user_id)");
        } else {
            $db->exec("
                CREATE TABLE IF NOT EXISTS password_resets (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    token_hash VARCHAR(64) NOT NULL UNIQUE,
                    expires_at DATETIME NOT NULL,
                    used_at DATETIME NULL,
                    requested_ip VARCHAR(45) NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_password_resets_user (user_id),
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        // Migrasyon 012 kaydını işle (migrations tablosu varsa)
        try {
            $chk = $db->prepare("SELECT COUNT(*) FROM migrations WHERE migration = :m");
            $chk->execute([':m' => self::MIGRATION_NAME]);
            if ((int)$chk->fetchColumn() === 0) {
                $ins = $db->prepare("INSERT INTO migrations (migration) VALUES (:m)");
                $ins->execute([':m' => self::MIGRATION_NAME]);
            }
        } catch (\Exception $e) {
            // migrations tablosu yoksa sessizce geç
        }
    }

    /**
     * Kullanıcı için yeni bir sıfırlama token'ı üretir ve DÜZ token'ı döner (yalnızca e-postaya konur).
     * Kullanıcının önceki kullanılmamış token'ları iptal edilir.
     */
    public static function createForUser(int $userId, int $ttlMinutes, ?string $ip = null): string
    {
        self::ensureTable();
        $db = self::getDb();
        $now = self::now();

        // Önceki aktif token'ları iptal et (tek geçerli link kuralı)
        $revoke = $db->prepare("UPDATE password_resets SET used_at = :now WHERE user_id = :uid AND used_at IS NULL");
        $revoke->execute([':now' => $now, ':uid' => $userId]);

        $plainToken = bin2hex(random_bytes(32)); // 64 karakter, 256 bit entropi

        $stmt = $db->prepare("
            INSERT INTO password_resets (user_id, token_hash, expires_at, requested_ip, created_at)
            VALUES (:uid, :hash, :expires, :ip, :created)
        ");
        $stmt->execute([
            ':uid'     => $userId,
            ':hash'    => self::hashToken($plainToken),
            ':expires' => date('Y-m-d H:i:s', time() + $ttlMinutes * 60),
            ':ip'      => $ip !== null ? substr($ip, 0, 45) : null,
            ':created' => $now,
        ]);

        return $plainToken;
    }

    /**
     * Düz token'a karşılık gelen, kullanılmamış ve süresi dolmamış kaydı döner; yoksa null.
     */
    public static function findValid(string $plainToken): ?array
    {
        $plainToken = trim($plainToken);
        if (!preg_match('/^[a-f0-9]{64}$/', $plainToken)) {
            return null;
        }

        self::ensureTable();
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT id, user_id, expires_at, created_at
            FROM password_resets
            WHERE token_hash = :hash AND used_at IS NULL AND expires_at > :now
            LIMIT 1
        ");
        $stmt->execute([':hash' => self::hashToken($plainToken), ':now' => self::now()]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $row['id'] = (int)$row['id'];
        $row['user_id'] = (int)$row['user_id'];
        return $row;
    }

    /**
     * Token'ı kullanılmış olarak işaretler (tek kullanımlık kuralı).
     */
    public static function markUsed(int $id): void
    {
        self::ensureTable();
        $stmt = self::getDb()->prepare("UPDATE password_resets SET used_at = :now WHERE id = :id");
        $stmt->execute([':now' => self::now(), ':id' => $id]);
    }

    /**
     * Kullanıcının son $seconds saniye içinde talep oluşturup oluşturmadığını kontrol eder (istek sınırlama).
     */
    public static function hasRecentRequest(int $userId, int $seconds): bool
    {
        self::ensureTable();
        $stmt = self::getDb()->prepare("
            SELECT COUNT(*) FROM password_resets
            WHERE user_id = :uid AND created_at > :since
        ");
        $stmt->execute([
            ':uid'   => $userId,
            ':since' => date('Y-m-d H:i:s', time() - $seconds),
        ]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
