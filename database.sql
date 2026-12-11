-- ============================================================
--  ডাটাবেস স্ট্রাকচার (নতুন ইনস্টলের জন্য)
--  Database: primetop_ffapi
-- ------------------------------------------------------------
--  বিদ্যমান সাইটের জন্য এই ফাইল ইমপোর্টের দরকার নেই — শুধু
--  upgrade.php একবার চালালেই হবে (README.txt দেখুন)।
--  এই ফাইলে এডমিনের ডিফল্ট লগইন: admin / admin
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- টেবিল: admins (এডমিন অ্যাকাউন্ট)
-- ডিফল্ট লগইন: admin / admin (প্রথম লগইনের পর Settings থেকে বদলে নিন)
-- --------------------------------------------------------

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admins` (`id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$Y.ARcGXvenIow3NArum.o.tvah605sloWvSr1CpVQWSkGzCdJsr5W');

-- --------------------------------------------------------
-- টেবিল: settings (সিস্টেম সেটিংস — এডমিন প্যানেল থেকে নিয়ন্ত্রণযোগ্য)
-- --------------------------------------------------------

CREATE TABLE `settings` (
  `setting_key` VARCHAR(50) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'SmartUID API'),
('currency_symbol', '৳'),
('contact_url', 'https://t.me/SmartUIDAPI'),
('notice_text', ''),
('maintenance_mode', '0'),
('maintenance_message', 'সিস্টেম রক্ষণাবেক্ষণ চলছে। কিছুক্ষণ পর আবার চেষ্টা করুন।'),
('api_source_url', 'https://xoreez.xyz/api/idname.php'),
('api_timeout', '15'),
('ssl_verify', '1'),
('developer_credit', 'SmartUID API'),
('payment_method_1_name', 'bKash'),
('payment_method_1_number', ''),
('payment_method_2_name', 'Nagad'),
('payment_method_2_number', ''),
('payment_method_3_name', 'Rocket'),
('payment_method_3_number', ''),
('payment_instructions', 'পেমেন্ট করার সময় অবশ্যই রেফারেন্স হিসেবে আপনার ইমেইল লিখুন। পেমেন্টের পর ফর্মে ট্রানজেকশন আইডি জমা দিন।');

-- --------------------------------------------------------
-- টেবিল: api_logs (API রিকোয়েস্ট লগ)
-- --------------------------------------------------------

CREATE TABLE `api_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `uid` varchar(50) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `response_status` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- টেবিল: plans (প্রাইসিং প্ল্যান)
-- --------------------------------------------------------

CREATE TABLE `plans` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `request_limit` int(11) NOT NULL,
  `duration_days` int(11) NOT NULL,
  `description` mediumtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `plans` (`id`, `name`, `price`, `request_limit`, `duration_days`, `description`) VALUES
(1, 'Basic', 100.00, 200, 30, NULL);

-- --------------------------------------------------------
-- টেবিল: clients (নিবন্ধিত ক্লায়েন্ট অ্যাকাউন্ট)
-- রেজিস্ট্রেশন করা ব্যবহারকারী — এদের দিয়েই প্ল্যান কেনা হয়
-- --------------------------------------------------------

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `status` enum('active','blocked') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- টেবিল: orders (প্ল্যান কেনার অর্ডার / পেমেন্ট)
-- ক্লায়েন্ট পেমেন্ট করে ট্রানজেকশন জমা দেয় → এডমিন অনুমোদন দিলে
-- নতুন API কী তৈরি হয় (status: pending/approved/rejected)
-- --------------------------------------------------------

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `plan_name` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `payment_method` varchar(30) NOT NULL,
  `sender_number` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(100) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `processed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- টেবিল: users (API কী) — client_id দিয়ে ক্লায়েন্ট অ্যাকাউন্টে লিংক
-- --------------------------------------------------------

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `api_key` varchar(64) NOT NULL,
  `request_limit` int(11) DEFAULT 100,
  `used_requests` int(11) DEFAULT 0,
  `expiry_date` date NOT NULL,
  `status` enum('active','blocked') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- ইনডেক্স
-- --------------------------------------------------------

ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

ALTER TABLE `api_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_created_at` (`created_at`);

ALTER TABLE `plans`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `plan_id` (`plan_id`),
  ADD KEY `idx_status` (`status`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `api_key` (`api_key`),
  ADD KEY `client_id` (`client_id`);

-- --------------------------------------------------------
-- AUTO_INCREMENT
-- --------------------------------------------------------

ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `api_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------
-- ফরেন কী (ডিলিট করলে সম্পর্কিত ডেটাও পরিষ্কার হয়)
-- --------------------------------------------------------

ALTER TABLE `api_logs`
  ADD CONSTRAINT `api_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
