# HackTheNet 2.1-rc2 auf PHP 8.5 + Apache
FROM php:8.5-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev \
 && docker-php-ext-install mysqli gd \
 && rm -rf /var/lib/apt/lists/*

COPY docker/apache-htn.conf /etc/apache2/conf-enabled/htn.conf
COPY docker/php-htn.ini /usr/local/etc/php/conf.d/htn.ini
COPY docker/entrypoint.sh /usr/local/bin/htn-entrypoint
RUN chmod 755 /usr/local/bin/htn-entrypoint

COPY --chown=www-data:www-data . /var/www/html/
RUN rm -rf /var/www/html/docker /var/www/html/tests /var/www/html/migrations /var/www/html/.git* \
           /var/www/html/Dockerfile /var/www/html/docker-compose.yml /var/www/html/.dockerignore \
 && chmod -R u+rwX /var/www/html/data

ENV HTN_DB_HOST=db \
    HTN_DB_USER=htn \
    HTN_DB_PASSWORD=htn

# Laufzeitdaten (Registrierungen, Angriffs-Codes, Captcha-Bilder) liegen in data/
VOLUME /var/www/html/data

ENTRYPOINT ["htn-entrypoint"]
CMD ["apache2-foreground"]
