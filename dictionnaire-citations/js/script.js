/*
 * script.js — tout le JavaScript du site (aucune bibliothèque)
 * Ce fichier est chargé dans le <head> : la première ligne s'exécute avant
 * l'affichage de la page, le reste attend que le HTML soit prêt.
 *
 * Sommaire :
 *   1. Outils communs (textes traduits, envoi au serveur, notifications)
 *   2. Barre de navigation (menu mobile, menus déroulants)
 *   3. Mode sombre
 *   4. Copier une citation
 *   5. Favoris (cœur)
 *   6. Confirmation avant suppression
 *   7. Carrousel des citations de l'accueil
 *   8. Recherche en direct
 *   9. Quiz « Qui a dit ça ? »
 *  10. Diaporama des images de fond de l'accueil
 *  11. Mur de citations et plein écran
 *  12. Vérification des images avant l'envoi (administration)
 *
 * Règles de sécurité :
 * - les textes venant du serveur sont affichés avec textContent, jamais innerHTML ;
 * - chaque envoi (POST) reprend le formulaire de la page, donc son jeton CSRF.
 *
 * Tout fonctionne aussi sans JavaScript : les formulaires sont alors
 * envoyés normalement et la page se recharge.
 */

// Indique au CSS que le JavaScript fonctionne (classe « js » sur <html>)
document.documentElement.classList.add('js');

document.addEventListener('DOMContentLoaded', function () {
    initialiserNotifications();
    initialiserMenuMobile();
    initialiserDeroulants();
    initialiserTheme();
    initialiserCopie();
    initialiserFavoris();
    initialiserConfirmationsSuppression();
    initialiserCarrousel();
    initialiserRechercheEnDirect();
    initialiserQuiz();
    initialiserDiaporama();
    initialiserMur();
    initialiserApercuImages();
});

// =====================================================================
// 1. Outils communs
// =====================================================================

let textesTraduits = null;

/**
 * Retourne un texte traduit (lu dans l'attribut data-textes de <body>).
 * Les {mots} sont remplacés par les valeurs données.
 * Exemple : texte('quiz_rate', { auteur: 'Victor Hugo' })
 */
function texte(cle, valeurs) {
    if (textesTraduits === null) {
        try {
            textesTraduits = JSON.parse(document.body.dataset.textes || '{}');
        } catch (erreur) {
            textesTraduits = {};
        }
    }
    let resultat = textesTraduits[cle] || cle;
    for (const nom in valeurs) {
        resultat = resultat.split('{' + nom + '}').join(valeurs[nom]);
    }
    return resultat;
}

/**
 * Encode un texte pour une adresse (ex. « l'été » → « l%27%C3%A9t%C3%A9 »).
 * Les caractères ! ' ( ) * sont aussi encodés : le serveur n'accepte
 * que des adresses de retour simples (voir urlRetourValide en PHP).
 */
function encoder(valeur) {
    return encodeURIComponent(valeur).replace(/[!'()*]/g, function (caractere) {
        return '%' + caractere.charCodeAt(0).toString(16).toUpperCase();
    });
}

/**
 * Envoie des données en POST et lit la réponse JSON du serveur.
 * L'en-tête Accept indique au PHP de répondre en JSON (voir demandeJson()).
 * En cas de problème réseau, on obtient { ok: false, message: … }.
 */
function envoyerPost(adresse, donnees) {
    return fetch(adresse, {
        method: 'POST',
        body: donnees,
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    })
        .then(function (reponse) {
            return reponse.json();
        })
        .catch(function () {
            return { ok: false, message: texte('erreur_reseau') };
        });
}

/**
 * Envoie un formulaire de la page en arrière-plan.
 * getAttribute('action') : formulaire.action ne marche pas si le formulaire
 * contient un champ nommé « action » (c'est le cas des favoris et du quiz).
 */
function envoyerFormulaire(formulaire) {
    return envoyerPost(formulaire.getAttribute('action'), new FormData(formulaire));
}

/**
 * Affiche une notification discrète en bas de l'écran.
 * type : 'succes', 'info' ou 'erreur'.
 */
function notifier(message, type) {
    const zone = document.getElementById('notifications');
    if (!zone || !message) {
        return;
    }
    const notification = document.createElement('p');
    notification.className = 'notification notification-' + (type || 'succes');
    notification.setAttribute('role', type === 'erreur' ? 'alert' : 'status');
    notification.textContent = message;
    zone.appendChild(notification);
    preparerNotification(notification);
}

/**
 * Ajoute le bouton « Fermer » et programme la disparition automatique
 * (4 secondes, ou 8 secondes pour une erreur).
 */
function preparerNotification(notification) {
    const bouton = document.createElement('button');
    bouton.type = 'button';
    bouton.className = 'notification-fermer';
    bouton.setAttribute('aria-label', texte('fermer'));
    bouton.textContent = '×';
    bouton.addEventListener('click', function () {
        fermerNotification(notification);
    });
    notification.appendChild(bouton);

    const duree = notification.classList.contains('notification-erreur') ? 8000 : 4000;
    setTimeout(function () {
        fermerNotification(notification);
    }, duree);
}

function fermerNotification(notification) {
    notification.classList.add('sortie');
    setTimeout(function () {
        notification.remove();
    }, 250);
}

/**
 * Les messages envoyés par le serveur (ex. « Vous êtes connecté. »)
 * deviennent eux aussi des notifications qui disparaissent seules.
 */
function initialiserNotifications() {
    document.querySelectorAll('#notifications .notification').forEach(preparerNotification);
}

/**
 * Met à jour les champs « retour » (page où revenir après la langue, le thème…).
 */
function mettreAJourRetour(adresse) {
    document.querySelectorAll('.champ-retour').forEach(function (champ) {
        champ.value = adresse;
    });
}

// =====================================================================
// 2. Barre de navigation
// =====================================================================

function initialiserMenuMobile() {
    const bouton = document.querySelector('.bouton-menu');
    const menu = document.getElementById('menu-principal');
    if (!bouton || !menu) {
        return;
    }
    bouton.addEventListener('click', function () {
        const ouvert = menu.classList.toggle('ouvert');
        bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
    });
}

/**
 * Menus déroulants (<details>) : connexion et compte.
 * Un seul ouvert à la fois ; fermeture par un clic ailleurs ou la touche Échap.
 */
function initialiserDeroulants() {
    const deroulants = document.querySelectorAll('details.deroulant');

    deroulants.forEach(function (deroulant) {
        deroulant.addEventListener('toggle', function () {
            if (deroulant.open) {
                deroulants.forEach(function (autre) {
                    if (autre !== deroulant) {
                        autre.open = false;
                    }
                });
            }
        });
    });

    document.addEventListener('click', function (evenement) {
        deroulants.forEach(function (deroulant) {
            if (deroulant.open && !deroulant.contains(evenement.target)) {
                deroulant.open = false;
            }
        });
    });

    document.addEventListener('keydown', function (evenement) {
        if (evenement.key !== 'Escape') {
            return;
        }
        deroulants.forEach(function (deroulant) {
            if (deroulant.open) {
                deroulant.open = false;
                deroulant.querySelector('summary').focus();
            }
        });
        const menu = document.getElementById('menu-principal');
        if (menu && menu.classList.contains('ouvert')) {
            document.querySelector('.bouton-menu').click();
        }
    });

    // Si la page s'ouvre avec le formulaire de connexion déplié, on place le curseur dedans
    const connexion = document.getElementById('connexion');
    if (connexion && connexion.open) {
        document.getElementById('connexion-identifiant').focus();
    }
}

/**
 * Invite un visiteur non connecté à se connecter (clic sur un cœur).
 */
function inviterConnexion() {
    notifier(texte('favori_invite'), 'info');
    const connexion = document.getElementById('connexion');
    if (connexion) {
        connexion.open = true;
        document.getElementById('connexion-identifiant').focus();
    }
}

// =====================================================================
// 3. Mode sombre
// =====================================================================

/**
 * Thème affiché : celui choisi (attribut data-theme), sinon celui du système.
 */
function themeActuel() {
    const choisi = document.documentElement.dataset.theme;
    if (choisi) {
        return choisi;
    }
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'sombre' : 'clair';
}

function initialiserTheme() {
    const formulaire = document.querySelector('.formulaire-theme');
    if (!formulaire) {
        return;
    }
    mettreAJourBoutonTheme(formulaire);

    formulaire.addEventListener('submit', function (evenement) {
        evenement.preventDefault();

        // Le thème change tout de suite à l'écran…
        const nouveauTheme = themeActuel() === 'sombre' ? 'clair' : 'sombre';
        document.documentElement.dataset.theme = nouveauTheme;
        formulaire.querySelector('input[name="theme"]').value = nouveauTheme;
        mettreAJourBoutonTheme(formulaire);

        // … et le choix est enregistré par le serveur (cookie) pour les prochaines visites
        envoyerFormulaire(formulaire).then(function (donnees) {
            if (!donnees.ok) {
                notifier(donnees.message, 'erreur');
            }
        });
    });
}

function mettreAJourBoutonTheme(formulaire) {
    const libelle = themeActuel() === 'sombre' ? texte('theme_vers_clair') : texte('theme_vers_sombre');
    const bouton = formulaire.querySelector('button');
    bouton.setAttribute('aria-label', libelle);
    bouton.title = libelle;
}

// =====================================================================
// 4. Copier une citation
// =====================================================================

function initialiserCopie() {
    // Les boutons étaient cachés pour les navigateurs sans JavaScript
    document.querySelectorAll('.bouton-copier').forEach(function (bouton) {
        bouton.hidden = false;
    });

    // Un seul écouteur pour toute la page : marche aussi pour les résultats ajoutés plus tard
    document.addEventListener('click', function (evenement) {
        const bouton = evenement.target.closest('.bouton-copier');
        if (!bouton) {
            return;
        }
        const bloc = bouton.closest('.citation-copiable');
        const citation = bloc.querySelector('.texte-citation').textContent.trim();
        const auteur = bloc.querySelector('.auteur-citation').textContent.trim();

        copierTexte('« ' + citation + ' » — ' + auteur)
            .then(function () {
                notifier(texte('copie_reussie'), 'succes');
            })
            .catch(function () {
                notifier(texte('copie_echec'), 'erreur');
            });
    });
}

/**
 * Copie un texte dans le presse-papiers.
 * navigator.clipboard fonctionne sur http://localhost et en HTTPS ;
 * sinon on utilise l'ancienne méthode avec une zone de texte temporaire.
 */
function copierTexte(valeur) {
    if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(valeur);
    }
    return new Promise(function (resoudre, rejeter) {
        const zone = document.createElement('textarea');
        zone.value = valeur;
        zone.setAttribute('readonly', '');
        zone.className = 'zone-copie-temporaire';
        document.body.appendChild(zone);
        zone.select();
        const reussi = document.execCommand('copy');
        zone.remove();
        if (reussi) {
            resoudre();
        } else {
            rejeter();
        }
    });
}

// =====================================================================
// 5. Favoris (cœur)
// =====================================================================

function initialiserFavoris() {
    // Utilisateur connecté : le formulaire du cœur est envoyé en arrière-plan
    document.addEventListener('submit', function (evenement) {
        const formulaire = evenement.target.closest('.formulaire-favori');
        if (!formulaire) {
            return;
        }
        evenement.preventDefault();

        const bouton = formulaire.querySelector('.bouton-coeur');
        bouton.disabled = true; // évite les doubles clics

        envoyerFormulaire(formulaire).then(function (donnees) {
            bouton.disabled = false;

            if (donnees.connexion_requise) {
                inviterConnexion();
                return;
            }
            if (!donnees.ok) {
                notifier(donnees.message, 'erreur');
                return;
            }

            mettreAJourCoeur(formulaire, donnees.favori, true);
            notifier(donnees.message, 'succes');
            apresChangementFavori(formulaire, donnees.favori);
        });
    });

    // Visiteur non connecté : le cœur l'invite à se connecter
    document.addEventListener('click', function (evenement) {
        if (evenement.target.closest('.coeur-invite')) {
            evenement.preventDefault();
            inviterConnexion();
        }
    });
}

/**
 * Met le cœur dans le bon état (plein = favori) et prépare la prochaine action.
 */
function mettreAJourCoeur(formulaire, estFavori, animer) {
    formulaire.querySelector('input[name="action"]').value = estFavori ? 'retirer' : 'ajouter';

    const bouton = formulaire.querySelector('.bouton-coeur');
    const libelle = estFavori ? texte('favori_retirer') : texte('favori_ajouter');
    bouton.setAttribute('aria-pressed', estFavori ? 'true' : 'false');
    bouton.setAttribute('aria-label', libelle);
    bouton.title = libelle;

    if (animer) {
        bouton.classList.remove('anime');
        void bouton.offsetWidth; // relance l'animation même si on clique vite
        bouton.classList.add('anime');
    }
}

/**
 * Conséquences d'un changement de favori selon la page :
 * - accueil : on mémorise l'état dans l'historique du carrousel ;
 * - « Mes favoris » : la carte retirée disparaît.
 */
function apresChangementFavori(formulaire, estFavori) {
    if (carrousel.historique.length > 0) {
        carrousel.historique[carrousel.position].favori = estFavori;
    }

    if (document.body.dataset.page === 'favoris' && !estFavori) {
        const carte = formulaire.closest('.carte-citation');
        carte.classList.add('disparition');
        setTimeout(function () {
            carte.remove();
            mettreAJourCompteurFavoris();
        }, 300);
    }
}

function mettreAJourCompteurFavoris() {
    const liste = document.getElementById('liste-favoris');
    const compteur = document.getElementById('compteur-favoris');
    const nombre = liste.children.length;

    if (nombre === 0) {
        liste.remove();
        compteur.remove();
        document.getElementById('favoris-vide').hidden = false;
    } else {
        compteur.textContent = compteur.dataset.modele.split('{nombre}').join(nombre);
    }
}

// =====================================================================
// 6. Confirmation avant suppression (page d'administration)
// =====================================================================

function initialiserConfirmationsSuppression() {
    document.querySelectorAll('.formulaire-supprimer').forEach(function (formulaire) {
        formulaire.addEventListener('submit', function (evenement) {
            // Le message (traduit) est dans l'attribut data-confirmation
            if (!confirm(formulaire.dataset.confirmation)) {
                evenement.preventDefault();
            }
        });
    });
}

// =====================================================================
// 7. Carrousel des citations de l'accueil
// Il ne change QUE la citation. L'image de fond a son propre diaporama
// (partie 10), avec sa propre minuterie : les deux ne changent pas en même temps.
// =====================================================================

const DUREE_AFFICHAGE = 15000; // 15 secondes entre deux citations
const TAILLE_HISTORIQUE = 50;  // citations gardées pour le bouton « Précédente »

// État du carrousel
const carrousel = {
    historique: [],     // citations déjà affichées : { id, auteur, texte, favori }
    position: 0,        // indice de la citation affichée dans l'historique
    minuteur: null,     // identifiant du setInterval
    enPause: false,
    enChargement: false,
};

function initialiserCarrousel() {
    const zone = document.getElementById('carrousel');
    if (!zone) {
        return; // pas de carrousel sur cette page
    }

    // La première citation est déjà dans la page : on la met dans l'historique
    carrousel.historique.push({
        id: zone.dataset.id,
        auteur: document.getElementById('citation-auteur').textContent,
        texte: document.getElementById('citation-texte').textContent,
        favori: zone.dataset.favori === '1',
    });

    document.querySelector('.commandes-carrousel').hidden = false;

    document.getElementById('bouton-precedente').addEventListener('click', function () {
        citationPrecedente();
        demarrerMinuteur(); // le délai de 15 s repart de zéro après un clic
    });
    document.getElementById('bouton-suivante').addEventListener('click', function () {
        citationSuivante();
        demarrerMinuteur();
    });
    document.getElementById('bouton-pause').addEventListener('click', basculerPause);

    demarrerMinuteur();
}

/**
 * (Re)lance le changement automatique toutes les 15 secondes, sauf en pause.
 */
function demarrerMinuteur() {
    clearInterval(carrousel.minuteur);
    if (!carrousel.enPause) {
        carrousel.minuteur = setInterval(citationSuivante, DUREE_AFFICHAGE);
    }
}

function basculerPause() {
    const bouton = document.getElementById('bouton-pause');
    carrousel.enPause = !carrousel.enPause;

    // Le CSS affiche l'icône « lecture » quand aria-pressed vaut true
    const libelle = carrousel.enPause ? texte('carrousel_lecture') : texte('carrousel_pause');
    bouton.setAttribute('aria-pressed', carrousel.enPause ? 'true' : 'false');
    bouton.setAttribute('aria-label', libelle);
    bouton.title = libelle;

    // En pause, les lecteurs d'écran annoncent les changements faits avec les boutons
    document.getElementById('citation').setAttribute('aria-live', carrousel.enPause ? 'polite' : 'off');

    demarrerMinuteur();
}

function citationPrecedente() {
    if (carrousel.position > 0) {
        carrousel.position--;
        afficherCitation(carrousel.historique[carrousel.position]);
    }
}

/**
 * Avance dans l'historique si on était revenu en arrière,
 * sinon demande une nouvelle citation au serveur.
 */
function citationSuivante() {
    if (carrousel.position < carrousel.historique.length - 1) {
        carrousel.position++;
        afficherCitation(carrousel.historique[carrousel.position]);
        return;
    }
    if (carrousel.enChargement) {
        return; // une demande est déjà en cours
    }
    carrousel.enChargement = true;

    const actuelle = carrousel.historique[carrousel.position];

    fetch('citation_aleatoire.php?exclure=' + encodeURIComponent(actuelle.id), { headers: { Accept: 'application/json' } })
        .then(function (reponse) {
            if (!reponse.ok) {
                throw new Error('Réponse du serveur : ' + reponse.status);
            }
            return reponse.json();
        })
        .then(function (citation) {
            if (!citation) {
                return;
            }
            carrousel.historique.push(citation);
            if (carrousel.historique.length > TAILLE_HISTORIQUE) {
                carrousel.historique.shift(); // on oublie la plus ancienne
            }
            carrousel.position = carrousel.historique.length - 1;
            afficherCitation(citation);
        })
        .catch(function (erreur) {
            // En cas de problème, on garde simplement la citation actuelle
            console.error('Impossible de charger une nouvelle citation :', erreur);
        })
        .finally(function () {
            carrousel.enChargement = false;
        });
}

/**
 * Fait disparaître la citation, change son contenu, puis la fait réapparaître.
 */
function afficherCitation(citation) {
    const bloc = document.getElementById('citation');

    // Pas de fondu si l'utilisateur a demandé à réduire les animations
    const sansAnimation = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const dureeFondu = sansAnimation ? 0 : 600; // même durée que la transition dans style.css

    bloc.classList.add('estompe');

    setTimeout(function () {
        // textContent : le texte est affiché tel quel, sans interpréter de HTML
        document.getElementById('citation-texte').textContent = citation.texte;
        const lienAuteur = document.getElementById('citation-auteur');
        lienAuteur.textContent = citation.auteur;
        lienAuteur.href = 'auteur.php?nom=' + encoder(citation.auteur);

        mettreAJourActionsAccueil(citation);
        document.getElementById('bouton-precedente').disabled = (carrousel.position === 0);

        bloc.classList.remove('estompe');
    }, dureeFondu);
}

/**
 * Met à jour ce qui dépend de la citation affichée :
 * le cœur, et les adresses de retour (langue, thème, connexion).
 */
function mettreAJourActionsAccueil(citation) {
    const adresse = 'index.php?citation=' + encodeURIComponent(citation.id);
    mettreAJourRetour(adresse);

    const zone = document.getElementById('actions-accueil');
    const formulaire = zone.querySelector('.formulaire-favori');
    if (formulaire) {
        formulaire.querySelector('input[name="id"]').value = citation.id;
        formulaire.querySelector('input[name="retour"]').value = adresse;
        mettreAJourCoeur(formulaire, citation.favori, false);
    }
    const invitation = zone.querySelector('.coeur-invite');
    if (invitation) {
        invitation.href = adresse + '&connexion=1';
    }
}

// =====================================================================
// 8. Recherche en direct
// =====================================================================

const DELAI_RECHERCHE = 250;  // millisecondes sans frappe avant de chercher
const RECHERCHE_MIN = 2;      // même valeur que dans config.php

function initialiserRechercheEnDirect() {
    const champ = document.getElementById('q');
    if (!champ) {
        return;
    }
    const formulaire = document.getElementById('formulaire-recherche');
    const liste = document.getElementById('resultats-recherche');
    const etat = document.getElementById('etat-recherche');
    const modele = document.getElementById('modele-carte');

    let minuteur = null;     // délai d'attente (debounce)
    let controleur = null;   // permet d'annuler la demande précédente

    // Entrée : recherche immédiate, sans recharger la page
    formulaire.addEventListener('submit', function (evenement) {
        evenement.preventDefault();
        clearTimeout(minuteur);
        lancerRecherche();
    });

    // Frappe : on attend une courte pause avant de chercher (« debounce »)
    champ.addEventListener('input', function () {
        clearTimeout(minuteur);
        minuteur = setTimeout(lancerRecherche, DELAI_RECHERCHE);
    });

    function lancerRecherche() {
        const recherche = champ.value.trim();
        const adresse = recherche ? 'recherche.php?q=' + encoder(recherche) : 'recherche.php';

        // L'adresse de la page suit la recherche (actualiser, partager, changer de langue)
        history.replaceState(null, '', adresse);
        mettreAJourRetour(adresse);

        if (recherche.length < RECHERCHE_MIN) {
            liste.replaceChildren();
            etat.textContent = recherche ? texte('recherche_trop_court') : '';
            return;
        }

        // Une nouvelle frappe annule la demande précédente (les réponses ne se mélangent pas)
        if (controleur) {
            controleur.abort();
        }
        controleur = new AbortController();

        fetch(adresse, { headers: { Accept: 'application/json' }, signal: controleur.signal })
            .then(function (reponse) {
                return reponse.json();
            })
            .then(function (donnees) {
                afficherResultats(donnees, adresse);
            })
            .catch(function (erreur) {
                if (erreur.name !== 'AbortError') {
                    etat.textContent = texte('erreur_reseau');
                }
            });
    }

    function afficherResultats(donnees, adresse) {
        if (!donnees.ok) {
            liste.replaceChildren();
            etat.textContent = donnees.message;
            return;
        }

        const cartes = document.createDocumentFragment();
        donnees.resultats.forEach(function (resultat) {
            cartes.appendChild(creerCarte(modele, resultat, adresse));
        });
        liste.replaceChildren(cartes);

        const cle = donnees.resultats.length > 0 ? 'recherche_resultats' : 'recherche_aucun';
        etat.textContent = texte(cle, { nombre: donnees.resultats.length, recherche: donnees.recherche });
    }
}

/**
 * Crée une carte de résultat à partir du modèle <template> de la page.
 */
function creerCarte(modele, resultat, adresse) {
    const carte = modele.content.firstElementChild.cloneNode(true);
    carte.dataset.id = resultat.id;

    remplirAvecSurlignage(carte.querySelector('.texte-citation'), resultat.segments_texte);

    const lienAuteur = carte.querySelector('.auteur-citation');
    remplirAvecSurlignage(lienAuteur, resultat.segments_auteur);
    lienAuteur.href = 'auteur.php?nom=' + encoder(resultat.auteur);

    carte.querySelector('.bouton-copier').hidden = false;

    const formulaire = carte.querySelector('.formulaire-favori');
    if (formulaire) {
        formulaire.querySelector('input[name="id"]').value = resultat.id;
        formulaire.querySelector('input[name="retour"]').value = adresse;
        mettreAJourCoeur(formulaire, resultat.favori, false);
    }
    const invitation = carte.querySelector('.coeur-invite');
    if (invitation) {
        invitation.href = adresse + (adresse.indexOf('?') === -1 ? '?' : '&') + 'connexion=1';
    }
    return carte;
}

/**
 * Écrit un texte dans un élément en surlignant (<mark>) les mots trouvés.
 * segments : liste de [texte, surligné (1 ou 0)] préparée par le serveur.
 * Chaque morceau est ajouté avec textContent / createTextNode (aucun HTML interprété).
 */
function remplirAvecSurlignage(element, segments) {
    element.replaceChildren();
    segments.forEach(function (segment) {
        if (segment[1]) {
            const marque = document.createElement('mark');
            marque.textContent = segment[0];
            element.appendChild(marque);
        } else {
            element.appendChild(document.createTextNode(segment[0]));
        }
    });
}

// =====================================================================
// 9. Quiz « Qui a dit ça ? »
// =====================================================================

function initialiserQuiz() {
    const quiz = document.getElementById('quiz');
    if (!quiz) {
        return;
    }
    const formulaire = document.getElementById('quiz-formulaire');
    const zoneChoix = document.getElementById('quiz-choix');
    const resultat = document.getElementById('quiz-resultat');
    const suivante = document.getElementById('quiz-suivante');
    const recommencer = document.getElementById('quiz-recommencer');

    // Clic sur un choix : la réponse est envoyée sans recharger la page
    zoneChoix.addEventListener('click', function (evenement) {
        const bouton = evenement.target.closest('.choix');
        if (!bouton || bouton.disabled) {
            return;
        }
        evenement.preventDefault();
        repondre(bouton);
    });
    formulaire.addEventListener('submit', function (evenement) {
        evenement.preventDefault();
    });

    suivante.addEventListener('submit', function (evenement) {
        evenement.preventDefault();
        envoyerFormulaire(suivante).then(afficherQuestion);
    });
    recommencer.addEventListener('submit', function (evenement) {
        evenement.preventDefault();
        envoyerFormulaire(recommencer).then(afficherQuestion);
    });

    function boutonsChoix() {
        return zoneChoix.querySelectorAll('.choix');
    }

    function repondre(bouton) {
        const donnees = new FormData(formulaire);
        donnees.set('reponse', bouton.value);
        boutonsChoix().forEach(function (choix) {
            choix.disabled = true;
        });

        envoyerPost(formulaire.getAttribute('action'), donnees).then(function (reponse) {
            if (!reponse.ok) {
                notifier(reponse.message, 'erreur');
                boutonsChoix().forEach(function (choix) {
                    choix.disabled = false;
                });
                return;
            }

            // Bonne réponse en vert, mauvaise réponse choisie en rouge
            boutonsChoix().forEach(function (choix, numero) {
                if (numero === reponse.bonne) {
                    choix.classList.add('choix-juste');
                } else if (numero === reponse.choisi) {
                    choix.classList.add('choix-faux');
                }
            });
            afficherScore(reponse.score, reponse.total);
            afficherResultat(reponse.correct, reponse.auteur);

            suivante.hidden = false;
            suivante.querySelector('button').focus();
        });
    }

    function afficherResultat(correct, auteur) {
        resultat.replaceChildren();

        const phrase = document.createElement('span');
        phrase.className = correct ? 'resultat-juste' : 'resultat-faux';
        phrase.textContent = correct ? texte('quiz_bravo') : texte('quiz_rate', { auteur: auteur });

        const lien = document.createElement('a');
        lien.href = 'auteur.php?nom=' + encoder(auteur);
        lien.textContent = texte('quiz_voir_auteur');

        resultat.append(phrase, ' ', lien);
    }

    function afficherQuestion(question) {
        if (!question.ok) {
            notifier(question.message, 'erreur');
            return;
        }

        quiz.classList.add('estompe');
        setTimeout(function () {
            document.getElementById('quiz-texte').textContent = question.texte;

            // Nouveaux boutons de choix (le texte est ajouté avec textContent)
            zoneChoix.replaceChildren();
            question.choix.forEach(function (auteur, numero) {
                const bouton = document.createElement('button');
                bouton.type = 'submit';
                bouton.name = 'reponse';
                bouton.value = numero;
                bouton.className = 'choix';
                bouton.textContent = auteur;
                zoneChoix.appendChild(bouton);
            });

            afficherScore(question.score, question.total);
            resultat.replaceChildren();
            suivante.hidden = true;
            quiz.classList.remove('estompe');
            zoneChoix.querySelector('.choix').focus();
        }, 200);
    }

    function afficherScore(score, total) {
        document.getElementById('quiz-score').textContent = score;
        document.getElementById('quiz-total').textContent = total;
    }
}

// =====================================================================
// 10. Diaporama des images de fond de l'accueil
// Une nouvelle image toutes les 10 secondes, en fondu, indépendamment des
// citations (partie 7). La liste des images est dans l'attribut data-images
// de #fond (préparée par index.php, déjà mélangée au hasard).
// =====================================================================

const DUREE_IMAGE = 10000;       // 10 secondes entre deux images
const DUREE_FONDU_IMAGE = 1600;  // même durée que la transition de .fond-image dans style.css

/**
 * Lit la liste des adresses d'images dans l'attribut data-images d'un élément.
 */
function lireImages(element) {
    try {
        const liste = JSON.parse(element.dataset.images || '[]');
        return Array.isArray(liste) ? liste : [];
    } catch (erreur) {
        return [];
    }
}

function initialiserDiaporama() {
    const fond = document.getElementById('fond');
    if (!fond) {
        return;
    }
    const images = lireImages(fond);

    // Avec 0 ou 1 image, rien ne change. Si l'utilisateur a demandé à réduire
    // les animations (réglage du système), l'image reste fixe.
    if (images.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    let position = 0;      // indice de l'image affichée (la première est déjà dans la page)
    let enCours = false;   // un changement est en cours (chargement ou fondu)

    setInterval(function () {
        // Onglet caché : inutile de télécharger des images que personne ne voit
        if (document.hidden || enCours) {
            return;
        }
        enCours = true;
        const suivante = (position + 1) % images.length;

        chargerImage(images[suivante])
            .then(function (image) {
                return afficherImageFond(fond, image);
            })
            .catch(function () {
                // Image introuvable ou abîmée : on la saute, la suivante viendra au prochain tour
            })
            .finally(function () {
                position = suivante;
                enCours = false;
            });
    }, DUREE_IMAGE);
}

/**
 * Télécharge une image et attend qu'elle soit prête à l'affichage :
 * le fondu ne commence jamais sur une image à moitié chargée.
 */
function chargerImage(adresse) {
    return new Promise(function (resoudre, rejeter) {
        const image = new Image();
        image.onload = function () {
            if (image.decode) {
                image.decode().then(function () {
                    resoudre(image);
                }, function () {
                    resoudre(image);
                });
            } else {
                resoudre(image);
            }
        };
        image.onerror = rejeter;
        image.src = adresse;
    });
}

/**
 * Pose la nouvelle image PAR-DESSUS l'ancienne, la fait apparaître en fondu,
 * puis retire l'ancienne : il n'y a jamais d'écran vide entre deux images.
 */
function afficherImageFond(fond, image) {
    image.className = 'fond-image';
    image.alt = '';
    fond.appendChild(image);
    void image.offsetWidth; // le navigateur « voit » l'image invisible avant de lancer le fondu
    image.classList.add('visible');

    return new Promise(function (resoudre) {
        setTimeout(function () {
            fond.querySelectorAll('.fond-image').forEach(function (ancienne) {
                if (ancienne !== image) {
                    ancienne.remove();
                }
            });
            resoudre();
        }, DUREE_FONDU_IMAGE);
    });
}

// =====================================================================
// 11. Mur de citations et plein écran (mur.php)
// =====================================================================

const MUR_RANGEE = 4;          // hauteur d'une rangée de la grille : grid-auto-rows dans style.css
const LONGUEUR_COURTE = 70;    // mêmes seuils que classeLongueurCitation() dans mur.php
const LONGUEUR_LONGUE = 180;

function initialiserMur() {
    const dialogue = document.getElementById('plein-ecran');
    if (dialogue) {
        initialiserPleinEcran(dialogue);
    }
    const mur = document.getElementById('mur');
    if (!mur) {
        return;
    }

    const placer = disposerEnBriques(mur);
    mur.querySelectorAll('.carte-citation').forEach(placer);

    // Clic n'importe où sur une carte : plein écran.
    // Les liens et boutons de la carte (auteur, copier, cœur) gardent leur rôle.
    mur.addEventListener('click', function (evenement) {
        const carte = evenement.target.closest('.carte-citation');
        if (!carte || !dialogue) {
            return;
        }
        const surAgrandir = evenement.target.closest('.bouton-agrandir');
        if (!surAgrandir && evenement.target.closest('a, button, form')) {
            return;
        }
        // Le visiteur sélectionne du texte : on ne l'interrompt pas
        if (!surAgrandir && String(window.getSelection()).trim() !== '') {
            return;
        }
        evenement.preventDefault();
        ouvrirPleinEcran(dialogue, carte);
    });

    initialiserAfficherPlus(mur, placer);
}

/**
 * Disposition « en briques » : chaque carte occupe autant de rangées de 4 px
 * que sa hauteur l'exige (+ l'espace entre les cartes). Ainsi, des cartes de
 * hauteurs différentes s'emboîtent sans laisser de trou.
 * Retourne la fonction qui place une carte (utilisée aussi pour les cartes ajoutées).
 */
function disposerEnBriques(mur) {
    function placerCarte(carte) {
        const ecart = parseFloat(getComputedStyle(mur).columnGap) || 0;
        // offsetHeight : hauteur réelle, sans l'agrandissement du survol
        const rangees = Math.ceil((carte.offsetHeight + ecart) / MUR_RANGEE);
        // Changement de style par le CSSOM (autorisé par la règle de sécurité CSP,
        // contrairement à un attribut style="…" écrit dans le HTML)
        carte.style.gridRowEnd = 'span ' + rangees;
    }

    // ResizeObserver : replace une carte dès que sa taille change
    // (largeur de la fenêtre, rotation d'un téléphone, taille du texte…)
    if ('ResizeObserver' in window) {
        const observateur = new ResizeObserver(function (entrees) {
            entrees.forEach(function (entree) {
                placerCarte(entree.target);
            });
        });
        return function (carte) {
            observateur.observe(carte);
        };
    }

    // Navigateur ancien : on recalcule tout quand la fenêtre change de taille
    window.addEventListener('resize', function () {
        mur.querySelectorAll('.carte-citation').forEach(placerCarte);
    });
    return placerCarte;
}

/**
 * Classe de taille d'une carte selon la longueur de la citation.
 */
function classeLongueur(texteCitation) {
    if (texteCitation.length <= LONGUEUR_COURTE) {
        return 'citation-courte';
    }
    return texteCitation.length > LONGUEUR_LONGUE ? 'citation-longue' : '';
}

/**
 * « Afficher plus de citations » : charge la page suivante en JSON et
 * ajoute ses cartes à la fin du mur, sans recharger la page.
 */
function initialiserAfficherPlus(mur, placer) {
    const bouton = document.getElementById('mur-plus');
    const etat = document.getElementById('etat-mur');
    const modele = document.getElementById('modele-carte');
    if (!bouton || !modele) {
        return;
    }

    bouton.addEventListener('click', function (evenement) {
        evenement.preventDefault();
        if (bouton.getAttribute('aria-busy') === 'true') {
            return; // un chargement est déjà en cours
        }
        bouton.setAttribute('aria-busy', 'true');
        const page = parseInt(bouton.dataset.page, 10);

        fetch('mur.php?page=' + page, { headers: { Accept: 'application/json' } })
            .then(function (reponse) {
                if (!reponse.ok) {
                    throw new Error('Réponse du serveur : ' + reponse.status);
                }
                return reponse.json();
            })
            .then(function (donnees) {
                const nouvelles = [];
                donnees.citations.forEach(function (citation) {
                    // Une citation ajoutée entre-temps peut décaler les pages : pas de doublon
                    if (mur.querySelector('[data-id="' + citation.id + '"]')) {
                        return;
                    }
                    nouvelles.push(creerCarteMur(modele, citation));
                });
                nouvelles.forEach(function (carte) {
                    mur.appendChild(carte);
                    placer(carte);
                });

                etat.textContent = texte('mur_etat', { affichees: mur.children.length, total: etat.dataset.total });

                if (page >= donnees.pages) {
                    bouton.remove(); // plus rien à charger
                } else {
                    bouton.dataset.page = page + 1;
                    bouton.href = 'mur.php?page=' + (page + 1);
                }

                // Clavier : on continue la lecture à la première nouvelle carte
                if (nouvelles.length > 0) {
                    nouvelles[0].querySelector('.lien-auteur').focus();
                }
            })
            .catch(function () {
                notifier(texte('erreur_reseau'), 'erreur');
            })
            .finally(function () {
                bouton.removeAttribute('aria-busy');
            });
    });
}

/**
 * Carte du mur créée à partir du modèle <template> (même rendu que le PHP).
 */
function creerCarteMur(modele, citation) {
    const carte = creerCarte(modele, {
        id: citation.id,
        auteur: citation.auteur,
        favori: citation.favori,
        segments_texte: [[citation.texte, 0]],   // aucun mot surligné
        segments_auteur: [[citation.auteur, 0]],
    }, 'mur.php');

    carte.id = 'citation-' + citation.id;
    const classe = classeLongueur(citation.texte);
    if (classe) {
        carte.classList.add(classe);
    }
    carte.querySelector('.bouton-agrandir').href = 'mur.php?citation=' + encodeURIComponent(citation.id);
    return carte;
}

// --- Plein écran ---

const pleinEcran = {
    images: [],         // images de fond possibles
    imageActuelle: 0,
    carteOrigine: null, // carte d'où vient la citation (le focus y revient à la fermeture)
    reouverture: false, // vrai pendant la réouverture « en mode modal » au chargement
};

function initialiserPleinEcran(dialogue) {
    pleinEcran.images = lireImages(dialogue);

    // « Revenir au mur » : sans JavaScript c'est un lien ; ici, il ferme la fenêtre
    document.getElementById('plein-ecran-fermer').addEventListener('click', function (evenement) {
        evenement.preventDefault();
        dialogue.close();
    });

    // Clic à côté du texte (sur le fond) : fermeture
    dialogue.addEventListener('click', function (evenement) {
        if (evenement.target === dialogue || evenement.target.classList.contains('plein-ecran-scene')) {
            dialogue.close();
        }
    });

    // Après la fermeture (bouton, clic ou touche Échap)
    dialogue.addEventListener('close', function () {
        if (pleinEcran.reouverture) {
            pleinEcran.reouverture = false; // simple réouverture : la fenêtre reste affichée
            return;
        }
        // L'adresse « mur.php?citation=3 » redevient « mur.php »
        const adresse = new URL(window.location.href);
        if (adresse.searchParams.has('citation')) {
            adresse.searchParams.delete('citation');
            history.replaceState(null, '', adresse.pathname.split('/').pop() + adresse.search);
        }
        if (pleinEcran.carteOrigine) {
            const bouton = pleinEcran.carteOrigine.querySelector('.bouton-agrandir');
            (bouton || pleinEcran.carteOrigine).focus();
        }
    });

    // Page ouverte avec mur.php?citation=3 : la fenêtre est déjà affichée par le PHP.
    // On la rouvre « en mode modal » pour avoir Échap et le reste de la page inactif.
    if (dialogue.open) {
        const id = new URL(window.location.href).searchParams.get('citation');
        pleinEcran.carteOrigine = id ? document.getElementById('citation-' + id) : null;
        pleinEcran.reouverture = true;
        dialogue.close();
        dialogue.showModal();
    }
}

/**
 * Affiche la citation d'une carte en plein écran, sur une nouvelle image de fond.
 */
function ouvrirPleinEcran(dialogue, carte) {
    const texteCitation = carte.querySelector('.texte-citation').textContent;
    const lienCarte = carte.querySelector('.auteur-citation');

    const texteGrand = document.getElementById('plein-ecran-texte');
    texteGrand.textContent = texteCitation;
    texteGrand.classList.toggle('citation-longue', texteCitation.length > LONGUEUR_LONGUE);

    const lienAuteur = document.getElementById('plein-ecran-auteur');
    lienAuteur.textContent = lienCarte.textContent;
    lienAuteur.href = lienCarte.getAttribute('href');

    // Une image différente à chaque ouverture
    const image = dialogue.querySelector('.fond-image');
    if (image && pleinEcran.images.length > 1) {
        pleinEcran.imageActuelle = (pleinEcran.imageActuelle + 1) % pleinEcran.images.length;
        image.src = pleinEcran.images[pleinEcran.imageActuelle];
    }

    pleinEcran.carteOrigine = carte;
    dialogue.showModal();
    document.getElementById('plein-ecran-fermer').focus();
}

// =====================================================================
// 12. Vérification des images avant l'envoi (administration)
// Aperçu et verdict pour chaque image choisie, avec les MÊMES règles que le
// serveur (lues dans les attributs data-* du champ). C'est seulement une aide :
// le serveur revérifie tout (includes/images_fond.php).
// =====================================================================

function initialiserApercuImages() {
    document.querySelectorAll('.champ-image').forEach(function (champ) {
        const apercu = champ.parentElement.querySelector('.apercu-images');
        let blocage = '';   // raison d'empêcher l'envoi ('' = envoi autorisé)

        champ.addEventListener('change', function () {
            blocage = '';
            verifierImagesChoisies(champ, apercu).then(function (raison) {
                blocage = raison;
            });
        });

        champ.form.addEventListener('submit', function (evenement) {
            if (blocage) {
                evenement.preventDefault();
                notifier(blocage, 'erreur');
            }
        });
    });
}

/**
 * Taille lisible (« 2,4 Mo »), comme formaterTaille() en PHP.
 */
function formaterTaille(octets) {
    if (octets >= 1024 * 1024) {
        const nombre = (octets / (1024 * 1024)).toFixed(1).replace('.', texte('separateur_decimal'));
        return texte('taille_mo', { nombre: nombre });
    }
    return texte('taille_ko', { nombre: Math.max(1, Math.round(octets / 1024)) });
}

/**
 * Proportion lisible : 1.5 → « 1,5 », 2 → « 2 », comme formaterRatio() en PHP.
 */
function formaterRatio(ratio) {
    return String(parseFloat(ratio.toFixed(2))).replace('.', texte('separateur_decimal'));
}

/**
 * Vérifie toutes les images choisies et affiche un aperçu pour chacune.
 * Retourne (par une promesse) la raison d'empêcher l'envoi, ou '' si l'envoi est possible.
 * L'envoi est empêché seulement quand le serveur refuserait tout le formulaire :
 * trop d'images, envoi trop lourd, ou image refusée dans le formulaire d'ajout de citation.
 */
function verifierImagesChoisies(champ, apercu) {
    const regles = {
        tailleMax: Number(champ.dataset.tailleMax),
        envoiMax: Number(champ.dataset.envoiMax),
        largeurMin: Number(champ.dataset.largeurMin),
        hauteurMin: Number(champ.dataset.hauteurMin),
        largeurMax: Number(champ.dataset.largeurMax),
        ratioMin: Number(champ.dataset.ratioMin),
        ratioMax: Number(champ.dataset.ratioMax),
        nombreMax: Number(champ.dataset.nombreMax),
        extensions: (champ.dataset.extensions || '').split(','),
    };
    const fichiers = Array.from(champ.files);
    apercu.replaceChildren();
    apercu.hidden = fichiers.length === 0;
    if (fichiers.length === 0) {
        return Promise.resolve('');
    }

    // Règles qui concernent tout l'envoi
    if (champ.multiple && fichiers.length > regles.nombreMax) {
        const message = texte('images_trop_nombreuses', { max: regles.nombreMax });
        ajouterLigneApercu(apercu, 'apercu-bilan', message);
        return Promise.resolve(message);
    }
    const poidsTotal = fichiers.reduce(function (total, fichier) {
        return total + fichier.size;
    }, 0);
    if (regles.envoiMax > 0 && poidsTotal > regles.envoiMax) {
        const message = texte('erreur_envoi_trop_lourd');
        ajouterLigneApercu(apercu, 'apercu-bilan', message);
        return Promise.resolve(message);
    }

    // Une ligne par image (nom, miniature, verdict)
    const verifications = fichiers.map(function (fichier) {
        const ligne = document.createElement('li');
        ligne.className = 'apercu-image';
        const miniature = document.createElement('canvas');
        miniature.width = 192;
        miniature.height = 108;
        const textes = document.createElement('div');
        const nom = document.createElement('p');
        nom.className = 'apercu-nom';
        nom.textContent = fichier.name;
        const verdict = document.createElement('p');
        verdict.className = 'apercu-verdict';
        textes.append(nom, verdict);
        ligne.append(miniature, textes);
        apercu.appendChild(ligne);

        return verifierUneImage(fichier, regles, miniature).then(function (resultat) {
            verdict.textContent = resultat.message;
            ligne.classList.toggle('refusee', !resultat.ok);
            return resultat;
        });
    });

    return Promise.all(verifications).then(function (resultats) {
        const refusees = resultats.filter(function (resultat) {
            return !resultat.ok;
        });
        if (fichiers.length > 1) {
            ajouterLigneApercu(apercu, 'apercu-bilan', texte('images_bilan_avant_envoi', {
                acceptees: resultats.length - refusees.length,
                refusees: refusees.length,
            }));
        }
        // Formulaire d'ajout de citation (une seule image) : une image refusée bloquerait tout
        if (!champ.multiple && refusees.length > 0) {
            return texte('image_refusee', { fichier: fichiers[0].name, raison: refusees[0].message });
        }
        return '';
    });
}

function ajouterLigneApercu(apercu, classe, message) {
    const ligne = document.createElement('li');
    ligne.className = classe;
    ligne.textContent = message;
    apercu.appendChild(ligne);
}

/**
 * Vérifie une image dans le même ordre que le serveur.
 * Retourne (promesse) { ok, message } et dessine la miniature telle qu'elle
 * sera cadrée en plein écran (16:9).
 */
function verifierUneImage(fichier, regles, miniature) {
    function refus(cle, valeurs) {
        return { ok: false, message: texte(cle, valeurs) };
    }

    if (fichier.size > regles.tailleMax) {
        return Promise.resolve(refus('image_trop_lourde', {
            taille: formaterTaille(fichier.size),
            max: formaterTaille(regles.tailleMax),
        }));
    }
    const morceaux = fichier.name.split('.');
    const extension = morceaux.length > 1 ? morceaux.pop().toLowerCase() : '';
    if (regles.extensions.indexOf(extension) === -1) {
        return Promise.resolve(refus('image_extension_refusee', { extension: extension || '—' }));
    }
    if (!window.createImageBitmap) {
        return Promise.resolve({ ok: true, message: formaterTaille(fichier.size) });
    }

    // createImageBitmap lit l'image sans l'insérer dans la page
    // (aucune adresse « blob: » : la règle de sécurité CSP reste stricte)
    return createImageBitmap(fichier).then(function (image) {
        const largeur = image.width;
        const hauteur = image.height;
        dessinerMiniature(miniature, image);
        image.close();

        const dimensions = { largeur: largeur, hauteur: hauteur };
        const ratio = largeur / hauteur;
        if (largeur <= hauteur) {
            return refus('image_verticale', dimensions);
        }
        if (largeur < regles.largeurMin || hauteur < regles.hauteurMin) {
            return refus('image_trop_petite', Object.assign({
                min_largeur: regles.largeurMin,
                min_hauteur: regles.hauteurMin,
            }, dimensions));
        }
        if (largeur > regles.largeurMax) {
            return refus('image_trop_grande', Object.assign({ max_largeur: regles.largeurMax }, dimensions));
        }
        if (ratio < regles.ratioMin - 0.005 || ratio > regles.ratioMax + 0.005) {
            return refus('image_mauvais_ratio', {
                ratio: formaterRatio(ratio),
                ratio_min: formaterRatio(regles.ratioMin),
                ratio_max: formaterRatio(regles.ratioMax),
            });
        }
        return {
            ok: true,
            message: texte('image_conforme', { largeur: largeur, hauteur: hauteur, taille: formaterTaille(fichier.size) }),
        };
    }, function () {
        return refus('image_illisible');
    });
}

/**
 * Dessine la partie centrale de l'image au format 16:9, comme « object-fit: cover ».
 */
function dessinerMiniature(miniature, image) {
    const contexte = miniature.getContext('2d');
    const ratioCible = miniature.width / miniature.height;
    let sx = 0;
    let sy = 0;
    let sl = image.width;
    let sh = image.height;
    if (image.width / image.height > ratioCible) {
        sl = image.height * ratioCible;
        sx = (image.width - sl) / 2;
    } else {
        sh = image.width / ratioCible;
        sy = (image.height - sh) / 2;
    }
    contexte.drawImage(image, sx, sy, sl, sh, 0, 0, miniature.width, miniature.height);
}
