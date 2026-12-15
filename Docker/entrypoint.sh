#!/bin/sh
set -eu

cd /var/www/html

echo "Creating Laravel storage symlink..."
php artisan storage:link --force --no-interaction

echo "Running database migrations..."
php artisan migrate --force --no-interaction

echo "Seeding roles and permissions..."
php artisan db:seed --class=RolesAndPermissionsSeeder --force --no-interaction

echo "Creating admin account..."
php artisan db:seed --class=AdminUserSeeder --force --no-interaction

echo "Starting Laravel application..."

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}" --no-reload