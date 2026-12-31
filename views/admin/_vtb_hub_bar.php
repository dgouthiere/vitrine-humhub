<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\AdminHubService;
use yii\helpers\Url;

/* @var $activeTab string */

$activeTab = isset($activeTab) ? (string)$activeTab : 'pages';
$tabs = AdminHubService::tabs();
?>
<div class="vtb-hub-bar">
    <div class="vtb-hub-brand">
        <span class="vtb-hub-muted">Administration</span>
        <span class="vtb-hub-sep">/</span>
        <span>Vitrine &amp; Galeries</span>
    </div>
    <nav class="vtb-hub-tabs" aria-label="Administration Vitrine">
        <?php foreach ($tabs as $tabKey => $tabLabel): ?>
            <a class="vtb-hub-tab<?= $tabKey === $activeTab ? ' is-active' : '' ?>" href="<?= Html::encode(AdminHubService::tabUrl($tabKey)) ?>"><?= Html::encode($tabLabel) ?></a>
        <?php endforeach; ?>
    </nav>
    <a class="vtb-hub-link" href="<?= Html::encode(Url::to(['/vitrine'])) ?>" target="_blank" rel="noopener">Voir la vitrine <span aria-hidden="true">↗</span></a>
</div>
