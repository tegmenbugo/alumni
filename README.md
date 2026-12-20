# 🎓 Mezun Takip Sistemi (Alumni Tracking System)

[![CI](https://github.com/tegmenbugo/alumni/actions/workflows/ci.yml/badge.svg)](https://github.com/tegmenbugo/alumni/actions/workflows/ci.yml)

> **2026-27 Web Programming Dersi Dönem Projesi**  
> **Ders:** YBSB3001 · Web Programming · Doç. Dr. Emre Akadal · İstanbul Üniversitesi İktisat Fakültesi YBS  
> **Repo:** [github.com/tegmenbugo/alumni](https://github.com/tegmenbugo/alumni)  
> 
> ⚓ **Belge Bağlantıları:**  
> * [🗄️ Veri Tasarımı (ddd.md)](./ddd.md)  
> * [🔐 Kimlik Doğrulama ve Yetkilendirme](#auth-section)  
> * [🧱 Mimari Katmanlar ve Dış Servisler](#layers-and-out-services)  
> * [🎨 Marka Rehberi (brand.md)](./brand.md) ([README'deki özeti ➔](#brand-md))  
> * [📐 Tasarım Sistemi (DESIGN.md)](./DESIGN.md) ([README'deki özeti ➔](#design-md))  
> * [📚 Canlı Swagger Arayüzü](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/swagger)  
> * [🚀 Canlıya Alma ve CI/CD (Hafta 13)](#deployment-section)  
> * 🌐 **Canlı Sistem:** [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io)

---

## 📌 Proje Amacı ve Kapsamı
Bu sistem, üniversite mezunları ile mevcut öğrenciler ve yönetim arasındaki iletişimi güçlendiren, mezunların kariyer yolculuklarını (kurum, pozisyon, sektör, iletişim) takip eden ve staj/iş fırsatlarını bir araya getiren web tabanlı bir Mezun Takip Platformudur.

---

## 🚀 Hızlı Başlangıç

Dersin temel kuralı uyarınca sistem tek bir komutla ayağa kalkmaktadır:

```bash
# 1. Ortam şablonunu kopyala
cp .example.env .env

# 2. Tek komutla ayağa kaldır (Web + Veritabanı)
docker compose up -d

# 3. İsteğe bağlı: Tohum verileri ve UserFactory çalıştır
php seed.php
```

Komut çalıştıktan sonra tarayıcınızdan şu adrese gidebilirsiniz:
👉 **`http://localhost:8000`** *(veya `http://localhost`)*

*(Alternatif olarak yerel PHP ortamında çalıştırmak için: `php -S localhost:8000 index.php`)*

---

## 🛡️ Asla Aşılmayacak Mimari ve Veri Kuralları

Doç. Dr. Emre Akadal'ın ders standartları gereğince bu projede **asla taviz verilmeyecek 7 altın kural**:

1. **`ddd.md` Canlı Veri Sözleşmesi:**  
   Sistemdeki herhangi bir varlık, tablo, sütun, ilişki, model veya migrasyon değiştiğinde; [ddd.md](./ddd.md) (Veri Tasarım Dokümanı) dosyası **derhal ve eksiksiz olarak güncellenir**. `ddd.md` veritabanının tek doğruluk kaynağıdır (Single Source of Truth). Dokümantasyonu güncellenmemiş hiçbir kod değişikliği tamamlanmış sayılamaz.
2. **Hassas Veri ve Gizlilik Yasağı (.env ve .example.env):**  
   Hiçbir veritabanı parolası, gizli anahtar veya API anahtarı GitHub'a yüklenemez. `.env` dosyası daima `.gitignore` altındadır. Repoda yalnızca şifresiz ve zararsız şablon olan `.example.env` yer alır.
3. **Konteyner Veri Kalıcılığı ("Unutma Testi"):**  
   Docker konteynerleri geçicidir. Ancak veritabanı asla unutamaz; kalıcı disk alanı (volume: `./data:/var/www/html/data` veya `db_data`) kullanılarak `docker compose down` ve `docker compose up` döngülerinde verilerin %100 kalıcı olması zorunludur.
4. **SQL Enjeksiyonuna Sıfır Tolerans:**  
   Modellerde ve denetleyicilerde dinamik metin birleştirme ile SQL yazılması (`"SELECT ... " . $input`) kesinlikle yasaktır. İstisnasız tüm sorgular PDO hazır sorguları (Prepared Statements) üzerinden parametrik olarak yürütülür.
5. **Tek Komutla Çalışma:**  
   Sistem, karmaşık kurulum adımları olmaksızın `docker compose up` ile tek komutta ayağa kalkmalıdır.
6. **Sürekli API ve Swagger Senkronizasyonu:**  
   Eklenen veya değiştirilen her API rotası eş zamanlı olarak OpenAPI şemasında (`/api/openapi.json`) ve Swagger arayüzünde (`/api/swagger`) güncel tutulmalıdır.
7. **Marka ve Tasarım Bütünlüğü ([brand.md](./brand.md) ve [DESIGN.md](./DESIGN.md)):**  
   Arayüz geliştirmelerinde rastgele stiller yerine; [VoltAgent/awesome-design-md](https://github.com/VoltAgent/awesome-design-md) standardına uygun olarak hazırlanan [DESIGN.md](./DESIGN.md) tasarım değişkenleri ve [brand.md](./brand.md) marka ilkeleri tek görsel doğruluk kaynağıdır.

---

## 🏛️ Hafta 04: MVC Mimarisi (Model-View-Controller)

Dersin 4. haftası kapsamında uygulama, hazır bir çatının (framework) "büyülü" arka planına sığınmadan; web programlamanın temel yapı taşlarını ve sorumlulukların ayrışması (Separation of Concerns) ilkesini en şeffaf şekilde ortaya koyan **saf PHP 8.3 ile nesne yönelimli MVC mimarisi** ile yeniden yapılandırılmıştır.

### 🔄 MVC İstek Yaşam Döngüsü

```mermaid
sequenceDiagram
    autonumber
    actor Kullanıcı as Tarayıcı / İstemci
    participant FC as Giriş Noktası (index.php)
    participant Router as Core\Router
    participant Controller as Denetleyiciler
    participant Model as Models\User
    participant DB as data/users.json
    participant View as Görünüm / Yanıt

    Kullanıcı->>FC: HTTP İsteği (GET/POST/PUT/PATCH/DELETE)
    FC->>Router: İsteği Yönlendir
    Router->>Controller: Eşleşen Metodu Çağır
    alt Veri Gerektiren İstek (CRUD)
        Controller->>Model: Veri İsteği (all, find, create, update, delete)
        Model->>DB: JSON Oku / Yaz
        DB-->>Model: Ham Veri
        Model-->>Controller: İşlenmiş Veri / Nesne
        Controller->>View: JSON Yanıtı Hazırla (Core\Response::json)
    else HTML Sayfa İsteği (Ana Sayfa / Hakkında / Swagger)
        Controller->>View: Şablonu Yükle (Core\View::render)
    end
    View-->>Kullanıcı: HTTP 200/201/404 Yanıtı (HTML / JSON)
```

---

### 📂 MVC Dizin ve Dosya Yapısı

```text
alumni/
├── database/                           # [VERİTABANI: MİGRASYONLAR VE VERİ FABRİKALARI]
│   ├── factories/                      # Sentetik veri fabrikaları (UserFactory, JobPostingFactory)
│   ├── seeders/                        # Veritabanı tohumlayıcı (DatabaseSeeder)
│   └── migrations/                     # ddd.md şemasına göre SQL migrasyon betikleri
│       ├── 001_create_users_table.sql
│       ├── 002_create_profiles_table.sql
│       ├── 003_create_education_history_table.sql
│       ├── 004_create_work_experiences_table.sql
│       ├── 005_create_skills_tables.sql
│       ├── 006_create_job_postings_tables.sql
│       ├── 007_seed_initial_data.sql
│       ├── 008_update_job_postings_table.sql      # [Hafta 06 → Hafta 12'de uygulandı] İlan tablosu genişletme (maaş, çalışma ortamı vb.)
│       ├── 009_update_job_applications_table.sql  # [Hafta 06 → Hafta 12'de uygulandı] Başvuru tablosu genişletme (CV, portfolyo vb.)
│       ├── 010_add_password_hash_to_users_table.sql # [Hafta 09] Kayıt ve giriş için parola özeti
│       ├── 011_assign_admin_role_to_owner.sql       # [Hafta 09] Proje sahibine yönetici (admin) rolü atama
│       ├── 012_create_password_resets_table.sql     # [Hafta 12] Şifre sıfırlama token tablosu (password_resets)
│       └── 013_seed_demo_job_postings.sql           # [Hafta 13] Canlı tanıtım için örnek ilanlar
│
├── data/                               # [KALICI VERİ DEPOSU (volume)]
│   ├── alumni.sqlite                   # SQLite veritabanı dosyası
│   └── users.json                      # JSON başlangıç veri deposu
│
├── logs/                               # [HATA, İSTEK VE E-POSTA KAYITLARI]
│   ├── error.logs                      # 4xx ve 5xx hata ayrıntıları ve çağrı yığını (stack trace) kayıtları
│   ├── mail.log                        # Mailtrap e-posta gönderim ve test kayıtları
│   └── requests.log                    # Tüm HTTP isteklerinin zaman, IP ve süre kayıtları
│
├── src/                                # [UYGULAMA ÇEKİRDEĞİ VE İŞ MANTIĞI]
│   ├── Core/                           # Çekirdek altyapı sınıfları
│   │   ├── Database.php                # PDO bağlantı yöneticisi (SQLite ve MySQL)
│   │   ├── Env.php                     # .env ortam değişkenleri okuyucu
│   │   ├── Migration.php               # ddd.md migrasyon çalıştırıcı
│   │   ├── Router.php                  # Rota eşleştirici (regex) ve yönlendirici
│   │   ├── Response.php                # JSON, metin ve yönlendirme yanıtları
│   │   └── View.php                    # HTML şablon işleyici
│   │
│   ├── Middlewares/                    # [ARA KATMANLAR VE GÜVENLİK BEKÇİLERİ · Hafta 07 ve 09]
│   │   ├── AuthMiddleware.php          # [Hafta 09] Rol tabanlı yetkilendirme, oturum, sahiplik, ilan ve başvuru bekçisi (401/403)
│   │   ├── LoggerMiddleware.php        # İstek süresi, metot ve HTTP kodunu terminale ve logs/ klasörüne yazar
│   │   ├── NotFoundGuardianMiddleware.php   # [404 bekçisi] Gerekçeli 404 ve rota öneri motoru
│   │   └── ServerErrorGuardianMiddleware.php # [5xx bekçisi] 500 hatalarını yakalar, takip numarası ve döküm sunar
│   │
│   ├── Models/                         # [MODEL KATMANI (M)]
│   │   ├── User.php                    # Kullanıcı modeli (iş ilanları ve başvuru ilişkileri ile)
│   │   ├── JobPosting.php              # İş ilanı modeli (ddd.md iş kuralları ve doğrulama ile)
│   │   ├── JobApplication.php          # Başvuru modeli (JobPosting ve User'a bağlı)
│   │   └── PasswordReset.php           # [Hafta 12] Şifre sıfırlama token'ları (SHA-256 özet, süre, tek kullanım)
│   │
│   ├── Services/                       # [SERVİS KATMANI VE DIŞ SERVİSLER]
│   │   ├── MailtrapService.php         # Mailtrap e-posta servisi (SMTP / test kutusu API'si)
│   │   ├── ExchangeRateService.php     # [Hafta 12] Frankfurter (ECB) döviz kurları ile maaş çevirisi (önbellek + yedek)
│   │   └── PasswordResetService.php    # [Hafta 12] Şifremi Unuttum akışı (User + PasswordReset + MailtrapService)
│   │
│   └── Controllers/                    # [DENETLEYİCİ KATMANI (Controller, C)]
│       ├── UserController.php          # [Web] HTML arayüzünde mezun ekleme, listeleme, güncelleme, silme (/users)
│       ├── ApiUserController.php       # [REST API] JSON uç noktaları (/api/users)
│       ├── JobPostingController.php    # [Web] İlan portalı ve başvuru arayüzü (/jobs)
│       ├── ApiJobController.php        # [REST API] Doğrudan ve iç içe ilan uç noktaları (/api/jobs)
│       ├── ApiApplicationController.php# [REST API] Doğrudan başvuru uç noktaları (/api/applications)
│       ├── HomeController.php          # Web sayfaları (/, /hello, /sum, /about, /Alumni)
│       ├── AuthController.php          # [Kimlik ve kayıt · Hafta 09/10] Kayıt, giriş, çıkış, şifre sıfırlama (/register, /login, /logout, /forgot-password, /reset-password, /api/auth/*)
│       ├── AdminController.php         # [Yönetici paneli · Hafta 09] Yönetici kontrol merkezi ve veri yönetimi (/admin)
│       ├── DashboardController.php     # [Kişisel sayfalar · Hafta 09] Panelim (/dashboard), İlanlarım (/my-jobs), Başvurularım (/my-applications)
│       ├── ErrorController.php         # [Hata yöneticisi · Hafta 07] Genel 404 ekranı ve yönlendirme (/404)
│       └── ApiController.php           # Sistem sağlığı (/api/health), migrasyonlar (/api/migrations), /api/test-500 ve Swagger
│
├── views/                              # [GÖRÜNÜM KATMANI (View, V)]
│   ├── home.php                        # Ana sayfa
│   ├── about.php                       # Proje hakkında sayfası
│   ├── swagger.php                     # Swagger canlı dokümantasyon sayfası
│   ├── admin/                          # [YÖNETİCİ PANELİ · Hafta 09]
│   │   └── index.php                   # Kullanıcı rol ve durumu, ilan denetimi, başvuru ve kayıt yönetimi (/admin)
│   ├── dashboard/                      # [KULLANICIYA ÖZEL SAYFALAR · Hafta 09]
│   │   ├── index.php                   # Role göre kişisel çalışma alanı (/dashboard)
│   │   ├── applications.php            # Başvurularım ve geri çekme sayfası (/my-applications)
│   │   └── my_jobs.php                 # İlanlarım ve aday değerlendirme sayfası (/my-jobs)
│   ├── auth/                           # [KİMLİK DOĞRULAMA · Hafta 09 ve 10]
│   │   ├── login.php                   # Giriş sayfası (yerelde demo hesap kartlarıyla)
│   │   ├── register.php                # Rol seçimli (Mezun/Öğrenci) yeni kullanıcı kayıt sayfası
│   │   ├── forgot_password.php         # [Hafta 12] Şifremi Unuttum formu (/forgot-password)
│   │   └── reset_password.php          # [Hafta 12] Yeni parola belirleme formu (/reset-password?token=...)
│   ├── errors/                         # [HATA ŞABLONLARI · Hafta 07 ve 09]
│   │   ├── 403.php                     # Yetkisiz erişim (403) bilgilendirme sayfası
│   │   └── 404.php                     # Genel 404 sayfası ve geri sayımlı otomatik yönlendirme
│   ├── partials/                       # [ORTAK BİLEŞENLER · Hafta 09]
│   │   ├── navbar.php                  # Kullanıcının rolüne göre değişen üst menü
│   ├── users/                          # Mezun sayfaları (liste, profil, düzenleme)
│   └── jobs/                           # [Hafta 06] İlan portalı, ilan ayrıntısı ve başvuru ekranları
│
├── .example.env                        # [ORTAM ŞABLONU] Şifresiz, güvenli şablon (Git'e yüklenir)
├── .env.example                        # [ALTERNATİF ŞABLON] Aynı şablonun standart adlı kopyası
├── .env                                # [YEREL ORTAM] Hassas bilgiler (Git'e yüklenmez)
├── migrate.php                         # [MİGRASYON] php migrate.php komut satırı aracı
├── seed.php                            # [TOHUM VERİ] php seed.php kullanıcı ve ilan tohumlayıcı
├── ddd.md                              # [VERİ TASARIMI] Veri sözlüğü, iş kuralları ve ER diyagramı
├── brand.md                            # [MARKA REHBERİ] Kurumsal kimlik, logo ve renk paleti standartları
├── DESIGN.md                           # [TASARIM SİSTEMİ] VoltAgent/awesome-design-md standardında arayüz değişkenleri
├── Dockerfile                          # Konteyner tanımı (PHP 8.3 + Apache + pdo_mysql)
├── docker-compose.yml                  # Web + MySQL servisleri ve kalıcı veri alanı (volume)
├── index.php                           # [GİRİŞ NOKTASI] Tüm isteklerin geçtiği tek kapı
├── .htaccess                           # Apache adres yönlendirme (rewrite) kuralları
├── .gitignore                          # Sürüm kontrolü dışında tutulan dosyalar (.env ve kayıtlar)
└── README.md                           # Proje mimarisi ve dokümantasyonu
```

---

### 🧩 MVC Katmanlarının Sorumlulukları

| Katman | Konum | Sorumluluk ve Görev Tanımı |
| :--- | :--- | :--- |
| **Giriş Noktası (Front Controller)** | `index.php` | Sistemin tek kapısıdır. PSR-4 standardında otomatik yükleyiciyi (autoloader) başlatır, CORS ayarlarını yapar, rotaları tanımlar ve isteği `Router`'a iletir. |
| **Model (M)** | `src/Models/User.php` | **(Görev 2)** Veritabanı bağlantısını PDO (`Core\Database`) üzerinden kurar. Hazır sorgular kullanarak tüm CRUD işlemlerini (oluşturma, okuma, güncelleme, silme) yürütür. Denetleyici veritabanı sorgularının ayrıntısını bilmez; veritabanı mantığı modelin içinde kalır. |
| **Görünüm (View, V)** | `views/*.php` | Kullanıcının gördüğü sunum katmanıdır. `Core\View` sınıfı üzerinden çağrılır. Denetleyiciden gelen verileri HTML5 ve Bootstrap 5 bileşenleriyle gösterir. |
| **Web Denetleyicisi (Controller, C)** | `src/Controllers/UserController.php` | **(Görev 3)** Tarayıcı kullanıcıları için mezun yönetimini sağlar. `GET /users`, `GET /users/{id}`, `POST /users` (ekleme), `POST /users/{id}/update` (güncelleme), `POST /users/{id}/delete` (silme) metotlarıyla HTML sayfa üretir veya yönlendirme yapar. |
| **API Denetleyicisi (C)** | `src/Controllers/ApiUserController.php` | **(Görev 3)** İstemciler, Swagger ve mobil uygulamalar için REST API hizmeti sunar. `GET /api/users`, `POST /api/users`, `GET /api/users/{id}`, `PUT /api/users/{id}`, `PATCH /api/users/{id}`, `DELETE /api/users/{id}` metotlarıyla JSON yanıt üretir. |
| **Çekirdek** | `src/Core/*` | MVC omurgasını oluşturan `Database` (tek PDO bağlantısı), `Router`, `Response` ve `View` sınıflarıdır. Hazır bir çatı olmadan REST rotalarını ve HTTP durum kodlarını yönetir. |
| **Servis Katmanı** | `src/Services/*` | Birden fazla adımı olan iş akışlarını ve dış servislerle (Mailtrap vb.) iletişimi denetleyicilerden ayırır. |

---

## 🛠️ Teknoloji Tercihleri ve Gerekçeleri

*Ders sözleşmesi gereğince seçilen teknolojiler ve zayıf yönleri:*

### 1. Sunucu Tarafı: PHP 8.3 (saf PHP, nesne yönelimli MVC)
* **Neden Seçildi?** Web'in doğal dili olarak sıfır ek bağımlılıkla istek-yanıt döngüsünü, oturumları (session) ve rota mantığını en şeffaf şekilde yönetmeyi sağlar.
* **Zayıf Olduğu Yön:** Eşzamansız (asenkron) işlemleri ve uzun süren yoğun arka plan işlerini Node.js veya Go kadar doğal desteklemez; her istek tipik olarak ayrı bir süreçte çalışır.

### 2. Veritabanı: MySQL / MariaDB (İlişkisel)
* **Neden Seçildi?** Mezun profilleri, iş ilanları ve yetkilendirme modelleri arasındaki katı ilişkiler (yabancı anahtarlar) ve ACID işlem güvenliği için en uygun çözümdür.
* **Zayıf Olduğu Yön:** Yatay ölçekleme (sharding) ve şemasız veri yapıları (NoSQL) gerektiren durumlarda yapılandırması karmaşıktır.

### 3. Yapay Zekâ Asistanı: Antigravity
* **Kullanılan Asistan:** Antigravity (Google DeepMind)
* **Kullanım Kapsamı:** Mimari tasarım, kod yazımı ve hata ayıklama süreçlerinde ders kurallarına uygun yardımcı geliştirici olarak kullanılmaktadır.

---

## 🌐 Web Arayüzü ve REST API Uç Noktaları

Sistemde iki ayrı denetleyici üzerinden hem son kullanıcılar için HTML tabanlı web sayfaları, hem de dış istemciler ve Swagger için REST API hizmeti sunulmaktadır:

### 1. Web Denetleyicisi (`UserController`): HTML Arayüzü · Görev 5
> **Not:** Bu rotalar JSON **döndürmez**. Doğrudan tarayıcıda çalışan ve Bootstrap 5 ile biçimlendirilmiş HTML arayüzü (`views/users/index.php`) sunar.

| Metot | Rota | Denetleyici Metodu | Yanıt Biçimi | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/users` | `UserController::index()` | `text/html` | Mezun listesi arayüzü ve yeni mezun ekleme formu |
| `POST` | `/users` | `UserController::store()` | `text/html` | HTML formundan yeni mezun kaydı ve güncel liste arayüzü |
| `GET` | `/users/{id}` | `UserController::show($id)` | `text/html` | Tekil mezun profil kartı |
| `POST` | `/users/{id}/update` | `UserController::update($id)` | `text/html` | Web formu üzerinden mezun güncelleme |
| `POST` | `/users/{id}/delete` | `UserController::destroy($id)` | `text/html` | Web arayüzü üzerinden mezun silme |

### 2. REST API Denetleyicisi (`ApiUserController`): JSON Giriş ve Çıkış
* **Swagger canlı dokümantasyonu:** [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/swagger](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/swagger) (yerelde `http://localhost:8000/api/swagger`)
* **OpenAPI 3.0 şeması:** [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/openapi.json](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/openapi.json) (yerelde `http://localhost:8000/api/openapi.json`)
* **Sağlık kontrolü:** [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/health](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/health) → `200` (`GET` ve `HEAD`)

| Metot | Uç Nokta | Denetleyici Metodu | Açıklama |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/health` | `ApiController::health()` | Servis sağlık kontrolü (JSON) |
| `GET` | `/api/users` | `ApiUserController::index()` | Tüm mezunları JSON olarak listeleme |
| `POST` | `/api/users` | `ApiUserController::store()` | Yeni mezun oluşturma (JSON girdi, `201`) |
| `GET` | `/api/users/{id}` | `ApiUserController::show($id)` | Numarasıyla mezun getirme (`200` / `404`) |
| `PUT` | `/api/users/{id}` | `ApiUserController::update($id)` | Mezunu tamamen güncelleme |
| `PATCH` | `/api/users/{id}` | `ApiUserController::patch($id)` | Mezunun bazı alanlarını güncelleme |
| `DELETE` | `/api/users/{id}` | `ApiUserController::destroy($id)` | Mezun kaydını silme (`200` / `404`) |

### 📜 Swagger ve API Dokümantasyonu Senkronizasyon İlkesi

> **Mimari kural:**  
> Projede eklenen, güncellenen veya silinen her API rotası ve denetleyici işlemi (`ApiUserController`, `ApiController` vb.) için Swagger arayüzü (`/api/swagger`) ve OpenAPI 3.0 şeması (`/api/openapi.json`) **her seferinde güncellenir.**  
> Koddaki değişikliklerin dokümantasyona yansıtılması projenin API sözleşmesinin (API contract) ayrılmaz parçasıdır; her geliştirme adımında ayrıca *"Swagger'ı güncelleyin"* uyarısına gerek kalmaz.

---

## 🗄️ Veri Mimarisi, Ortam Değişkenleri ve Migrasyonlar (Hafta 05)

Projenin kapsamlı alan (domain) analizi, varlık-ilişki diyagramı (ERD), veri sözlüğü, SQL şeması ve sentetik tohum veri kümesi bağımsız bir mimari sözleşme olarak **`ddd.md`** dosyasında belgelenmiştir:

👉 **[Veri Tasarım Dokümanı (ddd.md)](./ddd.md)**

### 1. Ortam Değişkenleri İlkesi (.env ve .example.env · Görev 4)
* **Altın Kural:** Şifreler, veritabanı parolaları ve gizli anahtarlar **asla** Git'e yüklenmez. `.env` dosyası `.gitignore` ile korunmaktadır.
* **Şablon (.example.env / .env.example):** Projeyi indiren geliştiricilerin hangi değişkenlere ihtiyaç duyduğunu görebilmesi için parolasız ve zararsız örnek değerler içeren `.example.env` dosyası repoda tutulur:
  ```bash
  # Projeyi ayağa kaldırmadan önce şablonu kopyalayınız:
  cp .example.env .env
  ```

### 2. Veritabanı ve Docker Compose Mimarisi (Görev 3)
[docker-compose.yml](./docker-compose.yml) dosyası veritabanı gereksinimlerine göre güncellenmiştir:
* **`web` servisi:** PHP 8.3 + Apache + `pdo_mysql` + `pdo_sqlite` sürücüleri.
* **`db` servisi:** MySQL 8.0 veritabanı sunucusu.
* **Kalıcı veri alanı (`db_data` volume):** MySQL verileri `db_data:/var/lib/mysql` üzerinde saklanır.
* **SQLite uyumluluğu:** SQLite verileri `./data:/var/www/html/data` üzerinde tutulur.

### 3. ddd.md Şemasına Göre Veritabanı Üretimi ve Migrasyon (Görev 5)
Sistem, `ddd.md` dokümanındaki 8 tabloyu ve sentetik tohum verilerini otomatik olarak oluşturabilen migrasyon altyapısına sahiptir:
* **Migrasyon dosyaları:** `database/migrations/*.sql`
* **Komut satırından migrasyon çalıştırma:**
  ```bash
  # Tüm bekleyen migrasyonları uygular:
  php migrate.php

  # Migrasyon durumunu listeler:
  php migrate.php --status
  ```
* **Canlı API uç noktası:** `GET /api/migrations` (tüm tabloların ve migrasyonların durumunu JSON olarak döner).

### 🛡️ "Unutma Testi" (The Forgetting Test) ve Konteyner Veri Kalıcılığı
Docker mimarisinde konteynerler kapatılıp silindiğinde (`docker compose down`) geçici katmandaki veriler de silinir. Bunun önüne geçmek ve veritabanının kalıcılığını garanti altına almak için sistemde **klasör bağlama (bind mount)** ve **adlandırılmış veri alanı (named volume)** kullanılmıştır:

* **SQLite bağlantısı:** `./data:/var/www/html/data`
* **MySQL bağlantısı:** `db_data:/var/lib/mysql`
* **Test adımları:**
  1. `docker compose up -d` ile sistem ayağa kaldırılır.
  2. Web arayüzü (`/users`) veya REST API (`POST /api/users`) üzerinden yeni bir mezun kaydı eklenir.
  3. `docker compose down` komutuyla konteyner tamamen kapatılır ve silinir.
  4. `docker compose up -d` ile konteyner yeniden başlatıldığında, eklenen kaydın `data/alumni.sqlite` veya `db_data` üzerinde **korunduğu ve asla unutulmadığı** doğrulanır.
* Ayrıntılı analiz, ER diyagramı ve şema tanımları için bkz: **[ddd.md — Bölüm 7 (Veri Kalıcılığı Analizi)](./ddd.md#-7-veri-kalıcılığı-ve-the-forgetting-test-analizi)**.

---

## 🛡️ Hafta 07: İş Kuralları, Ara Katmanlar (Middleware), Hata Bekçileri ve Kayıt Tutma

Dersin 7. haftasında sistem güvenliği, veri doğruluğu, izlenebilirlik ve kullanıcı deneyimi için 7 temel görev hayata geçirilmiştir:

### 1. `JobPosting` İş Kuralları ve Doğrulama Sözleşmesi (`ddd.md` Bölüm 9)
* **`title`:** Zorunlu, en az 3, **en fazla 120 karakter** (`CHECK length <= 120`).
* **`company_name`:** Zorunlu, **en fazla 120 karakter**.
* **`location` / `city`:** İsteğe bağlı (varsayılan: `'İstanbul, Türkiye'`).
* **`description`:** İsteğe bağlı.
* **Maaş aralığı kuralı:** Negatif maaş engeli (`>= 0`) ve `salary_min <= salary_max` tutarlılığı.
* **İletişim ve bağlantılar:** RFC 5322 e-posta doğrulaması ve geçerli URL protokolü kısıtı.
* **Geçersiz istekler (Postman):** Kurallara uymayan istekler standart `HTTP 422 Unprocessable Content` veya `HTTP 400 Bad Request` yanıtı döner.

### 2. `LoggerMiddleware` (Terminal ve Dosya Kaydı)
* İstek geldiği anda çalışır ve istek bitince geçen süreyi (`microtime`) hesaplar.
* **Terminal çıktısı:**
  ```text
  time 10.20.39 method:POST route:/user response type : 201 duration :18.4ms
  ```
* **Kalıcı dosyalar:**
  * `logs/requests.log`: Tüm isteklerin IP, metot ve süre dökümü.
  * `logs/error.logs`: HTTP 4xx ve 5xx hatalarının dökümü.

### 3. `NotFoundGuardianMiddleware` (404 Bekçisi)
* Kuru bir 404 yerine hatanın **somut gerekçesini (`reason`)** tespit eder:
  * **Metot uyuşmazlığı:** Yol var fakat HTTP metodu desteklenmiyorsa izin verilen metotları bildirir.
  * **Yazım hatası:** Levenshtein algoritmasıyla en yakın geçerli rotaları önerir.
* API istekleri için yapılandırılmış JSON döner.
* Hata ayrıntısını `logs/error.logs` dosyasına yazar.

### 4. `ServerErrorGuardianMiddleware` (5xx Bekçisi)
* 500'lü tüm sunucu çökmelerini, veritabanı kesintilerini ve ölümcül PHP hatalarını yakalar.
* Sistem sırlarını sızdırmadan güvenli gerekçe (`reason`) ve benzersiz takip numarası (`error_id`, örn: `ERR-A1B2C3D4`) döner.
* Hatanın tüm çağrı yığınını (stack trace) `logs/error.logs` dosyasına kaydeder.
* `GET /api/test-500` rotası üzerinden anında denenebilir.

### 5. Genel 404 Sayfası ve Yönlendirme (Görev 7)
* **Merkezi hata ekranı:** [`views/errors/404.php`](./views/errors/404.php) ve [`ErrorController::notFound()`](./src/Controllers/ErrorController.php) (`GET /404`).
* **Otomatik yönlendirme:** Geçersiz bir web sayfasına girildiğinde sistem kullanıcıyı doğrudan `/404?from=...` sayfasına **yönlendirir**.
* Genel 404 ekranında 6 saniyelik görsel geri sayım çalışır ve kullanıcıyı otomatik olarak **Ana Sayfa'ya (`/`)** yönlendirir.

---

<a id="brand-md"></a>
<a id="design-md"></a>
<a id="brand-design-system"></a>
## 🎨 Marka Kimliği ve Tasarım Sistemi ([brand.md](./brand.md) ve [DESIGN.md](./DESIGN.md))

Dersin ve modern yazılım mühendisliğinin temel ilkelerinden biri olan **görsel sözleşme (visual contract)** uyarınca sistem, harici tasarım bağımlılıkları olmadan yapay zekâ ajanlarının ve geliştiricilerin doğrudan okuyup uygulayabileceği iki resmi şartnameye bağlanmıştır:

1. **[brand.md — Marka Kimliği ve Kurumsal Tasarım Rehberi](./brand.md):**
   * İstanbul Üniversitesi kurumsal kimliği (lacivert `#1e3a8a`, mavi `#2563eb`, akademik altın `#c9a24b`).
   * Yazı tipi hiyerarşisi, düğme, form, kart ve rozet bileşen standartları.
   * Tasarımda yapılması ve kaçınılması gerekenler.
2. **[DESIGN.md — Yapay zekânın okuyabileceği tasarım değişkenleri ve arayüz şartnamesi](./DESIGN.md):**
   * Açık kaynak **[VoltAgent/awesome-design-md](https://github.com/VoltAgent/awesome-design-md)** standardına uygun olarak hazırlanmış teknik şartname.
   * CSS değişkenleri (`--color-primary`, `--radius-md`, `--shadow-sm`), boşluk ölçeği ve farklı ekran boyutlarına uyum (responsive) kuralları.

---

<a id="auth-section"></a>
## 🔐 Kimlik Doğrulama ve Rol Tabanlı Yetkilendirme (RBAC · Hafta 09)

Sistem, **Bcrypt parola özetleme (`password_hash`)**, **PHP oturum yönetimi**, **rol tabanlı erişim kontrolü (`AuthMiddleware`)**, **yönetici paneli (`/admin`)**, **role göre değişen üst menü** ve **kullanıcıya özel çalışma alanları** ile uçtan uca yetkilendirme güvenliği sunar. Tüm iş kuralları ve izin tablosu **[ddd.md Bölüm 8](./ddd.md#-8-veri-bütünlüğü-güvenlik-ve-rol-tabanlı-yetkilendirme-auth--rbac)** ile birebir uyumludur.

### 1. Sistem Rolleri ve Erişim Politikaları
| Rol | Tanım | İlan Açma (`POST /jobs`) | İlana Başvuru | Kullanıcıya Özel Sayfalar | Yönetici Paneli (`/admin`) |
| :--- | :--- | :---: | :---: | :--- | :---: |
| **`guest`** | Giriş yapmamış ziyaretçi | ❌ `401` | ❌ `401` | ❌ `401` (`/login` yönlendirmesi) | ❌ `401` |
| **`student`** | Aktif İÜ öğrencisi | ❌ `403` | ✅ | `/dashboard`, `/my-applications`, `/users/{id}` | ❌ `403` |
| **`alumnus`** | İstanbul Üniversitesi mezunu | ✅ | ✅ *(kendi ilanı hariç)* | `/dashboard`, `/my-jobs`, `/my-applications`, `/users/{id}` | ❌ `403` |
| **`faculty`** | Öğretim üyesi / akademisyen | ✅ | ❌ `403` | `/dashboard`, `/my-jobs`, `/users/{id}` | ❌ `403` |
| **`admin`** | Sistem yöneticisi | ✅ | ❌ `403` | `/dashboard`, `/my-jobs`, tüm profiller | ✅ Tam yetki |

### 2. Kimlik Doğrulama Akışı ve Güvenlik Kuralları
* **Kayıt olma (`GET/POST /register`, `POST /api/auth/register`):**
  * Kayıt formunda yalnızca **`alumnus`** veya **`student`** seçilebilir; dışarıdan değiştirilerek `admin` veya `faculty` rolü gönderilmesi **`403`** ile engellenir *(yetki yükseltme koruması)*.
  * Parolalar en az 6 karakter (en az 1 harf ve 1 rakam) olarak doğrulanır ve `PASSWORD_BCRYPT` ile özetlenerek `users.password_hash` sütununda (`010_add_password_hash_to_users_table.sql`) saklanır. `User::all()`, `User::find()` ve API çıktıları `password_hash` alanını **asla** dışarı vermez.
* **Giriş ve çıkış (`GET/POST /login`, `GET/POST /logout`, `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me`):**
  * `User::authenticate()` ile e-posta + Bcrypt parola doğrulaması yapılır; başarılı girişte `session_regenerate_id(true)` ile oturum sabitleme (session fixation) saldırısı engellenir ve `$_SESSION['user']` başlatılır.
  * Durumu **`suspended`** veya **`pending`** olan hesapların girişi `403` ile durdurulur.
* **Şifremi unuttum ve şifre sıfırlama (`GET/POST /forgot-password`, `GET/POST /reset-password`, `POST /api/auth/forgot-password`, `POST /api/auth/reset-password` · Hafta 12):**
  * Giriş sayfasındaki **"Şifremi unuttum?"** bağlantısıyla başlar; tek kullanımlık, 60 dakika geçerli bağlantı Mailtrap ile e-postalanır. Ayrıntılar: [Şifre Sıfırlama Akışı](#password-reset-flow).

### 3. `AuthMiddleware` Koruma Katmanı ([`src/Middlewares/AuthMiddleware.php`](./src/Middlewares/AuthMiddleware.php))
| Bekçi Metodu | Koruduğu Rotalar / Kurallar | Yetkisiz Durumda Yanıt |
| :--- | :--- | :--- |
| **`requireAuth()`** | Profil ayrıntısı, kişisel panel, API yazma işlemleri | Web: `/login?from=...` · API: `401` |
| **`requireCanPostJob()`** | `POST /jobs`, `POST /api/jobs`, `GET /my-jobs` (`alumnus`, `faculty`, `admin`) | `student` için **`403`** ([`views/errors/403.php`](./views/errors/403.php)) |
| **`requireCanApplyJob()`** | `POST /jobs/{id}/apply`, `POST /api/jobs/{id}/applications` (`student`, `alumnus`) | `faculty`/`admin` veya **kendi ilanına başvuru** için `403` |
| **`requireCanManageJob()`** | `PUT/DELETE /api/jobs/{id}`, `/my-jobs/*`, `GET /api/jobs/{id}/applications` | Yalnızca ilan sahibi veya `admin`; aksi halde `403` |
| **`requireCanEditUser()`** | `GET/POST /users/{id}/edit`, `GET /api/users/{id}/applications` | Sahiplik: `auth.id === target.id` veya `admin`; aksi halde `403` |
| **`requireRole(['admin'])`** | `/admin` ve tüm `/admin/*` rotaları, `/users` `store` / `destroy` | `admin` dışındaki tüm roller için **`403`** |

### 4. Yönetici Paneli (`/admin`) ve Kullanıcıya Özel Sayfalar
* **Yönetici paneli ([`AdminController.php`](./src/Controllers/AdminController.php) ve [`views/admin/index.php`](./views/admin/index.php)):**
  * [`011_assign_admin_role_to_owner.sql`](./database/migrations/011_assign_admin_role_to_owner.sql) migrasyonu ile proje sahibi **Battal Buğra Karataş (`bugrakaratas@alumni.iu.edu.tr`)** hesabına `admin` rolü atanmıştır.
  * `/admin` üzerinden kullanıcı rolleri ve durumları güncellenebilir, rol atanarak yeni kullanıcı oluşturulabilir, iş ilanları ve başvurular denetlenebilir ve `logs/error.logs` kayıtları incelenebilir.
* **Kullanıcıya özel sayfalar ([`DashboardController.php`](./src/Controllers/DashboardController.php)):**
  * **`GET /dashboard`:** Giriş yapan kullanıcının rolüne göre kişisel özetini, kendi başvurularını/ilanlarını ve güncel açık fırsatları listeler.
  * **`GET /my-applications` ve `POST /my-applications/{id}/withdraw`:** `student` ve `alumnus` kullanıcılarının kendi başvurularını takip edip geri çekebildiği sayfa.
  * **`GET /my-jobs` ve `POST /my-jobs/{id}/*`:** `alumnus`, `faculty` ve `admin` kullanıcılarının kendi açtıkları ilanların durumunu (`active`/`closed`/`draft`/`archived`) yönettiği ve gelen başvuruları (`reviewing`/`interview`/`accepted`/`rejected`) değerlendirdiği sayfa.

### 5. Role Göre Değişen Üst Menü ([`AuthMiddleware::getNavigationMenu()`](./src/Middlewares/AuthMiddleware.php) ve [`views/partials/navbar.php`](./views/partials/navbar.php))
Üst menü (`navbar.php`), giriş yapan kullanıcının rolüne göre yalnızca erişebildiği bağlantıları gösterir:
* **`guest`:** Ana Sayfa, Mezunlar, Kariyer & İlanlar, Hakkında + *Giriş Yap / Kayıt Ol*
* **`student`:** Ana Sayfa, Mezunlar, Kariyer & İlanlar, **Panelim (`/dashboard`)**, **Başvurularım (`/my-applications`)**, **Profilim**, Hakkında + *Çıkış Yap*
* **`alumnus`:** Yukarıdakilere ek olarak **İlanlarım (`/my-jobs`)**, **İlan Yayınla (`/jobs?new=1`)**, **Swagger API**
* **`faculty`:** Ana Sayfa, Mezunlar, Kariyer & İlanlar, **Panelim**, **İlanlarım**, **İlan Yayınla**, **Profilim**, **Swagger API**, Hakkında
* **`admin`:** Yukarıdakilere ek olarak **🛡️ Admin Paneli (`/admin`)** ve **⚙️ Migrasyonlar (`/api/migrations`)**

### 6. Hızlı Test Hesapları
**Yalnızca yerel geliştirmede** (`APP_ENV=development`) `/login` sayfasında tek tıkla doldurulabilen demo hesaplar (parola: **`Alumni2026!`**):
| E-Posta | Rol | Yetki Kapsamı |
| :--- | :---: | :--- |
| `elif.kaya@alumni.iu.edu.tr` | `alumnus` | İlan açma (`/jobs?new=1`, `/my-jobs`) ve diğer ilanlara başvurma |
| `ayse.yilmaz@alumni.iu.edu.tr` | `student` | İlanlara başvurma (`/my-applications`), ilan açmaya çalışınca `403` |
| `dr.aydin@iu.edu.tr` | `faculty` | Akademik ilan açma (`/my-jobs`) ve aday yönetimi |

> 🔒 **Canlı sistemde herkese açık demo parolası yoktur (Hafta 13 güvenlik denetimi):** Yukarıdaki parola yalnızca yerelde geçerlidir ve canlıda demo kartları gösterilmez. Canlıdaki demo hesapların parolaları sunucuda rastgele üretilir ve **değerlendirme için ders yürütücüsüne özel olarak iletilir**:
>
> ```bash
> # Coolify → Alumni uygulaması → Terminal (uygulama konteyneri içinde)
> php bin/set-demo-passwords.php
> ```
>
> Komut parolaları yalnızca bir kez ekrana yazar, hiçbir dosyaya kaydetmez ve admin hesabına dokunmaz ([ddd.md Bölüm 9.8](./ddd.md#login-throttle-rules)).
>
> 🔒 **Admin hesabı (`bugrakaratas@alumni.iu.edu.tr`) demo listesinde değildir (Hafta 13):** Canlı sistem herkese açık olduğundan admin parolası şifre sıfırlama akışıyla değiştirilmiştir; demo parolası admin için geçersizdir ve giriş sayfasındaki admin kartı kaldırılmıştır.

---

<a id="layers-and-out-services"></a>
## 🧱 Mimari Katmanlar ve Dış Servisler (Hafta 12)

Mezun Takip Sistemi yalnızca temel MVC ile sınırlı kalmayıp sorumlulukları net biçimde ayıran **5 katmanlı mimari (layered architecture)** ve dış dünyaya bağlanan **dış servisler (out services)** yaklaşımıyla yapılandırılmıştır.

### 1. Uygulama Katmanları

```mermaid
flowchart TD
    Client["Tarayıcı / Postman İstemcisi"] --> Router["1. Yönlendirme ve Ara Katman<br/>(index.php, Core\Router, Auth/Logger/Guardian Middleware'leri)"]
    Router --> Controller["2. Denetleyici Katmanı<br/>(AuthController, JobPostingController, AdminController, Api*Controller'lar)"]
    Controller --> View["3. Sunum / Görünüm Katmanı<br/>(views/*.php, Dinamik Üst Menü, JSON Yanıt)"]
    Controller --> Service["4. Servis Katmanı<br/>(MailtrapService, PasswordResetService, ExchangeRateService)"]
    Service --> Model
    Controller --> Model["5. Model ve Veri Saklama Katmanı<br/>(User, JobPosting, JobApplication, Core\Database)"]
    Service --> OutMail["Dış Servis: Mailtrap.io<br/>(SMTP test kutusu ve HTTP API)"]
    Service --> OutFx["Dış Servis: Frankfurter API<br/>(ECB Döviz Kurları)"]
    Model --> OutDB["Depolama: SQLite ve MySQL 8.0<br/>(Kalıcı Volume)"]
```

| Katman | Dizin / Sınıflar | Temel Sorumluluğu |
| :--- | :--- | :--- |
| **1. Sunum / Görünüm** | `views/**/*.php`, `Core\View`, `Core\Response` | Bootstrap 5 tabanlı HTML sayfalar, `brand.md`/`DESIGN.md` bileşenleri, role göre değişen üst menü (`views/partials/navbar.php`) ve JSON HTTP yanıtları üretir. |
| **2. Yönlendirme ve Ara Katman** | `index.php`, `Core\Router`, `src/Middlewares/*` | Gelen HTTP isteğini yakalar; `LoggerMiddleware` (izleme), `AuthMiddleware` (401/403 yetki), `NotFoundGuardianMiddleware` (404) ve `ServerErrorGuardianMiddleware` (5xx) bekçilerini çalıştırır. |
| **3. Denetleyici** | `src/Controllers/*` | İstek girdilerini alır, yetki ve model doğrulamalarını tetikler, ilgili servisi veya modeli çağırarak uygun HTML/JSON çıktısını döndürür (denetleyiciler ince tutulur). |
| **4. Servis** | `src/Services/*` | Birden fazla modeli ilgilendiren iş akışlarını (`PasswordResetService`: `User` + `PasswordReset` + e-posta) ve **dış servis** bağlantılarını (`MailtrapService`) uygulama çekirdeğinden ayırır. |
| **5. Model ve Veri Saklama** | `src/Models/*`, `Core\Database`, `database/*` | PDO hazır sorgularıyla CRUD, veri doğrulama kuralları (`ddd.md`), tablo ilişkileri (`HasMany`, `BelongsTo`) ve şema migrasyonlarını yönetir. |

### 2. Dış Servisler

Sistemin uygulama kodu dışında iletişim kurduğu veya bağımlı olduğu harici servisler:

| Dış Servis | Türü | Bağlandığı Yer | Görevi ve Kullanım Senaryosu |
| :--- | :--- | :--- | :--- |
| **Mailtrap (`mailtrap.io`)** | Giden e-posta (SMTP test kutusu ve HTTP API) | [`src/Services/MailtrapService.php`](./src/Services/MailtrapService.php) | Yeni kullanıcı kaydında *Hoş Geldiniz*, şifre sıfırlamada *Sıfırlama Bağlantısı* ve *Parola Değişti Bildirimi*, iş başvurusunda *Başvuru Onayı* ve *İlan Sahibi Bildirimi*, admin rol değişikliğinde *Yetki Güncellemesi* ve `/admin` panelinden *Test E-Postası* gönderimi. |
| **Frankfurter API (`api.frankfurter.dev`)** | Döviz kuru REST API'si (Avrupa Merkez Bankası referans kurları, API anahtarı gerektirmez) | [`src/Services/ExchangeRateService.php`](./src/Services/ExchangeRateService.php) | İş ilanlarındaki maaşların TRY / USD / EUR karşılıklarını `/jobs`, `/jobs/{id}` ve `GET /api/jobs*` yanıtlarında gösterme; `GET /api/exchange-rates` ve `GET /api/exchange-rates/convert`. Ayrıntılar: [Döviz Kuru Servisi](#exchange-rate-service). |
| **MySQL 8.0 (`db` servisi) / SQLite** | İlişkisel veritabanı | [`src/Core/Database.php`](./src/Core/Database.php) ve [`docker-compose.yml`](./docker-compose.yml) | Konteyner içinde (`db` servisi) veya yerel diskte (`data/alumni.sqlite`) kalıcı veri saklama. |
| **Bootstrap 5 ve Swagger UI (CDN)** | Harici ön yüz ve API dokümantasyon dosyaları | `views/**/*.php`, [`views/swagger.php`](./views/swagger.php) | Arayüz stilleri (`cdn.jsdelivr.net`) ve OpenAPI 3.0 görselleştirme (`unpkg.com`). |

### 3. Mailtrap Bağlantısı Nasıl Çalışır?
* **Otomatik sürücü seçimi:** `MailtrapService`, `.env` dosyasındaki ayarlara göre üç moddan birini kendisi seçer:
  1. **`mailtrap-sandbox-api` / `mailtrap-live-api`:** `MAILTRAP_API_TOKEN` (+ `MAILTRAP_INBOX_ID`) tanımlıysa PHP cURL ile Mailtrap REST API'sine (`sandbox.api.mailtrap.io` / `send.api.mailtrap.io`) gönderim yapar.
  2. **`mailtrap-smtp`:** `MAIL_USERNAME` ve `MAIL_PASSWORD` tanımlıysa saf PHP ile yazılmış TCP/STARTTLS istemcisiyle doğrudan `sandbox.smtp.mailtrap.io:2525` üzerinden `AUTH LOGIN` ile e-posta gönderir.
  3. **`log-fallback`:** Kimlik bilgileri henüz `.env` içine eklenmemişse uygulamayı çökertmeden e-postaları `logs/mail.log` dosyasına yazar.
* **Yönetim ve test uç noktaları:**
  * Yönetici paneli: `/admin` → **Mailtrap (Out Service)** sekmesi (`POST /admin/mail/test`)
  * REST API (yalnızca admin): `GET /api/mail/status` ve `POST /api/mail/test` ([Swagger](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/swagger))

<a id="password-reset-flow"></a>
### 4. Şifre Sıfırlama Akışı (Servis Katmanı Örneği)

Şifre sıfırlama, servis katmanının neden var olduğunu gösteren tipik bir iş akışıdır: tek bir işlem **iki modeli** (`User`, `PasswordReset`) ve **bir dış servisi** (`MailtrapService`) birlikte kullanır. Bu mantık [`PasswordResetService`](./src/Services/PasswordResetService.php) içinde toplanmıştır; `AuthController` yalnızca isteği alıp yanıtı üretir ve web ile REST API aynı servisi paylaşır.

| Adım | Web Rotası | REST API | Ne Olur? |
| :--- | :--- | :--- | :--- |
| 1. Talep | `GET/POST /forgot-password` | `POST /api/auth/forgot-password` | Kullanıcı aktifse eski token'lar iptal edilir, yeni token üretilir ve `APP_URL/reset-password?token=...` bağlantısı Mailtrap ile gönderilir. Yanıt her durumda aynıdır. |
| 2. Bağlantı | `GET /reset-password?token=...` | — | Token geçerliyse yeni parola formu, değilse *"Bağlantı geçersiz veya süresi dolmuş"* ekranı gösterilir. |
| 3. Yeni Parola | `POST /reset-password` | `POST /api/auth/reset-password` | Parola kuralı doğrulanır, `users.password_hash` güncellenir, token kullanılmış sayılır, *"Parolanız Değiştirildi"* e-postası gönderilir ve `/login?reset=1` sayfasına yönlendirilir. |

**Güvenlik kuralları** ([ddd.md Bölüm 9.6](./ddd.md#password-reset-rules)):
* **Hesap gizliliği:** E-posta kayıtlı olsun ya da olmasın aynı mesaj döner; dışarıdan kimin kayıtlı olduğu öğrenilemez.
* **Token:** 256 bit rastgele; veritabanında yalnızca SHA-256 özeti (`password_resets.token_hash`) saklanır. 60 dakika geçerli ve tek kullanımlıktır; yeni talep eski bağlantıları geçersiz kılar.
* **İstek sınırı:** Aynı hesap için 60 saniyede en fazla 1 e-posta.
* **Bağlantı güvenliği:** Bağlantı, isteğin `Host` başlığından değil `.env` içindeki `APP_URL` değerinden üretilir (Host Header Injection saldırısına karşı).
* **Hesap durumu:** `suspended` hesaplara e-posta gönderilmez ve parolaları değiştirilemez.
* **Veritabanı:** `012_create_password_resets_table.sql`; tablo `PasswordReset::ensureTable()` ile ilk kullanımda otomatik oluşturulur, bekleyen `007` tohum veri migrasyonunu tetiklemez.


<a id="exchange-rate-service"></a>
### 5. Döviz Kuru Servisi (Frankfurter / ECB · Görev 6: İkinci Dış Servis)

İş ilanları maaşı `TRY`, `USD` veya `EUR` olarak kaydedebildiği için farklı para birimindeki ilanları karşılaştırmak zordur. [`ExchangeRateService`](./src/Services/ExchangeRateService.php), [Frankfurter API](https://frankfurter.dev) üzerinden **Avrupa Merkez Bankası (ECB)** referans kurlarını alır ve her maaşın diğer iki para birimindeki yaklaşık karşılığını gösterir.

* **Neden Frankfurter?** Ücretsiz, açık kaynak, **API anahtarı veya hesap gerektirmez**; projeyi indiren herkes ek ayar yapmadan çalıştırabilir. Kaynak resmi ECB verisidir (TRY dahil).
* **Nerede görünür?**
  * `/jobs` ilan kartlarında maaşın altında `≈ $1.020–$1.480 · €940–€1.360` satırı.
  * `/jobs/{id}` ilan ayrıntısında her para birimi ayrı satırda, kur tarihi ve kaynak bilgisiyle.
  * `GET /api/jobs` ve `GET /api/jobs/{id}` yanıtlarında `salary_converted` alanı.
* **REST API ([Swagger](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/swagger) → `ExternalServices`):**
  * `GET /api/exchange-rates` → `{"base":"EUR","date":"...","rates":{"EUR":1,"TRY":...,"USD":...},"source":"live|cache|stale-cache"}`
  * `GET /api/exchange-rates/convert?amount=45000&from=TRY&to=USD` → çevrilmiş tutar, kur ve kur tarihi (geçersiz girdide `422`, servis yoksa `503`).
* **Dayanıklılık:**

  | Durum | Davranış | `source` |
  | :--- | :--- | :--- |
  | Önbellek taze (< 6 saat) | Dış servise gidilmez, `data/cache/exchange_rates.json` kullanılır | `cache` |
  | Önbellek eski | Frankfurter'dan yeni kur alınır ve önbelleğe yazılır (5 sn zaman aşımı) | `live` |
  | Servis çökük, önbellekte kur var | Son bilinen kur kullanılır, ilan ayrıntısında uyarı gösterilir | `stale-cache` |
  | Servis çökük, önbellek boş | Çeviri gösterilmez, sayfa normal çalışır; API `503` döner | `unavailable` |

  Başarısız bir istekten sonra **5 dakika** tekrar denenmez; böylece servis çöktüğünde sayfalar her istekte 5 saniye beklemez. Hiçbir ilanda maaş yoksa dış servise hiç istek atılmaz. Her canlı istek `logs/exchange.log` dosyasına kaydedilir.
* **Ön koşul — migrasyon `008` ve `009`:** Hafta 06'da talimat gereği oluşturulup bekletilen bu iki migrasyon Hafta 12'de uygulandı. Uygulanmadan önce `job_postings` tablosunda maaş ve çalışma ortamı sütunları, `job_applications` tablosunda CV/portfolyo sütunları bulunmadığından ilan yayınlama ve başvuru `500` hatası veriyordu.
* **Veri bütünlüğü:** Veritabanında maaş daima **orijinal para birimiyle** saklanır; çeviri yalnızca gösterim içindir ve kaydedilmez ([ddd.md Bölüm 9.2 - Kural 10](./ddd.md)).
* **Ayarlar (`.env`, isteğe bağlı):** `EXCHANGE_RATE_API_URL` (varsayılan `https://api.frankfurter.dev/v1`) ve `EXCHANGE_RATE_CACHE_TTL` (varsayılan `21600` saniye).

---

<a id="deployment-section"></a>
## 🚀 Canlıya Alma (Deploy) ve CI/CD · Hafta 13

Sistem, **DigitalOcean** üzerindeki bir sanal sunucuya (Droplet) kurulan **Coolify** paneli ile canlıya alınmıştır. GitHub'daki `main` dalına yapılan her `git push`, Coolify tarafından otomatik olarak algılanır; uygulama yeniden derlenir ve birkaç dakika içinde canlıda görünür (**sürekli dağıtım / Continuous Deployment**).

👉 **Canlı adres:** [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io)

### 1. Neden Bu Yol? (Hocanın İki Seçeneği)
| Seçenek | Değerlendirme | Karar |
| :--- | :--- | :--- |
| **Render.com (ücretsiz) + TiDB Cloud** | Ücretsiz; ancak ücretsiz planda kalıcı disk yok, bu yüzden veritabanı harici bir MySQL servisine (TiDB) taşınmalı. Uygulama bir süre ziyaret almazsa uyku moduna geçer. | ❌ |
| **DigitalOcean / Hetzner + Coolify (ücretli)** | `docker compose`/Dockerfile ile birebir aynı ortam, kalıcı disk ile SQLite verisi korunur ("Unutma Testi" canlıda da geçer), GitHub App ile her push'ta otomatik deploy. | ✅ |

### 2. Altyapı
| Bileşen | Seçim |
| :--- | :--- |
| **Sunucu** | DigitalOcean Droplet · Basic / Regular · 1 vCPU · 1 GB RAM · 25 GB SSD · Londra (LON1) · Ubuntu 24.04 LTS |
| **Bellek desteği** | 2 GB takas (swap) dosyası (Coolify'ın 2 GB önerisi, 1 GB RAM + swap ile karşılandı) |
| **Erişim** | Yalnızca SSH anahtarı (ed25519), parola ile giriş yok |
| **Deploy paneli** | Coolify v4 (sunucunun kendisinde, "This machine"), Traefik ters vekil sunucu (reverse proxy) |
| **Kaynak** | GitHub App (`alumni-coolify`) · yalnızca `tegmenbugo/alumni` reposuna okuma izni · webhook ile otomatik deploy |
| **Derleme** | `Dockerfile` (PHP 8.3 + Apache), port `80` |
| **Kalıcı veri** | Docker volume → `/var/www/html/data` (`alumni.sqlite`) |
| **Alan adı ve HTTPS** | Coolify'ın ürettiği ücretsiz `*.sslip.io` adresi (IP tabanlı). Alan adı `https://` olarak tanımlanınca Coolify (Traefik) **Let's Encrypt** sertifikasını kendisi alır ve yeniler; `http://` istekleri `https://`'e yönlendirilir. `APP_URL` de `https://` adresiyle güncellenmiştir. |

```mermaid
flowchart LR
    Dev["👨‍💻 Geliştirici<br/>git push origin main"] --> GH["GitHub<br/>tegmenbugo/alumni"]
    GH -- "Webhook (GitHub App)" --> Coolify["Coolify<br/>(DigitalOcean Droplet)"]
    Coolify -- "git clone + docker build (Dockerfile)" --> App["Alumni Konteyneri<br/>PHP 8.3 + Apache"]
    App --- Vol[("Volume: /var/www/html/data<br/>alumni.sqlite")]
    User["🌍 Ziyaretçi"] --> Proxy["Traefik Proxy<br/>*.sslip.io"] --> App
    App --> Mail["Mailtrap API"]
    App --> Fx["Frankfurter API (ECB)"]
```

### 3. Deploy Adımları (Tekrar Edilebilir Kurulum)
1. **SSH anahtarı** (yerel makine): `ssh-keygen -t ed25519 -C "alumni-digitalocean"` → açık anahtar Droplet oluşturulurken eklenir.
2. **Droplet:** Ubuntu 24.04, Basic/Regular 1 GB, SSH anahtarıyla kimlik doğrulama.
3. **Takas alanı (swap)** (sunucuda):
   ```bash
   fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile && echo '/swapfile none swap sw 0 0' >> /etc/fstab
   ```
4. **Coolify kurulumu** (sunucuda): `curl -fsSL https://cdn.coollabs.io/coolify/install.sh | sudo bash` → `http://SUNUCU_IP:8000` üzerinden yönetici hesabı.
5. **Coolify → Sources → GitHub App** oluşturulup yalnızca bu repoya kurulur.
6. **Project → production → New Resource → Git Repository (with GitHub App)** → repo `tegmenbugo/alumni`, dal `main`, **Build Pack: Dockerfile**, port `80`.
7. **Persistent Storage:** volume → `/var/www/html/data`.
8. **Environment Variables** (gizli değerler yalnızca Coolify panelinde tutulur, Git'e girmez):

   | Değişken | Değer / Açıklama |
   | :--- | :--- |
   | `RUN_MIGRATIONS` | `true` → konteyner açılırken `php migrate.php` çalışır |
   | `APP_ENV` / `APP_DEBUG` | `production` / `false` (hata ayrıntıları ziyaretçiye gösterilmez) |
   | `APP_URL` | Canlı adres (şifre sıfırlama ve e-posta bağlantıları için) |
   | `DB_CONNECTION` / `DB_DATABASE` | `sqlite` / `/var/www/html/data/alumni.sqlite` |
   | `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | Gönderici bilgileri |
   | `MAILTRAP_API_TOKEN` / `MAILTRAP_INBOX_ID` | 🔒 Gizli — yalnızca Coolify'da |
9. **Deploy** → ilk kurulumda boş veritabanına 12 migrasyon sırayla uygulanır.

### 4. CI/CD: Push → Canlı
```text
git push origin main  →  GitHub webhook  →  Coolify yeni commit'i çeker  →  docker build  →  kesintisiz güncelleme  →  canlı
```
* **Doğrulama:** Ana sayfa alt bilgisine eklenen "🚀 Canlı sürüm · DigitalOcean + Coolify · GitHub'a her push'ta otomatik deploy" satırı (`2d1bd64`) yalnızca `git push` ile, Coolify'a dokunulmadan canlıya çıktı (push 11:05:01 → canlıda 11:05:57, yaklaşık **1 dakika**; Docker katman önbelleği sayesinde ilk deploy'dan hızlı).
* Coolify **kesintisiz güncelleme (rolling update)** yapar: yeni konteyner ayağa kalkmadan eskisi kapatılmaz; veritabanı volume'da olduğu için deploy'lar veriyi silmez.

#### CI (GitHub Actions) · Sağlık Kontrolü · Yedekleme
```text
git push ─┬─▶ GitHub Actions (CI): php -l + çeviri denetimi  →  Docker imajı (APP_ENV=production, boş DB)  →  540+ uçtan uca test
          └─▶ Coolify (CD): deploy öncesi DB yedeği → migrasyonlar → HEALTHCHECK "healthy" → trafiğe alınır
```
* **CI** ([`.github/workflows/ci.yml`](./.github/workflows/ci.yml)): Her push ve pull request'te tüm PHP dosyaları `php -l` ile denetlenir, ardından [`tests/e2e/run.sh`](./tests/e2e/run.sh) Docker imajını canlıyla aynı ayarlarla başlatıp şu testleri çalıştırır:
  * `security.sh` (58): yetki kontrolleri, demo parolaları, kaba kuvvet (brute-force) kilidi, CSRF, çerez ve güvenlik başlıkları
  * `ux.sh` (109): başvuru kuralları (mükerrer `409`, geri çekip yeniden gönderme), aday listesi gizliliği, taslak ilanlar, ana sayfa, filtreler, role göre menü, görsel tutarlılık
  * `profile.sh` (32): rehber filtreleri ve sıralama, profil alanlarının doğrulanması (LinkedIn/GitHub alan adı, biyografi sınırı, başkasına ait e-posta), profil sayfası, yetkisiz düzenleme/silme düğmelerinin gizlenmesi
  * `i18n.sh` (35): Türkçe varsayılan, TR/EN geçişi ve çerez, parametrelerin korunması, İngilizce sayfalar ve hata/doğrulama mesajları, çerezsiz API'nin Türkçe kalması
  * `ops.sh` (33): sağlık kontrolü, yedek alma/indirme, yedeklerin web'den erişilemezliği, admin menüsü, admin'in kendi hesabını silememesi, saat dilimi, veritabanına ulaşılamadığında doğru hata
  * `flows.sh` (84): ilan düzenleme/silme, başvuru geri çekme, sayfalama, hesap ayarları, e-posta doğrulama
  * `mentors.sh` (33): mentorluk: kimin mentor olabileceği (öğrenci olamaz), konu kuralları (en az 1, en fazla 5), profil rozeti, rehber ve API filtreleri, pasif hesapların listelenmemesi
  * `messages.sh` (30): site içi mesajlaşma: gönderme, okunmamış rozeti, başkasının konuşmasının açılamaması, HTML kaçışı, pasif hesaplar, hesap silinince mesajların silinmesi, spam sınırı (`429`)
  * `events.sh` (77): etkinlikler: oluşturma yetkisi, katılım ve kontenjan, katılımcı listesinin gizliliği, takvim dosyası (.ics), iptal ve silme
  * `announcements.sh` (55): duyurular: yayınlama yetkisi, sabitleme, kategori filtresi, arama ve sayfalama

  GitHub Actions'ta başarısız her test, adı ve beklenen/gelen değerle birlikte çalışmanın özetine ve bildirim e-postasına not (annotation) olarak yazılır.

  Aynı komut yerelde de çalışır: `bash tests/e2e/run.sh`.
* **Sağlık kontrolü (healthcheck):** `GET /api/health` yalnızca "çalışıyorum" demekle kalmaz; veritabanına `SELECT 1` gönderir ve `data/` klasörünün yazılabilir olduğunu kontrol eder, sorun varsa `503` döner. Dockerfile'daki `HEALTHCHECK` her 30 saniyede bir bunu çağırır. Coolify yeni sürümü ancak *healthy* olduğunda trafiğe alır: deploy sırasındaki kısa `502`'ler biter ve bozuk bir sürüm canlıya çıkmaz.
* **Yedekleme** ([`BackupService`](./src/Services/BackupService.php)): Bütün veri tek bir SQLite dosyasında olduğu için `VACUUM INTO` ile çalışan sistemden tutarlı kopyalar alınır (`data/backups/`):
  * **`pre-deploy` (deploy öncesi):** Her deploy'da migrasyonlardan önce otomatik alınır (son 7 saklanır).
  * **`daily` (günlük):** Coolify zamanlanmış görevi (Scheduled Task) ile her gün `php bin/backup-db.php daily` çalışır (son 14 saklanır).
  * **`manual` (elle):** Yönetici paneli → **Yedekler** sekmesinden alınır (son 10 saklanır). Yedek buradan indirilip sunucu dışında saklanabilir.
  * Yedekler web'den erişilemez; indirme yalnızca admin oturumuyla yapılır.

### 5. Canlıya Hazırlık İçin Yapılan Düzeltmeler (`e4ac804`)
Temiz bir Docker imajı boş veritabanıyla yerelde denenerek bulunan ve düzeltilen sorunlar:

| Sorun | Belirti | Çözüm |
| :--- | :--- | :--- |
| `.htaccess` içindeki `RewriteBase /Alumni/` | Docker'da `/` dışındaki tüm sayfalar `500` (Apache AH00124 sonsuz yönlendirme) | `RewriteBase` kaldırıldı; uygulama hem kök adreste hem `/Alumni/` alt klasöründe çalışır |
| Migrasyonlar otomatik çalışmıyordu | Boş sunucuda tablolar yok | [`docker/entrypoint.sh`](./docker/entrypoint.sh): `RUN_MIGRATIONS=true` ise `php migrate.php`, ardından `data/` ve `logs/` izinleri ve Apache |
| SQL yorumundaki `;` | Migrasyon motoru yorumu SQL sanıyordu (`008`, `012`) | [`Migration.php`](./src/Core/Migration.php) `--` yorum satırlarını bölmeden önce temizler |
| `ADD COLUMN ... DEFAULT CURRENT_TIMESTAMP` | SQLite dolu tabloya bu sütunu eklemiyor (`008`/`009`, sıfırdan kurulumda `007` tohum verisinden sonra) | Varsayılan değer kaldırıldı |
| `.env` ve veritabanı imaja kopyalanabilirdi | Gizli bilgi sızıntısı riski | [`.dockerignore`](./.dockerignore) |

### 6. Güvenlik ve Maliyet
* Gizli bilgiler (`.env`, Mailtrap token'ı) Git'te değil, yalnızca Coolify ortam değişkenlerinde.
* Demo hesaplardan admin hesabının parolası canlıya çıktıktan hemen sonra şifre sıfırlama akışıyla (Mailtrap) değiştirildi; herkese açık demo parolası admin için geçersiz.
* Sunucuya yalnızca SSH anahtarıyla girilir.
* **Canlı ortam güvenlik denetimi** (ddd.md Bölüm 9.7–9.8):
  * `/api/users` ve `/api/applications` uçlarına yetki kontrolleri eklendi. Önceden giriş yapmadan kullanıcı silinebiliyor ve değiştirilebiliyordu. Artık yazma işlemleri yalnızca hesabın sahibi veya admin tarafından yapılabilir, ziyaretçilere e-posta adresleri gösterilmez.
  * Herkese açık demo parolaları (`Alumni2026!`, `Secret123`) canlıda hiçbir hesapta geçerli değil. Eski kod bu parolayı ilk girişte hesaba kalıcı olarak kaydettiği için bazı hesaplar bununla açılabiliyordu. Demo kartları yalnızca yerelde görünür.
  * **Kaba kuvvet (brute-force) koruması:** Bir e-posta için 15 dakikada 5 hatalı denemeden sonra giriş 15 dakika kilitlenir (`429`).
  * **CSRF koruması:** Tüm formlar gizli bir doğrulama kodu (token) taşır; API'ye başka sitelerden yapılan tarayıcı istekleri reddedilir.
  * Oturum çerezi `HttpOnly`, `SameSite=Lax` ve HTTPS'te `Secure`; `nosniff`, `X-Frame-Options` ve HSTS güvenlik başlıkları eklendi.
  * **Dosya erişimi izin listesine alındı:** Önceden canlı veritabanı dosyası (`/data/alumni.sqlite`), kayıt dosyaları ve `.example.env` indirilebiliyor, `migrate.php` ve `seed.php` web'den çalıştırılabiliyordu. Artık yalnızca `/assets` ve site simgesi doğrudan sunuluyor; betikler yalnızca komut satırından çalışıyor.
  * Docker'da `APP_ENV=production` ve boş veritabanıyla 49 adımlık uçtan uca güvenlik testiyle doğrulandı.
* **Kullanıcı deneyimi iyileştirmeleri (dış geri bildirim):**
  * Başvurulan ilanda form yerine **"Bu ilana başvurdunuz · Durum"** kartı gösteriliyor. Mükerrer başvuru artık `500` değil, web'de bilgi mesajı, API'de `409` döndürüyor. Geri çekilen başvuru yeniden gönderilebiliyor ve CV/portfolyo bağlantıları artık kaydediliyor.
  * İlan ayrıntısındaki aday listesi yalnızca ilan sahibine ve admin'e görünüyor (önceden herkese açıktı). Taslak ilanlar ziyaretçilerden gizlendi.
  * Mobilde ilan başlığının altında **"Başvuruya Git / Başvuru Durumum"** kısayolu var.
  * Tüm formlarda **çift tıklama koruması** var: düğme "İşleniyor..." durumuna geçiyor.
  * Ana sayfada giriş yapan kullanıcıya rolüne göre düğmeler (*Panelime Git*, *Yeni İlan Yayınla*) ve **son eklenen 3 ilan** gösteriliyor.
  * İlanlarda tek tıkla **hızlı filtre etiketleri** var (Staj, Tam Zamanlı, Uzaktan...).
  * Tüm sayfalarda **ortak alt bilgi (footer)** kullanılıyor (`views/partials/footer.php`).
  * **Üst menü sadeleştirildi:** Admin hesabında 11 öğe iki satıra taşıyordu. Artık tek satırda ana sayfalar (Ana Sayfa, Mezunlar, Kariyer & İlanlar, Hakkında), admin için **Yönetim** açılır menüsü (Admin Paneli, Migrasyonlar, Swagger), **İlan Yayınla** düğmesi ve **kullanıcı menüsü** (Panelim, Profilim, İlanlarım, Başvurularım, Çıkış) var. Dar ekranlarda yalnızca simgeler gösteriliyor; mobilde menüler satır olarak açılıyor.
  * **Görsel kimlik tazelendi:** Ana sayfanın açılış bölümü (hero) Beyazıt Kapısı fotoğrafıyla yeniden tasarlandı (metin solda, koyu geçiş, altın vurgulu başlık ve düğme). Başlıklarda serifli **Fraunces**, gövdede **Inter** kullanılıyor; palete akademik altın (`#c9a24b`) eklendi. Ana sayfa metinleri kullanıcıya göre yeniden yazıldı (teknik kartların yerine "Profiller & Mentorluk", "Farklı Şirket" istatistiği). Ayrıntılar: [brand.md](./brand.md).
  * **İlan ve başvuru akışı (ikinci geri bildirim turu):** İlan sahibi ilanını web'den düzenleyip silebiliyor (`/my-jobs/{id}/edit`), yeni ilan formunda son başvuru tarihi seçilebiliyor, ilan kartının tamamı tıklanabiliyor ve başvuru ilan ayrıntısından geri çekilebiliyor. Durumlar her yerde okunur etiketlerle ("Başvuru Alındı", "Yayında") gösteriliyor; silme ve geri çekme işlemleri sitenin kendi onay penceresiyle soruluyor, başarı bildirimleri 5 saniye sonra kapanıyor.
  * **Listeler ve profiller:** `/jobs`, `/users` ve admin sekmelerinde sayfalama; `/jobs`'ta sonuç sayacı ve "Tümünü Temizle"; admin'de kullanıcı/ilan araması ve rol/durum filtresi; tablolar mobilde kart görünümüne geçiyor. Mezun profilinde yetenek rozetleri ve mezunun yayındaki ilanları; kayıt formunda canlı parola kuralları; panelde eksik profil hatırlatması.
  * **Şirket logoları:** İlan kartlarında, ana sayfa vitrininde, ilan ayrıntısında, mezun rehberinde, profilde ve panellerde, veride geçen şirketlerin gerçek logoları gösteriliyor (McKinsey & Company, QNB Finansbank, Trendyol, Hepsiburada, İstanbul Üniversitesi, Akadal Technology, Microsoft, Türkiye İş Bankası, Tümosan, Trakya Birlik, Fiskobirlik, BMO, Chobani). Microsoft (Dublin), İş Bankası (Kartal Dragos Şubesi) ve Tümosan (Konya) logolu örnek ilanlar migrasyon 016 ile eklendi; bunlar şirketlerin gerçek ilanları değildir, adlarında "(Demo)" eki ve açıklamalarında tanıtım notu bulunur. Aylık maaşlar migrasyon 017 ile eklendi (5.200 EUR, 110.000 TRY, 53.450 TRY). Logosu olmayan şirketler baş harf monogramıyla görünüyor. Logo duvarı yok; alt bilgide logoların ilgili şirketlere ait olduğu belirtiliyor.
  * **Site içi mesajlaşma:** Başkasının profilinde "Mesaj Gönder" düğmesi, `/messages` gelen kutusu (en yeni konuşma üstte, okunmamışlar vurgulu) ve sohbet balonlu konuşma sayfası (Ctrl/⌘ + Enter ile gönderme, "Gönderildi / Okundu" bilgisi). Okunmamış mesaj sayısı üst menüdeki simgede ve mobilde ☰ düğmesinde görünüyor. Mesajlar e-postayla değil site içinde iletiliyor (canlı e-posta test kutusuna gidiyor); kullanıcı başına 10 dakikada 20 mesaj sınırı var, hesap silinince mesajları da siliniyor. Kurallar: [ddd.md Bölüm 9.14](./ddd.md#messaging-rules).
  * **Mentorluk:** Mezun ve akademisyenler profil düzenleme ekranından "Öğrencilere mentorluk yapabilirim" seçeneğini açıp en fazla 5 konu seçebiliyor (CV ve başvuru, mülakat hazırlığı, staj bulma, finans ve bankacılık ...). Profilde altın renkli "Mentor" rozeti ve konular, başkasının profilinde "Mentorluk iste" (mesaj) düğmesi görünüyor. Mezun rehberinde "Sadece mentorlar" ve konu filtresi var (`/users?mentor=1`, `/users?topic=cv`, API'de de aynı). Ana sayfa kartı mentor sayısını gösteriyor. Kurallar: [ddd.md Bölüm 9.15](./ddd.md#mentor-rules).
  * **Öğrenci / Mezun etiketi mezuniyet yılından:** Mezuniyet yılı 2026 veya öncesi olan öğrenci hesapları "Mezun", gelecek bir yıl yazan mezun hesapları "Öğrenci" olarak düzeltildi. Kural kayıtta, profil ve admin güncellemelerinde uygulanıyor; yeni yıla girildiğinde öğrenciler kendiliğinden mezuna dönüyor ([ddd.md Bölüm 9.16](./ddd.md#graduation-role-rules)). İngilizce arayüzde Türkçe karakterli il ve ilçe adları karaktersiz yazılıyor (Eskisehir, Kadikoy, Besiktas).
  * **Etkinlikler:** Üst menüdeki "Topluluk" menüsünde "Etkinlikler" sayfası (`/events`): mezun buluşması, kariyer günü, seminer ve atölyeler lacivert tarih karolu kartlarla, yaklaşan ve geçmiş olarak listeleniyor; türe göre filtre ve giriş yapanlar için "Katılacaklarım". Etkinlik sayfasında "Katılacağım" düğmesi, kontenjan çubuğu, katılımcılar (yalnızca giriş yapanlara), çevrim içi bağlantı (yalnızca katılımcılara) ve "Takvime ekle (.ics)". Etkinliği akademisyen ve admin oluşturuyor, düzenliyor, iptal ediyor veya siliyor. Ana sayfada en yakın 3 etkinlik gösteriliyor. Migrasyon 024 kurgusal demo akademisyen adına 5 örnek etkinlik ekliyor ([ddd.md Bölüm 9.17](./ddd.md#event-rules)).
  * **Duyurular:** "Topluluk" menüsünde "Duyurular" sayfası (`/announcements`): burs, kariyer, akademik ve genel duyurular; sabitlenen duyurular altın çizgiyle en üstte. Kategori filtresi, arama ve sayfalama; duyuru sayfasında yazan, tarih ve isteğe bağlı "Ayrıntılar" bağlantısı. Akademisyen ve admin yayınlıyor, düzenliyor, sabitliyor veya siliyor. Ana sayfada "Mezun Ağından Haberler" bölümü son 3 duyuruyu gösteriyor. Migrasyon 025 kurgusal demo akademisyen adına 4 örnek duyuru ekliyor ([ddd.md Bölüm 9.19](./ddd.md#announcement-rules)).
  * **Geri bildirim turu (tasarım ve güven):** 403/404 sayfaları üst menü, alt bilgi ve lacivert-altın başlıkla sitenin diline uyarlandı (404'teki "Durdur" artık otomatik yönlendirmeyi gerçekten durduruyor). İlan, etkinlik, duyuru ve profil sayfalarında gezinme yolu (breadcrumb; arama motorları için yapılandırılmış veriyle). Telefonda "Ana Ekrana Ekle" için PWA bildirimi (manifest) ve kapı simgeli ikonlar. Yazdırma / PDF görünümü (menü, düğmeler ve alt bilgi gizlenir). Alt bilgide GitHub Issues'a "Hata Bildir / Öneri" bağlantısı. Hakkında sayfasında altyapı ve güvenlik kartları. Ana sayfaya şirket logo şeridi bilinçli olarak eklenmedi: demo ilanlardaki gerçek şirket logoları bir iş birliği varmış gibi görünürdü (bkz. [brand.md](./brand.md)).
  * **İlk izlenim:** Ana sayfada menü açılış fotoğrafının üzerinde saydam başlıyor ve kaydırınca beyaza dönüyor. Fotoğraflar yavaşça yakınlaşıyor (Ken Burns etkisi), açılış yazıları ilk açılışta sırayla beliriyor. Lacivert bir bantta gerçek mentorların kartları ("Deneyimini paylaşan mezunlarla tanışın") gösteriliyor. "Neler sunuyoruz" bölümündeki simgeli üç kart, altın çerçeveli kampüs fotoğrafı ve numaralı satırlardan oluşan editoryal bir düzene çevrildi. İstatistik şeridindeki sayılar yeniden sıfırdan sayarak artıyor (şerit yeniden tasarlandığından beri çalışmıyordu).
  * **Açılış fotoğrafları:** Ana sayfanın açılış bölümünde altı kampüs fotoğrafı (Beyazıt Kapısı, Rektörlük, kampüsten Süleymaniye, altın harfli İstanbul Üniversitesi cephesi, Süleymaniye ve Haliç, gece Beyazıt Kulesi) 4 saniyede bir yumuşak geçişle değişiyor; mobilde küçük sürümler yükleniyor, hareket azaltma tercihinde tek fotoğraf gösteriliyor.
  * Sitenin tamamında emojiler yerine **Bootstrap Icons** kullanılıyor: üst menü, alt bilgi, sayfa başlıkları, kartlar, düğmeler ve formlar. İkon konulamayan yerlerden (`<option>`, placeholder) emojiler kaldırıldı, "Kaydediliyor..." gibi bekleme metinleri dönen simgeye çevrildi. Rol ve başvuru durumu rozetleri sade metin. Her işletim sisteminde aynı görünüyor.
  * "Yeni Mezun Kaydı" düğmesi yalnızca admin'e gösteriliyor (önceden herkese görünüyordu, form ise yalnızca admin için çalışıyordu).
* **Türkçe / İngilizce arayüz (dış geri bildirim 7):**
  * Üst menüdeki **🇹🇷 / 🇬🇧 bayrak seçicisi** (SVG; her cihazda aynı görünür) ile tüm arayüz İngilizceye geçiyor: 18 sayfa, üst menü ve alt bilgi, rozetler, filtreler, bildirimler, form doğrulama hataları ve 403/404 sayfaları. Seçim bir yıl boyunca çerezde hatırlanıyor; hiçbir sayfa adresi değişmedi (`?lang=en` yalnızca geçiş için kullanılıyor, ardından adres temizleniyor).
  * **Türkçe hiç değişmedi:** Çeviri anahtarı Türkçe metnin kendisi (`__('Mezun Rehberi')`). Dil Türkçeyken metin olduğu gibi döner; çevirisi olmayan bir metin İngilizcede Türkçe görünür, sayfa asla bozulmaz. Geliştirme sırasında 83 Türkçe sayfanın HTML çıktısı (5 rol) değişiklik öncesiyle **bayt bayt karşılaştırıldı: fark yok.**
  * **Mobilde** bayraklar menüyü açmaya gerek kalmadan üst çubukta, ☰ düğmesinin yanında görünüyor (320 px'e kadar tek satır).
  * **İki dilli ilanlar:** İlan yayınlarken isteğe bağlı "İngilizce sürüm" alanları (başlık, iş tanımı, nitelikler) doldurulabiliyor (migrasyon `015`). İngilizce arayüzde bu metinler, boşsa orijinal metin gösteriliyor. Demo ilanların İngilizce metinleri hazır. İlan konumlarındaki yer adları da çevriliyor ("Berlin, Almanya" → "Berlin, Germany").
  * Varsayılan dil Türkçe; tarayıcı dili otomatik algılanmıyor. Kullanıcı içeriği (ilan metinleri, biyografiler) ve veritabanı değerleri yazıldığı dilde kalıyor; "Tam Zamanlı", "Hibrit" gibi sabit değerler ise gösterimde çevriliyor.
  * API JSON yanıtları ve e-postalar Türkçe. Ortak doğrulama mesajları, tarayıcıda dil çerezi varsa İngilizce dönüyor.
  * Altyapı: [`App\Core\Lang`](./src/Core/Lang.php), `__()` / `__js()` ([`src/Core/helpers.php`](./src/Core/helpers.php)), sözlük [`lang/en.php`](./lang/en.php). [`tests/i18n/check.php`](./tests/i18n/check.php) CI'da çalışıyor: kodda işaretlenip sözlükte karşılığı olmayan bir metin kalırsa derleme başarısız oluyor.
* **Mezun profilleri ve rehber (dış geri bildirim 4):**
  * Veritabanında 2. haftadan beri duran `profiles` tablosu arayüze bağlandı. Kullanıcılar profil düzenleme ekranından **kısa biyografi, şehir, LinkedIn ve GitHub** bilgilerini ekleyebiliyor. Profil sayfasında "Hakkında" bölümü ve LinkedIn/GitHub düğmeleri görünüyor; profili boş olan kullanıcıya "Profili Tamamla" çağrısı çıkıyor.
  * Mezun rehberine **rol** (Mezunlar / Öğrenciler / Akademisyenler), **mezuniyet yılı** ve **bölüm** filtreleri eklendi; seçim değişince filtre hemen uygulanıyor. Daha önce görünüp çalışmayan **sıralama** (en yeni, isim A–Z, mezuniyet yılı) artık çalışıyor. Aynı filtreler `GET /api/users?role=&year=&department=&sort=` ile API'de de kullanılabiliyor.
  * Bağlantılar doğrulanıyor: LinkedIn alanına yalnızca `linkedin.com`, GitHub alanına yalnızca `github.com` adresi girilebiliyor.
  * Profilde e-postayı başka birinin adresiyle değiştirmek artık `500` yerine anlaşılır bir hata veriyor. Düzenle ve sil düğmeleri yalnızca yetkisi olana görünüyor; admin kendi hesabını silemiyor.
* **Canlıya özel kısıtlamalar** (`APP_ENV=production`): ana sayfadaki *Geliştirici ve Mimari Kontrol Paneli* yalnızca admin'e görünür; `/api/test-500` ve `/api/migrations` ziyaretçiye `401` döner (ddd.md Bölüm 8.3). Yerel geliştirmede hepsi açıktır.
* **Gerçek veriler:** Ana sayfa istatistikleri (kullanıcı sayısı, aktif ilan sayısı, mezuniyet yılı aralığı) sabit metin yerine veritabanından okunur. Canlı tanıtım için `013_seed_demo_job_postings.sql` ile 4 örnek ilan (kurgusal şirketler, TRY / USD / EUR maaşlı) eklenir.
* **Maliyet:** Droplet aylık ~6 $, DigitalOcean'ın 5 $ başlangıç kredisiyle karşılanır. Dönem sonunda Droplet **silinir** (kapatmak ücretlendirmeyi durdurmaz).

---

## 🗓️ Dönem Yol Haritası (14 Hafta)

* [x] **Hafta 01:** Projenin başlatılması ve temeller; repo kurulumu, teknoloji seçimi ve gerekçesi.
* [x] **Hafta 02:** Rotalar, yani sistemin kapıları (GET uç noktaları: `/Alumni`, `/hello`, `/hello/{name}`, `/sum/{n1}/{n2}`, `/about`, `/`).
* [x] **Hafta 03:** HTTP metotları ve `/api/users` üzerinde CRUD (GET, POST, PUT, PATCH, DELETE) + `/api/swagger` adresinde Swagger arayüzü.
* [x] **Hafta 04:** MVC mimarisi (ayrık giriş noktası, `Router`, denetleyiciler [`UserController` ve `ApiUserController`], PDO tabanlı `User` modeli, görünümler ve güncel Swagger).
* [x] **Hafta 05:** Veritabanı: Veri Tasarım Dokümanı (`ddd.md`), Docker Compose veritabanı servisi (`db`), ortam değişkenleri (`.env` ve `.example.env`), migrasyon motoru (`migrate.php`) ve "Unutma Testi"nin geçilmesi.
* [x] **Hafta 06:** Veritabanı bağlantısı ve çoklu tablo ilişkileri: `ddd.md`'de `job_postings` tablosunun güncellenmesi, bekletilen `008_update_job_postings_table.sql` migrasyonu ve `User` ile ilişkili `JobPosting` ve `JobApplication` modelleri.
* [x] **Hafta 07:** İş kuralları, doğrulama sözleşmesi, `LoggerMiddleware`, 404 ve 5xx bekçileri, kalıcı hata kaydı (`logs/error.logs`), genel 404 sayfası ve geçersiz istek yönlendirmesi.
* [x] **Hafta 08:** Geçici dalda çalışma (`git checkout -b feature/homepage-design` ve `main`'e dönüş), yeni ana sayfa, marka rehberi ([brand.md](./brand.md)) ve VoltAgent standardında tasarım şartnamesi ([DESIGN.md](./DESIGN.md)).
* [x] **Hafta 09:** Yetkilendirme, kayıt, giriş/çıkış, `AuthMiddleware`, yönetici paneli, role göre menü ve kullanıcıya özel sayfalar: rol tablosu (`ddd.md` Bölüm 8), Bcrypt `password_hash`, `AuthController` (`/register`, `/login`, `/logout`, `/api/auth/*`), `AuthMiddleware` (oturum, rol, ilan/başvuru ve sahiplik bekçileri), `AdminController` (`/admin` ve proje sahibine `admin` rolü), `DashboardController` (`/dashboard`, `/my-jobs`, `/my-applications`), role göre üst menü (`views/partials/navbar.php`), `views/errors/403.php`, `010`–`011` migrasyonları ve README'deki [yetkilendirme bölümü](#auth-section).
* [x] **Hafta 10:** Görünümler ve ön yüz: *Hafta 08 ve 09'da yapıldı.* Yeni ana sayfa ve tüm sayfaların [brand.md](./brand.md) ve [DESIGN.md](./DESIGN.md)'ye göre yeniden tasarımı (Hafta 08), role göre üst menü ve kullanıcıya özel `/dashboard`, `/my-jobs`, `/my-applications` sayfaları (Hafta 09).
* [x] **Hafta 11:** Kimlik doğrulama ve yetkilendirme: *Hafta 09'da yapıldı.* Kayıt, giriş/çıkış, Bcrypt parolalar, `AuthMiddleware` rol ve sahiplik bekçileri, yönetici paneli ve `ddd.md` Bölüm 8 yetki tablosu.
* [x] **Hafta 12:** Servis katmanı ve dış servisler: README'ye **katmanlar** ve **dış servisler** bölümü eklendi; [`MailtrapService`](./src/Services/MailtrapService.php) yazıldı (saf PHP SMTP + test kutusu API'si + kayıt dosyasına yedek); hoş geldin, başvuru, rol değişikliği ve admin test e-postaları (`/admin#mail-tab`, `/api/mail/status`, `/api/mail/test`); [`PasswordResetService`](./src/Services/PasswordResetService.php) ile **şifre sıfırlama** (`/forgot-password`, `/reset-password`, `/api/auth/forgot-password`, `/api/auth/reset-password`, `password_resets` tablosu, migrasyon `012`); ikinci dış servis olarak [`ExchangeRateService`](./src/Services/ExchangeRateService.php) ile **Frankfurter (ECB) döviz kurları** ve maaş çevirisi (`/api/exchange-rates`, `/api/exchange-rates/convert`). Hafta 06'da oluşturulup bilerek bekletilen `008` ve `009` migrasyonları uygulandı; eksik sütunlar yüzünden ilan yayınlama ve başvuruda çıkan `500` hatası giderildi.
* [x] **Hafta 13:** Canlıya alma ve CI/CD: DigitalOcean Droplet (1 GB + 2 GB swap) üzerinde **Coolify** ile yayında (GitHub App webhook → Dockerfile derlemesi → kesintisiz güncelleme), kalıcı SQLite volume, canlı ortam değişkenleri, `docker/entrypoint.sh` ile otomatik migrasyon, `.dockerignore`, `.htaccess` RewriteBase ve boş veritabanı migrasyon düzeltmeleri. Canlı adres: [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io). Ayrıntılar: [Canlıya Alma ve CI/CD](#deployment-section).
* [x] **Hafta 14:** Sistem teslimi: *bu dönem sunum yapılmadı (hocanın kararı).* Sistem tamamlanıp canlı olarak teslim edildi: canlıya çıkış sonrası güvenlik denetimi (API yetkileri, demo parolalarının kapatılması, kaba kuvvet koruması, CSRF, sunulan dosyalar için izin listesi), dış geri bildirimle kullanıcı deneyimi iyileştirmeleri, mezun profilleri ve rehber filtreleri, gerçek sağlık kontrolü, otomatik veritabanı yedekleri, uçtan uca testli GitHub Actions CI ve bayrakla dil değiştirilen Türkçe / İngilizce arayüz. Ayrıntılar: [Canlıya Alma ve CI/CD](#deployment-section).

---

<a id="live"></a>
## 🌐 Canlı Sistem

[![Canlı Siteyi Aç](https://img.shields.io/badge/CANLI-Siteyi%20A%C3%A7-2563eb?style=for-the-badge&logo=googlechrome&logoColor=white)](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io)

👉 **[https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io)**

| Sayfa | Bağlantı |
| :--- | :--- |
| 🏠 Ana Sayfa | [`/`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/) |
| 💼 İş ve Staj İlanları (döviz çevirili maaşlar) | [`/jobs`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/jobs) |
| 👥 Mezunlar | [`/users`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/users) |
| 🔑 Giriş / 📝 Kayıt | [`/login`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/login) · [`/register`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/register) |
| 📚 Swagger (REST API) | [`/api/swagger`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/swagger) |
| ❤️ Sağlık Kontrolü | [`/api/health`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/health) |

> Demo hesaplar ve parolaları için bkz. [Hızlı Test Hesapları](#auth-section). Sistem DigitalOcean + Coolify üzerinde çalışır ve `main` dalına yapılan her push ile otomatik güncellenir ([Canlıya Alma ve CI/CD](#deployment-section)).
