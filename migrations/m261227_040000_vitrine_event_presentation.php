<?php

use humhub\components\Migration;

class m261227_040000_vitrine_event_presentation extends Migration
{
    public function up()
    {
        $schema = $this->db->getTableSchema('vitrine_event_poster', true);
        if ($schema === null) {
            return;
        }

        if ($schema->getColumn('presentation') === null) {
            $this->addColumn(
                'vitrine_event_poster',
                'presentation',
                $this->string(24)->notNull()->defaultValue('classic'),
            );
        }
        if ($schema->getColumn('text_side') === null) {
            $this->addColumn(
                'vitrine_event_poster',
                'text_side',
                $this->string(8)->notNull()->defaultValue('left'),
            );
        }
        if ($schema->getColumn('text_width') === null) {
            $this->addColumn(
                'vitrine_event_poster',
                'text_width',
                $this->integer()->notNull()->defaultValue(40),
            );
        }
        if ($schema->getColumn('presentation_options') === null) {
            $this->addColumn(
                'vitrine_event_poster',
                'presentation_options',
                $this->text()->null(),
            );
        }
    }

    public function down()
    {
        $schema = $this->db->getTableSchema('vitrine_event_poster', true);
        if ($schema === null) {
            return;
        }

        foreach (['presentation_options', 'text_width', 'text_side', 'presentation'] as $column) {
            if ($schema->getColumn($column) !== null) {
                $this->dropColumn('vitrine_event_poster', $column);
            }
        }
    }
}
