-- Sitzungs-Cookie: Die Session-ID allein (z.B. aus einer geleakten URL)
-- reicht nicht mehr; das Spiel prüft zusätzlich ein Cookie, dessen
-- SHA-256-Hash in users.sid_key steht. Laufende Sitzungen werden dadurch
-- ungültig, alle Spieler müssen sich einmal neu einloggen.
-- Mehrfach ausführbar.
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'sid_key');
SET @s := IF(@c = 0,
  'ALTER TABLE `users` ADD COLUMN `sid_key` varchar(64) NOT NULL default '''' AFTER `sid_ip`',
  'DO 0');
PREPARE htn_stmt FROM @s;
EXECUTE htn_stmt;
DEALLOCATE PREPARE htn_stmt;
