<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Mezunlar Portalı · Alumni Tracking System') ?></title>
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
        .user-card:hover {
            transform: translateY(-3px);
            border-color: #93c5fd;
            box-shadow: 0 8px 25px rgba(37,99,235,0.08);
        }
        .avatar-circle {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #eff6ff;
            color: #1e3a8a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1rem;
            letter-spacing: 0.02em;
            border: 2px solid #bfdbfe;
            flex-shrink: 0;
        }
        .users-table .users-actions,
        .users-table .users-actions .btn,
        .users-table .badge { white-space: nowrap; }
        /* Hafta 13 - Mobil: tablo telefonda kart listesine dönüşür */
        @media (max-width: 767.98px) {
            .users-table thead { display: none; }
            .users-table, .users-table tbody, .users-table tr, .users-table td { display: block; width: 100%; }
            .users-table tr { padding: 14px 16px; border-bottom: 1px solid #e2e8f0; }
            .users-table td { border: 0; padding: 4px 0 !important; text-align: left !important; }
            .users-table td[data-label] { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
            .users-table td[data-label]::before { content: attr(data-label); font-size: 0.75rem; font-weight: 600; color: #64748b; white-space: nowrap; }
            .users-table td.users-identity { padding-bottom: 8px !important; }
            .users-table td.users-actions { padding-top: 10px !important; }
            .users-table td.users-actions .btn-group { width: 100%; }
            .users-table td.users-actions .btn-group .btn:first-child { flex: 1; }
            .users-table td.users-empty { text-align: center !important; }
        }
    </style>
</head>
<body>

    <!-- Dinamik Rol Tabanlı Üst Navbar -->
    <?php
        $navbarId = 'userNav';
        $extraActions = ''; // "Yeni Mezun Kaydı" butonu sayfa başlığında (yalnızca admin)
        include __DIR__ . '/../partials/navbar.php';
    ?>

    <!-- Sayfa Başlığı -->
    <header class="page-header photo-band" style="--band-photo: url('/assets/img/hero-campus-mobile.jpg'); --band-pos: center 62%;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-white bg-opacity-25 text-white mb-2 px-3 py-1 rounded-pill">
                        <i class="bi bi-bank" aria-hidden="true"></i> <?= __('İstanbul Üniversitesi Mezun Veritabanı') ?>

                    </span>
                    <h1 class="h2 fw-bold mb-1"><?= __('Mezunlar Portföyü & Ağ Rehberi') ?></h1>
                    <p class="mb-0 opacity-75 small"><?= __('Kayıtlı mezunların sektör, şirket ve mezuniyet yıllarına göre detaylı listesi.') ?></p>
                </div>
                <?php if (\App\Middlewares\AuthMiddleware::hasRole('admin')): ?>
                    <!-- POST /users yalnızca admin'e açık; buton da yalnızca admin'e gösterilir -->
                    <div>
                        <button class="btn btn-light fw-bold text-primary px-4 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                            <?= __('+ Yeni Mezun Kaydı') ?>

                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main id="main" class="container mb-5" style="position: relative; z-index: 2;">
        <!-- Bildirim Alanı -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-4 shadow-sm" role="alert">
                <span class="fs-4 me-2"><i class="bi bi-stars" aria-hidden="true"></i></span>
                <div class="flex-grow-1">
                    <strong><?= __('İşlem Başarılı!') ?></strong> <?= htmlspecialchars($message) ?>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>

        <!-- Arama ve Filtreleme Kartı -->
        <div class="card card-custom p-3 mb-4">
            <?php
                $filters       = $filters ?? ['q' => '', 'role' => '', 'year' => '', 'department' => '', 'sort' => 'newest'];
                $filterOptions = $filterOptions ?? ['departments' => [], 'years' => []];
                $filters += ['mentor' => '', 'topic' => ''];
                $mentorTopics = \App\Models\Profile::MENTOR_TOPICS;
                $topicActive  = isset($mentorTopics[$filters['topic']]);
                $mentorActive = $filters['mentor'] === '1' || $topicActive;
                $activeFilterCount = count(array_filter([$filters['role'], $filters['year'], $filters['department'], $filters['q']], static fn ($v) => $v !== ''))
                                   + ($mentorActive ? 1 : 0) + ($topicActive ? 1 : 0);
            ?>
            <!-- Hafta 13 · Feedback 4: Rol, mezuniyet yılı ve bölüm filtreleri (seçim değişince otomatik uygulanır) -->
            <form action="/users" method="GET" class="row g-2 align-items-center" id="directoryFilters">
                <div class="col-lg-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="search" name="q" class="form-control border-start-0" aria-label="<?= __('Mezun ara') ?>"
                               placeholder="<?= __('İsim, şirket, bölüm veya yıl ara...') ?>"
                               value="<?= htmlspecialchars($filters['q']) ?>">
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="role" class="form-select" aria-label="<?= __('Rol') ?>" data-autosubmit>
                        <option value=""><?= __('Tüm Roller') ?></option>
                        <?php foreach (['alumnus' => __('Mezunlar'), 'student' => __('Öğrenciler'), 'faculty' => __('Akademisyenler')] as $rv => $rl): ?>
                            <option value="<?= $rv ?>" <?= $filters['role'] === $rv ? 'selected' : '' ?>><?= $rl ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="year" class="form-select" aria-label="<?= __('Mezuniyet yılı') ?>" data-autosubmit>
                        <option value=""><?= __('Tüm Yıllar') ?></option>
                        <?php foreach ($filterOptions['years'] as $yr): ?>
                            <option value="<?= (int)$yr ?>" <?= $filters['year'] === (string)$yr ? 'selected' : '' ?>><?= (int)$yr ?> <?= __('Mezunları') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="department" class="form-select" aria-label="<?= __('Bölüm') ?>" data-autosubmit>
                        <option value=""><?= __('Tüm Bölümler') ?></option>
                        <?php foreach ($filterOptions['departments'] as $dep): ?>
                            <option value="<?= htmlspecialchars($dep) ?>" <?= $filters['department'] === $dep ? 'selected' : '' ?>><?= htmlspecialchars($dep) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="sort" class="form-select" aria-label="<?= __('Sıralama') ?>" data-autosubmit>
                        <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>><?= __('En Yeni Kayıtlar') ?></option>
                        <option value="name_asc" <?= $filters['sort'] === 'name_asc' ? 'selected' : '' ?>><?= __('İsim (A - Z)') ?></option>
                        <option value="year_desc" <?= $filters['sort'] === 'year_desc' ? 'selected' : '' ?>><?= __('Mezuniyet Yılı (Yeni → Eski)') ?></option>
                    </select>
                </div>
                <?php if (!empty($mentorEnabled)): ?>
                    <!-- Hafta 14: mentor filtresi (konu seçilince yalnızca o konudaki mentorlar) -->
                    <div class="col-12 d-flex align-items-center flex-wrap gap-3 pt-1 mentor-filter">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="mentor" value="1" id="mentorOnly" data-autosubmit<?= $mentorActive ? ' checked' : '' ?>>
                            <label class="form-check-label fw-semibold small" for="mentorOnly"><i class="bi bi-person-raised-hand" aria-hidden="true"></i> <?= __('Sadece mentorlar') ?></label>
                        </div>
                        <select name="topic" class="form-select form-select-sm w-auto" aria-label="<?= __('Mentorluk konusu') ?>" data-autosubmit>
                            <option value=""><?= __('Tüm konular') ?></option>
                            <?php foreach ($mentorTopics as $tk => $tl): ?>
                                <option value="<?= $tk ?>" <?= $filters['topic'] === $tk ? 'selected' : '' ?>><?= __($tl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2 pt-1">
                    <span class="small text-muted">
                        <strong class="text-dark"><?= (int)($pager['total'] ?? count($users)) ?></strong> <?= __('kişi listeleniyor') ?><?= $activeFilterCount ? ' · ' . htmlspecialchars(__('{count} filtre aktif', ['count' => $activeFilterCount])) : '' ?>
                        <?= isset($totalCount) && $activeFilterCount ? ' ' . htmlspecialchars(__('(toplam {total})', ['total' => (int)$totalCount])) : '' ?>
                    </span>
                    <div class="d-flex gap-2">
                        <?php if ($activeFilterCount): ?>
                            <a href="/users" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg" aria-hidden="true"></i> <?= __('Filtreleri Temizle') ?></a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3"><?= __('Filtrele') ?></button>
                    </div>
                </div>
            </form>
            <script>
                document.querySelectorAll('#directoryFilters [data-autosubmit]').forEach(function (el) {
                    el.addEventListener('change', function () {
                        // "Sadece mentorlar" kapatılınca konu seçimi de temizlenir (konu filtresi mentorları gösterir)
                        if (el.id === 'mentorOnly' && !el.checked) {
                            var t = el.form.querySelector('[name=topic]');
                            if (t) { t.value = ''; }
                        }
                        el.form.submit();
                    });
                });
            </script>
        </div>

        <?php include_once __DIR__ . '/../partials/ui_helpers.php'; ?>
        <!-- Mezunlar Tablo / Kart Listesi -->
        <div class="card card-custom overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 users-table">
                    <thead class="table-light">
                        <tr class="small text-secondary text-uppercase tracking-wider">
                            <th class="ps-4"><?= __('Mezun') ?></th>
                            <th><?= __('Bölüm') ?></th>
                            <th><?= __('Güncel Şirket / Kurum') ?></th>
                            <th><?= __('Mezuniyet Yılı') ?></th>
                            <th><?= __('Rol & Durum') ?></th>
                            <th class="text-end pe-4"><?= __('İşlem') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($users)): ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td class="ps-4 users-identity">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="avatar-circle" style="<?= ui_avatar_style($user['name']) ?>">
                                                <?= htmlspecialchars(ui_initials($user['name'])) ?>
                                            </div>
                                            <div>
                                                <a href="/users/<?= $user['id'] ?>" class="fw-bold text-dark text-decoration-none">
                                                    <?= htmlspecialchars($user['name']) ?>
                                                </a>
                                                <?php if (!empty($user['is_mentor']) && ($user['status'] ?? 'active') === 'active'): ?>
                                                    <span class="badge badge-mentor ms-1" title="<?= htmlspecialchars(implode(', ', \App\Models\Profile::mentorTopicLabels($user['mentor_topics'] ?? null))) ?>"><i class="bi bi-person-raised-hand" aria-hidden="true"></i> <?= __('Mentor') ?></span>
                                                <?php endif; ?>
                                                <div class="small text-muted">
                                                    <?= \App\Middlewares\AuthMiddleware::isAuthenticated() ? htmlspecialchars($user['email'] ?? 'E-posta eklenmedi') : '<i class="bi bi-lock" aria-hidden="true"></i> ' . __('E-posta yalnızca üyelere görünür') ?>
                                                </div>
                                                <?php if (\App\Middlewares\AuthMiddleware::isAuthenticated() && (!empty($user['city']) || !empty($user['linkedin_url']) || !empty($user['github_url']))): ?>
                                                    <div class="small text-muted d-flex align-items-center gap-2 mt-1">
                                                        <?php if (!empty($user['city'])): ?><span><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars(__place($user['city'])) ?></span><?php endif; ?>
                                                        <?php if (!empty($user['linkedin_url'])): ?><a href="<?= htmlspecialchars($user['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none" style="color:#0a66c2" title="<?= __('LinkedIn') ?>"><i class="bi bi-linkedin" aria-hidden="true"></i><span class="visually-hidden"><?= __('LinkedIn') ?></span></a><?php endif; ?>
                                                        <?php if (!empty($user['github_url'])): ?><a href="<?= htmlspecialchars($user['github_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-dark" title="<?= __('GitHub') ?>"><i class="bi bi-github" aria-hidden="true"></i><span class="visually-hidden"><?= __('GitHub') ?></span></a><?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Bölüm">
                                        <span class="small fw-semibold text-secondary">
                                            <?= htmlspecialchars($user['department'] ?? __('Bölüm belirtilmedi')) ?>
                                        </span>
                                    </td>
                                    <td data-label="Şirket / Kurum">
                                        <?php if (!empty($user['company'])): ?>
                                            <span class="badge bg-light text-dark border">
                                                <?= ui_company_icon($user['company']) ?> <?= htmlspecialchars($user['company']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Mezuniyet Yılı">
                                        <span class="badge tag tag-outline">
                                            <i class="bi bi-mortarboard" aria-hidden="true"></i> <?= htmlspecialchars((string)($user['graduationYear'] ?? '-')) ?>
                                        </span>
                                    </td>
                                    <td data-label="Rol & Durum">
                                        <?php [$statusClass, $statusLabel] = ui_status_badge($user['status'] ?? 'active'); ?>
                                        <span class="badge <?= ui_role_badge_class($user['role'] ?? 'alumnus') ?> me-1">
                                            <?= ui_role_label($user['role'] ?? 'alumnus') ?>
                                        </span>
                                        <?php if (ui_status_is_notable($user['status'] ?? 'active')): ?>
                                            <span class="badge <?= $statusClass ?>"><?= $statusLabel ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4 users-actions">
                                        <div class="btn-group btn-group-sm">
                                            <a href="/users/<?= $user['id'] ?>" class="btn btn-outline-primary" title="<?= __('Profili Gör') ?>">
                                                <i class="bi bi-eye" aria-hidden="true"></i> <?= __('Profil') ?>

                                            </a>
                                            <?php if (\App\Middlewares\AuthMiddleware::canEditUser((int)$user['id'])): ?>
                                                <a href="/users/<?= $user['id'] ?>/edit" class="btn btn-outline-secondary" title="<?= __('Düzenle') ?>">
                                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted users-empty">
                                    <div class="fs-1 mb-2"><i class="bi bi-search" aria-hidden="true"></i></div>
                                    <h6><?= __('Kriterlere uygun mezun bulunamadı.') ?></h6>
                                    <p class="small mb-3"><?= __('Farklı bir arama deneyebilir veya filtreleri temizleyebilirsiniz.') ?></p>
                                    <a href="/users" class="btn btn-sm btn-outline-secondary"><?= __('Filtreleri Sıfırla') ?></a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php include __DIR__ . '/../partials/pagination.php'; ?>
    </main>

    <!-- Yeni Mezun Ekleme Modalı (DESIGN.md Standartlarında) -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form action="/users" method="POST"><?= \App\Core\Security::csrfField() ?>
                    <div class="modal-header bg-primary text-white rounded-top-4">
                        <h5 class="modal-title fw-bold" id="addUserModalLabel"><i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Yeni Mezun Kaydı Ekle') ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= __('Kapat') ?>"></button>
                    </div>
                    <div class="modal-body p-4 row g-3">
                        <div class="col-12">
                            <label for="add-user-name" class="form-label fw-semibold small"><?= __('Ad Soyad *') ?></label>
                            <input id="add-user-name" type="text" name="name" class="form-control" placeholder="<?= __('Örn: Mehmet Can') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="add-user-email" class="form-label fw-semibold small"><?= __('E-Posta') ?></label>
                            <input id="add-user-email" type="email" name="email" class="form-control" placeholder="<?= __('mehmet.can@alumni.iu.edu.tr') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="add-user-graduationYear" class="form-label fw-semibold small"><?= __('Mezuniyet Yılı') ?></label>
                            <input id="add-user-graduationYear" type="number" name="graduationYear" class="form-control" placeholder="2024" min="1950" max="2040" value="2025">
                        </div>
                        <div class="col-md-6">
                            <label for="add-user-department" class="form-label fw-semibold small"><?= __('Bölüm') ?></label>
                            <input id="add-user-department" type="text" name="department" class="form-control" value="Yönetim Bilişim Sistemleri">
                        </div>
                        <div class="col-md-6">
                            <label for="add-user-company" class="form-label fw-semibold small"><?= __('Şirket / Kurum') ?></label>
                            <input id="add-user-company" type="text" name="company" class="form-control" placeholder="<?= __('Örn: Getir') ?>">
                        </div>
                    </div>
                    <div class="modal-footer p-3 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal"><?= __('İptal') ?></button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold"><?= __('Kaydet') ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Ortak Footer -->
    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include __DIR__ . '/../partials/ui_motion.php'; ?>
</body>
</html>
