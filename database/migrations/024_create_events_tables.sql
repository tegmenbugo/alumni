-- Migration 024: Etkinlikler ve katılım kayıtları (Hafta 14)
-- events: mezun buluşması, kariyer günü, seminer ve atölyeler. Akademisyen ve admin oluşturur.
-- event_attendees: "Katılacağım" kayıtları. Bir kullanıcı bir etkinliğe en fazla bir kez kayıt olur.
-- Saatler İstanbul saatiyle (duvar saati) saklanır. Etkinlik saati düzenleyicinin girdiği saattir.
-- format: in_person (yüz yüze), online, hybrid (ikisi birden). online_url yalnızca katılımcılara gösterilir.
-- status: active veya cancelled (iptal edilen etkinlik listede "İptal edildi" etiketiyle kalır).
-- Düzenleyici silinirse etkinlik kalır (created_by_user_id NULL olur). Etkinlik silinirse kayıtları da silinir.
-- Not: Migrasyon motoru SQL'i noktalı virgülden böldüğü için metinlerde ve yorumlarda noktalı virgül kullanılmamıştır

CREATE TABLE IF NOT EXISTS events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    created_by_user_id INTEGER,
    title VARCHAR(120) NOT NULL,
    title_en VARCHAR(120),
    description TEXT NOT NULL,
    description_en TEXT,
    event_type VARCHAR(20) NOT NULL DEFAULT 'meetup',
    format VARCHAR(20) NOT NULL DEFAULT 'in_person',
    location VARCHAR(150),
    online_url VARCHAR(255),
    starts_at DATETIME NOT NULL,
    ends_at DATETIME,
    capacity INTEGER,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL,
    updated_at DATETIME,
    FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_events_starts_at ON events(starts_at);

CREATE TABLE IF NOT EXISTS event_attendees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    event_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE (event_id, user_id),
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_event_attendees_user ON event_attendees(user_id);

-- Örnek etkinlikler: kurgusal demo akademisyen Dr. Aydın düzenler (hesap yoksa düzenleyici boş kalır).
-- Açıklamaların sonunda örnek etkinlik olduğu yazılır. Online bağlantılar example.com (gerçek olmayan) adresidir.

INSERT INTO events (created_by_user_id, title, title_en, description, description_en, event_type, format, location, online_url, starts_at, ends_at, capacity, status, created_at)
SELECT (SELECT id FROM users WHERE email = 'dr.aydin@iu.edu.tr' ORDER BY id LIMIT 1),
    'Yıl Sonu Mezun Buluşması', 'Year-End Alumni Meetup',
    'Yılı farklı dönemlerden mezunlarla birlikte kapatıyoruz. Tanışma, kısa konuşmalar ve sohbet için Beyazıt kampüsündeyiz. Yeni mezunlar ve son sınıf öğrencileri de davetli.

Bu, ders projesi için hazırlanmış örnek bir etkinliktir.',
    'We are closing the year with alumni from different graduating classes. Join us on the Beyazit campus for introductions, short talks and conversation. Recent graduates and final-year students are welcome too.

This is a sample event created for a course project.',
    'meetup', 'in_person', 'Beyazıt Merkez Kampüsü, Fatih', NULL,
    '2026-12-27 18:30:00', '2026-12-27 21:30:00', 120, 'active', '2026-12-17 09:00:00';

INSERT INTO events (created_by_user_id, title, title_en, description, description_en, event_type, format, location, online_url, starts_at, ends_at, capacity, status, created_at)
SELECT (SELECT id FROM users WHERE email = 'dr.aydin@iu.edu.tr' ORDER BY id LIMIT 1),
    'Kariyer Günü: Finans ve Danışmanlık', 'Career Day: Finance and Consulting',
    'Bankacılık, yatırım ve yönetim danışmanlığında çalışan mezunlarımız işe alım süreçlerini, ilk yıllarda neler beklendiğini ve staj fırsatlarını anlatıyor. Salona gelemeyenler canlı yayından katılabilir.

Bu, ders projesi için hazırlanmış örnek bir etkinliktir.',
    'Alumni working in banking, investment and management consulting talk about hiring processes, what to expect in the first years and internship opportunities. You can also join the live stream if you cannot come to the hall.

This is a sample event created for a course project.',
    'career', 'hybrid', 'İktisat Fakültesi Konferans Salonu, Beyazıt', 'https://meet.example.com/kariyer-gunu',
    '2027-01-14 13:00:00', '2027-01-14 17:00:00', 200, 'active', '2026-12-17 09:00:00';

INSERT INTO events (created_by_user_id, title, title_en, description, description_en, event_type, format, location, online_url, starts_at, ends_at, capacity, status, created_at)
SELECT (SELECT id FROM users WHERE email = 'dr.aydin@iu.edu.tr' ORDER BY id LIMIT 1),
    'Veri Analitiğine Giriş Atölyesi', 'Introduction to Data Analytics Workshop',
    'Excel ve Python ile temel veri temizleme, özet tablolar ve basit grafikler. Uygulamalı bir atölye olduğu için kontenjan sınırlı. Bilgisayarınızla katılmanız yeterli.

Bu, ders projesi için hazırlanmış örnek bir etkinliktir.',
    'Basic data cleaning, pivot tables and simple charts with Excel and Python. Places are limited because this is a hands-on workshop. All you need is your computer.

This is a sample event created for a course project.',
    'workshop', 'online', NULL, 'https://meet.example.com/veri-atolyesi',
    '2027-01-21 19:00:00', '2027-01-21 21:00:00', 40, 'active', '2026-12-17 09:00:00';

INSERT INTO events (created_by_user_id, title, title_en, description, description_en, event_type, format, location, online_url, starts_at, ends_at, capacity, status, created_at)
SELECT (SELECT id FROM users WHERE email = 'dr.aydin@iu.edu.tr' ORDER BY id LIMIT 1),
    'Mezun Söyleşisi: İlk İş Deneyimi', 'Alumni Talk: Your First Job',
    'Son iki yılda mezun olan arkadaşlarımız ilk iş arama süreçlerini, mülakatlardan öğrendiklerini ve işe başladıktan sonraki ilk aylarını anlatıyor. Sonunda soru-cevap bölümü var.

Bu, ders projesi için hazırlanmış örnek bir etkinliktir.',
    'Alumni who graduated in the last two years share how they searched for their first job, what they learned from interviews and how their first months at work went. There is a Q&A session at the end.

This is a sample event created for a course project.',
    'seminar', 'online', NULL, 'https://meet.example.com/ilk-is',
    '2027-02-04 20:00:00', '2027-02-04 21:00:00', NULL, 'active', '2026-12-17 09:00:00';

INSERT INTO events (created_by_user_id, title, title_en, description, description_en, event_type, format, location, online_url, starts_at, ends_at, capacity, status, created_at)
SELECT (SELECT id FROM users WHERE email = 'dr.aydin@iu.edu.tr' ORDER BY id LIMIT 1),
    'Güz Dönemi Tanışma Kahvaltısı', 'Autumn Term Welcome Breakfast',
    'Yeni dönemin başında öğrenciler ve mezunlarla kahvaltıda tanıştık. Mentorluk programı ve mezun ağı hakkında kısa bir sunum yapıldı.

Bu, ders projesi için hazırlanmış örnek bir etkinliktir.',
    'At the start of the new term, students and alumni met over breakfast. There was a short presentation about the mentoring programme and the alumni network.

This is a sample event created for a course project.',
    'meetup', 'in_person', 'Beyazıt Merkez Kampüsü, Fatih', NULL,
    '2026-11-21 10:00:00', '2026-11-21 12:00:00', 60, 'active', '2026-11-01 09:00:00';
