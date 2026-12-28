# Vitrine

Module HumHub 1.19 de site vitrine public alimenté par les contenus et les photos HumHub / GalleryPlus.

## Fonctionnalités principales

- Pages éditoriales composables (texte, galeries, événements, membres, Journal) avec brouillon, aperçu et publication par snapshots.
- Identité du site réglable (`/vitrine/config`) : titre/sous-titre, logo du club avant ou après le nom (ou sans logo), police des titres parmi une liste de polices système et webfonts auto-hébergées.
- Journal : les articles sont des posts du fil HumHub tagués **Article Vitrine** par un administrateur (case à cocher dans l’édition du post, appliquée immédiatement). Le texte et les photos se gèrent dans le fil ; la mise en page (présentation, couverture, catégorie, slug, options) se règle dans le constructeur.
- Espace membre : profils, apparence, séries photographiques, soumission et validation administrateur. Les réseaux standards viennent du profil HumHub ; Vitrine ne stocke que les liens supplémentaires (`vitrine_member_link`) et lit l’e-mail de contact en privé depuis `user.email`.
- Page publique membres : cartes, séries, dialogues de lecture, contact membre.
- Événements : événements du calendrier HumHub tagués **Vitrine** par un administrateur, avec historique replié et candidats à venir dans le constructeur ; posters, fichiers et documents.
- Suivi des modifications non publiées : comparaison entre les sources live et le dernier snapshot publié (page, conteneurs, événements, photos, séries membres) avec date du plus ancien changement.
- 15 présentations photographiques partagées entre les pages, les séries membres et le Journal :
  Ligne classique, Carrousel, Mosaïque, Grille, Papier calque (lignes et grille), Pellicule, Polaroid, Éventail,
  Texte + images, Éditorial / Bento, Récit vertical / Plein écran, Visionneuse directe, Pile organique, Livre éditorial.
- Catalogue de présentations configurable par l’administrateur : ordre des listes et textes d’aide.
- Registre central `vitrine_media_usage` : tag « Photo Vitrine », réservation en brouillon, publication, retrait (< 24 h libéré / ≥ 24 h définitif), historique et réinitialisation admin.
- Historique médias filtrable (auteur, galerie, état, cible, dates de publication).

## Architecture

- `components/` : logique métier (`PageBuilder`, `BlogService`, `MemberService`, `MediaUsageService`, `GalleryPhotoService`, `GalleryPresentation`, `EventTagService`, `CalendarEventService`, `CandidatePhotoService`, `BrandService`, `VitrineAccess`).
- `controllers/` : site public, pages, Journal, membres, médias, contact, espace membre, administration et configuration.
- `models/` : ActiveRecord et modèles de formulaire.
- `views/` : vues publiques et administration ; rendu photo partagé `_gallery_media.php` ; composeur `widgets/views/photo-composer.php` ; champs d’options `_presentation_option_fields.php`.
- `widgets/PhotoComposer.php` : composeur unique photos + aperçu pour pages, séries et articles.
- `resources/js/vitrine.js` : noyau public/partagé (lightbox, présentations, dialogues, pages membres, Pjax).
- `resources/js/vitrine-admin.js` : interactions constructeur/administration (événements, Journal, tri, catalogue, champs calendrier), chargé par `VitrineAsset` uniquement côté pages HumHub.
- `resources/js/vitrine-composer.js` : composeur de photos, chargé uniquement par `VitrineComposerAsset` sur les écrans qui l’affichent (constructeur Galerie, séries membre/admin).
- `resources/css/` : feuilles découpées par domaine, chargées dans l’ordre d’origine par `VitrineAsset` :
  - site public : `brand-fonts.css` (déclarations `@font-face` auto-hébergées dans `resources/fonts/`), `public-base.css`, `presentations.css`, `events.css`, `lightbox.css`, `member-blocks.css`, `member-area.css`, `member-pages.css`, `event-posters.css`, `journal.css` (seules ces feuilles sont chargées par `views/layouts/public.php`) ;
  - construction, espace membre et administration : `admin.css`, `builder.css`, `admin-media.css`, `composer.css`, `shared-controls.css`, `feed.css`, `builder-overlays.css`.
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
