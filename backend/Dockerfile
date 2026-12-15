FROM dunglas/frankenphp:1-php8.5-alpine

RUN install-php-extensions pdo_pgsql pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY . .

RUN composer install --no-dev

ENV SERVER_NAME=:8080

