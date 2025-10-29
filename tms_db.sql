-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 28, 2025 at 08:57 AM
-- Server version: 10.4.27-MariaDB
-- PHP Version: 8.1.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_profiles`
--

CREATE TABLE `admin_profiles` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin') NOT NULL DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_profiles`
--

INSERT INTO `admin_profiles` (`id`, `username`, `password_hash`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$eyjLPR0VrfHDWj0eDUgz5exCq9BRk6nexPJo8b.VzECq1EYVKLSW2', 'admin', '2025-10-08 16:29:19');

-- --------------------------------------------------------

--
-- Table structure for table `admin_requests`
--

CREATE TABLE `admin_requests` (
  `id` int(11) NOT NULL,
  `club_id` int(11) NOT NULL,
  `organizer_id` int(11) NOT NULL,
  `request_type` varchar(50) NOT NULL,
  `request_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`request_data`)),
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `admin_response_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_requests`
--

INSERT INTO `admin_requests` (`id`, `club_id`, `organizer_id`, `request_type`, `request_data`, `status`, `created_at`, `admin_response_at`) VALUES
(1, 1, 1, '0', '{\"new_president_name\":\"sohin\"}', 'approved', '2025-10-23 08:05:42', '2025-10-23 08:27:36');

-- --------------------------------------------------------

--
-- Table structure for table `games`
--

CREATE TABLE `games` (
  `game_id` int(11) NOT NULL,
  `game_name` varchar(100) NOT NULL,
  `max_players_per_team` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `games`
--

INSERT INTO `games` (`game_id`, `game_name`, `max_players_per_team`) VALUES
(1, 'BGMI', 4),
(2, 'Valorant', 5),
(3, 'Free Fire', 4);

-- --------------------------------------------------------

--
-- Table structure for table `matches`
--

CREATE TABLE `matches` (
  `match_id` int(11) NOT NULL,
  `tournament_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `round_number` int(11) NOT NULL,
  `team_a_id` int(11) NOT NULL,
  `team_b_id` int(11) DEFAULT NULL,
  `match_datetime` datetime NOT NULL,
  `server_details` varchar(255) NOT NULL,
  `email_sent` tinyint(1) DEFAULT 0,
  `winner_team_id` int(11) DEFAULT NULL,
  `status` enum('scheduled','completed','cancelled','in_progress') DEFAULT 'scheduled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `organizer_id` int(11) DEFAULT NULL,
  `message` varchar(255) NOT NULL,
  `related_tournament_id` int(11) DEFAULT NULL,
  `target_role` varchar(50) DEFAULT 'player',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `organizer_id`, `message`, `related_tournament_id`, `target_role`, `created_at`) VALUES
(1, 1, 'hello world', NULL, 'player', '2025-10-18 19:36:03'),
(2, 1, 'hello world', NULL, 'player', '2025-10-18 19:36:03'),
(4, 4, 'hello', 17, 'player', '2025-10-28 05:23:25'),
(5, 4, 'tournament 12 bje start hoga', 17, 'player', '2025-10-28 05:34:16'),
(6, 1, 'hello brothers', NULL, 'player', '2025-10-28 05:57:53'),
(7, 1, 'hello bhai', NULL, 'all', '2025-10-28 06:09:31');

-- --------------------------------------------------------

--
-- Table structure for table `organizer_profiles`
--

CREATE TABLE `organizer_profiles` (
  `user_id` int(11) NOT NULL,
  `club_name` varchar(255) NOT NULL,
  `clg_name` varchar(255) DEFAULT NULL,
  `club_president_name` varchar(255) DEFAULT NULL,
  `club_email` varchar(255) DEFAULT NULL,
  `contact_person` varchar(255) NOT NULL,
  `contact_email` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `social_media_url` varchar(255) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `upi_id` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `club_logo_url` varchar(255) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `organizer_profiles`
--

INSERT INTO `organizer_profiles` (`user_id`, `club_name`, `clg_name`, `club_president_name`, `club_email`, `contact_person`, `contact_email`, `city`, `state`, `social_media_url`, `contact_phone`, `upi_id`, `description`, `club_logo_url`, `updated_at`) VALUES
(1, 'XYZ ', 'carrier point', 'sohin', 'rahul1@gmail.com', 'rahul yadav', 'rahul@gmail.com', 'indore', 'Rajasthan', '', '7877579721', 'phoenixclub@upi', 'Please complete your club profile setup.', 'uploads/logos/1_1759822062.jpeg', '2025-10-23 13:57:36'),
(4, 'events pair', 'carrier pont', 'rahul', 'admin@gmail.com', 'rahul yadav', 'rahul@gmail.com', 'kota', 'rajasthan', NULL, NULL, NULL, NULL, NULL, '2025-10-16 00:23:50');

-- --------------------------------------------------------

--
-- Table structure for table `pending_registrations`
--

CREATE TABLE `pending_registrations` (
  `registration_id` int(11) NOT NULL,
  `tournament_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL COMMENT 'Captain ID who submitted the payment',
  `team_id` int(11) NOT NULL COMMENT 'The Active Team ID being registered',
  `game_id` int(11) NOT NULL COMMENT 'The specific game ID within the tournament (e.g., PUBG, Valorant)',
  `game_name` varchar(255) DEFAULT NULL,
  `selected_format` varchar(50) NOT NULL COMMENT 'The format selected: Solo, Duo, Squad, etc.',
  `amount_paid` decimal(10,2) NOT NULL COMMENT 'The exact entry fee amount paid',
  `slots_reserved` int(11) NOT NULL COMMENT 'The number of player slots covered by the fee (e.g., 4 for Squad)',
  `transaction_id` varchar(50) NOT NULL COMMENT 'The UPI UTR/Transaction ID submitted by the user (MUST be unique)',
  `status` enum('Payment Pending','Payment Verified','Payment Failed','Registered') NOT NULL DEFAULT 'Payment Pending' COMMENT 'Tracks the verification status',
  `submission_date` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Date and time the user submitted the UTR',
  `verification_date` datetime DEFAULT NULL COMMENT 'Date and time the admin verified the payment'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pending_registrations`
--

INSERT INTO `pending_registrations` (`registration_id`, `tournament_id`, `user_id`, `team_id`, `game_id`, `game_name`, `selected_format`, `amount_paid`, `slots_reserved`, `transaction_id`, `status`, `submission_date`, `verification_date`) VALUES
(1, 6, 2, 9, 1, '', 'Duo', '100.00', 2, '601578125285', 'Payment Verified', '2025-10-17 19:02:09', '2025-10-19 00:33:16'),
(2, 6, 2, 9, 3, 'Free Fire', 'Solo', '50.00', 1, '601578125287', 'Payment Verified', '2025-10-23 19:27:21', '2025-10-23 19:28:28'),
(3, 6, 5, 10, 1, NULL, 'Duo', '100.00', 2, 'DUO-UTR-7890123', 'Payment Verified', '2025-10-24 01:39:17', '2025-10-24 01:39:17'),
(4, 6, 7, 11, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A001', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(5, 6, 11, 12, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A002', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(6, 6, 15, 13, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A003', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(7, 6, 19, 14, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A004', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(8, 6, 23, 15, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A005', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(9, 6, 27, 16, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A006', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(10, 6, 31, 17, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A007', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(11, 6, 35, 18, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A008', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(12, 6, 39, 19, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A009', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(13, 6, 43, 20, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A010', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(14, 6, 47, 21, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A011', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(15, 6, 53, 22, 1, 'BGMI', 'Squad', '150.00', 4, 'UTR-SQD-A012', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(16, 6, 51, 0, 1, 'BGMI', 'Solo', '50.00', 1, 'UTR-SOLO-B013', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(17, 6, 52, 0, 1, 'BGMI', 'Solo', '50.00', 1, 'UTR-SOLO-B014', 'Payment Verified', '2025-10-24 15:54:37', '2025-10-24 15:54:37'),
(18, 16, 2, 9, 3, 'Free Fire', 'Duo', '1000.00', 2, '601578125786', 'Payment Pending', '2025-10-27 23:22:33', NULL),
(19, 17, 2, 9, 3, 'Free Fire', 'Duo', '100.00', 2, '601578125875', 'Payment Verified', '2025-10-28 10:51:22', '2025-10-28 10:51:42');

-- --------------------------------------------------------

--
-- Table structure for table `platform_settings`
--

CREATE TABLE `platform_settings` (
  `setting_id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `platform_settings`
--

INSERT INTO `platform_settings` (`setting_id`, `setting_key`, `setting_value`, `description`, `last_updated`) VALUES
(1, 'platform_upi_id', '7728868387@naviaxis', 'The primary UPI ID for receiving platform fees.', '2025-10-05 20:16:12'),
(2, 'platform_fee', '100', 'The fixed fee charged by SpotWon for creating a tournament.', '2025-10-05 20:16:12');

-- --------------------------------------------------------

--
-- Table structure for table `players_profile`
--

CREATE TABLE `players_profile` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `ign` varchar(50) DEFAULT NULL,
  `uid` varchar(50) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `game_preference` varchar(50) DEFAULT NULL,
  `avatar_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `players_profile`
--

INSERT INTO `players_profile` (`user_id`, `username`, `ign`, `uid`, `phone`, `game_preference`, `avatar_path`) VALUES
(2, 'sohinali', 'sufi_raazi', '', '', 'BGMI', NULL),
(3, 'ramzanali', 'sufi_ramjan', '7877579721', '7728868387', 'BGMI', 'uploads/avatars/3_avatar.jpeg'),
(5, 'CaptainDuo', 'The_Phantom_IGN', '88776655', '9911223344', 'BGMI', NULL),
(6, 'MemberDuo', 'Ghost_Rider_IGN', '99887766', '8811223344', 'BGMI', NULL),
(7, 'SquadCap_A', 'Alpha_Striker', '1000000007', '9900000007', 'BGMI', NULL),
(8, 'SquadMem_B', 'Bravo_Gunner', '1000000008', '9900000008', 'BGMI', NULL),
(9, 'SquadMem_C', 'Charlie_Snipe', '1000000009', '9900000009', 'BGMI', NULL),
(10, 'SquadMem_D', 'Delta_Rusher', '1000000010', '9900000010', 'BGMI', NULL),
(11, 'SquadCap_E', 'Echo_Master', '1000000011', '9900000011', 'BGMI', NULL),
(12, 'SquadMem_F', 'Foxtrot_Ace', '1000000012', '9900000012', 'BGMI', NULL),
(13, 'SquadMem_G', 'Gamma_Ghost', '1000000013', '9900000013', 'BGMI', NULL),
(14, 'SquadMem_H', 'Hotel_Killer', '1000000014', '9900000014', 'BGMI', NULL),
(15, 'SquadCap_I', 'India_Viper', '1000000015', '9900000015', 'BGMI', NULL),
(16, 'SquadMem_J', 'Juliett_Tank', '1000000016', '9900000016', 'BGMI', NULL),
(17, 'SquadMem_K', 'Kilo_Hawk', '1000000017', '9900000017', 'BGMI', NULL),
(18, 'SquadMem_L', 'Lima_Rogue', '1000000018', '9900000018', 'BGMI', NULL),
(19, 'SquadCap_M', 'Mike_Merc', '1000000019', '9900000019', 'BGMI', NULL),
(20, 'SquadMem_N', 'Nova_Blade', '1000000020', '9900000020', 'BGMI', NULL),
(21, 'SquadMem_O', 'Oscar_Snipe', '1000000021', '9900000021', 'BGMI', NULL),
(22, 'SquadMem_P', 'Papa_Rush', '1000000022', '9900000022', 'BGMI', NULL),
(23, 'SquadCap_Q', 'Quebec_Quake', '1000000023', '9900000023', 'BGMI', NULL),
(24, 'SquadMem_R', 'Romeo_Rider', '1000000024', '9900000024', 'BGMI', NULL),
(25, 'SquadMem_S', 'Sierra_Ghost', '1000000025', '9900000025', 'BGMI', NULL),
(26, 'SquadMem_T', 'Tango_Tank', '1000000026', '9900000026', 'BGMI', NULL),
(27, 'SquadCap_U', 'Uniform_Star', '1000000027', '9900000027', 'BGMI', NULL),
(28, 'SquadMem_V', 'Victor_Gunner', '1000000028', '9900000028', 'BGMI', NULL),
(29, 'SquadMem_W', 'Whiskey_Wolf', '1000000029', '9900000029', 'BGMI', NULL),
(30, 'SquadMem_X', 'Xray_Xpert', '1000000030', '9900000030', 'BGMI', NULL),
(31, 'SquadCap_Y', 'Yankee_Yeti', '1000000031', '9900000031', 'BGMI', NULL),
(32, 'SquadMem_Z', 'Zulu_Zapper', '1000000032', '9900000032', 'BGMI', NULL),
(33, 'SquadMem_A2', 'Ace_Pilot', '1000000033', '9900000033', 'BGMI', NULL),
(34, 'SquadMem_B2', 'Black_Shadow', '1000000034', '9900000034', 'BGMI', NULL),
(35, 'SquadCap_C2', 'Crimson_Crush', '1000000035', '9900000035', 'BGMI', NULL),
(36, 'SquadMem_D2', 'Digital_Drift', '1000000036', '9900000036', 'BGMI', NULL),
(37, 'SquadMem_E2', 'Echo_Element', '1000000037', '9900000037', 'BGMI', NULL),
(38, 'SquadMem_F2', 'Flame_Fighter', '1000000038', '9900000038', 'BGMI', NULL),
(39, 'SquadCap_G2', 'Gear_Grinder', '1000000039', '9900000039', 'BGMI', NULL),
(40, 'SquadMem_H2', 'Hero_Hunter', '1000000040', '9900000040', 'BGMI', NULL),
(41, 'SquadMem_I2', 'Iron_Vex', '1000000041', '9900000041', 'BGMI', NULL),
(42, 'SquadMem_J2', 'Jungle_Joker', '1000000042', '9900000042', 'BGMI', NULL),
(43, 'SquadCap_K2', 'King_Kobra', '1000000043', '9900000043', 'BGMI', NULL),
(44, 'SquadMem_L2', 'Laser_Lion', '1000000044', '9900000044', 'BGMI', NULL),
(45, 'SquadMem_M2', 'Mystic_Mad', '1000000045', '9900000045', 'BGMI', NULL),
(46, 'SquadMem_N2', 'Night_Ninja', '1000000046', '9900000046', 'BGMI', NULL),
(47, 'SquadCap_O2', 'Ocean_Outlaw', '1000000047', '9900000047', 'BGMI', NULL),
(48, 'SquadMem_P2', 'Pilot_Punch', '1000000048', '9900000048', 'BGMI', NULL),
(49, 'SquadMem_Q2', 'Quasar_Quest', '1000000049', '9900000049', 'BGMI', NULL),
(50, 'SquadMem_R2', 'Rage_Rider', '1000000050', '9900000050', 'BGMI', NULL),
(51, 'SoloPlayer_1', 'Solo_Spartan', '1000000051', '9900000051', 'BGMI', NULL),
(52, 'SoloPlayer_2', 'Solo_Shadow', '1000000052', '9900000052', 'BGMI', NULL),
(53, 'SquadCap_S2', 'Storm_Surge', '1000000053', '9900000053', 'BGMI', NULL),
(54, 'SquadMem_T2', 'Thunder_Bolt', '1000000054', '9900000054', 'BGMI', NULL),
(55, 'SquadMem_U2', 'Ultra_Unite', '1000000055', '9900000055', 'BGMI', NULL),
(56, 'SquadMem_V2', 'Viper_Venom', '1000000056', '9900000056', 'BGMI', NULL),
(58, 'singhsahab', 'singhji', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `registered_entries`
--

CREATE TABLE `registered_entries` (
  `id` int(11) NOT NULL,
  `registration_id` int(11) NOT NULL COMMENT 'Foreign key to pending_registrations table for audit trail.',
  `tournament_id` int(11) NOT NULL,
  `organizer_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL COMMENT 'ID of the Captain or Solo Player.',
  `team_id` int(11) DEFAULT NULL COMMENT 'ID of the Team (NULL for solo entries).',
  `format` varchar(50) NOT NULL COMMENT 'The format type of the entry (e.g., SOLO, SQUAD).',
  `slots` int(11) NOT NULL COMMENT 'Number of player slots reserved.',
  `entry_fee` decimal(10,2) NOT NULL COMMENT 'Final verified entry fee amount.',
  `registration_date` datetime NOT NULL COMMENT 'Timestamp when the entry was officially verified and registered.',
  `status` enum('REGISTERED','DISQUALIFIED','CANCELLED') NOT NULL DEFAULT 'REGISTERED' COMMENT 'Current status in the tournament.',
  `bracket_seed` int(11) DEFAULT NULL COMMENT 'Seeding number assigned for bracket creation.'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `registered_entries`
--

INSERT INTO `registered_entries` (`id`, `registration_id`, `tournament_id`, `organizer_id`, `user_id`, `team_id`, `format`, `slots`, `entry_fee`, `registration_date`, `status`, `bracket_seed`) VALUES
(20, 19, 17, 4, 2, 9, 'Duo', 2, '100.00', '2025-10-28 10:51:42', 'REGISTERED', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` int(11) UNSIGNED NOT NULL COMMENT 'Unique Ticket ID',
  `user_id` int(11) UNSIGNED DEFAULT NULL COMMENT 'Logged-in User ID (NULL if not logged in)',
  `sender_name` varchar(255) NOT NULL COMMENT 'Name provided in the form',
  `sender_email` varchar(255) NOT NULL COMMENT 'Email provided in the form',
  `message` text NOT NULL COMMENT 'The main support message content',
  `attachment_path` varchar(255) DEFAULT NULL COMMENT 'Path to the uploaded image/file',
  `status` enum('new','open','in_progress','closed') NOT NULL DEFAULT 'new' COMMENT 'Ticket status',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Timestamp of creation'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Stores customer support queries and attachments';

--
-- Dumping data for table `support_tickets`
--

INSERT INTO `support_tickets` (`id`, `user_id`, `sender_name`, `sender_email`, `message`, `attachment_path`, `status`, `created_at`) VALUES
(1, NULL, 'sohin', 'mohintravels7575@gmail.com', 'hello world', NULL, 'new', '2025-10-28 06:32:33'),
(2, NULL, 'mohin', 'mohin@gmail.com', 'hello i have a issue', NULL, 'open', '2025-10-28 06:42:34'),
(3, NULL, 'mom', 'mom@gmail.com', 'hello mom', NULL, 'new', '2025-10-28 07:26:54'),
(4, NULL, 'mom', 'mom@gmail.com', 'hello mom', NULL, 'new', '2025-10-28 07:29:08'),
(5, NULL, 'papa', 'dad@gmail.com', 'hello papa', NULL, 'new', '2025-10-28 07:31:42'),
(6, NULL, 'dadi', 'dadi@gmail.com', 'hello world', NULL, 'new', '2025-10-28 07:38:36'),
(7, NULL, 'mom', 'hello@gmail.com', 'hvdjhvj', NULL, 'new', '2025-10-28 07:42:34'),
(8, NULL, 'mom', 'kidsnetwork7575@gmail.com', 'heloo', NULL, 'new', '2025-10-28 07:51:37');

-- --------------------------------------------------------

--
-- Table structure for table `team`
--

CREATE TABLE `team` (
  `team_id` int(11) NOT NULL,
  `team_name` varchar(50) NOT NULL,
  `captain_user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `team`
--

INSERT INTO `team` (`team_id`, `team_name`, `captain_user_id`) VALUES
(9, 'natwarlaal', 2),
(10, 'Test Duo Titans', 5),
(11, 'Team Alpha Strike', 7),
(12, 'Team Echo Force', 11),
(13, 'Team India Vipers', 15),
(14, 'Team Mike Mercs', 19),
(15, 'Team Quebec Quakes', 23),
(16, 'Team Uniform Unit', 27),
(17, 'Team Yankee Zappers', 31),
(18, 'Team Crimson Drill', 35),
(19, 'Team Gear Grinders', 39),
(20, 'Team King Cobra', 43),
(21, 'Team Ocean Hunters', 47),
(22, 'Team Storm Surge', 53);

-- --------------------------------------------------------

--
-- Table structure for table `team_formats`
--

CREATE TABLE `team_formats` (
  `format_name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `team_formats`
--

INSERT INTO `team_formats` (`format_name`, `description`) VALUES
('Duo', NULL),
('Solo', NULL),
('Squad', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `team_invitations`
--

CREATE TABLE `team_invitations` (
  `invitation_id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `sender_user_id` int(11) NOT NULL COMMENT 'The captain who sent the invite',
  `receiver_user_id` int(11) NOT NULL COMMENT 'The player invited',
  `token` varchar(60) NOT NULL,
  `status` enum('Pending','Accepted','Rejected','Revoked') NOT NULL DEFAULT 'Pending',
  `invited_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `team_invitations`
--

INSERT INTO `team_invitations` (`invitation_id`, `team_id`, `sender_user_id`, `receiver_user_id`, `token`, `status`, `invited_at`) VALUES
(4, 9, 2, 3, '1591e11ee4fe7e4a799f8f126addf4d67309926a', 'Accepted', '2025-10-17 17:33:22');

-- --------------------------------------------------------

--
-- Table structure for table `team_members`
--

CREATE TABLE `team_members` (
  `member_id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `is_captain` tinyint(1) NOT NULL DEFAULT 0,
  `joined_at` datetime DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `team_members`
--

INSERT INTO `team_members` (`member_id`, `team_id`, `user_id`, `is_captain`, `joined_at`, `is_active`) VALUES
(13, 9, 2, 1, '2025-10-17 17:32:17', 1),
(16, 9, 3, 0, '2025-10-17 18:02:44', 0),
(17, 10, 5, 1, '2025-10-24 01:39:17', 1),
(18, 10, 6, 0, '2025-10-24 01:39:17', 1),
(19, 11, 7, 1, '2025-10-24 15:54:37', 1),
(20, 11, 8, 0, '2025-10-24 15:54:37', 1),
(21, 11, 9, 0, '2025-10-24 15:54:37', 1),
(22, 11, 10, 0, '2025-10-24 15:54:37', 1),
(23, 12, 11, 1, '2025-10-24 15:54:37', 1),
(24, 12, 12, 0, '2025-10-24 15:54:37', 1),
(25, 12, 13, 0, '2025-10-24 15:54:37', 1),
(26, 12, 14, 0, '2025-10-24 15:54:37', 1),
(27, 13, 15, 1, '2025-10-24 15:54:37', 1),
(28, 13, 16, 0, '2025-10-24 15:54:37', 1),
(29, 13, 17, 0, '2025-10-24 15:54:37', 1),
(30, 13, 18, 0, '2025-10-24 15:54:37', 1),
(31, 14, 19, 1, '2025-10-24 15:54:37', 1),
(32, 14, 20, 0, '2025-10-24 15:54:37', 1),
(33, 14, 21, 0, '2025-10-24 15:54:37', 1),
(34, 14, 22, 0, '2025-10-24 15:54:37', 1),
(35, 15, 23, 1, '2025-10-24 15:54:37', 1),
(36, 15, 24, 0, '2025-10-24 15:54:37', 1),
(37, 15, 25, 0, '2025-10-24 15:54:37', 1),
(38, 15, 26, 0, '2025-10-24 15:54:37', 1),
(39, 16, 27, 1, '2025-10-24 15:54:37', 1),
(40, 16, 28, 0, '2025-10-24 15:54:37', 1),
(41, 16, 29, 0, '2025-10-24 15:54:37', 1),
(42, 16, 30, 0, '2025-10-24 15:54:37', 1),
(43, 17, 31, 1, '2025-10-24 15:54:37', 1),
(44, 17, 32, 0, '2025-10-24 15:54:37', 1),
(45, 17, 33, 0, '2025-10-24 15:54:37', 1),
(46, 17, 34, 0, '2025-10-24 15:54:37', 1),
(47, 18, 35, 1, '2025-10-24 15:54:37', 1),
(48, 18, 36, 0, '2025-10-24 15:54:37', 1),
(49, 18, 37, 0, '2025-10-24 15:54:37', 1),
(50, 18, 38, 0, '2025-10-24 15:54:37', 1),
(51, 19, 39, 1, '2025-10-24 15:54:37', 1),
(52, 19, 40, 0, '2025-10-24 15:54:37', 1),
(53, 19, 41, 0, '2025-10-24 15:54:37', 1),
(54, 19, 42, 0, '2025-10-24 15:54:37', 1),
(55, 20, 43, 1, '2025-10-24 15:54:37', 1),
(56, 20, 44, 0, '2025-10-24 15:54:37', 1),
(57, 20, 45, 0, '2025-10-24 15:54:37', 1),
(58, 20, 46, 0, '2025-10-24 15:54:37', 1),
(59, 21, 47, 1, '2025-10-24 15:54:37', 1),
(60, 21, 48, 0, '2025-10-24 15:54:37', 1),
(61, 21, 49, 0, '2025-10-24 15:54:37', 1),
(62, 21, 50, 0, '2025-10-24 15:54:37', 1),
(63, 22, 53, 1, '2025-10-24 15:54:37', 1),
(64, 22, 54, 0, '2025-10-24 15:54:37', 1),
(65, 22, 55, 0, '2025-10-24 15:54:37', 1),
(66, 22, 56, 0, '2025-10-24 15:54:37', 1);

-- --------------------------------------------------------

--
-- Table structure for table `tournaments`
--

CREATE TABLE `tournaments` (
  `tournament_id` int(11) NOT NULL,
  `organizer_user_id` int(11) NOT NULL,
  `tournament_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `max_teams` int(11) NOT NULL,
  `entry_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `prize_pool` decimal(10,2) NOT NULL DEFAULT 0.00,
  `start_date` date NOT NULL,
  `registration_deadline` date NOT NULL,
  `status` enum('Pending','Open','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `tournament_banner_url` varchar(255) DEFAULT NULL,
  `slug` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tournaments`
--

INSERT INTO `tournaments` (`tournament_id`, `organizer_user_id`, `tournament_name`, `description`, `max_teams`, `entry_fee`, `prize_pool`, `start_date`, `registration_deadline`, `status`, `created_at`, `tournament_banner_url`, `slug`) VALUES
(11, 1, 'hello world', 'ldld', 32, '500.00', '5000.00', '2025-10-20', '2025-11-07', 'Open', '2025-10-18 16:52:37', 'uploads/banners/banner_68fa9840d5136.jpeg', 'hello-world'),
(14, 4, 'hello_brother', '', 32, '500.00', '50000.00', '2025-10-27', '2025-10-29', 'Open', '2025-10-27 12:31:03', 'uploads/tournament_banners/hello-brother-1761584463.png', 'hello-brother'),
(16, 2, 'hello wolrd', 'hello', 32, '500.00', '50000.00', '2025-10-29', '2025-10-31', 'Open', '2025-10-27 13:21:41', 'uploads/tournament_banners/hello-wolrd-1761587501.png', 'hello-wolrd'),
(17, 4, 'arihant jaian', 'excellent', 32, '50.00', '50000.00', '2025-10-29', '2025-10-30', 'Open', '2025-10-28 00:49:11', 'uploads/tournament_banners/arihant-jaian-1761628751.png', 'arihant-jaian');

-- --------------------------------------------------------

--
-- Table structure for table `tournament_formats`
--

CREATE TABLE `tournament_formats` (
  `tournament_id` int(11) NOT NULL,
  `format_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tournament_formats`
--

INSERT INTO `tournament_formats` (`tournament_id`, `format_name`) VALUES
(14, 'Squad'),
(16, 'Duo'),
(16, 'Solo'),
(17, 'Duo'),
(17, 'Solo'),
(17, 'Squad');

-- --------------------------------------------------------

--
-- Table structure for table `tournament_games`
--

CREATE TABLE `tournament_games` (
  `tournament_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tournament_games`
--

INSERT INTO `tournament_games` (`tournament_id`, `game_id`) VALUES
(11, 1),
(11, 3),
(14, 2),
(16, 1),
(16, 3),
(17, 1),
(17, 3);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','organizer','player') NOT NULL,
  `status` enum('active','pending','rejected','deactivated') NOT NULL DEFAULT 'pending',
  `registration_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `role`, `status`, `registration_date`) VALUES
(1, 'kidsnetwork7575@gmail.com', '$2y$10$2TA2NVpChGKapyWMD/IB6ud3PlKoPxe0QbtF4TWx6AWFTzRAlK/e.', 'organizer', 'active', '2025-10-07 07:09:26'),
(2, 'admin@gmail.com', '$2y$10$RZAueMQhVImZNdqDeHDiSeitssD7UNf8VlAa2mfjTigRKKccIlnJ6', 'player', 'active', '2025-10-07 09:00:09'),
(3, 'ramjan@gmail.com', '$2y$10$JiSnGgiOYKCtjG/YWx3QzeWIYjVKE7N/HDILJxRm35mbHz3DgdV9m', 'player', 'active', '2025-10-13 17:38:09'),
(4, 'rahul@gmail.com', '$2y$10$2fiGt0jbcTqgFfWhGE0YNuPnVrQKa.BtvTzprdZn.sGNBgpel4Ycu', 'organizer', 'active', '2025-10-15 18:53:50'),
(5, 'captain.duo@tms.com', '$2y$10$2fiGt0jbcTqgFfWhGE0YNuPnVrQKa.BtvTzprdZn.sG...', 'player', 'active', '2025-10-23 20:08:16'),
(6, 'member.duo@tms.com', '$2y$10$2fiGt0jbcTqgFfWhGE0YNuPnVrQKa.BtvTzprdZn.sG...', 'player', 'active', '2025-10-23 20:08:16'),
(7, 'p007@tms.com', '$2y$10$hashedp007', 'player', 'active', '2025-10-24 10:24:36'),
(8, 'p008@tms.com', '$2y$10$hashedp008', 'player', 'active', '2025-10-24 10:24:36'),
(9, 'p009@tms.com', '$2y$10$hashedp009', 'player', 'active', '2025-10-24 10:24:36'),
(10, 'p010@tms.com', '$2y$10$hashedp010', 'player', 'active', '2025-10-24 10:24:36'),
(11, 'p011@tms.com', '$2y$10$hashedp011', 'player', 'active', '2025-10-24 10:24:36'),
(12, 'p012@tms.com', '$2y$10$hashedp012', 'player', 'active', '2025-10-24 10:24:36'),
(13, 'p013@tms.com', '$2y$10$hashedp013', 'player', 'active', '2025-10-24 10:24:36'),
(14, 'p014@tms.com', '$2y$10$hashedp014', 'player', 'active', '2025-10-24 10:24:36'),
(15, 'p015@tms.com', '$2y$10$hashedp015', 'player', 'active', '2025-10-24 10:24:36'),
(16, 'p016@tms.com', '$2y$10$hashedp016', 'player', 'active', '2025-10-24 10:24:36'),
(17, 'p017@tms.com', '$2y$10$hashedp017', 'player', 'active', '2025-10-24 10:24:36'),
(18, 'p018@tms.com', '$2y$10$hashedp018', 'player', 'active', '2025-10-24 10:24:36'),
(19, 'p019@tms.com', '$2y$10$hashedp019', 'player', 'active', '2025-10-24 10:24:36'),
(20, 'p020@tms.com', '$2y$10$hashedp020', 'player', 'active', '2025-10-24 10:24:36'),
(21, 'p021@tms.com', '$2y$10$hashedp021', 'player', 'active', '2025-10-24 10:24:36'),
(22, 'p022@tms.com', '$2y$10$hashedp022', 'player', 'active', '2025-10-24 10:24:36'),
(23, 'p023@tms.com', '$2y$10$hashedp023', 'player', 'active', '2025-10-24 10:24:36'),
(24, 'p024@tms.com', '$2y$10$hashedp024', 'player', 'active', '2025-10-24 10:24:36'),
(25, 'p025@tms.com', '$2y$10$hashedp025', 'player', 'active', '2025-10-24 10:24:36'),
(26, 'p026@tms.com', '$2y$10$hashedp026', 'player', 'active', '2025-10-24 10:24:36'),
(27, 'p027@tms.com', '$2y$10$hashedp027', 'player', 'active', '2025-10-24 10:24:36'),
(28, 'p028@tms.com', '$2y$10$hashedp028', 'player', 'active', '2025-10-24 10:24:36'),
(29, 'p029@tms.com', '$2y$10$hashedp029', 'player', 'active', '2025-10-24 10:24:36'),
(30, 'p030@tms.com', '$2y$10$hashedp030', 'player', 'active', '2025-10-24 10:24:36'),
(31, 'p031@tms.com', '$2y$10$hashedp031', 'player', 'active', '2025-10-24 10:24:36'),
(32, 'p032@tms.com', '$2y$10$hashedp032', 'player', 'active', '2025-10-24 10:24:36'),
(33, 'p033@tms.com', '$2y$10$hashedp033', 'player', 'active', '2025-10-24 10:24:36'),
(34, 'p034@tms.com', '$2y$10$hashedp034', 'player', 'active', '2025-10-24 10:24:36'),
(35, 'p035@tms.com', '$2y$10$hashedp035', 'player', 'active', '2025-10-24 10:24:36'),
(36, 'p036@tms.com', '$2y$10$hashedp036', 'player', 'active', '2025-10-24 10:24:36'),
(37, 'p037@tms.com', '$2y$10$hashedp037', 'player', 'active', '2025-10-24 10:24:36'),
(38, 'p038@tms.com', '$2y$10$hashedp038', 'player', 'active', '2025-10-24 10:24:36'),
(39, 'p039@tms.com', '$2y$10$hashedp039', 'player', 'active', '2025-10-24 10:24:36'),
(40, 'p040@tms.com', '$2y$10$hashedp040', 'player', 'active', '2025-10-24 10:24:36'),
(41, 'p041@tms.com', '$2y$10$hashedp041', 'player', 'active', '2025-10-24 10:24:36'),
(42, 'p042@tms.com', '$2y$10$hashedp042', 'player', 'active', '2025-10-24 10:24:36'),
(43, 'p043@tms.com', '$2y$10$hashedp043', 'player', 'active', '2025-10-24 10:24:36'),
(44, 'p044@tms.com', '$2y$10$hashedp044', 'player', 'active', '2025-10-24 10:24:36'),
(45, 'p045@tms.com', '$2y$10$hashedp045', 'player', 'active', '2025-10-24 10:24:36'),
(46, 'p046@tms.com', '$2y$10$hashedp046', 'player', 'active', '2025-10-24 10:24:36'),
(47, 'p047@tms.com', '$2y$10$hashedp047', 'player', 'active', '2025-10-24 10:24:36'),
(48, 'p048@tms.com', '$2y$10$hashedp048', 'player', 'active', '2025-10-24 10:24:36'),
(49, 'p049@tms.com', '$2y$10$hashedp049', 'player', 'active', '2025-10-24 10:24:36'),
(50, 'p050@tms.com', '$2y$10$hashedp050', 'player', 'active', '2025-10-24 10:24:36'),
(51, 'p051@tms.com', '$2y$10$hashedp051', 'player', 'active', '2025-10-24 10:24:36'),
(52, 'p052@tms.com', '$2y$10$hashedp052', 'player', 'active', '2025-10-24 10:24:36'),
(53, 'p053@tms.com', '$2y$10$hashedp053', 'player', 'active', '2025-10-24 10:24:36'),
(54, 'p054@tms.com', '$2y$10$hashedp054', 'player', 'active', '2025-10-24 10:24:36'),
(55, 'p055@tms.com', '$2y$10$hashedp055', 'player', 'active', '2025-10-24 10:24:36'),
(56, 'p056@tms.com', '$2y$10$hashedp056', 'player', 'active', '2025-10-24 10:24:36'),
(58, 'singhshahab@gmail.com', '$2y$10$9PHgnb1jKBxlZ6dT8R9AJeBLmsaBpZqCy.OyAl8GDGceJQrjBXXpC', 'player', 'active', '2025-10-27 11:53:19');

-- --------------------------------------------------------

--
-- Table structure for table `user_notifications_status`
--

CREATE TABLE `user_notifications_status` (
  `id` int(11) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `notification_id` int(11) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_notifications_status`
--

INSERT INTO `user_notifications_status` (`id`, `user_id`, `notification_id`, `is_read`, `read_at`, `created_at`) VALUES
(1, 2, 4, 1, NULL, '2025-10-28 05:23:25'),
(2, 3, 4, 0, NULL, '2025-10-28 05:23:25'),
(3, 2, 5, 1, NULL, '2025-10-28 05:34:17'),
(4, 3, 5, 0, NULL, '2025-10-28 05:34:17'),
(5, 2, 6, 1, NULL, '2025-10-28 05:57:54'),
(6, 3, 6, 0, NULL, '2025-10-28 05:57:54'),
(7, 5, 6, 0, NULL, '2025-10-28 05:57:54'),
(8, 6, 6, 0, NULL, '2025-10-28 05:57:54'),
(9, 7, 6, 0, NULL, '2025-10-28 05:57:54'),
(10, 8, 6, 0, NULL, '2025-10-28 05:57:54'),
(11, 9, 6, 0, NULL, '2025-10-28 05:57:54'),
(12, 10, 6, 0, NULL, '2025-10-28 05:57:54'),
(13, 11, 6, 0, NULL, '2025-10-28 05:57:54'),
(14, 12, 6, 0, NULL, '2025-10-28 05:57:54'),
(15, 13, 6, 0, NULL, '2025-10-28 05:57:54'),
(16, 14, 6, 0, NULL, '2025-10-28 05:57:54'),
(17, 15, 6, 0, NULL, '2025-10-28 05:57:54'),
(18, 16, 6, 0, NULL, '2025-10-28 05:57:54'),
(19, 17, 6, 0, NULL, '2025-10-28 05:57:54'),
(20, 18, 6, 0, NULL, '2025-10-28 05:57:54'),
(21, 19, 6, 0, NULL, '2025-10-28 05:57:54'),
(22, 20, 6, 0, NULL, '2025-10-28 05:57:54'),
(23, 21, 6, 0, NULL, '2025-10-28 05:57:54'),
(24, 22, 6, 0, NULL, '2025-10-28 05:57:54'),
(25, 23, 6, 0, NULL, '2025-10-28 05:57:54'),
(26, 24, 6, 0, NULL, '2025-10-28 05:57:54'),
(27, 25, 6, 0, NULL, '2025-10-28 05:57:54'),
(28, 26, 6, 0, NULL, '2025-10-28 05:57:54'),
(29, 27, 6, 0, NULL, '2025-10-28 05:57:54'),
(30, 28, 6, 0, NULL, '2025-10-28 05:57:54'),
(31, 29, 6, 0, NULL, '2025-10-28 05:57:54'),
(32, 30, 6, 0, NULL, '2025-10-28 05:57:54'),
(33, 31, 6, 0, NULL, '2025-10-28 05:57:54'),
(34, 32, 6, 0, NULL, '2025-10-28 05:57:54'),
(35, 33, 6, 0, NULL, '2025-10-28 05:57:54'),
(36, 34, 6, 0, NULL, '2025-10-28 05:57:54'),
(37, 35, 6, 0, NULL, '2025-10-28 05:57:54'),
(38, 36, 6, 0, NULL, '2025-10-28 05:57:54'),
(39, 37, 6, 0, NULL, '2025-10-28 05:57:54'),
(40, 38, 6, 0, NULL, '2025-10-28 05:57:54'),
(41, 39, 6, 0, NULL, '2025-10-28 05:57:54'),
(42, 40, 6, 0, NULL, '2025-10-28 05:57:54'),
(43, 41, 6, 0, NULL, '2025-10-28 05:57:54'),
(44, 42, 6, 0, NULL, '2025-10-28 05:57:54'),
(45, 43, 6, 0, NULL, '2025-10-28 05:57:54'),
(46, 44, 6, 0, NULL, '2025-10-28 05:57:54'),
(47, 45, 6, 0, NULL, '2025-10-28 05:57:54'),
(48, 46, 6, 0, NULL, '2025-10-28 05:57:54'),
(49, 47, 6, 0, NULL, '2025-10-28 05:57:54'),
(50, 48, 6, 0, NULL, '2025-10-28 05:57:54'),
(51, 49, 6, 0, NULL, '2025-10-28 05:57:54'),
(52, 50, 6, 0, NULL, '2025-10-28 05:57:54'),
(53, 51, 6, 0, NULL, '2025-10-28 05:57:54'),
(54, 52, 6, 0, NULL, '2025-10-28 05:57:54'),
(55, 53, 6, 0, NULL, '2025-10-28 05:57:54'),
(56, 54, 6, 0, NULL, '2025-10-28 05:57:54'),
(57, 55, 6, 0, NULL, '2025-10-28 05:57:54'),
(58, 56, 6, 0, NULL, '2025-10-28 05:57:54'),
(59, 58, 6, 0, NULL, '2025-10-28 05:57:54'),
(60, 1, 7, 0, NULL, '2025-10-28 06:09:32'),
(61, 2, 7, 1, NULL, '2025-10-28 06:09:32'),
(62, 3, 7, 0, NULL, '2025-10-28 06:09:32'),
(63, 4, 7, 1, NULL, '2025-10-28 06:09:32'),
(64, 5, 7, 0, NULL, '2025-10-28 06:09:32'),
(65, 6, 7, 0, NULL, '2025-10-28 06:09:32'),
(66, 7, 7, 0, NULL, '2025-10-28 06:09:32'),
(67, 8, 7, 0, NULL, '2025-10-28 06:09:32'),
(68, 9, 7, 0, NULL, '2025-10-28 06:09:32'),
(69, 10, 7, 0, NULL, '2025-10-28 06:09:32'),
(70, 11, 7, 0, NULL, '2025-10-28 06:09:32'),
(71, 12, 7, 0, NULL, '2025-10-28 06:09:32'),
(72, 13, 7, 0, NULL, '2025-10-28 06:09:32'),
(73, 14, 7, 0, NULL, '2025-10-28 06:09:32'),
(74, 15, 7, 0, NULL, '2025-10-28 06:09:32'),
(75, 16, 7, 0, NULL, '2025-10-28 06:09:32'),
(76, 17, 7, 0, NULL, '2025-10-28 06:09:32'),
(77, 18, 7, 0, NULL, '2025-10-28 06:09:32'),
(78, 19, 7, 0, NULL, '2025-10-28 06:09:32'),
(79, 20, 7, 0, NULL, '2025-10-28 06:09:32'),
(80, 21, 7, 0, NULL, '2025-10-28 06:09:32'),
(81, 22, 7, 0, NULL, '2025-10-28 06:09:32'),
(82, 23, 7, 0, NULL, '2025-10-28 06:09:32'),
(83, 24, 7, 0, NULL, '2025-10-28 06:09:32'),
(84, 25, 7, 0, NULL, '2025-10-28 06:09:32'),
(85, 26, 7, 0, NULL, '2025-10-28 06:09:32'),
(86, 27, 7, 0, NULL, '2025-10-28 06:09:32'),
(87, 28, 7, 0, NULL, '2025-10-28 06:09:32'),
(88, 29, 7, 0, NULL, '2025-10-28 06:09:32'),
(89, 30, 7, 0, NULL, '2025-10-28 06:09:32'),
(90, 31, 7, 0, NULL, '2025-10-28 06:09:32'),
(91, 32, 7, 0, NULL, '2025-10-28 06:09:32'),
(92, 33, 7, 0, NULL, '2025-10-28 06:09:32'),
(93, 34, 7, 0, NULL, '2025-10-28 06:09:32'),
(94, 35, 7, 0, NULL, '2025-10-28 06:09:32'),
(95, 36, 7, 0, NULL, '2025-10-28 06:09:32'),
(96, 37, 7, 0, NULL, '2025-10-28 06:09:32'),
(97, 38, 7, 0, NULL, '2025-10-28 06:09:32'),
(98, 39, 7, 0, NULL, '2025-10-28 06:09:32'),
(99, 40, 7, 0, NULL, '2025-10-28 06:09:32'),
(100, 41, 7, 0, NULL, '2025-10-28 06:09:32'),
(101, 42, 7, 0, NULL, '2025-10-28 06:09:32'),
(102, 43, 7, 0, NULL, '2025-10-28 06:09:32'),
(103, 44, 7, 0, NULL, '2025-10-28 06:09:32'),
(104, 45, 7, 0, NULL, '2025-10-28 06:09:32'),
(105, 46, 7, 0, NULL, '2025-10-28 06:09:32'),
(106, 47, 7, 0, NULL, '2025-10-28 06:09:32'),
(107, 48, 7, 0, NULL, '2025-10-28 06:09:32'),
(108, 49, 7, 0, NULL, '2025-10-28 06:09:32'),
(109, 50, 7, 0, NULL, '2025-10-28 06:09:32'),
(110, 51, 7, 0, NULL, '2025-10-28 06:09:32'),
(111, 52, 7, 0, NULL, '2025-10-28 06:09:32'),
(112, 53, 7, 0, NULL, '2025-10-28 06:09:32'),
(113, 54, 7, 0, NULL, '2025-10-28 06:09:32'),
(114, 55, 7, 0, NULL, '2025-10-28 06:09:32'),
(115, 56, 7, 0, NULL, '2025-10-28 06:09:32'),
(116, 58, 7, 0, NULL, '2025-10-28 06:09:32');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_profiles`
--
ALTER TABLE `admin_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `admin_requests`
--
ALTER TABLE `admin_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `games`
--
ALTER TABLE `games`
  ADD PRIMARY KEY (`game_id`),
  ADD UNIQUE KEY `game_name` (`game_name`);

--
-- Indexes for table `matches`
--
ALTER TABLE `matches`
  ADD PRIMARY KEY (`match_id`),
  ADD KEY `tournament_id` (`tournament_id`),
  ADD KEY `team_a_id` (`team_a_id`),
  ADD KEY `team_b_id` (`team_b_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `related_tournament_id` (`related_tournament_id`);

--
-- Indexes for table `organizer_profiles`
--
ALTER TABLE `organizer_profiles`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `pending_registrations`
--
ALTER TABLE `pending_registrations`
  ADD PRIMARY KEY (`registration_id`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`);

--
-- Indexes for table `platform_settings`
--
ALTER TABLE `platform_settings`
  ADD PRIMARY KEY (`setting_id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `players_profile`
--
ALTER TABLE `players_profile`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `ign` (`ign`),
  ADD UNIQUE KEY `uid` (`uid`);

--
-- Indexes for table `registered_entries`
--
ALTER TABLE `registered_entries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `registration_id` (`registration_id`),
  ADD KEY `tournament_id` (`tournament_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `team_id` (`team_id`),
  ADD KEY `registered_entries_ibfk_3` (`organizer_id`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_user_id` (`user_id`);

--
-- Indexes for table `team`
--
ALTER TABLE `team`
  ADD PRIMARY KEY (`team_id`),
  ADD UNIQUE KEY `team_name` (`team_name`),
  ADD KEY `captain_user_id` (`captain_user_id`);

--
-- Indexes for table `team_formats`
--
ALTER TABLE `team_formats`
  ADD PRIMARY KEY (`format_name`);

--
-- Indexes for table `team_invitations`
--
ALTER TABLE `team_invitations`
  ADD PRIMARY KEY (`invitation_id`),
  ADD UNIQUE KEY `team_id` (`team_id`,`receiver_user_id`),
  ADD KEY `sender_user_id` (`sender_user_id`),
  ADD KEY `receiver_user_id` (`receiver_user_id`);

--
-- Indexes for table `team_members`
--
ALTER TABLE `team_members`
  ADD PRIMARY KEY (`member_id`),
  ADD UNIQUE KEY `team_id` (`team_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `tournaments`
--
ALTER TABLE `tournaments`
  ADD PRIMARY KEY (`tournament_id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `tournaments_ibfk_1` (`organizer_user_id`);

--
-- Indexes for table `tournament_formats`
--
ALTER TABLE `tournament_formats`
  ADD KEY `tournament_id` (`tournament_id`);

--
-- Indexes for table `tournament_games`
--
ALTER TABLE `tournament_games`
  ADD PRIMARY KEY (`tournament_id`,`game_id`),
  ADD KEY `game_id` (`game_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_notifications_status`
--
ALTER TABLE `user_notifications_status`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_notification` (`user_id`,`notification_id`),
  ADD KEY `notification_id` (`notification_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_profiles`
--
ALTER TABLE `admin_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admin_requests`
--
ALTER TABLE `admin_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `games`
--
ALTER TABLE `games`
  MODIFY `game_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `matches`
--
ALTER TABLE `matches`
  MODIFY `match_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pending_registrations`
--
ALTER TABLE `pending_registrations`
  MODIFY `registration_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `platform_settings`
--
ALTER TABLE `platform_settings`
  MODIFY `setting_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `registered_entries`
--
ALTER TABLE `registered_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Unique Ticket ID', AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `team`
--
ALTER TABLE `team`
  MODIFY `team_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `team_invitations`
--
ALTER TABLE `team_invitations`
  MODIFY `invitation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `team_members`
--
ALTER TABLE `team_members`
  MODIFY `member_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- AUTO_INCREMENT for table `tournaments`
--
ALTER TABLE `tournaments`
  MODIFY `tournament_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `user_notifications_status`
--
ALTER TABLE `user_notifications_status`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=117;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `matches`
--
ALTER TABLE `matches`
  ADD CONSTRAINT `matches_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`tournament_id`),
  ADD CONSTRAINT `matches_ibfk_2` FOREIGN KEY (`team_a_id`) REFERENCES `team` (`team_id`),
  ADD CONSTRAINT `matches_ibfk_3` FOREIGN KEY (`team_b_id`) REFERENCES `team` (`team_id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`related_tournament_id`) REFERENCES `tournaments` (`tournament_id`) ON DELETE SET NULL;

--
-- Constraints for table `organizer_profiles`
--
ALTER TABLE `organizer_profiles`
  ADD CONSTRAINT `organizer_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `players_profile`
--
ALTER TABLE `players_profile`
  ADD CONSTRAINT `players_profile_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `registered_entries`
--
ALTER TABLE `registered_entries`
  ADD CONSTRAINT `registered_entries_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `pending_registrations` (`registration_id`),
  ADD CONSTRAINT `registered_entries_ibfk_2` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`tournament_id`),
  ADD CONSTRAINT `registered_entries_ibfk_3` FOREIGN KEY (`organizer_id`) REFERENCES `organizer_profiles` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `registered_entries_ibfk_4` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `registered_entries_ibfk_5` FOREIGN KEY (`team_id`) REFERENCES `team` (`team_id`);

--
-- Constraints for table `team_invitations`
--
ALTER TABLE `team_invitations`
  ADD CONSTRAINT `team_invitations_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `team` (`team_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `team_invitations_ibfk_2` FOREIGN KEY (`sender_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `team_invitations_ibfk_3` FOREIGN KEY (`receiver_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `team_members`
--
ALTER TABLE `team_members`
  ADD CONSTRAINT `team_members_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `team` (`team_id`),
  ADD CONSTRAINT `team_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `tournaments`
--
ALTER TABLE `tournaments`
  ADD CONSTRAINT `tournaments_ibfk_1` FOREIGN KEY (`organizer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tournament_formats`
--
ALTER TABLE `tournament_formats`
  ADD CONSTRAINT `tournament_formats_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`tournament_id`);

--
-- Constraints for table `tournament_games`
--
ALTER TABLE `tournament_games`
  ADD CONSTRAINT `tournament_games_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`tournament_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tournament_games_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`game_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_notifications_status`
--
ALTER TABLE `user_notifications_status`
  ADD CONSTRAINT `user_notifications_status_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_notifications_status_ibfk_2` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`notification_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
