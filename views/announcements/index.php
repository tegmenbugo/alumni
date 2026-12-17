<?php
/**
 * Duyurular (Hafta 14): sabitlenenler önce, sonra en yeni. Kategori filtresi, arama ve sayfalama.
 * Akademisyen/admin "Duyuru Yayınla" görür.
 */
include_once __DIR__ . '/../partials/ui_helpers.php';
$filters = $filters ?? ['category' => '', 'q' => ''];
$announcements = $announcements ?? [];
$chipUrl = static function (string $category) use ($filters): string {
    $q = array_filter(['category' => $category, 'q' => $filters['q']], static fn ($v) => $v !== '');
    return '/announcements' . ($q ? '?' . http_build_query($q) : '');
};
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Duyurular · Alumni Tracking System') ?></title>
    <meta name="description" content="<?= htmlspecialchars(__('İstanbul Üniversitesi mezun ağından duyurular: kariyer fırsatları, burslar ve akademik haberler.')) ?>">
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
        .filter-bar { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04); }
        .quick-chip {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 6px 14px; border-radius: 999px;
            border: 1px solid #e2e8f0; background: #ffffff; color: #334155;
            font-size: 0.85rem; font-weight: 500; text-decoration: none; white-space: nowrap;
            transition: background .15s ease, border-color .15s ease, color .15s ease;
        }
        .quick-chip:hover { border-color: #93c5fd; background: #eff6ff; color: #1e3a8a; }
        .quick-chip.active { background: #1e3a8a; border-color: #1e3a8a; color: #ffffff; }
        @media (max-width: 575.98px) {
            .quick-chips { flex-wrap: nowrap !important; overflow-x: auto; padding-bottom: 4px; scrollbar-width: none; }
        }
        .ann-list { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04); overflow: hidden; }
        .empty-card { background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; }
    </style>
</head>
<body>

    <?php $navbarId = 'announcementsNav'; include __DIR__ . '/../partials/navbar.php'; ?>

    <header class="page-header photo-band" style="--band-photo: url('/assets/img/hero-tower-night-mobile.jpg'); --band-pos: center 35%;">
        <div class="container" style="max-width: 960px;">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-white bg-opacity-25 text-white mb-2 px-3 py-1 rounded-pill">
                        <i class="bi bi-megaphone" aria-hidden="true"></i> <?= __('Mezun Ağı Duyuruları') ?>
                    </span>
                    <h1 class="h2 fw-bold mb-1"><?= __('Duyurular') ?></h1>
                    <p class="mb-0 opacity-75 small"><?= __('Kariyer fırsatları, burslar, akademik haberler ve mezun ağından gelişmeler.') ?></p>
                </div>
                <?php if (!empty($canCreate)): ?>
                    <a href="/announcements/new" class="btn btn-light fw-bold text-primary px-4 py-2 shadow-sm"><i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Duyuru Yayınla') ?></a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main id="main" class="container pb-5" style="position: relative; z-index: 2; max-width: 960px;">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show mb-4 shadow-sm" role="alert">
                <?= htmlspecialchars($flash['text']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>

        <div class="filter-bar p-3 mb-4">
            <form action="/announcements" method="GET" class="d-flex gap-2 mb-3" role="search">
                <?php if ($filters['category'] !== ''): ?><input type="hidden" name="category" value="<?= htmlspecialchars($filters['category']) ?>"><?php endif; ?>
                <label for="annSearch" class="visually-hidden"><?= __('Duyurularda ara') ?></label>
                <input type="search" id="annSearch" name="q" class="form-control" value="<?= htmlspecialchars($filters['q']) ?>" placeholder="<?= __('Duyurularda ara…') ?>" maxlength="100">
                <button type="submit" class="btn btn-primary px-3" aria-label="<?= __('Ara') ?>"><i class="bi bi-search" aria-hidden="true"></i></button>
            </form>
            <nav class="d-flex flex-wrap gap-2 quick-chips" aria-label="<?= __('Duyuru kategorileri') ?>">
                <a href="<?= htmlspecialchars($chipUrl('')) ?>" class="quick-chip<?= $filters['category'] === '' ? ' active' : '' ?>"<?= $filters['category'] === '' ? ' aria-current="true"' : '' ?>><?= __('Tümü') ?></a>
                <?php foreach (\App\Models\Announcement::CATEGORIES as $key => $label): ?>
                    <?php $cat = ui_announcement_category($key); ?>
                    <a href="<?= htmlspecialchars($chipUrl($key)) ?>" class="quick-chip<?= $filters['category'] === $key ? ' active' : '' ?>"<?= $filters['category'] === $key ? ' aria-current="true"' : '' ?>>
                        <i class="bi <?= $cat[0] ?>" aria-hidden="true"></i> <?= htmlspecialchars($cat[1]) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <?php if (!$announcements): ?>
            <div class="empty-card text-center p-5">
                <i class="bi bi-megaphone fs-1 text-muted" aria-hidden="true"></i>
                <p class="fw-semibold mt-3 mb-1"><?= ($filters['category'] !== '' || $filters['q'] !== '') ? __('Bu filtreye uyan duyuru yok.') : __('Henüz duyuru yok.') ?></p>
                <?php if ($filters['category'] !== '' || $filters['q'] !== ''): ?>
                    <a href="/announcements" class="small"><?= __('Tüm duyuruları göster') ?></a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <section class="ann-list" aria-label="<?= __('Duyurular') ?>">
                <?php foreach ($announcements as $an): ?>
                    <?php include __DIR__ . '/../partials/announcement_row.php'; ?>
                <?php endforeach; ?>
            </section>
            <?php include __DIR__ . '/../partials/pagination.php'; ?>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
