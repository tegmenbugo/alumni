-- Migration 021: Mentorluk (Hafta 14)
-- Mesajlaşma eklendikten sonra öğrencilerin kime yazacağını bilmesi için mezun ve akademisyenler
-- profillerinde "Mentorluk yapabilirim" seçeneğini ve konularını işaretleyebilir.
-- profiles.is_mentor: 1 ise kullanıcı mentorluk veriyor (öğrenciler mentor olamaz)
-- profiles.mentor_topics: virgülle ayrılmış konu anahtarları (cv,interview,career ...), en fazla 5
-- Rehberde "Sadece mentorlar" ve konu filtresi bu iki sütunu kullanır.
-- Tanıtım için yalnızca kurgusal demo hesaplar (migrasyon 007 ve Dr. Aydın) mentor olarak işaretlenir.
-- Not: Migrasyon motoru SQL'i noktalı virgülden böldüğü için yorumlarda noktalı virgül kullanılmamıştır

ALTER TABLE profiles ADD COLUMN is_mentor INTEGER NOT NULL DEFAULT 0;

ALTER TABLE profiles ADD COLUMN mentor_topics VARCHAR(255);

CREATE INDEX IF NOT EXISTS idx_profiles_mentor ON profiles(is_mentor);

INSERT OR IGNORE INTO profiles (user_id)
SELECT id FROM users
WHERE email IN ('elif.kaya@alumni.iu.edu.tr', 'can.ozturk@alumni.iu.edu.tr', 'zeynep.arslan@alumni.iu.edu.tr', 'dr.aydin@iu.edu.tr')
  AND role IN ('alumnus', 'faculty');

UPDATE profiles SET is_mentor = 1, mentor_topics = 'software,cv,internship'
WHERE user_id IN (SELECT id FROM users WHERE email = 'elif.kaya@alumni.iu.edu.tr' AND role = 'alumnus');

UPDATE profiles SET is_mentor = 1, mentor_topics = 'consulting,interview,career'
WHERE user_id IN (SELECT id FROM users WHERE email = 'can.ozturk@alumni.iu.edu.tr' AND role = 'alumnus');

UPDATE profiles SET is_mentor = 1, mentor_topics = 'data,cv,career'
WHERE user_id IN (SELECT id FROM users WHERE email = 'zeynep.arslan@alumni.iu.edu.tr' AND role = 'alumnus');

UPDATE profiles SET is_mentor = 1, mentor_topics = 'academia,internship,abroad'
WHERE user_id IN (SELECT id FROM users WHERE email = 'dr.aydin@iu.edu.tr' AND role = 'faculty');
