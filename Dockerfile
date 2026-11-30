FROM php:8.3-fpm

# Установка зависимостей
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    ffmpeg \
    zip \
    unzip \
    git \
    curl \
    locales \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd pdo_mysql opcache exif pcntl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Установка Node.js для Vue
RUN curl -sL https://deb.nodesource.com/setup_16.x | bash - \
    && apt-get install -y nodejs

# Установка Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# PHP/FPM configs + entrypoint are baked in (Docker Desktop/WSL file bind-mounts
# often show up as empty dirs and break the container start).
COPY docker/php/php.ini /usr/local/etc/php/php.ini
COPY docker/php/custom.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/php/entrypoint.sh /usr/local/bin/app-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/app-entrypoint.sh \
    && chmod +x /usr/local/bin/app-entrypoint.sh

# Настройка рабочей директории
WORKDIR /var/www/laravel

# Копируем файлы проекта (vendor в .dockerignore — ставим через composer)
COPY ./laravel /var/www/laravel

RUN composer install --no-interaction --prefer-dist --optimize-autoloader \
    && mkdir -p storage/logs storage/framework/{cache,sessions,views} bootstrap/cache app/Ship/Languages \
    && chown -R www-data:www-data /var/www/laravel \
    && chmod -R ug+rwX storage bootstrap/cache \
    && find storage -type d -exec chmod 2775 {} + \
    && chmod -R 755 /var/www/laravel/app /var/www/laravel/config /var/www/laravel/routes

# Переменные окружения
ENV PHP_OPCACHE_VALIDATE_TIMESTAMPS="1" \
    PHP_OPCACHE_MEMORY_CONSUMPTION="128"

EXPOSE 9000

ENTRYPOINT ["/bin/sh", "/usr/local/bin/app-entrypoint.sh"]