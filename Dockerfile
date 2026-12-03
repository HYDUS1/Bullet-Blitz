FROM php:8.2-apache

# unzip tool + Apache settings (the game protects its data folder with .htaccess)
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/* \
 && a2enmod headers rewrite deflate expires \
 && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# faster loading: compress text files and let browsers cache art for a week
RUN printf '<IfModule mod_deflate.c>\nAddType application/manifest+json .webmanifest\nAddOutputFilterByType DEFLATE application/manifest+json text/html text/css text/javascript application/javascript application/json\n</IfModule>\n<IfModule mod_expires.c>\nExpiresActive On\nExpiresByType image/webp "access plus 7 days"\nExpiresByType text/javascript "access plus 7 days"\nExpiresByType application/javascript "access plus 7 days"\n</IfModule>\n' > /etc/apache2/conf-available/perf.conf && a2enconf perf

WORKDIR /var/www/html
COPY index.php ./index.php
COPY sw.js ./sw.js
COPY manifest.webmanifest ./manifest.webmanifest

# all game artwork comes in one zip, so you only upload ONE file
COPY assets.zip /tmp/assets.zip
RUN unzip -q /tmp/assets.zip -d /var/www/html && rm /tmp/assets.zip

COPY start.sh /start.sh
RUN chmod +x /start.sh && mkdir -p rooms && chown -R www-data:www-data /var/www/html

ENV PORT=10000
EXPOSE 10000
CMD ["/start.sh"]
