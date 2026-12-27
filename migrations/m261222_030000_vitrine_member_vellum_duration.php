<?php

use humhub\components\Migration;

class m261222_030000_vitrine_member_vellum_duration extends Migration
{
    public function up()
    {
        $this->safeAddColumn(
            'vitrine_member_profile',
            'vellum_duration_ms',
            $this->integer()->notNull()->defaultValue(1100)->after('default_series_display'),
        );
    }

    public function down()
    {
        $this->safeDropColumn('vitrine_member_profile', 'vellum_duration_ms');
    }
}
