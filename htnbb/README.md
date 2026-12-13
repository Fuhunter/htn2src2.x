# htnbb
The original Hack The Net Burning Board from Ingmar Runge.

## PHP 8.5 / MySQL 8 (Branch `dev`)

Dieses Forum wurde auf **PHP 8.5** und **MySQL 8.0/8.4** portiert und läuft ohne Warnungen.

### Schnellstart mit Docker

```sh
cd htnbb
docker compose up -d --build        # http://localhost:8080/forum/
# im Forum registrieren, dann den ersten Administrator ernennen:
docker compose exec web php /var/www/html/forum/make_admin.php <Nickname>
```

Im Container gibt es keinen Mailserver: `HTN_BB_MAIL_DISABLED=1` zeigt bei der Registrierung
Passwort und Aktivierungslink direkt an; "Passwort vergessen" und Abo-Mails sind dann aus.

### Manuelle Installation

* PHP 8.5 mit `mysqli`, `gd`, `xml`, `mbstring`; Apache mit `AllowOverride All` (für `.htaccess`)
* Forum nach `<docroot>/forum/` kopieren (anderer Pfad: `HTN_BB_BASEDIR`)
* Datenbank anlegen und `sql.sql` importieren (enthält Gruppen, Foren und Rechte als Startdaten)
* Zugangsdaten per Umgebungsvariablen oder in `core/config.php`
* `media/avatars/` muss für den Webserver beschreibbar sein
* Bestehende Datenbank: erst Backup, dann `migrations/001-mysql8-php85.sql` einspielen

| Variable | Standard | Bedeutung |
|---|---|---|
| `HTN_DB_HOST` / `HTN_DB_PORT` / `HTN_DB_SOCKET` | `localhost` / `3306` / – | MySQL-Server |
| `HTN_DB_USER` / `HTN_DB_PASSWORD` / `HTN_DB_NAME` | `user` / `password` / `db_name` | Zugangsdaten (wie im Original) |
| `HTN_BB_BASEDIR` | `/forum` | URL-Pfad des Forums |
| `HTN_BB_MAIL_DISABLED` | aus | keine Mails, Zugangsdaten direkt anzeigen |
| `HTN_TIMEZONE` | `Europe/Berlin` | Zeitzone |
| `HTN_DEBUG` | `0` | Fehler und SQL im Browser anzeigen |

### Was sich geändert hat

* `mysql_*`-Ersatzklasse durch echtes mysqli ersetzt (utf8mb4, kein Strict Mode), `__autoload`,
  `create_function`, `$str{0}`, `strftime` und Short-Open-Tags (`<?`) ersetzt
* MySQL 8: `groups` und `rank` sind reservierte Wörter; InnoDB/utf8mb4; gemeinsamer
  FULLTEXT-Index für die Suche (die unter InnoDB sonst nicht funktioniert)
* Restliche Latin-1-Dateien nach UTF-8 konvertiert
* Memcache: der Code war schon im Original auskommentiert und `core/memcache.php` fehlt;
  das Forum braucht keinen Memcache-Server
* Sicherheit:
  * Passwörter mit `password_hash()`; alte SHA1-Hashes werden beim Login umgestellt
  * Session-IDs und Passwörter aus `random_bytes()`/`random_int()`
  * Autologin-Cookie per HMAC, alle Cookies HttpOnly + SameSite=Lax
  * Avatar-Upload: Dateiendung aus dem Bildtyp statt aus dem Dateinamen (vorher
    konnte man `shell.php` mit GIF-Kopf hochladen); im Avatar-Ordner läuft kein PHP
  * XSS in Benutzerprofil, Suche und Links in Beiträgen behoben; Links mit `rel="noreferrer"`
  * Klartext-Passwörter nicht mehr in der Datenbank (Registrierung), SQL-Fehler nur
    noch im Log, Mail-Header-Injection im Betreff verhindert
  * `core/`, `modules/`, `templates/`, `sql.sql` usw. sind per `.htaccess` gesperrt
* Fehler behoben:
  * "Markierte löschen" bei den Abos löschte die Abos *aller* Benutzer
  * Löschrecht wurde mit dem Bearbeitungsrecht verwechselt
  * Links mit `&` in der URL machten Beiträge kaputt
  * Cookies funktionierten nicht, wenn der Host einen Port enthält
  * Hinter Proxys wurde man sofort wieder ausgeloggt
* Neu: `make_admin.php` (Kommandozeile), weil es keine Oberfläche zum Ernennen von Admins gibt

### Test

```sh
HTN_URL=http://localhost:8080/forum/ HTN_EXPECT_HTACCESS=1 \
HTN_MAKE_ADMIN="docker compose exec -T web php /var/www/html/forum/make_admin.php" \
node tests/playthrough.js
```

Der Test registriert drei Benutzer, schreibt, zitiert, bearbeitet, sucht, abonniert, lädt Avatare hoch,
ändert Passwörter, moderiert als Admin (mit Session-ID in der URL) und crawlt alle erreichbaren Seiten.
Er braucht eine frische Datenbank.

---

*Historischer Text aus dem Archiv (die Hinweise zu `mysql_crap` und Memcache beziehen sich auf die alte Version):*

#### So, 28. Mai. 06 um 00:53:37 Uhr

>Bevor mich jeder einzeln per Email fragt, hier die Antwort für alle:
>
>Hi,
>
>glaube nicht, dass das htnBB ist was du suchst, denn es gibt weder eine
>vernünftige Installation, noch eine Dokumentation und am schlimmsten -
>die Administrator-Oberfläche fehlt praktisch komplett. Neue
>Foren/Kategorien anlegen, Benutzer in Gruppen packen und so weiter, das
>lässt sich alles nur über die Datenbank (phpMyAdmin oder so) machen.
>
>Als Tipp für schlanke Foren könnte ich dir noch mit auf den Weg geben:
>
>miniBB: http://www.minibb.net/
>
>aterr: http://chimaera.starglade.org/aterr/
>
>Grüße
>Ingmar

#### So, 28. Mai. 06 um 13:02:51 Uhr

>Wenn ihr so geil drauf seid, hier:
>
>http://irsoft.de/web/stuff (htnbb.7z)
>
>Ich gebe aber keinen Support! Viel Spaß also beim Zum-Laufen-Bringen

Source: https://web.archive.org/web/20090625151608/http://forums.gameimpact.de/bb.php/browse/topic/1113.xhtml
_________________________________________________
Problem:
    Fehler vom Typ 2 in common_functions.php in Zeile 117: mysqli::select_db() [function.mysqli-select-db]: invalid object or resource mysqli
	
Lösung:
    common_funktions.php editieren:
	
	1.  class mysql_crap vom Kommentar entfernen.
	2.  Von "$db = mysqli_init(); // neues MySQLi-Objekt erstellen"   bis "$db->select_db(DB_NAME);" kommentieren.
	3.  Von "$db = new mysql_crap;"  bis "mysql_select_db(DB_NAME);}"  vom Kommentar entfernen.
	
	
Problem:  Memcache macht probleme:

Lösung:
    board.php editieren:
      1. include 'core/memcache.php';     und  htnbb_memcache_delete_thread($topic_id);   kommentieren.

    browse.php editieren:   
      1. Von "include 'core/memcache.php';" bis "if(!$is_memcached) { "  kommentieren.
      2. Von "if($total_pages > 1)" bis "$memcache_data->reply_data = array_slice($memcache_data->reply_data, $start, $this->posts_per_page); }" kommentieren.

    modcp.php editieren:
      1. Von "include 'core/memcache.php';" bis "htnbb_memcache_delete_thread($topic_id);"  kommentieren.
