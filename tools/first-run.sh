#!/usr/bin/env bash
# Finishes a new server: asks for the database password, checks every database, then fills the site.
# Safe to run again. The password is typed by its owner, never shown, and kept only in .env on the server.
cd "$(dirname "$0")/.." || exit 1
umask 022
value() { grep "^$1=" .env | head -1 | cut -d= -f2-; }
try() { MYSQL_PWD="$password" "$(value MYSQL_BIN)" -u"$(value DB_USERNAME)" -h"$(value DB_HOST)" -P"$(value DB_PORT)" -N -e "$1" 2>&1 | tail -1; }

read -rsp "Password of the database user '$(value DB_USERNAME)' (it is not shown while typing): " password; echo
answer=$(try "use \`$(value DB_DATABASE)\`; select 'ok'")
if [ "$answer" != ok ]; then
    echo "The database did not accept it: $answer"
    echo "Nothing was changed. Check the password, and that this user is allowed on $(value DB_DATABASE), then run the command again."
    exit 1
fi
PASSWORD="$password" php -r '
    $value = "\"".addcslashes(getenv("PASSWORD"), "\\\"$")."\"";
    $lines = array_map(fn ($l) => str_starts_with($l, "DB_PASSWORD=") ? "DB_PASSWORD=$value" : $l, file(".env", FILE_IGNORE_NEW_LINES));
    file_put_contents(".env", implode("\n", $lines)."\n");'
chmod 600 .env
php artisan optimize:clear -q
php artisan migrate --force || exit 1
php artisan db:seed --force -q || exit 1

ready=yes
for name in MICRO RELIEF STUDY; do
    database=$(value ${name}_DB_DATABASE)
    if [ "$(try "select count(*) > 0 from information_schema.tables where table_schema = '$database'")" = 1 ]; then
        echo "Can read: $database"
    else
        echo "Not allowed yet: $database"; ready=no
    fi
done
if [ $ready = yes ]; then
    echo "Reading the families (a few minutes the first time)..."
    php artisan registry:sync || ready=failed
    echo "Counting the board figures..."
    php artisan metrics:refresh || ready=failed
fi
if ! php artisan user:list --director -q; then
    echo; echo "Now your own account for the site."
    read -rp "User name (Latin letters): " username
    read -rp "Your name as it should appear: " name
    until php artisan user:save "$username" "$name" --role=director; do read -rp "Press Enter to try again, or Ctrl+C to stop. " || exit 1; done
fi
php artisan optimize -q
echo
if [ $ready = yes ]; then echo "Done. The site is ready: $(value APP_URL)"
elif [ $ready = failed ]; then echo "The site opens, but one step above failed. The reason is in storage/logs."
else echo "The site opens, but without figures. Give '$(value DB_USERNAME)' the SELECT right on the databases marked above, then run this command again."; fi
