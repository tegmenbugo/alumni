<?php
/**
 * Duyuru (Hafta 14): makale düzeni. Yazan ve tarih, kategori, metin, isteğe bağlı "Ayrıntılar" bağlantısı.
 * Yazan akademisyen veya admin için düzenle / sabitle / sil.
 */
include_once __DIR__ . '/../partials/ui_helpers.php';
$an = $announcement;
$cat = ui_announcement_category($an['category']);
$date = ui_local_date_parts($an['created_at']);
$selfUrl = '/announcements/' . (int)$an['id'];
$edited = !empty($an['updated_at']) && $an['updated_at'] !== $an['created_at'];
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(__field($an, 'title')) ?> <?= __('· Duyurular') ?></title>
    <meta name="description" content="<?= htmlspecialchars(mb_strimwidth(preg_replace('/\s+/u', ' ', __field($an, 'body')), 0, 160, '…')) ?>">
    <?php include __DIR__ . '/../partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; color: #1e293b; }
        .navbar-custom { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
        .ann-header {
            background: var(--brand-hero);
            color: #ffffff;
            padding: 44px 0 72px;
            border-radius: 0 0 24px 24px;
        }
        .ann-header h1 { font-family: var(--font-display); font-weight: 600; line-height: 1.2; }
        .ann-article {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
        }
        .ann-article.is-pinned { box-shadow: inset 4px 0 0 var(--brand-gold), 0 4px 15px rgba(0, 0, 0, 0.03); }
        .ann-body { font-size: 1.02rem; line-height: 1.8; color: #334155; white-space: pre-line; }
        .ann-byline { color: #64748b; font-size: 0.88rem; }
        .ann-author-avatar {
            width: 36px; height: 36px; border-radius: 50%; border: 2px solid;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.75rem; font-weight: 800; flex-shrink: 0;
        }
    </style>
</head>
<body>

    <?php
        $navbarId = 'announcementShowNav';
        $extraActions = '<a href="/announcements" class="btn btn-outline-secondary btn-sm">' . __('← Tüm Duyurular') . '</a>';
        include __DIR__ . '/../partials/navbar.php';
    ?>

    <header class="ann-header photo-band" style="--band-photo: url('/assets/img/hero-tower-night-mobile.jpg'); --band-pos: center 35%;">
        <div class="container" style="max-width: 820px;">
            <?php $crumbs = [[__('Ana Sayfa'), '/'], [__('Duyurular'), '/announcements'], [__field($an, 'title'), null]]; include __DIR__ . '/../partials/breadcrumb.php'; ?>
            <div class="d-flex flex-wrap gap-2 mt-3 mb-2">
                <?php if ($an['is_pinned']): ?>
                    <span class="badge tag tag-gold"><i class="bi bi-pin-angle-fill" aria-hidden="true"></i> <?= __('Sabitlendi') ?></span>
                <?php endif; ?>
                <span class="badge tag tag-gold"><i class="bi <?= $cat[0] ?>" aria-hidden="true"></i> <?= htmlspecialchars($cat[1]) ?></span>
            </div>
            <h1 class="h2 mb-0"><?= htmlspecialchars(__field($an, 'title')) ?></h1>
        </div>
    </header>

    <main id="main" class="container mb-5" style="margin-top: -40px; position: relative; z-index: 2; max-width: 820px;">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show mb-4 shadow-sm" role="alert">
                <?= htmlspecialchars($flash['text']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= __('Kapat') ?>"></button>
            </div>
        <?php endif; ?>

        <article class="ann-article p-4 p-md-5 mb-4<?= $an['is_pinned'] ? ' is-pinned' : '' ?>">
            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <?php $authorName = $an['author_name'] ?: __('Mezun Ağı'); ?>
                <span class="ann-author-avatar" style="<?= ui_avatar_style($authorName) ?>" aria-hidden="true"><?= htmlspecialchars(ui_initials($authorName)) ?></span>
                <div class="ann-byline min-w-0">
                    <div class="fw-semibold text-dark">
                        <?php if (!empty($an['author_name'])): ?>
                            <a href="/users/<?= (int)$an['created_by_user_id'] ?>" class="text-decoration-none"><?= htmlspecialchars($an['author_name']) ?></a>
                            <span class="badge <?= ui_role_badge_class($an['author_role'] ?? null) ?> ms-1"><?= htmlspecialchars(ui_role_label($an['author_role'] ?? null)) ?></span>
                        <?php else: ?>
                            <?= __('Mezun Ağı') ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <time datetime="<?= htmlspecialchars(\App\Core\Clock::format('c', $an['created_at'])) ?>"><?= htmlspecialchars($date['long']) ?></time>
                        <?php if ($edited): ?> · <?= htmlspecialchars(__('{date} tarihinde güncellendi', ['date' => \App\Core\Clock::format('d.m.Y', $an['updated_at'])])) ?><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="ann-body"><?= htmlspecialchars(trim(__field($an, 'body'))) ?></div>

            <?php if (!empty($an['link_url'])): ?>
                <div class="mt-4">
                    <a href="<?= htmlspecialchars($an['link_url']) ?>" target="_blank" rel="noopener noreferrer nofollow" class="btn btn-primary fw-semibold">
                        <?= __('Ayrıntılar') ?> <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                    </a>
                    <div class="small text-muted mt-2 text-break"><?= htmlspecialchars(parse_url($an['link_url'], PHP_URL_HOST) ?: $an['link_url']) ?></div>
                </div>
            <?php endif; ?>
        </article>

        <?php if (!empty($canManage)): ?>
            <section class="ann-article p-3 d-flex flex-wrap gap-2 align-items-center" aria-label="<?= __('Duyuruyu Yönet') ?>">
                <span class="small fw-semibold text-secondary me-auto"><i class="bi bi-sliders" aria-hidden="true"></i> <?= __('Duyuruyu Yönet') ?></span>
                <a href="<?= $selfUrl ?>/edit" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil" aria-hidden="true"></i> <?= __('Düzenle') ?></a>
                <form action="<?= $selfUrl ?>/pin" method="POST" class="d-inline">
                    <?= \App\Core\Security::csrfField() ?>
                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                        <?= $an['is_pinned'] ? '<i class="bi bi-pin-angle" aria-hidden="true"></i> ' . __('Sabitlemeyi kaldır') : '<i class="bi bi-pin-angle-fill" aria-hidden="true"></i> ' . __('Sabitle') ?>
                    </button>
                </form>
                <form action="<?= $selfUrl ?>/delete" method="POST" class="d-inline" onsubmit="return confirm(<?= htmlspecialchars(json_encode(__('Duyuru kalıcı olarak silinsin mi? Bu işlem geri alınamaz.'), JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>);">
                    <?= \App\Core\Security::csrfField() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash" aria-hidden="true"></i> <?= __('Sil') ?></button>
                </form>
            </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
