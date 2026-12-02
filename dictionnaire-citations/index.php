<?php
/*
 * index.php — Page d'accueil
 * « Bienvenue », image de fond plein écran, citation au centre et
 * connexion en haut à droite. Deux défilements indépendants (script.js) :
 * - le carrousel change la citation toutes les 15 secondes
 *   (boutons Précédente / Pause / Suivante) ;
 * - le diaporama change l'image de fond toutes les 10 secondes, en fondu.
 * Les images sont gérées dans Administration > Images de fond.
 */
require_once 'includes/config.php';

$pdo = connexionBase('citations');

// La jointure avec « favoris » indique si l'utilisateur connecté a mis la citation en favori
// (pour un visiteur non connecté, l'id 0 ne correspond à aucun favori).
$debutRequete = 'SELECT c.id, c.auteur, c.texte, (f.citation_id IS NOT NULL) AS est_favori
                 FROM citations c
                 LEFT JOIN favoris f ON f.citation_id = c.id AND f.utilisateur_id = :utilisateur';

// index.php?citation=3 affiche d'abord la citation n° 3
$citation  = false;
$idDemande = champEntier($_GET, 'citation');
if ($idDemande > 0) {
    $requete = $pdo->prepare($debutRequete . ' WHERE c.id = :id');
    $requete->execute(['utilisateur' => idUtilisateur(), 'id' => $idDemande]);
    $citation = $requete->fetch();
}

// Sinon : une citation au hasard
if (!$citation) {
    $requete = $pdo->prepare($debutRequete . ' ORDER BY RAND() LIMIT 1');
    $requete->execute(['utilisateur' => idUtilisateur()]);
    $citation = $requete->fetch(); // false si la table est vide
}

// Images de fond à montrer, dans un ordre au hasard (la première est affichée tout de suite)
$imagesFond = adressesImagesFond();

$titrePage  = t('bienvenue');
$classeBody = 'page-accueil';
$nomPage    = 'accueil';
require 'includes/debut_page.php';
?>

    <!-- Image de fond plein écran (décorative). data-images : liste des images
         du diaporama, lue par script.js. Sans image, un fond sombre uni s'affiche. -->
    <div id="fond" class="fond" aria-hidden="true"
         data-images="<?= afficher(json_encode($imagesFond, JSON_UNESCAPED_SLASHES)) ?>">
        <?php if ($imagesFond) : ?>
            <img class="fond-image visible" src="<?= afficher($imagesFond[0]) ?>" alt="" decoding="async">
        <?php endif; ?>
    </div>

    <main id="contenu" class="scene">
        <h1 class="titre-bienvenue"><?= afficher(t('bienvenue')) ?></h1>

        <?php if ($citation) : ?>
            <?php
            $idFavori  = $citation['id'];
            $estFavori = (bool) $citation['est_favori'];
            $urlRetour = 'index.php?citation=' . (int) $citation['id'];
            ?>
            <!-- data-id et data-favori : état de départ lu par script.js -->
            <section id="carrousel" class="carrousel citation-copiable"
                     aria-roledescription="carousel" aria-label="<?= afficher(t('carrousel')) ?>"
                     data-id="<?= (int) $citation['id'] ?>" data-favori="<?= $estFavori ? '1' : '0' ?>">

                <figure id="citation" class="citation" aria-live="off">
                    <blockquote>
                        <p id="citation-texte" class="texte-citation"><?= afficher($citation['texte']) ?></p>
                    </blockquote>
                    <figcaption>
                        <a id="citation-auteur" class="auteur-citation lien-auteur"
                           href="auteur.php?nom=<?= afficher(urlencode($citation['auteur'])) ?>"><?= afficher($citation['auteur']) ?></a>
                    </figcaption>
                </figure>

                <div class="commandes">
                    <!-- Boutons du carrousel : cachés tant que script.js n'a pas démarré -->
                    <div class="commandes-carrousel" hidden>
                        <button type="button" id="bouton-precedente" class="bouton-icone bouton-sur-image" disabled
                                aria-label="<?= afficher(t('carrousel_precedente')) ?>" title="<?= afficher(t('carrousel_precedente')) ?>">
                            <?= icone('precedent') ?>
                        </button>
                        <button type="button" id="bouton-pause" class="bouton-icone bouton-sur-image" aria-pressed="false"
                                aria-label="<?= afficher(t('carrousel_pause')) ?>" title="<?= afficher(t('carrousel_pause')) ?>">
                            <?= icone('pause') ?><?= icone('lecture') ?>
                        </button>
                        <button type="button" id="bouton-suivante" class="bouton-icone bouton-sur-image"
                                aria-label="<?= afficher(t('carrousel_suivante')) ?>" title="<?= afficher(t('carrousel_suivante')) ?>">
                            <?= icone('suivant') ?>
                        </button>
                    </div>

                    <span class="separateur" aria-hidden="true"></span>

                    <div id="actions-accueil" class="actions-citation">
                        <button type="button" class="bouton-icone bouton-sur-image bouton-copier" hidden
                                aria-label="<?= afficher(t('copier')) ?>" title="<?= afficher(t('copier')) ?>">
                            <?= icone('copier') ?>
                        </button>
                        <?php require 'includes/bouton_favori.php'; ?>
                    </div>
                </div>
            </section>
        <?php else : ?>
            <p class="citation-vide">
                <?= afficher(t('aucune_citation')) ?>
                <a href="ajouter.php"><?= afficher(t('ajouter_premiere')) ?></a>
            </p>
        <?php endif; ?>
    </main>

<?php require 'includes/fin_page.php'; ?>
