<?php
/**
 * Ortak Üst Menü (Navbar) - Rol tabanlı dinamik navigasyon (Hafta 09 · Görev 6)
 *
 * Hafta 13 (Feedback 2a / 2b): Menü tek satıra sığacak şekilde gruplandı.
 *   - Ana bağlantılar (herkes): Ana Sayfa, Mezunlar, Kariyer & İlanlar, Hakkında
 *   - "Yönetim" açılır menüsü (yalnızca admin): Admin Paneli, Migrasyonlar, Swagger API
 *   - "İlan Yayınla" butonu (alumnus, faculty, admin)
 *   - Kullanıcı açılır menüsü: Panelim, Profilim, İlanlarım, Başvurularım, Çıkış Yap
 * Emojiler yerine Bootstrap Icons kullanılır (her işletim sisteminde aynı görünür).
 *
 * Değişkenler: $navbarId (collapse id), $extraActions (sayfaya özel ek buton, isteğe bağlı)
 */
use App\Middlewares\AuthMiddleware;

include_once __DIR__ . '/ui_helpers.php';

$menuItems    = AuthMiddleware::getNavigationMenu();
$currentPath  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navbarId     = $navbarId ?? 'dynamicNavbar';
$extraActions = $extraActions ?? '';
$navUser      = AuthMiddleware::user();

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

$navRoleBadge = match ($navUser['role'] ?? 'guest') {
    'admin'   => 'bg-danger-subtle text-danger',
    'faculty' => 'bg-warning-subtle text-warning-emphasis',
    'alumnus' => 'bg-success-subtle text-success',
    'student' => 'bg-info-subtle text-info-emphasis',
    default   => 'bg-secondary-subtle text-secondary',
};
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
<nav class="navbar navbar-expand-lg navbar-custom site-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center fw-bold text-dark" href="/" style="gap: 10px;">
            <span style="color: #1e3a8a;"><?php $gateLogoHeight = 34; include __DIR__ . '/gate_logo.php'; ?></span>
            <div>
                <div class="lh-1" style="font-size: 1.1rem; color: #1e3a8a;"><?= __('Alumni Tracking') ?></div>
                <!-- Alt başlık: büyük harf + harf aralığı ile "Alumni Tracking" genişliğine hizalı (ölçüm: ~136px) -->
                <small class="d-none d-sm-block brand-tagline"><?= __('İstanbul Üniversitesi') ?></small>
            </div>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#<?= htmlspecialchars($navbarId) ?>"
                aria-controls="<?= htmlspecialchars($navbarId) ?>" aria-expanded="false" aria-label="<?= __('Menüyü aç/kapat') ?>">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="<?= htmlspecialchars($navbarId) ?>">
            <!-- Ana bağlantılar -->
            <ul class="navbar-nav me-auto ms-lg-4 mb-2 mb-lg-0 align-items-lg-center">
                <?php foreach ($navGroups['main'] as $item): ?>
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
                    <div class="d-none d-xl-flex"><?= $extraActions ?></div>
                <?php endif; ?>

                <!-- lang-switch -->
                <?php $navLang = \App\Core\Lang::current(); ?>
                <!-- Dil seçimi bayraklarla (SVG: emoji bayraklar Windows'ta harf olarak görünür) -->
                <div class="lang-switch" role="group" aria-label="Dil / Language">
                    <a href="<?= htmlspecialchars(\App\Core\Lang::switchUrl('tr')) ?>" class="<?= $navLang === 'tr' ? 'active' : '' ?>" hreflang="tr" lang="tr" title="Türkçe" <?= $navLang === 'tr' ? 'aria-current="true"' : '' ?>>
                        <svg class="lang-flag" viewBox="0 0 1200 800" aria-hidden="true" focusable="false">
                            <rect width="1200" height="800" fill="#E30A17"/>
                            <circle cx="425" cy="400" r="200" fill="#fff"/>
                            <circle cx="475" cy="400" r="160" fill="#E30A17"/>
                            <path fill="#fff" d="M583.334 400L764.235 458.779 652.431 304.894V495.106L764.235 341.221z"/>
                        </svg>
                        <span class="visually-hidden">Türkçe</span>
                    </a>
                    <a href="<?= htmlspecialchars(\App\Core\Lang::switchUrl('en')) ?>" class="<?= $navLang === 'en' ? 'active' : '' ?>" hreflang="en" lang="en" title="English" <?= $navLang === 'en' ? 'aria-current="true"' : '' ?>>
                        <svg class="lang-flag" viewBox="0 0 60 30" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
                            <clipPath id="ukFlagClip"><path d="M0,0 v30 h60 v-30 z"/></clipPath>
                            <clipPath id="ukFlagDiag"><path d="M30,15 h30 v15 z v15 h-30 z h-30 v-15 z v-15 h30 z"/></clipPath>
                            <g clip-path="url(#ukFlagClip)">
                                <path d="M0,0 v30 h60 v-30 z" fill="#012169"/>
                                <path d="M0,0 L60,30 M60,0 L0,30" stroke="#fff" stroke-width="6"/>
                                <path d="M0,0 L60,30 M60,0 L0,30" clip-path="url(#ukFlagDiag)" stroke="#C8102E" stroke-width="4"/>
                                <path d="M30,0 v30 M0,15 h60" stroke="#fff" stroke-width="10"/>
                                <path d="M30,0 v30 M0,15 h60" stroke="#C8102E" stroke-width="6"/>
                            </g>
                        </svg>
                        <span class="visually-hidden">English</span>
                    </a>
                </div>
                <style>
                    .lang-switch { display: inline-flex; align-items: center; gap: 4px; padding: 3px; border: 1px solid #e2e8f0; border-radius: 999px; background: #fff; }
                    .lang-switch a { display: inline-flex; padding: 3px; border-radius: 999px; line-height: 0; transition: background .15s ease; }
                    .lang-switch .lang-flag { width: 24px; height: 16px; border-radius: 3px; box-shadow: 0 0 0 1px rgba(15, 23, 42, 0.15); opacity: 0.55; transition: opacity .15s ease, transform .15s ease; }
                    .lang-switch a:hover .lang-flag { opacity: 0.9; transform: translateY(-1px); }
                    .lang-switch a.active { background: #eff6ff; }
                    .lang-switch a.active .lang-flag { opacity: 1; box-shadow: 0 0 0 1px rgba(15, 23, 42, 0.2), 0 0 0 3px #bfdbfe; }
                    .lang-switch a:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
                    @media (max-width: 991.98px) { .lang-switch { align-self: flex-start; gap: 8px; } .lang-switch a { padding: 6px; } .lang-switch .lang-flag { width: 33px; height: 22px; } }
                </style>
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
                    <div class="dropdown">
                        <button class="btn nav-user-toggle dropdown-toggle d-flex align-items-center gap-2<?= $userActive ? ' is-active' : '' ?>"
                                type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="<?= __('Hesap menüsü') ?>">
                            <span class="nav-avatar" style="<?= ui_avatar_style($navUser['name'] ?? '') ?>"><?= htmlspecialchars(ui_initials($navUser['name'] ?? '')) ?></span>
                            <span class="fw-semibold nav-hide-lg"><?= htmlspecialchars($navFirstName) ?></span>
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
                    <a href="/login" class="btn btn-outline-primary btn-sm px-3 fw-semibold">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> <?= __('Giriş Yap') ?>

                    </a>
                    <a href="/register" class="btn btn-primary btn-sm px-3 fw-semibold">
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
    /* 992–1199 px: menü tek satıra sığsın diye buton yazısı ve isim gizlenir, simgeler kalır */
    @media (min-width: 992px) and (max-width: 1199.98px) {
        .nav-hide-lg { display: none; }
        .site-navbar .navbar-nav.ms-lg-4 { margin-left: 1rem !important; }
        .site-navbar .nav-link { padding: 6px 8px !important; }
        .nav-user-toggle { padding-right: 8px; }
    }
    @media (max-width: 991.98px) {
        .site-navbar .navbar-collapse { padding-top: 8px; }
        .site-navbar .navbar-nav .nav-link { width: 100%; padding: 10px 12px !important; }
        .site-navbar .dropdown-menu { box-shadow: none !important; border: 1px solid #e2e8f0 !important; }
        .site-navbar .nav-user-menu { position: static; width: 100%; margin-top: 6px; }
        .nav-user-toggle { width: 100%; justify-content: flex-start; padding: 6px 12px 6px 6px; border-radius: 12px; }
        .site-navbar .btn { width: 100%; }
    }
</style>
