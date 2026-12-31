<?php

namespace humhub\modules\vitrine\controllers;

use humhub\components\Controller;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\file\models\File;
use humhub\modules\vitrine\components\TextService;
use humhub\modules\vitrine\models\VitrineText;
use Yii;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

/**
 * Editorial text library of the Circle: /vitrine/text
 */
class TextController extends Controller
{
    public $subLayout = '@humhub/modules/admin/views/layouts/main';

    protected function getAccessRules()
    {
        return [
            ['permission' => ManageSettings::class],
        ];
    }

    public function actionIndex()
    {
        $texts = VitrineText::find()
            ->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();
        $usage = [];
        foreach ($texts as $text) {
            $usage[(int)$text->id] = TextService::usagePages((int)$text->id);
        }

        return $this->render('index', [
            'texts' => $texts,
            'usage' => $usage,
        ]);
    }

    public function actionEdit($id = null)
    {
        $isNew = $id === null;
        $model = $isNew ? new VitrineText() : $this->findText((int)$id);
        $oldCoverId = $isNew ? 0 : (int)$model->cover_file_id;
        $errors = [];

        if (Yii::$app->request->isPost) {
            $model->load(Yii::$app->request->post());
            $upload = UploadedFile::getInstanceByName('cover');
            $removeCover = (int)Yii::$app->request->post('remove_cover', 0) === 1;

            if ($upload !== null) {
                $uploadError = TextService::validateCoverUpload($upload);
                if ($uploadError !== null) {
                    $errors[] = $uploadError;
                }
            }

            if (!$model->validate()) {
                $errors = array_merge($errors, array_values($model->getFirstErrors()));
            }

            if (empty($errors)) {
                $model->save(false);
                $currentCoverId = (int)$model->cover_file_id;

                if ($upload !== null) {
                    $storeError = null;
                    $coverFile = TextService::storeCoverUpload($model, $upload, $storeError);
                    if ($coverFile === null) {
                        $errors[] = $storeError ?: 'Impossible d’enregistrer l’image de couverture.';
                    } else {
                        $currentCoverId = (int)$coverFile->id;
                        $model->cover_file_id = $currentCoverId;
                        $model->save(false);
                    }
                } elseif ($removeCover && $currentCoverId > 0) {
                    $model->cover_file_id = null;
                    $model->save(false);
                    $currentCoverId = 0;
                }

                if (empty($errors)) {
                    if ($oldCoverId > 0 && $oldCoverId !== $currentCoverId) {
                        TextService::deleteFile($oldCoverId);
                    }
                    $this->view->saved();

                    return $this->redirect(Url::to(['/vitrine/text/edit', 'id' => $model->id]));
                }
            }
        }

        $coverFile = $oldCoverId > 0 ? File::findOne($oldCoverId) : null;

        return $this->render('edit', [
            'model' => $model,
            'isNew' => $isNew,
            'errors' => $errors,
            'coverFile' => $coverFile,
        ]);
    }

    public function actionView($id)
    {
        $model = $this->findText((int)$id);

        return $this->render('view', [
            'model' => $model,
            'bodyHtml' => TextService::renderHtml((string)$model->body),
            'usage' => TextService::usagePages((int)$model->id),
        ]);
    }

    public function actionDelete($id)
    {
        $this->forcePostRequest();
        $model = $this->findText((int)$id);
        $usage = TextService::usagePages((int)$model->id);

        if (!empty($usage)) {
            $titles = array_map(static fn($page) => $page->title, $usage);
            $this->view->error('Ce texte est utilisé par : ' . implode(', ', $titles) . '. Retirez-le des pages avant de le supprimer.');
        } else {
            TextService::deleteTextFiles($model);
            $model->delete();
            $this->view->success('Texte supprimé.');
        }

        return $this->redirect(Url::to(['/vitrine/text/index']));
    }

    private function findText(int $id): VitrineText
    {
        $model = VitrineText::findOne($id);
        if ($model === null) {
            throw new NotFoundHttpException('Texte introuvable.');
        }

        return $model;
    }
}
