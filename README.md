# Vitrine

Module HumHub 1.19 de site vitrine public alimenté par les contenus et les photos HumHub / GalleryPlus.

## Fonctionnalités principales

- Pages éditoriales composables (texte, galeries, événements, membres, Journal) avec brouillon, aperçu et publication par snapshots.
- Journal : les articles sont des posts du fil HumHub tagués **Article Vitrine** par un administrateur (case à cocher dans l’édition du post, appliquée immédiatement). Le texte et les photos se gèrent dans le fil ; la mise en page (présentation, couverture, catégorie, slug, options) se règle dans le constructeur.
- Espace membre : profils, apparence, séries photographiques, soumission et validation administrateur.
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

- `components/` : logique métier (`PageBuilder`, `BlogService`, `MemberService`, `MediaUsageService`, `GalleryPhotoService`, `GalleryPresentation`, `EventTagService`, `CalendarEventService`, `CandidatePhotoService`, `VitrineAccess`).
- `controllers/` : site public, pages, Journal, membres, médias, contact, espace membre, administration et configuration.
- `models/` : ActiveRecord et modèles de formulaire.
- `views/` : vues publiques et administration ; rendu photo partagé `_gallery_media.php` ; composeur `widgets/views/photo-composer.php` ; champs d’options `_presentation_option_fields.php`.
- `widgets/PhotoComposer.php` : composeur unique photos + aperçu pour pages, séries et articles.
- `resources/js/vitrine.js` : interactions front (composeur, présentations, dialogues, Pjax, administration).
- `resources/css/vitrine.css` : styles public et administration.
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
- Les tests sont actuellement manuels (voir la synthèse technique et le guide utilisateur) ; une base de tests automatisés est prévue au Lot 2 du plan qualité.

## Notes de compatibilité

- L’alias de mode `mosaic` est accepté et normalisé en `masonry`.
- La colonne `vitrine_member_profile.default_series_display` est conservée en base pour compatibilité historique mais n’est plus utilisée par les écrans ni par la sauvegarde des séries. Le style est désormais toujours porté par la série elle-même (défaut interne : Ligne classique).
- Les snapshots publiés (pages et présentations membres) figent les choix éditoriaux ; les images restent résolues via GalleryPlus et le registre d’usage.

## Documentation

- `CHANGELOG.md` : historique des évolutions.
- Document de synthèse technique et checklists : `Vitrine_GalleryPlus_Synthese_Technique.docx` (hors dépôt).
