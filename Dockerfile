FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY assets ./assets
COPY esbuild.config.mjs ./
RUN npm run build

FROM php:8.5-cli
RUN apt-get update \
    && apt-get install -y --no-install-recommends librabbitmq-dev libsqlite3-dev unzip \
    && docker-php-ext-install pdo_sqlite \
    && pecl install amqp \
    && docker-php-ext-enable amqp \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2.10 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-autoloader --no-scripts
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative
COPY --from=assets /app/public/build ./public/build
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint \
    && mkdir -p var \
    && chown -R www-data:www-data /app/var
USER www-data
EXPOSE 8000
ENTRYPOINT ["app-entrypoint"]
CMD ["server"]
