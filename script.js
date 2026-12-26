/* =====================================================================
   Bibliothèque CP – effets JavaScript
   Le site fonctionne sans ce fichier : il ajoute seulement des effets.
   Aucun appel au serveur ici : tout est lu dans la page et dans l'adresse.
   ===================================================================== */

// Réglages
const RETOUR_AUTO = 10;   // secondes avant le retour à l'accueil après une confirmation (0 = jamais)
const DELAI_CLIC = 250;   // millisecondes d'animation avant d'ouvrir la page suivante

// L'utilisateur a-t-il demandé à réduire les animations (réglage du système) ?
const sansAnimation = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Signale à la feuille de style que JavaScript est actif (les effets CSS en dépendent)
document.documentElement.classList.add('js');

/* ---------------------------------------------------------------------
   1. Lire l'adresse : ?id=1&el=4&li=10
   --------------------------------------------------------------------- */
const params = new URLSearchParams(window.location.search);
const id = parseInt(params.get('id'), 10) || 0;   // même logique que (int) en PHP
const el = parseInt(params.get('el'), 10) || 0;
const li = parseInt(params.get('li'), 10) || 0;

// Sommes-nous dans l'espace de la maîtresse ? (classe posée par maitresse/index.php)
const espaceMaitresse = document.body.classList.contains('maitresse');

// Couleur du parcours élève : bleu pour emprunter, rouge pour rendre
if (!espaceMaitresse && id === 1) document.body.classList.add('mode-emprunter');
if (!espaceMaitresse && id === 2) document.body.classList.add('mode-rendre');

/* ---------------------------------------------------------------------
   2. Fil d'étapes : Élève → Livre → C'est fait
   --------------------------------------------------------------------- */
function afficherEtapes() {
  const nav = document.getElementById('etapes');
  if (!nav || espaceMaitresse || (id !== 1 && id !== 2)) return;

  // La dernière étape n'est affichée comme active qu'après confirmation.
  const confirmation = document.querySelector('.confirmation');
  const etapeEnCours = el === 0 ? 1 : (li === 0 || !confirmation ? 2 : 3);
  const etapes = [
    { icone: 'etape-eleve.png', texte: "L'élève" },
    { icone: id === 1 ? 'etape-emprunter.png' : 'etape-rendre.png', texte: 'Le livre' },
    { icone: 'etape-validation.png', texte: "C'est fait !" },
  ];

  const liste = document.createElement('ol');
  const adresses = { 1: `?id=${id}`, 2: `?id=${id}&el=${el}` };

  etapes.forEach((etape, i) => {
    const numero = i + 1;
    const item = document.createElement('li');
    if (numero < etapeEnCours) item.className = 'faite';
    if (numero === etapeEnCours) {
      item.className = 'actuelle';
      item.setAttribute('aria-current', 'step');
    }

    const contenu = `
      <span class="cadre-icone">
        <img class="icone" src="images/${etape.icone}" alt="">
      </span>
      <span class="texte">${etape.texte}</span>
      <span class="indicateur" aria-hidden="true"></span>`;

    // Les étapes déjà faites restent cliquables.
    if (numero < etapeEnCours && adresses[numero]) {
      item.innerHTML = `<a class="etape-contenu" href="${adresses[numero]}" title="Revenir à cette étape">${contenu}</a>`;
    } else {
      item.innerHTML = `<div class="etape-contenu">${contenu}</div>`;
    }
    liste.appendChild(item);
  });
  nav.replaceChildren(liste);
}

/* ---------------------------------------------------------------------
   3. Apparition des cases en cascade
   --------------------------------------------------------------------- */
function numeroterCases() {
  document.querySelectorAll('.grille .case, .grille-eleves .carte-eleve').forEach((laCase, i) => {
    laCase.style.setProperty('--i', i);   // utilisé par le délai d'animation en CSS
  });
}

/* ---------------------------------------------------------------------
   4. Clic sur une case : la case choisie grossit, les autres s'effacent,
      puis la page suivante s'ouvre. Empêche aussi le double clic.
   --------------------------------------------------------------------- */
let pageEnCours = false;

function gererClics() {
  document.querySelectorAll('.grille .case a, .grille-eleves .carte-eleve, .accueil-choix a').forEach((lien) => {
    lien.addEventListener('click', (evenement) => {
      // Ctrl + clic, clic molette... : on laisse le navigateur faire
      if (evenement.ctrlKey || evenement.metaKey || evenement.shiftKey || evenement.button !== 0) return;

      evenement.preventDefault();
      if (pageEnCours) return;           // deuxième clic ignoré

      // Grille de suppression (maîtresse) : on demande confirmation avant d'ouvrir le lien
      const question = lien.closest('[data-confirmer]')?.dataset.confirmer;
      if (question && !confirm(`${lien.textContent.trim()}\n\n${question}`)) return;

      pageEnCours = true;

      const laCase = lien.closest('.case, .bouton-livre, .carte-eleve');
      laCase.classList.add('choisie');
      lien.closest('.grille, .accueil-choix').classList.add('choix-fait');

      setTimeout(() => { window.location.href = lien.href; }, sansAnimation ? 0 : DELAI_CLIC);
    });
  });
}

/* ---------------------------------------------------------------------
   5. Navigation au clavier dans la grille avec les flèches
   --------------------------------------------------------------------- */
function gererClavier() {
  const grille = document.querySelector('.grille');
  if (!grille) return;
  const colonnes = parseInt(getComputedStyle(grille).getPropertyValue('--colonnes'), 10) || 7;
  const liens = [...grille.querySelectorAll('.case a')];

  grille.addEventListener('keydown', (evenement) => {
    const position = liens.indexOf(document.activeElement);
    if (position === -1) return;
    const deplacements = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: colonnes, ArrowUp: -colonnes };
    const pas = deplacements[evenement.key];
    if (pas === undefined) return;
    evenement.preventDefault();
    const cible = liens[position + pas];
    if (cible) cible.focus();
  });
}

/* ---------------------------------------------------------------------
   6. Page de confirmation : fête (emprunt) ou coche (retour),
      puis retour automatique à l'accueil
   --------------------------------------------------------------------- */
function feterEmprunt(conteneur) {
  if (sansAnimation) return;
  const couleurs = ['#1f63c9', '#f77f00', '#ffc300', '#2a9d8f', '#b5174b', '#7b61c4'];
  const pluie = document.createElement('div');
  pluie.className = 'confettis';
  pluie.setAttribute('aria-hidden', 'true');
  for (let i = 0; i < 60; i++) {
    const morceau = document.createElement('span');
    morceau.style.left = Math.random() * 100 + '%';
    morceau.style.background = couleurs[i % couleurs.length];
    morceau.style.animationDelay = Math.random() * 0.8 + 's';
    morceau.style.animationDuration = 2 + Math.random() * 1.5 + 's';
    morceau.style.setProperty('--rotation', Math.random() * 720 - 360 + 'deg');
    pluie.appendChild(morceau);
  }
  conteneur.appendChild(pluie);
  setTimeout(() => pluie.remove(), 4500);   // on nettoie la page après la fête
}

function cocherRetour(conteneur) {
  const coche = document.createElement('div');
  coche.className = 'coche';
  coche.setAttribute('aria-hidden', 'true');
  coche.textContent = '✓';
  conteneur.prepend(coche);
}

function retourAutomatique(conteneur) {
  if (!RETOUR_AUTO) return;
  const barre = document.createElement('div');
  barre.className = 'compte-a-rebours';
  barre.style.setProperty('--duree', RETOUR_AUTO + 's');
  barre.title = "Retour automatique à l'accueil";
  conteneur.appendChild(barre);

  const minuteur = setTimeout(() => { window.location.href = '?'; }, RETOUR_AUTO * 1000);
  // Un clic sur la barre arrête le retour automatique (utile pour la maîtresse)
  barre.addEventListener('click', () => {
    clearTimeout(minuteur);
    barre.classList.add('arretee');
    barre.title = 'Retour automatique arrêté';
  });
}

function gererConfirmation() {
  const confirmation = document.querySelector('.confirmation');
  if (!confirmation) return;
  if (confirmation.classList.contains('emprunt')) feterEmprunt(document.body);
  if (confirmation.classList.contains('retour')) cocherRetour(confirmation);
  retourAutomatique(confirmation);
}

/* ---------------------------------------------------------------------
   6 bis. Touche Échap : revenir à l'étape d'avant (même lien que le bouton ◀)
   --------------------------------------------------------------------- */
function gererEchap() {
  const precedent = document.querySelector('#bandeau .precedent');
  if (!precedent) return;
  document.addEventListener('keydown', (evenement) => {
    // Échap dans un champ (recherche, formulaire) : on laisse le champ gérer la touche
    if (evenement.target.closest('input, select, textarea')) return;
    if (evenement.key === 'Escape') window.location.href = precedent.href;
  });
}

/* ---------------------------------------------------------------------
   7. Espace maîtresse : tableaux avec recherche et tri
   --------------------------------------------------------------------- */
function normaliser(texte) {
  return texte.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

function gererTableauDeBord() {
  const bureau = document.querySelector('.bureau:not(.historique)');
  if (!bureau) return;

  const champ = bureau.querySelector('.outils-emprunts input');
  const filtres = bureau.querySelectorAll('[data-filtre]');
  const aucun = bureau.querySelector('.aucun-emprunt');
  const emprunts = [...bureau.querySelectorAll('.apercu-emprunts tbody tr')].map(ligne => ({
    ligne,
    texte: normaliser(ligne.cells[0].textContent + ' ' + ligne.cells[1].textContent),
    retard: !!ligne.querySelector('.en-retard')
  }));
  let filtre = 'tous';
  const limite = Number(bureau.querySelector('.apercu-emprunts').dataset.limite);

  function filtrer() {
    const recherche = normaliser(champ.value.trim());
    let visibles = 0;
    for (const { ligne, texte, retard } of emprunts) {
      const correspond = texte.includes(recherche) && (filtre === 'tous' || retard);
      ligne.hidden = !correspond || visibles >= limite;
      if (!ligne.hidden) visibles++;
    }
    aucun.hidden = visibles > 0;
  }

  function choisirFiltre(valeur) {
    filtre = valeur;
    filtres.forEach(bouton => bouton.setAttribute('aria-pressed', String(bouton.dataset.filtre === filtre)));
    filtrer();
  }

  champ.addEventListener('input', filtrer);
  filtres.forEach(bouton => bouton.addEventListener('click', () => choisirFiltre(bouton.dataset.filtre)));
  filtrer();

  // Les écrans de consultation et de gestion restent à créer.
  const info = document.createElement('p');
  info.className = 'info-maquette';
  info.setAttribute('role', 'status');
  bureau.querySelectorAll('.consultations button, .gestion-bureau button').forEach(bouton => {
    bouton.addEventListener('click', () => {
      bouton.closest('section').append(info);
      info.textContent = 'Cette action n’est pas encore disponible dans la maquette.';
    });
  });
}

function gererHistorique() {
  const zone = document.querySelector('.historique');
  if (!zone) return;
  const champ = zone.querySelector('input');
  const periode = zone.querySelector('.periode');
  const taille = zone.querySelector('.taille-page');
  const filtres = zone.querySelectorAll('button[data-statut]');
  const entetes = zone.querySelectorAll('th');
  const corps = zone.querySelector('tbody');
  const navigation = zone.querySelector('nav');
  const ordre = new Intl.Collator('fr', { sensitivity: 'base', numeric: true });
  const prets = [...corps.rows].map(ligne => {
    const valeurs = [...ligne.cells].map(cellule => cellule.dataset.date ?? cellule.textContent.trim());
    return { ligne, valeurs, texte: normaliser(valeurs[0] + ' ' + valeurs[1]) };
  });
  let statut = '';
  let colonne = -1;
  let sens = 1;

  function afficher(page = 1) {
    const recherche = normaliser(champ.value);
    const resultats = prets.filter(({ ligne, valeurs, texte }) =>
      (!statut || ligne.dataset.statut === statut) &&
      valeurs[2].startsWith(periode.value) && texte.includes(recherche)
    );
    if (colonne >= 0) {
      resultats.sort((a, b) => sens * ordre.compare(a.valeurs[colonne], b.valeurs[colonne]));
    }

    const total = resultats.length;
    const limite = Number(taille.value);
    const debut = (page - 1) * limite;
    const fin = Math.min(debut + limite, total);
    corps.replaceChildren(...resultats.slice(debut, fin).map(pret => pret.ligne));
    zone.querySelector('[role="status"]').textContent = total + (total === 1 ? ' résultat' : ' résultats');
    zone.querySelector('.aucun-emprunt').hidden = total !== 0;
    zone.querySelector('.plage-prets').textContent = total ? `${debut + 1} à ${fin} sur ${total}` : '';

    const pages = Math.ceil(total / limite);
    const focus = navigation.contains(document.activeElement);
    navigation.replaceChildren();
    if (pages <= 1) return;
    function boutonPage(texte, cible, nom) {
      const bouton = document.createElement('button');
      bouton.type = 'button';
      bouton.textContent = texte;
      bouton.setAttribute('aria-label', nom);
      bouton.disabled = cible < 1 || cible > pages;
      if (cible === page) bouton.setAttribute('aria-current', 'page');
      bouton.addEventListener('click', () => afficher(cible));
      navigation.append(bouton);
    }
    boutonPage('‹', page - 1, 'Page précédente');
    const premier = Math.max(1, Math.min(page - 2, pages - 4));
    for (let n = premier; n <= Math.min(pages, premier + 4); n++) {
      boutonPage(n, n, 'Page ' + n);
    }
    boutonPage('›', page + 1, 'Page suivante');
    if (focus) navigation.querySelector('[aria-current]').focus({ preventScroll: true });
  }

  champ.addEventListener('input', () => afficher());
  periode.addEventListener('change', () => afficher());
  taille.addEventListener('change', () => afficher());
  filtres.forEach(bouton => bouton.addEventListener('click', () => {
    statut = bouton.dataset.statut;
    filtres.forEach(filtre => filtre.setAttribute('aria-pressed', String(filtre === bouton)));
    afficher();
  }));
  entetes.forEach((entete, index) => entete.querySelector('button').addEventListener('click', () => {
    sens = colonne === index ? -sens : 1;
    colonne = index;
    entetes.forEach(th => th.removeAttribute('aria-sort'));
    entete.setAttribute('aria-sort', sens === 1 ? 'ascending' : 'descending');
    afficher();
  }));
  afficher();
}

function gererTableaux() {
  document.querySelectorAll('table.tableau').forEach((tableau) => {
    const corps = tableau.tBodies[0];
    const lignes = [...corps.rows];

    // Zone de recherche + compteur, créés au-dessus du tableau
    const barre = document.createElement('div');
    barre.className = 'filtre';
    barre.innerHTML = `<input type="search" placeholder="🔍 Rechercher (nom, titre...)" aria-label="Rechercher dans le tableau">
                       <span class="compteur"></span>`;
    tableau.before(barre);
    const champ = barre.querySelector('input');
    const compteur = barre.querySelector('.compteur');

    const compter = () => {
      const visibles = lignes.filter((ligne) => !ligne.hidden).length;
      compteur.textContent = `${visibles} ligne${visibles > 1 ? 's' : ''}`;
    };

    // Filtre : on cache les lignes qui ne contiennent pas le texte tapé
    // normalize + replace : la recherche ignore les accents (é = e)
    const simplifier = (texte) => texte.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    champ.addEventListener('input', () => {
      const cherche = simplifier(champ.value.trim());
      lignes.forEach((ligne) => { ligne.hidden = !simplifier(ligne.textContent).includes(cherche); });
      compter();
    });
    compter();

    // Tri : un clic sur un titre de colonne trie le tableau, un 2e clic inverse l'ordre
    tableau.querySelectorAll('thead th').forEach((titre, colonne) => {
      titre.tabIndex = 0;
      titre.title = 'Cliquer pour trier';
      const trier = () => {
        const croissant = titre.getAttribute('aria-sort') !== 'ascending';
        tableau.querySelectorAll('thead th').forEach((th) => th.removeAttribute('aria-sort'));
        titre.setAttribute('aria-sort', croissant ? 'ascending' : 'descending');
        // data-tri (dates aaaa-mm-jj) sinon le texte de la cellule
        const valeur = (ligne) => ligne.cells[colonne].dataset.tri ?? ligne.cells[colonne].textContent.trim();
        lignes.sort((a, b) => valeur(a).localeCompare(valeur(b), 'fr', { numeric: true }) * (croissant ? 1 : -1));
        corps.append(...lignes);   // append déplace les lignes existantes dans le nouvel ordre
      };
      titre.addEventListener('click', trier);
      titre.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); trier(); } });
    });
  });
}

/* ---------------------------------------------------------------------
   8. Espace maîtresse : formulaires d'ajout
   --------------------------------------------------------------------- */
function gererFormulaires() {
  const connexion = document.querySelector('.connexion-maitresse');
  const erreur = connexion?.querySelector('.erreur-connexion');
  if (erreur) {
    connexion.addEventListener('input', () => erreur.remove(), { once: true });
  }

  const oeil = connexion?.querySelector('.voir-mdp');
  if (oeil) {
    const motDePasse = document.getElementById('mdp');
    oeil.hidden = false;
    oeil.addEventListener('click', () => {
      const afficher = motDePasse.type === 'password';
      motDePasse.type = afficher ? 'text' : 'password';
      oeil.setAttribute('aria-pressed', String(afficher));
    });
  }

  // Aperçu de l'image choisie dans la liste déroulante
  document.querySelectorAll('select[data-apercu]').forEach((liste) => {
    const apercu = document.getElementById(liste.dataset.apercu);
    if (!apercu) return;
    liste.addEventListener('change', () => {
      apercu.src = liste.selectedOptions[0].dataset.src;
      apercu.classList.remove('change');
      void apercu.offsetWidth;            // relance l'animation CSS
      apercu.classList.add('change');
    });
  });

  // Après l'envoi, le bouton est désactivé : un double clic n'ajoute pas deux fois l'élève
  document.querySelectorAll('form.formulaire').forEach((formulaire) => {
    formulaire.addEventListener('submit', () => {
      const bouton = formulaire.querySelector('[type="submit"]');
      bouton.disabled = true;
      bouton.textContent = 'Enregistrement…';
    });
  });
}

/* ---------------------------------------------------------------------
   Lancement
   --------------------------------------------------------------------- */
afficherEtapes();
numeroterCases();
gererClics();
gererClavier();
gererConfirmation();
gererEchap();
gererTableaux();
gererTableauDeBord();
gererHistorique();
gererFormulaires();
