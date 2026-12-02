<?php
/*
 * langue.php
 * Change la langue de l'interface (POST + jeton CSRF).
 * Seules les valeurs 'fr' et 'en' sont acceptées. Le choix est gardé
 * dans la session et dans un cookie, puis on revient sur la même page.
 */
require_once 'includes/config.php';

verifierRequetePost();

$langue = champTexte($_POST, 'langue');
if (in_array($langue, LANGUES_AUTORISEES, true)) {
    enregistrerLangue($langue);
}

// urlRetourValide() n'accepte qu'une page de ce site
rediriger(urlRetourValide($_POST['retour'] ?? ''));
