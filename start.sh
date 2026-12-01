#!/bin/sh
# make sure the data folder is writable (matters when a Render Disk is mounted on it)
mkdir -p /var/www/html/rooms
# keep the leaderboard file inside the same folder so one disk saves everything
[ -e /var/www/html/rooms/scores.txt ] || touch /var/www/html/rooms/scores.txt
ln -sf /var/www/html/rooms/scores.txt /var/www/html/scores.txt
chown -R www-data:www-data /var/www/html/rooms
# listen on Render's port
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
