<?php
/**
 * İlan Düzenleme (Hafta 14 geri bildirim): İlan sahibi (veya admin) başlığı, maaşı, açıklamayı,
 * İngilizce sürümü, son başvuru tarihini ve durumu web arayüzünden günceller; ilanı silebilir.
 * $old: formda gösterilecek değerler (ilk açılışta ilanın kendisi, hata sonrası gönderilen veri)
 */
include_once __DIR__ . '/../partials/ui_helpers.php';
$v = static fn (string $key): string => htmlspecialchars((string)($old[$key] ?? ''));
$sel = static fn (string $key, string $value): string => ((string)($old[$key] ?? '') === $value) ? ' selected' : '';
$err = static fn (string $key): string => !empty($errors[$key])
    ? '<div class="invalid-feedback d-block">' . htmlspecialchars($errors[$key]) . '</div>' : '';
$bad = static fn (string $key): string => !empty($errors[$key]) ? ' is-invalid' : '';
// Maaş: veritabanındaki 5200.0 değeri formda 5200 olarak görünür
$num = static fn (string $key): string => is_numeric($old[$key] ?? null) ? (string)(0 + $old[$key]) : htmlspecialchars((string)($old[$key] ?? ''));
$hasEnglish = trim((string)($old['title_en'] ?? '') . ($old['description_en'] ?? '') . ($old['requirements_en'] ?? '')) !== '';
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('İlanı Düzenle · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; color: #0f172a; }
        .navbar-custom { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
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
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
        }
        .form-section-title { font-size: 0.75rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #64748b; }
    </style>
</head>
<body>

    <?php $navbarId = 'jobEditNav'; include __DIR__ . '/../partials/navbar.php'; ?>

    <header class="page-header">
        <div class="container">
            <a href="/my-jobs" class="text-white text-decoration-none small opacity-75"><i class="bi bi-arrow-left" aria-hidden="true"></i> <?= __('İlanlarım') ?></a>
            <h1 class="h2 fw-bold mb-1 mt-2"><i class="bi bi-pencil-square" aria-hidden="true"></i> <?= __('İlanı Düzenle') ?></h1>
            <p class="mb-0 opacity-75 small"><?= htmlspecialchars($job['title']) ?> · <?= htmlspecialchars($job['company_name']) ?></p>
        </div>
    </header>

    <main id="main" class="container pb-5" style="position: relative; z-index: 2; max-width: 920px;">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger mb-4 rounded-3 shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= __('Lütfen işaretli alanları düzeltin.') ?>
            </div>
        <?php endif; ?>

        <form action="/my-jobs/<?= (int)$job['id'] ?>/edit" method="POST" class="card card-custom p-4 mb-4" novalidate>
            <?= \App\Core\Security::csrfField() ?>

            <div class="form-section-title mb-3"><?= __('Temel Bilgiler') ?></div>
            <div class="row g-3 mb-4">
                <div class="col-md-7">
                    <label class="form-label fw-semibold small" for="title"><?= __('İlan Başlığı') ?> <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="title" class="form-control<?= $bad('title') ?>" value="<?= $v('title') ?>" maxlength="120" required>
                    <?= $err('title') ?>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold small" for="company_name"><?= __('Şirket / Kurum') ?> <span class="text-danger">*</span></label>
                    <input type="text" name="company_name" id="company_name" class="form-control<?= $bad('company_name') ?>" value="<?= $v('company_name') ?>" maxlength="120" required>
                    <?= $err('company_name') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small" for="employment_type"><?= __('Çalışma Şekli') ?></label>
                    <select name="employment_type" id="employment_type" class="form-select<?= $bad('employment_type') ?>">
                        <?php foreach (['Tam Zamanlı', 'Yarı Zamanlı', 'Staj', 'Sözleşmeli', 'Freelance'] as $opt): ?>
                            <option value="<?= htmlspecialchars($opt) ?>"<?= $sel('employment_type', $opt) ?>><?= htmlspecialchars(__($opt)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small" for="workplace_type"><?= __('Çalışma Ortamı') ?></label>
                    <select name="workplace_type" id="workplace_type" class="form-select<?= $bad('workplace_type') ?>">
                        <?php foreach (['Ofisten', 'Hibrit', 'Uzaktan / Remote'] as $opt): ?>
                            <option value="<?= htmlspecialchars($opt) ?>"<?= $sel('workplace_type', $opt) ?>><?= htmlspecialchars(__($opt)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small" for="experience_level"><?= __('Deneyim Seviyesi') ?></label>
                    <select name="experience_level" id="experience_level" class="form-select">
                        <?php foreach (['Giriş Seviyesi', 'Orta Seviye', 'Kıdemli', 'Uzman'] as $opt): ?>
                            <option value="<?= htmlspecialchars($opt) ?>"<?= $sel('experience_level', $opt) ?>><?= htmlspecialchars(__($opt)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold small" for="location"><?= __('Lokasyon') ?></label>
                    <input type="text" name="location" id="location" class="form-control<?= $bad('location') ?>" value="<?= $v('location') ?>" maxlength="100" placeholder="<?= __('Örn: İstanbul, Türkiye') ?>">
                    <?= $err('location') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small" for="status"><?= __('Yayın Durumu') ?></label>
                    <select name="status" id="status" class="form-select<?= $bad('status') ?>">
                        <?php foreach (['active', 'closed', 'draft', 'archived'] as $opt): ?>
                            <option value="<?= $opt ?>"<?= $sel('status', $opt) ?>><?= htmlspecialchars(ui_job_status($opt)[1]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-section-title mb-3"><?= __('Maaş & Son Başvuru Tarihi') ?></div>
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <label class="form-label fw-semibold small" for="salary_min"><?= __('Min. Maaş') ?></label>
                    <input type="number" name="salary_min" id="salary_min" class="form-control<?= $bad('salary_min') . $bad('salary_range') ?>" value="<?= $num('salary_min') ?>" min="0">
                    <?= $err('salary_min') ?>
                </div>
                <div class="col-md-3 col-6">
                    <label class="form-label fw-semibold small" for="salary_max"><?= __('Maks. Maaş') ?></label>
                    <input type="number" name="salary_max" id="salary_max" class="form-control<?= $bad('salary_max') . $bad('salary_range') ?>" value="<?= $num('salary_max') ?>" min="0">
                    <?= $err('salary_max') ?>
                </div>
                <div class="col-md-2 col-5">
                    <label class="form-label fw-semibold small" for="salary_currency"><?= __('Para Birimi') ?></label>
                    <select name="salary_currency" id="salary_currency" class="form-select">
                        <option value="TRY"<?= $sel('salary_currency', 'TRY') ?>><?= __('₺ TRY') ?></option>
                        <option value="USD"<?= $sel('salary_currency', 'USD') ?>><?= __('$ USD') ?></option>
                        <option value="EUR"<?= $sel('salary_currency', 'EUR') ?>><?= __('€ EUR') ?></option>
                    </select>
                </div>
                <div class="col-md-4 col-7">
                    <label class="form-label fw-semibold small" for="deadline"><?= __('Son Başvuru Tarihi') ?></label>
                    <input type="date" name="deadline" id="deadline" class="form-control<?= $bad('deadline') ?>" value="<?= htmlspecialchars(substr((string)($old['deadline'] ?? ''), 0, 10)) ?>">
                    <?= $err('deadline') ?>
                </div>
                <?php if (!empty($errors['salary_range'])): ?>
                    <div class="col-12"><?= $err('salary_range') ?></div>
                <?php endif; ?>
                <div class="col-12">
                    <div class="form-text mt-0"><?= __('Maaşı ve son tarihi boş bırakırsanız ilanda "Belirtilmedi" görünür.') ?></div>
                </div>
            </div>

            <div class="form-section-title mb-3"><?= __('Açıklama & Başvuru') ?></div>
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <label class="form-label fw-semibold small" for="description"><?= __('İş Tanımı & Sorumluluklar') ?></label>
                    <textarea name="description" id="description" class="form-control" rows="4"><?= $v('description') ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small" for="requirements"><?= __('Aranan Nitelikler') ?></label>
                    <textarea name="requirements" id="requirements" class="form-control" rows="3"><?= $v('requirements') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="contact_email"><?= __('İletişim E-postası') ?></label>
                    <input type="email" name="contact_email" id="contact_email" class="form-control<?= $bad('contact_email') ?>" value="<?= $v('contact_email') ?>">
                    <?= $err('contact_email') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="application_url"><?= __('Başvuru Bağlantısı') ?></label>
                    <input type="url" name="application_url" id="application_url" class="form-control<?= $bad('application_url') ?>" value="<?= $v('application_url') ?>" placeholder="https://">
                    <?= $err('application_url') ?>
                </div>
            </div>

            <details class="mb-4"<?= ($hasEnglish || !empty($errors['title_en'])) ? ' open' : '' ?>>
                <summary class="fw-semibold small text-primary" style="cursor: pointer;"><i class="bi bi-translate" aria-hidden="true"></i> <?= __('İngilizce Sürüm (Opsiyonel)') ?></summary>
                <div class="row g-3 mt-1">
                    <div class="col-12">
                        <label class="form-label small" for="title_en"><?= __('İngilizce Başlık') ?></label>
                        <input type="text" name="title_en" id="title_en" class="form-control<?= $bad('title_en') ?>" value="<?= $v('title_en') ?>" maxlength="120">
                        <?= $err('title_en') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label small" for="description_en"><?= __('İngilizce Açıklama') ?></label>
                        <textarea name="description_en" id="description_en" class="form-control" rows="3"><?= $v('description_en') ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small" for="requirements_en"><?= __('İngilizce Nitelikler') ?></label>
                        <textarea name="requirements_en" id="requirements_en" class="form-control" rows="2"><?= $v('requirements_en') ?></textarea>
                    </div>
                </div>
            </details>

            <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                <a href="/my-jobs" class="btn btn-outline-secondary"><?= __('İptal') ?></a>
                <button type="submit" class="btn btn-primary fw-semibold px-4"><i class="bi bi-check2" aria-hidden="true"></i> <?= __('Değişiklikleri Kaydet') ?></button>
            </div>
        </form>

        <div class="card card-custom p-4 border-danger-subtle">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h2 class="h6 fw-bold text-danger mb-1"><i class="bi bi-trash" aria-hidden="true"></i> <?= __('İlanı Sil') ?></h2>
                    <p class="small text-muted mb-0"><?= __('İlan ve bu ilana gelen tüm başvurular kalıcı olarak silinir. Yalnızca yayından kaldırmak istiyorsanız durumu "Kapandı" yapın.') ?></p>
                </div>
                <form action="/my-jobs/<?= (int)$job['id'] ?>/delete" method="POST"
                      data-confirm="<?= htmlspecialchars(__('"{title}" ilanı ve gelen tüm başvurular kalıcı olarak silinecek. Bu işlem geri alınamaz.', ['title' => $job['title']])) ?>"
                      data-confirm-ok="<?= htmlspecialchars(__('Evet, Sil')) ?>">
                    <?= \App\Core\Security::csrfField() ?>
                    <button type="submit" class="btn btn-outline-danger fw-semibold"><?= __('İlanı Sil') ?></button>
                </form>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
