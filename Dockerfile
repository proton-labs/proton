FROM php:8.6-cli-alpine

RUN apk add --no-cache \
    git \
    unzip \
    linux-headers \
    oniguruma-dev \
    $PHPIZE_DEPS \
    && docker-php-ext-install mbstring \
    && git config --global --add safe.directory /app

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
