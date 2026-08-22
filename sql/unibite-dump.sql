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
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `credit_ledger`
--

LOCK TABLES `credit_ledger` WRITE;
/*!40000 ALTER TABLE `credit_ledger` DISABLE KEYS */;
INSERT INTO `credit_ledger` VALUES (1,1,5,'register',NULL,'2026-08-22 13:43:47'),(2,2,5,'register',NULL,'2026-08-22 13:43:47'),(3,3,5,'register',NULL,'2026-08-22 13:43:47'),(5,6,5,'register',NULL,'2026-08-22 14:55:05'),(7,3,-1,'request',1,'2026-08-22 15:20:17'),(8,2,1,'pickup',1,'2026-08-22 15:20:18'),(9,2,1,'rating_bonus',1,'2026-08-22 15:20:18'),(10,3,-1,'request',2,'2026-08-22 15:20:18'),(11,3,1,'reject',2,'2026-08-22 15:20:18'),(13,3,-1,'request',3,'2026-08-22 15:26:45'),(14,3,-1,'request',4,'2026-08-22 15:26:49'),(15,11,5,'register',NULL,'2026-08-08 15:40:59'),(16,12,5,'register',NULL,'2026-08-09 15:40:59'),(17,13,5,'register',NULL,'2026-08-10 15:40:59'),(18,14,5,'register',NULL,'2026-08-11 15:40:59'),(19,15,5,'register',NULL,'2026-08-12 15:40:59'),(20,16,5,'register',NULL,'2026-08-13 15:40:59'),(21,17,5,'register',NULL,'2026-08-14 15:40:59'),(22,18,5,'register',NULL,'2026-08-15 15:40:59'),(23,13,-1,'request',5,'2026-08-21 19:41:00'),(24,11,1,'pickup',5,'2026-08-21 21:41:00'),(25,11,1,'rating_bonus',5,'2026-08-21 22:41:00'),(26,15,-1,'request',6,'2026-08-21 21:41:00'),(27,11,1,'pickup',6,'2026-08-21 23:41:00'),(28,11,1,'rating_bonus',6,'2026-08-22 00:41:00'),(29,3,-1,'request',7,'2026-08-22 13:41:00'),(30,17,-1,'request',8,'2026-08-22 03:41:00'),(31,12,1,'pickup',8,'2026-08-22 05:41:00'),(32,12,1,'rating_bonus',8,'2026-08-22 06:41:00'),(33,16,-1,'request',9,'2026-08-22 05:41:00'),(34,12,1,'pickup',9,'2026-08-22 07:41:00'),(35,18,-1,'request',10,'2026-08-22 12:41:00'),(36,12,-1,'request',11,'2026-08-22 07:41:00'),(37,13,1,'pickup',11,'2026-08-22 09:41:00'),(38,14,-1,'request',12,'2026-08-22 14:41:00'),(39,2,-1,'request',13,'2026-08-22 09:41:00'),(40,2,1,'reject',13,'2026-08-22 10:41:00'),(41,13,-1,'request',14,'2026-08-22 00:41:00'),(42,14,1,'pickup',14,'2026-08-22 02:41:00'),(43,14,1,'rating_bonus',14,'2026-08-22 03:41:00'),(44,18,-1,'request',15,'2026-08-22 01:41:00'),(45,14,1,'pickup',15,'2026-08-22 03:41:00'),(46,14,1,'rating_bonus',15,'2026-08-22 04:41:00'),(47,15,-1,'request',16,'2026-08-22 06:41:00'),(48,16,1,'pickup',16,'2026-08-22 08:41:00'),(49,16,1,'rating_bonus',16,'2026-08-22 09:41:00'),(50,11,-1,'request',17,'2026-08-22 13:41:00'),(51,17,-1,'request',18,'2026-08-22 08:41:00'),(52,17,-1,'no_show',18,'2026-08-22 09:41:00'),(53,14,-1,'request',19,'2026-08-22 14:41:00'),(54,12,-1,'request',20,'2026-08-22 04:41:00'),(55,2,1,'pickup',20,'2026-08-22 06:41:00'),(56,2,1,'rating_bonus',20,'2026-08-22 07:41:00'),(57,11,-1,'request',21,'2026-08-22 10:41:00'),(58,3,1,'pickup',21,'2026-08-22 12:41:00'),(59,3,1,'rating_bonus',21,'2026-08-22 13:41:00'),(60,2,1,'pickup',4,'2026-08-22 15:53:11'),(61,2,1,'rating_bonus',4,'2026-08-22 15:53:25'),(62,2,1,'pickup',3,'2026-08-22 16:04:32');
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
INSERT INTO `listing_allergens` VALUES (1,'eggs'),(1,'gluten'),(1,'milk'),(3,'eggs'),(3,'milk'),(4,'gluten'),(4,'milk'),(5,'celery'),(10,'eggs'),(10,'mustard'),(11,'eggs'),(11,'gluten'),(11,'milk'),(12,'eggs'),(12,'gluten'),(12,'milk'),(13,'gluten'),(15,'gluten'),(15,'sesame'),(16,'gluten'),(17,'celery'),(17,'eggs'),(18,'milk'),(19,'eggs'),(19,'gluten'),(19,'milk'),(20,'milk'),(21,'fish'),(22,'eggs'),(22,'gluten'),(22,'milk'),(23,'gluten'),(24,'gluten'),(24,'milk'),(27,'gluten'),(27,'milk'),(28,'eggs'),(28,'gluten'),(28,'milk');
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
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `listings`
--

LOCK TABLES `listings` WRITE;
/*!40000 ALTER TABLE `listings` DISABLE KEYS */;
INSERT INTO `listings` VALUES (1,2,'Μακαρόνια με κιμά','Σπιτική μπολονέζ, λίγο τυρί από πάνω. Φέρτε δικό σας τάπερ αν γίνεται.',NULL,4,3,'Κτίριο Ηλεκτρολόγων & Τεχνολογίας Υπολογιστών, Παν. Πατρών (Ρίο), ισόγειο',38.2890000,21.7895000,'2026-08-22 16:43:47','2026-08-22 11:43:47',NULL),(2,2,'Φακές σούπα','Νηστίσιμη, χωρίς αλλεργιογόνα. Καυτερή προαιρετικά — πείτε το στο μήνυμα.',NULL,5,5,'Φοιτητικές εστίες Ρίου, είσοδος Α, δίπλα στην καντίνα',38.2948000,21.7882000,'2026-08-22 18:43:47','2026-08-22 12:43:47',NULL),(3,2,'Ομελέτα λαχανικών','Αυγά, πιπεριά, ντομάτα. Έτοιμη ζεστή μέχρι την ώρα παραλαβής.',NULL,2,1,'Βιβλιοθήκη και Κέντρο Πληροφόρησης Παν. Πατρών, εξωτερικό καφέ',38.2883000,21.7860000,'2026-08-22 17:43:47','2026-08-22 13:13:47',NULL),(4,2,'Πίτσα μαργαρίτα','Εξαντλήθηκαν οι μερίδες — μένει ορατή (γκριζαρισμένη) στο feed.',NULL,6,0,'Κτίριο Φυσικής, Παν. Πατρών, αίθουσα 201',38.2905000,21.7928000,'2026-08-22 15:43:47','2026-08-22 07:43:47',NULL),(5,2,'Κοτόπουλο λεμονάτο με ρύζι','Μερίδες σε τάπερ. Περιέχει σέλινο στο ζωμό.',NULL,3,3,'Κεντρική πύλη Πανεπιστημίου Πατρών, φυλάκιο',38.2848000,21.7820000,'2026-08-22 19:43:47','2026-08-22 13:43:47',NULL),(8,2,'Flow Φακές',NULL,NULL,2,1,'Εστία Α',38.2860000,21.7830000,'2026-08-22 16:20:17','2026-08-22 15:20:17',NULL),(9,2,'Flow Ομελέτα',NULL,NULL,1,0,'Βιβλιοθήκη',38.2878000,21.7852000,'2026-08-22 16:20:18','2026-08-22 15:20:18',NULL),(10,3,'Γλυκοπατάτα Με Κοτόπουλο',NULL,'uploads/34ac97da96beff4b.png',3,3,'Υγιεινό. Νόστιμο και Χορταστικό',38.2896000,21.7874000,'2026-08-29 15:32:00','2026-08-22 15:30:18',NULL),(11,11,'Μουσακάς φούρνου','Με κιμά, μελιτζάνα και μπεσαμέλ. Ζεστός μέχρι τις 21:00.',NULL,5,4,'Κτίριο Χημικών Μηχανικών, Παν. Πατρών (Ρίο), είσοδος Α',38.2910000,21.7905000,'2026-08-22 19:40:59','2026-08-22 12:40:59',NULL),(12,11,'Παστίτσιο','Κλασικό κυριακάτικο. Μερίδες σε πυρίμαχο τάπερ.',NULL,4,4,'Πλατεία Γεωργίου, στάση λεωφορείου',38.2466000,21.7350000,'2026-08-22 21:40:59','2026-08-22 14:40:59',NULL),(13,12,'Χορτόπιτα νηστίσιμη','Χωρίς τυρί. Σπανάκι, πράσο, άνηθος.',NULL,6,6,'Εστία Ρίου, πτέρυγα Β, ισόγειο',38.2952000,21.7888000,'2026-08-22 20:40:59','2026-08-22 13:40:59',NULL),(14,12,'Γεμιστά λαχανικών','Ντομάτα και πιπεριά, ρύζι και μυρωδικά. Vegan.',NULL,4,2,'Νότιο Πάρκο Πατρών, είσοδος Ακτής Δυμαίων',38.2392000,21.7338000,'2026-08-22 22:40:59','2026-08-22 11:40:59',NULL),(15,12,'Φαλάφελ με πίτα','Σπιτικά φαλάφελ, ταχίνι δίπλα. Δύο πίτες ανά μερίδα.',NULL,3,0,'Φοιτητική λέσχη Παν. Πατρών, ουρά αριστερά',38.2888000,21.7838000,'2026-08-22 17:40:59','2026-08-22 07:40:59',NULL),(16,13,'Σουβλάκι χοιρινό','Τρεις καλαμάκια, πίτα και ντομάτα. Καυτερή σως προαιρετικά.',NULL,8,5,'Κυλικείο Πολυτεχνικής Σχολής, πίσω αυλή',38.2918000,21.7945000,'2026-08-22 18:40:59','2026-08-22 13:40:59',NULL),(17,13,'Κοτόσουπα αυγολέμονο','Ζεστή κατσαρόλα. Περιέχει αυγό και σέλινο.',NULL,5,5,'Δωμάτιο 312, εστία Ρίου',38.2948000,21.7870000,'2026-08-22 23:40:59','2026-08-22 10:40:59',NULL),(18,14,'Ριζότο μανιταριών','Κρεμώδες, με παρμεζάνα. Μερίδα μεγάλο μπολ.',NULL,3,3,'Βιβλιοθήκη Παν. Πατρών, εξωτερικά τραπέζια',38.2883000,21.7855000,'2026-08-22 19:40:59','2026-08-22 14:40:59',NULL),(19,14,'Μπράουνις σοκολάτας','Γλυκό μετά τη διάλεξη. Περιέχει αλεύρι, αυγά, βούτυρο.',NULL,10,7,'Κτίριο Πολιτικών Μηχανικών, φουαγιέ',38.2922000,21.7935000,'2026-08-22 20:40:59','2026-08-22 09:40:59',NULL),(20,15,'Χωριάτικη σαλάτα','Ντομάτα, αγγούρι, φέτα, ελιά. Ιδανικό για καύσωνα.',NULL,4,4,'Πανεπιστημιούπολη Ρίου, σιντριβάνι κεντρικής πλατείας',38.2878000,21.7870000,'2026-08-22 18:40:59','2026-08-22 15:40:59',NULL),(21,15,'Ψάρι πλακί','Τσιπούρα φούρνου με ντομάτα και πατάτα.',NULL,2,2,'Μαρίνα Πατρών, προβλήτα 1',38.2506000,21.7368000,'2026-08-22 21:40:59','2026-08-22 12:40:59',NULL),(22,16,'Καρμπονάρα','Με αυγό και τυρί, χωρίς κρέμα. Φέρτε πιρούνι.',NULL,4,1,'Τμήμα Μηχ. Η/Υ & Πληροφορικής (CEID), αίθουσα Α1',38.2875000,21.7892000,'2026-08-22 19:40:59','2026-08-22 13:40:59',NULL),(23,16,'Κέικ πορτοκάλι','Νηστίσιμο, χωρίς αυγά. Κομμάτια σε σακουλάκι.',NULL,8,8,'Κεντρική είσοδος Πανεπιστημιούπολης Ρίου, φυλάκιο',38.2848000,21.7820000,'2026-08-23 00:40:59','2026-08-22 11:40:59',NULL),(24,17,'Τοστ γαλοπούλα-τυρί','Γρήγορο σνακ. Εξαντλήθηκαν.',NULL,6,0,'Κυλικείο Φυσικής, Παν. Πατρών, ταμείο 2',38.2905000,21.7918000,'2026-08-22 16:40:59','2026-08-22 05:40:59',NULL),(25,18,'Φακές με ρύζι','Νηστίσιμο πιάτο ημέρας, λάδι και ξίδι στο πλάι.',NULL,5,5,'Εστία Ρίου, είσοδος Γ',38.2955000,21.7895000,'2026-08-22 20:40:59','2026-08-22 14:40:59',NULL),(26,18,'Σπανακόρυζο','Λεμονάτο, με άνηθο. Μεγάλη μερίδα.',NULL,3,3,'Πλατεία Όλγας, παγκάκια',38.2494000,21.7386000,'2026-08-22 21:40:59','2026-08-22 13:40:59',NULL),(27,2,'Γιουβέτσι μοσχάρι','Κριθαράκι φούρνου. Μία κατσαρόλα ακόμα ζεστή.',NULL,4,3,'Κτίριο Μηχανολόγων, Παν. Πατρών, ισόγειο',38.2925000,21.7958000,'2026-08-22 20:41:00','2026-08-22 12:41:00',NULL),(28,3,'Κολοκυθόπιτα','Γλυκιά, με κανέλα. Κομμάτια για καφέ.',NULL,6,6,'Παραλία Ρίου, έξω τραπεζάκια δίπλα στο κάστρο',38.3020000,21.7835000,'2026-08-22 19:41:00','2026-08-22 13:41:00',NULL);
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
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ratings`
--

LOCK TABLES `ratings` WRITE;
/*!40000 ALTER TABLE `ratings` DISABLE KEYS */;
INSERT INTO `ratings` VALUES (1,1,5,'2026-08-22 15:20:18'),(2,5,5,'2026-08-21 22:41:00'),(3,6,4,'2026-08-22 00:41:00'),(4,8,5,'2026-08-22 06:41:00'),(5,9,3,'2026-08-22 08:41:00'),(6,11,2,'2026-08-22 10:41:00'),(7,14,5,'2026-08-22 03:41:00'),(8,15,4,'2026-08-22 04:41:00'),(9,16,4,'2026-08-22 09:41:00'),(10,20,5,'2026-08-22 07:41:00'),(11,21,4,'2026-08-22 13:41:00'),(12,4,4,'2026-08-22 15:53:25'),(13,3,1,'2026-08-22 16:04:53');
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
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `requests`
--

LOCK TABLES `requests` WRITE;
/*!40000 ALTER TABLE `requests` DISABLE KEYS */;
INSERT INTO `requests` VALUES (1,8,3,'picked_up','2026-08-22 15:20:17','2026-08-22 15:20:17','2026-08-22 15:20:18'),(2,9,3,'rejected','2026-08-22 15:20:18','2026-08-22 15:20:18',NULL),(3,3,3,'picked_up','2026-08-22 15:26:45','2026-08-22 16:04:30','2026-08-22 16:04:32'),(4,9,3,'picked_up','2026-08-22 15:26:49','2026-08-22 15:51:36','2026-08-22 15:53:10'),(5,11,13,'picked_up','2026-08-21 19:41:00','2026-08-21 19:41:00','2026-08-21 20:41:00'),(6,11,15,'picked_up','2026-08-21 21:41:00','2026-08-21 21:41:00','2026-08-21 22:41:00'),(7,12,3,'pending','2026-08-22 13:41:00',NULL,NULL),(8,13,17,'picked_up','2026-08-22 03:41:00','2026-08-22 03:41:00','2026-08-22 04:41:00'),(9,14,16,'picked_up','2026-08-22 05:41:00','2026-08-22 05:41:00','2026-08-22 06:41:00'),(10,14,18,'approved','2026-08-22 12:41:00','2026-08-22 12:41:00',NULL),(11,16,12,'picked_up','2026-08-22 07:41:00','2026-08-22 07:41:00','2026-08-22 08:41:00'),(12,16,14,'pending','2026-08-22 14:41:00',NULL,NULL),(13,18,2,'rejected','2026-08-22 09:41:00','2026-08-22 09:41:00',NULL),(14,19,13,'picked_up','2026-08-22 00:41:00','2026-08-22 00:41:00','2026-08-22 01:41:00'),(15,19,18,'picked_up','2026-08-22 01:41:00','2026-08-22 01:41:00','2026-08-22 02:41:00'),(16,22,15,'picked_up','2026-08-22 06:41:00','2026-08-22 06:41:00','2026-08-22 07:41:00'),(17,22,11,'approved','2026-08-22 13:41:00','2026-08-22 13:41:00',NULL),(18,20,17,'no_show','2026-08-22 08:41:00','2026-08-22 08:41:00',NULL),(19,25,14,'pending','2026-08-22 14:41:00',NULL,NULL),(20,27,12,'picked_up','2026-08-22 04:41:00','2026-08-22 04:41:00','2026-08-22 05:41:00'),(21,28,11,'picked_up','2026-08-22 10:41:00','2026-08-22 10:41:00','2026-08-22 11:41:00');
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
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Διαχειριστής UniBite','admin@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',5,'2026-08-22 13:43:47'),(2,'Νίκος Παπαδόπουλος','cook@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',12,'2026-08-22 13:43:47'),(3,'Μαρία Κωνσταντίνου','student@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',3,'2026-08-22 13:43:47'),(6,'EIRINI ROUCHOTA','irene.rouh@gmail.com','$2y$10$V.clm7ig4Bs5BY9bmQtYnOAmMgAtWZDXBPvtlH6eHeRpm04SRE4Ka','student',5,'2026-08-22 14:55:05'),(11,'Γιώργος Αντωνίου','giorgos@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',7,'2026-08-08 15:40:59'),(12,'Ελένη Δημητρίου','eleni@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',6,'2026-08-09 15:40:59'),(13,'Κώστας Βασιλείου','kostas@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',4,'2026-08-10 15:40:59'),(14,'Αλεξάνδρα Νικολάου','alexandra@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',7,'2026-08-11 15:40:59'),(15,'Πέτρος Ιωάννου','petros@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',3,'2026-08-12 15:40:59'),(16,'Σοφία Γεωργίου','sofia@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',6,'2026-08-13 15:40:59'),(17,'Δημήτρης Χατζής','dimitris@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',2,'2026-08-14 15:40:59'),(18,'Άννα Παππά','anna@unibite.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student',3,'2026-08-15 15:40:59');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'unibite'
--

--
-- Dumping routines for database 'unibite'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-08-22 16:09:54
