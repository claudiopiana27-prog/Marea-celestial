# Imagen de producción: Apache + PHP, respeta los .htaccess del proyecto.
FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers expires remoteip \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && printf 'RemoteIPHeader X-Real-IP\nRemoteIPInternalProxy 10.0.0.0/8 100.64.0.0/10\n' > /etc/apache2/conf-enabled/remoteip.conf
COPY --chown=www-data:www-data . /var/www/html/
# Apache escucha en el puerto que indique la plataforma (80 por defecto).
CMD ["sh", "-c", "sed -i \"s/^Listen .*/Listen ${PORT:-80}/\" /etc/apache2/ports.conf && sed -i \"s/<VirtualHost \\*:[0-9]*>/<VirtualHost *:${PORT:-80}>/\" /etc/apache2/sites-available/000-default.conf && a2dismod -f mpm_event mpm_worker >/dev/null 2>&1; php datos/cargar.php; exec apache2-foreground"]
