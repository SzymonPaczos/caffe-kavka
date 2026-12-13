# Obraz aplikacji: PHP 8.4 z Apache (ta sama wersja PHP co później na hostingu).
FROM php:8.4.28-apache

# pdo_mysql: połączenie z MariaDB, rewrite: adresy bez .php, headers: nagłówki z .htaccess.
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers

COPY docker/php.ini /usr/local/etc/php/conf.d/caffe-kavka.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
