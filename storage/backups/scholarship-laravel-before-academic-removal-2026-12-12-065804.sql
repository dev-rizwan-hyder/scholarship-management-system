-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Linux (x86_64)
--
-- Host: localhost    Database: scholarship-laravel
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
-- Table structure for table `academic_sessions`
--

DROP TABLE IF EXISTS `academic_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `academic_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `university_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `academic_year` varchar(50) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `application_open_date` date DEFAULT NULL,
  `application_close_date` date DEFAULT NULL,
  `application_status` enum('open','closed') NOT NULL DEFAULT 'closed',
  `session_status` enum('draft','upcoming','active','completed','archived') NOT NULL DEFAULT 'upcoming',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `academic_sessions_university_id_index` (`university_id`),
  KEY `academic_sessions_session_status_index` (`session_status`),
  KEY `academic_sessions_application_status_index` (`application_status`),
  CONSTRAINT `academic_sessions_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `academic_sessions`
--

LOCK TABLES `academic_sessions` WRITE;
/*!40000 ALTER TABLE `academic_sessions` DISABLE KEYS */;
INSERT INTO `academic_sessions` VALUES (1,1,'Fall 2026','2026-27','2026-09-01','2026-12-20',NULL,NULL,'open','active','2026-12-11 13:43:20','2026-12-11 13:43:20'),(2,2,'Fall 2026','2026-27','2026-09-01','2026-12-20',NULL,NULL,'open','active','2026-12-11 13:43:21','2026-12-11 13:43:21');
/*!40000 ALTER TABLE `academic_sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `applications`
--

DROP TABLE IF EXISTS `applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) DEFAULT NULL,
  `scholarship_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Withdrawn') DEFAULT 'Pending',
  `rejection_reason` varchar(500) DEFAULT NULL,
  `payslip` varchar(255) DEFAULT NULL,
  `marksheet` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_id` (`student_id`,`scholarship_id`),
  KEY `applications_scholarship_id_index` (`scholarship_id`),
  CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `applications`
--

LOCK TABLES `applications` WRITE;
/*!40000 ALTER TABLE `applications` DISABLE KEYS */;
/*!40000 ALTER TABLE `applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `approved_students`
--

DROP TABLE IF EXISTS `approved_students`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `approved_students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `application_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `scholarship_id` int(11) NOT NULL,
  `approved_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `approved_students_application_id_index` (`application_id`),
  KEY `approved_students_student_id_index` (`student_id`),
  KEY `approved_students_scholarship_id_index` (`scholarship_id`),
  CONSTRAINT `approved_students_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`),
  CONSTRAINT `approved_students_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `approved_students_ibfk_3` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `approved_students`
--

LOCK TABLES `approved_students` WRITE;
/*!40000 ALTER TABLE `approved_students` DISABLE KEYS */;
/*!40000 ALTER TABLE `approved_students` ENABLE KEYS */;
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
INSERT INTO `cache` VALUES ('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba','i:1;',1797040310),('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba:timer','i:1797040310;',1797040310);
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
-- Table structure for table `campuses`
--

DROP TABLE IF EXISTS `campuses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `campuses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `university_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `code` varchar(50) NOT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `contact_number` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campuses_university_id_code_unique` (`university_id`,`code`),
  KEY `campuses_status_index` (`status`),
  CONSTRAINT `campuses_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `campuses`
--

LOCK TABLES `campuses` WRITE;
/*!40000 ALTER TABLE `campuses` DISABLE KEYS */;
INSERT INTO `campuses` VALUES (1,1,'Main Campus','MAIN',NULL,'Lahore',NULL,'active','2026-12-11 13:43:20','2026-12-11 13:43:20'),(2,2,'Main Campus','MAIN',NULL,'Karachi',NULL,'active','2026-12-11 13:43:20','2026-12-11 13:43:20');
/*!40000 ALTER TABLE `campuses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `communication_audits`
--

DROP TABLE IF EXISTS `communication_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `communication_audits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `actor_id` int(11) DEFAULT NULL,
  `recipient_id` int(11) DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `subject_type` varchar(60) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `university_id` int(11) DEFAULT NULL,
  `metadata` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `communication_audits_action_index` (`action`),
  KEY `communication_audits_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `communication_audits_actor_id_index` (`actor_id`),
  KEY `communication_audits_recipient_id_index` (`recipient_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `communication_audits`
--

LOCK TABLES `communication_audits` WRITE;
/*!40000 ALTER TABLE `communication_audits` DISABLE KEYS */;
INSERT INTO `communication_audits` VALUES (1,3,1,'notification_sent','notification',1,NULL,'{\"dedupe_key\":\"message_received:1\",\"notification_type\":\"message_received\"}','2026-12-11 20:08:11'),(2,3,1,'message_sent','message',1,NULL,NULL,'2026-12-11 20:08:11'),(3,1,3,'message_read','message',1,NULL,NULL,'2026-12-11 20:08:52'),(4,1,3,'notification_sent','notification',3,NULL,'{\"dedupe_key\":\"message_received:2\",\"notification_type\":\"message_received\"}','2026-12-11 20:09:02'),(5,1,3,'message_sent','message',2,NULL,NULL,'2026-12-11 20:09:02'),(6,1,1,'notification_read','notification',1,NULL,NULL,'2026-12-11 20:09:22');
/*!40000 ALTER TABLE `communication_audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `degree_programs`
--

DROP TABLE IF EXISTS `degree_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `degree_programs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `university_id` bigint(20) unsigned NOT NULL,
  `faculty_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `code` varchar(50) NOT NULL,
  `degree_level` enum('Associate','Bachelor','Master','MPhil','PhD') NOT NULL,
  `duration` int(10) unsigned DEFAULT NULL,
  `total_semesters` int(10) unsigned DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `degree_programs_university_id_code_unique` (`university_id`,`code`),
  KEY `degree_programs_faculty_id_index` (`faculty_id`),
  KEY `degree_programs_department_id_index` (`department_id`),
  KEY `degree_programs_status_index` (`status`),
  KEY `degree_programs_department_university_fk` (`university_id`,`faculty_id`,`department_id`),
  CONSTRAINT `degree_programs_department_university_fk` FOREIGN KEY (`university_id`, `faculty_id`, `department_id`) REFERENCES `departments` (`university_id`, `faculty_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `degree_programs_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `degree_programs`
--

LOCK TABLES `degree_programs` WRITE;
/*!40000 ALTER TABLE `degree_programs` DISABLE KEYS */;
INSERT INTO `degree_programs` VALUES (1,1,1,1,'BS Computer Science','BSCS','Bachelor',4,8,NULL,'active','2026-12-11 13:43:20','2026-12-11 13:43:20'),(2,2,2,2,'MBBS','MBBS','Bachelor',5,10,NULL,'active','2026-12-11 13:43:20','2026-12-11 13:43:20');
/*!40000 ALTER TABLE `degree_programs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `university_id` bigint(20) unsigned NOT NULL,
  `faculty_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `code` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_university_id_code_unique` (`university_id`,`code`),
  UNIQUE KEY `departments_university_id_faculty_id_id_unique` (`university_id`,`faculty_id`,`id`),
  KEY `departments_faculty_id_index` (`faculty_id`),
  KEY `departments_status_index` (`status`),
  CONSTRAINT `departments_faculty_university_fk` FOREIGN KEY (`university_id`, `faculty_id`) REFERENCES `faculties` (`university_id`, `id`) ON DELETE CASCADE,
  CONSTRAINT `departments_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,1,1,'Department of Computer Science','CS',NULL,'active','2026-12-11 13:43:20','2026-12-11 13:43:20'),(2,2,2,'Department of Medicine','MED',NULL,'active','2026-12-11 13:43:20','2026-12-11 13:43:20');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `document_histories`
--

DROP TABLE IF EXISTS `document_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `document_histories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) NOT NULL,
  `action` varchar(30) NOT NULL,
  `actor_id` int(11) DEFAULT NULL,
  `old_file_path` varchar(255) DEFAULT NULL,
  `new_file_path` varchar(255) DEFAULT NULL,
  `old_doc_type` varchar(50) DEFAULT NULL,
  `new_doc_type` varchar(50) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `document_histories_document_id_index` (`document_id`),
  KEY `document_histories_actor_id_index` (`actor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `document_histories`
--

LOCK TABLES `document_histories` WRITE;
/*!40000 ALTER TABLE `document_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `document_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documents`
--

DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `application_id` int(11) DEFAULT NULL,
  `doc_type` varchar(50) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` varchar(500) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `documents_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documents`
--

LOCK TABLES `documents` WRITE;
/*!40000 ALTER TABLE `documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `faculties`
--

DROP TABLE IF EXISTS `faculties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faculties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `university_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `code` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `faculties_university_id_code_unique` (`university_id`,`code`),
  UNIQUE KEY `faculties_university_id_id_unique` (`university_id`,`id`),
  KEY `faculties_status_index` (`status`),
  CONSTRAINT `faculties_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faculties`
--

LOCK TABLES `faculties` WRITE;
/*!40000 ALTER TABLE `faculties` DISABLE KEYS */;
INSERT INTO `faculties` VALUES (1,1,'Faculty of Computer Science','CS',NULL,'active','2026-12-11 13:43:20','2026-12-11 13:43:20'),(2,2,'Faculty of Medicine','MED',NULL,'active','2026-12-11 13:43:20','2026-12-11 13:43:20');
/*!40000 ALTER TABLE `faculties` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `interview_marks`
--

DROP TABLE IF EXISTS `interview_marks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `interview_marks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) DEFAULT NULL,
  `panel_id` int(11) DEFAULT NULL,
  `marks` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `interview_marks`
--

LOCK TABLES `interview_marks` WRITE;
/*!40000 ALTER TABLE `interview_marks` DISABLE KEYS */;
/*!40000 ALTER TABLE `interview_marks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) DEFAULT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `recipient_id` int(11) DEFAULT NULL,
  `content` text NOT NULL,
  `read_status` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `messages_sender_id_index` (`sender_id`),
  KEY `messages_recipient_id_index` (`recipient_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (1,3,3,1,'Hello Testing message',1,'2026-12-11 20:08:11','2026-12-11 20:08:52'),(2,3,1,3,'okay',0,'2026-12-11 20:09:02','2026-12-11 20:09:02');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026_12_10_000001_create_users_table',1),(2,'2026_12_10_000002_create_scholarships_table',1),(3,'2026_12_10_000003_create_panels_table',1),(4,'2026_12_10_000004_create_applications_table',1),(5,'2026_12_10_000005_create_approved_students_table',1),(6,'2026_12_10_000006_create_documents_table',1),(7,'2026_12_10_000007_create_interview_marks_table',1),(8,'2026_12_10_000008_create_messages_table',1),(9,'2026_12_10_000009_create_student_profiles_table',1),(10,'2026_12_10_000010_create_teacher_panel_table',1),(11,'2026_12_10_000011_create_teacher_student_table',1),(12,'2026_12_10_000012_create_teacher_student_marks_table',1),(13,'2026_12_10_163012_create_sessions_table',2),(14,'2026_12_11_162944_create_personal_access_tokens_table',3),(15,'2026_12_11_164339_create_scholarship_categories_table',4),(16,'2026_12_11_164340_add_phase2_fields_to_scholarships_table',5),(17,'2026_12_11_173130_create_universities_table',6),(18,'2026_12_11_173131_create_campuses_table',6),(19,'2026_12_11_173132_create_faculties_table',6),(20,'2026_12_11_173133_create_departments_table',6),(21,'2026_12_11_173134_create_degree_programs_table',6),(22,'2026_12_11_173135_create_academic_sessions_table',6),(23,'2026_12_11_173136_add_university_role_to_users_table',6),(24,'2026_12_11_173137_add_university_fields_to_student_profiles_table',6),(25,'2026_12_11_173138_add_university_fields_to_scholarships_table',6),(26,'2026_12_11_185637_add_is_active_to_users_table',7),(27,'2026_12_11_185638_add_lifecycle_fields_to_academic_sessions_table',7),(28,'2026_12_11_200846_add_phase4_merit_settings_to_scholarships_table',8),(29,'2026_12_11_200847_add_academic_percentage_to_student_profiles_table',8),(30,'2026_12_11_200847_create_scholarship_merit_lists_table',8),(31,'2026_12_11_200848_create_scholarship_merit_entries_table',8),(32,'2026_12_11_200848_create_scholarship_selection_decisions_table',8),(33,'2026_12_11_200849_create_scholarship_selection_audits_table',8),(34,'2026_12_11_210238_phase41_interview_completeness',9),(35,'2026_12_11_215004_create_cache_table',10),(36,'2026_12_11_220001_create_notifications_table',11),(37,'2026_12_11_220002_add_sender_recipient_to_messages_table',11),(38,'2026_12_11_220003_add_verification_to_documents_table',11),(39,'2026_12_11_220004_create_document_histories_and_communication_audits_tables',11),(40,'2026_12_12_000001_create_password_reset_tokens_table',12),(41,'2026_12_12_000002_add_rejection_reason_and_withdrawn_to_applications_table',12),(42,'2026_12_12_000003_add_panel_date_to_panels_table',12);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `dedupe_key` varchar(191) DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notifications_dedupe_unique` (`notifiable_type`,`notifiable_id`,`dedupe_key`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `notifications_unread_index` (`notifiable_type`,`notifiable_id`,`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('6cd2b662-f612-40bf-abcc-386b9374547a','App\\Notifications\\SystemAlert','App\\Models\\User',3,'{\"title\":\"New message from Admin User\",\"body\":\"You have received a new message.\",\"type\":\"message_received\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/student\\/inbox\\/1\",\"dedupe_key\":\"message_received:2\",\"metadata\":{\"message_id\":2,\"sender_id\":1}}','message_received:2',NULL,'2026-12-11 20:09:02','2026-12-11 20:09:02'),('c840a429-015b-4f28-88ba-664b7da9b594','App\\Notifications\\SystemAlert','App\\Models\\User',1,'{\"title\":\"New message from Student User\",\"body\":\"You have received a new message.\",\"type\":\"message_received\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/admin\\/messages\\/3\",\"dedupe_key\":\"message_received:1\",\"metadata\":{\"message_id\":1,\"sender_id\":3}}','message_received:1','2026-12-11 20:09:22','2026-12-11 20:08:11','2026-12-11 20:09:22');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `panels`
--

DROP TABLE IF EXISTS `panels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `panels` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `panel_name` varchar(50) DEFAULT NULL,
  `panel_date` date DEFAULT NULL,
  `panel_start` time NOT NULL,
  `panel_end` time NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `panels`
--

LOCK TABLES `panels` WRITE;
/*!40000 ALTER TABLE `panels` DISABLE KEYS */;
/*!40000 ALTER TABLE `panels` ENABLE KEYS */;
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
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `scholarship_categories`
--

DROP TABLE IF EXISTS `scholarship_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scholarship_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) DEFAULT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `scholarship_categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarship_categories`
--

LOCK TABLES `scholarship_categories` WRITE;
/*!40000 ALTER TABLE `scholarship_categories` DISABLE KEYS */;
INSERT INTO `scholarship_categories` VALUES (1,'Merit-Based Scholarship','merit-based-scholarship','Awarded for outstanding academic achievement.'),(2,'Need-Based Scholarship','need-based-scholarship','Awarded based on financial need.'),(3,'Undergraduate Scholarship','undergraduate-scholarship','For bachelor degree students.'),(4,'Postgraduate Scholarship','postgraduate-scholarship','For masters and doctoral students.'),(5,'Fully Funded Scholarship','fully-funded-scholarship','Covers full tuition and stipend.'),(6,'Partial Scholarship','partial-scholarship','Covers part of tuition or expenses.'),(7,'Special Quota Scholarship','special-quota-scholarship','Reserved quota categories such as sports or minorities.');
/*!40000 ALTER TABLE `scholarship_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `scholarship_merit_entries`
--

DROP TABLE IF EXISTS `scholarship_merit_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scholarship_merit_entries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `merit_list_id` bigint(20) unsigned NOT NULL,
  `application_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `academic_percentage` decimal(6,2) DEFAULT NULL,
  `interview_percentage` decimal(6,2) DEFAULT NULL,
  `academic_contribution` decimal(6,2) DEFAULT NULL,
  `interview_contribution` decimal(6,2) DEFAULT NULL,
  `final_merit_score` decimal(6,2) DEFAULT NULL,
  `merit_rank` int(10) unsigned DEFAULT NULL,
  `tie_group` varchar(80) DEFAULT NULL,
  `assessment_status` varchar(20) NOT NULL DEFAULT 'incomplete',
  `assessment_details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`assessment_details`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `merit_entry_unique` (`merit_list_id`,`application_id`),
  KEY `scholarship_merit_entries_merit_list_id_merit_rank_index` (`merit_list_id`,`merit_rank`),
  KEY `scholarship_merit_entries_application_id_foreign` (`application_id`),
  KEY `scholarship_merit_entries_student_id_foreign` (`student_id`),
  KEY `scholarship_merit_entries_assessment_status_index` (`assessment_status`),
  CONSTRAINT `scholarship_merit_entries_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scholarship_merit_entries_merit_list_id_foreign` FOREIGN KEY (`merit_list_id`) REFERENCES `scholarship_merit_lists` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scholarship_merit_entries_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarship_merit_entries`
--

LOCK TABLES `scholarship_merit_entries` WRITE;
/*!40000 ALTER TABLE `scholarship_merit_entries` DISABLE KEYS */;
/*!40000 ALTER TABLE `scholarship_merit_entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `scholarship_merit_lists`
--

DROP TABLE IF EXISTS `scholarship_merit_lists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scholarship_merit_lists` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `scholarship_id` int(11) NOT NULL,
  `university_id` bigint(20) unsigned DEFAULT NULL,
  `academic_session_id` bigint(20) unsigned DEFAULT NULL,
  `version` smallint(5) unsigned NOT NULL,
  `academic_weight` tinyint(3) unsigned NOT NULL,
  `interview_weight` tinyint(3) unsigned NOT NULL,
  `scoring_configuration_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`scoring_configuration_snapshot`)),
  `status` varchar(20) NOT NULL DEFAULT 'generated',
  `total_candidates` int(10) unsigned NOT NULL DEFAULT 0,
  `ranked_candidates` int(10) unsigned NOT NULL DEFAULT 0,
  `generated_by` int(11) DEFAULT NULL,
  `generated_at` timestamp NULL DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `published_by` int(11) DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `merit_list_version_unique` (`scholarship_id`,`academic_session_id`,`version`),
  KEY `scholarship_merit_lists_scholarship_id_status_index` (`scholarship_id`,`status`),
  KEY `scholarship_merit_lists_university_id_index` (`university_id`),
  KEY `scholarship_merit_lists_academic_session_id_foreign` (`academic_session_id`),
  KEY `scholarship_merit_lists_generated_by_foreign` (`generated_by`),
  KEY `scholarship_merit_lists_approved_by_foreign` (`approved_by`),
  KEY `scholarship_merit_lists_published_by_foreign` (`published_by`),
  KEY `scholarship_merit_lists_status_index` (`status`),
  CONSTRAINT `scholarship_merit_lists_academic_session_id_foreign` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_merit_lists_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_merit_lists_generated_by_foreign` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_merit_lists_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_merit_lists_scholarship_id_foreign` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scholarship_merit_lists_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarship_merit_lists`
--

LOCK TABLES `scholarship_merit_lists` WRITE;
/*!40000 ALTER TABLE `scholarship_merit_lists` DISABLE KEYS */;
/*!40000 ALTER TABLE `scholarship_merit_lists` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `scholarship_selection_audits`
--

DROP TABLE IF EXISTS `scholarship_selection_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scholarship_selection_audits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `scholarship_id` int(11) DEFAULT NULL,
  `university_id` bigint(20) unsigned DEFAULT NULL,
  `merit_list_id` bigint(20) unsigned DEFAULT NULL,
  `application_id` int(11) DEFAULT NULL,
  `merit_entry_id` bigint(20) unsigned DEFAULT NULL,
  `actor_id` int(11) DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `scholarship_selection_audits_scholarship_id_created_at_index` (`scholarship_id`,`created_at`),
  KEY `scholarship_selection_audits_merit_list_id_created_at_index` (`merit_list_id`,`created_at`),
  KEY `scholarship_selection_audits_university_id_index` (`university_id`),
  KEY `scholarship_selection_audits_application_id_foreign` (`application_id`),
  KEY `scholarship_selection_audits_merit_entry_id_foreign` (`merit_entry_id`),
  KEY `scholarship_selection_audits_actor_id_foreign` (`actor_id`),
  KEY `scholarship_selection_audits_action_index` (`action`),
  CONSTRAINT `scholarship_selection_audits_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_selection_audits_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_selection_audits_merit_entry_id_foreign` FOREIGN KEY (`merit_entry_id`) REFERENCES `scholarship_merit_entries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_selection_audits_merit_list_id_foreign` FOREIGN KEY (`merit_list_id`) REFERENCES `scholarship_merit_lists` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scholarship_selection_audits_scholarship_id_foreign` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scholarship_selection_audits_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarship_selection_audits`
--

LOCK TABLES `scholarship_selection_audits` WRITE;
/*!40000 ALTER TABLE `scholarship_selection_audits` DISABLE KEYS */;
/*!40000 ALTER TABLE `scholarship_selection_audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `scholarship_selection_decisions`
--

DROP TABLE IF EXISTS `scholarship_selection_decisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scholarship_selection_decisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `merit_entry_id` bigint(20) unsigned NOT NULL,
  `application_id` int(11) NOT NULL,
  `scholarship_id` int(11) NOT NULL,
  `university_id` bigint(20) unsigned DEFAULT NULL,
  `decision` varchar(20) NOT NULL,
  `decision_reason` text DEFAULT NULL,
  `decided_by` int(11) DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `committee_approval_status` varchar(20) NOT NULL DEFAULT 'pending',
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `selection_seat_idx` (`scholarship_id`,`decision`,`committee_approval_status`,`is_current`),
  KEY `scholarship_selection_decisions_merit_entry_id_index` (`merit_entry_id`),
  KEY `scholarship_selection_decisions_application_id_foreign` (`application_id`),
  KEY `scholarship_selection_decisions_university_id_foreign` (`university_id`),
  KEY `scholarship_selection_decisions_decided_by_foreign` (`decided_by`),
  KEY `scholarship_selection_decisions_decision_index` (`decision`),
  KEY `scholarship_selection_decisions_committee_approval_status_index` (`committee_approval_status`),
  KEY `scholarship_selection_decisions_is_current_index` (`is_current`),
  CONSTRAINT `scholarship_selection_decisions_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scholarship_selection_decisions_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_selection_decisions_merit_entry_id_foreign` FOREIGN KEY (`merit_entry_id`) REFERENCES `scholarship_merit_entries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scholarship_selection_decisions_scholarship_id_foreign` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scholarship_selection_decisions_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarship_selection_decisions`
--

LOCK TABLES `scholarship_selection_decisions` WRITE;
/*!40000 ALTER TABLE `scholarship_selection_decisions` DISABLE KEYS */;
/*!40000 ALTER TABLE `scholarship_selection_decisions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `scholarships`
--

DROP TABLE IF EXISTS `scholarships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scholarships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scholarship_code` varchar(50) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `university_id` bigint(20) unsigned DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `degree_program_id` bigint(20) unsigned DEFAULT NULL,
  `academic_session_id` bigint(20) unsigned DEFAULT NULL,
  `scholarship_type` varchar(100) DEFAULT NULL,
  `scholarship_amount` decimal(12,2) DEFAULT NULL,
  `funding_type` enum('full','partial') DEFAULT NULL,
  `tuition_coverage` decimal(5,2) DEFAULT NULL,
  `monthly_stipend` decimal(10,2) DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  `available_seats` int(11) DEFAULT NULL,
  `academic_weight` tinyint(3) unsigned NOT NULL DEFAULT 60,
  `interview_weight` tinyint(3) unsigned NOT NULL DEFAULT 40,
  `academic_scoring_method` varchar(30) NOT NULL DEFAULT 'cgpa_linear',
  `cgpa_scale_max` decimal(4,2) NOT NULL DEFAULT 4.00,
  `interview_max_per_question` smallint(5) unsigned NOT NULL DEFAULT 100,
  `tie_breaking_method` varchar(40) NOT NULL DEFAULT 'academic_then_interview',
  `min_cgpa` decimal(3,2) DEFAULT NULL,
  `max_income` int(11) DEFAULT NULL,
  `min_semester` int(11) DEFAULT NULL,
  `max_age` int(11) DEFAULT NULL,
  `application_opening_date` date DEFAULT NULL,
  `application_closing_date` date DEFAULT NULL,
  `status` enum('draft','published','unpublished','archived') NOT NULL DEFAULT 'draft',
  `required_documents` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`required_documents`)),
  `eligibility_strict` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `scholarships_category_id_index` (`category_id`),
  KEY `scholarships_status_index` (`status`),
  KEY `scholarships_funding_type_index` (`funding_type`),
  KEY `scholarships_application_closing_date_index` (`application_closing_date`),
  KEY `scholarships_university_id_index` (`university_id`),
  KEY `scholarships_department_id_index` (`department_id`),
  KEY `scholarships_degree_program_id_index` (`degree_program_id`),
  KEY `scholarships_academic_session_id_index` (`academic_session_id`),
  CONSTRAINT `scholarships_category_fk` FOREIGN KEY (`category_id`) REFERENCES `scholarship_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarships_department_fk` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarships_program_fk` FOREIGN KEY (`degree_program_id`) REFERENCES `degree_programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarships_session_fk` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarships_university_fk` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarships`
--

LOCK TABLES `scholarships` WRITE;
/*!40000 ALTER TABLE `scholarships` DISABLE KEYS */;
INSERT INTO `scholarships` VALUES (1,'SEEF','SEEF Scholarship','Sindh Endowment Education Fund scholarship for needy and meritorious students.',2,NULL,NULL,NULL,NULL,NULL,50000.00,'partial',50.00,NULL,48,100,60,40,'cgpa_linear',4.00,100,'academic_then_interview',2.80,1400000,3,24,NULL,NULL,'published','[\"payslip\",\"marksheet\"]',1),(2,'NBS','Need Based Scholarship','Financial assistance for students from low-income families.',2,NULL,NULL,NULL,NULL,NULL,40000.00,'partial',40.00,NULL,48,150,60,40,'cgpa_linear',4.00,100,'academic_then_interview',2.40,800000,3,23,NULL,NULL,'published','[\"payslip\",\"marksheet\"]',1),(3,'ZKT','Zakat Scholarship','Zakat-funded assistance for deserving students.',2,NULL,NULL,NULL,NULL,NULL,30000.00,'partial',30.00,NULL,48,200,60,40,'cgpa_linear',4.00,100,'academic_then_interview',2.40,800000,2,24,NULL,NULL,'published','[\"payslip\",\"marksheet\"]',1),(4,'MERIT','Merit Scholarship','Awarded to students with outstanding academic records.',1,NULL,NULL,NULL,NULL,NULL,100000.00,'full',100.00,5000.00,48,50,60,40,'cgpa_linear',4.00,100,'academic_then_interview',3.50,2000000,1,25,NULL,NULL,'published','[\"marksheet\"]',1),(5,'SPS','Sports Scholarship','Special quota scholarship for outstanding athletes.',7,NULL,NULL,NULL,NULL,NULL,35000.00,'partial',35.00,NULL,48,25,60,40,'cgpa_linear',4.00,100,'academic_then_interview',2.50,1500000,1,26,NULL,NULL,'published','[\"marksheet\"]',1);
/*!40000 ALTER TABLE `scholarships` ENABLE KEYS */;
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
INSERT INTO `sessions` VALUES ('4ry2RadHrwEmXxp87QnQCYm5rDiB6VddXmcGuExP',NULL,'127.0.0.1','curl/8.18.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoicjQ0Y1drc2hEWWNveURIcER2cE5HZXdNYVFQazhpQmdxS3Jac0ZRVyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAxMS9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1797038477),('5MUkMDVNnDjhWBMmI7laTKR9WY9T2NlH9QEt7txs',NULL,'127.0.0.1','curl/8.18.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiRWhmVTFnOW5qVlJlTDAyYllSd2RSdERORmVUTThmZlRLQk5YMG5OQSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9zaWdudXAiO3M6NToicm91dGUiO3M6Njoic2lnbnVwIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797039444),('BnkTgdisSDJH85skCLQxzgGRbM22NPg7knAX2mmc',3,'127.0.0.1','curl/8.18.0','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiYUZsVmZEcjB2NUxJMVJ4V083NzUxbFo3VTZPV25pZHlFemxxVHlkSyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly8xMjcuMC4wLjE6ODEyMy9zdHVkZW50L21lcml0LWxpc3QiO3M6NToicm91dGUiO3M6MTk6InN0dWRlbnQubWVyaXQuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiJhNWFiODY2YjUxNGVmMTg3M2E4NzEzNmJlOGRiZTJkZDlhNzU5YWRjOGJhNDNlMzU2MjEzN2QwNWEwOTdkMThkIjt9',1797033565),('bxuCBEKik0BHCNBpMXjDkk53Vq242dgfmneeI8X5',NULL,'127.0.0.1','curl/8.18.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiOXJDMUt2T1JMWHVGV1pESWNLMnlrS1JwWjBLM0Riekh3b2hIZUtiaiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAxMSI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797038476),('chj033TK5XSJ0Olr4Zf9bK83bAIAX1AepFnsWJ9S',NULL,'127.0.0.1','curl/8.18.0','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiT3gwUkhvdzVzVUdwSmRwR3NmWFZNbXNlSG1oMnRrQ3k4aDZ3VVZQWiI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czozOToiaHR0cDovLzEyNy4wLjAuMTo4MDExL3N0dWRlbnQvZGFzaGJvYXJkIjt9czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzk6Imh0dHA6Ly8xMjcuMC4wLjE6ODAxMS9zdHVkZW50L2Rhc2hib2FyZCI7czo1OiJyb3V0ZSI7czoxNzoic3R1ZGVudC5kYXNoYm9hcmQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797038477),('cia2eR5ZOGQzDSJyxYB9tfqiv3aJJWAaV1Vvbw7o',NULL,'127.0.0.1','curl/8.18.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoic3lMZ2EyNnZuNm9iUW1BMU4xMjBMbmpMbGtmdFYwMnhnMkR4am1sciI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797039444),('csYX5NWp1udgDSGkIsn0HQUb9eTehO6AvlfmLh1j',10,'127.0.0.1','curl/8.18.0','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiemdVam1LZFR2M2hYMFJhV21vdEJtWXRwT0lRR0Z0WEpPWDI4RmNBTCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDc6Imh0dHA6Ly8xMjcuMC4wLjE6ODEyMy91bml2ZXJzaXR5LWFkbWluL21lc3NhZ2VzIjtzOjU6InJvdXRlIjtzOjMxOiJ1bml2ZXJzaXR5X2FkbWluLm1lc3NhZ2VzLmluZGV4Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTA7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImQwMGFhNmVlN2I2MzZlNjlkYzJmYzUwYjcyMmJmMDk0MTdjN2VhMmQzNzcxODc2MTYzN2JkNGVlNDA5NWY5MTgiO30=',1797033462),('EalPPYo1B49JthbtDHqiix2QhQDhBN0rWiZk78Kl',NULL,'127.0.0.1','curl/8.18.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiTUUycnBBd2JlUTZNNkFFMFdBZEpvRkZMS2VvdHRrdjF3czhFMTBjWSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzQ6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9zY2hvbGFyc2hpcHMiO3M6NToicm91dGUiO3M6MTg6InNjaG9sYXJzaGlwcy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1797039443),('esT0EU0lP2I7cuaK4RF3UTXDcwKXjH9CCKUN7Rok',1,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiV2xBcExMWUtJcjVrVmlkSGR5Zm5PNjRsVXFkcGlqU1BpNThPYlJtNSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9kYXNoYm9hcmQiO3M6NToicm91dGUiO3M6MTU6ImFkbWluLmRhc2hib2FyZCI7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6Ijk4YjU2OTFkNWI1NDg1Y2U3OTY1MTQ5NGRmNTI5MzRkZWI2ZGQyY2M3MDcyMTc2OGU5YTM0ZjIxZDRiZWVhNjQiO30=',1797040306),('fDZOmiMBvq1Sulr9llSRO16FNvVHCRTnAJBEeixZ',NULL,'127.0.0.1','curl/8.18.0','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiTVZJdWtjVEVXTHRQdnJEQkcyY3hOZTNydHFMbFhXd0RmekxEWEZTdiI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czoyOToiaHR0cDovLzEyNy4wLjAuMTo4MDExL3Byb2ZpbGUiO31zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czoyOToiaHR0cDovLzEyNy4wLjAuMTo4MDExL3Byb2ZpbGUiO3M6NToicm91dGUiO3M6MTM6InByb2ZpbGUuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797038479),('G8dmIRji6nhUyCcN1mbZKCprDa5UwRXlh2NbH22o',NULL,'127.0.0.1','curl/8.18.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoicEZhd0RFSTBWME4wRDdqZEFkejFGZUJ3OE5aa0Z3V0VHM0ZpemhmWSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797039443),('gFLdEyQhFUaVswvo0WjWV5efqWzGwKJVmYVlAWpJ',NULL,'127.0.0.1','curl/8.18.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiVkVpNmN6NkZxdmxVOWFZeHgzQ1lObEkyVkNoNW5KazZQSFFKQXpOSSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjE6ODEyNC9mb3Jnb3QtcGFzc3dvcmQiO3M6NToicm91dGUiO3M6MTY6InBhc3N3b3JkLnJlcXVlc3QiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797036802),('HhBJ5rHeCX9f0M2IORu4FKfDnpYiZ5ZFg7CurvOx',NULL,'127.0.0.1','curl/8.18.0','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiUEhmeFlFVHVaNGNmZUJuVUV1bFJaZlQxNGlKYzFtN2NuWnRQaDBQSiI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czozNzoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2FkbWluL2Rhc2hib2FyZCI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjM3OiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvYWRtaW4vZGFzaGJvYXJkIjtzOjU6InJvdXRlIjtzOjE1OiJhZG1pbi5kYXNoYm9hcmQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797039444),('IDkuo5bEsnHwSSzeVzd4lMOUUDCSURo6qKfPqLas',NULL,'127.0.0.1','curl/8.18.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiTFNnbnZGUm90MmQ0eVVZUjZCOXRMMnRGNVFnTVFBR0ZQODJ0clE0UiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9mb3Jnb3QtcGFzc3dvcmQiO3M6NToicm91dGUiO3M6MTY6InBhc3N3b3JkLnJlcXVlc3QiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797039444),('iJmmakmZTGNxdPdthPciuvFaJ2m2fjaYOiDklMMF',NULL,'127.0.0.1','curl/8.18.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiUmF2VnpVWVZVTTNjNDdKN051TGc0cUpmRU96eVZiYkJvZ0xzUlJobSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797039443),('jPD72QYgVHjNuv6LKgPVIxIoA84fwInny18kj36j',NULL,'127.0.0.1','curl/8.18.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiWXNQYjlXQkhWaE1TOWYyOWtHbE1FYlkxZ01yeVp0clh5MlhuRXJZMSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1797039443),('nLSPuXjSqw2J2mYDSf23OicBuB5VI2d467XXRErN',1,'127.0.0.1','curl/8.18.0','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiMFd5QU5QUFhKSWhJbWF4N0E0eVNzbEIxdWFjQ2gwOUVSS1Z4cldQSiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDY6Imh0dHA6Ly8xMjcuMC4wLjE6ODEyNC9yZXBvcnRzL2FwcGxpY2F0aW9ucy5jc3YiO3M6NToicm91dGUiO3M6Mjc6InJlcG9ydHMuYXBwbGljYXRpb25zLmV4cG9ydCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6Ijk4YjU2OTFkNWI1NDg1Y2U3OTY1MTQ5NGRmNTI5MzRkZWI2ZGQyY2M3MDcyMTc2OGU5YTM0ZjIxZDRiZWVhNjQiO30=',1797036804),('qTi9WQAFk6HLQuEstd7Mz6sq5Jr5WmYNO019PMSs',NULL,'127.0.0.1','curl/8.18.0','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiVE00eHVCbG1waE45MmlVR3o4NUJQeFBjcmVHOXVJQWN0R3ZqTXhlNyI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czozOToiaHR0cDovLzEyNy4wLjAuMTo4MDExL3RlYWNoZXIvZGFzaGJvYXJkIjt9czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzk6Imh0dHA6Ly8xMjcuMC4wLjE6ODAxMS90ZWFjaGVyL2Rhc2hib2FyZCI7czo1OiJyb3V0ZSI7czoxNzoidGVhY2hlci5kYXNoYm9hcmQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797038478),('SuGuBFNZHQO6DdRw0fiCUZdMjyOM7oAittSZML4d',1,'127.0.0.1','curl/8.18.0','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiNzZ6cWhBalNtSUlaSWtNMU1jd3VqeGNUSm9oYXd2M0FBMnBKWmNDOSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly8xMjcuMC4wLjE6ODEyMy9hZG1pbi9hcHBsaWNhdGlvbnMiO3M6NToicm91dGUiO3M6MjQ6ImFkbWluLmFwcGxpY2F0aW9ucy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6Ijk4YjU2OTFkNWI1NDg1Y2U3OTY1MTQ5NGRmNTI5MzRkZWI2ZGQyY2M3MDcyMTc2OGU5YTM0ZjIxZDRiZWVhNjQiO30=',1797033460),('tIlpjwPlw5bTcgzKb0Do8ptv6S7iQD46VeKSmAkk',2,'127.0.0.1','curl/8.18.0','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiN25ONzdxOHdtWHlGVkpzNE5IZUlWeFlwd1I1WG5hb2xoemFHTkJ4RyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzg6Imh0dHA6Ly8xMjcuMC4wLjE6ODEyMy90ZWFjaGVyL21lc3NhZ2VzIjtzOjU6InJvdXRlIjtzOjIyOiJ0ZWFjaGVyLm1lc3NhZ2VzLmluZGV4Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MjtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiYTE3NTExMmI0NjI3NDU1M2JmNmZmYzk2OWIwOWFmMDM5OTUwZDkzNWM5OTdlNDFiNzc5YWI1NWI2ZmYwZGMxZSI7fQ==',1797033461),('VURPUT5NP3fGWloYus4hIa6UPH9qVmddIdTtuFEE',3,'127.0.0.1','curl/8.18.0','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiVzdacFBLdTBFcWI2Mkt4RjdvVGEyczFzc3BIR1g2RmVub3dxTFQydiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDY6Imh0dHA6Ly8xMjcuMC4wLjE6ODEyNC9yZXBvcnRzL2FwcGxpY2F0aW9ucy5jc3YiO3M6NToicm91dGUiO3M6Mjc6InJlcG9ydHMuYXBwbGljYXRpb25zLmV4cG9ydCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjM7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImE1YWI4NjZiNTE0ZWYxODczYTg3MTM2YmU4ZGJlMmRkOWE3NTlhZGM4YmE0M2UzNTYyMTM3ZDA1YTA5N2QxOGQiO30=',1797036805),('WyHRIqtAhjp9cTKk4IT93y2R42gyIVmj4jXAtTaS',1,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoidWtVbEFRejVJZkRNcXBlSm1FSU9IRGV0Y21BQkhLdFZZQ081REI5VSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi91bml2ZXJzaXRpZXMiO3M6NToicm91dGUiO3M6MjQ6ImFkbWluLnVuaXZlcnNpdGllcy5pbmRleCI7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6Ijk4YjU2OTFkNWI1NDg1Y2U3OTY1MTQ5NGRmNTI5MzRkZWI2ZGQyY2M3MDcyMTc2OGU5YTM0ZjIxZDRiZWVhNjQiO30=',1797040546),('yr6zJ5F2EuFMyQLTfxaySQwsoZJk7YY7BBxa9FaS',NULL,'127.0.0.1','curl/8.18.0','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiZEJIZGdyY0cxcEg4RDhRWWFQY0hJVGllMkdac1M5ajI2QW5UcGhNUiI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo0MDoiaHR0cDovLzEyNy4wLjAuMTo4MDExL2FkbWluL2FwcGxpY2F0aW9ucyI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQwOiJodHRwOi8vMTI3LjAuMC4xOjgwMTEvYWRtaW4vYXBwbGljYXRpb25zIjtzOjU6InJvdXRlIjtzOjI0OiJhZG1pbi5hcHBsaWNhdGlvbnMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797038479),('zkLi0mynJ4c8K6eQ12GUOP6eAlW1U1SLaY70PGE1',NULL,'127.0.0.1','curl/8.18.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoidTJaOVVNeUNSTU12S2dob0N4Q0FtV0M1azl6aWFNV3Q3R1hUUEJjZSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1797039444);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_profiles`
--

DROP TABLE IF EXISTS `student_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_profiles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `university_id` bigint(20) unsigned DEFAULT NULL,
  `campus_id` bigint(20) unsigned DEFAULT NULL,
  `faculty_id` bigint(20) unsigned DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `degree_program_id` bigint(20) unsigned DEFAULT NULL,
  `academic_session_id` bigint(20) unsigned DEFAULT NULL,
  `father_income` int(11) DEFAULT NULL,
  `cgpa` decimal(3,2) DEFAULT NULL,
  `academic_percentage` decimal(5,2) DEFAULT NULL,
  `semester` int(11) DEFAULT NULL,
  `academic_year` varchar(50) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `profiles_campus_fk` (`campus_id`),
  KEY `profiles_faculty_fk` (`faculty_id`),
  KEY `profiles_session_fk` (`academic_session_id`),
  KEY `student_profiles_university_id_index` (`university_id`),
  KEY `student_profiles_department_id_index` (`department_id`),
  KEY `student_profiles_degree_program_id_index` (`degree_program_id`),
  CONSTRAINT `profiles_campus_fk` FOREIGN KEY (`campus_id`) REFERENCES `campuses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `profiles_department_fk` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `profiles_faculty_fk` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `profiles_program_fk` FOREIGN KEY (`degree_program_id`) REFERENCES `degree_programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `profiles_session_fk` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `profiles_university_fk` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_profiles`
--

LOCK TABLES `student_profiles` WRITE;
/*!40000 ALTER TABLE `student_profiles` DISABLE KEYS */;
INSERT INTO `student_profiles` VALUES (3,3,2,2,2,2,2,2,488000,2.77,92.00,15,'1998',11);
/*!40000 ALTER TABLE `student_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teacher_panel`
--

DROP TABLE IF EXISTS `teacher_panel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teacher_panel` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_id` int(11) NOT NULL,
  `panel_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `teacher_id` (`teacher_id`,`panel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teacher_panel`
--

LOCK TABLES `teacher_panel` WRITE;
/*!40000 ALTER TABLE `teacher_panel` DISABLE KEYS */;
/*!40000 ALTER TABLE `teacher_panel` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teacher_student`
--

DROP TABLE IF EXISTS `teacher_student`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teacher_student` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `assigned_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_teacher_student` (`teacher_id`,`student_id`),
  KEY `teacher_student_student_id_index` (`student_id`),
  CONSTRAINT `teacher_student_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teacher_student_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teacher_student`
--

LOCK TABLES `teacher_student` WRITE;
/*!40000 ALTER TABLE `teacher_student` DISABLE KEYS */;
/*!40000 ALTER TABLE `teacher_student` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teacher_student_marks`
--

DROP TABLE IF EXISTS `teacher_student_marks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teacher_student_marks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `q1` int(11) DEFAULT NULL,
  `q2` int(11) DEFAULT NULL,
  `q3` int(11) DEFAULT NULL,
  `total` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teacher_id` (`teacher_id`,`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teacher_student_marks`
--

LOCK TABLES `teacher_student_marks` WRITE;
/*!40000 ALTER TABLE `teacher_student_marks` DISABLE KEYS */;
/*!40000 ALTER TABLE `teacher_student_marks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `universities`
--

DROP TABLE IF EXISTS `universities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `universities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `code` varchar(50) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `type` enum('public','private') NOT NULL DEFAULT 'public',
  `description` text DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `established_year` year(4) DEFAULT NULL,
  `accreditation` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `universities_code_unique` (`code`),
  KEY `universities_status_index` (`status`),
  KEY `universities_type_index` (`type`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `universities`
--

LOCK TABLES `universities` WRITE;
/*!40000 ALTER TABLE `universities` DISABLE KEYS */;
INSERT INTO `universities` VALUES (1,'Demo University of Technology','DUT',NULL,'public','Demo university used to illustrate multi-university scholarship management.',NULL,NULL,NULL,'Pakistan','Punjab','Lahore',NULL,NULL,NULL,'active','2026-12-11 13:43:20','2026-12-11 13:43:20'),(2,'Dow University of Health Sciences','DUHS',NULL,'private','Second demo university used to verify university-level data isolation.',NULL,NULL,NULL,'Pakistan','Sindh','Karachi',NULL,NULL,NULL,'active','2026-12-11 13:43:20','2026-12-11 15:00:56');
/*!40000 ALTER TABLE `universities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','university_admin','teacher','student') DEFAULT NULL,
  `university_id` bigint(20) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `users_university_id_index` (`university_id`),
  KEY `users_role_university_idx` (`role`,`university_id`),
  CONSTRAINT `users_university_fk` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Admin User','admin@scholarship.test','$2y$12$rLgvejgNNeXq4g0a3vJ6OeolNoch6/iqPcQxy7S8fvHbSZPGb6JdK','admin',NULL,1),(2,'Teacher User','teacher@scholarship.test','$2y$12$WsBQb4UdPG36YlYUghOicuvrc5.AtInxLXvF6pw7l0d.nORk0SmnK','teacher',NULL,1),(3,'Student User','student@scholarship.test','$2y$12$Q22v3153V/zjCKS8jk1qVuUj1JvTEfgnouurGO/OQaZV6mgvNblFe','student',NULL,1),(4,'Teacher Two','teacher2@scholarship.test','$2y$12$pZle2a76eJeqkNnHjRamxuG2AvnGdsA3RE36kcNwoTmZxqpVLpmVu','teacher',NULL,1),(5,'Teacher Three','teacher3@scholarship.test','$2y$12$VKLocEFu8PsAzVmVUeqDGe1fVejBQbX7fpJwPOB3LmgYlqDgyDP.W','teacher',NULL,1),(6,'Student Two','student2@scholarship.test','$2y$12$eYloOtQHYz1NsNg13VD8AeBQKkoYl4Zx9F62SwpB.4C4R9b9HBIb2','student',NULL,1),(7,'Student Three','student3@scholarship.test','$2y$12$G3QVyMjgnWQofSlGHXo/eeKAnOT7Q9hR7UAYeRWcaIcwNCQJ02PQq','student',NULL,1),(8,'Student Four','student4@scholarship.test','$2y$12$K.TJZJBfX/DmfEiGD9OxQOZbrboo8rwOBlM5UhsgYHVkf9a8W8z9y','student',NULL,1),(9,'Student Five','student5@scholarship.test','$2y$12$xpp5NIxkZNyDUarqcxPOeObPe0mVCw6Vh8J.Hz52kyF88zcuXuGWq','student',NULL,1),(10,'DUT University Admin','uniadmin@dut.test','$2y$12$IBXM1ul/5zuZxuYuaH4vYOXpSz4zxEmm3HDasKcTXjwbHChln2tKW','university_admin',1,1);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-12  6:58:05
