#!/bin/sh
set -e
envsubst '${PORT}' < /etc/nginx/nginx.conf.template > /etc/nginx/nginx.conf

# Aiven: ghi chứng chỉ CA từ biến môi trường ra file
if [ -n "$DB_SSL_CA_CONTENT" ]; then
  printf '%s\n' "$DB_SSL_CA_CONTENT" > /etc/ssl/aiven-ca.pem
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
# V3: KHÔNG chạy migrate ở đây; migrate thủ công từ máy của bạn
exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
