<?php
/*
 * icones.php
 * Petites icônes dessinées en SVG (aucune bibliothèque, aucun fichier externe).
 * Utilisation : <?= icone('coeur') ?>
 * Les icônes sont décoratives (aria-hidden) : chaque bouton a aussi
 * un texte lisible par les lecteurs d'écran.
 */

function icone($nom)
{
    // Tracés SVG de chaque icône (dessinés sur une grille de 24 × 24)
    $traces = [
        'coeur'       => '<path d="M12 20.3s-7.4-4.5-9.2-9.1C1.5 7.9 3.5 4.6 7 4.6c2.1 0 3.6 1.2 5 3 1.4-1.8 2.9-3 5-3 3.5 0 5.5 3.3 4.2 6.6-1.8 4.6-9.2 9.1-9.2 9.1z"/>',
        'copier'      => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/>',
        'precedent'   => '<path d="M15 6l-6 6 6 6"/>',
        'suivant'     => '<path d="M9 6l6 6-6 6"/>',
        'pause'       => '<path d="M9 6v12M15 6v12"/>',
        'lecture'     => '<path d="M8 5.5v13l11-6.5z"/>',
        'lune'        => '<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/>',
        'soleil'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/>',
        'recherche'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'menu'        => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'fermer'      => '<path d="M6 6l12 12M18 6L6 18"/>',
        'utilisateur' => '<circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-3.8 4.5-6 8-6s6.5 2.2 8 6"/>',
        'agrandir'    => '<path d="M14 4h6v6M10 20H4v-6M20 4l-6.5 6.5M4 20l6.5-6.5"/>',
    ];

    if (!isset($traces[$nom])) {
        return '';
    }
    return '<svg class="icone icone-' . $nom . '" viewBox="0 0 24 24" width="20" height="20" fill="none" '
         . 'stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" '
         . 'aria-hidden="true" focusable="false">' . $traces[$nom] . '</svg>';
}
