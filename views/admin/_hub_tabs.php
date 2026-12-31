<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\AdminHubService;

/* @var $this \humhub\components\View */

$controller = Yii::$app->controller;
$controllerId = $controller !== null ? (string)$controller->id : '';
$actionId = $controller !== null && $controller->action !== null ? (string)$controller->action->id : '';
$activeTab = AdminHubService::activeTab($controllerId, $actionId);
$tabs = AdminHubService::tabs();
?>
<div class="vt-hub-head">
    <span class="vt-hub-eyebrow">Administration</span>
    <strong>Vitrine &amp; Galeries</strong>
</div>
<ul class="nav nav-tabs vt-hub-tabs mb-3" role="tablist" aria-label="Administration Vitrine et Galeries">
    <?php foreach ($tabs as $tabKey => $tabLabel): ?>
        <?php $isActive = $tabKey === $activeTab; ?>
        <li class="nav-item" role="presentation">
            <a
                class="nav-link<?= $isActive ? ' active' : '' ?>"
                href="<?= Html::encode(AdminHubService::tabUrl($tabKey)) ?>"
                role="tab"
                <?= $isActive ? 'aria-selected="true" aria-current="page"' : 'aria-selected="false"' ?>
            ><?= Html::encode($tabLabel) ?></a>
        </li>
    <?php endforeach; ?>
</ul>
