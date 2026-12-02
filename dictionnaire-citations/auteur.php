<?php
/*
 * auteur.php — Page d'un auteur
 * Exemple : auteur.php?nom=Victor%20Hugo
 * Liste toutes les citations de cet auteur (majuscules et accents ignorés
 * grâce à la collation utf8mb4_unicode_ci de la base).
 */
require_once 'includes/config.php';

$nom = champTexte($_GET, 'nom');
$citations = [];

if ($nom !== '' && mb_strlen($nom) <= AUTEUR_MAX) {
    $pdo = connexionBase('citations');
    $requete = $pdo->prepare(
        'SELECT c.id, c.auteur, c.texte, (f.citation_id IS NOT NULL) AS est_favori
         FROM citations c
         LEFT JOIN favoris f ON f.citation_id = c.id AND f.utilisateur_id = :utilisateur
         WHERE c.auteur = :nom
         ORDER BY c.date_ajout, c.id'
    );
    $requete->execute(['utilisateur' => idUtilisateur(), 'nom' => $nom]);
    $citations = $requete->fetchAll();
}

// Auteur inconnu : code 404 et lien vers la liste des auteurs
if (!$citations) {
    http_response_code(404);
}

// Le nom est affiché tel qu'il est écrit dans la base
$nomAffiche = $citations ? $citations[0]['auteur'] : t('auteur_introuvable');
$urlRetour  = urlPageActuelle();
$titrePage  = $nomAffiche;
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu contenu-lecture">
        <p class="fil"><a href="auteurs.php"><?= afficher(t('titre_auteurs')) ?></a></p>
        <h1 class="titre-auteur"><?= afficher($nomAffiche) ?></h1>

        <?php if (!$citations) : ?>
            <p class="etat-vide"><?= afficher(t('auteur_introuvable_texte')) ?></p>
        <?php else : ?>
            <p class="introduction"><?= afficher(t('nombre_citations_auteur', ['nombre' => count($citations)])) ?></p>
            <ul class="liste-cartes">
                <?php foreach ($citations as $citation) : ?>
                    <?php require 'includes/carte_citation.php'; ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>

<?php require 'includes/fin_page.php'; ?>
