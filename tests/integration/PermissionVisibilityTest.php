<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\integration;

use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\user\models\User;
use humhub\modules\vitrine\components\PostTagRenderer;
use humhub\modules\vitrine\components\PostTagService;
use humhub\modules\vitrine\components\VitrineAccess;
use humhub\modules\vitrine\controllers\AdminController;
use Yii;

class PermissionVisibilityTest extends VitrineIntegrationTestCase
{
    protected function tearDown(): void
    {
        $this->switchUser(null);
        parent::tearDown();
    }

    private function switchUser(?User $user): void
    {
        Yii::$app->user->setIdentity($user);
        $property = new \ReflectionProperty(Yii::$app->user, 'permissionManager');
        $property->setAccessible(true);
        $property->setValue(Yii::$app->user, null);
    }

    public function testCanManageIsReservedToAdministrators(): void
    {
        $admin = User::findOne(['username' => 'admin']);
        $member = User::findOne(['username' => 'member']);
        $this->assertNotNull($admin, 'Compte admin requis dans la base de test.');
        $this->assertNotNull($member, 'Compte member requis dans la base de test.');

        $this->switchUser(null);
        $this->assertTrue(Yii::$app->user->isGuest);
        $this->assertFalse(VitrineAccess::canManage());

        $this->switchUser($member);
        $this->assertFalse(Yii::$app->user->isGuest);
        $this->assertFalse(VitrineAccess::canManage());

        $this->switchUser($admin);
        $this->assertTrue(VitrineAccess::canManage());
    }

    public function testArticleVitrineFieldAndBadgeAreAdminOnly(): void
    {
        $admin = User::findOne(['username' => 'admin']);
        $member = User::findOne(['username' => 'member']);
        $this->assertNotNull($admin);
        $this->assertNotNull($member);

        $post = $this->createPost(['title' => 'Post admin', 'message' => 'Contenu']);

        $this->switchUser(null);
        $this->assertSame('', PostTagRenderer::renderEditField($post));
        $this->assertSame('', PostTagRenderer::render($post));

        $this->switchUser($member);
        $this->assertSame('', PostTagRenderer::renderEditField($post));
        $this->assertSame('', PostTagRenderer::render($post));

        $this->switchUser($admin);
        $field = PostTagRenderer::renderEditField($post);
        $this->assertStringContainsString('data-vt-post-edit-tag', $field);
        $this->assertStringNotContainsString('disabled', $field);
        $this->assertSame('', PostTagRenderer::render($post), 'Un post non tagué n’affiche pas de badge.');

        $this->assertTrue(PostTagService::setTagged($post, true, (int)$admin->id));
        $badge = PostTagRenderer::render($post);
        $this->assertStringContainsString('Article Vitrine', $badge);
        $this->assertStringContainsString('Configurer dans le constructeur', $badge);

        $this->switchUser($member);
        $this->assertSame('', PostTagRenderer::render($post));
    }

    public function testIneligiblePostFieldIsDisabledForAdmin(): void
    {
        $admin = User::findOne(['username' => 'admin']);
        $this->assertNotNull($admin);
        $this->switchUser($admin);

        $draft = $this->createPost(['title' => 'Brouillon', 'message' => 'Contenu', '_state' => 10]);
        $field = PostTagRenderer::renderEditField($draft);

        $this->assertStringContainsString('disabled', $field);
        $this->assertStringContainsString('n’est pas publié', $field);
    }

    public function testAdminControllerActionsAreProtectedByManageSettings(): void
    {
        $controller = new AdminController('admin', Yii::$app->getModule('vitrine'));
        $reflection = new \ReflectionMethod($controller, 'getAccessRules');
        $reflection->setAccessible(true);
        $rules = $reflection->invoke($controller);

        $this->assertContains(ManageSettings::class, array_column($rules, 'permission', 'permission'));
        $this->assertArrayHasKey('permission', $rules[0] ?? []);
        $this->assertSame(ManageSettings::class, $rules[0]['permission']);
    }

    public function testTaggedDraftPostIsNotPublic(): void
    {
        $post = $this->createPost(['title' => 'Brouillon tagué', 'message' => 'Texte', '_state' => 10]);
        $this->assertFalse(PostTagService::isEligible($post));

        // Even if an old tag row exists, the post must stay out of the public Journal.
        $this->assertTrue(PostTagService::setTagged($post, false, 1));
        $this->assertFalse(PostTagService::isTagged((int)$post->id));
    }
}
