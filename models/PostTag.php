<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;

/**
 * Vitrine Journal tag for a HumHub post.
 *
 * @property int $post_id
 * @property int $is_vitrine
 * @property string|null $tagged_at
 * @property int|null $tagged_by
 * @property string|null $updated_at
 */
class PostTag extends ActiveRecord
{
    public static function tableName()
    {
        return 'vitrine_post_tag';
    }

    public function rules()
    {
        return [
            [['post_id'], 'required'],
            [['post_id', 'tagged_by'], 'integer'],
            [['is_vitrine'], 'boolean'],
            [['tagged_at'], 'safe'],
        ];
    }

    public function beforeSave($insert)
    {
        $this->updated_at = date('Y-m-d H:i:s');

        return parent::beforeSave($insert);
    }
}
