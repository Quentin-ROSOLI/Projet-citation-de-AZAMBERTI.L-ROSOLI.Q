<?php
/*
 * inscription.php — Création d'un compte
 * Champs : identifiant, mot de passe, confirmation.
 * Règles : identifiant unique (3 à 30 caractères : lettres, chiffres, . _ -),
 * mot de passe d'au moins 8 caractères.
 * Un nouveau compte est TOUJOURS « visiteur » : le rôle est écrit dans
 * la requête SQL, il ne vient jamais du formulaire.
 */
require_once 'includes/config.php';

// Déjà connecté : pas besoin de créer un compte
if (estConnecte()) {
    rediriger('index.php');
}

$erreurs = [];
$identifiant = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierRequetePost();

    $identifiant  = champTexte($_POST, 'identifiant');
    $motDePasse   = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';
    if (!is_string($motDePasse) || !is_string($confirmation)) {
        $motDePasse = $confirmation = '';
    }

    // --- Validation côté serveur ---
    if (!preg_match(IDENTIFIANT_MOTIF, $identifiant)) {
        $erreurs[] = 'erreur_identifiant_format';
    }
    // Longueur et confirmation : mêmes règles partout (voir fonctions.php)
    $erreurs = array_merge($erreurs, validerNouveauMotDePasse($motDePasse, $confirmation));

    $pdo = connexionBase('authentification');

    // L'identifiant est-il déjà pris ?
    if (!$erreurs) {
        $requete = $pdo->prepare('SELECT id FROM utilisateurs WHERE identifiant = :identifiant');
        $requete->execute(['identifiant' => $identifiant]);
        if ($requete->fetch()) {
            $erreurs[] = 'erreur_identifiant_pris';
        }
    }

    // --- Création du compte ---
    if (!$erreurs) {
        try {
            $requete = $pdo->prepare(
                "INSERT INTO utilisateurs (identifiant, mot_de_passe, role) VALUES (:identifiant, :hachage, 'visiteur')"
            );
            $requete->execute([
                'identifiant' => $identifiant,
                'hachage'     => password_hash($motDePasse, PASSWORD_DEFAULT),
            ]);

            ajouterMessage('succes', 'inscription_reussie');
            rediriger('index.php?connexion=1'); // le formulaire de connexion s'ouvre
        } catch (PDOException $e) {
            // Code 23000 : la contrainte UNIQUE a refusé un identifiant créé au même moment
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $erreurs[] = 'erreur_identifiant_pris';
        }
    }
}

$titrePage = t('titre_inscription');
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu contenu-etroit">
        <h1><?= afficher(t('titre_inscription')) ?></h1>

        <?php if ($erreurs) : ?>
            <div class="message message-erreur" role="alert">
                <ul>
                    <?php foreach ($erreurs as $erreur) : ?>
                        <li><?= afficher(t($erreur)) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="formulaire carte" action="inscription.php" method="post">
            <?= champCsrf() ?>

            <label for="identifiant"><?= afficher(t('identifiant')) ?></label>
            <input type="text" id="identifiant" name="identifiant" required
                   minlength="3" maxlength="30" autocomplete="username"
                   aria-describedby="aide-identifiant" value="<?= afficher($identifiant) ?>">
            <p id="aide-identifiant" class="aide"><?= afficher(t('aide_identifiant')) ?></p>

            <label for="mot_de_passe"><?= afficher(t('mot_de_passe')) ?></label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required
                   minlength="<?= MOT_DE_PASSE_MIN ?>" maxlength="<?= MOT_DE_PASSE_MAX_OCTETS ?>"
                   autocomplete="new-password" aria-describedby="aide-mot-de-passe">
            <p id="aide-mot-de-passe" class="aide"><?= afficher(t('aide_mot_de_passe')) ?></p>

            <label for="confirmation"><?= afficher(t('confirmation_mot_de_passe')) ?></label>
            <input type="password" id="confirmation" name="confirmation" required
                   minlength="<?= MOT_DE_PASSE_MIN ?>" maxlength="<?= MOT_DE_PASSE_MAX_OCTETS ?>"
                   autocomplete="new-password">

            <button type="submit" class="bouton"><?= afficher(t('creer_compte')) ?></button>
        </form>
    </main>

<?php require 'includes/fin_page.php'; ?>
