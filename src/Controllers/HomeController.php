<?php
namespace App\Controllers;

use App\Core\Env;
use App\Core\Response;
use App\Core\View;
use App\Middlewares\AuthMiddleware;
use App\Models\JobPosting;
use App\Models\User;

/**
 * HomeController (MVC - Controller Katmanı)
 * Web sayfalarını ve temel GET rotalarını yönetir.
 */
class HomeController
{
    /**
     * GET / - Geçici Ana Sayfa (Control Panel)
     */
    public function index(): void
    {
        // Hafta 13: İstatistikler sabit metin yerine veritabanından okunur (canlıdaki gerçek değerler)
        $stats = ['users' => null, 'activeJobs' => null, 'years' => null, 'companies' => null];
        $latestJobs = [];
        try {
            // Feedback 1b: Ana sayfa vitrini - en yeni 3 aktif ilan
            $latestJobs = array_slice(JobPosting::active(), 0, 3);
            $stats['users']      = User::count();
            $stats['activeJobs'] = JobPosting::count(['status' => 'active', 'open' => true]);
            $stats['years']      = User::graduationYearRange();
            $stats['companies']  = User::companyCount();
        } catch (\Throwable $e) {
            // Veritabanına ulaşılamazsa ana sayfa yine açılır, sayılar "-" görünür
        }

        // Geliştirici konsolu: yerelde herkese, canlıda (APP_ENV=production) yalnızca admin'e görünür
        $isProduction   = Env::get('APP_ENV', 'development') === 'production';
        $showDevConsole = !$isProduction || AuthMiddleware::hasRole('admin');

        View::render('home', [
            'stats'          => $stats,
            'latestJobs'     => $latestJobs,
            'showDevConsole' => $showDevConsole,
        ]);
    }

    /**
     * GET /Alumni - "ok" yanıtı
     */
    public function alumni(): void
    {
        Response::text('ok');
    }

    /**
     * GET /hello - "Hello World"
     */
    public function hello(): void
    {
        Response::text('Hello World');
    }

    /**
     * GET /hello/{name} - "Hello {name}!"
     */
    public function helloName(string $name): void
    {
        Response::text('Hello ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '!');
    }

    /**
     * GET /sum/{a}/{b} - İki sayının toplamı
     */
    public function sum(string $a, string $b): void
    {
        if (is_numeric($a) && is_numeric($b)) {
            Response::text((string)($a + $b));
        } else {
            Response::text('Hata: Geçerli iki sayı giriniz.', 400);
        }
    }

    /**
     * GET /about - Geçici Hakkında Sayfası
     */
    public function about(): void
    {
        View::render('about');
    }

    /** GET /privacy - Gizlilik ve Kişisel Veriler (kayıt formundaki onayın bağlantısı) */
    public function privacy(): void
    {
        View::render('privacy');
    }
}
