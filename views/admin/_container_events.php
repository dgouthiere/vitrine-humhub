<?php

use humhub\helpers\Html;
use humhub\modules\vitrine\components\CalendarEventService;
use humhub\modules\vitrine\models\EventPoster;
use yii\helpers\Url;

/* @var $container \humhub\modules\vitrine\models\Container */
/* @var $page \humhub\modules\vitrine\models\Page */
/* @var $settings array<string, mixed> */
/* @var $content array<string, mixed> */
/* @var $eventPosters array<int, array{file_id: int, position: string, show_gallery: bool, show_files: bool}> */
/* @var $selectedEventIds int[] */

$width = (string)($settings['width'] ?? 'normal');
$limit = (int)($content['limit'] ?? 3);
$days = (int)($content['days'] ?? 365);
$showCancelled = !empty($content['show_cancelled']);
$showLink = !empty($content['show_link']);
$selectedEventIds = array_map('intval', (array)($selectedEventIds ?? []));
$upcomingEvents = CalendarEventService::upcoming([
    'limit' => max(1, min(12, $limit)),
    'days' => max(1, min(730, $days)),
    'show_cancelled' => $showCancelled ? 1 : 0,
], true);
?>
<div class="alert alert-info">
    Seuls les événements du module <strong>Calendar</strong> portant le tag <strong>Événement Vitrine</strong> sont proposés ci-dessous.
    Sélectionnez explicitement ceux à publier : aucun événement n’est ajouté automatiquement. Les choix sont figés à la publication de la page ;
    le contenu de l’événement et son statut restent ensuite résolus en direct.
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

<h4 class="h5">Illustrations et médias des événements (optionnel)</h4>
<p class="text-body-secondary small">
    Choisissez parmi les photos jointes à chaque événement celle à afficher comme illustration, et sa position à gauche ou à droite du texte.
    Vous pouvez aussi afficher les autres photos jointes et les documents joints (PDF, programme, etc.).
    Ces choix s’appliquent dans le bloc Événements après republication de la page. Seuls les événements à venir dans l’horizon ci-dessus sont listés.
</p>

<?php if (empty($upcomingEvents)): ?>
    <p class="text-body-secondary">Aucun événement à venir tagué « Événement Vitrine » pour le moment. Ouvrez un événement dans Calendar et cochez « Événement Vitrine » pour le proposer ici.</p>
<?php else: ?>
    <div class="vt-event-posters">
        <?php foreach ($upcomingEvents as $event): ?>
            <?php
            $eventId = (int)($event['event_id'] ?? 0);
            $rootEventId = (int)($event['root_event_id'] ?? $eventId);
            $posterEntry = $eventId > 0 ? ($eventPosters[$eventId] ?? $eventPosters[$rootEventId] ?? null) : null;
            $candidateImages = is_array($event['candidate_images'] ?? null) ? $event['candidate_images'] : [];
            $candidateDocuments = is_array($event['candidate_documents'] ?? null) ? $event['candidate_documents'] : [];
            $imageCount = count($candidateImages);
            $documentCount = count($candidateDocuments);
            $selectedFileId = (int)($posterEntry['file_id'] ?? 0);
            if ($selectedFileId > 0) {
                $stillAttached = false;
                foreach ($candidateImages as $candidate) {
                    if ((int)($candidate['id'] ?? 0) === $selectedFileId) {
                        $stillAttached = true;
                        break;
                    }
                }
                if (!$stillAttached) {
                    $selectedFileId = 0;
                }
            }
            $selectedPosition = EventPoster::normalizePosition((string)($posterEntry['position'] ?? EventPoster::POSITION_LEFT));
            $showGalleryChecked = (bool)($posterEntry['show_gallery'] ?? false) && $selectedFileId > 0 && $imageCount > 1;
            $showFilesChecked = (bool)($posterEntry['show_files'] ?? false) && $documentCount > 0;
            $eventDate = trim((string)($event['date_label'] ?? ''));
            $eventTime = trim((string)($event['time_label'] ?? ''));
            $eventMeta = implode(' · ', array_filter([$eventDate, $eventTime]));
            ?>
            <div
                class="vt-event-poster-row"
                data-vt-event-row
                data-vt-image-count="<?= $imageCount ?>"
                data-vt-document-count="<?= $documentCount ?>"
            >
                <div class="vt-event-poster-row__info">
                    <?php if ($rootEventId > 0): ?>
                        <label class="d-flex align-items-start gap-2 mb-1" style="cursor:pointer;">
                            <input
                                type="checkbox"
                                class="form-check-input mt-1"
                                name="event_ids[]"
                                value="<?= (int)$rootEventId ?>"
                                data-vt-event-select
                                <?= in_array($rootEventId, $selectedEventIds, true) ? 'checked' : '' ?>
                            >
                            <strong>
                                <?= Html::encode((string)($event['title'] ?? '')) ?>
                                <?php if (!empty($event['cancelled'])): ?>
                                    <span class="badge text-bg-danger ms-1">Annulé</span>
                                <?php endif; ?>
                            </strong>
                        </label>
                    <?php else: ?>
                        <strong><?= Html::encode((string)($event['title'] ?? '')) ?></strong>
                    <?php endif; ?>
                    <?php if ($eventMeta !== ''): ?>
                        <span class="text-body-secondary small d-block"><?= Html::encode($eventMeta) ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($eventId > 0): ?>
                    <div class="vt-event-poster-row__editor">
                        <div class="vt-event-poster-row__media">
                            <div class="vt-event-poster-row__label">Illustration</div>
                            <input type="hidden" name="event_illustrations[<?= $eventId ?>]" value="">

                            <?php if ($imageCount > 0): ?>
                                <div class="vt-event-candidates" role="radiogroup" aria-label="Illustration pour <?= Html::encode((string)($event['title'] ?? '')) ?>">
                                    <label class="vt-event-candidate vt-event-candidate--none">
                                        <input
                                            type="radio"
                                            name="event_illustrations[<?= $eventId ?>]"
                                            value=""
                                            data-vt-event-illustration
                                            <?= $selectedFileId <= 0 ? 'checked' : '' ?>
                                        >
                                        <span>Aucune illustration</span>
                                    </label>
                                    <?php foreach ($candidateImages as $candidate): ?>
                                        <?php $candidateId = (int)($candidate['id'] ?? 0); ?>
                                        <label class="vt-event-candidate">
                                            <input
                                                type="radio"
                                                name="event_illustrations[<?= $eventId ?>]"
                                                value="<?= $candidateId ?>"
                                                data-vt-event-illustration
                                                <?= $selectedFileId === $candidateId ? 'checked' : '' ?>
                                            >
                                            <img src="<?= Html::encode((string)($candidate['thumb'] ?? '')) ?>" alt="" loading="lazy">
                                            <span class="vt-event-candidate__title"><?= Html::encode((string)($candidate['title'] ?? '')) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="vt-event-poster-row__empty-note">Aucune photo jointe à cet événement.</p>
                            <?php endif; ?>

                            <?php if ($documentCount > 0): ?>
                                <div class="vt-event-poster-row__docs">
                                    <strong>Documents joints :</strong>
                                    <?php foreach ($candidateDocuments as $document): ?>
                                        <span class="vt-event-poster-row__doc">
                                            <?= Html::encode((string)($document['title'] ?? '')) ?>
                                            (<?= Html::encode(trim(implode(' · ', array_filter([
                                                (string)($document['type_label'] ?? ''),
                                                (string)($document['size_label'] ?? ''),
                                            ])))) ?>)
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="vt-event-poster-row__side">
                            <div>
                                <label class="form-label small" for="vt-event-position-<?= $eventId ?>">Position de l’illustration</label>
                                <select
                                    class="form-select form-select-sm"
                                    id="vt-event-position-<?= $eventId ?>"
                                    name="event_poster_positions[<?= $eventId ?>]"
                                    data-vt-event-poster-position
                                    <?= $selectedFileId <= 0 ? 'disabled' : '' ?>
                                >
                                    <?php foreach (EventPoster::positionOptions() as $positionKey => $positionLabel): ?>
                                        <option value="<?= Html::encode($positionKey) ?>" <?= $selectedPosition === $positionKey ? 'selected' : '' ?>>
                                            <?= Html::encode($positionLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <input type="hidden" name="event_show_gallery[<?= $eventId ?>]" value="0">
                                <div class="form-check">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        id="vt-event-gallery-<?= $eventId ?>"
                                        name="event_show_gallery[<?= $eventId ?>]"
                                        value="1"
                                        data-vt-event-show-gallery
                                        <?= $showGalleryChecked ? 'checked' : '' ?>
                                        <?= ($selectedFileId <= 0 || $imageCount <= 1) ? 'disabled' : '' ?>
                                    >
                                    <label class="form-check-label small" for="vt-event-gallery-<?= $eventId ?>">
                                        Afficher les autres photos jointes
                                    </label>
                                </div>
                                <div class="form-text">
                                    <?= $imageCount > 1 ? 'Les autres photos seront affichées sous la description.' : 'Aucune autre photo jointe à cet événement.' ?>
                                </div>
                            </div>

                            <div>
                                <input type="hidden" name="event_show_files[<?= $eventId ?>]" value="0">
                                <div class="form-check">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        id="vt-event-files-<?= $eventId ?>"
                                        name="event_show_files[<?= $eventId ?>]"
                                        value="1"
                                        data-vt-event-show-files
                                        <?= $showFilesChecked ? 'checked' : '' ?>
                                        <?= $documentCount <= 0 ? 'disabled' : '' ?>
                                    >
                                    <label class="form-check-label small" for="vt-event-files-<?= $eventId ?>">
                                        Afficher les documents joints
                                    </label>
                                </div>
                                <div class="form-text">
                                    <?= $documentCount > 0 ? 'Les documents seront proposés en téléchargement sous l’événement.' : 'Aucun document joint à cet événement.' ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="mt-4 d-flex flex-wrap gap-2">
    <button type="submit" class="btn btn-primary">Enregistrer le conteneur</button>
    <a class="btn btn-light" href="<?= Html::encode(Url::to(['/vitrine/admin/edit', 'id' => $page->id])) ?>">Annuler</a>
</div>
