-- =============================================================================
-- SportsCourt — Database Export (Pure PHP & MySQLi Final Project)
-- Engine   : InnoDB | Charset: utf8mb4_unicode_ci | Timezone: UTC (+00:00)
-- Tables   : 9 Domain Tables (users, sports, venues, venue_images,
--            operating_hours, courts, court_blocks, bookings,
--            booking_status_histories)
--
-- Cara Import di XAMPP / phpMyAdmin:
--   1. Buat database baru bernama `sportscourt` (Collation: utf8mb4_unicode_ci)
--   2. Pilih database `sportscourt`, buka tab Import, lalu pilih file ini.
--
-- Akun Demo (seluruh password: Rahasia12):
--   - Pelanggan 1 : andi@sportscourt.test  (atau andi@demo.test)
--   - Pelanggan 2 : bima@sportscourt.test  (atau bima@demo.test)
--   - Owner 1     : sari@sportscourt.test  (atau sari@demo.test)
--   - Owner 2     : raka@sportscourt.test  (atau raka@demo.test)
--   - Admin       : admin@sportscourt.test (atau admin@demo.test)
-- =============================================================================

-- Inisialisasi sesi import: paksa UTF-8 penuh, UTC (+00:00), dan tunda pengecekan FK sementara
SET NAMES utf8mb4;
SET TIME_ZONE = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- -----------------------------------------------------------------------------
-- 1. Tabel `users`
-- Menyimpan seluruh akun pengguna (customer, owner, admin), hash bcrypt password,
-- serta status moderasi (active/suspended). Email unik diindeks untuk autentikasi.
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','owner','admin') NOT NULL DEFAULT 'customer',
  `status` enum('active','suspended') NOT NULL DEFAULT 'active',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_status_index` (`role`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `email_verified_at`, `password`, `role`, `status`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Andi Pratama', 'andi@sportscourt.test', '081281001001', NULL, '$2y$12$dA57CHgY2gBLz9CtvEPyLOxeLwp3m0BKXw1UWIe4ubXRrlVo0sQWu', 'customer', 'active', NULL, '2026-12-05 04:41:58', '2026-12-05 04:41:58'),
(2, 'Bima Ramadhan', 'bima@sportscourt.test', '081281001002', NULL, '$2y$12$3yuBzz2Kuw2zn4U5JSdzmuZPg5EE/my/F.cUmyJZYaB2/JutVGjsa', 'customer', 'active', NULL, '2026-12-05 04:41:58', '2026-12-05 04:41:58'),
(3, 'Sari Wulandari', 'sari@sportscourt.test', '081281001003', NULL, '$2y$12$VxiU32qg7Gs4Crm9ZoRuXu9ESqEkgpQxQSicwfzEBQkkqD2kmQ3VS', 'owner', 'active', NULL, '2026-12-05 04:41:58', '2026-12-05 04:41:58'),
(4, 'Raka Aditya', 'raka@sportscourt.test', '081281001004', NULL, '$2y$12$a.7gHFqDioeGSxelG409NOlIjZwyTKYkYjwIusdhUnKvaB/Tl6IQ6', 'owner', 'active', NULL, '2026-12-05 04:41:58', '2026-12-05 04:41:58'),
(5, 'Admin SportsCourt', 'admin@sportscourt.test', '081281001005', NULL, '$2y$12$xtV6ET96iDG/yLLm1XANQ.KbXNy/NZY3Sbcce5v0274bHa1zPxf5m', 'admin', 'active', NULL, '2026-12-05 04:41:58', '2026-12-05 04:41:58');

-- -----------------------------------------------------------------------------
-- 2. Tabel `sports`
-- Data master kategori olahraga (Badminton, Futsal, Basket, Tenis, Padel).
-- Menonaktifkan kategori (is_active=0) menyembunyikannya dari filter tanpa memutus FK.
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `sports`;
CREATE TABLE `sports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sports_name_unique` (`name`),
  UNIQUE KEY `sports_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sports` (`id`, `name`, `slug`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Badminton', 'badminton', 1, '2026-12-05 04:41:57', '2026-12-05 04:41:57'),
(2, 'Futsal', 'futsal', 1, '2026-12-05 04:41:57', '2026-12-05 04:41:57'),
(3, 'Basket', 'basket', 1, '2026-12-05 04:41:57', '2026-12-05 04:41:57'),
(4, 'Tenis', 'tenis', 1, '2026-12-05 04:41:57', '2026-12-05 04:41:57'),
(5, 'Padel', 'padel', 1, '2026-12-05 04:41:57', '2026-12-05 04:41:57');

-- -----------------------------------------------------------------------------
-- 3. Tabel `venues`
-- Profil fasilitas olahraga milik owner beserta alur moderasi (pending_verification,
-- approved, rejected, suspended), zona waktu lokal Indonesia, fasilitas JSON, dan soft-delete.
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `venues`;
CREATE TABLE `venues` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `owner_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `address` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL,
  `province` varchar(100) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `timezone` varchar(40) NOT NULL DEFAULT 'Asia/Jakarta',
  `facilities` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`facilities`)),
  `status` enum('pending_verification','approved','rejected','suspended') NOT NULL DEFAULT 'pending_verification',
  `status_reason` varchar(500) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `venues_slug_unique` (`slug`),
  KEY `venues_owner_id_index` (`owner_id`),
  KEY `venues_verified_by_foreign` (`verified_by`),
  KEY `venues_status_active_city_index` (`status`,`is_active`,`city`),
  KEY `venues_name_index` (`name`),
  CONSTRAINT `venues_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`),
  CONSTRAINT `venues_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `venues` (`id`, `owner_id`, `name`, `slug`, `description`, `address`, `city`, `province`, `phone`, `timezone`, `facilities`, `status`, `status_reason`, `verified_at`, `verified_by`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 3, 'GOR Citra Bandung', 'gor-citra-bandung', 'Lapangan badminton dan futsal indoor dengan area parkir di Bandung.', 'Jl. Soekarno-Hatta No. 148', 'Bandung', 'Jawa Barat', '0225550113', 'Asia/Jakarta', '["parking","toilet"]', 'approved', NULL, '2026-12-05 04:41:58', 5, 1, '2026-12-05 04:41:58', '2026-12-05 04:41:58', NULL),
(2, 3, 'Gelanggang Palmerah', 'gelanggang-palmerah', 'Gelanggang olahraga indoor untuk latihan basket dan kegiatan komunitas.', 'Jl. Palmerah Barat No. 36', 'Jakarta Barat', 'DKI Jakarta', '0215550147', 'Asia/Jakarta', '["parking","toilet"]', 'pending_verification', NULL, NULL, NULL, 1, '2026-12-05 04:41:58', '2026-12-05 04:41:58', NULL),
(3, 4, 'Manyar Futsal Center', 'manyar-futsal-center', 'Lapangan futsal dalam ruangan di kawasan Manyar, Surabaya.', 'Jl. Manyar Kertoarjo No. 18', 'Surabaya', 'Jawa Timur', '0315550122', 'Asia/Jakarta', '["parking"]', 'rejected', 'Mohon lengkapi deskripsi permukaan lapangan dan nomor telepon operasional aktif.', NULL, NULL, 0, '2026-12-05 04:41:58', '2026-12-05 04:41:58', NULL),
(4, 4, 'Setia Budi Tennis Center', 'setia-budi-tennis-center', 'Lapangan tenis di kawasan Setia Budi, Medan.', 'Jl. Setia Budi No. 72', 'Medan', 'Sumatera Utara', '0615550138', 'Asia/Jakarta', '["parking"]', 'suspended', 'Ditangguhkan sementara karena renovasi fasilitas utama.', NULL, NULL, 0, '2026-12-05 04:41:58', '2026-12-05 04:41:58', NULL),
(5, 4, 'Metropolitan Sport Hall', 'metropolitan-sport-hall', 'Gedung olahraga di kawasan Ciputat Raya dengan tiga lapangan basket dan dua lapangan tenis. Cek jadwal tiap lapangan untuk latihan, sesi komunitas, atau permainan bersama teman.', 'Jl. Ciputat Raya No. 5', 'Jakarta Selatan', 'DKI Jakarta', '0215550146', 'Asia/Jakarta', '["parking","toilet","shower","canteen"]', 'approved', NULL, '2026-12-05 04:41:58', 5, 1, '2026-12-05 04:41:58', '2026-12-05 04:41:58', NULL),
(6, 4, 'Tunas Badminton Hall Fatmawati', 'tunas-badminton-hall-fatmawati', 'Gedung badminton indoor di Fatmawati dengan empat lapangan berlantai kayu. Jendela tinggi memberi cahaya alami untuk sesi latihan dan permainan ganda.', 'Jl. RS Fatmawati No. 31', 'Jakarta Selatan', 'DKI Jakarta', '0215550145', 'Asia/Jakarta', '["parking","toilet","shower","locker"]', 'approved', NULL, '2026-12-05 04:41:58', 5, 1, '2026-12-05 04:41:58', '2026-12-05 04:41:58', NULL),
(7, 4, 'The Cage Arena Kebayoran', 'the-cage-arena-kebayoran', 'Tiga lapangan futsal terbuka di Kebayoran dengan pagar pembatas dan jaring di sekeliling area bermain. Lapangan dapat dipilih untuk latihan maupun sparing antartim.', 'Jl. Radio Dalam No. 45', 'Jakarta Selatan', 'DKI Jakarta', '0215550144', 'Asia/Jakarta', '["parking","toilet","canteen"]', 'approved', NULL, '2026-12-05 04:41:58', 5, 1, '2026-12-05 04:41:58', '2026-12-05 04:41:58', NULL),
(8, 4, 'Champion Futsal Cilandak', 'champion-futsal-cilandak', 'Arena futsal indoor di Cilandak dengan empat lapangan dan tribun di sisi arena. Cocok untuk latihan tim dan pertandingan lima lawan lima.', 'Jl. TB Simatupang Kav. 24', 'Jakarta Selatan', 'DKI Jakarta', '0215550143', 'Asia/Jakarta', '["parking","toilet","locker"]', 'approved', NULL, '2026-12-05 04:41:58', 5, 1, '2026-12-05 04:41:58', '2026-12-05 04:41:58', NULL),
(9, 4, 'GOR Bulutangkis Senayan', 'gor-bulutangkis-senayan', 'GOR badminton indoor di kawasan Senayan dengan delapan lapangan. Tribun di sisi gedung memberi ruang bagi penonton saat latihan klub atau pertandingan.', 'Jl. Asia Afrika No. 8', 'Jakarta Selatan', 'DKI Jakarta', '0215550142', 'Asia/Jakarta', '["parking","toilet","shower"]', 'approved', NULL, '2026-12-05 04:41:58', 5, 1, '2026-12-05 04:41:58', '2026-12-05 04:41:58', NULL),
(10, 4, 'Grand Futsal Lebak Bulus', 'grand-futsal-lebak-bulus', 'Grand Futsal Lebak Bulus menyediakan fasilitas olahraga indoor berkualitas tinggi di Jakarta Selatan dengan area parkir luas, kamar mandi air panas, musholla, dan ruang tunggu nyaman.', 'Jl. Lebak Bulus Raya No. 12', 'Jakarta Selatan', 'DKI Jakarta', '0215550141', 'Asia/Jakarta', '["parking","shower","musholla","canteen"]', 'approved', NULL, '2026-12-05 04:41:58', 5, 1, '2026-12-05 04:41:58', '2026-12-05 04:41:58', NULL);

-- -----------------------------------------------------------------------------
-- 4. Tabel `venue_images`
-- Galeri foto venue (maksimal 5 foto/venue). Foto sort_order terkecil menjadi sampul utama.
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `venue_images`;
CREATE TABLE `venue_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `venue_id` bigint(20) unsigned NOT NULL,
  `path` varchar(255) NOT NULL,
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `venue_images_venue_sort_index` (`venue_id`,`sort_order`),
  CONSTRAINT `venue_images_venue_id_foreign` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. Tabel `operating_hours`
-- Jam operasional mingguan per venue untuk 7 hari ISO-8601 (1=Senin .. 7=Minggu).
-- Kombinasi (venue_id, day_of_week) bersifat unik.
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `operating_hours`;
CREATE TABLE `operating_hours` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `venue_id` bigint(20) unsigned NOT NULL,
  `day_of_week` tinyint(3) unsigned NOT NULL,
  `is_closed` tinyint(1) NOT NULL DEFAULT 0,
  `open_hour` tinyint(3) unsigned DEFAULT NULL,
  `close_hour` tinyint(3) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `operating_hours_venue_day_unique` (`venue_id`,`day_of_week`),
  CONSTRAINT `operating_hours_venue_id_foreign` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `operating_hours` (`id`, `venue_id`, `day_of_week`, `is_closed`, `open_hour`, `close_hour`, `created_at`, `updated_at`) VALUES
(1,1,1,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(2,1,2,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(3,1,3,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(4,1,4,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(5,1,5,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(6,1,6,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(7,1,7,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(8,2,1,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(9,2,2,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(10,2,3,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(11,2,4,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(12,2,5,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(13,2,6,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(14,2,7,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(15,3,1,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(16,3,2,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(17,3,3,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(18,3,4,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(19,3,5,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(20,3,6,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(21,3,7,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(22,4,1,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(23,4,2,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(24,4,3,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(25,4,4,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(26,4,5,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(27,4,6,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(28,4,7,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(29,5,1,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(30,5,2,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(31,5,3,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(32,5,4,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(33,5,5,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(34,5,6,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(35,5,7,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(36,6,1,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(37,6,2,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(38,6,3,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(39,6,4,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(40,6,5,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(41,6,6,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(42,6,7,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(43,7,1,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(44,7,2,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(45,7,3,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(46,7,4,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(47,7,5,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(48,7,6,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(49,7,7,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(50,8,1,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(51,8,2,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(52,8,3,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(53,8,4,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(54,8,5,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(55,8,6,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(56,8,7,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(57,9,1,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(58,9,2,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(59,9,3,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(60,9,4,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(61,9,5,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(62,9,6,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(63,9,7,0,8,22,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(64,10,1,0,7,23,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(65,10,2,0,7,23,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(66,10,3,0,7,23,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(67,10,4,0,7,23,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(68,10,5,0,7,23,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(69,10,6,0,6,24,'2026-12-05 04:41:58','2026-12-05 04:41:58'),
(70,10,7,0,6,24,'2026-12-05 04:41:58','2026-12-05 04:41:58');

-- -----------------------------------------------------------------------------
-- 6. Tabel `courts`
-- Daftar lapangan pada setiap venue, relasi kategori olahraga, tarif per jam (DECIMAL),
-- status aktif, dan dukungan soft-delete agar histori booking lama tetap utuh.
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `courts`;
CREATE TABLE `courts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `venue_id` bigint(20) unsigned NOT NULL,
  `sport_id` bigint(20) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `price_per_hour` decimal(12,2) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `courts_venue_active_index` (`venue_id`,`is_active`),
  KEY `courts_sport_active_index` (`sport_id`,`is_active`),
  KEY `courts_price_per_hour_index` (`price_per_hour`),
  CONSTRAINT `courts_sport_id_foreign` FOREIGN KEY (`sport_id`) REFERENCES `sports` (`id`),
  CONSTRAINT `courts_venue_id_foreign` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `courts` (`id`, `venue_id`, `sport_id`, `name`, `description`, `price_per_hour`, `image_path`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1,1,1,'Court A','Lapangan badminton indoor dengan net dan marka permainan.',75000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(2,1,2,'Court B','Lapangan futsal indoor dengan gawang berjaring dan garis batas permainan.',75000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(3,2,3,'Court C',NULL,75000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(4,4,4,'Court D',NULL,75000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(5,5,3,'Lapangan 01','Lapangan basket dengan ring dan marka permainan.',175000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(6,5,4,'Lapangan 02','Lapangan tenis dengan net terpasang dan marka permainan tunggal serta ganda.',175000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(7,5,3,'Lapangan 03','Lapangan basket dengan ring dan marka permainan.',175000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(8,5,4,'Lapangan 04','Lapangan tenis dengan net terpasang dan marka permainan tunggal serta ganda.',175000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(9,5,3,'Lapangan 05','Lapangan basket dengan ring dan marka permainan.',175000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(10,6,1,'Lapangan 01','Lantai kayu indoor dengan net terpasang dan marka permainan tunggal serta ganda.',140000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(11,6,1,'Lapangan 02','Lantai kayu indoor dengan net terpasang dan marka permainan tunggal serta ganda.',140000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(12,6,1,'Lapangan 03','Lantai kayu indoor dengan net terpasang dan marka permainan tunggal serta ganda.',140000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(13,6,1,'Lapangan 04','Lantai kayu indoor dengan net terpasang dan marka permainan tunggal serta ganda.',140000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(14,7,2,'Lapangan 01','Rumput sintetis outdoor dengan gawang berjaring dan pembatas di sisi lapangan.',180000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(15,7,2,'Lapangan 02','Rumput sintetis outdoor dengan gawang berjaring dan pembatas di sisi lapangan.',180000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(16,7,2,'Lapangan 03','Rumput sintetis outdoor dengan gawang berjaring dan pembatas di sisi lapangan.',180000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(17,8,2,'Lapangan 01','Lapangan futsal indoor dengan permukaan rata, gawang berjaring, dan marka pertandingan.',160000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(18,8,2,'Lapangan 02','Lapangan futsal indoor dengan permukaan rata, gawang berjaring, dan marka pertandingan.',160000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(19,8,2,'Lapangan 03','Lapangan futsal indoor dengan permukaan rata, gawang berjaring, dan marka pertandingan.',160000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(20,8,2,'Lapangan 04','Lapangan futsal indoor dengan permukaan rata, gawang berjaring, dan marka pertandingan.',160000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(21,9,1,'Lapangan 01','Karpet badminton indoor dengan net terpasang dan marka permainan tunggal serta ganda.',110000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(22,9,1,'Lapangan 02','Karpet badminton indoor dengan net terpasang dan marka permainan tunggal serta ganda.',110000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(23,9,1,'Lapangan 03','Karpet badminton indoor dengan net terpasang dan marka permainan tunggal serta ganda.',110000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(24,9,1,'Lapangan 04','Karpet badminton indoor dengan net terpasang dan marka permainan tunggal serta ganda.',110000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(25,9,1,'Lapangan 05','Karpet badminton indoor dengan net terpasang dan marka permainan tunggal serta ganda.',110000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(26,9,1,'Lapangan 06','Karpet badminton indoor dengan net terpasang dan marka permainan tunggal serta ganda.',110000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(27,9,1,'Lapangan 07','Karpet badminton indoor dengan net terpasang dan marka permainan tunggal serta ganda.',110000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(28,9,1,'Lapangan 08','Karpet badminton indoor dengan net terpasang dan marka permainan tunggal serta ganda.',110000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(29,10,2,'Lapangan 01 Sintetis','Rumput sintetis monofilamen dengan peredam kejut.',150000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(30,10,2,'Lapangan 02 Interlock','Lantai polypropylene interlock standar kompetisi.',130000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(31,10,1,'Court A Karpet Indoor','Karpet vinyl BWF grade anti-selip.',120000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(32,10,1,'Lapangan 04','Karpet badminton indoor standar latihan klub.',120000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(33,10,2,'Lapangan 05','Lapangan futsal indoor ventilasi silang.',120000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL),
(34,10,1,'Lapangan 06','Karpet badminton indoor pencahayaan LED.',120000.00,NULL,1,'2026-12-05 04:41:58','2026-12-05 04:41:58',NULL);

-- -----------------------------------------------------------------------------
-- 7. Tabel `court_blocks`
-- Blokir jadwal lapangan oleh pemilik (perawatan/turnamen internal) dalam interval UTC.
-- Diindeks pada (court_id, start_at, end_at) untuk cek irisan jadwal secara cepat.
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `court_blocks`;
CREATE TABLE `court_blocks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `court_id` bigint(20) unsigned NOT NULL,
  `start_at` datetime NOT NULL,
  `end_at` datetime NOT NULL,
  `reason` varchar(255) NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `court_blocks_created_by_foreign` (`created_by`),
  KEY `court_blocks_court_range_index` (`court_id`,`start_at`,`end_at`),
  CONSTRAINT `court_blocks_court_id_foreign` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `court_blocks_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `court_blocks` (`id`, `court_id`, `start_at`, `end_at`, `reason`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 29, '2026-12-26 05:00:00', '2026-12-26 07:00:00', 'Perawatan berkala rumput sintetis', 4, '2026-12-09 08:00:00', '2026-12-09 08:00:00');

-- -----------------------------------------------------------------------------
-- 8. Tabel `bookings`
-- Transaksi pemesanan lapangan berinterval setengah-terbuka UTC [start_at, end_at),
-- snapshot tarif per jam & total harga server-side, status siklus hidup, dan batas expires_at.
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `court_id` bigint(20) unsigned NOT NULL,
  `start_at` datetime NOT NULL,
  `end_at` datetime NOT NULL,
  `price_per_hour` decimal(12,2) NOT NULL,
  `total_price` decimal(12,2) NOT NULL,
  `status` enum('pending','confirmed','rejected','cancelled','completed','expired') NOT NULL DEFAULT 'pending',
  `expires_at` datetime DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bookings_code_unique` (`code`),
  KEY `bookings_court_id_start_at_end_at_index` (`court_id`,`start_at`,`end_at`),
  KEY `bookings_user_id_start_at_index` (`user_id`,`start_at`),
  KEY `bookings_status_expires_at_index` (`status`,`expires_at`),
  KEY `bookings_status_end_at_index` (`status`,`end_at`),
  CONSTRAINT `bookings_court_id_foreign` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`),
  CONSTRAINT `bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `bookings` (`id`, `code`, `user_id`, `court_id`, `start_at`, `end_at`, `price_per_hour`, `total_price`, `status`, `expires_at`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'SC-K6P9D4HS', 1, 1, '2026-12-13 03:00:00', '2026-12-13 04:00:00', 75000.00, 75000.00, 'expired', NULL, NULL, '2026-12-05 03:41:58', '2026-12-05 05:42:00'),
(2, 'SC-3ZX7M5KL', 1, 1, '2026-12-14 03:00:00', '2026-12-14 04:00:00', 75000.00, 75000.00, 'rejected', NULL, 'Latihan ganda putra', '2026-12-05 03:51:58', '2026-12-05 04:41:58'),
(3, 'SC-N4T8V6QA', 1, 1, '2026-12-15 03:00:00', '2026-12-15 04:00:00', 75000.00, 75000.00, 'cancelled', NULL, NULL, '2026-12-05 04:01:58', '2026-12-05 04:41:58'),
(4, 'SC-R9F2L7DC', 1, 1, '2026-12-02 03:00:00', '2026-12-02 04:00:00', 75000.00, 75000.00, 'completed', NULL, NULL, '2026-12-01 04:11:58', '2026-12-02 04:05:00'),
(5, 'SC-6WQ8H3NR', 1, 29, '2026-12-27 11:00:00', '2026-12-27 13:00:00', 150000.00, 300000.00, 'confirmed', NULL, 'Sparing futsal komunitas kampus', '2026-12-09 04:21:58', '2026-12-09 04:41:58'),
(6, 'SC-P7M4K2TX', 1, 17, '2026-12-28 03:00:00', '2026-12-28 04:00:00', 160000.00, 160000.00, 'pending', '2026-12-28 01:00:00', 'Mohon siapkan rompi tim', '2026-12-09 04:31:58', '2026-12-09 04:31:58'),
(7, 'SC-B8C3Y5VW', 2, 2, '2026-12-25 03:00:00', '2026-12-25 04:00:00', 75000.00, 75000.00, 'confirmed', NULL, NULL, '2026-12-09 04:36:58', '2026-12-09 04:41:58');

-- -----------------------------------------------------------------------------
-- 9. Tabel `booking_status_histories`
-- Audit trail kronologis setiap transisi status booking (aktor pengguna atau NULL jika sistem).
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `booking_status_histories`;
CREATE TABLE `booking_status_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `from_status` enum('pending','confirmed','rejected','cancelled','completed','expired') DEFAULT NULL,
  `to_status` enum('pending','confirmed','rejected','cancelled','completed','expired') NOT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `booking_status_histories_changed_by_foreign` (`changed_by`),
  KEY `booking_status_histories_booking_id_created_at_index` (`booking_id`,`created_at`),
  CONSTRAINT `booking_status_histories_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  CONSTRAINT `booking_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `booking_status_histories` (`id`, `booking_id`, `from_status`, `to_status`, `changed_by`, `reason`, `created_at`) VALUES
(1, 1, NULL, 'pending', 1, NULL, '2026-12-05 03:41:58'),
(2, 1, 'pending', 'expired', NULL, 'Kedaluwarsa otomatis', '2026-12-05 05:42:00'),
(3, 2, NULL, 'pending', 1, NULL, '2026-12-05 03:51:58'),
(4, 2, 'pending', 'rejected', 3, 'Jadwal bentrok turnamen internal gedung', '2026-12-05 04:41:58'),
(5, 3, NULL, 'pending', 1, NULL, '2026-12-05 04:01:58'),
(6, 3, 'pending', 'cancelled', 1, 'Perubahan jadwal anggota tim', '2026-12-05 04:41:58'),
(7, 4, NULL, 'pending', 1, NULL, '2026-12-01 04:11:58'),
(8, 4, 'pending', 'confirmed', 3, NULL, '2026-12-01 04:30:00'),
(9, 4, 'confirmed', 'completed', NULL, 'Jadwal selesai', '2026-12-02 04:05:00'),
(10, 5, NULL, 'pending', 1, NULL, '2026-12-09 04:21:58'),
(11, 5, 'pending', 'confirmed', 4, NULL, '2026-12-09 04:41:58'),
(12, 6, NULL, 'pending', 1, NULL, '2026-12-09 04:31:58'),
(13, 7, NULL, 'pending', 2, NULL, '2026-12-09 04:36:58'),
(14, 7, 'pending', 'confirmed', 3, NULL, '2026-12-09 04:41:58');

-- Aktifkan kembali pemeriksaan integritas Foreign Key setelah seluruh tabel & seed selesai diimpor
SET FOREIGN_KEY_CHECKS = 1;
