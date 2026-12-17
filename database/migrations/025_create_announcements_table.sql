-- Migration 025: Duyurular (Hafta 14)
-- Mezun ofisinden ve akademisyenlerden haberler: burslar, kariyer fırsatları, akademik duyurular.
-- Akademisyen ve admin yayınlar. is_pinned = 1 olanlar listede ve ana sayfada en üstte durur.
-- link_url: isteğe bağlı "Ayrıntılar" bağlantısı (yalnızca http/https).
-- Zaman damgaları diğer tablolar gibi UTC saklanır, İstanbul saatiyle gösterilir (ddd.md 9.18).
-- Yazar silinirse duyuru kalır (created_by_user_id NULL olur).
-- Not: Migrasyon motoru SQL'i noktalı virgülden böldüğü için metinlerde ve yorumlarda noktalı virgül kullanılmamıştır

CREATE TABLE IF NOT EXISTS announcements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    created_by_user_id INTEGER,
    title VARCHAR(150) NOT NULL,
    title_en VARCHAR(150),
    body TEXT NOT NULL,
    body_en TEXT,
    category VARCHAR(20) NOT NULL DEFAULT 'general',
    link_url VARCHAR(255),
    is_pinned INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME,
    FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_announcements_pinned_created ON announcements(is_pinned, created_at);

-- Örnek duyurular: kurgusal demo akademisyen Dr. Aydın yayınlar (hesap yoksa yazar boş kalır).
-- Metinlerin sonunda örnek duyuru oldukları yazılır. Bağlantılar example.com (gerçek olmayan) adresidir.

INSERT INTO announcements (created_by_user_id, title, title_en, body, body_en, category, link_url, is_pinned, created_at)
SELECT (SELECT id FROM users WHERE email = 'dr.aydin@iu.edu.tr' ORDER BY id LIMIT 1),
    'Mezun Ağı Etkinlik Takvimi Yayında', 'The Alumni Network Event Calendar Is Live',
    'Mezun buluşmaları, kariyer günleri, seminer ve atölyeler artık Etkinlikler sayfasında. Katılacağınız etkinliği işaretleyin, takviminize ekleyin. Çevrim içi etkinliklerin bağlantısı kayıt olanlara gösterilir.

Bu, ders projesi için hazırlanmış örnek bir duyurudur.',
    'Alumni meetups, career days, seminars and workshops are now on the Events page. Mark the events you will attend and add them to your calendar. Links for online events are shown to people who sign up.

This is a sample announcement created for a course project.',
    'general', NULL, 1, '2026-12-17 09:00:00';

INSERT INTO announcements (created_by_user_id, title, title_en, body, body_en, category, link_url, is_pinned, created_at)
SELECT (SELECT id FROM users WHERE email = 'dr.aydin@iu.edu.tr' ORDER BY id LIMIT 1),
    'Bahar Dönemi Staj Başvuruları Başladı', 'Spring Term Internship Applications Are Open',
    'Bahar döneminde staj yapmak isteyen öğrenciler, Kariyer ve İlanlar sayfasındaki staj ilanlarına başvurabilir. Başvurudan önce profilinizi ve CV bağlantınızı güncellemenizi öneririz. Sorularınız için mentor olan mezunlara mesaj gönderebilirsiniz.

Bu, ders projesi için hazırlanmış örnek bir duyurudur.',
    'Students who want to do an internship in the spring term can apply to the internship postings on the Jobs and Internships page. We recommend updating your profile and CV link before applying. You can message alumni mentors with your questions.

This is a sample announcement created for a course project.',
    'career', NULL, 0, '2026-12-15 10:00:00';

INSERT INTO announcements (created_by_user_id, title, title_en, body, body_en, category, link_url, is_pinned, created_at)
SELECT (SELECT id FROM users WHERE email = 'dr.aydin@iu.edu.tr' ORDER BY id LIMIT 1),
    'Yüksek Lisans Burs Programı Bilgilendirmesi', 'Information on the Master''s Scholarship Programme',
    'Yurt içi ve yurt dışında yüksek lisans yapmayı düşünen mezunlarımız için burs programları hakkında bilgilendirme notu hazırlandı. Başvuru koşulları ve son tarihler bağlantıdaki sayfada.

Bu, ders projesi için hazırlanmış örnek bir duyurudur.',
    'An information note on scholarship programmes has been prepared for graduates planning a master''s degree in Türkiye or abroad. Eligibility and deadlines are on the linked page.

This is a sample announcement created for a course project.',
    'scholarship', 'https://www.example.com/burs-programi', 0, '2026-12-10 14:00:00';

INSERT INTO announcements (created_by_user_id, title, title_en, body, body_en, category, link_url, is_pinned, created_at)
SELECT (SELECT id FROM users WHERE email = 'dr.aydin@iu.edu.tr' ORDER BY id LIMIT 1),
    'Mezun Söyleşileri İçin Konuşmacı Arıyoruz', 'We Are Looking for Speakers for Alumni Talks',
    'İlk iş deneyimini, kariyer değişikliğini veya yurt dışında çalışmayı öğrencilerle paylaşmak isteyen mezunlarımızı söyleşi serisine bekliyoruz. Katılmak isterseniz profilinizden mentorluk seçeneğini açın ve bize mesaj gönderin.

Bu, ders projesi için hazırlanmış örnek bir duyurudur.',
    'We invite alumni who would like to share their first job, a career change or working abroad with students to join our talk series. If you would like to take part, turn on mentoring in your profile and send us a message.

This is a sample announcement created for a course project.',
    'academic', NULL, 0, '2026-12-05 08:30:00';
