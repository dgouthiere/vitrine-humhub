<?php

namespace humhub\modules\vitrine\models;

use humhub\modules\space\models\Space;
use humhub\modules\vitrine\components\BrandService;
use humhub\modules\vitrine\Module;
use Yii;
use yii\base\Model;
use yii\web\UploadedFile;

class SettingsForm extends Model
{
    public $siteTitle;
    public $siteSubtitle;
    public $brandLogo;
    public $removeBrandLogo = 0;
    public $brandLogoPosition = BrandService::POSITION_NONE;
    public $brandFont = BrandService::FONT_DEFAULT;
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
            $this->brandLogoPosition = $module->getBrandLogoPosition();
            $this->brandFont = $module->getBrandFont();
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
            [['brandLogoPosition'], 'in', 'range' => array_keys(BrandService::logoPositions())],
            [['brandFont'], 'in', 'range' => array_keys(BrandService::fontOptions())],
            [['removeBrandLogo'], 'boolean'],
            [['brandLogoPosition'], 'validateBrandLogoPosition', 'skipOnEmpty' => false],
            [['brandLogo'], 'validateBrandLogoUpload', 'skipOnEmpty' => false],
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
            'brandLogo' => 'Logo du club',
            'brandLogoPosition' => 'Position du logo',
            'brandFont' => 'Police des titres',
            'maxSeriesPerMember' => 'Nombre maximum de séries par membre',
            'maxPhotosPerSeries' => 'Nombre maximum de photos par série',
            'memberHomeTarget' => 'Accueil des membres connectés',
            'memberHomeSpaceGuid' => 'Espace',
            'memberHomeCustomUrl' => 'URL interne',
        ];
    }

    public function beforeValidate()
    {
        if (!$this->brandLogo instanceof UploadedFile && !empty($this->removeBrandLogo)) {
            $this->brandLogoPosition = BrandService::POSITION_NONE;
        }

        if ($this->brandFont === null || trim((string)$this->brandFont) === '') {
            $this->brandFont = BrandService::FONT_DEFAULT;
        }

        return parent::beforeValidate();
    }

    public function validateBrandLogoPosition($attribute)
    {
        if ($this->brandLogoPosition === BrandService::POSITION_NONE) {
            return;
        }

        $module = Yii::$app->getModule('vitrine');
        $hasExistingLogo = $module instanceof Module
            && $module->getBrandLogoFile() !== null
            && empty($this->removeBrandLogo);

        if (!$hasExistingLogo && !$this->brandLogo instanceof UploadedFile) {
            $this->addError($attribute, 'Téléversez un logo pour l’afficher avant ou après le nom.');
        }
    }

    public function validateBrandLogoUpload($attribute)
    {
        if (!$this->brandLogo instanceof UploadedFile) {
            return;
        }

        $error = BrandService::validateLogoUpload($this->brandLogo);
        if ($error !== null) {
            $this->addError($attribute, $error);
        }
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

        $oldLogoId = $module->getBrandLogoFileId();
        $newLogoId = $oldLogoId;
        $newLogoFile = null;

        if ($this->brandLogo instanceof UploadedFile) {
            $uploadError = null;
            $newLogoFile = BrandService::storeLogoUpload($this->brandLogo, $uploadError);
            if ($newLogoFile === null) {
                $this->addError('brandLogo', $uploadError ?: 'Impossible d’enregistrer le logo.');

                return false;
            }
            $newLogoId = (int)$newLogoFile->id;
        } elseif (!empty($this->removeBrandLogo)) {
            $newLogoId = 0;
        }

        $logoPosition = $newLogoId > 0
            ? (string)$this->brandLogoPosition
            : BrandService::POSITION_NONE;
        if (!BrandService::isValidPosition($logoPosition)) {
            $logoPosition = BrandService::POSITION_NONE;
        }

        $brandFont = BrandService::isValidFont((string)$this->brandFont)
            ? (string)$this->brandFont
            : BrandService::FONT_DEFAULT;

        try {
            $module->settings->set('siteTitle', trim((string)$this->siteTitle));
            $module->settings->set('siteSubtitle', trim((string)$this->siteSubtitle));
            $module->settings->set('brandLogoFileId', $newLogoId);
            $module->settings->set('brandLogoPosition', $logoPosition);
            $module->settings->set('brandFont', $brandFont);
            $module->settings->set('maxSeriesPerMember', (int)$this->maxSeriesPerMember);
            $module->settings->set('maxPhotosPerSeries', (int)$this->maxPhotosPerSeries);
            $module->settings->set('memberHomeTarget', (string)$this->memberHomeTarget);
            $module->settings->set('memberHomeSpaceGuid', trim((string)$this->memberHomeSpaceGuid));
            $module->settings->set('memberHomeCustomUrl', trim((string)$this->memberHomeCustomUrl));
            $module->savePresentationCatalog(
                (array)$this->presentationOrder,
                (array)$this->presentationDescriptions,
            );
        } catch (\Throwable $e) {
            if ($newLogoFile !== null) {
                BrandService::deleteFile((int)$newLogoFile->id);
            }
            throw $e;
        }

        if ($oldLogoId > 0 && $oldLogoId !== $newLogoId) {
            BrandService::deleteFile($oldLogoId);
        }

        return true;
    }
}
