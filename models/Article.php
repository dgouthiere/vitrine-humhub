<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use humhub\modules\vitrine\components\GalleryPresentation;
use Yii;
use yii\db\ActiveQuery;
use yii\helpers\Inflector;
use yii\helpers\Url;

/**
 * Lightweight editorial article of the Vitrine journal.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $category
 * @property string|null $excerpt
 * @property string|null $body
 * @property int|null $cover_image_id
 * @property string $presentation
 * @property string|null $presentation_options
 * @property string $text_side
 * @property int $text_width
 * @property int $featured_image_width
 * @property int $show_excerpt
 * @property string $status
 * @property string|null $published_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 *
 * @property-read ArticleImage[] $images
 */
class Article extends ActiveRecord
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const PRESENTATION_CLASSIC = 'classic';
    public const DEFAULT_PRESENTATION = self::PRESENTATION_CLASSIC;

    public const DEFAULT_FEATURED_IMAGE_WIDTH = 30;
    public const MIN_FEATURED_IMAGE_WIDTH = 15;
    public const MAX_FEATURED_IMAGE_WIDTH = 60;

    /** Editorial categories: key => public label. */
    public const CATEGORIES = [
        'expositions' => 'Expositions',
        'projets' => 'Projets',
        'sorties' => 'Sorties',
        'ateliers' => 'Ateliers',
        'vie-du-club' => 'Vie du club',
    ];

    public static function tableName()
    {
        return 'vitrine_article';
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_DRAFT => 'Brouillon',
            self::STATUS_PUBLISHED => 'Publié',
        ];
    }

    public static function categoryOptions(): array
    {
        return self::CATEGORIES;
    }

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function presentationOptions(): array
    {
        return [
            self::PRESENTATION_CLASSIC => [
                'label' => 'Classique (texte puis galerie)',
                'description' => 'Le texte de l’article suivi de la galerie de photos.',
            ],
        ] + GalleryPresentation::options();
    }

    public static function normalizePresentation($value): string
    {
        $value = trim((string)$value);
        if ($value === '' || $value === self::PRESENTATION_CLASSIC) {
            return self::PRESENTATION_CLASSIC;
        }

        if (in_array($value, GalleryPresentation::allowedKeys(), true)) {
            return GalleryPresentation::normalize($value, GalleryPresentation::DEFAULT_MODE);
        }

        return self::PRESENTATION_CLASSIC;
    }

    public static function featuredImageWidthOptions(): array
    {
        return [
            15 => '15 %',
            20 => '20 %',
            25 => '25 %',
            30 => '30 %',
            35 => '35 %',
            40 => '40 %',
            45 => '45 %',
            50 => '50 %',
            55 => '55 %',
            60 => '60 %',
        ];
    }

    public static function normalizeFeaturedImageWidth($value): int
    {
        $width = (int)$value;
        if ($width <= 0) {
            return self::DEFAULT_FEATURED_IMAGE_WIDTH;
        }

        return max(self::MIN_FEATURED_IMAGE_WIDTH, min(self::MAX_FEATURED_IMAGE_WIDTH, $width));
    }

    public function rules()
    {
        return [
            [['title', 'body'], 'required'],
            [['title'], 'trim'],
            [['title'], 'string', 'max' => 255],
            [['slug'], 'trim'],
            [['slug'], 'string', 'max' => 160],
            [['slug'], 'match', 'pattern' => '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'message' => 'L’identifiant ne peut contenir que des minuscules, des chiffres et des tirets.'],
            [['slug'], 'unique'],
            [['category'], 'trim'],
            [['category'], 'in', 'range' => array_keys(self::CATEGORIES), 'message' => 'Catégorie inconnue.'],
            [['excerpt'], 'trim'],
            [['excerpt'], 'string', 'max' => 1200],
            [['body'], 'trim'],
            [['body'], 'string', 'max' => 60000],
            [['cover_image_id'], 'integer'],
            [['presentation'], 'in', 'range' => array_keys(self::presentationOptions())],
            [['presentation_options'], 'string'],
            [['text_side'], 'in', 'range' => array_keys(GalleryPresentation::textSideOptions())],
            [['text_width'], 'integer', 'min' => GalleryPresentation::MIN_TEXT_WIDTH, 'max' => GalleryPresentation::MAX_TEXT_WIDTH],
            [['featured_image_width'], 'integer', 'min' => self::MIN_FEATURED_IMAGE_WIDTH, 'max' => self::MAX_FEATURED_IMAGE_WIDTH],
            [['show_excerpt'], 'boolean'],
            [['status'], 'in', 'range' => array_keys(self::statusOptions())],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => 'Titre',
            'slug' => 'Identifiant dans l’URL',
            'category' => 'Catégorie',
            'excerpt' => 'Extrait',
            'body' => 'Texte de l’article',
            'cover_image_id' => 'Photo de couverture',
            'presentation' => 'Présentation',
            'text_side' => 'Position du texte',
            'text_width' => 'Largeur de la colonne texte (mode Texte + images)',
            'featured_image_width' => 'Largeur de la couverture dans l’encart « À la une »',
            'show_excerpt' => 'Afficher aussi le chapeau en tête de l’article',
            'status' => 'Statut',
            'published_at' => 'Date de publication',
        ];
    }

    public function beforeValidate()
    {
        $this->title = trim((string)$this->title);
        $this->slug = strtolower(trim((string)$this->slug));
        $this->category = trim((string)$this->category);
        $this->excerpt = trim((string)$this->excerpt);
        $this->body = trim((string)$this->body);

        if ($this->category === '') {
            $this->category = null;
        }

        if ($this->excerpt === '') {
            $this->excerpt = null;
        }

        if ($this->slug === '') {
            $base = Inflector::slug((string)$this->title);
            if ($base === '') {
                $base = 'article';
            }
            $base = substr($base, 0, 150);
            $slug = $base;
            $suffix = 2;
            $query = static::find()->where(['slug' => $slug]);
            if (!$this->isNewRecord) {
                $query->andWhere(['<>', 'id', (int)$this->id]);
            }
            while ($query->exists()) {
                $slug = $base . '-' . $suffix;
                $suffix++;
                $query = static::find()->where(['slug' => $slug]);
                if (!$this->isNewRecord) {
                    $query->andWhere(['<>', 'id', (int)$this->id]);
                }
            }
            $this->slug = $slug;
        }

        if ((int)$this->cover_image_id <= 0) {
            $this->cover_image_id = null;
        }

        $this->presentation = self::normalizePresentation($this->presentation);
        $this->presentation_options = GalleryPresentation::encodePresentationOptions($this->presentation_options);
        $this->text_side = GalleryPresentation::normalizeTextSide($this->text_side);
        $this->text_width = GalleryPresentation::normalizeTextWidth($this->text_width);
        $this->featured_image_width = self::normalizeFeaturedImageWidth($this->featured_image_width);
        $this->show_excerpt = !empty($this->show_excerpt) ? 1 : 0;

        return parent::beforeValidate();
    }

    public function beforeSave($insert)
    {
        $now = date('Y-m-d H:i:s');

        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
            if ($this->created_by === null) {
                $this->created_by = Yii::$app->user->id;
            }
        }

        $this->updated_at = $now;
        $this->updated_by = Yii::$app->user->id;

        if (!is_string($this->status) || $this->status === '') {
            $this->status = self::STATUS_DRAFT;
        }

        $publishedAt = trim((string)$this->published_at);
        if ($publishedAt !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $publishedAt)) {
            $this->published_at = $publishedAt . ' 12:00:00';
        }

        if ($this->status === self::STATUS_PUBLISHED && trim((string)$this->published_at) === '') {
            $this->published_at = $now;
        }

        if (trim((string)$this->published_at) === '') {
            $this->published_at = null;
        }

        return parent::beforeSave($insert);
    }

    /**
     * @return array{story_format:string, show_captions:int, viewer_delay:int}
     */
    public function getPresentationOptionsArray(): array
    {
        return GalleryPresentation::decodePresentationOptions($this->presentation_options);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function setPresentationOptionsArray(array $options): void
    {
        $this->presentation_options = GalleryPresentation::encodePresentationOptions($options);
    }

    public function getImages(): ActiveQuery
    {
        return $this->hasMany(ArticleImage::class, ['article_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function getCategoryLabel(): string
    {
        $key = (string)$this->category;

        return self::CATEGORIES[$key] ?? '';
    }

    public function getExcerptText(int $limit = 200): string
    {
        $excerpt = trim((string)$this->excerpt);
        if ($excerpt === '') {
            $text = preg_replace('/^\s*##\s*/m', '', (string)$this->body);
            $text = preg_replace('/\s+/u', ' ', (string)$text);
            $excerpt = trim((string)$text);
        }

        if (mb_strlen($excerpt) > $limit) {
            return rtrim(mb_substr($excerpt, 0, $limit - 1)) . '…';
        }

        return $excerpt;
    }

    public function getPublicUrl(bool $scheme = false): string
    {
        return Url::to(['/vitrine/article/view', 'slug' => $this->slug], $scheme);
    }

    public function getPreviewUrl(bool $scheme = false): string
    {
        return Url::to(['/vitrine/article/view', 'slug' => $this->slug, 'preview' => 1], $scheme);
    }
}
