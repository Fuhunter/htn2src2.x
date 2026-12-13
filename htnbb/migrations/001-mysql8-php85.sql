-- htnBB: Migration einer bestehenden Datenbank (MySQL 4.1/5.x, MyISAM, utf8)
-- auf das Schema für PHP 8.5 / MySQL 8 (siehe sql.sql).
--
--   mysql -u ... <datenbank> < migrations/001-mysql8-php85.sql
--
-- Vorher ein Backup machen! Alte SHA1-Passwörter bleiben gültig und werden beim
-- nächsten Login automatisch auf password_hash() umgestellt. Alte
-- "Eingeloggt bleiben"-Cookies werden ungültig (einmal neu einloggen).

SET NAMES utf8mb4;
SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';

ALTER TABLE `forum_categories` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  MODIFY `name` varchar(64) NOT NULL default '';
ALTER TABLE `forums` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `group_permissions` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Die Suche braucht einen gemeinsamen FULLTEXT-Index für MATCH(subject, text)
ALTER TABLE `posts` DROP INDEX `subject`, DROP INDEX `text`;
ALTER TABLE `posts` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `posts` ADD FULLTEXT KEY `subject_text` (`subject`, `text`);

ALTER TABLE `privmsgs` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Präfix-Primärschlüssel durch vollständige ersetzen
ALTER TABLE `settings` DROP PRIMARY KEY, ADD PRIMARY KEY (`key`);
ALTER TABLE `settings` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `temp` DROP PRIMARY KEY, ADD PRIMARY KEY (`key`);
ALTER TABLE `temp` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `topics` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `user_groups` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `users` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  MODIFY `password` varchar(255) NOT NULL default '',
  MODIFY `email` varchar(255) NOT NULL default '',
  MODIFY `sess_ipmask` varchar(32) NOT NULL default '';

ALTER TABLE `watched_topics` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
