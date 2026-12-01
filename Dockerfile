FROM python:3.14-slim-bookworm AS python

COPY forecasting/requirements.txt /tmp/requirements.txt
RUN python -m venv /opt/forecasting \
    && /opt/forecasting/bin/pip install --no-cache-dir --only-binary=:all: -r /tmp/requirements.txt

FROM composer:2 AS composer
FROM php:8.5-apache-bookworm

ENV PORT=8080 \
    DB_CONNECTION=mysql \
    FORECAST_PYTHON=/opt/forecasting/bin/python \
    FORECAST_SNAPSHOT_STORE=database \
    OPENBLAS_NUM_THREADS=1 \
    OMP_NUM_THREADS=1 \
    PYTHONDONTWRITEBYTECODE=1 \
    COMPOSER_ALLOW_SUPERUSER=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libbz2-1.0 libexpat1 libffi8 libgomp1 libicu-dev liblzma5 \
        libreadline8 libsqlite3-0 libzip-dev unzip \
    && docker-php-ext-install -j2 intl pdo_mysql zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=python /usr/local/ /usr/local/
COPY --from=python /opt/forecasting/ /opt/forecasting/
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY deploy/railway/ports.conf /etc/apache2/ports.conf
COPY deploy/railway/site.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/railway/prefork.conf /etc/apache2/mods-available/mpm_prefork.conf
COPY deploy/railway/uploads.ini /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN ldconfig \
    && /opt/forecasting/bin/python -c 'from sklearn.linear_model import LinearRegression' \
    && composer dump-autoload --no-dev --optimize \
    && composer check-platform-reqs --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache \
    && apache2ctl configtest

EXPOSE 8080

CMD ["sh", "-c", "echo mods: $(ls /etc/apache2/mods-enabled | grep -i mpm | tr '\\n' ' '); env | grep -i -E '^APACHE' | sed 's/=.*//'; rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*; exec apache2-foreground"]
