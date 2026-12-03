-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : jeu. 03 déc. 2026 à 18:41
-- Version du serveur : 9.7.4
-- Version de PHP : 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `authentification`
--

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `identifiant` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mot_de_passe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('visiteur','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'visiteur',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_utilisateurs_identifiant` (`identifiant`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `identifiant`, `mot_de_passe`, `role`) VALUES
(1, 'admin', '$2y$12$GJ2KDHiU8n/rYcTdSjlmNuHaF/Xobdycnh97TygxuEQ6Tlb3J6At6', 'admin'),
(2, 'visiteur', '$2y$12$me3M7jDIBIalt38.QC.oa.QwZJ6uEmyWXbntEcKJr9C8gSVExYnHy', 'visiteur'),
(3, 'loris', '$2y$12$9scx9OB5gVQihng3U7T75OSaVneDv0xaSB/XCSQceN0mTMQJmD9Uq', 'visiteur'),
(4, 'quentin', '$2y$12$UuwBOWcfNBJ5iK4V8BklVu2SzQCq/LFIY4SAwBwIQ.w6jOjdcY4La', 'visiteur');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
