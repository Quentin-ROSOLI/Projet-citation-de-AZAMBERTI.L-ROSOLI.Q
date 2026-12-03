<?php
/*
 * admin_images.php — Administration, onglet « Images de fond » (administrateurs seulement)
 * Gère les images du diaporama de l'accueil :
 *   - ajouter une ou plusieurs images (vérifiées une par une, voir includes/images_fond.php) ;
 *   - masquer / réafficher une image sans la supprimer ;
 *   - supprimer une image (la ligne de la base et le fichier).
 * Toutes les actions sont des POST protégés par le jeton CSRF, avec un champ « action ».
 */
require_once 'includes/config.php';
exigerAdmin(); // vérification du rôle côté serveur

// Base pas encore mise à jour : on l'explique au lieu d'afficher une erreur technique
if (!tableImagesFondExiste()) {
    $titrePage = t('titre_images');
    require 'includes/debut_page.php';
    ?>
    <main id="contenu" class="contenu">
        <?php require 'includes/onglets_admin.php'; ?>
        <h1><?= afficher(t('titre_images')) ?></h1>
        <p class="message message-erreur" role="alert"><?= afficher(t('images_table_absente')) ?></p>
    </main>
    <?php
    require 'includes/fin_page.php';
    exit;
}

$refus = [];          // explications des images refusées (affichées dans la page)
$nombreAjoutees = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierRequetePost();
    $action = champTexte($_POST, 'action');

    if ($action === 'ajouter') {
        $fichiers = fichiersEnvoyes('images');

        if (!$fichiers) {
            $refus[] = t('aucune_image_choisie');
        } elseif (count($fichiers) > IMAGES_PAR_ENVOI) {
            $refus[] = t('images_trop_nombreuses', ['max' => IMAGES_PAR_ENVOI]);
        } else {
            $pdo = connexionBase('citations');

            // Chaque image est jugée seule : une image refusée n'empêche pas les autres
            foreach ($fichiers as $fichier) {
                $verification = verifierImageEnvoyee($fichier);
                if (!$verification['ok']) {
                    $refus[] = t('image_refusee', ['fichier' => nomOrigineImage($fichier), 'raison' => $verification['raison']]);
                    continue;
                }

                // Transaction : la ligne n'est gardée que si le fichier a bien été rangé
                $pdo->beginTransaction();
                try {
                    enregistrerImageFond($pdo, $fichier, $verification);
                    $pdo->commit();
                    $nombreAjoutees++;
                } catch (Exception $e) {
                    $pdo->rollBack();
                    error_log('[Citations] ' . $e);
                    $refus[] = t('image_refusee', ['fichier' => nomOrigineImage($fichier), 'raison' => t('image_erreur_serveur')]);
                }
            }
        }

        if ($nombreAjoutees > 0) {
            ajouterMessage('succes', 'images_ajoutees', ['nombre' => $nombreAjoutees]);
        }
        if (!$refus) {
            rediriger('admin_images.php'); // tout est accepté : on recharge la liste
        }
        // Sinon, la page s'affiche directement avec l'explication de chaque refus.

    } elseif ($action === 'afficher' || $action === 'masquer') {
        $id = champEntier($_POST, 'id');
        if (changerAffichageImageFond($id, $action === 'afficher')) {
            ajouterMessage('succes', $action === 'afficher' ? 'image_affichee' : 'image_masquee');
        } else {
            ajouterMessage('erreur', 'image_introuvable');
        }
        rediriger('admin_images.php');

    } elseif ($action === 'supprimer') {
        $id = champEntier($_POST, 'id');
        $supprimee = supprimerImageFond($id);
        ajouterMessage($supprimee ? 'succes' : 'erreur', $supprimee ? 'image_supprimee' : 'image_introuvable');
        rediriger('admin_images.php');

    } else {
        afficherPageErreur('erreur_requete', 400);
    }
}

$images = listeImagesFond(false);
$nombreAffichees = 0;
foreach ($images as $image) {
    if ($image['affichee'] && !$image['manquante']) {
        $nombreAffichees++;
    }
}

$titrePage = t('titre_images');
$nomPage   = 'admin-images';
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu">
        <?php require 'includes/onglets_admin.php'; ?>

        <h1><?= afficher(t('titre_images')) ?></h1>
        <p class="introduction"><?= afficher(t('images_introduction')) ?></p>

        <?php if ($refus) : ?>
            <div class="message message-erreur" role="alert">
                <p class="message-titre"><?= afficher(t('images_refusees', ['nombre' => count($refus)])) ?></p>
                <ul>
                    <?php foreach ($refus as $explication) : ?>
                        <li><?= afficher($explication) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Ajout : plusieurs images à la fois. script.js vérifie chaque image AVANT l'envoi
             (aperçu + verdict), mais c'est le serveur qui décide. -->
        <form class="formulaire carte formulaire-images" action="admin_images.php" method="post" enctype="multipart/form-data">
            <?= champCsrf() ?>
            <input type="hidden" name="action" value="ajouter">

            <h2 class="titre-formulaire"><?= afficher(t('images_ajouter_titre')) ?></h2>
            <?php require 'includes/regles_image.php'; ?>

            <label for="images"><?= afficher(t('images_choisir', ['max' => IMAGES_PAR_ENVOI])) ?></label>
            <input type="file" id="images" name="images[]" class="champ-image" multiple required
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                   aria-describedby="regles-image"<?= attributsReglesImage() ?>>
            <ul class="apercu-images" aria-live="polite" hidden></ul>

            <button type="submit" class="bouton"><?= afficher(t('images_envoyer')) ?></button>
        </form>

        <h2 class="titre-section"><?= afficher(t('images_liste_titre')) ?></h2>
        <p class="compteur"><?= afficher(t('images_compteur', ['affichees' => $nombreAffichees, 'total' => count($images)])) ?></p>

        <?php if ($nombreAffichees === 0) : ?>
            <p class="etat-vide"><?= afficher(t('images_aucune_affichee')) ?></p>
        <?php endif; ?>

        <?php if ($images) : ?>
            <ul class="grille-images">
                <?php foreach ($images as $image) : ?>
                    <?php
                    $estAffichee = $image['affichee'] && !$image['manquante'];
                    $nomAffiche  = $image['nom_origine'] !== '' ? $image['nom_origine'] : $image['fichier'];
                    ?>
                    <li class="carte carte-image<?= $estAffichee ? '' : ' carte-image-masquee' ?>">
                        <div class="vignette">
                            <?php if ($image['manquante']) : ?>
                                <span class="vignette-manquante"><?= afficher(t('image_fichier_manquant')) ?></span>
                            <?php else : ?>
                                <img src="<?= afficher(urlImageFond($image['fichier'])) ?>" alt="" loading="lazy" decoding="async"
                                     width="<?= (int) $image['largeur'] ?>" height="<?= (int) $image['hauteur'] ?>">
                            <?php endif; ?>
                            <span class="etiquette<?= $estAffichee ? ' etiquette-active' : '' ?>">
                                <?= afficher(t($estAffichee ? 'image_etat_affichee' : 'image_etat_masquee')) ?>
                            </span>
                        </div>

                        <div class="carte-image-infos">
                            <p class="carte-image-nom" title="<?= afficher($nomAffiche) ?>"><?= afficher($nomAffiche) ?></p>
                            <p class="texte-doux">
                                <?= afficher(t('image_details', [
                                    'largeur' => (int) $image['largeur'],
                                    'hauteur' => (int) $image['hauteur'],
                                    'taille'  => formaterTaille((int) $image['taille']),
                                ])) ?><br>
                                <?= afficher(t('ajoutee_le')) ?> <?= afficher(date(t('format_date'), strtotime($image['date_ajout']))) ?>
                            </p>

                            <div class="groupe-boutons">
                                <?php if (!$image['manquante']) : ?>
                                    <form action="admin_images.php" method="post">
                                        <?= champCsrf() ?>
                                        <input type="hidden" name="id" value="<?= (int) $image['id'] ?>">
                                        <input type="hidden" name="action" value="<?= $image['affichee'] ? 'masquer' : 'afficher' ?>">
                                        <button type="submit" class="bouton bouton-petit bouton-secondaire">
                                            <?= afficher(t($image['affichee'] ? 'image_masquer' : 'image_afficher')) ?>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <!-- Suppression : script.js demande une confirmation -->
                                <form class="formulaire-supprimer" action="admin_images.php" method="post"
                                      data-confirmation="<?= afficher(t('confirmer_suppression_image')) ?>">
                                    <?= champCsrf() ?>
                                    <input type="hidden" name="id" value="<?= (int) $image['id'] ?>">
                                    <input type="hidden" name="action" value="supprimer">
                                    <button type="submit" class="bouton bouton-petit bouton-danger"><?= afficher(t('supprimer')) ?></button>
                                </form>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>

<?php require 'includes/fin_page.php'; ?>
