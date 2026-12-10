<?php
/**
 * Proje Logosu: Beyazıt Kapısı Silüeti (Hafta 13)
 * İstanbul Üniversitesi'nin simgesi olan tarihi giriş kapısından esinlenerek projeye özel çizilmiş,
 * yazı ve amblem içermeyen sade bir SVG silüetidir (resmi üniversite logosu değildir).
 * Rengi kapsayıcı elemanın CSS "color" değerinden alır (currentColor).
 *
 * Kullanım: <?php $gateLogoHeight = 36; include __DIR__ . '/gate_logo.php'; ?>
 */
$gateLogoHeight = (int)($gateLogoHeight ?? 36);
// Aynı sayfada birden fazla logo olduğunda SVG maske kimlikleri çakışmasın
$GLOBALS['gateLogoCount'] = ($GLOBALS['gateLogoCount'] ?? 0) + 1;
$gateLogoMaskId = 'gateLogoMask' . $GLOBALS['gateLogoCount'];
?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 80" height="<?= $gateLogoHeight ?>" style="width: auto; display: block;" role="img" aria-label="<?= __('Tarihi kapı silüeti') ?>">
    <defs>
        <mask id="<?= $gateLogoMaskId ?>">
            <rect x="0" y="0" width="120" height="80" fill="#fff"/>
            <!-- Orta at nalı kemer -->
            <path d="M51 78 V47 A10 10 0 1 1 69 47 V78 Z" fill="#000"/>
            <!-- Orta bloğun yan kemerleri -->
            <path d="M37.5 78 V57 A4.5 4.5 0 0 1 46.5 57 V78 Z" fill="#000"/>
            <path d="M73.5 78 V57 A4.5 4.5 0 0 1 82.5 57 V78 Z" fill="#000"/>
            <!-- Kitabe bandı -->
            <rect x="42" y="21" width="36" height="3" rx="1" fill="#000"/>
            <!-- Sol kule: kapılar ve pencere -->
            <path d="M9 78 V68 A4 4 0 0 1 17 68 V78 Z" fill="#000"/>
            <path d="M21 78 V68 A4 4 0 0 1 29 68 V78 Z" fill="#000"/>
            <path d="M16.5 52 V44 A2.5 2.5 0 0 1 21.5 44 V52 Z" fill="#000"/>
            <!-- Sağ kule: kapılar ve pencere -->
            <path d="M91 78 V68 A4 4 0 0 1 99 68 V78 Z" fill="#000"/>
            <path d="M103 78 V68 A4 4 0 0 1 111 68 V78 Z" fill="#000"/>
            <path d="M98.5 52 V44 A2.5 2.5 0 0 1 103.5 44 V52 Z" fill="#000"/>
        </mask>
    </defs>
    <g fill="currentColor" mask="url(#<?= $gateLogoMaskId ?>)">
        <!-- Sol kule ve dişler -->
        <rect x="4" y="30" width="30" height="48"/>
        <rect x="4" y="25" width="4" height="6"/>
        <rect x="10.5" y="25" width="4" height="6"/>
        <rect x="17" y="25" width="4" height="6"/>
        <rect x="23.5" y="25" width="4" height="6"/>
        <rect x="30" y="25" width="4" height="6"/>
        <!-- Sağ kule ve dişler -->
        <rect x="86" y="30" width="30" height="48"/>
        <rect x="86" y="25" width="4" height="6"/>
        <rect x="92.5" y="25" width="4" height="6"/>
        <rect x="99" y="25" width="4" height="6"/>
        <rect x="105.5" y="25" width="4" height="6"/>
        <rect x="112" y="25" width="4" height="6"/>
        <!-- Orta blok, korniş ve tepe -->
        <rect x="33.5" y="16" width="53" height="62"/>
        <rect x="31" y="12" width="58" height="5" rx="1"/>
        <rect x="48" y="7" width="24" height="6"/>
        <rect x="55" y="3.5" width="10" height="4" rx="1"/>
        <!-- Zemin -->
        <rect x="2" y="77" width="116" height="2"/>
    </g>
</svg>
