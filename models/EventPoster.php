<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use humhub\modules\vitrine\components\GalleryPresentation;

/**
 * Optional illustration, media and presentation options attached to a HumHub
 * calendar entry for the Vitrine.
 *
 * @property int $id
 * @property int $event_id
 * @property int|null $file_id
 * @property string $position
 * @property int $show_gallery
 * @property int $show_files
 * @property string $presentation
 * @property string $text_side
 * @property int $text_width
 * @property string|null $presentation_options
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class EventPoster extends ActiveRecord
{
    public const POSITION_LEFT = 'left';
    public const POSITION_RIGHT = 'right';
    public const PRESENTATION_CLASSIC = 'classic';
    public const DEFAULT_PRESENTATION = self::PRESENTATION_CLASSIC;

    public static function tableName()
    {
        return 'vitrine_event_poster';
    }

    public static function positionOptions(): array
    {
        return [
            self::POSITION_LEFT => 'À gauche',
            self::POSITION_RIGHT => 'À droite',
        ];
    }

    public static function normalizePosition($position): string
    {
        $position = (string)$position;

        return array_key_exists($position, self::positionOptions())
            ? $position
            : self::POSITION_LEFT;
    }

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function presentationOptions(): array
    {
        return [
            self::PRESENTATION_CLASSIC => [
                'label' => 'Classique (illustration + texte)',
                'description' => 'L’illustration à gauche ou à droite du texte, avec les autres photos et documents joints.',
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
     * @param array<string, mixed> $options
     */
    public function setPresentationOptionsArray(array $options): void
    {
        $this->presentation_options = GalleryPresentation::encodePresentationOptions($options);
    }

    /**
     * @return array{story_format:string, show_captions:int, viewer_delay:int}
     */
    public function getPresentationOptionsArray(): array
    {
        return GalleryPresentation::decodePresentationOptions($this->presentation_options);
    }

    public function rules()
    {
        return [
            [['event_id'], 'required'],
            [['event_id', 'file_id', 'show_gallery', 'show_files', 'text_width'], 'integer'],
            [['position'], 'in', 'range' => array_keys(self::positionOptions())],
            [['presentation'], 'in', 'range' => array_keys(self::presentationOptions())],
            [['text_side'], 'in', 'range' => array_keys(GalleryPresentation::textSideOptions())],
            [['text_width'], 'integer', 'min' => GalleryPresentation::MIN_TEXT_WIDTH, 'max' => GalleryPresentation::MAX_TEXT_WIDTH],
            [['presentation_options'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
        ];
    }

    public function beforeValidate()
    {
        $this->presentation = self::normalizePresentation($this->presentation);
        $this->presentation_options = GalleryPresentation::encodePresentationOptions($this->presentation_options);
        $this->text_side = GalleryPresentation::normalizeTextSide($this->text_side);
        $this->text_width = GalleryPresentation::normalizeTextWidth($this->text_width);

        return parent::beforeValidate();
    }

    public function beforeSave($insert)
    {
        $now = date('Y-m-d H:i:s');
        if ($insert) {
            $this->created_at = $this->created_at ?: $now;
        }
        $this->updated_at = $now;
        $this->position = self::normalizePosition($this->position);
        $this->file_id = (int)$this->file_id > 0 ? (int)$this->file_id : null;
        $this->show_gallery = (int)$this->show_gallery === 1 ? 1 : 0;
        $this->show_files = (int)$this->show_files === 1 ? 1 : 0;
        $this->presentation = self::normalizePresentation($this->presentation);
        $this->presentation_options = GalleryPresentation::encodePresentationOptions($this->presentation_options);
        $this->text_side = GalleryPresentation::normalizeTextSide($this->text_side);
        $this->text_width = GalleryPresentation::normalizeTextWidth($this->text_width);

        return parent::beforeSave($insert);
    }
}
