/* =====================================================================
   Micromania CP – effets JavaScript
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

// Couleur du parcours client : bleu pour emprunter, rouge pour rendre
if (!espaceMaitresse && id === 1) document.body.classList.add('mode-emprunter');
if (!espaceMaitresse && id === 2) document.body.classList.add('mode-rendre');

/* ---------------------------------------------------------------------
   2. Fil d'étapes : Client → Jeu → C'est fait
   --------------------------------------------------------------------- */
function afficherEtapes() {
  const nav = document.getElementById('etapes');
  if (!nav || espaceMaitresse || (id !== 1 && id !== 2)) return;

  const etapeEnCours = el === 0 ? 1 : (li === 0 ? 2 : 3);
  const etapes = [
    { icone: '🧒', texte: "Le client" },
    { icone: '🎮', texte: 'Le jeu' },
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
    const contenu = `<span class="icone" aria-hidden="true">${etape.icone}</span><span class="texte">${etape.texte}</span>`;
    // Étape déjà faite (1 ou 2) : elle devient un lien pour y revenir directement
    const adresses = { 1: `?id=${id}`, 2: `?id=${id}&el=${el}` };
    if (numero < etapeEnCours && adresses[numero]) {
      item.innerHTML = `<a href="${adresses[numero]}" title="Revenir à cette étape">${contenu}</a>`;
    } else {
      item.innerHTML = contenu;
    }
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

      // Grille de suppression (maîtresse) : on demande confirmation avant d'ouvrir le lien
      const question = lien.closest('[data-confirmer]')?.dataset.confirmer;
      if (question && !confirm(`${lien.textContent.trim()}\n\n${question}`)) return;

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

  // Après l'envoi, le bouton est désactivé : un double clic n'ajoute pas deux fois le client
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
gererFormulaires();

/* ---------------------------------------------------------------------
   Confirmation avant d'envoyer un formulaire sensible (ex : supprimer
   un compte vendeur). Le serveur revérifie tout : ce n'est qu'un confort.
   --------------------------------------------------------------------- */
document.querySelectorAll('form.confirmation-js').forEach((formulaire) => {
  formulaire.addEventListener('submit', (evenement) => {
    if (!confirm(formulaire.dataset.question || 'Confirmer ?')) evenement.preventDefault();
  });
});
