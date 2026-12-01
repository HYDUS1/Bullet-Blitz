FROM php:8.2-apache

# Apache: allow .htaccess (the game protects its data folder with one)
RUN a2enmod headers rewrite \
 && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY index.php ./index.php
COPY assets ./assets
COPY start.sh /start.sh
RUN chmod +x /start.sh && mkdir -p rooms && chown -R www-data:www-data /var/www/html

# Render tells the app which port to use through $PORT
ENV PORT=10000
EXPOSE 10000
CMD ["/start.sh"]
