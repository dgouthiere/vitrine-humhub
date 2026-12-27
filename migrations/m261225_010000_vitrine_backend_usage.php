<?php

use humhub\components\Migration;
use yii\db\Query;
use yii\helpers\Json;

class m261225_010000_vitrine_backend_usage extends Migration
{
    public function up()
    {
        $this->safeCreateTable('vitrine_event_tag', [
            'event_id' => $this->integer()->notNull(),
            'is_vitrine' => $this->boolean()->notNull()->defaultValue(0),
            'tagged_at' => $this->dateTime()->null(),
            'tagged_by' => $this->integer()->null(),
            'updated_at' => $this->dateTime()->null(),
        ]);
        $this->safeAddPrimaryKey('pk_vitrine_event_tag', 'vitrine_event_tag', 'event_id');

        $this->safeCreateTable('vitrine_event_publication', [
            'id' => $this->primaryKey(),
            'event_id' => $this->integer()->notNull(),
            'page_id' => $this->integer()->null(),
            'container_id' => $this->integer()->null(),
            'state' => $this->string(24)->notNull()->defaultValue('reserved'),
            'reserved_at' => $this->dateTime()->null(),
            'published_at' => $this->dateTime()->null(),
            'unpublished_at' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
            'created_by' => $this->integer()->null(),
            'updated_by' => $this->integer()->null(),
        ]);
        $this->safeCreateIndex(
            'idx_vitrine_event_publication_event_container',
            'vitrine_event_publication',
            ['event_id', 'container_id'],
            true,
        );
        $this->safeCreateIndex(
            'idx_vitrine_event_publication_page_state',
            'vitrine_event_publication',
            ['page_id', 'state'],
        );

        $this->safeCreateTable('vitrine_media_usage', [
            'file_id' => $this->integer()->notNull(),
            'media_origin' => $this->string(24)->notNull()->defaultValue('gallery_image'),
            'state' => $this->string(24)->notNull()->defaultValue('reserved'),
            'target_type' => $this->string(24)->notNull(),
            'target_id' => $this->integer()->notNull(),
            'target_ref' => $this->integer()->null(),
            'target_label' => $this->string(255)->null(),
            'reserved_at' => $this->dateTime()->null(),
            'reserved_by' => $this->integer()->null(),
            'first_published_at' => $this->dateTime()->null(),
            'last_published_at' => $this->dateTime()->null(),
            'published_by' => $this->integer()->null(),
            'withdrawn_at' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ]);
        $this->safeAddPrimaryKey('pk_vitrine_media_usage', 'vitrine_media_usage', 'file_id');
        $this->safeCreateIndex(
            'idx_vitrine_media_usage_target',
            'vitrine_media_usage',
            ['target_type', 'target_id', 'state'],
        );

        // Copy the former candidate registry into the backend tag.
        if ($this->db->getTableSchema('vitrine_candidate_photo', true) !== null
            && $this->db->getTableSchema('gallery_plus_image', true) !== null
            && $this->db->getTableSchema('gallery_plus_image', true)->getColumn('is_vitrine') !== null) {
            $imageIds = (new Query())
                ->select('image_id')
                ->from('vitrine_candidate_photo')
                ->column();
            foreach ($imageIds as $imageId) {
                $imageId = (int)$imageId;
                if ($imageId > 0) {
                    $this->update(
                        'gallery_plus_image',
                        ['is_vitrine' => 1, 'vitrine_tagged_at' => date('Y-m-d H:i:s')],
                        ['id' => $imageId, 'is_vitrine' => 0],
                    );
                }
            }
            $this->safeDropTable('vitrine_candidate_photo');
        }

        $this->backfillUsage();
    }

    public function down()
    {
        $this->safeDropTable('vitrine_media_usage');
        $this->safeDropTable('vitrine_event_publication');
        $this->safeDropTable('vitrine_event_tag');

        if ($this->db->getTableSchema('vitrine_candidate_photo', true) === null
            && $this->db->getTableSchema('gallery_plus_image', true) !== null
            && $this->db->getTableSchema('gallery_plus_image', true)->getColumn('is_vitrine') !== null) {
            $this->createTable('vitrine_candidate_photo', [
                'id' => $this->primaryKey(),
                'image_id' => $this->integer()->notNull(),
                'created_by' => $this->integer()->null(),
                'created_at' => $this->dateTime()->null(),
                'updated_at' => $this->dateTime()->null(),
            ]);
            $this->createIndex('idx_vitrine_candidate_photo_image', 'vitrine_candidate_photo', 'image_id', true);
            $imageIds = (new Query())
                ->select('id')
                ->from('gallery_plus_image')
                ->where(['is_vitrine' => 1])
                ->column();
            foreach ($imageIds as $imageId) {
                $this->insert('vitrine_candidate_photo', [
                    'image_id' => (int)$imageId,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    private function backfillUsage(): void
    {
        $now = date('Y-m-d H:i:s');
        $imageFiles = [];
        $imageRows = (new Query())
            ->select(['id', 'file_id'])
            ->from('gallery_plus_image')
            ->where(['not', ['file_id' => null]])
            ->all();
        foreach ($imageRows as $row) {
            $imageFiles[(int)$row['id']] = (int)$row['file_id'];
        }

        $fileToImage = array_flip($imageFiles);

        // Published pages: current published snapshot only.
        $pages = (new Query())
            ->select(['p.id', 'p.published_at', 'v.snapshot_json', 'v.created_at'])
            ->from(['p' => 'vitrine_page'])
            ->innerJoin(['v' => 'vitrine_page_version'], 'v.id = p.published_version_id')
            ->all();

        foreach ($pages as $page) {
            $pageId = (int)$page['id'];
            $publishedAt = (string)($page['published_at'] ?: $page['created_at'] ?: $now);
            $snapshot = Json::decode((string)$page['snapshot_json']);
            $containers = is_array($snapshot) ? (array)($snapshot['containers'] ?? []) : [];

            foreach ($containers as $container) {
                $type = (string)($container['type'] ?? '');
                $containerId = (int)($container['id'] ?? 0);
                $content = is_array($container['content'] ?? null) ? $container['content'] : [];

                if ($type === 'gallery') {
                    $imageIds = array_map('intval', (array)($content['image_ids'] ?? []));
                    foreach (array_unique(array_filter($imageIds)) as $imageId) {
                        $fileId = (int)($imageFiles[$imageId] ?? 0);
                        if ($fileId > 0) {
                            $this->backfillUsageRow($fileId, 'gallery_image', 'published', 'page', $pageId, $containerId, 'Page #' . $pageId, $publishedAt);
                        }
                    }
                } elseif ($type === 'events') {
                    foreach ((array)($content['events'] ?? []) as $event) {
                        if (!is_array($event)) {
                            continue;
                        }
                        $eventId = $this->resolveEventRootId((int)($event['event_id'] ?? 0));
                        if ($eventId <= 0) {
                            continue;
                        }
                        $this->upsertEventTag($eventId, $publishedAt);
                        $this->upsertEventPublication($eventId, $pageId, $containerId, 'published', $publishedAt);
                        foreach ($this->eventSnapshotFileIds($event) as $fileId) {
                            $this->backfillUsageRow($fileId, 'calendar_file', 'published', 'calendar_event', $eventId, $containerId, 'Evenement #' . $eventId, $publishedAt, true);
                        }
                    }
                }
            }
        }

        // Published articles.
        $articles = (new Query())
            ->select(['id', 'cover_image_id', 'published_at', 'updated_at'])
            ->from('vitrine_article')
            ->where(['status' => 'published'])
            ->all();
        foreach ($articles as $article) {
            $articleId = (int)$article['id'];
            $publishedAt = (string)($article['published_at'] ?: $article['updated_at'] ?: $now);
            $imageIds = [];
            if ((int)$article['cover_image_id'] > 0) {
                $imageIds[] = (int)$article['cover_image_id'];
            }
            $linked = (new Query())
                ->select('image_id')
                ->from('vitrine_article_image')
                ->where(['article_id' => $articleId])
                ->column();
            foreach ($linked as $imageId) {
                $imageIds[] = (int)$imageId;
            }
            foreach (array_unique(array_filter($imageIds)) as $imageId) {
                $fileId = (int)($imageFiles[$imageId] ?? 0);
                if ($fileId > 0) {
                    $this->backfillUsageRow($fileId, 'gallery_image', 'published', 'article', $articleId, null, 'Article #' . $articleId, $publishedAt);
                }
            }
        }

        // Latest presentation per member profile.
        $presentations = (new Query())
            ->select(['p.id', 'p.profile_id', 'p.snapshot_json', 'p.created_at'])
            ->from(['p' => 'vitrine_member_presentation'])
            ->innerJoin(
                ['latest' => (new Query())
                    ->select(new \yii\db\Expression('MAX(id) AS id'))
                    ->from('vitrine_member_presentation')
                    ->groupBy('profile_id')],
                'latest.id = p.id',
            )
            ->all();
        foreach ($presentations as $presentation) {
            $profileId = (int)$presentation['profile_id'];
            $publishedAt = (string)($presentation['created_at'] ?: $now);
            $snapshot = Json::decode((string)$presentation['snapshot_json']);
            foreach ((array)($snapshot['series'] ?? []) as $series) {
                $seriesId = (int)($series['series_id'] ?? 0);
                foreach (array_map('intval', (array)($series['image_ids'] ?? [])) as $imageId) {
                    $fileId = (int)($imageFiles[$imageId] ?? 0);
                    if ($fileId > 0) {
                        $this->backfillUsageRow(
                            $fileId,
                            'gallery_image',
                            'published',
                            'member_page',
                            $profileId,
                            $seriesId > 0 ? $seriesId : null,
                            'Page membre #' . $profileId,
                            $publishedAt,
                        );
                    }
                }
            }
        }
    }

    private function eventSnapshotFileIds(array $event): array
    {
        $files = [];
        if (is_array($event['illustration'] ?? null)) {
            $id = (int)($event['illustration']['file_id'] ?? 0);
            if ($id > 0) {
                $files[] = $id;
            }
        }
        $illustrationId = (int)($event['illustration_file_id'] ?? 0);
        if ($illustrationId > 0) {
            $files[] = $illustrationId;
        }
        foreach (['other_images', 'gallery_file_ids', 'images'] as $key) {
            foreach ((array)($event[$key] ?? []) as $item) {
                $id = is_array($item) ? (int)($item['file_id'] ?? 0) : (int)$item;
                if ($id > 0) {
                    $files[] = $id;
                }
            }
        }

        return array_values(array_unique($files));
    }

    private function resolveEventRootId(int $eventId): int
    {
        if ($eventId <= 0) {
            return 0;
        }
        $parentId = (new Query())
            ->select('parent_event_id')
            ->from('calendar_entry')
            ->where(['id' => $eventId])
            ->scalar();

        return (int)$parentId > 0 ? (int)$parentId : $eventId;
    }

    private function upsertEventTag(int $eventId, string $stamp): void
    {
        $exists = (new Query())->from('vitrine_event_tag')->where(['event_id' => $eventId])->exists();
        if ($exists) {
            return;
        }
        $this->insert('vitrine_event_tag', [
            'event_id' => $eventId,
            'is_vitrine' => 1,
            'tagged_at' => $stamp,
            'tagged_by' => null,
            'updated_at' => $stamp,
        ]);
    }

    private function upsertEventPublication(int $eventId, int $pageId, int $containerId, string $state, string $stamp): void
    {
        $where = ['event_id' => $eventId];
        if ($containerId > 0) {
            $where['container_id'] = $containerId;
        } else {
            $where['page_id'] = $pageId;
        }
        $exists = (new Query())->from('vitrine_event_publication')->where($where)->exists();
        if ($exists) {
            return;
        }
        $this->insert('vitrine_event_publication', [
            'event_id' => $eventId,
            'page_id' => $pageId ?: null,
            'container_id' => $containerId ?: null,
            'state' => $state,
            'reserved_at' => $stamp,
            'published_at' => $state === 'published' ? $stamp : null,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
    }

    private function backfillUsageRow(
        int $fileId,
        string $origin,
        string $state,
        string $targetType,
        int $targetId,
        ?int $targetRef,
        string $label,
        string $stamp,
        bool $allowReuse = false,
    ): void {
        if ($fileId <= 0) {
            return;
        }
        $existing = (new Query())->from('vitrine_media_usage')->where(['file_id' => $fileId])->one();
        if ($existing !== false) {
            if ($allowReuse
                && (string)$existing['target_type'] === 'calendar_event'
                && (int)$existing['target_id'] === $targetId) {
                return;
            }
            // Keep the first recorded usage. The other displayed occurrence is
            // treated as a legacy duplicate and will be hidden by live checks.
            return;
        }
        $this->insert('vitrine_media_usage', [
            'file_id' => $fileId,
            'media_origin' => $origin,
            'state' => $state,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_ref' => $targetRef ?: null,
            'target_label' => $label,
            'reserved_at' => $stamp,
            'first_published_at' => $state === 'published' ? $stamp : null,
            'last_published_at' => $state === 'published' ? $stamp : null,
            'withdrawn_at' => $state === 'withdrawn' ? $stamp : null,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
    }
}
