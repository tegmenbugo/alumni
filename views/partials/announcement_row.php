<?php
/**
 * Duyuru satırı (Hafta 14): duyurular sayfası ve ana sayfa ortak kullanır.
 * Beklenen: $an (Announcement::all satırı). Satırın tamamı duyuruya gider (stretched-link).
 */
include_once __DIR__ . '/ui_helpers.php';
$anDate = ui_local_date_parts($an['created_at']);
$anCat  = ui_announcement_category($an['category']);
$anBody = preg_replace('/\s+/u', ' ', trim(__field($an, 'body')));
?>
<article class="ann-row<?= $an['is_pinned'] ? ' is-pinned' : '' ?>">
    <div class="ann-date" aria-hidden="true">
        <span class="ann-date-day"><?= htmlspecialchars($anDate['day']) ?></span>
        <span class="ann-date-month"><?= htmlspecialchars($anDate['month_short']) ?></span>
    </div>
    <div class="flex-grow-1 min-w-0">
        <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
            <?php if ($an['is_pinned']): ?>
                <span class="badge tag tag-gold"><i class="bi bi-pin-angle-fill" aria-hidden="true"></i> <?= __('Sabitlendi') ?></span>
            <?php endif; ?>
            <span class="badge tag tag-outline"><i class="bi <?= $anCat[0] ?>" aria-hidden="true"></i> <?= htmlspecialchars($anCat[1]) ?></span>
            <?php if (ui_is_new($an['created_at'])): ?>
                <span class="badge badge-new"><?= __('Yeni') ?></span>
            <?php endif; ?>
        </div>
        <h3 class="ann-title h6 mb-1">
            <a class="stretched-link" href="/announcements/<?= (int)$an['id'] ?>"><?= htmlspecialchars(__field($an, 'title')) ?></a>
        </h3>
        <p class="ann-excerpt mb-0"><?= htmlspecialchars(mb_strimwidth($anBody, 0, 180, '…')) ?></p>
    </div>
    <i class="bi bi-chevron-right ann-arrow d-none d-sm-block" aria-hidden="true"></i>
</article>
