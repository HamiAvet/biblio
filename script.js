/* =====================================================================
   Bibliothèque CP – effets JavaScript
   Le site fonctionne sans ce fichier : il ajoute seulement des effets.
   Aucun appel au serveur ici : tout est lu dans la page et dans l'adresse.
   ===================================================================== */

// Réglages
const RETOUR_AUTO = 10;   // secondes avant le retour à l'accueil après une confirmation (0 = jamais)
const DELAI_CLIC = 250;   // millisecondes d'animation avant d'ouvrir la page suivante

// L'utilisateur a-t-il demandé à réduire les animations (réglage du système) ?
const sansAnimation = window.matchMedia('(prefers-reduced-motion: reduce)').matches; // Respecte la préférence de réduction des animations.

// Signale à la feuille de style que JavaScript est actif (les effets CSS en dépendent)
document.documentElement.classList.add('js'); // Active les styles réservés aux pages avec JavaScript.

/* ---------------------------------------------------------------------
   1. Lire l'adresse : ?id=1&el=4&li=10
   --------------------------------------------------------------------- */
const params = new URLSearchParams(window.location.search); // Lit les paramètres situés après le point d’interrogation.
const id = parseInt(params.get('id'), 10) || 0;   // même logique que (int) en PHP
const el = parseInt(params.get('el'), 10) || 0; // Identifie l’élève choisi, ou zéro avant sélection.
const li = parseInt(params.get('li'), 10) || 0; // Identifie le livre choisi, ou zéro avant sélection.

// Sommes-nous dans l'espace de la maîtresse ? (classe posée par maitresse/index.php)
const espaceMaitresse = document.body.classList.contains('maitresse'); // Distingue les pages de gestion du parcours élève.

// Couleur du parcours élève : bleu pour emprunter, rouge pour rendre
if (!espaceMaitresse && id === 1) document.body.classList.add('mode-emprunter'); // Applique le thème bleu des emprunts.
if (!espaceMaitresse && id === 2) document.body.classList.add('mode-rendre'); // Applique le thème rouge des retours.

/* ---------------------------------------------------------------------
   2. Fil d'étapes : Élève → Livre → C'est fait
   --------------------------------------------------------------------- */
function afficherEtapes() { // Construit le fil de progression de l’élève.
  const nav = document.getElementById('etapes'); // Localise la zone qui recevra les étapes.
  if (!nav || espaceMaitresse || (id !== 1 && id !== 2)) return; // Ignore les pages sans parcours d’emprunt ou de retour.

  // La dernière étape n'est affichée comme active qu'après confirmation.
  const confirmation = document.querySelector('.confirmation'); // Cherche la confirmation produite par PHP.
  const etapeEnCours = el === 0 ? 1 : (li === 0 || !confirmation ? 2 : 3); // N’atteint l’étape 3 que si le traitement a réussi.
  const etapes = [ // Décrit les trois étapes dans l’ordre du parcours.
    { icone: 'etape-eleve.png', texte: "L'élève" }, // Associe la première étape au choix de l’élève.
    { icone: id === 1 ? 'etape-emprunter.png' : 'etape-rendre.png', texte: 'Le livre' }, // Adapte le pictogramme du livre à l’action choisie.
    { icone: 'etape-validation.png', texte: "C'est fait !" }, // Identifie la dernière étape par une coche.
  ]; // Termine la description du parcours.

  const liste = document.createElement('ol'); // Prépare une liste numérotée pour les étapes.
  const adresses = { 1: `?id=${id}`, 2: `?id=${id}&el=${el}` }; // Conserve le parcours et, pour la deuxième étape, l’élève.

  etapes.forEach((etape, i) => { // Construit chaque étape séparément.
    const numero = i + 1; // Convertit l’indice en numéro à partir de 1.
    const item = document.createElement('li'); // Crée une entrée dans la liste.
    if (numero < etapeEnCours) item.className = 'faite'; // Marque les étapes déjà franchies.
    if (numero === etapeEnCours) { // Repère l’étape affichée à l’écran.
      item.className = 'actuelle'; // Applique son style actif.
      item.setAttribute('aria-current', 'step'); // Signale l’étape actuelle aux lecteurs d’écran.
    } // Termine le marquage de l’étape active.

    const contenu = /* Prépare le contenu HTML d’une étape. */ `
      <span class="cadre-icone">
        <img class="icone" src="images/${etape.icone /* Utilise le fichier de l’icône de cette étape. */}" alt="">
      </span>
      <span class="texte">${etape.texte /* Insère le libellé de l’étape. */}</span>
      <span class="indicateur" aria-hidden="true"></span>`; // Réunit le pictogramme, le libellé et l’indicateur de progression.

    // Les étapes déjà faites restent cliquables.
    if (numero < etapeEnCours && adresses[numero]) { // Autorise le retour uniquement vers une étape passée.
      item.innerHTML = `<a class="etape-contenu" href="${adresses[numero]}" title="Revenir à cette étape">${contenu}</a>`; // Transforme son contenu en lien de retour.
    } else { // Traite les étapes sans lien.
      item.innerHTML = `<div class="etape-contenu">${contenu}</div>`; // Affiche le même contenu sans permettre de clic.
    } // Termine le choix du type d’élément.
    liste.appendChild(item); // Ajoute l’étape à la liste.
  }); // Termine la construction des étapes.
  nav.replaceChildren(liste); // Remplace le fil précédent en une seule opération.
} // Termine le rendu du parcours.

/* ---------------------------------------------------------------------
   3. Apparition des cases en cascade
   --------------------------------------------------------------------- */
function numeroterCases() { // Prépare le décalage des animations de la grille.
  document.querySelectorAll('.grille .case, .grille-eleves .carte-eleve').forEach((laCase, i) => { // Parcourt les cases dans l’ordre d’affichage.
    laCase.style.setProperty('--i', i);   // utilisé par le délai d'animation en CSS
  }); // Termine la numérotation des cases.
} // Termine la préparation des animations.

/* ---------------------------------------------------------------------
   4. Clic sur une case : la case choisie grossit, les autres s'effacent,
      puis la page suivante s'ouvre. Empêche aussi le double clic.
   --------------------------------------------------------------------- */
let pageEnCours = false; // Mémorise si une navigation est déjà en cours.

function gererClics() { // Coordonne les clics, les confirmations et la navigation.
  document.querySelectorAll('.grille .case a, .grille-eleves .carte-eleve, .accueil-choix a').forEach((lien) => { // Cible les cartes des grilles et les deux choix de l’accueil.
    lien.addEventListener('click', (evenement) => { // Intercepte l’activation de chaque lien.
      // Ctrl + clic, clic molette... : on laisse le navigateur faire
      if (evenement.ctrlKey || evenement.metaKey || evenement.shiftKey || evenement.button !== 0) return; // Préserve les raccourcis du navigateur et les clics secondaires.

      evenement.preventDefault(); // Retarde la navigation pour laisser jouer l’animation.
      if (pageEnCours) return;           // deuxième clic ignoré

      // Grille de suppression (maîtresse) : on demande confirmation avant d'ouvrir le lien
      const question = lien.closest('[data-confirmer]')?.dataset.confirmer; // Lit la demande de confirmation du conteneur le plus proche.
      if (question && !confirm(`${lien.textContent.trim()}\n\n${question}`)) return; // Annule le déplacement si la personne refuse.

      pageEnCours = true; // Bloque les activations suivantes durant la transition.

      const laCase = lien.closest('.case, .bouton-livre, .carte-eleve'); // Retrouve la carte qui contient le lien.
      laCase.classList.add('choisie'); // Met en évidence la carte choisie.
      lien.closest('.grille, .accueil-choix').classList.add('choix-fait'); // Déclenche l’effacement des autres choix.

      setTimeout(() => { window.location.href = lien.href; }, sansAnimation ? 0 : DELAI_CLIC); // Ouvre le lien après la transition, ou immédiatement si elle est désactivée.
    }); // Termine le traitement du clic.
  }); // Termine le branchement des liens.
} // Termine la gestion des clics.

/* ---------------------------------------------------------------------
   5. Navigation au clavier dans la grille avec les flèches
   --------------------------------------------------------------------- */
function gererClavier() { // Permet de parcourir la grille avec les flèches.
  const grille = document.querySelector('.grille'); // Repère la grille active.
  if (!grille) return; // Quitte la fonction si la grille est absente.
  const colonnes = parseInt(getComputedStyle(grille).getPropertyValue('--colonnes'), 10) || 7; // Lit le nombre de colonnes défini en CSS, avec sept par défaut.
  const liens = [...grille.querySelectorAll('.case a')]; // Conserve les liens dans leur ordre visuel.

  grille.addEventListener('keydown', (evenement) => { // Écoute les touches lorsque la grille a le focus.
    const position = liens.indexOf(document.activeElement); // Cherche la case qui détient le focus.
    if (position === -1) return; // Ignore une touche reçue hors des liens de la grille.
    const deplacements = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: colonnes, ArrowUp: -colonnes }; // Déplace le focus d’une case ou d’une rangée entière.
    const pas = deplacements[evenement.key]; // Lit le décalage associé à la touche.
    if (pas === undefined) return; // Laisse les autres touches au navigateur.
    evenement.preventDefault(); // Évite le défilement de la page avec les flèches.
    const cible = liens[position + pas]; // Cherche la destination du déplacement.
    if (cible) cible.focus(); // Déplace le focus si la destination existe.
  }); // Termine le traitement du clavier.
} // Termine la navigation dans la grille.

/* ---------------------------------------------------------------------
   6. Page de confirmation : fête (emprunt) ou coche (retour),
      puis retour automatique à l'accueil
   --------------------------------------------------------------------- */
function feterEmprunt(conteneur) { // Anime la réussite d’un emprunt.
  if (sansAnimation) return; // Respecte la préférence de réduction des animations.
  const couleurs = ['#1f63c9', '#f77f00', '#ffc300', '#2a9d8f', '#b5174b', '#7b61c4']; // Définit la palette des confettis.
  const pluie = document.createElement('div'); // Crée le conteneur de l’animation.
  pluie.className = 'confettis'; // Active les styles de la pluie de confettis.
  pluie.setAttribute('aria-hidden', 'true'); // Masque cette décoration aux lecteurs d’écran.
  for (let i = 0; i < 60; i++) { // Prépare soixante confettis.
    const morceau = document.createElement('span'); // Crée un confetti indépendant.
    morceau.style.left = Math.random() * 100 + '%'; // Choisit une position horizontale aléatoire.
    morceau.style.background = couleurs[i % couleurs.length]; // Réutilise les couleurs de la palette à tour de rôle.
    morceau.style.animationDelay = Math.random() * 0.8 + 's'; // Décale le début de chaque chute.
    morceau.style.animationDuration = 2 + Math.random() * 1.5 + 's'; // Varie la durée de chute à partir de deux secondes.
    morceau.style.setProperty('--rotation', Math.random() * 720 - 360 + 'deg'); // Fournit au CSS un angle de rotation aléatoire.
    pluie.appendChild(morceau); // Ajoute le confetti au groupe.
  } // Termine la génération des confettis.
  conteneur.appendChild(pluie); // Affiche le groupe dans le conteneur demandé.
  setTimeout(() => pluie.remove(), 4500);   // on nettoie la page après la fête
} // Termine la célébration de l’emprunt.

function cocherRetour(conteneur) { // Ajoute un repère visuel après un retour.
  const coche = document.createElement('div'); // Crée le support de la coche.
  coche.className = 'coche'; // Applique le style de validation.
  coche.setAttribute('aria-hidden', 'true'); // Évite la lecture du symbole décoratif.
  coche.textContent = '✓'; // Inscrit le symbole de validation.
  conteneur.prepend(coche); // Place la coche avant le message.
} // Termine la validation visuelle.

function retourAutomatique(conteneur) { // Prépare le retour automatique à l’accueil.
  if (!RETOUR_AUTO) return; // Désactive le compte à rebours si le délai est nul.
  const barre = document.createElement('div'); // Crée la barre de progression.
  barre.className = 'compte-a-rebours'; // Associe la barre à son animation.
  barre.style.setProperty('--duree', RETOUR_AUTO + 's'); // Synchronise la durée CSS et le délai JavaScript.
  barre.title = "Retour automatique à l'accueil"; // Explique le rôle de la barre au survol.
  conteneur.appendChild(barre); // Insère la barre dans la confirmation.

  const minuteur = setTimeout(() => { window.location.href = '?'; }, RETOUR_AUTO * 1000); // Efface les paramètres du parcours après le délai converti en millisecondes.
  // Un clic sur la barre arrête le retour automatique (utile pour la maîtresse)
  barre.addEventListener('click', () => { // Permet d’interrompre le retour par un clic.
    clearTimeout(minuteur); // Annule la navigation programmée.
    barre.classList.add('arretee'); // Fige l’animation de la barre.
    barre.title = 'Retour automatique arrêté'; // Actualise son infobulle.
  }); // Termine le traitement du clic d’arrêt.
} // Termine la programmation du retour.

function gererConfirmation() { // Adapte la confirmation à l’opération réalisée.
  const confirmation = document.querySelector('.confirmation'); // Repère le message de réussite.
  if (!confirmation) return; // Ne lance aucune animation en l’absence de confirmation.
  if (confirmation.classList.contains('emprunt')) feterEmprunt(document.body); // Lance les confettis après un emprunt.
  if (confirmation.classList.contains('retour')) cocherRetour(confirmation); // Affiche la coche après un retour.
  retourAutomatique(confirmation); // Démarre le compte à rebours sur la confirmation.
} // Termine la gestion du message de réussite.

/* ---------------------------------------------------------------------
   6 bis. Touche Échap : revenir à l'étape d'avant (même lien que le bouton ◀)
   --------------------------------------------------------------------- */
function gererEchap() { // Associe Échap au retour en arrière.
  const precedent = document.querySelector('#bandeau .precedent'); // Récupère le lien précédent du bandeau.
  if (!precedent) return; // Ignore les pages sans lien précédent.
  document.addEventListener('keydown', (evenement) => { // Écoute les touches sur toute la page.
    // Échap dans un champ (recherche, formulaire) : on laisse le champ gérer la touche
    if (evenement.target.closest('input, select, textarea')) return; // Préserve le comportement des champs de saisie.
    if (evenement.key === 'Escape') window.location.href = precedent.href; // Suit exactement la même adresse que le bouton précédent.
  }); // Termine le traitement d’Échap.
} // Termine la configuration du raccourci.

/* ---------------------------------------------------------------------
   7. Espace maîtresse : tableaux avec recherche et tri
   --------------------------------------------------------------------- */
function normaliser(texte) { // Prépare les textes recherchés pour la comparaison.
  return texte.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); // Supprime espaces extérieurs, majuscules et accents combinés.
} // Termine la normalisation.

function gererTableauDeBord() { // Configure l’aperçu des emprunts.
  const bureau = document.querySelector('.apercu-emprunts')?.closest('.bureau'); // Retrouve le tableau de bord depuis son aperçu.
  if (!bureau) return; // Ignore les autres pages.

  const champ = bureau.querySelector('.outils-emprunts input'); // Identifie la saisie de recherche.
  const filtres = bureau.querySelectorAll('[data-filtre]'); // Récupère les boutons Tous et En retard.
  const aucun = bureau.querySelector('.aucun-emprunt'); // Repère le message de liste vide.
  const emprunts = [...bureau.querySelectorAll('.apercu-emprunts tbody tr')].map(ligne => ({ // Prépare les données nécessaires pour chaque prêt.
    ligne, // Conserve la ligne à afficher ou masquer.
    texte: normaliser(ligne.cells[0].textContent + ' ' + ligne.cells[1].textContent), // Réunit le nom et le titre pour une recherche unique.
    retard: !!ligne.querySelector('.en-retard') // Détecte le retard signalé par PHP.
  })); // Termine la préparation des prêts.
  let filtre = 'tous'; // Inclut tous les statuts à l’ouverture.
  const limite = Number(bureau.querySelector('.apercu-emprunts').dataset.limite); // Récupère la limite de cinq lignes définie côté serveur.

  function filtrer() { // Applique le filtre avant de limiter les résultats.
    const recherche = normaliser(champ.value.trim()); // Normalise la saisie actuelle.
    let visibles = 0; // Recommence le décompte à zéro.
    for (const { ligne, texte, retard } of emprunts) { // Examine chaque prêt dans l’ordre des échéances.
      const correspond = texte.includes(recherche) && (filtre === 'tous' || retard); // Combine le texte recherché et le statut choisi.
      ligne.hidden = !correspond || visibles >= limite; // Masque les autres prêts et ceux qui dépassent la limite.
      if (!ligne.hidden) visibles++; // Compte uniquement les lignes affichées.
    } // Termine le parcours des prêts.
    aucun.hidden = visibles > 0; // Cache le message dès qu’un prêt apparaît.
  } // Termine la mise à jour de l’aperçu.

  function choisirFiltre(valeur) { // Applique le bouton de filtre sélectionné.
    filtre = valeur; // Mémorise le statut demandé.
    filtres.forEach(bouton => bouton.setAttribute('aria-pressed', String(bouton.dataset.filtre === filtre))); // Signale le bouton actif aux technologies d’assistance.
    filtrer(); // Recalcule les lignes avec ce statut.
  } // Termine la sélection du filtre.

  champ.addEventListener('input', filtrer); // Réagit dès la première modification de la recherche.
  filtres.forEach(bouton => bouton.addEventListener('click', () => choisirFiltre(bouton.dataset.filtre))); // Associe chaque bouton à la valeur de son filtre.
  filtrer(); // Affiche les premiers prêts au chargement.

} // Termine la préparation du tableau de bord.

function gererHistoriqueEleve() { // Gère les filtres propres à un élève.
  const zone = document.querySelector('.historique-eleve'); // Repère son historique individuel.
  if (!zone) return; // Quitte la fonction si la vue concernée est absente.
  const periode = zone.querySelector('.periode'); // Récupère le sélecteur de mois.
  const filtres = zone.querySelectorAll('button[data-statut]'); // Recense les boutons de statut.
  const lignes = zone.querySelectorAll('tbody tr'); // Conserve toutes les lignes, même masquées.
  let statut = ''; // Accepte tous les statuts par défaut.

  function actualiser() { // Recalcule les compteurs et les lignes visibles.
    const totaux = { '': 0, cours: 0, retard: 0, rendu: 0 }; // Remet à zéro le total et les trois sous-totaux.
    for (const ligne of lignes) { // Parcourt tous les emprunts de cet élève.
      const dansPeriode = !periode.value || ligne.dataset.mois === periode.value; // Accepte tous les mois ou uniquement le mois sélectionné.
      if (dansPeriode) { // Réserve les compteurs à la période affichée.
        totaux['']++; // Augmente le compteur Tous.
        totaux[ligne.dataset.statut]++; // Ajoute le prêt au compteur correspondant à son statut.
      } // Termine le comptage pour ce prêt.
      ligne.hidden = !dansPeriode || (statut !== '' && statut !== ligne.dataset.statut); // Cache les lignes hors période ou hors statut.
    } // Termine le filtrage des lignes.
    for (const bouton of filtres) { // Met à jour chaque bouton.
      bouton.setAttribute('aria-pressed', String(bouton.dataset.statut === statut)); // Indique si son filtre est sélectionné.
      bouton.querySelector('span').textContent = totaux[bouton.dataset.statut]; // Inscrit le total de la période dans le bouton.
    } // Termine la mise à jour des compteurs.
    zone.querySelector('.aucun-emprunt').hidden = totaux[statut] > 0; // Affiche le message uniquement si le filtre ne donne rien.
  } // Termine le calcul des résultats.

  periode.addEventListener('change', actualiser); // Actualise la liste quand le mois change.
  filtres.forEach(bouton => bouton.addEventListener('click', () => { // Écoute les clics sur chaque filtre.
    statut = bouton.dataset.statut; // Lit le statut enregistré sur le bouton.
    actualiser(); // Recalcule la liste pour ce statut.
  })); // Termine le branchement des filtres.
  actualiser(); // Initialise les compteurs dès l’ouverture.
} // Termine la gestion de l’historique individuel.

function gererListesBibliotheque() { // Partage le tri et la pagination entre les listes.
  const zone = document.querySelector('.plage-prets')?.closest('.historique'); // Repère le panneau qui contient le compteur de pagination.
  if (!zone) return; // Quitte la fonction si la vue concernée est absente.
  const champ = zone.querySelector('input'); // Récupère le champ de recherche.
  const periode = zone.querySelector('.periode'); // Récupère le sélecteur de mois.
  const taille = zone.querySelector('.taille-page'); // Repère le choix du nombre de lignes, s’il existe.
  const compteur = zone.querySelector('[role="status"]'); // Repère la zone annonçant les résultats.
  const catalogue = zone.classList.contains('catalogue'); // Distingue la grille de livres des tableaux.
  const compterLivres = catalogue || zone.classList.contains('prets-classe'); // Détermine si la plage doit préciser le nombre de livres.
  const filtres = zone.querySelectorAll('button[data-statut]'); // Recense les boutons de statut.
  const entetes = zone.querySelectorAll('th button'); // Sélectionne les colonnes dont le titre est cliquable.
  const corps = zone.querySelector(catalogue ? '.grille-catalogue' : 'tbody'); // Choisit le conteneur des cartes ou des lignes.
  const navigation = zone.querySelector('nav'); // Localise les commandes de pagination.
  const ordre = new Intl.Collator('fr', { sensitivity: 'base', numeric: true }); // Compare les textes en français et les nombres par valeur.
  const elements = [...corps.children].map(element => { // Conserve les éléments initiaux pour pouvoir les réafficher.
    const valeurs = catalogue // Adapte la lecture des données au format de la liste.
      ? [element.querySelector('h2').textContent, element.querySelector('.lecteur')?.textContent ?? ''] // Extrait le titre et le nom éventuel du lecteur.
      : [...element.cells].map(cellule => cellule.dataset.date ?? cellule.textContent.trim()); // Privilégie la date ISO pour conserver le tri chronologique.
    return { element, valeurs, texte: normaliser(valeurs[0] + ' ' + valeurs[1]) }; // Mémorise les données de tri et le texte de recherche.
  }); // Termine la préparation des éléments.
  let statut = ''; // Accepte tous les statuts par défaut.
  let colonne = -1; // Conserve le classement initial jusqu’au premier tri.
  let sens = 1; // Prépare un premier tri croissant.

  function afficher(page = 1) { // Affiche la page demandée ou la première par défaut.
    const recherche = normaliser(champ.value); // Uniformise la saisie avant comparaison.
    const resultats = elements.filter(({ element, valeurs, texte }) => // Sélectionne les lignes qui satisfont tous les critères.
      (!statut || element.dataset.statut === statut) && // Vérifie le statut si un filtre est actif.
      (!periode || valeurs[2].startsWith(periode.value)) && texte.includes(recherche) // Vérifie le mois éventuel et le texte recherché.
    ); // Termine la sélection des résultats.
    if (colonne >= 0) { // Trie seulement si une colonne a été choisie.
      resultats.sort((a, b) => sens * ordre.compare(a.valeurs[colonne], b.valeurs[colonne])); // Applique le comparateur français dans le sens demandé.
    } // Termine le tri.

    const total = resultats.length; // Compte les correspondances avant pagination.
    const limite = taille ? Number(taille.value) : 6; // Utilise la taille choisie ou six éléments.
    const debut = (page - 1) * limite; // Calcule l’indice du premier résultat.
    const fin = Math.min(debut + limite, total); // Borne la fin de la tranche au dernier résultat disponible.
    corps.replaceChildren(...resultats.slice(debut, fin).map(item => item.element)); // Remplace le contenu par la seule page demandée.
    if (compteur) compteur.textContent = total + (total === 1 ? ' résultat' : ' résultats'); // Accorde le libellé du compteur de résultats.
    zone.querySelector('.aucun-emprunt').hidden = total !== 0; // N’affiche le message que pour une liste vide.
    const plage = total ? `${debut + 1} à ${fin} sur ${total}` : '0'; // Convertit les indices en numéros lisibles.
    zone.querySelector('.plage-prets').textContent = compterLivres // Adapte le résumé au type de liste.
      ? plage + (total > 1 ? ' livres' : ' livre') // Précise l’unité et accorde le mot livre.
      : (total ? plage : ''); // Omet la plage si aucun emprunt ne correspond.

    const pages = Math.ceil(total / limite); // Arrondit au supérieur pour inclure la page incomplète.
    const focus = navigation.contains(document.activeElement); // Vérifie si le clavier était dans la pagination.
    navigation.replaceChildren(); // Retire les anciens numéros de page.
    if (pages <= 1) return; // Évite une navigation inutile avec une seule page.
    function boutonPage(texte, cible, nom) { // Fabrique une commande de pagination accessible.
      const bouton = document.createElement('button'); // Crée le bouton de destination.
      bouton.type = 'button'; // Empêche la soumission accidentelle d’un formulaire.
      bouton.textContent = texte; // Affiche son numéro ou sa flèche.
      bouton.setAttribute('aria-label', nom); // Donne un libellé explicite aux lecteurs d’écran.
      bouton.disabled = cible < 1 || cible > pages; // Désactive les flèches qui sortent des limites.
      if (cible === page) bouton.setAttribute('aria-current', 'page'); // Identifie la page actuellement affichée.
      bouton.addEventListener('click', () => afficher(cible)); // Relie le clic à la page demandée.
      navigation.append(bouton); // Insère la commande dans la navigation.
    } // Termine la création du bouton.
    boutonPage('‹', page - 1, 'Page précédente'); // Ajoute la flèche vers la page précédente.
    const premier = Math.max(1, Math.min(page - 1, pages - 2)); // Centre les numéros voisins autour de la page actuelle.
    for (let n = 1; n <= pages; n++) { // Examine les numéros de page possibles.
      if (pages > 5 && n !== 1 && n !== pages && (n < premier || n > premier + 2)) { // Masque les pages éloignées en gardant les deux extrémités.
        if (n === premier - 1 || n === premier + 3) navigation.append('…'); // Marque chaque groupe omis par des points de suspension.
        continue; // Passe au numéro suivant sans créer de bouton.
      } // Termine le traitement des pages omises.
      boutonPage(n, n, 'Page ' + n); // Ajoute un bouton pour le numéro retenu.
    } // Termine le parcours des pages.
    boutonPage('›', page + 1, 'Page suivante'); // Ajoute la flèche vers la page suivante.
    if (focus) navigation.querySelector('[aria-current]').focus({ preventScroll: true }); // Rétablit le focus sans déplacer la vue.
  } // Termine le rendu de la page.

  champ.addEventListener('input', () => afficher()); // Relance la recherche à la première page.
  periode?.addEventListener('change', () => afficher()); // Repart au début après un changement de mois.
  taille?.addEventListener('change', () => afficher()); // Recalcule les pages après un changement de taille.
  filtres.forEach(bouton => bouton.addEventListener('click', () => { // Écoute les clics sur chaque filtre.
    statut = bouton.dataset.statut; // Lit le statut enregistré sur le bouton.
    filtres.forEach(filtre => filtre.setAttribute('aria-pressed', String(filtre === bouton))); // Signale la sélection sur le seul bouton actif.
    afficher(); // Affiche les premiers résultats du filtre.
  })); // Termine le branchement des filtres.
  entetes.forEach((bouton, index) => bouton.addEventListener('click', () => { // Rend chaque en-tête triable au clic.
    sens = colonne === index ? -sens : 1; // Inverse le tri ou commence par ordre croissant.
    colonne = index; // Mémorise la colonne choisie.
    entetes.forEach(b => b.closest('th').removeAttribute('aria-sort')); // Efface les indications du tri précédent.
    bouton.closest('th').setAttribute('aria-sort', sens === 1 ? 'ascending' : 'descending'); // Annonce le sens de tri sur la colonne active.
    afficher(); // Affiche la première page triée.
  })); // Termine la configuration des en-têtes.
  afficher(); // Lance le premier affichage.
} // Termine la configuration des listes.

/* ---------------------------------------------------------------------
   8. Espace maîtresse : formulaires d'ajout
   --------------------------------------------------------------------- */
function gererFiches() { // Gère la recherche et les images des fiches.
  const liste = document.querySelector('.choix-fiche'); // Repère la liste de sélection.
  if (liste) { // Active la recherche uniquement sur les listes.
    const champ = liste.querySelector('input[type="search"]'); // Retrouve le champ de filtrage.
    const cartes = [...liste.querySelectorAll('.cartes-fiches a')]; // Rassemble les cartes des élèves ou des livres.
    function rechercher() { // Filtre les cartes et compte les résultats.
      const terme = normaliser(champ.value); // Prépare la saisie sans distinction de casse ou d’accent.
      let total = 0; // Réinitialise le nombre de correspondances.
      cartes.forEach(carte => { // Examine chaque carte.
        carte.hidden = !normaliser(carte.querySelector('span').textContent.replace(/\s+/g, ' ')).includes(terme); // Cherche dans son libellé après avoir réduit les espaces.
        if (!carte.hidden) total++; // Compte les cartes encore visibles.
      }); // Termine le filtrage des cartes.
      const unite = liste.dataset.unite || 'élève'; // Lit l’unité de comptage, élève par défaut.
      liste.querySelector('[role="status"]').textContent = total + ' ' + unite + (total > 1 ? 's' : ''); // Actualise le nombre de livres ou d’élèves.
      liste.querySelector('.aucun-emprunt').hidden = total !== 0; // Signale une recherche sans résultat.
    } // Termine la recherche de fiches.
    champ.addEventListener('input', rechercher); // Relance le filtre à chaque saisie.
    rechercher(); // Applique le filtre dès le chargement.
  } // Termine la préparation de la liste.

  const photo = document.querySelector('.formulaire-fiche input[name="photo"]'); // Repère le champ d’import de la fiche.
  if (!photo) return; // Ignore les pages sans import d’image.
  const portrait = document.getElementById('portrait'); // Identifie l’image de prévisualisation.
  const source = portrait.getAttribute('src'); // Conserve l’adresse initiale pour pouvoir la restaurer.
  const retrait = photo.form.elements.retirerPhoto; // Repère la case de retrait de l’image.
  let url; // Réserve l’adresse temporaire du fichier local.
  photo.addEventListener('change', () => { // Réagit au choix d’un nouveau fichier.
    if (url) URL.revokeObjectURL(url); // Libère la mémoire de l’aperçu précédent.
    const fichier = photo.files[0]; // Récupère le premier fichier choisi.
    photo.setCustomValidity(fichier && fichier.size > 2 * 1024 * 1024 ? 'Choisissez une image de 2 Mo maximum.' : ''); // Signale une image dépassant deux mégaoctets.
    retrait.checked = false; // Annule la demande de suppression de l’image.
    if (!photo.reportValidity()) { // Affiche le message si le fichier est invalide.
      photo.value = ''; // Vide le champ de fichier.
      photo.setCustomValidity(''); // Réinitialise le message de validation.
      portrait.src = source; // Restaure l’image de départ.
      retrait.parentElement.hidden = source === portrait.dataset.vide; // Cache la case si aucune image n’existait.
      return; // Interrompt la création de l’aperçu.
    } // Termine le traitement d’une image refusée.
    url = fichier ? URL.createObjectURL(fichier) : null; // Crée une adresse locale sans envoyer le fichier.
    portrait.src = url || source; // Affiche la sélection ou restaure l’original.
    retrait.parentElement.hidden = !url && source === portrait.dataset.vide; // Masque le retrait quand aucune image n’est associée.
  }); // Termine le traitement du fichier choisi.
  retrait.addEventListener('change', () => { // Réagit à la case de retrait.
    if (url) URL.revokeObjectURL(url); // Libère la mémoire de l’aperçu précédent.
    photo.value = ''; // Vide le champ de fichier.
    photo.setCustomValidity(''); // Réinitialise le message de validation.
    portrait.src = retrait.checked ? portrait.dataset.vide : source; // Alterne entre l’image par défaut et la photo originale.
  }); // Termine la gestion de la case.
} // Termine la gestion des fiches.

function gererFormulaires() { // Active les interactions des formulaires présents.
  const choix = document.querySelector('#livre-consulte, #eleve-consulte'); // Repère le sélecteur d’élève ou de livre.
  choix?.addEventListener('change', () => choix.form.requestSubmit()); // Soumet le choix pour recharger la fiche correspondante.

  const connexion = document.querySelector('.connexion-maitresse'); // Cherche le formulaire de connexion.
  const erreur = connexion?.querySelector('.erreur-connexion'); // Repère une erreur renvoyée par le serveur.
  if (erreur) { // Intervient uniquement si une alerte est visible.
    connexion.addEventListener('input', () => erreur.remove(), { once: true }); // Efface l’alerte dès la première correction.
  } // Termine la gestion de l’alerte.

  const oeil = connexion?.querySelector('.voir-mdp'); // Repère le bouton de visibilité du mot de passe.
  if (oeil) { // Active la commande si elle existe.
    const motDePasse = document.getElementById('mdp'); // Retrouve le champ du mot de passe.
    oeil.hidden = false; // Rend le bouton disponible avec JavaScript.
    oeil.addEventListener('click', () => { // Alterne la visibilité à chaque clic.
      const afficher = motDePasse.type === 'password'; // Vérifie si le mot de passe est masqué.
      motDePasse.type = afficher ? 'text' : 'password'; // Change le type du champ sans perdre la saisie.
      oeil.setAttribute('aria-pressed', String(afficher)); // Synchronise l’état annoncé avec la visibilité.
    }); // Termine le traitement du clic.
  } // Termine la préparation de la commande.
} // Termine la préparation des formulaires.

/* ---------------------------------------------------------------------
   Lancement
   --------------------------------------------------------------------- */
afficherEtapes(); // Affiche la progression du parcours.
numeroterCases(); // Échelonne l’apparition des cases.
gererClics(); // Active les transitions lors des clics.
gererClavier(); // Active le déplacement par flèches.
gererConfirmation(); // Anime le résultat de l’opération.
gererEchap(); // Active le raccourci de retour.
gererTableauDeBord(); // Active les filtres de l’aperçu.
gererListesBibliotheque(); // Prépare la pagination et le tri.
gererHistoriqueEleve(); // Synchronise les filtres de l’historique individuel.
gererFormulaires(); // Active les commandes des formulaires.
gererFiches(); // Initialise les recherches et les aperçus des fiches.
