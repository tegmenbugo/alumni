<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Hakkında · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-navy: #1e3a8a;
            --accent-blue: #1e3a8a;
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
            border-bottom: 1px solid var(--card-border);
        }
        .about-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid var(--card-border);
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
            padding: 40px;
        }
    </style>
</head>
<body>

    <!-- Dinamik Rol Tabanlı Üst Navbar -->
    <?php
        $navbarId = 'aboutNav';
        $extraActions = '';
        include __DIR__ . '/partials/navbar.php';
    ?>
    <div class="mb-4"></div>

    <main id="main" class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="about-card">
                    <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                        <span style="font-size: 2.5rem;"><i class="bi bi-bank" aria-hidden="true"></i></span>
                        <div>
                            <span class="badge bg-primary-subtle text-primary border px-3 py-1 rounded-pill mb-1">
                                <?= __('YBSB3001 Web Programming') ?>

                            </span>
                            <h1 class="h3 fw-bold mb-0 text-dark"><?= __('Proje Hakkında & Mimari Savunma') ?></h1>
                        </div>
                    </div>

                    <p class="lead text-secondary mb-4">
                        <strong><?= __('Mezun Takip Sistemi (Alumni Tracking System)') ?></strong><?= __(', İstanbul Üniversitesi İktisat Fakültesi Yönetim Bilişim Sistemleri Bölümü 2026-2027 Güz dönemi dönem projesi olarak geliştirilmiştir.') ?>

                    </p>

                    <!-- Bilgi Izgarası -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block"><?= __('Öğretim Üyesi') ?></small>
                                <strong class="text-dark"><?= __('Doç. Dr. Emre Akadal') ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block"><?= __('Geliştirici & Öğrenci') ?></small>
                                <strong class="text-primary"><?= __('Battal Buğra Karataş (@tegmenbugo)') ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block"><?= __('Mimari Model') ?></small>
                                <strong class="text-dark"><?= __('Saf (Native) PHP 8.3 OOP MVC') ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block"><?= __('Kalıcı Depolama') ?></small>
                                <strong class="text-success"><?= __('SQLite / MySQL (Volume Mount)') ?></strong>
                            </div>
                        </div>
                    </div>

                    <!-- Canlı Sözleşmeler -->
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-journal-text" aria-hidden="true"></i> <?= __('Proje Yaşayan Sözleşmeleri (Living Contracts):') ?></h5>
                    <div class="list-group mb-4">
                        <a href="https://github.com/tegmenbugo/alumni/blob/main/ddd.md" target="_blank" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center p-3">
                            <div>
                                <h6 class="mb-1 fw-bold text-primary"><i class="bi bi-database" aria-hidden="true"></i> <?= __('ddd.md — Data Design Documentation') ?></h6>
                                <small class="text-muted"><?= __('ERD diyagramı, DDL tabloları ve 1-N / N-M veri ilişkileri sözleşmesi.') ?></small>
                            </div>
                            <span>↗</span>
                        </a>
                        <a href="https://github.com/tegmenbugo/alumni/blob/main/brand.md" target="_blank" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center p-3">
                            <div>
                                <h6 class="mb-1 fw-bold text-primary"><i class="bi bi-palette" aria-hidden="true"></i> <?= __('brand.md — Marka Kimliği & Renk Paleti') ?></h6>
                                <small class="text-muted"><?= __('İstanbul Üniversitesi kurumsal kimliği ve görsel dil standartları.') ?></small>
                            </div>
                            <span>↗</span>
                        </a>
                        <a href="https://github.com/tegmenbugo/alumni/blob/main/DESIGN.md" target="_blank" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center p-3">
                            <div>
                                <h6 class="mb-1 fw-bold text-primary"><i class="bi bi-rulers" aria-hidden="true"></i> <?= __('DESIGN.md — VoltAgent Standardında AI Tasarım Sistemi') ?></h6>
                                <small class="text-muted"><?= __('Agent-readable CSS değişkenleri, tipografi ve bileşen spesifikasyonu.') ?></small>
                            </div>
                            <span>↗</span>
                        </a>
                    </div>

                    <div class="text-center pt-3 border-top">
                        <a href="/" class="btn btn-primary px-4 fw-semibold"><i class="bi bi-house" aria-hidden="true"></i> <?= __('Ana Sayfaya Dön') ?></a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include __DIR__ . '/partials/ui_motion.php'; ?>
</body>
</html>
