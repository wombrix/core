FROM node:22-bookworm-slim AS frontend
WORKDIR /src
COPY frontend/package*.json ./
RUN npm ci
COPY frontend/ ./
ARG WOMBRIX_VERSION=dev
RUN VITE_WOMBRIX_VERSION="$WOMBRIX_VERSION" npm run build

FROM php:8.2-apache AS runtime
RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install zip gd \
    && rm -rf /var/lib/apt/lists/* \
    && php --ri curl > /dev/null

FROM runtime AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /opt/wombrix
COPY composer.json composer.lock ./
COPY app/src app/src
RUN composer install --no-dev --no-interaction --optimize-autoloader --no-progress

FROM runtime
COPY deploy/php-upload.ini /usr/local/etc/php/conf.d/wombrix-upload.ini
WORKDIR /opt/wombrix
COPY --from=dependencies /opt/wombrix/vendor vendor
COPY app/src app/src
COPY app/public app/public
COPY --from=frontend /src/dist/assets app/public/assets
COPY --from=frontend /src/emoji-data-NOTICE.txt app/public/assets/emoji-data-NOTICE.txt
COPY --from=frontend /src/dist/index.html app/desktop.html
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
ARG WOMBRIX_VERSION=dev
ENV WOMBRIX_VERSION=${WOMBRIX_VERSION}
EXPOSE 80
