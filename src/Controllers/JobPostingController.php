<?php
namespace App\Controllers;

use App\Models\JobPosting;
use App\Models\JobApplication;
use App\Models\User;
use App\Core\View;
use App\Core\Paginator;
use App\Core\Response;
use App\Middlewares\AuthMiddleware;
use App\Services\MailtrapService;
use App\Services\ExchangeRateService;

/**
 * JobPostingController (MVC - Web View Katmanı)
 * İş ve staj ilanlarının tarayıcı arayüzü (UI) ve başvuru süreçlerini yönetir.
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming - Hafta 06 (Ödev / UI)
 */
class JobPostingController
{
    /**
     * GET /jobs - İş ve Staj İlanları Portalı (UI Listeleme)
     */
    public function index(): void
    {
        // ddd.md 8.3: Taslak (draft) ve kapalı (closed) ilanları yalnızca admin listeleyebilir.
        // Önceden ?status=draft ile herkes görebiliyordu (Hafta 13 düzeltmesi).
        $statusFilter = AuthMiddleware::hasRole('admin') ? ($_GET['status'] ?? 'active') : 'active';

        $filters = [
            'status'          => $statusFilter,
            'employment_type' => $_GET['type'] ?? null,
            'workplace_type'  => $_GET['workplace'] ?? null,
            'q'               => $_GET['q'] ?? null,
            // Süresi geçen ilanlar herkese açık listede gösterilmez (sahibi /my-jobs'ta görür)
            'open'            => $statusFilter === 'active',
        ];

        $jobs = JobPosting::all(array_filter($filters));
        $users = User::all();
        $totalJobs = JobPosting::count();

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $flashMessage = $_SESSION['jobs_flash'] ?? null;
        unset($_SESSION['jobs_flash']);

        // Hafta 14: sıralama (varsayılan en yeni; sorgu zaten created_at DESC döner)
        $jobs = self::sortJobs($jobs, (string)($_GET['sort'] ?? ''));

        // Hafta 14 geri bildirim: sayfa başına 12 ilan; kur dönüşümü yalnızca görünen ilanlar için yapılır
        $pager = Paginator::paginate($jobs, 12);

        View::render('jobs/index', [
            'jobs'        => ExchangeRateService::attachSalaryConversions($pager['items']),
            'pager'       => $pager,
            'resultCount' => $pager['total'],
            'users'       => $users,
            'totalJobs'   => $totalJobs,
            'filters'     => $filters,
            'message'     => $flashMessage
        ]);
    }

    /**
     * İlan listesi sıralaması:
     *  - deadline: son başvuru tarihi en yakın olan önce; tarihsiz ilanlar sonda
     *  - salary:   en yüksek maaş önce; farklı para birimleri TL karşılığına çevrilerek karşılaştırılır
     *              (kur alınamazsa yalnızca TL ilanlar sıralanır), maaşsız ilanlar sonda
     * Eşitlikte orijinal (en yeni) sıra korunur.
     */
    private static function sortJobs(array $jobs, string $sort): array
    {
        if (!in_array($sort, ['deadline', 'salary'], true)) {
            return $jobs;
        }
        $keyed = [];
        foreach (array_values($jobs) as $i => $job) {
            if ($sort === 'deadline') {
                $d = substr((string)($job['deadline'] ?? ''), 0, 10);
                $key = $d !== '' ? $d : '9999-12-31';
            } else {
                $amount = (float)($job['salary_max'] ?: ($job['salary_min'] ?: 0));
                $try = $amount > 0 ? ExchangeRateService::convert($amount, (string)($job['salary_currency'] ?: 'TRY'), 'TRY') : null;
                $key = $try !== null ? -$try : PHP_FLOAT_MAX; // yüksek maaş önce
            }
            $keyed[] = [$key, $i, $job];
        }
        usort($keyed, static fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        return array_column($keyed, 2);
    }

    /**
     * GET /jobs/{id} - Tekil İlan Detayı & Başvuru Ekranı (UI)
     */
    public function show(string $id): void
    {
        $jobId = (int)$id;
        $job = JobPosting::find($jobId);

        // Yayınlanmamış (draft) ilan yalnızca sahibine ve admin'e görünür
        if (!$job || (($job['status'] ?? 'active') === 'draft' && !AuthMiddleware::canManageJob($job))) {
            $this->jobNotFound($id);
        }

        AuthMiddleware::startSession();
        $flash = $_SESSION['job_flash'] ?? null;
        unset($_SESSION['job_flash']);

        $authUser = AuthMiddleware::user();
        $allApplications = JobApplication::forPosting($jobId);

        // Hafta 13 gizlilik: Aday listesi (ad, e-posta, ön yazı) yalnızca ilan sahibine ve admin'e gösterilir
        $canManage = $authUser !== null && AuthMiddleware::canManageJob($job, $authUser);
        $myApplication = $authUser !== null
            ? JobApplication::findByJobAndUser($jobId, (int)$authUser['id'])
            : null;

        View::render('jobs/show', [
            'job'              => $job + ['salary_converted' => ExchangeRateService::convertSalary($job)],
            'applications'     => $canManage ? $allApplications : [],
            'applicationCount' => count($allApplications),
            'canManage'        => $canManage,
            'myApplication'    => $myApplication,
            'flash'            => $flash,
        ]);
    }

    /**
     * Bulunamayan ilan için uygulamanın 404 sayfası.
     */
    private function jobNotFound(string $id): never
    {
        http_response_code(404);
        View::render('errors/404', [
            'path'   => '/jobs/' . $id,
            'reason' => __('Aradığınız iş ilanı bulunamadı, kaldırılmış veya yayından kaldırılmış olabilir.'),
        ]);
        exit;
    }

    /**
     * POST /jobs - Yeni İlan Yayınlama (Web Formu)
     * ddd.md Bölüm 8.3: Yalnızca alumnus, faculty ve admin iş ilanı yayınlayabilir.
     * student rolündeki kullanıcılar 403 Forbidden alır.
     */
    public function store(): void
    {
        // Hafta 09 (Görev 4): AuthMiddleware - İlan yayınlama yetki kontrolü
        $authUser = AuthMiddleware::requireCanPostJob(false);

        $errors = JobPosting::validate($_POST);
        $message = null;

        if (empty($errors)) {
            // Oturum açmış kullanıcının ID'sini otomatik olarak ilan sahibi yap
            $userId = (int)$authUser['id'];
            $title = trim($_POST['title']);
            $company = trim($_POST['company_name'] ?? ($_POST['company'] ?? ''));

            JobPosting::create([
                'posted_by_user_id' => $userId,
                'title'              => $title,
                'company_name'       => $company,
                'employment_type'    => $_POST['employment_type'] ?? 'Tam Zamanlı',
                'workplace_type'     => $_POST['workplace_type'] ?? 'Hibrit',
                'location'           => $_POST['location'] ?? ($_POST['city'] ?? 'İstanbul, Türkiye'),
                'experience_level'   => $_POST['experience_level'] ?? 'Giriş Seviyesi',
                'salary_min'         => !empty($_POST['salary_min']) ? (float)$_POST['salary_min'] : null,
                'salary_max'         => !empty($_POST['salary_max']) ? (float)$_POST['salary_max'] : null,
                'salary_currency'    => $_POST['salary_currency'] ?? 'TRY',
                'description'        => !empty($_POST['description']) ? trim($_POST['description']) : null,
                'requirements'       => trim($_POST['requirements'] ?? ''),
                'contact_email'      => trim($_POST['contact_email'] ?? ''),
                'application_url'    => trim($_POST['application_url'] ?? ''),
                'status'             => 'active',
                'deadline'           => !empty($_POST['deadline']) ? $_POST['deadline'] : null,
                // Hafta 14: isteğe bağlı İngilizce sürüm (İngilizce arayüzde gösterilir)
                'title_en'           => $_POST['title_en'] ?? null,
                'description_en'     => $_POST['description_en'] ?? null,
                'requirements_en'    => $_POST['requirements_en'] ?? null,
            ]);
            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
            $_SESSION['jobs_flash'] = __('\'{title}\' ({company}) ilanı başarıyla yayınlandı!', ['title' => $title, 'company' => $company]);
            header('Location: /jobs');
            exit;
        } else {
            $message = __('İlan oluşturulamadı: {errors}', ['errors' => implode(' | ', $errors)]);
        }

        $jobs = JobPosting::all();
        $users = User::all();
        $totalJobs = JobPosting::count();

        View::render('jobs/index', [
            'jobs'      => ExchangeRateService::attachSalaryConversions($jobs),
            'users'     => $users,
            'totalJobs' => $totalJobs,
            'filters'   => [],
            'message'   => $message,
            'errors'    => $errors
        ]);
    }

    /**
     * POST /jobs/{id}/apply - İlana Başvuru Yapma (Web Formu)
     * ddd.md Bölüm 8.3: Yalnızca student ve alumnus başvurabilir.
     * Kendi ilanına başvuru yasağı (Conflict of Interest) denetlenir.
     */
    public function apply(string $id): void
    {
        $jobId = (int)$id;
        $job = JobPosting::find($jobId);

        if (!$job) {
            $this->jobNotFound($id);
        }

        // Hafta 09 (Görev 4): AuthMiddleware - Başvuru yetkisi ve çıkar çatışması kontrolü
        $authUser = AuthMiddleware::requireCanApplyJob($job, false);
        $back = '/jobs/' . $jobId . '#apply-card';

        $flash = static function (string $type, string $text) use ($back): never {
            $_SESSION['job_flash'] = ['type' => $type, 'text' => $text];
            header('Location: ' . $back);
            exit;
        };

        // ddd.md Kural 9.3: Yalnızca aktif ilanlara başvurulabilir
        if (($job['status'] ?? 'active') !== 'active') {
            $flash('warning', __('Bu ilan artık başvuruya açık değil.'));
        }
        if (JobPosting::isExpired($job)) {
            $flash('warning', __('Bu ilanın son başvuru tarihi geçti.'));
        }

        $data = [
            'job_posting_id'    => $jobId,
            'applicant_user_id' => (int)$authUser['id'],
            'status'            => 'applied',
            'cover_letter'      => trim($_POST['cover_letter'] ?? ''),
            'resume_url'        => trim($_POST['resume_url'] ?? ''),
            'portfolio_url'     => trim($_POST['portfolio_url'] ?? ''),
        ];

        $errors = JobApplication::validate($data);
        if (!empty($errors)) {
            $flash('danger', implode(' ', $errors));
        }

        // Hafta 13: Mükerrer başvuru önceden veritabanı UNIQUE hatasıyla 500 veriyordu
        $existing = JobApplication::findByJobAndUser($jobId, (int)$authUser['id']);
        if ($existing && ($existing['status'] ?? '') !== 'withdrawn') {
            $flash('info', __('Bu ilana zaten başvurdunuz. Başvurunuzun güncel durumunu aşağıda görebilirsiniz.'));
        }

        if ($existing) {
            JobApplication::resubmit((int)$existing['id'], $data);
        } else {
            JobApplication::create($data);
        }

        // Mailtrap Dış Servisi: Adaya onay ve ilan sahibine bildirim gönder
        $jobOwner = !empty($job['posted_by_user_id']) ? User::find((int)$job['posted_by_user_id']) : null;
        MailtrapService::sendJobApplicationNotification($job, $authUser, $jobOwner);

        // Post/Redirect/Get: sayfa yenilendiğinde form tekrar gönderilmez
        $flash('success', $existing
            ? __('Başvurunuz yeniden gönderildi. İlan sahibine bildirim iletildi.')
            : __('Başvurunuz alındı! İlan sahibine bildirim iletildi; durumunu "Başvurularım" sayfasından takip edebilirsiniz.'));
    }
}
