<?php
/*
 * changer_mot_de_passe.php — Réinitialiser le mot de passe d'un compte
 * (par exemple l'administrateur qui a oublié le sien).
 *
 * Pourquoi en ligne de commande ? Il faut avoir accès aux fichiers du site
 * sur l'ordinateur qui l'héberge : c'est la preuve qu'on en est le propriétaire.
 * Personne ne peut donc lancer cette réinitialisation depuis un navigateur.
 *
 * Le mot de passe est DEMANDÉ par le script (il n'est jamais écrit dans la
 * commande, qui resterait dans l'historique), puis enregistré haché avec
 * password_hash(). Il n'est jamais affiché ni écrit dans un fichier.
 *
 * Sous Windows, dans l'invite de commandes (adaptez le numéro de version de PHP,
 * la commande « dir C:\wamp64\bin\php » l'affiche) :
 *   cd C:\wamp64\www\dictionnaire-citations
 *   C:\wamp64\bin\php\php8.x.x\php.exe outils\changer_mot_de_passe.php admin
 * (« admin » est l'identifiant du compte ; sans identifiant, le script le demande.)
 */

// Sécurité : refuse toute exécution depuis le navigateur
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Accès refusé.');
}

require __DIR__ . '/../includes/config.php';

// config.php est prévu pour des pages web : on rétablit un affichage
// normal pour la ligne de commande.
while (ob_get_level() > 0) {
    ob_end_flush();
}
restore_exception_handler();

/**
 * Pose une question et retourne la réponse tapée (sans le retour à la ligne).
 */
function demander($question)
{
    echo $question;
    $reponse = fgets(STDIN);
    return $reponse === false ? '' : rtrim($reponse, "\r\n");
}

/**
 * Demande un mot de passe. Sous Linux et macOS, les caractères tapés sont masqués.
 * Sous Windows, l'invite de commandes ne permet pas de les masquer simplement :
 * vérifiez que personne ne regarde l'écran, puis fermez la fenêtre après usage.
 */
function demanderMotDePasse($question)
{
    $masquer = DIRECTORY_SEPARATOR === '/' && function_exists('stream_isatty') && stream_isatty(STDIN);
    if ($masquer) {
        shell_exec('stty -echo');
    }
    $reponse = demander($question);
    if ($masquer) {
        shell_exec('stty echo');
        echo PHP_EOL;
    }
    return $reponse;
}

// --- 1. Quel compte ? ---
$identifiant = isset($argv[1]) ? trim($argv[1]) : trim(demander('Identifiant du compte [admin] : '));
if ($identifiant === '') {
    $identifiant = 'admin';
}

$pdo = connexionBase('authentification');
$requete = $pdo->prepare('SELECT id, identifiant, role FROM utilisateurs WHERE identifiant = :identifiant');
$requete->execute(['identifiant' => $identifiant]);
$utilisateur = $requete->fetch();

if (!$utilisateur) {
    echo 'Aucun compte ne porte l\'identifiant « ' . $identifiant . ' ». Rien n\'a été modifié.' . PHP_EOL;
    exit(1);
}
echo 'Compte : ' . $utilisateur['identifiant'] . ' (' . $utilisateur['role'] . ')' . PHP_EOL;

if (DIRECTORY_SEPARATOR === '\\') {
    echo 'Attention : sous Windows, le mot de passe reste visible pendant la frappe.' . PHP_EOL;
}

// --- 2. Nouveau mot de passe, tapé deux fois ---
$motDePasse   = demanderMotDePasse('Nouveau mot de passe (' . MOT_DE_PASSE_MIN . ' caractères minimum) : ');
$confirmation = demanderMotDePasse('Retapez le nouveau mot de passe : ');

$erreurs = validerNouveauMotDePasse($motDePasse, $confirmation);
if ($erreurs) {
    foreach ($erreurs as $erreur) {
        echo '- ' . t($erreur) . PHP_EOL;
    }
    echo 'Rien n\'a été modifié.' . PHP_EOL;
    exit(1);
}

// --- 3. Enregistrement du hachage (jamais du mot de passe lui-même) ---
$miseAJour = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :hachage WHERE id = :id');
$miseAJour->execute([
    'hachage' => password_hash($motDePasse, PASSWORD_DEFAULT),
    'id'      => $utilisateur['id'],
]);

echo 'Mot de passe de « ' . $utilisateur['identifiant'] . ' » modifié. Vous pouvez vous connecter avec le nouveau.' . PHP_EOL;
