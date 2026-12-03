<?php
/*
 * connexion.php
 * Traite le formulaire de connexion (POST + jeton CSRF).
 * Vérifie le mot de passe haché avec password_verify(), puis enregistre
 * l'utilisateur et son rôle dans une nouvelle session.
 * Après la connexion, on revient sur la page où se trouvait l'utilisateur
 * (champ « retour »), sauf l'administrateur qui arrive sur sa page.
 */
require_once 'includes/config.php';

verifierRequetePost();

// Hachage « factice » utilisé quand l'identifiant n'existe pas :
// la vérification prend alors le même temps, ce qui empêche de deviner
// quels identifiants existent en mesurant le temps de réponse.
const HACHAGE_FACTICE = '$2y$10$Gr3HjZA7CoUDzL9ARrrlZOzq7iym6x0.3Qff4xBxDCJnZFR9vTBwi';

$retour      = urlRetourValide($_POST['retour'] ?? '');
$identifiant = champTexte($_POST, 'identifiant');
$motDePasse  = $_POST['mot_de_passe'] ?? '';
if (!is_string($motDePasse)) {
    $motDePasse = '';
}

$utilisateur = false;
if ($identifiant !== '' && mb_strlen($identifiant) <= 50 && $motDePasse !== '') {
    $pdo = connexionBase('authentification');
    $requete = $pdo->prepare('SELECT id, identifiant, mot_de_passe, role FROM utilisateurs WHERE identifiant = :identifiant');
    $requete->execute(['identifiant' => $identifiant]);
    $utilisateur = $requete->fetch();
}

$hachage = $utilisateur ? $utilisateur['mot_de_passe'] : HACHAGE_FACTICE;
$motDePasseCorrect = password_verify($motDePasse, $hachage);

if ($utilisateur && $motDePasseCorrect) {

    // Si PHP propose un algorithme plus récent, on met le hachage à jour
    if (password_needs_rehash($utilisateur['mot_de_passe'], PASSWORD_DEFAULT)) {
        $miseAJour = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :hachage WHERE id = :id');
        $miseAJour->execute([
            'hachage' => password_hash($motDePasse, PASSWORD_DEFAULT),
            'id'      => $utilisateur['id'],
        ]);
    }

    ouvrirSession($utilisateur);
    ajouterMessage('succes', 'connexion_reussie');

    // L'administrateur arrive sur sa page, le visiteur revient où il était
    rediriger($utilisateur['role'] === 'admin' ? 'admin.php' : $retour);
}

// Message volontairement vague : on ne dit pas si c'est l'identifiant ou le mot de passe qui est faux
ajouterMessage('erreur', 'connexion_echouee');
rediriger(urlAvecConnexion($retour)); // le formulaire de connexion reste ouvert
