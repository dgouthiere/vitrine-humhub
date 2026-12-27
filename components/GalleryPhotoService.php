<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\content\models\Content;
use humhub\modules\gallery_plus\components\ImageVariant;
use humhub\modules\gallery_plus\models\Gallery;
use humhub\modules\gallery_plus\models\GalleryImage;
use humhub\modules\vitrine\models\MediaUsage;
use Yii;
use yii\db\Query;
use yii\helpers\Url;

/**
 * Bridges the vitrine blocks with tagged GalleryPlus images.
 *
 * The backend view is authoritative: only images with gallery_plus_image.is_vitrine
 * are exposed, and the media usage registry is checked for every target.
 */
class GalleryPhotoService
{
    public static function sanitizeIds($ids): array
    {
        if (!is_array($ids)) {
            return [];
        }

        $result = [];
        foreach ($ids as $id) {
            $id = (int)$id;
            if ($id > 0 && !in_array($id, $result, true)) {
                $result[] = $id;
            }
        }

        return $result;
    }

    /**
     * Resolve the manually ordered image IDs for a gallery block, keeping only
     * tagged images available for the target. Legacy "latest" snapshots are
     * handled by PageBuilder from their previous published version.
     */
    public static function resolveImageIds(array $content, ?string $targetType = null, ?int $targetId = null): array
    {
        $ids = self::sanitizeIds($content['image_ids'] ?? []);
        if ($targetType !== null) {
            $ids = self::filterSelectionForTarget($ids, $targetType, $targetId ?? 0);
        }

        return $ids;
    }

    /**
     * Keep only tagged images available for the target (same target
     * reservation/publication or not used yet). Used by snapshots/publish.
     *
     * @param int[] $ids
     * @return int[]
     */
    public static function filterSelectionForTarget(array $ids, string $targetType, int $targetId): array
    {
        $ids = self::sanitizeIds($ids);
        if (empty($ids)) {
            return [];
        }

        $rows = GalleryImage::find()
            ->select(['id', 'file_id', 'is_vitrine'])
            ->where(['id' => $ids, 'is_vitrine' => 1])
            ->andWhere(['not', ['file_id' => null]])
            ->asArray()
            ->all();
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int)$row['id']] = (int)$row['file_id'];
        }

        $usageMap = MediaUsageService::usageMapForFiles(array_values($byId));
        $result = [];
        foreach ($ids as $id) {
            if (!isset($byId[$id])) {
                continue;
            }
            $usage = $usageMap[$byId[$id]] ?? null;
            if ($usage === null) {
                $result[] = $id;
                continue;
            }
            if ($usage['target_type'] === $targetType
                && (int)$usage['target_id'] === $targetId
                && in_array($usage['state'], [MediaUsage::STATE_RESERVED, MediaUsage::STATE_PUBLISHED], true)) {
                $result[] = $id;
            }
        }

        return $result;
    }

    public static function latestPublicImageIds(int $limit, ?string $targetType = null, ?int $targetId = null): array
    {
        $query = GalleryImage::find()
            ->alias('gi')
            ->select('gi.id')
            ->innerJoin(['g' => Gallery::tableName()], 'g.id = gi.gallery_id')
            ->leftJoin(['mu' => MediaUsage::tableName()], 'mu.file_id = gi.file_id')
            ->where(['gi.is_vitrine' => 1])
            ->andWhere(['not', ['gi.file_id' => null]])
            ->orderBy(['gi.created_at' => SORT_DESC, 'gi.id' => SORT_DESC]);

        if ($targetType !== null && $targetId !== null) {
            $query->andWhere([
                'or',
                ['mu.file_id' => null],
                [
                    'and',
                    ['mu.target_type' => $targetType],
                    ['mu.target_id' => $targetId],
                    ['mu.state' => [MediaUsage::STATE_RESERVED, MediaUsage::STATE_PUBLISHED]],
                ],
            ]);
        } else {
            $query->andWhere(['mu.file_id' => null]);
        }

        return self::sanitizeIds($query->limit($limit)->column());
    }

    /**
     * Build the display data of the given images, preserving requested order.
     *
     * When a target is supplied, the image must still be tagged and its usage
     * state must match the target (or any published target for media routes).
     */
    public static function imagesByIds(
        array $ids,
        bool $publicMedia = true,
        ?string $targetType = null,
        ?int $targetId = null,
        bool $requirePublished = true,
    ): array {
        $ids = self::sanitizeIds($ids);
        if (empty($ids)) {
            return [];
        }

        $images = GalleryImage::find()
            ->where(['id' => $ids])
            ->with(['file', 'gallery', 'creator'])
            ->all();

        $byId = [];
        foreach ($images as $image) {
            $byId[(int)$image->id] = $image;
        }

        $result = [];
        foreach ($ids as $id) {
            $image = $byId[$id] ?? null;
            if ($image === null) {
                continue;
            }
            if ($targetType !== null && !self::isImageAllowedForTarget($image, $targetType, $targetId, $requirePublished)) {
                continue;
            }
            $result[] = self::toDisplayArray($image, $publicMedia);
        }

        return $result;
    }

    public static function isImageAllowedForTarget(
        GalleryImage $image,
        string $targetType,
        ?int $targetId,
        bool $requirePublished = true,
    ): bool {
        if ((int)$image->is_vitrine !== 1 || (int)$image->file_id <= 0 || $image->file === null) {
            return false;
        }

        if ($targetId === null) {
            $query = MediaUsage::find()->where([
                'file_id' => (int)$image->file_id,
                'state' => MediaUsage::STATE_PUBLISHED,
            ]);
            if ($targetType !== '') {
                $query->andWhere(['target_type' => $targetType]);
            }

            return $query->exists();
        }

        $usage = MediaUsage::findOne((int)$image->file_id);
        if ($usage === null) {
            return !$requirePublished;
        }

        if ($requirePublished) {
            return $usage->isPublished() && $usage->matchesTarget($targetType, $targetId);
        }

        if ($usage->matchesTarget($targetType, $targetId)) {
            return $usage->isReserved() || $usage->isPublished();
        }

        // Previewing a brand new target before the first save.
        return $targetId <= 0 && $usage->isReserved() && $usage->target_id <= 0;
    }

    /**
     * Lightweight image data for member/series covers.
     */
    public static function coverImagesByIds(
        array $ids,
        bool $publicMedia = true,
        int $width = ImageVariant::WIDTH_GRID,
        ?string $targetType = null,
        ?int $targetId = null,
        bool $requirePublished = true,
    ): array {
        $ids = self::sanitizeIds($ids);
        if (empty($ids)) {
            return [];
        }

        $images = GalleryImage::find()
            ->where(['id' => $ids])
            ->with(['file', 'gallery', 'creator'])
            ->all();

        $byId = [];
        foreach ($images as $image) {
            $byId[(int)$image->id] = $image;
        }

        $width = ImageVariant::normalizeWidth($width);
        $result = [];
        foreach ($ids as $id) {
            $image = $byId[$id] ?? null;
            if ($image === null) {
                continue;
            }
            if ($targetType !== null && !self::isImageAllowedForTarget($image, $targetType, $targetId, $requirePublished)) {
                continue;
            }

            $gallery = $image->gallery;
            $title = $image->getDisplayName();
            $url = $publicMedia
                ? self::mediaUrl((int)$image->id, $width)
                : $image->getThumbUrl($width, $gallery);

            $result[] = [
                'id' => (int)$image->id,
                'title' => $title,
                'alt' => $title,
                'width' => (int)$image->width,
                'height' => (int)$image->height,
                'url' => $url,
                'thumb' => $url,
            ];
        }

        return $result;
    }

    public static function toDisplayArray(GalleryImage $image, bool $publicMedia = true): array
    {
        $gallery = $image->gallery;
        $title = $image->getDisplayName();
        $author = $image->creator !== null ? $image->creator->displayName : '';

        if ($publicMedia) {
            $url = self::mediaUrl((int)$image->id, ImageVariant::WIDTH_WALL);
            $thumb = self::mediaUrl((int)$image->id, ImageVariant::WIDTH_CARD);
            $full = self::mediaUrl((int)$image->id, ImageVariant::WIDTH_VIEWER);
        } else {
            $url = $image->getThumbUrl(ImageVariant::WIDTH_WALL, $gallery);
            $thumb = $image->getThumbUrl(ImageVariant::WIDTH_CARD, $gallery);
            $full = $image->getThumbUrl(ImageVariant::WIDTH_VIEWER, $gallery);
        }

        return [
            'id' => (int)$image->id,
            'title' => $title,
            'alt' => $title,
            'author' => $author,
            'gallery_title' => $gallery !== null ? (string)$gallery->title : '',
            'ratio' => $image->getRatio(),
            'width' => (int)$image->width,
            'height' => (int)$image->height,
            'url' => $url,
            'thumb' => $thumb,
            'full' => $full,
        ];
    }

    public static function mediaUrl(int $imageId, int $width = ImageVariant::WIDTH_WALL): string
    {
        return Url::to([
            '/vitrine/media/index',
            'id' => $imageId,
            'w' => ImageVariant::normalizeWidth($width),
        ]);
    }

    public static function portraitUrl(?int $fileId, int $width = 240): string
    {
        if ($fileId === null || $fileId <= 0) {
            return '';
        }

        return Url::to([
            '/vitrine/media/portrait',
            'id' => $fileId,
            'w' => ImageVariant::normalizeWidth($width),
        ]);
    }

    /**
     * Public whitelist for gallery images served by the vitrine media route:
     * the photo must still carry the Vitrine tag and have a published usage.
     */
    public static function isPubliclyAllowed(int $imageId): bool
    {
        if ($imageId <= 0) {
            return false;
        }

        $image = GalleryImage::find()
            ->select(['id', 'file_id', 'is_vitrine'])
            ->where(['id' => $imageId])
            ->one();

        if ($image === null || (int)$image->is_vitrine !== 1 || (int)$image->file_id <= 0) {
            return false;
        }

        return MediaUsage::find()
            ->where([
                'file_id' => (int)$image->file_id,
                'state' => MediaUsage::STATE_PUBLISHED,
            ])
            ->exists();
    }

    /**
     * All tagged GalleryPlus photos, ordered by gallery and source order.
     *
     * @return GalleryImage[]
     */
    public static function taggedImageModels(): array
    {
        return GalleryImage::find()
            ->alias('gi')
            ->with(['file', 'gallery', 'creator'])
            ->where(['gi.is_vitrine' => 1])
            ->andWhere(['not', ['gi.file_id' => null]])
            ->orderBy(['gi.gallery_id' => SORT_ASC, 'gi.sort_order' => SORT_ASC, 'gi.id' => SORT_ASC])
            ->all();
    }

    /**
     * Composer entries with availability and human reason for a target.
     *
     * @param GalleryImage[] $images
     * @return array<int, array<string, mixed>>
     */
    public static function composerEntries(array $images, string $targetType, int $targetId): array
    {
        $fileIds = [];
        foreach ($images as $image) {
            $fileId = (int)$image->file_id;
            if ($fileId > 0) {
                $fileIds[] = $fileId;
            }
        }
        $usageMap = MediaUsageService::usageMapForFiles($fileIds);
        $entries = [];

        foreach ($images as $image) {
            $fileId = (int)$image->file_id;
            if ($fileId <= 0 || $image->file === null) {
                continue;
            }
            $usage = $usageMap[$fileId] ?? null;
            $available = true;
            $reason = '';
            if ($usage !== null) {
                $sameTarget = $usage['target_type'] === $targetType && (int)$usage['target_id'] === $targetId;
                if ($sameTarget && in_array($usage['state'], [MediaUsage::STATE_RESERVED, MediaUsage::STATE_PUBLISHED], true)) {
                    $available = true;
                } else {
                    $available = false;
                    $reason = self::describeUsage($usage);
                }
            }
            $gallery = $image->gallery;
            $creator = $image->creator;
            $entries[] = [
                'id' => (int)$image->id,
                'title' => $image->getDisplayName(),
                'gallery' => $gallery !== null ? (string)$gallery->title : '',
                'gallery_title' => $gallery !== null ? (string)$gallery->title : '',
                'author' => $creator !== null ? $creator->displayName : '',
                'author_id' => (int)$image->created_by,
                'thumb' => $image->getThumbUrl(ImageVariant::WIDTH_CARD, $gallery),
                'ribbon_thumb' => $image->getThumbUrl(ImageVariant::WIDTH_THUMB, $gallery),
                'url' => $image->getThumbUrl(ImageVariant::WIDTH_WALL, $gallery),
                'full' => $image->getThumbUrl(ImageVariant::WIDTH_VIEWER, $gallery),
                'width' => (int)$image->width,
                'height' => (int)$image->height,
                'ratio' => $image->getRatio(),
                'format' => (string)($image->format ?? ''),
                'color_mode' => (int)$image->is_black_white === 1 ? 'bw' : 'color',
                'available' => $available,
                'reason' => $reason,
                'usage' => $usage,
            ];
        }

        return $entries;
    }

    /**
     * Human readable explanation for a photo that cannot be selected.
     *
     * @param array<string, mixed> $usage
     */
    private static function describeUsage(array $usage): string
    {
        $state = (string)($usage['state'] ?? '');
        $label = trim((string)($usage['target_label'] ?? ''));
        $name = $label;
        $separator = strpos($label, ' : ');
        if ($separator !== false) {
            $name = trim(substr($label, $separator + 3));
        } else {
            foreach (['Page membre ', 'Événement ', 'Evenement ', 'Journal ', 'Article ', 'Page '] as $prefix) {
                if (stripos($name, $prefix) === 0) {
                    $name = trim(substr($name, strlen($prefix)));
                    break;
                }
            }
        }
        $hasName = $name !== '' && $name[0] !== '#';

        if ($state === MediaUsage::STATE_RESERVED) {
            return 'Réservée dans un brouillon' . ($label !== '' ? ' — ' . $label : '');
        }

        $target = match ((string)($usage['target_type'] ?? '')) {
            MediaUsage::TARGET_PAGE => $hasName ? 'la page « ' . $name . ' »' : $label,
            MediaUsage::TARGET_ARTICLE => $hasName ? 'le Journal « ' . $name . ' »' : $label,
            MediaUsage::TARGET_MEMBER_PAGE => $hasName ? 'la page membre de ' . $name : $label,
            MediaUsage::TARGET_CALENDAR_EVENT => $hasName ? 'l’événement ' . $name : $label,
            default => $label,
        };

        $date = '';
        if ($state === MediaUsage::STATE_WITHDRAWN) {
            $rawDate = (string)($usage['withdrawn_at'] ?? '');
        } else {
            $rawDate = (string)($usage['first_published_at'] ?? '');
            if ($rawDate === '') {
                $rawDate = (string)($usage['last_published_at'] ?? '');
            }
        }
        if ($rawDate !== '' && strtotime($rawDate) !== false) {
            $date = Yii::$app->formatter->asDate($rawDate, 'short');
        }

        if ($state === MediaUsage::STATE_WITHDRAWN) {
            return 'Utilisée puis retirée'
                . ($target !== '' ? ' — ' . $target : '')
                . ($date !== '' ? ' le ' . $date : '');
        }

        return 'Déjà publiée'
            . ($target !== '' ? ' sur ' . $target : '')
            . ($date !== '' ? ' le ' . $date : '');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function composerEntriesForTarget(string $targetType, int $targetId): array
    {
        return self::composerEntries(self::taggedImageModels(), $targetType, $targetId);
    }

    /**
     * @return array<int, string> authorId => display name
     */
    public static function pickerAuthorOptions(array $pickerImages): array
    {
        $options = [];
        foreach ($pickerImages as $image) {
            $id = (int)($image['author_id'] ?? 0);
            $name = trim((string)($image['author'] ?? ''));
            if ($id > 0 && $name !== '') {
                $options[$id] = $name;
            }
        }
        asort($options);

        return $options;
    }
}
