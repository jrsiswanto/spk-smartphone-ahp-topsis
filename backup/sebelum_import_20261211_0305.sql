-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: db_spk_smartphone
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
-- Table structure for table `account_verification_tokens`
--

DROP TABLE IF EXISTS `account_verification_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `account_verification_tokens` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `idx_verify_user_expiry` (`user_id`,`expires_at`),
  CONSTRAINT `fk_verify_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `account_verification_tokens`
--

LOCK TABLES `account_verification_tokens` WRITE;
/*!40000 ALTER TABLE `account_verification_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `account_verification_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ahp_bobot`
--

DROP TABLE IF EXISTS `ahp_bobot`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ahp_bobot` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `kriteria_id` int(11) NOT NULL,
  `bobot` decimal(10,6) NOT NULL,
  `lambda_max` decimal(10,6) NOT NULL,
  `ci` decimal(10,6) NOT NULL,
  `cr` decimal(10,6) NOT NULL,
  `status` enum('konsisten','tidak_konsisten','kedaluwarsa') NOT NULL DEFAULT 'konsisten',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unik_user_krit` (`user_id`,`kriteria_id`),
  KEY `kriteria_id` (`kriteria_id`),
  CONSTRAINT `ahp_bobot_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ahp_bobot_ibfk_2` FOREIGN KEY (`kriteria_id`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ahp_bobot`
--

LOCK TABLES `ahp_bobot` WRITE;
/*!40000 ALTER TABLE `ahp_bobot` DISABLE KEYS */;
INSERT INTO `ahp_bobot` VALUES (41,2,1,0.350396,7.197278,0.032880,0.024909,'konsisten','2026-12-05 16:15:02'),(42,2,2,0.237473,7.197278,0.032880,0.024909,'konsisten','2026-12-05 16:15:02'),(43,2,3,0.105558,7.197278,0.032880,0.024909,'konsisten','2026-12-05 16:15:02'),(44,2,4,0.069645,7.197278,0.032880,0.024909,'konsisten','2026-12-05 16:15:02'),(45,2,5,0.158966,7.197278,0.032880,0.024909,'konsisten','2026-12-05 16:15:02'),(46,2,6,0.046163,7.197278,0.032880,0.024909,'konsisten','2026-12-05 16:15:02'),(47,2,10,0.031798,7.197278,0.032880,0.024909,'konsisten','2026-12-05 16:15:02');
/*!40000 ALTER TABLE `ahp_bobot` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ahp_perbandingan`
--

DROP TABLE IF EXISTS `ahp_perbandingan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ahp_perbandingan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `kriteria_i` int(11) NOT NULL,
  `kriteria_j` int(11) NOT NULL,
  `nilai` decimal(10,4) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unik_user_pair` (`user_id`,`kriteria_i`,`kriteria_j`),
  KEY `kriteria_i` (`kriteria_i`),
  KEY `kriteria_j` (`kriteria_j`),
  CONSTRAINT `ahp_perbandingan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ahp_perbandingan_ibfk_2` FOREIGN KEY (`kriteria_i`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ahp_perbandingan_ibfk_3` FOREIGN KEY (`kriteria_j`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=318 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ahp_perbandingan`
--

LOCK TABLES `ahp_perbandingan` WRITE;
/*!40000 ALTER TABLE `ahp_perbandingan` DISABLE KEYS */;
INSERT INTO `ahp_perbandingan` VALUES (269,2,1,1,1.0000),(270,2,1,2,2.0000),(271,2,1,3,4.0000),(272,2,1,4,5.0000),(273,2,1,5,3.0000),(274,2,1,6,6.0000),(275,2,1,10,7.0000),(276,2,2,1,0.5000),(277,2,2,2,1.0000),(278,2,2,3,3.0000),(279,2,2,4,4.0000),(280,2,2,5,2.0000),(281,2,2,6,5.0000),(282,2,2,10,6.0000),(283,2,3,1,0.2500),(284,2,3,2,0.3333),(285,2,3,3,1.0000),(286,2,3,4,2.0000),(287,2,3,5,0.5000),(288,2,3,6,3.0000),(289,2,3,10,4.0000),(290,2,4,1,0.2000),(291,2,4,2,0.2500),(292,2,4,3,0.5000),(293,2,4,4,1.0000),(294,2,4,5,0.3333),(295,2,4,6,2.0000),(296,2,4,10,3.0000),(297,2,5,1,0.3333),(298,2,5,2,0.5000),(299,2,5,3,2.0000),(300,2,5,4,3.0000),(301,2,5,5,1.0000),(302,2,5,6,4.0000),(303,2,5,10,5.0000),(304,2,6,1,0.1667),(305,2,6,2,0.2000),(306,2,6,3,0.3333),(307,2,6,4,0.5000),(308,2,6,5,0.2500),(309,2,6,6,1.0000),(310,2,6,10,2.0000),(311,2,10,1,0.1429),(312,2,10,2,0.1667),(313,2,10,3,0.2500),(314,2,10,4,0.3333),(315,2,10,5,0.2000),(316,2,10,6,0.5000),(317,2,10,10,1.0000);
/*!40000 ALTER TABLE `ahp_perbandingan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alternatif`
--

DROP TABLE IF EXISTS `alternatif`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `alternatif` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(10) NOT NULL,
  `merek` varchar(50) NOT NULL,
  `model` varchar(100) NOT NULL,
  `chipset` varchar(100) NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `tahun_rilis` int(11) NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alternatif`
--

LOCK TABLES `alternatif` WRITE;
/*!40000 ALTER TABLE `alternatif` DISABLE KEYS */;
INSERT INTO `alternatif` VALUES (1,'A01','Apple','iPhone 16 128GB','A17 Bionic',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(2,'A02','Apple','iPhone 16 256GB','A17 Bionic',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(3,'A03','Apple','iPhone 16 512GB','A17 Bionic',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(4,'A04','Apple','iPhone 16 Plus 128GB','A18',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(5,'A05','Apple','iPhone 16 Plus 256GB','A18',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(6,'A06','Apple','iPhone 16 Plus 512GB','A18',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(7,'A07','Apple','iPhone 16 Pro 128GB','A18 Pro',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(8,'A08','Apple','iPhone 16 Pro 256GB','A18 Pro',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(9,'A09','Apple','iPhone 16 Pro 512GB','A18 Pro',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(10,'A10','Apple','iPhone 16 Pro Max 128GB','A18 Pro',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(11,'A11','Samsung','Galaxy S24 Ultra 128GB','Snapdragon 8 Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(12,'A12','Samsung','Galaxy S24 Ultra 256GB','Snapdragon 8 Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(13,'A13','Samsung','Galaxy S24+ 128GB','Exynos 2400',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(14,'A14','Samsung','Galaxy S24+ 256GB','Exynos 2400',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(15,'A15','Samsung','Galaxy S24 128GB','Exynos 2400',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(16,'A16','Samsung','Galaxy S24 256GB','Exynos 2400',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(17,'A17','Samsung','Galaxy A55 5G 128GB','Exynos 1480',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(18,'A18','Samsung','Galaxy A35 5G 128GB','Exynos 1380',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(19,'A19','Samsung','Galaxy A25 5G 128GB','Exynos 1280',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(20,'A20','Samsung','Galaxy A15 5G 128GB','Dimensity 6100+',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(21,'A21','OnePlus','OnePlus 12 256GB','Snapdragon 8 Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(22,'A22','OnePlus','OnePlus 12 512GB','Snapdragon 8 Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(23,'A23','OnePlus','OnePlus 12R 128GB','Snapdragon 8 Gen 2',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(24,'A24','OnePlus','OnePlus 12R 256GB','Snapdragon 8 Gen 2',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(25,'A25','OnePlus','OnePlus Nord 4 128GB','Snapdragon 7+ Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(26,'A26','OnePlus','OnePlus Nord 4 256GB','Snapdragon 7+ Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(27,'A27','OnePlus','OnePlus Nord CE 4 128GB','Snapdragon 7 Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(28,'A28','OnePlus','OnePlus Nord CE 4 256GB','Snapdragon 7 Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(29,'A29','OnePlus','OnePlus Nord CE 4 Lite 128GB','Snapdragon 695',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(30,'A30','OnePlus','OnePlus Nord CE 4 Lite 256GB','Snapdragon 695',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(31,'A31','Vivo','Vivo X100 Pro 512GB','Dimensity 9300',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(32,'A32','Vivo','Vivo X100 256GB','Dimensity 9300',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(33,'A33','Vivo','Vivo V30 Pro 512GB','Dimensity 8200',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(34,'A34','Vivo','Vivo V30 256GB','Snapdragon 7 Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(35,'A35','Vivo','Vivo V30e 256GB','Snapdragon 6 Gen 1',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(36,'A36','Vivo','Vivo T3 5G 128GB','Dimensity 7200',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(37,'A37','Vivo','Vivo T3x 5G 128GB','Snapdragon 6 Gen 1',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(38,'A38','Vivo','Vivo Y200e 5G 128GB','Snapdragon 4 Gen 2',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(39,'A39','Vivo','Vivo Y28 5G 128GB','Dimensity 6020',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(40,'A40','Vivo','Vivo Y18 64GB','Helio G85',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(41,'A41','Xiaomi','Xiaomi 14 Ultra 512GB','Snapdragon 8 Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(42,'A42','Xiaomi','Xiaomi 14 512GB','Snapdragon 8 Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(43,'A43','Xiaomi','Redmi Note 13 Pro+ 256GB','Dimensity 7200-Ultra',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(44,'A44','Xiaomi','Redmi Note 13 Pro 128GB','Snapdragon 7s Gen 2',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(45,'A45','Xiaomi','Redmi Note 13 5G 128GB','Dimensity 6080',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(46,'A46','Xiaomi','Poco F6 Pro 512GB','Snapdragon 8 Gen 2',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(47,'A47','Xiaomi','Poco F6 256GB','Snapdragon 8s Gen 3',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(48,'A48','Xiaomi','Poco X6 Pro 256GB','Dimensity 8300-Ultra',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(49,'A49','Xiaomi','Poco X6 256GB','Snapdragon 7s Gen 2',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(50,'A50','Xiaomi','Poco M6 Pro 256GB','Helio G99-Ultra',NULL,2024,1,'2026-12-04 16:31:13','2026-12-04 16:31:13');
/*!40000 ALTER TABLE `alternatif` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hasil_ranking`
--

DROP TABLE IF EXISTS `hasil_ranking`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hasil_ranking` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `perhitungan_id` int(11) NOT NULL,
  `alternatif_id` int(11) NOT NULL,
  `d_plus` decimal(12,6) NOT NULL,
  `d_minus` decimal(12,6) NOT NULL,
  `nilai_v` decimal(12,6) NOT NULL,
  `peringkat` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `perhitungan_id` (`perhitungan_id`),
  KEY `alternatif_id` (`alternatif_id`),
  CONSTRAINT `hasil_ranking_ibfk_1` FOREIGN KEY (`perhitungan_id`) REFERENCES `perhitungan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hasil_ranking_ibfk_2` FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=293 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hasil_ranking`
--

LOCK TABLES `hasil_ranking` WRITE;
/*!40000 ALTER TABLE `hasil_ranking` DISABLE KEYS */;
INSERT INTO `hasil_ranking` VALUES (124,7,44,0.045068,0.061335,0.576441,1),(125,7,43,0.049452,0.057163,0.536159,2),(126,7,45,0.061140,0.048572,0.442722,3),(127,7,50,0.063383,0.050269,0.442307,4),(128,7,24,0.070962,0.052342,0.424496,5),(129,7,37,0.072441,0.049733,0.407064,6),(130,7,36,0.066452,0.042827,0.391905,7),(131,7,29,0.066664,0.042562,0.389669,8),(132,7,49,0.063302,0.040026,0.387365,9),(133,7,38,0.067191,0.042342,0.386570,10),(134,7,26,0.062100,0.038626,0.383479,11),(135,7,20,0.073351,0.044247,0.376258,12),(136,7,30,0.067389,0.038017,0.360672,13),(137,7,27,0.067326,0.036102,0.349055,14),(138,7,48,0.064837,0.033952,0.343680,15),(139,7,46,0.068170,0.034453,0.335727,16),(140,7,28,0.068136,0.033227,0.327806,17),(141,7,35,0.069024,0.030808,0.308599,18),(142,7,47,0.069764,0.030146,0.301731,19),(143,7,25,0.069507,0.029906,0.300829,20),(144,7,19,0.075399,0.030235,0.286224,21),(145,7,18,0.070820,0.026317,0.270929,22),(146,7,34,0.072277,0.023448,0.244954,23),(147,7,23,0.076336,0.019656,0.204769,24),(148,7,17,0.074545,0.018919,0.202420,25),(149,7,33,0.078305,0.015997,0.169631,26),(150,8,44,0.029320,0.068246,0.699486,1),(151,8,45,0.046419,0.038765,0.455068,2),(152,8,50,0.062458,0.039521,0.387538,3),(153,8,37,0.067959,0.037972,0.358464,4),(154,8,36,0.067793,0.029414,0.302595,5),(155,8,29,0.068172,0.028675,0.296086,6),(156,8,20,0.069610,0.029160,0.295234,7),(157,8,49,0.063007,0.026073,0.292694,8),(158,8,38,0.068984,0.028154,0.289840,9),(159,8,48,0.066818,0.022624,0.252944,10),(160,8,30,0.069828,0.022880,0.246798,11),(161,8,27,0.070200,0.022779,0.244989,12),(162,8,47,0.075488,0.022179,0.227089,13),(163,8,25,0.075119,0.021614,0.223443,14),(164,8,28,0.072012,0.020619,0.222591,15),(165,8,35,0.073670,0.016885,0.186461,16),(166,8,19,0.074727,0.008733,0.104639,17),(167,9,50,0.055680,0.076008,0.577183,1),(168,9,36,0.055810,0.064410,0.535770,2),(169,9,29,0.057066,0.063853,0.528064,3),(170,9,38,0.057657,0.063731,0.525020,4),(171,9,44,0.053845,0.057317,0.515614,5),(172,9,49,0.055970,0.059495,0.515265,6),(173,9,30,0.059081,0.056524,0.488943,7),(174,9,27,0.059150,0.053198,0.473509,8),(175,9,48,0.059969,0.049358,0.451474,9),(176,9,28,0.061342,0.048476,0.441422,10),(177,9,26,0.057214,0.042714,0.427449,11),(178,9,43,0.062231,0.045775,0.423817,12),(179,9,35,0.063555,0.044664,0.412719,13),(180,9,47,0.064932,0.043388,0.400555,14),(181,9,25,0.064941,0.042824,0.397387,15),(182,9,24,0.081110,0.049343,0.378244,16),(183,9,18,0.067414,0.037525,0.357585,17),(184,9,46,0.071275,0.033288,0.318355,18),(185,9,34,0.071202,0.032295,0.312040,19),(186,9,17,0.076512,0.024399,0.241790,20),(187,9,23,0.081321,0.024498,0.231505,21),(188,9,33,0.085196,0.018131,0.175468,22),(189,10,50,0.053257,0.074014,0.581546,1),(190,10,37,0.061811,0.073532,0.543299,2),(191,10,36,0.053381,0.062976,0.541230,3),(192,10,29,0.054497,0.062460,0.534041,4),(193,10,38,0.055125,0.062350,0.530753,5),(194,10,45,0.059529,0.066952,0.529347,6),(195,10,49,0.053587,0.058320,0.521146,7),(196,10,44,0.051864,0.055889,0.518680,8),(197,10,20,0.063166,0.066114,0.511400,9),(198,10,30,0.056453,0.055526,0.495857,10),(199,10,27,0.056566,0.052349,0.480642,11),(200,10,26,0.054740,0.047723,0.465758,12),(201,10,48,0.057496,0.048716,0.458666,13),(202,10,28,0.058691,0.047908,0.449426,14),(203,10,43,0.059961,0.044938,0.428392,15),(204,10,24,0.077870,0.057537,0.424920,16),(205,10,35,0.060810,0.044377,0.421889,17),(206,10,47,0.062236,0.043103,0.409187,18),(207,10,25,0.062187,0.042590,0.406483,19),(208,10,19,0.068445,0.045084,0.397111,20),(209,10,46,0.068409,0.040142,0.369799,21),(210,10,18,0.064614,0.037754,0.368803,22),(211,10,34,0.068294,0.032918,0.325237,23),(212,10,17,0.073422,0.025890,0.260692,24),(213,10,23,0.078034,0.025837,0.248739,25),(214,10,33,0.081819,0.020490,0.200275,26),(215,11,50,0.053257,0.074014,0.581546,1),(216,11,37,0.061811,0.073532,0.543299,2),(217,11,36,0.053381,0.062976,0.541230,3),(218,11,29,0.054497,0.062460,0.534041,4),(219,11,38,0.055125,0.062350,0.530753,5),(220,11,45,0.059529,0.066952,0.529347,6),(221,11,49,0.053587,0.058320,0.521146,7),(222,11,44,0.051864,0.055889,0.518680,8),(223,11,20,0.063166,0.066114,0.511400,9),(224,11,30,0.056453,0.055526,0.495857,10),(225,11,27,0.056566,0.052349,0.480642,11),(226,11,26,0.054740,0.047723,0.465758,12),(227,11,48,0.057496,0.048716,0.458666,13),(228,11,28,0.058691,0.047908,0.449426,14),(229,11,43,0.059961,0.044938,0.428392,15),(230,11,24,0.077870,0.057537,0.424920,16),(231,11,35,0.060810,0.044377,0.421889,17),(232,11,47,0.062236,0.043103,0.409187,18),(233,11,25,0.062187,0.042590,0.406483,19),(234,11,19,0.068445,0.045084,0.397111,20),(235,11,46,0.068409,0.040142,0.369799,21),(236,11,18,0.064614,0.037754,0.368803,22),(237,11,34,0.068294,0.032918,0.325237,23),(238,11,17,0.073422,0.025890,0.260692,24),(239,11,23,0.078034,0.025837,0.248739,25),(240,11,33,0.081819,0.020490,0.200275,26),(241,12,50,0.053257,0.074014,0.581546,1),(242,12,37,0.061811,0.073532,0.543299,2),(243,12,36,0.053381,0.062976,0.541230,3),(244,12,29,0.054497,0.062460,0.534041,4),(245,12,38,0.055125,0.062350,0.530753,5),(246,12,45,0.059529,0.066952,0.529347,6),(247,12,49,0.053587,0.058320,0.521146,7),(248,12,44,0.051864,0.055889,0.518680,8),(249,12,20,0.063166,0.066114,0.511400,9),(250,12,30,0.056453,0.055526,0.495857,10),(251,12,27,0.056566,0.052349,0.480642,11),(252,12,26,0.054740,0.047723,0.465758,12),(253,12,48,0.057496,0.048716,0.458666,13),(254,12,28,0.058691,0.047908,0.449426,14),(255,12,43,0.059961,0.044938,0.428392,15),(256,12,24,0.077870,0.057537,0.424920,16),(257,12,35,0.060810,0.044377,0.421889,17),(258,12,47,0.062236,0.043103,0.409187,18),(259,12,25,0.062187,0.042590,0.406483,19),(260,12,19,0.068445,0.045084,0.397111,20),(261,12,46,0.068409,0.040142,0.369799,21),(262,12,18,0.064614,0.037754,0.368803,22),(263,12,34,0.068294,0.032918,0.325237,23),(264,12,17,0.073422,0.025890,0.260692,24),(265,12,23,0.078034,0.025837,0.248739,25),(266,12,33,0.081819,0.020490,0.200275,26),(267,13,50,0.053257,0.074014,0.581546,1),(268,13,37,0.061811,0.073532,0.543299,2),(269,13,36,0.053381,0.062976,0.541230,3),(270,13,29,0.054497,0.062460,0.534041,4),(271,13,38,0.055125,0.062350,0.530753,5),(272,13,45,0.059529,0.066952,0.529347,6),(273,13,49,0.053587,0.058320,0.521146,7),(274,13,44,0.051864,0.055889,0.518680,8),(275,13,20,0.063166,0.066114,0.511400,9),(276,13,30,0.056453,0.055526,0.495857,10),(277,13,27,0.056566,0.052349,0.480642,11),(278,13,26,0.054740,0.047723,0.465758,12),(279,13,48,0.057496,0.048716,0.458666,13),(280,13,28,0.058691,0.047908,0.449426,14),(281,13,43,0.059961,0.044938,0.428392,15),(282,13,24,0.077870,0.057537,0.424920,16),(283,13,35,0.060810,0.044377,0.421889,17),(284,13,47,0.062236,0.043103,0.409187,18),(285,13,25,0.062187,0.042590,0.406483,19),(286,13,19,0.068445,0.045084,0.397111,20),(287,13,46,0.068409,0.040142,0.369799,21),(288,13,18,0.064614,0.037754,0.368803,22),(289,13,34,0.068294,0.032918,0.325237,23),(290,13,17,0.073422,0.025890,0.260692,24),(291,13,23,0.078034,0.025837,0.248739,25),(292,13,33,0.081819,0.020490,0.200275,26);
/*!40000 ALTER TABLE `hasil_ranking` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kriteria`
--

DROP TABLE IF EXISTS `kriteria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kriteria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jenis` enum('benefit','cost') NOT NULL,
  `satuan` varchar(30) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kriteria`
--

LOCK TABLES `kriteria` WRITE;
/*!40000 ALTER TABLE `kriteria` DISABLE KEYS */;
INSERT INTO `kriteria` VALUES (1,'C1','Harga','cost','Rupiah','Harga peluncuran smartphone dalam Rupiah (semakin murah semakin baik)',1,'2026-12-04 16:31:13','2026-12-05 14:32:18'),(2,'C2','RAM','benefit','GB','Kapasitas memori RAM perangkat (semakin besar semakin baik)',1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(3,'C3','Baterai','benefit','mAh','Kapasitas daya baterai (semakin besar semakin tahan lama)',1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(4,'C4','Kamera','benefit','MP','Resolusi kamera utama belakang (semakin tinggi semakin baik)',1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(5,'C5','Prosesor','benefit','Skor','Skor performa chipset/prosesor skala 1-100',1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(6,'C6','Berat','cost','Gram','Bobot fisik perangkat dalam gram (semakin ringan semakin nyaman)',1,'2026-12-04 16:31:13','2026-12-04 16:31:13'),(10,'C7','gerak','benefit','Hz','ada',1,'2026-12-04 18:48:26','2026-12-04 18:48:26');
/*!40000 ALTER TABLE `kriteria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `idx_reset_user_expiry` (`user_id`,`expires_at`),
  CONSTRAINT `password_reset_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penilaian`
--

DROP TABLE IF EXISTS `penilaian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penilaian` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `alternatif_id` int(11) NOT NULL,
  `kriteria_id` int(11) NOT NULL,
  `nilai` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unik_alt_krit` (`alternatif_id`,`kriteria_id`),
  KEY `kriteria_id` (`kriteria_id`),
  CONSTRAINT `penilaian_ibfk_1` FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE,
  CONSTRAINT `penilaian_ibfk_2` FOREIGN KEY (`kriteria_id`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=742 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penilaian`
--

LOCK TABLES `penilaian` WRITE;
/*!40000 ALTER TABLE `penilaian` DISABLE KEYS */;
INSERT INTO `penilaian` VALUES (1,1,1,13299833.33),(2,1,2,6.00),(3,1,3,3600.00),(4,1,4,48.00),(5,1,5,90.00),(6,1,6,174.00),(7,2,1,14133166.67),(8,2,2,6.00),(9,2,3,3600.00),(10,2,4,48.00),(11,2,5,90.00),(12,2,6,174.00),(13,3,1,15799833.33),(14,3,2,6.00),(15,3,3,3600.00),(16,3,4,48.00),(17,3,5,90.00),(18,3,6,174.00),(19,4,1,14966500.00),(20,4,2,6.00),(21,4,3,4000.00),(22,4,4,48.00),(23,4,5,94.00),(24,4,6,203.00),(25,5,1,15799833.33),(26,5,2,6.00),(27,5,3,4000.00),(28,5,4,48.00),(29,5,5,94.00),(30,5,6,203.00),(31,6,1,17466500.00),(32,6,2,6.00),(33,6,3,4000.00),(34,6,4,48.00),(35,6,5,94.00),(36,6,6,203.00),(37,7,1,16633166.67),(38,7,2,6.00),(39,7,3,4400.00),(40,7,4,48.00),(41,7,5,98.00),(42,7,6,206.00),(43,8,1,17466500.00),(44,8,2,8.00),(45,8,3,4400.00),(46,8,4,48.00),(47,8,5,98.00),(48,8,6,206.00),(49,9,1,19133166.67),(50,9,2,8.00),(51,9,3,4400.00),(52,9,4,48.00),(53,9,5,98.00),(54,9,6,206.00),(55,10,1,18299833.33),(56,10,2,8.00),(57,10,3,4500.00),(58,10,4,48.00),(59,10,5,98.00),(60,10,6,240.00),(61,11,1,19999833.33),(62,11,2,12.00),(63,11,3,5000.00),(64,11,4,200.00),(65,11,5,95.00),(66,11,6,234.00),(67,12,1,21666500.00),(68,12,2,12.00),(69,12,3,5000.00),(70,12,4,200.00),(71,12,5,95.00),(72,12,6,234.00),(73,13,1,16666500.00),(74,13,2,8.00),(75,13,3,4800.00),(76,13,4,50.00),(77,13,5,88.00),(78,13,6,196.00),(79,14,1,18333166.67),(80,14,2,8.00),(81,14,3,4800.00),(82,14,4,50.00),(83,14,5,88.00),(84,14,6,196.00),(85,15,1,13333166.67),(86,15,2,8.00),(87,15,3,4000.00),(88,15,4,50.00),(89,15,5,88.00),(90,15,6,168.00),(91,16,1,14999833.33),(92,16,2,8.00),(93,16,3,4000.00),(94,16,4,50.00),(95,16,5,88.00),(96,16,6,168.00),(97,17,1,6166500.00),(98,17,2,8.00),(99,17,3,5000.00),(100,17,4,50.00),(101,17,5,68.00),(102,17,6,213.00),(103,18,1,5166500.00),(104,18,2,8.00),(105,18,3,5000.00),(106,18,4,50.00),(107,18,5,62.00),(108,18,6,209.00),(109,19,1,4499833.33),(110,19,2,6.00),(111,19,3,5000.00),(112,19,4,50.00),(113,19,5,56.00),(114,19,6,197.00),(115,20,1,2999833.33),(116,20,2,6.00),(117,20,3,5000.00),(118,20,4,50.00),(119,20,5,52.00),(120,20,6,200.00),(121,21,1,10833166.67),(122,21,2,12.00),(123,21,3,5400.00),(124,21,4,50.00),(125,21,5,95.00),(126,21,6,220.00),(127,22,1,11666500.00),(128,22,2,16.00),(129,22,3,5400.00),(130,22,4,50.00),(131,22,5,95.00),(132,22,6,220.00),(133,23,1,6666500.00),(134,23,2,8.00),(135,23,3,5500.00),(136,23,4,50.00),(137,23,5,87.00),(138,23,6,207.00),(139,24,1,7666500.00),(140,24,2,16.00),(141,24,3,5500.00),(142,24,4,50.00),(143,24,5,87.00),(144,24,6,207.00),(145,25,1,4999833.33),(146,25,2,8.00),(147,25,3,5500.00),(148,25,4,50.00),(149,25,5,82.00),(150,25,6,199.00),(151,26,1,5499833.33),(152,26,2,12.00),(153,26,3,5500.00),(154,26,4,50.00),(155,26,5,82.00),(156,26,6,199.00),(157,27,1,4166500.00),(158,27,2,8.00),(159,27,3,5500.00),(160,27,4,50.00),(161,27,5,74.00),(162,27,6,186.00),(163,28,1,4499833.33),(164,28,2,8.00),(165,28,3,5500.00),(166,28,4,50.00),(167,28,5,74.00),(168,28,6,186.00),(169,29,1,3333166.67),(170,29,2,8.00),(171,29,3,5500.00),(172,29,4,50.00),(173,29,5,54.00),(174,29,6,191.00),(175,30,1,3833166.67),(176,30,2,8.00),(177,30,3,5500.00),(178,30,4,50.00),(179,30,5,54.00),(180,30,6,191.00),(181,31,1,14999833.33),(182,31,2,16.00),(183,31,3,5400.00),(184,31,4,50.00),(185,31,5,93.00),(186,31,6,225.00),(187,32,1,10666500.00),(188,32,2,12.00),(189,32,3,5000.00),(190,32,4,50.00),(191,32,5,93.00),(192,32,6,206.00),(193,33,1,6999833.33),(194,33,2,8.00),(195,33,3,5000.00),(196,33,4,50.00),(197,33,5,78.00),(198,33,6,188.00),(199,34,1,5666500.00),(200,34,2,8.00),(201,34,3,5000.00),(202,34,4,50.00),(203,34,5,74.00),(204,34,6,186.00),(205,35,1,4666500.00),(206,35,2,8.00),(207,35,3,5500.00),(208,35,4,50.00),(209,35,5,60.00),(210,35,6,188.00),(211,36,1,3333166.67),(212,36,2,8.00),(213,36,3,5000.00),(214,36,4,50.00),(215,36,5,66.00),(216,36,6,188.00),(217,37,1,2499833.33),(218,37,2,6.00),(219,37,3,6000.00),(220,37,4,50.00),(221,37,5,60.00),(222,37,6,199.00),(223,38,1,3333166.67),(224,38,2,8.00),(225,38,3,5000.00),(226,38,4,50.00),(227,38,5,50.00),(228,38,6,191.00),(229,39,1,2333166.67),(230,39,2,4.00),(231,39,3,5000.00),(232,39,4,50.00),(233,39,5,48.00),(234,39,6,186.00),(235,40,1,1499833.33),(236,40,2,4.00),(237,40,3,5000.00),(238,40,4,50.00),(239,40,5,44.00),(240,40,6,185.00),(241,41,1,16666500.00),(242,41,2,16.00),(243,41,3,5000.00),(244,41,4,50.00),(245,41,5,95.00),(246,41,6,220.00),(247,42,1,11666500.00),(248,42,2,12.00),(249,42,3,4610.00),(250,42,4,50.00),(251,42,5,95.00),(252,42,6,193.00),(253,43,1,5333166.67),(254,43,2,8.00),(255,43,3,5000.00),(256,43,4,200.00),(257,43,5,68.00),(258,43,6,204.00),(259,44,1,4333166.67),(260,44,2,8.00),(261,44,3,5100.00),(262,44,4,200.00),(263,44,5,64.00),(264,44,6,187.00),(265,45,1,2999833.33),(266,45,2,6.00),(267,45,3,5000.00),(268,45,4,108.00),(269,45,5,52.00),(270,45,6,173.00),(271,46,1,6666500.00),(272,46,2,12.00),(273,46,3,5000.00),(274,46,4,50.00),(275,46,5,87.00),(276,46,6,209.00),(277,47,1,4999833.33),(278,47,2,8.00),(279,47,3,5000.00),(280,47,4,50.00),(281,47,5,85.00),(282,47,6,179.00),(283,48,1,4499833.33),(284,48,2,8.00),(285,48,3,5000.00),(286,48,4,64.00),(287,48,5,80.00),(288,48,6,186.00),(289,49,1,3666500.00),(290,49,2,8.00),(291,49,3,5100.00),(292,49,4,64.00),(293,49,5,64.00),(294,49,6,181.00),(295,50,1,2499833.33),(296,50,2,8.00),(297,50,3,5000.00),(298,50,4,64.00),(299,50,5,46.00),(300,50,6,179.00),(468,1,10,60.00),(469,2,10,60.00),(470,3,10,60.00),(471,4,10,60.00),(472,5,10,60.00),(473,6,10,60.00),(474,7,10,120.00),(475,8,10,120.00),(476,9,10,120.00),(477,10,10,120.00),(478,11,10,120.00),(479,12,10,120.00),(480,13,10,120.00),(481,14,10,120.00),(482,15,10,120.00),(483,16,10,120.00),(484,17,10,120.00),(485,18,10,120.00),(486,19,10,120.00),(487,20,10,90.00),(488,21,10,120.00),(489,22,10,120.00),(490,23,10,120.00),(491,24,10,120.00),(492,25,10,120.00),(493,26,10,120.00),(494,27,10,120.00),(495,28,10,120.00),(496,29,10,120.00),(497,30,10,120.00),(498,31,10,120.00),(499,32,10,120.00),(500,33,10,120.00),(501,34,10,120.00),(502,35,10,120.00),(503,36,10,120.00),(504,37,10,120.00),(505,38,10,120.00),(506,39,10,90.00),(507,40,10,90.00),(508,41,10,120.00),(509,42,10,120.00),(510,43,10,120.00),(511,44,10,120.00),(512,45,10,120.00),(513,46,10,120.00),(514,47,10,120.00),(515,48,10,120.00),(516,49,10,120.00),(517,50,10,120.00);
/*!40000 ALTER TABLE `penilaian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perhitungan`
--

DROP TABLE IF EXISTS `perhitungan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `perhitungan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `tanggal` datetime DEFAULT current_timestamp(),
  `filter_json` text DEFAULT NULL,
  `bobot_json` text NOT NULL,
  `jumlah_alternatif` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `perhitungan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perhitungan`
--

LOCK TABLES `perhitungan` WRITE;
/*!40000 ALTER TABLE `perhitungan` DISABLE KEYS */;
INSERT INTO `perhitungan` VALUES (7,2,'2026-12-05 23:03:01','{\"max_harga\":10000000,\"min_ram\":6,\"min_baterai\":4000,\"merek\":null}','{\"cr\":0.00681,\"ci\":0.008989,\"lambda_max\":7.053936,\"kriteria\":[{\"id\":1,\"kode\":\"C1\",\"nama\":\"Harga\",\"jenis\":\"cost\",\"satuan\":\"Rupiah\",\"bobot\":0.234441},{\"id\":2,\"kode\":\"C2\",\"nama\":\"RAM\",\"jenis\":\"benefit\",\"satuan\":\"GB\",\"bobot\":0.220122},{\"id\":3,\"kode\":\"C3\",\"nama\":\"Baterai\",\"jenis\":\"benefit\",\"satuan\":\"mAh\",\"bobot\":0.196587},{\"id\":4,\"kode\":\"C4\",\"nama\":\"Kamera\",\"jenis\":\"benefit\",\"satuan\":\"MP\",\"bobot\":0.133962},{\"id\":5,\"kode\":\"C5\",\"nama\":\"Prosesor\",\"jenis\":\"benefit\",\"satuan\":\"Skor\",\"bobot\":0.114669},{\"id\":6,\"kode\":\"C6\",\"nama\":\"Berat\",\"jenis\":\"cost\",\"satuan\":\"Gram\",\"bobot\":0.064896},{\"id\":10,\"kode\":\"C7\",\"nama\":\"gerak\",\"jenis\":\"benefit\",\"satuan\":\"Hz\",\"bobot\":0.035323}]}',26),(8,2,'2026-12-05 23:03:27','{\"max_harga\":5000000,\"min_ram\":6,\"min_baterai\":2000,\"merek\":null}','{\"cr\":0.00681,\"ci\":0.008989,\"lambda_max\":7.053936,\"kriteria\":[{\"id\":1,\"kode\":\"C1\",\"nama\":\"Harga\",\"jenis\":\"cost\",\"satuan\":\"Rupiah\",\"bobot\":0.234441},{\"id\":2,\"kode\":\"C2\",\"nama\":\"RAM\",\"jenis\":\"benefit\",\"satuan\":\"GB\",\"bobot\":0.220122},{\"id\":3,\"kode\":\"C3\",\"nama\":\"Baterai\",\"jenis\":\"benefit\",\"satuan\":\"mAh\",\"bobot\":0.196587},{\"id\":4,\"kode\":\"C4\",\"nama\":\"Kamera\",\"jenis\":\"benefit\",\"satuan\":\"MP\",\"bobot\":0.133962},{\"id\":5,\"kode\":\"C5\",\"nama\":\"Prosesor\",\"jenis\":\"benefit\",\"satuan\":\"Skor\",\"bobot\":0.114669},{\"id\":6,\"kode\":\"C6\",\"nama\":\"Berat\",\"jenis\":\"cost\",\"satuan\":\"Gram\",\"bobot\":0.064896},{\"id\":10,\"kode\":\"C7\",\"nama\":\"gerak\",\"jenis\":\"benefit\",\"satuan\":\"Hz\",\"bobot\":0.035323}]}',17),(9,2,'2026-12-05 23:23:14','{\"max_harga\":8000000,\"min_ram\":8,\"min_baterai\":4000,\"merek\":null}','{\"cr\":0.024909,\"ci\":0.03288,\"lambda_max\":7.197278,\"kriteria\":[{\"id\":1,\"kode\":\"C1\",\"nama\":\"Harga\",\"jenis\":\"cost\",\"satuan\":\"Rupiah\",\"bobot\":0.350396},{\"id\":2,\"kode\":\"C2\",\"nama\":\"RAM\",\"jenis\":\"benefit\",\"satuan\":\"GB\",\"bobot\":0.237473},{\"id\":3,\"kode\":\"C3\",\"nama\":\"Baterai\",\"jenis\":\"benefit\",\"satuan\":\"mAh\",\"bobot\":0.105558},{\"id\":4,\"kode\":\"C4\",\"nama\":\"Kamera\",\"jenis\":\"benefit\",\"satuan\":\"MP\",\"bobot\":0.069645},{\"id\":5,\"kode\":\"C5\",\"nama\":\"Prosesor\",\"jenis\":\"benefit\",\"satuan\":\"Skor\",\"bobot\":0.158966},{\"id\":6,\"kode\":\"C6\",\"nama\":\"Berat\",\"jenis\":\"cost\",\"satuan\":\"Gram\",\"bobot\":0.046163},{\"id\":10,\"kode\":\"C7\",\"nama\":\"gerak\",\"jenis\":\"benefit\",\"satuan\":\"Hz\",\"bobot\":0.031798}]}',22),(10,2,'2026-12-05 23:33:09','{\"max_harga\":10000000,\"min_ram\":6,\"min_baterai\":4000,\"merek\":null}','{\"cr\":0.024909,\"ci\":0.03288,\"lambda_max\":7.197278,\"kriteria\":[{\"id\":1,\"kode\":\"C1\",\"nama\":\"Harga\",\"jenis\":\"cost\",\"satuan\":\"Rupiah\",\"bobot\":0.350396},{\"id\":2,\"kode\":\"C2\",\"nama\":\"RAM\",\"jenis\":\"benefit\",\"satuan\":\"GB\",\"bobot\":0.237473},{\"id\":3,\"kode\":\"C3\",\"nama\":\"Baterai\",\"jenis\":\"benefit\",\"satuan\":\"mAh\",\"bobot\":0.105558},{\"id\":4,\"kode\":\"C4\",\"nama\":\"Kamera\",\"jenis\":\"benefit\",\"satuan\":\"MP\",\"bobot\":0.069645},{\"id\":5,\"kode\":\"C5\",\"nama\":\"Prosesor\",\"jenis\":\"benefit\",\"satuan\":\"Skor\",\"bobot\":0.158966},{\"id\":6,\"kode\":\"C6\",\"nama\":\"Berat\",\"jenis\":\"cost\",\"satuan\":\"Gram\",\"bobot\":0.046163},{\"id\":10,\"kode\":\"C7\",\"nama\":\"gerak\",\"jenis\":\"benefit\",\"satuan\":\"Hz\",\"bobot\":0.031798}]}',26),(11,2,'2026-12-07 20:29:17','{\"max_harga\":10000000,\"min_ram\":6,\"min_baterai\":4000,\"merek\":null}','{\"cr\":0.024909,\"ci\":0.03288,\"lambda_max\":7.197278,\"kriteria\":[{\"id\":1,\"kode\":\"C1\",\"nama\":\"Harga\",\"jenis\":\"cost\",\"satuan\":\"Rupiah\",\"bobot\":0.350396},{\"id\":2,\"kode\":\"C2\",\"nama\":\"RAM\",\"jenis\":\"benefit\",\"satuan\":\"GB\",\"bobot\":0.237473},{\"id\":3,\"kode\":\"C3\",\"nama\":\"Baterai\",\"jenis\":\"benefit\",\"satuan\":\"mAh\",\"bobot\":0.105558},{\"id\":4,\"kode\":\"C4\",\"nama\":\"Kamera\",\"jenis\":\"benefit\",\"satuan\":\"MP\",\"bobot\":0.069645},{\"id\":5,\"kode\":\"C5\",\"nama\":\"Prosesor\",\"jenis\":\"benefit\",\"satuan\":\"Skor\",\"bobot\":0.158966},{\"id\":6,\"kode\":\"C6\",\"nama\":\"Berat\",\"jenis\":\"cost\",\"satuan\":\"Gram\",\"bobot\":0.046163},{\"id\":10,\"kode\":\"C7\",\"nama\":\"gerak\",\"jenis\":\"benefit\",\"satuan\":\"Hz\",\"bobot\":0.031798}]}',26),(12,2,'2026-12-07 23:15:40','{\"max_harga\":10000000,\"min_ram\":6,\"min_baterai\":4000,\"merek\":null}','{\"cr\":0.024909,\"ci\":0.03288,\"lambda_max\":7.197278,\"kriteria\":[{\"id\":1,\"kode\":\"C1\",\"nama\":\"Harga\",\"jenis\":\"cost\",\"satuan\":\"Rupiah\",\"bobot\":0.350396},{\"id\":2,\"kode\":\"C2\",\"nama\":\"RAM\",\"jenis\":\"benefit\",\"satuan\":\"GB\",\"bobot\":0.237473},{\"id\":3,\"kode\":\"C3\",\"nama\":\"Baterai\",\"jenis\":\"benefit\",\"satuan\":\"mAh\",\"bobot\":0.105558},{\"id\":4,\"kode\":\"C4\",\"nama\":\"Kamera\",\"jenis\":\"benefit\",\"satuan\":\"MP\",\"bobot\":0.069645},{\"id\":5,\"kode\":\"C5\",\"nama\":\"Prosesor\",\"jenis\":\"benefit\",\"satuan\":\"Skor\",\"bobot\":0.158966},{\"id\":6,\"kode\":\"C6\",\"nama\":\"Berat\",\"jenis\":\"cost\",\"satuan\":\"Gram\",\"bobot\":0.046163},{\"id\":10,\"kode\":\"C7\",\"nama\":\"gerak\",\"jenis\":\"benefit\",\"satuan\":\"Hz\",\"bobot\":0.031798}]}',26),(13,2,'2026-12-09 10:35:52','{\"max_harga\":10000000,\"min_ram\":6,\"min_baterai\":4000,\"merek\":null}','{\"cr\":0.024909,\"ci\":0.03288,\"lambda_max\":7.197278,\"kriteria\":[{\"id\":1,\"kode\":\"C1\",\"nama\":\"Harga\",\"jenis\":\"cost\",\"satuan\":\"Rupiah\",\"bobot\":0.350396},{\"id\":2,\"kode\":\"C2\",\"nama\":\"RAM\",\"jenis\":\"benefit\",\"satuan\":\"GB\",\"bobot\":0.237473},{\"id\":3,\"kode\":\"C3\",\"nama\":\"Baterai\",\"jenis\":\"benefit\",\"satuan\":\"mAh\",\"bobot\":0.105558},{\"id\":4,\"kode\":\"C4\",\"nama\":\"Kamera\",\"jenis\":\"benefit\",\"satuan\":\"MP\",\"bobot\":0.069645},{\"id\":5,\"kode\":\"C5\",\"nama\":\"Prosesor\",\"jenis\":\"benefit\",\"satuan\":\"Skor\",\"bobot\":0.158966},{\"id\":6,\"kode\":\"C6\",\"nama\":\"Berat\",\"jenis\":\"cost\",\"satuan\":\"Gram\",\"bobot\":0.046163},{\"id\":10,\"kode\":\"C7\",\"nama\":\"gerak\",\"jenis\":\"benefit\",\"satuan\":\"Hz\",\"bobot\":0.031798}]}',26);
/*!40000 ALTER TABLE `perhitungan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','pengguna') NOT NULL DEFAULT 'pengguna',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `api_token` varchar(128) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `email_verified` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Administrator SPK','admin@spk.test','$2y$12$T2HghzhvLPaZW.3o4Ljuau2gouX2iOMfZ4Kk.rgLdtHBJxqMZkN7i','admin',1,NULL,'2026-12-04 16:31:13','2026-12-10 19:45:53',1),(2,'leli','user@spk.test','$2y$12$nAmYPXX4OYje8H/ajzH8hOH9mETNvCAZJYEZei2EgsviVvmeeHXv2','pengguna',1,'9c79275d24670c7334688e22a872bd8da9f0b89dca95a814493e87a4e7a6eb16','2026-12-04 16:31:13','2026-12-10 19:46:01',1);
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

-- Dump completed on 2026-12-11  3:05:23
