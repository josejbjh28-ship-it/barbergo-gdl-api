FROM php:8.2-cli

# Extensiones requeridas por Laravel 12 + MySQL + procesamiento de imágenes
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libonig-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql mbstring bcmath gd zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Copiar dependencias primero para aprovechar caché de Docker
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Copiar el código de la aplicación
COPY . .

RUN composer dump-autoload --optimize \
    && sed -i 's/\r$//' /app/docker-entrypoint.sh \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs \
    && mkdir -p public/uploads/logos public/uploads/productos public/uploads/servicios public/uploads/galeria public/uploads/perfiles \
    && chmod -R 775 storage bootstrap/cache public/uploads \
    && chmod +x /app/docker-entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["/app/docker-entrypoint.sh"]
