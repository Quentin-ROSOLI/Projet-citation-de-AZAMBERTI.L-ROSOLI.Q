<?php
/*
 * images_fond.php — Images de fond de la page d'accueil
 * Inclus par config.php. Utilisé par :
 *   - index.php et mur.php (affichage) ;
 *   - admin_images.php et ajouter.php (ajout, réservé aux administrateurs).
 *
 * Les images sont rangées dans le dossier images/fonds/ et décrites dans
 * la table « images_fond » de la base « citations ».
 * Le nom du fichier enregistré est TOUJOURS choisi par le site (32 caractères
 * au hasard + extension déduite du contenu réel) : le nom envoyé par
 * l'utilisateur n'est jamais utilisé comme nom de fichier.
 *
 * Sommaire :
 *   1. Lecture des images
 *   2. Tailles (octets, Mo)
 *   3. Vérification d'une image envoyée
 *   4. Enregistrement, affichage/masquage, suppression
 */

// Forme des noms de fichiers acceptés dans la base : protège contre « ../ » et
// tout autre chemin dangereux, même si la base était modifiée à la main.
const IMAGE_NOM_FICHIER_MOTIF = '/^[a-z0-9_-]{1,60}\.(jpg|png|webp)$/';

// =====================================================================
// 1. Lecture des images
// =====================================================================

/**
 * Chemin complet d'un fichier image sur le disque du serveur.
 */
function cheminImageFond($fichier)
{
    return dirname(__DIR__) . '/' . IMAGES_DOSSIER . $fichier;
}

/**
 * Adresse d'une image pour le navigateur (ex. « images/fonds/fond1.jpg »).
 */
function urlImageFond($fichier)
{
    return IMAGES_DOSSIER . rawurlencode($fichier);
}

/**
 * Indique si la table « images_fond » existe (false tant que sql/migration_v4.sql
 * n'a pas été importé). Le résultat est gardé pour toute la page.
 */
function tableImagesFondExiste()
{
    static $existe = null;
    if ($existe === null) {
        $requete = connexionBase('citations')->prepare(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'citations' AND table_name = 'images_fond'"
        );
        $requete->execute();
        $existe = (int) $requete->fetchColumn() > 0;
        if (!$existe) {
            error_log('[Citations] Table citations.images_fond absente : importez sql/migration_v4.sql');
        }
    }
    return $existe;
}

/**
 * Liste des images de fond, les plus récentes d'abord.
 * $seulementAffichees = true : seulement celles à montrer sur l'accueil,
 * et dont le fichier existe vraiment (une image manquante est ignorée).
 * $seulementAffichees = false : toutes (page d'administration) ; chaque image
 * reçoit alors 'manquante' => true si son fichier a disparu.
 */
function listeImagesFond($seulementAffichees)
{
    // Base pas encore mise à jour : aucune image (l'accueil garde un fond sombre uni)
    if (!tableImagesFondExiste()) {
        return [];
    }
    $pdo = connexionBase('citations');
    $sql = 'SELECT id, fichier, nom_origine, largeur, hauteur, taille, affichee, date_ajout FROM images_fond';
    if ($seulementAffichees) {
        $sql .= ' WHERE affichee = 1';
    }
    $requete = $pdo->prepare($sql . ' ORDER BY date_ajout DESC, id DESC');
    $requete->execute();

    $images = [];
    foreach ($requete->fetchAll() as $image) {
        $valide = preg_match(IMAGE_NOM_FICHIER_MOTIF, $image['fichier'])
               && is_file(cheminImageFond($image['fichier']));
        if ($seulementAffichees && !$valide) {
            continue;
        }
        $image['manquante'] = !$valide;
        $images[] = $image;
    }
    return $images;
}

/**
 * Adresses des images à montrer, dans un ordre au hasard.
 * Utilisé par l'accueil (diaporama) et le mur (plein écran).
 */
function adressesImagesFond()
{
    $adresses = [];
    foreach (listeImagesFond(true) as $image) {
        $adresses[] = urlImageFond($image['fichier']);
    }
    shuffle($adresses);
    return $adresses;
}

// =====================================================================
// 2. Tailles
// =====================================================================

/**
 * Convertit une valeur de php.ini (ex. « 2M », « 512K », « 1G ») en octets.
 */
function octetsIni($valeur)
{
    $valeur = trim((string) $valeur);
    if ($valeur === '') {
        return 0;
    }
    $nombre = (int) $valeur;
    switch (strtolower(substr($valeur, -1))) {
        case 'g':
            $nombre *= 1024;
            // continue vers le cas suivant
        case 'm':
            $nombre *= 1024;
            // continue vers le cas suivant
        case 'k':
            $nombre *= 1024;
    }
    return $nombre;
}

/**
 * Poids maximum d'UNE image : la règle du site (IMAGE_TAILLE_MAX),
 * mais jamais plus que ce que PHP accepte (upload_max_filesize dans php.ini).
 */
function tailleMaxImage()
{
    $limitePhp = octetsIni(ini_get('upload_max_filesize'));
    return $limitePhp > 0 ? min(IMAGE_TAILLE_MAX, $limitePhp) : IMAGE_TAILLE_MAX;
}

/**
 * Poids maximum d'un envoi complet (toutes les images d'un formulaire),
 * fixé par post_max_size dans php.ini. On garde une marge pour les autres champs.
 */
function tailleMaxEnvoi()
{
    $limite = octetsIni(ini_get('post_max_size'));
    return $limite > 0 ? max(0, $limite - 64 * 1024) : 0;
}

/**
 * Taille lisible : « 2,4 Mo » en français, « 2.4 MB » en anglais.
 */
function formaterTaille($octets)
{
    if ($octets >= 1024 * 1024) {
        $nombre = number_format($octets / (1024 * 1024), 1, t('separateur_decimal'), '');
        return t('taille_mo', ['nombre' => $nombre]);
    }
    return t('taille_ko', ['nombre' => max(1, (int) round($octets / 1024))]);
}

/**
 * Proportion lisible : 1.5 → « 1,5 », 2.0 → « 2 », 1.7778 → « 1,78 ».
 */
function formaterRatio($ratio)
{
    $separateur = t('separateur_decimal');
    return rtrim(rtrim(number_format($ratio, 2, $separateur, ''), '0'), $separateur);
}

/**
 * Règles d'image transmises à script.js (attributs data-* du champ fichier),
 * pour vérifier les images AVANT l'envoi. Le serveur revérifie toujours tout.
 */
function attributsReglesImage()
{
    $regles = [
        'data-taille-max'   => tailleMaxImage(),
        'data-envoi-max'    => tailleMaxEnvoi(),
        'data-largeur-min'  => IMAGE_LARGEUR_MIN,
        'data-hauteur-min'  => IMAGE_HAUTEUR_MIN,
        'data-largeur-max'  => IMAGE_LARGEUR_MAX,
        'data-ratio-min'    => IMAGE_RATIO_MIN,
        'data-ratio-max'    => IMAGE_RATIO_MAX,
        'data-nombre-max'   => IMAGES_PAR_ENVOI,
        'data-extensions'   => implode(',', IMAGE_EXTENSIONS),
    ];
    $html = '';
    foreach ($regles as $nom => $valeur) {
        $html .= ' ' . $nom . '="' . afficher($valeur) . '"';
    }
    return $html;
}

// =====================================================================
// 3. Vérification d'une image envoyée
// =====================================================================

/**
 * Transforme $_FILES['images'] (champ « multiple ») en une liste simple :
 * [ ['name' => …, 'tmp_name' => …, 'error' => …, 'size' => …], … ].
 * Les fichiers non choisis (UPLOAD_ERR_NO_FILE) sont ignorés.
 */
function fichiersEnvoyes($cle)
{
    if (!isset($_FILES[$cle]) || !is_array($_FILES[$cle])) {
        return [];
    }
    $champ = $_FILES[$cle];

    // Champ simple (un seul fichier) : on le met dans une liste
    if (!is_array($champ['name'] ?? null)) {
        $champ = [
            'name'     => [$champ['name'] ?? ''],
            'tmp_name' => [$champ['tmp_name'] ?? ''],
            'error'    => [$champ['error'] ?? UPLOAD_ERR_NO_FILE],
            'size'     => [$champ['size'] ?? 0],
        ];
    }

    $fichiers = [];
    foreach ($champ['name'] as $numero => $nom) {
        $erreur = $champ['error'][$numero] ?? UPLOAD_ERR_NO_FILE;
        if (!is_string($nom) || !is_int($erreur) || $erreur === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $fichiers[] = [
            'name'     => $nom,
            'tmp_name' => (string) ($champ['tmp_name'][$numero] ?? ''),
            'error'    => $erreur,
            'size'     => (int) ($champ['size'][$numero] ?? 0),
        ];
    }
    return $fichiers;
}

/**
 * Nom du fichier envoyé, nettoyé pour l'affichage (le HTML l'échappe en plus).
 */
function nomOrigineImage($fichier)
{
    $nom = basename(str_replace('\\', '/', $fichier['name']));
    $nom = preg_replace('/[\x00-\x1F\x7F]/u', '', $nom) ?? '';
    return mb_substr($nom, 0, 255);
}

/**
 * Vérifie UNE image envoyée, de la plus simple à la plus coûteuse des règles.
 * Retourne :
 *   - en cas de refus : ['ok' => false, 'raison' => texte traduit qui explique le refus]
 *   - si l'image est acceptée : ['ok' => true, 'extension', 'largeur', 'hauteur', 'taille']
 */
function verifierImageEnvoyee($fichier)
{
    $refus = function ($cle, $valeurs = []) {
        return ['ok' => false, 'raison' => t($cle, $valeurs)];
    };
    $tailleMax = tailleMaxImage();

    // 1. Erreurs signalées par PHP pendant la réception
    if (in_array($fichier['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return $refus('image_trop_lourde', ['taille' => '?', 'max' => formaterTaille($tailleMax)]);
    }
    if ($fichier['error'] === UPLOAD_ERR_PARTIAL) {
        return $refus('image_envoi_incomplet');
    }
    if ($fichier['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) {
        return $refus('image_erreur_serveur');
    }

    // 2. Poids réel du fichier reçu
    $taille = (int) filesize($fichier['tmp_name']);
    if ($taille > $tailleMax) {
        return $refus('image_trop_lourde', ['taille' => formaterTaille($taille), 'max' => formaterTaille($tailleMax)]);
    }

    // 3. Extension du nom (première barrière, facile à contourner : on vérifiera le contenu ensuite)
    $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, IMAGE_EXTENSIONS, true)) {
        return $refus('image_extension_refusee', ['extension' => $extension === '' ? '—' : $extension]);
    }

    // 4. Type RÉEL du fichier, lu dans son contenu (et non dans son nom)
    $infos = @getimagesize($fichier['tmp_name']); // false si ce n'est pas une image
    if ($infos === false) {
        return $refus('image_illisible');
    }
    $typeReel = $infos['mime'];
    if (function_exists('finfo_open')) {
        // Deuxième avis, donné par l'extension « fileinfo » de PHP : les deux doivent être d'accord
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $typeFinfo = finfo_file($finfo, $fichier['tmp_name']);
        finfo_close($finfo);
        if ($typeFinfo !== $typeReel) {
            return $refus('image_illisible');
        }
    }
    if (!array_key_exists($typeReel, IMAGE_FORMATS)) {
        return $refus('image_format_refuse');
    }

    // 5. L'extension doit correspondre au contenu (« photo.png » qui contient un JPEG est refusée)
    $extensionReelle = IMAGE_FORMATS[$typeReel];
    $extensionNom = $extension === 'jpeg' ? 'jpg' : $extension;
    if ($extensionNom !== $extensionReelle) {
        return $refus('image_extension_trompeuse', [
            'extension' => $extension,
            'format'    => strtoupper($extensionReelle === 'jpg' ? 'jpeg' : $extensionReelle),
        ]);
    }

    // 6. Dimensions et proportions, adaptées à un fond plein écran
    $largeur = (int) $infos[0];
    $hauteur = (int) $infos[1];
    if ($largeur <= 0 || $hauteur <= 0) {
        return $refus('image_illisible');
    }
    $dimensions = ['largeur' => $largeur, 'hauteur' => $hauteur];

    if ($largeur <= $hauteur) {
        return $refus('image_verticale', $dimensions);
    }
    if ($largeur < IMAGE_LARGEUR_MIN || $hauteur < IMAGE_HAUTEUR_MIN) {
        return $refus('image_trop_petite', $dimensions + [
            'min_largeur' => IMAGE_LARGEUR_MIN,
            'min_hauteur' => IMAGE_HAUTEUR_MIN,
        ]);
    }
    if ($largeur > IMAGE_LARGEUR_MAX) {
        return $refus('image_trop_grande', $dimensions + ['max_largeur' => IMAGE_LARGEUR_MAX]);
    }
    $ratio = $largeur / $hauteur;
    if ($ratio < IMAGE_RATIO_MIN - 0.005 || $ratio > IMAGE_RATIO_MAX + 0.005) {
        return $refus('image_mauvais_ratio', [
            'ratio'     => formaterRatio($ratio),
            'ratio_min' => formaterRatio(IMAGE_RATIO_MIN),
            'ratio_max' => formaterRatio(IMAGE_RATIO_MAX),
        ]);
    }

    return [
        'ok'        => true,
        'extension' => $extensionReelle,
        'largeur'   => $largeur,
        'hauteur'   => $hauteur,
        'taille'    => $taille,
    ];
}

// =====================================================================
// 4. Enregistrement, affichage/masquage, suppression
// =====================================================================

/**
 * Range une image DÉJÀ VÉRIFIÉE (par verifierImageEnvoyee) dans images/fonds/
 * et l'ajoute à la base. $verification : le résultat de verifierImageEnvoyee().
 * Appelée dans une transaction ouverte par la page : en cas d'échec,
 * une exception est levée et la page annule tout (rollBack).
 */
function enregistrerImageFond($pdo, $fichier, $verification)
{
    // Nom choisi par le site : 32 caractères au hasard + extension déduite du contenu
    $nomFichier = bin2hex(random_bytes(16)) . '.' . $verification['extension'];

    $requete = $pdo->prepare(
        'INSERT INTO images_fond (fichier, nom_origine, largeur, hauteur, taille)
         VALUES (:fichier, :nom_origine, :largeur, :hauteur, :taille)'
    );
    $requete->execute([
        'fichier'     => $nomFichier,
        'nom_origine' => nomOrigineImage($fichier),
        'largeur'     => $verification['largeur'],
        'hauteur'     => $verification['hauteur'],
        'taille'      => $verification['taille'],
    ]);

    if (!move_uploaded_file($fichier['tmp_name'], cheminImageFond($nomFichier))) {
        throw new RuntimeException('Impossible d\'enregistrer l\'image dans ' . IMAGES_DOSSIER);
    }
    return $nomFichier;
}

/**
 * Affiche (1) ou masque (0) une image sur l'accueil, sans la supprimer.
 * Retourne true si l'image existe.
 */
function changerAffichageImageFond($id, $affichee)
{
    $pdo = connexionBase('citations');
    $requete = $pdo->prepare('UPDATE images_fond SET affichee = :affichee WHERE id = :id');
    $requete->execute(['affichee' => $affichee ? 1 : 0, 'id' => $id]);

    // rowCount() vaut 0 si rien n'a changé : on vérifie donc l'existence à part
    $existe = $pdo->prepare('SELECT 1 FROM images_fond WHERE id = :id');
    $existe->execute(['id' => $id]);
    return (bool) $existe->fetchColumn();
}

/**
 * Supprime une image : la ligne de la base, puis le fichier.
 * Retourne true si l'image existait.
 */
function supprimerImageFond($id)
{
    $pdo = connexionBase('citations');
    $requete = $pdo->prepare('SELECT fichier FROM images_fond WHERE id = :id');
    $requete->execute(['id' => $id]);
    $fichier = $requete->fetchColumn();
    if ($fichier === false) {
        return false;
    }

    $suppression = $pdo->prepare('DELETE FROM images_fond WHERE id = :id');
    $suppression->execute(['id' => $id]);

    // Le nom vient de la base : on revérifie sa forme avant de toucher au disque
    $chemin = cheminImageFond($fichier);
    if (preg_match(IMAGE_NOM_FICHIER_MOTIF, $fichier) && is_file($chemin) && !unlink($chemin)) {
        error_log('[Citations] Fichier image non supprimé : ' . $chemin);
    }
    return true;
}
