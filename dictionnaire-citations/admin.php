<?php
/*
 * admin.php — Administration (réservée aux administrateurs), onglet « Citations »
 * Liste toutes les citations avec les boutons « Modifier » et « Supprimer ».
 * Les autres onglets : admin_images.php (images de fond) et mot_de_passe.php.
 */
require_once 'includes/config.php';
exigerAdmin(); // vérification du rôle côté serveur

$pdo = connexionBase('citations');
$requete = $pdo->prepare('SELECT id, auteur, texte, date_ajout FROM citations ORDER BY date_ajout DESC, id DESC');
$requete->execute();
$citations = $requete->fetchAll();

$titrePage = t('titre_admin');
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu">
        <?php require 'includes/onglets_admin.php'; ?>

        <div class="titre-avec-action">
            <h1><?= afficher(t('titre_admin')) ?></h1>
            <a class="bouton" href="ajouter.php"><?= afficher(t('menu_ajouter')) ?></a>
        </div>

        <?php if (!$citations) : ?>
            <p><?= afficher(t('aucune_citation')) ?></p>
        <?php else : ?>
            <p class="compteur"><?= afficher(t('nombre_citations', ['nombre' => count($citations)])) ?></p>

            <table class="tableau">
                <thead>
                    <tr>
                        <th scope="col"><?= afficher(t('auteur')) ?></th>
                        <th scope="col"><?= afficher(t('citation')) ?></th>
                        <th scope="col"><?= afficher(t('ajoutee_le')) ?></th>
                        <th scope="col"><?= afficher(t('actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($citations as $citation) : ?>
                        <tr>
                            <!-- data-label : titre de la colonne, affiché sur mobile (voir style.css) -->
                            <td class="colonne-auteur" data-label="<?= afficher(t('auteur')) ?>"><?= afficher($citation['auteur']) ?></td>
                            <td class="colonne-texte" data-label="<?= afficher(t('citation')) ?>"><?= afficher($citation['texte']) ?></td>
                            <td class="colonne-date" data-label="<?= afficher(t('ajoutee_le')) ?>">
                                <?= afficher(date(t('format_date'), strtotime($citation['date_ajout']))) ?>
                            </td>
                            <td class="colonne-actions">
                                <a class="bouton bouton-petit bouton-secondaire" href="modifier.php?id=<?= (int) $citation['id'] ?>"><?= afficher(t('modifier')) ?></a>

                                <!-- Suppression : POST + jeton CSRF ; script.js demande une confirmation -->
                                <form class="formulaire-supprimer" action="supprimer.php" method="post"
                                      data-confirmation="<?= afficher(t('confirmer_suppression')) ?>">
                                    <?= champCsrf() ?>
                                    <input type="hidden" name="id" value="<?= (int) $citation['id'] ?>">
                                    <button type="submit" class="bouton bouton-petit bouton-danger"><?= afficher(t('supprimer')) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>

<?php require 'includes/fin_page.php'; ?>
