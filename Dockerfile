
FROM php:8.2-apache

RUN docker-php-ext-install mysqli pdo pdo_mysql

RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf

RUN sed -i 's/:80/:10000/' /etc/apache2/sites-available/000-default.conf

ENV PORT=10000

EXPOSE 10000

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

CMD ["apache2-foreground"]
