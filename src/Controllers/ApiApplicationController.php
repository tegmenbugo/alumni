<?php
namespace App\Controllers;

use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Core\Response;
use App\Middlewares\AuthMiddleware;

/**
 * ApiApplicationController (REST API Controller)
 * Başvurular için doğrudan (direct) yönetim uç noktaları.
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming - Hafta 06 (Görev 4 & 5)
 */
class ApiApplicationController
{
    private function getJsonInput(): array
    {
        $raw = \App\Core\Security::requestBody();
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    /**
     * GET /api/applications - Tüm başvuruları listele
     */
    public function index(): void
    {
        // Hafta 13 güvenlik: Tüm başvuruların listesi (ön yazı, aday iletişim bilgisi) yalnızca admin'e açık
        AuthMiddleware::requireRole(['admin'], true);

        $filters = [
            'status' => $_GET['status'] ?? null,
            'job_id' => $_GET['job_id'] ?? null
        ];

        $apps = JobApplication::all(array_filter($filters));
        Response::json($apps, 200);
    }

    /**
     * GET /api/applications/{id} - Tekil başvuru detayı
     */
    public function show(string $id): void
    {
        $authUser = AuthMiddleware::requireAuth(true);
        $app = JobApplication::find((int)$id);

        if (!$app) {
            Response::json(['error' => 'Başvuru bulunamadı (ID: ' . $id . ')'], 404);
            return;
        }

        // Hafta 13 güvenlik: Başvuruyu yalnızca başvuran kişi, ilanın sahibi veya admin görebilir
        $isApplicant = (int)($app['applicant_user_id'] ?? 0) === (int)$authUser['id'];
        if (!$isApplicant) {
            $job = JobPosting::find((int)($app['job_posting_id'] ?? 0));
            if ($job) {
                AuthMiddleware::requireCanManageJob($job, true);
            } else {
                AuthMiddleware::requireRole(['admin'], true);
            }
        }

        Response::json($app, 200);
    }

    /**
     * PATCH /api/applications/{id} - Başvuru durumunu güncelle (applied, reviewing, interview, accepted, rejected)
     */
    public function updateStatus(string $id): void
    {
        $app = JobApplication::find((int)$id);
        if (!$app) {
            Response::json(['error' => 'Başvuru bulunamadı (ID: ' . $id . ')'], 404);
            return;
        }

        // Hafta 09 (Görev 4): Başvuru durumunu yalnızca ilgili ilanın sahibi veya admin güncelleyebilir
        $job = JobPosting::find((int)($app['job_posting_id'] ?? 0));
        if ($job) {
            AuthMiddleware::requireCanManageJob($job, true);
        } else {
            AuthMiddleware::requireRole(['admin'], true);
        }

        $data = $this->getJsonInput();
        $status = $data['status'] ?? null;

        if (!$status) {
            Response::json(['error' => 'status alanı zorunludur (applied, reviewing, interview, accepted, rejected)'], 400);
            return;
        }
        // Hafta 14: yalnızca tanımlı değerlendirme durumları kabul edilir (önceden her metin yazılabiliyordu)
        if (!in_array($status, JobApplication::REVIEW_STATUSES, true)) {
            Response::json([
                'error'   => 'Geçersiz başvuru durumu (422)',
                'message' => 'status şu değerlerden biri olmalıdır: ' . implode(', ', JobApplication::REVIEW_STATUSES),
            ], 422);
            return;
        }

        $updated = JobApplication::updateStatus((int)$id, $status);
        if ($updated) {
            \App\Services\MailtrapService::notifyApplicationStatusChange($app, (string)$status);
        }
        Response::json([
            'message'     => 'Başvuru durumu güncellendi',
            'application' => $updated
        ], 200);
    }

    /**
     * DELETE /api/applications/{id} - Başvuruyu geri çek / sil
     */
    public function destroy(string $id): void
    {
        $app = JobApplication::find((int)$id);
        if (!$app) {
            Response::json(['error' => 'Başvuru bulunamadı (ID: ' . $id . ')'], 404);
            return;
        }

        // Hafta 09 (Görev 4): Yalnızca başvuruyu yapan aday veya admin silebilir
        AuthMiddleware::requireCanEditUser((int)($app['applicant_user_id'] ?? 0), true);

        $deleted = JobApplication::delete((int)$id);

        Response::json([
            'message'     => 'Başvuru başarıyla silindi',
            'application' => $deleted
        ], 200);
    }
}
