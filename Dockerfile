FROM php:8.3-apache

# Install dependensi PostgreSQL dan aktifkan ekstensi pdo_pgsql serta pgsql
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan Apache mod_rewrite dan izinkan .htaccess pada /var/www/html
RUN a2enmod rewrite \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html

# Salin seluruh source code project (file sensitif dikecualikan oleh .dockerignore)
COPY . /var/www/html/

# Salin template konfigurasi yang membaca environment variables Render
RUN cp /var/www/html/config.example.php /var/www/html/config.php \
    && chown -R www-data:www-data /var/www/html

EXPOSE 80

# Jalankan installer database CLI terlebih dahulu (berhenti jika gagal), lalu jalankan Apache pada PORT Render
CMD ["sh", "-c", "set -e; php /var/www/html/install_db.php; PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
