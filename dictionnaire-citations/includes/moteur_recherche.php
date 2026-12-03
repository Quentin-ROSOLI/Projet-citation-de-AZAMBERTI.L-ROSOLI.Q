<?php
/*
 * moteur_recherche.php — Recherche tolérante dans les citations
 *
 * Fonctionnement, étape par étape :
 * 1. On « normalise » les textes : minuscules, sans accents (é → e, œ → oe).
 *    Ainsi « COEUR », « cœur » et « Cœur » sont identiques.
 * 2. On découpe la recherche en mots (« jetons »).
 * 3. Pour chaque citation, on compare chaque jeton à chaque mot de l'auteur
 *    et du texte, et on donne des points :
 *      mot identique ............................ 10 points
 *      début de mot (« vict » → « victor ») ...... 7 points
 *      une faute de frappe (« jardn » → « jardin ») 6 points
 *      deux fautes (mots de 8 lettres ou plus) ..... 4 points
 *      début de mot avec une faute ............... 3 points
 *      mot de 3 lettres avec une lettre oubliée ... 3 points
 *      morceau au milieu d'un mot ................ 4 points
 *    Un mot de l'auteur compte 1,5 fois plus qu'un mot du texte.
 * 4. Une citation n'est gardée que si TOUS les jetons ont été trouvés.
 * 5. Bonus si la recherche entière apparaît telle quelle.
 * 6. Les résultats sont triés du plus pertinent au moins pertinent.
 *
 * La comparaison se fait en PHP : c'est simple et rapide pour quelques
 * milliers de citations, ce qui suffit largement pour ce projet.
 */

// Lettres accentuées et leur équivalent sans accent (après passage en minuscules)
const LETTRES_SANS_ACCENT = [
    'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae',
    'ç' => 'c',
    'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
    'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
    'ñ' => 'n',
    'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'œ' => 'oe', 'ø' => 'o',
    'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
    'ý' => 'y', 'ÿ' => 'y',
    'ß' => 'ss',
];

/**
 * Minuscules et sans accents : « Cœur Été » → « coeur ete ».
 */
function normaliserTexte($texte)
{
    return strtr(mb_strtolower($texte, 'UTF-8'), LETTRES_SANS_ACCENT);
}

/**
 * Découpe un texte en morceaux : les mots et ce qu'il y a entre eux
 * (espaces, ponctuation). Chaque mot est accompagné de sa forme normalisée.
 * Exemple : « Il faut » → [['Il', 'il'], [' ', null], ['faut', 'faut']]
 */
function decouperEnMorceaux($texte)
{
    // PREG_SPLIT_DELIM_CAPTURE garde les mots trouvés par le motif
    $parties = preg_split('/([\p{L}\p{N}]+)/u', $texte, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    $morceaux = [];
    foreach ($parties as $partie) {
        $estUnMot = preg_match('/^[\p{L}\p{N}]+$/u', $partie) === 1;
        $morceaux[] = [$partie, $estUnMot ? normaliserTexte($partie) : null];
    }
    return $morceaux;
}

/**
 * Transforme la recherche en liste de jetons normalisés, sans doublons.
 * Les jetons d'une seule lettre sont ignorés (sauf s'il n'y a qu'eux).
 */
function jetonsRecherche($recherche)
{
    $mots = preg_split('/[^\p{L}\p{N}]+/u', normaliserTexte($recherche), -1, PREG_SPLIT_NO_EMPTY);
    $mots = array_values(array_unique($mots));
    $longs = array_values(array_filter($mots, function ($mot) {
        return strlen($mot) >= 2;
    }));
    return $longs ?: $mots;
}

/**
 * Points obtenus en comparant un jeton de la recherche à un mot (tous deux normalisés).
 * Retourne 0 si le mot ne correspond pas.
 */
function pointsMot($jeton, $mot)
{
    $longueurJeton = strlen($jeton);

    if ($mot === $jeton) {
        return 10;
    }
    if (strncmp($mot, $jeton, $longueurJeton) === 0) {
        return 7; // le mot commence par le jeton
    }

    // Fautes de frappe autorisées : 1 pour un mot de 4 à 7 lettres, 2 au-delà
    if ($longueurJeton >= 4) {
        $tolerance = $longueurJeton >= 8 ? 2 : 1;
        // levenshtein() compte les lettres à ajouter, enlever ou remplacer
        if (abs(strlen($mot) - $longueurJeton) <= $tolerance) {
            $distance = levenshtein($jeton, $mot);
            if ($distance <= $tolerance) {
                return $distance === 1 ? 6 : 4; // moins de fautes = plus de points
            }
        }
        // Début de mot tapé avec une faute (« victr » → « victor »)
        if (strlen($mot) > $longueurJeton && levenshtein($jeton, substr($mot, 0, $longueurJeton)) <= 1) {
            return 3;
        }
    }

    if ($longueurJeton >= 3 && strpos($mot, $jeton) !== false) {
        return 4; // morceau au milieu du mot
    }

    // Mot de 3 lettres avec une lettre oubliée (« hgo » → « hugo »)
    if ($longueurJeton === 3 && strlen($mot) === 4 && levenshtein($jeton, $mot) === 1) {
        return 3;
    }
    return 0;
}

/**
 * Meilleur score d'un jeton parmi les mots d'une liste de morceaux.
 */
function meilleursPoints($jeton, $morceaux)
{
    $meilleur = 0;
    foreach ($morceaux as $morceau) {
        if ($morceau[1] !== null) {
            $meilleur = max($meilleur, pointsMot($jeton, $morceau[1]));
            if ($meilleur === 10) {
                break; // impossible de faire mieux
            }
        }
    }
    return $meilleur;
}

/**
 * Transforme les morceaux en segments à afficher : [texte, surligné (1 ou 0)].
 * Un mot est surligné s'il correspond à l'un des jetons.
 */
function segmentsSurlignes($morceaux, $jetons)
{
    $segments = [];
    foreach ($morceaux as $morceau) {
        $surligne = 0;
        if ($morceau[1] !== null) {
            foreach ($jetons as $jeton) {
                if (pointsMot($jeton, $morceau[1]) > 0) {
                    $surligne = 1;
                    break;
                }
            }
        }
        // On regroupe les morceaux voisins qui ont le même état (moins de segments)
        $dernier = count($segments) - 1;
        if ($dernier >= 0 && $segments[$dernier][1] === $surligne) {
            $segments[$dernier][0] .= $morceau[0];
        } else {
            $segments[] = [$morceau[0], $surligne];
        }
    }
    return $segments;
}

/**
 * Cherche les citations qui correspondent à $recherche.
 * Retourne au plus RECHERCHE_LIMITE résultats, les plus pertinents d'abord.
 * Chaque résultat contient : id, auteur, texte, est_favori, score,
 * segments_texte et segments_auteur (pour le surlignage).
 */
function rechercherCitations($recherche, $idUtilisateur)
{
    $jetons = jetonsRecherche($recherche);
    if (!$jetons) {
        return [];
    }
    $rechercheEntiere = implode(' ', $jetons);

    // Toutes les citations, avec l'information « favori » de l'utilisateur connecté
    $pdo = connexionBase('citations');
    $requete = $pdo->prepare(
        'SELECT c.id, c.auteur, c.texte, (f.citation_id IS NOT NULL) AS est_favori
         FROM citations c
         LEFT JOIN favoris f ON f.citation_id = c.id AND f.utilisateur_id = :utilisateur'
    );
    $requete->execute(['utilisateur' => $idUtilisateur]);

    $resultats = [];
    while ($citation = $requete->fetch()) {
        $morceauxAuteur = decouperEnMorceaux($citation['auteur']);
        $morceauxTexte  = decouperEnMorceaux($citation['texte']);

        $score = 0;
        foreach ($jetons as $jeton) {
            $points = max(1.5 * meilleursPoints($jeton, $morceauxAuteur), meilleursPoints($jeton, $morceauxTexte));
            if ($points <= 0) {
                continue 2; // un jeton introuvable : citation écartée
            }
            $score += $points;
        }

        // Bonus : la recherche complète apparaît telle quelle
        $auteurNormalise = implode(' ', array_filter(array_column($morceauxAuteur, 1)));
        $texteNormalise  = implode(' ', array_filter(array_column($morceauxTexte, 1)));
        if ($auteurNormalise === $rechercheEntiere) {
            $score += 15;
        } elseif (strpos($auteurNormalise, $rechercheEntiere) !== false || strpos($texteNormalise, $rechercheEntiere) !== false) {
            $score += 8;
        }

        $citation['est_favori']      = (bool) $citation['est_favori'];
        $citation['score']           = $score;
        $citation['segments_auteur'] = segmentsSurlignes($morceauxAuteur, $jetons);
        $citation['segments_texte']  = segmentsSurlignes($morceauxTexte, $jetons);
        $resultats[] = $citation;
    }

    // Tri : meilleur score d'abord, puis ordre alphabétique des auteurs
    usort($resultats, function ($a, $b) {
        if ($a['score'] != $b['score']) {
            return $b['score'] <=> $a['score'];
        }
        return strcmp(normaliserTexte($a['auteur']), normaliserTexte($b['auteur']));
    });

    return array_slice($resultats, 0, RECHERCHE_LIMITE);
}
