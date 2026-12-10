<?php
namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Skill Model (MVC - Model Katmanı) · ddd.md Bölüm 4.4 - skills / user_skills (çoka-çok)
 *
 * Tablolar 005 migrasyonundan beri vardı ancak arayüzde kullanılmıyordu (Hafta 14 geri bildirim):
 * mezun profilinde yetenek rozetleri gösterilir, profil düzenleme formunda virgülle ayrılmış
 * liste olarak güncellenir.
 *
 * İş kuralları (ddd.md Kural 9.10):
 *   - Kullanıcı başına en fazla 15 yetenek; her biri 2-40 karakter
 *   - Büyük/küçük harf farkı aynı yetenek sayılır ("php" ve "PHP" tek kayıt)
 *   - Var olan yetenek yeniden kullanılır, yoksa skills tablosuna eklenir
 *
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class Skill
{
    public const MAX_PER_USER = 15;
    public const NAME_MIN = 2;
    public const NAME_MAX = 40;

    private static function getDb(): PDO
    {
        return Database::connect();
    }

    /** Kullanıcının yetenek adları (eklenme sırasıyla) */
    public static function forUser(int $userId): array
    {
        $stmt = self::getDb()->prepare("
            SELECT s.name FROM user_skills us
            JOIN skills s ON s.id = us.skill_id
            WHERE us.user_id = :user
            ORDER BY us.id ASC
        ");
        $stmt->execute([':user' => $userId]);
        return array_column($stmt->fetchAll() ?: [], 'name');
    }

    /** Büyük/küçük harf ve Türkçe karakter duyarsız karşılaştırma anahtarı */
    private static function key(string $name): string
    {
        return mb_strtolower(strtr($name, ['İ' => 'i', 'I' => 'ı']), 'UTF-8');
    }

    /**
     * "PHP, SQL , docker" girdisini doğrular ve temizlenmiş listeye çevirir.
     * @return array{0: string[], 1: ?string} [yetenekler, hata mesajı]
     */
    public static function parse(string $input): array
    {
        $skills = [];
        $seen = [];
        foreach (explode(',', $input) as $raw) {
            $name = trim((string)preg_replace('/\s+/u', ' ', $raw));
            if ($name === '') {
                continue;
            }
            $len = mb_strlen($name);
            if ($len < self::NAME_MIN || $len > self::NAME_MAX) {
                return [[], __('Her yetenek {min}-{max} karakter olmalıdır ("{name}").', [
                    'min' => self::NAME_MIN, 'max' => self::NAME_MAX, 'name' => mb_substr($name, 0, 50),
                ])];
            }
            $key = self::key($name);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $skills[] = $name;
        }
        if (count($skills) > self::MAX_PER_USER) {
            return [[], __('En fazla {max} yetenek ekleyebilirsiniz.', ['max' => self::MAX_PER_USER])];
        }
        return [$skills, null];
    }

    /** Kullanıcının yetenek listesini verilen listeyle değiştirir */
    public static function syncForUser(int $userId, array $names): void
    {
        $db = self::getDb();
        $existing = [];
        foreach ($db->query("SELECT id, name FROM skills")->fetchAll() ?: [] as $row) {
            $existing[self::key($row['name'])] = (int)$row['id'];
        }

        $db->beginTransaction();
        try {
            $db->prepare("DELETE FROM user_skills WHERE user_id = :user")->execute([':user' => $userId]);
            $insertSkill = $db->prepare("INSERT INTO skills (name, category) VALUES (:name, 'Genel')");
            $link = $db->prepare("INSERT INTO user_skills (user_id, skill_id) VALUES (:user, :skill)");
            foreach ($names as $name) {
                $key = self::key($name);
                if (!isset($existing[$key])) {
                    $insertSkill->execute([':name' => $name]);
                    $existing[$key] = (int)$db->lastInsertId();
                }
                $link->execute([':user' => $userId, ':skill' => $existing[$key]]);
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
