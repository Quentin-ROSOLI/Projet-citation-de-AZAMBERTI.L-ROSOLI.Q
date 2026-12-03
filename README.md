
# Dictionnaire de citations littéraires
 
Application web PHP / MySQL pour consulter et enrichir un dictionnaire de citations littéraires.
Projet scolaire sans framework ni service externe, prévu pour WAMP sous Windows.
 
| Version | Adresse |
| ------- | ------- |
| Locale | `http://localhost/dictionnaire-citations/` |
| En ligne (alwaysdata) | `https://citations.alwaysdata.net/` |
 
## Fonctionnalités
 
- **Accueil** : citation sur image plein écran ; les citations changent toutes les 15 s, les images toutes les 10 s.
- **Ajout de citations** ouvert à tous, même sans compte.
- **Mur**, **pages auteurs**, **recherche en direct** (tolère accents et fautes) et **quiz** « Qui a dit ça ? ».
- **Favoris** pour les comptes connectés.
- **Administration** (admin) : CRUD des citations, gestion des images de fond, changement de mot de passe.
- Inscription (comptes toujours « visiteur »), mode sombre, interface FR / EN, affichage mobile.
| Acteur | Peut |
| ------ | ---- |
| Visiteur non connecté | consulter, ajouter une citation, créer un compte |
| `visiteur` connecté | + gérer ses favoris |
| `admin` | + modifier / supprimer les citations, gérer les images de fond |
 
## Technologies et prérequis
 
- HTML, CSS, JavaScript, PHP (PDO), MySQL.
- Apache 2.4 (WAMP, XAMPP…), PHP 7.3 minimum avec `pdo_mysql`, `mbstring`, `fileinfo`, MySQL ou MariaDB + phpMyAdmin.
- Environnement d'origine : PHP 8.5.13, MySQL 9.7.4, phpMyAdmin 5.2.3.
## Arborescence
 
```
dictionnaire-citations/
├── index.php, mur.php, auteurs.php, auteur.php, recherche.php, quiz.php   Pages publiques
├── ajouter.php, inscription.php, connexion.php, deconnexion.php
├── favoris.php, favori.php                    Favoris
├── admin.php, admin_images.php, mot_de_passe.php, modifier.php, supprimer.php   Administration
├── citation_aleatoire.php, theme.php, langue.php   Appels JavaScript / préférences
├── includes/      config.php (réglages BDD) + fonctions communes — interdit au navigateur
├── lang/          fr.php, en.php
├── css/, js/      style.css, script.js
├── images/fonds/  Images de fond de l'accueil
├── outils/        Scripts en ligne de commande (mots de passe)
└── sql/           installation.sql, migration.sql, migration_v4.sql
```
 
## Bases de données
 
Deux bases, dont les noms sont écrits dans le code : **`authentification`** et **`citations`**.
 
| Base | Table | Rôle |
| ---- | ----- | ---- |
| `authentification` | `utilisateurs` | Comptes : identifiant, mot de passe haché, rôle (`visiteur` / `admin`) |
| `citations` | `citations` | Auteur, texte, date d'ajout |
| `citations` | `favoris` | Lien utilisateur ↔ citation (clés étrangères vers les deux bases) |
| `citations` | `images_fond` | Images du diaporama (fichier dans `images/fonds/`, affichée ou masquée) |
 
## Installation locale (WAMP)
 
1. Extraire le zip dans `C:\wamp64\www\` pour obtenir `C:\wamp64\www\dictionnaire-citations\index.php`.
2. Dans phpMyAdmin (`http://localhost/phpmyadmin`), créer les bases `authentification` et `citations`
   (interclassement `utf8mb4_unicode_ci`).
3. Importer **dans cet ordre**, en sélectionnant d'abord la base puis l'onglet **Importer** :
   1. `authentification.sql` dans `authentification` ;
   2. `citations.sql` dans `citations`.
4. Si besoin, adapter la connexion dans `includes/config.php` (par défaut : `localhost`, port `3306`, `root`, sans mot de passe).
5. Ouvrir `http://localhost/dictionnaire-citations/`.
Pour une installation vierge, importer plutôt `sql/installation.sql` sans sélectionner de base : il crée les deux bases
(et remplace les tables existantes). Pour une mise à jour depuis la version 3, importer `sql/migration_v4.sql`.
 
## Version en ligne
 
- Servie à la racine du domaine, en HTTPS.
- Mot de passe `admin` différent de la version locale (voir ci-dessous).
- Réglages MySQL de l'hébergement : *à compléter*. Sur alwaysdata, les bases sont normalement préfixées par le nom
  du compte, alors que le code attend `authentification` et `citations`.
## Comptes par défaut
 
| Version | Identifiant | Mot de passe | Rôle |
| ------- | ----------- | ------------ | ---- |
| Locale | `admin` | `admin123` | admin |
| En ligne | `admin` | `jyxquq-8koHke-xezjag` | admin |
| Les deux | `visiteur` | `visiteur123` | visiteur |
 
## Sécurité
 
Mots de passe hachés (`password_hash()`), requêtes préparées PDO, échappement des sorties, jeton CSRF sur les
formulaires, rôles vérifiés côté serveur, dossiers `includes`, `lang`, `outils` et `sql` interdits au navigateur.
