<?php
/**
 * Gezinme yolu (breadcrumb) · Hafta 14 geri bildirim. Lacivert başlıkların üstünde ince, açık renkli satır.
 * Kullanım: $crumbs = [[__('Ana Sayfa'), '/'], [__('Etkinlikler'), '/events'], [$title, null]];
 *           $crumbCenter = true (ortalanmış başlıklarda, isteğe bağlı); include 'partials/breadcrumb.php';
 * Son öğe bulunulan sayfadır (bağlantısız, aria-current). Arama motorları için schema.org BreadcrumbList eklenir.
 */
$crumbs = $crumbs ?? [];
if (!$crumbs) {
    return;
}
$crumbBase = rtrim((string)\App\Core\Env::get('APP_URL', ''), '/');
$crumbLd = [];
foreach (array_values($crumbs) as $i => $c) {
    $item = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => (string)$c[0]];
    if (!empty($c[1])) {
        $item['item'] = $crumbBase . $c[1];
    }
    $crumbLd[] = $item;
}
?>
<nav class="site-breadcrumb<?= !empty($crumbCenter) ? ' justify-content-center' : '' ?>" aria-label="<?= __('Gezinme yolu') ?>">
    <ol>
        <?php foreach (array_values($crumbs) as $i => $c): ?>
            <?php $last = $i === count($crumbs) - 1; ?>
            <li<?= $last ? ' aria-current="page"' : '' ?>>
                <?php if (!$last && !empty($c[1])): ?>
                    <a href="<?= htmlspecialchars($c[1]) ?>"><?= htmlspecialchars((string)$c[0]) ?></a>
                <?php else: ?>
                    <span><?= htmlspecialchars(mb_strimwidth((string)$c[0], 0, 60, '…')) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumbLd], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php $crumbs = []; $crumbCenter = false; ?>
