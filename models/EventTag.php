<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;

/**
 * Vitrine publication tag of a HumHub calendar event (root event id for a
 * recurrent series).
 *
 * @property int $event_id
 * @property int $is_vitrine
 * @property string|null $tagged_at
 * @property int|null $tagged_by
 * @property string|null $updated_at
 */
class EventTag extends ActiveRecord
{
    public static function tableName()
    {
        return 'vitrine_event_tag';
    }

    public static function primaryKey()
    {
        return ['event_id'];
    }

    public function rules()
    {
        return [
            [['event_id'], 'required'],
            [['event_id', 'tagged_by'], 'integer'],
            [['is_vitrine'], 'boolean'],
            [['tagged_at', 'updated_at'], 'safe'],
        ];
    }

    public function beforeSave($insert)
    {
        $this->updated_at = date('Y-m-d H:i:s');

        return parent::beforeSave($insert);
    }

    public function isTagged(): bool
    {
        return (int)$this->is_vitrine === 1;
    }
}
