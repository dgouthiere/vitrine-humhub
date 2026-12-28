<?php

use humhub\components\Migration;

class m261228_020000_vitrine_post_presentation_images extends Migration
{
    public function up()
    {
        $schema = $this->db->getTableSchema('vitrine_post_presentation', true);
        if ($schema !== null && $schema->getColumn('image_file_ids') === null) {
            $this->addColumn(
                'vitrine_post_presentation',
                'image_file_ids',
                $this->text()->null(),
            );
        }
    }

    public function down()
    {
        $schema = $this->db->getTableSchema('vitrine_post_presentation', true);
        if ($schema !== null && $schema->getColumn('image_file_ids') !== null) {
            $this->dropColumn('vitrine_post_presentation', 'image_file_ids');
        }
    }
}
