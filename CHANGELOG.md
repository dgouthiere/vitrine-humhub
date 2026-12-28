# Changelog — Vitrine

Toutes les évolutions notables du module Vitrine sont consignées dans ce fichier.

## [Non publié]

### Identité du site : logo et police des titres
- Réglages `/vitrine/config` enrichis : upload d’un **logo du club** (PNG/JPG/WebP, 2 Mo max) avec aperçu et retrait, position **Sans logo** (défaut) / **Logo avant le nom** / **Logo après le nom** dans l’en-tête public.
- **Police des titres** configurable pour tout le site public : Palatino Linotype (défaut), Georgia, Cormorant Garamond 300/400, Playfair Display, Libre Baskerville, Montserrat Light, Plus Jakarta Sans 300/400. Polices webfont auto-hébergées en WOFF2 dans le module (aucune requête Google Fonts), une seule famille téléchargée selon le choix ; aperçu live dans les réglages.
- Logo servi par `/vitrine/media/brand-logo` (cache public, remplacement/retrait nettoie l’ancien fichier) ; les blocs membres suivent aussi la police choisie, avec repli Palatino en aperçu admin.

### Journal, événements et constructeur
- Journal alimenté en direct par les posts du fil HumHub tagués **Article Vitrine** par un administrateur ; tag réservé aux admins, post publié et de visibilité publique requis.
- Case **Article Vitrine** dans le formulaire d’édition d’un post (admin), appliquée immédiatement avec confirmation ; badge discret et lien vers le constructeur sur les posts tagués dans le fil.
- Suppression des écrans admin d’édition directe des articles (`vitrine_article` conservé en archive) ; textes et photos gérés dans le fil, mise en page réglée dans le constructeur Journal avec aperçu live.
- Constructeur Événements : historique replié (événements publiés/annulés visibles), candidats à venir triés par date, réservation cochée jusqu’à la publication, retrait/republication, panneaux Voir/Modifier et ouverture dans le Calendrier.
- Constructeur Journal : lignes dépliables, illustration et autres photos jointes, catégorie, slug, largeur « À la une », aperçu live, ouverture dans le fil et retrait AJAX du tag.
- `PageChangeService` : détection des modifications non publiées (page, conteneurs, événements, photos, séries membres) et date du plus ancien changement sur les listes et formulaires admin.
- Auto-refresh du constructeur Événements (polling 30 s onglet visible, focus/visibilitychange) via `container-status`.
- Alignement des champs Présentation/commentaire partagé et curseur « Largeur de la colonne texte » ; correction du mode Texte + images (grille adaptative qui remplit la colonne média).
- Libellés simplifiés (aide du constructeur Journal/Agenda, « Ouvrir dans le Calendrier », « Voir/Modifier », suppression des liens Aperçu/Voir sur la liste des pages, position du texte « À gauche »/« À droite »).

### Découpage JS
- Extraction du composeur de photos (≈ 67 Ko) vers `resources/js/vitrine-composer.js`, chargé par `VitrineComposerAsset` uniquement sur les écrans qui rendent le composeur (galerie du constructeur, séries membre/admin).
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
