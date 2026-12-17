<?php
namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Event Model · Etkinlikler ve katılım kayıtları (ddd.md Bölüm 4.12 - events / event_attendees, Kural 9.17)
 *
 * Etkinlik saatleri İstanbul saatiyle (duvar saati) saklanır ve karşılaştırmalar da İstanbul saatine göre
 * yapılır. Sunucunun saat dilimi UTC olsa bile "yaklaşan / geçmiş" ayrımı doğru kalır.
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class Event
{
    public const TIMEZONE = 'Europe/Istanbul';

    /** Etkinlik türleri: anahtar -> Türkçe etiket (__() ile çevrilir) */
    public const TYPES = [
        'meetup'   => 'Mezun Buluşması',
        'career'   => 'Kariyer Günü',
        'seminar'  => 'Seminer / Söyleşi',
        'workshop' => 'Atölye',
    ];

    /** Katılım biçimleri: anahtar -> Türkçe etiket */
    public const FORMATS = [
        'in_person' => 'Yüz yüze',
        'online'    => 'Çevrim içi',
        'hybrid'    => 'Hibrit',
    ];

    public const TITLE_MAX = 120;
    public const DESCRIPTION_MAX = 5000;
    public const CAPACITY_MAX = 10000;

    private static bool $tablesChecked = false;

    private static function getDb(): PDO
    {
        self::ensureTables();
        return Database::connect();
    }

    /** events ve event_attendees tablolarını garanti eder (migrasyon 024 ile aynı şema, örnek veri hariç) */
    private static function ensureTables(): void
    {
        if (self::$tablesChecked) {
            return;
        }
        self::$tablesChecked = true;
        $db = Database::connect();
        $sqlite = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
        $int = $sqlite ? 'INTEGER' : 'INT';
        $db->exec("CREATE TABLE IF NOT EXISTS events (
            id {$id},
            created_by_user_id {$int},
            title VARCHAR(120) NOT NULL,
            title_en VARCHAR(120),
            description TEXT NOT NULL,
            description_en TEXT,
            event_type VARCHAR(20) NOT NULL DEFAULT 'meetup',
            format VARCHAR(20) NOT NULL DEFAULT 'in_person',
            location VARCHAR(150),
            online_url VARCHAR(255),
            starts_at DATETIME NOT NULL,
            ends_at DATETIME,
            capacity {$int},
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL,
            updated_at DATETIME,
            FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE SET NULL
        )");
        $db->exec("CREATE TABLE IF NOT EXISTS event_attendees (
            id {$id},
            event_id {$int} NOT NULL,
            user_id {$int} NOT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE (event_id, user_id),
            FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");
        if ($sqlite) {
            $db->exec('CREATE INDEX IF NOT EXISTS idx_events_starts_at ON events(starts_at)');
            $db->exec('CREATE INDEX IF NOT EXISTS idx_event_attendees_user ON event_attendees(user_id)');
        }
    }

    /** Şu an, İstanbul saatiyle "Y-m-d H:i:s" */
    public static function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::TIMEZONE)))->format('Y-m-d H:i:s');
    }

    // ------------------------------------------------------------------
    // Okuma
    // ------------------------------------------------------------------

    /** Ortak SELECT: düzenleyici adı ve katılımcı sayısı; $userId verilirse "going" (katılıyor mu) */
    private static function baseSelect(?int $userId): string
    {
        $going = $userId !== null
            ? '(SELECT COUNT(*) FROM event_attendees g WHERE g.event_id = e.id AND g.user_id = :uid) AS going'
            : '0 AS going';
        return "SELECT e.*, u.name AS organizer_name,
                       (SELECT COUNT(*) FROM event_attendees a WHERE a.event_id = e.id) AS attendee_count,
                       {$going}
                FROM events e
                LEFT JOIN users u ON u.id = e.created_by_user_id";
    }

    /**
     * Yaklaşan (bitmemiş) etkinlikler, en yakın önce. İptal edilenler de listede kalır (etiketle gösterilir).
     * $filters: type (TYPES anahtarı), mine (true ise yalnızca $userId'nin katılacakları), limit
     */
    public static function upcoming(array $filters = [], ?int $userId = null): array
    {
        $where = ['COALESCE(e.ends_at, e.starts_at) >= :now'];
        $params = [':now' => self::now()];
        if (!empty($filters['type']) && isset(self::TYPES[$filters['type']])) {
            $where[] = 'e.event_type = :type';
            $params[':type'] = $filters['type'];
        }
        if (!empty($filters['mine']) && $userId !== null) {
            $where[] = 'e.id IN (SELECT event_id FROM event_attendees WHERE user_id = :mine_uid)';
            $params[':mine_uid'] = $userId;
        }
        if (!empty($filters['active_only'])) {
            $where[] = "e.status = 'active'";
        }
        $sql = self::baseSelect($userId) . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY e.starts_at ASC, e.id ASC';
        if (!empty($filters['limit'])) {
            $sql .= ' LIMIT ' . max(1, (int)$filters['limit']);
        }
        if ($userId !== null) {
            $params[':uid'] = $userId;
        }
        return self::fetchAll($sql, $params);
    }

    /** Geçmiş (bitmiş) etkinlikler, en yeni önce */
    public static function past(array $filters = [], ?int $userId = null, int $limit = 12): array
    {
        $where = ['COALESCE(e.ends_at, e.starts_at) < :now'];
        $params = [':now' => self::now()];
        if (!empty($filters['type']) && isset(self::TYPES[$filters['type']])) {
            $where[] = 'e.event_type = :type';
            $params[':type'] = $filters['type'];
        }
        if (!empty($filters['mine']) && $userId !== null) {
            $where[] = 'e.id IN (SELECT event_id FROM event_attendees WHERE user_id = :mine_uid)';
            $params[':mine_uid'] = $userId;
        }
        if ($userId !== null) {
            $params[':uid'] = $userId;
        }
        $sql = self::baseSelect($userId) . ' WHERE ' . implode(' AND ', $where)
            . ' ORDER BY e.starts_at DESC, e.id DESC LIMIT ' . max(1, $limit);
        return self::fetchAll($sql, $params);
    }

    public static function find(int $id, ?int $userId = null): ?array
    {
        $params = [':id' => $id];
        if ($userId !== null) {
            $params[':uid'] = $userId;
        }
        $rows = self::fetchAll(self::baseSelect($userId) . ' WHERE e.id = :id', $params);
        return $rows[0] ?? null;
    }

    /** Katılımcılar (kayıt sırasına göre): id, name, role */
    public static function attendees(int $eventId): array
    {
        $stmt = self::getDb()->prepare(
            'SELECT u.id, u.name, u.role FROM event_attendees a
             JOIN users u ON u.id = a.user_id
             WHERE a.event_id = :id ORDER BY a.created_at ASC, a.id ASC'
        );
        $stmt->execute([':id' => $eventId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function fetchAll(string $sql, array $params): array
    {
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'formatRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private static function formatRow(array $row): array
    {
        $row['id'] = (int)$row['id'];
        $row['attendee_count'] = (int)($row['attendee_count'] ?? 0);
        $row['going'] = (int)($row['going'] ?? 0) > 0;
        $row['capacity'] = $row['capacity'] !== null && $row['capacity'] !== '' ? (int)$row['capacity'] : null;
        return $row;
    }

    // ------------------------------------------------------------------
    // Durum
    // ------------------------------------------------------------------

    public static function isCancelled(array $event): bool
    {
        return ($event['status'] ?? 'active') === 'cancelled';
    }

    /** Başladı mı (başlangıç saati geçti mi) */
    public static function hasStarted(array $event): bool
    {
        return (string)$event['starts_at'] <= self::now();
    }

    /** Bitti mi (bitiş, yoksa başlangıç saati geçti mi) */
    public static function isPast(array $event): bool
    {
        return (string)($event['ends_at'] ?: $event['starts_at']) < self::now();
    }

    public static function isFull(array $event): bool
    {
        return $event['capacity'] !== null && (int)$event['attendee_count'] >= (int)$event['capacity'];
    }

    /** Kalan yer (kontenjansız etkinlikte null) */
    public static function spotsLeft(array $event): ?int
    {
        return $event['capacity'] === null ? null : max(0, (int)$event['capacity'] - (int)$event['attendee_count']);
    }

    /** Kayıt olunabilir mi: aktif, başlamamış ve kontenjan dolmamış */
    public static function isOpenForRsvp(array $event): bool
    {
        return !self::isCancelled($event) && !self::hasStarted($event) && !self::isFull($event);
    }

    // ------------------------------------------------------------------
    // Yetki
    // ------------------------------------------------------------------

    /** Etkinlik oluşturma: aktif akademisyen veya admin (doğrulama zorunluysa e-posta doğrulanmış olmalı, admin hariç) */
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

    /** Düzenleme, iptal ve silme: etkinliği oluşturan (hâlâ akademisyense) veya admin */
    public static function canManage(array $event, ?array $user): bool
    {
        if (!$user || ($user['status'] ?? 'active') !== 'active') {
            return false;
        }
        if (($user['role'] ?? '') === 'admin') {
            return true;
        }
        return ($user['role'] ?? '') === 'faculty'
            && (int)($event['created_by_user_id'] ?? 0) === (int)$user['id'];
    }

    // ------------------------------------------------------------------
    // Doğrulama ve yazma
    // ------------------------------------------------------------------

    /** Formdan gelen değerleri temizler (tarih alanları "2027-01-14T13:00" -> "2027-01-14 13:00:00") */
    public static function normalize(array $input): array
    {
        $text = static fn (string $key): string => trim((string)($input[$key] ?? ''));
        return [
            'title'          => $text('title'),
            'title_en'       => $text('title_en'),
            'description'    => $text('description'),
            'description_en' => $text('description_en'),
            'event_type'     => $text('event_type'),
            'format'         => $text('format'),
            'location'       => $text('location'),
            'online_url'     => $text('online_url'),
            'starts_at'      => self::normalizeDateTime($text('starts_at')),
            'ends_at'        => self::normalizeDateTime($text('ends_at')),
            'capacity'       => $text('capacity'),
        ];
    }

    /** "2027-01-14T13:00" veya "2027-01-14 13:00(:00)" -> "2027-01-14 13:00:00", geçersizse olduğu gibi */
    private static function normalizeDateTime(string $value): string
    {
        if ($value === '') {
            return '';
        }
        $value = str_replace('T', ' ', $value);
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $dt = \DateTime::createFromFormat('!' . $format, $value);
            if ($dt !== false && $dt->format($format) === $value) {
                return $dt->format('Y-m-d H:i:00');
            }
        }
        return $value;
    }

    private static function isValidDateTime(string $value): bool
    {
        $dt = \DateTime::createFromFormat('!Y-m-d H:i:s', $value);
        return $dt !== false && $dt->format('Y-m-d H:i:s') === $value;
    }

    /**
     * Alan hataları (alan -> mesaj). $existing: düzenlenen etkinlik (yeni etkinlikte null).
     *  - Başlık 3–120, açıklama 10–5000 karakter. İngilizce alanlar isteğe bağlı (aynı sınırlar).
     *  - Yüz yüze ve hibritte yer, çevrim içi ve hibritte http(s) bağlantı zorunlu.
     *  - Başlangıç geçerli bir tarih. Yeni etkinlik ve tarihi değiştirilen etkinlik geçmişe konamaz.
     *  - Bitiş isteğe bağlı, başlangıçtan sonra olmalı.
     *  - Kontenjan isteğe bağlı, 1–10000 ve mevcut katılımcı sayısından az olamaz.
     */
    public static function validate(array $data, ?array $existing = null): array
    {
        $errors = [];
        $len = static fn (string $s): int => mb_strlen($s);

        if ($len($data['title']) < 3 || $len($data['title']) > self::TITLE_MAX) {
            $errors['title'] = __('Başlık 3–120 karakter olmalıdır.');
        }
        if ($data['title_en'] !== '' && $len($data['title_en']) > self::TITLE_MAX) {
            $errors['title_en'] = __('İngilizce başlık en fazla 120 karakter olabilir.');
        }
        if ($len($data['description']) < 10 || $len($data['description']) > self::DESCRIPTION_MAX) {
            $errors['description'] = __('Açıklama 10–5000 karakter olmalıdır.');
        }
        if ($data['description_en'] !== '' && $len($data['description_en']) > self::DESCRIPTION_MAX) {
            $errors['description_en'] = __('İngilizce açıklama en fazla 5000 karakter olabilir.');
        }
        if (!isset(self::TYPES[$data['event_type']])) {
            $errors['event_type'] = __('Geçerli bir etkinlik türü seçin.');
        }
        if (!isset(self::FORMATS[$data['format']])) {
            $errors['format'] = __('Geçerli bir katılım biçimi seçin.');
        } else {
            if ($data['format'] !== 'online' && $data['location'] === '') {
                $errors['location'] = __('Yüz yüze ve hibrit etkinlikler için yer girin.');
            }
            if ($data['format'] !== 'in_person' && $data['online_url'] === '') {
                $errors['online_url'] = __('Çevrim içi ve hibrit etkinlikler için katılım bağlantısı girin.');
            }
        }
        if ($len($data['location']) > 150) {
            $errors['location'] = __('Yer en fazla 150 karakter olabilir.');
        }
        if ($data['online_url'] !== '') {
            $scheme = strtolower((string)parse_url($data['online_url'], PHP_URL_SCHEME));
            if (!filter_var($data['online_url'], FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true) || $len($data['online_url']) > 255) {
                $errors['online_url'] = __('Bağlantı http:// veya https:// ile başlayan geçerli bir adres olmalıdır.');
            }
        }

        if (!self::isValidDateTime($data['starts_at'])) {
            $errors['starts_at'] = __('Geçerli bir başlangıç tarihi ve saati girin.');
        } else {
            $changed = $existing === null || (string)$existing['starts_at'] !== $data['starts_at'];
            if ($changed && $data['starts_at'] <= self::now()) {
                $errors['starts_at'] = __('Başlangıç zamanı ileri bir tarih olmalıdır.');
            }
        }
        if ($data['ends_at'] !== '') {
            if (!self::isValidDateTime($data['ends_at'])) {
                $errors['ends_at'] = __('Geçerli bir bitiş tarihi ve saati girin.');
            } elseif (!isset($errors['starts_at']) && $data['ends_at'] <= $data['starts_at']) {
                $errors['ends_at'] = __('Bitiş zamanı başlangıçtan sonra olmalıdır.');
            }
        }

        if ($data['capacity'] !== '') {
            if (!ctype_digit($data['capacity']) || (int)$data['capacity'] < 1 || (int)$data['capacity'] > self::CAPACITY_MAX) {
                $errors['capacity'] = __('Kontenjan 1 ile 10000 arasında bir sayı olmalıdır.');
            } elseif ($existing !== null && (int)$data['capacity'] < (int)$existing['attendee_count']) {
                $errors['capacity'] = __('Kontenjan, kayıtlı katılımcı sayısından ({count}) az olamaz.', ['count' => (int)$existing['attendee_count']]);
            }
        }
        return $errors;
    }

    /** Doğrulanmış veriyi veritabanı değerlerine çevirir (boş isteğe bağlı alanlar NULL) */
    private static function columns(array $data): array
    {
        $nullable = static fn (string $v): ?string => $v === '' ? null : $v;
        return [
            ':title'          => $data['title'],
            ':title_en'       => $nullable($data['title_en']),
            ':description'    => $data['description'],
            ':description_en' => $nullable($data['description_en']),
            ':event_type'     => $data['event_type'],
            ':format'         => $data['format'],
            // Çevrim içi etkinlikte yer, yüz yüze etkinlikte bağlantı saklanmaz
            ':location'       => $data['format'] === 'online' ? null : $nullable($data['location']),
            ':online_url'     => $data['format'] === 'in_person' ? null : $nullable($data['online_url']),
            ':starts_at'      => $data['starts_at'],
            ':ends_at'        => $nullable($data['ends_at']),
            ':capacity'       => $data['capacity'] === '' ? null : (int)$data['capacity'],
        ];
    }

    public static function create(array $data, int $userId): int
    {
        $db = self::getDb();
        $stmt = $db->prepare(
            'INSERT INTO events (created_by_user_id, title, title_en, description, description_en, event_type, format,
                                 location, online_url, starts_at, ends_at, capacity, status, created_at)
             VALUES (:uid, :title, :title_en, :description, :description_en, :event_type, :format,
                     :location, :online_url, :starts_at, :ends_at, :capacity, \'active\', :created_at)'
        );
        $stmt->execute(self::columns($data) + [':uid' => $userId, ':created_at' => self::now()]);
        return (int)$db->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = self::getDb()->prepare(
            'UPDATE events SET title = :title, title_en = :title_en, description = :description,
                description_en = :description_en, event_type = :event_type, format = :format,
                location = :location, online_url = :online_url, starts_at = :starts_at, ends_at = :ends_at,
                capacity = :capacity, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute(self::columns($data) + [':id' => $id, ':updated_at' => self::now()]);
    }

    public static function setStatus(int $id, string $status): void
    {
        $stmt = self::getDb()->prepare('UPDATE events SET status = :status, updated_at = :at WHERE id = :id');
        $stmt->execute([':status' => $status === 'cancelled' ? 'cancelled' : 'active', ':at' => self::now(), ':id' => $id]);
    }

    public static function delete(int $id): void
    {
        $db = self::getDb();
        // Kayıtlar ON DELETE CASCADE ile de silinir; yabancı anahtar desteği kapalı bir veritabanında da temiz kalsın
        $db->prepare('DELETE FROM event_attendees WHERE event_id = :id')->execute([':id' => $id]);
        $db->prepare('DELETE FROM events WHERE id = :id')->execute([':id' => $id]);
    }

    // ------------------------------------------------------------------
    // Katılım
    // ------------------------------------------------------------------

    /**
     * "Katılacağım". Kontenjan kontrolü ekleme ile aynı sorguda yapılır: iki kişi aynı anda son yere
     * kayıt olmaya çalışırsa yalnızca biri eklenir. Eklendiyse true.
     */
    public static function attend(int $eventId, int $userId): bool
    {
        $db = self::getDb();
        $stmt = $db->prepare(
            'INSERT INTO event_attendees (event_id, user_id, created_at)
             SELECT e.id, :uid, :at FROM events e
             WHERE e.id = :eid
               AND NOT EXISTS (SELECT 1 FROM event_attendees x WHERE x.event_id = e.id AND x.user_id = :uid2)
               AND (e.capacity IS NULL OR (SELECT COUNT(*) FROM event_attendees c WHERE c.event_id = e.id) < e.capacity)'
        );
        $stmt->execute([':uid' => $userId, ':uid2' => $userId, ':at' => self::now(), ':eid' => $eventId]);
        return $stmt->rowCount() > 0;
    }

    public static function leave(int $eventId, int $userId): void
    {
        $stmt = self::getDb()->prepare('DELETE FROM event_attendees WHERE event_id = :eid AND user_id = :uid');
        $stmt->execute([':eid' => $eventId, ':uid' => $userId]);
    }

    // ------------------------------------------------------------------
    // Takvim dosyası (.ics)
    // ------------------------------------------------------------------

    /**
     * RFC 5545 takvim dosyası. Saatler UTC'ye çevrilir (her takvim uygulaması doğru gösterir).
     * Bağlantı yalnızca $includeUrl true ise (katılımcı veya düzenleyici) eklenir.
     */
    public static function toIcs(array $event, string $pageUrl, bool $includeUrl): string
    {
        $tz = new DateTimeZone(self::TIMEZONE);
        $utc = new DateTimeZone('UTC');
        $stamp = static fn (string $at): string => (new DateTimeImmutable($at, $tz))->setTimezone($utc)->format('Ymd\THis\Z');
        $start = (string)$event['starts_at'];
        $end = (string)($event['ends_at'] ?: (new DateTimeImmutable($start, $tz))->modify('+1 hour')->format('Y-m-d H:i:s'));
        $escape = static fn (string $s): string => str_replace(["\\", ';', ',', "\r\n", "\n"], ["\\\\", '\;', '\,', '\n', '\n'], $s);

        $description = \App\Core\Lang::field($event, 'description') . "\n\n" . $pageUrl;
        $location = $event['format'] === 'online' ? __('Çevrim içi') : (string)$event['location'];
        if ($includeUrl && !empty($event['online_url'])) {
            $description .= "\n" . $event['online_url'];
            if ($event['format'] === 'online') {
                $location = (string)$event['online_url'];
            }
        }

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Alumni Tracking System//Events//TR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:event-' . (int)$event['id'] . '@alumni-tracking-system',
            'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART:' . $stamp($start),
            'DTEND:' . $stamp($end),
            'SUMMARY:' . $escape(\App\Core\Lang::field($event, 'title')),
            'DESCRIPTION:' . $escape($description),
            'LOCATION:' . $escape($location),
            'URL:' . $pageUrl,
            'STATUS:' . (self::isCancelled($event) ? 'CANCELLED' : 'CONFIRMED'),
            'END:VEVENT',
            'END:VCALENDAR',
        ];
        // RFC 5545: satırlar en fazla 75 bayt, devam satırı bir boşlukla başlar
        $folded = array_map(static function (string $line): string {
            $out = '';
            $limit = 75;
            while (strlen($line) > $limit) {
                $cut = $limit;
                $limit = 74; // devam satırındaki baştaki boşluk da sayılır
                while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                    $cut--; // UTF-8 karakterini bölme
                }
                $out .= substr($line, 0, $cut) . "\r\n ";
                $line = substr($line, $cut);
            }
            return $out . $line;
        }, $lines);
        return implode("\r\n", $folded) . "\r\n";
    }
}
