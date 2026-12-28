<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\CalendarEventService;
use humhub\modules\vitrine\models\EventPoster;
use yii\helpers\Url;

/* @var $container \humhub\modules\vitrine\models\Container */
/* @var $page \humhub\modules\vitrine\models\Page */
/* @var $settings array<string, mixed> */
/* @var $content array<string, mixed> */
/* @var $eventPosters array<int, array<string, mixed>> */
/* @var $selectedEventIds int[] */
/* @var $eventHistory array<int, array<string, mixed>> */
/* @var $eventCandidates array<int, array<string, mixed>> */
/* @var $containerChangeSummary array<string, mixed> */

$width = (string)($settings['width'] ?? 'normal');
$limit = (int)($content['limit'] ?? 3);
$days = (int)($content['days'] ?? 365);
$showCancelled = !empty($content['show_cancelled']);
$showLink = !empty($content['show_link']);
$eventPosters = is_array($eventPosters ?? null) ? $eventPosters : [];
$selectedEventIds = array_map('intval', (array)($selectedEventIds ?? []));
$eventHistory = is_array($eventHistory ?? null) ? $eventHistory : [];
$eventCandidates = is_array($eventCandidates ?? null) ? $eventCandidates : [];
$presentationCatalog = EventPoster::presentationOptions();
$previewUrl = Url::to(['/vitrine/admin/event-preview']);
$statusUrl = Url::to(['/vitrine/admin/container-status', 'id' => (int)$container->id]);
$containerChangeSummary = is_array($containerChangeSummary ?? null) ? $containerChangeSummary : [];
$eventChanges = is_array($containerChangeSummary['event_changes'] ?? null)
    ? $containerChangeSummary['event_changes']
    : [];
?>
<div class="alert alert-info">
    Ce bloc affiche l’agenda public du club.
    Les événements proviennent du calendrier HumHub, ils ont été tagués Vitrine par un administrateur.
</div>

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="vt-events-title">Titre de la section (optionnel)</label>
        <input type="text" class="form-control" id="vt-events-title" name="title" value="<?= Html::encode((string)($content['title'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="vt-events-subtitle">Sous-titre (optionnel)</label>
        <input type="text" class="form-control" id="vt-events-subtitle" name="subtitle" value="<?= Html::encode((string)($content['subtitle'] ?? '')) ?>">
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-md-3">
        <label class="form-label" for="vt-events-limit">Nombre maximum d’événements</label>
        <input type="number" class="form-control" id="vt-events-limit" name="limit" min="1" max="12" value="<?= max(1, min(12, $limit)) ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="vt-events-days">Horizon (en jours)</label>
        <input type="number" class="form-control" id="vt-events-days" name="days" min="1" max="730" value="<?= max(1, min(730, $days)) ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="vt-events-width">Largeur du bloc</label>
        <select class="form-select" id="vt-events-width" name="width">
            <option value="normal" <?= $width === 'normal' ? 'selected' : '' ?>>Normale</option>
            <option value="wide" <?= $width === 'wide' ? 'selected' : '' ?>>Large</option>
        </select>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-md-6">
        <input type="hidden" name="show_cancelled" value="0">
        <div class="form-check">
            <input
                class="form-check-input"
                type="checkbox"
                id="vt-events-show-cancelled"
                name="show_cancelled"
                value="1"
                <?= $showCancelled ? 'checked' : '' ?>
            >
            <label class="form-check-label" for="vt-events-show-cancelled">Afficher les événements annulés</label>
        </div>
        <div class="form-text">Désactivé par défaut : un événement annulé dans Calendar est masqué de la Vitrine. Si activé, il reste visible avec un badge « Annulé ».</div>
    </div>
    <div class="col-md-6">
        <input type="hidden" name="show_link" value="0">
        <div class="form-check">
            <input
                class="form-check-input"
                type="checkbox"
                id="vt-events-show-link"
                name="show_link"
                value="1"
                <?= $showLink ? 'checked' : '' ?>
            >
            <label class="form-check-label" for="vt-events-show-link">Afficher le bouton « Voir l’événement »</label>
        </div>
        <div class="form-text">Désactivé par défaut : le lien ouvre la page de participation HumHub de l’événement.</div>
    </div>
</div>

<hr>

<div
    class="vt-event-editor"
    data-vt-event-posters
    data-vt-event-preview-url="<?= Html::encode($previewUrl) ?>"
    data-vt-event-status-url="<?= Html::encode($statusUrl) ?>"
>
    <div class="vt-event-section">
        <h4 class="h5">Événements publiés dans ce bloc</h4>
        <p class="text-body-secondary small">
            Historique du bloc, du plus récent au plus ancien. Ces événements sont déjà en ligne et restent repliés par défaut :
            dépliez-en un pour ajuster sa présentation ou son illustration. Le retrait éventuel n’est appliqué qu’à la prochaine publication de la page.
        </p>

        <?php if (empty($eventHistory)): ?>
            <p class="text-body-secondary">Aucun événement publié dans ce bloc pour le moment. Cochez ci-dessous les événements à inclure, enregistrez, puis publiez la page.</p>
        <?php else: ?>
            <div class="vt-event-history" data-vt-event-history>
                <?php foreach ($eventHistory as $event): ?>
                    <?php
                    $rootId = (int)($event['root_event_id'] ?? $event['event_id'] ?? 0);
                    $eventId = (int)($event['event_id'] ?? $rootId);
                    $posterEntry = $eventPosters[$eventId] ?? $eventPosters[$rootId] ?? null;
                    $tagged = !empty($event['tagged']);
                    $missing = !empty($event['missing']);
                    $pendingRemoval = !empty($event['pending_removal']) || !$tagged || $missing;
                    $changedAt = $pendingRemoval ? null : ($eventChanges[$rootId] ?? null);
                    $title = trim((string)($event['title'] ?? ''));
                    if ($title === '') {
                        $title = 'Événement #' . $rootId;
                    }
                    $dateLine = CalendarEventService::historyDateLine($event);
                    $dateLabels = CalendarEventService::historyDateLabels($event);
                    $datesLine = trim(implode(' · ', array_filter([$dateLabels['created'], $dateLabels['updated']])));
                    $badges = CalendarEventService::historyBadges($event, $pendingRemoval, $changedAt);
                    $thumb = CalendarEventService::historyThumb($event, is_array($posterEntry) ? $posterEntry : null);
                    $rawEventUrl = trim((string)($event['url'] ?? ''));
                    $safeEventUrl = $rawEventUrl !== '' && !preg_match('/^\s*javascript:/i', $rawEventUrl) ? $rawEventUrl : '';
                    $rowClass = 'vt-event-history-row'
                        . ($pendingRemoval ? ' vt-event-history-row--removing' : '')
                        . (!$pendingRemoval && $changedAt !== null ? ' vt-event-history-row--changed' : '');
                    ?>
                    <div
                        class="<?= Html::encode($rowClass) ?>"
                        data-vt-event-history-row
                        data-vt-event-id="<?= $rootId ?>"
                        data-vt-changed-at="<?= Html::encode((string)($changedAt ?? '')) ?>"
                    >
                        <div class="vt-event-history-row__summary">
                            <div class="vt-event-history-row__thumb" aria-hidden="true" data-vt-history-thumb>
                                <?php if ($thumb !== ''): ?>
                                    <img src="<?= Html::encode($thumb) ?>" alt="" loading="lazy" decoding="async" data-vt-history-thumb-img>
                                <?php endif; ?>
                            </div>
                            <div class="vt-event-history-row__main">
                                <div class="vt-event-history-row__title">
                                    <strong data-vt-history-title-text><?= Html::encode($title) ?></strong>
                                    <span data-vt-history-badges>
                                        <?php foreach ($badges as $badge): ?>
                                            <span class="badge <?= Html::encode($badge['class']) ?> ms-1"><?= Html::encode($badge['text']) ?></span>
                                        <?php endforeach; ?>
                                    </span>
                                </div>
                                <div class="vt-event-history-row__meta text-body-secondary small" data-vt-history-meta<?= $dateLine === '' ? ' hidden' : '' ?>><?= Html::encode($dateLine) ?></div>
                                <div class="vt-event-history-row__dates text-body-secondary small" data-vt-history-dates<?= $datesLine === '' ? ' hidden' : '' ?>><?= Html::encode($datesLine) ?></div>
                            </div>
                            <div class="vt-event-history-row__actions">
                                <?php if (!$missing): ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-light"
                                        data-vt-history-toggle
                                        data-mode="view"
                                        aria-expanded="false"
                                        aria-controls="vt-event-history-details-<?= $eventId ?>"
                                    >Voir</button>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-light"
                                        data-vt-history-toggle
                                        data-mode="edit"
                                        aria-expanded="false"
                                        aria-controls="vt-event-history-details-<?= $eventId ?>"
                                    >Modifier</button>
                                <?php endif; ?>
                                <?php if ($safeEventUrl !== '' && !$missing): ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-light"
                                        data-vt-source-modal
                                        data-url="<?= Html::encode($safeEventUrl) ?>"
                                        data-title="Événement — <?= Html::encode($title) ?>"
                                    >Ouvrir dans le Calendrier</button>
                                <?php endif; ?>
                                <?php if ($pendingRemoval): ?>
                                    <button type="submit" class="btn btn-sm btn-outline-primary" name="event_restore[]" value="<?= $rootId ?>">
                                        Annuler le retrait
                                    </button>
                                <?php else: ?>
                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-outline-danger"
                                        name="event_remove[]"
                                        value="<?= $rootId ?>"
                                        data-vt-confirm-click="Retirer « <?= Html::encode($title) ?> » de ce bloc ? Le retrait sera appliqué à la prochaine publication de la page."
                                        data-vt-confirm-button="Retirer"
                                    >Retirer</button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!$missing): ?>
                            <div class="vt-event-history-row__details" id="vt-event-history-details-<?= $eventId ?>" hidden>
                                <p class="vt-event-history-row__notice text-body-secondary small mb-2">
                                    Événement déjà publié : les modifications de présentation ou d’illustration seront appliquées à la prochaine publication de la page.
                                </p>
                                <?php if (!$pendingRemoval && $tagged): ?>
                                    <input type="hidden" name="event_published_ids[]" value="<?= $rootId ?>">
                                <?php endif; ?>
                                <?= $this->render('_event_row', [
                                    'event' => $event,
                                    'posterEntry' => $posterEntry,
                                    'selectedEventIds' => $selectedEventIds,
                                    'showLink' => $showLink,
                                    'presentationCatalog' => $presentationCatalog,
                                    'isHistory' => true,
                                ]) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="vt-event-section">
        <h4 class="h5">Événements à venir à travailler</h4>
        <p class="text-body-secondary small">
            Événements à venir tagués « Événement Vitrine » et pas encore publiés dans ce bloc, du plus proche au plus lointain.
            Réglez leur présentation et leur illustration, cochez « Publier dans le bloc », enregistrez puis publiez la page.
        </p>

        <?php if (empty($eventCandidates)): ?>
            <p class="text-body-secondary">Aucun événement à venir tagué « Événement Vitrine » n’est en attente pour ce bloc. Ouvrez un événement dans Calendar et cochez « Événement Vitrine » pour le proposer ici.</p>
        <?php else: ?>
            <div class="vt-event-posters">
                <?php foreach ($eventCandidates as $event): ?>
                    <?php
                    $eventId = (int)($event['event_id'] ?? 0);
                    $rootEventId = (int)($event['root_event_id'] ?? $eventId);
                    $posterEntry = $eventId > 0 ? ($eventPosters[$eventId] ?? $eventPosters[$rootEventId] ?? null) : null;
                    ?>
                    <?= $this->render('_event_row', [
                        'event' => $event,
                        'posterEntry' => $posterEntry,
                        'selectedEventIds' => $selectedEventIds,
                        'showLink' => $showLink,
                        'presentationCatalog' => $presentationCatalog,
                        'isHistory' => false,
                    ]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="mt-4 d-flex flex-wrap gap-2">
    <button type="submit" class="btn btn-primary">Enregistrer le conteneur</button>
    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/edit', 'id' => $page->id])) ?>">Annuler</a>
</div>
