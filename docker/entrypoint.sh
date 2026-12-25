#!/bin/sh
set -e
cd /var/www/html

mkdir -p storage/config storage/logs storage/app/public storage/app/shelfvault \
    storage/framework/cache/data storage/framework/sessions storage/framework/views
chown -R www-data:www-data storage bootstrap/cache

as_app() { su -s /bin/sh www-data -c "$1"; }

# Once installed, a newer image brings its own database changes.
if [ "$1" = apache2-foreground ] && [ -f storage/app/shelfvault/installed.lock ]; then
    as_app 'php artisan view:clear' || true
    tries=0
    until as_app 'php artisan migrate --force'; do
        tries=$((tries + 1))
        if [ "$tries" -ge 15 ]; then
            echo 'ShelfVault: the database could not be updated, see the messages above.' >&2
            exit 1
        fi
        sleep 2
    done
fi

exec docker-php-entrypoint "$@"
