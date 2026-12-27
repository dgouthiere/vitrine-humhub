<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use Yii;

/**
 * Single usage registry for GalleryPlus photos and displayed calendar event
 * images. One row per file id guarantees that a file can never be published
 * on two different targets.
 *
 * @property int $file_id
 * @property string $media_origin
 * @property string $state
 * @property string $target_type
 * @property int $target_id
 * @property int|null $target_ref
 * @property string|null $target_label
 * @property string|null $reserved_at
 * @property int|null $reserved_by
 * @property string|null $first_published_at
 * @property string|null $last_published_at
 * @property int|null $published_by
 * @property string|null $withdrawn_at
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class MediaUsage extends ActiveRecord
{
    public const ORIGIN_GALLERY_IMAGE = 'gallery_image';
    public const ORIGIN_CALENDAR_FILE = 'calendar_file';

    public const STATE_RESERVED = 'reserved';
    public const STATE_PUBLISHED = 'published';
    public const STATE_WITHDRAWN = 'withdrawn';

    public const TARGET_PAGE = 'page';
    public const TARGET_ARTICLE = 'article';
    public const TARGET_MEMBER_PAGE = 'member_page';
    public const TARGET_CALENDAR_EVENT = 'calendar_event';

    public static function tableName()
    {
        return 'vitrine_media_usage';
    }

    public static function primaryKey()
    {
        return ['file_id'];
    }

    public function rules()
    {
        return [
            [['file_id', 'state', 'target_type', 'target_id'], 'required'],
            [['file_id', 'target_id', 'target_ref', 'reserved_by', 'published_by'], 'integer'],
            [['media_origin'], 'in', 'range' => [self::ORIGIN_GALLERY_IMAGE, self::ORIGIN_CALENDAR_FILE]],
            [['state'], 'in', 'range' => [self::STATE_RESERVED, self::STATE_PUBLISHED, self::STATE_WITHDRAWN]],
            [['target_type'], 'in', 'range' => [
                self::TARGET_PAGE,
                self::TARGET_ARTICLE,
                self::TARGET_MEMBER_PAGE,
                self::TARGET_CALENDAR_EVENT,
            ]],
            [['target_label'], 'string', 'max' => 255],
            [['reserved_at', 'first_published_at', 'last_published_at', 'withdrawn_at', 'created_at', 'updated_at'], 'safe'],
        ];
    }

    public function beforeSave($insert)
    {
        $now = date('Y-m-d H:i:s');
        if ($insert && $this->created_at === null) {
            $this->created_at = $now;
        }
        $this->updated_at = $now;

        return parent::beforeSave($insert);
    }

    public function isReserved(): bool
    {
        return $this->state === self::STATE_RESERVED;
    }

    public function isPublished(): bool
    {
        return $this->state === self::STATE_PUBLISHED;
    }

    public function isWithdrawn(): bool
    {
        return $this->state === self::STATE_WITHDRAWN;
    }

    public function matchesTarget(string $targetType, int $targetId): bool
    {
        return $this->target_type === $targetType && (int)$this->target_id === $targetId;
    }
}
