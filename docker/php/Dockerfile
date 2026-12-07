FROM php:8.2-fpm-alpine

# Системные библиотеки и расширения PHP для Laravel + PostgreSQL + Redis.
# ВАЖНО: dev-пакеты НЕ удаляем после сборки — на Alpine `apk del` удаляет
# вместе с ними и runtime-библиотеки (icu-libs, oniguruma, libpng и др.),
# из-за чего расширения перестают загружаться.
RUN apk add --no-cache \
        bash \
        $PHPIZE_DEPS \
        postgresql-dev \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        libpng-dev \
        freetype-dev \
        libjpeg-turbo-dev \
        linux-headers \
        git \
        unzip \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        bcmath \
        intl \
        zip \
        gd \
        mbstring \
        opcache \
        pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Конфигурация PHP
COPY ./php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY ./opcache.ini /usr/local/etc/php/conf.d/zz-opcache.ini

WORKDIR /var/www/html

EXPOSE 9000
