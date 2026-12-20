<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Alumni Tracking System · İstanbul Üniversitesi Mezun Takip Portalı') ?></title>
    <?php include __DIR__ . '/partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-blue: #1e3a8a;
            --accent-blue: #1e3a8a;
            --light-bg: #f8fafc;
            --card-border: #e2e8f0;
        }
        body {
            background-color: var(--light-bg);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1e293b;
        }
        .navbar-custom {
            background: #ffffff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
            border-bottom: 1px solid var(--card-border);
        }
        /* Hafta 14 cilası: Beyazıt Kapısı fotoğraflı hero; metin solda, koyu geçiş üzerinde */
        .hero-section {
            position: relative;
            color: #ffffff;
            min-height: min(84vh, 820px);
            display: flex;
            align-items: center;
            /* Menü (64 px) hero'nun üzerinde saydam durduğu için hero yukarı, menünün altına uzanır */
            margin-top: -64px;
            padding: 160px 0 96px;
            background-color: #0b1630;
            border-radius: 0 0 30px 30px;
            overflow: hidden;
        }
        /* Fotoğraf büyütülmez (keskin kalsın): hero yüksekliğine sığar (3:2), sağa yaslanır ve kendi
           sol kenarı maskeyle koyu zemine erir; hangi ekran genişliğinde olursa olsun dikiş görünmez. */
        /* Hafta 14: birden fazla fotoğraf, yumuşak geçişle (crossfade). Ok/nokta yok; yazı sabit kalır. */
        .hero-slides {
            position: absolute;
            top: 0;
            right: 0;
            height: 100%;
            aspect-ratio: 3 / 2;
            -webkit-mask-image: linear-gradient(90deg, transparent 0%, rgba(0, 0, 0, 0.55) 22%, #000 48%);
                    mask-image: linear-gradient(90deg, transparent 0%, rgba(0, 0, 0, 0.55) 22%, #000 48%);
        }
        .hero-slide {
            position: absolute;
            inset: 0;
            background: var(--img, none) center 42% / cover no-repeat;
            opacity: 0;
            transition: opacity 1.2s ease;
        }
        .hero-slide.is-active { opacity: 1; }
        .hero-caption { transition: opacity .6s ease; }
        /* İlk izlenim: aktif fotoğraf çok yavaş yakınlaşır (Ken Burns), yazılar sırayla belirir */
        .hero-slide { transform-origin: 62% 45%; will-change: opacity, transform; }
        .hero-slide.is-active { animation: heroKenBurns 6s ease-out forwards; } /* 4 sn aralık + 1,2 sn geçiş boyunca sürer */
        @keyframes heroKenBurns { from { transform: scale(1); } to { transform: scale(1.07); } }
        .hero-intro > * { animation: heroIn .75s cubic-bezier(.2, .7, .2, 1) both; }
        .hero-intro > :nth-child(2) { animation-delay: .08s; }
        .hero-intro > :nth-child(3) { animation-delay: .18s; }
        .hero-intro > :nth-child(4) { animation-delay: .28s; }
        .hero-intro > :nth-child(5) { animation-delay: .4s; }
        @keyframes heroIn { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
        @media (prefers-reduced-motion: reduce) {
            .hero-slide, .hero-caption { transition: none; }
            .hero-slide.is-active, .hero-intro > * { animation: none; }
        }
        /* Metnin okunabilirliği: soldan koyu, alttan hafif karartma */
        .hero-section::after {
            content: "";
            position: absolute;
            inset: 0;
            background:
                linear-gradient(90deg, rgba(11, 22, 48, 0.9) 0%, rgba(11, 22, 48, 0.55) 40%, rgba(11, 22, 48, 0) 70%),
                linear-gradient(0deg, rgba(11, 22, 48, 0.45) 0%, rgba(11, 22, 48, 0) 30%);
            pointer-events: none;
        }
        .hero-section > .container, .hero-section .hero-caption { position: relative; z-index: 1; }
        .hero-section .hero-caption { position: absolute; }
        .hero-eyebrow {
            color: var(--brand-gold);
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .hero-eyebrow::before {
            content: "";
            width: 28px;
            height: 1px;
            background: var(--brand-gold);
        }
        .hero-title {
            font-weight: 600;
            line-height: 1.05;
            font-size: clamp(2.3rem, 4.6vw, 3.9rem);
        }
        .hero-title .hero-accent {
            color: var(--brand-gold);
            font-style: italic;
            font-weight: 500;
        }
        .hero-lead {
            font-size: 1.15rem;
            line-height: 1.7;
            color: rgba(255, 255, 255, 0.86);
            max-width: 560px;
        }
        .btn-gold {
            background: var(--brand-gold);
            border: 1px solid var(--brand-gold);
            color: var(--brand-ink);
        }
        .btn-gold:hover, .btn-gold:focus {
            background: #d9b764;
            border-color: #d9b764;
            color: var(--brand-ink);
        }
        .hero-actions .btn-outline-light { border-color: rgba(255, 255, 255, 0.55); }
        .hero-actions .btn-outline-light:hover { background: rgba(255, 255, 255, 0.12); color: #fff; }
        .hero-caption {
            position: absolute;
            right: 22px;
            bottom: 16px;
            font-size: 0.72rem;
            letter-spacing: 0.06em;
            color: rgba(255, 255, 255, 0.65);
        }
        .section-eyebrow { color: #a07d2c; }
        /* Hafta 14: dört ayrı kart yerine ayraçlı tek şerit; her öğe bir bağlantı veya grafik düğmesi */
        .stats-section { margin-top: 48px; }
        .stats-strip {
            display: grid; grid-template-columns: repeat(4, 1fr);
            background: #ffffff; border: 1px solid var(--card-border); border-radius: 16px; overflow: hidden;
        }
        .stat-item {
            display: flex; flex-direction: column; align-items: flex-start; gap: 2px;
            padding: 22px 26px; text-align: left; text-decoration: none; color: inherit;
            background: transparent; border: 0; border-left: 1px solid var(--card-border);
            transition: background-color .15s ease;
        }
        .stat-item:first-child { border-left: 0; }
        .stat-item:hover, .stat-item:focus-visible { background: #f6f8fc; color: inherit; }
        .stat-item:focus-visible { outline: 2px solid var(--brand-navy); outline-offset: -2px; }
        .stat-item[disabled] { cursor: default; }
        .stat-value { font-family: var(--font-display); font-size: 2rem; font-weight: 700; line-height: 1.1; color: var(--brand-ink); white-space: nowrap; }
        .stat-label { font-size: .9rem; font-weight: 600; color: #475569; }
        .stat-hint { margin-top: 6px; font-size: .8rem; font-weight: 600; color: var(--brand-navy); opacity: .55; transition: opacity .15s ease; }
        .stat-item:hover .stat-hint, .stat-item:focus-visible .stat-hint { opacity: 1; }
        @media (max-width: 767.98px) {
            .stats-section { margin-top: 32px; }
            .stats-strip { grid-template-columns: repeat(2, 1fr); }
            .stat-item { padding: 16px 18px; }
            .stat-item:nth-child(3) { border-left: 0; }
            .stat-item:nth-child(n+3) { border-top: 1px solid var(--card-border); }
            .stat-value { font-size: 1.5rem; }
        }
        /* Açılır penceredeki yatay çubuk grafikler (satırlar filtreli listeye bağlantı) */
        .chart-legend { display: flex; gap: 16px; }
        .legend-dot { display: inline-block; width: 10px; height: 10px; border-radius: 3px; vertical-align: -1px; }
        .legend-graduates { background: var(--brand-navy); }
        .legend-students { background: var(--brand-gold); }
        .bar-chart { display: flex; flex-direction: column; gap: 2px; }
        .bar-row {
            display: grid; grid-template-columns: 52px 1fr 36px; align-items: center; gap: 10px;
            padding: 5px 8px; border-radius: 8px; text-decoration: none; color: inherit;
        }
        .bar-chart-wide .bar-row { grid-template-columns: minmax(0, 260px) 1fr auto; }
        a.bar-row:hover, a.bar-row:focus-visible { background: #f1f4fa; color: inherit; }
        .bar-row.is-empty { color: #94a3b8; }
        .bar-label { font-size: .85rem; font-weight: 600; }
        .bar-track { display: flex; height: 14px; background: #eef1f6; border-radius: 4px; overflow: hidden; }
        .bar-fill { display: block; height: 100%; }
        .bar-count { font-size: .8rem; font-weight: 600; color: #475569; text-align: right; }
        @media (max-width: 575.98px) {
            .bar-chart-wide .bar-row { grid-template-columns: minmax(0, 1fr) auto; }
            .bar-chart-wide .bar-track { grid-column: 1 / -1; grid-row: 2; }
        }
        .hero-signature {
            font-size: 1.05rem;
            letter-spacing: 0.02em;
            color: rgba(255, 255, 255, 0.95);
        }
        .hero-signature a {
            color: #ffffff;
            text-decoration: none;
            border-bottom: 2px solid #f59e0b;
            padding-bottom: 1px;
        }
        .hero-signature a:hover {
            color: #fde68a;
        }
        /* Hafta 14 · ilk izlenim: "Neler sunuyoruz" fotoğraf + numaralı satırlar (simgeli kartların yerine) */
        .features-editorial { padding-top: 72px; padding-bottom: 64px; }
        /* Fotoğraf altın çerçevenin içinde, dört yandan eşit (12 px) boşlukla durur */
        .features-photo { position: relative; margin: 0; padding: 12px; border: 1px solid var(--brand-gold); border-radius: 28px; }
        .features-photo img {
            position: relative;
            display: block;
            width: 100%;
            height: auto; /* width/height özellikleri en-boy oranını ezmesin */
            aspect-ratio: 4 / 5;
            object-fit: cover;
            object-position: 50% 60%;
            border-radius: 18px;
            box-shadow: 0 18px 36px rgba(11, 22, 48, 0.16);
        }
        .features-photo figcaption {
            position: absolute;
            left: 28px;
            bottom: 26px;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(11, 22, 48, 0.6);
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.72rem;
            letter-spacing: 0.04em;
        }
        .feature-list { list-style: none; padding: 0; margin: 0; border-top: 1px solid var(--card-border); }
        .feature-row {
            display: grid;
            grid-template-columns: 64px 1fr;
            gap: 8px;
            padding: 22px 0;
            border-bottom: 1px solid var(--card-border);
        }
        .feature-num {
            font-family: var(--font-display);
            font-size: 2rem;
            line-height: 1;
            font-weight: 500;
            font-style: italic;
            color: var(--brand-gold);
            transition: transform .25s ease;
        }
        .feature-row:hover .feature-num { transform: translateX(4px); }
        .feature-title { font-family: var(--font-display); font-size: 1.25rem; font-weight: 600; margin-bottom: 6px; color: var(--brand-ink); }
        .feature-note { display: block; margin-top: 6px; font-weight: 600; color: #6b5317; }
        .feature-link { font-size: 0.88rem; font-weight: 600; color: var(--brand-navy); text-decoration: none; }
        .feature-link:hover { text-decoration: underline; text-underline-offset: 3px; }
        .feature-link-muted { color: #64748b; }
        @media (max-width: 991.98px) {
            .features-editorial { padding-top: 56px; }
            .features-photo img { aspect-ratio: 16 / 10; }
        }
        @media (max-width: 575.98px) {
            .feature-row { grid-template-columns: 48px 1fr; }
            .feature-num { font-size: 1.6rem; }
        }
        .dev-console {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--card-border);
            padding: 25px;
        }
        .endpoint-row {
            font-family: monospace;
            font-size: 0.85rem;
        }
        /* Hafta 14 · ilk izlenim: mentor vitrini, hero'yu hatırlatan lacivert bant */
        .mentor-band {
            position: relative;
            margin-top: 72px;
            padding: 64px 0;
            background: var(--brand-ink);
            color: #ffffff;
            overflow: hidden;
        }
        .mentor-band::before {
            content: "";
            position: absolute;
            inset: 0;
            background: url('/assets/img/hero-courtyard-mobile.jpg') center 60% / cover no-repeat;
            opacity: 0.12;
            filter: grayscale(0.4);
        }
        .mentor-band > .container { position: relative; }
        .mentor-band h2 { color: #ffffff; }
        .mentor-band .section-eyebrow { color: var(--brand-gold); }
        .mentor-band .lead-muted { color: rgba(255, 255, 255, 0.72); max-width: 560px; }
        .mentor-card {
            position: relative;
            display: flex;
            flex-direction: column;
            height: 100%;
            background: #ffffff;
            color: #0f172a;
            border-radius: 16px;
            padding: 22px 20px 18px;
            text-decoration: none;
            border-top: 3px solid var(--brand-gold);
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .mentor-card:hover { transform: translateY(-4px); box-shadow: 0 18px 36px rgba(0, 0, 0, 0.28); color: #0f172a; }
        .mentor-avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            border: 2px solid;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.05rem;
            flex-shrink: 0;
        }
        .mentor-name { font-family: var(--font-display); font-weight: 600; font-size: 1.1rem; line-height: 1.25; }
        .mentor-card .mentor-chip { font-size: 0.74rem; padding: 3px 10px; }
        .mentor-cta { margin-top: auto; padding-top: 14px; font-size: 0.85rem; font-weight: 600; color: var(--brand-navy); }
        .btn-outline-gold { border: 1px solid var(--brand-gold); color: var(--brand-gold); }
        .home-ann-list { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04); }
        .btn-outline-gold:hover, .btn-outline-gold:focus { background: var(--brand-gold); color: var(--brand-ink); }
        @media (max-width: 575.98px) {
            .mentor-band { margin-top: 56px; padding: 48px 0; }
        }
        .latest-job-card {
            display: block;
            height: 100%;
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 20px;
            color: inherit;
            text-decoration: none;
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }
        .latest-job-card:hover {
            transform: translateY(-3px);
            border-color: #bfdbfe;
            box-shadow: 0 12px 24px rgba(30, 58, 138, 0.08);
            color: inherit;
        }
        .latest-job-title {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            overflow-wrap: anywhere;
            line-height: 1.3;
        }
        .latest-job-logo {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            border: 2px solid;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        @media (max-width: 991.98px) {
            .hero-section {
                min-height: auto;
                padding: 136px 0 88px; /* 72 + menü yüksekliği */
            }
            .hero-slides {
                width: 100%;
                aspect-ratio: auto;
                -webkit-mask-image: none;
                        mask-image: none;
            }
            /* Mobilde daha hafif sürüm ve her karenin kendi odak noktası */
            .hero-slide {
                background-image: var(--img-m, none);
                background-position: var(--pos-m, 50% 50%);
            }
            .hero-section::after {
                /* Mobil: fotoğraf daha belirgin; okunurluğu yazıların hafif gölgesi ve alttaki koyu geçiş sağlar */
                background: linear-gradient(180deg, rgba(11, 22, 48, 0.35) 0%, rgba(11, 22, 48, 0.58) 40%, rgba(11, 22, 48, 0.78) 100%);
            }
            .hero-section .hero-title,
            .hero-section .hero-lead,
            .hero-section .hero-eyebrow {
                text-shadow: 0 1px 2px rgba(11, 22, 48, 0.55), 0 2px 14px rgba(11, 22, 48, 0.45);
            }
            .hero-caption { display: none; }
        }
        @media (max-width: 575.98px) {
            .hero-actions .btn { width: 100%; }
            .hero-section { padding: 120px 0 72px; } /* 56 + menü yüksekliği */
        }
    </style>
</head>
<body>
    <?php
        include_once __DIR__ . '/partials/ui_helpers.php';
        $homeUser = \App\Middlewares\AuthMiddleware::user();
        $homeFirstName = $homeUser ? explode(' ', trim($homeUser['name'] ?? ''))[0] : '';
        $homeCanPost = $homeUser && \App\Middlewares\AuthMiddleware::canPostJob($homeUser);
        $latestJobs = $latestJobs ?? [];
    ?>

    <!-- 1. DİNAMİK ROL TABANLI ÜST NAVİGASYON (NAVBAR) -->
    <?php
        $navbarId = 'mainNav';
        $extraActions = '';
        $navOverHero = true; // Hafta 14: menü hero fotoğrafının üzerinde saydam başlar
        include __DIR__ . '/partials/navbar.php';
    ?>

    <!-- 2. HERO SECTION (KARŞILAMA ALANI) -->
    <section id="main" class="hero-section" aria-label="<?= __('İstanbul Üniversitesi Mezun Ağı') ?>">
        <?php
            // İlk kare hemen yüklenir; diğerleri sayfa açıldıktan sonra, sırası gelmeden hemen önce yüklenir.
            // --pos-m: mobilde (tam genişlik, kırpılmış) karenin odak noktası
            $heroSlides = [
                ['img' => 'hero-gate',        'pos' => '60% 40%', 'caption' => __('Beyazıt Kapısı · İstanbul Üniversitesi')],
                ['img' => 'hero-campus',      'pos' => '50% 55%', 'caption' => __('Rektörlük Binası · Beyazıt Kampüsü')],
                ['img' => 'hero-courtyard',   'pos' => '55% 60%', 'caption' => __('Kampüsten Süleymaniye\'ye')],
                ['img' => 'hero-facade',      'pos' => '55% 65%', 'caption' => __('İstanbul Üniversitesi · Beyazıt Kampüsü')],
                ['img' => 'hero-suleymaniye', 'pos' => '45% 60%', 'caption' => __('Süleymaniye ve Haliç')],
                ['img' => 'hero-tower-night', 'pos' => '62% 55%', 'caption' => __('Beyazıt Kulesi')],
            ];
        ?>
        <div class="hero-slides" aria-hidden="true">
            <?php foreach ($heroSlides as $i => $slide): ?>
                <?php $desk = '/assets/img/' . $slide['img'] . '.jpg'; $mob = '/assets/img/' . $slide['img'] . '-mobile.jpg'; ?>
                <div class="hero-slide<?= $i === 0 ? ' is-active' : '' ?>"
                     data-caption="<?= htmlspecialchars($slide['caption']) ?>"
                     data-img="<?= $desk ?>" data-img-m="<?= $mob ?>"
                     style="--pos-m: <?= $slide['pos'] ?>;<?= $i === 0 ? " --img: url('{$desk}'); --img-m: url('{$mob}');" : '' ?>"></div>
            <?php endforeach; ?>
        </div>
        <div class="container">
            <div class="row">
                <div class="col-lg-7 col-xl-6 hero-intro">
                    <div class="eyebrow hero-eyebrow mb-3">
                        <?php if ($homeUser): ?>
                            <?= __('Tekrar hoş geldin,') ?> <?= htmlspecialchars($homeFirstName) ?>!
                        <?php else: ?>
                            <?= __('İstanbul Üniversitesi Mezun Ağı') ?>
                        <?php endif; ?>
                    </div>
                    <h1 class="hero-title mb-4">
                        <?= __('İstanbul Üniversitesi Mezunları') ?><br>
                        <span class="hero-accent"><?= __('Tek Bir Çatıda Buluşuyor') ?></span>
                    </h1>
                    <p class="hero-lead mb-4">
                        <?= __('Kariyer yolculuğunu paylaş, mezunlar ağına katıl, staj ve iş fırsatlarını keşfet. 
                        Öğrenciler ile sektör profesyonelleri arasındaki en güçlü köprü.') ?>
                    </p>
                    <div class="d-flex gap-3 flex-wrap hero-actions">
                        <?php if ($homeUser): ?>
                            <!-- Feedback 1a: Giriş yapmış kullanıcıya rolüne uygun eylemler -->
                            <a href="/dashboard" class="btn btn-gold btn-lg px-4 py-2 fw-semibold">
                                <i class="bi bi-speedometer2" aria-hidden="true"></i> <?= __('Panelime Git') ?>
                            </a>
                            <?php if ($homeCanPost): ?>
                                <a href="/jobs?new=1" class="btn btn-outline-light btn-lg px-4 py-2 fw-semibold">
                                    <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= __('Yeni İlan Yayınla') ?>
                                </a>
                            <?php endif; ?>
                            <a href="/jobs" class="btn btn-outline-light btn-lg px-4 py-2 fw-semibold">
                                <i class="bi bi-briefcase" aria-hidden="true"></i> <?= __('İlanlara Göz At') ?>
                            </a>
                        <?php else: ?>
                            <a href="/register" class="btn btn-gold btn-lg px-4 py-2 fw-semibold">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i> <?= __('Hemen Kayıt Ol') ?>
                            </a>
                            <a href="/users" class="btn btn-outline-light btn-lg px-4 py-2 fw-semibold">
                                <i class="bi bi-people" aria-hidden="true"></i> <?= __('Mezunları Keşfet') ?>
                            </a>
                            <a href="/jobs" class="btn btn-outline-light btn-lg px-4 py-2 fw-semibold">
                                <i class="bi bi-briefcase" aria-hidden="true"></i> <?= __('Kariyer Fırsatları →') ?>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="hero-signature mt-4">
                        <?= __('Designed &amp; Developed by') ?>
                        <a href="https://github.com/tegmenbugo" target="_blank" rel="noopener" class="fw-bold"><?= __('Battal Buğra Karataş') ?></a>
                    </div>
                </div>
            </div>
        </div>
        <div class="hero-caption" aria-hidden="true"><?= htmlspecialchars($heroSlides[0]['caption']) ?></div>
    </section>

    <!-- 3. CANLI İSTATİSTİK SAYAÇLARI (STATS) -->
    <!-- Kartlar hero'dan ayrı, nefes alan bir boşlukla durur (önceden hero'nun altına taşıyordu) -->
    <!-- Hafta 14: tıklanabilir istatistik şeridi. Kullanıcı ve ilan sayısı ilgili sayfaya gider;
         yıl ve şirket sayıları açılır pencerede grafik gösterir (grafik satırları filtreli listeye gider). -->
    <section class="container stats-section">
        <div class="stats-strip">
            <a class="stat-item" href="/users">
                <span class="stat-value"><?= isset($stats['users']) ? (int)$stats['users'] : '-' ?></span>
                <span class="stat-label"><?= __('Kayıtlı Kullanıcı') ?></span>
                <span class="stat-hint"><?= __('Mezun rehberi') ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
            </a>
            <a class="stat-item" href="/jobs">
                <span class="stat-value"><?= isset($stats['activeJobs']) ? (int)$stats['activeJobs'] : '-' ?></span>
                <span class="stat-label"><?= __('Aktif İş & Staj İlanı') ?></span>
                <span class="stat-hint"><?= __('İlanları gör') ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
            </a>
            <button type="button" class="stat-item" data-bs-toggle="modal" data-bs-target="#yearChartModal"<?= empty($yearCounts) ? ' disabled' : '' ?>>
                <span class="stat-value"><?= !empty($stats['years']) ? (int)$stats['years']['min'] . '–' . (int)$stats['years']['max'] : '-' ?></span>
                <span class="stat-label"><?= __('Mezuniyet Yelpazesi') ?></span>
                <span class="stat-hint"><?= __('Yıllara göre dağılım') ?> <i class="bi bi-bar-chart" aria-hidden="true"></i></span>
            </button>
            <button type="button" class="stat-item" data-bs-toggle="modal" data-bs-target="#companyChartModal"<?= empty($companyBreakdown) ? ' disabled' : '' ?>>
                <span class="stat-value"><?= isset($stats['companies']) ? (int)$stats['companies'] : '-' ?></span>
                <span class="stat-label"><?= __('Farklı Şirket') ?></span>
                <span class="stat-hint"><?= __('Şirketleri gör') ?> <i class="bi bi-bar-chart" aria-hidden="true"></i></span>
            </button>
        </div>
    </section>

    <?php
        $yearMax = 1;
        foreach ($yearCounts as $yc) { $yearMax = max($yearMax, $yc['graduates'] + $yc['students']); }
        $companyMax = 1;
        foreach ($companyBreakdown as $cb) { $companyMax = max($companyMax, $cb['people'] + $cb['jobs']); }
    ?>
    <!-- Mezuniyet yılı dağılımı -->
    <div class="modal fade" id="yearChartModal" tabindex="-1" aria-labelledby="yearChartTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h2 class="modal-title h5 fw-bold" id="yearChartTitle"><?= __('Mezuniyet yıllarına göre dağılım') ?></h2>
                        <p class="small text-muted mb-0"><?= __('Bir yıla tıklayınca o yılın kişileri mezun rehberinde listelenir.') ?></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Kapat') ?>"></button>
                </div>
                <div class="modal-body">
                    <div class="chart-legend small text-muted mb-2">
                        <span><i class="legend-dot legend-graduates"></i> <?= __('Mezun / akademisyen') ?></span>
                        <span><i class="legend-dot legend-students"></i> <?= __('Öğrenci (beklenen yıl)') ?></span>
                    </div>
                    <div class="bar-chart">
                        <?php foreach (array_reverse($yearCounts, true) as $year => $yc): $total = $yc['graduates'] + $yc['students']; ?>
                            <?php $rowTag = $total > 0 ? 'a href="/users?year=' . (int)$year . '"' : 'div'; ?>
                            <<?= $rowTag ?> class="bar-row<?= $total ? '' : ' is-empty' ?>" aria-label="<?= htmlspecialchars(__('{year}: {count} kişi', ['year' => $year, 'count' => $total])) ?>">
                                <span class="bar-label"><?= (int)$year ?></span>
                                <span class="bar-track">
                                    <span class="bar-fill legend-graduates" style="width: <?= round($yc['graduates'] / $yearMax * 100, 1) ?>%"></span><span class="bar-fill legend-students" style="width: <?= round($yc['students'] / $yearMax * 100, 1) ?>%"></span>
                                </span>
                                <span class="bar-count"><?= $total ?></span>
                            </<?= $total > 0 ? 'a' : 'div' ?>>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Şirket dağılımı (kişiler + açık ilanlar; "Farklı Şirket" sayısıyla aynı kaynak) -->
    <div class="modal fade" id="companyChartModal" tabindex="-1" aria-labelledby="companyChartTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h2 class="modal-title h5 fw-bold" id="companyChartTitle"><?= __('Mezunların çalıştığı ve ilan veren şirketler') ?></h2>
                        <p class="small text-muted mb-0"><?= __('Bir şirkete tıklayınca o şirketteki mezunlar ya da ilanları listelenir.') ?></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= __('Kapat') ?>"></button>
                </div>
                <div class="modal-body">
                    <div class="chart-legend small text-muted mb-2">
                        <span><i class="legend-dot legend-graduates"></i> <?= __('Kişi') ?></span>
                        <span><i class="legend-dot legend-students"></i> <?= __('Açık ilan') ?></span>
                    </div>
                    <div class="bar-chart bar-chart-wide">
                        <?php foreach ($companyBreakdown as $cb): ?>
                            <?php $href = $cb['people'] > 0 ? '/users?q=' . rawurlencode($cb['name']) : '/jobs?q=' . rawurlencode($cb['name']); ?>
                            <a class="bar-row" href="<?= htmlspecialchars($href) ?>">
                                <span class="bar-label text-truncate"><?= ui_company_icon($cb['name']) ?> <?= htmlspecialchars($cb['name']) ?></span>
                                <span class="bar-track">
                                    <span class="bar-fill legend-graduates" style="width: <?= round($cb['people'] / $companyMax * 100, 1) ?>%"></span><span class="bar-fill legend-students" style="width: <?= round($cb['jobs'] / $companyMax * 100, 1) ?>%"></span>
                                </span>
                                <span class="bar-count text-nowrap"><?= htmlspecialchars(implode(' · ', array_filter([
                                    $cb['people'] ? __('{n} kişi', ['n' => $cb['people']]) : '',
                                    $cb['jobs'] ? __('{n} ilan', ['n' => $cb['jobs']]) : '',
                                ]))) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3b. SON EKLENEN İLANLAR VİTRİNİ (Feedback 1b) -->
    <?php if (!empty($latestJobs)): ?>
    <section class="container pt-5">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
            <div>
                <div class="eyebrow section-eyebrow mb-1"><?= __('Kariyer Fırsatları') ?></div>
                <h2 class="fw-bold h3 mb-0"><?= __('Son Eklenen İlanlar') ?></h2>
            </div>
            <a href="/jobs" class="btn btn-outline-primary btn-sm fw-semibold"><?= __('Tüm İlanlar →') ?></a>
        </div>
        <div class="row g-3">
            <?php foreach ($latestJobs as $lj): ?>
                <div class="col-md-4">
                    <a href="/jobs/<?= (int)$lj['id'] ?>" class="latest-job-card">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <?= ui_company_mark($lj['company_name'] ?? '', 'latest-job-logo') ?>
                            <div class="min-w-0">
                                <div class="fw-bold text-dark latest-job-title" title="<?= htmlspecialchars(__field($lj, 'title')) ?>"><?= htmlspecialchars(__field($lj, 'title')) ?></div>
                                <div class="small text-muted text-truncate"><?= htmlspecialchars($lj['company_name'] ?? '') ?></div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge <?= ui_employment_badge_class($lj['employment_type'] ?? null) ?>"><?= htmlspecialchars(__($lj['employment_type'] ?? 'Tam Zamanlı')) ?></span>
                            <span class="badge tag tag-outline"><?= ui_workplace_icon($lj['workplace_type'] ?? null) ?> <?= htmlspecialchars(__($lj['workplace_type'] ?? 'Hibrit')) ?></span>
                            <?php if (ui_is_new($lj['created_at'] ?? null)): ?>
                                <span class="badge badge-new"><?= __('Yeni') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars(__place($lj['location'] ?? 'İstanbul')) ?></span>
                            <?php if (!empty($lj['salary_min'])): ?>
                                <span class="text-salary"><?= htmlspecialchars(ui_money($lj['salary_min'], $lj['salary_currency'] ?? 'TRY')) ?><?= (empty($lj['salary_max']) || $lj['salary_max'] != $lj['salary_min']) ? '+' : '' ?></span>
                            <?php endif; ?>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- 3c. MENTORLARLA TANIŞIN (Hafta 14 · ilk izlenim): gerçek mentor verisi, e-posta gösterilmez -->
    <?php if (!empty($mentors)): ?>
    <section class="mentor-band" aria-labelledby="mentorBandTitle">
        <div class="container">
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
                <div>
                    <div class="eyebrow section-eyebrow mb-1"><?= __('Mentorluk') ?></div>
                    <h2 id="mentorBandTitle" class="fw-bold h3 mb-2"><?= __('Deneyimini paylaşan mezunlarla tanışın') ?></h2>
                    <p class="lead-muted small mb-0"><?= __('CV\'nden mülakata, staj aramaktan yurt dışında kariyere kadar sorularını, o yoldan geçmiş mezunlara ve akademisyenlere sor.') ?></p>
                </div>
                <a href="/users?mentor=1" class="btn btn-outline-gold btn-sm fw-semibold">
                    <?= htmlspecialchars(__('Tüm mentorlar ({count}) →', ['count' => (int)($mentorCount ?? count($mentors))])) ?>
                </a>
            </div>
            <div class="row g-3">
                <?php foreach ($mentors as $m): ?>
                    <?php $mTopics = array_slice(\App\Models\Profile::mentorTopicLabels($m['mentor_topics'] ?? null), 0, 3); ?>
                    <div class="col-sm-6 col-lg-3">
                        <a href="/users/<?= (int)$m['id'] ?>" class="mentor-card">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <span class="mentor-avatar" style="<?= ui_avatar_style($m['name']) ?>" aria-hidden="true"><?= htmlspecialchars(ui_initials($m['name'])) ?></span>
                                <div class="min-w-0">
                                    <div class="mentor-name text-truncate"><?= htmlspecialchars($m['name']) ?></div>
                                    <div class="small text-muted text-truncate">
                                        <?= htmlspecialchars(ui_role_label($m['role'] ?? null)) ?><?= !empty($m['company']) ? ' · ' . htmlspecialchars($m['company']) : '' ?>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($mTopics as $t): ?>
                                    <span class="mentor-chip"><?= htmlspecialchars($t) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <span class="mentor-cta"><?= __('Profili gör ve mesaj gönder →') ?></span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- 3d. YAKLAŞAN ETKİNLİKLER (Hafta 14): en yakın 3 aktif etkinlik, kart etkinlikler sayfasıyla aynı -->
    <?php if (!empty($upcomingEvents)): ?>
    <section class="container pt-5" aria-labelledby="eventsBandTitle">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
            <div>
                <div class="eyebrow section-eyebrow mb-1"><?= __('Etkinlikler') ?></div>
                <h2 id="eventsBandTitle" class="fw-bold h3 mb-0"><?= __('Yaklaşan Etkinlikler') ?></h2>
            </div>
            <a href="/events" class="btn btn-outline-primary btn-sm fw-semibold"><?= __('Tüm Etkinlikler →') ?></a>
        </div>
        <div class="row g-3">
            <?php foreach ($upcomingEvents as $ev): ?>
                <div class="col-md-4" data-reveal><?php include __DIR__ . '/partials/event_card.php'; ?></div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- 3e. DUYURULAR (Hafta 14): sabitlenenler önce, en fazla 3; satır duyurular sayfasıyla aynı -->
    <?php if (!empty($latestAnnouncements)): ?>
    <section class="container pt-5" aria-labelledby="annBandTitle">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
            <div>
                <div class="eyebrow section-eyebrow mb-1"><?= __('Duyurular') ?></div>
                <h2 id="annBandTitle" class="fw-bold h3 mb-0"><?= __('Mezun Ağından Haberler') ?></h2>
            </div>
            <a href="/announcements" class="btn btn-outline-primary btn-sm fw-semibold"><?= __('Tüm Duyurular →') ?></a>
        </div>
        <div class="home-ann-list" data-reveal>
            <?php foreach ($latestAnnouncements as $an): ?>
                <?php include __DIR__ . '/partials/announcement_row.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- 4. NELER SUNUYORUZ (Hafta 14 · ilk izlenim): simgeli üç kart yerine fotoğraf + numaralı satırlar -->
    <section class="container features-editorial" aria-labelledby="featuresTitle">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-5">
                <figure class="features-photo mb-0" data-reveal>
                    <img src="/assets/img/hero-campus-mobile.jpg" width="1300" height="866" loading="lazy" decoding="async"
                         alt="<?= htmlspecialchars(__('Beyazıt Kampüsü\'nde Rektörlük Binası\'na doğru yürüyen öğrenciler')) ?>">
                    <figcaption><?= __('Rektörlük Binası · Beyazıt Kampüsü') ?></figcaption>
                </figure>
            </div>
            <div class="col-lg-7">
                <div class="eyebrow section-eyebrow mb-2"><?= __('Neler Sunuyoruz') ?></div>
                <h2 id="featuresTitle" class="fw-bold mb-2"><?= __('Mezun ağının gücü tek bir yerde') ?></h2>
                <p class="text-muted mb-4"><?= __('Öğrenciler, mezunlar ve akademisyenler için kariyer yolculuğunun her adımı') ?></p>

                <ol class="feature-list">
                    <li class="feature-row" data-reveal>
                        <span class="feature-num" aria-hidden="true">01</span>
                        <div>
                            <h3 class="feature-title"><?= __('Mezun Portföyü & Ağ') ?></h3>
                            <p class="text-muted small mb-2"><?= __('İstanbul Üniversitesi mezunlarının çalıştığı şirketler, departmanlar, unvanlar ve mezuniyet yıllarına göre tam listesi ve profil detayları.') ?></p>
                            <a href="/users" class="feature-link"><?= __('Mezunlar Sayfası →') ?></a>
                        </div>
                    </li>
                    <li class="feature-row" data-reveal>
                        <span class="feature-num" aria-hidden="true">02</span>
                        <div>
                            <h3 class="feature-title"><?= __('İş & Staj İlanları') ?></h3>
                            <p class="text-muted small mb-2"><?= __('Mezunların ve şirketlerin açtığı hibrit, uzaktan veya ofisten stajyer ve uzman pozisyonları. Maaş aralığı ve deneyim filtreleme.') ?></p>
                            <a href="/jobs" class="feature-link"><?= __('İlanları İncele →') ?></a>
                        </div>
                    </li>
                    <li class="feature-row" data-reveal>
                        <span class="feature-num" aria-hidden="true">03</span>
                        <div>
                            <h3 class="feature-title"><?= __('Profiller & Mentorluk') ?></h3>
                            <p class="text-muted small mb-2">
                                <?= __('Biyografi, LinkedIn ve GitHub bağlantılarıyla mezunlarla tanışın; deneyimlerinden yararlanın, sorularınızı doğrudan sorun.') ?>
                                <?php if (!empty($mentorCount)): ?>
                                    <span class="feature-note"><i class="bi bi-person-raised-hand" aria-hidden="true"></i> <?= htmlspecialchars(__('{count} mezun ve akademisyen mentorluk veriyor.', ['count' => (int)$mentorCount])) ?></span>
                                <?php endif; ?>
                            </p>
                            <div class="d-flex flex-wrap gap-3">
                                <a href="/users?mentor=1" class="feature-link"><?= __('Mentorları Gör →') ?></a>
                                <a href="<?= $homeUser ? '/users/' . (int)$homeUser['id'] . '/edit' : '/register' ?>" class="feature-link feature-link-muted"><?= $homeUser ? __('Profilini Tamamla →') : __('Profilini Oluştur →') ?></a>
                            </div>
                        </div>
                    </li>
                </ol>
            </div>
        </div>
    </section>

    <!-- 5. GELİŞTİRİCİ & SİSTEM KONSOLU (DEVELOPER DRAWER) -->
    <!-- Hafta 13: Canlıda (APP_ENV=production) yalnızca admin'e gösterilir -->
    <?php if (!empty($showDevConsole)): ?>
    <section class="container pb-5">
        <div class="dev-console shadow-sm">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold mb-1"><?= __('Geliştirici & Mimari Kontrol Paneli') ?></h5>
                    <small class="text-muted"><?= __('Saf PHP 8.3 Nesne Yönelimli MVC Omurgası ve Canlı Uç Noktalar') ?></small>
                </div>
                <div class="d-flex gap-2">
                    <a href="/api/health" class="btn btn-sm btn-outline-success" target="_blank"><?= __('Sağlık Kontrolü (200 OK)') ?></a>
                    <a href="/api/migrations" class="btn btn-sm btn-outline-primary" target="_blank"><?= __('Migrasyon Tablosu') ?></a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle border mb-0">
                    <thead class="table-light">
                        <tr class="endpoint-row">
                            <th><?= __('Tür') ?></th>
                            <th><?= __('Metod') ?></th>
                            <th><?= __('Uç Nokta') ?></th>
                            <th><?= __('İşlev & Denetleyici') ?></th>
                            <th class="text-end"><?= __('Test') ?></th>
                        </tr>
                    </thead>
                    <tbody class="endpoint-row">
                        <tr>
                            <td><span class="badge bg-success"><?= __('Web UI') ?></span></td>
                            <td><span class="badge bg-success"><?= __('GET') ?></span></td>
                            <td><code>/users</code></td>
                            <td><?= __('Mezun listesi ve CRUD HTML arayüzü') ?></td>
                            <td class="text-end"><a href="/users" class="btn btn-xs btn-outline-secondary py-0"><?= __('Git') ?></a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-success"><?= __('Web UI') ?></span></td>
                            <td><span class="badge bg-success"><?= __('GET') ?></span></td>
                            <td><code>/jobs</code></td>
                            <td><?= __('İş ve staj portalı arayüzü (Hafta 06)') ?></td>
                            <td class="text-end"><a href="/jobs" class="btn btn-xs btn-outline-secondary py-0"><?= __('Git') ?></a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-primary"><?= __('REST API') ?></span></td>
                            <td><span class="badge bg-success"><?= __('GET') ?></span></td>
                            <td><code>/api/jobs</code></td>
                            <td><?= __('Doğrudan iş ilanları JSON servisi') ?></td>
                            <td class="text-end"><a href="/api/jobs" class="btn btn-xs btn-outline-secondary py-0" target="_blank"><?= __('JSON') ?></a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-primary"><?= __('REST API') ?></span></td>
                            <td><span class="badge bg-info text-dark"><?= __('NESTED') ?></span></td>
                            <td><code>/api/jobs/1/applications</code></td>
                            <td><?= __('İlana gelen başvurular (Nested Route)') ?></td>
                            <td class="text-end"><a href="/api/jobs/1/applications" class="btn btn-xs btn-outline-secondary py-0" target="_blank"><?= __('JSON') ?></a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-info text-dark"><?= __('Hafta 09') ?></span></td>
                            <td><span class="badge bg-success"><?= __('GET / POST') ?></span></td>
                            <td><code>/register</code></td>
                            <td><code>AuthController::showRegister() / register()</code> <?= __('(Kayıt & RBAC)') ?></td>
                            <td class="text-end"><a href="/register" class="btn btn-xs btn-outline-primary py-0"><?= __('Kayıt Ol') ?></a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-danger"><?= __('Admin Panel') ?></span></td>
                            <td><span class="badge bg-success"><?= __('GET / POST') ?></span></td>
                            <td><code>/admin</code></td>
                            <td><code>AdminController::index()</code> <?= __('(Yönetici Paneli & Dinamik Menü)') ?></td>
                            <td class="text-end"><a href="/admin" class="btn btn-xs btn-outline-danger py-0"><?= __('Panel') ?></a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-info text-dark"><?= __('Hafta 09') ?></span></td>
                            <td><span class="badge bg-success"><?= __('GET') ?></span></td>
                            <td><code>/dashboard</code></td>
                            <td><code>DashboardController::index()</code> <?= __('(Kişisel Panel,') ?> <code>/my-jobs</code>, <code>/my-applications</code>)</td>
                            <td class="text-end"><a href="/dashboard" class="btn btn-xs btn-outline-primary py-0"><?= __('Panelim') ?></a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-info text-dark"><?= __('Hafta 09') ?></span></td>
                            <td><span class="badge bg-success"><?= __('GET / POST') ?></span></td>
                            <td><code>/login</code> & <code>/logout</code></td>
                            <td><code>AuthController::login() / logout()</code> <?= __('(Oturum & RBAC)') ?></td>
                            <td class="text-end"><a href="/login" class="btn btn-xs btn-outline-primary py-0"><?= __('Giriş Yap') ?></a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-info text-dark"><?= __('Hafta 09') ?></span></td>
                            <td><span class="badge bg-primary"><?= __('POST API') ?></span></td>
                            <td><code>/api/auth/login</code></td>
                            <td><code>AuthController::apiLogin()</code> & <code>/api/auth/me</code></td>
                            <td class="text-end"><a href="/api/swagger" class="btn btn-xs btn-outline-info py-0" target="_blank"><?= __('Swagger') ?></a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-info text-dark"><?= __('Hafta 09') ?></span></td>
                            <td><span class="badge bg-primary"><?= __('POST API') ?></span></td>
                            <td><code>/api/auth/register</code></td>
                            <td><code>AuthController::apiRegister()</code> <?= __('(JSON Kayıt & Rol Koruması)') ?></td>
                            <td class="text-end"><a href="/api/swagger" class="btn btn-xs btn-outline-info py-0" target="_blank"><?= __('Swagger') ?></a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-warning text-dark"><?= __('Hafta 07') ?></span></td>
                            <td><span class="badge bg-danger"><?= __('404 Test') ?></span></td>
                            <td><code>/gecersiz-rota</code></td>
                            <td><?= __('404 Guardian & Generic 404 Redirect Testi') ?></td>
                            <td class="text-end"><a href="/gecersiz-rota" class="btn btn-xs btn-outline-danger py-0"><?= __('Dene') ?></a></td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-warning text-dark"><?= __('Hafta 07') ?></span></td>
                            <td><span class="badge bg-danger"><?= __('500 Test') ?></span></td>
                            <td><code>/api/test-500</code></td>
                            <td><?= __('5xx Guardian & logs/error.logs Testi') ?></td>
                            <td class="text-end"><a href="/api/test-500" class="btn btn-xs btn-outline-danger py-0" target="_blank"><?= __('Dene') ?></a></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- 6. ALT BİLGİ (FOOTER) -->
    <?php include __DIR__ . '/partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Hero fotoğrafları: 5 sn'de bir yumuşak geçiş. Bir sonraki kare, gösterilmeden önce arka planda yüklenir;
        // yüklenmediyse beklenir (yarım görüntü olmaz). Hareket azaltma tercihinde yalnızca ilk kare gösterilir,
        // sekme arka plandayken geçiş durur.
        (function () {
            var slides = Array.prototype.slice.call(document.querySelectorAll('.hero-slide'));
            var caption = document.querySelector('.hero-caption');
            if (slides.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
            var mobile = window.matchMedia('(max-width: 991.98px)');
            var current = 0, timer = null, ready = {0: true}, loading = {};

            function load(i, done) {
                var el = slides[i];
                if (ready[i]) { if (done) { done(); } return; }
                if (loading[i]) { return; } // aynı kare ikinci kez istenmez; bir sonraki turda gösterilir
                loading[i] = true;
                var url = mobile.matches ? el.dataset.imgM : el.dataset.img;
                var img = new Image();
                img.onload = function () {
                    el.style.setProperty('--img', "url('" + el.dataset.img + "')");
                    el.style.setProperty('--img-m', "url('" + el.dataset.imgM + "')");
                    ready[i] = true;
                    if (done) { done(); }
                };
                img.src = url;
            }
            function show(i) {
                // Çıkan kare yakınlaşmanın kaldığı yerde donar (animasyon kalkınca küçülüp "zıplamasın")
                var prev = slides[current];
                prev.style.transform = getComputedStyle(prev).transform;
                setTimeout(function () { prev.style.transform = ''; }, 1400);
                prev.classList.remove('is-active');
                slides[i].classList.add('is-active');
                current = i;
                if (caption) {
                    caption.style.opacity = 0;
                    setTimeout(function () { caption.textContent = slides[i].dataset.caption; caption.style.opacity = 1; }, 600);
                }
                load((i + 1) % slides.length); // bir sonrakini önceden yükle
            }
            function tick() {
                var next = (current + 1) % slides.length;
                load(next, function () { show(next); });
            }
            function start() { if (!timer) { timer = setInterval(tick, 4000); } } // 4 sn (geri bildirim: 5 sn yavaş geliyordu)
            function stop() { clearInterval(timer); timer = null; }

            window.addEventListener('load', function () { load(1); start(); });
            document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
        })();
    </script>
    <?php include __DIR__ . '/partials/ui_motion.php'; ?>
</body>
</html>
