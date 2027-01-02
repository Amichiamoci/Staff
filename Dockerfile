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
    openrc \
    supercronic tzdata

# Keep the Alpine PHP account IDs so existing data volumes remain writable.
RUN deluser www-data && \
    addgroup -S -g 82 amichiamoci && \
    adduser -S -D -H -u 82 -G amichiamoci -h /amichiamoci -s /sbin/nologin amichiamoci && \
    mkdir -p /run/nginx /amichiamoci/data && \
    chown amichiamoci:amichiamoci /amichiamoci/data /run/nginx /var/lib/nginx /var/lib/nginx/tmp /var/log/nginx && \
    sed -i '/^user nginx;/d' /etc/nginx/nginx.conf
WORKDIR /amichiamoci
VOLUME [ "/amichiamoci/data" ]

RUN if [ "$DEBUG_APP" = "1" ]; then \
      apk add --no-cache --update linux-headers autoconf g++ make; \
      pecl install xdebug && docker-php-ext-enable xdebug; \
      apk del g++ make autoconf linux-headers; \
    fi; \
    echo "DEBUG_APP=$DEBUG_APP" > .env

COPY --chmod=0644 ./docker/nginx.conf /etc/nginx/http.d/default.conf
COPY --chmod=0644 ./docker/php.conf /usr/local/etc/amichiamoci-fpm.conf
COPY --chmod=0644 ./docker/xdebug.ini /usr/local/etc/php/conf.d/xdebug.ini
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

# The source code is copied root-owned. This way the app won't be able to modify its source code at runtime
# The Public/ folder will be copied amichiamoci-owned instead, so the the starting script can finish populating it,
# All files executions are blocked in that folder

COPY --chmod=0644 ./docker/crontab /etc/amichiamoci.crontab
COPY --chmod=0755 ./docker/entrypoint.sh .

COPY --from=php_deps /amichiamoci/vendor ./vendor
COPY --exclude=Public --exclude=tests --chmod=u=rwX,go=rX . .

COPY --chown=amichiamoci:amichiamoci --chmod=u=rwX,go=rX Public/ ./Public/
COPY --from=stylesheet --chown=amichiamoci:amichiamoci --chmod=0644 /build/staff.css ./Public/css/staff.css
RUN find Public -type f -exec chmod a-x {} +

USER amichiamoci:amichiamoci
RUN supercronic -test /etc/amichiamoci.crontab
EXPOSE 8080
HEALTHCHECK --timeout=5s CMD pgrep -x supercronic >/dev/null && curl -fsS http://127.0.0.1:8080/ping || exit 1

CMD [ "./entrypoint.sh" ]