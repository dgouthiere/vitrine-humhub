<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/* @var $memberName string */
/* @var $memberSlug string */

$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
?>
<dialog
    class="vt-contact-dialog"
    data-vt-contact-dialog
    data-vt-contact-url="<?= Html::encode(Url::to(['/vitrine/contact/member'])) ?>"
    aria-labelledby="vt-contact-title"
>
    <form class="vt-contact-form" data-vt-contact-form novalidate>
        <?= $csrf ?>
        <input type="hidden" name="slug" value="<?= Html::encode($memberSlug) ?>">

        <div class="vt-contact-form__trap" aria-hidden="true">
            <label for="vt-contact-website">Site web</label>
            <input type="text" id="vt-contact-website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <header class="vt-contact-form__head">
            <div>
                <p class="vt-eyebrow">Contact</p>
                <h2 class="vt-contact-form__title" id="vt-contact-title">Contacter <?= Html::encode($memberName) ?></h2>
            </div>
            <button type="button" class="vt-contact-form__close" data-vt-contact-close aria-label="Fermer">&times;</button>
        </header>

        <p class="vt-contact-form__intro">
            Pour protéger nos membres, leurs adresses email ne sont pas publiées. Votre message est envoyé directement par email au membre concerné. Il n’apparaît pas sur notre site et n’est pas visible des autres membres du Cercle. Laissez votre adresse email pour recevoir une réponse.
        </p>

        <div class="vt-contact-form__field">
            <label class="vt-contact-form__label" for="vt-contact-name">Votre nom</label>
            <input class="vt-contact-form__input" type="text" id="vt-contact-name" name="name" maxlength="120" required autocomplete="name">
        </div>

        <div class="vt-contact-form__field">
            <label class="vt-contact-form__label" for="vt-contact-email">Votre email</label>
            <input class="vt-contact-form__input" type="email" id="vt-contact-email" name="email" maxlength="255" required autocomplete="email">
        </div>

        <div class="vt-contact-form__field">
            <label class="vt-contact-form__label" for="vt-contact-message">Message</label>
            <textarea class="vt-contact-form__input vt-contact-form__textarea" id="vt-contact-message" name="message" rows="6" maxlength="4000" required></textarea>
        </div>

        <p class="vt-contact-form__status" data-vt-contact-status role="status" aria-live="polite" hidden></p>

        <div class="vt-contact-form__actions">
            <button type="submit" class="vt-button" data-vt-contact-submit>Envoyer</button>
            <button type="button" class="vt-button vt-button--outline" data-vt-contact-close>Annuler</button>
        </div>
    </form>
</dialog>
