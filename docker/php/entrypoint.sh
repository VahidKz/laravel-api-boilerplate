#!/usr/bin/env sh
set -eu

cd /var/www/html

if [ ! -f .env ]; then
  cp .env.example .env
fi

mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

if [ ! -d vendor ]; then
  composer install --no-interaction --prefer-dist
fi

if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force --ansi
fi

if grep -Eq '^JWT_SECRET=$|^JWT_SECRET=null$' .env; then
  php artisan jwt:secret --force --ansi
fi

until php -r "try { new PDO(sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_PORT'), getenv('DB_DATABASE')), getenv('DB_USERNAME'), getenv('DB_PASSWORD')); exit(0); } catch (Throwable \$exception) { fwrite(STDERR, \$exception->getMessage().PHP_EOL); exit(1); }"; do
  echo 'Waiting for PostgreSQL to accept connections...'
  sleep 2
done

php artisan migrate --force
php artisan db:seed --force

exec php-fpm -F

