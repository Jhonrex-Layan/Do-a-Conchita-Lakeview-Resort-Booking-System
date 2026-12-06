
# Doña Conchita Lakeview Resort Booking System
# PHP 8.3 + Apache + MySQL + Railway

FROM php:8.3-apache

# STEP 1: Force Apache to use exactly ONE MPM
RUN set -eux; \
    a2dismod mpm_event 2>/dev/null || true; \
    a2dismod mpm_worker 2>/dev/null || true; \
    a2dismod mpm_prefork 2>/dev/null || true; \
    rm -f /etc/apache2/mods-enabled/mpm_*.load; \
    rm -f /etc/apache2/mods-enabled/mpm_*.conf; \
    a2enmod mpm_prefork; \
    echo "Checking Apache MPM:"; \
    apache2ctl -M 2>&1; \
    test "$(apache2ctl -M 2>/dev/null | grep -Ec 'mpm_.*_module')" -eq 1

# STEP 2: Install PHP extensions and Apache modules
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers

# STEP 3: Apache permissions
RUN printf '<Directory /var/www/html>\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>\n\
ServerName localhost\n' \
> /etc/apache2/conf-available/app.conf \
    && a2enconf app

# STEP 4: Railway port configuration
ENV PORT=80

RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' \
    /etc/apache2/sites-available/000-default.conf

# STEP 5: PHP configuration
RUN printf 'upload_max_filesize=8M\n\
post_max_size=10M\n\
memory_limit=256M\n\
date.timezone=Asia/Manila\n' \
> /usr/local/etc/php/conf.d/app.ini

# STEP 6: Copy application
COPY . /var/www/html/

# Support nested hotel-booking directory
RUN if [ ! -f /var/www/html/index.php ] && \
    [ -f /var/www/html/hotel-booking/index.php ]; then \
    cp -a /var/www/html/hotel-booking/. /var/www/html/ \
    && rm -rf /var/www/html/hotel-booking; \
    fi

# STEP 7: Create protected directories
RUN for d in app config database views storage storage/ids storage/logs; do \
    mkdir -p "/var/www/html/$d" \
    && printf 'Require all denied\n' > "/var/www/html/$d/.htaccess"; \
    done \
    && printf 'Options -Indexes\n\
<FilesMatch "\\.(sql|log|md|lock)$">\n\
    Require all denied\n\
</FilesMatch>\n' > /var/www/html/.htaccess

# STEP 8: Configure startup script
RUN cp /var/www/html/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh \
    && sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && chown -R www-data:www-data /var/www/html

EXPOSE 80

ENTRYPOINT ["docker-entrypoint.sh"]

CMD ["apache2-foreground"]
