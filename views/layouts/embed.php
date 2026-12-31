<?php

use humhub\assets\AppAsset;
use humhub\helpers\DeviceDetectorHelper;
use humhub\helpers\Html;
use yii\web\View;

/* @var $this \humhub\components\View */
/* @var $content string */

AppAsset::register($this);
$this->registerJs(
    "document.addEventListener('keydown', function (event) {"
    . " if (event.key !== 'Escape' || window.parent === window) return;"
    . " event.preventDefault();"
    . " window.parent.postMessage({ type: 'vt-member-embed:close' }, window.location.origin);"
    . " });",
    View::POS_END
);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>">
<head>
    <meta charset="<?= Html::encode(Yii::$app->charset) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->title ?: 'Fiche membre') ?></title>
    <?php $this->head() ?>
</head>
<?= Html::beginTag('body', ['class' => array_merge(DeviceDetectorHelper::getBodyClasses(), ['vt-embed-page'])]) ?>
<?php $this->beginBody() ?>
<?php $embedWorkbench = !empty($this->params['vtEmbedWorkbench']); ?>
<main id="layout-content" class="vt-embed-main<?= $embedWorkbench ? ' vt-embed-main--workbench' : '' ?>">
    <?= $content ?>
</main>
<?php $this->endBody() ?>
<?= Html::endTag('body') ?>
</html>
<?php $this->endPage() ?>
