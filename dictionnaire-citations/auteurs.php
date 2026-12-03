<?php
/*
 * auteurs.php — Index des auteurs
 * Tous les auteurs par ordre alphabétique, regroupés par lettre,
 * avec le nombre de citations. Chaque nom mène à sa page (auteur.php).
 */
require_once 'includes/config.php';
require_once 'includes/moteur_recherche.php'; // pour normaliserTexte()

$pdo = connexionBase('citations');
$requete = $pdo->prepare('SELECT auteur, COUNT(*) AS nombre FROM citations GROUP BY auteur ORDER BY auteur');
$requete->execute();

// Regroupement par première lettre (sans accent) : « Émile » va sous « E »
$parLettre = [];
while ($ligne = $requete->fetch()) {
    $lettre = strtoupper(substr(normaliserTexte(mb_substr($ligne['auteur'], 0, 1)), 0, 1));
    if (!ctype_alpha($lettre)) {
        $lettre = '#';
    }
    $parLettre[$lettre][] = $ligne;
}

$titrePage = t('titre_auteurs');
require 'includes/debut_page.php';
?>

    <main id="contenu" class="contenu contenu-lecture">
        <h1><?= afficher(t('titre_auteurs')) ?></h1>

        <?php if (!$parLettre) : ?>
            <p class="etat-vide"><?= afficher(t('aucune_citation')) ?></p>
        <?php else : ?>
            <!-- Raccourcis vers chaque lettre -->
            <nav class="lettres" aria-label="<?= afficher(t('auteurs_par_lettre')) ?>">
                <?php foreach (array_keys($parLettre) as $lettre) : ?>
                    <a href="#lettre-<?= $lettre === '#' ? 'autre' : $lettre ?>"><?= afficher($lettre) ?></a>
                <?php endforeach; ?>
            </nav>

            <?php foreach ($parLettre as $lettre => $auteurs) : ?>
                <section class="groupe-lettre" id="lettre-<?= $lettre === '#' ? 'autre' : $lettre ?>">
                    <h2 class="titre-lettre"><?= afficher($lettre) ?></h2>
                    <ul class="liste-auteurs">
                        <?php foreach ($auteurs as $auteur) : ?>
                            <li>
                                <a href="auteur.php?nom=<?= afficher(urlencode($auteur['auteur'])) ?>"><?= afficher($auteur['auteur']) ?></a>
                                <span class="texte-doux"><?= afficher(t('nombre_citations_auteur', ['nombre' => $auteur['nombre']])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

<?php require 'includes/fin_page.php'; ?>
