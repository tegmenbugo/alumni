<?php
/**
 * Gizlilik ve Kişisel Veriler (Hafta 14 tarama: kayıt formu "veri gizliliği ilkeleri" onayı istiyordu
 * ancak okunacak bir sayfa yoktu). Yalnızca sistemin gerçekten yaptığı işlemleri anlatır.
 */
$sections = [
    [
        'icon'  => 'bi-person-vcard',
        'title' => __('Hangi verileri tutuyoruz?'),
        'items' => [
            __('Hesap bilgileri: ad soyad, e-posta adresi, hesap türü (öğrenci, mezun, akademisyen), bölüm, mezuniyet yılı ve isteğe bağlı olarak çalıştığınız şirket.'),
            __('Parolanız: yalnızca geri çözülemeyen bir özet (hash) olarak saklanır; parolanızı yöneticiler dahil kimse göremez.'),
            __('Profil bilgileri (isteğe bağlı): kısa biyografi, şehir, LinkedIn ve GitHub bağlantıları, yetenekler.'),
            __('İlan ve başvurular: yayınladığınız ilanlar; başvurularınızdaki ön yazı ile CV ve portföy bağlantıları.'),
            __('Mesajlar: site içinden gönderdiğiniz ve aldığınız mesajların metni, gönderen ve alıcı, gönderilme ve okunma zamanı.'),
            __('Etkinlikler: "Katılacağım" dediğiniz etkinlikler ve kayıt zamanı.'),
            __('Teknik kayıtlar: güvenlik için başarısız giriş denemeleri ile kayıt ve şifre sıfırlama istekleri (e-posta ve IP adresi), şifre sıfırlama taleplerinde talep eden IP adresi; sunucu istek günlüğünde IP adresi, tarih ve istenen sayfa.'),
        ],
    ],
    [
        'icon'  => 'bi-bullseye',
        'title' => __('Verileri ne için kullanıyoruz?'),
        'items' => [
            __('Mezun ağını ve iş/staj ilanlarını işletmek: rehberde görünmeniz, ilan yayınlamanız ve ilanlara başvurmanız.'),
            __('Size işlemle ilgili e-postalar göndermek: hoş geldin e-postası, başvuru bildirimleri, şifre sıfırlama ve parola değişikliği bilgilendirmesi.'),
            __('Hesapları korumak: parola tahmini ve toplu kayıt gibi kötüye kullanımları sınırlamak, hataları ayıklamak.'),
            __('Verileriniz reklam veya pazarlama için kullanılmaz, satılmaz ve kimseyle paylaşılmaz.'),
        ],
    ],
    [
        'icon'  => 'bi-eye',
        'title' => __('Kimler görebilir?'),
        'items' => [
            __('Giriş yapmamış ziyaretçiler: rehberde ad, bölüm, mezuniyet yılı ve şirket bilgisi; e-posta adresleri ve profil ayrıntıları gösterilmez.'),
            __('Giriş yapmış üyeler: profil sayfanızı (biyografi, bağlantılar, yetenekler) ve e-posta adresinizi.'),
            __('İlan sahibi: yalnızca kendi ilanına yapılan başvuruları; diğer kullanıcılar başvurularınızı göremez.'),
            __('Mesajlarınızı yalnızca siz ve yazıştığınız kişi görür; site arayüzünde başka kimseye gösterilmez.'),
            __('Bir etkinliğe kayıt olursanız adınız, o etkinliğin sayfasında giriş yapmış üyelere katılımcı olarak gösterilir. Giriş yapmamış ziyaretçiler yalnızca katılımcı sayısını görür.'),
            __('Site yöneticisi: hesap yönetimi ve moderasyon için tüm kayıtları.'),
        ],
    ],
    [
        'icon'  => 'bi-hdd-network',
        'title' => __('Üçüncü taraf hizmetler'),
        'items' => [
            __('Barındırma: site ve veritabanı DigitalOcean üzerindeki bir sunucuda çalışır.'),
            __('E-posta: işlem e-postaları Mailtrap hizmeti üzerinden gönderilir; bu hizmete yalnızca alıcı adresi ve e-posta içeriği iletilir.'),
            __('Döviz kurları: Frankfurter API\'sinden alınır; bu isteklerde kişisel veri gönderilmez.'),
            __('Arayüz kütüphaneleri ve yazı tipleri jsDelivr CDN\'inden yüklenir; tarayıcınız bu sunuculara bağlanırken IP adresiniz onlar tarafından görülebilir.'),
        ],
    ],
    [
        'icon'  => 'bi-clock-history',
        'title' => __('Ne kadar süre saklıyoruz?'),
        'items' => [
            __('Hesap, profil, ilan ve başvuru verileri hesabınız silinene kadar saklanır.'),
            __('Mesajlar, iki taraftan biri hesabını silene kadar saklanır. Hesabınızı silerseniz gönderdiğiniz ve aldığınız mesajlar karşı tarafın gelen kutusundan da silinir.'),
            __('Etkinlik kayıtları, katılımı geri alana, etkinlik silinene veya hesabınız silinene kadar saklanır.'),
            __('Başarısız giriş denemeleri ile kayıt ve şifre sıfırlama istek sayaçları 1 gün sonra otomatik silinir. Şifre sıfırlama bağlantıları kısa süre sonra geçersiz olur; talep kaydı hesabınızla birlikte silinir.'),
            __('Veritabanı yedekleri sunucuda sınırlı sayıda tutulur (ör. son 14 günlük yedek); yeni yedek alındıkça en eskisi silinir.'),
            __('Sunucu istek günlüğünün boyutu sınırlıdır: yaklaşık 2 MB dolunca yeni dosyaya geçilir ve yalnızca bir önceki dosya saklanır; daha eski kayıtlar kendiliğinden silinir.'),
        ],
    ],
    [
        'icon'  => 'bi-shield-check',
        'title' => __('Haklarınız'),
        'items' => [
            __('Bilgilerinizi istediğiniz zaman profil düzenleme ekranından güncelleyebilirsiniz.'),
            __('Hesap Ayarları sayfasından parolanızı değiştirebilir ve hesabınızı tüm verilerinizle birlikte kalıcı olarak silebilirsiniz.'),
            __('Verilerinizle ilgili sorularınız için proje geliştiricisine GitHub üzerinden ulaşabilirsiniz.'),
        ],
    ],
    [
        'icon'  => 'bi-cookie',
        'title' => __('Çerezler'),
        'items' => [
            __('Oturum çerezi: giriş yaptığınızı hatırlamak için kullanılır; tarayıcı kapanınca veya çıkış yapınca silinir.'),
            __('Dil çerezi: seçtiğiniz arayüz dilini (Türkçe / İngilizce) 1 yıl boyunca hatırlar.'),
            __('Reklam, analiz veya takip çerezi kullanılmaz.'),
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="<?= \App\Core\Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Gizlilik ve Kişisel Veriler · Alumni Tracking System') ?></title>
    <?php include __DIR__ . '/partials/head_meta.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; color: #1e293b; }
        .navbar-custom { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
        .privacy-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }
        .privacy-section + .privacy-section { border-top: 1px solid #eef2f7; }
        .privacy-section h2 { font-size: 1.1rem; }
        .privacy-section li { margin-bottom: 6px; line-height: 1.6; }
        .privacy-icon {
            width: 36px; height: 36px; border-radius: 10px; flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center;
            background: #eff6ff; color: #1e3a8a;
        }
    </style>
</head>
<body>

    <?php $navbarId = 'privacyNav'; $extraActions = ''; include __DIR__ . '/partials/navbar.php'; ?>

    <main id="main" class="container py-5" style="max-width: 860px;">
        <div class="mb-4">
            <span class="eyebrow"><?= __('Veri Gizliliği') ?></span>
            <h1 class="h2 fw-bold mt-1 mb-2"><?= __('Gizlilik ve Kişisel Veriler') ?></h1>
            <p class="text-muted mb-0"><?= __('Bu sayfa, Alumni Tracking System\'in hangi kişisel verileri neden tuttuğunu, kimlerin görebildiğini ve haklarınızı 6698 sayılı KVKK ilkeleri doğrultusunda açıklar.') ?></p>
        </div>

        <div class="privacy-card p-4 p-md-5">
            <?php foreach ($sections as $section): ?>
                <section class="privacy-section py-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="privacy-icon"><i class="bi <?= $section['icon'] ?>" aria-hidden="true"></i></span>
                        <h2 class="fw-bold mb-0"><?= htmlspecialchars($section['title']) ?></h2>
                    </div>
                    <ul class="mb-0 ps-4">
                        <?php foreach ($section['items'] as $item): ?>
                            <li><?= htmlspecialchars($item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
        </div>

        <p class="small text-muted mt-4 mb-0">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <?= __('Bu site YBSB3001 Web Programming dersi kapsamında geliştirilmiş bir öğrenci projesidir; İstanbul Üniversitesi\'nin resmi bir hizmeti değildir.') ?>
            <?= __('Son güncelleme: {date}', ['date' => '10.12.2026']) ?>
        </p>
    </main>

    <?php include __DIR__ . '/partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
