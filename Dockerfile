FROM php:7.4-apache

RUN docker-php-ext-install -j"$(nproc)" mysqli pdo pdo_mysql \
    && a2enmod rewrite

WORKDIR /var/www/html
COPY . .
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini

EXPOSE 80
CMD ["apache2-foreground"]
