<?php

namespace humhub\modules\vitrine\controllers;

use humhub\components\Controller;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\space\models\Space;
use humhub\modules\vitrine\models\SettingsForm;
use Yii;
use yii\helpers\Url;
use yii\web\UploadedFile;

class ConfigController extends Controller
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
        $model = new SettingsForm();

        if (Yii::$app->request->isPost) {
            $model->load(Yii::$app->request->post());
            $model->brandLogo = UploadedFile::getInstance($model, 'brandLogo');
            if ($model->save()) {
                $this->view->saved();
                $tab = (string)Yii::$app->request->post('tab', 'identite');
                if (!in_array($tab, ['identite', 'accueil', 'limites', 'presentations'], true)) {
                    $tab = 'identite';
                }

                return $this->redirect(Url::to(['/vitrine/config', 'tab' => $tab]));
            }
        }

        $spaces = Space::find()
            ->where(['status' => Space::STATUS_ENABLED])
            ->orderBy(['name' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        return $this->render('index', [
            'model' => $model,
            'spaces' => $spaces,
        ]);
    }
}
