<?php
/*
 * debut_page.php
 * Début commun à toutes les pages : <head>, barre de navigation et notifications.
 * Variables à définir AVANT d'inclure ce fichier :
 *   $titrePage  : titre de la page (obligatoire)
 *   $classeBody : 'page-accueil' ou 'page-interieure' (par défaut)
 *   $nomPage    : nom court utilisé par script.js (ex. 'favoris', 'recherche'), facultatif
 * La page continue ensuite avec <main id="contenu"> … </main>,
 * puis inclut fin_page.php.
 */
$classeBody = $classeBody ?? 'page-interieure';
$nomPage    = $nomPage ?? '';
?>
<!DOCTYPE html>
<html lang="<?= afficher(langueActuelle()) ?>"<?= attributTheme() ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= afficher($titrePage) ?> — <?= afficher(t('nom_site')) ?></title>
    <!-- ?v=… : date du fichier, pour que le navigateur prenne toujours la dernière version -->
    <link rel="stylesheet" href="<?= afficher(urlRessource('css/style.css')) ?>">
    <!-- Chargé dans <head> : script.js indique tout de suite au CSS que le JavaScript fonctionne -->
    <script src="<?= afficher(urlRessource('js/script.js')) ?>"></script>
</head>
<!-- data-textes : textes traduits utilisés par script.js (format JSON) -->
<body class="<?= afficher($classeBody) ?>"
      data-page="<?= afficher($nomPage) ?>"
      data-textes="<?= afficher(json_encode(textesJavascript(), JSON_UNESCAPED_UNICODE)) ?>">

    <a class="lien-evitement" href="#contenu"><?= afficher(t('aller_au_contenu')) ?></a>

    <?php require __DIR__ . '/entete.php'; ?>

    <!-- Notifications discrètes : messages du serveur + messages ajoutés par script.js -->
    <div id="notifications" class="notifications" aria-live="polite">
        <?php foreach (lireMessages() as $message) : ?>
            <?php $estSucces = $message['type'] === 'succes'; ?>
            <p class="notification notification-<?= $estSucces ? 'succes' : 'erreur' ?>" role="<?= $estSucces ? 'status' : 'alert' ?>">
                <?= afficher(t($message['cle'], $message['valeurs'] ?? [])) ?>
            </p>
        <?php endforeach; ?>
    </div>
