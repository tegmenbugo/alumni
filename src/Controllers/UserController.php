<?php
namespace App\Controllers;

use App\Models\User;
use App\Models\Profile;
use App\Models\Skill;
use App\Core\View;
use App\Core\Paginator;
use App\Core\Response;
use App\Middlewares\AuthMiddleware;

/**
 * UserController (MVC - Web Controller Katmanı)
 * Web tarayıcısı üzerinden mezun/kullanıcı HTML arayüz CRUD işlemlerini yönetir.
 * Tüm metodlar JSON değil; View katmanı (HTML) döndürür.
 *
 * CRUD Rotaları:
 *   READ   → GET  /users             → index()
 *   READ   → GET  /users/{id}        → show($id)
 *   READ   → GET  /users/{id}/edit   → edit($id)
 *   CREATE → POST /users             → store()
 *   UPDATE → POST /users/{id}/update → update($id)
 *   DELETE → POST /users/{id}/delete → destroy($id)
 */
class UserController
{
    // -------------------------------------------------------------------------
    // READ ALL — GET /users
    // -------------------------------------------------------------------------
    /**
     * Mezun listesi arayüzü ve inline kayıt formu (View Layer)
     */
    public function index(): void
    {
        User::syncGraduationRoles(); // Hafta 14: yılı geçen öğrenciler rehberde "Mezun" görünsün
        // Hafta 13 (Feedback 4): Arama + rol / mezuniyet yılı / bölüm filtreleri ve sıralama
        $filters = [
            'q'          => trim((string)($_GET['q'] ?? '')),
            'role'       => (string)($_GET['role'] ?? ''),
            'year'       => (string)($_GET['year'] ?? ''),
            'department' => trim((string)($_GET['department'] ?? '')),
            'sort'       => (string)($_GET['sort'] ?? 'newest'),
            'mentor'     => (string)($_GET['mentor'] ?? ''),   // Hafta 14: ?mentor=1 → yalnızca mentorlar
            'topic'      => (string)($_GET['topic'] ?? ''),    // Hafta 14: ?topic=cv → bu konuda mentorluk verenler
        ];

        $users = User::directory($filters, AuthMiddleware::isAuthenticated());
        // Hafta 14 geri bildirim: sayfa başına 15 kişi
        $pager = Paginator::paginate($users, 15);

        View::render('users/index', [
            'users'         => $pager['items'],
            'pager'         => $pager,
            'totalCount'    => User::count(),
            'search'        => $filters['q'],
            'filters'       => $filters,
            'filterOptions' => User::directoryFilterOptions(),
            'mentorEnabled' => \App\Models\Profile::mentorEnabled(),
        ]);
    }

    // -------------------------------------------------------------------------
    // READ ONE — GET /users/{id}
    // -------------------------------------------------------------------------
    /**
     * Tekil mezun profil kartı (View Layer)
     */
    public function show(string $id): void
    {
        // Hafta 09 (Görev 4): Detay profil görüntülemek için oturum açmış olma şartı (ddd.md Bölüm 8.3)
        AuthMiddleware::requireAuth(false);

        $user = User::find((int)$id);

        if (!$user) {
            $this->userNotFound($id);
        }

        AuthMiddleware::startSession();
        $flash = $_SESSION['profile_flash'] ?? null;
        unset($_SESSION['profile_flash']);

        // Hafta 14 geri bildirim: yetenek rozetleri ve mezunun yayındaki ilanları
        $postedJobs = array_values(array_filter(
            User::jobPostings((int)$user['id']),
            static fn (array $j): bool => ($j['status'] ?? '') === 'active'
        ));

        View::render('users/show', [
            'user'       => $user,
            'profile'    => Profile::forUser((int)$user['id']),
            'skills'     => Skill::forUser((int)$user['id']),
            'emailVerified' => \App\Models\EmailVerification::isEnabled() && \App\Models\EmailVerification::isVerified((int)$user['id']),
            'postedJobs' => $postedJobs,
            'flash'      => $flash,
        ]);
    }

    // -------------------------------------------------------------------------
    // EDIT FORM — GET /users/{id}/edit
    // -------------------------------------------------------------------------
    /**
     * Mezun düzenleme formu (View Layer — yalnızca kendi profili veya admin)
     */
    public function edit(string $id): void
    {
        // Hafta 09 (Görev 4): Sahiplik kontrolü (auth.id === target.id veya admin)
        AuthMiddleware::requireCanEditUser((int)$id, false);

        $user = User::find((int)$id);

        if (!$user) {
            $this->userNotFound($id);
        }

        View::render('users/edit', [
            'user'      => $user,
            'profile'   => Profile::forUser((int)$user['id']),
            'skillsRaw' => implode(', ', Skill::forUser((int)$user['id'])),
            'errors'    => [],
        ]);
    }

    // -------------------------------------------------------------------------
    // CREATE — POST /users
    // -------------------------------------------------------------------------
    /**
     * Formdan yeni mezun kaydı; kayıt sonrası güncel liste View'i döndürür (Sadece Admin)
     */
    public function store(): void
    {
        // Hafta 09 (Görev 4): Doğrudan kullanıcı ekleme yalnızca admin yetkisindedir (normal kullanıcılar /register kullanır)
        AuthMiddleware::requireRole(['admin'], false);

        $name    = trim($_POST['name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $year    = !empty($_POST['graduationYear']) ? (int)$_POST['graduationYear'] : null;
        $dept    = trim($_POST['department'] ?? '');
        $company = trim($_POST['company'] ?? '');

        $message = null;

        if (!empty($name)) {
            $created = User::create([
                'name'           => $name,
                'email'          => $email,
                'graduationYear' => $year,
                'department'     => $dept,
                'company'        => $company,
            ]);
            // Admin'in eklediği hesap doğrulanmış sayılır (Hafta 14)
            \App\Models\EmailVerification::markVerified((int)($created['id'] ?? 0));
            $message = __('{name} kullanıcısı eklendi.', ['name' => $name]);
        }

        // View Layer: redirect yerine güncel listeyi HTML olarak render et
        $users = User::all();
        View::render('users/index', [
            'users'   => $users,
            'message' => $message,
        ]);
    }

    // -------------------------------------------------------------------------
    // UPDATE — POST /users/{id}/update
    // -------------------------------------------------------------------------
    /**
     * Formdan gelen verilerle mezun güncelleme; sonrası edit view döndürür
     */
    public function update(string $id): void
    {
        $userId = (int)$id;
        // Hafta 09 (Görev 4): Sahiplik kontrolü (auth.id === target.id veya admin)
        AuthMiddleware::requireCanEditUser($userId, false);

        $user = User::find($userId);
        if (!$user) {
            $this->userNotFound($id);
        }

        $account = [
            'name'           => trim($_POST['name'] ?? ''),
            'email'          => trim($_POST['email'] ?? ''),
            'graduationYear' => trim((string)($_POST['graduationYear'] ?? '')),
            'department'     => trim($_POST['department'] ?? ''),
            'company'        => trim($_POST['company'] ?? ''),
        ];

        // Hafta 13: Hesap bilgileri doğrulanır (önceden başka birinin e-postası girilince 500 oluşuyordu)
        $errors = User::validateAccountUpdate($account, $userId);
        [$profileData, $profileErrors] = Profile::validate(array_intersect_key($_POST, array_flip(Profile::FIELDS)));
        $errors += $profileErrors;
        // Hafta 14: mentorluk seçeneği ve konuları (öğrenci mentor olamaz)
        [$mentorData, $mentorErrors] = Profile::validateMentor($_POST, $user['role'] ?? null);
        $errors += $mentorErrors;
        $profileData += $mentorData;
        $skillsRaw = is_string($_POST['skills'] ?? null) ? $_POST['skills'] : '';
        [$skills, $skillsError] = Skill::parse($skillsRaw);
        if ($skillsError !== null) {
            $errors['skills'] = $skillsError;
        }

        if (!empty($errors)) {
            http_response_code(422);
            View::render('users/edit', [
                'user'      => array_merge($user, $account),
                'profile'   => array_merge(Profile::forUser($userId), array_intersect_key($_POST, array_flip(Profile::FIELDS)),
                                           $mentorData ? ['is_mentor' => !empty($_POST['is_mentor']) ? 1 : 0,
                                                          'mentor_topics' => implode(',', Profile::postedTopicKeys($_POST))] : []),
                'skillsRaw' => $skillsRaw,
                'errors'    => $errors,
            ]);
            return;
        }

        $emailChanged = strcasecmp(trim((string)$user['email']), $account['email']) !== 0;
        User::update($userId, $account);
        Profile::save($userId, $profileData);
        // Hafta 14: e-posta değişince yeni adres doğrulanana kadar hesap doğrulanmamış sayılır
        if ($emailChanged) {
            \App\Models\EmailVerification::clearVerified($userId);
            \App\Services\EmailVerificationService::send(User::find($userId) ?? $account + ['id' => $userId]);
        }
        // Form alanı gönderildiyse (eski formlarla uyum için yalnızca o zaman) yetenekler güncellenir
        if (array_key_exists('skills', $_POST)) {
            Skill::syncForUser($userId, $skills);
        }

        // Oturumdaki ad/e-posta kendi profilinde güncellendiyse navbar da güncel görünsün
        $authUser = AuthMiddleware::user();
        if ($authUser && (int)$authUser['id'] === $userId) {
            $_SESSION['user']['name']  = $account['name'];
            // Hafta 14: mezuniyet yılı değiştiyse öğrenci/mezun rolü de değişmiş olabilir
            $_SESSION['user']['role']  = (User::find($userId) ?? $user)['role'];
            $_SESSION['user']['email'] = $account['email'];
        }

        // Post/Redirect/Get
        $_SESSION['profile_flash'] = $emailChanged
            ? __('Profil bilgileri güncellendi. Yeni e-posta adresinize doğrulama bağlantısı gönderildi.')
            : __('Profil bilgileri güncellendi.');
        header('Location: /users/' . $userId);
        exit;
    }

    /**
     * Bulunamayan kullanıcı için uygulamanın 404 sayfası.
     */
    private function userNotFound(string $id): never
    {
        http_response_code(404);
        View::render('errors/404', [
            'path'   => '/users/' . $id,
            'reason' => __('Aradığınız mezun profili bulunamadı veya kaldırılmış olabilir.'),
        ]);
        exit;
    }

    // -------------------------------------------------------------------------
    // DELETE — POST /users/{id}/delete
    // -------------------------------------------------------------------------
    /**
     * Mezun sil; silme sonrası güncel liste View'ini döndürür
     */
    public function destroy(string $id): void
    {
        // Hafta 09 (Görev 4): Kullanıcı silme yalnızca admin yetkisindedir (ddd.md Bölüm 8.3)
        $admin = AuthMiddleware::requireRole(['admin'], false);

        $userId = (int)$id;
        if ($userId === (int)$admin['id']) {
            AuthMiddleware::denyForbidden(__('Kendi admin hesabınızı silemezsiniz.'), ['admin'], false, 'İşlem Engellendi (403)');
        }
        $user   = User::find($userId);
        $name   = $user ? $user['name'] : "ID #{$userId}";

        User::delete($userId);

        // View Layer: redirect yerine güncel listeyi HTML olarak render et
        $users = User::all();
        View::render('users/index', [
            'users'   => $users,
            'message' => __('{name} kullanıcısı silindi.', ['name' => $name]),
        ]);
    }
}
