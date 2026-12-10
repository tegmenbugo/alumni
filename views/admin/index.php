<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Admin Paneli · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-navy: #1e3a8a;
            --accent-blue: #2563eb;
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
        .admin-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #2563eb 100%);
            color: #ffffff;
            padding: 40px 0 60px;
            border-radius: 0 0 24px 24px;
            margin-bottom: -32px;
        }
        .card-custom {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--card-border);
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
        }
        .kpi-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--card-border);
            padding: 20px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
        }
        .log-box {
            background: #0f172a;
            color: #e2e8f0;
            font-family: "SF Mono", Menlo, Consolas, monospace;
            font-size: 0.78rem;
            border-radius: 12px;
            padding: 16px;
            max-height: 280px;
            overflow-y: auto;
        }
    </style>
</head>
<body>

    <!-- Dinamik Rol Tabanlı Üst Menü -->
    <?php $navbarId = 'adminNav'; include __DIR__ . '/../partials/navbar.php'; ?>

    <!-- Admin Başlık Alanı -->
    <header class="admin-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-danger px-3 py-1 rounded-pill mb-2">
                        <i class="bi bi-person-gear" aria-hidden="true"></i> <?= __('Sistem Yöneticisi Kontrol Merkezi') ?>

                    </span>
                    <h1 class="h2 fw-bold mb-1"><i class="bi bi-shield-check" aria-hidden="true"></i> <?= __('Alumni Tracking Admin Paneli') ?></h1>
                    <p class="mb-0 opacity-75 small">
                        <?= __('Hoş geldiniz') ?> <strong><?= htmlspecialchars($adminUser['name']) ?></strong> <?= __('· Kullanıcı rolleri, iş ilanları, başvurular ve sistem loglarını buradan yönetebilirsiniz.') ?>

                    </p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-light fw-bold text-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#adminAddUserModal">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Rol Atamalı Kullanıcı Ekle') ?>

                    </button>
                    <a href="/api/migrations" target="_blank" class="btn btn-outline-light btn-sm px-3">
                        <i class="bi bi-gear" aria-hidden="true"></i> <?= __('Migrasyon Durumu') ?>

                    </a>
                </div>
            </div>
        </div>
    </header>

    <main id="main" class="container pb-5" style="position: relative; z-index: 2;">
        <!-- Flash Bildirimler -->
        <?php if (!empty($flashSuccess)): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4 rounded-3" role="alert">
                <?= htmlspecialchars($flashSuccess) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($flashError)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4 rounded-3" role="alert">
                <?= htmlspecialchars($flashError) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>

        <!-- KPI Özet Kartları -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="kpi-card">
                    <div class="text-muted small fw-semibold"><i class="bi bi-people" aria-hidden="true"></i> <?= __('Toplam Kullanıcı') ?></div>
                    <div class="display-6 fw-bold text-primary mt-1"><?= (int)$totalUsers ?></div>
                    <div class="small text-muted mt-1">
                        <i class="bi bi-person-gear" aria-hidden="true"></i> <?= $roleStats['admin'] ?? 0 ?> <?= __('Admin') ?> · <i class="bi bi-mortarboard" aria-hidden="true"></i> <?= $roleStats['alumnus'] ?? 0 ?> <?= __('Mezun') ?> · <i class="bi bi-book" aria-hidden="true"></i> <?= $roleStats['student'] ?? 0 ?> <?= \App\Core\Lang::isEnglish() ? 'Students' : 'Öğrenci' ?>

                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-card">
                    <div class="text-muted small fw-semibold"><i class="bi bi-briefcase" aria-hidden="true"></i> <?= __('İş & Staj İlanları') ?></div>
                    <div class="display-6 fw-bold text-success mt-1"><?= (int)$totalJobs ?></div>
                    <div class="small text-muted mt-1"><?= __('Aktif, taslak ve kapalı tüm ilanlar') ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-card">
                    <div class="text-muted small fw-semibold"><i class="bi bi-inbox" aria-hidden="true"></i> <?= __('Gelen Başvurular') ?></div>
                    <div class="display-6 fw-bold text-info mt-1"><?= (int)$totalApplications ?></div>
                    <div class="small text-muted mt-1"><?= __('Tüm aday değerlendirme kayıtları') ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-card">
                    <div class="text-muted small fw-semibold"><i class="bi bi-shield-lock" aria-hidden="true"></i> <?= __('Hesap Durumları') ?></div>
                    <div class="display-6 fw-bold text-warning mt-1"><?= $statusStats['active'] ?? 0 ?></div>
                    <div class="small text-muted mt-1">
                        <?= __('Aktif') ?> · <i class="bi bi-hourglass-split" aria-hidden="true"></i> <?= $statusStats['pending'] ?? 0 ?> <?= __('Bekleyen') ?> · <i class="bi bi-slash-circle" aria-hidden="true"></i> <?= $statusStats['suspended'] ?? 0 ?> <?= __('Askıda') ?>

                    </div>
                </div>
            </div>
        </div>

        <!-- Sekmeler (Tabs) -->
        <ul class="nav nav-pills mb-4 gap-2" id="adminTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-semibold" id="users-tab" data-bs-toggle="pill" data-bs-target="#users-pane" type="button" role="tab">
                    <i class="bi bi-people" aria-hidden="true"></i> <?= __('Kullanıcı & Rol Yönetimi (') ?><?= (int)$totalUsers ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="jobs-tab" data-bs-toggle="pill" data-bs-target="#jobs-pane" type="button" role="tab">
                    <i class="bi bi-briefcase" aria-hidden="true"></i> <?= __('İlan Moderasyonu (') ?><?= (int)$totalJobs ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="apps-tab" data-bs-toggle="pill" data-bs-target="#apps-pane" type="button" role="tab">
                    <i class="bi bi-inbox" aria-hidden="true"></i> <?= __('Başvuru Yönetimi (') ?><?= (int)$totalApplications ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="logs-tab" data-bs-toggle="pill" data-bs-target="#logs-pane" type="button" role="tab">
                    <i class="bi bi-journal-text" aria-hidden="true"></i> <?= __('Hata Günlükleri (error.logs)') ?>

                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="mail-tab" data-bs-toggle="pill" data-bs-target="#mail-pane" type="button" role="tab">
                    <i class="bi bi-envelope" aria-hidden="true"></i> <?= __('Mailtrap (Out Service)') ?>

                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="backups-tab" data-bs-toggle="pill" data-bs-target="#backups-pane" type="button" role="tab">
                    <i class="bi bi-floppy" aria-hidden="true"></i> <?= __('Yedekler (') ?><?= count($backups ?? []) ?>)
                </button>
            </li>
        </ul>

        <div class="tab-content" id="adminTabsContent">
            <!-- 1. KULLANICILAR VE ROL YÖNETİMİ -->
            <div class="tab-pane fade show active" id="users-pane" role="tabpanel">
                <div class="card card-custom overflow-hidden">
                    <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold mb-0"><?= __('Kullanıcılar, Roller ve Hesap Durumları') ?></h5>
                            <small class="text-muted"><?= __('Buradan herhangi bir kullanıcıya') ?> <code>admin</code>, <code>faculty</code>, <code>alumnus</code> <?= __('veya') ?> <code>student</code> <?= __('rolü atayabilir, hesabı askıya alabilirsiniz.') ?></small>
                        </div>
                        <button class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#adminAddUserModal">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Yeni Kullanıcı Ekle') ?>

                        </button>
                    </div>
                    <!-- Hafta 14 geri bildirim: hızlı arama ve rol filtresi -->
                    <form method="GET" action="/admin#users-tab" class="px-3 py-2 border-bottom bg-light d-flex gap-2 flex-wrap align-items-center">
                        <input type="search" name="uq" value="<?= htmlspecialchars($adminFilters['uq']) ?>" class="form-control form-control-sm" style="max-width: 280px;" placeholder="<?= __('İsim, e-posta veya şirket ara...') ?>" aria-label="<?= __('Kullanıcı ara') ?>">
                        <select name="urole" class="form-select form-select-sm" style="max-width: 180px;" aria-label="<?= __('Hesap türü') ?>">
                            <option value=""><?= __('Tüm hesap türleri') ?></option>
                            <?php foreach (['admin', 'faculty', 'alumnus', 'student'] as $fr): ?>
                                <option value="<?= $fr ?>"<?= $adminFilters['urole'] === $fr ? ' selected' : '' ?>><?= htmlspecialchars(ui_role_label($fr)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search" aria-hidden="true"></i> <?= __('Ara') ?></button>
                        <?php if ($adminFilters['uq'] !== '' || $adminFilters['urole'] !== ''): ?>
                            <a href="/admin#users-tab" class="btn btn-sm btn-outline-secondary"><?= __('Temizle') ?></a>
                            <span class="small text-muted ms-auto"><?= htmlspecialchars(__('{count} sonuç', ['count' => $userPager['total']])) ?></span>
                        <?php endif; ?>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-stack">
                            <thead class="table-light small text-muted text-uppercase">
                                <tr>
                                    <th class="ps-3"><?= __('ID') ?></th>
                                    <th><?= __('Ad Soyad & E-Posta') ?></th>
                                    <th><?= __('Bölüm / Şirket') ?></th>
                                    <th><?= __('Rol & Durum Güncelle') ?></th>
                                    <th class="text-end pe-3"><?= __('İşlemler') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <?php $isSelf = ((int)$u['id'] === (int)$adminUser['id']); ?>
                                    <tr>
                                        <td class="ps-3 fw-bold text-muted" data-label="<?= __('ID') ?>">#<?= (int)$u['id'] ?></td>
                                        <td class="stack-primary">
                                            <div class="fw-bold text-dark">
                                                <?= htmlspecialchars($u['name']) ?>
                                                <?php if ($isSelf): ?>
                                                    <span class="badge bg-primary ms-1"><?= __('Siz') ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-muted"><?= htmlspecialchars($u['email'] ?? '—') ?></div>
                                        </td>
                                        <td class="small" data-label="<?= __('Bölüm / Şirket') ?>">
                                            <div class="text-end text-md-start">
                                                <div><?= htmlspecialchars($u['department'] ?? '—') ?></div>
                                                <div class="text-muted"><?= htmlspecialchars($u['company'] ?? '—') ?> (<?= htmlspecialchars((string)($u['graduationYear'] ?? '—')) ?>)</div>
                                            </div>
                                        </td>
                                        <td class="stack-block" data-label="<?= __('Rol & Durum Güncelle') ?>">
                                            <form action="/admin/users/<?= (int)$u['id'] ?>/role" method="POST" class="d-flex gap-2 align-items-center flex-wrap"><?= \App\Core\Security::csrfField() ?>
                                                <select name="role" class="form-select form-select-sm" style="width: 130px;">
                                                    <option value="student" <?= ($u['role'] === 'student') ? 'selected' : '' ?>><?= htmlspecialchars(ui_role_label('student')) ?></option>
                                                    <option value="alumnus" <?= ($u['role'] === 'alumnus') ? 'selected' : '' ?>><?= htmlspecialchars(ui_role_label('alumnus')) ?></option>
                                                    <option value="faculty" <?= ($u['role'] === 'faculty') ? 'selected' : '' ?>><?= htmlspecialchars(ui_role_label('faculty')) ?></option>
                                                    <option value="admin" <?= ($u['role'] === 'admin') ? 'selected' : '' ?>><?= htmlspecialchars(ui_role_label('admin')) ?></option>
                                                </select>
                                                <select name="status" class="form-select form-select-sm" style="width: 125px;">
                                                    <option value="active" <?= ($u['status'] === 'active') ? 'selected' : '' ?>><?= __('Aktif') ?></option>
                                                    <option value="pending" <?= ($u['status'] === 'pending') ? 'selected' : '' ?>><?= __('Onay Bekliyor') ?></option>
                                                    <option value="suspended" <?= ($u['status'] === 'suspended') ? 'selected' : '' ?>><?= __('Askıda') ?></option>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold"><?= __('Kaydet') ?></button>
                                            </form>
                                        </td>
                                        <td class="text-end pe-3 stack-actions">
                                            <div class="d-inline-flex gap-1">
                                                <a href="/users/<?= (int)$u['id'] ?>/edit" class="btn btn-sm btn-outline-secondary" title="<?= __('Detaylı Düzenle') ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                                <?php if (!$isSelf): ?>
                                                    <form action="/admin/users/<?= (int)$u['id'] ?>/delete" method="POST" data-confirm="<?= htmlspecialchars(__('{name} kullanıcısı ve tüm verileri (ilanları, başvuruları) kalıcı olarak silinecek. Bu işlem geri alınamaz.', ['name' => $u['name']])) ?>" data-confirm-ok="<?= htmlspecialchars(__('Evet, Sil')) ?>"><?= \App\Core\Security::csrfField() ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= __('Sil') ?>"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php $pager = $userPager; $pagerFragment = 'users-tab'; $pagerClass = 'px-3 py-2 border-top'; include __DIR__ . '/../partials/pagination.php'; ?>
                </div>
            </div>

            <!-- 2. İŞ İLANLARI MODERASYONU -->
            <div class="tab-pane fade" id="jobs-pane" role="tabpanel">
                <div class="card card-custom overflow-hidden">
                    <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold mb-0"><?= __('İş ve Staj İlanları Moderasyonu') ?></h5>
                            <small class="text-muted"><?= __('Tüm ilanların yayın durumunu değiştirebilir veya uygunsuz ilanları silebilirsiniz.') ?></small>
                        </div>
                        <a href="/jobs?new=1" class="btn btn-outline-primary btn-sm fw-semibold"><?= __('+ Yeni İlan Oluştur') ?></a>
                    </div>
                    <!-- Hafta 14 geri bildirim: hızlı arama ve durum filtresi -->
                    <form method="GET" action="/admin#jobs-tab" class="px-3 py-2 border-bottom bg-light d-flex gap-2 flex-wrap align-items-center">
                        <input type="search" name="jq" value="<?= htmlspecialchars($adminFilters['jq']) ?>" class="form-control form-control-sm" style="max-width: 280px;" placeholder="<?= __('Pozisyon, şirket veya şehir ara...') ?>" aria-label="<?= __('İlan ara') ?>">
                        <select name="jstatus" class="form-select form-select-sm" style="max-width: 180px;" aria-label="<?= __('Yayın Durumu') ?>">
                            <option value=""><?= __('Tüm durumlar') ?></option>
                            <?php foreach (['active', 'closed', 'draft', 'archived'] as $fs): ?>
                                <option value="<?= $fs ?>"<?= $adminFilters['jstatus'] === $fs ? ' selected' : '' ?>><?= htmlspecialchars(ui_job_status($fs)[1]) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search" aria-hidden="true"></i> <?= __('Ara') ?></button>
                        <?php if ($adminFilters['jq'] !== '' || $adminFilters['jstatus'] !== ''): ?>
                            <a href="/admin#jobs-tab" class="btn btn-sm btn-outline-secondary"><?= __('Temizle') ?></a>
                            <span class="small text-muted ms-auto"><?= htmlspecialchars(__('{count} sonuç', ['count' => $jobPager['total']])) ?></span>
                        <?php endif; ?>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-stack">
                            <thead class="table-light small text-muted text-uppercase">
                                <tr>
                                    <th class="ps-3"><?= __('ID') ?></th>
                                    <th><?= __('Pozisyon & Şirket') ?></th>
                                    <th><?= __('Lokasyon & Tür') ?></th>
                                    <th><?= __('Durum Güncelle') ?></th>
                                    <th class="text-end pe-3"><?= __('İşlem') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jobs as $j): ?>
                                    <tr>
                                        <td class="ps-3 fw-bold text-muted" data-label="<?= __('ID') ?>">#<?= (int)$j['id'] ?></td>
                                        <td class="stack-primary">
                                            <a href="/jobs/<?= (int)$j['id'] ?>" class="fw-bold text-decoration-none text-dark">
                                                <?= htmlspecialchars(__field($j, 'title')) ?>
                                            </a>
                                            <div class="small text-muted"><i class="bi bi-building" aria-hidden="true"></i> <?= htmlspecialchars($j['company_name']) ?> <?= __('· Sahip ID: #') ?><?= (int)$j['posted_by_user_id'] ?></div>
                                        </td>
                                        <td class="small" data-label="<?= __('Lokasyon & Tür') ?>">
                                            <div class="text-end text-md-start">
                                                <div><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars(__place($j['location'] ?? '—')) ?></div>
                                                <div class="text-muted"><?= htmlspecialchars(__($j['employment_type'] ?? '—')) ?> · <?= htmlspecialchars(__($j['workplace_type'] ?? '—')) ?></div>
                                            </div>
                                        </td>
                                        <td class="stack-block" data-label="<?= __('Durum Güncelle') ?>">
                                            <form action="/admin/jobs/<?= (int)$j['id'] ?>/status" method="POST" class="d-flex gap-2 align-items-center"><?= \App\Core\Security::csrfField() ?>
                                                <select name="status" class="form-select form-select-sm" style="width: 135px;">
                                                    <option value="active" <?= (($j['status'] ?? '') === 'active') ? 'selected' : '' ?>><?= htmlspecialchars(ui_job_status('active')[1]) ?></option>
                                                    <option value="closed" <?= (($j['status'] ?? '') === 'closed') ? 'selected' : '' ?>><?= htmlspecialchars(ui_job_status('closed')[1]) ?></option>
                                                    <option value="draft" <?= (($j['status'] ?? '') === 'draft') ? 'selected' : '' ?>><?= htmlspecialchars(ui_job_status('draft')[1]) ?></option>
                                                    <option value="archived" <?= (($j['status'] ?? '') === 'archived') ? 'selected' : '' ?>><?= htmlspecialchars(ui_job_status('archived')[1]) ?></option>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold"><?= __('Güncelle') ?></button>
                                            </form>
                                        </td>
                                        <td class="text-end pe-3 stack-actions">
                                            <form action="/admin/jobs/<?= (int)$j['id'] ?>/delete" method="POST" data-confirm="<?= htmlspecialchars(__('"{title}" ilanı ve gelen tüm başvurular kalıcı olarak silinecek. Bu işlem geri alınamaz.', ['title' => $j['title']])) ?>" data-confirm-ok="<?= htmlspecialchars(__('Evet, Sil')) ?>"><?= \App\Core\Security::csrfField() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash" aria-hidden="true"></i> <?= __('Sil') ?></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($jobs)): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4"><?= __('Sistemde henüz iş ilanı bulunmuyor.') ?></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php $pager = $jobPager; $pagerFragment = 'jobs-tab'; $pagerClass = 'px-3 py-2 border-top'; include __DIR__ . '/../partials/pagination.php'; ?>
                </div>
            </div>

            <!-- 3. BAŞVURU YÖNETİMİ -->
            <div class="tab-pane fade" id="apps-pane" role="tabpanel">
                <div class="card card-custom overflow-hidden">
                    <div class="p-3 bg-white border-bottom">
                        <h5 class="fw-bold mb-0"><?= __('Başvuru Durumu Yönetimi') ?></h5>
                        <small class="text-muted"><?= __('Tüm iş ve staj başvurularının aşamasını yönetin.') ?></small>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-stack">
                            <thead class="table-light small text-muted text-uppercase">
                                <tr>
                                    <th class="ps-3"><?= __('ID') ?></th>
                                    <th><?= __('Aday & İlan') ?></th>
                                    <th><?= __('Tarih') ?></th>
                                    <th><?= __('Durum Güncelle') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applications as $app): ?>
                                    <tr>
                                        <td class="ps-3 fw-bold text-muted" data-label="<?= __('ID') ?>">#<?= (int)$app['id'] ?></td>
                                        <td class="stack-primary">
                                            <div class="fw-bold"><?= htmlspecialchars($app['applicant_name'] ?? ('Aday #' . $app['applicant_user_id'])) ?></div>
                                            <div class="small text-muted">
                                                <?= __('İlan:') ?> <a href="/jobs/<?= (int)$app['job_posting_id'] ?>" class="text-decoration-none"><?= htmlspecialchars(__field($app, 'job_title') ?: ('#' . $app['job_posting_id'])) ?></a>
                                                (<?= htmlspecialchars($app['job_company'] ?? $app['company_name'] ?? '') ?>)
                                            </div>
                                        </td>
                                        <td class="small text-muted" data-label="<?= __('Tarih') ?>"><?= !empty($app['applied_at']) ? htmlspecialchars(date('d.m.Y H:i', strtotime($app['applied_at']))) : '—' ?></td>
                                        <td class="stack-block" data-label="<?= __('Durum Güncelle') ?>">
                                            <form action="/admin/applications/<?= (int)$app['id'] ?>/status" method="POST" class="d-flex gap-2 align-items-center"><?= \App\Core\Security::csrfField() ?>
                                                <select name="status" class="form-select form-select-sm" style="width: 150px;">
                                                    <?php foreach (['applied', 'reviewing', 'interview', 'accepted', 'rejected', 'withdrawn'] as $st): ?>
                                                        <option value="<?= $st ?>" <?= (($app['status'] ?? '') === $st) ? 'selected' : '' ?>><?= htmlspecialchars(ui_application_status($st)[1]) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold"><?= __('Kaydet') ?></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($applications)): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-4"><?= __('Sistemde henüz başvuru kaydı bulunmuyor.') ?></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php $pager = $appPager; $pagerFragment = 'apps-tab'; $pagerClass = 'px-3 py-2 border-top'; include __DIR__ . '/../partials/pagination.php'; ?>
                </div>
            </div>

            <!-- 4. HATA GÜNLÜKLERİ -->
            <div class="tab-pane fade" id="logs-pane" role="tabpanel">
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold mb-0"><i class="bi bi-journal-text" aria-hidden="true"></i> <?= __('Son Sistem Hata Günlükleri (') ?><code>logs/error.logs</code>)</h5>
                            <small class="text-muted"><?= __('4xx ve 5xx Guardian katmanlarının kaydettiği son 15 olay.') ?></small>
                        </div>
                        <a href="/api/health" target="_blank" class="btn btn-outline-success btn-sm"><i class="bi bi-circle-fill" aria-hidden="true"></i> <?= __('Sağlık Kontrolü') ?></a>
                    </div>
                    <div class="log-box">
                        <?php if (!empty($errorLogs)): ?>
                            <?php foreach ($errorLogs as $line): ?>
                                <div class="mb-1 border-bottom border-secondary border-opacity-25 pb-1"><?= htmlspecialchars($line) ?></div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-success"><i class="bi bi-check-circle" aria-hidden="true"></i> <?= __('Henüz kaydedilmiş 4xx/5xx hata kaydı bulunmuyor.') ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 6. VERİTABANI YEDEKLERİ (Hafta 13 - Canlı Ortam Sağlamlığı) -->
            <div class="tab-pane fade" id="backups-pane" role="tabpanel">
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
                        <div>
                            <h5 class="fw-bold mb-1"><i class="bi bi-floppy" aria-hidden="true"></i> <?= __('Veritabanı Yedekleri (') ?><code>data/backups</code>)</h5>
                            <small class="text-muted d-block">
                                <?= __('Her deploy\'da migrasyonlardan önce otomatik (') ?><strong><?= __('pre-deploy') ?></strong><?= __('), Coolify zamanlanmış göreviyle günlük (') ?><strong><?= __('daily') ?></strong><?= __(') veya buradan elle (') ?><strong><?= __('manual') ?></strong><?= __(') alınır.
                                Saklama: günlük 14 · deploy öncesi 7 · elle 10.') ?>

                            </small>
                            <small class="text-danger d-block mt-1"><i class="bi bi-lock" aria-hidden="true"></i> <?= __('Yedekler e-postalar ve parola özetleri içerir; indirdiğiniz dosyayı güvenli bir yerde saklayın.') ?></small>
                        </div>
                        <form action="/admin/backups" method="POST"><?= \App\Core\Security::csrfField() ?>
                            <button type="submit" class="btn btn-primary btn-sm fw-semibold" data-loading-text="<?= __('Yedek alınıyor...') ?>"><i class="bi bi-floppy" aria-hidden="true"></i> <?= __('Şimdi Yedek Al') ?></button>
                        </form>
                    </div>
                    <?php if (!empty($backups)): ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light small text-muted">
                                    <tr><th><?= __('Dosya') ?></th><th><?= __('Tür') ?></th><th><?= __('Tarih') ?></th><th class="text-end"><?= __('Boyut') ?></th><th></th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($backups as $b): ?>
                                        <?php $bClass = ['daily' => 'bg-success-subtle text-success', 'pre-deploy' => 'bg-primary-subtle text-primary'][$b['label']] ?? 'bg-secondary-subtle text-secondary'; ?>
                                        <tr>
                                            <td><code class="small"><?= htmlspecialchars($b['name']) ?></code></td>
                                            <td><span class="badge <?= $bClass ?>"><?= htmlspecialchars($b['label']) ?></span></td>
                                            <td class="small text-muted text-nowrap"><?= htmlspecialchars(date('d.m.Y H:i', strtotime($b['created_at']))) ?></td>
                                            <td class="small text-end text-nowrap"><?= number_format($b['size'] / 1024, 1, ',', '.') ?> <?= __('KB') ?></td>
                                            <td class="text-end"><a href="/admin/backups/<?= rawurlencode($b['name']) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-download" aria-hidden="true"></i> <?= __('İndir') ?></a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small mb-0"><?= __('Henüz yedek yok. İlk yedeği "Şimdi Yedek Al" ile oluşturabilirsiniz.') ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 5. MAILTRAP ENTEGRASYONU & TESTİ (OUT SERVICE) -->
            <div class="tab-pane fade" id="mail-pane" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-5">
                        <div class="card card-custom p-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold mb-0"><i class="bi bi-envelope" aria-hidden="true"></i> <?= __('Mailtrap Bağlantı Durumu') ?></h5>
                                <?php if (!empty($mailStatus['configured'])): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle"><?= __('● Aktif') ?></span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-hourglass-split" aria-hidden="true"></i> <?= __('Fallback Log') ?></span>
                                <?php endif; ?>
                            </div>
                            <ul class="list-group list-group-flush small mb-3">
                                <li class="list-group-item px-0 d-flex justify-content-between">
                                    <span class="text-muted"><?= __('Sürücü (Driver):') ?></span>
                                    <code><?= htmlspecialchars($mailStatus['driver'] ?? 'log-fallback') ?></code>
                                </li>
                                <li class="list-group-item px-0 d-flex justify-content-between gap-3">
                                    <span class="text-muted text-nowrap"><?= str_contains($mailStatus['driver'] ?? '', 'api') ? __('API Uç Noktası:') : (($mailStatus['driver'] ?? '') === 'mailtrap-smtp' ? __('SMTP Host & Port:') : __('Hedef:')) ?></span>
                                    <code class="text-end text-break"><?= htmlspecialchars($mailStatus['endpoint'] ?? '') ?></code>
                                </li>
                                <li class="list-group-item px-0 d-flex justify-content-between gap-3">
                                    <span class="text-muted text-nowrap"><?= __('Kimlik Bilgisi:') ?></span>
                                    <code class="text-end text-break"><?= htmlspecialchars($mailStatus['credential'] ?? __('Tanımsız (.env)')) ?></code>
                                </li>
                                <li class="list-group-item px-0 d-flex justify-content-between">
                                    <span class="text-muted"><?= __('Gönderici (From):') ?></span>
                                    <code><?= htmlspecialchars($mailStatus['from_address'] ?? '') ?></code>
                                </li>
                            </ul>
                            <?php if (empty($mailStatus['configured'])): ?>
                                <div class="alert alert-warning small mb-0">
                                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <code>.env</code> <?= __('dosyasına Mailtrap Sandbox bilgilerinizi (') ?><code>MAIL_USERNAME</code> & <code>MAIL_PASSWORD</code> <?= __('veya') ?> <code>MAILTRAP_API_TOKEN</code><?= __(') eklediğinizde e-postalar doğrudan Mailtrap gelen kutunuza düşer.') ?>

                                </div>
                            <?php else: ?>
                                <div class="alert alert-info small mb-0">
                                    <i class="bi bi-check-circle" aria-hidden="true"></i> <?= __('Kayıt olma, şifre sıfırlama, ilana başvuru ve rol değişikliği işlemlerinde e-postalar otomatik olarak Mailtrap\'e iletilir.') ?>

                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card card-custom p-4 mb-4">
                            <h5 class="fw-bold mb-1"><i class="bi bi-rocket-takeoff" aria-hidden="true"></i> <?= __('Mailtrap Test E-Postası Gönder') ?></h5>
                            <p class="text-muted small mb-3"><code>MailtrapService::sendTestEmail()</code> <?= __('metodunu canlı olarak tetikleyin.') ?></p>
                            <form action="/admin/mail/test" method="POST" class="row g-3"><?= \App\Core\Security::csrfField() ?>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold"><?= __('Alıcı E-Posta *') ?></label>
                                    <input type="email" name="to_email" class="form-control" required value="<?= htmlspecialchars($adminUser['email'] ?? 'bugrakaratas@alumni.iu.edu.tr') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold"><?= __('Konu') ?></label>
                                    <input type="text" name="subject" class="form-control" value="Mailtrap Canlı Testi · Alumni Tracking">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold"><?= __('Mesaj İçeriği') ?></label>
                                    <textarea name="message" class="form-control" rows="2">İstanbul Üniversitesi Alumni Tracking System MailtrapService entegrasyon testi.</textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary fw-semibold px-4"><i class="bi bi-send" aria-hidden="true"></i> <?= __('Test E-Postası Gönder') ?></button>
                                </div>
                            </form>
                        </div>

                        <div class="card card-custom p-4">
                            <h6 class="fw-bold mb-2"><i class="bi bi-journal-text" aria-hidden="true"></i> <?= __('E-Posta Gönderim Günlüğü (') ?><code>logs/mail.log</code>)</h6>
                            <div class="log-box" style="max-height: 180px;">
                                <?php if (!empty($mailLogs)): ?>
                                    <?php foreach ($mailLogs as $ml): ?>
                                        <div class="mb-1 border-bottom border-secondary border-opacity-25 pb-1"><?= htmlspecialchars($ml) ?></div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-white-50"><?= __('Henüz gönderilmiş bir e-posta kaydı yok.') ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Admin Yeni Kullanıcı Modalı -->
    <div class="modal fade" id="adminAddUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form action="/admin/users" method="POST"><?= \App\Core\Security::csrfField() ?>
                    <div class="modal-header bg-primary text-white rounded-top-4">
                        <h5 class="modal-title fw-bold"><i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Rol Atamalı Yeni Kullanıcı Ekle') ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= __('Kapat') ?>"></button>
                    </div>
                    <div class="modal-body p-4 row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold"><?= __('Ad Soyad *') ?></label>
                            <input type="text" name="name" class="form-control" required placeholder="<?= __('Örn: Dr. Zeynep Kaya') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold"><?= __('E-Posta Adresi *') ?></label>
                            <input type="email" name="email" class="form-control" required placeholder="<?= __('ornek@iu.edu.tr') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold"><?= __('Sistem Rolü') ?></label>
                            <select name="role" class="form-select">
                                <option value="alumnus"><?= htmlspecialchars(ui_role_label('alumnus')) ?></option>
                                <option value="student"><?= htmlspecialchars(ui_role_label('student')) ?></option>
                                <option value="faculty"><?= htmlspecialchars(ui_role_label('faculty')) ?></option>
                                <option value="admin"><?= htmlspecialchars(ui_role_label('admin')) ?></option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold"><?= __('Hesap Durumu') ?></label>
                            <select name="status" class="form-select">
                                <option value="active"><?= __('Aktif') ?></option>
                                <option value="pending"><?= __('Onay Bekliyor') ?></option>
                                <option value="suspended"><?= __('Askıda') ?></option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold"><?= __('Bölüm') ?></label>
                            <input type="text" name="department" class="form-control" value="Yönetim Bilişim Sistemleri">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold"><?= __('Mezuniyet Yılı') ?></label>
                            <input type="number" name="graduationYear" class="form-control" placeholder="2025">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold"><?= __('Başlangıç Parolası (Opsiyonel, boşsa Alumni2026!)') ?></label>
                            <input type="text" name="password" class="form-control" placeholder="<?= __('Alumni2026!') ?>">
                        </div>
                    </div>
                    <div class="modal-footer bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><?= __('İptal') ?></button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold"><?= __('Kullanıcıyı Oluştur') ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // URL hash'e göre ilgili sekmeyi (#jobs-tab, #apps-tab, #logs-tab) otomatik aç
        document.addEventListener('DOMContentLoaded', () => {
            const hash = window.location.hash;
            if (hash) {
                const trigger = document.querySelector(`button[id="${hash.substring(1)}"]`);
                if (trigger) {
                    new bootstrap.Tab(trigger).show();
                }
            }
        });
    </script>
</body>
</html>
