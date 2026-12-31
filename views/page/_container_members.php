<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\MemberService;

/* @var $container array<string, mixed> */

$settings = is_array($container['settings'] ?? null) ? $container['settings'] : [];
$content = is_array($container['content'] ?? null) ? $container['content'] : [];
$width = in_array($settings['width'] ?? 'wide', ['narrow', 'normal', 'wide'], true) ? ($settings['width'] ?? 'wide') : 'wide';
$title = trim((string)($content['title'] ?? ''));
$subtitle = trim((string)($content['subtitle'] ?? ''));
$members = is_array($content['members'] ?? null) ? $content['members'] : [];
?>
<section class="vt-section vt-section--<?= Html::encode($width) ?>" data-vt-container-id="<?= (int)($container['id'] ?? 0) ?>">
    <?php if ($title !== '' || $subtitle !== ''): ?>
        <div class="vt-section__head">
            <div>
                <?php if ($title !== ''): ?>
                    <h2 class="vt-section__title"><?= Html::encode($title) ?></h2>
                <?php endif; ?>
                <?php if ($subtitle !== ''): ?>
                    <p class="vt-section__subtitle"><?= Html::encode($subtitle) ?></p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($members)): ?>
        <p class="vt-empty">Aucun membre publié pour le moment.</p>
    <?php else: ?>
        <div class="vt-members-toolbar">
            <p class="vt-members-toolbar__count"><?= count($members) ?> membre<?= count($members) > 1 ? 's' : '' ?> publié<?= count($members) > 1 ? 's' : '' ?></p>
            <div class="vt-members-toolbar__actions">
                <?= $this->render('@vitrine/views/members/_member_search', ['names' => MemberService::publishedMemberNames()]) ?>
                <a class="vt-button vt-button--outline" href="<?= Html::encode(\yii\helpers\Url::to(['/vitrine/members/random'])) ?>">
                    Découvrir un membre au hasard
                </a>
            </div>
        </div>
        <?= $this->render('@vitrine/views/members/_cards', ['members' => $members]) ?>
    <?php endif; ?>
</section>
