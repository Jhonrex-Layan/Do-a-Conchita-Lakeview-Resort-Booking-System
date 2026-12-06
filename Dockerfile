# Doña Conchita booking system on Railway: PHP 8.3 + Apache (the app relies on .htaccess files)
FROM php:8.3-apache

# Build marker: if you do not see this line in Railway's BUILD log, Railway is not building this file.
RUN echo "=== BUILD MARKER: dockerfile-mpm-fix-v4 ==="

# Apache must load exactly ONE MPM. mod_php needs prefork, so disable the others.
# This runs BEFORE the PORT edits so apache2ctl can parse the default config.
# The build FAILS if anything other than exactly one MPM is loaded, so a bad image never deploys.

RUN rm -f /etc/apache2/mods-enabled/mpm_*.load \
          /etc/apache2/mods-enabled/mpm_*.conf \
 && a2enmod mpm_prefork \
 && apache2ctl -M 2>&1 | grep -i mpm_ \
 && [ "$(apache2ctl -M 2>/dev/null | grep -c mpm_)" = "1" ]


RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers \
 && printf '<Directory /var/www/html>\n    Options +FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\nServerName localhost\n' > /etc/apache2/conf-available/app.conf \
 && a2enconf app

# Railway tells the container which port to listen on via $PORT (Apache reads it from the environment)
ENV PORT=80
RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

# PHP's default upload limit is 2 MB, but the app accepts 5 MB ID photos (phone photos are often 2-5 MB)
RUN printf 'upload_max_filesize=8M\npost_max_size=10M\nmemory_limit=256M\ndate.timezone=Asia/Manila\n' > /usr/local/etc/php/conf.d/app.ini

COPY . /var/www/html/
# If the repo was uploaded with the project inside a hotel-booking/ folder, move it up so index.php is at the web root.
RUN if [ ! -f /var/www/html/index.php ] && [ -f /var/www/html/hotel-booking/index.php ]; then \
      cp -a /var/www/html/hotel-booking/. /var/www/html/ && rm -rf /var/www/html/hotel-booking; \
    fi

# Recreate the access-protection files so the build never depends on dotfiles being in the repo
# (web uploads to GitHub often skip files starting with a dot). Directories holding code or private data are denied to browsers.
RUN for d in app config database views storage storage/ids storage/logs; do \
      mkdir -p "/var/www/html/$d" && printf 'Require all denied\n' > "/var/www/html/$d/.htaccess"; \
    done \
 && printf 'Options -Indexes\n<FilesMatch "\\.(sql|log|md|lock)$">\n    Require all denied\n</FilesMatch>\n' > /var/www/html/.htaccess

RUN cp /var/www/html/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh \
 && sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
 && chmod +x /usr/local/bin/docker-entrypoint.sh && chown -R www-data:www-data /var/www/html

EXPOSE 80
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
