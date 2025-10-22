# Dockerfile for Laravel with FrankenPHP
# Multi-stage build for optimal image size

# Stage 1: Dependencies
FROM composer:2 AS composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --ignore-platform-reqs

# Stage 2: FrankenPHP Production
FROM dunglas/frankenphp:latest-php8.3 AS production

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_pgsql mbstring exif pcntl bcmath gd \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Set working directory
WORKDIR /app

# Copy composer dependencies
COPY --from=composer /app/vendor /app/vendor

# Copy application files
COPY . /app

# Copy composer files and run autoload
COPY composer.json composer.lock ./
RUN composer dump-autoload --optimize --no-dev

# Set permissions
RUN chown -R www-data:www-data /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache

# Create symbolic link for storage
RUN php artisan storage:link || true

# Expose port
EXPOSE 8000

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=40s --retries=3 \
    CMD curl -f http://localhost:8000/api/health || exit 1

# Start FrankenPHP
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]

# Create Caddyfile for FrankenPHP
RUN echo '{\n\
    frankenphp\n\
    order php_server before file_server\n\
    }\n\
    \n\
    :8000 {\n\
    root * /app/public\n\
    php_server\n\
    encode gzip zstd\n\
    file_server\n\
    }' > /etc/caddy/Caddyfile

# Stage 3: Development (optional)
FROM production AS development

# Install dev dependencies
RUN composer install --prefer-dist

# Install Xdebug for development
RUN pecl install xdebug \
    && docker-php-ext-enable xdebug

# Xdebug configuration
RUN echo "xdebug.mode=debug,coverage" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
    && echo "xdebug.start_with_request=yes" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
    && echo "xdebug.client_host=host.docker.internal" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini

CMD ["frankenphp", "run", "--watch", "--config", "/etc/caddy/Caddyfile"]
