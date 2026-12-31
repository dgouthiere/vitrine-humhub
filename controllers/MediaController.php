<?php

namespace humhub\modules\vitrine\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\file\models\File;
use humhub\modules\gallery_plus\components\ImageVariant;
use humhub\modules\gallery_plus\models\GalleryImage;
use humhub\modules\vitrine\components\BlogService;
use humhub\modules\vitrine\components\CalendarEventService;
use humhub\modules\vitrine\components\GalleryPhotoService;
use humhub\modules\vitrine\components\MemberService;
use humhub\modules\vitrine\components\VitrineAccess;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\VitrineText;
use humhub\modules\vitrine\Module;
use Yii;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Public media gateway with a strict whitelist for the showcase.
 */
class MediaController extends Controller
{
    public $access = ControllerAccess::class;

    public function actionIndex($id = null, $w = null)
    {
        $imageId = (int)$id;

        if ($imageId <= 0) {
            throw new NotFoundHttpException('Image introuvable.');
        }

        $allowed = GalleryPhotoService::isPubliclyAllowed($imageId) || VitrineAccess::canManage();

        if (!$allowed && !Yii::$app->user->isGuest) {
            $image = GalleryImage::findOne($imageId);
            $allowed = $image !== null && (int)$image->created_by === (int)Yii::$app->user->id;
        }

        if (!$allowed) {
            throw new HttpException(404, 'Image introuvable.');
        }

        $image = GalleryImage::findOne($imageId);

        if ($image === null || $image->file === null) {
            throw new HttpException(404, 'Image introuvable.');
        }

        return $this->serveFile($image->file, $w, true);
    }

    public function actionEventFile($id = null, $w = null)
    {
        $fileId = (int)$id;

        if ($fileId <= 0) {
            throw new NotFoundHttpException('Illustration introuvable.');
        }

        $allowed = CalendarEventService::isEventFilePubliclyAllowed($fileId) || VitrineAccess::canManage();

        if (!$allowed) {
            throw new HttpException(404, 'Illustration introuvable.');
        }

        $file = File::findOne($fileId);

        if ($file === null || !str_starts_with(strtolower((string)$file->mime_type), 'image/')) {
            throw new HttpException(404, 'Illustration introuvable.');
        }

        return $this->serveFile($file, $w, true);
    }

    public function actionPostFile($id = null, $w = null)
    {
        $fileId = (int)$id;

        if ($fileId <= 0) {
            throw new NotFoundHttpException('Image introuvable.');
        }

        $allowed = BlogService::isPostFilePubliclyAllowed($fileId) || VitrineAccess::canManage();

        if (!$allowed) {
            throw new HttpException(404, 'Image introuvable.');
        }

        $file = File::findOne($fileId);

        if ($file === null || !str_starts_with(strtolower((string)$file->mime_type), 'image/')) {
            throw new HttpException(404, 'Image introuvable.');
        }

        return $this->serveFile($file, $w, true);
    }

    public function actionEventDocument($id = null)
    {
        $fileId = (int)$id;

        if ($fileId <= 0) {
            throw new NotFoundHttpException('Document introuvable.');
        }

        $allowed = CalendarEventService::isEventFilePubliclyAllowed($fileId) || VitrineAccess::canManage();

        if (!$allowed) {
            throw new HttpException(404, 'Document introuvable.');
        }

        $file = File::findOne($fileId);

        if ($file === null) {
            throw new HttpException(404, 'Document introuvable.');
        }

        return $this->serveFile($file, null, true, (string)($file->file_name ?: 'document'));
    }

    public function actionPortrait($id = null, $w = null)
    {
        $fileId = (int)$id;

        if ($fileId <= 0) {
            throw new NotFoundHttpException('Portrait introuvable.');
        }

        $allowed = MemberService::isPortraitPublished($fileId) || VitrineAccess::canManage();

        if (!$allowed && !Yii::$app->user->isGuest) {
            $allowed = MemberProfile::find()
                ->where(['portrait_file_id' => $fileId, 'user_id' => (int)Yii::$app->user->id])
                ->exists();
        }

        if (!$allowed) {
            throw new HttpException(404, 'Portrait introuvable.');
        }

        $file = File::findOne($fileId);

        if ($file === null) {
            throw new HttpException(404, 'Portrait introuvable.');
        }

        return $this->serveFile($file, $w, false);
    }

    public function actionBrandLogo()
    {
        $module = Yii::$app->getModule('vitrine');
        $file = $module instanceof Module ? $module->getBrandLogoFile() : null;

        if ($file === null) {
            throw new NotFoundHttpException('Logo introuvable.');
        }

        return $this->serveFile($file, null, true);
    }

    public function actionTextFile($id = null, $w = null)
    {
        $file = File::findOne((int)$id);
        if ($file === null || !self::isTextFilePublic($file)) {
            throw new NotFoundHttpException('Fichier introuvable.');
        }

        $width = $w !== null && str_starts_with(strtolower((string)$file->mime_type), 'image/')
            ? $w
            : null;

        return $this->serveFile($file, $width, true);
    }

    private static function isTextFilePublic(File $file): bool
    {
        if ($file->object_model === VitrineText::class
            && VitrineText::findOne((int)$file->object_id) !== null) {
            return true;
        }

        return VitrineText::find()
            ->where(['cover_file_id' => (int)$file->id])
            ->exists();
    }

    private function serveFile(File $file, $w, bool $public, ?string $downloadName = null)
    {
        if (Yii::$app->session->isActive) {
            Yii::$app->session->close();
        }

        $width = $w !== null
            ? min(ImageVariant::MAX_WIDTH, max(ImageVariant::MIN_WIDTH, (int)$w))
            : null;
        $maxAge = $public ? 86400 : 3600;
        $etag = sprintf(
            '"%s-%s-%s"',
            $file->id,
            $width ?? 'full',
            substr((string)$file->hash_sha1, 0, 12),
        );

        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('ETag', $etag);
        $response->headers->set('Cache-Control', ($public ? 'public' : 'private') . ', max-age=' . $maxAge);
        $response->headers->set('Expires', gmdate('D, d M Y H:i:s', time() + $maxAge) . ' GMT');

        if ($downloadName !== null) {
            $safeName = preg_replace('/[^\pL\pN._ -]+/u', '_', $downloadName);
            $safeName = trim((string)$safeName, " .\t\n\r\0\x0B");
            if ($safeName === '') {
                $safeName = 'document';
            }
            $fallback = preg_replace('/[^\x20-\x7E]/', '_', $safeName);
            $fallback = str_replace(['"', '\\'], '_', (string)$fallback);
            $response->headers->set(
                'Content-Disposition',
                'attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($safeName)
            );
        }

        if (Yii::$app->request->headers->get('If-None-Match') === $etag) {
            $response->setStatusCode(304);
            $response->headers->remove('Content-Type');
            $response->headers->remove('Content-Length');

            return '';
        }

        try {
            [$content, $mimeType] = $width !== null
                ? ImageVariant::get($file, $width, 'images')
                : [$file->getStore()->getContent(), $file->mime_type ?: 'application/octet-stream'];
        } catch (\Throwable $e) {
            Yii::error($e, 'vitrine');
            throw new HttpException(404, 'Image introuvable.');
        }

        $response->headers->set('Content-Type', $mimeType);
        $response->headers->set('Content-Length', (string)strlen($content));

        if (!headers_sent()) {
            header_remove('Pragma');
        }

        return $content;
    }
}
