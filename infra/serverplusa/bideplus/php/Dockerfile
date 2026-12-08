# PHP-FPM para BidePlus. PHP 8.3, como las pruebas (tests.yml). La imagen trae ya lo que usa la app (curl, PDO SQLite,
# SimpleXML, mbstring, sodium…); solo falta OPcache. cgi-fcgi es para la comprobación de salud del contenedor.
FROM php:8.3-fpm-alpine

RUN docker-php-ext-install opcache \
    && apk add --no-cache fcgi

COPY php.ini /usr/local/etc/php/conf.d/zz-bideplus.ini
COPY fpm.conf /usr/local/etc/php-fpm.d/zz-bideplus.conf
