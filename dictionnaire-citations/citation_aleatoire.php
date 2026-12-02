<?php
/*
 * citation_aleatoire.php
 * Appelé par le carrousel (script.js) en lecture seule (GET).
 * Renvoie au format JSON une citation au hasard, différente de celle
 * affichée (son id est passé dans l'URL : ?exclure=3).
 * Le champ « favori » indique si l'utilisateur connecté l'a en favori.
 */
require_once 'includes/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store'); // toujours une nouvelle réponse, jamais une copie en cache

$idAExclure = champEntier($_GET, 'exclure');

$pdo = connexionBase('citations');
$sql = 'SELECT c.id, c.auteur, c.texte, (f.citation_id IS NOT NULL) AS favori
        FROM citations c
        LEFT JOIN favoris f ON f.citation_id = c.id AND f.utilisateur_id = :utilisateur
        WHERE c.id <> :exclure
        ORDER BY RAND() LIMIT 1';
$requete = $pdo->prepare($sql);
$requete->execute(['utilisateur' => idUtilisateur(), 'exclure' => $idAExclure]);
$citation = $requete->fetch();

// S'il n'existe qu'une seule citation, on la renvoie quand même (exclure = 0)
if (!$citation && $idAExclure > 0) {
    $requete->execute(['utilisateur' => idUtilisateur(), 'exclure' => 0]);
    $citation = $requete->fetch();
}

if ($citation) {
    $reponse = [
        'id'     => (int) $citation['id'],
        'auteur' => $citation['auteur'],
        'texte'  => $citation['texte'],
        'favori' => (bool) $citation['favori'],
    ];
} else {
    $reponse = null;
}

// Le JavaScript affichera ces textes avec textContent (jamais innerHTML)
echo json_encode($reponse, JSON_UNESCAPED_UNICODE);
