-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               10.11.20-MariaDB - MariaDB Server
-- Server OS:                    Win64
-- HeidiSQL Version:             12.21.0.7344
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for pms
CREATE DATABASE IF NOT EXISTS `pms` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;
USE `pms`;

-- Dumping structure for table pms.activity_logs
CREATE TABLE IF NOT EXISTS `activity_logs` (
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
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.activity_logs: ~35 rows (approximately)
INSERT INTO `activity_logs` (`id`, `project_id`, `campaign_id`, `task_id`, `user_id`, `action`, `detail`, `reason`, `created_at`, `updated_at`) VALUES
	(1, 1, NULL, NULL, 3, 'Created', 'PM: Joe Ho, Ee Xin · PIC: Gan Siong Yi · 03/11/2026 → 30/01/2027', NULL, '2026-11-02 01:30:00', '2026-11-02 01:30:00'),
	(2, 1, NULL, NULL, 4, 'Confirmed', 'as Project Manager', NULL, '2026-11-02 02:15:00', '2026-11-02 02:15:00'),
	(3, 1, NULL, NULL, 6, 'Confirmed', 'as PIC', NULL, '2026-11-02 03:15:00', '2026-11-02 03:15:00'),
	(4, 1, NULL, NULL, 41, 'Confirmed', 'as Project Manager', NULL, '2026-11-02 04:15:00', '2026-11-02 04:15:00'),
	(5, 2, NULL, NULL, 4, 'Created', 'PM: Joe Ho · PIC: Gan Siong Yi · 16/11/2026 → 15/03/2027', NULL, '2026-11-09 01:30:00', '2026-11-09 01:30:00'),
	(6, 2, NULL, NULL, 6, 'Confirmed', 'as PIC', NULL, '2026-11-09 02:15:00', '2026-11-09 02:15:00'),
	(7, 3, NULL, NULL, 2, 'Created', 'PM: Ee Xin · PIC: Wong Wei Yee · 23/11/2026 → 20/02/2027', NULL, '2026-11-06 01:30:00', '2026-11-06 01:30:00'),
	(8, 3, NULL, NULL, 26, 'Confirmed', 'as PIC', NULL, '2026-11-06 02:15:00', '2026-11-06 02:15:00'),
	(9, 3, NULL, NULL, 41, 'Confirmed', 'as Project Manager', NULL, '2026-11-06 03:15:00', '2026-11-06 03:15:00'),
	(10, 4, NULL, NULL, 5, 'Created', 'PM: Joe Ho · PIC: Tee Chien Yap · 01/12/2026 → 31/03/2027', NULL, '2026-11-07 01:30:00', '2026-11-07 01:30:00'),
	(11, 4, NULL, NULL, 32, 'Confirmed', 'as PIC', NULL, '2026-11-07 02:15:00', '2026-11-07 02:15:00'),
	(12, 5, NULL, NULL, 41, 'Created', 'PM: Joe Ho, Ee Xin · PIC: Gan Siong Yi · 30/11/2026 → 26/02/2027', NULL, '2026-11-11 01:30:00', '2026-11-11 01:30:00'),
	(13, 6, NULL, NULL, 3, 'Created', 'PM: Ee Xin · PIC: Tee Chien Yap · 26/10/2026 → 18/11/2026', NULL, '2026-10-20 01:30:00', '2026-10-20 01:30:00'),
	(14, 6, NULL, NULL, 32, 'Confirmed', 'as PIC', NULL, '2026-10-20 02:15:00', '2026-10-20 02:15:00'),
	(15, 6, NULL, NULL, 41, 'Confirmed', 'as Project Manager', NULL, '2026-10-20 03:15:00', '2026-10-20 03:15:00'),
	(16, 1, NULL, NULL, 9, 'Delay recorded', 'Email templates · Waiting for another team · 1 day lost · responsible: Jun Yee', 'Waiting for the email account from the System team', '2026-11-10 01:10:00', '2026-11-10 01:10:00'),
	(17, 1, NULL, NULL, 32, 'Work accepted', 'Page wireframes (Jeff Yeoh)', NULL, '2026-11-10 03:40:00', '2026-11-10 03:40:00'),
	(18, 1, NULL, NULL, 4, 'Milestone added', 'Client content collected (09/11/2026) · stage Preparation', NULL, '2026-11-12 02:05:00', '2026-11-12 02:05:00'),
	(19, 1, NULL, NULL, 6, 'Returned for rework', 'Payment webhook (Gary) · Items missing', 'Add the refund event.', '2026-11-18 08:20:00', '2026-11-18 08:20:00'),
	(20, 2, NULL, NULL, NULL, 'Stage moved', 'Preparation → Features · every milestone in Preparation is done · no milestones in Foundation', NULL, '2026-11-22 07:17:30', '2026-11-22 07:17:30'),
	(21, NULL, 1, NULL, 3, 'Created', 'Christmas Event · 7 features · 20 brand tasks', NULL, '2026-10-15 01:00:00', '2026-10-15 01:00:00'),
	(22, 7, NULL, NULL, 1, 'Created', 'PM: Leon Ong · PIC: Wilson Chia · Designers: Winson · 29/11/2026 → 29/12/2026', NULL, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(23, 7, NULL, NULL, 1, 'Template applied', 'Website build · 6 milestones (owner Wilson Chia for now)', NULL, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(24, 7, NULL, NULL, 3, 'Confirmed', 'as Project Manager', NULL, '2026-11-22 19:58:37', '2026-11-22 19:58:37'),
	(25, 7, NULL, NULL, 12, 'Confirmed', 'as PIC', NULL, '2026-11-22 19:59:17', '2026-11-22 19:59:17'),
	(26, 7, NULL, NULL, 12, 'Stage changed', 'Waiting for confirmation → Planning (everyone confirmed)', NULL, '2026-11-22 19:59:17', '2026-11-22 19:59:17'),
	(27, 7, NULL, 22, 12, 'Task added', 'Design · Adam Koh · due 01/12/2026', NULL, '2026-11-22 20:00:39', '2026-11-22 20:00:39'),
	(28, 7, NULL, 22, 21, 'Progress update', 'Design · 0% → 5%', 'figma https://www.figma.com/', '2026-11-22 20:02:17', '2026-11-22 20:02:17'),
	(29, 7, NULL, 22, 21, 'Submitted for review', 'Design · reviewer Wilson Chia · 1 link', 'done jor', '2026-11-22 20:02:49', '2026-11-22 20:02:49'),
	(30, 7, NULL, 23, 1, 'Task added', 'API · Adam Koh · due 01/12/2026', NULL, '2026-11-22 20:12:15', '2026-11-22 20:12:15'),
	(31, 7, NULL, 23, 21, 'Progress update', 'API · 0% → 45%', 'almost', '2026-11-22 20:12:35', '2026-11-22 20:12:35'),
	(32, 7, NULL, 22, 12, 'Returned for rework', 'Design (Adam Koh) · Items missing', 'try again', '2026-11-22 20:22:55', '2026-11-22 20:22:55'),
	(33, 7, NULL, 22, 21, 'Submitted for review', 'Design · reviewer Wilson Chia', 'done please check', '2026-11-22 20:24:34', '2026-11-22 20:24:34'),
	(34, 7, NULL, 22, 12, 'Work accepted', 'Design (Adam Koh)', NULL, '2026-11-22 20:24:45', '2026-11-22 20:24:45'),
	(35, 7, NULL, 22, 12, 'Reopened', 'Design (Adam Koh) · Done → Rework', 'fixe it', '2026-11-22 20:25:03', '2026-11-22 20:25:03'),
	(36, NULL, 1, NULL, 55, 'Requirements updated', 'Attendance Map (Old) · B789 (VN) · version 1 by Minh Anh from Orchid Lane Holdings · 8 things changed', NULL, '2026-11-23 00:44:35', '2026-11-23 00:44:35'),
	(37, NULL, 1, NULL, 55, 'Requirements updated', 'Attendance Map (Old) · B789 (VN) · version 2 by Minh Anh from Orchid Lane Holdings · 3 things changed', NULL, '2026-11-23 00:45:45', '2026-11-23 00:45:45');

-- Dumping structure for table pms.audit_logs
CREATE TABLE IF NOT EXISTS `audit_logs` (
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
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.audit_logs: ~20 rows (approximately)
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `item`, `detail`, `result`, `ip_address`, `created_at`) VALUES
	(1, 1, 'Settings changed', 'Two-factor authentication', '2FA: off → on', 'Success', '127.0.0.1', '2026-11-20 18:03:58'),
	(2, 1, 'Settings changed', 'Two-factor authentication', '2FA: on → off', 'Success', '127.0.0.1', '2026-11-21 20:15:43'),
	(3, 1, 'Settings changed', 'Two-factor authentication', '2FA: off → on', 'Success', '127.0.0.1', '2026-11-21 20:16:01'),
	(4, 6, 'Password change', 'Gan Siong Yi · gan.siong.yi', 'Current password was wrong', 'Failed', '127.0.0.1', '2026-11-21 20:29:57'),
	(5, 3, 'Account switched off', 'Syndy · LN-0035', NULL, 'Success', '127.0.0.1', '2026-11-21 20:54:06'),
	(6, 3, 'Account switched on', 'Syndy · LN-0035', NULL, 'Success', '127.0.0.1', '2026-11-21 20:54:12'),
	(7, 1, 'Password reset', 'Minh Anh · Orchid Lane Holdings', 'Temporary password; must choose a new one at the next sign-in', 'Success', '127.0.0.1', '2026-11-22 07:16:59'),
	(8, 1, 'Stage moved', 'Project: Mobile app phase 2', 'Preparation → Features (automatic)', 'Success', '127.0.0.1', '2026-11-22 07:17:30'),
	(9, 1, 'Team lead added', 'Back End', 'Chris', 'Success', '127.0.0.1', '2026-11-22 17:19:01'),
	(10, 1, 'Team lead removed', 'Back End', 'Chris', 'Success', '127.0.0.1', '2026-11-22 17:19:02'),
	(11, 1, 'Password reset', 'Minh Anh · Orchid Lane Holdings', 'Temporary password; must choose a new one at the next sign-in', 'Success', '127.0.0.1', '2026-11-22 17:52:13'),
	(12, 1, 'Created', 'Project: Booking system', 'PM: Leon Ong · PIC: Wilson Chia · Designers: Winson · 29/11/2026 → 29/12/2026', 'Success', '127.0.0.1', '2026-11-22 18:54:26'),
	(13, 1, 'Template applied', 'Project: Booking system', 'Website build · 6 milestones (owner Wilson Chia for now)', 'Success', '127.0.0.1', '2026-11-22 18:54:26'),
	(14, 1, 'Account switched off', 'James · LN-0025', NULL, 'Success', '127.0.0.1', '2026-11-22 19:28:02'),
	(15, 1, 'Account switched on', 'James · LN-0025', NULL, 'Success', '127.0.0.1', '2026-11-22 19:28:03'),
	(16, 3, 'Confirmed', 'Project: Booking system', 'as Project Manager', 'Success', '127.0.0.1', '2026-11-22 19:58:37'),
	(17, 12, 'Confirmed', 'Project: Booking system', 'as PIC', 'Success', '127.0.0.1', '2026-11-22 19:59:17'),
	(18, 12, 'Stage changed', 'Project: Booking system', 'Waiting for confirmation → Planning (everyone confirmed)', 'Success', '127.0.0.1', '2026-11-22 19:59:17'),
	(19, 12, 'Task added', 'Project: Booking system', 'Design · Adam Koh · due 01/12/2026', 'Success', '127.0.0.1', '2026-11-22 20:00:39'),
	(20, 1, 'Task added', 'Project: Booking system', 'API · Adam Koh · due 01/12/2026', 'Success', '127.0.0.1', '2026-11-22 20:12:15'),
	(21, 1, 'Password reset', 'Minh Anh · Orchid Lane Holdings', 'Temporary password; must choose a new one at the next sign-in', 'Success', '127.0.0.1', '2026-11-23 00:37:05'),
	(22, 55, 'Requirements updated', 'Campaign: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 1 by Minh Anh from Orchid Lane Holdings · 8 things changed', 'Success', '127.0.0.1', '2026-11-23 00:44:35'),
	(23, 55, 'Requirements updated', 'Campaign: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 2 by Minh Anh from Orchid Lane Holdings · 3 things changed', 'Success', '127.0.0.1', '2026-11-23 00:45:45');

-- Dumping structure for table pms.brand_domains
CREATE TABLE IF NOT EXISTS `brand_domains` (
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

-- Dumping data for table pms.brand_domains: ~0 rows (approximately)

-- Dumping structure for table pms.brands
CREATE TABLE IF NOT EXISTS `brands` (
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

-- Dumping data for table pms.brands: ~9 rows (approximately)
INSERT INTO `brands` (`id`, `client_id`, `name`, `region`, `site`, `created_at`, `updated_at`) VALUES
	(1, 1, 'Neko89', 'VN', NULL, '2026-11-22 01:28:17', '2026-11-22 01:28:17'),
	(2, 1, 'B789', 'VN', NULL, '2026-11-22 01:28:17', '2026-11-22 01:28:17'),
	(3, 1, 'H5', 'VN', NULL, '2026-11-22 01:28:17', '2026-11-22 01:28:17'),
	(4, 2, 'EU9', 'VN', NULL, '2026-11-22 01:28:17', '2026-11-22 01:28:17'),
	(5, 2, 'E9', 'VN', NULL, '2026-11-22 01:28:17', '2026-11-22 01:28:17'),
	(6, 3, 'EU9', 'SG', NULL, '2026-11-22 01:28:17', '2026-11-22 01:28:17'),
	(7, 3, '77W', 'SG', NULL, '2026-11-22 01:28:17', '2026-11-22 01:28:17'),
	(8, 4, 'EU9', 'MY', NULL, '2026-11-22 01:28:17', '2026-11-22 01:28:17'),
	(9, 4, 'DJ8', 'MY', NULL, '2026-11-22 01:28:17', '2026-11-22 01:28:17');

-- Dumping structure for table pms.cache
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.cache: ~68 rows (approximately)
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
	('laravel-cache-0ee4bde55300b9e40cc90a9528a509a2', 'i:2;', 1795423698),
	('laravel-cache-0ee4bde55300b9e40cc90a9528a509a2:timer', 'i:1795423698;', 1795423698),
	('laravel-cache-141e1f7d0081b80ce7e503a049bb9fad', 'i:1;', 1795358474),
	('laravel-cache-141e1f7d0081b80ce7e503a049bb9fad:timer', 'i:1795358474;', 1795358474),
	('laravel-cache-26dd4e4a21019c1c7830c516b118503d', 'i:5;', 1795225465),
	('laravel-cache-26dd4e4a21019c1c7830c516b118503d:timer', 'i:1795225465;', 1795225465),
	('laravel-cache-2d7ca54fec0919e42e8430531aebef2f', 'i:1;', 1795225452),
	('laravel-cache-2d7ca54fec0919e42e8430531aebef2f:timer', 'i:1795225452;', 1795225452),
	('laravel-cache-354f97dd0912af086b5cb3ef052fc6f0', 'i:1;', 1795320898),
	('laravel-cache-354f97dd0912af086b5cb3ef052fc6f0:timer', 'i:1795320898;', 1795320898),
	('laravel-cache-41d15877fb3f7499439f8706b0a658a9', 'i:1;', 1795423114),
	('laravel-cache-41d15877fb3f7499439f8706b0a658a9:timer', 'i:1795423114;', 1795423114),
	('laravel-cache-58a529729abdfedf1f6a0f17c1ebdaf4', 'i:1;', 1795423208),
	('laravel-cache-58a529729abdfedf1f6a0f17c1ebdaf4:timer', 'i:1795423208;', 1795423208),
	('laravel-cache-6374a8f5f4c31753f272ec16994b1d89', 'i:1;', 1795225449),
	('laravel-cache-6374a8f5f4c31753f272ec16994b1d89:timer', 'i:1795225449;', 1795225449),
	('laravel-cache-7814220a981a0adcb2ac22c9e5896be5', 'i:1;', 1795225451),
	('laravel-cache-7814220a981a0adcb2ac22c9e5896be5:timer', 'i:1795225451;', 1795225451),
	('laravel-cache-7ccc1a24ee16c2e70e3fc76b5f9ef1d1', 'i:5;', 1795320468),
	('laravel-cache-7ccc1a24ee16c2e70e3fc76b5f9ef1d1:timer', 'i:1795320468;', 1795320468),
	('laravel-cache-8394ab11329575851d3b28366f14d9f9', 'i:1;', 1795226601),
	('laravel-cache-8394ab11329575851d3b28366f14d9f9:timer', 'i:1795226601;', 1795226601),
	('laravel-cache-86cefaa851f845747c74bd6ce37e3267', 'i:5;', 1795320415),
	('laravel-cache-86cefaa851f845747c74bd6ce37e3267:timer', 'i:1795320415;', 1795320415),
	('laravel-cache-95a20d6cb051703f635c9826a2701b03', 'i:1;', 1795225454),
	('laravel-cache-95a20d6cb051703f635c9826a2701b03:timer', 'i:1795225454;', 1795225454),
	('laravel-cache-9decf738a04d2ebc2e065efe98ea576f', 'i:1;', 1795412366),
	('laravel-cache-9decf738a04d2ebc2e065efe98ea576f:timer', 'i:1795412366;', 1795412366),
	('laravel-cache-b0117ce78cf84acfc7e4af4f1b1cbc52', 'i:1;', 1795406367),
	('laravel-cache-b0117ce78cf84acfc7e4af4f1b1cbc52:timer', 'i:1795406367;', 1795406367),
	('laravel-cache-d288cb8c506bc432c1cea8934fb182f8', 'i:1;', 1795225450),
	('laravel-cache-d288cb8c506bc432c1cea8934fb182f8:timer', 'i:1795225450;', 1795225450),
	('laravel-cache-eb80bca5bca114c2e510aa70edd4aab3', 'i:1;', 1795423202),
	('laravel-cache-eb80bca5bca114c2e510aa70edd4aab3:timer', 'i:1795423202;', 1795423202),
	('laravel-cache-f4b7d21f9c7a99114d9d3fc3b409ccc9', 'i:1;', 1795322707),
	('laravel-cache-f4b7d21f9c7a99114d9d3fc3b409ccc9:timer', 'i:1795322707;', 1795322707),
	('laravel-cache-forgot:127.0.0.1', 'i:2;', 1795224434),
	('laravel-cache-forgot:127.0.0.1:timer', 'i:1795224434;', 1795224434),
	('laravel-cache-fortify.2fa_codes.0216ce211976c47d89816b75189e0f8e', 'i:59844033;', 1795321064),
	('laravel-cache-fortify.2fa_codes.05d29a033efc2be7940ecfc3a766aaec', 'i:59844208;', 1795326320),
	('laravel-cache-fortify.2fa_codes.0b87d231b8d3eb28526c35aacd7fc143', 'i:59847438;', 1795423208),
	('laravel-cache-fortify.2fa_codes.113209b7fd585b0036ccf5642039c8da', 'i:59847268;', 1795418128),
	('laravel-cache-fortify.2fa_codes.1f7441e63e2fd8a0c78f3a78b084b978', 'i:59846872;', 1795406244),
	('laravel-cache-fortify.2fa_codes.21c68e5fbd7c9ab5e3dfc62309a96d37', 'i:59846666;', 1795400066),
	('laravel-cache-fortify.2fa_codes.32cb93edd4f06a6db51e919f60f11404', 'i:59844068;', 1795322121),
	('laravel-cache-fortify.2fa_codes.57e660b26eeaee4c16217cccd091434b', 'i:59846743;', 1795402366),
	('laravel-cache-fortify.2fa_codes.848d3ee3255e28cdc2c0e2f80ffd5057', 'i:59846630;', 1795398967),
	('laravel-cache-fortify.2fa_codes.a364e82928ab3b1ecab00a5114c5c3e7', 'i:59840937;', 1795228193),
	('laravel-cache-fortify.2fa_codes.ad1831b70606c4668965ec6601dddb14', 'i:59844026;', 1795320851),
	('laravel-cache-fortify.2fa_codes.d0ede9f9e6d20d92c415f3e197ba03c6', 'i:59846875;', 1795406333),
	('laravel-cache-fortify.2fa_codes.d37e52575ee6c22c2f800d0306289ef5', 'i:59845326;', 1795359865),
	('laravel-cache-fortify.2fa_codes.d59cb018729d9c129e4952586df4d70e', 'i:59846751;', 1795402613),
	('laravel-cache-fortify.2fa_codes.ede0d44e85983bab6d7631ef3e521a95', 'i:59847414;', 1795422505),
	('laravel-cache-fortify.2fa_codes.ee16649ec561d83555d96d6f0563a50a', 'i:59846556;', 1795396760),
	('laravel-cache-login-unknown:07f1bae04f5dbe2ac4772d437e5f429953f3fe34a9816d96a7fbcd2bc6755e1f', 'i:1;', 1797817394),
	('laravel-cache-login-unknown:139ba27c774be0653061a380f5ff1f7f9eee2c92c5a13716ae0c05663812cfe6', 'i:1;', 1797817389),
	('laravel-cache-login-unknown:35f91566a687c0b374663048fc6eab9cf7a0513e8f096cdf1ca2ba6986fa8f23', 'i:1;', 1797818541),
	('laravel-cache-login-unknown:3ae0ab760333b431bbd8213ada89ef81a49e4df5f0246ffc53f51af71badf4df', 'i:1;', 1797912838),
	('laravel-cache-login-unknown:5bd67af5d1024ba8b959b9068d84cb26e417a075c3782caf2af99744a5b0fb1e', 'i:5;', 1797912355),
	('laravel-cache-login-unknown:89eb1f84e5d2741e250ff1d003e91969addb1724557fbc1e0ab608e09ff047f9', 'i:1;', 1797817392),
	('laravel-cache-login-unknown:96b0c73d07c8f27a09297c88238f593da5fc785030a6159fe05853121bb56fcc', 'i:1;', 1797817393),
	('laravel-cache-login-unknown:a1493bd7f79d71787a78ad713bb6b1dc1a74f174a08da3d4c671dbc636526f3b', 'i:5;', 1797817406),
	('laravel-cache-login-unknown:afa484a643d48c875b4f40499abbd360255635527613d71b95f567bdb928ea90', 'i:5;', 1797912408),
	('laravel-cache-login-unknown:d451a8ca429e2f3d429907596033a9a65375d22cef64f3602d509da617cbf3a3', 'i:1;', 1797817390),
	('laravel-cache-pms.system_settings', 'a:3:{s:18:"two_factor_enabled";b:1;s:15:"session_timeout";i:30;s:15:"employee_number";a:3:{s:4:"next";i:52;s:6:"digits";i:4;s:7:"pattern";s:8:"LN-{seq}";}}', 2110680961),
	('laravel-cache-profile-live:6', 'i:1;', 1795322553),
	('laravel-cache-profile-live:6:timer', 'i:1795322553;', 1795322553),
	('laravel-cache-profile-password:6', 'i:1;', 1795321857),
	('laravel-cache-profile-password:6:timer', 'i:1795321857;', 1795321857);

-- Dumping structure for table pms.cache_locks
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.cache_locks: ~0 rows (approximately)

-- Dumping structure for table pms.campaign_brands
CREATE TABLE IF NOT EXISTS `campaign_brands` (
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
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.campaign_brands: ~9 rows (approximately)
INSERT INTO `campaign_brands` (`id`, `campaign_id`, `brand_id`, `go_live_at`, `deadline_at`, `created_at`, `updated_at`) VALUES
	(1, 1, 1, '2026-11-01 10:00:00', '2026-10-29 18:00:00', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(2, 1, 2, '2026-12-01 10:00:00', '2026-11-28 18:00:00', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(3, 1, 3, '2026-12-01 10:00:00', '2026-11-28 18:00:00', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(4, 1, 4, '2026-11-01 10:00:00', '2026-10-29 18:00:00', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(5, 1, 5, '2026-12-10 12:00:00', '2026-12-07 18:00:00', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(6, 1, 6, '2026-12-05 09:00:00', '2026-12-02 18:00:00', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(7, 1, 7, '2026-12-14 12:00:00', '2026-12-11 18:00:00', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(8, 1, 8, '2026-12-15 12:00:00', '2026-12-12 18:00:00', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(9, 1, 9, '2026-12-12 12:00:00', '2026-12-09 18:00:00', '2026-11-22 17:57:42', '2026-11-22 17:57:42');

-- Dumping structure for table pms.campaign_features
CREATE TABLE IF NOT EXISTS `campaign_features` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `campaign_features_campaign_id_foreign` (`campaign_id`),
  CONSTRAINT `campaign_features_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.campaign_features: ~7 rows (approximately)
INSERT INTO `campaign_features` (`id`, `campaign_id`, `name`, `created_at`, `updated_at`) VALUES
	(1, 1, 'Attendance Map', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(2, 1, 'Lucky Spin', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(3, 1, 'Christmas Gift Box', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(4, 1, 'Turnover Leaderboard', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(5, 1, 'Countdown & Lucky Hour', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(6, 1, 'Secret Vault (28-day login)', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(7, 1, 'Chest Open (CS:GO style)', '2026-11-22 17:57:42', '2026-11-22 17:57:42');

-- Dumping structure for table pms.campaign_members
CREATE TABLE IF NOT EXISTS `campaign_members` (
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.campaign_members: ~3 rows (approximately)
INSERT INTO `campaign_members` (`id`, `campaign_id`, `user_id`, `role`, `created_at`, `updated_at`) VALUES
	(1, 1, 32, 'pm', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(2, 1, 43, 'pic', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(3, 1, 54, 'designer', '2026-11-22 17:57:42', '2026-11-22 17:57:42');

-- Dumping structure for table pms.campaign_rollouts
CREATE TABLE IF NOT EXISTS `campaign_rollouts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `campaign_feature_id` bigint(20) unsigned NOT NULL,
  `brand_id` bigint(20) unsigned NOT NULL,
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
  KEY `campaign_rollouts_campaign_id_foreign` (`campaign_id`),
  KEY `campaign_rollouts_brand_id_foreign` (`brand_id`),
  KEY `campaign_rollouts_copied_from_id_foreign` (`copied_from_id`),
  KEY `campaign_rollouts_client_ok_by_foreign` (`client_ok_by`),
  KEY `campaign_rollouts_stage_index` (`stage`),
  CONSTRAINT `campaign_rollouts_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  CONSTRAINT `campaign_rollouts_campaign_feature_id_foreign` FOREIGN KEY (`campaign_feature_id`) REFERENCES `campaign_features` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_rollouts_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_rollouts_client_ok_by_foreign` FOREIGN KEY (`client_ok_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campaign_rollouts_copied_from_id_foreign` FOREIGN KEY (`copied_from_id`) REFERENCES `campaign_rollouts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.campaign_rollouts: ~20 rows (approximately)
INSERT INTO `campaign_rollouts` (`id`, `campaign_id`, `campaign_feature_id`, `brand_id`, `title`, `stage`, `publish_at`, `staging_url`, `live_url`, `note`, `hold_since`, `lived_at`, `copied_from_id`, `client_ok_by`, `client_ok_at`, `created_at`, `updated_at`) VALUES
	(1, 1, 1, 1, 'Attendance Map (Old)', 'Live', '2026-11-01 10:00:00', 'https://staging.neko89.example/attendance', 'https://neko89.example/events/attendance', NULL, NULL, '2026-11-01 10:00:00', NULL, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(2, 1, 1, 4, 'Attendance Map (Old)', 'Live', '2026-11-01 10:00:00', 'https://staging.eu9vn.example/attendance', 'https://eu9vn.example/events/attendance', NULL, NULL, '2026-11-01 10:00:00', 1, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(3, 1, 1, 2, 'Attendance Map (Old)', 'Scheduled', '2026-12-01 10:00:00', 'https://staging.b789.example/attendance', NULL, 'Client asked to go live with their December promotion.', NULL, NULL, 1, 55, '2026-10-30 15:40:00', '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(4, 1, 1, 3, 'Attendance Map Island', 'In progress', '2026-12-01 10:00:00', NULL, NULL, 'Island theme: new background and path art.', NULL, NULL, 1, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(5, 1, 2, 1, 'Lucky Spin', 'Client testing', '2026-12-10 12:00:00', 'https://staging.neko89.example/lucky-spin', NULL, 'Waiting for the client to test and approve.', NULL, NULL, NULL, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(6, 1, 2, 2, 'Lucky Spin', 'In progress', '2026-12-12 12:00:00', NULL, NULL, 'Same build as Neko89; B789 masking only.', NULL, NULL, 5, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(7, 1, 2, 8, 'Santa\'s Lucky Wheel', 'In progress', '2026-12-15 12:00:00', NULL, NULL, NULL, NULL, NULL, 5, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(8, 1, 3, 1, 'Unbox Christmas Mystery Gift', 'In progress', '2026-12-18 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(9, 1, 3, 2, 'Lucky Christmas Stocking', 'In progress', '2026-12-18 10:00:00', NULL, NULL, NULL, NULL, NULL, 8, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(10, 1, 3, 8, 'SANTA\'S GIFT GIVEAWAY', 'To do', '2026-12-20 10:00:00', NULL, NULL, NULL, NULL, NULL, 8, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(11, 1, 4, 4, 'Christmas Tournament (Turnover leaderboard)', 'Client testing', '2026-12-08 12:00:00', 'https://staging.eu9vn.example/tournament', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(12, 1, 4, 5, 'Leaderboard Challenge (Santa\'s Last Drop)', 'In progress', '2026-12-10 12:00:00', NULL, NULL, NULL, NULL, NULL, 11, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(13, 1, 4, 9, 'Christmas Champions (turnover leaderboard)', 'In progress', '2026-12-12 12:00:00', NULL, NULL, NULL, NULL, NULL, 11, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(14, 1, 4, 7, 'Festive Fortune Race', 'To do', '2026-12-14 12:00:00', NULL, NULL, NULL, NULL, NULL, 11, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(15, 1, 5, 1, 'Open your Fortune (Countdown to Lucky Open your Fortune)', 'In progress', '2026-12-24 20:00:00', NULL, NULL, 'Name to double-confirm with Marketing; other parts can go ahead.', NULL, NULL, NULL, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(16, 1, 5, 4, 'New Year to Lucky Hour', 'To do', '2026-12-31 20:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(17, 1, 6, 6, 'Secret Vault – 28-day design replaces Login & Huat', 'In progress', '2026-12-05 09:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(18, 1, 7, 3, 'H5 Chest Open (CS:GO)', 'On hold', NULL, NULL, NULL, 'Kept in view since 23 Oct.', '2026-10-23', NULL, NULL, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(19, 1, 7, 7, '77W Chest Open (CS:GO)', 'On hold', NULL, NULL, NULL, 'Kept in view since 23 Oct.', '2026-10-23', NULL, NULL, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(20, 1, 7, 9, 'DJ8 Chest Open (CS:GO)', 'On hold', NULL, NULL, NULL, 'Kept in view since 23 Oct.', '2026-10-23', NULL, NULL, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42');

-- Dumping structure for table pms.campaigns
CREATE TABLE IF NOT EXISTS `campaigns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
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
  KEY `campaigns_opened_by_foreign` (`opened_by`),
  KEY `campaigns_features_done_by_foreign` (`features_done_by`),
  KEY `campaigns_status_index` (`status`),
  CONSTRAINT `campaigns_features_done_by_foreign` FOREIGN KEY (`features_done_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campaigns_opened_by_foreign` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.campaigns: ~1 rows (approximately)
INSERT INTO `campaigns` (`id`, `name`, `description`, `start_date`, `end_date`, `status`, `priority`, `opened_by`, `opened_on`, `hold_since`, `hold_category`, `hold_note`, `hold_until`, `is_archived`, `prev_status`, `archived_on`, `archive_category`, `archive_note`, `features_done_by`, `features_done_on`, `features_done_note`, `created_at`, `updated_at`) VALUES
	(1, 'Christmas Event', 'Christmas and New Year events across Vietnam, Singapore and Malaysia brands. Each brand goes live on the date agreed with its client.', '2026-10-20', '2027-01-02', 'active', 'normal', 3, '2026-10-15', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-22 17:57:42', '2026-11-22 17:57:42');

-- Dumping structure for table pms.client_contacts
CREATE TABLE IF NOT EXISTS `client_contacts` (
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

-- Dumping data for table pms.client_contacts: ~6 rows (approximately)
INSERT INTO `client_contacts` (`id`, `client_id`, `user_id`, `title`, `created_at`, `updated_at`) VALUES
	(1, 1, 55, 'Marketing Lead', '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(2, 1, 56, 'Operations Executive', '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(3, 2, 57, 'Brand Manager', '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(4, 3, 58, 'Product Owner', '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(5, 3, 59, 'Compliance', '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(6, 4, 60, 'Campaign Manager', '2026-11-20 02:07:24', '2026-11-20 02:07:24');

-- Dumping structure for table pms.clients
CREATE TABLE IF NOT EXISTS `clients` (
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

-- Dumping data for table pms.clients: ~4 rows (approximately)
INSERT INTO `clients` (`id`, `code`, `name`, `account_manager_id`, `note`, `status`, `created_at`, `updated_at`) VALUES
	(1, 'C1', 'Orchid Lane Holdings', 43, 'Vietnam merchant group. Weekly call on Tuesdays.', 'Active', '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(2, 'C2', 'Silver Junk Entertainment', 43, 'Two brands in Vietnam.', 'Active', '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(3, 'C3', 'Merlion Reach Pte Ltd', 4, 'Singapore. Approvals need their compliance team; allow 2 working days.', 'Active', '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(4, 'C4', 'Straits Play Sdn Bhd', 4, 'Malaysia. Single PIC.', 'Active', '2026-11-20 02:07:24', '2026-11-20 02:07:24');

-- Dumping structure for table pms.departments
CREATE TABLE IF NOT EXISTS `departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.departments: ~13 rows (approximately)
INSERT INTO `departments` (`id`, `name`, `created_at`, `updated_at`) VALUES
	(1, 'Developer team', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(2, 'C-Level', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(3, 'General Manager', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(4, 'Product Team', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(5, 'External partner', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(6, 'Back End', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(7, 'Front End', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(8, 'General', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(9, 'WordPress', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(10, 'Mobile', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(11, 'Admin', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(12, 'Customer Service', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(13, 'System', '2026-11-20 02:07:22', '2026-11-20 02:07:22');

-- Dumping structure for table pms.employees
CREATE TABLE IF NOT EXISTS `employees` (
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
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.employees: ~54 rows (approximately)
INSERT INTO `employees` (`id`, `user_id`, `staff_no`, `position`, `level`, `department_id`, `reports_to_id`, `employment_type`, `status`, `joined_on`, `job_description`, `is_partner`, `company`, `created_at`, `updated_at`) VALUES
	(1, 1, NULL, 'System Admin', NULL, 1, NULL, NULL, NULL, NULL, NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(2, 2, 'LN-0001', 'Chief Executive Officer', 'CEO', 2, NULL, 'Permanent', 'Permanent', '2019-01-01', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(3, 3, 'LN-0002', 'General Manager', 'GM', 3, 2, 'Permanent', 'Permanent', '2020-06-08', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(4, 4, 'LN-0040', 'Product Lead', 'S2', 4, 3, 'Permanent', 'Permanent', '2023-04-04', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(5, 5, NULL, 'Partner (Designer)', NULL, 5, NULL, NULL, NULL, NULL, NULL, 1, 'Designer partner', '2026-11-20 02:07:22', '2026-11-20 02:07:22'),
	(6, 6, 'LN-0010', 'Head of Back End', 'HEAD', 6, 3, 'Permanent', 'Permanent', '2021-10-10', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(7, 7, 'LN-0011', 'Senior Backend Developer', 'S2', 6, 6, 'Permanent', 'Permanent', '2022-03-17', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(8, 8, 'LN-0013', 'Backend Developer', 'S1', 6, 7, 'Permanent', 'Permanent', '2024-01-04', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(9, 9, 'LN-0017', 'Backend Developer', 'J2', 6, 7, 'Permanent', 'Permanent', '2021-09-05', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(10, 10, 'LN-0033', 'Frontend Developer', 'J1', 7, 33, 'Permanent', 'Permanent', '2023-05-09', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(11, 11, 'LN-0035', 'Frontend Intern', 'IN', 7, 33, 'Internship', 'Internship', '2025-03-23', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(12, 12, 'LN-0003', 'Software Engineer', 'S1', 8, 3, 'Permanent', 'Permanent', '2021-11-15', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(13, 13, 'LN-0004', 'Software Engineer', 'J2', 8, 12, 'Permanent', 'Permanent', '2022-04-22', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(14, 14, 'LN-0005', 'Software Engineer', 'S1', 8, 3, 'Permanent', 'Permanent', '2023-09-02', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(15, 15, 'LN-0006', 'Software Engineer', 'J1', 8, 14, 'Permanent', 'Permanent', '2024-02-09', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(16, 16, 'LN-0007', 'Full Stack Developer', 'J1', 8, 3, 'Permanent', 'Permanent', '2025-07-16', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(17, 17, 'LN-0012', 'Senior Backend Developer', 'S2', 6, 7, 'Permanent', 'Permanent', '2023-08-24', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(18, 18, 'LN-0014', 'Backend Developer', 'S1', 6, 7, 'Permanent', 'Permanent', '2025-06-11', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(19, 19, 'LN-0015', 'Backend Developer', 'S1', 6, 8, 'Permanent', 'Permanent', '2019-11-18', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(20, 20, 'LN-0016', 'Backend Developer', 'S1', 6, 8, 'Permanent', 'Permanent', '2020-04-25', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(21, 21, 'LN-0018', 'Backend Developer', 'J2', 6, 7, 'Permanent', 'Permanent', '2022-02-12', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(22, 22, 'LN-0019', 'Backend Developer', 'J2', 6, 7, 'Permanent', 'Permanent', '2023-07-19', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(23, 23, 'LN-0020', 'Backend Developer', 'J2', 6, 7, 'Permanent', 'Permanent', '2024-12-26', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(24, 24, 'LN-0021', 'Backend Developer', 'J2', 6, 7, 'Permanent', 'Permanent', '2025-05-06', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(25, 25, 'LN-0022', 'Backend Developer', 'J1', 6, 8, 'Permanent', 'Permanent', '2019-10-13', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(26, 26, 'LN-0023', 'Head of WordPress', 'HEAD', 9, 3, 'Permanent', 'Permanent', '2020-03-20', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(27, 27, 'LN-0024', 'WordPress Developer', 'S1', 9, 26, 'Contract', 'Contract', '2021-08-27', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(28, 28, 'LN-0025', 'WordPress Developer', 'J1', 9, 27, 'Permanent', 'Probation', '2022-01-07', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(29, 29, 'LN-0026', 'WordPress Developer', 'J1', 9, 27, 'Permanent', 'Permanent', '2023-06-14', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(30, 30, 'LN-0027', 'WordPress Intern', 'IN', 9, 27, 'Internship', 'Internship', '2024-11-21', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(31, 31, 'LN-0028', 'IT Support', 'J1', 9, 26, 'Permanent', 'Permanent', '2025-04-01', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(32, 32, 'LN-0029', 'Head of Front End', 'HEAD', 7, 3, 'Permanent', 'Permanent', '2019-09-08', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(33, 33, 'LN-0030', 'Senior Frontend Developer', 'S2', 7, 32, 'Permanent', 'Permanent', '2020-02-15', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(34, 34, 'LN-0031', 'Frontend Developer', 'S1', 7, 33, 'Permanent', 'Permanent', '2021-07-22', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(35, 35, 'LN-0032', 'Frontend Developer', 'S1', 7, 33, 'Permanent', 'Permanent', '2022-12-02', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(36, 36, 'LN-0034', 'Frontend Developer', 'J1', 7, 33, 'Permanent', 'Probation', '2024-10-16', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(37, 37, 'LN-0036', 'Senior Mobile Developer', 'S2', 10, 3, 'Permanent', 'Permanent', '2019-08-03', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(38, 38, 'LN-0037', 'Mobile Developer', 'S1', 10, 37, 'Permanent', 'Permanent', '2020-01-10', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(39, 39, 'LN-0038', 'Mobile Developer', 'S1', 10, 37, 'Permanent', 'Permanent', '2021-06-17', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(40, 40, 'LN-0039', 'Mobile Developer', 'J2', 10, 37, 'Permanent', 'Permanent', '2022-11-24', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(41, 41, 'LN-0041', 'Product Analyst', 'S1', 4, 3, 'Permanent', 'Permanent', '2024-09-11', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(42, 42, 'LN-0042', 'Admin & HR Executive', 'S1', 11, 3, 'Permanent', 'Permanent', '2025-02-18', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(43, 43, 'LN-0043', 'Head of Customer Service', 'HEAD', 12, 3, 'Permanent', 'Permanent', '2019-07-25', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(44, 44, 'LN-0044', 'Customer Service Executive', 'S1', 12, 43, 'Permanent', 'Permanent', '2020-12-05', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(45, 45, 'LN-0045', 'Customer Service Executive', 'S1', 12, 43, 'Permanent', 'Permanent', '2021-05-12', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(46, 46, 'LN-0046', 'Customer Service Executive', 'J2', 12, 43, 'Permanent', 'Permanent', '2022-10-19', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(47, 47, 'LN-0047', 'Customer Service Executive', 'J2', 12, 43, 'Permanent', 'Permanent', '2023-03-26', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(48, 48, 'LN-0048', 'Customer Service Executive', 'J2', 12, 43, 'Permanent', 'Permanent', '2024-08-06', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(49, 49, 'LN-0049', 'Customer Service Executive', 'J1', 12, 43, 'Permanent', 'Permanent', '2025-01-13', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(50, 50, 'LN-0050', 'Customer Service Executive', 'J1', 12, 43, 'Permanent', 'Permanent', '2019-06-20', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(51, 51, 'LN-0051', 'Customer Service Executive', 'J1', 12, 43, 'Permanent', 'Permanent', '2020-11-27', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(52, 52, 'LN-0008', 'System Engineer', 'S1', 13, 3, 'Permanent', 'Permanent', '2019-12-23', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(53, 53, 'LN-0009', 'System Engineer', 'J1', 13, 52, 'Permanent', 'Permanent', '2020-05-03', NULL, 0, NULL, '2026-11-20 02:07:22', '2026-11-21 21:34:50'),
	(54, 54, NULL, 'Partner (Designer)', NULL, 5, NULL, NULL, NULL, NULL, NULL, 1, 'Pixelfold Studio', '2026-11-20 02:07:22', '2026-11-20 02:07:22');

-- Dumping structure for table pms.failed_jobs
CREATE TABLE IF NOT EXISTS `failed_jobs` (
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

-- Dumping data for table pms.failed_jobs: ~0 rows (approximately)

-- Dumping structure for table pms.feature_library
CREATE TABLE IF NOT EXISTS `feature_library` (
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

-- Dumping data for table pms.feature_library: ~9 rows (approximately)
INSERT INTO `feature_library` (`id`, `name`, `created_by`, `created_on`, `archived_on`, `archived_by`, `created_at`, `updated_at`) VALUES
	(1, 'Attendance Map', 3, '2026-10-15', NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38'),
	(2, 'Lucky Spin', 3, '2026-10-15', NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38'),
	(3, 'Christmas Gift Box', 3, '2026-10-15', NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38'),
	(4, 'Turnover Leaderboard', 3, '2026-10-15', NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38'),
	(5, 'Countdown & Lucky Hour', 3, '2026-10-15', NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38'),
	(6, 'Secret Vault (28-day login)', 3, '2026-10-15', NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38'),
	(7, 'Chest Open (CS:GO style)', 3, '2026-10-15', NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38'),
	(8, 'Deposit Bonus', 3, '2026-10-15', NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38'),
	(9, 'Mission Board', 3, '2026-10-15', NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38');

-- Dumping structure for table pms.job_batches
CREATE TABLE IF NOT EXISTS `job_batches` (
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

-- Dumping data for table pms.job_batches: ~0 rows (approximately)

-- Dumping structure for table pms.jobs
CREATE TABLE IF NOT EXISTS `jobs` (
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

-- Dumping data for table pms.jobs: ~0 rows (approximately)

-- Dumping structure for table pms.login_histories
CREATE TABLE IF NOT EXISTS `login_histories` (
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
) ENGINE=InnoDB AUTO_INCREMENT=98 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.login_histories: ~91 rows (approximately)
INSERT INTO `login_histories` (`id`, `user_id`, `username`, `event`, `via_remember`, `ip_address`, `user_agent`, `note`, `created_at`) VALUES
	(1, 9, 'gary', 'login', 0, '127.0.0.1', 'curl/8.23.0', NULL, '2026-11-20 02:13:04'),
	(2, 55, 'orchid.minhanh', 'login', 0, '127.0.0.1', 'curl/8.23.0', NULL, '2026-11-20 02:13:06'),
	(3, 9, 'gary', 'login_failed', 0, '127.0.0.1', 'curl/8.23.0', 'Wrong password (1 of 5)', '2026-11-20 02:13:08'),
	(4, 10, 'ivan', 'login', 0, '127.0.0.1', 'curl/8.23.0', NULL, '2026-11-20 02:13:09'),
	(5, 6, 'gan.siong.yi', 'login', 0, '127.0.0.1', 'curl/8.23.0', NULL, '2026-11-20 02:13:35'),
	(6, 55, 'orchid.minhanh', 'login', 0, '127.0.0.1', 'curl/8.23.0', NULL, '2026-11-20 02:13:36'),
	(7, 9, 'gary', 'login', 0, '127.0.0.1', 'curl/8.23.0', NULL, '2026-11-20 02:20:00'),
	(8, 1, 'tang', 'login', 0, '127.0.0.1', 'curl/8.23.0', NULL, '2026-11-20 03:01:40'),
	(9, NULL, 'zz.nobody.2484710891', 'login_failed', 0, '127.0.0.1', 'curl/8.23.0', 'Unknown username', '2026-11-20 17:43:09'),
	(10, NULL, 'zz.nobody.2812718150', 'login_failed', 0, '127.0.0.1', 'curl/8.23.0', 'Unknown username', '2026-11-20 17:43:10'),
	(11, NULL, 'zz.nobody.743418260', 'login_failed', 0, '127.0.0.1', 'curl/8.23.0', 'Unknown username', '2026-11-20 17:43:12'),
	(12, NULL, 'zz.nobody.2174621159', 'login_failed', 0, '127.0.0.1', 'curl/8.23.0', 'Unknown username', '2026-11-20 17:43:13'),
	(13, NULL, 'zz.nobody.1367124654', 'login_failed', 0, '127.0.0.1', 'curl/8.23.0', 'Unknown username', '2026-11-20 17:43:14'),
	(14, NULL, 'zz.fake.check6420', 'login_failed', 0, '127.0.0.1', 'curl/8.23.0', 'Unknown username', '2026-11-20 17:43:26'),
	(15, NULL, 'zz.fake.check6420', 'login_failed', 0, '127.0.0.1', 'curl/8.23.0', 'Unknown username', '2026-11-20 17:43:27'),
	(16, NULL, 'zz.fake.check6420', 'login_failed', 0, '127.0.0.1', 'curl/8.23.0', 'Unknown username', '2026-11-20 17:43:28'),
	(17, NULL, 'zz.fake.check6420', 'login_failed', 0, '127.0.0.1', 'curl/8.23.0', 'Unknown username', '2026-11-20 17:43:29'),
	(18, NULL, 'zz.fake.check6420', 'login_failed', 0, '127.0.0.1', 'curl/8.23.0', 'Unknown username', '2026-11-20 17:43:30'),
	(19, NULL, 'qazwsxedcrfv', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'Unknown username', '2026-11-20 18:02:21'),
	(20, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-20 18:03:34'),
	(21, 1, 'tang', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-20 18:04:33'),
	(22, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-20 18:04:38'),
	(23, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.6395.1 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-20 18:21:28'),
	(24, 1, 'tang', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.6395.1 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-20 18:31:42'),
	(25, NULL, 'zz.nobody.check', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', 'Unknown username', '2026-11-21 20:05:55'),
	(26, NULL, 'zz.nobody.check', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', 'Unknown username', '2026-11-21 20:06:04'),
	(27, NULL, 'zz.nobody.check', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', 'Unknown username', '2026-11-21 20:06:05'),
	(28, NULL, 'zz.nobody.check', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', 'Unknown username', '2026-11-21 20:06:05'),
	(29, NULL, 'zz.nobody.check', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', 'Unknown username', '2026-11-21 20:06:06'),
	(30, NULL, 'zz.nobody.check2', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', 'Unknown username', '2026-11-21 20:06:48'),
	(31, NULL, 'zz.nobody.check2', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', 'Unknown username', '2026-11-21 20:06:49'),
	(32, NULL, 'zz.nobody.check2', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', 'Unknown username', '2026-11-21 20:06:50'),
	(33, NULL, 'zz.nobody.check2', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', 'Unknown username', '2026-11-21 20:06:50'),
	(34, NULL, 'zz.nobody.check2', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', 'Unknown username', '2026-11-21 20:06:51'),
	(35, 6, 'gan.siong.yi', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 20:07:01'),
	(36, 6, 'gan.siong.yi', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 20:07:26'),
	(37, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-21 20:13:11'),
	(38, NULL, 'zz.nobody.check3', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', 'Unknown username', '2026-11-21 20:13:58'),
	(39, 1, 'tang', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-21 20:17:06'),
	(40, 6, 'gan.siong.yi', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 20:29:26'),
	(41, 6, 'gan.siong.yi', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 20:30:25'),
	(42, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-21 20:34:21'),
	(43, 6, 'gan.siong.yi', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 20:41:20'),
	(44, 6, 'gan.siong.yi', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 20:41:53'),
	(45, 6, 'gan.siong.yi', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 20:44:08'),
	(46, 6, 'gan.siong.yi', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 20:44:15'),
	(47, 3, 'leon.ong', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 20:53:44'),
	(48, 3, 'leon.ong', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 20:54:37'),
	(49, 3, 'leon.ong', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36', NULL, '2026-11-21 20:57:47'),
	(50, 3, 'leon.ong', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36', NULL, '2026-11-21 20:58:42'),
	(51, 3, 'leon.ong', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 21:03:37'),
	(52, 3, 'leon.ong', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 21:05:22'),
	(53, 3, 'leon.ong', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36', NULL, '2026-11-21 21:06:18'),
	(54, 3, 'leon.ong', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 21:07:01'),
	(55, 3, 'leon.ong', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36', NULL, '2026-11-21 21:08:46'),
	(56, 3, 'leon.ong', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 21:10:03'),
	(57, 3, 'leon.ong', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.2 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-21 21:24:39'),
	(58, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1', NULL, '2026-11-21 21:44:20'),
	(59, 2, 'ahfa', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/6.28899.6 Chrome/156.0.8078.100 Safari/537.36 MSIX', NULL, '2026-11-22 06:40:14'),
	(60, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 07:03:25'),
	(61, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 17:18:20'),
	(62, 1, 'tang', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 17:52:29'),
	(63, 55, 'orchid.minhanh', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 17:53:38'),
	(64, 55, 'orchid.minhanh', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 17:54:47'),
	(65, 1, 'tang', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'Wrong password (1 of 3)', '2026-11-22 17:54:57'),
	(66, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 17:55:07'),
	(67, 1, 'tang', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 17:57:59'),
	(68, 55, 'orchid.minhanh', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'Wrong password (1 of 3)', '2026-11-22 17:58:12'),
	(69, 55, 'orchid.minhanh', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 17:58:18'),
	(70, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', NULL, '2026-11-22 18:13:26'),
	(71, 55, 'orchid.minhanh', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 18:51:31'),
	(72, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 18:51:46'),
	(73, 1, 'tang', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 18:54:33'),
	(74, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 18:55:53'),
	(75, 1, 'tang', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 19:55:31'),
	(76, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 19:56:24'),
	(77, 1, 'tang', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 19:57:04'),
	(78, 21, 'adam.koh', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 19:57:10'),
	(79, 21, 'adam.koh', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 19:57:27'),
	(80, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', NULL, '2026-11-22 19:57:53'),
	(81, 3, 'leon.ong', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 19:58:28'),
	(82, 3, 'leon.ong', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 19:58:53'),
	(83, 12, 'wilson.chia', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 19:59:10'),
	(84, 12, 'wilson.chia', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 20:00:45'),
	(85, 21, 'adam.koh', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 20:01:00'),
	(86, 1, 'tang', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', NULL, '2026-11-22 20:22:07'),
	(87, 12, 'wilson.chia', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', NULL, '2026-11-22 20:22:28'),
	(88, 12, 'wilson.chia', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', NULL, '2026-11-22 21:38:26'),
	(89, 21, 'adam.koh', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 21:38:34'),
	(90, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-22 23:14:28'),
	(91, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-23 00:27:25'),
	(92, 1, 'tang', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-23 00:37:27'),
	(93, 55, 'orchid.minhanh', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-23 00:37:35'),
	(94, 1, 'tang', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', NULL, '2026-11-23 00:39:08'),
	(95, 55, 'orchid.minhanh', 'logout', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-23 00:46:40'),
	(96, 21, 'adam.koh', 'login_failed', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'Wrong password (1 of 3)', '2026-11-23 00:47:18'),
	(97, 21, 'adam.koh', 'login', 0, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, '2026-11-23 00:47:24');

-- Dumping structure for table pms.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.migrations: ~18 rows (approximately)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '0001_01_01_000000_create_users_table', 1),
	(2, '0001_01_01_000001_create_cache_table', 1),
	(3, '0001_01_01_000002_create_jobs_table', 1),
	(4, '2024_01_01_000000_create_passkeys_table', 1),
	(5, '2025_08_14_170933_add_two_factor_columns_to_users_table', 1),
	(6, '2026_11_20_000001_add_pms_fields_to_users_table', 1),
	(7, '2026_11_20_000002_create_projects_table', 1),
	(8, '2026_11_20_000003_create_tasks_tables', 1),
	(9, '2026_11_21_000001_create_access_and_people_tables', 2),
	(10, '2026_11_21_000002_move_user_profile_to_employees', 2),
	(11, '2026_11_21_000003_create_auth_security_tables', 2),
	(12, '2026_11_21_000004_make_user_role_required', 3),
	(13, '2026_11_21_000005_create_system_settings_and_audit_logs', 4),
	(14, '2026_11_22_000001_add_job_details_to_employees', 5),
	(15, '2026_11_22_000002_create_teams_tables', 5),
	(16, '2026_11_22_000003_create_brands_tables', 6),
	(17, '2026_11_22_000004_create_templates_tables', 7),
	(18, '2026_11_22_000005_create_work_tables', 7);

-- Dumping structure for table pms.milestones
CREATE TABLE IF NOT EXISTS `milestones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `due_date` date NOT NULL,
  `owner_id` bigint(20) unsigned DEFAULT NULL,
  `stage_index` tinyint(3) unsigned NOT NULL DEFAULT 0,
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
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.milestones: ~13 rows (approximately)
INSERT INTO `milestones` (`id`, `project_id`, `name`, `due_date`, `owner_id`, `stage_index`, `template_id`, `created_at`, `updated_at`) VALUES
	(1, 1, 'Design sign-off', '2026-11-06', 32, 0, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(2, 1, 'Client content collected', '2026-11-09', 4, 0, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(3, 1, 'Backend API ready', '2026-11-27', 6, 2, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(4, 1, 'Front-end pages', '2026-12-18', 32, 2, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(5, 1, 'User testing', '2027-01-15', 4, 4, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(6, 1, 'Go-live', '2027-01-30', 4, 5, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(7, 2, 'Reporting module', '2027-02-15', 4, 2, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(8, 7, 'Design sign-off', '2026-12-01', 12, 0, 1, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(9, 7, 'Project setup', '2026-12-04', 12, 1, 1, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(10, 7, 'Core pages', '2026-12-14', 12, 2, 1, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(11, 7, 'Connect and content', '2026-12-20', 12, 3, 1, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(12, 7, 'Testing and fixes', '2026-12-25', 12, 4, 1, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(13, 7, 'Go-live', '2026-12-28', 12, 5, 1, '2026-11-22 18:54:26', '2026-11-22 18:54:26');

-- Dumping structure for table pms.passkeys
CREATE TABLE IF NOT EXISTS `passkeys` (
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

-- Dumping data for table pms.passkeys: ~0 rows (approximately)

-- Dumping structure for table pms.password_reset_tokens
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.password_reset_tokens: ~0 rows (approximately)

-- Dumping structure for table pms.permission_role
CREATE TABLE IF NOT EXISTS `permission_role` (
  `role_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_role_permission_id_foreign` (`permission_id`),
  CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.permission_role: ~62 rows (approximately)
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES
	(1, 1),
	(1, 2),
	(1, 3),
	(1, 4),
	(1, 5),
	(1, 6),
	(1, 7),
	(1, 8),
	(1, 9),
	(1, 10),
	(1, 11),
	(1, 12),
	(1, 14),
	(2, 1),
	(2, 2),
	(2, 3),
	(2, 4),
	(2, 5),
	(2, 6),
	(2, 7),
	(2, 8),
	(2, 9),
	(2, 11),
	(2, 14),
	(3, 1),
	(3, 2),
	(3, 3),
	(3, 4),
	(3, 5),
	(3, 6),
	(3, 7),
	(3, 8),
	(3, 9),
	(3, 11),
	(3, 14),
	(4, 1),
	(4, 2),
	(4, 3),
	(4, 4),
	(4, 5),
	(4, 6),
	(4, 8),
	(4, 9),
	(5, 1),
	(5, 2),
	(5, 3),
	(5, 4),
	(5, 5),
	(5, 6),
	(5, 7),
	(5, 8),
	(5, 9),
	(6, 1),
	(6, 2),
	(6, 3),
	(7, 1),
	(7, 2),
	(7, 3),
	(7, 4),
	(7, 8),
	(7, 9),
	(8, 13);

-- Dumping structure for table pms.permissions
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(60) NOT NULL,
  `name` varchar(120) NOT NULL,
  `group` varchar(40) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.permissions: ~14 rows (approximately)
INSERT INTO `permissions` (`id`, `key`, `name`, `group`, `created_at`, `updated_at`) VALUES
	(1, 'overview', 'Overview', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(2, 'work', 'Projects & Campaigns', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(3, 'mytasks', 'My tasks', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(4, 'time', 'Time report', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(5, 'clients', 'Clients', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(6, 'templates', 'Templates', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(7, 'employees', 'Employees', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(8, 'teams', 'Teams', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(9, 'orgchart', 'Organization Chart', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(10, 'access', 'Access Roles', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(11, 'audit', 'Audit log', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(12, 'settings', 'Global Settings', 'Pages', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(13, 'portal', 'Requirements forms (client portal)', 'Client', '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(14, 'manage_all_projects', 'Plan and review every project', 'Actions', '2026-11-20 02:07:21', '2026-11-20 02:07:21');

-- Dumping structure for table pms.prerequisite_files
CREATE TABLE IF NOT EXISTS `prerequisite_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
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
  KEY `prerequisite_files_prerequisite_id_foreign` (`prerequisite_id`),
  KEY `prerequisite_files_added_by_foreign` (`added_by`),
  CONSTRAINT `prerequisite_files_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prerequisite_files_prerequisite_id_foreign` FOREIGN KEY (`prerequisite_id`) REFERENCES `prerequisites` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.prerequisite_files: ~0 rows (approximately)

-- Dumping structure for table pms.prerequisite_templates
CREATE TABLE IF NOT EXISTS `prerequisite_templates` (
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

-- Dumping data for table pms.prerequisite_templates: ~2 rows (approximately)
INSERT INTO `prerequisite_templates` (`id`, `name`, `description`, `items`, `created_by`, `created_on`, `archived_on`, `archived_by`, `archive_reason`, `created_at`, `updated_at`) VALUES
	(1, 'Website / app launch', 'Prepare before development or go-live: domain, servers, certs, accounts, keys.', '["Domain name","Staging server","Production server + backups","SSL certificate","Git repository & CI","Design assets \\/ Figma","Third-party API keys","App store accounts","Client sign-off on scope"]', 3, '2026-10-20', NULL, NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38'),
	(2, 'Campaign launch', 'What a campaign needs before brand tasks can go live.', '["Brand assets & copy","Promo terms & conditions","Reward budget approved","Translations","Banner sizes per brand","Tracking \\/ UTM links","Client sign-off on mechanics"]', 3, '2026-10-20', NULL, NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38');

-- Dumping structure for table pms.prerequisites
CREATE TABLE IF NOT EXISTS `prerequisites` (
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.prerequisites: ~5 rows (approximately)
INSERT INTO `prerequisites` (`id`, `project_id`, `campaign_id`, `item`, `owner_id`, `owner_label`, `due_date`, `status`, `note`, `created_at`, `updated_at`) VALUES
	(1, 7, NULL, 'Domain name', 3, NULL, '2026-12-02', 'Pending', NULL, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(2, 7, NULL, 'Staging server', 3, NULL, '2026-12-02', 'Pending', NULL, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(3, 7, NULL, 'Production server + backups', 3, NULL, '2026-12-02', 'Pending', NULL, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(4, 7, NULL, 'SSL certificate', 3, NULL, '2026-12-02', 'Pending', NULL, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(5, 7, NULL, 'Git repository & CI', 3, NULL, '2026-12-02', 'Pending', NULL, '2026-11-22 18:54:26', '2026-11-22 18:54:26');

-- Dumping structure for table pms.project_members
CREATE TABLE IF NOT EXISTS `project_members` (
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
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.project_members: ~18 rows (approximately)
INSERT INTO `project_members` (`id`, `project_id`, `user_id`, `role`, `confirmation`, `created_at`, `updated_at`) VALUES
	(1, 1, 4, 'pm', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(2, 1, 41, 'pm', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(3, 1, 6, 'pic', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(4, 2, 4, 'pm', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(5, 2, 6, 'pic', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(6, 3, 41, 'pm', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(7, 3, 26, 'pic', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(8, 4, 4, 'pm', 'pending', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(9, 4, 32, 'pic', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(10, 4, 5, 'designer', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(11, 5, 41, 'pm', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(12, 5, 4, 'pm', 'pending', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(13, 5, 6, 'pic', 'pending', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(14, 6, 41, 'pm', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(15, 6, 32, 'pic', 'accepted', '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(16, 7, 3, 'pm', 'accepted', '2026-11-22 18:54:26', '2026-11-22 19:58:37'),
	(17, 7, 12, 'pic', 'accepted', '2026-11-22 18:54:26', '2026-11-22 19:59:17'),
	(18, 7, 14, 'designer', 'accepted', '2026-11-22 18:54:26', '2026-11-22 18:54:26');

-- Dumping structure for table pms.project_templates
CREATE TABLE IF NOT EXISTS `project_templates` (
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

-- Dumping data for table pms.project_templates: ~3 rows (approximately)
INSERT INTO `project_templates` (`id`, `name`, `description`, `milestones`, `created_by`, `created_on`, `archived_on`, `archived_by`, `archive_reason`, `created_at`, `updated_at`) VALUES
	(1, 'Website build', 'A company or marketing website: design, setup, pages, connect, test, launch.', '[{"name":"Design sign-off","stage":0,"at":0.08,"tasks":[["Collect client content",6],["Sitemap and wireframes",12]]},{"name":"Project setup","stage":1,"at":0.18,"tasks":[["Repository and environments",4],["Database schema",8]]},{"name":"Core pages","stage":2,"at":0.5,"tasks":[["Page templates",16],["Backend API",20],["CMS setup",8]]},{"name":"Connect and content","stage":3,"at":0.7,"tasks":[["Connect front end and back end",12],["Add the content",8],["Internal code review",6]]},{"name":"Testing and fixes","stage":4,"at":0.86,"tasks":[["Internal testing",10],["Bug fixing",12],["Client testing support",6]]},{"name":"Go-live","stage":5,"at":0.97,"tasks":[["Deploy to live",4],["Handover documents",6]]}]', 2, '2026-10-20', NULL, NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38'),
	(2, 'Mobile app', 'A mobile app with a back end: screens, API, integration, testing and release.', '[{"name":"Screens approved","stage":0,"at":0.1,"tasks":[["App flow and screens",16],["Client approval of screens",4]]},{"name":"App and API base","stage":1,"at":0.22,"tasks":[["App project setup",6],["API and database base",14]]},{"name":"Main features","stage":2,"at":0.55,"tasks":[["Login and profile",14],["Core screens",24],["Push notifications",10]]},{"name":"Integration","stage":3,"at":0.72,"tasks":[["Connect app to API",12],["Internal code review",6]]},{"name":"Testing and fixes","stage":4,"at":0.88,"tasks":[["Device testing",12],["Bug fixing",14]]},{"name":"Store release","stage":5,"at":0.97,"tasks":[["Submit to the stores",6],["Handover documents",4]]}]', 2, '2026-10-20', NULL, NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38'),
	(3, 'WordPress migration', 'Move an existing site to a new WordPress setup with content and redirects.', '[{"name":"Audit and plan","stage":0,"at":0.1,"tasks":[["Audit the current site",8],["Migration plan",4]]},{"name":"New site base","stage":1,"at":0.25,"tasks":[["Install and configure WordPress",6],["Theme setup",10]]},{"name":"Content and plugins","stage":2,"at":0.55,"tasks":[["Move the content",16],["Plugins and forms",8]]},{"name":"Checks","stage":4,"at":0.85,"tasks":[["Redirects and SEO check",6],["Cross-browser testing",6]]},{"name":"Go-live","stage":5,"at":0.97,"tasks":[["Switch the domain",3],["Handover and training",4]]}]', 3, '2026-10-27', NULL, NULL, NULL, '2026-11-22 06:36:38', '2026-11-22 06:36:38');

-- Dumping structure for table pms.projects
CREATE TABLE IF NOT EXISTS `projects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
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
  KEY `projects_opened_by_foreign` (`opened_by`),
  KEY `projects_status_index` (`status`),
  KEY `projects_client_id_foreign` (`client_id`),
  KEY `projects_template_id_foreign` (`template_id`),
  KEY `projects_features_done_by_foreign` (`features_done_by`),
  CONSTRAINT `projects_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_features_done_by_foreign` FOREIGN KEY (`features_done_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_opened_by_foreign` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `project_templates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.projects: ~7 rows (approximately)
INSERT INTO `projects` (`id`, `name`, `client_name`, `client_id`, `template_id`, `description`, `departments`, `stage`, `dev_stage`, `status`, `is_archived`, `prev_status`, `priority`, `start_date`, `end_date`, `opened_by`, `opened_on`, `closed_on`, `hold_since`, `hold_category`, `hold_note`, `hold_until`, `created_at`, `updated_at`, `archived_on`, `archive_category`, `archive_note`, `features_done_by`, `features_done_on`, `features_done_note`, `close_note`, `live_on`, `skipped_stages`) VALUES
	(1, 'Client website rebuild', 'Sample client A', NULL, NULL, 'Rebuild the client website with a new design, CMS and booking API.', '["Back End", "Front End", "Mobile"]', 4, 1, 'active', 0, NULL, 'normal', '2026-11-03', '2027-01-30', 3, '2026-11-02', NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
	(2, 'Mobile app phase 2', 'Sample client B', NULL, NULL, NULL, '["Mobile", "Back End"]', 4, 1, 'active', 0, NULL, 'normal', '2026-11-16', '2027-03-15', 4, '2026-11-09', NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-22 07:17:30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[1]'),
	(3, 'WordPress migration', 'Sample client C', NULL, NULL, NULL, '["WordPress", "System"]', 3, 0, 'paused', 0, NULL, 'low', '2026-11-23', '2027-02-20', 2, '2026-11-06', NULL, '2026-11-09', 'Waiting for the client', 'Client has not sent the old site login', '2026-11-25', '2026-11-20 01:13:17', '2026-11-20 01:13:17', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
	(4, 'Support portal revamp', 'Sample client D', NULL, NULL, NULL, '["Back End", "Front End"]', 1, 0, 'active', 0, NULL, 'normal', '2026-12-01', '2027-03-31', 5, '2026-11-07', NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
	(5, 'Booking integration', 'Sample client E', NULL, NULL, NULL, '["Back End"]', 1, 0, 'active', 0, NULL, 'urgent', '2026-11-30', '2027-02-26', 41, '2026-11-11', NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
	(6, 'Staff portal upgrade', 'Internal', NULL, NULL, NULL, '["Front End", "System"]', 4, 0, 'active', 0, NULL, 'normal', '2026-10-26', '2026-11-18', 3, '2026-10-20', NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
	(7, 'Booking system', 'Orchid Lane Holdings', 1, 1, NULL, '["General"]', 3, 0, 'active', 0, NULL, 'normal', '2026-11-29', '2026-12-29', 1, '2026-11-23', NULL, NULL, NULL, NULL, NULL, '2026-11-22 18:54:26', '2026-11-22 19:59:17', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- Dumping structure for table pms.remember_tokens
CREATE TABLE IF NOT EXISTS `remember_tokens` (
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

-- Dumping data for table pms.remember_tokens: ~1 rows (approximately)
INSERT INTO `remember_tokens` (`id`, `user_id`, `token_hash`, `ip_address`, `user_agent`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
	(1, 10, '4c224af1ca31683425844259757f6ddfaf24a92b739011666c62c7af7b7398b7', '127.0.0.1', 'curl/8.23.0', NULL, '2026-12-20 10:13:09', '2026-11-20 02:13:09', '2026-11-20 02:13:09');

-- Dumping structure for table pms.roles
CREATE TABLE IF NOT EXISTS `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(40) NOT NULL,
  `name` varchar(80) NOT NULL,
  `account_type` enum('employee','client') NOT NULL,
  `requires_two_factor` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.roles: ~8 rows (approximately)
INSERT INTO `roles` (`id`, `key`, `name`, `account_type`, `requires_two_factor`, `created_at`, `updated_at`) VALUES
	(1, 'sysadmin', 'System Admin', 'employee', 1, '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(2, 'ceo', 'C-Level', 'employee', 0, '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(3, 'gm', 'General Manager', 'employee', 0, '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(4, 'prod', 'Product Team', 'employee', 0, '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(5, 'head', 'Head of Dept', 'employee', 0, '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(6, 'partner', 'Partner', 'employee', 0, '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(7, 'staff', 'Staff', 'employee', 0, '2026-11-20 02:07:21', '2026-11-20 02:07:21'),
	(8, 'client', 'Client', 'client', 0, '2026-11-20 02:07:21', '2026-11-20 02:07:21');

-- Dumping structure for table pms.rollout_logs
CREATE TABLE IF NOT EXISTS `rollout_logs` (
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.rollout_logs: ~2 rows (approximately)
INSERT INTO `rollout_logs` (`id`, `rollout_id`, `user_id`, `text`, `created_at`, `updated_at`) VALUES
	(1, 1, NULL, 'Went live', '2026-11-01 02:00:00', '2026-11-01 02:00:00'),
	(2, 2, NULL, 'Went live', '2026-11-01 02:00:00', '2026-11-01 02:00:00'),
	(3, 3, 55, 'Minh Anh updated the requirements (version 1)', '2026-11-23 00:44:35', '2026-11-23 00:44:35'),
	(4, 3, 55, 'Minh Anh updated the requirements (version 2)', '2026-11-23 00:45:45', '2026-11-23 00:45:45');

-- Dumping structure for table pms.rollout_requirements
CREATE TABLE IF NOT EXISTS `rollout_requirements` (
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.rollout_requirements: ~3 rows (approximately)
INSERT INTO `rollout_requirements` (`id`, `rollout_id`, `version`, `user_id`, `fields`, `copied_from_rollout_id`, `created_at`, `updated_at`) VALUES
	(1, 5, 1, 55, '{"objective":"Raise daily logins over the Christmas period.","mechanics":"1 free spin per day. +1 spin for every 500k VND turnover, max 5 a day.","period":"10 Dec \\u2013 31 Dec 2026","rewards":"Free spins and bonus credit; total budget 120m VND.","audience":"All active players in Vietnam","languages":"Vietnamese and English","assets":"Logo pack sent by email on 27 Oct","notes":""}', NULL, '2026-10-28 07:10:00', '2026-10-28 07:10:00'),
	(2, 5, 2, 55, '{"objective":"Raise daily logins over the Christmas period.","mechanics":"1 free spin per day. +1 spin for every 300k VND turnover, max 8 a day.","period":"10 Dec 2026 \\u2013 3 Jan 2027","rewards":"Free spins and bonus credit; total budget 150m VND.","audience":"All active players in Vietnam","languages":"Vietnamese and English","assets":"Logo pack sent by email on 27 Oct","notes":"Top prize must show on the wheel."}', NULL, '2026-11-02 06:20:00', '2026-11-02 06:20:00'),
	(3, 8, 1, 55, '{"objective":"Reward depositors during Christmas week.","mechanics":"Deposit 1m VND to open one gift.","period":"18 Dec \\u2013 25 Dec 2026","rewards":"Random bonus 20k\\u20132m VND","audience":"Depositors","languages":"Vietnamese","assets":"","notes":""}', NULL, '2026-10-29 03:00:00', '2026-10-29 03:00:00'),
	(4, 3, 1, 55, '{"objective":"- Encourage players to log in daily throughout the Christmas campaign.\\n- Increase daily active users (DAU), player engagement and retention.\\n- Motivate players to participate consistently through attendance-based rewards.","mechanics":"Players must log in during the event period to participate.\\nEach successful daily login counts as one attendance.\\nAttendance progress is tracked automatically by the system.\\nPlayers can claim eligible rewards based on their attendance progress.\\n\\nEach attendance reward can only be claimed once per eligible cycle.\\nUnclaimed rewards are subject to the event\'s expiry rules.","period":"Go-live: 01 November 2026, 10:00.\\nEvent end date: TBC.\\n\\nDaily reset time: TBC.\\nTime zone: TBC.","rewards":"Attendance rewards: TBC.\\nReward structure: TBC.\\nTotal campaign budget: TBC.\\n\\nReward distribution method: TBC.\\nReward quantity and claim limitations: TBC.","audience":"Platform: Neko89.\\nMarket: Vietnam (VN).\\n\\nTarget audience: Existing and eligible registered players.\\nPlayer eligibility conditions: TBC.","languages":"Primary language: Vietnamese.\\nEvent title: Christmas Attendance Map.\\n\\nEvent description: TBC.\\n\\nAttendance instructions: TBC.\\n\\nReward descriptions: TBC.\\nTerms and conditions: TBC.","assets":"Christmas Attendance Map design.\\nChristmas-themed event banner.\\nAttendance icons and visual elements.\\nReward images and icons.\\n\\nEvent background and promotional graphics.\\nFinal approved assets: TBC.","notes":"Project: Christmas Event.\\nFeature: Attendance Map (Old).\\nClient: Neko89 (VN).\\nStatus: Live.\\nGo-live date: 01 November 2026, 10:00.\\nRequirements status: Read Only.\\nConfirm final event duration, reward structure and eligibility rules with the client.\\nEnsure attendance tracking and reward claims work correctly before and during the campaign."}', NULL, '2026-11-23 00:44:35', '2026-11-23 00:44:35'),
	(5, 3, 2, 55, '{"objective":"- Encourage players to log in daily throughout the Christmas campaign.\\n- Increase daily active users (DAU), player engagement and retention.\\n- Motivate players to participate consistently through attendance-based rewards.","mechanics":"Players must log in during the event period to participate.\\nEach successful daily login counts as one attendance.\\nAttendance progress is tracked automatically by the system.\\nPlayers can claim eligible rewards based on their attendance progress.\\n\\nEach attendance reward can only be claimed once per eligible cycle.\\nUnclaimed rewards are subject to the event\'s expiry rules.","period":"Go-live: 01 November 2026, 10:00.\\nEvent end date: TBC.\\n\\nDaily reset time: TBC.\\nTime zone: TBC.","rewards":"Attendance rewards: TBC\\nReward structure: TBC\\nTotal campaign budget: TBC.\\n\\nReward distribution method: TBC\\nReward quantity and claim limitations: TBC","audience":"Platform: Neko89.\\nMarket: Vietnam (VN).\\n\\nTarget audience: Existing and eligible registered players.\\nPlayer eligibility conditions: TBC.","languages":"Primary language: Vietnamese.\\nEvent title: Christmas Attendance Map.\\n\\nEvent description: TBC.\\n\\nAttendance instructions: TBC\\n\\nReward descriptions: TBC\\nTerms and conditions: TBC","assets":"Christmas Attendance Map design\\nChristmas-themed event banner\\nAttendance icons and visual elements.\\nReward images and icons.\\n\\nEvent background and promotional graphics\\nFinal approved assets: TBC","notes":"Project: Christmas Event.\\nFeature: Attendance Map (Old).\\nClient: Neko89 (VN).\\nStatus: Live.\\nGo-live date: 01 November 2026, 10:00.\\nRequirements status: Read Only.\\nConfirm final event duration, reward structure and eligibility rules with the client.\\nEnsure attendance tracking and reward claims work correctly before and during the campaign."}', NULL, '2026-11-23 00:45:45', '2026-11-23 00:45:45');

-- Dumping structure for table pms.rollout_user
CREATE TABLE IF NOT EXISTS `rollout_user` (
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
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.rollout_user: ~22 rows (approximately)
INSERT INTO `rollout_user` (`id`, `rollout_id`, `user_id`, `created_at`, `updated_at`) VALUES
	(1, 1, 36, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(2, 1, 54, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(3, 2, 36, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(4, 3, 36, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(5, 4, 34, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(6, 4, 54, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(7, 5, 33, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(8, 5, 7, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(9, 5, 54, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(10, 6, 33, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(11, 7, 54, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(12, 7, 33, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(13, 8, 34, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(14, 8, 7, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(15, 9, 54, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(16, 11, 6, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(17, 11, 33, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(18, 12, 6, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(19, 13, 54, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(20, 15, 54, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(21, 17, 33, '2026-11-22 17:57:42', '2026-11-22 17:57:42'),
	(22, 17, 6, '2026-11-22 17:57:42', '2026-11-22 17:57:42');

-- Dumping structure for table pms.security_logs
CREATE TABLE IF NOT EXISTS `security_logs` (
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
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.security_logs: ~19 rows (approximately)
INSERT INTO `security_logs` (`id`, `user_id`, `actor_id`, `event`, `ip_address`, `detail`, `created_at`) VALUES
	(1, 7, 7, 'password_reset_requested', '127.0.0.1', 'Reset link emailed', '2026-11-20 02:13:23'),
	(2, 7, 7, 'password_reset', '127.0.0.1', 'Password reset with an emailed link', '2026-11-20 02:13:25'),
	(3, 1, 1, 'two_factor_disabled', '127.0.0.1', NULL, '2026-11-20 18:09:13'),
	(4, 1, 1, 'two_factor_disabled', '127.0.0.1', NULL, '2026-11-20 18:14:38'),
	(5, 1, 1, 'two_factor_disabled', '127.0.0.1', NULL, '2026-11-20 18:15:56'),
	(6, 1, 1, 'two_factor_disabled', '127.0.0.1', NULL, '2026-11-20 18:16:11'),
	(7, 1, 1, 'two_factor_disabled', '127.0.0.1', NULL, '2026-11-20 18:19:16'),
	(8, 1, 1, 'two_factor_disabled', '127.0.0.1', NULL, '2026-11-20 18:21:36'),
	(9, 1, 1, 'two_factor_disabled', '127.0.0.1', NULL, '2026-11-20 18:28:09'),
	(10, 1, 1, 'two_factor_enabled', '127.0.0.1', 'Authenticator app confirmed', '2026-11-20 18:28:53'),
	(11, 1, 1, 'two_factor_disabled', '127.0.0.1', NULL, '2026-11-21 20:15:57'),
	(12, 1, 1, 'two_factor_enabled', '127.0.0.1', 'Authenticator app confirmed', '2026-11-21 20:16:44'),
	(13, 11, 3, 'account_switched_off', '127.0.0.1', 'Switched off in Employees by Leon Ong', '2026-11-21 20:54:06'),
	(14, 11, 3, 'account_switched_on', '127.0.0.1', 'Switched on in Employees by Leon Ong', '2026-11-21 20:54:12'),
	(15, 55, 1, 'password_reset_by_admin', '127.0.0.1', 'Reset in Clients by Tang', '2026-11-22 07:16:59'),
	(16, 55, 1, 'password_reset_by_admin', '127.0.0.1', 'Reset in Clients by Tang', '2026-11-22 17:52:13'),
	(17, 55, 55, 'password_changed', '127.0.0.1', 'Chose own password at first sign-in', '2026-11-22 17:54:07'),
	(18, 28, 1, 'account_switched_off', '127.0.0.1', 'Switched off in Employees by Tang', '2026-11-22 19:28:02'),
	(19, 28, 1, 'account_switched_on', '127.0.0.1', 'Switched on in Employees by Tang', '2026-11-22 19:28:03'),
	(20, 55, 1, 'password_reset_by_admin', '127.0.0.1', 'Reset in Clients by Tang', '2026-11-23 00:37:05'),
	(21, 55, 55, 'password_changed', '127.0.0.1', 'Chose own password at first sign-in', '2026-11-23 00:38:26'),
	(22, 55, 55, 'other_devices_signed_out', '127.0.0.1', NULL, '2026-11-23 00:46:35');

-- Dumping structure for table pms.sessions
CREATE TABLE IF NOT EXISTS `sessions` (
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

-- Dumping data for table pms.sessions: ~5 rows (approximately)
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
	('9zvu0o1nKj0BOvPyvew6K9gl5bZJ5SdUeaPWMGaw', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', 'eyJfdG9rZW4iOiJUMTVSVE5CRGFuNTlFT1NubTJBQ2xvam51WVRYSkpOVVhJMkVPbU9YIiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC93b3JrIiwicm91dGUiOiJ3b3JrIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW4iOltdLCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF93ZWIiOiJkNmViMGIxYzJhMjlhOWVjZjNlYTIwYTM1N2FkMDcwYzAxOGY3YThkMjczY2VhMDMzMGNlOTAwMmM4N2FhY2U3In0=', 1795423315),
	('XN26PdPTYIl01UaxfQFau96ghKaPTDzlYB0x80Gs', 21, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJwdkRSMzlNa0wyOGJsdzlEajljODcwblNUN3lNbzBaVVc3TDBCTE5pIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL3NldHRpbmdzXC9wcm9maWxlIiwicm91dGUiOiJwcm9maWxlLmVkaXQifSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjIxLCJwYXNzd29yZF9oYXNoX3dlYiI6ImQ2ZWIwYjFjMmEyOWE5ZWNmM2VhMjBhMzU3YWQwNzBjMDE4ZjdhOGQyNzNjZWEwMzMwY2U5MDAyYzg3YWFjZTcifQ==', 1795423823);

-- Dumping structure for table pms.system_settings
CREATE TABLE IF NOT EXISTS `system_settings` (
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.system_settings: ~3 rows (approximately)
INSERT INTO `system_settings` (`id`, `key`, `value`, `updated_by`, `created_at`, `updated_at`) VALUES
	(1, 'two_factor_enabled', 'true', 1, '2026-11-20 03:01:37', '2026-11-21 20:16:01'),
	(2, 'session_timeout', '30', NULL, '2026-11-20 03:01:37', '2026-11-20 03:01:37'),
	(3, 'employee_number', '{"next": 52, "digits": 4, "pattern": "LN-{seq}"}', NULL, '2026-11-20 03:01:37', '2026-11-20 03:01:37');

-- Dumping structure for table pms.task_delays
CREATE TABLE IF NOT EXISTS `task_delays` (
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

-- Dumping data for table pms.task_delays: ~1 rows (approximately)
INSERT INTO `task_delays` (`id`, `project_id`, `task_id`, `task_name`, `responsible_id`, `responsible_label`, `cause`, `happened_on`, `days_lost`, `note`, `affected_user_ids`, `recorded_by`, `is_open`, `closed_on`, `created_at`, `updated_at`) VALUES
	(1, 1, 14, NULL, 52, NULL, 'Waiting for another team', '2026-11-10', 1, 'Waiting for the email account from the System team', '[9]', 9, 1, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17');

-- Dumping structure for table pms.task_extensions
CREATE TABLE IF NOT EXISTS `task_extensions` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.task_extensions: ~0 rows (approximately)

-- Dumping structure for table pms.task_submissions
CREATE TABLE IF NOT EXISTS `task_submissions` (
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.task_submissions: ~2 rows (approximately)
INSERT INTO `task_submissions` (`id`, `task_id`, `user_id`, `round`, `note`, `links`, `created_at`, `updated_at`) VALUES
	(1, 22, 21, 1, 'done jor', '["https:\\/\\/www.figma.com\\/"]', '2026-11-22 20:02:49', '2026-11-22 20:02:49'),
	(2, 22, 21, 2, 'done please check', '[]', '2026-11-22 20:24:34', '2026-11-22 20:24:34');

-- Dumping structure for table pms.task_updates
CREATE TABLE IF NOT EXISTS `task_updates` (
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
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.task_updates: ~26 rows (approximately)
INSERT INTO `task_updates` (`id`, `task_id`, `user_id`, `progress`, `note`, `kind`, `created_at`, `updated_at`) VALUES
	(1, 1, 33, 40, 'Homepage and listing layouts done', 'update', '2026-11-04 04:10:00', '2026-11-04 04:10:00'),
	(2, 1, 33, 100, 'Final layouts shared for review', 'update', '2026-11-05 07:30:00', '2026-11-05 07:30:00'),
	(3, 2, 8, 60, 'Tables and relations created', 'update', '2026-11-06 03:00:00', '2026-11-06 03:00:00'),
	(4, 2, 8, 100, 'Schema finished and migrations tested', 'update', '2026-11-09 08:40:00', '2026-11-09 08:40:00'),
	(5, 3, 9, 20, 'Project set up and login endpoint done', 'update', '2026-11-10 04:40:00', '2026-11-10 04:40:00'),
	(6, 3, 9, 55, 'User and booking endpoints finished, tests are next', 'update', '2026-11-18 04:30:00', '2026-11-18 04:30:00'),
	(7, 3, 9, 60, 'Login and refresh endpoints tested', 'update', '2026-11-19 03:30:00', '2026-11-19 03:30:00'),
	(8, 4, 9, 50, 'Refresh flow built, tests still missing', 'update', '2026-11-05 09:00:00', '2026-11-05 09:00:00'),
	(9, 4, 9, 100, 'Token refresh working with tests', 'update', '2026-11-06 02:05:00', '2026-11-06 02:05:00'),
	(10, 5, 10, 60, 'Home and list templates done', 'update', '2026-11-07 08:30:00', '2026-11-07 08:30:00'),
	(11, 5, 10, 100, 'All page templates built', 'update', '2026-11-09 03:20:00', '2026-11-09 03:20:00'),
	(12, 7, 11, 30, 'Exported 12 of 40 icons', 'update', '2026-11-09 07:40:00', '2026-11-09 07:40:00'),
	(13, 8, 9, 10, 'Report layout agreed with the PM', 'update', '2026-11-12 08:00:00', '2026-11-12 08:00:00'),
	(14, 9, 3, 40, 'Read the change list, waiting for comments from legal', 'update', '2026-11-10 09:00:00', '2026-11-10 09:00:00'),
	(15, 11, 4, 35, 'Personas done and 6 of 17 stories written', 'update', '2026-11-10 07:00:00', '2026-11-10 07:00:00'),
	(16, 13, 9, 100, 'Webhook receives payment events', 'update', '2026-11-07 07:10:00', '2026-11-07 07:10:00'),
	(17, 13, 6, 90, 'Returned for rework: Items missing. Add the refund event.', 'return', '2026-11-10 08:00:00', '2026-11-10 08:00:00'),
	(18, 14, 9, 30, 'Welcome and reset templates drafted', 'update', '2026-11-09 06:00:00', '2026-11-09 06:00:00'),
	(19, 18, 11, 100, 'Tested on Chrome and Safari, notes attached', 'update', '2026-11-10 08:30:00', '2026-11-10 08:30:00'),
	(20, 21, 34, 70, 'Widget shows balance, styling left', 'update', '2026-11-14 09:20:00', '2026-11-14 09:20:00'),
	(21, 22, 21, 5, 'figma https://www.figma.com/', 'update', '2026-11-22 20:02:17', '2026-11-22 20:02:17'),
	(22, 22, 21, 100, 'Submitted for review: done jor', 'submit', '2026-11-22 20:02:49', '2026-11-22 20:02:49'),
	(23, 23, 21, 45, 'almost', 'update', '2026-11-22 20:12:35', '2026-11-22 20:12:35'),
	(24, 22, 12, 90, 'Returned for rework: Items missing', 'return', '2026-11-22 20:22:55', '2026-11-22 20:22:55'),
	(25, 22, 21, 100, 'Submitted for review: done please check', 'submit', '2026-11-22 20:24:34', '2026-11-22 20:24:34'),
	(26, 22, 12, 90, 'Reopened: fixe it', 'reopen', '2026-11-22 20:25:03', '2026-11-22 20:25:03');

-- Dumping structure for table pms.tasks
CREATE TABLE IF NOT EXISTS `tasks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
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
  `group_key` varchar(40) DEFAULT NULL,
  `from_template` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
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
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.tasks: ~23 rows (approximately)
INSERT INTO `tasks` (`id`, `project_id`, `milestone_id`, `assignee_id`, `reviewer_id`, `name`, `status`, `priority`, `progress`, `due_date`, `created_on`, `started_on`, `started_at`, `submitted_at`, `done_on`, `accepted_by`, `accepted_on`, `rework_count`, `recorded_minutes`, `previous_status`, `blocked_category`, `blocked_note`, `blocked_since`, `blocked_by`, `group_key`, `from_template`, `created_at`, `updated_at`) VALUES
	(1, 1, 1, 33, 32, 'Page wireframes', 'Done', 'normal', 100, '2026-11-06', '2026-10-27', '2026-11-03', NULL, NULL, '2026-11-05', 32, NULL, 0, 450, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-10-27 01:00:00', '2026-11-20 01:13:17'),
	(2, 1, 3, 8, 6, 'Database schema', 'Done', 'normal', 100, '2026-11-10', '2026-10-31', '2026-11-04', NULL, NULL, '2026-11-09', 6, NULL, 0, 440, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-10-31 01:00:00', '2026-11-20 01:13:17'),
	(3, 1, 3, 9, 6, 'API endpoints', 'In progress', 'urgent', 60, '2026-11-20', '2026-11-09', '2026-11-09', NULL, NULL, NULL, NULL, NULL, 0, 665, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-09 01:00:00', '2026-11-20 01:13:17'),
	(4, 1, 3, 9, 6, 'Auth token refresh', 'In review', 'normal', 100, '2026-11-09', '2026-10-30', '2026-11-04', NULL, NULL, '2026-11-06', NULL, NULL, 0, 340, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-10-30 01:00:00', '2026-11-20 01:13:17'),
	(5, 1, 4, 10, 32, 'Page templates', 'In review', 'normal', 100, '2026-11-10', '2026-10-31', '2026-11-04', NULL, NULL, '2026-11-09', NULL, NULL, 0, 870, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-10-31 01:00:00', '2026-11-20 01:13:17'),
	(6, 1, 4, 38, 4, 'Mobile screens', 'Blocked', 'normal', 0, '2026-11-12', '2026-11-02', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, 'Waiting for the client', 'Waiting for the client to send brand assets', '2026-11-09', 38, NULL, 0, '2026-11-02 01:00:00', '2026-11-20 01:13:17'),
	(7, 1, 4, 11, 32, 'Icon set export', 'In progress', 'normal', 30, '2026-11-11', '2026-11-01', '2026-11-09', NULL, NULL, NULL, NULL, NULL, 0, 150, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-01 01:00:00', '2026-11-20 01:13:17'),
	(8, 2, 7, 9, 4, 'Report export', 'In progress', 'low', 10, '2026-11-25', '2026-11-11', '2026-11-11', NULL, NULL, NULL, NULL, NULL, 0, 40, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-11 01:00:00', '2026-11-20 01:13:17'),
	(9, 1, 3, 3, 4, 'Approve client contract changes', 'In progress', 'normal', 40, '2026-11-13', '2026-11-03', '2026-11-10', NULL, NULL, NULL, NULL, NULL, 0, 70, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-03 01:00:00', '2026-11-20 01:13:17'),
	(10, 1, 4, 2, 3, 'Sign off brand direction', 'Not started', 'normal', 0, '2026-11-12', '2026-11-02', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-02 01:00:00', '2026-11-20 01:13:17'),
	(11, 1, 4, 4, 6, 'Write the user stories', 'In progress', 'normal', 35, '2026-11-20', '2026-11-09', '2026-11-09', NULL, NULL, NULL, NULL, NULL, 0, 180, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-09 01:00:00', '2026-11-20 01:13:17'),
	(12, 1, 3, 6, 3, 'Review API design notes', 'Not started', 'normal', 0, '2026-11-18', '2026-11-08', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-08 01:00:00', '2026-11-20 01:13:17'),
	(13, 1, 3, 9, 6, 'Payment webhook', 'Rework', 'normal', 90, '2026-11-17', '2026-11-05', '2026-11-05', NULL, NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-05 01:00:00', '2026-11-20 01:13:17'),
	(14, 1, 3, 9, 6, 'Email templates', 'Blocked', 'normal', 30, '2026-11-19', '2026-11-06', '2026-11-06', NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, 'Waiting for another team', 'Waiting for the email account from the System team', '2026-11-10', 9, NULL, 0, '2026-11-06 01:00:00', '2026-11-20 01:13:17'),
	(15, 1, 3, 9, 6, 'Search API', 'Not started', 'normal', 0, '2026-11-24', '2026-11-14', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-14 01:00:00', '2026-11-20 01:13:17'),
	(16, 1, 2, 41, 4, 'Collect client content', 'In progress', 'normal', 40, '2026-11-09', '2026-10-30', '2026-11-05', NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-10-30 01:00:00', '2026-11-20 01:13:17'),
	(17, 1, 4, 10, 32, 'Cross-browser testing', 'In progress', 'normal', 60, '2026-11-16', '2026-11-06', '2026-11-10', NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, 'g1', 0, '2026-11-06 01:00:00', '2026-11-20 01:13:17'),
	(18, 1, 4, 11, 32, 'Cross-browser testing', 'In review', 'normal', 100, '2026-11-16', '2026-11-06', '2026-11-09', NULL, NULL, '2026-11-10', NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, 'g1', 0, '2026-11-06 01:00:00', '2026-11-20 01:13:17'),
	(19, 1, 4, 33, 32, 'Cross-browser testing', 'Not started', 'normal', 0, '2026-11-16', '2026-11-06', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, 'g1', 0, '2026-11-06 01:00:00', '2026-11-20 01:13:17'),
	(20, 6, NULL, 36, 32, 'Login page redesign', 'Done', 'normal', 100, '2026-11-06', '2026-10-27', '2026-10-28', NULL, NULL, '2026-11-05', 32, NULL, 0, 540, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-10-27 01:00:00', '2026-11-20 01:13:17'),
	(21, 6, NULL, 34, 32, 'Leave balance widget', 'In progress', 'normal', 70, '2026-11-14', '2026-11-02', '2026-11-02', NULL, NULL, NULL, NULL, NULL, 0, 360, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-02 01:00:00', '2026-11-20 01:13:17'),
	(22, 7, 8, 21, 12, 'Design', 'Rework', 'normal', 90, '2026-12-01', '2026-11-23', '2026-11-23', '2026-11-23 04:02:17', '2026-11-23 04:24:34', NULL, 12, '2026-11-23', 2, 0, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-22 20:00:39', '2026-11-22 20:25:03'),
	(23, 7, 8, 21, 12, 'API', 'In progress', 'normal', 45, '2026-12-01', '2026-11-23', '2026-11-23', '2026-11-23 04:12:35', NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-11-22 20:12:15', '2026-11-22 20:12:35');

-- Dumping structure for table pms.team_members
CREATE TABLE IF NOT EXISTS `team_members` (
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
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.team_members: ~46 rows (approximately)
INSERT INTO `team_members` (`id`, `team_id`, `user_id`, `is_lead`, `created_at`, `updated_at`) VALUES
	(1, 1, 12, 1, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(2, 1, 13, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(3, 2, 14, 1, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(4, 2, 15, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(5, 3, 16, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(6, 5, 52, 1, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(7, 5, 53, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(8, 6, 7, 1, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(9, 6, 17, 0, '2026-11-21 21:34:50', '2026-11-22 17:19:02'),
	(10, 6, 8, 1, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(11, 6, 18, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(12, 6, 19, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(13, 6, 20, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(14, 6, 9, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(15, 6, 21, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(16, 6, 22, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(17, 6, 23, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(18, 6, 24, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(19, 6, 25, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(20, 7, 26, 1, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(21, 7, 27, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(22, 7, 28, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(23, 7, 29, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(24, 7, 30, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(25, 8, 31, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(26, 9, 33, 1, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(27, 9, 34, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(28, 9, 35, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(29, 9, 10, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(30, 9, 36, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(31, 9, 11, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(32, 10, 37, 1, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(33, 10, 38, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(34, 10, 39, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(35, 10, 40, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(36, 11, 4, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(37, 11, 41, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(38, 12, 42, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(39, 13, 44, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(40, 13, 45, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(41, 13, 46, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(42, 13, 47, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(43, 13, 48, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(44, 13, 49, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(45, 13, 50, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(46, 13, 51, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50');

-- Dumping structure for table pms.teams
CREATE TABLE IF NOT EXISTS `teams` (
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

-- Dumping data for table pms.teams: ~13 rows (approximately)
INSERT INTO `teams` (`id`, `name`, `department_id`, `is_locked`, `created_at`, `updated_at`) VALUES
	(1, 'Team 1', 8, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(2, 'Team 2', 8, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(3, 'Full Stack', 8, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(4, 'Business Analyst', 8, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(5, 'System', 13, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(6, 'Back End', 6, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(7, 'WordPress', 9, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(8, 'IT Support', 9, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(9, 'FE Developer', 7, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(10, 'Mobile', 10, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(11, 'Product Team', 4, 1, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(12, 'Admin', 11, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50'),
	(13, 'Customer Service', 12, 0, '2026-11-21 21:34:50', '2026-11-21 21:34:50');

-- Dumping structure for table pms.user_notifications
CREATE TABLE IF NOT EXISTS `user_notifications` (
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
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.user_notifications: ~11 rows (approximately)
INSERT INTO `user_notifications` (`id`, `user_id`, `kind`, `title`, `sub`, `link_type`, `link_id`, `read_at`, `created_at`, `updated_at`) VALUES
	(1, 3, 'act', 'You were chosen as a Project Manager', 'Booking system · opened by Tang. Please confirm or decline.', 'confirm', 7, NULL, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(2, 12, 'act', 'You were chosen as a PIC', 'Booking system · opened by Tang. Please confirm or decline.', 'confirm', 7, NULL, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(3, 3, 'info', 'New project: Booking system', 'Opened by Tang · PM: Leon Ong · PIC: Wilson Chia · Designers: Winson · 29/11/2026 → 29/12/2026', 'project', 7, NULL, '2026-11-22 18:54:26', '2026-11-22 18:54:26'),
	(4, 1, 'good', 'Leon Ong confirmed Booking system', 'as Project Manager', 'project', 7, NULL, '2026-11-22 19:58:37', '2026-11-22 19:58:37'),
	(5, 1, 'good', 'Wilson Chia confirmed Booking system', 'as PIC', 'project', 7, NULL, '2026-11-22 19:59:17', '2026-11-22 19:59:17'),
	(6, 3, 'info', 'Next stage: Booking system', 'Waiting for confirmation → Planning (everyone confirmed)', 'project', 7, NULL, '2026-11-22 19:59:17', '2026-11-22 19:59:17'),
	(7, 1, 'info', 'Next stage: Booking system', 'Waiting for confirmation → Planning (everyone confirmed)', 'project', 7, NULL, '2026-11-22 19:59:17', '2026-11-22 19:59:17'),
	(8, 14, 'info', 'Next stage: Booking system', 'Waiting for confirmation → Planning (everyone confirmed)', 'project', 7, NULL, '2026-11-22 19:59:17', '2026-11-22 19:59:17'),
	(9, 21, 'act', 'You were given a task', 'Design · Booking system · due 01/12/2026', 'task', 22, NULL, '2026-11-22 20:00:39', '2026-11-22 20:00:39'),
	(10, 21, 'act', 'You were given a task', 'API · Booking system · due 01/12/2026', 'task', 23, NULL, '2026-11-22 20:12:15', '2026-11-22 20:12:15'),
	(11, 12, 'info', 'You will review a task', 'API (Adam Koh) · Booking system', 'task', 23, NULL, '2026-11-22 20:12:15', '2026-11-22 20:12:15'),
	(12, 32, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 1 by Minh Anh from Orchid Lane Holdings · 8 things changed', 'campaign', 1, NULL, '2026-11-23 00:44:35', '2026-11-23 00:44:35'),
	(13, 43, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 1 by Minh Anh from Orchid Lane Holdings · 8 things changed', 'campaign', 1, NULL, '2026-11-23 00:44:35', '2026-11-23 00:44:35'),
	(14, 36, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 1 by Minh Anh from Orchid Lane Holdings · 8 things changed', 'campaign', 1, NULL, '2026-11-23 00:44:35', '2026-11-23 00:44:35'),
	(15, 54, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 1 by Minh Anh from Orchid Lane Holdings · 8 things changed', 'campaign', 1, NULL, '2026-11-23 00:44:35', '2026-11-23 00:44:35'),
	(16, 34, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 1 by Minh Anh from Orchid Lane Holdings · 8 things changed', 'campaign', 1, NULL, '2026-11-23 00:44:35', '2026-11-23 00:44:35'),
	(17, 33, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 1 by Minh Anh from Orchid Lane Holdings · 8 things changed', 'campaign', 1, NULL, '2026-11-23 00:44:35', '2026-11-23 00:44:35'),
	(18, 7, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 1 by Minh Anh from Orchid Lane Holdings · 8 things changed', 'campaign', 1, NULL, '2026-11-23 00:44:35', '2026-11-23 00:44:35'),
	(19, 6, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 1 by Minh Anh from Orchid Lane Holdings · 8 things changed', 'campaign', 1, NULL, '2026-11-23 00:44:35', '2026-11-23 00:44:35'),
	(20, 32, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 2 by Minh Anh from Orchid Lane Holdings · 3 things changed', 'campaign', 1, NULL, '2026-11-23 00:45:45', '2026-11-23 00:45:45'),
	(21, 43, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 2 by Minh Anh from Orchid Lane Holdings · 3 things changed', 'campaign', 1, NULL, '2026-11-23 00:45:45', '2026-11-23 00:45:45'),
	(22, 36, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 2 by Minh Anh from Orchid Lane Holdings · 3 things changed', 'campaign', 1, NULL, '2026-11-23 00:45:45', '2026-11-23 00:45:45'),
	(23, 54, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 2 by Minh Anh from Orchid Lane Holdings · 3 things changed', 'campaign', 1, NULL, '2026-11-23 00:45:45', '2026-11-23 00:45:45'),
	(24, 34, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 2 by Minh Anh from Orchid Lane Holdings · 3 things changed', 'campaign', 1, NULL, '2026-11-23 00:45:45', '2026-11-23 00:45:45'),
	(25, 33, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 2 by Minh Anh from Orchid Lane Holdings · 3 things changed', 'campaign', 1, NULL, '2026-11-23 00:45:45', '2026-11-23 00:45:45'),
	(26, 7, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 2 by Minh Anh from Orchid Lane Holdings · 3 things changed', 'campaign', 1, NULL, '2026-11-23 00:45:45', '2026-11-23 00:45:45'),
	(27, 6, 'info', 'Requirements updated: Christmas Event', 'Attendance Map (Old) · B789 (VN) · version 2 by Minh Anh from Orchid Lane Holdings · 3 things changed', 'campaign', 1, NULL, '2026-11-23 00:45:45', '2026-11-23 00:45:45');

-- Dumping structure for table pms.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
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
  KEY `users_role_id_foreign` (`role_id`),
  KEY `users_account_type_index` (`account_type`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.users: ~60 rows (approximately)
INSERT INTO `users` (`id`, `name`, `username`, `email`, `account_type`, `role_id`, `is_active`, `avatar_index`, `email_verified_at`, `password`, `must_change_password`, `password_changed_at`, `failed_login_count`, `locked_at`, `last_login_at`, `last_login_ip`, `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`, `remember_token`, `created_at`, `updated_at`) VALUES
	(1, 'Tang', 'tang', 'tang@ln.test', 'employee', 1, 1, 0, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, '2026-11-23 08:39:08', '127.0.0.1', 'eyJpdiI6IlZOWFF3aUdpWlp2M3FwM1pRclk3bHc9PSIsInZhbHVlIjoiY3AvVlJvdEJISmZmeWNoeXlDUjEvaVVKN1BWa0dxUlhNZGQxSzd6MndETT0iLCJtYWMiOiJlMTc5OWQ5MmM0YjEyODNlMDE4NDMyOGVkNjJhZTRlM2ZmYzU1ZTZkMjE0Yzk3MTIxNDFmNGFmZmE5MmFkYTIyIiwidGFnIjoiIn0=', 'eyJpdiI6ImZIQmtiN01HbUVBVHNaT0ZkcTRNRHc9PSIsInZhbHVlIjoibnByQnhmYlZCbjVaSFdHN3VvTWdOdUcraTNOQy9uR0thQ0J6WVhPV2RZaXRCTHU2R05mWm9wbEwwZVExTnc3WklvelFqc0lmdmxDNGgwTzhoTlZud2JaZ2g4OVVTNmloc09peERxSU1jVFBFY2FEZ0ZOMkUrdjQ2cGs5MmlwcmZRS3JKemczb2hGNS9GRm5GVkV0UFRmZzNncUpwYytZQSs0UDNmTElNUDMrMktHbUlrdTVzT09SK0NpcmtTZEtrajJPZnJQYlM1ZDNBb2ZRMFo1NGoxMm4zanNaZHFhM013RHQ5VlRPRFJST2daR1UyY0tpeXBSWDFPaEZmdVczQjM0OVlHajVjbzB5aXpRR1RaeWxDYkE9PSIsIm1hYyI6IjQxMDI3NmUxMjc3ODc5NGM3OWM3N2M0MjhhOTgwZGUxODdlODhlOTU0NDJhMTI1YmI0NmFkZmY5MmVlOWU1MTMiLCJ0YWciOiIifQ==', '2026-11-21 20:16:44', NULL, '2026-11-20 01:13:16', '2026-11-21 20:16:44'),
	(2, 'Ah Fa', 'ahfa', 'ahfa@ln.test', 'employee', 2, 1, 1, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, '2026-11-22 14:40:14', '127.0.0.1', NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(3, 'Leon Ong', 'leon.ong', 'leon@ln.test', 'employee', 3, 1, 2, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, '2026-11-23 03:58:28', '127.0.0.1', NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(4, 'Joe Ho', 'joe.ho', 'joeho@ln.test', 'employee', 4, 1, 3, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(5, 'Designer partner A', 'designer.a', 'designer@ln.test', 'employee', 6, 1, 4, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(6, 'Gan Siong Yi', 'gan.siong.yi', 'siongyi@ln.test', 'employee', 5, 1, 5, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, '2026-11-22 04:44:08', '127.0.0.1', 'eyJpdiI6IkJjS3piQTF6anZwR1hVNG9Way9oMlE9PSIsInZhbHVlIjoidE1hK1BCWk1KNnRJVHVjNlJXWFJEbStQRkVpT2YzL2Ywcm1FcTl2czFBcz0iLCJtYWMiOiJjYmYzNmUzZTU4MDZkNTZlYjMxNmQxYmRjNzBmYTk0MjA3ZDFlYThhNmRmMzQ4YzBmMjRlYzAyYmI5NWJjZjAwIiwidGFnIjoiIn0=', 'eyJpdiI6IlplWTQ2b3E2YW0zaFBqWXc0Y0pVYnc9PSIsInZhbHVlIjoiNGN1Y2tIM0Q4S3RNYUlmTUY2bExBYVhPSkRVNGZFdXkyQTloYndiSHF5b0RCYktwbXVsNVNQV1FmWmV6WXpNVWd6S2hFdzUrczhzcFNDQmNhYjVvdFVGWDRIWUEyMWJKV3V1RmJ0ZlpxL0d2TEtuTVRIaDd3WlVyMmdLUVJqRk8zN1h1RkpmZ0lQRld0U2VIdHRRSXlmQ2lteS9vUlRsN1ZxcTBXNmo5TTA0VzFFa2h1NncyaXVSS2tyaEdiQ3dVRzdBMmpJVFh4MWZ2VVFrZGRuM252bDF4c01VSy85Wmg3TDZBeDVoNjRYaEJQR0x4bTVBLzh1d3l4WG9wSkFSemNDS295T1JoekZra0xOZkdBU09xM0E9PSIsIm1hYyI6ImE3Mjc0NTE4NTU0NmZmZWE1NDVkYjEwZTRkOWUyNjk3MjFmZDUyZWExYzdiN2I0YTIzMTEwZjNkZDRjMGJlZjgiLCJ0YWciOiIifQ==', NULL, NULL, '2026-11-20 01:13:16', '2026-11-21 20:30:17'),
	(7, 'Rex', 'rex', 'rex@ln.test', 'employee', 7, 1, 6, '2026-11-20 01:13:16', '$2y$12$lGuznRgFFzwCUu2RXVQh8.P8ZYyIfVgJJcl7wDvfVNcJ3viUb0lz6', 0, '2026-11-20 10:13:25', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 02:13:26'),
	(8, 'Kai Seng (KS)', 'kai.seng', 'kaiseng@ln.test', 'employee', 7, 1, 7, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(9, 'Gary', 'gary', 'lowcwedgetech+gary@gmail.com', 'employee', 7, 1, 8, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, '2026-11-20 10:20:00', '127.0.0.1', NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-21 01:20:01'),
	(10, 'Ivan', 'ivan', 'ivan@ln.test', 'employee', 7, 1, 9, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, '2026-11-20 10:13:09', '127.0.0.1', NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(11, 'Syndy', 'syndy', 'syndy@ln.test', 'employee', 7, 1, 10, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(12, 'Wilson Chia', 'wilson.chia', 'wilson.chia@ln.test', 'employee', 7, 1, 52, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, '2026-11-23 05:38:26', '127.0.0.1', NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(13, 'Jasper', 'jasper', 'jasper@ln.test', 'employee', 7, 1, 31, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(14, 'Winson', 'winson', 'winson@ln.test', 'employee', 7, 1, 53, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(15, 'Joseph', 'joseph', 'joseph@ln.test', 'employee', 7, 1, 34, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(16, 'Yau Long', 'yau.long', 'yau.long@ln.test', 'employee', 7, 1, 55, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(17, 'Chris', 'chris', 'chris@ln.test', 'employee', 7, 1, 21, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(18, 'Yu Hang', 'yu.hang', 'yu.hang@ln.test', 'employee', 7, 1, 57, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(19, 'Adam Lai', 'adam.lai', 'adam.lai@ln.test', 'employee', 7, 1, 13, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(20, 'Leng', 'leng', 'leng@ln.test', 'employee', 7, 1, 39, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(21, 'Adam Koh', 'adam.koh', 'adam.koh@ln.test', 'employee', 7, 1, 12, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, '2026-11-23 08:47:24', '127.0.0.1', NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(22, 'Zhong Lin', 'zhong.lin', 'zhong.lin@ln.test', 'employee', 7, 1, 58, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(23, 'Jun Onn', 'jun.onn', 'jun.onn@ln.test', 'employee', 7, 1, 35, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(24, 'JY', 'jy', 'jy@ln.test', 'employee', 7, 1, 37, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(25, 'Darren', 'darren', 'darren@ln.test', 'employee', 7, 1, 22, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(26, 'Wong Wei Yee', 'wong.wei.yee', 'wong.wei.yee@ln.test', 'employee', 5, 1, 54, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(27, 'Tang Sheng', 'tang.sheng', 'tang.sheng@ln.test', 'employee', 7, 1, 50, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(28, 'James', 'james', 'james@ln.test', 'employee', 7, 1, 29, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(29, 'Yi Ling', 'yi.ling', 'yi.ling@ln.test', 'employee', 7, 1, 56, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(30, 'Oswald', 'oswald', 'oswald@ln.test', 'employee', 7, 1, 43, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(31, 'Ryan', 'ryan', 'ryan@ln.test', 'employee', 7, 1, 46, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(32, 'Tee Chien Yap', 'tee.chien.yap', 'tee.chien.yap@ln.test', 'employee', 5, 1, 51, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(33, 'Jeff Yeoh', 'jeff.yeoh', 'jeff.yeoh@ln.test', 'employee', 7, 1, 32, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(34, 'KY', 'ky', 'ky@ln.test', 'employee', 7, 1, 38, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(35, 'AK', 'ak', 'ak@ln.test', 'employee', 7, 1, 15, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(36, 'Sin Yee', 'sin.yee', 'sin.yee@ln.test', 'employee', 7, 1, 48, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(37, 'Nicholas', 'nicholas', 'nicholas@ln.test', 'employee', 7, 1, 42, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(38, 'Szen Yew', 'szen.yew', 'szen.yew@ln.test', 'employee', 7, 1, 49, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(39, 'Mei Yi', 'mei.yi', 'mei.yi@ln.test', 'employee', 7, 1, 41, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(40, 'Jonathan', 'jonathan', 'jonathan@ln.test', 'employee', 7, 1, 33, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(41, 'Ee Xin', 'ee.xin', 'ee.xin@ln.test', 'employee', 4, 1, 25, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(42, 'Ellie', 'ellie', 'ellie@ln.test', 'employee', 7, 1, 26, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(43, 'Angie', 'angie', 'angie@ln.test', 'employee', 5, 1, 16, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(44, 'Edwind', 'edwind', 'edwind@ln.test', 'employee', 7, 1, 24, '2026-11-20 01:13:16', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:16', '2026-11-20 01:13:16'),
	(45, 'Brian', 'brian', 'brian@ln.test', 'employee', 7, 1, 18, '2026-11-20 01:13:17', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(46, 'Iryse', 'iryse', 'iryse@ln.test', 'employee', 7, 1, 28, '2026-11-20 01:13:17', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(47, 'Ryu', 'ryu', 'ryu@ln.test', 'employee', 7, 1, 47, '2026-11-20 01:13:17', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(48, 'Carmen', 'carmen', 'carmen@ln.test', 'employee', 7, 1, 19, '2026-11-20 01:13:17', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(49, 'Adrian', 'adrian', 'adrian@ln.test', 'employee', 7, 1, 14, '2026-11-20 01:13:17', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(50, 'Catherine', 'catherine', 'catherine@ln.test', 'employee', 7, 1, 20, '2026-11-20 01:13:17', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(51, 'Ronnie', 'ronnie', 'ronnie@ln.test', 'employee', 7, 1, 45, '2026-11-20 01:13:17', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(52, 'Jun Yee', 'jun.yee', 'jun.yee@ln.test', 'employee', 7, 1, 36, '2026-11-20 01:13:17', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(53, 'Baefynne', 'baefynne', 'baefynne@ln.test', 'employee', 7, 1, 17, '2026-11-20 01:13:17', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(54, 'Aaron Tan', 'aaron.tan', 'aaron.tan@ln.test', 'employee', 6, 1, NULL, '2026-11-20 01:13:17', '$2y$12$3Lutz5KFePkd7ZrX.nlxsO4DGCGi6kNtkG9A6MVx1Oofxe2zHNIgW', 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 01:13:17', '2026-11-20 01:13:17'),
	(55, 'Minh Anh', 'orchid.minhanh', NULL, 'client', 8, 1, 11, NULL, '$2y$12$x3QH1ERHBw7FGlg/Hdkb2erX0o1aAhAAaR0CfwhGV5fbVFKM2bSAe', 0, '2026-11-23 08:38:25', 0, NULL, '2026-11-23 08:37:35', '127.0.0.1', NULL, NULL, NULL, NULL, '2026-11-20 02:07:24', '2026-11-23 00:38:26'),
	(56, 'Quoc Bao', 'orchid.quocbao', NULL, 'client', 8, 1, 44, NULL, '$2y$12$9aszKD3PXa0ohQhWhPn6puCcJ4GFF8ptZXmDIzqvsxmo1qKb7yJoa', 1, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(57, 'Linh', 'sje.linh', NULL, 'client', 8, 1, 40, NULL, '$2y$12$9aszKD3PXa0ohQhWhPn6puCcJ4GFF8ptZXmDIzqvsxmo1qKb7yJoa', 1, NULL, 3, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(58, 'Jasmine Koh', 'merlion.jasmine', NULL, 'client', 8, 1, 30, NULL, '$2y$12$9aszKD3PXa0ohQhWhPn6puCcJ4GFF8ptZXmDIzqvsxmo1qKb7yJoa', 0, NULL, 0, NULL, '2026-10-30 10:00:00', NULL, NULL, NULL, NULL, NULL, '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(59, 'Darren Teo', 'merlion.darren', NULL, 'client', 8, 1, 23, NULL, '$2y$12$9aszKD3PXa0ohQhWhPn6puCcJ4GFF8ptZXmDIzqvsxmo1qKb7yJoa', 0, NULL, 5, '2026-11-20 10:07:24', '2026-10-21 10:00:00', NULL, NULL, NULL, NULL, NULL, '2026-11-20 02:07:24', '2026-11-20 02:07:24'),
	(60, 'Hafiz', 'straits.hafiz', NULL, 'client', 8, 1, 27, NULL, '$2y$12$9aszKD3PXa0ohQhWhPn6puCcJ4GFF8ptZXmDIzqvsxmo1qKb7yJoa', 1, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-20 02:07:24', '2026-11-20 02:07:24');

-- Dumping structure for table pms.work_links
CREATE TABLE IF NOT EXISTS `work_links` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.work_links: ~0 rows (approximately)

-- Dumping structure for table pms.work_requirements
CREATE TABLE IF NOT EXISTS `work_requirements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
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
  KEY `work_requirements_project_id_foreign` (`project_id`),
  KEY `work_requirements_campaign_id_foreign` (`campaign_id`),
  KEY `work_requirements_added_by_foreign` (`added_by`),
  CONSTRAINT `work_requirements_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `work_requirements_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `work_requirements_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pms.work_requirements: ~0 rows (approximately)

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
