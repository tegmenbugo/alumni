# 🎨 Alumni Tracking System — Brand Identity & Design Guidelines (`brand.md`)

> **26-27 Web Programming Dersi Dönem Projesi · Marka Kimliği ve Görsel Tasarım Sözleşmesi**  
> **Ders:** YBSB3001 · Web Programming · Doç. Dr. Emre Akadal · İstanbul Üniversitesi İktisat Fakültesi YBS  
> **Geliştirici:** Battal Buğra Karataş ([@tegmenbugo](https://github.com/tegmenbugo))  
> **Ana Dokümantasyon:** [README.md](./README.md) · **Veri Şeması:** [ddd.md](./ddd.md) · **AI Tasarım Sistemi:** [DESIGN.md](./DESIGN.md)

---

## 📌 1. Marka ve Tasarım Dokümantasyonunun Amacı

Bu doküman (**`brand.md`**), Mezun Takip Sistemi'nin (Alumni Tracking System) marka kimliğini, kurumsal renk paletini, tipografi hiyerarşisini, görsel dilini ve UI bileşen standartlarını belirleyen resmi marka rehberidir.

Doç. Dr. Emre Akadal'ın ders standartları ve [VoltAgent/awesome-design-md](https://github.com/VoltAgent/awesome-design-md) açık kaynak tasarım şartnamesi uyarınca:
1. **Yapay Zeka ve Geliştirici Tasarım Sözleşmesi:** Sistemde yeni bir sayfa, bileşen veya arayüz (View) geliştirileceği zaman geliştirici veya yapay zeka ajanı, bu dokümandaki ve [DESIGN.md](./DESIGN.md) dosyasındaki tasarım tokenlarını temel alır.
2. **Kurumsal & Modern Hibrit Kimlik:** İstanbul Üniversitesi'nin köklü akademik ciddiyeti (Derin Lacivert & Altın Vurgusu) ile modern teknoloji şirketlerinin temiz ve ferah ürün dili (Vercel/Linear tarzı nötr arayüzler) harmanlanmıştır.
3. **README Entegrasyonu:** Bu dosya, sistemin ana dokümantasyonu olan [README.md](./README.md) ile karşılıklı çapraz referanslı (cross-referenced) çalışır.

---

## 🏛️ 2. Marka Felsefesi ve Görsel Kimlik (Brand Atmosphere)

* **Marka Adı:** Alumni Tracking System (İstanbul Üniversitesi Mezun Takip Portalı)
* **Karakter & Ton:** Güvenilir, akademik, çağdaş, erişilebilir, profesyonel.
* **Görsel Yoğunluk (Density):** Balanced (Ferah boşluklar, 16px-24px padding'ler, okunaklı kart yapıları).
* **UI Felsefesi:** İşlev odaklı sadelik. Gereksiz süslemeler yerine yüksek okunabilirlik, tutarlı kenar yuvarlaklıkları (border-radius: 12px-20px) ve yumuşak gölgeler (soft elevation).

---

## 🎨 3. Renk Paleti ve Tasarım Tokenları (Color Palette & Tokens)

Sistemde kullanılan tüm renkler anlamsal (semantic) rollere ayrılmıştır:

| Rol / Token | HEX Kodu | RGB | Kullanım Alanı ve Anlamı |
| :--- | :---: | :---: | :--- |
| `--brand-primary` | `#1e3a8a` | `rgb(30, 58, 138)` | **IU Deep Navy:** Birincil kurumsal renk; Navbar, Hero başlıkları, resmi logolar. |
| `--brand-accent` | `#2563eb` | `rgb(37, 99, 235)` | **Royal Blue:** Aksiyon rengi; Birincil butonlar, linkler, aktif durumlar. |
| `--brand-gold` | `#c9a24b` | `rgb(201, 162, 75)` | **Academic Gold (Hafta 14):** Hero üst başlığı, hero ana butonu (`.btn-gold`), başlık vurgusu, bölüm üst başlıkları (`.eyebrow`). Eski parlak amber (`#f59e0b`) yalnızca uyarı rozetlerinde kalır. |
| `--brand-ink` | `#0b1630` | `rgb(11, 22, 48)` | **Ink Navy (Hafta 14):** Fotoğraflı hero üzerindeki koyu geçiş ve altın buton üzerindeki metin. |
| `--brand-success` | `#10b981` | `rgb(16, 185, 129)` | **Emerald Green:** Aktif ilanlar, başarılı işlemler, 200/201 HTTP durumları. |
| `--brand-danger` | `#ef4444` | `rgb(239, 68, 68)` | **Rose Red:** 404/500 Guardian uyarıları, silme butonları, hata mesajları. |
| `--brand-warning` | `#f97316` | `rgb(249, 115, 22)` | **Warm Orange:** 422 Doğrulama hataları, beklemedeki başvurular. |
| `--surface-bg` | `#f8fafc` | `rgb(248, 250, 252)` | **Slate 50:** Genel sayfa arka planı. Gözü yormayan soğuk nötr zemin. |
| `--surface-card` | `#ffffff` | `rgb(255, 255, 255)` | **Pure White:** Kart, modal ve tablo zeminleri. |
| `--text-main` | `#0f172a` | `rgb(15, 23, 42)` | **Slate 900:** Ana başlık ve gövde metinleri. |
| `--text-muted` | `#64748b` | `rgb(100, 116, 139)` | **Slate 500:** İkincil açıklamalar, meta etiketler, tarih bilgileri. |
| `--border-color` | `#e2e8f0` | `rgb(226, 232, 240)` | **Slate 200:** Kart kenarlıkları, tablo ayırıcı çizgileri. |

---

## 🔤 4. Tipografi Hiyerarşisi (Typography Hierarchy)

* **Başlık Yazı Tipi (Display · Hafta 14):** `"Fraunces Variable", Georgia, serif`  
  *(h1–h3 ve `.display-*`. Serifli, editoryal bir karakter verir; hero başlığının ikinci satırı italik ve altın renkte.)*
* **Ana Yazı Tipi (Body & UI · Hafta 14):** `"Inter Variable", -apple-system, "Segoe UI", Roboto, sans-serif`  
  *(Gövde metni, menüler, formlar, kart başlıkları (h4–h6). İki font da jsDelivr / Fontsource üzerinden yüklenir, ziyaretçi verisi Google'a gitmez ve Türkçe karakterleri (latin-ext) destekler. Font yüklenemezse sistem fontuna düşülür.)*
* **Üst Başlık (Eyebrow):** `.eyebrow` sınıfı: 0.75rem, 700, `letter-spacing: 0.14em`, büyük harf, altın renk.
* **Kod & API Yazı Tipi (Monospace):**  
  `"SF Mono", Menlo, Consolas, "Liberation Mono", monospace`  
  *(HTTP metotları, uç noktalar, JSON verileri ve parametreler için.)*

### Tipografi Ölçeği:
* **Display / Hero:** `clamp(2.3rem, 4.6vw, 3.9rem)`, Fraunces `font-weight: 600`, line-height: 1.05
* **H1 / Sayfa Başlığı:** `2.0rem` (32px), `font-weight: 700`, line-height: 1.25
* **H2 / Bölüm Başlığı:** `1.5rem` (24px), `font-weight: 700`
* **H3 / Kart Başlığı:** `1.25rem` (20px), `font-weight: 600`
* **Gövde Metni (Body):** `1.0rem` (16px), `font-weight: 400`, line-height: 1.5
* **Küçük Metin / Meta:** `0.875rem` (14px), `font-weight: 500`
* **Etiket / Rozet:** `0.75rem` (12px), `font-weight: 600`, text-transform: uppercase

---

## 🧱 5. Bileşen Standartları (UI Component System)

### 5.1. Butonlar (Buttons)
* **Primary Buton:** Mavi zemin (`#2563eb`), beyaz yazı, `border-radius: 10px`, hover'da yumuşak koyulaşma (`#1d4ed8`).
* **Secondary Buton:** Slate gri sınır (`#cbd5e1`), koyu metin (`#334155`), hover'da hafif gri arka plan (`#f1f5f9`).
* **Success Buton:** Yeşil zemin (`#10b981`), beyaz metin, form gönderme ve ilan açma işlemleri için.
* **Danger Buton:** Kırmızı sınır ve zemin, silme veya iptal aksiyonları için.

### 5.2. Kartlar (Cards)
* Zemin: `#ffffff`
* Kenarlık: `1px solid #e2e8f0`
* Köşe Yuvarlaklığı: `border-radius: 16px`
* Gölgelendirme: `box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04)`
* Hover Etkisi: `transform: translateY(-4px)`, gölgede hafif artış.

### 5.3. Formlar ve Girdiler (Forms & Validation States)
* Kenarlık: `1px solid #cbd5e1`, odaklanmada (focus): `#2563eb` halkası (`box-shadow: 0 0 0 3px rgba(37,99,235,0.15)`).
* Hatalı Durum (Invalid): `border-color: #ef4444`, altında açık kırmızı hata mesajı kutusu.
* Zorunlu Alan Belirteci: Kırmızı yıldız (`<span class="text-danger">*</span>`).

---

## 🚫 6. Tasarımda Yapılacaklar ve Yapılmayacaklar (Do's & Don'ts)

| Yapılması Gerekenler (DO) ✅ | Kesinlikle Yapılmaması Gerekenler (DON'T) ❌ |
| :--- | :--- |
| Tüm renkleri CSS değişkenleri veya Bootstrap tema sınıflarıyla kullanın. | HTML içine rastgele hex kodları (`style="color:#3412aa"`) serpiştirmeyin. |
| İlan başlıklarını 120 karakter sınırına uygun tasarlayın (taşma kontrolü: `text-truncate`). | Uzun metinlerin kartların dışına taşmasına izin vermeyin. |
| Mobil cihazlar için responsive (`col-12 col-md-6`) ızgara yapısı kurun. | Sabit piksel genişlikleri (`width: 900px`) tanımlamayın. |
| Başarılı ve hatalı durumlar için kullanıcıya her zaman net geri bildirim rozetleri verin. | Gerekçesiz veya düz metin hata sayfaları basmayın. |
| Tüm harici bağlantıları (`target="_blank" rel="noopener noreferrer"`) olarak açın. | Güvensiz dış link yönlendirmeleri yapmayın. |

---

## 🔗 7. Awesome-Design-MD Şartname Referansı

Bu tasarım rehberi, GitHub üzerindeki [VoltAgent/awesome-design-md](https://github.com/VoltAgent/awesome-design-md) standartlarına uygun olarak modellenmiştir. Yapay zeka ajanlarının proje arayüzlerini otomatik inşa ederken başvuracağı teknik token dökümü için lütfen [DESIGN.md](./DESIGN.md) dosyasını inceleyiniz.

---

## 📸 Hafta 14 · Görsel Kimlik Güncellemesi (Ana Sayfa)

* **Hero fotoğrafı:** Beyazıt Kapısı (`assets/img/hero-gate.jpg` orijinal 2000 px, yeniden sıkıştırılmadan ve renk profiliyle; `hero-gate-mobile.jpg` 1300 px). Fotoğraf büyütülmez: hero yüksekliğine sığar, sağa yaslanır ve sol kenarı maskeyle koyu zemine erir (`::before` + `mask-image`), böylece her ekran genişliğinde keskin ve dikişsiz görünür. Metin solda; mobilde fotoğraf koyu bir katmanın altında durur. İstatistik kartları hero'dan ayrı, 48 px boşlukla başlar.
* **Hero fotoğraf geçişi (Hafta 14):** Altı kare 4 saniyede bir yumuşak geçişle (1,2 sn crossfade) değişir: Beyazıt Kapısı, Rektörlük Binası, kampüsten Süleymaniye, altın harfli "İstanbul Üniversitesi" cephesi, Süleymaniye ve Haliç, gece Beyazıt Kulesi (`hero-campus`, `hero-courtyard`, `hero-facade`, `hero-suleymaniye`, `hero-tower-night`, her birinin `-mobile` sürümüyle). Ok veya nokta yok; yazı ve butonlar sabit kalır, yalnızca fotoğraf ve sağ alttaki açıklama değişir. İlk kare hemen, diğerleri sayfa yüklendikten sonra sırası gelmeden önce yüklenir (mobilde yalnızca 1300 px sürümler). Hareket azaltma tercihinde tek fotoğraf gösterilir, sekme arka plandayken geçiş durur. Fotoğrafçı imzası taşıyan veya dikey kareler kullanılmadı. Mobilde fotoğrafın üzerindeki koyu katman daha açıktır (%35 → %78); yazıların okunurluğunu hafif bir metin gölgesi sağlar.
* **İlk izlenim (Hafta 14):**
  * **Saydam menü:** Yalnızca ana sayfada menü, hero fotoğrafının üzerinde saydam başlar (beyaz yazı, altın "Kayıt Ol"/"İlan Yayınla"). 40 px kaydırınca veya mobil menü açılınca beyaz zemine ve gölgeye döner. Hero, menünün altına uzanır (`margin-top: -64px`). Diğer sayfalarda menü her zaman beyazdır (`$navOverHero`).
  * **Ken Burns:** Aktif hero fotoğrafı 6 saniyede %7 yavaşça yakınlaşır (4 sn gösterim + 1,2 sn geçiş boyunca). Çıkan kare yakınlaşmanın kaldığı yerde donar, böylece geçişte zıplama olmaz.
  * **Giriş animasyonu:** Hero yazıları ilk açılışta sırayla (0–0,4 sn) aşağıdan belirir.
  * **Mentor bandı:** Ana sayfada en fazla 4 gerçek mentorun kartı, lacivert (`--brand-ink`) bir bant üzerinde. Bandın arkasında kampüs fotoğrafı %12 opaklıkla durur. Kartların üstünde altın çizgi, konu etiketleri ve "Profili gör ve mesaj gönder" bağlantısı var; e-posta gösterilmez.
  * **Neler sunuyoruz:** Simgeli üç kart (şablon görünümü) yerine editoryal düzen. Solda dikey (4:5) kampüs fotoğrafı; fotoğrafı dört yandan eşit 12 px boşlukla saran ince altın çerçeve ve alt köşede açıklama. Sağda altın italik Fraunces numaralar (01–03) ile ince çizgilerle ayrılmış satırlar; buton yerine metin bağlantıları. Mobilde fotoğraf üstte ve yatay (16:10).
  * Hareket azaltma tercihinde yakınlaşma ve giriş animasyonu çalışmaz.
* **Lacivert başlıklarda fotoğraf (Hafta 14):** Mezunlar, İlanlar, İlan detayı, Profil başlıkları ile Giriş/Kayıt panellerinde kampüs fotoğrafı çok silik durur (`.photo-band`, `--band-photo`). Fotoğrafın opaklığı %22'dir; yazının olduğu sol tarafta neredeyse görünmez, sağa doğru belirginleşir. Ortalanmış başlıklarda ve panellerde (`.photo-band-even`) eşit ve %15'tir. Telefonda %16'ya düşer. Kişisel sayfalar (panel, hesap, mesajlar, admin) sade lacivert kalır.
* **Hakkında sayfası:** Tek bir makale içi görsel (Süleymaniye, Beyazıt Kampüsü ve Haliç). Görsel "Neler yapabilirsiniz?" listesinden sonra gelir; böylece sayfa açılınca başlık, giriş ve liste görünür, içeriğin devam ettiği anlaşılır. Çerçevesiz ve alçaktır (5:2, telefonda 16:9). Altındaki açıklamanın solunda 2 px altın çizgi var. Arka plan fotoğrafı yoktur, köşe bantları süsleme görevi görür.
* **Etiket sistemi (Hafta 14):** Bootstrap'ın pastel rozetleri (yeşil, turkuaz, sarı, kırmızı) kullanılmaz. Tüm etiketler `.badge.tag` + bir tondur: ince kenarlık, 6 px köşe, 0,72 rem yarı kalın yazı.
  * `tag-navy`: Mezun, Yayında, Mülakat, yetenekler.
  * `tag-outline`: Öğrenci, çalışma tipi, mezuniyet yılı, Başvuru Alındı.
  * `tag-gold`: Akademisyen, Staj, Taslak, İnceleniyor.
  * `tag-ink`: Admin.
  * `tag-quiet`: Kapandı, Geri Çekildi.
  * `tag-ok`: Kabul Edildi, Doğrulandı.
  * `tag-danger`: Askıda, Olumsuz Sonuçlandı.
  * "Yeni" etiketi parıltı simgesi olmadan, küçük büyük harfli altın çerçevedir.
  * Herkese açık sayfalar "Aktif" durumunu göstermez, yalnızca istisnaları (Askıda, Onay Bekliyor) gösterir.
* **Mentor rozeti (Hafta 14):** Altın palette: zemin `--brand-gold-soft`, yazı `#6b5317`, ince altın kenarlık (`.badge.badge-mentor`, konu etiketleri `.mentor-chip`). Profildeki "Mentorluk veriyor" kutusu açık krem zemin ve solda 4 px altın çizgiyle ayrılır. Lacivert ana renk butonlarda kalır; altın yalnızca mentorluğu işaret eder.
* **Etkinlik kartı (Hafta 14):** Solda 64 px lacivert tarih karosu: üstte altın, büyük harfli kısa ay adı (ARA, OCA), ortada Fraunces ile gün, altta saat. Sağda tür etiketi (`tag-outline`), başlık, zaman, yer ve katılımcı sayısı. Kartın tamamı etkinliğe gider, üzerine gelince kenarlık altına döner. Geçmiş ve iptal edilen etkinliklerde karo griye döner, iptal edilende başlığın üstü çizilir ve kırmızı "İptal edildi" etiketi (`tag-danger`) görünür. Kart (`views/partials/event_card.php`) etkinlikler sayfasında ve ana sayfada aynıdır. Kontenjan çubuğu altın renktedir.
* **Duyuru satırı (Hafta 14):** Solda tarih sütunu (Fraunces ile lacivert gün, altında altın kısa ay adı), sağda kategori etiketi (`tag-outline` + simge), Fraunces başlık ve iki satırlık özet. Sabitlenen duyuruda solda 4 px altın çizgi, krem zemin ve altın "Sabitlendi" etiketi (`tag-gold`). Satır (`views/partials/announcement_row.php`) duyurular sayfasında ve ana sayfada aynıdır. Duyuru sayfası makale düzenindedir: yazan, rol etiketi ve tarih üstte, metin geniş satır aralığıyla.
* **Navbar sığdırma:** Etkinlikler ve Duyurular tek bir "Topluluk" açılır menüsündedir. Menü 992–1199 px'te logonun yanındaki yazıyı, 1200–1399 px'te bağlantı simgelerini gizler (admin'de bağlantı aralıkları da daralır). Her rolde 992 px'ten itibaren tek satıra sığar.
* **Hata sayfaları (403/404):** Navbar ve footer'lı, fotoğraflı lacivert başlık (`.error-hero`), Fraunces ile büyük kod; ortadaki rakam altın (4**0**4). Açıklama kırmızı/sarı uyarı kutusu yerine krem zeminli, solda altın çizgili bilgi kutusundadır (`.error-note`). Rol rozetleri etiket sistemindendir. Ortak stil `views/partials/error_styles.php`.
* **Gezinme yolu:** Detay sayfalarında lacivert başlığın üstünde ince satır: açık renk bağlantılar, altın "/" ayraç, son öğe kalın (`views/partials/breadcrumb.php`, `.site-breadcrumb`).
* **Yazdırma:** `@media print` ile menü, dil seçici, footer, butonlar ve formlar gizlenir; lacivert başlık beyaz zemine siyah yazı ve altında lacivert çizgi olur, rozetler ince kenarlıklı kalır, harici bağlantıların adresi parantez içinde yazılır.
* **Uygulama simgesi (PWA):** Favicon'daki kapı silüeti 192/512 px ikon; Android için kenarları kırpılabilen "maskable" sürüm tam lacivert zeminlidir. Tema rengi `#1e3a8a`.
* **Hakkında · Altyapı ve güvenlik:** Üstte 3 px altın çizgili beyaz kartlar, lacivert kare içinde simge, kısa başlık ve tek cümle. Yalnızca kodda gerçekten var olan özellikler yazılır.
* **Resmî amblem marka kimliğinde kullanılmaz:** Navbar, favicon ve hero'da üniversitenin resmî logosu ve mührü yerine projeye özel kapı silüeti ve kapının fotoğrafı kullanılır. Mühür yalnızca, bir mezunun işvereni olarak İstanbul Üniversitesi gösterildiğinde küçük şirket rozetinde yer alır.
* **Şirket logoları (veriye bağlı):** `assets/img/logos/*.png` (128 px kare kutucuk). Logo yalnızca o şirket veride geçtiğinde (ilan veren şirket, mezunun çalıştığı şirket) gösterilir; "iş ortaklarımız" türünde bir logo duvarı yapılmaz. Eşleştirme `ui_company_logo()` ile büyük/küçük harf ve Türkçe karakterden bağımsızdır; logosu olmayan ve kurgusal (Demo) şirketler baş harf monogramıyla görünür. Footer'da logoların ilgili şirketlere ait olduğu ve iş birliği anlamına gelmediği belirtilir.
* **Ana sayfa metinleri kullanıcıya hitap eder:** Teknik ayrıntılar (Swagger, Guardian, Docker) Hakkında sayfasında ve yalnızca admin'e görünen geliştirici panelindedir.
* **Emoji yok:** Tüm ikonlar Bootstrap Icons'tır (her işletim sisteminde aynı görünür).
* **Hazır şablon görüntüsünden kaçınma (Hafta 14):**
  * **Başlık üstü etiket:** Lacivert başlıkların üstünde ikonlu, yarı saydam "hap" rozet kullanılmaz; yerine altın, büyük harfli kısa etiket (`.eyebrow.header-eyebrow`, açık zeminde `.on-light`).
  * **Başlıklarda ve form etiketlerinde ikon yok.** İkonlar butonlarda, menüde ve bilgi satırlarında (konum, tarih) kalır. LinkedIn/GitHub gibi marka ikonları istisnadır.
  * **Uyarı kutuları paletten:** Bootstrap'ın turkuaz/sarı/kırmızı/yeşil kutuları yerine açık zemin, ince kenarlık ve solda 4 px renk çizgisi (bilgi lacivert, uyarı altın, başarı koyu yeşil, hata koyu kırmızı).
  * **Tek renkli sayılar ve maaşlar:** İstatistikler ve maaşlar yeşil/turkuaz değil, koyu lacivert (`.admin-kpi`, `.text-salary`). Kart başlıkları ikonsuz, küçük, büyük harfli gri etiket (`.card-caption`).
  * **Durum yazısı rozet değil:** İlan başlığında "● Başvuruya Açık" yeşil rozeti yerine küçük büyük harfli yazı, açık ilanda altın nokta.
  * **Parıltı ve roket ikonları yok** (`bi-stars`, `bi-rocket`). Cam efektli kutular yerine ince çizgiyle ayrılan bölümler, koyu panellerde maddeler altın kısa çizgiyle (`.panel-list`).
  * **Kullanıcıya teknik ifade gösterilmez:** "HTTP 201 Created", "Mailtrap Out Service", kayıt/kimlik numaraları, sunucudaki günlük dosyasının yolu arayüzden kaldırıldı. 500 sayfası 403/404 ile aynı dilde, emojisiz.
  * **Baş harf avatarları (monogram):** İsme göre değişen 7 pastel renk (mavi, yeşil, pembe, mor...) yerine herkes için tek görünüm: açık lacivert-gri zemin `#eef2f8`, 1 px `#d5ddeb` kenarlık, Fraunces ile lacivert baş harfler (`ui_avatar_style()`). Logosu olmayan şirket kutuları da aynıdır.

