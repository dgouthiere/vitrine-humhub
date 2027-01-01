# Changelog — Vitrine

Toutes les évolutions notables du module Vitrine sont consignées dans ce fichier.

## [Non publié]

### Constructeur de pages unifié
- Nouvel espace de travail de construction de page (`/vitrine/admin/edit?id=…`) en trois zones : plan de la page, aperçu réel du brouillon en iframe (Édition / Aperçu / Mobile) et inspecteur contextuel.
- Enregistrement automatique AJAX des sections, ajout inline, glisser-déposer, duplication, suppression avec confirmation interne ; section sélectionnée recentrée dans l’aperçu.
- Galerie des 15 gabarits photo par familles avec vignettes fil de fer et aperçu fantôme public au survol (`/vitrine/admin/builder-preview`).
- Volet central **Modifier la source** : texte libre, édition du texte du Cercle (visible immédiatement), sélection des photos (recherche, filtre galerie, réordonnancement, minimum une photo) et des événements de l’Agenda.
- Nouvelles routes JSON : `builder-save`, `builder-add`, `builder-duplicate`, `builder-delete`, `builder-reorder`, `builder-preview`, `builder-save-text`, `builder-save-post`, `builder-remove-post`, `post-preview` et `event-preview`. Les anciens écrans `container` et `edit?classic=1` sont supprimés : `/vitrine/admin/container` répond 404, `edit?classic=1` redirige vers le constructeur unifié, et `/vitrine/admin/edit` sans identifiant ne sert plus qu’à la création de page (redirection ensuite vers le constructeur). Les actions, vues et initialiseurs JS devenus morts sont retirés.
- `BuilderService` centralise les valeurs par défaut et la normalisation ; `PageChangeService` est recalculé après chaque mutation.
- Aperçu du constructeur : suppression du plafond à 760 px en modes Édition et Aperçu ; nouveau mode **Bureau** à l’échelle (iframe en largeur logique 1280 px, transformée pour tenir dans la zone, indicateur de pourcentage) qui évite les media queries mobiles/tablettes dans l’aperçu et restaure les mises en page desktop (Éditorial / Bento, Texte + images, Livre — Éditoriale / Épurée, Récit vertical, Visionneuse, Pile, Éventail…). Le mode Mobile reste à 390 px.
- Sous un bloc **Membres**, le plan affiche un index repliable **Fiches membres (N)** : fiches publiées triées par nom puis prénom (affichage Prénom Nom), sans déplacement ni suppression. Chaque ligne ouvre la fiche admin du membre dans la modale du constructeur (voir ci-dessous) ; l’URL conserve le contexte `from=nos-membres&returnPage=…` pour l’accès direct classique.
- Fiche membre admin : bandeau **Fermer et revenir au constructeur** lorsqu’elle est ouverte depuis « Nos membres » ; le retour est mémorisé par onglet (`sessionStorage`) et conservé sur les écrans apparence et séries.
- Annuaire public **Nos membres** et blocs Membres : tri alphabétique par nom puis prénom (`MemberService::publishedMemberDirectory()`, `publishedProfilePresentations(true)`, `publishedMemberCards()`, `publishedMemberNames()`), y compris la navigation précédent / suivant des fiches ; l’ordre manuel du hub Membres reste utilisé dans l’administration. Test d’intégration `MemberAlphabeticalOrderTest`.
- Inspecteur : **titre** et **sous-titre** éditables pour les blocs Photos, Événements, Journal et Membres ; la carte « Options avancées / Édition complète » est retirée pour tous les types, y compris Événements ; les réglages Photos n’ont plus de renvoi vers l’ancien composeur.
- **Journal** dans le constructeur : index repliable **Articles du Journal (N)** sous le bloc dans le plan ; volet source **Gérer les articles** avec liste des posts tagués « Article Vitrine », réglages par article (présentation classique ou 15 gabarits, position/largeur du texte, options Récit / Visionneuse, illustration parmi les photos jointes, autres photos, catégorie, largeur « À la une », slug, aperçu vivant, ouverture dans le fil, retrait du tag avec confirmation interne). Nouvelles routes JSON `builder-save-post` et `builder-remove-post` ; `BuilderService::blogArticleEntries()` fournit les données du volet.
- **Agenda** dans le constructeur : index repliable **Événements de l’Agenda (N)** sous le bloc dans le plan ; volet source **Gérer les événements** avec événements publiés, candidats et réservés, sélection à publier, retrait / annulation avec confirmation interne, réglages par événement (présentation classique ou 15 gabarits, position et largeur du texte, options Récit / Visionneuse, illustration parmi les photos jointes, position, autres photos, documents joints, aperçu vivant via `event-preview`, lien **Ouvrir dans le Calendrier**). Les réglages d’événements restent dans le brouillon et s’appliquent après **Republier** ; `BuilderService::eventEntries()` fournit les données enrichies (présentation, médias, réservation, changements).
- **Sélecteur de présentation partagé avec aperçu fantôme** : cartes à vignettes fil de fer, familles, badge « Conseillé » et survol fantôme dans les Photos (constructeur), le Journal et l’Agenda (volets source, aperçu en colonne dans la modale) et les séries membres (formulaire admin et espace membre, aperçu dans le composeur). Survol/focus = rendu temporaire sans modifier le brouillon ; clic = sélection. Composant `VitrinePresentations` (`presentation-picker.css` + `vitrine-presentations.js`).
- **Modales stables** : largeur fixe plafonnée au viewport pour éviter le décalage de la fenêtre à l’arrivée de l’aperçu ; zone d’aperçu réservée avant chargement. Toutes les modales Vitrine passent à **1440 px × 90 %** de la hauteur, colonnes internes flexibles avec défilement indépendant.
- **Fiche membre en modale dans le constructeur** : clic sur une ligne de l’index **Fiches membres** → modale 1440 px × 90 % de la hauteur avec iframe `member?id=…&embed=1` (mise en page allégée sans menu admin) ; fermeture par croix, fond ou `Échap` (y compris depuis l’iframe), sans nouvel onglet ni perte du constructeur ; état de chargement et écran **Réessayer** en cas d’échec.
- **Historique des versions publiées exploitable** : chaque ligne affiche la date, le badge **Actuelle** et un résumé du snapshot (séries, photos, portrait, bio, liens) sans numéro de version technique ; Sur les versions antérieures, **Voir cette version** ouvre l’aperçu en lecture seule du snapshot (`/vitrine/admin/member-presentation`) et **Restaurer** recopie la version dans le brouillon (profil, apparence, liens et séries dans l’ordre publié) avec confirmation interne, sans modifier l’historique ni la page publiée avant republication (`MemberService::presentationSummary()`, `restorePresentation()`) ; la ligne **Actuelle** n’affiche aucun bouton d’action.
- **Série membre en modale** : formulaire à gauche, colonne de droite avec les gabarits de présentation (défilement interne) et l’aperçu du composeur côte à côte ; le survol d’un gabarit montre immédiatement l’aperçu **Fantôme** sans défilement vertical. Repli en une colonne sous 1000 px de large dans l’iframe.
- **Barre et inspecteur allégés** : pilule d’état seule (bouton Publier / Republier affiché uniquement s’il y a quelque chose à publier), slug retiré de l’en-tête, retour libellé **Pages**, lien discret vers la page publiée (icône ↗), titre et compteur du plan supprimés, libellé « Aperçu » retiré ; deux paires indépendantes `Édition / Aperçu` et `Bureau / Mobile`, chacune avec un bouton toujours actif (bleu) et quatre combinaisons possibles (édition conservée en format Mobile), échelle `1280 px · xx %` en texte secondaire. Inspecteur : sous-titre de type redondant supprimé, Monter / Descendre masqués avec une seule section, carte Contenu et aides triviales retirées pour le bloc Membres.
- **Largeurs de blocs lisibles** : `Étroit` 820 px, `Normal` 1120 px, `Large` 2200 px (inchangé) ; l’écart Normal / Large est désormais visible dans l’aperçu Bureau 1280 px. Ajustement des sections existantes réglées sur Normal (texte, texte éditorial, Agenda).
- **Conformité HumHub du constructeur** : base typographique **14 px** et aides/métadonnées **12 px**, accent bleu HumHub (remplace le doré/beige), surfaces neutres, boutons et champs agrandis, listes plus lisibles ; suppression des micro-kickers et informations redondantes ; **aucun bloc Aide repliable** (tous retirés, seules restent les indications courtes rattachées à un contrôle).
- **Épurification et cohérence des modales** : modes d’aperçu orthogonalisés (édition et format indépendants, un bouton actif par paire, édition possible en mobile, classes d’iframe `vt-builder-editing` / `vt-builder-format-*`), historique membre sans bouton d’action sur la version actuelle, volets Journal / Agenda / Photos / Texte à la dimension de la modale membre.

### Composant « Sous-section », arborescence Vitrine et aperçu central
- **Fil d’Ariane** cliquable à pictogramme de profondeur : `Vitrine › Page › Section › Sous-section › Détail` dans le constructeur, les modales et les écrans intégrés (`views/_workbench_crumbs.php`, `crumbsHtml()` côté JS) ; la page racine `/vitrine/admin` affiche `Vitrine`.
- **Racine Vitrine** : la liste des pages (`/vitrine/admin`) quitte la coquille d’administration HumHub et adopte celle du constructeur (barre de hub partagée `_vtb_hub_bar.php`, plein écran, fil d’Ariane `Vitrine`) ; les autres onglets du hub restent inchangés.
- **Composant 3 zones** (`workbench.css`, `vitrine-workbench.js`) : liste à gauche (260 px), **aperçu au centre** (la plus large), réglages à droite (400 px), onglets `data-vtw-tab` / `data-vtw-panel`, repli empilé sous 1000 px.
- **Journal et Agenda** migrés dans ce composant : liste des articles / événements, aperçu vivant central avec fantôme, gabarits et options à droite ; suppression des anciennes colonnes `.vtb-blog-editor` et dupliquées.
- **Photos** : sélection à gauche, **aperçu réel de la section au centre** (endpoint `builder-preview` étendu au contenu : `image_ids`, titre, sous-titre), disponibilités à droite.
- **Fiche membre (niveau 3)** : liste des membres publiés à gauche, aperçu public au centre (à la demande), onglets **Profil**, **Séries**, **Apparence**, **Historique** à droite (Profil, apparence et suppression de série restent dans la modale ; paramètre `tab`).
- **Série de membre (niveau 4)** : séries du membre à gauche, aperçu public au centre (section d’aperçu du composeur déplacée par `previewTargetSelector`), onglets **Présentation** et **Photos** à droite ; l’aperçu fantôme reste visible sans défilement.
- **Version publiée** : l’aperçu d’une version antérieure utilise le même volet (membres à gauche, aperçu central, résumé et restauration à droite).
- **Actions de bloc dans le plan** : Monter, Descendre, Dupliquer et Supprimer sont déplacés de l’inspecteur vers une barre d’icônes sur le bloc du plan (sélectionné, survolé ou focalisé), avec états désactivés selon la position et neutralisation pendant un réordonnancement ; l’inspecteur ne contient plus que l’édition du contenu. Correction au passage du bouton **Monter** qui restait désactivé après un déplacement (`renderInspector()` n’était pas rappelé après le réordonnancement).
- **Inspecteur réorganisé** : en-tête (icône, titre, type) supprimé ; une seule carte **Contenu** fusionne contenu et textes (bloc Texte : Sur-titre, Titre, Texte et Bouton éditables en place, volet « Modifier la source » retiré ; Photos/Journal/Agenda : Titre, Sous-titre, compteur et bouton **Gérer les photos / articles / événements**), suivie de **Mise en page** puis **Réglages**. Libellé et mention du sous-titre Photos adaptés au gabarit (Sous-titre, Texte d’interlude en Éditorial / Bento, Texte latéral en Texte + images), sans changer le rendu.
- **Enregistrement automatique et mode Aperçu** : indicateur discret `Enregistrement…` / `Enregistré · HH:MM` dans la barre haute ; en mode Aperçu, l’inspecteur est en lecture seule (message), les actions du plan, l’insertion et le glisser-déposer sont masqués ou désactivés ; le retour en Édition restaure les champs.
- **Aperçu verrouillé** : dans l’iframe du constructeur, les clics sur les liens (hors ancres) et les soumissions de formulaire sont neutralisés dans les deux modes avec toast « Navigation désactivée dans l’aperçu du constructeur » ; le parent recharge l’URL de brouillon si l’iframe change de page.
- **Largeurs harmonisées** : `Étroit` (820 px), `Normal` (1120 px) et `Large` (2200 px) disponibles pour tous les blocs (Photos, Journal, Agenda, Membres, Texte, Bloc éditorial) ; normalisation `BuilderService` et vues de conteneurs alignées.
- **Flèche « voir la page publiée » retirée** de la barre du constructeur.
- **Nouveau gabarit « Texte + images cadrées »** (`text_image_frame`) : texte à gauche ou à droite, images entières dans un cadre délimité à fond neutre (`object-fit: contain`, ratio d’origine préservé), format de cadre **Auto (format de l’image)** / Paysage 4:3 (défaut) / Carré 1:1 / Portrait 3:4 (`presentation_options.frame_ratio`) et **taille de l’image dans le cadre de 30 à 100 %** (`presentation_options.frame_scale`, défaut 100 %, pas de 5 %) qui réduit le cadre et l’image ensemble sans recadrer ; disponible pour Photos, Journal, Agenda et séries membres, avec aperçu dans le composeur, vignette et options Cadre.
- **Vignettes « Classique » contextuelles** : Journal `Classique (texte puis galerie)` → texte puis galerie empilés ; Agenda `Classique (illustration + texte)` → visuel encadré + texte (au lieu d’une grille de photos à côté du texte).
- **La Une dans le plan** : sous un bloc Journal, entrée **★ La Une** dédiée (1ᵉʳ article) puis **Articles du Journal (N−1)** listant les autres articles (sans doublon de titre) ; badge **★ La Une** dans la liste du volet Journal.
- **Gabarit principal et gabarit du détail pour chaque article (constructeur Journal)** : les champs `featured_presentation`, `featured_text_side`, `featured_text_width`, `featured_presentation_options` (migration `m261231_040000_vitrine_post_featured_presentation`) deviennent la présentation **principale** — rendu de l’article sur la page Journal — de **tous** les articles ; `presentation` / `text_side` / `text_width` / `presentation_options` restent le **détail** (page article). Pour l’article en Une, le principal est l’encart « La Une » (`Classique (encart vedette)` + 16 gabarits partagés) ; pour les autres, le principal est la carte du Journal (`Classique (carte du Journal)` + 16 gabarits partagés, rendu dans `blog/_card.php` : `_card` classique inchangée par défaut, sinon article rendu dans le gabarit dans sa cellule). Les deux sélecteurs offrent **17 choix** dont **Texte + images cadrées** (options cadre/taille). Le **volet gauche** du Journal liste chaque article avec deux niveaux cliquables **Principal** et **Détail** (les pilules au-dessus de l’aperçu sont supprimées) ; ★ La Une du plan ouvre le niveau Principal, les lignes du groupe le niveau Détail. Aperçus dédiés `post-preview` (`placement=featured|card|detail`) et aperçu fantôme par niveau ; liens **Voir la page article ↗**. `BlogService::presentListingArticle()` charge corps + galerie pour tout article dont le principal n’est pas `Classique` (Journal et « À lire aussi »).
- **Aperçu silencieux** : plus de curseur « sens interdit » ni de toast lors d’un clic sur un lien du menu dans l’iframe ; la navigation reste neutralisée (liens et formulaires) avec rechargement de secours si l’iframe change de page.
- **Source de l’article Journal dans le constructeur** : carte **Source de l’article** et bouton **Modifier le contenu de l’article** ouvrant l’éditeur HumHub complet dans une iframe (`/vitrine/admin/article-source?id=…`, vue `article_source.php` + layout dédié) ; après enregistrement, l’article et l’aperçu sont rafraîchis (`builder-refresh`) et le volet rouvert ; « Voir dans le fil ↗ » conservé.
- **Hub Vitrine** : logo CRPC retiré de la barre de hub ; onglets renommés **Constructeur**, **Bibliothèque éditoriale**, **Membres**, **Historique**, **Mots-clés, Projets**, **Réglage**, **Paramètres généraux Humhub** (défilement horizontal discret des onglets si la largeur manque).
- **Page Réglage restructurée** : onglets internes **Identité** (identité, logo, police des titres en sous-blocs), **Accueil des membres**, **Limites des membres**, **Présentations** (catalogue, boutons d’ordre ↑ / ↓), barre d’actions collante **Enregistrer les réglages / Voir la vitrine**, onglet actif conservé (`?tab=`, ancres `#vt-settings-*` reconnues).
- **Historique des médias clarifié** : légende des états en tête de tableau, colonne **Action** explicite ; une ligne publiée affiche un bouton **Réinitialiser** désactivé avec l’infobulle « Encore publié sur cette cible : réinitialisation impossible » au lieu du simple texte « Encore publié ».
- **Fil d’Ariane épuré** : suppression du pictogramme de profondeur et typographie unique pour toutes les cases (12 px, case courante bleue, y compris le titre de page du constructeur qui devient la case courante) ; suppression des grands titres redondants dans les en-têtes des modales (membre, volet source), l’`aria-labelledby` pointant sur la case courante.
- **Nettoyage CSS** : suppression de `builder-overlays.css`, des styles morts des anciens écrans Journal/Événements/container (`builder.css`, `event-posters.css`, `admin.css`) et des règles devenues inutilisées dans `builder-workspace.css`. Consolidation de `builder-workspace.css` : 216 sélecteurs dupliqués fusionnés en une règle unique par composant (835 → 550 lignes, rendu vérifié identique par comparaison des styles calculés).

### Bibliothèque de textes éditoriaux du Cercle
- Nouvelle table `vitrine_text` et onglet **Textes** dans le hub : bibliothèque de textes propres au Cercle (titre, sur-titre, contenu riche HumHub, image de couverture optionnelle), indépendante des espaces HumHub.
- Nouveau conteneur **Bloc éditorial (texte du Cercle)** dans le constructeur : sélection d’un texte de la bibliothèque, sur-titre/titre surchargeables, largeur et alignement ; le contenu est résolu en direct (modifier un texte met à jour les pages qui l’utilisent sans les republier).
- Page **À propos** migrée automatiquement vers un texte « À propos du Cercle » (reprise du contenu existant sans ressaisie) et republiée ; le conteneur Photos est conservé.
- Images et fichiers du rich text : attachement HumHub automatique (`RichText::postProcess`) et service public via `/vitrine/media/text-file/<id>`.
- Suppression d’un texte bloquée s’il est encore utilisé par une page.

### Hub d’administration Vitrine & Galeries
- Point d’entrée unique **Administration → Vitrine & Galeries** avec sept onglets communs : **Pages**, **Textes**, **Membres**, **Médias**, **Galeries**, **Réglages**, **HumHub**.
- Onglet **Galeries** : liste des espaces avec état GalleryPlus, nombre de galeries et de photos, et liens directs vers Réglages, Mots-clés, Projets et Gérer l’espace.
- Onglet **HumHub** : raccourcis vers Utilisateurs, Champs du profil, Espaces, Modules et Paramètres HumHub.
- Réglages : liens d’ancrage internes **Identité**, **Accueil & limites**, **Présentations** sur une seule page et un seul enregistrement.
- Suppression des liens redondants dans les barres d’outils et des entrées « Constructeur Vitrine » des menus du haut et des espaces ; seul le menu Administration expose l’entrée du hub (les URLs existantes restent valides).

### Identité du site : logo et police des titres
- Réglages `/vitrine/config` enrichis : upload d’un **logo du club** (PNG/JPG/WebP, 2 Mo max) avec aperçu et retrait, position **Sans logo** (défaut) / **Logo avant le nom** / **Logo après le nom** dans l’en-tête public.
- **Police des titres** configurable pour tout le site public : Palatino Linotype (défaut), Georgia, Cormorant Garamond 300/400, Playfair Display, Libre Baskerville, Montserrat Light, Plus Jakarta Sans 300/400. Polices webfont auto-hébergées en WOFF2 dans le module (aucune requête Google Fonts), une seule famille téléchargée selon le choix ; aperçu live dans les réglages.
- Logo servi par `/vitrine/media/brand-logo` (cache public, remplacement/retrait nettoie l’ancien fichier) ; les blocs membres suivent aussi la police choisie, avec repli Palatino en aperçu admin.

### Journal, événements et constructeur
- Journal alimenté en direct par les posts du fil HumHub tagués **Article Vitrine** par un administrateur ; tag réservé aux admins, post publié et de visibilité publique requis.
- Case **Article Vitrine** dans le formulaire d’édition d’un post (admin), appliquée immédiatement avec confirmation ; badge discret et lien vers le constructeur sur les posts tagués dans le fil.
- Suppression des écrans admin d’édition directe des articles (`vitrine_article` conservé en archive) ; textes et photos gérés dans le fil, mise en page réglée dans le constructeur Journal avec aperçu live.
- Constructeur Événements historique (reprise complète dans le volet Agenda du constructeur unifié) : historique replié (événements publiés/annulés visibles), candidats à venir triés par date, réservation cochée jusqu’à la publication, retrait/republication, panneaux Voir/Modifier et ouverture dans le Calendrier.
- Constructeur Journal historique (reprise complète dans le volet Journal du constructeur unifié) : lignes dépliables, illustration et autres photos jointes, catégorie, slug, largeur « À la une », aperçu live, ouverture dans le fil et retrait AJAX du tag.
- `PageChangeService` : détection des modifications non publiées (page, conteneurs, événements, photos, séries membres) et date du plus ancien changement sur les listes et formulaires admin.
- Alignement des champs Présentation/commentaire partagé et curseur « Largeur de la colonne texte » ; correction du mode Texte + images (grille adaptative qui remplit la colonne média).
- Libellés simplifiés (aide du constructeur Journal/Agenda, « Ouvrir dans le Calendrier », « Voir/Modifier », suppression des liens Aperçu/Voir sur la liste des pages, position du texte « À gauche »/« À droite »).

### Découpage JS
- Extraction du composeur de photos (≈ 67 Ko) vers `resources/js/vitrine-composer.js`, chargé par `VitrineComposerAsset` uniquement sur les écrans qui rendent le composeur (séries membre/admin).
- Extraction des interactions constructeur/administration (≈ 55 Ko) vers `resources/js/vitrine-admin.js`, chargé par `VitrineAsset` (pages HumHub) mais jamais par le site public.
- `vitrine.js` (≈ 52 Ko) devient le noyau public/partagé et expose `VitrineRuntime` + un mécanisme d’initialiseurs externes rejoué après Pjax/bfcache.
- Mesure Playwright avant/après (`tests/e2e/perf`) : JS public décodé 170 Ko → 52 Ko (−69 %), transféré 27 Ko → 9 Ko ; TBT article (CPU ×4) 177 ms → 0 ms ; ScriptDuration stables ou en baisse. Constructeurs admin sans composeur : −63 Ko décodés.

### Réseaux des membres alignés sur HumHub
- Les réseaux standards (site web, Facebook, LinkedIn, Instagram, Xing, YouTube, Vimeo, TikTok, Twitter, Mastodon) sont lus depuis le profil HumHub de l’utilisateur ; Vitrine ne les duplique plus et affiche un lien vers le profil HumHub pour les modifier.
- Nouvelle table `vitrine_member_link` pour les liens supplémentaires (Flickr, Behance, portfolio…) avec validation d’URL, dédoublonnage et ajout/suppression dynamique dans les formulaires membre/admin.
- L’e-mail de contact n’est plus stocké dans Vitrine : le formulaire de contact résout en privé `user.email` (jamais exposé dans le HTML public).
- Migration `m261228_040000_vitrine_member_hub_links` : reprise des anciennes valeurs vers le profil HumHub si vide, conversion Behance/Flickr en liens supplémentaires, suppression des colonnes dupliquées ; les anciens snapshots publiés restent lisibles via un fallback.
- Snapshots membres : les liens (réseaux HumHub + extras) sont figés à la validation ; `PageChangeService` détecte les modifications.
- Membre déjà publié : bouton « Republier la présentation » dans la fiche admin (mis en avant lorsqu’il y a des modifications en attente) ; chaque republication crée une nouvelle présentation publiée et conserve l’ancienne dans l’historique.
- `PageChangeService` compare les liens membres par libellé et URL uniquement : la recréation des liens supplémentaires à l’enregistrement du profil ne déclenche plus de faux « profil modifié ».
- Page membre publique : suppression du lien redondant « Vitrine » à droite de « ← Tous les membres » (l’accueil reste accessible par le logo et le menu de l’en-tête).

### Filtres
- Filtre GaleriePlus « Vitrine » : icône `fa-camera` (comme l’entrée de menu Vitrine), distincte des filtres « Couleur » et « Planche ».

### Performances front
- Attribut `decoding="async"` ajouté aux images restantes (événements, portraits et pages membres, vignettes du constructeur et de l’administration, composeur de photos), en complément de `loading="lazy"`.

### Qualité — Organisation des CSS
- Découpage de `resources/css/vitrine.css` (5 237 lignes) en 16 feuilles par domaine, concaténées dans l’ordre d’origine (aucune règle modifiée, aucun changement de rendu).
- `VitrineAsset` charge les 16 feuilles dans l’ordre ; `views/layouts/public.php` ne charge que les 9 feuilles utiles au site public (version par fichier).
- Stabilité Playwright : nouvelle tentative de connexion admin si l’étape mot de passe rebondit sur l’étape utilisateur (course de session).

### Qualité — Lot 2 (tests automatisés)
- Ajout d’un harnais PHPUnit exécutable dans l’environnement HumHub (`tests/`).
- Lot T1 : tests unitaires sans base pour `GalleryPresentation` (15 modes, alias, normalisation, options) et `PostPresentation` (présentation, largeur à la une, catégories).
- Lot T2 : harnais d’intégration isolé sur base de test `humhub_test` (transactions annulées, refus de `humhub_dev`) et tests `PostTagService`, `BlogService`, `MediaUsageService`, `PageChangeService`.
- Lot T3 : tests de permissions (admin/membre/invité), de la case/badge Article Vitrine réservés aux admins, de l’inéligibilité des brouillons et de la protection `ManageSettings` du contrôleur admin.
- Lot T4 : recette navigateur documentée (`tests/ACCEPTANCE.md`) — pages publiques, constructeurs, dialogues intégrés, modal source, édition de post et rejeu Pjax.
- Lot T4 automatisé : harnais Playwright headless dans `tests/e2e/` (desktop + mobile, pages publiques et parcours admin en lecture seule ; scénario d’écriture isolé optionnel).
- Complément T4 avant refactoring CSS : smoke tests Playwright pour les blocs galerie/Agenda de l’accueil (lightbox) et la page membre (séries + dialogue de série) en desktop et mobile.

### Qualité — Lot 1
- Correction des chaînes françaises mal encodées dans `resources/js/vitrine.js` (accents, ponctuation, messages de statut).
- Suppression de code mort : ancien sélecteur de photos de série (`_series_photo_picker.php`, styles et JS associés) et anciens styles/JS de sélecteur d’apparence devenus inutilisés.
- Nettoyage d’imports PHP non utilisés.
- Ajout du `README.md`, de ce `CHANGELOG.md` et d’une CI GitHub Actions minimale (lint PHP et syntaxe JS).
- Décision documentée : `vitrine_member_profile.default_series_display` reste en base pour compatibilité mais n’est plus utilisée.

## [0.1.0] — 2026-12-27

- Site public Vitrine : pages composables, Journal, membres, événements, contact.
- 15 présentations photographiques partagées et catalogue configurable (ordre, descriptions).
- Composeur de photos unique avec aperçu fidèle, drag & drop, limites et options par présentation.
- Mode Texte + images, Récit vertical / Plein écran, Visionneuse directe, Pile organique, Livre éditorial.
- Registre `vitrine_media_usage` : tags Photo Vitrine, réservations, publications, retraits, historique et filtres.
- Espace membre : profils, apparence, séries, validation/publication et historique des présentations.
- Suppression de la notion de style par défaut des séries ; migration des séries existantes vers leur style effectif.
- Dialogues de confirmation intégrés (aucun dialogue natif navigateur).
- Initialisation JavaScript compatible Pjax et bfcache.
