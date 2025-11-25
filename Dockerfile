##### 1) Common base #####
FROM php:8.3-cli AS base

# Install dependencies
RUN apt-get update && apt-get install -y git curl zip unzip procps \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs \
    && docker-php-ext-install pcntl \
    && pecl install openswoole && docker-php-ext-enable openswoole \
    && curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer \
    && rm -rf /var/lib/apt/lists/* \
    && echo "memory_limit = 1G" >> /usr/local/etc/php/conf.d/docker-php-memlimit.ini

WORKDIR /var/www/html



##### 2) Development environment (dev) #####
# - Intended to be used with bind mount: -v ./src:/var/www/html
# - Runs composer install at container startup
FROM base AS dev

ENV CHOKIDAR_USEPOLLING=true

EXPOSE 9091

CMD ["sh", "-lc", "\
    composer install --no-interaction && \
    [ -f .env ] || (cp .env.example .env 2>/dev/null || touch .env; php artisan key:generate --ansi); \
    [ -f package.json ] && npm install --no-audit --no-fund || true; \
    php artisan octane:start --server=swoole --watch --host=0.0.0.0 --port=9091; \
"]



##### 3) Production environment (prod) #####
FROM base AS prod

ENV APP_ENV=production

# Copy the application code into the image
COPY src /var/www/html

# Install production dependencies (skip scripts that require artisan)
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

# Clear cached package discovery to remove dev-only packages, then rediscover
RUN rm -f bootstrap/cache/packages.php \
    && php artisan package:discover --ansi

# Prepare Laravel
RUN (cp .env.example .env 2>/dev/null || touch .env) \
    && php artisan key:generate --ansi \
    && mkdir -p storage/logs storage/framework/{cache,sessions,views} bootstrap/cache \
    && chmod -R 755 storage bootstrap/cache \
    && php artisan config:cache \
    && php artisan route:cache

EXPOSE 9091

CMD ["php", "artisan", "octane:start", "--server=swoole", "--host=0.0.0.0", "--port=9091"]
