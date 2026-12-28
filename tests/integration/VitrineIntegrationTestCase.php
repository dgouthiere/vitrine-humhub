<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\post\models\Post;
use humhub\modules\vitrine\components\BlogService;
use humhub\modules\vitrine\components\PageChangeService;
use PHPUnit\Framework\TestCase;
use Yii;
use yii\db\Transaction;

abstract class VitrineIntegrationTestCase extends TestCase
{
    protected ?Transaction $transaction = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertStringContainsString('humhub_test', (string)Yii::$app->db->dsn, 'Les tests doivent cibler humhub_test.');

        BlogService::flushEntriesCache();
        PageChangeService::clearCache();
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->transaction !== null && $this->transaction->isActive) {
            $this->transaction->rollBack();
        }
        $this->transaction = null;
        BlogService::flushEntriesCache();
        PageChangeService::clearCache();

        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $overrides
     */
    protected function createPost(array $overrides = []): Post
    {
        $now = date('Y-m-d H:i:s');
        $contentState = $overrides['_state'] ?? 1;
        $contentVisibility = $overrides['_visibility'] ?? 1;
        $contentContainerId = $overrides['_contentcontainer_id'] ?? null;
        unset($overrides['_state'], $overrides['_visibility'], $overrides['_contentcontainer_id']);

        $postData = array_merge([
            'title' => 'Article de test',
            'message' => 'Contenu de test',
            'created_at' => $now,
            'created_by' => $this->firstUserId(),
            'updated_at' => $now,
            'updated_by' => $this->firstUserId(),
        ], $overrides);
        Yii::$app->db->createCommand()->insert('post', $postData)->execute();
        $postId = (int)Yii::$app->db->getLastInsertID();

        Yii::$app->db->createCommand()->insert('content', [
            'guid' => 'test-' . bin2hex(random_bytes(16)),
            'object_model' => Post::class,
            'object_id' => $postId,
            'contentcontainer_id' => $contentContainerId,
            'stream_channel' => 'default',
            'stream_sort_date' => $now,
            'visibility' => (int)$contentVisibility,
            'state' => (int)$contentState,
            'was_published' => (int)$contentState === 1 ? 1 : 0,
            'pinned' => 0,
            'archived' => 0,
            'hidden' => 0,
            'locked_comments' => 0,
            'created_at' => $now,
            'created_by' => $this->firstUserId(),
            'updated_at' => $now,
            'updated_by' => $this->firstUserId(),
        ])->execute();

        $post = Post::findOne($postId);
        $this->assertInstanceOf(Post::class, $post);

        return $post;
    }

    protected function firstUserId(): ?int
    {
        $id = Yii::$app->db->createCommand('SELECT id FROM user ORDER BY id ASC LIMIT 1')->queryScalar();
        return $id !== false && $id !== null ? (int)$id : null;
    }
}
