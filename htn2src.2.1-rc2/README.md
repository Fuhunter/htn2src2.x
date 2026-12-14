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

## Bestehenden Server aktualisieren

Vorher ein Backup machen. Dann in **jede** Spiel-Datenbank (bei Multi-Server-Betrieb jeder Server)
die Dateien aus `migrations/` der Reihe nach einspielen, z.B.
`mysql --default-character-set=utf8mb4 htn_server1 < migrations/001-mysql8-php85.sql`.
Ab `002` können alle Migrationen gefahrlos mehrfach laufen; neue Datenbanken aus dem Dump brauchen sie nicht.

| Migration | Zweck |
|---|---|
| `001-mysql8-php85.sql` | Tabellen auf MySQL 8/utf8mb4 umstellen (Datenbanken aus der PHP-4-Zeit) |
| `002-security.sql` | Entschärft PC-Namen, die früher ungefiltert gespeichert wurden |
| `003-session-cookie.sql` | Spalte `users.sid_key` für das Sitzungs-Cookie; alle Spieler müssen sich einmal neu einloggen |

Außerdem:

* Alte MD5-Passwörter funktionieren weiter und werden beim nächsten Login automatisch auf `password_hash()` umgestellt.
* `HTN_ADMIN_PASSWORD` setzt bei Docker das Passwort der mitgelieferten Admin-/Test-Accounts (nur beim ersten
  Anlegen der Datenbank); bei einem bestehenden Server ändert es nichts.
* `HTN_TRUST_PROXY=1` nur setzen, wenn das Spiel hinter einem eigenen Reverse-Proxy läuft – sonst können Spieler
  ihre IP über `X-Forwarded-For` fälschen. Dann wird das Sitzungs-Cookie auch über `X-Forwarded-Proto: https` als `Secure` markiert.
* Spieler brauchen Cookies: Die Session-ID steht weiter in jeder URL (sie schützt zugleich vor CSRF), gilt aber
  nur zusammen mit dem Sitzungs-Cookie, das beim Login gesetzt wird. Eine geleakte URL allein reicht nicht.
* „Passwort vergessen“ ändert das Passwort nicht mehr sofort, sondern schickt einen einmaligen Link
  (1 Stunde gültig, höchstens eine Mail alle 5 Minuten pro Account). Dafür ist keine Migration nötig, die Tokens
  liegen nur als Hash in `data/regtmp/`. `HTN_BASE_URL` auf die öffentliche Adresse des Spiels setzen
  (z. B. `https://htn.example.org/`), sonst wird die Adresse im Link aus dem Host-Header der Anfrage gebildet.
  `HTN_MAIL_LOG` nur für Tests setzen (Mails landen dann in dieser Datei statt verschickt zu werden).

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
HTN_MAIL_LOG=/tmp/htn-mail.log docker compose up -d --build --wait
npm install --no-save playwright && npx playwright install chromium
HTN_URL=http://localhost:8080/ HTN_MAIL_CMD='docker compose exec -T web cat /tmp/htn-mail.log' node tests/playthrough.js
```

Mit aktivem Captcha liest der Test die Lösung aus der Datenbank, z.B.
`HTN_TEST_DB_CMD="docker compose exec -T db mysql -uroot -phtnroot htn_server1 -N -e"`.
`tests/check-log.sh` prüft danach das PHP-Fehlerlog.
