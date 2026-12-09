#!/bin/sh
# Alumni Tracking System - Konteyner Açılış Betiği (Hafta 13 - Deployment / Coolify)
#
# 1. Kalıcı disk olarak bağlanan data/ ve logs/ klasörlerini oluşturur ve Apache (www-data) için yazılabilir yapar.
# 2. RUN_MIGRATIONS=true ise önce veritabanının yedeğini alır, sonra bekleyen migrasyonları çalıştırır.
#    Canlıda (Coolify) açılır; yerel geliştirmede kapalıdır, böylece yerel veritabanına dokunulmaz.
# 3. Apache'yi ön planda başlatır.
set -e

APP_DIR=/var/www/html

mkdir -p "$APP_DIR/data" "$APP_DIR/logs"

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    # Hafta 13: Migrasyonlardan önce mevcut veritabanının yedeğini al (data/backups/*-pre-deploy.sqlite).
    # Yedek alınamazsa uyarı yazılır ama uygulama yine açılır.
    DB_FILE="${DB_DATABASE:-$APP_DIR/data/alumni.sqlite}"
    if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -s "$DB_FILE" ]; then
        echo "[entrypoint] pre-deploy backup -> php bin/backup-db.php pre-deploy"
        php "$APP_DIR/bin/backup-db.php" pre-deploy || echo "[entrypoint] UYARI: deploy öncesi yedek alınamadı"
    fi

    echo "[entrypoint] RUN_MIGRATIONS=true -> php migrate.php"
    php "$APP_DIR/migrate.php"
fi

# Migrasyonlar root olarak çalıştığı için oluşan dosyaların sahibini Apache kullanıcısı yap
chown -R www-data:www-data "$APP_DIR/data" "$APP_DIR/logs" 2>/dev/null || true
chmod -R 775 "$APP_DIR/data" "$APP_DIR/logs" 2>/dev/null || true

exec apache2-foreground
