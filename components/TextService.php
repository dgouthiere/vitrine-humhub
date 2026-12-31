<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\content\widgets\richtext\converter\RichTextToHtmlConverter;
use humhub\modules\content\widgets\richtext\converter\RichTextToPlainTextConverter;
use humhub\modules\file\models\File;
use humhub\modules\file\models\FileUpload;
use humhub\modules\vitrine\models\Container;
use humhub\modules\vitrine\models\Page;
use humhub\modules\vitrine\models\VitrineText;
use Yii;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\UploadedFile;

/**
 * Editorial text library: rich text rendering, cover upload and usage helpers.
 */
class TextService
{
    public const MAX_COVER_SIZE = 5 * 1024 * 1024;
    public const MAX_COVER_DIMENSION = 5000;

    /**
     * @return array<int, VitrineText>
     */
    public static function availableTexts(): array
    {
        return VitrineText::find()
            ->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
    }

    /**
     * @return array<int, Page>
     */
    public static function usagePages(int $textId): array
    {
        if ($textId <= 0) {
            return [];
        }

        $containers = Container::find()
            ->where(['type' => Container::TYPE_EDITORIAL_TEXT])
            ->orderBy(['page_id' => SORT_ASC, 'sort_order' => SORT_ASC])
            ->all();

        $pageIds = [];
        foreach ($containers as $container) {
            $content = $container->getContent();
            if ((int)($content['text_id'] ?? 0) === $textId) {
                $pageIds[(int)$container->page_id] = true;
            }
        }

        if (empty($pageIds)) {
            return [];
        }

        return Page::find()
            ->where(['id' => array_keys($pageIds)])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
    }

    /**
     * Resolve the text referenced by an "editorial_text" container for the
     * draft preview or the published snapshot. The text content is live, so
     * editing a library text updates every page using it without republishing.
     *
     * @param array<string, mixed> $content
     * @return array<string, mixed>
     */
    public static function resolveContainerContent(array $content): array
    {
        $textId = (int)($content['text_id'] ?? 0);
        $text = $textId > 0 ? VitrineText::findOne($textId) : null;

        if ($text === null) {
            $content['text'] = null;

            return $content;
        }

        $coverFileId = (int)$text->cover_file_id;
        if ($coverFileId > 0) {
            $cover = File::findOne($coverFileId);
            if ($cover === null) {
                $coverFileId = 0;
            }
        }

        $content['text'] = [
            'id' => (int)$text->id,
            'title' => trim((string)$text->title),
            'subtitle' => trim((string)$text->subtitle),
            'body_html' => self::renderHtml((string)$text->body),
            'cover_file_id' => $coverFileId,
            'cover_url' => $coverFileId > 0
                ? Url::to(['/vitrine/media/text-file', 'id' => $coverFileId])
                : null,
            'updated_at' => (string)$text->updated_at,
        ];

        return $content;
    }

    /**
     * Render HumHub rich text to sanitized HTML. References to uploaded files
     * (file-guid:...) are rewritten to the public Vitrine media route.
     */
    public static function renderHtml(string $body): string
    {
        $body = trim($body);
        if ($body === '') {
            return '';
        }

        $body = self::rewriteFileGuids($body);

        try {
            $html = RichTextToHtmlConverter::process($body, ['linkTarget' => '_blank']);
            if (trim((string)$html) !== '') {
                return (string)$html;
            }
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
        }

        return '<p>' . nl2br(Html::encode($body)) . '</p>';
    }

    public static function plainText(string $body): string
    {
        $body = trim($body);
        if ($body === '') {
            return '';
        }

        try {
            $text = RichTextToPlainTextConverter::process($body);
        } catch (\Throwable $e) {
            $text = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $text = str_replace(["\r\n", "\r"], "\n", (string)$text);
        $text = preg_replace('/[ \t]+/u', ' ', $text);
        $text = preg_replace('/\s*\n\s*/', "\n", (string)$text);

        return trim((string)$text);
    }

    public static function validateCoverUpload(UploadedFile $upload): ?string
    {
        if ($upload->error !== UPLOAD_ERR_OK) {
            return 'Le téléversement de l’image de couverture a échoué.';
        }

        $extension = strtolower((string)$upload->getExtension());
        if (!in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            return 'Formats acceptés pour l’image de couverture : PNG, JPG, WebP ou GIF.';
        }

        if ((int)$upload->size > self::MAX_COVER_SIZE) {
            return 'L’image de couverture ne doit pas dépasser 5 Mo.';
        }

        $info = $upload->tempName !== '' && is_file($upload->tempName)
            ? @getimagesize($upload->tempName)
            : false;

        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return 'Le fichier de l’image de couverture est illisible ou corrompu.';
        }

        if ((int)$info[0] > self::MAX_COVER_DIMENSION || (int)$info[1] > self::MAX_COVER_DIMENSION) {
            return 'L’image de couverture ne doit pas dépasser ' . self::MAX_COVER_DIMENSION . ' px de côté.';
        }

        if (!in_array((int)$info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            return 'Formats acceptés pour l’image de couverture : PNG, JPG, WebP ou GIF.';
        }

        return null;
    }

    public static function storeCoverUpload(VitrineText $text, UploadedFile $upload, ?string &$error): ?FileUpload
    {
        if ((int)$text->id <= 0) {
            $error = 'Le texte doit être enregistré avant l’image de couverture.';

            return null;
        }

        $file = new FileUpload();
        $file->setUploadedFile($upload);
        $file->object_model = VitrineText::class;
        $file->object_id = (int)$text->id;

        try {
            if (!$file->save()) {
                $error = self::firstModelError($file) ?: 'Impossible d’enregistrer l’image de couverture.';

                return null;
            }

            if (!$file->getStore()->has()) {
                $file->setStoredFile($upload);
            }

            return $file;
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
            $error = 'Impossible d’enregistrer l’image de couverture.';

            return null;
        }
    }

    public static function deleteFile(int $fileId): void
    {
        if ($fileId <= 0) {
            return;
        }

        $file = File::findOne($fileId);
        if ($file === null) {
            return;
        }

        try {
            $file->delete();
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
        }
    }

    public static function deleteTextFiles(VitrineText $text): void
    {
        $files = File::find()
            ->where(['object_model' => VitrineText::class, 'object_id' => (int)$text->id])
            ->all();
        foreach ($files as $file) {
            try {
                $file->delete();
            } catch (\Throwable $e) {
                Yii::error($e, 'vitrine');
            }
        }
    }

    /**
     * @return array<int, string>
     */
    public static function availableCoverExtensions(): array
    {
        return ['png', 'jpg', 'jpeg', 'webp', 'gif'];
    }

    private static function rewriteFileGuids(string $body): string
    {
        if (strpos($body, 'file-guid:') === false) {
            return $body;
        }

        preg_match_all('/file-guid:([A-Za-z0-9-]+)/', $body, $matches);
        $guids = array_values(array_unique($matches[1] ?? []));
        if (empty($guids)) {
            return $body;
        }

        $files = File::find()
            ->select(['id', 'guid'])
            ->where(['guid' => $guids])
            ->asArray()
            ->all();

        $map = [];
        foreach ($files as $file) {
            $map[(string)$file['guid']] = (int)$file['id'];
        }

        return (string)preg_replace_callback('/file-guid:([A-Za-z0-9-]+)/', static function (array $match) use ($map): string {
            $guid = (string)($match[1] ?? '');
            if ($guid === '' || !isset($map[$guid])) {
                return (string)$match[0];
            }

            return Url::to(['/vitrine/media/text-file', 'id' => $map[$guid]]);
        }, $body);
    }

    private static function firstModelError($model): string
    {
        foreach ($model->getFirstErrors() as $error) {
            return (string)$error;
        }

        return '';
    }
}
