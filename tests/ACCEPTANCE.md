# Recette navigateur — Vitrine (T4)

Recette exécutée dans le navigateur intégré sur l’environnement de développement (`http://127.0.0.1:8081`, base `humhub_dev`), le 28/12/2026. Aucune donnée n’a été modifiée (confirmations annulées, aucun enregistrement).

Les parcours ci-dessous sont désormais rejouables automatiquement en headless avec Playwright : voir `tests/e2e/README.md` (`public-desktop`, `public-mobile`, `admin-desktop` en lecture seule ; scénario d’écriture sur base isolée activé par `VITRINE_E2E_WRITES=1`).

Complément T4 (avant découpage CSS) : tests Playwright ajoutés pour les blocs galerie + Agenda de l’accueil avec lightbox, et la page membre avec ouverture/fermeture du dialogue de série (desktop et mobile).

## Pages publiques

| Contrôle | Résultat |
|---|---|
| `/vitrine` — accueil | OK, titre et contenu chargés, aucune image cassée visible (le compteur « cassé » venait uniquement de l’image vide du dialogue lightbox), pas de débordement horizontal |
| `/vitrine/page?slug=journal` — Journal | OK, cartes et images chargées |
| `/vitrine/journal/expo-doisneau` — article | OK, images du post chargées via `/vitrine/media/post-file`, aucune erreur console |
| `/vitrine/membres` | OK, liste des membres rendue, aucune erreur console |
| Console navigateur | Aucune erreur sur les 4 pages |

## Constructeurs (admin)

| Contrôle | Résultat |
|---|---|
| Journal (`container?id=19`) | 2 lignes publiées, panneau **Modifier** dépliable, champ Présentation + commentaire de même hauteur |
| Journal — dialogue de retrait | Le bouton **Retirer** ouvre le dialogue intégré `dialog.vt-confirm-dialog`, **Annuler** referme et conserve la ligne |
| Journal — modal source | **Ouvrir dans le fil** ouvre `dialog.vt-source-modal`, **Fermer** referme correctement |
| Événements (`container?id=6`) | 2 lignes d’historique, panneau **Modifier** dépliable, Présentation + commentaire alignés |
| Galerie (`container?id=2`) | Présentation + commentaire alignés, formulaire présent |
| Initialisation JS | `vtPjaxBound`, `vtPostJournalBound`, `vtPostTagDelegated` actifs ; déclenchement manuel de `pjax:success` sans erreur |
| Console navigateur | Aucune erreur console sur les constructeurs |

## Édition d’un post (fil HumHub)

| Contrôle | Résultat |
|---|---|
| Post 16 dans `/s/galerie-test/` | Formulaire d’édition ouvert, case **Article Vitrine** présente et active |
| Clic sur la case | Dialogue intégré « Publier sur la Vitrine » affiché (aucun `confirm()` natif) |
| Annuler | Case remise à son état initial (décochée), aucun appel d’écriture effectué |
| Layout modal | Pas de débordement horizontal |

## Reste à vérifier visuellement (hors navigateur piloté)

- Largeurs mobiles réelles (< 576 px) et tablette.
- Navigation Pjax complète entre plusieurs espaces HumHub successifs (le binding Pjax et le rejeu des initialiseurs ont été vérifiés).
- Test lecteur d’écran / clavier complet.
