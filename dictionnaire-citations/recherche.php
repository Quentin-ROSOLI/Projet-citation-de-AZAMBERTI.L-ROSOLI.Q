<?php
/*
 * recherche.php — Recherche en direct
 * - Avec JavaScript : les résultats s'affichent pendant la frappe. script.js
 *   appelle cette même page avec l'en-tête « Accept: application/json »
 *   et reçoit les résultats en JSON.
 * - Sans JavaScript : on tape sa recherche et on appuie sur Entrée.
 * La recherche ignore majuscules et accents, accepte les débuts de mots
 * et les petites fautes de frappe (voir includes/moteur_recherche.php).
 * Simple lecture (GET) : pas besoin de jeton CSRF.
 */
require_once 'includes/config.php';
require_once 'includes/moteur_recherche.php';

$recherche = champTexte($_GET, 'q');
$erreur    = '';
$resultats = [];

if (mb_strlen($recherche) > RECHERCHE_MAX) {
    $erreur = 'erreur_recherche_longue';
} elseif (mb_strlen($recherche) >= RECHERCHE_MIN) {
    $resultats = rechercherCitations($recherche, idUtilisateur());
}

// --- Réponse JSON pour script.js ---
if (demandeJson()) {
    $liste = [];
    foreach ($resultats as $resultat) {
        $liste[] = [
            'id'              => (int) $resultat['id'],
            'auteur'          => $resultat['auteur'],
            'favori'          => $resultat['est_favori'],
            'segments_auteur' => $resultat['segments_auteur'],
            'segments_texte'  => $resultat['segments_texte'],
        ];
    }
    repondreJson([
        'ok'        => $erreur === '',
        'message'   => $erreur === '' ? '' : t($erreur),
        'recherche' => $recherche,
        'resultats' => $liste,
    ]);
}

// --- Page HTML ---
$urlRetour  = urlPageActuelle(); // pour revenir sur la même recherche (sans JavaScript)
$titrePage  = t('titre_recherche');
$nomPage    = 'recherche';
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu contenu-lecture">
        <h1><?= afficher(t('titre_recherche')) ?></h1>
        <p class="introduction"><?= afficher(t('recherche_introduction')) ?></p>

        <!-- Pas de bouton : script.js lance la recherche pendant la frappe (Entrée fonctionne sans JavaScript) -->
        <form id="formulaire-recherche" class="formulaire-recherche" action="recherche.php" method="get" role="search">
            <label for="q" class="pour-lecteur-ecran"><?= afficher(t('titre_recherche')) ?></label>
            <?= icone('recherche') ?>
            <input type="search" id="q" name="q" maxlength="<?= RECHERCHE_MAX ?>" autocomplete="off"
                   placeholder="<?= afficher(t('placeholder_recherche')) ?>" value="<?= afficher($recherche) ?>"
                   aria-describedby="etat-recherche">
        </form>

        <!-- Nombre de résultats, annoncé aux lecteurs d'écran -->
        <p id="etat-recherche" class="etat-recherche" role="status">
            <?php if ($erreur !== '') : ?>
                <?= afficher(t($erreur)) ?>
            <?php elseif ($recherche !== '' && mb_strlen($recherche) < RECHERCHE_MIN) : ?>
                <?= afficher(t('recherche_trop_court')) ?>
            <?php elseif ($recherche !== '') : ?>
                <?= afficher(t($resultats ? 'recherche_resultats' : 'recherche_aucun', ['nombre' => count($resultats), 'recherche' => $recherche])) ?>
            <?php endif; ?>
        </p>

        <ul id="resultats-recherche" class="liste-cartes">
            <?php foreach ($resultats as $citation) : ?>
                <?php require 'includes/carte_citation.php'; ?>
            <?php endforeach; ?>
        </ul>

        <!-- Modèle de carte vide, recopié par script.js pour chaque résultat -->
        <template id="modele-carte">
            <?php
            $citation = ['id' => 0, 'auteur' => '', 'texte' => '', 'est_favori' => false];
            require 'includes/carte_citation.php';
            ?>
        </template>
    </main>

<?php require 'includes/fin_page.php'; ?>
