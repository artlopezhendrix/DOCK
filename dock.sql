-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 15/11/2026 às 21:02
-- Versão do servidor: 10.11.16-MariaDB
-- Versão do PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `dock`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `records`
--

CREATE TABLE `records` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `artist` varchar(160) NOT NULL,
  `title` varchar(180) NOT NULL,
  `label` varchar(120) DEFAULT NULL,
  `release_year` smallint(5) UNSIGNED DEFAULT NULL,
  `genre` varchar(80) DEFAULT NULL,
  `cover_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `records`
--

INSERT INTO `records` (`id`, `artist`, `title`, `label`, `release_year`, `genre`, `cover_url`, `created_at`) VALUES
(1, 'Marvin Gaye', 'What\'s Going On', 'Motown', 1971, 'Soul', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQqlFJYZ9pdrSfdg8OZJtiXYF_bvG8AwTirueiAr1fkRA&s=10', '2026-11-14 00:35:10'),
(2, 'David Bowie', 'Low', 'Sla', 1977, 'Art Rock', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTQA8zWtWhFS_anAM60-1fUyCWBdU_MCInMvONY__fJnQ&s=10', '2026-11-14 00:49:22'),
(3, 'Black Sabbath', 'Black Sabbath', 'Regent Sound Studios', 1970, 'Heavy Metal', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSad4CHVkBfizRFd9hAnwUVOmXSRNUqKeSYKhEPFvwV8g&s=10', '2026-11-14 01:12:05'),
(4, 'Iron Maiden', 'The Number of the Beast', 'EMI', 1982, 'Heavy Metal', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSGTxRrJpJDMFMptq1NHDlLMRhgxEshN50VAbfpCHksew&s=10', '2026-11-14 01:14:38'),
(5, 'Death', 'Symbolic', 'EMI', 1995, 'Death Metal', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTa1_SMNMX1uXXs0eeuvqLRGKM7drFZbxolLvNkmzDheg&s=10', '2026-11-14 01:16:06'),
(6, 'Kate Bush', 'The Dreaming', 'EMI', 1982, 'Pop, Art Pop', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcReAFGtvzMzhxHIklaxQ70S24Shx66wwSraWZmaqAgDJQ&s=10', '2026-11-14 01:55:58');

-- --------------------------------------------------------

--
-- Estrutura para tabela `reservations`
--

CREATE TABLE `reservations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `listing_id` bigint(20) UNSIGNED NOT NULL,
  `consumer_id` bigint(20) UNSIGNED NOT NULL,
  `message` varchar(500) DEFAULT NULL,
  `status` enum('pending','confirmed','declined','cancelled','expired') NOT NULL DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `reservations`
--

INSERT INTO `reservations` (`id`, `listing_id`, `consumer_id`, `message`, `status`, `requested_at`, `updated_at`) VALUES
(1, 5, 1, 'Tenho interesse', 'pending', '2026-11-14 04:01:43', '2026-11-14 04:01:43'),
(2, 8, 1, 'Tenho um interesse', 'confirmed', '2026-11-14 04:06:25', '2026-11-15 01:50:54'),
(3, 3, 1, 'mano eu quero esse disco pfv faz desconto', 'pending', '2026-11-15 01:51:21', '2026-11-15 01:51:21');

-- --------------------------------------------------------

--
-- Estrutura para tabela `stores`
--

CREATE TABLE `stores` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(140) NOT NULL,
  `description` text DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `instagram` varchar(100) DEFAULT NULL,
  `address` varchar(190) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` char(2) DEFAULT NULL,
  `specialties` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `stores`
--

INSERT INTO `stores` (`id`, `user_id`, `name`, `description`, `phone`, `instagram`, `address`, `city`, `state`, `specialties`, `latitude`, `longitude`, `created_at`, `updated_at`) VALUES
(1, 2, 'Trio Chapa Quente', 'A melhor loja do ABC!', '11976041546', '@triochapaquente', 'Rua Miguel Prisco, 582', 'Ribeirão Pires', 'SP', 'Metal, Rock', -23.7078825, -46.4144129, '2026-11-11 21:04:10', '2026-11-14 01:49:18'),
(2, 3, 'Ituber Silva', 'Metal is the LAW', '11482305517', '@ituberbraba', 'Santo Andre', 'Santo Andre', 'SP', 'METAL', -23.6350888, -46.5635488, '2026-11-14 01:10:15', '2026-11-14 01:47:02');

-- --------------------------------------------------------

--
-- Estrutura para tabela `store_listings`
--

CREATE TABLE `store_listings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `record_id` bigint(20) UNSIGNED NOT NULL,
  `edition` varchar(160) DEFAULT NULL,
  `media_condition` enum('M','NM','VG+','VG','G','P') DEFAULT NULL,
  `sleeve_condition` enum('M','NM','VG+','VG','G','P') DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('available','reserved','sold','hidden') NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `store_listings`
--

INSERT INTO `store_listings` (`id`, `store_id`, `record_id`, `edition`, `media_condition`, `sleeve_condition`, `price`, `description`, `status`, `created_at`, `updated_at`) VALUES
(2, 1, 2, 'Edição de época', 'VG+', 'VG+', 200.00, 'Foda', 'available', '2026-11-14 00:49:22', '2026-11-14 00:49:22'),
(3, 1, 1, 'Edição de época', 'VG+', 'VG+', 219.99, NULL, 'available', '2026-11-14 01:08:50', '2026-11-14 01:08:50'),
(4, 2, 3, 'Edição de época', 'VG+', 'VG+', 159.99, 'O marco 0 do metal', 'available', '2026-11-14 01:12:05', '2026-11-14 01:12:05'),
(5, 2, 4, 'Edição de época', 'VG+', 'VG+', 260.00, 'Estreia de um dos maiores vocalistas do metal', 'available', '2026-11-14 01:14:38', '2026-11-14 01:14:38'),
(6, 2, 5, 'Edição de época', 'VG+', 'VG+', 200.00, 'O ápice do Death Metal', 'available', '2026-11-14 01:16:06', '2026-11-14 01:16:06'),
(8, 1, 6, 'Edição de época', 'VG+', 'VG+', 250.00, NULL, 'reserved', '2026-11-14 01:57:54', '2026-11-15 01:50:54');

-- --------------------------------------------------------

--
-- Estrutura para tabela `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('consumer','store','admin') NOT NULL DEFAULT 'consumer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `created_at`, `updated_at`) VALUES
(1, 'Arthur Martins Lopez', 'arthurmartinslopez@gmail.com', '$2y$12$QKR/whSOtLlaHh6i4oo6w./e2Ob08KOHIwY1JTHe6/XW0lk6MN5P2', 'consumer', '2026-11-11 21:02:23', '2026-11-11 21:02:23'),
(2, 'Vinicius Silva Augusto', 'viniciusaugusto@gmail.com', '$2y$12$JcnBbV/Q2L.ZbB2JOZit6Oz54hoztULhjTna..APy9Sl9jMl41pL2', 'store', '2026-11-11 21:04:10', '2026-11-11 21:04:10'),
(3, 'Ituber Silva', 'itubersilva@gmail.com', '$2y$12$srittifK5XQidgouvcMTP.wBrK9RS3wh1ZX6axGAjVYTwZtlCaUkO', 'store', '2026-11-14 01:10:15', '2026-11-14 01:10:15');

-- --------------------------------------------------------

--
-- Estrutura para tabela `wishlist_items`
--

CREATE TABLE `wishlist_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `record_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `wishlist_items`
--

INSERT INTO `wishlist_items` (`id`, `user_id`, `record_id`, `created_at`) VALUES
(1, 1, 2, '2026-11-14 01:07:06'),
(2, 1, 5, '2026-11-14 01:17:09'),
(3, 1, 4, '2026-11-14 01:59:15');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `records`
--
ALTER TABLE `records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_records_artist` (`artist`),
  ADD KEY `idx_records_title` (`title`),
  ADD KEY `idx_records_genre` (`genre`);

--
-- Índices de tabela `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reservations_consumer` (`consumer_id`,`status`),
  ADD KEY `idx_reservations_listing` (`listing_id`,`status`);

--
-- Índices de tabela `stores`
--
ALTER TABLE `stores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Índices de tabela `store_listings`
--
ALTER TABLE `store_listings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_listings_record` (`record_id`),
  ADD KEY `idx_listings_status_price` (`status`,`price`),
  ADD KEY `idx_listings_store` (`store_id`);

--
-- Índices de tabela `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Índices de tabela `wishlist_items`
--
ALTER TABLE `wishlist_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wishlist_user_record` (`user_id`,`record_id`),
  ADD KEY `fk_wishlist_record` (`record_id`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `records`
--
ALTER TABLE `records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `stores`
--
ALTER TABLE `stores`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `store_listings`
--
ALTER TABLE `store_listings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `wishlist_items`
--
ALTER TABLE `wishlist_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `fk_reservations_consumer` FOREIGN KEY (`consumer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reservations_listing` FOREIGN KEY (`listing_id`) REFERENCES `store_listings` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `stores`
--
ALTER TABLE `stores`
  ADD CONSTRAINT `fk_stores_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `store_listings`
--
ALTER TABLE `store_listings`
  ADD CONSTRAINT `fk_listings_record` FOREIGN KEY (`record_id`) REFERENCES `records` (`id`),
  ADD CONSTRAINT `fk_listings_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `wishlist_items`
--
ALTER TABLE `wishlist_items`
  ADD CONSTRAINT `fk_wishlist_record` FOREIGN KEY (`record_id`) REFERENCES `records` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
