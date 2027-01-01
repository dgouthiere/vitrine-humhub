# Vitrine

Module HumHub 1.19 de site vitrine public alimenté par les contenus et les photos HumHub / GalleryPlus.

## Fonctionnalités principales

- Pages éditoriales composables (texte, galeries, Agenda, membres, Journal) avec brouillon, aperçu et publication par snapshots.
- Identité du site réglable (`/vitrine/config`) : titre/sous-titre, logo du club avant ou après le nom (ou sans logo), police des titres parmi une liste de polices système et webfonts auto-hébergées.
- Hub d’administration unique `/vitrine/admin` (menu Administration → **Vitrine & Galeries**, sans logo CRPC) avec onglets **Constructeur**, **Bibliothèque éditoriale**, **Membres**, **Historique**, **Mots-clés, Projets**, **Réglage** et **Paramètres généraux Humhub** (barre de hub avec onglets sur une ligne, défilement horizontal discret si nécessaire). L’onglet **Réglage** est organisé en onglets internes **Identité** (titre, sous-titre, logo, police des titres), **Accueil des membres**, **Limites des membres** et **Présentations** (catalogue), avec une barre **Enregistrer les réglages / Voir la vitrine** collante et l’onglet actif conservé après enregistrement (`?tab=`).
- Bibliothèque de **textes éditoriaux du Cercle** (`/vitrine/text`, onglet Bibliothèque éditoriale) : textes riches réutilisables dans les pages via le conteneur **Bloc éditorial**, indépendants des espaces HumHub.
- Journal : les articles sont des posts du fil HumHub tagués **Article Vitrine** par un administrateur (case à cocher dans l’édition du post, appliquée immédiatement). Le texte et les photos se gèrent dans le fil ; la mise en page (présentation, couverture, catégorie, slug, options) se règle dans le constructeur.
- Espace membre : profils, apparence, séries photographiques, soumission et validation administrateur. Les réseaux standards viennent du profil HumHub ; Vitrine ne stocke que les liens supplémentaires (`vitrine_member_link`) et lit l’e-mail de contact en privé depuis `user.email`.
- Page publique membres : cartes, séries, dialogues de lecture, contact membre ; l’annuaire public et le bloc **Nos membres** sont triés par nom puis prénom (affichage Prénom Nom), tout comme l’index du constructeur.
- Événements : événements du calendrier HumHub tagués **Vitrine** par un administrateur, avec historique replié et candidats à venir dans le constructeur ; posters, fichiers et documents.
- Suivi des modifications non publiées : comparaison entre les sources live et le dernier snapshot publié (page, conteneurs, événements, photos, séries membres) avec date du plus ancien changement.
- 16 présentations photographiques partagées entre les pages, les séries membres, le Journal et l’Agenda :
  Ligne classique, Carrousel, Mosaïque, Grille, Papier calque (lignes et grille), Pellicule, Polaroid, Éventail,
  Texte + images, **Texte + images cadrées** (image entière dans un cadre délimité, ratio préservé, format Auto / Paysage 4:3 / Carré 1:1 / Portrait 3:4 et **taille de l’image dans le cadre** de 30 à 100 %), Éditorial / Bento, Récit vertical / Plein écran, Visionneuse directe, Pile organique, Livre éditorial.
  Vignettes contextuelles : `Classique (texte puis galerie)` du Journal montre texte puis galerie empilés ; `Classique (illustration + texte)` de l’Agenda montre un visuel encadré et du texte.
- Catalogue de présentations configurable par l’administrateur : ordre des listes et textes d’aide.
- Registre central `vitrine_media_usage` : tag « Photo Vitrine », réservation en brouillon, publication, retrait (< 24 h libéré / ≥ 24 h définitif), historique et réinitialisation admin.
- Historique médias filtrable (onglet **Historique** : auteur, galerie, état, cible, dates de publication), avec légende des états (**Réservé (brouillon)**, **Publié**, **Consommé (historique)**) et colonne **Action** : **Réinitialiser** pour libérer un média non publié, bouton désactivé avec infobulle « Encore publié sur cette cible » tant que le média est en ligne.

## Constructeur de pages unifié (`/vitrine/admin/edit?id=…`)

- **Arborescence Vitrine** : la racine `/vitrine/admin` (liste des pages) partage la coquille du constructeur (barre de hub, fil d’Ariane `Vitrine`) ; chaque page ouvre le constructeur (`Vitrine › Nos membres`), les sections dynamiques ouvrent le volet **Sous-section** (`Vitrine › Nos membres › Membres › Jacques Dumont`) et les séries le niveau **Détail** (`… › Série « Géométries »`). Chaque case du fil d’Ariane est cliquable, sans pictogramme, avec une typographie unique (12 px, case courante en bleu) y compris pour le titre de page du constructeur.
- Écran de travail en trois zones : **plan de la page** (sections réordonnables par glisser-déposer ou par les actions du bloc : **Monter**, **Descendre**, **Dupliquer**, **Supprimer**, visibles sur le bloc sélectionné ou survolé ; ajout inline `+`), **aperçu réel** dans une iframe du brouillon public (clic sur une section = sélection ; **navigation neutralisée en silence** : les liens du menu et les formulaires ne quittent pas la page éditée, sans curseur « sens interdit » ni toast ; les interactions internes lightbox / dialogues restent actives), **inspecteur** sans en-tête qui ne porte que l’édition du contenu, dans l’ordre **Contenu → Mise en page → Réglages** : une seule carte Contenu par type (bloc Texte : tous les champs éditables en place, plus de volet source ; Photos : titre, sous-titre, compteur et **Gérer les photos**, puis gabarits, puis largeur/options ; Journal/Agenda : titre, sous-titre, compteur et Gérer les articles/événements). Les modifications de l’inspecteur sont enregistrées automatiquement ; en mode **Aperçu**, l’inspecteur est en lecture seule (« Repassez en Édition pour modifier »), les actions du plan sont masquées.
- Barre haute allégée : fil d’Ariane `Vitrine › Page`, pilule d’état (`Brouillon`, `Publié · modifications en attente`, `Publié · à jour`) et indicateur discret d’enregistrement automatique (`Enregistrement…`, `Enregistré · HH:MM`) ; pas d’icône d’ouverture de la page publiée ; le bouton **Publier / Republier** n’apparaît que lorsqu’il y a quelque chose à publier. La barre de l’aperçu ne comporte plus que deux paires indépendantes, `Édition / Aperçu` et `Bureau / Mobile` : chacune a toujours exactement un bouton actif (bleu), les quatre combinaisons sont possibles (l’édition reste disponible en format Mobile), plus l’échelle en texte secondaire `1280 px · xx %` en format Bureau.
- L’aperçu Édition / Aperçu occupe toute la largeur disponible, sans plafond ; le mode **Bureau** rend la page dans une largeur desktop de 1280 px puis la met à l’échelle pour tenir dans la zone, afin de retrouver les vraies mises en page desktop (Éditorial / Bento, Texte + images, Livre…) même sur un écran plus étroit. `Mobile` conserve le cadre 390 px.
- Largeurs de bloc : **Étroit** 820 px, **Normal** 1120 px, **Large** 2200 px, les **trois choix pour tous les types de bloc** (valeurs par défaut inchangées) ; Normal et Large se distinguent dès l’aperçu Bureau 1280 px.
- Sous-titre d’un bloc Photos : le libellé du champ s’adapte au gabarit — **Sous-titre** (affiché sous le titre), **Texte d’interlude** en Éditorial / Bento (inséré entre les photos) ou **Texte latéral** en Texte + images — avec une mention courte sous le champ.
- Enregistrement automatique par AJAX des réglages et contenus de la section (sans quitter l’écran) ; `Republier` reste l’acte explicite de publication.
- 16 gabarits photo classés par familles avec vignettes fil de fer et **aperçu fantôme** au survol (rendu public réel calculé sans enregistrement).
- Ajout, duplication, suppression (confirmation interne), déplacement et réordonnancement des sections ; les conteneurs vides de photos ne peuvent plus être enregistrés/créés sans au moins une photo.
- **Composant « Sous-section »** (liste à gauche, **aperçu au centre**, réglages à droite, 1440 px × 90 % de la hauteur) partagé par le **Journal**, l’**Agenda**, les **Photos** et la **Série de membre** :
  - **Journal** : liste des articles tagués « Article Vitrine » à gauche, aperçu vivant au centre, gabarits + options à droite (présentation, illustration, autres photos, catégorie, largeur « À la une », slug, retrait du tag).
  - **Agenda** : liste des événements publiés, candidats et réservés à gauche, aperçu vivant au centre, gabarits + options à droite (sélection, retrait / annulation avec confirmation interne, position et largeur du texte, options Récit / Visionneuse, illustration, documents joints, lien « Ouvrir dans le Calendrier »).
  - **Photos** : photos sélectionnées à gauche (réordonnancement), aperçu réel de la section au centre, photos disponibles à droite (recherche, filtre galerie).
  - **Série de membre** : séries du membre à gauche, aperçu public au centre, onglets **Présentation** (titre, intro, gabarits, options) et **Photos** (filtres + ribbon) à droite ; le survol d’un gabarit met à jour l’aperçu central sans défilement.
  - Le volet **Texte** reste un formulaire simple avec la même largeur de modale.
- Sous un bloc **Membres**, le plan affiche un index repliable **Fiches membres (N)** : les fiches publiées, triées par nom puis prénom (affichage Prénom Nom, sans déplacement ni suppression). Chaque ligne ouvre la fiche admin du membre dans une **modale par-dessus le constructeur** (iframe `embed=1`, 1440 px × 90 % de la hauteur, sans nouvel onglet ni menu d’administration) ; la fiche est le volet **Sous-section** : liste des membres publiés à gauche, aperçu de la page publique au centre (chargé à la demande), onglets **Profil**, **Séries**, **Apparence**, **Historique** à droite. La modification d’une série ouvre le niveau **Détail** dans le même composant (séries du membre à gauche, aperçu public au centre, onglets Présentation / Photos à droite). `Échap`, la croix ou le fond referment la modale sur le constructeur intact. L’historique des versions publiées résume chaque snapshot (date, **Actuelle**, séries, photos, portrait, bio) ; la version actuelle porte le seul badge **Actuelle**, et les versions antérieures peuvent être **vues** en lecture seule (même volet à 3 zones) ou **restaurées** dans le brouillon (confirmation interne, republication nécessaire). L’accès direct classique conserve le bandeau **Fermer et revenir au constructeur**.
- Sous un bloc **Journal**, le plan affiche une entrée **★ La Une** (le 1ᵉʳ article, toujours présente) puis l’index repliable **Articles du Journal (N−1)** pour les autres articles (sans doublon de titre). Chaque ligne ouvre le volet de l’article ; dans le **volet gauche**, chaque article propose deux niveaux sélectionnables, **Principal** et **Détail** (sans pilules dans l’aperçu) : **Principal** = rendu de l’article sur la page Journal (encart « La Une » pour le 1ᵉʳ article, carte dans la grille pour les autres), **Détail** = page article. Chaque niveau a son propre sélecteur (**17 choix : Classique contextuel + les 16 gabarits partagés, dont Texte + images cadrées** avec Format du cadre et Taille de l’image), ses options (position/largeur du texte, réglages du gabarit) et son aperçu (encart, carte du Journal ou page article). **Classique** reproduit le rendu actuel (encart vedette, carte ou page article : aucun changement public par défaut) ; un autre gabarit rend l’article dans ce gabarit à l’emplacement correspondant. L’aperçu central ne sert qu’à regarder, jamais à naviguer. Dans le volet, la carte **Source de l’article** propose **Modifier le contenu de l’article** : le formulaire d’édition HumHub (texte enrichi, pièces jointes, case Article Vitrine) s’ouvre dans une iframe du constructeur, avec Enregistrer/Annuler ; après enregistrement, l’aperçu et les données sont rafraîchis et le volet rouvert. Liens secondaires **Voir la page article ↗** et **Voir dans le fil ↗**.
- Sous un bloc **Agenda**, le plan affiche un index repliable **Événements de l’Agenda (N)** : chaque ligne ouvre le volet de réglages de l’événement. Les réglages d’événements restent dans le brouillon de page et s’appliquent sur la Vitrine après **Republier**.
- Les inspecteurs **Photos**, **Événements**, **Journal** et **Membres** éditent aussi le **titre** et le **sous-titre** de la section. La carte « Options avancées » n’est plus affichée : tous les réglages (y compris ceux de l’Agenda) sont dans le constructeur.
- Le constructeur unifié remplace les anciens écrans : `/vitrine/admin/edit` sans identifiant crée une page puis ouvre le constructeur, `edit?classic=1` redirige vers le constructeur, et `/vitrine/admin/container` est supprimé (404).
- **Conformité HumHub** : interface du constructeur en base **14 px** avec métadonnées à **12 px**, accent bleu HumHub (plus de doré/beige), surfaces neutres, contrôles et champs agrandis ; informations redondantes retirées (numéro de section, état de synchronisation, sous-titres de cartes) et **aucun bloc Aide repliable** : seules restent les indications courtes directement rattachées à un contrôle.
- Toutes les modales Vitrine (fiche membre, sous-sections, détail série, version publiée, source) partagent la dimension **1440 px × 90 %** de la hauteur (plafonnée au viewport), avec colonnes 260 px / aperçu central / 400 px et défilement indépendant ; sous 1000 px de large, les zones s’empilent (liste, aperçu, réglages).
- **Sélecteur de présentation avec aperçu fantôme** : cartes à vignettes fil de fer, filtres par famille et badge « Conseillé » pour les Photos (constructeur), le Journal et l’Agenda (volets source avec aperçu en colonne) et les séries membres (admin et espace membre, aperçu dans le composeur). Le survol ou le focus montre un rendu temporaire **Fantôme** sans modifier le brouillon ; le clic sélectionne le gabarit.
- **Modales** : largeur stable indépendante du chargement de l’aperçu (pas de décalage à l’arrivée du rendu) et zone d’aperçu réservée avant chargement.
- `components/BuilderService.php` centralise les valeurs par défaut, la normalisation et les données du workspace ; `resources/css/builder-workspace.css`, `resources/js/vitrine-builder.js` et `resources/js/vitrine-builder-frame.js` portent l’interface et la passerelle d’aperçu ; `resources/css/builder-frame.css` ne s’applique qu’à l’iframe de prévisualisation.
- Les vues publiques de conteneurs exposent `data-vt-container-id` pour la sélection et l’aperçu fantôme ; l’ordre public des membres est alphabétique (nom puis prénom), tandis que l’ordre manuel du hub Membres reste utilisé dans l’administration.

## Architecture

- `components/` : logique métier (`PageBuilder`, `BlogService`, `MemberService`, `MediaUsageService`, `GalleryPhotoService`, `GalleryPresentation`, `EventTagService`, `CalendarEventService`, `CandidatePhotoService`, `BrandService`, `AdminHubService`, `TextService`, `VitrineAccess`).
- `controllers/` : site public, pages, Journal, membres, médias, contact, espace membre, administration et configuration.
- `models/` : ActiveRecord et modèles de formulaire.
- `views/` : vues publiques et administration ; rendu photo partagé `_gallery_media.php` ; composeur `widgets/views/photo-composer.php` ; champs d’options `_presentation_option_fields.php`.
- `widgets/PhotoComposer.php` : composeur unique photos + aperçu pour les séries membres (espace membre et administration).
- `resources/js/vitrine.js` : noyau public/partagé (lightbox, présentations, dialogues, pages membres, Pjax).
- `resources/js/vitrine-admin.js` : interactions d’administration hors constructeur unifié (case Article Vitrine, champs calendrier, tri, catalogue de présentations, champs de présentation, bandeau de retour membre), chargé par `VitrineAsset` uniquement côté pages HumHub.
- `resources/js/vitrine-composer.js` : composeur de photos, chargé uniquement par `VitrineComposerAsset` sur les écrans qui l’affichent (séries membre/admin).
- `resources/css/` : feuilles découpées par domaine, chargées dans l’ordre d’origine par `VitrineAsset` :
  - site public : `brand-fonts.css` (déclarations `@font-face` auto-hébergées dans `resources/fonts/`), `public-base.css`, `presentations.css`, `events.css`, `lightbox.css`, `member-blocks.css`, `member-area.css`, `member-pages.css`, `event-posters.css`, `journal.css` (seules ces feuilles sont chargées par `views/layouts/public.php`) ;
  - construction, espace membre et administration : `admin.css`, `builder.css`, `admin-media.css`, `composer.css`, `presentation-picker.css`, `shared-controls.css`, `feed.css`.
- `migrations/` : schéma et migrations additives.

## Prérequis et installation

- HumHub 1.19.x, PHP compatible HumHub, MySQL/MariaDB.
- Module GalleryPlus actif (tag « Photo Vitrine », variantes et médias).
- Module Calendar pour les blocs événements.

Après installation ou mise à jour :

```bash
cd /var/www/html/protected
php yii migrate --interactive=0
rm -rf /var/www/html/assets/*
php yii cache/flush-all
```

## Développement

- Branche de développement : `develop` (branche par défaut du dépôt).
- La branche stable `main` n’est pas utilisée à ce stade ; elle pourra être créée lors de la première mise en production validée.
- Vérifier la syntaxe PHP et JS avant commit (voir `.github/workflows/ci.yml`).
- Après modification de `resources/js` ou `resources/css`, vider les assets compilés et le cache.
- Tests automatisés : PHPUnit (unitaires, intégration sur `humhub_test`, permissions) dans `tests/README.md` et Playwright headless dans `tests/e2e/README.md`.

## Notes de compatibilité

- L’alias de mode `mosaic` est accepté et normalisé en `masonry`.
- La colonne `vitrine_member_profile.default_series_display` est conservée en base pour compatibilité historique mais n’est plus utilisée par les écrans ni par la sauvegarde des séries. Le style est désormais toujours porté par la série elle-même (défaut interne : Ligne classique).
- Les snapshots publiés (pages et présentations membres) figent les choix éditoriaux ; les images restent résolues via GalleryPlus et le registre d’usage.

## Documentation

- `CHANGELOG.md` : historique des évolutions.
- Document de synthèse technique et checklists : `Vitrine_GalleryPlus_Synthese_Technique.docx` (hors dépôt).
