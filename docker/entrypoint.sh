#!/bin/sh
# Alumni Tracking System - Konteyner Açılış Betiği (Hafta 13 - Deployment / Coolify)
#
# 1. Kalıcı disk olarak bağlanan data/ ve logs/ klasörlerini oluşturur ve Apache (www-data) için yazılabilir yapar.
# 2. RUN_MIGRATIONS=true ise bekleyen veritabanı migrasyonlarını çalıştırır (php migrate.php).
#    Canlıda (Coolify) açılır; yerel geliştirmede kapalıdır, böylece yerel veritabanına dokunulmaz.
# 3. Apache'yi ön planda başlatır.
set -e

APP_DIR=/var/www/html

mkdir -p "$APP_DIR/data" "$APP_DIR/logs"

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[entrypoint] RUN_MIGRATIONS=true -> php migrate.php"
    php "$APP_DIR/migrate.php"
fi

# Migrasyonlar root olarak çalıştığı için oluşan dosyaların sahibini Apache kullanıcısı yap
chown -R www-data:www-data "$APP_DIR/data" "$APP_DIR/logs" 2>/dev/null || true
chmod -R 775 "$APP_DIR/data" "$APP_DIR/logs" 2>/dev/null || true

exec apache2-foreground
