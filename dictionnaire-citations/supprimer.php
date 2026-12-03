<?php
/*
 * supprimer.php — Suppression d'une citation (réservé aux administrateurs)
 * Accepte uniquement un POST avec un jeton CSRF valide.
 * Les favoris liés à la citation sont supprimés automatiquement
 * (ON DELETE CASCADE dans la table « favoris »).
 */
require_once 'includes/config.php';
exigerAdmin();
verifierRequetePost();

$id = champEntier($_POST, 'id');

$pdo = connexionBase('citations');
$requete = $pdo->prepare('DELETE FROM citations WHERE id = :id');
$requete->execute(['id' => $id]);

// rowCount() : nombre de lignes supprimées (0 si l'id n'existait pas)
if ($requete->rowCount() > 0) {
    ajouterMessage('succes', 'citation_supprimee');
} else {
    ajouterMessage('erreur', 'citation_introuvable');
}
rediriger('admin.php');
