-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: May 12, 2026 at 02:45 AM
-- Server version: 5.7.24
-- PHP Version: 8.2.2

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `2026_05_rapi_gis`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Id',
  `incidentId` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Incident Id',
  `type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Type',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Title',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT 'Description',
  `createdBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created By',
  `createdAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created At',
  `updatedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `incidentId`, `type`, `title`, `description`, `createdBy`, `createdAt`, `updatedAt`) VALUES
('LOG-001', 'INC-001', 'status_change', 'Kejadian Dilaporkan', 'Banjir di Jl. Sultan Syarif Kasim dilaporkan oleh Hendra Saputra (RAPI-DM-01). Banjir setinggi 80cm merendam pemukiman.', 'Hendra Saputra', '2026-02-17T06:30:00Z', '2026-02-17T06:30:00Z'),
('LOG-002', 'INC-001', 'photo_added', 'Foto Ditambahkan', 'Foto dokumentasi banjir telah diunggah.', 'Hendra Saputra', '2026-02-17T06:35:00Z', '2026-02-17T06:35:00Z'),
('LOG-003', 'INC-001', 'victim_update', 'Data Korban Ditambahkan', '5 korban tercatat: 3 aman, 1 luka-luka, 1 meninggal.', 'Hendra Saputra', '2026-02-17T06:45:00Z', '2026-02-17T06:45:00Z'),
('LOG-004', 'INC-001', 'status_change', 'Status Diubah: Penanganan', 'Status diubah dari Dilaporkan ke Penanganan. Tim RAPI dan BPBD telah dikirim ke lokasi.', 'Admin RAPI', '2026-02-17T07:00:00Z', '2026-02-17T07:00:00Z'),
('LOG-005', 'INC-001', 'distribution', 'Distribusi Bantuan', '100 Nasi Kotak didistribusikan ke lokasi evakuasi Posko Dumai Kota. Ditangani oleh Hendra Saputra.', 'Hendra Saputra', '2026-02-17T08:00:00Z', '2026-02-17T08:00:00Z'),
('LOG-006', 'INC-001', 'note', 'Catatan Lapangan', 'Air mulai surut perlahan. Akses jalan utama masih terputus. Estimasi pemulihan 2-3 hari.', 'Hendra Saputra', '2026-02-17T08:15:00Z', '2026-02-17T08:15:00Z'),
('LOG-007', 'INC-002', 'status_change', 'Kejadian Dilaporkan', 'Kebakaran ruko di Pasar Rimba dilaporkan oleh Rizki Pratama (RAPI-DM-03).', 'Rizki Pratama', '2026-02-17T09:00:00Z', '2026-02-17T09:00:00Z'),
('LOG-008', 'INC-002', 'status_change', 'Status Diubah: Penanganan', 'Tim pemadam kebakaran telah tiba di lokasi. Status diubah ke Penanganan.', 'Admin RAPI', '2026-02-17T09:15:00Z', '2026-02-17T09:15:00Z'),
('LOG-009', 'INC-002', 'reception', 'Penerimaan Bantuan', '200 liter air bersih diterima dari PMI Dumai untuk keperluan penanganan kebakaran.', 'Rizki Pratama', '2026-02-17T09:30:00Z', '2026-02-17T09:30:00Z'),
('LOG-010', 'INC-005', 'status_change', 'Status Diubah: Selesai', 'Kecelakaan telah ditangani. Semua korban telah dievakuasi ke RS. Status diubah ke Selesai.', 'Bambang Hermanto', '2026-02-16T16:00:00Z', '2026-02-16T16:00:00Z'),
('LOG-011', 'INC-006', 'status_change', 'Kejadian Dilaporkan', 'Kebakaran lahan gambut seluas 2 hektar di Medang Kampai dilaporkan oleh Nurhadi (RAPI-DM-09).', 'Nurhadi', '2026-02-17T05:00:00Z', '2026-02-17T05:00:00Z'),
('LOG-012', 'INC-006', 'note', 'Catatan Lapangan', 'Asap tebal mengancam pemukiman warga di radius 1km. Evakuasi warga dimulai pukul 06:00.', 'Nurhadi', '2026-02-17T06:30:00Z', '2026-02-17T06:30:00Z'),
('LOG-101', 'INC-004', 'photo_added', 'Foto Ditambahkan', 'Foto users-young-svgrepo-com.png diunggah.', 'Admin', '2026-05-11T16:50:33.108Z', '2026-05-11T16:50:33.108Z');

-- --------------------------------------------------------

--
-- Table structure for table `custom_markers`
--

CREATE TABLE `custom_markers` (
  `id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Id',
  `markerTypeId` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Marker Type Id',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Title',
  `location` json DEFAULT NULL COMMENT 'Location',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT 'Description',
  `attributeValues` json DEFAULT NULL COMMENT 'Attribute Values',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Status',
  `createdBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created By',
  `updatedBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated By',
  `notes` text COLLATE utf8mb4_unicode_ci COMMENT 'Notes',
  `createdAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created At',
  `updatedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `custom_markers`
--

INSERT INTO `custom_markers` (`id`, `markerTypeId`, `title`, `location`, `description`, `attributeValues`, `status`, `createdBy`, `updatedBy`, `notes`, `createdAt`, `updatedAt`) VALUES
('CM-001', 'CMT-001', 'Pasar Rimba Distribution Center', '{\"city\": \"Dumai\", \"district\": \"Dumai Barat\", \"latitude\": 1.668, \"province\": \"Riau\", \"longitude\": 101.435, \"fullAddress\": \"Pasar Rimba, Dumai Barat\"}', 'Main supply distribution point for Dumai Barat area', '{\"phone\": \"0821-4567-8901\", \"status\": \"operational\", \"capacity\": 200, \"contact_person\": \"Ahmad Rizki\"}', 'active', 'USR-001', 'USR-001', 'Established during flood response 2026-02-17', '2026-02-17T11:00:00Z', '2026-02-17T11:00:00Z'),
('CM-002', 'CMT-002', 'Medical Camp - Sultan Syarif Kasim', '{\"city\": \"Dumai\", \"district\": \"Dumai Kota\", \"latitude\": 1.6745, \"province\": \"Riau\", \"longitude\": 101.442, \"fullAddress\": \"Jl. Sultan Syarif Kasim, Dumai Kota\"}', 'Emergency medical facility for flood victims', '{\"specialty\": \"general\", \"nurse_count\": 6, \"doctor_count\": 3, \"opening_date\": \"2026-02-17\", \"has_ambulance\": true}', 'active', 'USR-001', 'USR-001', 'Temporary facility, operational until flood ends', '2026-02-17T12:00:00Z', '2026-02-17T12:00:00Z'),
('CM-003', 'CMT-003', 'SAR Team - Main Post', '{\"city\": \"Dumai\", \"district\": \"Dumai Kota\", \"latitude\": 1.676, \"province\": \"Riau\", \"longitude\": 101.4435, \"fullAddress\": \"Kantor Kecamatan Dumai Kota\"}', 'Primary SAR coordination center', '{\"equipment\": \"Boats, diving gear, first aid kits, communication equipment\", \"team_size\": 15, \"active_24h\": true, \"coverage_area\": \"Central Dumai districts\"}', 'active', 'USR-001', 'USR-001', 'Coordinating rescue efforts across multiple incidents', '2026-02-17T13:00:00Z', '2026-02-17T13:00:00Z'),
('CM-1778489468711', 'CMT-003', '900', '{\"city\": \"Dumai\", \"district\": \"9009\", \"latitude\": \"1.6223265119654393\", \"province\": \"Riau\", \"longitude\": \"101.47247314453126\", \"fullAddress\": \"9009\"}', NULL, '{\"team_size\": \"90\", \"active_24h\": \"true\", \"coverage_area\": \"90\"}', 'active', 'USR-001', 'USR-001', NULL, '2026-05-11T08:51:08.711Z', '2026-05-11T08:51:08.711Z');

-- --------------------------------------------------------

--
-- Table structure for table `custom_marker_types`
--

CREATE TABLE `custom_marker_types` (
  `id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Id',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Name',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT 'Description',
  `iconType` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Icon Type',
  `icon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Icon',
  `color` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Color',
  `markerShape` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Marker Shape',
  `attributes` json DEFAULT NULL COMMENT 'Attributes',
  `isActive` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Is Active',
  `createdBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created By',
  `createdAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created At',
  `updatedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `custom_marker_types`
--

INSERT INTO `custom_marker_types` (`id`, `name`, `description`, `iconType`, `icon`, `color`, `markerShape`, `attributes`, `isActive`, `createdBy`, `createdAt`, `updatedAt`) VALUES
('CMT-001', 'Supply Distribution Points', 'Locations where supplies and relief materials are distributed to affected communities', 'emoji', '📦', '#3B82F6', 'circle', '[{\"key\": \"capacity\", \"type\": \"number\", \"label\": \"Kapasitas Distribusi\", \"required\": true, \"placeholder\": \"Jumlah paket per jam\", \"defaultValue\": 100}, {\"key\": \"status\", \"type\": \"select\", \"label\": \"Status Operasional\", \"options\": [\"operational\", \"limited\", \"closed\"], \"required\": true, \"defaultValue\": \"operational\"}, {\"key\": \"contact_person\", \"type\": \"text\", \"label\": \"Nama Penanggung Jawab\", \"required\": true, \"placeholder\": \"Nama lengkap\"}, {\"key\": \"phone\", \"type\": \"text\", \"label\": \"Nomor Telepon\", \"required\": true, \"placeholder\": \"08xx-xxxx-xxxx\"}]', 1, 'USR-001', '2026-02-17T10:00:00Z', '2026-02-17T10:00:00Z'),
('CMT-002', 'Medical Camps', 'Emergency medical facilities providing first aid and healthcare services', 'emoji', '🏥', '#EF4444', 'teardrop', '[{\"key\": \"doctor_count\", \"type\": \"number\", \"label\": \"Jumlah Dokter\", \"required\": true, \"defaultValue\": 2}, {\"key\": \"nurse_count\", \"type\": \"number\", \"label\": \"Jumlah Perawat\", \"required\": true, \"defaultValue\": 4}, {\"key\": \"specialty\", \"type\": \"select\", \"label\": \"Spesialisasi\", \"options\": [\"general\", \"pediatric\", \"trauma\", \"surgical\"], \"required\": false, \"defaultValue\": \"general\"}, {\"key\": \"has_ambulance\", \"type\": \"boolean\", \"label\": \"Memiliki Ambulans\", \"required\": false, \"defaultValue\": true}, {\"key\": \"opening_date\", \"type\": \"date\", \"label\": \"Tanggal Operasional\", \"required\": true}]', 1, 'USR-001', '2026-02-17T10:00:00Z', '2026-02-17T10:00:00Z'),
('CMT-003', 'Search and Rescue Posts', 'Base stations for search and rescue operations', 'emoji', '🚨', '#F59E0B', 'square', '[{\"key\": \"team_size\", \"type\": \"number\", \"label\": \"Ukuran Tim\", \"required\": true, \"defaultValue\": 10}, {\"key\": \"equipment\", \"type\": \"text\", \"label\": \"Peralatan Utama\", \"required\": false, \"placeholder\": \"Sebutkan peralatan SAR yang dimiliki\"}, {\"key\": \"coverage_area\", \"type\": \"text\", \"label\": \"Area Jangkauan\", \"required\": true, \"placeholder\": \"Wilayah yang dicakup\"}, {\"key\": \"active_24h\", \"type\": \"boolean\", \"label\": \"Beroperasi 24 Jam\", \"required\": true, \"defaultValue\": true}]', 1, 'USR-001', '2026-02-17T10:00:00Z', '2026-02-17T10:00:00Z'),
('CMT-004', 'Water Purification Stations', 'Facilities for providing clean water to affected areas', 'emoji', '💧', '#06B6D4', 'circle', '[{\"key\": \"daily_capacity\", \"type\": \"number\", \"label\": \"Kapasitas Harian (Liter)\", \"required\": true, \"defaultValue\": 5000}, {\"key\": \"purification_method\", \"type\": \"select\", \"label\": \"Metode Purifikasi\", \"options\": [\"boiling\", \"chlorination\", \"filtration\", \"uv_treatment\"], \"required\": true, \"defaultValue\": \"filtration\"}, {\"key\": \"distribution_hours\", \"type\": \"text\", \"label\": \"Jam Distribusi\", \"required\": true, \"placeholder\": \"Misalnya: 06:00 - 18:00 WIB\"}]', 1, 'USR-001', '2026-02-17T10:00:00Z', '2026-02-17T10:00:00Z');

-- --------------------------------------------------------

--
-- Table structure for table `evacuation_points`
--

CREATE TABLE `evacuation_points` (
  `id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Id',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Name',
  `type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Type',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT 'Description',
  `location` json DEFAULT NULL COMMENT 'Location',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Status',
  `capacity` json DEFAULT NULL COMMENT 'Capacity',
  `accessibility` json DEFAULT NULL COMMENT 'Accessibility',
  `assembly` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Assembly',
  `facilities` json DEFAULT NULL COMMENT 'Facilities',
  `coordinatorMemberId` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Coordinator Member Id',
  `contactPerson` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Contact Person',
  `contactCallsign` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Manual Contact Callsign',
  `contactPhone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Contact Phone',
  `notes` text COLLATE utf8mb4_unicode_ci COMMENT 'Notes',
  `createdBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created By',
  `createdAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created At',
  `updatedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `evacuation_points`
--

INSERT INTO `evacuation_points` (`id`, `name`, `type`, `description`, `location`, `status`, `capacity`, `accessibility`, `assembly`, `facilities`, `coordinatorMemberId`, `contactPerson`, `contactCallsign`, `contactPhone`, `notes`, `createdBy`, `createdAt`, `updatedAt`) VALUES
('EVP-001', 'Lapangan Tugu Dumai', 'permanent', 'Titik evakuasi utama di lapangan terbuka Tugu Dumai. Area luas, mudah diakses dari berbagai arah.', '{\"city\": \"Dumai\", \"district\": \"Dumai Kota\", \"latitude\": 1.6715, \"province\": \"Riau\", \"longitude\": 101.443, \"fullAddress\": \"Lapangan Tugu Dumai, Jl. Sultan Syarif Kasim\"}', 'operational', '{\"currentOccupancy\": 120, \"estimatedCapacity\": 500}', '{\"floodProof\": true, \"vehicleAccess\": true, \"earthquakeResistant\": true, \"wheelchairAccessible\": true}', 1, '[\"Tenda darurat\", \"MCK portable\", \"Dapur umum\", \"Pos kesehatan\"]', NULL, 'Hendra Saputra', NULL, '0812-7654-3210', 'Titik kumpul utama, tersedia helipad darurat', 'USR-001', '2026-01-15T08:00:00Z', '2026-02-17T09:00:00Z'),
('EVP-002', 'GOR Dumai', 'permanent', 'Gedung olahraga yang dapat digunakan sebagai tempat pengungsian dengan kapasitas besar.', '{\"city\": \"Dumai\", \"district\": \"Dumai Kota\", \"latitude\": 1.67, \"province\": \"Riau\", \"longitude\": 101.439, \"fullAddress\": \"Jl. Sudirman, Kompleks GOR Dumai\"}', 'operational', '{\"currentOccupancy\": 0, \"estimatedCapacity\": 350}', '{\"floodProof\": true, \"vehicleAccess\": true, \"earthquakeResistant\": true, \"wheelchairAccessible\": true}', 0, '[\"Ruang tertutup\", \"MCK\", \"Listrik\", \"Air bersih\"]', NULL, 'Bambang Hermanto', NULL, '0813-7777-8888', NULL, 'USR-001', '2026-01-15T08:00:00Z', '2026-02-17T08:00:00Z'),
('EVP-003', 'Halaman Masjid Raya Dumai', 'permanent', 'Area halaman masjid yang luas, dapat menampung pengungsi dalam keadaan darurat.', '{\"city\": \"Dumai\", \"district\": \"Dumai Barat\", \"latitude\": 1.664, \"province\": \"Riau\", \"longitude\": 101.434, \"fullAddress\": \"Jl. Imam Bonjol, Dumai Barat\"}', 'operational', '{\"currentOccupancy\": 30, \"estimatedCapacity\": 200}', '{\"floodProof\": false, \"vehicleAccess\": true, \"earthquakeResistant\": true, \"wheelchairAccessible\": false}', 1, '[\"MCK\", \"Air bersih\", \"Ruang terbuka\"]', NULL, 'Siti Aminah', NULL, '0852-1234-5678', 'Rawan genangan saat hujan lebat', 'USR-001', '2026-01-20T09:00:00Z', '2026-02-17T07:30:00Z'),
('EVP-004', 'Lapangan SD 01 Dumai Selatan', 'temporary', 'Lapangan sekolah yang digunakan sebagai titik evakuasi sementara untuk wilayah selatan.', '{\"city\": \"Dumai\", \"district\": \"Dumai Selatan\", \"latitude\": 1.655, \"province\": \"Riau\", \"longitude\": 101.437, \"fullAddress\": \"Jl. Pendidikan No. 5, Kel. Bumi Ayu\"}', 'operational', '{\"currentOccupancy\": 8, \"estimatedCapacity\": 150}', '{\"floodProof\": false, \"vehicleAccess\": true, \"earthquakeResistant\": false, \"wheelchairAccessible\": false}', 1, '[\"Tenda darurat\", \"MCK portable\"]', NULL, 'Agus Salim', NULL, '0822-9876-5432', 'Titik evakuasi sementara, perlu penambahan fasilitas', 'USR-001', '2026-02-17T07:00:00Z', '2026-02-17T07:00:00Z'),
('EVP-005', 'Pelabuhan Dumai (Area Parkir)', 'temporary', 'Area parkir pelabuhan yang dapat digunakan sebagai titik evakuasi darurat via laut.', '{\"city\": \"Dumai\", \"district\": \"Dumai Kota\", \"latitude\": 1.678, \"province\": \"Riau\", \"longitude\": 101.448, \"fullAddress\": \"Area Pelabuhan Dumai, Dumai Kota\"}', 'closed', '{\"currentOccupancy\": 0, \"estimatedCapacity\": 100}', '{\"floodProof\": false, \"vehicleAccess\": true, \"earthquakeResistant\": false, \"wheelchairAccessible\": false}', 0, '[]', NULL, 'Diana Putri', NULL, '0853-2222-3333', 'Ditutup sementara karena genangan di area pelabuhan', 'USR-001', '2026-02-16T12:00:00Z', '2026-02-17T04:30:00Z'),
('EVP-101', 'ks', 'permanent', NULL, '{\"city\": \"Dumai\", \"district\": \"\", \"latitude\": \"1.6783935976485946\", \"province\": \"Riau\", \"longitude\": \"101.43144607543947\", \"fullAddress\": \"ks\"}', 'operational', '{\"currentOccupancy\": \"0\", \"estimatedCapacity\": \"0\"}', '{\"floodProof\": \"false\", \"vehicleAccess\": \"false\", \"earthquakeResistant\": \"false\", \"wheelchairAccessible\": \"false\"}', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-05-11T08:16:51.114Z', '2026-05-11T08:16:51.114Z');

-- --------------------------------------------------------

--
-- Table structure for table `incidents`
--

CREATE TABLE `incidents` (
  `id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Id',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Title',
  `category` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Category',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT 'Description',
  `location` json DEFAULT NULL COMMENT 'Location',
  `dateOccurred` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Date Occurred',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Status',
  `severityLevel` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Severity Level',
  `victimsSummary` json DEFAULT NULL COMMENT 'Victims Summary',
  `reporterMemberId` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Reporter Member Id',
  `reporterManualName` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Manual Reporter Name',
  `reporterManualCallsign` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Manual Reporter Callsign',
  `reporterManualPhone` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Manual Reporter Phone',
  `reporterCallsign` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Reporter Callsign',
  `reporterName` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Reporter Name',
  `photoUrl` text COLLATE utf8mb4_unicode_ci COMMENT 'Photo Url',
  `createdBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created By',
  `createdRole` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created Role',
  `taggedMemberIds` json DEFAULT NULL COMMENT 'Tagged Member Ids',
  `createdAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created At',
  `updatedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `incidents`
--

INSERT INTO `incidents` (`id`, `title`, `category`, `description`, `location`, `dateOccurred`, `status`, `severityLevel`, `victimsSummary`, `reporterMemberId`, `reporterManualName`, `reporterManualCallsign`, `reporterManualPhone`, `reporterCallsign`, `reporterName`, `photoUrl`, `createdBy`, `createdRole`, `taggedMemberIds`, `createdAt`, `updatedAt`) VALUES
('INC-001', 'Banjir di Jl. Sultan Syarif Kasim', 'flood', 'Banjir setinggi 80cm akibat hujan deras sejak pagi. Beberapa rumah warga terendam dan akses jalan terputus.', '{\"city\": \"Dumai\", \"district\": \"Dumai Kota\", \"latitude\": 1.6745, \"province\": \"Riau\", \"longitude\": 101.442, \"fullAddress\": \"Jl. Sultan Syarif Kasim, Dumai Kota\"}', '2026-02-17T06:00:00Z', 'on_progress', 'high', '{\"totalInjured\": 5, \"totalAffected\": 45, \"totalDeceased\": 1, \"totalEvacuated\": 30}', NULL, 'Hendra Saputra', 'RAPI-DM-01', NULL, 'RAPI-DM-01', 'Hendra Saputra', '', 'USR-001', 'admin', '[\"MBR-001\", \"MBR-002\"]', '2026-02-17T06:30:00Z', '2026-02-17T08:15:00Z'),
('INC-002', 'Kebakaran Ruko Pasar Rimba', 'fire', 'Kebakaran melanda 3 unit ruko di area Pasar Rimba. Tim pemadam telah dikerahkan.', '{\"city\": \"Dumai\", \"district\": \"Dumai Barat\", \"latitude\": 1.668, \"province\": \"Riau\", \"longitude\": 101.435, \"fullAddress\": \"Pasar Rimba, Dumai Barat\"}', '2026-02-17T08:45:00Z', 'on_progress', 'high', '{\"totalInjured\": 3, \"totalAffected\": 20, \"totalDeceased\": 0, \"totalEvacuated\": 15}', NULL, 'Rizki Pratama', 'RAPI-DM-03', NULL, 'RAPI-DM-03', 'Rizki Pratama', '', 'USR-002', 'member', '[\"MBR-003\"]', '2026-02-17T09:00:00Z', '2026-02-17T09:45:00Z'),
('INC-003', 'Longsor di Kel. Bumi Ayu', 'landslide', 'Tanah longsor menimpa 2 rumah warga di kawasan Bumi Ayu akibat intensitas hujan tinggi.', '{\"city\": \"Dumai\", \"district\": \"Dumai Selatan\", \"latitude\": 1.653, \"province\": \"Riau\", \"longitude\": 101.438, \"fullAddress\": \"Kel. Bumi Ayu, Dumai Selatan\"}', '2026-02-17T07:00:00Z', 'reported', 'medium', '{\"totalInjured\": 2, \"totalAffected\": 12, \"totalDeceased\": 0, \"totalEvacuated\": 8}', NULL, 'Siti Aminah', 'RAPI-DM-05', NULL, 'RAPI-DM-05', 'Siti Aminah', '', NULL, NULL, NULL, '2026-02-17T07:15:00Z', '2026-02-17T07:15:00Z'),
('INC-004', 'Genangan Air Jl. Ombak', 'flood', 'Genangan air setinggi 30cm di ruas Jl. Ombak. Lalu lintas terganggu namun belum ada korban.', '{\"city\": \"Dumai\", \"district\": \"Dumai Timur\", \"latitude\": 1.679, \"province\": \"Riau\", \"longitude\": 101.448, \"fullAddress\": \"Jl. Ombak, Dumai Timur\"}', '2026-02-17T07:30:00Z', 'on_progress', 'low', '{\"totalInjured\": 0, \"totalAffected\": 0, \"totalDeceased\": 0, \"totalEvacuated\": 0}', NULL, 'Agus Salim', 'RAPI-DM-07', NULL, 'RAPI-DM-07', 'Agus Salim', '', NULL, NULL, NULL, '2026-02-17T08:00:00Z', '2026-02-17T08:30:00Z'),
('INC-005', 'Kecelakaan Lalu Lintas Jl. Sudirman', 'accident', 'Tabrakan beruntun melibatkan 3 kendaraan di Jl. Sudirman. Korban telah dievakuasi.', '{\"city\": \"Dumai\", \"district\": \"Dumai Kota\", \"latitude\": 1.671, \"province\": \"Riau\", \"longitude\": 101.4405, \"fullAddress\": \"Jl. Sudirman, Dumai Kota\"}', '2026-02-16T14:00:00Z', 'completed', 'medium', '{\"totalInjured\": 4, \"totalAffected\": 8, \"totalDeceased\": 0, \"totalEvacuated\": 0}', NULL, 'Bambang Hermanto', 'RAPI-DM-02', NULL, 'RAPI-DM-02', 'Bambang Hermanto', '', NULL, NULL, NULL, '2026-02-16T14:30:00Z', '2026-02-16T16:00:00Z'),
('INC-006', 'Kebakaran Lahan di Medang Kampai', 'fire', 'Kebakaran lahan gambut seluas 2 hektar di Kecamatan Medang Kampai. Asap tebal mengancam pemukiman.', '{\"city\": \"Dumai\", \"district\": \"Medang Kampai\", \"latitude\": 1.635, \"province\": \"Riau\", \"longitude\": 101.429, \"fullAddress\": \"Kec. Medang Kampai, Dumai\"}', '2026-02-17T04:30:00Z', 'on_progress', 'high', '{\"totalInjured\": 1, \"totalAffected\": 100, \"totalDeceased\": 0, \"totalEvacuated\": 50}', NULL, 'Nurhadi', 'RAPI-DM-09', NULL, 'RAPI-DM-09', 'Nurhadi', '', NULL, NULL, NULL, '2026-02-17T05:00:00Z', '2026-02-17T10:00:00Z'),
('INC-007', 'Warga Pingsan di Kel. Pangkalan Sesai', 'medical', 'Seorang lansia ditemukan pingsan di rumahnya. Diduga dehidrasi akibat cuaca panas.', '{\"city\": \"Dumai\", \"district\": \"Dumai Barat\", \"latitude\": 1.665, \"province\": \"Riau\", \"longitude\": 101.431, \"fullAddress\": \"Kel. Pangkalan Sesai, Dumai Barat\"}', '2026-02-16T10:30:00Z', 'completed', 'low', '{\"totalInjured\": 0, \"totalAffected\": 1, \"totalDeceased\": 0, \"totalEvacuated\": 0}', NULL, 'Diana Putri', 'RAPI-DM-04', NULL, 'RAPI-DM-04', 'Diana Putri', '', NULL, NULL, NULL, '2026-02-16T11:00:00Z', '2026-02-16T12:30:00Z'),
('INC-008', 'Genangan Air di Jl. Pelabuhan', 'flood', 'Genangan air akibat drainase tersumbat di area jalan menuju pelabuhan. Lalu lintas lancar.', '{\"city\": \"Dumai\", \"district\": \"Dumai Kota\", \"latitude\": 1.672, \"province\": \"Riau\", \"longitude\": 101.447, \"fullAddress\": \"Jl. Pelabuhan, Dumai Kota\"}', '2026-02-17T04:00:00Z', 'reported', 'medium', '{\"totalInjured\": 1, \"totalAffected\": 15, \"totalDeceased\": 0, \"totalEvacuated\": 5}', NULL, 'Putra Ramadhan', 'RAPI-DM-06', NULL, 'RAPI-DM-06', 'Putra Ramadhan', '', NULL, NULL, NULL, '2026-02-17T04:30:00Z', '2026-02-17T04:30:00Z');

-- --------------------------------------------------------

--
-- Table structure for table `log`
--

CREATE TABLE `log` (
  `idLog` int(11) NOT NULL COMMENT 'ID Log',
  `tipe` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Tipe',
  `entitas` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Entitas',
  `aksi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Aksi',
  `tambahan` longtext COLLATE utf8mb4_unicode_ci COMMENT 'Tambahan',
  `idAnggota` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'ID Anggota',
  `created_at` datetime DEFAULT NULL COMMENT 'Created At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `log`
--

INSERT INTO `log` (`idLog`, `tipe`, `entitas`, `aksi`, `tambahan`, `idAnggota`, `created_at`) VALUES
(1, 'Normal', 'evacuation_points', 'Menambahkan Data', '{\"request\":{\"input\":{\"id\":\"EVP-101\",\"name\":\"ks\",\"type\":\"permanent\",\"description\":\"\",\"location\":{\"province\":\"Riau\",\"city\":\"Dumai\",\"district\":\"\",\"fullAddress\":\"ks\",\"latitude\":\"1.6783935976485946\",\"longitude\":\"101.43144607543947\"},\"status\":\"operational\",\"capacity\":{\"estimatedCapacity\":\"0\",\"currentOccupancy\":\"0\"},\"accessibility\":{\"vehicleAccess\":\"false\",\"wheelchairAccessible\":\"false\",\"floodProof\":\"false\",\"earthquakeResistant\":\"false\"},\"assembly\":\"false\",\"contactPerson\":\"\",\"contactPhone\":\"\",\"notes\":\"\",\"createdAt\":\"2026-05-11T08:16:51.114Z\",\"updatedAt\":\"2026-05-11T08:16:51.114Z\"}}}', 'USR-001', '2026-05-11 15:16:51'),
(2, 'Normal', 'shelters', 'Menambahkan Data', '{\"request\":{\"input\":{\"id\":\"SHL-101\",\"name\":\"jknjn909\",\"type\":\"primary\",\"description\":\"\",\"location\":{\"province\":\"Riau\",\"city\":\"Dumai\",\"district\":\"\",\"fullAddress\":\"iojij90\",\"latitude\":\"1.6901044250810322\",\"longitude\":\"101.40758514404298\"},\"status\":\"active\",\"capacity\":{\"total\":\"0\",\"occupied\":\"0\",\"available\":\"0\"},\"facilities\":{\"hasWater\":\"false\",\"hasElectricity\":\"false\",\"hasMedical\":\"false\",\"hasKitchen\":\"false\",\"hasToilet\":\"false\",\"hasGenerator\":\"false\",\"hasRadio\":\"false\"},\"contact\":{\"coordinatorName\":\"jnskdjans\",\"coordinatorCallsign\":\"\",\"phone\":\"908989\"},\"notes\":\"\",\"createdAt\":\"2026-05-11T08:24:02.071Z\",\"updatedAt\":\"2026-05-11T08:24:02.071Z\"}}}', 'USR-001', '2026-05-11 15:24:02'),
(3, 'Normal', 'custom_markers', 'Menambahkan Data', '{\"request\":{\"input\":{\"markerTypeId\":\"CMT-003\",\"title\":\"900\",\"description\":\"\",\"location\":{\"province\":\"Riau\",\"city\":\"Dumai\",\"district\":\"9009\",\"fullAddress\":\"9009\",\"latitude\":\"1.6223265119654393\",\"longitude\":\"101.47247314453126\"},\"attributeValues\":{\"active_24h\":\"true\",\"coverage_area\":\"90\",\"team_size\":\"90\"},\"status\":\"active\",\"notes\":\"\",\"createdBy\":\"USR-001\",\"updatedBy\":\"USR-001\",\"id\":\"CM-1778489468711\",\"createdAt\":\"2026-05-11T08:51:08.711Z\",\"updatedAt\":\"2026-05-11T08:51:08.711Z\"}}}', 'USR-001', '2026-05-11 15:51:08'),
(4, 'Normal', 'users', 'Update Data', '{\"request\":{\"key\":\"USR-002\",\"input\":{\"email\":\"member@rapi.id\",\"role\":\"member\",\"name\":\"member@rapi.id\",\"avatar\":null,\"display_label\":\"member@rapi.id\",\"memberId\":\"1\",\"isActive\":true},\"cek\":{\"id\":\"USR-002\",\"email\":\"member@rapi.id\",\"password\":\"[filtered]\",\"role\":\"member\",\"name\":\"member@rapi.id\",\"avatar\":null,\"display_label\":\"member@rapi.id\",\"memberId\":\"3\",\"isActive\":1,\"lastLogin\":\"2026-05-11T11:49:53+07:00\",\"createdAt\":\"2022-06-01T10:00:00.000Z\",\"updatedAt\":\"2026-05-11T11:49:53+07:00\"}}}', 'USR-001', '2026-05-11 21:36:58'),
(5, 'Normal', 'users', 'Menambahkan Data', '{\"request\":{\"input\":{\"email\":\"hui@dawd.com\",\"role\":\"member\",\"name\":\"huihui\",\"avatar\":\"huihuih\",\"display_label\":\"uhu\",\"isActive\":\"true\",\"password\":\"[filtered]\"}}}', 'USR-001', '2026-05-11 21:37:28'),
(6, 'Normal', 'custom_marker_types', 'Update Data', '{\"request\":{\"key\":\"CMT-002\",\"input\":{\"id\":\"CMT-002\",\"name\":\"Medical Camps\",\"description\":\"Emergency medical facilities providing first aid and healthcare services\",\"iconType\":\"emoji\",\"icon\":\"🏥\",\"color\":\"#EF4444\",\"markerShape\":\"teardrop\",\"attributes\":[{\"key\":\"doctor_count\",\"type\":\"number\",\"label\":\"Jumlah Dokter\",\"required\":true,\"defaultValue\":2},{\"key\":\"nurse_count\",\"type\":\"number\",\"label\":\"Jumlah Perawat\",\"required\":true,\"defaultValue\":4},{\"key\":\"specialty\",\"type\":\"select\",\"label\":\"Spesialisasi\",\"options\":[\"[depth-limit]\",\"[depth-limit]\",\"[depth-limit]\",\"[depth-limit]\"],\"required\":false,\"defaultValue\":\"general\"},{\"key\":\"has_ambulance\",\"type\":\"boolean\",\"label\":\"Memiliki Ambulans\",\"required\":false,\"defaultValue\":true},{\"key\":\"opening_date\",\"type\":\"date\",\"label\":\"Tanggal Operasional\",\"required\":true}],\"isActive\":true,\"createdBy\":\"USR-001\",\"createdAt\":\"2026-02-17T10:00:00Z\",\"updatedAt\":\"2026-02-17T10:00:00Z\"},\"cek\":{\"id\":\"CMT-002\",\"name\":\"Medical Camps\",\"description\":\"Emergency medical facilities providing first aid and healthcare services\",\"iconType\":\"emoji\",\"icon\":\"🏥\",\"color\":\"#EF4444\",\"markerShape\":\"teardrop\",\"attributes\":\"[{\\\"key\\\": \\\"doctor_count\\\", \\\"type\\\": \\\"number\\\", \\\"label\\\": \\\"Jumlah Dokter\\\", \\\"required\\\": true, \\\"defaultValue\\\": 2}, {\\\"key\\\": \\\"nurse_count\\\", \\\"type\\\": \\\"number\\\", \\\"label\\\": \\\"Jumlah Perawat\\\", \\\"required\\\": true, \\\"defaultValue\\\": 4}, {\\\"key\\\": \\\"specialty\\\", \\\"type\\\": \\\"select\\\", \\\"label\\\": \\\"Spesialisasi\\\", \\\"options\\\": [\\\"general\\\", \\\"pediatric\\\", \\\"trauma\\\", \\\"surgical\\\"], \\\"required\\\": false, \\\"defaultValue\\\": \\\"general\\\"}, {\\\"key\\\": \\\"has_ambulance\\\", \\\"type\\\": \\\"boolean\\\", \\\"label\\\": \\\"Memiliki Ambulans\\\", \\\"required\\\": true, \\\"defaultValue\\\": true}, {\\\"key\\\": \\\"opening_date\\\", \\\"type\\\": \\\"date\\\", \\\"label\\\": \\\"Tanggal Operasional\\\", \\\"required\\\": true}]\",\"isActive\":1,\"createdBy\":\"USR-001\",\"createdAt\":\"2026-02-17T10:00:00Z\",\"updatedAt\":\"2026-02-17T10:00:00Z\"}}}', 'USR-001', '2026-05-11 22:28:14'),
(7, 'Normal', 'photos', 'Menambahkan Data', '{\"request\":{\"input\":{\"id\":\"PHT-1778518232771\",\"incidentId\":\"INC-004\",\"caption\":\"\",\"uploadedAt\":\"2026-05-11T16:50:32.771Z\",\"uploadedBy\":\"Admin\",\"createdAt\":\"2026-05-11T16:50:32.771Z\",\"updatedAt\":\"2026-05-11T16:50:32.771Z\",\"url\":\"users-young-svgrepo-com6a0208d90345f.png\"}}}', 'USR-001', '2026-05-11 23:50:33'),
(8, 'Normal', 'activity_logs', 'Menambahkan Data', '{\"request\":{\"input\":{\"id\":\"LOG-101\",\"incidentId\":\"INC-004\",\"type\":\"photo_added\",\"referenceId\":\"PHT-1778518232771\",\"title\":\"Foto Ditambahkan\",\"description\":\"Foto users-young-svgrepo-com.png diunggah.\",\"createdBy\":\"Admin\",\"createdAt\":\"2026-05-11T16:50:33.108Z\",\"updatedAt\":\"2026-05-11T16:50:33.108Z\"}}}', 'USR-001', '2026-05-11 23:50:33');

-- --------------------------------------------------------

--
-- Table structure for table `needs`
--

CREATE TABLE `needs` (
  `id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Id',
  `incidentId` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Incident Id',
  `category` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Category',
  `itemName` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Item Name',
  `quantityRequired` int(11) NOT NULL DEFAULT '0' COMMENT 'Quantity Required',
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Unit',
  `quantityFulfilled` int(11) NOT NULL DEFAULT '0' COMMENT 'Quantity Fulfilled',
  `priorityLevel` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Priority Level',
  `notes` text COLLATE utf8mb4_unicode_ci COMMENT 'Notes',
  `createdAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created At',
  `updatedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `needs`
--

INSERT INTO `needs` (`id`, `incidentId`, `category`, `itemName`, `quantityRequired`, `unit`, `quantityFulfilled`, `priorityLevel`, `notes`, `createdAt`, `updatedAt`) VALUES
('NEED-001', 'INC-001', 'logistics', 'Perahu Karet', 5, 'unit', 3, 'high', 'Dibutuhkan untuk evakuasi warga', '2026-02-17T06:35:00Z', '2026-02-17T08:00:00Z'),
('NEED-002', 'INC-001', 'food', 'Nasi Kotak', 200, 'box', 120, 'high', 'Untuk pengungsi di posko', '2026-02-17T06:40:00Z', '2026-02-17T09:00:00Z'),
('NEED-003', 'INC-001', 'medical', 'Obat-obatan P3K', 50, 'set', 30, 'medium', 'Obat luka, perban, antiseptik', '2026-02-17T06:45:00Z', '2026-02-17T07:30:00Z'),
('NEED-004', 'INC-001', 'shelter', 'Selimut', 100, 'pcs', 45, 'medium', '', '2026-02-17T06:50:00Z', '2026-02-17T08:00:00Z'),
('NEED-005', 'INC-001', 'water', 'Air Minum Galon', 50, 'unit', 50, 'high', 'Sudah terpenuhi', '2026-02-17T07:00:00Z', '2026-02-17T10:00:00Z'),
('NEED-006', 'INC-002', 'logistics', 'Unit Pemadam Tambahan', 3, 'unit', 2, 'high', 'Kebakaran masih berlangsung', '2026-02-17T09:05:00Z', '2026-02-17T09:30:00Z'),
('NEED-007', 'INC-002', 'medical', 'Ambulans', 2, 'unit', 1, 'high', 'Untuk evakuasi korban luka bakar', '2026-02-17T09:10:00Z', '2026-02-17T09:25:00Z'),
('NEED-008', 'INC-003', 'logistics', 'Alat Berat (Excavator)', 2, 'unit', 0, 'high', 'Untuk pembersihan material longsor', '2026-02-17T07:20:00Z', '2026-02-17T07:20:00Z'),
('NEED-009', 'INC-003', 'shelter', 'Tenda Darurat', 4, 'unit', 2, 'medium', 'Untuk penampungan sementara', '2026-02-17T07:25:00Z', '2026-02-17T08:00:00Z'),
('NEED-010', 'INC-004', 'logistics', 'Pompa Air Portabel', 3, 'unit', 1, 'medium', 'Untuk menyedot genangan', '2026-02-17T08:05:00Z', '2026-02-17T08:20:00Z'),
('NEED-011', 'INC-006', 'logistics', 'Helikopter Water Bombing', 1, 'unit', 0, 'high', 'Lahan terlalu luas untuk ditangani dari darat', '2026-02-17T05:10:00Z', '2026-02-17T05:10:00Z'),
('NEED-012', 'INC-006', 'medical', 'Masker N95', 500, 'pcs', 200, 'high', 'Untuk warga sekitar yang terdampak asap', '2026-02-17T05:15:00Z', '2026-02-17T08:00:00Z'),
('NEED-013', 'INC-008', 'logistics', 'Tanggul Darurat', 10, 'unit', 4, 'high', 'Untuk menahan air pasang', '2026-02-17T04:35:00Z', '2026-02-17T05:00:00Z'),
('NEED-014', 'INC-008', 'logistics', 'Pompa Air', 5, 'unit', 2, 'medium', '', '2026-02-17T04:40:00Z', '2026-02-17T04:50:00Z');

-- --------------------------------------------------------

--
-- Table structure for table `need_distribution_history`
--

CREATE TABLE `need_distribution_history` (
  `id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Id',
  `needId` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Need Id',
  `changedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Changed At',
  `previousQuantityRequired` int(11) NOT NULL DEFAULT '0' COMMENT 'Previous Quantity Required',
  `newQuantityRequired` int(11) NOT NULL DEFAULT '0' COMMENT 'New Quantity Required',
  `previousQuantityFulfilled` int(11) NOT NULL DEFAULT '0' COMMENT 'Previous Quantity Fulfilled',
  `newQuantityFulfilled` int(11) NOT NULL DEFAULT '0' COMMENT 'New Quantity Fulfilled',
  `updatedBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated By',
  `notes` text COLLATE utf8mb4_unicode_ci COMMENT 'Notes',
  `createdAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created At',
  `updatedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `photos`
--

CREATE TABLE `photos` (
  `id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Id',
  `incidentId` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Incident Id',
  `url` text COLLATE utf8mb4_unicode_ci COMMENT 'Url',
  `caption` text COLLATE utf8mb4_unicode_ci COMMENT 'Caption',
  `uploadedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Uploaded At',
  `uploadedBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Uploaded By',
  `createdAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created At',
  `updatedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `photos`
--

INSERT INTO `photos` (`id`, `incidentId`, `url`, `caption`, `uploadedAt`, `uploadedBy`, `createdAt`, `updatedAt`) VALUES
('PHT-001', 'INC-001', 'https://images.unsplash.com/photo-1547683905-f686c993aae5?w=600&h=400&fit=crop', 'Banjir merendam Jl. Sultan Syarif Kasim setinggi 80cm', '2026-02-17T06:35:00Z', 'Hendra Saputra', '2026-02-17T06:35:00Z', '2026-02-17T06:35:00Z'),
('PHT-002', 'INC-001', 'https://images.unsplash.com/photo-1559563458-527698bf5295?w=600&h=400&fit=crop', 'Evakuasi warga dari area banjir', '2026-02-17T07:10:00Z', 'Hendra Saputra', '2026-02-17T07:10:00Z', '2026-02-17T07:10:00Z'),
('PHT-003', 'INC-002', 'https://images.unsplash.com/photo-1486551937199-baf066858de7?w=600&h=400&fit=crop', 'Kebakaran ruko di Pasar Rimba', '2026-02-17T09:05:00Z', 'Rizki Pratama', '2026-02-17T09:05:00Z', '2026-02-17T09:05:00Z'),
('PHT-004', 'INC-002', 'https://images.unsplash.com/photo-1568605117036-5fe5e7bab0b7?w=600&h=400&fit=crop', 'Tim pemadam kebakaran beraksi', '2026-02-17T09:20:00Z', 'Rizki Pratama', '2026-02-17T09:20:00Z', '2026-02-17T09:20:00Z'),
('PHT-005', 'INC-003', 'https://images.unsplash.com/photo-1600585154526-990dced4db0d?w=600&h=400&fit=crop', 'Longsor menimpa rumah warga di Bumi Ayu', '2026-02-17T07:20:00Z', 'Siti Aminah', '2026-02-17T07:20:00Z', '2026-02-17T07:20:00Z'),
('PHT-006', 'INC-006', 'https://images.unsplash.com/photo-1473448912268-2022ce9509d8?w=600&h=400&fit=crop', 'Kebakaran lahan gambut di Medang Kampai', '2026-02-17T05:10:00Z', 'Nurhadi', '2026-02-17T05:10:00Z', '2026-02-17T05:10:00Z'),
('PHT-007', 'INC-006', 'https://images.unsplash.com/photo-1455849318743-b2233052fcff?w=600&h=400&fit=crop', 'Asap tebal dari lahan yang terbakar', '2026-02-17T06:00:00Z', 'Nurhadi', '2026-02-17T06:00:00Z', '2026-02-17T06:00:00Z'),
('PHT-1778518232771', 'INC-004', 'users-young-svgrepo-com6a0208d90345f.png', NULL, '2026-05-11T16:50:32.771Z', 'Admin', '2026-05-11T16:50:32.771Z', '2026-05-11T16:50:32.771Z');

-- --------------------------------------------------------

--
-- Table structure for table `shelters`
--

CREATE TABLE `shelters` (
  `id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Id',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Name',
  `type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Type',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT 'Description',
  `location` json DEFAULT NULL COMMENT 'Location',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Status',
  `capacity` json DEFAULT NULL COMMENT 'Capacity',
  `facilities` json DEFAULT NULL COMMENT 'Facilities',
  `contact` json DEFAULT NULL COMMENT 'Contact',
  `coordinatorMemberId` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Coordinator Member Id',
  `activeSince` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Active Since',
  `notes` text COLLATE utf8mb4_unicode_ci COMMENT 'Notes',
  `createdBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created By',
  `createdAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created At',
  `updatedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shelters`
--

INSERT INTO `shelters` (`id`, `name`, `type`, `description`, `location`, `status`, `capacity`, `facilities`, `contact`, `coordinatorMemberId`, `activeSince`, `notes`, `createdBy`, `createdAt`, `updatedAt`) VALUES
('SHL-001', 'Posko Utama Balai Kota', 'primary', 'Posko utama RAPI Kota Dumai di area Balai Kota. Dilengkapi fasilitas komunikasi radio dan logistik lengkap.', '{\"city\": \"Dumai\", \"district\": \"Dumai Kota\", \"latitude\": 1.673, \"province\": \"Riau\", \"longitude\": 101.444, \"fullAddress\": \"Jl. Sultan Syarif Kasim No. 1, Dumai Kota\"}', 'active', '{\"total\": 200, \"occupied\": 85, \"available\": 115}', '{\"hasRadio\": true, \"hasWater\": true, \"hasToilet\": true, \"hasKitchen\": true, \"hasMedical\": true, \"hasGenerator\": true, \"hasElectricity\": true}', '{\"phone\": \"0812-7654-3210\", \"alternatePhone\": \"0761-123456\", \"coordinatorName\": \"Hendra Saputra\", \"coordinatorCallsign\": \"RAPI-DM-01\"}', NULL, '2026-02-17T06:00:00Z', 'Posko induk untuk koordinasi seluruh wilayah Kota Dumai', 'USR-001', '2026-02-17T05:30:00Z', '2026-02-17T10:00:00Z'),
('SHL-002', 'Posko Pendukung Dumai Barat', 'secondary', 'Posko pendukung di wilayah Dumai Barat untuk mendukung penanganan kebakaran dan bencana sektor barat.', '{\"city\": \"Dumai\", \"district\": \"Dumai Barat\", \"latitude\": 1.666, \"province\": \"Riau\", \"longitude\": 101.432, \"fullAddress\": \"Jl. Gatot Subroto No. 45, Dumai Barat\"}', 'active', '{\"total\": 100, \"occupied\": 42, \"available\": 58}', '{\"hasRadio\": true, \"hasWater\": true, \"hasToilet\": true, \"hasKitchen\": true, \"hasMedical\": true, \"hasGenerator\": false, \"hasElectricity\": true}', '{\"phone\": \"0813-6543-2100\", \"coordinatorName\": \"Rizki Pratama\", \"coordinatorCallsign\": \"RAPI-DM-03\"}', NULL, '2026-02-17T08:00:00Z', NULL, 'USR-001', '2026-02-17T07:30:00Z', '2026-02-17T09:00:00Z'),
('SHL-003', 'Posko Sementara Medang Kampai', 'temporary', 'Posko darurat untuk penanganan kebakaran lahan di Kecamatan Medang Kampai.', '{\"city\": \"Dumai\", \"district\": \"Medang Kampai\", \"latitude\": 1.638, \"province\": \"Riau\", \"longitude\": 101.431, \"fullAddress\": \"Balai Desa Medang Kampai\"}', 'active', '{\"total\": 80, \"occupied\": 50, \"available\": 30}', '{\"hasRadio\": false, \"hasWater\": true, \"hasToilet\": true, \"hasKitchen\": true, \"hasMedical\": false, \"hasGenerator\": true, \"hasElectricity\": true}', '{\"phone\": \"0852-7890-1234\", \"coordinatorName\": \"Nurhadi\", \"coordinatorCallsign\": \"RAPI-DM-09\"}', NULL, '2026-02-17T05:30:00Z', 'Posko darurat, perlu tambahan fasilitas medis', 'USR-001', '2026-02-17T05:00:00Z', '2026-02-17T10:00:00Z'),
('SHL-004', 'Posko Pendukung Dumai Timur', 'secondary', 'Posko pendukung untuk sektor timur, melayani area sekitar pelabuhan.', '{\"city\": \"Dumai\", \"district\": \"Dumai Timur\", \"latitude\": 1.677, \"province\": \"Riau\", \"longitude\": 101.45, \"fullAddress\": \"Jl. Pelabuhan No. 12, Dumai Timur\"}', 'inactive', '{\"total\": 60, \"occupied\": 0, \"available\": 60}', '{\"hasRadio\": true, \"hasWater\": true, \"hasToilet\": true, \"hasKitchen\": false, \"hasMedical\": false, \"hasGenerator\": false, \"hasElectricity\": true}', '{\"phone\": \"0821-3456-7890\", \"coordinatorName\": \"Putra Ramadhan\", \"coordinatorCallsign\": \"RAPI-DM-06\"}', NULL, NULL, 'Belum diaktifkan, siaga jika dibutuhkan', 'USR-001', '2026-02-16T10:00:00Z', '2026-02-16T10:00:00Z'),
('SHL-101', 'jknjn909', 'primary', NULL, '{\"city\": \"Dumai\", \"district\": \"\", \"latitude\": \"1.6901044250810322\", \"province\": \"Riau\", \"longitude\": \"101.40758514404298\", \"fullAddress\": \"iojij90\"}', 'active', '{\"total\": \"0\", \"occupied\": \"0\", \"available\": \"0\"}', '{\"hasRadio\": \"false\", \"hasWater\": \"false\", \"hasToilet\": \"false\", \"hasKitchen\": \"false\", \"hasMedical\": \"false\", \"hasGenerator\": \"false\", \"hasElectricity\": \"false\"}', '{\"phone\": \"908989\", \"coordinatorName\": \"jnskdjans\", \"coordinatorCallsign\": \"\"}', NULL, NULL, NULL, NULL, '2026-05-11T08:24:02.071Z', '2026-05-11T08:24:02.071Z');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Id',
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Email',
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Password',
  `role` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Role',
  `name` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Name',
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Avatar',
  `display_label` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Display Label',
  `memberId` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Member Id',
  `isActive` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Is Active',
  `lastLogin` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Last Login',
  `createdAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created At',
  `updatedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password`, `role`, `name`, `avatar`, `display_label`, `memberId`, `isActive`, `lastLogin`, `createdAt`, `updatedAt`) VALUES
('6a01e9a88d4941.31693216', 'hui@dawd.com', '$2y$10$ccsYBK7BJ9NM3rbsSTNI1uMPtV14vHDVI1g/q8tDtea8dCTUnx4/C', 'member', 'huihui', 'huihuih', 'uhu', NULL, 1, NULL, NULL, NULL),
('USR-001', 'admin@rapi.id', 'admin123', 'admin', 'admin@rapi.id', NULL, 'admin@rapi.id', NULL, 1, '2026-05-12T00:25:42+07:00', '2020-01-15T08:00:00.000Z', '2026-05-12T00:25:42+07:00'),
('USR-002', 'member@rapi.id', 'member123', 'member', 'member@rapi.id', NULL, 'member@rapi.id', '1', 1, '2026-05-11T11:49:53+07:00', '2022-06-01T10:00:00.000Z', '2026-05-11T11:49:53+07:00');

-- --------------------------------------------------------

--
-- Table structure for table `victims`
--

CREATE TABLE `victims` (
  `id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Id',
  `incidentId` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Incident Id',
  `fullName` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Full Name',
  `ageRange` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Age Range',
  `gender` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Gender',
  `conditionStatus` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Condition Status',
  `evacuationLocation` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Evacuation Location',
  `notes` text COLLATE utf8mb4_unicode_ci COMMENT 'Notes',
  `createdAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Created At',
  `updatedAt` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Updated At'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `victims`
--

INSERT INTO `victims` (`id`, `incidentId`, `fullName`, `ageRange`, `gender`, `conditionStatus`, `evacuationLocation`, `notes`, `createdAt`, `updatedAt`) VALUES
('VIC-001', 'INC-001', 'Ahmad Rasyid', '40-50', 'male', 'deceased', 'RS Dumai', 'Ditemukan di rumah yang terendam', '2026-02-17T06:45:00Z', '2026-02-17T07:00:00Z'),
('VIC-002', 'INC-001', 'Budi Santoso', '30-40', 'male', 'injured', 'RS Dumai', 'Luka berat pada kaki', '2026-02-17T06:50:00Z', '2026-02-17T07:10:00Z'),
('VIC-003', 'INC-001', 'Citra Dewi', '20-30', 'female', 'injured', 'Posko Dumai Kota', 'Luka ringan pada lengan', '2026-02-17T06:55:00Z', '2026-02-17T07:05:00Z'),
('VIC-004', 'INC-001', 'Keluarga Pak RT 05', 'campuran', 'unknown', 'safe', 'Posko Dumai Kota', '1 keluarga (5 orang) dievakuasi', '2026-02-17T07:00:00Z', '2026-02-17T07:30:00Z'),
('VIC-005', 'INC-002', 'Dedi Kurniawan', '30-40', 'male', 'injured', 'RS Dumai', 'Luka bakar di tangan kanan', '2026-02-17T09:10:00Z', '2026-02-17T09:30:00Z'),
('VIC-006', 'INC-002', 'Eko Prasetyo', '20-30', 'male', 'injured', 'Puskesmas Dumai Barat', 'Luka ringan, inhalasi asap', '2026-02-17T09:15:00Z', '2026-02-17T09:25:00Z'),
('VIC-007', 'INC-002', 'Fitri Handayani', '30-40', 'female', 'safe', 'Posko Pasar Rimba', 'Berhasil dievakuasi tepat waktu', '2026-02-17T09:20:00Z', '2026-02-17T09:20:00Z'),
('VIC-008', 'INC-003', 'Gunawan', '50-60', 'male', 'injured', 'Puskesmas Dumai Selatan', 'Tertimpa puing ringan', '2026-02-17T07:20:00Z', '2026-02-17T07:30:00Z'),
('VIC-009', 'INC-003', 'Halimah', '40-50', 'female', 'injured', 'Puskesmas Dumai Selatan', 'Luka gores di wajah', '2026-02-17T07:25:00Z', '2026-02-17T07:35:00Z'),
('VIC-010', 'INC-005', 'Irfan', '20-30', 'male', 'injured', 'RS Dumai', 'Patah tulang kaki', '2026-02-16T14:40:00Z', '2026-02-16T15:00:00Z'),
('VIC-011', 'INC-005', 'Kartini', '30-40', 'female', 'safe', '', 'Luka ringan, sudah ditangani di lokasi', '2026-02-16T14:45:00Z', '2026-02-16T15:10:00Z'),
('VIC-012', 'INC-006', 'Marwan', '40-50', 'male', 'injured', 'Puskesmas Medang Kampai', 'Sesak napas akibat asap', '2026-02-17T05:15:00Z', '2026-02-17T06:00:00Z'),
('VIC-013', 'INC-008', 'Opik', '30-40', 'male', 'injured', 'Posko Pelabuhan', 'Terpeleset saat banjir, luka ringan', '2026-02-17T04:40:00Z', '2026-02-17T04:50:00Z');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `activity_logs` ADD FULLTEXT KEY `ft_activity_logs` (`type`,`title`,`description`,`createdBy`);

--
-- Indexes for table `custom_markers`
--
ALTER TABLE `custom_markers`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `custom_markers` ADD FULLTEXT KEY `ft_custom_markers` (`title`,`description`,`status`,`notes`);

--
-- Indexes for table `custom_marker_types`
--
ALTER TABLE `custom_marker_types`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `custom_marker_types` ADD FULLTEXT KEY `ft_custom_marker_types` (`name`,`description`,`iconType`,`markerShape`);

--
-- Indexes for table `evacuation_points`
--
ALTER TABLE `evacuation_points`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_evacuation_points_coordinator_member` (`coordinatorMemberId`);
ALTER TABLE `evacuation_points` ADD FULLTEXT KEY `ft_evacuation_points` (`name`,`type`,`description`,`status`,`contactPerson`,`notes`);

--
-- Indexes for table `incidents`
--
ALTER TABLE `incidents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_incidents_reporter_member` (`reporterMemberId`);
ALTER TABLE `incidents` ADD FULLTEXT KEY `ft_incidents` (`title`,`category`,`description`,`status`,`severityLevel`,`reporterCallsign`,`reporterName`);

--
-- Indexes for table `log`
--
ALTER TABLE `log`
  ADD PRIMARY KEY (`idLog`);
ALTER TABLE `log` ADD FULLTEXT KEY `ft_log` (`tipe`,`entitas`,`aksi`,`tambahan`);

--
-- Indexes for table `needs`
--
ALTER TABLE `needs`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `needs` ADD FULLTEXT KEY `ft_needs` (`incidentId`,`category`,`itemName`,`unit`,`priorityLevel`,`notes`);

--
-- Indexes for table `need_distribution_history`
--
ALTER TABLE `need_distribution_history`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `need_distribution_history` ADD FULLTEXT KEY `ft_need_distribution_history` (`needId`,`updatedBy`,`notes`);

--
-- Indexes for table `photos`
--
ALTER TABLE `photos`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `photos` ADD FULLTEXT KEY `ft_photos` (`incidentId`,`url`,`caption`,`uploadedBy`);

--
-- Indexes for table `shelters`
--
ALTER TABLE `shelters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_shelters_coordinator_member` (`coordinatorMemberId`);
ALTER TABLE `shelters` ADD FULLTEXT KEY `ft_shelters` (`name`,`type`,`description`,`status`,`notes`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `users` ADD FULLTEXT KEY `ft_users` (`email`,`role`,`memberId`);

--
-- Indexes for table `victims`
--
ALTER TABLE `victims`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `victims` ADD FULLTEXT KEY `ft_victims` (`incidentId`,`fullName`,`ageRange`,`gender`,`conditionStatus`,`evacuationLocation`,`notes`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `log`
--
ALTER TABLE `log`
  MODIFY `idLog` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID Log', AUTO_INCREMENT=9;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
