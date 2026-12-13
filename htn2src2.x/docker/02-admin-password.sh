# Wird vom mysql-Image beim ersten Start nach dem Import des Dumps eingelesen
# (nicht ausführbar -> "gesourced", daher steht docker_process_sql bereit).
#
# Die mitgelieferten Admin-/Test-Accounts haben im Dump ein leeres Passwort,
# mit dem keine Anmeldung möglich ist. Hier bekommen sie HTN_ADMIN_PASSWORD;
# ist die Variable leer, wird ein zufälliges Passwort erzeugt und ins Log
# geschrieben (docker compose logs db | grep HTN_ADMIN_PASSWORD).
# Beim ersten Login wird es automatisch mit password_hash() neu gespeichert.
htn_admin_pw="${HTN_ADMIN_PASSWORD:-}"
if [ -z "$htn_admin_pw" ]; then
  htn_admin_pw="$(head -c 12 /dev/urandom | od -An -tx1 | tr -d ' \n')"
  echo "HTN_ADMIN_PASSWORD (zufällig erzeugt): $htn_admin_pw"
fi
htn_admin_pw_sql="$(printf '%s' "$htn_admin_pw" | sed "s/'/''/g; s/\\\\/\\\\\\\\/g")"
docker_process_sql --database="$MYSQL_DATABASE" <<SQL
UPDATE users SET password = MD5('$htn_admin_pw_sql') WHERE password IN ('', 'd41d8cd98f00b204e9800998ecf8427e');
SQL
unset htn_admin_pw htn_admin_pw_sql
