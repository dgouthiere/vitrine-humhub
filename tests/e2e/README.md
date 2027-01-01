# Tests E2E — Vitrine (Playwright)

Tests navigateur headless (Chromium) pour la recette Vitrine. Ils sont indépendants du dépôt HumHub et s’exécutent depuis la machine qui atteint l’instance de dev.

## Installation (une fois)

```powershell
cd tests\e2e
npm install
npm run install-browsers
```

Variables si l’instance n’est pas celle par défaut :

- `VITRINE_E2E_BASE_URL` (défaut `http://127.0.0.1:8081`)
- `VITRINE_E2E_USER` / `VITRINE_E2E_PASSWORD` (défaut `admin` / `admin12345`)

## Lancer

```powershell
cd tests\e2e
npm test
```

Projets couverts par défaut (lecture seule, aucune écriture en base) :

- **public-desktop** et **public-mobile** (viewport Pixel 5) : accueil, Journal, article, membres — statut HTTP, contenu, images chargées, pas de débordement horizontal, aucune erreur console ; blocs galerie + Agenda de l’accueil (ouverture/fermeture de la lightbox) ; page membre avec séries et dialogue de série (ouverture via URL `?serie=`, fermeture et retour à l’URL de base).
- **admin-desktop** (session admin créée par `auth.setup.js`) :
  - réglages Vitrine : identité, logo, police des titres et aperçu ;
  - hub Vitrine & Galeries : onglets communs, ancres des réglages, liste des espaces GalleryPlus, raccourcis HumHub et absence de l’ancienne entrée « Constructeur Vitrine » ;
  - bibliothèque Textes : liste, éditeur riche, aperçu et conteneur Bloc éditorial de la page À propos ;
  - inspecteur Contenu unique et aperçu lecture seule : bloc Texte (une carte Contenu, sans volet source, puis Mise en page), bloc Photos (Contenu avec Titre / Sous-titre / Gérer les photos, Mise en page avec 16 gabarits dont **Texte + images cadrées** vérifié via l’aperçu de conteneur — cadres `.vt-frame-gallery__frame`, ratio carré, puis mode Auto à 55 % : classes `vt-frame-gallery--auto`, data-`frame-scale="55"` et `--vt-frame-scale: 0.55` —, Réglages, 3 largeurs), champ Titre présent (l’écriture autosave est couverte par `writes.spec.js` sur base isolée), liens du menu de l’aperçu neutralisés en silence en Édition et en Aperçu (URL d’iframe inchangée, aucun toast, curseur normal), mode Aperçu en lecture seule (message, aucun champ, actions / insertion / pied du plan masqués) puis retour en Édition ;
  - hub Vitrine : onglets renommés (Constructeur, Bibliothèque éditoriale, Membres, Historique, Mots-clés, Projets, Réglage, Paramètres généraux Humhub), absence de logo CRPC, onglets internes de Réglage (Identité / Accueil des membres / Limites des membres / Présentations), bascule sans rechargement et `?tab=limites` ;
  - constructeur de pages : barre allégée (ni slug, ni titre de plan, ni libellé Aperçu, ni flèche vers la page publiée ; fil d’Ariane sans pictogramme avec titre de page en case courante 12 px ; paires Édition / Aperçu et Bureau / Mobile indépendantes avec un bouton actif dans chacune, édition conservée en Mobile ; échelle en texte secondaire ; bouton Publier masqué à jour) et inspecteur Membres (sans sous-titre de type, sans aucune action de structure, sans carte Contenu ni aide) ; actions de bloc dans le plan en lecture seule (Monter / Descendre / Dupliquer / Supprimer, visibles au survol, états désactivés ; réordonnancement couvert par `writes.spec.js` sur base isolée) ; aperçu déplafonné et mode Bureau à l’échelle (iframe desktop 1280 px, échelle, retour Mobile) ; conformité HumHub (base 14 px, accent bleu, aucun texte visible sous 12 px, aucun bloc Aide) ; options avancées retirées partout et titres / sous-titres des sections ; Journal (plan avec **★ La Une** — niveau Principal — puis Articles du Journal listant les autres articles — niveau Détail, sans titre en double ; volet 3 zones en modale 1440 px × 90 % stable avant/après aperçu — liste à gauche avec badge La Une et niveaux **Principal** / **Détail** par article, sans pilules, aperçu central, gabarits à droite : 17 gabarits par niveau, vignettes `featured_classic` (encart Une), `card_classic` (carte du Journal pour un article hors Une) et `blog_classic` (détail), options cadre Auto/Paysage/Carré/Portrait et taille 100→30 % —, aperçu fantôme du gabarit cadré dans l’encart Une et dans la carte du Journal, fil d’Ariane, liens Voir la page article et Voir dans le fil, **Source de l’article** ouvrant l’éditeur HumHub en iframe puis fermeture, sélecteur de présentation et aperçu fantôme, modifications non enregistrées abandonnées) ; Agenda (index repliable des événements, 17 gabarits avec vignette `event_classic`, volet de réglages par événement, sélecteur de présentation et aperçu fantôme, aperçu, lien Ouvrir dans le Calendrier, retrait / annulation avec confirmation interne, modifications non enregistrées abandonnées) ; Galerie (16 gabarits, volet de sélection des photos) ; série membre (16 gabarits, survol fantôme dans le composeur) ;
  - anciens écrans supprimés : `/vitrine/admin/container` répond 404 et `edit?classic=1` redirige vers le constructeur unifié, sans lien Édition complète ;
  - fiche membre depuis l’index du constructeur : ouverture en modale 1440 px `embed=1` sans nouvel onglet, volet 3 zones (membres / aperçu / onglets Profil, Séries, Apparence, Historique), fil d’Ariane, ligne Actuelle sans bouton, versions antérieures avec Voir cette version / Restaurer, aperçu en lecture seule d’une version antérieure, retour à la fiche, série en volet 3 zones (séries / aperçu central / onglets Présentation & Photos) avec aperçu fantôme visible sans défilement, fermeture par `Échap` / croix ;
  - édition d’un post dans le fil : case Article Vitrine, dialogue de confirmation annulé (état inchangé), rejeu `pjax:success`.

## Tests d’écriture (désactivés par défaut)

`specs/writes.spec.js` est entièrement **ignoré** sauf activation explicite et doit viser une base isolée (`humhub_test`). Il couvre les scénarios qui écrivent réellement :
- bascule du tag Article Vitrine puis restauration ;
- autosave du titre d’une section du constructeur puis restauration (avec restauration de secours via l’API du constructeur) ;
- réordonnancement des blocs du constructeur puis restauration.

```powershell
$env:VITRINE_E2E_BASE_URL = "http://127.0.0.1:8082"   # instance pointant sur humhub_test
$env:VITRINE_E2E_WRITES = "1"
$env:VITRINE_E2E_WRITE_POST_ID = "16"
$env:VITRINE_E2E_FEED_URL = "/s/galerie-test/"
npm test
```

Rapports : `playwright-report/index.html` et captures/traces en cas d’échec dans `test-results/` (ignorés par Git).

## Mesure des performances JS

Script de mesure avant/après (cache navigateur désactivé, modes normal et CPU ×4, médiane sur 3 passages) :

```powershell
cd tests\e2e
npm run perf
node perf/measure.cjs --out perf/after.json
```

La référence actuelle (avant découpage de `vitrine.js`) est dans `perf/baseline.json` et la mesure après découpage dans `perf/after.json`. Le script collecte : poids et nombre de scripts, ScriptDuration/TaskDuration/TBT, FCP/LCP/CLS, mémoire JS, erreurs console, sur les pages publiques et les constructeurs Journal/Événements/Galerie.
