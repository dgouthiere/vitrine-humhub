<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\calendar\models\CalendarEntry;
use humhub\modules\gallery_plus\models\GalleryImage;
use humhub\modules\vitrine\models\Container;
use humhub\modules\vitrine\models\EventPoster;
use humhub\modules\vitrine\models\MediaUsage;
use humhub\modules\vitrine\models\MemberPresentation;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\Page;
use humhub\modules\vitrine\models\PageVersion;
use Yii;
use yii\helpers\Url;

/**
 * Compares the live builder sources (page fields, containers, Calendar events,
 * GalleryPlus photos and validated member series) with the last published
 * snapshots to list unpublished changes and their oldest date.
 */
class PageChangeService
{
    /**
     * @var array<string, array{items: array<int, array<string, mixed>>, oldest_at: string|null, has_changes: bool}>
     */
    private static array $pageCache = [];

    /**
     * @var array<string, array{items: array<int, array<string, mixed>>, oldest_at: string|null, has_changes: bool}>
     */
    private static array $memberCache = [];

    public static function clearCache(): void
    {
        self::$pageCache = [];
        self::$memberCache = [];
    }

    public static function hasUnpublishedChanges(Page $page): bool
    {
        if (!$page->isPublished()) {
            return true;
        }

        return !empty(self::pageChanges($page)['items']);
    }

    /**
     * Unpublished changes of one published page, oldest first.
     *
     * @return array{items: array<int, array<string, mixed>>, oldest_at: string|null, has_changes: bool}
     */
    public static function pageChanges(Page $page): array
    {
        $pageId = (int)$page->id;
        if ($pageId <= 0 || !$page->isPublished()) {
            return ['items' => [], 'oldest_at' => null, 'has_changes' => false];
        }

        $cacheKey = $pageId . ':' . (int)$page->published_version_id;
        if (!isset(self::$pageCache[$cacheKey])) {
            $items = self::computePageChanges($page);
            self::sortItems($items);
            self::$pageCache[$cacheKey] = [
                'items' => $items,
                'oldest_at' => !empty($items) ? (string)($items[0]['date'] ?? '') : null,
                'has_changes' => !empty($items),
            ];
        }

        return self::$pageCache[$cacheKey];
    }

    /**
     * Unpublished changes of one events container (container + its published
     * events), used by the events builder banner and live status endpoint.
     *
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     oldest_at: string|null,
     *     has_changes: bool,
     *     event_changes: array<int, string>,
     *     event_count: int
     * }
     */
    public static function containerChangeSummary(Page $page, int $containerId): array
    {
        $summary = self::pageChanges($page);
        $items = [];
        $eventChanges = [];

        foreach ($summary['items'] as $item) {
            if ((int)($item['container_id'] ?? 0) !== $containerId) {
                continue;
            }
            $items[] = $item;
            if (($item['type'] ?? '') === 'event') {
                $rootId = (int)($item['root_event_id'] ?? 0);
                $date = (string)($item['date'] ?? '');
                if ($rootId > 0 && $date !== ''
                    && (!isset($eventChanges[$rootId]) || strtotime($date) < strtotime($eventChanges[$rootId]))) {
                    $eventChanges[$rootId] = $date;
                }
            }
        }
        self::sortItems($items);

        return [
            'items' => $items,
            'oldest_at' => !empty($items) ? (string)($items[0]['date'] ?? '') : null,
            'has_changes' => !empty($items),
            'event_changes' => $eventChanges,
            'event_count' => count($eventChanges),
        ];
    }

    /**
     * Pending changes of a member profile compared with its last validated
     * presentation (the one currently shown on the public site).
     *
     * @return array{items: array<int, array<string, mixed>>, oldest_at: string|null, has_changes: bool}
     */
    public static function memberChangeSummary(MemberProfile $profile): array
    {
        $profileId = (int)$profile->id;
        if ($profileId <= 0) {
            return ['items' => [], 'oldest_at' => null, 'has_changes' => false];
        }

        $presentation = MemberPresentation::find()
            ->where(['profile_id' => $profileId])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        if ($presentation === null) {
            return ['items' => [], 'oldest_at' => null, 'has_changes' => false];
        }

        $cacheKey = $profileId . ':' . (int)$presentation->id;
        if (!isset(self::$memberCache[$cacheKey])) {
            $items = self::computeMemberItems($profile, $presentation);
            self::sortItems($items);
            self::$memberCache[$cacheKey] = [
                'items' => $items,
                'oldest_at' => !empty($items) ? (string)($items[0]['date'] ?? '') : null,
                'has_changes' => !empty($items),
            ];
        }

        return self::$memberCache[$cacheKey];
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private static function sortItems(array &$items): void
    {
        usort($items, static function (array $a, array $b): int {
            $cmp = strcmp((string)($a['date'] ?? ''), (string)($b['date'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcmp((string)($a['label'] ?? ''), (string)($b['label'] ?? ''));
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function computePageChanges(Page $page): array
    {
        $version = $page->publishedVersion;
        if (!$version instanceof PageVersion) {
            return [];
        }

        $snapshot = $version->getDecodedSnapshot();
        $publishedAt = (string)($version->created_at ?: $page->published_at);
        $pageUrl = Url::to(['/vitrine/admin/edit', 'id' => $page->id]);
        $items = [];

        // 1. Page fields.
        $fields = [
            'title' => [(string)$page->title, (string)($snapshot['title'] ?? ''), 'titre'],
            'slug' => [(string)$page->slug, (string)($snapshot['slug'] ?? ''), 'identifiant'],
            'meta_description' => [(string)$page->meta_description, (string)($snapshot['meta_description'] ?? ''), 'description'],
            'is_home' => [(bool)$page->is_home, (bool)($snapshot['is_home'] ?? false), 'page d’accueil'],
            'show_in_menu' => [(bool)$page->show_in_menu, (bool)($snapshot['show_in_menu'] ?? true), 'affichage dans le menu'],
            'menu_label' => [(string)$page->menu_label, (string)($snapshot['menu_label'] ?? ''), 'libellé dans le menu'],
        ];
        $changedFields = [];
        foreach ($fields as [$live, $published, $label]) {
            if ($live != $published) {
                $changedFields[] = $label;
            }
        }
        if (!empty($changedFields)) {
            $items[] = [
                'type' => 'page',
                'label' => 'Informations de la page modifiées (' . implode(', ', $changedFields) . ')',
                'date' => (string)($page->updated_at ?: $publishedAt),
                'url' => $pageUrl,
                'action' => 'republish',
                'action_label' => 'Modifier la page',
            ];
        }

        // 2. Containers: settings, content, additions/removals and order.
        $containers = $page->getContainers()->all();
        $containersById = [];
        foreach ($containers as $container) {
            $containersById[(int)$container->id] = $container;
        }
        $snapshotContainers = [];
        $snapshotOrder = [];
        $liveContainers = array_values($containers);
        foreach ((array)($snapshot['containers'] ?? []) as $index => $snapshotContainer) {
            $sid = (int)($snapshotContainer['id'] ?? 0);
            if ($sid <= 0) {
                // Legacy snapshots may lack container ids: match by position
                // when the container type agrees.
                $candidate = $liveContainers[$index] ?? null;
                if ($candidate !== null && (string)($snapshotContainer['type'] ?? '') === $candidate->type) {
                    $sid = (int)$candidate->id;
                }
            }
            if ($sid > 0) {
                $snapshotContainers[$sid] = $snapshotContainer;
                $snapshotOrder[] = $sid;
            }
        }

        $liveOrder = [];
        foreach ($containers as $container) {
            $containerId = (int)$container->id;
            $liveOrder[] = $containerId;
            $snapshotContainer = $snapshotContainers[$containerId] ?? null;
            $typeLabel = $container->getTypeLabel();
            $containerUrl = Url::to(['/vitrine/admin/container', 'id' => $containerId]);
            $draftContentRaw = $container->getContent();
            $snapshotContentRaw = is_array($snapshotContainer['content'] ?? null) ? $snapshotContainer['content'] : [];
            $title = trim((string)($draftContentRaw['title'] ?? ''));
            $containerName = $title !== '' ? $title . ' (' . $typeLabel . ')' : $typeLabel;
            $containerDate = (string)($container->updated_at ?: ($page->updated_at ?: $publishedAt));

            if ($snapshotContainer === null) {
                $items[] = [
                    'type' => 'container',
                    'container_id' => $containerId,
                    'label' => 'Conteneur « ' . $containerName . ' » ajouté',
                    'date' => $containerDate,
                    'url' => $containerUrl,
                    'action' => 'container',
                    'action_label' => 'Ouvrir le conteneur',
                ];
                continue;
            }

            if ($container->type === Container::TYPE_GALLERY
                && (string)($draftContentRaw['source'] ?? 'selection') === 'latest'
                && empty($draftContentRaw['image_ids'])) {
                // Legacy "latest" draft blocks are compared with the frozen
                // photos of the published snapshot until they are edited.
                $draftContentRaw['image_ids'] = GalleryPhotoService::sanitizeIds(
                    (array)($snapshotContentRaw['image_ids'] ?? [])
                );
                $draftContentRaw['source'] = 'selection';
            }

            $draftSettings = self::normalize($container->getSettings());
            $snapshotSettings = self::normalize(is_array($snapshotContainer['settings'] ?? null) ? $snapshotContainer['settings'] : []);
            $draftContent = self::normalize(self::stripDynamicContent($container->type, $draftContentRaw));
            $snapshotContent = self::normalize(self::stripDynamicContent(
                (string)($snapshotContainer['type'] ?? $container->type),
                $snapshotContentRaw
            ));

            if ($draftSettings != $snapshotSettings || $draftContent != $snapshotContent) {
                $items[] = [
                    'type' => 'container',
                    'container_id' => $containerId,
                    'label' => 'Conteneur « ' . $containerName . ' » modifié',
                    'date' => $containerDate,
                    'url' => $containerUrl,
                    'action' => 'container',
                    'action_label' => 'Ouvrir le conteneur',
                ];
            }
        }

        foreach ($snapshotContainers as $sid => $snapshotContainer) {
            if (isset($containersById[$sid])) {
                continue;
            }
            $snapshotContent = is_array($snapshotContainer['content'] ?? null) ? $snapshotContainer['content'] : [];
            $title = trim((string)($snapshotContent['title'] ?? ''));
            $typeLabel = (string)(Container::typeOptions()[(string)($snapshotContainer['type'] ?? '')] ?? 'Conteneur');
            $removedName = $title !== '' ? $title . ' (' . $typeLabel . ')' : $typeLabel;
            $items[] = [
                'type' => 'container',
                'label' => 'Conteneur « ' . $removedName . ' » supprimé',
                'date' => (string)($page->updated_at ?: $publishedAt),
                'url' => $pageUrl,
                'action' => 'republish',
                'action_label' => 'Modifier la page',
            ];
        }

        $commonSnapshotOrder = array_values(array_intersect($snapshotOrder, $liveOrder));
        $commonLiveOrder = array_values(array_intersect($liveOrder, $snapshotOrder));
        if (count($commonSnapshotOrder) > 1 && $commonSnapshotOrder !== $commonLiveOrder) {
            $items[] = [
                'type' => 'container',
                'label' => 'Ordre des conteneurs modifié',
                'date' => (string)($page->updated_at ?: $publishedAt),
                'url' => $pageUrl,
                'action' => 'republish',
                'action_label' => 'Modifier la page',
            ];
        }

        // 3. Published events containers: live Calendar content changes and
        // presentation/media changes.
        $snapshotEventsById = [];
        foreach ($snapshotContainers as $sid => $snapshotContainer) {
            if ((string)($snapshotContainer['type'] ?? '') !== Container::TYPE_EVENTS) {
                continue;
            }
            $snapshotContent = is_array($snapshotContainer['content'] ?? null) ? $snapshotContainer['content'] : [];
            foreach ((array)($snapshotContent['events'] ?? []) as $storedEvent) {
                if (!is_array($storedEvent)) {
                    continue;
                }
                $storedId = (int)($storedEvent['event_id'] ?? 0);
                if ($storedId > 0) {
                    $snapshotEventsById[$storedId] = $storedEvent;
                }
            }

            $container = $containersById[$sid] ?? null;
            if ($container === null) {
                continue;
            }
            $containerUrl = Url::to(['/vitrine/admin/container', 'id' => $sid]);
            $draftContent = $container->getContent();
            $publishedAtTs = $publishedAt !== '' ? strtotime($publishedAt) : false;

            $liveEvents = [];
            try {
                foreach (CalendarEventService::upcoming($draftContent) as $liveEvent) {
                    $liveId = (int)($liveEvent['event_id'] ?? 0);
                    if ($liveId > 0) {
                        $liveEvents[$liveId] = $liveEvent;
                    }
                }
            } catch (\Throwable $e) {
                Yii::error($e, 'vitrine');
            }

            $posterDates = self::posterUpdateDates($snapshotEventsById);

            $eventItems = [];
            foreach ((array)($snapshotContent['events'] ?? []) as $storedEvent) {
                if (!is_array($storedEvent)) {
                    continue;
                }
                $eventId = (int)($storedEvent['event_id'] ?? 0);
                if ($eventId <= 0) {
                    continue;
                }
                $rootId = (int)($storedEvent['root_event_id'] ?? $eventId);
                $title = trim((string)($storedEvent['title'] ?? ''));
                $changeDates = [];

                $entry = CalendarEntry::findOne($eventId);
                if ($entry !== null) {
                    if ($title === '') {
                        $title = trim((string)$entry->getTitle());
                    }
                    $contentModel = $entry->content;
                    if ($contentModel !== null && $publishedAtTs !== false
                        && $contentModel->updated_at !== null
                        && strtotime((string)$contentModel->updated_at) > $publishedAtTs) {
                        $changeDates[] = (string)$contentModel->updated_at;
                    }
                }

                $liveEvent = $liveEvents[$eventId] ?? null;
                if ($liveEvent !== null) {
                    $keys = [
                        'presentation',
                        'text_side',
                        'text_width',
                        'presentation_options',
                        'illustration_file_id',
                        'illustration_position',
                        'gallery_file_ids',
                        'document_file_ids',
                    ];
                    $liveValues = [];
                    $storedValues = [];
                    foreach ($keys as $key) {
                        $liveValues[$key] = $liveEvent[$key] ?? null;
                        if (array_key_exists($key, $storedEvent)) {
                            $storedValues[$key] = $storedEvent[$key];
                        }
                    }
                    if (!self::sameWithDefaults($liveValues, $storedValues)) {
                        $posterDate = $posterDates[$eventId] ?? null;
                        $changeDates[] = (string)($posterDate ?: ($page->updated_at ?: $publishedAt));
                    }
                }

                if (empty($changeDates)) {
                    continue;
                }
                if ($title === '') {
                    $title = 'Événement #' . $eventId;
                }

                $oldest = $changeDates[0];
                foreach ($changeDates as $date) {
                    if (strtotime($date) < strtotime($oldest)) {
                        $oldest = $date;
                    }
                }
                $eventItems[$eventId] = [
                    'type' => 'event',
                    'container_id' => $sid,
                    'event_id' => $eventId,
                    'root_event_id' => $rootId,
                    'title' => $title,
                    'label' => 'Événement « ' . $title . ' » modifié depuis la publication',
                    'date' => $oldest,
                    'url' => $containerUrl,
                    'action' => 'republish',
                    'action_label' => 'Ouvrir le conteneur',
                ];
            }
            foreach ($eventItems as $eventItem) {
                $items[] = $eventItem;
            }
        }

        // 4. Photos frozen in published gallery containers that are no longer
        // tagged/available for this page.
        foreach ($snapshotContainers as $sid => $snapshotContainer) {
            if ((string)($snapshotContainer['type'] ?? '') !== Container::TYPE_GALLERY) {
                continue;
            }
            $snapshotContent = is_array($snapshotContainer['content'] ?? null) ? $snapshotContainer['content'] : [];
            $imageIds = GalleryPhotoService::sanitizeIds((array)($snapshotContent['image_ids'] ?? []));
            if (empty($imageIds)) {
                continue;
            }
            $containerUrl = Url::to(['/vitrine/admin/container', 'id' => $sid]);
            $images = GalleryImage::find()
                ->where(['id' => $imageIds])
                ->with(['file'])
                ->indexBy('id')
                ->all();
            foreach ($imageIds as $imageId) {
                $image = $images[$imageId] ?? null;
                if ($image !== null
                    && GalleryPhotoService::isImageAllowedForTarget($image, MediaUsage::TARGET_PAGE, (int)$page->id, true)) {
                    continue;
                }
                $fileId = $image !== null ? (int)$image->file_id : 0;
                $usage = $fileId > 0 ? MediaUsage::findOne($fileId) : null;
                $date = '';
                if ($usage !== null) {
                    $date = (string)($usage->withdrawn_at ?: ($usage->updated_at ?: ''));
                }
                if ($date === '') {
                    $date = (string)($page->updated_at ?: $publishedAt);
                }
                $title = $image !== null ? trim((string)$image->title) : '';
                if ($title === '' && $image !== null && $image->file !== null) {
                    $title = trim((string)$image->file->file_name);
                }
                if ($title === '') {
                    $title = '#' . $imageId;
                }
                $items[] = [
                    'type' => 'photo',
                    'container_id' => $sid,
                    'image_id' => $imageId,
                    'label' => 'Photo « ' . $title . ' » retirée ou plus taguée Vitrine',
                    'date' => $date,
                    'url' => $containerUrl,
                    'action' => 'container',
                    'action_label' => 'Ouvrir le conteneur',
                ];
            }
        }

        // 5. Member series/profile changes shown on pages with a members block.
        $membersContainerIds = [];
        foreach ($containers as $container) {
            if ($container->type === Container::TYPE_MEMBERS) {
                $membersContainerIds[] = (int)$container->id;
            }
        }
        if (!empty($membersContainerIds)) {
            $memberContainerId = $membersContainerIds[0];
            foreach (MemberService::currentPresentations() as $presentation) {
                $profile = $presentation->profile;
                if ($profile === null) {
                    continue;
                }
                $memberSummary = self::memberChangeSummary($profile);
                foreach ($memberSummary['items'] as $memberItem) {
                    $memberItem['container_id'] = $memberContainerId;
                    $items[] = $memberItem;
                }
            }
        }

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function computeMemberItems(MemberProfile $profile, MemberPresentation $presentation): array
    {
        $snapshot = $presentation->getDecodedSnapshot();
        $live = MemberService::buildSnapshot($profile);
        $name = trim((string)($live['first_name'] ?? '') . ' ' . (string)($live['last_name'] ?? ''));
        if ($name === '') {
            $name = trim((string)$profile->getDisplayName());
        }
        if ($name === '') {
            $name = 'Membre #' . (int)$profile->id;
        }

        $url = Url::to(['/vitrine/admin/member', 'id' => $profile->id]);
        $presentationDate = (string)($presentation->created_at ?: '');
        $profileDate = (string)($profile->updated_at ?: $presentationDate);
        $base = [
            'type' => 'member',
            'member_id' => (int)$profile->id,
            'url' => $url,
            'action' => 'member',
            'action_label' => 'Vérifier dans Membres',
        ];
        $items = [];

        $snapshotProfile = self::normalizeMemberProfileForComparison($snapshot);
        $liveProfile = self::normalizeMemberProfileForComparison($live);
        unset($snapshotProfile['series'], $liveProfile['series']);
        if (!self::sameWithDefaults($liveProfile, $snapshotProfile)) {
            $items[] = $base + [
                'label' => 'Membre « ' . $name . ' » — profil modifié',
                'date' => $profileDate,
            ];
        }

        $snapshotSeries = [];
        foreach ((array)($snapshot['series'] ?? []) as $series) {
            if (is_array($series) && (int)($series['series_id'] ?? 0) > 0) {
                $snapshotSeries[(int)$series['series_id']] = $series;
            }
        }
        $liveSeries = [];
        foreach ((array)($live['series'] ?? []) as $series) {
            if (is_array($series) && (int)($series['series_id'] ?? 0) > 0) {
                $liveSeries[(int)$series['series_id']] = $series;
            }
        }
        $liveModels = [];
        foreach ($profile->getSeries()->all() as $seriesModel) {
            $liveModels[(int)$seriesModel->id] = $seriesModel;
        }

        $addedOrRemoved = false;
        foreach ($snapshotSeries as $seriesId => $snapshotEntry) {
            if (isset($liveSeries[$seriesId])) {
                continue;
            }
            $addedOrRemoved = true;
            $title = trim((string)($snapshotEntry['title'] ?? ''));
            $items[] = $base + [
                'label' => 'Membre « ' . $name . ' » — série « ' . ($title !== '' ? $title : '#' . $seriesId) . ' » supprimée',
                'date' => $profileDate,
            ];
        }
        foreach ($liveSeries as $seriesId => $liveEntry) {
            if (isset($snapshotSeries[$seriesId])) {
                continue;
            }
            $addedOrRemoved = true;
            $title = trim((string)($liveEntry['title'] ?? ''));
            $model = $liveModels[$seriesId] ?? null;
            $date = $model !== null
                ? (string)($model->updated_at ?: ($model->created_at ?: $profileDate))
                : $profileDate;
            $items[] = $base + [
                'label' => 'Membre « ' . $name . ' » — série « ' . ($title !== '' ? $title : '#' . $seriesId) . ' » ajoutée',
                'date' => $date,
            ];
        }
        foreach ($liveSeries as $seriesId => $liveEntry) {
            if (!isset($snapshotSeries[$seriesId])) {
                continue;
            }
            $snapshotEntry = $snapshotSeries[$seriesId];
            if (array_key_exists('display_mode', $snapshotEntry)) {
                $liveEntry['display_mode'] = MemberService::normalizeSeriesDisplay($liveEntry['display_mode'] ?? null);
                $snapshotEntry['display_mode'] = MemberService::normalizeSeriesDisplay($snapshotEntry['display_mode'] ?? null);
            }
            if (self::sameWithDefaults($liveEntry, $snapshotEntry)) {
                continue;
            }
            $title = trim((string)($liveEntry['title'] ?? ''));
            $model = $liveModels[$seriesId] ?? null;
            $date = $model !== null
                ? (string)($model->updated_at ?: $profileDate)
                : $profileDate;
            $items[] = $base + [
                'label' => 'Membre « ' . $name . ' » — série « ' . ($title !== '' ? $title : '#' . $seriesId) . ' » modifiée',
                'date' => $date,
            ];
        }

        if (!$addedOrRemoved && count($snapshotSeries) > 1) {
            $snapshotOrder = array_values(array_intersect(array_keys($snapshotSeries), array_keys($liveSeries)));
            $liveOrder = array_values(array_intersect(array_keys($liveSeries), array_keys($snapshotSeries)));
            if ($snapshotOrder !== $liveOrder) {
                $items[] = $base + [
                    'label' => 'Membre « ' . $name . ' » — ordre des séries modifié',
                    'date' => $profileDate,
                ];
            }
        }

        return $items;
    }

    /**
     * Compare a live array with a published snapshot array. Keys missing from
     * the snapshot are ignored so snapshots created before a newer field was
     * introduced are not reported as modified.
     *
     * @param array<string, mixed> $live
     * @param array<string, mixed> $snapshot
     */
    /**
     * Compare member links by label and URL only: internal keys and badges
     * change whenever extra links are saved, which must not flag the profile
     * as modified.
     *
     * @param array<string, mixed> $profile
     * @return array<string, mixed>
     */
    private static function normalizeMemberProfileForComparison(array $profile): array
    {
        if (isset($profile['links']) && is_array($profile['links'])) {
            $links = [];
            foreach ($profile['links'] as $link) {
                if (!is_array($link)) {
                    continue;
                }
                $links[] = [
                    'label' => trim((string)($link['label'] ?? '')),
                    'url' => trim((string)($link['url'] ?? '')),
                ];
            }
            $profile['links'] = $links;
        }

        return $profile;
    }

    private static function sameWithDefaults(array $live, array $snapshot): bool
    {
        foreach ($live as $key => $value) {
            if (!array_key_exists($key, $snapshot)) {
                continue;
            }
            if (self::normalize($value) != self::normalize($snapshot[$key])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function normalize($value)
    {
        if (!is_array($value)) {
            return $value;
        }
        $normalized = [];
        foreach ($value as $key => $item) {
            $normalized[$key] = self::normalize($item);
        }
        if ($normalized !== [] && array_keys($normalized) !== range(0, count($normalized) - 1)) {
            ksort($normalized);
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $content
     * @return array<string, mixed>
     */
    private static function stripDynamicContent(string $type, array $content): array
    {
        unset($content['events'], $content['members'], $content['blog'], $content['images']);
        if ($type === Container::TYPE_GALLERY) {
            unset($content['limit']);
            if (isset($content['image_ids'])) {
                $content['image_ids'] = GalleryPhotoService::sanitizeIds((array)$content['image_ids']);
            }
        }

        return $content;
    }

    /**
     * @param array<int, array<string, mixed>> $snapshotEvents
     * @return array<int, string>
     */
    private static function posterUpdateDates(array $snapshotEvents): array
    {
        $eventIds = array_values(array_filter(array_map('intval', array_keys($snapshotEvents))));
        if (empty($eventIds)) {
            return [];
        }

        $rows = EventPoster::find()
            ->select(['event_id', 'updated_at'])
            ->where(['event_id' => $eventIds])
            ->asArray()
            ->all();
        $dates = [];
        foreach ($rows as $row) {
            $eventId = (int)($row['event_id'] ?? 0);
            if ($eventId > 0 && !empty($row['updated_at'])) {
                $dates[$eventId] = (string)$row['updated_at'];
            }
        }

        return $dates;
    }
}
