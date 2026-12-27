<?php

namespace humhub\modules\vitrine\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\vitrine\components\GalleryPhotoService;
use humhub\modules\vitrine\components\GalleryPresentation;
use humhub\modules\vitrine\components\MemberService;
use humhub\modules\vitrine\models\MediaUsage;
use humhub\modules\vitrine\models\MemberProfile;
use humhub\modules\vitrine\models\MemberSeries;
use Yii;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

/**
 * Member area: /vitrine/member
 */
class MemberController extends Controller
{
    public $access = ControllerAccess::class;

    protected function getAccessRules()
    {
        return [
            ['login'],
        ];
    }

    public function actionIndex()
    {
        $profile = $this->currentProfile();

        $seriesData = [];
        foreach ($profile->getSeries()->with('photos')->all() as $series) {
            $imageIds = [];
            foreach ($series->photos as $photo) {
                $imageIds[] = (int)$photo->image_id;
            }

            $seriesData[] = [
                'model' => $series,
                'images' => GalleryPhotoService::imagesByIds(
                    $imageIds,
                    true,
                    MediaUsage::TARGET_MEMBER_PAGE,
                    (int)$profile->id,
                    false,
                ),
            ];
        }

        $history = [];
        foreach ($profile->getPresentations()->all() as $presentation) {
            $history[] = [
                'presentation' => $presentation,
                'block' => MemberService::presentationToBlock($presentation, true),
            ];
        }

        $this->view->title = 'Ma page membre — Vitrine';

        return $this->render('index', [
            'profile' => $profile,
            'seriesData' => $seriesData,
            'history' => $history,
            'maxSeries' => MemberService::maxSeries(),
            'maxPhotos' => MemberService::maxPhotosPerSeries(),
            'validationErrors' => MemberService::validateProfileForSubmission($profile),
        ]);
    }

    public function actionSaveProfile()
    {
        $this->forcePostRequest();
        $profile = $this->currentProfile();

        $errors = MemberService::updateProfile($profile, [
            'first_name' => (string)Yii::$app->request->post('first_name', ''),
            'last_name' => (string)Yii::$app->request->post('last_name', ''),
            'bio' => (string)Yii::$app->request->post('bio', ''),
            'website' => (string)Yii::$app->request->post('website', ''),
            'contact_email' => (string)Yii::$app->request->post('contact_email', ''),
            'facebook' => (string)Yii::$app->request->post('facebook', ''),
            'linkedin' => (string)Yii::$app->request->post('linkedin', ''),
            'instagram' => (string)Yii::$app->request->post('instagram', ''),
            'behance' => (string)Yii::$app->request->post('behance', ''),
            'flickr' => (string)Yii::$app->request->post('flickr', ''),
            'portrait' => UploadedFile::getInstanceByName('portrait'),
            'remove_portrait' => (int)Yii::$app->request->post('remove_portrait', 0) === 1,
        ]);

        if (!empty($errors)) {
            $this->view->error($errors[0]);
        } else {
            $this->view->success('Profil enregistré.');
        }

        return $this->redirect(Url::to(['/vitrine/member/index']));
    }

    public function actionAppearance()
    {
        $profile = $this->currentProfile();
        $errors = [];

        if (Yii::$app->request->isPost) {
            $errors = MemberService::updateAppearance($profile, [
                'background_color' => (string)Yii::$app->request->post('background_color', ''),
                'veil_enabled' => (int)Yii::$app->request->post('veil_enabled', 0) === 1,
                'vellum_duration_ms' => (string)Yii::$app->request->post('vellum_duration_ms', MemberService::DEFAULT_VELLUM_DURATION_MS),
            ]);

            if (empty($errors)) {
                $this->view->success('Apparence enregistrée.');

                return $this->redirect(Url::to(['/vitrine/member/appearance']));
            }
        }

        $this->view->title = 'Apparence de ma page membre — Vitrine';

        return $this->render('appearance', [
            'profile' => $profile,
            'errors' => $errors,
            'cancelUrl' => Url::to(['/vitrine/member/index']),
            'actionUrl' => Url::to(['/vitrine/member/appearance']),
        ]);
    }

    public function actionSeries($id = null)
    {
        $profile = $this->currentProfile();

        $isNew = $id === null;
        $series = null;

        if ($isNew) {
            if ($profile->getSeries()->count() >= MemberService::maxSeries()) {
                $this->view->error('Vous avez atteint le nombre maximum de séries.');

                return $this->redirect(Url::to(['/vitrine/member/index']));
            }

            $series = new MemberSeries([
                'profile_id' => (int)$profile->id,
                'display_mode' => 'row',
                'text_side' => GalleryPresentation::DEFAULT_TEXT_SIDE,
                'text_width' => GalleryPresentation::DEFAULT_TEXT_WIDTH,
                'presentation_options' => GalleryPresentation::encodePresentationOptions([]),
            ]);
            $selectedIds = [];
        } else {
            $series = $this->findOwnSeries((int)$id, $profile);
            $selectedIds = array_map('intval', $series->getPhotos()->select('image_id')->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->column());
        }

        $errors = [];

        if (Yii::$app->request->isPost) {
            $postedTitle = trim((string)Yii::$app->request->post('title', ''));
            $postedIds = GalleryPhotoService::sanitizeIds((array)Yii::$app->request->post('image_ids', []));
            $postedDisplay = (string)Yii::$app->request->post('display_mode', 'row');
            $postedIntro = trim((string)Yii::$app->request->post('intro', ''));
            $postedCover = (int)Yii::$app->request->post('cover_image_id', 0);
            $postedTextSide = (string)Yii::$app->request->post('text_side', GalleryPresentation::DEFAULT_TEXT_SIDE);
            $postedTextWidth = (int)Yii::$app->request->post('text_width', GalleryPresentation::DEFAULT_TEXT_WIDTH);
            $postedPresentationOptions = (array)Yii::$app->request->post('presentation_options', []);

            $errors = MemberService::saveSeries(
                $profile,
                $isNew ? null : $series,
                $postedTitle,
                $postedIds,
                $postedDisplay,
                $postedIntro,
                $postedCover > 0 ? $postedCover : null,
                $postedTextSide,
                $postedTextWidth,
                $postedPresentationOptions,
            );

            if (empty($errors)) {
                $this->view->success('Série enregistrée.');

                return $this->redirect(Url::to(['/vitrine/member/index']));
            }

            $series->title = $postedTitle;
            $series->display_mode = $postedDisplay;
            $series->intro = $postedIntro === '' ? null : $postedIntro;
            $series->text_side = GalleryPresentation::normalizeTextSide($postedTextSide);
            $series->text_width = GalleryPresentation::normalizeTextWidth($postedTextWidth);
            $series->presentation_options = GalleryPresentation::encodePresentationOptions($postedPresentationOptions);
            $series->cover_image_id = ($postedCover > 0 && in_array($postedCover, $postedIds, true)) ? $postedCover : null;
            $selectedIds = $postedIds;
        }

        $this->view->title = $isNew ? 'Nouvelle série — Ma page membre' : 'Modifier la série — Ma page membre';

        return $this->render('series', [
            'profile' => $profile,
            'series' => $series,
            'isNew' => $isNew,
            'composerImages' => MemberService::composerImagesForProfile($profile, $isNew ? 0 : (int)$series->id),
            'selectedIds' => $selectedIds,
            'maxPhotos' => MemberService::maxPhotosPerSeries(),
            'errors' => $errors,
        ]);
    }

    public function actionDeleteSeries($id)
    {
        $this->forcePostRequest();
        $profile = $this->currentProfile();
        $series = $this->findOwnSeries((int)$id, $profile);

        if (MemberService::deleteSeries($profile, $series)) {
            $this->view->success('Série supprimée.');
        } else {
            $this->view->error('Impossible de supprimer la série.');
        }

        return $this->redirect(Url::to(['/vitrine/member/index']));
    }

    public function actionSubmit()
    {
        $this->forcePostRequest();
        $profile = $this->currentProfile();
        $errors = MemberService::validateProfileForSubmission($profile);

        if (!empty($errors)) {
            $this->view->error($errors[0]);

            return $this->redirect(Url::to(['/vitrine/member/index']));
        }

        $profile->status = MemberProfile::STATUS_SUBMITTED;
        $profile->submitted_at = date('Y-m-d H:i:s');
        $profile->rejection_reason = null;
        $profile->save(false);
        $this->view->success('Votre page membre a été soumise à validation.');

        return $this->redirect(Url::to(['/vitrine/member/index']));
    }

    private function currentProfile(): MemberProfile
    {
        return MemberProfile::findOrCreateForUser((int)Yii::$app->user->id);
    }

    private function findOwnSeries(int $id, MemberProfile $profile): MemberSeries
    {
        $series = MemberSeries::findOne($id);

        if ($series === null || (int)$series->profile_id !== (int)$profile->id) {
            throw new NotFoundHttpException('Série introuvable.');
        }

        return $series;
    }
}
