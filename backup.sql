-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: pjbl_umi_store
-- ------------------------------------------------------
-- Server version	8.4.3

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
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
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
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
-- Table structure for table `cart_items`
--

DROP TABLE IF EXISTS `cart_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cart_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `size` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `color` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `selected` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cart_items_user_id_product_id_size_color_unique` (`user_id`,`product_id`,`size`,`color`),
  KEY `cart_items_product_id_foreign` (`product_id`),
  CONSTRAINT `cart_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cart_items_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cart_items`
--

LOCK TABLES `cart_items` WRITE;
/*!40000 ALTER TABLE `cart_items` DISABLE KEYS */;
INSERT INTO `cart_items` VALUES (3,2,2,'L','Abu - abu',1,1,'2026-11-30 06:40:29','2026-12-01 05:05:57');
/*!40000 ALTER TABLE `cart_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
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
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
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
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_09_22_123229_add_role_to_users_table',1),(5,'2026_09_22_130000_create_store_tables',1),(6,'2026_09_22_130001_add_customer_fields_to_users',1),(7,'2026_09_22_211049_add_status_to_users_table',1),(8,'2026_09_23_090000_add_admin_fields_to_products_table',1),(9,'2026_09_23_090100_create_product_variants_table',1),(10,'2026_09_23_090200_create_product_photos_table',1),(11,'2026_10_19_000000_add_admin_backend_support',1),(12,'2026_11_12_000000_add_details_to_products_table',1),(13,'2026_11_12_000100_update_product_categories',1),(14,'2026_11_12_100000_add_address_details_to_users_table',1),(15,'2026_11_12_110000_add_profile_fields_to_users_table',1),(16,'2026_11_12_120000_create_cart_items_table',1),(17,'2026_11_12_130000_merge_owner_role_into_admin',1),(18,'2026_11_12_132353_add_slug_to_products_table',1),(19,'2026_11_24_084018_add_checkout_fields_to_users_and_orders',1),(20,'2026_11_25_100000_add_buyer_fields_to_returns_table',1),(21,'2026_11_28_135413_add_refund_fields_to_orders_table',1),(22,'2026_11_28_142333_add_refund_bank_to_orders_table',1),(23,'2026_11_30_002827_add_auto_accept_fields_to_orders_table',2),(24,'2026_11_30_011354_add_google_id_to_users_table',3);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` int unsigned NOT NULL,
  `quantity` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (1,1,1,'CELANA PENDEK BASIC DRAWSRING','L','Hitam',59000,1,'2026-11-30 05:44:10','2026-11-30 05:44:10'),(2,2,1,'CELANA PENDEK BASIC DRAWSRING','L','Hitam',59000,1,'2026-11-30 05:45:01','2026-11-30 05:45:01'),(3,3,2,'KAOS WANITA STRIPE HENLEY','L','Abu - abu',69000,1,'2026-11-30 06:17:19','2026-11-30 06:17:19'),(4,4,2,'KAOS WANITA STRIPE HENLEY','L','Abu - abu',69000,1,'2026-11-30 06:47:53','2026-11-30 06:47:53'),(5,5,2,'KAOS WANITA STRIPE HENLEY','L','Biru',69000,1,'2026-12-01 04:51:13','2026-12-01 04:51:13'),(6,6,2,'KAOS WANITA STRIPE HENLEY','L','Biru',69000,1,'2026-12-01 04:51:42','2026-12-01 04:51:42'),(7,7,2,'KAOS WANITA STRIPE HENLEY','L','Abu - abu',69000,1,'2026-12-01 05:06:58','2026-12-01 05:06:58');
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `order_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtotal` int unsigned NOT NULL,
  `shipping_cost` int unsigned NOT NULL DEFAULT '0',
  `total` int unsigned NOT NULL,
  `shipping_method` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `midtrans_order_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `receiver_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `area` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `destination_id` bigint unsigned DEFAULT NULL,
  `payment_method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `courier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `komerce_order_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reject_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reject_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `ready_at` timestamp NULL DEFAULT NULL,
  `shipped_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `shipping_etd` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `snap_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refund_reference` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refunded_at` timestamp NULL DEFAULT NULL,
  `refund_bank_name` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refund_bank_account` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refund_bank_holder` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_number_unique` (`order_number`),
  UNIQUE KEY `orders_midtrans_order_id_unique` (`midtrans_order_id`),
  KEY `orders_user_id_foreign` (`user_id`),
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,2,'UMI-20261130124410-CZ2I',59000,36000,95000,'delivery','Jl. Kenangan','1234567890','paid','done','UMI-0321e379-6ecd-4bc0-be86-70cfad2caaef','2026-11-30 05:45:19','2026-11-30 05:47:46','2026-11-30 05:44:10','2026-11-30 05:47:46','ella natasya','KEDIRI, KEDIRI, LOMBOK BARAT, NUSA TENGGARA BARAT (NTB), 83362',762,'bank_transfer','JNE REG','JNE261130391284',NULL,NULL,NULL,'2026-11-30 05:45:19','2026-11-30 05:46:43','2026-11-30 05:47:36','2026-11-30 05:47:46',NULL,'4 hari','a55a5f98-62dd-463d-b19e-0a74438a3930',NULL,NULL,NULL,NULL,NULL),(2,2,'UMI-20261130124501-XCDB',59000,36000,95000,'delivery','Jl. Kenangan','1234567890','cancelled','cancelled','UMI-e1830597-c562-448d-8705-72f23de323ce',NULL,NULL,'2026-11-30 05:45:01','2026-11-30 05:45:07','ella natasya','KEDIRI, KEDIRI, LOMBOK BARAT, NUSA TENGGARA BARAT (NTB), 83362',762,NULL,'JNE REG',NULL,NULL,'other','Pembayaran dibatalkan pembeli',NULL,NULL,NULL,NULL,'2026-11-30 05:45:07','4 hari','0a67cf51-9685-4127-8c8b-9029fccd4484',NULL,NULL,NULL,NULL,NULL),(3,2,'UMI-20261130131717-IN1Y',69000,36000,105000,'delivery','Jl. Kenangan','1234567890','paid','done','UMI-cc574c3f-e39d-4dd3-8f75-2f7d85d999e7','2026-11-30 06:17:51','2026-11-30 06:19:39','2026-11-30 06:17:19','2026-11-30 06:19:39','ella natasya','KEDIRI, KEDIRI, LOMBOK BARAT, NUSA TENGGARA BARAT (NTB), 83362',762,'bank_transfer','JNE REG','JNE261130166651',NULL,NULL,NULL,'2026-11-30 06:17:51','2026-11-30 06:19:01','2026-11-30 06:19:29','2026-11-30 06:19:39',NULL,'4 hari','72364f9f-8ed0-4dda-bebb-b5c879349516',NULL,NULL,NULL,NULL,NULL),(4,2,'UMI-20261130134753-OHFL',69000,36000,105000,'delivery','Jl. Kenangan','1234567890','cancelled','cancelled','UMI-730eb398-c972-4658-90b6-1c31a36e9bf7',NULL,NULL,'2026-11-30 06:47:53','2026-11-30 06:48:36','ella natasya','KEDIRI, KEDIRI, LOMBOK BARAT, NUSA TENGGARA BARAT (NTB), 83362',762,'bank_transfer','JNE REG',NULL,NULL,'other','Pembayaran cancel (Midtrans)',NULL,NULL,NULL,NULL,'2026-11-30 06:48:36','4 hari','4d77911a-3536-4bb2-a8d1-fe6e585ff5b9',NULL,NULL,NULL,NULL,NULL),(5,2,'UMI-20261201115113-U0DX',69000,36000,105000,'delivery','Jl. Kenangan','1234567890','cancelled','cancelled','UMI-1f05deef-f1e2-40ef-bd72-d11dffdb037a',NULL,NULL,'2026-12-01 04:51:13','2026-12-01 04:51:24','ella natasya','KEDIRI, KEDIRI, LOMBOK BARAT, NUSA TENGGARA BARAT (NTB), 83362',762,NULL,'JNE REG',NULL,NULL,'other','Pembayaran dibatalkan pembeli',NULL,NULL,NULL,NULL,'2026-12-01 04:51:24','4 hari','7171ce7a-75a3-4444-af36-e5136360dfdb',NULL,NULL,NULL,NULL,NULL),(6,2,'UMI-20261201115142-IZD7',69000,36000,105000,'delivery','Jl. Kenangan','1234567890','paid','done','UMI-f925b3b9-107f-4100-9b19-5a0a1ebe5086','2026-12-01 04:53:14','2026-12-01 04:55:41','2026-12-01 04:51:42','2026-12-01 04:55:41','ella natasya','KEDIRI, KEDIRI, LOMBOK BARAT, NUSA TENGGARA BARAT (NTB), 83362',762,'bank_transfer','JNE REG','JNE261201567425',NULL,NULL,NULL,'2026-12-01 04:53:14','2026-12-01 04:54:40','2026-12-01 04:55:24','2026-12-01 04:55:41',NULL,'4 hari','5cdd0c67-de6f-48eb-949f-894d1c4900a3',NULL,NULL,NULL,NULL,NULL),(7,2,'UMI-20261201120658-S5HL',69000,36000,105000,'delivery','Jl. Kenangan','1234567890','cancelled','cancelled','UMI-c9286645-8f5d-40b4-a407-b95b607f3138',NULL,NULL,'2026-12-01 05:06:58','2026-12-01 05:07:07','ella natasya','KEDIRI, KEDIRI, LOMBOK BARAT, NUSA TENGGARA BARAT (NTB), 83362',762,NULL,'JNE REG',NULL,NULL,'other','Pembayaran dibatalkan pembeli',NULL,NULL,NULL,NULL,'2026-12-01 05:07:07','4 hari','326851d3-b739-4b6a-a97d-14c0411f77ad',NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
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
-- Table structure for table `product_photos`
--

DROP TABLE IF EXISTS `product_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_photos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_photos_product_id_foreign` (`product_id`),
  CONSTRAINT `product_photos_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_photos`
--

LOCK TABLES `product_photos` WRITE;
/*!40000 ALTER TABLE `product_photos` DISABLE KEYS */;
INSERT INTO `product_photos` VALUES (1,1,'products/d5QWjnVtdhXzMn1MeUPCXbT7YeAdg9SEecorf1b7.jpg','celana',1,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(2,1,'products/YZX6Cv5Pi67iscDSHHVcRiwv9pgYBrz9AQMNGQ1v.jpg','Hitam',2,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(3,1,'products/4ykbbhk1ZgAUWBn6GtDIhSIOdz3bIs8IfgcdOl4M.jpg','Putih',3,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(4,1,'products/TDvNKWr8aJzCMxk0UBBRzqiqM3Ujg5HzgR47cixi.jpg','Abu - abu',4,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(5,2,'products/eRYoC2rtS1GFXnxeUaNwLE8p1ApmaZdPNuGoyNXz.jpg','crop',1,'2026-11-29 19:24:41','2026-11-29 19:24:41'),(6,2,'products/WEOfnNH2Wfkrt1u3KkJD9daOp7kVHCKAziu8Am8w.jpg','Biru',2,'2026-11-29 19:24:41','2026-11-29 19:24:41'),(7,2,'products/6lTPJWiOUc4iPeg9AGKrR1Sqam5CN36qy4l2soUp.jpg','Abu - abu',3,'2026-11-29 19:24:41','2026-11-29 19:24:41'),(8,2,'products/54VmNW61gUTBZqRNSO8iQz6gINz4oSoYXCLfgIra.jpg','Pink',4,'2026-11-29 19:24:41','2026-11-29 19:24:41'),(9,3,'products/FBghssNdyWU1Uu229WwtvKYaEa4GlfrCwwLwU5QB.jpg','dress',1,'2026-11-29 19:30:40','2026-11-29 19:30:40'),(10,3,'products/3GgVgNPDBgde9EKE6aR0EFtrfxKxzjQvo3zos3BD.jpg','dress_blkg',2,'2026-11-29 19:30:40','2026-11-29 19:30:40'),(11,3,'products/DWlcov2v7wAmY7sHFnf1VmTfFi5z3biYdUuSSrZl.jpg','Putih',3,'2026-11-29 19:30:40','2026-11-29 19:30:40'),(12,4,'products/KPQvewBS0rIj3LKltlpeeaCjlKOqqBGCRqFV2bX4.jpg','hoodie',1,'2026-11-29 19:36:15','2026-11-29 19:36:15'),(13,4,'products/rXXaWso5Xp4qCaIPKj2S6VPD1kxvhcbwA6Nz7Crt.jpg','Hitam',2,'2026-11-29 19:36:15','2026-11-29 19:36:15'),(14,4,'products/i8koKMs5cxFWtZxCU7mxE4wrYtufmaCuoH05B9wj.jpg','Cream',3,'2026-11-29 19:36:15','2026-11-29 19:36:15'),(15,4,'products/QoMahbM1EmQ7tomqRawCjhIwmDrj9vqoFLBRpQJE.jpg','Abu - abu',4,'2026-11-29 19:36:15','2026-11-29 19:36:15');
/*!40000 ALTER TABLE `product_photos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_variants`
--

DROP TABLE IF EXISTS `product_variants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_variants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `color` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sku` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_price` bigint unsigned NOT NULL DEFAULT '0',
  `stock` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_variants_product_id_foreign` (`product_id`),
  CONSTRAINT `product_variants_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_variants`
--

LOCK TABLES `product_variants` WRITE;
/*!40000 ALTER TABLE `product_variants` DISABLE KEYS */;
INSERT INTO `product_variants` VALUES (1,1,'Hitam','M','CLN-001-HIT-M',0,10,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(2,1,'Hitam','L','CLN-001-HIT-L',0,9,'2026-11-29 19:13:06','2026-11-30 05:45:07'),(3,1,'Hitam','XL','CLN-001-HIT-XL',0,10,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(4,1,'Putih','M','CLN-001-PUT-M',0,10,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(5,1,'Putih','L','CLN-001-PUT-L',0,10,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(6,1,'Putih','XL','CLN-001-PUT-XL',0,10,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(7,1,'Abu - abu','M','CLN-001-A-A-M',0,10,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(8,1,'Abu - abu','L','CLN-001-A-A-L',0,10,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(9,1,'Abu - abu','XL','CLN-001-A-A-XL',0,10,'2026-11-29 19:13:06','2026-11-29 19:13:06'),(10,2,'Biru','M','KWS-002-BIR-M',0,10,'2026-11-29 19:24:41','2026-11-29 19:24:41'),(11,2,'Biru','L','KWS-002-BIR-L',0,9,'2026-11-29 19:24:41','2026-12-01 04:51:42'),(12,2,'Abu - abu','M','KWS-002-A-A-M',0,10,'2026-11-29 19:24:41','2026-11-29 19:24:41'),(13,2,'Abu - abu','L','KWS-002-A-A-L',0,10,'2026-11-29 19:24:41','2026-12-01 05:07:07'),(14,2,'Pink','M','KWS-002-PIN-M',0,10,'2026-11-29 19:24:41','2026-11-29 19:24:41'),(15,2,'Pink','L','KWS-002-PIN-L',0,10,'2026-11-29 19:24:41','2026-11-29 19:24:41'),(16,3,'Putih','S','DRS-003-PUT-S',0,10,'2026-11-29 19:30:40','2026-11-29 19:30:40'),(17,3,'Putih','M','DRS-003-PUT-M',0,10,'2026-11-29 19:30:40','2026-11-29 19:30:40'),(18,3,'Putih','L','DRS-003-PUT-L',0,10,'2026-11-29 19:30:40','2026-11-29 19:30:40'),(19,3,'Putih','XL','DRS-003-PUT-XL',0,10,'2026-11-29 19:30:40','2026-11-29 19:30:40'),(20,4,'Hitam','All Size','HOD-004-HIT-ALLSIZE',0,10,'2026-11-29 19:36:15','2026-11-29 19:36:15'),(21,4,'Cream','All Size','HOD-004-CRE-ALLSIZE',0,10,'2026-11-29 19:36:15','2026-11-29 19:36:15'),(22,4,'Abu - abu','All Size','HOD-004-A-A-ALLSIZE',0,10,'2026-11-29 19:36:15','2026-11-29 19:36:15');
/*!40000 ALTER TABLE `product_variants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` int unsigned NOT NULL,
  `cost_price` int unsigned DEFAULT NULL,
  `promo_price` int unsigned DEFAULT NULL,
  `stock` int unsigned NOT NULL DEFAULT '0',
  `stock_alert` int unsigned NOT NULL DEFAULT '5',
  `readiness` enum('ready','po') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ready',
  `weight` int unsigned NOT NULL DEFAULT '0',
  `length` int unsigned DEFAULT NULL,
  `width` int unsigned DEFAULT NULL,
  `height` int unsigned DEFAULT NULL,
  `couriers` json DEFAULT NULL,
  `variants_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `description` text COLLATE utf8mb4_unicode_ci,
  `details` json DEFAULT NULL,
  `material` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sizes` json DEFAULT NULL,
  `colors` json DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `featured` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_slug_unique` (`slug`),
  UNIQUE KEY `products_sku_unique` (`sku`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'CELANA PENDEK BASIC DRAWSRING','celana-pendek-basic-drawsring','CLN-001','Celana','Daily Essentials',59000,40000,NULL,89,5,'ready',250,25,20,3,'[\"reguler\"]',1,'Celana pendek casual dengan desain minimalis, dilengkapi pinggang karet elastis dan tali serut. Memiliki potongan relaxed yang nyaman untuk aktivitas sehari-hari, olahraga ringan, maupun bersantai.','{\"care\": [\"Cuci dengan warna senada.\", \"Gunakan deterjen lembut.\", \"Hindari pemutih.\", \"Jangan gunakan pengering suhu tinggi.\"], \"lead\": \"Celana pendek casual dengan desain minimalis, dilengkapi pinggang karet elastis dan tali serut. Memiliki potongan relaxed yang nyaman untuk aktivitas sehari-hari, olahraga ringan, maupun bersantai.\", \"specs\": [{\"label\": \"Bahan Utama\", \"value\": \"Cotton Fleece Blend\"}, {\"label\": \"Potongan\", \"value\": \"Relaxed Fit\"}, {\"label\": \"Ketebalan\", \"value\": \"Medium\"}], \"advantages\": [\"Pinggang elastis dan fleksibel.\", \"Tali serut yang dapat disesuaikan.\", \"Desain minimalis dan timeless.\", \"Nyaman digunakan sehari-hari.\", \"Mudah dipadukan dengan berbagai atasan.\"], \"size_chart\": {\"rows\": [[\"M\", \"68-88\", \"104\", \"48-55 kg\"], [\"L\", \"72-92\", \"108\", \"55-63 kg\"], [\"XL\", \"76-100\", \"112\", \"63-72 kg\"]], \"headers\": [\"Ukuran\", \"Lingkar Pinggang(cm)\", \"Lingkar Pingggul\", \"Rekomendasi BB\"]}}','Cotton Fleece Blend','[\"M\", \"L\", \"XL\"]','[{\"hex\": \"#000000\", \"name\": \"Hitam\"}, {\"hex\": \"#ffffff\", \"name\": \"Putih\"}, {\"hex\": \"#dedede\", \"name\": \"Abu - abu\"}]','products/d5QWjnVtdhXzMn1MeUPCXbT7YeAdg9SEecorf1b7.jpg',1,0,'2026-11-29 19:13:06','2026-11-30 05:45:07'),(2,'KAOS WANITA STRIPE HENLEY','kaos-wanita-stripe-henley','KWS-002','Kaos','Soft Casual',69000,48000,NULL,59,5,'ready',180,25,20,3,'[\"jne\"]',1,'Kaos wanita lengan pendek dengan motif garis horizontal, detail kerah scoop neck, dan kancing depan. Memiliki desain feminin dengan siluet mengikuti bentuk tubuh sehingga cocok untuk gaya casual sehari-hari.','{\"care\": [\"Cuci menggunakan air dingin.\", \"Balik pakaian sebelum dicuci.\", \"Hindari pemutih.\", \"Jangan diperas terlalu kuat.\", \"Setrika dengan suhu rendah.\"], \"lead\": \"Kaos wanita lengan pendek dengan motif garis horizontal, detail kerah scoop neck, dan kancing depan. Memiliki desain feminin dengan siluet mengikuti bentuk tubuh sehingga cocok untuk gaya casual sehari-hari.\", \"specs\": [{\"label\": \"Bahan Utama\", \"value\": \"Cotton Rib Spandex\"}, {\"label\": \"Potongan\", \"value\": \"Slim Fit\"}, {\"label\": \"Ketebalan\", \"value\": \"Medium\"}], \"advantages\": [\"Motif garis yang stylish.\", \"Bahan fleksibel dan nyaman.\", \"Detail kancing depan.\", \"Potongan feminin.\", \"Mudah dipadukan dengan jeans dan rok.\"], \"size_chart\": {\"rows\": [[\"M\", \"86\", \"54\", \"45–52 kg\"], [\"L\", \"90\", \"56\", \"52–58 kg\"]], \"headers\": [\"Ukuran\", \"Lingkar Dada (cm)\", \"Panjang Baju (cm)\", \"Rekomendasi BB\"]}}','Cotton Rib Spandex','[\"M\", \"L\"]','[{\"hex\": \"#a5b1ee\", \"name\": \"Biru\"}, {\"hex\": \"#d1d1d1\", \"name\": \"Abu - abu\"}, {\"hex\": \"#cb7c7c\", \"name\": \"Pink\"}]','products/eRYoC2rtS1GFXnxeUaNwLE8p1ApmaZdPNuGoyNXz.jpg',1,0,'2026-11-29 19:24:41','2026-12-01 05:07:07'),(3,'WHITE PUFF SLEEVE MIDI DRESS','white-puff-sleeve-midi-dress','DRS-003','Dress','Feminine Collection',129000,100000,NULL,40,5,'ready',350,30,25,4,'[\"jne\"]',1,'Dress wanita warna putih dengan detail puff sleeve, bagian dada bertekstur smocked, dan rok midi berpotongan flare bertingkat. Memberikan tampilan feminin, anggun, dan elegan untuk acara casual maupun semi-formal.','{\"care\": [\"Cuci dengan mode lembut.\", \"Gunakan deterjen khusus pakaian putih.\", \"Hindari pemutih berlebihan.\", \"Jangan diperas terlalu kuat.\", \"Setrika dengan suhu rendah.\"], \"lead\": \"Dress wanita warna putih dengan detail puff sleeve, bagian dada bertekstur smocked, dan rok midi berpotongan flare bertingkat. Memberikan tampilan feminin, anggun, dan elegan untuk acara casual maupun semi-formal.\", \"specs\": [{\"label\": \"Bahan Utama\", \"value\": \"Cotton Dobby\"}, {\"label\": \"Potongan\", \"value\": \"Fit and Flare\"}, {\"label\": \"Ketebalan\", \"value\": \"Medium\"}], \"advantages\": [\"Detail puff sleeve yang feminin.\", \"Bagian dada smocked dan fleksibel.\", \"Rok flare yang flowy.\", \"Model midi yang elegan.\", \"Cocok untuk acara casual maupun semi-formal.\"], \"size_chart\": {\"rows\": [[\"S\", \"84\", \"68–76\", \"115\", \"40–48 kg\"], [\"M\", \"88\", \"72–80\", \"117\", \"48–55 kg\"], [\"L\", \"94\", \"78–86\", \"119\", \"55–63 kg\"], [\"XL\", \"100\", \"84–92\", \"121\", \"63–70 kg\"]], \"headers\": [\"Ukuran\", \"Lingkar Dada (cm)\", \"Lingkar Pinggang\", \"Panjang DressBB\", \"Rekomendasi BB\"]}}','Cotton Dobby','[\"S\", \"M\", \"L\", \"XL\"]','[{\"hex\": \"#ffffff\", \"name\": \"Putih\"}]','products/FBghssNdyWU1Uu229WwtvKYaEa4GlfrCwwLwU5QB.jpg',1,0,'2026-11-29 19:30:40','2026-11-29 19:30:40'),(4,'BASIC OVERSIZED HOODIE','basic-oversized-hoodie','HOD-004','Hoodie','Essential Streetwear',99000,80000,NULL,30,5,'ready',650,35,28,7,'[\"jne\"]',1,'Hoodie polos dengan desain minimalis dan potongan oversized. Dilengkapi tudung kepala, kantong depan model kangaroo pocket, serta lengan panjang dengan manset rib. Cocok untuk gaya casual dan streetwear.','{\"care\": [\"Cuci dengan air dingin.\", \"Balik pakaian sebelum dicuci.\", \"Hindari pemutih.\", \"Jangan gunakan pengering suhu tinggi.\", \"Setrika dari bagian dalam dengan suhu rendah.\"], \"lead\": \"Hoodie polos dengan desain minimalis dan potongan oversized. Dilengkapi tudung kepala, kantong depan model kangaroo pocket, serta lengan panjang dengan manset rib. Cocok untuk gaya casual dan streetwear.\", \"specs\": [{\"label\": \"Bahan Utama\", \"value\": \"Cotton Fleece\"}, {\"label\": \"Potongan\", \"value\": \"Oversized Fit\"}, {\"label\": \"Ketebalan\", \"value\": \"Medium\"}], \"advantages\": [\"Model oversized yang nyaman.\", \"Tudung kepala dengan desain simpel.\", \"Kantong depan multifungsi.\", \"Bahan lembut dan hangat.\", \"Cocok digunakan sebagai outfit unisex.\"], \"size_chart\": {\"rows\": [[\"All Size\", \"110\", \"68\", \"61\", \"45-65 KG\"]], \"headers\": [\"Ukuran\", \"Lingkar Dada (cm)\", \"Panjang Baju (cm)\", \"Panjang Lengan\", \"Rekomendasi BB\"]}}','Cotton Fleece','[\"All Size\"]','[{\"hex\": \"#000000\", \"name\": \"Hitam\"}, {\"hex\": \"#f4e2c3\", \"name\": \"Cream\"}, {\"hex\": \"#bfbfbf\", \"name\": \"Abu - abu\"}]','products/KPQvewBS0rIj3LKltlpeeaCjlKOqqBGCRqFV2bX4.jpg',1,0,'2026-11-29 19:36:15','2026-11-29 19:36:15');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `returns`
--

DROP TABLE IF EXISTS `returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `returns` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `refund_amount` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `size` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `resolution` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cost_bearer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `exchange_to` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `courier_back` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_back` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reject_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admin_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qc_result` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `offer_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `offer_value` int unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `arrived_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `photos` json DEFAULT NULL,
  `return_method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_account` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_holder` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `offer_response` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `offer_responded_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `returns_user_id_foreign` (`user_id`),
  KEY `returns_order_id_foreign` (`order_id`),
  KEY `returns_product_id_foreign` (`product_id`),
  CONSTRAINT `returns_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `returns_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `returns_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `returns`
--

LOCK TABLES `returns` WRITE;
/*!40000 ALTER TABLE `returns` DISABLE KEYS */;
INSERT INTO `returns` VALUES (1,2,3,2,'size','qwertyuiopqwertyuiop','uploads/returns/4d310a78-5f0d-46fb-801d-7f205890607e.png','done',69000,'2026-11-30 06:22:31','2026-11-30 06:25:56','L','Abu - abu',1,'refund','buyer',NULL,NULL,NULL,NULL,NULL,'ok','1234567890',NULL,NULL,'2026-11-30 06:23:43','2026-11-30 06:25:45','2026-11-30 06:25:56',NULL,'[\"uploads/returns/4d310a78-5f0d-46fb-801d-7f205890607e.png\"]','pickup','BCA','1234567890','ella natasya',NULL,NULL);
/*!40000 ALTER TABLE `returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `rating` tinyint unsigned NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `visible` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `admin_reply` text COLLATE utf8mb4_unicode_ci,
  `replied_at` timestamp NULL DEFAULT NULL,
  `reported` tinyint(1) NOT NULL DEFAULT '0',
  `photos` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reviews_user_id_product_id_order_id_unique` (`user_id`,`product_id`,`order_id`),
  KEY `reviews_product_id_foreign` (`product_id`),
  KEY `reviews_order_id_foreign` (`order_id`),
  CONSTRAINT `reviews_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reviews`
--

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
INSERT INTO `reviews` VALUES (1,2,2,3,5,'qwertyuiop',1,'2026-11-30 06:20:03','2026-11-30 06:20:03',NULL,NULL,0,'[\"uploads/reviews/97f0fbb3-1e47-4956-8388-473d6534ad8a.png\"]');
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('IRUU7mCcvxB6wCyUAr1exPP0z7FH3IChdnCsGvOS',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJraGZhQ2JieUJ4ZnNWeXk5bnNYTHhRWTBtalc1emM2cUFTSlVPRUJ5IiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL3JlZ2lzdGVyIiwicm91dGUiOiJyZWdpc3RlciJ9fQ==',1796106527),('J2xTcEdeiRqdQdF5f5im5JbCvxcZYvj9ugN5JuNy',2,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJNRmlOZmNUell1WlVNMjU5SHhxaUxTUE13SG9KNDFaMXBlYnJ4cUFzIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2thdGFsb2ciLCJyb3V0ZSI6ImthdGFsb2cifSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjJ9',1796020054),('MV7bPvOSXLbJztUMorEzaa3eLGDIVQqQHCIKXbxv',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJEOTcyTDJjbUhiNW5STEpFQWJsSmxYRkZiV1JwTElYRkZFV2x1TTI2IiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDAiLCJyb3V0ZSI6ImJlcmFuZGEifX0=',1796102884),('NOpwiHAMLoSR743fxBlqrqitAqxQUD3aPUxJsJ4E',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJ6Y0w0SFpzbnI0V0VwbGNBWVQ3eUllOWJqUjVxSE9yWnMyT21lejdVIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL3Byb2ZpbGVcL3BlbmdhdHVyYW4ifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9hZG1pblwvb3JkZXJzXC9zeW5jIiwicm91dGUiOiJhZG1pbi5vcmRlcnMuc3luYyJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxfQ==',1796100933),('PcHWug0qKqkcSYX9nLZbyejHMcr2RhjnObgbpNBE',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJ6U21DV3N6TU9jVzhGWU1CYXRPcFFwc3ltakZINHpHQk1BSHB6Z0g0IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9hZG1pblwvb3JkZXJzXC9zeW5jIiwicm91dGUiOiJhZG1pbi5vcmRlcnMuc3luYyJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1796109897),('xSzvaZFFLa9GwXB8pPp08DI5DIIZA9wnEHov9suI',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJCTVMwVEZRSU9HV3pxb2dYRDJVSFlmM1hRMnpUenZscktWWlFhWHZIIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9hZG1pblwvb3JkZXJzXC9zeW5jIiwicm91dGUiOiJhZG1pbi5vcmRlcnMuc3luYyJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxfQ==',1796017659),('XUyDytKKwIDvgSveZHmaWAVD0QkNe7vvSFx8Y7dp',2,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJFVWJ5RHNXNDFFQ2xKdkNQd2tTS2NCeXhKakZ6cUZHc252UHh4azF6IiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL3Byb2ZpbGUiLCJyb3V0ZSI6InByb2ZpbGUuaW5kZXgifSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjJ9',1796021582);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'store_name','Umi Store','2026-11-30 00:40:51','2026-11-30 00:43:09'),(2,'is_open','1','2026-11-30 00:40:51','2026-11-30 00:40:51'),(3,'open_time','08:00','2026-11-30 00:40:51','2026-11-30 00:40:51'),(4,'close_time','20:00','2026-11-30 00:40:51','2026-11-30 03:41:38'),(5,'store_address','Jl. Kenongo No.19, Krajan, Pringu, Kec. Bululawang, Kabupaten Malang, Jawa Timur 65171','2026-11-30 00:40:51','2026-11-30 00:43:09'),(6,'store_lat','-8.0950245','2026-11-30 02:40:02','2026-11-30 02:40:02'),(7,'store_lng','112.6867193','2026-11-30 02:40:02','2026-11-30 02:40:02');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `product_variant_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `delta` int NOT NULL,
  `stock_after` int unsigned NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_movements_product_id_foreign` (`product_id`),
  KEY `stock_movements_product_variant_id_foreign` (`product_variant_id`),
  KEY `stock_movements_user_id_foreign` (`user_id`),
  CONSTRAINT `stock_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_product_variant_id_foreign` FOREIGN KEY (`product_variant_id`) REFERENCES `product_variants` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES (1,1,2,2,-1,9,'order','#UMI-20261130124410-CZ2I',NULL,'2026-11-30 05:44:10','2026-11-30 05:44:10'),(2,1,2,2,-1,8,'order','#UMI-20261130124501-XCDB',NULL,'2026-11-30 05:45:01','2026-11-30 05:45:01'),(3,1,2,NULL,1,9,'order_cancel','#UMI-20261130124501-XCDB',NULL,'2026-11-30 05:45:07','2026-11-30 05:45:07'),(4,2,13,2,-1,9,'order','#UMI-20261130131717-IN1Y',NULL,'2026-11-30 06:17:19','2026-11-30 06:17:19'),(5,2,13,1,1,10,'return','#RET-2026-001',NULL,'2026-11-30 06:25:45','2026-11-30 06:25:45'),(6,2,13,2,-1,9,'order','#UMI-20261130134753-OHFL',NULL,'2026-11-30 06:47:54','2026-11-30 06:47:54'),(7,2,13,NULL,1,10,'order_cancel','#UMI-20261130134753-OHFL',NULL,'2026-11-30 06:48:36','2026-11-30 06:48:36'),(8,2,11,2,-1,9,'order','#UMI-20261201115113-U0DX',NULL,'2026-12-01 04:51:13','2026-12-01 04:51:13'),(9,2,11,NULL,1,10,'order_cancel','#UMI-20261201115113-U0DX',NULL,'2026-12-01 04:51:24','2026-12-01 04:51:24'),(10,2,11,2,-1,9,'order','#UMI-20261201115142-IZD7',NULL,'2026-12-01 04:51:42','2026-12-01 04:51:42'),(11,2,13,2,-1,9,'order','#UMI-20261201120658-S5HL',NULL,'2026-12-01 05:06:58','2026-12-01 05:06:58'),(12,2,13,NULL,1,10,'order_cancel','#UMI-20261201120658-S5HL',NULL,'2026-12-01 05:07:07','2026-12-01 05:07:07');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_profil` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `google_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `address_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `destination_id` bigint unsigned DEFAULT NULL,
  `destination_label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_google_id_unique` (`google_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Admin Umi Store',NULL,NULL,NULL,'admin@umistore.test',NULL,'admin','active','2026-11-28 07:56:08','$2y$12$PkB0Y/SJNuOMxYVAmUGaNe/gyOSppwdkvArhlKmCCOaFiWGmH2MEy',NULL,'2026-11-28 07:56:08','2026-11-30 00:40:51','082330783542',NULL,NULL,NULL,NULL,NULL),(2,'ella natasya',NULL,NULL,NULL,'ellanatasy44@gmail.com',NULL,'customer','active',NULL,'$2y$12$/mam5Ti3rRMMUxlwsN5P2uvFHoDMNKIFxlO0PQtoboWg5CW69OV6u',NULL,'2026-11-28 08:33:58','2026-11-30 05:43:56','1234567890','Jl. Kenangan','1234567890',NULL,762,'KEDIRI, KEDIRI, LOMBOK BARAT, NUSA TENGGARA BARAT (NTB), 83362'),(3,'27_Neng Sarah Abriella Hariyanto',NULL,NULL,NULL,'abriellasarah@gmail.com','106924860020848489551','admin','active',NULL,NULL,'thBcUUtoH8XLomsUTsDDlgrndcR3cQBaoZOq8Ytpk2bUZ84nimoySuFGdNe8','2026-11-29 18:18:25','2026-11-29 18:18:25',NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wishlists`
--

DROP TABLE IF EXISTS `wishlists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wishlists` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wishlists_user_id_product_id_unique` (`user_id`,`product_id`),
  KEY `wishlists_product_id_foreign` (`product_id`),
  CONSTRAINT `wishlists_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `wishlists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wishlists`
--

LOCK TABLES `wishlists` WRITE;
/*!40000 ALTER TABLE `wishlists` DISABLE KEYS */;
INSERT INTO `wishlists` VALUES (1,2,2,'2026-12-01 05:07:39','2026-12-01 05:07:39'),(2,2,4,'2026-12-01 05:07:41','2026-12-01 05:07:41');
/*!40000 ALTER TABLE `wishlists` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'pjbl_umi_store'
--

--
-- Dumping routines for database 'pjbl_umi_store'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-01 15:39:02
