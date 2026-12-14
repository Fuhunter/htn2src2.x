# HTN-Reloaded v2.2
Edited version of HTN 2.1 from seberoth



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
    ++   H A C K T H E N E T  V E R S I O N  2/2.1  [ Q U E L L C O D E ]  ++
    ++                                                                     ++
    +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++


    >>> Bei Fragen besuchen Sie das Quelltext-Forum auf www.hackthenet.org <<<
    >>>        Anfragen per Email oder PM werden nicht beantwortet!        <<<

    
    Version htn Reload 2.1

      Systemanforderungen:
      PHP 5.2: mindestens PHP 5.2.0
      MySQL 4.0.x
    
      Apache-Webserver empfohlen
      
      Wichtig für Installation:
      Unter Linux:
        chmod -R 0777 data
      oder
        chown -R <apache-user> data           
    
1. Lizenz
   Dieser Quellcode steht unter einer Creative Commons License:
   http://creativecommons.org/licenses/by-nc-sa/2.0/de/
   (Namensnennung-NichtKommerziell-Weitergabe unter gleichen Bedingungen 2.0 Deutschland)
   zusammengefasst auch in der Datei license_by-nc-sa_2.0_de.txt ...
   Der vollständige Text kann hier abgerufen werden: http://creativecommons.org/licenses/by-nc-sa/2.0/de/legalcode
   
   Außerdem sind Sie nicht berechtigt, den Hinweis unter "Team" oder den Link auf www.hackthenet.org zu entfernen.
   
   Die Icons im Crystal-Stylesheet stehen unter LGPL. Details siehe lizenz.txt und
   lgpl.txt im static-Verzeichnis.

2. Haftungsausschluss
   Die Autoren dieses Quelltexts können nichts garantieren und keinerlei Verantwortung
   für jegliche Fehler oder Schäden die durch diesen Quelltext verursacht werden, übernehmen.
   Wir können für nichts, was Ihnen, Ihrem Computer, Ihrer Katze, Ihrem Sexleben oder irgendetwas
   anderem durch die Benutzung oder Nicht-Benutzung des Quelltextes passieren kann, Verantwortung
   übernehmen. Sie benutzen den Quelltext zu 100% zu ihrem eigenen Risiko!
   Es besteht ebenfalls kein Anspruch auf Support.
   
3. Installation
   Führen Sie die SQL-Befehle in der Datei DATABASE.DUMP.SQL aus (z.B. mit phpMyAdmin).
   Dadurch wird eine Datenbank htn angelegt.
   Wenn Sie den Namen der DB nicht ändern bzw. keine neuen Datenbanken anlegen können,
   benutzen sie die Datei DATABASE-TABLES.DUMP.SQL.TXT.
   (siehe zu diesem Thema auch config.php)
   Jetzt können sie sich schon mit folgenden Benutzern einloggen:
    Administrator
    TestUser
   Die Passwörter für die Accounts sind jeweils ein leeres Passwortfeld. Der erste
   Account ist im "god-mode". Er kann nicht angegriffen werden. Außerdem stehen
   von diesem Account aus Administrator-Funktionen zur Verfügung, man kann also die Daten
   von Spielern, PCs und Clustern einsehen und ändern.
   Weitere Accounts können sie über die Registrieren-Funktion hinzufügen!

4. Einstellungen
   Alle Einstellungs-Möglichkeiten finden Sie in der Datei config.php, welche mit jedem Text-Editor bearbeitet
   werden kann.

5. Wie man sich am besten zurechtfindet.
   Man nehme eine installiertes HackTheNet und klicke ein bisschen auf den Links rum.
   In der URL in der Adresszeile findet man einen Parameter, der page, a, action, m oder
   mode heißt.
   Dann öffne man die entspr. Datei und suche dort nach Wert dieses Parameters. Dann dürfte
   man relativ schnell fündig werden!

6. Config anpassung der Zugangsdaten für die Datenbank
   Betroffen sind die Zeillen 13 bis 22
   $db_username = 'benutzer';  benutzer hier mit dem Benutzernamen der Datenbank ersetzen
   $db_password = 'password';  password mit dem password der Datenbank ersetzen
   
X. Enjoy
   Trotz des schlechten Programmierstils wünschen wir allen viel Spaß mit diesem Code!
   Das HackTheNet-Team


## PHP 8.5 / MySQL 8 (Stand 2026)

Diese Version läuft mit **PHP 8.5** (mysqli, pdo_mysql, gd) und **MySQL 8**.
Alle Dateien sind jetzt UTF-8, die Tabellen InnoDB/utf8mb4.

### Schnellstart mit Docker

    docker compose up -d          # http://localhost:8080/

Die Datenbank `htn2` wird beim ersten Start aus `DATABASE.DUMP.SQL` angelegt,
der Installer wird nicht gebraucht. Login als `Administrator`.
Die mitgelieferten Admin-/Test-Accounts bekommen beim ersten Start das Passwort aus
`HTN_ADMIN_PASSWORD` (z.B. `HTN_ADMIN_PASSWORD='geheim' docker compose up -d`). Ohne die Variable wird
ein zufälliges Passwort erzeugt: `docker compose logs db | grep HTN_ADMIN_PASSWORD`. Leere Passwörter
werden grundsätzlich abgelehnt; ohne Docker setzt man es mit
`UPDATE users SET password=MD5('geheim') WHERE password IN ('', MD5(''))` (wird beim ersten Login
auf `password_hash()` umgestellt).
Port, Datenbankname und Passwort lassen sich mit `HTN_PORT`, `HTN_DB_NAME`
und `HTN_DB_PASSWORD` ändern. `docker compose down -v` löscht alle Daten.

### Installation ohne Docker

1. PHP 8.1+ (getestet mit 8.5) mit mysqli, pdo_mysql und gd, MySQL 8.
2. `data/` muss für den Webserver beschreibbar sein (Unterordner werden angelegt).
3. `install.php` aufrufen. Der Installer legt die Datenbank aus
   `DATABASE.DUMP.SQL` an, richtet den Admin-Account ein und schreibt die
   Zugangsdaten nach `data/config.local.php` (nicht mehr in `config.php`).

Alternativ die Zugangsdaten per Umgebungsvariablen setzen (haben Vorrang):
`HTN_DB_HOST`, `HTN_DB_PORT`, `HTN_DB_USER`, `HTN_DB_PASSWORD`, `HTN_DB_NAME`
(Standard `htn2`), `HTN_DB_SOCKET`, `HTN_ADMIN_EMAIL`, `HTN_TIMEZONE`,
`HTN_DEBUG=1` (SQL-Fehler im Browser).

Unter Apache sperren `.htaccess`-Dateien interne Dateien (`data/`, `include/`,
`*res.php`, `config.php`, den SQL-Dump, ...). Mit anderen Webservern bitte
entsprechend konfigurieren.

### Anti-Bot-Bilder

Jeder Spieler muss einmal pro Stunde einen Code aus einem Bild abtippen
(standardmäßig **an**). Fehlende Bilder werden automatisch mit GD erzeugt;
`php new_images.php` erzeugt alle 1000 auf einmal neu. Nur für Tests kann die
Abfrage mit `HTN_VISUAL_CONFIRMATION=0` abgeschaltet werden.

### Bestehende Datenbank übernehmen

    mysqldump htn2 > backup.sql
    mysql htn2 < migrations/001-mysql8-php85.sql

Die Migration stellt auf InnoDB/utf8mb4 um, benennt `abook_entrys` in
`abooks_entrys` um, macht aus den Zeitstempel-Spalten `int` und legt die
Tabelle `news` sowie neue Einstellungen an. Alte MD5-Passwörter
funktionieren weiter und werden beim nächsten Login auf `password_hash()`
umgestellt.

### Bestehenden Server aktualisieren

1. Datenbank sichern, dann die Migrationen der Reihe nach einspielen:

       mysqldump htn2 > backup.sql
       for f in migrations/*.sql; do mysql htn2 < "$f"; done

   (`002-escape-pc-names.sql` escaped alte PC-Namen mit HTML, `003-password-reset.sql` legt
   die Spalten für den Passwort-Link an; beide können mehrfach laufen.)
2. `HTN_ADMIN_PASSWORD` setzen (Docker: in der `.env` bzw. Umgebung von `docker compose`),
   damit die mitgelieferten Admin-/Test-Accounts kein leeres oder zufälliges Passwort haben.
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

### Was geändert wurde

- `mysql_*` → `db_*` (dbres.php, mysqli), PDO-DSN mit utf8mb4
- entfernte PHP-Funktionen ersetzt (`each`, `ereg*`, `get_magic_quotes_gpc`,
  `strftime`, `/e`-Modifier, `{}`-Stringoffsets, ...)
- `include/compat.php`: globale Funktionen für die Methoden der Hilfsklassen
  (neu erzeugen: `php tools/genshim.php . > include/compat.php`)
- Sicherheit: kein `eval` auf Eingaben mehr, `password_hash()`, Session-IDs aus
  `random_bytes()`, SQL-Escaping, kein Path Traversal, Ausgaben escaped,
  Administration nur mit gültiger Session und Admin-Level

### Test

    npm install --no-save playwright
    HTN_URL=http://localhost:8080/ \
    HTN_MYSQL='docker compose exec -T db mysql -uhtn -phtn htn2' \
    HTN_CHECK_HTACCESS=1 node tests/playthrough.js

Der Test registriert zwei Spieler, spielt alle Seiten durch (Upgrades, Mails,
Cluster, Board, Einstellungen, Angriff, Administration) und löst die
Anti-Bot-Abfrage, indem er den Code über `HTN_MYSQL` aus der Datenbank liest.
