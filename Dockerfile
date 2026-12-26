
FROM php:8.3-apache

# Install PostgreSQL extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan mod_rewrite
RUN a2enmod rewrite \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html

COPY . /var/www/html/

# Gunakan template konfigurasi
RUN cp /var/www/html/config.example.php /var/www/html/config.php \
    && chown -R www-data:www-data /var/www/html

# Reverhost menggunakan port 3000
EXPOSE 3000

CMD ["sh", "-c", "set -e; php /var/www/html/install_db.php; sed -i 's/Listen 80/Listen 3000/g' /etc/apache2/ports.conf; sed -i 's/:80>/:3000>/g' /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
