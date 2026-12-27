<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/* @var $series array<string, mixed> */
/* @var $seriesKey string */
/* @var $seriesNumber int */
/* @var $seriesTotal int */
/* @var $memberName string */
/* @var $memberUrl string */
/* @var $indexUrl string */
/* @var $styleOptions array<string, array{label: string, description: string}> */
/* @var $vellumDurationMs int */
/* @var $openSeriesKey string */
/* @var $nextSeries array<string, mixed>|null */
/* @var $prevSeries array<string, mixed>|null */
/* @var $nextMember array{slug: string, name: string, portrait_url: string}|null */

$seriesTitle = trim((string)($series['title'] ?? ''));
$images = is_array($series['images'] ?? null) ? $series['images'] : [];
$dialogId = 'vt-series-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $seriesKey !== '' ? $seriesKey : (string)$seriesNumber);
$isOpen = $openSeriesKey !== '' && $openSeriesKey === $seriesKey;
?>
<dialog
    class="vt-series-dialog"
    id="<?= Html::encode($dialogId) ?>"
    data-vt-series-dialog
    data-series-key="<?= Html::encode($seriesKey) ?>"
    aria-labelledby="<?= Html::encode($dialogId) ?>-title"
    <?= $isOpen ? 'open' : '' ?>
>
    <div class="vt-series-dialog__scroll">
        <header class="vt-series-dialog__bar">
            <a class="vt-series-dialog__back" href="<?= Html::encode($memberUrl) ?>" data-vt-dialog-close>
                ← <?= Html::encode($memberName) ?>
            </a>
            <a class="vt-series-dialog__close" href="<?= Html::encode($memberUrl) ?>" data-vt-dialog-close aria-label="Fermer la série">
                Fermer <span aria-hidden="true">×</span>
            </a>
        </header>

        <div class="vt-series-dialog__content">
            <p class="vt-eyebrow">
                Série <?= Html::encode(str_pad((string)$seriesNumber, 2, '0', STR_PAD_LEFT)) ?> / <?= Html::encode(str_pad((string)$seriesTotal, 2, '0', STR_PAD_LEFT)) ?>
                · <?= count($images) ?> photo<?= count($images) > 1 ? 's' : '' ?>
            </p>
            <h2 class="vt-series-dialog__title" id="<?= Html::encode($dialogId) ?>-title"><?= Html::encode($seriesTitle) ?></h2>

            <?= $this->render('@vitrine/views/member/_series_media', [
                'series' => $series,
                'styleOptions' => $styleOptions,
                'vellumDurationMs' => $vellumDurationMs,
            ]) ?>

            <footer class="vt-series-dialog__footer">
                <?php if ($nextSeries !== null): ?>
                    <?php
                    $nextKey = (string)($nextSeries['key'] ?? '');
                    $nextTitle = trim((string)($nextSeries['title'] ?? ''));
                    $nextCount = count((array)($nextSeries['images'] ?? []));
                    $nextUrl = $memberUrl . '?serie=' . rawurlencode($nextKey);
                    ?>
                    <a class="vt-series-dialog__next" href="<?= Html::encode($nextUrl) ?>" data-vt-open-series="<?= Html::encode($nextKey) ?>">
                        <span class="vt-eyebrow">Découvrir la série suivante de <?= Html::encode($memberName) ?></span>
                        <strong><?= Html::encode($nextTitle) ?></strong>
                        <span class="vt-series-dialog__next-meta"><?= (int)$nextCount ?> photo<?= $nextCount > 1 ? 's' : '' ?> <span aria-hidden="true">→</span></span>
                    </a>
                <?php elseif ($nextMember !== null): ?>
                    <a class="vt-series-dialog__next" href="<?= Html::encode(Url::to(['/vitrine/members/view', 'slug' => $nextMember['slug']])) ?>">
                        <span class="vt-eyebrow">Membre suivant</span>
                        <strong><?= Html::encode($nextMember['name']) ?></strong>
                        <span class="vt-series-dialog__next-meta">Découvrir sa page <span aria-hidden="true">→</span></span>
                    </a>
                <?php else: ?>
                    <a class="vt-series-dialog__next" href="<?= Html::encode($indexUrl) ?>">
                        <span class="vt-eyebrow">Fin de la visite</span>
                        <strong>Tous les membres</strong>
                        <span class="vt-series-dialog__next-meta">Retour au sommaire <span aria-hidden="true">→</span></span>
                    </a>
                <?php endif; ?>

                <div class="vt-series-dialog__foot-links">
                    <?php if ($prevSeries !== null): ?>
                        <?php
                        $prevKey = (string)($prevSeries['key'] ?? '');
                        $prevTitle = trim((string)($prevSeries['title'] ?? ''));
                        ?>
                        <a class="vt-series-dialog__prev" href="<?= Html::encode($memberUrl . '?serie=' . rawurlencode($prevKey)) ?>" data-vt-open-series="<?= Html::encode($prevKey) ?>">
                            ← Série précédente : <?= Html::encode($prevTitle) ?>
                        </a>
                    <?php endif; ?>
                    <a class="vt-series-dialog__member-link" href="<?= Html::encode($memberUrl) ?>" data-vt-dialog-close>
                        Retour à la page de <?= Html::encode($memberName) ?>
                    </a>
                </div>
            </footer>
        </div>
    </div>
</dialog>
