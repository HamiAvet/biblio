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

// Couleur du parcours : bleu pour emprunter, rouge pour rendre
if (id === 1) document.body.classList.add('mode-emprunter');
if (id === 2) document.body.classList.add('mode-rendre');

/* ---------------------------------------------------------------------
   2. Fil d'étapes : Élève → Livre → C'est fait
   --------------------------------------------------------------------- */
function afficherEtapes() {
  const nav = document.getElementById('etapes');
  if (!nav || (id !== 1 && id !== 2)) return;

  const etapeEnCours = el === 0 ? 1 : (li === 0 ? 2 : 3);
  const etapes = [
    { icone: '🧒', texte: "L'élève" },
    { icone: '📖', texte: 'Le livre' },
    { icone: id === 1 ? '🎉' : '✅', texte: "C'est fait" },
  ];

  const liste = document.createElement('ol');
  etapes.forEach((etape, i) => {
    const numero = i + 1;
    const item = document.createElement('li');
    if (numero < etapeEnCours) item.className = 'faite';
    if (numero === etapeEnCours) {
      item.className = 'actuelle';
      item.setAttribute('aria-current', 'step');
    }
    item.innerHTML = `<span class="icone" aria-hidden="true">${etape.icone}</span><span class="texte">${etape.texte}</span>`;
    liste.appendChild(item);
  });
  nav.appendChild(liste);
}

/* ---------------------------------------------------------------------
   3. Apparition des cases en cascade
   --------------------------------------------------------------------- */
function numeroterCases() {
  document.querySelectorAll('.grille .case').forEach((laCase, i) => {
    laCase.style.setProperty('--i', i);   // utilisé par le délai d'animation en CSS
  });
}

/* ---------------------------------------------------------------------
   4. Clic sur une case : la case choisie grossit, les autres s'effacent,
      puis la page suivante s'ouvre. Empêche aussi le double clic.
   --------------------------------------------------------------------- */
let pageEnCours = false;

function gererClics() {
  document.querySelectorAll('.grille .case a, .accueil-choix a').forEach((lien) => {
    lien.addEventListener('click', (evenement) => {
      // Ctrl + clic, clic molette... : on laisse le navigateur faire
      if (evenement.ctrlKey || evenement.metaKey || evenement.shiftKey || evenement.button !== 0) return;

      evenement.preventDefault();
      if (pageEnCours) return;           // deuxième clic ignoré
      pageEnCours = true;

      const laCase = lien.closest('.case, .bouton-livre');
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
   Lancement
   --------------------------------------------------------------------- */
afficherEtapes();
numeroterCases();
gererClics();
gererClavier();
gererConfirmation();
