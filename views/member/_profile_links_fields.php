<?php

use humhub\helpers\Html;

/* @var $profile \humhub\modules\vitrine\models\MemberProfile */
?>
<div class="vt-member-links-fields">
    <h4 class="h5 mt-4 mb-2">Liens et réseaux</h4>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="vt-member-website">Site web personnel</label>
            <input type="text" class="form-control" id="vt-member-website" name="website" value="<?= Html::encode((string)$profile->website) ?>" maxlength="255" placeholder="https://mon-site.be">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="vt-member-email">Email (facultatif)</label>
            <input type="email" class="form-control" id="vt-member-email" name="contact_email" value="<?= Html::encode((string)$profile->contact_email) ?>" maxlength="255" placeholder="nom@exemple.be">
        </div>
        <div class="col-md-6 col-lg-4">
            <label class="form-label" for="vt-member-facebook">Facebook</label>
            <input type="text" class="form-control" id="vt-member-facebook" name="facebook" value="<?= Html::encode((string)$profile->facebook) ?>" maxlength="255" placeholder="https://facebook.com/… ou identifiant">
        </div>
        <div class="col-md-6 col-lg-4">
            <label class="form-label" for="vt-member-linkedin">LinkedIn</label>
            <input type="text" class="form-control" id="vt-member-linkedin" name="linkedin" value="<?= Html::encode((string)$profile->linkedin) ?>" maxlength="255" placeholder="https://linkedin.com/in/… ou identifiant">
        </div>
        <div class="col-md-6 col-lg-4">
            <label class="form-label" for="vt-member-instagram">Instagram</label>
            <input type="text" class="form-control" id="vt-member-instagram" name="instagram" value="<?= Html::encode((string)$profile->instagram) ?>" maxlength="255" placeholder="@compte ou https://instagram.com/…">
        </div>
        <div class="col-md-6 col-lg-4">
            <label class="form-label" for="vt-member-behance">Behance</label>
            <input type="text" class="form-control" id="vt-member-behance" name="behance" value="<?= Html::encode((string)$profile->behance) ?>" maxlength="255" placeholder="https://behance.net/… ou identifiant">
        </div>
        <div class="col-md-6 col-lg-4">
            <label class="form-label" for="vt-member-flickr">Flickr</label>
            <input type="text" class="form-control" id="vt-member-flickr" name="flickr" value="<?= Html::encode((string)$profile->flickr) ?>" maxlength="255" placeholder="https://flickr.com/photos/… ou identifiant">
        </div>
    </div>
    <div class="form-text">
        Vous pouvez saisir une adresse complète ou simplement un identifiant de compte ; le lien complet sera reconstruit automatiquement.
    </div>
</div>
