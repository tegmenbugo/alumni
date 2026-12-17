<?php
/**
 * 403 Yetkisiz Erişim (Hafta 07 · Hafta 14 geri bildirimiyle sitenin lacivert-altın diline uyarlandı)
 * Değişkenler: $reason (gerekçe), $currentRole, $allowedRoles (gereken hesap türleri)
 */
include_once __DIR__ . '/../partials/ui_helpers.php';
$curr = $currentRole ?? 'guest';
$allowedRoles = $allowedRoles ?? [];
// İlan yayınlama yetkisine özel açıklama yalnızca o kural için gösterilir
$isJobRule = $allowedRoles === ['alumnus', 'faculty', 'admin'];
$signedIn = \App\Middlewares\AuthMiddleware::user() !== null;
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('403 - Yetkisiz Erişim · Alumni Tracking System') ?></title>
    <meta name="robots" content="noindex">
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php include __DIR__ . '/../partials/error_styles.php'; ?>
</head>
<body>
    <?php $navbarId = 'error403Nav'; $langSwitchPathOnly = true; include __DIR__ . '/../partials/navbar.php'; ?>

    <header class="error-hero photo-band photo-band-even" style="--band-photo: url('/assets/img/hero-gate-mobile.jpg'); --band-pos: center 40%;">
        <div class="container">
            <span class="eyebrow"><?= __('Erişim kısıtlı') ?></span>
            <div class="error-code" aria-hidden="true">4<span>0</span>3</div>
            <h1 class="error-title h3 mb-2"><?= __('Yetkisiz Erişim / Erişim Engellendi') ?></h1>
            <p class="mb-0 opacity-75 small"><?= __('Bu sayfa veya işlem hesabınıza açık değil.') ?></p>
        </div>
    </header>

    <main id="main" class="container pb-5">
        <div class="error-card p-4 p-md-5">
            <div class="error-note d-flex gap-3 mb-4">
                <i class="bi bi-shield-lock error-note-icon" aria-hidden="true"></i>
                <div>
                    <div class="fw-bold"><?= __('Bu İşlem İçin Yetkiniz Bulunmamaktadır') ?></div>
                    <div class="small text-secondary mt-1"><?= htmlspecialchars($reason ?? __('Bu kaynağa veya özelliğe erişim izniniz bulunmuyor.')) ?></div>
                </div>
            </div>

            <dl class="row small mb-4 mx-0 p-3 bg-light rounded-3 border">
                <dt class="col-sm-5 text-muted fw-semibold mb-2 mb-sm-0"><?= __('Hesap türünüz:') ?></dt>
                <dd class="col-sm-7 mb-2">
                    <span class="badge <?= $curr === 'guest' ? 'tag tag-quiet' : ui_role_badge_class($curr) ?>">
                        <?= htmlspecialchars($curr === 'guest' ? __('Ziyaretçi') : ui_role_label($curr)) ?>
                    </span>
                </dd>
                <?php if ($allowedRoles): ?>
                    <dt class="col-sm-5 text-muted fw-semibold"><?= __('Bu işlem için gereken hesap türü:') ?></dt>
                    <dd class="col-sm-7 mb-0 d-flex flex-wrap gap-1">
                        <?php foreach ($allowedRoles as $r): ?>
                            <span class="badge tag tag-outline"><?= htmlspecialchars(ui_role_label($r)) ?></span>
                        <?php endforeach; ?>
                    </dd>
                <?php endif; ?>
            </dl>

            <?php if ($isJobRule): ?>
                <p class="text-muted small mb-4">
                    <i class="bi bi-lightbulb" aria-hidden="true"></i> <strong><?= __('Örnek:') ?></strong> <?= __('Öğrenciler kariyer fırsatlarını inceleyip ilanlara başvurabilir; ancak ilan yayınlayamaz. İlan yayınlama yetkisi mezunlara, akademisyenlere ve site yöneticilerine aittir.') ?>
                </p>
            <?php endif; ?>

            <div class="d-flex gap-2 flex-wrap justify-content-end pt-3 border-top">
                <?php if ($signedIn): ?>
                    <a href="/logout" class="btn btn-outline-secondary btn-sm px-3"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> <?= __('Farklı Hesapla Giriş Yap') ?></a>
                <?php else: ?>
                    <a href="/login" class="btn btn-outline-primary btn-sm px-3 fw-semibold"><i class="bi bi-key" aria-hidden="true"></i> <?= __('Giriş Yap') ?></a>
                <?php endif; ?>
                <a href="/" class="btn btn-primary btn-sm px-3 fw-semibold"><i class="bi bi-house" aria-hidden="true"></i> <?= __('Ana Sayfa') ?></a>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
