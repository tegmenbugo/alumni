<?php
/**
 * Duyuru yayınlama / düzenleme formu (Hafta 14). $announcement null ise yeni duyuru.
 * $old: formdaki değerler. $errors: alan -> mesaj.
 */
include_once __DIR__ . '/../partials/ui_helpers.php';
$errors = $errors ?? [];
$isEdit = !empty($announcement);
$v = static fn (string $key): string => htmlspecialchars((string)($old[$key] ?? ''));
$sel = static fn (string $key, string $value): string => ((string)($old[$key] ?? '') === $value) ? ' selected' : '';
$err = static fn (string $key): string => !empty($errors[$key])
    ? '<div class="invalid-feedback d-block">' . htmlspecialchars($errors[$key]) . '</div>' : '';
$bad = static fn (string $key): string => !empty($errors[$key]) ? ' is-invalid' : '';
$hasEnglish = trim((string)($old['title_en'] ?? '') . ($old['body_en'] ?? '')) !== '' || isset($errors['title_en']) || isset($errors['body_en']);
$action = $isEdit ? '/announcements/' . (int)$announcement['id'] . '/edit' : '/announcements';
$back = $isEdit ? '/announcements/' . (int)$announcement['id'] : '/announcements';
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? __('Duyuruyu Düzenle · Alumni Tracking System') : __('Duyuru Yayınla · Alumni Tracking System') ?></title>
    <meta name="robots" content="noindex">
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; color: #0f172a; }
        .navbar-custom { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
        .page-header {
            background: var(--brand-hero);
            color: #ffffff;
            padding: 36px 0 54px;
            border-radius: 0 0 24px 24px;
            margin-bottom: -28px;
        }
        .card-custom { background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04); }
        .form-section-title { font-size: 0.75rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #64748b; }
    </style>
</head>
<body>

    <?php $navbarId = 'announcementFormNav'; include __DIR__ . '/../partials/navbar.php'; ?>

    <header class="page-header">
        <div class="container" style="max-width: 820px;">
            <a href="<?= $back ?>" class="text-white text-decoration-none small opacity-75"><i class="bi bi-arrow-left" aria-hidden="true"></i> <?= $isEdit ? __('Duyuruya dön') : __('Duyurular') ?></a>
            <h1 class="h2 fw-bold mb-1 mt-2">
                <i class="bi <?= $isEdit ? 'bi-pencil-square' : 'bi-megaphone' ?>" aria-hidden="true"></i>
                <?= $isEdit ? __('Duyuruyu Düzenle') : __('Duyuru Yayınla') ?>
            </h1>
            <p class="mb-0 opacity-75 small"><?= $isEdit ? htmlspecialchars($announcement['title']) : __('Duyurular herkese açıktır ve yayınlandığı anda listede görünür.') ?></p>
        </div>
    </header>

    <main id="main" class="container pb-5" style="position: relative; z-index: 2; max-width: 820px;">
        <?php if ($errors): ?>
            <div class="alert alert-danger mb-4 rounded-3 shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= __('Lütfen işaretli alanları düzeltin.') ?>
            </div>
        <?php endif; ?>

        <form action="<?= $action ?>" method="POST" class="card card-custom p-4 mb-4" novalidate>
            <?= \App\Core\Security::csrfField() ?>

            <div class="row g-3 mb-4">
                <div class="col-12">
                    <label class="form-label fw-semibold small" for="title"><?= __('Başlık') ?> <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="title" class="form-control<?= $bad('title') ?>" value="<?= $v('title') ?>" maxlength="150" required>
                    <?= $err('title') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="category"><?= __('Kategori') ?></label>
                    <select name="category" id="category" class="form-select<?= $bad('category') ?>">
                        <?php foreach (\App\Models\Announcement::CATEGORIES as $key => $label): ?>
                            <option value="<?= $key ?>"<?= $sel('category', $key) ?>><?= htmlspecialchars(__($label)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $err('category') ?>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_pinned" id="is_pinned" value="1"<?= !empty($old['is_pinned']) ? ' checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="is_pinned"><i class="bi bi-pin-angle" aria-hidden="true"></i> <?= __('En üste sabitle') ?></label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small" for="body"><?= __('Duyuru Metni') ?> <span class="text-danger">*</span></label>
                    <textarea name="body" id="body" rows="8" class="form-control<?= $bad('body') ?>" maxlength="5000" required><?= $v('body') ?></textarea>
                    <div class="form-text"><?= __('Düz metin. Satır sonları korunur.') ?></div>
                    <?= $err('body') ?>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small" for="link_url"><?= __('Ayrıntılar bağlantısı (isteğe bağlı)') ?></label>
                    <input type="url" name="link_url" id="link_url" class="form-control<?= $bad('link_url') ?>" value="<?= $v('link_url') ?>" maxlength="255" placeholder="https://">
                    <?= $err('link_url') ?>
                </div>
            </div>

            <details class="mb-4"<?= $hasEnglish ? ' open' : '' ?>>
                <summary class="form-section-title mb-3" style="cursor: pointer;"><?= __('İngilizce Sürüm (isteğe bağlı)') ?></summary>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold small" for="title_en"><?= __('Başlık (İngilizce)') ?></label>
                        <input type="text" name="title_en" id="title_en" class="form-control<?= $bad('title_en') ?>" value="<?= $v('title_en') ?>" maxlength="150" lang="en">
                        <?= $err('title_en') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small" for="body_en"><?= __('Duyuru Metni (İngilizce)') ?></label>
                        <textarea name="body_en" id="body_en" rows="5" class="form-control<?= $bad('body_en') ?>" maxlength="5000" lang="en"><?= $v('body_en') ?></textarea>
                        <?= $err('body_en') ?>
                    </div>
                    <div class="col-12 form-text mt-0"><?= __('Boş bırakılırsa İngilizce arayüzde Türkçe metin gösterilir.') ?></div>
                </div>
            </details>

            <div class="d-flex flex-wrap gap-2 justify-content-end">
                <a href="<?= $back ?>" class="btn btn-outline-secondary"><?= __('Vazgeç') ?></a>
                <button type="submit" class="btn btn-primary fw-semibold px-4">
                    <?= $isEdit ? '<i class="bi bi-check2" aria-hidden="true"></i> ' . __('Değişiklikleri Kaydet') : '<i class="bi bi-send" aria-hidden="true"></i> ' . __('Duyuruyu Yayınla') ?>
                </button>
            </div>
        </form>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
