-- ============================================================================
-- Flouricia.id — Skema Database MySQL (Kompatibel dengan phpMyAdmin / MySQL 8)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `flouricia_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `flouricia_db`;

-- 1. Pengaturan Profil & Lokasi Workshop Toko
CREATE TABLE IF NOT EXISTS `shop_settings` (
  `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
  `brand_name` VARCHAR(120) NOT NULL DEFAULT 'Flouricia.id',
  `tagline` VARCHAR(120) NOT NULL DEFAULT 'Boutique Florist',
  `workshop_name` VARCHAR(150) NOT NULL DEFAULT 'Workshop & Kantor Flouricia.id',
  `announcement_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `announcement_text` TEXT NULL,
  `whatsapp` VARCHAR(30) NOT NULL DEFAULT '628xxxxxxxxxx',
  `whatsapp_display` VARCHAR(40) NOT NULL DEFAULT '08xxxxxxxxxx',
  `instagram` VARCHAR(80) NOT NULL DEFAULT '@flouricia.id',
  `instagram_url` VARCHAR(255) NOT NULL DEFAULT 'https://instagram.com/flouricia.id',
  `tiktok` VARCHAR(80) NOT NULL DEFAULT '@flouricia.id',
  `tiktok_url` VARCHAR(255) NOT NULL DEFAULT 'https://tiktok.com/@flouricia.id',
  `email` VARCHAR(120) NOT NULL DEFAULT 'hello@flouricia.id',
  `address` TEXT NULL,
  `operating_hours` VARCHAR(120) NOT NULL DEFAULT 'Senin–Sabtu, 08.00–17.00',
  `maps_embed_url` TEXT NULL,
  `store_lat` DECIMAL(10, 6) NOT NULL DEFAULT -6.200000,
  `store_lng` DECIMAL(10, 6) NOT NULL DEFAULT 106.816666,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Pengaturan Umum Pengiriman & Biaya Layanan Tambahan
CREATE TABLE IF NOT EXISTS `shipping_settings` (
  `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `mode` ENUM('tiered', 'per_km') NOT NULL DEFAULT 'tiered',
  `is_round_trip` TINYINT(1) NOT NULL DEFAULT 1,
  `road_factor` DECIMAL(4, 2) NOT NULL DEFAULT 1.25,
  `base_fee` INT UNSIGNED NOT NULL DEFAULT 20000,
  `base_distance_km` DECIMAL(6, 1) NOT NULL DEFAULT 15.0,
  `price_per_km` INT UNSIGNED NOT NULL DEFAULT 2000,
  `max_distance_km` DECIMAL(6, 1) NOT NULL DEFAULT 90.0,
  `free_shipping_min_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `same_day_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `night_delivery_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `heavy_item_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `packaging_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `pickup_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `notes` TEXT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Tarif Pengiriman Jarak PP (Upah Trip + BBM = Total)
CREATE TABLE IF NOT EXISTS `shipping_tiers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `label` VARCHAR(80) NOT NULL,
  `min_km` DECIMAL(6, 1) NOT NULL DEFAULT 0.0,
  `max_km` DECIMAL(6, 1) NOT NULL DEFAULT 0.0,
  `trip_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `fuel_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `eta` VARCHAR(60) NOT NULL DEFAULT '45–60 menit',
  `note` VARCHAR(20) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Pengaturan Pemesanan, Pembayaran & Template WhatsApp
CREATE TABLE IF NOT EXISTS `order_settings` (
  `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
  `free_greeting_card` TINYINT(1) NOT NULL DEFAULT 1,
  `min_preorder_hours` INT UNSIGNED NOT NULL DEFAULT 2,
  `payment_methods` VARCHAR(255) NOT NULL DEFAULT 'Transfer Bank (BCA / Mandiri), QRIS, E-Wallet',
  `bank_info` VARCHAR(255) NOT NULL DEFAULT 'BCA 1234567890 a.n. Flouricia.id (contoh, silakan ganti)',
  `wa_greeting` TEXT NULL,
  `wa_order_template` TEXT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Katalog Produk
CREATE TABLE IF NOT EXISTS `products` (
  `id` VARCHAR(120) NOT NULL PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `price` INT UNSIGNED NOT NULL DEFAULT 0,
  `badge` VARCHAR(40) NOT NULL DEFAULT '',
  `image` VARCHAR(500) NOT NULL DEFAULT '',
  `description` TEXT NULL,
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `needs_car` TINYINT(1) NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Akun Administrator
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Pesan Masuk dari Form Hubungi Kami
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `contact_info` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Kategori Produk
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(80) NOT NULL UNIQUE,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
