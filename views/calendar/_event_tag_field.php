<?php

use humhub\helpers\Html;

/* @var $eventId int */
/* @var $tagged bool */
/* @var $published bool */
/* @var $warning string */

$id = 'vt-calendar-event-vitrine-' . ((int)$eventId > 0 ? (int)$eventId : 'new');
?>
<div class="mb-3 vt-event-tag-field" data-vt-event-tag-field>
    <input type="hidden" name="proposeVitrine" value="0">
    <input type="hidden" name="vitrine_tag_decision" value="" data-vt-event-tag-decision>
    <label class="form-check" for="<?= Html::encode($id) ?>">
        <?= Html::checkbox('proposeVitrine', (bool)$tagged, [
            'value' => 1,
            'class' => 'form-check-input',
            'id' => $id,
            'data-vt-event-tag' => '1',
            'data-vt-event-tag-published' => $published ? '1' : '0',
            'data-vt-event-tag-warning' => $warning,
        ]) ?>
        <span class="form-check-label">
            <strong>Événement Vitrine</strong>
        </span>
    </label>
    <div class="form-text">
        Cochez cette case pour autoriser cet événement à être proposé dans le constructeur Vitrine.
        Le constructeur reste obligatoire pour le publier sur le site.
        <?php if ($published): ?>
            <strong>Cet événement est actuellement visible sur le site.</strong>
        <?php endif; ?>
    </div>
</div>
