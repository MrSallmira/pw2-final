FROM composer:2 AS composer
FROM php:8.4-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends libcurl4-openssl-dev libonig-dev libxml2-dev unzip \
    && docker-php-ext-install pdo_mysql mbstring curl dom simplexml xmlwriter \
    && pecl install xdebug-3.4.5 && docker-php-ext-enable xdebug \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts
COPY . .
ENV XDEBUG_MODE=coverage
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "public/index.php"]
