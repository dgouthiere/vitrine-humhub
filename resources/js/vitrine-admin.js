(function (window, document) {
    'use strict';

    if (!window.VitrineRuntime) {
        return;
    }

    var bindLiveControl = window.VitrineRuntime.bindLiveControl;
    var askConfirm = window.VitrineRuntime.askConfirm;
    var askAlert = window.VitrineRuntime.askAlert;
    var initViewers = window.VitrineRuntime.initViewers;
    var initStacks = window.VitrineRuntime.initStacks;
    var initBooks = window.VitrineRuntime.initBooks;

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

    function initExtraLinkFields() {
        if (window.vtExtraLinkFieldsBound === true) {
            return;
        }
        window.vtExtraLinkFieldsBound = true;

        document.addEventListener('click', function (event) {
            var addButton = event.target && typeof event.target.closest === 'function'
                ? event.target.closest('[data-vt-add-extra-link]')
                : null;
            if (addButton) {
                event.preventDefault();
                var widget = addButton.closest('[data-vt-extra-links]');
                var rows = widget ? widget.querySelector('[data-vt-extra-link-rows]') : null;
                var template = widget ? widget.querySelector('[data-vt-extra-link-template]') : null;
                if (!rows || !template) {
                    return;
                }
                var index = 'new-' + Date.now() + '-' + Math.floor(Math.random() * 10000);
                var html = (template.innerHTML || '').replace(/__INDEX__/g, index);
                var temp = document.createElement('div');
                temp.innerHTML = html.trim();
                var newRow = temp.firstElementChild;
                if (newRow) {
                    rows.appendChild(newRow);
                    var firstInput = newRow.querySelector('input');
                    if (firstInput) {
                        firstInput.focus();
                    }
                }
                return;
            }

            var removeButton = event.target && typeof event.target.closest === 'function'
                ? event.target.closest('[data-vt-remove-extra-link]')
                : null;
            if (removeButton) {
                event.preventDefault();
                var row = removeButton.closest('[data-vt-extra-link-row]');
                if (row && row.parentNode) {
                    row.parentNode.removeChild(row);
                }
            }
        });
    }

    function initBrandSettingsPreview() {
        if (window.vtBrandSettingsPreviewBound === true) {
            return;
        }
        window.vtBrandSettingsPreviewBound = true;

        document.addEventListener('change', function (event) {
            var select = event.target && typeof event.target.closest === 'function'
                ? event.target.closest('[data-vt-brand-font-select]')
                : null;
            if (!select) {
                return;
            }
            var option = select.options[select.selectedIndex];
            var preview = document.querySelector('[data-vt-brand-font-preview]');
            if (option && preview) {
                var stack = option.getAttribute('data-font-stack') || '';
                if (stack) {
                    preview.style.fontFamily = stack;
                }
            }
        });
    }

    function initAdmin() {
        initBrandSettingsPreview();
        initExtraLinkFields();
        installEventBuilderDelegation();
        installPostTagDelegation();
        installPostJournalControls();
        installSourceModalControls();
        initEventStatusAutoRefresh();
        initSortableTables();
        initColorFields();
        initEventPosterRows();
        initPhotoFilters();
        initPresentationOptionControls();
        initPresentationHelp();
        initPresentationCatalogAdmin();
        initTextImageControls();
        initEventTagFields();
    }

    window.VitrineExternalInitializers = window.VitrineExternalInitializers || [];
    if (window.VitrineExternalInitializers.indexOf(initAdmin) === -1) {
        window.VitrineExternalInitializers.push(initAdmin);
    }

    if (document.readyState !== 'loading') {
        try {
            initAdmin();
        } catch (error) {
            if (window.console && typeof window.console.error === 'function') {
                window.console.error(error);
            }
        }
    }
}(window, document));
