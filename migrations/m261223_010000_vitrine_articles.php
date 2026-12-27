<?php

use humhub\components\Migration;

class m261223_010000_vitrine_articles extends Migration
{
    public function up()
    {
        $this->createTable('vitrine_article', [
            'id' => $this->primaryKey(),
            'title' => $this->string(255)->notNull(),
            'slug' => $this->string(160)->notNull(),
            'category' => $this->string(80)->null(),
            'excerpt' => $this->text()->null(),
            'body' => $this->text()->null(),
            'cover_image_id' => $this->integer()->null(),
            'status' => $this->string(20)->notNull()->defaultValue('draft'),
            'published_at' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
            'created_by' => $this->integer()->null(),
            'updated_by' => $this->integer()->null(),
        ]);
        $this->createIndex('idx_vitrine_article_slug', 'vitrine_article', 'slug', true);
        $this->createIndex('idx_vitrine_article_status', 'vitrine_article', ['status', 'published_at']);
        $this->createIndex('idx_vitrine_article_category', 'vitrine_article', ['category', 'status']);
        $this->createIndex('idx_vitrine_article_cover', 'vitrine_article', 'cover_image_id');

        $this->createTable('vitrine_article_image', [
            'id' => $this->primaryKey(),
            'article_id' => $this->integer()->notNull(),
            'image_id' => $this->integer()->notNull(),
            'sort_order' => $this->integer()->notNull()->defaultValue(0),
        ]);
        $this->createIndex('idx_vitrine_article_image_article', 'vitrine_article_image', 'article_id');
        $this->createIndex('idx_vitrine_article_image_unique', 'vitrine_article_image', ['article_id', 'image_id'], true);
        $this->createIndex('idx_vitrine_article_image_image', 'vitrine_article_image', 'image_id');
    }

    public function down()
    {
        $this->dropTable('vitrine_article_image');
        $this->dropTable('vitrine_article');
    }
}
