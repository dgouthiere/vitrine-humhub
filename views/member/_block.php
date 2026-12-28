<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\MemberService;

/* @var $member array<string, mixed> */

$name = trim((string)($member['display_name'] ?? ''));
$portraitUrl = trim((string)($member['portrait_url'] ?? ''));
$bio = trim((string)($member['bio'] ?? ''));
$seriesList = is_array($member['series'] ?? null) ? $member['series'] : [];
$backgroundColor = trim((string)($member['background_color'] ?? ''));
if ($backgroundColor !== '' && !preg_match('/^#[0-9a-f]{6}$/i', $backgroundColor)) {
    $backgroundColor = '';
}
$backgroundColor = strtolower($backgroundColor);
$textColor = (string)($member['text_color'] ?? '#111111');
$veilEnabled = !empty($member['veil_enabled']);
$vellumDurationMs = MemberService::normalizeVellumDuration($member['vellum_duration_ms'] ?? null);
$blockClasses = ['vt-member-block'];
if ($backgroundColor !== '') {
    $blockClasses[] = 'vt-member-block--tinted';
}
if ($veilEnabled) {
    $blockClasses[] = 'vt-member-block--veil';
}
$blockStyle = '';
if ($backgroundColor !== '') {
    $blockStyle = '--vt-member-bg: ' . $backgroundColor . '; --vt-member-ink: ' . $textColor . ';';
}

$links = array_values(array_filter(
    MemberService::profileLinks($member),
    static fn (array $link): bool => ($link['key'] ?? '') !== 'email'
));
$styleOptions = MemberService::seriesDisplayOptions();
?>
<article
    class="<?= Html::encode(implode(' ', $blockClasses)) ?>"
    <?= $blockStyle !== '' ? ' style="' . Html::encode($blockStyle) . '"' : '' ?>
    data-vt-veil="<?= $veilEnabled ? '1' : '0' ?>"
>
    <div class="vt-member-block__head">
        <?php if ($portraitUrl !== ''): ?>
            <img
                class="vt-member-block__portrait"
                src="<?= Html::encode($portraitUrl) ?>"
                alt="Portrait de <?= Html::encode($name) ?>"
                loading="lazy"
                decoding="async"
            >
        <?php endif; ?>
        <div class="vt-member-block__intro">
            <h2 class="vt-member-block__name"><?= Html::encode($name) ?></h2>
            <?php if ($bio !== ''): ?>
                <div class="vt-member-block__bio">
                    <?php foreach (preg_split('/\R{2,}/', $bio) as $paragraph): ?>
                        <?php if (trim($paragraph) !== ''): ?>
                            <p><?= nl2br(Html::encode(trim($paragraph))) ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($links)): ?>
                <div class="vt-member-links">
                    <?php foreach ($links as $link): ?>
                        <a
                            class="vt-member-link vt-member-link--<?= Html::encode($link['key']) ?>"
                            href="<?= Html::encode($link['url']) ?>"
                            title="<?= Html::encode($link['label']) ?>"
                            aria-label="<?= Html::encode($link['label']) ?>"
                            <?= strpos($link['url'], 'mailto:') === 0 ? '' : 'target="_blank" rel="noopener noreferrer"' ?>
                        >
                            <span class="vt-member-link__mark" aria-hidden="true"><?php if (!empty($link['icon'])): ?><?= $link['icon'] ?><?php else: ?><?= Html::encode($link['mark'] ?? '') ?><?php endif; ?></span>
                            <span class="vt-member-link__label"><?= Html::encode($link['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php foreach ($seriesList as $series): ?>
        <?php
        $seriesTitle = trim((string)($series['title'] ?? ''));
        $mode = \humhub\modules\vitrine\components\GalleryPresentation::normalize($series['display_mode'] ?? 'row', 'row');
        ?>
        <div class="vt-member-series vt-member-series--<?= Html::encode($mode) ?>">
            <?php if ($seriesTitle !== ''): ?>
                <h3 class="vt-member-series__title"><?= Html::encode($seriesTitle) ?></h3>
            <?php endif; ?>
            <?= $this->render('@vitrine/views/member/_series_media', [
                'series' => $series,
                'styleOptions' => $styleOptions,
                'vellumDurationMs' => $vellumDurationMs,
            ]) ?>
        </div>
    <?php endforeach; ?>
</article>
