<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\components\BrandService;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\models\SettingsForm;
use humhub\modules\vitrine\Module;
use yii\helpers\Url;

/* @var $model SettingsForm */
/* @var $spaces \humhub\modules\space\models\Space[] */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$module = Yii::$app->getModule('vitrine');
$currentLogoUrl = $module instanceof Module ? $module->getBrandLogoUrl() : null;
$fontOptions = BrandService::fontOptions();
$selectedFont = array_key_exists((string)$model->brandFont, $fontOptions) ? (string)$model->brandFont : BrandService::FONT_DEFAULT;
$configTabs = [
    'identite' => 'Identité',
    'accueil' => 'Accueil des membres',
    'limites' => 'Limites des membres',
    'presentations' => 'Présentations',
];
$activeTab = (string)Yii::$app->request->get('tab', 'identite');
if (!isset($configTabs[$activeTab])) {
    $activeTab = 'identite';
}
?>
<div class="vt-admin">
    <?= $this->render('@vitrine/views/admin/_hub_tabs') ?>
    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>Réglage Vitrine</strong>
        </div>
        <div class="panel-body">
            <?php if ($model->hasErrors()): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($model->getFirstErrors() as $error): ?>
                            <li><?= Html::encode($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= Html::encode(Url::to(['/vitrine/config'])) ?>" enctype="multipart/form-data" class="vt-config-form">
                <?= $csrf ?>
                <input type="hidden" name="tab" value="<?= Html::encode($activeTab) ?>" data-vt-config-active-tab>

                <div class="vt-config-tabs" role="tablist" aria-label="Sections du réglage Vitrine">
                    <?php foreach ($configTabs as $tabKey => $tabLabel): ?>
                        <button
                            type="button"
                            class="vt-config-tab<?= $tabKey === $activeTab ? ' is-active' : '' ?>"
                            role="tab"
                            id="vt-config-tab-<?= Html::encode($tabKey) ?>"
                            aria-selected="<?= $tabKey === $activeTab ? 'true' : 'false' ?>"
                            aria-controls="vt-settings-<?= $tabKey === 'identite' ? 'identity' : ($tabKey === 'accueil' ? 'home' : ($tabKey === 'limites' ? 'limits' : 'presentations')) ?>"
                            data-vt-config-tab="<?= Html::encode($tabKey) ?>"
                        ><?= Html::encode($tabLabel) ?></button>
                    <?php endforeach; ?>
                </div>

                <section id="vt-settings-identity" class="vt-config-card" data-vt-config-panel="identite" role="tabpanel" aria-labelledby="vt-config-tab-identite"<?= $activeTab === 'identite' ? '' : ' hidden' ?>>
                    <h4>Identité du site public</h4>
                    <div class="mb-3">
                        <label class="form-label" for="vt-settings-title">Titre du site</label>
                        <input type="text" class="form-control" id="vt-settings-title" name="SettingsForm[siteTitle]" value="<?= Html::encode((string)$model->siteTitle) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="vt-settings-subtitle">Sous-titre du site</label>
                        <input type="text" class="form-control" id="vt-settings-subtitle" name="SettingsForm[siteSubtitle]" value="<?= Html::encode((string)$model->siteSubtitle) ?>">
                    </div>

                    <div class="vt-config-subblock">
                        <h5>Logo du club</h5>
                        <div class="row g-3 align-items-start">
                            <div class="col-md-6">
                                <label class="form-label" for="vt-settings-logo">Fichier du logo</label>
                                <input
                                    type="file"
                                    class="form-control"
                                    id="vt-settings-logo"
                                    name="SettingsForm[brandLogo]"
                                    accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                                >
                                <div class="form-text">PNG, JPG ou WebP, 2 Mo maximum. Le logo s’affiche dans l’en-tête de toutes les pages publiques.</div>
                                <?php if ($currentLogoUrl !== null): ?>
                                    <div class="form-check mt-2">
                                        <input type="hidden" name="SettingsForm[removeBrandLogo]" value="0">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            id="vt-settings-remove-logo"
                                            name="SettingsForm[removeBrandLogo]"
                                            value="1"
                                            <?= (int)$model->removeBrandLogo === 1 ? 'checked' : '' ?>
                                        >
                                        <label class="form-check-label" for="vt-settings-remove-logo">Retirer le logo actuel</label>
                                    </div>
                                <?php else: ?>
                                    <input type="hidden" name="SettingsForm[removeBrandLogo]" value="0">
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="vt-settings-logo-position">Position du logo</label>
                                <select class="form-select" id="vt-settings-logo-position" name="SettingsForm[brandLogoPosition]">
                                    <?php foreach (BrandService::logoPositions() as $positionValue => $positionLabel): ?>
                                        <option value="<?= Html::encode($positionValue) ?>"<?= (string)$model->brandLogoPosition === $positionValue ? ' selected' : '' ?>><?= Html::encode($positionLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($currentLogoUrl !== null): ?>
                                    <div class="vt-config-logo-preview mt-2">
                                        <img src="<?= Html::encode($currentLogoUrl) ?>" alt="Logo actuel">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="vt-config-subblock">
                        <h5>Police des titres</h5>
                        <label class="form-label" for="vt-settings-brand-font">Police appliquée aux titres</label>
                        <select
                            class="form-select"
                            id="vt-settings-brand-font"
                            name="SettingsForm[brandFont]"
                            data-vt-brand-font-select
                        >
                            <?php foreach ($fontOptions as $fontValue => $fontOption): ?>
                                <option
                                    value="<?= Html::encode($fontValue) ?>"
                                    data-font-stack="<?= Html::encode($fontOption['stack']) ?>"
                                    <?= $selectedFont === $fontValue ? 'selected' : '' ?>
                                ><?= Html::encode($fontOption['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Appliquée à tous les titres du site public : nom du club, titres de sections, articles, membres. Les polices téléchargées sont hébergées par le module.</div>
                        <p class="vt-config-font-preview" data-vt-brand-font-preview style="font-family: <?= Html::encode($fontOptions[$selectedFont]['stack']) ?>">
                            Cercle Royal Photographique de Charleroi
                        </p>
                    </div>
                </section>

                <section id="vt-settings-home" class="vt-config-card" data-vt-config-panel="accueil" role="tabpanel" aria-labelledby="vt-config-tab-accueil"<?= $activeTab === 'accueil' ? '' : ' hidden' ?>>
                    <h4>Accueil des membres connectés</h4>
                    <p class="text-body-secondary">
                        Destination appliquée lorsqu’un membre arrive à la racine du site ou se connecte, sans page de retour précise.
                        Pour qu’un espace ouvre directement ses galeries, réglez sa « Page d’accueil » sur « Galeries » dans ses paramètres avancés.
                    </p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="vt-settings-member-home-target">Destination</label>
                            <select class="form-select" id="vt-settings-member-home-target" name="SettingsForm[memberHomeTarget]">
                                <?php foreach (Module::memberHomeTargetOptions() as $value => $label): ?>
                                    <option value="<?= Html::encode($value) ?>"<?= $model->memberHomeTarget === $value ? ' selected' : '' ?>><?= Html::encode($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="vt-settings-member-home-space">Espace (si destination = un espace)</label>
                            <select class="form-select" id="vt-settings-member-home-space" name="SettingsForm[memberHomeSpaceGuid]">
                                <option value="">- Choisir un espace -</option>
                                <?php foreach ((array)$spaces as $space): ?>
                                    <option value="<?= Html::encode((string)$space->guid) ?>"<?= $model->memberHomeSpaceGuid === (string)$space->guid ? ' selected' : '' ?>><?= Html::encode((string)$space->name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="vt-settings-member-home-url">URL interne (si destination = URL personnalisée)</label>
                            <input
                                type="text"
                                class="form-control"
                                id="vt-settings-member-home-url"
                                name="SettingsForm[memberHomeCustomUrl]"
                                value="<?= Html::encode((string)$model->memberHomeCustomUrl) ?>"
                                placeholder="/s/galerie-test/gallery_plus/gallery"
                            >
                            <div class="form-text">Chemin commençant par /, sans domaine externe.</div>
                        </div>
                    </div>
                </section>

                <section id="vt-settings-limits" class="vt-config-card" data-vt-config-panel="limites" role="tabpanel" aria-labelledby="vt-config-tab-limites"<?= $activeTab === 'limites' ? '' : ' hidden' ?>>
                    <h4>Limites des membres</h4>
                    <p class="text-body-secondary">
                        Ces limites s’appliquent aux séries photographiques proposées par les membres (validation par un administrateur avant publication).
                    </p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="vt-settings-series">Séries maximum par membre</label>
                            <input type="number" class="form-control" id="vt-settings-series" name="SettingsForm[maxSeriesPerMember]" min="1" max="20" value="<?= (int)$model->maxSeriesPerMember ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="vt-settings-photos">Photos maximum par série</label>
                            <input type="number" class="form-control" id="vt-settings-photos" name="SettingsForm[maxPhotosPerSeries]" min="1" max="50" value="<?= (int)$model->maxPhotosPerSeries ?>" required>
                        </div>
                    </div>
                </section>

                <section id="vt-settings-presentations" class="vt-config-card" data-vt-config-panel="presentations" role="tabpanel" aria-labelledby="vt-config-tab-presentations"<?= $activeTab === 'presentations' ? '' : ' hidden' ?>>
                    <h4>Catalogue des présentations photographiques</h4>
                    <p class="text-body-secondary">
                        Définissez l’ordre des présentations dans les listes déroulantes (constructeur de pages, séries membres, Journal).
                        Le texte explicatif s’affiche au survol d’une valeur et sous la liste déroulante. Laissez un texte vide pour revenir à la description par défaut.
                    </p>
                    <?php
                    $presentationDefaults = GalleryPresentation::defaultOptions();
                    $presentationDescriptions = (array)$model->presentationDescriptions;
                    ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 30%;">Présentation</th>
                                    <th>Texte explicatif personnalisé</th>
                                    <th class="text-end" style="width: 120px;">Ordre</th>
                                </tr>
                            </thead>
                            <tbody data-vt-presentation-catalog>
                                <?php foreach ((array)$model->presentationOrder as $modeKey): ?>
                                    <?php
                                    $defaultOption = $presentationDefaults[$modeKey] ?? null;
                                    if ($defaultOption === null) {
                                        continue;
                                    }
                                    $customDescription = (string)($presentationDescriptions[$modeKey] ?? '');
                                    ?>
                                    <tr data-vt-presentation-row>
                                        <td>
                                            <input type="hidden" name="SettingsForm[presentationOrder][]" value="<?= Html::encode($modeKey) ?>">
                                            <strong><?= Html::encode($defaultOption['label']) ?></strong>
                                            <div class="small text-body-secondary"><code><?= Html::encode($modeKey) ?></code></div>
                                        </td>
                                        <td>
                                            <input
                                                type="text"
                                                class="form-control"
                                                name="SettingsForm[presentationDescriptions][<?= Html::encode($modeKey) ?>]"
                                                value="<?= Html::encode($customDescription) ?>"
                                                placeholder="<?= Html::encode($defaultOption['description']) ?>"
                                                maxlength="500"
                                            >
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-sm btn-light" data-vt-presentation-move="-1" title="Monter" aria-label="Monter <?= Html::encode($defaultOption['label']) ?>">↑</button>
                                            <button type="button" class="btn btn-sm btn-light" data-vt-presentation-move="1" title="Descendre" aria-label="Descendre <?= Html::encode($defaultOption['label']) ?>">↓</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="vt-config-actions">
                    <button type="submit" class="btn btn-primary">Enregistrer les réglages</button>
                    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine'])) ?>" target="_blank" rel="noopener">Voir la vitrine</a>
                </div>
            </form>
        </div>
    </div>
</div>
