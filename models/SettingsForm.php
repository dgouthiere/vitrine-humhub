<?php

namespace humhub\modules\vitrine\models;

use humhub\modules\space\models\Space;
use humhub\modules\vitrine\Module;
use Yii;
use yii\base\Model;

class SettingsForm extends Model
{
    public $siteTitle;
    public $siteSubtitle;
    public $maxSeriesPerMember;
    public $maxPhotosPerSeries;
    public $memberHomeTarget;
    public $memberHomeSpaceGuid;
    public $memberHomeCustomUrl;
    public $presentationOrder = [];
    public $presentationDescriptions = [];

    public function init()
    {
        parent::init();

        $module = Yii::$app->getModule('vitrine');

        if ($module instanceof Module) {
            $this->siteTitle = $module->getSiteTitle();
            $this->siteSubtitle = $module->getSiteSubtitle();
            $this->maxSeriesPerMember = $module->getMaxSeriesPerMember();
            $this->maxPhotosPerSeries = $module->getMaxPhotosPerSeries();
            $this->memberHomeTarget = $module->getMemberHomeTarget();
            $this->memberHomeSpaceGuid = $module->getMemberHomeSpaceGuid();
            $this->memberHomeCustomUrl = $module->getMemberHomeCustomUrl();
            $this->presentationOrder = $module->getPresentationOrder();
            $this->presentationDescriptions = $module->getPresentationDescriptions();
        }
    }

    public function rules()
    {
        return [
            [['siteTitle'], 'required'],
            [['siteTitle', 'siteSubtitle'], 'trim'],
            [['siteTitle', 'siteSubtitle'], 'string', 'max' => 120],
            [['maxSeriesPerMember'], 'required'],
            [['maxSeriesPerMember'], 'integer', 'min' => 1, 'max' => 20],
            [['maxPhotosPerSeries'], 'required'],
            [['maxPhotosPerSeries'], 'integer', 'min' => 1, 'max' => 50],
            [['memberHomeTarget'], 'in', 'range' => array_keys(Module::memberHomeTargetOptions())],
            [['memberHomeSpaceGuid'], 'trim'],
            [['memberHomeSpaceGuid'], 'string', 'max' => 45],
            [['memberHomeCustomUrl'], 'trim'],
            [['memberHomeCustomUrl'], 'string', 'max' => 500],
            [['presentationOrder', 'presentationDescriptions'], 'safe'],
            [['memberHomeSpaceGuid'], 'validateMemberHomeSpace', 'skipOnEmpty' => false],
            [['memberHomeCustomUrl'], 'validateMemberHomeCustomUrl', 'skipOnEmpty' => false],
        ];
    }

    public function attributeLabels()
    {
        return [
            'siteTitle' => 'Titre du site',
            'siteSubtitle' => 'Sous-titre du site',
            'maxSeriesPerMember' => 'Nombre maximum de séries par membre',
            'maxPhotosPerSeries' => 'Nombre maximum de photos par série',
            'memberHomeTarget' => 'Accueil des membres connectés',
            'memberHomeSpaceGuid' => 'Espace',
            'memberHomeCustomUrl' => 'URL interne',
        ];
    }

    public function validateMemberHomeSpace($attribute)
    {
        if ($this->memberHomeTarget !== Module::MEMBER_HOME_SPACE) {
            return;
        }

        $guid = trim((string)$this->memberHomeSpaceGuid);
        if ($guid === '' || !Space::find()->where(['guid' => $guid, 'status' => Space::STATUS_ENABLED])->exists()) {
            $this->addError($attribute, 'Choisissez un espace valide.');
        }
    }

    public function validateMemberHomeCustomUrl($attribute)
    {
        if ($this->memberHomeTarget !== Module::MEMBER_HOME_URL) {
            return;
        }

        if (!Module::isValidInternalPath((string)$this->memberHomeCustomUrl)) {
            $this->addError($attribute, 'Saisissez un chemin interne commençant par / (par exemple /s/galerie-test/gallery_plus/gallery).');
        }
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $module = Yii::$app->getModule('vitrine');

        if (!$module instanceof Module) {
            return false;
        }

        $module->settings->set('siteTitle', trim((string)$this->siteTitle));
        $module->settings->set('siteSubtitle', trim((string)$this->siteSubtitle));
        $module->settings->set('maxSeriesPerMember', (int)$this->maxSeriesPerMember);
        $module->settings->set('maxPhotosPerSeries', (int)$this->maxPhotosPerSeries);
        $module->settings->set('memberHomeTarget', (string)$this->memberHomeTarget);
        $module->settings->set('memberHomeSpaceGuid', trim((string)$this->memberHomeSpaceGuid));
        $module->settings->set('memberHomeCustomUrl', trim((string)$this->memberHomeCustomUrl));
        $module->savePresentationCatalog(
            (array)$this->presentationOrder,
            (array)$this->presentationDescriptions,
        );

        return true;
    }
}
