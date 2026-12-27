<?php

use humhub\components\Migration;

class m261224_010000_vitrine_drop_event_poster_image_id extends Migration
{
    public function up()
    {
        $schema = $this->db->getTableSchema('vitrine_event_poster', true);
        if ($schema !== null && $schema->getColumn('image_id') !== null) {
            $this->dropColumn('vitrine_event_poster', 'image_id');
        }
    }

    public function down()
    {
        $schema = $this->db->getTableSchema('vitrine_event_poster', true);
        if ($schema !== null && $schema->getColumn('image_id') === null) {
            $this->addColumn('vitrine_event_poster', 'image_id', $this->integer()->null());
        }
    }
}
