FROM php:8.2-apache

# Install SQLite3 & PostgreSQL PDO extensions
# BuildKit uses upstream DNS directly. Use TCP during this layer on networks
# where UDP lookups time out, without changing the running application's DNS.
RUN export RES_OPTIONS="use-vc timeout:4 attempts:2" \
    && apt-get -o Acquire::Retries=2 -o Acquire::ForceIPv4=true update \
    && apt-get -o Acquire::Retries=2 -o Acquire::ForceIPv4=true install -y \
    libsqlite3-dev \
    sqlite3 \
    libpq-dev \
    && docker-php-ext-install pdo pdo_sqlite pdo_pgsql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Configure PHP for large APK uploads and downloads
RUN echo "upload_max_filesize = 128M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 128M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "memory_limit = 256M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "max_execution_time = 300" >> /usr/local/etc/php/conf.d/uploads.ini

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . /var/www/html/

# Create data directory and set permissions
RUN mkdir -p /var/www/html/data \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html

EXPOSE 80

# The data volume can still contain the 1.2.8 or a previous 1.3.0 download.
# Replace only that exact artifact, preserving subsequent admin uploads.
RUN cp data/app.apk /opt/dreamania.apk
CMD set -e; if [ ! -f data/app.apk ] || sha256sum data/app.apk | grep -Eq "^(8842a450d6030469b11db25b67e2e9c11c57d09f20f95a10d543ab989adc0c82|d39b0393873ca0318a8b0d6763b4b446f7e92c557bd5b333c8d393548e626991|7974e5ef83d3ab1aba30ada703c48b9c5cc2a18786973c1b6bf075dbb876a929) "; then install -o www-data -g www-data -m 644 /opt/dreamania.apk data/app.apk.new && mv -f data/app.apk.new data/app.apk; fi; exec apache2-foreground
