<?php
namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * JobApplication Model (MVC - Model Katmanı)
 * İş ilanlarına yapılan başvuruları, aday değerlendirme durumlarını ve ilişkilerini yönetir.
 * 
 * İlişkiler (Relationships):
 *   - BelongsTo: JobPosting (job_posting_id -> job_postings.id)
 *   - BelongsTo: User (applicant_user_id -> users.id)
 */
class JobApplication
{
    private static function getDb(): PDO
    {
        // Sorgular jp.title_en sütununu okur (migrasyon 015); eksikse önce eklenir
        JobPosting::ensureEnglishColumns();
        return Database::connect();
    }

    // =========================================================================
    // İLİŞKİLER (RELATIONSHIPS)
    // =========================================================================

    /**
     * RELATIONSHIP: BelongsTo JobPosting
     * Başvurulan iş ilanının detaylarını getirir.
     */
    public static function jobPosting(int $applicationId): ?array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT jp.* 
            FROM job_postings jp
            INNER JOIN job_applications ja ON jp.id = ja.job_posting_id
            WHERE ja.id = :id
        ");
        $stmt->execute([':id' => $applicationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * RELATIONSHIP: BelongsTo User (Applicant)
     * Başvuru yapan mezun/öğrenci bilgilerini getirir.
     */
    public static function applicant(int $applicationId): ?array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT u.id, u.name, u.email, u.department, u.graduationYear, u.company
            FROM users u
            INNER JOIN job_applications ja ON u.id = ja.applicant_user_id
            WHERE ja.id = :id
        ");
        $stmt->execute([':id' => $applicationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Belirli bir ilana yapılan tüm başvuruları getirir (Nested Route için).
     */
    public static function forPosting(int $postingId): array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT ja.*, u.name as applicant_name, u.email as applicant_email, 
                   u.department as applicant_department, u.graduationYear as applicant_year
            FROM job_applications ja
            INNER JOIN users u ON ja.applicant_user_id = u.id
            WHERE ja.job_posting_id = :posting_id
            ORDER BY ja.applied_at DESC
        ");
        $stmt->execute([':posting_id' => $postingId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Birden fazla ilanın başvurularını tek sorguda getirir, ilan ID'sine göre gruplar (Hafta 14:
     * panel ve /my-jobs her ilan için ayrı sorgu çalıştırıyordu - N+1).
     * @param int[] $postingIds
     * @return array<int, array> [ilan_id => başvurular]
     */
    public static function forPostings(array $postingIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $postingIds)));
        $grouped = array_fill_keys($ids, []);
        if (!$ids) {
            return $grouped;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = self::getDb()->prepare("
            SELECT ja.*, u.name as applicant_name, u.email as applicant_email,
                   u.department as applicant_department, u.graduationYear as applicant_year
            FROM job_applications ja
            INNER JOIN users u ON ja.applicant_user_id = u.id
            WHERE ja.job_posting_id IN ($placeholders)
            ORDER BY ja.applied_at DESC
        ");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $grouped[(int)$row['job_posting_id']][] = $row;
        }
        return $grouped;
    }

    /**
     * Belirli bir kullanıcının yaptığı tüm başvuruları getirir (Nested Route için).
     */
    public static function forUser(int $userId): array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT ja.*, jp.title as job_title, jp.title_en as job_title_en, jp.company_name as job_company,
                   jp.location as job_location, jp.employment_type as job_type
            FROM job_applications ja
            INNER JOIN job_postings jp ON ja.job_posting_id = jp.id
            WHERE ja.applicant_user_id = :user_id
            ORDER BY ja.applied_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    // =========================================================================
    // CRUD METODLARI
    // =========================================================================

    /** İlan sahibinin/admin'in atayabildiği değerlendirme durumları */
    public const REVIEW_STATUSES = ['applied', 'reviewing', 'interview', 'accepted', 'rejected'];

    /** Durum kodunun arayüz dilindeki okunur adı */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'reviewing' => __('İnceleniyor'),
            'interview' => __('Mülakat Aşamasında'),
            'accepted'  => __('Kabul Edildi'),
            'rejected'  => __('Olumsuz Sonuçlandı'),
            'withdrawn' => __('Geri Çekildi'),
            default     => __('Başvuru Alındı'),
        };
    }

    /**
     * Tüm başvuruları listeler (Doğrudan Rota için).
     */
    public static function all(array $filters = []): array
    {
        $db = self::getDb();
        $sql = "
            SELECT ja.*, 
                   jp.title as job_title, jp.title_en as job_title_en, jp.company_name as job_company,
                   u.name as applicant_name, u.email as applicant_email
            FROM job_applications ja
            LEFT JOIN job_postings jp ON ja.job_posting_id = jp.id
            LEFT JOIN users u ON ja.applicant_user_id = u.id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND ja.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['job_id'])) {
            $sql .= " AND ja.job_posting_id = :job_id";
            $params[':job_id'] = (int)$filters['job_id'];
        }

        if (!empty($filters['user_id'])) {
            $sql .= " AND ja.applicant_user_id = :user_id";
            $params[':user_id'] = (int)$filters['user_id'];
        }

        $sql .= " ORDER BY ja.applied_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public static function find(int $id): ?array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT ja.*, 
                   jp.title as job_title, jp.title_en as job_title_en, jp.company_name as job_company,
                   u.name as applicant_name, u.email as applicant_email
            FROM job_applications ja
            LEFT JOIN job_postings jp ON ja.job_posting_id = jp.id
            LEFT JOIN users u ON ja.applicant_user_id = u.id
            WHERE ja.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            INSERT INTO job_applications (
                job_posting_id, applicant_user_id, status, cover_letter, resume_url, portfolio_url
            ) VALUES (
                :job_posting_id, :applicant_user_id, :status, :cover_letter, :resume_url, :portfolio_url
            )
        ");

        // Hafta 13 düzeltmesi: CV ve portfolyo linkleri (009 sütunları) önceden kaydedilmiyordu
        $stmt->execute([
            ':job_posting_id'    => (int)$data['job_posting_id'],
            ':applicant_user_id' => (int)$data['applicant_user_id'],
            ':status'             => $data['status'] ?? 'applied',
            ':cover_letter'       => $data['cover_letter'] ?? null,
            ':resume_url'         => !empty($data['resume_url']) ? $data['resume_url'] : null,
            ':portfolio_url'      => !empty($data['portfolio_url']) ? $data['portfolio_url'] : null,
        ]);

        $newId = (int)$db->lastInsertId();
        return self::find($newId);
    }

    /**
     * Kullanıcının belirli bir ilana yaptığı başvuru (UNIQUE: job_posting_id + applicant_user_id).
     */
    public static function findByJobAndUser(int $jobId, int $userId): ?array
    {
        $stmt = self::getDb()->prepare("
            SELECT * FROM job_applications
            WHERE job_posting_id = :job AND applicant_user_id = :user
            LIMIT 1
        ");
        $stmt->execute([':job' => $jobId, ':user' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Geri çekilmiş (withdrawn) bir başvuruyu yeni bilgilerle yeniden gönderir (ddd.md Kural 9.3).
     * Aynı ilana ikinci bir satır açılmaz; mevcut kayıt güncellenir.
     */
    public static function resubmit(int $id, array $data): ?array
    {
        $now = date('Y-m-d H:i:s');
        $stmt = self::getDb()->prepare("
            UPDATE job_applications
            SET status = 'applied', cover_letter = :cover_letter, resume_url = :resume_url,
                portfolio_url = :portfolio_url, applied_at = :applied_at, updated_at = :updated_at
            WHERE id = :id
        ");
        $stmt->execute([
            ':cover_letter'  => $data['cover_letter'] ?? null,
            ':resume_url'    => !empty($data['resume_url']) ? $data['resume_url'] : null,
            ':portfolio_url' => !empty($data['portfolio_url']) ? $data['portfolio_url'] : null,
            ':applied_at'    => $now,
            ':updated_at'    => $now,
            ':id'            => $id,
        ]);
        return self::find($id);
    }

    /**
     * Başvuru verisini doğrular: linkler geçerli http(s) adresi olmalı, ön yazı en fazla 2000 karakter.
     * @return array alan => hata mesajı
     */
    public static function validate(array $data): array
    {
        $errors = [];
        foreach (['resume_url' => __('CV linki'), 'portfolio_url' => __('Portfolyo linki')] as $field => $label) {
            $url = trim((string)($data[$field] ?? ''));
            if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url))) {
                $errors[$field] = __('{label} geçerli bir web adresi olmalıdır (https://...).', ['label' => $label]);
            }
        }
        if (mb_strlen((string)($data['cover_letter'] ?? '')) > 2000) {
            $errors['cover_letter'] = __('Ön yazı en fazla 2000 karakter olabilir.');
        }
        return $errors;
    }

    public static function updateStatus(int $id, string $status): ?array
    {
        $db = self::getDb();
        $stmt = $db->prepare("UPDATE job_applications SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $status, ':id' => $id]);
        return self::find($id);
    }

    public static function delete(int $id): ?array
    {
        $existing = self::find($id);
        if (!$existing) {
            return null;
        }

        $db = self::getDb();
        $stmt = $db->prepare("DELETE FROM job_applications WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $existing;
    }

    public static function count(array $filters = []): int
    {
        $db = self::getDb();
        $sql = "SELECT COUNT(*) FROM job_applications WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }
}
