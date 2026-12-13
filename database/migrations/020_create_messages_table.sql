-- Migration 020: Site içi mesajlaşma (Hafta 14)
-- Ana sayfa "sorularınızı doğrudan sorun" diyordu ama mezunlara ulaşmanın bir yolu yoktu.
-- Canlı e-posta sürücüsü test kutusuna gittiği için mesajlar e-postayla değil, site içinde iletilir.
-- Bir konuşma iki kullanıcı arasındaki tüm mesajlardır (ayrı bir konuşma tablosu gerekmez).
-- read_at: NULL ise alıcı mesajı henüz okumamıştır (okunmamış sayısı navbar rozetinde gösterilir).
-- Kullanıcı silinince mesajları da silinir (ON DELETE CASCADE).
-- Not: Migrasyon motoru SQL'i noktalı virgülden böldüğü için yorumlarda noktalı virgül kullanılmamıştır

CREATE TABLE IF NOT EXISTS messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    sender_id INTEGER NOT NULL,
    recipient_id INTEGER NOT NULL,
    body TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    read_at DATETIME,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_messages_recipient_unread ON messages(recipient_id, read_at);

CREATE INDEX IF NOT EXISTS idx_messages_pair ON messages(sender_id, recipient_id, created_at);
