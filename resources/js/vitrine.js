(function (window, document) {
    'use strict';

    function bindLiveControl(element, handler) {
        if (!element) {
            return function () {};
        }

        var scheduled = false;
        var lastValue = null;

        function currentValue() {
            if (element.type === 'checkbox' || element.type === 'radio') {
                return element.checked ? '1' : '0';
            }
            return String(element.value || '');
        }

        function run() {
            scheduled = false;
            var value = currentValue();
            if (value === lastValue) {
                return;
            }
            lastValue = value;
            handler();
        }

        function schedule() {
            if (scheduled) {
                return;
            }
            scheduled = true;
            window.setTimeout(run, 0);
        }

        element.addEventListener('input', schedule);
        element.addEventListener('change', schedule);

        return function syncLiveControlValue() {
            lastValue = currentValue();
        };
    }

    function initLightbox() {
        var triggers = Array.prototype.slice.call(document.querySelectorAll('[data-vt-lightbox]'));
        var freshTriggers = triggers.filter(function (trigger) {
            return trigger.dataset.vtLightboxBound !== '1';
        });

        if (!freshTriggers.length) {
            return;
        }

        document.querySelectorAll('dialog.vt-dialog').forEach(function (oldDialog) {
            if (oldDialog.parentNode) {
                oldDialog.parentNode.removeChild(oldDialog);
            }
        });

        var groups = {};
        triggers.forEach(function (trigger) {
            var groupName = trigger.getAttribute('data-vt-lightbox-group') || '';
            if (groupName === '') {
                return;
            }
            if (!groups[groupName]) {
                groups[groupName] = [];
            }
            groups[groupName].push(trigger);
        });

        var dialog = document.createElement('dialog');
        dialog.className = 'vt-dialog';
        dialog.setAttribute('aria-label', 'Photographie agrandie');
        dialog.innerHTML =
            '<div class="vt-dialog__inner">' +
                '<button type="button" class="vt-dialog__close" aria-label="Fermer">&times;</button>' +
                '<span class="vt-dialog__loader" hidden>Chargement…</span>' +
                '<img class="vt-dialog__image" alt="" hidden>' +
                '<button type="button" class="vt-dialog__nav vt-dialog__nav--prev" aria-label="Photo précédente" hidden>&#8249;</button>' +
                '<button type="button" class="vt-dialog__nav vt-dialog__nav--next" aria-label="Photo suivante" hidden>&#8250;</button>' +
                '<div class="vt-dialog__footer" hidden>' +
                    '<span class="vt-dialog__counter" aria-live="polite" hidden></span>' +
                    '<p class="vt-dialog__caption" hidden></p>' +
                '</div>' +
            '</div>';

        document.body.appendChild(dialog);

        var image = dialog.querySelector('.vt-dialog__image');
        var loader = dialog.querySelector('.vt-dialog__loader');
        var caption = dialog.querySelector('.vt-dialog__caption');
        var close = dialog.querySelector('.vt-dialog__close');
        var footer = dialog.querySelector('.vt-dialog__footer');
        var counter = dialog.querySelector('.vt-dialog__counter');
        var prevButton = dialog.querySelector('.vt-dialog__nav--prev');
        var nextButton = dialog.querySelector('.vt-dialog__nav--next');
        var requestId = 0;
        var warmed = {};
        var currentGroup = null;
        var currentIndex = 0;

        function resetLoader() {
            loader.classList.remove('is-error');
            loader.textContent = 'Chargement…';
            loader.hidden = true;
        }

        function warmPhoto(trigger) {
            if (!trigger) {
                return;
            }
            var img = trigger.querySelector('img');
            var full = trigger.getAttribute('data-full') || (img ? img.src : '');
            if (!full || warmed[full]) {
                return;
            }
            warmed[full] = true;
            var preload = new Image();
            preload.src = full;
        }

        function updateChrome() {
            var hasGroup = !!(currentGroup && currentGroup.length > 1);
            prevButton.hidden = !hasGroup;
            nextButton.hidden = !hasGroup;
            counter.hidden = !hasGroup;
            counter.textContent = hasGroup ? (currentIndex + 1) + ' / ' + currentGroup.length : '';
            footer.hidden = !hasGroup && !caption.textContent;
        }

        function setGroup(trigger) {
            var groupName = trigger.getAttribute('data-vt-lightbox-group') || '';
            var group = groupName !== '' ? groups[groupName] : null;

            if (group && group.length > 1) {
                currentGroup = group;
                currentIndex = Math.max(0, group.indexOf(trigger));
            } else {
                currentGroup = null;
                currentIndex = 0;
            }
        }

        function showPhoto(trigger) {
            var img = trigger.querySelector('img');
            var full = trigger.getAttribute('data-full') || (img ? img.src : '');
            var text = trigger.getAttribute('data-caption') || (img ? img.alt : '');
            var alt = img ? img.alt : '';
            var token = ++requestId;

            caption.textContent = text || '';
            caption.hidden = !text;
            updateChrome();

            image.onload = null;
            image.onerror = null;
            image.hidden = true;
            image.removeAttribute('src');
            resetLoader();

            if (typeof dialog.showModal === 'function') {
                if (!dialog.open) {
                    dialog.showModal();
                }
            } else {
                dialog.setAttribute('open', 'open');
            }

            if (currentGroup && currentGroup.length > 1) {
                warmPhoto(currentGroup[(currentIndex + 1) % currentGroup.length]);
                warmPhoto(currentGroup[(currentIndex - 1 + currentGroup.length) % currentGroup.length]);
            }

            if (!full) {
                loader.classList.add('is-error');
                loader.textContent = 'Image indisponible.';
                loader.hidden = false;
                return;
            }

            loader.hidden = false;

            image.onload = function () {
                if (token !== requestId) {
                    return;
                }
                image.hidden = false;
                loader.hidden = true;
            };
            image.onerror = function () {
                if (token !== requestId) {
                    return;
                }
                image.hidden = true;
                loader.classList.add('is-error');
                loader.textContent = 'Image indisponible.';
                loader.hidden = false;
            };
            image.alt = alt;
            image.src = full;
        }

        function openPhoto(trigger) {
            setGroup(trigger);
            showPhoto(trigger);
        }

        function navigatePhoto(delta) {
            if (!currentGroup || currentGroup.length < 2) {
                return;
            }
            currentIndex = (currentIndex + delta + currentGroup.length) % currentGroup.length;
            showPhoto(currentGroup[currentIndex]);
        }

        freshTriggers.forEach(function (trigger) {
            trigger.dataset.vtLightboxBound = '1';
            trigger.addEventListener('click', function () {
                openPhoto(trigger);
            });
            trigger.addEventListener('pointerenter', function () {
                warmPhoto(trigger);
            });
            trigger.addEventListener('pointerdown', function () {
                warmPhoto(trigger);
            });
            trigger.addEventListener('focus', function () {
                warmPhoto(trigger);
            });
        });

        function resetLightbox() {
            requestId++;
            currentGroup = null;
            currentIndex = 0;
            image.onload = null;
            image.onerror = null;
            image.hidden = true;
            image.removeAttribute('src');
            caption.textContent = '';
            caption.hidden = true;
            updateChrome();
            resetLoader();
        }

        prevButton.addEventListener('click', function () {
            navigatePhoto(-1);
        });

        nextButton.addEventListener('click', function () {
            navigatePhoto(1);
        });

        close.addEventListener('click', function () {
            if (typeof dialog.close === 'function' && dialog.open) {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
                resetLightbox();
            }
        });

        dialog.addEventListener('close', resetLightbox);

        dialog.addEventListener('keydown', function (event) {
            if (!currentGroup || currentGroup.length < 2) {
                return;
            }
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                navigatePhoto(-1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                navigatePhoto(1);
            }
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    }

    function askConfirm(message, options) {
        options = options || {};

        return new Promise(function (resolve) {
            var dialog = document.createElement('dialog');
            dialog.className = 'vt-confirm-dialog';
            dialog.setAttribute('aria-labelledby', 'vt-confirm-dialog-title');

            var content = document.createElement('div');
            content.className = 'vt-confirm-dialog__content';

            var title = document.createElement('h2');
            title.className = 'vt-confirm-dialog__title';
            title.id = 'vt-confirm-dialog-title';
            title.textContent = options.title || 'Confirmer l’action';
            content.appendChild(title);

            var text = document.createElement('p');
            text.className = 'vt-confirm-dialog__message';
            text.textContent = message;
            content.appendChild(text);

            var actions = document.createElement('div');
            actions.className = 'vt-confirm-dialog__actions';

            var cancel = null;
            if (!options.singleButton) {
                cancel = document.createElement('button');
                cancel.type = 'button';
                cancel.className = 'btn btn-light';
                cancel.textContent = options.cancelText || 'Annuler';
                actions.appendChild(cancel);
            }

            var ok = document.createElement('button');
            ok.type = 'button';
            ok.className = 'btn btn-primary';
            ok.textContent = options.confirmText || 'Confirmer';
            actions.appendChild(ok);

            content.appendChild(actions);
            dialog.appendChild(content);

            var settled = false;

            function finish(result) {
                if (settled) {
                    return;
                }
                settled = true;

                if (dialog.parentNode) {
                    dialog.parentNode.removeChild(dialog);
                }
                resolve(result);
            }

            if (cancel) {
                cancel.addEventListener('click', function () {
                    finish(false);
                });
            }
            ok.addEventListener('click', function () {
                finish(true);
            });
            dialog.addEventListener('cancel', function (event) {
                event.preventDefault();
                finish(options.singleButton ? true : false);
            });
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    finish(options.singleButton ? true : false);
                }
            });

            document.body.appendChild(dialog);

            if (typeof dialog.showModal === 'function') {
                try {
                    dialog.showModal();
                } catch (exception) {
                    dialog.setAttribute('open', 'open');
                }
            } else {
                dialog.setAttribute('open', 'open');
            }

            var focusTarget = cancel || ok;
            try {
                focusTarget.focus({ preventScroll: true });
            } catch (exception) {
                focusTarget.focus();
            }
        });
    }

    function askAlert(message) {
        return askConfirm(message, {
            title: 'Information',
            confirmText: 'OK',
            singleButton: true
        });
    }

    function initConfirmForms() {
        document.querySelectorAll('form[data-vt-confirm]').forEach(function (form) {
            if (form.dataset.vtConfirmBound === '1') {
                return;
            }
            form.dataset.vtConfirmBound = '1';

            form.addEventListener('submit', function (event) {
                if (form.dataset.vtConfirmConfirmed === '1') {
                    delete form.dataset.vtConfirmConfirmed;
                    return;
                }

                event.preventDefault();
                var message = form.getAttribute('data-vt-confirm') || 'Confirmer cette action ?';

                askConfirm(message).then(function (confirmed) {
                    if (!confirmed) {
                        return;
                    }

                    form.dataset.vtConfirmConfirmed = '1';
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        HTMLFormElement.prototype.submit.call(form);
                    }
                });
            });
        });
    }

    function requestRowEventPreview(row) {
        if (!row) {
            return Promise.resolve();
        }
        var eventId = row.getAttribute('data-vt-event-id') || '';
        var preview = row.querySelector('[data-vt-event-preview]');
        var posters = row.closest('[data-vt-event-posters]');
        var previewUrl = posters ? (posters.getAttribute('data-vt-event-preview-url') || '') : '';
        if (!preview || !previewUrl || !eventId) {
            return Promise.resolve();
        }
        var form = row.closest('form');
        var body = new URLSearchParams();
        var csrf = form ? form.querySelector('input[name^="_csrf"]') : null;
        if (csrf) {
            body.append(csrf.name, csrf.value);
        }
        var presentationSelect = row.querySelector('[data-vt-event-presentation]');
        var textSideSelect = row.querySelector('[name^="event_text_sides["]');
        var textWidthInput = row.querySelector('[name^="event_text_widths["]');
        var positionSelect = row.querySelector('[data-vt-event-poster-position]');
        var illustration = row.querySelector('[data-vt-event-illustration]:checked');
        var gallery = row.querySelector('[data-vt-event-show-gallery]');
        var files = row.querySelector('[data-vt-event-show-files]');
        var showLink = document.getElementById('vt-events-show-link');

        body.append('presentation', presentationSelect ? presentationSelect.value : 'classic');
        body.append('text_side', textSideSelect ? textSideSelect.value : 'left');
        body.append('text_width', textWidthInput ? textWidthInput.value : '40');
        body.append('position', positionSelect ? positionSelect.value : 'left');
        body.append('illustration_file_id', illustration ? illustration.value : '');
        body.append('show_gallery', gallery && gallery.checked && !gallery.disabled ? '1' : '0');
        body.append('show_files', files && files.checked && !files.disabled ? '1' : '0');
        body.append('show_link', showLink && showLink.checked ? '1' : '0');
        row.querySelectorAll('[name^="event_presentation_options["]').forEach(function (input) {
            body.append(input.name, input.value);
        });

        var requestId = (row._vtPreviewRequestId || 0) + 1;
        row._vtPreviewRequestId = requestId;
        var requestUrl = previewUrl + (previewUrl.indexOf('?') === -1 ? '?' : '&') + 'id=' + encodeURIComponent(eventId);
        preview.classList.add('is-loading');

        return fetch(requestUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: body.toString()
        }).then(function (response) {
            return response.json();
        }).then(function (payload) {
            if (row._vtPreviewRequestId !== requestId || !payload || !payload.success || typeof payload.html !== 'string') {
                return;
            }
            preview.innerHTML = payload.html;
            initViewers(preview);
            initStacks(preview);
            initBooks(preview);
        }).catch(function () {
        }).finally(function () {
            if (row._vtPreviewRequestId === requestId) {
                preview.classList.remove('is-loading');
            }
        });
    }

    function applyEventStatus(payload) {
        if (!payload || !payload.success) {
            return;
        }
        var events = Array.isArray(payload.events) ? payload.events : [];
        var byId = {};
        events.forEach(function (item) {
            byId[String(item.event_id)] = item;
        });
        document.querySelectorAll('[data-vt-event-history-row]').forEach(function (row) {
            var id = row.getAttribute('data-vt-event-id') || '';
            var data = byId[id];
            if (!data) {
                return;
            }
            if (typeof data.row_class === 'string' && data.row_class !== '') {
                row.className = data.row_class + (row.classList.contains('vt-row-panel--view') ? ' vt-row-panel--view' : '');
            }
            var titleEl = row.querySelector('[data-vt-history-title-text]');
            if (titleEl) {
                titleEl.textContent = data.title || '';
            }
            var metaEl = row.querySelector('[data-vt-history-meta]');
            if (metaEl) {
                metaEl.textContent = data.date_line || '';
                metaEl.hidden = !data.date_line;
            }
            var datesEl = row.querySelector('[data-vt-history-dates]');
            if (datesEl) {
                datesEl.textContent = data.dates || '';
                datesEl.hidden = !data.dates;
            }
            var badgesEl = row.querySelector('[data-vt-history-badges]');
            if (badgesEl) {
                badgesEl.textContent = '';
                (Array.isArray(data.badges) ? data.badges : []).forEach(function (badge) {
                    var span = document.createElement('span');
                    span.className = 'badge ms-1 ' + (badge.class || '');
                    span.textContent = badge.text || '';
                    badgesEl.appendChild(span);
                });
            }
            var thumbEl = row.querySelector('[data-vt-history-thumb]');
            if (thumbEl) {
                var img = thumbEl.querySelector('img');
                if (data.thumb) {
                    if (!img) {
                        img = document.createElement('img');
                        img.alt = '';
                        img.loading = 'lazy';
                        thumbEl.appendChild(img);
                    }
                    if (img.getAttribute('src') !== data.thumb) {
                        img.src = data.thumb;
                    }
                } else if (img && img.parentNode) {
                    img.parentNode.removeChild(img);
                }
            }
            var previousChangedAt = row.getAttribute('data-vt-changed-at') || '';
            var nextChangedAt = data.changed_at || '';
            row.setAttribute('data-vt-changed-at', nextChangedAt);
            var details = row.querySelector('.vt-event-history-row__details');
            var innerRow = details ? details.querySelector('[data-vt-event-row]') : null;
            if (innerRow && ((details && !details.hidden) || previousChangedAt !== nextChangedAt)) {
                requestRowEventPreview(innerRow);
            }
        });
    }

    function initEventStatusAutoRefresh() {
        if (window.vtEventStatusTimer) {
            window.clearInterval(window.vtEventStatusTimer);
            window.vtEventStatusTimer = null;
        }
        window.vtEventStatusPoll = null;

        var container = document.querySelector('[data-vt-event-posters][data-vt-event-status-url]');
        if (!container) {
            return;
        }
        var url = container.getAttribute('data-vt-event-status-url');
        if (!url) {
            return;
        }
        var inFlight = false;

        function poll() {
            if (document.visibilityState === 'hidden' || inFlight) {
                return;
            }
            inFlight = true;
            fetch(url, {
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(function (response) {
                return response.json();
            }).then(function (payload) {
                applyEventStatus(payload);
            }).catch(function () {
            }).finally(function () {
                inFlight = false;
            });
        }

        window.vtEventStatusPoll = poll;
        window.vtEventStatusTimer = window.setInterval(poll, 30000);

        if (window.vtEventStatusListenersBound !== true) {
            window.vtEventStatusListenersBound = true;
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden && typeof window.vtEventStatusPoll === 'function') {
                    window.vtEventStatusPoll();
                }
            });
            window.addEventListener('focus', function () {
                if (typeof window.vtEventStatusPoll === 'function') {
                    window.vtEventStatusPoll();
                }
            });
        }
    }

    function applyHistoryPanelState(row, details, mode, toggleSelector) {
        var open = mode === 'view' || mode === 'edit';
        details.hidden = !open;
        details.inert = open && mode === 'view';
        if (open) {
            row.setAttribute('data-vt-panel-mode', mode);
        } else {
            row.removeAttribute('data-vt-panel-mode');
            details.inert = false;
        }
        row.classList.toggle('vt-row-panel--view', open && mode === 'view');
        row.querySelectorAll(toggleSelector).forEach(function (button) {
            var active = open && (button.getAttribute('data-mode') || '') === mode;
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            button.classList.toggle('btn-primary', active);
            button.classList.toggle('btn-light', !active);
        });
    }

    function installEventBuilderDelegation() {
        if (window.vtEventBuilderDelegated === true) {
            return;
        }
        window.vtEventBuilderDelegated = true;

        document.addEventListener('click', function (event) {
            var target = event.target;
            if (!target || typeof target.closest !== 'function') {
                return;
            }

            var confirmButton = target.closest('[data-vt-confirm-click]');
            if (confirmButton) {
                if (confirmButton.dataset.vtConfirmClickConfirmed === '1') {
                    delete confirmButton.dataset.vtConfirmClickConfirmed;
                    return;
                }
                event.preventDefault();
                var message = confirmButton.getAttribute('data-vt-confirm-click') || 'Confirmer cette action ?';
                askConfirm(message, {
                    confirmText: confirmButton.getAttribute('data-vt-confirm-button') || 'Confirmer'
                }).then(function (confirmed) {
                    if (!confirmed) {
                        return;
                    }
                    var form = confirmButton.form || confirmButton.closest('form');
                    if (!form) {
                        return;
                    }
                    confirmButton.dataset.vtConfirmClickConfirmed = '1';
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit(confirmButton);
                    } else {
                        confirmButton.click();
                    }
                });
                return;
            }

            var toggle = target.closest('[data-vt-history-toggle]');
            if (toggle) {
                var row = toggle.closest('[data-vt-event-history-row]');
                var detailsId = toggle.getAttribute('aria-controls');
                var details = detailsId
                    ? document.getElementById(detailsId)
                    : (row ? row.querySelector('.vt-event-history-row__details') : null);
                if (!details || !row) {
                    return;
                }
                var mode = toggle.getAttribute('data-mode') || 'edit';
                var currentMode = row.getAttribute('data-vt-panel-mode') || '';
                var nextMode = currentMode === mode ? 'closed' : mode;
                applyHistoryPanelState(row, details, nextMode, '[data-vt-history-toggle]');
                if (nextMode !== 'closed') {
                    var innerRow = details.querySelector('[data-vt-event-row]');
                    if (innerRow) {
                        requestRowEventPreview(innerRow);
                    }
                }
            }
        });
    }

    function installPostTagDelegation() {
        if (window.vtPostTagDelegated === true) {
            return;
        }
        window.vtPostTagDelegated = true;

        document.addEventListener('change', function (event) {
            var input = event.target;
            if (!input || !input.matches || !input.matches('[data-vt-post-edit-tag]')) {
                return;
            }

            var field = input.closest('[data-vt-post-vitrine-edit]');
            if (!field) {
                return;
            }

            var wasTagged = input.getAttribute('data-tagged') === '1';
            var nextTagged = input.checked;
            if (nextTagged === wasTagged) {
                return;
            }

            var message = nextTagged
                ? (input.getAttribute('data-publish-confirm') || 'Publier cet article sur la Vitrine ?')
                : (input.getAttribute('data-remove-confirm') || 'Retirer cet article de la Vitrine ?');

            askConfirm(message, {
                title: nextTagged ? 'Publier sur la Vitrine' : 'Retirer de la Vitrine',
                confirmText: nextTagged ? 'Publier' : 'Retirer'
            }).then(function (confirmed) {
                if (!confirmed) {
                    input.checked = wasTagged;
                    return;
                }

                var url = field.getAttribute('data-tag-url') || '';
                var postId = field.getAttribute('data-post-id') || '';
                if (!url || !postId) {
                    input.checked = wasTagged;
                    return;
                }

                var form = field.closest('form');
                var csrf = form ? form.querySelector('input[name^="_csrf"]') : null;
                var body = new URLSearchParams();
                if (csrf) {
                    body.append(csrf.name, csrf.value);
                }
                body.append('post_id', postId);
                body.append('tagged', nextTagged ? '1' : '0');

                var feedback = field.querySelector('[data-vt-post-edit-feedback]');
                if (feedback) {
                    feedback.textContent = '';
                }
                input.disabled = true;
                field.classList.add('is-busy');

                fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                    },
                    body: body.toString()
                }).then(function (response) {
                    return response.json();
                }).then(function (payload) {
                    if (payload && payload.success) {
                        if (typeof payload.editHtml === 'string' && payload.editHtml !== '') {
                            var temp = document.createElement('div');
                            temp.innerHTML = payload.editHtml;
                            var next = temp.firstElementChild;
                            if (next && field.parentNode) {
                                field.parentNode.replaceChild(next, field);
                                return;
                            }
                        }
                        input.disabled = false;
                        field.classList.remove('is-busy');
                        input.checked = !!payload.tagged;
                        input.setAttribute('data-tagged', payload.tagged ? '1' : '0');
                        return;
                    }

                    input.disabled = false;
                    field.classList.remove('is-busy');
                    input.checked = wasTagged;
                    if (feedback) {
                        feedback.textContent = (payload && payload.message) || 'Action impossible.';
                    }
                }).catch(function () {
                    input.disabled = false;
                    field.classList.remove('is-busy');
                    input.checked = wasTagged;
                    if (feedback) {
                        feedback.textContent = 'Action impossible. Vérifiez votre connexion et réessayez.';
                    }
                });
            });
        });
    }

    function requestPostRowPreview(row) {
        if (!row) {
            return Promise.resolve();
        }
        var postId = row.getAttribute('data-post-id') || '';
        var preview = row.querySelector('[data-vt-post-preview]');
        var host = row.closest('[data-vt-post-rows]');
        var url = host ? (host.getAttribute('data-vt-post-preview-url') || '') : '';
        if (!preview || !url || !postId) {
            return Promise.resolve();
        }

        var body = new URLSearchParams();
        var form = row.closest('form');
        var csrf = form ? form.querySelector('input[name^="_csrf"]') : null;
        if (csrf) {
            body.append(csrf.name, csrf.value);
        }
        row.querySelectorAll('input[name^="post_meta["], select[name^="post_meta["], textarea[name^="post_meta["]').forEach(function (field) {
            if (!field.name || field.disabled) {
                return;
            }
            if ((field.type === 'checkbox' || field.type === 'radio') && !field.checked) {
                return;
            }
            body.append(field.name, field.value);
        });

        var requestId = (row._vtPostPreviewRequestId || 0) + 1;
        row._vtPostPreviewRequestId = requestId;
        var requestUrl = url + (url.indexOf('?') === -1 ? '?' : '&') + 'id=' + encodeURIComponent(postId);
        preview.classList.add('is-loading');

        return fetch(requestUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: body.toString()
        }).then(function (response) {
            return response.json();
        }).then(function (payload) {
            if (row._vtPostPreviewRequestId !== requestId || !payload || !payload.success || typeof payload.html !== 'string') {
                return;
            }
            preview.innerHTML = payload.html;
            initViewers(preview);
            initStacks(preview);
            initBooks(preview);
        }).catch(function () {
        }).finally(function () {
            if (row._vtPostPreviewRequestId === requestId) {
                preview.classList.remove('is-loading');
            }
        });
    }

    function schedulePostRowPreview(row) {
        if (!row) {
            return;
        }
        window.clearTimeout(row._vtPostPreviewTimer);
        row._vtPostPreviewTimer = window.setTimeout(function () {
            requestPostRowPreview(row);
        }, 150);
    }

    function installPostJournalControls() {
        if (window.vtPostJournalBound === true) {
            return;
        }
        window.vtPostJournalBound = true;

        document.addEventListener('click', function (event) {
            var target = event.target;
            if (!target || typeof target.closest !== 'function') {
                return;
            }

            var untag = target.closest('[data-vt-post-untag]');
            if (untag) {
                event.preventDefault();
                var untagRow = untag.closest('[data-vt-post-row]');
                if (!untagRow || untag.dataset.vtBusy === '1') {
                    return;
                }
                var confirmMessage = untag.getAttribute('data-vt-tag-confirm') || 'Retirer cet article de la Vitrine ?';
                var confirmTitle = untag.getAttribute('data-vt-tag-confirm-title') || 'Retirer';
                askConfirm(confirmMessage, {
                    title: confirmTitle,
                    confirmText: 'Retirer'
                }).then(function (confirmed) {
                    if (!confirmed || !untagRow) {
                        return;
                    }
                    var url = untag.getAttribute('data-tag-url') || '';
                    var postId = untag.getAttribute('data-post-id') || '';
                    if (!url || !postId) {
                        return;
                    }
                    var form = untagRow.closest('form');
                    var csrf = form ? form.querySelector('input[name^="_csrf"]') : null;
                    var body = new URLSearchParams();
                    if (csrf) {
                        body.append(csrf.name, csrf.value);
                    }
                    body.append('post_id', postId);
                    body.append('tagged', '0');
                    untag.dataset.vtBusy = '1';
                    untag.disabled = true;
                    fetch(url, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: body.toString()
                    }).then(function (response) {
                        return response.json();
                    }).then(function (payload) {
                        if (!payload || !payload.success) {
                            untag.disabled = false;
                            delete untag.dataset.vtBusy;
                            askAlert((payload && payload.message) || 'Action impossible.');
                            return;
                        }
                        if (untagRow.parentNode) {
                            untagRow.parentNode.removeChild(untagRow);
                        }
                        var remaining = document.querySelectorAll('[data-vt-post-row]').length;
                        var countEl = document.querySelector('[data-vt-blog-count]');
                        if (countEl) {
                            countEl.textContent = String(remaining);
                        }
                        var emptyEl = document.querySelector('[data-vt-blog-empty]');
                        if (emptyEl) {
                            emptyEl.hidden = remaining > 0;
                        }
                    }).catch(function () {
                        untag.disabled = false;
                        delete untag.dataset.vtBusy;
                        askAlert('Action impossible. Vérifiez votre connexion et réessayez.');
                    });
                });
                return;
            }

            var toggle = target.closest('[data-vt-article-toggle]');
            if (!toggle) {
                return;
            }
            var row = toggle.closest('[data-vt-post-row]');
            var detailsId = toggle.getAttribute('aria-controls');
            var details = detailsId
                ? document.getElementById(detailsId)
                : (row ? row.querySelector('.vt-post-row__details') : null);
            if (!details || !row) {
                return;
            }
            var mode = toggle.getAttribute('data-mode') || 'edit';
            var currentMode = row.getAttribute('data-vt-panel-mode') || '';
            var nextMode = currentMode === mode ? 'closed' : mode;
            applyHistoryPanelState(row, details, nextMode, '[data-vt-article-toggle]');
            if (nextMode !== 'closed') {
                requestPostRowPreview(row);
            }
        });

        document.addEventListener('change', function (event) {
            var target = event.target;
            if (!target || typeof target.closest !== 'function') {
                return;
            }
            var row = target.closest('[data-vt-post-row]');
            if (!row) {
                return;
            }
            if (target.matches('[data-vt-article-illustration]')) {
                var checked = row.querySelector('[data-vt-article-illustration]:checked');
                var hasIllustration = !!(checked && checked.value);
                var gallery = row.querySelector('[data-vt-article-show-gallery]');
                var imageCount = parseInt(row.getAttribute('data-vt-image-count') || '0', 10);
                if (gallery) {
                    var enabled = hasIllustration && imageCount > 1;
                    gallery.disabled = !enabled;
                    if (!enabled) {
                        gallery.checked = false;
                    }
                }
            }
            schedulePostRowPreview(row);
        });

        document.addEventListener('input', function (event) {
            var target = event.target;
            if (!target || typeof target.closest !== 'function') {
                return;
            }
            var row = target.closest('[data-vt-post-row]');
            if (row) {
                schedulePostRowPreview(row);
            }
        });
    }

    function installSourceModalControls() {
        if (window.vtSourceModalBound === true) {
            return;
        }
        window.vtSourceModalBound = true;

        document.addEventListener('click', function (event) {
            var button = event.target && typeof event.target.closest === 'function'
                ? event.target.closest('[data-vt-source-modal]')
                : null;
            if (!button) {
                return;
            }
            event.preventDefault();
            var url = button.getAttribute('data-url') || '';
            if (!url) {
                return;
            }
            var title = button.getAttribute('data-title') || 'Aperçu';
            var row = button.closest('[data-vt-post-row], [data-vt-event-history-row]');

            var existing = document.querySelector('dialog.vt-source-modal');
            if (existing && existing.parentNode) {
                existing.parentNode.removeChild(existing);
            }

            var dialog = document.createElement('dialog');
            dialog.className = 'vt-source-modal';
            dialog.setAttribute('aria-labelledby', 'vt-source-modal-title');

            var content = document.createElement('div');
            content.className = 'vt-source-modal__content';

            var head = document.createElement('div');
            head.className = 'vt-source-modal__head';
            var heading = document.createElement('h2');
            heading.className = 'vt-source-modal__title';
            heading.id = 'vt-source-modal-title';
            heading.textContent = title;
            var closeButton = document.createElement('button');
            closeButton.type = 'button';
            closeButton.className = 'btn btn-sm btn-light';
            closeButton.textContent = 'Fermer';
            head.appendChild(heading);
            head.appendChild(closeButton);

            var body = document.createElement('div');
            body.className = 'vt-source-modal__body';
            var iframe = document.createElement('iframe');
            iframe.className = 'vt-source-modal__frame';
            iframe.src = url;
            iframe.title = title;
            body.appendChild(iframe);

            var foot = document.createElement('div');
            foot.className = 'vt-source-modal__foot';
            var note = document.createElement('span');
            note.textContent = 'Les modifications de texte sont reprises dans l’aperçu à la fermeture. Pour les photos jointes, rechargez le constructeur.';
            var reloadButton = document.createElement('button');
            reloadButton.type = 'button';
            reloadButton.className = 'btn btn-sm btn-light';
            reloadButton.textContent = 'Recharger le constructeur';
            reloadButton.addEventListener('click', function () {
                window.location.reload();
            });
            foot.appendChild(note);
            foot.appendChild(reloadButton);

            content.appendChild(head);
            content.appendChild(body);
            content.appendChild(foot);
            dialog.appendChild(content);
            document.body.appendChild(dialog);

            var closed = false;
            function closeModal() {
                if (closed) {
                    return;
                }
                closed = true;
                if (dialog.parentNode) {
                    dialog.parentNode.removeChild(dialog);
                }
                if (row) {
                    if (row.matches('[data-vt-post-row]')) {
                        requestPostRowPreview(row);
                    } else {
                        var details = row.querySelector('.vt-event-history-row__details');
                        var inner = details ? details.querySelector('[data-vt-event-row]') : null;
                        if (inner) {
                            requestRowEventPreview(inner);
                        }
                    }
                }
            }

            closeButton.addEventListener('click', closeModal);
            dialog.addEventListener('cancel', function (event) {
                event.preventDefault();
                closeModal();
            });
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    closeModal();
                }
            });

            if (typeof dialog.showModal === 'function') {
                try {
                    dialog.showModal();
                } catch (exception) {
                    dialog.setAttribute('open', 'open');
                }
            } else {
                dialog.setAttribute('open', 'open');
            }
        });
    }

    function initSortableTables() {
        if (!window.GalleryPlus || !window.GalleryPlus.Sortable) {
            return;
        }

        function bindTable(containerSelector, rowSelector, handleSelector, idAttr) {
            document.querySelectorAll(containerSelector).forEach(function (body) {
                var tbody = body.tagName === 'TBODY' ? body : body.querySelector('tbody');

                if (!tbody) {
                    return;
                }

                var url = body.getAttribute('data-vt-reorder-url') || '';
                var csrfToken = body.getAttribute('data-vt-csrf') || '';
                var csrfParam = body.getAttribute('data-vt-csrf-param') || '_csrf';

                if (!url || tbody.dataset.vtSortableBound === '1') {
                    return;
                }
                tbody.dataset.vtSortableBound = '1';

                var saving = false;

                function persist() {
                    if (saving) {
                        return;
                    }

                    saving = true;
                    var status = document.querySelector('[data-vt-sort-status]');
                    if (status) {
                        status.hidden = false;
                    }

                    var ids = Array.prototype.slice.call(tbody.querySelectorAll(rowSelector)).map(function (row) {
                        return row.getAttribute(idAttr);
                    });
                    var params = new URLSearchParams();
                    params.append(csrfParam, csrfToken);
                    ids.forEach(function (id) {
                        params.append('order[]', id);
                    });

                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin',
                        body: params.toString()
                    }).then(function (response) {
                        return response.json().then(function (data) {
                            return { ok: response.ok, data: data };
                        });
                    }).then(function (result) {
                        if (!result.ok || !result.data || !result.data.success) {
                            throw new Error((result.data && result.data.message) || 'Erreur');
                        }
                    }).catch(function () {
                        askAlert('Impossible d’enregistrer l’ordre. La liste va être rechargée.')
                            .then(function () {
                                window.location.reload();
                            });
                    }).finally(function () {
                        saving = false;
                        if (status) {
                            status.hidden = true;
                        }
                    });
                }

                window.GalleryPlus.Sortable.init({
                    container: tbody,
                    itemSelector: rowSelector,
                    handleSelector: handleSelector,
                    axis: 'y',
                    visual: 'lines',
                    liveReorder: false,
                    autoScroll: true,
                    onReorder: persist
                });
            });
        }

        bindTable('[data-vt-sortable-pages]', 'tr[data-vt-page-id]', '[data-vt-page-drag-handle]', 'data-vt-page-id');
        bindTable('[data-vt-sortable-members]', 'tr[data-vt-member-id]', '[data-vt-member-drag-handle]', 'data-vt-member-id');
    }

    function initColorFields() {
        var fields = document.querySelectorAll('[data-vt-color-field]');

        if (!fields.length) {
            return;
        }

        function normalizeHex(value) {
            value = String(value || '').trim().toLowerCase();

            if (/^[0-9a-f]{6}$/.test(value)) {
                value = '#' + value;
            }

            return /^#[0-9a-f]{6}$/.test(value) ? value : null;
        }

        function brightTextColor(hex) {
            var r = parseInt(hex.slice(1, 3), 16);
            var g = parseInt(hex.slice(3, 5), 16);
            var b = parseInt(hex.slice(5, 7), 16);

            return (0.2126 * r + 0.7152 * g + 0.0722 * b) > 145 ? '#111111' : '#ffffff';
        }

        function relativeLuminance(hex) {
            function channel(offset) {
                var value = parseInt(hex.slice(offset, offset + 2), 16) / 255;

                return value <= 0.03928
                    ? value / 12.92
                    : Math.pow((value + 0.055) / 1.055, 2.4);
            }

            return 0.2126 * channel(1) + 0.7152 * channel(3) + 0.0722 * channel(5);
        }

        function contrastRatio(a, b) {
            var l1 = relativeLuminance(a);
            var l2 = relativeLuminance(b);
            var lighter = Math.max(l1, l2);
            var darker = Math.min(l1, l2);

            return (lighter + 0.05) / (darker + 0.05);
        }

        fields.forEach(function (field) {
            if (field.dataset.vtColorInitialized === '1') {
                return;
            }
            field.dataset.vtColorInitialized = '1';

            var text = field.querySelector('[data-vt-color-text]');
            var picker = field.querySelector('[data-vt-color-input]');
            var preview = field.querySelector('[data-vt-color-preview]');
            var swatches = Array.prototype.slice.call(field.querySelectorAll('[data-vt-color-swatch]'));
            var clear = field.querySelector('[data-vt-color-clear]');

            if (!text) {
                return;
            }

            function update() {
                var hex = normalizeHex(text.value);

                swatches.forEach(function (swatch) {
                    swatch.classList.toggle(
                        'is-active',
                        hex !== null && swatch.getAttribute('data-vt-color-swatch') === hex
                    );
                });

                if (hex === null) {
                    if (preview) {
                        preview.classList.remove('has-color');
                        preview.style.backgroundColor = '';
                        preview.style.color = '';
                        preview.textContent = 'Aucune couleur de fond (fond par défaut de la vitrine).';
                    }
                    return;
                }

                if (picker) {
                    picker.value = hex;
                }

                if (preview) {
                    var textColor = brightTextColor(hex);
                    preview.classList.add('has-color');
                    preview.style.backgroundColor = hex;
                    preview.style.color = textColor;
                    preview.textContent = 'Aperçu du texte sur ce fond — contraste '
                        + contrastRatio(hex, textColor).toFixed(1) + ':1';
                }
            }

            if (picker) {
                picker.addEventListener('input', function () {
                    text.value = picker.value;
                    update();
                });
            }

            text.addEventListener('input', update);

            swatches.forEach(function (swatch) {
                swatch.addEventListener('click', function () {
                    text.value = swatch.getAttribute('data-vt-color-swatch') || '';
                    update();
                    text.focus();
                });
            });

            if (clear) {
                clear.addEventListener('click', function () {
                    text.value = '';
                    update();
                    text.focus();
                });
            }

            update();
        });
    }

    function initMemberVeils() {
        var blocks = document.querySelectorAll('[data-vt-veil="1"]');

        if (!blocks.length || !window.IntersectionObserver) {
            return;
        }

        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }

                var block = entry.target;
                observer.unobserve(block);
                block.classList.add('is-veil-revealed');

                window.setTimeout(function () {
                    block.classList.remove('is-veil-pending', 'is-veil-revealed');
                }, 950);
            });
        }, { threshold: 0.12 });

        blocks.forEach(function (block) {
            if (block.dataset.vtVeilInitialized === '1') {
                return;
            }
            block.dataset.vtVeilInitialized = '1';
            block.classList.add('is-veil-pending');
            observer.observe(block);
        });
    }

    function initCarousels() {
        document.querySelectorAll('[data-vt-carousel]').forEach(function (shell) {
            if (shell.dataset.vtCarouselInitialized === '1') {
                return;
            }
            shell.dataset.vtCarouselInitialized = '1';

            var track = shell.querySelector('.vt-carousel-track');
            var prev = shell.querySelector('[data-vt-carousel-prev]');
            var next = shell.querySelector('[data-vt-carousel-next]');

            if (!track) {
                return;
            }

            function update() {
                var maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);

                if (prev) {
                    prev.disabled = track.scrollLeft <= 2;
                }

                if (next) {
                    next.disabled = track.scrollLeft >= maxScroll - 2;
                }
            }

            function scrollByPage(direction) {
                track.scrollBy({
                    left: direction * Math.max(220, track.clientWidth * 0.8),
                    behavior: 'smooth'
                });
            }

            if (prev) {
                prev.addEventListener('click', function () {
                    scrollByPage(-1);
                });
            }

            if (next) {
                next.addEventListener('click', function () {
                    scrollByPage(1);
                });
            }

            track.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update);
            update();
        });
    }

    function initDurationInputs() {
        document.querySelectorAll('[data-vt-duration-input]').forEach(function (input) {
            if (input.dataset.vtDurationInitialized === '1') {
                return;
            }
            input.dataset.vtDurationInitialized = '1';

            var scope = input.closest('.vt-vellum-duration') || document;
            var output = scope.querySelector('[data-vt-duration-output]');

            if (!output) {
                return;
            }

            function update() {
                var ms = parseInt(input.value, 10) || 1100;

                output.textContent = (ms / 1000).toFixed(1).replace('.', ',') + ' s';
            }

            input.addEventListener('input', update);
            update();
        });
    }

    function initVellumSeries() {
        var rows = document.querySelectorAll('[data-vt-vellum]');

        if (!rows.length || !window.matchMedia) {
            return;
        }

        if (!window.matchMedia('(hover: hover)').matches) {
            return;
        }

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        rows.forEach(function (row) {
            if (row.dataset.vtVellumInitialized === '1') {
                return;
            }
            row.dataset.vtVellumInitialized = '1';

            var photos = Array.prototype.slice.call(row.querySelectorAll('.vt-photo--vellum'));

            if (!photos.length) {
                return;
            }

            function reveal(photo) {
                photo.classList.add('is-revealed');
            }

            function reset() {
                photos.forEach(function (photo) {
                    photo.classList.remove('is-revealed');
                });
            }

            photos.forEach(function (photo) {
                photo.addEventListener('mouseenter', function () {
                    reveal(photo);
                });

                photo.addEventListener('focus', function () {
                    reveal(photo);
                });
            });

            row.addEventListener('mouseleave', reset);
            row.addEventListener('focusout', function (event) {
                if (!row.contains(event.relatedTarget)) {
                    reset();
                }
            });

            row.classList.add('is-vellum-ready');
        });
    }

    var memberDialogState = null;

    function initMemberDialogs() {
        var dialogs = Array.prototype.slice.call(document.querySelectorAll('[data-vt-series-dialog]'));

        if (!dialogs.length) {
            memberDialogState = null;
            return;
        }

        var root = document.querySelector('[data-vt-member-page]');
        var baseUrl = root ? (root.getAttribute('data-vt-member-url') || window.location.pathname) : window.location.pathname;
        var canModal = typeof HTMLDialogElement !== 'undefined' && typeof HTMLDialogElement.prototype.showModal === 'function';
        var byKey = {};

        dialogs.forEach(function (dialog) {
            byKey[dialog.getAttribute('data-series-key') || ''] = dialog;
        });

        function anyOpen() {
            return dialogs.some(function (dialog) {
                return dialog.open || dialog.hasAttribute('open');
            });
        }

        function markOpen(open) {
            document.documentElement.classList.toggle('vt-dialog-open', open);
        }

        function urlForKey(key) {
            return key ? baseUrl + '?serie=' + encodeURIComponent(key) : baseUrl;
        }

        function closeDialogElement(dialog) {
            if (!dialog) {
                return;
            }

            if (typeof dialog.close === 'function' && dialog.open) {
                try {
                    dialog.close();
                } catch (error) {
                    dialog.removeAttribute('open');
                }
            } else {
                dialog.removeAttribute('open');
            }
        }

        function closeAll(except) {
            dialogs.forEach(function (dialog) {
                if (dialog !== except) {
                    closeDialogElement(dialog);
                }
            });
        }

        function openDialog(dialog, historyMode, key) {
            if (!dialog) {
                return;
            }

            closeAll(dialog);

            if (canModal) {
                if (dialog.open) {
                    try {
                        dialog.close();
                    } catch (error) {
                        dialog.removeAttribute('open');
                    }
                }
                try {
                    dialog.showModal();
                } catch (error) {
                    dialog.setAttribute('open', 'open');
                }
            } else {
                dialog.setAttribute('open', 'open');
            }

            markOpen(true);

            if (historyMode === 'push') {
                history.pushState({ vtSerie: key }, '', urlForKey(key));
            } else if (historyMode === 'replace') {
                var state = history.state || {};
                history.replaceState({ vtSerie: key, vtDirect: !!state.vtDirect }, '', urlForKey(key));
            }
        }

        function closeFromUser() {
            var state = history.state || {};

            dialogs.forEach(function (dialog) {
                closeDialogElement(dialog);
            });
            markOpen(false);

            if (state.vtSerie && !state.vtDirect) {
                history.back();
            } else {
                history.replaceState({}, '', baseUrl);
            }
        }

        dialogs.forEach(function (dialog) {
            var isInitiallyOpen = dialog.open || dialog.hasAttribute('open');
            if (isInitiallyOpen) {
                var initialKey = dialog.getAttribute('data-series-key') || '';
                openDialog(dialog, 'none', initialKey);
                var directState = history.state || {};
                if (!directState.vtSerie) {
                    history.replaceState({ vtSerie: initialKey, vtDirect: true }, '', urlForKey(initialKey));
                }
            }

            if (dialog.dataset.vtSeriesDialogBound === '1') {
                return;
            }
            dialog.dataset.vtSeriesDialogBound = '1';

            dialog.addEventListener('cancel', function (event) {
                event.preventDefault();
                closeFromUser();
            });
            dialog.addEventListener('close', function () {
                if (!anyOpen()) {
                    markOpen(false);
                }
            });
        });

        memberDialogState = {
            dialogs: dialogs,
            byKey: byKey,
            openDialog: openDialog,
            closeFromUser: closeFromUser,
            closeDialogElement: closeDialogElement,
            markOpen: markOpen
        };

        if (!window.vtMemberDialogsBound) {
            window.vtMemberDialogsBound = true;

            document.addEventListener('click', function (event) {
                var state = memberDialogState;
                if (!state) {
                    return;
                }

                var opener = event.target.closest('[data-vt-open-series]');
                if (opener) {
                    var key = opener.getAttribute('data-vt-open-series') || '';
                    var dialog = state.byKey[key];
                    if (dialog) {
                        event.preventDefault();
                        var insideDialog = !!opener.closest('[data-vt-series-dialog]');
                        state.openDialog(dialog, insideDialog ? 'replace' : 'push', key);
                    }
                    return;
                }

                var closer = event.target.closest('[data-vt-dialog-close]');
                if (closer) {
                    event.preventDefault();
                    state.closeFromUser();
                }
            });

            window.addEventListener('popstate', function () {
                var state = memberDialogState;
                if (!state) {
                    return;
                }

                var params = new URLSearchParams(window.location.search);
                var key = params.get('serie') || '';

                if (key && state.byKey[key]) {
                    state.openDialog(state.byKey[key], 'none', key);
                } else {
                    state.dialogs.forEach(function (dialog) {
                        state.closeDialogElement(dialog);
                    });
                    state.markOpen(false);
                }
            });
        }
    }

    function initMemberSearch() {
        document.querySelectorAll('[data-vt-member-search]').forEach(function (root) {
            if (root.dataset.vtMemberSearchInitialized === '1') {
                return;
            }
            root.dataset.vtMemberSearchInitialized = '1';

            var input = root.querySelector('[data-vt-member-search-input]');
            var list = root.querySelector('[data-vt-member-search-list]');
            var data = root.querySelector('[data-vt-member-search-data]');
            if (!input || !list || !data) {
                return;
            }

            var items = [];
            try {
                items = JSON.parse(data.textContent || '[]');
            } catch (error) {
                items = [];
            }
            if (!Array.isArray(items) || !items.length) {
                return;
            }

            var activeIndex = -1;

            function normalize(value) {
                var text = String(value || '').toLowerCase();
                if (typeof text.normalize === 'function') {
                    text = text.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
                }
                return text.replace(/\s+/g, ' ').trim();
            }

            function options() {
                return Array.prototype.slice.call(list.querySelectorAll('[data-vt-member-search-suggestion]'));
            }

            function setActive() {
                var opts = options();
                opts.forEach(function (option, index) {
                    var isActive = index === activeIndex;
                    option.classList.toggle('is-active', isActive);
                    option.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });

                if (activeIndex >= 0 && opts[activeIndex]) {
                    input.setAttribute('aria-activedescendant', opts[activeIndex].id);
                    if (typeof opts[activeIndex].scrollIntoView === 'function') {
                        opts[activeIndex].scrollIntoView({ block: 'nearest' });
                    }
                } else {
                    input.removeAttribute('aria-activedescendant');
                }
            }

            function closeList() {
                list.hidden = true;
                input.setAttribute('aria-expanded', 'false');
                input.removeAttribute('aria-activedescendant');
                activeIndex = -1;
            }

            function render() {
                var query = normalize(input.value);
                var filtered = items.filter(function (item) {
                    return query === '' || normalize(item.name || '').indexOf(query) !== -1;
                });

                list.innerHTML = '';
                activeIndex = -1;

                if (!filtered.length) {
                    var empty = document.createElement('div');
                    empty.className = 'vt-member-search__empty';
                    empty.textContent = 'Aucun membre trouvé.';
                    list.appendChild(empty);
                } else {
                    filtered.forEach(function (item, index) {
                        var suggestion = document.createElement('button');
                        suggestion.type = 'button';
                        suggestion.className = 'vt-member-search__suggestion';
                        suggestion.id = list.id + '-option-' + index;
                        suggestion.setAttribute('role', 'option');
                        suggestion.setAttribute('aria-selected', 'false');
                        suggestion.setAttribute('data-vt-member-search-suggestion', '');
                        suggestion.setAttribute('data-url', item.url || '');
                        suggestion.textContent = item.name || '';
                        list.appendChild(suggestion);
                    });
                    activeIndex = 0;
                }

                list.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                setActive();
            }

            function navigate(url) {
                if (url) {
                    window.location.href = url;
                }
            }

            input.addEventListener('focus', render);
            input.addEventListener('click', function () {
                if (list.hidden) {
                    render();
                }
            });
            input.addEventListener('input', render);
            input.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    if (list.hidden) {
                        render();
                    }
                    var opts = options();
                    if (!opts.length) {
                        return;
                    }
                    event.preventDefault();
                    activeIndex += event.key === 'ArrowDown' ? 1 : -1;
                    if (activeIndex < 0) {
                        activeIndex = opts.length - 1;
                    } else if (activeIndex >= opts.length) {
                        activeIndex = 0;
                    }
                    setActive();
                    return;
                }

                if (event.key === 'Enter') {
                    if (list.hidden) {
                        return;
                    }
                    var opts = options();
                    if (!opts.length) {
                        event.preventDefault();
                        return;
                    }
                    if (activeIndex < 0) {
                        activeIndex = 0;
                    }
                    var url = opts[activeIndex].getAttribute('data-url') || '';
                    if (url) {
                        event.preventDefault();
                        navigate(url);
                    }
                    return;
                }

                if (event.key === 'Escape' && !list.hidden) {
                    event.preventDefault();
                    closeList();
                }
            });

            list.addEventListener('click', function (event) {
                var suggestion = event.target.closest('[data-vt-member-search-suggestion]');
                if (!suggestion) {
                    return;
                }
                navigate(suggestion.getAttribute('data-url') || '');
            });

            document.addEventListener('click', function (event) {
                if (!root.contains(event.target)) {
                    closeList();
                }
            });
        });
    }

    function initMemberContact() {
        document.querySelectorAll('[data-vt-contact-dialog]').forEach(function (dialog) {
            if (dialog.dataset.vtContactInitialized === '1') {
                return;
            }
            dialog.dataset.vtContactInitialized = '1';

            var form = dialog.querySelector('[data-vt-contact-form]');
            var openers = document.querySelectorAll('[data-vt-contact-open]');
            var closeButtons = dialog.querySelectorAll('[data-vt-contact-close]');
            var status = dialog.querySelector('[data-vt-contact-status]');
            var submit = dialog.querySelector('[data-vt-contact-submit]');
            var url = dialog.getAttribute('data-vt-contact-url') || '';
            var sending = false;

            function setStatus(message, type) {
                if (!status) {
                    return;
                }
                status.textContent = message || '';
                status.hidden = !message;
                status.classList.toggle('is-error', type === 'error');
                status.classList.toggle('is-success', type === 'success');
            }

            function openDialog() {
                setStatus('', '');
                if (typeof dialog.showModal === 'function') {
                    if (!dialog.open) {
                        dialog.showModal();
                    }
                } else {
                    dialog.setAttribute('open', 'open');
                }
                document.documentElement.classList.add('vt-contact-open');
                var first = form ? form.querySelector('input[name="name"]') : null;
                if (first && typeof first.focus === 'function') {
                    first.focus();
                }
            }

            function closeDialog() {
                if (typeof dialog.close === 'function' && dialog.open) {
                    dialog.close();
                } else {
                    dialog.removeAttribute('open');
                    document.documentElement.classList.remove('vt-contact-open');
                }
            }

            openers.forEach(function (opener) {
                opener.addEventListener('click', openDialog);
            });

            closeButtons.forEach(function (button) {
                button.addEventListener('click', closeDialog);
            });

            dialog.addEventListener('close', function () {
                document.documentElement.classList.remove('vt-contact-open');
                setStatus('', '');
                sending = false;
                if (submit) {
                    submit.disabled = false;
                }
            });

            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    closeDialog();
                }
            });

            if (!form) {
                return;
            }

            form.addEventListener('submit', function (event) {
                event.preventDefault();

                if (sending) {
                    return;
                }

                if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
                    return;
                }

                if (!url) {
                    setStatus('Impossible d’envoyer le message pour le moment.', 'error');
                    return;
                }

                sending = true;
                setStatus('Envoi en cours…', '');
                if (submit) {
                    submit.disabled = true;
                }

                fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: new FormData(form)
                })
                    .then(function (response) {
                        return response.json().catch(function () {
                            return null;
                        }).then(function (payload) {
                            return { ok: response.ok, payload: payload };
                        });
                    })
                    .then(function (result) {
                        sending = false;
                        if (submit) {
                            submit.disabled = false;
                        }

                        var payload = result.payload || {};

                        if (result.ok && payload.success) {
                            if (typeof form.reset === 'function') {
                                form.reset();
                            }
                            setStatus(payload.message || 'Votre message a bien été envoyé.', 'success');
                            return;
                        }

                        var errors = payload.errors && typeof payload.errors === 'object'
                            ? Object.keys(payload.errors).map(function (key) {
                                return payload.errors[key];
                            })
                            : [];
                        var message = payload.message || 'Impossible d’envoyer le message.';

                        if (errors.length) {
                            message += ' ' + errors.join(' ');
                        }

                        setStatus(message, 'error');
                    })
                    .catch(function () {
                        sending = false;
                        if (submit) {
                            submit.disabled = false;
                        }
                        setStatus('Impossible d’envoyer le message. Vérifiez votre connexion et réessayez.', 'error');
                    });
            });
        });
    }

    function initEventPosterRows() {
        document.querySelectorAll('[data-vt-event-row]').forEach(function (row) {
            if (row.dataset.vtEventRowInitialized === '1') {
                return;
            }
            row.dataset.vtEventRowInitialized = '1';

            var radios = Array.prototype.slice.call(row.querySelectorAll('[data-vt-event-illustration]'));
            var select = row.querySelector('[data-vt-event-select]');
            var position = row.querySelector('[data-vt-event-poster-position]');
            var gallery = row.querySelector('[data-vt-event-show-gallery]');
            var files = row.querySelector('[data-vt-event-show-files]');
            var imageCount = parseInt(row.getAttribute('data-vt-image-count') || '0', 10);
            var documentCount = parseInt(row.getAttribute('data-vt-document-count') || '0', 10);
            var eventId = row.getAttribute('data-vt-event-id') || '';
            var preview = row.querySelector('[data-vt-event-preview]');
            var posters = row.closest('[data-vt-event-posters]');
            var previewUrl = posters ? (posters.getAttribute('data-vt-event-preview-url') || '') : '';
            var form = row.closest('form');
            var previewTimer = null;

            function hasIllustration() {
                var checked = row.querySelector('[data-vt-event-illustration]:checked');
                return !!(checked && checked.value);
            }

            function syncSelection() {
                if (!select) {
                    return;
                }
                row.classList.toggle('vt-event-poster-row--selected', select.checked);
            }

            function update() {
                syncSelection();
                var illustrationSelected = hasIllustration();
                if (position) {
                    position.disabled = !illustrationSelected;
                }
                if (gallery) {
                    var galleryEnabled = illustrationSelected && imageCount > 1;
                    gallery.disabled = !galleryEnabled;
                    if (!galleryEnabled) {
                        gallery.checked = false;
                    }
                }
                if (files) {
                    var filesEnabled = documentCount > 0;
                    files.disabled = !filesEnabled;
                    if (!filesEnabled) {
                        files.checked = false;
                    }
                }
            }

            function scheduleEventPreview() {
                if (!preview || !previewUrl || !eventId) {
                    return;
                }
                window.clearTimeout(previewTimer);
                previewTimer = window.setTimeout(function () {
                    requestRowEventPreview(row);
                }, 120);
            }

            radios.forEach(function (radio) {
                bindLiveControl(radio, function () {
                    update();
                    scheduleEventPreview();
                });
            });
            row.addEventListener('change', scheduleEventPreview);
            row.addEventListener('input', function (event) {
                if (event.target && event.target.matches('select, input[type="range"]')) {
                    scheduleEventPreview();
                }
            });
            if (form) {
                form.addEventListener('change', function (event) {
                    if (event.target && event.target.id === 'vt-events-show-link') {
                        scheduleEventPreview();
                    }
                });
            }
            if (select) {
                bindLiveControl(select, syncSelection);
            }
            update();
        });
    }

    function initPresentationOptionControls() {
        document.querySelectorAll('[data-vt-presentation-options]').forEach(function (controls) {
            if (controls.dataset.vtPresentationOptionsInitialized === '1') {
                return;
            }
            controls.dataset.vtPresentationOptionsInitialized = '1';

            var selector = controls.getAttribute('data-vt-presentation-select');
            var select = selector ? document.querySelector(selector) : null;
            var groups = Array.prototype.slice.call(controls.querySelectorAll('[data-vt-presentation-option]'));

            function update() {
                var value = select ? String(select.value || '') : '';
                var anyVisible = false;

                groups.forEach(function (group) {
                    var visible = group.getAttribute('data-vt-presentation-option') === value;
                    group.hidden = !visible;
                    anyVisible = anyVisible || visible;
                });
                controls.hidden = !anyVisible;
            }

            if (select) {
                bindLiveControl(select, update);
            }
            update();
        });
    }

    function initPresentationHelp() {
        document.querySelectorAll('[data-vt-presentation-help-for]').forEach(function (help) {
            if (help.dataset.vtPresentationHelpInitialized === '1') {
                return;
            }
            help.dataset.vtPresentationHelpInitialized = '1';

            var selector = help.getAttribute('data-vt-presentation-help-for');
            var select = selector ? document.querySelector(selector) : null;
            if (!select) {
                return;
            }

            function update() {
                var option = select.options[select.selectedIndex];
                var text = option
                    ? (option.getAttribute('title') || option.textContent || '').trim()
                    : '';
                help.textContent = text;
            }

            bindLiveControl(select, update);
            update();
        });
    }

    function initPresentationCatalogAdmin() {
        document.querySelectorAll('[data-vt-presentation-catalog]').forEach(function (catalog) {
            if (catalog.dataset.vtPresentationCatalogInitialized === '1') {
                return;
            }
            catalog.dataset.vtPresentationCatalogInitialized = '1';

            function rows() {
                return Array.prototype.slice.call(catalog.querySelectorAll('[data-vt-presentation-row]'));
            }

            function refreshButtons() {
                var list = rows();
                list.forEach(function (row, index) {
                    row.querySelectorAll('[data-vt-presentation-move]').forEach(function (button) {
                        var direction = parseInt(button.getAttribute('data-vt-presentation-move'), 10) || 0;
                        button.disabled = (direction < 0 && index === 0)
                            || (direction > 0 && index === list.length - 1);
                    });
                });
            }

            catalog.addEventListener('click', function (event) {
                var button = event.target.closest('[data-vt-presentation-move]');
                if (!button) {
                    return;
                }
                var row = button.closest('[data-vt-presentation-row]');
                if (!row) {
                    return;
                }
                var direction = parseInt(button.getAttribute('data-vt-presentation-move'), 10) || 0;
                if (direction < 0 && row.previousElementSibling) {
                    catalog.insertBefore(row, row.previousElementSibling);
                } else if (direction > 0 && row.nextElementSibling) {
                    catalog.insertBefore(row.nextElementSibling, row);
                }
                refreshButtons();
                button.focus();
            });

            refreshButtons();
        });
    }

    function initViewers(scope) {
        var rootScope = scope || document;
        rootScope.querySelectorAll('[data-vt-viewer]').forEach(function (viewer) {
            if (viewer.dataset.vtViewerInitialized === '1') {
                return;
            }
            viewer.dataset.vtViewerInitialized = '1';

            var slides = Array.prototype.slice.call(viewer.querySelectorAll('[data-vt-viewer-slide]'));
            if (!slides.length) {
                return;
            }

            var prev = viewer.querySelector('[data-vt-viewer-prev]');
            var next = viewer.querySelector('[data-vt-viewer-next]');
            var counter = viewer.querySelector('[data-vt-viewer-counter]');
            var delay = parseInt(viewer.getAttribute('data-vt-viewer-delay') || '0', 10) || 0;
            var current = 0;
            var timer = null;
            var touchX = null;
            var touchY = null;

            slides.forEach(function (slide, index) {
                if (slide.classList.contains('is-active')) {
                    current = index;
                }
            });

            function show(index) {
                current = (index + slides.length) % slides.length;
                slides.forEach(function (slide, slideIndex) {
                    var active = slideIndex === current;
                    slide.classList.toggle('is-active', active);
                    slide.hidden = !active;
                    slide.setAttribute('aria-hidden', active ? 'false' : 'true');
                });
                if (counter) {
                    counter.textContent = (current + 1) + ' / ' + slides.length;
                }
                if (prev) {
                    prev.disabled = slides.length <= 1;
                }
                if (next) {
                    next.disabled = slides.length <= 1;
                }
            }

            function stop() {
                if (timer) {
                    window.clearInterval(timer);
                    timer = null;
                }
            }

            function start() {
                stop();
                if (delay <= 0 || slides.length < 2) {
                    return;
                }
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return;
                }
                timer = window.setInterval(function () {
                    if (!document.documentElement.contains(viewer)) {
                        stop();
                        return;
                    }
                    if (viewer.matches(':hover') || viewer.contains(document.activeElement)) {
                        return;
                    }
                    show(current + 1);
                }, delay * 1000);
            }

            if (prev) {
                prev.addEventListener('click', function () {
                    show(current - 1);
                });
            }
            if (next) {
                next.addEventListener('click', function () {
                    show(current + 1);
                });
            }

            viewer.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    show(current - 1);
                } else if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    show(current + 1);
                }
            });

            var stage = viewer.querySelector('.vt-viewer__stage') || viewer;
            stage.addEventListener('click', function (event) {
                if (event.target.closest('button, a, input, select, textarea')) {
                    return;
                }
                var rect = stage.getBoundingClientRect();
                if (rect.width <= 0) {
                    return;
                }
                var x = event.clientX - rect.left;
                if (x < rect.width * 0.28) {
                    show(current - 1);
                } else if (x > rect.width * 0.72) {
                    show(current + 1);
                }
            });

            viewer.addEventListener('touchstart', function (event) {
                if (event.touches.length !== 1) {
                    return;
                }
                touchX = event.touches[0].clientX;
                touchY = event.touches[0].clientY;
                stop();
            }, { passive: true });

            viewer.addEventListener('touchend', function (event) {
                if (touchX === null || !event.changedTouches.length) {
                    return;
                }
                var dx = event.changedTouches[0].clientX - touchX;
                var dy = event.changedTouches[0].clientY - touchY;
                touchX = null;
                touchY = null;
                if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
                    show(current + (dx < 0 ? 1 : -1));
                }
                start();
            }, { passive: true });

            viewer.addEventListener('mouseenter', stop);
            viewer.addEventListener('mouseleave', start);
            viewer.addEventListener('focusin', stop);
            viewer.addEventListener('focusout', function (event) {
                if (!viewer.contains(event.relatedTarget)) {
                    start();
                }
            });

            show(current);
            start();
        });
    }

    function initStacks(scope) {
        var rootScope = scope || document;
        rootScope.querySelectorAll('[data-vt-stack]').forEach(function (stack) {
            if (stack.dataset.vtStackInitialized === '1') {
                return;
            }
            stack.dataset.vtStackInitialized = '1';

            var busy = false;
            var touchX = null;
            var touchY = null;

            function items() {
                return Array.prototype.slice.call(stack.querySelectorAll('[data-vt-stack-item]'));
            }

            function refresh() {
                var list = items();
                list.forEach(function (item, index) {
                    item.classList.toggle('is-top', index === 0);
                    item.style.setProperty('--vt-stack-depth', String(index));
                });
            }

            function rotate(reverse) {
                var list = items();
                if (list.length < 2 || busy) {
                    return;
                }

                var top = reverse ? list[list.length - 1] : list[0];
                if (!top) {
                    return;
                }

                if (reverse) {
                    stack.insertBefore(top, list[0]);
                    refresh();
                    return;
                }

                busy = true;
                top.classList.add('is-leaving');
                window.setTimeout(function () {
                    if (!document.documentElement.contains(stack)) {
                        return;
                    }
                    stack.appendChild(top);
                    top.classList.remove('is-leaving');
                    top.classList.add('is-settling');
                    refresh();
                    window.setTimeout(function () {
                        top.classList.remove('is-settling');
                        busy = false;
                    }, 300);
                }, 260);
            }

            stack.addEventListener('click', function (event) {
                if (event.target.closest('button, a, input, select, textarea')) {
                    return;
                }
                rotate(false);
            });

            stack.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowRight' || event.key === 'ArrowDown' || event.key === ' ' || event.key === 'Enter') {
                    event.preventDefault();
                    rotate(false);
                } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    rotate(true);
                }
            });

            stack.addEventListener('touchstart', function (event) {
                if (event.touches.length !== 1) {
                    return;
                }
                touchX = event.touches[0].clientX;
                touchY = event.touches[0].clientY;
            }, { passive: true });

            stack.addEventListener('touchend', function (event) {
                if (touchX === null || !event.changedTouches.length) {
                    return;
                }
                var dx = event.changedTouches[0].clientX - touchX;
                var dy = event.changedTouches[0].clientY - touchY;
                touchX = null;
                touchY = null;
                if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
                    rotate(dx > 0);
                }
            }, { passive: true });

            refresh();
        });
    }

    function initBooks(scope) {
        var rootScope = scope || document;
        rootScope.querySelectorAll('[data-vt-book]').forEach(function (book) {
            if (book.dataset.vtBookInitialized === '1') {
                return;
            }
            book.dataset.vtBookInitialized = '1';

            var pages = Array.prototype.slice.call(book.querySelectorAll('[data-vt-book-page]'));
            if (!pages.length) {
                return;
            }

            var prev = book.querySelector('[data-vt-book-prev]');
            var next = book.querySelector('[data-vt-book-next]');
            var counter = book.querySelector('[data-vt-book-counter]');
            var current = 0;
            var touchX = null;
            var touchY = null;

            pages.forEach(function (page, index) {
                if (page.classList.contains('is-active')) {
                    current = index;
                }
            });

            function show(index) {
                current = (index + pages.length) % pages.length;
                pages.forEach(function (page, pageIndex) {
                    var active = pageIndex === current;
                    page.classList.toggle('is-active', active);
                    page.hidden = !active;
                    page.setAttribute('aria-hidden', active ? 'false' : 'true');
                });
                if (counter) {
                    counter.textContent = (current + 1) + ' / ' + pages.length;
                }
                if (prev) {
                    prev.disabled = pages.length <= 1;
                }
                if (next) {
                    next.disabled = pages.length <= 1;
                }
            }

            if (prev) {
                prev.addEventListener('click', function () {
                    show(current - 1);
                });
            }
            if (next) {
                next.addEventListener('click', function () {
                    show(current + 1);
                });
            }

            book.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    show(current - 1);
                } else if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    show(current + 1);
                }
            });

            var stage = book.querySelector('.vt-book__stage') || book;
            stage.addEventListener('click', function (event) {
                if (event.target.closest('button, a, input, select, textarea')) {
                    return;
                }
                var rect = stage.getBoundingClientRect();
                if (rect.width <= 0) {
                    return;
                }
                var x = event.clientX - rect.left;
                show(current + (x < rect.width / 2 ? -1 : 1));
            });

            book.addEventListener('touchstart', function (event) {
                if (event.touches.length !== 1) {
                    return;
                }
                touchX = event.touches[0].clientX;
                touchY = event.touches[0].clientY;
            }, { passive: true });

            book.addEventListener('touchend', function (event) {
                if (touchX === null || !event.changedTouches.length) {
                    return;
                }
                var dx = event.changedTouches[0].clientX - touchX;
                var dy = event.changedTouches[0].clientY - touchY;
                touchX = null;
                touchY = null;
                if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
                    show(current + (dx < 0 ? 1 : -1));
                }
            }, { passive: true });

            show(current);
        });
    }

    function initTextImageControls() {
        document.querySelectorAll('[data-vt-text-image-controls]').forEach(function (controls) {
            if (controls.dataset.vtTextImageInitialized === '1') {
                return;
            }
            controls.dataset.vtTextImageInitialized = '1';

            var selector = controls.getAttribute('data-vt-presentation-select');
            var select = selector ? document.querySelector(selector) : null;

            function isTextImageMode() {
                return !select || select.value === 'text_image';
            }

            function updateVisibility() {
                controls.hidden = !isTextImageMode();
            }

            if (select) {
                bindLiveControl(select, updateVisibility);
            }
            updateVisibility();

            controls.querySelectorAll('[data-vt-text-width-input]').forEach(function (range) {
                var output = controls.querySelector('[data-vt-text-width-output]');

                function updateOutput() {
                    if (output) {
                        output.textContent = String(range.value) + ' %';
                    }
                }

                bindLiveControl(range, updateOutput);
                updateOutput();
            });
        });
    }


    function initPhotoFilters() {
        document.querySelectorAll('[data-vt-photo-filter-root]').forEach(function (root) {
            if (root.dataset.vtPhotoFilterInitialized === '1') {
                return;
            }
            root.dataset.vtPhotoFilterInitialized = '1';
            var author = root.querySelector('[data-vt-photo-filter-author]');
            var color = root.querySelector('[data-vt-photo-filter-color]');
            var format = root.querySelector('[data-vt-photo-filter-format]');
            var reset = root.querySelector('[data-vt-photo-filter-reset]');

            function apply() {
                var authorValue = author ? author.value : '';
                var colorValue = color ? color.value : '';
                var formatValue = format ? format.value : '';
                root.querySelectorAll('[data-vt-photo-filter-candidate="1"]').forEach(function (item) {
                    var matches = true;
                    if (authorValue !== '' && (item.getAttribute('data-vt-author-id') || '') !== authorValue) {
                        matches = false;
                    }
                    if (colorValue !== '' && (item.getAttribute('data-vt-color') || 'color') !== colorValue) {
                        matches = false;
                    }
                    if (formatValue !== '' && (item.getAttribute('data-vt-format') || '') !== formatValue) {
                        matches = false;
                    }
                    item.hidden = !matches;
                });
            }

            var filterBindings = [];
            [author, color, format].forEach(function (select) {
                if (select) {
                    filterBindings.push({
                        select: select,
                        sync: bindLiveControl(select, apply)
                    });
                }
            });
            if (reset) {
                reset.addEventListener('click', function () {
                    filterBindings.forEach(function (binding) {
                        binding.select.value = '';
                        binding.sync();
                    });
                    apply();
                });
            }
            apply();
        });
    }

    function initEventTagFields() {
        if (window.galleryPlusEventTagBound === true) {
            return;
        }
        window.galleryPlusEventTagBound = true;

        function openDecision(warning) {
            return new Promise(function (resolve) {
                var dialog = document.createElement('dialog');
                dialog.className = 'vt-event-untag-dialog';
                dialog.style.padding = '0';
                dialog.style.border = '0';
                dialog.style.borderRadius = '10px';
                dialog.style.maxWidth = '560px';
                dialog.style.width = 'calc(100vw - 32px)';
                dialog.style.boxShadow = '0 20px 60px rgba(0,0,0,.28)';
                var wrap = document.createElement('div');
                wrap.style.padding = '22px';

                var title = document.createElement('h3');
                title.style.margin = '0 0 12px';
                title.style.fontSize = '1.15rem';
                title.textContent = 'Retirer ce tag Vitrine ?';
                wrap.appendChild(title);

                var text = document.createElement('p');
                text.style.margin = '0 0 18px';
                text.textContent = warning;
                wrap.appendChild(text);

                var actions = document.createElement('div');
                actions.style.display = 'flex';
                actions.style.flexWrap = 'wrap';
                actions.style.gap = '8px';
                actions.style.justifyContent = 'flex-end';

                function addButton(label, choice, primary) {
                    var button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'btn ' + (primary ? 'btn-primary' : 'btn-light');
                    button.textContent = label;
                    button.addEventListener('click', function () {
                        finish(choice);
                    });
                    actions.appendChild(button);
                }

                function finish(choice) {
                    if (dialog.parentNode) {
                        dialog.parentNode.removeChild(dialog);
                    }
                    resolve(choice);
                }

                addButton('Abandonner', 'abandon', false);
                addButton('Laisser sur le site en statut annulé', 'keep_cancelled', false);
                addButton('Enlever du site', 'remove_site', true);
                wrap.appendChild(actions);
                dialog.appendChild(wrap);
                dialog.addEventListener('cancel', function (event) {
                    event.preventDefault();
                    finish('abandon');
                });
                document.body.appendChild(dialog);
                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
                } else {
                    dialog.setAttribute('open', 'open');
                }
            });
        }

        document.addEventListener('change', function (event) {
            var input = event.target;
            if (!input.matches || !input.matches('[data-vt-event-tag]')) {
                return;
            }
            var field = input.closest('[data-vt-event-tag-field]');
            var decision = field ? field.querySelector('[data-vt-event-tag-decision]') : null;
            if (input.checked) {
                if (decision) {
                    decision.value = '';
                }
                return;
            }
            if (input.getAttribute('data-vt-event-tag-published') !== '1') {
                return;
            }
            input.checked = true;
            if (decision) {
                decision.value = '';
            }
            openDecision(input.getAttribute('data-vt-event-tag-warning') || '').then(function (choice) {
                if (choice === 'remove_site') {
                    if (decision) {
                        decision.value = 'remove_site';
                    }
                    input.checked = false;
                } else if (choice === 'keep_cancelled') {
                    if (decision) {
                        decision.value = 'keep_cancelled';
                    }
                    input.checked = true;
                } else {
                    if (decision) {
                        decision.value = '';
                    }
                    input.checked = true;
                }
            });
        });
    }

    window.VitrineRuntime = {
        bindLiveControl: bindLiveControl,
        initViewers: initViewers,
        initStacks: initStacks,
        initBooks: initBooks
    };

    function runExternalInitializers() {
        var external = Array.isArray(window.VitrineExternalInitializers)
            ? window.VitrineExternalInitializers
            : [];
        external.forEach(function (initializer) {
            if (typeof initializer === 'function') {
                initializer();
            }
        });
    }

    function bindPjaxNavigation() {
        if (!window.jQuery || window.vtPjaxBound) {
            return;
        }
        window.vtPjaxBound = true;
        window.jQuery(document).on('pjax:success', function () {
            window.setTimeout(init, 0);
        });
    }

    function init() {
        var initializers = [
            initLightbox,
            initConfirmForms,
            installEventBuilderDelegation,
            installPostTagDelegation,
            installPostJournalControls,
            installSourceModalControls,
            initEventStatusAutoRefresh,
            initSortableTables,
            initColorFields,
            initMemberVeils,
            initCarousels,
            initDurationInputs,
            initVellumSeries,
            initMemberDialogs,
            initMemberSearch,
            initMemberContact,
            initEventPosterRows,
            initPhotoFilters,
            initPresentationOptionControls,
            initPresentationHelp,
            initPresentationCatalogAdmin,
            initTextImageControls,
            runExternalInitializers,
            function () { initViewers(document); },
            function () { initStacks(document); },
            function () { initBooks(document); },
            initEventTagFields,
            bindPjaxNavigation
        ];
        initializers.forEach(function (initializer) {
            try {
                initializer();
            } catch (error) {
                if (window.console && typeof window.console.error === 'function') {
                    window.console.error(error);
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            init();
        }
    });
}(window, document));
