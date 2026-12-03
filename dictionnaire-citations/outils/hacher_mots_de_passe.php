<?php
/*
 * hacher_mots_de_passe.php — Migration des mots de passe (à lancer UNE fois)
 *
 * Transforme les mots de passe stockés en clair (version 1) en hachages
 * password_hash(). Les mots de passe déjà hachés sont laissés tels quels :
 * le script peut donc être relancé sans danger.
 *
 * Ce script ne s'exécute QU'EN LIGNE DE COMMANDE (jamais depuis un navigateur).
 * Sous Windows, dans l'invite de commandes (adaptez le numéro de version de PHP) :
 *   cd C:\wamp64\www\dictionnaire-citations
 *   C:\wamp64\bin\php\php8.3.14\php.exe outils\hacher_mots_de_passe.php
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

$pdo = connexionBase('authentification');

$requete = $pdo->prepare('SELECT id, identifiant, mot_de_passe FROM utilisateurs');
$requete->execute();
$utilisateurs = $requete->fetchAll();

$miseAJour = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :hachage WHERE id = :id');

$nombreHaches = 0;
$nombreDejaHaches = 0;

// Transaction : soit tous les comptes sont migrés, soit aucun (en cas d'erreur)
$pdo->beginTransaction();
try {
    foreach ($utilisateurs as $utilisateur) {
        // password_get_info() reconnaît un hachage créé par password_hash()
        $info = password_get_info($utilisateur['mot_de_passe']);

        if ($info['algoName'] !== 'unknown') {
            $nombreDejaHaches++;
            continue;
        }

        // Le texte stocké est le mot de passe en clair : on le hache
        $miseAJour->execute([
            'hachage' => password_hash($utilisateur['mot_de_passe'], PASSWORD_DEFAULT),
            'id'      => $utilisateur['id'],
        ]);
        $nombreHaches++;
        echo 'Haché : ' . $utilisateur['identifiant'] . PHP_EOL; // on n'affiche jamais le mot de passe
    }
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    exit('Erreur, aucune modification enregistrée : ' . $e->getMessage() . PHP_EOL);
}

echo PHP_EOL;
echo 'Mots de passe hachés : ' . $nombreHaches . PHP_EOL;
echo 'Déjà hachés (ignorés) : ' . $nombreDejaHaches . PHP_EOL;
echo 'Migration terminée.' . PHP_EOL;
