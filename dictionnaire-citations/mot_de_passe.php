<?php
/*
 * mot_de_passe.php — Administration, onglet « Mot de passe » (administrateurs seulement)
 * Permet à l'administrateur connecté de choisir un nouveau mot de passe.
 * - Le mot de passe actuel est demandé : une session laissée ouverte sur un
 *   ordinateur ne suffit pas pour changer le mot de passe.
 * - Seul le hachage password_hash() est enregistré ; aucun mot de passe
 *   n'est jamais réaffiché dans la page.
 * Mot de passe oublié ? Voir outils/changer_mot_de_passe.php (ligne de commande).
 */
require_once 'includes/config.php';
exigerAdmin();

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierRequetePost();

    $actuel       = $_POST['mot_de_passe_actuel'] ?? '';
    $nouveau      = $_POST['nouveau_mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';
    if (!is_string($actuel) || !is_string($nouveau) || !is_string($confirmation)) {
        $actuel = $nouveau = $confirmation = '';
    }

    $pdo = connexionBase('authentification');
    $requete = $pdo->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = :id');
    $requete->execute(['id' => idUtilisateur()]);
    $hachageActuel = $requete->fetchColumn();

    // 1. Le mot de passe actuel doit être le bon
    if ($hachageActuel === false || !password_verify($actuel, $hachageActuel)) {
        $erreurs[] = 'erreur_mot_de_passe_actuel';
    } else {
        // 2. Le nouveau : mêmes règles qu'à l'inscription, et différent de l'actuel
        $erreurs = validerNouveauMotDePasse($nouveau, $confirmation);
        if (!$erreurs && $nouveau === $actuel) {
            $erreurs[] = 'erreur_mot_de_passe_identique';
        }
    }

    if (!$erreurs) {
        $miseAJour = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :hachage WHERE id = :id');
        $miseAJour->execute([
            'hachage' => password_hash($nouveau, PASSWORD_DEFAULT),
            'id'      => idUtilisateur(),
        ]);

        // Nouvel identifiant de session et nouveau jeton CSRF après un changement sensible
        session_regenerate_id(true);
        unset($_SESSION['jeton_csrf']);

        ajouterMessage('succes', 'mot_de_passe_modifie');
        rediriger('mot_de_passe.php');
    }
}

$titrePage = t('titre_mot_de_passe');
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu">
        <?php require 'includes/onglets_admin.php'; ?>

        <div class="contenu-etroit-bloc">
            <h1><?= afficher(t('titre_mot_de_passe')) ?></h1>
            <p class="introduction">
                <?= afficher(t('mot_de_passe_introduction', ['identifiant' => $_SESSION['identifiant']])) ?>
            </p>

            <?php if ($erreurs) : ?>
                <div class="message message-erreur" role="alert">
                    <ul>
                        <?php foreach ($erreurs as $erreur) : ?>
                            <li><?= afficher(t($erreur)) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Les champs ne sont jamais pré-remplis : aucun mot de passe n'est renvoyé au navigateur -->
            <form class="formulaire carte" action="mot_de_passe.php" method="post">
                <?= champCsrf() ?>
                <!-- Aide les gestionnaires de mots de passe à reconnaître le compte -->
                <input type="text" name="identifiant" value="<?= afficher($_SESSION['identifiant']) ?>"
                       autocomplete="username" hidden>

                <label for="mot_de_passe_actuel"><?= afficher(t('mot_de_passe_actuel')) ?></label>
                <input type="password" id="mot_de_passe_actuel" name="mot_de_passe_actuel" required
                       autocomplete="current-password">

                <label for="nouveau_mot_de_passe"><?= afficher(t('nouveau_mot_de_passe')) ?></label>
                <input type="password" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" required
                       minlength="<?= MOT_DE_PASSE_MIN ?>" maxlength="<?= MOT_DE_PASSE_MAX_OCTETS ?>"
                       autocomplete="new-password" aria-describedby="aide-nouveau">
                <p id="aide-nouveau" class="aide"><?= afficher(t('aide_nouveau_mot_de_passe')) ?></p>

                <label for="confirmation"><?= afficher(t('confirmation_mot_de_passe')) ?></label>
                <input type="password" id="confirmation" name="confirmation" required
                       minlength="<?= MOT_DE_PASSE_MIN ?>" maxlength="<?= MOT_DE_PASSE_MAX_OCTETS ?>"
                       autocomplete="new-password">

                <button type="submit" class="bouton"><?= afficher(t('changer_mot_de_passe')) ?></button>
            </form>

            <p class="aide-bas texte-doux"><?= afficher(t('mot_de_passe_oublie_aide')) ?></p>
        </div>
    </main>

<?php require 'includes/fin_page.php'; ?>
