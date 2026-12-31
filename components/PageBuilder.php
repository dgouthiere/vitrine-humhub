<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\vitrine\models\Container;
use humhub\modules\vitrine\models\EventPublication;
use humhub\modules\vitrine\models\MediaUsage;
use humhub\modules\vitrine\models\Page;
use humhub\modules\vitrine\models\PageVersion;
use Yii;
use yii\helpers\Json;

/**
 * Turns the editable draft of a page into a presentation array and freezes it
 * into a published version, updating the backend media/event publications.
 */
class PageBuilder
{
    public static function buildSnapshot(Page $page): array
    {
        $snapshot = self::pageInfo($page);
        $snapshot['containers'] = [];

        foreach ($page->getContainers()->all() as $container) {
            $settings = $container->getSettings();
            $content = $container->getContent();

            if ($container->type === Container::TYPE_GALLERY) {
                if (($content['source'] ?? 'selection') === 'latest'
                    && empty($content['image_ids'])
                    && $page->publishedVersion !== null) {
                    // Legacy "latest" block never reopened: keep the photos of
                    // the previous published version until it is edited.
                    $previous = $page->publishedVersion->getDecodedSnapshot();
                    foreach ((array)($previous['containers'] ?? []) as $snapshotContainer) {
                        if ((int)($snapshotContainer['id'] ?? 0) === (int)$container->id) {
                            $content['image_ids'] = GalleryPhotoService::sanitizeIds(
                                (array)($snapshotContainer['content']['image_ids'] ?? []),
                            );
                            break;
                        }
                    }
                }
                $content['image_ids'] = GalleryPhotoService::resolveImageIds($content, MediaUsage::TARGET_PAGE, (int)$page->id);
                $content['source'] = 'selection';
                unset($content['limit']);
            } elseif ($container->type === Container::TYPE_EVENTS) {
                $content['event_ids'] = self::normalizedEventIds($content['event_ids'] ?? []);
                $content['events'] = CalendarEventService::upcoming($content);
            } elseif ($container->type === Container::TYPE_MEMBERS) {
                // Members are resolved live from validated presentations, so the
                // page does not need to be republished for each new member.
                unset($content['members']);
            } elseif ($container->type === Container::TYPE_BLOG) {
                // Articles are resolved live from published journal entries, so
                // the page does not need to be republished for each article.
                unset($content['blog']);
            }

            $snapshot['containers'][] = [
                'id' => (int)$container->id,
                'type' => $container->type,
                'settings' => $settings,
                'content' => $content,
            ];
        }

        return $snapshot;
    }

    /**
     * @param mixed $ids
     * @return int[]
     */
    private static function normalizedEventIds($ids): array
    {
        $result = [];
        foreach ((array)$ids as $id) {
            $rootId = EventTagService::resolveRootEventId((int)$id);
            if ($rootId > 0) {
                $result[$rootId] = true;
            }
        }

        return array_map('intval', array_keys($result));
    }

    public static function publish(Page $page): PageVersion
    {
        $snapshot = self::buildSnapshot($page);

        // Validate media availability before opening the publication transaction.
        $imageIds = [];
        $eventContainers = [];
        foreach ($snapshot['containers'] as $container) {
            $content = (array)($container['content'] ?? []);
            if ($container['type'] === Container::TYPE_GALLERY) {
                foreach ((array)($content['image_ids'] ?? []) as $imageId) {
                    $imageIds[] = (int)$imageId;
                }
            } elseif ($container['type'] === Container::TYPE_EVENTS) {
                $eventContainers[] = [
                    'container_id' => (int)$container['id'],
                    'event_ids' => array_map('intval', (array)($content['event_ids'] ?? [])),
                    'show_cancelled' => !empty($content['show_cancelled']),
                ];
            }
        }

        $fileIds = MediaUsageService::imageFileIds($imageIds);
        $errors = MediaUsageService::validateAvailability($fileIds, MediaUsage::TARGET_PAGE, (int)$page->id);
        foreach ($eventContainers as $eventContainer) {
            foreach ((array)$eventContainer['event_ids'] as $rootEventId) {
                $eventFileIds = EventTagService::displayedImageFileIds((int)$rootEventId);
                foreach (MediaUsageService::validateAvailability(
                    $eventFileIds,
                    MediaUsage::TARGET_CALENDAR_EVENT,
                    (int)$rootEventId,
                ) as $eventError) {
                    $errors[] = $eventError;
                }
            }
        }
        if (!empty($errors)) {
            throw new \RuntimeException(implode(' ', $errors));
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $maxVersion = (int)PageVersion::find()
                ->where(['page_id' => $page->id])
                ->max('version_number');

            $version = new PageVersion();
            $version->page_id = (int)$page->id;
            $version->version_number = $maxVersion + 1;
            $version->snapshot_json = Json::encode($snapshot, JSON_UNESCAPED_UNICODE);
            $version->created_by = Yii::$app->user->id;
            $version->save(false);

            $page->published_version_id = (int)$version->id;
            $page->published_by = Yii::$app->user->id;
            $page->save(false);

            $userId = (int)Yii::$app->user->id;

            // Publish page photos and update their usage history.
            $origins = [];
            foreach ($fileIds as $fileId) {
                $origins[$fileId] = MediaUsage::ORIGIN_GALLERY_IMAGE;
            }
            $usageErrors = [];
            MediaUsageService::publishTarget(
                MediaUsage::TARGET_PAGE,
                (int)$page->id,
                $fileIds,
                $origins,
                MediaUsageService::targetLabel(MediaUsage::TARGET_PAGE, (int)$page->id),
                $userId,
                $usageErrors,
            );
            if (!empty($usageErrors)) {
                throw new \RuntimeException(implode(' ', $usageErrors));
            }

            EventTagService::publishPageEvents((int)$page->id, $eventContainers, $userId, $usageErrors);
            if (!empty($usageErrors)) {
                throw new \RuntimeException(implode(' ', $usageErrors));
            }

            // Align the publication timestamp with the page update so that a
            // fresh publication is not reported as having unpublished changes.
            $stamp = $page->updated_at ?: date('Y-m-d H:i:s');
            $page->updateAttributes(['published_at' => $stamp]);
            $page->published_at = $stamp;

            $transaction->commit();

            return $version;
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Resolve a page draft for preview. Dynamic sources are evaluated now.
     */
    public static function presentDraft(Page $page): array
    {
        $data = self::pageInfo($page);
        $data['containers'] = [];

        foreach ($page->getContainers()->all() as $container) {
            $settings = $container->getSettings();
            $content = $container->getContent();

            if ($container->type === Container::TYPE_GALLERY) {
                $imageIds = GalleryPhotoService::resolveImageIds($content, MediaUsage::TARGET_PAGE, (int)$page->id);
                $content['image_ids'] = $imageIds;
                $content['images'] = GalleryPhotoService::imagesByIds(
                    $imageIds,
                    true,
                    MediaUsage::TARGET_PAGE,
                    (int)$page->id,
                    false,
                );
            } elseif ($container->type === Container::TYPE_EVENTS) {
                $content['event_ids'] = self::normalizedEventIds($content['event_ids'] ?? []);
                $content['events'] = CalendarEventService::upcoming($content);
            } elseif ($container->type === Container::TYPE_MEMBERS) {
                $content['members'] = MemberService::publishedMemberCards(true);
            } elseif ($container->type === Container::TYPE_BLOG) {
                $content['blog'] = BlogService::resolveContainer($content);
            } elseif ($container->type === Container::TYPE_EDITORIAL_TEXT) {
                $content = TextService::resolveContainerContent($content);
            }

            $data['containers'][] = [
                'id' => (int)$container->id,
                'type' => $container->type,
                'settings' => $settings,
                'content' => $content,
            ];
        }

        return $data;
    }

    /**
     * Resolve a published snapshot for the public site. Images and events are
     * looked up live and must still be tagged and actively published.
     */
    public static function presentSnapshot(PageVersion $version): array
    {
        $snapshot = $version->getDecodedSnapshot();
        $containers = [];
        $pageId = (int)$version->page_id;

        foreach ((array)($snapshot['containers'] ?? []) as $container) {
            $type = (string)($container['type'] ?? Container::TYPE_TEXT);
            $settings = is_array($container['settings'] ?? null) ? $container['settings'] : [];
            $content = is_array($container['content'] ?? null) ? $container['content'] : [];
            $containerId = (int)($container['id'] ?? 0);

            if ($type === Container::TYPE_GALLERY) {
                $content['images'] = GalleryPhotoService::imagesByIds(
                    $content['image_ids'] ?? [],
                    true,
                    MediaUsage::TARGET_PAGE,
                    $pageId,
                    true,
                );
            } elseif ($type === Container::TYPE_EVENTS) {
                $publications = $containerId > 0
                    ? EventPublication::find()
                        ->where([
                            'container_id' => $containerId,
                            'page_id' => $pageId,
                            'state' => [EventPublication::STATE_PUBLISHED, EventPublication::STATE_CANCELLED_VISIBLE],
                        ])
                        ->all()
                    : [];

                $activeRoots = [];
                $cancelledVisible = [];
                foreach ($publications as $publication) {
                    $rootId = (int)$publication->event_id;
                    $activeRoots[$rootId] = true;
                    if ($publication->state === EventPublication::STATE_CANCELLED_VISIBLE) {
                        $cancelledVisible[] = $rootId;
                    }
                }

                $stored = [];
                foreach ((array)($content['events'] ?? []) as $storedEvent) {
                    if (!is_array($storedEvent)) {
                        continue;
                    }
                    $rootId = EventTagService::resolveRootEventId((int)($storedEvent['event_id'] ?? 0));
                    if (!isset($activeRoots[$rootId])) {
                        continue;
                    }
                    $stored[] = $storedEvent;
                }

                $content['events'] = CalendarEventService::refreshPublishedEvents(
                    $stored,
                    $content,
                    $cancelledVisible,
                );
            } elseif ($type === Container::TYPE_MEMBERS) {
                $content['members'] = MemberService::publishedMemberCards(true);
            } elseif ($type === Container::TYPE_BLOG) {
                $content['blog'] = BlogService::resolveContainer($content);
            } elseif ($type === Container::TYPE_EDITORIAL_TEXT) {
                $content = TextService::resolveContainerContent($content);
            }

            $containers[] = [
                'type' => $type,
                'settings' => $settings,
                'content' => $content,
            ];
        }

        return [
            'slug' => (string)($snapshot['slug'] ?? $version->page?->slug ?? ''),
            'title' => (string)($snapshot['title'] ?? $version->page?->title ?? ''),
            'meta_description' => (string)($snapshot['meta_description'] ?? ''),
            'is_home' => (bool)($snapshot['is_home'] ?? false),
            'show_in_menu' => (bool)($snapshot['show_in_menu'] ?? true),
            'menu_label' => (string)($snapshot['menu_label'] ?? ''),
            'containers' => $containers,
        ];
    }

    private static function pageInfo(Page $page): array
    {
        return [
            'slug' => (string)$page->slug,
            'title' => (string)$page->title,
            'meta_description' => (string)$page->meta_description,
            'is_home' => (bool)$page->is_home,
            'show_in_menu' => (bool)$page->show_in_menu,
            'menu_label' => (string)$page->menu_label,
        ];
    }
}
