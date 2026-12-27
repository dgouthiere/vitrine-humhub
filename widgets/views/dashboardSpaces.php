<?php

use humhub\helpers\Html;
use humhub\libs\Helpers;
use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\Image;
use yii\helpers\Url;

/* @var $this \humhub\components\View */
/* @var $mySpaces Space[] */
/* @var $discoverSpaces Space[] */
/* @var $showDirectoryLink bool */

$renderSpace = static function (Space $space): string {
    $description = trim((string)$space->description);

    $html = '<a href="' . Html::encode($space->getUrl()) . '" class="d-flex align-items-center gap-2 text-decoration-none py-2">';
    $html .= '<span class="flex-shrink-0">' . Image::widget(['space' => $space, 'width' => 36, 'link' => false]) . '</span>';
    $html .= '<span class="flex-grow-1" style="min-width: 0;">';
    $html .= '<strong class="d-block text-body text-truncate">' . Html::encode((string)$space->name) . '</strong>';
    if ($description !== '') {
        $html .= '<small class="d-block text-body-secondary text-truncate">'
            . Html::encode(Helpers::truncateText($description, 60))
            . '</small>';
    }
    $html .= '</span></a>';

    return $html;
};
?>
<div class="panel panel-default" id="vt-dashboard-spaces">
    <div class="panel-heading">
        <strong>Mes espaces</strong>
    </div>
    <div class="panel-body">
        <?php if (!empty($mySpaces)): ?>
            <div class="d-flex flex-column">
                <?php foreach ($mySpaces as $space): ?>
                    <?= $renderSpace($space) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-body-secondary mb-0">Vous n’êtes membre d’aucun espace.</p>
        <?php endif; ?>

        <?php if (!empty($discoverSpaces)): ?>
            <hr class="my-3">
            <h5 class="h6 mb-2">Espaces à découvrir</h5>
            <div class="d-flex flex-column">
                <?php foreach ($discoverSpaces as $space): ?>
                    <?= $renderSpace($space) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($showDirectoryLink): ?>
            <div class="mt-2">
                <a href="<?= Html::encode(Url::to(['/space/spaces'])) ?>">Voir tous les espaces</a>
            </div>
        <?php endif; ?>
    </div>
</div>
