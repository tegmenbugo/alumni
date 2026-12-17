<?php
namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Announcement Model · Duyurular (ddd.md Bölüm 4.13 - announcements, Kural 9.19)
 *
 * Akademisyen ve admin yayınlar. Sabitlenen duyurular (is_pinned) listede ve ana sayfada en üstte durur.
 * Zaman damgaları UTC saklanır, gösterimde İstanbul saatine çevrilir (App\Core\Clock).
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class Announcement
{
    /** Kategoriler: anahtar -> Türkçe etiket (__() ile çevrilir) */
    public const CATEGORIES = [
        'general'     => 'Genel',
        'career'      => 'Kariyer',
        'academic'    => 'Akademik',
        'scholarship' => 'Burs ve Fırsatlar',
    ];

    public const TITLE_MAX = 150;
    public const BODY_MAX = 5000;

    private static bool $tableChecked = false;

    private static function getDb(): PDO
    {
        self::ensureTable();
        return Database::connect();
    }

    /** announcements tablosunu garanti eder (migrasyon 025 ile aynı şema, örnek veri hariç) */
    private static function ensureTable(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;
        $db = Database::connect();
        $sqlite = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
        $int = $sqlite ? 'INTEGER' : 'INT';
        $db->exec("CREATE TABLE IF NOT EXISTS announcements (
            id {$id},
            created_by_user_id {$int},
            title VARCHAR(150) NOT NULL,
            title_en VARCHAR(150),
            body TEXT NOT NULL,
            body_en TEXT,
            category VARCHAR(20) NOT NULL DEFAULT 'general',
            link_url VARCHAR(255),
            is_pinned {$int} NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME,
            FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE SET NULL
        )");
        if ($sqlite) {
            $db->exec('CREATE INDEX IF NOT EXISTS idx_announcements_pinned_created ON announcements(is_pinned, created_at)');
        }
    }

    // ------------------------------------------------------------------
    // Okuma
    // ------------------------------------------------------------------

    /**
     * Duyurular: sabitlenenler önce, sonra en yeni.
     * $filters: category (CATEGORIES anahtarı), q (başlık/metin araması), limit
     */
    public static function all(array $filters = []): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['category']) && isset(self::CATEGORIES[$filters['category']])) {
            $where[] = 'a.category = :category';
            $params[':category'] = $filters['category'];
        }
        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(a.title LIKE :q1 OR a.body LIKE :q2 OR a.title_en LIKE :q3 OR a.body_en LIKE :q4)';
            $like = '%' . $q . '%'; // kullanıcının yazdığı % ve _ joker olarak kalır (yalnızca arama)
            $params += [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
        }
        $sql = 'SELECT a.*, u.name AS author_name, u.role AS author_role FROM announcements a
                LEFT JOIN users u ON u.id = a.created_by_user_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY a.is_pinned DESC, a.created_at DESC, a.id DESC';
        if (!empty($filters['limit'])) {
            $sql .= ' LIMIT ' . max(1, (int)$filters['limit']);
        }
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'formatRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public static function find(int $id): ?array
    {
        $stmt = self::getDb()->prepare(
            'SELECT a.*, u.name AS author_name, u.role AS author_role FROM announcements a
             LEFT JOIN users u ON u.id = a.created_by_user_id WHERE a.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? self::formatRow($row) : null;
    }

    private static function formatRow(array $row): array
    {
        $row['id'] = (int)$row['id'];
        $row['is_pinned'] = (int)($row['is_pinned'] ?? 0) === 1;
        return $row;
    }

    // ------------------------------------------------------------------
    // Yetki
    // ------------------------------------------------------------------

    /** Yayınlama: aktif akademisyen veya admin (doğrulama zorunluysa akademisyenin e-postası doğrulanmış olmalı) */
    public static function canCreate(?array $user): bool
    {
        if (!$user || ($user['status'] ?? 'active') !== 'active') {
            return false;
        }
        $role = $user['role'] ?? '';
        if ($role === 'admin') {
            return true;
        }
        return $role === 'faculty' && \App\Middlewares\AuthMiddleware::emailVerifiedOrNotRequired($user);
    }

    /** Düzenleme, sabitleme ve silme: duyuruyu yazan (hâlâ akademisyense) veya admin */
    public static function canManage(array $announcement, ?array $user): bool
    {
        if (!$user || ($user['status'] ?? 'active') !== 'active') {
            return false;
        }
        if (($user['role'] ?? '') === 'admin') {
            return true;
        }
        return ($user['role'] ?? '') === 'faculty'
            && (int)($announcement['created_by_user_id'] ?? 0) === (int)$user['id'];
    }

    // ------------------------------------------------------------------
    // Doğrulama ve yazma
    // ------------------------------------------------------------------

    public static function normalize(array $input): array
    {
        $text = static fn (string $key): string => trim((string)($input[$key] ?? ''));
        return [
            'title'     => $text('title'),
            'title_en'  => $text('title_en'),
            'body'      => $text('body'),
            'body_en'   => $text('body_en'),
            'category'  => $text('category'),
            'link_url'  => $text('link_url'),
            'is_pinned' => ($input['is_pinned'] ?? '') === '1',
        ];
    }

    /** Alan hataları (alan -> mesaj) */
    public static function validate(array $data): array
    {
        $errors = [];
        $len = static fn (string $s): int => mb_strlen($s);
        if ($len($data['title']) < 3 || $len($data['title']) > self::TITLE_MAX) {
            $errors['title'] = __('Başlık 3–150 karakter olmalıdır.');
        }
        if ($data['title_en'] !== '' && $len($data['title_en']) > self::TITLE_MAX) {
            $errors['title_en'] = __('İngilizce başlık en fazla 150 karakter olabilir.');
        }
        if ($len($data['body']) < 10 || $len($data['body']) > self::BODY_MAX) {
            $errors['body'] = __('Duyuru metni 10–5000 karakter olmalıdır.');
        }
        if ($data['body_en'] !== '' && $len($data['body_en']) > self::BODY_MAX) {
            $errors['body_en'] = __('İngilizce metin en fazla 5000 karakter olabilir.');
        }
        if (!isset(self::CATEGORIES[$data['category']])) {
            $errors['category'] = __('Geçerli bir kategori seçin.');
        }
        if ($data['link_url'] !== '') {
            $scheme = strtolower((string)parse_url($data['link_url'], PHP_URL_SCHEME));
            if (!filter_var($data['link_url'], FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true) || $len($data['link_url']) > 255) {
                $errors['link_url'] = __('Bağlantı http:// veya https:// ile başlayan geçerli bir adres olmalıdır.');
            }
        }
        return $errors;
    }

    private static function columns(array $data): array
    {
        $nullable = static fn (string $v): ?string => $v === '' ? null : $v;
        return [
            ':title'     => $data['title'],
            ':title_en'  => $nullable($data['title_en']),
            ':body'      => $data['body'],
            ':body_en'   => $nullable($data['body_en']),
            ':category'  => $data['category'],
            ':link_url'  => $nullable($data['link_url']),
            ':is_pinned' => $data['is_pinned'] ? 1 : 0,
        ];
    }

    public static function create(array $data, int $userId): int
    {
        $db = self::getDb();
        $stmt = $db->prepare(
            'INSERT INTO announcements (created_by_user_id, title, title_en, body, body_en, category, link_url, is_pinned, created_at)
             VALUES (:uid, :title, :title_en, :body, :body_en, :category, :link_url, :is_pinned, :created_at)'
        );
        $stmt->execute(self::columns($data) + [':uid' => $userId, ':created_at' => gmdate('Y-m-d H:i:s')]);
        return (int)$db->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = self::getDb()->prepare(
            'UPDATE announcements SET title = :title, title_en = :title_en, body = :body, body_en = :body_en,
                category = :category, link_url = :link_url, is_pinned = :is_pinned, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute(self::columns($data) + [':id' => $id, ':updated_at' => gmdate('Y-m-d H:i:s')]);
    }

    public static function setPinned(int $id, bool $pinned): void
    {
        $stmt = self::getDb()->prepare('UPDATE announcements SET is_pinned = :p, updated_at = :at WHERE id = :id');
        $stmt->execute([':p' => $pinned ? 1 : 0, ':at' => gmdate('Y-m-d H:i:s'), ':id' => $id]);
    }

    public static function delete(int $id): void
    {
        self::getDb()->prepare('DELETE FROM announcements WHERE id = :id')->execute([':id' => $id]);
    }
}
