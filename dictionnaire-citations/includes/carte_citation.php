<?php
/*
 * carte_citation.php — Affiche UNE citation sous forme de carte
 * (pages Recherche, Auteur et Mes favoris), avec :
 * - le lien vers la page de l'auteur ;
 * - le bouton « Copier » ;
 * - le bouton « cœur » des favoris.
 *
 * Variables attendues :
 *   $citation  : tableau avec id, auteur, texte, est_favori
 *                (et, pour la recherche, segments_texte et segments_auteur :
 *                 morceaux de texte dont certains sont surlignés)
 *   $urlRetour : page où revenir après le clic sur le cœur (sans JavaScript)
 * Variables facultatives (utilisées par le mur de citations, mur.php) :
 *   $urlAgrandir : adresse qui affiche la citation en plein écran ; ajoute le bouton « Agrandir »
 *   $classeCarte : classe CSS supplémentaire (ex. 'citation-courte')
 *
 * Ce fichier sert aussi de modèle (<template>) à script.js pour la recherche en direct
 * et pour les citations ajoutées au mur par « Afficher plus ».
 */

/**
 * Affiche un texte en surlignant les morceaux trouvés par la recherche.
 * $segments : liste de [texte, surligné (1 ou 0)].
 */
if (!function_exists('afficherSegments')) {
    function afficherSegments($segments)
    {
        $html = '';
        foreach ($segments as $segment) {
            $html .= $segment[1] ? '<mark>' . afficher($segment[0]) . '</mark>' : afficher($segment[0]);
        }
        return $html;
    }
}

$idFavori    = $citation['id'];
$estFavori   = !empty($citation['est_favori']);
$avecAgrandir = !empty($urlAgrandir);
?>
<li class="carte carte-citation citation-copiable<?= !empty($classeCarte) ? ' ' . afficher($classeCarte) : '' ?>"
    data-id="<?= (int) $citation['id'] ?>"<?= $avecAgrandir ? ' id="citation-' . (int) $citation['id'] . '"' : '' ?>>
    <blockquote class="carte-texte">
        <p class="texte-citation"><?= isset($citation['segments_texte']) ? afficherSegments($citation['segments_texte']) : afficher($citation['texte']) ?></p>
    </blockquote>

    <div class="carte-pied">
        <a class="auteur-citation lien-auteur" href="auteur.php?nom=<?= afficher(urlencode($citation['auteur'])) ?>"><?= isset($citation['segments_auteur']) ? afficherSegments($citation['segments_auteur']) : afficher($citation['auteur']) ?></a>

        <div class="actions-citation">
            <!-- Caché tant que script.js n'est pas chargé (la copie a besoin du JavaScript) -->
            <button type="button" class="bouton-icone bouton-copier" hidden
                    aria-label="<?= afficher(t('copier')) ?>" title="<?= afficher(t('copier')) ?>">
                <?= icone('copier') ?>
            </button>
            <?php require __DIR__ . '/bouton_favori.php'; ?>
            <?php if ($avecAgrandir) : ?>
                <!-- Plein écran : un lien (fonctionne sans JavaScript) ; script.js ouvre une fenêtre à la place -->
                <a class="bouton-icone bouton-agrandir" href="<?= afficher($urlAgrandir) ?>"
                   aria-label="<?= afficher(t('plein_ecran_ouvrir')) ?>" title="<?= afficher(t('plein_ecran_ouvrir')) ?>">
                    <?= icone('agrandir') ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</li>
