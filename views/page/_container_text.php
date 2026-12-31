<?php

use humhub\helpers\Html;

/* @var $container array<string, mixed> */

$settings = is_array($container['settings'] ?? null) ? $container['settings'] : [];
$content = is_array($container['content'] ?? null) ? $container['content'] : [];
$width = in_array($settings['width'] ?? 'normal', ['narrow', 'normal', 'wide'], true)
    ? ($settings['width'] ?? 'normal')
    : 'normal';
$align = ($settings['align'] ?? 'left') === 'center' ? 'center' : 'left';
$eyebrow = trim((string)($content['eyebrow'] ?? ''));
$title = trim((string)($content['title'] ?? ''));
$body = trim((string)($content['body'] ?? ''));
$buttonLabel = trim((string)($content['button_label'] ?? ''));
$buttonUrl = trim((string)($content['button_url'] ?? ''));
$safeButtonUrl = $buttonUrl !== '' && !preg_match('/^\s*javascript:/i', $buttonUrl) ? $buttonUrl : '';
$titleClass = $width === 'wide' ? 'vt-hero__title' : 'vt-section__title';
$sectionClass = 'vt-section vt-section--' . $width;
if ($width === 'wide') {
    $sectionClass .= ' vt-hero';
}
if ($align === 'center') {
    $sectionClass .= ' vt-section--align-center';
}
?>
<section class="<?= Html::encode($sectionClass) ?>" data-vt-container-id="<?= (int)($container['id'] ?? 0) ?>">
    <?php if ($eyebrow !== ''): ?>
        <div class="vt-eyebrow"><?= Html::encode($eyebrow) ?></div>
    <?php endif; ?>

    <?php if ($title !== ''): ?>
        <h1 class="<?= Html::encode($titleClass) ?>"><?= Html::encode($title) ?></h1>
    <?php endif; ?>

    <?php if ($body !== ''): ?>
        <div class="vt-text">
            <?php foreach (preg_split('/\R{2,}/', $body) as $paragraph): ?>
                <?php if (trim($paragraph) !== ''): ?>
                    <p><?= nl2br(Html::encode(trim($paragraph))) ?></p>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($buttonLabel !== '' && $safeButtonUrl !== ''): ?>
        <div class="vt-actions">
            <a class="vt-button" href="<?= Html::encode($safeButtonUrl) ?>"><?= Html::encode($buttonLabel) ?></a>
        </div>
    <?php endif; ?>
</section>
