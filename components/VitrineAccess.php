<?php

namespace humhub\modules\vitrine\components;

use humhub\modules\admin\permissions\ManageSettings;
use Yii;

class VitrineAccess
{
    public static function canManage(): bool
    {
        if (Yii::$app->user->isGuest) {
            return false;
        }

        return Yii::$app->user->can(ManageSettings::class);
    }
}
