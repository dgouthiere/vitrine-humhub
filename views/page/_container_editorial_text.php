<?php

use humhub\helpers\Html;

/* @var $container array<string, mixed> */
/* @var $pageData array<string, mixed> */

$settings = is_array($container['settings'] ?? null) ? $container['settings'] : [];
$content = is_array($container['content'] ?? null) ? $container['content'] : [];
$text = is_array($content['text'] ?? null) ? $content['text'] : null;

if ($text === null) {
    return;
}

$width = in_array($settings['width'] ?? 'normal', ['narrow', 'normal', 'wide'], true)
    ? ($settings['width'] ?? 'normal')
    : 'normal';
$align = ($settings['align'] ?? 'left') === 'center' ? 'center' : 'left';
$title = trim((string)($content['title'] ?? ''));
if ($title === '') {
    $title = trim((string)($text['title'] ?? ''));
}
$eyebrow = trim((string)($content['eyebrow'] ?? ''));
if ($eyebrow === '') {
    $eyebrow = trim((string)($text['subtitle'] ?? ''));
}
$bodyHtml = (string)($text['body_html'] ?? '');
$coverUrl = trim((string)($text['cover_url'] ?? ''));
if ($title === '' && $eyebrow === '' && trim($bodyHtml) === '' && $coverUrl === '') {
    return;
}
$titleClass = $width === 'wide' ? 'vt-hero__title' : 'vt-section__title';
$sectionClass = 'vt-section vt-section--' . $width;
if ($width === 'wide') {
    $sectionClass .= ' vt-hero';
}
if ($align === 'center') {
    $sectionClass .= ' vt-section--align-center';
}
?>
<section class="<?= Html::encode($sectionClass) ?> vt-editorial-block" data-vt-editorial-text="<?= (int)($text['id'] ?? 0) ?>" data-vt-container-id="<?= (int)($container['id'] ?? 0) ?>">
    <?php if ($coverUrl !== ''): ?>
        <figure class="vt-editorial-cover">
            <img src="<?= Html::encode($coverUrl) ?>" alt="" loading="lazy" decoding="async">
        </figure>
    <?php endif; ?>

    <?php if ($eyebrow !== ''): ?>
        <div class="vt-eyebrow"><?= Html::encode($eyebrow) ?></div>
    <?php endif; ?>

    <?php if ($title !== ''): ?>
        <h1 class="<?= Html::encode($titleClass) ?>"><?= Html::encode($title) ?></h1>
    <?php endif; ?>

    <?php if (trim($bodyHtml) !== ''): ?>
        <div class="vt-text vt-article__body vt-editorial-body"><?= $bodyHtml ?></div>
    <?php endif; ?>
</section>
