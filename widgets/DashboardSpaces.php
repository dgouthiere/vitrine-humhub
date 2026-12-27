<?php

namespace humhub\modules\vitrine\widgets;

use humhub\components\Widget;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\space\permissions\SpaceDirectoryAccess;
use humhub\modules\user\models\User;
use Yii;

/**
 * Dashboard sidebar widget listing the member's spaces and, when relevant,
 * visible spaces they have not joined yet.
 */
class DashboardSpaces extends Widget
{
    public function run()
    {
        $user = Yii::$app->user->identity;
        if (!$user instanceof User) {
            return '';
        }

        $memberships = Membership::findByUser($user)->all();
        $mySpaces = [];
        $mySpaceIds = [];

        foreach ($memberships as $membership) {
            if ($membership->space !== null) {
                $mySpaces[] = $membership->space;
                $mySpaceIds[] = (int)$membership->space_id;
            }
        }

        $discoverQuery = Space::find()
            ->visible($user)
            ->filterBlockedSpaces($user)
            ->andWhere(['space.status' => Space::STATUS_ENABLED])
            ->orderBy(['space.sort_order' => SORT_ASC, 'space.name' => SORT_ASC]);

        if (!empty($mySpaceIds)) {
            $discoverQuery->andWhere(['not in', 'space.id', $mySpaceIds]);
        }

        $discoverSpaces = $discoverQuery->all();

        if (empty($mySpaces) && empty($discoverSpaces)) {
            return '';
        }

        $spaceModule = Yii::$app->getModule('space');
        $showDirectoryLink = $spaceModule !== null
            && !$spaceModule->hideSpacesPage
            && Yii::$app->user->can(SpaceDirectoryAccess::class);

        return $this->render('dashboardSpaces', [
            'mySpaces' => $mySpaces,
            'discoverSpaces' => $discoverSpaces,
            'showDirectoryLink' => $showDirectoryLink,
        ]);
    }
}
