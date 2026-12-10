<?php
namespace App\Controllers;

use App\Core\Env;
use App\Core\Response;
use App\Core\View;
use App\Middlewares\AuthMiddleware;
use App\Services\MailtrapService;
use App\Services\ExchangeRateService;

/**
 * ApiController (MVC - Controller Katmanı)
 * Sağlık kontrolü ve Swagger / OpenAPI dokümantasyonunu yönetir.
 */
class ApiController
{
    /**
     * GET /api/health - Servis sağlık kontrolü
     */
    public function health(): void
    {
        // Hafta 13 (Coolify Healthcheck): Gerçek sağlık kontrolü. Veritabanına ulaşılamıyorsa veya
        // data/ klasörü yazılamıyorsa 503 döner; Coolify bu durumda yeni sürümü trafiğe almaz.
        $checks = ['database' => 'ok', 'storage' => 'ok'];

        try {
            \App\Core\Database::connect()->query('SELECT 1')->fetchColumn();
        } catch (\Throwable $e) {
            $checks['database'] = 'error';
        }

        $dataDir = dirname(__DIR__, 2) . '/data';
        if (!is_dir($dataDir) || !is_writable($dataDir)) {
            $checks['storage'] = 'error';
        }

        $healthy = !in_array('error', $checks, true);

        Response::json([
            'status'    => $healthy ? 'healthy' : 'unhealthy',
            'service'   => 'Alumni Tracking System API',
            'checks'    => $checks,
            'timestamp' => date('c'),
            'version'   => '1.0.0'
        ], $healthy ? 200 : 503);
    }

    /**
     * GET /api/swagger - Swagger UI Görünümü
     */
    public function swagger(): void
    {
        View::render('swagger');
    }

    /**
     * GET /swagger - /api/swagger'a yönlendirme (Fallback)
     */
    public function swaggerRedirect(): void
    {
        Response::redirect('/api/swagger', 301);
    }

    /**
     * GET /api/migrations - ddd.md Veritabanı Migrasyon Durumu (Görev 5)
     */
    public function migrations(): void
    {
        $this->requireAdminInProduction();

        try {
            $pdo = \App\Core\Database::connect();
            $driver = $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
            $statusList = \App\Core\Migration::getStatus($pdo);

            if ($driver === 'sqlite') {
                $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(\PDO::FETCH_COLUMN);
            } else {
                $tables = $pdo->query("SHOW TABLES")->fetchAll(\PDO::FETCH_COLUMN);
            }

            Response::json([
                'status'     => 'success',
                'driver'     => $driver,
                'tables'     => $tables,
                'migrations' => $statusList,
                'schemaDoc'  => 'ddd.md'
            ], 200);
        } catch (\Exception $e) {
            Response::json(['error' => 'Migrasyon bilgisi alınamadı: ' . $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/test-500 - 5xx Guardian ve logs/error.logs Test Uç Noktası (Hafta 07)
     * Kasten bir sunucu hatası üreterek 5xx Guardian'ın devreye girişini simüle eder.
     */
    public function test500(): void
    {
        $this->requireAdminInProduction();

        throw new \RuntimeException("5xx Guardian Testi: Simüle edilmiş sunucu istisnası (Simulated Internal Server Exception).");
    }

    /**
     * ddd.md Bölüm 8.3: Migrasyonlar ve hata testleri canlıda (APP_ENV=production) yalnızca admin'e açıktır.
     * Yerel geliştirmede (Hafta 05 & 07 demoları) herkese açık kalır.
     */
    private function requireAdminInProduction(): void
    {
        if (Env::get('APP_ENV', 'development') === 'production') {
            AuthMiddleware::requireRole(['admin'], true);
        }
    }

    /**
     * GET /api/mail/status - Mailtrap Dış Servisi yapılandırma durumu (Admin)
     */
    public function mailStatus(): void
    {
        AuthMiddleware::requireRole(['admin'], true);
        Response::json(MailtrapService::getStatus(), 200);
    }

    /**
     * POST /api/mail/test - Mailtrap üzerinden test e-postası gönderir (Admin)
     */
    public function mailTest(): void
    {
        $adminUser = AuthMiddleware::requireRole(['admin'], true);
        $raw = \App\Core\Security::requestBody();
        $data = json_decode($raw, true) ?: [];

        $toEmail = trim((string)($data['to_email'] ?? ($adminUser['email'] ?? '')));
        $subject = trim((string)($data['subject'] ?? ''));
        $message = trim((string)($data['message'] ?? ''));

        $result = MailtrapService::sendTestEmail($toEmail, $subject, $message);
        Response::json($result, !empty($result['success']) ? 200 : 502);
    }

    /**
     * GET /api/exchange-rates - Frankfurter (ECB) dış servisinden güncel döviz kurları (herkese açık)
     */
    public function exchangeRates(): void
    {
        $rates = ExchangeRateService::getRates();
        Response::json($rates, $rates['available'] ? 200 : 503);
    }

    /**
     * GET /api/exchange-rates/convert?amount=45000&from=TRY&to=USD - Tutar çevirisi (herkese açık)
     */
    public function exchangeConvert(): void
    {
        $amountRaw = trim((string)($_GET['amount'] ?? ''));
        $from      = strtoupper(trim((string)($_GET['from'] ?? '')));
        $to        = strtoupper(trim((string)($_GET['to'] ?? '')));

        $errors = [];
        if ($amountRaw === '' || !is_numeric($amountRaw) || (float)$amountRaw < 0) {
            $errors['amount'] = 'amount 0 veya pozitif bir sayı olmalıdır.';
        }
        foreach (['from' => $from, 'to' => $to] as $field => $code) {
            if (!in_array($code, ExchangeRateService::SUPPORTED, true)) {
                $errors[$field] = "{$field} yalnızca şu para birimlerinden biri olabilir: " . implode(', ', ExchangeRateService::SUPPORTED) . '.';
            }
        }
        if (!empty($errors)) {
            Response::json(['error' => 'Doğrulama Hatası (Validation Failed)', 'errors' => $errors], 422);
        }

        $amount = (float)$amountRaw;
        $result = ExchangeRateService::convert($amount, $from, $to);
        $rates  = ExchangeRateService::getRates();

        if ($result === null) {
            Response::json([
                'error'   => 'Döviz kuru servisine şu an ulaşılamıyor (503 Service Unavailable)',
                'source'  => $rates['source'],
            ], 503);
        }

        Response::json([
            'amount'    => $amount,
            'from'      => $from,
            'to'        => $to,
            'result'    => round($result, 2),
            'rate'      => round(ExchangeRateService::rate($from, $to), 6),
            'rate_date' => $rates['date'],
            'source'    => $rates['source'],
            'provider'  => $rates['provider'],
        ], 200);
    }

    /**
     * GET /api/openapi.json - OpenAPI 3.0 Şeması
     */
    public function openapi(): void
    {
        Response::json([
            'openapi' => '3.0.0',
            'info' => [
                'title'       => 'Alumni Tracking System API',
                'description' => "YBSB3001 Web Programming - MVC Architecture & REST Endpoints.\n\n• REST API uç noktaları ApiUserController tarafından yönetilmektedir.\n• Web HTML arayüzü rotaları (/users) UserController tarafından yönetilmektedir.\n• Kapsamlı Veri Tasarımı, ERD ve Veri Sözlüğü için ddd.md dokümanına bakınız.\n• Swagger/OpenAPI şeması her rota ve controller değişikliğinde sürekli güncel tutulur.",
                'version'     => '1.0.0'
            ],
            'tags' => [
                [
                    'name'        => 'ApiUserController',
                    'description' => 'Mezun REST API CRUD operasyonları (JSON girdi / JSON çıktı)'
                ],
                [
                    'name'        => 'JobPostings',
                    'description' => 'İş ve Staj İlanları Rotaları (Doğrudan ve İlişkisel Rotalar - Hafta 06)'
                ],
                [
                    'name'        => 'Auth',
                    'description' => 'Kimlik Doğrulama, Kayıt ve RBAC Rol Yönetimi (Hafta 09)'
                ],
                [
                    'name'        => 'ExternalServices',
                    'description' => 'Dış Servis Entegrasyonları: Frankfurter (ECB) döviz kurları ile maaş çevirisi (Hafta 12)'
                ],
                [
                    'name'        => 'JobApplications',
                    'description' => 'İş Başvuruları Rotaları (Doğrudan ve Nested Rotalar - Hafta 06)'
                ],
                [
                    'name'        => 'System',
                    'description' => 'Sistem sağlığı ve meta bilgiler'
                ]
            ],
            'servers' => [
                ['url' => '/', 'description' => 'Mevcut Sunucu']
            ],
            'paths' => [
                '/api/health' => [
                    'get' => [
                        'tags'      => ['System'],
                        'summary'   => 'Sistem sağlık kontrolü (ApiController::health)',
                        'responses' => [
                            '200' => ['description' => 'Sistem çalışıyor']
                        ]
                    ]
                ],
                '/api/migrations' => [
                    'get' => [
                        'tags'      => ['System'],
                        'summary'   => 'ddd.md Veritabanı Migrasyon ve Tablo Durumu (ApiController::migrations)',
                        'responses' => [
                            '200' => ['description' => 'Migrasyon durumu ve ddd.md tabloları listesi']
                        ]
                    ]
                ],
                '/api/test-500' => [
                    'get' => [
                        'tags'      => ['System'],
                        'summary'   => '5xx Guardian ve logs/error.logs Test Uç Noktası (Simüle edilmiş 500)',
                        'responses' => [
                            '500' => ['description' => '5xx Guardian devreye girer ve gerekçeli hata döner']
                        ]
                    ]
                ],
                '/404' => [
                    'get' => [
                        'tags'      => ['System'],
                        'summary'   => 'Generic 404 Sayfası ve Yönlendirme Ekranı (ErrorController::notFound)',
                        'responses' => [
                            '404' => ['description' => 'Generic 404 HTML sayfası render edilir']
                        ]
                    ]
                ],
                '/api/auth/register' => [
                    'post' => [
                        'tags'        => ['Auth'],
                        'summary'     => 'Yeni mezun veya öğrenci kaydı (Register) - AuthController::apiRegister',
                        'requestBody' => [
                            'required' => true,
                            'content'  => [
                                'application/json' => [
                                    'schema' => [
                                        'type'       => 'object',
                                        'required'   => ['name', 'email', 'password', 'password_confirm', 'department'],
                                        'properties' => [
                                            'name'             => ['type' => 'string', 'example' => 'Zeynep Demir'],
                                            'email'            => ['type' => 'string', 'format' => 'email', 'example' => 'zeynep.demir@alumni.iu.edu.tr'],
                                            'role'             => ['type' => 'string', 'enum' => ['alumnus', 'student'], 'example' => 'alumnus'],
                                            'department'       => ['type' => 'string', 'example' => 'Yönetim Bilişim Sistemleri'],
                                            'graduationYear'   => ['type' => 'integer', 'example' => 2025],
                                            'company'          => ['type' => 'string', 'example' => 'Trendyol'],
                                            'password'         => ['type' => 'string', 'example' => 'Alumni2025'],
                                            'password_confirm' => ['type' => 'string', 'example' => 'Alumni2025']
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'responses' => [
                            '201' => ['description' => 'Kayıt başarılı (password_hash hariç kullanıcı döner)'],
                            '403' => ['description' => 'Yetkisiz rol seçimi (admin/faculty self-register yasak)'],
                            '422' => ['description' => 'Doğrulama hatası (eksik alan, mükerrer e-posta, zayıf parola)']
                        ]
                    ]
                ],
                '/api/auth/login' => [
                    'post' => [
                        'tags'        => ['Auth'],
                        'summary'     => 'E-posta ve parola ile giriş yap (Login) - AuthController::apiLogin',
                        'requestBody' => [
                            'required' => true,
                            'content'  => [
                                'application/json' => [
                                    'schema' => [
                                        'type'       => 'object',
                                        'required'   => ['email', 'password'],
                                        'properties' => [
                                            'email'    => ['type' => 'string', 'format' => 'email', 'example' => 'elif.kaya@alumni.iu.edu.tr'],
                                            'password' => ['type' => 'string', 'example' => 'Alumni2026!']
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'responses' => [
                            '200' => ['description' => 'Giriş başarılı, oturum başlatıldı ve kullanıcı bilgileri döner'],
                            '401' => ['description' => 'Geçersiz e-posta veya parola'],
                            '429' => ['description' => 'Çok fazla hatalı deneme: e-posta 15 dakika kilitli (Retry-After başlığı)'],
                            '403' => ['description' => 'Hesap askıya alınmış (suspended) veya onay bekliyor (pending)'],
                            '422' => ['description' => 'Eksik kimlik bilgisi']
                        ]
                    ]
                ],
                '/api/auth/logout' => [
                    'post' => [
                        'tags'      => ['Auth'],
                        'summary'   => 'Aktif oturumu sonlandır (Logout) - AuthController::apiLogout',
                        'responses' => [
                            '200' => ['description' => 'Oturum başarıyla sonlandırıldı']
                        ]
                    ]
                ],
                '/api/auth/me' => [
                    'get' => [
                        'tags'      => ['Auth'],
                        'summary'   => 'Oturum açmış mevcut kullanıcının profil ve RBAC izinlerini getir - AuthController::apiMe',
                        'responses' => [
                            '200' => ['description' => 'Oturum bilgisi ve rol izinleri'],
                            '401' => ['description' => 'Kimlik doğrulama gerekli (AuthMiddleware)']
                        ]
                    ]
                ],
                '/api/auth/forgot-password' => [
                    'post' => [
                        'tags'        => ['Auth'],
                        'summary'     => 'Şifre sıfırlama bağlantısını Mailtrap ile e-postala - AuthController::apiForgotPassword',
                        'description' => 'Hesap gizliliği gereği e-posta kayıtlı olsun ya da olmasın aynı 200 yanıtı döner. Token 60 dakika geçerli ve tek kullanımlıktır; aynı hesap için 60 saniyede en fazla 1 e-posta gönderilir.',
                        'requestBody' => [
                            'required' => true,
                            'content'  => [
                                'application/json' => [
                                    'schema' => [
                                        'type'       => 'object',
                                        'required'   => ['email'],
                                        'properties' => [
                                            'email' => ['type' => 'string', 'format' => 'email', 'example' => 'elif.kaya@alumni.iu.edu.tr']
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'responses' => [
                            '200' => ['description' => 'Tek tip mesaj: kayıtlıysa sıfırlama bağlantısı gönderildi'],
                            '400' => ['description' => 'Boş veya geçersiz JSON gövdesi'],
                            '422' => ['description' => 'Geçersiz e-posta formatı']
                        ]
                    ]
                ],
                '/api/auth/reset-password' => [
                    'post' => [
                        'tags'        => ['Auth'],
                        'summary'     => 'E-postadaki token ile yeni parola belirle - AuthController::apiResetPassword',
                        'requestBody' => [
                            'required' => true,
                            'content'  => [
                                'application/json' => [
                                    'schema' => [
                                        'type'       => 'object',
                                        'required'   => ['token', 'password', 'password_confirm'],
                                        'properties' => [
                                            'token'            => ['type' => 'string', 'description' => 'Sıfırlama e-postasındaki bağlantıda yer alan 64 karakterlik token', 'example' => 'e-postadaki-64-karakterlik-token'],
                                            'password'         => ['type' => 'string', 'example' => 'YeniParola2026'],
                                            'password_confirm' => ['type' => 'string', 'example' => 'YeniParola2026']
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'responses' => [
                            '200' => ['description' => 'Parola güncellendi, token geçersiz kılındı ve bilgilendirme e-postası gönderildi'],
                            '400' => ['description' => 'Token geçersiz, süresi dolmuş veya daha önce kullanılmış'],
                            '403' => ['description' => 'Hesap askıya alınmış (suspended)'],
                            '422' => ['description' => 'Parola kurallara uymuyor veya tekrarı eşleşmiyor']
                        ]
                    ]
                ],
                '/api/users' => [
                    'get' => [
                        'tags'      => ['ApiUserController'],
                        'summary'   => 'Mezun rehberi (Read All + filtreler) - ApiUserController::index · Ziyaretçiye e-posta ve profil bağlantıları gösterilmez',
                        'parameters' => [
                            ['name' => 'q', 'in' => 'query', 'schema' => ['type' => 'string'], 'description' => 'İsim, şirket, bölüm veya yıl araması'],
                            ['name' => 'role', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['alumnus', 'student', 'faculty', 'admin']]],
                            ['name' => 'year', 'in' => 'query', 'schema' => ['type' => 'integer', 'example' => 2024], 'description' => 'Mezuniyet yılı'],
                            ['name' => 'department', 'in' => 'query', 'schema' => ['type' => 'string'], 'description' => 'Bölüm (tam eşleşme)'],
                            ['name' => 'sort', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['newest', 'name_asc', 'year_desc'], 'default' => 'newest']],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Mezun kullanıcı listesi (JSON)']
                        ]
                    ],
                    'post' => [
                        'tags'        => ['ApiUserController'],
                        'summary'     => 'Yeni mezun oluştur (Create) - ApiUserController::store · 🔒 Yalnızca admin (herkes /api/auth/register kullanır)',
                        'requestBody' => [
                            'required' => true,
                            'content'  => [
                                'application/json' => [
                                    'schema' => [
                                        'type'       => 'object',
                                        'required'   => ['name'],
                                        'properties' => [
                                            'name'           => ['type' => 'string', 'example' => 'Elif Kaya'],
                                            'email'          => ['type' => 'string', 'example' => 'elif.kaya@alumni.iu.edu.tr'],
                                            'graduationYear' => ['type' => 'integer', 'example' => 2024],
                                            'department'     => ['type' => 'string', 'example' => 'Yönetim Bilişim Sistemleri'],
                                            'company'        => ['type' => 'string', 'example' => 'Tech Solutions']
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'responses' => [
                            '201' => ['description' => 'Mezun başarıyla oluşturuldu'],
                            '400' => ['description' => 'Geçersiz istek (name zorunludur)'],
                            '401' => ['description' => 'Oturum gerekli'],
                            '403' => ['description' => 'Yalnızca admin']
                        ]
                    ]
                ],
                '/api/users/{id}' => [
                    'get' => [
                        'tags'       => ['ApiUserController'],
                        'summary'    => 'ID ile tek mezun getir (Read One) - ApiUserController::show · 🔒 Oturum gerekli',
                        'parameters' => [
                            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]
                        ],
                        'responses' => [
                            '200' => ['description' => 'Mezun bulundu'],
                            '404' => ['description' => 'Mezun bulunamadı']
                        ]
                    ],
                    'put' => [
                        'tags'       => ['ApiUserController'],
                        'summary'    => 'Mezunu tamamen güncelle (Full Update) - ApiUserController::update · 🔒 Kendi kaydı veya admin',
                        'parameters' => [
                            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]
                        ],
                        'requestBody' => [
                            'required' => true,
                            'content'  => [
                                'application/json' => [
                                    'schema' => [
                                        'type'       => 'object',
                                        'required'   => ['name'],
                                        'properties' => [
                                            'name'           => ['type' => 'string', 'example' => 'Elif Kaya Demir'],
                                            'email'          => ['type' => 'string', 'example' => 'elif.demir@alumni.iu.edu.tr'],
                                            'graduationYear' => ['type' => 'integer', 'example' => 2024],
                                            'department'     => ['type' => 'string', 'example' => 'Yönetim Bilişim Sistemleri'],
                                            'company'        => ['type' => 'string', 'example' => 'Senior Tech']
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'responses' => [
                            '200' => ['description' => 'Mezun güncellendi'],
                            '404' => ['description' => 'Mezun bulunamadı']
                        ]
                    ],
                    'patch' => [
                        'tags'       => ['ApiUserController'],
                        'summary'    => 'Mezun alanını kısmen güncelle (Partial Update) - ApiUserController::patch · 🔒 Kendi kaydı veya admin',
                        'parameters' => [
                            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]
                        ],
                        'requestBody' => [
                            'required' => true,
                            'content'  => [
                                'application/json' => [
                                    'schema' => [
                                        'type'       => 'object',
                                        'properties' => [
                                            'company'        => ['type' => 'string', 'example' => 'Yeni Şirket A.Ş.'],
                                            'email'          => ['type' => 'string', 'example' => 'yeni.eposta@alumni.iu.edu.tr'],
                                            'graduationYear' => ['type' => 'integer', 'example' => 2025],
                                            'bio'            => ['type' => 'string', 'maxLength' => 500, 'example' => 'Veri analitiği alanında çalışıyorum; öğrencilere mentorluk yapabilirim.'],
                                            'city'           => ['type' => 'string', 'maxLength' => 100, 'example' => 'İstanbul'],
                                            'linkedin_url'   => ['type' => 'string', 'example' => 'https://www.linkedin.com/in/ad-soyad'],
                                            'github_url'     => ['type' => 'string', 'example' => 'https://github.com/kullanici-adi']
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'responses' => [
                            '200' => ['description' => 'Mezun ve profil kısmen güncellendi (yanıtta "profile" nesnesi)'],
                            '401' => ['description' => 'Oturum gerekli'],
                            '403' => ['description' => 'Yalnızca kendi kaydı veya admin'],
                            '404' => ['description' => 'Mezun bulunamadı'],
                            '422' => ['description' => 'Doğrulama hatası (geçersiz/başkasına ait e-posta, linkedin.com/github.com dışı bağlantı, çok uzun biyografi)']
                        ]
                    ],
                    'delete' => [
                        'tags'       => ['ApiUserController'],
                        'summary'    => 'Mezunu sil (Delete) - ApiUserController::destroy · 🔒 Yalnızca admin',
                        'parameters' => [
                            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]
                        ],
                        'responses' => [
                            '200' => ['description' => 'Mezun başarıyla silindi'],
                            '404' => ['description' => 'Mezun bulunamadı']
                        ]
                    ]
                ],
                '/api/jobs' => [
                    'get' => [
                        'tags'        => ['JobPostings'],
                        'summary'     => 'Tüm iş ve staj ilanlarını listele (Doğrudan Rota) - ApiJobController::index',
                        'parameters'  => [
                            ['name' => 'q', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string']],
                            ['name' => 'type', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string']]
                        ],
                        'responses'   => ['200' => ['description' => 'İlanlar listesi (her ilanda salary_converted alanı ile)']]
                    ],
                    'post' => [
                        'tags'        => ['JobPostings'],
                        'summary'     => 'Yeni iş ilanı oluştur - ApiJobController::store',
                        'requestBody' => [
                            'required' => true,
                            'content'  => [
                                'application/json' => [
                                    'schema' => [
                                        'type'       => 'object',
                                        'required'   => ['title', 'company_name'],
                                        'properties' => [
                                            'title'             => ['type' => 'string', 'maxLength' => 120, 'example' => 'Junior Backend Developer'],
                                            'company_name'      => ['type' => 'string', 'maxLength' => 120, 'example' => 'Trendyol'],
                                            'posted_by_user_id' => ['type' => 'integer', 'example' => 1],
                                            'employment_type'   => ['type' => 'string', 'example' => 'Tam Zamanlı'],
                                            'workplace_type'    => ['type' => 'string', 'example' => 'Hibrit'],
                                            'location'          => ['type' => 'string', 'maxLength' => 100, 'example' => 'İstanbul, Türkiye'],
                                            'salary_min'        => ['type' => 'number', 'example' => 45000],
                                            'salary_max'        => ['type' => 'number', 'example' => 65000],
                                            'contact_email'     => ['type' => 'string', 'format' => 'email', 'example' => 'hr@trendyol.com'],
                                            'description'       => ['type' => 'string', 'nullable' => true, 'example' => 'Backend geliştirici pozisyonu'],
                                            'title_en'          => ['type' => 'string', 'maxLength' => 120, 'nullable' => true, 'description' => 'İsteğe bağlı İngilizce başlık (İngilizce arayüzde gösterilir)', 'example' => 'Junior Backend Developer'],
                                            'description_en'    => ['type' => 'string', 'nullable' => true, 'description' => 'İsteğe bağlı İngilizce iş tanımı', 'example' => 'Backend developer position'],
                                            'requirements_en'   => ['type' => 'string', 'nullable' => true, 'description' => 'İsteğe bağlı İngilizce nitelikler', 'example' => 'PHP, SQL, Git']
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'responses'   => [
                            '201' => ['description' => 'İlan başarıyla oluşturuldu (alumnus, faculty, admin)'],
                            '400' => ['description' => 'Geçersiz JSON veya gövde'],
                            '401' => ['description' => 'Kimlik doğrulama gerekli (AuthMiddleware)'],
                            '403' => ['description' => 'Yetkisiz rol — Öğrenciler (student) iş ilanı yayınlayamaz (AuthMiddleware)'],
                            '422' => ['description' => 'Doğrulama hatası (Validation Failed per ddd.md)']
                        ]
                    ]
                ],
                '/api/jobs/{id}' => [
                    'get' => [
                        'tags'       => ['JobPostings'],
                        'summary'    => 'Tekil iş ilanı detayı - ApiJobController::show',
                        'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses'  => ['200' => ['description' => 'İlan detayı (salary_converted: maaşın diğer para birimlerindeki karşılığı, ExchangeRateService)'], '404' => ['description' => 'İlan bulunamadı']]
                    ]
                ],
                '/api/jobs/{id}/applications' => [
                    'get' => [
                        'tags'       => ['JobApplications'],
                        'summary'    => 'İlana yapılan başvuruları listele (Nested Rota) - ApiJobController::jobApplications',
                        'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses'  => ['200' => ['description' => 'İlana ait başvurular']]
                    ],
                    'post' => [
                        'tags'        => ['JobApplications'],
                        'summary'     => 'İlana başvuru yap (Nested Rota) - ApiJobController::applyJob',
                        'parameters'  => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'requestBody' => [
                            'required' => true,
                            'content'  => [
                                'application/json' => [
                                    'schema' => [
                                        'type'       => 'object',
                                        'description' => 'Başvuran kişi oturumdaki kullanıcıdır (applicant_user_id gönderilmez).',
                                        'properties' => [
                                            'cover_letter'  => ['type' => 'string', 'maxLength' => 2000, 'example' => 'İlana başvurmak istiyorum.'],
                                            'resume_url'    => ['type' => 'string', 'format' => 'uri', 'example' => 'https://drive.google.com/cv.pdf'],
                                            'portfolio_url' => ['type' => 'string', 'format' => 'uri', 'example' => 'https://github.com/kullanici']
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'responses'   => [
                            '201' => ['description' => 'Başvuru kaydedildi (geri çekilmiş başvuru varsa yeniden gönderilir)'],
                            '400' => ['description' => 'İlan aktif değil (ddd.md Kural 9.3.1)'],
                            '401' => ['description' => 'Oturum gerekli'],
                            '403' => ['description' => 'Rol başvuramaz veya kendi ilanı'],
                            '409' => ['description' => 'Bu ilana zaten başvurulmuş (ddd.md Kural 9.3.2)'],
                            '422' => ['description' => 'Geçersiz CV/portfolyo linki veya çok uzun ön yazı']
                        ]
                    ]
                ],
                '/api/users/{id}/jobs' => [
                    'get' => [
                        'tags'       => ['JobPostings'],
                        'summary'    => 'Mezunun yayınladığı ilanlar (Nested Rota) - ApiJobController::userJobs',
                        'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                        'responses'  => ['200' => ['description' => 'Mezunun ilanları']]
                    ]
                ],
                '/api/applications' => [
                    'get' => [
                        'tags'      => ['JobApplications'],
                        'summary'   => 'Tüm başvuruları listele (Doğrudan Rota) - ApiApplicationController::index · 🔒 Yalnızca admin',
                        'responses' => ['200' => ['description' => 'Başvurular listesi']]
                    ]
                ],
                '/api/exchange-rates' => [
                    'get' => [
                        'tags'        => ['ExternalServices'],
                        'summary'     => 'Güncel döviz kurları (Frankfurter / ECB) - ApiController::exchangeRates',
                        'description' => 'EUR bazlı TRY ve USD kurları. Kurlar 6 saat önbelleğe alınır; servis erişilemezse son bilinen kurlar (source: stale-cache) döner.',
                        'responses'   => [
                            '200' => ['description' => 'Kurlar (source: live | cache | stale-cache)'],
                            '503' => ['description' => 'Kur servisine ulaşılamıyor ve önbellekte kur yok (source: unavailable)']
                        ]
                    ]
                ],
                '/api/exchange-rates/convert' => [
                    'get' => [
                        'tags'       => ['ExternalServices'],
                        'summary'    => 'Tutarı TRY / USD / EUR arasında çevir - ApiController::exchangeConvert',
                        'parameters' => [
                            ['name' => 'amount', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'number', 'example' => 45000]],
                            ['name' => 'from', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string', 'enum' => ['TRY', 'USD', 'EUR'], 'example' => 'TRY']],
                            ['name' => 'to', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string', 'enum' => ['TRY', 'USD', 'EUR'], 'example' => 'USD']]
                        ],
                        'responses'  => [
                            '200' => ['description' => 'Çevrilmiş tutar, kullanılan kur ve kur tarihi'],
                            '422' => ['description' => 'Geçersiz tutar veya desteklenmeyen para birimi'],
                            '503' => ['description' => 'Kur servisine ulaşılamıyor']
                        ]
                    ]
                ],
                '/api/mail/status' => [
                    'get' => [
                        'tags'      => ['System'],
                        'summary'   => 'Mailtrap dış servis yapılandırma durumu (Admin) - ApiController::mailStatus',
                        'responses' => [
                            '200' => ['description' => 'Maskelenmiş Mailtrap sürücü durumu'],
                            '401' => ['description' => 'Kimlik doğrulama gerekli'],
                            '403' => ['description' => 'Yalnızca admin erişebilir']
                        ]
                    ]
                ],
                '/api/mail/test' => [
                    'post' => [
                        'tags'        => ['System'],
                        'summary'     => 'Mailtrap entegrasyon test e-postası gönder (Admin) - ApiController::mailTest',
                        'requestBody' => [
                            'required' => false,
                            'content'  => [
                                'application/json' => [
                                    'schema' => [
                                        'type'       => 'object',
                                        'properties' => [
                                            'to_email' => ['type' => 'string', 'format' => 'email', 'example' => 'bugrakaratas@alumni.iu.edu.tr'],
                                            'subject'  => ['type' => 'string', 'example' => 'Mailtrap Testi'],
                                            'message'  => ['type' => 'string', 'example' => 'Merhaba Mailtrap Sandbox!']
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'responses' => [
                            '200' => ['description' => 'E-posta başarıyla gönderildi'],
                            '403' => ['description' => 'Yalnızca admin erişebilir']
                        ]
                    ]
                ]
            ]
        ], 200);
    }
}
