<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Env;
use PDO;

/**
 * User Model (MVC - Model Katmanı)
 * Veritabanı (Database) bağlantısı üzerinden kullanıcı ve mezun CRUD işlemlerini yürütür.
 */
class User
{
    private static bool $authSchemaChecked = false;

    private static function getDb(): PDO
    {
        return Database::connect();
    }

    /**
     * Satır tiplerini normalize eder (password_hash asla dönülmez).
     */
    private static function formatRow(array $row): array
    {
        $row['id'] = (int)$row['id'];
        if (isset($row['graduationYear']) && $row['graduationYear'] !== null) {
            $row['graduationYear'] = (int)$row['graduationYear'];
        }
        $row['role'] = $row['role'] ?? 'alumnus';
        $row['status'] = $row['status'] ?? 'active';
        if (array_key_exists('is_mentor', $row)) {
            $row['is_mentor'] = (int)$row['is_mentor'] === 1 && Profile::canMentor($row['role']);
        }
        unset($row['password_hash']);
        return $row;
    }

    /**
     * READ ALL (C[R]UD) - Tüm kullanıcıları veritabanından getirir.
     */
    public static function all(): array
    {
        self::ensureAuthColumns();
        $db = self::getDb();
        $stmt = $db->query("SELECT id, name, email, graduationYear, department, company, role, status, created_at FROM users ORDER BY id ASC");
        $results = $stmt->fetchAll();

        return array_map([self::class, 'formatRow'], $results);
    }

    /**
     * Mezun Rehberi sorgusu (Hafta 13 · Feedback 4): arama + rol / mezuniyet yılı / bölüm filtreleri ve sıralama.
     * Profil bilgileri (şehir, LinkedIn, GitHub) LEFT JOIN ile eklenir.
     *
     * @param array $filters q, role, year, department, sort (newest | name_asc | year_desc)
     * @param bool  $includeEmail Ziyaretçiler e-posta ile arama yapamaz (Hafta 13 güvenlik)
     */
    public static function directory(array $filters = [], bool $includeEmail = true): array
    {
        self::ensureAuthColumns();
        $db = self::getDb();

        $where = [];
        $params = [];

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $emailClause = $includeEmail ? ' OR u.email LIKE :q' : '';
            $where[] = "(u.name LIKE :q OR u.company LIKE :q OR u.department LIKE :q OR CAST(u.graduationYear AS TEXT) LIKE :q{$emailClause})";
            $params[':q'] = '%' . $q . '%';
        }

        $role = (string)($filters['role'] ?? '');
        if (in_array($role, ['student', 'alumnus', 'faculty', 'admin'], true)) {
            $where[] = 'u.role = :role';
            $params[':role'] = $role;
        }

        $year = (string)($filters['year'] ?? '');
        if ($year !== '' && ctype_digit($year)) {
            $where[] = 'u.graduationYear = :year';
            $params[':year'] = (int)$year;
        }

        $department = trim((string)($filters['department'] ?? ''));
        if ($department !== '') {
            $where[] = 'u.department = :department';
            $params[':department'] = $department;
        }

        // Hafta 14: mentorluk filtresi (yalnızca aktif mezun/akademisyen/admin mentorlar) ve konu filtresi
        $mentorOn = Profile::mentorEnabled();
        $topic = (string)($filters['topic'] ?? '');
        if ($mentorOn && (($filters['mentor'] ?? '') === '1' || isset(Profile::MENTOR_TOPICS[$topic]))) {
            $where[] = "p.is_mentor = 1 AND u.status = 'active' AND u.role IN ('" . implode("','", Profile::MENTOR_ROLES) . "')";
            if (isset(Profile::MENTOR_TOPICS[$topic])) {
                $where[] = "(',' || COALESCE(p.mentor_topics, '') || ',') LIKE :topic";
                $params[':topic'] = '%,' . $topic . ',%';
            }
        }

        $order = match ($filters['sort'] ?? 'newest') {
            'name_asc'  => 'u.name COLLATE NOCASE ASC',
            'year_desc' => 'u.graduationYear IS NULL, u.graduationYear DESC, u.name COLLATE NOCASE ASC',
            default     => 'u.id DESC',
        };
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            $order = str_replace([' COLLATE NOCASE', 'AS TEXT'], ['', 'AS CHAR'], $order);
        }

        $mentorCols = $mentorOn ? ', COALESCE(p.is_mentor, 0) AS is_mentor, p.mentor_topics' : '';
        $sql = "SELECT u.id, u.name, u.email, u.graduationYear, u.department, u.company, u.role, u.status, u.created_at,
                       p.city, p.linkedin_url, p.github_url{$mentorCols}
                FROM users u
                LEFT JOIN profiles p ON p.user_id = u.id"
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY {$order}";
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            $sql = str_replace(['AS TEXT', "(',' || COALESCE(p.mentor_topics, '') || ',')"],
                               ['AS CHAR', "CONCAT(',', COALESCE(p.mentor_topics, ''), ',')"], $sql);
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map([self::class, 'formatRow'], $stmt->fetchAll());
    }

    /**
     * Rehber filtre seçenekleri: kayıtlı bölümler ve mezuniyet yılları.
     */
    public static function directoryFilterOptions(): array
    {
        $db = self::getDb();
        $departments = $db->query("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND TRIM(department) <> '' ORDER BY department")
                          ->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $years = $db->query("SELECT DISTINCT graduationYear FROM users WHERE graduationYear IS NOT NULL ORDER BY graduationYear DESC")
                    ->fetchAll(PDO::FETCH_COLUMN) ?: [];

        return ['departments' => $departments, 'years' => array_map('intval', $years)];
    }

    /**
     * Profil düzenlemede hesap bilgilerinin doğrulanması (web formu ve PUT/PATCH /api/users/{id}).
     * $partial = true ise yalnızca gönderilen alanlar denetlenir (PATCH).
     * @return array alan => hata mesajı
     */
    public static function validateAccountUpdate(array $data, int $userId, bool $partial = false): array
    {
        $errors = [];
        $has = static fn (string $k) => !$partial || array_key_exists($k, $data);

        if ($has('name')) {
            $name = trim((string)($data['name'] ?? ''));
            if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
                $errors['name'] = __('Ad Soyad 2 ile 150 karakter arasında olmalıdır.');
            }
        }

        if ($has('email')) {
            $email = trim((string)($data['email'] ?? ''));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = __('Geçerli bir e-posta adresi giriniz.');
            } else {
                $owner = self::findByEmail($email);
                if ($owner !== null && (int)$owner['id'] !== $userId) {
                    $errors['email'] = __('Bu e-posta adresi başka bir hesapta kayıtlı.');
                }
            }
        }

        if ($has('graduationYear')) {
            $year = trim((string)($data['graduationYear'] ?? ''));
            if ($year !== '' && (!ctype_digit($year) || (int)$year < 1950 || (int)$year > 2040)) {
                $errors['graduationYear'] = __('Mezuniyet yılı 1950 ile 2040 arasında olmalıdır.');
            }
        }

        foreach (['department' => __('Bölüm'), 'company' => __('Şirket / Kurum')] as $field => $label) {
            if ($has($field) && mb_strlen(trim((string)($data[$field] ?? ''))) > 150) {
                $errors[$field] = __('{label} en fazla 150 karakter olabilir.', ['label' => $label]);
            }
        }

        return $errors;
    }

    /**
     * Toplam kayıt sayısını döner.
     */
    /**
     * Ana sayfa istatistiği (Hafta 14): mezunların çalıştığı şirketler ile aktif ilan veren şirketlerin
     * büyük/küçük harf duyarsız, tekrarsız sayısı.
     */
    public static function companyCount(): int
    {
        $db = self::getDb();
        $names = array_merge(
            $db->query("SELECT company FROM users WHERE company IS NOT NULL AND TRIM(company) <> ''")->fetchAll(PDO::FETCH_COLUMN),
            $db->query("SELECT company_name FROM job_postings WHERE status = 'active' AND TRIM(company_name) <> ''")->fetchAll(PDO::FETCH_COLUMN)
        );
        $unique = [];
        foreach ($names as $name) {
            $unique[mb_strtolower(trim((string)$name))] = true;
        }
        return count($unique);
    }

    public static function count(): int
    {
        $db = self::getDb();
        return (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    }

    /**
     * Kayıtlı mezuniyet yıllarının en küçük ve en büyük değerini döner (ana sayfa istatistiği - Hafta 13).
     * Hiç yıl girilmemişse null döner.
     */
    public static function graduationYearRange(): ?array
    {
        $row = self::getDb()
            ->query("SELECT MIN(graduationYear) AS min_year, MAX(graduationYear) AS max_year FROM users WHERE graduationYear IS NOT NULL")
            ->fetch();

        if (!$row || $row['min_year'] === null) {
            return null;
        }
        return ['min' => (int)$row['min_year'], 'max' => (int)$row['max_year']];
    }

    /**
     * Ana sayfa yıl grafiği (Hafta 14): en küçük-en büyük yıl arasındaki her yıl için kişi sayısı,
     * öğrenciler (beklenen mezuniyet yılı) ve diğerleri ayrı. Boş yıllar 0 ile doldurulur.
     * @return array<int, array{graduates: int, students: int}>
     */
    public static function graduationYearCounts(): array
    {
        $rows = self::getDb()->query("
            SELECT graduationYear AS y,
                   SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) AS students,
                   SUM(CASE WHEN role = 'student' THEN 0 ELSE 1 END) AS graduates
            FROM users WHERE graduationYear IS NOT NULL
            GROUP BY graduationYear
        ")->fetchAll() ?: [];
        if (!$rows) {
            return [];
        }
        $byYear = [];
        foreach ($rows as $r) {
            $byYear[(int)$r['y']] = ['graduates' => (int)$r['graduates'], 'students' => (int)$r['students']];
        }
        $out = [];
        for ($y = min(array_keys($byYear)); $y <= max(array_keys($byYear)); $y++) {
            $out[$y] = $byYear[$y] ?? ['graduates' => 0, 'students' => 0];
        }
        return $out;
    }

    /**
     * Ana sayfa şirket grafiği (Hafta 14): companyCount() ile aynı kaynak (kullanıcıların şirketleri +
     * açık ilanların şirketleri). Büyük/küçük harf farkı aynı şirket sayılır; en sık yazılış gösterilir.
     * @return array<int, array{name: string, people: int, jobs: int}> toplamı en büyükten küçüğe
     */
    public static function companyBreakdown(): array
    {
        $db = self::getDb();
        $groups = [];
        $add = static function (string $name, string $kind) use (&$groups): void {
            $name = trim($name);
            if ($name === '') {
                return;
            }
            $key = mb_strtolower($name);
            $groups[$key] ??= ['spellings' => [], 'people' => 0, 'jobs' => 0];
            $groups[$key]['spellings'][$name] = ($groups[$key]['spellings'][$name] ?? 0) + 1;
            $groups[$key][$kind]++;
        };
        foreach ($db->query("SELECT company FROM users WHERE company IS NOT NULL AND TRIM(company) <> ''")->fetchAll(PDO::FETCH_COLUMN) as $c) {
            $add((string)$c, 'people');
        }
        foreach ($db->query("SELECT company_name FROM job_postings WHERE status = 'active' AND TRIM(company_name) <> ''")->fetchAll(PDO::FETCH_COLUMN) as $c) {
            $add((string)$c, 'jobs');
        }
        $out = [];
        foreach ($groups as $g) {
            arsort($g['spellings']);
            $out[] = ['name' => (string)array_key_first($g['spellings']), 'people' => $g['people'], 'jobs' => $g['jobs']];
        }
        usort($out, static fn ($a, $b) => [$b['people'] + $b['jobs'], $b['people'], $a['name']] <=> [$a['people'] + $a['jobs'], $a['people'], $b['name']]);
        return $out;
    }

    /**
     * İsim, şirket veya bölüme göre arama yapar.
     */
    public static function search(string $keyword, bool $includeEmail = true): array
    {
        self::ensureAuthColumns();
        $db = self::getDb();
        $term = '%' . trim($keyword) . '%';
        // Hafta 13 güvenlik: Ziyaretçiler e-posta ile arama yapamaz (bir adresin kayıtlı olup olmadığı öğrenilemez)
        $emailClause = $includeEmail ? ' OR email LIKE :t' : '';
        $stmt = $db->prepare("
            SELECT id, name, email, graduationYear, department, company, role, status, created_at 
            FROM users 
            WHERE name LIKE :t OR company LIKE :t OR department LIKE :t{$emailClause}
            ORDER BY id ASC
        ");
        $stmt->execute([':t' => $term]);
        $results = $stmt->fetchAll();

        return array_map([self::class, 'formatRow'], $results);
    }

    /**
     * READ ONE (C[R]UD) - ID'ye göre tek bir kullanıcıyı getirir.
     */
    public static function find(int $id): ?array
    {
        self::ensureAuthColumns();
        $db = self::getDb();
        $stmt = $db->prepare("SELECT id, name, email, graduationYear, department, company, role, status, created_at FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();

        if (!$user) {
            return null;
        }

        return self::formatRow($user);
    }

    /**
     * E-posta adresine göre kullanıcı arar (password_hash hariç).
     */
    public static function findByEmail(string $email): ?array
    {
        self::ensureAuthColumns();
        $db = self::getDb();
        $stmt = $db->prepare("SELECT id, name, email, graduationYear, department, company, role, status, created_at FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1");
        $stmt->execute([':email' => trim($email)]);
        $user = $stmt->fetch();

        return $user ? self::formatRow($user) : null;
    }

    // =========================================================================
    // KİMLİK DOĞRULAMA & KAYIT (AUTHENTICATION & REGISTRATION) - Hafta 09
    // =========================================================================

    /**
     * Kayıt işlemi öncesinde users tablosunda password_hash sütununun varlığını doğrular.
     * Migrasyon 010 henüz uygulanmadıysa sadece password_hash sütununu ve 010 kaydını güvenle ekler.
     */
    public static function ensureAuthColumns(): void
    {
        if (self::$authSchemaChecked) {
            return;
        }
        self::$authSchemaChecked = true;

        $db = self::getDb();
        $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $existingCols = [];

        if ($driver === 'sqlite') {
            $cols = $db->query("PRAGMA table_info(users)")->fetchAll();
            foreach ($cols as $col) {
                if (!empty($col['name'])) {
                    $existingCols[] = strtolower((string)$col['name']);
                }
            }
        } else {
            $cols = $db->query("SHOW COLUMNS FROM users")->fetchAll();
            foreach ($cols as $col) {
                $field = $col['Field'] ?? ($col['field'] ?? '');
                if ($field !== '') {
                    $existingCols[] = strtolower((string)$field);
                }
            }
        }

        // Eski veritabanı şemalarında eksik olabilecek rol, durum ve parola sütunlarını ekle
        if (!in_array('role', $existingCols, true)) {
            $db->exec("ALTER TABLE users ADD COLUMN role VARCHAR(50) DEFAULT 'alumnus'");
        }
        if (!in_array('status', $existingCols, true)) {
            $db->exec("ALTER TABLE users ADD COLUMN status VARCHAR(30) DEFAULT 'active'");
        }
        if (!in_array('password_hash', $existingCols, true)) {
            $db->exec("ALTER TABLE users ADD COLUMN password_hash VARCHAR(255)");
        }
        if (!in_array('updated_at', $existingCols, true)) {
            $db->exec("ALTER TABLE users ADD COLUMN updated_at DATETIME");
        }

        // İndeksleri güvenle oluştur (artık role ve status kesinlikle var)
        try {
            if ($driver === 'sqlite') {
                $db->exec("CREATE INDEX IF NOT EXISTS idx_users_role ON users(role)");
                $db->exec("CREATE INDEX IF NOT EXISTS idx_users_status ON users(status)");
            }
        } catch (\Exception $e) {
            // İndeks zaten varsa sessizce geç
        }

        // Migrasyon 010 kaydını işle
        try {
            $chk010 = $db->prepare("SELECT COUNT(*) FROM migrations WHERE migration = :m");
            $chk010->execute([':m' => '010_add_password_hash_to_users_table.sql']);
            if ((int)$chk010->fetchColumn() === 0) {
                $stmt = $db->prepare("INSERT INTO migrations (migration) VALUES (:m)");
                $stmt->execute([':m' => '010_add_password_hash_to_users_table.sql']);
            }
        } catch (\Exception $e) {
            // migrations tablosu yoksa sessizce geç
        }

        // Migrasyon 011: Proje sahibine admin rolü ve demo test hesaplarını 1 kez uygula
        try {
            $check011 = $db->prepare("SELECT COUNT(*) FROM migrations WHERE migration = :m");
            $check011->execute([':m' => '011_assign_admin_role_to_owner.sql']);
            $already011 = (int)$check011->fetchColumn() > 0;
        } catch (\Exception $e) {
            $already011 = false;
        }

        if (!$already011) {
            try {
                // Proje sahibine admin rolü ata
                $upOwner = $db->prepare("UPDATE users SET role = 'admin', status = 'active' WHERE LOWER(email) = 'bugrakaratas@alumni.iu.edu.tr'");
                $upOwner->execute();

                // Eksik demo rolleri varsa ekle (student & faculty testleri için)
                $demoAccounts = [
                    ['Battal Buğra Karataş', 'bugrakaratas@alumni.iu.edu.tr', 2027, 'Yönetim Bilişim Sistemleri', 'Akadal Technology', 'admin'],
                    ['Ayşe Yılmaz', 'ayse.yilmaz@alumni.iu.edu.tr', 2027, 'Yönetim Bilişim Sistemleri', 'İstanbul Üniversitesi', 'student'],
                    ['Dr. Ahmet Aydın', 'dr.aydin@iu.edu.tr', 2012, 'Yönetim Bilişim Sistemleri', 'İstanbul Üniversitesi YBS', 'faculty'],
                ];

                foreach ($demoAccounts as $acc) {
                    $chk = $db->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1");
                    $chk->execute([':email' => $acc[1]]);
                    if (!$chk->fetch()) {
                        $ins = $db->prepare("
                            INSERT INTO users (name, email, graduationYear, department, company, role, status)
                            VALUES (:name, :email, :year, :dept, :comp, :role, 'active')
                        ");
                        $ins->execute([
                            ':name'  => $acc[0],
                            ':email' => $acc[1],
                            ':year'  => $acc[2],
                            ':dept'  => $acc[3],
                            ':comp'  => $acc[4],
                            ':role'  => $acc[5],
                        ]);
                    }
                }

                $chkMig11 = $db->prepare("SELECT COUNT(*) FROM migrations WHERE migration = :m");
                $chkMig11->execute([':m' => '011_assign_admin_role_to_owner.sql']);
                if ((int)$chkMig11->fetchColumn() === 0) {
                    $insMig = $db->prepare("INSERT INTO migrations (migration) VALUES (:m)");
                    $insMig->execute([':m' => '011_assign_admin_role_to_owner.sql']);
                }
            } catch (\Exception $e) {
                // migrations tablosu yoksa veya kısıt hatası varsa sessizce geç
            }
        }
    }

    /**
     * Kayıt formundan veya API'den gelen verileri ddd.md RBAC ve güvenlik kurallarına göre doğrular.
     */
    public static function validateRegistration(array $data, bool $requireTerms = true): array
    {
        $errors = [];

        // 1. Ad Soyad
        $name = trim($data['name'] ?? '');
        if ($name === '') {
            $errors['name'] = __('Ad ve Soyad alanı zorunludur.');
        } elseif (mb_strlen($name) < 2) {
            $errors['name'] = __('Ad Soyad en az 2 karakter olmalıdır.');
        } elseif (mb_strlen($name) > 150) {
            $errors['name'] = 'Ad Soyad en fazla 150 karakter olabilir.';
        }

        // 2. E-Posta (Zorunlu + Format + Benzersizlik)
        $email = trim($data['email'] ?? '');
        if ($email === '') {
            $errors['email'] = 'E-posta adresi zorunludur.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __('Geçerli bir e-posta adresi giriniz (örn: ad.soyad@alumni.iu.edu.tr).');
        } elseif (self::findByEmail($email) !== null) {
            $errors['email'] = __('Bu e-posta adresi sistemde zaten kayıtlıdır.');
        }

        // 3. Rol Denetimi (ddd.md Bölüm 8.4 - Anti-Privilege Escalation)
        $role = trim($data['role'] ?? 'alumnus');
        $allowedSelfRoles = ['alumnus', 'student'];
        if (!in_array($role, $allowedSelfRoles, true)) {
            $errors['role'] = __('Kayıt formundan yalnızca Mezun veya Öğrenci hesabı açılabilir. Akademisyen ve yönetici hesapları site yöneticisi tarafından tanımlanır.');
        }

        // 4. Bölüm
        $department = trim($data['department'] ?? '');
        if ($department === '') {
            $errors['department'] = __('Bölüm bilgisi zorunludur.');
        } elseif (mb_strlen($department) > 150) {
            $errors['department'] = __('Bölüm adı en fazla 150 karakter olabilir.');
        }

        // 5. Mezuniyet / Beklenen Mezuniyet Yılı
        $yearRaw = trim((string)($data['graduationYear'] ?? ''));
        if ($role === 'alumnus' && $yearRaw === '') {
            $errors['graduationYear'] = __('Mezun rolü için mezuniyet yılı zorunludur.');
        } elseif ($yearRaw !== '') {
            if (!is_numeric($yearRaw) || (int)$yearRaw < 1950 || (int)$yearRaw > 2040) {
                $errors['graduationYear'] = __('Mezuniyet yılı 1950 ile 2040 arasında geçerli bir yıl olmalıdır.');
            }
        }

        // 6. Şirket (Opsiyonel)
        $company = trim($data['company'] ?? '');
        if ($company !== '' && mb_strlen($company) > 150) {
            $errors['company'] = __('Şirket / Kurum adı en fazla 150 karakter olabilir.');
        }

        // 7. Parola Güçlülük Kontrolü
        $password = (string)($data['password'] ?? '');
        $passwordError = self::validatePasswordStrength($password);
        if ($passwordError !== null) {
            $errors['password'] = $passwordError;
        }

        // 8. Parola Tekrarı
        if ($requireTerms || array_key_exists('password_confirm', $data)) {
            $passwordConfirm = (string)($data['password_confirm'] ?? '');
            if ($password !== $passwordConfirm) {
                $errors['password_confirm'] = __('Girilen parolalar birbiriyle eşleşmiyor.');
            }
        }

        // 9. Kullanım Koşulları Onayı
        if ($requireTerms && empty($data['terms'])) {
            $errors['terms'] = __('Devam etmek için kullanım koşullarını ve rol yetkilendirme kurallarını onaylamalısınız.');
        }

        return $errors;
    }

    /**
     * Parola güçlülük kuralı (ddd.md Bölüm 8.1): en az 6 karakter, en az 1 harf ve 1 rakam.
     * Kayıt ve şifre sıfırlama akışları aynı kuralı kullanır. Geçerliyse null, değilse hata mesajı döner.
     */
    public static function validatePasswordStrength(string $password): ?string
    {
        if ($password === '') {
            return __('Parola alanı zorunludur.');
        }
        if (mb_strlen($password) < 6) {
            return __('Parola en az 6 karakter uzunluğunda olmalıdır.');
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            return __('Parola güvenlik kuralı gereği en az 1 harf ve 1 rakam içermelidir.');
        }
        if (in_array($password, self::PUBLIC_DEMO_PASSWORDS, true)) {
            return __('Bu parola proje dokümanlarında herkese açık yayınlandığı için kullanılamaz. Lütfen size özel bir parola seçiniz.');
        }
        return null;
    }

    /**
     * Kullanıcının parolasını Bcrypt ile özetleyerek günceller (Şifre Sıfırlama - Hafta 12).
     */
    public static function updatePassword(int $id, string $newPassword): bool
    {
        self::ensureAuthColumns();
        $stmt = self::getDb()->prepare("
            UPDATE users SET password_hash = :hash, updated_at = :updated WHERE id = :id
        ");
        $stmt->execute([
            ':hash'    => password_hash($newPassword, PASSWORD_BCRYPT),
            ':updated' => date('Y-m-d H:i:s'),
            ':id'      => $id,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Yeni kullanıcı kaydı oluşturur (Parola Bcrypt ile hashlenir).
     */
    // -------------------------------------------------------------------------
    // ÖĞRENCİ / MEZUN AYRIMI (Hafta 14, ddd.md Kural 9.16)
    // -------------------------------------------------------------------------

    /**
     * Öğrenci ve mezun hesaplarında rol mezuniyet yılından türetilir: yıl içinde bulunulan yıl veya
     * öncesiyse "alumnus", sonrasıysa "student". Yıl boşsa ya da rol akademisyen/admin ise rol değişmez.
     */
    public static function roleForGraduationYear(string $role, mixed $year): string
    {
        if (!in_array($role, ['student', 'alumnus'], true)) {
            return $role;
        }
        $year = trim((string)$year);
        if ($year === '' || !ctype_digit($year)) {
            return $role;
        }
        return (int)$year <= \App\Core\Clock::year() ? 'alumnus' : 'student';
    }

    /**
     * Veritabanındaki öğrenci/mezun rollerini mezuniyet yılına göre düzeltir (yeni yıla girince
     * mezun olan öğrenciler kendiliğinden "mezun" olur). Önce yalnızca okur; uyumsuz kayıt yoksa yazmaz.
     * $userId verilirse yalnızca o kullanıcı. Etkilenen kayıt sayısını döner.
     */
    public static function syncGraduationRoles(?int $userId = null): int
    {
        static $doneForAll = false;
        if ($userId === null && $doneForAll) {
            return 0;
        }
        try {
            $db = self::getDb();
            $one = $userId !== null ? ' AND id = :id' : '';
            $y = \App\Core\Clock::year();
            $params = [':y1' => $y, ':y2' => $y] + ($userId !== null ? [':id' => $userId] : []);
            // Aynı adlı parametre bir sorguda iki kez kullanılamaz (PDO, emülasyon kapalı): :y1, :y2, :y3
            $mismatch = "graduationYear IS NOT NULL AND ((role = 'student' AND graduationYear <= :y1) OR (role = 'alumnus' AND graduationYear > :y2))";

            $check = $db->prepare("SELECT COUNT(*) FROM users WHERE {$mismatch}{$one}");
            $check->execute($params);
            if ((int)$check->fetchColumn() === 0) {
                $doneForAll = $doneForAll || $userId === null;
                return 0;
            }
            $stmt = $db->prepare("
                UPDATE users SET role = CASE WHEN graduationYear <= :y3 THEN 'alumnus' ELSE 'student' END
                WHERE {$mismatch}{$one}
            ");
            $stmt->execute($params + [':y3' => $y]);
            $doneForAll = $doneForAll || $userId === null;
            return $stmt->rowCount();
        } catch (\PDOException $e) {
            return 0; // senkron başarısız olsa da sayfa açılır
        }
    }

    public static function register(array $data): array
    {
        self::ensureAuthColumns();

        $db = self::getDb();
        $role = in_array($data['role'] ?? 'alumnus', ['alumnus', 'student'], true)
            ? $data['role']
            : 'alumnus';
        // Hafta 14: öğrenci/mezun ayrımı mezuniyet yılından türetilir (yıl geçtiyse mezun)
        $role = self::roleForGraduationYear($role, $data['graduationYear'] ?? null);

        $stmt = $db->prepare("
            INSERT INTO users (name, email, password_hash, graduationYear, department, company, role, status) 
            VALUES (:name, :email, :password_hash, :graduationYear, :department, :company, :role, :status)
        ");

        $stmt->execute([
            ':name'           => trim($data['name']),
            ':email'          => strtolower(trim($data['email'])),
            ':password_hash'  => password_hash((string)$data['password'], PASSWORD_BCRYPT),
            ':graduationYear' => isset($data['graduationYear']) && $data['graduationYear'] !== '' ? (int)$data['graduationYear'] : null,
            ':department'     => trim($data['department'] ?? 'Yönetim Bilişim Sistemleri'),
            ':company'        => isset($data['company']) && trim($data['company']) !== '' ? trim($data['company']) : null,
            ':role'           => $role,
            ':status'         => 'active',
        ]);

        $newId = (int)$db->lastInsertId();
        return self::find($newId);
    }

    /**
     * E-posta ve parolayı doğrular (Authentication - Hafta 09 Görev 3).
     * Başarılı ise kullanıcı bilgilerini (password_hash hariç) döner; aksi halde null döner.
     * Seed/demo hesaplar için kolaylık: password_hash boşsa ve 'Alumni2026!' girilmişse otomatik hashleyip kaydeder.
     */
    /**
     * README ve eski giriş sayfasında herkese açık yayınlanmış demo parolaları.
     * Canlıda bu parolalarla hiçbir hesaba giriş yapılamaz ve yeni parola olarak seçilemez.
     */
    public const PUBLIC_DEMO_PASSWORDS = ['Alumni2026!', 'Secret123'];

    public static function authenticate(string $email, string $password): ?array
    {
        self::ensureAuthColumns();

        $email = strtolower(trim($email));
        $password = (string)$password;

        if ($email === '' || $password === '') {
            return null;
        }

        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT id, name, email, password_hash, graduationYear, department, company, role, status, created_at 
            FROM users 
            WHERE LOWER(email) = :email 
            LIMIT 1
        ");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            return null;
        }

        $storedHash = (string)($user['password_hash'] ?? '');
        $isProduction = Env::get('APP_ENV', 'development') === 'production';

        // 0. Hafta 13 güvenlik: Eski demo kolaylığı, demo parolasıyla ilk girişte bu parolayı hesaba
        // gerçek parola olarak kaydediyordu. Bu yüzden bazı hesapların parolası herkesin bildiği demo
        // parolasıdır. Canlıda bu parolalar, veritabanındaki özetle eşleşse bile reddedilir; hesap
        // sahibi "Şifremi unuttum" ile kendi parolasını belirlemelidir.
        if ($isProduction && in_array($password, self::PUBLIC_DEMO_PASSWORDS, true)) {
            return null;
        }

        // 1. Standart Bcrypt Doğrulaması
        if ($storedHash !== '' && password_verify($password, $storedHash)) {
            return self::formatRow($user);
        }

        // 2. Tohum / Demo Hesaplar İçin Kolaylaştırıcı Geri Dönüş (Alumni2026! veya Secret123)
        // Hafta 13 güvenlik: YALNIZCA yerel geliştirmede çalışır. Canlıda (APP_ENV=production) parolası
        // olmayan hiçbir hesaba giriş yapılamaz; bu hesaplar "Şifremi unuttum" ile parola belirlemelidir.
        if (!$isProduction && $storedHash === '' && in_array($password, self::PUBLIC_DEMO_PASSWORDS, true)) {
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            $upStmt = $db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
            $upStmt->execute([':hash' => $newHash, ':id' => (int)$user['id']]);
            $user['password_hash'] = $newHash;
            return self::formatRow($user);
        }

        return null;
    }

    /**
     * CREATE ([C]RUD) - Veritabanına yeni bir kullanıcı ekler.
     */
    public static function create(array $data): array
    {
        self::ensureAuthColumns();
        $db = self::getDb();
        $stmt = $db->prepare("
            INSERT INTO users (name, email, graduationYear, department, company) 
            VALUES (:name, :email, :graduationYear, :department, :company)
        ");

        $stmt->execute([
            ':name'           => trim($data['name']),
            ':email'          => isset($data['email']) ? trim($data['email']) : null,
            ':graduationYear' => isset($data['graduationYear']) && $data['graduationYear'] !== '' ? (int)$data['graduationYear'] : null,
            ':department'     => isset($data['department']) ? trim($data['department']) : null,
            ':company'        => isset($data['company']) ? trim($data['company']) : null
        ]);

        $newId = (int)$db->lastInsertId();
        return self::find($newId);
    }

    /**
     * UPDATE (CR[U]D) - Kullanıcı bilgilerini tamamen günceller (Full Update).
     */
    public static function update(int $id, array $data): ?array
    {
        $existing = self::find($id);
        if (!$existing) {
            return null;
        }

        $db = self::getDb();
        $stmt = $db->prepare("
            UPDATE users 
            SET name = :name, email = :email, graduationYear = :graduationYear, department = :department, company = :company 
            WHERE id = :id
        ");

        $stmt->execute([
            ':id'             => $id,
            ':name'           => trim($data['name']),
            ':email'          => isset($data['email']) ? trim($data['email']) : null,
            ':graduationYear' => isset($data['graduationYear']) && $data['graduationYear'] !== '' ? (int)$data['graduationYear'] : null,
            ':department'     => isset($data['department']) ? trim($data['department']) : null,
            ':company'        => isset($data['company']) ? trim($data['company']) : null
        ]);

        self::syncGraduationRoles($id); // yıl değiştiyse öğrenci/mezun rolü de güncellenir
        return self::find($id);
    }

    /**
     * PATCH (CR[U]D) - Kullanıcının sadece belirtilen alanlarını günceller (Partial Update).
     */
    public static function patch(int $id, array $data): ?array
    {
        $existing = self::find($id);
        if (!$existing) {
            return null;
        }

        $fields = [];
        $params = [':id' => $id];

        if (array_key_exists('name', $data)) {
            $fields[] = "name = :name";
            $params[':name'] = trim($data['name']);
        }
        if (array_key_exists('email', $data)) {
            $fields[] = "email = :email";
            $params[':email'] = trim($data['email']);
        }
        if (array_key_exists('graduationYear', $data)) {
            $fields[] = "graduationYear = :graduationYear";
            $params[':graduationYear'] = ($data['graduationYear'] !== null && $data['graduationYear'] !== '') ? (int)$data['graduationYear'] : null;
        }
        if (array_key_exists('department', $data)) {
            $fields[] = "department = :department";
            $params[':department'] = trim($data['department']);
        }
        if (array_key_exists('company', $data)) {
            $fields[] = "company = :company";
            $params[':company'] = trim($data['company']);
        }

        if (empty($fields)) {
            return $existing;
        }

        $db = self::getDb();
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        self::syncGraduationRoles($id);
        return self::find($id);
    }

    /**
     * ADMIN PANEL (Hafta 09 Görev 5): Kullanıcının rolünü ve hesap durumunu günceller.
     */
    public static function updateRoleAndStatus(int $id, string $role, string $status): ?array
    {
        $existing = self::find($id);
        if (!$existing) {
            return null;
        }

        $allowedRoles    = ['student', 'alumnus', 'faculty', 'admin'];
        $allowedStatuses = ['active', 'pending', 'suspended'];

        $safeRole   = in_array($role, $allowedRoles, true) ? $role : $existing['role'];
        $safeRole   = self::roleForGraduationYear($safeRole, $existing['graduationYear'] ?? null);
        $safeStatus = in_array($status, $allowedStatuses, true) ? $status : $existing['status'];

        $db = self::getDb();
        $stmt = $db->prepare("UPDATE users SET role = :role, status = :status WHERE id = :id");
        $stmt->execute([
            ':role'   => $safeRole,
            ':status' => $safeStatus,
            ':id'     => $id,
        ]);

        return self::find($id);
    }

    /**
     * ADMIN PANEL (Hafta 09 Görev 5): Admin tarafından herhangi bir rol ve parola ile kullanıcı oluşturur.
     */
    public static function adminCreate(array $data): array
    {
        self::ensureAuthColumns();

        $allowedRoles    = ['student', 'alumnus', 'faculty', 'admin'];
        $allowedStatuses = ['active', 'pending', 'suspended'];

        $role   = in_array($data['role'] ?? 'alumnus', $allowedRoles, true) ? $data['role'] : 'alumnus';
        $role   = self::roleForGraduationYear($role, $data['graduationYear'] ?? null);
        $status = in_array($data['status'] ?? 'active', $allowedStatuses, true) ? $data['status'] : 'active';
        $plain  = trim((string)($data['password'] ?? ''));
        $hash   = $plain !== '' ? password_hash($plain, PASSWORD_BCRYPT) : password_hash('Alumni2026!', PASSWORD_BCRYPT);

        $db = self::getDb();
        $stmt = $db->prepare("
            INSERT INTO users (name, email, password_hash, graduationYear, department, company, role, status)
            VALUES (:name, :email, :password_hash, :graduationYear, :department, :company, :role, :status)
        ");
        $stmt->execute([
            ':name'           => trim($data['name']),
            ':email'          => strtolower(trim($data['email'])),
            ':password_hash'  => $hash,
            ':graduationYear' => isset($data['graduationYear']) && $data['graduationYear'] !== '' ? (int)$data['graduationYear'] : null,
            ':department'     => trim($data['department'] ?? 'Yönetim Bilişim Sistemleri'),
            ':company'        => isset($data['company']) && trim($data['company']) !== '' ? trim($data['company']) : null,
            ':role'           => $role,
            ':status'         => $status,
        ]);

        return self::find((int)$db->lastInsertId());
    }

    /**
     * DELETE (CRU[D]) - ID'ye sahip kullanıcıyı veritabanından siler.
     */
    public static function delete(int $id): ?array
    {
        $existing = self::find($id);
        if (!$existing) {
            return null;
        }

        $db = self::getDb();
        $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);

        return $existing;
    }

    // =========================================================================
    // İLİŞKİLER (RELATIONSHIPS) - Hafta 06 (Görev 3)
    // =========================================================================

    /**
     * RELATIONSHIP: HasMany JobPosting
     * Bu mezunun/kullanıcının yayınladığı tüm iş ilanlarını getirir.
     */
    public static function jobPostings(int $userId): array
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

    /**
     * RELATIONSHIP: HasMany JobApplication
     * Bu kullanıcının/öğrencinin yaptığı tüm iş başvurularını ve ilan detayını getirir.
     */
    public static function jobApplications(int $userId): array
    {
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT ja.*, jp.title as job_title, jp.company_name as job_company
            FROM job_applications ja
            INNER JOIN job_postings jp ON ja.job_posting_id = jp.id
            WHERE ja.applicant_user_id = :user_id
            ORDER BY ja.applied_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * RELATIONSHIP: HasOne Profile
     * Kullanıcının detaylı biyografi ve profil bilgilerini getirir.
     */
    public static function profile(int $userId): ?array
    {
        $db = self::getDb();
        $stmt = $db->prepare("SELECT * FROM profiles WHERE user_id = :user_id");
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
