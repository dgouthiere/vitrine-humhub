<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;

/* @var $links array<int, array{label: string, description: string, url: string}> */

VitrineAsset::register($this);
?>
<div class="vt-admin">
    <?= $this->render('@vitrine/views/admin/_hub_tabs') ?>

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>HumHub</strong> — raccourcis vers les réglages natifs
        </div>
        <div class="panel-body">
            <p class="text-body-secondary small">
                Ces écrans restent gérés par HumHub. Ils sont regroupés ici car ils influencent directement la Vitrine et GalleryPlus.
            </p>

            <div class="vt-hub-links">
                <?php foreach ($links as $link): ?>
                    <article class="vt-hub-link">
                        <h4><?= Html::encode($link['label']) ?></h4>
                        <p><?= Html::encode($link['description']) ?></p>
                        <a class="btn btn-sm btn-light" href="<?= Html::encode($link['url']) ?>">Ouvrir</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
