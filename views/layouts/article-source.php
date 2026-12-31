<?php

use humhub\assets\AppAsset;
use humhub\helpers\DeviceDetectorHelper;
use humhub\helpers\Html;

/* @var $this \humhub\components\View */
/* @var $content string */

AppAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>">
<head>
    <meta charset="<?= Html::encode(Yii::$app->charset) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->title ?: 'Modifier l’article') ?></title>
    <?php $this->head() ?>
</head>
<?= Html::beginTag('body', ['class' => array_merge(DeviceDetectorHelper::getBodyClasses(), ['vt-article-source-page'])]) ?>
<?php $this->beginBody() ?>
<?= $content ?>
<?php $this->endBody() ?>
<?= Html::endTag('body') ?>
</html>
<?php $this->endPage() ?>
