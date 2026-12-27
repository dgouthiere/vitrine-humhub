<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;

/**
 * Optional illustration and media options attached to a HumHub calendar entry for the Vitrine.
 *
 * @property int $id
 * @property int $event_id
 * @property int|null $file_id
 * @property string $position
 * @property int $show_gallery
 * @property int $show_files
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class EventPoster extends ActiveRecord
{
    public const POSITION_LEFT = 'left';
    public const POSITION_RIGHT = 'right';

    public static function tableName()
    {
        return 'vitrine_event_poster';
    }

    public static function positionOptions(): array
    {
        return [
            self::POSITION_LEFT => 'À gauche',
            self::POSITION_RIGHT => 'À droite',
        ];
    }

    public static function normalizePosition($position): string
    {
        $position = (string)$position;

        return array_key_exists($position, self::positionOptions())
            ? $position
            : self::POSITION_LEFT;
    }

    public function rules()
    {
        return [
            [['event_id'], 'required'],
            [['event_id', 'file_id', 'show_gallery', 'show_files'], 'integer'],
            [['position'], 'in', 'range' => array_keys(self::positionOptions())],
            [['created_at', 'updated_at'], 'safe'],
        ];
    }

    public function beforeSave($insert)
    {
        $now = date('Y-m-d H:i:s');
        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
        }
        $this->updated_at = $now;
        $this->position = self::normalizePosition($this->position);
        $this->file_id = (int)$this->file_id > 0 ? (int)$this->file_id : null;
        $this->show_gallery = (int)$this->show_gallery === 1 ? 1 : 0;
        $this->show_files = (int)$this->show_files === 1 ? 1 : 0;

        return parent::beforeSave($insert);
    }
}
