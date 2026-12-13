-- HackTheNet 2.x - Datenbankschema für MySQL 8 (InnoDB, utf8mb4)
--
-- Das Schema entspricht dem, was der Quelltext dieser Version erwartet
-- (Tabellen aus admin/newround.php plus Session-, Sperr- und
-- Captcha-Spalten). Zeitstempel und Item-Level sind Zahlenspalten mit
-- Default 0, weil PHP 8 mit '' nicht mehr rechnen kann.
--
-- Einspielen in eine leere Datenbank:
--   mysql -e "CREATE DATABASE htn_server1 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
--   mysql htn_server1 < DATABASE.DUMP.SQL
--
-- Die Test-Accounts Administrator, Administrator2 und TestUser haben ein
-- LEERES Passwort. Vor dem öffentlichen Betrieb unbedingt ändern!

SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';
SET NAMES utf8mb4;

CREATE TABLE `abooks` (
  `user` smallint(6) default NULL,
  `set1` text NOT NULL,
  `set2` text NOT NULL,
  `set3` text NOT NULL,
  `set4` text NOT NULL,
  UNIQUE KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `abook_entrys` (
  `id` mediumint(8) unsigned NOT NULL auto_increment,
  `user` smallint(5) unsigned NOT NULL default '0',
  `remote_user` smallint(5) unsigned NOT NULL default '0',
  `group` enum('1','2','3','4') NOT NULL default '1',
  PRIMARY KEY  (`id`),
  KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attacks` (
  `id` int(11) NOT NULL auto_increment,
  `from_pc` smallint(6) default '0',
  `from_usr` smallint(6) default '0',
  `from_cluster` int(11) default '0',
  `to_pc` smallint(6) default '0',
  `to_usr` smallint(6) default '0',
  `to_cluster` int(11) default '0',
  `type` enum('block','hijack','scan','smash','trojan') NOT NULL default 'block',
  `option` varchar(20) NOT NULL default '',
  `success` tinyint(1) default '0',
  `noticed` tinyint(1) default '0',
  `time` int(11) NOT NULL default '0',
  `payload` text,
  PRIMARY KEY (`id`),
  KEY `to_cluster` (`to_cluster`,`time`),
  KEY `from_cluster` (`from_cluster`,`time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cboards` (
  `cluster` smallint(6) default NULL,
  `thread` int(9) NOT NULL auto_increment,
  `relative` int(9) default NULL,
  `user` smallint(6) default NULL,
  `user_name` tinytext,
  `user_cstat` smallint(6) default NULL,
  `time` int(11) NOT NULL default '0',
  `subject` tinytext,
  `content` text,
  `box` tinyint(4) default NULL,
  PRIMARY KEY  (`thread`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cl_pacts` (
  `cluster` smallint(6) default NULL,
  `convent` tinyint(4) default NULL,
  `partner` smallint(6) default NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cl_reqs` (
  `user` smallint(6) default NULL,
  `cluster` smallint(6) default NULL,
  `comment` text,
  `dealed` char(3) default 'no'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `clusters` (
  `id` int(6) NOT NULL auto_increment,
  `name` varchar(50) default NULL,
  `code` varchar(16) default NULL,
  `events` text,
  `tax` int(11) NOT NULL default '1',
  `money` bigint(20) NOT NULL default '0',
  `infotext` text,
  `points` mediumint(9) NOT NULL default '0',
  `logofile` tinytext,
  `homepage` tinytext,
  `box1` varchar(50) default 'Wichtig',
  `box2` varchar(50) default 'Allgemein',
  `box3` varchar(50) default 'Alte Beiträge',
  `acceptnew` char(3) default 'yes',
  `rank` smallint(6) default '0',
  `notice` text,
  `srate_total_cnt` int(11) NOT NULL default '0',
  `srate_success_cnt` int(11) NOT NULL default '0',
  `srate_noticed_cnt` int(11) NOT NULL default '0',
  `battle` varchar(255) NOT NULL default '1',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `da_participants` (
  `relative` int(11) NOT NULL default '0',
  `pc` smallint(6) NOT NULL default '0',
  `ip` varchar(7) NOT NULL default '',
  `owner` smallint(6) NOT NULL default '0',
  `owner_name` varchar(40) NOT NULL default ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `distr_attacks` (
  `id` smallint(6) NOT NULL auto_increment,
  `cluster` smallint(6) default NULL,
  `initiator_pc` smallint(6) default NULL,
  `initiator_usr` smallint(6) default NULL,
  `target` smallint(6) default NULL,
  `item` enum('av','cpu','fw') NOT NULL default 'av',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `gewinnspiel` (
  `id` int(11) NOT NULL auto_increment,
  `jackpot` varchar(255) NOT NULL default '',
  `zahl` varchar(255) NOT NULL default '',
  UNIQUE KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `gewinnspiel_tipps` (
  `tipp` varchar(255) NOT NULL default '',
  `userid` int(11) NOT NULL default '0',
  `time` varchar(255) NOT NULL default ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `logins` (
  `id` bigint(20) NOT NULL auto_increment,
  `ip` varchar(128) NOT NULL default '',
  `usr_id` smallint(6) NOT NULL default '0',
  `time` int(11) NOT NULL default '0',
  `user_agent` varchar(255) NOT NULL default '',
  PRIMARY KEY  (`id`),
  KEY `usr_id` (`usr_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `logs` (
  `id` bigint(20) NOT NULL auto_increment,
  `type` enum('other','worm_clmoney','worm_blockpc','worm_pcsendmoney','delcluster','deluser','lockuser','badlogin','chclinfo') NOT NULL default 'other',
  `usr_id` smallint(6) NOT NULL default '0',
  `payload` tinytext NOT NULL,
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `mails` (
  `mail` bigint(20) NOT NULL auto_increment,
  `user` smallint(6) default NULL,
  `user2` smallint(6) default NULL,
  `user2_name` tinytext NOT NULL,
  `time` int(11) NOT NULL default '0',
  `subject` tinytext,
  `text` text,
  `box` char(3) default NULL,
  `xread` char(3) default NULL,
  PRIMARY KEY  (`mail`),
  KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pcs` (
  `id` smallint(6) NOT NULL auto_increment,
  `name` tinytext,
  `ip` varchar(7) default NULL,
  `owner` smallint(6) NOT NULL default '0',
  `owner_name` tinytext,
  `owner_points` int(11) NOT NULL default '0',
  `owner_cluster` smallint(6) NOT NULL default '0',
  `owner_cluster_code` tinytext,
  `cpu` varchar(4) NOT NULL default '0',
  `ram` tinyint(4) NOT NULL default '0',
  `lan` varchar(4) NOT NULL default '0',
  `mm` varchar(4) NOT NULL default '0',
  `bb` varchar(4) NOT NULL default '0',
  `ads` char(1) NOT NULL default '0',
  `dialer` char(1) NOT NULL default '0',
  `auctions` char(1) NOT NULL default '0',
  `bankhack` char(1) NOT NULL default '0',
  `fw` varchar(4) NOT NULL default '0',
  `mk` varchar(4) NOT NULL default '0',
  `av` varchar(4) NOT NULL default '0',
  `ids` varchar(4) NOT NULL default '0',
  `ips` varchar(4) NOT NULL default '0',
  `rh` varchar(4) NOT NULL default '0',
  `sdk` varchar(4) NOT NULL default '0',
  `trojan` varchar(4) NOT NULL default '0',
  `credits` int(11) NOT NULL default '0',
  `lmupd` int(11) NOT NULL default '0',
  `country` enum('afghanistan','antarktis','antigua','argentinien','australien','austria','brasilien','china','deutschland','egypt','england','finnland','frankreich','griechenland','groenland','indien','irak','iran','irland','island','italien','japan','kanada','kuba','lybien','madagaskar','mexico','monaco','namibia','neuseeland','nordkorea','pakistan','peru','portugal','quatar','russland','saudi-arabien','schweden','schweiz','sierraleone','spanien','suedafrika','thailand','tuerkei','usa','vanuatu','vietnam','marlboro','atlantis','myth') NOT NULL default 'myth',
  `points` mediumint(8) unsigned NOT NULL default '0',
  `la` int(11) NOT NULL default '0',
  `buildstat` tinytext,
  `di` varchar(10) NOT NULL default '',
  `dt` int(11) NOT NULL default '0',
  `lrh` int(11) NOT NULL default '0',
  `blocked` int(11) NOT NULL default '0',
  `upgrcode` varchar(32) NOT NULL default '',
  PRIMARY KEY  (`id`),
  KEY `ip` (`ip`),
  KEY `owner` (`owner`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rank_clusters` (
  `platz` smallint(6) NOT NULL auto_increment,
  `cluster` smallint(6) default '0',
  `members` tinyint(4) default '0',
  `points` int(11) default '0',
  `av_points` float default '0',
  `pcs` mediumint(9) default '0',
  `av_pcs` float default '0',
  `success_rate` float default '0',
  PRIMARY KEY  (`platz`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rank_users` (
  `platz` smallint(6) NOT NULL auto_increment,
  `id` smallint(6) default NULL,
  `name` varchar(50) default NULL,
  `points` int(11) default '0',
  `cluster` smallint(6) default NULL,
  PRIMARY KEY  (`platz`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sysmsgs` (
  `msg` int(11) NOT NULL auto_increment,
  `user` smallint(6) default NULL,
  `time` int(11) NOT NULL default '0',
  `text` text,
  `xread` char(3) default NULL,
  PRIMARY KEY  (`msg`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `system` (
  `runde` varchar(255) default NULL,
  `version` varchar(255) default NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transfers` (
  `from_id` smallint(6) default '0',
  `from_type` enum('cluster','user') NOT NULL default 'cluster',
  `from_usr` smallint(6) default NULL,
  `to_id` smallint(6) default '0',
  `to_type` enum('cluster','user') NOT NULL default 'cluster',
  `to_usr` smallint(6) default NULL,
  `credits` bigint(11) default '0',
  `time` int(11) NOT NULL default '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `upgrades` (
  `id` bigint(20) NOT NULL auto_increment,
  `pc` smallint(6) NOT NULL default '0',
  `start` int(11) NOT NULL default '0',
  `end` int(11) NOT NULL default '0',
  `item` varchar(10) NOT NULL default '',
  `uniqueid` varchar(32) NOT NULL default '',
  PRIMARY KEY  (`id`),
  KEY `pc` (`pc`),
  KEY `uniqueid` (`uniqueid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` smallint(6) NOT NULL auto_increment,
  `name` varchar(40) default NULL,
  `email` varchar(50) default NULL,
  `password` varchar(255) NOT NULL default '',
  `pcs` text,
  `gender` enum('m','w','x') NOT NULL default 'x',
  `birthday` varchar(10) default '0.0.0',
  `stat` smallint(6) NOT NULL default '1',
  `liu` int(11) NOT NULL default '0',
  `lic` int(11) NOT NULL default '0',
  `clusterstat` smallint(6) NOT NULL default '0',
  `homepage` tinytext,
  `infotext` text,
  `wohnort` tinytext,
  `la` int(11) NOT NULL default '0',
  `ads` enum('no','yes') NOT NULL default 'yes',
  `bigacc` enum('no','yes') NOT NULL default 'no',
  `usessl` enum('no','yes') NOT NULL default 'no',
  `enable_usrimg` enum('yes','no') NOT NULL default 'no',
  `usrimg_fmt` enum('points','ranking','points ranking','cluster points','cluster ranking','cluster points ranking') NOT NULL default 'cluster points ranking',
  `noipcheck` enum('no','yes') NOT NULL default 'no',
  `newmail` varchar(10) NOT NULL default '0',
  `lastmail` int(11) NOT NULL default '0',
  `points` int(11) NOT NULL default '0',
  `sig_mails` tinytext,
  `sig_board` tinytext,
  `cluster` int(6) NOT NULL default '0',
  `cm` varchar(6) NOT NULL default '',
  `login_time` int(11) NOT NULL default '0',
  `sid` varchar(64) NOT NULL default '',
  `sid_ip` varchar(128) NOT NULL default '',
  `sid_key` varchar(64) NOT NULL default '',
  `sid_pc` smallint(6) NOT NULL default '0',
  `sid_lastcall` int(11) NOT NULL default '0',
  `locked` enum('no','yes') NOT NULL default 'no',
  `locked_till` int(11) NOT NULL default '0',
  `locked_by` varchar(255) NOT NULL default '',
  `locked_reason` varchar(255) NOT NULL default '',
  `stylesheet` enum('anti-ie','crystal','crystal-old','standard','konsole','modern','modern-ie') NOT NULL default 'crystal',
  `inbox_full` tinytext,
  `avatar` tinytext,
  `rank` smallint(6) NOT NULL default '0',
  `da_avail` enum('no','yes') NOT NULL default 'no',
  `acode` varchar(16) default NULL,
  `tcode` varchar(16) default NULL,
  `pcview_ext` enum('yes','no') NOT NULL default 'yes',
  `pcview_sorttype` enum('','name ASC','points ASC','country ASC','lrh ASC') NOT NULL default '',
  `calcrank` enum('yes','no') NOT NULL default 'yes',
  `last_verified` int(11) NOT NULL default '0',
  `verifyimg` smallint(6) NOT NULL default '0',
  `extacc_id` varchar(255) NOT NULL default '',
  `notiz` text,
  `pcsort` varchar(100) default NULL,
  `dropmenu` enum('1','2') NOT NULL default '2',
  PRIMARY KEY  (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `sid` (`sid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `verifyimgs` (
  `id` smallint(6) NOT NULL default '0',
  `chars` char(3) NOT NULL default '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Startdaten
-- --------------------------------------------------------

INSERT INTO `system` (`runde`, `version`) VALUES ('1', '2.x');

INSERT INTO `gewinnspiel` (`id`, `jackpot`, `zahl`) VALUES (1, '', '"noch keine Runde"');
INSERT INTO `gewinnspiel` (`id`, `jackpot`, `zahl`) VALUES (2, '20000', '');

INSERT INTO `clusters` (`id`, `name`, `code`, `events`, `tax`, `money`, `infotext`, `points`, `box1`, `box2`, `box3`, `acceptnew`, `rank`) VALUES
  (1, 'TestCluster', '=HTNTC=', ' 00:11 Der Cluster wird durch TestUser gegr&uuml;ndet!', 1, 1, NULL, 30, 'Wichtig', 'Allgemein', 'Alte Beiträge', 'yes', 1),
  (2, 'Administratoren', '::root::', '24.08. um 00:13 [usr=2]Administrator2[/usr] erh&auml;lt durch [usr=1]Administrator[/usr] den Status LiteAdmin.\n24.08. um 00:13 [usr=2]Administrator2[/usr] tritt dem Cluster bei.\n 00:12 Der Cluster wird durch Administrator gegr&uuml;ndet!', 1, 2, NULL, 13036, 'Wichtig', 'Allgemein', 'Alte Beiträge', 'yes', 0);

INSERT INTO `pcs` (`id`, `name`, `ip`, `owner`, `owner_name`, `owner_points`, `owner_cluster`, `owner_cluster_code`, `cpu`, `ram`, `lan`, `mm`, `bb`, `ads`, `dialer`, `auctions`, `bankhack`, `fw`, `mk`, `av`, `ids`, `ips`, `rh`, `sdk`, `trojan`, `credits`, `lmupd`, `country`, `points`) VALUES
  (1, 'NoName', '102.1', 1, 'Administrator', 0, 0, '', '21', 9, '10', '10', '10', '9', '9', '9', '9', '20', '10', '10', '20', '10', '10', '5', '5', 2000000000, 2000000000, 'usa', 6518),
  (2, 'NoName', '47.1', 2, 'Administrator2', 0, 0, '', '21', 9, '10', '10', '10', '9', '9', '9', '9', '20', '10', '10', '20', '10', '10', '5', '5', 2000000000, 2000000000, 'deutschland', 6518),
  (3, 'NoName', '80.1', 3, 'TestUser', 0, 0, '', '1', 2, '1', '1', '1', '1', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', 6716, 1094132685, 'russland', 30);

INSERT INTO `rank_clusters` (`platz`, `cluster`, `members`, `points`, `av_points`, `pcs`, `av_pcs`, `success_rate`) VALUES (1, 1, 1, 30, 30, 1, 1, 0);
INSERT INTO `rank_users` (`platz`, `id`, `name`, `points`, `cluster`) VALUES (1, 3, 'TestUser', 30, 1);

-- Passwort-Hash d41d8cd9... = MD5 des leeren Passworts (wird beim ersten Login auf password_hash() umgestellt)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `pcs`, `stat`, `liu`, `lic`, `clusterstat`, `bigacc`, `points`, `cluster`, `cm`, `login_time`, `sid_ip`, `rank`, `da_avail`, `pcview_ext`) VALUES
  (1, 'Administrator', 'admin@local.host', 'd41d8cd98f00b204e9800998ecf8427e', '1', 1000, 1093129845, 1093129845, 1000, 'yes', 6518, 2, '02.09.', 1094132687, '127.0.0.1', 0, 'yes', 'no'),
  (2, 'Administrator2', 'admin2@local.host', 'd41d8cd98f00b204e9800998ecf8427e', '2', 1, 1093173165, 1093299187, 900, 'yes', 6518, 2, '', 1093299179, '127.0.0.1', 0, 'no', 'yes'),
  (3, 'TestUser', 'test@local.host', 'd41d8cd98f00b204e9800998ecf8427e', '3', 1, 1093173180, 1093173180, 1000, 'yes', 30, 1, '24.08.', 1093299090, '127.0.0.1', 1, 'no', 'yes');
