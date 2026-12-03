<?php
/*
 * mur.php — Mur de citations
 * Beaucoup de citations à la fois, en cartes de tailles variées (disposition
 * « en briques » calculée par script.js, simple grille sans JavaScript).
 * - Survol d'une carte : elle s'agrandit légèrement (style.css).
 * - Clic sur une carte (ou sur son bouton « Agrandir ») : la citation s'affiche
 *   en plein écran sur une image de fond, comme sur l'accueil.
 *   « Revenir au mur », la touche Échap ou un clic à côté du texte referment.
 * - « Afficher plus » ajoute les citations suivantes sans recharger la page.
 *
 * Sans JavaScript : mur.php?page=2 affiche les citations suivantes, et
 * mur.php?citation=3 ouvre la citation n° 3 en plein écran.
 * Avec l'en-tête « Accept: application/json » (script.js), la page renvoie
 * les citations de la page demandée en JSON.
 * Simple lecture (GET) : pas besoin de jeton CSRF.
 */
require_once 'includes/config.php';

/**
 * Classe de taille d'une carte selon la longueur du texte : les citations courtes
 * sont écrites plus grand, les longues plus petit. Mêmes seuils dans script.js.
 */
function classeLongueurCitation($texte)
{
    $longueur = mb_strlen($texte);
    if ($longueur <= 70) {
        return 'citation-courte';
    }
    return $longueur > 180 ? 'citation-longue' : '';
}

$pdo = connexionBase('citations');

$requete = $pdo->prepare('SELECT COUNT(*) FROM citations');
$requete->execute();
$total = (int) $requete->fetchColumn();

$nombrePages = max(1, (int) ceil($total / MUR_PAR_PAGE));
// $pageMur (et non $page) : entete.php utilise déjà une variable $page dans sa boucle de liens
$pageMur = min(max(1, champEntier($_GET, 'page')), $nombrePages);

// La jointure avec « favoris » indique si l'utilisateur connecté a mis la citation en favori
$debutRequete = 'SELECT c.id, c.auteur, c.texte, (f.citation_id IS NOT NULL) AS est_favori
                 FROM citations c
                 LEFT JOIN favoris f ON f.citation_id = c.id AND f.utilisateur_id = :utilisateur';

// Les plus récentes d'abord. LIMIT / OFFSET sont envoyés comme des nombres entiers.
$requete = $pdo->prepare($debutRequete . ' ORDER BY c.date_ajout DESC, c.id DESC LIMIT :limite OFFSET :decalage');
$requete->bindValue('utilisateur', idUtilisateur(), PDO::PARAM_INT);
$requete->bindValue('limite', MUR_PAR_PAGE, PDO::PARAM_INT);
$requete->bindValue('decalage', ($pageMur - 1) * MUR_PAR_PAGE, PDO::PARAM_INT);
$requete->execute();
$citations = $requete->fetchAll();

// --- Réponse JSON pour « Afficher plus » (script.js) ---
if (demandeJson()) {
    $liste = [];
    foreach ($citations as $citation) {
        $liste[] = [
            'id'     => (int) $citation['id'],
            'auteur' => $citation['auteur'],
            'texte'  => $citation['texte'],
            'favori' => (bool) $citation['est_favori'],
        ];
    }
    repondreJson(['ok' => true, 'page' => $pageMur, 'pages' => $nombrePages, 'total' => $total, 'citations' => $liste]);
}

// --- Citation ouverte en plein écran (mur.php?citation=ID, utile sans JavaScript) ---
$adresseMur = $pageMur > 1 ? 'mur.php?page=' . $pageMur : 'mur.php';
$debutAgrandir = $pageMur > 1 ? 'mur.php?page=' . $pageMur . '&citation=' : 'mur.php?citation=';

$citationOuverte = false;
$idDemande = champEntier($_GET, 'citation');
if ($idDemande > 0) {
    $requete = $pdo->prepare($debutRequete . ' WHERE c.id = :id');
    $requete->execute(['utilisateur' => idUtilisateur(), 'id' => $idDemande]);
    $citationOuverte = $requete->fetch();
}

// Images de fond du plein écran : les mêmes que celles de l'accueil
$imagesFond = adressesImagesFond();

$urlRetour = $adresseMur; // utilisé par carte_citation.php (cœur sans JavaScript)
$titrePage = t('titre_mur');
$nomPage   = 'mur';
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu">
        <h1><?= afficher(t('titre_mur')) ?></h1>
        <p class="introduction"><?= afficher(t('mur_introduction')) ?></p>

        <?php if (!$citations) : ?>
            <p class="etat-vide">
                <?= afficher(t('aucune_citation')) ?>
                <a href="ajouter.php"><?= afficher(t('ajouter_premiere')) ?></a>
            </p>
        <?php else : ?>
            <!-- Nombre de citations affichées : mis à jour par script.js après « Afficher plus » -->
            <p id="etat-mur" class="compteur" role="status"
               data-total="<?= $total ?>"><?= afficher(t('mur_etat', ['affichees' => count($citations), 'total' => $total])) ?></p>

            <ul id="mur" class="liste-cartes mur">
                <?php foreach ($citations as $citation) : ?>
                    <?php
                    $classeCarte = classeLongueurCitation($citation['texte']);
                    $urlAgrandir = $debutAgrandir . (int) $citation['id'];
                    require 'includes/carte_citation.php';
                    ?>
                <?php endforeach; ?>
            </ul>

            <?php if ($nombrePages > 1) : ?>
                <nav class="pagination" aria-label="<?= afficher(t('mur_pagination')) ?>">
                    <?php if ($pageMur > 1) : ?>
                        <a class="bouton bouton-secondaire" rel="prev"
                           href="<?= $pageMur > 2 ? 'mur.php?page=' . ($pageMur - 1) : 'mur.php' ?>"><?= afficher(t('mur_precedentes')) ?></a>
                    <?php endif; ?>
                    <?php if ($pageMur < $nombrePages) : ?>
                        <!-- Sans JavaScript : lien vers la page suivante ; avec : ajoute les citations ici -->
                        <a id="mur-plus" class="bouton bouton-secondaire" rel="next"
                           href="mur.php?page=<?= $pageMur + 1 ?>"
                           data-page="<?= $pageMur + 1 ?>" data-pages="<?= $nombrePages ?>"><?= afficher(t('mur_plus')) ?></a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>

            <!-- Modèle de carte vide, recopié par script.js pour « Afficher plus » -->
            <template id="modele-carte">
                <?php
                $citation    = ['id' => 0, 'auteur' => '', 'texte' => '', 'est_favori' => false];
                $classeCarte = '';
                $urlAgrandir = 'mur.php?citation=0';
                require 'includes/carte_citation.php';
                ?>
            </template>
        <?php endif; ?>
    </main>

    <?php
    // Contenu de départ du plein écran : la citation demandée, sinon vide (rempli par script.js)
    $texteOuvert  = $citationOuverte ? $citationOuverte['texte'] : '';
    $auteurOuvert = $citationOuverte ? $citationOuverte['auteur'] : '';
    $adresseFermer = $adresseMur . ($citationOuverte ? '#citation-' . (int) $citationOuverte['id'] : '');
    ?>
    <!-- Plein écran : <dialog> (Échap le ferme, le reste de la page est inactif pendant l'affichage).
         data-images : images de fond, une différente à chaque ouverture (script.js). -->
    <dialog id="plein-ecran" class="plein-ecran" aria-labelledby="plein-ecran-texte"
            data-images="<?= afficher(json_encode($imagesFond, JSON_UNESCAPED_SLASHES)) ?>"<?= $citationOuverte ? ' open' : '' ?>>
        <div class="fond" aria-hidden="true">
            <?php if ($imagesFond) : ?>
                <img class="fond-image visible" src="<?= afficher($imagesFond[0]) ?>" alt="" decoding="async"<?= $citationOuverte ? '' : ' loading="lazy"' ?>>
            <?php endif; ?>
        </div>

        <a id="plein-ecran-fermer" class="bouton bouton-petit bouton-sur-image plein-ecran-fermer"
           href="<?= afficher($adresseFermer) ?>">
            <?= icone('fermer') ?> <?= afficher(t('plein_ecran_fermer')) ?>
        </a>

        <div class="plein-ecran-scene citation-copiable">
            <figure class="citation">
                <blockquote>
                    <p id="plein-ecran-texte" class="texte-citation<?= $citationOuverte && mb_strlen($texteOuvert) > 180 ? ' citation-longue' : '' ?>"><?= afficher($texteOuvert) ?></p>
                </blockquote>
                <figcaption>
                    <a id="plein-ecran-auteur" class="auteur-citation lien-auteur"
                       href="auteur.php?nom=<?= afficher(urlencode($auteurOuvert)) ?>"><?= afficher($auteurOuvert) ?></a>
                </figcaption>
            </figure>
            <div class="commandes">
                <button type="button" class="bouton-icone bouton-sur-image bouton-copier" hidden
                        aria-label="<?= afficher(t('copier')) ?>" title="<?= afficher(t('copier')) ?>">
                    <?= icone('copier') ?>
                </button>
            </div>
        </div>
    </dialog>

<?php require 'includes/fin_page.php'; ?>
