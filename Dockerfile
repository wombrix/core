FROM node:22-bookworm-slim AS frontend
WORKDIR /src
COPY frontend/package*.json ./
RUN npm ci
COPY frontend/ ./
RUN npm run build

FROM php:8.2-apache
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /opt/wombrix
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --optimize-autoloader --no-progress \
    && a2enmod rewrite
COPY app/src app/src
COPY app/public app/public
COPY --from=frontend /src/dist/assets app/public/assets
COPY --from=frontend /src/dist/index.html app/public/desktop.html
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
ARG WOMBRIX_VERSION
ENV WOMBRIX_VERSION=${WOMBRIX_VERSION}
EXPOSE 80
