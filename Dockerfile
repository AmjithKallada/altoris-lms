
# ==========================================
# STAGE 1: PHP RUNTIME
# ==========================================
FROM php:8.3-apache-bookworm AS php-runtime

ENV PORT=10000
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

# Install PHP extensions and dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev \
    libonig-dev \
    libicu-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    unzip \
    git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
       pdo_mysql \
       mbstring \
       bcmath \
       intl \
       zip \
       gd \
       opcache \
    && a2enmod rewrite headers \
    && sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' \
       /etc/apache2/sites-available/000-default.conf \
    && sed -i 's|/var/www/html|/var/www/html/public|g' \
       /etc/apache2/sites-available/000-default.conf \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

# Copy Laravel application
COPY . .

# Install Composer dependencies
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    && mkdir -p \
       storage/framework/cache/data \
       storage/framework/sessions \
       storage/framework/views \
       storage/logs \
       bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

# Copy Apache configuration
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# Copy startup script
COPY docker-entrypoint.sh /usr/local/bin/laravel-entrypoint

RUN sed -i 's/\r$//' /usr/local/bin/laravel-entrypoint \
    && chmod +x /usr/local/bin/laravel-entrypoint


# ==========================================
# STAGE 2: FRONTEND ASSETS
# ==========================================
FROM node:22-bookworm-slim AS assets

WORKDIR /app

# Copy package files
COPY package*.json ./

# Install frontend dependencies
RUN npm ci

# Copy application source
COPY . .

# Copy Composer vendor
COPY --from=php-runtime /var/www/html/vendor ./vendor

# Build frontend assets
RUN npm run build


# ==========================================
# STAGE 3: PRODUCTION
# ==========================================
FROM php-runtime AS production

# Copy compiled frontend assets
COPY --from=assets /app/public/build ./public/build

EXPOSE 10000

ENTRYPOINT ["laravel-entrypoint"]

CMD ["apache2-foreground"]
