<?php

use humhub\helpers\Html;

/* @var $container array<string, mixed> */

$settings = is_array($container['settings'] ?? null) ? $container['settings'] : [];
$content = is_array($container['content'] ?? null) ? $container['content'] : [];
$width = in_array($settings['width'] ?? 'normal', ['normal', 'wide'], true) ? ($settings['width'] ?? 'normal') : 'normal';
$title = trim((string)($content['title'] ?? ''));
$subtitle = trim((string)($content['subtitle'] ?? ''));
$showLink = !empty($content['show_link']);
$events = is_array($content['events'] ?? null) ? $content['events'] : [];
?>
<section class="vt-section vt-section--<?= Html::encode($width) ?>">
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
                <?php
                $eventUrl = trim((string)($event['url'] ?? ''));
                $safeEventUrl = $eventUrl !== '' && !preg_match('/^\s*javascript:/i', $eventUrl) ? $eventUrl : '';
                $meta = array_filter([
                    trim((string)($event['date_label'] ?? '')),
                    trim((string)($event['time_label'] ?? '')),
                    trim((string)($event['location'] ?? '')),
                ], static fn ($value) => $value !== '');

                $illustration = is_array($event['illustration'] ?? null) ? $event['illustration'] : null;
                $illustrationUrl = is_array($illustration) ? trim((string)($illustration['url'] ?? '')) : '';
                $illustrationFull = is_array($illustration) ? trim((string)($illustration['full'] ?? '')) : '';
                $illustrationTitle = is_array($illustration) ? trim((string)($illustration['title'] ?? '')) : '';
                $illustrationAlt = is_array($illustration) ? trim((string)($illustration['alt'] ?? '')) : '';
                $hasIllustration = $illustrationUrl !== '';
                $illustrationPosition = ($event['illustration_position'] ?? 'left') === 'right'
                    ? 'right'
                    : 'left';
                $otherImages = is_array($event['other_images'] ?? null) ? $event['other_images'] : [];
                $documents = is_array($event['documents'] ?? null) ? $event['documents'] : [];

                $articleClass = 'vt-event';
                if (!empty($event['cancelled'])) {
                    $articleClass .= ' vt-event--cancelled';
                }
                if ($hasIllustration) {
                    $articleClass .= ' vt-event--poster vt-event--poster-' . $illustrationPosition;
                }
                ?>
                <article class="<?= Html::encode($articleClass) ?>">
                    <div class="vt-event__date">
                        <?= Html::encode((string)($event['date_label'] ?? '')) ?>
                    </div>
                    <?php if ($hasIllustration): ?>
                        <button
                            type="button"
                            class="vt-photo vt-event__poster"
                            data-vt-lightbox
                            data-full="<?= Html::encode($illustrationFull !== '' ? $illustrationFull : $illustrationUrl) ?>"
                            data-caption="<?= Html::encode($illustrationTitle) ?>"
                            aria-label="Agrandir l’illustration : <?= Html::encode($illustrationTitle) ?>"
                        >
                            <img
                                src="<?= Html::encode($illustrationUrl) ?>"
                                alt="<?= Html::encode($illustrationAlt !== '' ? $illustrationAlt : ($illustrationTitle !== '' ? $illustrationTitle : (string)($event['title'] ?? ''))) ?>"
                                loading="lazy"
                            >
                        </button>
                    <?php endif; ?>
                    <div class="vt-event__body">
                        <h2 class="vt-event__title">
                            <?= Html::encode((string)($event['title'] ?? '')) ?>
                            <?php if (!empty($event['cancelled'])): ?>
                                <span class="vt-event__badge">Annulé</span>
                            <?php endif; ?>
                        </h2>
                        <?php if (!empty($meta)): ?>
                            <p class="vt-event__meta"><?= Html::encode(implode(' · ', $meta)) ?></p>
                        <?php endif; ?>
                        <?php if (trim((string)($event['description'] ?? '')) !== ''): ?>
                            <p class="vt-event__description"><?= nl2br(Html::encode((string)$event['description'])) ?></p>
                        <?php endif; ?>
                        <?php if ($showLink && $safeEventUrl !== ''): ?>
                            <a class="vt-event__link" href="<?= Html::encode($safeEventUrl) ?>">Voir l’événement</a>
                        <?php endif; ?>

                        <?php if (!empty($otherImages)): ?>
                            <div class="vt-event__gallery" role="group" aria-label="Autres photos de l’événement">
                                <?php foreach ($otherImages as $image): ?>
                                    <?php
                                    $imageUrl = trim((string)($image['url'] ?? ''));
                                    if ($imageUrl === '') {
                                        continue;
                                    }
                                    $imageFull = trim((string)($image['full'] ?? '')) ?: $imageUrl;
                                    $imageTitle = trim((string)($image['title'] ?? ''));
                                    $imageAlt = trim((string)($image['alt'] ?? '')) ?: $imageTitle;
                                    ?>
                                    <button
                                        type="button"
                                        class="vt-photo vt-event__gallery-item"
                                        data-vt-lightbox
                                        data-full="<?= Html::encode($imageFull) ?>"
                                        data-caption="<?= Html::encode($imageTitle) ?>"
                                        aria-label="Agrandir : <?= Html::encode($imageTitle !== '' ? $imageTitle : 'photo') ?>"
                                    >
                                        <img src="<?= Html::encode($imageUrl) ?>" alt="<?= Html::encode($imageAlt) ?>" loading="lazy">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($documents)): ?>
                            <ul class="vt-event__documents" aria-label="Documents joints à l’événement">
                                <?php foreach ($documents as $document): ?>
                                    <?php
                                    $documentUrl = trim((string)($document['url'] ?? ''));
                                    if ($documentUrl === '') {
                                        continue;
                                    }
                                    $documentTitle = trim((string)($document['title'] ?? ''));
                                    if ($documentTitle === '') {
                                        $documentTitle = trim((string)($document['file_name'] ?? 'Document'));
                                    }
                                    $documentMeta = array_filter([
                                        trim((string)($document['type_label'] ?? '')),
                                        trim((string)($document['size_label'] ?? '')),
                                    ], static fn ($value) => $value !== '');
                                    ?>
                                    <li>
                                        <a class="vt-event__document" href="<?= Html::encode($documentUrl) ?>" download>
                                            <span class="vt-event__document-title"><?= Html::encode($documentTitle) ?></span>
                                            <?php if (!empty($documentMeta)): ?>
                                                <span class="vt-event__document-meta">(<?= Html::encode(implode(' · ', $documentMeta)) ?>)</span>
                                            <?php endif; ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
