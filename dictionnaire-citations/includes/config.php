<?php
/*
 * config.php
 * Inclus en premier dans chaque page PHP. Il :
 * - définit les réglages du site (base de données, langues…) ;
 * - masque les erreurs détaillées aux visiteurs ;
 * - envoie des en-têtes HTTP de sécurité ;
 * - démarre une session sécurisée ;
 * - choisit la langue de l'interface.
 * Le thème (clair ou sombre) est lu dans un cookie par fonctions.php.
 */

// ---------------------------------------------------------------------
// Réglages
// ---------------------------------------------------------------------

// true UNIQUEMENT sur votre PC pour déboguer : affiche les erreurs PHP.
// Laisser à false pour un site utilisé par d'autres personnes.
const MODE_DEVELOPPEMENT = false;

// Connexion MySQL (valeurs par défaut de WAMP)
const DB_HOTE         = 'localhost';
const DB_PORT         = '3306';   // 3306 = MySQL sur WAMP (MariaDB utilise souvent 3307)
const DB_UTILISATEUR  = 'root';
const DB_MOT_DE_PASSE = '';       // Sur WAMP, root n'a pas de mot de passe par défaut
// Conseil : pour un vrai site, créez un utilisateur MySQL dédié
// (voir la fin de sql/installation.sql) et indiquez-le ici.

// Langues de l'interface
const LANGUES_AUTORISEES = ['fr', 'en'];
const LANGUE_PAR_DEFAUT  = 'fr';
const COOKIE_LANGUE      = 'langue';

// Thème d'affichage (mode sombre). Sans choix enregistré, le site suit le réglage du système.
const THEMES_AUTORISES = ['clair', 'sombre'];
const COOKIE_THEME     = 'theme';

// Règles de validation des formulaires
const IDENTIFIANT_MOTIF        = '/^[A-Za-z0-9._-]{3,30}$/';
const MOT_DE_PASSE_MIN         = 8;
const MOT_DE_PASSE_MAX_OCTETS  = 72;   // limite de l'algorithme bcrypt utilisé par password_hash()
const AUTEUR_MAX               = 100;
const TEXTE_MAX                = 1000;
const RECHERCHE_MAX            = 100;
const RECHERCHE_MIN            = 2;    // nombre de lettres minimum pour lancer la recherche
const RECHERCHE_LIMITE         = 50;   // nombre maximum de résultats affichés

// Mur de citations : nombre de citations chargées à la fois
const MUR_PAR_PAGE = 48;

// Images de fond de l'accueil (ajoutées par l'administrateur).
// Règles strictes pour un affichage homogène et de bonne qualité en plein écran.
// Si vous changez une valeur, les messages d'erreur suivent automatiquement.
const IMAGES_DOSSIER     = 'images/fonds/';   // dossier des images, depuis la racine du site
const IMAGE_FORMATS      = [                  // type réel du fichier => extension enregistrée
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];
const IMAGE_EXTENSIONS   = ['jpg', 'jpeg', 'png', 'webp']; // extensions acceptées dans le nom envoyé
const IMAGE_TAILLE_MAX   = 3 * 1024 * 1024;   // 3 Mo par image (voir aussi tailleMaxImage())
const IMAGE_LARGEUR_MIN  = 1920;              // pixels : qualité « Full HD » au minimum
const IMAGE_HAUTEUR_MIN  = 1080;
const IMAGE_LARGEUR_MAX  = 6000;              // au-delà, l'image est inutilement lourde à afficher
const IMAGE_RATIO_MIN    = 1.5;               // format horizontal : de 3:2 (1,5)…
const IMAGE_RATIO_MAX    = 2.0;               // … à 2:1 (2,0). Le 16:9 (1,78) est idéal.
const IMAGES_PAR_ENVOI   = 10;                // nombre maximum d'images envoyées en une fois

// ---------------------------------------------------------------------
// Gestion des erreurs : jamais de message technique pour le visiteur
// ---------------------------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', MODE_DEVELOPPEMENT ? '1' : '0');
ini_set('log_errors', '1'); // les erreurs vont dans le journal PHP (php_error.log sur WAMP)

// Met la page en mémoire tampon : en cas d'erreur, on peut l'effacer
// et afficher une page d'erreur propre à la place.
ob_start();

require_once __DIR__ . '/fonctions.php';
require_once __DIR__ . '/icones.php';
require_once __DIR__ . '/images_fond.php';

// Toute exception non attrapée est envoyée à gererException()
set_exception_handler('gererException');

// ---------------------------------------------------------------------
// Démarrage
// ---------------------------------------------------------------------
envoyerEntetesSecurite();
demarrerSessionSecurisee();
choisirLangue();
