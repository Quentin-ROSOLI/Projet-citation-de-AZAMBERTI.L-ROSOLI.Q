<?php
/*
 * fin_page.php
 * Fin commune à toutes les pages : pied de page (sauf sur l'accueil) et fermeture du HTML.
 */
?>
    <?php if ($classeBody !== 'page-accueil') : ?>
        <footer class="pied">
            <p><?= afficher(t('nom_site')) ?></p>
        </footer>
    <?php endif; ?>
</body>
</html>
