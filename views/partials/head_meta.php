<?php
/**
 * Ortak <head> Etiketleri (Hafta 13 - Canlı Yayın Cilası)
 * - Favicon: projeye özel kapı silüeti (SVG + PNG + Apple touch icon)
 * - Açıklama ve tema rengi
 * - Open Graph / Twitter: WhatsApp, LinkedIn, Slack vb. bağlantı önizlemesi
 * Her sayfanın <title> etiketinden hemen sonra dahil edilir. Sayfa özelinde $metaDescription verilebilir.
 */
use App\Core\Env;

$metaAppUrl      = rtrim((string)Env::get('APP_URL', ''), '/');
$metaPath        = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$metaDescription = $metaDescription
    ?? __('İstanbul Üniversitesi öğrencileri ve mezunları için mezun ağı, iş ve staj ilanları portalı. YBSB3001 Web Programming ders projesidir, üniversitenin resmi sitesi değildir.');
$metaTitle       = __('Alumni Tracking System · İstanbul Üniversitesi Mezun Takip Portalı');
$metaImage       = $metaAppUrl . '/assets/img/og-image.png?v=2';
?>
    <meta name="description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="author" content="Battal Buğra Karataş">
    <meta name="theme-color" content="#1e3a8a">
    <link rel="icon" href="/assets/img/favicon.svg?v=2" type="image/svg+xml">
    <link rel="icon" href="/assets/img/favicon-32.png?v=2" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png?v=2">
    <!-- Hafta 14: "Ana Ekrana Ekle" ile uygulama gibi açılır (PWA manifest) -->
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="apple-mobile-web-app-title" content="Alumni">
    <!-- Bootstrap Icons: sitedeki tüm ikonlar (emojiler yerine) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Tipografi (Hafta 14 cilası): başlıklar Fraunces (serif), gövde Inter. Fontsource / jsDelivr üzerinden;
         ziyaretçi verisi Google'a gitmez. İkisi de Türkçe karakterleri (latin-ext) destekler. -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/inter@5/index.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/fraunces@5/index.css">
    <style>
        :root {
            --font-sans: 'Inter Variable', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            --font-display: 'Fraunces Variable', Georgia, 'Times New Roman', serif;
            --brand-navy: #1e3a8a;
            --brand-ink: #0b1630;
            --brand-gold: #c9a24b;        /* akademik altın vurgu (brand.md) */
            --brand-gold-soft: #f3e6c4;
        }
        /* Sayfaların kendi "body" kurallarından sonra gelse bile geçerli olsun diye "html body" */
        html body { font-family: var(--font-sans); }
        h1, h2, h3, .h1, .h2, .h3, .display-1, .display-2, .display-3, .display-4, .display-5, .display-6 {
            font-family: var(--font-display);
            letter-spacing: -0.015em;
        }
        .text-gold { color: var(--brand-gold) !important; }

        /* Tek palet (Hafta 14 tasarım): Bootstrap'in varsayılan mavisi (#0d6efd) yerine marka laciverdi.
           Butonlar, bağlantılar, sayfalama, sekmeler ve form odakları aynı rengi kullanır. */
        html body {
            --bs-primary: #1e3a8a;
            --bs-primary-rgb: 30, 58, 138;
            --bs-primary-text-emphasis: #172f6e;
            --bs-primary-bg-subtle: #e8edf7;
            --bs-primary-border-subtle: #c3cfe8;
            --bs-link-color: #1e3a8a;
            --bs-link-color-rgb: 30, 58, 138;
            --bs-link-hover-color: #0b1630;
            --bs-link-hover-color-rgb: 11, 22, 48;
            --brand-hero: linear-gradient(135deg, #0b1630 0%, #1e3a8a 100%);
        }
        html body .btn-primary {
            --bs-btn-bg: #1e3a8a; --bs-btn-border-color: #1e3a8a;
            --bs-btn-hover-bg: #172f6e; --bs-btn-hover-border-color: #172f6e;
            --bs-btn-active-bg: #0b1630; --bs-btn-active-border-color: #0b1630;
            --bs-btn-disabled-bg: #1e3a8a; --bs-btn-disabled-border-color: #1e3a8a;
            --bs-btn-focus-shadow-rgb: 30, 58, 138;
        }
        html body .btn-outline-primary {
            --bs-btn-color: #1e3a8a; --bs-btn-border-color: #1e3a8a;
            --bs-btn-hover-bg: #1e3a8a; --bs-btn-hover-border-color: #1e3a8a;
            --bs-btn-active-bg: #172f6e; --bs-btn-active-border-color: #172f6e;
            --bs-btn-focus-shadow-rgb: 30, 58, 138;
        }
        html body .pagination { --bs-pagination-active-bg: #1e3a8a; --bs-pagination-active-border-color: #1e3a8a; --bs-pagination-color: #1e3a8a; --bs-pagination-hover-color: #0b1630; }
        html body .nav-pills { --bs-nav-pills-link-active-bg: #1e3a8a; }
        html body .nav-link { --bs-nav-link-color: #1e3a8a; --bs-nav-link-hover-color: #0b1630; }
        html body .form-control:focus, html body .form-select:focus { border-color: #8da2d4; box-shadow: 0 0 0 .2rem rgba(30, 58, 138, .15); }
        html body .form-check-input:checked { background-color: #1e3a8a; border-color: #1e3a8a; }
        /* "Yeni" rozeti her yerde aynı: altın vurgu */
        /* Hafta 14: etiket sistemi (Bootstrap'ın pastel rozetleri yerine). .badge.tag + bir ton:
           navy (mezun, yayında, mülakat), outline (öğrenci, çalışma tipi, yıl), gold (akademisyen, staj, taslak,
           inceleniyor), ink (admin), quiet (kapandı, geri çekildi), ok (kabul, doğrulandı), danger (askıda, olumsuz).
           bootstrap.css bu dosyadan sonra yüklendiği için seçiciler .badge ile güçlendirildi. */
        .badge.tag {
            font-weight: 600;
            font-size: 0.72rem;
            letter-spacing: 0.01em;
            padding: 0.34em 0.62em;
            border-radius: 6px;
            border: 1px solid transparent;
            line-height: 1.2;
            vertical-align: middle;
        }
        /* Esnek satırlarda etiketler satır yüksekliğine uzar; içerik her zaman dikeyde ortada kalsın
           (ana sayfa ilan kartında küçük yazılı "YENİ" üstte kalıyordu) */
        .badge.tag, .badge.badge-new, .badge.badge-mentor { display: inline-flex; align-items: center; justify-content: center; gap: 0.3em; }
        .badge.tag-navy    { background: #eef2fa; color: var(--brand-navy); border-color: rgba(30, 58, 138, 0.18); }
        .badge.tag-outline { background: #ffffff; color: #334155; border-color: #d5dbe5; }
        .badge.tag-gold    { background: #fbf6ea; color: #6b5317; border-color: rgba(201, 162, 75, 0.45); }
        .badge.tag-ink     { background: var(--brand-ink); color: #ffffff; border-color: var(--brand-ink); }
        .badge.tag-quiet   { background: transparent; color: #64748b; border-color: #e2e8f0; }
        .badge.tag-ok      { background: #f1f7f3; color: #1f6b43; border-color: rgba(31, 107, 67, 0.22); }
        .badge.tag-danger  { background: #fbf2f2; color: #9b2c2c; border-color: rgba(155, 44, 44, 0.22); }
        /* "Yeni": parıltı simgesi yok; küçük, büyük harfli altın çerçeve */
        .badge.badge-new {
            background: transparent;
            color: #8a6a1f;
            border: 1px solid rgba(201, 162, 75, 0.6);
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-size: 0.62rem;
            font-weight: 700;
            padding: 0.34em 0.55em;
            vertical-align: middle;
        }
        /* Hafta 14: lacivert başlıklarda çok silik kampüs fotoğrafı. Kullanım: class="... photo-band"
           style="--band-photo: url('/assets/img/hero-campus-mobile.jpg')". Fotoğraf yazının olduğu sol tarafta
           neredeyse görünmez, sağa doğru belirginleşir. photo-band-even: ortalanmış başlıklar ve paneller için eşit. */
        .photo-band { position: relative; overflow: hidden; isolation: isolate; }
        .photo-band::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            background: var(--band-photo, none) var(--band-pos, center 55%) / cover no-repeat;
            opacity: 0.22;
            filter: grayscale(0.35);
            -webkit-mask-image: linear-gradient(90deg, transparent 10%, rgba(0, 0, 0, 0.7) 55%, #000 85%);
                    mask-image: linear-gradient(90deg, transparent 10%, rgba(0, 0, 0, 0.7) 55%, #000 85%);
            pointer-events: none;
        }
        .photo-band.photo-band-even::before { opacity: 0.15; -webkit-mask-image: none; mask-image: none; }
        @media (max-width: 767.98px) {
            .photo-band::before { opacity: 0.16; -webkit-mask-image: none; mask-image: none; }
        }
        /* Hafta 14: mentor rozeti ve konu etiketleri (altın palet) */
        /* .badge.badge-mentor: bootstrap.css bu dosyadan sonra yüklenir, .badge rengini (beyaz) ezmemek için seçici güçlendirildi */
        .badge.badge-mentor { background: #fbf6ea; color: #6b5317; border: 1px solid rgba(201, 162, 75, 0.45); font-weight: 600; border-radius: 6px; font-size: 0.72rem; padding: 0.34em 0.62em; }
        .mentor-chip { display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 999px; font-size: 0.82rem; font-weight: 600;
                       background: #fffaf0; color: #6b5317; border: 1px solid rgba(201, 162, 75, 0.45); text-decoration: none; }
        a.mentor-chip:hover { background: var(--brand-gold-soft); color: #4d3b0f; }
        /* Mobilde tablo -> kart listesi (.table-stack): satır kart olur, hücre etiketi data-label'dan gelir */
        @media (max-width: 767.98px) {
            .table-stack thead { display: none; }
            .table-stack, .table-stack tbody, .table-stack tr, .table-stack td { display: block; width: 100%; }
            .table-stack tr { padding: 14px 16px; border-bottom: 1px solid #e2e8f0; }
            .table-stack td { border: 0 !important; padding: 4px 0 !important; text-align: left !important; }
            .table-stack td[data-label] { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
            .table-stack td[data-label]::before { content: attr(data-label); font-size: 0.75rem; font-weight: 600; color: #64748b; white-space: nowrap; }
            .table-stack td.stack-block { display: block; }
            .table-stack td.stack-block::before { display: block; margin-bottom: 6px; }
            .table-stack td.stack-primary { padding-bottom: 8px !important; }
            .table-stack td.stack-actions { padding-top: 10px !important; }
            .table-stack td.stack-actions .btn { width: 100%; }
            .table-stack td.stack-actions form { display: block; }
            .table-stack td.stack-actions > * + * { margin-top: 6px; }
            .table-stack td.stack-actions .d-inline-flex { display: flex !important; width: 100%; }
            .table-stack td.stack-actions .d-inline-flex > * { flex: 1; }
        }
        /* Klavye kullanıcıları için "Ana içeriğe atla" bağlantısı (yalnızca odaklanınca görünür) */
        .skip-link:focus {
            position: fixed; top: 8px; left: 8px; z-index: 2000;
            background: #1e3a8a; color: #fff; padding: 8px 14px; border-radius: 8px; font-weight: 600;
        }
        /* Flex içinde metnin kısalabilmesi için (text-truncate / line-clamp ile birlikte) */
        .min-w-0 { min-width: 0; }
        /* Şirket logoları (Hafta 14): kare kutu ve satır içi küçük işaret */
        .company-logo {
            width: 40px; height: 40px; border-radius: 10px; border: 2px solid;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 0.85rem; flex-shrink: 0;
        }
        img.company-logo-img { border: 1px solid #e2e8f0 !important; background: #fff; object-fit: cover; padding: 0; }
        img.company-inline-logo {
            width: 18px; height: 18px; border-radius: 4px; object-fit: cover;
            vertical-align: -4px; border: 1px solid rgba(15, 23, 42, 0.1); background: #fff;
        }
        .eyebrow {
            font-family: var(--font-sans);
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }
        /* Hafta 14 · Etkinlik kartı (etkinlikler sayfası ve ana sayfa): lacivert tarih karosu + altın ay adı */
        .event-card {
            position: relative;
            display: flex; gap: 16px; align-items: flex-start;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
            height: 100%;
        }
        .event-card:hover { transform: translateY(-3px); border-color: rgba(201, 162, 75, 0.6); box-shadow: 0 10px 24px rgba(30, 58, 138, 0.08); }
        .event-card .event-title { color: var(--brand-ink, #0f172a); text-decoration: none; }
        .event-card:hover .event-title { color: var(--brand-navy); }
        .event-date {
            flex-shrink: 0;
            width: 64px;
            border-radius: 12px;
            background: var(--brand-navy);
            color: #ffffff;
            text-align: center;
            padding: 8px 4px 9px;
            line-height: 1;
        }
        .event-date-month { display: block; font-size: 0.68rem; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: var(--brand-gold); }
        .event-date-day { display: block; font-family: var(--font-display); font-size: 1.75rem; font-weight: 600; margin: 4px 0 3px; }
        .event-date-time { display: block; font-size: 0.72rem; opacity: 0.8; }
        .event-card.is-muted .event-date { background: #e2e8f0; color: #475569; }
        .event-card.is-muted .event-date-month { color: #64748b; }
        .event-card.is-cancelled .event-title { text-decoration: line-through; text-decoration-color: rgba(100, 116, 139, 0.6); }
        .event-meta { color: #64748b; font-size: 0.84rem; }
        .event-meta i { color: #94a3b8; }
        /* Hafta 14 · Duyuru satırı (duyurular sayfası ve ana sayfa): tarih sütunu + kategori + başlık + özet.
           Sabitlenen duyuruda solda altın çizgi ve krem zemin */
        .ann-row {
            position: relative;
            display: flex; gap: 18px; align-items: flex-start;
            padding: 18px 20px;
            border-bottom: 1px solid #f1f5f9;
            background: #ffffff;
            transition: background .15s ease;
        }
        .ann-row:last-child { border-bottom: 0; }
        .ann-row:hover { background: #f8fafc; }
        .ann-row.is-pinned { background: #fdfaf2; box-shadow: inset 4px 0 0 var(--brand-gold); }
        .ann-row.is-pinned:hover { background: #fbf6ea; }
        .ann-date { flex-shrink: 0; width: 48px; text-align: center; line-height: 1; padding-top: 2px; }
        .ann-date-day { display: block; font-family: var(--font-display); font-size: 1.6rem; font-weight: 600; color: var(--brand-navy); }
        .ann-date-month { display: block; margin-top: 4px; font-size: 0.68rem; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: #a07d2c; }
        .ann-title { font-family: var(--font-display); font-weight: 600; font-size: 1.05rem; }
        .ann-title a { color: var(--brand-ink, #0f172a); text-decoration: none; }
        .ann-row:hover .ann-title a { color: var(--brand-navy); }
        .ann-excerpt { color: #64748b; font-size: 0.88rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .ann-arrow { color: #cbd5e1; align-self: center; transition: transform .15s ease, color .15s ease; }
        .ann-row:hover .ann-arrow { color: var(--brand-navy); transform: translateX(3px); }
        /* Hafta 14 · Gezinme yolu (lacivert başlıkların üstünde): ince, açık renk, altın ayraç */
        .site-breadcrumb { display: flex; margin-bottom: 14px; font-size: 0.8rem; }
        .site-breadcrumb ol { display: flex; flex-wrap: wrap; align-items: center; gap: 2px 0; list-style: none; margin: 0; padding: 0; }
        .site-breadcrumb li { display: inline-flex; align-items: center; color: rgba(255, 255, 255, 0.9); min-width: 0; }
        .site-breadcrumb li + li::before { content: "/"; margin: 0 8px; color: var(--brand-gold); opacity: 0.85; }
        .site-breadcrumb a { color: rgba(255, 255, 255, 0.7); text-decoration: none; }
        .site-breadcrumb a:hover { color: #ffffff; text-decoration: underline; text-underline-offset: 3px; }
        .site-breadcrumb li[aria-current] span { font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 60vw; }
        /* Hafta 14 · Görsel sadeleştirme ("hazır şablon" görüntüsünden arındırma)
           1) Lacivert başlıkların üstündeki ikonlu yarı saydam hap rozetler yerine altın, büyük harfli kısa etiket */
        .header-eyebrow { display: inline-block; margin-bottom: 0.6rem; color: var(--brand-gold); }
        .header-eyebrow.on-light { color: #a07d2c; }
        /* 2) Bootstrap'ın parlak uyarı renkleri (turkuaz, sarı, kırmızı, yeşil) sitenin paletine çekilir:
              açık zemin, ince kenarlık, solda 4 px renk çizgisi. bootstrap.css sonra yüklendiği için .alert.alert-* */
        .alert.alert-info    { --bs-alert-bg: #f3f6fc; --bs-alert-color: #1e3a8a; --bs-alert-border-color: #d8e1f3; --bs-alert-link-color: #1e3a8a; border-left: 4px solid var(--brand-navy); }
        .alert.alert-success { --bs-alert-bg: #f1f7f3; --bs-alert-color: #1f5a3a; --bs-alert-border-color: #d3e6da; --bs-alert-link-color: #1f5a3a; border-left: 4px solid #2f7d55; }
        .alert.alert-warning { --bs-alert-bg: #fdfaf2; --bs-alert-color: #6b5317; --bs-alert-border-color: #efe2c2; --bs-alert-link-color: #6b5317; border-left: 4px solid var(--brand-gold); }
        .alert.alert-danger  { --bs-alert-bg: #fbf3f3; --bs-alert-color: #8a2c2c; --bs-alert-border-color: #efd5d5; --bs-alert-link-color: #8a2c2c; border-left: 4px solid #b3413f; }
        .alert { border-radius: 12px; }
        /* Koyu panellerdeki maddeler: ikon yerine kısa altın çizgi */
        .panel-list { list-style: none; padding: 0; display: grid; gap: 0.6rem; }
        .panel-list li { position: relative; padding-left: 20px; line-height: 1.5; }
        .panel-list li::before { content: ""; position: absolute; left: 0; top: 0.72em; width: 10px; height: 2px; background: var(--brand-gold); }
        /* Kart başlıkları: ikon yerine küçük, büyük harfli gri etiket; admin sayıları tek renk (lacivert, Fraunces) */
        .card-caption { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #64748b; }
        .admin-kpi { font-family: var(--font-display); font-size: 2.4rem; font-weight: 600; line-height: 1.1; color: var(--brand-navy); margin-top: 0.35rem; }
        /* 3) Maaş ve sayılar yeşil değil, koyu lacivert (vurgu kalınlıktan gelir) */
        code { color: #1e3a8a; }
        .text-salary { color: var(--brand-ink, #0f172a); font-weight: 700; }
        /* Hafta 14 geri bildirim · Yazdırma / PDF: menü, dil seçici, footer, butonlar ve formlar gizlenir;
           lacivert başlıklar beyaz zemine siyah yazıya döner, harici bağlantıların adresi yanına yazılır.
           Bootstrap bu dosyadan sonra yüklendiği için !important gerekir (yalnızca baskıda). */
        @media print {
            @page { margin: 16mm 14mm; }
            body { background: #ffffff !important; color: #000000 !important; font-size: 11pt; }
            .site-navbar, .site-footer, .skip-link, .lang-switch, .site-breadcrumb, .btn, form, .alert,
            .navbar-toggler, #apply-card, #applications-card, #rsvp, .d-print-none, .sticky-top .btn { display: none !important; }
            .photo-band::before { display: none !important; }
            .photo-band, .page-header, .job-detail-header, .profile-header, .event-header, .ann-header, .error-hero {
                background: none !important; color: #000000 !important; padding: 0 0 12px !important;
                margin: 0 0 12px !important; border-radius: 0 !important; border-bottom: 2px solid #1e3a8a !important; text-align: left !important;
            }
            /* "html body" önekli seçiciler Bootstrap'ın !important yardımcılarını (.text-white, .bg-success) geçer */
            html body .photo-band *, html body .page-header *, html body .job-detail-header *, html body .profile-header *,
            html body .event-header *, html body .ann-header * { color: #000000 !important; }
            html body .badge, html body .tag { border: 1px solid #94a3b8 !important; background: none !important; color: #000000 !important; }
            main, .container { max-width: 100% !important; margin-top: 0 !important; padding: 0 !important; }
            .card, .card-custom, .profile-card, .ann-article, .event-card, .job-card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; break-inside: avoid; }
            .col-lg-7, .col-lg-8, .col-lg-9 { flex: 0 0 100% !important; max-width: 100% !important; }
            a { color: #000000 !important; text-decoration: none !important; }
            main a[href^="http"]::after { content: " (" attr(href) ")"; font-size: 0.85em; color: #475569; word-break: break-all; }
            [data-reveal] { opacity: 1 !important; transform: none !important; }
        }
    </style>
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Alumni Tracking System">
    <meta property="og:locale" content="<?= \App\Core\Lang::locale() ?>">
    <meta property="og:title" content="<?= htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($metaAppUrl . $metaPath, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($metaAppUrl !== ''): ?>
    <link rel="canonical" href="<?= htmlspecialchars($metaAppUrl . $metaPath, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <meta property="og:image" content="<?= htmlspecialchars($metaImage, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?= __('Alumni Tracking System - kapı silüeti logosu') ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($metaImage, ENT_QUOTES, 'UTF-8') ?>">
