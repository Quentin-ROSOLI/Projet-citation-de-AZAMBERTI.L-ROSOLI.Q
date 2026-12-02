<?php
/*
 * theme.php
 * Enregistre le thème choisi (clair ou sombre) dans un cookie valable 1 an.
 * POST + jeton CSRF. Seules les valeurs 'clair' et 'sombre' sont acceptées.
 * - script.js : réponse JSON (le thème a déjà changé à l'écran) ;
 * - sans JavaScript : retour sur la même page.
 */
require_once 'includes/config.php';
verifierRequetePost();

$theme = champTexte($_POST, 'theme');
if (!in_array($theme, THEMES_AUTORISES, true)) {
    afficherPageErreur('erreur_requete', 400);
}

enregistrerCookie(COOKIE_THEME, $theme);

if (demandeJson()) {
    repondreJson(['ok' => true, 'theme' => $theme]);
}
rediriger(urlRetourValide($_POST['retour'] ?? ''));
