<?php

use humhub\helpers\Html;

/* @var $profile \humhub\modules\vitrine\models\MemberProfile */
/* @var $returnUrl string|null */

$returnUrl = isset($returnUrl) && is_string($returnUrl) ? trim($returnUrl) : '';
?>
<div
    class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 vt-member-return"
    data-vt-member-return
    data-vt-return-key="member-<?= (int)$profile->id ?>"
    data-vt-return-url="<?= Html::encode($returnUrl) ?>"
    <?= $returnUrl === '' ? 'hidden' : '' ?>
>
    <span><strong>Fiche ouverte depuis « Nos membres ».</strong> Le constructeur reste ouvert dans votre premier onglet.</span>
    <a class="btn btn-sm btn-light" href="<?= Html::encode($returnUrl !== '' ? $returnUrl : '#') ?>" data-vt-return-builder>Fermer et revenir au constructeur</a>
</div>
