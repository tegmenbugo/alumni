<?php
namespace App\Controllers;

use App\Models\User;
use App\Core\Response;
use App\Middlewares\AuthMiddleware;

/**
 * ApiUserController (MVC - API Controller Katmanı)
 * /api/users uç noktaları için JSON tabanlı REST API CRUD işlemlerini yönetir.
 */
class ApiUserController
{
    private function getJsonInput(): ?array
    {
        $raw = file_get_contents('php://input');
        if (empty($raw)) {
            return null;
        }
        return json_decode($raw, true);
    }

    /**
     * GET /api/users - Tüm kullanıcıları listele (READ ALL / Search)
     */
    public function index(): void
    {
        $search = trim($_GET['q'] ?? '');
        $users = !empty($search) ? User::search($search, \App\Middlewares\AuthMiddleware::isAuthenticated()) : User::all();

        // ddd.md 8.3 (Hafta 13 güvenlik): Ziyaretçi yalnızca temel listeyi görür, e-posta adresleri gizlenir
        if (!AuthMiddleware::isAuthenticated()) {
            $users = array_map(static function (array $u): array {
                unset($u['email']);
                return $u;
            }, $users);
        }

        Response::json($users, 200);
    }

    /**
     * GET /api/users/{id} - ID ile tek kullanıcı getir (READ ONE)
     */
    public function show(string $id): void
    {
        // ddd.md 8.3: Detaylı profil için oturum zorunlu (401)
        AuthMiddleware::requireAuth(true);

        $userId = (int)$id;
        $user = User::find($userId);

        if (!$user) {
            Response::json(['error' => "ID {$userId} numaralı kullanıcı bulunamadı."], 404);
        }

        Response::json($user, 200);
    }

    /**
     * POST /api/users - Yeni kullanıcı oluştur (CREATE)
     */
    public function store(): void
    {
        // Hafta 13 güvenlik: API'den kullanıcı oluşturma yalnızca admin (herkes /api/auth/register kullanır)
        AuthMiddleware::requireRole(['admin'], true);

        $input = $this->getJsonInput();

        if (!$input || empty(trim($input['name'] ?? ''))) {
            Response::json([
                'error' => "Geçersiz istek. 'name' alanı zorunludur.",
                'example' => [
                    'name' => 'Elif Kaya',
                    'graduationYear' => 2024,
                    'email' => 'elif.kaya@alumni.iu.edu.tr',
                    'department' => 'Yönetim Bilişim Sistemleri',
                    'company' => 'Tech Corp'
                ]
            ], 400);
        }

        $newUser = User::create($input);
        Response::json($newUser, 201);
    }

    /**
     * PUT /api/users/{id} - Kullanıcıyı tamamen güncelle (FULL UPDATE)
     */
    public function update(string $id): void
    {
        $userId = (int)$id;
        // ddd.md 8.3 Sahiplik Kuralı: yalnızca kendi kaydı veya admin
        AuthMiddleware::requireCanEditUser($userId, true);
        $input = $this->getJsonInput();

        if (!$input || empty(trim($input['name'] ?? ''))) {
            Response::json(['error' => "Geçersiz istek. 'name' alanı zorunludur."], 400);
        }

        $updated = User::update($userId, $input);

        if (!$updated) {
            Response::json(['error' => "ID {$userId} numaralı kullanıcı bulunamadı."], 404);
        }

        Response::json($updated, 200);
    }

    /**
     * PATCH /api/users/{id} - Kullanıcı alanını kısmen güncelle (PARTIAL UPDATE)
     */
    public function patch(string $id): void
    {
        $userId = (int)$id;
        // ddd.md 8.3 Sahiplik Kuralı: yalnızca kendi kaydı veya admin
        AuthMiddleware::requireCanEditUser($userId, true);
        $input = $this->getJsonInput();

        if (!$input) {
            Response::json(['error' => 'Güncellenecek geçerli bir JSON gövdesi gönderiniz.'], 400);
        }

        $updated = User::patch($userId, $input);

        if (!$updated) {
            Response::json(['error' => "ID {$userId} numaralı kullanıcı bulunamadı."], 404);
        }

        Response::json($updated, 200);
    }

    /**
     * DELETE /api/users/{id} - Kullanıcıyı sil (DELETE)
     */
    public function destroy(string $id): void
    {
        $userId = (int)$id;
        // ddd.md 8.3: Kullanıcı silme yalnızca admin; admin kendi hesabını API'den silemez
        $admin = AuthMiddleware::requireRole(['admin'], true);
        if ($userId === (int)$admin['id']) {
            Response::json(['error' => 'Kendi admin hesabınızı silemezsiniz.'], 403);
        }
        $deleted = User::delete($userId);

        if (!$deleted) {
            Response::json(['error' => "ID {$userId} numaralı kullanıcı bulunamadı."], 404);
        }

        Response::json([
            'message' => "ID {$userId} numaralı kullanıcı başarıyla silindi.",
            'deletedUser' => $deleted
        ], 200);
    }
}
