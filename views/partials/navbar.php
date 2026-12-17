<?php
/**
 * Ortak Üst Menü (Navbar) - Rol tabanlı dinamik navigasyon (Hafta 09 · Görev 6)
 *
 * Hafta 13 (Feedback 2a / 2b): Menü tek satıra sığacak şekilde gruplandı.
 *   - Ana bağlantılar (herkes): Ana Sayfa, Mezunlar, Kariyer & İlanlar, Topluluk (Etkinlikler, Duyurular), Hakkında
 *   - "Yönetim" açılır menüsü (yalnızca admin): Admin Paneli, Migrasyonlar, Swagger API
 *   - "İlan Yayınla" butonu (alumnus, faculty, admin)
 *   - Kullanıcı açılır menüsü: Panelim, Profilim, İlanlarım, Başvurularım, Çıkış Yap
 * Emojiler yerine Bootstrap Icons kullanılır (her işletim sisteminde aynı görünür).
 *
 * Değişkenler: $navbarId (collapse id), $extraActions (sayfaya özel ek buton, isteğe bağlı),
 *              $navOverHero (Hafta 14: true ise menü sayfa başında hero fotoğrafının üzerinde saydam durur,
 *              kaydırınca beyaza döner; yalnızca ana sayfa kullanır)
 */
use App\Middlewares\AuthMiddleware;

include_once __DIR__ . '/ui_helpers.php';

$menuItems    = AuthMiddleware::getNavigationMenu();
$currentPath  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navbarId     = $navbarId ?? 'dynamicNavbar';
$extraActions = $extraActions ?? '';
$navUser      = AuthMiddleware::user();
$navOverHero  = !empty($navOverHero);
// Hafta 14: okunmamış mesaj sayısı (navbar'daki mesaj simgesinde ve hesap menüsünde rozet)
$navUnread = 0;
if ($navUser) {
    try {
        $navUnread = \App\Models\Message::unreadCount((int)$navUser['id']);
    } catch (\Throwable $e) {
        $navUnread = 0; // mesaj tablosuna ulaşılamazsa menü yine çalışır
    }
}
$navUnreadText = $navUnread > 99 ? '99+' : (string)$navUnread;

$navGroups = ['main' => [], 'cta' => [], 'user' => [], 'admin' => []];
foreach ($menuItems as $item) {
    $navGroups[$item['group'] ?? 'main'][] = $item;
}

$navIsActive = static function (array $item) use ($currentPath): bool {
    $hrefPath = parse_url($item['href'], PHP_URL_PATH) ?: '/';
    if ($hrefPath === '/') {
        return $currentPath === '/';
    }
    return $currentPath === $hrefPath || str_starts_with($currentPath, rtrim($hrefPath, '/') . '/');
};
$adminActive = (bool)array_filter($navGroups['admin'], $navIsActive);
$userActive  = (bool)array_filter($navGroups['user'], $navIsActive);

// Hafta 14: rol etiketi sitenin etiket sistemiyle aynı (ui_role_badge_class)
$navRoleBadge = $navUser ? ui_role_badge_class($navUser['role'] ?? null) : 'tag tag-quiet';
$navRoleLabel = match ($navUser['role'] ?? 'guest') {
    'admin'   => __('Admin'),
    'faculty' => __('Akademisyen'),
    'alumnus' => __('Mezun'),
    'student' => __('Öğrenci'),
    default   => __('Ziyaretçi'),
};
// Görünen ad: unvanlar (Dr., Prof., Doç. ...) atlanarak ilk isim
$navFirstName = '';
if ($navUser) {
    $nameParts = preg_split('/\s+/u', trim((string)$navUser['name'])) ?: [];
    $nameParts = array_values(array_filter($nameParts, static fn ($p) => !preg_match('/^(dr|prof|doç|doc|öğr|ogr|arş|ars|gör|gor|üyesi|uyesi)\.?$/iu', $p)));
    $navFirstName = $nameParts[0] ?? trim((string)$navUser['name']);
}
?>
<a href="#main" class="visually-hidden-focusable skip-link"><?= __('Ana içeriğe atla') ?></a>
<nav class="navbar navbar-expand-lg navbar-custom site-navbar sticky-top<?= !empty($navGroups['admin']) ? ' nav-has-admin' : '' ?><?= $navOverHero ? ' nav-over-hero' : '' ?>"<?= $navOverHero ? ' id="siteNav"' : '' ?>>
    <div class="container">
        <a class="navbar-brand d-flex align-items-center fw-bold text-dark" href="/" style="gap: 10px;">
            <span style="color: #1e3a8a;"><?php $gateLogoHeight = 34; include __DIR__ . '/gate_logo.php'; ?></span>
            <div class="brand-text">
                <div class="lh-1" style="font-size: 1.1rem; color: #1e3a8a;"><?= __('Alumni Tracking') ?></div>
                <!-- Alt başlık: büyük harf + harf aralığı ile "Alumni Tracking" genişliğine hizalı (ölçüm: ~136px) -->
                <small class="d-none d-sm-block brand-tagline"><?= __('İstanbul Üniversitesi') ?></small>
            </div>
        </a>

        <!-- lang-switch -->
        <?php $langSwitchId = 'Mobile'; $langSwitchClass = 'd-lg-none ms-auto me-1'; include __DIR__ . '/lang_switch.php'; ?>
        <!-- /lang-switch -->
        <button class="navbar-toggler<?= $navUnread > 0 ? ' has-unread' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?= htmlspecialchars($navbarId) ?>"
                aria-controls="<?= htmlspecialchars($navbarId) ?>" aria-expanded="false" aria-label="<?= __('Menüyü aç/kapat') ?>">
            <span class="navbar-toggler-icon"></span>
            <?php if ($navUnread > 0): ?><span class="visually-hidden"><?= htmlspecialchars(__('Mesajlar ({count} okunmamış)', ['count' => $navUnreadText])) ?></span><?php endif; ?>
        </button>

        <div class="collapse navbar-collapse" id="<?= htmlspecialchars($navbarId) ?>">
            <!-- Ana bağlantılar -->
            <ul class="navbar-nav me-auto ms-lg-4 mb-2 mb-lg-0 align-items-lg-center">
                <?php foreach ($navGroups['main'] as $item): ?>
                    <?php if (!empty($item['children'])): ?>
                        <!-- Hafta 14: alt bağlantıları olan öğe açılır menü olur (Topluluk: Etkinlikler, Duyurular) -->
                        <?php $groupActive = (bool)array_filter($item['children'], $navIsActive); ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle<?= $groupActive ? ' active' : '' ?>" href="<?= htmlspecialchars($item['href']) ?>" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i><span><?= htmlspecialchars(__($item['label'])) ?></span>
                            </a>
                            <ul class="dropdown-menu shadow-sm border-0">
                                <?php foreach ($item['children'] as $child): ?>
                                    <?php $childActive = $navIsActive($child); ?>
                                    <li>
                                        <a class="dropdown-item<?= $childActive ? ' active' : '' ?>" href="<?= htmlspecialchars($child['href']) ?>"<?= $childActive ? ' aria-current="page"' : '' ?>>
                                            <i class="bi <?= htmlspecialchars($child['icon']) ?>" aria-hidden="true"></i><?= htmlspecialchars(__($child['label'])) ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                        <?php continue; ?>
                    <?php endif; ?>
                    <?php $active = $navIsActive($item); ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= htmlspecialchars($item['href']) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                            <i class="bi <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i><span><?= htmlspecialchars(__($item['label'])) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>

                <?php if (!empty($navGroups['admin'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle<?= $adminActive ? ' active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear" aria-hidden="true"></i><span><?= __('Yönetim') ?></span>
                        </a>
                        <ul class="dropdown-menu shadow-sm border-0">
                            <?php foreach ($navGroups['admin'] as $item): ?>
                                <li>
                                    <a class="dropdown-item<?= $navIsActive($item) ? ' active' : '' ?>" href="<?= htmlspecialchars($item['href']) ?>"
                                       <?= $item['target'] === '_blank' ? 'target="_blank" rel="noopener"' : '' ?>>
                                        <i class="bi <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i><?= htmlspecialchars(__($item['label'])) ?>
                                        <?php if ($item['target'] === '_blank'): ?><i class="bi bi-box-arrow-up-right ms-auto small text-muted" aria-hidden="true"></i><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Sağ taraf: sayfa butonu, İlan Yayınla, kullanıcı menüsü / giriş -->
            <div class="d-flex flex-column flex-lg-row gap-2 align-items-lg-center pb-3 pb-lg-0">
                <?php if ($extraActions !== ''): ?>
                    <div class="d-none d-xxl-flex text-nowrap"><?= $extraActions ?></div>
                <?php endif; ?>

                <!-- lang-switch -->
                <?php $langSwitchId = 'Desktop'; $langSwitchClass = 'd-none d-lg-inline-flex'; include __DIR__ . '/lang_switch.php'; ?>
                <!-- /lang-switch -->

                <?php foreach ($navGroups['cta'] as $item): ?>
                    <?php if ($currentPath === '/jobs'): ?>
                        <button type="button" class="btn btn-primary btn-sm px-3 fw-semibold nav-cta" data-bs-toggle="modal" data-bs-target="#newJobModal" title="<?= htmlspecialchars(__($item['label'])) ?>">
                            <i class="bi <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i><span class="nav-hide-lg"> <?= htmlspecialchars(__($item['label'])) ?></span>
                        </button>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($item['href']) ?>" class="btn btn-primary btn-sm px-3 fw-semibold nav-cta" title="<?= htmlspecialchars(__($item['label'])) ?>">
                            <i class="bi <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i><span class="nav-hide-lg"> <?= htmlspecialchars(__($item['label'])) ?></span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($navUser): ?>
                    <a href="/messages" class="nav-msg-link<?= str_starts_with($currentPath, '/messages') ? ' is-active' : '' ?>"
                       title="<?= __('Mesajlar') ?>"
                       aria-label="<?= htmlspecialchars($navUnread > 0 ? __('Mesajlar ({count} okunmamış)', ['count' => $navUnreadText]) : __('Mesajlar')) ?>">
                        <i class="bi bi-chat-dots" aria-hidden="true"></i><span class="d-lg-none ms-2"><?= __('Mesajlar') ?></span>
                        <?php if ($navUnread > 0): ?><span class="nav-msg-badge" aria-hidden="true"><?= $navUnreadText ?></span><?php endif; ?>
                    </a>
                    <div class="dropdown">
                        <button class="btn nav-user-toggle dropdown-toggle d-flex align-items-center gap-2<?= $userActive ? ' is-active' : '' ?>"
                                type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="<?= __('Hesap menüsü') ?>">
                            <span class="nav-avatar" style="<?= ui_avatar_style($navUser['name'] ?? '') ?>"><?= htmlspecialchars(ui_initials($navUser['name'] ?? '')) ?></span>
                            <span class="fw-semibold nav-hide-lg nav-user-name" title="<?= htmlspecialchars($navUser['name'] ?? '') ?>"><?= htmlspecialchars($navFirstName) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-lg-end shadow-sm border-0 nav-user-menu">
                            <li class="px-3 pt-2 pb-2">
                                <div class="fw-bold text-dark text-truncate"><?= htmlspecialchars($navUser['name'] ?? '') ?></div>
                                <div class="small text-muted text-truncate"><?= htmlspecialchars($navUser['email'] ?? '') ?></div>
                                <span class="badge <?= $navRoleBadge ?> mt-1"><?= $navRoleLabel ?></span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <?php foreach ($navGroups['user'] as $item): ?>
                                <li>
                                    <a class="dropdown-item<?= $navIsActive($item) ? ' active' : '' ?>" href="<?= htmlspecialchars($item['href']) ?>">
                                        <i class="bi <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i><?= htmlspecialchars(__($item['label'])) ?>
                                        <?php if (($item['id'] ?? '') === 'messages' && $navUnread > 0): ?>
                                            <span class="badge rounded-pill text-bg-primary ms-auto"><?= $navUnreadText ?><span class="visually-hidden"> <?= __('okunmamış') ?></span></span>
                                        <?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="/logout">
                                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i><?= __('Çıkış Yap') ?>

                                </a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="/login" class="btn btn-outline-primary btn-sm px-3 fw-semibold text-nowrap">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> <?= __('Giriş Yap') ?>

                    </a>
                    <a href="/register" class="btn btn-primary btn-sm px-3 fw-semibold text-nowrap">
                        <i class="bi bi-person-plus" aria-hidden="true"></i> <?= __('Kayıt Ol') ?>

                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<style>
    .brand-tagline {
        font-size: 9.5px;
        font-weight: 600;
        line-height: 1;
        margin-top: 4px;
        margin-right: -0.085em; /* son harften sonraki aralığı telafi eder */
        letter-spacing: 0.085em;
        text-transform: uppercase;
        color: #64748b;
    }
    .site-navbar .nav-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px !important;
        border-radius: 8px;
        font-size: 0.9rem;
        font-weight: 600;
        color: #334155;
        white-space: nowrap;
    }
    .site-navbar .nav-link .bi { font-size: 1rem; color: #64748b; }
    .site-navbar .nav-link:hover { color: #1e3a8a; background: #f1f5f9; }
    .site-navbar .nav-link:hover .bi,
    .site-navbar .nav-link.active .bi { color: #1e3a8a; }
    .site-navbar .nav-link.active { color: #1e3a8a; background: #eff6ff; }
    .site-navbar .dropdown-menu { border-radius: 12px; padding: 6px; min-width: 220px; }
    .site-navbar .dropdown-item {
        display: flex;
        align-items: center;
        gap: 10px;
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 0.9rem;
    }
    .site-navbar .dropdown-item .bi { color: #64748b; width: 16px; }
    .site-navbar .dropdown-item.active,
    .site-navbar .dropdown-item:active { background: #eff6ff; color: #1e3a8a; }
    .site-navbar .dropdown-item.active .bi { color: #1e3a8a; }
    .site-navbar .dropdown-item.text-danger .bi { color: inherit; }
    .site-navbar .nav-cta { white-space: nowrap; }
    .nav-user-toggle {
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 3px 12px 3px 3px;
        background: #ffffff;
        color: #1e293b;
        font-size: 0.9rem;
    }
    .nav-user-toggle:hover, .nav-user-toggle.show, .nav-user-toggle.is-active { border-color: #93c5fd; background: #f8fafc; }
    /* Navbar'da yalnızca ilk isim: çok uzun isimler "…" ile kısalır (tam ad hesap menüsünde) */
    .nav-user-name { max-width: 5.5rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .nav-avatar {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 2px solid;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        font-weight: 800;
    }
    .nav-user-menu { min-width: 240px; }
    /* Hafta 14: mesaj simgesi ve okunmamış rozeti */
    .nav-msg-link {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        border: 1px solid #e2e8f0;
        color: #334155;
        text-decoration: none;
        font-size: 1.05rem;
        flex-shrink: 0;
    }
    /* Mobil: menü kapalıyken okunmamış mesaj varsa ☰ butonunda kırmızı nokta */
    .navbar-toggler.has-unread { position: relative; }
    .navbar-toggler.has-unread::after {
        content: "";
        position: absolute;
        top: 4px;
        right: 4px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #dc2626;
        border: 2px solid #fff;
    }
    .nav-msg-link:hover, .nav-msg-link.is-active { border-color: #93c5fd; background: #eff6ff; color: #1e3a8a; }
    .nav-msg-badge {
        position: absolute;
        top: -4px;
        right: -6px;
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border-radius: 999px;
        background: #dc2626;
        color: #fff;
        font-size: 0.66rem;
        font-weight: 700;
        line-height: 18px;
        text-align: center;
        border: 2px solid #fff;
        box-sizing: content-box;
    }
    /* 992–1199 px: menü tek satıra sığsın diye buton yazısı, isim ve menü bağlantılarının simgeleri gizlenir.
       Hafta 14: "Etkinlikler" eklenince yer kalmadı, bu aralıkta logonun yanındaki yazı da gizlenir (logo kalır) */
    @media (min-width: 992px) and (max-width: 1199.98px) {
        .nav-hide-lg { display: none; }
        .site-navbar .brand-text { display: none; }
        .site-navbar .navbar-nav .nav-link > .bi { display: none; }
        .site-navbar .navbar-nav.ms-lg-4 { margin-left: 1rem !important; }
        .site-navbar .nav-link { padding: 6px 8px !important; }
        .nav-user-toggle { padding-right: 8px; }
    }
    /* 1200–1399 px: menü bağlantılarının simgeleri gizlenir ki taşmasın (önce yalnızca admin içindi,
       Hafta 14'te "Etkinlikler" eklenince giriş yapmış tüm hesaplarda gerekti) */
    @media (min-width: 1200px) and (max-width: 1399.98px) {
        .site-navbar .navbar-nav .nav-link > .bi { display: none; }
        /* Admin'de "Yönetim" menüsü de var: bağlantı aralıkları biraz daralır */
        .site-navbar.nav-has-admin .navbar-nav.ms-lg-4 { margin-left: 1rem !important; }
        .site-navbar.nav-has-admin .nav-link { padding: 6px 7px !important; }
    }
    /* Küçük telefonlar: logo + bayraklar + ☰ tek satıra sığsın */
    @media (max-width: 389.98px) {
        .site-navbar .navbar-brand { gap: 7px !important; }
        .site-navbar .navbar-brand svg { height: 28px; }
        .site-navbar .navbar-brand .lh-1 { font-size: 0.95rem !important; }
    }
    @media (max-width: 339.98px) {
        .site-navbar .navbar-brand .lh-1 { display: none; }
    }
    @media (max-width: 991.98px) {
        .site-navbar .navbar-collapse { padding-top: 8px; }
        .site-navbar .navbar-nav .nav-link { width: 100%; padding: 10px 12px !important; }
        .site-navbar .dropdown-menu { box-shadow: none !important; border: 1px solid #e2e8f0 !important; }
        .site-navbar .nav-user-menu { position: static; width: 100%; margin-top: 6px; }
        .nav-user-toggle { width: 100%; justify-content: flex-start; padding: 6px 12px 6px 6px; border-radius: 12px; }
        .nav-msg-link { width: 100%; height: auto; justify-content: flex-start; padding: 8px 12px; border-radius: 12px; font-size: 0.9rem; font-weight: 600; }
        .nav-msg-badge { position: static; margin-left: auto; border: 0; }
        .site-navbar .btn { width: 100%; }
    }
</style>
<?php if ($navOverHero): ?>
<style>
    /* Hafta 14 · ilk izlenim: ana sayfada menü hero fotoğrafının üzerinde saydam (.is-solid gelince beyaz) */
    .site-navbar.nav-over-hero { transition: background-color .25s ease, border-color .25s ease, box-shadow .25s ease; }
    .site-navbar.nav-over-hero:not(.is-solid) { background: transparent; border-bottom-color: transparent; }
    .nav-over-hero:not(.is-solid) .navbar-brand span[style],
    .nav-over-hero:not(.is-solid) .navbar-brand .lh-1 { color: #ffffff !important; }
    .nav-over-hero:not(.is-solid) .brand-tagline { color: rgba(255, 255, 255, 0.72); }
    .nav-over-hero:not(.is-solid) .nav-link,
    .nav-over-hero:not(.is-solid) .nav-link .bi { color: rgba(255, 255, 255, 0.88); }
    .nav-over-hero:not(.is-solid) .nav-link:hover,
    .nav-over-hero:not(.is-solid) .nav-link.active { color: #ffffff; background: rgba(255, 255, 255, 0.14); }
    .nav-over-hero:not(.is-solid) .nav-link:hover .bi,
    .nav-over-hero:not(.is-solid) .nav-link.active .bi { color: #ffffff; }
    .nav-over-hero:not(.is-solid) .lang-switch { background: rgba(255, 255, 255, 0.14); border-color: rgba(255, 255, 255, 0.28); }
    .nav-over-hero:not(.is-solid) .lang-switch a.active { background: rgba(255, 255, 255, 0.22); }
    .nav-over-hero:not(.is-solid) .btn-outline-primary { color: #ffffff; border-color: rgba(255, 255, 255, 0.6); }
    .nav-over-hero:not(.is-solid) .btn-outline-primary:hover { background: rgba(255, 255, 255, 0.14); color: #ffffff; }
    .nav-over-hero:not(.is-solid) .btn-primary { background: var(--brand-gold); border-color: var(--brand-gold); color: var(--brand-ink); }
    .nav-over-hero:not(.is-solid) .btn-primary:hover { background: #d9b764; border-color: #d9b764; color: var(--brand-ink); }
    .nav-over-hero:not(.is-solid) .nav-msg-link { color: #ffffff; border-color: rgba(255, 255, 255, 0.4); }
    .nav-over-hero:not(.is-solid) .nav-msg-badge { border-color: transparent; }
    .nav-over-hero:not(.is-solid) .nav-user-toggle { background: rgba(255, 255, 255, 0.95); border-color: transparent; }
    .nav-over-hero:not(.is-solid) .navbar-toggler { border-color: rgba(255, 255, 255, 0.5); }
    .nav-over-hero:not(.is-solid) .navbar-toggler-icon { filter: invert(1) brightness(2); }
    .site-navbar.nav-over-hero.is-solid { box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06); }
</style>
<script>
    // Sayfa başında saydam; 40 px kaydırınca veya mobil menü açılınca beyaz zemin
    (function () {
        var nav = document.getElementById('siteNav');
        if (!nav) { return; }
        var menuOpen = false;
        function update() { nav.classList.toggle('is-solid', menuOpen || window.scrollY > 40); }
        window.addEventListener('scroll', update, { passive: true });
        var collapse = nav.querySelector('.navbar-collapse');
        if (collapse) {
            collapse.addEventListener('show.bs.collapse', function () { menuOpen = true; update(); });
            collapse.addEventListener('hidden.bs.collapse', function () { menuOpen = false; update(); });
        }
        update();
    })();
</script>
<?php endif; ?>
