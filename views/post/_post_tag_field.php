<?php

use humhub\helpers\Html;

/* @var $post \humhub\modules\post\models\Post */
/* @var $settingsUrl string */

$postId = (int)$post->id;
?>
<div class="vt-post-tag-host" data-vt-post-tag-host data-post-id="<?= $postId ?>">
    <span class="vt-post-tag-badge">Article Vitrine</span>
    <?php if ($settingsUrl !== ''): ?>
        <a class="btn btn-sm btn-light" href="<?= Html::encode($settingsUrl) ?>">Configurer dans le constructeur</a>
    <?php endif; ?>
</div>
