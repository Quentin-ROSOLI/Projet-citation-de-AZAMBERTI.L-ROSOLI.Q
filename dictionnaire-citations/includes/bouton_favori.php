<?php
/*
 * bouton_favori.php — Bouton « cœur » d'une citation
 * - utilisateur connecté : formulaire POST (+ jeton CSRF) vers favori.php ;
 *   script.js l'envoie en arrière-plan, sans recharger la page ;
 * - visiteur non connecté : lien qui l'invite à se connecter.
 *
 * Variables attendues :
 *   $idFavori  : id de la citation
 *   $estFavori : true si la citation est déjà dans les favoris
 *   $urlRetour : page où revenir (seulement si le JavaScript est désactivé)
 */
$texteBouton = t($estFavori ? 'favori_retirer' : 'favori_ajouter');
?>
<?php if (estConnecte()) : ?>
    <form class="formulaire-favori" action="favori.php" method="post">
        <?= champCsrf() ?>
        <input type="hidden" name="id" value="<?= (int) $idFavori ?>">
        <input type="hidden" name="action" value="<?= $estFavori ? 'retirer' : 'ajouter' ?>">
        <input type="hidden" name="retour" value="<?= afficher($urlRetour) ?>">
        <button type="submit" class="bouton-icone bouton-coeur" aria-pressed="<?= $estFavori ? 'true' : 'false' ?>"
                aria-label="<?= afficher($texteBouton) ?>" title="<?= afficher($texteBouton) ?>">
            <?= icone('coeur') ?>
        </button>
    </form>
<?php else : ?>
    <a class="bouton-icone bouton-coeur coeur-invite" href="<?= afficher(urlAvecConnexion($urlRetour)) ?>"
       aria-label="<?= afficher(t('favori_invite')) ?>" title="<?= afficher(t('favori_invite')) ?>">
        <?= icone('coeur') ?>
    </a>
<?php endif; ?>
