<?php
/**
 * Sayfalama çubuğu. Kullanım: $pager = Paginator::paginate(...); $pagerFragment = 'jobs-tab' (isteğe bağlı);
 * include 'partials/pagination.php'. Tek sayfa varsa hiçbir şey göstermez.
 */
use App\Core\Paginator;

if (empty($pager) || $pager['pages'] <= 1) {
    return;
}
$pagerFragment = $pagerFragment ?? '';
$current = $pager['page'];
$last = $pager['pages'];
// Görünen sayfa numaraları: ilk, son, mevcut ±1 (aralar "…")
$shown = array_unique(array_filter([1, $current - 1, $current, $current + 1, $last], static fn ($p) => $p >= 1 && $p <= $last));
sort($shown);
?>
<nav class="d-flex justify-content-between align-items-center flex-wrap gap-2 <?= $pagerClass ?? 'mt-4' ?>" aria-label="<?= __('Sayfalama') ?>">
    <span class="small text-muted"><?= htmlspecialchars(__('{from}-{to} / {total} kayıt', ['from' => $pager['from'], 'to' => $pager['to'], 'total' => $pager['total']])) ?></span>
    <ul class="pagination pagination-sm mb-0">
        <li class="page-item<?= $current <= 1 ? ' disabled' : '' ?>">
            <a class="page-link" href="<?= htmlspecialchars(Paginator::url($pager, $current - 1, $pagerFragment)) ?>" aria-label="<?= __('Önceki sayfa') ?>"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
        </li>
        <?php $prev = 0; foreach ($shown as $p): ?>
            <?php if ($p - $prev > 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
            <li class="page-item<?= $p === $current ? ' active' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars(Paginator::url($pager, $p, $pagerFragment)) ?>"<?= $p === $current ? ' aria-current="page"' : '' ?>><?= $p ?></a>
            </li>
        <?php $prev = $p; endforeach; ?>
        <li class="page-item<?= $current >= $last ? ' disabled' : '' ?>">
            <a class="page-link" href="<?= htmlspecialchars(Paginator::url($pager, $current + 1, $pagerFragment)) ?>" aria-label="<?= __('Sonraki sayfa') ?>"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        </li>
    </ul>
</nav>
