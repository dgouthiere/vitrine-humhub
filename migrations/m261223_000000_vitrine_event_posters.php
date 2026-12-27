<?php

use humhub\components\Migration;

class m261223_000000_vitrine_event_posters extends Migration
{
    public function up()
    {
        $this->createTable('vitrine_event_poster', [
            'id' => $this->primaryKey(),
            'event_id' => $this->integer()->notNull(),
            'image_id' => $this->integer()->notNull(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ]);
        $this->createIndex('idx_vitrine_event_poster_event', 'vitrine_event_poster', 'event_id', true);
        $this->createIndex('idx_vitrine_event_poster_image', 'vitrine_event_poster', 'image_id');
    }

    public function down()
    {
        $this->dropTable('vitrine_event_poster');
    }
}
