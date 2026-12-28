<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\models\EventPoster;

/* @var $event array<string, mixed> */
/* @var $posterEntry array<string, mixed>|null */
/* @var $selectedEventIds int[] */
/* @var $showLink bool */
/* @var $presentationCatalog array<string, array{label: string, description: string}> */
/* @var $isHistory bool */

$isHistory = !empty($isHistory);
$eventId = (int)($event['event_id'] ?? 0);
$rootEventId = (int)($event['root_event_id'] ?? $eventId);
$posterEntry = is_array($posterEntry ?? null) ? $posterEntry : [];
$presentation = EventPoster::normalizePresentation($posterEntry['presentation'] ?? EventPoster::PRESENTATION_CLASSIC);
$textSide = GalleryPresentation::normalizeTextSide($posterEntry['text_side'] ?? null);
$textWidth = GalleryPresentation::normalizeTextWidth($posterEntry['text_width'] ?? null);
$presentationOptions = GalleryPresentation::normalizePresentationOptions($posterEntry['presentation_options'] ?? []);
$selectedPresentationDescription = (string)($presentationCatalog[$presentation]['description'] ?? '');
$candidateImages = is_array($event['candidate_images'] ?? null) ? $event['candidate_images'] : [];
$candidateDocuments = is_array($event['candidate_documents'] ?? null) ? $event['candidate_documents'] : [];
$imageCount = count($candidateImages);
$documentCount = count($candidateDocuments);
$selectedFileId = (int)($posterEntry['file_id'] ?? 0);
if ($selectedFileId > 0) {
    $stillAttached = false;
    foreach ($candidateImages as $candidate) {
        if ((int)($candidate['id'] ?? 0) === $selectedFileId) {
            $stillAttached = true;
            break;
        }
    }
    if (!$stillAttached) {
        $selectedFileId = 0;
    }
}
$selectedPosition = EventPoster::normalizePosition((string)($posterEntry['position'] ?? EventPoster::POSITION_LEFT));
$showGalleryChecked = (bool)($posterEntry['show_gallery'] ?? false) && $selectedFileId > 0 && $imageCount > 1;
$showFilesChecked = (bool)($posterEntry['show_files'] ?? false) && $documentCount > 0;
$eventDate = trim((string)($event['date_label'] ?? ''));
$eventTime = trim((string)($event['time_label'] ?? ''));
$eventMeta = implode(' · ', array_filter([$eventDate, $eventTime]));
$isSelected = in_array($rootEventId, array_map('intval', (array)$selectedEventIds), true);
$isReserved = !empty($event['reserved']);
?>
<div
    class="vt-event-poster-row"
    data-vt-event-row
    data-vt-event-id="<?= $eventId ?>"
    data-vt-image-count="<?= $imageCount ?>"
    data-vt-document-count="<?= $documentCount ?>"
    data-vt-event-history="<?= $isHistory ? '1' : '0' ?>"
>
    <?php if (!$isHistory): ?>
        <div class="vt-event-poster-row__info">
            <?php if ($rootEventId > 0): ?>
                <label class="vt-event-poster-row__select-toggle" for="vt-event-select-<?= (int)$rootEventId ?>">
                    <span class="vt-event-poster-row__select-label">Publier dans le bloc</span>
                    <input
                        type="checkbox"
                        class="form-check-input"
                        id="vt-event-select-<?= (int)$rootEventId ?>"
                        name="event_ids[]"
                        value="<?= (int)$rootEventId ?>"
                        data-vt-event-select
                        aria-describedby="vt-event-select-help-<?= (int)$rootEventId ?>"
                        <?= $isSelected ? 'checked' : '' ?>
                    >
                    <strong>
                        <?= Html::encode((string)($event['title'] ?? '')) ?>
                        <?php if (!empty($event['cancelled'])): ?>
                            <span class="badge text-bg-danger ms-1">Annulé</span>
                        <?php endif; ?>
                        <?php if ($isReserved): ?>
                            <span class="badge text-bg-info ms-1">En attente de publication</span>
                        <?php endif; ?>
                    </strong>
                </label>
                <p class="vt-event-poster-row__select-help text-body-secondary small mb-0" id="vt-event-select-help-<?= (int)$rootEventId ?>">
                    Cochez cette case pour afficher l’événement dans le bloc après republication de la page.
                    Non coché, l’événement reste proposé ici avec sa présentation, mais n’est pas publié.
                </p>
            <?php else: ?>
                <strong><?= Html::encode((string)($event['title'] ?? '')) ?></strong>
            <?php endif; ?>
            <?php if ($eventMeta !== ''): ?>
                <span class="text-body-secondary small d-block"><?= Html::encode($eventMeta) ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($eventId > 0): ?>
        <div class="vt-event-poster-row__presentation">
            <div class="row g-3 vt-presentation-row">
                <div class="col-md-3">
                    <label class="form-label" for="vt-event-presentation-<?= $eventId ?>">Présentation</label>
                    <select
                        class="form-select"
                        id="vt-event-presentation-<?= $eventId ?>"
                        name="event_presentations[<?= $eventId ?>]"
                        data-vt-event-presentation
                    >
                        <?php foreach ($presentationCatalog as $modeKey => $modeOption): ?>
                            <option
                                value="<?= Html::encode($modeKey) ?>"
                                title="<?= Html::encode($modeOption['description']) ?>"
                                <?= $presentation === $modeKey ? 'selected' : '' ?>
                            >
                                <?= Html::encode($modeOption['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-9">
                    <div class="form-label d-none d-md-block" aria-hidden="true">&nbsp;</div>
                    <div class="vt-presentation-help" data-vt-presentation-help-for="#vt-event-presentation-<?= $eventId ?>" role="note" aria-live="polite"><?= Html::encode($selectedPresentationDescription) ?></div>
                </div>
            </div>

            <div
                class="row g-3 mt-1"
                data-vt-text-image-controls
                data-vt-presentation-select="#vt-event-presentation-<?= $eventId ?>"
                <?= $presentation === GalleryPresentation::TEXT_IMAGE_MODE ? '' : 'hidden' ?>
            >
                <div class="col-md-3">
                    <label class="form-label" for="vt-event-text-side-<?= $eventId ?>">Position du texte</label>
                    <select class="form-select" id="vt-event-text-side-<?= $eventId ?>" name="event_text_sides[<?= $eventId ?>]">
                        <?php foreach (GalleryPresentation::textSideOptions() as $sideKey => $sideLabel): ?>
                            <option value="<?= Html::encode($sideKey) ?>" <?= $textSide === $sideKey ? 'selected' : '' ?>>
                                <?= Html::encode($sideLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-7">
                    <div class="vt-range-inline">
                        <label class="form-label" for="vt-event-text-width-<?= $eventId ?>">
                            Largeur de la colonne texte <span data-vt-text-width-output><?= (int)$textWidth ?> %</span>
                        </label>
                        <input
                            type="range"
                            class="form-range"
                            id="vt-event-text-width-<?= $eventId ?>"
                            name="event_text_widths[<?= $eventId ?>]"
                            min="<?= GalleryPresentation::MIN_TEXT_WIDTH ?>"
                            max="<?= GalleryPresentation::MAX_TEXT_WIDTH ?>"
                            step="5"
                            value="<?= (int)$textWidth ?>"
                            data-vt-text-width-input
                        >
                    </div>
                </div>
            </div>

            <?= $this->render('@vitrine/views/_presentation_option_fields', [
                'idPrefix' => 'vt-event-' . $eventId,
                'selectId' => 'vt-event-presentation-' . $eventId,
                'presentationOptions' => $presentationOptions,
                'currentMode' => $presentation,
                'namePrefix' => 'event_presentation_options[' . $eventId . ']',
            ]) ?>
        </div>

        <div class="vt-event-poster-row__editor">
            <div class="vt-event-poster-row__media">
                <div class="vt-event-poster-row__label">Illustration</div>
                <input type="hidden" name="event_illustrations[<?= $eventId ?>]" value="">

                <?php if ($imageCount > 0): ?>
                    <div class="vt-event-candidates" role="radiogroup" aria-label="Illustration pour <?= Html::encode((string)($event['title'] ?? '')) ?>">
                        <label class="vt-event-candidate vt-event-candidate--none">
                            <input
                                type="radio"
                                name="event_illustrations[<?= $eventId ?>]"
                                value=""
                                data-vt-event-illustration
                                <?= $selectedFileId <= 0 ? 'checked' : '' ?>
                            >
                            <span>Aucune illustration</span>
                        </label>
                        <?php foreach ($candidateImages as $candidate): ?>
                            <?php $candidateId = (int)($candidate['id'] ?? 0); ?>
                            <label class="vt-event-candidate">
                                <input
                                    type="radio"
                                    name="event_illustrations[<?= $eventId ?>]"
                                    value="<?= $candidateId ?>"
                                    data-vt-event-illustration
                                    <?= $selectedFileId === $candidateId ? 'checked' : '' ?>
                                >
                                <img src="<?= Html::encode((string)($candidate['thumb'] ?? '')) ?>" alt="" loading="lazy" decoding="async">
                                <span class="vt-event-candidate__title"><?= Html::encode((string)($candidate['title'] ?? '')) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="vt-event-poster-row__empty-note">Aucune photo jointe à cet événement.</p>
                <?php endif; ?>

                <?php if ($documentCount > 0): ?>
                    <div class="vt-event-poster-row__docs">
                        <strong>Documents joints :</strong>
                        <?php foreach ($candidateDocuments as $document): ?>
                            <span class="vt-event-poster-row__doc">
                                <?= Html::encode((string)($document['title'] ?? '')) ?>
                                (<?= Html::encode(trim(implode(' · ', array_filter([
                                    (string)($document['type_label'] ?? ''),
                                    (string)($document['size_label'] ?? ''),
                                ])))) ?>)
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="vt-event-poster-row__side">
                <div>
                    <label class="form-label small" for="vt-event-position-<?= $eventId ?>">Position de l’illustration</label>
                    <select
                        class="form-select form-select-sm"
                        id="vt-event-position-<?= $eventId ?>"
                        name="event_poster_positions[<?= $eventId ?>]"
                        data-vt-event-poster-position
                        <?= $selectedFileId <= 0 ? 'disabled' : '' ?>
                    >
                        <?php foreach (EventPoster::positionOptions() as $positionKey => $positionLabel): ?>
                            <option value="<?= Html::encode($positionKey) ?>" <?= $selectedPosition === $positionKey ? 'selected' : '' ?>>
                                <?= Html::encode($positionLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <input type="hidden" name="event_show_gallery[<?= $eventId ?>]" value="0">
                    <div class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="vt-event-gallery-<?= $eventId ?>"
                            name="event_show_gallery[<?= $eventId ?>]"
                            value="1"
                            data-vt-event-show-gallery
                            <?= $showGalleryChecked ? 'checked' : '' ?>
                            <?= ($selectedFileId <= 0 || $imageCount <= 1) ? 'disabled' : '' ?>
                        >
                        <label class="form-check-label small" for="vt-event-gallery-<?= $eventId ?>">
                            Afficher les autres photos jointes
                        </label>
                    </div>
                    <div class="form-text">
                        <?= $imageCount > 1 ? 'Les autres photos seront affichées sous la description.' : 'Aucune autre photo jointe à cet événement.' ?>
                    </div>
                </div>

                <div>
                    <input type="hidden" name="event_show_files[<?= $eventId ?>]" value="0">
                    <div class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="vt-event-files-<?= $eventId ?>"
                            name="event_show_files[<?= $eventId ?>]"
                            value="1"
                            data-vt-event-show-files
                            <?= $showFilesChecked ? 'checked' : '' ?>
                            <?= $documentCount <= 0 ? 'disabled' : '' ?>
                        >
                        <label class="form-check-label small" for="vt-event-files-<?= $eventId ?>">
                            Afficher les documents joints
                        </label>
                    </div>
                    <div class="form-text">
                        <?= $documentCount > 0 ? 'Les documents seront proposés en téléchargement sous l’événement.' : 'Aucun document joint à cet événement.' ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="vt-event-poster-row__preview">
            <div class="vt-event-poster-row__label">Aperçu de l’événement</div>
            <div class="vt-event-preview" data-vt-event-preview>
                <?= $this->render('@vitrine/views/_event_item', [
                    'event' => $event,
                    'showLink' => !empty($showLink),
                    'previewOnly' => true,
                ]) ?>
            </div>
        </div>
    <?php endif; ?>
</div>
