FROM php:8.3-apache-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install -j2 mbstring pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
WORKDIR /var/www/gudangku
COPY app/ app/
COPY views/ views/
COPY public/ public/
