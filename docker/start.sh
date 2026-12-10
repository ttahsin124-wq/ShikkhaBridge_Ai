#!/bin/sh
# Container start: listen on Railway's $PORT, keep uploads on the volume, set up the database, then run Apache.
set -e
APP=/var/www/html
PORT="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Uploaded avatars and assignment files live in DATA_DIR (mount a Railway volume at /data) so redeploys keep them.
DATA="${DATA_DIR:-/data}"
mkdir -p "$DATA/submissions" "$DATA/avatars" "$APP/storage" "$APP/public/uploads"
rm -rf "$APP/storage/submissions" "$APP/public/uploads/avatars"
ln -s "$DATA/submissions" "$APP/storage/submissions"
ln -s "$DATA/avatars" "$APP/public/uploads/avatars"
chown -R www-data:www-data "$DATA" "$APP/storage"

php "$APP/scripts/install_db.php"
exec apache2-foreground
