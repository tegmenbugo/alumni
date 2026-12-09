FROM php:8.3-apache

# Apache mod_rewrite modülünü aktif et ve MySQL PDO sürücüsünü kur
RUN a2enmod rewrite && docker-php-ext-install pdo pdo_mysql

# .htaccess dosyalarının okunabilmesi için AllowOverride All ayarını yap
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Çalışma dizini
WORKDIR /var/www/html

# Proje dosyalarını konteynere kopyala
COPY . /var/www/html/

# Gerekli dosya ve dizin izinlerini ayarla (Veritabanı yazma izinleri)
RUN mkdir -p /var/www/html/data && chown -R www-data:www-data /var/www/html && chmod -R 777 /var/www/html/data

EXPOSE 80

# Hafta 13: Sağlık kontrolü. /api/health veritabanı ve disk erişimini doğrular (sorun varsa 503).
# Coolify yeni sürümü ancak "healthy" olduğunda trafiğe alır: deploy sırasında 502 görülmez,
# bozuk bir sürüm canlıya çıkmaz.
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://127.0.0.1/api/health > /dev/null || exit 1

# Hafta 13 (Deployment / Coolify): Açılış betiği data/ ve logs/ izinlerini düzeltir,
# RUN_MIGRATIONS=true ise migrasyonları çalıştırır ve Apache'yi başlatır (docker/entrypoint.sh).
CMD ["sh", "/var/www/html/docker/entrypoint.sh"]
