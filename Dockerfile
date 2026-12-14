FROM php:8.2-apache

RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli \
    && mkdir -p /var/www/html/uploads/evidencias \
    && chown -R www-data:www-data /var/www/html/uploads
