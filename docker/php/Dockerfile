FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
        bash \
        curl-dev \
        git \
        icu-dev \
        libxml2-dev \
        libzip-dev \
        oniguruma-dev \
        postgresql-dev \
        unzip \
        zip \
    && docker-php-ext-install curl dom intl mbstring pcntl pdo_pgsql simplexml xml zip \
    && apk add --no-cache --virtual .redis-build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .redis-build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY docker/php/entrypoint.sh /usr/local/bin/startup-monitor-entrypoint
RUN chmod +x /usr/local/bin/startup-monitor-entrypoint

ENTRYPOINT ["startup-monitor-entrypoint"]
CMD ["php-fpm"]
