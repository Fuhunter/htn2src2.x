-- HackTheNet 2.x: Migration einer bestehenden Datenbank auf MySQL 8 / PHP 8.5
-- Für jede Server-Datenbank (z.B. htn_server1) einmal ausführen:
--   mysql --default-character-set=utf8mb4 htn_server1 < migrations/001-mysql8-php85.sql
-- (Die Datei ist UTF-8; die alten latin1-Tabellen werden dabei nach utf8mb4 konvertiert.)
-- Vorher ein Backup anlegen (mysqldump)! Bestehende MD5-Passwörter bleiben gültig und
-- werden beim nächsten Login automatisch auf password_hash() umgestellt.
-- Die Captcha-Codes (verifyimgs) werden bei Bedarf automatisch erzeugt.

SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';

CREATE TABLE `abook_entrys` (
  `id` mediumint unsigned NOT NULL AUTO_INCREMENT,
  `user` smallint unsigned NOT NULL DEFAULT '0',
  `remote_user` smallint unsigned NOT NULL DEFAULT '0',
  `group` enum('1','2','3','4') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `abooks` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `attacks` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `attacks` ADD COLUMN `id` int NOT NULL AUTO_INCREMENT FIRST, ADD PRIMARY KEY (`id`);
ALTER TABLE `attacks` MODIFY `option` varchar(20) NOT NULL DEFAULT '';
ALTER TABLE `attacks` ADD COLUMN `payload` text AFTER `time`;
ALTER TABLE `attacks` ADD KEY `to_cluster` (`to_cluster`,`time`);
ALTER TABLE `attacks` ADD KEY `from_cluster` (`from_cluster`,`time`);

ALTER TABLE `cboards` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
UPDATE `cboards` SET `time`='0' WHERE `time` IS NULL OR `time`='' OR `time` NOT REGEXP '^-?[0-9]+$';
UPDATE `cboards` SET `time`='0' WHERE `time` IS NULL;
ALTER TABLE `cboards` MODIFY `time` int NOT NULL DEFAULT '0';

ALTER TABLE `cl_pacts` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `cl_reqs` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `clusters` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
UPDATE `clusters` SET `points`='0' WHERE `points` IS NULL;
ALTER TABLE `clusters` MODIFY `points` mediumint NOT NULL DEFAULT '0';
ALTER TABLE `clusters` MODIFY `box3` varchar(50) DEFAULT 'Alte Beiträge';
UPDATE `clusters` SET `srate_success_cnt`='0' WHERE `srate_success_cnt` IS NULL;
ALTER TABLE `clusters` MODIFY `srate_success_cnt` int NOT NULL DEFAULT '0';
UPDATE `clusters` SET `srate_noticed_cnt`='0' WHERE `srate_noticed_cnt` IS NULL;
ALTER TABLE `clusters` MODIFY `srate_noticed_cnt` int NOT NULL DEFAULT '0';
ALTER TABLE `clusters` ADD COLUMN `battle` varchar(255) NOT NULL DEFAULT '1' AFTER `srate_noticed_cnt`;

ALTER TABLE `da_participants` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `distr_attacks` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE `gewinnspiel` (
  `id` int NOT NULL AUTO_INCREMENT,
  `jackpot` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `zahl` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  UNIQUE KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `gewinnspiel` (`id`, `jackpot`, `zahl`) VALUES (1, '', '"noch keine Runde"');
INSERT INTO `gewinnspiel` (`id`, `jackpot`, `zahl`) VALUES (2, '20000', '');

CREATE TABLE `gewinnspiel_tipps` (
  `tipp` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `userid` int NOT NULL DEFAULT '0',
  `time` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `logins` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `logins` MODIFY `ip` varchar(128) NOT NULL DEFAULT '';
ALTER TABLE `logins` ADD COLUMN `user_agent` varchar(255) NOT NULL DEFAULT '' AFTER `time`;
ALTER TABLE `logins` ADD KEY `usr_id` (`usr_id`);

ALTER TABLE `logs` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `mails` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
UPDATE `mails` SET `time`='0' WHERE `time` IS NULL OR `time`='' OR `time` NOT REGEXP '^-?[0-9]+$';
UPDATE `mails` SET `time`='0' WHERE `time` IS NULL;
ALTER TABLE `mails` MODIFY `time` int NOT NULL DEFAULT '0';
ALTER TABLE `mails` ADD KEY `user` (`user`);

ALTER TABLE `pcs` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
UPDATE `pcs` SET `owner`='0' WHERE `owner` IS NULL;
ALTER TABLE `pcs` MODIFY `owner` smallint NOT NULL DEFAULT '0';
UPDATE `pcs` SET `owner_points`='0' WHERE `owner_points` IS NULL;
ALTER TABLE `pcs` MODIFY `owner_points` int NOT NULL DEFAULT '0';
UPDATE `pcs` SET `owner_cluster`='0' WHERE `owner_cluster` IS NULL;
ALTER TABLE `pcs` MODIFY `owner_cluster` smallint NOT NULL DEFAULT '0';
ALTER TABLE `pcs` MODIFY `cpu` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `ram`='0' WHERE `ram` IS NULL;
ALTER TABLE `pcs` MODIFY `ram` tinyint NOT NULL DEFAULT '0';
UPDATE `pcs` SET `lan`='0' WHERE `lan` IS NULL;
ALTER TABLE `pcs` MODIFY `lan` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `mm`='0' WHERE `mm` IS NULL;
ALTER TABLE `pcs` MODIFY `mm` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `bb`='0' WHERE `bb` IS NULL;
ALTER TABLE `pcs` MODIFY `bb` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `ads`='0' WHERE `ads` IS NULL;
ALTER TABLE `pcs` MODIFY `ads` char(1) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `dialer`='0' WHERE `dialer` IS NULL;
ALTER TABLE `pcs` MODIFY `dialer` char(1) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `auctions`='0' WHERE `auctions` IS NULL;
ALTER TABLE `pcs` MODIFY `auctions` char(1) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `bankhack`='0' WHERE `bankhack` IS NULL;
ALTER TABLE `pcs` MODIFY `bankhack` char(1) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `fw`='0' WHERE `fw` IS NULL;
ALTER TABLE `pcs` MODIFY `fw` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `mk`='0' WHERE `mk` IS NULL;
ALTER TABLE `pcs` MODIFY `mk` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `av`='0' WHERE `av` IS NULL;
ALTER TABLE `pcs` MODIFY `av` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `ids`='0' WHERE `ids` IS NULL;
ALTER TABLE `pcs` MODIFY `ids` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `ips`='0' WHERE `ips` IS NULL;
ALTER TABLE `pcs` MODIFY `ips` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `rh`='0' WHERE `rh` IS NULL;
ALTER TABLE `pcs` MODIFY `rh` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `sdk`='0' WHERE `sdk` IS NULL;
ALTER TABLE `pcs` MODIFY `sdk` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `trojan`='0' WHERE `trojan` IS NULL;
ALTER TABLE `pcs` MODIFY `trojan` varchar(4) NOT NULL DEFAULT '0';
UPDATE `pcs` SET `credits`='0' WHERE `credits` IS NULL;
ALTER TABLE `pcs` MODIFY `credits` int NOT NULL DEFAULT '0';
UPDATE `pcs` SET `lmupd`='0' WHERE `lmupd` IS NULL OR `lmupd`='' OR `lmupd` NOT REGEXP '^-?[0-9]+$';
UPDATE `pcs` SET `lmupd`='0' WHERE `lmupd` IS NULL;
ALTER TABLE `pcs` MODIFY `lmupd` int NOT NULL DEFAULT '0';
UPDATE `pcs` SET `points`='0' WHERE `points` IS NULL;
ALTER TABLE `pcs` MODIFY `points` mediumint unsigned NOT NULL DEFAULT '0';
UPDATE `pcs` SET `la`='0' WHERE `la` IS NULL OR `la`='' OR `la` NOT REGEXP '^-?[0-9]+$';
UPDATE `pcs` SET `la`='0' WHERE `la` IS NULL;
ALTER TABLE `pcs` MODIFY `la` int NOT NULL DEFAULT '0';
UPDATE `pcs` SET `di`='' WHERE `di` IS NULL;
ALTER TABLE `pcs` MODIFY `di` varchar(10) NOT NULL DEFAULT '';
UPDATE `pcs` SET `dt`='0' WHERE `dt` IS NULL OR `dt`='' OR `dt` NOT REGEXP '^-?[0-9]+$';
UPDATE `pcs` SET `dt`='0' WHERE `dt` IS NULL;
ALTER TABLE `pcs` MODIFY `dt` int NOT NULL DEFAULT '0';
UPDATE `pcs` SET `lrh`='0' WHERE `lrh` IS NULL OR `lrh`='' OR `lrh` NOT REGEXP '^-?[0-9]+$';
UPDATE `pcs` SET `lrh`='0' WHERE `lrh` IS NULL;
ALTER TABLE `pcs` MODIFY `lrh` int NOT NULL DEFAULT '0';
UPDATE `pcs` SET `blocked`='0' WHERE `blocked` IS NULL OR `blocked`='' OR `blocked` NOT REGEXP '^-?[0-9]+$';
UPDATE `pcs` SET `blocked`='0' WHERE `blocked` IS NULL;
ALTER TABLE `pcs` MODIFY `blocked` int NOT NULL DEFAULT '0';
ALTER TABLE `pcs` ADD COLUMN `upgrcode` varchar(32) NOT NULL DEFAULT '' AFTER `blocked`;
ALTER TABLE `pcs` ADD KEY `ip` (`ip`);
ALTER TABLE `pcs` ADD KEY `owner` (`owner`);

ALTER TABLE `rank_clusters` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `rank_users` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `sysmsgs` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
UPDATE `sysmsgs` SET `time`='0' WHERE `time` IS NULL OR `time`='' OR `time` NOT REGEXP '^-?[0-9]+$';
UPDATE `sysmsgs` SET `time`='0' WHERE `time` IS NULL;
ALTER TABLE `sysmsgs` MODIFY `time` int NOT NULL DEFAULT '0';

CREATE TABLE `system` (
  `runde` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `system` (`runde`, `version`) VALUES ('1', '2.x');

ALTER TABLE `transfers` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
UPDATE `transfers` SET `time`='0' WHERE `time` IS NULL OR `time`='' OR `time` NOT REGEXP '^-?[0-9]+$';
UPDATE `transfers` SET `time`='0' WHERE `time` IS NULL;
ALTER TABLE `transfers` MODIFY `time` int NOT NULL DEFAULT '0';

ALTER TABLE `upgrades` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `upgrades` ADD COLUMN `uniqueid` varchar(32) NOT NULL DEFAULT '' AFTER `item`;
ALTER TABLE `upgrades` ADD KEY `pc` (`pc`);
ALTER TABLE `upgrades` ADD KEY `uniqueid` (`uniqueid`);

ALTER TABLE `users` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
UPDATE `users` SET `password`='' WHERE `password` IS NULL;
ALTER TABLE `users` MODIFY `password` varchar(255) NOT NULL DEFAULT '';
UPDATE `users` SET `stat`='1' WHERE `stat` IS NULL;
ALTER TABLE `users` MODIFY `stat` smallint NOT NULL DEFAULT '1';
UPDATE `users` SET `liu`='0' WHERE `liu` IS NULL OR `liu`='' OR `liu` NOT REGEXP '^-?[0-9]+$';
UPDATE `users` SET `liu`='0' WHERE `liu` IS NULL;
ALTER TABLE `users` MODIFY `liu` int NOT NULL DEFAULT '0';
UPDATE `users` SET `lic`='0' WHERE `lic` IS NULL OR `lic`='' OR `lic` NOT REGEXP '^-?[0-9]+$';
UPDATE `users` SET `lic`='0' WHERE `lic` IS NULL;
ALTER TABLE `users` MODIFY `lic` int NOT NULL DEFAULT '0';
UPDATE `users` SET `clusterstat`='0' WHERE `clusterstat` IS NULL;
ALTER TABLE `users` MODIFY `clusterstat` smallint NOT NULL DEFAULT '0';
UPDATE `users` SET `la`='0' WHERE `la` IS NULL OR `la`='' OR `la` NOT REGEXP '^-?[0-9]+$';
UPDATE `users` SET `la`='0' WHERE `la` IS NULL;
ALTER TABLE `users` MODIFY `la` int NOT NULL DEFAULT '0';
UPDATE `users` SET `newmail`='0' WHERE `newmail` IS NULL;
ALTER TABLE `users` MODIFY `newmail` varchar(10) NOT NULL DEFAULT '0';
UPDATE `users` SET `lastmail`='0' WHERE `lastmail` IS NULL OR `lastmail`='' OR `lastmail` NOT REGEXP '^-?[0-9]+$';
UPDATE `users` SET `lastmail`='0' WHERE `lastmail` IS NULL;
ALTER TABLE `users` MODIFY `lastmail` int NOT NULL DEFAULT '0';
UPDATE `users` SET `points`='0' WHERE `points` IS NULL;
ALTER TABLE `users` MODIFY `points` int NOT NULL DEFAULT '0';
UPDATE `users` SET `cluster`='0' WHERE `cluster` IS NULL;
ALTER TABLE `users` MODIFY `cluster` int NOT NULL DEFAULT '0';
UPDATE `users` SET `cm`='' WHERE `cm` IS NULL;
ALTER TABLE `users` MODIFY `cm` varchar(6) NOT NULL DEFAULT '';
UPDATE `users` SET `sid`='' WHERE `sid` IS NULL;
ALTER TABLE `users` MODIFY `sid` varchar(64) NOT NULL DEFAULT '';
UPDATE `users` SET `sid_ip`='' WHERE `sid_ip` IS NULL;
ALTER TABLE `users` MODIFY `sid_ip` varchar(128) NOT NULL DEFAULT '';
ALTER TABLE `users` ADD COLUMN `sid_pc` smallint NOT NULL DEFAULT '0' AFTER `sid_ip`;
ALTER TABLE `users` ADD COLUMN `sid_lastcall` int NOT NULL DEFAULT '0' AFTER `sid_pc`;
ALTER TABLE `users` ADD COLUMN `locked_till` int NOT NULL DEFAULT '0' AFTER `locked`;
ALTER TABLE `users` ADD COLUMN `locked_by` varchar(255) NOT NULL DEFAULT '' AFTER `locked_till`;
ALTER TABLE `users` ADD COLUMN `locked_reason` varchar(255) NOT NULL DEFAULT '' AFTER `locked_by`;
ALTER TABLE `users` MODIFY `stylesheet` enum('anti-ie','crystal','crystal-old','standard','konsole','modern','modern-ie') NOT NULL DEFAULT 'crystal';
UPDATE `users` SET `rank`='0' WHERE `rank` IS NULL;
ALTER TABLE `users` MODIFY `rank` smallint NOT NULL DEFAULT '0';
ALTER TABLE `users` ADD COLUMN `pcview_sorttype` enum('','name ASC','points ASC','country ASC','lrh ASC') NOT NULL DEFAULT '' AFTER `pcview_ext`;
ALTER TABLE `users` ADD COLUMN `calcrank` enum('yes','no') NOT NULL DEFAULT 'yes' AFTER `pcview_sorttype`;
ALTER TABLE `users` ADD COLUMN `last_verified` int NOT NULL DEFAULT '0' AFTER `calcrank`;
ALTER TABLE `users` ADD COLUMN `verifyimg` smallint NOT NULL DEFAULT '0' AFTER `last_verified`;
ALTER TABLE `users` ADD COLUMN `extacc_id` varchar(255) NOT NULL DEFAULT '' AFTER `verifyimg`;
ALTER TABLE `users` ADD COLUMN `notiz` text AFTER `extacc_id`;
ALTER TABLE `users` ADD COLUMN `pcsort` varchar(100) DEFAULT NULL AFTER `notiz`;
ALTER TABLE `users` ADD COLUMN `dropmenu` enum('1','2') NOT NULL DEFAULT '2' AFTER `pcsort`;
-- Schlägt fehl, falls doppelte Werte existieren: diese vorher bereinigen
ALTER TABLE `users` ADD UNIQUE KEY `name` (`name`);
ALTER TABLE `users` ADD KEY `sid` (`sid`);

CREATE TABLE `verifyimgs` (
  `id` smallint NOT NULL DEFAULT '0',
  `chars` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

