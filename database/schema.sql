--- STRUKTUR DATABASE 
-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 27 Jan 2026 pada 05.43
-- Versi server: 8.0.44-0ubuntu0.24.04.1
-- Versi PHP: 8.1.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `todays_market`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `countries`
--

CREATE TABLE `countries` (
  `country_id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `iso_code` varchar(5) DEFAULT NULL,
  `flag_slug` varchar(100) DEFAULT NULL,
  `region` varchar(50) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `economic_events`
--

CREATE TABLE `economic_events` (
  `event_id` bigint NOT NULL,
  `country_id` int DEFAULT NULL,
  `long_name` text NOT NULL,
  `short_name` text,
  `category` varchar(50) DEFAULT NULL,
  `currency` varchar(3) DEFAULT NULL,
  `importance` varchar(10) DEFAULT NULL,
  `description` text,
  `source_name` text,
  `source_url` text,
  `event_cycle_suffix` varchar(10) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `event_occurrences`
--

CREATE TABLE `event_occurrences` (
  `occurrence_id` bigint NOT NULL,
  `event_id` bigint DEFAULT NULL,
  `occurrence_time` datetime NOT NULL,
  `actual` decimal(24,4) DEFAULT NULL,
  `forecast` decimal(24,4) DEFAULT NULL,
  `previous` decimal(24,4) DEFAULT NULL,
  `actual_to_forecast` varchar(20) DEFAULT NULL,
  `revised_to_previous` varchar(20) DEFAULT NULL,
  `unit` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `market_summaries`
--

CREATE TABLE `market_summaries` (
  `summary_id` int NOT NULL,
  `summary_date` date NOT NULL,
  `summary_text` text NOT NULL,
  `model_used` varchar(50) DEFAULT NULL,
  `generated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `countries`
--
ALTER TABLE `countries`
  ADD PRIMARY KEY (`country_id`),
  ADD KEY `idx_countries_region` (`region`);

--
-- Indeks untuk tabel `economic_events`
--
ALTER TABLE `economic_events`
  ADD PRIMARY KEY (`event_id`),
  ADD KEY `fk_event_country` (`country_id`),
  ADD KEY `idx_events_category` (`category`);

--
-- Indeks untuk tabel `event_occurrences`
--
ALTER TABLE `event_occurrences`
  ADD PRIMARY KEY (`occurrence_id`),
  ADD KEY `fk_occurrence_event` (`event_id`),
  ADD KEY `idx_occurrences_time` (`occurrence_time`);

--
-- Indeks untuk tabel `market_summaries`
--
ALTER TABLE `market_summaries`
  ADD PRIMARY KEY (`summary_id`),
  ADD UNIQUE KEY `summary_date` (`summary_date`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `market_summaries`
--
ALTER TABLE `market_summaries`
  MODIFY `summary_id` int NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `economic_events`
--
ALTER TABLE `economic_events`
  ADD CONSTRAINT `fk_event_country` FOREIGN KEY (`country_id`) REFERENCES `countries` (`country_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `event_occurrences`
--
ALTER TABLE `event_occurrences`
  ADD CONSTRAINT `fk_occurrence_event` FOREIGN KEY (`event_id`) REFERENCES `economic_events` (`event_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- =========================================================
-- STRUKTUR TAMBAHAN: LOGIN / REGISTER / API KEY (Sederhana)
-- =========================================================

--
-- Struktur dari tabel `users`
--
CREATE TABLE `users` (
  `user_id` bigint NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(120) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'user',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uniq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Struktur dari tabel `api_keys`
--
CREATE TABLE `api_keys` (
  `api_key_id` bigint NOT NULL AUTO_INCREMENT,
  `user_id` bigint NOT NULL,
  `key_prefix` char(8) NOT NULL,
  `key_hash` char(64) NOT NULL,
  `key_plain` varchar(128) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `revoked_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`api_key_id`),
  UNIQUE KEY `uniq_api_key_hash` (`key_hash`),
  KEY `idx_api_keys_user` (`user_id`),
  CONSTRAINT `fk_api_keys_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Struktur dari tabel `api_request_logs`
--
CREATE TABLE `api_request_logs` (
  `log_id` bigint NOT NULL AUTO_INCREMENT,
  `user_id` bigint DEFAULT NULL,
  `api_key_id` bigint DEFAULT NULL,
  `endpoint` varchar(120) NOT NULL,
  `method` varchar(10) NOT NULL,
  `status_code` int NOT NULL,
  `latency_ms` int DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_key` (`api_key_id`),
  KEY `idx_logs_created` (`created_at`),
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_logs_key` FOREIGN KEY (`api_key_id`) REFERENCES `api_keys` (`api_key_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
