FROM php:7.4-apache

ENV ACCEPT_EULA=Y

# Install dependencies
RUN apt-get update && apt-get install -y \
    build-essential \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libonig-dev \
    libzip-dev \
    locales \
    zip \
    jpegoptim optipng pngquant gifsicle \
    vim \
    unzip \
    git \
    curl \
    wget \
    apt-transport-https \
    libxml2-dev  \
    libicu-dev \
    gnupg

RUN wget https://getcomposer.org/download/2.0.2/composer.phar -O /usr/local/bin/composer && \
    chmod a+rx /usr/local/bin/composer

RUN sed -i "/<\/VirtualHost>/i<Directory \"\/\">\nOptions FollowSymLinks\nAllowOverride all\n<\/Directory>" /etc/apache2/sites-enabled/000-default.conf
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

RUN sed -ri -e 's/^([ \t]*)(<\/VirtualHost>)/\1\tHeader set Access-Control-Allow-Origin "*"\n\1\2/g' /etc/apache2/sites-available/*.conf

RUN docker-php-ext-install soap mbstring tokenizer mysqli pdo_mysql gd \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug pdo_mysql





RUN apt-get update && \
     apt-get install -y \
         libzip-dev \
         && docker-php-ext-install zip


RUN docker-php-ext-configure gd --with-jpeg && \
    docker-php-ext-install gd

RUN apt install sqlite3

RUN apt install -y poppler-utils


RUN chown -R www-data:www-data /var/www
# RUN chmod -R 755 /var/www/html/storage/

COPY docker-php-ext-xdebug.ini /usr/local/etc/php/conf.d
COPY upload.ini /usr/local/etc/php/conf.d

ADD supervisord.conf /etc/supervisor/conf.d/

RUN docker-php-ext-install bcmath \
    && apt-get install -y --no-install-recommends supervisor





RUN apt-get update \
    && curl https://packages.microsoft.com/keys/microsoft.asc | apt-key add - \
    && curl https://packages.microsoft.com/config/debian/11/prod.list \
        > /etc/apt/sources.list.d/mssql-release.list \
    && apt-get install -y --no-install-recommends \
        locales \
        apt-transport-https \
    && echo "en_US.UTF-8 UTF-8" > /etc/locale.gen \
    && locale-gen \
    && apt-get update \
    && apt-get -y --no-install-recommends install \
        unixodbc-dev \
        msodbcsql17


RUN docker-php-ext-install pdo \
    && pecl install sqlsrv pdo_sqlsrv \
    && docker-php-ext-enable sqlsrv pdo_sqlsrv





RUN a2enmod rewrite
RUN a2enmod headers

RUN service apache2 restart

CMD ["supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
