-- "Passwort vergessen" verschickt jetzt einen Einmal-Link, statt das Passwort
-- sofort zu ändern. Gespeichert wird nur der SHA-256-Hash des Tokens und der
-- Zeitpunkt der Anforderung (Link 1 Stunde gültig, höchstens eine Mail alle 5 Minuten).
-- Mehrfach ausführbar.
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'pwreset_hash');
SET @s := IF(@c = 0, 'ALTER TABLE `users` ADD COLUMN `pwreset_hash` char(64) default NULL', 'DO 0');
PREPARE htn_stmt FROM @s;
EXECUTE htn_stmt;
DEALLOCATE PREPARE htn_stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'pwreset_time');
SET @s := IF(@c = 0, 'ALTER TABLE `users` ADD COLUMN `pwreset_time` int(11) NOT NULL default ''0''', 'DO 0');
PREPARE htn_stmt FROM @s;
EXECUTE htn_stmt;
DEALLOCATE PREPARE htn_stmt;
