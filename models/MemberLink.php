<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use yii\db\ActiveQuery;

/**
 * Additional free-form link shown on a published member page (Flickr, Behance,
 * portfolio, etc.). Standard social networks come from HumHub's user profile.
 *
 * @property int $id
 * @property int $profile_id
 * @property string $label
 * @property string $url
 * @property int $sort_order
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class MemberLink extends ActiveRecord
{
    public const MAX_LABEL_LENGTH = 120;
    public const MAX_URL_LENGTH = 500;

    public static function tableName()
    {
        return 'vitrine_member_link';
    }

    public function rules()
    {
        return [
            [['profile_id', 'label', 'url'], 'required'],
            [['profile_id', 'sort_order'], 'integer'],
            [['label', 'url'], 'trim'],
            [['label'], 'string', 'max' => self::MAX_LABEL_LENGTH],
            [['url'], 'string', 'max' => self::MAX_URL_LENGTH],
            [['url'], 'url', 'defaultScheme' => 'https', 'validSchemes' => ['http', 'https']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'label' => 'Libellé',
            'url' => 'Adresse du lien',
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

    public function getProfile(): ActiveQuery
    {
        return $this->hasOne(MemberProfile::class, ['id' => 'profile_id']);
    }
}
