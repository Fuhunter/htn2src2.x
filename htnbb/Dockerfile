# htnBB (Hack The Net Burning Board) auf PHP 8.5 + Apache
# Das Forum liegt wie im Original unter /forum (FORUM_BASEDIR).
FROM php:8.5-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev \
 && docker-php-ext-install mysqli gd \
 && rm -rf /var/lib/apt/lists/*

COPY docker/apache-htnbb.conf /etc/apache2/conf-enabled/htnbb.conf
COPY docker/php-htnbb.ini /usr/local/etc/php/conf.d/htnbb.ini

COPY --chown=www-data:www-data . /var/www/html/forum/
RUN rm -rf /var/www/html/forum/docker /var/www/html/forum/tests /var/www/html/forum/.git* \
           /var/www/html/forum/Dockerfile /var/www/html/forum/docker-compose.yml /var/www/html/forum/.dockerignore \
 && printf '<?php header("Location: /forum/"); ' > /var/www/html/index.php \
 && chmod -R u+rwX /var/www/html/forum/media/avatars

ENV HTN_DB_HOST=db \
    HTN_DB_USER=htn \
    HTN_DB_PASSWORD=htn \
    HTN_DB_NAME=htn_bb \
    HTN_BB_BASEDIR=/forum

# Hochgeladene Avatare
VOLUME /var/www/html/forum/media/avatars
