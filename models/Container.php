<?php

namespace humhub\modules\vitrine\models;

use humhub\components\ActiveRecord;
use yii\db\ActiveQuery;
use yii\helpers\Json;

/**
 * A content block placed on a vitrine page.
 *
 * @property int $id
 * @property int $page_id
 * @property string $type
 * @property int $sort_order
 * @property string|null $settings_json
 * @property string|null $content_json
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property-read Page $page
 */
class Container extends ActiveRecord
{
    public const TYPE_TEXT = 'text';
    public const TYPE_GALLERY = 'gallery';
    public const TYPE_EVENTS = 'events';
    public const TYPE_MEMBERS = 'members';
    public const TYPE_BLOG = 'blog';
    public const TYPE_EDITORIAL_TEXT = 'editorial_text';

    public static function tableName()
    {
        return 'vitrine_container';
    }

    public static function typeOptions(): array
    {
        return [
            self::TYPE_TEXT => 'Texte',
            self::TYPE_GALLERY => 'Photos',
            self::TYPE_EVENTS => 'Événements (Calendrier)',
            self::TYPE_MEMBERS => 'Membres',
            self::TYPE_BLOG => 'Journal (articles)',
            self::TYPE_EDITORIAL_TEXT => 'Bloc éditorial (texte du Cercle)',
        ];
    }

    public function rules()
    {
        return [
            [['page_id', 'type'], 'required'],
            [['page_id', 'sort_order'], 'integer'],
            [['type'], 'in', 'range' => array_keys(self::typeOptions())],
            [['settings_json', 'content_json'], 'string'],
        ];
    }

    public function getPage(): ActiveQuery
    {
        return $this->hasOne(Page::class, ['id' => 'page_id']);
    }

    public function getSettings(): array
    {
        $data = Json::decode((string)$this->settings_json);

        return is_array($data) ? $data : [];
    }

    public function setSettings(array $settings): void
    {
        $this->settings_json = Json::encode($settings, JSON_UNESCAPED_UNICODE);
    }

    public function getContent(): array
    {
        $data = Json::decode((string)$this->content_json);

        return is_array($data) ? $data : [];
    }

    public function setContent(array $content): void
    {
        $this->content_json = Json::encode($content, JSON_UNESCAPED_UNICODE);
    }

    public function getTypeLabel(): string
    {
        $options = self::typeOptions();

        return $options[$this->type] ?? (string)$this->type;
    }

    public function getSummary(): string
    {
        $content = $this->getContent();

        if ($this->type === self::TYPE_TEXT) {
            $title = trim((string)($content['title'] ?? ''));
            if ($title !== '') {
                return $title;
            }
            $body = trim((string)($content['body'] ?? ''));

            return $body !== '' ? mb_substr($body, 0, 80) : 'Texte vide';
        }

        if ($this->type === self::TYPE_GALLERY) {
            $title = trim((string)($content['title'] ?? ''));
            $count = count((array)($content['image_ids'] ?? []));
            $detail = $count . ' photo' . ($count > 1 ? 's' : '');

            return ($title !== '' ? $title . ' — ' : '') . 'Sélection manuelle (' . $detail . ')';
        }

        if ($this->type === self::TYPE_EVENTS) {
            $title = trim((string)($content['title'] ?? ''));

            return ($title !== '' ? $title . ' — ' : '') . 'Agenda du module Calendar';
        }

        if ($this->type === self::TYPE_MEMBERS) {
            $title = trim((string)($content['title'] ?? ''));

            return ($title !== '' ? $title . ' — ' : '') . 'Liste dynamique des membres validés';
        }

        if ($this->type === self::TYPE_BLOG) {
            $title = trim((string)($content['title'] ?? ''));
            $count = \humhub\modules\vitrine\components\BlogService::publishedCount();
            $detail = $count . ' article' . ($count > 1 ? 's' : '') . ' publié' . ($count > 1 ? 's' : '');

            return ($title !== '' ? $title . ' — ' : '') . 'Journal (' . $detail . ')';
        }

        if ($this->type === self::TYPE_EDITORIAL_TEXT) {
            $title = trim((string)($content['title'] ?? ''));
            $textId = (int)($content['text_id'] ?? 0);
            $text = $textId > 0 ? \humhub\modules\vitrine\models\VitrineText::findOne($textId) : null;
            $libraryTitle = $text !== null ? trim((string)$text->title) : 'Aucun texte sélectionné';
            $label = $title !== '' ? $title : $libraryTitle;

            return $label . ' — Texte éditorial (' . $libraryTitle . ')';
        }

        return '';
    }
}
