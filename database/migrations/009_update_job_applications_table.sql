-- Migration 009: Job Applications Tablosu Güncellemesi (Hafta 06)
-- Kaynak: ddd.md Bölüm 4.7 & 5
-- Durum: Hafta 06'da oluşturuldu ve talimat gereği bekletildi, Hafta 12'de uygulandı (ilan/başvuru formları bu sütunlara yazar)

-- 1. Başvuru Süreci Yeni Sütunlarının Eklenmesi
ALTER TABLE job_applications ADD COLUMN resume_url VARCHAR(255);
ALTER TABLE job_applications ADD COLUMN portfolio_url VARCHAR(255);
ALTER TABLE job_applications ADD COLUMN notes TEXT;
ALTER TABLE job_applications ADD COLUMN interview_date DATETIME;
-- Not (Hafta 13): SQLite, kayıt içeren bir tabloya DEFAULT CURRENT_TIMESTAMP sütunu eklemeye izin vermez.
-- Sıfırdan kurulumda 007 tohum verisi önce eklendiği için varsayılan değer kaldırıldı; değer model tarafından yazılır.
ALTER TABLE job_applications ADD COLUMN updated_at DATETIME;

-- 2. Sorgu İndeksi
CREATE INDEX IF NOT EXISTS idx_job_apps_status ON job_applications(status);
