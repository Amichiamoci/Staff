ARG PHP_VERSION=8.5
FROM node:alpine AS stylesheet
WORKDIR /build
COPY Public/css/staff.scss .
RUN npx --yes sass staff.scss staff.css

FROM php:${PHP_VERSION}-fpm-alpine AS base

LABEL author="Riccardo Ciucci <riccardo@ciucci.dev>"
LABEL author="Leonardo Puccini"
LABEL description="Portale staffisti di Amichiamoci"

FROM base AS php_extensions
RUN apk add --no-cache \
    bash \
    git curl \
    autoconf g++ make libtool \
    icu-dev \
    zlib-dev libzip-dev \
    freetype-dev jpeg-dev libpng-dev libwebp-dev libjpeg-turbo-dev \
    mariadb-dev \
    oniguruma-dev

# Install php extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp && \
    docker-php-ext-configure intl && \
    docker-php-ext-install -j$(nproc) gd intl zip mysqli mbstring && \
    docker-php-ext-enable mbstring

FROM base AS php_ready
ARG DEBUG_APP=0

RUN apk add --no-cache \
    nginx curl \
    icu oniguruma \
    libintl libzip \
    freetype jpeg libpng libwebp libjpeg-turbo so:libwebpdemux.so.2 so:libwebpmux.so.3 \
    mariadb-connector-c mariadb-client \
    openrc

RUN mkdir -p /run/nginx /amichiamoci /amichiamoci/data
WORKDIR /amichiamoci
VOLUME [ "/amichiamoci/data" ]

RUN if [ "$DEBUG_APP" = "1" ]; then \
      apk add --no-cache --update linux-headers autoconf g++ make; \
      pecl install xdebug && docker-php-ext-enable xdebug; \
      apk del g++ make autoconf linux-headers; \
    fi; \
    echo "DEBUG_APP=$DEBUG_APP" > .env

RUN touch /var/log/schedule.log
RUN chmod 600 /var/log/schedule.log
RUN mkdir -p /etc/cron.d
RUN echo '0 * * * * php /amichiamoci/script/cron.php >> /var/log/schedule.log 2>&1' > /etc/cron.d/scheduler
RUN crontab /etc/cron.d/scheduler

COPY ./docker/nginx.conf /etc/nginx/http.d/default.conf
COPY ./docker/php.conf /usr/local/etc/php-fpm.d/www-amichiamoci.conf
COPY ./docker/xdebug.ini /usr/local/etc/php/conf.d/xdebug.ini
COPY --from=php_extensions /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=php_extensions /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/

FROM php_ready AS php_deps
ARG DEBUG_APP=0

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
    $([ "$DEBUG_APP" = "1" ] || echo "--no-dev")

FROM php_deps AS test
COPY . .
COPY --from=stylesheet /build/staff.css ./Public/css/staff.css
ENTRYPOINT ["sh", "tests/run.sh"]

FROM php_ready

COPY --chown=www-data ./docker/entrypoint.sh .
RUN chmod +x ./entrypoint.sh

COPY --chown=www-data --from=php_deps /amichiamoci/vendor ./vendor
COPY --chown=www-data . .
COPY --chown=www-data --from=stylesheet /build/staff.css ./Public/css/staff.css

RUN chmod -R a+rX ./Public
RUN chmod +x ./script/build-database.php
RUN chmod +x ./script/cron.php

EXPOSE 80
HEALTHCHECK --timeout=5s CMD curl -fsS http://127.0.0.1/ping || exit 1

CMD [ "./entrypoint.sh" ]