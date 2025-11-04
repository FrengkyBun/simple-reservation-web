FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    bash git unzip curl icu-dev oniguruma-dev libzip-dev \
    libpng-dev libjpeg-turbo-dev libwebp-dev freetype-dev

RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j$(nproc) \
    pdo_mysql mbstring exif pcntl bcmath zip intl gd

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN addgroup -g 1000 app && adduser -G app -u 1000 -D app
WORKDIR /var/www/html
USER app
EXPOSE 9000