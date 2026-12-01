FROM php:8.2-apache

# unzip tool + Apache settings (the game protects its data folder with .htaccess)
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/* \
 && a2enmod headers rewrite \
 && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY index.php ./index.php

# all game artwork comes in one zip, so you only upload ONE file
COPY assets.zip /tmp/assets.zip
RUN unzip -q /tmp/assets.zip -d /var/www/html && rm /tmp/assets.zip

COPY start.sh /start.sh
RUN chmod +x /start.sh && mkdir -p rooms && chown -R www-data:www-data /var/www/html

ENV PORT=10000
EXPOSE 10000
CMD ["/start.sh"]
