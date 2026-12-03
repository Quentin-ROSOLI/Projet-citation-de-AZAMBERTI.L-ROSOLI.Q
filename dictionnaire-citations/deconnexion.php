<?php
/*
 * deconnexion.php
 * Déconnecte l'utilisateur (POST + jeton CSRF), puis revient à l'accueil.
 */
require_once 'includes/config.php';

verifierRequetePost();

// La langue est gardée : elle sera relue depuis le cookie
$_SESSION = []; // efface toutes les données de la session

// Supprime le cookie de session dans le navigateur
$parametres = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => $parametres['path'],
    'secure'   => $parametres['secure'],
    'httponly' => $parametres['httponly'],
    'samesite' => $parametres['samesite'],
]);

session_destroy(); // détruit la session côté serveur

rediriger('index.php');
