<?php
namespace App\Controllers;

use App\Core\Paginator;
use App\Core\View;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\LoggerMiddleware;
use App\Models\User;
use App\Models\JobPosting;
use App\Models\JobApplication;
use App\Services\MailtrapService;
use App\Services\BackupService;

/**
 * AdminController (Sistem Yönetim Paneli - Hafta 09 Görev 5)
 * Yalnızca 'admin' rolüne sahip yöneticilerin erişebildiği veri yönetim ve denetim panelidir.
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class AdminController
{
    /**
     * GET /admin - Yönetici Kontrol Paneli (Kullanıcılar, İlanlar, Başvurular, Loglar)
     */
    public function index(): void
    {
        $adminUser = AuthMiddleware::requireRole(['admin'], false);
        User::ensureAuthColumns();
        User::syncGraduationRoles(); // Hafta 14: öğrenci/mezun ayrımı mezuniyet yılına göre

        $users        = User::all();
        $jobs         = JobPosting::all();
        $applications = JobApplication::all();

        // Rol ve durum bazlı özet istatistikler
        $roleStats = ['admin' => 0, 'faculty' => 0, 'alumnus' => 0, 'student' => 0];
        $statusStats = ['active' => 0, 'pending' => 0, 'suspended' => 0];
        foreach ($users as $u) {
            $r = $u['role'] ?? 'alumnus';
            $s = $u['status'] ?? 'active';
            $roleStats[$r] = ($roleStats[$r] ?? 0) + 1;
            $statusStats[$s] = ($statusStats[$s] ?? 0) + 1;
        }

        // Son hata günlüklerini oku
        $errorLogs = [];
        $logFile = LoggerMiddleware::getLogDirectory() . '/error.logs';
        if (file_exists($logFile)) {
            $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $errorLogs = array_reverse(array_slice($lines, -15));
        }

        // Mailtrap durumu ve mail günlükleri
        $mailStatus = MailtrapService::getStatus();
        $mailLogs = [];
        $mailLogFile = LoggerMiddleware::getLogDirectory() . '/mail.log';
        if (file_exists($mailLogFile)) {
            $mLines = @file($mailLogFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $mailLogs = array_reverse(array_slice($mLines, -12));
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $flashSuccess = $_SESSION['admin_flash_success'] ?? null;
        $flashError   = $_SESSION['admin_flash_error'] ?? null;
        unset($_SESSION['admin_flash_success'], $_SESSION['admin_flash_error']);

        // Hafta 14 geri bildirim: Kullanıcılar ve İlanlar sekmelerinde arama + filtre, tüm tablolarda sayfalama
        $contains = static function (array $row, array $keys, string $q): bool {
            if ($q === '') {
                return true;
            }
            $needle = mb_strtolower($q, 'UTF-8');
            foreach ($keys as $k) {
                if (str_contains(mb_strtolower((string)($row[$k] ?? ''), 'UTF-8'), $needle)) {
                    return true;
                }
            }
            return false;
        };
        $adminFilters = [
            'uq'      => trim((string)($_GET['uq'] ?? '')),
            'urole'   => in_array($_GET['urole'] ?? '', ['admin', 'faculty', 'alumnus', 'student'], true) ? $_GET['urole'] : '',
            'jq'      => trim((string)($_GET['jq'] ?? '')),
            'jstatus' => in_array($_GET['jstatus'] ?? '', ['active', 'closed', 'draft', 'archived'], true) ? $_GET['jstatus'] : '',
        ];
        $filteredUsers = array_filter($users, static fn (array $u): bool =>
            $contains($u, ['name', 'email', 'company', 'department'], $adminFilters['uq'])
            && ($adminFilters['urole'] === '' || ($u['role'] ?? '') === $adminFilters['urole']));
        $filteredJobs = array_filter($jobs, static fn (array $j): bool =>
            $contains($j, ['title', 'company_name', 'location'], $adminFilters['jq'])
            && ($adminFilters['jstatus'] === '' || ($j['status'] ?? '') === $adminFilters['jstatus']));
        $userPager = Paginator::paginate($filteredUsers, 15, 'upage');
        $jobPager  = Paginator::paginate($filteredJobs, 15, 'jpage');
        $appPager  = Paginator::paginate($applications, 15, 'apage');

        View::render('admin/index', [
            'adminUser'    => $adminUser,
            'users'        => $userPager['items'],
            'jobs'         => $jobPager['items'],
            'applications' => $appPager['items'],
            'userPager'    => $userPager,
            'jobPager'     => $jobPager,
            'appPager'     => $appPager,
            'adminFilters' => $adminFilters,
            'totalUsers'   => count($users),
            'totalJobs'    => count($jobs),
            'totalApplications' => count($applications),
            'roleStats'    => $roleStats,
            'statusStats'  => $statusStats,
            'errorLogs'    => $errorLogs,
            'mailStatus'   => $mailStatus,
            'mailLogs'     => $mailLogs,
            'backups'      => BackupService::list(),
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
        ]);
    }

    /**
     * POST /admin/users - Admin panelinden özel rol ve statü ile yeni kullanıcı oluştur
     */
    public function storeUser(): void
    {
        AuthMiddleware::requireRole(['admin'], false);
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['admin_flash_error'] = __('Geçerli bir Ad Soyad ve E-posta adresi girmelisiniz.');
            header('Location: /admin#users-tab');
            exit;
        }

        if (User::findByEmail($email) !== null) {
            $_SESSION['admin_flash_error'] = __('\'{email}\' adresi sistemde zaten kayıtlı.', ['email' => $email]);
            header('Location: /admin#users-tab');
            exit;
        }

        $created = User::adminCreate($_POST);
        // Admin'in oluşturduğu hesap doğrulanmış sayılır (Hafta 14)
        \App\Models\EmailVerification::markVerified((int)($created['id'] ?? 0));
        $_SESSION['admin_flash_success'] = __('\'{name}\' kullanıcısı \'{role}\' rolüyle eklendi.', ['name' => $created['name'], 'role' => $created['role']]);
        header('Location: /admin#users-tab');
        exit;
    }

    /**
     * POST /admin/users/{id}/role - Kullanıcının rolünü ve hesap durumunu güncelle
     */
    public function updateUserRoleStatus(string $id): void
    {
        $adminUser = AuthMiddleware::requireRole(['admin'], false);
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $targetId = (int)$id;
        $newRole   = trim($_POST['role'] ?? '');
        $newStatus = trim($_POST['status'] ?? '');

        // Yönetici kendi kendini kilitlemesin veya admin yetkisini kazara almasın
        if ($targetId === (int)$adminUser['id'] && ($newRole !== 'admin' || $newStatus !== 'active')) {
            $_SESSION['admin_flash_error'] = __('Güvenlik kuralı: Aktif yöneticinin kendi admin rolünü kaldırmasına veya hesabını askıya almasına izin verilmez.');
            header('Location: /admin#users-tab');
            exit;
        }

        $updated = User::updateRoleAndStatus($targetId, $newRole, $newStatus);
        if (!$updated) {
            $_SESSION['admin_flash_error'] = __('Kullanıcı bulunamadı (ID: {targetId}).', ['targetId' => $targetId]);
        } else {
            MailtrapService::sendRoleStatusChangedEmail($updated);
            $_SESSION['admin_flash_success'] = __('\'{name}\' güncellendi → Rol: {role}, Durum: {status} (Bilgilendirme e-postası tetiklendi).', ['name' => $updated['name'], 'role' => $updated['role'], 'status' => $updated['status']]);
        }

        header('Location: /admin#users-tab');
        exit;
    }

    /**
     * POST /admin/mail/test - Admin panelinden Mailtrap entegrasyon testi yapar
     */
    public function sendTestMail(): void
    {
        $adminUser = AuthMiddleware::requireRole(['admin'], false);
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $toEmail = trim($_POST['to_email'] ?? ($adminUser['email'] ?? ''));
        $subject = trim($_POST['subject'] ?? '');
        $body    = trim($_POST['message'] ?? '');

        $result = MailtrapService::sendTestEmail($toEmail, $subject, $body);

        if (!empty($result['success'])) {
            $_SESSION['admin_flash_success'] = __('Mailtrap Testi Başarılı [{driver}]: {message}', ['driver' => $result['driver'], 'message' => $result['message']]);
        } else {
            $_SESSION['admin_flash_error'] = __('Mailtrap Testi Başarısız [{driver}]: {message}', ['driver' => $result['driver'], 'message' => $result['message']]);
        }

        header('Location: /admin#mail-tab');
        exit;
    }

    /**
     * POST /admin/backups - Elle veritabanı yedeği al (Hafta 13)
     */
    public function createBackup(): void
    {
        AuthMiddleware::requireRole(['admin'], false);
        AuthMiddleware::startSession();

        $result = BackupService::create('manual');
        $_SESSION[$result['success'] ? 'admin_flash_success' : 'admin_flash_error'] = '💾 ' . $result['message'];

        header('Location: /admin#backups-tab');
        exit;
    }

    /**
     * GET /admin/backups/{name} - Yedeği indir (sunucu dışında saklamak için)
     * Dosya adı BackupService deseniyle doğrulanır; data/ klasörüne başka yoldan erişilemez.
     */
    public function downloadBackup(string $name): void
    {
        AuthMiddleware::requireRole(['admin'], false);

        $path = BackupService::pathFor($name);
        if ($path === null) {
            AuthMiddleware::startSession();
            $_SESSION['admin_flash_error'] = __('Yedek dosyası bulunamadı.');
            header('Location: /admin#backups-tab');
            exit;
        }

        header('Content-Type: application/vnd.sqlite3');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    /**
     * POST /admin/users/{id}/delete - Kullanıcıyı sistemden sil
     */
    public function deleteUser(string $id): void
    {
        $adminUser = AuthMiddleware::requireRole(['admin'], false);
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $targetId = (int)$id;
        if ($targetId === (int)$adminUser['id']) {
            $_SESSION['admin_flash_error'] = __('Kendi yönetici hesabınızı panel üzerinden silemezsiniz.');
            header('Location: /admin#users-tab');
            exit;
        }

        $deleted = User::delete($targetId);
        if ($deleted) {
            $_SESSION['admin_flash_success'] = __('\'{name}\' (#{targetId}) kullanıcısı sistemden silindi.', ['name' => $deleted['name'], 'targetId' => $targetId]);
        } else {
            $_SESSION['admin_flash_error'] = __('Silinecek kullanıcı bulunamadı (ID: {targetId}).', ['targetId' => $targetId]);
        }

        header('Location: /admin#users-tab');
        exit;
    }

    /**
     * POST /admin/jobs/{id}/status - İş ilanının yayın durumunu güncelle (active, closed, draft, archived)
     */
    public function updateJobStatus(string $id): void
    {
        AuthMiddleware::requireRole(['admin'], false);
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $jobId = (int)$id;
        $status = trim($_POST['status'] ?? 'active');
        $allowed = ['active', 'closed', 'draft', 'archived'];

        if (!in_array($status, $allowed, true)) {
            $_SESSION['admin_flash_error'] = __('Geçersiz ilan durumu.');
            header('Location: /admin#jobs-tab');
            exit;
        }

        $updated = JobPosting::update($jobId, ['status' => $status]);
        if ($updated) {
            $_SESSION['admin_flash_success'] = __('\'{title}\' (#{jobId}) ilan durumu \'{status}\' olarak güncellendi.', ['title' => $updated['title'], 'jobId' => $jobId, 'status' => $status]);
        } else {
            $_SESSION['admin_flash_error'] = __('İlan bulunamadı (ID: {jobId}).', ['jobId' => $jobId]);
        }

        header('Location: /admin#jobs-tab');
        exit;
    }

    /**
     * POST /admin/jobs/{id}/delete - İş ilanını moderasyon kapsamında sil
     */
    public function deleteJob(string $id): void
    {
        AuthMiddleware::requireRole(['admin'], false);
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $jobId = (int)$id;
        $deleted = JobPosting::delete($jobId);
        if ($deleted) {
            $_SESSION['admin_flash_success'] = __('\'{title}\' (#{jobId}) ilanı moderasyon kapsamında silindi.', ['title' => $deleted['title'], 'jobId' => $jobId]);
        } else {
            $_SESSION['admin_flash_error'] = __('İlan bulunamadı (ID: {jobId}).', ['jobId' => $jobId]);
        }

        header('Location: /admin#jobs-tab');
        exit;
    }

    /**
     * POST /admin/applications/{id}/status - İş başvuru durumunu güncelle
     */
    public function updateApplicationStatus(string $id): void
    {
        AuthMiddleware::requireRole(['admin'], false);
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $appId = (int)$id;
        $status = trim($_POST['status'] ?? 'applied');
        // Admin ayrıca "Geri Çekildi" atayabilir; izin dışı değer kabul edilmez
        if (!in_array($status, [...JobApplication::REVIEW_STATUSES, 'withdrawn'], true)) {
            $_SESSION['admin_flash_error'] = __('Geçersiz değerlendirme durumu.');
            header('Location: /admin#apps-tab');
            exit;
        }
        $before = JobApplication::find($appId);
        $updated = $before ? JobApplication::updateStatus($appId, $status) : null;

        if ($updated) {
            MailtrapService::notifyApplicationStatusChange($before, $status);
            $_SESSION['admin_flash_success'] = __('Başvuru #{appId} durumu güncellendi: {status}.', ['appId' => $appId, 'status' => JobApplication::statusLabel($status)]);
        } else {
            $_SESSION['admin_flash_error'] = __('Başvuru bulunamadı (ID: {appId}).', ['appId' => $appId]);
        }

        header('Location: /admin#apps-tab');
        exit;
    }
}
