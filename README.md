# Dictionnaire-de-Citations-Litteraires

Application web dynamique permettant de consulter et d'enrichir un dictionnaire de citations littéraires en ligne, propulsée par **PHP** et **MySQL**.

---

## Présentation du projet

Ce projet consiste à concevoir un **dictionnaire de citations littéraires interactif en ligne**. Chaque visiteur peut découvrir des citations partagées et contribuer en proposant ses citations préférées, rendues accessibles à l'ensemble des utilisateurs[cite: 1].

L'application repose sur un backend en **PHP** connecté à une base de données relationnelle **MySQL**, avec une distinction des rôles entre **visiteurs** et **administrateur**.

---

## Fonctionnalités principales

- **Consultation des citations** : affichage interactif des citations disponibles pour tous les visiteurs.
- **Carrousel automatique** : défilement des citations toutes les **15 secondes**, accompagné d'un changement d'image[cite: 1].
- **Dépôt / ajout de citations** : formulaire permettant d'ajouter une citation et son auteur dans la base de données[cite: 1, 2].
- **Authentification & gestion des droits** : connexion par identifiant et mot de passe pour accéder à l'espace d'administration[cite: 1, 2].
- **Administration (CRUD)** : gestion complète des citations (création, lecture, mise à jour, suppression) réservée à l'administrateur[cite: 1, 2].

---

## Modélisation et conception

### Diagramme de cas d'utilisation (UML)

La modélisation met en évidence deux acteurs principaux[cite: 1, 2] :

- **Visiteurs** : peuvent *consulter une citation* et *déposer une citation* (selon le périmètre défini)[cite: 1, 2].
- **Administrateur** : dispose des droits complets de gestion (**C.R.U.D** — *Create, Read, Update, Delete*) ainsi que de la suppression des citations[cite: 1, 2].

*(Tu peux insérer ici l'image de ton diagramme UML : `docs/uml-use-case.png`)*

### Visuel et interface

- **Page d'accueil / affichage** : message de bienvenue, zone de connexion (*Identifiant*, *Mot de passe*, *Valider*), mise en valeur de la citation sur visuel illustré (ex. : paysage / coucher de soleil) et carrousel cadencé toutes les 15 secondes[cite: 1].
- **Formulaire d'ajout de citation** : champs *Auteur* et zone de saisie de la citation, avec bouton de validation (*Poster*)[cite: 2].

*(Tu peux insérer ici tes maquettes / captures d'écran : `docs/maquette-accueil.png` et `docs/formulaire-ajout.png`)*

---

## Base de données (MySQL)

L'architecture des données s'articule autour :

- **D'une base / table `citations`** : stockage des citations littéraires et de leurs auteurs[cite: 2].
- **D'une gestion des comptes / droits d'accès** : distinction entre les accès visiteurs et les privilèges d'administration lors de la connexion[cite: 2].

### Cycle d'insertion d'une citation

1. Connexion au serveur **MySQL**[cite: 2].
2. Sélection de la base de données[cite: 2].
3. Exécution de la requête d'insertion (`INSERT`) à partir des données du formulaire[cite: 2].
4. Fermeture de la connexion **MySQL**[cite: 2].

---

## Technologies utilisées

| Technologie | Utilisation |
| ----------- | ----------- |
| **HTML / CSS** | Structure des pages, formulaires et mise en forme visuelle |
| **JavaScript** | Dynamisme côté client et gestion du carrousel (toutes les 15 s)[cite: 1] |
| **PHP** | Traitement des formulaires, authentification et requêtes serveur[cite: 1, 2] |
| **MySQL** | Stockage des citations et gestion des données[cite: 1, 2] |
| **Git / GitHub** | Versionnement, suivi et partage du code source |

---

## Organisation du dépôt

```text
Dictionnaire-de-Citations-Litteraires/
├── assets/
│   ├── css/
│   ├── js/
│   └── img/
├── config/
│   └── db.php              # Connexion à la base MySQL
├── includes/
│   ├── auth.php            # Gestion connexion / rôles (Visiteur / Admin)
│   └── functions.php       # Requêtes CRUD citations
├── docs/                   # Diagrammes UML et maquettes visuelles
├── index.php               # Page principale et carrousel de citations
├── ajouter.php             # Formulaire d'ajout de citation
├── admin.php               # Interface d'administration (CRUD / suppression)
└── README.md
