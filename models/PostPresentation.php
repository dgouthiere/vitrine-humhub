<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use humhub\modules\post\models\Post;
use humhub\modules\vitrine\components\GalleryPresentation;
use yii\db\ActiveQuery;
use yii\helpers\Inflector;

/**
 * Vitrine Journal presentation settings attached to a HumHub post.
 *
 * @property int $post_id
 * @property int|null $cover_file_id
 * @property string $presentation
 * @property string $text_side
 * @property int $text_width
 * @property string|null $presentation_options
 * @property string|null $image_file_ids
 * @property int $show_other_images
 * @property string|null $category
 * @property int $featured_image_width
 * @property string $featured_presentation
 * @property string $featured_text_side
 * @property int $featured_text_width
 * @property string|null $featured_presentation_options
 * @property string $slug
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property-read Post|null $post
 */
class PostPresentation extends ActiveRecord
{
    public const PRESENTATION_CLASSIC = 'classic';
    public const DEFAULT_PRESENTATION = self::PRESENTATION_CLASSIC;
    public const FEATURED_PRESENTATION_CLASSIC = 'classic';
    public const DEFAULT_FEATURED_PRESENTATION = self::FEATURED_PRESENTATION_CLASSIC;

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
        return 'vitrine_post_presentation';
    }

    public static function categoryOptions(): array
    {
        return self::CATEGORIES;
    }

    public static function getCategoryLabelFor(?string $category): string
    {
        $category = trim((string)$category);

        return $category !== '' ? (self::CATEGORIES[$category] ?? '') : '';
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

    /**
     * Catalogue of the featured block (« La Une ») of the Journal page: the
     * contextual classic teaser card plus the 16 shared presentation modes.
     *
     * @return array<string, array{label: string, description: string}>
     */
    public static function featuredPresentationOptions(): array
    {
        return [
            self::FEATURED_PRESENTATION_CLASSIC => [
                'label' => 'Classique (encart vedette)',
                'description' => 'L’encart de tête du Journal : couverture, titre, extrait et lien vers l’article.',
            ],
        ] + GalleryPresentation::options();
    }

    /**
     * Catalogue of the principal presentation for non-featured articles: the
     * contextual classic Journal card plus the 16 shared presentation modes.
     *
     * @return array<string, array{label: string, description: string}>
     */
    public static function cardPresentationOptions(): array
    {
        return [
            self::FEATURED_PRESENTATION_CLASSIC => [
                'label' => 'Classique (carte du Journal)',
                'description' => 'La carte du Journal : couverture, catégorie/date, titre, extrait et lien vers l’article.',
            ],
        ] + GalleryPresentation::options();
    }

    public static function normalizeFeaturedPresentation($value): string
    {
        $value = trim((string)$value);
        if ($value === '' || $value === self::FEATURED_PRESENTATION_CLASSIC) {
            return self::FEATURED_PRESENTATION_CLASSIC;
        }

        if (in_array($value, GalleryPresentation::allowedKeys(), true)) {
            return GalleryPresentation::normalize($value, GalleryPresentation::DEFAULT_MODE);
        }

        return self::FEATURED_PRESENTATION_CLASSIC;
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

    public static function uniqueSlug(string $base, int $ignorePostId = 0): string
    {
        $base = strtolower(trim($base));
        $slug = trim((string)Inflector::slug($base, '-'), '-');
        if ($slug === '') {
            $slug = 'article';
        }
        $slug = substr($slug, 0, 150);
        $candidate = $slug;
        $suffix = 2;
        while (self::find()
            ->where(['slug' => $candidate])
            ->andWhere(['<>', 'post_id', $ignorePostId])
            ->exists()) {
            $candidate = $slug . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Transient defaults for a post not yet tagged/presented.
     */
    public static function defaultsFor(Post $post): self
    {
        $model = new self([
            'post_id' => (int)$post->id,
            'presentation' => self::DEFAULT_PRESENTATION,
            'text_side' => GalleryPresentation::DEFAULT_TEXT_SIDE,
            'text_width' => GalleryPresentation::DEFAULT_TEXT_WIDTH,
            'presentation_options' => GalleryPresentation::encodePresentationOptions([]),
            'featured_image_width' => self::DEFAULT_FEATURED_IMAGE_WIDTH,
            'featured_presentation' => self::DEFAULT_FEATURED_PRESENTATION,
            'featured_text_side' => GalleryPresentation::DEFAULT_TEXT_SIDE,
            'featured_text_width' => GalleryPresentation::DEFAULT_TEXT_WIDTH,
            'featured_presentation_options' => GalleryPresentation::encodePresentationOptions([]),
            'show_other_images' => 1,
            'slug' => self::uniqueSlug((string)$post->title, (int)$post->id),
        ]);
        $model->setIsNewRecord(true);

        return $model;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function setPresentationOptionsArray(array $options): void
    {
        $this->presentation_options = GalleryPresentation::encodePresentationOptions($options);
    }

    /**
     * @return array{story_format: string, show_captions: int, viewer_delay: int}
     */
    public function getPresentationOptionsArray(): array
    {
        return GalleryPresentation::decodePresentationOptions($this->presentation_options);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function setFeaturedPresentationOptionsArray(array $options): void
    {
        $this->featured_presentation_options = GalleryPresentation::encodePresentationOptions($options);
    }

    /**
     * @return array{story_format: string, show_captions: int, viewer_delay: int, frame_ratio: string, frame_scale: int}
     */
    public function getFeaturedPresentationOptionsArray(): array
    {
        return GalleryPresentation::decodePresentationOptions($this->featured_presentation_options);
    }

    /**
     * Selected image file ids in gallery order, or null when all attached
     * images should be used (legacy/default behaviour).
     *
     * @return int[]|null
     */
    public function getImageFileIds(): ?array
    {
        if ($this->image_file_ids === null || trim((string)$this->image_file_ids) === '') {
            return null;
        }
        $decoded = json_decode((string)$this->image_file_ids, true);
        if (!is_array($decoded)) {
            return null;
        }

        return array_values(array_unique(array_filter(array_map('intval', $decoded))));
    }

    /**
     * @param int[]|null $fileIds
     */
    public function setImageFileIds(?array $fileIds): void
    {
        if ($fileIds === null) {
            $this->image_file_ids = null;
            return;
        }
        $this->image_file_ids = json_encode(
            array_values(array_unique(array_filter(array_map('intval', $fileIds)))),
            JSON_UNESCAPED_UNICODE
        );
    }

    public function getPost(): ActiveQuery
    {
        return $this->hasOne(Post::class, ['id' => 'post_id']);
    }

    public function rules()
    {
        return [
            [['post_id'], 'required'],
            [['post_id', 'cover_file_id', 'text_width', 'featured_image_width', 'featured_text_width', 'show_other_images'], 'integer'],
            [['show_other_images'], 'boolean'],
            [['presentation'], 'in', 'range' => array_keys(self::presentationOptions())],
            [['text_side'], 'in', 'range' => array_keys(GalleryPresentation::textSideOptions())],
            [['text_width'], 'integer', 'min' => GalleryPresentation::MIN_TEXT_WIDTH, 'max' => GalleryPresentation::MAX_TEXT_WIDTH],
            [['featured_presentation'], 'in', 'range' => array_keys(self::featuredPresentationOptions())],
            [['featured_text_side'], 'in', 'range' => array_keys(GalleryPresentation::textSideOptions())],
            [['featured_text_width'], 'integer', 'min' => GalleryPresentation::MIN_TEXT_WIDTH, 'max' => GalleryPresentation::MAX_TEXT_WIDTH],
            [['featured_image_width'], 'integer', 'min' => self::MIN_FEATURED_IMAGE_WIDTH, 'max' => self::MAX_FEATURED_IMAGE_WIDTH],
            [['category'], 'in', 'range' => array_keys(self::CATEGORIES), 'message' => 'Catégorie inconnue.'],
            [['slug'], 'trim'],
            [['slug'], 'required'],
            [['slug'], 'string', 'max' => 160],
            [['slug'], 'match', 'pattern' => '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'message' => 'L’identifiant ne peut contenir que des minuscules, des chiffres et des tirets.'],
            [['slug'], 'unique'],
            [['category', 'presentation_options', 'featured_presentation_options', 'image_file_ids'], 'safe'],
        ];
    }

    public function beforeValidate()
    {
        $this->presentation = self::normalizePresentation($this->presentation);
        $this->text_side = GalleryPresentation::normalizeTextSide($this->text_side ?? null);
        $this->text_width = GalleryPresentation::normalizeTextWidth($this->text_width ?? null);
        $this->featured_image_width = self::normalizeFeaturedImageWidth($this->featured_image_width);
        $this->presentation_options = GalleryPresentation::encodePresentationOptions(
            GalleryPresentation::normalizePresentationOptions($this->presentation_options)
        );
        $this->featured_presentation = self::normalizeFeaturedPresentation($this->featured_presentation ?? null);
        $this->featured_text_side = GalleryPresentation::normalizeTextSide($this->featured_text_side ?? null);
        $this->featured_text_width = GalleryPresentation::normalizeTextWidth($this->featured_text_width ?? null);
        $this->featured_presentation_options = GalleryPresentation::encodePresentationOptions(
            GalleryPresentation::normalizePresentationOptions($this->featured_presentation_options)
        );
        $this->category = trim((string)$this->category);
        if ($this->category === '') {
            $this->category = null;
        }
        $this->cover_file_id = (int)$this->cover_file_id > 0 ? (int)$this->cover_file_id : null;
        $this->show_other_images = $this->show_other_images === null || $this->show_other_images === ''
            ? 1
            : ((int)$this->show_other_images === 1 ? 1 : 0);

        return parent::beforeValidate();
    }

    public function beforeSave($insert)
    {
        $now = date('Y-m-d H:i:s');
        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
        }
        $this->updated_at = $now;

        return parent::beforeSave($insert);
    }
}
