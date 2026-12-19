# Build giao diện
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
RUN npm run build

# PHP + Caddy trong một image (tự cấp HTTPS)
FROM dunglas/frankenphp:1-php8.4-alpine AS base
WORKDIR /app
RUN install-php-extensions opcache zip pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize=12M\npost_max_size=40M\n' > "$PHP_INI_DIR/conf.d/uploads.ini"
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Chạy test: docker build --target test .
FROM base AS test
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer install --prefer-dist --no-interaction --no-progress && vendor/bin/phpunit

# Image chạy thật
FROM base AS app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev \
    && cp docker/Caddyfile /etc/frankenphp/Caddyfile \
    && cp docker/entrypoint.sh /usr/local/bin/entrypoint \
    && sed -i 's/\r$//' /usr/local/bin/entrypoint \
    && chmod +x /usr/local/bin/entrypoint \
    && rm -rf tests docker
ENTRYPOINT ["entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
