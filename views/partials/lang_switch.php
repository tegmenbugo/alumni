<?php
/**
 * Dil seçici (bayraklar) - Hafta 13 · i18n
 * Navbar'da iki yerde kullanılır: mobilde ☰ düğmesinin yanında, masaüstünde menünün içinde.
 * Değişkenler: $langSwitchId (SVG id son eki, sayfada benzersiz olmalı), $langSwitchClass (ek CSS sınıfları),
 *              $langSwitchPathOnly (true: bağlantı sorgu metnini taşımaz, hata sayfaları kullanır)
 * Bayraklar SVG'dir: emoji bayraklar Windows'ta harf olarak ("TR", "GB") görünür.
 */
$navLang = \App\Core\Lang::current();
$langSwitchId = $langSwitchId ?? '';
?>
<div class="lang-switch <?= $langSwitchClass ?? '' ?>" role="group" aria-label="Dil / Language">
    <a href="<?= htmlspecialchars(\App\Core\Lang::switchUrl('tr', empty($langSwitchPathOnly))) ?>" class="<?= $navLang === 'tr' ? 'active' : '' ?>" hreflang="tr" lang="tr" title="Türkçe" <?= $navLang === 'tr' ? 'aria-current="true"' : '' ?>>
        <svg class="lang-flag" viewBox="0 0 1200 800" aria-hidden="true" focusable="false">
            <rect width="1200" height="800" fill="#E30A17"/>
            <circle cx="425" cy="400" r="200" fill="#fff"/>
            <circle cx="475" cy="400" r="160" fill="#E30A17"/>
            <path fill="#fff" d="M583.334 400L764.235 458.779 652.431 304.894V495.106L764.235 341.221z"/>
        </svg>
        <span class="visually-hidden">Türkçe</span>
    </a>
    <a href="<?= htmlspecialchars(\App\Core\Lang::switchUrl('en', empty($langSwitchPathOnly))) ?>" class="<?= $navLang === 'en' ? 'active' : '' ?>" hreflang="en" lang="en" title="English" <?= $navLang === 'en' ? 'aria-current="true"' : '' ?>>
        <svg class="lang-flag" viewBox="0 0 60 30" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
            <clipPath id="ukFlagClip<?= $langSwitchId ?>"><path d="M0,0 v30 h60 v-30 z"/></clipPath>
            <clipPath id="ukFlagDiag<?= $langSwitchId ?>"><path d="M30,15 h30 v15 z v15 h-30 z h-30 v-15 z v-15 h30 z"/></clipPath>
            <g clip-path="url(#ukFlagClip<?= $langSwitchId ?>)">
                <path d="M0,0 v30 h60 v-30 z" fill="#012169"/>
                <path d="M0,0 L60,30 M60,0 L0,30" stroke="#fff" stroke-width="6"/>
                <path d="M0,0 L60,30 M60,0 L0,30" clip-path="url(#ukFlagDiag<?= $langSwitchId ?>)" stroke="#C8102E" stroke-width="4"/>
                <path d="M30,0 v30 M0,15 h60" stroke="#fff" stroke-width="10"/>
                <path d="M30,0 v30 M0,15 h60" stroke="#C8102E" stroke-width="6"/>
            </g>
        </svg>
        <span class="visually-hidden">English</span>
    </a>
</div>
<?php if (empty($GLOBALS['langSwitchStyled'])): $GLOBALS['langSwitchStyled'] = true; ?>
<style>
    .lang-switch { display: inline-flex; align-items: center; gap: 4px; padding: 3px; border: 1px solid #e2e8f0; border-radius: 999px; background: #fff; }
    .lang-switch a { display: inline-flex; padding: 3px; border-radius: 999px; line-height: 0; transition: background .15s ease; }
    .lang-switch .lang-flag { width: 24px; height: 16px; border-radius: 3px; box-shadow: 0 0 0 1px rgba(15, 23, 42, 0.15); opacity: 0.55; transition: opacity .15s ease, transform .15s ease; }
    .lang-switch a:hover .lang-flag { opacity: 0.9; transform: translateY(-1px); }
    .lang-switch a.active { background: #eff6ff; }
    .lang-switch a.active .lang-flag { opacity: 1; box-shadow: 0 0 0 1px rgba(15, 23, 42, 0.2), 0 0 0 3px #bfdbfe; }
    .lang-switch a:focus-visible { outline: 2px solid #1e3a8a; outline-offset: 2px; }
    @media (max-width: 991.98px) { .lang-switch { gap: 4px; } .lang-switch a { padding: 4px; } .lang-switch .lang-flag { width: 27px; height: 18px; } .site-navbar .navbar-toggler { padding: 4px 8px; } .site-navbar .navbar-brand { margin-right: 6px; } }
</style>
<?php endif; ?>
