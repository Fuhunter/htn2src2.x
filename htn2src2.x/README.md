# htn2src2
Slightly newer version of htn2src2.0-RC5 from early 2005.

**Diese Version wurde auf PHP 8.5 und MySQL 8.4 portiert** (Branch `dev`).
Spiellogik, Texte und Aussehen sind unverändert (abgesehen von Bugfixes); die ursprüngliche Readme folgt weiter unten.

## Schnellstart mit Docker

```sh
docker compose up -d --build
```

Danach läuft das Spiel unter <http://localhost:8080/> (anderer Port: `HTN_PORT=8090 docker compose up -d`).
Die Datenbank `htn_server1` wird beim ersten Start aus `DATABASE.DUMP.SQL` angelegt. Einloggen kann man
sich mit `Administrator`, `Administrator2` oder `TestUser` oder einen neuen Account registrieren.
Die mitgelieferten Admin-/Test-Accounts bekommen beim ersten Start das Passwort aus
`HTN_ADMIN_PASSWORD` (z.B. `HTN_ADMIN_PASSWORD='geheim' docker compose up -d`). Ohne die Variable wird
ein zufälliges Passwort erzeugt: `docker compose logs db | grep HTN_ADMIN_PASSWORD`. Leere Passwörter
werden grundsätzlich abgelehnt; ohne Docker setzt man es mit
`UPDATE users SET password=MD5('geheim') WHERE password IN ('', MD5(''))` (wird beim ersten Login
auf `password_hash()` umgestellt). Ohne Mailserver
(`HTN_ACTIVATION_PER_EMAIL=0`, Voreinstellung im Compose-File) wird der Aktivierungslink direkt nach der
Registrierung angezeigt. Das Admin-Panel erreicht man als `Administrator` über *Admin* in der Navigation.

## Installation ohne Docker

* PHP 8.5 mit den Erweiterungen `mysqli` und `gd`, Apache 2.4 mit `AllowOverride All`
  (die `.htaccess`-Dateien sperren `data/`, `admin/` und die Include-Dateien)
* MySQL 8.0/8.4: `mysql -u root -e "CREATE DATABASE htn_server1 CHARACTER SET utf8mb4"` und
  `mysql -u root --default-character-set=utf8mb4 htn_server1 < DATABASE.DUMP.SQL`
* Zugangsdaten in `config.php` eintragen oder per Umgebungsvariablen setzen:
  `HTN_DB_HOST`, `HTN_DB_PORT`, `HTN_DB_USER`, `HTN_DB_PASSWORD`, `HTN_DB_NAME` (Standard `htn_server1`),
  optional `HTN_DB_PREFIX`, `HTN_ADMIN_EMAIL`, `HTN_ACTIVATION_PER_EMAIL=0`, `HTN_TIMEZONE`, `HTN_DEBUG=1`,
  `HTN_TRUST_PROXY=1` (IP aus `X-Forwarded-For`, nur hinter eigenem Reverse-Proxy)
* Das Verzeichnis `data/` muss für den Webserver beschreibbar sein (`chown -R www-data data`)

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
| `004-cluster-messages.sql` | Entschärft alte Cluster-Rundmails, die früher ungefiltert gespeichert wurden |

Außerdem:

* Alte MD5-Passwörter funktionieren weiter und werden beim nächsten Login automatisch auf `password_hash()` umgestellt.
* `HTN_ADMIN_PASSWORD` setzt bei Docker das Passwort der mitgelieferten Admin-/Test-Accounts (nur beim ersten
  Anlegen der Datenbank); bei einem bestehenden Server ändert es nichts.
* „Neue Runde“ im Admin-Bereich (`admin/newround.php`) behält den vorhandenen Administrator samt Passwort.
  Nur wenn keiner existiert, wird einer mit `HTN_ADMIN_PASSWORD` angelegt – oder mit einem Zufallspasswort,
  das einmalig auf der Ergebnisseite steht. (Früher wurde ein fest eingebautes, öffentlich bekanntes Passwort gesetzt.)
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

* `ext/mysql` → `mysqli` (`dbres.php`), UTF-8 statt ISO-8859-1, MySQL-8-taugliches Schema (InnoDB, utf8mb4,
  reservierte Wörter wie `rank`/`system` maskiert). Das mitgelieferte Schema passte nicht zum Code und
  wurde vervollständigt (u.a. `system`, `verifyimgs`, `gewinnspiel`, Session-Spalten in `users`).
* Entfernte PHP-Features ersetzt: `each()`, `ereg*()`, `$str{0}`, nackte Array-Keys/Konstanten,
  `strftime()`, `eval()`-Formeln, `(double)`-Casts, `define(..., false)` u.a.
* Captcha (Session-Bestätigung): Bilder werden mit GD direkt erzeugt (`captchares.php`), die Codes
  liegen in der Tabelle `verifyimgs`; `new_images.php` ist nur noch ein CLI-Skript.
* Sicherheit: `password_hash()`, sichere Session-IDs, kein Passwort im Cookie, `eval()` auf Cookie-Daten
  entfernt, SQL-Werte escaped bzw. als Zahl gecastet, Ausgaben escaped, Pfade aus Request-Daten
  bereinigt, `data/` und `admin/` gesperrt, Admin-Seiten prüfen den Admin-Status selbst.

## Tests

`tests/playthrough.js` spielt das Spiel in einem echten Browser durch (Registrierung inkl. Captcha,
Login, alle Seiten, Upgrades, Mails, Cluster gründen/beitreten, Board, Optionen, Passwortänderung,
Angriffe, Admin-Panel) und prüft jede Seite auf PHP-Fehler. Den Captcha-Code liest der Test per
`HTN_SQL` aus der Datenbank. Die Tests erwarten eine frische Datenbank:

```sh
HTN_MAIL_LOG=/tmp/htn-mail.log docker compose up -d --build --wait
npm install --no-save playwright && npx playwright install chromium
HTN_URL=http://localhost:8080/ HTN_SQL="docker compose exec -T db mysql -uhtn -phtn htn_server1" \
  HTN_MAIL_CMD='docker compose exec -T web cat /tmp/htn-mail.log' node tests/playthrough.js
```

`tests/check-log.sh <php-error-log>` prüft anschließend, dass das PHP-Fehlerlog leer ist.

---

Below is the original readme which was included with the source code.


    +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    ++                                                                     ++
    ++     HH     HH  TTTTTTTTTTTTT  NNN      NN                           ++
    ++     HH     HH       TT        NNNNN    NN                           ++
    ++     HH     HH       TT        NN  NN   NN               2222222     ++
    ++     HH HHH HH       TT        NN   NN  NN   vv      vv       22     ++
    ++     HH     HH       TT        NN    NN NN    vv    vv    222222     ++
    ++     HH     HH       TT        NN     NNNN     vv  vv     22         ++
    ++     HH     HH       TT        NN      NNN      vvvv      222222     ++
    ++                                                                     ++
    ++     H A C K T H E N E T  V E R S I O N  2  [ Q U E L L C O D E ]    ++
    ++                                                                     ++
    +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++


    >>> Bei Fragen besuchen Sie das Quelltext-Forum auf www.hackthenet.org <<<
    >>>        Anfragen per Email oder PM werden nicht beantwortet!        <<<

    
    Version htn2src.2.x , exact version unknown, probably 2.1
    
    Systemanforderungen:
      PHP 4: mindestens PHP 4.2.0 (nicht lauffähig unter PHP 5)
      MySQL 4.0.x
      Apache-Webserver empfohlen
      
      Unter Linux:
        chmod -R 0777 data
       oder
        chown -R <apache-user> data
      
    History:
      htn2src.2.0-RC1 (2.9.04) - Erster Release Candidate
      htn2src.2.0-RC2 (3.9.04) - Zweiter RC, einige Änderungen im Detail gegenüber dem ersten.
      htn2src.2.0-RC3 (3.9.04) - Dritter RC, weitere Bugfixes.
      htn2src.2.0-RC4 (4.9.04) - Einige Bugfixes:
            cboard.htn - "s"-User gefixt
            cluster.htn - diverse \n's entfernt
            game.htn - Anzeige des Hijack-Levels in der PC-Übersicht hinzugefügt (danke an Eraser)
            mail.htn - Bug mit \s gefixt
            user.htn - Passwort ändern-Funktion für Admins gefixt
            Mini-"Doku" hinzugefügt
      htn2src.2.0-RC5 (9.9.04) - Einige Bugfixes:
            .htaccess
            login.htn - kritischer Bug gefixt!
            weitere Dateien - kleinere Darstellungsfehler entfernt
            
    
#### 1. Lizenz
   Dieser Quellcode steht unter einer Creative Commons License:      http://creativecommons.org/licenses/by-nc-sa/2.0/de/   
   (Namensnennung-NichtKommerziell-Weitergabe unter gleichen Bedingungen 2.0 Deutschland)
   zusammengefasst auch in der Datei license_by-nc-sa_2.0_de.txt ...
   Der vollständige Text kann hier abgerufen werden: http://creativecommons.org/licenses/by-nc-sa/2.0/de/legalcode
   
   Außerdem sind Sie nicht berechtigt, den Hinweis unter "Team" oder den Link auf diese Seite zu entfernen.
   
   Die Icons im Crystal-Stylesheet stehen unter LGPL. Details siehe lizenz.txt und
   lgpl.txt im static-Verzeichnis.

#### 2. Haftungsausschluss
   Die Autoren dieses Quelltexts können nichts garantieren und keinerlei Verantwortung
   für jegliche Fehler oder Schäden die durch diesen Quelltext verursacht werden, übernehmen.
   Wir können für nichts, was Ihnen, Ihrem Computer, Ihrer Katze, Ihrem Sexleben oder irgendetwas
   anderem durch die Benutzung oder Nicht-Benutzung des Quelltextes passieren kann, Verantwortung
   übernehmen. Sie benutzen den Quelltext zu 100% zu ihrem eigenen Risiko!
   Es besteht ebenfalls kein Anspruch auf Support.
   
#### 3. Installation
   Führen Sie die SQL-Befehle in der Datei DATABASE.DUMP.SQL aus (z.B. mit phpMyAdmin).
   Dadurch wird eine Datenbank htn_server1 angelegt.
   Jetzt können sie sich schon mit folgenden Benutzern einloggen:
    Administrator
    Administrator2
    TestUser
   Die Passwörter für die Accounts sind jeweils ein leeres Passwortfeld. Die ersten beiden
   Accounts sind im "god-mode". Sie können also nicht angegriffen werden. Außerdem stehen
   von diesen Accounts aus Administrator-Funktionen zur Verfügung, man kann also die Daten
   von Spielern, PCs und Clustern einsehen und ändern.
   Weitere Accounts können sie über die Registrieren-Funktion hinzufügen!

#### 4. Modifikationen des Quellcodes
   Wenn Sie den Code umgeschrieben oder erweitert haben, können sie ihn an
   htn2code@hackthenet.org schicken (als komprimiertes Archiv, z.B. ZIP, RAR oder GZip)
   wenn sie möchten, dass ihre modifizierte Version auf www.hackthenet.org allen
   interessierten zum Download bereitgestellt wird.

#### 5. Wie man sich am besten zurechtfindet.
   Man nehme eine installiertes HackTheNet und klicke ein bisschen auf den Links rum.
   In der URL in der Adresszeile findet man einen Parameter, der page, a, action, m oder
   mode heißt.  Dann öffne man die entspr. Datei und suche dort nach Wert dieses Parameters. Dann dürfte
   man relativ schnell fündig werden!
   
#### X. Enjoy
   Trotz des schlechten Programmierstils wünschen wir allen viel Spaß mit diesem Code!
   
   Das HackTheNet-Team
   
   
   
   
