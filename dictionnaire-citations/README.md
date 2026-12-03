# Dictionnaire de citations littéraires — version 4

Projet scolaire en PHP, MySQL (PDO), HTML, CSS et JavaScript, sans framework, bibliothèque ni service externe
(pas même de police web). Il fonctionne avec une installation WAMP par défaut sous Windows.

Adresse après installation : `http://localhost/dictionnaire-citations/`

## Fonctionnalités

- Accueil : « Bienvenue », image de fond plein écran, citation au centre, connexion en haut à droite.
- Deux défilements indépendants sur l'accueil :
  - les citations changent toutes les 15 secondes (boutons Précédente / Pause / Suivante) ;
  - les images de fond changent toutes les 10 secondes, en fondu. Si l'ordinateur demande de réduire les animations, l'image reste fixe.
- Images de fond gérées par l'administrateur (Administration > Images de fond) : ajout de plusieurs images à la fois, masquer / réafficher, supprimer. Une image peut aussi être jointe en ajoutant une citation.
- Règles strictes pour les images, vérifiées par le serveur (et annoncées avant l'envoi, avec une miniature) :
  - format JPEG, PNG ou WebP, vérifié dans le contenu du fichier, et l'extension doit correspondre au contenu ;
  - 3 Mo au maximum par image ;
  - au moins 1920 × 1080 pixels, 6000 pixels de large au plus ;
  - image horizontale, proportions entre 3:2 et 2:1 (le 16:9 est idéal).
  Chaque refus est expliqué (taille trouvée, valeur attendue). Les réglages sont dans `includes/config.php`.
- Mur de citations : beaucoup de citations à la fois en cartes de tailles variées, agrandissement au survol, plein écran au clic (« Revenir au mur », touche Échap ou clic à côté pour sortir), bouton « Afficher plus ».
- Favoris : un cœur sur chaque citation, mis à jour sans recharger la page, et une page « Mes favoris ». Un visiteur non connecté est invité à se connecter.
- Recherche en direct, sans bouton. Elle ignore majuscules et accents, trouve les débuts de mots, tolère les petites fautes, classe les résultats par pertinence et surligne les mots trouvés.
- Pages auteurs : index alphabétique et page par auteur.
- Quiz « Qui a dit ça ? » avec les citations de la base.
- Mode sombre. Le choix est mémorisé ; sans choix, le site suit le réglage de l'ordinateur.
- Notifications discrètes en bas de l'écran.
- Bouton « Copier » sur les citations.
- Interface en français ou en anglais. Les citations ne sont pas traduites.
- Inscription : les nouveaux comptes sont toujours « visiteur ».
- Ajout de citations par tout le monde ; administration complète des citations.
- Changement du mot de passe administrateur depuis le site, et réinitialisation en ligne de commande.
- Affichage adapté au mobile.

Sans JavaScript, tout reste utilisable : les formulaires sont envoyés normalement et la page se recharge.

## Base de données

Tables : `authentification.utilisateurs`, `citations.citations`, `citations.favoris`
et, depuis la version 4, `citations.images_fond` (images du diaporama de l'accueil).
Les fichiers des images sont dans `images/fonds/`. Leur nom est choisi par le site (32 caractères au hasard).

## Arborescence

```
dictionnaire-citations/
├── index.php                 Accueil : carrousel des citations + diaporama des images
├── mur.php                   Mur de citations et plein écran                 (nouveau v4)
├── auteurs.php               Index des auteurs
├── auteur.php                Citations d'un auteur
├── recherche.php             Recherche en direct (HTML et JSON)
├── quiz.php                  Quiz « Qui a dit ça ? »
├── ajouter.php               « Ajout Citation » (+ image de fond pour l'admin)
├── inscription.php           Création de compte
├── favoris.php               Page « Mes favoris »
├── favori.php                Ajoute / retire un favori (POST, HTML ou JSON)
├── theme.php                 Enregistre le thème clair/sombre (POST)
├── langue.php                Choix de la langue (POST)
├── connexion.php             Connexion (POST)
├── deconnexion.php           Déconnexion (POST)
├── admin.php                 Administration, onglet Citations (admin)
├── admin_images.php          Administration, onglet Images de fond (admin)   (nouveau v4)
├── mot_de_passe.php          Administration, onglet Mot de passe (admin)     (nouveau v4)
├── modifier.php              Modification d'une citation (admin)
├── supprimer.php             Suppression d'une citation (admin, POST)
├── citation_aleatoire.php    Citation au hasard en JSON pour le carrousel
├── includes/                 Interdit au navigateur (.htaccess)
│   ├── config.php            Réglages (base de données, règles des images…) et démarrage
│   ├── fonctions.php         Fonctions communes (BDD, session, CSRF, langue, thème, JSON…)
│   ├── images_fond.php       Vérification, enregistrement et liste des images  (nouveau v4)
│   ├── moteur_recherche.php  Recherche tolérante et surlignage
│   ├── icones.php            Icônes SVG
│   ├── debut_page.php        <head>, barre de navigation, notifications
│   ├── fin_page.php          Pied de page
│   ├── entete.php            Barre de navigation
│   ├── onglets_admin.php     Onglets de l'administration                       (nouveau v4)
│   ├── regles_image.php      Rappel des règles des images                      (nouveau v4)
│   ├── carte_citation.php    Carte d'une citation
│   ├── bouton_favori.php     Bouton cœur
│   ├── page_erreur.php       Page d'erreur sans détail technique
│   └── .htaccess
├── lang/        fr.php  en.php  .htaccess
├── css/         style.css
├── js/          script.js
├── images/
│   └── fonds/   fond1.jpg … fond5.jpg + images ajoutées  .htaccess (images seulement)
├── outils/      hacher_mots_de_passe.php  changer_mot_de_passe.php  .htaccess
└── sql/         installation.sql  migration.sql  migration_v4.sql  .htaccess
```

## Installation ou mise à jour avec WAMP

1. Lancez WampServer et attendez que l'icône soit verte.
2. **Mise à jour :** faites d'abord une sauvegarde : copiez votre dossier `C:\wamp64\www\dictionnaire-citations`
   ailleurs, et exportez la base « citations » (phpMyAdmin > base > onglet **Exporter**).
3. Faites un clic droit sur le zip, puis **Extraire tout…**, et indiquez `C:\wamp64\www\` comme destination
   (acceptez de remplacer les fichiers). Vous devez obtenir `C:\wamp64\www\dictionnaire-citations\index.php`.
4. Choisissez le cas qui vous correspond, dans phpMyAdmin (`http://localhost/phpmyadmin`), onglet **Importer**, sans choisir de base :
   - **Vos bases sont en version 3** (ou 2) : importez `sql/migration_v4.sql`. Vos comptes, citations et favoris sont gardés.
   - **Nouvelle installation** : importez `sql/installation.sql`. Attention : ce script remplace les tables existantes.
   - **Vos bases sont encore en version 1** : importez `sql/migration.sql`, lancez `outils\hacher_mots_de_passe.php`
     (voir plus bas), puis importez `sql/migration_v4.sql`.
5. Si vous aviez changé les réglages MySQL, vérifiez-les dans `includes/config.php` : `DB_HOTE`, `DB_PORT`, `DB_UTILISATEUR`, `DB_MOT_DE_PASSE`.
6. Ouvrez `http://localhost/dictionnaire-citations/` et faites Ctrl + F5 pour recharger le style et le JavaScript.
7. Les anciens fichiers `images/fond1.jpg` à `fond5.jpg` (directement dans `images/`) ne servent plus : vous pouvez les supprimer.
   Les images utilisées sont maintenant dans `images/fonds/`.

Les comptes de départ s'appellent `admin` (administrateur) et `visiteur`. Leurs mots de passe de départ ne sont écrits
dans aucun fichier du site : changez celui de l'administrateur dès la première connexion (voir ci-dessous).

## Mots de passe

Les mots de passe sont enregistrés hachés (`password_hash()`) : personne, même l'administrateur de la base,
ne peut les relire. On ne peut donc pas « retrouver » un mot de passe, seulement le remplacer.

**Changer le mot de passe de l'administrateur (vous le connaissez) :** connectez-vous, puis
Administration > onglet **Mot de passe**. Le mot de passe actuel est demandé, puis le nouveau deux fois (8 caractères minimum).

**Réinitialiser un mot de passe oublié :** sur l'ordinateur qui héberge le site, ouvrez l'invite de commandes (touche Windows, tapez `cmd`) :
```
cd C:\wamp64\www\dictionnaire-citations
dir C:\wamp64\bin\php
C:\wamp64\bin\php\php8.x.x\php.exe outils\changer_mot_de_passe.php admin
```
La commande `dir` affiche le nom exact de votre dossier PHP : remplacez `php8.x.x` par ce nom.
Le script demande le nouveau mot de passe deux fois. Ne l'écrivez jamais dans la commande elle-même (elle resterait dans l'historique).
Sous Windows, les caractères tapés restent visibles : vérifiez que personne ne regarde l'écran.
Ce script refuse de s'exécuter depuis un navigateur.

Commande de migration des mots de passe en clair (seulement depuis la version 1) :
```
cd C:\wamp64\www\dictionnaire-citations
C:\wamp64\bin\php\php8.x.x\php.exe outils\hacher_mots_de_passe.php
```

## Images de fond

- Administration > **Images de fond** : choisissez une ou plusieurs images (10 au maximum par envoi). Chaque image reçoit un verdict
  avant l'envoi ; le serveur revérifie tout et explique chaque refus. Les images acceptées rejoignent le diaporama de l'accueil.
- **Masquer** retire une image du diaporama sans la supprimer ; **Supprimer** efface la ligne et le fichier.
- Les 5 dégradés fournis sont des images de départ : ajoutez vos photos, puis masquez ou supprimez les dégradés.
- Sans aucune image affichée, l'accueil utilise un fond sombre uni.
- Pour adapter les règles (poids, dimensions, proportions), modifiez les constantes `IMAGE_…` de `includes/config.php` :
  les messages et la vérification avant l'envoi suivent automatiquement.

## En cas de problème

- Page « Le site rencontre un problème technique » : le détail est dans le journal PHP (icône WAMP > PHP > `php_error.log`). Sur votre PC uniquement, vous pouvez aussi mettre `MODE_DEVELOPPEMENT` à `true` dans `includes/config.php`.
- Erreur de connexion à MySQL : vérifiez le port dans `includes/config.php`. C'est 3306 pour MySQL et souvent 3307 pour MariaDB sous WAMP.
- L'accueil n'a plus d'image de fond, et Administration > Images de fond demande d'importer un script : `sql/migration_v4.sql` n'a pas été importé (table `images_fond` absente de la base « citations »). Le site reste utilisable en attendant.
- Le poids maximum affiché pour les images est plus petit que 3 Mo : c'est la limite de PHP (`upload_max_filesize` dans php.ini, souvent 2 Mo par défaut). Pour l'augmenter : icône WAMP > PHP > Réglages PHP > `upload_max_filesize` (par exemple 8M) et `post_max_size` (par exemple 40M), puis redémarrez les services.
- Les images de fond ne s'affichent pas alors qu'elles sont dans la liste : le fichier `images/fonds/.htaccess` n'est peut-être pas accepté par votre Apache. Supprimez-le pour vérifier.
- Le style ne change pas après la mise à jour : normalement impossible, car l'adresse de `style.css` et de `script.js` contient leur date de modification (le navigateur prend toujours la dernière version). Sinon, Ctrl + F5.

## Sécurité

- Mots de passe hachés avec `password_hash()` et vérifiés avec `password_verify()`. Aucun mot de passe n'est écrit en clair dans les fichiers du site.
- Changement de mot de passe : mot de passe actuel obligatoire, nouvelle session et nouveau jeton CSRF après le changement.
- Requêtes préparées PDO partout.
- Affichage protégé par `htmlspecialchars()` en PHP et `textContent` en JavaScript, jamais `innerHTML`.
- Jeton CSRF sur tous les formulaires POST, y compris les envois en arrière-plan (favoris, thème, quiz) et l'envoi d'images. Toute action qui modifie des données exige un POST.
- Session sécurisée : cookie `HttpOnly` et `SameSite=Lax`, mode strict, `session_regenerate_id(true)` à la connexion.
- Rôles vérifiés côté serveur. L'inscription crée toujours un compte « visiteur ». Seul l'administrateur peut envoyer des images ; un fichier envoyé par quelqu'un d'autre est ignoré.
- Images envoyées : type réel lu dans le contenu (deux vérifications : `getimagesize()` et `fileinfo`), extension cohérente, poids, dimensions et proportions vérifiés ; nom de fichier choisi par le site ; dossier `images/fonds` limité aux images.
- Validation côté serveur de toutes les données reçues. Thème limité à `clair`/`sombre`, langue à `fr`/`en`, page de retour limitée au site.
- Bonne réponse du quiz gardée en session, jamais envoyée au navigateur avant la réponse.
- Erreurs détaillées masquées aux visiteurs, en HTML comme en JSON.
- En-têtes de sécurité : Content-Security-Policy limitée au site, `nosniff`, interdiction d'affichage dans une iframe.
- Dossiers `includes`, `lang`, `outils` et `sql` interdits au navigateur.
