<?php
/*
 * entete.php — Barre de navigation commune à toutes les pages
 * - à gauche : le nom du site ;
 * - au centre : les liens et le choix de la langue (repliés derrière « Menu » sur mobile) ;
 * - à droite : mode sombre, puis connexion (ou compte de l'utilisateur connecté).
 * Inclus par debut_page.php.
 */

$pageActuelle = basename($_SERVER['SCRIPT_NAME']);
$urlRetour    = urlPageActuelle();

// Liens du menu : page => clé de traduction
$liens = [
    'index.php'     => 'menu_accueil',
    'mur.php'       => 'menu_mur',
    'auteurs.php'   => 'menu_auteurs',
    'recherche.php' => 'menu_recherche',
    'quiz.php'      => 'menu_quiz',
    'ajouter.php'   => 'menu_ajouter',
];
if (estConnecte()) {
    $liens['favoris.php'] = 'menu_favoris';
}
if (estAdmin()) {
    $liens['admin.php'] = 'menu_admin';
}

// Pages rattachées à une rubrique du menu (ex. auteur.php appartient à « Auteurs »)
$rubriques = [
    'auteur.php'       => 'auteurs.php',
    'modifier.php'     => 'admin.php',
    'admin_images.php' => 'admin.php',
    'mot_de_passe.php' => 'admin.php',
];
$rubrique = $rubriques[$pageActuelle] ?? $pageActuelle;

// Thème proposé par le bouton : l'inverse du thème actuel
$themeSuivant = themeChoisi() === 'sombre' ? 'clair' : 'sombre';

// Le formulaire de connexion est déplié si l'adresse contient « connexion=1 »
$connexionOuverte = !estConnecte() && ($_GET['connexion'] ?? '') === '1';
?>
<header class="barre">
    <div class="barre-interieur">

        <a class="marque" href="index.php"><?= afficher(t('nom_court')) ?></a>

        <nav id="menu-principal" class="menu-principal" aria-label="<?= afficher(t('menu_principal')) ?>">
            <ul class="liens">
                <?php foreach ($liens as $page => $cle) : ?>
                    <li>
                        <a href="<?= $page ?>"<?= $page === $rubrique ? ' aria-current="page"' : '' ?>><?= afficher(t($cle)) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- Choix de la langue : formulaire POST protégé par un jeton CSRF -->
            <form class="choix-langue" action="langue.php" method="post">
                <?= champCsrf() ?>
                <input type="hidden" name="retour" class="champ-retour" value="<?= afficher($urlRetour) ?>">
                <span class="pour-lecteur-ecran"><?= afficher(t('langue')) ?></span>
                <button type="submit" name="langue" value="fr" lang="fr"
                        aria-pressed="<?= langueActuelle() === 'fr' ? 'true' : 'false' ?>">FR</button>
                <button type="submit" name="langue" value="en" lang="en"
                        aria-pressed="<?= langueActuelle() === 'en' ? 'true' : 'false' ?>">EN</button>
            </form>
        </nav>

        <div class="barre-actions">

            <!-- Mode sombre : script.js change le thème sans recharger la page -->
            <form class="formulaire-theme" action="theme.php" method="post">
                <?= champCsrf() ?>
                <input type="hidden" name="retour" class="champ-retour" value="<?= afficher($urlRetour) ?>">
                <input type="hidden" name="theme" value="<?= $themeSuivant ?>">
                <button type="submit" class="bouton-icone bouton-theme"
                        aria-label="<?= afficher(t($themeSuivant === 'sombre' ? 'theme_vers_sombre' : 'theme_vers_clair')) ?>"
                        title="<?= afficher(t($themeSuivant === 'sombre' ? 'theme_vers_sombre' : 'theme_vers_clair')) ?>">
                    <?= icone('lune') ?><?= icone('soleil') ?>
                </button>
            </form>

            <?php if (estConnecte()) : ?>
                <!-- Menu du compte : <details> s'ouvre et se ferme sans JavaScript -->
                <details class="deroulant">
                    <summary class="bouton-compte">
                        <?= icone('utilisateur') ?>
                        <span class="nom-compte"><?= afficher($_SESSION['identifiant']) ?></span>
                    </summary>
                    <div class="panneau">
                        <p class="panneau-info">
                            <?= afficher(t('connecte_en_tant_que')) ?>
                            <strong><?= afficher($_SESSION['identifiant']) ?></strong><br>
                            <span class="texte-doux"><?= afficher(t($_SESSION['role'] === 'admin' ? 'role_admin' : 'role_visiteur')) ?></span>
                        </p>
                        <a class="panneau-lien" href="favoris.php"><?= afficher(t('menu_favoris')) ?></a>
                        <?php if (estAdmin()) : ?>
                            <a class="panneau-lien" href="admin.php"><?= afficher(t('menu_admin')) ?></a>
                        <?php endif; ?>
                        <!-- Déconnexion en POST avec jeton CSRF -->
                        <form action="deconnexion.php" method="post">
                            <?= champCsrf() ?>
                            <button type="submit" class="bouton bouton-secondaire bouton-plein-largeur"><?= afficher(t('se_deconnecter')) ?></button>
                        </form>
                    </div>
                </details>
            <?php else : ?>
                <details id="connexion" class="deroulant deroulant-connexion"<?= $connexionOuverte ? ' open' : '' ?>>
                    <summary class="bouton bouton-petit"><?= afficher(t('connexion')) ?></summary>
                    <div class="panneau">
                        <form class="formulaire-connexion" action="connexion.php" method="post">
                            <?= champCsrf() ?>
                            <input type="hidden" name="retour" class="champ-retour" value="<?= afficher($urlRetour) ?>">

                            <label for="connexion-identifiant"><?= afficher(t('identifiant')) ?></label>
                            <input type="text" id="connexion-identifiant" name="identifiant"
                                   autocomplete="username" maxlength="50" required>

                            <label for="connexion-mot-de-passe"><?= afficher(t('mot_de_passe')) ?></label>
                            <input type="password" id="connexion-mot-de-passe" name="mot_de_passe"
                                   autocomplete="current-password" required>

                            <button type="submit" class="bouton bouton-plein-largeur"><?= afficher(t('valider')) ?></button>
                        </form>
                        <p class="panneau-bas">
                            <?= afficher(t('pas_de_compte')) ?>
                            <a href="inscription.php"><?= afficher(t('lien_inscription')) ?></a>
                        </p>
                    </div>
                </details>
            <?php endif; ?>

            <!-- Bouton « Menu » : visible seulement sur mobile (script.js) -->
            <button type="button" class="bouton-icone bouton-menu" aria-expanded="false" aria-controls="menu-principal"
                    aria-label="<?= afficher(t('menu_ouvrir')) ?>">
                <?= icone('menu') ?>
            </button>
        </div>
    </div>
</header>
