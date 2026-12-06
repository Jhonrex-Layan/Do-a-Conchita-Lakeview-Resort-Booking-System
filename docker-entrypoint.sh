#!/bin/sh
# Puts storage/ (ID photos, logs, installed.lock) on the Railway volume so it survives redeploys.
# Mount the volume at /data. Without a volume the app still runs, but those files are lost on every deploy.
set -e

# Safety net: make sure only ONE Apache MPM (prefork) is enabled before Apache starts.
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || ln -s /etc/apache2/mods-available/mpm_prefork.load /etc/apache2/mods-enabled/mpm_prefork.load
[ -e /etc/apache2/mods-enabled/mpm_prefork.conf ] || ln -s /etc/apache2/mods-available/mpm_prefork.conf /etc/apache2/mods-enabled/mpm_prefork.conf

APP=/var/www/html
DATA=/data

if [ -d "$DATA" ]; then
  mkdir -p "$DATA/storage/ids" "$DATA/storage/logs"
  for d in "" /ids /logs; do printf 'Require all denied\n' > "$DATA/storage$d/.htaccess"; done
  chown -R www-data:www-data "$DATA/storage"
  rm -rf "$APP/storage"
  ln -s "$DATA/storage" "$APP/storage"
else
  mkdir -p "$APP/storage/ids" "$APP/storage/logs"
  chown -R www-data:www-data "$APP/storage"
  echo "WARNING: no volume at /data. Uploaded IDs, logs and the install lock will be lost on redeploy."
fi

exec docker-php-entrypoint "$@"
