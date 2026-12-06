
#!/bin/sh

# Doña Conchita Lakeview Resort Booking System
# Railway startup configuration

set -e

APP=/var/www/html
DATA=/data

echo "Starting Doña Conchita Lakeview Resort..."

# STEP 1: Configure Railway PORT
PORT="${PORT:-80}"

case "$PORT" in
    *[!0-9]*|"")
        echo "ERROR: Invalid PORT: $PORT"
        exit 1
        ;;
esac

echo "Configuring Apache to use port $PORT"

sed -ri "s/^Listen[[:space:]]+.*/Listen ${PORT}/" \
    /etc/apache2/ports.conf

sed -ri "s/<VirtualHost[[:space:]]+\*:[0-9]+>/<VirtualHost *:${PORT}>/" \
    /etc/apache2/sites-available/000-default.conf

# STEP 2: Configure persistent Railway storage
if [ -d "$DATA" ]; then

    echo "Railway volume detected."

    mkdir -p "$DATA/storage/ids"
    mkdir -p "$DATA/storage/logs"

    printf 'Require all denied\n' > "$DATA/storage/.htaccess"
    printf 'Require all denied\n' > "$DATA/storage/ids/.htaccess"
    printf 'Require all denied\n' > "$DATA/storage/logs/.htaccess"

    chown -R www-data:www-data "$DATA/storage"

    rm -rf "$APP/storage"

    ln -s "$DATA/storage" "$APP/storage"

else

    echo "WARNING: No Railway volume mounted at /data."

    mkdir -p "$APP/storage/ids"
    mkdir -p "$APP/storage/logs"

    chown -R www-data:www-data "$APP/storage"

fi

# STEP 3: Verify Apache MPM
echo "Checking Apache MPM..."

apache2ctl -M 2>&1

MPM_COUNT=$(apache2ctl -M 2>/dev/null | grep -Ec 'mpm_.*_module' || true)

if [ "$MPM_COUNT" -ne 1 ]; then
    echo "ERROR: Apache must load exactly one MPM."
    exit 1
fi

# STEP 4: Start application
echo "Apache configuration completed."
echo "Starting application on port $PORT..."

exec docker-php-entrypoint "$@"
