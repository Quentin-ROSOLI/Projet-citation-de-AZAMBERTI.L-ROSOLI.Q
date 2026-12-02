<?php
/*
 * fonctions.php
 * Fonctions utilisées par toutes les pages. Inclus par config.php.
 * Sommaire :
 *   1. Erreurs et en-têtes de sécurité
 *   2. Session
 *   3. Base de données
 *   4. Langue, thème et traduction
 *   5. Affichage et lecture des données reçues
 *   6. Protection CSRF
 *   7. Utilisateur connecté et rôles
 *   8. Messages flash et redirections
 */

// =====================================================================
// 1. Erreurs et en-têtes de sécurité
// =====================================================================

/**
 * Appelée automatiquement quand une exception n'est pas attrapée
 * (par exemple si MySQL est arrêté). Le détail va dans le journal,
 * le visiteur voit seulement un message général.
 */
function gererException($exception)
{
    error_log('[Citations] ' . $exception);
    afficherPageErreur('erreur_technique', 500);
}

/**
 * Affiche une page d'erreur simple, puis arrête le script.
 * Si la demande vient du JavaScript (fetch), on répond en JSON.
 */
function afficherPageErreur($cleMessage, $codeHttp)
{
    if (demandeJson()) {
        repondreJson(['ok' => false, 'message' => t($cleMessage)], $codeHttp);
    }

    // Efface ce qui avait déjà été préparé pour la page
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($codeHttp);
    require __DIR__ . '/page_erreur.php';
    exit;
}

/**
 * Adresse d'un fichier CSS ou JS avec sa date de modification
 * (ex. « css/style.css?v=1764600000 »). Quand le fichier change, l'adresse change :
 * le navigateur télécharge alors la nouvelle version au lieu de garder l'ancienne en cache.
 */
function urlRessource($chemin)
{
    $fichier = dirname(__DIR__) . '/' . $chemin;
    return is_file($fichier) ? $chemin . '?v=' . filemtime($fichier) : $chemin;
}

/**
 * Indique si la demande vient de script.js et attend une réponse JSON.
 * script.js envoie toujours l'en-tête « Accept: application/json ».
 * Sans JavaScript, le navigateur envoie un formulaire normal : on répond en HTML.
 */
function demandeJson()
{
    return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
}

/**
 * Envoie une réponse JSON puis arrête le script.
 */
function repondreJson($donnees, $codeHttp = 200)
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($codeHttp);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * En-têtes HTTP qui demandent au navigateur des protections supplémentaires.
 * La règle Content-Security-Policy n'autorise que les fichiers du site :
 * c'est possible parce qu'il n'y a ni CSS ni JavaScript dans le HTML.
 */
function envoyerEntetesSecurite()
{
    header("Content-Security-Policy: default-src 'self'; img-src 'self'; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
}

// =====================================================================
// 2. Session
// =====================================================================

/**
 * Démarre la session avec un cookie protégé :
 * - httponly : le JavaScript ne peut pas lire le cookie ;
 * - samesite Lax : le cookie n'est pas envoyé par les formulaires d'autres sites ;
 * - secure : le cookie ne circule qu'en HTTPS (activé seulement si le site est en HTTPS,
 *   sinon la connexion ne marcherait pas sur WAMP en http://localhost).
 */
function demarrerSessionSecurisee()
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');   // refuse les identifiants de session inventés
    ini_set('session.use_only_cookies', '1');  // jamais d'identifiant de session dans l'URL

    session_name('session_citations');
    session_set_cookie_params([
        'lifetime' => 0,        // le cookie disparaît à la fermeture du navigateur
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// =====================================================================
// 3. Base de données
// =====================================================================

/**
 * Retourne une connexion PDO vers la base demandée ('authentification' ou 'citations').
 * La connexion est créée une seule fois par page, puis réutilisée.
 */
function connexionBase($nomBase)
{
    static $connexions = [];

    if (!isset($connexions[$nomBase])) {
        $dsn = 'mysql:host=' . DB_HOTE . ';port=' . DB_PORT . ';dbname=' . $nomBase . ';charset=utf8mb4';
        $connexions[$nomBase] = new PDO($dsn, DB_UTILISATEUR, DB_MOT_DE_PASSE, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erreur SQL = exception
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // résultats en tableaux associatifs
            PDO::ATTR_EMULATE_PREPARES   => false,                  // vraies requêtes préparées côté MySQL
        ]);
    }
    return $connexions[$nomBase];
}

// =====================================================================
// 4. Langue, thème et traduction
// =====================================================================

/**
 * Enregistre un cookie de préférence valable 1 an (langue ou thème).
 * httponly : le JavaScript ne peut pas le lire (il n'en a pas besoin).
 */
function enregistrerCookie($nom, $valeur)
{
    setcookie($nom, $valeur, [
        'expires'  => time() + 365 * 24 * 3600,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Choisit la langue de l'interface, dans cet ordre :
 * la session, puis le cookie, puis le français par défaut.
 * Seules les valeurs 'fr' et 'en' sont acceptées.
 */
function choisirLangue()
{
    if (isset($_SESSION['langue']) && in_array($_SESSION['langue'], LANGUES_AUTORISEES, true)) {
        return;
    }
    $cookie = $_COOKIE[COOKIE_LANGUE] ?? '';
    $_SESSION['langue'] = in_array($cookie, LANGUES_AUTORISEES, true) ? $cookie : LANGUE_PAR_DEFAUT;
}

/**
 * Langue actuelle : 'fr' ou 'en'.
 */
function langueActuelle()
{
    $langue = $_SESSION['langue'] ?? LANGUE_PAR_DEFAUT;
    return in_array($langue, LANGUES_AUTORISEES, true) ? $langue : LANGUE_PAR_DEFAUT;
}

/**
 * Enregistre la langue choisie dans la session et dans un cookie (valable 1 an).
 */
function enregistrerLangue($langue)
{
    $_SESSION['langue'] = $langue;
    enregistrerCookie(COOKIE_LANGUE, $langue);
}

/**
 * Thème choisi par l'utilisateur : 'clair', 'sombre', ou '' s'il n'a rien choisi
 * (dans ce cas, le CSS suit le réglage clair/sombre du système).
 * Seules les valeurs de THEMES_AUTORISES sont acceptées.
 */
function themeChoisi()
{
    $theme = $_COOKIE[COOKIE_THEME] ?? '';
    return in_array($theme, THEMES_AUTORISES, true) ? $theme : '';
}

/**
 * Attribut à placer dans la balise <html> : data-theme="sombre" par exemple.
 */
function attributTheme()
{
    $theme = themeChoisi();
    return $theme === '' ? '' : ' data-theme="' . $theme . '"';
}

/**
 * Textes traduits dont script.js a besoin. Ils sont placés dans l'attribut
 * data-textes de <body>, au format JSON (voir debut_page.php).
 */
function textesJavascript()
{
    $cles = [
        'favori_ajouter', 'favori_retirer', 'favori_invite', 'copie_reussie', 'copie_echec',
        'carrousel_pause', 'carrousel_lecture', 'erreur_reseau', 'fermer',
        'theme_vers_sombre', 'theme_vers_clair', 'recherche_resultats', 'recherche_aucun',
        'recherche_trop_court', 'quiz_bravo', 'quiz_rate', 'quiz_voir_auteur', 'confirmer_suppression',
        // Mur de citations
        'mur_etat',
        // Vérification des images avant l'envoi (administration)
        'image_refusee', 'image_conforme', 'image_trop_lourde', 'image_extension_refusee', 'image_illisible',
        'image_trop_petite', 'image_trop_grande', 'image_verticale', 'image_mauvais_ratio',
        'images_trop_nombreuses', 'erreur_envoi_trop_lourd', 'images_bilan_avant_envoi',
        'taille_mo', 'taille_ko', 'separateur_decimal',
    ];
    $textes = [];
    foreach ($cles as $cle) {
        $textes[$cle] = t($cle);
    }
    return $textes;
}

/**
 * Retourne le texte traduit correspondant à une clé des fichiers lang/fr.php et lang/en.php.
 * Les {mots} entre accolades sont remplacés par les valeurs données.
 * Exemple : t('nombre_favoris', ['nombre' => 5])
 */
function t($cle, $valeurs = [])
{
    static $textes = null;
    if ($textes === null) {
        $textes = require dirname(__DIR__) . '/lang/' . langueActuelle() . '.php';
    }

    $texte = $textes[$cle] ?? $cle; // si la clé manque, on affiche la clé (facile à repérer)
    foreach ($valeurs as $nom => $valeur) {
        $texte = str_replace('{' . $nom . '}', $valeur, $texte);
    }
    return $texte;
}

// =====================================================================
// 5. Affichage et lecture des données reçues
// =====================================================================

/**
 * Prépare un texte pour l'afficher dans le HTML (protection contre le XSS).
 * À utiliser pour TOUT texte qui vient de la base ou de l'utilisateur.
 */
function afficher($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Lit un champ texte envoyé par formulaire, sans espaces au début ni à la fin.
 * Retourne '' si le champ est absent ou n'est pas un simple texte.
 * Exemple : champTexte($_POST, 'auteur')
 */
function champTexte($source, $cle)
{
    $valeur = $source[$cle] ?? '';
    return is_string($valeur) ? trim($valeur) : '';
}

/**
 * Lit un identifiant numérique (ex. id d'une citation). Retourne 0 s'il est invalide.
 */
function champEntier($source, $cle)
{
    $valeur = $source[$cle] ?? '';
    if (is_string($valeur) && ctype_digit($valeur)) {
        return (int) $valeur;
    }
    return 0;
}

/**
 * Vérifie l'auteur et le texte d'une citation.
 * Retourne la liste des clés de messages d'erreur (vide si tout va bien).
 */
function validerCitation($auteur, $texte)
{
    $erreurs = [];
    if ($auteur === '' || $texte === '') {
        $erreurs[] = 'erreur_champs_vides';
    }
    if (mb_strlen($auteur) > AUTEUR_MAX) {
        $erreurs[] = 'erreur_auteur_long';
    }
    if (mb_strlen($texte) > TEXTE_MAX) {
        $erreurs[] = 'erreur_texte_long';
    }
    return $erreurs;
}

/**
 * Vérifie un nouveau mot de passe et sa confirmation
 * (inscription, changement de mot de passe, outil en ligne de commande).
 * Retourne la liste des clés de messages d'erreur (vide si tout va bien).
 */
function validerNouveauMotDePasse($motDePasse, $confirmation)
{
    $erreurs = [];
    if (mb_strlen($motDePasse) < MOT_DE_PASSE_MIN) {
        $erreurs[] = 'erreur_mot_de_passe_court';
    }
    if (strlen($motDePasse) > MOT_DE_PASSE_MAX_OCTETS) {
        $erreurs[] = 'erreur_mot_de_passe_long';
    }
    if ($motDePasse !== $confirmation) {
        $erreurs[] = 'erreur_confirmation';
    }
    return $erreurs;
}

/**
 * Adresse de la page actuelle (ex. « recherche.php?q=hugo »),
 * utilisée pour revenir au même endroit après un formulaire.
 * Le paramètre « connexion » (qui ouvre le formulaire de connexion) n'est pas gardé.
 */
function urlPageActuelle()
{
    $page = basename($_SERVER['SCRIPT_NAME']);
    $parametres = $_GET;
    unset($parametres['connexion']);
    return $parametres ? $page . '?' . http_build_query($parametres) : $page;
}

/**
 * Ajoute « connexion=1 » à une adresse : la page s'ouvre avec le
 * formulaire de connexion déplié (utile sans JavaScript).
 */
function urlAvecConnexion($url)
{
    return $url . (strpos($url, '?') === false ? '?' : '&') . 'connexion=1';
}

/**
 * Vérifie qu'une adresse de retour est bien une page de CE site
 * (ex. « index.php?citation=3 »). Empêche de rediriger vers un autre site.
 */
function urlRetourValide($url, $parDefaut = 'index.php')
{
    if (is_string($url) && preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_\-.=&%+]*)?$/', $url)) {
        return $url;
    }
    return $parDefaut;
}

// =====================================================================
// 6. Protection CSRF
// =====================================================================
// Un jeton secret est stocké dans la session et ajouté à chaque formulaire.
// Un autre site ne connaît pas ce jeton : il ne peut donc pas envoyer
// de formulaire à la place de l'utilisateur.

/**
 * Retourne le jeton CSRF de la session (le crée si besoin).
 */
function jetonCsrf()
{
    if (empty($_SESSION['jeton_csrf'])) {
        $_SESSION['jeton_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['jeton_csrf'];
}

/**
 * Champ caché à placer dans chaque formulaire POST.
 */
function champCsrf()
{
    return '<input type="hidden" name="jeton_csrf" value="' . afficher(jetonCsrf()) . '">';
}

/**
 * À appeler au début de chaque traitement qui modifie des données.
 * Refuse tout ce qui n'est pas un POST avec le bon jeton.
 */
function verifierRequetePost()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        afficherPageErreur('erreur_methode', 405);
    }
    // Envoi plus lourd que « post_max_size » (php.ini) : PHP jette alors TOUT le formulaire,
    // jeton compris. On l'explique plutôt que d'afficher « formulaire expiré ».
    $tailleEnvoi = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if (empty($_POST) && $tailleEnvoi > octetsIni(ini_get('post_max_size'))) {
        afficherPageErreur('erreur_envoi_trop_lourd', 413);
    }
    $jeton = $_POST['jeton_csrf'] ?? '';
    if (!is_string($jeton) || !hash_equals(jetonCsrf(), $jeton)) {
        afficherPageErreur('erreur_csrf', 403);
    }
}

// =====================================================================
// 7. Utilisateur connecté et rôles
// =====================================================================

function estConnecte()
{
    return isset($_SESSION['utilisateur_id']);
}

function estAdmin()
{
    return estConnecte() && ($_SESSION['role'] ?? '') === 'admin';
}

/**
 * Id de l'utilisateur connecté, ou 0 s'il n'y a personne.
 */
function idUtilisateur()
{
    return estConnecte() ? (int) $_SESSION['utilisateur_id'] : 0;
}

/**
 * Pages réservées aux utilisateurs connectés.
 */
function exigerConnexion()
{
    if (!estConnecte()) {
        if (demandeJson()) {
            repondreJson(['ok' => false, 'connexion_requise' => true, 'message' => t('favori_invite')], 401);
        }
        ajouterMessage('erreur', 'erreur_connexion_requise');
        rediriger('index.php?connexion=1');
    }
}

/**
 * Pages réservées aux administrateurs (vérification côté serveur).
 */
function exigerAdmin()
{
    if (!estAdmin()) {
        afficherPageErreur('erreur_acces_refuse', 403);
    }
}

/**
 * Enregistre l'utilisateur dans la session après une connexion réussie.
 */
function ouvrirSession($utilisateur)
{
    // Nouvel identifiant de session : empêche le « vol de session » par fixation
    session_regenerate_id(true);
    unset($_SESSION['jeton_csrf']); // nouveau jeton CSRF après la connexion

    $_SESSION['utilisateur_id'] = (int) $utilisateur['id'];
    $_SESSION['identifiant']    = $utilisateur['identifiant'];
    $_SESSION['role']           = $utilisateur['role'];
}

// =====================================================================
// 8. Messages flash et redirections
// =====================================================================
// Un message « flash » est gardé en session, affiché sur la page suivante,
// puis effacé. Exemple : « Citation supprimée. » après une redirection.

/**
 * $type : 'succes' ou 'erreur' ; $cle : clé de traduction ;
 * $valeurs : remplacements pour les {mots} du texte (facultatif).
 * Exemple : ajouterMessage('succes', 'images_ajoutees', ['nombre' => 3])
 */
function ajouterMessage($type, $cle, $valeurs = [])
{
    $_SESSION['messages'][] = ['type' => $type, 'cle' => $cle, 'valeurs' => $valeurs];
}

/**
 * Retourne les messages en attente et les efface de la session.
 */
function lireMessages()
{
    $messages = $_SESSION['messages'] ?? [];
    unset($_SESSION['messages']);
    return $messages;
}

/**
 * Redirige vers une autre page du site et arrête le script.
 */
function rediriger($page)
{
    header('Location: ' . $page);
    exit;
}
