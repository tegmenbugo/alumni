-- Migration 014: Başarısız Giriş Denemeleri Tablosu (login_attempts)
-- Kaynak: ddd.md Bölüm 4.9 ve Kural 9.7 (Brute-Force Koruması)
-- Hafta 13 - Canlı ortam güvenliği
-- Doç. Dr. Emre Akadal · YBSB3001 Web Programming
--
-- Aynı e-posta için 15 dakikada 5 veya aynı IP için 15 dakikada 20 başarısız denemeden sonra
-- giriş geçici olarak kilitlenir. Parolalar asla saklanmaz.

CREATE TABLE IF NOT EXISTS login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_login_attempts_email ON login_attempts(email, attempted_at);

CREATE INDEX IF NOT EXISTS idx_login_attempts_ip ON login_attempts(ip_address, attempted_at);
