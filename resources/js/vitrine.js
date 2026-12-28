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

    function initPhotoComposers() {
        var MODE_KEYS = ['row', 'carousel', 'masonry', 'grid', 'vellum', 'vellum_grid', 'film', 'polaroid', 'fan', 'text_image', 'editorial', 'story', 'viewer', 'stack', 'book', 'classic'];
        var HORIZONTAL_MODES = ['row', 'carousel', 'film', 'polaroid', 'fan'];

        function canonicalMode(value) {
            value = String(value || '');
            return value === 'mosaic' ? 'masonry' : value;
        }

        function normalizeMode(value, fallback) {
            value = canonicalMode(value);
            if (MODE_KEYS.indexOf(value) !== -1) {
                return value;
            }
            fallback = canonicalMode(fallback);
            return MODE_KEYS.indexOf(fallback) !== -1 ? fallback : 'masonry';
        }

        function isHorizontalMode(value) {
            return HORIZONTAL_MODES.indexOf(value) !== -1;
        }

        function normalizeTextSide(value) {
            return String(value || '') === 'right' ? 'right' : 'left';
        }

        function normalizeTextWidth(value) {
            var width = parseInt(value, 10) || 0;
            if (width <= 0) {
                return 40;
            }
            return Math.max(20, Math.min(80, width));
        }

        document.querySelectorAll('[data-vt-photo-composer]').forEach(function (root) {
            if (root.dataset.vtComposerInitialized === '1') {
                return;
            }
            root.dataset.vtComposerInitialized = '1';

            var ribbon = root.querySelector('[data-vt-composer-ribbon]');
            var previewWrap = root.querySelector('[data-vt-composer-preview]');
            var pageEl = root.querySelector('[data-vt-composer-page]');
            var inputsWrap = root.querySelector('[data-vt-composer-inputs]');
            var selectedCountEl = root.querySelector('[data-vt-composer-selected-count]');
            var ribbonCountEl = root.querySelector('[data-vt-composer-ribbon-count]');
            var ribbonEmptyEl = root.querySelector('[data-vt-composer-ribbon-empty]');
            var limitEl = root.querySelector('[data-vt-composer-limit]');
            var statusEl = root.querySelector('[data-vt-composer-status]');
            var coverInput = root.querySelector('[data-vt-composer-cover-input]');

            if (!ribbon || !previewWrap || !inputsWrap) {
                return;
            }

            var composerContext = root.getAttribute('data-context') || 'page';
            if (composerContext !== 'member_series' && composerContext !== 'article') {
                composerContext = 'page';
            }
            var contextNoun = composerContext === 'member_series'
                ? 'cette série'
                : (composerContext === 'article' ? 'cet article' : 'cette page');
            var emptyPreviewText = composerContext === 'member_series'
                ? 'Glissez une photo ici pour composer la série.'
                : (composerContext === 'article'
                    ? 'Glissez une photo ici pour illustrer l’article.'
                    : 'Glissez une photo ici pour composer la page.');
            var maxPhotos = parseInt(root.getAttribute('data-max-photos') || '0', 10) || 0;
            var showCover = root.getAttribute('data-show-cover') === '1';
            var introOutsideEditorial = root.getAttribute('data-intro-outside-editorial') === '1';
            var defaultMode = normalizeMode(root.getAttribute('data-default-mode'), 'masonry');
            var vellumDuration = parseInt(root.getAttribute('data-vellum-duration') || '1100', 10) || 1100;
            var modeSelect = root.getAttribute('data-mode-input') ? document.querySelector(root.getAttribute('data-mode-input')) : null;
            var columnsSelect = root.getAttribute('data-columns-input') ? document.querySelector(root.getAttribute('data-columns-input')) : null;
            var widthSelect = root.getAttribute('data-width-input') ? document.querySelector(root.getAttribute('data-width-input')) : null;
            var introInput = root.getAttribute('data-intro-input') ? document.querySelector(root.getAttribute('data-intro-input')) : null;
            var titleInput = root.getAttribute('data-title-input') ? document.querySelector(root.getAttribute('data-title-input')) : null;
            var textSideInput = root.getAttribute('data-text-side-input') ? document.querySelector(root.getAttribute('data-text-side-input')) : null;
            var textWidthInput = root.getAttribute('data-text-width-input') ? document.querySelector(root.getAttribute('data-text-width-input')) : null;
            var storyFormatInput = root.getAttribute('data-story-format-input') ? document.querySelector(root.getAttribute('data-story-format-input')) : null;
            var showCaptionsInput = root.getAttribute('data-show-captions-input') ? document.querySelector(root.getAttribute('data-show-captions-input')) : null;
            var viewerDelayInput = root.getAttribute('data-viewer-delay-input') ? document.querySelector(root.getAttribute('data-viewer-delay-input')) : null;
            var filterAuthor = root.querySelector('[data-vt-photo-filter-author]');
            var filterColor = root.querySelector('[data-vt-photo-filter-color]');
            var filterFormat = root.querySelector('[data-vt-photo-filter-format]');
            var filterStatus = root.querySelector('[data-vt-photo-filter-status]');
            var filterReset = root.querySelector('[data-vt-photo-filter-reset]');

            var cards = {};
            Array.prototype.slice.call(ribbon.querySelectorAll('[data-vt-composer-ribbon-card]')).forEach(function (card) {
                cards[card.getAttribute('data-image-id') || ''] = card;
            });

            var selected = [];
            Array.prototype.slice.call(inputsWrap.querySelectorAll('input[name="image_ids[]"]')).forEach(function (input) {
                var id = String(input.value || '');
                if (cards[id] && cards[id].getAttribute('data-available') === '1' && selected.indexOf(id) === -1) {
                    selected.push(id);
                }
            });
            if (maxPhotos > 0 && selected.length > maxPhotos) {
                selected = selected.slice(0, maxPhotos);
            }

            var coverId = coverInput ? String(coverInput.value || '') : '';
            if (coverId !== '' && selected.indexOf(coverId) === -1) {
                coverId = '';
            }

            var mode = normalizeMode(root.getAttribute('data-mode'), defaultMode);
            var columns = parseInt(root.getAttribute('data-columns') || '3', 10) || 3;
            var width = root.getAttribute('data-width') || 'wide';
            var intro = introInput ? String(introInput.value || '') : String(root.getAttribute('data-intro') || '');
            var pageTitle = titleInput ? String(titleInput.value || '') : String(root.getAttribute('data-title') || '');
            var pageSubtitle = introInput ? intro : String(root.getAttribute('data-subtitle') || '');
            var textSide = normalizeTextSide(root.getAttribute('data-text-side') || 'left');
            var textWidth = normalizeTextWidth(root.getAttribute('data-text-width') || '40');
            var storyFormat = (root.getAttribute('data-story-format') || 'wide') === 'fullheight' ? 'fullheight' : 'wide';
            var showCaptions = root.getAttribute('data-show-captions') !== '0';
            var viewerDelay = parseInt(root.getAttribute('data-viewer-delay') || '0', 10) || 0;
            if ([0, 3, 5, 8].indexOf(viewerDelay) === -1) {
                viewerDelay = 0;
            }
            var dragId = null;
            var dragSource = null;
            var dropTargetId = null;
            var dropAfter = false;
            var pendingFocusId = null;
            var pendingFocusSelector = null;
            var pendingAddedId = null;
            var statusTimer = null;

            function readExternalControls() {
                if (modeSelect) {
                    var raw = String(modeSelect.value || 'default');
                    mode = raw === 'default' ? defaultMode : normalizeMode(raw, defaultMode);
                }
                if (columnsSelect) {
                    columns = parseInt(columnsSelect.value || '3', 10) || 3;
                }
                if (widthSelect) {
                    width = String(widthSelect.value || 'width');
                    if (width !== 'normal' && width !== 'wide') {
                        width = 'wide';
                    }
                }
                if (introInput) {
                    intro = String(introInput.value || '');
                    pageSubtitle = intro;
                }
                if (titleInput) {
                    pageTitle = String(titleInput.value || '');
                }
                if (textSideInput) {
                    textSide = normalizeTextSide(textSideInput.value);
                }
                if (textWidthInput) {
                    textWidth = normalizeTextWidth(textWidthInput.value);
                }
                if (storyFormatInput) {
                    storyFormat = String(storyFormatInput.value || 'wide') === 'fullheight' ? 'fullheight' : 'wide';
                }
                if (showCaptionsInput) {
                    var captionsValue = String(showCaptionsInput.value || '1');
                    showCaptions = captionsValue !== '0' && captionsValue !== 'false';
                }
                if (viewerDelayInput) {
                    viewerDelay = parseInt(viewerDelayInput.value || '0', 10) || 0;
                    if ([0, 3, 5, 8].indexOf(viewerDelay) === -1) {
                        viewerDelay = 0;
                    }
                }
            }

            function dataFor(id) {
                var card = cards[id];
                if (!card) {
                    return null;
                }
                return {
                    id: id,
                    title: card.getAttribute('data-title') || '',
                    gallery: card.getAttribute('data-gallery') || '',
                    author: card.getAttribute('data-author') || '',
                    thumb: card.getAttribute('data-thumb') || '',
                    url: card.getAttribute('data-url') || '',
                    full: card.getAttribute('data-full') || '',
                    width: parseInt(card.getAttribute('data-width') || '0', 10) || 0,
                    height: parseInt(card.getAttribute('data-height') || '0', 10) || 0,
                    ratio: parseFloat(card.getAttribute('data-ratio') || '1') || 1,
                    format: card.getAttribute('data-format') || '',
                    colorMode: card.getAttribute('data-color-mode') || 'color',
                    authorId: card.getAttribute('data-author-id') || '0',
                    available: card.getAttribute('data-available') === '1',
                    reason: card.getAttribute('data-reason') || ''
                };
            }

            function imageSource(data, targetMode) {
                if (targetMode === 'masonry' || targetMode === 'grid' || targetMode === 'classic') {
                    return data.thumb || data.url;
                }
                if (targetMode === 'story' || targetMode === 'viewer' || targetMode === 'stack' || targetMode === 'book') {
                    return data.full || data.url || data.thumb;
                }
                return data.url || data.thumb;
            }

            function stackRotation(seed) {
                var value = Math.abs(parseInt(seed, 10) || 0);
                return ((value * 37) % 81 - 40) / 10;
            }

            function makeButton(label, className, attrName, attrValue) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = className;
                button.textContent = label;
                if (attrName) {
                    button.setAttribute(attrName, attrValue || '');
                }
                return button;
            }

            function createItem(id, index, extraClass, extraStyle) {
                var data = dataFor(id);
                if (!data) {
                    return null;
                }
                var item = document.createElement('div');
                item.className = 'vt-photo vt-composer-item ' + (extraClass || '');
                item.setAttribute('data-vt-composer-item', '');
                item.setAttribute('data-image-id', id);
                item.setAttribute('draggable', 'true');
                item.setAttribute('tabindex', '0');
                item.setAttribute('aria-label', data.title || '');

                if (extraStyle) {
                    item.setAttribute('style', extraStyle);
                }

                var img = document.createElement('img');
                img.src = imageSource(data, mode);
                img.alt = data.title || '';
                img.loading = 'eager';
                if (data.width > 0 && data.height > 0) {
                    img.width = data.width;
                    img.height = data.height;
                }
                item.appendChild(img);

                if (mode === 'polaroid' && data.title) {
                    var caption = document.createElement('span');
                    caption.className = 'vt-polaroid__caption';
                    caption.textContent = data.title;
                    item.appendChild(caption);
                }

                var order = document.createElement('span');
                order.className = 'vt-composer-item__order';
                order.textContent = String(index + 1);
                item.appendChild(order);

                var actions = document.createElement('div');
                actions.className = 'vt-composer-item__actions';

                var prev = makeButton('←', 'vt-composer-item__btn', 'data-vt-composer-move', '-1');
                prev.setAttribute('aria-label', 'Déplacer vers l’arrière');
                prev.title = 'Reculer';
                prev.disabled = index === 0;
                actions.appendChild(prev);

                var next = makeButton('→', 'vt-composer-item__btn', 'data-vt-composer-move', '1');
                next.setAttribute('aria-label', 'Déplacer vers l’avant');
                next.title = 'Avancer';
                next.disabled = index === selected.length - 1;
                actions.appendChild(next);

                if (showCover) {
                    var effectiveCover = coverId !== '' && selected.indexOf(coverId) !== -1 ? coverId : (selected[0] || '');
                    var star = makeButton('★', 'vt-composer-item__btn vt-composer-item__cover' + (id === effectiveCover ? ' is-active' : ''), 'data-vt-composer-cover', '1');
                    star.setAttribute('aria-label', id === effectiveCover ? 'Couverture' : 'Définir comme couverture');
                    star.setAttribute('aria-pressed', id === effectiveCover ? 'true' : 'false');
                    star.title = id === effectiveCover ? 'Photo de couverture' : 'Définir comme couverture';
                    actions.appendChild(star);
                }

                var removeTarget = composerContext === 'member_series'
                    ? 'la série'
                    : (composerContext === 'article' ? 'l’article' : 'la page');
                var remove = makeButton('×', 'vt-composer-item__btn vt-composer-item__btn--remove', 'data-vt-composer-remove', '1');
                remove.setAttribute('aria-label', 'Retirer cette photo de ' + removeTarget);
                remove.title = 'Retirer';
                actions.appendChild(remove);

                item.appendChild(actions);
                return item;
            }

            function renderEditorial() {
                var container = document.createElement('div');
                container.className = 'vt-editorial';
                var count = selected.length;
                var patterns = {
                    1: ['full'], 2: ['half', 'half'], 3: ['full', 'half', 'half'],
                    4: ['full', 'third', 'third', 'third'],
                    5: ['full', 'half', 'half', 'half', 'half'],
                    6: ['full', 'half', 'half', 'third', 'third', 'third'],
                    7: ['full', 'half', 'half', 'third', 'third', 'third', 'full'],
                    8: ['full', 'half', 'half', 'third', 'third', 'third', 'half', 'half'],
                    9: ['full', 'half', 'half', 'third', 'third', 'third', 'half', 'half', 'full']
                };
                var pattern = patterns[count] || [];
                if (!pattern.length) {
                    for (var i = 0; i < count; i++) {
                        pattern.push(i % 3 === 0 ? 'full' : 'half');
                    }
                }
                var interludeAfter = count >= 5 ? 2 : 0;
                selected.forEach(function (id, index) {
                    var span = pattern[index] || 'half';
                    var classes = 'vt-editorial__item vt-editorial__item--' + span;
                    if (span === 'third' && pattern[index - 1] === 'third' && pattern[index + 1] === 'third') {
                        classes += ' vt-editorial__item--drop';
                    }
                    var item = createItem(id, index, classes, '');
                    if (item) {
                        container.appendChild(item);
                    }
                    if (composerContext !== 'article' && intro.trim() !== '' && index === interludeAfter) {
                        var note = document.createElement('div');
                        note.className = 'vt-editorial__interlude';
                        note.setAttribute('role', 'note');
                        note.textContent = intro.trim();
                        container.appendChild(note);
                    }
                });
                return container;
            }

            function revealPreviewItem(id, selector) {
                var item = previewWrap.querySelector(
                    '[data-vt-composer-item][data-image-id="' + String(id).replace(/"/g, '') + '"]'
                );

                if (!item) {
                    return null;
                }

                var target = selector ? item.querySelector(selector) : null;

                if (!target || target.disabled) {
                    target = item;
                }

                try {
                    target.focus({ preventScroll: true });
                } catch (exception) {}

                if (item.scrollIntoView) {
                    try {
                        item.scrollIntoView({ block: 'nearest', inline: 'nearest' });
                    } catch (exception) {}
                }

                return item;
            }

            function restorePendingFocus() {
                if (!pendingFocusId) {
                    return;
                }

                var id = pendingFocusId;
                var selector = pendingFocusSelector;
                pendingFocusId = null;
                pendingFocusSelector = null;
                revealPreviewItem(id, selector);
            }

            function restorePendingAdded() {
                if (!pendingAddedId) {
                    return;
                }

                var id = pendingAddedId;
                pendingAddedId = null;
                var item = revealPreviewItem(id, null);

                if (!item) {
                    return;
                }

                item.classList.add('is-just-added');
                window.setTimeout(function () {
                    item.classList.remove('is-just-added');
                }, 1800);
            }

            function announceAdded() {
                if (!statusEl) {
                    return;
                }

                var count = selected.length;
                var text = 'Photo ajoutée — ' + count
                    + (maxPhotos > 0 ? ' / ' + maxPhotos : '')
                    + ' photo' + (count > 1 ? 's' : '');
                if (maxPhotos > 0 && count >= maxPhotos) {
                    text += ' · limite atteinte';
                }

                statusEl.textContent = text;
                window.clearTimeout(statusTimer);
                statusTimer = window.setTimeout(function () {
                    statusEl.textContent = '';
                }, 3600);
            }

            function appendMultilineText(container, text) {
                var lines = String(text || '').split(/\r\n|\r|\n/);
                lines.forEach(function (line, index) {
                    if (index > 0) {
                        container.appendChild(document.createElement('br'));
                    }
                    container.appendChild(document.createTextNode(line));
                });
            }

            function fillArticleBody(container, text) {
                var normalized = String(text || '').replace(/\r\n?/g, '\n').trim();
                if (normalized === '') {
                    return;
                }

                normalized.split(/\n{2,}/).forEach(function (block) {
                    block = block.trim();
                    if (block === '') {
                        return;
                    }

                    var lines = block.split('\n');
                    var firstLine = lines[0].trim();
                    var match = /^##\s+(.+)$/.exec(firstLine);
                    if (match) {
                        var heading = document.createElement('h2');
                        heading.className = 'vt-article__subheading';
                        heading.textContent = match[1].trim();
                        container.appendChild(heading);
                        lines.shift();
                        var rest = lines.join('\n').trim();
                        if (rest !== '') {
                            var restParagraph = document.createElement('p');
                            appendMultilineText(restParagraph, rest);
                            container.appendChild(restParagraph);
                        }
                        return;
                    }

                    var paragraph = document.createElement('p');
                    appendMultilineText(paragraph, block);
                    container.appendChild(paragraph);
                });
            }

            function createArticleBodyElement() {
                var wrapper = document.createElement('div');
                wrapper.className = 'vt-article__body vt-article-preview-body';
                fillArticleBody(wrapper, intro);
                return wrapper;
            }

            function createTextImageElement() {
                var sideText = intro.trim();
                var hasText = sideText !== '';
                var wrapper = document.createElement('div');
                wrapper.className = 'vt-text-image vt-text-image--' + (hasText ? textSide : 'media-only');
                wrapper.style.setProperty('--vt-text-width', textWidth + '%');

                if (hasText) {
                    var textColumn = document.createElement('div');
                    textColumn.className = 'vt-text-image__text' + (composerContext === 'article' ? ' vt-article__body' : '');
                    if (composerContext === 'article') {
                        fillArticleBody(textColumn, intro);
                    } else {
                        var paragraph = document.createElement('p');
                        appendMultilineText(paragraph, sideText);
                        textColumn.appendChild(paragraph);
                    }
                    wrapper.appendChild(textColumn);
                }

                var media = document.createElement('div');
                media.className = 'vt-text-image__media';
                var gallery = document.createElement('div');
                gallery.className = 'vt-masonry vt-text-image__gallery';
                selected.forEach(function (id, index) {
                    var item = createItem(id, index, 'vt-masonry__item', '');
                    if (item) {
                        gallery.appendChild(item);
                    }
                });
                media.appendChild(gallery);
                wrapper.appendChild(media);

                return wrapper;
            }

            function updateTextImageLayout() {
                if (!previewWrap) {
                    return;
                }
                var wrapper = previewWrap.querySelector('.vt-text-image');
                if (!wrapper) {
                    return;
                }
                var hasText = !!wrapper.querySelector('.vt-text-image__text');
                wrapper.className = 'vt-text-image vt-text-image--' + (hasText ? textSide : 'media-only');
                wrapper.style.setProperty('--vt-text-width', textWidth + '%');
            }

            function createStoryElement() {
                var container = document.createElement('div');
                container.className = 'vt-story vt-story--' + storyFormat + (showCaptions ? '' : ' vt-story--no-captions');
                selected.forEach(function (id, index) {
                    var data = dataFor(id);
                    if (!data) {
                        return;
                    }
                    var figure = document.createElement('figure');
                    figure.className = 'vt-story__item';
                    var item = createItem(id, index, 'vt-story__photo', '');
                    if (item) {
                        figure.appendChild(item);
                    }
                    if (showCaptions && (data.title || data.author)) {
                        var caption = document.createElement('figcaption');
                        caption.className = 'vt-story__caption';
                        if (data.title) {
                            var title = document.createElement('strong');
                            title.textContent = data.title;
                            caption.appendChild(title);
                        }
                        if (data.author) {
                            var author = document.createElement('span');
                            author.textContent = data.author;
                            caption.appendChild(author);
                        }
                        figure.appendChild(caption);
                    }
                    container.appendChild(figure);
                });
                return container;
            }

            function createViewerElement() {
                var viewer = document.createElement('div');
                viewer.className = 'vt-viewer';
                viewer.setAttribute('data-vt-viewer', '');
                viewer.setAttribute('data-vt-viewer-delay', String(viewerDelay));
                viewer.setAttribute('tabindex', '0');
                viewer.setAttribute('role', 'group');
                viewer.setAttribute('aria-roledescription', 'carrousel');
                viewer.setAttribute('aria-label', 'Visionneuse des photos');

                var stage = document.createElement('div');
                stage.className = 'vt-viewer__stage';

                selected.forEach(function (id, index) {
                    var data = dataFor(id);
                    if (!data) {
                        return;
                    }
                    var slide = document.createElement('figure');
                    slide.className = 'vt-viewer__slide' + (index === 0 ? ' is-active' : '');
                    slide.setAttribute('data-vt-viewer-slide', '');
                    slide.hidden = index !== 0;
                    slide.setAttribute('aria-hidden', index === 0 ? 'false' : 'true');
                    var item = createItem(id, index, 'vt-viewer__photo', '');
                    if (item) {
                        slide.appendChild(item);
                    }
                    if (data.title || data.author) {
                        var caption = document.createElement('figcaption');
                        if (data.title) {
                            var title = document.createElement('strong');
                            title.textContent = data.title;
                            caption.appendChild(title);
                        }
                        if (data.author) {
                            var author = document.createElement('span');
                            author.textContent = data.author;
                            caption.appendChild(author);
                        }
                        slide.appendChild(caption);
                    }
                    stage.appendChild(slide);
                });
                viewer.appendChild(stage);

                var controls = document.createElement('div');
                controls.className = 'vt-viewer__controls';
                var prev = makeButton('‹', 'vt-viewer__btn', 'data-vt-viewer-prev', '');
                prev.setAttribute('aria-label', 'Photo précédente');
                var counter = document.createElement('span');
                counter.className = 'vt-viewer__counter';
                counter.setAttribute('data-vt-viewer-counter', '');
                counter.setAttribute('aria-live', 'polite');
                counter.textContent = '1 / ' + selected.length;
                var next = makeButton('›', 'vt-viewer__btn', 'data-vt-viewer-next', '');
                next.setAttribute('aria-label', 'Photo suivante');
                controls.appendChild(prev);
                controls.appendChild(counter);
                controls.appendChild(next);
                viewer.appendChild(controls);
                return viewer;
            }

            function createStackElement() {
                var stack = document.createElement('div');
                stack.className = 'vt-stack';
                stack.setAttribute('data-vt-stack', '');
                stack.setAttribute('tabindex', '0');
                stack.setAttribute('role', 'group');
                stack.setAttribute('aria-label', 'Pile de tirages papier');
                selected.forEach(function (id, index) {
                    var seed = parseInt(id, 10) || (index + 1);
                    var rotation = stackRotation(seed).toFixed(1);
                    var item = createItem(
                        id,
                        index,
                        'vt-stack__item',
                        '--vt-stack-rot: ' + rotation + 'deg; --vt-stack-depth: ' + index + ';'
                    );
                    if (item) {
                        item.setAttribute('data-vt-stack-item', '');
                        if (index === 0) {
                            item.classList.add('is-top');
                        }
                        stack.appendChild(item);
                    }
                });
                return stack;
            }

            function createBookElement() {
                var book = document.createElement('div');
                book.className = 'vt-book';
                book.setAttribute('data-vt-book', '');
                book.setAttribute('tabindex', '0');
                book.setAttribute('role', 'group');
                book.setAttribute('aria-label', 'Livre de photographies');

                var stage = document.createElement('div');
                stage.className = 'vt-book__stage';
                var pageCount = Math.ceil(selected.length / 2);

                for (var pageIndex = 0; pageIndex < pageCount; pageIndex++) {
                    var pair = selected.slice(pageIndex * 2, pageIndex * 2 + 2);
                    var isSingle = pair.length === 1;
                    var active = pageIndex === 0;
                    var page = document.createElement('div');
                    page.className = 'vt-book__page' + (active ? ' is-active' : '') + (isSingle ? ' vt-book__page--single' : '');
                    page.setAttribute('data-vt-book-page', '');
                    page.hidden = !active;
                    page.setAttribute('aria-hidden', active ? 'false' : 'true');

                    var spread = document.createElement('div');
                    spread.className = 'vt-book__spread' + (isSingle ? ' vt-book__spread--single' : '');
                    if (isSingle) {
                        var blank = document.createElement('div');
                        blank.className = 'vt-book__leaf vt-book__leaf--left vt-book__leaf--blank';
                        blank.setAttribute('aria-hidden', 'true');
                        spread.appendChild(blank);
                    }
                    pair.forEach(function (id, leafIndex) {
                        if (!dataFor(id)) {
                            return;
                        }
                        var slot = isSingle ? 'right' : (leafIndex === 0 ? 'left' : 'right');
                        var leaf = document.createElement('figure');
                        leaf.className = 'vt-book__leaf vt-book__leaf--' + slot;
                        var item = createItem(id, pageIndex * 2 + leafIndex, 'vt-book__photo', '');
                        if (item) {
                            leaf.appendChild(item);
                        }
                        spread.appendChild(leaf);
                    });
                    page.appendChild(spread);
                    stage.appendChild(page);
                }
                book.appendChild(stage);

                var controls = document.createElement('div');
                controls.className = 'vt-book__controls';
                var prev = makeButton('‹', 'vt-viewer__btn', 'data-vt-book-prev', '');
                prev.setAttribute('aria-label', 'Page précédente');
                var counter = document.createElement('span');
                counter.className = 'vt-viewer__counter';
                counter.setAttribute('data-vt-book-counter', '');
                counter.setAttribute('aria-live', 'polite');
                counter.textContent = '1 / ' + pageCount;
                var next = makeButton('›', 'vt-viewer__btn', 'data-vt-book-next', '');
                next.setAttribute('aria-label', 'Page suivante');
                controls.appendChild(prev);
                controls.appendChild(counter);
                controls.appendChild(next);
                book.appendChild(controls);
                return book;
            }

            function renderPreviewHeader() {
                if (!previewWrap) {
                    return;
                }

                var headerTitle = composerContext === 'page' || composerContext === 'article'
                    ? pageTitle.trim()
                    : '';
                var headerSubtitle = composerContext === 'page'
                    && mode !== 'editorial'
                    && mode !== 'text_image'
                    ? pageSubtitle.trim()
                    : '';
                var existing = previewWrap.querySelector('[data-vt-composer-header]');

                if (headerTitle === '' && headerSubtitle === '') {
                    if (existing && existing.parentNode) {
                        existing.parentNode.removeChild(existing);
                    }
                    return;
                }

                var head = existing;
                if (!head) {
                    head = document.createElement('div');
                    head.setAttribute('data-vt-composer-header', '');
                    previewWrap.insertBefore(head, previewWrap.firstChild);
                }
                head.className = 'vt-section__head vt-photo-composer__header';
                head.innerHTML = '';

                var inner = document.createElement('div');
                if (headerTitle !== '') {
                    var heading = document.createElement('h2');
                    heading.className = 'vt-section__title';
                    heading.textContent = headerTitle;
                    inner.appendChild(heading);
                }
                if (headerSubtitle !== '') {
                    var subtitle = document.createElement('p');
                    subtitle.className = 'vt-section__subtitle';
                    subtitle.textContent = headerSubtitle;
                    inner.appendChild(subtitle);
                }
                head.appendChild(inner);
            }

            function renderPreview() {
                if (!previewWrap) {
                    return;
                }
                previewWrap.innerHTML = '';
                previewWrap.className = 'vt-photo-composer__preview';
                if (pageEl) {
                    pageEl.className = 'vt-photo-composer__page vt-photo-composer__page--' + (width === 'normal' ? 'normal' : 'wide');
                }

                renderPreviewHeader();

                if (!selected.length) {
                    if (composerContext === 'article' && intro.trim() !== '') {
                        previewWrap.appendChild(createArticleBodyElement());
                    }
                    var empty = document.createElement('div');
                    empty.className = 'vt-photo-composer__empty';
                    empty.textContent = emptyPreviewText;
                    previewWrap.appendChild(empty);
                    updateState();
                    restorePendingFocus();
                    restorePendingAdded();
                    return;
                }

                var container;
                var horizontal = isHorizontalMode(mode);

                if (mode !== 'editorial' && mode !== 'text_image' && introOutsideEditorial && intro.trim() !== '') {
                    var introBlock = document.createElement('p');
                    introBlock.className = 'vt-series-intro';
                    introBlock.textContent = intro.trim();
                    previewWrap.appendChild(introBlock);
                }

                if (composerContext === 'article' && mode !== 'text_image' && intro.trim() !== '') {
                    previewWrap.appendChild(createArticleBodyElement());
                }

                if (mode === 'text_image') {
                    container = createTextImageElement();
                    horizontal = false;
                } else if (composerContext === 'article' && mode === 'classic') {
                    container = document.createElement('div');
                    container.className = 'vt-article__gallery vt-article__gallery--preview';
                    selected.forEach(function (id, index) {
                        var data = dataFor(id);
                        var ratio = data && data.ratio > 0 ? data.ratio : (4 / 3);
                        var item = createItem(id, index, 'vt-article__gallery-item', '--vt-gallery-ratio: ' + ratio + ';');
                        if (item) { container.appendChild(item); }
                    });
                } else if (mode === 'story') {
                    container = createStoryElement();
                } else if (mode === 'viewer') {
                    container = createViewerElement();
                } else if (mode === 'stack') {
                    container = createStackElement();
                } else if (mode === 'book') {
                    container = createBookElement();
                } else if (mode === 'masonry') {
                    container = document.createElement('div');
                    container.className = 'vt-masonry';
                    container.style.setProperty('--vt-columns', String(columns));
                    selected.forEach(function (id, index) {
                        var item = createItem(id, index, 'vt-masonry__item', '');
                        if (item) { container.appendChild(item); }
                    });
                } else if (mode === 'grid') {
                    container = document.createElement('div');
                    container.className = 'vt-grid';
                    selected.forEach(function (id, index) {
                        var item = createItem(id, index, '', '');
                        if (item) { container.appendChild(item); }
                    });
                } else if (mode === 'row') {
                    container = document.createElement('div');
                    container.className = 'vt-row';
                    selected.forEach(function (id, index) {
                        var item = createItem(id, index, '', '');
                        if (item) { container.appendChild(item); }
                    });
                } else if (mode === 'carousel') {
                    container = document.createElement('div');
                    container.className = 'vt-carousel-shell';
                    container.setAttribute('data-vt-carousel', '');
                    var prev = makeButton('‹', 'vt-carousel-btn vt-carousel-btn--prev', 'data-vt-carousel-prev', '');
                    prev.setAttribute('aria-label', 'Photos précédentes');
                    var next = makeButton('›', 'vt-carousel-btn vt-carousel-btn--next', 'data-vt-carousel-next', '');
                    next.setAttribute('aria-label', 'Photos suivantes');
                    var track = document.createElement('div');
                    track.className = 'vt-carousel-track';
                    selected.forEach(function (id, index) {
                        var item = createItem(id, index, '', '');
                        if (item) { track.appendChild(item); }
                    });
                    container.appendChild(prev);
                    container.appendChild(track);
                    container.appendChild(next);
                } else if (mode === 'vellum') {
                    container = document.createElement('div');
                    var density = selected.length >= 7 ? 'dense' : (selected.length >= 4 ? 'medium' : 'light');
                    container.className = 'vt-member-series__row vt-vellum-row vt-vellum-row--' + density;
                    container.setAttribute('data-vt-vellum', '');
                    container.style.setProperty('--vt-vellum-duration', vellumDuration + 'ms');
                    selected.forEach(function (id, index) {
                        var item = createItem(id, index, 'vt-photo--vellum is-revealed', '');
                        if (item) { container.appendChild(item); }
                    });
                } else if (mode === 'vellum_grid') {
                    container = document.createElement('div');
                    var gridCols = selected.length <= 1 ? 1 : ([2, 4].indexOf(selected.length) !== -1 ? 2 : 3);
                    container.className = 'vt-vellum-grid vt-vellum-grid--' + gridCols;
                    container.setAttribute('data-vt-vellum', '');
                    container.style.setProperty('--vt-vellum-duration', vellumDuration + 'ms');
                    selected.forEach(function (id, index) {
                        var item = createItem(id, index, 'vt-photo--vellum is-revealed', '');
                        if (item) { container.appendChild(item); }
                    });
                } else if (mode === 'film') {
                    container = document.createElement('div');
                    container.className = 'vt-film';
                    selected.forEach(function (id, index) {
                        var item = createItem(id, index, 'vt-film__frame', '');
                        if (item) { container.appendChild(item); }
                    });
                } else if (mode === 'polaroid') {
                    container = document.createElement('div');
                    container.className = 'vt-polaroid-row';
                    selected.forEach(function (id, index) {
                        var rot = index % 2 === 0 ? '-1.6' : '1.8';
                        var item = createItem(id, index, 'vt-polaroid', '--vt-pol-rot: ' + rot + 'deg;');
                        if (item) { container.appendChild(item); }
                    });
                } else if (mode === 'fan') {
                    container = document.createElement('div');
                    container.className = 'vt-fan';
                    var fanCount = selected.length;
                    selected.forEach(function (id, index) {
                        var offset = index - ((fanCount - 1) / 2);
                        var restRot = (offset * 3.5).toFixed(2);
                        var openRot = (offset * 11).toFixed(2);
                        var restY = (offset * 2).toFixed(2);
                        var openY = (offset * 6).toFixed(2);
                        var style = '--vt-rest-rot: ' + restRot + 'deg; --vt-open-rot: ' + openRot + 'deg; --vt-rest-y: ' + restY + 'px; --vt-open-y: ' + openY + 'px; z-index: ' + (index + 1) + ';';
                        var item = createItem(id, index, 'vt-fan__item', style);
                        if (item) { container.appendChild(item); }
                    });
                } else {
                    container = renderEditorial();
                }

                previewWrap.classList.add('vt-photo-composer__preview--' + mode);
                previewWrap.appendChild(container);
                previewWrap.style.setProperty('--vt-composer-horizontal', horizontal ? '1' : '0');
                initViewers(previewWrap);
                initStacks(previewWrap);
                initBooks(previewWrap);

                if (mode === 'carousel') {
                    var shell = previewWrap.querySelector('[data-vt-carousel]');
                    var ctrack = shell ? shell.querySelector('.vt-carousel-track') : null;
                    var cprev = shell ? shell.querySelector('[data-vt-carousel-prev]') : null;
                    var cnext = shell ? shell.querySelector('[data-vt-carousel-next]') : null;
                    if (ctrack && cprev) {
                        cprev.addEventListener('click', function () { ctrack.scrollBy({ left: -Math.max(220, ctrack.clientWidth * 0.8), behavior: 'smooth' }); });
                    }
                    if (ctrack && cnext) {
                        cnext.addEventListener('click', function () { ctrack.scrollBy({ left: Math.max(220, ctrack.clientWidth * 0.8), behavior: 'smooth' }); });
                    }
                }

                updateState();
                restorePendingFocus();
                restorePendingAdded();
            }

            function matchesFilters(card) {
                var status = filterStatus ? filterStatus.value : 'available';
                var available = card.getAttribute('data-available') === '1';
                if (status === 'available' && !available) {
                    return false;
                }
                if (status === 'unavailable' && available) {
                    return false;
                }
                var author = filterAuthor ? filterAuthor.value : '';
                if (author !== '' && (card.getAttribute('data-author-id') || '') !== author) {
                    return false;
                }
                var color = filterColor ? filterColor.value : '';
                if (color !== '' && (card.getAttribute('data-color-mode') || 'color') !== color) {
                    return false;
                }
                var format = filterFormat ? filterFormat.value : '';
                if (format !== '' && (card.getAttribute('data-format') || '') !== format) {
                    return false;
                }
                return true;
            }

            function updateLimitState() {
                var remaining = maxPhotos > 0 ? Math.max(0, maxPhotos - selected.length) : 0;

                if (selectedCountEl) {
                    var text = selected.length
                        + (maxPhotos > 0 ? ' / ' + maxPhotos : '')
                        + ' photo' + (selected.length > 1 ? 's' : '');
                    if (maxPhotos > 0 && remaining > 0) {
                        text += ' · ' + remaining + ' place' + (remaining > 1 ? 's' : '') + ' restante' + (remaining > 1 ? 's' : '');
                    }
                    selectedCountEl.textContent = text;
                }

                if (limitEl) {
                    var reached = maxPhotos > 0 && remaining === 0;
                    limitEl.hidden = !reached;
                    limitEl.textContent = reached
                        ? 'Limite de ' + maxPhotos + ' photo' + (maxPhotos > 1 ? 's' : '')
                            + ' atteinte pour ' + contextNoun + '.'
                            + ' Retirez une photo de l’aperçu pour en ajouter une autre.'
                        : '';
                }
            }

            function updateRibbon() {
                var visible = 0;
                var limitReached = maxPhotos > 0 && selected.length >= maxPhotos;
                var limitTitle = 'Limite de ' + maxPhotos + ' photo' + (maxPhotos > 1 ? 's' : '') + ' atteinte';
                Object.keys(cards).forEach(function (id) {
                    var card = cards[id];
                    var isSelected = selected.indexOf(id) !== -1;
                    var available = card.getAttribute('data-available') === '1';
                    var pass = matchesFilters(card);
                    var show = !isSelected && pass;
                    var limitBlocked = available && limitReached && !isSelected;
                    card.hidden = !show;
                    card.classList.toggle('is-selected', isSelected);
                    card.classList.toggle('is-limit-reached', limitBlocked);
                    if (limitBlocked) {
                        card.setAttribute('title', limitTitle);
                    } else {
                        card.removeAttribute('title');
                    }
                    if (available && !isSelected && !limitReached) {
                        card.setAttribute('draggable', 'true');
                    } else {
                        card.removeAttribute('draggable');
                    }
                    var add = card.querySelector('[data-vt-composer-add]');
                    if (add) {
                        add.disabled = !available || limitReached;
                        if (available && limitReached) {
                            add.setAttribute('title', limitTitle);
                        } else {
                            add.removeAttribute('title');
                        }
                    }
                    if (show) {
                        visible++;
                    }
                });
                if (ribbonCountEl) {
                    ribbonCountEl.textContent = visible + ' photo' + (visible > 1 ? 's' : '') + ' affichée' + (visible > 1 ? 's' : '');
                }
                if (ribbonEmptyEl) {
                    ribbonEmptyEl.hidden = visible > 0;
                }
            }

            function updateState() {
                if (inputsWrap) {
                    inputsWrap.innerHTML = '';
                    selected.forEach(function (id) {
                        var input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'image_ids[]';
                        input.value = id;
                        input.setAttribute('data-vt-composer-input', '');
                        inputsWrap.appendChild(input);
                    });
                }
                if (coverInput) {
                    coverInput.value = coverId;
                }
                updateLimitState();
                updateRibbon();
            }

            function addItem(id) {
                if (!cards[id] || cards[id].getAttribute('data-available') !== '1') {
                    return;
                }
                if (selected.indexOf(id) !== -1 || (maxPhotos > 0 && selected.length >= maxPhotos)) {
                    return;
                }
                selected.push(id);
                pendingAddedId = String(id);
                renderPreview();
                announceAdded();
            }

            function removeItem(id) {
                selected = selected.filter(function (value) { return value !== id; });
                if (coverId === id) {
                    coverId = '';
                }
                renderPreview();
            }

            function moveItem(id, delta) {
                var index = selected.indexOf(id);
                var next = index + delta;
                if (index === -1 || next < 0 || next >= selected.length) {
                    return;
                }
                selected.splice(index, 1);
                selected.splice(next, 0, id);
                pendingFocusId = String(id);
                pendingFocusSelector = delta < 0
                    ? '[data-vt-composer-move="-1"]'
                    : '[data-vt-composer-move="1"]';
                renderPreview();
            }

            function autoScrollPreview(clientX) {
                var scrollers = previewWrap.querySelectorAll('.vt-row, .vt-carousel-track, .vt-film');

                for (var i = 0; i < scrollers.length; i++) {
                    var scroller = scrollers[i];

                    if (scroller.scrollWidth <= scroller.clientWidth + 2) {
                        continue;
                    }

                    var rect = scroller.getBoundingClientRect();

                    if (clientX < rect.left || clientX > rect.right) {
                        continue;
                    }

                    if (clientX < rect.left + 48) {
                        scroller.scrollLeft -= 24;
                    } else if (clientX > rect.right - 48) {
                        scroller.scrollLeft += 24;
                    }
                    break;
                }
            }

            function clearDropIndicators() {
                previewWrap.classList.remove('is-dragover');
                ribbon.classList.remove('is-dragover');
                Array.prototype.slice.call(previewWrap.querySelectorAll('[data-vt-composer-item]')).forEach(function (item) {
                    item.classList.remove('is-drop-before', 'is-drop-after');
                });
                dropTargetId = null;
                dropAfter = false;
            }

            function findDropTarget(clientX, clientY) {
                var items = Array.prototype.slice.call(previewWrap.querySelectorAll('[data-vt-composer-item]'));
                var target = null;
                var best = Infinity;
                items.forEach(function (item) {
                    var rect = item.getBoundingClientRect();
                    var cx = rect.left + (rect.width / 2);
                    var cy = rect.top + (rect.height / 2);
                    var dist = Math.pow(clientX - cx, 2) + Math.pow(clientY - cy, 2);
                    if (dist < best) {
                        best = dist;
                        target = item;
                    }
                });
                if (!target) {
                    return null;
                }
                var targetRect = target.getBoundingClientRect();
                var after = isHorizontalMode(mode)
                    ? clientX > targetRect.left + (targetRect.width / 2)
                    : clientY > targetRect.top + (targetRect.height / 2);
                return { item: target, after: after };
            }

            if (modeSelect) {
                bindLiveControl(modeSelect, function () {
                    readExternalControls();
                    renderPreview();
                });
            }
            if (columnsSelect) {
                bindLiveControl(columnsSelect, function () {
                    readExternalControls();
                    renderPreview();
                });
            }
            if (widthSelect) {
                bindLiveControl(widthSelect, function () {
                    readExternalControls();
                    renderPreview();
                });
            }
            if (titleInput) {
                bindLiveControl(titleInput, function () {
                    readExternalControls();
                    if (composerContext === 'page' || composerContext === 'article') {
                        renderPreviewHeader();
                    } else {
                        renderPreview();
                    }
                });
            }
            if (introInput) {
                bindLiveControl(introInput, function () {
                    readExternalControls();
                    if (composerContext === 'article'
                        || mode === 'editorial'
                        || mode === 'text_image'
                        || introOutsideEditorial) {
                        renderPreview();
                    } else if (composerContext === 'page') {
                        renderPreviewHeader();
                    }
                });
            }
            [textSideInput, textWidthInput].forEach(function (input) {
                if (input) {
                    bindLiveControl(input, function () {
                        readExternalControls();
                        if (mode === 'text_image') {
                            updateTextImageLayout();
                        }
                    });
                }
            });
            [storyFormatInput, showCaptionsInput, viewerDelayInput].forEach(function (input) {
                if (input) {
                    bindLiveControl(input, function () {
                        readExternalControls();
                        if (mode === 'story' || mode === 'viewer') {
                            renderPreview();
                        }
                    });
                }
            });
            var filterBindings = [];
            [filterAuthor, filterColor, filterFormat, filterStatus].forEach(function (select) {
                if (select) {
                    filterBindings.push({
                        select: select,
                        sync: bindLiveControl(select, updateRibbon)
                    });
                }
            });
            if (filterReset) {
                filterReset.addEventListener('click', function () {
                    filterBindings.forEach(function (binding) {
                        binding.select.value = binding.select === filterStatus ? 'available' : '';
                        binding.sync();
                    });
                    updateRibbon();
                });
            }

            ribbon.addEventListener('click', function (event) {
                var add = event.target.closest('[data-vt-composer-add]');
                if (add) {
                    var card = add.closest('[data-vt-composer-ribbon-card]');
                    if (card) {
                        addItem(card.getAttribute('data-image-id') || '');
                    }
                }
            });

            root.addEventListener('dragstart', function (event) {
                var item = event.target.closest('[data-vt-composer-item]');
                var card = event.target.closest('[data-vt-composer-ribbon-card]');
                if (item && previewWrap.contains(item)) {
                    if (event.target.closest('button')) {
                        event.preventDefault();
                        return;
                    }
                    dragId = item.getAttribute('data-image-id');
                    dragSource = 'preview';
                } else if (card && ribbon.contains(card)
                    && card.getAttribute('data-available') === '1'
                    && !(maxPhotos > 0 && selected.length >= maxPhotos)) {
                    dragId = card.getAttribute('data-image-id');
                    dragSource = 'ribbon';
                } else {
                    return;
                }
                event.dataTransfer.effectAllowed = dragSource === 'ribbon' ? 'copy' : 'move';
                try {
                    event.dataTransfer.setData('text/plain', dragId);
                } catch (exception) {}
                if (event.dataTransfer.setDragImage) {
                    var ghost = dragSource === 'ribbon' ? card : item;
                    if (ghost) {
                        var ghostRect = ghost.getBoundingClientRect();
                        try {
                            event.dataTransfer.setDragImage(
                                ghost,
                                Math.min(ghostRect.width / 2, 60),
                                Math.min(ghostRect.height / 2, 40)
                            );
                        } catch (exception) {}
                    }
                }
                if (item) {
                    item.classList.add('is-dragging');
                }
                event.stopPropagation();
            });

            root.addEventListener('dragend', function () {
                Array.prototype.slice.call(previewWrap.querySelectorAll('.is-dragging')).forEach(function (item) {
                    item.classList.remove('is-dragging');
                });
                dragId = null;
                dragSource = null;
                clearDropIndicators();
            });

            previewWrap.addEventListener('dragover', function (event) {
                if (!dragId) {
                    return;
                }
                event.preventDefault();
                event.dataTransfer.dropEffect = dragSource === 'ribbon' ? 'copy' : 'move';
                previewWrap.classList.add('is-dragover');
                autoScrollPreview(event.clientX);
                var target = findDropTarget(event.clientX, event.clientY);
                Array.prototype.slice.call(previewWrap.querySelectorAll('[data-vt-composer-item]')).forEach(function (item) {
                    item.classList.remove('is-drop-before', 'is-drop-after');
                });
                if (target) {
                    dropTargetId = target.item.getAttribute('data-image-id');
                    dropAfter = target.after;
                    target.item.classList.add(target.after ? 'is-drop-after' : 'is-drop-before');
                } else {
                    dropTargetId = null;
                    dropAfter = false;
                }
            });

            previewWrap.addEventListener('drop', function (event) {
                if (!dragId) {
                    return;
                }
                event.preventDefault();
                event.stopPropagation();
                var id = dragId;
                var source = dragSource;
                var targetId = dropTargetId;
                var after = dropAfter;
                var addsPhoto = source === 'ribbon' && selected.indexOf(id) === -1;
                if (addsPhoto && maxPhotos > 0 && selected.length >= maxPhotos) {
                    dragId = null;
                    dragSource = null;
                    clearDropIndicators();
                    return;
                }
                if (!(source === 'preview' && targetId === id)) {
                    if (source === 'preview') {
                        selected = selected.filter(function (value) { return value !== id; });
                    }
                    if (selected.indexOf(id) === -1) {
                        if (targetId && targetId !== id && selected.indexOf(targetId) !== -1) {
                            var targetIndex = selected.indexOf(targetId);
                            selected.splice(targetIndex + (after ? 1 : 0), 0, id);
                        } else {
                            selected.push(id);
                        }
                    }
                }
                dragId = null;
                dragSource = null;
                clearDropIndicators();
                if (addsPhoto) {
                    pendingAddedId = String(id);
                }
                renderPreview();
                if (addsPhoto) {
                    announceAdded();
                }
            });

            ribbon.addEventListener('dragover', function (event) {
                if (dragSource !== 'preview') {
                    return;
                }
                event.preventDefault();
                ribbon.classList.add('is-dragover');
            });

            ribbon.addEventListener('dragleave', function (event) {
                if (!ribbon.contains(event.relatedTarget)) {
                    ribbon.classList.remove('is-dragover');
                }
            });

            ribbon.addEventListener('drop', function (event) {
                if (dragSource !== 'preview' || !dragId) {
                    return;
                }
                event.preventDefault();
                var id = dragId;
                dragId = null;
                dragSource = null;
                ribbon.classList.remove('is-dragover');
                removeItem(id);
            });

            previewWrap.addEventListener('click', function (event) {
                var item = event.target.closest('[data-vt-composer-item]');
                if (!item) {
                    return;
                }
                var id = item.getAttribute('data-image-id') || '';
                var remove = event.target.closest('[data-vt-composer-remove]');
                if (remove) {
                    removeItem(id);
                    return;
                }
                var move = event.target.closest('[data-vt-composer-move]');
                if (move) {
                    moveItem(id, parseInt(move.getAttribute('data-vt-composer-move') || '0', 10));
                    return;
                }
                var cover = event.target.closest('[data-vt-composer-cover]');
                if (cover) {
                    coverId = coverId === id ? '' : id;
                    renderPreview();
                }
            });

            readExternalControls();
            renderPreview();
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
            initPhotoComposers,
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
