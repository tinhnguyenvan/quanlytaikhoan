#!/bin/sh
set -eu
cd /app

for name in APP_KEY VAULT_KEY OWNER_EMAILS; do
    eval "value=\${$name:-}"
    if [ -z "$value" ]; then
        echo "Thiếu $name trong file .env. Chạy ./setup.sh để tạo." >&2
        exit 1
    fi
done

umask 077
[ -f "$DB_DATABASE" ] || : > "$DB_DATABASE"
php artisan migrate --force --no-interaction
php artisan optimize

exec "$@"
