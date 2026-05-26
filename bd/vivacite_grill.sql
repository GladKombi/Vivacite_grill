-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 13, 2026 at 03:46 PM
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
-- Database: `vivacite_grill`
--

-- --------------------------------------------------------

--
-- Table structure for table `avis_clients`
--

CREATE TABLE `avis_clients` (
  `id` int(11) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `commande_id` int(11) DEFAULT NULL,
  `note` decimal(2,1) NOT NULL COMMENT 'Note de 1 à 5',
  `commentaire` text DEFAULT NULL,
  `statut` enum('en_attente','approuve','rejete','rependu') DEFAULT 'en_attente',
  `date_avis` datetime DEFAULT current_timestamp(),
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `caisses_transactions`
--

CREATE TABLE `caisses_transactions` (
  `id` int(11) NOT NULL,
  `type` enum('recette','depense') NOT NULL,
  `libelle` varchar(255) NOT NULL,
  `montant` decimal(10,2) NOT NULL,
  `date_transaction` datetime DEFAULT current_timestamp(),
  `employe_id` int(11) DEFAULT NULL,
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `caisses_transactions`
--

INSERT INTO `caisses_transactions` (`id`, `type`, `libelle`, `montant`, `date_transaction`, `employe_id`, `delete`, `created_at`, `updated_at`) VALUES
(1, 'recette', 'Paiement commande #1', 5000.00, '2026-05-08 14:08:00', NULL, 0, '2026-05-08 14:08:00', '2026-05-08 14:08:00'),
(2, 'depense', 'achat courant', 500.00, '2026-05-08 14:44:50', NULL, 0, '2026-05-08 14:44:50', '2026-05-08 14:44:50'),
(3, 'recette', 'Paiement commande #3', 5000.00, '2026-05-08 15:36:36', NULL, 0, '2026-05-08 15:36:36', '2026-05-08 15:36:36'),
(4, 'recette', 'Paiement livraison - Cde #5', 5500.00, '2026-05-10 17:51:38', 3, 0, '2026-05-10 17:51:38', '2026-05-10 17:51:38'),
(5, 'recette', 'sddzd', 500.00, '2026-05-10 18:07:59', NULL, 0, '2026-05-10 18:07:59', '2026-05-10 18:07:59'),
(6, 'recette', 'Paiement livraison - Cde #7', 3999.98, '2026-05-11 10:50:53', 3, 0, '2026-05-11 10:50:53', '2026-05-11 10:50:53'),
(7, 'recette', 'Paiement livraison - Cde #8', 2999.98, '2026-05-11 13:39:16', 3, 0, '2026-05-11 13:39:16', '2026-05-11 13:39:16'),
(8, 'recette', 'Paiement livraison - Cde #9', 2499.98, '2026-05-11 14:07:14', 3, 0, '2026-05-11 14:07:14', '2026-05-11 14:07:14');

-- --------------------------------------------------------

--
-- Table structure for table `categories_plats`
--

CREATE TABLE `categories_plats` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories_plats`
--

INSERT INTO `categories_plats` (`id`, `nom`, `description`, `delete`, `created_at`) VALUES
(1, 'Burgers', 'Nos burgers signature préparés avec des ingrédients premium', 0, '2026-05-07 16:13:45'),
(2, 'Grillades', 'Viandes grillées au feu de bois', 0, '2026-05-07 16:13:45'),
(3, 'Wraps', 'Wraps frais et savoureux', 0, '2026-05-07 16:13:45'),
(4, 'Accompagnements', 'Frites, salades et autres accompagnements', 0, '2026-05-07 16:13:45'),
(5, 'Desserts', 'Desserts maison pour terminer en beauté', 0, '2026-05-07 16:13:45'),
(6, 'Boissons', 'Boissons fraîches et smoothies', 0, '2026-05-07 16:13:45');

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `nom_complet` varchar(100) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `telephone` varchar(20) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `date_derniere_visite` datetime DEFAULT NULL,
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `statut` enum('actif','inactif','vip') DEFAULT 'actif',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`id`, `nom_complet`, `email`, `telephone`, `mot_de_passe`, `date_derniere_visite`, `delete`, `statut`, `created_at`, `updated_at`) VALUES
(1, 'glad kombi', 'glad@gmail', '0997019883', '$2y$10$PsTS94vCzRWlA2hL6R2UWu6bLkSr.qSShX1iSo0uxADqgzVvENu3S', '2026-05-11 14:07:14', 0, 'actif', '2026-05-08 12:48:22', '2026-05-11 14:07:14'),
(2, 'ryllah', NULL, 'ryllah', '$2y$10$0TomoMiKl8KReUcp9WnGj.hpa3dMVidFIQsiz5t8IYkvIl.ZpBNBy', '2026-05-08 14:18:58', 0, 'actif', '2026-05-08 14:18:49', '2026-05-08 14:18:58'),
(3, 'KAKULE', NULL, 'KAKULE', '$2y$10$zBKyzkIkqpULxI3Qh1B/teyrwuG5BCytl0XWB6INi8qB3dcsi/tqC', '2026-05-08 15:36:12', 0, 'actif', '2026-05-08 15:28:44', '2026-05-08 15:36:12'),
(4, 'glad kombi', NULL, '+243997019883', '$2y$10$1RJEdXG7Ym8/29d89IVQrusdf0/F7X3smst9PBYanCC41zaC6z3Zm', '2026-05-10 18:01:08', 0, 'actif', '2026-05-10 14:00:18', '2026-05-10 18:01:08'),
(5, 'victorine', NULL, '0997809065', '$2y$10$ufqVpWkRBzizFrH9IAh9U./ytxSx7TnAp5DeL6JoFKfk7t2DF8S.C', '2026-05-11 13:39:16', 0, 'actif', '2026-05-11 10:44:21', '2026-05-11 13:39:16'),
(6, 'bydfvzujiejf', NULL, '0991349821', '$2y$10$b8F6CGJJiTAL2cRCvPcMteo6lpDnmWqqh7/9S.2u.BUCzXR6ersnC', '2026-05-13 09:56:10', 0, 'actif', '2026-05-13 09:56:10', '2026-05-13 09:56:10');

-- --------------------------------------------------------

--
-- Table structure for table `commandes`
--

CREATE TABLE `commandes` (
  `id` int(11) NOT NULL,
  `numero_commande` varchar(50) NOT NULL COMMENT 'viva-com/001, viva-com/002, etc.',
  `client_id` int(11) DEFAULT NULL,
  `table_id` int(11) DEFAULT NULL,
  `statut` enum('en_attente','confirmee','prete','servie','en_livraison','livree','annulee','payee') DEFAULT 'en_attente',
  `montant_total` decimal(10,2) DEFAULT 0.00,
  `cree_par` enum('client','serveur') DEFAULT 'serveur',
  `date_commande` datetime DEFAULT current_timestamp(),
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `date_modification` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `commandes`
--

INSERT INTO `commandes` (`id`, `numero_commande`, `client_id`, `table_id`, `statut`, `montant_total`, `cree_par`, `date_commande`, `delete`, `date_modification`) VALUES
(1, 'VIVA-20260508-0001', 1, 1, 'payee', 5000.00, 'serveur', '2026-05-08 13:52:08', 0, '2026-05-08 14:08:00'),
(2, 'VIVA-20260508-0002', 2, 1, 'en_livraison', 1000.00, 'serveur', '2026-05-08 14:18:58', 0, '2026-05-09 16:07:52'),
(3, 'VIVA-20260508-0003', 3, 2, 'payee', 5000.00, 'serveur', '2026-05-08 15:35:22', 0, '2026-05-08 15:36:36'),
(4, 'VIVA-20260510-0001', 4, NULL, 'en_livraison', 1355.00, 'serveur', '2026-05-10 14:00:18', 0, '2026-05-10 15:32:39'),
(5, 'VIVA-20260510-0002', 1, NULL, 'livree', 5500.00, 'client', '2026-05-10 15:42:16', 0, '2026-05-10 18:05:30'),
(6, 'VIVA-20260510-0003', 4, NULL, 'en_attente', 3354.98, 'client', '2026-05-10 18:01:08', 0, '2026-05-10 18:01:08'),
(7, 'VIVA-20260511-0001', 5, NULL, 'payee', 3999.98, 'client', '2026-05-11 10:44:21', 0, '2026-05-11 10:50:53'),
(8, 'VIVA-20260511-0002', 5, NULL, 'payee', 2999.98, 'client', '2026-05-11 13:37:09', 0, '2026-05-11 13:39:16'),
(9, 'VIVA-20260511-0003', 1, NULL, 'payee', 2499.98, 'client', '2026-05-11 14:04:51', 0, '2026-05-11 14:07:14'),
(10, 'VIVA-20260513-0001', 6, NULL, 'confirmee', 7854.98, 'client', '2026-05-13 09:56:10', 0, '2026-05-13 10:01:31');

-- --------------------------------------------------------

--
-- Table structure for table `contrats`
--

CREATE TABLE `contrats` (
  `id` int(11) NOT NULL,
  `employe_id` int(11) NOT NULL,
  `type_contrat` enum('cdi','cdd','interim','stage','temps_partiel') NOT NULL,
  `salaire_mensuel` decimal(10,2) NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date DEFAULT NULL,
  `poste_id` int(11) DEFAULT NULL,
  `password_hash` varchar(100) NOT NULL,
  `statut` enum('actif','termine','rompu') DEFAULT 'actif',
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contrats`
--

INSERT INTO `contrats` (`id`, `employe_id`, `type_contrat`, `salaire_mensuel`, `date_debut`, `date_fin`, `poste_id`, `password_hash`, `statut`, `delete`, `created_at`) VALUES
(1, 3, 'cdi', 34.00, '2026-05-08', '2026-05-27', 3, '$2y$10$SC8lXeR7VL1YJIvYj0Nm5Og5KnHengoB1OAYa7KEGj7WT4cxc1COi', 'actif', 0, '2026-05-08 15:41:33');

-- --------------------------------------------------------

--
-- Table structure for table `details_commandes`
--

CREATE TABLE `details_commandes` (
  `id` int(11) NOT NULL,
  `commande_id` int(11) NOT NULL,
  `plat_id` int(11) NOT NULL,
  `quantite` int(11) NOT NULL DEFAULT 1,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `type_commande` enum('sur_place','a_emporter','livraison') NOT NULL,
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `details_commandes`
--

INSERT INTO `details_commandes` (`id`, `commande_id`, `plat_id`, `quantite`, `prix_unitaire`, `type_commande`, `delete`, `created_at`) VALUES
(1, 1, 1, 1, 5000.00, 'sur_place', 0, '2026-05-08 13:52:08'),
(2, 2, 2, 1, 1000.00, 'sur_place', 0, '2026-05-08 14:18:58'),
(3, 3, 1, 1, 5000.00, 'sur_place', 0, '2026-05-08 15:35:22'),
(4, 4, 2, 1, 1000.00, 'sur_place', 0, '2026-05-10 14:00:18'),
(5, 4, 3, 1, 355.00, 'sur_place', 0, '2026-05-10 14:00:18'),
(6, 5, 1, 1, 5000.00, 'livraison', 0, '2026-05-10 15:42:16'),
(7, 6, 4, 1, 2499.98, 'livraison', 0, '2026-05-10 18:01:08'),
(8, 6, 3, 1, 355.00, 'livraison', 0, '2026-05-10 18:01:08'),
(9, 7, 2, 1, 1000.00, 'livraison', 0, '2026-05-11 10:44:21'),
(10, 7, 4, 1, 2499.98, 'livraison', 0, '2026-05-11 10:44:21'),
(11, 8, 4, 1, 2499.98, 'livraison', 0, '2026-05-11 13:37:09'),
(12, 9, 4, 1, 2499.98, 'livraison', 0, '2026-05-11 14:04:51'),
(13, 10, 3, 1, 355.00, 'livraison', 0, '2026-05-13 09:56:10'),
(14, 10, 4, 1, 2499.98, 'livraison', 0, '2026-05-13 09:56:10'),
(15, 10, 1, 1, 5000.00, 'livraison', 0, '2026-05-13 09:56:10');

-- --------------------------------------------------------

--
-- Table structure for table `employes`
--

CREATE TABLE `employes` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `date_embauche` date NOT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `statut` enum('actif','conges','inactif') DEFAULT 'actif',
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employes`
--

INSERT INTO `employes` (`id`, `nom`, `prenom`, `email`, `telephone`, `date_embauche`, `image_url`, `statut`, `delete`, `created_at`, `updated_at`) VALUES
(1, 'Muhindo', 'Kombi', 'glad@gmail.com', '0997019883', '2026-05-08', NULL, 'actif', 0, '2026-05-08 06:36:56', '2026-05-08 06:38:03'),
(3, 'Glad', 'kombi', 'Glad@R.com', '0978630120', '2026-05-08', NULL, 'actif', 0, '2026-05-08 15:40:58', '2026-05-08 15:40:58');

-- --------------------------------------------------------

--
-- Table structure for table `livraisons`
--

CREATE TABLE `livraisons` (
  `id` int(11) NOT NULL,
  `commande_id` int(11) NOT NULL,
  `poste_id` int(11) DEFAULT NULL COMMENT 'poste = livreur',
  `adresse_livraison` text NOT NULL,
  `frais_livraison` decimal(10,2) DEFAULT 0.00 COMMENT 'entraine un mouvement de caisse',
  `distance_estimee` decimal(5,2) DEFAULT NULL,
  `temps_estime` int(11) DEFAULT NULL COMMENT 'en minutes',
  `statut` enum('en_attente','assignee','recuperee','en_cours','livree','annulee') DEFAULT 'en_attente',
  `date_debut_livraison` datetime DEFAULT NULL,
  `date_fin_livraison` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `livraisons`
--

INSERT INTO `livraisons` (`id`, `commande_id`, `poste_id`, `adresse_livraison`, `frais_livraison`, `distance_estimee`, `temps_estime`, `statut`, `date_debut_livraison`, `date_fin_livraison`, `created_at`, `updated_at`) VALUES
(1, 5, 3, 'dedddddd', 500.00, 5.00, 20, 'livree', '2026-05-10 17:50:49', '2026-05-10 18:05:30', '2026-05-10 15:42:16', '2026-05-10 18:05:30'),
(2, 6, NULL, 'av. Ngulo', 500.00, NULL, NULL, 'en_attente', NULL, NULL, '2026-05-10 18:01:08', '2026-05-10 18:01:08'),
(3, 7, 3, 'chez victorine', 500.00, NULL, NULL, 'livree', '2026-05-11 10:46:59', '2026-05-11 10:50:53', '2026-05-11 10:44:21', '2026-05-11 10:50:53'),
(4, 8, 3, 'kambali', 500.00, NULL, NULL, 'livree', '2026-05-11 13:38:38', '2026-05-11 13:39:16', '2026-05-11 13:37:09', '2026-05-11 13:39:16'),
(5, 9, 3, 'miardor', 0.00, NULL, NULL, 'livree', '2026-05-11 14:06:30', '2026-05-11 14:07:14', '2026-05-11 14:04:51', '2026-05-11 14:07:14'),
(6, 10, 3, 'jnfjsfiuzahdzd', 0.00, NULL, NULL, 'assignee', NULL, NULL, '2026-05-13 09:56:10', '2026-05-13 10:01:31');

-- --------------------------------------------------------

--
-- Table structure for table `paiements_commandes`
--

CREATE TABLE `paiements_commandes` (
  `id` int(11) NOT NULL,
  `commande_id` int(11) NOT NULL,
  `montant` decimal(10,2) NOT NULL COMMENT 'entraine un mouvement de caisse',
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `date_paiement` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `paiements_commandes`
--

INSERT INTO `paiements_commandes` (`id`, `commande_id`, `montant`, `delete`, `date_paiement`, `created_at`, `updated_at`) VALUES
(1, 1, 5000.00, 0, '2026-05-08 14:08:00', '2026-05-08 14:08:00', '2026-05-08 14:08:00'),
(2, 3, 5000.00, 0, '2026-05-08 15:36:36', '2026-05-08 15:36:36', '2026-05-08 15:36:36'),
(3, 5, 5500.00, 0, '2026-05-10 17:51:38', '2026-05-10 17:51:38', '2026-05-10 17:51:38'),
(4, 7, 3999.98, 0, '2026-05-11 10:50:53', '2026-05-11 10:50:53', '2026-05-11 10:50:53'),
(5, 8, 2999.98, 0, '2026-05-11 13:39:16', '2026-05-11 13:39:16', '2026-05-11 13:39:16'),
(6, 9, 2499.98, 0, '2026-05-11 14:07:14', '2026-05-11 14:07:14', '2026-05-11 14:07:14');

-- --------------------------------------------------------

--
-- Table structure for table `paies`
--

CREATE TABLE `paies` (
  `id` int(11) NOT NULL,
  `employe_id` int(11) NOT NULL,
  `contrat_id` int(11) DEFAULT NULL,
  `mois` int(11) NOT NULL COMMENT '1-12',
  `annee` int(11) NOT NULL COMMENT 'année en cours',
  `salaire_base` decimal(10,2) NOT NULL,
  `date_paiement` date DEFAULT NULL,
  `statut` enum('en_attente','paye','annule') DEFAULT 'en_attente',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `plats`
--

CREATE TABLE `plats` (
  `id` int(11) NOT NULL,
  `categorie_id` int(11) DEFAULT NULL,
  `nom` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `prix` decimal(10,2) NOT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `populaire` tinyint(1) DEFAULT 0,
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plats`
--

INSERT INTO `plats` (`id`, `categorie_id`, `nom`, `description`, `prix`, `image_url`, `populaire`, `delete`, `created_at`, `updated_at`) VALUES
(1, 2, 'frites', 'makalangano', 5000.00, 'assets/uploads/plats/69fe0d715f101_1778257265.webp', 1, 0, '2026-05-08 13:21:05', '2026-05-08 13:21:16'),
(2, 2, 'poissons fumé', 'vrais poissons fumé', 1000.00, 'assets/uploads/plats/69fe119b11d16_1778258331.jpg', 0, 0, '2026-05-08 13:38:51', '2026-05-08 13:38:51'),
(3, 5, 'Caisse Principale $', 'SFDVFDFV', 355.00, 'assets/uploads/plats/69fe2d8e850fb_1778265486.jpg', 0, 0, '2026-05-08 15:38:06', '2026-05-08 15:38:06'),
(4, 5, 'Matunda', 'dessert apres repas', 2499.98, 'assets/uploads/plats/6a00f1c58e875_1778446789.jpg', 0, 0, '2026-05-10 17:59:49', '2026-05-10 17:59:49'),
(5, 3, 'nyama', 'ce Victorine aime', 15000.00, 'assets/uploads/plats/6a022e51454e4_1778527825.jpg', 0, 1, '2026-05-11 16:30:25', '2026-05-11 16:32:15'),
(6, 6, 'Ngwako', 'le thé des hommes', 1000.00, 'assets/uploads/plats/6a0237294a884_1778530089.jpg', 0, 0, '2026-05-11 17:08:09', '2026-05-11 17:08:09');

-- --------------------------------------------------------

--
-- Table structure for table `postes`
--

CREATE TABLE `postes` (
  `id` int(11) NOT NULL,
  `nom_poste` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `postes`
--

INSERT INTO `postes` (`id`, `nom_poste`, `description`, `delete`, `created_at`) VALUES
(1, 'Serveur/Serveuse', 'Service en salle, prise de commandes', 0, '2026-05-07 16:13:45'),
(2, 'Cuisinier/Cuisinière', 'Préparation des plats, gestion de la cuisine', 0, '2026-05-07 16:13:45'),
(3, 'Livreur/Livreuse', 'Livraison des commandes aux clients', 0, '2026-05-07 16:13:45'),
(4, 'Manager', 'Gestion de l\'équipe et des opérations quotidiennes', 0, '2026-05-07 16:13:45'),
(5, 'Comptable', 'Gestion financière et comptabilité', 0, '2026-05-07 16:13:45');

-- --------------------------------------------------------

--
-- Table structure for table `profils_clients`
--

CREATE TABLE `profils_clients` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `date_naissance` date DEFAULT NULL,
  `sexe` enum('masculin','feminin','autre') DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `preferences_alimentaires` text DEFAULT NULL,
  `adresse` text DEFAULT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `profils_clients`
--

INSERT INTO `profils_clients` (`id`, `client_id`, `date_naissance`, `sexe`, `allergies`, `preferences_alimentaires`, `adresse`, `ville`, `delete`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-05-08 12:48:22', '2026-05-08 12:48:22');

-- --------------------------------------------------------

--
-- Table structure for table `salles`
--

CREATE TABLE `salles` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `capacite` int(11) NOT NULL,
  `type` enum('interieur','terrasse','privatif') DEFAULT 'interieur',
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `salles`
--

INSERT INTO `salles` (`id`, `nom`, `capacite`, `type`, `delete`, `created_at`) VALUES
(1, 'Salle Principale', 60, 'interieur', 0, '2026-05-07 16:13:45'),
(2, 'Terrasse', 30, 'terrasse', 0, '2026-05-07 16:13:45'),
(3, 'Salon Privé', 15, 'privatif', 0, '2026-05-07 16:13:45');

-- --------------------------------------------------------

--
-- Table structure for table `tables`
--

CREATE TABLE `tables` (
  `id` int(11) NOT NULL,
  `salle_id` int(11) NOT NULL,
  `numero` varchar(20) NOT NULL,
  `capacite` int(11) NOT NULL DEFAULT 2,
  `statut` enum('libre','occupee','reservee','maintenance') DEFAULT 'libre',
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tables`
--

INSERT INTO `tables` (`id`, `salle_id`, `numero`, `capacite`, `statut`, `delete`, `created_at`, `updated_at`) VALUES
(1, 1, 'T1', 2, 'occupee', 0, '2026-05-07 16:13:45', '2026-05-08 14:18:58'),
(2, 1, 'T2', 2, 'libre', 0, '2026-05-07 16:13:45', '2026-05-11 10:54:16'),
(3, 1, 'T3', 4, 'libre', 0, '2026-05-07 16:13:45', '2026-05-07 16:13:45'),
(4, 1, 'T4', 4, 'libre', 0, '2026-05-07 16:13:45', '2026-05-08 09:46:56'),
(5, 1, 'T5', 4, 'libre', 0, '2026-05-07 16:13:45', '2026-05-07 16:13:45'),
(6, 1, 'T6', 2, 'libre', 0, '2026-05-07 16:13:45', '2026-05-07 16:13:45'),
(7, 2, 'T7', 3, 'libre', 0, '2026-05-07 16:13:45', '2026-05-08 09:47:31'),
(8, 2, 'T8', 2, 'libre', 0, '2026-05-07 16:13:45', '2026-05-07 16:13:45'),
(9, 2, 'T9', 4, 'libre', 0, '2026-05-07 16:13:45', '2026-05-07 16:13:45'),
(10, 2, 'T10', 4, 'libre', 0, '2026-05-07 16:13:45', '2026-05-07 16:13:45'),
(11, 2, 'T11', 2, 'libre', 0, '2026-05-07 16:13:45', '2026-05-07 16:13:45'),
(12, 2, 'T12', 2, 'libre', 0, '2026-05-07 16:13:45', '2026-05-07 16:13:45'),
(13, 3, 'P1', 4, 'libre', 0, '2026-05-07 16:13:45', '2026-05-07 16:13:45'),
(14, 3, 'P2', 4, 'libre', 0, '2026-05-07 16:13:45', '2026-05-07 16:13:45'),
(15, 3, 'P3', 6, 'libre', 0, '2026-05-07 16:13:45', '2026-05-07 16:13:45');

-- --------------------------------------------------------

--
-- Table structure for table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL,
  `nom_utilisateur` varchar(50) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('admin','manager','pdg','serveur') DEFAULT 'serveur',
  `employe_id` int(11) DEFAULT NULL COMMENT 'lien avec employé si applicable',
  `image_url` varchar(500) DEFAULT NULL,
  `delete` int(11) DEFAULT 0 COMMENT '0 = actif, 1 = supprimé',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `nom_utilisateur`, `mot_de_passe`, `role`, `employe_id`, `image_url`, `delete`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$s.y23Rjb618GJ13j6kZ3buC0FInIRgaU2qtbEDRSfLe4vCw3khsMm', 'admin', NULL, NULL, 0, '2026-05-07 16:13:45', '2026-05-07 16:30:20'),
(2, 'manager', '$2y$10$.HvfxW34wMKCRJZskJP10.T/LbG26nPqCRKIwzAkfNr5jW5M3jcBi', 'manager', NULL, NULL, 0, '2026-05-07 16:13:45', '2026-05-10 18:07:08'),
(3, 'pdg', '$2y$10$GFInBiJoitKsF51o5qsEeOONdiVf.nBTyTZOOuid7nGncU0UGYrmG', 'pdg', NULL, NULL, 0, '2026-05-07 16:13:45', '2026-05-10 18:10:36');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `avis_clients`
--
ALTER TABLE `avis_clients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_avis_client` (`client_id`),
  ADD KEY `idx_avis_commande` (`commande_id`),
  ADD KEY `idx_avis_statut` (`statut`),
  ADD KEY `idx_avis_delete` (`delete`);

--
-- Indexes for table `caisses_transactions`
--
ALTER TABLE `caisses_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_caisses_type` (`type`),
  ADD KEY `idx_caisses_date` (`date_transaction`),
  ADD KEY `idx_caisses_employe` (`employe_id`),
  ADD KEY `idx_caisses_delete` (`delete`);

--
-- Indexes for table `categories_plats`
--
ALTER TABLE `categories_plats`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_categories_delete` (`delete`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `telephone` (`telephone`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_clients_email` (`email`),
  ADD KEY `idx_clients_statut` (`statut`),
  ADD KEY `idx_clients_delete` (`delete`);

--
-- Indexes for table `commandes`
--
ALTER TABLE `commandes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_commande` (`numero_commande`),
  ADD KEY `idx_commandes_client` (`client_id`),
  ADD KEY `idx_commandes_table` (`table_id`),
  ADD KEY `idx_commandes_statut` (`statut`),
  ADD KEY `idx_commandes_date` (`date_commande`),
  ADD KEY `idx_commandes_delete` (`delete`);

--
-- Indexes for table `contrats`
--
ALTER TABLE `contrats`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_contrats_employe` (`employe_id`),
  ADD KEY `idx_contrats_poste` (`poste_id`),
  ADD KEY `idx_contrats_statut` (`statut`),
  ADD KEY `idx_contrats_delete` (`delete`);

--
-- Indexes for table `details_commandes`
--
ALTER TABLE `details_commandes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_details_commande` (`commande_id`),
  ADD KEY `idx_details_plat` (`plat_id`),
  ADD KEY `idx_details_delete` (`delete`);

--
-- Indexes for table `employes`
--
ALTER TABLE `employes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `telephone` (`telephone`),
  ADD KEY `idx_employes_statut` (`statut`),
  ADD KEY `idx_employes_delete` (`delete`),
  ADD KEY `idx_employes_nom` (`nom`,`prenom`);

--
-- Indexes for table `livraisons`
--
ALTER TABLE `livraisons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `commande_id` (`commande_id`),
  ADD KEY `idx_livraisons_commande` (`commande_id`),
  ADD KEY `idx_livraisons_poste` (`poste_id`),
  ADD KEY `idx_livraisons_statut` (`statut`);

--
-- Indexes for table `paiements_commandes`
--
ALTER TABLE `paiements_commandes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_paiements_commande` (`commande_id`),
  ADD KEY `idx_paiements_date` (`date_paiement`),
  ADD KEY `idx_paiements_delete` (`delete`);

--
-- Indexes for table `paies`
--
ALTER TABLE `paies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_paie` (`employe_id`,`mois`,`annee`),
  ADD KEY `idx_paies_contrat` (`contrat_id`),
  ADD KEY `idx_paies_statut` (`statut`);

--
-- Indexes for table `plats`
--
ALTER TABLE `plats`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_plats_categorie` (`categorie_id`),
  ADD KEY `idx_plats_populaire` (`populaire`),
  ADD KEY `idx_plats_delete` (`delete`);

--
-- Indexes for table `postes`
--
ALTER TABLE `postes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_postes_delete` (`delete`);

--
-- Indexes for table `profils_clients`
--
ALTER TABLE `profils_clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `client_id` (`client_id`),
  ADD KEY `idx_profils_client` (`client_id`),
  ADD KEY `idx_profils_delete` (`delete`);

--
-- Indexes for table `salles`
--
ALTER TABLE `salles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_salles_delete` (`delete`);

--
-- Indexes for table `tables`
--
ALTER TABLE `tables`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tables_salle` (`salle_id`),
  ADD KEY `idx_tables_statut` (`statut`),
  ADD KEY `idx_tables_delete` (`delete`);

--
-- Indexes for table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nom_utilisateur` (`nom_utilisateur`),
  ADD KEY `idx_utilisateurs_role` (`role`),
  ADD KEY `idx_utilisateurs_employe` (`employe_id`),
  ADD KEY `idx_utilisateurs_delete` (`delete`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `avis_clients`
--
ALTER TABLE `avis_clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `caisses_transactions`
--
ALTER TABLE `caisses_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `categories_plats`
--
ALTER TABLE `categories_plats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `commandes`
--
ALTER TABLE `commandes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `contrats`
--
ALTER TABLE `contrats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `details_commandes`
--
ALTER TABLE `details_commandes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `employes`
--
ALTER TABLE `employes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `livraisons`
--
ALTER TABLE `livraisons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `paiements_commandes`
--
ALTER TABLE `paiements_commandes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `paies`
--
ALTER TABLE `paies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `plats`
--
ALTER TABLE `plats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `postes`
--
ALTER TABLE `postes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `profils_clients`
--
ALTER TABLE `profils_clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `salles`
--
ALTER TABLE `salles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tables`
--
ALTER TABLE `tables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
