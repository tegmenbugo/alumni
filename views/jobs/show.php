<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(__field($job, 'title')) ?> <?= __('· İlan Detayı & Başvuru') ?></title>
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
        }
        .job-detail-header {
            background: var(--brand-hero);
            color: white;
            padding: 50px 0 70px;
            border-radius: 0 0 24px 24px;
        }
        .job-header-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; font-size: 0.88rem; }
        .job-header-company { font-weight: 600; color: rgba(255, 255, 255, 0.92); }
        .job-header-status { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; color: rgba(255, 255, 255, 0.6); }
        .job-header-status.is-open { color: var(--brand-gold); }
        .job-header-status.is-open::before { content: ""; display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: var(--brand-gold); margin-right: 6px; vertical-align: 1px; }
        .job-header-status.is-draft { color: #f3e6c4; }
        .card-custom {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--card-border);
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }
    </style>
</head>
<body>
    <?php
        include_once __DIR__ . '/../partials/ui_helpers.php';
        $showAuthUser   = \App\Middlewares\AuthMiddleware::user();
        $isExpiredJob   = \App\Models\JobPosting::isExpired($job);
        $isActiveJob    = ($job['status'] ?? 'active') === 'active' && !$isExpiredJob;
        $isOwnJob       = $showAuthUser && ((int)($job['posted_by_user_id'] ?? 0) === (int)$showAuthUser['id']);
        $roleCanApply   = $showAuthUser && \App\Middlewares\AuthMiddleware::canApplyJob($job, $showAuthUser);
        $myApplication  = $myApplication ?? null;
        $hasLiveApplication = $myApplication && ($myApplication['status'] ?? '') !== 'withdrawn';
        $canManage      = $canManage ?? false;
        $applicationCount = $applicationCount ?? count($applications ?? []);
        // Hafta 14 sadeleştirme: yeşil/sarı Bootstrap rozetleri yerine başlıkta küçük durum yazısı (açık ilanda altın nokta)
        $statusLabel = $isExpiredJob ? ['is-closed', __('Son Başvuru Tarihi Geçti')] : match ($job['status'] ?? 'active') {
            'active' => ['is-open', __('Başvuruya Açık')],
            'closed' => ['is-closed', __('Başvurulara Kapandı')],
            default  => ['is-draft', __('Taslak')],
        };
        $mobileCta = match (true) {
            $hasLiveApplication => '<i class="bi bi-envelope-check" aria-hidden="true"></i> ' . __('Başvuru Durumum'),
            $canManage          => '<i class="bi bi-inbox" aria-hidden="true"></i> ' . __('Başvuruları Gör'),
            default             => __('Başvuruya Git'),
        };
    ?>

    <!-- Dinamik Rol Tabanlı Üst Navbar -->
    <?php
        $navbarId = 'jobShowNav';
        $extraActions = '<a href="/jobs" class="btn btn-outline-secondary btn-sm">' . __('← Tüm İlanlar') . '</a>';
        include __DIR__ . '/../partials/navbar.php';
    ?>

    <!-- Header Bölümü -->
    <header class="job-detail-header photo-band" style="--band-photo: url('/assets/img/hero-suleymaniye-mobile.jpg'); --band-pos: center 45%;">
        <div class="container">
            <?php $crumbs = [[__('Ana Sayfa'), '/'], [__('Kariyer & İlanlar'), '/jobs'], [__field($job, 'title'), null]]; include __DIR__ . '/../partials/breadcrumb.php'; ?>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="flex-grow-1">
                    <div class="job-header-meta mb-2">
                        <span class="job-header-company"><?= ui_company_icon($job['company_name']) ?> <?= htmlspecialchars($job['company_name']) ?></span>
                        <span class="job-header-status <?= $statusLabel[0] ?>"><?= htmlspecialchars($statusLabel[1]) ?></span>
                    </div>
                    <h1 class="h2 fw-bold mb-1"><?= htmlspecialchars(__field($job, 'title')) ?></h1>
                    <p class="mb-0 opacity-75 small">
                        <i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars(__place($job['location'] ?? 'İstanbul')) ?> · 
                        <i class="bi bi-briefcase" aria-hidden="true"></i> <?= htmlspecialchars(__($job['employment_type'] ?? 'Tam Zamanlı')) ?> · 
                        <i class="bi bi-building" aria-hidden="true"></i> <?= htmlspecialchars(__($job['workplace_type'] ?? 'Hibrit')) ?>
                    </p>
                    <!-- Feedback 3d: Mobilde başvuru kartı sayfanın en altına düştüğü için kısayol -->
                    <a href="<?= $canManage ? '#applications-card' : '#apply-card' ?>" class="btn btn-light fw-semibold mt-3 w-100 d-lg-none">
                        <?= $mobileCta ?>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main id="main" class="container mb-5" style="margin-top: -35px; position: relative; z-index: 2;">
        <?php if (!empty($flash)): ?>
            <?php $flashIcon = '<i class="bi bi-' . (['success' => 'check-circle', 'info' => 'info-circle', 'warning' => 'exclamation-triangle', 'danger' => 'x-octagon'][$flash['type']] ?? 'info-circle') . '" aria-hidden="true"></i>'; ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show mb-4 shadow-sm" role="alert">
                <?= $flashIcon ?> <?= htmlspecialchars($flash['text']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Sol Kolon: İlan Detayları -->
            <div class="col-lg-7">
                <div class="card card-custom p-4 mb-4">
                    <h5 class="fw-bold mb-3 text-secondary"><?= __('Pozisyon Tanımı ve Sorumluluklar') ?></h5>
                    <p class="text-secondary lh-lg mb-4" style="white-space: pre-line;"><?= htmlspecialchars(trim(__field($job, 'description')) ?: __('Detaylı bir iş tanımı girilmedi.')) ?></p>

                    <?php if (trim(__field($job, 'requirements')) !== ''): ?>
                        <h5 class="fw-bold mb-3 text-secondary"><?= __('Aranan Nitelikler & Yetkinlikler') ?></h5>
                        <p class="text-secondary lh-lg mb-4" style="white-space: pre-line;"><?= htmlspecialchars(trim(__field($job, 'requirements'))) ?></p>
                    <?php endif; ?>

                    <div class="row g-3 p-3 bg-light rounded-3 border mt-2">
                        <div class="col-sm-6">
                            <small class="text-muted d-block"><?= __('Maaş Skalası') ?></small>
                            <strong class="text-salary">
                                <?php if (!empty($job['salary_min'])): ?>
                                    <?= htmlspecialchars(ui_money($job['salary_min'], $job['salary_currency'] ?? 'TRY')) ?>
                                    <?php if (!empty($job['salary_max']) && $job['salary_max'] != $job['salary_min']): ?>
                                        – <?= htmlspecialchars(ui_money($job['salary_max'], $job['salary_currency'] ?? 'TRY')) ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?= __('Belirtilmedi / Görüşmede') ?>

                                <?php endif; ?>
                            </strong>
                            <?php if (!empty($job['salary_converted'])): ?>
                                <?php $fx = $job['salary_converted']; ?>
                                <div class="mt-2 small">
                                    <?php foreach ($fx['conversions'] as $fxCode => $fxRange): ?>
                                        <div class="text-secondary">
                                            <i class="bi bi-currency-exchange" aria-hidden="true"></i> ≈ <?= htmlspecialchars(\App\Services\ExchangeRateService::format($fxRange['min'] ?? $fxRange['max'], $fxCode)) ?>
                                            <?php if ($fxRange['max'] !== null && $fxRange['max'] != $fxRange['min']): ?>
                                                – <?= htmlspecialchars(\App\Services\ExchangeRateService::format($fxRange['max'], $fxCode)) ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                        <?= __('ECB referans kurları') ?><?= !empty($fx['rate_date']) ? ' · ' . htmlspecialchars(date('d.m.Y', strtotime($fx['rate_date']))) : '' ?>
                                        · <a href="https://frankfurter.dev" target="_blank" rel="noopener" class="text-muted"><?= __('Frankfurter API') ?></a>
                                        <?= $fx['source'] === 'stale-cache' ? ' · <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> ' . __('servis geçici olarak erişilemiyor, son bilinen kur') : '' ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block"><?= __('İlan Referans No') ?></small>
                            <strong class="text-dark">#<?= htmlspecialchars((string)$job['id']) ?></strong>
                        </div>
                    </div>
                </div>

                <!-- İlana Yapılan Başvurular (Hafta 13 gizlilik: yalnızca ilan sahibi ve admin görür) -->
                <?php if ($canManage): ?>
                <div class="card card-custom p-4" id="applications-card">
                    <div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
                        <h5 class="fw-bold mb-0 text-secondary"><?= __('Gelen Başvurular (') ?><?= count($applications) ?>)
                        </h5>
                        <a href="/my-jobs" class="btn btn-outline-primary btn-sm"><?= __('Başvuruları Yönet →') ?></a>
                    </div>
                    <p class="small text-muted mb-3"><i class="bi bi-lock" aria-hidden="true"></i> <?= __('Bu listeyi yalnızca siz (ilan sahibi) ve sistem yöneticisi görebilir.') ?></p>

                    <?php if (!empty($applications)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($applications as $app): ?>
                                <?php [$appBadge, $appLabel] = ui_application_status($app['status'] ?? 'applied'); ?>
                                <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-start gap-3">
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark">
                                            <?= htmlspecialchars($app['applicant_name'] ?? 'Aday #' . $app['applicant_user_id']) ?>
                                        </div>
                                        <small class="text-muted text-break">
                                            <?= htmlspecialchars($app['applicant_email'] ?? '') ?> ·
                                            <?= htmlspecialchars(ui_datetime($app['applied_at'] ?? null)) ?>
                                        </small>
                                        <?php if (!empty($app['cover_letter'])): ?>
                                            <p class="small text-secondary mt-1 mb-0 fst-italic">
                                                "<?= htmlspecialchars($app['cover_letter']) ?>"
                                            </p>
                                        <?php endif; ?>
                                        <?php if (!empty($app['resume_url']) || !empty($app['portfolio_url'])): ?>
                                            <div class="small mt-1 d-flex gap-3">
                                                <?php if (!empty($app['resume_url'])): ?><a href="<?= htmlspecialchars($app['resume_url']) ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> <?= __('CV') ?></a><?php endif; ?>
                                                <?php if (!empty($app['portfolio_url'])): ?><a href="<?= htmlspecialchars($app['portfolio_url']) ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-laptop" aria-hidden="true"></i> <?= __('Portfolyo') ?></a><?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge <?= $appBadge ?> text-nowrap"><?= $appLabel ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small mb-0 py-3 text-center">
                            <?= __('Henüz bu ilana başvuru yapılmadı.') ?>

                        </p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sağ Kolon: Başvuru Kartı (duruma göre: giriş, başvuru formu, başvuru durumu, ilan sahibi) -->
            <div class="col-lg-5">
                <div class="card card-custom p-4 sticky-lg-top" style="top: 85px;" id="apply-card">

                    <?php if ($canManage && $isOwnJob): ?>
                        <h5 class="fw-bold mb-2"><?= __('Bu sizin ilanınız') ?></h5>
                        <p class="text-muted small mb-3">
                            <?= __('Kendi ilanınıza başvuru yapamazsınız. Bu ilana şu ana kadar') ?>

                            <strong><?= (int)$applicationCount ?></strong> <?= __('başvuru geldi.') ?>

                        </p>
                        <a href="/my-jobs" class="btn btn-primary w-100 fw-semibold"><i class="bi bi-inbox" aria-hidden="true"></i> <?= __('Başvuruları Yönet') ?></a>

                    <?php elseif ($hasLiveApplication): ?>
                        <?php [$myBadge, $myLabel] = ui_application_status($myApplication['status'] ?? 'applied'); ?>
                        <h5 class="fw-bold mb-2"><?= __('Bu ilana başvurdunuz') ?></h5>
                        <p class="text-muted small mb-3">
                            <?= __('{date} tarihinde başvurdunuz.', ['date' => ui_datetime($myApplication['applied_at'] ?? null)]) ?>

                        </p>
                        <div class="d-flex align-items-center justify-content-between p-3 bg-light border rounded-3 mb-3">
                            <span class="small text-muted"><?= __('Başvuru Durumu') ?></span>
                            <span class="badge <?= $myBadge ?> fs-6"><?= $myLabel ?></span>
                        </div>
                        <a href="/my-applications" class="btn btn-outline-primary w-100 fw-semibold"><i class="bi bi-envelope-check" aria-hidden="true"></i> <?= __('Başvurularım') ?></a>
                        <?php if (in_array($myApplication['status'] ?? 'applied', ['applied', 'reviewing', 'interview'], true)): ?>
                            <form action="/my-applications/<?= (int)$myApplication['id'] ?>/withdraw" method="POST" class="mt-2"
                                  data-confirm="<?= htmlspecialchars(__('Bu ilana yaptığınız başvuru geri çekilecek. İsterseniz daha sonra yeniden başvurabilirsiniz.')) ?>"
                                  data-confirm-ok="<?= htmlspecialchars(__('Evet, Geri Çek')) ?>">
                                <?= \App\Core\Security::csrfField() ?>
                                <input type="hidden" name="return_to" value="job">
                                <button type="submit" class="btn btn-link btn-sm text-danger w-100 text-decoration-none"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> <?= __('Başvuruyu Geri Çek') ?></button>
                            </form>
                        <?php endif; ?>

                    <?php elseif (!$showAuthUser): ?>
                        <h5 class="fw-bold mb-2"><?= __('Hemen Başvuru Yap') ?></h5>
                        <?php if ($isActiveJob): ?>
                            <p class="text-muted small mb-3"><?= __('İlana başvurmak için hesabınızla giriş yapın.') ?></p>
                            <a href="/login?from=/jobs/<?= (int)$job['id'] ?>" class="btn btn-primary w-100 fw-semibold py-2 mb-2">
                                <i class="bi bi-key" aria-hidden="true"></i> <?= __('Giriş Yap ve Başvur') ?>

                            </a>
                            <a href="/register" class="btn btn-outline-primary w-100 btn-sm fw-semibold">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i> <?= __('Hesabınız yoksa kayıt olun') ?>

                            </a>
                        <?php else: ?>
                            <p class="text-muted small mb-0"><?= __('Bu ilan artık başvuruya açık değil.') ?></p>
                        <?php endif; ?>

                    <?php elseif (!$roleCanApply): ?>
                        <h5 class="fw-bold mb-2"><?= __('Başvuru Bilgisi') ?></h5>
                        <p class="text-muted small mb-0">
                            <?= __('İlanlara başvuru yalnızca öğrenci ve mezun hesaplarına açıktır.') ?>

                            <strong><?= htmlspecialchars(ui_role_label($showAuthUser['role'] ?? '')) ?></strong> <?= __('hesabıyla başvuru yapılamaz.') ?>

                        </p>
                        <?php if ($canManage): ?>
                            <a href="#applications-card" class="btn btn-outline-primary w-100 fw-semibold mt-3"><i class="bi bi-inbox" aria-hidden="true"></i> <?= __('Gelen başvuruları gör') ?></a>
                        <?php endif; ?>

                    <?php elseif (!$isActiveJob): ?>
                        <h5 class="fw-bold mb-2"><?= __('Başvurular kapandı') ?></h5>
                        <p class="text-muted small mb-0"><?= $isExpiredJob
                            ? htmlspecialchars(__('Bu ilanın son başvuru tarihi ({date}) geçti.', ['date' => date('d.m.Y', strtotime($job['deadline']))]))
                            : __('Bu ilan artık başvuruya açık değil.') ?></p>

                    <?php else: ?>
                        <h5 class="fw-bold mb-2"><?= __('Hemen Başvuru Yap') ?></h5>
                        <p class="text-muted small mb-3">
                            <?= $myApplication ? __('Daha önce geri çektiğiniz başvurunuzu yeniden gönderebilirsiniz.') : __('Mezun profilinizle bu ilana başvurun.') ?>
                        </p>
                        <form action="/jobs/<?= (int)$job['id'] ?>/apply" method="POST" class="d-flex flex-column gap-3" data-single-submit><?= \App\Core\Security::csrfField() ?>
                            <div>
                                <label class="form-label fw-semibold small"><?= __('Başvuran Hesap') ?></label>
                                <input type="text" class="form-control bg-light" readonly
                                       value="<?= htmlspecialchars($showAuthUser['name'] . ' · ' . ui_role_label($showAuthUser['role'] ?? '')) ?>">
                            </div>
                            <div>
                                <label class="form-label fw-semibold small" for="cover_letter"><?= __('Ön Yazı / Motivasyon') ?></label>
                                <textarea name="cover_letter" id="cover_letter" class="form-control" rows="3" maxlength="2000" placeholder="<?= __('Neden bu rol için uygunsunuz?') ?>"></textarea>
                            </div>
                            <div>
                                <label class="form-label fw-semibold small" for="resume_url"><?= __('CV / Özgeçmiş Linki (PDF/Drive)') ?></label>
                                <input type="url" name="resume_url" id="resume_url" class="form-control" placeholder="<?= __('https://drive.google.com/...') ?>">
                            </div>
                            <div>
                                <label class="form-label fw-semibold small" for="portfolio_url"><?= __('Portfolyo / GitHub Linki') ?></label>
                                <input type="url" name="portfolio_url" id="portfolio_url" class="form-control" placeholder="<?= __('https://github.com/...') ?>">
                            </div>
                            <button type="submit" class="btn btn-primary fw-semibold py-2 mt-1" data-loading-text="<?= __('Başvurunuz gönderiliyor...') ?>">
                                <i class="bi bi-inbox" aria-hidden="true"></i> <?= __('Başvurumu Gönder') ?>

                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include __DIR__ . '/../partials/ui_motion.php'; ?>
</body>
</html>
