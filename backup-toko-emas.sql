-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: gold_shop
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
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_entity_type_entity_id_index` (`entity_type`,`entity_id`),
  KEY `audit_logs_user_id_created_at_index` (`user_id`,`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,'inventory.created','App\\Models\\InventoryItem',1,NULL,'{\"sku\": \"EM-FMJ6WID1JSHJ\", \"name\": \"DEMO - Cincin Klasik 01\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 1, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"1.500\", \"gold_purity_id\": 1, \"fixed_selling_price\": 1800000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(2,1,'inventory.created','App\\Models\\InventoryItem',2,NULL,'{\"sku\": \"EM-QTVTEKRDMRCS\", \"name\": \"DEMO - Kalung Rantai 02\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 2, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"1.750\", \"gold_purity_id\": 2, \"fixed_selling_price\": 1925000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(3,1,'inventory.created','App\\Models\\InventoryItem',3,NULL,'{\"sku\": \"EM-97QZVZVBRLTN\", \"name\": \"DEMO - Gelang Motif 03\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 3, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.000\", \"gold_purity_id\": 3, \"fixed_selling_price\": 2050000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(4,1,'inventory.created','App\\Models\\InventoryItem',4,NULL,'{\"sku\": \"EM-6MWALIELYZNJ\", \"name\": \"DEMO - Anting Bunga 04\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 4, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.250\", \"gold_purity_id\": 1, \"fixed_selling_price\": 2175000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(5,1,'inventory.created','App\\Models\\InventoryItem',5,NULL,'{\"sku\": \"EM-O71JGNX9Q9J3\", \"name\": \"DEMO - Liontin Bulat 05\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 5, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.500\", \"gold_purity_id\": 2, \"fixed_selling_price\": 2300000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(6,1,'inventory.created','App\\Models\\InventoryItem',6,NULL,'{\"sku\": \"EM-IJTB478UP8N1\", \"name\": \"DEMO - Emas Batangan 06\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 6, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.750\", \"gold_purity_id\": 3, \"fixed_selling_price\": 2425000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(7,1,'inventory.created','App\\Models\\InventoryItem',7,NULL,'{\"sku\": \"EM-0C5BUDPFI8JP\", \"name\": \"DEMO - Cincin Klasik 07\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 1, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"3.000\", \"gold_purity_id\": 1, \"fixed_selling_price\": 2550000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(8,1,'inventory.created','App\\Models\\InventoryItem',8,NULL,'{\"sku\": \"EM-BSBDF6A4RSMX\", \"name\": \"DEMO - Kalung Rantai 08\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 2, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"3.250\", \"gold_purity_id\": 2, \"fixed_selling_price\": 2675000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(9,1,'inventory.created','App\\Models\\InventoryItem',9,NULL,'{\"sku\": \"EM-81LDTPHR80FA\", \"name\": \"DEMO - Gelang Motif 09\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 3, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"1.500\", \"gold_purity_id\": 3, \"fixed_selling_price\": 2800000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(10,1,'inventory.created','App\\Models\\InventoryItem',10,NULL,'{\"sku\": \"EM-DHTK27BSJLIB\", \"name\": \"DEMO - Anting Bunga 10\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 4, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"1.750\", \"gold_purity_id\": 1, \"fixed_selling_price\": 2925000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(11,1,'inventory.created','App\\Models\\InventoryItem',11,NULL,'{\"sku\": \"EM-8TOI5UXW7V7L\", \"name\": \"DEMO - Liontin Bulat 11\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 5, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.000\", \"gold_purity_id\": 2, \"fixed_selling_price\": 3050000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(12,1,'inventory.created','App\\Models\\InventoryItem',12,NULL,'{\"sku\": \"EM-USZFBBJWBKFD\", \"name\": \"DEMO - Emas Batangan 12\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 6, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.250\", \"gold_purity_id\": 3, \"fixed_selling_price\": 3175000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(13,1,'inventory.created','App\\Models\\InventoryItem',13,NULL,'{\"sku\": \"EM-ENJR9KYW1P0V\", \"name\": \"DEMO - Cincin Klasik 13\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 1, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.500\", \"gold_purity_id\": 1, \"fixed_selling_price\": 3300000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(14,1,'inventory.created','App\\Models\\InventoryItem',14,NULL,'{\"sku\": \"EM-DPR7V4YHBJR8\", \"name\": \"DEMO - Kalung Rantai 14\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 2, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.750\", \"gold_purity_id\": 2, \"fixed_selling_price\": 3425000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(15,1,'inventory.created','App\\Models\\InventoryItem',15,NULL,'{\"sku\": \"EM-ZAZQYQVWNNNH\", \"name\": \"DEMO - Gelang Motif 15\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 3, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"3.000\", \"gold_purity_id\": 3, \"fixed_selling_price\": 3550000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(16,1,'inventory.created','App\\Models\\InventoryItem',16,NULL,'{\"sku\": \"EM-TDGCDVNAZL9Z\", \"name\": \"DEMO - Anting Bunga 16\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 4, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"3.250\", \"gold_purity_id\": 1, \"fixed_selling_price\": 3675000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(17,1,'inventory.created','App\\Models\\InventoryItem',17,NULL,'{\"sku\": \"EM-S66J4QSXS48Z\", \"name\": \"DEMO - Liontin Bulat 17\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 5, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"1.500\", \"gold_purity_id\": 2, \"fixed_selling_price\": 3800000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(18,1,'inventory.created','App\\Models\\InventoryItem',18,NULL,'{\"sku\": \"EM-9B8PNQYJWCGO\", \"name\": \"DEMO - Emas Batangan 18\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 6, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"1.750\", \"gold_purity_id\": 3, \"fixed_selling_price\": 3925000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(19,1,'inventory.created','App\\Models\\InventoryItem',19,NULL,'{\"sku\": \"EM-JGLENJO4PDPI\", \"name\": \"DEMO - Cincin Klasik 19\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 1, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.000\", \"gold_purity_id\": 1, \"fixed_selling_price\": 4050000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(20,1,'inventory.created','App\\Models\\InventoryItem',20,NULL,'{\"sku\": \"EM-HJSWXHYZ6TT4\", \"name\": \"DEMO - Kalung Rantai 20\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 2, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.250\", \"gold_purity_id\": 2, \"fixed_selling_price\": 4175000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(21,1,'inventory.created','App\\Models\\InventoryItem',21,NULL,'{\"sku\": \"EM-ZWCRXTNCMLJ2\", \"name\": \"DEMO - Gelang Motif 21\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 3, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.500\", \"gold_purity_id\": 3, \"fixed_selling_price\": 4300000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(22,1,'inventory.created','App\\Models\\InventoryItem',22,NULL,'{\"sku\": \"EM-RSHQN6DNSTND\", \"name\": \"DEMO - Anting Bunga 22\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 4, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.750\", \"gold_purity_id\": 1, \"fixed_selling_price\": 4425000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(23,1,'inventory.created','App\\Models\\InventoryItem',23,NULL,'{\"sku\": \"EM-E2SMHJZZUDDA\", \"name\": \"DEMO - Liontin Bulat 23\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 5, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"3.000\", \"gold_purity_id\": 2, \"fixed_selling_price\": 4550000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(24,1,'inventory.created','App\\Models\\InventoryItem',24,NULL,'{\"sku\": \"EM-WA1COWTYUNIY\", \"name\": \"DEMO - Emas Batangan 24\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 6, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"3.250\", \"gold_purity_id\": 3, \"fixed_selling_price\": 4675000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(25,1,'inventory.created','App\\Models\\InventoryItem',25,NULL,'{\"sku\": \"EM-N9UIYSEMVYAO\", \"name\": \"DEMO - Cincin Klasik 25\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 1, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"1.500\", \"gold_purity_id\": 1, \"fixed_selling_price\": 4800000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(26,1,'inventory.created','App\\Models\\InventoryItem',26,NULL,'{\"sku\": \"EM-97DXMA2IDDI5\", \"name\": \"DEMO - Kalung Rantai 26\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 2, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"1.750\", \"gold_purity_id\": 2, \"fixed_selling_price\": 4925000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(27,1,'inventory.created','App\\Models\\InventoryItem',27,NULL,'{\"sku\": \"EM-NLVOAVR9K4FE\", \"name\": \"DEMO - Gelang Motif 27\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 3, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.000\", \"gold_purity_id\": 3, \"fixed_selling_price\": 5050000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(28,1,'inventory.created','App\\Models\\InventoryItem',28,NULL,'{\"sku\": \"EM-BP8GDAFAYAAN\", \"name\": \"DEMO - Anting Bunga 28\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 4, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.250\", \"gold_purity_id\": 1, \"fixed_selling_price\": 5175000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(29,1,'inventory.created','App\\Models\\InventoryItem',29,NULL,'{\"sku\": \"EM-ITKL2GMBBKOJ\", \"name\": \"DEMO - Liontin Bulat 29\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 5, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.500\", \"gold_purity_id\": 2, \"fixed_selling_price\": 5300000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(30,1,'inventory.created','App\\Models\\InventoryItem',30,NULL,'{\"sku\": \"EM-XWDPOBUSL0KE\", \"name\": \"DEMO - Emas Batangan 30\", \"notes\": \"Data demo\", \"status\": \"available\", \"image_path\": null, \"making_fee\": 0, \"category_id\": 6, \"received_at\": \"2026-11-21T21:55:31+07:00\", \"supplier_id\": 1, \"pricing_type\": \"fixed\", \"weight_grams\": \"2.750\", \"gold_purity_id\": 3, \"fixed_selling_price\": 5425000, \"total_selling_price_override\": null}','127.0.0.1','2026-11-20 17:00:00'),(31,1,'sale.completed','App\\Models\\Sale',1,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 1800000, \"grand_total\": 1800000, \"invoice_number\": \"INV-20261125-0001\", \"payment_method\": \"cash\", \"discount_amount\": 0}','127.0.0.1','2026-11-25 03:00:00'),(32,1,'sale.completed','App\\Models\\Sale',2,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 1925000, \"grand_total\": 1925000, \"invoice_number\": \"INV-20261125-0002\", \"payment_method\": \"qris\", \"discount_amount\": 0}','127.0.0.1','2026-11-25 07:00:00'),(33,1,'sale.completed','App\\Models\\Sale',3,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 2050000, \"grand_total\": 2050000, \"invoice_number\": \"INV-20261126-0001\", \"payment_method\": \"bank_transfer\", \"discount_amount\": 0}','127.0.0.1','2026-11-26 03:00:00'),(34,1,'sale.completed','App\\Models\\Sale',4,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 2175000, \"grand_total\": 2175000, \"invoice_number\": \"INV-20261126-0002\", \"payment_method\": \"debit\", \"discount_amount\": 0}','127.0.0.1','2026-11-26 07:00:00'),(35,1,'sale.completed','App\\Models\\Sale',5,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 2300000, \"grand_total\": 2300000, \"invoice_number\": \"INV-20261127-0001\", \"payment_method\": \"cash\", \"discount_amount\": 0}','127.0.0.1','2026-11-27 03:00:00'),(36,1,'sale.completed','App\\Models\\Sale',6,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 2425000, \"grand_total\": 2425000, \"invoice_number\": \"INV-20261127-0002\", \"payment_method\": \"qris\", \"discount_amount\": 0}','127.0.0.1','2026-11-27 07:00:00'),(37,1,'sale.completed','App\\Models\\Sale',7,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 2550000, \"grand_total\": 2550000, \"invoice_number\": \"INV-20261128-0001\", \"payment_method\": \"bank_transfer\", \"discount_amount\": 0}','127.0.0.1','2026-11-28 03:00:00'),(38,1,'sale.completed','App\\Models\\Sale',8,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 2675000, \"grand_total\": 2675000, \"invoice_number\": \"INV-20261128-0002\", \"payment_method\": \"debit\", \"discount_amount\": 0}','127.0.0.1','2026-11-28 07:00:00'),(39,1,'sale.completed','App\\Models\\Sale',9,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 2800000, \"grand_total\": 2800000, \"invoice_number\": \"INV-20261129-0001\", \"payment_method\": \"cash\", \"discount_amount\": 0}','127.0.0.1','2026-11-29 03:00:00'),(40,1,'sale.completed','App\\Models\\Sale',10,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 2925000, \"grand_total\": 2925000, \"invoice_number\": \"INV-20261129-0002\", \"payment_method\": \"qris\", \"discount_amount\": 0}','127.0.0.1','2026-11-29 07:00:00'),(41,1,'sale.completed','App\\Models\\Sale',11,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 3050000, \"grand_total\": 3050000, \"invoice_number\": \"INV-20261130-0001\", \"payment_method\": \"bank_transfer\", \"discount_amount\": 0}','127.0.0.1','2026-11-30 03:00:00'),(42,1,'sale.completed','App\\Models\\Sale',12,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 3175000, \"grand_total\": 3175000, \"invoice_number\": \"INV-20261130-0002\", \"payment_method\": \"debit\", \"discount_amount\": 0}','127.0.0.1','2026-11-30 07:00:00'),(43,1,'sale.completed','App\\Models\\Sale',13,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 3300000, \"grand_total\": 3300000, \"invoice_number\": \"INV-20261201-0001\", \"payment_method\": \"cash\", \"discount_amount\": 0}','127.0.0.1','2026-12-01 03:00:00'),(44,1,'sale.completed','App\\Models\\Sale',14,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 3425000, \"grand_total\": 3425000, \"invoice_number\": \"INV-20261201-0002\", \"payment_method\": \"qris\", \"discount_amount\": 0}','127.0.0.1','2026-12-01 07:00:00'),(45,1,'sale.draft_discarded','App\\Models\\Sale',15,'{\"status\": \"draft\"}','{\"status\": \"discarded\"}','127.0.0.1','2026-12-05 08:03:31'),(46,1,'sale.completed','App\\Models\\Sale',16,'{\"status\": \"draft\"}','{\"status\": \"completed\", \"subtotal\": 3675000, \"grand_total\": 3675000, \"invoice_number\": \"INV-20261205-0001\", \"payment_method\": \"qris\", \"discount_amount\": 0}','127.0.0.1','2026-12-05 13:36:26'),(47,1,'store-settings.updated','App\\Models\\StoreSetting',1,'{\"phone\": null, \"address\": null, \"logo_path\": null, \"store_name\": \"Nama Toko\", \"label_width_mm\": \"50.00\", \"receipt_footer\": null, \"label_height_mm\": \"25.00\", \"label_font_size_pt\": \"7.5\", \"label_margin_top_mm\": \"1.50\", \"default_label_layout\": \"thermal\", \"default_receipt_size\": \"80\", \"label_margin_left_mm\": \"1.50\", \"label_margin_right_mm\": \"1.50\", \"label_margin_bottom_mm\": \"1.50\"}','{\"phone\": \"081234567890\", \"address\": \"Bogor Kasohor\", \"logo_path\": \"store/fZzjIcxWrGRJLvfeFDOSvcGVC64Sz4vjuMiSmJhx.png\", \"store_name\": \"Anara Gold Shop\", \"label_width_mm\": \"100.00\", \"receipt_footer\": \"Terima kasih sudah berbelanja di toko kami\", \"label_height_mm\": \"30.00\", \"label_font_size_pt\": \"11.0\", \"label_margin_top_mm\": \"1.50\", \"default_label_layout\": \"a4\", \"default_receipt_size\": \"80\", \"label_margin_left_mm\": \"1.50\", \"label_margin_right_mm\": \"1.50\", \"label_margin_bottom_mm\": \"1.50\"}','127.0.0.1','2026-12-18 15:55:14');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `buyback_sequences`
--

DROP TABLE IF EXISTS `buyback_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `buyback_sequences` (
  `sequence_date` date NOT NULL,
  `next_number` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`sequence_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `buyback_sequences`
--

LOCK TABLES `buyback_sequences` WRITE;
/*!40000 ALTER TABLE `buyback_sequences` DISABLE KEYS */;
/*!40000 ALTER TABLE `buyback_sequences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `buybacks`
--

DROP TABLE IF EXISTS `buybacks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `buybacks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `buyback_number` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `seller_name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `seller_phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seller_identity_number` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `item_name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gold_purity_id` bigint unsigned DEFAULT NULL,
  `gold_purity_snapshot` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `weight_grams` decimal(10,3) NOT NULL,
  `price_per_gram` bigint unsigned NOT NULL,
  `total_amount` bigint unsigned NOT NULL,
  `payment_method` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_number` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `proof_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `proof_original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `proof_mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `proof_size_bytes` int unsigned NOT NULL,
  `transaction_date` datetime NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `handled_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `buybacks_buyback_number_unique` (`buyback_number`),
  KEY `buybacks_customer_id_foreign` (`customer_id`),
  KEY `buybacks_gold_purity_id_foreign` (`gold_purity_id`),
  KEY `buybacks_transaction_date_id_index` (`transaction_date`,`id`),
  KEY `buybacks_seller_name_index` (`seller_name`),
  KEY `buybacks_handled_by_transaction_date_index` (`handled_by`,`transaction_date`),
  KEY `buybacks_transaction_date_index` (`transaction_date`),
  CONSTRAINT `buybacks_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `buybacks_gold_purity_id_foreign` FOREIGN KEY (`gold_purity_id`) REFERENCES `gold_purities` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `buybacks_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `buybacks`
--

LOCK TABLES `buybacks` WRITE;
/*!40000 ALTER TABLE `buybacks` DISABLE KEYS */;
/*!40000 ALTER TABLE `buybacks` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_code_unique` (`code`),
  KEY `categories_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Cincin','cincin',NULL,1,'2026-12-01 14:24:13','2026-12-01 14:24:13'),(2,'Kalung','kalung',NULL,1,'2026-12-01 14:24:13','2026-12-01 14:24:13'),(3,'Gelang','gelang',NULL,1,'2026-12-01 14:24:13','2026-12-01 14:24:13'),(4,'Anting','anting',NULL,1,'2026-12-01 14:24:13','2026-12-01 14:24:13'),(5,'Liontin','liontin',NULL,1,'2026-12-01 14:24:13','2026-12-01 14:24:13'),(6,'Emas Batangan','emas-batangan',NULL,1,'2026-12-01 14:24:13','2026-12-01 14:24:13'),(7,'Lainnya','lainnya',NULL,1,'2026-12-01 14:24:13','2026-12-01 14:24:13');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `customer_code` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_customer_code_unique` (`customer_code`),
  KEY `customers_name_index` (`name`),
  KEY `customers_phone_index` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,'CUS-DGHKWT9IKXWE','Ayu',NULL,'Jakarta',NULL,'2026-12-01 14:55:31','2026-12-01 14:55:31'),(2,'CUS-T7Y9767A8ZNK','Budi',NULL,'Jakarta',NULL,'2026-12-01 14:55:31','2026-12-01 14:55:31'),(3,'CUS-MFJOS1USU9MA','Citra',NULL,'Jakarta',NULL,'2026-12-01 14:55:31','2026-12-01 14:55:31'),(4,'CUS-J7DJ3I80MNPM','Dewi',NULL,'Jakarta',NULL,'2026-12-01 14:55:31','2026-12-01 14:55:31'),(5,'CUS-TOCUXUE6M2WB','Fajar',NULL,'Jakarta',NULL,'2026-12-01 14:55:31','2026-12-01 14:55:31'),(6,'CUS-SUVLRKJDMK5E','Indah',NULL,'Jakarta',NULL,'2026-12-01 14:55:31','2026-12-01 14:55:31'),(7,'CUS-TRYMT71DWOI1','Rani',NULL,'Jakarta',NULL,'2026-12-01 14:55:31','2026-12-01 14:55:31'),(8,'CUS-AJKFH7ZPDQPW','Sari',NULL,'Jakarta',NULL,'2026-12-01 14:55:31','2026-12-01 14:55:31');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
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
-- Table structure for table `gold_prices`
--

DROP TABLE IF EXISTS `gold_prices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gold_prices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `gold_purity_id` bigint unsigned NOT NULL,
  `selling_price_per_gram` bigint unsigned NOT NULL,
  `effective_at` datetime NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gold_prices_purity_effective_unique` (`gold_purity_id`,`effective_at`),
  KEY `gold_prices_created_by_foreign` (`created_by`),
  CONSTRAINT `gold_prices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `gold_prices_gold_purity_id_foreign` FOREIGN KEY (`gold_purity_id`) REFERENCES `gold_purities` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gold_prices`
--

LOCK TABLES `gold_prices` WRITE;
/*!40000 ALTER TABLE `gold_prices` DISABLE KEYS */;
INSERT INTO `gold_prices` VALUES (1,1,1100000,'2026-11-16 21:55:31',1,'2026-12-01 14:55:31','2026-12-01 14:55:31'),(2,2,1450000,'2026-11-16 21:55:31',1,'2026-12-01 14:55:31','2026-12-01 14:55:31'),(3,3,1600000,'2026-11-16 21:55:31',1,'2026-12-01 14:55:31','2026-12-01 14:55:31');
/*!40000 ALTER TABLE `gold_prices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gold_purities`
--

DROP TABLE IF EXISTS `gold_purities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gold_purities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `karat` decimal(5,2) NOT NULL,
  `purity_percentage` decimal(5,2) DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gold_purities_name_unique` (`name`),
  KEY `gold_purities_karat_index` (`karat`),
  KEY `gold_purities_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gold_purities`
--

LOCK TABLES `gold_purities` WRITE;
/*!40000 ALTER TABLE `gold_purities` DISABLE KEYS */;
INSERT INTO `gold_purities` VALUES (1,'Emas 17K',17.00,70.83,'Kadar Emas 17K',1,'2026-12-01 14:55:31','2026-12-01 14:55:31'),(2,'Emas 22K',22.00,91.67,'Kadar Emas 22K',1,'2026-12-01 14:55:31','2026-12-01 14:55:31'),(3,'Emas 24K',24.00,99.99,'Kadar Emas 24K',1,'2026-12-01 14:55:31','2026-12-01 14:55:31');
/*!40000 ALTER TABLE `gold_purities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_items`
--

DROP TABLE IF EXISTS `inventory_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sku` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qr_token` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` bigint unsigned NOT NULL,
  `gold_purity_id` bigint unsigned NOT NULL,
  `supplier_id` bigint unsigned DEFAULT NULL,
  `weight_grams` decimal(10,3) NOT NULL,
  `purchase_cost` bigint unsigned DEFAULT NULL,
  `pricing_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fixed_selling_price` bigint unsigned DEFAULT NULL,
  `total_selling_price_override` bigint unsigned DEFAULT NULL,
  `making_fee` bigint unsigned NOT NULL DEFAULT '0',
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `received_at` datetime NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned NOT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_items_sku_unique` (`sku`),
  UNIQUE KEY `inventory_items_qr_token_unique` (`qr_token`),
  KEY `inventory_items_created_by_foreign` (`created_by`),
  KEY `inventory_items_updated_by_foreign` (`updated_by`),
  KEY `inventory_items_category_id_status_index` (`category_id`,`status`),
  KEY `inventory_items_gold_purity_id_status_index` (`gold_purity_id`,`status`),
  KEY `inventory_items_supplier_id_status_index` (`supplier_id`,`status`),
  KEY `inventory_items_received_at_status_index` (`received_at`,`status`),
  KEY `inventory_items_received_at_index` (`received_at`),
  KEY `inventory_items_status_index` (`status`),
  CONSTRAINT `inventory_items_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `inventory_items_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `inventory_items_gold_purity_id_foreign` FOREIGN KEY (`gold_purity_id`) REFERENCES `gold_purities` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `inventory_items_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `inventory_items_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_items`
--

LOCK TABLES `inventory_items` WRITE;
/*!40000 ALTER TABLE `inventory_items` DISABLE KEYS */;
INSERT INTO `inventory_items` VALUES (1,'EM-FMJ6WID1JSHJ','6b5d19f3-9ccc-4041-b4bc-e9ca0b40218e','Cincin Klasik 01',1,1,1,1.500,1450000,'fixed',1800000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-25 03:00:00'),(2,'EM-QTVTEKRDMRCS','c1394506-763d-4fc9-ab06-f8c35ad6c6cb','Kalung Rantai 02',2,2,1,1.750,1575000,'fixed',1925000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-25 07:00:00'),(3,'EM-97QZVZVBRLTN','4a1d2de7-533b-4e2e-bba1-4b941a9049d5','Gelang Motif 03',3,3,1,2.000,1700000,'fixed',2050000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-26 03:00:00'),(4,'EM-6MWALIELYZNJ','c2aa5ad8-998f-435e-be0f-97877050675f','Anting Bunga 04',4,1,1,2.250,1825000,'fixed',2175000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-26 07:00:00'),(5,'EM-O71JGNX9Q9J3','e58c6f3b-fc88-417c-ae10-066e5054cd07','Liontin Bulat 05',5,2,1,2.500,1950000,'fixed',2300000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-27 03:00:00'),(6,'EM-IJTB478UP8N1','b3147292-6f7f-48ff-9b9a-98cc97ad50cd','Emas Batangan 06',6,3,1,2.750,2075000,'fixed',2425000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-27 07:00:00'),(7,'EM-0C5BUDPFI8JP','813a0195-df9e-44a3-9c7c-b3b0fe1cde62','Cincin Klasik 07',1,1,1,3.000,2200000,'fixed',2550000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-28 03:00:00'),(8,'EM-BSBDF6A4RSMX','af1931dd-0af5-41ea-be12-c5d032c63408','Kalung Rantai 08',2,2,1,3.250,2325000,'fixed',2675000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-28 07:00:00'),(9,'EM-81LDTPHR80FA','798aaf23-a23c-4bbb-b265-f13ba248ea23','Gelang Motif 09',3,3,1,1.500,2450000,'fixed',2800000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-29 03:00:00'),(10,'EM-DHTK27BSJLIB','7a93650e-8fea-49d8-a397-238428b929f2','Anting Bunga 10',4,1,1,1.750,2575000,'fixed',2925000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-29 07:00:00'),(11,'EM-8TOI5UXW7V7L','46207d3d-d57f-4a9d-ad61-4e3c31e02fcc','Liontin Bulat 11',5,2,1,2.000,2700000,'fixed',3050000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-30 03:00:00'),(12,'EM-USZFBBJWBKFD','457ef10e-5a98-45ad-874c-3a07f1162885','Emas Batangan 12',6,3,1,2.250,2825000,'fixed',3175000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-11-30 07:00:00'),(13,'EM-ENJR9KYW1P0V','498f58b7-695e-49c8-82c7-ae4eb2f53380','Cincin Klasik 13',1,1,1,2.500,2950000,'fixed',3300000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-12-01 03:00:00'),(14,'EM-DPR7V4YHBJR8','45e7f3c9-476b-488c-9d99-769cfc9fb70d','Kalung Rantai 14',2,2,1,2.750,3075000,'fixed',3425000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-12-01 07:00:00'),(15,'EM-ZAZQYQVWNNNH','72d62e60-fa5d-43fa-81c9-930b3e4bc195','Gelang Motif 15',3,3,1,3.000,3200000,'fixed',3550000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(16,'EM-TDGCDVNAZL9Z','184b6a47-9e81-4490-8352-d69cb5fb76f0','Anting Bunga 16',4,1,1,3.250,3325000,'fixed',3675000,NULL,0,NULL,'2026-11-21 21:55:31','sold',NULL,1,1,'2026-11-20 17:00:00','2026-12-05 13:36:26'),(17,'EM-S66J4QSXS48Z','a429a9c2-1cae-46d5-9f6b-3f6d8351b041','Liontin Bulat 17',5,2,1,1.500,3450000,'fixed',3800000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(18,'EM-9B8PNQYJWCGO','47ac8c32-0f78-4f1c-8f0a-025f8bb06700','Emas Batangan 18',6,3,1,1.750,3575000,'fixed',3925000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(19,'EM-JGLENJO4PDPI','3cb5019f-b60c-465a-9ec4-a232ac564979','Cincin Klasik 19',1,1,1,2.000,3700000,'fixed',4050000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(20,'EM-HJSWXHYZ6TT4','77f49408-ff3f-4eca-b356-f934a0db2335','Kalung Rantai 20',2,2,1,2.250,3825000,'fixed',4175000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(21,'EM-ZWCRXTNCMLJ2','ac75c1e7-f7b2-49c7-aa57-8a8442d02936','Gelang Motif 21',3,3,1,2.500,3950000,'fixed',4300000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(22,'EM-RSHQN6DNSTND','678a17a4-b8dc-4294-adf6-e60ed0798393','Anting Bunga 22',4,1,1,2.750,4075000,'fixed',4425000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(23,'EM-E2SMHJZZUDDA','db69af79-da24-405b-ad97-7cbb51f8e897','Liontin Bulat 23',5,2,1,3.000,4200000,'fixed',4550000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(24,'EM-WA1COWTYUNIY','168ef8b5-7edb-46df-9bd2-d665155948fa','Emas Batangan 24',6,3,1,3.250,4325000,'fixed',4675000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(25,'EM-N9UIYSEMVYAO','0fb4ee2a-be3b-43fb-a9ad-c97ea20b24c0','Cincin Klasik 25',1,1,1,1.500,4450000,'fixed',4800000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(26,'EM-97DXMA2IDDI5','1b42dec8-187d-4564-976f-30c9bdcd5544','Kalung Rantai 26',2,2,1,1.750,4575000,'fixed',4925000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(27,'EM-NLVOAVR9K4FE','801bc485-884c-42e8-b464-ad71ed3e01b6','Gelang Motif 27',3,3,1,2.000,4700000,'fixed',5050000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(28,'EM-BP8GDAFAYAAN','5f8dc62f-9570-40b3-8deb-28ada5ccafce','Anting Bunga 28',4,1,1,2.250,4825000,'fixed',5175000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(29,'EM-ITKL2GMBBKOJ','fedb7ef0-d9dc-470e-85fd-bf40c5340c18','Liontin Bulat 29',5,2,1,2.500,4950000,'fixed',5300000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00'),(30,'EM-XWDPOBUSL0KE','3f114ce0-0ed4-467f-b8e7-753869bd01a6','Emas Batangan 30',6,3,1,2.750,5075000,'fixed',5425000,NULL,0,NULL,'2026-11-21 21:55:31','available',NULL,1,NULL,'2026-11-20 17:00:00','2026-11-20 17:00:00');
/*!40000 ALTER TABLE `inventory_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_sequences`
--

DROP TABLE IF EXISTS `invoice_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_sequences` (
  `sequence_date` date NOT NULL,
  `next_number` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`sequence_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_sequences`
--

LOCK TABLES `invoice_sequences` WRITE;
/*!40000 ALTER TABLE `invoice_sequences` DISABLE KEYS */;
INSERT INTO `invoice_sequences` VALUES ('2026-11-25',2),('2026-11-26',2),('2026-11-27',2),('2026-11-28',2),('2026-11-29',2),('2026-11-30',2),('2026-12-01',2),('2026-12-05',1);
/*!40000 ALTER TABLE `invoice_sequences` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2024_01_01_000000_create_passkeys_table',1),(5,'2025_08_14_170933_add_two_factor_columns_to_users_table',1),(6,'2026_11_28_000000_add_role_to_users_table',1),(7,'2026_11_29_000000_create_master_data_tables',1),(8,'2026_11_29_000001_create_inventory_tables',1),(9,'2026_11_29_000002_create_audit_logs_table',1),(10,'2026_11_29_000003_create_sales_and_customers_tables',1),(11,'2026_11_29_000004_create_store_settings_table',1),(12,'2026_12_18_000000_create_buybacks_tables',2);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `passkeys`
--

DROP TABLE IF EXISTS `passkeys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `passkeys` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credential_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credential` json NOT NULL,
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
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint unsigned NOT NULL,
  `payment_method` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` bigint unsigned NOT NULL,
  `reference_number` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'recorded',
  `paid_at` datetime NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_sale_id_unique` (`sale_id`),
  KEY `payments_created_by_foreign` (`created_by`),
  KEY `payments_payment_method_paid_at_index` (`payment_method`,`paid_at`),
  CONSTRAINT `payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `payments_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,1,'cash',1800000,NULL,'recorded','2026-11-25 10:00:00',1,'2026-11-25 03:00:00','2026-11-25 03:00:00'),(2,2,'qris',1925000,NULL,'recorded','2026-11-25 14:00:00',1,'2026-11-25 07:00:00','2026-11-25 07:00:00'),(3,3,'bank_transfer',2050000,NULL,'recorded','2026-11-26 10:00:00',1,'2026-11-26 03:00:00','2026-11-26 03:00:00'),(4,4,'debit',2175000,NULL,'recorded','2026-11-26 14:00:00',1,'2026-11-26 07:00:00','2026-11-26 07:00:00'),(5,5,'cash',2300000,NULL,'recorded','2026-11-27 10:00:00',1,'2026-11-27 03:00:00','2026-11-27 03:00:00'),(6,6,'qris',2425000,NULL,'recorded','2026-11-27 14:00:00',1,'2026-11-27 07:00:00','2026-11-27 07:00:00'),(7,7,'bank_transfer',2550000,NULL,'recorded','2026-11-28 10:00:00',1,'2026-11-28 03:00:00','2026-11-28 03:00:00'),(8,8,'debit',2675000,NULL,'recorded','2026-11-28 14:00:00',1,'2026-11-28 07:00:00','2026-11-28 07:00:00'),(9,9,'cash',2800000,NULL,'recorded','2026-11-29 10:00:00',1,'2026-11-29 03:00:00','2026-11-29 03:00:00'),(10,10,'qris',2925000,NULL,'recorded','2026-11-29 14:00:00',1,'2026-11-29 07:00:00','2026-11-29 07:00:00'),(11,11,'bank_transfer',3050000,NULL,'recorded','2026-11-30 10:00:00',1,'2026-11-30 03:00:00','2026-11-30 03:00:00'),(12,12,'debit',3175000,NULL,'recorded','2026-11-30 14:00:00',1,'2026-11-30 07:00:00','2026-11-30 07:00:00'),(13,13,'cash',3300000,NULL,'recorded','2026-12-01 10:00:00',1,'2026-12-01 03:00:00','2026-12-01 03:00:00'),(14,14,'qris',3425000,NULL,'recorded','2026-12-01 14:00:00',1,'2026-12-01 07:00:00','2026-12-01 07:00:00'),(15,16,'qris',3675000,NULL,'recorded','2026-12-05 20:36:26',1,'2026-12-05 13:36:26','2026-12-05 13:36:26');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_items`
--

DROP TABLE IF EXISTS `sale_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sale_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint unsigned NOT NULL,
  `inventory_item_id` bigint unsigned NOT NULL,
  `sku_snapshot` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_name_snapshot` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_snapshot` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gold_purity_snapshot` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `weight_grams_snapshot` decimal(10,3) NOT NULL,
  `purchase_cost_snapshot` bigint unsigned DEFAULT NULL,
  `pricing_type_snapshot` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gold_price_per_gram_snapshot` bigint unsigned DEFAULT NULL,
  `making_fee_snapshot` bigint unsigned NOT NULL DEFAULT '0',
  `unit_price` bigint unsigned NOT NULL DEFAULT '0',
  `discount_amount` bigint unsigned NOT NULL DEFAULT '0',
  `subtotal` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sale_items_sale_inventory_unique` (`sale_id`,`inventory_item_id`),
  KEY `sale_items_inventory_item_id_index` (`inventory_item_id`),
  CONSTRAINT `sale_items_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sale_items_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_items`
--

LOCK TABLES `sale_items` WRITE;
/*!40000 ALTER TABLE `sale_items` DISABLE KEYS */;
INSERT INTO `sale_items` VALUES (1,1,1,'EM-FMJ6WID1JSHJ','Cincin Klasik 01','Cincin','Emas 17K',1.500,1450000,'fixed',NULL,0,1800000,0,1800000,'2026-11-25 03:00:00','2026-11-25 03:00:00'),(2,2,2,'EM-QTVTEKRDMRCS','Kalung Rantai 02','Kalung','Emas 22K',1.750,1575000,'fixed',NULL,0,1925000,0,1925000,'2026-11-25 07:00:00','2026-11-25 07:00:00'),(3,3,3,'EM-97QZVZVBRLTN','Gelang Motif 03','Gelang','Emas 24K',2.000,1700000,'fixed',NULL,0,2050000,0,2050000,'2026-11-26 03:00:00','2026-11-26 03:00:00'),(4,4,4,'EM-6MWALIELYZNJ','Anting Bunga 04','Anting','Emas 17K',2.250,1825000,'fixed',NULL,0,2175000,0,2175000,'2026-11-26 07:00:00','2026-11-26 07:00:00'),(5,5,5,'EM-O71JGNX9Q9J3','Liontin Bulat 05','Liontin','Emas 22K',2.500,1950000,'fixed',NULL,0,2300000,0,2300000,'2026-11-27 03:00:00','2026-11-27 03:00:00'),(6,6,6,'EM-IJTB478UP8N1','Emas Batangan 06','Emas Batangan','Emas 24K',2.750,2075000,'fixed',NULL,0,2425000,0,2425000,'2026-11-27 07:00:00','2026-11-27 07:00:00'),(7,7,7,'EM-0C5BUDPFI8JP','Cincin Klasik 07','Cincin','Emas 17K',3.000,2200000,'fixed',NULL,0,2550000,0,2550000,'2026-11-28 03:00:00','2026-11-28 03:00:00'),(8,8,8,'EM-BSBDF6A4RSMX','Kalung Rantai 08','Kalung','Emas 22K',3.250,2325000,'fixed',NULL,0,2675000,0,2675000,'2026-11-28 07:00:00','2026-11-28 07:00:00'),(9,9,9,'EM-81LDTPHR80FA','Gelang Motif 09','Gelang','Emas 24K',1.500,2450000,'fixed',NULL,0,2800000,0,2800000,'2026-11-29 03:00:00','2026-11-29 03:00:00'),(10,10,10,'EM-DHTK27BSJLIB','Anting Bunga 10','Anting','Emas 17K',1.750,2575000,'fixed',NULL,0,2925000,0,2925000,'2026-11-29 07:00:00','2026-11-29 07:00:00'),(11,11,11,'EM-8TOI5UXW7V7L','Liontin Bulat 11','Liontin','Emas 22K',2.000,2700000,'fixed',NULL,0,3050000,0,3050000,'2026-11-30 03:00:00','2026-11-30 03:00:00'),(12,12,12,'EM-USZFBBJWBKFD','Emas Batangan 12','Emas Batangan','Emas 24K',2.250,2825000,'fixed',NULL,0,3175000,0,3175000,'2026-11-30 07:00:00','2026-11-30 07:00:00'),(13,13,13,'EM-ENJR9KYW1P0V','Cincin Klasik 13','Cincin','Emas 17K',2.500,2950000,'fixed',NULL,0,3300000,0,3300000,'2026-12-01 03:00:00','2026-12-01 03:00:00'),(14,14,14,'EM-DPR7V4YHBJR8','Kalung Rantai 14','Kalung','Emas 22K',2.750,3075000,'fixed',NULL,0,3425000,0,3425000,'2026-12-01 07:00:00','2026-12-01 07:00:00'),(19,15,16,'EM-TDGCDVNAZL9Z','Anting Bunga 16','Anting','Emas 17K',3.250,3325000,'fixed',NULL,0,3675000,0,3675000,'2026-12-05 06:45:23','2026-12-05 06:45:23'),(20,15,22,'EM-RSHQN6DNSTND','Anting Bunga 22','Anting','Emas 17K',2.750,4075000,'fixed',NULL,0,4425000,0,4425000,'2026-12-05 06:45:23','2026-12-05 06:45:23'),(22,16,16,'EM-TDGCDVNAZL9Z','Anting Bunga 16','Anting','Emas 17K',3.250,3325000,'fixed',NULL,0,3675000,0,3675000,'2026-12-05 13:36:26','2026-12-05 13:36:26');
/*!40000 ALTER TABLE `sale_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales`
--

DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idempotency_key` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `customer_name_snapshot` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_phone_snapshot` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cashier_id` bigint unsigned NOT NULL,
  `transaction_date` datetime DEFAULT NULL,
  `subtotal` bigint unsigned NOT NULL DEFAULT '0',
  `discount_amount` bigint unsigned NOT NULL DEFAULT '0',
  `order_discount_amount` bigint unsigned NOT NULL DEFAULT '0',
  `grand_total` bigint unsigned NOT NULL DEFAULT '0',
  `paid_amount` bigint unsigned NOT NULL DEFAULT '0',
  `change_amount` bigint unsigned NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `completed_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci,
  `refund_confirmed_at` datetime DEFAULT NULL,
  `items_returned_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_idempotency_key_unique` (`idempotency_key`),
  UNIQUE KEY `sales_invoice_number_unique` (`invoice_number`),
  KEY `sales_cancelled_by_foreign` (`cancelled_by`),
  KEY `sales_cashier_id_status_created_at_index` (`cashier_id`,`status`,`created_at`),
  KEY `sales_customer_id_status_transaction_date_index` (`customer_id`,`status`,`transaction_date`),
  KEY `sales_transaction_date_index` (`transaction_date`),
  KEY `sales_status_index` (`status`),
  CONSTRAINT `sales_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sales_cashier_id_foreign` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sales_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales`
--

LOCK TABLES `sales` WRITE;
/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` VALUES (1,'INV-20261125-0001','9718eb71-df81-438b-b38b-e63976817ff0',1,'Ayu',NULL,1,'2026-11-25 10:00:00',1800000,0,0,1800000,1800000,0,'completed',NULL,'2026-11-25 10:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-25 03:00:00','2026-11-25 03:00:00'),(2,'INV-20261125-0002','0881e3a7-eb89-4b3f-b9ef-e8a90781e40e',2,'Budi',NULL,1,'2026-11-25 14:00:00',1925000,0,0,1925000,1925000,0,'completed',NULL,'2026-11-25 14:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-25 07:00:00','2026-11-25 07:00:00'),(3,'INV-20261126-0001','6df02e86-c876-46b8-86fe-aa55a5047f32',3,'Citra',NULL,1,'2026-11-26 10:00:00',2050000,0,0,2050000,2050000,0,'completed',NULL,'2026-11-26 10:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-26 03:00:00','2026-11-26 03:00:00'),(4,'INV-20261126-0002','dafeeedd-7ce5-427b-9fbb-d2b5c6e7bbbb',4,'Dewi',NULL,1,'2026-11-26 14:00:00',2175000,0,0,2175000,2175000,0,'completed',NULL,'2026-11-26 14:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-26 07:00:00','2026-11-26 07:00:00'),(5,'INV-20261127-0001','f3a2fb3e-3cc4-4bfe-a692-4aafa5dbe36d',5,'Fajar',NULL,1,'2026-11-27 10:00:00',2300000,0,0,2300000,2300000,0,'completed',NULL,'2026-11-27 10:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-27 03:00:00','2026-11-27 03:00:00'),(6,'INV-20261127-0002','2e53ff2d-8b63-41af-93e8-722935ae9c31',6,'Indah',NULL,1,'2026-11-27 14:00:00',2425000,0,0,2425000,2425000,0,'completed',NULL,'2026-11-27 14:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-27 07:00:00','2026-11-27 07:00:00'),(7,'INV-20261128-0001','cd4dd5a9-8f74-4251-acde-479051d76cdb',7,'Rani',NULL,1,'2026-11-28 10:00:00',2550000,0,0,2550000,2550000,0,'completed',NULL,'2026-11-28 10:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-28 03:00:00','2026-11-28 03:00:00'),(8,'INV-20261128-0002','9333949d-3413-462c-b558-dfe2933b3433',8,'Sari',NULL,1,'2026-11-28 14:00:00',2675000,0,0,2675000,2675000,0,'completed',NULL,'2026-11-28 14:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-28 07:00:00','2026-11-28 07:00:00'),(9,'INV-20261129-0001','e00ff66e-f493-47ec-b612-396e1504f5a1',1,'Ayu',NULL,1,'2026-11-29 10:00:00',2800000,0,0,2800000,2800000,0,'completed',NULL,'2026-11-29 10:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-29 03:00:00','2026-11-29 03:00:00'),(10,'INV-20261129-0002','74580160-8e0f-452d-ad3d-69203add5b45',2,'Budi',NULL,1,'2026-11-29 14:00:00',2925000,0,0,2925000,2925000,0,'completed',NULL,'2026-11-29 14:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-29 07:00:00','2026-11-29 07:00:00'),(11,'INV-20261130-0001','3f4348af-f5b3-4b25-90f3-b0528bbc757f',3,'Citra',NULL,1,'2026-11-30 10:00:00',3050000,0,0,3050000,3050000,0,'completed',NULL,'2026-11-30 10:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-30 03:00:00','2026-11-30 03:00:00'),(12,'INV-20261130-0002','7cfc426f-40dc-4d7e-91d9-395f68536b91',4,'Dewi',NULL,1,'2026-11-30 14:00:00',3175000,0,0,3175000,3175000,0,'completed',NULL,'2026-11-30 14:00:00',NULL,NULL,NULL,NULL,NULL,'2026-11-30 07:00:00','2026-11-30 07:00:00'),(13,'INV-20261201-0001','2d3e3933-6a71-4d7a-b137-aa41facb2e63',5,'Fajar',NULL,1,'2026-12-01 10:00:00',3300000,0,0,3300000,3300000,0,'completed',NULL,'2026-12-01 10:00:00',NULL,NULL,NULL,NULL,NULL,'2026-12-01 03:00:00','2026-12-01 03:00:00'),(14,'INV-20261201-0002','45ebb320-17e7-487e-8641-a608fb92890d',6,'Indah',NULL,1,'2026-12-01 14:00:00',3425000,0,0,3425000,3425000,0,'completed',NULL,'2026-12-01 14:00:00',NULL,NULL,NULL,NULL,NULL,'2026-12-01 07:00:00','2026-12-01 07:00:00'),(15,NULL,'b61c87fe-d1a5-4bad-9450-2cae28f2ef4f',NULL,NULL,NULL,1,NULL,8100000,0,0,8100000,0,0,'discarded',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-05 06:44:58','2026-12-05 08:03:31'),(16,'INV-20261205-0001','1218571b-a673-49a2-b488-2847ecda88ed',NULL,'ZACKY','081234567890',1,'2026-12-05 20:36:26',3675000,0,0,3675000,3675000,0,'completed','buat lamaran','2026-12-05 20:36:26',NULL,NULL,NULL,NULL,NULL,'2026-12-05 13:36:16','2026-12-05 13:36:26');
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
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
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `inventory_item_id` bigint unsigned NOT NULL,
  `movement_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `previous_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `stock_movements_reference_type_reference_id_index` (`reference_type`,`reference_id`),
  KEY `stock_movements_created_by_foreign` (`created_by`),
  KEY `stock_movements_inventory_item_id_created_at_index` (`inventory_item_id`,`created_at`),
  KEY `stock_movements_movement_type_index` (`movement_type`),
  CONSTRAINT `stock_movements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `stock_movements_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES (1,1,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(2,2,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(3,3,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(4,4,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(5,5,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(6,6,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(7,7,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(8,8,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(9,9,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(10,10,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(11,11,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(12,12,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(13,13,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(14,14,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(15,15,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(16,16,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(17,17,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(18,18,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(19,19,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(20,20,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(21,21,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(22,22,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(23,23,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(24,24,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(25,25,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(26,26,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(27,27,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(28,28,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(29,29,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(30,30,'stock_in',NULL,'available',NULL,NULL,'Penerimaan awal barang.',1,'2026-11-20 17:00:00'),(31,1,'sold','available','sold','App\\Models\\Sale',1,'Penjualan invoice INV-20261125-0001.',1,'2026-11-25 03:00:00'),(32,2,'sold','available','sold','App\\Models\\Sale',2,'Penjualan invoice INV-20261125-0002.',1,'2026-11-25 07:00:00'),(33,3,'sold','available','sold','App\\Models\\Sale',3,'Penjualan invoice INV-20261126-0001.',1,'2026-11-26 03:00:00'),(34,4,'sold','available','sold','App\\Models\\Sale',4,'Penjualan invoice INV-20261126-0002.',1,'2026-11-26 07:00:00'),(35,5,'sold','available','sold','App\\Models\\Sale',5,'Penjualan invoice INV-20261127-0001.',1,'2026-11-27 03:00:00'),(36,6,'sold','available','sold','App\\Models\\Sale',6,'Penjualan invoice INV-20261127-0002.',1,'2026-11-27 07:00:00'),(37,7,'sold','available','sold','App\\Models\\Sale',7,'Penjualan invoice INV-20261128-0001.',1,'2026-11-28 03:00:00'),(38,8,'sold','available','sold','App\\Models\\Sale',8,'Penjualan invoice INV-20261128-0002.',1,'2026-11-28 07:00:00'),(39,9,'sold','available','sold','App\\Models\\Sale',9,'Penjualan invoice INV-20261129-0001.',1,'2026-11-29 03:00:00'),(40,10,'sold','available','sold','App\\Models\\Sale',10,'Penjualan invoice INV-20261129-0002.',1,'2026-11-29 07:00:00'),(41,11,'sold','available','sold','App\\Models\\Sale',11,'Penjualan invoice INV-20261130-0001.',1,'2026-11-30 03:00:00'),(42,12,'sold','available','sold','App\\Models\\Sale',12,'Penjualan invoice INV-20261130-0002.',1,'2026-11-30 07:00:00'),(43,13,'sold','available','sold','App\\Models\\Sale',13,'Penjualan invoice INV-20261201-0001.',1,'2026-12-01 03:00:00'),(44,14,'sold','available','sold','App\\Models\\Sale',14,'Penjualan invoice INV-20261201-0002.',1,'2026-12-01 07:00:00'),(45,16,'sold','available','sold','App\\Models\\Sale',16,'Penjualan invoice INV-20261205-0001.',1,'2026-12-05 13:36:26');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `store_settings`
--

DROP TABLE IF EXISTS `store_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `store_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `store_name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Nama Toko',
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receipt_footer` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_prefix` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INV',
  `default_receipt_size` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '80',
  `default_label_layout` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'thermal',
  `label_width_mm` decimal(6,2) NOT NULL DEFAULT '50.00',
  `label_height_mm` decimal(6,2) NOT NULL DEFAULT '25.00',
  `label_margin_top_mm` decimal(5,2) NOT NULL DEFAULT '1.50',
  `label_margin_right_mm` decimal(5,2) NOT NULL DEFAULT '1.50',
  `label_margin_bottom_mm` decimal(5,2) NOT NULL DEFAULT '1.50',
  `label_margin_left_mm` decimal(5,2) NOT NULL DEFAULT '1.50',
  `label_font_size_pt` decimal(4,1) NOT NULL DEFAULT '7.5',
  `currency_display` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'IDR',
  `timezone` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Asia/Jakarta',
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `store_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `store_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `store_settings`
--

LOCK TABLES `store_settings` WRITE;
/*!40000 ALTER TABLE `store_settings` DISABLE KEYS */;
INSERT INTO `store_settings` VALUES (1,'Anara Gold Shop','store/fZzjIcxWrGRJLvfeFDOSvcGVC64Sz4vjuMiSmJhx.png','Bogor Kasohor','081234567890','Terima kasih sudah berbelanja di toko kami','INV','80','a4',100.00,30.00,1.50,1.50,1.50,1.50,11.0,'IDR','Asia/Jakarta',1,'2026-12-01 15:21:35','2026-12-18 15:55:14');
/*!40000 ALTER TABLE `store_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `suppliers_name_index` (`name`),
  KEY `suppliers_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,'Pemasok Nusantara',NULL,'Jl. Cikini Raya No. 45, Jakarta Pusat','Pemasok utama perhiasan emas',1,'2026-12-01 14:55:31','2026-12-01 14:55:31');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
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
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `two_factor_secret` text COLLATE utf8mb4_unicode_ci,
  `two_factor_recovery_codes` text COLLATE utf8mb4_unicode_ci,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `role` enum('owner','admin','cashier') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cashier',
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Admin','admin@gmail.com',NULL,'$2y$12$XgAve8zjTcwH4QmpOh3eEuiPk170G9dTAiED7vcR6GG4EdchadqkG',NULL,NULL,NULL,NULL,'2026-12-01 14:32:23','2026-12-01 14:54:42','owner');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'gold_shop'
--

--
-- Dumping routines for database 'gold_shop'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-18 23:49:22
