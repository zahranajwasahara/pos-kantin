-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 02:34 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_pos_kantin`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id_kategori`, `nama_kategori`, `created_at`) VALUES
(1, 'Makanan', '2026-10-13 12:08:14'),
(2, 'Minuman', '2026-10-13 12:08:37'),
(3, 'Snack', '2026-10-13 12:08:52'),
(4, 'Permen & Coklat', '2026-10-13 12:09:14');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id_barang` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stok` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `gambar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id_barang`, `id_kategori`, `nama_barang`, `harga`, `stok`, `created_at`, `gambar`) VALUES
(2, 1, 'Roti Cokelat', 5000.00, 15, '2026-10-13 12:19:28', 'roti_cokelat.jfif'),
(3, 1, 'Mie Goreng', 4000.00, 20, '2026-10-13 12:20:23', 'mie_goreng.jfif'),
(4, 1, 'Nasi Goreng', 10000.00, 6, '2026-10-13 12:21:00', 'nasi_goreng.jfif'),
(5, 2, 'Air Mineral', 3000.00, 23, '2026-10-13 12:21:41', 'air_mineral.jfif'),
(7, 2, 'Teh Kotak', 4000.00, 15, '2026-10-13 12:23:09', 'teh_kotak.jfif'),
(8, 2, 'Susu Cokelat', 5000.00, 8, '2026-10-13 12:23:43', 'susu_cokelat.jfif'),
(9, 3, 'Wafer Cokelat', 2000.00, 20, '2026-10-13 12:24:33', 'wafer_cokelat.jfif'),
(10, 3, 'Keripik Kentang', 3000.00, 12, '2026-10-13 12:25:07', 'keripik_kentang.jfif'),
(11, 3, 'Biskuit', 2500.00, 18, '2026-10-13 12:25:55', 'biskuit.jfif'),
(12, 4, 'Permen Mint', 500.00, 30, '2026-10-13 12:26:23', 'permen_mint.jfif'),
(13, 4, 'Cokelat Batangan', 4000.00, 10, '2026-10-13 12:27:03', 'cokelat_batangan.jfif'),
(14, 4, 'Lolipop', 1000.00, 20, '2026-10-13 12:27:24', 'lolipop.jfif'),
(15, 2, 'susu ultra milk', 5000.00, 9, '2026-10-20 03:56:37', 'susu_ultra_milk.jfif');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id_transaksi` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `diskon` decimal(12,2) NOT NULL DEFAULT 0.00,
  `bayar` decimal(12,2) NOT NULL DEFAULT 0.00,
  `kembalian` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id_transaksi`, `id_user`, `tanggal`, `total`, `diskon`, `bayar`, `kembalian`, `created_at`) VALUES
(1, 2, '2026-10-20 17:03:04', 5000.00, 0.00, 10000.00, 5000.00, '2026-10-20 04:03:04'),
(2, 2, '2026-10-20 17:05:25', 5000.00, 0.00, 10000.00, 5000.00, '2026-10-20 04:05:25'),
(3, 2, '2026-10-21 03:48:55', 13000.00, 0.00, 20000.00, 7000.00, '2026-10-20 14:48:55'),
(4, 2, '2026-12-01 19:59:32', 5000.00, 0.00, 9999.96, 4999.96, '2026-12-01 06:59:32'),
(5, 2, '2026-12-01 20:00:26', 13000.00, 0.00, 50000.00, 37000.00, '2026-12-01 07:00:26');

-- --------------------------------------------------------

--
-- Table structure for table `transaction_details`
--

CREATE TABLE `transaction_details` (
  `id_detail` int(11) NOT NULL,
  `id_transaksi` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transaction_details`
--

INSERT INTO `transaction_details` (`id_detail`, `id_transaksi`, `id_barang`, `jumlah`, `harga`, `subtotal`, `created_at`) VALUES
(1, 1, 8, 1, 5000.00, 5000.00, '2026-10-20 04:03:04'),
(2, 2, 8, 1, 5000.00, 5000.00, '2026-10-20 04:05:25'),
(3, 3, 4, 1, 10000.00, 10000.00, '2026-10-20 14:48:56'),
(4, 3, 5, 1, 3000.00, 3000.00, '2026-10-20 14:48:56'),
(5, 4, 15, 1, 5000.00, 5000.00, '2026-12-01 06:59:32'),
(6, 5, 4, 1, 10000.00, 10000.00, '2026-12-01 07:00:26'),
(7, 5, 5, 1, 3000.00, 3000.00, '2026-12-01 07:00:26');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('owner_manager','kasir') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'Owner Kantin', 'owner', '$2y$10$hJAcCSUdvklhsopJhi95CeMItQUeuipUZJim8whdVx1Vzi0jUncnK', 'owner_manager', '2026-10-13 11:43:51'),
(2, 'Kasir Kantin', 'kasir', '$2y$10$hJAcCSUdvklhsopJhi95CeMItQUeuipUZJim8whdVx1Vzi0jUncnK', 'kasir', '2026-10-13 11:43:51'),
(3, 'kasir', 'kasir1', '$2y$10$TqN7SoTpV71c50TocgUs2O2tJYzqsitWyQhjsEOCVcYztJQ3rTQja', 'kasir', '2026-11-10 06:17:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id_barang`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `transaction_details`
--
ALTER TABLE `transaction_details`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_transaksi` (`id_transaksi`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `transaction_details`
--
ALTER TABLE `transaction_details`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `categories` (`id_kategori`) ON UPDATE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Constraints for table `transaction_details`
--
ALTER TABLE `transaction_details`
  ADD CONSTRAINT `transaction_details_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `transactions` (`id_transaksi`) ON UPDATE CASCADE,
  ADD CONSTRAINT `transaction_details_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `products` (`id_barang`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
