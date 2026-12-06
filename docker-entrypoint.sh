#!/bin/sh
# Puts storage/ (ID photos, logs, installed.lock) on the Railway volume so it survives redeploys.
# Mount the volume at /data. Without a volume the app still runs, but those files are lost on every deploy.
set -e

# ---- Apache MPM fix (v3) -------------------------------------------------
# Apache may load exactly ONE MPM. mod_php needs prefork. Remove every other MPM,
# wherever it is enabled (mods-enabled symlinks OR a LoadModule line inside any .conf file).
echo "[entrypoint v3] fixing Apache MPM..."
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* /etc/apache2/mods-enabled/mpm_itk.*
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || ln -s /etc/apache2/mods-available/mpm_prefork.load /etc/apache2/mods-enabled/mpm_prefork.load
[ -e /etc/apache2/mods-enabled/mpm_prefork.conf ] || ln -s /etc/apache2/mods-available/mpm_prefork.conf /etc/apache2/mods-enabled/mpm_prefork.conf
# Comment out any stray non-prefork MPM LoadModule line in ordinary config files
# (mods-available is skipped so a2enmod keeps working).
grep -rlE '^[[:space:]]*LoadModule[[:space:]]+mpm_(event|worker|itk)_module' /etc/apache2 2>/dev/null \
  | grep -v '/mods-available/' \
  | while read -r f; do
      echo "[entrypoint v3] disabling extra MPM in $f"
      sed -i -E 's/^([[:space:]]*LoadModule[[:space:]]+mpm_(event|worker|itk)_module.*)$/# \1/' "$f"
    done
echo "[entrypoint v3] MPM lines now active:"
grep -rnE '^[[:space:]]*LoadModule[[:space:]]+mpm_' /etc/apache2 2>/dev/null | grep -v '/mods-available/' || true
ls -la /etc/apache2/mods-enabled | grep -i mpm || true
# --------------------------------------------------------------------------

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
