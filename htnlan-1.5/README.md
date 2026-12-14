# htnlan_1.5
HTN.LAN 1.5 by Schnitzel.

**Diese Version wurde auf PHP 8.5 und MySQL 8.4 portiert** (Branch `dev`).
Spiellogik, Texte und Aussehen sind unverändert (abgesehen von Bugfixes); die ursprüngliche Anleitung folgt weiter unten.

## Schnellstart mit Docker

```sh
docker compose up -d --build
```

Danach <http://localhost:8080/install.php> aufrufen. Die Datenbank `htnlan` ist zunächst leer, das
Installations-Script spielt `DATABASE.DUMP.SQL` ein (Datenbank-Server `db`, Benutzer `htn`, Passwort `htn`
sind schon vorausgefüllt), legt den Admin-Account an, füllt die Subnetze und erzeugt die Anti-Bot-Bilder.
Konfiguration und Laufzeitdaten landen im Volume für `data/`, die Bilder im Volume für `verifyimgs/`.

## Installation ohne Docker

* PHP 8.5 (mindestens 8.1) mit `mysqli` und `gd`, Apache 2.4 mit `AllowOverride All`
* MySQL 8.0/8.4; der Datenbank-Benutzer braucht alle Rechte auf die Spiel-Datenbank
* `data/` und `verifyimgs/` müssen für den Webserver beschreibbar sein (`chown -R www-data data verifyimgs`)
* `install.php` aufrufen; die Einstellungen werden in `data/config.local.php` gespeichert
* Umgebungsvariablen (optional, haben Vorrang): `HTN_DB_HOST`, `HTN_DB_PORT`, `HTN_DB_SOCKET`, `HTN_DB_USER`,
  `HTN_DB_PASSWORD`, `HTN_DB_NAME` (Standard `htnlan`), `HTN_TIMEZONE`, `HTN_DEBUG=1`
* Neue Runde: `newround.php?pw=<New-Round-Passwort>` (z.B. per Cronjob), startet erst nach Rundenende

Eine bestehende Datenbank aus der PHP-4-Zeit wird mit
`mysql htnlan < migrations/001-mysql8-php85.sql` aktualisiert (InnoDB, utf8mb4, MySQL-8-taugliche Spalten).
Alte MD5-Passwörter funktionieren weiter und werden beim nächsten Login auf `password_hash()` umgestellt.

## Bestehenden Server aktualisieren

1. Datenbank sichern, dann die Migrationen der Reihe nach einspielen:

       mysqldump htnlan > backup.sql
       for f in migrations/*.sql; do mysql htnlan < "$f"; done

   (`002-escape-pc-names.sql` escaped alte PC-Namen mit HTML, `003-password-reset.sql` legt
   die Spalten für den Passwort-Link an; beide können mehrfach laufen.)
2. Das Admin-Passwort legt der Installer fest (`install.php`, mit Installations-Token);
   `HTN_ADMIN_PASSWORD` wird hier nicht verwendet. Eine neue Runde (`newround.php`) übernimmt
   das aktuelle Admin-Passwort, statt es auf das Passwort der Installation zurückzusetzen.
3. `HTN_TRUST_PROXY=1` nur setzen, wenn das Spiel hinter einem Reverse-Proxy läuft; erst dann
   werden `X-Forwarded-For`/`X-Forwarded-Proto` ausgewertet. Direkt im Internet: weglassen.
4. Spieler brauchen Cookies: Die Session ist zusätzlich an ein Cookie (`htnk<Server>u<ID>`,
   HttpOnly, SameSite=Lax) gebunden. Eine URL mit `sid=` allein (Server-Log, Verlauf,
   weitergegebener Link) öffnet keine Sitzung mehr. Die `sid` in den Links bleibt und dient
   zugleich als Schutz gegen CSRF. Nach dem Update müssen sich alle Spieler neu einloggen.
5. "Passwort vergessen" ändert das Passwort nicht mehr sofort, sondern schickt einen Link per
   Mail (1 Stunde gültig, nur einmal verwendbar, höchstens eine Mail alle 5 Minuten). Erst wer ihn
   öffnet und bestätigt, bekommt ein neues Passwort angezeigt. Die Antwort verrät nicht, ob es
   den Account gibt. Dafür muss der Server Mails verschicken können (PHP `mail()`/sendmail).
   `HTN_BASE_URL` (z.B. `https://htn.example.org/`) setzen, damit der Link in der Mail immer auf
   die richtige Adresse zeigt; ohne die Variable wird der Hostname der Anfrage verwendet.
   Früher zeigte HTN.LAN das neue Passwort bei einem Mailfehler direkt an, so dass jeder mit
   Nick und Email-Adresse fremde Accounts übernehmen konnte. Ohne Mailversand (LAN) setzt der
   Admin vergessene Passwörter über die Administration zurück.

## Was wurde geändert?

* `ext/mysql` → `mysqli` (`dbres.php`), UTF-8 statt ISO-8859-1, Schema als `DATABASE.DUMP.SQL` (InnoDB, utf8mb4)
* Entfernte PHP-Features ersetzt: `each()`, `ereg*()`, Short-Open-Tags, Call-Time-Pass-by-Reference,
  nackte Array-Keys, `strftime()`, PHP-4-Konstruktoren, `(double)`-Casts u.a.
* Installer neu geschrieben (Konfiguration als `data/config.local.php` statt `config.php` zu überschreiben)
* Sicherheit: `password_hash()`, sichere Session-IDs, kein Passwort im Cookie, `eval()` auf Cookie-Daten entfernt,
  kein Login ohne Passwort für localhost, `data/` gesperrt, Links/BBCode und Weiterleitungen geprüft,
  SQL-Werte escaped, `phpinfo` entfernt, Hilfs-Scripte (`fill.php`, `multi.php`, ...) nicht direkt aufrufbar
* Externes Werbe-Script auf der Startseite entfernt

## Tests

`tests/playthrough.js` installiert das Spiel und spielt es in einem echten Browser durch (Registrierung
mit Anti-Bot-Bild, Login, alle Seiten, Upgrades, Mails, Cluster gründen/beitreten, Board, Optionen,
Passwort ändern, Angriffe, Statistik) und prüft jede Seite auf PHP-Fehler. Erwartet eine leere Datenbank;
die Anti-Bot-Zeichen liest der Test per `HTN_MYSQL` aus der Datenbank:

```sh
npm install --no-save playwright && npx playwright install chromium
HTN_URL=http://localhost:8080/ HTN_MYSQL='docker compose exec -T db mysql -uhtn -phtn htnlan' \
  HTN_CHECK_HTACCESS=1 node tests/playthrough.js
docker compose logs web 2>&1 | grep "PHP " && echo "PHP-Fehler gefunden"
```

---

## Originale Anleitung

    
### Anforderungen von HTN.LAN:

- PHP Version 4.x
- MySQL Version 4.x

Mit anderen Versionen kann keine Garantie auf Funktionalität gegeben werden!

                                              
### Installationsanleitung:

1. ZIP entpacken
2. Dateien auf Webserver kopieren
3. pub.php aufrufen
4. Installations-Script durchlaufen
