<?php

use humhub\components\Migration;

class m261222_010000_vitrine_member_appearance extends Migration
{
    public function up()
    {
        $this->safeAddColumn(
            'vitrine_member_profile',
            'background_color',
            $this->string(7)->null()->after('bio'),
        );
        $this->safeAddColumn(
            'vitrine_member_profile',
            'veil_enabled',
            $this->tinyInteger(1)->notNull()->defaultValue(0)->after('background_color'),
        );
    }

    public function down()
    {
        $this->safeDropColumn('vitrine_member_profile', 'veil_enabled');
        $this->safeDropColumn('vitrine_member_profile', 'background_color');
    }
}
