#!/bin/sh
# Erzeugt beim ersten Start die Bilder für die Anti-Bot-Abfrage (Captcha),
# falls diese aktiviert ist (HTN_VISUAL_CONFIRMATION=1).
set -e
cd /var/www/html
if [ "${HTN_VISUAL_CONFIRMATION:-0}" = "1" ] && [ ! -e data/_server1/verifyimgs/1.png ]; then
  runuser -u www-data -- php new_images.php 1 || echo "new_images.php fehlgeschlagen" >&2
fi
exec docker-php-entrypoint "$@"
