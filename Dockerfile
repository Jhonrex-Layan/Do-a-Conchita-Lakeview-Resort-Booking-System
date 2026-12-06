
# Doña Conchita Booking System - Railway
FROM php:8.3-apache

# Install MySQL extension and configure Apache
RUN docker-php-ext-install pdo_mysql \
 && rm -f /etc/apache2/mods-enabled/mpm_*.load \
          /etc/apache2/mods-enabled/mpm_*.conf \
 && a2enmod mpm_prefork rewrite headers \
 && printf '<Directory /var/www/html>\n    AllowOverride All\n    Require all granted\n</Directory>\nServerName localhost\n' > /etc/apache2/conf-available/app.conf \
 && a2enconf app

# Railway port configuration
ENV PORT=80

RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

# PHP upload settings
RUN printf 'upload_max_filesize=8M\npost_max_size=10M\nmemory_limit=256M\ndate.timezone=Asia/Manila\n' > /usr/local/etc/php/conf.d/app.ini

# Copy application
COPY . /var/www/html/

# Move nested project files if necessary
RUN if [ ! -f /var/www/html/index.php ] && [ -f /var/www/html/hotel-booking/index.php ]; then \
      cp -a /var/www/html/hotel-booking/. /var/www/html/ && rm -rf /var/www/html/hotel-booking; \
    fi

# Protect private directories
RUN for d in app config database views storage storage/ids storage/logs; do \
      mkdir -p "/var/www/html/$d" && printf 'Require all denied\n' > "/var/www/html/$d/.htaccess"; \
    done \
 && printf 'Options -Indexes\n<FilesMatch "\\.(sql|log|md|lock)$">\n    Require all denied\n</FilesMatch>\n' > /var/www/html/.htaccess

# Configure entrypoint
RUN sed -i 's/\r$//' /var/www/html/docker-entrypoint.sh \
 && chmod +x /var/www/html/docker-entrypoint.sh \
 && chown -R www-data:www-data /var/www/html \
 && cp /var/www/html/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

EXPOSE 80

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
