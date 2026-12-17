<?php
namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * JobPosting Model (MVC - Model Katmanı)
 * ddd.md ve 008_update_job_postings_table.sql migrasyon şemasına göre
 * kariyer, staj ve iş ilanı işlemlerini ve ilişkilerini yönetir.
 * 
 * İlişkiler (Relationships):
 *   - BelongsTo: User (posted_by_user_id -> users.id)
 *   - HasMany: JobApplication (job_postings.id -> job_applications.job_posting_id)
 */
class JobPosting
{
    /** İsteğe bağlı İngilizce alanlar (migrasyon 015) */
    public const ENGLISH_FIELDS = ['title_en', 'description_en', 'requirements_en'];

    private static bool $englishColumnsChecked = false;

    /**
     * 015 migrasyonu uygulanmamış bir veritabanında (ör. yerel geliştirme) İngilizce sütunları ekler.
     */
    public static function ensureEnglishColumns(): void
    {
        if (self::$englishColumnsChecked) {
            return;
        }
        self::$englishColumnsChecked = true;

        $db = Database::connect();
        $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $existing = $driver === 'sqlite'
            ? array_column($db->query('PRAGMA table_info(job_postings)')->fetchAll(), 'name')
            : $db->query('SHOW COLUMNS FROM job_postings')->fetchAll(PDO::FETCH_COLUMN);

        $definitions = ['title_en' => 'VARCHAR(120)', 'description_en' => 'TEXT', 'requirements_en' => 'TEXT'];
        foreach ($definitions as $column => $type) {
            if (!in_array($column, $existing, true)) {
                $db->exec("ALTER TABLE job_postings ADD COLUMN {$column} {$type}");
            }
        }
    }

    private static function getDb(): PDO
    {
        self::ensureEnglishColumns();
        return Database::connect();
    }

    // =========================================================================
    // İLİŞKİLER (RELATIONSHIPS)
    // =========================================================================

    /**
     * RELATIONSHIP: BelongsTo User
     * İlanı yayınlayan mezun/kullanıcı bilgisini getirir.
     */
    public static function user(int $postingId): ?array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT u.id, u.name, u.email, u.department, u.company, u.graduationYear
            FROM users u
            INNER JOIN job_postings jp ON u.id = jp.posted_by_user_id
            WHERE jp.id = :id
        ");
        $stmt->execute([':id' => $postingId]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * RELATIONSHIP: HasMany JobApplication
     * İlana yapılan tüm başvuruları ve başvuran kullanıcı bilgilerini getirir.
     */
    public static function applications(int $postingId): array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT ja.*, u.name as applicant_name, u.email as applicant_email
            FROM job_applications ja
            INNER JOIN users u ON ja.applicant_user_id = u.id
            WHERE ja.job_posting_id = :id
            ORDER BY ja.applied_at DESC
        ");
        $stmt->execute([':id' => $postingId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * RELATIONSHIP: BelongsTo User (Ters sorgu)
     * Belirli bir kullanıcının açtığı tüm ilanları getirir.
     */
    public static function byUser(int $userId): array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT * FROM job_postings 
            WHERE posted_by_user_id = :user_id 
            ORDER BY created_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    // =========================================================================
    // İŞ KURALLARI VE VALİDASYON (BUSINESS RULES & VALIDATION) - Hafta 07
    // =========================================================================

    /**
     * İlan verilerini ddd.md iş kurallarına göre doğrular.
     * Hata varsa ['field' => 'Hata mesajı'] şeklinde döner, geçerliyse boş array döner.
     *
     * Kurallar:
     *  - title: Zorunlu, min 3, maks 120 karakter.
     *  - company / company_name: Zorunlu, maks 120 karakter.
     *  - city / location: Opsiyonel, maks 100 karakter.
     *  - description: Opsiyonel.
     *  - salary: salary_min >= 0, salary_max >= 0 ve salary_min <= salary_max.
     *  - contact_email: Opsiyonel, girildiyse geçerli email formatı.
     *  - employment_type: Geçerli enum listesinde olmalı.
     *  - workplace_type: Geçerli enum listesinde olmalı.
     *  - status: ['active', 'closed', 'draft', 'archived'].
     *  - deadline: Opsiyonel, girildiyse YYYY-MM-DD ve geçmiş tarih olamaz.
     */
    public static function validate(array $data, bool $isUpdate = false): array
    {
        $errors = [];

        // 1. title: required, max 120 chars
        if (!$isUpdate || array_key_exists('title', $data)) {
            $title = trim($data['title'] ?? '');
            if ($title === '') {
                $errors['title'] = __('İlan başlığı (title) zorunludur.');
            } elseif (mb_strlen($title) < 3) {
                $errors['title'] = __('İlan başlığı (title) en az 3 karakter olmalıdır.');
            } elseif (mb_strlen($title) > 120) {
                $errors['title'] = __('İlan başlığı (title) en fazla 120 karakter olabilir. (Girilen: {length})', ['length' => mb_strlen($title)]);
            }
        }

        // 1b. title_en (isteğe bağlı İngilizce başlık): en fazla 120 karakter
        if (array_key_exists('title_en', $data) && mb_strlen(trim((string)$data['title_en'])) > 120) {
            $errors['title_en'] = __('İngilizce başlık en fazla 120 karakter olabilir.');
        }

        // 2. company / company_name: required, max 120 chars
        if (!$isUpdate || array_key_exists('company_name', $data) || array_key_exists('company', $data)) {
            $company = trim($data['company_name'] ?? ($data['company'] ?? ''));
            if ($company === '') {
                $errors['company_name'] = __('Şirket / kurum adı (company_name) zorunludur.');
            } elseif (mb_strlen($company) > 120) {
                $errors['company_name'] = __('Şirket adı en fazla 120 karakter olabilir. (Girilen: {length})', ['length' => mb_strlen($company)]);
            }
        }

        // 3. city / location: optional, max 100 chars
        $location = $data['location'] ?? ($data['city'] ?? null);
        if ($location !== null && trim($location) !== '') {
            if (mb_strlen(trim($location)) > 100) {
                $errors['location'] = __('Şehir / lokasyon bilgisi en fazla 100 karakter olabilir.');
            }
        }

        // 4. description: optional (boş bırakılabilir)
        // Kural: description opsiyoneldir.

        // 5. salary_min & salary_max mantıksal kontrolü (Sistem Kuralı)
        $hasMin = isset($data['salary_min']) && $data['salary_min'] !== '' && $data['salary_min'] !== null;
        $hasMax = isset($data['salary_max']) && $data['salary_max'] !== '' && $data['salary_max'] !== null;

        if ($hasMin && (float)$data['salary_min'] < 0) {
            $errors['salary_min'] = __('Asgari maaş (salary_min) 0 veya pozitif bir değer olmalıdır.');
        }
        if ($hasMax && (float)$data['salary_max'] < 0) {
            $errors['salary_max'] = __('Azami maaş (salary_max) 0 veya pozitif bir değer olmalıdır.');
        }
        if ($hasMin && $hasMax && (float)$data['salary_min'] > (float)$data['salary_max']) {
            $errors['salary_range'] = __('Asgari maaş (salary_min), azami maaştan (salary_max) büyük olamaz.');
        }

        // 5b. salary_currency enum kontrolü (ddd.md Bölüm 9.2 - Kural 3: yalnızca TRY, USD, EUR)
        if (isset($data['salary_currency']) && $data['salary_currency'] !== '') {
            if (!in_array($data['salary_currency'], ['TRY', 'USD', 'EUR'], true)) {
                $errors['salary_currency'] = __('Geçersiz para birimi (salary_currency). Yalnızca TRY, USD veya EUR seçilebilir.');
            }
        }

        // 6. contact_email kontrolü (Sistem Kuralı)
        if (!empty($data['contact_email'])) {
            if (!filter_var($data['contact_email'], FILTER_VALIDATE_EMAIL)) {
                $errors['contact_email'] = __('İletişim e-posta adresi (contact_email) geçerli bir e-posta formatında olmalıdır.');
            }
        }

        // 7. application_url kontrolü (Sistem Kuralı)
        if (!empty($data['application_url'])) {
            if (!filter_var($data['application_url'], FILTER_VALIDATE_URL)) {
                $errors['application_url'] = __('Başvuru bağlantısı (application_url) geçerli bir URL formatında olmalıdır (örn: https://...).');
            }
        }

        // 8. employment_type enum kontrolü
        $allowedEmployment = ['Tam Zamanlı', 'Yarı Zamanlı', 'Staj', 'Sözleşmeli', 'Freelance'];
        if (!empty($data['employment_type']) && !in_array($data['employment_type'], $allowedEmployment, true)) {
            $errors['employment_type'] = __('Geçersiz çalışma biçimi. İzin verilenler: {list}', ['list' => implode(', ', $allowedEmployment)]);
        }

        // 9. workplace_type enum kontrolü
        $allowedWorkplace = ['Ofisten', 'Hibrit', 'Uzaktan / Remote'];
        if (!empty($data['workplace_type']) && !in_array($data['workplace_type'], $allowedWorkplace, true)) {
            $errors['workplace_type'] = __('Geçersiz çalışma ortamı. İzin verilenler: {list}', ['list' => implode(', ', $allowedWorkplace)]);
        }

        // 10. status enum kontrolü
        $allowedStatus = ['active', 'closed', 'draft', 'archived'];
        if (!empty($data['status']) && !in_array($data['status'], $allowedStatus, true)) {
            $errors['status'] = __('Geçersiz ilan durumu. İzin verilenler: {list}', ['list' => implode(', ', $allowedStatus)]);
        }

        // 11. deadline tarih kontrolü
        if (!empty($data['deadline'])) {
            $deadlineTime = strtotime($data['deadline']);
            if ($deadlineTime === false) {
                $errors['deadline'] = __('Son başvuru tarihi geçerli bir tarih formatında (YYYY-MM-DD) olmalıdır.');
            } elseif (date('Y-m-d', $deadlineTime) < \App\Core\Clock::today()) {
                $errors['deadline'] = __('Son başvuru tarihi geçmiş bir tarih olamaz.');
            }
        }

        return $errors;
    }

    // =========================================================================
    // CRUD VE SORGULAMA METODLARI
    // =========================================================================

    /**
     * Tüm ilanları getirir (Opsiyonel filtreleme destekli).
     */
    public static function all(array $filters = []): array
    {
        $db = self::getDb();
        $sql = "SELECT jp.*, u.name as posted_by_name, u.company as poster_company 
                FROM job_postings jp
                LEFT JOIN users u ON jp.posted_by_user_id = u.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND jp.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['employment_type'])) {
            $sql .= " AND jp.employment_type = :employment_type";
            $params[':employment_type'] = $filters['employment_type'];
        }

        if (!empty($filters['workplace_type'])) {
            $sql .= " AND jp.workplace_type = :workplace_type";
            $params[':workplace_type'] = $filters['workplace_type'];
        }

        if (!empty($filters['company'])) {
            $sql .= " AND jp.company_name LIKE :company";
            $params[':company'] = '%' . trim($filters['company']) . '%';
        }

        if (!empty($filters['q'])) {
            $sql .= " AND (jp.title LIKE :q OR jp.description LIKE :q OR jp.company_name LIKE :q)";
            $params[':q'] = '%' . trim($filters['q']) . '%';
        }

        // Hafta 14: 'open' => son başvuru tarihi geçmemiş ilanlar (tarih PHP'den verilir: SQLite ve MySQL'de aynı çalışır)
        if (!empty($filters['open'])) {
            $sql .= " AND (jp.deadline IS NULL OR jp.deadline = '' OR jp.deadline >= :today)";
            $params[':today'] = \App\Core\Clock::today();
        }

        $sql .= " ORDER BY jp.created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Yalnızca aktif (başvuruya açık) ilanları getirir.
     */
    public static function active(): array
    {
        return self::all(['status' => 'active', 'open' => true]);
    }

    /** Son başvuru tarihi geçmiş mi? (Kural 9.3: süresi geçen ilana başvurulamaz) */
    public static function isExpired(array $job): bool
    {
        $deadline = substr((string)($job['deadline'] ?? ''), 0, 10);
        return $deadline !== '' && $deadline < \App\Core\Clock::today();
    }

    /** Başvuruya açık mı: yayında ve son tarihi geçmemiş */
    public static function isOpen(array $job): bool
    {
        return ($job['status'] ?? 'active') === 'active' && !self::isExpired($job);
    }

    /**
     * ID'ye göre tekil ilan getirir.
     */
    public static function find(int $id): ?array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT jp.*, u.name as posted_by_name, u.email as poster_email, u.company as poster_company
            FROM job_postings jp
            LEFT JOIN users u ON jp.posted_by_user_id = u.id
            WHERE jp.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Yeni bir iş ilanı oluşturur.
     */
    public static function create(array $data): array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            INSERT INTO job_postings (
                posted_by_user_id, title, company_name, employment_type, workplace_type,
                location, experience_level, salary_min, salary_max, salary_currency,
                description, requirements, contact_email, application_url, status, deadline,
                title_en, description_en, requirements_en
            ) VALUES (
                :posted_by_user_id, :title, :company_name, :employment_type, :workplace_type,
                :location, :experience_level, :salary_min, :salary_max, :salary_currency,
                :description, :requirements, :contact_email, :application_url, :status, :deadline,
                :title_en, :description_en, :requirements_en
            )
        ");

        $stmt->execute([
            ':posted_by_user_id' => (int)($data['posted_by_user_id'] ?? 1),
            ':title'              => trim($data['title']),
            ':company_name'       => trim($data['company_name'] ?? ($data['company'] ?? '')),
            ':employment_type'    => $data['employment_type'] ?? 'Tam Zamanlı',
            ':workplace_type'     => $data['workplace_type'] ?? 'Hibrit',
            ':location'           => $data['location'] ?? ($data['city'] ?? 'İstanbul, Türkiye'),
            ':experience_level'   => $data['experience_level'] ?? 'Giriş Seviyesi',
            ':salary_min'         => !empty($data['salary_min']) ? (float)$data['salary_min'] : null,
            ':salary_max'         => !empty($data['salary_max']) ? (float)$data['salary_max'] : null,
            ':salary_currency'    => $data['salary_currency'] ?? 'TRY',
            ':description'        => isset($data['description']) ? trim($data['description']) : null,
            ':requirements'       => $data['requirements'] ?? null,
            ':contact_email'      => $data['contact_email'] ?? null,
            ':application_url'    => $data['application_url'] ?? null,
            ':status'             => $data['status'] ?? 'active',
            ':deadline'           => $data['deadline'] ?? null,
            ':title_en'           => self::optionalText($data['title_en'] ?? null),
            ':description_en'     => self::optionalText($data['description_en'] ?? null),
            ':requirements_en'    => self::optionalText($data['requirements_en'] ?? null),
        ]);

        $newId = (int)$db->lastInsertId();
        return self::find($newId);
    }

    /**
     * İlanı günceller.
     */
    public static function update(int $id, array $data): ?array
    {
        $existing = self::find($id);
        if (!$existing) {
            return null;
        }

        $db = self::getDb();
        $stmt = $db->prepare("
            UPDATE job_postings SET
                title = :title,
                company_name = :company_name,
                employment_type = :employment_type,
                workplace_type = :workplace_type,
                location = :location,
                experience_level = :experience_level,
                salary_min = :salary_min,
                salary_max = :salary_max,
                salary_currency = :salary_currency,
                description = :description,
                requirements = :requirements,
                contact_email = :contact_email,
                application_url = :application_url,
                status = :status,
                deadline = :deadline,
                title_en = :title_en,
                description_en = :description_en,
                requirements_en = :requirements_en,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ");

        $stmt->execute([
            ':id'                 => $id,
            ':title'              => trim($data['title'] ?? $existing['title']),
            ':company_name'       => trim($data['company_name'] ?? $existing['company_name']),
            ':employment_type'    => $data['employment_type'] ?? $existing['employment_type'],
            ':workplace_type'     => $data['workplace_type'] ?? ($existing['workplace_type'] ?? 'Hibrit'),
            ':location'           => $data['location'] ?? $existing['location'],
            ':experience_level'   => $data['experience_level'] ?? ($existing['experience_level'] ?? 'Giriş Seviyesi'),
            // Anahtar gönderildiyse boş değer "temizle" demektir (eskiden eski değer korunuyordu)
            ':salary_min'         => array_key_exists('salary_min', $data) ? self::optionalNumber($data['salary_min']) : ($existing['salary_min'] ?? null),
            ':salary_max'         => array_key_exists('salary_max', $data) ? self::optionalNumber($data['salary_max']) : ($existing['salary_max'] ?? null),
            ':salary_currency'    => $data['salary_currency'] ?? ($existing['salary_currency'] ?? 'TRY'),
            ':description'        => trim($data['description'] ?? $existing['description']),
            ':requirements'       => $data['requirements'] ?? ($existing['requirements'] ?? null),
            ':contact_email'      => $data['contact_email'] ?? ($existing['contact_email'] ?? null),
            ':application_url'    => $data['application_url'] ?? ($existing['application_url'] ?? null),
            ':status'             => $data['status'] ?? $existing['status'],
            ':deadline'           => array_key_exists('deadline', $data) ? self::optionalText($data['deadline']) : ($existing['deadline'] ?? null),
            ':title_en'           => array_key_exists('title_en', $data) ? self::optionalText($data['title_en']) : ($existing['title_en'] ?? null),
            ':description_en'     => array_key_exists('description_en', $data) ? self::optionalText($data['description_en']) : ($existing['description_en'] ?? null),
            ':requirements_en'    => array_key_exists('requirements_en', $data) ? self::optionalText($data['requirements_en']) : ($existing['requirements_en'] ?? null),
        ]);

        return self::find($id);
    }

    /** Boş sayı NULL saklanır */
    private static function optionalNumber(mixed $value): ?float
    {
        return ($value === null || trim((string)$value) === '') ? null : (float)$value;
    }

    /** Boş metin NULL saklanır */
    private static function optionalText(mixed $value): ?string
    {
        $value = trim((string)($value ?? ''));
        return $value !== '' ? $value : null;
    }

    /**
     * İlanı siler.
     */
    public static function delete(int $id): ?array
    {
        $existing = self::find($id);
        if (!$existing) {
            return null;
        }

        $db = self::getDb();
        $stmt = $db->prepare("DELETE FROM job_postings WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $existing;
    }

    /**
     * Toplam ilan sayısını döner.
     */
    public static function count(array $filters = []): int
    {
        $db = self::getDb();
        $sql = "SELECT COUNT(*) FROM job_postings WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['open'])) {
            $sql .= " AND (deadline IS NULL OR deadline = '' OR deadline >= :today)";
            $params[':today'] = \App\Core\Clock::today();
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }
}
