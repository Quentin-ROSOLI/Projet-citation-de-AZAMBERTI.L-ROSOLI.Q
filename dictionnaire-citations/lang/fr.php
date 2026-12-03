<?php
/*
 * lang/fr.php — Textes de l'interface en français (langue par défaut).
 * Chaque clé doit aussi exister dans lang/en.php.
 * Les {mots} entre accolades sont remplacés par la fonction t() (ou par script.js).
 * Si vous changez une limite dans config.php, mettez aussi le texte à jour ici.
 */
return [
    // Général
    'nom_site'              => 'Dictionnaire de citations littéraires',
    'nom_court'             => 'Citations',
    'bienvenue'             => 'Bienvenue',
    'aller_au_contenu'      => 'Aller au contenu',
    'retour_accueil'        => 'Retour à l’accueil',
    'titre_erreur'          => 'Une erreur est survenue',
    'format_date'           => 'd/m/Y à H:i',
    'fermer'                => 'Fermer',
    'erreur_reseau'         => 'Connexion au serveur impossible. Réessayez.',

    // Barre de navigation
    'menu_principal'        => 'Menu principal',
    'menu_ouvrir'           => 'Ouvrir le menu',
    'menu_accueil'          => 'Accueil',
    'menu_mur'              => 'Mur',
    'menu_auteurs'          => 'Auteurs',
    'menu_recherche'        => 'Rechercher',
    'menu_quiz'             => 'Quiz',
    'menu_ajouter'          => 'Ajouter une citation',
    'menu_favoris'          => 'Mes favoris',
    'menu_admin'            => 'Administration',
    'langue'                => 'Langue',
    'theme_vers_sombre'     => 'Activer le mode sombre',
    'theme_vers_clair'      => 'Activer le mode clair',

    // Connexion
    'connexion'             => 'Connexion',
    'identifiant'           => 'Identifiant',
    'mot_de_passe'          => 'Mot de passe',
    'valider'               => 'Valider',
    'pas_de_compte'         => 'Pas encore de compte ?',
    'lien_inscription'      => 'Créer un compte',
    'connecte_en_tant_que'  => 'Connecté :',
    'role_admin'            => 'administrateur',
    'role_visiteur'         => 'visiteur',
    'se_deconnecter'        => 'Se déconnecter',

    // Accueil et carrousel
    'carrousel'             => 'Citations',
    'carrousel_precedente'  => 'Citation précédente',
    'carrousel_suivante'    => 'Citation suivante',
    'carrousel_pause'       => 'Mettre en pause',
    'carrousel_lecture'     => 'Reprendre le défilement',
    'aucune_citation'       => 'Aucune citation pour l’instant.',
    'ajouter_premiere'      => 'Ajoutez la première.',

    // Boutons sur les citations
    'copier'                => 'Copier la citation',
    'copie_reussie'         => 'Citation copiée.',
    'copie_echec'           => 'La copie a échoué.',
    'favori_ajouter'        => 'Ajouter aux favoris',
    'favori_retirer'        => 'Retirer des favoris',
    'favori_invite'         => 'Connectez-vous pour enregistrer vos citations favorites.',

    // Ajout et modification
    'titre_ajout'           => 'Ajout Citation',
    'titre_modifier'        => 'Modifier une citation',
    'auteur'                => 'Auteur',
    'citation'              => 'Citation',
    'placeholder_citation'  => 'Écrivez une citation ici !',
    'poster'                => 'Poster',
    'enregistrer'           => 'Enregistrer les modifications',
    'annuler'               => 'Annuler',

    // Administration
    'titre_admin'           => 'Administration des citations',
    'nombre_citations'      => '{nombre} citation(s) dans le dictionnaire.',
    'ajoutee_le'            => 'Ajoutée le',
    'actions'               => 'Actions',
    'modifier'              => 'Modifier',
    'supprimer'             => 'Supprimer',
    'confirmer_suppression' => 'Supprimer définitivement cette citation ?',

    // Recherche
    'titre_recherche'        => 'Rechercher une citation',
    'recherche_introduction' => 'Tapez un auteur ou un mot : les résultats s’affichent au fur et à mesure.',
    'placeholder_recherche'  => 'Hugo, jardin, cœur…',
    'recherche_resultats'    => '{nombre} résultat(s) pour « {recherche} ».',
    'recherche_aucun'        => 'Aucun résultat pour « {recherche} ». Essayez un autre mot.',
    'recherche_trop_court'   => 'Tapez au moins 2 lettres.',

    // Auteurs
    'titre_auteurs'            => 'Auteurs',
    'auteurs_par_lettre'       => 'Auteurs par lettre',
    'nombre_citations_auteur'  => '{nombre} citation(s)',
    'auteur_introuvable'       => 'Auteur introuvable',
    'auteur_introuvable_texte' => 'Aucune citation n’est associée à ce nom. Choisissez un auteur dans la liste.',

    // Favoris
    'titre_favoris'         => 'Mes favoris',
    'aucun_favori'          => 'Vous n’avez pas encore de favori. Touchez le cœur sous une citation pour l’ajouter ici.',
    'nombre_favoris'        => '{nombre} citation(s) en favori.',

    // Quiz
    'titre_quiz'            => 'Qui a dit ça ?',
    'quiz_introduction'     => 'Lisez la citation et choisissez son auteur.',
    'quiz_score'            => 'Score :',
    'quiz_bravo'            => 'Bonne réponse !',
    'quiz_rate'             => 'Raté : c’était {auteur}.',
    'quiz_voir_auteur'      => 'Voir ses citations',
    'quiz_suivante'         => 'Question suivante',
    'quiz_recommencer'      => 'Remettre le score à zéro',
    'quiz_impossible'       => 'Le quiz a besoin de citations d’au moins deux auteurs différents.',

    // Mur de citations
    'titre_mur'             => 'Mur de citations',
    'mur_introduction'      => 'Toutes les citations du dictionnaire, des plus récentes aux plus anciennes. Touchez une citation pour l’afficher en plein écran.',
    'mur_etat'              => '{affichees} citation(s) affichée(s) sur {total}.',
    'mur_pagination'        => 'Pages du mur',
    'mur_precedentes'       => 'Page précédente',
    'mur_plus'              => 'Afficher plus de citations',
    'plein_ecran_ouvrir'    => 'Afficher en plein écran',
    'plein_ecran_fermer'    => 'Revenir au mur',

    // Administration : images de fond
    'onglet_citations'      => 'Citations',
    'onglet_images'         => 'Images de fond',
    'onglet_mot_de_passe'   => 'Mot de passe',
    'titre_images'          => 'Images de fond',
    'images_introduction'   => 'Ces images défilent derrière les citations de la page d’accueil, dans un ordre au hasard : une nouvelle image toutes les 10 secondes.',
    'images_ajouter_titre'  => 'Ajouter des images',
    'images_choisir'        => 'Choisir des images ({max} au maximum par envoi)',
    'images_envoyer'        => 'Ajouter les images',
    'images_liste_titre'    => 'Images enregistrées',
    'images_compteur'       => '{affichees} image(s) affichée(s) sur l’accueil, {total} au total.',
    'images_aucune_affichee' => 'Aucune image n’est affichée : l’accueil utilise un fond sombre uni. Ajoutez une image ou réaffichez-en une.',
    'images_table_absente'  => 'La base de données n’est pas encore à jour : la table « images_fond » n’existe pas. Importez sql/migration_v4.sql dans phpMyAdmin (onglet Importer, sans choisir de base), puis rechargez cette page.',
    'images_refusees'       => '{nombre} refus :',
    'images_bilan_avant_envoi' => '{acceptees} image(s) conforme(s), {refusees} refusée(s). Les images refusées ne seront pas enregistrées.',
    'image_fichier_manquant' => 'Fichier introuvable',
    'image_etat_affichee'   => 'Affichée',
    'image_etat_masquee'    => 'Masquée',
    'image_details'         => '{largeur} × {hauteur} pixels, {taille}',
    'image_masquer'         => 'Masquer',
    'image_afficher'        => 'Afficher',
    'image_avec_citation'   => 'Image de fond pour l’accueil (facultatif)',
    'confirmer_suppression_image' => 'Supprimer définitivement cette image ? Le fichier sera effacé.',
    'taille_mo'             => '{nombre} Mo',
    'taille_ko'             => '{nombre} Ko',
    'separateur_decimal'    => ',',

    // Règles des images (rappelées au-dessus des champs d'envoi)
    'regles_image_titre'    => 'Une image de fond doit respecter ces règles :',
    'regle_formats'         => 'format JPEG (.jpg, .jpeg), PNG ou WebP, vérifié dans le contenu du fichier ;',
    'regle_poids'           => '{max} au maximum ;',
    'regle_dimensions'      => 'au moins {min_largeur} × {min_hauteur} pixels, et {max_largeur} pixels de large au plus ;',
    'regle_ratio'           => 'image horizontale, aux proportions comprises entre {ratio_min}:1 et {ratio_max}:1 (le 16:9 d’un écran est idéal).',

    // Raisons d'un refus d'image
    'image_refusee'         => '« {fichier} » refusée : {raison}',
    'image_conforme'        => 'Conforme : {largeur} × {hauteur} pixels, {taille}.',
    'image_trop_lourde'     => 'elle pèse {taille}, le maximum est {max}.',
    'image_extension_refusee' => 'l’extension « {extension} » n’est pas acceptée (JPEG, PNG ou WebP uniquement).',
    'image_illisible'       => 'le fichier n’est pas une image lisible (fichier abîmé, ou d’un autre type que son nom l’indique).',
    'image_format_refuse'   => 'son contenu n’est ni du JPEG, ni du PNG, ni du WebP.',
    'image_extension_trompeuse' => 'son nom se termine par .{extension} mais le fichier contient en réalité du {format}. Réenregistrez-le dans le bon format.',
    'image_trop_petite'     => 'elle mesure {largeur} × {hauteur} pixels, le minimum est {min_largeur} × {min_hauteur} pour rester nette en plein écran.',
    'image_trop_grande'     => 'elle mesure {largeur} pixels de large, le maximum est {max_largeur}. Réduisez-la avant de l’envoyer.',
    'image_verticale'       => 'elle est verticale ou carrée ({largeur} × {hauteur} pixels), alors qu’un fond d’écran doit être horizontal.',
    'image_mauvais_ratio'   => 'ses proportions ({ratio}:1) ne conviennent pas. Recadrez-la entre {ratio_min}:1 et {ratio_max}:1, idéalement en 16:9.',
    'image_envoi_incomplet' => 'l’envoi a été interrompu. Réessayez.',
    'image_erreur_serveur'  => 'le serveur n’a pas pu enregistrer le fichier. Réessayez.',

    // Administration : mot de passe
    'titre_mot_de_passe'    => 'Changer le mot de passe',
    'mot_de_passe_introduction' => 'Compte : {identifiant}. Pour confirmer qu’il s’agit bien de vous, tapez d’abord votre mot de passe actuel.',
    'mot_de_passe_actuel'   => 'Mot de passe actuel',
    'nouveau_mot_de_passe'  => 'Nouveau mot de passe',
    'aide_nouveau_mot_de_passe' => 'Au moins 8 caractères, différent du mot de passe actuel.',
    'changer_mot_de_passe'  => 'Changer le mot de passe',
    'mot_de_passe_oublie_aide' => 'Mot de passe oublié ? Il ne peut pas être retrouvé, seulement remplacé : lancez outils/changer_mot_de_passe.php en ligne de commande sur l’ordinateur qui héberge le site (voir le README).',

    // Inscription
    'titre_inscription'     => 'Créer un compte',
    'confirmation_mot_de_passe' => 'Confirmez le mot de passe',
    'aide_identifiant'      => 'De 3 à 30 caractères : lettres, chiffres, point, tiret ou tiret bas.',
    'aide_mot_de_passe'     => 'Au moins 8 caractères.',
    'creer_compte'          => 'Créer mon compte',

    // Messages de succès
    'connexion_reussie'     => 'Vous êtes connecté.',
    'inscription_reussie'   => 'Compte créé. Vous pouvez vous connecter.',
    'citation_ajoutee'      => 'Citation postée. Elle est visible dès maintenant sur la page d’accueil.',
    'citation_modifiee'     => 'Citation modifiée.',
    'citation_supprimee'    => 'Citation supprimée.',
    'favori_ajoute'         => 'Ajoutée à vos favoris.',
    'favori_retire'         => 'Retirée de vos favoris.',
    'citation_et_image_ajoutees' => 'Citation postée, et image ajoutée au diaporama de l’accueil.',
    'images_ajoutees'       => '{nombre} image(s) ajoutée(s) au diaporama de l’accueil.',
    'image_affichee'        => 'Image affichée sur l’accueil.',
    'image_masquee'         => 'Image masquée : elle n’apparaît plus sur l’accueil.',
    'image_supprimee'       => 'Image supprimée.',
    'mot_de_passe_modifie'  => 'Mot de passe modifié. Utilisez le nouveau à votre prochaine connexion.',

    // Messages d'erreur
    'connexion_echouee'         => 'Identifiant ou mot de passe incorrect.',
    'erreur_connexion_requise'  => 'Connectez-vous pour accéder à cette page.',
    'erreur_acces_refuse'       => 'Cette page est réservée aux administrateurs.',
    'erreur_csrf'               => 'Le formulaire a expiré. Revenez en arrière, actualisez la page et recommencez.',
    'erreur_methode'            => 'Cette adresse ne s’utilise qu’avec un formulaire.',
    'erreur_requete'            => 'La demande envoyée n’est pas valide.',
    'erreur_technique'          => 'Le site rencontre un problème technique. Réessayez dans quelques instants.',
    'erreur_champs_vides'       => 'Remplissez l’auteur et la citation.',
    'erreur_auteur_long'        => 'Le nom de l’auteur ne doit pas dépasser 100 caractères.',
    'erreur_texte_long'         => 'La citation ne doit pas dépasser 1000 caractères.',
    'erreur_identifiant_format' => 'L’identifiant doit contenir de 3 à 30 caractères : lettres sans accent, chiffres, point, tiret ou tiret bas.',
    'erreur_identifiant_pris'   => 'Cet identifiant est déjà utilisé. Choisissez-en un autre.',
    'erreur_mot_de_passe_court' => 'Le mot de passe doit contenir au moins 8 caractères.',
    'erreur_mot_de_passe_long'  => 'Le mot de passe est trop long (72 caractères maximum, sans accents).',
    'erreur_confirmation'       => 'Les deux mots de passe ne sont pas identiques.',
    'erreur_recherche_longue'   => 'La recherche ne doit pas dépasser 100 caractères.',
    'citation_introuvable'      => 'Cette citation n’existe pas ou a été supprimée.',
    'image_introuvable'         => 'Cette image n’existe pas ou a déjà été supprimée.',
    'aucune_image_choisie'      => 'Choisissez au moins une image.',
    'images_trop_nombreuses'    => 'Envoyez au plus {max} images à la fois.',
    'erreur_envoi_trop_lourd'   => 'L’envoi dépasse la taille acceptée par le serveur. Envoyez moins d’images à la fois, ou des images plus légères.',
    'erreur_mot_de_passe_actuel' => 'Le mot de passe actuel est incorrect.',
    'erreur_mot_de_passe_identique' => 'Le nouveau mot de passe doit être différent de l’actuel.',
];
