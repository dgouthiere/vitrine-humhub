<?php

use humhub\components\Migration;

class m261228_030000_vitrine_post_show_other_images extends Migration
{
    public function up()
    {
        $schema = $this->db->getTableSchema('vitrine_post_presentation', true);
        if ($schema !== null && $schema->getColumn('show_other_images') === null) {
            $this->addColumn(
                'vitrine_post_presentation',
                'show_other_images',
                $this->tinyInteger(1)->notNull()->defaultValue(1),
            );
        }
    }

    public function down()
    {
        $schema = $this->db->getTableSchema('vitrine_post_presentation', true);
        if ($schema !== null && $schema->getColumn('show_other_images') !== null) {
            $this->dropColumn('vitrine_post_presentation', 'show_other_images');
        }
    }
}
