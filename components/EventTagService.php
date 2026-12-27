<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\calendar\models\CalendarEntry;
use humhub\modules\file\models\File;
use humhub\modules\vitrine\models\EventPublication;
use humhub\modules\vitrine\models\EventTag;
use Yii;
use yii\db\Query;

/**
 * Backend controlled Vitrine tag on calendar events (root event id for a
 * recurrent series) and publication state per page/container.
 */
class EventTagService
{
    public static function resolveRootEventId(int $eventId): int
    {
        if ($eventId <= 0) {
            return 0;
        }

        $seen = [];
        $current = $eventId;
        while ($current > 0 && !isset($seen[$current])) {
            $seen[$current] = true;
            $parent = (int)(new Query())
                ->select('parent_event_id')
                ->from('calendar_entry')
                ->where(['id' => $current])
                ->scalar();
            if ($parent <= 0) {
                return $current;
            }
            $current = $parent;
        }

        return $eventId;
    }

    public static function isTagged(int $eventId): bool
    {
        $rootId = self::resolveRootEventId($eventId);
        if ($rootId <= 0) {
            return false;
        }

        return (int)EventTag::find()
            ->select('is_vitrine')
            ->where(['event_id' => $rootId])
            ->scalar() === 1;
    }

    public static function tag(int $eventId): ?EventTag
    {
        $rootId = self::resolveRootEventId($eventId);
        if ($rootId <= 0) {
            return null;
        }
        $tag = EventTag::findOne($rootId);
        if ($tag === null) {
            $tag = new EventTag(['event_id' => $rootId, 'is_vitrine' => 0]);
        }

        return $tag;
    }

    /**
     * Whether the event is currently displayed on at least one published page.
     */
    public static function hasActivePublication(int $eventId): bool
    {
        $rootId = self::resolveRootEventId($eventId);
        if ($rootId <= 0) {
            return false;
        }

        return EventPublication::find()
            ->where([
                'event_id' => $rootId,
                'state' => [EventPublication::STATE_PUBLISHED, EventPublication::STATE_CANCELLED_VISIBLE],
            ])
            ->exists();
    }

    /**
     * Change the Vitrine tag and apply the untag consequences.
     *
     * @param string $decision '' when not active, 'remove_site' or 'keep_cancelled'
     * @return array{changed: bool, warning: ?string}
     */
    public static function setTagged(int $eventId, bool $tagged, ?int $userId = null, string $decision = ''): array
    {
        $rootId = self::resolveRootEventId($eventId);
        if ($rootId <= 0) {
            return ['changed' => false, 'warning' => null];
        }

        $userId = $userId ?: (Yii::$app->user->id ?: null);
        $tag = self::tag($rootId);
        $wasTagged = $tag !== null && $tag->isTagged();
        $isActive = self::hasActivePublication($rootId);

        if ($decision === 'abandon') {
            return ['changed' => false, 'warning' => null];
        }

        if ($decision === 'keep_cancelled') {
            // Keep the tag so the event remains displayed, mark it cancelled
            // and publish the cancellation state visibly.
            if ($wasTagged && $isActive) {
                CalendarEntry::updateAll(
                    ['closed' => 1],
                    ['or', ['id' => $rootId], ['parent_event_id' => $rootId]],
                );
                self::setActivePublicationsState($rootId, EventPublication::STATE_CANCELLED_VISIBLE);
            }
            return ['changed' => false, 'warning' => null];
        }

        if (!$tagged) {
            if ($wasTagged) {
                if ($isActive) {
                    if ($decision === 'remove_site') {
                        $tag->is_vitrine = 0;
                        $tag->tagged_at = null;
                        $tag->tagged_by = null;
                        $tag->save(false);
                        self::unpublishEvent($rootId);
                    } else {
                        // UI must have displayed the warning first.
                        return ['changed' => false, 'warning' => self::untagWarningText()];
                    }
                } else {
                    $tag->is_vitrine = 0;
                    $tag->tagged_at = null;
                    $tag->tagged_by = null;
                    $tag->save(false);
                    // Not yet published: remove draft reservations.
                    EventPublication::deleteAll([
                        'event_id' => $rootId,
                        'state' => EventPublication::STATE_RESERVED,
                    ]);
                }
            }
            return ['changed' => true, 'warning' => null];
        }

        if (!$wasTagged) {
            $tag->is_vitrine = 1;
            $tag->tagged_at = date('Y-m-d H:i:s');
            $tag->tagged_by = $userId;
            $tag->save(false);
        }

        return ['changed' => !$wasTagged, 'warning' => null];
    }

    public static function untagWarningText(): string
    {
        return "Cet événement est actuellement visible sur le site. En retirant le tag Vitrine, il ne sera plus affiché. "
            . "Ne s'agit-il pas d'une annulation de l'événement auquel cas le public doit impérativement être averti ?";
    }

    public static function setActivePublicationsState(int $rootEventId, string $state): void
    {
        $now = date('Y-m-d H:i:s');
        foreach (EventPublication::find()
            ->where(['event_id' => $rootEventId, 'state' => [EventPublication::STATE_PUBLISHED, EventPublication::STATE_CANCELLED_VISIBLE]])
            ->all() as $publication) {
            $publication->state = $state;
            $publication->updated_at = $now;
            $publication->save(false);
        }
    }

    public static function unpublishEvent(int $rootEventId): void
    {
        $now = date('Y-m-d H:i:s');
        foreach (EventPublication::find()
            ->where(['event_id' => $rootEventId, 'state' => [EventPublication::STATE_PUBLISHED, EventPublication::STATE_CANCELLED_VISIBLE]])
            ->all() as $publication) {
            $publication->state = EventPublication::STATE_UNPUBLISHED;
            $publication->unpublished_at = $now;
            $publication->updated_at = $now;
            $publication->save(false);
        }

        EventPublication::deleteAll([
            'event_id' => $rootEventId,
            'state' => EventPublication::STATE_RESERVED,
        ]);

        // Event media leave the published set (but remain reusable on the
        // same event, as required by the event media rule).
        MediaUsageService::publishTarget(
            \humhub\modules\vitrine\models\MediaUsage::TARGET_CALENDAR_EVENT,
            $rootEventId,
            [],
            [],
            'Evenement #' . $rootEventId,
        );
    }

    /**
     * Synchronize event reservation rows for a draft container.
     *
     * @param int[] $selectedRootEventIds
     * @param string[] $errors
     */
    public static function reserveContainer(int $pageId, int $containerId, array $selectedRootEventIds, ?int $userId = null, array &$errors = []): void
    {
        $selected = array_values(array_unique(array_filter(array_map([self::class, 'resolveRootEventId'], array_map('intval', $selectedRootEventIds)))));
        foreach ($selected as $rootId) {
            if (!self::isTagged($rootId)) {
                $errors[] = 'Un evenement selectionne n est pas tague Vitrine.';
                return;
            }
        }

        $now = date('Y-m-d H:i:s');
        $userId = $userId ?: (Yii::$app->user->id ?: null);
        $rows = EventPublication::find()->where(['container_id' => $containerId])->all();
        $byRoot = [];
        foreach ($rows as $row) {
            $byRoot[(int)$row->event_id] = $row;
        }

        foreach ($selected as $rootId) {
            $row = $byRoot[$rootId] ?? null;
            if ($row === null) {
                $row = new EventPublication([
                    'event_id' => $rootId,
                    'page_id' => $pageId ?: null,
                    'container_id' => $containerId ?: null,
                    'state' => EventPublication::STATE_RESERVED,
                    'reserved_at' => $now,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
                $row->save(false);
                continue;
            }

            $row->page_id = $pageId ?: null;
            if ($row->state === EventPublication::STATE_UNPUBLISHED) {
                $row->state = EventPublication::STATE_RESERVED;
                $row->reserved_at = $now;
                $row->unpublished_at = null;
                $row->updated_by = $userId;
                $row->save(false);
            } elseif ($row->state === EventPublication::STATE_RESERVED) {
                $row->updated_by = $userId;
                $row->save(false);
            }
        }

        foreach ($byRoot as $rootId => $row) {
            if (!in_array($rootId, $selected, true) && $row->state === EventPublication::STATE_RESERVED) {
                $row->delete();
            }
        }
    }

    /**
     * Publish event containers of one page snapshot and update event media.
     *
     * @param array<int, array{container_id:int, event_ids:int[], show_cancelled:bool}> $containers
     * @param string[] $errors
     */
    public static function publishPageEvents(int $pageId, array $containers, ?int $userId = null, array &$errors = []): void
    {
        $now = date('Y-m-d H:i:s');
        $userId = $userId ?: (Yii::$app->user->id ?: null);
        $publishedRoots = [];

        foreach ($containers as $config) {
            $containerId = (int)($config['container_id'] ?? 0);
            $showCancelled = !empty($config['show_cancelled']);
            $eventIds = array_values(array_unique(array_filter(array_map([self::class, 'resolveRootEventId'], array_map('intval', (array)($config['event_ids'] ?? []))))));

            $existingRows = EventPublication::find()
                ->where(['container_id' => $containerId])
                ->indexBy('event_id')
                ->all();

            foreach ($eventIds as $rootId) {
                if (!self::isTagged($rootId)) {
                    $errors[] = 'Evenement #' . $rootId . ' non tague Vitrine.';
                    return;
                }

                $row = $existingRows[$rootId] ?? null;
                $wasCancelledVisible = $row !== null && $row->state === EventPublication::STATE_CANCELLED_VISIBLE;
                if ($row === null) {
                    $row = new EventPublication([
                        'event_id' => $rootId,
                        'page_id' => $pageId,
                        'container_id' => $containerId,
                        'created_by' => $userId,
                    ]);
                }
                $row->page_id = $pageId;
                $row->state = $wasCancelledVisible
                    ? EventPublication::STATE_CANCELLED_VISIBLE
                    : EventPublication::STATE_PUBLISHED;
                $row->reserved_at = $row->reserved_at ?: $now;
                $row->published_at = $now;
                $row->unpublished_at = null;
                $row->updated_by = $userId;
                $row->save(false);
                $publishedRoots[$rootId] = true;
                unset($existingRows[$rootId]);
            }

            foreach ($existingRows as $row) {
                if (in_array($row->state, [EventPublication::STATE_PUBLISHED, EventPublication::STATE_CANCELLED_VISIBLE], true)) {
                    $row->state = EventPublication::STATE_UNPUBLISHED;
                    $row->unpublished_at = $now;
                    $row->updated_by = $userId;
                    $row->save(false);
                } elseif ($row->state === EventPublication::STATE_RESERVED) {
                    $row->delete();
                }
            }
        }

        // Any event container of this page no longer in the snapshot.
        $containerIds = array_map(static fn(array $c): int => (int)$c['container_id'], $containers);
        $otherQuery = EventPublication::find()->where(['page_id' => $pageId]);
        if (!empty($containerIds)) {
            $otherQuery->andWhere(['not in', 'container_id', $containerIds]);
        }
        $otherRows = $otherQuery->all();
        foreach ($otherRows as $row) {
            if (in_array($row->state, [EventPublication::STATE_PUBLISHED, EventPublication::STATE_CANCELLED_VISIBLE], true)) {
                $row->state = EventPublication::STATE_UNPUBLISHED;
                $row->unpublished_at = $now;
                $row->updated_by = $userId;
                $row->save(false);
            } elseif ($row->state === EventPublication::STATE_RESERVED) {
                $row->delete();
            }
        }

        $affectedRoots = [];
        foreach (EventPublication::find()->select('event_id')->where(['page_id' => $pageId])->column() as $id) {
            $affectedRoots[(int)$id] = true;
        }
        foreach (array_keys($publishedRoots) as $id) {
            $affectedRoots[(int)$id] = true;
        }

        foreach (array_keys($affectedRoots) as $rootId) {
            self::syncEventMediaAfterPublication((int)$rootId, $userId);
        }
    }

    public static function syncEventMediaAfterPublication(int $rootId, ?int $userId = null): void
    {
        $activeRows = EventPublication::find()
            ->where([
                'event_id' => $rootId,
                'state' => [EventPublication::STATE_PUBLISHED, EventPublication::STATE_CANCELLED_VISIBLE],
            ])
            ->all();

        if (empty($activeRows)) {
            // No live publication: withdraw event media from display.
            MediaUsageService::publishTarget(
                \humhub\modules\vitrine\models\MediaUsage::TARGET_CALENDAR_EVENT,
                $rootId,
                [],
                [],
                'Evenement #' . $rootId,
                $userId,
            );
            return;
        }

        $fileIds = self::displayedImageFileIds($rootId);
        $origins = [];
        foreach ($fileIds as $fileId) {
            $origins[$fileId] = \humhub\modules\vitrine\models\MediaUsage::ORIGIN_CALENDAR_FILE;
        }

        MediaUsageService::publishTarget(
            \humhub\modules\vitrine\models\MediaUsage::TARGET_CALENDAR_EVENT,
            $rootId,
            $fileIds,
            $origins,
            'Evenement #' . $rootId,
            $userId,
        );
    }

    /**
     * Displayed event image files: chosen illustration plus gallery images when
     * the gallery option is enabled (option B).
     *
     * @return int[]
     */
    public static function displayedImageFileIds(int $rootId): array
    {
        $poster = \humhub\modules\vitrine\models\EventPoster::find()->where(['event_id' => $rootId])->one();
        if ($poster === null) {
            return [];
        }

        $files = [];
        $illustrationId = (int)$poster->file_id;
        if ($illustrationId > 0) {
            $illustration = self::findEventImageFile($rootId, $illustrationId);
            if ($illustration !== null) {
                $files[] = (int)$illustration->id;
            }
        }

        if ((int)$poster->show_gallery === 1) {
            $attachments = File::find()
                ->where([
                    'object_model' => CalendarEntry::class,
                    'object_id' => (string)$rootId,
                ])
                ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
                ->all();
            foreach ($attachments as $file) {
                if ((int)$file->id === $illustrationId) {
                    continue;
                }
                if (str_starts_with(strtolower((string)$file->mime_type), 'image/')) {
                    $files[] = (int)$file->id;
                }
            }
        }

        return array_values(array_unique(array_filter($files)));
    }

    private static function findEventImageFile(int $eventId, int $fileId): ?File
    {
        $file = File::find()
            ->where([
                'id' => $fileId,
                'object_model' => CalendarEntry::class,
                'object_id' => (string)$eventId,
            ])
            ->one();

        return $file !== null && str_starts_with(strtolower((string)$file->mime_type), 'image/')
            ? $file
            : null;
    }

    public static function removeContainer(int $containerId): void
    {
        if ($containerId <= 0) {
            return;
        }

        EventPublication::deleteAll([
            'container_id' => $containerId,
            'state' => EventPublication::STATE_RESERVED,
        ]);
    }

    public static function removePage(int $pageId): void
    {
        if ($pageId <= 0) {
            return;
        }

        $roots = array_map('intval', EventPublication::find()
            ->select('event_id')
            ->where(['page_id' => $pageId])
            ->column());
        $now = date('Y-m-d H:i:s');
        foreach (EventPublication::find()->where(['page_id' => $pageId])->all() as $publication) {
            if (in_array($publication->state, [EventPublication::STATE_PUBLISHED, EventPublication::STATE_CANCELLED_VISIBLE], true)) {
                $publication->state = EventPublication::STATE_UNPUBLISHED;
                $publication->unpublished_at = $now;
                $publication->save(false);
            }
        }
        EventPublication::deleteAll([
            'page_id' => $pageId,
            'state' => EventPublication::STATE_RESERVED,
        ]);
        foreach (array_unique($roots) as $rootId) {
            self::syncEventMediaAfterPublication($rootId);
        }
    }

    /**
     * @return array<int, array<string, mixed>> Tagged upcoming events for the builder.
     */
    public static function taggedUpcomingRootIds(): array
    {
        return array_map('intval', EventTag::find()
            ->select('event_id')
            ->where(['is_vitrine' => 1])
            ->column());
    }
}
