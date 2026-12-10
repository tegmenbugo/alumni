<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('İlanlarım & Gelen Başvurular · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-navy: #1e3a8a;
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
        }
        .page-header {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: #ffffff;
            padding: 36px 0 54px;
            border-radius: 0 0 24px 24px;
            margin-bottom: -28px;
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

    <?php $navbarId = 'myJobsNav'; include __DIR__ . '/../partials/navbar.php'; ?>

    <header class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-1 rounded-pill mb-2">
                        <i class="bi bi-person" aria-hidden="true"></i> <?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars(ui_role_label($user['role'] ?? null)) ?>)
                    </span>
                    <h1 class="h2 fw-bold mb-1"><i class="bi bi-clipboard" aria-hidden="true"></i> <?= __('Yayınladığım İlanlar & Aday Değerlendirme') ?></h1>
                    <p class="mb-0 opacity-75 small"><?= __('Kendi açtığınız ilanların yayın durumunu yönetin ve aday başvurularını değerlendirin.') ?></p>
                </div>
                <a href="/jobs?new=1" class="btn btn-light btn-sm fw-bold text-primary px-3"><?= __('+ Yeni İlan Yayınla') ?></a>
            </div>
        </div>
    </header>

    <main id="main" class="container pb-5" style="position: relative; z-index: 2;">
        <?php if (!empty($flashSuccess)): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4 rounded-3 shadow-sm">
                <?= htmlspecialchars($flashSuccess) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($flashError)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4 rounded-3 shadow-sm">
                <?= htmlspecialchars($flashError) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($myJobs)): ?>
            <div class="d-flex flex-column gap-4">
                <?php foreach ($myJobs as $job): ?>
                    <div class="card card-custom p-4">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 border-bottom">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <h5 class="fw-bold mb-0">
                                        <a href="/jobs/<?= (int)$job['id'] ?>" class="text-decoration-none text-dark">
                                            <?= htmlspecialchars(__field($job, 'title')) ?>
                                        </a>
                                    </h5>
                                    <span class="badge bg-primary-subtle text-primary"><?= htmlspecialchars(__($job['employment_type'] ?? 'Tam Zamanlı')) ?></span>
                                    <?php if (\App\Models\JobPosting::isExpired($job)): ?>
                                        <span class="badge bg-secondary-subtle text-secondary" title="<?= __('İlan listelerde görünmüyor ve başvuru almıyor. Düzenleyerek yeni bir tarih verebilirsiniz.') ?>"><i class="bi bi-hourglass-bottom" aria-hidden="true"></i> <?= __('Süresi doldu') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted">
                                    <?= ui_company_icon($job['company_name']) ?> <?= htmlspecialchars($job['company_name']) ?> · <i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars(__place($job['location'] ?? 'İstanbul')) ?> ·
                                    <i class="bi bi-inbox" aria-hidden="true"></i> <strong><?= count($job['applications']) ?></strong> <?= __('Başvuru') ?>

                                </div>
                            </div>
                            <div class="d-flex gap-2 align-items-center flex-wrap">
                                <form action="/my-jobs/<?= (int)$job['id'] ?>/status" method="POST" class="d-flex gap-2 align-items-center"><?= \App\Core\Security::csrfField() ?>
                                    <select name="status" class="form-select form-select-sm" style="width: 130px;" aria-label="<?= __('Yayın Durumu') ?>">
                                        <?php foreach (['active', 'closed', 'draft', 'archived'] as $jobSt): ?>
                                            <option value="<?= $jobSt ?>" <?= (($job['status'] ?? '') === $jobSt) ? 'selected' : '' ?>><?= htmlspecialchars(ui_job_status($jobSt)[1]) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold"><?= __('Durumu Kaydet') ?></button>
                                </form>
                                <a href="/my-jobs/<?= (int)$job['id'] ?>/edit" class="btn btn-sm btn-outline-secondary fw-semibold"><i class="bi bi-pencil" aria-hidden="true"></i> <?= __('Düzenle') ?></a>
                                <form action="/my-jobs/<?= (int)$job['id'] ?>/delete" method="POST"
                                      data-confirm="<?= htmlspecialchars(__('"{title}" ilanı ve gelen tüm başvurular kalıcı olarak silinecek. Bu işlem geri alınamaz.', ['title' => $job['title']])) ?>"
                                      data-confirm-ok="<?= htmlspecialchars(__('Evet, Sil')) ?>">
                                    <?= \App\Core\Security::csrfField() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= __('İlanı Sil') ?>" aria-label="<?= __('İlanı Sil') ?>"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                </form>
                            </div>
                        </div>

                        <!-- Bu İlana Gelen Başvurular -->
                        <div class="pt-3">
                            <h6 class="small fw-bold text-muted text-uppercase mb-2"><?= __('Gelen Başvurular') ?></h6>
                            <?php if (!empty($job['applications'])): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead class="table-light small">
                                            <tr>
                                                <th><?= __('Aday') ?></th>
                                                <th><?= __('Ön Yazı') ?></th>
                                                <th><?= __('Değerlendirme Aşaması') ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($job['applications'] as $app): ?>
                                                <tr>
                                                    <td>
                                                        <div class="fw-semibold"><?= htmlspecialchars($app['applicant_name'] ?? ('Aday #' . $app['applicant_user_id'])) ?></div>
                                                        <div class="small text-muted"><?= htmlspecialchars($app['applicant_email'] ?? '') ?></div>
                                                    </td>
                                                    <td class="small text-secondary"><?= htmlspecialchars($app['cover_letter'] ?? '—') ?></td>
                                                    <td>
                                                        <form action="/my-jobs/<?= (int)$job['id'] ?>/applications/<?= (int)$app['id'] ?>/status" method="POST" class="d-flex gap-2 align-items-center"><?= \App\Core\Security::csrfField() ?>
                                                            <select name="status" class="form-select form-select-sm" style="width: 145px;">
                                                                <?php foreach (['applied', 'reviewing', 'interview', 'accepted', 'rejected'] as $st): ?>
                                                                    <option value="<?= $st ?>" <?= (($app['status'] ?? '') === $st) ? 'selected' : '' ?>><?= htmlspecialchars(ui_application_status($st)[1]) ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <button type="submit" class="btn btn-sm btn-outline-success"><?= __('Güncelle') ?></button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted small mb-0"><?= __('Bu ilana henüz başvuru gelmedi.') ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card card-custom p-5 text-center text-muted">
                <div class="fs-1 mb-2"><i class="bi bi-briefcase" aria-hidden="true"></i></div>
                <h5><?= __('Henüz yayınladığınız bir iş ilanı bulunmuyor.') ?></h5>
                <p class="small mb-3"><?= __('Mezun ve akademisyen hesabınızla kariyer fırsatları oluşturabilirsiniz.') ?></p>
                <div><a href="/jobs?new=1" class="btn btn-primary btn-sm px-4"><?= __('+ İlk İlanımı Yayınla') ?></a></div>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
