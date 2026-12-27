<?php

use humhub\components\Migration;

class m261223_020000_vitrine_event_poster_position extends Migration
{
    public function up()
    {
        $this->addColumn(
            'vitrine_event_poster',
            'position',
            $this->string(10)->notNull()->defaultValue('left')
        );
    }

    public function down()
    {
        $this->dropColumn('vitrine_event_poster', 'position');
    }
}
