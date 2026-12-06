
# Doña Conchita Lakeview Resort Booking System
# PHP 8.3 + Apache + MySQL for Railway

FROM php:8.3-apache

# Install PHP extensions and configure Apache
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers \
    && a2dismod mpm_event || true

# Explicitly disable competing Apache MPM modules
RUN a2dismod mpm_event >/dev/null 2>&1 || true; \
    a2dismod mpm_worker >/dev/null 2>&1 || true; \
    rm -f /etc/apache2/mods-enabled/mpm_event.load \
          /etc/apache2/mods-enabled/mpm_event.conf \
          /etc/apache2/mods-enabled/mpm_worker.load \
          /etc/apache2/mods-enabled/mpm_worker.conf; \
    a2enmod mpm_prefork; \
    echo "Checking Apache MPM configuration:"; \
    apache2ctl -M 2>&1 | grep mpm

# Configure Apache directory permissions
RUN printf '<Directory /var/www/html>\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>\n\
ServerName localhost\n' > /etc/apache2/conf-available/app.conf \
    && a2enconf app

# Railway port configuration
ENV PORT=80

RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' \
    /etc/apache2/sites-available/000-default.conf

# PHP upload and timezone configuration
RUN printf 'upload_max_filesize=8M\n\
post_max_size=10M\n\
memory_limit=256M\n\
date.timezone=Asia/Manila\n' \
> /usr/local/etc/php/conf.d/app.ini

# Copy application files
COPY . /var/www/html/

# Support projects inside hotel-booking subfolder
RUN if [ ! -f /var/www/html/index.php ] && \
    [ -f /var/www/html/hotel-booking/index.php ]; then \
    cp -a /var/www/html/hotel-booking/. /var/www/html/ \
    && rm -rf /var/www/html/hotel-booking; \
    fi

# Create protected directories and .htaccess files
RUN for d in app config database views storage storage/ids storage/logs; do \
    mkdir -p "/var/www/html/$d" \
    && printf 'Require all denied\n' > "/var/www/html/$d/.htaccess"; \
    done \
    && printf 'Options -Indexes\n\
<FilesMatch "\\.(sql|log|md|lock)$">\n\
    Require all denied\n\
</FilesMatch>\n' > /var/www/html/.htaccess

# Configure startup script
RUN cp /var/www/html/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh \
    && sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && chown -R www-data:www-data /var/www/html

EXPOSE 80

ENTRYPOINT ["docker-entrypoint.sh"]

CMD ["apache2-foreground"]
