<?php
/*
 * onglets_admin.php — Onglets communs aux pages d'administration :
 * Citations | Images de fond | Mot de passe.
 * Inclus au début du <main> de admin.php, admin_images.php et mot_de_passe.php.
 */
$ongletsAdmin = [
    'admin.php'        => 'onglet_citations',
    'admin_images.php' => 'onglet_images',
    'mot_de_passe.php' => 'onglet_mot_de_passe',
];
$ongletActuel = basename($_SERVER['SCRIPT_NAME']);
?>
<nav class="onglets" aria-label="<?= afficher(t('menu_admin')) ?>">
    <?php foreach ($ongletsAdmin as $page => $cle) : ?>
        <a class="onglet" href="<?= $page ?>"<?= $page === $ongletActuel ? ' aria-current="page"' : '' ?>><?= afficher(t($cle)) ?></a>
    <?php endforeach; ?>
</nav>
