# Dictionnaire-de-Citations-Litteraires

Application web dynamique permettant de consulter et d'enrichir un dictionnaire de citations littéraires en ligne, propulsée par **PHP** et **MySQL**[cite: 1, 2].

---

## Présentation du projet

Ce projet consiste à concevoir un **dictionnaire de citations littéraires interactif en ligne**[cite: 1]. Chaque visiteur peut découvrir des citations partagées et contribuer en proposant ses citations préférées, rendues accessibles à l'ensemble des utilisateurs[cite: 1].

L'application repose sur un backend en **PHP** connecté à une base de données relationnelle **MySQL**, avec une distinction des rôles entre **visiteurs** et **administrateur**[cite: 1, 2].

---

## Fonctionnalités principales

- **Consultation des citations** : affichage interactif des citations disponibles pour tous les visiteurs
- **Carrousel automatique** : défilement des citations toutes les **15 secondes**, accompagné d'un changement d'image
- **Dépôt / ajout de citations** : formulaire permettant d'ajouter une citation et son auteur dans la base de données
- **Authentification & gestion des droits** : connexion par identifiant et mot de passe pour accéder à l'espace d'administration
- **Administration (CRUD)** : gestion complète des citations (création, lecture, mise à jour, suppression) réservée à l'administrateur[cite: 1, 2]

---

## Modélisation et conception

### Diagramme de cas d'utilisation (UML)

La modélisation met en évidence deux acteurs principaux :

- **Visiteurs** : peuvent *consulter une citation* et *déposer une citation* (selon le périmètre défini)
- **Administrateur** : dispose des droits complets de gestion (**C.R.U.D** — *Create, Read, Update, Delete*) ainsi que de la suppression des citations[cite: 1, 2]

### Visuel et interface

- **Page d'accueil / affichage** : message de bienvenue, zone de connexion (*Identifiant*, *Mot de passe*, *Valider*), mise en valeur de la citation sur visuel illustré (ex. : paysage / coucher de soleil) et carrousel cadencé toutes les 15 secondes
- **Formulaire d'ajout de citation** : champs *Auteur* et zone de saisie de la citation, avec bouton de validation (*Poster*)[cite: 1, 2]

---

## Base de données (MySQL)

L'architecture des données s'articule autour :

- **D'une base / table `citations`** : stockage des citations littéraires et de leurs auteurs
- **D'une gestion des comptes / droits d'accès** : distinction entre les accès visiteurs et les privilèges d'administration lors de la connexion[cite: 2]

### Cycle d'insertion d'une citation

1. Connexion au serveur **MySQL**
2. Sélection de la base de données
3. Exécution de la requête d'insertion (`INSERT`) à partir des données du formulaire
4. Fermeture de la connexion **MySQL**[cite: 2]

---

## Technologies utilisées

| Technologie | Utilisation |
| ----------- | ----------- |
| **HTML / CSS** | Structure des pages, formulaires et mise en forme visuelle |
| **JavaScript** | Dynamisme côté client et gestion du carrousel (toutes les 15 s) |
| **PHP** | Traitement des formulaires, authentification et requêtes serveur |
| **MySQL** | Stockage des citations et gestion des données |
| **Git / GitHub** | Versionnement, suivi et partage du code source[cite: 1, 2] |

---

## Bonnes pratiques et sécurité

- **Requêtes préparées** : utilisation de requêtes préparées (PDO ou MySQLi) pour prévenir les injections SQL lors de l'ajout, la modification ou la suppression de citations
- **Protection des accès** : vérification des droits d'administration côté serveur avant d'autoriser la suppression ou la gestion CRUD
- **Échappement des sorties** : sécurisation de l'affichage des textes saisis par les utilisateurs pour éviter les failles XSS
- **Gestion des identifiants** : stockage sécurisé des mots de passe (hachage) et exclusion des identifiants sensibles du dépôt Git[cite: 1, 2]
