<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumni Tracking System · İstanbul Üniversitesi Mezun Takip Portalı</title>
    <?php include __DIR__ . '/partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary-blue: #1e3a8a;
            --accent-blue: #2563eb;
            --light-bg: #f8fafc;
            --card-border: #e2e8f0;
        }
        body {
            background-color: var(--light-bg);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1e293b;
        }
        .navbar-custom {
            background: #ffffff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
            border-bottom: 1px solid var(--card-border);
        }
        .hero-section {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: #ffffff;
            padding: 80px 0 90px;
            border-radius: 0 0 30px 30px;
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.15);
        }
        .hero-badge {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            color: #ffffff;
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }
        .hero-signature {
            font-size: 1.05rem;
            letter-spacing: 0.02em;
            color: rgba(255, 255, 255, 0.95);
        }
        .hero-signature a {
            color: #ffffff;
            text-decoration: none;
            border-bottom: 2px solid #f59e0b;
            padding-bottom: 1px;
        }
        .hero-signature a:hover {
            color: #fde68a;
        }
        .stat-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 24px;
            border: 1px solid var(--card-border);
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            transition: all 0.2s ease;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }
        .feature-card {
            background: #ffffff;
            border-radius: 18px;
            padding: 30px;
            border: 1px solid var(--card-border);
            height: 100%;
            transition: all 0.25s ease;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            border-color: #93c5fd;
            box-shadow: 0 12px 30px rgba(37, 99, 235, 0.08);
        }
        .feature-icon {
            width: 55px;
            height: 55px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            margin-bottom: 20px;
        }
        .dev-console {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--card-border);
            padding: 25px;
        }
        .endpoint-row {
            font-family: monospace;
            font-size: 0.85rem;
        }
        .latest-job-card {
            display: block;
            height: 100%;
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 20px;
            color: inherit;
            text-decoration: none;
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }
        .latest-job-card:hover {
            transform: translateY(-3px);
            border-color: #bfdbfe;
            box-shadow: 0 12px 24px rgba(30, 58, 138, 0.08);
            color: inherit;
        }
        .latest-job-logo {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            border: 2px solid;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        @media (max-width: 575.98px) {
            .hero-actions .btn { width: 100%; }
            .hero-section { padding: 56px 0 80px; }
        }
    </style>
</head>
<body>
    <?php
        include_once __DIR__ . '/partials/ui_helpers.php';
        $homeUser = \App\Middlewares\AuthMiddleware::user();
        $homeFirstName = $homeUser ? explode(' ', trim($homeUser['name'] ?? ''))[0] : '';
        $homeCanPost = $homeUser && \App\Middlewares\AuthMiddleware::canPostJob($homeUser);
        $latestJobs = $latestJobs ?? [];
    ?>

    <!-- 1. DİNAMİK ROL TABANLI ÜST NAVİGASYON (NAVBAR) -->
    <?php
        $navbarId = 'mainNav';
        $extraActions = '';
        include __DIR__ . '/partials/navbar.php';
    ?>

    <!-- 2. HERO SECTION (KARŞILAMA ALANI) -->
    <section class="hero-section text-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="hero-badge mb-3">
                        <?php if ($homeUser): ?>
                            👋 Tekrar hoş geldin, <?= htmlspecialchars($homeFirstName) ?>!
                        <?php else: ?>
                            🏛️ 26-27 Web Programming Dönem Projesi · Doç. Dr. Emre Akadal
                        <?php endif; ?>
                    </div>
                    <h1 class="display-4 fw-bold mb-3">
                        İstanbul Üniversitesi Mezunları <br class="d-none d-md-block">Tek Bir Çatıda Buluşuyor
                    </h1>
                    <p class="lead opacity-90 mb-4 px-md-5">
                        Kariyer yolculuğunu paylaş, mezunlar ağına katıl, staj ve iş fırsatlarını keşfet. 
                        Öğrenciler ile sektör profesyonelleri arasındaki en güçlü köprü.
                    </p>
                    <div class="d-flex justify-content-center gap-3 flex-wrap hero-actions">
                        <?php if ($homeUser): ?>
                            <!-- Feedback 1a: Giriş yapmış kullanıcıya rolüne uygun eylemler -->
                            <a href="/dashboard" class="btn btn-light btn-lg px-4 py-2 fw-bold text-primary shadow-sm">
                                📊 Panelime Git
                            </a>
                            <?php if ($homeCanPost): ?>
                                <a href="/jobs?new=1" class="btn btn-outline-light btn-lg px-4 py-2 fw-semibold">
                                    ➕ Yeni İlan Yayınla
                                </a>
                            <?php endif; ?>
                            <a href="/jobs" class="btn btn-outline-light btn-lg px-4 py-2 fw-semibold">
                                💼 İlanlara Göz At
                            </a>
                        <?php else: ?>
                            <a href="/register" class="btn btn-light btn-lg px-4 py-2 fw-bold text-primary shadow-sm">
                                📝 Hemen Kayıt Ol
                            </a>
                            <a href="/users" class="btn btn-outline-light btn-lg px-4 py-2 fw-semibold">
                                👥 Mezunları Keşfet
                            </a>
                            <a href="/jobs" class="btn btn-outline-light btn-lg px-4 py-2 fw-semibold">
                                💼 Kariyer Fırsatları ➔
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="hero-signature mt-4">
                        ✨ Designed &amp; Developed by
                        <a href="https://github.com/tegmenbugo" target="_blank" rel="noopener" class="fw-bold">Battal Buğra Karataş</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. CANLI İSTATİSTİK SAYAÇLARI (STATS) -->
    <section class="container" style="margin-top: -45px;">
        <div class="row g-3 justify-content-center">
            <div class="col-6 col-md-3">
                <div class="stat-card text-center">
                    <div class="h2 fw-bold text-primary mb-1"><?= isset($stats['users']) ? (int)$stats['users'] : '-' ?></div>
                    <div class="text-muted small fw-semibold">Kayıtlı Kullanıcı</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card text-center">
                    <div class="h2 fw-bold text-success mb-1"><?= isset($stats['activeJobs']) ? (int)$stats['activeJobs'] : '-' ?></div>
                    <div class="text-muted small fw-semibold">Aktif İş & Staj İlanı</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card text-center">
                    <div class="h2 fw-bold text-warning mb-1"><?= !empty($stats['years']) ? (int)$stats['years']['min'] . '–' . (int)$stats['years']['max'] : '-' ?></div>
                    <div class="text-muted small fw-semibold">Mezuniyet Yelpazesi</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card text-center">
                    <div class="h2 fw-bold text-info mb-1">%100</div>
                    <div class="text-muted small fw-semibold">Docker & SQLite Kalıcı</div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3b. SON EKLENEN İLANLAR VİTRİNİ (Feedback 1b) -->
    <?php if (!empty($latestJobs)): ?>
    <section class="container pt-5">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
            <div>
                <h6 class="text-primary fw-bold text-uppercase small mb-1">Kariyer Fırsatları</h6>
                <h2 class="fw-bold h3 mb-0">Son Eklenen İlanlar</h2>
            </div>
            <a href="/jobs" class="btn btn-outline-primary btn-sm fw-semibold">Tüm İlanlar →</a>
        </div>
        <div class="row g-3">
            <?php foreach ($latestJobs as $lj): ?>
                <div class="col-md-4">
                    <a href="/jobs/<?= (int)$lj['id'] ?>" class="latest-job-card">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="latest-job-logo" style="<?= ui_avatar_style($lj['company_name'] ?? '') ?>">
                                <?= htmlspecialchars(ui_initials($lj['company_name'] ?? '')) ?>
                            </div>
                            <div class="min-w-0">
                                <div class="fw-bold text-dark text-truncate"><?= htmlspecialchars($lj['title']) ?></div>
                                <div class="small text-muted text-truncate"><?= htmlspecialchars($lj['company_name'] ?? '') ?></div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge <?= ui_employment_badge_class($lj['employment_type'] ?? null) ?>"><?= htmlspecialchars($lj['employment_type'] ?? 'Tam Zamanlı') ?></span>
                            <span class="badge bg-light text-secondary border"><?= ui_workplace_icon($lj['workplace_type'] ?? null) ?> <?= htmlspecialchars($lj['workplace_type'] ?? 'Hibrit') ?></span>
                            <?php if (ui_is_new($lj['created_at'] ?? null)): ?>
                                <span class="badge bg-danger-subtle text-danger">Yeni</span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted">📍 <?= htmlspecialchars($lj['location'] ?? 'İstanbul') ?></span>
                            <?php if (!empty($lj['salary_min'])): ?>
                                <span class="fw-semibold text-success"><?= htmlspecialchars(ui_money($lj['salary_min'], $lj['salary_currency'] ?? 'TRY')) ?>+</span>
                            <?php endif; ?>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- 4. TEMEL SİSTEM ÖZELLİKLERİ (FEATURES) -->
    <section class="container py-5 mt-3">
        <div class="text-center mb-5">
            <h6 class="text-primary fw-bold text-uppercase tracking-wider">Platform Modülleri</h6>
            <h2 class="fw-bold">Alumni Tracking Sistemi Neler Sunar?</h2>
            <p class="text-muted">MVC mimarisi ve ilişkisel veritabanı altyapısıyla geliştirilen temel işlevler</p>
        </div>

        <div class="row g-4">
            <!-- Kart 1: Mezun Veritabanı -->
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon bg-primary-subtle text-primary">
                        👥
                    </div>
                    <h5 class="fw-bold mb-2">Mezun Portföyü & Ağ</h5>
                    <p class="text-muted small mb-4">
                        İstanbul Üniversitesi mezunlarının çalıştığı şirketler, departmanlar, unvanlar ve mezuniyet yıllarına göre tam listesi ve profil detayları.
                    </p>
                    <a href="/users" class="btn btn-sm btn-outline-primary fw-semibold">Mezunlar Sayfası ➔</a>
                </div>
            </div>

            <!-- Kart 2: Kariyer & İlanlar -->
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon bg-success-subtle text-success">
                        💼
                    </div>
                    <h5 class="fw-bold mb-2">İş & Staj İlanları</h5>
                    <p class="text-muted small mb-4">
                        Mezunların ve şirketlerin açtığı hibrit, uzaktan veya ofisten stajyer ve uzman pozisyonları. Maaş aralığı ve deneyim filtreleme.
                    </p>
                    <a href="/jobs" class="btn btn-sm btn-outline-success fw-semibold">İlanları İncele ➔</a>
                </div>
            </div>

            <!-- Kart 3: REST API & Güvenlik -->
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon bg-info-subtle text-info">
                        🛡️
                    </div>
                    <h5 class="fw-bold mb-2">Hata Bekçileri & API</h5>
                    <p class="text-muted small mb-4">
                        Swagger UI ile tam senkronize OpenAPI 3.0 dokümantasyonu, Logger Middleware, 404 Guardian ve 5xx Guardian koruma kalkanları.
                    </p>
                    <a href="/api/swagger" class="btn btn-sm btn-outline-info fw-semibold" target="_blank">Swagger Dokümanı ↗</a>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. GELİŞTİRİCİ & SİSTEM KONSOLU (DEVELOPER DRAWER) -->
    <!-- Hafta 13: Canlıda (APP_ENV=production) yalnızca admin'e gösterilir -->
    <?php if (!empty($showDevConsole)): ?>
    <section class="container pb-5">
        <div class="dev-console shadow-sm">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold mb-1">🛠️ Geliştirici & Mimari Kontrol Paneli</h5>
                    <small class="text-muted">Saf PHP 8.3 Nesne Yönelimli MVC Omurgası ve Canlı Uç Noktalar</small>
                </div>
                <div class="d-flex gap-2">
                    <a href="/api/health" class="btn btn-sm btn-outline-success" target="_blank">Sağlık Kontrolü (200 OK)</a>
                    <a href="/api/migrations" class="btn btn-sm btn-outline-primary" target="_blank">Migrasyon Tablosu</a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle border mb-0">
                    <thead class="table-light">
                        <tr class="endpoint-row">
                            <th>Tür</th>
                            <th>Metod</th>
                            <th>Uç Nokta</th>
                            <th>İşlev & Denetleyici</th>
                            <th class="text-end">Test</th>
                        </tr>
                    </thead>
                    <tbody class="endpoint-row">
                        <tr>
                            <td><span class="badge bg-success">Web UI</span></td>
                            <td><span class="badge bg-success">GET</span></td>
                            <td><code>/users</code></td>
                            <td>Mezun listesi ve CRUD HTML arayüzü</td>
                            <td class="text-end"><a href="/users" class="btn btn-xs btn-outline-secondary py-0">Git</a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-success">Web UI</span></td>
                            <td><span class="badge bg-success">GET</span></td>
                            <td><code>/jobs</code></td>
                            <td>İş ve staj portalı arayüzü (Hafta 06)</td>
                            <td class="text-end"><a href="/jobs" class="btn btn-xs btn-outline-secondary py-0">Git</a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-primary">REST API</span></td>
                            <td><span class="badge bg-success">GET</span></td>
                            <td><code>/api/jobs</code></td>
                            <td>Doğrudan iş ilanları JSON servisi</td>
                            <td class="text-end"><a href="/api/jobs" class="btn btn-xs btn-outline-secondary py-0" target="_blank">JSON</a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-primary">REST API</span></td>
                            <td><span class="badge bg-info text-dark">NESTED</span></td>
                            <td><code>/api/jobs/1/applications</code></td>
                            <td>İlana gelen başvurular (Nested Route)</td>
                            <td class="text-end"><a href="/api/jobs/1/applications" class="btn btn-xs btn-outline-secondary py-0" target="_blank">JSON</a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-info text-dark">Hafta 09</span></td>
                            <td><span class="badge bg-success">GET / POST</span></td>
                            <td><code>/register</code></td>
                            <td><code>AuthController::showRegister() / register()</code> (Kayıt & RBAC)</td>
                            <td class="text-end"><a href="/register" class="btn btn-xs btn-outline-primary py-0">Kayıt Ol</a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-danger">Admin Panel</span></td>
                            <td><span class="badge bg-success">GET / POST</span></td>
                            <td><code>/admin</code></td>
                            <td><code>AdminController::index()</code> (Yönetici Paneli & Dinamik Menü)</td>
                            <td class="text-end"><a href="/admin" class="btn btn-xs btn-outline-danger py-0">Panel</a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-info text-dark">Hafta 09</span></td>
                            <td><span class="badge bg-success">GET</span></td>
                            <td><code>/dashboard</code></td>
                            <td><code>DashboardController::index()</code> (Kişisel Panel, <code>/my-jobs</code>, <code>/my-applications</code>)</td>
                            <td class="text-end"><a href="/dashboard" class="btn btn-xs btn-outline-primary py-0">Panelim</a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-info text-dark">Hafta 09</span></td>
                            <td><span class="badge bg-success">GET / POST</span></td>
                            <td><code>/login</code> & <code>/logout</code></td>
                            <td><code>AuthController::login() / logout()</code> (Oturum & RBAC)</td>
                            <td class="text-end"><a href="/login" class="btn btn-xs btn-outline-primary py-0">Giriş Yap</a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-info text-dark">Hafta 09</span></td>
                            <td><span class="badge bg-primary">POST API</span></td>
                            <td><code>/api/auth/login</code></td>
                            <td><code>AuthController::apiLogin()</code> & <code>/api/auth/me</code></td>
                            <td class="text-end"><a href="/api/swagger" class="btn btn-xs btn-outline-info py-0" target="_blank">Swagger</a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-info text-dark">Hafta 09</span></td>
                            <td><span class="badge bg-primary">POST API</span></td>
                            <td><code>/api/auth/register</code></td>
                            <td><code>AuthController::apiRegister()</code> (JSON Kayıt & Rol Koruması)</td>
                            <td class="text-end"><a href="/api/swagger" class="btn btn-xs btn-outline-info py-0" target="_blank">Swagger</a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-warning text-dark">Hafta 07</span></td>
                            <td><span class="badge bg-danger">404 Test</span></td>
                            <td><code>/gecersiz-rota</code></td>
                            <td>404 Guardian & Generic 404 Redirect Testi</td>
                            <td class="text-end"><a href="/gecersiz-rota" class="btn btn-xs btn-outline-danger py-0">Dene</a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-warning text-dark">Hafta 07</span></td>
                            <td><span class="badge bg-danger">500 Test</span></td>
                            <td><code>/api/test-500</code></td>
                            <td>5xx Guardian & logs/error.logs Testi</td>
                            <td class="text-end"><a href="/api/test-500" class="btn btn-xs btn-outline-danger py-0" target="_blank">Dene</a></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- 6. ALT BİLGİ (FOOTER) -->
    <?php include __DIR__ . '/partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include __DIR__ . '/partials/ui_motion.php'; ?>
</body>
</html>
