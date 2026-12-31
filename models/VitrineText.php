<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\file\models\File;
use Yii;
use yii\db\ActiveQuery;

/**
 * Editorial text of the Circle, reusable in Vitrine pages through the
 * "editorial_text" container. Independent from HumHub spaces.
 *
 * @property int $id
 * @property string $title
 * @property string|null $subtitle
 * @property string|null $body
 * @property int|null $cover_file_id
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 *
 * @property-read File|null $coverFile
 */
class VitrineText extends ActiveRecord
{
    public static function tableName()
    {
        return 'vitrine_text';
    }

    public function rules()
    {
        return [
            [['title'], 'required'],
            [['title', 'subtitle'], 'trim'],
            [['title', 'subtitle'], 'string', 'max' => 255],
            [['body'], 'string'],
            [['cover_file_id', 'created_by', 'updated_by'], 'integer'],
            [['created_by', 'updated_by'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => 'Titre',
            'subtitle' => 'Sur-titre',
            'body' => 'Contenu',
            'cover_file_id' => 'Image de couverture',
        ];
    }

    public function beforeSave($insert)
    {
        $now = date('Y-m-d H:i:s');
        $userId = null;
        if (Yii::$app->has('user') && !Yii::$app->user->isGuest) {
            $userId = (int)Yii::$app->user->id;
        }

        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
            if ($this->created_by === null && $userId !== null) {
                $this->created_by = $userId;
            }
        }
        $this->updated_at = $now;
        if ($userId !== null) {
            $this->updated_by = $userId;
        }

        return parent::beforeSave($insert);
    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if (trim((string)$this->body) !== '') {
            try {
                RichText::postProcess((string)$this->body, $this);
            } catch (\Throwable $e) {
                Yii::error($e, 'vitrine');
            }
        }
    }

    public function getCoverFile(): ActiveQuery
    {
        return $this->hasOne(File::class, ['id' => 'cover_file_id']);
    }
}
