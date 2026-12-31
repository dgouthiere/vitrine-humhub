<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineBuilderAsset;
use humhub\modules\vitrine\components\AdminHubService;
use humhub\modules\vitrine\components\BuilderService;
use humhub\modules\vitrine\models\Page;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $page Page */
/* @var $builderData array<string, mixed> */

VitrineBuilderAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$json = Json::encode($builderData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$pageInfo = $builderData['page'];
$tabs = AdminHubService::tabs();
$settingsUrl = Url::to(['/vitrine/admin/edit', 'id' => (int)$page->id]);
$publishUrl = Url::to(['/vitrine/admin/publish', 'id' => (int)$page->id]);
?>
<div class="vtb-app" id="vtb-app" data-vtb-app>
    <script type="application/json" id="vtb-bootstrap"><?= $json ?></script>

    <?= $this->render('_vtb_hub_bar', ['activeTab' => 'pages']) ?>

    <header class="vtb-topbar">
        <div class="vtb-topbar-left">
            <?= $this->render('@vitrine/views/_workbench_crumbs', ['crumbs' => [
                ['label' => 'Vitrine', 'url' => Url::to(['/vitrine/admin/index'])],
                ['label' => (string)$pageInfo['title'], 'current' => true, 'id' => 'vtb-page-title', 'tag' => 'h1', 'class' => 'vtb-page-crumb'],
            ]]) ?>
            <div class="vtb-title-block">
                <div class="vtb-title-row">
                    <span class="vtb-status-pill pending" id="vtb-status-pill"><i></i><span id="vtb-status-label"><?= Html::encode((string)$pageInfo['status_label']) ?></span></span>
                </div>
            </div>
        </div>
        <div class="vtb-topbar-right">
            <span class="vtb-save-state" id="vtb-save-state" role="status" aria-live="polite" hidden></span>
            <button type="button" class="vtb-btn vtb-btn-ghost" data-vtb-action="open-page-settings">Réglages de la page</button>
            <form method="post" action="<?= Html::encode($publishUrl) ?>" class="vtb-publish-form" id="vtb-publish-form">
                <?= $csrf ?>
                <button type="submit" class="vtb-btn vtb-btn-primary" id="vtb-publish-btn"<?= $page->isPublished() ? ' hidden' : '' ?>><?= $page->isPublished() ? 'Republier la page' : 'Publier la page' ?></button>
            </form>
        </div>
    </header>

    <main class="vtb-workspace">
        <aside class="vtb-panel vtb-plan-panel" aria-label="Plan de la page">
            <div class="vtb-plan-scroll" id="vtb-plan-scroll">
                <div class="vtb-page-sheet" id="vtb-plan-sheet"></div>
            </div>
            <div class="vtb-plan-foot">
                <button type="button" class="vtb-add-section-btn" data-vtb-action="open-add" data-after-id="0" data-index="end"><span class="vtb-plus">+</span> Ajouter une section</button>
            </div>
        </aside>

        <section class="vtb-stage-panel" aria-label="Aperçu de la page">
            <div class="vtb-stage-toolbar">
                <div class="vtb-stage-tools">
                    <div class="vtb-mode-switch" role="group" aria-label="Mode d’édition de l’aperçu">
                        <button type="button" class="vtb-mode-btn is-active" data-vtb-mode="edit" aria-pressed="true">Édition</button>
                        <button type="button" class="vtb-mode-btn" data-vtb-mode="preview" aria-pressed="false">Aperçu</button>
                    </div>
                    <div class="vtb-mode-switch" role="group" aria-label="Format de l’aperçu">
                        <button type="button" class="vtb-mode-btn" data-vtb-mode="desktop" aria-pressed="false" title="Bureau à l’échelle — rendu 1280 px">Bureau</button>
                        <button type="button" class="vtb-mode-btn" data-vtb-mode="mobile" aria-pressed="false">Mobile</button>
                    </div>
                    <span class="vtb-desktop-scale" id="vtb-desktop-scale" hidden></span>
                </div>
            </div>
            <div class="vtb-stage-scroll" id="vtb-stage-scroll">
                <div class="vtb-preview-wrap" id="vtb-preview-wrap">
                    <div class="vtb-preview-shell format-desktop" id="vtb-preview-shell">
                        <iframe id="vtb-preview-frame" class="vtb-preview-frame" title="Aperçu du brouillon de la page" src="<?= Html::encode($builderData['urls']['preview']) ?>"></iframe>
                        <div class="vtb-preview-loader" id="vtb-preview-loader" hidden><span></span></div>
                    </div>
                </div>
            </div>
        </section>

        <aside class="vtb-inspector" id="vtb-inspector" aria-label="Inspecteur de la section sélectionnée"></aside>
    </main>

    <!-- Ajout de section -->
    <div class="vtb-modal-backdrop" id="vtb-add-modal" hidden>
        <div id="vtb-add-content"></div>
    </div>

    <!-- Volet « Modifier la source » -->
    <div class="vtb-modal-backdrop" id="vtb-source-modal" hidden>
        <div id="vtb-source-content"></div>
    </div>

    <!-- Fiche membre ouverte depuis l'index du plan -->
    <div class="vtb-modal-backdrop" id="vtb-member-modal" hidden>
        <div class="vtb-modal vtb-member-modal" role="dialog" aria-modal="true" aria-labelledby="vtb-member-modal-title">
            <div class="vtb-modal-head">
                <div class="vtb-member-modal-head-main">
                    <div id="vtb-member-crumbs"></div>
                    <div class="vtb-modal-sub" id="vtb-member-modal-sub">Sous-section du bloc Membres</div>
                </div>
                <button type="button" class="vtb-modal-close" data-vtb-action="close-member-modal" aria-label="Fermer">×</button>
            </div>
            <div class="vtb-member-frame-wrap">
                <div class="vtb-member-loading" id="vtb-member-loading">
                    <span class="vtb-member-spinner" aria-hidden="true"></span>
                    <span>Chargement de la fiche…</span>
                </div>
                <div class="vtb-member-error" id="vtb-member-error" hidden>
                    <p>La fiche membre n’a pas pu être chargée.</p>
                    <div class="vtb-member-error-actions">
                        <button type="button" class="vtb-btn vtb-btn-primary" data-vtb-action="retry-member">Réessayer</button>
                        <button type="button" class="vtb-btn vtb-btn-ghost" data-vtb-action="close-member-modal">Fermer</button>
                    </div>
                </div>
                <iframe id="vtb-member-frame" class="vtb-member-frame" title="Fiche membre" hidden></iframe>
            </div>
        </div>
    </div>

    <!-- Source d'un article du Journal (formulaire d'édition HumHub) -->
    <div class="vtb-modal-backdrop" id="vtb-blog-source-modal" hidden>
        <div class="vtb-modal vtb-blog-source-modal" role="dialog" aria-modal="true" aria-labelledby="vtb-blog-source-title">
            <div class="vtb-modal-head">
                <div class="vtb-member-modal-head-main">
                    <h2 class="vtb-modal-title" id="vtb-blog-source-title">Modifier le contenu de l’article</h2>
                    <div class="vtb-modal-sub" id="vtb-blog-source-sub">Texte, photos et catégorie sont édités dans HumHub</div>
                </div>
                <button type="button" class="vtb-modal-close" data-vtb-action="close-blog-source" aria-label="Fermer">×</button>
            </div>
            <div class="vtb-blog-frame-wrap">
                <iframe id="vtb-blog-source-frame" class="vtb-blog-source-frame" title="Modifier l’article dans HumHub"></iframe>
            </div>
        </div>
    </div>

    <!-- Réglages de la page (formulaire existant) -->
    <div class="vtb-modal-backdrop" id="vtb-page-modal" hidden>
        <div class="vtb-modal vtb-page-modal" role="dialog" aria-modal="true" aria-labelledby="vtb-page-modal-title">
            <div class="vtb-modal-head">
                <div>
                    <h2 class="vtb-modal-title" id="vtb-page-modal-title">Réglages de la page</h2>
                    <div class="vtb-modal-sub">Informations, présence dans le menu et référencement.</div>
                </div>
                <button type="button" class="vtb-modal-close" data-vtb-close-modal="vtb-page-modal" aria-label="Fermer">×</button>
            </div>
            <form method="post" action="<?= Html::encode($settingsUrl) ?>">
                <?= $csrf ?>
                <div class="vtb-modal-body vtb-page-modal-body">
                    <?= $this->render('_page_form_fields', ['page' => $page]) ?>
                </div>
                <div class="vtb-modal-foot">
                    <span class="vtb-modal-note">Les réglages de page sont enregistrés immédiatement dans le brouillon.</span>
                    <div class="vtb-modal-actions">
                        <button type="button" class="vtb-btn vtb-btn-ghost" data-vtb-close-modal="vtb-page-modal">Annuler</button>
                        <button type="submit" class="vtb-btn vtb-btn-primary">Enregistrer les réglages</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="vtb-toasts" id="vtb-toasts" aria-live="polite" aria-atomic="false"></div>
</div>
