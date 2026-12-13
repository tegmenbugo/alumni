<?php
namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Message Model · Site içi mesajlaşma (ddd.md Bölüm 4.11 - messages, Kural 9.14)
 *
 * Bir konuşma, iki kullanıcı arasındaki tüm mesajlardır. Mesajlar yalnızca gönderen ve alıcıya
 * görünür. read_at NULL ise alıcı mesajı henüz okumamıştır.
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class Message
{
    public const MAX_LENGTH = 2000;

    private static bool $tableChecked = false;

    private static function getDb(): PDO
    {
        return Database::connect();
    }

    /** messages tablosunu garanti eder (migrasyon 020 ile aynı şema) */
    private static function ensureTable(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;
        $db = self::getDb();
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $db->exec("CREATE TABLE IF NOT EXISTS messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sender_id INTEGER NOT NULL,
                recipient_id INTEGER NOT NULL,
                body TEXT NOT NULL,
                created_at DATETIME NOT NULL,
                read_at DATETIME,
                FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
            )");
            $db->exec("CREATE INDEX IF NOT EXISTS idx_messages_recipient_unread ON messages(recipient_id, read_at)");
            $db->exec("CREATE INDEX IF NOT EXISTS idx_messages_pair ON messages(sender_id, recipient_id, created_at)");
        } else {
            $db->exec("CREATE TABLE IF NOT EXISTS messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                sender_id INT NOT NULL,
                recipient_id INT NOT NULL,
                body TEXT NOT NULL,
                created_at DATETIME NOT NULL,
                read_at DATETIME NULL,
                INDEX idx_messages_recipient_unread (recipient_id, read_at),
                INDEX idx_messages_pair (sender_id, recipient_id, created_at),
                FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
            )");
        }
    }

    /**
     * Mesaj metnini doğrular. Hata varsa kullanıcıya gösterilecek mesajı, yoksa null döner.
     */
    public static function validateBody(string $body): ?string
    {
        $body = trim($body);
        if ($body === '') {
            return __('Boş mesaj gönderilemez.');
        }
        if (mb_strlen($body) > self::MAX_LENGTH) {
            return __('Mesaj en fazla {max} karakter olabilir.', ['max' => self::MAX_LENGTH]);
        }
        return null;
    }

    public static function send(int $senderId, int $recipientId, string $body): int
    {
        self::ensureTable();
        $db = self::getDb();
        $db->prepare("INSERT INTO messages (sender_id, recipient_id, body, created_at) VALUES (:s, :r, :b, :now)")
           ->execute([':s' => $senderId, ':r' => $recipientId, ':b' => trim($body), ':now' => date('Y-m-d H:i:s')]);
        return (int)$db->lastInsertId();
    }

    /** Kullanıcının okumadığı mesaj sayısı (navbar rozeti) */
    public static function unreadCount(int $userId): int
    {
        self::ensureTable();
        $stmt = self::getDb()->prepare("SELECT COUNT(*) FROM messages WHERE recipient_id = :u AND read_at IS NULL");
        $stmt->execute([':u' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Gelen kutusu: kullanıcının yazıştığı her kişi için son mesaj ve okunmamış sayısı (en yeni konuşma üstte).
     * @return array<int, array{other_id:int, other_name:string, other_role:?string, other_company:?string,
     *                         last_body:string, last_at:string, last_from_me:bool, unread:int}>
     */
    public static function conversations(int $userId): array
    {
        self::ensureTable();
        $stmt = self::getDb()->prepare("
            SELECT m.*, u.name AS other_name, u.role AS other_role, u.company AS other_company,
                   (SELECT COUNT(*) FROM messages x
                     WHERE x.sender_id = t.other_id AND x.recipient_id = :u1 AND x.read_at IS NULL) AS unread
            FROM (
                SELECT CASE WHEN sender_id = :u2 THEN recipient_id ELSE sender_id END AS other_id,
                       MAX(id) AS last_id
                FROM messages
                WHERE sender_id = :u3 OR recipient_id = :u4
                GROUP BY other_id
            ) t
            JOIN messages m ON m.id = t.last_id
            JOIN users u ON u.id = t.other_id
            ORDER BY m.id DESC
        ");
        $stmt->execute([':u1' => $userId, ':u2' => $userId, ':u3' => $userId, ':u4' => $userId]);

        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[] = [
                'other_id'      => (int)($r['sender_id'] == $userId ? $r['recipient_id'] : $r['sender_id']),
                'other_name'    => (string)$r['other_name'],
                'other_role'    => $r['other_role'],
                'other_company' => $r['other_company'],
                'last_body'     => (string)$r['body'],
                'last_at'       => (string)$r['created_at'],
                'last_from_me'  => (int)$r['sender_id'] === $userId,
                'unread'        => (int)$r['unread'],
            ];
        }
        return $rows;
    }

    /** İki kullanıcı arasındaki tüm mesajlar (eskiden yeniye) */
    public static function thread(int $userId, int $otherId): array
    {
        self::ensureTable();
        $stmt = self::getDb()->prepare("
            SELECT id, sender_id, recipient_id, body, created_at, read_at FROM messages
            WHERE (sender_id = :a1 AND recipient_id = :b1) OR (sender_id = :b2 AND recipient_id = :a2)
            ORDER BY id ASC
        ");
        $stmt->execute([':a1' => $userId, ':b1' => $otherId, ':b2' => $otherId, ':a2' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Karşı taraftan gelen okunmamış mesajları okundu işaretler */
    public static function markThreadRead(int $userId, int $otherId): void
    {
        self::ensureTable();
        self::getDb()->prepare("UPDATE messages SET read_at = :now WHERE recipient_id = :u AND sender_id = :o AND read_at IS NULL")
            ->execute([':now' => date('Y-m-d H:i:s'), ':u' => $userId, ':o' => $otherId]);
    }
}
