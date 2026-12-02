<?php
/*
 * page_erreur.php
 * Page d'erreur simple, affichée par afficherPageErreur().
 * Elle ne montre jamais le détail technique de l'erreur.
 * Elle n'utilise pas la barre de navigation : si l'erreur vient de la base
 * de données, il vaut mieux ne rien lui demander de plus.
 * Variable disponible : $cleMessage (clé de traduction du message).
 */
?>
<!DOCTYPE html>
<html lang="<?= afficher(langueActuelle()) ?>"<?= attributTheme() ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= afficher(t('titre_erreur')) ?> — <?= afficher(t('nom_site')) ?></title>
    <link rel="stylesheet" href="<?= afficher(urlRessource('css/style.css')) ?>">
</head>
<body class="page-interieure">
    <main class="contenu contenu-etroit page-erreur">
        <h1><?= afficher(t('titre_erreur')) ?></h1>
        <p class="message message-erreur"><?= afficher(t($cleMessage)) ?></p>
        <p><a class="bouton" href="index.php"><?= afficher(t('retour_accueil')) ?></a></p>
    </main>
</body>
</html>
