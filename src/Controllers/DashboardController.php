<?php
namespace App\Controllers;

use App\Core\View;
use App\Middlewares\AuthMiddleware;
use App\Models\User;
use App\Models\JobPosting;
use App\Models\JobApplication;
use App\Models\Skill;

/**
 * DashboardController (Kullanıcıya Özel Sayfalar - Hafta 09 Görev 7)
 * Oturum açmış kullanıcının kendi rolüne özel kişisel panelini (/dashboard),
 * kendi ilanlarını (/my-jobs) ve kendi başvurularını (/my-applications) yönetir.
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming
 */
class DashboardController
{
    /**
     * GET /dashboard - Giriş yapmış kullanıcının rolüne özel kişisel çalışma alanı
     */
    public function index(): void
    {
        $authUser = AuthMiddleware::requireAuth(false);
        $userId = (int)$authUser['id'];
        $role = $authUser['role'] ?? 'alumnus';

        $fullUser       = User::find($userId) ?? $authUser;
        $profile        = User::profile($userId);
        $canPostJob     = AuthMiddleware::canPostJob($authUser);
        $canApplyJob    = in_array($role, ['student', 'alumnus'], true);

        $myJobs         = $canPostJob ? JobPosting::byUser($userId) : [];
        $myApplications = $canApplyJob ? JobApplication::forUser($userId) : [];
        $openJobs       = array_slice(JobPosting::all(['status' => 'active', 'open' => true]), 0, 4);

        // İlan sahibi için toplam gelen başvuru sayısını hesapla
        $incomingCount = 0;
        foreach ($myJobs as &$mj) {
            $apps = JobApplication::forPosting((int)$mj['id']);
            $mj['applicant_count'] = count($apps);
            $incomingCount += count($apps);
        }
        unset($mj);

        View::render('dashboard/index', [
            'user'           => $fullUser,
            'profile'        => $profile,
            'userSkills'     => Skill::forUser($userId),
            'canPostJob'     => $canPostJob,
            'canApplyJob'    => $canApplyJob,
            'myJobs'         => $myJobs,
            'myApplications' => $myApplications,
            'incomingCount'  => $incomingCount,
            'openJobs'       => $openJobs,
        ]);
    }

    /**
     * GET /my-applications - Kullanıcının kendi iş/staj başvurularını görüntülediği sayfa
     * Yalnızca 'student' ve 'alumnus' rollerine açıktır.
     */
    public function myApplications(): void
    {
        $authUser = AuthMiddleware::requireRole(['student', 'alumnus'], false);
        $userId = (int)$authUser['id'];

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $flashSuccess = $_SESSION['user_flash_success'] ?? null;
        $flashError   = $_SESSION['user_flash_error'] ?? null;
        unset($_SESSION['user_flash_success'], $_SESSION['user_flash_error']);

        $applications = JobApplication::forUser($userId);

        View::render('dashboard/applications', [
            'user'         => $authUser,
            'applications' => $applications,
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
        ]);
    }

    /**
     * POST /my-applications/{id}/withdraw - Kullanıcının kendi başvurusunu geri çekmesi
     */
    public function withdrawApplication(string $id): void
    {
        $authUser = AuthMiddleware::requireRole(['student', 'alumnus'], false);
        $userId = (int)$authUser['id'];
        $appId  = (int)$id;

        $app = JobApplication::find($appId);
        if (!$app) {
            http_response_code(404);
            echo __('404 - Başvuru bulunamadı (ID: {appId})', ['appId' => $appId]);
            exit;
        }

        // Sahiplik Kontrolü: Başkasına ait başvuruyu geri çekemez!
        if ((int)$app['applicant_user_id'] !== $userId) {
            AuthMiddleware::denyForbidden(
                __('Sahiplik Kuralı: Yalnızca kendi yaptığınız başvuruları geri çekebilirsiniz.'),
                ['owner (applicant)'],
                false,
                'Yetkisiz Başvuru İşlemi (403 Forbidden)'
            );
        }

        JobApplication::updateStatus($appId, 'withdrawn');

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        // İlan detayındaki "Başvuruyu Geri Çek" kısayolu kullanıcıyı aynı ilana döndürür
        $jobId = (int)$app['job_posting_id'];
        if (($_POST['return_to'] ?? '') === 'job') {
            $_SESSION['job_flash'] = ['type' => 'success', 'text' => __('Başvurunuz geri çekildi. İsterseniz daha sonra yeniden başvurabilirsiniz.')];
            header('Location: /jobs/' . $jobId);
            exit;
        }
        $_SESSION['user_flash_success'] = __('Başvurunuz geri çekildi. İsterseniz daha sonra yeniden başvurabilirsiniz.');
        header('Location: /my-applications');
        exit;
    }

    /**
     * GET /my-jobs - İlan yayınlayabilen rollerin (alumnus, faculty, admin) kendi ilanları
     * ve bu ilanlara gelen başvuruları yönettiği sayfa.
     */
    public function myJobs(): void
    {
        $authUser = AuthMiddleware::requireCanPostJob(false);
        $userId = (int)$authUser['id'];

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $flashSuccess = $_SESSION['user_flash_success'] ?? null;
        $flashError   = $_SESSION['user_flash_error'] ?? null;
        unset($_SESSION['user_flash_success'], $_SESSION['user_flash_error']);

        $myJobs = JobPosting::byUser($userId);
        foreach ($myJobs as &$job) {
            $job['applications'] = JobApplication::forPosting((int)$job['id']);
        }
        unset($job);

        View::render('dashboard/my_jobs', [
            'user'         => $authUser,
            'myJobs'       => $myJobs,
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
        ]);
    }

    /**
     * POST /my-jobs/{jobId}/status - İlan sahibinin kendi ilan durumunu güncellemesi
     */
    public function updateMyJobStatus(string $jobId): void
    {
        $jId = (int)$jobId;
        $job = JobPosting::find($jId);
        if (!$job) {
            http_response_code(404);
            echo __('404 - İş ilanı bulunamadı (ID: {jId})', ['jId' => $jId]);
            exit;
        }

        AuthMiddleware::requireCanManageJob($job, false);

        $status = trim($_POST['status'] ?? 'active');
        $allowed = ['active', 'closed', 'draft', 'archived'];

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (!in_array($status, $allowed, true)) {
            $_SESSION['user_flash_error'] = __('Geçersiz ilan durumu seçildi.');
        } else {
            JobPosting::update($jId, ['status' => $status]);
            $_SESSION['user_flash_success'] = __('"{title}" ilanının durumu güncellendi: {status}.', ['title' => $job['title'], 'status' => self::jobStatusLabel($status)]);
        }

        header('Location: /my-jobs');
        exit;
    }

    /** İlan durum kodunun okunur adı (mesajlarda ham kod gösterilmez) */
    private static function jobStatusLabel(string $status): string
    {
        return match ($status) {
            'closed'   => __('Kapandı'),
            'draft'    => __('Taslak'),
            'archived' => __('Arşivlendi'),
            default    => __('Yayında'),
        };
    }

    /** Başvuru durum kodunun okunur adı */
    private static function applicationStatusLabel(string $status): string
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

    /** Düzenleme/silme için ilanı bulur ve sahiplik (veya admin) yetkisini doğrular */
    private function ownedJobOr404(string $jobId): array
    {
        $job = JobPosting::find((int)$jobId);
        if (!$job) {
            http_response_code(404);
            echo __('404 - İş ilanı bulunamadı (ID: {jId})', ['jId' => (int)$jobId]);
            exit;
        }
        AuthMiddleware::requireCanManageJob($job, false);
        return $job;
    }

    /** Formdaki ilan alanları (yalnızca beklenen anahtarlar alınır) */
    private static function jobFormData(array $post): array
    {
        $fields = ['title', 'company_name', 'employment_type', 'workplace_type', 'location', 'experience_level',
                   'salary_min', 'salary_max', 'salary_currency', 'deadline', 'status', 'description', 'requirements',
                   'contact_email', 'application_url', 'title_en', 'description_en', 'requirements_en'];
        $data = [];
        foreach ($fields as $f) {
            $data[$f] = is_string($post[$f] ?? null) ? trim($post[$f]) : '';
        }
        // Seçim alanları boş/izin dışı gelirse gönderilmemiş sayılır (mevcut değer korunur)
        $choices = [
            'employment_type'  => ['Tam Zamanlı', 'Yarı Zamanlı', 'Staj', 'Sözleşmeli', 'Freelance'],
            'workplace_type'   => ['Ofisten', 'Hibrit', 'Uzaktan / Remote'],
            'experience_level' => ['Giriş Seviyesi', 'Orta Seviye', 'Kıdemli', 'Uzman'],
            'status'           => ['active', 'closed', 'draft', 'archived'],
            'salary_currency'  => ['TRY', 'USD', 'EUR'],
        ];
        foreach ($choices as $f => $allowed) {
            if (!in_array($data[$f], $allowed, true)) {
                unset($data[$f]);
            }
        }
        return $data;
    }

    /**
     * GET /my-jobs/{jobId}/edit - İlan sahibinin (veya admin'in) ilanı düzenlediği form
     */
    public function editJob(string $jobId): void
    {
        $authUser = AuthMiddleware::requireAuth(false);
        $job = $this->ownedJobOr404($jobId);

        View::render('dashboard/job_edit', [
            'user'   => $authUser,
            'job'    => $job,
            'old'    => $job,
            'errors' => [],
        ]);
    }

    /**
     * POST /my-jobs/{jobId}/edit - İlan güncelleme (başlık, maaş, açıklama, İngilizce sürüm, son tarih, durum)
     */
    public function updateJob(string $jobId): void
    {
        $authUser = AuthMiddleware::requireAuth(false);
        $job = $this->ownedJobOr404($jobId);
        $data = self::jobFormData($_POST);

        $toValidate = $data;
        // Son tarihi değişmemiş eski bir ilanı düzenlerken "geçmiş tarih" hatası verilmez
        if ($data['deadline'] !== '' && $data['deadline'] === (string)($job['deadline'] ?? '')) {
            unset($toValidate['deadline']);
        }
        $errors = JobPosting::validate($toValidate, true);

        if (!empty($errors)) {
            http_response_code(422);
            View::render('dashboard/job_edit', [
                'user'   => $authUser,
                'job'    => $job,
                'old'    => array_merge($job, $data),
                'errors' => $errors,
            ]);
            return;
        }

        JobPosting::update((int)$job['id'], $data);

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['user_flash_success'] = __('"{title}" ilanı güncellendi.', ['title' => $data['title']]);
        header('Location: /my-jobs');
        exit;
    }

    /**
     * POST /my-jobs/{jobId}/delete - İlan sahibinin (veya admin'in) ilanı kalıcı olarak silmesi
     */
    public function deleteJob(string $jobId): void
    {
        AuthMiddleware::requireAuth(false);
        $job = $this->ownedJobOr404($jobId);
        JobPosting::delete((int)$job['id']);

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['user_flash_success'] = __('"{title}" ilanı silindi.', ['title' => $job['title']]);
        header('Location: /my-jobs');
        exit;
    }

    /**
     * POST /my-jobs/{jobId}/applications/{appId}/status - İlan sahibinin gelen başvuruyu değerlendirmesi
     */
    public function updateApplicantStatus(string $jobId, string $appId): void
    {
        $jId = (int)$jobId;
        $aId = (int)$appId;

        $job = JobPosting::find($jId);
        if (!$job) {
            http_response_code(404);
            echo __('404 - İş ilanı bulunamadı (ID: {jId})', ['jId' => $jId]);
            exit;
        }

        AuthMiddleware::requireCanManageJob($job, false);

        $app = JobApplication::find($aId);
        if (!$app || (int)$app['job_posting_id'] !== $jId) {
            http_response_code(404);
            echo __('404 - Bu ilana ait başvuru bulunamadı.');
            exit;
        }

        $status  = trim($_POST['status'] ?? 'reviewing');
        $allowed = ['applied', 'reviewing', 'interview', 'accepted', 'rejected'];

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (!in_array($status, $allowed, true)) {
            $_SESSION['user_flash_error'] = __('Geçersiz değerlendirme durumu.');
        } else {
            JobApplication::updateStatus($aId, $status);
            $_SESSION['user_flash_success'] = __('{applicant_name} adlı adayın başvuru durumu güncellendi: {status}.', ['applicant_name' => $app['applicant_name'], 'status' => self::applicationStatusLabel($status)]);
        }

        header('Location: /my-jobs');
        exit;
    }
}
