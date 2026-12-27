<?php

use humhub\components\Migration;

class m261227_020000_vitrine_presentation_options extends Migration
{
    public function up()
    {
        $seriesSchema = $this->db->getTableSchema('vitrine_member_series', true);
        if ($seriesSchema !== null && $seriesSchema->getColumn('presentation_options') === null) {
            $this->addColumn(
                'vitrine_member_series',
                'presentation_options',
                $this->text()->null(),
            );
        }

        $articleSchema = $this->db->getTableSchema('vitrine_article', true);
        if ($articleSchema !== null && $articleSchema->getColumn('presentation_options') === null) {
            $this->addColumn(
                'vitrine_article',
                'presentation_options',
                $this->text()->null(),
            );
        }
    }

    public function down()
    {
        $seriesSchema = $this->db->getTableSchema('vitrine_member_series', true);
        if ($seriesSchema !== null && $seriesSchema->getColumn('presentation_options') !== null) {
            $this->dropColumn('vitrine_member_series', 'presentation_options');
        }

        $articleSchema = $this->db->getTableSchema('vitrine_article', true);
        if ($articleSchema !== null && $articleSchema->getColumn('presentation_options') !== null) {
            $this->dropColumn('vitrine_article', 'presentation_options');
        }
    }
}
