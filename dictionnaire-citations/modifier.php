<?php
/*
 * modifier.php — Modification d'une citation (réservé aux administrateurs)
 * GET  modifier.php?id=3 : affiche le formulaire pré-rempli
 * POST (+ jeton CSRF)    : enregistre les modifications
 */
require_once 'includes/config.php';
exigerAdmin();

$pdo = connexionBase('citations');

// L'id arrive par le formulaire (POST) ou par l'adresse (GET)
$id = $_SERVER['REQUEST_METHOD'] === 'POST' ? champEntier($_POST, 'id') : champEntier($_GET, 'id');

$requete = $pdo->prepare('SELECT id, auteur, texte FROM citations WHERE id = :id');
$requete->execute(['id' => $id]);
$citation = $requete->fetch();

if (!$citation) {
    ajouterMessage('erreur', 'citation_introuvable');
    rediriger('admin.php');
}

$erreurs = [];
$auteur = $citation['auteur'];
$texte  = $citation['texte'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierRequetePost();

    $auteur  = champTexte($_POST, 'auteur');
    $texte   = champTexte($_POST, 'texte');
    $erreurs = validerCitation($auteur, $texte);

    if (!$erreurs) {
        $requete = $pdo->prepare('UPDATE citations SET auteur = :auteur, texte = :texte WHERE id = :id');
        $requete->execute(['auteur' => $auteur, 'texte' => $texte, 'id' => $id]);

        ajouterMessage('succes', 'citation_modifiee');
        rediriger('admin.php');
    }
}

$titrePage = t('titre_modifier');
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu contenu-etroit">
        <h1><?= afficher(t('titre_modifier')) ?></h1>

        <?php if ($erreurs) : ?>
            <div class="message message-erreur" role="alert">
                <ul>
                    <?php foreach ($erreurs as $erreur) : ?>
                        <li><?= afficher(t($erreur)) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="formulaire carte" action="modifier.php" method="post">
            <?= champCsrf() ?>
            <input type="hidden" name="id" value="<?= (int) $citation['id'] ?>">

            <label for="auteur"><?= afficher(t('auteur')) ?></label>
            <input type="text" id="auteur" name="auteur" maxlength="<?= AUTEUR_MAX ?>" required
                   value="<?= afficher($auteur) ?>">

            <label for="texte"><?= afficher(t('citation')) ?></label>
            <textarea id="texte" name="texte" rows="6" maxlength="<?= TEXTE_MAX ?>" required><?= afficher($texte) ?></textarea>

            <div class="groupe-boutons">
                <button type="submit" class="bouton"><?= afficher(t('enregistrer')) ?></button>
                <a class="bouton bouton-secondaire" href="admin.php"><?= afficher(t('annuler')) ?></a>
            </div>
        </form>
    </main>

<?php require 'includes/fin_page.php'; ?>
