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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `applications`
--

LOCK TABLES `applications` WRITE;
/*!40000 ALTER TABLE `applications` DISABLE KEYS */;
INSERT INTO `applications` VALUES (3,3,2,'Approved',NULL,'payslips/KyQYwDQKO7b7m84wI0UAtr7Y513kSNU7bYTRy1Qa.jpg','marksheets/cjALnDw6J0L173nA8fsrjHN48r21SyOIOU1cSoq1.jpg');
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `approved_students`
--

LOCK TABLES `approved_students` WRITE;
/*!40000 ALTER TABLE `approved_students` DISABLE KEYS */;
INSERT INTO `approved_students` VALUES (3,3,3,2,'2026-12-12 19:25:02');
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
INSERT INTO `cache` VALUES ('laravel-cache-356a192b7913b04c54574d18c28d46e6395428ab','i:1;',1797112977),('laravel-cache-356a192b7913b04c54574d18c28d46e6395428ab:timer','i:1797112977;',1797112977),('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba','i:2;',1797112623),('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba:timer','i:1797112623;',1797112623);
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
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `communication_audits`
--

LOCK TABLES `communication_audits` WRITE;
/*!40000 ALTER TABLE `communication_audits` DISABLE KEYS */;
INSERT INTO `communication_audits` VALUES (1,1,2,'notification_sent','notification',2,NULL,'{\"dedupe_key\":\"teacher_panel_assigned:1\",\"notification_type\":\"teacher_panel_assigned\"}','2026-12-12 16:14:34'),(2,1,2,'notification_email_failed','notification',2,NULL,'{\"dedupe_key\":\"teacher_panel_assigned:1\",\"notification_type\":\"teacher_panel_assigned\",\"email_template\":\"emails.interview-assignment\",\"error\":\"Expected response code \\\"250\\\" but got code \\\"554\\\", with message \\\"554 5.7.1 Recipient domain is reserved for documentation (RFC 2606) and cannot receive mail\\\".\"}','2026-12-12 16:14:38'),(3,1,3,'notification_sent','notification',3,NULL,'{\"dedupe_key\":\"panel_assigned:2:3:1\",\"notification_type\":\"panel_assigned\"}','2026-12-12 16:15:34'),(4,1,3,'notification_email_failed','notification',3,NULL,'{\"dedupe_key\":\"panel_assigned:2:3:1\",\"notification_type\":\"panel_assigned\",\"email_template\":\"emails.interview-invitation\",\"error\":\"Expected response code \\\"250\\\" but got code \\\"554\\\", with message \\\"554 5.7.1 Recipient domain is reserved for documentation (RFC 2606) and cannot receive mail\\\".\"}','2026-12-12 16:15:38'),(5,1,2,'notification_sent','notification',2,NULL,'{\"dedupe_key\":\"teacher_student_assigned:2\",\"notification_type\":\"teacher_student_assigned\"}','2026-12-12 16:15:38'),(6,1,2,'notification_email_failed','notification',2,NULL,'{\"dedupe_key\":\"teacher_student_assigned:2\",\"notification_type\":\"teacher_student_assigned\",\"email_template\":\"emails.interview-assignment\",\"error\":\"Expected response code \\\"250\\\" but got code \\\"554\\\", with message \\\"554 5.7.1 Recipient domain is reserved for documentation (RFC 2606) and cannot receive mail\\\".\"}','2026-12-12 16:15:39'),(7,2,3,'notification_sent','notification',3,NULL,'{\"dedupe_key\":\"interview_assessed:4:240\",\"notification_type\":\"interview\"}','2026-12-12 16:16:26'),(8,2,1,'notification_sent','notification',1,NULL,'{\"dedupe_key\":\"interview_completed:4:240\",\"notification_type\":\"interview\"}','2026-12-12 16:16:26'),(9,2,3,'interview_assessment_completed','teacher_student_mark',4,NULL,NULL,'2026-12-12 16:16:26'),(10,3,3,'notification_read','notification',3,NULL,NULL,'2026-12-12 16:17:00'),(11,3,3,'notification_read','notification',3,NULL,NULL,'2026-12-12 16:17:09'),(12,1,1,'notification_sent','notification',1,NULL,'{\"dedupe_key\":\"merit_generated:1\",\"notification_type\":\"merit\"}','2026-12-12 16:17:52'),(13,1,1,'notification_sent','notification',1,NULL,'{\"dedupe_key\":\"merit_submitted_for_review:1\",\"notification_type\":\"merit\"}','2026-12-12 16:32:42'),(14,1,1,'notification_email_failed','notification',1,NULL,'{\"dedupe_key\":\"merit_submitted_for_review:1\",\"notification_type\":\"merit\",\"email_template\":\"emails.merit-review-submitted\",\"error\":\"Expected response code \\\"250\\\" but got code \\\"554\\\", with message \\\"554 5.7.1 Recipient domain is reserved for documentation (RFC 2606) and cannot receive mail\\\".\"}','2026-12-12 16:32:45'),(15,1,1,'notification_sent','notification',1,NULL,'{\"dedupe_key\":\"merit_approved:1\",\"notification_type\":\"merit\"}','2026-12-12 16:42:21'),(16,1,1,'notification_sent','notification',1,NULL,'{\"dedupe_key\":\"merit_published:1\",\"notification_type\":\"merit\"}','2026-12-12 16:42:28'),(17,1,1,'notification_email_failed','notification',1,NULL,'{\"dedupe_key\":\"merit_published:1\",\"notification_type\":\"merit\",\"email_template\":\"emails.merit-list-published\",\"error\":\"Expected response code \\\"250\\\" but got code \\\"554\\\", with message \\\"554 5.7.1 Recipient domain is reserved for documentation (RFC 2606) and cannot receive mail\\\".\"}','2026-12-12 16:42:30'),(18,1,3,'notification_sent','notification',3,NULL,'{\"dedupe_key\":\"selection_decision:1\",\"notification_type\":\"selection\"}','2026-12-12 16:42:30'),(19,1,3,'notification_email_failed','notification',3,NULL,'{\"dedupe_key\":\"selection_decision:1\",\"notification_type\":\"selection\",\"email_template\":\"emails.final-selection\",\"error\":\"Expected response code \\\"250\\\" but got code \\\"554\\\", with message \\\"554 5.7.1 Recipient domain is reserved for documentation (RFC 2606) and cannot receive mail\\\".\"}','2026-12-12 16:42:31');
/*!40000 ALTER TABLE `communication_audits` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documents`
--

LOCK TABLES `documents` WRITE;
/*!40000 ALTER TABLE `documents` DISABLE KEYS */;
INSERT INTO `documents` VALUES (1,3,'payslip','payslips/KyQYwDQKO7b7m84wI0UAtr7Y513kSNU7bYTRy1Qa.jpg','pending',NULL,NULL,NULL,NULL),(2,3,'marksheet','marksheets/cjALnDw6J0L173nA8fsrjHN48r21SyOIOU1cSoq1.jpg','pending',NULL,NULL,NULL,NULL),(3,3,'transcript','documents/ZJns2dtr97sbw67LOZ5ldKeK5TIlHoHVpDfwN6PF.jpg','pending',NULL,NULL,NULL,NULL),(4,3,'cnic','documents/ePmF1m9QgmHXeVdiGdA2CEksPODSCtMve4HX0j5E.png','pending',NULL,NULL,NULL,NULL),(5,3,'domicile','documents/NwkEYGm2NAF7pHo7HjUQYLVjr3g7INfaSw9y9XSs.png','pending',NULL,NULL,NULL,NULL),(6,3,'other','documents/kuwBvKve3VGURClclIHlUjHpgUeSBYwUQwihdG3p.jpg','pending',NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `documents` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026_12_10_000001_create_users_table',1),(2,'2026_12_10_000002_create_scholarships_table',1),(3,'2026_12_10_000003_create_panels_table',1),(4,'2026_12_10_000004_create_applications_table',1),(5,'2026_12_10_000005_create_approved_students_table',1),(6,'2026_12_10_000006_create_documents_table',1),(7,'2026_12_10_000007_create_interview_marks_table',1),(8,'2026_12_10_000008_create_messages_table',1),(9,'2026_12_10_000009_create_student_profiles_table',1),(10,'2026_12_10_000010_create_teacher_panel_table',1),(11,'2026_12_10_000011_create_teacher_student_table',1),(12,'2026_12_10_000012_create_teacher_student_marks_table',1),(13,'2026_12_10_163012_create_sessions_table',2),(14,'2026_12_11_162944_create_personal_access_tokens_table',3),(15,'2026_12_11_164339_create_scholarship_categories_table',4),(16,'2026_12_11_164340_add_phase2_fields_to_scholarships_table',5),(17,'2026_12_11_173130_create_universities_table',6),(18,'2026_12_11_173131_create_campuses_table',6),(19,'2026_12_11_173132_create_faculties_table',6),(20,'2026_12_11_173133_create_departments_table',6),(21,'2026_12_11_173134_create_degree_programs_table',6),(22,'2026_12_11_173135_create_academic_sessions_table',6),(23,'2026_12_11_173136_add_university_role_to_users_table',6),(47,'2026_12_11_173137_add_university_fields_to_student_profiles_table',7),(48,'2026_12_11_173138_add_university_fields_to_scholarships_table',7),(49,'2026_12_11_185637_add_is_active_to_users_table',8),(50,'2026_12_11_185638_add_lifecycle_fields_to_academic_sessions_table',8),(51,'2026_12_11_200846_add_phase4_merit_settings_to_scholarships_table',8),(52,'2026_12_11_200847_add_academic_percentage_to_student_profiles_table',8),(53,'2026_12_11_200847_create_scholarship_merit_lists_table',8),(54,'2026_12_11_200848_create_scholarship_merit_entries_table',8),(55,'2026_12_11_200848_create_scholarship_selection_decisions_table',8),(56,'2026_12_11_200849_create_scholarship_selection_audits_table',8),(57,'2026_12_11_210238_phase41_interview_completeness',8),(58,'2026_12_11_215004_create_cache_table',8),(59,'2026_12_11_220001_create_notifications_table',8),(60,'2026_12_11_220002_add_sender_recipient_to_messages_table',8),(61,'2026_12_11_220003_add_verification_to_documents_table',8),(62,'2026_12_11_220004_create_document_histories_and_communication_audits_tables',8),(63,'2026_12_12_000001_create_password_reset_tokens_table',8),(64,'2026_12_12_000002_add_rejection_reason_and_withdrawn_to_applications_table',8),(65,'2026_12_12_000003_add_panel_date_to_panels_table',8),(66,'2026_12_12_000004_remove_academic_structure_entities',8),(67,'2026_12_12_000005_create_scholarship_budgets_table',8),(68,'2026_12_12_000006_create_scholarship_budget_allocations_table',8),(69,'2026_12_12_000007_create_student_queries_tables',8),(70,'2026_12_12_000008_add_panel_id_to_teacher_student_table',8),(71,'2026_12_13_000001_add_recommendations_submitted_to_scholarship_merit_lists_table',9),(72,'2026_12_13_000002_add_university_verification_to_student_profiles_table',10);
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
INSERT INTO `notifications` VALUES ('09b5a6f9-1af4-457a-ab62-21669e3d3d04','App\\Notifications\\SystemAlert','App\\Models\\User',1,'{\"title\":\"Merit list generated\",\"body\":\"Merit list v1 generated for Need Based Scholarship (1 ranked).\",\"type\":\"merit\",\"url\":null,\"dedupe_key\":\"merit_generated:1\",\"metadata\":{\"merit_list_id\":1,\"scholarship_id\":2}}','merit_generated:1',NULL,'2026-12-12 16:17:52','2026-12-12 16:17:52'),('528721cc-9f99-4791-b4bd-639a98c1032b','App\\Notifications\\SystemAlert','App\\Models\\User',1,'{\"title\":\"Merit list approved\",\"body\":\"Merit list v1 was approved. Recommended decisions are now final.\",\"type\":\"merit\",\"url\":null,\"dedupe_key\":\"merit_approved:1\",\"metadata\":{\"merit_list_id\":1}}','merit_approved:1',NULL,'2026-12-12 16:42:21','2026-12-12 16:42:21'),('9c4aa2ec-9bfa-4b46-aba5-866ec7bdf7a7','App\\Notifications\\SystemAlert','App\\Models\\User',1,'{\"title\":\"Interview assessment complete\",\"body\":\"Student User\'s interview assessment is complete.\",\"type\":\"interview\",\"url\":null,\"dedupe_key\":\"interview_completed:4:240\",\"metadata\":{\"teacher_student_mark_id\":4,\"student_id\":3}}','interview_completed:4:240',NULL,'2026-12-12 16:16:26','2026-12-12 16:16:26'),('c9325d6c-015b-4d6e-8eee-3cf02599ce90','App\\Notifications\\SystemAlert','App\\Models\\User',1,'{\"title\":\"Merit list submitted for review\",\"body\":\"Merit list v1 was submitted for committee review.\",\"type\":\"merit\",\"url\":null,\"dedupe_key\":\"merit_submitted_for_review:1\",\"metadata\":{\"merit_list_id\":1,\"scholarship_name\":\"Need Based Scholarship\",\"published_version\":\"Version 1\",\"email_template\":\"emails.merit-review-submitted\"}}','merit_submitted_for_review:1',NULL,'2026-12-12 16:32:42','2026-12-12 16:32:42'),('d4c20e9d-7f77-46a8-a4be-8dc78059a796','App\\Notifications\\SystemAlert','App\\Models\\User',3,'{\"title\":\"Interview panel assigned\",\"body\":\"Your interview is scheduled with Teacher User in Panel A on 15 Dec 2026 from 02:00 PM to 03:00 PM.\",\"type\":\"panel_assigned\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/student\\/dashboard\",\"dedupe_key\":\"panel_assigned:2:3:1\",\"metadata\":{\"teacher_id\":2,\"panel_id\":1,\"teacher_name\":\"Teacher User\",\"panel_name\":\"Panel A\",\"scholarship_name\":\"Need Based Scholarship\",\"student_name\":\"Student User\",\"email_template\":\"emails.interview-invitation\",\"panel_date\":\"15 Dec 2026\",\"panel_start\":\"02:00 PM\",\"panel_end\":\"03:00 PM\",\"instructions\":\"Please check the Scholarship Portal for the venue and interview instructions.\"}}','panel_assigned:2:3:1','2026-12-12 16:17:09','2026-12-12 16:15:34','2026-12-12 16:17:09'),('d65e30f3-953c-485c-bddb-f2be0af8c3c9','App\\Notifications\\SystemAlert','App\\Models\\User',3,'{\"title\":\"Interview assessment complete\",\"body\":\"Your interview assessment by Teacher User is complete.\",\"type\":\"interview\",\"url\":null,\"dedupe_key\":\"interview_assessed:4:240\",\"metadata\":{\"teacher_student_mark_id\":4}}','interview_assessed:4:240','2026-12-12 16:17:00','2026-12-12 16:16:26','2026-12-12 16:17:00'),('f110284c-ba86-4995-aaa0-039def38b300','App\\Notifications\\SystemAlert','App\\Models\\User',2,'{\"title\":\"Interview panel assignment\",\"body\":\"You have been assigned to the interview panel Panel A. The panel is scheduled on 15 Dec 2026 from 02:00 PM to 03:00 PM.\",\"type\":\"teacher_panel_assigned\",\"url\":null,\"dedupe_key\":\"teacher_panel_assigned:1\",\"metadata\":{\"panel_name\":\"Panel A\",\"teacher_name\":\"Teacher User\",\"email_template\":\"emails.interview-assignment\",\"panel_date\":\"15 Dec 2026\",\"panel_start\":\"02:00 PM\",\"panel_end\":\"03:00 PM\",\"instructions\":\"Please check the Scholarship Portal for the venue and interview instructions.\"}}','teacher_panel_assigned:1',NULL,'2026-12-12 16:14:34','2026-12-12 16:14:34'),('f18dfc95-c506-46c8-bb56-151777caaf2b','App\\Notifications\\SystemAlert','App\\Models\\User',2,'{\"title\":\"New interview assessment assignment\",\"body\":\"You have been assigned to interview and assess Student User. Panel: Panel A. Interview scheduled on 15 Dec 2026 from 02:00 PM to 03:00 PM.\",\"type\":\"teacher_student_assigned\",\"url\":null,\"dedupe_key\":\"teacher_student_assigned:2\",\"metadata\":{\"teacher_id\":2,\"student_id\":3,\"teacher_name\":\"Teacher User\",\"panel_name\":\"Panel A\",\"scholarship_name\":\"Need Based Scholarship\",\"student_name\":\"Student User\",\"email_template\":\"emails.interview-assignment\",\"panel_date\":\"15 Dec 2026\",\"panel_start\":\"02:00 PM\",\"panel_end\":\"03:00 PM\",\"instructions\":\"Please check the Scholarship Portal for the venue and interview instructions.\"}}','teacher_student_assigned:2',NULL,'2026-12-12 16:15:38','2026-12-12 16:15:38'),('f5061bcd-d5ce-4594-9331-be45f8f2c0e7','App\\Notifications\\SystemAlert','App\\Models\\User',1,'{\"title\":\"Merit results published\",\"body\":\"Merit list v1 results have been published.\",\"type\":\"merit\",\"url\":null,\"dedupe_key\":\"merit_published:1\",\"metadata\":{\"merit_list_id\":1,\"scholarship_name\":\"Need Based Scholarship\",\"published_version\":\"Version 1\",\"email_template\":\"emails.merit-list-published\"}}','merit_published:1',NULL,'2026-12-12 16:42:28','2026-12-12 16:42:28'),('fb4dbd3e-b953-4bf7-96fc-4099433c47bf','App\\Notifications\\SystemAlert','App\\Models\\User',3,'{\"title\":\"You have been selected\",\"body\":\"Congratulations! You have been selected. Check your published merit result for details.\",\"type\":\"selection\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/student\\/merit-list\",\"dedupe_key\":\"selection_decision:1\",\"metadata\":{\"decision_id\":1,\"merit_entry_id\":1,\"decision\":\"selected\",\"decision_reason\":null,\"student_name\":\"Student User\",\"scholarship_name\":\"Need Based Scholarship\",\"merit_rank\":\"1\",\"email_template\":\"emails.final-selection\"}}','selection_decision:1',NULL,'2026-12-12 16:42:30','2026-12-12 16:42:30');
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `panels`
--

LOCK TABLES `panels` WRITE;
/*!40000 ALTER TABLE `panels` DISABLE KEYS */;
INSERT INTO `panels` VALUES (1,'Panel A','2026-12-15','14:00:00','15:00:00');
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
-- Table structure for table `scholarship_budget_allocations`
--

DROP TABLE IF EXISTS `scholarship_budget_allocations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scholarship_budget_allocations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `scholarship_budget_id` bigint(20) unsigned NOT NULL,
  `university_id` bigint(20) unsigned NOT NULL,
  `allocated_amount` decimal(15,2) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `budget_university_unique` (`scholarship_budget_id`,`university_id`),
  KEY `scholarship_budget_allocations_university_id_foreign` (`university_id`),
  CONSTRAINT `scholarship_budget_allocations_scholarship_budget_id_foreign` FOREIGN KEY (`scholarship_budget_id`) REFERENCES `scholarship_budgets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scholarship_budget_allocations_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarship_budget_allocations`
--

LOCK TABLES `scholarship_budget_allocations` WRITE;
/*!40000 ALTER TABLE `scholarship_budget_allocations` DISABLE KEYS */;
/*!40000 ALTER TABLE `scholarship_budget_allocations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `scholarship_budgets`
--

DROP TABLE IF EXISTS `scholarship_budgets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scholarship_budgets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `academic_year` varchar(20) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'PKR',
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `scholarship_budgets_academic_year_unique` (`academic_year`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarship_budgets`
--

LOCK TABLES `scholarship_budgets` WRITE;
/*!40000 ALTER TABLE `scholarship_budgets` DISABLE KEYS */;
INSERT INTO `scholarship_budgets` VALUES (1,'2026-27',100000000.00,'PKR',NULL,'2026-12-12 16:50:38','2026-12-12 16:50:38');
/*!40000 ALTER TABLE `scholarship_budgets` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarship_merit_entries`
--

LOCK TABLES `scholarship_merit_entries` WRITE;
/*!40000 ALTER TABLE `scholarship_merit_entries` DISABLE KEYS */;
INSERT INTO `scholarship_merit_entries` VALUES (1,1,3,3,75.00,80.00,45.00,32.00,77.00,1,NULL,'complete','{\"academic_status\":\"complete\",\"interview_status\":\"complete\",\"interview_reason\":null,\"pending_questions\":[],\"expected_assessors\":1,\"complete_assessors\":1}','2026-12-12 16:17:52','2026-12-12 16:17:52');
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
  `recommendations_submitted_by` int(11) DEFAULT NULL,
  `recommendations_submitted_at` timestamp NULL DEFAULT NULL,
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
  KEY `scholarship_merit_lists_recommendations_submitted_by_foreign` (`recommendations_submitted_by`),
  CONSTRAINT `scholarship_merit_lists_academic_session_id_foreign` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_merit_lists_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_merit_lists_generated_by_foreign` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_merit_lists_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_merit_lists_recommendations_submitted_by_foreign` FOREIGN KEY (`recommendations_submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_merit_lists_scholarship_id_foreign` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scholarship_merit_lists_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarship_merit_lists`
--

LOCK TABLES `scholarship_merit_lists` WRITE;
/*!40000 ALTER TABLE `scholarship_merit_lists` DISABLE KEYS */;
INSERT INTO `scholarship_merit_lists` VALUES (1,2,NULL,NULL,1,60,40,'{\"academic_weight\":60,\"interview_weight\":40,\"academic_scoring_method\":\"cgpa_linear\",\"cgpa_scale_max\":4,\"interview_max_per_question\":100,\"tie_breaking_method\":\"academic_then_interview\"}','published',1,1,1,'2026-12-12 16:17:52',1,'2026-12-12 16:42:21',NULL,NULL,1,'2026-12-12 16:42:28','2026-12-12 16:17:52','2026-12-12 16:42:28');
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarship_selection_audits`
--

LOCK TABLES `scholarship_selection_audits` WRITE;
/*!40000 ALTER TABLE `scholarship_selection_audits` DISABLE KEYS */;
INSERT INTO `scholarship_selection_audits` VALUES (1,2,NULL,1,NULL,NULL,1,'merit_generated',NULL,'{\"version\":1,\"total_candidates\":1,\"ranked_candidates\":1,\"scoring_configuration\":{\"academic_weight\":60,\"interview_weight\":40,\"academic_scoring_method\":\"cgpa_linear\",\"cgpa_scale_max\":4,\"interview_max_per_question\":100,\"tie_breaking_method\":\"academic_then_interview\"}}',NULL,'2026-12-12 16:17:52'),(2,2,NULL,1,3,1,1,'candidate_selected',NULL,'{\"decision\":\"selected\",\"committee_approval_status\":\"final\"}',NULL,'2026-12-12 16:18:09'),(3,2,NULL,1,NULL,NULL,1,'merit_submitted_for_review','{\"status\":\"generated\"}','{\"status\":\"under_review\"}',NULL,'2026-12-12 16:32:42'),(4,2,NULL,1,NULL,NULL,1,'merit_approved','{\"status\":\"under_review\"}','{\"status\":\"approved\"}',NULL,'2026-12-12 16:42:21'),(5,2,NULL,1,NULL,NULL,1,'merit_published','{\"status\":\"approved\"}','{\"status\":\"published\"}',NULL,'2026-12-12 16:42:28');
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarship_selection_decisions`
--

LOCK TABLES `scholarship_selection_decisions` WRITE;
/*!40000 ALTER TABLE `scholarship_selection_decisions` DISABLE KEYS */;
INSERT INTO `scholarship_selection_decisions` VALUES (1,1,3,2,NULL,'selected',NULL,1,'2026-12-12 16:18:09','final',1,'2026-12-12 16:18:09','2026-12-12 16:18:09');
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
  KEY `scholarships_academic_session_id_index` (`academic_session_id`),
  CONSTRAINT `scholarships_category_fk` FOREIGN KEY (`category_id`) REFERENCES `scholarship_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarships_session_fk` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarships_university_fk` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarships`
--

LOCK TABLES `scholarships` WRITE;
/*!40000 ALTER TABLE `scholarships` DISABLE KEYS */;
INSERT INTO `scholarships` VALUES (1,'SEEF','SEEF Scholarship','Sindh Endowment Education Fund scholarship for needy and meritorious students.',2,1,NULL,NULL,50000.00,'partial',50.00,NULL,48,100,60,40,'cgpa_linear',4.00,100,'academic_then_interview',2.80,1400000,3,24,NULL,NULL,'published','[\"payslip\",\"marksheet\"]',1),(2,'NBS','Need Based Scholarship','Financial assistance for students from low-income families.',2,1,NULL,NULL,40000.00,'partial',40.00,NULL,48,150,60,40,'cgpa_linear',4.00,100,'academic_then_interview',2.40,800000,3,23,NULL,NULL,'published','[\"payslip\",\"marksheet\"]',1),(3,'ZKT','Zakat Scholarship','Zakat-funded assistance for deserving students.',2,1,NULL,NULL,30000.00,'partial',30.00,NULL,48,200,60,40,'cgpa_linear',4.00,100,'academic_then_interview',2.40,800000,2,24,NULL,NULL,'published','[\"payslip\",\"marksheet\"]',1),(4,'MERIT','Merit Scholarship','Awarded to students with outstanding academic records.',1,1,NULL,NULL,100000.00,'full',100.00,5000.00,48,50,60,40,'cgpa_linear',4.00,100,'academic_then_interview',3.50,2000000,1,25,NULL,NULL,'published','[\"marksheet\"]',1),(5,'SPS','Sports Scholarship','Special quota scholarship for outstanding athletes.',7,1,NULL,NULL,35000.00,'partial',35.00,NULL,48,25,60,40,'cgpa_linear',4.00,100,'academic_then_interview',2.50,1500000,1,26,NULL,NULL,'published','[\"marksheet\"]',1);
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
INSERT INTO `sessions` VALUES ('DRPbfY4GI911r8SYCdgDm0MDYyJBBniLq0DobCRv',1,'127.0.0.1','Symfony','YTozOntzOjY6Il90b2tlbiI7czo0MDoiZm1VWlU2OTNKTlZkMk9kd293aHhHTmxaV09kWUZHbnVjSTVDSlRaMSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzI6Imh0dHA6Ly9sb2NhbGhvc3QvYWRtaW4vZGFzaGJvYXJkIjtzOjU6InJvdXRlIjtzOjE1OiJhZG1pbi5kYXNoYm9hcmQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797111542),('Iu3uU2i58Q67t04sheqLiEIpKtB1V0qOHNO2Y3G8',1,'127.0.0.1','Symfony','YTo1OntzOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6NjoiX3Rva2VuIjtzOjQwOiJ1V05LU2ZDVHVsbVNaTktzeEJNSmZJVDhNdmlYcVZMeVNqMm85QlBvIjtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiOThiNTY5MWQ1YjU0ODVjZTc5NjUxNDk0ZGY1MjkzNGRlYjZkZDJjYzcwNzIxNzY4ZTlhMzRmMjFkNGJlZWE2NCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjk6Imh0dHA6Ly9sb2NhbGhvc3QvYWRtaW4vcGFuZWxzIjtzOjU6InJvdXRlIjtzOjE4OiJhZG1pbi5wYW5lbHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797110139),('p5YyQFVRDOE8vAO1HnUo8eO3490RFxWJS9IojLYd',1,'127.0.0.1','Symfony','YTozOntzOjY6Il90b2tlbiI7czo0MDoiUTFRS0MzUmhFeGFlRFQ4bUV5WGU3clRxU1dNcnBIUkd2VzFlZ0sySCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDQ6Imh0dHA6Ly9sb2NhbGhvc3QvYWRtaW4vc3R1ZGVudC12ZXJpZmljYXRpb25zIjtzOjU6InJvdXRlIjtzOjMzOiJhZG1pbi5zdHVkZW50LXZlcmlmaWNhdGlvbnMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797113039),('PGqmogdtwHDGuiI5p6sfdfUNbocyz85qFps65r8T',1,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiOU5jeGNENlhlQjE1SERiSU1qQUQ4V2ZSVmwwNEN3ZndPMmlJbjAwdSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzY6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9zdHVkZW50cyI7czo1OiJyb3V0ZSI7czoyMDoiYWRtaW4uc3R1ZGVudHMuaW5kZXgiO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI5OGI1NjkxZDViNTQ4NWNlNzk2NTE0OTRkZjUyOTM0ZGViNmRkMmNjNzA3MjE3NjhlOWEzNGYyMWQ0YmVlYTY0Ijt9',1797113179),('wQnG8oPIqS54fFyZsTLXSC3wVDWoJVmvdqifdG72',1,'127.0.0.1','Symfony','YTozOntzOjY6Il90b2tlbiI7czo0MDoiM1hPNzI4TktsS3JCMXhHT0pZeTVBSWZvMzJnWG9YSmdpZ1IySUdxUyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDQ6Imh0dHA6Ly9sb2NhbGhvc3QvYWRtaW4vc3R1ZGVudC12ZXJpZmljYXRpb25zIjtzOjU6InJvdXRlIjtzOjMzOiJhZG1pbi5zdHVkZW50LXZlcmlmaWNhdGlvbnMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797113034);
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
  `academic_session_id` bigint(20) unsigned DEFAULT NULL,
  `father_income` int(11) DEFAULT NULL,
  `cgpa` decimal(3,2) DEFAULT NULL,
  `academic_percentage` decimal(5,2) DEFAULT NULL,
  `semester` int(11) DEFAULT NULL,
  `academic_year` varchar(50) DEFAULT NULL,
  `verification_status` enum('pending','approved','rejected') DEFAULT NULL,
  `verification_submitted_at` timestamp NULL DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verification_rejection_reason` varchar(500) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `profiles_session_fk` (`academic_session_id`),
  KEY `student_profiles_university_id_index` (`university_id`),
  KEY `student_profiles_verification_status_index` (`verification_status`),
  KEY `student_profiles_verified_by_foreign` (`verified_by`),
  CONSTRAINT `profiles_session_fk` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `profiles_university_fk` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_profiles_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_profiles`
--

LOCK TABLES `student_profiles` WRITE;
/*!40000 ALTER TABLE `student_profiles` DISABLE KEYS */;
INSERT INTO `student_profiles` VALUES (3,3,2,NULL,900,3.00,NULL,11,NULL,'pending','2026-12-12 17:03:37',NULL,NULL,NULL,18);
/*!40000 ALTER TABLE `student_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_queries`
--

DROP TABLE IF EXISTS `student_queries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_queries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `subject` varchar(150) NOT NULL,
  `status` enum('open','replied','resolved') NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_queries_student_id_status_index` (`student_id`,`status`),
  KEY `student_queries_status_index` (`status`),
  CONSTRAINT `student_queries_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_queries`
--

LOCK TABLES `student_queries` WRITE;
/*!40000 ALTER TABLE `student_queries` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_queries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_query_replies`
--

DROP TABLE IF EXISTS `student_query_replies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_query_replies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_query_id` bigint(20) unsigned NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_query_replies_sender_id_foreign` (`sender_id`),
  KEY `student_query_replies_student_query_id_index` (`student_query_id`),
  CONSTRAINT `student_query_replies_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_query_replies_student_query_id_foreign` FOREIGN KEY (`student_query_id`) REFERENCES `student_queries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_query_replies`
--

LOCK TABLES `student_query_replies` WRITE;
/*!40000 ALTER TABLE `student_query_replies` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_query_replies` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teacher_panel`
--

LOCK TABLES `teacher_panel` WRITE;
/*!40000 ALTER TABLE `teacher_panel` DISABLE KEYS */;
INSERT INTO `teacher_panel` VALUES (1,2,1,'2026-12-12 21:14:34');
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
  `panel_id` int(11) DEFAULT NULL,
  `assigned_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_teacher_student` (`teacher_id`,`student_id`),
  KEY `teacher_student_student_id_index` (`student_id`),
  KEY `teacher_student_panel_index` (`panel_id`),
  CONSTRAINT `teacher_student_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teacher_student_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teacher_student_panel_fk` FOREIGN KEY (`panel_id`) REFERENCES `panels` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teacher_student`
--

LOCK TABLES `teacher_student` WRITE;
/*!40000 ALTER TABLE `teacher_student` DISABLE KEYS */;
INSERT INTO `teacher_student` VALUES (2,2,3,1,'2026-12-13 02:15:34');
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teacher_student_marks`
--

LOCK TABLES `teacher_student_marks` WRITE;
/*!40000 ALTER TABLE `teacher_student_marks` DISABLE KEYS */;
INSERT INTO `teacher_student_marks` VALUES (4,2,3,90,70,80,240,NULL,NULL);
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
  KEY `users_university_fk_idx` (`university_id`),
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

-- Dump completed on 2026-12-13  3:06:20
