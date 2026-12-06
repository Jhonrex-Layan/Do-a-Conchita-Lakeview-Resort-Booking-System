
#!/bin/sh
set -e

APP=/var/www/html
DATA=/data

# ---- Fix Apache MPM configuration ----
echo "[entrypoint v4] Configuring Apache MPM..."

# Remove every enabled MPM module configuration
rm -f /etc/apache2/mods-enabled/mpm_*.load
rm -f /etc/apache2/mods-enabled/mpm_*.conf

# Remove any additional MPM LoadModule directives
find /etc/apache2 -type f \
  ! -path "/etc/apache2/mods-available/*" \
  -exec grep -IlE '^[[:space:]]*LoadModule[[:space:]]+mpm_(event|worker|itk|prefork)_module' {} \; \
  | while IFS= read -r file; do
      if [ "$file" != "/etc/apache2/mods-enabled/mpm_prefork.load" ]; then
        sed -i -E '/^[[:space:]]*LoadModule[[:space:]]+mpm_(event|worker|itk|prefork)_module/s/^/# disabled: /' "$file"
      fi
    done

# Enable only prefork
ln -sf /etc/apache2/mods-available/mpm_prefork.load \
  /etc/apache2/mods-enabled/mpm_prefork.load

ln -sf /etc/apache2/mods-available/mpm_prefork.conf \
  /etc/apache2/mods-enabled/mpm_prefork.conf

echo "[entrypoint v4] Enabled MPM modules:"
ls -la /etc/apache2/mods-enabled/ | grep mpm || true

# ---- Persistent Railway storage ----
if [ -d "$DATA" ]; then
    mkdir -p "$DATA/storage/ids" "$DATA/storage/logs"

    printf 'Require all denied\n' > "$DATA/storage/.htaccess"
    printf 'Require all denied\n' > "$DATA/storage/ids/.htaccess"
    printf 'Require all denied\n' > "$DATA/storage/logs/.htaccess"

    chown -R www-data:www-data "$DATA/storage"

    rm -rf "$APP/storage"
    ln -s "$DATA/storage" "$APP/storage"
else
    mkdir -p "$APP/storage/ids" "$APP/storage/logs"
    chown -R www-data:www-data "$APP/storage"

    echo "WARNING: No Railway volume mounted at /data."
fi

# ---- Start PHP Apache entrypoint ----
exec docker-php-entrypoint "$@"
