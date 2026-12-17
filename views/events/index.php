<?php
/**
 * Etkinlikler (Hafta 14): yaklaşan etkinlikler (en yakın önce) ve geçmiş etkinlikler.
 * Tür filtresi ve giriş yapan kullanıcı için "Katılacaklarım". Akademisyen/admin "Etkinlik Oluştur" görür.
 */
include_once __DIR__ . '/../partials/ui_helpers.php';
$filters  = $filters ?? ['type' => '', 'mine' => false];
$upcoming = $upcoming ?? [];
$past     = $past ?? [];
$chipUrl = static function (array $change) use ($filters): string {
    $q = array_filter(array_merge(['type' => $filters['type'], 'mine' => $filters['mine'] ? '1' : ''], $change), static fn ($v) => $v !== '' && $v !== null);
    return '/events' . ($q ? '?' . http_build_query($q) : '');
};
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Etkinlikler · Alumni Tracking System') ?></title>
    <meta name="description" content="<?= htmlspecialchars(__('İstanbul Üniversitesi mezun buluşmaları, kariyer günleri, seminerler ve atölyeler.')) ?>">
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; color: #0f172a; }
        .navbar-custom { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
        .page-header {
            background: var(--brand-hero);
            color: #ffffff;
            padding: 45px 0 55px;
            border-radius: 0 0 24px 24px;
            margin-bottom: -30px;
        }
        .filter-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
        }
        .quick-chip {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 6px 14px; border-radius: 999px;
            border: 1px solid #e2e8f0; background: #ffffff; color: #334155;
            font-size: 0.85rem; font-weight: 500; text-decoration: none;
            transition: background .15s ease, border-color .15s ease, color .15s ease;
        }
        .quick-chip:hover { border-color: #93c5fd; background: #eff6ff; color: #1e3a8a; }
        .quick-chip.active { background: #1e3a8a; border-color: #1e3a8a; color: #ffffff; }
        @media (max-width: 575.98px) {
            .quick-chips { flex-wrap: nowrap !important; overflow-x: auto; padding-bottom: 4px; scrollbar-width: none; }
            .quick-chip { white-space: nowrap; }
        }
        .section-label { font-size: 0.75rem; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: #64748b; }
        .empty-card { background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; }
    </style>
</head>
<body>

    <?php $navbarId = 'eventsNav'; include __DIR__ . '/../partials/navbar.php'; ?>

    <header class="page-header photo-band" style="--band-photo: url('/assets/img/hero-courtyard-mobile.jpg'); --band-pos: center 40%;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-white bg-opacity-25 text-white mb-2 px-3 py-1 rounded-pill">
                        <i class="bi bi-calendar-event" aria-hidden="true"></i> <?= __('Mezun Ağı Etkinlikleri') ?>
                    </span>
                    <h1 class="h2 fw-bold mb-1"><?= __('Etkinlikler') ?></h1>
                    <p class="mb-0 opacity-75 small"><?= __('Mezun buluşmaları, kariyer günleri, seminerler ve atölyeler. Katılacağınızı bildirin, takviminize ekleyin.') ?></p>
                </div>
                <?php if (!empty($canCreate)): ?>
                    <a href="/events/new" class="btn btn-light fw-bold text-primary px-4 py-2 shadow-sm"><i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Etkinlik Oluştur') ?></a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main id="main" class="container pb-5" style="position: relative; z-index: 2;">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show mb-4 shadow-sm" role="alert">
                <?= htmlspecialchars($flash['text']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>

        <nav class="filter-bar p-3 mb-4" aria-label="<?= __('Etkinlik filtreleri') ?>">
            <div class="d-flex flex-wrap gap-2 quick-chips">
                <a href="<?= htmlspecialchars($chipUrl(['type' => ''])) ?>" class="quick-chip<?= $filters['type'] === '' ? ' active' : '' ?>"<?= $filters['type'] === '' ? ' aria-current="true"' : '' ?>><?= __('Tümü') ?></a>
                <?php foreach (\App\Models\Event::TYPES as $key => $label): ?>
                    <a href="<?= htmlspecialchars($chipUrl(['type' => $key])) ?>" class="quick-chip<?= $filters['type'] === $key ? ' active' : '' ?>"<?= $filters['type'] === $key ? ' aria-current="true"' : '' ?>><?= htmlspecialchars(__($label)) ?></a>
                <?php endforeach; ?>
                <?php if (!empty($user)): ?>
                    <span class="vr mx-1 d-none d-sm-block" aria-hidden="true"></span>
                    <a href="<?= htmlspecialchars($chipUrl(['mine' => $filters['mine'] ? '' : '1'])) ?>" class="quick-chip<?= $filters['mine'] ? ' active' : '' ?>"<?= $filters['mine'] ? ' aria-current="true"' : '' ?>>
                        <i class="bi bi-check2-circle" aria-hidden="true"></i> <?= __('Katılacaklarım') ?>
                    </a>
                <?php endif; ?>
            </div>
        </nav>

        <section aria-labelledby="upcomingTitle" class="mb-5">
            <h2 id="upcomingTitle" class="section-label mb-3"><?= __('Yaklaşan Etkinlikler') ?> <span class="text-muted fw-normal">(<?= count($upcoming) ?>)</span></h2>
            <?php if (!$upcoming): ?>
                <div class="empty-card text-center p-5">
                    <i class="bi bi-calendar-x fs-1 text-muted" aria-hidden="true"></i>
                    <p class="fw-semibold mt-3 mb-1">
                        <?= $filters['mine'] ? __('Kayıt olduğunuz yaklaşan bir etkinlik yok.') : __('Bu filtreye uyan yaklaşan etkinlik yok.') ?>
                    </p>
                    <?php if ($filters['type'] !== '' || $filters['mine']): ?>
                        <a href="/events" class="small"><?= __('Tüm etkinlikleri göster') ?></a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($upcoming as $ev): ?>
                        <div class="col-md-6 col-xl-4"><?php include __DIR__ . '/../partials/event_card.php'; ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($past): ?>
            <section aria-labelledby="pastTitle">
                <h2 id="pastTitle" class="section-label mb-3"><?= __('Geçmiş Etkinlikler') ?></h2>
                <div class="row g-3">
                    <?php foreach ($past as $ev): ?>
                        <div class="col-md-6 col-xl-4"><?php include __DIR__ . '/../partials/event_card.php'; ?></div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
