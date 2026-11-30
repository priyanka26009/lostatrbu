FROM php:8.3-apache

RUN printf 'upload_max_filesize=6M\npost_max_size=8M\n' > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html
COPY . /var/www/html/

ENV APP_STORAGE=/var/data
ENV PORT=10000
EXPOSE 10000

CMD ["sh", "-c", "sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i \"s|<VirtualHost \\\\*:80>|<VirtualHost *:${PORT}>|\" /etc/apache2/sites-available/000-default.conf && mkdir -p \"${APP_STORAGE}/uploads\" && chown www-data:www-data \"${APP_STORAGE}\" \"${APP_STORAGE}/uploads\" && exec apache2-foreground"]
