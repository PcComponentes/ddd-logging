FROM php:8.4-cli-alpine3.23

RUN apk add --no-cache \
        libzip-dev \
        openssl-dev && \
    docker-php-ext-install -j$(nproc) \
        zip \
        bcmath

COPY --from=composer/composer:2-bin /composer /usr/bin/composer

RUN apk add --no-cache --virtual .phpize_deps $PHPIZE_DEPS linux-headers \
    && pecl install xdebug-3.4.5 \
    && docker-php-ext-enable xdebug \
    && rm -rf /tmp/pear \
    && apk del .phpize_deps

ENV PATH=/var/app/bin:/var/app/vendor/bin:$PATH

WORKDIR /var/app
