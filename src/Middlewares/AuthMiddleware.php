<?php
namespace App\Middlewares;

use App\Core\Response;
use App\Core\View;

/**
 * AuthMiddleware (Yetkilendirme ve Erişim Kontrol Bekçisi - The Bouncer)
 * ddd.md Bölüm 8 (Auth & RBAC) kurallarına göre kullanıcı kimlik doğrulaması
 * ve rol bazlı erişim denetimlerini (RBAC) merkezi olarak yönetir.
 * Doç. Dr. Emre Akadal · YBSB3001 Web Programming - Hafta 09 (Görev 4)
 */
class AuthMiddleware
{
    /**
     * Oturumu güvenli şekilde başlatır.
     */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
    }

    /**
     * Mevcut oturum açmış kullanıcı verisini döner.
     */
    public static function user(): ?array
    {
        self::startSession();
        return $_SESSION['user'] ?? null;
    }

    /**
     * Oturum açmış kullanıcının ID'sini döner.
     */
    public static function id(): ?int
    {
        $u = self::user();
        return $u !== null ? (int)$u['id'] : null;
    }

    /**
     * Oturum açmış kullanıcının sistem rolünü döner ('guest', 'student', 'alumnus', 'faculty', 'admin').
     */
    public static function role(): string
    {
        $u = self::user();
        return $u['role'] ?? 'guest';
    }

    /**
     * Kullanıcının oturum açıp açmadığını denetler.
     */
    public static function isAuthenticated(): bool
    {
        return self::user() !== null;
    }

    /**
     * Ziyaretçi (oturum açmamış) kontrolü.
     */
    public static function isGuest(): bool
    {
        return !self::isAuthenticated();
    }

    /**
     * Kullanıcının belirtilen rollerden birine sahip olup olmadığını kontrol eder.
     *
     * @param string|array $roles Tek rol veya rol dizisi
     */
    public static function hasRole(string|array $roles): bool
    {
        if (!self::isAuthenticated()) {
            return false;
        }

        $rolesArray = is_array($roles) ? $roles : [$roles];
        return in_array(self::role(), $rolesArray, true);
    }

    /**
     * Kimlik doğrulaması zorunlu kılar (Oturum açmamışsa 401 veya login yönlendirmesi).
     */
    public static function requireAuth(bool $isApi = false): array
    {
        if (!self::isAuthenticated()) {
            if ($isApi || self::isJsonRequest()) {
                http_response_code(401);
                Response::json([
                    'error'     => 'Kimlik Doğrulama Gerekli (401 Unauthorized)',
                    'message'   => 'Bu işlemi gerçekleştirmek için sisteme giriş yapmalısınız.',
                    'login_url' => '/login'
                ], 401);
                exit;
            }

            self::startSession();
            $_SESSION['flash_error'] = __('Bu sayfaya erişmek veya işlem yapmak için lütfen önce giriş yapınız.');
            $target = $_SERVER['REQUEST_URI'] ?? '/';
            header('Location: /login?from=' . urlencode($target));
            exit;
        }

        return self::user();
    }

    /**
     * Ortak 403 Forbidden yanıtı (API için JSON, Web için 403.php View).
     */
    public static function denyForbidden(
        string $reason,
        array $allowedRoles = [],
        bool $isApi = false,
        string $errorTitle = 'Yetkisiz Erişim (403 Forbidden)'
    ): void {
        $currentRole = self::role();

        if ($isApi || self::isJsonRequest()) {
            http_response_code(403);
            Response::json([
                'error'         => $errorTitle,
                'message'       => $reason,
                'current_role'  => $currentRole,
                'allowed_roles' => $allowedRoles
            ], 403);
            exit;
        }

        http_response_code(403);
        View::render('errors/403', [
            'reason'       => $reason,
            'currentRole'  => $currentRole,
            'allowedRoles' => $allowedRoles
        ]);
        exit;
    }

    /**
     * Belirli rolleri zorunlu kılar (RBAC Guard).
     *
     * @param array $allowedRoles İzin verilen roller listesi örn: ['alumnus', 'faculty', 'admin']
     */
    public static function requireRole(array $allowedRoles, bool $isApi = false): array
    {
        $user = self::requireAuth($isApi);

        if (!in_array($user['role'], $allowedRoles, true)) {
            // Hesap türü ve gereken hesap türleri 403 sayfasında ayrıca (okunur adlarıyla) gösterilir
            self::denyForbidden(
                __('Bu sayfaya veya işleme erişim yetkiniz bulunmamaktadır.'),
                $allowedRoles,
                $isApi
            );
        }

        return $user;
    }

    /**
     * İş/Staj ilanı yayınlama yetki kontrolü (ddd.md Bölüm 8.3 & 8.4)
     * İlan yayınlama yetkisi: Yalnızca 'alumnus', 'faculty' ve 'admin' rollerine aittir.
     * Öğrenciler ('student') ve misafirler ('guest') kesinlikle ilan açamaz!
     */
    public static function canPostJob(?array $user = null): bool
    {
        $user = $user ?? self::user();
        if (!$user) {
            return false;
        }

        // Hesap aktif olmalı
        if (($user['status'] ?? 'active') !== 'active') {
            return false;
        }

        // İzin verilen roller
        if (!in_array($user['role'] ?? '', ['alumnus', 'faculty', 'admin'], true)) {
            return false;
        }
        // Hafta 14: EMAIL_VERIFICATION_REQUIRED açıksa e-posta doğrulanmış olmalı (admin hariç)
        return ($user['role'] ?? '') === 'admin' || self::emailVerifiedOrNotRequired($user);
    }

    /** Zorunlu doğrulama kapalıysa her zaman true; açıksa adres doğrulanmış olmalı */
    public static function emailVerifiedOrNotRequired(array $user): bool
    {
        return !\App\Services\EmailVerificationService::isRequired()
            || \App\Models\EmailVerification::isVerified((int)$user['id']);
    }

    /**
     * İlan yayınlama yetkisini zorunlu kılar (Öğrenci ise 403 döner).
     */
    public static function requireCanPostJob(bool $isApi = false): array
    {
        $user = self::requireAuth($isApi);

        if (!self::canPostJob($user)) {
            $role = $user['role'];
            if ($role !== 'student' && ($user['status'] ?? 'active') === 'active' && !self::emailVerifiedOrNotRequired($user)) {
                self::denyForbidden(__('İlan yayınlamak için önce e-posta adresinizi doğrulamanız gerekiyor. Doğrulama bağlantısını Hesap Ayarları sayfasından yeniden gönderebilirsiniz.'), ['alumnus', 'faculty', 'admin'], $isApi, 'E-posta Doğrulanmadı (403)');
            }
            $msg = ($role === 'student')
                ? __('Öğrenci hesapları iş veya staj ilanı yayınlayamaz. İlan yayınlama yetkisi mezunlara, akademisyenlere ve site yöneticilerine aittir.')
                : __('Hesabınız iş ilanı yayınlamak için yetkili değil veya askıya alınmış.');

            self::denyForbidden(
                $msg,
                ['alumnus', 'faculty', 'admin'],
                $isApi,
                'Yetkisiz Rol (403 Forbidden - Role Not Allowed to Post Job)'
            );
        }

        return $user;
    }

    /**
     * İlanı düzenleme, silme veya gelen başvuruları inceleme yetkisi (Sahiplik veya admin).
     */
    public static function canManageJob(array $job, ?array $user = null): bool
    {
        $user = $user ?? self::user();
        if (!$user) {
            return false;
        }

        if (($user['role'] ?? '') === 'admin') {
            return true;
        }

        return (int)($job['posted_by_user_id'] ?? 0) === (int)$user['id']
            && in_array($user['role'] ?? '', ['alumnus', 'faculty'], true);
    }

    /**
     * İlan yönetim yetkisini (Sahiplik / Admin) zorunlu kılar.
     */
    public static function requireCanManageJob(array $job, bool $isApi = false): array
    {
        $user = self::requireAuth($isApi);

        if (!self::canManageJob($job, $user)) {
            self::denyForbidden(
                __('Bu ilan üzerinde işlem yapma (güncelleme, silme veya başvuruları görme) yetkiniz yok. Yalnızca ilanı yayınlayan kullanıcı veya site yöneticisi yetkilidir.'),
                ['owner (alumnus/faculty)', 'admin'],
                $isApi,
                'Yetkisiz Kaynak Sahipliği (403 Forbidden - Ownership Required)'
            );
        }

        return $user;
    }

    /**
     * İlana başvuru yapabilme yetkisi ve çıkar çatışması (Conflict of Interest) kontrolü.
     * - Yalnızca 'student' ve 'alumnus' başvurabilir ('faculty' ve 'admin' başvuramaz).
     * - Kullanıcı kendi yayınladığı ilana başvuru yapamaz.
     */
    public static function canApplyJob(array $job, ?array $user = null): bool
    {
        $user = $user ?? self::user();
        if (!$user) {
            return false;
        }

        // Başvurabilecek roller: student veya alumnus
        if (!in_array($user['role'] ?? '', ['student', 'alumnus'], true)) {
            return false;
        }

        // Çıkar çatışması engeli: Kendi ilanına başvuramaz
        $postedBy = (int)($job['posted_by_user_id'] ?? 0);
        if ($postedBy > 0 && $postedBy === (int)$user['id']) {
            return false;
        }

        return self::emailVerifiedOrNotRequired($user);
    }

    /**
     * İlana başvuru yetkisini zorunlu kılar.
     */
    public static function requireCanApplyJob(array $job, bool $isApi = false): array
    {
        $user = self::requireAuth($isApi);

        if (!self::canApplyJob($job, $user)) {
            $role = $user['role'];
            if (in_array($role, ['student', 'alumnus'], true) && !self::emailVerifiedOrNotRequired($user)) {
                self::denyForbidden(__('Başvuru yapmak için önce e-posta adresinizi doğrulamanız gerekiyor. Doğrulama bağlantısını Hesap Ayarları sayfasından yeniden gönderebilirsiniz.'), ['student', 'alumnus'], $isApi, 'E-posta Doğrulanmadı (403)');
            }
            $isOwnJob = ((int)($job['posted_by_user_id'] ?? 0) === (int)$user['id']);
            $reason = $isOwnJob
                ? __('Kendi yayınladığınız iş ilanına başvuru yapamazsınız.')
                : __('{role} hesapları iş ilanlarına başvuru yapamaz. Başvuru yalnızca öğrenci ve mezun hesaplarına açıktır.', ['role' => match ($role) { 'faculty' => __('Akademisyen'), 'admin' => __('Admin'), default => (string)$role }]);

            self::denyForbidden(
                $reason,
                ['student', 'alumnus'],
                $isApi,
                $isOwnJob ? 'Çıkar Çatışması (403 Forbidden - Conflict of Interest)' : 'Yetkisiz Rol (403 Forbidden)'
            );
        }

        return $user;
    }

    /**
     * Kullanıcı profili düzenleme yetki kontrolü (Sahiplik: auth.id === target.id VEYA admin).
     */
    public static function canEditUser(int $targetUserId, ?array $user = null): bool
    {
        $user = $user ?? self::user();
        if (!$user) {
            return false;
        }

        if (($user['role'] ?? '') === 'admin') {
            return true;
        }

        return (int)$user['id'] === $targetUserId;
    }

    /**
     * Kullanıcı profili düzenleme yetkisini zorunlu kılar.
     */
    public static function requireCanEditUser(int $targetUserId, bool $isApi = false): array
    {
        $user = self::requireAuth($isApi);

        if (!self::canEditUser($targetUserId, $user)) {
            self::denyForbidden(
                __('Yalnızca kendi profilinizi düzenleyebilirsiniz. Başka kullanıcıların profilini yalnızca site yöneticisi düzenleyebilir.'),
                ['owner', 'admin'],
                $isApi,
                'Yetkisiz Profil Düzenleme (403 Forbidden - Ownership Required)'
            );
        }

        return $user;
    }

    /**
     * DİNAMİK NAVİGASYON MENÜSÜ (Hafta 09 - Görev 6: Dynamic Navigation by User Role)
     * Oturum açan kullanıcının rolüne göre ('guest', 'student', 'alumnus', 'faculty', 'admin')
     * yalnızca erişim yetkisi olduğu menü öğelerini döndürür.
     */
    public static function getNavigationMenu(): array
    {
        $user = self::user();
        $role = $user['role'] ?? 'guest';
        $all  = ['guest', 'student', 'alumnus', 'faculty', 'admin'];
        $auth = ['student', 'alumnus', 'faculty', 'admin'];

        // Hafta 13 (Feedback 2a): Öğeler gruplara ayrılır; navbar tek satırda kalır.
        //   main  -> üst menüde herkesin gördüğü ana sayfalar
        //   cta   -> öne çıkan eylem butonu (İlan Yayınla)
        //   user  -> sağ üstteki kullanıcı açılır menüsü (Panelim, Profilim, İlanlarım, Başvurularım)
        //   admin -> "Yönetim" açılır menüsü (yalnızca admin)
        // icon: Bootstrap Icons sınıfı (işletim sistemine göre değişen emojiler yerine tutarlı ikonlar)
        $items = [
            ['id' => 'home',            'group' => 'main',  'label' => 'Ana Sayfa',         'icon' => 'bi-house',          'href' => '/',               'roles' => $all],
            ['id' => 'users',           'group' => 'main',  'label' => 'Mezunlar',          'icon' => 'bi-people',         'href' => '/users',          'roles' => $all],
            ['id' => 'jobs',            'group' => 'main',  'label' => 'Kariyer & İlanlar', 'icon' => 'bi-briefcase',      'href' => '/jobs',           'roles' => $all],
            // Hafta 14: "Topluluk" açılır menüsü (Etkinlikler + Duyurular); menü tek satıra sığsın diye iki bağlantı tek yerde
            ['id' => 'community',       'group' => 'main',  'label' => 'Topluluk',          'icon' => 'bi-people-fill',    'href' => '/events',         'roles' => $all,
                'children' => [
                    ['id' => 'events',        'label' => 'Etkinlikler', 'icon' => 'bi-calendar-event', 'href' => '/events'],
                    ['id' => 'announcements', 'label' => 'Duyurular',   'icon' => 'bi-megaphone',      'href' => '/announcements'],
                ]],
            ['id' => 'about',           'group' => 'main',  'label' => 'Hakkında',          'icon' => 'bi-info-circle',    'href' => '/about',          'roles' => $all],

            ['id' => 'post_job',        'group' => 'cta',   'label' => 'İlan Yayınla',      'icon' => 'bi-plus-lg',        'href' => '/jobs?new=1',     'roles' => ['alumnus', 'faculty', 'admin']], // student ve guest göremez!

            ['id' => 'dashboard',       'group' => 'user',  'label' => 'Panelim',           'icon' => 'bi-speedometer2',   'href' => '/dashboard',      'roles' => $auth],
            ['id' => 'profile',         'group' => 'user',  'label' => 'Profilim',          'icon' => 'bi-person',         'href' => $user ? ('/users/' . (int)$user['id']) : '/login', 'roles' => $auth],
            ['id' => 'my_jobs',         'group' => 'user',  'label' => 'İlanlarım',         'icon' => 'bi-card-checklist', 'href' => '/my-jobs',        'roles' => ['alumnus', 'faculty', 'admin']], // öğrenci göremez
            ['id' => 'my_applications', 'group' => 'user',  'label' => 'Başvurularım',      'icon' => 'bi-send',           'href' => '/my-applications', 'roles' => ['student', 'alumnus']],
            ['id' => 'messages',        'group' => 'user',  'label' => 'Mesajlar',          'icon' => 'bi-chat-dots',      'href' => '/messages',       'roles' => $auth],
            ['id' => 'account',         'group' => 'user',  'label' => 'Hesap Ayarları',    'icon' => 'bi-gear',           'href' => '/account',        'roles' => $auth],

            ['id' => 'admin',           'group' => 'admin', 'label' => 'Admin Paneli',      'icon' => 'bi-shield-lock',    'href' => '/admin',          'roles' => ['admin']],
            ['id' => 'migrations',      'group' => 'admin', 'label' => 'Migrasyonlar',      'icon' => 'bi-database-gear',  'href' => '/api/migrations', 'roles' => ['admin'], 'target' => '_blank'],
            ['id' => 'swagger',         'group' => 'admin', 'label' => 'Swagger API',       'icon' => 'bi-braces',         'href' => '/api/swagger',    'roles' => ['admin'], 'target' => '_blank'],
        ];

        $visible = array_filter($items, static fn (array $item) => in_array($role, $item['roles'], true));

        return array_values(array_map(static fn (array $item) => $item + ['target' => '_self', 'badge' => null], $visible));
    }

    /**
     * İsteğin JSON tabanlı bir API çağrısı olup olmadığını algılar.
     */
    private static function isJsonRequest(): bool
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (str_starts_with($uri, '/api/')) {
            return true;
        }

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        return str_contains($accept, 'application/json');
    }
}
