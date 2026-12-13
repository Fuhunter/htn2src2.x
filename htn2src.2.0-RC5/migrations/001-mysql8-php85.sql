-- HackTheNet: Migration einer bestehenden Datenbank auf MySQL 8 / PHP 8.5
-- Für jede Server-Datenbank (htn_server1, htn_server2, ...) einmal ausführen:
--   mysql htn_server1 < migrations/001-mysql8-php85.sql

SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';

ALTER TABLE `abooks` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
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
ALTER TABLE `sysmsgs` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `transfers` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `upgrades` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `users` ENGINE=InnoDB, CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

UPDATE `cboards` SET `time`='0' WHERE `time` IS NULL OR `time`='';
ALTER TABLE `cboards` MODIFY `time` int(11) NOT NULL default '0';
UPDATE `mails` SET `time`='0' WHERE `time` IS NULL OR `time`='';
ALTER TABLE `mails` MODIFY `time` int(11) NOT NULL default '0';
UPDATE `sysmsgs` SET `time`='0' WHERE `time` IS NULL OR `time`='';
ALTER TABLE `sysmsgs` MODIFY `time` int(11) NOT NULL default '0';
UPDATE `transfers` SET `time`='0' WHERE `time` IS NULL OR `time`='';
ALTER TABLE `transfers` MODIFY `time` int(11) NOT NULL default '0';
UPDATE `pcs` SET `lmupd`='0' WHERE `lmupd` IS NULL OR `lmupd`='';
ALTER TABLE `pcs` MODIFY `lmupd` int(11) NOT NULL default '0';
UPDATE `pcs` SET `la`='0' WHERE `la` IS NULL OR `la`='';
ALTER TABLE `pcs` MODIFY `la` int(11) NOT NULL default '0';
UPDATE `pcs` SET `dt`='0' WHERE `dt` IS NULL OR `dt`='';
ALTER TABLE `pcs` MODIFY `dt` int(11) NOT NULL default '0';
UPDATE `pcs` SET `lrh`='0' WHERE `lrh` IS NULL OR `lrh`='';
ALTER TABLE `pcs` MODIFY `lrh` int(11) NOT NULL default '0';
UPDATE `pcs` SET `blocked`='0' WHERE `blocked` IS NULL OR `blocked`='';
ALTER TABLE `pcs` MODIFY `blocked` int(11) NOT NULL default '0';
UPDATE `users` SET `liu`='0' WHERE `liu` IS NULL OR `liu`='';
ALTER TABLE `users` MODIFY `liu` int(11) NOT NULL default '0';
UPDATE `users` SET `lic`='0' WHERE `lic` IS NULL OR `lic`='';
ALTER TABLE `users` MODIFY `lic` int(11) NOT NULL default '0';
UPDATE `users` SET `la`='0' WHERE `la` IS NULL OR `la`='';
ALTER TABLE `users` MODIFY `la` int(11) NOT NULL default '0';
UPDATE `users` SET `lastmail`='0' WHERE `lastmail` IS NULL OR `lastmail`='';
ALTER TABLE `users` MODIFY `lastmail` int(11) NOT NULL default '0';

UPDATE `pcs` SET `cpu`='0' WHERE `cpu` IS NULL OR `cpu`='';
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
