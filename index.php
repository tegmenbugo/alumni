<?php
/**
 * Alumni Tracking System - Front Controller
 * 26-27 Web Programming - Week 04 (MVC Architecture)
 * Assoc. Prof. Dr. Emre Akadal · Istanbul University
 */

// 0. Yerel geliştirme sunucusu (php -S ... index.php): /assets altındaki gerçek dosyaları doğrudan sun.
// Apache'de (Docker / canlı) bu işi .htaccess yapar.
if (PHP_SAPI === 'cli-server') {
    $staticPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ((str_starts_with($staticPath, '/assets/') || $staticPath === '/favicon.ico') && is_file(__DIR__ . $staticPath)) {
        return false;
    }
}

// 1. PSR-4 Benzeri Otomatik Yükleyici (Autoloader)
spl_autoload_register(function ($class) {
    if (str_starts_with($class, 'App\\')) {
        $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (file_exists($file)) {
            require $file;
            return;
        }
    }
    if (str_starts_with($class, 'Database\\')) {
        $file = __DIR__ . '/database/' . str_replace('\\', '/', substr($class, 9)) . '.php';
        if (file_exists($file)) {
            require $file;
            return;
        }
    }
});

// 1a. Global yardımcılar: __() çeviri fonksiyonu (Hafta 13 · i18n)
require __DIR__ . '/src/Core/helpers.php';

use App\Core\Router;
use App\Controllers\HomeController;
use App\Controllers\UserController;
use App\Controllers\ApiUserController;
use App\Controllers\ApiController;
use App\Controllers\JobPostingController;
use App\Controllers\ApiJobController;
use App\Controllers\ApiApplicationController;
use App\Controllers\ErrorController;
use App\Controllers\AuthController;
use App\Controllers\AdminController;
use App\Controllers\DashboardController;
use App\Controllers\AccountController;
use App\Controllers\MessageController;
use App\Controllers\EventController;
use App\Controllers\AnnouncementController;

// 1a. Girdi normalleştirme: ?q[]=a gibi dizi parametreleri metin bekleyen kodda 500 hatası üretiyordu
\App\Core\Security::normalizeRequestInput();

// 1b. Canlı Ortam Güvenliği (Hafta 13): güvenli oturum çerezi, güvenlik başlıkları ve CSRF doğrulaması
\App\Core\Security::startSecureSession();
\App\Core\Security::sendHeaders();
// 1c. Arayüz dili (varsayılan Türkçe; ?lang=en seçimi çerezde saklanır) - hata sayfaları da seçili dilde görünsün diye CSRF'ten önce
\App\Core\Lang::boot();
\App\Core\Security::verifyCsrf();

// 2. Global CORS Başlıkları
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// 3. Router Örneğini Başlat
$router = new Router();

// -------------------------------------------------------------
// WEB ROTALARI (Geriye Dönük Uyumluluk - Week 02)
// -------------------------------------------------------------
$router->get('/',                 [HomeController::class, 'index']);
$router->get('/Alumni',           [HomeController::class, 'alumni']);
$router->get('/hello',            [HomeController::class, 'hello']);
$router->get('/hello/{name}',     [HomeController::class, 'helloName']);
$router->get('/sum/{a}/{b}',      [HomeController::class, 'sum']);
$router->get('/about',            [HomeController::class, 'about']);
$router->get('/privacy',          [HomeController::class, 'privacy']); // Gizlilik ve Kişisel Veriler
$router->get('/robots.txt',       [HomeController::class, 'robots']);  // Arama motorları: taranacak / taranmayacak alanlar
$router->get('/sitemap.xml',      [HomeController::class, 'sitemap']); // Herkese açık sayfalar + başvuruya açık ilanlar
$router->get('/manifest.webmanifest', [HomeController::class, 'manifest']); // Hafta 14: PWA manifest (Ana Ekrana Ekle)
$router->get('/404',              [ErrorController::class, 'notFound']); // Hafta 07 (Görev 7): Generic 404 Sayfası

// -------------------------------------------------------------
// KİMLİK DOĞRULAMA & KAYIT ROTALARI (Hafta 09 - Auth & RBAC)
// -------------------------------------------------------------
$router->get('/register',          [AuthController::class, 'showRegister']);
$router->post('/register',         [AuthController::class, 'register']);
$router->get('/login',             [AuthController::class, 'showLogin']);
$router->post('/login',            [AuthController::class, 'login']);
$router->get('/logout',            [AuthController::class, 'logout']);
$router->post('/logout',           [AuthController::class, 'logout']);
$router->post('/api/auth/register',[AuthController::class, 'apiRegister']);
$router->post('/api/auth/login',   [AuthController::class, 'apiLogin']);
$router->post('/api/auth/logout',  [AuthController::class, 'apiLogout']);
$router->get('/api/auth/me',       [AuthController::class, 'apiMe']);

// Şifre Sıfırlama (Hafta 12 - Görev 5: Reset Password + Mailtrap)
$router->get('/forgot-password',            [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password',           [AuthController::class, 'forgotPassword']);
$router->get('/reset-password',             [AuthController::class, 'showResetPassword']);
$router->post('/reset-password',            [AuthController::class, 'resetPassword']);
$router->post('/api/auth/forgot-password',  [AuthController::class, 'apiForgotPassword']);
$router->post('/api/auth/reset-password',   [AuthController::class, 'apiResetPassword']);

// -------------------------------------------------------------
// YÖNETİCİ PANELİ ROTALARI (Hafta 09 - Görev 5: Admin Panel)
// -------------------------------------------------------------
$router->get('/admin',                           [AdminController::class, 'index']);
$router->post('/admin/users',                    [AdminController::class, 'storeUser']);
$router->post('/admin/users/{id}/role',          [AdminController::class, 'updateUserRoleStatus']);
$router->post('/admin/users/{id}/delete',        [AdminController::class, 'deleteUser']);
$router->post('/admin/jobs/{id}/status',         [AdminController::class, 'updateJobStatus']);
$router->post('/admin/jobs/{id}/delete',         [AdminController::class, 'deleteJob']);
$router->post('/admin/applications/{id}/status', [AdminController::class, 'updateApplicationStatus']);
$router->post('/admin/mail/test',                [AdminController::class, 'sendTestMail']);
$router->post('/admin/backups',                  [AdminController::class, 'createBackup']);
$router->get('/admin/backups/{name}',            [AdminController::class, 'downloadBackup']);

// -------------------------------------------------------------
// KULLANICIYA ÖZEL SAYFALAR (Hafta 09 - Görev 7: User-Specific Pages)
// -------------------------------------------------------------
$router->get('/dashboard',                                       [DashboardController::class, 'index']);
$router->get('/my-applications',                                 [DashboardController::class, 'myApplications']);
$router->post('/my-applications/{id}/withdraw',                  [DashboardController::class, 'withdrawApplication']);
$router->get('/my-jobs',                                         [DashboardController::class, 'myJobs']);
$router->post('/my-jobs/{jobId}/status',                         [DashboardController::class, 'updateMyJobStatus']);
$router->get('/account',                                         [AccountController::class, 'show']);
$router->get('/verify-email',                                    [AccountController::class, 'verifyEmail']);
$router->post('/verify-email/resend',                            [AccountController::class, 'resendVerification']);
$router->post('/account/password',                               [AccountController::class, 'updatePassword']);
$router->post('/account/delete',                                 [AccountController::class, 'destroy']);
$router->get('/messages',                                        [MessageController::class, 'index']);  // Gelen kutusu
$router->get('/messages/{userId}',                               [MessageController::class, 'show']);   // Bir kişiyle konuşma
$router->post('/messages/{userId}',                              [MessageController::class, 'send']);   // Mesaj gönder
$router->get('/my-jobs/{jobId}/edit',                            [DashboardController::class, 'editJob']);
$router->post('/my-jobs/{jobId}/edit',                           [DashboardController::class, 'updateJob']);
$router->post('/my-jobs/{jobId}/delete',                         [DashboardController::class, 'deleteJob']);
$router->post('/my-jobs/{jobId}/applications/{appId}/status',    [DashboardController::class, 'updateApplicantStatus']);

// -------------------------------------------------------------
// SİSTEM, DOKÜMANTASYON & MİGRASYON ROTALARI (Week 03 & Week 05)
// -------------------------------------------------------------
$router->get('/api/health',       [ApiController::class, 'health']);
$router->get('/api/migrations',   [ApiController::class, 'migrations']);
$router->get('/api/swagger',      [ApiController::class, 'swagger']);
$router->get('/swagger',          [ApiController::class, 'swaggerRedirect']);
$router->get('/api/openapi.json', [ApiController::class, 'openapi']);
$router->get('/api/test-500',     [ApiController::class, 'test500']); // 5xx Guardian & Log Test Uç Noktası (Hafta 07)
$router->get('/api/mail/status',  [ApiController::class, 'mailStatus']); // Mailtrap Dış Servis Durumu
$router->post('/api/mail/test',   [ApiController::class, 'mailTest']);   // Mailtrap Test E-postası (REST)
$router->get('/api/exchange-rates',         [ApiController::class, 'exchangeRates']);   // Frankfurter (ECB) Döviz Kurları - Hafta 12 Görev 6
$router->get('/api/exchange-rates/convert', [ApiController::class, 'exchangeConvert']); // Tutar Çevirisi (TRY / USD / EUR)

// -------------------------------------------------------------
// WEB CONTROLLER ROTALARI: UserController (Week 04 - Görev 3 & 4 & 5 & 6)
// Tüm CRUD işlemleri HTML View Layer ile — JSON yok, API yok
// -------------------------------------------------------------
$router->get('/users',               [UserController::class, 'index']);    // READ ALL
$router->post('/users',              [UserController::class, 'store']);    // CREATE
$router->get('/users/{id}',          [UserController::class, 'show']);     // READ ONE
$router->get('/users/{id}/edit',     [UserController::class, 'edit']);     // EDIT FORM
$router->post('/users/{id}/update',  [UserController::class, 'update']);  // UPDATE
$router->post('/users/{id}/delete',  [UserController::class, 'destroy']); // DELETE
$router->delete('/users/{id}',       [UserController::class, 'destroy']); // DELETE (REST)

// -------------------------------------------------------------
// REST API CONTROLLER ROTALARI: ApiUserController (Week 04 - Görev 3 & 4)
// JSON Giriş / JSON Çıkış REST CRUD Uç Noktaları (Swagger ile Tam Senkronize)
// -------------------------------------------------------------
$router->get('/api/users',        [ApiUserController::class, 'index']);
$router->post('/api/users',       [ApiUserController::class, 'store']);
$router->get('/api/users/{id}',   [ApiUserController::class, 'show']);
$router->put('/api/users/{id}',   [ApiUserController::class, 'update']);
$router->patch('/api/users/{id}', [ApiUserController::class, 'patch']);
$router->delete('/api/users/{id}',[ApiUserController::class, 'destroy']);

// -------------------------------------------------------------
// WEB UI: JobPostingController (Hafta 06 - Görev 4 & Ödev)
// -------------------------------------------------------------
$router->get('/jobs',               [JobPostingController::class, 'index']); // İlanlar Portalı
$router->post('/jobs',              [JobPostingController::class, 'store']); // İlan Yayınlama Formu
$router->get('/jobs/{id}',          [JobPostingController::class, 'show']);  // İlan Detayı & Başvuru UI
$router->post('/jobs/{id}/apply',   [JobPostingController::class, 'apply']); // İlana Başvuru Formu

// -------------------------------------------------------------
// WEB UI: EventController · Etkinlikler (Hafta 14, ddd.md Kural 9.17)
// /events/new, /events/{id} rotasından önce tanımlanır ("new" bir id gibi eşleşmesin)
// -------------------------------------------------------------
$router->get('/events',                       [EventController::class, 'index']);    // Yaklaşan ve geçmiş etkinlikler
$router->get('/events/new',                   [EventController::class, 'create']);   // Oluşturma formu (akademisyen, admin)
$router->post('/events',                      [EventController::class, 'store']);    // Etkinlik oluştur
$router->get('/events/{id}',                  [EventController::class, 'show']);     // Etkinlik detayı
$router->get('/events/{id}/edit',             [EventController::class, 'edit']);     // Düzenleme formu
$router->post('/events/{id}/edit',            [EventController::class, 'update']);   // Güncelle
$router->post('/events/{id}/cancel',          [EventController::class, 'cancel']);   // İptal et / yeniden etkinleştir
$router->post('/events/{id}/delete',          [EventController::class, 'destroy']);  // Sil
$router->post('/events/{id}/attend',          [EventController::class, 'attend']);   // Katılacağım
$router->post('/events/{id}/leave',           [EventController::class, 'leave']);    // Katılımı geri al
$router->get('/events/{id}/calendar.ics',     [EventController::class, 'calendar']); // Takvime ekle

// -------------------------------------------------------------
// WEB UI: AnnouncementController · Duyurular (Hafta 14, ddd.md Kural 9.19)
// -------------------------------------------------------------
$router->get('/announcements',                [AnnouncementController::class, 'index']);   // Duyurular
$router->get('/announcements/new',            [AnnouncementController::class, 'create']);  // Yayınlama formu (akademisyen, admin)
$router->post('/announcements',               [AnnouncementController::class, 'store']);   // Yayınla
$router->get('/announcements/{id}',           [AnnouncementController::class, 'show']);    // Duyuru
$router->get('/announcements/{id}/edit',      [AnnouncementController::class, 'edit']);    // Düzenleme formu
$router->post('/announcements/{id}/edit',     [AnnouncementController::class, 'update']);  // Güncelle
$router->post('/announcements/{id}/pin',      [AnnouncementController::class, 'pin']);     // Sabitle / kaldır
$router->post('/announcements/{id}/delete',   [AnnouncementController::class, 'destroy']); // Sil

// -------------------------------------------------------------
// REST API DOĞRUDAN ROTALAR (DIRECT ROUTES) - Hafta 06 (Görev 4 & 5)
// -------------------------------------------------------------
// 1. İş İlanları Doğrudan Rotaları
$router->get('/api/jobs',            [ApiJobController::class, 'index']);
$router->post('/api/jobs',           [ApiJobController::class, 'store']);
$router->get('/api/jobs/{id}',       [ApiJobController::class, 'show']);
$router->put('/api/jobs/{id}',       [ApiJobController::class, 'update']);
$router->delete('/api/jobs/{id}',    [ApiJobController::class, 'destroy']);

// 2. Başvurular Doğrudan Rotaları
$router->get('/api/applications',       [ApiApplicationController::class, 'index']);
$router->get('/api/applications/{id}',   [ApiApplicationController::class, 'show']);
$router->patch('/api/applications/{id}', [ApiApplicationController::class, 'updateStatus']);
$router->delete('/api/applications/{id}',[ApiApplicationController::class, 'destroy']);

// -------------------------------------------------------------
// REST API İLİŞKİSEL / İÇ İÇE ROTALAR (NESTED ROUTES) - Hafta 06 (Görev 4 & 5)
// -------------------------------------------------------------
// Kullanıcı -> İlanları (User -> JobPostings)
$router->get('/api/users/{userId}/jobs',          [ApiJobController::class, 'userJobs']);
$router->post('/api/users/{userId}/jobs',         [ApiJobController::class, 'userStoreJob']);

// İlan -> Başvuruları (JobPosting -> Applications)
$router->get('/api/jobs/{jobId}/applications',    [ApiJobController::class, 'jobApplications']);
$router->post('/api/jobs/{jobId}/applications',   [ApiJobController::class, 'applyJob']);

// Kullanıcı -> Başvuruları (User -> Applications)
$router->get('/api/users/{userId}/applications',  [ApiJobController::class, 'userApplications']);

// 4. İsteği Yönlendir (Dispatch)
$router->dispatch();
