<?php
namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Profile Model (MVC - Model Katmanı) · ddd.md Bölüm 4.2 - profiles (users ile 1:1)
 *
 * Mezunun genişletilmiş profil bilgileri: kısa biyografi, şehir, LinkedIn ve GitHub bağlantıları.
 * Tablo 002 migrasyonundan beri vardı ancak arayüzde kullanılmıyordu (Hafta 13 · Feedback 4).
 *
 * İş kuralları (ddd.md Kural 9.9):
 *   - bio en fazla 500, city en fazla 100 karakter
 *   - linkedin_url yalnızca linkedin.com, github_url yalnızca github.com adresi olabilir
 *     ("linkedin.com/in/ad" gibi şemasız girişler https:// ile tamamlanır)
 *   - Boş bırakılan alan NULL olarak saklanır; kullanıcı başına tek profil satırı (UNIQUE user_id)
 *
 * Mentorluk (Hafta 14, ddd.md Kural 9.15): is_mentor + mentor_topics (migrasyon 021)
 *   - Formda her konu ayrı kutucuktur (mentor_topic_<anahtar>=1)
 *   - Yalnızca mezun, akademisyen ve admin mentor olabilir (öğrenci olamaz)
 *   - Mentor olan en az 1, en fazla 5 konu seçer. Konular sabit listeden gelir (MENTOR_TOPICS),
 *     veritabanında virgülle ayrılmış anahtarlar olarak saklanır
 *   - Sütunlar yoksa (migrasyon uygulanmamış yerel veritabanı) özellik kapalı sayılır
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class Profile
{
    /** Kullanıcının düzenleyebildiği alanlar */
    public const FIELDS = ['bio', 'city', 'linkedin_url', 'github_url'];

    public const BIO_MAX = 500;
    public const CITY_MAX = 100;

    /** Mentorluk konuları: anahtar => Türkçe etiket (gösterimde __() ile çevrilir) */
    public const MENTOR_TOPICS = [
        'cv'               => 'CV ve başvuru',
        'interview'        => 'Mülakat hazırlığı',
        'career'           => 'Kariyer planlama',
        'internship'       => 'Staj bulma',
        'software'         => 'Yazılım ve teknoloji',
        'data'             => 'Veri ve analitik',
        'finance'          => 'Finans ve bankacılık',
        'consulting'       => 'Danışmanlık',
        'entrepreneurship' => 'Girişimcilik',
        'academia'         => 'Akademik kariyer',
        'abroad'           => 'Yurt dışında kariyer',
    ];
    public const MENTOR_TOPICS_MAX = 5;
    public const MENTOR_ROLES = ['alumnus', 'faculty', 'admin'];

    private static ?bool $mentorEnabled = null;

    private static function getDb(): PDO
    {
        return Database::connect();
    }

    /**
     * Kullanıcının profili (yoksa boş alanlarla döner).
     */
    public static function forUser(int $userId): array
    {
        $empty = ['user_id' => $userId, 'bio' => null, 'city' => null, 'linkedin_url' => null, 'github_url' => null,
                  'is_mentor' => 0, 'mentor_topics' => null];

        try {
            $mentorCols = self::mentorEnabled() ? ', is_mentor, mentor_topics' : '';
            $stmt = self::getDb()->prepare("
                SELECT user_id, bio, city, linkedin_url, github_url{$mentorCols}
                FROM profiles WHERE user_id = :user_id LIMIT 1
            ");
            $stmt->execute([':user_id' => $userId]);
            $row = $stmt->fetch();
        } catch (\PDOException $e) {
            return $empty; // profiles tablosu henüz yoksa sayfa yine açılır
        }

        return $row ? array_merge($empty, $row) : $empty;
    }

    /**
     * Veriyi doğrular ve normalize eder.
     * @return array{0: array, 1: array} [temiz veri, hatalar (alan => mesaj)]
     */
    public static function validate(array $data): array
    {
        $clean = [];
        $errors = [];

        if (array_key_exists('bio', $data)) {
            $bio = trim((string)$data['bio']);
            if (mb_strlen($bio) > self::BIO_MAX) {
                $errors['bio'] = __('Biyografi en fazla {max} karakter olabilir.', ['max' => self::BIO_MAX]);
            }
            $clean['bio'] = $bio !== '' ? $bio : null;
        }

        if (array_key_exists('city', $data)) {
            $city = trim((string)$data['city']);
            if (mb_strlen($city) > self::CITY_MAX) {
                $errors['city'] = __('Şehir en fazla {max} karakter olabilir.', ['max' => self::CITY_MAX]);
            }
            $clean['city'] = $city !== '' ? $city : null;
        }

        foreach (['linkedin_url' => ['linkedin.com', 'LinkedIn', 'https://www.linkedin.com/in/ad-soyad'],
                  'github_url'   => ['github.com', 'GitHub', 'https://github.com/kullanici-adi']] as $field => [$host, $label, $example]) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $url = trim((string)$data[$field]);
            if ($url === '') {
                $clean[$field] = null;
                continue;
            }
            if (!preg_match('#^https?://#i', $url)) {
                $url = 'https://' . $url;
            }
            $urlHost = strtolower((string)parse_url($url, PHP_URL_HOST));
            $hostOk = $urlHost === $host || str_ends_with($urlHost, '.' . $host);
            if (!filter_var($url, FILTER_VALIDATE_URL) || !$hostOk || mb_strlen($url) > 255) {
                $errors[$field] = __('{label} adresi geçerli bir {host} bağlantısı olmalıdır (örn: {example}).', ['label' => $label, 'host' => $host, 'example' => $example]);
            }
            $clean[$field] = $url;
        }

        return [$clean, $errors];
    }

    /**
     * Profili oluşturur veya günceller (yalnızca verilen alanlar değişir).
     */
    public static function save(int $userId, array $clean): array
    {
        $allowed = self::FIELDS;
        if (self::mentorEnabled()) {
            $allowed = array_merge($allowed, ['is_mentor', 'mentor_topics']);
        }
        $clean = array_intersect_key($clean, array_flip($allowed));
        if ($clean === []) {
            return self::forUser($userId);
        }

        $db = self::getDb();
        $exists = $db->prepare("SELECT 1 FROM profiles WHERE user_id = :user_id");
        $exists->execute([':user_id' => $userId]);

        $params = [':user_id' => $userId];
        foreach ($clean as $field => $value) {
            $params[':' . $field] = $value;
        }

        if ($exists->fetchColumn()) {
            $set = implode(', ', array_map(static fn ($f) => "{$f} = :{$f}", array_keys($clean)));
            $db->prepare("UPDATE profiles SET {$set} WHERE user_id = :user_id")->execute($params);
        } else {
            $cols = implode(', ', array_keys($clean));
            $vals = implode(', ', array_map(static fn ($f) => ':' . $f, array_keys($clean)));
            $db->prepare("INSERT INTO profiles (user_id, {$cols}) VALUES (:user_id, {$vals})")->execute($params);
        }

        return self::forUser($userId);
    }

    // -------------------------------------------------------------------------
    // MENTORLUK (Hafta 14)
    // -------------------------------------------------------------------------

    /** profiles tablosunda mentorluk sütunları var mı? (migrasyon 021) */
    public static function mentorEnabled(): bool
    {
        if (self::$mentorEnabled !== null) {
            return self::$mentorEnabled;
        }
        try {
            $db = self::getDb();
            if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
                $cols = array_column($db->query("PRAGMA table_info(profiles)")->fetchAll(PDO::FETCH_ASSOC), 'name');
            } else {
                $cols = $db->query("SHOW COLUMNS FROM profiles")->fetchAll(PDO::FETCH_COLUMN);
            }
            return self::$mentorEnabled = in_array('is_mentor', $cols, true) && in_array('mentor_topics', $cols, true);
        } catch (\PDOException $e) {
            return self::$mentorEnabled = false;
        }
    }

    /** Rol mentor olabilir mi? */
    public static function canMentor(?string $role): bool
    {
        return in_array($role, self::MENTOR_ROLES, true);
    }

    /** Saklanan "cv,interview" metnini geçerli anahtar listesine çevirir */
    public static function mentorTopicKeys(?string $stored): array
    {
        $keys = array_map('trim', explode(',', (string)$stored));
        return array_values(array_intersect(array_keys(self::MENTOR_TOPICS), $keys));
    }

    /** Konu anahtarlarının (çevrilmiş) etiketleri */
    public static function mentorTopicLabels(?string $stored): array
    {
        return array_map(static fn (string $k): string => __(self::MENTOR_TOPICS[$k]), self::mentorTopicKeys($stored));
    }

    /**
     * Mentorluk alanlarını doğrular. Formda mentorluk bölümü yoksa (mentor_form gönderilmediyse) hiçbir şey değişmez.
     * @return array{0: array, 1: array} [temiz veri (is_mentor, mentor_topics), hatalar]
     */
    public static function validateMentor(array $post, ?string $role): array
    {
        if (!self::mentorEnabled() || empty($post['mentor_form'])) {
            return [[], []];
        }
        if (!self::canMentor($role)) {
            return [['is_mentor' => 0, 'mentor_topics' => null], []];
        }

        $isMentor = !empty($post['is_mentor']) ? 1 : 0;
        $topics = self::postedTopicKeys($post);

        $errors = [];
        if ($isMentor && $topics === []) {
            $errors['mentor_topics'] = __('Mentorluk yapabileceğiniz en az bir konu seçin.');
        } elseif (count($topics) > self::MENTOR_TOPICS_MAX) {
            $errors['mentor_topics'] = __('En fazla {max} mentorluk konusu seçebilirsiniz.', ['max' => self::MENTOR_TOPICS_MAX]);
        }

        return [['is_mentor' => $isMentor, 'mentor_topics' => $isMentor && $topics ? implode(',', $topics) : null], $errors];
    }

    /**
     * Formda işaretlenen konular. Her konu ayrı bir kutucuktur (mentor_topic_cv=1): Security::normalizeRequestInput()
     * dizi parametrelerini (mentor_topics[]) boşalttığı için dizi kullanılmaz.
     */
    public static function postedTopicKeys(array $post): array
    {
        return array_values(array_filter(array_keys(self::MENTOR_TOPICS), static fn (string $k): bool => !empty($post['mentor_topic_' . $k])));
    }

    /** Aktif mentor sayısı (ana sayfa) */
    public static function mentorCount(): int
    {
        if (!self::mentorEnabled()) {
            return 0;
        }
        $roles = "'" . implode("','", self::MENTOR_ROLES) . "'";
        return (int)self::getDb()->query("
            SELECT COUNT(*) FROM profiles p JOIN users u ON u.id = p.user_id
            WHERE p.is_mentor = 1 AND u.status = 'active' AND u.role IN ({$roles})
        ")->fetchColumn();
    }
}
