<?php

use humhub\helpers\Html;

/* @var $container array<string, mixed> */

$settings = is_array($container['settings'] ?? null) ? $container['settings'] : [];
$content = is_array($container['content'] ?? null) ? $container['content'] : [];
$width = in_array($settings['width'] ?? 'normal', ['narrow', 'normal', 'wide'], true) ? ($settings['width'] ?? 'normal') : 'normal';
$title = trim((string)($content['title'] ?? ''));
$subtitle = trim((string)($content['subtitle'] ?? ''));
$showLink = !empty($content['show_link']);
$events = is_array($content['events'] ?? null) ? $content['events'] : [];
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

    <?php if (empty($events)): ?>
        <p class="vt-empty">Aucun événement à venir pour le moment.</p>
    <?php else: ?>
        <div class="vt-events">
            <?php foreach ($events as $event): ?>
                <?= $this->render('@vitrine/views/_event_item', [
                    'event' => $event,
                    'showLink' => $showLink,
                    'previewOnly' => false,
                ]) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
