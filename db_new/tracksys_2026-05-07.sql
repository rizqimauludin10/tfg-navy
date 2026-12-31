# ************************************************************
# Sequel Ace SQL dump
# Version 20099
#
# https://sequel-ace.com/
# https://github.com/Sequel-Ace/Sequel-Ace
#
# Host: localhost (MySQL 8.0.35)
# Database: tracksys
# Generation Time: 2026-05-07 07:45:03 +0000
# ************************************************************


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
SET NAMES utf8mb4;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE='NO_AUTO_VALUE_ON_ZERO', SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


# Dump of table maps
# ------------------------------------------------------------

DROP TABLE IF EXISTS `maps`;

CREATE TABLE `maps` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `uploaded_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

LOCK TABLES `maps` WRITE;
/*!40000 ALTER TABLE `maps` DISABLE KEYS */;

INSERT INTO `maps` (`id`, `name`, `image_path`, `is_active`, `uploaded_by`, `created_at`, `updated_at`)
VALUES
	(2,'Peta Operasi','assets/uploads/maps/1778002283_139076725431606479a6.png',0,1,'2026-05-05 17:31:23','2026-05-07 14:05:25'),
	(3,'Peta Operasi','assets/uploads/maps/1778002960_9e5a0d72cac59d0303e5.png',1,1,'2026-05-05 17:42:40','2026-05-07 14:05:25');

/*!40000 ALTER TABLE `maps` ENABLE KEYS */;
UNLOCK TABLES;


# Dump of table migrations
# ------------------------------------------------------------

DROP TABLE IF EXISTS `migrations`;

CREATE TABLE `migrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `class` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `group` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `namespace` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `time` int NOT NULL,
  `batch` int unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;

INSERT INTO `migrations` (`id`, `version`, `class`, `group`, `namespace`, `time`, `batch`)
VALUES
	(1,'2026-05-04-131531','App\\Database\\Migrations\\CreateUsersTable','default','App',1777900795,1),
	(2,'2026-05-04-131539','App\\Database\\Migrations\\CreateMapsTable','default','App',1777900795,1),
	(3,'2026-05-04-131539','App\\Database\\Migrations\\CreateUnitHistoryTable','default','App',1777900795,1),
	(4,'2026-05-04-131539','App\\Database\\Migrations\\CreateUnitTypesTable','default','App',1777900795,1),
	(5,'2026-05-04-131539','App\\Database\\Migrations\\CreateUnitsTable','default','App',1777900795,1);

/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;


# Dump of table unit_history
# ------------------------------------------------------------

DROP TABLE IF EXISTS `unit_history`;

CREATE TABLE `unit_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `unit_id` int NOT NULL,
  `pos_x` decimal(6,4) NOT NULL,
  `pos_y` decimal(6,4) NOT NULL,
  `moved_by` int DEFAULT NULL,
  `timestamp` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=420 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

LOCK TABLES `unit_history` WRITE;
/*!40000 ALTER TABLE `unit_history` DISABLE KEYS */;

INSERT INTO `unit_history` (`id`, `unit_id`, `pos_x`, `pos_y`, `moved_by`, `timestamp`)
VALUES
	(245,39,0.8047,0.3810,1,'2026-05-06 13:06:56'),
	(246,39,0.7688,0.2382,1,'2026-05-06 13:07:00'),
	(247,39,0.6555,0.2103,1,'2026-05-06 13:07:02'),
	(248,39,0.5211,0.1515,1,'2026-05-06 13:07:05'),
	(249,39,0.4477,0.1711,1,'2026-05-06 13:07:16'),
	(252,40,0.8813,0.4496,1,'2026-05-06 13:08:14'),
	(253,40,0.8961,0.3278,1,'2026-05-06 13:08:20'),
	(254,40,0.8906,0.2229,1,'2026-05-06 13:08:21'),
	(255,40,0.8890,0.3755,2,'2026-05-06 13:09:53'),
	(256,40,0.7679,0.4497,1,'2026-05-06 13:11:04'),
	(257,40,0.7406,0.5056,1,'2026-05-06 13:11:09'),
	(258,39,0.3336,0.1753,1,'2026-05-06 13:11:33'),
	(259,40,0.6109,0.6414,1,'2026-05-06 13:11:41'),
	(260,39,0.4141,0.2201,1,'2026-05-06 13:11:52'),
	(261,39,0.3368,0.2621,1,'2026-05-06 13:12:32'),
	(262,40,0.7414,0.4986,1,'2026-05-06 13:12:43'),
	(267,40,0.8570,0.5014,1,'2026-05-06 21:10:49'),
	(271,42,0.7398,0.6232,1,'2026-05-06 21:11:10'),
	(272,42,0.8227,0.5896,1,'2026-05-06 21:11:20'),
	(275,40,0.9541,0.4694,1,'2026-05-06 21:18:26'),
	(276,42,0.8274,0.4924,2,'2026-05-06 21:20:44'),
	(278,40,0.9189,0.3252,2,'2026-05-06 21:21:33'),
	(284,41,0.6765,0.8551,1,'2026-05-06 21:22:43'),
	(285,41,0.7174,0.7485,1,'2026-05-06 21:22:45'),
	(286,41,0.7992,0.7738,1,'2026-05-06 21:22:46'),
	(287,41,0.6688,0.6534,2,'2026-05-06 21:22:49'),
	(288,41,0.5047,0.6604,2,'2026-05-06 21:22:50'),
	(289,41,0.6914,0.8200,1,'2026-05-06 21:24:05'),
	(290,41,0.8328,0.8508,1,'2026-05-06 21:24:07'),
	(291,40,0.9322,0.1880,1,'2026-05-06 21:24:10'),
	(292,41,0.8273,0.7052,2,'2026-05-06 21:26:46'),
	(293,41,0.9039,0.6982,2,'2026-05-06 21:26:48'),
	(294,41,0.9266,0.5344,2,'2026-05-06 21:27:14'),
	(295,41,0.8000,0.5596,2,'2026-05-06 21:27:16'),
	(296,41,0.7500,0.6716,2,'2026-05-06 21:27:35'),
	(297,40,0.8658,0.1642,2,'2026-05-06 21:27:37'),
	(298,41,0.7063,0.8858,2,'2026-05-06 21:28:39'),
	(299,40,0.9471,0.1236,2,'2026-05-06 21:28:43'),
	(300,41,0.5751,0.8732,2,'2026-05-06 21:29:13'),
	(301,40,0.9659,0.2972,2,'2026-05-06 21:29:15'),
	(302,40,0.8409,0.2958,2,'2026-05-06 21:29:16'),
	(303,40,0.9877,0.4007,2,'2026-05-06 21:29:18'),
	(304,40,0.8377,0.4287,2,'2026-05-06 21:30:47'),
	(305,40,0.9307,0.1361,2,'2026-05-06 21:30:50'),
	(306,40,0.9627,0.5519,2,'2026-05-06 21:30:53'),
	(307,40,0.8752,0.4875,2,'2026-05-06 21:30:56'),
	(308,40,0.9252,0.4665,2,'2026-05-06 21:30:58'),
	(309,40,0.8174,0.5015,2,'2026-05-06 21:31:00'),
	(310,40,0.9479,0.0312,2,'2026-05-06 21:31:02'),
	(311,40,0.9783,0.0886,2,'2026-05-06 21:31:05'),
	(312,40,0.9783,0.1515,2,'2026-05-06 21:31:08'),
	(313,40,0.9783,0.3055,2,'2026-05-06 21:31:09'),
	(314,40,0.9096,0.3461,2,'2026-05-06 21:31:10'),
	(315,41,0.4712,0.8760,2,'2026-05-06 21:31:14'),
	(316,41,0.3220,0.8298,2,'2026-05-06 21:31:15'),
	(317,41,0.1321,0.7570,2,'2026-05-06 21:31:16'),
	(318,41,0.1587,0.3497,2,'2026-05-06 21:31:18'),
	(319,41,0.1290,0.1705,2,'2026-05-06 21:31:19'),
	(320,42,0.9063,0.4266,1,'2026-05-06 21:31:31'),
	(321,42,0.8852,0.2670,1,'2026-05-06 21:31:33'),
	(325,43,0.6945,0.1207,1,'2026-05-06 21:32:11'),
	(326,43,0.5875,0.1221,1,'2026-05-06 21:32:13'),
	(327,43,0.5227,0.1781,1,'2026-05-06 21:32:15'),
	(328,43,0.4070,0.1613,1,'2026-05-06 21:32:17'),
	(329,43,0.3797,0.2858,1,'2026-05-06 21:32:19'),
	(330,43,0.2602,0.3362,1,'2026-05-06 21:32:20'),
	(331,43,0.2430,0.4496,1,'2026-05-06 21:32:35'),
	(332,43,0.2683,0.5548,1,'2026-05-06 21:32:38'),
	(333,43,0.1617,0.5471,1,'2026-05-06 21:32:49'),
	(334,42,0.9641,0.2866,1,'2026-05-06 21:32:57'),
	(335,42,0.9633,0.5008,1,'2026-05-06 21:33:00'),
	(336,42,0.9040,0.5987,1,'2026-05-06 21:33:01'),
	(337,42,0.8344,0.6841,1,'2026-05-06 21:33:03'),
	(338,42,0.7125,0.6855,1,'2026-05-06 21:33:04'),
	(339,42,0.6383,0.6883,1,'2026-05-06 21:33:05'),
	(340,42,0.6508,0.7989,1,'2026-05-06 21:33:05'),
	(341,42,0.7243,0.7947,1,'2026-05-06 21:33:09'),
	(342,42,0.7243,0.8717,1,'2026-05-06 21:33:18'),
	(343,42,0.6313,0.8535,1,'2026-05-06 21:33:19'),
	(344,42,0.5758,0.9081,1,'2026-05-06 21:33:20'),
	(345,42,0.5758,0.8115,1,'2026-05-06 21:33:22'),
	(346,42,0.5969,0.7387,1,'2026-05-06 21:33:24'),
	(347,42,0.5430,0.7751,1,'2026-05-06 21:33:25'),
	(348,42,0.5024,0.8941,1,'2026-05-06 21:33:27'),
	(349,43,0.1750,0.3287,1,'2026-05-06 21:34:01'),
	(350,43,0.0976,0.4057,1,'2026-05-06 21:34:02'),
	(351,43,0.1515,0.2461,2,'2026-05-06 21:34:48'),
	(352,43,0.2406,0.2195,2,'2026-05-06 21:34:52'),
	(353,43,0.2562,0.1356,2,'2026-05-06 21:35:06'),
	(354,43,0.1570,0.1230,2,'2026-05-06 21:35:07'),
	(355,43,0.1127,0.2745,2,'2026-05-07 09:06:14'),
	(356,42,0.4286,0.8207,2,'2026-05-07 09:06:19'),
	(357,42,0.4017,0.9037,2,'2026-05-07 09:06:26'),
	(358,43,0.0637,0.3515,1,'2026-05-07 09:48:58'),
	(359,43,0.0671,0.2120,1,'2026-05-07 09:49:07'),
	(360,42,0.7514,0.6199,1,'2026-05-07 09:49:09'),
	(361,42,0.8138,0.7113,1,'2026-05-07 09:49:11'),
	(362,42,0.8855,0.5249,1,'2026-05-07 09:49:58'),
	(363,43,0.0941,0.0997,1,'2026-05-07 11:37:22'),
	(364,43,0.2147,0.0997,1,'2026-05-07 11:37:23'),
	(365,43,0.2663,0.1167,1,'2026-05-07 11:37:28'),
	(366,43,0.2846,0.1651,1,'2026-05-07 11:37:32'),
	(367,43,0.2433,0.3201,1,'2026-05-07 11:37:33'),
	(368,43,0.1711,0.2916,1,'2026-05-07 11:37:34'),
	(369,42,0.8649,0.3884,1,'2026-05-07 11:37:38'),
	(370,43,0.1806,0.4964,1,'2026-05-07 11:51:50'),
	(373,44,0.8151,0.1943,1,'2026-05-07 11:52:22'),
	(374,44,0.7841,0.2554,1,'2026-05-07 11:52:25'),
	(375,44,0.6794,0.2554,1,'2026-05-07 11:52:26'),
	(376,44,0.6746,0.3450,1,'2026-05-07 11:52:28'),
	(377,44,0.6151,0.4261,1,'2026-05-07 11:52:29'),
	(378,44,0.5484,0.3521,1,'2026-05-07 11:52:30'),
	(379,44,0.6762,0.1857,1,'2026-05-07 11:52:31'),
	(380,44,0.7889,0.1331,1,'2026-05-07 11:52:32'),
	(381,41,0.2012,0.2658,1,'2026-05-07 11:52:40'),
	(382,42,0.9379,0.2789,1,'2026-05-07 11:53:08'),
	(383,42,0.8847,0.2391,1,'2026-05-07 11:53:10'),
	(384,44,0.6492,0.1047,1,'2026-05-07 11:53:34'),
	(385,44,0.5429,0.1018,1,'2026-05-07 11:53:35'),
	(386,44,0.4579,0.1431,1,'2026-05-07 11:53:36'),
	(387,42,0.8355,0.3017,1,'2026-05-07 11:54:11'),
	(388,42,0.9291,0.4524,1,'2026-05-07 11:54:14'),
	(389,44,0.4368,0.2425,1,'2026-05-07 12:30:51'),
	(390,44,0.3587,0.2439,1,'2026-05-07 12:30:52'),
	(391,43,0.2316,0.5505,2,'2026-05-07 12:34:31'),
	(392,43,0.1759,0.6251,2,'2026-05-07 12:34:34'),
	(393,43,0.0705,0.3870,2,'2026-05-07 12:34:37'),
	(394,42,0.8989,0.5895,2,'2026-05-07 12:34:45'),
	(395,44,0.3312,0.3774,2,'2026-05-07 12:36:57'),
	(396,44,0.2721,0.3329,2,'2026-05-07 12:36:59'),
	(397,44,0.2406,0.4267,2,'2026-05-07 12:37:01'),
	(398,44,0.1802,0.3497,2,'2026-05-07 12:37:04'),
	(399,44,0.2050,0.2511,2,'2026-05-07 12:37:05'),
	(400,44,0.2500,0.1862,2,'2026-05-07 12:37:07'),
	(401,44,0.1518,0.2833,1,'2026-05-07 12:39:36'),
	(402,42,0.8169,0.8248,1,'2026-05-07 12:45:16'),
	(403,42,0.7247,0.7579,2,'2026-05-07 12:45:26'),
	(404,44,0.1502,0.4723,1,'2026-05-07 13:15:33'),
	(405,44,0.0898,0.4081,2,'2026-05-07 13:16:03'),
	(406,42,0.7502,0.6629,2,'2026-05-07 13:16:13'),
	(407,44,0.6757,0.2247,1,'2026-05-07 14:04:09'),
	(408,42,0.6393,0.6335,1,'2026-05-07 14:04:10'),
	(411,45,0.6133,0.7855,1,'2026-05-07 14:04:46'),
	(412,45,0.5547,0.8289,1,'2026-05-07 14:04:50'),
	(413,45,0.4781,0.8135,1,'2026-05-07 14:04:53'),
	(414,45,0.3969,0.7701,1,'2026-05-07 14:04:54'),
	(415,45,0.4406,0.8989,1,'2026-05-07 14:04:56'),
	(416,45,0.5734,0.9269,1,'2026-05-07 14:04:58'),
	(417,45,0.6555,0.8079,1,'2026-05-07 14:05:03'),
	(418,44,0.5046,0.1827,1,'2026-05-07 14:05:08'),
	(419,42,0.5932,0.6657,1,'2026-05-07 14:05:41');

/*!40000 ALTER TABLE `unit_history` ENABLE KEYS */;
UNLOCK TABLES;


# Dump of table unit_types
# ------------------------------------------------------------

DROP TABLE IF EXISTS `unit_types`;

CREATE TABLE `unit_types` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `icon_path` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `color` varchar(7) COLLATE utf8mb4_general_ci DEFAULT '#00cfff',
  `created_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

LOCK TABLES `unit_types` WRITE;
/*!40000 ALTER TABLE `unit_types` DISABLE KEYS */;

INSERT INTO `unit_types` (`id`, `name`, `icon_path`, `color`, `created_by`, `created_at`, `updated_at`)
VALUES
	(4,'KRI','assets/uploads/icons/1778002189_d5198823b148897eec00.png','#00cfff',1,'2026-05-05 04:36:54','2026-05-05 17:29:49'),
	(5,'Heli','assets/uploads/icons/1778001593_a71d0ce5c38bc9239339.png','#80e5a5',1,'2026-05-05 04:37:04','2026-05-06 21:32:30'),
	(6,'Tank','assets/uploads/icons/1777960417_3705a1a22a1689f81fd5.png','#22c55e',1,'2026-05-05 05:53:37','2026-05-05 10:47:34'),
	(7,'Vampire ','assets/uploads/icons/1777977822_14c81bfc88e894cd5594.png','#90141e',1,'2026-05-05 10:43:42','2026-05-05 17:20:18'),
	(9,'Terjung Payung','assets/uploads/icons/1778001211_4b1a570f4e8e835a837b.png','#3b82f6',1,'2026-05-05 17:13:31','2026-05-05 17:13:31'),
	(10,'Pasud','assets/uploads/icons/1778001668_98ba711bb998c86c8a17.png','#44adfd',1,'2026-05-05 17:21:08','2026-05-06 00:28:40'),
	(11,'Kapal Selam','assets/uploads/icons/1778002214_ccaa6e50c8e1d5552f4b.png','#7d7d7d',1,'2026-05-05 17:30:14','2026-05-05 17:32:49'),
	(12,'Logistik','assets/uploads/icons/1778046454_fae0095d683e860c8af4.png','#e6d40a',1,'2026-05-06 12:47:34','2026-05-06 12:47:34'),
	(13,'Pasukan','assets/uploads/icons/1778047530_426532d3ba6febea8725.png','#00bd8e',1,'2026-05-06 13:05:30','2026-05-06 13:05:30');

/*!40000 ALTER TABLE `unit_types` ENABLE KEYS */;
UNLOCK TABLES;


# Dump of table units
# ------------------------------------------------------------

DROP TABLE IF EXISTS `units`;

CREATE TABLE `units` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `unit_type_id` int DEFAULT NULL,
  `pos_x` decimal(6,4) NOT NULL DEFAULT '0.5000',
  `pos_y` decimal(6,4) NOT NULL DEFAULT '0.5000',
  `map_id` int DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'active',
  `has_start_point` tinyint(1) DEFAULT '0',
  `created_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

LOCK TABLES `units` WRITE;
/*!40000 ALTER TABLE `units` DISABLE KEYS */;

INSERT INTO `units` (`id`, `name`, `description`, `unit_type_id`, `pos_x`, `pos_y`, `map_id`, `status`, `has_start_point`, `created_by`, `created_at`, `updated_at`)
VALUES
	(39,'Prajurit Marinir',NULL,13,0.3368,0.2621,2,'inactive',1,1,'2026-05-06 13:06:46','2026-05-06 13:14:40'),
	(40,'KRI-DPN',NULL,4,0.9096,0.3461,2,'active',1,1,'2026-05-06 13:08:08','2026-05-06 21:31:10'),
	(41,'Tank Marinir 1',NULL,6,0.2012,0.2658,2,'active',1,1,'2026-05-06 13:23:24','2026-05-07 11:52:40'),
	(42,'KRI-DPN','Dipersenjatai meriam 127mm/76mm, 16 VLS rudal',4,0.5932,0.6657,3,'active',1,1,'2026-05-06 21:11:05','2026-05-07 14:05:41'),
	(43,'Heli Puspenerbal','tes',5,0.0705,0.3870,3,'inactive',1,1,'2026-05-06 21:32:01','2026-05-07 12:36:39'),
	(44,'MLRS Marinir','Prajurit 5',7,0.5046,0.1827,3,'active',1,1,'2026-05-07 11:52:16','2026-05-07 14:05:08'),
	(45,'KRI-RJW','23132ffdfdsf',4,0.6555,0.8079,3,'active',1,1,'2026-05-07 14:04:38','2026-05-07 14:05:03');

/*!40000 ALTER TABLE `units` ENABLE KEYS */;
UNLOCK TABLES;


# Dump of table users
# ------------------------------------------------------------

DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `role` enum('superadmin','admin','pelaku') COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`, `updated_at`)
VALUES
	(1,'Super Admin','superadmin@tracksys.com','$2y$12$ZN7cP4c6Qym6zBacYhU7c.TZevj7.T9wZ5qZe2mNRoXOXIre/UfPS','superadmin','2026-05-04 14:59:12',NULL),
	(2,'Anggota','anggota@mail.com','$2y$12$bY.xENGHRl9Sn8OJgT3qBuJU/5s575pIg7.nOD2ssgF85nnALu8dW','pelaku','2026-05-05 04:24:43',NULL),
	(3,'Anggota 2','email2@mail.com','$2y$12$7E0aicCk1cX8NQxUEPNviuN4bsNUglB5qTrtwSM75FrLvs6n0xijG','pelaku','2026-05-05 17:09:11','2026-05-05 17:09:11');

/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;



/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
