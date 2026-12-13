#!/bin/sh
# Fasst das PHP-Fehlerlog zusammen und schlägt fehl, wenn es Einträge enthält.
#   tests/check-log.sh /var/log/htn-php.log
LOG=${1:-/var/log/htn-php.log}
if [ ! -s "$LOG" ]; then echo "PHP error log is empty"; exit 0; fi
sed -E 's/^\[[^]]*\] //' "$LOG" | sort | uniq -c | sort -rn
exit 1
