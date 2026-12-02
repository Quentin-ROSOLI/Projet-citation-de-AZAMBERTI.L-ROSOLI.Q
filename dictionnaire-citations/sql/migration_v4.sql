-- =====================================================================
-- MIGRATION de la version 3 vers la version 4
-- Garde toutes vos données (comptes, citations, favoris).
--
-- AVANT : faites une sauvegarde de la base « citations »
--         (phpMyAdmin > base « citations » > onglet « Exporter » > « Exporter »).
--
-- Ce script :
--   1. crée la table « images_fond » (images du diaporama de l'accueil) ;
--   2. y ajoute les 5 images de départ (fichiers images/fonds/fond1.jpg à fond5.jpg).
-- Rien n'est supprimé ni modifié dans les tables existantes.
--
-- Vos bases sont encore en version 1 ? Importez d'abord sql/migration.sql
-- (et lancez outils/hacher_mots_de_passe.php), puis ce script.
--
-- Import : phpMyAdmin > onglet « Importer », sans sélectionner de base.
-- Le script peut être importé deux fois sans risque.
-- =====================================================================

SET NAMES utf8mb4;

USE citations;

-- « affichee » : 1 = montrée dans le diaporama de l'accueil, 0 = masquée.
CREATE TABLE IF NOT EXISTS images_fond (
    id           INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    fichier      VARCHAR(64)       NOT NULL,              -- nom du fichier dans images/fonds/
    nom_origine  VARCHAR(255)      NOT NULL DEFAULT '',   -- nom sur l'ordinateur de l'admin (affichage seulement)
    largeur      SMALLINT UNSIGNED NOT NULL,              -- en pixels
    hauteur      SMALLINT UNSIGNED NOT NULL,
    taille       INT UNSIGNED      NOT NULL,              -- en octets
    affichee     TINYINT(1)        NOT NULL DEFAULT 1,
    date_ajout   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_images_fond PRIMARY KEY (id),
    CONSTRAINT uq_images_fond_fichier UNIQUE (fichier)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- Images de départ. INSERT IGNORE : une image déjà présente n'est pas ajoutée deux fois.
-- (Si vous en aviez supprimé une depuis l'administration, le site ignore la ligne
--  recréée tant que le fichier n'existe pas ; supprimez-la depuis l'administration.)
INSERT IGNORE INTO images_fond (fichier, nom_origine, largeur, hauteur, taille) VALUES
    ('fond1.jpg', 'fond1.jpg', 1920, 1080, 225475),
    ('fond2.jpg', 'fond2.jpg', 1920, 1080, 224578),
    ('fond3.jpg', 'fond3.jpg', 1920, 1080, 224401),
    ('fond4.jpg', 'fond4.jpg', 1920, 1080, 226040),
    ('fond5.jpg', 'fond5.jpg', 1920, 1080, 225045);
