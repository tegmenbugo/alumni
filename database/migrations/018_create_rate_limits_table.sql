-- Migration 018: IP bazlı istek sınırlama (kayıt ve şifre sıfırlama)
-- Hafta 14 güvenlik taraması: her kayıt doğrulanmamış adrese hoş geldin e-postası gönderdiği için
-- tek bir IP'den toplu kayıt/şifre sıfırlama istekleri e-posta kotasını tüketebiliyordu.
-- Giriş denemelerinden (login_attempts) ayrı tutulur ki sayaçlar birbirine karışmasın.

CREATE TABLE IF NOT EXISTS rate_limits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    action VARCHAR(40) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_rate_limits_lookup ON rate_limits(action, ip_address, created_at);
