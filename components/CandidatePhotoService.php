<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\gallery_plus\models\GalleryImage;
use Yii;

/**
 * Reads and writes the GalleryPlus photo tag "Vitrine".
 *
 * The indicator lives on gallery_plus_image.is_vitrine; this service is only
 * the bridge that keeps the publication history coherent when the tag changes.
 */
class CandidatePhotoService
{
    public static function isCandidate(int $imageId): bool
    {
        if ($imageId <= 0) {
            return false;
        }

        return (int)GalleryImage::find()
            ->select('is_vitrine')
            ->where(['id' => $imageId])
            ->scalar() === 1;
    }

    public static function setCandidate(int $imageId, bool $candidate, ?int $userId = null): bool
    {
        $image = $imageId > 0 ? GalleryImage::findOne($imageId) : null;
        if ($image === null) {
            return false;
        }

        $wasCandidate = (int)$image->is_vitrine === 1;
        $userId = $userId ?: (Yii::$app->user->id ?: null);

        if ($candidate) {
            if (!$wasCandidate) {
                $image->updateAttributes([
                    'is_vitrine' => 1,
                    'vitrine_tagged_at' => date('Y-m-d H:i:s'),
                    'vitrine_tagged_by' => $userId,
                ]);
            }

            return true;
        }

        if ($wasCandidate) {
            $image->updateAttributes([
                'is_vitrine' => 0,
                'vitrine_tagged_at' => null,
                'vitrine_tagged_by' => null,
            ]);

            MediaUsageService::withdrawForTagRemoval($imageId, $userId);
        }

        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function publishedTargets(int $imageId): array
    {
        return MediaUsageService::publishedTargetsForImage($imageId);
    }
}
