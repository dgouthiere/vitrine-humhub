<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\MemberService;
use yii\helpers\Url;

/* @var $profile \humhub\modules\vitrine\models\MemberProfile */

$hubUser = $profile->user;
$standardLinks = MemberService::standardLinksForUser($hubUser);
$hubEmail = trim((string)($hubUser->email ?? ''));
$isOwnProfile = (int)Yii::$app->user->id === (int)$profile->user_id;
$hubProfileUrl = $isOwnProfile
    ? Url::to(['/user/account/edit'])
    : Url::to(['/admin/user/edit', 'id' => (int)$profile->user_id]);
$extraLinks = $profile->isNewRecord ? [] : $profile->getLinks()->all();
if (empty($extraLinks)) {
    $extraLinks = [null];
}
?>
<div class="vt-member-links-fields">
    <h4 class="h5 mt-4 mb-2">Réseaux et coordonnées HumHub</h4>
    <p class="text-body-secondary small mb-2">
        Les réseaux ci-dessous proviennent de votre profil HumHub : ils ne sont pas dupliqués dans la Vitrine.
        <a href="<?= Html::encode($hubProfileUrl) ?>">Gérer mes réseaux dans HumHub</a>
    </p>

    <?php if (!empty($standardLinks)): ?>
        <div class="vt-member-links mb-2">
            <?php foreach ($standardLinks as $link): ?>
                <span class="vt-member-link vt-member-link--<?= Html::encode((string)$link['key']) ?>">
                    <span class="vt-member-link__mark" aria-hidden="true"><?php if (!empty($link['icon'])): ?><?= $link['icon'] ?><?php else: ?><?= Html::encode((string)($link['mark'] ?? '')) ?><?php endif; ?></span>
                    <span class="vt-member-link__label"><?= Html::encode((string)$link['label']) ?></span>
                </span>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-body-secondary small mb-2">Aucun réseau renseigné dans votre profil HumHub.</p>
    <?php endif; ?>

    <?php if ($hubEmail !== ''): ?>
        <p class="small text-body-secondary mb-2">
            E-mail de contact (non publié, utilisé par le formulaire de contact) :
            <strong><?= Html::encode($hubEmail) ?></strong>
        </p>
    <?php endif; ?>

    <div data-vt-extra-links>
        <h4 class="h6 mt-4 mb-2">Liens supplémentaires</h4>
        <p class="text-body-secondary small mb-2">
            Flickr, Behance, portfolio ou tout autre lien complémentaire (http ou https).
        </p>
        <div data-vt-extra-link-rows>
            <?php foreach ($extraLinks as $index => $extraLink): ?>
                <?php
                $labelValue = $extraLink !== null ? (string)$extraLink->label : '';
                $urlValue = $extraLink !== null ? (string)$extraLink->url : '';
                $inputIndex = $extraLink !== null ? (int)$extraLink->id : 'new-' . (int)$index;
                ?>
                <div class="row g-2 align-items-end mb-2 vt-extra-link-row" data-vt-extra-link-row>
                    <div class="col-md-4">
                        <label class="form-label" for="vt-extra-link-label-<?= Html::encode((string)$inputIndex) ?>">Intitulé</label>
                        <input
                            type="text"
                            class="form-control"
                            id="vt-extra-link-label-<?= Html::encode((string)$inputIndex) ?>"
                            name="extra_links[<?= Html::encode((string)$inputIndex) ?>][label]"
                            value="<?= Html::encode($labelValue) ?>"
                            maxlength="<?= (int)\humhub\modules\vitrine\models\MemberLink::MAX_LABEL_LENGTH ?>"
                            placeholder="Flickr, Behance…"
                        >
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="vt-extra-link-url-<?= Html::encode((string)$inputIndex) ?>">Adresse du lien</label>
                        <input
                            type="url"
                            class="form-control"
                            id="vt-extra-link-url-<?= Html::encode((string)$inputIndex) ?>"
                            name="extra_links[<?= Html::encode((string)$inputIndex) ?>][url]"
                            value="<?= Html::encode($urlValue) ?>"
                            maxlength="<?= (int)\humhub\modules\vitrine\models\MemberLink::MAX_URL_LENGTH ?>"
                            placeholder="https://…"
                        >
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-sm btn-outline-danger" data-vt-remove-extra-link>Retirer</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-sm btn-light" data-vt-add-extra-link>Ajouter un lien</button>
        <template data-vt-extra-link-template>
            <div class="row g-2 align-items-end mb-2 vt-extra-link-row" data-vt-extra-link-row>
                <div class="col-md-4">
                    <label class="form-label" for="vt-extra-link-label-__INDEX__">Intitulé</label>
                    <input type="text" class="form-control" id="vt-extra-link-label-__INDEX__" name="extra_links[__INDEX__][label]" value="" maxlength="<?= (int)\humhub\modules\vitrine\models\MemberLink::MAX_LABEL_LENGTH ?>" placeholder="Flickr, Behance…">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="vt-extra-link-url-__INDEX__">Adresse du lien</label>
                    <input type="url" class="form-control" id="vt-extra-link-url-__INDEX__" name="extra_links[__INDEX__][url]" value="" maxlength="<?= (int)\humhub\modules\vitrine\models\MemberLink::MAX_URL_LENGTH ?>" placeholder="https://…">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-sm btn-outline-danger" data-vt-remove-extra-link>Retirer</button>
                </div>
            </div>
        </template>
    </div>
</div>
