#!/bin/bash

# entrypoint.sh - Docker entrypoint script for Laravel

set -e

echo "🚀 Starting Laravel application..."

# Wait for database
if [ "$DB_CONNECTION" = "pgsql" ]; then
    echo "⏳ Waiting for PostgreSQL..."
    until PGPASSWORD=$DB_PASSWORD psql -h "$DB_HOST" -U "$DB_USERNAME" -d "$DB_DATABASE" -c '\q' 2>/dev/null; do
        echo "PostgreSQL is unavailable - sleeping"
        sleep 2
    done
    echo "✅ PostgreSQL is up"
fi

# Run migrations if APP_ENV is production
if [ "$APP_ENV" = "production" ]; then
    echo "🔧 Running migrations..."
    php artisan migrate --force --no-interaction
    
    echo "📦 Optimizing..."
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

# Create storage link if doesn't exist
if [ ! -L "/app/public/storage" ]; then
    echo "🔗 Creating storage link..."
    php artisan storage:link
fi

echo "✨ Application ready!"

# Execute the main command
exec "$@"
