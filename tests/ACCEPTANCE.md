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
| Journal (`edit?id=2`) | Plan : **★ La Une** (1ᵉʳ article, niveau Principal) + **Articles du Journal (N−1)** (autres articles, niveau Détail) ; volet : badge **★ La Une**, volet gauche avec niveaux **Principal** / **Détail** pour chaque article (sans pilules), 17 gabarits par niveau (vignette `featured_classic` pour l’encart Une, `card_classic` pour la carte du Journal, `blog_classic` pour le détail), options cadre/taille, aperçu encart / carte / page article, lien **Voir la page article**, carte **Source de l’article** ouvrant l’éditeur HumHub en iframe, lien **Voir dans le fil**, retrait avec confirmation interne |
| Vignettes Classique | Journal : texte puis galerie empilés ; Agenda : visuel encadré + texte (`event_classic`) |
| Gabarit cadré | `Texte + images cadrées` : 16ᵉ gabarit partagé, cadres `.vt-frame-gallery__frame` (Auto / Paysage 4:3 / Carré 1:1 / Portrait 3:4), **taille de l’image dans le cadre** 30–100 % (`--vt-frame-scale`, data-`frame-scale`), images entières `object-fit: contain`, cadre Auto épousant le ratio réel de l’image ; contrôles dans l’inspecteur, les volets Journal/Agenda et les formulaires de série ; vérifié via l’aperçu de conteneur, le volet article et le composeur |
| Aperçu silencieux | Clic sur un lien du menu dans l’aperçu : URL d’iframe inchangée, aucun toast, curseur normal |
| Agenda (`edit?id=3`) | Index repliable **Événements de l’Agenda**, volet **Gérer les événements**, événements publiés / candidats, présentation + aperçu vivant, lien **Ouvrir dans le Calendrier**, retrait / annulation avec confirmation interne |
| Éditorial (`edit?id=4`) | Bloc éditorial résolu en direct, textes de section titre / sous-titre, aucune carte Options avancées |
| Galerie (`edit?id=1`) | 16 gabarits photo (dont **Texte + images cadrées**), volet source trois zones (sélection / aperçu réel de la section / disponibles) |
| Style constructeur | Conformité HumHub : base 14 px, métadonnées 12 px, accent bleu, aucun texte visible sous 12 px, aucun bloc **Aide** repliable |
| Barre du constructeur | Retour **Pages**, titre + pilule d’état + icône de page publiée, bouton Publier masqué à jour ; pas de slug, pas de titre / compteur de plan, pas de libellé « Aperçu » ; paires Édition / Aperçu et Bureau / Mobile indépendantes avec toujours un bouton actif bleu dans chacune (ex. Édition + Bureau, Édition + Mobile, Aperçu + Mobile) ; échelle en texte secondaire `1280 px · xx %` en Bureau |
| Racine Vitrine | `/vitrine/admin` dans la coquille du constructeur : barre de hub (Pages actif), fil d’Ariane `Vitrine`, liste des pages ; **Modifier** ouvre `Vitrine › Page` |
| Modales Journal / Agenda / Photos | Composant 3 zones **1440 px × 90 %** de la hauteur : liste à gauche, aperçu central (fantôme au survol), gabarits / réglages à droite ; fil d’Ariane cliquable |
| Inspecteur | Sans en-tête ni action de structure ; une seule carte Contenu (Titre + Sous-titre pour Membres), puis Mise en page ; largeur Étroit / Normal / Large ; texte : Contenu (Sur-titre, Titre, Texte, Boutons) puis Mise en page, sans volet source ; Photos : Contenu (Titre, Sous-titre, Gérer les photos), Mise en page (15 gabarits), Réglages |
| Aperçu et enregistrement | Indicateur `Enregistré · HH:MM` après saisie ; mode Aperçu en lecture seule (message, aucun champ, actions et insertion masquées) ; liens du menu neutralisés dans l’iframe (Édition et Aperçu) ; pas d’icône d’ouverture de la page publiée |
| Sous-titre Photos | Mention « Affiché sous le titre de la section » (Mosaïque et autres), « Texte d’interlude » (Éditorial / Bento), « Texte latéral » (Texte + images) |
| Plan de la page | Actions Monter / Descendre / Dupliquer / Supprimer sur le bloc sélectionné ou survolé ; après un déplacement, le bloc reste sélectionné et Monter redevient actif ; fil d’Ariane sans pictogramme, cases homogènes 12 px |
| Largeurs | Étroit 820 px, Normal 1120 px, Large 2200 px ; écart Normal / Large visible en mode Bureau 1280 px, pas de débordement mobile |
| Fiche membre en modale | Modale 1440 px × 90 %, iframe `embed=1`, volet 3 zones : membres à gauche, aperçu public central à la demande, onglets Profil / Séries / Apparence / Historique à droite ; la ligne **Actuelle** n’a aucun bouton, les versions antérieures proposent **Voir cette version** et **Restaurer** ; série en volet 3 zones (séries à gauche, aperçu central, onglets Présentation / Photos à droite) avec fantôme immédiat |
| Anciens écrans | `/vitrine/admin/container?id=7` répond 404 ; `edit?id=4&classic=1` redirige vers `edit?id=4` ; aucun lien Édition complète |
| Initialisation JS | `vtPjaxBound` et `vtPostTagDelegated` actifs ; déclenchement manuel de `pjax:success` sans erreur |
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
