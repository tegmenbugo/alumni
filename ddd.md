# 🗄️ Alumni Tracking System — Data Design Documentation (DDD)

> **26-27 Web Programming Dersi Dönem Projesi · Veri Tasarım ve Mimari Dokümantasyonu**  
> **Ders:** YBSB3001 · Web Programming · Doç. Dr. Emre Akadal · İstanbul Üniversitesi İktisat Fakültesi YBS  
> **Geliştirici:** Battal Buğra Karataş ([@tegmenbugo](https://github.com/tegmenbugo))  
> **Ana Dokümantasyon:** [README.md](./README.md) · **Marka Rehberi:** [brand.md](./brand.md) · **Tasarım Sistemi:** [DESIGN.md](./DESIGN.md) · **Canlı Sistem:** `http://localhost:8000`

---

## 📌 1. Dokümantasyonun Amacı ve Kapsamı

Bu doküman (**Data Design Documentation - `ddd.md`**), Mezun Takip Sistemi'nin (Alumni Tracking System) veritabanı şemasını, etki alanı (domain) varlıklarını, ilişkilerini, veri sözlüğünü, kısıtlamalarını ve sentetik veri kümesini en ince ayrıntısına kadar tanımlamak üzere hazırlanmıştır.

Doç. Dr. Emre Akadal'ın ders standartları uyarınca:
1. **Yapay Zeka ve Geliştirici Sözleşmesi:** Sistemde henüz canlı bir veritabanı sunucusu veya kurulu veri seti bulunmasa dahi; bir yapay zeka asistanı veya yeni bir yazılımcı yalnızca bu `ddd.md` dosyasını okuyarak sistemin veri mimarisini, tablolar arası bağımlılıkları ve veri yaşam döngüsünü eksiksiz biçimde anlayabilir ve yeniden inşa edebilir.
2. **Konteyner Veri Kalıcılığı ("The Forgetting Test"):** Docker konteynerlerinin geçici (ephemeral) doğasına karşı verilerin `docker compose down` ve `docker compose up` döngülerinde nasıl kalıcı tutulduğu bu dokümanda kanıtlanmaktadır.
3. **README Entegrasyonu:** Bu doküman [README.md](./README.md) ile karşılıklı çapraz referanslı (cross-referenced) çalışmaktadır.

---

## 🏛️ 2. Etki Alanı Analizi ve Alt Sistemler (Domain Analysis)

Mezun Takip Sistemi, üniversite ekosistemindeki mezunlar, aktif öğrenciler, öğretim üyeleri ve işverenler arasındaki bağı sürdüren çok katmanlı bir platformdur. Veri modeli 6 temel alt sisteme ayrılmıştır:

```text
┌────────────────────────────────────────────────────────────────────────┐
│                   ALUMNI TRACKING SYSTEM DOMAIN                        │
├──────────────────┬──────────────────┬──────────────────┬───────────────┤
│ 1. Identity &    │ 2. Education &   │ 3. Professional  │ 4. Skills &   │
│    Profiles      │    Academic      │    Career        │    Endorse    │
│    (users,       │    (education_   │    (work_        │    (skills,   │
│     profiles)    │     history)     │     experiences) │     user_     │
│                  │                  │                  │     skills)   │
├──────────────────┴──────────────────┴──────────────────┴───────────────┤
│ 5. Career Opportunities (job_postings, job_applications)               │
├────────────────────────────────────────────────────────────────────────┤
│ 6. Data Persistence & Integrity Layer (SQLite / MySQL, Transactions)  │
└────────────────────────────────────────────────────────────────────────┘
```

1. **Kimlik ve Profil Yönetimi (Identity & Profiles):** Sisteme giriş yapan mezunların, öğrencilerin ve yöneticilerin kimlik, iletişim, durum ve sosyal medya bilgilerini tutar.
2. **Akademik Geçmiş (Education History):** Mezunların İÜ veya diğer kurumlardaki lisans, yüksek lisans ve doktora derece bilgilerini saklar.
3. **Kariyer ve İş Deneyimi (Work Experiences):** Mezunun geçmiş ve güncel çalışma hayatı, pozisyonları, sektörleri ve şirket bilgilerini kronolojik takip eder.
4. **Yetenekler ve Yetkinlikler (Skills & Endorsements):** Teknik/yönetsel becerileri (PHP, Docker, Veri Analitiği, ERP vb.) ve mezunların bu becerilerle eşleşmesini yönetir.
5. **Kariyer Fırsatları (Job Postings & Applications):** Mezunların veya kurumların açtığı staj ve iş ilanları ile öğrencilerin bu ilanlara başvurularını yönetir.

---

## 📊 3. Varlık-İlişki Diyagramı (Entity Relationship Diagram - ERD)

Aşağıdaki Mermaid ER diyagramı, sistemin tüm varlıklarını, birincil (PK) ve yabancı (FK) anahtarlarını ve kardinalite ilişkilerini göstermektedir:

```mermaid
erDiagram
    USERS ||--|| PROFILES : "has profile (1:1)"
    USERS ||--o{ EDUCATION_HISTORY : "has educations (1:N)"
    USERS ||--o{ WORK_EXPERIENCES : "has experiences (1:N)"
    USERS ||--o{ USER_SKILLS : "possesses (1:N)"
    SKILLS ||--o{ USER_SKILLS : "tagged with (1:N)"
    USERS ||--o{ JOB_POSTINGS : "creates posting (1:N)"
    JOB_POSTINGS ||--o{ JOB_APPLICATIONS : "receives (1:N)"
    USERS ||--o{ JOB_APPLICATIONS : "applies (1:N)"
    USERS ||--o{ PASSWORD_RESETS : "requests reset (1:N)"

    USERS {
        int id PK
        string name
        string email UK
        string password_hash
        int graduationYear
        string department
        string company
        string role
        string status
        datetime created_at
        datetime updated_at
    }

    PROFILES {
        int id PK
        int user_id FK,UK
        string phone
        string avatar_url
        string linkedin_url
        string github_url
        text bio
        string city
        string country
    }

    EDUCATION_HISTORY {
        int id PK
        int user_id FK
        string degree
        string institution
        string faculty
        string department
        int start_year
        int end_year
        float gpa
    }

    WORK_EXPERIENCES {
        int id PK
        int user_id FK
        string company_name
        string job_title
        string employment_type
        string location
        date start_date
        date end_date
        boolean is_current
        text description
    }

    SKILLS {
        int id PK
        string name UK
        string category
    }

    USER_SKILLS {
        int id PK
        int user_id FK
        int skill_id FK
        string proficiency_level
        int endorsement_count
    }

    JOB_POSTINGS {
        int id PK
        int posted_by_user_id FK
        string title
        string company_name
        string employment_type
        string workplace_type
        string location
        string experience_level
        decimal salary_min
        decimal salary_max
        string salary_currency
        text description
        text requirements
        string contact_email
        string application_url
        string status
        datetime deadline
        datetime created_at
        datetime updated_at
    }

    JOB_APPLICATIONS {
        int id PK
        int job_posting_id FK
        int applicant_user_id FK
        string status
        text cover_letter
        string resume_url
        string portfolio_url
        text notes
        datetime interview_date
        datetime applied_at
        datetime updated_at
    }

    PASSWORD_RESETS {
        int id PK
        int user_id FK
        string token_hash UK
        datetime expires_at
        datetime used_at
        string requested_ip
        datetime created_at
    }
```

---

## 📖 4. Veri Sözlüğü ve Şema Detayları (Data Dictionary)

### 4.1. `users` Tablosu (Çekirdek Kullanıcı & Mezun Varlığı)
Sistemin ana varlığıdır. Hafta 03-05 kapsamında doğrudan PDO SQLite (`data/alumni.sqlite`) üzerinde aktiftir ve tam CRUD işlemlerini yönetir.

| Sütun Adı | Veri Tipi | Kısıtlamalar (Constraints) | Varsayılan | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PRIMARY KEY, AUTOINCREMENT | - | Benzersiz kullanıcı / mezun numarası |
| `name` | `VARCHAR(150)` | NOT NULL | - | Mezunun ad ve soyadı |
| `email` | `VARCHAR(191)` | UNIQUE, NULL (Kayıtta NOT NULL) | `NULL` | Üniversite / kurumsal e-posta adresi |
| `password_hash` | `VARCHAR(255)` | NULL (Kayıtta NOT NULL, Bcrypt) | `NULL` | `password_hash()` ile özetlenmiş parola (API çıktılarında asla döndürülmez) |
| `graduationYear` | `INTEGER` | CHECK (graduationYear BETWEEN 1950 AND 2040) | `NULL` | Üniversiteden mezun olduğu veya olacağı yıl |
| `department` | `VARCHAR(150)` | NULL | `'Yönetim Bilişim Sistemleri'` | Mezun olunan akademik bölüm |
| `company` | `VARCHAR(150)` | NULL | `NULL` | Güncel çalıştığı şirket veya kurum |
| `role` | `VARCHAR(50)` | NOT NULL, CHECK (role IN ('student','alumnus','faculty','admin')) | `'alumnus'` | Sistem yetkilendirme rolü (`student`, `alumnus`, `faculty`, `admin`) |
| `status` | `VARCHAR(30)` | NOT NULL, CHECK (status IN ('active','pending','suspended')) | `'active'` | Hesap durumu (`active`, `pending`, `suspended`) |
| `created_at` | `DATETIME` | NOT NULL | `CURRENT_TIMESTAMP` | Kaydın veritabanına eklenme zamanı |
| `updated_at` | `DATETIME` | NULL | `CURRENT_TIMESTAMP` | Kaydın son güncellenme zamanı |

### 4.2. `profiles` Tablosu (Genişletilmiş Mezun Profili)
Kullanıcının detaylı biyografik, sosyal ağ ve iletişim bilgilerini 1:1 ilişkide saklar. **Hafta 13:** `bio`, `city`, `linkedin_url` ve `github_url` alanları profil düzenleme ekranından ve `PUT/PATCH /api/users/{id}` ile güncellenebilir (`App\Models\Profile`, kurallar: [Bölüm 9.9](#profile-rules)). `phone` ve `avatar_url` gizlilik nedeniyle arayüzde kullanılmaz.

| Sütun Adı | Veri Tipi | Kısıtlamalar | Açıklama |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PK, AUTOINCREMENT | Profil ID |
| `user_id` | `INTEGER` | FK (`users.id`), UNIQUE, NOT NULL | İlgili kullanıcı referansı |
| `phone` | `VARCHAR(30)` | NULL | İletişim telefon numarası |
| `avatar_url` | `VARCHAR(255)` | NULL | Profil fotoğrafı URL'i |
| `linkedin_url` | `VARCHAR(255)` | NULL | LinkedIn profesyonel profil bağlantısı |
| `github_url` | `VARCHAR(255)` | NULL | GitHub portfolyo bağlantısı |
| `bio` | `TEXT` | NULL | Mezunun özgeçmiş / kariyer özeti |
| `city` | `VARCHAR(100)` | NULL | İkamet ettiği şehir |
| `country` | `VARCHAR(100)` | DEFAULT `'Türkiye'` | İkamet ettiği ülke |
| `is_mentor` | `INTEGER` | NOT NULL, DEFAULT `0`, INDEX | (Hafta 14, migrasyon 021) `1` ise mentorluk veriyor ([Bölüm 9.15](#mentor-rules)) |
| `mentor_topics` | `VARCHAR(255)` | NULL | (Hafta 14) Virgülle ayrılmış konu anahtarları, en fazla 5 (`cv,interview,...`) |

### 4.3. `education_history` Tablosu (Akademik Geçmiş)
Bir mezunun birden fazla akademik derecesini (1:N) kronolojik takip eder.

| Sütun Adı | Veri Tipi | Kısıtlamalar | Açıklama |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PK, AUTOINCREMENT | Eğitim kayıt ID |
| `user_id` | `INTEGER` | FK (`users.id`), NOT NULL | İlgili mezun referansı |
| `degree` | `VARCHAR(50)` | NOT NULL | Derece türü (`Lisans`, `Yüksek Lisans`, `Doktora`, `Ön Lisans`) |
| `institution` | `VARCHAR(150)` | NOT NULL | Üniversite / Enstitü adı (Örn: `İstanbul Üniversitesi`) |
| `faculty` | `VARCHAR(150)` | NULL | Fakülte adı (Örn: `İktisat Fakültesi`) |
| `department` | `VARCHAR(150)` | NOT NULL | Bölüm (Örn: `Yönetim Bilişim Sistemleri`) |
| `start_year` | `INTEGER` | NOT NULL | Başlangıç yılı |
| `end_year` | `INTEGER` | NULL | Mezuniyet yılı (Devam ediyorsa NULL) |
| `gpa` | `DECIMAL(3,2)` | CHECK (gpa BETWEEN 0.00 AND 4.00) | Mezuniyet not ortalaması |

### 4.4. `work_experiences` Tablosu (Profesyonel İş Deneyimleri)
Mezunun kariyerindeki pozisyon değişimlerini, şirketleri ve çalışma sürelerini 1:N ilişkide tutar.

| Sütun Adı | Veri Tipi | Kısıtlamalar | Açıklama |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PK, AUTOINCREMENT | Deneyim kayıt ID |
| `user_id` | `INTEGER` | FK (`users.id`), NOT NULL | İlgili mezun referansı |
| `company_name`| `VARCHAR(150)` | NOT NULL | Şirket / Kurum adı |
| `job_title` | `VARCHAR(100)` | NOT NULL | Unvan (Örn: `Senior Software Engineer`, `Product Manager`) |
| `employment_type` | `VARCHAR(50)` | DEFAULT `'Tam Zamanlı'` | Çalışma biçimi (`Tam Zamanlı`, `Yarı Zamanlı`, `Staj`, `Freelance`) |
| `location` | `VARCHAR(100)` | NULL | Çalışma lokasyonu / şehir |
| `start_date` | `DATE` | NOT NULL | İşe başlangıç tarihi |
| `end_date` | `DATE` | NULL | İşten ayrılma tarihi (Devam ediyorsa NULL) |
| `is_current` | `BOOLEAN` | DEFAULT 0 | Halen bu pozisyonda mı çalışıyor? (1: Evet, 0: Hayır) |
| `description` | `TEXT` | NULL | İş tanımı ve yürütülen sorumluluklar |

### 4.5. `skills` & `user_skills` Tabloları (Yetenek Havuzu - Many to Many)
Mezunların sahip olduğu teknik ve sektörel yetenekleri N:M ilişki ile haritalandırır. **Hafta 14:** Profil düzenleme formundan virgülle ayrılmış liste olarak güncellenir ve profil sayfasında rozet olarak gösterilir (`App\Models\Skill`, kurallar: [Bölüm 9.10](#skill-rules)); şema değişikliği yok.

| Tablo | Sütun | Tip | Kısıtlamalar | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `skills` | `id` | `INTEGER` | PK, AUTOINCREMENT | Yetenek ID |
| `skills` | `name` | `VARCHAR(100)` | UNIQUE, NOT NULL | Yetenek adı (Örn: `PHP`, `Docker`, `SQL`, `Machine Learning`) |
| `skills` | `category`| `VARCHAR(50)` | DEFAULT `'Teknik'` | Kategori (`Yazılım`, `Veri`, `Yönetim`, `Tasarım`) |
| `user_skills` | `id` | `INTEGER` | PK, AUTOINCREMENT | Eşleşme ID |
| `user_skills` | `user_id` | `INTEGER` | FK (`users.id`), NOT NULL | İlgili kullanıcı |
| `user_skills` | `skill_id` | `INTEGER` | FK (`skills.id`), NOT NULL | İlgili yetenek |
| `user_skills` | `proficiency` | `VARCHAR(30)` | DEFAULT `'Orta'` | Seviye (`Başlangıç`, `Orta`, `İleri`, `Uzman`) |

### 4.6. `job_postings` Tablosu (Kariyer ve İş/Staj İlanları - Hafta 06 & 07 Güncellemesi)
Mezunların, partner şirketlerin veya kurum temsilcilerinin açtığı iş/staj ilanlarını ve aday kriterlerini yönetir. Hafta 07 iş kuralları (validation rules) ile sınırlandırılmıştır.

| Sütun Adı | Veri Tipi | Kısıtlamalar (Constraints) | Varsayılan | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PRIMARY KEY, AUTOINCREMENT | - | Benzersiz ilan numarası |
| `posted_by_user_id` | `INTEGER` | FK (`users.id`), NOT NULL | - | İlanı oluşturan mezun / kullanıcı referansı |
| `title` | `VARCHAR(120)` | NOT NULL, CHECK (length <= 120) | - | **Zorunlu**, Maksimum 120 karakter ilan pozisyon başlığı |
| `company_name` | `VARCHAR(120)` | NOT NULL, CHECK (length <= 120) | - | **Zorunlu**, Maksimum 120 karakter şirket / kurum adı |
| `employment_type` | `VARCHAR(50)` | NOT NULL | `'Tam Zamanlı'` | Çalışma biçimi (`Tam Zamanlı`, `Yarı Zamanlı`, `Staj`, `Sözleşmeli`, `Freelance`) |
| `workplace_type` | `VARCHAR(50)` | NOT NULL | `'Hibrit'` | Çalışma ortamı modeli (`Ofisten`, `Hibrit`, `Uzaktan / Remote`) |
| `location` | `VARCHAR(100)` | NULL (Opsiyonel) | `'İstanbul, Türkiye'` | **Opsiyonel (City/Location)**, Şehir / Ülke bilgisi (Maks 100 karakter) |
| `experience_level` | `VARCHAR(50)` | NOT NULL | `'Giriş Seviyesi'` | Deneyim seviyesi (`Stajyer`, `Giriş Seviyesi`, `Orta Seviye`, `Kıdemli`) |
| `salary_min` | `DECIMAL(10,2)` | NULL, CHECK (salary_min >= 0) | `NULL` | Asgari maaş skalası (Negatif olamaz) |
| `salary_max` | `DECIMAL(10,2)` | NULL, CHECK (salary_max >= salary_min) | `NULL` | Azami maaş skalası (`salary_min <= salary_max`) |
| `salary_currency` | `VARCHAR(10)` | DEFAULT `'TRY'` | `'TRY'` | Maaş para birimi (`TRY`, `USD`, `EUR`) |
| `description` | `TEXT` | NULL (Opsiyonel) | `NULL` | **Opsiyonel (Description)**, Detaylı rol tanımı ve tanıtım |
| `requirements` | `TEXT` | NULL (Opsiyonel) | `NULL` | Aranan teknik/sosyal nitelikler ve yetkinlikler |
| `contact_email` | `VARCHAR(191)` | NULL (Opsiyonel) | `NULL` | Geçerli e-posta formatı (RFC 5322) |
| `application_url` | `VARCHAR(255)` | NULL (Opsiyonel) | `NULL` | Geçerli URL formatı (`https://...`) |
| `status` | `VARCHAR(30)` | NOT NULL | `'active'` | İlan durumu (`active`, `closed`, `draft`, `archived`) |
| `deadline` | `DATE` | NULL, CHECK (deadline >= CURRENT_DATE) | `NULL` | İlan son başvuru tarihi (Geçmiş tarih olamaz) |
| `created_at` | `DATETIME` | NOT NULL | `CURRENT_TIMESTAMP` | İlanın oluşturulma tarihi |
| `updated_at` | `DATETIME` | NULL | `CURRENT_TIMESTAMP` | İlanın son güncellenme tarihi |
| `title_en` | `VARCHAR(120)` | NULL | `NULL` | (Hafta 14, migrasyon 015) İsteğe bağlı İngilizce başlık. İngilizce arayüzde doluysa gösterilir, boşsa `title` |
| `description_en` | `TEXT` | NULL | `NULL` | (Hafta 14) İsteğe bağlı İngilizce iş tanımı |
| `requirements_en` | `TEXT` | NULL | `NULL` | (Hafta 14) İsteğe bağlı İngilizce aranan nitelikler |

### 4.7. `job_applications` Tablosu (İş Başvuruları - Hafta 06 Güncellemesi)
Öğrencilerin ve mezunların açık iş ilanlarına yaptıkları başvuruları, CV bağlantılarını ve değerlendirme süreçlerini yönetir.

| Sütun Adı | Veri Tipi | Kısıtlamalar | Varsayılan | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PK, AUTOINCREMENT | - | Başvuru kayıt ID |
| `job_posting_id` | `INTEGER` | FK (`job_postings.id`), NOT NULL | - | İlgili iş ilanı referansı |
| `applicant_user_id`| `INTEGER` | FK (`users.id`), NOT NULL | - | Başvuran mezun / öğrenci referansı |
| `status` | `VARCHAR(30)` | NOT NULL | `'applied'` | Durum (`applied`, `reviewing`, `interview`, `accepted`, `rejected`, `withdrawn`) |
| `cover_letter` | `TEXT` | NULL | `NULL` | Ön yazı ve motivasyon mektubu |
| `resume_url` | `VARCHAR(255)` | NULL | `NULL` | CV / Özgeçmiş PDF bağlantısı |
| `portfolio_url` | `VARCHAR(255)` | NULL | `NULL` | GitHub / Portfolyo bağlantısı |
| `notes` | `TEXT` | NULL | `NULL` | İşe alım yöneticisi mülakat ve değerlendirme notları |
| `interview_date`| `DATETIME` | NULL | `NULL` | Planlanan mülakat tarihi |
| `applied_at` | `DATETIME` | NOT NULL | `CURRENT_TIMESTAMP` | Başvuru zaman damgası |
| `updated_at` | `DATETIME` | NULL | `CURRENT_TIMESTAMP` | Durum güncelleme zaman damgası |

### 4.8. `password_resets` Tablosu (Şifre Sıfırlama Token'ları - Hafta 12)
"Şifremi Unuttum" akışında e-postayla (Mailtrap) gönderilen tek kullanımlık sıfırlama bağlantılarını yönetir. Bir kullanıcının birden fazla (geçmiş) talebi olabilir (1:N), ancak aynı anda yalnızca **bir** geçerli token bulunur. Migrasyon: `012_create_password_resets_table.sql`.

| Sütun Adı | Veri Tipi | Kısıtlamalar | Varsayılan | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PK, AUTOINCREMENT | - | Sıfırlama talebi ID |
| `user_id` | `INTEGER` | FK (`users.id`) ON DELETE CASCADE, NOT NULL | - | Parolası sıfırlanacak kullanıcı |
| `token_hash` | `VARCHAR(64)` | UNIQUE, NOT NULL | - | Token'ın **SHA-256 özeti**. Düz token asla saklanmaz; yalnızca e-postadaki bağlantıda bulunur. |
| `expires_at` | `DATETIME` | NOT NULL | `created_at + 60 dk` | Bu andan sonra token geçersizdir |
| `used_at` | `DATETIME` | NULL | `NULL` | Token kullanıldığında veya yeni talep ile iptal edildiğinde doldurulur (tek kullanımlık) |
| `requested_ip` | `VARCHAR(45)` | NULL | `NULL` | Talebin geldiği IP (IPv4/IPv6, denetim amaçlı) |
| `created_at` | `DATETIME` | NOT NULL | `CURRENT_TIMESTAMP` | Talep zamanı (istek sınırlama hesabında kullanılır) |

### 4.9. `login_attempts` Tablosu (Başarısız Giriş Denemeleri - Hafta 13)
Parola tahmini (brute-force) saldırılarına karşı başarısız giriş denemelerini tutar. `users` tablosuyla yabancı anahtar ilişkisi yoktur; kayıtlı olmayan e-postalar için de deneme sayılır (böylece bir e-postanın kayıtlı olup olmadığı anlaşılamaz). Migrasyon: `014_create_login_attempts_table.sql`. Kurallar: [Bölüm 9.7](#login-throttle-rules).

| Sütun Adı | Veri Tipi | Kısıtlamalar | Varsayılan | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PK, AUTOINCREMENT | - | Deneme ID |
| `email` | `VARCHAR(255)` | NOT NULL, INDEX (`email`, `attempted_at`) | - | Denenen e-posta (küçük harfe çevrilmiş). **Parola asla saklanmaz.** |
| `ip_address` | `VARCHAR(45)` | NOT NULL, INDEX (`ip_address`, `attempted_at`) | - | İstemci IP'si (Traefik arkasında `X-Forwarded-For` başlığının vekilin eklediği son değeri) |
| `attempted_at` | `DATETIME` | NOT NULL | - | Deneme zamanı. 1 günden eski kayıtlar otomatik temizlenir. |

### 4.10. `rate_limits` Tablosu (IP Bazlı İstek Sınırı - Hafta 14)
Kayıt ve şifre sıfırlama isteklerini IP başına sayar (her ikisi de e-posta gönderir). `login_attempts`'ten ayrıdır ki sayaçlar karışmasın. Migrasyon: `018_create_rate_limits_table.sql`. Kurallar: [Bölüm 9.11](#rate-limit-rules).

| Sütun Adı | Veri Tipi | Kısıtlamalar | Varsayılan | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PK, AUTOINCREMENT | - | Kayıt ID |
| `action` | `VARCHAR(40)` | NOT NULL, INDEX (`action`, `ip_address`, `created_at`) | - | `register` veya `reset` |
| `ip_address` | `VARCHAR(45)` | NOT NULL | - | İstemci IP'si (`LoginAttempt::clientIp()`) |
| `created_at` | `DATETIME` | NOT NULL | - | İstek zamanı. 1 günden eski kayıtlar otomatik temizlenir. |

### 4.11. `messages` Tablosu (Site İçi Mesajlaşma - Hafta 14)
İki kullanıcı arasındaki mesajlar. Ayrı bir konuşma tablosu yoktur: bir konuşma, iki kişi arasındaki tüm mesajlardır. Migrasyon: `020_create_messages_table.sql`. Kurallar: [Bölüm 9.14](#messaging-rules).

| Sütun Adı | Veri Tipi | Kısıtlamalar | Varsayılan | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PK, AUTOINCREMENT | - | Mesaj ID |
| `sender_id` | `INTEGER` | NOT NULL, FK → `users(id)` ON DELETE CASCADE | - | Gönderen |
| `recipient_id` | `INTEGER` | NOT NULL, FK → `users(id)` ON DELETE CASCADE, INDEX (`recipient_id`, `read_at`) | - | Alıcı |
| `body` | `TEXT` | NOT NULL | - | Mesaj metni (1–2000 karakter, düz metin) |
| `created_at` | `DATETIME` | NOT NULL | - | Gönderilme zamanı |
| `read_at` | `DATETIME` | NULL | `NULL` | Alıcının okuduğu zaman. `NULL` = okunmamış (navbar rozeti). |

### 4.12. `events` ve `event_attendees` Tabloları (Etkinlikler - Hafta 14)
Mezun buluşması, kariyer günü, seminer ve atölyeler ile "Katılacağım" kayıtları. Migrasyon: `024_create_events_tables.sql`. Kurallar: [Bölüm 9.17](#event-rules). Saatler **İstanbul saatiyle** (düzenleyicinin girdiği duvar saati) saklanır, karşılaştırmalar da İstanbul saatine göre yapılır (`Event::now()`).

**`events`**

| Sütun Adı | Veri Tipi | Kısıtlamalar | Varsayılan | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PK, AUTOINCREMENT | - | Etkinlik ID |
| `created_by_user_id` | `INTEGER` | NULL, FK → `users(id)` ON DELETE SET NULL | - | Düzenleyen (akademisyen/admin). Hesap silinirse etkinlik kalır. |
| `title` / `title_en` | `VARCHAR(120)` | `title` NOT NULL | - | Başlık (3–120) ve isteğe bağlı İngilizce başlık |
| `description` / `description_en` | `TEXT` | `description` NOT NULL | - | Açıklama (10–5000) ve isteğe bağlı İngilizce açıklama |
| `event_type` | `VARCHAR(20)` | NOT NULL | `'meetup'` | `meetup`, `career`, `seminar`, `workshop` |
| `format` | `VARCHAR(20)` | NOT NULL | `'in_person'` | `in_person` (yüz yüze), `online`, `hybrid` |
| `location` | `VARCHAR(150)` | NULL | - | Yer (yüz yüze ve hibritte zorunlu, çevrim içide saklanmaz) |
| `online_url` | `VARCHAR(255)` | NULL | - | Katılım bağlantısı (çevrim içi ve hibritte zorunlu, yalnızca `http(s)`). Yalnızca katılımcılara gösterilir. |
| `starts_at` | `DATETIME` | NOT NULL, INDEX | - | Başlangıç (İstanbul saati) |
| `ends_at` | `DATETIME` | NULL | - | Bitiş (isteğe bağlı, başlangıçtan sonra) |
| `capacity` | `INTEGER` | NULL | - | Kontenjan (1–10000). `NULL` = sınırsız. |
| `status` | `VARCHAR(20)` | NOT NULL | `'active'` | `active` veya `cancelled` |
| `created_at` / `updated_at` | `DATETIME` | `created_at` NOT NULL | - | Oluşturma / son değişiklik |

**`event_attendees`**

| Sütun Adı | Veri Tipi | Kısıtlamalar | Varsayılan | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PK, AUTOINCREMENT | - | Kayıt ID |
| `event_id` | `INTEGER` | NOT NULL, FK → `events(id)` ON DELETE CASCADE, UNIQUE (`event_id`, `user_id`) | - | Etkinlik |
| `user_id` | `INTEGER` | NOT NULL, FK → `users(id)` ON DELETE CASCADE, INDEX | - | Katılımcı (bir etkinliğe bir kez) |
| `created_at` | `DATETIME` | NOT NULL | - | Kayıt zamanı |

### 4.13. `announcements` Tablosu (Duyurular - Hafta 14)
Mezun ağından duyurular (burslar, kariyer fırsatları, akademik haberler). Migrasyon: `025_create_announcements_table.sql`. Kurallar: [Bölüm 9.19](#announcement-rules). Zaman damgaları UTC saklanır, İstanbul saatiyle gösterilir ([Bölüm 9.18](#timezone-rules)).

| Sütun Adı | Veri Tipi | Kısıtlamalar | Varsayılan | Açıklama |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | PK, AUTOINCREMENT | - | Duyuru ID |
| `created_by_user_id` | `INTEGER` | NULL, FK → `users(id)` ON DELETE SET NULL | - | Yazan (akademisyen/admin). Hesap silinirse duyuru kalır. |
| `title` / `title_en` | `VARCHAR(150)` | `title` NOT NULL | - | Başlık (3–150) ve isteğe bağlı İngilizce başlık |
| `body` / `body_en` | `TEXT` | `body` NOT NULL | - | Düz metin (10–5000, satır sonları korunur) ve isteğe bağlı İngilizce metin |
| `category` | `VARCHAR(20)` | NOT NULL | `'general'` | `general`, `career`, `academic`, `scholarship` |
| `link_url` | `VARCHAR(255)` | NULL | - | İsteğe bağlı "Ayrıntılar" bağlantısı (yalnızca `http(s)`) |
| `is_pinned` | `INTEGER` | NOT NULL, INDEX (`is_pinned`, `created_at`) | `0` | `1` ise listede ve ana sayfada en üstte |
| `created_at` / `updated_at` | `DATETIME` | `created_at` NOT NULL | - | Yayın / son değişiklik (UTC) |

---

## 💻 5. Veri Tanımlama Dili (DDL - Data Definition Language)

Aşağıdaki SQL betiği, SQLite ve MySQL motorlarında tam uyumlu çalışacak standart ANSI SQL DDL sözdizimi ile hazırlanmıştır:

```sql
-- =============================================================================
-- ALUMNI TRACKING SYSTEM - DDL SCHEMA DEFINITION
-- =============================================================================

-- 1. USERS TABLOSU (Aktif Çekirdek Tablo - Auth & RBAC Güncellemesi)
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(191) UNIQUE,
    password_hash VARCHAR(255),
    graduationYear INTEGER CHECK (graduationYear BETWEEN 1950 AND 2040),
    department VARCHAR(150) DEFAULT 'Yönetim Bilişim Sistemleri',
    company VARCHAR(150),
    role VARCHAR(50) DEFAULT 'alumnus' CHECK (role IN ('student', 'alumnus', 'faculty', 'admin')),
    status VARCHAR(30) DEFAULT 'active' CHECK (status IN ('active', 'pending', 'suspended')),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);
CREATE INDEX IF NOT EXISTS idx_users_grad_year ON users(graduationYear);
CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);
CREATE INDEX IF NOT EXISTS idx_users_status ON users(status);

-- 2. PROFILES TABLOSU (1:1 Genişletilmiş Profil)
CREATE TABLE IF NOT EXISTS profiles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER UNIQUE NOT NULL,
    phone VARCHAR(30),
    avatar_url VARCHAR(255),
    linkedin_url VARCHAR(255),
    github_url VARCHAR(255),
    bio TEXT,
    city VARCHAR(100),
    country VARCHAR(100) DEFAULT 'Türkiye',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 3. EDUCATION_HISTORY TABLOSU (1:N Akademik Geçmiş)
CREATE TABLE IF NOT EXISTS education_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    degree VARCHAR(50) NOT NULL,
    institution VARCHAR(150) NOT NULL,
    faculty VARCHAR(150),
    department VARCHAR(150) NOT NULL,
    start_year INTEGER NOT NULL,
    end_year INTEGER,
    gpa DECIMAL(3,2),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_education_user ON education_history(user_id);

-- 4. WORK_EXPERIENCES TABLOSU (1:N Profesyonel Deneyim)
CREATE TABLE IF NOT EXISTS work_experiences (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    company_name VARCHAR(150) NOT NULL,
    job_title VARCHAR(100) NOT NULL,
    employment_type VARCHAR(50) DEFAULT 'Tam Zamanlı',
    location VARCHAR(100),
    start_date DATE NOT NULL,
    end_date DATE,
    is_current BOOLEAN DEFAULT 0,
    description TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_experience_user ON work_experiences(user_id);

-- 5. SKILLS & USER_SKILLS TABLOLARI (N:M Yetenekler)
CREATE TABLE IF NOT EXISTS skills (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    category VARCHAR(50) DEFAULT 'Teknik'
);

CREATE TABLE IF NOT EXISTS user_skills (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    skill_id INTEGER NOT NULL,
    proficiency_level VARCHAR(30) DEFAULT 'Orta',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE,
    UNIQUE(user_id, skill_id)
);

-- 6. JOB_POSTINGS & JOB_APPLICATIONS TABLOLARI (Kariyer Fırsatları - Hafta 06 & 07 İş Kuralları)
CREATE TABLE IF NOT EXISTS job_postings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    posted_by_user_id INTEGER NOT NULL,
    title VARCHAR(120) NOT NULL CHECK(length(title) <= 120),
    company_name VARCHAR(120) NOT NULL CHECK(length(company_name) <= 120),
    employment_type VARCHAR(50) DEFAULT 'Tam Zamanlı',
    workplace_type VARCHAR(50) DEFAULT 'Hibrit',
    location VARCHAR(100) DEFAULT 'İstanbul, Türkiye',
    experience_level VARCHAR(50) DEFAULT 'Giriş Seviyesi',
    salary_min DECIMAL(10,2) CHECK(salary_min IS NULL OR salary_min >= 0),
    salary_max DECIMAL(10,2) CHECK(salary_max IS NULL OR salary_min IS NULL OR salary_max >= salary_min),
    salary_currency VARCHAR(10) DEFAULT 'TRY',
    description TEXT,
    requirements TEXT,
    contact_email VARCHAR(191),
    application_url VARCHAR(255),
    status VARCHAR(30) DEFAULT 'active',
    deadline DATE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by_user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_job_postings_user ON job_postings(posted_by_user_id);
CREATE INDEX IF NOT EXISTS idx_job_postings_status ON job_postings(status);
CREATE INDEX IF NOT EXISTS idx_job_postings_company ON job_postings(company_name);

CREATE TABLE IF NOT EXISTS job_applications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    job_posting_id INTEGER NOT NULL,
    applicant_user_id INTEGER NOT NULL,
    status VARCHAR(30) DEFAULT 'applied',
    cover_letter TEXT,
    resume_url VARCHAR(255),
    portfolio_url VARCHAR(255),
    notes TEXT,
    interview_date DATETIME,
    applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_posting_id) REFERENCES job_postings(id) ON DELETE CASCADE,
    FOREIGN KEY (applicant_user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE(job_posting_id, applicant_user_id)
);

CREATE INDEX IF NOT EXISTS idx_job_apps_status ON job_applications(status);

-- 7. PASSWORD_RESETS TABLOSU (Şifre Sıfırlama Token'ları - Hafta 12)
CREATE TABLE IF NOT EXISTS password_resets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME,
    requested_ip VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_password_resets_user ON password_resets(user_id);
```

---

## 🧪 6. Sentetik Tohum Veri Kümesi (Synthetic Seed Dataset)

Yapay zeka modellerinin ve geliştiricilerin sıfır harici veritabanı ile sistemi anında test edebilmesi için gerçekçi İstanbul Üniversitesi YBS mezun senaryolarına dayanan sentetik tohum veri kümesi aşağıdadır:

### 6.1. JSON Formatında Tohum Verisi (`data/users.json`)
```json
[
  {
    "id": 1,
    "name": "Elif Kaya",
    "email": "elif.kaya@alumni.iu.edu.tr",
    "graduationYear": 2024,
    "department": "Yönetim Bilişim Sistemleri",
    "company": "Trendyol",
    "role": "alumnus",
    "status": "active"
  },
  {
    "id": 2,
    "name": "Mert Aydın",
    "email": "mert.aydin@alumni.iu.edu.tr",
    "graduationYear": 2021,
    "department": "Yönetim Bilişim Sistemleri",
    "company": "QNB Finansbank",
    "role": "alumnus",
    "status": "active"
  },
  {
    "id": 3,
    "name": "Zeynep Arslan",
    "email": "zeynep.arslan@alumni.iu.edu.tr",
    "graduationYear": 2019,
    "department": "İktisat",
    "company": "Hepsiburada",
    "role": "alumnus",
    "status": "active"
  },
  {
    "id": 4,
    "name": "Can Öztürk",
    "email": "can.ozturk@alumni.iu.edu.tr",
    "graduationYear": 2023,
    "department": "İşletme",
    "company": "McKinsey & Company",
    "role": "alumnus",
    "status": "active"
  },
  {
    "id": 5,
    "name": "Battal Buğra Karataş",
    "email": "bugrakaratas@alumni.iu.edu.tr",
    "graduationYear": 2027,
    "department": "Yönetim Bilişim Sistemleri",
    "company": "Akadal Technology",
    "role": "admin",
    "status": "active"
  }
]
```

### 6.2. SQL Insert Betiği
```sql
-- USERS BAŞLANGIÇ VERİLERİ
INSERT INTO users (id, name, email, graduationYear, department, company, role, status) VALUES
(1, 'Elif Kaya', 'elif.kaya@alumni.iu.edu.tr', 2024, 'Yönetim Bilişim Sistemleri', 'Trendyol', 'alumnus', 'active'),
(2, 'Mert Aydın', 'mert.aydin@alumni.iu.edu.tr', 2021, 'Yönetim Bilişim Sistemleri', 'QNB Finansbank', 'alumnus', 'active'),
(3, 'Zeynep Arslan', 'zeynep.arslan@alumni.iu.edu.tr', 2019, 'İktisat', 'Hepsiburada', 'alumnus', 'active'),
(4, 'Can Öztürk', 'can.ozturk@alumni.iu.edu.tr', 2023, 'İşletme', 'McKinsey & Company', 'alumnus', 'active'),
(5, 'Battal Buğra Karataş', 'bugrakaratas@alumni.iu.edu.tr', 2027, 'Yönetim Bilişim Sistemleri', 'Akadal Technology', 'admin', 'active');

-- SKILLS BAŞLANGIÇ VERİLERİ
INSERT INTO skills (name, category) VALUES
('PHP 8.3 & OOP MVC', 'Yazılım'),
('Docker & Docker Compose', 'DevOps'),
('Relational Database & SQL', 'Veri'),
('RESTful API & Swagger', 'Yazılım'),
('Data Analysis & BI', 'Veri');

-- USER_SKILLS EŞLEŞTİRMELERİ
INSERT INTO user_skills (user_id, skill_id, proficiency_level) VALUES
(1, 1, 'İleri'),
(1, 4, 'İleri'),
(2, 3, 'Uzman'),
(5, 1, 'İleri'),
(5, 2, 'İleri');
```

---

## 🛡️ 7. Veri Kalıcılığı ve "The Forgetting Test" Analizi

### 7.1. Problem: Konteynerların Geçici (Ephemeral) Doğası
Docker mimarisinde bir konteyner başlatıldığında, konteyner içinde üretilen tüm yeni veriler ve dosya değişiklikleri varsayılan olarak konteynerın yazılabilir katmanında (writable layer) saklanır.
Eğer bir geliştirici konteyneri `docker compose down` komutuyla yok ederse (destroy):
* Konteyner imajı hariç tüm çalışma zamanı verisi **SİLİNİR**.
* Sistem yeniden `docker compose up` ile başlatıldığında sonradan eklenen kayıtlar kaybolur.
* Buna ders kapsamında **"The Forgetting Test" (Unutma Testi)** denir.

### 7.2. Çözüm: Host Bind Mount & Volume Mimarisi
Alumni Tracking System'de bu sorun, [docker-compose.yml](./docker-compose.yml) içerisindeki çift katmanlı bind mount mimarisi ile çözülmüştür:

```yaml
services:
  web:
    build: .
    container_name: alumni_app
    ports:
      - "80:80"
      - "8000:80"
    volumes:
      - .:/var/www/html
      - ./data:/var/www/html/data
```

```text
┌───────────────────────────────────────┐
│     HOST BİLGİSAYAR (Geliştirici)     │
│   /Users/.../Desktop/Alumni/data/     │
│          └── alumni.sqlite            │
└──────────────────┬────────────────────┘
                   │  Docker Volume / Bind Mount (Kalıcı Köprü)
                   ▼
┌───────────────────────────────────────┐
│       DOCKER KONTEYNER (alumni_app)   │
│         /var/www/html/data/           │
│          └── alumni.sqlite            │
└───────────────────────────────────────┘
```

### 7.3. "The Forgetting Test" Adım Adım Doğrulama Protokolü
Sistemin veriyi unutmadığını test etmek için aşağıdaki 4 adım izlenir:

1. **Adım 1 (Konteyneri Başlat):**
   ```bash
   docker compose up -d
   ```
2. **Adım 2 (Yeni Bir Kayıt Oluştur):**
   Tarayıcıdan `http://localhost:8000/users` adresine giderek *"Test Mezun"* isimli yeni bir kayıt ekleyin veya API üzerinden POST isteği atın:
   ```bash
   curl -X POST http://localhost:8000/api/users \
     -H "Content-Type: application/json" \
     -d '{"name":"Unutma Testi Mezunu","graduationYear":2026,"company":"Docker Inc."}'
   ```
3. **Adım 3 (Konteyneri Tamamen Kapat ve Yok Et):**
   ```bash
   docker compose down
   ```
   *(Bu komut konteyneri tamamen durdurur ve siler. Ancak `data/alumni.sqlite` dosyası host bilgisayarınızda kalır.)*
4. **Adım 4 (Konteyneri Yeniden Başlat ve Kontrol Et):**
   ```bash
   docker compose up -d
   ```
   Tarayıcıdan `http://localhost:8000/users` sayfasına dönüldüğünde eklenen *"Unutma Testi Mezunu"* kaydının **tabloda sapasağlam durduğu görülür.**
   👉 **Sonuç:** Sistem "The Forgetting Test"i 100% başarıyla geçmiştir!

---

## 🔒 8. Veri Bütünlüğü, Güvenlik ve Rol Tabanlı Yetkilendirme (Auth & RBAC)

### 8.1. Veri Bütünlüğü ve Güvenlik İlkeleri (Data Integrity)
1. **SQL Injection Koruması:** `App\Models\*` sınıflarında doğrudan dinamik dize birleştirme (`$query = "..." . $val`) **kesinlikle yasaktır.** Tüm veritabanı sorguları PDO Prepared Statements (`$stmt->prepare()` ve `$stmt->execute()`) üzerinden parametrik olarak yürütülür.
2. **ACID İşlem Güvenliği:** SQLite veritabanı motoru varsayılan olarak atomik yazma (atomic commits) ve WAL (Write-Ahead Logging) modunu destekler.
3. **Girdi Doğrulama (Sanitization & Validation):** Web ve API denetleyicileri (`AuthController`, `UserController`, `ApiUserController`, `ApiJobController`), boş alanları, geçersiz e-postaları ve mezuniyet yılı aralıklarını (1950 - 2040) model seviyesinde filtreler.
4. **Çapraz Site Betik Koruması (XSS):** Tüm View katmanlarında (`views/**/*.php`) veriler ekrana basılırken `htmlspecialchars($val, ENT_QUOTES, 'UTF-8')` süzgecinden geçirilir.
5. **Parola Güvenliği ve Gizlilik:** Kullanıcı parolaları hiçbir zaman düz metin (plain-text) saklanmaz; `password_hash($password, PASSWORD_BCRYPT)` ile özetlenerek `users.password_hash` sütununda tutulur ve `password_verify()` ile doğrulanır. API yanıtları ve Model getter'ları (`User::all()`, `User::find()`, `User::search()`) `password_hash` alanını **asla** dışarı sızdırmaz.
6. **Şifre Sıfırlama Token Güvenliği:** Sıfırlama token'ları `random_bytes(32)` ile üretilir ve veritabanında yalnızca SHA-256 özeti (`password_resets.token_hash`) saklanır; veritabanı sızsa bile geçerli bir sıfırlama bağlantısı elde edilemez. Ayrıntılar: [Bölüm 9.6](#password-reset-rules).

---

### 8.2. Sistem Rolleri (User Roles)
Alumni Tracking System, üniversite ekosistemindeki aktörleri 5 ayrı erişim seviyesinde modeller:

| Rol (`users.role`) | Türkçe Tanımı | Sistemdeki Konumu ve Sorumluluğu |
| :--- | :--- | :--- |
| **`guest`** | **Ziyaretçi** *(Oturumsuz)* | Sisteme henüz giriş yapmamış / kayıt olmamış kullanıcı. Yalnızca herkese açık vitrin sayfalarını ve açık ilan özetlerini görür. |
| **`student`** | **Aktif İÜ Öğrencisi** | Halen öğrenimine devam eden öğrenci. Mezun ağını inceleyebilir, staj/iş ilanlarına **başvuru yapabilir**, ancak kendi adına **iş ilanı açamaz**. |
| **`alumnus`** | **Mezun** *(Varsayılan)* | İstanbul Üniversitesi mezunu. Kendi profilini ve kariyer geçmişini yönetir, şirketleri adına **iş/staj ilanı yayınlayabilir**, diğer ilanlara **başvurabilir**. |
| **`faculty`** | **Öğretim Üyesi** | İÜ YBS akademisyenleri. Mezun ağını, bölüm istatistiklerini ve tüm ilanları görüntüler; staj/iş ilanı açabilir, mezun ve öğrencilere akademik referans doğrulaması sağlar. |
| **`admin`** | **Sistem Yöneticisi** | Tam yetkili yönetici. Tüm hesapları onaylar/askıya alır (`active`, `pending`, `suspended`), tüm ilanları modere eder, sistem loglarını (`logs/error.logs`) ve migrasyonları yönetir. |

---

### 8.3. Yetkilendirme ve Özellik Erişim Matrisi (Authorization & Feature Access Matrix)
Sistemdeki hangi kullanıcının/rolün hangi özelliğe erişebileceğini tanımlayan resmi erişim kuralı tablosudur:

| Özellik / Rota (Feature & Endpoint) | `guest` | `student` | `alumnus` | `faculty` | `admin` | Yetki ve Sahiplik Kuralı (Access Policy) |
| :--- | :---: | :---: | :---: | :---: | :---: | :--- |
| **Vitrin & Bilgi Sayfaları** (`GET /`, `/about`, `/404`, `/api/health`) | ✅ | ✅ | ✅ | ✅ | ✅ | Herkese açık (Public Read). |
| **Kayıt Olma** (`GET /register`, `POST /register`, `POST /api/auth/register`) | ✅ | ❌ | ❌ | ❌ | ❌ | Yalnızca oturum açmamış ziyaretçiler kayıt olabilir (`student` veya `alumnus` seçilebilir). |
| **Giriş Yapma & Çıkış Yapma** (`GET/POST /login`, `GET/POST /logout`, `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me`) | ✅ *(Login)* | ✅ | ✅ | ✅ | ✅ | Bcrypt (`password_verify`) ile kimlik doğrulama ve session yenileme (`session_regenerate_id`); `suspended`/`pending` hesaplar engellenir (`403`). |
| **Şifremi Unuttum & Şifre Sıfırlama** (`GET/POST /forgot-password`, `GET/POST /reset-password`, `POST /api/auth/forgot-password`, `POST /api/auth/reset-password`) | ✅ | ✅ | ✅ | ✅ | ✅ | Herkese açık; yetki, e-postaya gönderilen tek kullanımlık token'ın sahipliğiyle kanıtlanır. `suspended` hesaplara e-posta gönderilmez ve parolaları değiştirilemez (`403`). Kurallar: [Bölüm 9.6](#password-reset-rules). |
| **Swagger API Dokümantasyonu** (`GET /api/swagger`, `/api/openapi.json`) | ✅ | ✅ | ✅ | ✅ | ✅ | Geliştirici ve akademik denetim için herkese açık. |
| **Mezun Rehberini Görüntüleme** (`GET /users`, `GET /api/users`) | ⚠️ Kısıtlı | ✅ | ✅ | ✅ | ✅ | `guest` yalnızca temel liste özetini görür: e-posta adresleri hem HTML'de hem JSON yanıtında gizlenir ve `?q=` araması e-posta alanında yapılmaz (bir adresin kayıtlı olup olmadığı öğrenilemez). Giriş yapan tüm roller tam rehberi görür. |
| **API'den Kullanıcı Oluşturma** (`POST /api/users`) | ❌ `401` | ❌ `403` | ❌ `403` | ❌ `403` | ✅ | Ziyaretçiler `POST /api/auth/register` ile kayıt olur; doğrudan kullanıcı oluşturma yalnızca `admin`. (Hafta 13 güvenlik denetimiyle zorunlu hale getirildi.) |
| **Mezun Profili Görüntüleme** (`GET /users/{id}`, `GET /api/users/{id}`) | ❌ `401` | ✅ | ✅ | ✅ | ✅ | Detaylı mezun profili görmek için oturum açmak zorunludur. |
| **Kendi Profilini Düzenleme** (`GET/POST /users/{id}/edit`, `PUT/PATCH /api/users/{id}`) | ❌ `401` | ✅ *(Kendi)* | ✅ *(Kendi)* | ✅ *(Kendi)* | ✅ *(Tümü)* | **Sahiplik Kuralı (Ownership):** Normal roller yalnızca `auth.id === target.id` kaydını düzenleyebilir; aksi halde `403 Forbidden`. |
| **Kullanıcı Silme & Rol/Statü Değiştirme** (`POST /users/{id}/delete`, `DELETE /api/users/{id}`) | ❌ `401` | ❌ `403` | ❌ `403` | ❌ `403` | ✅ *(Tümü)* | Başka bir kullanıcıyı silmek veya rolünü `admin`/`faculty` yapmak yalnızca `admin` yetkisindedir. |
| **İş & Staj İlanlarını Listeleme / Detay** (`GET /jobs`, `GET /jobs/{id}`, `GET /api/jobs`, `GET /api/jobs/{id}`) | ✅ *(Aktif)* | ✅ | ✅ | ✅ | ✅ *(Tümü)* | `guest` yalnızca `status = 'active'` ilanları görür; `admin` taslak (`draft`) ve kapalı (`closed`) ilanları da görür. |
| **İlan Detayında Aday Listesi** (`GET /jobs/{id}` → "Gelen Başvurular") | ❌ | ❌ | ✅ *(Kendi İlanı)* | ✅ *(Kendi İlanı)* | ✅ *(Tümü)* | Adayların adı, e-postası, ön yazısı ve CV linki yalnızca ilan sahibine ve `admin`'e gösterilir. Başvuran kişi yalnızca **kendi** başvurusunun durumunu görür. Taslak (`draft`) ilanlar sahibi ve `admin` dışındakiler için `404` döner; `?status=` filtresi yalnızca `admin` için geçerlidir. (Hafta 13: önceden aday listesi ve taslak ilanlar herkese açıktı.) |
| **Yeni İş / Staj İlanı Yayınlama** (`POST /jobs`, `POST /api/jobs`, `POST /api/users/{id}/jobs`) | ❌ `401` | ❌ `403` | ✅ | ✅ | ✅ | **Öğrenciler iş ilanı yayınlayamaz (`403 Forbidden`).** İlan açma yetkisi yalnızca `alumnus`, `faculty` ve `admin` rollerine aittir. |
| **İlanı Güncelleme / Kapatma / Silme** (`PUT/DELETE /api/jobs/{id}`) | ❌ `401` | ❌ `403` | ✅ *(Kendi)* | ✅ *(Kendi)* | ✅ *(Tümü)* | **Sahiplik Kuralı:** `alumnus` ve `faculty` yalnızca kendi açtığı (`posted_by_user_id === auth.id`) ilanı düzenleyebilir/silebilir. |
| **İlana Başvuru Yapma** (`POST /jobs/{id}/apply`, `POST /api/jobs/{id}/applications`) | ❌ `401` | ✅ | ✅ | ❌ `403` | ❌ `403` | Yalnızca `student` ve `alumnus` aktif ilanlara başvurabilir. **Kendi İlanına Başvuru Yasağı:** İlan sahibi kendi ilanı için başvuru yapamaz. |
| **Kullanıcıya Özel Çalışma Alanı (`/dashboard`)** (`GET /dashboard`) | ❌ `401` | ✅ | ✅ | ✅ | ✅ | Giriş yapmış kullanıcının rolüne göre kendi profili, kendi ilanları ve kendi başvuruları için kişisel kontrol paneli. |
| **Kendi Başvurularını Takip / Geri Çekme** (`GET /my-applications`, `POST /my-applications/{id}/withdraw`, `GET /api/users/{id}/applications`) | ❌ `401` | ✅ *(Kendi)* | ✅ *(Kendi)* | ❌ `403` | ✅ *(Tümü / API)* | Kullanıcı yalnızca kendi başvurularını (`applicant_user_id === auth.id`) görebilir ve `withdrawn` durumuna çekebilir. |
| **İlanlarım & Gelen Başvuruları İnceleme** (`GET /my-jobs`, `POST /my-jobs/{id}/*`, `GET /api/jobs/{id}/applications`, `PATCH /api/applications/{id}`) | ❌ `401` | ❌ `403` | ✅ *(Kendi İlanı)* | ✅ *(Kendi İlanı)* | ✅ *(Tümü)* | İlan durumu yönetimi ve `reviewing`/`interview`/`accepted`/`rejected` güncellemesi yalnızca ilanın sahibine (`posted_by_user_id === auth.id`) veya `admin`'e aittir. |
| **Tüm Başvuruları Listeleme** (`GET /api/applications`) | ❌ `401` | ❌ `403` | ❌ `403` | ❌ `403` | ✅ | Ön yazılar ve aday iletişim bilgileri içerdiğinden yalnızca `admin`. |
| **Tek Başvuruyu Görüntüleme** (`GET /api/applications/{id}`) | ❌ `401` | ✅ *(Kendi)* | ✅ *(Kendi / Kendi İlanı)* | ✅ *(Kendi İlanı)* | ✅ *(Tümü)* | Yalnızca başvuran kişi, ilanın sahibi veya `admin`. |
| **Sistem Yönetimi, Admin Paneli, Migrasyonlar & Loglar** (`GET /admin`, `POST /admin/*`, `GET /api/migrations`, `logs/error.logs`) | ❌ `401` | ❌ `403` | ❌ `403` | ❌ `403` | ✅ | Yalnızca `admin` rolü Yönetici Paneli'ne erişebilir; kullanıcı rolü/durumu değiştirebilir, ilan ve başvuruları modere edebilir, sistem loglarını görür. **Hafta 13:** `GET /api/migrations` ve `GET /api/test-500` canlıda (`APP_ENV=production`) yalnızca `admin`'e açıktır (ziyaretçiye `401`), yerel geliştirmede açık kalır. |

---

### 8.4. Yetkilendirme İş Kuralları (Authorization Business Rules & Security Invariants)
Sistemin güvenliğini sağlamak amacıyla koyduğumuz zorunlu yetkilendirme kuralları:
1. **Ayrıcalık Yükseltme Engeli (Anti-Privilege Escalation Rule):**  
   * `/register` ve `/api/auth/register` uç noktalarından kayıt olan bir kullanıcı formdan yalnızca **`student`** veya **`alumnus`** rolünü seçebilir.  
   * Dışarıdan manipülasyonla `role=admin` veya `role=faculty` gönderilmesi halinde sistem isteği **`403 Forbidden` / `422 Unprocessable Content`** ile reddeder. `faculty` ve `admin` rolleri yalnızca mevcut bir `admin` tarafından veya doğrudan veritabanı seed/CLI aracılığıyla atanabilir.
2. **Hesap Durumu Denetimi (`users.status` Enforcement):**  
   * **`active`:** Rolüne tanımlı tüm izinleri kullanabilir.  
   * **`pending`:** Yeni kayıt olmuş ancak henüz doğrulanmamış hesap; yalnızca okuma yapabilir, yeni iş ilanı açamaz (`403`).  
   * **`suspended`:** Yönetici tarafından askıya alınmış hesap; giriş, ilan açma ve başvuru dahil tüm aksiyonları kilitlidir (`403 Forbidden`).
3. **Sahiplik Doğrulaması (Resource Ownership Check):**  
   * Herhangi bir kaynak üzerinde güncelleme/silme yapılırken yalnızca rol yeterli değildir; kullanıcının ID'si (`auth_user.id`) ile hedefin sahip ID'si (`posted_by_user_id`, `applicant_user_id`, `user_id`) eşleşmelidir (`admin` hariç).
4. **Kendi İlanına Başvuru Yasağı (Conflict of Interest):**  
   * Bir mezun (`alumnus`), kendi oluşturduğu iş ilanına (`job.posted_by_user_id === auth.id`) aday olarak başvuramaz.
5. **Standart Yetki Hata Kodları:**  
   * **`401 Unauthorized`:** Kimlik doğrulanmamış (`guest`) kullanıcının korumalı bir uç noktaya erişmeye çalışması.  
   * **`403 Forbidden`:** Kimliği doğrulanmış kullanıcının rolünün veya kaynak sahipliğinin ilgili işlem için yetersiz olması.

---

## 📋 9. Sistem İş Kuralları ve Doğrulama Sözleşmesi (Business Rules & Validation Contract - Hafta 07)

Doç. Dr. Emre Akadal'ın Hafta 07 standartları gereğince, sistemin veri bütünlüğünü ve kararlılığını sağlamak üzere hem veritabanı (DDL constraints) hem de uygulama katmanında (`App\Models\JobPosting::validate` ve `ApiJobController`) denetlenen kurallar aşağıda tanımlanmıştır.

### 9.1. `JobPosting` (İş/Staj İlanı) Temel Kuralları (Hoca Direktifi)
* **`title` (İlan Başlığı):**
  * **Zorunluluk:** `REQUIRED` (Boş bırakılamaz, `null` olamaz, sadece boşluklardan oluşamaz).
  * **Uzunluk:** Minimum 3 karakter, **en fazla 120 karakter** (`max 120 characters`). 120 karakteri aşan istekler reddedilir.
* **`company_name` / `company` (Şirket/Kurum Adı):**
  * **Zorunluluk:** `REQUIRED` (Zorunludur).
  * **Uzunluk:** Minimum 2 karakter, **en fazla 120 karakter** (`max 120 characters`).
* **`location` / `city` (Şehir/Lokasyon):**
  * **Zorunluluk:** `OPTIONAL` (Opsiyoneldir). Girilmediğinde varsayılan olarak `'İstanbul, Türkiye'` atanır.
  * **Uzunluk:** Girilmişse en fazla 100 karakter olabilir.
* **`description` (İlan Açıklaması):**
  * **Zorunluluk:** `OPTIONAL` (Opsiyoneldir). Boş bırakılabilir veya sonradan doldurulabilir.

### 9.2. `JobPosting` İçin Eklediğimiz Sistem Kuralları (Domain Specific Invariants)
Sistemin kurumsal ciddiyetini ve veri kalitesini korumak amacıyla geliştirdiğimiz ek iş kuralları:
1. **İlan Sahibi Bütünlüğü (`posted_by_user_id`):** İlanı açan kullanıcı ID'si veritabanında (`users`) kayıtlı ve aktif bir kullanıcı olmalıdır. Hayali veya silinmiş ID ile ilan açılamaz.
2. **Maaş Skalası Mantıksal Tutarlılığı (`salary_min` & `salary_max`):**
   * Maaş değerleri negatif olamaz (`salary_min >= 0` ve `salary_max >= 0`).
   * Her iki alan da girilmişse, **Asgari maaş azami maaştan büyük olamaz** (`salary_min <= salary_max`). Mantık hatası içeren istekler HTTP 422 ile reddedilir.
3. **Para Birimi Kısıtı (`salary_currency`):** Yalnızca geçerli para birimleri kabul edilir: `TRY`, `USD`, `EUR`.
4. **İletişim E-Postası Doğrulaması (`contact_email`):** Opsiyoneldir; ancak girilmişse RFC 5322 standardına uygun geçerli bir e-posta formatı (`filter_var(..., FILTER_VALIDATE_EMAIL)`) olmalıdır.
5. **Harici Başvuru Bağlantısı (`application_url`):** Opsiyoneldir; girilmişse `http://` veya `https://` protokolüne sahip geçerli bir URL olmalıdır.
6. **Çalışma Biçimi Enum Denetimi (`employment_type`):** Yalnızca izin verilen türler seçilebilir: `['Tam Zamanlı', 'Yarı Zamanlı', 'Staj', 'Sözleşmeli', 'Freelance']`.
7. **Çalışma Ortamı Enum Denetimi (`workplace_type`):** Yalnızca: `['Ofisten', 'Hibrit', 'Uzaktan / Remote']`.
8. **İlan Statüsü (`status`):** Yalnızca: `['active', 'closed', 'draft', 'archived']`.
9. **Son Başvuru Tarihi (`deadline`):** Opsiyoneldir; girilmişse `YYYY-MM-DD` biçiminde olmalı ve **geçmiş bir tarih olamaz** (`deadline >= CURRENT_DATE`).
10. **Maaş Para Birimi Çevirisi (Hafta 12 - Dış Servis):** `salary_min`, `salary_max` ve `salary_currency` veritabanında **daima orijinal para birimiyle** saklanır. Diğer para birimlerindeki karşılıklar `App\Services\ExchangeRateService` tarafından Frankfurter API'den alınan ECB referans kurlarıyla yalnızca **gösterim sırasında** hesaplanır (`salary_converted` alanı, web arayüzü ve `GET /api/jobs*`) ve veritabanına yazılmaz. Kurlar veritabanında değil `data/cache/exchange_rates.json` önbellek dosyasında tutulur (vars. 6 saat); bu nedenle şemada yeni bir tablo yoktur. Kur alınamazsa çeviri gösterilmez, ilan verisi etkilenmez.

### 9.3. `JobApplication` (Başvuru) İş Kuralları
1. **Aktif İlan Kuralı:** Yalnızca statüsü `active` olan iş ilanlarına başvuru yapılabilir. Kapanmış (`closed`) veya arşivlenmiş ilanlara gelen başvurular HTTP 400 ile engellenir.
2. **Mükerrer Başvuru Yasağı (Duplicate Protection):** Bir mezun/öğrenci, aynı ilana birden fazla başvuru yapamaz (`UNIQUE(job_posting_id, applicant_user_id)`). Tekrarlanan başvurular HTTP 409 Conflict döner.
3. **CV & Portfolyo Bağlantıları (`resume_url`, `portfolio_url`):** Opsiyoneldir; girilmişse geçerli URL formatında olmalıdır.
4. **Statü Yaşam Döngüsü (`status`):** Başvuru ilk oluştuğunda `'applied'` durumundadır. Geçişler yalnızca: `['applied', 'reviewing', 'interview', 'accepted', 'rejected', 'withdrawn']`.
5. **Geri Çekilen Başvurunun Yeniden Gönderilmesi:** `withdrawn` durumundaki başvuru yeni bilgilerle yeniden gönderilebilir; ikinci bir satır açılmaz, mevcut kayıt `applied` durumuna döner ve `applied_at` güncellenir (`JobApplication::resubmit()`).
6. **Ön Yazı Sınırı:** `cover_letter` en fazla 2000 karakterdir (`422`).

> **Hafta 13 uygulama notu:** Kural 1–3 bu sözleşmede tanımlıydı ancak kodda uygulanmıyordu. Mükerrer başvuru veritabanı `UNIQUE` kısıtına takılıp **`500`** veriyordu; CV/portfolyo linkleri hiç kaydedilmiyordu. Artık `JobApplication::validate()`, `findByJobAndUser()` ve `resubmit()` ile web (`POST /jobs/{id}/apply`) ve API (`POST /api/jobs/{id}/applications`) aynı kuralları uygular. Web formu Post/Redirect/Get kullanır: başarı veya hata mesajı yönlendirme sonrası bir kez gösterilir, sayfa yenilenince form tekrar gönderilmez.

### 9.4. Postman Geçersiz İstekler ve Hata Kodları Matrisi (Postman Invalid Requests Matrix)
API uç noktalarına gönderilen geçersiz isteklere sistemin verdiği standart HTTP yanıtları:

| Senaryo / Geçersiz İstek | Gönderilen Hatalı Payload / URL | Beklenen HTTP Kodu | Dönen Hata Alanı / Mesajı |
| :--- | :--- | :---: | :--- |
| **1. Başlık Eksik (Title Missing)** | `{"company_name": "Getir"}` | `422 Unprocessable` | `"title": "İlan başlığı (title) zorunludur."` |
| **2. Başlık 120 Karakteri Aşıyor** | `{"title": "Çok Uzun Başlık (121+ karakter)...", "company_name": "Trendyol"}` | `422 Unprocessable` | `"title": "İlan başlığı (title) en fazla 120 karakter olabilir."` |
| **3. Şirket Adı Eksik (Company Missing)** | `{"title": "Backend Dev"}` | `422 Unprocessable` | `"company_name": "Şirket / kurum adı (company_name) zorunludur."` |
| **4. Mantıksız Maaş Aralığı (Min > Max)** | `{"title": "Dev", "company_name": "A", "salary_min": 90000, "salary_max": 50000}` | `422 Unprocessable` | `"salary_range": "Asgari maaş (salary_min), azami maaştan (salary_max) büyük olamaz."` |
| **5. Negatif Maaş Girişi** | `{"title": "Dev", "company_name": "A", "salary_min": -500}` | `422 Unprocessable` | `"salary_min": "Asgari maaş (salary_min) 0 veya pozitif bir değer olmalıdır."` |
| **6. Geçersiz E-Posta Formatı** | `{"title": "Dev", "company_name": "A", "contact_email": "gecersiz-email"}` | `422 Unprocessable` | `"contact_email": "İletişim e-posta adresi geçerli formatta olmalıdır."` |
| **7. Geçersiz Çalışma Tipi (Enum)** | `{"title": "Dev", "company_name": "A", "employment_type": "Uzayda Çalışma"}` | `422 Unprocessable` | `"employment_type": "Geçersiz çalışma biçimi."` |
| **8. Geçmiş Son Başvuru Tarihi** | `{"title": "Dev", "company_name": "A", "deadline": "2020-01-01"}` | `422 Unprocessable` | `"deadline": "Son başvuru tarihi geçmiş bir tarih olamaz."` |
| **9. Geçersiz / Boş JSON Gövdesi** | `{ invalid_json... }` veya boş body | `400 Bad Request` | `"error": "Geçersiz JSON sözdizimi"` veya `"Boş istek gövdesi"` |
| **10. Olmayan İlan ID'si (GET/PUT/DELETE)** | `GET /api/jobs/99999` veya `GET /api/jobs/abc` | `404 Not Found` / `400 Bad Request` | `"error": "İş ilanı bulunamadı (ID: 99999)"` |
| **11. Geçersiz Para Birimi (Enum)** | `{"title": "Dev", "company_name": "A", "salary_min": 1000, "salary_currency": "GBP"}` | `422 Unprocessable` | `"salary_currency": "Geçersiz para birimi (salary_currency). Yalnızca TRY, USD veya EUR seçilebilir."` |

### 9.5. HTTP Ara Katmanları ve Hata Bekçileri (Middlewares & Guardians - Hafta 07 & Hafta 09)

Sistem mimarisine sunucu kararlılığını, hata izlenebilirliğini ve rol bazlı yetkilendirme (RBAC) güvenliğini sağlayan dört temel ara katman dahil edilmiştir:

1. **`LoggerMiddleware` (`App\Middlewares\LoggerMiddleware`):**
   * **İşlevi:** Client'tan server'a ulaşan tüm HTTP isteklerinde anında devreye girer. İstek tamamlandığında yanıt durum kodu (`http_response_code`) ve toplam süreyi (`microtime`) hesaplayarak sunucu terminaline yapısal log basar ve dosyaya kaydeder.
   * **Terminal Formatı (Düzeltilmiş):**
     ```text
     time 10.20.39 method:POST route:/user response type : 201 duration :18.4ms
     ```
   * **Kalıcı Dosya Kaydı (`logs/`):**
     * **`logs/requests.log`:** Sistemden geçen tüm isteklerin tarih, IP ve metodunu tutar.
     * **`logs/error.logs`:** HTTP 4xx ve 5xx hata durumlarında otomatik olarak hata kaydı oluşturur.

2. **`NotFoundGuardianMiddleware` (`App\Middlewares\NotFoundGuardianMiddleware` - 404 Guardian):**
   * **İşlevi:** Eşleşmeyen rotalarda yalnızca standart bir 404 kodu vermek yerine, hatanın **somut sebebini (reason)** ve akıllı yönlendirmeleri sunar.
   * **Hata Analiz Motoru:**
     * **Method Not Allowed:** İstenen rota var fakat HTTP metodu uyuşmuyorsa izin verilen metotları döner (`METHOD_NOT_ALLOWED_ON_ENDPOINT`).
     * **Yazım Hatası (Typo Detection):** Levenshtein algoritmasıyla en yakın geçerli rotaları önerir (`TYPO_OR_SIMILAR_ROUTE`).
   * **Dosya Kaydı:** Oluşan 404 gerekçesini `logs/error.logs` dosyasına yazar.
   * **Çift Modlu Yanıt:** API istemcileri için JSON, web kullanıcıları için Bootstrap 404 Guardian kartı çizer.

3. **`ServerErrorGuardianMiddleware` (`App\Middlewares\ServerErrorGuardianMiddleware` - 5xx Guardian):**
   * **İşlevi:** 500'lü (500, 502, 503) tüm sunucu hatalarını, veritabanı kesintilerini ve yakalanamayan PHP `Throwable` istisnalarını yakalar.
   * **Güvenli Hata Sözleşmesi:** Sistem şifrelerini veya sunucu dosya yollarını istemciye sızdırmadan gerekçeli (reason) ve benzersiz bir takip numaralı (`error_id`, örn: `ERR-A1B2C3D4`) yanıt döner.
   * **Derinlemesine Loglama:** Hatanın sınıfını, sebebini, kaynak dosyasını, satırını ve tam çağrı yığınını (stack trace) `logs/error.logs` dosyasına arşivler.
   * **Test Uç Noktası:** `GET /api/test-500` rotası üzerinden 5xx Guardian'ın devreye girişi anında test edilebilir.
   * **Veritabanına ulaşılamazsa (Hafta 14):** `Database::connect()` hatayı ekrana düz metin yazıp çalışmayı durdurmaz, genel mesajlı bir `PDOException` fırlatır (ayrıntı ve dosya yolu yalnızca sunucu günlüğüne). Web sayfalarında 500 sayfası, API'de JSON hata, `GET /api/health`'te `503 unhealthy` döner. Önceden kullanıcı ham SQL hatasını görüyor, sağlık kontrolü de JSON yerine düz metin dönüyordu.
   * **Görünüm (Hafta 14):** 500 sayfası 403/404 ile aynı lacivert-altın düzendedir; emoji ve günlük dosyasının yolu gösterilmez, takip numarası ve saat (İstanbul) gösterilir.

4. **`AuthMiddleware` (`App\Middlewares\AuthMiddleware` - Kimlik Doğrulama & RBAC Bekçisi - Hafta 09):**
   * **İşlevi:** Oturum durumunu (`$_SESSION['user']`), kullanıcı rollerini (`guest`, `student`, `alumnus`, `faculty`, `admin`), kaynak sahipliğini (ownership) ve çıkar çatışması (conflict of interest) kurallarını Web ve REST API katmanlarında merkezi olarak denetler.
   * **Temel Bekçi Metodları:**
     * `requireAuth($isApi)`: Oturum açmamış isteklerde Web'i `/login?from=...` adresine yönlendirir, API'de `401 Unauthorized` JSON döner.
     * `requireRole($allowedRoles, $isApi)`: Kullanıcının rolü izin verilen listede değilse Web'de `views/errors/403.php`, API'de `403 Forbidden` JSON döner.
     * `requireCanPostJob($isApi)`: İş ilanı açma (`POST /jobs`, `POST /api/jobs`) yetkisini yalnızca `alumnus`, `faculty` ve `admin` ile sınırlar; **`student` rolünü `403 Forbidden` ile engeller.**
     * `requireCanManageJob($job, $isApi)`: İlan güncelleme/silme ve başvuruları görüntüleme için `posted_by_user_id === auth.id` veya `admin` şartını denetler.
     * `requireCanApplyJob($job, $isApi)`: Yalnızca `student` ve `alumnus` başvuru yapabilir; kendi ilanına başvuruyu (`Conflict of Interest`) `403 Forbidden` ile engeller.
     * `requireCanEditUser($targetUserId, $isApi)`: Profil düzenleme/silmede `auth.id === target.id` veya `admin` sahipliğini zorunlu kılar.

5. **Generic 404 & 403 Sayfaları ve Geçersiz İstek Yönlendirmesi:**
   * **Merkezi Hata Görünümü:** `views/errors/404.php` ve `App\Controllers\ErrorController::notFound` (`GET /404`).
   * **Yönlendirme Protokolü:** Sistemde tanımlı olmayan bir web rotasına istek geldiğinde, `NotFoundGuardianMiddleware` kullanıcıyı doğrudan `/404?from={path}&reason={reason}` adresine yönlendirir (HTTP 302 Redirect).
   * **Otomatik Geri Dönüş:** Generic 404 ekranında 6 saniyelik geri sayım sayacı çalışır ve kullanıcıyı otomatik olarak Ana Sayfa'ya (`/`) yönlendirir (kullanıcı isterse yönlendirmeyi butonla durdurabilir).
   * **API Ayrımı:** REST API uç noktaları (`/api/*`) redirect edilmez; doğrudan yapılandırılmış JSON 404 hata nesnesi döner.

<a id="password-reset-rules"></a>
### 9.6. Şifre Sıfırlama (Password Reset) İş Kuralları (Hafta 12)

Akış `App\Services\PasswordResetService` (Service Layer) tarafından yönetilir; e-postalar `App\Services\MailtrapService` (Out Service) ile gönderilir.

```mermaid
sequenceDiagram
    autonumber
    actor U as Kullanıcı
    participant C as AuthController
    participant S as PasswordResetService
    participant DB as users / password_resets
    participant M as MailtrapService
    U->>C: POST /forgot-password (email)
    C->>S: requestReset(email, ip)
    S->>DB: Kullanıcı aktif mi? Son 60 sn'de talep var mı?
    S->>DB: Eski token'ları iptal et, yeni token_hash kaydet
    S->>M: sendPasswordResetEmail(user, APP_URL/reset-password?token=...)
    C-->>U: Tek tip mesaj (kayıtlı olsun/olmasın)
    U->>C: POST /reset-password (token, password, password_confirm)
    C->>S: resetPassword(...)
    S->>DB: Token geçerli mi? → password_hash güncelle, used_at doldur
    S->>M: sendPasswordChangedEmail(user)
    C-->>U: 302 → /login?reset=1
```

1. **Hesap Gizliliği (Anti-Enumeration):** `POST /forgot-password` ve `POST /api/auth/forgot-password`, e-posta sistemde kayıtlı olsun ya da olmasın **aynı mesajla** (`200`) yanıt verir. Yalnızca e-posta formatı geçersizse `422` döner.
2. **Token Üretimi ve Saklama:** 256 bit (`random_bytes(32)`, 64 hex karakter) rastgele token üretilir; veritabanına yalnızca `hash('sha256', $token)` yazılır.
3. **Geçerlilik Süresi:** Token **60 dakika** geçerlidir (`expires_at`). Süresi dolan token ile yapılan istekler `400 Bad Request` döner.
4. **Tek Kullanımlık Token:** Başarılı sıfırlamada `used_at` doldurulur; aynı bağlantı ikinci kez kullanılamaz (`400`).
5. **Tek Geçerli Bağlantı:** Yeni talep oluşturulduğunda kullanıcının önceki kullanılmamış token'ları iptal edilir (`used_at` doldurulur).
6. **İstek Sınırlama (Throttle):** Aynı hesap için **60 saniyede en fazla 1** sıfırlama e-postası gönderilir; fazlası sessizce yok sayılır (yanıt yine tek tip mesajdır).
7. **Parola Kuralı:** Yeni parola kayıt ile aynı kurala tabidir (`User::validatePasswordStrength()`): en az 6 karakter, en az 1 harf ve 1 rakam; `password_confirm` ile eşleşmelidir. Aksi halde `422`.
8. **Hesap Durumu:** `suspended` hesaplara sıfırlama e-postası gönderilmez; askıdaki bir hesabın parolası değiştirilemez (`403`).
9. **Bağlantı Güvenliği (Host Header Injection Koruması):** Sıfırlama bağlantısı istek başlığındaki `Host` değerinden değil, `.env` içindeki `APP_URL` değerinden üretilir.
10. **Bildirim:** Parola değiştiğinde kullanıcıya *"Parolanız Değiştirildi"* güvenlik e-postası gönderilir.

<a id="login-throttle-rules"></a>
### 9.7. Giriş Güvenliği (Brute-Force Koruması ve Demo Hesaplar) (Hafta 13)

Canlıya çıkıştan sonra yapılan güvenlik denetiminde eklenen kurallar (`App\Models\LoginAttempt`, `App\Models\User::authenticate`):

1. **E-posta Kilidi:** Aynı e-posta için 15 dakika içinde **5** başarısız denemeden sonra o e-postayla giriş 15 dakika kilitlenir. Kilit süresince doğru parola da reddedilir.
2. **IP Kilidi:** Aynı IP adresinden 15 dakika içinde **20** başarısız denemeden sonra o IP'den giriş 15 dakika kilitlenir (farklı e-postaların sırayla denenmesini engeller).
3. **Hata Kodu:** Kilitliyken web formu ve `POST /api/auth/login` **`429 Too Many Requests`** döner; `Retry-After` başlığı kalan süreyi saniye olarak verir.
4. **Sıfırlama:** Başarılı girişte o e-postanın deneme geçmişi silinir.
5. **Parolasız Hesaplar:** Tohum veriden gelen ve `password_hash` değeri boş olan hesaplar yerel geliştirmede demo parolalarıyla (`Alumni2026!`, `Secret123`) açılabilir. **Canlıda (`APP_ENV=production`) bu kolaylık tamamen kapalıdır**; bu hesaplar yalnızca "Şifremi unuttum" akışıyla parola belirleyerek kullanılabilir.
   * **Herkese açık demo parolaları canlıda tamamen geçersizdir:** Eski kolaylık, demo parolasıyla ilk girişte bu parolayı hesaba gerçek parola olarak kaydediyordu; bu yüzden canlıda bazı hesapların kayıtlı parolası `Alumni2026!` olmuştu (Dr. Ahmet Aydın hesabına dışarıdan girilmesinin sebebi). Artık canlıda `User::PUBLIC_DEMO_PASSWORDS` listesindeki parolalarla, veritabanındaki özetle eşleşse bile giriş reddedilir ve bu parolalar kayıt veya sıfırlamada yeni parola olarak seçilemez (`422`).
6. **Demo Kartları:** `/login` sayfasındaki tek tıkla doldurulan demo hesap kartları yalnızca yerel geliştirmede gösterilir.

<a id="profile-rules"></a>
### 9.9. Mezun Profili ve Rehber Kuralları (Hafta 13)

1. **Biyografi:** `bio` en fazla 500 karakter; satır sonları korunur, HTML olarak yorumlanmaz.
2. **Şehir:** `city` en fazla 100 karakter.
3. **Sosyal Bağlantılar:** `linkedin_url` yalnızca `linkedin.com`, `github_url` yalnızca `github.com` (veya alt alan adı) olabilir. `linkedin.com/in/ad` gibi şemasız girişler `https://` ile tamamlanır; `linkedin.com.evil.io` gibi benzer görünen alan adları reddedilir (`422`). Bağlantılar `rel="noopener noreferrer"` ile yeni sekmede açılır.
4. **Boş Alan:** Boş bırakılan profil alanı `NULL` saklanır; kullanıcı başına tek profil satırı vardır (`UNIQUE user_id`). Profil satırı ilk kayıtta oluşturulur.
5. **Hesap Bilgileri:** Profil düzenlemede e-posta zorunludur, geçerli formatta olmalı ve başka bir hesaba ait olmamalıdır (önceden `500` hatası veriyordu). Ad 2–150 karakter, mezuniyet yılı 1950–2040.
6. **Görünürlük:** Profil detayı (`GET /users/{id}`, `GET /api/users/{id}` → `profile` nesnesi) oturum gerektirir. Rehber listesinde şehir ve sosyal bağlantı simgeleri yalnızca giriş yapmış kullanıcılara gösterilir; API ziyaretçi yanıtından bu alanları çıkarır.
7. **Rehber Filtreleri:** `GET /users` ve `GET /api/users` aynı sorguyu kullanır (`User::directory()`): `q` (ad, şirket, bölüm, yıl; e-posta yalnızca üyeler için), `role`, `year`, `department` (tam eşleşme), `sort` = `newest` | `name_asc` | `year_desc`.
8. **Düzenleme ve Silme Kontrolleri:** "Düzenle" butonları yalnızca hesabın sahibine ve `admin`'e, "Sil" yalnızca `admin`'e gösterilir; `admin` kendi hesabını web'den de silemez (`403`).

<a id="skill-rules"></a>
### 9.10. Yetenekler, İlan Düzenleme ve Listeler (Hafta 14)

1. **Yetenek Sayısı ve Uzunluğu:** Kullanıcı başına en fazla 15 yetenek; her biri 2–40 karakter. Aykırı girişte profil kaydedilmez (`422`).
2. **Tekillik:** Büyük/küçük harf ve Türkçe karakter farkı aynı yetenek sayılır (`sql` ve `SQL` tek kayıt). Var olan yetenek yeniden kullanılır, yoksa `skills` tablosuna `Genel` kategorisiyle eklenir; liste her kayıtta kullanıcının seçimiyle değiştirilir.
3. **İlan Düzenleme/Silme (Web):** `GET/POST /my-jobs/{id}/edit` ve `POST /my-jobs/{id}/delete` yalnızca ilan sahibine ve `admin`'e açıktır (`AuthMiddleware::requireCanManageJob`, aksi halde `403`). Silme, ilana gelen başvuruları da siler (`ON DELETE CASCADE`). Düzenlemede boş bırakılan maaş ve son başvuru tarihi `NULL` olur; son tarihi değişmemiş eski bir ilan "geçmiş tarih" hatası almadan düzenlenebilir.
4. **Başvuru Geri Çekme:** İlan detayından geri çekme (`return_to=job`) kullanıcıyı aynı ilana döndürür; geri çekilen başvuru daha sonra yeniden gönderilebilir (Kural 9.3).
5. **Yayın Sonrası Yönlendirme:** Web'den yayınlanan ilan sonrası `/jobs`'a yönlendirilir (Post/Redirect/Get); sayfa yenilendiğinde form yeniden gönderilmez.
6. **Sayfalama:** `/jobs` sayfa başına 12, `/users` ve `/admin` sekmeleri 15 kayıt gösterir (`App\Core\Paginator`, `?page=`, admin'de `upage` / `jpage` / `apage`). Geçersiz veya aralık dışı sayfa numarası en yakın geçerli sayfaya çekilir. Admin aramasında rol (`urole`) ve ilan durumu (`jstatus`) yalnızca izin verilen değerleri kabul eder.

<a id="rate-limit-rules"></a>
### 9.11. Kayıt ve Şifre Sıfırlama İstek Sınırı (Hafta 14)

1. **Kayıt:** Aynı IP'den saatte en fazla 5 başarılı kayıt (`RATE_LIMIT_REGISTER_PER_HOUR`). Aşılırsa web'de ve API'de `429` + `Retry-After`; geçersiz kayıt denemeleri sayılmaz.
2. **Şifre Sıfırlama:** Aynı IP'den 15 dakikada en fazla 5 istek (`RATE_LIMIT_RESET_PER_15MIN`); kayıtlı olmayan e-postalar için yapılan istekler de sayılır (e-postanın kayıtlı olup olmadığı anlaşılmaz). Kullanıcı başına sınır (Kural 9.6) ayrıca geçerlidir.
3. **Kapsam:** Girişteki deneme sınırı (Kural 9.7) değişmez; sayaçlar ayrı tablolarda tutulur. Uçtan uca test konteynerinde sınırlar yükseltilir, sınırlayıcı ayrı bir testle doğrulanır.

<a id="account-rules"></a>
### 9.12. Hesap Ayarları: Parola Değiştirme ve Hesap Silme (Hafta 14)

1. **Mevcut Parola Zorunlu:** `POST /account/password` ve `POST /account/delete` mevcut parolayı ister; doğrulama `User::authenticate()` ile yapılır (canlıda herkese açık demo parolalar reddedilir).
2. **Parola Tahmini Koruması:** Bu formlardaki yanlış parola denemeleri giriş kilidine sayılır (Kural 9.7).
3. **Yeni Parola:** Kayıttaki güç kuralına uyar ve mevcut paroladan farklı olmalıdır; değişiklikten sonra oturum kimliği yenilenir ve kullanıcıya bilgilendirme e-postası gönderilir.
4. **Hesap Silme:** Onay kutusu da gerekir. Profil, yetenekler, yayınlanan ilanlar ve başvurular silinir (`ON DELETE CASCADE`); oturum kapatılır. `admin` kendi hesabını silemez (`403`).

<a id="email-verification-rules"></a>
### 9.13. E-posta Doğrulama (Hafta 14)

1. **Kayıt:** Web ve API kaydında hoş geldin e-postası doğrulama bağlantısını içerir (`GET /verify-email?token=...`). Bağlantı 48 saat geçerli, tek kullanımlıktır; yalnızca SHA-256 özeti saklanır, bağlantı `APP_URL`'den üretilir. Yeni bağlantı önceki kullanılmamış bağlantıları iptal eder.
2. **Mevcut ve admin hesapları:** 019 migrasyonundan önceki hesaplar ve admin'in oluşturduğu hesaplar doğrulanmış sayılır.
3. **E-posta değişikliği:** Profil (web) veya `PUT/PATCH /api/users/{id}` ile e-posta değişince doğrulama sıfırlanır ve yeni adrese bağlantı gider.
4. **Yeniden gönderme:** `POST /verify-email/resend` kullanıcı başına 60 saniyede bir, IP başına 15 dakikada 5 istek (`RATE_LIMIT_VERIFY_PER_15MIN`).
5. **Zorunlu mod:** `EMAIL_VERIFICATION_REQUIRED=true` ise doğrulanmamış hesaplar ilan yayınlayamaz ve başvuru yapamaz (`403`, admin hariç). Varsayılan `false`: e-postalar gerçek gelen kutularına ulaşmıyorsa (Mailtrap Sandbox) kimse kilitlenmez, yalnızca panelde ve Hesap Ayarları'nda hatırlatma gösterilir.
6. **Şema yoksa:** `users.email_verified_at` sütunu yoksa (migrasyon uygulanmamış yerel veritabanı) özellik kapalı sayılır; sütun yalnızca migrasyonla eklenir.

<a id="messaging-rules"></a>
### 9.14. Site İçi Mesajlaşma (Hafta 14)

Ana sayfa "sorularınızı doğrudan sorun" diyordu ama mezunlara ulaşmanın bir yolu yoktu. Canlı e-posta sürücüsü test kutusuna gittiği için mesajlar e-postayla değil, site içinde iletilir.

1. **Rotalar:** `GET /messages` (gelen kutusu, en yeni konuşma üstte), `GET /messages/{userId}` (konuşma), `POST /messages/{userId}` (gönder, ardından `/messages/{userId}#latest`'e yönlendirir). Profil sayfasında başkasının profilinde "Mesaj Gönder" butonu bulunur.
2. **Erişim:** Yalnızca giriş yapmış kullanıcılar (misafir giriş sayfasına `?from=` ile yönlenir). Konuşma her zaman oturumdaki kullanıcı ile URL'deki kişi arasında okunur, başkalarının konuşması açılamaz. Kendine mesaj → gelen kutusuna yönlendirme, olmayan kullanıcı → `404`.
3. **Okundu bilgisi:** Konuşma açılınca karşı taraftan gelen mesajlar okundu işaretlenir. Okunmamış sayısı navbar'daki mesaj simgesinde, hesap menüsünde ve mobilde ☰ butonundaki kırmızı noktada gösterilir. Gönderen kendi mesajının altında "Gönderildi / Okundu" görür.
4. **Doğrulama:** Mesaj 1–2000 karakter (boş/uzun → `422`). Pasif veya yasaklı hesap gönderemez ve alamaz (`403`, formu gizlenir). `EMAIL_VERIFICATION_REQUIRED=true` iken doğrulanmamış hesap gönderemez.
5. **Spam sınırı:** Kullanıcı başına 10 dakikada 20 mesaj (`RATE_LIMIT_MESSAGES_PER_10MIN`, `rate_limits` tablosunda `message` eylemi, anahtar `user:<id>`). Aşılırsa `429` ve `Retry-After`.
6. **Güvenlik ve gizlilik:** Formlar CSRF korumalıdır, metin her zaman `htmlspecialchars` ile basılır. Hesap silinince gönderdiği ve aldığı mesajlar karşı tarafın gelen kutusundan da silinir (`ON DELETE CASCADE`). Gizlilik sayfası buna göre güncellendi.

<a id="mentor-rules"></a>
### 9.15. Mentorluk (Hafta 14)

Mesajlaşma eklendikten sonra öğrencilerin kime yazacağını bilmesi için mezun ve akademisyenler profillerinde mentorluk verdiklerini ve konularını belirtir.

1. **Kim mentor olabilir:** Mezun, akademisyen ve admin. Öğrenci hesabının düzenleme ekranında bu bölüm yoktur; alanları elle gönderse bile mentor olarak kaydedilmez.
2. **Konular:** Sabit listeden (`Profile::MENTOR_TOPICS`): CV ve başvuru, mülakat hazırlığı, kariyer planlama, staj bulma, yazılım ve teknoloji, veri ve analitik, finans ve bankacılık, danışmanlık, girişimcilik, akademik kariyer, yurt dışında kariyer. Mentor olan en az 1, en fazla 5 konu seçer (aksi `422`). Formda her konu ayrı bir kutucuktur (`mentor_topic_cv=1`), çünkü `Security::normalizeRequestInput()` dizi parametrelerini boşaltır.
3. **Kısmi güncelleme:** Mentorluk alanları yalnızca form `mentor_form=1` gönderdiğinde değişir; mentorluk bölümü olmayan bir kayıt (eski form, API) mentor durumunu silmez.
4. **Görünüm:** Profilde altın renkli "Mentor" rozeti ve "Mentorluk veriyor" kutusu (konular `/users?topic=...` bağlantısı, başkasının profilinde "Mentorluk iste" → mesaj). Rehberde isim yanında rozet. Ana sayfadaki "Profiller & Mentorluk" kartı mentor sayısını gösterir ve `/users?mentor=1`'e gider.
5. **Filtreler:** `GET /users?mentor=1` ve `?topic=<anahtar>` (konu seçilince yalnızca o konudaki mentorlar). Aynı parametreler `GET /api/users`'ta da çalışır, yanıtta `is_mentor` (bool) ve `mentor_topics` alanları bulunur. Bilinmeyen konu yok sayılır.
6. **Durum ve rol:** Pasif/yasaklı hesaplar ve sonradan öğrenciye çevrilen hesaplar mentor listesinde ve rozette görünmez.
7. **Demo veri:** Migrasyon 021 yalnızca kurgusal demo hesapları (Elif Kaya, Can Öztürk, Zeynep Arslan, Dr. Ahmet Aydın) mentor olarak işaretler.

<a id="graduation-role-rules"></a>
### 9.16. Öğrenci / Mezun Ayrımı Mezuniyet Yılından (Hafta 14)

1. **Kural:** Öğrenci ve mezun hesaplarında rol mezuniyet yılından türetilir (`User::roleForGraduationYear`). Yıl içinde bulunulan yıl (`date('Y')`, 2026) veya öncesiyse **Mezun**, sonrasıysa **Öğrenci** olur; öğrencide yıl "beklenen mezuniyet yılı"dır. Yıl boşsa rol değişmez. Akademisyen ve admin hesapları etkilenmez.
2. **Nerede uygulanır:** Kayıt (web ve API), admin'in kullanıcı eklemesi ve rol değiştirmesi, profil güncellemesi (web, `PUT/PATCH /api/users/{id}`). Kendi hesabını güncelleyen kullanıcının oturumdaki rolü de yenilenir.
3. **Yıl değişince:** `User::syncGraduationRoles()` uyumsuz kayıtları düzeltir; ana sayfa, mezun rehberi, admin paneli ve girişte çalışır. Önce yalnızca okur, uyumsuz kayıt yoksa veritabanına yazmaz. Böylece ör. 2027'ye girildiğinde beklenen yılı 2027 olan öğrenciler kendiliğinden mezun olur (ilan yayınlama yetkisi kazanır). Mevcut veriler deploy sonrası ilk ziyarette düzelir; ayrı bir migrasyon yoktur (yıl hesabı SQLite/MySQL arasında farklıdır).
4. **Formlar:** Kayıt ve profil formunda yılın altında kural yazar ("2026 veya öncesi: Mezun"). Kayıt formunda Öğrenci seçilip geçmiş bir yıl girilmişse alan gelecek yıla, Mezun seçilip gelecek bir yıl girilmişse içinde bulunulan yıla çekilir.

<a id="event-rules"></a>
### 9.17. Etkinlikler (Hafta 14)

1. **Rotalar:** `GET /events` (yaklaşan etkinlikler en yakın önce, altta geçmiş etkinlikler; `?type=meetup|career|seminar|workshop`, giriş yapana `?mine=1` "Katılacaklarım"), `GET /events/{id}`, `GET /events/new` + `POST /events`, `GET|POST /events/{id}/edit`, `POST /events/{id}/cancel` (iptal / yeniden etkinleştir), `POST /events/{id}/delete`, `POST /events/{id}/attend`, `POST /events/{id}/leave`, `GET /events/{id}/calendar.ics`. Navbar'da "Etkinlikler", ana sayfada en yakın 3 aktif etkinlik.
2. **Görünürlük:** Liste ve detay herkese açıktır. Katılımcı adları yalnızca giriş yapanlara gösterilir (misafir yalnızca sayıyı görür). Çevrim içi katılım bağlantısı yalnızca katılımcılara ve etkinliği yönetebilenlere gösterilir; misafirin takvim dosyasında da bağlantı yoktur.
3. **Oluşturma ve yönetim:** Etkinliği aktif **akademisyen** ve **admin** oluşturur (öğrenci/mezun → `403`). `EMAIL_VERIFICATION_REQUIRED=true` iken akademisyenin e-postası doğrulanmış olmalıdır. Düzenleme, iptal ve silme: etkinliği oluşturan akademisyen veya admin. Yetki kararı oturumdaki değil veritabanındaki güncel rol ve durumla verilir.
4. **Doğrulama (`422`):** Başlık 3–120, açıklama 10–5000 karakter. Tür ve biçim sabit listeden. Yüz yüze/hibritte yer, çevrim içi/hibritte `http(s)` bağlantı zorunlu (`javascript:` gibi adresler reddedilir). Başlangıç geçerli ve ileri bir tarih (düzenlemede başlangıç değiştirilmediyse bu kontrol yapılmaz), bitiş başlangıçtan sonra. Kontenjan 1–10000 ve kayıtlı katılımcı sayısından az olamaz.
5. **Katılım:** Giriş yapmış aktif hesap "Katılacağım" der. İptal edilmiş, başlamış veya kontenjanı dolmuş etkinliğe kayıt olunamaz. Kontenjan kontrolü ekleme ile aynı SQL sorgusunda yapılır (iki kişi son yere aynı anda kayıt olamaz), aynı kişi ikinci kez eklenmez (UNIQUE). Başlamamış etkinlikte katılım geri alınabilir.
6. **İptal ve geçmiş etkinlikler:** İptal edilen etkinlik listede üstü çizili ve "İptal edildi" etiketiyle kalır, ana sayfada gösterilmez. Bitmiş etkinlikler (bitiş yoksa başlangıç geçmişse) "Geçmiş Etkinlikler"e iner; katılmış olan "Katıldınız" görür. Geçmiş etkinlik düzenlenemez ve yeniden etkinleştirilemez.
7. **Takvim:** `calendar.ics` RFC 5545 dosyasıdır; saatler İstanbul saatinden UTC'ye çevrilir, uzun satırlar 75 bayttan katlanır.
8. **Güvenlik:** Tüm formlar CSRF korumalıdır, metinler `htmlspecialchars` ile basılır, harici bağlantı `rel="noopener noreferrer nofollow"` ile açılır.
9. **Demo veri:** Migrasyon 024, kurgusal demo akademisyen Dr. Ahmet Aydın adına 5 örnek etkinlik ekler (biri geçmiş). Açıklamalarında örnek etkinlik oldukları yazar, çevrim içi bağlantılar `example.com` adresidir.

<a id="timezone-rules"></a>
### 9.18. Saat Dilimi (Hafta 14)

1. **Saklama UTC:** Sunucu UTC'de çalışır. Zaman damgaları (`created_at`, `applied_at`, `read_at`, yedek zamanları) veritabanına UTC olarak yazılır; bu değişmedi, eski kayıtlar olduğu gibi kalır.
2. **Gösterim İstanbul saati:** Kullanıcıya gösterilen saatler `App\Core\Clock` ile İstanbul saatine çevrilir: mesaj saatleri ve gün ayırıcıları, başvuru tarihleri (ilan sayfası, Başvurularım, admin paneli), admin'deki yedek listesi, parola değişikliği e-postası. Önceden bu saatler 3 saat geride görünüyordu.
3. **Takvim günü İstanbul'a göre:** "Bugün" gerektiren kararlar `Clock::today()` / `Clock::year()` kullanır: ilan son başvuru tarihinin geçip geçmediği ve kalan gün, ilan formundaki en erken tarih, öğrenci/mezun rolünün mezuniyet yılından belirlenmesi ([Bölüm 9.16](#graduation-role-rules)). Böylece gece 00:00–03:00 arasında bir önceki gün sayılmaz.
4. **İstisna, etkinlikler:** Etkinlik saatleri düzenleyicinin girdiği İstanbul saatiyle saklanır ve dönüştürülmeden gösterilir ([Bölüm 9.17](#event-rules)).

<a id="announcement-rules"></a>
### 9.19. Duyurular (Hafta 14)

1. **Rotalar:** `GET /announcements` (sabitlenenler önce, sonra en yeni; `?category=general|career|academic|scholarship`, `?q=` arama, sayfa başına 10), `GET /announcements/{id}`, `GET /announcements/new` + `POST /announcements`, `GET|POST /announcements/{id}/edit`, `POST /announcements/{id}/pin` (sabitle / kaldır), `POST /announcements/{id}/delete`.
2. **Menü:** Navbar'daki "Topluluk" açılır menüsünde Etkinlikler ve Duyurular bulunur (menü tek satıra sığsın diye iki bağlantı tek yerde). Ana sayfada "Mezun Ağından Haberler" bölümü en fazla 3 duyuru gösterir (sabitlenenler önce). Footer ve sitemap'te de yer alır.
3. **Görünürlük:** Duyurular herkese açıktır.
4. **Yayınlama ve yönetim:** Aktif **akademisyen** ve **admin** yayınlar (öğrenci/mezun → `403`). `EMAIL_VERIFICATION_REQUIRED=true` iken akademisyenin e-postası doğrulanmış olmalıdır. Düzenleme, sabitleme ve silme: yazan akademisyen veya admin. Yetki kararı veritabanındaki güncel rol ve durumla verilir.
5. **Doğrulama (`422`):** Başlık 3–150, metin 10–5000 karakter, kategori sabit listeden, bağlantı yalnızca `http(s)` (`javascript:` gibi adresler reddedilir). İngilizce alanlar isteğe bağlıdır; boşsa İngilizce arayüzde Türkçe metin gösterilir.
6. **Güvenlik:** Metin düz metindir ve `htmlspecialchars` ile basılır (HTML çalışmaz), bağlantı yeni sekmede `rel="noopener noreferrer nofollow"` ile açılır. Formlar CSRF korumalıdır.
7. **Görünüm:** Satırda tarih sütunu (gün + kısa ay), kategori etiketi, son 7 günde yayınlananlarda "Yeni", sabitlenende altın "Sabitlendi" etiketi, solda altın çizgi ve krem zemin.
8. **Demo veri:** Migrasyon 025, kurgusal demo akademisyen Dr. Ahmet Aydın adına 4 örnek duyuru ekler (biri sabitlenmiş). Metinlerinde örnek duyuru oldukları yazar, bağlantılar `example.com` adresidir.

### 9.8. Oturum, CSRF ve Güvenlik Başlıkları (Hafta 13)

`App\Core\Security`, front controller (`index.php`) içinde rotalar çalışmadan önce her istekte uygulanır:

1. **Güvenli Oturum Çerezi:** `HttpOnly` (JavaScript okuyamaz), `SameSite=Lax` (başka sitelerden gelen POST isteklerinde gönderilmez), HTTPS'te `Secure`; `session.use_strict_mode` ve `use_only_cookies` açıktır. HTTPS, Traefik'in eklediği `X-Forwarded-Proto` başlığından (yalnızca iç ağdaki vekilden geliyorsa) anlaşılır.
2. **CSRF (Web Formları):** Durum değiştiren her form (`POST`) oturuma özel, 64 karakterlik gizli `_csrf` alanı taşır ve `hash_equals` ile doğrulanır. Token yoksa veya eşleşmiyorsa istek işlenmez, `403` sayfası gösterilir. (`419 Page Expired` kullanılmaz; Apache bu kodu `500`'e çevirir.)
3. **CSRF (API):** JSON uç noktalarında (`/api/*`) tarayıcının gönderdiği `Origin` başlığı sitenin kendi adresi değilse istek `403` ile reddedilir. Postman ve curl `Origin` göndermediği için etkilenmez.
4. **Güvenlik Başlıkları:** `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN` (clickjacking koruması), `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (kamera, mikrofon, konum kapalı), HTTPS'te `Strict-Transport-Security`; `X-Powered-By` kaldırılır.
5. **Dosya Erişimi (Beyaz Liste):** `.htaccess` yalnızca `/assets/*` ve `/favicon.ico` dosyalarını doğrudan sunar; diğer her istek `index.php`'ye gider. Ek olarak `.sqlite`, `.log(s)`, `.env`, `.sql`, `.sh`, `.md`, `.json`, `.yml`, `Dockerfile`, `migrate.php` ve `seed.php` dosyaları `FilesMatch` ile her durumda reddedilir (`403`). `migrate.php`, `seed.php` ve `bin/*.php` ayrıca yalnızca komut satırından çalışır. (Önceden "var olan her dosya" sunulduğundan canlı veritabanı dosyası `data/alumni.sqlite` indirilebiliyordu.)
6. **Demo Hesap Parolaları:** Canlıdaki demo hesapların (alumnus / student / faculty) parolaları sunucuda `php bin/set-demo-passwords.php` ile rastgele üretilir (16 karakter, ~92 bit), yalnızca bir kez terminale yazdırılır ve ders yürütücüsüne özel iletilir. Komut admin hesabına dokunmaz; tekrar çalıştırmak eski parolaları geçersiz kılar.

---

## ⚙️ 10. Otomatik Migrasyon Motoru ve CLI Koşucu (Migration Engine)

`ddd.md` içerisinde tasarlanan tüm varlıklar ve sentetik tohum verileri, `database/migrations/` dizini altındaki bağımsız SQL migrasyon dosyaları ile kod tabanına dönüştürülmüştür:

| Dosya | Açıklama | Hedef Tablo(lar) |
| :--- | :--- | :--- |
| `001_create_users_table.sql` | Çekirdek mezun ve kullanıcı şeması | `users` |
| `002_create_profiles_table.sql` | Genişletilmiş profil ve sosyal bağlantılar (1:1) | `profiles` |
| `003_create_education_history_table.sql` | Akademik geçmiş ve dereceler (1:N) | `education_history` |
| `004_create_work_experiences_table.sql` | Profesyonel kariyer ve iş deneyimleri (1:N) | `work_experiences` |
| `005_create_skills_tables.sql` | Yetenek kataloğu ve eşleşmeler (N:M) | `skills`, `user_skills` |
| `006_create_job_postings_tables.sql` | İş/staj ilanları ve başvurular | `job_postings`, `job_applications` |
| `007_seed_initial_data.sql` | İÜ YBS mezunları ve sentetik tohum verisi | Tüm tablolar |
| `008_update_job_postings_table.sql` | (Hafta 06, Hafta 12'de uygulandı) İlan tablosu genişletme (workplace, salary, requirements) | `job_postings` |
| `009_update_job_applications_table.sql` | (Hafta 06, Hafta 12'de uygulandı) Başvuru tablosu genişletme (resume, portfolio, notes, interview) | `job_applications` |
| `010_add_password_hash_to_users_table.sql` | (Hafta 09) Kullanıcı kayıt (Register) ve parola özeti (`password_hash`) ile rol/durum indeksleri | `users` |
| `011_assign_admin_role_to_owner.sql` | (Hafta 09) Proje sahibine (`bugrakaratas@alumni.iu.edu.tr`) `admin` rolü atama ve test rol hesapları | `users` |
| `012_create_password_resets_table.sql` | (Hafta 12) Şifre sıfırlama token tablosu (SHA-256 `token_hash`, `expires_at`, `used_at`). `PasswordReset::ensureTable()` ile ilk kullanımda otomatik uygulanır; bekleyen `007` tohum veri migrasyonunu tetiklemez. | `password_resets` |
| `013_seed_demo_job_postings.sql` | (Hafta 13) Canlı tanıtım için 4 örnek aktif ilan (kurgusal şirketler, TRY / USD / EUR maaşlı). İlan sahibi kullanıcı yoksa veya aynı başlıklı ilan varsa eklenmez. | `job_postings` |
| `014_create_login_attempts_table.sql` | (Hafta 13) Başarısız giriş denemeleri tablosu (brute-force koruması, [Bölüm 9.7](#login-throttle-rules)). `LoginAttempt::ensureTable()` ile ilk kullanımda da otomatik oluşturulur. | `login_attempts` |
| `015_add_english_fields_to_job_postings.sql` | (Hafta 14) İlanlara isteğe bağlı İngilizce alanlar (`title_en`, `description_en`, `requirements_en`) ve demo ilanların İngilizce metinleri. `JobPosting::ensureEnglishColumns()` ile ilk kullanımda da otomatik eklenir. | `job_postings` |
| `016_seed_more_demo_job_postings.sql` | (Hafta 14) Gerçek şirket logolu 3 örnek ilan: Microsoft (Dublin), Türkiye İş Bankası (Kartal Dragos Şubesi), Tümosan (Konya). Şirket adında "(Demo)" eki ve açıklamada "ilgili şirketle bağlantısı yoktur" notu bulunur. Türkçe ve İngilizce metinlidir. | `job_postings` |
| `019_add_email_verification.sql` | (Hafta 14) `users.email_verified_at` sütunu ve `email_verifications` tablosu (e-posta doğrulama, [Bölüm 9.13](#email-verification-rules)). Mevcut hesaplar doğrulanmış işaretlenir. | `users`, `email_verifications` |
| `018_create_rate_limits_table.sql` | (Hafta 14) IP bazlı istek sınırı tablosu (kayıt ve şifre sıfırlama, [Bölüm 9.11](#rate-limit-rules)). `RateLimit` modeli ilk kullanımda da otomatik oluşturur. | `rate_limits` |
| `020_create_messages_table.sql` | (Hafta 14) Site içi mesajlaşma tablosu ([Bölüm 4.11](#411-messages-tablosu-site-içi-mesajlaşma---hafta-14), [Bölüm 9.14](#messaging-rules)). `Message` modeli ilk kullanımda da otomatik oluşturur. | `messages` |
| `021_add_mentor_fields_to_profiles.sql` | (Hafta 14) `profiles.is_mentor` ve `profiles.mentor_topics` sütunları ([Bölüm 9.15](#mentor-rules)). Kurgusal demo hesaplar mentor olarak işaretlenir. Sütunlar yalnızca migrasyonla eklenir; yoksa özellik kapalı sayılır. | `profiles` |
| `022_rename_bmo_internship_title.sql` | (Hafta 14) Canlıda girilmiş BMO LTD.ŞTİ staj ilanının başlığı "Mobile Development Stajyeri" yapılır, İngilizce başlık (`title_en`) "Mobile Development Intern" olarak eklenir. Kayıt yoksa satır değişmez. | `job_postings` |
| `023_fix_bmo_internship_location.sql` | (Hafta 14) Aynı ilanın konumu "İstanbul Şişli" yerine "Şişli, İstanbul" yapılır (ilçe, il). İngilizcede yer adı sözlüğü "Sisli, Istanbul" gösterir. Kayıt yoksa satır değişmez. | `job_postings` |
| `024_create_events_tables.sql` | (Hafta 14) Etkinlikler: `events` ve `event_attendees` tabloları ([Bölüm 4.12](#412-events-ve-event_attendees-tabloları-etkinlikler---hafta-14), [Bölüm 9.17](#event-rules)) ve kurgusal demo akademisyen adına 5 örnek etkinlik. | `events`, `event_attendees` |
| `025_create_announcements_table.sql` | (Hafta 14) Duyurular: `announcements` tablosu ([Bölüm 4.13](#413-announcements-tablosu-duyurular---hafta-14), [Bölüm 9.19](#announcement-rules)) ve kurgusal demo akademisyen adına 4 örnek duyuru. | `announcements` |
| `017_add_salaries_to_demo_job_postings.sql` | (Hafta 14) 016'daki örnek ilanlara aylık maaş: Microsoft 5.200 EUR, Türkiye İş Bankası 110.000 TRY, Tümosan 53.450 TRY (salary_min = salary_max, tek değer). | `job_postings` |

### CLI ve API Üzerinden Çalıştırma:
```bash
# Komut satırından tüm migrasyonları uygulamak için:
php migrate.php

# Migrasyon durum tablosunu listelemek için:
php migrate.php --status
```
* **Canlı API:** `GET /api/migrations` uç noktası üzerinden sistemdeki tüm tablolar ve migrasyon geçmişi görüntülenebilir.

---

## 🏭 11. UserFactory ve DatabaseSeeder Altyapısı (Görev 6)

Sistemin ilk açılışta zengin ve dinamik mezun verileriyle dolup taşması için iki katmanlı veri üretim mimarisi kurulmuştur:

1. **`UserFactory` (`database/factories/UserFactory.php`):**
   - Gerçekçi Türkçe isimler, İÜ YBS/İktisat/İşletme bölümleri ve kurumsal teknoloji/finans şirketlerini (Trendyol, Getir, QNB Finansbank, Google, AWS, vb.) kullanarak dinamik kayıtlar üretir.
   - `UserFactory::createMany(15)` metodu tek seferde 15 benzersiz mezun nesnesi türetir ve veritabanına ekler.
2. **`DatabaseSeeder` (`database/seeders/DatabaseSeeder.php`):**
   - Çekirdek mezunları (Elif Kaya, Mert Aydın, Battal Buğra Karataş vb.) ve `UserFactory` üzerinden ek 15 dinamik mezunu tohumlayarak toplam mezun sayısını 20+'ye çıkarır.
   - İlgili mezunlar için profil ve yetenek eşleşmelerini otomatik oluşturur.
   - `php seed.php` komutuyla veya sistem ilk çalıştığında otomatik olarak tetiklenir.

---

## 🔄 12. ddd.md Kendi Kendini Güncelleme Protokolü (Living Documentation Policy - Görev 8)

> **Mimari Kural ve Sistem Sözleşmesi (Inviolable Rule):**  
> Bu doküman (`ddd.md`), statik bir taslak değil; yaşayan bir veri sözleşmesidir.  
> 1. Kod tabanında (Model, Migration, Controller, Seeder) veritabanı şeması veya veri yapısıyla ilgili herhangi bir değişiklik yapıldığında, **`ddd.md` dosyası derhal ve otomatik olarak kendini günceller.**  
> 2. `ddd.md` üzerindeki ER diyagramı, veri sözlüğü ve DDL şeması güncellenmeden hiçbir geliştirme tamamlanmış sayılamaz.  
> 3. Bu doküman projenin Tek Doğruluk Kaynağıdır (Single Source of Truth - SSOT).

---

## 🗺️ 13. Gelecek Haftaların Veritabanı Yol Haritası

* [x] **Hafta 03:** REST API CRUD uç noktaları ve Swagger UI.
* [x] **Hafta 04:** Saf PHP Nesne Yönelimli MVC ayrımı (`UserController` vs `ApiUserController`).
* [x] **Hafta 05:** Veri Tasarım Dokümantasyonu (`ddd.md`), Docker Compose Veritabanı (`db`), Ortam Değişkenleri (`.env` vs `.example.env`), Migrasyon Motoru (`migrate.php`), UserFactory & Seeder (`seed.php`), Asla Aşılmayacak Kurallar (`README.md`) ve "The Forgetting Test" kalıcılığı.
* [x] **Hafta 06:** Çoklu tablo ilişkileri (`job_postings`, `job_applications`), doğrudan ve iç içe (nested) rotalar, bekleyen migrasyonlar (008, 009) ve iş ilanları web arayüzü (UI).
* [x] **Hafta 07:** İş Kuralları (Business Rules & Validation Contract), Postman geçersiz istek testleri, `LoggerMiddleware` (terminal ve dosya kaydı), `NotFoundGuardianMiddleware` (404 Guardian) ve `ServerErrorGuardianMiddleware` (5xx Guardian).
* [x] **Hafta 08:** Geçici Dalda İş Akışı (`feature/homepage-design`), Marka Rehberi ([brand.md](./brand.md)) ve [VoltAgent/awesome-design-md](https://github.com/VoltAgent/awesome-design-md) standartlarında Tasarım Şartnamesi ([DESIGN.md](./DESIGN.md)).
* [x] **Hafta 09:** Yetkilendirme Mimarisi (RBAC Rol Matrisi: `guest`, `student`, `alumnus`, `faculty`, `admin`), Sahiplik Kuralları, Kayıt Sayfası (`/register`), Giriş & Çıkış (`/login`, `/logout`, `/api/auth/*`), `AuthController`, `AuthMiddleware` (RBAC & İş İlanı/Başvuru/Sahiplik Bekçisi), Yönetici Paneli (`AdminController`, `/admin`, proje sahibine `admin` rolü ataması ve veri manipülasyonu), Kullanıcıya Özel Sayfalar (`DashboardController`: `/dashboard`, `/my-jobs`, `/my-applications`), Rol Tabanlı Dinamik Navigasyon (`AuthMiddleware::getNavigationMenu()` & `views/partials/navbar.php`), `views/errors/403.php`, `password_hash` Güvenliği, `010`–`011` migrasyonları ve `README.md` Auth dokümantasyonu.
* [x] **Hafta 10:** Görünümler ve ön yüz entegrasyonu — Hafta 08 (portal ana sayfası, `brand.md` & `DESIGN.md` ile tüm sayfaların yeniden tasarımı) ve Hafta 09'da (rol tabanlı dinamik menü, kullanıcıya özel sayfalar) işlendi; şema değişikliği yok.
* [x] **Hafta 11:** Kimlik doğrulama ve yetkilendirme — Hafta 09'da işlendi (kayıt, giriş/çıkış, `AuthMiddleware`, RBAC matrisi Bölüm 8, `010`–`011` migrasyonları).
* [x] **Hafta 12:** Servis Katmanı ve Dış Servisler — `MailtrapService` (Sandbox API / SMTP / log yedeği), kayıt, başvuru, rol değişikliği ve admin test e-postaları; **Şifre Sıfırlama** (`PasswordResetService`, `password_resets` tablosu, `012_create_password_resets_table.sql`, `/forgot-password`, `/reset-password`, `/api/auth/forgot-password`, `/api/auth/reset-password`); ikinci dış servis olarak **Frankfurter (ECB) döviz kurları** ile maaş çevirisi (`ExchangeRateService`, `/api/exchange-rates`, önbellek ve servis kesintisi yedeği — şema değişikliği yok); Hafta 06'dan bekleyen `008` ve `009` migrasyonları uygulandı (eksik sütunlar nedeniyle ilan yayınlama ve başvuru `500` hatası giderildi).
* [x] **Hafta 13:** Canlıya alma (DigitalOcean + Coolify). Canlı veritabanı Docker volume'daki SQLite dosyasıdır (`/var/www/html/data/alumni.sqlite`) ve konteyner açılışında `RUN_MIGRATIONS=true` ile tüm migrasyonlar sırayla uygulanır. Sıfırdan kurulum için `008`/`009`'daki `updated_at` sütunları `DEFAULT CURRENT_TIMESTAMP` olmadan eklenir (SQLite kısıtı); değer model tarafından yazılır. Migrasyon motoru `--` yorum satırlarını SQL'i bölmeden önce temizler. `013_seed_demo_job_postings.sql` ile canlıya örnek ilanlar eklendi. Canlı ortam güvenlik denetimi: `/api/users` ve `/api/applications` uçlarına yetki kontrolleri, parolasız tohum hesaplara canlıda girişin kapatılması, `014_create_login_attempts_table.sql` ile brute-force koruması, CSRF token'ları ve güvenli oturum çerezi ([Bölüm 9.7](#login-throttle-rules), 9.8). Canlı ortam sağlamlığı: `/api/health` veritabanı ve disk kontrolü yapar (Dockerfile `HEALTHCHECK`), `BackupService` ile `data/backups/` altına `VACUUM INTO` yedekleri alınır (deploy öncesi, günlük, elle; şema değişikliği yok), GitHub Actions her push'ta uçtan uca testleri koşar. Rol bazlı menü (`AuthMiddleware::getNavigationMenu()`) öğeleri `main` / `cta` / `user` / `admin` gruplarına ayrıldı; yetki kuralları değişmedi. Mezun profilleri: `profiles` tablosu arayüze bağlandı (biyografi, şehir, LinkedIn, GitHub) ve mezun rehberine rol / yıl / bölüm filtreleri ile çalışan sıralama eklendi ([Bölüm 9.9](#profile-rules); şema değişikliği yok). Çok dilli arayüz (TR/EN): `App\Core\Lang` + `lang/en.php`; dil tercihi `lang` çerezinde saklanır, veritabanında dil sütunu yoktur (şema değişikliği yok); kullanıcı içeriği çevrilmez.
* [x] **Hafta 14:** Sistem teslimi (bu dönem sunum yapılmadı). Son sürümde şema değişikliği: `015_add_english_fields_to_job_postings.sql` (ilanlar için isteğe bağlı İngilizce başlık / açıklama / nitelikler). İkinci geri bildirim turunda (şema değişikliği yok): web'den ilan düzenleme/silme, ilan formunda son başvuru tarihi, yetenekler arayüze bağlandı, sayfalama ve admin araması ([Bölüm 9.10](#skill-rules)).
