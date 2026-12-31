<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\assets\VitrineAsset;
use humhub\modules\vitrine\models\MemberPresentation;
use humhub\modules\vitrine\models\MemberProfile;
use yii\helpers\Url;

/* @var $profile MemberProfile */
/* @var $presentation MemberPresentation */
/* @var $block array<string, mixed> */
/* @var $summary array{series: int, photos: int, has_bio: bool, has_portrait: bool, links: int} */
/* @var $isCurrent bool */
/* @var $memberUrl string */
/* @var $membersIndex array<int, array{profile_id: int, slug: string, first_name: string, last_name: string, name: string}> */

VitrineAsset::register($this);
$this->params['vtEmbedWorkbench'] = true;
$embed = !empty($embed);
$embedParams = $embed ? ['embed' => 1] : [];
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$versionLabel = Yii::$app->formatter->asDatetime($presentation->created_at, 'short');
$membersIndex = isset($membersIndex) && is_array($membersIndex) ? $membersIndex : [];
$displayName = $profile->getDisplayName() ?: 'Membre #' . (int)$profile->user_id;
$summaryParts = [
    $summary['series'] . ' série' . ($summary['series'] > 1 ? 's' : ''),
    $summary['photos'] . ' photo' . ($summary['photos'] > 1 ? 's' : ''),
];
if ($summary['has_portrait']) {
    $summaryParts[] = 'portrait';
}
if ($summary['has_bio']) {
    $summaryParts[] = 'bio';
}
if ($summary['links'] > 0) {
    $summaryParts[] = $summary['links'] . ' lien' . ($summary['links'] > 1 ? 's' : '');
}
?>
<div class="vt-admin<?= $embed ? ' vt-embed-admin' : '' ?> vt-embed-workbench">
    <div class="vtw">
        <aside class="vtw-list" aria-label="Membres publiés">
            <div class="vtw-list-head">
                <a class="vtw-list-back" href="<?= Html::encode($memberUrl) ?>">&larr; <?= Html::encode($displayName) ?></a>
                <h3 class="vtw-list-title">Membres <span class="vtb-src-count"><?= count($membersIndex) ?></span></h3>
                <div class="vtw-list-sub">Fiches publiées sur la vitrine</div>
            </div>
            <div class="vtw-list-scroll">
                <?php foreach ($membersIndex as $member): ?>
                    <?php $isActiveMember = (int)$member['profile_id'] === (int)$profile->id; ?>
                    <a class="vtw-item<?= $isActiveMember ? ' is-active' : '' ?>" href="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/member', 'id' => (int)$member['profile_id']], $embedParams))) ?>">
                        <span class="vtw-item-title"><?= Html::encode((string)$member['name']) ?></span>
                        <span class="vtw-item-meta"><?= Html::encode('/' . (string)$member['slug']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>

        <section class="vtw-preview" aria-label="Aperçu de la version publiée">
            <div class="vtw-preview-head">
                <div>
                    <h2 class="vtw-preview-title">Version du <?= Html::encode($versionLabel) ?></h2>
                    <div class="vtw-preview-meta"><?= Html::encode($displayName) ?> · <?= Html::encode(implode(' · ', $summaryParts)) ?></div>
                </div>
                <div class="vtw-preview-actions">
                    <?php if ($isCurrent): ?>
                        <span class="badge text-bg-success">Actuelle</span>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-light" href="<?= Html::encode($memberUrl) ?>">&larr; Retour à la fiche</a>
                </div>
            </div>
            <div class="vtw-preview-label"><span>Aperçu en lecture seule de la version publiée</span></div>
            <div class="vtw-preview-canvas vt-admin-member-preview">
                <?= $this->render('@vitrine/views/member/_block', ['member' => $block]) ?>
            </div>
        </section>

        <aside class="vtw-settings" aria-label="Informations sur la version">
            <div class="vtw-settings-block">
                <h3 class="vtw-settings-title">Version publiée</h3>
                <p class="text-body-secondary small mb-2"><?= Html::encode(implode(' · ', $summaryParts)) ?></p>
                <?php if ($isCurrent): ?>
                    <p class="small text-body-secondary mb-0">Version actuelle publiée sur la vitrine.</p>
                <?php else: ?>
                    <p class="small text-body-secondary">Aperçu en lecture seule de cette version publiée. Restaurer la copie dans le brouillon ; la page publiée ne change qu’après republication.</p>
                    <form method="post" action="<?= Html::encode(Url::to(array_merge(['/vitrine/admin/restore-member-presentation', 'id' => (int)$profile->id, 'presentation' => (int)$presentation->id], $embedParams))) ?>" data-vt-confirm="Remplacer le brouillon actuel par la version du <?= Html::encode($versionLabel) ?> ? La page publiée ne changera qu’après republication.">
                        <?= $csrf ?>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Restaurer cette version</button>
                    </form>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>
