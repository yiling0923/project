-- PMS-live database for XAMPP / older MariaDB (10.4 and up). Same data as pms-mariadb-10.11.sql.
-- Import: phpMyAdmin > Import, or:  mysql -u root < pms-xampp-mariadb-10.4-compatible.sql
-- MariaDB dump 10.19  Distrib 10.11.16-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: pms
-- ------------------------------------------------------
-- Server version	10.11.20-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `pms`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `pms` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `pms`;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned DEFAULT NULL,
  `campaign_id` bigint(20) unsigned DEFAULT NULL,
  `task_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `detail` text DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_task_id_foreign` (`task_id`),
  KEY `activity_logs_user_id_foreign` (`user_id`),
  KEY `activity_logs_project_id_created_at_index` (`project_id`,`created_at`),
  KEY `activity_logs_campaign_id_foreign` (`campaign_id`),
  CONSTRAINT `activity_logs_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `activity_logs_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `activity_logs_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL,
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=322 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES
(84,10,NULL,NULL,4,'Created','Neko89 Member Portal Revamp · Orchid Lane Holdings',NULL,'2026-11-24 01:30:00','2026-11-24 01:30:00'),
(85,11,NULL,NULL,41,'Created','B789 Payment Gateway Upgrade · Orchid Lane Holdings',NULL,'2026-11-19 01:30:00','2026-11-19 01:30:00'),
(86,11,NULL,NULL,41,'Started','by Ee Xin (Project Manager) · Waiting to start → Planning',NULL,'2026-11-19 06:00:00','2026-11-19 06:00:00'),
(87,11,NULL,26,6,'Task added','Collect payment provider API documents · Gary · due 28/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(88,11,NULL,26,9,'Started','Collect payment provider API documents',NULL,'2026-11-22 02:15:00','2026-11-22 02:15:00'),
(89,11,NULL,27,6,'Task added','Confirm sandbox credentials with the client · Kai Seng (KS) · due 29/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(90,11,NULL,27,8,'Started','Confirm sandbox credentials with the client',NULL,'2026-11-23 02:15:00','2026-11-23 02:15:00'),
(91,11,NULL,27,8,'Flagged','Confirm sandbox credentials with the client · Waiting for the client','Orchid Lane has not sent the sandbox merchant ID yet. Asked twice by email.','2026-11-24 03:20:00','2026-11-24 03:20:00'),
(92,11,NULL,28,6,'Task added','Write the integration plan · Yu Hang · due 27/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(93,11,NULL,28,18,'Started','Write the integration plan',NULL,'2026-11-21 02:15:00','2026-11-21 02:15:00'),
(94,11,NULL,28,18,'Submitted for review','Write the integration plan',NULL,'2026-11-25 08:30:00','2026-11-25 08:30:00'),
(95,11,NULL,29,6,'Task added','Connect to the sandbox and run test deposits · Gary · due 09/12/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(96,11,NULL,30,6,'Task added','Map provider error codes to our messages · Adam Koh · due 10/12/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(97,12,NULL,NULL,4,'Created','EU9 VN Affiliate Dashboard · Silver Junk Entertainment',NULL,'2026-11-09 01:30:00','2026-11-09 01:30:00'),
(98,12,NULL,NULL,4,'Started','by Joe Ho (Project Manager) · Waiting to start → Planning',NULL,'2026-11-09 06:00:00','2026-11-09 06:00:00'),
(99,12,NULL,31,7,'Task added','List the data the dashboard needs · Chris · due 26/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(100,12,NULL,31,17,'Started','List the data the dashboard needs',NULL,'2026-11-16 02:15:00','2026-11-16 02:15:00'),
(101,12,NULL,31,17,'Submitted for review','List the data the dashboard needs',NULL,'2026-11-21 08:30:00','2026-11-21 08:30:00'),
(102,12,NULL,31,7,'Work accepted','List the data the dashboard needs',NULL,'2026-11-22 09:40:00','2026-11-22 09:40:00'),
(103,12,NULL,32,7,'Task added','Agree the commission formula with the client · Yu Hang · due 27/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(104,12,NULL,32,18,'Started','Agree the commission formula with the client',NULL,'2026-11-17 02:15:00','2026-11-17 02:15:00'),
(105,12,NULL,32,18,'Submitted for review','Agree the commission formula with the client',NULL,'2026-11-21 08:30:00','2026-11-21 08:30:00'),
(106,12,NULL,32,7,'Work accepted','Agree the commission formula with the client',NULL,'2026-11-22 09:40:00','2026-11-22 09:40:00'),
(107,12,NULL,NULL,7,'Stage moved','Preparation → Foundation · every milestone in Preparation is done',NULL,'2026-11-22 09:45:00','2026-11-22 09:45:00'),
(108,12,NULL,33,7,'Task added','Design the database tables · Chris · due 01/12/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(109,12,NULL,33,17,'Started','Design the database tables',NULL,'2026-11-23 02:15:00','2026-11-23 02:15:00'),
(110,12,NULL,34,7,'Task added','Set up the API project · Adam Koh · due 25/11/26',NULL,'2026-11-22 03:00:00','2026-11-22 03:00:00'),
(111,12,NULL,35,7,'Task added','Import the affiliate list · Zhong Lin · due 04/12/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(112,13,NULL,NULL,41,'Created','E9 Mobile App 2.0 · Silver Junk Entertainment',NULL,'2026-10-18 01:30:00','2026-10-18 01:30:00'),
(113,13,NULL,NULL,41,'Started','by Ee Xin (Project Manager) · Waiting to start → Planning',NULL,'2026-10-18 06:00:00','2026-10-18 06:00:00'),
(114,13,NULL,36,37,'Task added','Agree the screen list · Szen Yew · due 30/10/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(115,13,NULL,36,38,'Started','Agree the screen list',NULL,'2026-10-23 02:15:00','2026-10-23 02:15:00'),
(116,13,NULL,36,38,'Submitted for review','Agree the screen list',NULL,'2026-10-29 08:30:00','2026-10-29 08:30:00'),
(117,13,NULL,36,37,'Work accepted','Agree the screen list',NULL,'2026-10-29 09:40:00','2026-10-29 09:40:00'),
(118,13,NULL,37,37,'Task added','Create the app skeleton · Mei Yi · due 11/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(119,13,NULL,37,39,'Started','Create the app skeleton',NULL,'2026-11-01 02:15:00','2026-11-01 02:15:00'),
(120,13,NULL,37,39,'Submitted for review','Create the app skeleton',NULL,'2026-11-10 08:30:00','2026-11-10 08:30:00'),
(121,13,NULL,37,37,'Work accepted','Create the app skeleton',NULL,'2026-11-10 09:40:00','2026-11-10 09:40:00'),
(122,13,NULL,38,37,'Task added','Connect the app to the API · Jonathan · due 13/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(123,13,NULL,38,40,'Started','Connect the app to the API',NULL,'2026-11-03 02:15:00','2026-11-03 02:15:00'),
(124,13,NULL,38,40,'Submitted for review','Connect the app to the API',NULL,'2026-11-12 08:30:00','2026-11-12 08:30:00'),
(125,13,NULL,38,37,'Work accepted','Connect the app to the API',NULL,'2026-11-12 09:40:00','2026-11-12 09:40:00'),
(126,13,NULL,NULL,37,'Stage moved','Foundation → Features · every milestone in Foundation is done',NULL,'2026-11-13 09:50:00','2026-11-13 09:50:00'),
(127,13,NULL,39,37,'Task added','Wallet screen · Szen Yew · due 22/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(128,13,NULL,39,38,'Started','Wallet screen',NULL,'2026-11-16 02:15:00','2026-11-16 02:15:00'),
(129,13,NULL,39,38,'Flagged','Wallet screen · Waiting for another team','The balance API from Back End returns old values. Cannot finish the wallet until it is fixed.','2026-11-23 03:20:00','2026-11-23 03:20:00'),
(130,13,NULL,40,37,'Task added','Promotions list · Mei Yi · due 27/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(131,13,NULL,40,39,'Started','Promotions list',NULL,'2026-11-17 02:15:00','2026-11-17 02:15:00'),
(132,13,NULL,40,37,'Returned for rework','Promotions list · Bugs found','Pull to refresh shows duplicates.','2026-11-23 07:10:00','2026-11-23 07:10:00'),
(133,13,NULL,41,37,'Task added','Login with OTP · Jonathan · due 26/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(134,13,NULL,41,40,'Started','Login with OTP',NULL,'2026-11-19 02:15:00','2026-11-19 02:15:00'),
(135,13,NULL,41,40,'Extension requested','Login with OTP · +3 days → 29/11/26','The SMS provider account was only ready yesterday.','2026-11-24 09:30:00','2026-11-24 09:30:00'),
(136,13,NULL,42,37,'Task added','Push notifications · Szen Yew · due 30/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(137,13,NULL,43,37,'Task added','Promotion banner sizes from the designer · Mei Yi · due 23/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(138,13,NULL,43,39,'Started','Promotion banner sizes from the designer',NULL,'2026-11-20 02:15:00','2026-11-20 02:15:00'),
(139,14,NULL,NULL,4,'Created','EU9 SG Booking System · Merlion Reach Pte Ltd',NULL,'2026-10-04 01:30:00','2026-10-04 01:30:00'),
(140,14,NULL,NULL,4,'Started','by Joe Ho (Project Manager) · Waiting to start → Planning',NULL,'2026-10-04 06:00:00','2026-10-04 06:00:00'),
(141,14,NULL,44,33,'Task added','Write the booking rules · KY · due 15/10/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(142,14,NULL,44,34,'Started','Write the booking rules',NULL,'2026-10-08 02:15:00','2026-10-08 02:15:00'),
(143,14,NULL,44,34,'Submitted for review','Write the booking rules',NULL,'2026-10-14 08:30:00','2026-10-14 08:30:00'),
(144,14,NULL,44,33,'Work accepted','Write the booking rules',NULL,'2026-10-14 09:40:00','2026-10-14 09:40:00'),
(145,14,NULL,45,33,'Task added','Calendar data feed · AK · due 29/10/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(146,14,NULL,45,35,'Started','Calendar data feed',NULL,'2026-10-18 02:15:00','2026-10-18 02:15:00'),
(147,14,NULL,45,35,'Submitted for review','Calendar data feed',NULL,'2026-10-28 08:30:00','2026-10-28 08:30:00'),
(148,14,NULL,45,33,'Work accepted','Calendar data feed',NULL,'2026-10-28 09:40:00','2026-10-28 09:40:00'),
(149,14,NULL,46,33,'Task added','Room picker page · KY · due 17/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(150,14,NULL,46,34,'Started','Room picker page',NULL,'2026-11-05 02:15:00','2026-11-05 02:15:00'),
(151,14,NULL,46,34,'Submitted for review','Room picker page',NULL,'2026-11-16 08:30:00','2026-11-16 08:30:00'),
(152,14,NULL,46,33,'Work accepted','Room picker page',NULL,'2026-11-16 09:40:00','2026-11-16 09:40:00'),
(153,14,NULL,47,33,'Task added','Booking summary page · Sin Yee · due 19/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(154,14,NULL,47,36,'Started','Booking summary page',NULL,'2026-11-13 02:15:00','2026-11-13 02:15:00'),
(155,14,NULL,NULL,33,'Stage moved','Features → Integration · every milestone in Features is done',NULL,'2026-11-18 09:30:00','2026-11-18 09:30:00'),
(156,14,NULL,48,33,'Task added','Booking calendar connected to the engine · KY · due 28/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(157,14,NULL,48,34,'Started','Booking calendar connected to the engine',NULL,'2026-11-19 02:15:00','2026-11-19 02:15:00'),
(158,14,NULL,48,34,'Submitted for review','Booking calendar connected to the engine',NULL,'2026-11-25 08:30:00','2026-11-25 08:30:00'),
(159,14,NULL,49,33,'Task added','Payment page · AK · due 29/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(160,14,NULL,49,35,'Started','Payment page',NULL,'2026-11-18 02:15:00','2026-11-18 02:15:00'),
(161,14,NULL,49,35,'Submitted for review','Payment page',NULL,'2026-11-24 08:30:00','2026-11-24 08:30:00'),
(162,14,NULL,49,33,'Extension approved','Payment page · +2 days → 29/11/26',NULL,'2026-11-21 03:00:00','2026-11-21 03:00:00'),
(163,14,NULL,50,33,'Task added','Email confirmations · Ivan · due 30/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(164,14,NULL,50,10,'Started','Email confirmations',NULL,'2026-11-22 02:15:00','2026-11-22 02:15:00'),
(165,14,NULL,51,33,'Task added','Email confirmations · Sin Yee · due 30/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(166,14,NULL,51,36,'Started','Email confirmations',NULL,'2026-11-22 02:15:00','2026-11-22 02:15:00'),
(167,14,NULL,51,36,'Submitted for review','Email confirmations',NULL,'2026-11-25 08:30:00','2026-11-25 08:30:00'),
(168,15,NULL,NULL,41,'Created','77W Promotion Engine · Merlion Reach Pte Ltd',NULL,'2026-09-24 01:30:00','2026-09-24 01:30:00'),
(169,15,NULL,NULL,41,'Started','by Ee Xin (Project Manager) · Waiting to start → Planning',NULL,'2026-09-24 06:00:00','2026-09-24 06:00:00'),
(170,15,NULL,52,6,'Task added','Write the promotion rules · Chris · due 05/10/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(171,15,NULL,52,17,'Started','Write the promotion rules',NULL,'2026-09-28 02:15:00','2026-09-28 02:15:00'),
(172,15,NULL,52,17,'Submitted for review','Write the promotion rules',NULL,'2026-10-04 08:30:00','2026-10-04 08:30:00'),
(173,15,NULL,52,6,'Work accepted','Write the promotion rules',NULL,'2026-10-04 09:40:00','2026-10-04 09:40:00'),
(174,15,NULL,53,6,'Task added','Eligibility checks · Gary · due 20/10/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(175,15,NULL,53,9,'Started','Eligibility checks',NULL,'2026-10-08 02:15:00','2026-10-08 02:15:00'),
(176,15,NULL,53,9,'Submitted for review','Eligibility checks',NULL,'2026-10-19 08:30:00','2026-10-19 08:30:00'),
(177,15,NULL,53,6,'Work accepted','Eligibility checks',NULL,'2026-10-19 09:40:00','2026-10-19 09:40:00'),
(178,15,NULL,54,6,'Task added','Reward limits · Yu Hang · due 21/10/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(179,15,NULL,54,18,'Started','Reward limits',NULL,'2026-10-10 02:15:00','2026-10-10 02:15:00'),
(180,15,NULL,54,18,'Submitted for review','Reward limits',NULL,'2026-10-20 08:30:00','2026-10-20 08:30:00'),
(181,15,NULL,54,6,'Work accepted','Reward limits',NULL,'2026-10-20 09:40:00','2026-10-20 09:40:00'),
(182,15,NULL,55,6,'Task added','Promotion setup screen · Adam Koh · due 04/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(183,15,NULL,55,21,'Started','Promotion setup screen',NULL,'2026-10-23 02:15:00','2026-10-23 02:15:00'),
(184,15,NULL,55,21,'Submitted for review','Promotion setup screen',NULL,'2026-11-03 08:30:00','2026-11-03 08:30:00'),
(185,15,NULL,55,6,'Work accepted','Promotion setup screen',NULL,'2026-11-03 09:40:00','2026-11-03 09:40:00'),
(186,15,NULL,56,6,'Task added','Wallet top-up on reward · Kai Seng (KS) · due 15/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(187,15,NULL,56,8,'Started','Wallet top-up on reward',NULL,'2026-11-06 02:15:00','2026-11-06 02:15:00'),
(188,15,NULL,56,8,'Submitted for review','Wallet top-up on reward',NULL,'2026-11-14 08:30:00','2026-11-14 08:30:00'),
(189,15,NULL,56,6,'Work accepted','Wallet top-up on reward',NULL,'2026-11-14 09:40:00','2026-11-14 09:40:00'),
(190,15,NULL,NULL,6,'Stage moved','Integration → Testing · every milestone in Integration is done',NULL,'2026-11-15 09:30:00','2026-11-15 09:30:00'),
(191,15,NULL,57,6,'Task added','Test case list for the client · Chris · due 25/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(192,15,NULL,57,17,'Started','Test case list for the client',NULL,'2026-11-19 02:15:00','2026-11-19 02:15:00'),
(193,15,NULL,57,17,'Submitted for review','Test case list for the client',NULL,'2026-11-22 08:30:00','2026-11-22 08:30:00'),
(194,15,NULL,57,6,'Work accepted','Test case list for the client',NULL,'2026-11-22 09:40:00','2026-11-22 09:40:00'),
(195,15,NULL,58,6,'Task added','Fix issues from round 1 · Gary · due 28/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(196,15,NULL,58,9,'Started','Fix issues from round 1',NULL,'2026-11-22 02:15:00','2026-11-22 02:15:00'),
(197,15,NULL,58,9,'Submitted for review','Fix issues from round 1',NULL,'2026-11-25 08:30:00','2026-11-25 08:30:00'),
(198,15,NULL,59,6,'Task added','Load test 1,000 players · Zhong Lin · due 29/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(199,15,NULL,59,22,'Started','Load test 1,000 players',NULL,'2026-11-23 02:15:00','2026-11-23 02:15:00'),
(200,16,NULL,NULL,4,'Created','DJ8 Website Relaunch · Straits Play Sdn Bhd',NULL,'2026-09-14 01:30:00','2026-09-14 01:30:00'),
(201,16,NULL,NULL,4,'Started','by Joe Ho (Project Manager) · Waiting to start → Planning',NULL,'2026-09-14 06:00:00','2026-09-14 06:00:00'),
(202,16,NULL,60,26,'Task added','Sitemap and content agreed · James · due 26/09/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(203,16,NULL,60,28,'Started','Sitemap and content agreed',NULL,'2026-09-17 02:15:00','2026-09-17 02:15:00'),
(204,16,NULL,60,28,'Submitted for review','Sitemap and content agreed',NULL,'2026-09-25 08:30:00','2026-09-25 08:30:00'),
(205,16,NULL,60,26,'Work accepted','Sitemap and content agreed',NULL,'2026-09-25 09:40:00','2026-09-25 09:40:00'),
(206,16,NULL,61,26,'Task added','Theme installed · Yi Ling · due 11/10/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(207,16,NULL,61,29,'Started','Theme installed',NULL,'2026-10-02 02:15:00','2026-10-02 02:15:00'),
(208,16,NULL,61,29,'Submitted for review','Theme installed',NULL,'2026-10-10 08:30:00','2026-10-10 08:30:00'),
(209,16,NULL,61,26,'Work accepted','Theme installed',NULL,'2026-10-10 09:40:00','2026-10-10 09:40:00'),
(210,16,NULL,62,26,'Task added','All pages built · Tang Sheng · due 31/10/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(211,16,NULL,62,27,'Started','All pages built',NULL,'2026-10-22 02:15:00','2026-10-22 02:15:00'),
(212,16,NULL,62,27,'Submitted for review','All pages built',NULL,'2026-10-30 08:30:00','2026-10-30 08:30:00'),
(213,16,NULL,62,26,'Work accepted','All pages built',NULL,'2026-10-30 09:40:00','2026-10-30 09:40:00'),
(214,16,NULL,63,26,'Task added','Promotion calendar connected · James · due 11/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(215,16,NULL,63,28,'Started','Promotion calendar connected',NULL,'2026-11-02 02:15:00','2026-11-02 02:15:00'),
(216,16,NULL,63,28,'Submitted for review','Promotion calendar connected',NULL,'2026-11-10 08:30:00','2026-11-10 08:30:00'),
(217,16,NULL,63,26,'Work accepted','Promotion calendar connected',NULL,'2026-11-10 09:40:00','2026-11-10 09:40:00'),
(218,16,NULL,64,26,'Task added','Client sign-off on staging · Yi Ling · due 19/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(219,16,NULL,64,29,'Started','Client sign-off on staging',NULL,'2026-11-10 02:15:00','2026-11-10 02:15:00'),
(220,16,NULL,64,29,'Submitted for review','Client sign-off on staging',NULL,'2026-11-18 08:30:00','2026-11-18 08:30:00'),
(221,16,NULL,64,26,'Work accepted','Client sign-off on staging',NULL,'2026-11-18 09:40:00','2026-11-18 09:40:00'),
(222,16,NULL,65,26,'Task added','Go live and hand over · Tang Sheng · due 24/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(223,16,NULL,65,27,'Started','Go live and hand over',NULL,'2026-11-15 02:15:00','2026-11-15 02:15:00'),
(224,16,NULL,65,27,'Submitted for review','Go live and hand over',NULL,'2026-11-23 08:30:00','2026-11-23 08:30:00'),
(225,16,NULL,65,26,'Work accepted','Go live and hand over',NULL,'2026-11-23 09:40:00','2026-11-23 09:40:00'),
(226,16,NULL,NULL,26,'Stage moved','Testing → Launch and close · every milestone in Testing is done',NULL,'2026-11-19 09:30:00','2026-11-19 09:30:00'),
(227,17,NULL,NULL,41,'Created','EU9 MY Loyalty App · Straits Play Sdn Bhd',NULL,'2026-11-03 01:30:00','2026-11-03 01:30:00'),
(228,17,NULL,NULL,41,'Started','by Ee Xin (Project Manager) · Waiting to start → Planning',NULL,'2026-11-03 06:00:00','2026-11-03 06:00:00'),
(229,17,NULL,66,37,'Task added','Write the points rules · Szen Yew · due 12/11/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(230,17,NULL,66,38,'Started','Write the points rules',NULL,'2026-11-07 02:15:00','2026-11-07 02:15:00'),
(231,17,NULL,66,38,'Submitted for review','Write the points rules',NULL,'2026-11-11 08:30:00','2026-11-11 08:30:00'),
(232,17,NULL,66,37,'Work accepted','Write the points rules',NULL,'2026-11-11 09:40:00','2026-11-11 09:40:00'),
(233,17,NULL,67,37,'Task added','Points balance API · Jonathan · due 03/12/26',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(234,17,NULL,67,40,'Started','Points balance API',NULL,'2026-11-18 02:15:00','2026-11-18 02:15:00'),
(235,17,NULL,NULL,41,'Put on hold','Client asked to pause · until 09/12/26','Straits Play is changing its loyalty rules.','2026-11-20 07:00:00','2026-11-20 07:00:00'),
(236,NULL,3,NULL,4,'Created','Christmas Event 2026 · 4 features · 12 brand tasks',NULL,'2026-11-03 02:00:00','2026-11-03 02:00:00'),
(237,NULL,4,NULL,41,'Created','Lunar New Year 2027 · 3 features · 12 brand tasks',NULL,'2026-11-24 02:00:00','2026-11-24 02:00:00'),
(238,11,NULL,28,1,'Work accepted','Write the integration plan (Yu Hang)',NULL,'2026-11-24 19:08:31','2026-11-24 19:08:31'),
(239,11,NULL,26,9,'Submitted for review','Collect payment provider API documents · reviewer Gan Siong Yi','done jor','2026-11-24 19:09:14','2026-11-24 19:09:14'),
(240,11,NULL,26,1,'Work accepted','Collect payment provider API documents (Gary)',NULL,'2026-11-24 19:09:19','2026-11-24 19:09:19'),
(302,11,NULL,27,1,'Flag cleared','Confirm sandbox credentials with the client (Kai Seng (KS)) · Waiting for the client · flagged since 24/11/26',NULL,'2026-11-24 23:23:32','2026-11-24 23:23:32'),
(303,11,NULL,27,1,'Flagged','Confirm sandbox credentials with the client (Kai Seng (KS)) · Waiting for a decision or approval','waiting','2026-11-24 23:23:45','2026-11-24 23:23:45'),
(315,14,NULL,NULL,1,'Attached to prerequisite','Signed quotation and scope: fingma',NULL,'2026-11-25 00:08:17','2026-11-25 00:08:17'),
(316,14,NULL,NULL,1,'Prerequisite added','Domain name',NULL,'2026-11-25 00:11:00','2026-11-25 00:11:00'),
(317,14,NULL,NULL,61,'Attached to prerequisite','Domain name: figma',NULL,'2026-11-25 00:14:25','2026-11-25 00:14:25'),
(318,14,NULL,NULL,1,'Prerequisite removed','Domain name',NULL,'2026-11-25 00:15:36','2026-11-25 00:15:36');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `item` varchar(150) DEFAULT NULL,
  `detail` text DEFAULT NULL,
  `result` enum('Success','Failed') NOT NULL DEFAULT 'Success',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_logs_action_created_at_index` (`action`,`created_at`),
  KEY `audit_logs_user_id_created_at_index` (`user_id`,`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=132 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES
(1,1,'Settings changed','Two-factor authentication','2FA: off → on','Success','127.0.0.1','2026-11-20 18:03:58'),
(2,1,'Settings changed','Two-factor authentication','2FA: on → off','Success','127.0.0.1','2026-11-21 20:15:43'),
(3,1,'Settings changed','Two-factor authentication','2FA: off → on','Success','127.0.0.1','2026-11-21 20:16:01'),
(4,6,'Password change','Gan Siong Yi · gan.siong.yi','Current password was wrong','Failed','127.0.0.1','2026-11-21 20:29:57'),
(5,3,'Account switched off','Syndy · LN-0035',NULL,'Success','127.0.0.1','2026-11-21 20:54:06'),
(6,3,'Account switched on','Syndy · LN-0035',NULL,'Success','127.0.0.1','2026-11-21 20:54:12'),
(7,1,'Password reset','Minh Anh · Orchid Lane Holdings','Temporary password; must choose a new one at the next sign-in','Success','127.0.0.1','2026-11-22 07:16:59'),
(8,1,'Stage moved','Project: Mobile app phase 2','Preparation → Features (automatic)','Success','127.0.0.1','2026-11-22 07:17:30'),
(9,1,'Team lead added','Back End','Chris','Success','127.0.0.1','2026-11-22 17:19:01'),
(10,1,'Team lead removed','Back End','Chris','Success','127.0.0.1','2026-11-22 17:19:02'),
(11,1,'Password reset','Minh Anh · Orchid Lane Holdings','Temporary password; must choose a new one at the next sign-in','Success','127.0.0.1','2026-11-22 17:52:13'),
(12,1,'Created','Project: Booking system','PM: Leon Ong · PIC: Wilson Chia · Designers: Winson · 29/11/2026 → 29/12/2026','Success','127.0.0.1','2026-11-22 18:54:26'),
(13,1,'Template applied','Project: Booking system','Website build · 6 milestones (owner Wilson Chia for now)','Success','127.0.0.1','2026-11-22 18:54:26'),
(14,1,'Account switched off','James · LN-0025',NULL,'Success','127.0.0.1','2026-11-22 19:28:02'),
(15,1,'Account switched on','James · LN-0025',NULL,'Success','127.0.0.1','2026-11-22 19:28:03'),
(16,3,'Confirmed','Project: Booking system','as Project Manager','Success','127.0.0.1','2026-11-22 19:58:37'),
(17,12,'Confirmed','Project: Booking system','as PIC','Success','127.0.0.1','2026-11-22 19:59:17'),
(18,12,'Stage changed','Project: Booking system','Waiting for confirmation → Planning (everyone confirmed)','Success','127.0.0.1','2026-11-22 19:59:17'),
(19,12,'Task added','Project: Booking system','Design · Adam Koh · due 01/12/2026','Success','127.0.0.1','2026-11-22 20:00:39'),
(20,1,'Task added','Project: Booking system','API · Adam Koh · due 01/12/2026','Success','127.0.0.1','2026-11-22 20:12:15'),
(21,1,'Password reset','Minh Anh · Orchid Lane Holdings','Temporary password; must choose a new one at the next sign-in','Success','127.0.0.1','2026-11-23 00:37:05'),
(22,55,'Requirements updated','Campaign: Christmas Event','Attendance Map (Old) · B789 (VN) · version 1 by Minh Anh from Orchid Lane Holdings · 8 things changed','Success','127.0.0.1','2026-11-23 00:44:35'),
(23,55,'Requirements updated','Campaign: Christmas Event','Attendance Map (Old) · B789 (VN) · version 2 by Minh Anh from Orchid Lane Holdings · 3 things changed','Success','127.0.0.1','2026-11-23 00:45:45'),
(24,1,'Settings changed','Must use 2FA','System Admin: on → off','Success','127.0.0.1','2026-11-23 00:56:07'),
(25,1,'Settings changed','Two-factor authentication','2FA: on → off','Success','127.0.0.1','2026-11-23 00:56:09'),
(26,1,'Settings changed','Two-factor authentication','2FA: off → on','Success','127.0.0.1','2026-11-23 00:56:31'),
(27,1,'Settings changed','Session timeout','Session timeout: 30 min → 240 min','Success','127.0.0.1','2026-11-23 01:00:33'),
(28,1,'Settings changed','Session timeout','Session timeout: 240 min → 480 min','Success','127.0.0.1','2026-11-23 01:07:29'),
(29,1,'Settings changed','Must use 2FA','C-Level: off → on','Success','127.0.0.1','2026-11-23 01:07:38'),
(30,1,'Settings changed','Must use 2FA','C-Level: on → off','Success','127.0.0.1','2026-11-23 01:07:39'),
(31,1,'Settings changed','Must use 2FA','Product Team: off → on','Success','127.0.0.1','2026-11-23 01:07:41'),
(32,1,'Settings changed','Must use 2FA','Product Team: on → off','Success','127.0.0.1','2026-11-23 01:07:42'),
(33,12,'Task added','Project: Booking system','Design 1 · Adam Koh · due 01/12/2026','Success','127.0.0.1','2026-11-23 18:28:44'),
(34,NULL,'Team lead added','Back End','Gan Siong Yi (Head of Dept, one-time)','Success',NULL,'2026-11-23 21:47:48'),
(35,NULL,'Team lead added','FE Developer','Tee Chien Yap (Head of Dept, one-time)','Success',NULL,'2026-11-23 21:47:48'),
(36,NULL,'Team lead added','Customer Service','Angie (Head of Dept, one-time)','Success',NULL,'2026-11-23 21:47:48'),
(37,NULL,'Access role changed','Rex','Staff → Team lead (team lead crown)','Success','127.0.0.1','2026-11-23 21:47:48'),
(38,NULL,'Access role changed','Kai Seng (KS)','Staff → Team lead (team lead crown)','Success','127.0.0.1','2026-11-23 21:47:48'),
(39,NULL,'Access role changed','Wilson Chia','Staff → Team lead (team lead crown)','Success','127.0.0.1','2026-11-23 21:47:48'),
(40,NULL,'Access role changed','Winson','Staff → Team lead (team lead crown)','Success','127.0.0.1','2026-11-23 21:47:48'),
(41,NULL,'Access role changed','Jeff Yeoh','Staff → Team lead (team lead crown)','Success','127.0.0.1','2026-11-23 21:47:48'),
(42,NULL,'Access role changed','Nicholas','Staff → Team lead (team lead crown)','Success','127.0.0.1','2026-11-23 21:47:48'),
(43,NULL,'Access role changed','Jun Yee','Staff → Team lead (team lead crown)','Success','127.0.0.1','2026-11-23 21:47:48'),
(44,1,'Employee updated','Tang · ','Department / designation: Developer team / no designation → WordPress / Senior 2 (System Admin kept, one-time)','Success',NULL,'2026-11-23 22:43:22'),
(45,1,'Employee added','Low Chon Wai · LN-0052','Wordpress · Junior 1 · WordPress','Success','127.0.0.1','2026-11-23 23:05:01'),
(46,1,'Page access changed','C-Level','Departments: off → on','Success','127.0.0.1','2026-11-23 23:25:07'),
(47,1,'Page access changed','C-Level','Designations: off → on','Success','127.0.0.1','2026-11-23 23:25:08'),
(48,1,'Action permission changed','Team lead','Open projects and campaigns: Off → On','Success','127.0.0.1','2026-11-23 23:37:29'),
(49,43,'Created','Project: xxxx','PM: Leon Ong · PIC: Wilson Chia · Designers: Ah Fa · 30/11/2026 → 31/12/2026','Success','127.0.0.1','2026-11-23 23:41:42'),
(50,43,'Template applied','Project: xxxx','Website build · 6 milestones (owner Wilson Chia for now)','Success','127.0.0.1','2026-11-23 23:41:42'),
(51,43,'Members updated','Project: xxxx','+Gan Siong Yi, +Rex, +Chris, +Low Chon Wai','Success','127.0.0.1','2026-11-23 23:43:09'),
(52,12,'Milestone added','Project: Booking system','High priority done (08/12/2026) · stage Features','Success','127.0.0.1','2026-11-23 23:45:26'),
(53,12,'Milestone added','Project: Booking system','xxxxxx (15/12/2026) · stage Integration','Success','127.0.0.1','2026-11-23 23:45:57'),
(54,12,'Task added','Project: Booking system','Design · Adam Koh · due 15/12/2026','Success','127.0.0.1','2026-11-23 23:47:09'),
(55,12,'Created','Campaign: yyyyyyyyyyy','9 features · 27 brand tasks · PM: Ah Fa · PIC: Leon Ong','Success','127.0.0.1','2026-11-24 00:30:12'),
(56,12,'Brand added','Campaign: yyyyyyyyyyy','E9 (VN), EU9 (SG), 77W (SG)','Success','127.0.0.1','2026-11-24 00:53:54'),
(57,12,'Brand added','Campaign: yyyyyyyyyyy','EU9 (MY), DJ8 (MY)','Success','127.0.0.1','2026-11-24 00:54:04'),
(58,12,'Brand added','Campaign: yyyyyyyyyyy','EU9 (VN)','Success','127.0.0.1','2026-11-24 00:54:09'),
(59,3,'Created','Project: ABC','PM: Leon Ong, Winson · PIC: Leon Ong, Joseph, Jun Yee · Designers: Aaron Tan · 30/11/2026 → 17/03/2027','Success','127.0.0.1','2026-11-24 01:06:22'),
(60,12,'Brand task added','Campaign: yyyyyyyyyyy','Turnover Leaderboard · EU9 (VN)','Success','127.0.0.1','2026-11-24 08:20:21'),
(61,12,'Brand task added','Campaign: yyyyyyyyyyy','Mission Board · EU9 (VN)','Success','127.0.0.1','2026-11-24 08:20:26'),
(62,12,'Brand task added','Campaign: yyyyyyyyyyy','Deposit Bonus · EU9 (VN)','Success','127.0.0.1','2026-11-24 08:20:32'),
(63,1,'Feature added','Campaign: yyyyyyyyyyy','Lucky Spin · DJ8 (MY)','Success','127.0.0.1','2026-11-24 17:57:48'),
(64,1,'Feature added','Campaign: yyyyyyyyyyy','Attendance Map · Neko89 (VN), B789 (VN), H5 (VN), EU9 (VN), E9 (VN), EU9 (SG), 77W (SG), EU9 (MY), DJ8 (MY)','Success','127.0.0.1','2026-11-24 17:58:01'),
(65,1,'Feature added','Campaign: yyyyyyyyyyy','Mission Board · E9 (VN), EU9 (SG), 77W (SG), EU9 (MY), DJ8 (MY)','Success','127.0.0.1','2026-11-24 18:00:06'),
(66,1,'Feature added','Campaign: yyyyyyyyyyy','Mission Board · E9 (VN), EU9 (SG), 77W (SG), EU9 (MY), DJ8 (MY)','Success','127.0.0.1','2026-11-24 18:30:00'),
(67,6,'Created','Project: testing','PM: Ah Fa, Leon Ong · PIC: Tang, Gan Siong Yi · Designers: Wilson Chia · 01/12/26 → 31/12/26','Success','127.0.0.1','2026-11-24 19:40:42'),
(68,6,'Template applied','Project: testing','Website build · 6 milestones (owner Gan Siong Yi for now)','Success','127.0.0.1','2026-11-24 19:40:42'),
(69,6,'Started','Project: testing','by Gan Siong Yi (PIC) · Waiting to start → Planning','Success','127.0.0.1','2026-11-24 19:45:28'),
(70,1,'Action permission changed','Team lead','Edit, hold and archive any project or campaign: Off → On','Success','127.0.0.1','2026-11-24 19:48:17'),
(71,1,'Action permission changed','Team lead','Edit project links: Off → On','Success','127.0.0.1','2026-11-24 19:48:29'),
(72,1,'Action permission changed','Team lead','Assign people on any project or campaign: Off → On','Success','127.0.0.1','2026-11-24 19:48:39'),
(73,6,'Task added','Project: testing','Design · James · due 03/12/26','Success','127.0.0.1','2026-11-24 19:49:36'),
(74,6,'Stage moved','Project: testing','Preparation → Foundation (automatic)','Success','127.0.0.1','2026-11-24 19:51:19'),
(75,6,'Stage moved','Project: testing','Preparation → Foundation (automatic)','Success','127.0.0.1','2026-11-24 20:07:46'),
(76,6,'Stage finished early','Project: testing','Preparation → Foundation · 8 days before the due date (03/12/26)','Success','127.0.0.1','2026-11-24 20:07:46'),
(77,6,'Archived','Project: testing','Duplicate or opened by mistake · xxxxxxxxxxx','Success','127.0.0.1','2026-11-24 20:08:43'),
(78,6,'Deleted permanently','Project: testing','xxxxxxxxxxx','Success','127.0.0.1','2026-11-24 20:08:49'),
(79,6,'Created','Project: testing','PM: Ah Fa, Leon Ong · PIC: Tang, Gan Siong Yi · Designers: Wilson Chia, Winson · 01/12/26 → 31/12/26','Success','127.0.0.1','2026-11-24 20:09:14'),
(80,6,'Started','Project: testing','by Gan Siong Yi (PIC) · Waiting to start → Planning','Success','127.0.0.1','2026-11-24 20:09:23'),
(81,6,'Milestone added','Project: testing','Design sign-off (15/12/26) · stage Preparation','Success','127.0.0.1','2026-11-24 20:09:34'),
(82,6,'Task added','Project: testing','Design · James · due 15/12/26','Success','127.0.0.1','2026-11-24 20:09:45'),
(83,6,'Task added','Project: testing','Design · James · due 15/12/26','Success','127.0.0.1','2026-11-24 20:11:07'),
(84,6,'Stage moved','Project: testing','Preparation → Launch and close (automatic)','Success','127.0.0.1','2026-11-24 20:12:37'),
(85,6,'Stage finished early','Project: testing','Preparation → Launch and close · 20 days before the due date (15/12/26)','Success','127.0.0.1','2026-11-24 20:12:37'),
(86,6,'Created','Project: testing2','PM: Ah Fa, Leon Ong · PIC: Tang, Gan Siong Yi · Designers: Wilson Chia · 01/12/26 → 31/12/26','Success','127.0.0.1','2026-11-24 21:39:43'),
(87,6,'Template applied','Project: testing2','Website build · 6 milestones (owner Gan Siong Yi for now)','Success','127.0.0.1','2026-11-24 21:39:43'),
(88,6,'Created','Project: rrrr','PM: Ah Fa · PIC: Tang, Gan Siong Yi · 01/12/26 → 31/12/26','Success','127.0.0.1','2026-11-24 21:48:55'),
(89,6,'Started','Project: rrrr','by Gan Siong Yi (PIC) · Waiting to start → Planning','Success','127.0.0.1','2026-11-24 21:49:20'),
(90,6,'Milestone added','Project: rrrr','Design sign-off (15/12/26) · stage Preparation','Success','127.0.0.1','2026-11-24 21:49:32'),
(91,6,'Started','Project: testing2','by Gan Siong Yi (PIC) · Waiting to start → Planning','Success','127.0.0.1','2026-11-24 21:51:05'),
(92,6,'Task added','Project: testing2','Design · Tang, Low Chon Wai · due 03/12/26','Success','127.0.0.1','2026-11-24 21:53:18'),
(93,1,'Password reset','Low Chon Wai · LN-0052','Reset by Tang; must choose a new one at the next sign-in','Success','127.0.0.1','2026-11-24 21:54:38'),
(94,6,'People & roles updated','Project: testing2','PIC: +Jasper, +Joseph, +Winson, +Yau Long','Success','127.0.0.1','2026-11-24 22:00:22'),
(95,6,'Task added','Project: testing2','Design 12 · Low Chon Wai · due 03/12/26','Success','127.0.0.1','2026-11-24 22:01:49'),
(96,1,'Created','Project: testing112','PM: Ah Fa, Leon Ong · PIC: Tang, Wilson Chia, Winson · Designers: Wilson Chia · 01/12/26 → 31/12/26','Success','127.0.0.1','2026-11-24 22:38:58'),
(97,1,'Archived','Project: testing112','Client cancelled · asdasdasd','Success','127.0.0.1','2026-11-24 22:39:52'),
(98,1,'Deleted permanently','Project: testing112','sadasd','Success','127.0.0.1','2026-11-24 22:39:59'),
(99,1,'Created','Project: dsfsdfsdf','PM: Ah Fa, Leon Ong · PIC: Tang, Ah Fa, Leon Ong, Wilson Chia · Designers: Leon Ong, Wilson Chia · 01/12/26 → 31/12/26','Success','127.0.0.1','2026-11-24 22:45:06'),
(100,1,'Created','Project: fsdasdasda','PM: Ah Fa · PIC: Tang, Leon Ong · Designers: Leon Ong · 01/12/26 → 31/12/26','Success','127.0.0.1','2026-11-24 22:58:31'),
(101,1,'Milestone added','Project: fsdasdasda','asdasda (15/12/26) · stage Preparation','Success','127.0.0.1','2026-11-24 22:59:49'),
(102,1,'Stage moved','Project: testing2','Preparation → Foundation (automatic)','Success','127.0.0.1','2026-11-24 23:01:49'),
(103,1,'Stage finished early','Project: testing2','Preparation → Foundation · 8 days before the due date (03/12/26)','Success','127.0.0.1','2026-11-24 23:01:49'),
(104,1,'Archived','Project: dsfsdfsdf','Client cancelled · Sdasd','Success','127.0.0.1','2026-11-24 23:11:19'),
(105,1,'Deleted permanently','Project: dsfsdfsdf','asdasd','Success','127.0.0.1','2026-11-24 23:11:25'),
(106,1,'Archived','Project: rrrr','Duplicate or opened by mistake · asdasd','Success','127.0.0.1','2026-11-24 23:11:32'),
(107,1,'Deleted permanently','Project: rrrr','asdas','Success','127.0.0.1','2026-11-24 23:11:37'),
(108,1,'Archived','Project: fsdasdasda','Budget or priority changed · asdasd','Success','127.0.0.1','2026-11-24 23:11:44'),
(109,1,'Deleted permanently','Project: fsdasdasda','asdasd','Success','127.0.0.1','2026-11-24 23:11:49'),
(110,1,'Archived','Project: testing2','Duplicate or opened by mistake · asdasdasd','Success','127.0.0.1','2026-11-24 23:11:57'),
(111,1,'Deleted permanently','Project: testing2','asdasd','Success','127.0.0.1','2026-11-24 23:12:01'),
(112,1,'Archived','Project: testing','Duplicate or opened by mistake · asdasd','Success','127.0.0.1','2026-11-24 23:12:08'),
(113,1,'Deleted permanently','Project: testing','asdasd','Success','127.0.0.1','2026-11-24 23:12:12'),
(114,1,'Created','Project: yes','PM: Ah Fa, Wilson Chia · PIC: Tang, Leon Ong · Designers: Wilson Chia · 01/12/26 → 31/12/26','Success','127.0.0.1','2026-11-24 23:13:28'),
(115,1,'Started','Project: yes','by Tang (PIC) · Waiting to start → Planning','Success','127.0.0.1','2026-11-24 23:25:20'),
(116,1,'Milestone added','Project: yes','Design sign-off (15/12/26) · stage Preparation','Success','127.0.0.1','2026-11-24 23:25:38'),
(117,1,'Task added','Project: yes','Design 1 · Low Chon Wai · due 15/12/26','Success','127.0.0.1','2026-11-24 23:25:57'),
(118,1,'Stage moved','Project: yes','Preparation → Integration (automatic)','Success','127.0.0.1','2026-11-24 23:28:59'),
(119,1,'Stage finished early','Project: yes','Preparation → Integration · 20 days before the due date (15/12/26)','Success','127.0.0.1','2026-11-24 23:28:59'),
(120,1,'Archived','Project: yes','Client cancelled · dfgdfg','Success','127.0.0.1','2026-11-24 23:36:44'),
(121,1,'Deleted permanently','Project: yes','sdfsdf','Success','127.0.0.1','2026-11-24 23:36:48'),
(122,1,'Created','Project: yes','PM: Ah Fa · PIC: Tang, Leon Ong · Designers: Leon Ong, Wilson Chia · 01/12/26 → 31/12/26','Success','127.0.0.1','2026-11-24 23:51:41'),
(123,1,'Attached to prerequisite','Project: EU9 SG Booking System','Signed quotation and scope: fingma','Success','127.0.0.1','2026-11-25 00:08:17'),
(124,1,'Prerequisite added','Project: EU9 SG Booking System','Domain name','Success','127.0.0.1','2026-11-25 00:11:00'),
(125,61,'Attached to prerequisite','Project: EU9 SG Booking System','Domain name: figma','Success','127.0.0.1','2026-11-25 00:14:25'),
(126,1,'Prerequisite removed','Project: EU9 SG Booking System','Domain name','Success','127.0.0.1','2026-11-25 00:15:36'),
(127,1,'Archived','Project: yes','Duplicate or opened by mistake · ddddd','Success','127.0.0.1','2026-11-25 00:20:49'),
(128,1,'Restored from the Archive','Project: yes',NULL,'Success','127.0.0.1','2026-11-25 00:20:54'),
(129,1,'Archived','Project: yes','Budget or priority changed · asa','Success','127.0.0.1','2026-11-25 00:20:59'),
(130,1,'Deleted permanently','Project: yes','asas','Success','127.0.0.1','2026-11-25 00:21:03'),
(131,1,'Password reset','Minh Anh · Orchid Lane Holdings','Temporary password; must choose a new one at the next sign-in','Success','127.0.0.1','2026-11-25 00:21:43');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `brand_domains`
--

DROP TABLE IF EXISTS `brand_domains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `brand_domains` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint(20) unsigned NOT NULL,
  `domain` varchar(253) NOT NULL,
  `type` varchar(10) NOT NULL DEFAULT 'Live',
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `expires_on` date DEFAULT NULL,
  `ssl_expires_on` date DEFAULT NULL,
  `registrar` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `brand_domains_domain_unique` (`domain`),
  KEY `brand_domains_brand_id_foreign` (`brand_id`),
  CONSTRAINT `brand_domains_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `brand_domains`
--

LOCK TABLES `brand_domains` WRITE;
/*!40000 ALTER TABLE `brand_domains` DISABLE KEYS */;
/*!40000 ALTER TABLE `brand_domains` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `brands`
--

DROP TABLE IF EXISTS `brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `brands` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint(20) unsigned NOT NULL,
  `name` varchar(60) NOT NULL,
  `region` varchar(4) NOT NULL,
  `site` varchar(253) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `brands_name_region_unique` (`name`,`region`),
  KEY `brands_client_id_foreign` (`client_id`),
  CONSTRAINT `brands_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `brands`
--

LOCK TABLES `brands` WRITE;
/*!40000 ALTER TABLE `brands` DISABLE KEYS */;
INSERT INTO `brands` VALUES
(1,1,'Neko89','VN',NULL,'2026-11-22 01:28:17','2026-11-22 01:28:17'),
(2,1,'B789','VN',NULL,'2026-11-22 01:28:17','2026-11-22 01:28:17'),
(3,1,'H5','VN',NULL,'2026-11-22 01:28:17','2026-11-22 01:28:17'),
(4,2,'EU9','VN',NULL,'2026-11-22 01:28:17','2026-11-22 01:28:17'),
(5,2,'E9','VN',NULL,'2026-11-22 01:28:17','2026-11-22 01:28:17'),
(6,3,'EU9','SG',NULL,'2026-11-22 01:28:17','2026-11-22 01:28:17'),
(7,3,'77W','SG',NULL,'2026-11-22 01:28:17','2026-11-22 01:28:17'),
(8,4,'EU9','MY',NULL,'2026-11-22 01:28:17','2026-11-22 01:28:17'),
(9,4,'DJ8','MY',NULL,'2026-11-22 01:28:17','2026-11-22 01:28:17');
/*!40000 ALTER TABLE `brands` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `campaign_brands`
--

DROP TABLE IF EXISTS `campaign_brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `campaign_brands` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `brand_id` bigint(20) unsigned NOT NULL,
  `go_live_at` datetime DEFAULT NULL,
  `deadline_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campaign_brands_campaign_id_brand_id_unique` (`campaign_id`,`brand_id`),
  KEY `campaign_brands_brand_id_foreign` (`brand_id`),
  CONSTRAINT `campaign_brands_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  CONSTRAINT `campaign_brands_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `campaign_brands`
--

LOCK TABLES `campaign_brands` WRITE;
/*!40000 ALTER TABLE `campaign_brands` DISABLE KEYS */;
INSERT INTO `campaign_brands` VALUES
(19,3,1,'2026-12-15 10:00:00','2026-12-12 18:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(20,3,2,'2026-12-15 10:00:00','2026-12-12 18:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(21,3,3,'2026-12-15 10:00:00','2026-12-12 18:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(22,3,4,'2026-12-19 10:00:00','2026-12-16 18:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(23,3,5,'2026-12-19 10:00:00','2026-12-16 18:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(24,4,6,'2027-01-24 10:00:00','2027-01-20 18:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(25,4,7,'2027-01-24 10:00:00','2027-01-20 18:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(26,4,8,'2027-01-24 10:00:00','2027-01-20 18:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(27,4,9,'2027-01-24 10:00:00','2027-01-20 18:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `campaign_brands` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `campaign_features`
--

DROP TABLE IF EXISTS `campaign_features`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `campaign_features` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `campaign_features_campaign_id_foreign` (`campaign_id`),
  CONSTRAINT `campaign_features_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `campaign_features`
--

LOCK TABLES `campaign_features` WRITE;
/*!40000 ALTER TABLE `campaign_features` DISABLE KEYS */;
INSERT INTO `campaign_features` VALUES
(21,3,'Attendance Map','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(22,3,'Lucky Spin','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(23,3,'Christmas Gift Box','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(24,3,'Turnover Leaderboard','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(25,4,'Red Envelope Rain','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(26,4,'Lucky Draw','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(27,4,'Daily Check-in','2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `campaign_features` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `campaign_members`
--

DROP TABLE IF EXISTS `campaign_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `campaign_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `role` varchar(20) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campaign_members_campaign_id_user_id_role_unique` (`campaign_id`,`user_id`,`role`),
  KEY `campaign_members_user_id_foreign` (`user_id`),
  CONSTRAINT `campaign_members_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `campaign_members`
--

LOCK TABLES `campaign_members` WRITE;
/*!40000 ALTER TABLE `campaign_members` DISABLE KEYS */;
INSERT INTO `campaign_members` VALUES
(7,3,4,'pm','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(8,3,26,'pic','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(9,3,54,'designer','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(10,4,41,'pm','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(11,4,32,'pic','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(12,4,5,'designer','2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `campaign_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `campaign_rollouts`
--

DROP TABLE IF EXISTS `campaign_rollouts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `campaign_rollouts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `campaign_feature_id` bigint(20) unsigned NOT NULL,
  `brand_id` bigint(20) unsigned NOT NULL,
  `pic_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `stage` varchar(20) NOT NULL DEFAULT 'To do',
  `publish_at` datetime DEFAULT NULL,
  `staging_url` varchar(500) DEFAULT NULL,
  `live_url` varchar(500) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `hold_since` date DEFAULT NULL,
  `lived_at` datetime DEFAULT NULL,
  `copied_from_id` bigint(20) unsigned DEFAULT NULL,
  `client_ok_by` bigint(20) unsigned DEFAULT NULL,
  `client_ok_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campaign_rollouts_campaign_feature_id_brand_id_unique` (`campaign_feature_id`,`brand_id`),
  UNIQUE KEY `campaign_rollouts_uuid_unique` (`uuid`),
  KEY `campaign_rollouts_campaign_id_foreign` (`campaign_id`),
  KEY `campaign_rollouts_brand_id_foreign` (`brand_id`),
  KEY `campaign_rollouts_copied_from_id_foreign` (`copied_from_id`),
  KEY `campaign_rollouts_client_ok_by_foreign` (`client_ok_by`),
  KEY `campaign_rollouts_stage_index` (`stage`),
  KEY `campaign_rollouts_pic_id_foreign` (`pic_id`),
  CONSTRAINT `campaign_rollouts_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  CONSTRAINT `campaign_rollouts_campaign_feature_id_foreign` FOREIGN KEY (`campaign_feature_id`) REFERENCES `campaign_features` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_rollouts_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_rollouts_client_ok_by_foreign` FOREIGN KEY (`client_ok_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campaign_rollouts_copied_from_id_foreign` FOREIGN KEY (`copied_from_id`) REFERENCES `campaign_rollouts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campaign_rollouts_pic_id_foreign` FOREIGN KEY (`pic_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=95 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `campaign_rollouts`
--

LOCK TABLES `campaign_rollouts` WRITE;
/*!40000 ALTER TABLE `campaign_rollouts` DISABLE KEYS */;
INSERT INTO `campaign_rollouts` VALUES
(71,'688b1a57-6fee-41a7-a1f9-89d7c113e1bc',3,21,1,26,'Attendance Map','Live','2026-11-22 10:00:00','https://staging.neko89.example/xmas','https://www.neko89.example/xmas',NULL,NULL,'2026-11-22 10:00:00',NULL,55,'2026-11-23 15:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(72,'99bfedb7-c310-4de4-ba2a-6d2ffa041194',3,21,2,26,'Attendance Map','Scheduled','2026-11-28 10:00:00','https://staging.b789.example/xmas',NULL,NULL,NULL,NULL,NULL,55,'2026-11-23 15:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(73,'c267fa83-4c24-44b4-88e6-d78c3552e4af',3,21,3,26,'Attendance Map','Client testing','2026-12-01 10:00:00','https://staging.h5.example/xmas',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(74,'7b4631ed-fa5d-4aa6-b453-cef71022cd7a',3,21,4,26,'Attendance Map','In progress','2026-12-04 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(75,'22dd54f1-f0e0-47f2-9d05-71521bcb02a9',3,22,1,26,'Lucky Spin','In progress','2026-12-05 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(76,'47715d18-4301-4fbe-93ec-f0fdf666a6a4',3,22,2,26,'Lucky Spin','To do','2026-12-07 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(77,'8323ed6c-59e1-4ba8-96b2-079f3ec933d5',3,22,5,26,'Lucky Spin','On hold','2026-12-09 10:00:00',NULL,NULL,'Waiting for the client to confirm the reward budget.','2026-11-23',NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(78,'36ad20de-5b36-4d4a-8b2c-ddfb8819449a',3,23,1,26,'Christmas Gift Box','Client testing','2026-12-02 10:00:00','https://staging.neko89.example/xmas',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(79,'5ab04a44-4a7e-4ae7-a3c9-2006f60d25ce',3,23,3,26,'Christmas Gift Box','To do','2026-12-10 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(80,'d2681c7d-4414-4063-aff9-98b76309be46',3,23,5,26,'Christmas Gift Box','In progress','2026-12-11 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(81,'7208866f-8076-48d3-b555-bf104f073bcc',3,24,2,26,'Turnover Leaderboard','To do','2026-12-13 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(82,'c11eae52-5793-4592-b62c-80e89d383f2d',3,24,4,26,'Turnover Leaderboard','To do','2026-12-15 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(83,'866c6747-1d37-4fd2-9f03-c2da698f72e2',4,25,6,32,'Red Envelope Rain','In progress','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(84,'b0e0f3fb-5f2c-4c44-8f36-ee1e97acdeca',4,25,7,32,'Red Envelope Rain','In progress','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(85,'4aec25f8-f4f1-4436-8bb2-7be646d86e14',4,25,8,32,'Red Envelope Rain','To do','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(86,'aee983b2-0c6f-4f82-a4d1-4b360b8e17b6',4,25,9,32,'Red Envelope Rain','To do','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(87,'9f297833-0456-4d6f-9bf0-418260546980',4,26,6,32,'Lucky Draw','To do','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(88,'828213c6-910b-4ce2-b2d3-7e3826e0f97a',4,26,7,32,'Lucky Draw','To do','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(89,'68372785-9e1c-47d9-8b98-4c89524cf9a4',4,26,8,32,'Lucky Draw','To do','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(90,'ffe4c60c-b63b-4c90-9d20-b5a64adf2800',4,26,9,32,'Lucky Draw','To do','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(91,'0897954e-1ec6-4123-af14-d2795993903b',4,27,6,32,'Daily Check-in','To do','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(92,'6c197342-cde0-4b31-9794-7e82e6762c41',4,27,7,32,'Daily Check-in','To do','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(93,'ff1cd106-2049-4114-acef-c4c3388e5e8f',4,27,8,32,'Daily Check-in','To do','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(94,'1cf53272-9b0a-477a-b4cc-e2779ba6a2d1',4,27,9,32,'Daily Check-in','To do','2027-01-24 10:00:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `campaign_rollouts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `campaigns`
--

DROP TABLE IF EXISTS `campaigns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `campaigns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `priority` varchar(10) NOT NULL DEFAULT 'normal',
  `opened_by` bigint(20) unsigned DEFAULT NULL,
  `opened_on` date NOT NULL,
  `hold_since` date DEFAULT NULL,
  `hold_category` varchar(255) DEFAULT NULL,
  `hold_note` text DEFAULT NULL,
  `hold_until` date DEFAULT NULL,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `prev_status` varchar(20) DEFAULT NULL,
  `archived_on` date DEFAULT NULL,
  `archive_category` varchar(255) DEFAULT NULL,
  `archive_note` text DEFAULT NULL,
  `features_done_by` bigint(20) unsigned DEFAULT NULL,
  `features_done_on` date DEFAULT NULL,
  `features_done_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campaigns_uuid_unique` (`uuid`),
  KEY `campaigns_opened_by_foreign` (`opened_by`),
  KEY `campaigns_features_done_by_foreign` (`features_done_by`),
  KEY `campaigns_status_index` (`status`),
  CONSTRAINT `campaigns_features_done_by_foreign` FOREIGN KEY (`features_done_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campaigns_opened_by_foreign` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `campaigns`
--

LOCK TABLES `campaigns` WRITE;
/*!40000 ALTER TABLE `campaigns` DISABLE KEYS */;
INSERT INTO `campaigns` VALUES
(3,'107ba950-32cd-43c8-86d0-720b97dbdfea','Christmas Event 2026','Christmas and New Year events for the Vietnam brands of Orchid Lane and Silver Junk. Each brand goes live on the date agreed with its client.','2026-11-05','2027-01-04','active','normal',4,'2026-11-03',NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(4,'9a244d8f-8840-41cc-9c07-1d3b898b6184','Lunar New Year 2027','Lunar New Year events for the Singapore and Malaysia brands of Merlion Reach and Straits Play.','2026-12-25','2027-02-28','active','normal',41,'2026-11-24',NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `campaigns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `client_contacts`
--

DROP TABLE IF EXISTS `client_contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `client_contacts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `title` varchar(80) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `client_contacts_user_id_unique` (`user_id`),
  KEY `client_contacts_client_id_foreign` (`client_id`),
  CONSTRAINT `client_contacts_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `client_contacts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `client_contacts`
--

LOCK TABLES `client_contacts` WRITE;
/*!40000 ALTER TABLE `client_contacts` DISABLE KEYS */;
INSERT INTO `client_contacts` VALUES
(1,1,55,'Marketing Lead','2026-11-20 02:07:24','2026-11-20 02:07:24'),
(2,1,56,'Operations Executive','2026-11-20 02:07:24','2026-11-20 02:07:24'),
(3,2,57,'Brand Manager','2026-11-20 02:07:24','2026-11-20 02:07:24'),
(4,3,58,'Product Owner','2026-11-20 02:07:24','2026-11-20 02:07:24'),
(5,3,59,'Compliance','2026-11-20 02:07:24','2026-11-20 02:07:24'),
(6,4,60,'Campaign Manager','2026-11-20 02:07:24','2026-11-20 02:07:24');
/*!40000 ALTER TABLE `client_contacts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clients`
--

DROP TABLE IF EXISTS `clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(10) NOT NULL,
  `name` varchar(150) NOT NULL,
  `account_manager_id` bigint(20) unsigned DEFAULT NULL,
  `note` text DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clients_code_unique` (`code`),
  UNIQUE KEY `clients_name_unique` (`name`),
  KEY `clients_account_manager_id_foreign` (`account_manager_id`),
  CONSTRAINT `clients_account_manager_id_foreign` FOREIGN KEY (`account_manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clients`
--

LOCK TABLES `clients` WRITE;
/*!40000 ALTER TABLE `clients` DISABLE KEYS */;
INSERT INTO `clients` VALUES
(1,'C1','Orchid Lane Holdings',43,'Vietnam merchant group. Weekly call on Tuesdays.','Active','2026-11-20 02:07:24','2026-11-20 02:07:24'),
(2,'C2','Silver Junk Entertainment',43,'Two brands in Vietnam.','Active','2026-11-20 02:07:24','2026-11-20 02:07:24'),
(3,'C3','Merlion Reach Pte Ltd',4,'Singapore. Approvals need their compliance team; allow 2 working days.','Active','2026-11-20 02:07:24','2026-11-20 02:07:24'),
(4,'C4','Straits Play Sdn Bhd',4,'Malaysia. Single PIC.','Active','2026-11-20 02:07:24','2026-11-20 02:07:24');
/*!40000 ALTER TABLE `clients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(80) NOT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'Delivery',
  `color` varchar(9) DEFAULT NULL,
  `head_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_name_unique` (`name`),
  UNIQUE KEY `departments_uuid_unique` (`uuid`),
  KEY `departments_head_id_foreign` (`head_id`),
  CONSTRAINT `departments_head_id_foreign` FOREIGN KEY (`head_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES
(1,'5eed8bc2-aec2-4e55-8399-7428b0fef352','Developer team','Delivery',NULL,NULL,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(2,'6fbdcec9-2886-41b6-b530-9d2768623481','C-Level','Delivery','#0B3B3B',NULL,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(3,'ba508d96-4558-4b1a-a2a2-0285dff298e9','General Manager','Delivery','#0B3B3B',NULL,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(4,'76307f32-25c1-4161-974a-beedce2e164f','Product Team','Delivery','#7A5CC2',NULL,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(5,'6ab301fa-e9aa-4001-abf8-57627aa3f168','External partner','Delivery',NULL,NULL,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(6,'83e92a51-91a2-4792-8539-221e037b1897','Back End','Delivery','#0B5D5E',6,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(7,'806a3ced-dee3-44cd-b897-d0add16aabf8','Front End','Delivery','#C2547A',32,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(8,'c4d660fe-dcce-40bd-b74c-2a65a59ba9c5','General','Delivery','#5B6CB8',NULL,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(9,'709bc77a-fdb4-4f9d-b0ca-47e15d74308f','WordPress','Delivery','#21759B',26,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(10,'9940e4f2-115a-4352-8477-2d670dc3336a','Mobile','Delivery','#D9773A',NULL,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(11,'a8d9702d-8272-4326-b340-533c8b2e0fd2','Admin','Support','#6B7A3A',NULL,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(12,'53c2f4b7-bc1e-4153-9e29-68a7babc2fa2','Customer Service','Support','#B9452B',43,'2026-11-20 02:07:22','2026-11-20 02:07:22'),
(13,'6bc1a60b-3e77-4aab-835b-c009ee46f551','System','Delivery','#3E7CB1',NULL,'2026-11-20 02:07:22','2026-11-20 02:07:22');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `staff_no` varchar(20) DEFAULT NULL,
  `position` varchar(60) DEFAULT NULL,
  `level` varchar(10) DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `reports_to_id` bigint(20) unsigned DEFAULT NULL,
  `employment_type` varchar(20) DEFAULT NULL,
  `status` varchar(20) DEFAULT NULL,
  `joined_on` date DEFAULT NULL,
  `job_description` text DEFAULT NULL,
  `is_partner` tinyint(1) NOT NULL DEFAULT 0,
  `company` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employees_user_id_unique` (`user_id`),
  UNIQUE KEY `employees_staff_no_unique` (`staff_no`),
  KEY `employees_department_id_foreign` (`department_id`),
  KEY `employees_reports_to_id_foreign` (`reports_to_id`),
  CONSTRAINT `employees_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_reports_to_id_foreign` FOREIGN KEY (`reports_to_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES
(1,1,NULL,'System Admin','S2',9,NULL,NULL,NULL,NULL,NULL,0,NULL,'2026-11-20 02:07:22','2026-11-23 22:43:22'),
(2,2,'LN-0001','Chief Executive Officer','CEO',2,NULL,'Permanent','Permanent','2019-01-01',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(3,3,'LN-0002','General Manager','GM',3,2,'Permanent','Permanent','2020-06-08',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(4,4,'LN-0040','Product Lead','S2',4,3,'Permanent','Permanent','2023-04-04',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(5,5,NULL,'Partner (Designer)',NULL,5,NULL,NULL,NULL,NULL,NULL,1,'Designer partner','2026-11-20 02:07:22','2026-11-20 02:07:22'),
(6,6,'LN-0010','Head of Back End','HEAD',6,3,'Permanent','Permanent','2021-10-10',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(7,7,'LN-0011','Senior Backend Developer','S2',6,6,'Permanent','Permanent','2022-03-17',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(8,8,'LN-0013','Backend Developer','S1',6,7,'Permanent','Permanent','2024-01-04',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(9,9,'LN-0017','Backend Developer','J2',6,7,'Permanent','Permanent','2021-09-05',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(10,10,'LN-0033','Frontend Developer','J1',7,33,'Permanent','Permanent','2023-05-09',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(11,11,'LN-0035','Frontend Intern','IN',7,33,'Internship','Internship','2025-03-23',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(12,12,'LN-0003','Software Engineer','S1',8,3,'Permanent','Permanent','2021-11-15',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(13,13,'LN-0004','Software Engineer','J2',8,12,'Permanent','Permanent','2022-04-22',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(14,14,'LN-0005','Software Engineer','S1',8,3,'Permanent','Permanent','2023-09-02',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(15,15,'LN-0006','Software Engineer','J1',8,14,'Permanent','Permanent','2024-02-09',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(16,16,'LN-0007','Full Stack Developer','J1',8,3,'Permanent','Permanent','2025-07-16',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(17,17,'LN-0012','Senior Backend Developer','S2',6,7,'Permanent','Permanent','2023-08-24',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(18,18,'LN-0014','Backend Developer','S1',6,7,'Permanent','Permanent','2025-06-11',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(19,19,'LN-0015','Backend Developer','S1',6,8,'Permanent','Permanent','2019-11-18',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(20,20,'LN-0016','Backend Developer','S1',6,8,'Permanent','Permanent','2020-04-25',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(21,21,'LN-0018','Backend Developer','J2',6,7,'Permanent','Permanent','2022-02-12',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(22,22,'LN-0019','Backend Developer','J2',6,7,'Permanent','Permanent','2023-07-19',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(23,23,'LN-0020','Backend Developer','J2',6,7,'Permanent','Permanent','2024-12-26',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(24,24,'LN-0021','Backend Developer','J2',6,7,'Permanent','Permanent','2025-05-06',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(25,25,'LN-0022','Backend Developer','J1',6,8,'Permanent','Permanent','2019-10-13',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(26,26,'LN-0023','Head of WordPress','HEAD',9,3,'Permanent','Permanent','2020-03-20',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(27,27,'LN-0024','WordPress Developer','S1',9,26,'Contract','Contract','2021-08-27',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(28,28,'LN-0025','WordPress Developer','J1',9,27,'Permanent','Probation','2022-01-07',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(29,29,'LN-0026','WordPress Developer','J1',9,27,'Permanent','Permanent','2023-06-14',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(30,30,'LN-0027','WordPress Intern','IN',9,27,'Internship','Internship','2024-11-21',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(31,31,'LN-0028','IT Support','J1',9,26,'Permanent','Permanent','2025-04-01',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(32,32,'LN-0029','Head of Front End','HEAD',7,3,'Permanent','Permanent','2019-09-08',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(33,33,'LN-0030','Senior Frontend Developer','S2',7,32,'Permanent','Permanent','2020-02-15',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(34,34,'LN-0031','Frontend Developer','S1',7,33,'Permanent','Permanent','2021-07-22',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(35,35,'LN-0032','Frontend Developer','S1',7,33,'Permanent','Permanent','2022-12-02',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(36,36,'LN-0034','Frontend Developer','J1',7,33,'Permanent','Probation','2024-10-16',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(37,37,'LN-0036','Senior Mobile Developer','S2',10,3,'Permanent','Permanent','2019-08-03',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(38,38,'LN-0037','Mobile Developer','S1',10,37,'Permanent','Permanent','2020-01-10',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(39,39,'LN-0038','Mobile Developer','S1',10,37,'Permanent','Permanent','2021-06-17',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(40,40,'LN-0039','Mobile Developer','J2',10,37,'Permanent','Permanent','2022-11-24',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(41,41,'LN-0041','Product Analyst','S1',4,3,'Permanent','Permanent','2024-09-11',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(42,42,'LN-0042','Admin & HR Executive','S1',11,3,'Permanent','Permanent','2025-02-18',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(43,43,'LN-0043','Head of Customer Service','HEAD',12,3,'Permanent','Permanent','2019-07-25',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(44,44,'LN-0044','Customer Service Executive','S1',12,43,'Permanent','Permanent','2020-12-05',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(45,45,'LN-0045','Customer Service Executive','S1',12,43,'Permanent','Permanent','2021-05-12',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(46,46,'LN-0046','Customer Service Executive','J2',12,43,'Permanent','Permanent','2022-10-19',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(47,47,'LN-0047','Customer Service Executive','J2',12,43,'Permanent','Permanent','2023-03-26',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(48,48,'LN-0048','Customer Service Executive','J2',12,43,'Permanent','Permanent','2024-08-06',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(49,49,'LN-0049','Customer Service Executive','J1',12,43,'Permanent','Permanent','2025-01-13',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(50,50,'LN-0050','Customer Service Executive','J1',12,43,'Permanent','Permanent','2019-06-20',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(51,51,'LN-0051','Customer Service Executive','J1',12,43,'Permanent','Permanent','2020-11-27',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(52,52,'LN-0008','System Engineer','S1',13,3,'Permanent','Permanent','2019-12-23',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(53,53,'LN-0009','System Engineer','J1',13,52,'Permanent','Permanent','2020-05-03',NULL,0,NULL,'2026-11-20 02:07:22','2026-11-21 21:34:50'),
(54,54,NULL,'Partner (Designer)',NULL,5,NULL,NULL,NULL,NULL,NULL,1,'Pixelfold Studio','2026-11-20 02:07:22','2026-11-20 02:07:22'),
(55,61,'LN-0052','Wordpress','J1',9,26,'Permanent','Probation','2026-11-24',NULL,0,NULL,'2026-11-23 23:05:01','2026-11-23 23:05:01');
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `feature_library`
--

DROP TABLE IF EXISTS `feature_library`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `feature_library` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_on` date NOT NULL,
  `archived_on` date DEFAULT NULL,
  `archived_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `feature_library_name_unique` (`name`),
  KEY `feature_library_created_by_foreign` (`created_by`),
  KEY `feature_library_archived_by_foreign` (`archived_by`),
  CONSTRAINT `feature_library_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `feature_library_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `feature_library`
--

LOCK TABLES `feature_library` WRITE;
/*!40000 ALTER TABLE `feature_library` DISABLE KEYS */;
INSERT INTO `feature_library` VALUES
(1,'Attendance Map',3,'2026-10-15',NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38'),
(2,'Lucky Spin',3,'2026-10-15',NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38'),
(3,'Christmas Gift Box',3,'2026-10-15',NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38'),
(4,'Turnover Leaderboard',3,'2026-10-15',NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38'),
(5,'Countdown & Lucky Hour',3,'2026-10-15',NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38'),
(6,'Secret Vault (28-day login)',3,'2026-10-15',NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38'),
(7,'Chest Open (CS:GO style)',3,'2026-10-15',NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38'),
(8,'Deposit Bonus',3,'2026-10-15',NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38'),
(9,'Mission Board',3,'2026-10-15',NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38');
/*!40000 ALTER TABLE `feature_library` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_histories`
--

DROP TABLE IF EXISTS `login_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `username` varchar(60) NOT NULL,
  `event` enum('login','login_failed','two_factor_failed','locked','logout') NOT NULL,
  `via_remember` tinyint(1) NOT NULL DEFAULT 0,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `login_histories_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `login_histories_event_created_at_index` (`event`,`created_at`),
  CONSTRAINT `login_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=175 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_histories`
--

LOCK TABLES `login_histories` WRITE;
/*!40000 ALTER TABLE `login_histories` DISABLE KEYS */;
INSERT INTO `login_histories` VALUES
(1,9,'gary','login',0,'127.0.0.1','curl/8.23.0',NULL,'2026-11-20 02:13:04'),
(2,55,'orchid.minhanh','login',0,'127.0.0.1','curl/8.23.0',NULL,'2026-11-20 02:13:06'),
(3,9,'gary','login_failed',0,'127.0.0.1','curl/8.23.0','Wrong password (1 of 5)','2026-11-20 02:13:08'),
(4,10,'ivan','login',0,'127.0.0.1','curl/8.23.0',NULL,'2026-11-20 02:13:09'),
(5,6,'gan.siong.yi','login',0,'127.0.0.1','curl/8.23.0',NULL,'2026-11-20 02:13:35'),
(6,55,'orchid.minhanh','login',0,'127.0.0.1','curl/8.23.0',NULL,'2026-11-20 02:13:36'),
(7,9,'gary','login',0,'127.0.0.1','curl/8.23.0',NULL,'2026-11-20 02:20:00'),
(8,1,'tang','login',0,'127.0.0.1','curl/8.23.0',NULL,'2026-11-20 03:01:40'),
(9,NULL,'zz.nobody.2484710891','login_failed',0,'127.0.0.1','curl/8.23.0','Unknown username','2026-11-20 17:43:09'),
(10,NULL,'zz.nobody.2812718150','login_failed',0,'127.0.0.1','curl/8.23.0','Unknown username','2026-11-20 17:43:10'),
(11,NULL,'zz.nobody.743418260','login_failed',0,'127.0.0.1','curl/8.23.0','Unknown username','2026-11-20 17:43:12'),
(12,NULL,'zz.nobody.2174621159','login_failed',0,'127.0.0.1','curl/8.23.0','Unknown username','2026-11-20 17:43:13'),
(13,NULL,'zz.nobody.1367124654','login_failed',0,'127.0.0.1','curl/8.23.0','Unknown username','2026-11-20 17:43:14'),
(14,NULL,'zz.fake.check6420','login_failed',0,'127.0.0.1','curl/8.23.0','Unknown username','2026-11-20 17:43:26'),
(15,NULL,'zz.fake.check6420','login_failed',0,'127.0.0.1','curl/8.23.0','Unknown username','2026-11-20 17:43:27'),
(16,NULL,'zz.fake.check6420','login_failed',0,'127.0.0.1','curl/8.23.0','Unknown username','2026-11-20 17:43:28'),
(17,NULL,'zz.fake.check6420','login_failed',0,'127.0.0.1','curl/8.23.0','Unknown username','2026-11-20 17:43:29'),
(18,NULL,'zz.fake.check6420','login_failed',0,'127.0.0.1','curl/8.23.0','Unknown username','2026-11-20 17:43:30'),
(19,NULL,'qazwsxedcrfv','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Unknown username','2026-11-20 18:02:21'),
(20,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-20 18:03:34'),
(21,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-20 18:04:33'),
(22,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-20 18:04:38'),
(23,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.6395.1 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-20 18:21:28'),
(24,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.6395.1 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-20 18:31:42'),
(25,NULL,'zz.nobody.check','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX','Unknown username','2026-11-21 20:05:55'),
(26,NULL,'zz.nobody.check','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX','Unknown username','2026-11-21 20:06:04'),
(27,NULL,'zz.nobody.check','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX','Unknown username','2026-11-21 20:06:05'),
(28,NULL,'zz.nobody.check','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX','Unknown username','2026-11-21 20:06:05'),
(29,NULL,'zz.nobody.check','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX','Unknown username','2026-11-21 20:06:06'),
(30,NULL,'zz.nobody.check2','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX','Unknown username','2026-11-21 20:06:48'),
(31,NULL,'zz.nobody.check2','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX','Unknown username','2026-11-21 20:06:49'),
(32,NULL,'zz.nobody.check2','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX','Unknown username','2026-11-21 20:06:50'),
(33,NULL,'zz.nobody.check2','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX','Unknown username','2026-11-21 20:06:50'),
(34,NULL,'zz.nobody.check2','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX','Unknown username','2026-11-21 20:06:51'),
(35,6,'gan.siong.yi','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 20:07:01'),
(36,6,'gan.siong.yi','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 20:07:26'),
(37,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-21 20:13:11'),
(38,NULL,'zz.nobody.check3','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX','Unknown username','2026-11-21 20:13:58'),
(39,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-21 20:17:06'),
(40,6,'gan.siong.yi','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 20:29:26'),
(41,6,'gan.siong.yi','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 20:30:25'),
(42,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-21 20:34:21'),
(43,6,'gan.siong.yi','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 20:41:20'),
(44,6,'gan.siong.yi','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 20:41:53'),
(45,6,'gan.siong.yi','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 20:44:08'),
(46,6,'gan.siong.yi','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 20:44:15'),
(47,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 20:53:44'),
(48,3,'leon.ong','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 20:54:37'),
(49,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36',NULL,'2026-11-21 20:57:47'),
(50,3,'leon.ong','logout',0,'127.0.0.1','Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36',NULL,'2026-11-21 20:58:42'),
(51,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 21:03:37'),
(52,3,'leon.ong','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 21:05:22'),
(53,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36',NULL,'2026-11-21 21:06:18'),
(54,3,'leon.ong','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 21:07:01'),
(55,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36',NULL,'2026-11-21 21:08:46'),
(56,3,'leon.ong','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 21:10:03'),
(57,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-21 21:24:39'),
(58,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1',NULL,'2026-11-21 21:44:20'),
(59,2,'ahfa','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-22 06:40:14'),
(60,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 07:03:25'),
(61,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 17:18:20'),
(62,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 17:52:29'),
(63,55,'orchid.minhanh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 17:53:38'),
(64,55,'orchid.minhanh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 17:54:47'),
(65,1,'tang','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password (1 of 3)','2026-11-22 17:54:57'),
(66,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 17:55:07'),
(67,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 17:57:59'),
(68,55,'orchid.minhanh','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password (1 of 3)','2026-11-22 17:58:12'),
(69,55,'orchid.minhanh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 17:58:18'),
(70,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-22 18:13:26'),
(71,55,'orchid.minhanh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 18:51:31'),
(72,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 18:51:46'),
(73,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 18:54:33'),
(74,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 18:55:53'),
(75,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 19:55:31'),
(76,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 19:56:24'),
(77,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 19:57:04'),
(78,21,'adam.koh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 19:57:10'),
(79,21,'adam.koh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 19:57:27'),
(80,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-22 19:57:53'),
(81,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 19:58:28'),
(82,3,'leon.ong','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 19:58:53'),
(83,12,'wilson.chia','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 19:59:10'),
(84,12,'wilson.chia','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 20:00:45'),
(85,21,'adam.koh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 20:01:00'),
(86,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-22 20:22:07'),
(87,12,'wilson.chia','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-22 20:22:28'),
(88,12,'wilson.chia','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-22 21:38:26'),
(89,21,'adam.koh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 21:38:34'),
(90,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-22 23:14:28'),
(91,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 00:27:25'),
(92,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 00:37:27'),
(93,55,'orchid.minhanh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 00:37:35'),
(94,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-23 00:39:08'),
(95,55,'orchid.minhanh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 00:46:40'),
(96,21,'adam.koh','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password (1 of 3)','2026-11-23 00:47:18'),
(97,21,'adam.koh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 00:47:24'),
(98,21,'adam.koh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 00:55:29'),
(99,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 01:00:13'),
(100,21,'adam.koh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 17:27:43'),
(101,21,'adam.koh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 18:26:10'),
(102,12,'wilson.chia','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 18:26:36'),
(103,12,'wilson.chia','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 18:28:54'),
(104,21,'adam.koh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 18:29:05'),
(105,21,'adam.koh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 18:35:23'),
(106,12,'wilson.chia','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 18:35:37'),
(107,12,'wilson.chia','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 19:20:04'),
(108,21,'adam.koh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 19:20:12'),
(109,12,'wilson.chia','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-23 19:28:09'),
(110,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0',NULL,'2026-11-23 20:10:57'),
(111,21,'adam.koh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 20:13:14'),
(112,55,'orchid.minhanh','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password (1 of 3)','2026-11-23 20:13:22'),
(113,55,'orchid.minhanh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 20:13:28'),
(114,55,'orchid.minhanh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:27:45'),
(115,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:29:05'),
(116,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:33:38'),
(117,43,'angie','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:33:46'),
(118,43,'angie','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:34:08'),
(119,12,'wilson.chia','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:34:15'),
(120,12,'wilson.chia','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:35:00'),
(121,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:35:06'),
(122,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:37:50'),
(123,43,'angie','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:37:55'),
(124,43,'angie','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:44:22'),
(125,12,'wilson.chia','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password (1 of 3)','2026-11-23 23:44:34'),
(126,12,'wilson.chia','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password (2 of 3)','2026-11-23 23:44:40'),
(127,12,'wilson.chia','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-23 23:44:44'),
(128,12,'wilson.chia','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-23 23:48:41'),
(129,21,'adam.koh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-23 23:48:49'),
(130,12,'wilson.chia','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 00:55:12'),
(131,55,'orchid.minhanh','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password (1 of 3)','2026-11-24 00:55:19'),
(132,55,'orchid.minhanh','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','Wrong password (2 of 3)','2026-11-24 00:55:25'),
(133,55,'orchid.minhanh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 00:55:30'),
(134,55,'orchid.minhanh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 00:58:07'),
(135,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 00:58:22'),
(136,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 01:05:15'),
(137,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 01:05:23'),
(138,3,'leon.ong','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 05:20:02'),
(139,12,'wilson.chia','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 05:20:52'),
(140,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-24 08:42:27'),
(141,21,'adam.koh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-24 08:47:02'),
(142,55,'orchid.minhanh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-24 08:47:10'),
(143,3,'leon.ong','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-24 08:51:19'),
(144,55,'orchid.minhanh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-24 08:51:26'),
(145,55,'orchid.minhanh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-24 09:06:52'),
(146,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-24 09:07:04'),
(147,3,'leon.ong','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-24 09:07:09'),
(148,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-24 09:07:23'),
(149,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0',NULL,'2026-11-24 17:18:12'),
(150,3,'leon.ong','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-24 17:18:18'),
(151,55,'orchid.minhanh','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-24 17:23:49'),
(152,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 17:24:56'),
(153,12,'wilson.chia','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0',NULL,'2026-11-24 17:37:07'),
(154,55,'orchid.minhanh','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-24 17:55:54'),
(155,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX',NULL,'2026-11-24 17:56:04'),
(156,9,'gary','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-24 19:08:51'),
(157,1,'tang','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 19:17:59'),
(158,12,'wilson.chia','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 19:18:06'),
(159,12,'wilson.chia','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 19:18:14'),
(160,12,'wilson.chia','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0',NULL,'2026-11-24 19:18:31'),
(161,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0',NULL,'2026-11-24 19:18:41'),
(162,6,'gan.siong.yi','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 19:18:55'),
(163,9,'gary','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-24 19:49:43'),
(164,28,'james','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-24 19:49:52'),
(165,28,'james','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-24 21:39:52'),
(166,3,'leon.ong','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-24 21:40:06'),
(167,3,'leon.ong','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-24 21:40:43'),
(168,NULL,'ah.fa','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Unknown username','2026-11-24 21:40:53'),
(169,2,'ahfa','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-24 21:41:18'),
(170,2,'ahfa','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-24 21:53:41'),
(171,61,'low.low','login_failed',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Wrong password (1 of 3)','2026-11-24 21:54:23'),
(172,61,'low.low','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-11-24 21:54:42'),
(173,6,'gan.siong.yi','logout',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 22:03:30'),
(174,1,'tang','login',0,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-24 22:03:35');
/*!40000 ALTER TABLE `login_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2024_01_01_000000_create_passkeys_table',1),
(5,'2025_08_14_170933_add_two_factor_columns_to_users_table',1),
(6,'2026_11_20_000001_add_pms_fields_to_users_table',1),
(7,'2026_11_20_000002_create_projects_table',1),
(8,'2026_11_20_000003_create_tasks_tables',1),
(9,'2026_11_21_000001_create_access_and_people_tables',2),
(10,'2026_11_21_000002_move_user_profile_to_employees',2),
(11,'2026_11_21_000003_create_auth_security_tables',2),
(12,'2026_11_21_000004_make_user_role_required',3),
(13,'2026_11_21_000005_create_system_settings_and_audit_logs',4),
(14,'2026_11_22_000001_add_job_details_to_employees',5),
(15,'2026_11_22_000002_create_teams_tables',5),
(16,'2026_11_22_000003_create_brands_tables',6),
(17,'2026_11_22_000004_create_templates_tables',7),
(18,'2026_11_22_000005_create_work_tables',7),
(19,'2026_11_24_000001_create_task_time_logs_table',8),
(20,'2026_11_24_000002_add_unblock_requested_at_to_tasks',9),
(21,'2026_11_24_000003_rename_head_role_to_team_lead',10),
(22,'2026_11_24_000004_add_system_maintainer_role',11),
(23,'2026_11_24_000005_add_departments_page',12),
(24,'2026_11_24_000006_remove_system_maintainer_role',13),
(25,'2026_11_25_000001_blocked_tasks_become_flags',14),
(26,'2026_11_25_000002_add_pic_to_campaign_rollouts',14),
(27,'2026_11_25_000003_add_public_uuids',14),
(28,'2026_11_25_000004_add_finished_on_to_milestones',15);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `milestones`
--

DROP TABLE IF EXISTS `milestones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `milestones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `due_date` date NOT NULL,
  `owner_id` bigint(20) unsigned DEFAULT NULL,
  `stage_index` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `finished_on` date DEFAULT NULL,
  `template_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `milestones_project_id_foreign` (`project_id`),
  KEY `milestones_owner_id_foreign` (`owner_id`),
  KEY `milestones_template_id_foreign` (`template_id`),
  CONSTRAINT `milestones_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `milestones_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `milestones_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `project_templates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=81 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `milestones`
--

LOCK TABLES `milestones` WRITE;
/*!40000 ALTER TABLE `milestones` DISABLE KEYS */;
INSERT INTO `milestones` VALUES
(22,11,'Requirements and API access signed off','2026-11-29',6,0,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(23,11,'Sandbox connection working','2026-12-11',6,1,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(24,11,'Deposits and withdrawals live on staging','2026-12-27',6,2,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(25,12,'Data sources agreed','2026-11-27',7,0,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(26,12,'Database and API skeleton','2026-12-07',7,1,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(27,12,'Dashboard screens','2026-12-21',7,2,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(28,13,'Scope and screens agreed','2026-10-31',37,0,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(29,13,'App skeleton and API connection','2026-11-13',37,1,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(30,13,'Login, wallet and promotions screens','2026-12-01',37,2,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(31,13,'Design hand-off for promotions','2026-11-23',37,2,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(32,13,'Payments connected','2026-12-13',37,3,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(33,14,'Booking rules agreed','2026-10-16',33,0,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(34,14,'Calendar and rooms data','2026-10-30',33,1,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(35,14,'Booking pages','2026-11-19',33,2,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(36,14,'Booking engine and payments connected','2026-12-02',33,3,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(37,15,'Rules agreed','2026-10-06',6,0,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(38,15,'Engine core','2026-10-21',6,1,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(39,15,'Back office screens','2026-11-05',6,2,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(40,15,'Connected to the game wallet','2026-11-16',6,3,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(41,15,'User acceptance testing with the client','2026-12-01',6,4,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(42,16,'Sitemap and content agreed','2026-09-26',26,0,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(43,16,'Theme installed','2026-10-11',26,1,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(44,16,'All pages built','2026-10-31',26,2,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(45,16,'Promotion calendar connected','2026-11-11',26,3,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(46,16,'Client sign-off on staging','2026-11-19',26,4,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(47,16,'Go live and hand over','2026-11-24',26,5,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(48,17,'Loyalty rules agreed','2026-11-13',37,0,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(49,17,'Points API','2026-12-05',37,1,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(64,11,'Integration with the wallet and reports','2027-01-02',6,3,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(65,11,'Client testing signed off','2027-01-06',6,4,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(66,11,'Live on production','2027-01-09',6,5,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(67,12,'Connected to live affiliate data','2026-12-25',7,3,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(68,12,'Testing with the VN team','2026-12-29',7,4,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(69,12,'Dashboard live','2027-01-02',7,5,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(70,13,'Testing on iOS and Android','2026-12-18',37,4,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(71,13,'App store release','2026-12-23',37,5,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(72,14,'Testing with the SG team','2026-12-07',33,4,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(73,14,'Booking system live','2026-12-12',33,5,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(74,15,'Live and handed over','2026-12-06',6,5,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(75,17,'Member screens','2026-12-20',37,2,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(76,17,'Connected to the loyalty wallet','2027-01-02',37,3,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(77,17,'Testing with the MY team','2027-01-12',37,4,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20'),
(78,17,'Loyalty app live','2027-01-22',37,5,NULL,NULL,'2026-11-24 22:36:20','2026-11-24 22:36:20');
/*!40000 ALTER TABLE `milestones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `passkeys`
--

DROP TABLE IF EXISTS `passkeys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `passkeys` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `credential_id` varchar(255) NOT NULL,
  `credential` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`credential`)),
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `passkeys_credential_id_unique` (`credential_id`),
  KEY `passkeys_user_id_index` (`user_id`),
  CONSTRAINT `passkeys_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `passkeys`
--

LOCK TABLES `passkeys` WRITE;
/*!40000 ALTER TABLE `passkeys` DISABLE KEYS */;
/*!40000 ALTER TABLE `passkeys` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permission_role`
--

DROP TABLE IF EXISTS `permission_role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `permission_role` (
  `role_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_role_permission_id_foreign` (`permission_id`),
  CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permission_role`
--

LOCK TABLES `permission_role` WRITE;
/*!40000 ALTER TABLE `permission_role` DISABLE KEYS */;
INSERT INTO `permission_role` VALUES
(1,1),
(1,2),
(1,3),
(1,4),
(1,5),
(1,6),
(1,7),
(1,8),
(1,9),
(1,10),
(1,11),
(1,12),
(1,14),
(1,15),
(1,16),
(2,1),
(2,2),
(2,3),
(2,4),
(2,5),
(2,6),
(2,7),
(2,8),
(2,9),
(2,11),
(2,14),
(2,15),
(2,16),
(3,1),
(3,2),
(3,3),
(3,4),
(3,5),
(3,6),
(3,7),
(3,8),
(3,9),
(3,11),
(3,14),
(3,15),
(3,16),
(4,1),
(4,2),
(4,3),
(4,4),
(4,5),
(4,6),
(4,8),
(4,9),
(5,1),
(5,2),
(5,3),
(5,4),
(5,5),
(5,6),
(5,7),
(5,8),
(5,9),
(6,1),
(6,2),
(6,3),
(7,1),
(7,2),
(7,3),
(7,4),
(7,8),
(7,9),
(8,13);
/*!40000 ALTER TABLE `permission_role` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(60) NOT NULL,
  `name` varchar(120) NOT NULL,
  `group` varchar(40) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES
(1,'overview','Overview','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(2,'work','Projects & Campaigns','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(3,'mytasks','My tasks','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(4,'time','Time report','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(5,'clients','Clients','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(6,'templates','Templates','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(7,'employees','Employees','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(8,'teams','Teams','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(9,'orgchart','Organization Chart','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(10,'access','Access Roles','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(11,'audit','Audit log','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(12,'settings','Global Settings','Pages','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(13,'portal','Requirements forms (client portal)','Client','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(14,'manage_all_projects','Plan and review every project','Actions','2026-11-20 02:07:21','2026-11-20 02:07:21'),
(15,'departments','Departments','page','2026-11-23 23:25:07','2026-11-23 23:25:07'),
(16,'designations','Designations','page','2026-11-23 23:25:08','2026-11-23 23:25:08');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prerequisite_files`
--

DROP TABLE IF EXISTS `prerequisite_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `prerequisite_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prerequisite_id` bigint(20) unsigned NOT NULL,
  `kind` varchar(10) NOT NULL,
  `note` varchar(300) DEFAULT NULL,
  `url` varchar(1000) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_size` bigint(20) unsigned DEFAULT NULL,
  `file_mime` varchar(120) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `added_on` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prerequisite_files_uuid_unique` (`uuid`),
  KEY `prerequisite_files_prerequisite_id_foreign` (`prerequisite_id`),
  KEY `prerequisite_files_added_by_foreign` (`added_by`),
  CONSTRAINT `prerequisite_files_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prerequisite_files_prerequisite_id_foreign` FOREIGN KEY (`prerequisite_id`) REFERENCES `prerequisites` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prerequisite_files`
--

LOCK TABLES `prerequisite_files` WRITE;
/*!40000 ALTER TABLE `prerequisite_files` DISABLE KEYS */;
INSERT INTO `prerequisite_files` VALUES
(1,'f866b17e-a536-42f7-903c-47579362dc83',31,'link','fingma','https://figma.com',NULL,NULL,NULL,NULL,1,'2026-11-25','2026-11-25 00:08:17','2026-11-25 00:08:17');
/*!40000 ALTER TABLE `prerequisite_files` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prerequisite_templates`
--

DROP TABLE IF EXISTS `prerequisite_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `prerequisite_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`items`)),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_on` date NOT NULL,
  `archived_on` date DEFAULT NULL,
  `archived_by` bigint(20) unsigned DEFAULT NULL,
  `archive_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prerequisite_templates_name_unique` (`name`),
  KEY `prerequisite_templates_created_by_foreign` (`created_by`),
  KEY `prerequisite_templates_archived_by_foreign` (`archived_by`),
  CONSTRAINT `prerequisite_templates_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prerequisite_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prerequisite_templates`
--

LOCK TABLES `prerequisite_templates` WRITE;
/*!40000 ALTER TABLE `prerequisite_templates` DISABLE KEYS */;
INSERT INTO `prerequisite_templates` VALUES
(1,'Website / app launch','Prepare before development or go-live: domain, servers, certs, accounts, keys.','[\"Domain name\",\"Staging server\",\"Production server + backups\",\"SSL certificate\",\"Git repository & CI\",\"Design assets \\/ Figma\",\"Third-party API keys\",\"App store accounts\",\"Client sign-off on scope\"]',3,'2026-10-20',NULL,NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38'),
(2,'Campaign launch','What a campaign needs before brand tasks can go live.','[\"Brand assets & copy\",\"Promo terms & conditions\",\"Reward budget approved\",\"Translations\",\"Banner sizes per brand\",\"Tracking \\/ UTM links\",\"Client sign-off on mechanics\"]',3,'2026-10-20',NULL,NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38');
/*!40000 ALTER TABLE `prerequisite_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prerequisites`
--

DROP TABLE IF EXISTS `prerequisites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `prerequisites` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned DEFAULT NULL,
  `campaign_id` bigint(20) unsigned DEFAULT NULL,
  `item` varchar(150) NOT NULL,
  `owner_id` bigint(20) unsigned DEFAULT NULL,
  `owner_label` varchar(40) DEFAULT NULL,
  `due_date` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `prerequisites_project_id_foreign` (`project_id`),
  KEY `prerequisites_campaign_id_foreign` (`campaign_id`),
  KEY `prerequisites_owner_id_foreign` (`owner_id`),
  CONSTRAINT `prerequisites_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `prerequisites_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prerequisites_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prerequisites`
--

LOCK TABLES `prerequisites` WRITE;
/*!40000 ALTER TABLE `prerequisites` DISABLE KEYS */;
INSERT INTO `prerequisites` VALUES
(18,10,NULL,'Signed quotation and scope',NULL,'External / client','2026-11-28','Pending',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(19,10,NULL,'Access to the current portal',NULL,'External / client','2026-11-29','Pending',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(20,10,NULL,'Design system files',54,NULL,'2026-12-01','In progress',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(21,11,NULL,'Signed quotation and scope',NULL,'External / client','2026-11-17','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(22,11,NULL,'Brand guide and logo files',NULL,'External / client','2026-11-20','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(23,11,NULL,'Payment provider sandbox account',NULL,'External / client','2026-11-27','In progress',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(24,11,NULL,'Firewall whitelist for the provider',6,NULL,'2026-11-28','Pending',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(25,12,NULL,'Signed quotation and scope',NULL,'External / client','2026-11-17','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(26,12,NULL,'Brand guide and logo files',NULL,'External / client','2026-11-20','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(27,12,NULL,'Affiliate list export from the client',NULL,'External / client','2026-11-23','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(28,13,NULL,'Signed quotation and scope',NULL,'External / client','2026-11-17','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(29,13,NULL,'Brand guide and logo files',NULL,'External / client','2026-11-20','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(30,13,NULL,'App store developer accounts',NULL,'External / client','2026-11-05','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(31,14,NULL,'Signed quotation and scope',NULL,'External / client','2026-11-17','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(32,14,NULL,'Brand guide and logo files',NULL,'External / client','2026-11-20','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(33,15,NULL,'Signed quotation and scope',NULL,'External / client','2026-11-17','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(34,15,NULL,'Brand guide and logo files',NULL,'External / client','2026-11-20','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(35,16,NULL,'Signed quotation and scope',NULL,'External / client','2026-11-17','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(36,16,NULL,'Brand guide and logo files',NULL,'External / client','2026-11-20','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(37,17,NULL,'Signed quotation and scope',NULL,'External / client','2026-11-17','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(38,17,NULL,'Brand guide and logo files',NULL,'External / client','2026-11-20','Done',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `prerequisites` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_members`
--

DROP TABLE IF EXISTS `project_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `role` varchar(20) NOT NULL,
  `confirmation` varchar(20) NOT NULL DEFAULT 'accepted',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_members_project_id_user_id_role_unique` (`project_id`,`user_id`,`role`),
  KEY `project_members_user_id_foreign` (`user_id`),
  CONSTRAINT `project_members_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=113 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_members`
--

LOCK TABLES `project_members` WRITE;
/*!40000 ALTER TABLE `project_members` DISABLE KEYS */;
INSERT INTO `project_members` VALUES
(42,10,4,'pm','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(43,10,32,'pic','pending','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(44,10,54,'designer','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(45,11,41,'pm','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(46,11,6,'pic','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(47,12,4,'pm','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(48,12,7,'pic','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(49,13,41,'pm','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(50,13,37,'pic','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(51,13,5,'designer','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(52,14,4,'pm','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(53,14,33,'pic','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(54,14,54,'designer','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(55,15,41,'pm','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(56,15,6,'pic','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(57,16,4,'pm','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(58,16,26,'pic','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(59,16,5,'designer','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(60,17,41,'pm','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(61,17,37,'pic','accepted','2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `project_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_templates`
--

DROP TABLE IF EXISTS `project_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `milestones` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`milestones`)),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_on` date NOT NULL,
  `archived_on` date DEFAULT NULL,
  `archived_by` bigint(20) unsigned DEFAULT NULL,
  `archive_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_templates_name_unique` (`name`),
  KEY `project_templates_created_by_foreign` (`created_by`),
  KEY `project_templates_archived_by_foreign` (`archived_by`),
  CONSTRAINT `project_templates_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `project_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_templates`
--

LOCK TABLES `project_templates` WRITE;
/*!40000 ALTER TABLE `project_templates` DISABLE KEYS */;
INSERT INTO `project_templates` VALUES
(1,'Website build','A company or marketing website: design, setup, pages, connect, test, launch.','[{\"name\":\"Design sign-off\",\"stage\":0,\"at\":0.08,\"tasks\":[[\"Collect client content\",6],[\"Sitemap and wireframes\",12]]},{\"name\":\"Project setup\",\"stage\":1,\"at\":0.18,\"tasks\":[[\"Repository and environments\",4],[\"Database schema\",8]]},{\"name\":\"Core pages\",\"stage\":2,\"at\":0.5,\"tasks\":[[\"Page templates\",16],[\"Backend API\",20],[\"CMS setup\",8]]},{\"name\":\"Connect and content\",\"stage\":3,\"at\":0.7,\"tasks\":[[\"Connect front end and back end\",12],[\"Add the content\",8],[\"Internal code review\",6]]},{\"name\":\"Testing and fixes\",\"stage\":4,\"at\":0.86,\"tasks\":[[\"Internal testing\",10],[\"Bug fixing\",12],[\"Client testing support\",6]]},{\"name\":\"Go-live\",\"stage\":5,\"at\":0.97,\"tasks\":[[\"Deploy to live\",4],[\"Handover documents\",6]]}]',2,'2026-10-20',NULL,NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38'),
(2,'Mobile app','A mobile app with a back end: screens, API, integration, testing and release.','[{\"name\":\"Screens approved\",\"stage\":0,\"at\":0.1,\"tasks\":[[\"App flow and screens\",16],[\"Client approval of screens\",4]]},{\"name\":\"App and API base\",\"stage\":1,\"at\":0.22,\"tasks\":[[\"App project setup\",6],[\"API and database base\",14]]},{\"name\":\"Main features\",\"stage\":2,\"at\":0.55,\"tasks\":[[\"Login and profile\",14],[\"Core screens\",24],[\"Push notifications\",10]]},{\"name\":\"Integration\",\"stage\":3,\"at\":0.72,\"tasks\":[[\"Connect app to API\",12],[\"Internal code review\",6]]},{\"name\":\"Testing and fixes\",\"stage\":4,\"at\":0.88,\"tasks\":[[\"Device testing\",12],[\"Bug fixing\",14]]},{\"name\":\"Store release\",\"stage\":5,\"at\":0.97,\"tasks\":[[\"Submit to the stores\",6],[\"Handover documents\",4]]}]',2,'2026-10-20',NULL,NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38'),
(3,'WordPress migration','Move an existing site to a new WordPress setup with content and redirects.','[{\"name\":\"Audit and plan\",\"stage\":0,\"at\":0.1,\"tasks\":[[\"Audit the current site\",8],[\"Migration plan\",4]]},{\"name\":\"New site base\",\"stage\":1,\"at\":0.25,\"tasks\":[[\"Install and configure WordPress\",6],[\"Theme setup\",10]]},{\"name\":\"Content and plugins\",\"stage\":2,\"at\":0.55,\"tasks\":[[\"Move the content\",16],[\"Plugins and forms\",8]]},{\"name\":\"Checks\",\"stage\":4,\"at\":0.85,\"tasks\":[[\"Redirects and SEO check\",6],[\"Cross-browser testing\",6]]},{\"name\":\"Go-live\",\"stage\":5,\"at\":0.97,\"tasks\":[[\"Switch the domain\",3],[\"Handover and training\",4]]}]',3,'2026-10-27',NULL,NULL,NULL,'2026-11-22 06:36:38','2026-11-22 06:36:38');
/*!40000 ALTER TABLE `project_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `client_name` varchar(255) DEFAULT NULL,
  `client_id` bigint(20) unsigned DEFAULT NULL,
  `template_id` bigint(20) unsigned DEFAULT NULL,
  `description` text DEFAULT NULL,
  `departments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`departments`)),
  `stage` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `dev_stage` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `prev_status` varchar(20) DEFAULT NULL,
  `priority` varchar(10) NOT NULL DEFAULT 'normal',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `opened_by` bigint(20) unsigned DEFAULT NULL,
  `opened_on` date DEFAULT NULL,
  `closed_on` date DEFAULT NULL,
  `hold_since` date DEFAULT NULL,
  `hold_category` varchar(255) DEFAULT NULL,
  `hold_note` text DEFAULT NULL,
  `hold_until` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `archived_on` date DEFAULT NULL,
  `archive_category` varchar(255) DEFAULT NULL,
  `archive_note` text DEFAULT NULL,
  `features_done_by` bigint(20) unsigned DEFAULT NULL,
  `features_done_on` date DEFAULT NULL,
  `features_done_note` text DEFAULT NULL,
  `close_note` text DEFAULT NULL,
  `live_on` date DEFAULT NULL,
  `skipped_stages` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`skipped_stages`)),
  PRIMARY KEY (`id`),
  UNIQUE KEY `projects_uuid_unique` (`uuid`),
  KEY `projects_opened_by_foreign` (`opened_by`),
  KEY `projects_status_index` (`status`),
  KEY `projects_client_id_foreign` (`client_id`),
  KEY `projects_template_id_foreign` (`template_id`),
  KEY `projects_features_done_by_foreign` (`features_done_by`),
  CONSTRAINT `projects_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_features_done_by_foreign` FOREIGN KEY (`features_done_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_opened_by_foreign` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `project_templates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES
(10,'b3a18786-b09e-48a6-b731-0085b116c48c','Neko89 Member Portal Revamp','Orchid Lane Holdings',1,1,'A new member portal for Neko89: sign-in, profile, deposit history and VIP levels, on the new design system.','[\"Front End\",\"Back End\"]',1,0,'active',0,NULL,'normal','2026-11-30','2027-02-08',4,'2026-11-24',NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),
(11,'3b2bd5fb-8a16-4884-bbde-20321ce5cf8c','B789 Payment Gateway Upgrade','Orchid Lane Holdings',1,NULL,'Move B789 deposits and withdrawals to the new payment provider, with automatic reconciliation.','[\"Back End\"]',3,0,'active',0,NULL,'urgent','2026-11-21','2027-01-09',41,'2026-11-19',NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),
(12,'057a0bec-a42f-453c-8556-1363cfedf937','EU9 VN Affiliate Dashboard','Silver Junk Entertainment',2,NULL,'A dashboard for EU9 Vietnam affiliates: sign-ups, deposits and commission per day, with CSV export.','[\"Back End\",\"Front End\"]',4,0,'active',0,NULL,'normal','2026-11-11','2027-01-04',4,'2026-11-09',NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),
(13,'d7fb5f14-43b8-4266-9843-e643e670843a','E9 Mobile App 2.0','Silver Junk Entertainment',2,NULL,'Version 2 of the E9 app for Android and iOS: OTP login, wallet, promotions and push notifications.','[\"Mobile\",\"Back End\"]',4,1,'active',0,NULL,'normal','2026-10-21','2026-12-25',41,'2026-10-18',NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),
(14,'4b8439c8-af00-4946-af8d-d3236afc8417','EU9 SG Booking System','Merlion Reach Pte Ltd',3,NULL,'Online booking for EU9 Singapore VIP events: calendar, payment and email confirmations.','[\"Front End\",\"Back End\"]',4,2,'active',0,NULL,'normal','2026-10-06','2026-12-15',4,'2026-10-04',NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),
(15,'4671b0f3-d420-41ad-8a54-4bf223cba35c','77W Promotion Engine','Merlion Reach Pte Ltd',3,NULL,'Rules engine for 77W promotions: eligibility, rewards and limits, managed from the back office.','[\"Back End\"]',4,3,'active',0,NULL,'normal','2026-09-26','2026-12-07',41,'2026-09-24',NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),
(16,'e4b79812-239a-4e2b-8091-8c2936c39122','DJ8 Website Relaunch','Straits Play Sdn Bhd',4,NULL,'New DJ8 Malaysia website on WordPress: new theme, faster pages and the promotion calendar.','[\"WordPress\"]',4,4,'active',0,NULL,'normal','2026-09-16','2026-11-27',4,'2026-09-14',NULL,NULL,NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-23',NULL),
(17,'44d80b63-e02c-4c0c-8758-6cf8b30f9edb','EU9 MY Loyalty App','Straits Play Sdn Bhd',4,NULL,'Loyalty points app for EU9 Malaysia members.','[\"Mobile\"]',4,0,'paused',0,NULL,'low','2026-11-05','2027-01-24',41,'2026-11-03',NULL,'2026-11-20','Client asked to pause','Straits Play is changing its loyalty rules. Restart when the new rules are signed.','2026-12-09','2026-11-24 18:55:16','2026-11-24 18:55:16',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `remember_tokens`
--

DROP TABLE IF EXISTS `remember_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `remember_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remember_tokens_token_hash_unique` (`token_hash`),
  KEY `remember_tokens_user_id_expires_at_index` (`user_id`,`expires_at`),
  CONSTRAINT `remember_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `remember_tokens`
--

LOCK TABLES `remember_tokens` WRITE;
/*!40000 ALTER TABLE `remember_tokens` DISABLE KEYS */;
INSERT INTO `remember_tokens` VALUES
(1,10,'4c224af1ca31683425844259757f6ddfaf24a92b739011666c62c7af7b7398b7','127.0.0.1','curl/8.23.0',NULL,'2026-12-20 10:13:09','2026-11-20 02:13:09','2026-11-20 02:13:09');
/*!40000 ALTER TABLE `remember_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(40) NOT NULL,
  `name` varchar(80) NOT NULL,
  `account_type` enum('employee','client') NOT NULL,
  `requires_two_factor` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES
(1,'sysadmin','System Admin','employee',0,'2026-11-20 02:07:21','2026-11-23 00:56:07'),
(2,'ceo','C-Level','employee',0,'2026-11-20 02:07:21','2026-11-23 01:07:39'),
(3,'gm','General Manager','employee',0,'2026-11-20 02:07:21','2026-11-20 02:07:21'),
(4,'prod','Product Team','employee',0,'2026-11-20 02:07:21','2026-11-23 01:07:42'),
(5,'head','Team lead','employee',0,'2026-11-20 02:07:21','2026-11-20 02:07:21'),
(6,'partner','Partner','employee',0,'2026-11-20 02:07:21','2026-11-20 02:07:21'),
(7,'staff','Staff','employee',0,'2026-11-20 02:07:21','2026-11-20 02:07:21'),
(8,'client','Client','client',0,'2026-11-20 02:07:21','2026-11-20 02:07:21');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rollout_logs`
--

DROP TABLE IF EXISTS `rollout_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rollout_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `rollout_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `text` varchar(500) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rollout_logs_rollout_id_foreign` (`rollout_id`),
  KEY `rollout_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `rollout_logs_rollout_id_foreign` FOREIGN KEY (`rollout_id`) REFERENCES `campaign_rollouts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rollout_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=87 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rollout_logs`
--

LOCK TABLES `rollout_logs` WRITE;
/*!40000 ALTER TABLE `rollout_logs` DISABLE KEYS */;
INSERT INTO `rollout_logs` VALUES
(55,71,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(56,71,26,'To do → Live','2026-11-23 02:00:00','2026-11-23 02:00:00'),
(57,72,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(58,72,26,'To do → Scheduled','2026-11-23 02:00:00','2026-11-23 02:00:00'),
(59,73,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(60,73,26,'To do → Client testing','2026-11-23 02:00:00','2026-11-23 02:00:00'),
(61,74,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(62,74,26,'To do → In progress','2026-11-23 02:00:00','2026-11-23 02:00:00'),
(63,75,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(64,75,26,'To do → In progress','2026-11-23 02:00:00','2026-11-23 02:00:00'),
(65,76,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(66,77,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(67,77,26,'To do → On hold','2026-11-23 02:00:00','2026-11-23 02:00:00'),
(68,78,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(69,78,26,'To do → Client testing','2026-11-23 02:00:00','2026-11-23 02:00:00'),
(70,79,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(71,80,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(72,80,26,'To do → In progress','2026-11-23 02:00:00','2026-11-23 02:00:00'),
(73,81,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(74,82,4,'Created','2026-11-03 02:00:00','2026-11-03 02:00:00'),
(75,83,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00'),
(76,84,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00'),
(77,85,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00'),
(78,86,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00'),
(79,87,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00'),
(80,88,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00'),
(81,89,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00'),
(82,90,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00'),
(83,91,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00'),
(84,92,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00'),
(85,93,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00'),
(86,94,41,'Created','2026-11-24 02:00:00','2026-11-24 02:00:00');
/*!40000 ALTER TABLE `rollout_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rollout_requirements`
--

DROP TABLE IF EXISTS `rollout_requirements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rollout_requirements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `rollout_id` bigint(20) unsigned NOT NULL,
  `version` smallint(5) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`fields`)),
  `copied_from_rollout_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rollout_requirements_rollout_id_version_unique` (`rollout_id`,`version`),
  KEY `rollout_requirements_user_id_foreign` (`user_id`),
  KEY `rollout_requirements_copied_from_rollout_id_foreign` (`copied_from_rollout_id`),
  CONSTRAINT `rollout_requirements_copied_from_rollout_id_foreign` FOREIGN KEY (`copied_from_rollout_id`) REFERENCES `campaign_rollouts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `rollout_requirements_rollout_id_foreign` FOREIGN KEY (`rollout_id`) REFERENCES `campaign_rollouts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rollout_requirements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rollout_requirements`
--

LOCK TABLES `rollout_requirements` WRITE;
/*!40000 ALTER TABLE `rollout_requirements` DISABLE KEYS */;
INSERT INTO `rollout_requirements` VALUES
(6,71,1,55,'{\"objective\":\"Bring players back every day of December and raise deposits in the last two weeks.\",\"mechanics\":\"Players log in each day to open one box on the map. Seven boxes in a row unlock the gift box.\",\"period\":\"1\\/12 10:00 \\u2013 31\\/12 23:59 (GMT+7)\",\"rewards\":\"Daily: 5,000 VND free credit. Gift box: 200,000 VND. Budget 80,000,000 VND.\",\"audience\":\"All members level 2 and above\",\"languages\":\"Vietnamese and English\",\"assets\":\"Banners 1920\\u00d7600 and 750\\u00d7400, icons in the shared folder.\",\"notes\":\"One reward per player per day.\"}',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(7,72,1,55,'{\"objective\":\"Bring players back every day of December and raise deposits in the last two weeks.\",\"mechanics\":\"Players log in each day to open one box on the map. Seven boxes in a row unlock the gift box.\",\"period\":\"1\\/12 10:00 \\u2013 31\\/12 23:59 (GMT+7)\",\"rewards\":\"Daily: 5,000 VND free credit. Gift box: 200,000 VND. Budget 80,000,000 VND.\",\"audience\":\"All members level 2 and above\",\"languages\":\"Vietnamese and English\",\"assets\":\"Banners 1920\\u00d7600 and 750\\u00d7400, icons in the shared folder.\",\"notes\":\"One reward per player per day.\"}',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(8,73,1,55,'{\"objective\":\"Bring players back every day of December and raise deposits in the last two weeks.\",\"mechanics\":\"Players log in each day to open one box on the map. Seven boxes in a row unlock the gift box.\",\"period\":\"1\\/12 10:00 \\u2013 31\\/12 23:59 (GMT+7)\",\"rewards\":\"Daily: 5,000 VND free credit. Gift box: 200,000 VND. Budget 80,000,000 VND.\",\"audience\":\"All members level 2 and above\",\"languages\":\"Vietnamese and English\",\"assets\":\"Banners 1920\\u00d7600 and 750\\u00d7400, icons in the shared folder.\",\"notes\":\"One reward per player per day.\"}',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(9,74,1,57,'{\"objective\":\"Bring players back every day of December and raise deposits in the last two weeks.\",\"mechanics\":\"Players log in each day to open one box on the map. Seven boxes in a row unlock the gift box.\",\"period\":\"1\\/12 10:00 \\u2013 31\\/12 23:59 (GMT+7)\",\"rewards\":\"Daily: 5,000 VND free credit. Gift box: 200,000 VND. Budget 80,000,000 VND.\",\"audience\":\"All members level 2 and above\",\"languages\":\"Vietnamese and English\",\"assets\":\"Banners 1920\\u00d7600 and 750\\u00d7400, icons in the shared folder.\",\"notes\":\"One reward per player per day.\"}',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(10,75,1,55,'{\"objective\":\"Bring players back every day of December and raise deposits in the last two weeks.\",\"mechanics\":\"Players log in each day to open one box on the map. Seven boxes in a row unlock the gift box.\",\"period\":\"1\\/12 10:00 \\u2013 31\\/12 23:59 (GMT+7)\",\"rewards\":\"Daily: 5,000 VND free credit. Gift box: 200,000 VND. Budget 80,000,000 VND.\",\"audience\":\"All members level 2 and above\",\"languages\":\"Vietnamese and English\",\"assets\":\"Banners 1920\\u00d7600 and 750\\u00d7400, icons in the shared folder.\",\"notes\":\"One reward per player per day.\"}',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(11,77,1,57,'{\"objective\":\"Bring players back every day of December and raise deposits in the last two weeks.\",\"mechanics\":\"Players log in each day to open one box on the map. Seven boxes in a row unlock the gift box.\",\"period\":\"1\\/12 10:00 \\u2013 31\\/12 23:59 (GMT+7)\",\"rewards\":\"Daily: 5,000 VND free credit. Gift box: 200,000 VND. Budget 80,000,000 VND.\",\"audience\":\"All members level 2 and above\",\"languages\":\"Vietnamese and English\",\"assets\":\"Banners 1920\\u00d7600 and 750\\u00d7400, icons in the shared folder.\",\"notes\":\"One reward per player per day.\"}',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(12,78,1,55,'{\"objective\":\"Bring players back every day of December and raise deposits in the last two weeks.\",\"mechanics\":\"Players log in each day to open one box on the map. Seven boxes in a row unlock the gift box.\",\"period\":\"1\\/12 10:00 \\u2013 31\\/12 23:59 (GMT+7)\",\"rewards\":\"Daily: 5,000 VND free credit. Gift box: 200,000 VND. Budget 80,000,000 VND.\",\"audience\":\"All members level 2 and above\",\"languages\":\"Vietnamese and English\",\"assets\":\"Banners 1920\\u00d7600 and 750\\u00d7400, icons in the shared folder.\",\"notes\":\"One reward per player per day.\"}',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(13,80,1,57,'{\"objective\":\"Bring players back every day of December and raise deposits in the last two weeks.\",\"mechanics\":\"Players log in each day to open one box on the map. Seven boxes in a row unlock the gift box.\",\"period\":\"1\\/12 10:00 \\u2013 31\\/12 23:59 (GMT+7)\",\"rewards\":\"Daily: 5,000 VND free credit. Gift box: 200,000 VND. Budget 80,000,000 VND.\",\"audience\":\"All members level 2 and above\",\"languages\":\"Vietnamese and English\",\"assets\":\"Banners 1920\\u00d7600 and 750\\u00d7400, icons in the shared folder.\",\"notes\":\"One reward per player per day.\"}',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00'),
(14,82,1,57,'{\"objective\":\"Bring players back every day of December and raise deposits in the last two weeks.\",\"mechanics\":\"Players log in each day to open one box on the map. Seven boxes in a row unlock the gift box.\",\"period\":\"1\\/12 10:00 \\u2013 31\\/12 23:59 (GMT+7)\",\"rewards\":\"Daily: 5,000 VND free credit. Gift box: 200,000 VND. Budget 80,000,000 VND.\",\"audience\":\"All members level 2 and above\",\"languages\":\"Vietnamese and English\",\"assets\":\"Banners 1920\\u00d7600 and 750\\u00d7400, icons in the shared folder.\",\"notes\":\"One reward per player per day.\"}',NULL,'2026-11-15 03:00:00','2026-11-15 03:00:00');
/*!40000 ALTER TABLE `rollout_requirements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rollout_user`
--

DROP TABLE IF EXISTS `rollout_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rollout_user` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `rollout_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rollout_user_rollout_id_user_id_unique` (`rollout_id`,`user_id`),
  KEY `rollout_user_user_id_foreign` (`user_id`),
  CONSTRAINT `rollout_user_rollout_id_foreign` FOREIGN KEY (`rollout_id`) REFERENCES `campaign_rollouts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rollout_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rollout_user`
--

LOCK TABLES `rollout_user` WRITE;
/*!40000 ALTER TABLE `rollout_user` DISABLE KEYS */;
INSERT INTO `rollout_user` VALUES
(23,71,28,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(24,71,54,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(25,72,29,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(26,73,27,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(27,74,28,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(28,75,29,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(29,75,54,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(30,77,27,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(31,78,28,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(32,80,61,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(33,83,10,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(34,83,34,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(35,84,10,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(36,84,34,'2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `rollout_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_logs`
--

DROP TABLE IF EXISTS `security_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `security_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  `event` varchar(60) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `detail` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `security_logs_actor_id_foreign` (`actor_id`),
  KEY `security_logs_user_id_created_at_index` (`user_id`,`created_at`),
  CONSTRAINT `security_logs_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `security_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_logs`
--

LOCK TABLES `security_logs` WRITE;
/*!40000 ALTER TABLE `security_logs` DISABLE KEYS */;
INSERT INTO `security_logs` VALUES
(1,7,7,'password_reset_requested','127.0.0.1','Reset link emailed','2026-11-20 02:13:23'),
(2,7,7,'password_reset','127.0.0.1','Password reset with an emailed link','2026-11-20 02:13:25'),
(3,1,1,'two_factor_disabled','127.0.0.1',NULL,'2026-11-20 18:09:13'),
(4,1,1,'two_factor_disabled','127.0.0.1',NULL,'2026-11-20 18:14:38'),
(5,1,1,'two_factor_disabled','127.0.0.1',NULL,'2026-11-20 18:15:56'),
(6,1,1,'two_factor_disabled','127.0.0.1',NULL,'2026-11-20 18:16:11'),
(7,1,1,'two_factor_disabled','127.0.0.1',NULL,'2026-11-20 18:19:16'),
(8,1,1,'two_factor_disabled','127.0.0.1',NULL,'2026-11-20 18:21:36'),
(9,1,1,'two_factor_disabled','127.0.0.1',NULL,'2026-11-20 18:28:09'),
(10,1,1,'two_factor_enabled','127.0.0.1','Authenticator app confirmed','2026-11-20 18:28:53'),
(11,1,1,'two_factor_disabled','127.0.0.1',NULL,'2026-11-21 20:15:57'),
(12,1,1,'two_factor_enabled','127.0.0.1','Authenticator app confirmed','2026-11-21 20:16:44'),
(13,11,3,'account_switched_off','127.0.0.1','Switched off in Employees by Leon Ong','2026-11-21 20:54:06'),
(14,11,3,'account_switched_on','127.0.0.1','Switched on in Employees by Leon Ong','2026-11-21 20:54:12'),
(15,55,1,'password_reset_by_admin','127.0.0.1','Reset in Clients by Tang','2026-11-22 07:16:59'),
(16,55,1,'password_reset_by_admin','127.0.0.1','Reset in Clients by Tang','2026-11-22 17:52:13'),
(17,55,55,'password_changed','127.0.0.1','Chose own password at first sign-in','2026-11-22 17:54:07'),
(18,28,1,'account_switched_off','127.0.0.1','Switched off in Employees by Tang','2026-11-22 19:28:02'),
(19,28,1,'account_switched_on','127.0.0.1','Switched on in Employees by Tang','2026-11-22 19:28:03'),
(20,55,1,'password_reset_by_admin','127.0.0.1','Reset in Clients by Tang','2026-11-23 00:37:05'),
(21,55,55,'password_changed','127.0.0.1','Chose own password at first sign-in','2026-11-23 00:38:26'),
(22,55,55,'other_devices_signed_out','127.0.0.1',NULL,'2026-11-23 00:46:35'),
(23,1,1,'two_factor_disabled','127.0.0.1',NULL,'2026-11-23 00:56:23'),
(24,61,1,'password_reset_by_admin','127.0.0.1','Reset in Employees by Tang','2026-11-24 21:54:38'),
(25,61,61,'password_changed','127.0.0.1','Chose own password at first sign-in','2026-11-24 21:54:50'),
(26,55,1,'password_reset_by_admin','127.0.0.1','Reset in Clients by Tang','2026-11-25 00:21:43');
/*!40000 ALTER TABLE `security_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `system_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(60) NOT NULL,
  `value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`value`)),
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `system_settings_key_unique` (`key`),
  KEY `system_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `system_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES
(1,'two_factor_enabled','true',1,'2026-11-20 03:01:37','2026-11-23 00:56:31'),
(2,'session_timeout','480',1,'2026-11-20 03:01:37','2026-11-23 01:07:29'),
(3,'employee_number','{\"next\":53,\"digits\":4,\"pattern\":\"LN-{seq}\"}',1,'2026-11-20 03:01:37','2026-11-23 23:05:01'),
(4,'action_permissions','{\"open\":{\"head\":1},\"editwork\":{\"head\":1},\"links\":{\"head\":1},\"assign\":{\"head\":1}}',1,'2026-11-23 23:37:29','2026-11-24 19:48:39');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_delays`
--

DROP TABLE IF EXISTS `task_delays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_delays` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `task_id` bigint(20) unsigned DEFAULT NULL,
  `task_name` varchar(255) DEFAULT NULL,
  `responsible_id` bigint(20) unsigned DEFAULT NULL,
  `responsible_label` varchar(255) DEFAULT NULL,
  `cause` varchar(255) NOT NULL,
  `happened_on` date NOT NULL,
  `days_lost` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `note` text NOT NULL,
  `affected_user_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`affected_user_ids`)),
  `recorded_by` bigint(20) unsigned NOT NULL,
  `is_open` tinyint(1) NOT NULL DEFAULT 1,
  `closed_on` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_delays_project_id_foreign` (`project_id`),
  KEY `task_delays_task_id_foreign` (`task_id`),
  KEY `task_delays_responsible_id_foreign` (`responsible_id`),
  KEY `task_delays_recorded_by_foreign` (`recorded_by`),
  CONSTRAINT `task_delays_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_delays_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `task_delays_responsible_id_foreign` FOREIGN KEY (`responsible_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `task_delays_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_delays`
--

LOCK TABLES `task_delays` WRITE;
/*!40000 ALTER TABLE `task_delays` DISABLE KEYS */;
/*!40000 ALTER TABLE `task_delays` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_extensions`
--

DROP TABLE IF EXISTS `task_extensions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_extensions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `requested_by` bigint(20) unsigned NOT NULL,
  `days` tinyint(3) unsigned NOT NULL,
  `reason_type` varchar(255) NOT NULL,
  `details` text NOT NULL,
  `old_due_date` date NOT NULL,
  `new_due_date` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `decision_note` text DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_extensions_task_id_foreign` (`task_id`),
  KEY `task_extensions_requested_by_foreign` (`requested_by`),
  KEY `task_extensions_decided_by_foreign` (`decided_by`),
  CONSTRAINT `task_extensions_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `task_extensions_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `task_extensions_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_extensions`
--

LOCK TABLES `task_extensions` WRITE;
/*!40000 ALTER TABLE `task_extensions` DISABLE KEYS */;
INSERT INTO `task_extensions` VALUES
(2,41,40,3,'Dependency late / incomplete','The SMS provider account was only ready yesterday, so resend and timeout could not be tested earlier.','2026-11-26','2026-11-29','Pending',NULL,NULL,NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(3,49,35,2,'Technical issue','The payment widget needed a new library version.','2026-11-27','2026-11-29','Approved',33,NULL,'2026-11-21 11:00:00','2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `task_extensions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_submissions`
--

DROP TABLE IF EXISTS `task_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_submissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `round` smallint(5) unsigned NOT NULL DEFAULT 1,
  `note` text NOT NULL,
  `links` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`links`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_submissions_task_id_foreign` (`task_id`),
  KEY `task_submissions_user_id_foreign` (`user_id`),
  CONSTRAINT `task_submissions_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_submissions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_submissions`
--

LOCK TABLES `task_submissions` WRITE;
/*!40000 ALTER TABLE `task_submissions` DISABLE KEYS */;
INSERT INTO `task_submissions` VALUES
(6,26,9,1,'done jor','[]','2026-11-24 19:09:14','2026-11-24 19:09:14');
/*!40000 ALTER TABLE `task_submissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_time_logs`
--

DROP TABLE IF EXISTS `task_time_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_time_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `kind` varchar(10) NOT NULL,
  `started_at` datetime NOT NULL,
  `ended_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_time_logs_user_id_foreign` (`user_id`),
  KEY `task_time_logs_task_id_kind_index` (`task_id`,`kind`),
  CONSTRAINT `task_time_logs_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_time_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_time_logs`
--

LOCK TABLES `task_time_logs` WRITE;
/*!40000 ALTER TABLE `task_time_logs` DISABLE KEYS */;
INSERT INTO `task_time_logs` VALUES
(9,26,9,'work','2026-11-22 10:15:00','2026-11-25 03:09:14','2026-11-24 18:55:16','2026-11-24 19:09:14'),
(10,27,8,'work','2026-11-23 10:15:00',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(11,28,18,'work','2026-11-21 10:15:00','2026-11-25 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(12,31,17,'work','2026-11-16 10:15:00','2026-11-21 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(13,32,18,'work','2026-11-17 10:15:00','2026-11-21 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(14,33,17,'work','2026-11-23 10:15:00',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(15,36,38,'work','2026-10-23 10:15:00','2026-10-29 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(16,37,39,'work','2026-11-01 10:15:00','2026-11-10 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(17,38,40,'work','2026-11-03 10:15:00','2026-11-12 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(18,39,38,'work','2026-11-16 10:15:00',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(19,40,39,'work','2026-11-17 10:15:00',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(20,41,40,'work','2026-11-19 10:15:00',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(21,43,39,'work','2026-11-20 10:15:00',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(22,44,34,'work','2026-10-08 10:15:00','2026-10-14 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(23,45,35,'work','2026-10-18 10:15:00','2026-10-28 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(24,46,34,'work','2026-11-05 10:15:00','2026-11-16 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(25,47,36,'work','2026-11-13 10:15:00',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(26,48,34,'work','2026-11-19 10:15:00','2026-11-25 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(27,49,35,'work','2026-11-18 10:15:00','2026-11-24 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(28,50,10,'work','2026-11-22 10:15:00',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(29,51,36,'work','2026-11-22 10:15:00','2026-11-25 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(30,52,17,'work','2026-09-28 10:15:00','2026-10-04 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(31,53,9,'work','2026-10-08 10:15:00','2026-10-19 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(32,54,18,'work','2026-10-10 10:15:00','2026-10-20 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(33,55,21,'work','2026-10-23 10:15:00','2026-11-03 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(34,56,8,'work','2026-11-06 10:15:00','2026-11-14 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(35,57,17,'work','2026-11-19 10:15:00','2026-11-22 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(36,58,9,'work','2026-11-22 10:15:00','2026-11-25 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(37,59,22,'work','2026-11-23 10:15:00',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(38,60,28,'work','2026-09-17 10:15:00','2026-09-25 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(39,61,29,'work','2026-10-02 10:15:00','2026-10-10 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(40,62,27,'work','2026-10-22 10:15:00','2026-10-30 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(41,63,28,'work','2026-11-02 10:15:00','2026-11-10 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(42,64,29,'work','2026-11-10 10:15:00','2026-11-18 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(43,65,27,'work','2026-11-15 10:15:00','2026-11-23 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(44,66,38,'work','2026-11-07 10:15:00','2026-11-11 16:30:00','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(45,67,40,'work','2026-11-18 10:15:00',NULL,'2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `task_time_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_updates`
--

DROP TABLE IF EXISTS `task_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_updates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `progress` tinyint(3) unsigned NOT NULL,
  `note` text NOT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'update',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_updates_task_id_foreign` (`task_id`),
  KEY `task_updates_user_id_foreign` (`user_id`),
  CONSTRAINT `task_updates_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_updates_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_updates`
--

LOCK TABLES `task_updates` WRITE;
/*!40000 ALTER TABLE `task_updates` DISABLE KEYS */;
INSERT INTO `task_updates` VALUES
(32,26,9,20,'Read the deposit and withdrawal APIs','update','2026-11-22 09:20:00','2026-11-22 09:20:00'),
(33,26,9,60,'Listed every field we need to map; waiting for the refund API page','update','2026-11-24 09:20:00','2026-11-24 09:20:00'),
(34,27,8,30,'Requested the sandbox merchant ID from Orchid Lane','update','2026-11-23 09:20:00','2026-11-23 09:20:00'),
(35,28,18,50,'Drafted the flow for deposits','update','2026-11-22 09:20:00','2026-11-22 09:20:00'),
(36,28,18,100,'Submitted for review: plan covers deposits, withdrawals, refunds and daily reconciliation','submit','2026-11-25 09:20:00','2026-11-25 09:20:00'),
(37,31,17,60,'Listed sign-ups, deposits and commission sources','update','2026-11-19 09:20:00','2026-11-19 09:20:00'),
(38,31,17,100,'Submitted for review: data list agreed with the client','submit','2026-11-21 09:20:00','2026-11-21 09:20:00'),
(39,33,17,40,'Affiliates, clicks and daily totals tables drafted','update','2026-11-24 09:20:00','2026-11-24 09:20:00'),
(40,39,38,40,'Wallet layout done','update','2026-11-18 09:20:00','2026-11-18 09:20:00'),
(41,39,38,70,'Deposit and withdraw buttons connected','update','2026-11-21 09:20:00','2026-11-21 09:20:00'),
(42,40,39,100,'Submitted for review: promotions list with filters','submit','2026-11-19 09:20:00','2026-11-19 09:20:00'),
(43,40,37,90,'Returned for rework: Does not match the requirement. Filters must stay after going back.','return','2026-11-20 09:20:00','2026-11-20 09:20:00'),
(44,40,39,100,'Submitted for review: filters now stay','submit','2026-11-22 09:20:00','2026-11-22 09:20:00'),
(45,40,37,90,'Returned for rework: Bugs found. Pull to refresh shows duplicates.','return','2026-11-23 09:20:00','2026-11-23 09:20:00'),
(46,41,40,35,'OTP screen done','update','2026-11-21 09:20:00','2026-11-21 09:20:00'),
(47,41,40,55,'SMS provider sends codes; still need resend and timeout','update','2026-11-24 09:20:00','2026-11-24 09:20:00'),
(48,48,34,60,'Availability loads from the engine','update','2026-11-22 09:20:00','2026-11-22 09:20:00'),
(49,48,34,100,'Submitted for review: availability and holds work on staging','submit','2026-11-25 09:20:00','2026-11-25 09:20:00'),
(50,26,9,100,'Submitted for review: done jor','submit','2026-11-24 19:09:14','2026-11-24 19:09:14');
/*!40000 ALTER TABLE `task_updates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tasks`
--

DROP TABLE IF EXISTS `tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tasks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `project_id` bigint(20) unsigned NOT NULL,
  `milestone_id` bigint(20) unsigned DEFAULT NULL,
  `assignee_id` bigint(20) unsigned NOT NULL,
  `reviewer_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Not started',
  `priority` varchar(10) NOT NULL DEFAULT 'normal',
  `progress` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `due_date` date NOT NULL,
  `created_on` date NOT NULL,
  `started_on` date DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `done_on` date DEFAULT NULL,
  `accepted_by` bigint(20) unsigned DEFAULT NULL,
  `accepted_on` date DEFAULT NULL,
  `rework_count` smallint(5) unsigned NOT NULL DEFAULT 0,
  `recorded_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `previous_status` varchar(20) DEFAULT NULL,
  `blocked_category` varchar(255) DEFAULT NULL,
  `blocked_note` text DEFAULT NULL,
  `blocked_since` date DEFAULT NULL,
  `blocked_by` bigint(20) unsigned DEFAULT NULL,
  `unblock_requested_at` datetime DEFAULT NULL,
  `group_key` varchar(40) DEFAULT NULL,
  `from_template` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_uuid_unique` (`uuid`),
  KEY `tasks_project_id_foreign` (`project_id`),
  KEY `tasks_milestone_id_foreign` (`milestone_id`),
  KEY `tasks_reviewer_id_foreign` (`reviewer_id`),
  KEY `tasks_accepted_by_foreign` (`accepted_by`),
  KEY `tasks_blocked_by_foreign` (`blocked_by`),
  KEY `tasks_assignee_id_status_index` (`assignee_id`,`status`),
  KEY `tasks_due_date_index` (`due_date`),
  CONSTRAINT `tasks_accepted_by_foreign` FOREIGN KEY (`accepted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tasks_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`),
  CONSTRAINT `tasks_blocked_by_foreign` FOREIGN KEY (`blocked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tasks_milestone_id_foreign` FOREIGN KEY (`milestone_id`) REFERENCES `milestones` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tasks_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tasks_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=75 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tasks`
--

LOCK TABLES `tasks` WRITE;
/*!40000 ALTER TABLE `tasks` DISABLE KEYS */;
INSERT INTO `tasks` VALUES
(26,'f554e08a-bd9a-4a5b-affb-219069154f66',11,22,9,6,'Collect payment provider API documents','Done','normal',100,'2026-11-28','2026-11-15','2026-11-22','2026-11-22 10:15:00','2026-11-25 03:09:14','2026-11-25',1,'2026-11-25',0,840,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 19:09:19'),
(27,'d9e4cc11-1362-4f27-b49d-c7f22e71c29d',11,22,8,6,'Confirm sandbox credentials with the client','In progress','normal',30,'2026-11-29','2026-11-15','2026-11-23','2026-11-23 10:15:00',NULL,NULL,NULL,NULL,0,0,NULL,'Waiting for a decision or approval','waiting','2026-11-25',1,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 23:23:45'),
(28,'3f416fb0-baa5-4d48-a708-4a2dff248f1e',11,22,18,6,'Write the integration plan','Done','normal',100,'2026-11-27','2026-11-15','2026-11-21','2026-11-21 10:15:00','2026-11-25 16:30:00','2026-11-25',1,'2026-11-25',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 19:08:31'),
(29,'04038cb7-59fa-4ec4-bfa7-52dccc554953',11,23,9,6,'Connect to the sandbox and run test deposits','Not started','normal',0,'2026-12-09','2026-11-15',NULL,NULL,NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(30,'79b00d29-9189-49c4-a48d-829bdeaa44d5',11,23,21,6,'Map provider error codes to our messages','Not started','normal',0,'2026-12-10','2026-11-15',NULL,NULL,NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(31,'eeacd873-5514-4f72-9e3b-d3680e52d53f',12,25,17,7,'List the data the dashboard needs','Done','normal',100,'2026-11-26','2026-11-15','2026-11-16','2026-11-16 10:15:00','2026-11-21 16:30:00','2026-11-21',7,'2026-11-22',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(32,'94e30bb4-9731-4be0-bfc9-1e50470f7928',12,25,18,7,'Agree the commission formula with the client','Done','normal',100,'2026-11-27','2026-11-15','2026-11-17','2026-11-17 10:15:00','2026-11-21 16:30:00','2026-11-21',7,'2026-11-22',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(33,'ee928f1d-1ed4-47b8-9e26-d356bbbbdaee',12,26,17,7,'Design the database tables','In progress','normal',40,'2026-12-01','2026-11-15','2026-11-23','2026-11-23 10:15:00',NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(34,'41d87f16-6069-4621-93eb-32ac0d48cfa4',12,26,21,7,'Set up the API project','Not started','normal',0,'2026-11-25','2026-11-22',NULL,NULL,NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(35,'fb0c671f-8f49-4525-8328-7bc61d9c34f2',12,26,22,7,'Import the affiliate list','Not started','normal',0,'2026-12-04','2026-11-15',NULL,NULL,NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(36,'73440dcd-7f42-4997-abb6-93302a5ca483',13,28,38,37,'Agree the screen list','Done','normal',100,'2026-10-30','2026-11-15','2026-10-23','2026-10-23 10:15:00','2026-10-29 16:30:00','2026-10-29',37,'2026-10-29',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(37,'ac720a12-b690-4013-8abb-5b400b46b41a',13,29,39,37,'Create the app skeleton','Done','normal',100,'2026-11-11','2026-11-15','2026-11-01','2026-11-01 10:15:00','2026-11-10 16:30:00','2026-11-10',37,'2026-11-10',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(38,'1a040163-bc1f-4667-9071-b85c7fbac527',13,29,40,37,'Connect the app to the API','Done','normal',100,'2026-11-13','2026-11-15','2026-11-03','2026-11-03 10:15:00','2026-11-12 16:30:00','2026-11-12',37,'2026-11-12',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(39,'8605cba5-0769-4e7f-b8a5-d00dbc5f9780',13,30,38,37,'Wallet screen','In progress','urgent',70,'2026-11-22','2026-11-15','2026-11-16','2026-11-16 10:15:00',NULL,NULL,NULL,NULL,0,0,NULL,'Waiting for another team','The balance API from Back End returns old values. Cannot finish the wallet until it is fixed.','2026-11-23',38,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(40,'bc698980-9911-4487-aea1-9a7d7fc2e3ed',13,30,39,37,'Promotions list','Rework','normal',90,'2026-11-27','2026-11-15','2026-11-17','2026-11-17 10:15:00',NULL,NULL,NULL,NULL,2,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(41,'48633497-724b-41e4-8cfb-d7938a3f3011',13,30,40,37,'Login with OTP','In progress','normal',55,'2026-11-26','2026-11-15','2026-11-19','2026-11-19 10:15:00',NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(42,'37d2f761-ed2f-4066-b031-3d36fe9d11b5',13,30,38,37,'Push notifications','Not started','normal',0,'2026-11-30','2026-11-15',NULL,NULL,NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(43,'fb6d14ee-200c-4cd5-9caa-610975e213fe',13,31,39,37,'Promotion banner sizes from the designer','In progress','normal',50,'2026-11-23','2026-11-15','2026-11-20','2026-11-20 10:15:00',NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(44,'f5dfe16c-2cf2-43fb-a54a-b76e6afdfc7f',14,33,34,33,'Write the booking rules','Done','normal',100,'2026-10-15','2026-11-15','2026-10-08','2026-10-08 10:15:00','2026-10-14 16:30:00','2026-10-14',33,'2026-10-14',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(45,'001ace09-8147-4542-a512-4e537e596281',14,34,35,33,'Calendar data feed','Done','normal',100,'2026-10-29','2026-11-15','2026-10-18','2026-10-18 10:15:00','2026-10-28 16:30:00','2026-10-28',33,'2026-10-28',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(46,'09678a3d-5e45-47af-815c-47798f25ed92',14,35,34,33,'Room picker page','Done','normal',100,'2026-11-17','2026-11-15','2026-11-05','2026-11-05 10:15:00','2026-11-16 16:30:00','2026-11-16',33,'2026-11-16',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(47,'715e8e04-5a1b-4b22-a3fa-cc810f60fffe',14,35,36,33,'Booking summary page','In progress','normal',80,'2026-11-19','2026-11-15','2026-11-13','2026-11-13 10:15:00',NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(48,'e96b5c8c-9915-4558-887f-115781abb7c6',14,36,34,33,'Booking calendar connected to the engine','In review','normal',100,'2026-11-28','2026-11-15','2026-11-19','2026-11-19 10:15:00','2026-11-25 16:30:00','2026-11-25',NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(49,'e7c13f10-fe7f-462f-80c4-a1cb68adca19',14,36,35,33,'Payment page','In review','normal',100,'2026-11-29','2026-11-15','2026-11-18','2026-11-18 10:15:00','2026-11-24 16:30:00','2026-11-24',NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(50,'1175d5b1-dec2-4b26-8432-73776db152ea',14,36,10,33,'Email confirmations','In progress','normal',40,'2026-11-30','2026-11-15','2026-11-22','2026-11-22 10:15:00',NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,'grhjnjixkzvnj',0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(51,'25bdc034-91c9-40fc-bffc-2d56ef6e86db',14,36,36,33,'Email confirmations','In review','normal',100,'2026-11-30','2026-11-15','2026-11-22','2026-11-22 10:15:00','2026-11-25 16:30:00','2026-11-25',NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,'grhjnjixkzvnj',0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(52,'5abc02ed-f0a8-4257-a4f3-d0ef8e0f1594',15,37,17,6,'Write the promotion rules','Done','normal',100,'2026-10-05','2026-11-15','2026-09-28','2026-09-28 10:15:00','2026-10-04 16:30:00','2026-10-04',6,'2026-10-04',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(53,'ae84010b-4215-4c36-be24-75e788bf4187',15,38,9,6,'Eligibility checks','Done','normal',100,'2026-10-20','2026-11-15','2026-10-08','2026-10-08 10:15:00','2026-10-19 16:30:00','2026-10-19',6,'2026-10-19',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(54,'d50a12ba-7417-4083-8896-110d6bef060a',15,38,18,6,'Reward limits','Done','normal',100,'2026-10-21','2026-11-15','2026-10-10','2026-10-10 10:15:00','2026-10-20 16:30:00','2026-10-20',6,'2026-10-20',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(55,'d0694ba8-dc2a-4d86-abb1-e3b167d7155a',15,39,21,6,'Promotion setup screen','Done','normal',100,'2026-11-04','2026-11-15','2026-10-23','2026-10-23 10:15:00','2026-11-03 16:30:00','2026-11-03',6,'2026-11-03',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(56,'47f27f27-d4d9-4adf-977b-a9a5a212ba8f',15,40,8,6,'Wallet top-up on reward','Done','normal',100,'2026-11-15','2026-11-15','2026-11-06','2026-11-06 10:15:00','2026-11-14 16:30:00','2026-11-14',6,'2026-11-14',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(57,'0c0b41ec-5a91-4b86-bd83-d6b428ff2ff0',15,41,17,6,'Test case list for the client','Done','normal',100,'2026-11-25','2026-11-15','2026-11-19','2026-11-19 10:15:00','2026-11-22 16:30:00','2026-11-22',6,'2026-11-22',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(58,'a1a7323f-59fe-4d82-8a9a-35f97fd5082d',15,41,9,6,'Fix issues from round 1','In review','normal',100,'2026-11-28','2026-11-15','2026-11-22','2026-11-22 10:15:00','2026-11-25 16:30:00','2026-11-25',NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(59,'28e88485-9bc0-478d-81eb-cd191e42803d',15,41,22,6,'Load test 1,000 players','In progress','normal',60,'2026-11-29','2026-11-15','2026-11-23','2026-11-23 10:15:00',NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(60,'0f38ed42-5ef5-4642-8e7f-8888a8a13d56',16,42,28,26,'Sitemap and content agreed','Done','normal',100,'2026-09-26','2026-11-15','2026-09-17','2026-09-17 10:15:00','2026-09-25 16:30:00','2026-09-25',26,'2026-09-25',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(61,'78007edd-3df3-4765-8445-89b89774ff47',16,43,29,26,'Theme installed','Done','normal',100,'2026-10-11','2026-11-15','2026-10-02','2026-10-02 10:15:00','2026-10-10 16:30:00','2026-10-10',26,'2026-10-10',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(62,'53cbd35d-7414-4bc2-ba66-f1f69bf09fbd',16,44,27,26,'All pages built','Done','normal',100,'2026-10-31','2026-11-15','2026-10-22','2026-10-22 10:15:00','2026-10-30 16:30:00','2026-10-30',26,'2026-10-30',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(63,'030087ed-307c-4b65-8d7e-0b5650ce2de7',16,45,28,26,'Promotion calendar connected','Done','normal',100,'2026-11-11','2026-11-15','2026-11-02','2026-11-02 10:15:00','2026-11-10 16:30:00','2026-11-10',26,'2026-11-10',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(64,'57da3428-aacb-400b-a9d4-d2684a4523d8',16,46,29,26,'Client sign-off on staging','Done','normal',100,'2026-11-19','2026-11-15','2026-11-10','2026-11-10 10:15:00','2026-11-18 16:30:00','2026-11-18',26,'2026-11-18',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(65,'8f4f8bf3-9595-4aa9-9bc9-94363ff54dbe',16,47,27,26,'Go live and hand over','Done','normal',100,'2026-11-24','2026-11-15','2026-11-15','2026-11-15 10:15:00','2026-11-23 16:30:00','2026-11-23',26,'2026-11-23',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(66,'be905b65-cfc9-495c-a82b-1d552b0e9cb0',17,48,38,37,'Write the points rules','Done','normal',100,'2026-11-12','2026-11-15','2026-11-07','2026-11-07 10:15:00','2026-11-11 16:30:00','2026-11-11',37,'2026-11-11',0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16'),
(67,'6bf71a11-b939-4bfa-913b-c3b769c8dcee',17,49,40,37,'Points balance API','In progress','normal',30,'2026-12-03','2026-11-15','2026-11-18','2026-11-18 10:15:00',NULL,NULL,NULL,NULL,0,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `tasks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_members`
--

DROP TABLE IF EXISTS `team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `is_lead` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_members_user_id_unique` (`user_id`),
  KEY `team_members_team_id_foreign` (`team_id`),
  CONSTRAINT `team_members_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_members`
--

LOCK TABLES `team_members` WRITE;
/*!40000 ALTER TABLE `team_members` DISABLE KEYS */;
INSERT INTO `team_members` VALUES
(1,1,12,1,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(2,1,13,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(3,2,14,1,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(4,2,15,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(5,3,16,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(6,5,52,1,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(7,5,53,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(8,6,7,1,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(9,6,17,0,'2026-11-21 21:34:50','2026-11-22 17:19:02'),
(10,6,8,1,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(11,6,18,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(12,6,19,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(13,6,20,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(14,6,9,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(15,6,21,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(16,6,22,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(17,6,23,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(18,6,24,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(19,6,25,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(20,7,26,1,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(21,7,27,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(22,7,28,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(23,7,29,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(24,7,30,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(25,8,31,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(26,9,33,1,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(27,9,34,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(28,9,35,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(29,9,10,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(30,9,36,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(31,9,11,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(32,10,37,1,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(33,10,38,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(34,10,39,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(35,10,40,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(36,11,4,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(37,11,41,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(38,12,42,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(39,13,44,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(40,13,45,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(41,13,46,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(42,13,47,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(43,13,48,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(44,13,49,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(45,13,50,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(46,13,51,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(47,6,6,1,'2026-11-23 21:47:48','2026-11-23 21:47:48'),
(48,9,32,1,'2026-11-23 21:47:48','2026-11-23 21:47:48'),
(49,13,43,1,'2026-11-23 21:47:48','2026-11-23 21:47:48');
/*!40000 ALTER TABLE `team_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teams`
--

DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teams_name_unique` (`name`),
  KEY `teams_department_id_foreign` (`department_id`),
  CONSTRAINT `teams_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teams`
--

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` VALUES
(1,'Team 1',8,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(2,'Team 2',8,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(3,'Full Stack',8,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(4,'Business Analyst',8,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(5,'System',13,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(6,'Back End',6,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(7,'WordPress',9,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(8,'IT Support',9,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(9,'FE Developer',7,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(10,'Mobile',10,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(11,'Product Team',4,1,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(12,'Admin',11,0,'2026-11-21 21:34:50','2026-11-21 21:34:50'),
(13,'Customer Service',12,0,'2026-11-21 21:34:50','2026-11-21 21:34:50');
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_notifications`
--

DROP TABLE IF EXISTS `user_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `kind` varchar(10) NOT NULL,
  `title` varchar(200) NOT NULL,
  `sub` varchar(300) DEFAULT NULL,
  `link_type` varchar(20) DEFAULT NULL,
  `link_id` bigint(20) unsigned DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_notifications_user_id_read_at_index` (`user_id`,`read_at`),
  CONSTRAINT `user_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=399 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_notifications`
--

LOCK TABLES `user_notifications` WRITE;
/*!40000 ALTER TABLE `user_notifications` DISABLE KEYS */;
INSERT INTO `user_notifications` VALUES
(68,32,'act','You were chosen as a PIC','Neko89 Member Portal Revamp · opened by Joe Ho','confirm',10,NULL,'2026-11-24 01:35:00','2026-11-24 01:35:00'),
(69,54,'info','You were added as a Designer','Neko89 Member Portal Revamp','project',10,NULL,'2026-11-24 01:35:00','2026-11-24 01:35:00'),
(70,6,'warn','Flagged: Confirm sandbox credentials with the client','Kai Seng (KS) · Waiting for the client','task',27,'2026-11-25 04:10:46','2026-11-24 03:20:00','2026-11-24 20:10:46'),
(71,41,'warn','Flagged: Confirm sandbox credentials with the client','Kai Seng (KS) · Waiting for the client','task',27,NULL,'2026-11-24 03:20:00','2026-11-24 03:20:00'),
(72,6,'act','Ready for your review: Write the integration plan','Yu Hang finished it · B789 Payment Gateway Upgrade','task',28,'2026-11-25 03:51:03','2026-11-25 08:30:00','2026-11-24 19:51:03'),
(73,37,'warn','Flagged: Wallet screen','Szen Yew · Waiting for another team','task',39,NULL,'2026-11-23 03:20:00','2026-11-23 03:20:00'),
(74,41,'warn','Flagged: Wallet screen','Szen Yew · Waiting for another team','task',39,NULL,'2026-11-23 03:20:00','2026-11-23 03:20:00'),
(75,39,'bad','Returned for rework: Promotions list','Bugs found · Pull to refresh shows duplicates.','task',40,NULL,'2026-11-23 07:10:00','2026-11-23 07:10:00'),
(76,37,'act','Extension asked: Login with OTP','Jonathan · +3 days → 29/11/26','task',41,NULL,'2026-11-24 09:30:00','2026-11-24 09:30:00'),
(77,33,'act','Ready for your review: Booking calendar connected to the engine','KY finished it · EU9 SG Booking System','task',48,NULL,'2026-11-25 08:30:00','2026-11-25 08:30:00'),
(78,33,'act','Ready for your review: Payment page','AK finished it · EU9 SG Booking System','task',49,NULL,'2026-11-24 08:30:00','2026-11-24 08:30:00'),
(79,26,'act','Assign people: Lucky Spin · B789 (VN)','Go-live 07/12/26 10:00 · Christmas Event 2026','roll',76,NULL,'2026-11-24 02:00:00','2026-11-24 02:00:00'),
(80,26,'act','Assign people: Christmas Gift Box · H5 (VN)','Go-live 10/12/26 10:00 · Christmas Event 2026','roll',79,NULL,'2026-11-24 02:00:00','2026-11-24 02:00:00'),
(81,26,'act','Assign people: Turnover Leaderboard · B789 (VN)','Go-live 13/12/26 10:00 · Christmas Event 2026','roll',81,NULL,'2026-11-24 02:00:00','2026-11-24 02:00:00'),
(82,26,'act','Assign people: Turnover Leaderboard · EU9 (VN)','Go-live 15/12/26 10:00 · Christmas Event 2026','roll',82,NULL,'2026-11-24 02:00:00','2026-11-24 02:00:00'),
(83,32,'act','Ee Xin added Red Envelope Rain for EU9 (SG), 77W (SG), EU9 (MY), DJ8 (MY)','Add members to start · Lunar New Year 2027','campaign',4,NULL,'2026-11-24 02:00:00','2026-11-24 02:00:00'),
(84,18,'good','Your work was accepted: Write the integration plan','B789 Payment Gateway Upgrade','task',28,NULL,'2026-11-24 19:08:31','2026-11-24 19:08:31'),
(85,6,'info','Tang · Work accepted: Write the integration plan','B789 Payment Gateway Upgrade · Write the integration plan (Yu Hang)','task',28,'2026-11-25 03:51:06','2026-11-24 19:08:31','2026-11-24 19:51:06'),
(86,41,'info','Tang · Work accepted: Write the integration plan','B789 Payment Gateway Upgrade · Write the integration plan (Yu Hang)','task',28,NULL,'2026-11-24 19:08:31','2026-11-24 19:08:31'),
(87,6,'act','Ready for your review: Collect payment provider API documents','Gary finished it · B789 Payment Gateway Upgrade','task',26,'2026-11-25 03:50:28','2026-11-24 19:09:14','2026-11-24 19:50:28'),
(88,41,'info','Gary · Submitted for review: Collect payment provider API documents','B789 Payment Gateway Upgrade · reviewer Gan Siong Yi','task',26,NULL,'2026-11-24 19:09:14','2026-11-24 19:09:14'),
(89,9,'good','Your work was accepted: Collect payment provider API documents','B789 Payment Gateway Upgrade','task',26,NULL,'2026-11-24 19:09:19','2026-11-24 19:09:19'),
(90,6,'info','Tang · Work accepted: Collect payment provider API documents','B789 Payment Gateway Upgrade · Collect payment provider API documents (Gary)','task',26,'2026-11-25 03:50:23','2026-11-24 19:09:19','2026-11-24 19:50:23'),
(91,41,'info','Tang · Work accepted: Collect payment provider API documents','B789 Payment Gateway Upgrade · Collect payment provider API documents (Gary)','task',26,NULL,'2026-11-24 19:09:19','2026-11-24 19:09:19'),
(92,2,'act','You were chosen as a Project Manager','testing · opened by Gan Siong Yi. Please confirm or decline.','confirm',18,NULL,'2026-11-24 19:40:42','2026-11-24 19:40:42'),
(93,3,'act','You were chosen as a Project Manager','testing · opened by Gan Siong Yi. Please confirm or decline.','confirm',18,NULL,'2026-11-24 19:40:42','2026-11-24 19:40:42'),
(94,1,'act','You were chosen as a PIC','testing · opened by Gan Siong Yi. Please confirm or decline.','confirm',18,'2026-11-25 04:11:13','2026-11-24 19:40:42','2026-11-24 20:11:13'),
(95,3,'info','New project: testing','Opened by Gan Siong Yi · PM: Ah Fa, Leon Ong · PIC: Tang, Gan Siong Yi · Designers: Wilson Chia · 01/12/26 → 31/12/26','project',18,NULL,'2026-11-24 19:40:42','2026-11-24 19:40:42'),
(96,1,'good','Gan Siong Yi started testing','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',18,'2026-11-25 04:11:13','2026-11-24 19:45:28','2026-11-24 20:11:13'),
(97,2,'good','Gan Siong Yi started testing','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',18,NULL,'2026-11-24 19:45:28','2026-11-24 19:45:28'),
(98,3,'good','Gan Siong Yi started testing','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',18,NULL,'2026-11-24 19:45:28','2026-11-24 19:45:28'),
(99,12,'good','Gan Siong Yi started testing','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',18,NULL,'2026-11-24 19:45:28','2026-11-24 19:45:28'),
(100,28,'act','You were given a task','Design · testing · due 03/12/26','task',68,'2026-11-25 03:49:54','2026-11-24 19:49:36','2026-11-24 19:49:54'),
(101,1,'info','You will review a task','Design (James) · testing','task',68,'2026-11-25 04:11:13','2026-11-24 19:49:36','2026-11-24 20:11:13'),
(102,2,'info','Gan Siong Yi · Task added: Design','testing · James · due 03/12/26','task',68,NULL,'2026-11-24 19:49:36','2026-11-24 19:49:36'),
(103,3,'info','Gan Siong Yi · Task added: Design','testing · James · due 03/12/26','task',68,NULL,'2026-11-24 19:49:36','2026-11-24 19:49:36'),
(104,12,'info','Gan Siong Yi · Task added: Design','testing · James · due 03/12/26','task',68,NULL,'2026-11-24 19:49:36','2026-11-24 19:49:36'),
(105,1,'info','James started: Design','testing','task',68,'2026-11-25 04:11:13','2026-11-24 19:49:58','2026-11-24 20:11:13'),
(106,2,'info','James · Started: Design','testing · Not started → In progress','task',68,NULL,'2026-11-24 19:49:58','2026-11-24 19:49:58'),
(107,3,'info','James · Started: Design','testing · Not started → In progress','task',68,NULL,'2026-11-24 19:49:58','2026-11-24 19:49:58'),
(108,12,'info','James · Started: Design','testing · Not started → In progress','task',68,NULL,'2026-11-24 19:49:58','2026-11-24 19:49:58'),
(109,1,'act','Ready for your review: Design','James finished it · testing','task',68,'2026-11-25 04:11:13','2026-11-24 19:50:08','2026-11-24 20:11:13'),
(110,2,'info','James · Submitted for review: Design','testing · reviewer Tang','task',68,NULL,'2026-11-24 19:50:08','2026-11-24 19:50:08'),
(111,3,'info','James · Submitted for review: Design','testing · reviewer Tang','task',68,NULL,'2026-11-24 19:50:08','2026-11-24 19:50:08'),
(112,12,'info','James · Submitted for review: Design','testing · reviewer Tang','task',68,NULL,'2026-11-24 19:50:08','2026-11-24 19:50:08'),
(113,28,'good','Your work was accepted: Design','testing','task',68,'2026-11-25 04:10:25','2026-11-24 19:51:19','2026-11-24 20:10:25'),
(114,1,'info','Gan Siong Yi · Work accepted: Design','testing · Design (James)','task',68,'2026-11-25 04:11:13','2026-11-24 19:51:19','2026-11-24 20:11:13'),
(115,2,'info','Gan Siong Yi · Work accepted: Design','testing · Design (James)','task',68,NULL,'2026-11-24 19:51:19','2026-11-24 19:51:19'),
(116,3,'info','Gan Siong Yi · Work accepted: Design','testing · Design (James)','task',68,NULL,'2026-11-24 19:51:19','2026-11-24 19:51:19'),
(117,12,'info','Gan Siong Yi · Work accepted: Design','testing · Design (James)','task',68,NULL,'2026-11-24 19:51:19','2026-11-24 19:51:19'),
(118,1,'info','Next stage: testing','Preparation → Foundation · 8 days before the due date (03/12/26)','project',18,'2026-11-25 04:11:13','2026-11-24 20:07:46','2026-11-24 20:11:13'),
(119,2,'info','Next stage: testing','Preparation → Foundation · 8 days before the due date (03/12/26)','project',18,NULL,'2026-11-24 20:07:46','2026-11-24 20:07:46'),
(120,3,'info','Next stage: testing','Preparation → Foundation · 8 days before the due date (03/12/26)','project',18,NULL,'2026-11-24 20:07:46','2026-11-24 20:07:46'),
(121,12,'info','Next stage: testing','Preparation → Foundation · 8 days before the due date (03/12/26)','project',18,NULL,'2026-11-24 20:07:46','2026-11-24 20:07:46'),
(122,1,'bad','Archived: testing','Duplicate or opened by mistake · xxxxxxxxxxx','project',18,'2026-11-25 04:11:13','2026-11-24 20:08:43','2026-11-24 20:11:13'),
(123,2,'bad','Archived: testing','Duplicate or opened by mistake · xxxxxxxxxxx','project',18,NULL,'2026-11-24 20:08:43','2026-11-24 20:08:43'),
(124,3,'bad','Archived: testing','Duplicate or opened by mistake · xxxxxxxxxxx','project',18,NULL,'2026-11-24 20:08:43','2026-11-24 20:08:43'),
(125,12,'bad','Archived: testing','Duplicate or opened by mistake · xxxxxxxxxxx','project',18,NULL,'2026-11-24 20:08:43','2026-11-24 20:08:43'),
(126,2,'act','You were chosen as a Project Manager','testing · opened by Gan Siong Yi. Please confirm or decline.','confirm',19,NULL,'2026-11-24 20:09:14','2026-11-24 20:09:14'),
(127,3,'act','You were chosen as a Project Manager','testing · opened by Gan Siong Yi. Please confirm or decline.','confirm',19,NULL,'2026-11-24 20:09:14','2026-11-24 20:09:14'),
(128,1,'act','You were chosen as a PIC','testing · opened by Gan Siong Yi. Please confirm or decline.','confirm',19,'2026-11-25 04:11:13','2026-11-24 20:09:14','2026-11-24 20:11:13'),
(129,3,'info','New project: testing','Opened by Gan Siong Yi · PM: Ah Fa, Leon Ong · PIC: Tang, Gan Siong Yi · Designers: Wilson Chia, Winson · 01/12/26 → 31/12/26','project',19,NULL,'2026-11-24 20:09:14','2026-11-24 20:09:14'),
(130,1,'good','Gan Siong Yi started testing','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',19,'2026-11-25 04:11:13','2026-11-24 20:09:23','2026-11-24 20:11:13'),
(131,2,'good','Gan Siong Yi started testing','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',19,NULL,'2026-11-24 20:09:23','2026-11-24 20:09:23'),
(132,3,'good','Gan Siong Yi started testing','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',19,NULL,'2026-11-24 20:09:23','2026-11-24 20:09:23'),
(133,12,'good','Gan Siong Yi started testing','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',19,NULL,'2026-11-24 20:09:23','2026-11-24 20:09:23'),
(134,14,'good','Gan Siong Yi started testing','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',19,NULL,'2026-11-24 20:09:23','2026-11-24 20:09:23'),
(135,1,'info','Milestone added: testing','Design sign-off (15/12/26) · stage Preparation','project',19,'2026-11-25 04:11:13','2026-11-24 20:09:34','2026-11-24 20:11:13'),
(136,2,'info','Milestone added: testing','Design sign-off (15/12/26) · stage Preparation','project',19,NULL,'2026-11-24 20:09:34','2026-11-24 20:09:34'),
(137,3,'info','Milestone added: testing','Design sign-off (15/12/26) · stage Preparation','project',19,NULL,'2026-11-24 20:09:34','2026-11-24 20:09:34'),
(138,28,'act','You were given a task','Design · testing · due 15/12/26','task',69,'2026-11-25 04:09:51','2026-11-24 20:09:45','2026-11-24 20:09:51'),
(139,1,'info','You will review a task','Design (James) · testing','task',69,'2026-11-25 04:11:13','2026-11-24 20:09:45','2026-11-24 20:11:13'),
(140,2,'info','Gan Siong Yi · Task added: Design','testing · James · due 15/12/26','task',69,NULL,'2026-11-24 20:09:45','2026-11-24 20:09:45'),
(141,3,'info','Gan Siong Yi · Task added: Design','testing · James · due 15/12/26','task',69,NULL,'2026-11-24 20:09:45','2026-11-24 20:09:45'),
(142,12,'info','Gan Siong Yi · Task added: Design','testing · James · due 15/12/26','task',69,NULL,'2026-11-24 20:09:45','2026-11-24 20:09:45'),
(143,14,'info','Gan Siong Yi · Task added: Design','testing · James · due 15/12/26','task',69,NULL,'2026-11-24 20:09:45','2026-11-24 20:09:45'),
(144,1,'info','James started: Design','testing','task',69,'2026-11-25 04:11:13','2026-11-24 20:09:56','2026-11-24 20:11:13'),
(145,2,'info','James · Started: Design','testing · Not started → In progress','task',69,NULL,'2026-11-24 20:09:56','2026-11-24 20:09:56'),
(146,3,'info','James · Started: Design','testing · Not started → In progress','task',69,NULL,'2026-11-24 20:09:56','2026-11-24 20:09:56'),
(147,12,'info','James · Started: Design','testing · Not started → In progress','task',69,NULL,'2026-11-24 20:09:56','2026-11-24 20:09:56'),
(148,14,'info','James · Started: Design','testing · Not started → In progress','task',69,NULL,'2026-11-24 20:09:56','2026-11-24 20:09:56'),
(149,1,'act','Ready for your review: Design','James finished it · testing','task',69,'2026-11-25 04:11:13','2026-11-24 20:10:06','2026-11-24 20:11:13'),
(150,2,'info','James · Submitted for review: Design','testing · reviewer Tang','task',69,NULL,'2026-11-24 20:10:06','2026-11-24 20:10:06'),
(151,3,'info','James · Submitted for review: Design','testing · reviewer Tang','task',69,NULL,'2026-11-24 20:10:06','2026-11-24 20:10:06'),
(152,12,'info','James · Submitted for review: Design','testing · reviewer Tang','task',69,NULL,'2026-11-24 20:10:06','2026-11-24 20:10:06'),
(153,14,'info','James · Submitted for review: Design','testing · reviewer Tang','task',69,NULL,'2026-11-24 20:10:06','2026-11-24 20:10:06'),
(154,28,'good','Your work was accepted: Design','testing','task',69,NULL,'2026-11-24 20:10:36','2026-11-24 20:10:36'),
(155,1,'info','Gan Siong Yi · Work accepted: Design','testing · Design (James)','task',69,'2026-11-25 04:11:13','2026-11-24 20:10:36','2026-11-24 20:11:13'),
(156,2,'info','Gan Siong Yi · Work accepted: Design','testing · Design (James)','task',69,NULL,'2026-11-24 20:10:36','2026-11-24 20:10:36'),
(157,3,'info','Gan Siong Yi · Work accepted: Design','testing · Design (James)','task',69,NULL,'2026-11-24 20:10:36','2026-11-24 20:10:36'),
(158,12,'info','Gan Siong Yi · Work accepted: Design','testing · Design (James)','task',69,NULL,'2026-11-24 20:10:36','2026-11-24 20:10:36'),
(159,14,'info','Gan Siong Yi · Work accepted: Design','testing · Design (James)','task',69,NULL,'2026-11-24 20:10:36','2026-11-24 20:10:36'),
(160,28,'act','You were given a task','Design · testing · due 15/12/26','task',70,'2026-11-25 04:12:17','2026-11-24 20:11:07','2026-11-24 20:12:17'),
(161,1,'info','You will review a task','Design (James) · testing','task',70,'2026-11-25 04:11:13','2026-11-24 20:11:07','2026-11-24 20:11:13'),
(162,2,'info','Gan Siong Yi · Task added: Design','testing · James · due 15/12/26','task',70,NULL,'2026-11-24 20:11:07','2026-11-24 20:11:07'),
(163,3,'info','Gan Siong Yi · Task added: Design','testing · James · due 15/12/26','task',70,NULL,'2026-11-24 20:11:07','2026-11-24 20:11:07'),
(164,12,'info','Gan Siong Yi · Task added: Design','testing · James · due 15/12/26','task',70,NULL,'2026-11-24 20:11:07','2026-11-24 20:11:07'),
(165,14,'info','Gan Siong Yi · Task added: Design','testing · James · due 15/12/26','task',70,NULL,'2026-11-24 20:11:07','2026-11-24 20:11:07'),
(166,1,'info','James started: Design','testing','task',70,'2026-11-25 04:12:06','2026-11-24 20:11:30','2026-11-24 20:12:06'),
(167,2,'info','James · Started: Design','testing · Not started → In progress','task',70,NULL,'2026-11-24 20:11:30','2026-11-24 20:11:30'),
(168,3,'info','James · Started: Design','testing · Not started → In progress','task',70,NULL,'2026-11-24 20:11:30','2026-11-24 20:11:30'),
(169,12,'info','James · Started: Design','testing · Not started → In progress','task',70,NULL,'2026-11-24 20:11:30','2026-11-24 20:11:30'),
(170,14,'info','James · Started: Design','testing · Not started → In progress','task',70,NULL,'2026-11-24 20:11:30','2026-11-24 20:11:30'),
(171,1,'act','Ready for your review: Design','James finished it · testing','task',70,'2026-11-25 04:12:03','2026-11-24 20:11:46','2026-11-24 20:12:03'),
(172,2,'info','James · Submitted for review: Design','testing · reviewer Tang','task',70,NULL,'2026-11-24 20:11:46','2026-11-24 20:11:46'),
(173,3,'info','James · Submitted for review: Design','testing · reviewer Tang','task',70,NULL,'2026-11-24 20:11:46','2026-11-24 20:11:46'),
(174,12,'info','James · Submitted for review: Design','testing · reviewer Tang','task',70,NULL,'2026-11-24 20:11:46','2026-11-24 20:11:46'),
(175,14,'info','James · Submitted for review: Design','testing · reviewer Tang','task',70,NULL,'2026-11-24 20:11:46','2026-11-24 20:11:46'),
(176,28,'good','Your work was accepted: Design','testing','task',70,'2026-11-25 04:12:13','2026-11-24 20:12:00','2026-11-24 20:12:13'),
(177,2,'info','Tang · Work accepted: Design','testing · Design (James)','task',70,NULL,'2026-11-24 20:12:00','2026-11-24 20:12:00'),
(178,3,'info','Tang · Work accepted: Design','testing · Design (James)','task',70,NULL,'2026-11-24 20:12:00','2026-11-24 20:12:00'),
(179,12,'info','Tang · Work accepted: Design','testing · Design (James)','task',70,NULL,'2026-11-24 20:12:00','2026-11-24 20:12:00'),
(180,14,'info','Tang · Work accepted: Design','testing · Design (James)','task',70,NULL,'2026-11-24 20:12:00','2026-11-24 20:12:00'),
(181,1,'info','Next stage: testing','Preparation → Launch and close · 20 days before the due date (15/12/26)','project',19,'2026-11-25 07:23:15','2026-11-24 20:12:37','2026-11-24 23:23:15'),
(182,2,'info','Next stage: testing','Preparation → Launch and close · 20 days before the due date (15/12/26)','project',19,NULL,'2026-11-24 20:12:37','2026-11-24 20:12:37'),
(183,3,'info','Next stage: testing','Preparation → Launch and close · 20 days before the due date (15/12/26)','project',19,NULL,'2026-11-24 20:12:37','2026-11-24 20:12:37'),
(184,12,'info','Next stage: testing','Preparation → Launch and close · 20 days before the due date (15/12/26)','project',19,NULL,'2026-11-24 20:12:37','2026-11-24 20:12:37'),
(185,14,'info','Next stage: testing','Preparation → Launch and close · 20 days before the due date (15/12/26)','project',19,NULL,'2026-11-24 20:12:37','2026-11-24 20:12:37'),
(186,2,'act','You were chosen as a Project Manager','testing2 · opened by Gan Siong Yi. Please confirm or decline.','confirm',20,NULL,'2026-11-24 21:39:43','2026-11-24 21:39:43'),
(187,3,'act','You were chosen as a Project Manager','testing2 · opened by Gan Siong Yi. Please confirm or decline.','confirm',20,NULL,'2026-11-24 21:39:43','2026-11-24 21:39:43'),
(188,1,'act','You were chosen as a PIC','testing2 · opened by Gan Siong Yi. Please confirm or decline.','confirm',20,'2026-11-25 07:23:15','2026-11-24 21:39:43','2026-11-24 23:23:15'),
(189,3,'info','New project: testing2','Opened by Gan Siong Yi · PM: Ah Fa, Leon Ong · PIC: Tang, Gan Siong Yi · Designers: Wilson Chia · 01/12/26 → 31/12/26','project',20,NULL,'2026-11-24 21:39:43','2026-11-24 21:39:43'),
(190,2,'act','You were chosen as a Project Manager','rrrr · opened by Gan Siong Yi. Please confirm or decline.','confirm',21,NULL,'2026-11-24 21:48:55','2026-11-24 21:48:55'),
(191,1,'act','You were chosen as a PIC','rrrr · opened by Gan Siong Yi. Please confirm or decline.','confirm',21,'2026-11-25 07:23:15','2026-11-24 21:48:55','2026-11-24 23:23:15'),
(192,3,'info','New project: rrrr','Opened by Gan Siong Yi · PM: Ah Fa · PIC: Tang, Gan Siong Yi · 01/12/26 → 31/12/26','project',21,NULL,'2026-11-24 21:48:55','2026-11-24 21:48:55'),
(193,1,'good','Gan Siong Yi started rrrr','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',21,'2026-11-25 07:23:15','2026-11-24 21:49:20','2026-11-24 23:23:15'),
(194,2,'good','Gan Siong Yi started rrrr','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',21,NULL,'2026-11-24 21:49:20','2026-11-24 21:49:20'),
(195,1,'info','Milestone added: rrrr','Design sign-off (15/12/26) · stage Preparation','project',21,'2026-11-25 07:23:15','2026-11-24 21:49:32','2026-11-24 23:23:15'),
(196,2,'info','Milestone added: rrrr','Design sign-off (15/12/26) · stage Preparation','project',21,NULL,'2026-11-24 21:49:32','2026-11-24 21:49:32'),
(197,1,'good','Gan Siong Yi started testing2','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',20,'2026-11-25 07:23:15','2026-11-24 21:51:05','2026-11-24 23:23:15'),
(198,2,'good','Gan Siong Yi started testing2','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',20,NULL,'2026-11-24 21:51:05','2026-11-24 21:51:05'),
(199,3,'good','Gan Siong Yi started testing2','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',20,NULL,'2026-11-24 21:51:05','2026-11-24 21:51:05'),
(200,12,'good','Gan Siong Yi started testing2','Planning can begin · by Gan Siong Yi (PIC) · Waiting to start → Planning','project',20,NULL,'2026-11-24 21:51:05','2026-11-24 21:51:05'),
(201,1,'act','You were given a task','Design · testing2 · due 03/12/26','task',71,'2026-11-25 07:23:15','2026-11-24 21:53:18','2026-11-24 23:23:15'),
(202,61,'act','You were given a task','Design · testing2 · due 03/12/26','task',72,'2026-11-25 05:54:57','2026-11-24 21:53:18','2026-11-24 21:54:57'),
(203,1,'info','You will review a task','Design (Tang, Low Chon Wai) · testing2','task',71,'2026-11-25 07:23:15','2026-11-24 21:53:18','2026-11-24 23:23:15'),
(204,2,'info','Gan Siong Yi · Task added: Design','testing2 · Tang, Low Chon Wai','task',71,'2026-11-25 05:53:26','2026-11-24 21:53:18','2026-11-24 21:53:26'),
(205,3,'info','Gan Siong Yi · Task added: Design','testing2 · Tang, Low Chon Wai','task',71,NULL,'2026-11-24 21:53:18','2026-11-24 21:53:18'),
(206,12,'info','Gan Siong Yi · Task added: Design','testing2 · Tang, Low Chon Wai','task',71,NULL,'2026-11-24 21:53:18','2026-11-24 21:53:18'),
(207,1,'info','Low Chon Wai started: Design','testing2','task',72,'2026-11-25 07:23:15','2026-11-24 21:55:02','2026-11-24 23:23:15'),
(208,2,'info','Low Chon Wai · Started: Design','testing2 · Not started → In progress','task',72,NULL,'2026-11-24 21:55:02','2026-11-24 21:55:02'),
(209,3,'info','Low Chon Wai · Started: Design','testing2 · Not started → In progress','task',72,NULL,'2026-11-24 21:55:02','2026-11-24 21:55:02'),
(210,12,'info','Low Chon Wai · Started: Design','testing2 · Not started → In progress','task',72,NULL,'2026-11-24 21:55:02','2026-11-24 21:55:02'),
(211,1,'act','Ready for your review: Design','Low Chon Wai finished it · testing2','task',72,'2026-11-25 07:23:15','2026-11-24 21:55:26','2026-11-24 23:23:15'),
(212,2,'info','Low Chon Wai · Submitted for review: Design','testing2 · reviewer Tang','task',72,NULL,'2026-11-24 21:55:26','2026-11-24 21:55:26'),
(213,3,'info','Low Chon Wai · Submitted for review: Design','testing2 · reviewer Tang','task',72,NULL,'2026-11-24 21:55:26','2026-11-24 21:55:26'),
(214,12,'info','Low Chon Wai · Submitted for review: Design','testing2 · reviewer Tang','task',72,NULL,'2026-11-24 21:55:26','2026-11-24 21:55:26'),
(215,61,'good','Your work was accepted: Design','testing2','task',72,'2026-11-25 06:35:20','2026-11-24 21:56:19','2026-11-24 22:35:20'),
(216,1,'info','Gan Siong Yi · Work accepted: Design','testing2 · Design (Low Chon Wai)','task',72,'2026-11-25 07:23:15','2026-11-24 21:56:19','2026-11-24 23:23:15'),
(217,2,'info','Gan Siong Yi · Work accepted: Design','testing2 · Design (Low Chon Wai)','task',72,NULL,'2026-11-24 21:56:19','2026-11-24 21:56:19'),
(218,3,'info','Gan Siong Yi · Work accepted: Design','testing2 · Design (Low Chon Wai)','task',72,NULL,'2026-11-24 21:56:19','2026-11-24 21:56:19'),
(219,12,'info','Gan Siong Yi · Work accepted: Design','testing2 · Design (Low Chon Wai)','task',72,NULL,'2026-11-24 21:56:19','2026-11-24 21:56:19'),
(220,61,'act','You were given a task','Design · testing2 · due 03/12/26','task',71,'2026-11-25 06:35:20','2026-11-24 21:56:30','2026-11-24 22:35:20'),
(221,1,'info','Gan Siong Yi · Task edited: Design','testing2 · assignee: Tang → Low Chon Wai','task',71,'2026-11-25 07:23:15','2026-11-24 21:56:30','2026-11-24 23:23:15'),
(222,2,'info','Gan Siong Yi · Task edited: Design','testing2 · assignee: Tang → Low Chon Wai','task',71,NULL,'2026-11-24 21:56:30','2026-11-24 21:56:30'),
(223,3,'info','Gan Siong Yi · Task edited: Design','testing2 · assignee: Tang → Low Chon Wai','task',71,NULL,'2026-11-24 21:56:30','2026-11-24 21:56:30'),
(224,12,'info','Gan Siong Yi · Task edited: Design','testing2 · assignee: Tang → Low Chon Wai','task',71,NULL,'2026-11-24 21:56:30','2026-11-24 21:56:30'),
(225,1,'info','Low Chon Wai started: Design','testing2','task',71,'2026-11-25 07:23:15','2026-11-24 21:56:33','2026-11-24 23:23:15'),
(226,2,'info','Low Chon Wai · Started: Design','testing2 · Not started → In progress','task',71,NULL,'2026-11-24 21:56:33','2026-11-24 21:56:33'),
(227,3,'info','Low Chon Wai · Started: Design','testing2 · Not started → In progress','task',71,NULL,'2026-11-24 21:56:33','2026-11-24 21:56:33'),
(228,12,'info','Low Chon Wai · Started: Design','testing2 · Not started → In progress','task',71,NULL,'2026-11-24 21:56:33','2026-11-24 21:56:33'),
(229,1,'act','Ready for your review: Design','Low Chon Wai finished it · testing2','task',71,'2026-11-25 07:23:15','2026-11-24 21:56:36','2026-11-24 23:23:15'),
(230,2,'info','Low Chon Wai · Submitted for review: Design','testing2 · reviewer Tang','task',71,NULL,'2026-11-24 21:56:36','2026-11-24 21:56:36'),
(231,3,'info','Low Chon Wai · Submitted for review: Design','testing2 · reviewer Tang','task',71,NULL,'2026-11-24 21:56:36','2026-11-24 21:56:36'),
(232,12,'info','Low Chon Wai · Submitted for review: Design','testing2 · reviewer Tang','task',71,NULL,'2026-11-24 21:56:36','2026-11-24 21:56:36'),
(233,61,'good','Your work was accepted: Design','testing2','task',71,'2026-11-25 06:35:20','2026-11-24 21:56:39','2026-11-24 22:35:20'),
(234,1,'info','Gan Siong Yi · Work accepted: Design','testing2 · Design (Low Chon Wai)','task',71,'2026-11-25 07:23:15','2026-11-24 21:56:39','2026-11-24 23:23:15'),
(235,2,'info','Gan Siong Yi · Work accepted: Design','testing2 · Design (Low Chon Wai)','task',71,NULL,'2026-11-24 21:56:39','2026-11-24 21:56:39'),
(236,3,'info','Gan Siong Yi · Work accepted: Design','testing2 · Design (Low Chon Wai)','task',71,NULL,'2026-11-24 21:56:39','2026-11-24 21:56:39'),
(237,12,'info','Gan Siong Yi · Work accepted: Design','testing2 · Design (Low Chon Wai)','task',71,NULL,'2026-11-24 21:56:39','2026-11-24 21:56:39'),
(238,2,'info','Project updated: testing2','PIC: +Jasper, +Joseph, +Winson, +Yau Long','project',20,NULL,'2026-11-24 22:00:22','2026-11-24 22:00:22'),
(239,3,'info','Project updated: testing2','PIC: +Jasper, +Joseph, +Winson, +Yau Long','project',20,NULL,'2026-11-24 22:00:22','2026-11-24 22:00:22'),
(240,1,'info','Project updated: testing2','PIC: +Jasper, +Joseph, +Winson, +Yau Long','project',20,'2026-11-25 07:23:15','2026-11-24 22:00:22','2026-11-24 23:23:15'),
(241,14,'info','Project updated: testing2','PIC: +Jasper, +Joseph, +Winson, +Yau Long','project',20,NULL,'2026-11-24 22:00:22','2026-11-24 22:00:22'),
(242,15,'info','Project updated: testing2','PIC: +Jasper, +Joseph, +Winson, +Yau Long','project',20,NULL,'2026-11-24 22:00:22','2026-11-24 22:00:22'),
(243,13,'info','Project updated: testing2','PIC: +Jasper, +Joseph, +Winson, +Yau Long','project',20,NULL,'2026-11-24 22:00:22','2026-11-24 22:00:22'),
(244,16,'info','Project updated: testing2','PIC: +Jasper, +Joseph, +Winson, +Yau Long','project',20,NULL,'2026-11-24 22:00:22','2026-11-24 22:00:22'),
(245,12,'info','Project updated: testing2','PIC: +Jasper, +Joseph, +Winson, +Yau Long','project',20,NULL,'2026-11-24 22:00:22','2026-11-24 22:00:22'),
(246,61,'act','You were given a task','Design 12 · testing2 · due 03/12/26','task',73,'2026-11-25 06:35:20','2026-11-24 22:01:49','2026-11-24 22:35:20'),
(247,1,'info','You will review a task','Design 12 (Low Chon Wai) · testing2','task',73,'2026-11-25 07:23:15','2026-11-24 22:01:49','2026-11-24 23:23:15'),
(248,2,'info','Gan Siong Yi · Task added: Design 12','testing2 · Low Chon Wai · due 03/12/26','task',73,NULL,'2026-11-24 22:01:49','2026-11-24 22:01:49'),
(249,3,'info','Gan Siong Yi · Task added: Design 12','testing2 · Low Chon Wai · due 03/12/26','task',73,NULL,'2026-11-24 22:01:49','2026-11-24 22:01:49'),
(250,12,'info','Gan Siong Yi · Task added: Design 12','testing2 · Low Chon Wai · due 03/12/26','task',73,NULL,'2026-11-24 22:01:49','2026-11-24 22:01:49'),
(251,1,'info','Low Chon Wai started: Design 12','testing2','task',73,'2026-11-25 07:23:15','2026-11-24 22:01:52','2026-11-24 23:23:15'),
(252,2,'info','Low Chon Wai · Started: Design 12','testing2 · Not started → In progress','task',73,NULL,'2026-11-24 22:01:52','2026-11-24 22:01:52'),
(253,3,'info','Low Chon Wai · Started: Design 12','testing2 · Not started → In progress','task',73,NULL,'2026-11-24 22:01:52','2026-11-24 22:01:52'),
(254,12,'info','Low Chon Wai · Started: Design 12','testing2 · Not started → In progress','task',73,NULL,'2026-11-24 22:01:52','2026-11-24 22:01:52'),
(255,1,'act','Ready for your review: Design 12','Low Chon Wai finished it · testing2','task',73,'2026-11-25 07:23:15','2026-11-24 22:01:57','2026-11-24 23:23:15'),
(256,2,'info','Low Chon Wai · Submitted for review: Design 12','testing2 · reviewer Tang','task',73,NULL,'2026-11-24 22:01:57','2026-11-24 22:01:57'),
(257,3,'info','Low Chon Wai · Submitted for review: Design 12','testing2 · reviewer Tang','task',73,NULL,'2026-11-24 22:01:57','2026-11-24 22:01:57'),
(258,12,'info','Low Chon Wai · Submitted for review: Design 12','testing2 · reviewer Tang','task',73,NULL,'2026-11-24 22:01:57','2026-11-24 22:01:57'),
(259,2,'warn','Flagged: Design 12','Gan Siong Yi · Waiting for another team · sdfsdfsdf','task',73,NULL,'2026-11-24 22:02:30','2026-11-24 22:02:30'),
(260,3,'warn','Flagged: Design 12','Gan Siong Yi · Waiting for another team · sdfsdfsdf','task',73,NULL,'2026-11-24 22:02:30','2026-11-24 22:02:30'),
(261,1,'warn','Flagged: Design 12','Gan Siong Yi · Waiting for another team · sdfsdfsdf','task',73,'2026-11-25 07:23:15','2026-11-24 22:02:30','2026-11-24 23:23:15'),
(262,14,'warn','Flagged: Design 12','Gan Siong Yi · Waiting for another team · sdfsdfsdf','task',73,NULL,'2026-11-24 22:02:30','2026-11-24 22:02:30'),
(263,15,'warn','Flagged: Design 12','Gan Siong Yi · Waiting for another team · sdfsdfsdf','task',73,NULL,'2026-11-24 22:02:30','2026-11-24 22:02:30'),
(264,13,'warn','Flagged: Design 12','Gan Siong Yi · Waiting for another team · sdfsdfsdf','task',73,NULL,'2026-11-24 22:02:30','2026-11-24 22:02:30'),
(265,16,'warn','Flagged: Design 12','Gan Siong Yi · Waiting for another team · sdfsdfsdf','task',73,NULL,'2026-11-24 22:02:30','2026-11-24 22:02:30'),
(266,61,'warn','Flagged: Design 12','Gan Siong Yi · Waiting for another team · sdfsdfsdf','task',73,'2026-11-25 06:35:20','2026-11-24 22:02:30','2026-11-24 22:35:20'),
(267,12,'info','Gan Siong Yi · Flagged: Design 12','testing2 · Waiting for another team','task',73,NULL,'2026-11-24 22:02:30','2026-11-24 22:02:30'),
(268,2,'good','Problem solved: Design 12','Gan Siong Yi · Waiting for another team · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:02:50','2026-11-24 22:02:50'),
(269,3,'good','Problem solved: Design 12','Gan Siong Yi · Waiting for another team · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:02:50','2026-11-24 22:02:50'),
(270,1,'good','Problem solved: Design 12','Gan Siong Yi · Waiting for another team · flagged since 25/11/26','task',73,'2026-11-25 07:23:15','2026-11-24 22:02:50','2026-11-24 23:23:15'),
(271,14,'good','Problem solved: Design 12','Gan Siong Yi · Waiting for another team · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:02:50','2026-11-24 22:02:50'),
(272,15,'good','Problem solved: Design 12','Gan Siong Yi · Waiting for another team · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:02:50','2026-11-24 22:02:50'),
(273,13,'good','Problem solved: Design 12','Gan Siong Yi · Waiting for another team · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:02:50','2026-11-24 22:02:50'),
(274,16,'good','Problem solved: Design 12','Gan Siong Yi · Waiting for another team · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:02:50','2026-11-24 22:02:50'),
(275,61,'good','Problem solved: Design 12','Gan Siong Yi · Waiting for another team · flagged since 25/11/26','task',73,'2026-11-25 06:35:20','2026-11-24 22:02:50','2026-11-24 22:35:20'),
(276,12,'info','Gan Siong Yi · Flag cleared: Design 12','testing2 · Waiting for another team · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:02:50','2026-11-24 22:02:50'),
(277,2,'warn','Flagged: Design 12','Gan Siong Yi · Other · tttttttttttttt','task',73,NULL,'2026-11-24 22:02:57','2026-11-24 22:02:57'),
(278,3,'warn','Flagged: Design 12','Gan Siong Yi · Other · tttttttttttttt','task',73,NULL,'2026-11-24 22:02:57','2026-11-24 22:02:57'),
(279,1,'warn','Flagged: Design 12','Gan Siong Yi · Other · tttttttttttttt','task',73,'2026-11-25 06:04:36','2026-11-24 22:02:57','2026-11-24 22:04:36'),
(280,14,'warn','Flagged: Design 12','Gan Siong Yi · Other · tttttttttttttt','task',73,NULL,'2026-11-24 22:02:57','2026-11-24 22:02:57'),
(281,15,'warn','Flagged: Design 12','Gan Siong Yi · Other · tttttttttttttt','task',73,NULL,'2026-11-24 22:02:57','2026-11-24 22:02:57'),
(282,13,'warn','Flagged: Design 12','Gan Siong Yi · Other · tttttttttttttt','task',73,NULL,'2026-11-24 22:02:57','2026-11-24 22:02:57'),
(283,16,'warn','Flagged: Design 12','Gan Siong Yi · Other · tttttttttttttt','task',73,NULL,'2026-11-24 22:02:57','2026-11-24 22:02:57'),
(284,61,'warn','Flagged: Design 12','Gan Siong Yi · Other · tttttttttttttt','task',73,'2026-11-25 06:35:20','2026-11-24 22:02:57','2026-11-24 22:35:20'),
(285,12,'info','Gan Siong Yi · Flagged: Design 12','testing2 · Other','task',73,NULL,'2026-11-24 22:02:57','2026-11-24 22:02:57'),
(286,2,'good','Problem solved: Design 12','Tang · Other · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:08:38','2026-11-24 22:08:38'),
(287,3,'good','Problem solved: Design 12','Tang · Other · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:08:38','2026-11-24 22:08:38'),
(288,6,'good','Problem solved: Design 12','Tang · Other · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:08:38','2026-11-24 22:08:38'),
(289,14,'good','Problem solved: Design 12','Tang · Other · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:08:38','2026-11-24 22:08:38'),
(290,15,'good','Problem solved: Design 12','Tang · Other · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:08:38','2026-11-24 22:08:38'),
(291,13,'good','Problem solved: Design 12','Tang · Other · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:08:38','2026-11-24 22:08:38'),
(292,16,'good','Problem solved: Design 12','Tang · Other · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:08:38','2026-11-24 22:08:38'),
(293,61,'good','Problem solved: Design 12','Tang · Other · flagged since 25/11/26','task',73,'2026-11-25 06:35:20','2026-11-24 22:08:38','2026-11-24 22:35:20'),
(294,12,'info','Tang · Flag cleared: Design 12','testing2 · Other · flagged since 25/11/26','task',73,NULL,'2026-11-24 22:08:38','2026-11-24 22:08:38'),
(295,2,'act','You were chosen as a Project Manager','testing112 · opened by Tang. Please confirm or decline.','confirm',22,NULL,'2026-11-24 22:38:58','2026-11-24 22:38:58'),
(296,3,'act','You were chosen as a Project Manager','testing112 · opened by Tang. Please confirm or decline.','confirm',22,NULL,'2026-11-24 22:38:58','2026-11-24 22:38:58'),
(297,12,'act','You were chosen as a PIC','testing112 · opened by Tang. Please confirm or decline.','confirm',22,NULL,'2026-11-24 22:38:58','2026-11-24 22:38:58'),
(298,14,'act','You were chosen as a PIC','testing112 · opened by Tang. Please confirm or decline.','confirm',22,NULL,'2026-11-24 22:38:58','2026-11-24 22:38:58'),
(299,3,'info','New project: testing112','Opened by Tang · PM: Ah Fa, Leon Ong · PIC: Tang, Wilson Chia, Winson · Designers: Wilson Chia · 01/12/26 → 31/12/26','project',22,NULL,'2026-11-24 22:38:58','2026-11-24 22:38:58'),
(300,2,'bad','Archived: testing112','Client cancelled · asdasdasd','project',22,NULL,'2026-11-24 22:39:52','2026-11-24 22:39:52'),
(301,3,'bad','Archived: testing112','Client cancelled · asdasdasd','project',22,NULL,'2026-11-24 22:39:52','2026-11-24 22:39:52'),
(302,12,'bad','Archived: testing112','Client cancelled · asdasdasd','project',22,NULL,'2026-11-24 22:39:52','2026-11-24 22:39:52'),
(303,14,'bad','Archived: testing112','Client cancelled · asdasdasd','project',22,NULL,'2026-11-24 22:39:52','2026-11-24 22:39:52'),
(304,2,'act','You were chosen as a Project Manager','dsfsdfsdf · opened by Tang. Please confirm or decline.','confirm',23,NULL,'2026-11-24 22:45:06','2026-11-24 22:45:06'),
(305,3,'act','You were chosen as a Project Manager','dsfsdfsdf · opened by Tang. Please confirm or decline.','confirm',23,NULL,'2026-11-24 22:45:06','2026-11-24 22:45:06'),
(306,2,'act','You were chosen as a PIC','dsfsdfsdf · opened by Tang. Please confirm or decline.','confirm',23,NULL,'2026-11-24 22:45:06','2026-11-24 22:45:06'),
(307,3,'act','You were chosen as a PIC','dsfsdfsdf · opened by Tang. Please confirm or decline.','confirm',23,NULL,'2026-11-24 22:45:06','2026-11-24 22:45:06'),
(308,12,'act','You were chosen as a PIC','dsfsdfsdf · opened by Tang. Please confirm or decline.','confirm',23,NULL,'2026-11-24 22:45:06','2026-11-24 22:45:06'),
(309,3,'info','New project: dsfsdfsdf','Opened by Tang · PM: Ah Fa, Leon Ong · PIC: Tang, Ah Fa, Leon Ong, Wilson Chia · Designers: Leon Ong, Wilson Chia · 01/12/26 → 31/12/26','project',23,NULL,'2026-11-24 22:45:06','2026-11-24 22:45:06'),
(310,2,'act','You were chosen as a Project Manager','fsdasdasda · opened by Tang. Please confirm or decline.','confirm',24,NULL,'2026-11-24 22:58:31','2026-11-24 22:58:31'),
(311,3,'act','You were chosen as a PIC','fsdasdasda · opened by Tang. Please confirm or decline.','confirm',24,NULL,'2026-11-24 22:58:31','2026-11-24 22:58:31'),
(312,3,'info','New project: fsdasdasda','Opened by Tang · PM: Ah Fa · PIC: Tang, Leon Ong · Designers: Leon Ong · 01/12/26 → 31/12/26','project',24,NULL,'2026-11-24 22:58:31','2026-11-24 22:58:31'),
(313,2,'info','Milestone added: fsdasdasda','asdasda (15/12/26) · stage Preparation','project',24,NULL,'2026-11-24 22:59:49','2026-11-24 22:59:49'),
(314,3,'info','Milestone added: fsdasdasda','asdasda (15/12/26) · stage Preparation','project',24,NULL,'2026-11-24 22:59:49','2026-11-24 22:59:49'),
(315,61,'good','Your work was accepted: Design 12','testing2','task',73,'2026-11-25 07:48:27','2026-11-24 23:01:39','2026-11-24 23:48:27'),
(316,2,'info','Tang · Work accepted: Design 12','testing2 · Design 12 (Low Chon Wai)','task',73,NULL,'2026-11-24 23:01:39','2026-11-24 23:01:39'),
(317,3,'info','Tang · Work accepted: Design 12','testing2 · Design 12 (Low Chon Wai)','task',73,NULL,'2026-11-24 23:01:39','2026-11-24 23:01:39'),
(318,12,'info','Tang · Work accepted: Design 12','testing2 · Design 12 (Low Chon Wai)','task',73,NULL,'2026-11-24 23:01:39','2026-11-24 23:01:39'),
(319,2,'info','Next stage: testing2','Preparation → Foundation · 8 days before the due date (03/12/26)','project',20,NULL,'2026-11-24 23:01:49','2026-11-24 23:01:49'),
(320,3,'info','Next stage: testing2','Preparation → Foundation · 8 days before the due date (03/12/26)','project',20,NULL,'2026-11-24 23:01:49','2026-11-24 23:01:49'),
(321,6,'info','Next stage: testing2','Preparation → Foundation · 8 days before the due date (03/12/26)','project',20,NULL,'2026-11-24 23:01:49','2026-11-24 23:01:49'),
(322,13,'info','Next stage: testing2','Preparation → Foundation · 8 days before the due date (03/12/26)','project',20,NULL,'2026-11-24 23:01:49','2026-11-24 23:01:49'),
(323,14,'info','Next stage: testing2','Preparation → Foundation · 8 days before the due date (03/12/26)','project',20,NULL,'2026-11-24 23:01:49','2026-11-24 23:01:49'),
(324,15,'info','Next stage: testing2','Preparation → Foundation · 8 days before the due date (03/12/26)','project',20,NULL,'2026-11-24 23:01:49','2026-11-24 23:01:49'),
(325,16,'info','Next stage: testing2','Preparation → Foundation · 8 days before the due date (03/12/26)','project',20,NULL,'2026-11-24 23:01:49','2026-11-24 23:01:49'),
(326,12,'info','Next stage: testing2','Preparation → Foundation · 8 days before the due date (03/12/26)','project',20,NULL,'2026-11-24 23:01:49','2026-11-24 23:01:49'),
(327,2,'bad','Archived: dsfsdfsdf','Client cancelled · Sdasd','project',23,NULL,'2026-11-24 23:11:19','2026-11-24 23:11:19'),
(328,3,'bad','Archived: dsfsdfsdf','Client cancelled · Sdasd','project',23,NULL,'2026-11-24 23:11:19','2026-11-24 23:11:19'),
(329,12,'bad','Archived: dsfsdfsdf','Client cancelled · Sdasd','project',23,NULL,'2026-11-24 23:11:19','2026-11-24 23:11:19'),
(330,2,'bad','Archived: rrrr','Duplicate or opened by mistake · asdasd','project',21,NULL,'2026-11-24 23:11:32','2026-11-24 23:11:32'),
(331,6,'bad','Archived: rrrr','Duplicate or opened by mistake · asdasd','project',21,NULL,'2026-11-24 23:11:32','2026-11-24 23:11:32'),
(332,3,'bad','Archived: rrrr','Duplicate or opened by mistake · asdasd','project',21,NULL,'2026-11-24 23:11:32','2026-11-24 23:11:32'),
(333,2,'bad','Archived: fsdasdasda','Budget or priority changed · asdasd','project',24,NULL,'2026-11-24 23:11:44','2026-11-24 23:11:44'),
(334,3,'bad','Archived: fsdasdasda','Budget or priority changed · asdasd','project',24,NULL,'2026-11-24 23:11:44','2026-11-24 23:11:44'),
(335,2,'bad','Archived: testing2','Duplicate or opened by mistake · asdasdasd','project',20,NULL,'2026-11-24 23:11:57','2026-11-24 23:11:57'),
(336,3,'bad','Archived: testing2','Duplicate or opened by mistake · asdasdasd','project',20,NULL,'2026-11-24 23:11:57','2026-11-24 23:11:57'),
(337,6,'bad','Archived: testing2','Duplicate or opened by mistake · asdasdasd','project',20,NULL,'2026-11-24 23:11:57','2026-11-24 23:11:57'),
(338,14,'bad','Archived: testing2','Duplicate or opened by mistake · asdasdasd','project',20,NULL,'2026-11-24 23:11:57','2026-11-24 23:11:57'),
(339,15,'bad','Archived: testing2','Duplicate or opened by mistake · asdasdasd','project',20,NULL,'2026-11-24 23:11:57','2026-11-24 23:11:57'),
(340,13,'bad','Archived: testing2','Duplicate or opened by mistake · asdasdasd','project',20,NULL,'2026-11-24 23:11:57','2026-11-24 23:11:57'),
(341,16,'bad','Archived: testing2','Duplicate or opened by mistake · asdasdasd','project',20,NULL,'2026-11-24 23:11:57','2026-11-24 23:11:57'),
(342,12,'bad','Archived: testing2','Duplicate or opened by mistake · asdasdasd','project',20,NULL,'2026-11-24 23:11:57','2026-11-24 23:11:57'),
(343,2,'bad','Archived: testing','Duplicate or opened by mistake · asdasd','project',19,NULL,'2026-11-24 23:12:08','2026-11-24 23:12:08'),
(344,3,'bad','Archived: testing','Duplicate or opened by mistake · asdasd','project',19,NULL,'2026-11-24 23:12:08','2026-11-24 23:12:08'),
(345,6,'bad','Archived: testing','Duplicate or opened by mistake · asdasd','project',19,NULL,'2026-11-24 23:12:08','2026-11-24 23:12:08'),
(346,12,'bad','Archived: testing','Duplicate or opened by mistake · asdasd','project',19,NULL,'2026-11-24 23:12:08','2026-11-24 23:12:08'),
(347,14,'bad','Archived: testing','Duplicate or opened by mistake · asdasd','project',19,NULL,'2026-11-24 23:12:08','2026-11-24 23:12:08'),
(348,2,'act','You were chosen as a Project Manager','yes · opened by Tang. Please confirm or decline.','confirm',25,NULL,'2026-11-24 23:13:28','2026-11-24 23:13:28'),
(349,12,'act','You were chosen as a Project Manager','yes · opened by Tang. Please confirm or decline.','confirm',25,NULL,'2026-11-24 23:13:28','2026-11-24 23:13:28'),
(350,3,'act','You were chosen as a PIC','yes · opened by Tang. Please confirm or decline.','confirm',25,NULL,'2026-11-24 23:13:28','2026-11-24 23:13:28'),
(351,3,'info','New project: yes','Opened by Tang · PM: Ah Fa, Wilson Chia · PIC: Tang, Leon Ong · Designers: Wilson Chia · 01/12/26 → 31/12/26','project',25,NULL,'2026-11-24 23:13:28','2026-11-24 23:13:28'),
(352,6,'good','Problem solved: Confirm sandbox credentials with the client','Tang · Waiting for the client · flagged since 24/11/26','task',27,NULL,'2026-11-24 23:23:32','2026-11-24 23:23:32'),
(353,41,'good','Problem solved: Confirm sandbox credentials with the client','Tang · Waiting for the client · flagged since 24/11/26','task',27,NULL,'2026-11-24 23:23:32','2026-11-24 23:23:32'),
(354,8,'good','Problem solved: Confirm sandbox credentials with the client','Tang · Waiting for the client · flagged since 24/11/26','task',27,NULL,'2026-11-24 23:23:32','2026-11-24 23:23:32'),
(355,6,'warn','Flagged: Confirm sandbox credentials with the client','Tang · Waiting for a decision or approval · waiting','task',27,NULL,'2026-11-24 23:23:45','2026-11-24 23:23:45'),
(356,41,'warn','Flagged: Confirm sandbox credentials with the client','Tang · Waiting for a decision or approval · waiting','task',27,NULL,'2026-11-24 23:23:45','2026-11-24 23:23:45'),
(357,8,'warn','Flagged: Confirm sandbox credentials with the client','Tang · Waiting for a decision or approval · waiting','task',27,NULL,'2026-11-24 23:23:45','2026-11-24 23:23:45'),
(358,2,'good','Tang started yes','Planning can begin · by Tang (PIC) · Waiting to start → Planning','project',25,NULL,'2026-11-24 23:25:20','2026-11-24 23:25:20'),
(359,3,'good','Tang started yes','Planning can begin · by Tang (PIC) · Waiting to start → Planning','project',25,NULL,'2026-11-24 23:25:20','2026-11-24 23:25:20'),
(360,12,'good','Tang started yes','Planning can begin · by Tang (PIC) · Waiting to start → Planning','project',25,NULL,'2026-11-24 23:25:20','2026-11-24 23:25:20'),
(361,2,'info','Milestone added: yes','Design sign-off (15/12/26) · stage Preparation','project',25,NULL,'2026-11-24 23:25:38','2026-11-24 23:25:38'),
(362,3,'info','Milestone added: yes','Design sign-off (15/12/26) · stage Preparation','project',25,NULL,'2026-11-24 23:25:38','2026-11-24 23:25:38'),
(363,12,'info','Milestone added: yes','Design sign-off (15/12/26) · stage Preparation','project',25,NULL,'2026-11-24 23:25:38','2026-11-24 23:25:38'),
(364,61,'act','You were given a task','Design 1 · yes · due 15/12/26','task',74,'2026-11-25 07:48:27','2026-11-24 23:25:57','2026-11-24 23:48:27'),
(365,2,'info','Tang · Task added: Design 1','yes · Low Chon Wai · due 15/12/26','task',74,NULL,'2026-11-24 23:25:57','2026-11-24 23:25:57'),
(366,12,'info','Tang · Task added: Design 1','yes · Low Chon Wai · due 15/12/26','task',74,NULL,'2026-11-24 23:25:57','2026-11-24 23:25:57'),
(367,1,'info','Low Chon Wai started: Design 1','yes','task',74,'2026-11-25 07:27:05','2026-11-24 23:26:19','2026-11-24 23:27:05'),
(368,2,'info','Low Chon Wai · Started: Design 1','yes · Not started → In progress','task',74,NULL,'2026-11-24 23:26:19','2026-11-24 23:26:19'),
(369,12,'info','Low Chon Wai · Started: Design 1','yes · Not started → In progress','task',74,NULL,'2026-11-24 23:26:19','2026-11-24 23:26:19'),
(370,1,'act','Ready for your review: Design 1','Low Chon Wai finished it · yes','task',74,'2026-11-25 07:26:49','2026-11-24 23:26:36','2026-11-24 23:26:49'),
(371,2,'info','Low Chon Wai · Submitted for review: Design 1','yes · reviewer Tang','task',74,NULL,'2026-11-24 23:26:36','2026-11-24 23:26:36'),
(372,12,'info','Low Chon Wai · Submitted for review: Design 1','yes · reviewer Tang','task',74,NULL,'2026-11-24 23:26:36','2026-11-24 23:26:36'),
(373,61,'good','Your work was accepted: Design 1','yes','task',74,'2026-11-25 07:48:27','2026-11-24 23:28:52','2026-11-24 23:48:27'),
(374,2,'info','Tang · Work accepted: Design 1','yes · Design 1 (Low Chon Wai)','task',74,NULL,'2026-11-24 23:28:52','2026-11-24 23:28:52'),
(375,12,'info','Tang · Work accepted: Design 1','yes · Design 1 (Low Chon Wai)','task',74,NULL,'2026-11-24 23:28:52','2026-11-24 23:28:52'),
(376,2,'info','Next stage: yes','Preparation → Integration · 20 days before the due date (15/12/26)','project',25,NULL,'2026-11-24 23:28:59','2026-11-24 23:28:59'),
(377,3,'info','Next stage: yes','Preparation → Integration · 20 days before the due date (15/12/26)','project',25,NULL,'2026-11-24 23:28:59','2026-11-24 23:28:59'),
(378,12,'info','Next stage: yes','Preparation → Integration · 20 days before the due date (15/12/26)','project',25,NULL,'2026-11-24 23:28:59','2026-11-24 23:28:59'),
(379,2,'bad','Archived: yes','Client cancelled · dfgdfg','project',25,NULL,'2026-11-24 23:36:44','2026-11-24 23:36:44'),
(380,3,'bad','Archived: yes','Client cancelled · dfgdfg','project',25,NULL,'2026-11-24 23:36:44','2026-11-24 23:36:44'),
(381,12,'bad','Archived: yes','Client cancelled · dfgdfg','project',25,NULL,'2026-11-24 23:36:44','2026-11-24 23:36:44'),
(382,2,'act','You were chosen as a Project Manager','yes · opened by Tang. Please confirm or decline.','confirm',26,NULL,'2026-11-24 23:51:41','2026-11-24 23:51:41'),
(383,3,'act','You were chosen as a PIC','yes · opened by Tang. Please confirm or decline.','confirm',26,NULL,'2026-11-24 23:51:41','2026-11-24 23:51:41'),
(384,3,'info','New project: yes','Opened by Tang · PM: Ah Fa · PIC: Tang, Leon Ong · Designers: Leon Ong, Wilson Chia · 01/12/26 → 31/12/26','project',26,NULL,'2026-11-24 23:51:41','2026-11-24 23:51:41'),
(385,2,'act','Prerequisite to finish: Domain name','yes · due 04/12/26 · it cannot start until this is Done. Finish it, then mark it ready.','project',26,NULL,'2026-11-24 23:51:41','2026-11-24 23:51:41'),
(386,2,'act','Prerequisite to finish: Staging server','yes · due 04/12/26 · it cannot start until this is Done. Finish it, then mark it ready.','project',26,NULL,'2026-11-24 23:51:41','2026-11-24 23:51:41'),
(387,2,'act','Prerequisite to finish: Production server + backups','yes · due 04/12/26 · it cannot start until this is Done. Finish it, then mark it ready.','project',26,NULL,'2026-11-24 23:51:41','2026-11-24 23:51:41'),
(388,2,'act','Prerequisite to finish: SSL certificate','yes · due 04/12/26 · it cannot start until this is Done. Finish it, then mark it ready.','project',26,NULL,'2026-11-24 23:51:41','2026-11-24 23:51:41'),
(389,2,'act','Prerequisite to finish: Git repository & CI','yes · due 04/12/26 · it cannot start until this is Done. Finish it, then mark it ready.','project',26,NULL,'2026-11-24 23:51:41','2026-11-24 23:51:41'),
(390,2,'bad','Archived: yes','Duplicate or opened by mistake · ddddd','project',26,NULL,'2026-11-25 00:20:49','2026-11-25 00:20:49'),
(391,3,'bad','Archived: yes','Duplicate or opened by mistake · ddddd','project',26,NULL,'2026-11-25 00:20:49','2026-11-25 00:20:49'),
(392,12,'bad','Archived: yes','Duplicate or opened by mistake · ddddd','project',26,NULL,'2026-11-25 00:20:49','2026-11-25 00:20:49'),
(393,2,'good','Restored: yes','','project',26,NULL,'2026-11-25 00:20:54','2026-11-25 00:20:54'),
(394,3,'good','Restored: yes','','project',26,NULL,'2026-11-25 00:20:54','2026-11-25 00:20:54'),
(395,12,'good','Restored: yes','','project',26,NULL,'2026-11-25 00:20:54','2026-11-25 00:20:54'),
(396,2,'bad','Archived: yes','Budget or priority changed · asa','project',26,NULL,'2026-11-25 00:20:59','2026-11-25 00:20:59'),
(397,3,'bad','Archived: yes','Budget or priority changed · asa','project',26,NULL,'2026-11-25 00:20:59','2026-11-25 00:20:59'),
(398,12,'bad','Archived: yes','Budget or priority changed · asa','project',26,NULL,'2026-11-25 00:20:59','2026-11-25 00:20:59');
/*!40000 ALTER TABLE `user_notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `username` varchar(60) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `account_type` enum('employee','client') NOT NULL DEFAULT 'employee',
  `role_id` bigint(20) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `avatar_index` smallint(5) unsigned DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `password_changed_at` datetime DEFAULT NULL,
  `failed_login_count` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `locked_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `two_factor_secret` text DEFAULT NULL,
  `two_factor_recovery_codes` text DEFAULT NULL,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_uuid_unique` (`uuid`),
  KEY `users_role_id_foreign` (`role_id`),
  KEY `users_account_type_index` (`account_type`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'5fc4a862-8cb4-40bb-b2cb-cc5b5b946f12','Tang','tang','tang@ln.test','employee',1,1,0,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,'2026-11-25 06:03:35','127.0.0.1',NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-23 00:56:23'),
(2,'8dbdb724-1be3-4473-a2e4-e77a169ba882','Ah Fa','ahfa','ahfa@ln.test','employee',2,1,1,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,'2026-11-25 05:41:18','127.0.0.1',NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(3,'6f90062a-a58c-4078-a15d-b25430c9e15a','Leon Ong','leon.ong','leon@ln.test','employee',3,1,2,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,'2026-11-25 05:40:06','127.0.0.1',NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(4,'8b16dc0a-d4aa-4b2d-8770-6416b6827297','Joe Ho','joe.ho','joeho@ln.test','employee',4,1,3,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(5,'8ff26e5a-5626-44a8-b19c-dbc45e105bd2','Designer partner A','designer.a','designer@ln.test','employee',6,1,4,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(6,'38277555-a3ce-4bfa-a94c-1b8abd786cad','Gan Siong Yi','gan.siong.yi','siongyi@ln.test','employee',5,1,5,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,'2026-11-25 03:18:55','127.0.0.1','eyJpdiI6IkJjS3piQTF6anZwR1hVNG9Way9oMlE9PSIsInZhbHVlIjoidE1hK1BCWk1KNnRJVHVjNlJXWFJEbStQRkVpT2YzL2Ywcm1FcTl2czFBcz0iLCJtYWMiOiJjYmYzNmUzZTU4MDZkNTZlYjMxNmQxYmRjNzBmYTk0MjA3ZDFlYThhNmRmMzQ4YzBmMjRlYzAyYmI5NWJjZjAwIiwidGFnIjoiIn0=','eyJpdiI6IlplWTQ2b3E2YW0zaFBqWXc0Y0pVYnc9PSIsInZhbHVlIjoiNGN1Y2tIM0Q4S3RNYUlmTUY2bExBYVhPSkRVNGZFdXkyQTloYndiSHF5b0RCYktwbXVsNVNQV1FmWmV6WXpNVWd6S2hFdzUrczhzcFNDQmNhYjVvdFVGWDRIWUEyMWJKV3V1RmJ0ZlpxL0d2TEtuTVRIaDd3WlVyMmdLUVJqRk8zN1h1RkpmZ0lQRld0U2VIdHRRSXlmQ2lteS9vUlRsN1ZxcTBXNmo5TTA0VzFFa2h1NncyaXVSS2tyaEdiQ3dVRzdBMmpJVFh4MWZ2VVFrZGRuM252bDF4c01VSy85Wmg3TDZBeDVoNjRYaEJQR0x4bTVBLzh1d3l4WG9wSkFSemNDS295T1JoekZra0xOZkdBU09xM0E9PSIsIm1hYyI6ImE3Mjc0NTE4NTU0NmZmZWE1NDVkYjEwZTRkOWUyNjk3MjFmZDUyZWExYzdiN2I0YTIzMTEwZjNkZDRjMGJlZjgiLCJ0YWciOiIifQ==',NULL,NULL,'2026-11-20 01:13:16','2026-11-21 20:30:17'),
(7,'e422bffb-794f-4e5a-840b-894b9b9f9d40','Rex','rex','rex@ln.test','employee',5,1,6,'2026-11-20 01:13:16','$2y$12$lGuznRgFFzwCUu2RXVQh8.P8ZYyIfVgJJcl7wDvfVNcJ3viUb0lz6',0,'2026-11-20 10:13:25',0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-23 21:47:48'),
(8,'fa5f7d4b-f5f8-45c0-a990-303fc55bffe6','Kai Seng (KS)','kai.seng','kaiseng@ln.test','employee',5,1,7,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-23 21:47:48'),
(9,'76e49a50-a9e3-4a3d-a2f6-b9ed07d7ce94','Gary','gary','lowcwedgetech+gary@gmail.com','employee',7,1,8,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,'2026-11-25 03:08:51','127.0.0.1',NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-21 01:20:01'),
(10,'21084f42-fb8b-4d2e-8d5c-0281e9e78bd3','Ivan','ivan','ivan@ln.test','employee',7,1,9,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,'2026-11-20 10:13:09','127.0.0.1',NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(11,'91a86087-359f-4202-bfc7-c47df1491f2b','Syndy','syndy','syndy@ln.test','employee',7,1,10,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(12,'2011c8cb-e527-4a02-9eb6-b3b2d4688269','Wilson Chia','wilson.chia','wilson.chia@ln.test','employee',5,1,52,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,'2026-11-25 03:18:06','127.0.0.1',NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-23 21:47:48'),
(13,'d5cb5a2b-340d-421a-b7df-d7f962a71b70','Jasper','jasper','jasper@ln.test','employee',7,1,31,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(14,'5e4e3737-7792-4240-b48d-9c6bea07417c','Winson','winson','winson@ln.test','employee',5,1,53,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-23 21:47:48'),
(15,'66492c36-c685-4b66-9661-3cd2adda8f93','Joseph','joseph','joseph@ln.test','employee',7,1,34,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(16,'e86cb8fb-df5e-4937-a568-11bd5061b627','Yau Long','yau.long','yau.long@ln.test','employee',7,1,55,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(17,'02b9d002-6d86-47e2-ba4a-67566e1b7854','Chris','chris','chris@ln.test','employee',7,1,21,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(18,'2c452877-99b8-4565-9b7a-a33da77b6ccc','Yu Hang','yu.hang','yu.hang@ln.test','employee',7,1,57,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(19,'aed8e086-d378-489f-af4a-c18ca2a3b3e0','Adam Lai','adam.lai','adam.lai@ln.test','employee',7,1,13,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(20,'9a8ecc40-3ac9-4278-8fca-bb7e122b9cf4','Leng','leng','leng@ln.test','employee',7,1,39,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(21,'9018cdbf-d206-4c0b-8b0a-51c4434a73a7','Adam Koh','adam.koh','adam.koh@ln.test','employee',7,1,12,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,'2026-11-24 07:48:49','127.0.0.1',NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(22,'63657435-39c3-4b45-88a5-7cbdedd2bdcf','Zhong Lin','zhong.lin','zhong.lin@ln.test','employee',7,1,58,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(23,'4bfd15b6-38f1-445a-9af2-64eb51759eff','Jun Onn','jun.onn','jun.onn@ln.test','employee',7,1,35,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(24,'6de9050d-4b09-414a-b3de-62b7ab0f8075','JY','jy','jy@ln.test','employee',7,1,37,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(25,'b15de570-edbe-4be8-835d-017bbc94622f','Darren','darren','darren@ln.test','employee',7,1,22,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(26,'d423e09c-251a-43a0-835b-71fd71d85868','Wong Wei Yee','wong.wei.yee','wong.wei.yee@ln.test','employee',5,1,54,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(27,'4632a942-eaa9-4aa0-8529-1a40696a4818','Tang Sheng','tang.sheng','tang.sheng@ln.test','employee',7,1,50,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(28,'1e330197-4676-452e-b5cf-4ef6a882cd9c','James','james','james@ln.test','employee',7,1,29,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,'2026-11-25 03:49:52','127.0.0.1',NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(29,'62bcac29-fcb6-4422-b807-5ec882756d33','Yi Ling','yi.ling','yi.ling@ln.test','employee',7,1,56,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(30,'396ea36e-bef2-4028-8db7-ed0fb4ce00de','Oswald','oswald','oswald@ln.test','employee',7,1,43,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(31,'0852bb22-a790-4d74-b029-b94f333e8191','Ryan','ryan','ryan@ln.test','employee',7,1,46,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(32,'d056d8a0-8c2d-4b94-8d65-e1f4e7e71209','Tee Chien Yap','tee.chien.yap','tee.chien.yap@ln.test','employee',5,1,51,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(33,'4d4455a6-a653-4c26-a314-7a14a7d05182','Jeff Yeoh','jeff.yeoh','jeff.yeoh@ln.test','employee',5,1,32,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-23 21:47:48'),
(34,'e766f3e4-6dce-45b7-9c74-d1137bc4179a','KY','ky','ky@ln.test','employee',7,1,38,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(35,'d9a48fb5-e82b-44e7-9355-ebe618cfc397','AK','ak','ak@ln.test','employee',7,1,15,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(36,'3e3d13b1-b9aa-4488-8cbf-212550c4e433','Sin Yee','sin.yee','sin.yee@ln.test','employee',7,1,48,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(37,'5c9cd6af-9b80-43ce-8aad-cf9950ac5324','Nicholas','nicholas','nicholas@ln.test','employee',5,1,42,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-23 21:47:48'),
(38,'eb27220d-9264-493f-949e-754679848580','Szen Yew','szen.yew','szen.yew@ln.test','employee',7,1,49,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(39,'a578085d-5a2f-4abb-9394-5e2b446a447e','Mei Yi','mei.yi','mei.yi@ln.test','employee',7,1,41,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(40,'39af847f-0c40-4d0c-8146-677aa5ce15fa','Jonathan','jonathan','jonathan@ln.test','employee',7,1,33,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(41,'18f1981e-84f6-40c1-919d-dd37e78ee007','Ee Xin','ee.xin','ee.xin@ln.test','employee',4,1,25,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(42,'5dddc7ef-1c43-4a69-85cc-7394a2afd242','Ellie','ellie','ellie@ln.test','employee',7,1,26,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(43,'a882b89c-d1b9-4bde-9964-56851ef5725b','Angie','angie','angie@ln.test','employee',5,1,16,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,'2026-11-24 07:37:55','127.0.0.1',NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(44,'e9220114-8a1b-4862-87d0-33a66da5e0ba','Edwind','edwind','edwind@ln.test','employee',7,1,24,'2026-11-20 01:13:16','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:16','2026-11-20 01:13:16'),
(45,'a104bebd-1083-40bd-ac04-c1780825927b','Brian','brian','brian@ln.test','employee',7,1,18,'2026-11-20 01:13:17','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:17','2026-11-20 01:13:17'),
(46,'c76cbe64-3fa8-4e6c-83ee-50ec2c8f3ab0','Iryse','iryse','iryse@ln.test','employee',7,1,28,'2026-11-20 01:13:17','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:17','2026-11-20 01:13:17'),
(47,'a2d612f6-8e24-4627-8ca8-6c4138a8bf96','Ryu','ryu','ryu@ln.test','employee',7,1,47,'2026-11-20 01:13:17','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:17','2026-11-20 01:13:17'),
(48,'76cf0b29-5c52-42e8-be84-9c0af6266731','Carmen','carmen','carmen@ln.test','employee',7,1,19,'2026-11-20 01:13:17','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:17','2026-11-20 01:13:17'),
(49,'1fb6e4ac-939c-4e7b-aa78-5de5d8816d44','Adrian','adrian','adrian@ln.test','employee',7,1,14,'2026-11-20 01:13:17','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:17','2026-11-20 01:13:17'),
(50,'d9a65803-2af8-4a47-aa75-1b4c764d1dd2','Catherine','catherine','catherine@ln.test','employee',7,1,20,'2026-11-20 01:13:17','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:17','2026-11-20 01:13:17'),
(51,'7d5cd520-3467-4af5-8c09-9ca581882f9e','Ronnie','ronnie','ronnie@ln.test','employee',7,1,45,'2026-11-20 01:13:17','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:17','2026-11-20 01:13:17'),
(52,'d62d2cbc-0ad0-4549-bb06-8ca681622465','Jun Yee','jun.yee','jun.yee@ln.test','employee',5,1,36,'2026-11-20 01:13:17','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:17','2026-11-23 21:47:48'),
(53,'b8a51f7f-b96a-46ba-80ed-10df23139358','Baefynne','baefynne','baefynne@ln.test','employee',7,1,17,'2026-11-20 01:13:17','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:17','2026-11-20 01:13:17'),
(54,'a3d300b2-0e03-4ed2-a019-20a4f9d31a11','Aaron Tan','aaron.tan','aaron.tan@ln.test','employee',6,1,NULL,'2026-11-20 01:13:17','$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 01:13:17','2026-11-20 01:13:17'),
(55,'b92cd4b9-b95a-4da2-acfe-6cf0988997d7','Minh Anh','orchid.minhanh',NULL,'client',8,1,11,NULL,'$2y$12$qH7VEizeXjLnWqkwhTqzp.a9S0oWCNCnZ6y1YZafr.HW7PsKrIei6',1,'2026-11-25 08:21:43',0,NULL,'2026-11-25 01:23:49','127.0.0.1',NULL,NULL,NULL,NULL,'2026-11-20 02:07:24','2026-11-25 00:21:43'),
(56,'cee64ee2-a773-4fc0-ae2b-c9cb9d4a6c66','Quoc Bao','orchid.quocbao',NULL,'client',8,1,44,NULL,'$2y$12$9aszKD3PXa0ohQhWhPn6puCcJ4GFF8ptZXmDIzqvsxmo1qKb7yJoa',1,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 02:07:24','2026-11-20 02:07:24'),
(57,'3a1e6e9c-0142-452c-8c33-68b27402e888','Linh','sje.linh',NULL,'client',8,1,40,NULL,'$2y$12$9aszKD3PXa0ohQhWhPn6puCcJ4GFF8ptZXmDIzqvsxmo1qKb7yJoa',1,NULL,3,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 02:07:24','2026-11-20 02:07:24'),
(58,'7c129a22-9b29-4607-99f0-b242e51829e3','Jasmine Koh','merlion.jasmine',NULL,'client',8,1,30,NULL,'$2y$12$9aszKD3PXa0ohQhWhPn6puCcJ4GFF8ptZXmDIzqvsxmo1qKb7yJoa',0,NULL,0,NULL,'2026-10-30 10:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-20 02:07:24','2026-11-20 02:07:24'),
(59,'40e2a3bb-ebd9-42e0-bbaf-c8b24fc87129','Darren Teo','merlion.darren',NULL,'client',8,1,23,NULL,'$2y$12$9aszKD3PXa0ohQhWhPn6puCcJ4GFF8ptZXmDIzqvsxmo1qKb7yJoa',0,NULL,5,'2026-11-20 10:07:24','2026-10-21 10:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-20 02:07:24','2026-11-20 02:07:24'),
(60,'68ce9022-520c-49ef-b73a-e1e55b4e5403','Hafiz','straits.hafiz',NULL,'client',8,1,27,NULL,'$2y$12$9aszKD3PXa0ohQhWhPn6puCcJ4GFF8ptZXmDIzqvsxmo1qKb7yJoa',1,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-20 02:07:24','2026-11-20 02:07:24'),
(61,'07db7970-b0ab-42e5-bd62-be20b2c80d4e','Low Chon Wai','low.low','lowc@gmail.com','employee',7,1,NULL,NULL,'$2y$12$gkLl/SKm7am0BJfvsK/IZuBG8VECFW2JmPxBlgHraWri9Zw.P8h7S',0,'2026-11-25 05:54:50',0,NULL,'2026-11-25 05:54:42','127.0.0.1',NULL,NULL,NULL,NULL,'2026-11-23 23:05:01','2026-11-24 21:54:50');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `work_links`
--

DROP TABLE IF EXISTS `work_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `work_links` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned DEFAULT NULL,
  `campaign_id` bigint(20) unsigned DEFAULT NULL,
  `kind` varchar(10) NOT NULL,
  `url` varchar(1000) NOT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `added_on` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `work_links_project_id_kind_unique` (`project_id`,`kind`),
  UNIQUE KEY `work_links_campaign_id_kind_unique` (`campaign_id`,`kind`),
  KEY `work_links_added_by_foreign` (`added_by`),
  CONSTRAINT `work_links_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `work_links_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `work_links_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `work_links`
--

LOCK TABLES `work_links` WRITE;
/*!40000 ALTER TABLE `work_links` DISABLE KEYS */;
INSERT INTO `work_links` VALUES
(1,14,NULL,'staging','https://staging.eu9sg-booking.example',4,'2026-11-22','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(2,15,NULL,'staging','https://staging.77w-promo.example',41,'2026-11-22','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(3,16,NULL,'staging','https://staging.dj8.example',4,'2026-11-22','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(4,16,NULL,'live','https://www.dj8.example',4,'2026-11-22','2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `work_links` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `work_requirements`
--

DROP TABLE IF EXISTS `work_requirements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `work_requirements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `project_id` bigint(20) unsigned DEFAULT NULL,
  `campaign_id` bigint(20) unsigned DEFAULT NULL,
  `kind` varchar(10) NOT NULL,
  `note` varchar(300) DEFAULT NULL,
  `url` varchar(1000) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_size` bigint(20) unsigned DEFAULT NULL,
  `file_mime` varchar(120) DEFAULT NULL,
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `added_on` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `work_requirements_uuid_unique` (`uuid`),
  KEY `work_requirements_project_id_foreign` (`project_id`),
  KEY `work_requirements_campaign_id_foreign` (`campaign_id`),
  KEY `work_requirements_added_by_foreign` (`added_by`),
  CONSTRAINT `work_requirements_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `work_requirements_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `work_requirements_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `work_requirements`
--

LOCK TABLES `work_requirements` WRITE;
/*!40000 ALTER TABLE `work_requirements` DISABLE KEYS */;
INSERT INTO `work_requirements` VALUES
(1,'96a5b1dd-d349-4012-977c-5d505c236c75',10,NULL,'link','Current member portal','https://www.neko89.example/member',NULL,NULL,NULL,NULL,4,'2026-11-24','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(2,'fcdf9de8-66a4-44f7-a1af-a419403cec99',10,NULL,'link','Scope document (shared drive)','https://drive.example.com/neko89-portal-scope',NULL,NULL,NULL,NULL,4,'2026-11-24','2026-11-24 18:55:16','2026-11-24 18:55:16'),
(3,'b8477d37-09e3-4a92-a9ab-6b7775c5f6a0',11,NULL,'link','Provider API documentation','https://docs.payprovider.example/api/v3',NULL,NULL,NULL,NULL,41,'2026-11-19','2026-11-24 18:55:16','2026-11-24 18:55:16');
/*!40000 ALTER TABLE `work_requirements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'pms'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-25 16:27:20
-- MariaDB dump 10.19  Distrib 10.11.16-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: pms
-- ------------------------------------------------------
-- Server version	10.11.20-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-25 16:27:20
