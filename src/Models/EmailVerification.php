<?php
namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * EmailVerification Model · E-posta doğrulama (ddd.md Bölüm 4.11 - email_verifications, Kural 9.13)
 *
 *   - Kayıtta tek kullanımlık bir bağlantı gönderilir; yalnızca token'ın SHA-256 özeti saklanır.
 *   - Yeni bağlantı istenince önceki kullanılmamış bağlantılar iptal edilir (tek geçerli bağlantı).
 *   - users.email_verified_at doluysa adres doğrulanmıştır. Sütun yoksa (019 migrasyonu uygulanmamış
 *     eski bir yerel veritabanı) özellik kapalı sayılır ve herkes doğrulanmış kabul edilir: kimse kilitlenmez.
 *     Sütun yalnızca migrasyonla eklenir (migrasyon motoru "sütun zaten var" hatasını tolere etmez).
 */
class EmailVerification
{
    private static bool $tableChecked = false;
    private static ?bool $columnExists = null;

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

    /** users.email_verified_at sütunu var mı? (istek başına bir kez bakılır) */
    public static function isEnabled(): bool
    {
        if (self::$columnExists === null) {
            $db = self::getDb();
            $cols = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
                ? array_column($db->query('PRAGMA table_info(users)')->fetchAll(), 'name')
                : $db->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
            self::$columnExists = in_array('email_verified_at', $cols, true);
        }
        return self::$columnExists;
    }

    private static function ensureTable(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;
        $db = self::getDb();
        $auto = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
        $db->exec("CREATE TABLE IF NOT EXISTS email_verifications (
            id {$auto},
            user_id INTEGER NOT NULL,
            token_hash VARCHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            used_at DATETIME
        )");
    }

    public static function isVerified(int $userId): bool
    {
        if (!self::isEnabled()) {
            return true;
        }
        $stmt = self::getDb()->prepare("SELECT email_verified_at FROM users WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $value = $stmt->fetchColumn();
        return $value !== false && $value !== null && $value !== '';
    }

    public static function markVerified(int $userId): void
    {
        if (self::isEnabled()) {
            self::getDb()->prepare("UPDATE users SET email_verified_at = :now WHERE id = :id")
                ->execute([':now' => self::now(), ':id' => $userId]);
        }
    }

    /** E-posta adresi değişince doğrulama sıfırlanır */
    public static function clearVerified(int $userId): void
    {
        if (self::isEnabled()) {
            self::getDb()->prepare("UPDATE users SET email_verified_at = NULL WHERE id = :id")->execute([':id' => $userId]);
        }
    }

    /** Yeni bağlantı üretir, öncekileri iptal eder; düz token'ı döner (yalnızca e-postaya konur) */
    public static function createForUser(int $userId, int $ttlHours): string
    {
        self::ensureTable();
        $db = self::getDb();
        $db->prepare("UPDATE email_verifications SET used_at = :now WHERE user_id = :uid AND used_at IS NULL")
           ->execute([':now' => self::now(), ':uid' => $userId]);

        $plain = bin2hex(random_bytes(32));
        $db->prepare("INSERT INTO email_verifications (user_id, token_hash, expires_at, created_at) VALUES (:uid, :hash, :exp, :now)")
           ->execute([':uid' => $userId, ':hash' => self::hashToken($plain), ':exp' => date('Y-m-d H:i:s', time() + $ttlHours * 3600), ':now' => self::now()]);
        return $plain;
    }

    /** Geçerli (kullanılmamış, süresi dolmamış) bağlantıyı bulur */
    public static function findValid(string $plainToken): ?array
    {
        $plainToken = trim($plainToken);
        if (!preg_match('/^[a-f0-9]{64}$/', $plainToken)) {
            return null;
        }
        self::ensureTable();
        $stmt = self::getDb()->prepare("
            SELECT id, user_id FROM email_verifications
            WHERE token_hash = :hash AND used_at IS NULL AND expires_at > :now
            LIMIT 1
        ");
        $stmt->execute([':hash' => self::hashToken($plainToken), ':now' => self::now()]);
        $row = $stmt->fetch();
        return $row ? ['id' => (int)$row['id'], 'user_id' => (int)$row['user_id']] : null;
    }

    public static function markUsed(int $id): void
    {
        self::getDb()->prepare("UPDATE email_verifications SET used_at = :now WHERE id = :id")->execute([':now' => self::now(), ':id' => $id]);
    }

    /** Son $seconds saniyede bağlantı gönderilmiş mi? (kullanıcı başına yeniden gönderme sınırı) */
    public static function hasRecent(int $userId, int $seconds): bool
    {
        self::ensureTable();
        $stmt = self::getDb()->prepare("SELECT COUNT(*) FROM email_verifications WHERE user_id = :uid AND created_at > :since");
        $stmt->execute([':uid' => $userId, ':since' => date('Y-m-d H:i:s', time() - $seconds)]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
