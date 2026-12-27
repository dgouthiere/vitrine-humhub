<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;

/**
 * Publication state of a taggued calendar event for one page event block.
 * The same event can be shown in several pages/containers.
 *
 * @property int $id
 * @property int $event_id
 * @property int|null $page_id
 * @property int|null $container_id
 * @property string $state
 * @property string|null $reserved_at
 * @property string|null $published_at
 * @property string|null $unpublished_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class EventPublication extends ActiveRecord
{
    public const STATE_RESERVED = 'reserved';
    public const STATE_PUBLISHED = 'published';
    public const STATE_CANCELLED_VISIBLE = 'cancelled_visible';
    public const STATE_UNPUBLISHED = 'unpublished';

    public static function tableName()
    {
        return 'vitrine_event_publication';
    }

    public function rules()
    {
        return [
            [['event_id', 'state'], 'required'],
            [['event_id', 'page_id', 'container_id', 'created_by', 'updated_by'], 'integer'],
            [['state'], 'in', 'range' => [
                self::STATE_RESERVED,
                self::STATE_PUBLISHED,
                self::STATE_CANCELLED_VISIBLE,
                self::STATE_UNPUBLISHED,
            ]],
            [['reserved_at', 'published_at', 'unpublished_at', 'created_at', 'updated_at'], 'safe'],
        ];
    }

    public function beforeSave($insert)
    {
        $now = date('Y-m-d H:i:s');
        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
        }
        $this->updated_at = $now;

        return parent::beforeSave($insert);
    }

    public function isActivePublished(): bool
    {
        return in_array($this->state, [self::STATE_PUBLISHED, self::STATE_CANCELLED_VISIBLE], true);
    }

    public function isCancelledVisible(): bool
    {
        return $this->state === self::STATE_CANCELLED_VISIBLE;
    }
}
