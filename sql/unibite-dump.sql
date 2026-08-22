-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: unibite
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
-- Current Database: `unibite`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `unibite` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `unibite`;

--
-- Table structure for table `credit_ledger`
--

DROP TABLE IF EXISTS `credit_ledger`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `credit_ledger` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `delta` int(11) NOT NULL,
  `reason` varchar(64) NOT NULL,
  `request_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ledger_user` (`user_id`),
  KEY `idx_ledger_request` (`request_id`),
  CONSTRAINT `fk_ledger_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`),
  CONSTRAINT `fk_ledger_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `credit_ledger`
--

LOCK TABLES `credit_ledger` WRITE;
/*!40000 ALTER TABLE `credit_ledger` DISABLE KEYS */;
INSERT INTO `credit_ledger` VALUES (1,1,5,'register',NULL,'2026-08-22 13:43:47'),(2,2,5,'register',NULL,'2026-08-22 13:43:47'),(3,3,5,'register',NULL,'2026-08-22 13:43:47'),(5,6,5,'register',NULL,'2026-08-22 14:55:05'),(7,3,-1,'request',1,'2026-08-22 15:20:17'),(8,2,1,'pickup',1,'2026-08-22 15:20:18'),(9,2,1,'rating_bonus',1,'2026-08-22 15:20:18'),(10,3,-1,'request',2,'2026-08-22 15:20:18'),(11,3,1,'reject',2,'2026-08-22 15:20:18');
/*!40000 ALTER TABLE `credit_ledger` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `listing_allergens`
--

DROP TABLE IF EXISTS `listing_allergens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `listing_allergens` (
  `listing_id` int(10) unsigned NOT NULL,
  `allergen_code` varchar(32) NOT NULL,
  PRIMARY KEY (`listing_id`,`allergen_code`),
  CONSTRAINT `fk_la_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `listing_allergens`
--

LOCK TABLES `listing_allergens` WRITE;
/*!40000 ALTER TABLE `listing_allergens` DISABLE KEYS */;
INSERT INTO `listing_allergens` VALUES (1,'eggs'),(1,'gluten'),(1,'milk'),(3,'eggs'),(3,'milk'),(4,'gluten'),(4,'milk'),(5,'celery');
/*!40000 ALTER TABLE `listing_allergens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `listings`
--

DROP TABLE IF EXISTS `listings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `listings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `cook_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `notes` text DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `portions_total` int(10) unsigned NOT NULL,
  `portions_available` int(10) unsigned NOT NULL,
  `pickup_text` varchar(255) NOT NULL,
  `lat` decimal(10,7) NOT NULL,
  `lng` decimal(10,7) NOT NULL,
  `pickup_time` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_listings_cook` (`cook_id`),
  KEY `idx_listings_created` (`created_at`),
  KEY `idx_listings_deleted` (`deleted_at`),
  CONSTRAINT `fk_listings_cook` FOREIGN KEY (`cook_id`) REFERENCES `users` (`id`),
  CONSTRAINT `chk_listings_portions_total` CHECK (`portions_total` > 0),
  CONSTRAINT `chk_listings_portions_avail` CHECK (`portions_available` <= `portions_total`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `listings`
--

LOCK TABLES `listings` WRITE;
/*!40000 ALTER TABLE `listings` DISABLE KEYS */;
INSERT INTO `listings` VALUES (1,2,'Μακαρόνια με κιμά','Σπιτική μπολονέζ, λίγο τυρί από πάνω. Φέρτε δικό σας τάπερ αν γίνεται.',NULL,4,3,'Κτίριο Ηλεκτρολόγων ΕΜΠ, είσοδος Πλατείας, ισόγειο',37.9879000,23.7318000,'2026-08-22 16:43:47','2026-08-22 11:43:47',NULL),(2,2,'Φακές σούπα','Νηστίσιμη, χωρίς αλλεργιογόνα. Καυτερή προαιρετικά — πείτε το στο μήνυμα.',NULL,5,5,'Εστία Ζωγράφου, είσοδος Α, δίπλα στην καντίνα',37.9684000,23.7782000,'2026-08-22 18:43:47','2026-08-22 12:43:47',NULL),(3,2,'Ομελέτα λαχανικών','Αυγά, πιπεριά, ντομάτα. Έτοιμη ζεστή μέχρι την ώρα παραλαβής.',NULL,2,2,'Βιβλιοθήκη ΕΚΠΑ, εξωτερικός χώρος καφέ',37.9680000,23.7801000,'2026-08-22 17:43:47','2026-08-22 13:13:47',NULL),(4,2,'Πίτσα μαργαρίτα','Εξαντλήθηκαν οι μερίδες — μένει ορατή (γκριζαρισμένη) στο feed.',NULL,6,0,'Κτίριο Φυσικής, αίθουσα 201',37.9869000,23.7301000,'2026-08-22 15:43:47','2026-08-22 07:43:47',NULL),(5,2,'Κοτόπουλο λεμονάτο με ρύζι','Μερίδες σε τάπερ. Περιέχει σέλινο στο ζωμό.',NULL,3,3,'Πύλη Κατεχάκη ΕΜΠ, φυλάκιο',37.9892000,23.7340000,'2026-08-22 19:43:47','2026-08-22 13:43:47',NULL),(8,2,'Flow Φακές',NULL,NULL,2,1,'Εστία Α',37.9684000,23.7782000,'2026-08-22 16:20:17','2026-08-22 15:20:17',NULL),(9,2,'Flow Ομελέτα',NULL,NULL,1,1,'Βιβλιοθήκη',37.9680000,23.7800000,'2026-08-22 16:20:18','2026-08-22 15:20:18',NULL);
/*!40000 ALTER TABLE `listings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ratings`
--

DROP TABLE IF EXISTS `ratings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ratings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int(10) unsigned NOT NULL,
  `stars` tinyint(3) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ratings_request` (`request_id`),
  CONSTRAINT `fk_ratings_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`),
  CONSTRAINT `chk_ratings_stars` CHECK (`stars` between 1 and 5)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ratings`
--

LOCK TABLES `ratings` WRITE;
/*!40000 ALTER TABLE `ratings` DISABLE KEYS */;
INSERT INTO `ratings` VALUES (1,1,5,'2026-08-22 15:20:18');
/*!40000 ALTER TABLE `ratings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `requests`
--

DROP TABLE IF EXISTS `requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `listing_id` int(10) unsigned NOT NULL,
  `consumer_id` int(10) unsigned NOT NULL,
  `status` enum('pending','approved','rejected','picked_up','no_show') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `decided_at` datetime DEFAULT NULL,
  `picked_up_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_requests_listing_status` (`listing_id`,`status`),
  KEY `idx_requests_consumer_status` (`consumer_id`,`status`),
  CONSTRAINT `fk_requests_consumer` FOREIGN KEY (`consumer_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_requests_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `requests`
--

LOCK TABLES `requests` WRITE;
/*!40000 ALTER TABLE `requests` DISABLE KEYS */;
INSERT INTO `requests` VALUES (1,8,3,'picked_up','2026-08-22 15:20:17','2026-08-22 15:20:17','2026-08-22 15:20:18'),(2,9,3,'rejected','2026-08-22 15:20:18','2026-08-22 15:20:18',NULL);
/*!40000 ALTER TABLE `requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('student','admin') NOT NULL DEFAULT 'student',
  `credits` int(11) NOT NULL DEFAULT 5,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  CONSTRAINT `chk_users_credits` CHECK (`credits` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Διαχειριστής UniBite','admin@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',5,'2026-08-22 13:43:47'),(2,'Νίκος Παπαδόπουλος','cook@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',7,'2026-08-22 13:43:47'),(3,'Μαρία Κωνσταντίνου','student@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',4,'2026-08-22 13:43:47'),(6,'EIRINI ROUCHOTA','irene.rouh@gmail.com','$2y$10$V.clm7ig4Bs5BY9bmQtYnOAmMgAtWZDXBPvtlH6eHeRpm04SRE4Ka','student',5,'2026-08-22 14:55:05');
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

-- Dump completed on 2026-08-22 15:25:49
