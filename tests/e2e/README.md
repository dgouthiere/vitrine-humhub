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
  - constructeur Journal : lignes publiées, panneau Modifier, alignement Présentation/commentaire, dialogue de retrait annulé, modal source ouvert/fermé ;
  - constructeur Événements : panneau + alignement ;
  - constructeur Galerie : alignement ;
  - édition d’un post dans le fil : case Article Vitrine, dialogue de confirmation annulé (état inchangé), rejeu `pjax:success`.

## Tests d’écriture (désactivés par défaut)

Le scénario `specs/writes.spec.js` bascule réellement le tag Article Vitrine puis le restaure. Il est **ignoré** sauf activation explicite et doit viser une base isolée (`humhub_test`) :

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
# ou pour comparer après le découpage :
$env:PERF_OUT = "perf/after.json" # non utilisé, passer --out
node perf/measure.cjs --out perf/after.json
```

La référence actuelle (avant découpage de `vitrine.js`) est dans `perf/baseline.json`. Le script collecte : poids et nombre de scripts, ScriptDuration/TaskDuration/TBT, FCP/LCP/CLS, mémoire JS, erreurs console, sur les pages publiques et les constructeurs Journal/Événements/Galerie.
