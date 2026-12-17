<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($user['name']) ?> <?= __('· Mezun Profili') ?></title>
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
        .profile-header {
            background: var(--brand-hero);
            color: white;
            padding: 50px 0 70px;
            border-radius: 0 0 24px 24px;
        }
        .profile-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid var(--card-border);
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
            margin-top: -50px;
            padding: 35px;
        }
        .big-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #eff6ff;
            color: #1e3a8a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.9rem;
            font-weight: 800;
            border: 3px solid #bfdbfe;
            flex-shrink: 0;
        }
        .profile-bio {
            white-space: pre-line;
            color: #334155;
            line-height: 1.7;
        }
        .social-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #1e293b;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            transition: border-color .15s ease, background .15s ease;
        }
        .social-btn:hover { border-color: #93c5fd; background: #eff6ff; color: #1e3a8a; }
        .social-btn .bi-linkedin { color: #0a66c2; }
        .info-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
        }
        /* Hafta 14: mentorluk kutusu */
        .mentor-box {
            background: #fffdf7;
            border: 1px solid rgba(201, 162, 75, 0.35);
            border-left: 4px solid var(--brand-gold);
            border-radius: 12px;
            padding: 16px 18px;
        }
        .mentor-box h5 { color: #6b5317; }
        .btn-gold-outline { border: 1px solid var(--brand-gold); color: #6b5317; background: #ffffff; }
        .btn-gold-outline:hover, .btn-gold-outline:focus { background: var(--brand-gold-soft); color: #4d3b0f; border-color: var(--brand-gold); }
    </style>
</head>
<body>

    <!-- Dinamik Rol Tabanlı Üst Navbar -->
    <?php
        $navbarId = 'userShowNav';
        $extraActions = '';
        include __DIR__ . '/../partials/navbar.php';

        $profile     = $profile ?? [];
        $canEdit     = \App\Middlewares\AuthMiddleware::canEditUser((int)$user['id']);
        $isOwn       = \App\Middlewares\AuthMiddleware::id() === (int)$user['id'];
        $canDelete   = \App\Middlewares\AuthMiddleware::hasRole('admin') && !$isOwn;
        $hasSocial   = !empty($profile['linkedin_url']) || !empty($profile['github_url']);
        $profileEmpty = empty($profile['bio']) && empty($profile['city']) && !$hasSocial;
        [$statusClass, $statusLabel] = ui_status_badge($user['status'] ?? 'active');
        // Hafta 14: mentorluk (öğrenci hesabında veya pasif hesapta gösterilmez)
        $isMentor = !empty($profile['is_mentor']) && \App\Models\Profile::canMentor($user['role'] ?? null)
                    && ($user['status'] ?? 'active') === 'active';
        $mentorTopicKeys = $isMentor ? \App\Models\Profile::mentorTopicKeys($profile['mentor_topics'] ?? null) : [];
    ?>

    <!-- Header Bölümü -->
    <div class="profile-header text-center photo-band photo-band-even" style="--band-photo: url('/assets/img/hero-courtyard-mobile.jpg'); --band-pos: center 55%;">
        <div class="container">
            <?php $crumbs = [[__('Ana Sayfa'), '/'], [__('Mezunlar'), '/users'], [$user['name'], null]]; $crumbCenter = true; include __DIR__ . '/../partials/breadcrumb.php'; ?>
            <span class="badge bg-white bg-opacity-25 text-white mb-2 px-3 py-1 rounded-pill">
                <?= __('Mezun Kimlik No: #') ?><?= htmlspecialchars((string)$user['id']) ?>
            </span>
            <h1 class="h3 fw-bold mb-0"><?= __('İstanbul Üniversitesi Mezun Profili') ?></h1>
        </div>
    </div>

    <main id="main" class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="profile-card">
                    <?php if (!empty($flash)): ?>
                        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                            <i class="bi bi-check-circle" aria-hidden="true"></i> <?= htmlspecialchars($flash) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex align-items-center gap-4 mb-4 pb-4 border-bottom flex-wrap">
                        <div class="big-avatar" style="<?= ui_avatar_style($user['name']) ?>">
                            <?= htmlspecialchars(ui_initials($user['name'])) ?>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h2 class="h3 fw-bold mb-0 text-dark"><?= htmlspecialchars($user['name']) ?></h2>
                                <span class="badge <?= ui_role_badge_class($user['role'] ?? 'alumnus') ?>"><?= ui_role_label($user['role'] ?? 'alumnus') ?></span>
                                <?php if (ui_status_is_notable($user['status'] ?? 'active')): ?>
                                    <span class="badge <?= $statusClass ?>"><?= $statusLabel ?></span>
                                <?php endif; ?>
                                <?php if ($isMentor): ?>
                                    <span class="badge badge-mentor"><i class="bi bi-person-raised-hand" aria-hidden="true"></i> <?= __('Mentor') ?></span>
                                <?php endif; ?>
                                <?php if (!empty($user['graduationYear'])): ?>
                                    <span class="badge tag tag-outline"><i class="bi bi-mortarboard" aria-hidden="true"></i> <?= (int)$user['graduationYear'] ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="text-muted mt-1 d-flex flex-wrap gap-3">
                                <span><?= ui_company_icon($user['company'] ?? '') ?> <?= htmlspecialchars($user['company'] ?: __('Kurum belirtilmedi')) ?></span>
                                <span><i class="bi bi-mortarboard" aria-hidden="true"></i> <?= htmlspecialchars($user['department'] ?: __('Bölüm belirtilmedi')) ?></span>
                                <?php if (!empty($profile['city'])): ?>
                                    <span><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars(__place($profile['city'])) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($isMentor): ?>
                        <!-- Hafta 14: mentorluk konuları; konuya tıklayınca o konudaki diğer mentorlar listelenir -->
                        <section class="mentor-box mb-4" aria-labelledby="mentorTitle">
                            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                <div>
                                    <h5 id="mentorTitle" class="fw-bold mb-1"><i class="bi bi-person-raised-hand" aria-hidden="true"></i> <?= __('Mentorluk veriyor') ?></h5>
                                    <p class="small text-muted mb-2">
                                        <?= $isOwn
                                            ? __('Öğrenciler bu konularda size site içinden mesaj atabilir.')
                                            : htmlspecialchars(__('{name} şu konularda öğrencilere yardımcı oluyor. Sorunuzu mesajla iletebilirsiniz.', ['name' => $user['name']])) ?>
                                    </p>
                                </div>
                                <?php if (!$isOwn): ?>
                                    <a href="/messages/<?= (int)$user['id'] ?>" class="btn btn-sm btn-gold-outline fw-semibold text-nowrap"><i class="bi bi-chat-dots" aria-hidden="true"></i> <?= __('Mentorluk iste') ?></a>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($mentorTopicKeys as $key): ?>
                                    <a class="mentor-chip" href="/users?topic=<?= $key ?>" title="<?= __('Bu konudaki tüm mentorlar') ?>"><?= __(\App\Models\Profile::MENTOR_TOPICS[$key]) ?></a>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endif; ?>

                    <!-- Hafta 13 · Feedback 4: Mezun profili (biyografi ve sosyal bağlantılar) -->
                    <?php if (!empty($profile['bio']) || $hasSocial): ?>
                        <h5 class="fw-bold mb-3 text-secondary"><?= __('Hakkında') ?></h5>
                        <?php if (!empty($profile['bio'])): ?>
                            <p class="profile-bio mb-3"><?= htmlspecialchars($profile['bio']) ?></p>
                        <?php endif; ?>
                        <?php if ($hasSocial): ?>
                            <div class="d-flex flex-wrap gap-2 mb-4">
                                <?php if (!empty($profile['linkedin_url'])): ?>
                                    <a class="social-btn" href="<?= htmlspecialchars($profile['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer">
                                        <i class="bi bi-linkedin" aria-hidden="true"></i> <?= __('LinkedIn') ?> <i class="bi bi-box-arrow-up-right small text-muted" aria-hidden="true"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($profile['github_url'])): ?>
                                    <a class="social-btn" href="<?= htmlspecialchars($profile['github_url']) ?>" target="_blank" rel="noopener noreferrer">
                                        <i class="bi bi-github" aria-hidden="true"></i> <?= __('GitHub') ?> <i class="bi bi-box-arrow-up-right small text-muted" aria-hidden="true"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($isOwn && $profileEmpty): ?>
                        <div class="alert alert-info d-flex justify-content-between align-items-center gap-3 flex-wrap mb-4">
                            <span><i class="bi bi-person-lines-fill" aria-hidden="true"></i> <?= __('Profiliniz henüz boş. Kısa bir biyografi ile LinkedIn ve GitHub bağlantılarınızı ekleyerek mezun ağında öne çıkın.') ?></span>
                            <a href="/users/<?= (int)$user['id'] ?>/edit" class="btn btn-sm btn-primary fw-semibold"><?= __('Profili Tamamla') ?></a>
                        </div>
                    <?php endif; ?>

                    <!-- Hafta 14 geri bildirim: yetenek rozetleri -->
                    <?php if (!empty($skills)): ?>
                        <h5 class="fw-bold mb-3 text-secondary"><?= __('Yetenekler') ?></h5>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <?php foreach ($skills as $skillName): ?>
                                <span class="badge tag tag-navy px-3 py-2"><?= htmlspecialchars($skillName) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($isOwn): ?>
                        <p class="small text-muted mb-4"><i class="bi bi-stars" aria-hidden="true"></i> <?= __('Henüz yetenek eklemediniz.') ?> <a href="/users/<?= (int)$user['id'] ?>/edit"><?= __('Yetenek ekle →') ?></a></p>
                    <?php endif; ?>

                    <!-- Detay Bilgi Kutuları -->
                    <h5 class="fw-bold mb-3 text-secondary"><?= __('Akademik ve İletişim Bilgileri') ?></h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="info-box">
                                <small class="text-muted d-block mb-1"><?= __('E-Posta Adresi') ?></small>
                                <strong class="text-dark">
                                    <?= htmlspecialchars($user['email'] ?? __('Kayıtlı e-posta yok')) ?>
                                </strong>
                                <?php if (!empty($emailVerified)): ?>
                                    <span class="badge tag tag-ok ms-1" title="<?= __('E-posta adresi doğrulandı') ?>"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> <?= __('Doğrulandı') ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-box">
                                <small class="text-muted d-block mb-1"><?= __('Mezuniyet Yılı') ?></small>
                                <strong class="text-primary">
                                    <?= htmlspecialchars((string)($user['graduationYear'] ?? __('Belirtilmedi'))) ?>
                                </strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-box">
                                <small class="text-muted d-block mb-1"><?= __('Bölüm / Fakülte') ?></small>
                                <strong class="text-dark">
                                    <?= htmlspecialchars($user['department'] ?? __('Bölüm belirtilmedi')) ?>
                                </strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-box">
                                <small class="text-muted d-block mb-1"><?= __('Mevcut Şirket / Pozisyon') ?></small>
                                <strong class="text-dark">
                                    <?= htmlspecialchars($user['company'] ?: __('Belirtilmedi')) ?>
                                </strong>
                            </div>
                        </div>
                    </div>

                    <!-- Hafta 14 geri bildirim: mezunun yayındaki ilanları (öğrenci profilden ilana geçebilir) -->
                    <?php if (!empty($postedJobs)): ?>
                        <h5 class="fw-bold mb-3 text-secondary"><?= __('Yayındaki İlanları') ?> <span class="badge tag tag-quiet align-middle"><?= count($postedJobs) ?></span></h5>
                        <div class="list-group mb-4">
                            <?php foreach (array_slice($postedJobs, 0, 6) as $pj): ?>
                                <a href="/jobs/<?= (int)$pj['id'] ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3">
                                    <?= ui_company_mark($pj['company_name'] ?? '', 'company-logo') ?>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="fw-semibold text-dark text-truncate"><?= htmlspecialchars(__field($pj, 'title')) ?></div>
                                        <div class="small text-muted text-truncate"><?= htmlspecialchars($pj['company_name'] ?? '') ?> · <?= htmlspecialchars(__place($pj['location'] ?? '')) ?> · <?= htmlspecialchars(__($pj['employment_type'] ?? 'Tam Zamanlı')) ?></div>
                                    </div>
                                    <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Aksiyon Barı: düzenleme yalnızca sahibi/admin, silme yalnızca admin -->
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top flex-wrap gap-2">
                        <a href="/users" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i> <?= __('Mezun Rehberi') ?>

                        </a>
                        <?php if (!$isOwn || $canEdit || $canDelete): ?>
                            <div class="d-flex gap-2 flex-wrap">
                                <?php if (!$isOwn): ?>
                                    <!-- Hafta 14: site içi mesaj (giriş yapmamış ziyaretçi önce giriş sayfasına yönlenir) -->
                                    <a href="/messages/<?= (int)$user['id'] ?>" class="btn btn-primary fw-semibold">
                                        <i class="bi bi-chat-dots" aria-hidden="true"></i> <?= __('Mesaj Gönder') ?>
                                    </a>
                                <?php endif; ?>
                                <?php if ($canEdit): ?>
                                    <a href="/users/<?= (int)$user['id'] ?>/edit" class="btn <?= $isOwn ? 'btn-primary' : 'btn-outline-primary' ?> fw-semibold">
                                        <i class="bi bi-pencil" aria-hidden="true"></i> <?= $isOwn ? __('Profilimi Düzenle') : __('Düzenle') ?>
                                    </a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form action="/users/<?= (int)$user['id'] ?>/delete" method="POST"
                                          data-confirm="<?= htmlspecialchars(__('{name} kullanıcısı ve tüm verileri (ilanları, başvuruları) kalıcı olarak silinecek. Bu işlem geri alınamaz.', ['name' => $user['name']])) ?>" data-confirm-ok="<?= htmlspecialchars(__('Evet, Sil')) ?>"><?= \App\Core\Security::csrfField() ?>
                                        <button type="submit" class="btn btn-outline-danger">
                                            <i class="bi bi-trash" aria-hidden="true"></i> <?= __('Sil') ?>

                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
