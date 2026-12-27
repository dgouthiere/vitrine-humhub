<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use humhub\modules\vitrine\components\GalleryPresentation;
use yii\db\ActiveQuery;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $title
 * @property string|null $intro
 * @property string $display_mode
 * @property string|null $presentation_options
 * @property string $text_side
 * @property int $text_width
 * @property int|null $cover_image_id
 * @property int $sort_order
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property-read MemberProfile $profile
 * @property-read MemberSeriesPhoto[] $photos
 */
class MemberSeries extends ActiveRecord
{
    public static function tableName()
    {
        return 'vitrine_member_series';
    }

    public function rules()
    {
        return [
            [['profile_id', 'title'], 'required'],
            [['profile_id', 'sort_order', 'cover_image_id'], 'integer'],
            [['title', 'intro'], 'trim'],
            [['title'], 'string', 'max' => 255],
            [['intro'], 'string', 'max' => 1000],
            [['cover_image_id'], 'default', 'value' => null],
            [['display_mode'], 'in', 'range' => GalleryPresentation::allowedKeys()],
            [['text_side'], 'in', 'range' => array_keys(GalleryPresentation::textSideOptions())],
            [['text_width'], 'integer', 'min' => GalleryPresentation::MIN_TEXT_WIDTH, 'max' => GalleryPresentation::MAX_TEXT_WIDTH],
            [['intro', 'cover_image_id', 'text_side', 'text_width', 'presentation_options'], 'safe'],
        ];
    }

    public function beforeValidate()
    {
        $this->display_mode = GalleryPresentation::normalize((string)($this->display_mode ?? ''), 'row');
        $this->text_side = GalleryPresentation::normalizeTextSide($this->text_side);
        $this->text_width = GalleryPresentation::normalizeTextWidth($this->text_width);
        $this->presentation_options = GalleryPresentation::encodePresentationOptions($this->presentation_options);

        return parent::beforeValidate();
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

    public function getProfile(): ActiveQuery
    {
        return $this->hasOne(MemberProfile::class, ['id' => 'profile_id']);
    }

    public function getPhotos(): ActiveQuery
    {
        return $this->hasMany(MemberSeriesPhoto::class, ['series_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }
}
