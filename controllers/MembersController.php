<?php

namespace humhub\modules\vitrine\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\vitrine\components\GalleryPhotoService;
use humhub\modules\vitrine\components\MemberService;
use Yii;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;

/**
 * Public members index and dedicated member pages: /vitrine/membres
 */
class MembersController extends Controller
{
    public $access = ControllerAccess::class;

    public $layout = '@vitrine/views/layouts/public';

    public function actionIndex()
    {
        $this->view->title = 'Nos membres';
        $this->view->params['vitrineCurrentSlug'] = 'nos-membres';
        $this->view->params['vitrineMetaDescription'] = 'Découvrez les photographes publiés sur la vitrine et leurs séries photographiques.';

        return $this->render('index', [
            'members' => MemberService::publishedMemberCards(true),
            'memberNames' => MemberService::publishedMemberNames(),
        ]);
    }

    public function actionRandom()
    {
        $items = array_values(array_filter(
            MemberService::publishedProfilePresentations(),
            static function (array $item): bool {
                return trim((string)$item['profile']->slug) !== '';
            },
        ));

        if (empty($items)) {
            return $this->redirect(Url::to(['/vitrine/members/index']));
        }

        $item = $items[array_rand($items)];

        return $this->redirect(Url::to([
            '/vitrine/members/view',
            'slug' => (string)$item['profile']->slug,
        ]));
    }

    public function actionView($slug)
    {
        $slug = strtolower(trim((string)$slug));
        $items = MemberService::publishedProfilePresentations();
        $currentIndex = null;

        foreach ($items as $index => $item) {
            if (strtolower(trim((string)$item['profile']->slug)) === $slug) {
                $currentIndex = $index;
                break;
            }
        }

        if ($currentIndex === null) {
            throw new NotFoundHttpException('Membre introuvable.');
        }

        $currentItem = $items[$currentIndex];
        $member = MemberService::presentationToBlock($currentItem['presentation'], true);
        $prev = $currentIndex > 0 ? $this->navItem($items[$currentIndex - 1]) : null;
        $next = $currentIndex < count($items) - 1 ? $this->navItem($items[$currentIndex + 1]) : null;
        $displayName = trim((string)($member['display_name'] ?? ''));
        $bioExcerpt = MemberService::excerpt((string)($member['bio'] ?? ''), 160);

        $this->view->title = $displayName !== '' ? $displayName : 'Membre';
        $this->view->params['vitrineCurrentSlug'] = 'nos-membres';
        $this->view->params['vitrineMetaDescription'] = $bioExcerpt !== ''
            ? $bioExcerpt
            : 'Découvrez le travail photographique de ' . ($displayName ?: 'ce membre') . ' sur la vitrine.';

        return $this->render('view', [
            'member' => $member,
            'prev' => $prev,
            'next' => $next,
            'styleOptions' => MemberService::seriesDisplayOptions(),
        ]);
    }

    /**
     * @return array{slug: string, name: string, portrait_url: string}
     */
    private function navItem(array $item): array
    {
        $presentation = $item['presentation'];
        $snapshot = $presentation->getDecodedSnapshot();
        $name = trim((string)($snapshot['first_name'] ?? '') . ' ' . (string)($snapshot['last_name'] ?? ''));
        $portraitFileId = (int)($snapshot['portrait_file_id'] ?? $presentation->portrait_file_id ?? 0);

        return [
            'slug' => (string)$item['profile']->slug,
            'name' => $name,
            'portrait_url' => GalleryPhotoService::portraitUrl($portraitFileId ?: null, 120),
        ];
    }
}
