<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\file\models\File;
use humhub\modules\gallery_plus\components\ImageVariant;
use humhub\modules\gallery_plus\models\Gallery;
use humhub\modules\gallery_plus\models\GalleryImage;
use humhub\modules\gallery_plus\models\ImageFileFormat;
use humhub\modules\user\models\Profile;
use humhub\modules\user\models\User;
use humhub\modules\vitrine\models\Article;
use humhub\modules\vitrine\models\MediaUsage;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\Page;
use Yii;
use yii\db\Expression;
use yii\db\Query;
use yii\helpers\Url;

/**
 * Central business rules for photo reservation, publication and history.
 *
 * A file id can have only one vitrine_media_usage row. Published photos stay
 * consumed after removal, except when they stayed published for less than 24h
 * (correction window). Calendar event images may be reused on the same event.
 */
class MediaUsageService
{
    public const CORRECTION_WINDOW_SECONDS = 86400;

    public static function imageFileId(int $imageId): int
    {
        if ($imageId <= 0) {
            return 0;
        }

        return (int)GalleryImage::find()
            ->select('file_id')
            ->where(['id' => $imageId])
            ->scalar();
    }

    /**
     * @param int[] $imageIds
     * @return array<int, int> imageId => fileId (only valid mappings)
     */
    public static function imageFileMap(array $imageIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $imageIds))));
        if (empty($ids)) {
            return [];
        }

        $rows = GalleryImage::find()
            ->select(['id', 'file_id'])
            ->where(['id' => $ids])
            ->asArray()
            ->all();

        $map = [];
        foreach ($rows as $row) {
            $fileId = (int)($row['file_id'] ?? 0);
            if ($fileId > 0) {
                $map[(int)$row['id']] = $fileId;
            }
        }

        return $map;
    }

    /**
     * @param int[] $imageIds
     * @return int[]
     */
    public static function imageFileIds(array $imageIds): array
    {
        return array_values(array_unique(array_filter(array_map('intval', self::imageFileMap($imageIds)))));
    }

    public static function targetLabel(string $targetType, int $targetId): string
    {
        switch ($targetType) {
            case MediaUsage::TARGET_PAGE:
                $page = Page::findOne($targetId);
                return $page !== null
                    ? 'Page : ' . ($page->title ?: $page->slug)
                    : 'Page #' . $targetId;

            case MediaUsage::TARGET_ARTICLE:
                $article = Article::findOne($targetId);
                return $article !== null
                    ? 'Journal : ' . ($article->title ?: $article->slug)
                    : 'Article #' . $targetId;

            case MediaUsage::TARGET_MEMBER_PAGE:
                $profile = MemberProfile::findOne($targetId);
                return $profile !== null
                    ? 'Page membre : ' . ($profile->getDisplayName() ?: 'Membre #' . $targetId)
                    : 'Page membre #' . $targetId;

            case MediaUsage::TARGET_CALENDAR_EVENT:
                return 'Evenement #' . $targetId;
        }

        return $targetType . ' #' . $targetId;
    }

    public static function stateLabel(string $state): string
    {
        switch ($state) {
            case MediaUsage::STATE_RESERVED:
                return 'Réservé (brouillon)';
            case MediaUsage::STATE_PUBLISHED:
                return 'Publié';
            case MediaUsage::STATE_WITHDRAWN:
                return 'Consommé (historique)';
        }

        return $state;
    }

    /**
     * @return array<string, string>
     */
    public static function stateOptions(): array
    {
        return [
            MediaUsage::STATE_RESERVED => self::stateLabel(MediaUsage::STATE_RESERVED),
            MediaUsage::STATE_PUBLISHED => self::stateLabel(MediaUsage::STATE_PUBLISHED),
            MediaUsage::STATE_WITHDRAWN => self::stateLabel(MediaUsage::STATE_WITHDRAWN),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function targetTypeOptions(): array
    {
        return [
            MediaUsage::TARGET_PAGE => 'Page Vitrine',
            MediaUsage::TARGET_ARTICLE => 'Journal',
            MediaUsage::TARGET_MEMBER_PAGE => 'Page membre',
            MediaUsage::TARGET_CALENDAR_EVENT => 'Événement',
        ];
    }

    /**
     * Check whether the files can be used by the target.
     *
     * @param int[] $fileIds
     * @return string[] Human readable conflict errors.
     */
    public static function validateAvailability(array $fileIds, string $targetType, int $targetId): array
    {
        $fileIds = array_values(array_unique(array_filter(array_map('intval', $fileIds))));
        if (empty($fileIds)) {
            return [];
        }

        if (GalleryImage::find()
            ->where(['file_id' => $fileIds, 'is_vitrine' => 0])
            ->exists()) {
            return ['Un media selectionne n est pas tague Vitrine.'];
        }

        $rows = MediaUsage::find()->where(['file_id' => $fileIds])->all();
        $byFile = [];
        foreach ($rows as $row) {
            $byFile[(int)$row->file_id] = $row;
        }

        $errors = [];
        foreach ($fileIds as $fileId) {
            $usage = $byFile[$fileId] ?? null;
            if ($usage === null) {
                continue;
            }

            $sameTarget = $usage->matchesTarget($targetType, $targetId);
            $sameCalendarEvent = $sameTarget && $targetType === MediaUsage::TARGET_CALENDAR_EVENT;

            if ($sameCalendarEvent) {
                continue;
            }

            if ($usage->isReserved()) {
                if (!$sameTarget) {
                    $errors[] = 'Un media selectionne est deja reserve dans : ' . (string)$usage->target_label . '.';
                    break;
                }
                continue;
            }

            if ($usage->isPublished()) {
                if (!$sameTarget) {
                    $errors[] = 'Un media selectionne est deja publie dans : ' . (string)$usage->target_label . '.';
                    break;
                }
                continue;
            }

            // Withdrawn = consumed forever.
            $errors[] = 'Un media selectionne a deja ete utilise dans : ' . (string)$usage->target_label . '.';
            break;
        }

        return $errors;
    }

    /**
     * Reserve selected files for a draft target. Removes obsolete reservations
     * for that target. Published usages of the same target are left untouched.
     *
     * @param int[] $fileIds
     * @param array<int, string> $origins fileId => MediaUsage::ORIGIN_*
     * @param string[] $errors
     */
    public static function reserveTarget(
        string $targetType,
        int $targetId,
        array $fileIds,
        array $origins = [],
        ?int $targetRef = null,
        ?string $targetLabel = null,
        ?int $userId = null,
        array &$errors = [],
    ): void {
        $fileIds = array_values(array_unique(array_filter(array_map('intval', $fileIds))));
        $userId = $userId ?: (Yii::$app->user->id ?: null);
        $label = $targetLabel ?: self::targetLabel($targetType, $targetId);

        $errors = array_merge($errors, self::validateAvailability($fileIds, $targetType, $targetId));
        if (!empty($errors)) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $existing = MediaUsage::find()
            ->where(['target_type' => $targetType, 'target_id' => $targetId])
            ->all();
        $byFile = [];
        foreach ($existing as $usage) {
            $byFile[(int)$usage->file_id] = $usage;
        }

        if ($targetRef !== null) {
            // Same file can be referenced in several containers of one page;
            // reservations are per target, target_ref is informational only.
        }

        foreach ($fileIds as $fileId) {
            $usage = $byFile[$fileId] ?? MediaUsage::findOne($fileId);
            if ($usage === null) {
                $usage = new MediaUsage([
                    'file_id' => $fileId,
                    'media_origin' => $origins[$fileId] ?? MediaUsage::ORIGIN_GALLERY_IMAGE,
                    'state' => MediaUsage::STATE_RESERVED,
                    'target_type' => $targetType,
                    'target_id' => $targetId,
                    'target_ref' => $targetRef,
                    'target_label' => $label,
                    'reserved_at' => $now,
                    'reserved_by' => $userId,
                ]);
                $usage->save(false);
                continue;
            }

            if ($usage->isPublished() && $usage->matchesTarget($targetType, $targetId)) {
                // Keep live usage; update label only.
                if ($usage->target_label !== $label) {
                    $usage->target_label = $label;
                    $usage->save(false);
                }
                continue;
            }

            if ($usage->isWithdrawn() && $usage->matchesTarget($targetType, $targetId)
                && $targetType === MediaUsage::TARGET_CALENDAR_EVENT) {
                continue;
            }
        }

        // Release reservations of this target that are no longer selected.
        foreach ($byFile as $fileId => $usage) {
            if ($usage->isReserved() && !in_array($fileId, $fileIds, true)) {
                $usage->delete();
            }
        }
    }

    /**
     * Publish the exact file selection for a target and update its history.
     * Files removed from a published target are either released (less than
     * 24h of publication) or kept consumed as withdrawn.
     *
     * @param int[] $fileIds
     * @param array<int, string> $origins fileId => MediaUsage::ORIGIN_*
     * @param string[] $errors
     */
    public static function publishTarget(
        string $targetType,
        int $targetId,
        array $fileIds,
        array $origins = [],
        ?string $targetLabel = null,
        ?int $userId = null,
        array &$errors = [],
    ): void {
        $fileIds = array_values(array_unique(array_filter(array_map('intval', $fileIds))));
        $userId = $userId ?: (Yii::$app->user->id ?: null);
        $label = $targetLabel ?: self::targetLabel($targetType, $targetId);

        $errors = array_merge($errors, self::validateAvailability($fileIds, $targetType, $targetId));
        if (!empty($errors)) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        foreach ($fileIds as $fileId) {
            $usage = MediaUsage::findOne($fileId);
            if ($usage === null) {
                $usage = new MediaUsage([
                    'file_id' => $fileId,
                    'media_origin' => $origins[$fileId] ?? MediaUsage::ORIGIN_GALLERY_IMAGE,
                    'state' => MediaUsage::STATE_PUBLISHED,
                    'target_type' => $targetType,
                    'target_id' => $targetId,
                    'target_label' => $label,
                    'reserved_at' => $now,
                    'reserved_by' => $userId,
                    'first_published_at' => $now,
                    'last_published_at' => $now,
                    'published_by' => $userId,
                ]);
                $usage->save(false);
                continue;
            }

            $usage->media_origin = $origins[$fileId] ?? $usage->media_origin;
            $usage->target_type = $targetType;
            $usage->target_id = $targetId;
            $usage->target_label = $label;
            $usage->state = MediaUsage::STATE_PUBLISHED;
            $usage->last_published_at = $now;
            if ($usage->first_published_at === null || $usage->first_published_at === '') {
                $usage->first_published_at = $now;
            }
            $usage->published_by = $userId;
            $usage->withdrawn_at = null;
            $usage->updated_at = $now;
            $usage->save(false);
        }

        $existing = MediaUsage::find()
            ->where(['target_type' => $targetType, 'target_id' => $targetId])
            ->all();

        foreach ($existing as $usage) {
            $fileId = (int)$usage->file_id;
            if (in_array($fileId, $fileIds, true)) {
                continue;
            }

            if ($usage->isReserved()) {
                $usage->delete();
                continue;
            }

            if ($usage->isPublished()) {
                self::withdrawOrRelease($usage, $now);
            }
        }
    }

    /**
     * Withdraw all currently published files of a target (delete, draft, etc.).
     */
    public static function withdrawTarget(string $targetType, int $targetId, ?int $userId = null): void
    {
        $now = date('Y-m-d H:i:s');
        $rows = MediaUsage::find()
            ->where([
                'target_type' => $targetType,
                'target_id' => $targetId,
                'state' => MediaUsage::STATE_PUBLISHED,
            ])
            ->all();

        foreach ($rows as $usage) {
            self::withdrawOrRelease($usage, $now);
        }

        MediaUsage::deleteAll([
            'target_type' => $targetType,
            'target_id' => $targetId,
            'state' => MediaUsage::STATE_RESERVED,
        ]);
    }

    private static function withdrawOrRelease(MediaUsage $usage, string $now): void
    {
        $first = trim((string)$usage->first_published_at);
        $timestamp = $first !== '' ? strtotime($first) : false;

        if ($timestamp !== false && $timestamp >= time() - self::CORRECTION_WINDOW_SECONDS) {
            // Less than 24h of publication: mistake correction, release it.
            $usage->delete();
            return;
        }

        $usage->state = MediaUsage::STATE_WITHDRAWN;
        $usage->withdrawn_at = $now;
        $usage->updated_at = $now;
        $usage->save(false);
    }

    /**
     * Remove a published image from display because its Vitrine tag was
     * removed. Direct untagging after publication is a deliberate permanent
     * withdrawal (the 24h correction rule is for builder depublication).
     */
    public static function withdrawForTagRemoval(int $imageId, ?int $userId = null): void
    {
        $fileId = self::imageFileId($imageId);
        if ($fileId <= 0) {
            return;
        }

        $usage = MediaUsage::findOne($fileId);
        if ($usage === null) {
            return;
        }
        if ($usage->isReserved()) {
            $usage->delete();
            return;
        }
        if (!$usage->isPublished()) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $usage->state = MediaUsage::STATE_WITHDRAWN;
        $usage->withdrawn_at = $now;
        $usage->updated_at = $now;
        $usage->save(false);
    }

    /**
     * Delete a usage history entry. Refused while the file is published.
     */
    public static function resetUsage(int $fileId): array
    {
        $usage = $fileId > 0 ? MediaUsage::findOne($fileId) : null;
        if ($usage === null) {
            return ['Le media n a pas d historique.'];
        }
        if ($usage->isPublished()) {
            return ['Impossible de reinitialiser : ce media est encore publie (' . $usage->target_label . ').'];
        }

        $usage->delete();

        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function publishedTargetsForImage(int $imageId): array
    {
        $fileId = self::imageFileId($imageId);
        if ($fileId <= 0) {
            return [];
        }

        $usage = MediaUsage::findOne($fileId);
        if ($usage === null || !$usage->isPublished()) {
            return [];
        }

        return [[
            'file_id' => (int)$usage->file_id,
            'state' => (string)$usage->state,
            'target_type' => (string)$usage->target_type,
            'target_id' => (int)$usage->target_id,
            'target_label' => (string)$usage->target_label,
            'published_at' => (string)$usage->last_published_at,
        ]];
    }

    /**
     * @param array<int, string> $origins
     * @return array<int, array<string, mixed>> fileId => usage info
     */
    public static function usageMapForFiles(array $fileIds): array
    {
        $fileIds = array_values(array_unique(array_filter(array_map('intval', $fileIds))));
        if (empty($fileIds)) {
            return [];
        }

        $rows = MediaUsage::find()->where(['file_id' => $fileIds])->all();
        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row->file_id] = [
                'file_id' => (int)$row->file_id,
                'state' => (string)$row->state,
                'target_type' => (string)$row->target_type,
                'target_id' => (int)$row->target_id,
                'target_ref' => $row->target_ref !== null ? (int)$row->target_ref : null,
                'target_label' => (string)$row->target_label,
                'first_published_at' => (string)$row->first_published_at,
                'last_published_at' => (string)$row->last_published_at,
                'withdrawn_at' => (string)$row->withdrawn_at,
            ];
        }

        return $map;
    }

    public static function isPublishedForTarget(int $fileId, string $targetType, int $targetId): bool
    {
        if ($fileId <= 0) {
            return false;
        }

        return MediaUsage::find()
            ->where([
                'file_id' => $fileId,
                'state' => MediaUsage::STATE_PUBLISHED,
                'target_type' => $targetType,
                'target_id' => $targetId,
            ])
            ->exists();
    }

    /**
     * Current usage history rows for the admin screen.
     *
     * Supported filters: search, author, gallery (id or "actualite"),
     * state, target, date_from, date_to (Y-m-d, publication date).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public static function historyRows(array $filters = [], int $limit = 100): array
    {
        $search = trim((string)($filters['search'] ?? ''));
        $author = (int)($filters['author'] ?? 0);
        $gallery = trim((string)($filters['gallery'] ?? ''));
        $state = trim((string)($filters['state'] ?? ''));
        $target = trim((string)($filters['target'] ?? ''));
        $dateFrom = self::normalizeDateFilter($filters['date_from'] ?? '');
        $dateTo = self::normalizeDateFilter($filters['date_to'] ?? '');

        $query = MediaUsage::find()
            ->alias('mu')
            ->select(['mu.*'])
            ->leftJoin(['gi' => GalleryImage::tableName()], 'gi.file_id = mu.file_id')
            ->leftJoin(['g' => Gallery::tableName()], 'g.id = gi.gallery_id')
            ->leftJoin(['f' => File::tableName()], 'f.id = mu.file_id')
            ->leftJoin(['u' => User::tableName()], 'u.id = COALESCE(gi.created_by, f.created_by, 0)')
            ->leftJoin(['up' => Profile::tableName()], 'up.user_id = u.id')
            ->orderBy(['mu.updated_at' => SORT_DESC, 'mu.file_id' => SORT_DESC])
            ->limit($limit);

        if ($search !== '') {
            $searchConditions = [
                ['like', 'mu.target_label', $search],
                ['like', 'mu.state', $search],
                ['like', 'mu.target_type', $search],
                ['like', 'gi.title', $search],
                ['like', 'f.file_name', $search],
                ['like', 'g.title', $search],
                ['like', 'u.username', $search],
                ['like', 'up.firstname', $search],
                ['like', 'up.lastname', $search],
                new Expression(
                    "CONCAT_WS(' ', COALESCE(up.firstname, ''), COALESCE(up.lastname, '')) LIKE :fullAuthorSearch",
                    [':fullAuthorSearch' => '%' . $search . '%'],
                ),
            ];
            if (ctype_digit($search)) {
                $searchConditions[] = ['mu.file_id' => (int)$search];
                $searchConditions[] = ['gi.id' => (int)$search];
            }
            $lowerSearch = mb_strtolower($search, 'UTF-8');
            if (mb_strpos('fil actualité', $lowerSearch, 0, 'UTF-8') !== false
                || mb_strpos('fil actualite', $lowerSearch, 0, 'UTF-8') !== false) {
                $searchConditions[] = new Expression(
                    '(mu.media_origin = :feedSearchOrigin OR g.id IS NULL)',
                    [':feedSearchOrigin' => MediaUsage::ORIGIN_CALENDAR_FILE],
                );
            }
            foreach (self::stateOptions() as $stateKey => $stateLabel) {
                if (mb_strpos(mb_strtolower($stateLabel, 'UTF-8'), $lowerSearch, 0, 'UTF-8') !== false) {
                    $searchConditions[] = ['mu.state' => $stateKey];
                    break;
                }
            }
            $query->andWhere(array_merge(['or'], $searchConditions));
        }

        if ($author > 0) {
            $query->andWhere(new Expression(
                'COALESCE(gi.created_by, f.created_by, 0) = :usageAuthor',
                [':usageAuthor' => $author],
            ));
        }

        if ($gallery === 'actualite') {
            $query->andWhere(new Expression(
                '(mu.media_origin = :actualiteOrigin OR g.id IS NULL)',
                [':actualiteOrigin' => MediaUsage::ORIGIN_CALENDAR_FILE],
            ));
        } elseif (ctype_digit($gallery) && (int)$gallery > 0) {
            $query->andWhere([
                'mu.media_origin' => MediaUsage::ORIGIN_GALLERY_IMAGE,
                'g.id' => (int)$gallery,
            ]);
        }

        if (array_key_exists($state, self::stateOptions())) {
            $query->andWhere(['mu.state' => $state]);
        }

        if (array_key_exists($target, self::targetTypeOptions())) {
            $query->andWhere(['mu.target_type' => $target]);
        }

        if ($dateFrom !== null) {
            $query->andWhere(new Expression(
                'COALESCE(mu.last_published_at, mu.first_published_at) IS NOT NULL'
                . ' AND COALESCE(mu.last_published_at, mu.first_published_at) >= :publishedFrom',
                [':publishedFrom' => $dateFrom . ' 00:00:00'],
            ));
        }

        if ($dateTo !== null) {
            $query->andWhere(new Expression(
                'COALESCE(mu.last_published_at, mu.first_published_at) IS NOT NULL'
                . ' AND COALESCE(mu.last_published_at, mu.first_published_at) <= :publishedTo',
                [':publishedTo' => $dateTo . ' 23:59:59'],
            ));
        }

        $rows = $query->all();

        if (empty($rows)) {
            return [];
        }

        $fileIds = array_values(array_unique(array_map(
            static fn (MediaUsage $usage): int => (int)$usage->file_id,
            $rows,
        )));

        $imagesByFile = [];
        foreach (GalleryImage::find()
            ->with(['gallery'])
            ->where(['file_id' => $fileIds])
            ->all() as $image) {
            $fileId = (int)$image->file_id;
            if (!isset($imagesByFile[$fileId])) {
                $imagesByFile[$fileId] = $image;
            }
        }

        $filesById = File::find()->where(['id' => $fileIds])->indexBy('id')->all();
        $formatsByFile = ImageFileFormat::find()->where(['file_id' => $fileIds])->indexBy('file_id')->all();

        $authorIds = [];
        foreach ($rows as $usage) {
            $fileId = (int)$usage->file_id;
            $image = $imagesByFile[$fileId] ?? null;
            $file = $filesById[$fileId] ?? null;
            $isCalendar = (string)$usage->media_origin === MediaUsage::ORIGIN_CALENDAR_FILE;
            $authorId = $isCalendar
                ? ($file !== null ? (int)$file->created_by : 0)
                : ($image !== null ? (int)$image->created_by : ($file !== null ? (int)$file->created_by : 0));
            if ($authorId > 0) {
                $authorIds[$authorId] = $authorId;
            }
        }

        $usersById = empty($authorIds)
            ? []
            : User::find()->with('profile')->where(['id' => array_values($authorIds)])->indexBy('id')->all();

        $result = [];
        foreach ($rows as $usage) {
            $fileId = (int)$usage->file_id;
            $image = $imagesByFile[$fileId] ?? null;
            $file = $filesById[$fileId] ?? null;
            $format = $formatsByFile[$fileId] ?? null;
            $isCalendar = (string)$usage->media_origin === MediaUsage::ORIGIN_CALENDAR_FILE;
            $gallery = (!$isCalendar && $image !== null) ? $image->gallery : null;
            $galleryTitle = $gallery !== null ? trim((string)$gallery->title) : '';
            $galleryLabel = $galleryTitle !== '' ? $galleryTitle : 'Fil actualité';
            $authorId = $isCalendar
                ? ($file !== null ? (int)$file->created_by : 0)
                : ($image !== null ? (int)$image->created_by : ($file !== null ? (int)$file->created_by : 0));
            $author = $authorId > 0 ? ($usersById[$authorId] ?? null) : null;
            $authorName = $author !== null ? trim((string)$author->displayName) : '';
            if ($authorName === '') {
                $authorName = 'Auteur inconnu';
            }

            $fileName = $file !== null ? trim((string)$file->file_name) : '';
            $title = '';
            if (!$isCalendar && $image !== null) {
                $title = trim((string)$image->title);
                if ($title === '') {
                    $title = $fileName !== '' ? $fileName : 'Image #' . (int)$image->id;
                }
            } else {
                $title = $fileName !== '' ? $fileName : 'Fichier #' . $fileId;
            }

            $thumbUrl = null;
            $fullUrl = null;
            $width = 0;
            $height = 0;

            if (!$isCalendar && $image !== null) {
                $thumbUrl = GalleryPhotoService::mediaUrl((int)$image->id, ImageVariant::WIDTH_THUMB);
                $fullUrl = GalleryPhotoService::mediaUrl((int)$image->id, ImageVariant::WIDTH_VIEWER);
                $width = (int)$image->width;
                $height = (int)$image->height;
            } elseif ($file !== null && stripos((string)$file->mime_type, 'image/') === 0) {
                if ($format !== null) {
                    $width = (int)$format->width;
                    $height = (int)$format->height;
                } else {
                    try {
                        $info = @getimagesizefromstring($file->getStore()->getContent());
                        if (is_array($info)) {
                            $width = (int)($info[0] ?? 0);
                            $height = (int)($info[1] ?? 0);
                        }
                    } catch (\Throwable $e) {
                        $width = 0;
                        $height = 0;
                    }
                }
                $thumbUrl = Url::to([
                    '/vitrine/media/event-file',
                    'id' => $fileId,
                    'w' => ImageVariant::WIDTH_THUMB,
                ]);
                $fullUrl = Url::to([
                    '/vitrine/media/event-file',
                    'id' => $fileId,
                ]);
            }

            $publishedAt = trim((string)($usage->last_published_at ?: $usage->first_published_at ?: ''));

            $result[] = [
                'usage' => $usage,
                'image' => $image,
                'file' => $file,
                'state_label' => self::stateLabel((string)$usage->state),
                'target_label' => (string)$usage->target_label,
                'target_type_label' => self::targetTypeOptions()[(string)$usage->target_type] ?? (string)$usage->target_type,
                'display_title' => $title,
                'file_name' => $fileName,
                'author_id' => $authorId,
                'author_name' => $authorName,
                'gallery_id' => $gallery !== null ? (int)$gallery->id : null,
                'gallery_label' => $galleryLabel,
                'thumb_url' => $thumbUrl,
                'full_url' => $fullUrl,
                'width' => $width,
                'height' => $height,
                'ratio' => $width > 0 && $height > 0 ? $width / $height : 1.0,
                'published_at' => $publishedAt,
                'reserved_at' => (string)($usage->reserved_at ?? ''),
                'withdrawn_at' => (string)($usage->withdrawn_at ?? ''),
            ];
        }

        return $result;
    }

    /**
     * Filter option lists derived from the complete usage history.
     *
     * @return array{authors: array<int, string>, galleries: array<string, string>, states: array<string, string>, targets: array<string, string>}
     */
    public static function historyFilterOptions(): array
    {
        $usages = MediaUsage::find()
            ->select(['file_id', 'media_origin'])
            ->asArray()
            ->all();
        $fileIds = array_values(array_unique(array_map(
            static fn (array $row): int => (int)($row['file_id'] ?? 0),
            $usages,
        )));
        $fileIds = array_values(array_filter($fileIds));

        $imagesByFile = [];
        if (!empty($fileIds)) {
            foreach (GalleryImage::find()
                ->select(['id', 'file_id', 'gallery_id', 'created_by', 'title'])
                ->where(['file_id' => $fileIds])
                ->asArray()
                ->all() as $imageRow) {
                $fileId = (int)($imageRow['file_id'] ?? 0);
                if ($fileId > 0 && !isset($imagesByFile[$fileId])) {
                    $imagesByFile[$fileId] = $imageRow;
                }
            }
        }

        $filesById = empty($fileIds)
            ? []
            : File::find()->select(['id', 'created_by'])->where(['id' => $fileIds])->indexBy('id')->asArray()->all();

        $authorIds = [];
        $galleryIds = [];
        $hasActualite = false;

        foreach ($usages as $usageRow) {
            $fileId = (int)($usageRow['file_id'] ?? 0);
            $isCalendar = (string)($usageRow['media_origin'] ?? '') === MediaUsage::ORIGIN_CALENDAR_FILE;
            $imageRow = $imagesByFile[$fileId] ?? null;
            $fileRow = $filesById[$fileId] ?? null;
            $authorId = $isCalendar
                ? (int)($fileRow['created_by'] ?? 0)
                : (int)($imageRow['created_by'] ?? $fileRow['created_by'] ?? 0);
            if ($authorId > 0) {
                $authorIds[$authorId] = $authorId;
            }
            $galleryId = $isCalendar ? 0 : (int)($imageRow['gallery_id'] ?? 0);
            if ($galleryId > 0) {
                $galleryIds[$galleryId] = $galleryId;
            } else {
                $hasActualite = true;
            }
        }

        $usersById = empty($authorIds)
            ? []
            : User::find()->with('profile')->where(['id' => array_values($authorIds)])->indexBy('id')->all();
        $authorOptions = [];
        foreach ($usersById as $userId => $user) {
            $name = trim((string)$user->displayName);
            if ($name !== '') {
                $authorOptions[(int)$userId] = $name;
            }
        }
        asort($authorOptions, SORT_NATURAL | SORT_FLAG_CASE);

        $galleryOptions = [];
        if (!empty($galleryIds)) {
            foreach (Gallery::find()
                ->select(['id', 'title'])
                ->where(['id' => array_values($galleryIds)])
                ->asArray()
                ->all() as $galleryRow) {
                $title = trim((string)($galleryRow['title'] ?? ''));
                if ($title !== '') {
                    $galleryOptions[(string)(int)$galleryRow['id']] = $title;
                } else {
                    $hasActualite = true;
                }
            }
            foreach ($galleryIds as $galleryId) {
                if (!isset($galleryOptions[(string)$galleryId])) {
                    $hasActualite = true;
                }
            }
        }
        asort($galleryOptions, SORT_NATURAL | SORT_FLAG_CASE);
        if ($hasActualite) {
            $galleryOptions['actualite'] = 'Fil actualité';
        }

        return [
            'authors' => $authorOptions,
            'galleries' => $galleryOptions,
            'states' => self::stateOptions(),
            'targets' => self::targetTypeOptions(),
        ];
    }

    private static function normalizeDateFilter($value): ?string
    {
        $value = trim((string)$value);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)) {
            return null;
        }

        return checkdate((int)$matches[2], (int)$matches[3], (int)$matches[1]) ? $value : null;
    }
}
