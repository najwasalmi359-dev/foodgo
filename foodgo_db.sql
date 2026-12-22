-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for foodgo_db
CREATE DATABASE IF NOT EXISTS `foodgo_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `foodgo_db`;

-- Dumping structure for table foodgo_db.categories
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fa-utensils',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table foodgo_db.categories: ~5 rows (approximately)
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`, `created_at`) VALUES
	(1, 'Nasi', 'nasi', 'fa-bowl-rice', '2026-12-14 19:12:17'),
	(2, 'Mie', 'mie', 'fa-bowl-food', '2026-12-14 19:12:17'),
	(3, 'Ayam', 'ayam', 'fa-drumstick-bite', '2026-12-14 19:12:17'),
	(4, 'Minuman', 'minuman', 'fa-glass-water', '2026-12-14 19:12:17'),
	(5, 'Snack', 'snack', 'fa-cookie-bite', '2026-12-14 19:12:17');

-- Dumping structure for table foodgo_db.orders
CREATE TABLE IF NOT EXISTS `orders` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `order_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_phone` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shipping_address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_method` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'COD',
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('Menunggu Konfirmasi','Diproses','Selesai','Dibatalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu Konfirmasi',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_code` (`order_code`),
  KEY `fk_orders_user` (`user_id`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table foodgo_db.orders: ~0 rows (approximately)
INSERT INTO `orders` (`id`, `user_id`, `order_code`, `customer_name`, `customer_phone`, `shipping_address`, `payment_method`, `total_amount`, `status`, `notes`, `created_at`, `updated_at`) VALUES
	(1, 2, 'FG-20261215-0001', 'Rizky Pratama', '081298765432', 'Jl. Melati Indah No. 24, Kec. Baitussalam', 'COD', 52000.00, 'Selesai', 'Sambalnya dipisah ya.', '2026-12-14 19:12:17', '2026-12-14 19:12:17');

-- Dumping structure for table foodgo_db.order_items
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int unsigned NOT NULL,
  `product_id` int unsigned NOT NULL,
  `product_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `fk_order_items_order` (`order_id`),
  KEY `fk_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table foodgo_db.order_items: ~3 rows (approximately)
INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `unit_price`, `quantity`, `subtotal`) VALUES
	(1, 1, 1, 'Nasi Goreng Spesial', 25000.00, 1, 25000.00),
	(2, 1, 5, 'Ayam Geprek', 22000.00, 1, 22000.00),
	(3, 1, 7, 'Es Teh Manis', 5000.00, 1, 5000.00);

-- Dumping structure for table foodgo_db.products
CREATE TABLE IF NOT EXISTS `products` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int unsigned NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default-food.jpg',
  `is_popular` tinyint(1) NOT NULL DEFAULT '0',
  `is_available` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_products_category` (`category_id`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table foodgo_db.products: ~9 rows (approximately)
INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `price`, `image`, `is_popular`, `is_available`, `created_at`, `updated_at`) VALUES
	(1, 1, 'Nasi Goreng Spesial', 'Nasi goreng kampung gurih dengan telur mata sapi, suwiran ayam, acar, dan kerupuk.', 25000.00, 'nasi-goreng-spesial.png', 1, 1, '2026-12-14 19:12:17', '2026-12-14 19:41:50'),
	(2, 1, 'Nasi Ayam Bakar Madu', 'Nasi putih hangat disajikan dengan ayam bakar olesan madu, sambal terasi, dan lalapan segar.', 28000.00, 'nasi-ayam-bakar-madu.png', 1, 1, '2026-12-14 19:12:17', '2026-12-14 19:41:50'),
	(3, 2, 'Mie Ayam Bakso', 'Mie kenyal dengan topping ayam cincang berbumbu, bakso sapi, sawi hijau, dan kuah kaldu hangat.', 20000.00, 'mie-ayam-bakso.png', 1, 1, '2026-12-14 19:12:17', '2026-12-14 19:41:50'),
	(4, 2, 'Mie Goreng Jawa', 'Mie goreng bumbu tradisional dengan telur, sayuran segar, dan aroma bawang yang khas.', 19000.00, 'mie-goreng-jawa.png', 0, 1, '2026-12-14 19:12:17', '2026-12-14 19:41:50'),
	(5, 3, 'Ayam Geprek', 'Ayam goreng krispi yang digeprek dengan sambal bawang pedas nampol dan nasi putih hangat.', 22000.00, 'ayam-geprek.png', 1, 1, '2026-12-14 19:12:17', '2026-12-14 19:37:02'),
	(6, 3, 'Paket Ayam Crispy + Nasi', 'Potongan ayam goreng tepung renyah dipadukan dengan nasi putih dan saus sambal.', 24000.00, 'paket-ayam-crispy+nasi', 0, 1, '2026-12-14 19:12:17', '2026-12-14 19:54:32'),
	(7, 4, 'Es Teh Manis', 'Teh pilihan diseduh segar dengan gula asli dan es batu dingin menyegarkan.', 5000.00, 'es-teh-manis.png', 1, 1, '2026-12-14 19:12:17', '2026-12-14 19:41:50'),
	(8, 4, 'Es Jeruk Peras', 'Perasan jeruk segar dingin yang manis dan menyegarkan tenggorokan.', 8000.00, 'es-jeruk-peras.png', 0, 1, '2026-12-14 19:12:17', '2026-12-14 19:41:50'),
	(9, 5, 'Kentang Goreng Crispy', 'Kentang potong goreng renyah di luar dan lembut di dalam, disajikan dengan saus sambal.', 14000.00, 'kentang-goreng-crispy', 0, 1, '2026-12-14 19:12:17', '2026-12-14 19:54:32');

-- Dumping structure for table foodgo_db.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `role` enum('admin','customer') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table foodgo_db.users: ~2 rows (approximately)
INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `phone`, `address`, `role`, `created_at`) VALUES
	(1, 'Admin FoodGo', 'admin@foodgo.test', '$2y$10$wH8f7X9q2L5mN4pQ8rS1tO5uV6wX7yZ8aB9cD0eF1gH2iJ3kL4mN.', '081234567890', 'Kantor Operasional FoodGo, Jl. Merdeka No. 10', 'admin', '2026-12-14 19:12:17'),
	(2, 'Rizky Pratama', 'rizky@foodgo.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081298765432', 'Jl. Melati Indah No. 24, Kec. Baitussalam', 'customer', '2026-12-14 19:12:17'),
	(3, 'tirtaathaya', 'angkasalaptop86@gmail.com', '$2y$10$69DmerUaPWPP9pSXcbIg7OCR9VygwxWPYgQ671/VVj0e/GNFyIchu', '082280986523', 'baet', 'customer', '2026-12-14 19:29:57');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
