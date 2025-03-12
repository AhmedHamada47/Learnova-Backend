#!/bin/bash

# Exit on error
set -e

# Wait for database to be ready
echo "Waiting for PostgreSQL database connection..."
until PGPASSWORD=$DB_PASSWORD psql -h "$DB_HOST" -U "$DB_USERNAME" -d "$DB_DATABASE" -c '\q'; do
  >&2 echo "PostgreSQL is unavailable - sleeping 1 second"
  sleep 1
done
>&2 echo "PostgreSQL is up - executing command"

# Set up Laravel application
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations
php artisan migrate --force --path=/database/migrations

# Fix permissions
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

# Ensure supervisor directories exist with correct permissions
mkdir -p /var/run/supervisor /var/log/supervisor
chmod 755 /var/run/supervisor

# Start supervisor
exec "$@"
