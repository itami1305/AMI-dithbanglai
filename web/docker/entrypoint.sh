#!/bin/sh
set -e
cd /app
mkdir -p storage/app storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views

if [ "$1" = "frankenphp" ]; then
    if [ -z "$APP_KEY" ]; then
        echo "Thiếu APP_KEY trong .env" >&2
        exit 1
    fi
    if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
        touch "${DB_DATABASE:-/app/storage/app/database.sqlite}"
    fi
    php artisan migrate --force
    # Chỉ nạp nhóm dữ liệu còn trống, không ghi đè dữ liệu đã sửa.
    php artisan db:seed --force
    php artisan optimize
fi

exec "$@"
