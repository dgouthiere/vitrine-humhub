<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\models\SettingsForm;
use humhub\modules\vitrine\Module;
use yii\helpers\Url;

/* @var $model SettingsForm */
/* @var $spaces \humhub\modules\space\models\Space[] */

VitrineAsset::register($this);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
?>
<div class="vt-admin">
    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>Vitrine</strong> — réglages du module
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

            <form method="post" action="<?= Html::encode(Url::to(['/vitrine/config'])) ?>">
                <?= $csrf ?>

                <h4>Identité du site public</h4>
                <div class="mb-3">
                    <label class="form-label" for="vt-settings-title">Titre du site</label>
                    <input type="text" class="form-control" id="vt-settings-title" name="SettingsForm[siteTitle]" value="<?= Html::encode((string)$model->siteTitle) ?>" required>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="vt-settings-subtitle">Sous-titre du site</label>
                    <input type="text" class="form-control" id="vt-settings-subtitle" name="SettingsForm[siteSubtitle]" value="<?= Html::encode((string)$model->siteSubtitle) ?>">
                </div>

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
                            <option value="">— Choisir un espace —</option>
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

                <h4 class="mt-4">Limites des membres</h4>
                <p class="text-body-secondary">
                    Ces limites s’appliqueront aux séries photographiques proposées par les membres (validation par un administrateur avant publication).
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

                <h4 class="mt-4">Catalogue des présentations photographiques</h4>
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
                                <th style="width: 34%;">Présentation</th>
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

                <div class="mt-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Enregistrer les réglages</button>
                    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/index'])) ?>">Constructeur de pages</a>
                    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine'])) ?>" target="_blank" rel="noopener">Voir la vitrine</a>
                </div>
            </form>
        </div>
    </div>
</div>
