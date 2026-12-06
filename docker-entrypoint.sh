
#!/bin/bash
set -eu

echo "======================================"
echo "Starting Resort Booking System"
echo "======================================"

# --------------------------------------------------
# 1. Validate Apache MPM configuration
# --------------------------------------------------
MPM_COUNT=$(apache2ctl -M 2>&1 | grep -Ec 'mpm_.*_module' || true)

if [ "$MPM_COUNT" -ne 1 ]; then
    echo "ERROR: Apache must load exactly one MPM."
    apache2ctl -M 2>&1 | grep 'mpm_' || true
    exit 1
fi

if ! apache2ctl -M 2>&1 | grep -q 'mpm_prefork_module'; then
    echo "ERROR: mpm_prefork is not enabled."
    exit 1
fi

echo "Apache MPM check passed."

# --------------------------------------------------
# 2. Configure Railway PORT at runtime
# --------------------------------------------------
PORT="${PORT:-8080}"

if ! [[ "$PORT" =~ ^[0-9]+$ ]] || [ "$PORT" -lt 1 ] || [ "$PORT" -gt 65535 ]; then
    echo "ERROR: Invalid PORT value: $PORT"
    exit 1
fi

echo "Using Railway PORT: $PORT"

# --------------------------------------------------
# 3. Configure Apache listening port
# --------------------------------------------------
cat > /etc/apache2/ports.conf <<EOF
Listen $PORT
EOF

# --------------------------------------------------
# 4. Configure Apache virtual host
# --------------------------------------------------
cat > /etc/apache2/sites-available/000-default.conf <<EOF
<VirtualHost *:$PORT>
    ServerAdmin webmaster@localhost
    DocumentRoot /var/www/html

    <Directory /var/www/html>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/error.log
    CustomLog \${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
EOF

# --------------------------------------------------
# 5. Verify Apache configuration
# --------------------------------------------------
echo "Checking Apache configuration..."

apache2ctl configtest

echo "Apache configuration is valid."
echo "Starting Apache..."

# --------------------------------------------------
# 6. Start container command
# --------------------------------------------------
exec docker-php-entrypoint "$@"
