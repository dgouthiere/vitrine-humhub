<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/* @var $members array<int, array<string, mixed>> */

if (empty($members)) {
    echo '<p class="vt-empty">Aucun membre publié pour le moment.</p>';

    return;
}
?>
<div class="vt-members-grid">
    <?php foreach ($members as $member): ?>
        <?php
        $slug = trim((string)($member['slug'] ?? ''));
        if ($slug === '') {
            continue;
        }
        $memberUrl = Url::to(['/vitrine/members/view', 'slug' => $slug]);
        $name = trim((string)($member['display_name'] ?? ''));
        $portraitUrl = trim((string)($member['portrait_url'] ?? ''));
        $bioExcerpt = trim((string)($member['bio_excerpt'] ?? ''));
        $seriesList = is_array($member['series'] ?? null) ? $member['series'] : [];
        $seriesCount = count($seriesList);
        $photoTotal = 0;
        foreach ($seriesList as $seriesItem) {
            $photoTotal += (int)($seriesItem['photo_count'] ?? 0);
        }
        $backgroundColor = trim((string)($member['background_color'] ?? ''));
        if ($backgroundColor !== '' && !preg_match('/^#[0-9a-f]{6}$/i', $backgroundColor)) {
            $backgroundColor = '';
        }
        $backgroundColor = strtolower($backgroundColor);
        $cardStyle = $backgroundColor !== '' ? '--vt-member-bg: ' . $backgroundColor . ';' : '';
        $coverCount = max(1, min(3, $seriesCount));
        ?>
        <article class="vt-member-card vt-member-card--series-<?= (int)$coverCount ?><?= $backgroundColor !== '' ? ' vt-member-card--tinted' : '' ?>"<?= $cardStyle !== '' ? ' style="' . Html::encode($cardStyle) . '"' : '' ?>>
            <header class="vt-member-card__head">
                <a class="vt-member-card__portrait-link" href="<?= Html::encode($memberUrl) ?>" tabindex="-1" aria-hidden="true">
                    <?php if ($portraitUrl !== ''): ?>
                        <img class="vt-member-card__portrait" src="<?= Html::encode($portraitUrl) ?>" alt="" loading="lazy" decoding="async">
                    <?php else: ?>
                        <span class="vt-member-card__portrait-placeholder" aria-hidden="true"><?= Html::encode(mb_substr($name !== '' ? $name : 'M', 0, 1, 'UTF-8')) ?></span>
                    <?php endif; ?>
                </a>
                <div class="vt-member-card__text">
                    <h3 class="vt-member-card__name"><a href="<?= Html::encode($memberUrl) ?>"><?= Html::encode($name) ?></a></h3>
                    <?php if ($bioExcerpt !== ''): ?>
                        <p class="vt-member-card__bio"><?= Html::encode($bioExcerpt) ?></p>
                    <?php endif; ?>
                    <p class="vt-member-card__meta">
                        <?= (int)$seriesCount ?> série<?= $seriesCount > 1 ? 's' : '' ?>
                        <?php if ($photoTotal > 0): ?>
                            · <?= (int)$photoTotal ?> photo<?= $photoTotal > 1 ? 's' : '' ?>
                        <?php endif; ?>
                    </p>
                </div>
                <a class="vt-button vt-button--outline vt-member-card__cta" href="<?= Html::encode($memberUrl) ?>">
                    Découvrir <span class="vt-member-card__arrow" aria-hidden="true">→</span>
                </a>
            </header>

            <?php if (!empty($seriesList)): ?>
                <div class="vt-member-card__covers vt-member-card__covers--<?= count($seriesList) ?>">
                    <?php foreach ($seriesList as $seriesIndex => $seriesItem): ?>
                        <?php
                        $seriesKey = (string)($seriesItem['key'] ?? '');
                        $seriesTitle = trim((string)($seriesItem['title'] ?? ''));
                        $photoCount = (int)($seriesItem['photo_count'] ?? 0);
                        $cover = is_array($seriesItem['cover'] ?? null) ? $seriesItem['cover'] : null;
                        $seriesUrl = $memberUrl . '?serie=' . rawurlencode($seriesKey);
                        ?>
                        <a
                            class="vt-cover-card"
                            href="<?= Html::encode($seriesUrl) ?>"
                            aria-label="Ouvrir la série <?= Html::encode($seriesTitle) ?> — <?= (int)$photoCount ?> photos"
                        >
                            <span class="vt-cover-card__media">
                                <?php if ($cover !== null): ?>
                                    <img
                                        src="<?= Html::encode((string)($cover['url'] ?? $cover['thumb'] ?? '')) ?>"
                                        alt="<?= Html::encode((string)($cover['alt'] ?? $seriesTitle)) ?>"
                                        loading="lazy"
                                        decoding="async"
                                        <?php if ((int)($cover['width'] ?? 0) > 0 && (int)($cover['height'] ?? 0) > 0): ?>
                                            width="<?= (int)$cover['width'] ?>" height="<?= (int)$cover['height'] ?>"
                                        <?php endif; ?>
                                    >
                                <?php else: ?>
                                    <span class="vt-cover-card__placeholder" aria-hidden="true">Série</span>
                                <?php endif; ?>
                                <span class="vt-cover-card__overlay">
                                    <span class="vt-cover-card__kicker">Série <?= Html::encode(str_pad((string)($seriesIndex + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                                    <strong class="vt-cover-card__title"><?= Html::encode($seriesTitle) ?></strong>
                                    <span class="vt-cover-card__count"><?= (int)$photoCount ?> photo<?= $photoCount > 1 ? 's' : '' ?></span>
                                </span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
