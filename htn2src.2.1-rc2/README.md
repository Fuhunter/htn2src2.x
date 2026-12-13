# htn2src.2.1-rc2

**Diese Version wurde auf PHP 8.5 und MySQL 8.4 portiert** (Branch `dev`).
Spiellogik, Texte und Aussehen sind unverändert (abgesehen von Bugfixes); die ursprüngliche
Readme steht in `!_README.txt`.

## Schnellstart mit Docker

```sh
docker compose up -d --build
```

Danach läuft das Spiel unter <http://localhost:8080/> (anderer Port: `HTN_PORT=8081 docker compose up -d`).
Die Datenbank `htn_server1` wird beim ersten Start aus `DATABASE.DUMP.SQL` angelegt.

**Admin-Zugang:** `Administrator` (Zugriff auf `secret.php`) und `TestUser` aus dem Dump.
Die mitgelieferten Admin-/Test-Accounts bekommen beim ersten Start das Passwort aus
`HTN_ADMIN_PASSWORD` (z.B. `HTN_ADMIN_PASSWORD='geheim' docker compose up -d`). Ohne die Variable wird
ein zufälliges Passwort erzeugt: `docker compose logs db | grep HTN_ADMIN_PASSWORD`. Leere Passwörter
werden grundsätzlich abgelehnt; ohne Docker setzt man es mit
`UPDATE users SET password=MD5('geheim') WHERE password IN ('', MD5(''))` (wird beim ersten Login
auf `password_hash()` umgestellt).

## Installation ohne Docker

* PHP 8.5 mit den Erweiterungen `mysqli` und `gd`, Apache 2.4 mit `AllowOverride All`
  (die `.htaccess`-Dateien sperren interne Dateien und das Verzeichnis `data/`)
* MySQL 8.0/8.4: `mysql -u root < DATABASE.DUMP.SQL` (oder `DATABASE-TABLES.DUMP.SQL` ohne Testdaten)
* Das Verzeichnis `data/` muss für den Webserver beschreibbar sein (`chown -R www-data data`)
* Einstellungen in `config.php` oder per Umgebungsvariablen:

| Variable | Bedeutung |
|---|---|
| `HTN_DB_HOST`, `HTN_DB_PORT`, `HTN_DB_USER`, `HTN_DB_PASSWORD` | MySQL-Zugang |
| `HTN_DB_NAME` | Datenbankname (Standard `htn_server1`, nur ohne Multi-Server) |
| `HTN_DB_PREFIX` | Präfix der Datenbanken bei Multi-Server-Betrieb (Standard `htn_server`) |
| `HTN_VISUAL_CONFIRMATION=1` | Anti-Bot-Bilder (Captcha) bei der Registrierung/im Spiel aktivieren |
| `HTN_NEW_IMAGES_CODE` | Geheimer Code, um `new_images.php` per Browser aufzurufen (leer = gesperrt) |
| `HTN_TIMEZONE` | Zeitzone (Standard `Europe/Berlin`) |
| `HTN_DEBUG=1` | SQL-Fehler im Browser anzeigen (nur zur Entwicklung) |
| `HTN_TRUST_PROXY=1` | IP aus `X-Forwarded-For` übernehmen – nur hinter einem eigenen Reverse-Proxy setzen |

Die Captcha-Bilder werden einmalig erzeugt mit `php new_images.php 1` (Server-Nummer);
der Docker-Container macht das beim Start automatisch, wenn `HTN_VISUAL_CONFIRMATION=1` gesetzt ist.

Bestehende Datenbanken aus der PHP-4-Zeit werden mit
`mysql htn_server1 < migrations/001-mysql8-php85.sql` aktualisiert. Alte MD5-Passwörter
funktionieren weiter und werden beim nächsten Login automatisch auf `password_hash()` umgestellt.
Danach zusätzlich `migrations/002-security.sql` einspielen: früher ungefiltert gespeicherte PC-Namen
werden entschärft (kann gefahrlos mehrfach laufen; neue Datenbanken aus dem Dump brauchen es nicht).

## Was wurde geändert?

* `ext/mysql` → `mysqli` (`dbres.php`), UTF-8 statt Windows-1252, MySQL-8-taugliches Schema (InnoDB, utf8mb4)
* Entfernte PHP-Features ersetzt: `each()`, `ereg*()`, `$s{0}`, `strftime()`, `eval()`-Formeln,
  `(double)`-Casts, `define()` mit drittem Parameter, `imagedestroy()` u.a.
* Sicherheit: `password_hash()`, sichere Session-IDs, kein Passwort(-Hash) mehr im Cookie,
  `eval()` auf Cookie-Daten entfernt, SQL-Injection- und XSS-Lücken geschlossen,
  Pfad-Manipulation über Codes verhindert, `secret.php`-Rechteprüfungen brechen wirklich ab,
  `data/` per `.htaccess` gesperrt
* Viele Original-Bugs, die durch die Umstellung sichtbar wurden (z.B. reserviertes Wort `rank`)

## Tests

`tests/playthrough.js` spielt das Spiel in einem echten Browser durch (Registrierung, Login,
Upgrades, Mails, Cluster gründen/beitreten, Board, Optionen, Passwort ändern, Angriffe) und
prüft jede Seite auf PHP-Fehler. Die Tests erwarten eine frische Datenbank:

```sh
npm install --no-save playwright && npx playwright install chromium
HTN_URL=http://localhost:8080/ node tests/playthrough.js
```

Mit aktivem Captcha liest der Test die Lösung aus der Datenbank, z.B.
`HTN_TEST_DB_CMD="docker compose exec -T db mysql -uroot -phtnroot htn_server1 -N -e"`.
`tests/check-log.sh` prüft danach das PHP-Fehlerlog.
