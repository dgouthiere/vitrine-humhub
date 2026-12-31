<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\file\models\File;
use humhub\modules\user\models\User;
use humhub\modules\vitrine\components\PageBuilder;
use humhub\modules\vitrine\components\TextService;
use humhub\modules\vitrine\models\Container;
use humhub\modules\vitrine\models\Page;
use humhub\modules\vitrine\models\VitrineText;
use Yii;
use yii\helpers\Json;

class TextLibraryIntegrationTest extends VitrineIntegrationTestCase
{
    public function testRenderHtmlConvertsRichTextAndSanitizes(): void
    {
        $html = TextService::renderHtml("## Un titre\n\nUn texte **important** avec un [lien](https://example.org).\n\n- élément 1\n- élément 2");

        $this->assertStringContainsString('<h2>Un titre</h2>', $html);
        $this->assertStringContainsString('<strong>important</strong>', $html);
        $this->assertStringContainsString('href="https://example.org"', $html);
        $this->assertStringContainsString('<li>élément 1</li>', $html);
        $this->assertStringNotContainsString('<script', TextService::renderHtml('<script>alert(1)</script>'));
    }

    public function testLibraryTextResolvesInContainerAndReportsUsage(): void
    {
        $now = date('Y-m-d H:i:s');
        $text = new VitrineText([
            'title' => 'Histoire du Cercle',
            'subtitle' => 'Depuis 1923',
            'body' => "## 1923\n\nCréation du Cercle.",
        ]);
        $this->assertTrue($text->save());

        $slug = 'text-test-' . bin2hex(random_bytes(4));
        Yii::$app->db->createCommand()->insert('vitrine_page', [
            'slug' => $slug,
            'title' => 'Page texte test',
            'meta_description' => '',
            'is_home' => 0,
            'show_in_menu' => 1,
            'menu_label' => '',
            'sort_order' => 999,
            'created_at' => $now,
            'updated_at' => $now,
        ])->execute();
        $pageId = (int)Yii::$app->db->getLastInsertID();

        Yii::$app->db->createCommand()->insert('vitrine_container', [
            'page_id' => $pageId,
            'type' => Container::TYPE_EDITORIAL_TEXT,
            'sort_order' => 0,
            'settings_json' => Json::encode(['width' => 'normal', 'align' => 'left']),
            'content_json' => Json::encode(['text_id' => (int)$text->id, 'eyebrow' => '', 'title' => 'Notre histoire']),
            'created_at' => $now,
            'updated_at' => $now,
        ])->execute();

        $page = Page::findOne($pageId);
        $this->assertNotNull($page);
        $draft = PageBuilder::presentDraft($page);
        $this->assertCount(1, $draft['containers']);
        $container = $draft['containers'][0];
        $this->assertSame(Container::TYPE_EDITORIAL_TEXT, $container['type']);
        $this->assertSame('Notre histoire', $container['content']['title']);
        $this->assertSame('Histoire du Cercle', $container['content']['text']['title']);
        $this->assertSame('Depuis 1923', $container['content']['text']['subtitle']);
        $this->assertStringContainsString('<h2>1923</h2>', $container['content']['text']['body_html']);

        $usage = TextService::usagePages((int)$text->id);
        $this->assertCount(1, $usage);
        $this->assertSame($pageId, (int)$usage[0]->id);

        $text->delete();
        Yii::$app->db->createCommand()->delete('vitrine_container', ['page_id' => $pageId])->execute();
        Yii::$app->db->createCommand()->delete('vitrine_page', ['id' => $pageId])->execute();
    }

    public function testResolveContainerContentReturnsNullForMissingText(): void
    {
        $content = TextService::resolveContainerContent(['text_id' => 999999, 'title' => 'X']);

        $this->assertArrayHasKey('text', $content);
        $this->assertNull($content['text']);
    }

    public function testRichTextFileReferencesAreAttachedAndRewrittenToPublicRoute(): void
    {
        $admin = User::findOne(['username' => 'admin']);
        $this->assertNotNull($admin);
        Yii::$app->user->setIdentity($admin);

        try {
            $file = File::find()
                ->where(['or', ['object_model' => null], ['object_model' => '']])
                ->andWhere(['!=', 'mime_type', ''])
                ->one();
            $this->assertNotNull($file, 'A free file record is required in the test database.');

            $text = new VitrineText([
                'title' => 'Texte avec image',
                'body' => 'Avant ![image](file-guid:' . $file->guid . ') Après',
            ]);
            $this->assertTrue($text->save());

            $freshFile = File::findOne((int)$file->id);
            $this->assertNotNull($freshFile);
            $this->assertSame(VitrineText::class, $freshFile->object_model);
            $this->assertSame((int)$text->id, (int)$freshFile->object_id);

            $content = TextService::resolveContainerContent(['text_id' => (int)$text->id]);
            $this->assertStringContainsString('/vitrine/media/text-file', (string)$content['text']['body_html']);
            $this->assertStringContainsString('<img', (string)$content['text']['body_html']);
        } finally {
            Yii::$app->user->setIdentity(null);
        }
    }
}
