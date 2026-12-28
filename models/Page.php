<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use Yii;
use yii\db\ActiveQuery;
use yii\helpers\Inflector;
use yii\helpers\Url;

/**
 * A vitrine page edited in the builder and published as immutable snapshots.
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $meta_description
 * @property int $is_home
 * @property int $show_in_menu
 * @property string|null $menu_label
 * @property int $sort_order
 * @property int|null $published_version_id
 * @property string|null $published_at
 * @property int|null $published_by
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 *
 * @property-read PageVersion|null $publishedVersion
 * @property-read Container[] $containers
 */
class Page extends ActiveRecord
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_MODIFIED = 'modified';
    public const STATUS_PUBLISHED = 'published';

    public static function tableName()
    {
        return 'vitrine_page';
    }

    public function rules()
    {
        return [
            [['title', 'slug'], 'required'],
            [['title', 'menu_label'], 'trim'],
            [['title'], 'string', 'max' => 255],
            [['menu_label'], 'string', 'max' => 120],
            [['slug'], 'trim'],
            [['slug'], 'string', 'max' => 120],
            [['slug'], 'match', 'pattern' => '/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            [['slug'], 'unique'],
            [['meta_description'], 'trim'],
            [['meta_description'], 'string', 'max' => 500],
            [['is_home', 'show_in_menu'], 'boolean'],
            [['sort_order'], 'integer'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => 'Titre de la page',
            'slug' => 'Identifiant dans l’URL',
            'meta_description' => 'Description pour les moteurs de recherche',
            'is_home' => 'Page d’accueil de la vitrine',
            'show_in_menu' => 'Afficher dans le menu du site',
            'menu_label' => 'Libellé dans le menu (optionnel)',
        ];
    }

    public function beforeSave($insert)
    {
        $this->slug = strtolower(trim((string)$this->slug));

        if ($this->slug === '') {
            $this->slug = Inflector::slug((string)$this->title);
        }

        if ($this->slug === '') {
            $this->slug = 'page';
        }

        $this->menu_label = trim((string)$this->menu_label);
        $this->meta_description = trim((string)$this->meta_description);
        $this->sort_order = (int)$this->sort_order;

        if ((bool)$this->is_home) {
            $condition = ['is_home' => 1];
            if (!$this->isNewRecord) {
                $condition = ['and', $condition, ['<>', 'id', (int)$this->id]];
            }
            static::updateAll(['is_home' => 0], $condition);
        }

        return parent::beforeSave($insert);
    }

    public function getPublishedVersion(): ActiveQuery
    {
        return $this->hasOne(PageVersion::class, ['id' => 'published_version_id']);
    }

    public function getContainers(): ActiveQuery
    {
        return $this->hasMany(Container::class, ['page_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public function getVersions(): ActiveQuery
    {
        return $this->hasMany(PageVersion::class, ['page_id' => 'id'])
            ->orderBy(['version_number' => SORT_DESC, 'id' => SORT_DESC]);
    }

    public function isPublished(): bool
    {
        return (int)$this->published_version_id > 0;
    }

    public function hasUnpublishedChanges(): bool
    {
        if (!$this->isPublished()) {
            return true;
        }

        return \humhub\modules\vitrine\components\PageChangeService::hasUnpublishedChanges($this);
    }

    public function getStatus(): string
    {
        if (!$this->isPublished()) {
            return self::STATUS_DRAFT;
        }

        return $this->hasUnpublishedChanges() ? self::STATUS_MODIFIED : self::STATUS_PUBLISHED;
    }

    public function getStatusLabel(): string
    {
        switch ($this->getStatus()) {
            case self::STATUS_MODIFIED:
                return 'Modifications non publiées';
            case self::STATUS_PUBLISHED:
                return 'Publiée';
            default:
                return 'Brouillon';
        }
    }

    public function getMenuLabel(): string
    {
        $label = trim((string)$this->menu_label);

        return $label !== '' ? $label : (string)$this->title;
    }

    public function getPublicUrl(bool $scheme = false): string
    {
        return Url::to(['/vitrine/page', 'slug' => $this->slug], $scheme);
    }

    public function getPreviewUrl(bool $scheme = false): string
    {
        return Url::to(['/vitrine/page', 'slug' => $this->slug, 'preview' => 1], $scheme);
    }

    public function touch(): void
    {
        $now = date('Y-m-d H:i:s');
        $this->updateAttributes([
            'updated_at' => $now,
            'updated_by' => Yii::$app->user->id,
        ]);
    }

    public static function findPublishedBySlug(string $slug): ?self
    {
        return static::find()
            ->where(['slug' => $slug])
            ->andWhere(['not', ['published_version_id' => null]])
            ->andWhere(['>', 'published_version_id', 0])
            ->one();
    }

    public static function findPublishedHome(): ?self
    {
        $page = static::find()
            ->where(['is_home' => 1])
            ->andWhere(['>', 'published_version_id', 0])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->one();

        if ($page !== null) {
            return $page;
        }

        return static::find()
            ->where(['>', 'published_version_id', 0])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->one();
    }

    /**
     * @return self[]
     */
    public static function findPublishedMenu(): array
    {
        return static::find()
            ->where(['show_in_menu' => 1])
            ->andWhere(['>', 'published_version_id', 0])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
    }
}
