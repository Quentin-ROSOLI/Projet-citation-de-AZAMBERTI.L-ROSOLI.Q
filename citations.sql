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
-- Base de données : `citations`
--

-- --------------------------------------------------------

--
-- Structure de la table `citations`
--

DROP TABLE IF EXISTS `citations`;
CREATE TABLE IF NOT EXISTS `citations` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `auteur` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `texte` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_ajout` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `citations`
--

INSERT INTO `citations` (`id`, `auteur`, `texte`, `date_ajout`) VALUES
(1, 'Pierre Corneille', 'À vaincre sans péril, on triomphe sans gloire.', '2026-11-29 16:23:33'),
(2, 'Blaise Pascal', 'Le cœur a ses raisons que la raison ne connaît point.', '2026-11-29 16:23:33'),
(3, 'Jean de La Fontaine', 'Rien ne sert de courir ; il faut partir à point.', '2026-11-29 16:23:33'),
(4, 'Voltaire', 'Il faut cultiver notre jardin.', '2026-11-29 16:23:33'),
(5, 'Nicolas Boileau', 'Ce que l\'on conçoit bien s\'énonce clairement, et les mots pour le dire arrivent aisément.', '2026-11-29 16:23:33'),
(6, 'Molière', 'Il faut manger pour vivre, et non pas vivre pour manger.', '2026-11-29 16:23:33'),
(7, 'Arthur Rimbaud', 'On n\'est pas sérieux, quand on a dix-sept ans.', '2026-11-29 16:23:33'),
(8, 'Victor Hugo', 'Ceux qui vivent, ce sont ceux qui luttent.', '2026-11-29 16:23:33'),
(9, 'Michel de Montaigne', 'Parce que c\'était lui, parce que c\'était moi.', '2026-11-29 16:23:33'),
(10, 'Alphonse de Lamartine', 'Un seul être vous manque, et tout est dépeuplé.', '2026-11-29 16:23:33'),
(11, 'Alfred de Musset', 'Qu\'importe le flacon, pourvu qu\'on ait l\'ivresse.', '2026-11-29 16:23:33'),
(12, 'René Descartes', 'Je pense, donc je suis.', '2026-11-29 16:23:33'),
(17, 'Nelson Mandela', 'Le courage n\'est pas l\'absence de peur, mais la capacité de vaincre ce qui fait peur.', '2026-12-01 18:13:04'),
(18, 'Albert Einstein', 'Deux choses sont infinies : l\'Univers et la bêtise humaine. Mais en ce qui concerne l\'Univers, je n\'en ai pas encore acquis la certitude absolue.', '2026-12-01 18:13:35'),
(19, 'Jules César', 'Qui veut la paix prépare la guerre.', '2026-12-01 18:14:15'),
(20, 'Agatha Christie', 'L\'amour d\'une mère pour son enfant ne connaît ni loi, ni pitié, ni limite. Il pourrait anéantir impitoyablement tout ce qui se trouve en travers de son chemin.', '2026-12-01 18:14:58'),
(21, 'TheKairi78', 'On avance avec force et détermination, plus le combat est dur plus la victoire est belle.', '2026-12-01 18:18:35');

-- --------------------------------------------------------

--
-- Structure de la table `favoris`
--

DROP TABLE IF EXISTS `favoris`;
CREATE TABLE IF NOT EXISTS `favoris` (
  `utilisateur_id` int UNSIGNED NOT NULL,
  `citation_id` int UNSIGNED NOT NULL,
  `date_ajout` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`utilisateur_id`,`citation_id`),
  KEY `fk_favoris_citation` (`citation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `images_fond`
--

DROP TABLE IF EXISTS `images_fond`;
CREATE TABLE IF NOT EXISTS `images_fond` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `fichier` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom_origine` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `largeur` smallint UNSIGNED NOT NULL,
  `hauteur` smallint UNSIGNED NOT NULL,
  `taille` int UNSIGNED NOT NULL,
  `affichee` tinyint(1) NOT NULL DEFAULT '1',
  `date_ajout` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_images_fond_fichier` (`fichier`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `images_fond`
--

INSERT INTO `images_fond` (`id`, `fichier`, `nom_origine`, `largeur`, `hauteur`, `taille`, `affichee`, `date_ajout`) VALUES
(1, 'fond1.jpg', 'fond1.jpg', 1920, 1080, 225475, 0, '2026-12-01 17:39:50'),
(2, 'fond2.jpg', 'fond2.jpg', 1920, 1080, 224578, 0, '2026-12-01 17:39:50'),
(3, 'fond3.jpg', 'fond3.jpg', 1920, 1080, 224401, 0, '2026-12-01 17:39:50'),
(4, 'fond4.jpg', 'fond4.jpg', 1920, 1080, 226040, 0, '2026-12-01 17:39:50'),
(5, 'fond5.jpg', 'fond5.jpg', 1920, 1080, 225045, 0, '2026-12-01 17:39:50'),
(6, '178a9c2773922676cfba223576f5f5e6.jpg', 'pexels-ivan-baton-2156986966-41324908.jpg', 3819, 2546, 738772, 1, '2026-12-01 18:08:31'),
(7, 'cc205eecc3749658d72134ccfb89d8fc.jpg', 'aa1e249d561f8f38fd0d1be801d8bd01.jpg', 4928, 3264, 731660, 1, '2026-12-02 17:33:46'),
(8, '638a17c0d04766d8200dda00e511a3f0.jpg', 'd647719882f9c811c3f488c8cbcced5c.jpg', 3000, 2002, 681493, 1, '2026-12-02 17:34:58'),
(9, '5cc39ad48aa50b53b5a7b686f4291376.jpg', '052731ec17d0b2d2ff241825b4909c31.jpg', 4017, 2683, 2010740, 1, '2026-12-02 17:35:11'),
(10, '9c14e2f973208af30a603c11fee3ac69.jpg', '27931e587342be350bb6f78219c43ba6.jpg', 2400, 1600, 808153, 1, '2026-12-02 17:35:14'),
(11, '087d2d56414a8be652b1f1ff629dec7f.jpg', '33ffbc68b01db42e8444a29bcbbb175f.jpg', 3506, 2329, 1043930, 1, '2026-12-02 17:35:18'),
(12, '0b96e9eef8b7c1c9bd9d85481e155cc1.jpg', '01f9f081042c8648f8d75cd998f365eb.jpg', 4368, 2893, 1194862, 1, '2026-12-02 17:35:25'),
(13, '0597b3d6cbd2c8017eba154a927f3249.jpg', '0c8b2dcaff16bc652b805ec3112b244c.jpg', 2400, 1350, 1010802, 1, '2026-12-02 17:35:29'),
(14, '65f8967e85e7b7040c32ad0eae549dcf.jpg', '0bee00be4a8fe4c25f71e8278dce0e0e.jpg', 4940, 3292, 743615, 1, '2026-12-02 17:35:35');

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `favoris`
--
ALTER TABLE `favoris`
  ADD CONSTRAINT `fk_favoris_citation` FOREIGN KEY (`citation_id`) REFERENCES `citations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_favoris_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `authentification`.`utilisateurs` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
