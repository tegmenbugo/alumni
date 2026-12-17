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
        $yearCounts = [];
        $companyBreakdown = [];
        $mentorCount = 0;
        $mentors = [];
        $upcomingEvents = [];
        $latestAnnouncements = [];
        try {
            User::syncGraduationRoles(); // Hafta 14: öğrenci/mezun ayrımı mezuniyet yılına göre güncel kalır
            // Feedback 1b: Ana sayfa vitrini - en yeni 3 aktif ilan
            $latestJobs = array_slice(JobPosting::active(), 0, 3);
            $stats['users']      = User::count();
            $stats['activeJobs'] = JobPosting::count(['status' => 'active', 'open' => true]);
            $stats['years']      = User::graduationYearRange();
            $stats['companies']  = User::companyCount();
            // Hafta 14: tıklanabilir istatistik şeridinin grafik verileri
            $yearCounts       = User::graduationYearCounts();
            $companyBreakdown = User::companyBreakdown();
            // Hafta 14: mentorluk kartındaki sayı
            $mentorCount = \App\Models\Profile::mentorCount();
            // Hafta 14 · ilk izlenim: "Mentorlarla tanışın" vitrini (en fazla 4 kişi, e-posta gösterilmez)
            if (\App\Models\Profile::mentorEnabled()) {
                $mentors = array_slice(User::directory(['mentor' => '1', 'sort' => 'newest'], false), 0, 4);
            }
            // Hafta 14: yaklaşan etkinlikler vitrini (iptal edilenler gösterilmez)
            $me = AuthMiddleware::user();
            $upcomingEvents = \App\Models\Event::upcoming(['active_only' => true, 'limit' => 3], $me ? (int)$me['id'] : null);
            // Hafta 14: duyurular (sabitlenenler önce, en fazla 3)
            $latestAnnouncements = \App\Models\Announcement::all(['limit' => 3]);
        } catch (\Throwable $e) {
            // Veritabanına ulaşılamazsa ana sayfa yine açılır, sayılar "-" görünür
        }

        // Geliştirici konsolu: yerelde herkese, canlıda (APP_ENV=production) yalnızca admin'e görünür
        $isProduction   = Env::get('APP_ENV', 'development') === 'production';
        $showDevConsole = !$isProduction || AuthMiddleware::hasRole('admin');

        View::render('home', [
            'stats'          => $stats,
            'yearCounts'     => $yearCounts,
            'companyBreakdown' => $companyBreakdown,
            'mentorCount'    => $mentorCount,
            'mentors'        => $mentors,
            'upcomingEvents' => $upcomingEvents,
            'latestAnnouncements' => $latestAnnouncements,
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

    /** Sitenin mutlak adresi: APP_URL, tanımlı değilse isteğin adresi */
    private static function baseUrl(): string
    {
        $appUrl = rtrim((string)\App\Core\Env::get('APP_URL', ''), '/');
        if ($appUrl !== '') {
            return $appUrl;
        }
        $https = (($_SERVER['HTTPS'] ?? '') === 'on') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
        return ($https ? 'https' : 'http') . '://' . $host;
    }

    /**
     * GET /manifest.webmanifest - PWA manifest (Hafta 14 geri bildirim). Telefonda "Ana Ekrana Ekle" yapılınca site
     * tarayıcı çubuğu olmadan, kapı simgesi ve lacivert tema rengiyle açılır. Ad ve açıklama seçili dile göredir.
     * Çevrimdışı çalışma (service worker) yoktur: sayfalar her zaman sunucudan güncel gelir.
     */
    public function manifest(): void
    {
        header('Content-Type: application/manifest+json; charset=utf-8');
        header('Cache-Control: no-cache');
        echo json_encode([
            'name'             => __('Alumni Tracking System · İstanbul Üniversitesi'),
            'short_name'       => 'Alumni',
            'description'      => __('İstanbul Üniversitesi öğrencileri ve mezunları için mezun ağı, iş ve staj ilanları portalı.'),
            'lang'             => \App\Core\Lang::current(),
            'start_url'        => '/',
            'scope'            => '/',
            'display'          => 'standalone',
            'background_color' => '#f8fafc',
            'theme_color'      => '#1e3a8a',
            'icons'            => [
                ['src' => '/assets/img/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/assets/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/assets/img/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /** GET /robots.txt - Herkese açık sayfalar taranır; hesap, panel, yönetim ve API alanları taranmaz */
    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $disallow = ['/admin', '/dashboard', '/my-jobs', '/my-applications', '/account', '/api/', '/login', '/forgot-password', '/reset-password', '/404', '/events/new', '/announcements/new'];
        echo "User-agent: *\n";
        foreach ($disallow as $path) {
            echo "Disallow: {$path}\n";
        }
        echo "\nSitemap: " . self::baseUrl() . "/sitemap.xml\n";
    }

    /** GET /sitemap.xml - Herkese açık sayfalar ve başvuruya açık ilanlar (profiller giriş gerektirdiği için yok) */
    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $base = self::baseUrl();
        $urls = [];
        foreach (['/' => 'daily', '/jobs' => 'daily', '/events' => 'daily', '/announcements' => 'daily', '/users' => 'weekly', '/about' => 'monthly', '/privacy' => 'yearly', '/register' => 'yearly'] as $path => $freq) {
            $urls[] = ['loc' => $base . $path, 'changefreq' => $freq, 'lastmod' => null];
        }
        foreach (JobPosting::active() as $job) {
            $date = substr((string)($job['updated_at'] ?? '') ?: (string)($job['created_at'] ?? ''), 0, 10);
            $urls[] = ['loc' => $base . '/jobs/' . (int)$job['id'], 'changefreq' => 'weekly', 'lastmod' => $date !== '' ? $date : null];
        }
        // Hafta 14: yaklaşan etkinlikler (iptal edilenler hariç)
        try {
            foreach (\App\Models\Event::upcoming(['active_only' => true]) as $event) {
                $date = substr((string)($event['updated_at'] ?? '') ?: (string)($event['created_at'] ?? ''), 0, 10);
                $urls[] = ['loc' => $base . '/events/' . (int)$event['id'], 'changefreq' => 'weekly', 'lastmod' => $date !== '' ? $date : null];
            }
        } catch (\Throwable $e) {
            // Etkinlik tablosuna ulaşılamazsa sitemap yine üretilir
        }
        // Hafta 14: duyurular
        try {
            foreach (\App\Models\Announcement::all(['limit' => 200]) as $an) {
                $date = substr((string)($an['updated_at'] ?? '') ?: (string)($an['created_at'] ?? ''), 0, 10);
                $urls[] = ['loc' => $base . '/announcements/' . (int)$an['id'], 'changefreq' => 'monthly', 'lastmod' => $date !== '' ? $date : null];
            }
        } catch (\Throwable $e) {
            // Duyuru tablosuna ulaşılamazsa sitemap yine üretilir
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1) . '</loc>'
                . ($u['lastmod'] ? '<lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1) . '</lastmod>' : '')
                . '<changefreq>' . $u['changefreq'] . '</changefreq></url>' . "\n";
        }
        echo '</urlset>' . "\n";
    }

    /** GET /privacy - Gizlilik ve Kişisel Veriler (kayıt formundaki onayın bağlantısı) */
    public function privacy(): void
    {
        View::render('privacy');
    }
}
