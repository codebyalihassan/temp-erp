FROM php:8.3-fpm-bookworm

LABEL maintainer="Ali Hassan"

ENV DEBIAN_FRONTEND=noninteractive

#----------------------------------------------------------
# System Packages
#----------------------------------------------------------

RUN apt-get -o Acquire::Retries=5 update && apt-get -o Acquire::Retries=5 install -y --fix-missing \
    git \
    curl \
    wget \
    unzip \
    zip \
    nano \
    vim \
    cron \
    supervisor \
    ffmpeg \
    ghostscript \
    chromium \
    poppler-utils \
    fonts-liberation \
    imagemagick \
    default-mysql-client \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libxml2-dev \
    libxslt1-dev \
    libcurl4-openssl-dev \
    libmagickwand-dev \
    libssl-dev \
    libpq-dev

#----------------------------------------------------------
# PHP Extensions
#----------------------------------------------------------

RUN docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg

RUN docker-php-ext-install \
    pdo_mysql \
    mysqli \
    gd \
    zip \
    intl \
    exif \
    bcmath \
    sockets \
    pcntl \
    xsl \
    opcache

#----------------------------------------------------------
# PECL Extensions
#----------------------------------------------------------

RUN pecl install redis imagick xdebug \
    && docker-php-ext-enable redis imagick xdebug

#----------------------------------------------------------
# Composer
#----------------------------------------------------------

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

#----------------------------------------------------------
# Node 22
#----------------------------------------------------------

RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y nodejs

#----------------------------------------------------------
# Cleanup
#----------------------------------------------------------

RUN apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www

COPY docker/supervisor/laravel-worker.conf /etc/supervisor/conf.d/laravel-worker.conf

COPY docker/scheduler.sh /scheduler.sh

RUN chmod +x /scheduler.sh

CMD ["php-fpm"]
