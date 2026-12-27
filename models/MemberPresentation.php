<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use yii\db\ActiveQuery;
use yii\helpers\Json;

/**
 * Immutable snapshot of an approved member presentation.
 *
 * @property int $id
 * @property int $profile_id
 * @property int|null $portrait_file_id
 * @property string $snapshot_json
 * @property string|null $created_at
 * @property int|null $created_by
 *
 * @property-read MemberProfile $profile
 */
class MemberPresentation extends ActiveRecord
{
    public static function tableName()
    {
        return 'vitrine_member_presentation';
    }

    public function rules()
    {
        return [
            [['profile_id', 'snapshot_json'], 'required'],
            [['profile_id', 'portrait_file_id', 'created_by'], 'integer'],
            [['snapshot_json'], 'string'],
        ];
    }

    public function getProfile(): ActiveQuery
    {
        return $this->hasOne(MemberProfile::class, ['id' => 'profile_id']);
    }

    public function getDecodedSnapshot(): array
    {
        $data = Json::decode((string)$this->snapshot_json);

        return is_array($data) ? $data : [];
    }
}
