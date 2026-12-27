<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use yii\db\ActiveQuery;

/**
 * @property int $id
 * @property int $series_id
 * @property int $image_id
 * @property int $sort_order
 * @property string|null $created_at
 *
 * @property-read MemberSeries $series
 */
class MemberSeriesPhoto extends ActiveRecord
{
    public static function tableName()
    {
        return 'vitrine_member_series_photo';
    }

    public function rules()
    {
        return [
            [['series_id', 'image_id'], 'required'],
            [['series_id', 'image_id', 'sort_order'], 'integer'],
        ];
    }

    public function getSeries(): ActiveQuery
    {
        return $this->hasOne(MemberSeries::class, ['id' => 'series_id']);
    }
}
