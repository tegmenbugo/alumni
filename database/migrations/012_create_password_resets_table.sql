-- Migration 012: Şifre Sıfırlama Token Tablosu (password_resets)
-- Kaynak: ddd.md Bölüm 4.8, 5 ve 9.6 (Password Reset Flow)
-- Hafta 12 - Görev 5: Reset password e-postası (Mailtrap Out Service)
-- Doç. Dr. Emre Akadal · YBSB3001 Web Programming
--
-- Güvenlik notu: Token'ın kendisi asla saklanmaz, yalnızca SHA-256 özeti (token_hash) tutulur.
-- Token tek kullanımlıktır (used_at) ve 60 dakika sonra geçersiz olur (expires_at).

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
