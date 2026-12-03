<?php
/*
 * regles_image.php — Rappel des règles des images de fond, affiché au-dessus
 * des champs d'envoi d'image (admin_images.php et ajouter.php).
 * Les valeurs viennent de config.php : le texte suit toujours les vraies règles.
 */
?>
<div id="regles-image" class="regles-image">
    <p><?= afficher(t('regles_image_titre')) ?></p>
    <ul>
        <li><?= afficher(t('regle_formats')) ?></li>
        <li><?= afficher(t('regle_poids', ['max' => formaterTaille(tailleMaxImage())])) ?></li>
        <li><?= afficher(t('regle_dimensions', ['min_largeur' => IMAGE_LARGEUR_MIN, 'min_hauteur' => IMAGE_HAUTEUR_MIN, 'max_largeur' => IMAGE_LARGEUR_MAX])) ?></li>
        <li><?= afficher(t('regle_ratio', ['ratio_min' => formaterRatio(IMAGE_RATIO_MIN), 'ratio_max' => formaterRatio(IMAGE_RATIO_MAX)])) ?></li>
    </ul>
</div>
