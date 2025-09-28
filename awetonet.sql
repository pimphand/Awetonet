-- Adminer 4.8.4 MySQL 8.4.3 dump

SET NAMES utf8;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

SET NAMES utf8mb4;

DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1,	'0001_01_01_000000_create_users_table',	1),
(2,	'0001_01_01_000001_create_cache_table',	1),
(3,	'0001_01_01_000002_create_jobs_table',	1),
(4,	'2025_09_26_090000_create_queue_ips_table',	1),
(6,	'2025_09_27_185244_add_vm_flagging_to_queue_ips_table',	2);

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `queue_ip_ranges`;
CREATE TABLE `queue_ip_ranges` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_ip` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `end_ip` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subnet` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '/24',
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `queue_ip_ranges_queue_name_index` (`queue_name`),
  KEY `queue_ip_ranges_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `queue_ip_ranges` (`id`, `queue_name`, `start_ip`, `end_ip`, `subnet`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(37,	'dev queue range 1',	'10.130.0.21',	'10.130.0.24',	'/24',	NULL,	1,	'2025-09-26 01:52:33',	'2025-09-26 01:52:33'),
(38,	'dev queue range 2',	'10.130.0.35',	'10.130.0.44',	'/24',	NULL,	1,	'2025-09-26 01:52:33',	'2025-09-26 01:52:33'),
(39,	'dev queue range 3',	'10.130.0.45',	'10.130.0.54',	'/24',	NULL,	1,	'2025-09-26 01:52:33',	'2025-09-26 01:52:33'),
(57,	'auto group 10.130.0.62 to 10.130.0.71',	'10.130.0.62',	'10.130.0.71',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(58,	'auto group 10.130.0.22 to 10.130.0.31',	'10.130.0.22',	'10.130.0.31',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(59,	'auto group 10.130.0.252 to 10.130.0.255',	'10.130.0.252',	'10.130.0.255',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(60,	'auto group 10.130.0.142 to 10.130.0.151',	'10.130.0.142',	'10.130.0.151',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(61,	'auto group 10.130.0.2 to 10.130.0.11',	'10.130.0.2',	'10.130.0.11',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(62,	'auto group 10.130.0.112 to 10.130.0.121',	'10.130.0.112',	'10.130.0.121',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(63,	'auto group 10.130.0.72 to 10.130.0.81',	'10.130.0.72',	'10.130.0.81',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(64,	'auto group 10.130.0.52 to 10.130.0.61',	'10.130.0.52',	'10.130.0.61',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(65,	'auto group 10.130.0.212 to 10.130.0.221',	'10.130.0.212',	'10.130.0.221',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(66,	'auto group 10.130.0.92 to 10.130.0.101',	'10.130.0.92',	'10.130.0.101',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(67,	'auto group 10.130.0.12 to 10.130.0.21',	'10.130.0.12',	'10.130.0.21',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(68,	'auto group 10.130.0.192 to 10.130.0.201',	'10.130.0.192',	'10.130.0.201',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55'),
(69,	'auto group 10.130.0.32 to 10.130.0.41',	'10.130.0.32',	'10.130.0.41',	'/24',	'Auto-created (per-10) by queue:sync-ips',	1,	'2025-09-27 06:45:55',	'2025-09-27 06:45:55');

DROP TABLE IF EXISTS `queue_ips`;
CREATE TABLE `queue_ips` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue_ip_range_id` bigint unsigned NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `end_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `node` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vm_id` bigint DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `queue_ips_queue_ip_range_id_foreign` (`queue_ip_range_id`),
  KEY `queue_ips_ip_index` (`ip`),
  KEY `queue_ips_vm_id_index` (`vm_id`),
  CONSTRAINT `queue_ips_queue_ip_range_id_foreign` FOREIGN KEY (`queue_ip_range_id`) REFERENCES `queue_ip_ranges` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `queue_ips` (`id`, `queue_ip_range_id`, `ip`, `end_ip`, `node`, `name`, `status`, `vm_id`, `created_at`, `updated_at`) VALUES
(1,	37,	'10.130.0.21',	'/24',	'dev1',	'queue-dwiki-dev1-ip-21',	'running',	1009,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(2,	37,	'10.130.0.22',	'/24',	'dev1',	'queue-dwiki-dev1-ip-22',	'running',	1011,	'2025-09-27 12:06:58',	'2025-09-27 12:11:07'),
(3,	37,	'10.130.0.23',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(4,	37,	'10.130.0.24',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(5,	38,	'10.130.0.35',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(6,	38,	'10.130.0.36',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(7,	38,	'10.130.0.37',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(8,	38,	'10.130.0.38',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(9,	38,	'10.130.0.39',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(10,	38,	'10.130.0.40',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(11,	38,	'10.130.0.41',	'/24',	'dev1',	'queue-dwiki-testing-dev-test-ip2',	'running',	1012,	'2025-09-27 12:06:58',	'2025-09-27 12:11:07'),
(12,	38,	'10.130.0.42',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(13,	38,	'10.130.0.43',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(14,	38,	'10.130.0.44',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(15,	39,	'10.130.0.45',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(16,	39,	'10.130.0.46',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(17,	39,	'10.130.0.47',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(18,	39,	'10.130.0.48',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(19,	39,	'10.130.0.49',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(20,	39,	'10.130.0.50',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(21,	39,	'10.130.0.51',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(22,	39,	'10.130.0.52',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(23,	39,	'10.130.0.53',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(24,	39,	'10.130.0.54',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(25,	57,	'10.130.0.62',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(26,	57,	'10.130.0.63',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(27,	57,	'10.130.0.64',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(28,	57,	'10.130.0.65',	'/24',	'dev4',	'redis',	'running',	563,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(29,	57,	'10.130.0.66',	'/24',	'dev5',	'redis',	'running',	564,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(30,	57,	'10.130.0.67',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(31,	57,	'10.130.0.68',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(32,	57,	'10.130.0.69',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(33,	57,	'10.130.0.70',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(34,	57,	'10.130.0.71',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(35,	58,	'10.130.0.25',	'/24',	'dev4',	'loadbalance',	'stopped',	523,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(36,	58,	'10.130.0.26',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(37,	58,	'10.130.0.27',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(38,	58,	'10.130.0.28',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(39,	58,	'10.130.0.29',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(40,	58,	'10.130.0.30',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(41,	58,	'10.130.0.31',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(42,	59,	'10.130.0.252',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(43,	59,	'10.130.0.253',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(44,	59,	'10.130.0.254',	'/24',	'dev4',	'maxscale',	'stopped',	500,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(45,	59,	'10.130.0.255',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(46,	60,	'10.130.0.142',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(47,	60,	'10.130.0.143',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(48,	60,	'10.130.0.144',	'/24',	'dev5',	'queue-dwiki-testing-dev-node-1-5',	'running',	1069,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(49,	60,	'10.130.0.145',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(50,	60,	'10.130.0.146',	'/24',	'dev4',	'watchdog',	'running',	644,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(51,	60,	'10.130.0.147',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(52,	60,	'10.130.0.148',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(53,	60,	'10.130.0.149',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(54,	60,	'10.130.0.150',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(55,	60,	'10.130.0.151',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(56,	61,	'10.130.0.2',	'/24',	'dev2',	'queue-1313',	'stopped',	694,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(57,	61,	'10.130.0.3',	'/24',	'dev4',	'maxscale',	'stopped',	501,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(58,	61,	'10.130.0.4',	'/24',	'dev2',	'queue-1320',	'stopped',	1003,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(59,	61,	'10.130.0.5',	'/24',	'dev2',	'queue-1316',	'stopped',	717,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(60,	61,	'10.130.0.6',	'/24',	'dev2',	'queue-1317',	'stopped',	728,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(61,	61,	'10.130.0.7',	'/24',	'dev2',	'queue-1318',	'stopped',	739,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(62,	61,	'10.130.0.8',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(63,	61,	'10.130.0.9',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(64,	61,	'10.130.0.10',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(65,	61,	'10.130.0.11',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(66,	62,	'10.130.0.112',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(67,	62,	'10.130.0.113',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(68,	62,	'10.130.0.114',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(69,	62,	'10.130.0.115',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(70,	62,	'10.130.0.116',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(71,	62,	'10.130.0.117',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(72,	62,	'10.130.0.118',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(73,	62,	'10.130.0.119',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(74,	62,	'10.130.0.120',	'/24',	'dev5',	'soketi',	'running',	618,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(75,	62,	'10.130.0.121',	'/24',	'dev4',	'queue1',	'running',	619,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(76,	63,	'10.130.0.72',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(77,	63,	'10.130.0.73',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(78,	63,	'10.130.0.74',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(79,	63,	'10.130.0.75',	'/24',	'dev5',	'rabbit1',	'running',	573,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(80,	63,	'10.130.0.76',	'/24',	'dev4',	'rabbit2',	'running',	574,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(81,	63,	'10.130.0.77',	'/24',	'dev5',	'rabbit3',	'running',	575,	'2025-09-27 12:06:58',	'2025-09-27 12:11:06'),
(82,	63,	'10.130.0.78',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(83,	63,	'10.130.0.79',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(84,	63,	'10.130.0.80',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(85,	63,	'10.130.0.81',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:58',	'2025-09-27 12:06:58'),
(86,	64,	'10.130.0.55',	'/24',	'dev5',	'kong1',	'running',	553,	'2025-09-27 12:06:59',	'2025-09-27 12:11:06'),
(87,	64,	'10.130.0.56',	'/24',	'dev5',	'kong2',	'running',	554,	'2025-09-27 12:06:59',	'2025-09-27 12:11:06'),
(88,	64,	'10.130.0.57',	'/24',	'dev5',	'kong3',	'running',	555,	'2025-09-27 12:06:59',	'2025-09-27 12:11:06'),
(89,	64,	'10.130.0.58',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(90,	64,	'10.130.0.59',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(91,	64,	'10.130.0.60',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(92,	64,	'10.130.0.61',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(93,	65,	'10.130.0.212',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(94,	65,	'10.130.0.213',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(95,	65,	'10.130.0.214',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(96,	65,	'10.130.0.215',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(97,	65,	'10.130.0.216',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(98,	65,	'10.130.0.217',	'/24',	'dev5',	'test-bintang-2',	'stopped',	206,	'2025-09-27 12:06:59',	'2025-09-27 12:11:06'),
(99,	65,	'10.130.0.218',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(100,	65,	'10.130.0.219',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(101,	65,	'10.130.0.220',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(102,	65,	'10.130.0.221',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(103,	66,	'10.130.0.92',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(104,	66,	'10.130.0.93',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(105,	66,	'10.130.0.94',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(106,	66,	'10.130.0.95',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(107,	66,	'10.130.0.96',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(108,	66,	'10.130.0.97',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(109,	66,	'10.130.0.98',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(110,	66,	'10.130.0.99',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(111,	66,	'10.130.0.100',	'/24',	'dev5',	'sshchild1',	'running',	598,	'2025-09-27 12:06:59',	'2025-09-27 12:11:06'),
(112,	66,	'10.130.0.101',	'/24',	'dev5',	'sshchild2',	'stopped',	599,	'2025-09-27 12:06:59',	'2025-09-27 12:11:06'),
(113,	67,	'10.130.0.12',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(114,	67,	'10.130.0.13',	'/24',	'dev5',	'dev-wd1',	'running',	511,	'2025-09-27 12:06:59',	'2025-09-27 12:11:06'),
(115,	67,	'10.130.0.14',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(116,	67,	'10.130.0.15',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(117,	67,	'10.130.0.16',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(118,	67,	'10.130.0.17',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(119,	67,	'10.130.0.18',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(120,	67,	'10.130.0.19',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(121,	67,	'10.130.0.20',	'/24',	'dev5',	'openvpn',	'running',	518,	'2025-09-27 12:06:59',	'2025-09-27 12:11:06'),
(122,	68,	'10.130.0.192',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(123,	68,	'10.130.0.193',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(124,	68,	'10.130.0.194',	'/24',	'dev1',	'centreon',	'running',	677,	'2025-09-27 12:06:59',	'2025-09-27 12:11:07'),
(125,	68,	'10.130.0.195',	'/24',	'dev1',	'centreon-db',	'running',	678,	'2025-09-27 12:06:59',	'2025-09-27 12:11:07'),
(126,	68,	'10.130.0.196',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(127,	68,	'10.130.0.197',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(128,	68,	'10.130.0.198',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(129,	68,	'10.130.0.199',	'/24',	'dev5',	'kuma',	'running',	682,	'2025-09-27 12:06:59',	'2025-09-27 12:11:06'),
(130,	68,	'10.130.0.200',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(131,	68,	'10.130.0.201',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(132,	69,	'10.130.0.32',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(133,	69,	'10.130.0.33',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59'),
(134,	69,	'10.130.0.34',	'/24',	NULL,	NULL,	'available',	NULL,	'2025-09-27 12:06:59',	'2025-09-27 12:06:59');

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 2025-09-28 23:08:21
