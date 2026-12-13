-- HTN-Reloaded: Migration einer bestehenden Datenbank (MySQL 4/5, latin1, MyISAM)
-- auf MySQL 8 / PHP 8.5. Vorher ein Backup anlegen! Einmal ausführen:
--   mysql htn2 < migrations/001-mysql8-php85.sql
-- Alte MD5-Passwörter bleiben gültig und werden beim nächsten Login durch
-- password_hash() ersetzt.

SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';
SET NAMES utf8mb4;

RENAME TABLE `abook_entrys` TO `abooks_entrys`;

ALTER TABLE `abooks_entrys` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `attacks` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `cboards` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `cl_pacts` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `cl_reqs` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `clusters` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `da_participants` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `distr_attacks` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `logins` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `logs` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `mails` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `pcs` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `rank_clusters` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `rank_users` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `setting` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `sysmsgs` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `transfers` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `upgrades` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `users` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `verifyimgs` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Zeitstempel: varchar(10) -> int, leere Werte -> 0
UPDATE `cboards` SET `time`='0' WHERE `time` IS NULL OR `time`='' OR `time` NOT REGEXP '^[0-9]+$';
ALTER TABLE `cboards` MODIFY `time` int NOT NULL DEFAULT 0;
UPDATE `mails` SET `time`='0' WHERE `time` IS NULL OR `time`='' OR `time` NOT REGEXP '^[0-9]+$';
ALTER TABLE `mails` MODIFY `time` int NOT NULL DEFAULT 0;
UPDATE `sysmsgs` SET `time`='0' WHERE `time` IS NULL OR `time`='' OR `time` NOT REGEXP '^[0-9]+$';
ALTER TABLE `sysmsgs` MODIFY `time` int NOT NULL DEFAULT 0;
UPDATE `transfers` SET `time`='0' WHERE `time` IS NULL OR `time`='' OR `time` NOT REGEXP '^[0-9]+$';
ALTER TABLE `transfers` MODIFY `time` int NOT NULL DEFAULT 0;
UPDATE `pcs` SET `lmupd`='0' WHERE `lmupd` IS NULL OR `lmupd`='' OR `lmupd` NOT REGEXP '^[0-9]+$';
UPDATE `pcs` SET `la`='0' WHERE `la` IS NULL OR `la`='' OR `la` NOT REGEXP '^[0-9]+$';
UPDATE `pcs` SET `di`='0' WHERE `di` IS NULL OR `di`='' OR `di` NOT REGEXP '^[0-9]+$';
UPDATE `pcs` SET `dt`='0' WHERE `dt` IS NULL OR `dt`='' OR `dt` NOT REGEXP '^[0-9]+$';
UPDATE `pcs` SET `lrh`='0' WHERE `lrh` IS NULL OR `lrh`='' OR `lrh` NOT REGEXP '^[0-9]+$';
UPDATE `pcs` SET `blocked`='0' WHERE `blocked` IS NULL OR `blocked`='' OR `blocked` NOT REGEXP '^[0-9]+$';
ALTER TABLE `pcs` MODIFY `lmupd` int NOT NULL DEFAULT 0, MODIFY `la` int NOT NULL DEFAULT 0, MODIFY `di` int NOT NULL DEFAULT 0, MODIFY `dt` int NOT NULL DEFAULT 0, MODIFY `lrh` int NOT NULL DEFAULT 0, MODIFY `blocked` int NOT NULL DEFAULT 0;
UPDATE `users` SET `liu`='0' WHERE `liu` IS NULL OR `liu`='' OR `liu` NOT REGEXP '^[0-9]+$';
UPDATE `users` SET `lic`='0' WHERE `lic` IS NULL OR `lic`='' OR `lic` NOT REGEXP '^[0-9]+$';
UPDATE `users` SET `la`='0' WHERE `la` IS NULL OR `la`='' OR `la` NOT REGEXP '^[0-9]+$';
UPDATE `users` SET `lastmail`='0' WHERE `lastmail` IS NULL OR `lastmail`='' OR `lastmail` NOT REGEXP '^[0-9]+$';
ALTER TABLE `users` MODIFY `liu` int NOT NULL DEFAULT 0, MODIFY `lic` int NOT NULL DEFAULT 0, MODIFY `la` int NOT NULL DEFAULT 0, MODIFY `lastmail` int NOT NULL DEFAULT 0;

-- PC-Level: NOT NULL mit Default 0
UPDATE `pcs` SET `cpu`='0' WHERE `cpu` IS NULL OR `cpu`='';
UPDATE `pcs` SET `ram`='0' WHERE `ram` IS NULL OR `ram`='';
UPDATE `pcs` SET `lan`='0' WHERE `lan` IS NULL OR `lan`='';
UPDATE `pcs` SET `mm`='0' WHERE `mm` IS NULL OR `mm`='';
UPDATE `pcs` SET `bb`='0' WHERE `bb` IS NULL OR `bb`='';
UPDATE `pcs` SET `ads`='0' WHERE `ads` IS NULL OR `ads`='';
UPDATE `pcs` SET `dialer`='0' WHERE `dialer` IS NULL OR `dialer`='';
UPDATE `pcs` SET `auctions`='0' WHERE `auctions` IS NULL OR `auctions`='';
UPDATE `pcs` SET `bankhack`='0' WHERE `bankhack` IS NULL OR `bankhack`='';
UPDATE `pcs` SET `fw`='0' WHERE `fw` IS NULL OR `fw`='';
UPDATE `pcs` SET `mk`='0' WHERE `mk` IS NULL OR `mk`='';
UPDATE `pcs` SET `av`='0' WHERE `av` IS NULL OR `av`='';
UPDATE `pcs` SET `ids`='0' WHERE `ids` IS NULL OR `ids`='';
UPDATE `pcs` SET `ips`='0' WHERE `ips` IS NULL OR `ips`='';
UPDATE `pcs` SET `rh`='0' WHERE `rh` IS NULL OR `rh`='';
UPDATE `pcs` SET `sdk`='0' WHERE `sdk` IS NULL OR `sdk`='';
UPDATE `pcs` SET `trojan`='0' WHERE `trojan` IS NULL OR `trojan`='';
UPDATE `pcs` SET `credits`='0' WHERE `credits` IS NULL OR `credits`='';
ALTER TABLE `pcs` MODIFY `cpu` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `ram` tinyint NOT NULL DEFAULT '0',
  MODIFY `lan` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `mm` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `bb` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `ads` char(1) NOT NULL DEFAULT '0',
  MODIFY `dialer` char(1) NOT NULL DEFAULT '0',
  MODIFY `auctions` char(1) NOT NULL DEFAULT '0',
  MODIFY `bankhack` char(1) NOT NULL DEFAULT '0',
  MODIFY `fw` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `mk` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `av` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `ids` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `ips` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `rh` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `sdk` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `trojan` varchar(4) NOT NULL DEFAULT '0',
  MODIFY `credits` int NOT NULL DEFAULT '0';

-- Passwort-Hashes von password_hash() sind länger als 32 Zeichen
ALTER TABLE `users` MODIFY `password` varchar(255) DEFAULT NULL;
ALTER TABLE `users` ADD COLUMN `lang` varchar(3) NOT NULL DEFAULT 'de';

-- News der Startseite (Administration -> News)
CREATE TABLE IF NOT EXISTS `news` (
  `id` mediumint unsigned NOT NULL AUTO_INCREMENT,
  `titel` varchar(60) NOT NULL,
  `news` varchar(250) NOT NULL,
  `Datum` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Neue Einstellungen
INSERT INTO `setting` (`name`, `value`) SELECT 're_install', 'true' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `setting` WHERE `name`='re_install');
INSERT INTO `setting` (`name`, `value`) SELECT 'lang', 'de' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `setting` WHERE `name`='lang');
