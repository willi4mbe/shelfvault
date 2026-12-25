# Front-end assets
FROM node:22-alpine AS assets
WORKDIR /src
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY app ./app
COPY public ./public
RUN npm run build

# PHP dependencies
FROM composer:2 AS vendor
WORKDIR /src
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# Application
FROM php:8.4-apache-bookworm
RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev \
    && docker-php-ext-install -j"$(nproc)" opcache pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\nServerName localhost\nServerTokens Prod\n' > /etc/apache2/conf-enabled/shelfvault.conf \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'expose_php=Off\nupload_max_filesize=256M\npost_max_size=260M\nmemory_limit=256M\n' > "$PHP_INI_DIR/conf.d/shelfvault.ini"

WORKDIR /var/www/html
COPY --from=vendor /src ./
COPY --from=assets /src/public/build ./public/build
COPY docker/entrypoint.sh /usr/local/bin/shelfvault-entrypoint

# The configuration lives in the storage volume, so that replacing the container keeps it.
RUN chmod +x /usr/local/bin/shelfvault-entrypoint \
    && ln -s storage/config/.env .env \
    && ln -s ../storage/app/public public/storage \
    && mkdir -p bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

ENV SHELFVAULT_INSTALLATION_MODE=docker
VOLUME /var/www/html/storage
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=40s CMD curl -fsS -o /dev/null http://localhost/up || exit 1
ENTRYPOINT ["shelfvault-entrypoint"]
CMD ["apache2-foreground"]
