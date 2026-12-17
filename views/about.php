<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Hakkında · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; color: #1e293b; }
        .navbar-custom { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
        /* Hafta 14 tasarım: kutu ızgarası yerine okunur, tek sütunlu bir metin sayfası */
        .about-page { max-width: 760px; }
        .about-page .lead { font-size: 1.15rem; line-height: 1.7; color: #334155; }
        .about-page h2 { font-size: 1.35rem; margin-top: 2.5rem; margin-bottom: .75rem; color: var(--brand-ink); }
        .about-page p, .about-page li { line-height: 1.75; color: #334155; }
        .about-page ul { padding-left: 1.2rem; }
        .about-page li + li { margin-top: .35rem; }
        .about-facts { border-top: 1px solid #e2e8f0; margin-top: 2.5rem; padding-top: 1.5rem; }
        .about-facts dt { font-size: .78rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #64748b; }
        .about-facts dd { margin-bottom: 1.1rem; color: var(--brand-ink); font-weight: 500; }
        .about-links a { text-decoration: none; font-weight: 600; }
        .about-links a:hover { text-decoration: underline; }
        /* Hafta 14: makale içi görsel. Çerçevesiz, alçak ve geniş (5:2), altında sade açıklama */
        .about-photo { margin: 2.5rem 0 0; }
        /* Hafta 14: teknik vitrin ızgarası */
        .tech-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; margin-top: 1rem; }
        .tech-tile {
            display: flex; gap: 12px; align-items: flex-start;
            background: #ffffff; border: 1px solid #e2e8f0; border-top: 3px solid var(--brand-gold);
            border-radius: 12px; padding: 14px;
        }
        .tech-icon {
            flex-shrink: 0; width: 34px; height: 34px; border-radius: 10px;
            display: inline-flex; align-items: center; justify-content: center;
            background: var(--brand-navy); color: #ffffff; font-size: 1rem;
        }
        .tech-title { font-weight: 700; font-size: 0.9rem; color: var(--brand-ink, #0f172a); }
        .tech-text { font-size: 0.8rem; line-height: 1.5; color: #64748b; margin-top: 2px; }
        .about-photo img {
            display: block;
            width: 100%;
            height: auto;
            aspect-ratio: 5 / 2;
            object-fit: cover;
            object-position: center 62%;
            border-radius: 14px;
        }
        .about-photo figcaption {
            margin-top: .6rem;
            padding-left: .75rem;
            border-left: 2px solid var(--brand-gold);
            font-size: .8rem;
            line-height: 1.5;
            color: #64748b;
        }
        @media (max-width: 575.98px) {
            .about-photo img { aspect-ratio: 16 / 9; }
        }
        /* Köşelerden çapraz inen lacivert bant + ince altın çizgi (yalnızca dekor; metne değmez) */
        .about-backdrop {
            --decor-big: 190px;
            --decor-small: 110px;
            background:
                linear-gradient(225deg,
                    var(--brand-navy) 0 var(--decor-big),
                    transparent var(--decor-big) calc(var(--decor-big) + 14px),
                    var(--brand-gold) calc(var(--decor-big) + 14px) calc(var(--decor-big) + 18px),
                    transparent calc(var(--decor-big) + 18px)) top right / 50% 100% no-repeat,
                linear-gradient(135deg,
                    var(--brand-navy) 0 var(--decor-small),
                    transparent var(--decor-small) calc(var(--decor-small) + 10px),
                    var(--brand-gold) calc(var(--decor-small) + 10px) calc(var(--decor-small) + 13px),
                    transparent calc(var(--decor-small) + 13px)) top left / 50% 100% no-repeat;
        }
        /* Metin sütunu (760px) ortada; kenar boşluğu daraldıkça süsleme küçülür, başlığa değmez */
        @media (max-width: 1399.98px) {
            .about-backdrop { --decor-big: 130px; --decor-small: 80px; }
        }
        @media (max-width: 1199.98px) {
            .about-backdrop { --decor-big: 90px; --decor-small: 56px; }
        }
        @media (max-width: 575.98px) {
            /* Telefonda yalnızca sağ köşe kalır (sol katman tamamen gizlenir, altın çizgi başıboş kalmasın) */
            .about-backdrop { --decor-big: 64px; background-size: 50% 100%, 0 0; }
            .about-backdrop .about-page { padding-top: 1.5rem; }
        }
    </style>
</head>
<body>

    <?php
        $navbarId = 'aboutNav';
        $extraActions = '';
        include __DIR__ . '/partials/navbar.php';
    ?>

    <div class="about-backdrop">
    <main id="main" class="container py-5">
        <article class="about-page mx-auto">
            <span class="eyebrow"><?= __('Hakkında') ?></span>
            <h1 class="h2 fw-bold mt-1 mb-3"><?= __('Mezunları ve öğrencileri aynı yerde buluşturan bir kariyer ağı') ?></h1>
            <p class="lead">
                <?= __('Alumni Tracking System, İstanbul Üniversitesi öğrencilerinin mezunlara ulaşabildiği, mezunların da iş ve staj ilanı paylaşabildiği bir portal. Proje, YBSB3001 Web Programming dersi için bir dönem boyunca adım adım geliştirildi.') ?>
            </p>

            <h2 class="fw-bold"><?= __('Neler yapabilirsiniz?') ?></h2>
            <ul>
                <li><?= __('Mezun rehberinde bölüme, mezuniyet yılına ve şirkete göre arama yapabilir, mezunların profillerini inceleyebilirsiniz.') ?></li>
                <li><?= __('Mezun ve akademisyen hesaplarıyla iş ve staj ilanı yayınlayabilir, gelen başvuruları değerlendirebilirsiniz.') ?></li>
                <li><?= __('Öğrenci ve mezun hesaplarıyla ilanlara başvurabilir, başvurunuzun durumunu takip edebilirsiniz; durum değiştiğinde e-posta alırsınız.') ?></li>
                <li><?= __('Profilinize kısa bir biyografi, yetenekleriniz ve LinkedIn ile GitHub bağlantılarınızı ekleyebilirsiniz.') ?></li>
                <li><?= __('Mezun ve akademisyenler profillerinde mentorluk verdikleri konuları belirtebilir; öğrenciler rehberde mentorları konuya göre bulabilir.') ?></li>
                <li><?= __('Üyeler birbirine site içinden mesaj gönderebilir; okunmamış mesajlar menüde görünür.') ?></li>
                <li><?= __('Mezun buluşmaları, kariyer günleri ve atölyelere katılacağınızı bildirip takviminize ekleyebilir, mezun ağının duyurularını takip edebilirsiniz.') ?></li>
                <li><?= __('Siteyi Türkçe veya İngilizce kullanabilirsiniz.') ?></li>
            </ul>

            <!-- Hafta 14: makale içi görsel (iki bölüm arasında, alçak şerit; sayfa açılınca içerik görünür kalır) -->
            <figure class="about-photo">
                <img src="/assets/img/hero-suleymaniye-mobile.jpg" width="1300" height="866" loading="lazy" decoding="async"
                     alt="<?= htmlspecialchars(__('Süleymaniye Camii, Beyazıt Kampüsü ve Haliç\'in havadan görünümü')) ?>">
                <figcaption><?= __('Süleymaniye, Beyazıt Kampüsü ve Haliç: üniversitenin merkez kampüsü tarihi yarımadanın ortasında.') ?></figcaption>
            </figure>

            <h2 class="fw-bold"><?= __('Nasıl yapıldı?') ?></h2>
            <p>
                <?= __('Site, hazır bir framework kullanılmadan PHP 8.3 ile yazıldı; kod, dersin konularını izleyerek model, görünüm ve denetleyici katmanlarına ayrıldı. Veriler SQLite veritabanında tutuluyor. Site DigitalOcean üzerindeki bir sunucuda Docker ile çalışıyor; GitHub\'a gönderilen her değişiklik kendiliğinden yayına alınıyor ve aynı anda otomatik testlerden geçiriliyor.') ?>
            </p>
            <p>
                <?= __('Veri modeli, iş kuralları ve yetkilendirme kararları proje deposundaki teknik dokümanda haftalık olarak kayıt altına alındı.') ?>
            </p>

            <!-- Hafta 14 geri bildirim: teknik vitrin. Her kart koddaki gerçek bir özelliği anlatır (ddd.md) -->
            <h2 class="fw-bold"><?= __('Altyapı ve güvenlik') ?></h2>
            <div class="tech-grid">
                <?php foreach ([
                    ['bi-shield-lock',      __('Parolalar'),             __('bcrypt ile özetlenir; düz hali hiçbir yerde saklanmaz.')],
                    ['bi-person-badge',     __('Rol tabanlı yetki'),     __('Ziyaretçi, öğrenci, mezun, akademisyen ve admin için ayrı izinler.')],
                    ['bi-ui-checks',        __('CSRF koruması'),         __('Formlar oturuma özel bir güvenlik anahtarıyla doğrulanır; başka sitelerden gönderilen istekler reddedilir.')],
                    ['bi-hourglass-split',  __('Kaba kuvvet koruması'),  __('Hatalı giriş, kayıt, şifre sıfırlama ve mesajlarda istek sınırı.')],
                    ['bi-sign-stop',        __('404 / 5xx yakalayıcı'),  __('Bulunamayan sayfalar ve sunucu hataları açıklamalı sayfalarla karşılanır; hatalar günlüğe yazılır.')],
                    ['bi-envelope-paper',   __('E-posta'),               __('Başvuru ve hesap bildirimleri Mailtrap e-posta API\'siyle gönderilir.')],
                    ['bi-currency-exchange', __('Döviz kurları'),        __('Maaşlar Avrupa Merkez Bankası kurlarıyla (Frankfurter API) çevrilir.')],
                    ['bi-braces',           __('REST API'),              __('Kullanıcılar, ilanlar ve başvurular için Swagger ile belgelenmiş JSON API.')],
                    ['bi-rocket-takeoff',   __('Otomatik yayın'),        __('Docker + Coolify: her push\'ta deploy; GitHub Actions 500\'den fazla uçtan uca testi çalıştırır.')],
                ] as [$icon, $title, $text]): ?>
                    <div class="tech-tile">
                        <span class="tech-icon"><i class="bi <?= $icon ?>" aria-hidden="true"></i></span>
                        <div>
                            <div class="tech-title"><?= htmlspecialchars($title) ?></div>
                            <div class="tech-text"><?= htmlspecialchars($text) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <dl class="about-facts row">
                <dt class="col-sm-4"><?= __('Ders') ?></dt>
                <dd class="col-sm-8"><?= __('YBSB3001 Web Programming · Doç. Dr. Emre Akadal') ?></dd>
                <dt class="col-sm-4"><?= __('Geliştiren') ?></dt>
                <dd class="col-sm-8"><a href="https://github.com/tegmenbugo" target="_blank" rel="noopener"><?= __('Battal Buğra Karataş') ?></a> · <?= __('İktisat Fakültesi, Yönetim Bilişim Sistemleri') ?></dd>
                <dt class="col-sm-4"><?= __('Dönem') ?></dt>
                <dd class="col-sm-8"><?= __('2026-2027 Güz') ?></dd>
                <dt class="col-sm-4"><?= __('Kaynaklar') ?></dt>
                <dd class="col-sm-8 about-links d-flex flex-column gap-1">
                    <a href="https://github.com/tegmenbugo/alumni" target="_blank" rel="noopener"><?= __('Kaynak kodu (GitHub)') ?> ↗</a>
                    <a href="https://github.com/tegmenbugo/alumni/blob/main/ddd.md" target="_blank" rel="noopener"><?= __('Teknik doküman: veri modeli ve iş kuralları') ?> ↗</a>
                    <a href="/api/swagger"><?= __('REST API dokümantasyonu') ?></a>
                    <a href="/privacy"><?= __('Gizlilik ve kişisel veriler') ?></a>
                </dd>
            </dl>

            <p class="small text-muted mb-0">
                <?= __('Bu site bir öğrenci projesidir; İstanbul Üniversitesi\'nin resmi bir hizmeti değildir.') ?>
            </p>
        </article>
    </main>
    </div>

    <?php include __DIR__ . '/partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include __DIR__ . '/partials/ui_motion.php'; ?>
</body>
</html>
