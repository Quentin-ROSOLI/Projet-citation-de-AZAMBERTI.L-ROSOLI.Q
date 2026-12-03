<?php
/*
 * favoris.php — « Mes favoris »
 * Liste les citations favorites de l'utilisateur connecté.
 * Quand on retire un favori avec le cœur, script.js fait disparaître la carte.
 */
require_once 'includes/config.php';
exigerConnexion();

$pdo = connexionBase('citations');
$requete = $pdo->prepare(
    'SELECT c.id, c.auteur, c.texte, 1 AS est_favori
     FROM favoris f
     JOIN citations c ON c.id = f.citation_id
     WHERE f.utilisateur_id = :utilisateur
     ORDER BY f.date_ajout DESC'
);
$requete->execute(['utilisateur' => idUtilisateur()]);
$citations = $requete->fetchAll();

$urlRetour = 'favoris.php'; // utilisé par carte_citation.php
$titrePage = t('titre_favoris');
$nomPage   = 'favoris';
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu contenu-lecture">
        <h1><?= afficher(t('titre_favoris')) ?></h1>

        <!-- Message affiché quand la liste est vide (script.js l'affiche aussi après le dernier retrait) -->
        <p id="favoris-vide" class="etat-vide"<?= $citations ? ' hidden' : '' ?>>
            <?= afficher(t('aucun_favori')) ?>
        </p>

        <?php if ($citations) : ?>
            <!-- data-modele : phrase avec {nombre}, utilisée par script.js pour mettre le compteur à jour -->
            <p id="compteur-favoris" class="introduction" data-modele="<?= afficher(t('nombre_favoris')) ?>"><?= afficher(t('nombre_favoris', ['nombre' => count($citations)])) ?></p>
            <ul id="liste-favoris" class="liste-cartes">
                <?php foreach ($citations as $citation) : ?>
                    <?php require 'includes/carte_citation.php'; ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>

<?php require 'includes/fin_page.php'; ?>
