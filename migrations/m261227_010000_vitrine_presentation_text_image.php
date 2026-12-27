<?php

use humhub\components\Migration;

class m261227_010000_vitrine_presentation_text_image extends Migration
{
    public function up()
    {
        $seriesSchema = $this->db->getTableSchema('vitrine_member_series', true);
        if ($seriesSchema !== null) {
            if ($seriesSchema->getColumn('text_side') === null) {
                $this->addColumn(
                    'vitrine_member_series',
                    'text_side',
                    $this->string(8)->notNull()->defaultValue('left'),
                );
            }
            if ($seriesSchema->getColumn('text_width') === null) {
                $this->addColumn(
                    'vitrine_member_series',
                    'text_width',
                    $this->integer()->notNull()->defaultValue(40),
                );
            }
        }

        $articleSchema = $this->db->getTableSchema('vitrine_article', true);
        if ($articleSchema !== null) {
            if ($articleSchema->getColumn('presentation') === null) {
                $this->addColumn(
                    'vitrine_article',
                    'presentation',
                    $this->string(24)->notNull()->defaultValue('classic'),
                );
            }
            if ($articleSchema->getColumn('text_side') === null) {
                $this->addColumn(
                    'vitrine_article',
                    'text_side',
                    $this->string(8)->notNull()->defaultValue('left'),
                );
            }
            if ($articleSchema->getColumn('text_width') === null) {
                $this->addColumn(
                    'vitrine_article',
                    'text_width',
                    $this->integer()->notNull()->defaultValue(40),
                );
            }
        }
    }

    public function down()
    {
        $seriesSchema = $this->db->getTableSchema('vitrine_member_series', true);
        if ($seriesSchema !== null) {
            if ($seriesSchema->getColumn('text_width') !== null) {
                $this->dropColumn('vitrine_member_series', 'text_width');
            }
            if ($seriesSchema->getColumn('text_side') !== null) {
                $this->dropColumn('vitrine_member_series', 'text_side');
            }
        }

        $articleSchema = $this->db->getTableSchema('vitrine_article', true);
        if ($articleSchema !== null) {
            if ($articleSchema->getColumn('text_width') !== null) {
                $this->dropColumn('vitrine_article', 'text_width');
            }
            if ($articleSchema->getColumn('text_side') !== null) {
                $this->dropColumn('vitrine_article', 'text_side');
            }
            if ($articleSchema->getColumn('presentation') !== null) {
                $this->dropColumn('vitrine_article', 'presentation');
            }
        }
    }
}
