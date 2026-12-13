<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Kişisel Panelim · Alumni Tracking System') ?></title>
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
            color: #0f172a;
        }
        .navbar-custom {
            background: #ffffff;
            border-bottom: 1px solid var(--card-border);
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }
        .dash-header {
            background: var(--brand-hero);
            color: #ffffff;
            padding: 40px 0 60px;
            border-radius: 0 0 24px 24px;
            margin-bottom: -30px;
        }
        .card-custom {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--card-border);
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
        }
    </style>
</head>
<body>

    <?php $navbarId = 'dashNav'; include __DIR__ . '/../partials/navbar.php'; ?>

    <?php
        $role = $user['role'] ?? 'alumnus';
        $roleTitle = match ($role) {
            'admin'   => '<i class="bi bi-person-gear" aria-hidden="true"></i> ' . __('Sistem Yöneticisi Çalışma Alanı'),
            'faculty' => '<i class="bi bi-easel2" aria-hidden="true"></i> ' . __('Akademisyen Kariyer & İlan Alanı'),
            'alumnus' => '<i class="bi bi-mortarboard" aria-hidden="true"></i> ' . __('Mezun Kariyer & Ağ Alanı'),
            'student' => '<i class="bi bi-book" aria-hidden="true"></i> ' . __('Öğrenci Staj & Kariyer Alanı'),
            default   => '<i class="bi bi-person" aria-hidden="true"></i> ' . __('Kullanıcı Paneli'),
        };
    ?>

    <header class="dash-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-1 rounded-pill mb-2 text-wrap text-start lh-base">
                        <?= $roleTitle ?>
                    </span>
                    <h1 class="h2 fw-bold mb-1"><?= __('Hoş Geldiniz,') ?> <?= htmlspecialchars($user['name']) ?></h1>
                    <p class="mb-0 opacity-75 small">
                        <i class="bi bi-book" aria-hidden="true"></i> <?= htmlspecialchars($user['department'] ?? 'Yönetim Bilişim Sistemleri') ?> ·
                        <?= ui_company_icon($user['company'] ?? 'İstanbul Üniversitesi') ?> <?= htmlspecialchars($user['company'] ?? 'İstanbul Üniversitesi') ?>
                    </p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="/users/<?= (int)$user['id'] ?>/edit" class="btn btn-light btn-sm fw-semibold text-primary px-3">
                        <i class="bi bi-pencil" aria-hidden="true"></i> <?= __('Profilimi Düzenle') ?>

                    </a>
                    <?php if ($role === 'admin'): ?>
                        <a href="/admin" class="btn btn-danger btn-sm fw-semibold px-3">
                            <i class="bi bi-shield-check" aria-hidden="true"></i> <?= __('Admin Paneli') ?>

                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <main id="main" class="container pb-5" style="position: relative; z-index: 2;">
        <?php
            // Hafta 14 geri bildirim: eksik profil alanları için hatırlatma (ağ kalitesi)
            $missingProfile = [];
            $needsVerification = isset($emailVerified) && !$emailVerified;
            if (empty($profile['bio']))          { $missingProfile[] = __('biyografi'); }
            if (empty($profile['linkedin_url'])) { $missingProfile[] = __('LinkedIn'); }
            if (empty($profile['github_url']))   { $missingProfile[] = __('GitHub'); }
            if (empty($userSkills))              { $missingProfile[] = __('yetenekler'); }
        ?>
        <?php if ($needsVerification): ?>
            <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4 shadow-sm rounded-3" data-persist>
                <div class="small">
                    <i class="bi bi-envelope-exclamation" aria-hidden="true"></i>
                    <strong><?= __('E-posta adresinizi doğrulayın.') ?></strong>
                    <?= htmlspecialchars(__('{email} adresine gönderdiğimiz bağlantıya tıklayın.', ['email' => $user['email'] ?? ''])) ?>
                    <?php if (!empty($verificationRequired)): ?><?= __('Doğrulamadan ilan yayınlayamaz ve başvuru yapamazsınız.') ?><?php endif; ?>
                </div>
                <form action="/verify-email/resend" method="POST" class="mb-0">
                    <?= \App\Core\Security::csrfField() ?>
                    <button type="submit" class="btn btn-sm btn-outline-dark fw-semibold"><?= __('Bağlantıyı yeniden gönder') ?></button>
                </form>
            </div>
        <?php endif; ?>
        <?php if ($missingProfile): ?>
            <div class="alert alert-light border d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4 shadow-sm rounded-3">
                <div class="small">
                    <i class="bi bi-person-lines-fill text-primary" aria-hidden="true"></i>
                    <strong><?= __('Profilini tamamla:') ?></strong> <?= htmlspecialchars(__('Eksik alanlar: {fields}.', ['fields' => implode(', ', $missingProfile)])) ?>
                    <?= __('Tamamlanmış profiller mezun ağında daha çok görünür.') ?>
                </div>
                <a href="/users/<?= (int)$user['id'] ?>/edit" class="btn btn-sm btn-primary fw-semibold"><?= __('Profili Tamamla') ?></a>
            </div>
        <?php endif; ?>
        <!-- Rol Bazlı Hızlı İstatistikler -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card card-custom p-4 h-100">
                    <div class="small text-muted fw-semibold"><i class="bi bi-shield-lock" aria-hidden="true"></i> <?= __('Hesap & Rol Yetkiniz') ?></div>
                    <div class="h4 fw-bold mt-2 mb-1" style="color: var(--brand-ink);"><?= htmlspecialchars(ui_role_label($role)) ?></div>
                    <div class="small text-muted">
                        <?php if ($canPostJob && $canApplyJob): ?>
                            <i class="bi bi-check-circle" aria-hidden="true"></i> <?= __('İlan açabilir ve ilanlara başvurabilirsiniz.') ?>

                        <?php elseif ($canPostJob): ?>
                            <i class="bi bi-check-circle" aria-hidden="true"></i> <?= __('İlan yayınlayabilir ve aday başvurularını yönetebilirsiniz.') ?>

                        <?php elseif ($canApplyJob): ?>
                            <i class="bi bi-check-circle" aria-hidden="true"></i> <?= __('Aktif staj ve iş ilanlarına başvurabilirsiniz. (İlan açma kapalı)') ?>

                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($canPostJob): ?>
                <div class="col-md-4">
                    <div class="card card-custom p-4 h-100">
                        <div class="small text-muted fw-semibold"><i class="bi bi-clipboard" aria-hidden="true"></i> <?= __('Yayınladığım İlanlar') ?></div>
                        <div class="h4 fw-bold mt-2 mb-1" style="color: var(--brand-ink);"><?= count($myJobs) ?> <?= __('İlan ·') ?> <?= (int)$incomingCount ?> <?= __('Başvuru') ?></div>
                        <div class="mt-2">
                            <a href="/my-jobs" class="btn btn-sm btn-outline-primary fw-semibold"><?= __('İlanlarımı & Adayları Yönet →') ?></a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($canApplyJob): ?>
                <div class="col-md-4">
                    <div class="card card-custom p-4 h-100">
                        <div class="small text-muted fw-semibold"><i class="bi bi-inbox" aria-hidden="true"></i> <?= __('Başvurularım') ?></div>
                        <div class="h4 fw-bold mt-2 mb-1" style="color: var(--brand-ink);"><?= count($myApplications) ?> <?= __('Aktif Başvuru') ?></div>
                        <div class="mt-2">
                            <a href="/my-applications" class="btn btn-sm btn-outline-primary fw-semibold"><?= __('Başvuru Durumlarımı Gör →') ?></a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="col-md-4">
                <div class="card card-custom p-4 h-100">
                    <div class="small text-muted fw-semibold"><i class="bi bi-person" aria-hidden="true"></i> <?= __('Kişisel Profil Bilgisi') ?></div>
                    <div class="h5 fw-bold text-dark mt-2 mb-1"><?= htmlspecialchars($user['email'] ?? '—') ?></div>
                    <div class="small text-muted mb-2"><?= __('Mezuniyet / Dönem:') ?> <?= htmlspecialchars((string)($user['graduationYear'] ?? '—')) ?></div>
                    <a href="/users/<?= (int)$user['id'] ?>" class="btn btn-sm btn-outline-primary fw-semibold"><?= __('Profil Kartıma Git →') ?></a>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Sol Blok: Role Göre Kişisel Özet -->
            <div class="col-lg-7">
                <?php if ($canApplyJob): ?>
                    <div class="card card-custom p-4 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><i class="bi bi-inbox" aria-hidden="true"></i> <?= __('Son Başvurularım') ?></h5>
                            <a href="/my-applications" class="small text-decoration-none fw-semibold"><?= __('Tümünü Gör →') ?></a>
                        </div>
                        <?php if (!empty($myApplications)): ?>
                            <div class="list-group list-group-flush">
                                <?php foreach (array_slice($myApplications, 0, 5) as $app): ?>
                                    <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                        <div>
                                            <a href="/jobs/<?= (int)$app['job_posting_id'] ?>" class="fw-bold text-decoration-none text-dark">
                                                <?= htmlspecialchars(__field($app, 'job_title') ?: (__('İlan #') . $app['job_posting_id'])) ?>
                                            </a>
                                            <div class="small text-muted"><?= ui_company_icon($app['job_company'] ?? '') ?> <?= htmlspecialchars($app['job_company'] ?? '') ?></div>
                                        </div>
                                        <?php [$dashAppClass, $dashAppLabel] = ui_application_status($app['status'] ?? 'applied'); ?><span class="badge <?= $dashAppClass ?>"><?= htmlspecialchars($dashAppLabel) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted small mb-0"><?= __('Henüz bir ilana başvuru yapmadınız.') ?> <a href="/jobs"><?= __('İlanları keşfedin →') ?></a></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($canPostJob): ?>
                    <div class="card card-custom p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><i class="bi bi-clipboard" aria-hidden="true"></i> <?= __('Yayındaki İlanlarım') ?></h5>
                            <a href="/my-jobs" class="small text-decoration-none fw-semibold"><?= __('Tümünü Yönet →') ?></a>
                        </div>
                        <?php if (!empty($myJobs)): ?>
                            <div class="list-group list-group-flush">
                                <?php foreach (array_slice($myJobs, 0, 5) as $mj): ?>
                                    <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                        <div>
                                            <a href="/jobs/<?= (int)$mj['id'] ?>" class="fw-bold text-decoration-none text-dark">
                                                <?= htmlspecialchars(__field($mj, 'title')) ?>
                                            </a>
                                            <div class="small text-muted"><?= ui_company_icon($mj['company_name']) ?> <?= htmlspecialchars($mj['company_name']) ?> · <?= (int)$mj['applicant_count'] ?> <?= __('Başvuru') ?></div>
                                        </div>
                                        <?php [$dashJobClass, $dashJobLabel] = ui_job_status($mj['status'] ?? 'active'); ?><span class="badge <?= $dashJobClass ?>"><?= htmlspecialchars($dashJobLabel) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted small mb-0"><?= __('Henüz ilan yayınlamadınız.') ?> <a href="/jobs?new=1"><?= __('İlk ilanınızı yayınlayın →') ?></a></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sağ Blok: Güncel Açık İlanlar -->
            <div class="col-lg-5">
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0"><i class="bi bi-briefcase" aria-hidden="true"></i> <?= __('Güncel Kariyer Fırsatları') ?></h5>
                        <a href="/jobs" class="small text-decoration-none fw-semibold"><?= __('Portal →') ?></a>
                    </div>
                    <?php if (!empty($openJobs)): ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($openJobs as $oj): ?>
                                <div class="p-3 bg-light rounded-3 border">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <a href="/jobs/<?= (int)$oj['id'] ?>" class="fw-bold text-decoration-none text-dark">
                                            <?= htmlspecialchars(__field($oj, 'title')) ?>
                                        </a>
                                        <span class="badge <?= ui_employment_badge_class($oj['employment_type'] ?? null) ?>"><?= htmlspecialchars(__($oj['employment_type'] ?? 'Tam Zamanlı')) ?></span>
                                    </div>
                                    <div class="small text-muted mt-1">
                                        <?= ui_company_icon($oj['company_name']) ?> <?= htmlspecialchars($oj['company_name']) ?> · <i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars(__place($oj['location'] ?? 'İstanbul')) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small mb-0"><?= __('Şu an aktif ilan bulunmuyor.') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
