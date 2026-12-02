<?php
/*
 * quiz.php — « Qui a dit ça ? »
 * Une citation de la base est affichée avec 4 auteurs possibles (ou moins
 * s'il y a peu d'auteurs). La bonne réponse est gardée dans la SESSION,
 * jamais dans la page : impossible de tricher en lisant le code HTML.
 *
 * Actions (POST + jeton CSRF) :
 *   repondre    : vérifie la réponse choisie (champ « reponse » = numéro du choix)
 *   suivante    : nouvelle question
 *   recommencer : remet le score à zéro et pose une nouvelle question
 * Avec script.js, ces actions répondent en JSON (pas de rechargement).
 * Sans JavaScript, la page se recharge.
 */
require_once 'includes/config.php';

const QUIZ_NOMBRE_CHOIX = 4;

/**
 * Prépare une nouvelle question : une citation au hasard, son auteur
 * et jusqu'à 3 autres auteurs tirés au hasard, dans le désordre.
 * Retourne null s'il y a moins de 2 auteurs différents dans la base.
 */
function nouvelleQuestion()
{
    $pdo = connexionBase('citations');

    $requete = $pdo->prepare('SELECT auteur, texte FROM citations ORDER BY RAND() LIMIT 1');
    $requete->execute();
    $citation = $requete->fetch();
    if (!$citation) {
        return null;
    }

    // GROUP BY : chaque autre auteur n'apparaît qu'une fois
    $requete = $pdo->prepare(
        'SELECT auteur FROM citations WHERE auteur <> :auteur GROUP BY auteur ORDER BY RAND() LIMIT ' . (QUIZ_NOMBRE_CHOIX - 1)
    );
    $requete->execute(['auteur' => $citation['auteur']]);
    $autresAuteurs = $requete->fetchAll(PDO::FETCH_COLUMN);
    if (!$autresAuteurs) {
        return null;
    }

    $choix = array_merge([$citation['auteur']], $autresAuteurs);
    shuffle($choix); // mélange les réponses

    return [
        'texte'   => $citation['texte'],
        'choix'   => $choix,
        'bonne'   => array_search($citation['auteur'], $choix, true), // numéro de la bonne réponse
        'reponse' => null,                                          // numéro choisi (null = pas encore répondu)
    ];
}

/**
 * Données de la question envoyées à script.js (sans la bonne réponse !).
 */
function questionPourJson($question)
{
    return [
        'ok'    => true,
        'texte' => $question['texte'],
        'choix' => $question['choix'],
        'score' => $_SESSION['quiz_score'],
        'total' => $_SESSION['quiz_total'],
    ];
}

// Score de la session
$_SESSION['quiz_score'] = $_SESSION['quiz_score'] ?? 0;
$_SESSION['quiz_total'] = $_SESSION['quiz_total'] ?? 0;

// ---------------------------------------------------------------------
// Traitement des actions
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierRequetePost();
    $action = champTexte($_POST, 'action');

    if ($action === 'repondre') {
        $question = $_SESSION['quiz'] ?? null;
        $valeur   = $_POST['reponse'] ?? '';

        // La réponse doit être un numéro de choix valide
        $reponseValide = $question !== null && is_string($valeur) && ctype_digit($valeur)
                         && (int) $valeur < count($question['choix']);

        if (!$reponseValide) {
            afficherPageErreur('erreur_requete', 400);
        }

        // On ne compte qu'une seule réponse par question
        if ($question['reponse'] === null) {
            $question['reponse'] = (int) $valeur;
            $_SESSION['quiz_total']++;
            if ($question['reponse'] === $question['bonne']) {
                $_SESSION['quiz_score']++;
            }
            $_SESSION['quiz'] = $question;
        }

        if (demandeJson()) {
            repondreJson([
                'ok'      => true,
                'correct' => $question['reponse'] === $question['bonne'],
                'choisi'  => $question['reponse'],
                'bonne'   => $question['bonne'],
                'auteur'  => $question['choix'][$question['bonne']],
                'score'   => $_SESSION['quiz_score'],
                'total'   => $_SESSION['quiz_total'],
            ]);
        }
    } elseif ($action === 'suivante' || $action === 'recommencer') {
        if ($action === 'recommencer') {
            $_SESSION['quiz_score'] = 0;
            $_SESSION['quiz_total'] = 0;
        }
        $_SESSION['quiz'] = nouvelleQuestion();

        if (demandeJson()) {
            if ($_SESSION['quiz'] === null) {
                repondreJson(['ok' => false, 'message' => t('quiz_impossible')], 409);
            }
            repondreJson(questionPourJson($_SESSION['quiz']));
        }
    } else {
        afficherPageErreur('erreur_requete', 400);
    }

    // Sans JavaScript : on recharge la page (évite de renvoyer le formulaire en actualisant)
    rediriger('quiz.php');
}

// ---------------------------------------------------------------------
// Affichage
// ---------------------------------------------------------------------
if (empty($_SESSION['quiz'])) {
    $_SESSION['quiz'] = nouvelleQuestion();
}
$question  = $_SESSION['quiz'];
$aRepondu  = $question !== null && $question['reponse'] !== null;

$titrePage = t('titre_quiz');
$nomPage   = 'quiz';
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu contenu-lecture">
        <h1><?= afficher(t('titre_quiz')) ?></h1>
        <p class="introduction"><?= afficher(t('quiz_introduction')) ?></p>

        <?php if ($question === null) : ?>
            <p class="etat-vide"><?= afficher(t('quiz_impossible')) ?></p>
        <?php else : ?>
            <section id="quiz" class="carte quiz">
                <p class="quiz-score">
                    <?= afficher(t('quiz_score')) ?>
                    <strong id="quiz-score"><?= (int) $_SESSION['quiz_score'] ?></strong>
                    / <span id="quiz-total"><?= (int) $_SESSION['quiz_total'] ?></span>
                </p>

                <blockquote class="quiz-citation">
                    <p id="quiz-texte"><?= afficher($question['texte']) ?></p>
                </blockquote>

                <!-- Chaque choix est un bouton : script.js envoie la réponse sans recharger -->
                <form id="quiz-formulaire" action="quiz.php" method="post">
                    <?= champCsrf() ?>
                    <input type="hidden" name="action" value="repondre">
                    <div id="quiz-choix" class="quiz-choix">
                        <?php foreach ($question['choix'] as $numero => $auteur) : ?>
                            <?php
                            $classe = 'choix';
                            if ($aRepondu && $numero === $question['bonne']) {
                                $classe .= ' choix-juste';
                            } elseif ($aRepondu && $numero === $question['reponse']) {
                                $classe .= ' choix-faux';
                            }
                            ?>
                            <button type="submit" name="reponse" value="<?= $numero ?>" class="<?= $classe ?>"<?= $aRepondu ? ' disabled' : '' ?>>
                                <?= afficher($auteur) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </form>

                <!-- Résultat de la réponse -->
                <p id="quiz-resultat" class="quiz-resultat" role="status">
                    <?php if ($aRepondu) : ?>
                        <?php $bonAuteur = $question['choix'][$question['bonne']]; ?>
                        <?php if ($question['reponse'] === $question['bonne']) : ?>
                            <span class="resultat-juste"><?= afficher(t('quiz_bravo')) ?></span>
                        <?php else : ?>
                            <span class="resultat-faux"><?= afficher(t('quiz_rate', ['auteur' => $bonAuteur])) ?></span>
                        <?php endif; ?>
                        <a href="auteur.php?nom=<?= afficher(urlencode($bonAuteur)) ?>"><?= afficher(t('quiz_voir_auteur')) ?></a>
                    <?php endif; ?>
                </p>

                <div class="quiz-suite">
                    <form id="quiz-suivante" action="quiz.php" method="post"<?= $aRepondu ? '' : ' hidden' ?>>
                        <?= champCsrf() ?>
                        <input type="hidden" name="action" value="suivante">
                        <button type="submit" class="bouton"><?= afficher(t('quiz_suivante')) ?></button>
                    </form>
                    <form id="quiz-recommencer" action="quiz.php" method="post">
                        <?= champCsrf() ?>
                        <input type="hidden" name="action" value="recommencer">
                        <button type="submit" class="bouton-lien"><?= afficher(t('quiz_recommencer')) ?></button>
                    </form>
                </div>
            </section>
        <?php endif; ?>
    </main>

<?php require 'includes/fin_page.php'; ?>
