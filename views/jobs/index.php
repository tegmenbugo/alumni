<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Kariyer & İlanlar · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
        }
        .page-header {
            background: var(--brand-hero);
            color: #ffffff;
            padding: 45px 0 55px;
            border-radius: 0 0 24px 24px;
            margin-bottom: -30px;
        }
        .card-custom {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--card-border);
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            transition: all 0.2s ease;
        }
        .job-card {
            position: relative; /* stretched-link tıklama alanı kartla sınırlı kalsın */
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--card-border);
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            transition: all 0.25s ease;
        }
        .job-card:hover {
            transform: translateY(-4px);
            border-color: #93c5fd;
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.08);
        }
        .quick-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 6px 14px;
            border-radius: 999px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
            transition: background .15s ease, border-color .15s ease, color .15s ease;
        }
        .quick-chip:hover { border-color: #93c5fd; background: #eff6ff; color: #1e3a8a; }
        .quick-chip.active { background: #1e3a8a; border-color: #1e3a8a; color: #ffffff; }
        @media (max-width: 575.98px) {
            .quick-chips { flex-wrap: nowrap !important; overflow-x: auto; padding-bottom: 4px; scrollbar-width: none; }
            .quick-chip { white-space: nowrap; }
        }
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.6em;
        }
        .job-card .stretched-title:hover { color: #1e3a8a !important; }
        /* Kartın tamamı ilana gider (stretched-link); buton üstte kalır ki hover durumu görünsün */
        .job-card { cursor: pointer; }
        .job-card .btn { position: relative; z-index: 2; }
        .job-card:hover .stretched-title { color: #1e3a8a !important; }
    </style>
</head>
<body>

    <!-- Dinamik Rol Tabanlı Üst Navbar -->
    <?php
        $navbarId = 'jobsNav';
        $extraActions = ''; // "İlan Yayınla" butonu artık navbar'da (tüm sayfalarda) gösteriliyor
        include __DIR__ . '/../partials/navbar.php';
    ?>

    <!-- Sayfa Başlığı -->
    <header class="page-header photo-band" style="--band-photo: url('/assets/img/hero-suleymaniye-mobile.jpg'); --band-pos: center 45%;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-white bg-opacity-25 text-white mb-2 px-3 py-1 rounded-pill">
                        <i class="bi bi-briefcase" aria-hidden="true"></i> <?= __('İstanbul Üniversitesi Mezun Kariyer Merkezi') ?>

                    </span>
                    <h1 class="h2 fw-bold mb-1"><?= __('İş & Staj İlanları Portalı') ?></h1>
                    <p class="mb-0 opacity-75 small"><?= __('Mezunlarımızın ve partner teknoloji şirketlerinin güncel kariyer fırsatları.') ?></p>
                </div>
                <?php $heroUser = \App\Middlewares\AuthMiddleware::user(); ?>
                <?php if ($heroUser === null): ?>
                    <!-- Ziyaretçi: ilan yayınlamak için giriş -->
                    <div>
                        <a href="/login?from=%2Fjobs%3Fnew%3D1" class="btn btn-light fw-bold text-primary px-4 py-2 shadow-sm"><?= __('+ İlan Yayınla') ?></a>
                    </div>
                <?php elseif (\App\Middlewares\AuthMiddleware::canPostJob($heroUser)): ?>
                    <div>
                        <button class="btn btn-light fw-bold text-primary px-4 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#newJobModal">
                            <?= __('+ Yeni İlan Oluştur') ?>

                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main id="main" class="container mb-5" style="position: relative; z-index: 2;">
        <?php
            $jobsAuthUser = \App\Middlewares\AuthMiddleware::user();
            $canPostJob = \App\Middlewares\AuthMiddleware::canPostJob($jobsAuthUser);
        ?>

        <!-- AuthMiddleware Rol & Yetki Bilgilendirme Şeridi -->
        <?php if (!$jobsAuthUser): ?>
            <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 shadow-sm rounded-3">
                <div class="small">
                    <i class="bi bi-unlock" aria-hidden="true"></i> <strong><?= __('Henüz giriş yapmadınız.') ?></strong> <?= __('İş ilanlarına başvurmak veya yeni ilan açmak için giriş yapın.') ?>

                </div>
                <a href="/login?from=/jobs" class="btn btn-sm btn-primary fw-semibold"><i class="bi bi-key" aria-hidden="true"></i> <?= __('Giriş Yap') ?></a>
            </div>
        <?php elseif (($jobsAuthUser['role'] ?? '') === 'student'): ?>
            <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 shadow-sm rounded-3">
                <div class="small">
                    <i class="bi bi-book" aria-hidden="true"></i> <strong><?= htmlspecialchars($jobsAuthUser['name']) ?></strong> · <?= __('Öğrenci hesabıyla giriş yaptınız. Öğrenciler ilanlara başvurabilir; ancak') ?> <strong><?= __('yeni iş ilanı yayınlayamazlar') ?></strong>.
                </div>
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning"><?= __('Salt Başvuru Yetkisi') ?></span>
            </div>
        <?php endif; ?>

        <!-- Bildirim Mesajı -->
        <?php if (!empty($message)): ?>
            <?php $messageIsError = !empty($errors); ?>
            <div class="alert alert-<?= $messageIsError ? 'danger' : 'success' ?> alert-dismissible fade show d-flex align-items-center mb-4 shadow-sm" role="alert">
                <span class="fs-4 me-2"><i class="bi bi-<?= $messageIsError ? 'exclamation-triangle' : 'stars' ?>" aria-hidden="true"></i></span>
                <div class="flex-grow-1">
                    <?= htmlspecialchars($message) ?>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>

        <!-- Arama ve Filtreleme Kartı -->
        <div class="card card-custom p-3 mb-4">
            <form action="/jobs" method="GET" class="row g-2 align-items-center">
                <?php if (in_array($_GET['sort'] ?? '', ['deadline', 'salary'], true)): ?>
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($_GET['sort']) ?>">
                <?php endif; ?>
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="text" name="q" class="form-control border-start-0" aria-label="<?= __('İlan ara') ?>" 
                               placeholder="<?= __('Pozisyon, şirket veya anahtar kelime...') ?>" 
                               value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="type" class="form-select" aria-label="<?= __('Çalışma Şekli') ?>">
                        <option value=""><?= __('Tüm Çalışma Şekilleri') ?></option>
                        <option value="Tam Zamanlı" <?= (($_GET['type'] ?? '') === 'Tam Zamanlı') ? 'selected' : '' ?>><?= __('Tam Zamanlı') ?></option>
                        <option value="Yarı Zamanlı" <?= (($_GET['type'] ?? '') === 'Yarı Zamanlı') ? 'selected' : '' ?>><?= __('Yarı Zamanlı') ?></option>
                        <option value="Staj" <?= (($_GET['type'] ?? '') === 'Staj') ? 'selected' : '' ?>><?= __('Staj') ?></option>
                        <option value="Freelance" <?= (($_GET['type'] ?? '') === 'Freelance') ? 'selected' : '' ?>><?= __('Freelance') ?></option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="workplace" class="form-select" aria-label="<?= __('Çalışma Ortamı') ?>">
                        <option value=""><?= __('Tüm Ortamlar') ?></option>
                        <option value="Hibrit" <?= (($_GET['workplace'] ?? '') === 'Hibrit') ? 'selected' : '' ?>><?= __('Hibrit') ?></option>
                        <option value="Uzaktan / Remote" <?= (($_GET['workplace'] ?? '') === 'Uzaktan / Remote') ? 'selected' : '' ?>><?= __('Uzaktan') ?></option>
                        <option value="Ofisten" <?= (($_GET['workplace'] ?? '') === 'Ofisten') ? 'selected' : '' ?>><?= __('Ofisten') ?></option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold"><?= __('Filtrele') ?></button>
                </div>
            </form>

            <!-- Feedback 3b: Tek tıkla hızlı filtre etiketleri (aynı etikete tekrar tıklamak filtreyi kaldırır) -->
            <?php
                $chipBase = array_filter([
                    'q'         => $_GET['q'] ?? '',
                    'type'      => $_GET['type'] ?? '',
                    'workplace' => $_GET['workplace'] ?? '',
                ], static fn ($v) => $v !== '');
                $quickChips = [
                    ['type', 'Staj', '<i class="bi bi-mortarboard" aria-hidden="true"></i> ' . __('Staj')],
                    ['type', 'Tam Zamanlı', '<i class="bi bi-briefcase" aria-hidden="true"></i> ' . __('Tam Zamanlı')],
                    ['type', 'Yarı Zamanlı', '<i class="bi bi-stopwatch" aria-hidden="true"></i> ' . __('Yarı Zamanlı')],
                    ['workplace', 'Uzaktan / Remote', '<i class="bi bi-globe2" aria-hidden="true"></i> ' . __('Uzaktan')],
                    ['workplace', 'Hibrit', '<i class="bi bi-shuffle" aria-hidden="true"></i> ' . __('Hibrit')],
                    ['workplace', 'Ofisten', '<i class="bi bi-building" aria-hidden="true"></i> ' . __('Ofisten')],
                ];
                $jobsSort = in_array($_GET['sort'] ?? '', ['deadline', 'salary'], true) ? $_GET['sort'] : '';
                $chipUrl = static function (array $params) use ($jobsSort): string {
                    if ($jobsSort !== '') {
                        $params['sort'] = $jobsSort; // sıralama bir filtre sayılmaz ama etiketlerde korunur
                    }
                    return '/jobs' . ($params ? '?' . http_build_query($params) : '');
                };
            ?>
            <div class="d-flex flex-wrap gap-2 mt-3 quick-chips" aria-label="<?= __('Hızlı filtreler') ?>">
                <a href="<?= htmlspecialchars($chipUrl(array_intersect_key($chipBase, ['q' => 1]))) ?>"
                   class="quick-chip <?= empty($chipBase['type']) && empty($chipBase['workplace']) ? 'active' : '' ?>"><?= __('Tümü') ?></a>
                <?php foreach ($quickChips as [$chipKey, $chipValue, $chipLabel]): ?>
                    <?php
                        $isActiveChip = ($chipBase[$chipKey] ?? '') === $chipValue;
                        $chipParams = $chipBase;
                        if ($isActiveChip) {
                            unset($chipParams[$chipKey]);
                        } else {
                            $chipParams[$chipKey] = $chipValue;
                        }
                    ?>
                    <a href="<?= htmlspecialchars($chipUrl($chipParams)) ?>"
                       class="quick-chip <?= $isActiveChip ? 'active' : '' ?>"
                       <?= $isActiveChip ? 'aria-current="true" title="' . __('Filtreyi kaldır') . '"' : '' ?>>
                        <?= $chipLabel ?><?= $isActiveChip ? ' <span aria-hidden="true">×</span>' : '' ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php $jobsResultCount = (int)($resultCount ?? count($jobs)); $jobsActiveFilters = count($chipBase); ?>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-3 border-top">
                <span class="small text-muted">
                    <strong class="text-dark"><?= $jobsResultCount ?></strong> <?= __('ilan listeleniyor') ?><?php if ($jobsActiveFilters): ?> · <?= __('{count} filtre aktif', ['count' => $jobsActiveFilters]) ?><?php endif; ?>
                </span>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <!-- Hafta 14: sıralama (filtreler korunur; maaş sıralaması para birimlerini TL karşılığına çevirerek yapılır) -->
                    <form action="/jobs" method="GET" class="d-flex align-items-center gap-2" id="jobsSortForm">
                        <?php foreach ($chipBase as $sortKeep => $sortVal): ?>
                            <input type="hidden" name="<?= htmlspecialchars($sortKeep) ?>" value="<?= htmlspecialchars($sortVal) ?>">
                        <?php endforeach; ?>
                        <label for="jobsSort" class="small text-muted text-nowrap mb-0"><?= __('Sırala:') ?></label>
                        <select name="sort" id="jobsSort" class="form-select form-select-sm" style="width: auto;">
                            <option value=""><?= __('En yeni') ?></option>
                            <option value="deadline"<?= $jobsSort === 'deadline' ? ' selected' : '' ?>><?= __('Son başvuru tarihi yaklaşan') ?></option>
                            <option value="salary"<?= $jobsSort === 'salary' ? ' selected' : '' ?>><?= __('En yüksek maaş') ?></option>
                        </select>
                        <noscript><button type="submit" class="btn btn-sm btn-outline-primary"><?= __('Uygula') ?></button></noscript>
                    </form>
                    <?php if ($jobsActiveFilters): ?>
                        <a href="/jobs" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg" aria-hidden="true"></i> <?= __('Tümünü Temizle') ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php include_once __DIR__ . '/../partials/ui_helpers.php'; ?>
        <!-- İlan Kartları Grid -->
        <div class="row g-4">
            <?php if (!empty($jobs)): ?>
                <?php foreach ($jobs as $job): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="job-card p-4 h-100 d-flex flex-column justify-content-between">
                            <?php $jobDeadline = ui_deadline($job['deadline'] ?? null); ?>
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <?= ui_company_mark($job['company_name'], 'company-logo') ?>
                                        <span class="small fw-semibold text-secondary text-truncate"><?= htmlspecialchars($job['company_name']) ?></span>
                                    </div>
                                    <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                                        <span class="badge <?= ui_employment_badge_class($job['employment_type'] ?? 'Tam Zamanlı') ?>">
                                            <?= htmlspecialchars(__($job['employment_type'] ?? 'Tam Zamanlı')) ?>
                                        </span>
                                        <?php if (ui_is_new($job['created_at'] ?? null)): ?>
                                            <span class="badge badge-new"><i class="bi bi-stars" aria-hidden="true"></i> <?= __('Yeni') ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <h5 class="fw-bold mb-2">
                                    <a href="/jobs/<?= $job['id'] ?>" class="text-decoration-none text-dark stretched-title stretched-link">
                                        <?= htmlspecialchars(__field($job, 'title')) ?>
                                    </a>
                                </h5>
                                <p class="text-muted small mb-2">
                                    <i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars(__place($job['location'] ?? 'İstanbul, Türkiye')) ?>
                                    · <?= ui_workplace_icon($job['workplace_type'] ?? 'Hibrit') ?> <?= htmlspecialchars(__($job['workplace_type'] ?? 'Hibrit')) ?>
                                </p>
                                <p class="text-secondary small mb-3 line-clamp-2">
                                    <?= htmlspecialchars(__field($job, 'description') ?: __('Detaylı ilan açıklaması için tıklayın.')) ?>
                                </p>
                            </div>

                            <div class="pt-3 border-top mt-auto">
                                <?php if (!empty($job['salary_min'])): ?>
                                    <div class="small mb-2">
                                        <span class="text-muted"><i class="bi bi-cash-coin" aria-hidden="true"></i> <?= __('Maaş:') ?></span>
                                        <strong class="text-success">
                                            <?= ui_money($job['salary_min'], $job['salary_currency'] ?? 'TRY') ?>
                                            <?php if (!empty($job['salary_max']) && $job['salary_max'] != $job['salary_min']): ?>
                                                – <?= ui_money($job['salary_max'], $job['salary_currency'] ?? 'TRY') ?>
                                            <?php endif; ?>
                                        </strong>
                                        <?php if (!empty($job['salary_converted'])): ?>
                                            <?php
                                                $fxParts = [];
                                                foreach ($job['salary_converted']['conversions'] as $fxCode => $fxRange) {
                                                    $fxParts[] = \App\Services\ExchangeRateService::format($fxRange['min'] ?? $fxRange['max'], $fxCode)
                                                        . ($fxRange['max'] !== null && $fxRange['max'] != $fxRange['min'] ? '–' . \App\Services\ExchangeRateService::format($fxRange['max'], $fxCode) : '');
                                                }
                                            ?>
                                            <div class="text-muted" style="font-size: 0.75rem;" title="<?= htmlspecialchars(__('ECB kurları ({date}) · Frankfurter API', ['date' => $job['salary_converted']['rate_date'] ?? ''])) ?>">
                                                <i class="bi bi-currency-exchange" aria-hidden="true"></i> ≈ <?= htmlspecialchars(implode(' · ', $fxParts)) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="d-flex justify-content-between align-items-center">
                                    <?php if ($jobDeadline): ?>
                                        <small class="<?= $jobDeadline['urgent'] ? 'text-danger fw-semibold' : 'text-muted' ?>"><i class="bi bi-hourglass-split" aria-hidden="true"></i> <?= htmlspecialchars($jobDeadline['label']) ?></small>
                                    <?php else: ?>
                                        <small class="text-muted">#<?= htmlspecialchars((string)$job['id']) ?></small>
                                    <?php endif; ?>
                                    <a href="/jobs/<?= $job['id'] ?>" class="btn btn-sm btn-outline-primary fw-semibold">
                                        <?= __('İlan Detayı & Başvur →') ?>

                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="card card-custom p-5 text-center text-muted">
                        <div class="fs-1 mb-2"><i class="bi bi-briefcase" aria-hidden="true"></i></div>
                        <h5><?= __('Henüz bu kriterlere uygun ilan bulunmuyor.') ?></h5>
                        <p class="small mb-3"><?= __('Filtreleri temizleyebilir veya yeni bir iş ilanı yayınlayabilirsiniz.') ?></p>
                        <a href="/jobs" class="btn btn-sm btn-outline-secondary"><?= __('Tüm İlanları Göster') ?></a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php include __DIR__ . '/../partials/pagination.php'; ?>
    </main>

    <!-- Yeni İlan Modalı (DESIGN.md Kuralları & 120 Karakter Kontrolü) -->
    <div class="modal fade" id="newJobModal" tabindex="-1" aria-labelledby="newJobModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form action="/jobs" method="POST"><?= \App\Core\Security::csrfField() ?>
                    <div class="modal-header bg-primary text-white rounded-top-4">
                        <h5 class="modal-title fw-bold" id="newJobModalLabel"><i class="bi bi-briefcase" aria-hidden="true"></i> <?= __('Yeni Kariyer / Staj İlanı Yayınla') ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= __('Kapat') ?>"></button>
                    </div>
                    <div class="modal-body p-4 row g-3">
                        <?php if (!$jobsAuthUser): ?>
                            <div class="col-12">
                                <div class="alert alert-warning mb-0 small">
                                    <i class="bi bi-key" aria-hidden="true"></i> <?= __('Şu an giriş yapmadınız. Formu gönderdiğinizde önce giriş sayfasına yönlendirileceksiniz.') ?>

                                </div>
                            </div>
                        <?php elseif (!$canPostJob): ?>
                            <div class="col-12">
                                <div class="alert alert-danger mb-0 small">
                                    <i class="bi bi-slash-circle" aria-hidden="true"></i> <?= __('Öğrenci hesapları ilan yayınlayamaz; bu formu gönderirseniz işlem engellenir.') ?>

                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="col-md-6">
                            <label for="new-job-title" class="form-label fw-semibold small"><?= __('Pozisyon Başlığı * (Maks 120 Karakter)') ?></label>
                            <input id="new-job-title" type="text" name="title" class="form-control" placeholder="<?= __('Örn: Junior Backend Developer') ?>" maxlength="120" required>
                        </div>
                        <div class="col-md-6">
                            <label for="new-job-company-name" class="form-label fw-semibold small"><?= __('Şirket Adı * (Maks 120 Karakter)') ?></label>
                            <input id="new-job-company-name" type="text" name="company_name" class="form-control" placeholder="<?= __('Örn: Trendyol') ?>" maxlength="120" required>
                        </div>
                        <div class="col-md-6">
                            <label for="new-job-field368" class="form-label fw-semibold small"><?= __('Yayınlayan Hesap (Oturum)') ?></label>
                            <input id="new-job-field368" type="text" class="form-control bg-light" readonly
                                   value="<?= $jobsAuthUser ? htmlspecialchars($jobsAuthUser['name'] . ' (' . ui_role_label($jobsAuthUser['role'] ?? null) . ')') : __('Giriş yapılmadı') ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="new-job-employment-type" class="form-label fw-semibold small"><?= __('Çalışma Şekli') ?></label>
                            <select id="new-job-employment-type" name="employment_type" class="form-select">
                                <option value="Tam Zamanlı"><?= __('Tam Zamanlı') ?></option>
                                <option value="Yarı Zamanlı"><?= __('Yarı Zamanlı') ?></option>
                                <option value="Staj"><?= __('Staj') ?></option>
                                <option value="Freelance"><?= __('Freelance') ?></option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="new-job-workplace-type" class="form-label fw-semibold small"><?= __('Ortam Modeli') ?></label>
                            <select id="new-job-workplace-type" name="workplace_type" class="form-select">
                                <option value="Hibrit"><?= __('Hibrit') ?></option>
                                <option value="Uzaktan / Remote"><?= __('Uzaktan') ?></option>
                                <option value="Ofisten"><?= __('Ofisten') ?></option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="new-job-location" class="form-label fw-semibold small"><?= __('Şehir / Lokasyon (Opsiyonel)') ?></label>
                            <input id="new-job-location" type="text" name="location" class="form-control" placeholder="<?= __('Örn: İstanbul, Türkiye') ?>" maxlength="100">
                        </div>
                        <div class="col-md-3">
                            <label for="new-job-salary-min" class="form-label fw-semibold small"><?= __('Min Maaş (Opsiyonel)') ?></label>
                            <input id="new-job-salary-min" type="number" name="salary_min" class="form-control" placeholder="45000" min="0">
                        </div>
                        <div class="col-md-3">
                            <label for="new-job-salary-max" class="form-label fw-semibold small"><?= __('Max Maaş (Opsiyonel)') ?></label>
                            <input id="new-job-salary-max" type="number" name="salary_max" class="form-control" placeholder="65000" min="0">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold small" for="salary_currency"><?= __('Para Birimi') ?></label>
                            <select name="salary_currency" id="salary_currency" class="form-select">
                                <option value="TRY" selected><?= __('₺ TRY') ?></option>
                                <option value="USD"><?= __('$ USD') ?></option>
                                <option value="EUR"><?= __('€ EUR') ?></option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-text mt-0"><i class="bi bi-currency-exchange" aria-hidden="true"></i> <?= __('Maaş girildiğinde ilan kartlarında diğer para birimlerindeki karşılığı ECB güncel kurlarıyla otomatik gösterilir.') ?></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="newJobDeadline"><?= __('Son Başvuru Tarihi (Opsiyonel)') ?></label>
                            <input type="date" name="deadline" id="newJobDeadline" class="form-control" min="<?= date('Y-m-d') ?>">
                            <div class="form-text"><?= __('İlan kartında "X gün kaldı" olarak gösterilir.') ?></div>
                        </div>
                        <div class="col-12">
                            <label for="new-job-description" class="form-label fw-semibold small"><?= __('İş Tanımı & Sorumluluklar (Opsiyonel)') ?></label>
                            <textarea id="new-job-description" name="description" class="form-control" rows="3" placeholder="<?= __('Pozisyon detayları...') ?>"></textarea>
                        </div>
                        <div class="col-12">
                            <label for="new-job-requirements" class="form-label fw-semibold small"><?= __('Aranan Nitelikler & Yetkinlikler (Opsiyonel)') ?></label>
                            <textarea id="new-job-requirements" name="requirements" class="form-control" rows="2" placeholder="<?= __('PHP, Docker, SQL bilgisi...') ?>"></textarea>
                        </div>
                        <!-- Hafta 14: İsteğe bağlı İngilizce sürüm (İngilizce arayüzde bu metinler gösterilir) -->
                        <div class="col-12">
                            <details class="border rounded-3 p-3 bg-light">
                                <summary class="fw-semibold small"><?= __('İngilizce sürüm (isteğe bağlı)') ?></summary>
                                <p class="small text-muted mt-2 mb-3"><?= __('Doldurursanız sitenin İngilizce görünümünde ilanınız bu metinlerle gösterilir. Boş bırakılan alanlarda Türkçe metin kullanılır.') ?></p>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label fw-semibold small" for="title_en"><?= __('İngilizce Pozisyon Başlığı') ?></label>
                                        <input type="text" name="title_en" id="title_en" class="form-control" maxlength="120" placeholder="e.g. Junior Backend Developer">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold small" for="description_en"><?= __('İngilizce İş Tanımı') ?></label>
                                        <textarea name="description_en" id="description_en" class="form-control" rows="3" placeholder="Job description..."></textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold small" for="requirements_en"><?= __('İngilizce Aranan Nitelikler') ?></label>
                                        <textarea name="requirements_en" id="requirements_en" class="form-control" rows="2" placeholder="Requirements..."></textarea>
                                    </div>
                                </div>
                            </details>
                        </div>
                    </div>
                    <div class="modal-footer p-3 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal"><?= __('İptal') ?></button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold"><?= __('İlanı Yayınla') ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Ortak Footer -->
    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sıralama seçimi değişince form kendiliğinden gönderilir
        document.getElementById('jobsSort')?.addEventListener('change', (e) => e.target.form.submit());

        // Dinamik menüdeki 'İlan Yayınla (/jobs?new=1)' tıklandığında modalı aç
        document.addEventListener('DOMContentLoaded', () => {
            const params = new URLSearchParams(window.location.search);
            if (params.get('new') === '1') {
                const modalEl = document.getElementById('newJobModal');
                if (modalEl) {
                    new bootstrap.Modal(modalEl).show();
                }
                // Hafta 14 geri bildirim: sayfa yenilenince modal tekrar açılmasın diye ?new=1 adresten silinir
                params.delete('new');
                const query = params.toString();
                history.replaceState(null, '', window.location.pathname + (query ? '?' + query : '') + window.location.hash);
            }
        });
    </script>
    <?php include __DIR__ . '/../partials/ui_motion.php'; ?>
</body>
</html>
