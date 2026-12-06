
FROM php:8.3-apache

# --------------------------------------------------
# 1. Clean Apache MPM configuration
# --------------------------------------------------
RUN set -eux; \
    a2dismod mpm_event mpm_worker mpm_prefork 2>/dev/null || true; \
    find /etc/apache2/mods-enabled -maxdepth 1 \
      \( -name 'mpm_*.load' -o -name 'mpm_*.conf' \) \
      -delete; \
    find /etc/apache2/mods-available -maxdepth 1 \
      \( -name 'mpm_event.load' -o -name 'mpm_event.conf' \
      -o -name 'mpm_worker.load' -o -name 'mpm_worker.conf' \) \
      -delete; \
    a2enmod mpm_prefork; \
    test "$(apache2ctl -M 2>/dev/null | grep -Ec 'mpm_.*_module')" -eq 1

# --------------------------------------------------
# 2. Install PHP extensions
# --------------------------------------------------
RUN docker-php-ext-install pdo_mysql

# --------------------------------------------------
# 3. Enable Apache modules
# --------------------------------------------------
RUN a2enmod rewrite headers

# --------------------------------------------------
# 4. Application directory
# --------------------------------------------------
WORKDIR /var/www/html

COPY . /var/www/html/

# --------------------------------------------------
# 5. Install runtime entrypoint
# --------------------------------------------------
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN chmod +x /usr/local/bin/docker-entrypoint.sh \
    && chown -R www-data:www-data /var/www/html

# --------------------------------------------------
# 6. Apache runtime configuration
# --------------------------------------------------
ENV APACHE_DOCUMENT_ROOT=/var/www/html

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
