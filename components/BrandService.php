<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\file\models\File;
use humhub\modules\file\models\FileUpload;
use humhub\modules\vitrine\Module;
use Yii;
use yii\web\UploadedFile;

/**
 * Public site identity: brand logo (upload, position) and title font choices.
 */
class BrandService
{
    public const POSITION_NONE = 'none';
    public const POSITION_BEFORE = 'before';
    public const POSITION_AFTER = 'after';

    public const FONT_DEFAULT = 'palatino';
    public const MAX_LOGO_SIZE = 2097152; // 2 MiB
    public const MAX_LOGO_DIMENSION = 4000;

    /**
     * @return array<string, string>
     */
    public static function logoPositions(): array
    {
        return [
            self::POSITION_NONE => 'Sans logo',
            self::POSITION_BEFORE => 'Logo avant le nom',
            self::POSITION_AFTER => 'Logo après le nom',
        ];
    }

    /**
     * @return array<string, array{label: string, stack: string}>
     */
    public static function fontOptions(): array
    {
        return [
            'palatino' => [
                'label' => 'Palatino Linotype (système)',
                'stack' => '"Palatino Linotype", "Book Antiqua", Palatino, Georgia, serif',
            ],
            'georgia' => [
                'label' => 'Georgia (système)',
                'stack' => 'Georgia, "Times New Roman", serif',
            ],
            'cormorant-light' => [
                'label' => 'Cormorant Garamond Light (300)',
                'stack' => '"VtCormorantGaramondLight", "Palatino Linotype", Georgia, serif',
            ],
            'cormorant-regular' => [
                'label' => 'Cormorant Garamond Regular (400)',
                'stack' => '"VtCormorantGaramondRegular", "Palatino Linotype", Georgia, serif',
            ],
            'playfair' => [
                'label' => 'Playfair Display (400)',
                'stack' => '"VtPlayfairDisplay", Georgia, serif',
            ],
            'libre-baskerville' => [
                'label' => 'Libre Baskerville (400)',
                'stack' => '"VtLibreBaskerville", Georgia, serif',
            ],
            'montserrat-light' => [
                'label' => 'Montserrat Light (300)',
                'stack' => '"VtMontserratLight", "Segoe UI", Arial, sans-serif',
            ],
            'jakarta-light' => [
                'label' => 'Plus Jakarta Sans Light (300)',
                'stack' => '"VtPlusJakartaSansLight", "Segoe UI", Arial, sans-serif',
            ],
            'jakarta-regular' => [
                'label' => 'Plus Jakarta Sans Regular (400)',
                'stack' => '"VtPlusJakartaSansRegular", "Segoe UI", Arial, sans-serif',
            ],
        ];
    }

    public static function isValidPosition(string $position): bool
    {
        return array_key_exists($position, self::logoPositions());
    }

    public static function isValidFont(string $font): bool
    {
        return array_key_exists($font, self::fontOptions());
    }

    public static function fontStack(string $font): string
    {
        $options = self::fontOptions();

        return (string)($options[$font]['stack'] ?? $options[self::FONT_DEFAULT]['stack']);
    }

    public static function fontLabel(string $font): string
    {
        $options = self::fontOptions();

        return (string)($options[$font]['label'] ?? $options[self::FONT_DEFAULT]['label']);
    }

    public static function validateLogoUpload(UploadedFile $upload): ?string
    {
        if ($upload->error !== UPLOAD_ERR_OK) {
            return 'Le téléversement du logo a échoué.';
        }

        $extension = strtolower((string)$upload->getExtension());
        if (!in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            return 'Formats acceptés pour le logo : PNG, JPG ou WebP.';
        }

        if ((int)$upload->size > self::MAX_LOGO_SIZE) {
            return 'Le logo ne doit pas dépasser 2 Mo.';
        }

        $info = $upload->tempName !== '' && is_file($upload->tempName)
            ? @getimagesize($upload->tempName)
            : false;

        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return 'Le fichier du logo est illisible ou corrompu.';
        }

        if ((int)$info[0] > self::MAX_LOGO_DIMENSION || (int)$info[1] > self::MAX_LOGO_DIMENSION) {
            return 'Le logo ne doit pas dépasser ' . self::MAX_LOGO_DIMENSION . ' px de côté.';
        }

        if (!in_array((int)$info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)) {
            return 'Formats acceptés pour le logo : PNG, JPG ou WebP.';
        }

        return null;
    }

    public static function storeLogoUpload(UploadedFile $upload, ?string &$error): ?FileUpload
    {
        $file = new FileUpload();
        $file->setUploadedFile($upload);
        $file->object_model = Module::class;
        $file->object_id = 0;

        try {
            if (!$file->save()) {
                $error = self::firstModelError($file) ?: 'Impossible d’enregistrer le logo.';

                return null;
            }

            if (!$file->getStore()->has()) {
                $file->setStoredFile($upload);
            }

            return $file;
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
            $error = 'Impossible d’enregistrer le logo.';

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

    private static function firstModelError($model): string
    {
        foreach ($model->getFirstErrors() as $error) {
            return (string)$error;
        }

        return '';
    }
}
