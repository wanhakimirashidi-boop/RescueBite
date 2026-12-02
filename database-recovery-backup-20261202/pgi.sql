-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: pgi
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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
-- Current Database: `pgi`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `pgi` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `pgi`;

--
-- Table structure for table `approval_applications`
--

DROP TABLE IF EXISTS `approval_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `approval_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `hou_id` bigint(20) unsigned DEFAULT NULL,
  `decision_hou` varchar(255) DEFAULT NULL,
  `date_hou` date DEFAULT NULL,
  `remarks_hou` text DEFAULT NULL,
  `hod_id` bigint(20) unsigned DEFAULT NULL,
  `decision_hod` varchar(255) DEFAULT NULL,
  `date_hod` date DEFAULT NULL,
  `remarks_hod` text DEFAULT NULL,
  `md_id` bigint(20) unsigned DEFAULT NULL,
  `decision_md` varchar(255) DEFAULT NULL,
  `date_md` date DEFAULT NULL,
  `remarks_md` text DEFAULT NULL,
  `is_skipped` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `approval_applications_application_id_foreign` (`application_id`),
  KEY `approval_applications_hou_id_foreign` (`hou_id`),
  KEY `approval_applications_hod_id_foreign` (`hod_id`),
  KEY `approval_applications_md_id_foreign` (`md_id`),
  CONSTRAINT `approval_applications_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `pgi_applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `approval_applications_hod_id_foreign` FOREIGN KEY (`hod_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `approval_applications_hou_id_foreign` FOREIGN KEY (`hou_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `approval_applications_md_id_foreign` FOREIGN KEY (`md_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `approval_applications`
--

LOCK TABLES `approval_applications` WRITE;
/*!40000 ALTER TABLE `approval_applications` DISABLE KEYS */;
INSERT INTO `approval_applications` VALUES (1,4,2,'Approved','2026-07-26',NULL,1,'Approved','2026-07-26',NULL,7,'Approved','2026-07-26',NULL,0,'2026-07-26 10:27:35','2026-07-26 10:43:27'),(2,5,2,'Approved','2026-07-27',NULL,1,'Approved','2026-07-27',NULL,7,'Approved','2026-07-27',NULL,0,'2026-07-27 01:13:15','2026-07-27 01:41:46'),(3,6,2,'Approved','2026-07-27',NULL,1,'Approved','2026-07-27',NULL,NULL,NULL,NULL,NULL,0,'2026-07-27 02:12:37','2026-07-27 02:41:29');
/*!40000 ALTER TABLE `approval_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event` varchar(128) NOT NULL,
  `payload_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payload_json`)),
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_logs_event_index` (`event`),
  KEY `audit_logs_user_id_index` (`user_id`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_trails`
--

DROP TABLE IF EXISTS `audit_trails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_trails` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(255) NOT NULL,
  `remarks` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_trails_application_id_foreign` (`application_id`),
  KEY `audit_trails_staff_id_foreign` (`staff_id`),
  CONSTRAINT `audit_trails_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `pgi_applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `audit_trails_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_trails`
--

LOCK TABLES `audit_trails` WRITE;
/*!40000 ALTER TABLE `audit_trails` DISABLE KEYS */;
INSERT INTO `audit_trails` VALUES (1,4,2,'Approved by HOU',NULL,'127.0.0.1','2026-07-26 10:27:35','2026-07-26 10:27:35'),(2,4,1,'Approved by HOD',NULL,'127.0.0.1','2026-07-26 10:28:06','2026-07-26 10:28:06'),(3,4,17,'Verified by HR Exec',NULL,'127.0.0.1','2026-07-26 10:40:55','2026-07-26 10:40:55'),(4,4,18,'Approved by HR Manager',NULL,'127.0.0.1','2026-07-26 10:41:59','2026-07-26 10:41:59'),(5,4,7,'Approved by Managing Director','MD Decision: Approved. ','127.0.0.1','2026-07-26 10:43:27','2026-07-26 10:43:27'),(6,4,17,'Memo Uploaded & Completed','Official memo attached by HR Executive.','127.0.0.1','2026-07-26 10:43:45','2026-07-26 10:43:45'),(7,5,2,'Approved by HOU',NULL,'127.0.0.1','2026-07-27 01:13:15','2026-07-27 01:13:15'),(8,5,1,'Approved by HOD',NULL,'127.0.0.1','2026-07-27 01:13:39','2026-07-27 01:13:39'),(9,5,17,'Verified by HR Exec',NULL,'127.0.0.1','2026-07-27 01:15:54','2026-07-27 01:15:54'),(10,5,18,'Approved by HR Manager',NULL,'127.0.0.1','2026-07-27 01:41:28','2026-07-27 01:41:28'),(11,5,7,'Approved by Managing Director','MD Decision: Approved. ','127.0.0.1','2026-07-27 01:41:46','2026-07-27 01:41:46'),(12,5,17,'Memo Uploaded & Completed','Official memo attached by HR Executive.','127.0.0.1','2026-07-27 01:42:08','2026-07-27 01:42:08'),(13,6,2,'Approved by HOU',NULL,'127.0.0.1','2026-07-27 02:12:37','2026-07-27 02:12:37'),(14,6,2,'Approved by HOU',NULL,'127.0.0.1','2026-07-27 02:20:47','2026-07-27 02:20:47'),(15,6,17,'Verified by HR Exec',NULL,'127.0.0.1','2026-07-27 02:21:35','2026-07-27 02:21:35'),(16,6,18,'Approved by HR Manager',NULL,'127.0.0.1','2026-07-27 02:23:27','2026-07-27 02:23:27'),(17,6,1,'Approved by HOD',NULL,'127.0.0.1','2026-07-27 02:23:46','2026-07-27 02:23:46'),(18,6,17,'Verified by HR Exec',NULL,'127.0.0.1','2026-07-27 02:24:06','2026-07-27 02:24:06'),(19,6,18,'Approved by HR Manager',NULL,'127.0.0.1','2026-07-27 02:25:01','2026-07-27 02:25:01'),(20,6,1,'Approved by HOD',NULL,'127.0.0.1','2026-07-27 02:27:36','2026-07-27 02:27:36'),(21,6,17,'Verified by HR Exec',NULL,'127.0.0.1','2026-07-27 02:34:30','2026-07-27 02:34:30'),(22,6,18,'Approved by HR Manager',NULL,'127.0.0.1','2026-07-27 02:36:23','2026-07-27 02:36:23'),(23,6,2,'Approved by HOU',NULL,'127.0.0.1','2026-07-27 02:39:43','2026-07-27 02:39:43'),(24,6,17,'Verified by HR Exec',NULL,'127.0.0.1','2026-07-27 02:40:52','2026-07-27 02:40:52'),(25,6,18,'Approved by HR Manager',NULL,'127.0.0.1','2026-07-27 02:41:13','2026-07-27 02:41:13'),(26,6,1,'Approved by HOD',NULL,'127.0.0.1','2026-07-27 02:41:29','2026-07-27 02:41:29'),(27,2,17,'Verified by HR Exec',NULL,'127.0.0.1','2026-07-27 08:32:34','2026-07-27 08:32:34');
/*!40000 ALTER TABLE `audit_trails` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `department` varchar(255) NOT NULL,
  `unit` varchar(255) NOT NULL,
  `section` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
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
-- Table structure for table `hr_eligibility_reviews`
--

DROP TABLE IF EXISTS `hr_eligibility_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_eligibility_reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `hr_id` bigint(20) unsigned DEFAULT NULL,
  `qualification_check` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`qualification_check`)),
  `decision` varchar(255) DEFAULT NULL,
  `decision_date` datetime DEFAULT NULL,
  `remark` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_eligibility_reviews_application_id_foreign` (`application_id`),
  KEY `hr_eligibility_reviews_hr_id_foreign` (`hr_id`),
  CONSTRAINT `hr_eligibility_reviews_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `pgi_applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_eligibility_reviews_hr_id_foreign` FOREIGN KEY (`hr_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_eligibility_reviews`
--

LOCK TABLES `hr_eligibility_reviews` WRITE;
/*!40000 ALTER TABLE `hr_eligibility_reviews` DISABLE KEYS */;
INSERT INTO `hr_eligibility_reviews` VALUES (1,4,17,'[\"Phd\",\"Technical\"]','Verified','2026-07-26 18:40:55',NULL,'2026-07-26 10:40:55','2026-07-26 10:40:55'),(2,5,17,'[\"Phd\",\"Msc\",\"Technical\"]','Verified','2026-07-27 09:15:53',NULL,'2026-07-27 01:15:54','2026-07-27 01:15:54'),(3,6,17,'[\"Phd\",\"Technical\"]','Verified','2026-07-27 10:40:52',NULL,'2026-07-27 02:21:35','2026-07-27 02:40:52'),(4,2,17,'[\"Phd\",\"Msc\",\"Technical\"]','Verified','2026-07-27 16:32:34',NULL,'2026-07-27 08:32:34','2026-07-27 08:32:34');
/*!40000 ALTER TABLE `hr_eligibility_reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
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
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_05_18_091601_create_transitpass_domain_tables',1),(5,'2026_06_05_031505_create_permission_tables',1),(6,'2026_06_13_111652_create_pgi_tables',1),(7,'2026_06_24_090510_create_approval_applications_table',1),(8,'2026_06_24_090547_create_hr_eligibility_reviews_table',1),(9,'2026_07_01_063823_update_user_id_to_staff_id_on_pgi_applications_table',1),(10,'2026_07_02_024200_create_audit_trails_table',1),(11,'2026_07_06_113220_drop_role_column_from_users_table',1),(12,'2026_07_06_130048_update_staff_table_for_hierarchy',1),(13,'2026_07_07_081018_update_hr_eligibility_reviews_table',1),(14,'2026_07_08_011638_cleanup_staff_and_hr_reviews_tables',1),(15,'2026_07_08_013357_create_projects_table',1),(16,'2026_07_08_031309_create_departments_table',1),(17,'2026_07_08_031358_update_staff_table_add_department_id_remove_columns',1),(18,'2026_07_08_032359_make_staff_id_nullable_in_audit_trails',1),(19,'2026_07_10_082444_add_memo_path_to_pgi_applications',1),(20,'2026_07_18_102653_create_pgi_monthly_amount_table',1),(21,'2026_07_18_114254_add_approved_dates_to_pgi_projects_table',1),(22,'2026_07_21_154438_add_memo_approved_date_to_pgi_applications_table',1),(23,'2026_07_24_095324_remove_financial_columns_from_hr_eligibility_reviews',1),(24,'2026_07_26_000001_add_active_application_fields_to_pgi_applications_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `model_has_permissions`
--

DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `model_has_permissions`
--

LOCK TABLES `model_has_permissions` WRITE;
/*!40000 ALTER TABLE `model_has_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `model_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `model_has_roles`
--

DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `model_has_roles`
--

LOCK TABLES `model_has_roles` WRITE;
/*!40000 ALTER TABLE `model_has_roles` DISABLE KEYS */;
INSERT INTO `model_has_roles` VALUES (1,'App\\Models\\User',1),(1,'App\\Models\\User',8),(2,'App\\Models\\User',2),(2,'App\\Models\\User',10),(2,'App\\Models\\User',11),(2,'App\\Models\\User',12),(2,'App\\Models\\User',13),(2,'App\\Models\\User',14),(2,'App\\Models\\User',17),(2,'App\\Models\\User',18),(2,'App\\Models\\User',19),(2,'App\\Models\\User',20),(2,'App\\Models\\User',21),(3,'App\\Models\\User',3),(3,'App\\Models\\User',9),(3,'App\\Models\\User',16),(4,'App\\Models\\User',4),(4,'App\\Models\\User',15),(5,'App\\Models\\User',5),(6,'App\\Models\\User',6),(7,'App\\Models\\User',7),(8,'App\\Models\\User',6),(9,'App\\Models\\User',5),(10,'App\\Models\\User',7);
/*!40000 ALTER TABLE `model_has_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_events`
--

DROP TABLE IF EXISTS `notification_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `permit_id` bigint(20) unsigned DEFAULT NULL,
  `event_type` varchar(64) NOT NULL,
  `channel` varchar(32) NOT NULL,
  `recipient` varchar(128) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` varchar(32) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `notification_events_permit_id_event_type_index` (`permit_id`,`event_type`),
  KEY `notification_events_channel_status_index` (`channel`,`status`),
  CONSTRAINT `notification_events_permit_id_foreign` FOREIGN KEY (`permit_id`) REFERENCES `permits` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_events`
--

LOCK TABLES `notification_events` WRITE;
/*!40000 ALTER TABLE `notification_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `notification_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permit_attachments`
--

DROP TABLE IF EXISTS `permit_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permit_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `permit_id` bigint(20) unsigned NOT NULL,
  `type` varchar(64) DEFAULT NULL,
  `disk` varchar(64) NOT NULL DEFAULT 'public',
  `path` text NOT NULL,
  `name` varchar(128) DEFAULT NULL,
  `mime_type` varchar(128) DEFAULT NULL,
  `size` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `permit_attachments_permit_id_type_index` (`permit_id`,`type`),
  CONSTRAINT `permit_attachments_permit_id_foreign` FOREIGN KEY (`permit_id`) REFERENCES `permits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permit_attachments`
--

LOCK TABLES `permit_attachments` WRITE;
/*!40000 ALTER TABLE `permit_attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `permit_attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permit_goods`
--

DROP TABLE IF EXISTS `permit_goods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permit_goods` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `permit_id` bigint(20) unsigned NOT NULL,
  `goods_type` varchar(255) NOT NULL,
  `quantity` varchar(64) NOT NULL,
  `package_dimension` varchar(128) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `permit_goods_permit_id_index` (`permit_id`),
  CONSTRAINT `permit_goods_permit_id_foreign` FOREIGN KEY (`permit_id`) REFERENCES `permits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permit_goods`
--

LOCK TABLES `permit_goods` WRITE;
/*!40000 ALTER TABLE `permit_goods` DISABLE KEYS */;
/*!40000 ALTER TABLE `permit_goods` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permit_location_revisions`
--

DROP TABLE IF EXISTS `permit_location_revisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permit_location_revisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `permit_id` bigint(20) unsigned NOT NULL,
  `previous_markers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`previous_markers`)),
  `updated_markers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`updated_markers`)),
  `floorplan_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`floorplan_snapshot`)),
  `remarks` text DEFAULT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `changed_by_role` varchar(64) DEFAULT NULL,
  `action` varchar(32) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `permit_location_revisions_changed_by_foreign` (`changed_by`),
  KEY `permit_location_revisions_permit_id_action_index` (`permit_id`,`action`),
  CONSTRAINT `permit_location_revisions_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `permit_location_revisions_permit_id_foreign` FOREIGN KEY (`permit_id`) REFERENCES `permits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permit_location_revisions`
--

LOCK TABLES `permit_location_revisions` WRITE;
/*!40000 ALTER TABLE `permit_location_revisions` DISABLE KEYS */;
/*!40000 ALTER TABLE `permit_location_revisions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permit_status_history`
--

DROP TABLE IF EXISTS `permit_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permit_status_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `permit_id` bigint(20) unsigned NOT NULL,
  `status` varchar(32) NOT NULL,
  `remarks` text DEFAULT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `permit_status_history_changed_by_foreign` (`changed_by`),
  KEY `permit_status_history_permit_id_status_index` (`permit_id`,`status`),
  CONSTRAINT `permit_status_history_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `permit_status_history_permit_id_foreign` FOREIGN KEY (`permit_id`) REFERENCES `permits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permit_status_history`
--

LOCK TABLES `permit_status_history` WRITE;
/*!40000 ALTER TABLE `permit_status_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `permit_status_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permit_vehicles`
--

DROP TABLE IF EXISTS `permit_vehicles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permit_vehicles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `permit_id` bigint(20) unsigned NOT NULL,
  `plate_number` varchar(32) NOT NULL,
  `vehicle_type` varchar(64) DEFAULT NULL,
  `vehicle_type_other` varchar(128) DEFAULT NULL,
  `entry_date` date DEFAULT NULL,
  `entry_time` varchar(16) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `permit_vehicles_permit_id_index` (`permit_id`),
  CONSTRAINT `permit_vehicles_permit_id_foreign` FOREIGN KEY (`permit_id`) REFERENCES `permits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permit_vehicles`
--

LOCK TABLES `permit_vehicles` WRITE;
/*!40000 ALTER TABLE `permit_vehicles` DISABLE KEYS */;
/*!40000 ALTER TABLE `permit_vehicles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permits`
--

DROP TABLE IF EXISTS `permits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `permit_no` varchar(64) DEFAULT NULL,
  `type` varchar(32) NOT NULL,
  `company` varchar(32) NOT NULL,
  `department` varchar(128) DEFAULT NULL,
  `unit` varchar(128) DEFAULT NULL,
  `lab_name` varchar(255) DEFAULT NULL,
  `so_no` varchar(128) DEFAULT NULL,
  `po_no` varchar(128) DEFAULT NULL,
  `job_description` text DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `purpose` text DEFAULT NULL,
  `budget_code` varchar(64) DEFAULT NULL,
  `application_date` date DEFAULT NULL,
  `vehicle_entry_date` date DEFAULT NULL,
  `vehicle_entry_time` varchar(16) DEFAULT NULL,
  `vehicle_plate_number` varchar(32) DEFAULT NULL,
  `lifting_machine_permit_validity` date DEFAULT NULL,
  `goods_type` varchar(255) DEFAULT NULL,
  `unloading_location` varchar(255) DEFAULT NULL,
  `unloading_location_markers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`unloading_location_markers`)),
  `goods_exit_date` date DEFAULT NULL,
  `permit_expiry_date` date DEFAULT NULL,
  `origin_location` varchar(255) DEFAULT NULL,
  `asset_number` varchar(64) DEFAULT NULL,
  `supervisor_name` varchar(128) DEFAULT NULL,
  `supervisor_employee_id` varchar(64) DEFAULT NULL,
  `acknowledge_safety_risk` tinyint(1) NOT NULL DEFAULT 0,
  `acknowledge_legal_compliance` tinyint(1) NOT NULL DEFAULT 0,
  `acknowledge_timely_removal` tinyint(1) NOT NULL DEFAULT 0,
  `vocational_certificate_required` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(32) NOT NULL DEFAULT 'DRAFT',
  `remarks` text DEFAULT NULL,
  `qr_code_value` varchar(128) DEFAULT NULL,
  `qr_generated_at` timestamp NULL DEFAULT NULL,
  `goods_arrival_at` timestamp NULL DEFAULT NULL,
  `evidence_received_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permits_permit_no_unique` (`permit_no`),
  UNIQUE KEY `permits_qr_code_value_unique` (`qr_code_value`),
  KEY `permits_updated_by_foreign` (`updated_by`),
  KEY `permits_created_by_status_index` (`created_by`,`status`),
  KEY `permits_vehicle_entry_date_status_index` (`vehicle_entry_date`,`status`),
  KEY `permits_status_index` (`status`),
  CONSTRAINT `permits_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `permits_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permits`
--

LOCK TABLES `permits` WRITE;
/*!40000 ALTER TABLE `permits` DISABLE KEYS */;
/*!40000 ALTER TABLE `permits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pgi_applications`
--

DROP TABLE IF EXISTS `pgi_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pgi_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` bigint(20) unsigned NOT NULL,
  `qualification_type` varchar(255) NOT NULL,
  `university_name` varchar(255) NOT NULL,
  `course_name` varchar(255) NOT NULL,
  `application_type` varchar(255) NOT NULL DEFAULT 'New',
  `status` varchar(255) NOT NULL DEFAULT 'Pending',
  `memo_file_path` varchar(255) DEFAULT NULL,
  `memo_approved_date` date DEFAULT NULL,
  `submit_date` datetime DEFAULT NULL,
  `active_end_date` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pgi_applications_staff_id_foreign` (`staff_id`),
  CONSTRAINT `pgi_applications_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pgi_applications`
--

LOCK TABLES `pgi_applications` WRITE;
/*!40000 ALTER TABLE `pgi_applications` DISABLE KEYS */;
INSERT INTO `pgi_applications` VALUES (1,3,'MSc','UNITEN','Master in Information System','New','Completed',NULL,NULL,'2026-07-26 15:56:48',NULL,0,'2026-07-26 07:56:48','2026-07-26 07:56:48'),(2,3,'MSc','UPSI','Master in Software Testing','New','Waiting HR Manager Approval',NULL,NULL,'2026-07-26 16:29:03',NULL,0,'2026-07-26 08:29:03','2026-07-27 08:32:19'),(3,3,'MSc','UNIKL','Master in Law Enforcements','New','Completed',NULL,NULL,'2026-07-26 17:42:38',NULL,0,'2026-07-26 09:42:38','2026-07-26 09:42:38'),(4,3,'PhD','UPSI','Phd In Administrative','New','Completed',NULL,NULL,'2026-07-26 18:26:11','2024-08-31',0,'2026-07-26 10:26:11','2026-07-27 01:42:07'),(5,3,'PhD','UNITEN','Phd. in Data Science','New','Completed',NULL,NULL,'2026-07-27 09:12:25','2026-10-27',0,'2026-07-27 01:12:25','2026-07-27 02:41:29'),(6,3,'PhD','UNITEN','Phd. in Data Science','Renewal','Completed',NULL,NULL,'2026-05-27 10:12:18','2026-08-15',1,'2026-07-27 02:12:18','2026-07-27 02:41:29');
/*!40000 ALTER TABLE `pgi_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pgi_documents`
--

DROP TABLE IF EXISTS `pgi_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pgi_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pgi_application_id` bigint(20) unsigned NOT NULL,
  `doc_type` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pgi_documents_pgi_application_id_foreign` (`pgi_application_id`),
  CONSTRAINT `pgi_documents_pgi_application_id_foreign` FOREIGN KEY (`pgi_application_id`) REFERENCES `pgi_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pgi_documents`
--

LOCK TABLES `pgi_documents` WRITE;
/*!40000 ALTER TABLE `pgi_documents` DISABLE KEYS */;
INSERT INTO `pgi_documents` VALUES (1,1,'phd_transcript','pgi_documents/1//CRGRxAt2ZisadJw9hM2Y9bNdkj1TjHaOrry2Pfda.pdf','MEETING PMS PROGRESS 20 July 2026.pdf','2026-07-26 07:56:48','2026-07-26 07:56:48'),(2,2,'phd_transcript','pgi_documents/2//JMeXqc7wZGsT56rMd80UnmgW0XHYK9WaN5N69xUa.pdf','MEETING PMS PROGRESS 20 July 2026.pdf','2026-07-26 08:29:03','2026-07-26 08:29:03'),(3,3,'phd_transcript','pgi_documents/3//DQfk6Dg6igRAXzWjBrdRlHnITrYToWpC95nCEtFv.pdf','MEETING PMS PROGRESS 20 July 2026.pdf','2026-07-26 09:42:38','2026-07-26 09:42:38'),(4,4,'master_cert','pgi_documents/4//0UUJAP0kB4PwvBPIzS2sdYUmORyHtqLI9OagZL5b.pdf','MEETING PMS PROGRESS 20 July 2026.pdf','2026-07-26 10:26:11','2026-07-26 10:26:11'),(5,4,'Official Memo','memos/hbJ1LOZ7H3tm09RnZpJS6Ry3zCtyGvrPwRffxyJU.pdf','MEETING PMS PROGRESS 20 July 2026.pdf','2026-07-26 10:43:45','2026-07-26 10:43:45'),(6,5,'master_cert','pgi_documents/5//KGWS97vgqRoAlgQ93MnrAZHbZa2q9E4OXxkvbumO.pdf','Pseudocode for Reporting Calculation.pdf','2026-07-27 01:12:26','2026-07-27 01:12:26'),(7,5,'Official Memo','memos/iQyq5Nv96BqpsYmaCxKubB98ge9HfpI7i6tVEcyc.pdf','Pseudocode for Reporting Calculation.pdf','2026-07-27 01:42:07','2026-07-27 01:42:07'),(8,6,'phd_transcript','pgi_documents/6//1rdm69R3hbfg4ORBVj0yOhT5lCGM2q0mKuLirpUm.pdf','Pseudocode for Reporting Calculation.pdf','2026-07-27 02:12:18','2026-07-27 02:12:18');
/*!40000 ALTER TABLE `pgi_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pgi_monthly_amount`
--

DROP TABLE IF EXISTS `pgi_monthly_amount`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pgi_monthly_amount` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned NOT NULL,
  `month` tinyint(3) unsigned NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pgi_monthly_amount_staff_id_month_year_unique` (`staff_id`,`month`,`year`),
  KEY `pgi_monthly_amount_application_id_foreign` (`application_id`),
  CONSTRAINT `pgi_monthly_amount_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `pgi_applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pgi_monthly_amount_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pgi_monthly_amount`
--

LOCK TABLES `pgi_monthly_amount` WRITE;
/*!40000 ALTER TABLE `pgi_monthly_amount` DISABLE KEYS */;
/*!40000 ALTER TABLE `pgi_monthly_amount` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pgi_projects`
--

DROP TABLE IF EXISTS `pgi_projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pgi_projects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pgi_application_id` bigint(20) unsigned NOT NULL,
  `project_name` varchar(255) NOT NULL,
  `contract_no` varchar(255) DEFAULT NULL,
  `project_leader` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL,
  `project_start_date` date NOT NULL,
  `project_end_date` date NOT NULL,
  `approved_start_date` date DEFAULT NULL,
  `approved_end_date` date DEFAULT NULL,
  `eot_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pgi_projects_pgi_application_id_foreign` (`pgi_application_id`),
  CONSTRAINT `pgi_projects_pgi_application_id_foreign` FOREIGN KEY (`pgi_application_id`) REFERENCES `pgi_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pgi_projects`
--

LOCK TABLES `pgi_projects` WRITE;
/*!40000 ALTER TABLE `pgi_projects` DISABLE KEYS */;
INSERT INTO `pgi_projects` VALUES (1,1,'Smart Grid Integration with Renewable Energy Sources','TNB-RES-2022-002','Prof. Siti Nurbaya','Project Manager','2022-03-01','2025-02-28',NULL,NULL,NULL,'2026-07-26 07:56:48','2026-07-26 07:56:48'),(2,2,'IoT-Based Energy Monitoring and Management System','TNB-RES-2024-002','Dr. Hazwan Ismail','Project Director','2024-03-01','2026-02-28',NULL,NULL,NULL,'2026-07-26 08:29:03','2026-07-26 08:29:03'),(3,3,'Photovoltaic System Performance in Tropical Climate','TNB-RES-2024-003','Dr. Shamsul Anuar','Project Manager','2024-06-01','2027-05-31',NULL,NULL,NULL,'2026-07-26 09:42:38','2026-07-26 09:42:38'),(4,4,'Energy Efficiency in Industrial Manufacturing Plants','TNB-RES-2022-003','Dr. Mohd Hafizi','Project Director','2022-06-01','2024-05-31',NULL,NULL,NULL,'2026-07-26 10:26:11','2026-07-26 10:26:11'),(5,5,'Photovoltaic System Performance in Tropical Climate','TNB-RES-2024-003','Dr. Shamsul Anuar','Project Director','2024-06-01','2027-05-31',NULL,NULL,NULL,'2026-07-27 01:12:25','2026-07-27 01:12:25'),(6,6,'Energy Efficiency in Industrial Manufacturing Plants','TNB-RES-2022-003','Dr. Mohd Hafizi','Project Manager','2022-06-01','2024-05-31',NULL,NULL,NULL,'2026-07-27 02:12:18','2026-07-27 02:12:18');
/*!40000 ALTER TABLE `pgi_projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `projects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_name` varchar(255) NOT NULL,
  `contract_no` varchar(255) DEFAULT NULL,
  `project_leader` varchar(255) NOT NULL,
  `project_start_date` date NOT NULL,
  `project_end_date` date NOT NULL,
  `eot_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES (1,'Solar Energy Optimization for Urban Grid Systems','TNB-RES-2022-001','Dr. Ahmad Fadzil','2022-01-01','2024-12-31',NULL,'2026-07-26 07:50:34','2026-07-26 07:50:34'),(2,'Smart Grid Integration with Renewable Energy Sources','TNB-RES-2022-002','Prof. Siti Nurbaya','2022-03-01','2025-02-28',NULL,'2026-07-26 07:50:34','2026-07-26 07:50:34'),(3,'Energy Efficiency in Industrial Manufacturing Plants','TNB-RES-2022-003','Dr. Mohd Hafizi','2022-06-01','2024-05-31',NULL,'2026-07-26 07:50:34','2026-07-26 07:50:34'),(4,'Hydrogen Fuel Cell Technology for Sustainable Transport','TNB-RES-2023-001','Dr. Nurul Izzah','2023-01-01','2025-12-31',NULL,'2026-07-26 07:50:34','2026-07-26 07:50:34'),(5,'Wind Energy Potential Assessment for Peninsular Malaysia','TNB-RES-2023-002','Prof. Zainudin Nordin','2023-03-01','2026-02-28',NULL,'2026-07-26 07:50:34','2026-07-26 07:50:34'),(6,'Carbon Capture and Storage Technology Research','TNB-RES-2023-003','Dr. Farah Wahida','2023-06-01','2025-05-31',NULL,'2026-07-26 07:50:34','2026-07-26 07:50:34'),(7,'Advanced Battery Storage Systems for Grid Stability','TNB-RES-2023-004','Dr. Rashid Harun','2023-09-01','2026-08-31',NULL,'2026-07-26 07:50:34','2026-07-26 07:50:34'),(8,'Biomass Energy Conversion from Agricultural Waste','TNB-RES-2024-001','Prof. Azizah Sulaiman','2024-01-01','2026-12-31',NULL,'2026-07-26 07:50:34','2026-07-26 07:50:34'),(9,'IoT-Based Energy Monitoring and Management System','TNB-RES-2024-002','Dr. Hazwan Ismail','2024-03-01','2026-02-28',NULL,'2026-07-26 07:50:34','2026-07-26 07:50:34'),(10,'Photovoltaic System Performance in Tropical Climate','TNB-RES-2024-003','Dr. Shamsul Anuar','2024-06-01','2027-05-31',NULL,'2026-07-26 07:50:34','2026-07-26 07:50:34');
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reference_data`
--

DROP TABLE IF EXISTS `reference_data`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reference_data` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category` varchar(64) NOT NULL,
  `code` varchar(64) NOT NULL,
  `label` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference_data_category_code_unique` (`category`,`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reference_data`
--

LOCK TABLES `reference_data` WRITE;
/*!40000 ALTER TABLE `reference_data` DISABLE KEYS */;
INSERT INTO `reference_data` VALUES (1,'permit_type','PERMIT_PROJECTSERVICE','Muatan Projek/Servis',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(2,'permit_type','PERMIT_MUATAN','Jentera',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(3,'permit_type','PERMIT_MASUK','Muatan Masuk',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(4,'permit_type','PERMIT_KELUAR','Muatan Keluar',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(5,'permit_type','PERMIT_KELUARMASUK','Muatan Keluar dan Masuk (Asset TNBR)',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(6,'vehicle_type','LORRY','Lorry',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(7,'vehicle_type','BACKHOE','Backhoe',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(8,'vehicle_type','RORO','Roro',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(9,'vehicle_type','OTHER','Other',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(10,'attachment_type','PO_SO','PO/SO Document',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(11,'attachment_type','DRIVER_LICENSE','Driver License',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(12,'attachment_type','PMA_CERTIFICATE','PMA Certificate',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(13,'attachment_type','VOCATIONAL_CERTIFICATE','Vocational Certificate',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(14,'attachment_type','ARRIVAL_DOCUMENT','Arrival Document',1,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(15,'attachment_type','RELEASE_DOCUMENT','Release Document',1,'2026-07-26 07:47:22','2026-07-26 07:47:22');
/*!40000 ALTER TABLE `reference_data` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_has_permissions`
--

DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_has_permissions`
--

LOCK TABLES `role_has_permissions` WRITE;
/*!40000 ALTER TABLE `role_has_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `role_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'super_admin','web','2026-07-26 07:47:22','2026-07-26 07:47:22'),(2,'researcher','web','2026-07-26 07:47:22','2026-07-26 07:47:22'),(3,'hou','web','2026-07-26 07:47:23','2026-07-26 07:47:23'),(4,'hod','web','2026-07-26 07:47:23','2026-07-26 07:47:23'),(5,'hr_manager','web','2026-07-26 07:47:24','2026-07-26 07:47:24'),(6,'hr_executive','web','2026-07-26 07:47:24','2026-07-26 07:47:24'),(7,'managing_director','web','2026-07-26 07:47:25','2026-07-26 07:47:25'),(8,'hr-executive','web','2026-07-26 07:47:25','2026-07-26 07:47:25'),(9,'hr-manager','web','2026-07-26 07:47:25','2026-07-26 07:47:25'),(10,'md','web','2026-07-26 07:47:25','2026-07-26 07:47:25');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('NZ0ISegLwvtZWJHn2vSGh6HDuPUJJ7ON4RvWbunb',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoid3JYQ1hJU2I0NXZ4WVM2ZzhXeGtPSGxsUWZZTlJZV0J4YmdoVHk3SCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1785242624),('PQAKZ2fAUr31YwuSPCJDl7JOfFiw3I8ZYNSuvxvF',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiTHU4aWxLYllhNDB2QUtKS29GTlBtekdlVDViTVNRTHQ2QjU4bGFMcyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1785242628),('YjkdIFBM51OtvpbaT4RDexjrscR0aNoHAIGMDB21',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.130.0 Chrome/148.0.7778.280 Electron/42.6.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiQ2RaQVliVlE1MHppbWdjTDV0eXhRY2RSbXp3RnRhUXp5ejZUcGdXUyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1785242586);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff`
--

DROP TABLE IF EXISTS `staff`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_no` varchar(64) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `professional_title` varchar(255) DEFAULT NULL,
  `im_id` bigint(20) unsigned DEFAULT NULL,
  `hou_id` bigint(20) unsigned DEFAULT NULL,
  `hod_id` bigint(20) unsigned DEFAULT NULL,
  `grade` varchar(64) DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_staff_no_unique` (`staff_no`),
  KEY `staff_name_index` (`name`),
  KEY `staff_email_index` (`email`),
  KEY `staff_im_id_foreign` (`im_id`),
  KEY `staff_hou_id_foreign` (`hou_id`),
  KEY `staff_hod_id_foreign` (`hod_id`),
  KEY `staff_department_id_foreign` (`department_id`),
  CONSTRAINT `staff_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_hod_id_foreign` FOREIGN KEY (`hod_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_hou_id_foreign` FOREIGN KEY (`hou_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_im_id_foreign` FOREIGN KEY (`im_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff`
--

LOCK TABLES `staff` WRITE;
/*!40000 ALTER TABLE `staff` DISABLE KEYS */;
INSERT INTO `staff` VALUES (1,NULL,'Dr. HOD','hod@example.com',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-26 07:47:25','2026-07-26 07:47:25',NULL),(2,NULL,'Mr. HOU','hou@example.com',NULL,NULL,1,NULL,1,NULL,NULL,NULL,'2026-07-26 07:47:25','2026-07-26 07:47:25',NULL),(3,NULL,'John Researcher','researcher@example.com',NULL,NULL,2,2,1,NULL,NULL,NULL,'2026-07-26 07:47:26','2026-07-26 07:47:26',NULL),(4,'EMP-3865','Annamarie Buckridge Jr.','cornell.hickle@example.com','Prof','Ir',1,NULL,1,'M1','Executive','Active','2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(5,'EMP-4108','Prof. Jadyn Monahan II','odie45@example.org','Mr.','Ir',4,4,1,'M1','Non-Executive','Active','2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(6,'EMP-8218','Cristian Walter','greta.kunde@example.net','Mr.','',4,4,1,'M1','Non-Executive','Active','2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(7,'EMP-4833','Sonia Williamson','emohr@example.org','Mr.','Ts',4,4,1,'M2','Non-Executive','Active','2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(8,'EMP-5601','Elvie Heathcote','alysson.predovic@example.net','Dr.','',4,4,1,'M1','Non-Executive','Active','2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(9,'EMP-8164','Neha Kshlerin','vmurphy@example.net','Prof','Ts',4,4,1,'M2','Executive','Active','2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(10,NULL,'Prof. Second HOD','hod2@example.com',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(11,NULL,'Ms. Second HOU','hou2@example.com',NULL,NULL,10,NULL,10,NULL,NULL,NULL,'2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(12,'EMP-1416','Dr. Mortimer Wisoky I','rolfson.ford@example.org','Ms.','',11,11,10,'E2','Executive','Active','2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(13,'EMP-6843','Devante Reichel III','shanna83@example.org','Ms.','Ir',11,11,10,'E1','Executive','Active','2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(14,'EMP-8253','Heber Ernser','sauer@example.org','Mr.','Ts',11,11,10,'M1','Non-Executive','Active','2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(15,'EMP-2126','Amiya Jones','minnie04@example.net','Prof','',11,11,10,'M1','Executive','Active','2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(16,'EMP-5634','Dr. Dayne Williamson','denesik.emmet@example.net','Mr.','',11,11,10,'E2','Non-Executive','Active','2026-07-26 07:47:28','2026-07-26 07:47:28',NULL),(17,'EMP-HR01','Madam HR Exec','hrexecutive@example.com','Ms.',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-26 07:47:29','2026-07-26 07:47:29',NULL),(18,'EMP-HR02','Sir HR Manager','hrmanager@example.com','Mr.',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-26 07:47:29','2026-07-26 07:47:29',NULL),(19,'EMP-MD01','Dr. Managing Director','md@example.com','Dr.',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-26 07:47:29','2026-07-26 07:47:29',NULL);
/*!40000 ALTER TABLE `staff` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `system_name` varchar(128) NOT NULL DEFAULT 'TransitPass',
  `logo_url` text DEFAULT NULL,
  `logo_width` int(10) unsigned DEFAULT NULL,
  `logo_height` int(10) unsigned DEFAULT NULL,
  `background_image_url` text DEFAULT NULL,
  `favicon_url` text DEFAULT NULL,
  `floorplan_url` text DEFAULT NULL,
  `maintenance_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `maintenance_message` text DEFAULT NULL,
  `notification_email_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `notification_inapp_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `notification_subject_prefix` varchar(128) DEFAULT NULL,
  `notification_cc_emails` text DEFAULT NULL,
  `notification_footer` text DEFAULT NULL,
  `post_im_upload_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `post_im_upload_roles` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`post_im_upload_roles`)),
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `system_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `system_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES (1,'TransitPass',NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,1,1,NULL,NULL,NULL,1,'[\"requestor\",\"endorser\",\"facility_manager\",\"safety_officer\",\"super_admin\",\"human_resource\"]',NULL,'2026-07-26 07:47:22','2026-07-26 07:47:22');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `avatar` text DEFAULT NULL,
  `staff_no` varchar(64) DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_staff_no_index` (`staff_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Test User','test@example.com',NULL,'$2y$12$CScxpkN7A1k0SgT48D2u3ure1e3SzT/.q1C/QaAGmOgOlj/eoqoDO',NULL,NULL,0,NULL,'2026-07-26 07:47:22','2026-07-26 07:47:22'),(2,'John Researcher','researcher@example.com','2026-07-26 07:47:22','$2y$12$m8fmBcOxo8D5b0Y/Z2JBueybZF1QgV7C1buMEm4k5GYfALuGY1zdC',NULL,'RES001',0,NULL,'2026-07-26 07:47:22','2026-07-26 07:47:26'),(3,'Mr. HOU','hou@example.com','2026-07-26 07:47:23','$2y$12$qhy6vn/sH1C1G6sEQr34seMxgF0wNkAL.jDDiC96Qp4myt8MtChTW',NULL,'HOU001',0,NULL,'2026-07-26 07:47:23','2026-07-26 07:47:25'),(4,'Dr. HOD','hod@example.com','2026-07-26 07:47:23','$2y$12$u6BIkpiXC4vPKBSNKskr6O0s8WaZvJMzIJhs/zeSVDTfcMORBPSRS',NULL,'HOD001',0,NULL,'2026-07-26 07:47:23','2026-07-26 07:47:25'),(5,'Sir HR Manager','hrmanager@example.com','2026-07-26 07:47:24','$2y$12$MEQvGLi1sz8NxcN6qJEk2.75ZLLs45UCUhOl0jnrN8gwM.wG/lCSG',NULL,'HRM001',0,NULL,'2026-07-26 07:47:24','2026-07-26 07:47:29'),(6,'Madam HR Exec','hrexecutive@example.com','2026-07-26 07:47:24','$2y$12$Eou9yc8WE7zm.sMC0hWIvet2SFO0eI9L/0EwWwtSFcbsNJVRZRv9K',NULL,'HRE001',0,NULL,'2026-07-26 07:47:24','2026-07-26 07:47:29'),(7,'Dr. Managing Director','md@example.com','2026-07-26 07:47:25','$2y$12$8bt.3bmn6POffmDGfXXv4eaMcamLEj/vK./vZTID1uFR.CxsOWk8C',NULL,'MD001',0,NULL,'2026-07-26 07:47:25','2026-07-26 07:47:29'),(8,'Transit Super Admin','admin@example.com','2026-07-26 07:47:25','$2y$12$nG8evx37G4RoqYJQmeUHweCD9cvIVYgE.YZAroAEib/ttV.dXi0zW',NULL,'ADM001',0,NULL,'2026-07-26 07:47:25','2026-07-26 07:47:25'),(9,'Annamarie Buckridge Jr.','cornell.hickle@example.com','2026-07-26 07:47:27','$2y$12$ZFpfhElaUEVXejsnMJ5LNe/.ZYkIG0/4SZU./fuSrb4RjexWl9g7K',NULL,NULL,1,'T96lkEAA4w','2026-07-26 07:47:28','2026-07-26 07:47:28'),(10,'Prof. Jadyn Monahan II','odie45@example.org','2026-07-26 07:47:28','$2y$12$ZFpfhElaUEVXejsnMJ5LNe/.ZYkIG0/4SZU./fuSrb4RjexWl9g7K',NULL,NULL,1,'Xbwy281ddX','2026-07-26 07:47:28','2026-07-26 07:47:28'),(11,'Cristian Walter','greta.kunde@example.net','2026-07-26 07:47:28','$2y$12$ZFpfhElaUEVXejsnMJ5LNe/.ZYkIG0/4SZU./fuSrb4RjexWl9g7K',NULL,NULL,1,'QajWz9g6vy','2026-07-26 07:47:28','2026-07-26 07:47:28'),(12,'Sonia Williamson','emohr@example.org','2026-07-26 07:47:28','$2y$12$ZFpfhElaUEVXejsnMJ5LNe/.ZYkIG0/4SZU./fuSrb4RjexWl9g7K',NULL,NULL,1,'vOYTaUeiaM','2026-07-26 07:47:28','2026-07-26 07:47:28'),(13,'Elvie Heathcote','alysson.predovic@example.net','2026-07-26 07:47:28','$2y$12$ZFpfhElaUEVXejsnMJ5LNe/.ZYkIG0/4SZU./fuSrb4RjexWl9g7K',NULL,NULL,1,'KNYnkM29pO','2026-07-26 07:47:28','2026-07-26 07:47:28'),(14,'Neha Kshlerin','vmurphy@example.net','2026-07-26 07:47:28','$2y$12$ZFpfhElaUEVXejsnMJ5LNe/.ZYkIG0/4SZU./fuSrb4RjexWl9g7K',NULL,NULL,1,'nN9h9agMgp','2026-07-26 07:47:28','2026-07-26 07:47:28'),(15,'Prof. Second HOD','hod2@example.com',NULL,'$2y$12$c2PoyhzCkVRhgvwFTJ6VVejwLlAusxVSi3PaPKrbblZ/H/rRGT5XW',NULL,NULL,1,NULL,'2026-07-26 07:47:28','2026-07-26 07:47:28'),(16,'Ms. Second HOU','hou2@example.com',NULL,'$2y$12$DChwGyF8pnU/bX90jOxEQuvfusZYJof/.0eGm1e4mk0q5.vFKTg/a',NULL,NULL,1,NULL,'2026-07-26 07:47:28','2026-07-26 07:47:28'),(17,'Dr. Mortimer Wisoky I','rolfson.ford@example.org','2026-07-26 07:47:28','$2y$12$ZFpfhElaUEVXejsnMJ5LNe/.ZYkIG0/4SZU./fuSrb4RjexWl9g7K',NULL,NULL,1,'9fSl1TDqxk','2026-07-26 07:47:28','2026-07-26 07:47:28'),(18,'Devante Reichel III','shanna83@example.org','2026-07-26 07:47:28','$2y$12$ZFpfhElaUEVXejsnMJ5LNe/.ZYkIG0/4SZU./fuSrb4RjexWl9g7K',NULL,NULL,1,'qUGS7wAGBD','2026-07-26 07:47:28','2026-07-26 07:47:28'),(19,'Heber Ernser','sauer@example.org','2026-07-26 07:47:28','$2y$12$ZFpfhElaUEVXejsnMJ5LNe/.ZYkIG0/4SZU./fuSrb4RjexWl9g7K',NULL,NULL,1,'mndgpxZdF3','2026-07-26 07:47:28','2026-07-26 07:47:28'),(20,'Amiya Jones','minnie04@example.net','2026-07-26 07:47:28','$2y$12$ZFpfhElaUEVXejsnMJ5LNe/.ZYkIG0/4SZU./fuSrb4RjexWl9g7K',NULL,NULL,1,'263nCujoTx','2026-07-26 07:47:28','2026-07-26 07:47:28'),(21,'Dr. Dayne Williamson','denesik.emmet@example.net','2026-07-26 07:47:28','$2y$12$ZFpfhElaUEVXejsnMJ5LNe/.ZYkIG0/4SZU./fuSrb4RjexWl9g7K',NULL,NULL,1,'4CF84GBJC2','2026-07-26 07:47:28','2026-07-26 07:47:28');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'pgi'
--

--
-- Dumping routines for database 'pgi'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-02 16:46:55
