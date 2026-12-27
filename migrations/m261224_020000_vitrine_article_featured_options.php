<?php

use humhub\components\Migration;

class m261224_020000_vitrine_article_featured_options extends Migration
{
    public function up()
    {
        $schema = $this->db->getTableSchema('vitrine_article', true);
        if ($schema === null) {
            return;
        }

        if ($schema->getColumn('featured_image_width') === null) {
            $this->addColumn(
                'vitrine_article',
                'featured_image_width',
                $this->tinyInteger(3)->notNull()->defaultValue(30)
            );
        }

        if ($schema->getColumn('show_excerpt') === null) {
            $this->addColumn(
                'vitrine_article',
                'show_excerpt',
                $this->tinyInteger(1)->notNull()->defaultValue(0)
            );
        }
    }

    public function down()
    {
        $schema = $this->db->getTableSchema('vitrine_article', true);
        if ($schema === null) {
            return;
        }

        if ($schema->getColumn('show_excerpt') !== null) {
            $this->dropColumn('vitrine_article', 'show_excerpt');
        }

        if ($schema->getColumn('featured_image_width') !== null) {
            $this->dropColumn('vitrine_article', 'featured_image_width');
        }
    }
}
