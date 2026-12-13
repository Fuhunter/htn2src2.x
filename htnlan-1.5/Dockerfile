# HTN.LAN 1.5 auf PHP 8.5 + Apache
FROM php:8.5-apache

# mysqli für die Datenbank, gd für die Anti-Bot-Bilder (GDF-Schriften, kein FreeType nötig)
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev \
 && docker-php-ext-install mysqli gd \
 && rm -rf /var/lib/apt/lists/*

COPY docker/apache-htn.conf /etc/apache2/conf-enabled/htn.conf
COPY docker/php-htn.ini /usr/local/etc/php/conf.d/htn.ini

COPY --chown=www-data:www-data . /var/www/html/
RUN rm -rf /var/www/html/docker /var/www/html/tests /var/www/html/.git* /var/www/html/Dockerfile \
           /var/www/html/docker-compose.yml /var/www/html/.dockerignore /var/www/html/data/install.token \
 && chmod -R u+rwX /var/www/html/data /var/www/html/verifyimgs

ENV HTN_DB_HOST=db \
    HTN_DB_USER=htn \
    HTN_DB_PASSWORD=htn \
    HTN_DB_NAME=htnlan

# Laufzeitdaten (Konfiguration aus install.php, Sessions, Registrierungen,
# Rundenzeiten) liegen in data/, die Anti-Bot-Bilder in verifyimgs/
VOLUME ["/var/www/html/data", "/var/www/html/verifyimgs"]
