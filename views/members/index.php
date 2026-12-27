<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\components\MemberService;
use yii\helpers\Url;

/* @var $members array<int, array<string, mixed>> */
/* @var $memberNames array<int, array{slug: string, name: string}> */

VitrineAsset::register($this);
?>
<section class="vt-section vt-section--wide vt-members-index">
    <div class="vt-section__head">
        <div>
            <p class="vt-eyebrow">Galerie du collectif</p>
            <h1 class="vt-section__title">Nos membres</h1>
            <p class="vt-section__subtitle">Découvrez le travail de chaque photographe à travers ses séries.</p>
        </div>
    </div>

    <div class="vt-members-toolbar">
        <p class="vt-members-toolbar__count"><?= count($members) ?> membre<?= count($members) > 1 ? 's' : '' ?> publié<?= count($members) > 1 ? 's' : '' ?></p>
        <div class="vt-members-toolbar__actions">
            <?= $this->render('_member_search', ['names' => $memberNames ?? MemberService::publishedMemberNames()]) ?>
            <?php if (!empty($members)): ?>
                <a class="vt-button vt-button--outline" href="<?= Html::encode(Url::to(['/vitrine/members/random'])) ?>">
                    Découvrir un membre au hasard
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?= $this->render('_cards', ['members' => $members]) ?>
</section>
