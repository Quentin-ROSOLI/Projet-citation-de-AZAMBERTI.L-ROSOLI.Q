-- =====================================================================
-- MIGRATION de la version 1 vers la version 2
-- Garde toutes vos données (comptes et citations).
--
-- AVANT : faites une sauvegarde de chaque base
--         (phpMyAdmin > base > onglet « Exporter » > « Exporter »).
--
-- Ce script :
--   1. vérifie la structure de la table « utilisateurs » ;
--   2. crée la nouvelle table « favoris » ;
-- Ensuite, il FAUT lancer outils/hacher_mots_de_passe.php (voir README) :
-- tant que ce n'est pas fait, les anciens comptes ne peuvent pas se connecter,
-- car la nouvelle connexion n'accepte que des mots de passe hachés.
--
-- Import : phpMyAdmin > onglet « Importer », sans sélectionner de base.
-- Le script peut être importé deux fois sans risque.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Base « authentification »
-- ---------------------------------------------------------------------
USE authentification;

-- Les clés étrangères demandent le moteur InnoDB
ALTER TABLE utilisateurs ENGINE = InnoDB;

-- 255 caractères : place suffisante pour les hachages (actuels et futurs)
ALTER TABLE utilisateurs
    MODIFY mot_de_passe VARCHAR(255) NOT NULL,
    MODIFY role ENUM('visiteur', 'admin') NOT NULL DEFAULT 'visiteur';

-- ---------------------------------------------------------------------
-- 2. Base « citations »
-- ---------------------------------------------------------------------
USE citations;

ALTER TABLE citations ENGINE = InnoDB;

-- Nouvelle table des favoris (voir sql/installation.sql pour les explications)
CREATE TABLE IF NOT EXISTS favoris (
    utilisateur_id  INT UNSIGNED NOT NULL,
    citation_id     INT UNSIGNED NOT NULL,
    date_ajout      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_favoris PRIMARY KEY (utilisateur_id, citation_id),
    CONSTRAINT fk_favoris_citation FOREIGN KEY (citation_id)
        REFERENCES citations.citations (id) ON DELETE CASCADE,
    CONSTRAINT fk_favoris_utilisateur FOREIGN KEY (utilisateur_id)
        REFERENCES authentification.utilisateurs (id) ON DELETE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;
