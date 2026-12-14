# htn2src.2.0-RC5

**Diese Version wurde auf PHP 8.5 und MySQL 8.4 portiert** (Branch `dev`).
Spiellogik, Texte und Aussehen sind unverändert (abgesehen von Bugfixes); die ursprüngliche Readme folgt weiter unten.

## Schnellstart mit Docker

```sh
HTN_ADMIN_PASSWORD='geheim' docker compose up -d --build
```

Danach läuft das Spiel unter <http://localhost:8080/>. Die Datenbank wird beim ersten Start aus
`DATABASE.DUMP.SQL` angelegt. Die mitgelieferten Accounts `Administrator`, `Administrator2` und
`TestUser` bekommen dabei das Passwort aus `HTN_ADMIN_PASSWORD`. Ohne die Variable wird ein
zufälliges Passwort erzeugt: `docker compose logs db | grep HTN_ADMIN_PASSWORD`.
Man kann auch einfach einen neuen Account registrieren. Ohne Mailserver werden Passwort und Aktivierungslink
direkt bei der Registrierung angezeigt.

## Installation ohne Docker

* PHP 8.5 mit den Erweiterungen `mysqli` und `gd`, Apache 2.4 mit `AllowOverride All`
  (die `.htaccess` sorgt dafür, dass `.htn`-Dateien von PHP ausgeführt werden)
* MySQL 8.0/8.4: `mysql -u root < DATABASE.DUMP.SQL`
* Die mitgelieferten Accounts haben im Dump ein leeres Passwort, mit dem man sich **nicht**
  anmelden kann. Passwort setzen (wird beim ersten Login auf `password_hash()` umgestellt):
  `mysql htn_server1 -e "UPDATE users SET password=MD5('geheim') WHERE password IN ('', MD5(''))"`
* Zugangsdaten in `config.php` eintragen oder per Umgebungsvariablen setzen:
  `HTN_DB_HOST`, `HTN_DB_PORT`, `HTN_DB_USER`, `HTN_DB_PASSWORD` (optional `HTN_TIMEZONE`, `HTN_DEBUG=1`)
* Das Verzeichnis `data/` muss für den Webserver beschreibbar sein (`chown -R www-data data`)

Bestehende Datenbanken aus der PHP-4-Zeit werden mit
`mysql htn_server1 < migrations/001-mysql8-php85.sql` aktualisiert. Alte MD5-Passwörter
funktionieren weiter und werden beim nächsten Login automatisch auf `password_hash()` umgestellt.

## Bestehenden Server aktualisieren

1. Backup von Datenbank und `data/` anlegen, dann den neuen Code einspielen.
2. Alle Migrationen der Reihe nach einspielen:
   `for f in migrations/*.sql; do mysql htn_server1 < "$f"; done`
   (`001` stellt Tabellen auf MySQL 8/utf8mb4 um, `002` entschärft PC-Namen mit HTML aus
   der Zeit vor dem Sicherheits-Update). Bei zwei Servern auch für `htn_server2`.
3. `HTN_ADMIN_PASSWORD` setzen (Docker) bzw. die Admin-Passwörter ändern: Accounts mit leerem
   Passwort können sich nicht mehr anmelden.
4. `HTN_TRUST_PROXY=1` nur setzen, wenn das Spiel hinter einem eigenen Reverse-Proxy läuft;
   sonst werden `X-Forwarded-For`/`Client-IP` ignoriert, weil Spieler sie fälschen können.
5. Spieler brauchen Cookies: Beim Login wird ein Session-Cookie (`htnk<User-ID>`, HttpOnly,
   SameSite=Lax) gesetzt. Die Session-ID in der URL allein reicht nicht mehr, ein
   weitergegebener oder in Logs gelandeter Link ist ohne das Cookie wertlos. Wer gerade
   eingeloggt ist, muss sich nach dem Update einmal neu anmelden.
6. `HTN_BASE_URL` auf die öffentliche Adresse des Spiels setzen (z. B. `https://htn.example.org/`).
   „Passwort vergessen“ ändert das Passwort nicht mehr sofort, sondern schickt einen einmaligen
   Link (1 Stunde gültig, höchstens eine Mail alle 5 Minuten); die Adresse im Link stammt aus
   `HTN_BASE_URL`, ohne die Variable aus dem Host-Header der Anfrage. Dafür ist keine Migration
   nötig (die Tokens liegen als Hash in `data/regtmp/`). `HTN_MAIL_LOG` nur für Tests setzen.

## Was wurde geändert?

* `ext/mysql` → `mysqli` (`dbres.php`), UTF-8 statt ISO-8859-1, MySQL-8-taugliches Schema (InnoDB, utf8mb4)
* Entfernte PHP-Features ersetzt: `each()`, `ereg*()`, Call-Time-Pass-by-Reference, nackte Array-Keys,
  `strftime()`, `eval()`-Formeln, `(double)`-Casts, `imagedestroy()` u.a.
* Sicherheit: `password_hash()`, sichere Session-IDs, kein Passwort-Hash mehr im Cookie,
  `eval()` auf Cookie-Daten entfernt, `data/` gesperrt, Weiterleitungen/Mails escaped
* Viele Original-Bugs, die durch die Umstellung sichtbar wurden (siehe Git-Historie)

## Tests

`tests/playthrough.js` spielt das Spiel in einem echten Browser durch (Registrierung, Login,
Upgrades, Mails, Cluster gründen/beitreten, Board, Optionen, Angriffe) und prüft jede Seite auf
PHP-Fehler. Die Tests erwarten eine frische Datenbank. Für den Test von „Passwort vergessen“
muss das Spiel mit `HTN_MAIL_LOG` gestartet werden, damit die Mails lesbar sind:

```sh
HTN_ADMIN_PASSWORD=geheim HTN_MAIL_LOG=/tmp/htn-mail.log docker compose up -d --build --wait
npm install --no-save playwright && npx playwright install chromium
HTN_URL=http://localhost:8080/ HTN_ADMIN_PASSWORD=geheim \
  HTN_MAIL_CMD='docker compose exec -T web cat /tmp/htn-mail.log' node tests/playthrough.js
```

Die GitHub-Action `.github/workflows/playthrough.yml` führt genau das bei jedem Push aus.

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

    
    Version htn2src.2.0-RC5
    
    Systemanforderungen:
      PHP 4: mindestens PHP 4.2.0 (nicht lauffähig unter PHP 5)   [Original; jetzt PHP 8.5, siehe oben]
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
   *(Gilt nicht mehr: leere Passwörter werden abgelehnt, siehe oben „Installation ohne Docker“.)*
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
   
   
   
   
