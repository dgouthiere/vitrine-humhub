<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use yii\db\ActiveQuery;
use yii\helpers\Json;

/**
 * Immutable published snapshot of a vitrine page.
 *
 * @property int $id
 * @property int $page_id
 * @property int $version_number
 * @property string $snapshot_json
 * @property string|null $created_at
 * @property int|null $created_by
 *
 * @property-read Page $page
 */
class PageVersion extends ActiveRecord
{
    public static function tableName()
    {
        return 'vitrine_page_version';
    }

    public function rules()
    {
        return [
            [['page_id', 'version_number', 'snapshot_json'], 'required'],
            [['page_id', 'version_number'], 'integer'],
            [['snapshot_json'], 'string'],
        ];
    }

    public function getPage(): ActiveQuery
    {
        return $this->hasOne(Page::class, ['id' => 'page_id']);
    }

    public function getDecodedSnapshot(): array
    {
        $data = Json::decode((string)$this->snapshot_json);

        return is_array($data) ? $data : [];
    }
}
