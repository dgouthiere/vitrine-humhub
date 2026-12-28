<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\calendar\interfaces\CalendarService;
use humhub\modules\calendar\interfaces\event\CalendarEventIF;
use humhub\modules\calendar\models\CalendarEntry;
use humhub\modules\content\models\Content;
use humhub\modules\content\widgets\richtext\converter\RichTextToPlainTextConverter;
use humhub\modules\file\models\File;
use humhub\modules\gallery_plus\components\ImageVariant;
use humhub\modules\vitrine\models\EventPoster;
use humhub\modules\vitrine\models\EventPublication;
use humhub\modules\vitrine\models\Page;
use humhub\modules\vitrine\models\PageVersion;
use Yii;
use yii\helpers\Json;
use yii\helpers\Url;

/**
 * Reads upcoming events from the HumHub Calendar marketplace module and
 * resolves the event attachments displayed by the Vitrine.
 */
class CalendarEventService
{
    /**
     * @param int[] $eventIds
     * @return array<int, array{file_id: int, position: string, show_gallery: bool, show_files: bool, presentation: string, text_side: string, text_width: int, presentation_options: array<string, mixed>, updated_at: string|null}>
     */
    public static function posterMap(array $eventIds = []): array
    {
        $query = EventPoster::find()->select([
            'event_id',
            'file_id',
            'position',
            'show_gallery',
            'show_files',
            'presentation',
            'text_side',
            'text_width',
            'presentation_options',
            'updated_at',
        ]);

        if (!empty($eventIds)) {
            $query->where(['event_id' => array_values(array_unique(array_map('intval', $eventIds)))]);
        }

        $map = [];
        foreach ($query->asArray()->all() as $row) {
            $eventId = (int)($row['event_id'] ?? 0);
            if ($eventId > 0) {
                $map[$eventId] = [
                    'file_id' => max(0, (int)($row['file_id'] ?? 0)),
                    'position' => EventPoster::normalizePosition($row['position'] ?? ''),
                    'show_gallery' => (int)($row['show_gallery'] ?? 0) === 1,
                    'show_files' => (int)($row['show_files'] ?? 0) === 1,
                    'presentation' => EventPoster::normalizePresentation($row['presentation'] ?? ''),
                    'text_side' => GalleryPresentation::normalizeTextSide($row['text_side'] ?? null),
                    'text_width' => GalleryPresentation::normalizeTextWidth($row['text_width'] ?? null),
                    'presentation_options' => GalleryPresentation::decodePresentationOptions($row['presentation_options'] ?? null),
                    'updated_at' => !empty($row['updated_at']) ? (string)$row['updated_at'] : null,
                ];
            }
        }

        return $map;
    }

    /**
     * Save the per-event illustration, position and attached media options.
     *
     * @param array<int, int|string> $illustrations event_id => file_id ('' for none)
     * @param array<int, string> $positions event_id => left|right
     * @param array<int, int|string> $showGallery event_id => 0|1
     * @param array<int, int|string> $showFiles event_id => 0|1
     * @param array<int, string> $presentations event_id => presentation key
     * @param array<int, string> $textSides event_id => left|right
     * @param array<int, int|string> $textWidths event_id => width
     * @param array<int, array<string, mixed>> $presentationOptions event_id => options
     */
    public static function savePostersFromPost(
        array $illustrations,
        array $positions = [],
        array $showGallery = [],
        array $showFiles = [],
        array $presentations = [],
        array $textSides = [],
        array $textWidths = [],
        array $presentationOptions = []
    ): void {
        $eventIds = array_unique(array_map('intval', array_merge(
            array_keys($illustrations),
            array_keys($presentations),
            array_keys($presentationOptions),
        )));

        foreach ($eventIds as $eventId) {
            if ($eventId <= 0) {
                continue;
            }

            $rawFileId = (int)($illustrations[$eventId] ?? 0);
            $fileId = $rawFileId;
            $file = self::findEventImageFile($eventId, $fileId);
            if ($file === null) {
                $fileId = 0;
            }

            $position = EventPoster::normalizePosition($positions[$eventId] ?? EventPoster::POSITION_LEFT);
            $galleryEnabled = (int)($showGallery[$eventId] ?? 0) === 1 && $fileId > 0;
            $filesEnabled = (int)($showFiles[$eventId] ?? 0) === 1;
            $presentation = EventPoster::normalizePresentation($presentations[$eventId] ?? EventPoster::PRESENTATION_CLASSIC);
            $textSide = GalleryPresentation::normalizeTextSide($textSides[$eventId] ?? null);
            $textWidth = GalleryPresentation::normalizeTextWidth($textWidths[$eventId] ?? null);
            $options = GalleryPresentation::normalizePresentationOptions(
                $presentationOptions[$eventId] ?? []
            );

            $hasPresentation = $presentation !== EventPoster::PRESENTATION_CLASSIC
                || $textSide !== 'left'
                || $textWidth !== GalleryPresentation::DEFAULT_TEXT_WIDTH
                || $options !== GalleryPresentation::defaultPresentationOptions();

            $poster = EventPoster::find()->where(['event_id' => $eventId])->one();

            if ($fileId <= 0 && !$filesEnabled && !$hasPresentation) {
                if ($poster !== null) {
                    $poster->delete();
                }
                continue;
            }

            $newFileId = $fileId > 0 ? $fileId : null;
            $newGallery = $galleryEnabled ? 1 : 0;
            $newFiles = $filesEnabled ? 1 : 0;
            $newPresentation = $presentation;
            $newTextSide = $textSide;
            $newTextWidth = $textWidth;
            $newOptions = GalleryPresentation::encodePresentationOptions($options);

            if ($poster === null) {
                $poster = new EventPoster([
                    'event_id' => $eventId,
                    'file_id' => $newFileId,
                    'position' => $position,
                    'show_gallery' => $newGallery,
                    'show_files' => $newFiles,
                    'presentation' => $newPresentation,
                    'text_side' => $newTextSide,
                    'text_width' => $newTextWidth,
                    'presentation_options' => $newOptions,
                ]);
                $poster->save(false);
                continue;
            }

            $changed = (int)$poster->file_id !== (int)$newFileId
                || (string)$poster->position !== $position
                || (int)$poster->show_gallery !== $newGallery
                || (int)$poster->show_files !== $newFiles
                || (string)$poster->presentation !== $newPresentation
                || (string)$poster->text_side !== $newTextSide
                || (int)$poster->text_width !== $newTextWidth
                || (string)$poster->presentation_options !== $newOptions;

            if ($changed) {
                $poster->file_id = $newFileId;
                $poster->position = $position;
                $poster->show_gallery = $newGallery;
                $poster->show_files = $newFiles;
                $poster->presentation = $newPresentation;
                $poster->text_side = $newTextSide;
                $poster->text_width = $newTextWidth;
                $poster->presentation_options = $newOptions;
                $poster->save(false);
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function upcoming(array $content, bool $includeCandidates = false): array
    {
        $limit = $includeCandidates
            ? 200
            : max(1, min(12, (int)($content['limit'] ?? 3)));
        $days = max(1, min(730, (int)($content['days'] ?? 365)));

        $module = Yii::$app->getModule('calendar');

        if ($module === null) {
            return [];
        }

        try {
            $service = $module->get(CalendarService::class);
            // The builder lists candidates independently from the public block
            // limit, so tagged events are not cut off by untagged calendar items.
            $fetchLimit = $includeCandidates ? 200 : $limit;
            $entries = $service->getUpcomingEntries(null, $days, $fetchLimit, []);
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');

            return [];
        }

        $showCancelled = !empty($content['show_cancelled']);
        $selectedRootIds = [];
        foreach ((array)($content['event_ids'] ?? []) as $selectedId) {
            $rootId = EventTagService::resolveRootEventId((int)$selectedId);
            if ($rootId > 0) {
                $selectedRootIds[$rootId] = true;
            }
        }
        $rawEvents = [];
        foreach ((array)$entries as $entry) {
            if (!$entry instanceof CalendarEventIF) {
                continue;
            }

            try {
                if (method_exists($entry, 'isPast') && $entry->isPast()) {
                    continue;
                }
                $eventData = self::baseEventData($entry);
                if ($eventData === null) {
                    continue;
                }
                $rootId = EventTagService::resolveRootEventId((int)$eventData['event_id']);
                if ($rootId <= 0 || !EventTagService::isTagged($rootId)) {
                    continue;
                }
                if (!$includeCandidates && !isset($selectedRootIds[$rootId])) {
                    continue;
                }
                if (!$includeCandidates && !empty($eventData['cancelled'])) {
                    // A cancelled event is only publishable in the builder if
                    // it was already kept visible as cancelled by the
                    // three-button choice. A not-yet-published cancelled event
                    // is not publishable.
                    $cancelledVisible = \humhub\modules\vitrine\models\EventPublication::find()
                        ->where([
                            'event_id' => $rootId,
                            'state' => \humhub\modules\vitrine\models\EventPublication::STATE_CANCELLED_VISIBLE,
                        ])
                        ->exists();
                    if (!$cancelledVisible) {
                        continue;
                    }
                } elseif ($includeCandidates && !empty($eventData['cancelled']) && !$showCancelled) {
                    $cancelledVisible = \humhub\modules\vitrine\models\EventPublication::find()
                        ->where([
                            'event_id' => $rootId,
                            'state' => \humhub\modules\vitrine\models\EventPublication::STATE_CANCELLED_VISIBLE,
                        ])
                        ->exists();
                    if (!$cancelledVisible) {
                        continue;
                    }
                }
                $eventData['root_event_id'] = $rootId;
                $rawEvents[] = $eventData;
            } catch (\Throwable $e) {
                Yii::error($e, 'vitrine');
                continue;
            }
        }

        $eventIds = array_map(static fn(array $event): int => (int)$event['event_id'], $rawEvents);
        $posterMap = self::posterMap($eventIds);
        $filesByEvent = self::attachedFilesByEvent($eventIds);

        $events = [];
        foreach ($rawEvents as $event) {
            $eventId = (int)$event['event_id'];
            $rootEventId = (int)($event['root_event_id'] ?? EventTagService::resolveRootEventId($eventId));
            $poster = $posterMap[$eventId] ?? $posterMap[$rootEventId] ?? [
                'file_id' => 0,
                'position' => EventPoster::POSITION_LEFT,
                'show_gallery' => false,
                'show_files' => false,
                'presentation' => EventPoster::PRESENTATION_CLASSIC,
                'text_side' => GalleryPresentation::DEFAULT_TEXT_SIDE,
                'text_width' => GalleryPresentation::DEFAULT_TEXT_WIDTH,
                'presentation_options' => GalleryPresentation::defaultPresentationOptions(),
            ];

            $imageFiles = [];
            $documentFiles = [];
            foreach ($filesByEvent[$eventId] ?? [] as $file) {
                if (self::isImageFile($file)) {
                    $imageFiles[] = $file;
                } else {
                    $documentFiles[] = $file;
                }
            }

            $events[] = self::applyPosterMedia($event, $imageFiles, $documentFiles, $poster, $includeCandidates);
        }

        return $events;
    }

    /**
     * Build media fields and presentation state for one event.
     *
     * @param array<string, mixed> $event
     * @param File[] $imageFiles
     * @param File[] $documentFiles
     * @param array<string, mixed> $poster
     * @return array<string, mixed>
     */
    private static function applyPosterMedia(
        array $event,
        array $imageFiles,
        array $documentFiles,
        array $poster,
        bool $includeCandidates = false
    ): array {
        $selectedFile = null;
        $selectedId = (int)($poster['file_id'] ?? 0);
        if ($selectedId > 0) {
            foreach ($imageFiles as $file) {
                if ((int)$file->id === $selectedId) {
                    $selectedFile = $file;
                    break;
                }
            }
        }

        $event['illustration'] = $selectedFile !== null
            ? self::imagePresentation($selectedFile, ImageVariant::WIDTH_CARD)
            : null;
        $event['illustration_file_id'] = $selectedFile !== null ? (int)$selectedFile->id : null;
        $event['illustration_position'] = EventPoster::normalizePosition($poster['position'] ?? '');
        $event['presentation'] = EventPoster::normalizePresentation($poster['presentation'] ?? EventPoster::PRESENTATION_CLASSIC);
        $event['text_side'] = GalleryPresentation::normalizeTextSide($poster['text_side'] ?? null);
        $event['text_width'] = GalleryPresentation::normalizeTextWidth($poster['text_width'] ?? null);
        $event['presentation_options'] = GalleryPresentation::normalizePresentationOptions(
            $poster['presentation_options'] ?? []
        );

        $otherImages = [];
        if ($selectedFile !== null && !empty($poster['show_gallery'])) {
            foreach ($imageFiles as $file) {
                if ((int)$file->id !== (int)$selectedFile->id) {
                    $otherImages[] = self::imagePresentation($file, ImageVariant::WIDTH_CARD);
                }
            }
        }
        $event['other_images'] = $otherImages;
        $event['gallery_file_ids'] = array_map(
            static fn(array $item): int => (int)($item['file_id'] ?? 0),
            $otherImages
        );

        $documents = [];
        if (!empty($poster['show_files'])) {
            foreach ($documentFiles as $file) {
                $documents[] = self::documentPresentation($file);
            }
        }
        $event['documents'] = $documents;
        $event['document_file_ids'] = array_map(
            static fn(array $item): int => (int)($item['file_id'] ?? 0),
            $documents
        );

        if ($includeCandidates) {
            $event['candidate_images'] = array_map(
                static fn(File $file): array => self::candidateImageData($file),
                $imageFiles
            );
            $event['candidate_documents'] = array_map(
                static fn(File $file): array => self::candidateDocumentData($file),
                $documentFiles
            );
        }

        return $event;
    }

    /**
     * Render data for one event with a transient (unsaved) poster state used by
     * the admin builder live preview.
     *
     * @param array<string, mixed> $state
     * @return array<string, mixed>|null
     */
    public static function previewEvent(int $eventId, array $state): ?array
    {
        if ($eventId <= 0) {
            return null;
        }

        $entry = CalendarEntry::findOne($eventId);
        if ($entry === null) {
            return null;
        }

        $rootId = EventTagService::resolveRootEventId($eventId);
        if ($rootId <= 0) {
            return null;
        }
        // Builder previews also cover already published (possibly past or
        // untagged) events, which are kept editable in the collapsed history.
        $hasActivePublication = EventPublication::find()
            ->where([
                'event_id' => $rootId,
                'state' => [EventPublication::STATE_PUBLISHED, EventPublication::STATE_CANCELLED_VISIBLE],
            ])
            ->exists();
        if (!EventTagService::isTagged($rootId) && !$hasActivePublication) {
            return null;
        }

        try {
            $event = self::baseEventData($entry);
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
            return null;
        }
        if ($event === null) {
            return null;
        }
        $event['root_event_id'] = $rootId;

        $files = self::attachedFilesByEvent([$eventId])[$eventId] ?? [];
        $imageFiles = [];
        $documentFiles = [];
        foreach ($files as $file) {
            if (self::isImageFile($file)) {
                $imageFiles[] = $file;
            } else {
                $documentFiles[] = $file;
            }
        }

        $illustrationId = (int)($state['illustration_file_id'] ?? 0);
        $hasIllustration = false;
        foreach ($imageFiles as $file) {
            if ((int)$file->id === $illustrationId) {
                $hasIllustration = true;
                break;
            }
        }
        if (!$hasIllustration) {
            $illustrationId = 0;
        }

        $poster = [
            'file_id' => $illustrationId,
            'position' => EventPoster::normalizePosition($state['position'] ?? EventPoster::POSITION_LEFT),
            'show_gallery' => $illustrationId > 0 && !empty($state['show_gallery']),
            'show_files' => !empty($state['show_files']),
            'presentation' => EventPoster::normalizePresentation($state['presentation'] ?? EventPoster::PRESENTATION_CLASSIC),
            'text_side' => GalleryPresentation::normalizeTextSide($state['text_side'] ?? null),
            'text_width' => GalleryPresentation::normalizeTextWidth($state['text_width'] ?? null),
            'presentation_options' => GalleryPresentation::normalizePresentationOptions(
                $state['presentation_options'] ?? []
            ),
        ];

        return self::applyPosterMedia($event, $imageFiles, $documentFiles, $poster, false);
    }

    /**
     * Published events of one events container, including past ones, for the
     * collapsed builder history.
     *
     * @param int[] $selectedRootIds event ids currently kept in the container draft
     * @return array<int, array<string, mixed>>
     */
    public static function publishedHistory(int $containerId, array $selectedRootIds): array
    {
        if ($containerId <= 0) {
            return [];
        }

        $publications = EventPublication::find()
            ->where([
                'container_id' => $containerId,
                'state' => [EventPublication::STATE_PUBLISHED, EventPublication::STATE_CANCELLED_VISIBLE],
            ])
            ->orderBy(['published_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        if (empty($publications)) {
            return [];
        }

        $rootIds = array_values(array_unique(array_filter(array_map(
            static fn(EventPublication $publication): int => (int)$publication->event_id,
            $publications
        ))));
        $entries = CalendarEntry::find()
            ->where(['id' => $rootIds])
            ->indexBy('id')
            ->all();
        $posterMap = self::posterMap($rootIds);
        $filesByEvent = self::attachedFilesByEvent($rootIds);
        $selected = array_fill_keys(array_map('intval', $selectedRootIds), true);

        $history = [];
        foreach ($publications as $publication) {
            $rootId = (int)$publication->event_id;
            if ($rootId <= 0) {
                continue;
            }

            $entry = $entries[$rootId] ?? null;
            $isPast = false;
            $event = null;
            if ($entry !== null) {
                try {
                    $isPast = (bool)$entry->isPast();
                    $event = self::baseEventData($entry);
                } catch (\Throwable $e) {
                    Yii::error($e, 'vitrine');
                    $event = null;
                }
            }

            if ($event === null) {
                $event = [
                    'event_id' => $rootId,
                    'title' => 'Événement #' . $rootId,
                    'start' => '',
                    'end' => '',
                    'date_label' => '',
                    'time_label' => '',
                    'location' => '',
                    'description' => '',
                    'full_description' => '',
                    'url' => '',
                    'cancelled' => $publication->state === EventPublication::STATE_CANCELLED_VISIBLE,
                ];
            }

            $contentModel = $entry !== null ? $entry->content : null;
            $event['root_event_id'] = $rootId;
            $event['created_at'] = $contentModel !== null && !empty($contentModel->created_at)
                ? (string)$contentModel->created_at
                : null;
            $event['updated_at'] = $contentModel !== null && !empty($contentModel->updated_at)
                ? (string)$contentModel->updated_at
                : null;
            $event['missing'] = $entry === null;
            $event['is_past'] = $isPast;
            $event['tagged'] = EventTagService::isTagged($rootId);
            $event['pending_removal'] = !isset($selected[$rootId]);

            $imageFiles = [];
            $documentFiles = [];
            foreach ($filesByEvent[$rootId] ?? [] as $file) {
                if (self::isImageFile($file)) {
                    $imageFiles[] = $file;
                } else {
                    $documentFiles[] = $file;
                }
            }

            $poster = $posterMap[$rootId] ?? [
                'file_id' => 0,
                'position' => EventPoster::POSITION_LEFT,
                'show_gallery' => false,
                'show_files' => false,
                'presentation' => EventPoster::PRESENTATION_CLASSIC,
                'text_side' => GalleryPresentation::DEFAULT_TEXT_SIDE,
                'text_width' => GalleryPresentation::DEFAULT_TEXT_WIDTH,
                'presentation_options' => GalleryPresentation::defaultPresentationOptions(),
            ];

            $history[] = self::applyPosterMedia($event, $imageFiles, $documentFiles, $poster, true);
        }

        // Most recent event first; entries without a start date go last.
        usort($history, static function (array $a, array $b): int {
            $aStart = (string)($a['start'] ?? '');
            $bStart = (string)($b['start'] ?? '');
            if ($aStart === '' && $bStart === '') {
                return ((int)($b['event_id'] ?? 0)) <=> ((int)($a['event_id'] ?? 0));
            }
            if ($aStart === '') {
                return 1;
            }
            if ($bStart === '') {
                return -1;
            }
            $comparison = strcmp($bStart, $aStart);

            return $comparison !== 0 ? $comparison : ((int)($b['event_id'] ?? 0)) <=> ((int)($a['event_id'] ?? 0));
        });

        return $history;
    }

    /**
     * Formatted created/updated labels for one history row.
     *
     * @param array<string, mixed> $event
     * @return array{created: string, updated: string}
     */
    public static function historyDateLabels(array $event): array
    {
        $created = trim((string)($event['created_at'] ?? ''));
        $updated = trim((string)($event['updated_at'] ?? ''));
        $createdLabel = '';
        $updatedLabel = '';
        $createdTs = $created !== '' ? strtotime($created) : false;
        $updatedTs = $updated !== '' ? strtotime($updated) : false;
        if ($createdTs !== false) {
            $createdLabel = 'Créé le ' . Yii::$app->formatter->asDate($createdTs, 'short');
        }
        if ($updatedTs !== false && ($createdTs === false || $updatedTs > $createdTs)) {
            $updatedLabel = 'Modifié le ' . Yii::$app->formatter->asDatetime($updatedTs, 'short');
        }

        return [
            'created' => $createdLabel,
            'updated' => $updatedLabel,
        ];
    }

    /**
     * @param array<string, mixed> $event
     */
    public static function historyDateLine(array $event): string
    {
        return trim(implode(' · ', array_filter([
            trim((string)($event['date_label'] ?? '')),
            trim((string)($event['time_label'] ?? '')),
        ])));
    }

    /**
     * Thumbnail of a published event: chosen illustration, otherwise the first
     * attached photo.
     *
     * @param array<string, mixed> $event
     * @param array<string, mixed>|null $posterEntry
     */
    public static function historyThumb(array $event, ?array $posterEntry): string
    {
        $chosenId = (int)($posterEntry['file_id'] ?? 0);
        $first = '';
        $chosen = '';
        foreach ((array)($event['candidate_images'] ?? []) as $candidate) {
            $thumb = trim((string)($candidate['thumb'] ?? ''));
            if ($thumb === '') {
                continue;
            }
            if ($first === '') {
                $first = $thumb;
            }
            if ($chosenId > 0 && (int)($candidate['id'] ?? 0) === $chosenId) {
                $chosen = $thumb;
                break;
            }
        }

        return $chosen !== '' ? $chosen : $first;
    }

    /**
     * @param array<string, mixed> $event
     * @return array<int, array{text: string, class: string}>
     */
    public static function historyBadges(array $event, bool $pendingRemoval, ?string $changedAt = null): array
    {
        $badges = [];
        if (!empty($event['cancelled'])) {
            $badges[] = ['text' => 'Annulé', 'class' => 'text-bg-danger'];
        }
        if (!empty($event['is_past'])) {
            $badges[] = ['text' => 'Terminé', 'class' => 'text-bg-secondary'];
        }
        if (!empty($event['missing'])) {
            $badges[] = ['text' => 'Introuvable dans Calendar', 'class' => 'text-bg-secondary'];
        } elseif (empty($event['tagged'])) {
            $badges[] = ['text' => 'Hors tag Vitrine', 'class' => 'text-bg-warning'];
        }
        if ($pendingRemoval) {
            $badges[] = ['text' => 'Retrait prévu à la prochaine publication', 'class' => 'text-bg-warning'];
        } elseif ($changedAt !== null && $changedAt !== '') {
            $changedTs = strtotime($changedAt);
            $badges[] = [
                'text' => 'Modifié depuis la publication'
                    . ($changedTs !== false ? ' (' . Yii::$app->formatter->asDatetime($changedTs, 'short') . ')' : ''),
                'class' => 'text-bg-warning',
            ];
        }

        return $badges;
    }

    /**
     * Refresh the events frozen in a published snapshot from the live Calendar
     * entries. Only events already selected at publication are considered; new
     * events still require a new publication. Deleted, past or non-public
     * events disappear immediately, cancelled events follow the block option
     * and edited fields/media are updated live.
     *
     * @param array<int, array<string, mixed>> $storedEvents
     * @param array<string, mixed> $content
     * @return array<int, array<string, mixed>>
     */
    public static function refreshPublishedEvents(array $storedEvents, array $content, array $cancelledVisibleRootIds = []): array
    {
        $showCancelled = !empty($content['show_cancelled']);
        $refreshed = [];

        foreach ($storedEvents as $stored) {
            if (!is_array($stored)) {
                continue;
            }

            $eventId = (int)($stored['event_id'] ?? 0);
            if ($eventId <= 0) {
                // Legacy snapshot entries without a reliable event id stay frozen.
                $refreshed[] = $stored;
                continue;
            }

            $rootId = EventTagService::resolveRootEventId($eventId);
            if (!EventTagService::isTagged($rootId)) {
                continue;
            }

            $entry = CalendarEntry::findOne($eventId);
            if ($entry === null) {
                continue;
            }

            $contentModel = $entry->content;
            if ($contentModel === null
                || (int)$contentModel->state !== Content::STATE_PUBLISHED
                || (int)$contentModel->visibility !== Content::VISIBILITY_PUBLIC) {
                continue;
            }

            try {
                if ($entry->isPast()) {
                    continue;
                }
                $live = self::baseEventData($entry);
            } catch (\Throwable $e) {
                Yii::error($e, 'vitrine');
                continue;
            }

            if ($live === null) {
                continue;
            }
            $isCancelledVisible = in_array($rootId, array_map('intval', $cancelledVisibleRootIds), true);
            if (!empty($live['cancelled']) && !$showCancelled && !$isCancelledVisible) {
                continue;
            }
            if (!empty($live['cancelled']) && $isCancelledVisible) {
                // State cancelled_visible implies showing the badge.
            }

            $event = array_merge($stored, $live);
            $event['root_event_id'] = $rootId;
            if (self::hasFileMediaFields($stored)) {
                $event = self::refreshEventFileMedia($event, $eventId);
            }
            $refreshed[] = $event;
        }

        return $refreshed;
    }

    private static function hasFileMediaFields(array $event): bool
    {
        foreach (['illustration_file_id', 'illustration', 'other_images', 'gallery_file_ids', 'documents', 'document_file_ids'] as $key) {
            if (array_key_exists($key, $event)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Re-resolve the selected event attachment files for a published event and
     * silently drop deleted or detached files.
     */
    private static function refreshEventFileMedia(array $event, int $eventId): array
    {
        $illustrationId = (int)($event['illustration_file_id'] ?? 0);
        if ($illustrationId <= 0 && is_array($event['illustration'] ?? null)) {
            $illustrationId = (int)($event['illustration']['file_id'] ?? 0);
        }

        $illustrationFile = self::findEventImageFile($eventId, $illustrationId);
        $event['illustration'] = $illustrationFile !== null
            ? self::imagePresentation($illustrationFile, ImageVariant::WIDTH_CARD)
            : null;
        $event['illustration_file_id'] = $illustrationFile !== null ? (int)$illustrationFile->id : null;

        $galleryIds = array_values(array_unique(array_filter(array_map('intval', (array)($event['gallery_file_ids'] ?? [])))));
        $otherImages = [];
        foreach ($galleryIds as $fileId) {
            $file = self::findEventImageFile($eventId, $fileId);
            if ($file !== null) {
                $otherImages[] = self::imagePresentation($file, ImageVariant::WIDTH_CARD);
            }
        }
        $event['other_images'] = $otherImages;
        $event['gallery_file_ids'] = array_map(
            static fn(array $item): int => (int)($item['file_id'] ?? 0),
            $otherImages
        );

        $documentIds = array_values(array_unique(array_filter(array_map('intval', (array)($event['document_file_ids'] ?? [])))));
        $documents = [];
        foreach ($documentIds as $fileId) {
            $file = self::findAttachedFile($eventId, $fileId);
            if ($file !== null && !self::isImageFile($file)) {
                $documents[] = self::documentPresentation($file);
            }
        }
        $event['documents'] = $documents;
        $event['document_file_ids'] = array_map(
            static fn(array $item): int => (int)($item['file_id'] ?? 0),
            $documents
        );

        return $event;
    }

    /**
     * Whether an event attachment file is displayed in at least one published page snapshot.
     */
    public static function isEventFilePubliclyAllowed(int $fileId): bool
    {
        if ($fileId <= 0) {
            return false;
        }

        $snapshots = PageVersion::find()
            ->alias('v')
            ->innerJoin(['p' => Page::tableName()], 'p.published_version_id = v.id')
            ->select('v.snapshot_json')
            ->column();

        foreach ($snapshots as $json) {
            $data = Json::decode((string)$json);

            foreach ((array)($data['containers'] ?? []) as $container) {
                if ((string)($container['type'] ?? '') !== 'events') {
                    continue;
                }

                $containerId = (int)($container['id'] ?? 0);
                $containerContent = is_array($container['content'] ?? null) ? $container['content'] : [];
                foreach ((array)($containerContent['events'] ?? []) as $event) {
                    $eventId = EventTagService::resolveRootEventId((int)($event['event_id'] ?? 0));
                    if ($eventId <= 0 || !EventTagService::isTagged($eventId)) {
                        continue;
                    }
                    $publication = \humhub\modules\vitrine\models\EventPublication::find()
                        ->where([
                            'event_id' => $eventId,
                            'container_id' => $containerId,
                            'state' => [\humhub\modules\vitrine\models\EventPublication::STATE_PUBLISHED, \humhub\modules\vitrine\models\EventPublication::STATE_CANCELLED_VISIBLE],
                        ])
                        ->one();
                    if ($publication === null) {
                        continue;
                    }
                    $imageMatch = (int)($event['illustration_file_id'] ?? 0) === $fileId;
                    if (!$imageMatch) {
                        foreach ((array)($event['gallery_file_ids'] ?? []) as $id) {
                            if ((int)$id === $fileId) {
                                $imageMatch = true;
                                break;
                            }
                        }
                    }
                    if (!$imageMatch && is_array($event['illustration'] ?? null)
                        && (int)($event['illustration']['file_id'] ?? 0) === $fileId) {
                        $imageMatch = true;
                    }

                    $documentMatch = false;
                    foreach ((array)($event['document_file_ids'] ?? []) as $id) {
                        if ((int)$id === $fileId) {
                            $documentMatch = true;
                            break;
                        }
                    }

                    if (($imageMatch || $documentMatch)
                        && self::isSnapshotEventStillDisplayable($event, $containerContent)) {
                        if ($imageMatch) {
                            $usage = \humhub\modules\vitrine\models\MediaUsage::findOne($fileId);
                            if ($usage === null
                                || !$usage->isPublished()
                                || $usage->target_type !== \humhub\modules\vitrine\models\MediaUsage::TARGET_CALENDAR_EVENT
                                || (int)$usage->target_id !== $eventId) {
                                continue;
                            }
                        }
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Whether an event frozen in a snapshot is still publicly displayable.
     */
    private static function isSnapshotEventStillDisplayable(array $event, array $containerContent): bool
    {
        $eventId = (int)($event['event_id'] ?? 0);
        if ($eventId <= 0) {
            return false;
        }

        $entry = CalendarEntry::findOne($eventId);
        if ($entry === null) {
            return false;
        }

        $contentModel = $entry->content;
        if ($contentModel === null
            || (int)$contentModel->state !== Content::STATE_PUBLISHED
            || (int)$contentModel->visibility !== Content::VISIBILITY_PUBLIC) {
            return false;
        }

        try {
            if ($entry->isPast()) {
                return false;
            }
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
            return false;
        }

        if ($entry->closed && empty($containerContent['show_cancelled'])) {
            return false;
        }

        return true;
    }

    public static function eventFileUrl(int $fileId, int $width = ImageVariant::WIDTH_CARD): string
    {
        return Url::to([
            '/vitrine/media/event-file',
            'id' => $fileId,
            'w' => ImageVariant::normalizeWidth($width),
        ]);
    }

    public static function eventDocumentUrl(int $fileId): string
    {
        return Url::to(['/vitrine/media/event-document', 'id' => $fileId]);
    }

    /**
     * Plain text, readable version of a HumHub RichText event description.
     */
    public static function plainDescription(string $description): string
    {
        $text = trim($description);
        if ($text === '') {
            return '';
        }

        // Remove inline images/attachments from the event text.
        $text = preg_replace('/!\[[^\]]*\]\([^)]*\)/u', '', $text);
        // Keep only the readable label of linked files.
        $text = preg_replace('/\[([^\]]*)\]\(file-guid:[^)]*\)/u', '$1', $text);

        try {
            $text = RichTextToPlainTextConverter::process($text);
        } catch (\Throwable $e) {
            $text = html_entity_decode(strip_tags((string)$text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $text = str_replace(["\r\n", "\r"], "\n", (string)$text);
        // Remove orphan Markdown markers left behind by stripped images.
        $text = preg_replace('/^[ \t]*[#|]+[ \t]*$/m', '', $text);
        // Remove heading markers while keeping the heading text.
        $text = preg_replace('/^[ \t]{0,3}#{1,6}[ \t]+/m', '', $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text);
        $text = preg_replace('/[ \t]+$/m', '', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim((string)$text);
    }

    /**
     * Build the common live presentation of a calendar entry.
     *
     * @return array<string, mixed>|null
     */
    private static function baseEventData($entry): ?array
    {
        $start = $entry->getStartDateTime();
        $end = $entry->getEndDateTime();
        $title = trim((string)$entry->getTitle());
        if ($title === '') {
            return null;
        }

        $description = self::plainDescription((string)$entry->getDescription());
        $location = method_exists($entry, 'getLocation')
            ? trim(strip_tags((string)$entry->getLocation()))
            : '';

        $eventId = 0;
        if (method_exists($entry, 'getId')) {
            $eventId = (int)$entry->getId();
        } elseif (isset($entry->id)) {
            $eventId = (int)$entry->id;
        }

        $cancelled = false;
        if ($entry instanceof CalendarEntry) {
            $cancelled = (bool)$entry->closed;
        } elseif (isset($entry->closed)) {
            $cancelled = (bool)$entry->closed;
        }

        return [
            'event_id' => $eventId,
            'title' => $title,
            'start' => $start ? $start->format(DATE_ATOM) : '',
            'end' => $end ? $end->format(DATE_ATOM) : '',
            'date_label' => $start ? Yii::$app->formatter->asDate($start, 'long') : '',
            'time_label' => $start ? Yii::$app->formatter->asTime($start, 'short') : '',
            'location' => $location,
            'description' => mb_strlen($description) > 280
                ? mb_substr($description, 0, 277) . '…'
                : $description,
            'full_description' => $description,
            'url' => (string)$entry->getUrl(),
            'cancelled' => $cancelled,
        ];
    }

    /**
     * @param int[] $eventIds
     * @return array<int, File[]>
     */
    private static function attachedFilesByEvent(array $eventIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $eventIds))));
        if (empty($ids)) {
            return [];
        }

        $files = File::find()
            ->where([
                'object_model' => CalendarEntry::class,
                'object_id' => array_map('strval', $ids),
            ])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $grouped = array_fill_keys($ids, []);
        foreach ($files as $file) {
            $eventId = (int)$file->object_id;
            if (isset($grouped[$eventId])) {
                $grouped[$eventId][] = $file;
            }
        }

        return $grouped;
    }

    private static function findAttachedFile(int $eventId, int $fileId): ?File
    {
        if ($eventId <= 0 || $fileId <= 0) {
            return null;
        }

        return File::find()->where([
            'id' => $fileId,
            'object_model' => CalendarEntry::class,
            'object_id' => (string)$eventId,
        ])->one();
    }

    private static function findEventImageFile(int $eventId, int $fileId): ?File
    {
        $file = self::findAttachedFile($eventId, $fileId);

        return $file !== null && self::isImageFile($file) ? $file : null;
    }

    private static function isImageFile(File $file): bool
    {
        return str_starts_with(strtolower((string)$file->mime_type), 'image/');
    }

    private static function attachmentTitle(File $file): string
    {
        $title = trim((string)$file->title);
        if ($title !== '') {
            return $title;
        }

        $name = trim((string)$file->file_name);

        return $name !== '' ? $name : 'Document';
    }

    /**
     * @return array<string, mixed>
     */
    private static function imagePresentation(File $file, int $width): array
    {
        $title = self::attachmentTitle($file);
        $fileId = (int)$file->id;

        return [
            'file_id' => $fileId,
            'url' => self::eventFileUrl($fileId, $width),
            'full' => self::eventFileUrl($fileId, ImageVariant::WIDTH_VIEWER),
            'title' => $title,
            'alt' => $title,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function documentPresentation(File $file): array
    {
        $fileId = (int)$file->id;
        $title = self::attachmentTitle($file);
        $fileName = trim((string)$file->file_name);

        return [
            'file_id' => $fileId,
            'title' => $title,
            'file_name' => $fileName !== '' ? $fileName : $title,
            'url' => self::eventDocumentUrl($fileId),
            'mime_type' => (string)$file->mime_type,
            'type_label' => self::documentTypeLabel($file),
            'size_label' => self::formatFileSize((int)$file->size),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function candidateImageData(File $file): array
    {
        $fileId = (int)$file->id;

        return [
            'id' => $fileId,
            'title' => self::attachmentTitle($file),
            'file_name' => (string)$file->file_name,
            'thumb' => self::eventFileUrl($fileId, ImageVariant::WIDTH_THUMB),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function candidateDocumentData(File $file): array
    {
        return [
            'id' => (int)$file->id,
            'title' => self::attachmentTitle($file),
            'file_name' => (string)$file->file_name,
            'mime_type' => (string)$file->mime_type,
            'type_label' => self::documentTypeLabel($file),
            'size_label' => self::formatFileSize((int)$file->size),
        ];
    }

    private static function documentTypeLabel(File $file): string
    {
        $extension = pathinfo((string)$file->file_name, PATHINFO_EXTENSION);
        $extension = strtoupper(trim((string)$extension));

        if ($extension !== '') {
            return mb_substr($extension, 0, 8);
        }

        if (strtolower((string)$file->mime_type) === 'application/pdf') {
            return 'PDF';
        }

        return 'Fichier';
    }

    public static function formatFileSize(int $bytes): string
    {
        $bytes = max(0, $bytes);

        if ($bytes < 1024) {
            return $bytes . ' o';
        }

        if ($bytes < 1048576) {
            return self::formatDecimal($bytes / 1024) . ' Ko';
        }

        return self::formatDecimal($bytes / 1048576) . ' Mo';
    }

    private static function formatDecimal(float $value): string
    {
        $decimals = $value < 10 ? 1 : 0;
        $formatted = number_format($value, $decimals, ',', ' ');

        if ($decimals === 1) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return $formatted;
    }
}
