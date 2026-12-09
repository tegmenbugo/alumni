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
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class Profile
{
    /** Kullanıcının düzenleyebildiği alanlar */
    public const FIELDS = ['bio', 'city', 'linkedin_url', 'github_url'];

    public const BIO_MAX = 500;
    public const CITY_MAX = 100;

    private static function getDb(): PDO
    {
        return Database::connect();
    }

    /**
     * Kullanıcının profili (yoksa boş alanlarla döner).
     */
    public static function forUser(int $userId): array
    {
        $empty = ['user_id' => $userId, 'bio' => null, 'city' => null, 'linkedin_url' => null, 'github_url' => null];

        try {
            $stmt = self::getDb()->prepare("
                SELECT user_id, bio, city, linkedin_url, github_url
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
        $clean = array_intersect_key($clean, array_flip(self::FIELDS));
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
}
