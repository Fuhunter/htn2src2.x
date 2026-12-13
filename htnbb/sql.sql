-- htnBB: Datenbankschema für MySQL 8.0/8.4 (InnoDB, utf8mb4)
--
-- Ursprünglich ein phpMyAdmin-Dump für MySQL 4.1 (MyISAM, utf8). Änderungen:
--   * InnoDB + utf8mb4
--   * users.password 255 Zeichen (password_hash), users.email 255 Zeichen,
--     users.sess_ipmask 32 Zeichen (IPv6), Präfix-Primärschlüssel entfernt
--   * gemeinsamer FULLTEXT-Index auf posts(subject, text) für die Suche
--     (InnoDB verlangt einen Index, der genau zu MATCH(subject, text) passt)
--   * Grunddaten: Gruppen, Kategorie, Foren und Rechte, damit das Board nach dem
--     Import direkt benutzbar ist (im Original musste man alles per Hand anlegen)
--
-- Import:  mysql -u ... htn_bb < sql.sql
-- Bestehende Installationen: migrations/001-mysql8-php85.sql

SET NAMES utf8mb4;
SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';

CREATE TABLE `forum_categories` (
  `id` smallint(5) unsigned NOT NULL auto_increment,
  `name` varchar(64) NOT NULL default '',
  `sort_index` smallint(5) unsigned NOT NULL default '0',
  PRIMARY KEY  (`id`),
  KEY `sort_index` (`sort_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forums` (
  `id` smallint(5) unsigned NOT NULL auto_increment,
  `name` varchar(64) NOT NULL default '',
  `categorie` mediumint(8) unsigned NOT NULL default '0',
  `description` mediumtext NOT NULL,
  `sort_index` smallint(5) unsigned NOT NULL default '0',
  `locked` tinyint(1) unsigned NOT NULL default '0',
  `last_post_id` mediumint(8) unsigned NOT NULL default '0',
  `last_post_topic_first_post` mediumint(8) unsigned NOT NULL default '0',
  `last_post_user` mediumint(8) unsigned NOT NULL default '0',
  `last_post_time` int(10) unsigned NOT NULL default '0',
  PRIMARY KEY  (`id`),
  KEY `categorie` (`categorie`),
  KEY `sort_index` (`sort_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `group_permissions` (
  `id` mediumint(8) unsigned NOT NULL auto_increment,
  `group_id` mediumint(8) unsigned NOT NULL default '0',
  `forum_id` smallint(5) unsigned NOT NULL default '0',
  `action` enum('browse_topic_list','read_topics','write_reply','create_topic','sticky_topic','see_existance','close_topic','edit_others_posts','delete_others_posts','move_topics') NOT NULL default 'browse_topic_list',
  PRIMARY KEY  (`id`),
  KEY `group_id` (`group_id`),
  KEY `action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- `groups` ist seit MySQL 8.0.2 ein reserviertes Wort und muss in Queries in Backticks stehen
CREATE TABLE `groups` (
  `id` mediumint(8) unsigned NOT NULL auto_increment,
  `name` varchar(48) NOT NULL default '',
  `hidden` tinyint(1) unsigned NOT NULL default '0',
  `undeletable` tinyint(1) unsigned NOT NULL default '0',
  `rank_name` varchar(32) NOT NULL default '',
  `rank_icon` varchar(255) NOT NULL default '',
  `allow_customtitle` tinyint(1) unsigned NOT NULL default '0',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `posts` (
  `id` mediumint(8) unsigned NOT NULL auto_increment,
  `poster_id` mediumint(8) unsigned NOT NULL default '0',
  `poster_ip` varchar(64) NOT NULL default '',
  `topic_id` mediumint(8) unsigned NOT NULL default '0',
  `time` int(10) unsigned NOT NULL default '0',
  `subject` varchar(64) NOT NULL default '',
  `text` mediumtext NOT NULL,
  `parse_bbcode` tinyint(1) unsigned NOT NULL default '0',
  `replace_smilies` tinyint(1) unsigned NOT NULL default '0',
  `edit_count` smallint(5) unsigned NOT NULL default '0',
  `last_edit_time` int(10) unsigned NOT NULL default '0',
  PRIMARY KEY  (`id`),
  KEY `topic_id` (`topic_id`),
  FULLTEXT KEY `subject_text` (`subject`, `text`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `privmsgs` (
  `id` int(10) unsigned NOT NULL auto_increment,
  `sender` mediumint(8) unsigned NOT NULL default '0',
  `recipient` mediumint(8) unsigned NOT NULL default '0',
  `sender_box` enum('out','out:arc','deleted') NOT NULL default 'out',
  `recipient_box` enum('in','in:arc','deleted') NOT NULL default 'in',
  `subject` varchar(255) NOT NULL default '',
  `text` mediumtext NOT NULL,
  `time` int(10) unsigned NOT NULL default '0',
  `read` tinyint(1) unsigned NOT NULL default '0',
  `parse_bbcode` tinyint(1) unsigned NOT NULL default '0',
  `replace_smilies` tinyint(1) unsigned NOT NULL default '0',
  PRIMARY KEY  (`id`),
  KEY `sender` (`sender`),
  KEY `recipient` (`recipient`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `key` varchar(48) NOT NULL default '',
  `value` varchar(255) NOT NULL default '',
  PRIMARY KEY  (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `temp` (
  `key` varchar(16) NOT NULL default '',
  `value` mediumtext NOT NULL,
  PRIMARY KEY  (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `topics` (
  `id` mediumint(8) unsigned NOT NULL auto_increment,
  `forum_id` mediumint(8) unsigned NOT NULL default '0',
  `sticky` tinyint(1) unsigned NOT NULL default '0',
  `locked` tinyint(1) unsigned NOT NULL default '0',
  `first_post_id` mediumint(8) unsigned NOT NULL default '0',
  `last_post_id` mediumint(8) unsigned NOT NULL default '0',
  `last_post_user` mediumint(8) unsigned NOT NULL default '0',
  `last_post_time` int(10) unsigned NOT NULL default '0',
  PRIMARY KEY  (`id`),
  KEY `last_post_time` (`last_post_time`),
  KEY `forum_id` (`forum_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_groups` (
  `user_id` mediumint(8) unsigned NOT NULL default '0',
  `group_id` mediumint(8) unsigned NOT NULL default '0',
  `is_main_group` tinyint(1) unsigned NOT NULL default '0',
  KEY `user_id` (`user_id`),
  KEY `group_id` (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` mediumint(8) unsigned NOT NULL auto_increment,
  `name` varchar(18) NOT NULL default '',
  `password` varchar(255) NOT NULL default '',
  `sess_id` varchar(24) NOT NULL default '',
  `sess_ipmask` varchar(32) NOT NULL default '',
  `sess_lastcall` int(10) unsigned NOT NULL default '0',
  `email` varchar(255) NOT NULL default '',
  `is_admin` tinyint(1) unsigned NOT NULL default '0',
  `warnings` tinyint(2) unsigned NOT NULL default '0',
  `registered_time` int(10) unsigned NOT NULL default '0',
  `unread_post_data` mediumtext NOT NULL,
  `unread_post_data_last_update` int(10) unsigned NOT NULL default '0',
  `residence` varchar(32) NOT NULL default '',
  `jabber_id` varchar(48) NOT NULL default '',
  `email_public` tinyint(1) unsigned NOT NULL default '0',
  `invisible` tinyint(1) unsigned NOT NULL default '0',
  `cluster` varchar(16) NOT NULL default '',
  `scroll_menu` tinyint(1) unsigned NOT NULL default '1',
  `avatar` varchar(10) NOT NULL default '',
  `customtitle` varchar(50) NOT NULL default '',
  PRIMARY KEY  (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `session_id` (`sess_id`(8))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `watched_topics` (
  `topic_id` mediumint(8) unsigned NOT NULL default '0',
  `user_id` mediumint(8) unsigned NOT NULL default '0',
  `flag` tinyint(1) unsigned NOT NULL default '1',
  KEY `topic_id` (`topic_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Grunddaten
-- Gruppen-IDs aus core/burningboard.inc.php: 0 = Gäste (ohne Eintrag), 1 = Admins, 2 = Mitglieder
-- --------------------------------------------------------

INSERT INTO `groups` (`id`, `name`, `hidden`, `undeletable`, `rank_name`, `rank_icon`, `allow_customtitle`) VALUES
(1, 'Administratoren', 0, 1, 'Administrator', '', 1),
(2, 'Mitglieder', 0, 1, 'Mitglied', '', 0);

INSERT INTO `forum_categories` (`id`, `name`, `sort_index`) VALUES
(1, 'HackTheNet', 1),
(2, 'Sonstiges', 2);

INSERT INTO `forums` (`id`, `name`, `categorie`, `description`, `sort_index`) VALUES
(1, 'Ankündigungen', 1, 'Neuigkeiten rund um das Spiel. Nur Administratoren können hier Themen erstellen.', 1),
(2, 'Allgemeine Diskussion', 1, 'Alles rund um HackTheNet: Strategien, Cluster, Fragen.', 2),
(3, 'Hilfe und Support', 1, 'Probleme mit dem Spiel oder dem Forum? Hier wird geholfen.', 3),
(4, 'Off-Topic', 2, 'Alles, was nichts mit dem Spiel zu tun hat.', 1);

-- Gäste (0): sehen und lesen überall
INSERT INTO `group_permissions` (`group_id`, `forum_id`, `action`)
SELECT 0, f.id, a.action FROM `forums` f
CROSS JOIN (SELECT 'see_existance' AS action UNION ALL SELECT 'browse_topic_list' UNION ALL SELECT 'read_topics') a;

-- Mitglieder (2): lesen überall, schreiben überall außer neue Themen in den Ankündigungen
INSERT INTO `group_permissions` (`group_id`, `forum_id`, `action`)
SELECT 2, f.id, a.action FROM `forums` f
CROSS JOIN (SELECT 'see_existance' AS action UNION ALL SELECT 'browse_topic_list' UNION ALL SELECT 'read_topics'
            UNION ALL SELECT 'write_reply' UNION ALL SELECT 'create_topic') a
WHERE NOT (f.id = 1 AND a.action = 'create_topic');

-- Administratoren (1): alles
INSERT INTO `group_permissions` (`group_id`, `forum_id`, `action`)
SELECT 1, f.id, a.action FROM `forums` f
CROSS JOIN (SELECT 'see_existance' AS action UNION ALL SELECT 'browse_topic_list' UNION ALL SELECT 'read_topics'
            UNION ALL SELECT 'write_reply' UNION ALL SELECT 'create_topic' UNION ALL SELECT 'sticky_topic'
            UNION ALL SELECT 'close_topic' UNION ALL SELECT 'edit_others_posts' UNION ALL SELECT 'delete_others_posts'
            UNION ALL SELECT 'move_topics') a;

INSERT INTO `settings` (`key`, `value`) VALUES ('global_last_post_time', '0');
