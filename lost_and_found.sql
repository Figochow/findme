

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";



CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'REGISTER', 'New user registered', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-05 09:44:34'),
(2, 1, 'LOGIN', 'User login successful', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-05 09:44:44'),
(3, 2, 'reset_password', 'Merest password user ID: 1', '::1', NULL, '2026-03-07 08:13:41'),
(4, 2, 'reset_password', 'Merest password user ID: 1', '::1', NULL, '2026-03-07 08:14:08'),
(5, 2, 'reset_password', 'Merest password user ID: 1', '::1', NULL, '2026-03-07 08:14:11');




CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



INSERT INTO `categories` (`id`, `name`, `description`, `icon`, `created_at`) VALUES
(21, 'Elektronik', 'Barang-barang elektronik seperti handphone, laptop, tablet, power bank, charger, earphone, dll', 'fas fa-mobile-alt', '2026-03-07 08:20:45'),
(22, 'Dokumen Penting', 'Dokumen-dokumen seperti KTP, SIM, passport, kartu keluarga, ijazah, tiket, dll', 'fas fa-file-alt', '2026-03-07 08:20:45'),
(23, 'Dompet & Aksesoris', 'Dompet, kartu ATM, kartu kredit, uang tunai, kunci, gantungan kunci, dll', 'fas fa-wallet', '2026-03-07 08:20:45'),
(24, 'Tas & Koper', 'Tas ransel, tas selempang, koper, tas laptop, tas belanja, dll', 'fas fa-suitcase', '2026-03-07 08:20:45'),
(25, 'Pakaian & Perlengkapan', 'Jaket, topi, syal, payung, kacamata, jam tangan, perhiasan, dll', 'fas fa-tshirt', '2026-03-07 08:20:45'),
(26, 'Makanan & Minuman', 'Makanan ringan, minuman, oleh-oleh, parcel, dll', 'fas fa-utensils', '2026-03-07 08:20:45'),
(27, 'Perlengkapan Bayi & Anak', 'Botol susu, mainan anak, popok, perlengkapan bayi, stroller, dll', 'fas fa-baby', '2026-03-07 08:20:45'),
(28, 'Alat Tulis & Buku', 'Buku, novel, majalah, alat tulis, pensil, pulpen, notes, dll', 'fa-solid fa-book', '2026-03-07 08:20:45'),
(29, 'Perlengkapan Ibadah', 'Al-Quran, sajadah, mukena, tasbih, buku doa, dll', 'fas fa-pray', '2026-03-07 08:20:45'),
(30, 'Lain-lain', 'Barang-barang lainnya yang tidak termasuk dalam kategori di atas', 'fas fa-question-circle', '2026-03-07 08:20:45');



CREATE TABLE `claims` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `claim_number` varchar(50) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `carriage_number` varchar(50) NOT NULL,
  `found_date` date NOT NULL,
  `found_time` time DEFAULT NULL,
  `item_description` text NOT NULL,
  `ownership_proof` varchar(255) DEFAULT NULL,
  `additional_info` text DEFAULT NULL,
  `status` enum('pending','processing','approved','rejected','completed') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `claims`
--

INSERT INTO `claims` (`id`, `item_id`, `user_id`, `claim_number`, `full_name`, `phone_number`, `email`, `carriage_number`, `found_date`, `found_time`, `item_description`, `ownership_proof`, `additional_info`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'CLM-20260307-8869', 'admin', '238137813', 'figochow979@gmail.com', '12', '2026-03-07', '00:00:00', 'dsamdamdklasdklajds', 'uploads/proofs/CLM-20260307-8869.jpeg', '', 'rejected', NULL, 2, '2026-03-07 21:21:52', '2026-03-07 11:27:50', '2026-03-07 14:21:52'),
(2, 2, 1, 'CLM-20260307-1175', 'admin', '238137813', 'figochow979@gmail.com', '12', '2026-03-07', '00:00:00', 'dsamdamdklasdklajds', 'uploads/proofs/CLM-20260307-1175.jpeg', '', 'completed', NULL, 2, '2026-03-07 21:21:57', '2026-03-07 11:27:55', '2026-03-07 14:21:57'),
(3, 2, 1, 'CLM-20260307-9949', 'figo', '087776767252', 'figochow979@gmail.com', '12', '2026-03-05', '00:00:00', 'sdsadasdad', 'uploads/proofs/CLM-20260307-9949.jpeg', '', 'completed', NULL, 2, '2026-03-07 18:49:00', '2026-03-07 11:47:55', '2026-03-07 11:49:00');

-- --------------------------------------------------------

--
-- Table structure for table `claim_history`
--

CREATE TABLE `claim_history` (
  `id` int(11) NOT NULL,
  `claim_id` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `notes` text DEFAULT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `claim_history`
--

INSERT INTO `claim_history` (`id`, `claim_id`, `status`, `notes`, `changed_by`, `changed_at`) VALUES
(1, 1, 'pending', 'Pengajuan klaim baru', 1, '2026-03-07 11:27:50'),
(2, 2, 'pending', 'Pengajuan klaim baru', 1, '2026-03-07 11:27:55'),
(3, 3, 'pending', 'Pengajuan klaim baru', 1, '2026-03-07 11:47:55'),
(4, 3, 'processing', 'Status diubah oleh admin', 2, '2026-03-07 11:48:47'),
(5, 3, 'approved', 'Status diubah oleh admin', 2, '2026-03-07 11:48:55'),
(6, 3, 'completed', 'Status diubah oleh admin', 2, '2026-03-07 11:49:00'),
(7, 2, 'approved', 'Status diubah oleh admin', 2, '2026-03-07 14:21:38'),
(8, 1, 'rejected', 'Status diubah oleh admin', 2, '2026-03-07 14:21:52'),
(9, 2, 'completed', 'Status diubah oleh admin', 2, '2026-03-07 14:21:57');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location_found` varchar(255) NOT NULL,
  `train_carriage` varchar(50) DEFAULT NULL,
  `date_found` date NOT NULL,
  `time_found` time DEFAULT NULL,
  `status` enum('available','claimed','verified','returned') DEFAULT 'available',
  `image_url` varchar(255) DEFAULT NULL,
  `reported_by` int(11) DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verification_date` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `name`, `category_id`, `description`, `location_found`, `train_carriage`, `date_found`, `time_found`, `status`, `image_url`, `reported_by`, `verified_by`, `verification_date`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'tumbler', 21, 'kjklnklhk', 'Gerbong 5', '', '2026-03-07', '04:44:00', 'available', 'uploads/1772871659_Gerakan JIC Berdoa 2026 templet.png', 2, NULL, NULL, NULL, '2026-03-07 08:20:59', '2026-03-07 09:42:18'),
(2, 'Handphone', 21, 'Handphone meskndansdoamldma', 'Stasiun Gambir', NULL, '2026-03-03', '17:51:00', 'claimed', '', 2, NULL, NULL, NULL, '2026-03-07 10:51:04', '2026-03-07 11:48:55');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','danger') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `link` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `report_name` varchar(200) NOT NULL,
  `report_type` enum('items','claims','users','categories','summary') NOT NULL,
  `date_range` varchar(50) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `filters` text DEFAULT NULL,
  `generated_by` int(11) DEFAULT NULL,
  `file_url` varchar(255) DEFAULT NULL,
  `file_type` enum('pdf','excel','csv','html') DEFAULT 'html',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `report_name`, `report_type`, `date_range`, `start_date`, `end_date`, `filters`, `generated_by`, `file_url`, `file_type`, `created_at`) VALUES
(1, 'Laporan Barang - 07-03-2026', 'items', 'daily', '2026-03-07', '2026-03-07', NULL, 1, NULL, 'html', '2026-03-07 10:23:48'),
(2, 'Laporan Barang - 06-03-2026', 'items', 'daily', '2026-03-06', '2026-03-06', NULL, 1, NULL, 'html', '2026-03-06 10:23:48'),
(3, 'Laporan Barang - 05-03-2026', 'items', 'daily', '2026-03-05', '2026-03-05', NULL, 1, NULL, 'html', '2026-03-05 10:23:48'),
(4, 'Laporan Barang - 04-03-2026', 'items', 'daily', '2026-03-04', '2026-03-04', NULL, 1, NULL, 'html', '2026-03-04 10:23:48'),
(5, 'Laporan Barang - 03-03-2026', 'items', 'daily', '2026-03-03', '2026-03-03', NULL, 1, NULL, 'html', '2026-03-03 10:23:48'),
(6, 'Laporan Barang - 02-03-2026', 'items', 'daily', '2026-03-02', '2026-03-02', NULL, 1, NULL, 'html', '2026-03-02 10:23:48'),
(7, 'Laporan Barang - 01-03-2026', 'items', 'daily', '2026-03-01', '2026-03-01', NULL, 1, NULL, 'html', '2026-03-01 10:23:48'),
(8, 'Laporan Barang - 28-02-2026', 'items', 'daily', '2026-02-28', '2026-02-28', NULL, 1, NULL, 'html', '2026-02-28 10:23:48'),
(9, 'Laporan Barang - 27-02-2026', 'items', 'daily', '2026-02-27', '2026-02-27', NULL, 1, NULL, 'html', '2026-02-27 10:23:48'),
(10, 'Laporan Barang - 26-02-2026', 'items', 'daily', '2026-02-26', '2026-02-26', NULL, 1, NULL, 'html', '2026-02-26 10:23:48'),
(11, 'Laporan Barang - 25-02-2026', 'items', 'daily', '2026-02-25', '2026-02-25', NULL, 1, NULL, 'html', '2026-02-25 10:23:48'),
(12, 'Laporan Barang - 24-02-2026', 'items', 'daily', '2026-02-24', '2026-02-24', NULL, 1, NULL, 'html', '2026-02-24 10:23:48'),
(13, 'Laporan Barang - 23-02-2026', 'items', 'daily', '2026-02-23', '2026-02-23', NULL, 1, NULL, 'html', '2026-02-23 10:23:48'),
(14, 'Laporan Barang - 22-02-2026', 'items', 'daily', '2026-02-22', '2026-02-22', NULL, 1, NULL, 'html', '2026-02-22 10:23:48'),
(15, 'Laporan Barang - 21-02-2026', 'items', 'daily', '2026-02-21', '2026-02-21', NULL, 1, NULL, 'html', '2026-02-21 10:23:48'),
(16, 'Laporan Barang - 20-02-2026', 'items', 'daily', '2026-02-20', '2026-02-20', NULL, 1, NULL, 'html', '2026-02-20 10:23:48'),
(32, 'Laporan Bulanan Januari 2024', 'items', 'monthly', '2024-01-01', '2024-01-31', NULL, 1, NULL, 'html', '2024-02-01 03:00:00'),
(33, 'Laporan Bulanan Februari 2024', 'items', 'monthly', '2024-02-01', '2024-02-29', NULL, 1, NULL, 'html', '2024-03-01 03:00:00'),
(34, 'Laporan Bulanan Maret 2024', 'items', 'monthly', '2024-03-01', '2024-03-31', NULL, 1, NULL, 'html', '2024-04-01 03:00:00'),
(35, 'Laporan Klaim Januari 2024', 'claims', 'monthly', '2024-01-01', '2024-01-31', NULL, 1, NULL, 'html', '2024-02-01 04:00:00'),
(36, 'Laporan Klaim Februari 2024', 'claims', 'monthly', '2024-02-01', '2024-02-29', NULL, 1, NULL, 'html', '2024-03-01 04:00:00'),
(37, 'Ringkasan Q1 2024', 'summary', 'quarterly', '2024-01-01', '2024-03-31', NULL, 1, NULL, 'html', '2024-04-01 05:00:00'),
(38, 'Laporan Barang Mingguan', 'items', 'weekly', '2026-02-28', '2026-03-07', NULL, 1, NULL, 'pdf', '2026-03-07 10:23:48'),
(39, 'Laporan Klaim Mingguan', 'claims', 'weekly', '2026-02-28', '2026-03-07', NULL, 1, NULL, 'excel', '2026-03-07 10:23:48'),
(40, 'Laporan Pengguna Terbaru', 'users', 'monthly', '2026-02-05', '2026-03-07', NULL, 1, NULL, 'csv', '2026-03-07 10:23:48'),
(41, 'Laporan Kategori', 'categories', 'weekly', '2026-03-07', '2026-03-07', NULL, 2, NULL, 'pdf', '2026-03-07 10:47:21'),
(42, 'Laporan pembaharuan', 'items', 'custom', '2026-03-02', '2026-03-08', NULL, 2, NULL, 'html', '2026-03-07 10:49:05');

-- --------------------------------------------------------

--
-- Table structure for table `report_templates`
--

CREATE TABLE `report_templates` (
  `id` int(11) NOT NULL,
  `template_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `report_type` enum('items','claims','users','categories','summary') NOT NULL,
  `config` text DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `report_templates`
--

INSERT INTO `report_templates` (`id`, `template_name`, `description`, `report_type`, `config`, `is_default`, `created_by`, `created_at`) VALUES
(1, 'Laporan Barang Harian', 'Laporan barang per hari', 'items', '{\"group_by\":\"day\",\"include_categories\":true,\"include_images\":false,\"sort\":\"date_desc\"}', 1, NULL, '2026-03-07 10:23:48'),
(2, 'Laporan Barang Bulanan', 'Laporan barang per bulan', 'items', '{\"group_by\":\"month\",\"include_categories\":true,\"include_images\":false,\"sort\":\"date_desc\"}', 0, NULL, '2026-03-07 10:23:48'),
(3, 'Laporan Klaim Harian', 'Laporan pengajuan klaim per hari', 'claims', '{\"group_by\":\"day\",\"include_details\":true,\"sort\":\"date_desc\"}', 1, NULL, '2026-03-07 10:23:48'),
(4, 'Laporan Klaim Bulanan', 'Laporan pengajuan klaim per bulan', 'claims', '{\"group_by\":\"month\",\"include_details\":true,\"sort\":\"date_desc\"}', 0, NULL, '2026-03-07 10:23:48'),
(5, 'Laporan Pengguna Aktif', 'Laporan pengguna yang aktif', 'users', '{\"include_inactive\":false,\"include_stats\":true,\"sort\":\"name_asc\"}', 1, NULL, '2026-03-07 10:23:48'),
(6, 'Laporan Kategori', 'Laporan statistik per kategori', 'categories', '{\"include_items_count\":true,\"sort\":\"items_desc\"}', 1, NULL, '2026-03-07 10:23:48'),
(7, 'Laporan Ringkasan', 'Ringkasan semua data', 'summary', '{\"include_charts\":true,\"include_tables\":true,\"period\":\"month\"}', 1, NULL, '2026-03-07 10:23:48');

-- --------------------------------------------------------

--
-- Table structure for table `stations`
--

CREATE TABLE `stations` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `code` varchar(10) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `train_carriages`
--

CREATE TABLE `train_carriages` (
  `id` int(11) NOT NULL,
  `carriage_number` varchar(20) NOT NULL,
  `carriage_class` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `profile_picture` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `full_name`, `phone_number`, `address`, `role`, `profile_picture`, `created_at`, `updated_at`, `last_login`, `is_active`) VALUES
(1, 'admin12', '$2y$10$rKF6/JGVN3WGZbNmGn5oVuEU0l2RYtJDO3p199dPUg//n/hA/r8a6', 'figochow979@gmail.com', 'admin', '087776767252', 'Jalan Keagungan NO 43A RT/RW 02/08', 'user', 'uploads/profiles/user_1_1772883026.png', '2026-03-05 09:44:34', '2026-03-07 11:59:37', '2026-03-07 11:55:13', 1),
(2, 'peb', '$2y$10$MVuOWv/ebauTWZgzhC7ni.s8bmSOuy45p41KbeKfMfjbuCKvS284G', 'peb@gmail.com', 'pebi', '492942384', 'dkjskdljla;sjdl;asjdla', 'admin', NULL, '2026-03-05 09:58:51', '2026-03-07 14:01:44', '2026-03-07 14:01:44', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `claims`
--
ALTER TABLE `claims`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `claim_number` (`claim_number`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `reviewed_by` (`reviewed_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_claim_number` (`claim_number`);

--
-- Indexes for table `claim_history`
--
ALTER TABLE `claim_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `claim_id` (`claim_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `reported_by` (`reported_by`),
  ADD KEY `verified_by` (`verified_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_date_found` (`date_found`);
ALTER TABLE `items` ADD FULLTEXT KEY `idx_search` (`name`,`description`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `generated_by` (`generated_by`),
  ADD KEY `idx_report_type` (`report_type`),
  ADD KEY `idx_date_range` (`start_date`,`end_date`);

--
-- Indexes for table `report_templates`
--
ALTER TABLE `report_templates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `stations`
--
ALTER TABLE `stations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `train_carriages`
--
ALTER TABLE `train_carriages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `claims`
--
ALTER TABLE `claims`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `claim_history`
--
ALTER TABLE `claim_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `report_templates`
--
ALTER TABLE `report_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `stations`
--
ALTER TABLE `stations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `train_carriages`
--
ALTER TABLE `train_carriages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `claims`
--
ALTER TABLE `claims`
  ADD CONSTRAINT `claims_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claims_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claims_ibfk_3` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `claim_history`
--
ALTER TABLE `claim_history`
  ADD CONSTRAINT `claim_history_ibfk_1` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claim_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `items_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `items_ibfk_2` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `items_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `report_templates`
--
ALTER TABLE `report_templates`
  ADD CONSTRAINT `report_templates_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
