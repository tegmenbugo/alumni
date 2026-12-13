<?php
namespace App\Controllers;

use App\Models\User;
use App\Models\Profile;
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
        $raw = \App\Core\Security::requestBody();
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
        // Hafta 13 (Feedback 4): ?q=&role=&year=&department=&sort= filtreleri (web rehberiyle aynı sorgu)
        $isMember = AuthMiddleware::isAuthenticated();
        $users = User::directory([
            'q'          => $_GET['q'] ?? '',
            'role'       => $_GET['role'] ?? '',
            'year'       => $_GET['year'] ?? '',
            'department' => $_GET['department'] ?? '',
            'sort'       => $_GET['sort'] ?? 'newest',
            'mentor'     => $_GET['mentor'] ?? '',
            'topic'      => $_GET['topic'] ?? '',
        ], $isMember);

        // ddd.md 8.3 (Hafta 13 güvenlik): Ziyaretçi yalnızca temel listeyi görür; e-posta ve profil bağlantıları gizlenir
        if (!$isMember) {
            $users = array_map(static function (array $u): array {
                unset($u['email'], $u['city'], $u['linkedin_url'], $u['github_url']);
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

        $profile = Profile::forUser($userId);
        unset($profile['user_id']);
        Response::json($user + ['profile' => $profile], 200);
    }

    /**
     * Hesap + profil alanlarını doğrular ve kaydeder (PUT ve PATCH ortak).
     * Profil alanları (bio, city, linkedin_url, github_url) ddd.md Kural 9.9'a göre denetlenir.
     */
    private function saveUser(int $userId, array $input, bool $partial): void
    {
        if (!User::find($userId)) {
            Response::json(['error' => "ID {$userId} numaralı kullanıcı bulunamadı."], 404);
        }

        $errors = User::validateAccountUpdate($input, $userId, $partial);
        [$profileData, $profileErrors] = Profile::validate(array_intersect_key($input, array_flip(Profile::FIELDS)));
        $errors += $profileErrors;

        if (!empty($errors)) {
            Response::json(['error' => 'Doğrulama Hatası (422)', 'errors' => $errors], 422);
        }

        $before = User::find($userId);
        $updated = $partial ? User::patch($userId, $input) : User::update($userId, $input);
        // Hafta 14: e-posta değişince doğrulama sıfırlanır, yeni adrese bağlantı gider
        if ($before && isset($input['email']) && is_string($input['email'])
            && strcasecmp(trim((string)$before['email']), trim($input['email'])) !== 0) {
            \App\Models\EmailVerification::clearVerified($userId);
            \App\Services\EmailVerificationService::send(User::find($userId) ?? []);
        }
        $profile = Profile::save($userId, $profileData);
        unset($profile['user_id']);
        // Hafta 14: kendi hesabında yıl değiştiyse oturumdaki öğrenci/mezun rolü de güncellenir
        if ($updated && AuthMiddleware::id() === $userId) {
            $_SESSION['user']['role'] = $updated['role'];
        }

        Response::json($updated + ['profile' => $profile], 200);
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

        $this->saveUser($userId, $input, false);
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

        $this->saveUser($userId, $input, true);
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
