-- =====================================================================
-- INSTALLATION COMPLÈTE (nouvelle installation)
-- Crée les deux bases, les tables, deux comptes de test, des citations
-- et les images de fond de départ.
--
-- ATTENTION : si les tables existent déjà, elles sont SUPPRIMÉES puis
-- recréées (toutes les données sont perdues). Pour garder vos données,
-- utilisez plutôt les scripts de migration (voir le README).
--
-- Import : phpMyAdmin > onglet « Importer », sans sélectionner de base.
-- =====================================================================

-- Les accents de ce fichier sont encodés en UTF-8
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS authentification
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS citations
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Suppression dans le bon ordre : « favoris » dépend des deux autres tables
DROP TABLE IF EXISTS citations.images_fond;
DROP TABLE IF EXISTS citations.favoris;
DROP TABLE IF EXISTS citations.citations;
DROP TABLE IF EXISTS authentification.utilisateurs;

-- ---------------------------------------------------------------------
-- Base « authentification »
-- ---------------------------------------------------------------------
USE authentification;

CREATE TABLE utilisateurs (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    identifiant   VARCHAR(50)  NOT NULL,
    mot_de_passe  VARCHAR(255) NOT NULL,   -- hachage créé par password_hash(), jamais le mot de passe en clair
    role          ENUM('visiteur', 'admin') NOT NULL DEFAULT 'visiteur',
    CONSTRAINT pk_utilisateurs PRIMARY KEY (id),
    CONSTRAINT uq_utilisateurs_identifiant UNIQUE (identifiant)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- Deux comptes de départ : « admin » (administrateur) et « visiteur » (visiteur).
-- Seuls les hachages password_hash() sont enregistrés, jamais les mots de passe en clair.
-- Les mots de passe de départ ne sont écrits dans aucun fichier du site :
-- changez-les dès la première connexion (Administration > Mot de passe),
-- ou avec outils/changer_mot_de_passe.php (voir le README).
INSERT INTO utilisateurs (identifiant, mot_de_passe, role) VALUES
    ('admin',    '$2y$10$8KZtSuBgA.eaHnGg8/gX/enm9sI6yuENr2C4tQMrR2z0Qh.5poNnO', 'admin'),
    ('visiteur', '$2y$10$waeP77jh9ILJQbgFIMIe5uWR62c9V4nSBMbE6jzPQlVFT3OdK1Djq', 'visiteur');

-- ---------------------------------------------------------------------
-- Base « citations »
-- ---------------------------------------------------------------------
USE citations;

CREATE TABLE citations (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    auteur      VARCHAR(100) NOT NULL,
    texte       TEXT         NOT NULL,
    date_ajout  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_citations PRIMARY KEY (id)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- Favoris : relie un utilisateur (base « authentification ») à une citation.
-- - La clé primaire double empêche d'avoir deux fois le même favori.
-- - ON DELETE CASCADE : si la citation ou l'utilisateur est supprimé,
--   ses favoris disparaissent aussi.
-- - MySQL accepte une clé étrangère vers une table d'une autre base
--   du même serveur : c'est le cas de fk_favoris_utilisateur.
CREATE TABLE favoris (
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

-- Images de fond de la page d'accueil (version 4).
-- Les fichiers sont dans images/fonds/ ; leur nom est choisi par le site.
-- « affichee » : 1 = montrée dans le diaporama de l'accueil, 0 = masquée.
CREATE TABLE images_fond (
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

-- Images de départ (dégradés fournis avec le site, 1920 × 1080).
-- Remplacez-les par vos photos depuis Administration > Images de fond.
INSERT INTO images_fond (fichier, nom_origine, largeur, hauteur, taille) VALUES
    ('fond1.jpg', 'fond1.jpg', 1920, 1080, 225475),
    ('fond2.jpg', 'fond2.jpg', 1920, 1080, 224578),
    ('fond3.jpg', 'fond3.jpg', 1920, 1080, 224401),
    ('fond4.jpg', 'fond4.jpg', 1920, 1080, 226040),
    ('fond5.jpg', 'fond5.jpg', 1920, 1080, 225045);

-- Citations d'exemple (auteurs classiques, domaine public).
-- Une apostrophe dans une chaîne SQL s'écrit '' (deux apostrophes).
INSERT INTO citations (auteur, texte) VALUES
    ('Pierre Corneille',       'À vaincre sans péril, on triomphe sans gloire.'),
    ('Blaise Pascal',          'Le cœur a ses raisons que la raison ne connaît point.'),
    ('Jean de La Fontaine',    'Rien ne sert de courir ; il faut partir à point.'),
    ('Voltaire',               'Il faut cultiver notre jardin.'),
    ('Nicolas Boileau',        'Ce que l''on conçoit bien s''énonce clairement, et les mots pour le dire arrivent aisément.'),
    ('Molière',                'Il faut manger pour vivre, et non pas vivre pour manger.'),
    ('Arthur Rimbaud',         'On n''est pas sérieux, quand on a dix-sept ans.'),
    ('Victor Hugo',            'Ceux qui vivent, ce sont ceux qui luttent.'),
    ('Michel de Montaigne',    'Parce que c''était lui, parce que c''était moi.'),
    ('Alphonse de Lamartine',  'Un seul être vous manque, et tout est dépeuplé.'),
    ('Alfred de Musset',       'Qu''importe le flacon, pourvu qu''on ait l''ivresse.'),
    ('René Descartes',         'Je pense, donc je suis.');

-- ---------------------------------------------------------------------
-- (Facultatif) Utilisateur MySQL dédié, avec des droits limités.
-- Plus sûr que « root » pour un site en ligne. Pour l'utiliser :
-- 1. retirez les deux tirets devant les 5 lignes ci-dessous et choisissez un mot de passe ;
-- 2. importez à nouveau ce bloc (ou exécutez-le dans l'onglet SQL) ;
-- 3. indiquez cet utilisateur dans includes/config.php.
-- ---------------------------------------------------------------------
-- CREATE USER 'citations_app'@'localhost' IDENTIFIED BY 'ChoisissezUnMotDePasseLong';
-- GRANT SELECT, INSERT, UPDATE ON authentification.utilisateurs TO 'citations_app'@'localhost';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON citations.citations TO 'citations_app'@'localhost';
-- GRANT SELECT, INSERT, DELETE ON citations.favoris TO 'citations_app'@'localhost';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON citations.images_fond TO 'citations_app'@'localhost';
