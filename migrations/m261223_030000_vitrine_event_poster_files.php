<?php

use humhub\components\Migration;

class m261223_030000_vitrine_event_poster_files extends Migration
{
    public function up()
    {
        $this->addColumn('vitrine_event_poster', 'file_id', $this->integer()->null());
        $this->alterColumn('vitrine_event_poster', 'image_id', $this->integer()->null());
        $this->addColumn('vitrine_event_poster', 'show_gallery', $this->tinyInteger(1)->notNull()->defaultValue(0));
        $this->addColumn('vitrine_event_poster', 'show_files', $this->tinyInteger(1)->notNull()->defaultValue(0));
        $this->createIndex('idx_vitrine_event_poster_file', 'vitrine_event_poster', 'file_id');
    }

    public function down()
    {
        $this->dropIndex('idx_vitrine_event_poster_file', 'vitrine_event_poster');
        $this->dropColumn('vitrine_event_poster', 'show_files');
        $this->dropColumn('vitrine_event_poster', 'show_gallery');
        $this->dropColumn('vitrine_event_poster', 'file_id');
        $this->update('vitrine_event_poster', ['image_id' => 0], ['image_id' => null]);
        $this->alterColumn('vitrine_event_poster', 'image_id', $this->integer()->notNull());
    }
}
