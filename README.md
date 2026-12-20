# 🎓 Alumni Tracking System (Mezun Takip Sistemi)

[![CI](https://github.com/tegmenbugo/alumni/actions/workflows/ci.yml/badge.svg)](https://github.com/tegmenbugo/alumni/actions/workflows/ci.yml)

> **26-27 Web Programming Dersi Dönem Projesi**  
> **Ders:** YBSB3001 · Web Programming · Doç. Dr. Emre Akadal · İstanbul Üniversitesi İktisat Fakültesi YBS  
> **Repo:** [github.com/tegmenbugo/alumni](https://github.com/tegmenbugo/alumni)  
> 
> ⚓ **Sözleşme Çapaları (Document Anchors):**  
> * [🗄️ Veri Mimarisi (ddd.md)](./ddd.md)  
> * [🔐 Kimlik Doğrulama & Yetkilendirme (Auth & RBAC)](#auth-section)  
> * [🧱 Mimari Katmanlar & Dış Servisler (Layers & Out Services)](#layers-and-out-services)  
> * [🎨 Marka Rehberi (brand.md)](./brand.md) ([Sayfa İçi Çapa ➔](#brand-md))  
> * [📐 AI Tasarım Sistemi (DESIGN.md)](./DESIGN.md) ([Sayfa İçi Çapa ➔](#design-md))  
> * [📚 Canlı Swagger UI](/api/swagger)  
> * [🚀 Canlıya Alma & CI/CD (Deployment — Hafta 13)](#deployment-section)  
> * 🌐 **Canlı Sistem:** [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io)

---

## 📌 Proje Amacı ve Kapsamı
Bu sistem, üniversite mezunları ile mevcut öğrenciler ve yönetim arasındaki iletişimi güçlendiren, mezunların kariyer yolculuklarını (kurum, pozisyon, sektör, iletişim) takip eden ve staj/iş fırsatlarını bir araya getiren web tabanlı bir Mezun Takip Platformudur.

---

## 🚀 Hızlı Başlangıç (One-Command Execution)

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

## 🛡️ Asla Aşılmayacak Mimari ve Veri Kuralları (System Invariants)

Doç. Dr. Emre Akadal'ın ders standartları gereğince bu projede **asla taviz verilmeyecek 7 altın kural**:

1. **`ddd.md` Canlı Veri Sözleşmesi (Living Documentation & Self-Updating Rule):**  
   Sistemdeki herhangi bir varlık, tablo, sütun, ilişki, model veya migrasyon değiştiğinde; [ddd.md](./ddd.md) (Data Design Documentation) dosyası **derhal ve eksiksiz olarak güncellenir**. `ddd.md` veritabanının yegane doğruluk kaynağıdır (Single Source of Truth). Dokümantasyonu güncellenmemiş hiçbir kod değişikliği tamamlanmış sayılamaz.
2. **Hassas Veri ve Gizlilik Yasağı (.env vs .example.env):**  
   Hiçbir veritabanı parolası, gizli anahtar veya API tokenı GitHub'a yüklenemez. `.env` dosyası daima `.gitignore` altındadır. Repoda yalnızca şifresiz ve zararsız şablon olan `.example.env` yer alır.
3. **Konteyner Veri Kalıcılığı ("The Forgetting Test"):**  
   Docker konteynerleri geçicidir (ephemeral). Ancak veritabanı asla unutamaz; host volume mount (`./data:/var/www/html/data` veya `db_data`) kullanılarak `docker compose down` ve `docker compose up` döngülerinde verilerin %100 kalıcı olması zorunludur.
4. **SQL Enjeksiyonuna Karşı Sıfır Tolerans (Prepared Statements):**  
   Modellerde ve denetleyicilerde dinamik metin birleştirme ile SQL yazılması (`"SELECT ... " . $input`) kesinlikle yasaktır. İstisnasız tüm sorgular PDO Prepared Statements üzerinden parametrik olarak yürütülür.
5. **Tek Komutla Çalışma Prensibi (One-Command Execution):**  
   Sistem, karmaşık kurulum adımları olmaksızın `docker compose up` ile tek komutta ayağa kalkmalıdır.
6. **Sürekli API & Swagger Senkronizasyonu:**  
   Eklenen veya değiştirilen her API rotası eş zamanlı olarak OpenAPI şemasında (`/api/openapi.json`) ve Swagger UI (`/api/swagger`) üzerinde güncel tutulmalıdır.
7. **Marka ve Tasarım Bütünlüğü ([brand.md](./brand.md) & [DESIGN.md](./DESIGN.md) Çapası):**  
   Arayüz geliştirmelerinde rastgele stiller yerine; [VoltAgent/awesome-design-md](https://github.com/VoltAgent/awesome-design-md) standartlarına uygun olarak hazırlanan [DESIGN.md](./DESIGN.md) tokenları ve [brand.md](./brand.md) marka ilkeleri yegane görsel doğruluk kaynağıdır.

---

## 🏛️ Hafta 04: MVC (Model-View-Controller) Mimarisi

Dersin 4. haftası kapsamında uygulama, harici bir framework'ün "büyülü" arka planına sığınmadan; web programlamanın temel yapı taşlarını ve sorumlulukların ayrışması (Separation of Concerns) ilkesini en şeffaf şekilde ortaya koyan **Saf (Native) PHP 8.3 Nesne Yönelimli MVC Mimarisi** ile yeniden yapılandırılmıştır.

### 🔄 MVC İstek Yaşam Döngüsü (Request Lifecycle)

```mermaid
sequenceDiagram
    autonumber
    actor Kullanıcı as Tarayıcı / İstemci
    participant FC as Front Controller (index.php)
    participant Router as Core\Router
    participant Controller as Controllers
    participant Model as Models\User
    participant DB as data/users.json
    participant View as Views / Response

    Kullanıcı->>FC: HTTP İsteği (GET/POST/PUT/PATCH/DELETE)
    FC->>Router: İsteği Yönlendir (dispatch)
    Router->>Controller: Eşleşen Metodu Çağır (Controller Action)
    alt Veri Gerektiren İstek (CRUD)
        Controller->>Model: Veri İsteği (all, find, create, update, delete)
        Model->>DB: JSON Oku / Yaz
        DB-->>Model: Ham Veri
        Model-->>Controller: İşlenmiş Veri / Obje
        Controller->>View: JSON Yanıtı Hazırla (Core\Response::json)
    else HTML Sayfa İsteği (Home / About / Swagger)
        Controller->>View: Şablonu Yükle (Core\View::render)
    end
    View-->>Kullanıcı: HTTP 200/201/404 Yanıtı (HTML / JSON)
```

---

### 📂 MVC Dizin ve Dosya Yapısı (Directories, Folders & Files)

```text
alumni/
├── database/                           # [VERİTABANI MİGRASYONLARI & FACTORIES]
│   ├── factories/                      # Sentetik veri fabrikaları (UserFactory, JobPostingFactory)
│   ├── seeders/                        # Dinamik veritabanı tohumlayıcı (DatabaseSeeder)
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
│       ├── 010_add_password_hash_to_users_table.sql # [Hafta 09] Kayıt & Auth parola özeti migrasyonu
│       ├── 011_assign_admin_role_to_owner.sql       # [Hafta 09] Proje sahibine admin rolü atama migrasyonu
│       ├── 012_create_password_resets_table.sql     # [Hafta 12] Şifre sıfırlama token tablosu (password_resets)
│       └── 013_seed_demo_job_postings.sql           # [Hafta 13] Canlı tanıtım için örnek ilanlar
│
├── data/                               # [KALICI VERİ DEPOSU (Volume)]
│   ├── alumni.sqlite                   # SQLite veritabanı dosyası
│   └── users.json                      # JSON başlangıç veri deposu
│
├── logs/                               # [HATA, İSTEK & E-POSTA GÜNLÜKLERİ]
│   ├── error.logs                      # 4xx ve 5xx hata detayları ve stack trace kayıtları
│   ├── mail.log                        # Mailtrap e-posta gönderim/test denetim kayıtları
│   └── requests.log                    # Tüm HTTP isteklerinin zaman, IP ve süre kayıtları
│
├── src/                                # [UYGULAMA ÇEKİRDEĞİ & İŞ MANTIĞI]
│   ├── Core/                           # Çekirdek Altyapı Sınıfları
│   │   ├── Database.php                # PDO bağlantı yöneticisi (SQLite & MySQL)
│   │   ├── Env.php                     # .env ortam değişkenleri ayrıştırıcı
│   │   ├── Migration.php               # ddd.md migrasyon koşucu
│   │   ├── Router.php                  # Dinamik regex rota çözümleyici ve dispatch
│   │   ├── Response.php                # JSON, Text ve Redirect HTTP yanıt üreticisi
│   │   └── View.php                    # HTML şablon renderer
│   │
│   ├── Middlewares/                    # [ARA KATMANLAR & GÜVENLİK BEKÇİLERİ - Hafta 07 & 09]
│   │   ├── AuthMiddleware.php          # [Hafta 09] RBAC Yetkilendirme, oturum, sahiplik ve iş ilanı/başvuru bekçisi (401/403)
│   │   ├── LoggerMiddleware.php        # İstek süresi, metot ve HTTP kodunu terminale ve logs/'a basar
│   │   ├── NotFoundGuardianMiddleware.php   # [404 Guardian] Gerekçeli 404 ve rota öneri motoru
│   │   └── ServerErrorGuardianMiddleware.php # [5xx Guardian] 500 hatalarını yakalar, takip ID'si ve döküm sunar
│   │
│   ├── Models/                         # [MODEL KATMANI (M)]
│   │   ├── User.php                    # Kullanıcı modeli (İş ilanları ve başvuru ilişkileri ile)
│   │   ├── JobPosting.php              # İş İlanı modeli (ddd.md iş kuralları ve validasyon ile)
│   │   ├── JobApplication.php          # Başvuru modeli (BelongsTo JobPosting, BelongsTo User)
│   │   └── PasswordReset.php           # [Hafta 12] Şifre sıfırlama token'ları (SHA-256 özet, süre, tek kullanım)
│   │
│   ├── Services/                       # [SERVİS KATMANI (SERVICE LAYER) & DIŞ SERVİS ENTEGRASYONLARI]
│   │   ├── MailtrapService.php         # Mailtrap SMTP / Sandbox HTTP API dış e-posta servisi
│   │   ├── ExchangeRateService.php     # [Hafta 12] Frankfurter (ECB) döviz kurları ile maaş çevirisi (önbellek + yedek)
│   │   └── PasswordResetService.php    # [Hafta 12] Şifremi Unuttum akışı (User + PasswordReset + MailtrapService)
│   │
│   └── Controllers/                    # [CONTROLLER KATMANI (C)]
│       ├── UserController.php          # [Web Controller] HTML arayüz CRUD işlemleri (/users)
│       ├── ApiUserController.php       # [REST API Controller] JSON CRUD uç noktaları (/api/users)
│       ├── JobPostingController.php    # [Web Controller] İlanlar portalı ve başvuru UI (/jobs)
│       ├── ApiJobController.php        # [REST API Controller] Doğrudan ve iç içe ilan API'leri (/api/jobs)
│       ├── ApiApplicationController.php# [REST API Controller] Doğrudan başvuru API'leri (/api/applications)
│       ├── HomeController.php          # Web sayfaları (/, /hello, /sum, /about, /Alumni)
│       ├── AuthController.php          # [Kimlik & Kayıt - Hafta 09/10] Kayıt, Giriş, Çıkış, Şifre Sıfırlama (/register, /login, /logout, /forgot-password, /reset-password, /api/auth/*)
│       ├── AdminController.php         # [Admin Paneli - Hafta 09] Yönetici kontrol merkezi ve veri manipülasyonu (/admin)
│       ├── DashboardController.php     # [Kişisel Sayfalar - Hafta 09] Panelim (/dashboard), İlanlarım (/my-jobs), Başvurularım (/my-applications)
│       ├── ErrorController.php         # [Hata Yöneticisi - Hafta 07] Generic 404 ekranı ve yönlendirme (/404)
│       └── ApiController.php           # Sistem sağlığı (/api/health), Migrasyonlar (/api/migrations), /api/test-500 ve Swagger
│
├── views/                              # [VIEW KATMANI (V)]
│   ├── home.php                        # Ana kontrol paneli ve uç nokta test arayüzü
│   ├── about.php                       # Proje hakkında sayfası
│   ├── swagger.php                     # Swagger UI canlı dokümantasyon sayfası
│   ├── admin/                          # [YÖNETİCİ PANELİ - Hafta 09]
│   │   └── index.php                   # Kullanıcı rol/statü, ilan moderasyonu, başvuru ve log yönetimi (/admin)
│   ├── dashboard/                      # [KULLANICIYA ÖZEL SAYFALAR - Hafta 09]
│   │   ├── index.php                   # Rol odaklı kişisel çalışma alanı (/dashboard)
│   │   ├── applications.php            # Başvurularım & geri çekme sayfası (/my-applications)
│   │   └── my_jobs.php                 # İlanlarım & aday değerlendirme sayfası (/my-jobs)
│   ├── auth/                           # [KİMLİK DOĞRULAMA - Hafta 09 & 10]
│   │   ├── login.php                   # Oturum açma sayfası ve demo hesap hızlı doldurma kartları
│   │   ├── register.php                # Rol seçimli (Mezun/Öğrenci) yeni kullanıcı kayıt sayfası
│   │   ├── forgot_password.php         # [Hafta 12] Şifremi Unuttum formu (/forgot-password)
│   │   └── reset_password.php          # [Hafta 12] Yeni parola belirleme formu (/reset-password?token=...)
│   ├── errors/                         # [HATA ŞABLONLARI - Hafta 07 & 09]
│   │   ├── 403.php                     # Yetkisiz erişim (403 Forbidden) RBAC bilgilendirme sayfası
│   │   └── 404.php                     # Generic 404 sayfası ve otomatik geri sayımlı redirect
│   ├── partials/                       # [ORTAK BİLEŞENLER - Hafta 09]
│   │   ├── navbar.php                  # Kullanıcı rolüne göre dinamik menü öğeleri (Dynamic Navigation)
│   ├── users/                          # Mezun web arayüz şablonları (index, show, edit)
│   └── jobs/                           # [Hafta 06 UI] İlan portalı ve detay/başvuru ekranları (index, show)
│
├── .example.env                        # [ORTAM ŞABLONU] Şifresiz güvenli env şablonu (Git'e yüklenir)
├── .env.example                        # [ALTERNATİF ŞABLON] Standart env şablon kopyası
├── .env                                # [YEREL ORTAM] Hassas veriler (Git'te İGNORLANIR)
├── migrate.php                         # [MİGRASYON CLI] php migrate.php komut satırı arayüzü
├── seed.php                            # [SEEDER CLI] php seed.php kullanıcı ve ilan tohumlayıcı
├── ddd.md                              # [DATA DESIGN] Kapsamlı veri sözlüğü, iş kuralları ve ERD şeması
├── brand.md                            # [MARKA REHBERİ] Kurumsal kimlik, logo ve renk paleti standartları
├── DESIGN.md                           # [AI DESIGN SYSTEM] VoltAgent/awesome-design-md standartlarında UI tokenları
├── Dockerfile                          # Konteyner tanımı (PHP 8.3 + Apache + pdo_mysql)
├── docker-compose.yml                  # Web + MySQL servisleri ve persistent volume
├── index.php                           # [FRONT CONTROLLER] Tek giriş kapısı
├── .htaccess                           # Apache URL rewrite motoru
├── .gitignore                          # Sürüm kontrolü dışı dosyalar (.env ve logs korumalı)
└── README.md                           # Proje mimarisi ve dokümantasyonu
```

---

### 🧩 MVC Katmanlarının Sorumlulukları

| Katman | Konum | Sorumluluk ve Görev Tanımı |
| :--- | :--- | :--- |
| **Front Controller** | `index.php` | Sistemin tek kapısıdır. PSR-4 standartlarında otomatik yükleyiciyi (Autoloader) başlatır, CORS ayarlarını yapar, rotaları tanımlar ve isteği `Router`'a iletir. |
| **Model (M)** | `src/Models/User.php` | **(Görev 2)** Veritabanı bağlantısını PDO (`Core\Database`) üzerinden kurar. SQL Prepared Statements kullanarak tüm CRUD (Create, Read, Update, Patch, Delete) operasyonlarını yürütür. Controller veritabanı sorgularının detayını bilmez; veritabanı mantığı Model içinde kapsüllenir. |
| **View (V)** | `views/*.php` | Kullanıcının gördüğü sunum katmanıdır. `Core\View` sınıfı üzerinden çağrılır. Controller'dan aktarılan verileri modern HTML5 ve Bootstrap 5 bileşenleriyle görselleştirir. |
| **Web Controller (C)** | `src/Controllers/UserController.php` | **(Görev 3)** Tarayıcı kullanıcıları için mezun yönetimini sağlar. `GET /users`, `GET /users/{id}`, `POST /users` (Create), `POST /users/{id}/update` (Update), `POST /users/{id}/delete` (Delete) metodlarıyla HTML View üretir veya yönlendirme (redirect) yapar. |
| **API Controller (C)** | `src/Controllers/ApiUserController.php` | **(Görev 3)** İstemciler/Swagger/Mobil uygulamalar için REST API hizmeti sunar. `GET /api/users`, `POST /api/users`, `GET /api/users/{id}`, `PUT /api/users/{id}`, `PATCH /api/users/{id}`, `DELETE /api/users/{id}` metodlarıyla JSON formatında yanıt üretir. |
| **Core Engine** | `src/Core/*` | MVC omurgasını oluşturan `Database` (PDO Singleton), `Router`, `Response` ve `View` motorudur. Harici framework kütüphanesi olmadan RESTful rotaları ve HTTP durum kodlarını yönetir. |
| **Service Layer** | `src/Services/*` | İş akışı orkestrasyonunu ve dış servis (`Out Services` — Mailtrap SMTP/API vb.) iletişimini Controller'lardan soyutlar. |

---

## 🛠️ Teknoloji Tercihleri ve Savunması (Stack Justification)

*Ders sözleşmesi gereğince seçilen teknolojiler ve zayıf yönleri:*

### 1. Backend: PHP 8.3 (Native & OOP MVC)
* **Neden Seçildi?** Web'in doğal dili olarak sıfır ek bağımlılıkla request-response döngüsünü, HTTP oturumlarını (session) ve routing mantığını en şeffaf şekilde yönetmeyi sağlar.
* **Zayıf Olduğu Yön:** Asenkron I/O (event loop) ve CPU-yoğun uzun süreli arka plan iş parçacıklarını Node.js veya Go kadar doğal desteklemez; her istek tipik olarak yeni bir proses yaşam döngüsünde çalışır.

### 2. Veritabanı: MySQL / MariaDB (Relational)
* **Neden Seçildi?** Mezun profilleri, iş ilanları ve yetkilendirme modelleri arasındaki katı ilişkiler (Foreign Keys) ve ACID işlem güvenliği için en uygun çözümdür.
* **Zayıf Olduğu Yön:** Yatayda ölçekleme (horizontal scaling / sharding) ve esnek şemasız veri yapıları (NoSQL) gerektiren durumlarda yapılandırması karmaşıktır.

### 3. Yapay Zeka Asistanı: Antigravity
* **Kullanılan Asistan:** Antigravity (Google DeepMind)
* **Kullanım Kapsamı:** Mimari tasarım, kod yazımı ve hata ayıklama süreçlerinde ders kurallarına uygun eşlikçi geliştirici olarak kullanılmaktadır.

---

## 🌐 Web Arayüzü & REST API Uç Noktaları

Sistemde iki ayrı Controller üzerinden hem son kullanıcılar için HTML tabanlı web sayfaları, hem de harici istemciler/Swagger için REST API hizmeti sunulmaktadır:

### 1. Web Controller (`UserController`) - HTML Arayüzü & Görünüm Katmanı (View Layer - Görev 5)
> **Not:** Bu rotalar API/JSON **döndürmez**. Doğrudan tarayıcıda çalışan ve Bootstrap 5 ile biçimlendirilmiş saf HTML kullanıcı arayüzü (`views/users/index.php`) sunar.

| Metod | Rota (Route) | Controller Metodu | Yanıt Formatı | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/users` | `UserController::index()` | `text/html` (View) | Mezun listesi arayüzü ve yeni mezun ekleme formu |
| `POST` | `/users` | `UserController::store()` | `text/html` (View) | HTML formundan yeni mezun kaydı ve güncel liste arayüzü |
| `GET` | `/users/{id}` | `UserController::show($id)` | `text/html` (View) | Tekil mezun detay profil kartı |
| `POST` | `/users/{id}/update` | `UserController::update($id)` | `text/html` (View) | Web formu üzerinden mezun güncelleme |
| `POST` | `/users/{id}/delete` | `UserController::destroy($id)` | `text/html` (View) | Web arayüzü üzerinden mezun silme |

### 2. REST API Controller (`ApiUserController`) - JSON Giriş/Çıkış
* **Swagger UI Canlı Dokümantasyonu:** [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/swagger](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/swagger) (yerelde `http://localhost:8000/api/swagger`)
* **OpenAPI 3.0 Şeması:** [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/openapi.json](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/openapi.json) (yerelde `http://localhost:8000/api/openapi.json`)
* **Sağlık kontrolü:** [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/health](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/health) → `200` (`GET` ve `HEAD`)

| Metod | Uç Nokta (Endpoint) | Controller Metodu | Açıklama |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/health` | `ApiController::health()` | Servis sağlık kontrolü (JSON) |
| `GET` | `/api/users` | `ApiUserController::index()` | Tüm mezunları JSON olarak listeleme (Read All) |
| `POST` | `/api/users` | `ApiUserController::store()` | Yeni mezun oluşturma (JSON input - 201 Created) |
| `GET` | `/api/users/{id}` | `ApiUserController::show($id)` | ID ile mezun getirme (Read One - 200 / 404) |
| `PUT` | `/api/users/{id}` | `ApiUserController::update($id)` | Mezunu tamamen güncelleme (Full Update) |
| `PATCH` | `/api/users/{id}` | `ApiUserController::patch($id)` | Mezun alanını kısmen güncelleme (Partial Update) |
| `DELETE` | `/api/users/{id}` | `ApiUserController::destroy($id)` | Mezun kaydını silme (Delete - 200 / 404) |

### 📜 Swagger & API Dokümantasyon Senkronizasyon İlkesi (Continuous API Documentation Policy)

> **Mimari Kural & Geliştirme İlkesi:**  
> Projede eklenen, güncellenen veya silinen her API rotası ve controller operasyonu (`ApiUserController`, `ApiController` vb.) için Swagger UI (`/api/swagger`) ve OpenAPI 3.0 şeması (`/api/openapi.json`) **her seferinde otomatik olarak senkronize edilir ve güncel tutulur.**  
> Kod tabanındaki değişikliklerin dokümantasyona yansıtılması projenin ayrılmaz bir gerekliliği ve birinci sınıf sözleşmesi (API contract) olduğundan; her geliştirme adımında ayrıca *"Swagger'ı güncelleyin"* uyarısı yapmaya gerek kalmaksızın dokümantasyon sürekliliği sistem seviyesinde garanti altındadır.

---

## 🗄️ Veri Mimarisi, Ortam Değişkenleri ve Migrasyonlar (Hafta 05)

Projenin kapsamlı etki alanı (domain) analizi, varlık-ilişki diyagramı (ERD), veri sözlüğü, SQL DDL şeması ve sentetik tohum veri kümesi bağımsız bir mimari sözleşme olarak **`ddd.md`** dosyasında belgelenmiştir:

👉 **[Kapsamlı Veri Tasarım Dokümanı (ddd.md)](./ddd.md)**

### 1. Ortam Değişkenleri İlkesi (.env vs .example.env - Görev 4)
* **Altın Kural:** Şifreler, veritabanı parolaları ve gizli anahtarlar **asla** Git'e yüklenmez. `.env` dosyası `.gitignore` ile korunmaktadır.
* **Şablon (.example.env / .env.example):** Projeyi klonlayan geliştiricilerin hangi değişkenlere ihtiyaç duyduğunu görebilmesi için parolasız ve zararsız örnek değerler içeren `.example.env` dosyası repoda tutulur:
  ```bash
  # Projeyi ayağa kaldırmadan önce şablonu kopyalayınız:
  cp .example.env .env
  ```

### 2. Veritabanı ve Docker Compose Mimarisi (Görev 3)
[docker-compose.yml](./docker-compose.yml) dosyası veritabanı gereksinimlerine göre güncellenmiştir:
* **`web` Servisi:** PHP 8.3 + Apache + `pdo_mysql` + `pdo_sqlite` sürücüleri.
* **`db` Servisi:** MySQL 8.0 veritabanı sunucusu.
* **Kalıcı Veri Hacmi (`db_data` Volume):** MySQL verileri `db_data:/var/lib/mysql` üzerinde saklanır.
* **SQLite Uyumluluğu:** SQLite verileri `./data:/var/www/html/data` üzerinde tutulur.

### 3. ddd.md Şemasına Göre Veritabanı Üretimi ve Migrasyon (Görev 5)
Sistem, `ddd.md` dokümanındaki 8 tabloyu ve sentetik tohum verilerini otomatik olarak oluşturabilen migrasyon altyapısına sahiptir:
* **Migrasyon Dosyaları:** `database/migrations/*.sql`
* **Komut Satırı (CLI) Migrasyon Çalıştırıcı:**
  ```bash
  # Tüm bekleyen migrasyonları uygular:
  php migrate.php

  # Migrasyon durumunu listeler:
  php migrate.php --status
  ```
* **Canlı API Uç Noktası:** `GET /api/migrations` (Tüm tabloların ve migrasyonların durumunu JSON olarak döner).

### 🛡️ "The Forgetting Test" (Unutma Testi) ve Konteyner Veri Kalıcılığı
Docker mimarisinde konteynerlar kapatılıp yok edildiğinde (`docker compose down`) geçici katmandaki veriler silinir. Bu durumun önüne geçmek ve veritabanı sürekliliğini garanti altına almak için sistemde **Host Bind Mount** ve **Named Volume** mimarisi uygulanmıştır:

* **SQLite Bağlantısı:** `./data:/var/www/html/data`
* **MySQL Bağlantısı:** `db_data:/var/lib/mysql`
* **Test Protokolü:**
  1. `docker compose up -d` ile sistem ayağa kaldırılır.
  2. Web arayüzü (`/users`) veya REST API (`POST /api/users`) üzerinden yeni bir mezun kaydı eklenir.
  3. `docker compose down` komutuyla konteyner tamamen kapatılır ve yok edilir.
  4. `docker compose up -d` ile konteyner yeniden başlatıldığında, eklenen kaydın `data/alumni.sqlite` veya `db_data` üzerinde **korunduğu ve asla unutulmadığı** doğrulanır.
* Detaylı analiz, ERD ve şema tanımları için bkz: **[ddd.md — Bölüm 7 (Veri Kalıcılığı Analizi)](./ddd.md#-7-veri-kalıcılığı-ve-the-forgetting-test-analizi)**.

---

## 🛡️ Hafta 07: İş Kuralları, Ara Katmanlar (Middlewares), Hata Bekçileri (Guardians) ve Loglama

Dersin 7. haftasında sistem güvenliği, veri doğruluğu, gözlemlenebilirlik ve kullanıcı deneyimi için 7 temel görev hayata geçirilmiştir:

### 1. `JobPosting` İş Kuralları & Validasyon Sözleşmesi (`ddd.md` Bölüm 9)
* **`title`:** Zorunlu, minimum 3, **maksimum 120 karakter** (`CHECK length <= 120`).
* **`company_name`:** Zorunlu, **maksimum 120 karakter**.
* **`location` / `city`:** Opsiyonel (Varsayılan: `'İstanbul, Türkiye'`).
* **`description`:** Opsiyonel.
* **Maaş Skalası Kuralı:** Negatif maaş engeli (`>= 0`) ve `salary_min <= salary_max` mantıksal tutarlılığı.
* **İletişim & URL:** RFC 5322 e-posta doğrulaması ve geçerli URL protokol kısıtı.
* **Postman Geçersiz İstekler:** Kurallara uymayan istekler standart `HTTP 422 Unprocessable Content` veya `HTTP 400 Bad Request` yanıtları döner.

### 2. `LoggerMiddleware` (Terminal & Dosya Kaydı)
* İstemciden gelen ilk anda tetiklenir ve istek bitiminde süreyi (`microtime`) hesaplar.
* **Terminal Çıktısı (Format):**
  ```text
  time 10.20.39 method:POST route:/user response type : 201 duration :18.4ms
  ```
* **Kalıcı Dosyalar:**
  * `logs/requests.log`: Tüm isteklerin IP, metot ve süre dökümü.
  * `logs/error.logs`: HTTP 4xx ve 5xx hatalarının dökümü.

### 3. `NotFoundGuardianMiddleware` (404 Guardian)
* Kuru bir 404 yerine hatanın **somut gerekçesini (reason)** tespit eder:
  * **Metot Uyuşmazlığı:** Yol var fakat HTTP metodu desteklenmiyorsa izin verilen metotları bildirir.
  * **Yazım Hatası (Typo):** Levenshtein algoritmasıyla en yakın geçerli rotaları önerir.
* API istekleri için yapılandırılmış JSON döner.
* Hata detayını `logs/error.logs` dosyasına yazar.

### 4. `ServerErrorGuardianMiddleware` (5xx Guardian)
* 500'lü tüm sunucu çökmelerini, veritabanı kesintilerini ve fatal PHP hatalarını yakalar.
* Sistem sırlarını sızdırmadan güvenli gerekçe (`reason`) ve benzersiz takip numarası (`error_id`, örn: `ERR-A1B2C3D4`) döner.
* Hatanın tüm çağrı yığınını (stack trace) `logs/error.logs` dosyasına arşivler.
* `GET /api/test-500` rotası üzerinden anında simüle edilebilir.

### 5. Generic 404 Sayfası ve Yönlendirme (Redirect Invalid Request - Görev 7)
* **Merkezi Hata Ekranı:** [`views/errors/404.php`](file:///Users/bugrakaratas/Desktop/Alumni/views/errors/404.php) ve [`ErrorController::notFound()`](file:///Users/bugrakaratas/Desktop/Alumni/src/Controllers/ErrorController.php) (`GET /404`).
* **Otomatik Yönlendirme:** Geçersiz bir web sayfasına girildiğinde sistem kullanıcıyı doğrudan `/404?from=...` sayfasına **yönlendirir (redirect)**.
* Generic 404 ekranında 6 saniyelik görsel geri sayım sayacı çalışır ve kullanıcıyı otomatik olarak **Ana Sayfa'ya (`/`)** yönlendirir.

---

<a id="brand-md"></a>
<a id="design-md"></a>
<a id="brand-design-system"></a>
## 🎨 Marka Kimliği ve Tasarım Sistemi ([brand.md](./brand.md) & [DESIGN.md](./DESIGN.md))

Dersin ve modern yazılım mühendisliğinin temel ilkelerinden biri olan **Görsel Sözleşme (Visual Contract)** uyarınca sistem, harici tasarım bağımlılıkları olmadan AI ajanlarının ve geliştiricilerin doğrudan okuyup uygulayabileceği iki resmi şartnameye bağlanmıştır:

1. **[brand.md — Marka Kimliği ve Kurumsal Tasarım Rehberi](./brand.md):**
   * İstanbul Üniversitesi kurumsal kimliği (IU Deep Navy `#1e3a8a`, Royal Blue `#2563eb`, Alumni Gold `#f59e0b`).
   * Tipografi hiyerarşisi, düğme, form, kart ve rozet görsel bileşen standartları.
   * Do's and Don'ts (Tasarımda yapılması ve kaçınılması gerekenler).
2. **[DESIGN.md — Agent-Readable Design Tokens & UI Specification](./DESIGN.md):**
   * Açık kaynak **[VoltAgent/awesome-design-md](https://github.com/VoltAgent/awesome-design-md)** standartlarına uygun olarak modellenmiş tam teknik şartname.
   * CSS Değişkenleri (`--color-primary`, `--radius-md`, `--shadow-sm`), boşluk (spacing) skalası ve duyarlı (responsive) ızgara kuralları.

---

<a id="auth-section"></a>
## 🔐 Kimlik Doğrulama ve Rol Tabanlı Yetkilendirme (Authentication & RBAC — Hafta 09)

Sistem, **Bcrypt parola özetleme (`password_hash`)**, **PHP Session yönetimi**, **Rol Tabanlı Erişim Kontrolü (`AuthMiddleware`)**, **Yönetici Kontrol Paneli (`/admin`)**, **Rol Tabanlı Dinamik Navigasyon** ve **Kullanıcıya Özel Çalışma Alanları** ile uçtan uca yetkilendirme güvenliği sunar. Tüm iş kuralları ve izin matrisi **[ddd.md Bölüm 8](./ddd.md#-8-veri-bütünlüğü-güvenlik-ve-rol-tabanlı-yetkilendirme-auth--rbac)** ile birebir senkronizedir.

### 1. Sistem Rolleri ve Erişim Politikaları
| Rol | Tanım | İlan Açma (`POST /jobs`) | İlana Başvuru | Kullanıcıya Özel Sayfalar | Admin Paneli (`/admin`) |
| :--- | :--- | :---: | :---: | :--- | :---: |
| **`guest`** | Oturum açmamış ziyaretçi | ❌ `401` | ❌ `401` | ❌ `401` (`/login` yönlendirmesi) | ❌ `401` |
| **`student`** | Aktif İÜ Öğrencisi | ❌ `403 Forbidden` | ✅ | `/dashboard`, `/my-applications`, `/users/{id}` | ❌ `403` |
| **`alumnus`** | İstanbul Üniversitesi Mezunu | ✅ | ✅ *(Kendi ilanı hariç)* | `/dashboard`, `/my-jobs`, `/my-applications`, `/users/{id}` | ❌ `403` |
| **`faculty`** | Öğretim Üyesi / Akademisyen | ✅ | ❌ `403` | `/dashboard`, `/my-jobs`, `/users/{id}` | ❌ `403` |
| **`admin`** | Sistem Yöneticisi | ✅ | ❌ `403` | `/dashboard`, `/my-jobs`, Tüm profiller | ✅ Tam Yetki |

### 2. Kimlik Doğrulama Akışı & Güvenlik Kuralları
* **Kayıt Olma (`GET/POST /register`, `POST /api/auth/register`):**
  * Kayıt formunda yalnızca **`alumnus`** veya **`student`** seçilebilir; dışarıdan manipülasyonla `admin` veya `faculty` rolü gönderilmesi **`403 Forbidden`** *(Anti-Privilege Escalation)* ile engellenir.
  * Parolalar en az 6 karakter (en az 1 harf ve 1 rakam) olarak doğrulanır ve `PASSWORD_BCRYPT` ile özetlenerek `users.password_hash` sütununda (`010_add_password_hash_to_users_table.sql`) saklanır. `User::all()`, `User::find()` ve API çıktıları `password_hash` alanını **asla** dışarı sızdırmaz.
* **Giriş & Çıkış (`GET/POST /login`, `GET/POST /logout`, `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me`):**
  * `User::authenticate()` ile e-posta + Bcrypt parola doğrulaması yapılır, başarılı girişte `session_regenerate_id(true)` ile session fixation engellenir ve `$_SESSION['user']` başlatılır.
  * `status` değeri **`suspended`** veya **`pending`** olan hesapların girişi `403 Forbidden` ile durdurulur.
* **Şifremi Unuttum & Şifre Sıfırlama (`GET/POST /forgot-password`, `GET/POST /reset-password`, `POST /api/auth/forgot-password`, `POST /api/auth/reset-password` — Hafta 12):**
  * Giriş sayfasındaki **"Şifremi unuttum?"** bağlantısıyla başlar; tek kullanımlık, 60 dakika geçerli bağlantı Mailtrap ile e-postalanır. Ayrıntılar: [Şifre Sıfırlama Akışı](#password-reset-flow).

### 3. `AuthMiddleware` Koruma Katmanı ([`src/Middlewares/AuthMiddleware.php`](./src/Middlewares/AuthMiddleware.php))
| Guard Metodu | Koruduğu Rotalar / Kurallar | Yetkisiz Durumda Yanıt |
| :--- | :--- | :--- |
| **`requireAuth()`** | Profil detayı, kişisel panel, API yazma işlemleri | Web: `/login?from=...` · API: `401 Unauthorized` |
| **`requireCanPostJob()`** | `POST /jobs`, `POST /api/jobs`, `GET /my-jobs` (`alumnus`, `faculty`, `admin`) | `student` için **`403 Forbidden`** ([`views/errors/403.php`](./views/errors/403.php)) |
| **`requireCanApplyJob()`** | `POST /jobs/{id}/apply`, `POST /api/jobs/{id}/applications` (`student`, `alumnus`) | `faculty`/`admin` veya **kendi ilanına başvuru** için `403` |
| **`requireCanManageJob()`** | `PUT/DELETE /api/jobs/{id}`, `/my-jobs/*`, `GET /api/jobs/{id}/applications` | Yalnızca ilan sahibi veya `admin`; aksi halde `403` |
| **`requireCanEditUser()`** | `GET/POST /users/{id}/edit`, `GET /api/users/{id}/applications` | Sahiplik: `auth.id === target.id` veya `admin`; aksi halde `403` |
| **`requireRole(['admin'])`** | `/admin` ve tüm `/admin/*` rotaları, `/users` `store` / `destroy` | `admin` dışı tüm roller için **`403 Forbidden`** |

### 4. Yönetici Paneli (`/admin`) & Kullanıcıya Özel Sayfalar
* **Admin Paneli ([`AdminController.php`](./src/Controllers/AdminController.php) & [`views/admin/index.php`](./views/admin/index.php)):**
  * [`011_assign_admin_role_to_owner.sql`](./database/migrations/011_assign_admin_role_to_owner.sql) migrasyonu ile proje sahibi **Battal Buğra Karataş (`bugrakaratas@alumni.iu.edu.tr`)** hesabına `admin` rolü atanmıştır.
  * `/admin` üzerinden kullanıcı rolleri ve durumları güncellenebilir, rol atamalı yeni kullanıcı oluşturulabilir, iş ilanları ve başvurular modere edilebilir ve `logs/error.logs` kayıtları incelenebilir.
* **Kullanıcıya Özel Sayfalar ([`DashboardController.php`](./src/Controllers/DashboardController.php)):**
  * **`GET /dashboard`:** Giriş yapan kullanıcının rolüne göre kişisel özetini, kendi başvurularını/ilanlarını ve güncel açık fırsatları listeler.
  * **`GET /my-applications` & `POST /my-applications/{id}/withdraw`:** `student` ve `alumnus` kullanıcılarının kendi başvurularını takip edip geri çekebildiği sayfa.
  * **`GET /my-jobs` & `POST /my-jobs/{id}/*`:** `alumnus`, `faculty` ve `admin` kullanıcılarının kendi açtıkları ilanların durumunu (`active`/`closed`/`draft`/`archived`) yönettiği ve gelen aday başvurularını (`reviewing`/`interview`/`accepted`/`rejected`) değerlendirdiği sayfa.

### 5. Rol Tabanlı Dinamik Navigasyon ([`AuthMiddleware::getNavigationMenu()`](./src/Middlewares/AuthMiddleware.php) & [`views/partials/navbar.php`](./views/partials/navbar.php))
Üst menü (`navbar.php`), aktif kullanıcının rolüne göre yalnızca erişebildiği bağlantıları gösterir:
* **`guest`:** Ana Sayfa, Mezunlar, Kariyer & İlanlar, Hakkında + *Giriş Yap / Kayıt Ol*
* **`student`:** Ana Sayfa, Mezunlar, Kariyer & İlanlar, **Panelim (`/dashboard`)**, **Başvurularım (`/my-applications`)**, **Profilim**, Hakkında + *Çıkış Yap*
* **`alumnus`:** Yukarıdakilere ek olarak **İlanlarım (`/my-jobs`)**, **İlan Yayınla (`/jobs?new=1`)**, **Swagger API**
* **`faculty`:** Ana Sayfa, Mezunlar, Kariyer & İlanlar, **Panelim**, **İlanlarım**, **İlan Yayınla**, **Profilim**, **Swagger API**, Hakkında
* **`admin`:** Yukarıdakilere ek olarak **🛡️ Admin Paneli (`/admin`)** ve **⚙️ Migrasyonlar (`/api/migrations`)**

### 6. Hızlı Test Hesapları (Demo Credentials)
**Yalnızca yerel geliştirmede** (`APP_ENV=development`) `/login` sayfasında tek tıkla doldurulabilen demo hesaplar (parola: **`Alumni2026!`**):
| E-Posta | Rol | Yetki Kapsamı |
| :--- | :---: | :--- |
| `elif.kaya@alumni.iu.edu.tr` | `alumnus` | İlan açma (`/jobs?new=1`, `/my-jobs`) ve diğer ilanlara başvurma |
| `ayse.yilmaz@alumni.iu.edu.tr` | `student` | İlanlara başvurma (`/my-applications`), ilan açmada `403 Forbidden` |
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
## 🧱 Mimari Katmanlar ve Dış Servisler (Layers & Out Services — Hafta 12)

Alumni Tracking System, yalnızca ham MVC ile sınırlı kalmayıp sorumlulukları net biçimde ayıran **5 katmanlı mimari (Layered Architecture)** ve dış dünyaya bağlanan **Dış Servisler (Out Services)** yaklaşımıyla yapılandırılmıştır.

### 1. Uygulama Katmanları (Application Layers)

```mermaid
flowchart TD
    Client["Tarayıcı / Postman İstemcisi"] --> Router["1. Routing & Middleware Layer<br/>(index.php, Core\Router, Auth/Logger/Guardian Middlewares)"]
    Router --> Controller["2. Controller Layer<br/>(AuthController, JobPostingController, AdminController, Api*Controllers)"]
    Controller --> View["3. Presentation / View Layer<br/>(views/*.php, Dinamik Navbar, JSON Response)"]
    Controller --> Service["4. Service Layer<br/>(MailtrapService, PasswordResetService, ExchangeRateService)"]
    Service --> Model
    Controller --> Model["5. Domain / Model & Persistence Layer<br/>(User, JobPosting, JobApplication, Core\Database)"]
    Service --> OutMail["Out Service: Mailtrap.io<br/>(SMTP Sandbox & HTTP API)"]
    Service --> OutFx["Out Service: Frankfurter API<br/>(ECB Döviz Kurları)"]
    Model --> OutDB["Out Service / Storage: SQLite & MySQL 8.0<br/>(Kalıcı Volume Mount)"]
```

| Katman (`Layer`) | Dizin / Sınıflar | Temel Sorumluluğu |
| :--- | :--- | :--- |
| **1. Presentation / View Layer** | `views/**/*.php`, `Core\View`, `Core\Response` | Bootstrap 5 tabanlı HTML sayfalar, `brand.md`/`DESIGN.md` bileşenleri, rol tabanlı dinamik menü (`views/partials/navbar.php`) ve JSON HTTP yanıtları üretir. |
| **2. Routing & Middleware Layer** | `index.php`, `Core\Router`, `src/Middlewares/*` | Gelen HTTP isteğini yakalar; `LoggerMiddleware` (izleme), `AuthMiddleware` (401/403 RBAC), `NotFoundGuardianMiddleware` (404) ve `ServerErrorGuardianMiddleware` (5xx) bekçilerini çalıştırır. |
| **3. Controller Layer** | `src/Controllers/*` | İstek girdilerini alır, yetkilendirme ve model doğrulamalarını tetikler, ilgili servis veya modeli çağırarak uygun View/JSON çıktısını döndürür ("Thin Controllers"). |
| **4. Service Layer** | `src/Services/*` | Birden fazla modeli ilgilendiren orkestrasyonları (`PasswordResetService`: `User` + `PasswordReset` + e-posta) ve **dış servis (`Out Services`)** entegrasyonlarını (`MailtrapService`) uygulama çekirdeğinden izole eder. |
| **5. Model & Persistence Layer** | `src/Models/*`, `Core\Database`, `database/*` | PDO Prepared Statements ile CRUD, veri doğrulama kuralları (`ddd.md`), tablo ilişkileri (`HasMany`, `BelongsTo`) ve şema migrasyonlarını yönetir. |

### 2. Dış Servisler (Out Services)

Sistemin uygulama kodu dışında iletişim kurduğu veya bağımlı olduğu harici servisler (**Out Services**):

| Dış Servis (`Out Service`) | Türü | Entegrasyon Katmanı | Görevi ve Kullanım Senaryosu |
| :--- | :--- | :--- | :--- |
| **Mailtrap (`mailtrap.io`)** | Giden E-Posta / SMTP Sandbox & HTTP API | [`src/Services/MailtrapService.php`](./src/Services/MailtrapService.php) | Yeni kullanıcı kaydında *Hoş Geldiniz*, şifre sıfırlamada *Sıfırlama Bağlantısı & Parola Değişti Bildirimi*, iş başvurusunda *Başvuru Onayı & İlan Sahibi Bildirimi*, admin rol değişikliğinde *Yetki Güncellemesi* ve `/admin` panelinden *Test E-Postası* gönderimi. |
| **Frankfurter API (`api.frankfurter.dev`)** | Döviz Kuru REST API (Avrupa Merkez Bankası referans kurları, API anahtarı gerektirmez) | [`src/Services/ExchangeRateService.php`](./src/Services/ExchangeRateService.php) | İş ilanlarındaki maaşların TRY / USD / EUR karşılıklarını `/jobs`, `/jobs/{id}` ve `GET /api/jobs*` yanıtlarında gösterme; `GET /api/exchange-rates` ve `GET /api/exchange-rates/convert`. Ayrıntılar: [Döviz Kuru Servisi](#exchange-rate-service). |
| **MySQL 8.0 (`db` servisi) / SQLite** | İlişkisel Veritabanı Sunucusu | [`src/Core/Database.php`](./src/Core/Database.php) & [`docker-compose.yml`](./docker-compose.yml) | Konteyner içi (`db` servisi) veya yerel disk (`data/alumni.sqlite`) üzerinde kalıcı veri depolama. |
| **Bootstrap 5 & Swagger UI CDN** | Harici Ön Yüz & API Dokümantasyon Varlıkları | `views/**/*.php`, [`views/swagger.php`](./views/swagger.php) | Tarayıcı arayüz stilleri (`cdn.jsdelivr.net`) ve OpenAPI 3.0 görselleştirme motoru (`unpkg.com`). |

### 3. Mailtrap Entegrasyon Akışı (Out Service Detail)
* **Otomatik Sürücü Seçimi:** `MailtrapService` `.env` dosyasındaki yapılandırmaya göre üç moddan birini otomatik seçer:
  1. **`mailtrap-sandbox-api` / `mailtrap-live-api`:** `MAILTRAP_API_TOKEN` (+ `MAILTRAP_INBOX_ID`) tanımlıysa PHP cURL ile Mailtrap REST API'ye (`sandbox.api.mailtrap.io` / `send.api.mailtrap.io`) gönderim yapar.
  2. **`mailtrap-smtp`:** `MAIL_USERNAME` ve `MAIL_PASSWORD` tanımlıysa Native PHP TCP/STARTTLS soket istemcisiyle doğrudan `sandbox.smtp.mailtrap.io:2525` üzerinden `AUTH LOGIN` ile e-posta gönderir.
  3. **`log-fallback`:** Kimlik bilgileri henüz `.env` içine eklenmemişse uygulamayı çökertmeden e-postaları `logs/mail.log` dosyasına arşivler.
* **Yönetim & Test Uç Noktaları:**
  * Web Admin Paneli: `/admin` → **📧 Mailtrap (Out Service)** sekmesi (`POST /admin/mail/test`)
  * REST API (Admin): `GET /api/mail/status` ve `POST /api/mail/test` ([Swagger UI](/api/swagger))

<a id="password-reset-flow"></a>
### 4. Şifre Sıfırlama Akışı (Reset Password — Service Layer Örneği)

Şifre sıfırlama, servis katmanının neden var olduğunu gösteren tipik bir orkestrasyondur: tek bir işlem **iki modeli** (`User`, `PasswordReset`) ve **bir dış servisi** (`MailtrapService`) birlikte kullanır. Bu mantık [`PasswordResetService`](./src/Services/PasswordResetService.php) içinde toplanmıştır; `AuthController` yalnızca isteği alıp yanıtı üretir ve Web ile REST API aynı servisi paylaşır.

| Adım | Web Rotası | REST API | Ne Olur? |
| :--- | :--- | :--- | :--- |
| 1. Talep | `GET/POST /forgot-password` | `POST /api/auth/forgot-password` | Kullanıcı aktifse eski token'lar iptal edilir, yeni token üretilir ve `APP_URL/reset-password?token=...` bağlantısı Mailtrap ile gönderilir. Yanıt her durumda aynıdır. |
| 2. Bağlantı | `GET /reset-password?token=...` | — | Token geçerliyse yeni parola formu, değilse *"Bağlantı geçersiz veya süresi dolmuş"* ekranı gösterilir. |
| 3. Yeni Parola | `POST /reset-password` | `POST /api/auth/reset-password` | Parola kuralı doğrulanır, `users.password_hash` güncellenir, token kullanılmış sayılır, *"Parolanız Değiştirildi"* e-postası gönderilir ve `/login?reset=1` sayfasına yönlendirilir. |

**Güvenlik kuralları** ([ddd.md Bölüm 9.6](./ddd.md#password-reset-rules)):
* **Hesap gizliliği:** E-posta kayıtlı olsun ya da olmasın aynı mesaj döner; dışarıdan kimin kayıtlı olduğu öğrenilemez.
* **Token:** 256 bit rastgele; veritabanında yalnızca SHA-256 özeti (`password_resets.token_hash`) saklanır. 60 dakika geçerli ve tek kullanımlıktır; yeni talep eski bağlantıları geçersiz kılar.
* **İstek sınırlama:** Aynı hesap için 60 saniyede en fazla 1 e-posta.
* **Bağlantı güvenliği:** Link `Host` başlığından değil `.env` içindeki `APP_URL` değerinden üretilir (Host Header Injection koruması).
* **Hesap durumu:** `suspended` hesaplara e-posta gönderilmez ve parolaları değiştirilemez.
* **Veritabanı:** `012_create_password_resets_table.sql`; tablo `PasswordReset::ensureTable()` ile ilk kullanımda otomatik oluşturulur, bekleyen `007` tohum veri migrasyonunu tetiklemez.


<a id="exchange-rate-service"></a>
### 5. Döviz Kuru Servisi (Frankfurter / ECB — Görev 6: İkinci Dış Servis)

İş ilanları maaşı `TRY`, `USD` veya `EUR` olarak kaydedebildiği için, farklı para birimindeki ilanları karşılaştırmak zordur. [`ExchangeRateService`](./src/Services/ExchangeRateService.php), [Frankfurter API](https://frankfurter.dev) üzerinden **Avrupa Merkez Bankası (ECB)** referans kurlarını alır ve her maaşın diğer iki para birimindeki yaklaşık karşılığını gösterir.

* **Neden Frankfurter?** Ücretsiz, açık kaynak, **API anahtarı veya hesap gerektirmez**; projeyi klonlayan herkes ek ayar yapmadan çalıştırabilir. Kaynak resmi ECB verisidir (TRY dahil).
* **Nerede Görünür?**
  * `/jobs` ilan kartlarında maaşın altında `💱 ≈ $1.020–$1.480 · €940–€1.360` satırı.
  * `/jobs/{id}` ilan detayında her para birimi ayrı satırda, kur tarihi ve kaynak bilgisiyle.
  * `GET /api/jobs` ve `GET /api/jobs/{id}` yanıtlarında `salary_converted` alanı.
* **REST API ([Swagger UI](/api/swagger) → `ExternalServices`):**
  * `GET /api/exchange-rates` → `{"base":"EUR","date":"...","rates":{"EUR":1,"TRY":...,"USD":...},"source":"live|cache|stale-cache"}`
  * `GET /api/exchange-rates/convert?amount=45000&from=TRY&to=USD` → çevrilmiş tutar, kur ve kur tarihi (`422` geçersiz girdi, `503` servis yok).
* **Dayanıklılık (Resilience):**

  | Durum | Davranış | `source` |
  | :--- | :--- | :--- |
  | Önbellek taze (< 6 saat) | Dış servise gidilmez, `data/cache/exchange_rates.json` kullanılır | `cache` |
  | Önbellek eski | Frankfurter'dan yeni kur alınır ve önbelleğe yazılır (5 sn zaman aşımı) | `live` |
  | Servis çökük, önbellekte kur var | Son bilinen kur kullanılır, ilan detayında uyarı gösterilir | `stale-cache` |
  | Servis çökük, önbellek boş | Çeviri gösterilmez, sayfa normal çalışır; API `503` döner | `unavailable` |

  Başarısız bir istekten sonra **5 dakika** tekrar denenmez; böylece servis çöktüğünde sayfalar her istekte 5 saniye beklemez. Hiçbir ilanda maaş yoksa dış servise hiç istek atılmaz. Her canlı istek `logs/exchange.log` dosyasına kaydedilir.
* **Ön Koşul — Migrasyon `008` & `009`:** Hafta 06'da talimat gereği oluşturulup bekletilen bu iki migrasyon Hafta 12'de uygulandı. Uygulanmadan önce `job_postings` tablosunda maaş ve çalışma ortamı sütunları, `job_applications` tablosunda CV/portfolyo sütunları bulunmadığından ilan yayınlama ve başvuru `500` hatası veriyordu.
* **Veri Bütünlüğü:** Veritabanında maaş daima **orijinal para birimiyle** saklanır; çeviri yalnızca gösterim içindir ve kaydedilmez ([ddd.md Bölüm 9.2 - Kural 10](./ddd.md)).
* **Yapılandırma (`.env`, opsiyonel):** `EXCHANGE_RATE_API_URL` (vars. `https://api.frankfurter.dev/v1`) ve `EXCHANGE_RATE_CACHE_TTL` (vars. `21600` saniye).

---

<a id="deployment-section"></a>
## 🚀 Canlıya Alma (Deployment) ve CI/CD — Hafta 13

Sistem, **DigitalOcean** üzerindeki bir sanal sunucuya (Droplet) kurulan **Coolify** paneli ile canlıya alınmıştır. GitHub'daki `main` dalına yapılan her `git push`, Coolify tarafından otomatik olarak algılanır; uygulama yeniden derlenir ve birkaç dakika içinde canlıda görünür (**Continuous Deployment**).

👉 **Canlı adres:** [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io)

### 1. Neden Bu Yol? (Hocanın İki Seçeneği)
| Seçenek | Değerlendirme | Karar |
| :--- | :--- | :--- |
| **Render.com (Free) + TiDB Cloud** | Ücretsiz; ancak free planda kalıcı disk yok, bu yüzden veritabanı harici bir MySQL servisine (TiDB) taşınmalı. Uygulama bir süre ziyaret almazsa uyur. | ❌ |
| **DigitalOcean / Hetzner + Coolify (Paid)** | `docker compose`/Dockerfile ile birebir aynı ortam, kalıcı disk ile SQLite verisi korunur ("The Forgetting Test" canlıda da geçer), GitHub App ile push'ta otomatik deploy. | ✅ |

### 2. Altyapı (Infrastructure)
| Bileşen | Seçim |
| :--- | :--- |
| **Sunucu** | DigitalOcean Droplet · Basic / Regular · 1 vCPU · 1 GB RAM · 25 GB SSD · London (LON1) · Ubuntu 24.04 LTS |
| **Bellek desteği** | 2 GB swap dosyası (Coolify'ın 2 GB önerisi, 1 GB RAM + swap ile karşılandı) |
| **Erişim** | Yalnızca SSH anahtarı (ed25519), parola ile giriş yok |
| **Deploy paneli** | Coolify v4 (sunucunun kendisinde, "This machine"), Traefik reverse proxy |
| **Kaynak** | GitHub App (`alumni-coolify`) · yalnızca `tegmenbugo/alumni` reposuna okuma izni · webhook ile otomatik deploy |
| **Build** | `Dockerfile` (PHP 8.3 + Apache), port `80` |
| **Kalıcı veri** | Docker volume → `/var/www/html/data` (`alumni.sqlite`) |
| **Alan adı & HTTPS** | Coolify'ın ürettiği ücretsiz `*.sslip.io` adresi (IP tabanlı). Domain `https://` olarak tanımlanınca Coolify (Traefik) **Let's Encrypt** sertifikasını kendisi alır ve yeniler; `http://` istekleri `https://`'e yönlendirilir. `APP_URL` de `https://` adresiyle güncellenmiştir. |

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

### 3. Deploy Adımları (Tekrar Üretilebilir Kurulum)
1. **SSH anahtarı** (yerel makine): `ssh-keygen -t ed25519 -C "alumni-digitalocean"` → açık anahtar Droplet oluşturulurken eklenir.
2. **Droplet:** Ubuntu 24.04, Basic/Regular 1 GB, SSH Key ile kimlik doğrulama.
3. **Swap** (sunucuda):
   ```bash
   fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile && echo '/swapfile none swap sw 0 0' >> /etc/fstab
   ```
4. **Coolify kurulumu** (sunucuda): `curl -fsSL https://cdn.coollabs.io/coolify/install.sh | sudo bash` → `http://SUNUCU_IP:8000` üzerinden admin hesabı.
5. **Coolify → Sources → GitHub App** oluşturulup yalnızca bu repoya kurulur.
6. **Project → production → New Resource → Git Repository (with GitHub App)** → repo `tegmenbugo/alumni`, branch `main`, **Build Pack: Dockerfile**, port `80`.
7. **Persistent Storage:** volume → `/var/www/html/data`.
8. **Environment Variables** (gizli değerler yalnızca Coolify panelinde tutulur, Git'e girmez):

   | Değişken | Değer / Açıklama |
   | :--- | :--- |
   | `RUN_MIGRATIONS` | `true` → konteyner açılırken `php migrate.php` çalışır |
   | `APP_ENV` / `APP_DEBUG` | `production` / `false` (hata detayları ziyaretçiye gösterilmez) |
   | `APP_URL` | Canlı adres (şifre sıfırlama ve e-posta bağlantıları için) |
   | `DB_CONNECTION` / `DB_DATABASE` | `sqlite` / `/var/www/html/data/alumni.sqlite` |
   | `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | Gönderici bilgileri |
   | `MAILTRAP_API_TOKEN` / `MAILTRAP_INBOX_ID` | 🔒 Gizli — yalnızca Coolify'da |
9. **Deploy** → ilk kurulumda boş veritabanına 12 migrasyon sırayla uygulanır.

### 4. CI/CD: Push → Canlı
```text
git push origin main  →  GitHub webhook  →  Coolify yeni commit'i çeker  →  docker build  →  rolling update  →  canlı
```
* **Doğrulama:** Ana sayfa alt bilgisine eklenen "🚀 Canlı sürüm · DigitalOcean + Coolify · GitHub'a her push'ta otomatik deploy" satırı (`2d1bd64`) yalnızca `git push` ile, Coolify'a dokunulmadan canlıya çıktı (push 11:05:01 → canlıda 11:05:57, yaklaşık **1 dakika**; Docker katman önbelleği sayesinde ilk deploy'dan hızlı).
* Coolify **rolling update** yapar: yeni konteyner ayağa kalkmadan eskisi kapatılmaz; veritabanı volume'da olduğu için deploy'lar veriyi silmez.

#### CI (GitHub Actions) · Healthcheck · Yedekleme
```text
git push ─┬─▶ GitHub Actions (CI): php -l + çeviri denetimi  →  Docker imajı (APP_ENV=production, boş DB)  →  320+ uçtan uca test
          └─▶ Coolify (CD): deploy öncesi DB yedeği → migrasyonlar → HEALTHCHECK "healthy" → trafiğe alınır
```
* **CI** ([`.github/workflows/ci.yml`](./.github/workflows/ci.yml)): Her push ve pull request'te tüm PHP dosyaları `php -l` ile denetlenir, ardından [`tests/e2e/run.sh`](./tests/e2e/run.sh) Docker imajını canlıyla aynı ayarlarla başlatıp şu testleri koşar:
  * `security.sh` (49): yetki kontrolleri, demo parolaları, brute-force kilidi, CSRF, çerez ve başlıklar
  * `ux.sh` (43): başvuru kuralları (mükerrer `409`, geri çekip yeniden gönderme), aday listesi gizliliği, taslak ilanlar, ana sayfa, filtreler, rol bazlı navbar
  * `profile.sh` (32): rehber filtreleri ve sıralama, profil alanlarının doğrulanması (LinkedIn/GitHub alan adı, biyografi sınırı, başkasına ait e-posta), profil sayfası, yetkisiz düzenleme/silme kontrollerinin gizlenmesi
  * `i18n.sh` (27): Türkçe varsayılan, TR/EN geçişi ve çerez, parametrelerin korunması, İngilizce sayfalar ve hata/doğrulama mesajları, çerezsiz API'nin Türkçe kalması
  * `ops.sh` (20): healthcheck, yedek alma/indirme, yedeklerin web'den erişilemezliği, admin menüsü, admin'in kendi hesabını silememesi
  * `flows.sh`: ilan düzenleme/silme, başvuru geri çekme, sayfalama, hesap ayarları, e-posta doğrulama
  * `mentors.sh` (28): mentorluk: kimin mentor olabileceği (öğrenci olamaz), konu kuralları (en az 1, en fazla 5), profil rozeti, rehber ve API filtreleri, pasif hesapların listelenmemesi
  * `messages.sh` (29): site içi mesajlaşma: gönderme, okunmamış rozeti, başkasının konuşmasının açılamaması, HTML kaçışı, pasif hesaplar, hesap silinince mesajların silinmesi, spam sınırı (`429`)

  GitHub Actions'ta başarısız her test, adı ve beklenen/gelen değerle birlikte çalışmanın özetine ve bildirim e-postasına "annotation" olarak yazılır.

  Aynı komut yerelde de çalışır: `bash tests/e2e/run.sh`.
* **Healthcheck:** `GET /api/health` artık yalnızca "çalışıyorum" demiyor; veritabanına `SELECT 1` gönderir ve `data/` klasörünün yazılabilir olduğunu kontrol eder, sorun varsa `503` döner. Dockerfile'daki `HEALTHCHECK` her 30 saniyede bir bunu çağırır. Coolify yeni sürümü ancak *healthy* olduğunda trafiğe alır: deploy sırasındaki kısa `502`'ler biter ve bozuk bir sürüm canlıya çıkmaz.
* **Yedekleme** ([`BackupService`](./src/Services/BackupService.php)): Bütün veri tek bir SQLite dosyasında olduğu için `VACUUM INTO` ile çalışan sistemden tutarlı kopyalar alınır (`data/backups/`):
  * **pre-deploy:** Her deploy'da migrasyonlardan önce otomatik alınır (son 7 saklanır).
  * **daily:** Coolify *Scheduled Task* ile her gün `php bin/backup-db.php daily` çalışır (son 14 saklanır).
  * **manual:** Admin paneli → **💾 Yedekler** sekmesinden alınır (son 10 saklanır). Yedek buradan indirilip sunucu dışında saklanabilir.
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
* Gizli bilgiler (`.env`, Mailtrap token) Git'te değil, yalnızca Coolify ortam değişkenlerinde.
* Demo hesaplardan admin hesabının parolası canlıya çıktıktan hemen sonra şifre sıfırlama akışıyla (Mailtrap) değiştirildi; herkese açık demo parolası admin için geçersiz.
* Sunucuya yalnızca SSH anahtarıyla girilir.
* **Canlı ortam güvenlik denetimi** (ddd.md Bölüm 9.7–9.8):
  * `/api/users` ve `/api/applications` uçlarına yetki kontrolleri eklendi. Önceden giriş yapmadan kullanıcı silinebiliyor ve değiştirilebiliyordu. Artık yazma işlemleri yalnızca hesabın sahibi veya admin tarafından yapılabilir, ziyaretçilere e-posta adresleri gösterilmez.
  * Herkese açık demo parolaları (`Alumni2026!`, `Secret123`) canlıda hiçbir hesapta geçerli değil. Eski kod bu parolayı ilk girişte hesaba kalıcı olarak kaydettiği için bazı hesaplar bununla açılabiliyordu. Demo kartları yalnızca yerelde görünür.
  * **Brute-force koruması:** Bir e-posta için 15 dakikada 5 hatalı denemeden sonra giriş 15 dakika kilitlenir (`429`).
  * **CSRF koruması:** Tüm formlar (20 adet) gizli token taşır; API'ye başka sitelerden yapılan tarayıcı istekleri reddedilir.
  * Oturum çerezi `HttpOnly`, `SameSite=Lax` ve HTTPS'te `Secure`; `nosniff`, `X-Frame-Options` ve HSTS güvenlik başlıkları eklendi.
  * **Dosya erişimi beyaz listeye alındı:** Önceden canlı veritabanı dosyası (`/data/alumni.sqlite`), loglar ve `.example.env` indirilebiliyor, `migrate.php` ve `seed.php` web'den çalıştırılabiliyordu. Artık yalnızca `/assets` ve favicon doğrudan sunuluyor; betikler yalnızca komut satırından çalışıyor.
  * Docker'da `APP_ENV=production` ve boş veritabanıyla 49 adımlık uçtan uca güvenlik testiyle doğrulandı.
* **Kullanıcı deneyimi iyileştirmeleri (dış geri bildirim):**
  * Başvurulan ilanda form yerine **"Bu ilana başvurdunuz · Durum"** kartı gösteriliyor. Mükerrer başvuru artık `500` değil, web'de bilgi mesajı, API'de `409` döndürüyor. Geri çekilen başvuru yeniden gönderilebiliyor ve CV/portfolyo linkleri artık kaydediliyor.
  * İlan detayındaki aday listesi yalnızca ilan sahibine ve admin'e görünüyor (önceden herkese açıktı). Taslak ilanlar ziyaretçilerden gizlendi.
  * Mobilde ilan başlığının altında **"Başvuruya Git / Başvuru Durumum"** kısayolu var.
  * Tüm formlarda **çift tıklama koruması** var: buton "⏳ İşleniyor..." durumuna geçiyor.
  * Ana sayfada giriş yapan kullanıcıya rolüne göre butonlar (*Panelime Git*, *Yeni İlan Yayınla*) ve **son eklenen 3 ilan** vitrini gösteriliyor.
  * İlanlarda tek tıkla **hızlı filtre etiketleri** var (Staj, Tam Zamanlı, Uzaktan...).
  * Tüm sayfalarda **ortak footer** kullanılıyor (`views/partials/footer.php`).
  * **Navbar sadeleştirildi:** Admin hesabında 11 öğe iki satıra taşıyordu. Artık tek satırda ana sayfalar (Ana Sayfa, Mezunlar, Kariyer & İlanlar, Hakkında), admin için **⚙ Yönetim** açılır menüsü (Admin Paneli, Migrasyonlar, Swagger), **İlan Yayınla** butonu ve **kullanıcı menüsü** (Panelim, Profilim, İlanlarım, Başvurularım, Çıkış) var. 992–1199 px arasında yalnızca simgeler gösteriliyor; mobilde menüler satır olarak açılıyor.
  * **Görsel kimlik tazelendi:** Ana sayfa hero'su Beyazıt Kapısı fotoğrafıyla yeniden tasarlandı (metin solda, koyu geçiş, altın vurgulu başlık ve buton). Başlıklarda serifli **Fraunces**, gövdede **Inter** kullanılıyor; palete akademik altın (`#c9a24b`) eklendi. Ana sayfa metinleri kullanıcıya göre yeniden yazıldı (teknik kartların yerine "Profiller & Mentorluk", "Farklı Şirket" istatistiği). Ayrıntılar: [brand.md](./brand.md).
  * **İlan ve başvuru akışı (ikinci geri bildirim turu):** İlan sahibi ilanını web'den düzenleyip silebiliyor (`/my-jobs/{id}/edit`), yeni ilan formunda son başvuru tarihi seçilebiliyor, ilan kartının tamamı tıklanabiliyor ve başvuru ilan detayından geri çekilebiliyor. Durumlar her yerde okunur etiketlerle ("Başvuru Alındı", "Yayında") gösteriliyor; silme ve geri çekme işlemleri sitenin kendi onay penceresiyle soruluyor, başarı bildirimleri 5 saniye sonra kapanıyor.
  * **Listeler ve profiller:** `/jobs`, `/users` ve admin sekmelerinde sayfalama; `/jobs`'ta sonuç sayacı ve "Tümünü Temizle"; admin'de kullanıcı/ilan araması ve rol/durum filtresi; tablolar mobilde kart görünümüne geçiyor. Mezun profilinde yetenek rozetleri ve mezunun yayındaki ilanları; kayıt formunda canlı parola kuralları; panelde eksik profil hatırlatması.
  * **Şirket logoları:** İlan kartlarında, ana sayfa vitrininde, ilan detayında, mezun rehberinde, profilde ve panellerde, veride geçen şirketlerin gerçek logoları gösteriliyor (McKinsey & Company, QNB Finansbank, Trendyol, Hepsiburada, İstanbul Üniversitesi, Akadal Technology, Microsoft, Türkiye İş Bankası, Tümosan, Trakya Birlik, Fiskobirlik, BMO, Chobani). Microsoft (Dublin), İş Bankası (Kartal Dragos Şubesi) ve Tümosan (Konya) logolu örnek ilanlar migrasyon 016 ile eklendi; bunlar şirketlerin gerçek ilanları değildir, adlarında "(Demo)" eki ve açıklamalarında tanıtım notu bulunur. Aylık maaşlar migrasyon 017 ile eklendi (5.200 EUR, 110.000 TRY, 53.450 TRY). Logosu olmayan şirketler baş harf monogramıyla görünüyor. Logo duvarı yok; footer'da logoların ilgili şirketlere ait olduğu belirtiliyor.
  * **Site içi mesajlaşma:** Başkasının profilinde "Mesaj Gönder" butonu, `/messages` gelen kutusu (en yeni konuşma üstte, okunmamışlar vurgulu) ve sohbet balonlu konuşma sayfası (Ctrl/⌘ + Enter ile gönderme, "Gönderildi / Okundu" bilgisi). Okunmamış mesaj sayısı navbar'daki simgede ve mobilde ☰ butonunda görünüyor. Mesajlar e-postayla değil site içinde iletiliyor (canlı e-posta test kutusuna gidiyor); kullanıcı başına 10 dakikada 20 mesaj sınırı var, hesap silinince mesajları da siliniyor. Kurallar: [ddd.md Bölüm 9.14](./ddd.md#messaging-rules).
  * **Mentorluk:** Mezun ve akademisyenler profil düzenleme ekranından "Öğrencilere mentorluk yapabilirim" seçeneğini açıp en fazla 5 konu seçebiliyor (CV ve başvuru, mülakat hazırlığı, staj bulma, finans ve bankacılık ...). Profilde altın renkli "Mentor" rozeti ve konular, başkasının profilinde "Mentorluk iste" (mesaj) butonu görünüyor. Mezun rehberinde "Sadece mentorlar" ve konu filtresi var (`/users?mentor=1`, `/users?topic=cv`, API'de de aynı). Ana sayfa kartı mentor sayısını gösteriyor. Kurallar: [ddd.md Bölüm 9.15](./ddd.md#mentor-rules).
  * **Öğrenci / Mezun etiketi mezuniyet yılından:** Mezuniyet yılı 2026 veya öncesi olan öğrenci hesapları "Mezun", gelecek bir yıl yazan mezun hesapları "Öğrenci" olarak düzeltildi. Kural kayıtta, profil ve admin güncellemelerinde uygulanıyor; yeni yıla girildiğinde öğrenciler kendiliğinden mezuna dönüyor ([ddd.md Bölüm 9.16](./ddd.md#graduation-role-rules)). İngilizce arayüzde Türkçe karakterli il ve ilçe adları karaktersiz yazılıyor (Eskisehir, Kadikoy, Besiktas).
  * **Etkinlikler:** Navbar'daki "Topluluk" menüsünde "Etkinlikler" sayfası (`/events`): mezun buluşması, kariyer günü, seminer ve atölyeler lacivert tarih karolu kartlarla, yaklaşan ve geçmiş olarak listeleniyor; türe göre filtre ve giriş yapanlar için "Katılacaklarım". Etkinlik sayfasında "Katılacağım" butonu, kontenjan çubuğu, katılımcılar (yalnızca giriş yapanlara), çevrim içi bağlantı (yalnızca katılımcılara) ve "Takvime ekle (.ics)". Etkinliği akademisyen ve admin oluşturuyor, düzenliyor, iptal ediyor veya siliyor. Ana sayfada en yakın 3 etkinlik gösteriliyor. Migrasyon 024 kurgusal demo akademisyen adına 5 örnek etkinlik ekliyor ([ddd.md Bölüm 9.17](./ddd.md#event-rules)).
  * **Duyurular:** "Topluluk" menüsünde "Duyurular" sayfası (`/announcements`): burs, kariyer, akademik ve genel duyurular; sabitlenen duyurular altın çizgiyle en üstte. Kategori filtresi, arama ve sayfalama; duyuru sayfasında yazan, tarih ve isteğe bağlı "Ayrıntılar" bağlantısı. Akademisyen ve admin yayınlıyor, düzenliyor, sabitliyor veya siliyor. Ana sayfada "Mezun Ağından Haberler" bölümü son 3 duyuruyu gösteriyor. Migrasyon 025 kurgusal demo akademisyen adına 4 örnek duyuru ekliyor ([ddd.md Bölüm 9.19](./ddd.md#announcement-rules)).
  * **Geri bildirim turu (tasarım ve güven):** 403/404 sayfaları navbar, footer ve lacivert-altın başlıkla sitenin diline uyarlandı (404'teki "Durdur" artık otomatik yönlendirmeyi gerçekten durduruyor). İlan, etkinlik, duyuru ve profil sayfalarında gezinme yolu (breadcrumb, arama motorları için yapılandırılmış veriyle). Telefonda "Ana Ekrana Ekle" için PWA manifest ve kapı simgeli ikonlar. Yazdırma / PDF görünümü (menü, butonlar ve footer gizlenir). Footer'da GitHub Issues'a "Hata Bildir / Öneri" bağlantısı. Hakkında sayfasında altyapı ve güvenlik kartları. Ana sayfaya şirket logo şeridi bilinçli olarak eklenmedi: demo ilanlardaki gerçek şirket logoları bir iş birliği varmış gibi görünürdü (bkz. [brand.md](./brand.md)).
  * **İlk izlenim:** Ana sayfada menü hero fotoğrafının üzerinde saydam başlıyor ve kaydırınca beyaza dönüyor. Fotoğraflar yavaşça yakınlaşıyor (Ken Burns), hero yazıları ilk açılışta sırayla beliriyor. Lacivert bir bantta gerçek mentorların kartları ("Deneyimini paylaşan mezunlarla tanışın") gösteriliyor. "Neler sunuyoruz" bölümündeki simgeli üç kart, altın çerçeveli kampüs fotoğrafı ve numaralı satırlardan oluşan editoryal bir düzene çevrildi. İstatistik şeridindeki sayılar yeniden sıfırdan sayarak artıyor (şerit yeniden tasarlandığından beri çalışmıyordu).
  * **Hero fotoğraf geçişi:** Ana sayfa hero'sunda altı kampüs fotoğrafı (Beyazıt Kapısı, Rektörlük, kampüsten Süleymaniye, altın harfli İstanbul Üniversitesi cephesi, Süleymaniye ve Haliç, gece Beyazıt Kulesi) 4 saniyede bir yumuşak geçişle değişiyor; mobilde küçük sürümler yükleniyor, hareket azaltma tercihinde tek fotoğraf gösteriliyor.
  * Sitenin tamamında emojiler yerine **Bootstrap Icons** kullanılıyor: navbar, footer, sayfa başlıkları, kartlar, butonlar ve formlar. İkon konulamayan yerlerden (`<option>`, placeholder) emojiler kaldırıldı, "⏳ Kaydediliyor..." gibi yükleniyor metinleri dönen simgeye (spinner) çevrildi. Rol ve başvuru durumu rozetleri sade metin. Her işletim sisteminde aynı görünüyor.
  * "Yeni Mezun Kaydı" butonu yalnızca admin'e gösteriliyor (önceden herkese görünüyordu, form ise yalnızca admin için çalışıyordu).
* **Türkçe / İngilizce arayüz (dış geri bildirim 7):**
  * Navbar'daki **🇹🇷 / 🇬🇧 bayrak seçicisi** (SVG; her cihazda aynı görünür) ile tüm arayüz İngilizceye geçiyor: 18 sayfa, navbar ve footer, rozetler, filtreler, bildirimler, form doğrulama hataları ve 403/404 sayfaları. Seçim bir yıl boyunca çerezde hatırlanıyor; hiçbir sayfa adresi değişmedi (`?lang=en` yalnızca geçiş için kullanılıyor, ardından adres temizleniyor).
  * **Türkçe hiç değişmedi:** Çeviri anahtarı Türkçe metnin kendisi (`__('Mezun Rehberi')`). Dil Türkçeyken metin olduğu gibi döner; çevirisi olmayan bir metin İngilizcede Türkçe görünür, sayfa asla bozulmaz. Geliştirme sırasında 83 Türkçe sayfanın HTML çıktısı (5 rol) değişiklik öncesiyle **bayt bayt karşılaştırıldı: fark yok.**
  * **Mobilde** bayraklar menüyü açmaya gerek kalmadan üst çubukta, ☰ düğmesinin yanında görünüyor (320 px'e kadar tek satır).
  * **İki dilli ilanlar:** İlan yayınlarken isteğe bağlı "İngilizce sürüm" alanları (başlık, iş tanımı, nitelikler) doldurulabiliyor (migrasyon `015`). İngilizce arayüzde bu metinler, boşsa orijinal metin gösteriliyor. Demo ilanların İngilizce metinleri hazır. İlan konumlarındaki yer adları da çevriliyor ("Berlin, Almanya" → "Berlin, Germany").
  * Varsayılan dil Türkçe; tarayıcı dili otomatik algılanmıyor. Kullanıcı içeriği (ilan metinleri, biyografiler) ve veritabanı değerleri yazıldığı dilde kalıyor; "Tam Zamanlı", "Hibrit" gibi sabit değerler ise gösterimde çevriliyor.
  * API JSON yanıtları ve e-postalar Türkçe. Ortak doğrulama mesajları, tarayıcıda dil çerezi varsa İngilizce dönüyor.
  * Altyapı: [`App\Core\Lang`](./src/Core/Lang.php), `__()` / `__js()` ([`src/Core/helpers.php`](./src/Core/helpers.php)), sözlük [`lang/en.php`](./lang/en.php) (700 metin). [`tests/i18n/check.php`](./tests/i18n/check.php) CI'da çalışıyor: kodda işaretlenip sözlükte karşılığı olmayan bir metin kalırsa build başarısız oluyor.
* **Mezun profilleri ve rehber (dış geri bildirim 4):**
  * Veritabanında 2. haftadan beri duran `profiles` tablosu arayüze bağlandı. Kullanıcılar profil düzenleme ekranından **kısa biyografi, şehir, LinkedIn ve GitHub** bilgilerini ekleyebiliyor. Profil sayfasında "Hakkında" bölümü ve LinkedIn/GitHub butonları görünüyor; profili boş olan kullanıcıya "Profili Tamamla" çağrısı çıkıyor.
  * Mezun rehberine **rol** (Mezunlar / Öğrenciler / Akademisyenler), **mezuniyet yılı** ve **bölüm** filtreleri eklendi; seçim değişince filtre hemen uygulanıyor. Daha önce görünüp çalışmayan **sıralama** (en yeni, isim A–Z, mezuniyet yılı) artık çalışıyor. Aynı filtreler `GET /api/users?role=&year=&department=&sort=` ile API'de de kullanılabiliyor.
  * Bağlantılar doğrulanıyor: LinkedIn alanına yalnızca `linkedin.com`, GitHub alanına yalnızca `github.com` adresi girilebiliyor.
  * Profilde e-postayı başka birinin adresiyle değiştirmek artık `500` yerine anlaşılır bir hata veriyor. Düzenle ve sil butonları yalnızca yetkisi olana görünüyor; admin kendi hesabını silemiyor.
* **Canlıya özel kısıtlamalar** (`APP_ENV=production`): ana sayfadaki *Geliştirici & Mimari Kontrol Paneli* yalnızca admin'e görünür; `/api/test-500` ve `/api/migrations` ziyaretçiye `401` döner (ddd.md Bölüm 8.3). Yerel geliştirmede hepsi açıktır.
* **Gerçek veriler:** Ana sayfa istatistikleri (kullanıcı sayısı, aktif ilan sayısı, mezuniyet yılı aralığı) sabit metin yerine veritabanından okunur. Canlı tanıtım için `013_seed_demo_job_postings.sql` ile 4 örnek ilan (kurgusal şirketler, TRY / USD / EUR maaşlı) eklenir.
* **Maliyet:** Droplet aylık ~6 $, DigitalOcean'ın 5 $ başlangıç kredisiyle karşılanır. Dönem sonunda Droplet **silinir** (kapatmak ücretlendirmeyi durdurmaz).

---

## 🗓️ Dönem Yol Haritası (Fourteen Weeks Roadmap)

* [x] **Week 01:** Project inception & fundamentals, repository setup, stack selection & justification.
* [x] **Week 02:** Routing — the doors of the system (GET endpoints: `/Alumni`, `/hello`, `/hello/{name}`, `/sum/{n1}/{n2}`, `/about`, `/`).
* [x] **Week 03:** HTTP methods & CRUD on `/api/users` (GET, POST, PUT, PATCH, DELETE) + Swagger UI at `/api/swagger`.
* [x] **Week 04:** MVC architecture (Decoupled Front Controller, Router, Controllers [UserController & ApiUserController], Models [PDO User], Views, and synchronized Swagger UI).
* [x] **Week 05:** Database & ORM — Data Design Documentation (`ddd.md`), Docker Compose Database Service (`db`), Environment Variables (`.env` vs `.example.env`), Migration Engine (`migrate.php`), and passing "The Forgetting Test".
* [x] **Week 06:** Database integration & multi-table relationships — Updated `job_postings` table in `ddd.md`, created `008_update_job_postings_table.sql` migration (pending/unmigrated), and implemented `JobPosting` & `JobApplication` relational models with `User` relationships.
* [x] **Week 07:** Business Rules, Validation Contract, Logger Middleware, 404 & 5xx Guardians, Persistent File Logging (`logs/error.logs`), Generic 404 Page & Invalid Request Redirect.
* [x] **Week 08:** Feature Branching Workflow (`git checkout -b feature/homepage-design` & return to `main`), Modern Alumni Portal Homepage, Brand Identity Guidelines ([brand.md](./brand.md)) & Design System Specification ([DESIGN.md](./DESIGN.md) via VoltAgent standard).
* [x] **Week 09:** Authorization, Registration, Login/Logout, AuthMiddleware, Admin Panel, Dynamic Navigation, User-Specific Pages & Auth README — Complete RBAC (`ddd.md` Sec 8), Bcrypt `password_hash`, `AuthController` (`/register`, `/login`, `/logout`, `/api/auth/*`), `AuthMiddleware` (session, RBAC, job/application & ownership guards), `AdminController` (`/admin` + owner `admin` assignment), `DashboardController` (`/dashboard`, `/my-jobs`, `/my-applications`), Dynamic Role-Based Navbar (`views/partials/navbar.php`), `views/errors/403.php`, migrations `010`–`011`, and `#auth-section` in `README.md`.
* [x] **Week 10:** Views & front-end integration — *covered in Week 08 & Week 09:* modern portal homepage and redesign of all pages per [brand.md](./brand.md) & [DESIGN.md](./DESIGN.md) (Week 08), role-based dynamic navbar (`views/partials/navbar.php`) and user-specific pages `/dashboard`, `/my-jobs`, `/my-applications` (Week 09).
* [x] **Week 11:** Authentication & authorization — *covered in Week 09:* registration, login/logout, Bcrypt passwords, `AuthMiddleware` RBAC & ownership guards, admin panel and `ddd.md` Section 8 authorization matrix.
* [x] **Week 12:** Service Layers & Out Services — Added **Layers** & **Out Services** architecture documentation in `README.md`, implemented [`src/Services/MailtrapService.php`](./src/Services/MailtrapService.php) (native SMTP + Sandbox HTTP API + log fallback), integrated welcome, job application, role-change, and admin test emails (`/admin#mail-tab`, `/api/mail/status`, `/api/mail/test`), and a **Reset Password** flow via [`PasswordResetService`](./src/Services/PasswordResetService.php) (`/forgot-password`, `/reset-password`, `/api/auth/forgot-password`, `/api/auth/reset-password`, `password_resets` table, migration `012`), and a second out service: **Frankfurter (ECB) exchange rates** via [`ExchangeRateService`](./src/Services/ExchangeRateService.php) for salary conversion (`/api/exchange-rates`, `/api/exchange-rates/convert`). Migrations `008` and `009` (created but intentionally left pending in Week 06) were applied, fixing job posting and job application (HTTP 500 on missing columns).
* [x] **Week 13:** Deployment & CI/CD — live on a DigitalOcean Droplet (1 GB + 2 GB swap) with **Coolify** (GitHub App webhook → Dockerfile build → rolling update), persistent SQLite volume, production env vars, `docker/entrypoint.sh` auto-migrations, `.dockerignore`, and fixes for `.htaccess` RewriteBase and fresh-database migrations. Live: [https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io). See [Deployment & CI/CD](#deployment-section).
* [x] **Week 14:** System handover — *no presentation this term (per the instructor).* The system was finalized and handed over live: security audit after go-live (API authorization, demo-password lockdown, brute-force protection, CSRF, served-file whitelist), UX improvements from external feedback, alumni profiles & directory filters, real healthcheck, automatic database backups, GitHub Actions CI with end-to-end tests, and a Turkish / English interface with a flag language switch. Details: [Deployment & CI/CD](#deployment-section).

---

<a id="live"></a>
## 🌐 Canlı Sistem (Live Demo)

[![Canlı Siteyi Aç](https://img.shields.io/badge/CANLI-Siteyi%20A%C3%A7-2563eb?style=for-the-badge&logo=googlechrome&logoColor=white)](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io)

👉 **[https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io)**

| Sayfa | Bağlantı |
| :--- | :--- |
| 🏠 Ana Sayfa | [`/`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/) |
| 💼 İş & Staj İlanları (döviz çevirili maaşlar) | [`/jobs`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/jobs) |
| 👥 Mezunlar | [`/users`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/users) |
| 🔑 Giriş / 📝 Kayıt | [`/login`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/login) · [`/register`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/register) |
| 📚 Swagger UI (REST API) | [`/api/swagger`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/swagger) |
| ❤️ Sağlık Kontrolü | [`/api/health`](https://uslrmo9yuusibivrux0j545o.165.22.117.217.sslip.io/api/health) |

> Demo hesaplar ve parolaları için bkz. [Hızlı Test Hesapları](#auth-section). Sistem DigitalOcean + Coolify üzerinde çalışır ve `main` dalına yapılan her push ile otomatik güncellenir ([Deployment & CI/CD](#deployment-section)).
