<?php
/*
 * favori.php
 * Ajoute ou retire une citation des favoris de l'utilisateur connecté.
 * Accepte uniquement un POST avec un jeton CSRF valide.
 * Champs : id (citation), action ('ajouter' ou 'retirer'), retour (page où revenir).
 *
 * - Appel par script.js (en-tête Accept: application/json) : réponse JSON,
 *   la page n'est pas rechargée.
 * - Formulaire classique (sans JavaScript) : redirection vers la page de retour.
 */
require_once 'includes/config.php';
exigerConnexion();   // non connecté : invitation à se connecter (JSON 401 ou redirection)
verifierRequetePost();

$idCitation = champEntier($_POST, 'id');
$action     = champTexte($_POST, 'action');
$retour     = urlRetourValide($_POST['retour'] ?? '');

if ($action !== 'ajouter' && $action !== 'retirer') {
    afficherPageErreur('erreur_requete', 400);
}

$pdo = connexionBase('citations');

// La citation existe-t-elle encore ?
$requete = $pdo->prepare('SELECT id FROM citations WHERE id = :id');
$requete->execute(['id' => $idCitation]);
if (!$requete->fetch()) {
    if (demandeJson()) {
        repondreJson(['ok' => false, 'message' => t('citation_introuvable')], 404);
    }
    ajouterMessage('erreur', 'citation_introuvable');
    rediriger($retour);
}

if ($action === 'ajouter') {
    // INSERT IGNORE : si le favori existe déjà, rien ne se passe (pas de doublon)
    $requete = $pdo->prepare('INSERT IGNORE INTO favoris (utilisateur_id, citation_id) VALUES (:utilisateur, :citation)');
    $cleMessage = 'favori_ajoute';
} else {
    // La condition sur utilisateur_id garantit qu'on ne touche qu'à SES favoris
    $requete = $pdo->prepare('DELETE FROM favoris WHERE utilisateur_id = :utilisateur AND citation_id = :citation');
    $cleMessage = 'favori_retire';
}
$requete->execute(['utilisateur' => idUtilisateur(), 'citation' => $idCitation]);

if (demandeJson()) {
    repondreJson([
        'ok'      => true,
        'favori'  => $action === 'ajouter',
        'message' => t($cleMessage),
    ]);
}

ajouterMessage('succes', $cleMessage);
rediriger($retour);
