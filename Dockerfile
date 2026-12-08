FROM node:22-bookworm-slim AS frontend
WORKDIR /src
COPY frontend/package*.json ./
RUN npm ci
COPY frontend/ ./
ARG WOMBRIX_VERSION=dev
RUN VITE_WOMBRIX_VERSION="$WOMBRIX_VERSION" npm run build

FROM composer:2 AS dependencies
WORKDIR /opt/wombrix
COPY composer.json composer.lock ./
COPY app/src app/src
RUN composer install --no-dev --no-interaction --optimize-autoloader --no-progress

FROM php:8.2-apache
RUN php --ri curl > /dev/null
WORKDIR /opt/wombrix
COPY --from=dependencies /opt/wombrix/vendor vendor
COPY app/src app/src
COPY app/public app/public
COPY --from=frontend /src/dist/assets app/public/assets
COPY --from=frontend /src/dist/index.html app/desktop.html
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
ARG WOMBRIX_VERSION=dev
ENV WOMBRIX_VERSION=${WOMBRIX_VERSION}
EXPOSE 80
