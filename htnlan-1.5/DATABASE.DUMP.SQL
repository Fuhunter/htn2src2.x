-- HTN.LAN 1.5 - Datenbankschema für MySQL 8
-- Wird von install.php eingespielt (und im Docker-Setup beim ersten Start).
-- Bestehende Datenbanken: migrations/001-mysql8-php85.sql

SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';
SET NAMES utf8mb4;

DROP TABLE IF EXISTS `abooks`;
DROP TABLE IF EXISTS `attacks`;
DROP TABLE IF EXISTS `blacklist`;
DROP TABLE IF EXISTS `bugtracker`;
DROP TABLE IF EXISTS `bugtracker_comments`;
DROP TABLE IF EXISTS `cboards`;
DROP TABLE IF EXISTS `changelog`;
DROP TABLE IF EXISTS `cl_pacts`;
DROP TABLE IF EXISTS `cl_reqs`;
DROP TABLE IF EXISTS `clusters`;
DROP TABLE IF EXISTS `da_participants`;
DROP TABLE IF EXISTS `distr_attacks`;
DROP TABLE IF EXISTS `hof`;
DROP TABLE IF EXISTS `logins`;
DROP TABLE IF EXISTS `logs`;
DROP TABLE IF EXISTS `mails`;
DROP TABLE IF EXISTS `msg_ignore`;
DROP TABLE IF EXISTS `news`;
DROP TABLE IF EXISTS `news_comment`;
DROP TABLE IF EXISTS `pcs`;
DROP TABLE IF EXISTS `rank_clusters`;
DROP TABLE IF EXISTS `rank_users`;
DROP TABLE IF EXISTS `sysmsgs`;
DROP TABLE IF EXISTS `todo`;
DROP TABLE IF EXISTS `transfers`;
DROP TABLE IF EXISTS `upgrades`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `verify_imgs`;
DROP TABLE IF EXISTS `win`;

CREATE TABLE `abooks` (
  `user` smallint(6) default NULL,
  `set1` text NOT NULL,
  `set2` text NOT NULL,
  `set3` text NOT NULL,
  `set4` text NOT NULL,
  UNIQUE KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attacks` (
  `from_pc` smallint(6) default '0',
  `from_usr` smallint(6) default '0',
  `from_cluster` int(11) default '0',
  `to_pc` smallint(6) default '0',
  `to_usr` smallint(6) default '0',
  `to_cluster` int(11) default '0',
  `type` enum('block','hijack','scan','smash','trojan') NOT NULL default 'block',
  `option` enum('cpu','deactivate','defacement','firewall','sdk','transfer','send anna') NOT NULL default 'cpu',
  `success` tinyint(1) default '0',
  `noticed` tinyint(1) default '0',
  `time` int(11) NOT NULL default '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blacklist` (
  `id` int(10) NOT NULL auto_increment,
  `name` varchar(50) default NULL,
  `email` varchar(50) default NULL,
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bugtracker` (
  `id` int(10) NOT NULL auto_increment,
  `name` varchar(50) NOT NULL default '',
  `admin` varchar(50) NOT NULL default '',
  `date` int(20) NOT NULL default '0',
  `text` text,
  `type` varchar(30) NOT NULL default '',
  `titel` varchar(50) NOT NULL default '',
  `status` varchar(40) NOT NULL default '',
  `type_number` int(1) NOT NULL default '0',
  `status_number` int(1) NOT NULL default '0',
  `n` int(10) default '0',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bugtracker_comments` (
  `id` int(10) NOT NULL auto_increment,
  `name` varchar(40) NOT NULL default '',
  `text` tinytext NOT NULL,
  `parentid` int(10) NOT NULL default '0',
  `date` int(30) NOT NULL default '0',
  PRIMARY KEY  (`id`)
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
  `closed` enum('yes','no') default 'no',
  PRIMARY KEY  (`thread`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `changelog` (
  `id` int(10) NOT NULL auto_increment,
  `time` int(10) NOT NULL default '0',
  `text` text NOT NULL,
  PRIMARY KEY  (`id`)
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
  `points` mediumint(9) default NULL,
  `logofile` tinytext,
  `homepage` tinytext,
  `box1` varchar(50) default 'Wichtig',
  `box2` varchar(50) default 'Allgemein',
  `box3` varchar(50) default 'Alte Beiträge',
  `acceptnew` char(3) default 'yes',
  `rank` smallint(6) default '0',
  `notice` text,
  `srate_total_cnt` int(11) NOT NULL default '0',
  `srate_success_cnt` int(11) default '0',
  `srate_noticed_cnt` int(11) default '0',
  `box4` varchar(50) default 'Only Admins',
  `boardurl` varchar(50) default NULL,
  `ircchannel` varchar(50) default NULL,
  `ircnetwork` varchar(50) default NULL,
  `externb` varchar(50) default 'nein',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `da_participants` (
  `relative` int(11) NOT NULL default '0',
  `pc` smallint(6) NOT NULL default '0',
  `ip` varchar(7) NOT NULL default '',
  `owner` smallint(6) NOT NULL default '0',
  `owner_name` varchar(40) NOT NULL default '',
  KEY `relative` (`relative`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `distr_attacks` (
  `id` bigint(100) NOT NULL auto_increment,
  `cluster` smallint(6) default NULL,
  `initiator_pc` smallint(6) default NULL,
  `initiator_usr` smallint(6) default NULL,
  `target` smallint(6) default NULL,
  `item` enum('av','cpu','fw') NOT NULL default 'av',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hof` (
  `id` int(11) NOT NULL auto_increment,
  `user` varchar(25) NOT NULL default '',
  `cluster` varchar(25) NOT NULL default '',
  `why` text NOT NULL,
  `round` char(3) NOT NULL default '',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `logins` (
  `id` bigint(20) NOT NULL auto_increment,
  `ip` tinytext NOT NULL,
  `usr_id` smallint(6) NOT NULL default '0',
  `time` int(11) NOT NULL default '0',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `logs` (
  `id` bigint(20) NOT NULL auto_increment,
  `type` enum('other','worm_clmoney','worm_blockpc','worm_pcsendmoney','worm_destroypc','delcluster','deluser','lockuser','badlogin','chclinfo') NOT NULL default 'other',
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
  PRIMARY KEY  (`mail`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `msg_ignore` (
  `id` bigint(20) NOT NULL auto_increment,
  `user` smallint(6) default NULL,
  `user2` smallint(6) default NULL,
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `news` (
  `id` int(10) NOT NULL auto_increment,
  `time` int(14) NOT NULL default '0',
  `autor` varchar(40) NOT NULL default '',
  `autor_id` smallint(40) NOT NULL default '0',
  `title` varchar(40) NOT NULL default '',
  `kategorie` varchar(40) NOT NULL default 'HTN.Lan',
  `url1` varchar(40) NOT NULL default '',
  `link1` varchar(40) NOT NULL default '',
  `url2` varchar(40) NOT NULL default '',
  `link2` varchar(40) NOT NULL default '',
  `url3` varchar(40) NOT NULL default '',
  `link3` varchar(40) NOT NULL default '',
  `text` text NOT NULL,
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `news_comment` (
  `id` int(10) NOT NULL auto_increment,
  `news_id` smallint(6) NOT NULL default '0',
  `autor` varchar(40) NOT NULL default '',
  `autor_id` int(11) NOT NULL default '0',
  `ip` varchar(30) NOT NULL default '',
  `time` int(10) NOT NULL default '0',
  `text` text NOT NULL,
  `titel` varchar(40) NOT NULL default '',
  PRIMARY KEY  (`id`)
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
  `country` enum('afghanistan','antarktis','antigua','argentinien','australien','austria','brasilien','china','deutschland','egypt','england','finnland','frankreich','griechenland','groenland','indien','irak','iran','irland','island','italien','japan','kanada','kuba','lybien','madagaskar','mexico','monaco','namibia','neuseeland','nordkorea','pakistan','peru','portugal','quatar','russland','saudi-arabien','schweden','schweiz','sierraleone','spanien','suedafrika','thailand','tuerkei','usa','vanuatu','vietnam','marlboro','atlantis','myth','quest') NOT NULL default 'myth',
  `points` smallint(6) NOT NULL default '0',
  `la` int(11) NOT NULL default '0',
  `buildstat` tinytext,
  `di` varchar(10) default NULL,
  `dt` int(11) NOT NULL default '0',
  `lrh` int(11) NOT NULL default '0',
  `blocked` int(11) NOT NULL default '0',
  `upgrcode` varchar(32) NOT NULL default '',
  PRIMARY KEY  (`id`)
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

CREATE TABLE `todo` (
  `id` int(10) NOT NULL auto_increment,
  `time` int(10) NOT NULL default '0',
  `text` text NOT NULL,
  PRIMARY KEY  (`id`)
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
  UNIQUE KEY `uniqueid` (`uniqueid`),
  KEY `pc` (`pc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` smallint(6) NOT NULL auto_increment,
  `name` varchar(40) default NULL,
  `email` varchar(50) default NULL,
  `password` varchar(255) default NULL,
  `pcs` text,
  `gender` enum('m','w','x') NOT NULL default 'x',
  `birthday` varchar(10) default '0.0.0',
  `stat` smallint(6) default '1',
  `liu` int(11) NOT NULL default '0',
  `lic` int(11) NOT NULL default '0',
  `clusterstat` smallint(6) default NULL,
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
  `newmail` tinyint(4) default '0',
  `lastmail` int(11) NOT NULL default '0',
  `points` mediumint(9) default '0',
  `sig_mails` tinytext,
  `sig_board` tinytext,
  `cluster` int(6) default NULL,
  `cm` varchar(6) default NULL,
  `login_time` int(11) NOT NULL default '0',
  `sid` tinytext,
  `sid_ip` tinytext,
  `locked` varchar(100) default NULL,
  `stylesheet` enum('anti-ie','crystal','standard','konsole','modern','modern-ie','blackcs','darkblue') NOT NULL default 'crystal',
  `inbox_full` tinytext,
  `avatar` tinytext,
  `rank` smallint(6) default '0',
  `da_avail` enum('no','yes') NOT NULL default 'no',
  `acode` varchar(16) default NULL,
  `tcode` varchar(16) default NULL,
  `pcview_ext` enum('yes','no') NOT NULL default 'yes',
  `notiz` text,
  `pcsort` varchar(100) default NULL,
  `verwarnung` int(1) default '0',
  `sid_pc` smallint(6) NOT NULL default '0',
  `lca` int(20) default '0',
  `clustertitle` varchar(50) default NULL,
  `danotice` enum('yes','no') default 'yes',
  `lopc` varchar(10) default '0',
  `user_agent` text,
  `send_sysmsg` enum('no','yes') default 'no',
  `pwreset_hash` char(64) default NULL,
  `pwreset_time` int(11) NOT NULL default '0',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `verify_imgs` (
  `id` smallint(6) NOT NULL auto_increment,
  `key` varchar(7) NOT NULL default '',
  `chars` varchar(4) NOT NULL default '',
  PRIMARY KEY  (`id`),
  KEY `key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `win` (
  `id` int(11) NOT NULL auto_increment,
  `userid` int(11) NOT NULL default '0',
  `tipp` int(3) NOT NULL default '0',
  `time` int(10) NOT NULL default '0',
  `jackpot` int(100) default '0',
  `lastwin` int(10) default '0',
  `wintipp` int(3) default '0',
  `lastwinner` varchar(100) NOT NULL default '0',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
