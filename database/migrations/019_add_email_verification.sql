-- Migration 019: E-posta doğrulama (Hafta 14)
-- users.email_verified_at: NULL ise e-posta adresi henüz doğrulanmamıştır
-- Mevcut hesaplar (demo hesaplar ve bugüne kadar kayıt olanlar) doğrulanmış kabul edilir, kimse kilitlenmez
-- email_verifications: doğrulama bağlantıları (yalnızca token'ın SHA-256 özeti saklanır, düz token asla)
-- Not: Migrasyon motoru SQL'i noktalı virgülden böldüğü için yorumlarda noktalı virgül kullanılmamıştır

ALTER TABLE users ADD COLUMN email_verified_at DATETIME;

UPDATE users SET email_verified_at = COALESCE(created_at, CURRENT_TIMESTAMP) WHERE email_verified_at IS NULL;

CREATE TABLE IF NOT EXISTS email_verifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    used_at DATETIME,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_email_verifications_token ON email_verifications(token_hash);

CREATE INDEX IF NOT EXISTS idx_email_verifications_user ON email_verifications(user_id);
