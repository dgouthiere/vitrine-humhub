<?php

use humhub\components\Migration;

class m261231_040000_vitrine_post_featured_presentation extends Migration
{
    public function up()
    {
        $schema = $this->db->getTableSchema('vitrine_post_presentation', true);
        if ($schema === null) {
            return;
        }
        if ($schema->getColumn('featured_presentation') === null) {
            $this->addColumn(
                'vitrine_post_presentation',
                'featured_presentation',
                $this->string(24)->notNull()->defaultValue('classic'),
            );
        }
        if ($schema->getColumn('featured_text_side') === null) {
            $this->addColumn(
                'vitrine_post_presentation',
                'featured_text_side',
                $this->string(8)->notNull()->defaultValue('left'),
            );
        }
        if ($schema->getColumn('featured_text_width') === null) {
            $this->addColumn(
                'vitrine_post_presentation',
                'featured_text_width',
                $this->integer()->notNull()->defaultValue(40),
            );
        }
        if ($schema->getColumn('featured_presentation_options') === null) {
            $this->addColumn(
                'vitrine_post_presentation',
                'featured_presentation_options',
                $this->text()->null(),
            );
        }
    }

    public function down()
    {
        $schema = $this->db->getTableSchema('vitrine_post_presentation', true);
        if ($schema === null) {
            return;
        }
        foreach (['featured_presentation_options', 'featured_text_width', 'featured_text_side', 'featured_presentation'] as $column) {
            if ($schema->getColumn($column) !== null) {
                $this->dropColumn('vitrine_post_presentation', $column);
            }
        }
    }
}
