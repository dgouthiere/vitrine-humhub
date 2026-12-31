# Tests automatisés — Vitrine

Les tests PHPUnit s’exécutent dans l’environnement HumHub (le dossier `protected` fournit Yii et l’autoload). Le dossier `protected` est détecté automatiquement quand le module est dans `protected/modules/vitrine` ; sinon définir `HUMHUB_PROTECTED`.

## Tests unitaires (sans base)

Commande dans le conteneur HumHub :

```bash
docker exec humhub-dev-app-1 sh -c 'cd /var/www/html/protected/modules/vitrine && /var/www/html/protected/vendor/bin/phpunit -c tests/phpunit.unit.xml'
```

Ils couvrent `GalleryPresentation` (15 modes, alias `mosaic`, normalisations, options) et `PostPresentation` (présentation, largeur « À la une », catégories).

## Tests d’intégration (base dédiée `humhub_test`)

Ils ne touchent **jamais** `humhub_dev` : le bootstrap refuse toute DSN contenant `humhub_dev`, chaque test s’exécute dans une transaction annulée à la fin.

Créer la base de test locale à partir d’une base HumHub déjà migrée (exemple développement) :

```bash
docker exec humhub-dev-db-1 mysql -uroot -p -e "DROP DATABASE IF EXISTS humhub_test; CREATE DATABASE humhub_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON humhub_test.* TO 'humhub'@'%'; FLUSH PRIVILEGES;"
docker exec humhub-dev-db-1 sh -c 'mysqldump -uroot -p humhub_dev | mysql -uroot -p humhub_test'
```

Variables optionnelles : `VITRINE_TEST_DSN`, `VITRINE_TEST_DB_USER`, `VITRINE_TEST_DB_PASSWORD` (par défaut `mysql:host=db;dbname=humhub_test`, `humhub`, `humhub_dev_password`).

Lancer les tests :

```bash
docker exec humhub-dev-app-1 sh -c 'cd /var/www/html/protected/modules/vitrine && /var/www/html/protected/vendor/bin/phpunit -c tests/phpunit.integration.xml'
```

Lots couverts :

- **T1** (unitaire) : catalogue et normalisations des présentations ; liens membres (fusion/dédoublonnage, validation des liens supplémentaires, fallback anciens snapshots) ; identité du site (`BrandService` : polices, positions du logo, validation d’upload ; `AdminHubService` : onglets et onglet actif du hub).
- **T2** (intégration) : `PostTagService` (éligibilité, tag/retrait/re-tag, slug unique, présentation par défaut), `BlogService` (résolution live, titre, lecture, illustration), `MediaUsageService` (réservation sans expiration, publication, fenêtre de correction 24 h, historique consommé, retrait de tag), `PageChangeService` (modifications page/conteneurs, date du plus ancien changement, absence de faux positif), `MemberRepublishTest` (liens supplémentaires recréés sans faux positif, republication d’un membre publié avec les réseaux HumHub courants), `MemberAlphabeticalOrderTest` (tri public nom puis prénom, ordre du hub conservé côté admin, cartes, noms, index du constructeur et URL de retour), `MemberPresentationRestoreTest` (résumé des snapshots publiés, restauration d’une version dans le brouillon avec ordre des séries et sans modifier l’historique publié), `BuilderBlogTest` (données du volet Journal : articles, options de présentation, métadonnées par article), `BuilderEventTest` (données enrichies du volet Agenda : événements publiés/candidats, médias, réglages par événement et routes du constructeur), `TextLibraryIntegrationTest` (rendu rich text, résolution d’un bloc éditorial, usage par page, attachement et réécriture des fichiers).
- **T3** : permissions (`VitrineAccess`, compte admin/membre/invité), case et badge Article Vitrine réservés aux admins, brouillon non éligible, protection `ManageSettings` du contrôleur admin et visibilité publique conditionnée à l’éligibilité.
- **T4** : recette navigateur (pages publiques, constructeurs, dialogues intégrés, modal source, édition de post, Pjax) documentée dans `tests/ACCEPTANCE.md` et automatisée avec Playwright dans `tests/e2e/` (voir `tests/e2e/README.md`).
