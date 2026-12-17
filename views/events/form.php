<?php
/**
 * Etkinlik oluşturma / düzenleme formu (Hafta 14). $event null ise yeni etkinlik.
 * $old: formdaki değerler (ilk açılışta etkinliğin kendisi, hata sonrası gönderilen veri). $errors: alan -> mesaj.
 * Yer alanı yüz yüze/hibritte, bağlantı alanı çevrim içi/hibritte gösterilir (JS kapalıysa ikisi de görünür).
 */
include_once __DIR__ . '/../partials/ui_helpers.php';
$errors = $errors ?? [];
$isEdit = !empty($event);
$v = static fn (string $key): string => htmlspecialchars((string)($old[$key] ?? ''));
$sel = static fn (string $key, string $value): string => ((string)($old[$key] ?? '') === $value) ? ' selected' : '';
$err = static fn (string $key): string => !empty($errors[$key])
    ? '<div class="invalid-feedback d-block">' . htmlspecialchars($errors[$key]) . '</div>' : '';
$bad = static fn (string $key): string => !empty($errors[$key]) ? ' is-invalid' : '';
$hasEnglish = trim((string)($old['title_en'] ?? '') . ($old['description_en'] ?? '')) !== '' || isset($errors['title_en']) || isset($errors['description_en']);
$action = $isEdit ? '/events/' . (int)$event['id'] . '/edit' : '/events';
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? __('Etkinliği Düzenle · Alumni Tracking System') : __('Etkinlik Oluştur · Alumni Tracking System') ?></title>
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

    <?php $navbarId = 'eventFormNav'; include __DIR__ . '/../partials/navbar.php'; ?>

    <header class="page-header">
        <div class="container" style="max-width: 920px;">
            <a href="<?= $isEdit ? '/events/' . (int)$event['id'] : '/events' ?>" class="text-white text-decoration-none small opacity-75"><i class="bi bi-arrow-left" aria-hidden="true"></i> <?= $isEdit ? __('Etkinliğe dön') : __('Etkinlikler') ?></a>
            <h1 class="h2 fw-bold mb-1 mt-2">
                <i class="bi <?= $isEdit ? 'bi-pencil-square' : 'bi-calendar-plus' ?>" aria-hidden="true"></i>
                <?= $isEdit ? __('Etkinliği Düzenle') : __('Etkinlik Oluştur') ?>
            </h1>
            <p class="mb-0 opacity-75 small">
                <?= $isEdit ? htmlspecialchars($event['title']) : __('Etkinlik yayınlandığında herkes görebilir. Giriş yapan kullanıcılar katılacaklarını bildirebilir.') ?>
            </p>
        </div>
    </header>

    <main id="main" class="container pb-5" style="position: relative; z-index: 2; max-width: 920px;">
        <?php if ($errors): ?>
            <div class="alert alert-danger mb-4 rounded-3 shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= __('Lütfen işaretli alanları düzeltin.') ?>
            </div>
        <?php endif; ?>

        <form action="<?= $action ?>" method="POST" class="card card-custom p-4 mb-4" novalidate>
            <?= \App\Core\Security::csrfField() ?>

            <div class="form-section-title mb-3"><?= __('Temel Bilgiler') ?></div>
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <label class="form-label fw-semibold small" for="title"><?= __('Etkinlik Adı') ?> <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="title" class="form-control<?= $bad('title') ?>" value="<?= $v('title') ?>" maxlength="120" required placeholder="<?= __('Örn: Yıl Sonu Mezun Buluşması') ?>">
                    <?= $err('title') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="event_type"><?= __('Etkinlik Türü') ?></label>
                    <select name="event_type" id="event_type" class="form-select<?= $bad('event_type') ?>">
                        <?php foreach (\App\Models\Event::TYPES as $key => $label): ?>
                            <option value="<?= $key ?>"<?= $sel('event_type', $key) ?>><?= htmlspecialchars(__($label)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $err('event_type') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="format"><?= __('Katılım Biçimi') ?></label>
                    <select name="format" id="format" class="form-select<?= $bad('format') ?>">
                        <?php foreach (\App\Models\Event::FORMATS as $key => $label): ?>
                            <option value="<?= $key ?>"<?= $sel('format', $key) ?>><?= htmlspecialchars(__($label)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $err('format') ?>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small" for="description"><?= __('Açıklama') ?> <span class="text-danger">*</span></label>
                    <textarea name="description" id="description" rows="6" class="form-control<?= $bad('description') ?>" maxlength="5000" required placeholder="<?= __('Etkinlikte neler olacak, kimler konuşacak, kimler katılabilir?') ?>"><?= $v('description') ?></textarea>
                    <?= $err('description') ?>
                </div>
            </div>

            <div class="form-section-title mb-3"><?= __('Zaman ve Yer') ?></div>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="starts_at"><?= __('Başlangıç') ?> <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="starts_at" id="starts_at" class="form-control<?= $bad('starts_at') ?>" value="<?= $v('starts_at') ?>" min="<?= htmlspecialchars($minStart ?? '') ?>" required>
                    <?= $err('starts_at') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="ends_at"><?= __('Bitiş (isteğe bağlı)') ?></label>
                    <input type="datetime-local" name="ends_at" id="ends_at" class="form-control<?= $bad('ends_at') ?>" value="<?= $v('ends_at') ?>">
                    <?= $err('ends_at') ?>
                </div>
                <div class="col-12">
                    <div class="form-text mt-0"><i class="bi bi-info-circle" aria-hidden="true"></i> <?= __('Saatler İstanbul saatine göredir.') ?></div>
                </div>
                <div class="col-md-8" data-format-field="place">
                    <label class="form-label fw-semibold small" for="location"><?= __('Yer') ?></label>
                    <input type="text" name="location" id="location" class="form-control<?= $bad('location') ?>" value="<?= $v('location') ?>" maxlength="150" placeholder="<?= __('Örn: Beyazıt Merkez Kampüsü, Fatih') ?>">
                    <?= $err('location') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small" for="capacity"><?= __('Kontenjan (isteğe bağlı)') ?></label>
                    <input type="number" name="capacity" id="capacity" class="form-control<?= $bad('capacity') ?>" value="<?= $v('capacity') ?>" min="1" max="10000" inputmode="numeric" placeholder="<?= __('Sınırsız') ?>">
                    <?= $err('capacity') ?>
                </div>
                <div class="col-12" data-format-field="online">
                    <label class="form-label fw-semibold small" for="online_url"><?= __('Çevrim içi katılım bağlantısı') ?></label>
                    <input type="url" name="online_url" id="online_url" class="form-control<?= $bad('online_url') ?>" value="<?= $v('online_url') ?>" maxlength="255" placeholder="https://">
                    <div class="form-text"><?= __('Bağlantı yalnızca etkinliğe kayıt olanlara gösterilir.') ?></div>
                    <?= $err('online_url') ?>
                </div>
            </div>

            <details class="mb-4"<?= $hasEnglish ? ' open' : '' ?>>
                <summary class="form-section-title mb-3" style="cursor: pointer;"><?= __('İngilizce Sürüm (isteğe bağlı)') ?></summary>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold small" for="title_en"><?= __('Etkinlik Adı (İngilizce)') ?></label>
                        <input type="text" name="title_en" id="title_en" class="form-control<?= $bad('title_en') ?>" value="<?= $v('title_en') ?>" maxlength="120" lang="en">
                        <?= $err('title_en') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small" for="description_en"><?= __('Açıklama (İngilizce)') ?></label>
                        <textarea name="description_en" id="description_en" rows="4" class="form-control<?= $bad('description_en') ?>" maxlength="5000" lang="en"><?= $v('description_en') ?></textarea>
                        <?= $err('description_en') ?>
                    </div>
                    <div class="col-12 form-text mt-0"><?= __('Boş bırakılırsa İngilizce arayüzde Türkçe metin gösterilir.') ?></div>
                </div>
            </details>

            <div class="d-flex flex-wrap gap-2 justify-content-end">
                <a href="<?= $isEdit ? '/events/' . (int)$event['id'] : '/events' ?>" class="btn btn-outline-secondary"><?= __('Vazgeç') ?></a>
                <button type="submit" class="btn btn-primary fw-semibold px-4">
                    <?= $isEdit ? '<i class="bi bi-check2" aria-hidden="true"></i> ' . __('Değişiklikleri Kaydet') : '<i class="bi bi-send" aria-hidden="true"></i> ' . __('Etkinliği Yayınla') ?>
                </button>
            </div>
        </form>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Katılım biçimine göre yer / bağlantı alanını göster (sunucu yine her iki durumu da doğrular)
        (function () {
            var select = document.getElementById('format');
            function sync() {
                var f = select.value;
                document.querySelectorAll('[data-format-field="place"]').forEach(function (el) { el.hidden = f === 'online'; });
                document.querySelectorAll('[data-format-field="online"]').forEach(function (el) { el.hidden = f === 'in_person'; });
            }
            select.addEventListener('change', sync);
            sync();
        })();
    </script>
</body>
</html>
