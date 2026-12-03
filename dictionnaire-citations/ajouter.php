<?php
/*
 * ajouter.php — Formulaire « Ajout Citation »
 * Accessible à tous, sans connexion. La citation est enregistrée
 * tout de suite et devient visible par tout le monde.
 * Un administrateur peut joindre en même temps une image de fond pour l'accueil
 * (facultatif). La citation et l'image restent indépendantes : l'image rejoint
 * simplement le diaporama de l'accueil.
 */
require_once 'includes/config.php';

$erreurs = [];
$auteur = '';
$texte  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierRequetePost();

    $auteur = champTexte($_POST, 'auteur');
    $texte  = champTexte($_POST, 'texte');
    $erreurs = validerCitation($auteur, $texte);

    // Image de fond facultative : prise en compte SEULEMENT pour un administrateur
    // (un fichier envoyé par quelqu'un d'autre est ignoré, jamais enregistré).
    $image = null;
    $verification = null;
    if (estAdmin() && tableImagesFondExiste()) {
        $fichiers = fichiersEnvoyes('image');
        if ($fichiers) {
            $image = $fichiers[0];
            $verification = verifierImageEnvoyee($image);
            if (!$verification['ok']) {
                // On n'enregistre rien : l'administrateur corrige l'image et renvoie le tout
                $erreurs[] = t('image_refusee', ['fichier' => nomOrigineImage($image), 'raison' => $verification['raison']]);
            }
        }
    }

    if (!$erreurs) {
        $pdo = connexionBase('citations');

        // Transaction : la citation et l'image sont enregistrées ensemble, ou pas du tout
        $pdo->beginTransaction();
        try {
            $requete = $pdo->prepare('INSERT INTO citations (auteur, texte) VALUES (:auteur, :texte)');
            $requete->execute(['auteur' => $auteur, 'texte' => $texte]);
            if ($image !== null) {
                enregistrerImageFond($pdo, $image, $verification);
            }
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e; // page d'erreur générique, détail dans le journal
        }

        ajouterMessage('succes', $image !== null ? 'citation_et_image_ajoutees' : 'citation_ajoutee');
        // Redirection : évite de reposter la citation si on actualise la page
        rediriger('ajouter.php');
    }
}

$titrePage = t('titre_ajout');
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu contenu-etroit">
        <h1><?= afficher(t('titre_ajout')) ?></h1>

        <?php if ($erreurs) : ?>
            <div class="message message-erreur" role="alert">
                <ul>
                    <?php foreach ($erreurs as $erreur) : ?>
                        <!-- Les clés (ex. 'erreur_champs_vides') sont traduites ; le refus d'image est déjà un texte -->
                        <li><?= afficher(t($erreur)) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- multipart/form-data : nécessaire pour envoyer un fichier (champ réservé à l'administrateur) -->
        <?php $avecImage = estAdmin() && tableImagesFondExiste(); ?>
        <form class="formulaire carte" action="ajouter.php" method="post"<?= $avecImage ? ' enctype="multipart/form-data"' : '' ?>>
            <?= champCsrf() ?>

            <label for="auteur"><?= afficher(t('auteur')) ?></label>
            <input type="text" id="auteur" name="auteur" maxlength="<?= AUTEUR_MAX ?>" required
                   value="<?= afficher($auteur) ?>">

            <label for="texte" class="pour-lecteur-ecran"><?= afficher(t('citation')) ?></label>
            <textarea id="texte" name="texte" rows="6" maxlength="<?= TEXTE_MAX ?>" required
                      placeholder="<?= afficher(t('placeholder_citation')) ?>"><?= afficher($texte) ?></textarea>

            <?php if ($avecImage) : ?>
                <!-- Réservé à l'administrateur : ajouter une image de fond en même temps -->
                <fieldset class="champ-groupe">
                    <legend><?= afficher(t('image_avec_citation')) ?></legend>
                    <?php require 'includes/regles_image.php'; ?>
                    <label for="image" class="pour-lecteur-ecran"><?= afficher(t('image_avec_citation')) ?></label>
                    <input type="file" id="image" name="image" class="champ-image"
                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                           aria-describedby="regles-image"<?= attributsReglesImage() ?>>
                    <ul class="apercu-images" aria-live="polite" hidden></ul>
                </fieldset>
            <?php endif; ?>

            <button type="submit" class="bouton"><?= afficher(t('poster')) ?></button>
        </form>
    </main>

<?php require 'includes/fin_page.php'; ?>
