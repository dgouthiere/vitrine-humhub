<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use yii\db\ActiveQuery;

/**
 * Ordered gallery photo attached to a journal article.
 *
 * @property int $id
 * @property int $article_id
 * @property int $image_id
 * @property int $sort_order
 *
 * @property-read Article $article
 */
class ArticleImage extends ActiveRecord
{
    public static function tableName()
    {
        return 'vitrine_article_image';
    }

    public function rules()
    {
        return [
            [['article_id', 'image_id'], 'required'],
            [['article_id', 'image_id', 'sort_order'], 'integer'],
        ];
    }

    public function getArticle(): ActiveQuery
    {
        return $this->hasOne(Article::class, ['id' => 'article_id']);
    }
}
