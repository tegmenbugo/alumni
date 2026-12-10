<?php
namespace App\Controllers;

use App\Models\JobPosting;
use App\Models\JobApplication;
use App\Models\User;
use App\Core\Response;
use App\Middlewares\AuthMiddleware;
use App\Services\MailtrapService;
use App\Services\ExchangeRateService;

/**
 * ApiJobController (REST API Controller)
 * İş ve staj ilanları için doğrudan (direct) ve ilişkisel (nested) API rotalarını yönetir.
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming - Hafta 06 (Görev 4 & 5)
 */
class ApiJobController
{
    private function getJsonInput(): array
    {
        $raw = \App\Core\Security::requestBody();
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    // =========================================================================
    // DOĞRUDAN ROTALAR (DIRECT ROUTES)
    // =========================================================================

    /**
     * GET /api/jobs - Tüm ilanları listele (Filtreleme & Arama destekli)
     */
    public function index(): void
    {
        // ddd.md 8.3: Admin dışındakiler yalnızca aktif ilanları listeler (taslaklar gizli)
        $filters = [
            'status'          => AuthMiddleware::hasRole('admin') ? ($_GET['status'] ?? null) : 'active',
            'employment_type' => $_GET['type'] ?? null,
            'workplace_type'  => $_GET['workplace'] ?? null,
            'company'         => $_GET['company'] ?? null,
            'q'               => $_GET['q'] ?? null,
        ];
        // Herkese açık "aktif" listede süresi geçen ilanlar yer almaz
        if (($filters['status'] ?? null) === 'active') {
            $filters['open'] = true;
        }

        $jobs = JobPosting::all(array_filter($filters));
        Response::json(ExchangeRateService::attachSalaryConversions($jobs), 200);
    }

    /**
     * POST /api/jobs - Yeni iş ilanı oluştur
     * ddd.md Hafta 07 İş Kuralları + Hafta 09 AuthMiddleware (Sadece alumnus, faculty, admin)
     */
    public function store(): void
    {
        // Hafta 09 (Görev 4): AuthMiddleware - Yalnızca alumnus, faculty, admin ilan yayınlayabilir
        $authUser = AuthMiddleware::requireCanPostJob(true);

        $raw = \App\Core\Security::requestBody();
        if (trim($raw) === '') {
            Response::json([
                'error' => 'Boş istek gövdesi (Empty request body)',
                'message' => 'Lütfen JSON formatında geçerli bir veri gönderin.'
            ], 400);
            return;
        }

        $data = json_decode($raw, true);
        if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
            Response::json([
                'error' => 'Geçersiz JSON sözdizimi (Invalid JSON syntax)',
                'message' => 'JSON ayrıştırılamadı: ' . json_last_error_msg()
            ], 400);
            return;
        }

        // Hafta 07: ddd.md Doğrulama Kuralları
        $errors = JobPosting::validate($data);

        // Admin değilse ilan sahibi daima oturum açmış kullanıcıdır; admin başkası adına açabilir
        if ($authUser['role'] === 'admin' && !empty($data['posted_by_user_id'])) {
            $targetUser = User::find((int)$data['posted_by_user_id']);
            if (!$targetUser) {
                $errors['posted_by_user_id'] = 'Belirtilen kullanıcı (posted_by_user_id: ' . (int)$data['posted_by_user_id'] . ') sistemde mevcut değil.';
            }
        } else {
            $data['posted_by_user_id'] = (int)$authUser['id'];
        }

        if (!empty($errors)) {
            Response::json([
                'error'   => 'Doğrulama hatası (Validation Failed)',
                'message' => 'Gönderilen ilan verileri ddd.md iş kurallarına uymuyor.',
                'errors'  => $errors
            ], 422);
            return;
        }

        $job = JobPosting::create($data);
        Response::json([
            'message' => 'İş ilanı başarıyla oluşturuldu.',
            'data'    => $job
        ], 201);
    }

    /**
     * GET /api/jobs/{id} - Tekil ilan detayını ve başvuru sayısını getir
     */
    public function show(string $id): void
    {
        if (!is_numeric($id) || (int)$id <= 0) {
            Response::json([
                'error'   => 'Geçersiz parametre (Invalid ID)',
                'message' => 'İlan ID değeri pozitif bir tamsayı olmalıdır.'
            ], 400);
            return;
        }

        $job = JobPosting::find((int)$id);

        // Yayınlanmamış (draft) ilan yalnızca sahibine ve admin'e görünür; diğerleri için yok sayılır
        if ($job && ($job['status'] ?? 'active') === 'draft' && !AuthMiddleware::canManageJob($job)) {
            $job = null;
        }

        if (!$job) {
            Response::json(['error' => 'İş ilanı bulunamadı (ID: ' . $id . ')'], 404);
            return;
        }

        $job['applications_count'] = count(JobPosting::applications((int)$id));
        $job['salary_converted'] = ExchangeRateService::convertSalary($job);
        Response::json($job, 200);
    }

    /**
     * PUT /api/jobs/{id} - İlan bilgilerini güncelle
     */
    public function update(string $id): void
    {
        if (!is_numeric($id) || (int)$id <= 0) {
            Response::json([
                'error'   => 'Geçersiz parametre (Invalid ID)',
                'message' => 'İlan ID değeri pozitif bir tamsayı olmalıdır.'
            ], 400);
            return;
        }

        $jobId = (int)$id;
        $existing = JobPosting::find($jobId);
        if (!$existing) {
            Response::json(['error' => 'İş ilanı bulunamadı (ID: ' . $id . ')'], 404);
            return;
        }

        // Hafta 09 (Görev 4): AuthMiddleware - Yalnızca ilanın sahibi veya admin güncelleyebilir
        AuthMiddleware::requireCanManageJob($existing, true);

        $raw = \App\Core\Security::requestBody();
        if (trim($raw) === '') {
            Response::json([
                'error' => 'Boş istek gövdesi',
                'message' => 'Güncelleme için JSON formatında alanlar gönderilmelidir.'
            ], 400);
            return;
        }

        $data = json_decode($raw, true);
        if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
            Response::json([
                'error' => 'Geçersiz JSON sözdizimi',
                'message' => json_last_error_msg()
            ], 400);
            return;
        }

        // Güncelleme validasyonu
        $errors = JobPosting::validate($data, true);
        if (!empty($errors)) {
            Response::json([
                'error'   => 'Doğrulama hatası (Validation Failed)',
                'message' => 'Güncellenmek istenen veriler kurallara uymuyor.',
                'errors'  => $errors
            ], 422);
            return;
        }

        $updated = JobPosting::update($jobId, $data);
        Response::json([
            'message' => 'İş ilanı başarıyla güncellendi.',
            'data'    => $updated
        ], 200);
    }

    /**
     * DELETE /api/jobs/{id} - İlanı sil
     */
    public function destroy(string $id): void
    {
        $jobId = (int)$id;
        $existing = JobPosting::find($jobId);
        if (!$existing) {
            Response::json(['error' => 'İş ilanı bulunamadı (ID: ' . $id . ')'], 404);
            return;
        }

        // Hafta 09 (Görev 4): AuthMiddleware - Yalnızca ilanın sahibi veya admin silebilir
        AuthMiddleware::requireCanManageJob($existing, true);

        $deleted = JobPosting::delete($jobId);
        Response::json(['message' => 'İş ilanı başarıyla silindi', 'job' => $deleted], 200);
    }

    // =========================================================================
    // İLİŞKİSEL / İÇ İÇE ROTALAR (NESTED ROUTES) - Görev 4 & 5
    // =========================================================================

    /**
     * NESTED: GET /api/users/{userId}/jobs
     * Belirli bir mezunun açtığı tüm iş ilanlarını listeler.
     */
    public function userJobs(string $userId): void
    {
        $uId = (int)$userId;
        $user = User::find($uId);

        if (!$user) {
            Response::json(['error' => 'Kullanıcı bulunamadı (ID: ' . $userId . ')'], 404);
            return;
        }

        $jobs = JobPosting::byUser($uId);
        Response::json([
            'user'  => ['id' => $user['id'], 'name' => $user['name'], 'company' => $user['company']],
            'count' => count($jobs),
            'jobs'  => $jobs
        ], 200);
    }

    /**
     * NESTED: POST /api/users/{userId}/jobs
     * Belirli bir mezun adına yeni bir iş ilanı oluşturur.
     */
    public function userStoreJob(string $userId): void
    {
        $authUser = AuthMiddleware::requireCanPostJob(true);

        $uId = (int)$userId;
        if ($authUser['role'] !== 'admin' && (int)$authUser['id'] !== $uId) {
            AuthMiddleware::denyForbidden(
                '🚫 Başka bir kullanıcı adına iş ilanı açamazsınız. Yalnızca kendi adınıza veya admin yetkisiyle ilan açabilirsiniz.',
                ['owner', 'admin'],
                true
            );
        }

        $user = User::find($uId);

        if (!$user) {
            Response::json(['error' => 'Kullanıcı bulunamadı (ID: ' . $userId . ')'], 404);
            return;
        }

        $data = $this->getJsonInput();
        $data['posted_by_user_id'] = $uId;

        $errors = JobPosting::validate($data);
        if (!empty($errors)) {
            Response::json([
                'error'   => 'Doğrulama hatası (Validation Failed)',
                'message' => 'Gönderilen ilan verileri kurallara uymuyor.',
                'errors'  => $errors
            ], 422);
            return;
        }

        $job = JobPosting::create($data);
        Response::json($job, 201);
    }

    /**
     * NESTED: GET /api/jobs/{jobId}/applications
     * Belirli bir ilana yapılan tüm başvuruları listeler (Sadece ilan sahibi veya admin).
     */
    public function jobApplications(string $jobId): void
    {
        $jId = (int)$jobId;
        $job = JobPosting::find($jId);

        if (!$job) {
            Response::json(['error' => 'İş ilanı bulunamadı (ID: ' . $jobId . ')'], 404);
            return;
        }

        AuthMiddleware::requireCanManageJob($job, true);

        $applications = JobApplication::forPosting($jId);
        Response::json([
            'job'          => ['id' => $job['id'], 'title' => $job['title'], 'company' => $job['company_name']],
            'count'        => count($applications),
            'applications' => $applications
        ], 200);
    }

    /**
     * NESTED: POST /api/jobs/{jobId}/applications
     * Belirli bir ilana yeni başvuru yapar (Sadece student/alumnus; kendi ilanına başvuramaz).
     */
    public function applyJob(string $jobId): void
    {
        $jId = (int)$jobId;
        $job = JobPosting::find($jId);

        if (!$job) {
            Response::json(['error' => 'İş ilanı bulunamadı (ID: ' . $jobId . ')'], 404);
            return;
        }

        $authUser = AuthMiddleware::requireCanApplyJob($job, true);

        if (($job['status'] ?? 'active') !== 'active') {
            Response::json(['error' => 'İlan başvuruya kapalı (400)', 'message' => 'Yalnızca aktif ilanlara başvurulabilir (ddd.md Kural 9.3.1).'], 400);
            return;
        }
        if (JobPosting::isExpired($job)) {
            Response::json(['error' => 'İlan başvuruya kapalı (400)', 'message' => 'Bu ilanın son başvuru tarihi geçti (ddd.md Kural 9.3).'], 400);
            return;
        }

        $data = $this->getJsonInput() ?? [];
        $data = [
            'job_posting_id'    => $jId,
            'applicant_user_id' => (int)$authUser['id'],
            'status'            => 'applied',
            'cover_letter'      => trim((string)($data['cover_letter'] ?? '')),
            'resume_url'        => trim((string)($data['resume_url'] ?? '')),
            'portfolio_url'     => trim((string)($data['portfolio_url'] ?? '')),
        ];

        $errors = JobApplication::validate($data);
        if (!empty($errors)) {
            Response::json(['error' => 'Doğrulama Hatası (422)', 'errors' => $errors], 422);
            return;
        }

        // Hafta 13: Mükerrer başvuru önceden UNIQUE kısıtı nedeniyle 500 veriyordu
        $existing = JobApplication::findByJobAndUser($jId, (int)$authUser['id']);
        if ($existing && ($existing['status'] ?? '') !== 'withdrawn') {
            Response::json([
                'error'       => 'Mükerrer Başvuru (409 Conflict)',
                'message'     => 'Bu ilana zaten başvurdunuz.',
                'application' => ['id' => (int)$existing['id'], 'status' => $existing['status']],
            ], 409);
            return;
        }

        $app = $existing
            ? JobApplication::resubmit((int)$existing['id'], $data)
            : JobApplication::create($data);
        $jobOwner = !empty($job['posted_by_user_id']) ? User::find((int)$job['posted_by_user_id']) : null;
        $mailResult = MailtrapService::sendJobApplicationNotification($job, $authUser, $jobOwner);

        Response::json([
            'message'     => 'Başvurunuz başarıyla kaydedildi.',
            'application' => $app,
            'mail'        => $mailResult,
        ], 201);
    }

    /**
     * NESTED: GET /api/users/{userId}/applications
     * Belirli bir mezun/öğrencinin yaptığı tüm başvuruları listeler (Sadece kendisi veya admin).
     */
    public function userApplications(string $userId): void
    {
        $uId = (int)$userId;
        AuthMiddleware::requireCanEditUser($uId, true);

        $user = User::find($uId);

        if (!$user) {
            Response::json(['error' => 'Kullanıcı bulunamadı (ID: ' . $userId . ')'], 404);
            return;
        }

        $apps = JobApplication::forUser($uId);
        Response::json([
            'applicant'    => ['id' => $user['id'], 'name' => $user['name'], 'email' => $user['email']],
            'count'        => count($apps),
            'applications' => $apps
        ], 200);
    }
}
