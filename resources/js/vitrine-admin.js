(function (window, document) {
    'use strict';

    if (!window.VitrineRuntime) {
        return;
    }

    var bindLiveControl = window.VitrineRuntime.bindLiveControl;
    var askConfirm = function (message, options) {
        return window.VitrineRuntime.askConfirm(message, options);
    };
    var askAlert = function (message) {
        return window.VitrineRuntime.askAlert(message);
    };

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

    function initSortableTables() {
        if (!window.VitrineSortable || typeof window.VitrineSortable.init !== 'function') {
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

                window.VitrineSortable.init({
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
                return !select || select.value === 'text_image' || select.value === 'text_image_frame';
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

    function initMemberReturnBanner() {
        var bar = document.querySelector('[data-vt-member-return]');
        if (bar) {
            var key = bar.getAttribute('data-vt-return-key') || '';
            var url = bar.getAttribute('data-vt-return-url') || '';
            var link = bar.querySelector('[data-vt-return-builder]');
            if (key !== '') {
                var storageKey = 'vt.memberReturn.' + key;
                try {
                    if (url !== '') {
                        window.sessionStorage.setItem(storageKey, url);
                    } else {
                        url = window.sessionStorage.getItem(storageKey) || '';
                    }
                } catch (error) {
                    url = url || '';
                }
                if (url !== '') {
                    if (link) {
                        link.setAttribute('href', url);
                    }
                    bar.hidden = false;
                } else {
                    bar.hidden = true;
                }
            }
        }
        if (window.vtMemberReturnBound) {
            return;
        }
        window.vtMemberReturnBound = true;
        document.addEventListener('click', function (event) {
            var target = event.target;
            var link = target && target.closest ? target.closest('[data-vt-return-builder]') : null;
            if (!link) {
                return;
            }
            var banner = link.closest('[data-vt-member-return]');
            if (!banner || banner.hidden) {
                return;
            }
            var href = link.getAttribute('href') || '';
            if (href === '' || href === '#') {
                return;
            }
            event.preventDefault();
            try {
                window.close();
            } catch (error) {
                // Fermeture refusée par le navigateur : on navigue vers le constructeur.
            }
            window.setTimeout(function () {
                window.location.href = href;
            }, 250);
        });
    }

    function initConfigTabs() {
        var scope = document.querySelector('.vt-config-form');
        if (!scope || scope.getAttribute('data-vt-config-tabs-init') === '1') {
            return;
        }
        scope.setAttribute('data-vt-config-tabs-init', '1');
        var input = scope.querySelector('[data-vt-config-active-tab]');
        function activate(name, focus) {
            var found = false;
            scope.querySelectorAll('[data-vt-config-tab]').forEach(function (tab) {
                var active = tab.getAttribute('data-vt-config-tab') === name;
                if (active) found = true;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
                if (active && focus) tab.focus();
            });
            if (!found) return;
            scope.querySelectorAll('[data-vt-config-panel]').forEach(function (panel) {
                panel.hidden = panel.getAttribute('data-vt-config-panel') !== name;
            });
            if (input) input.value = name;
        }
        scope.addEventListener('click', function (event) {
            var btn = event.target.closest ? event.target.closest('[data-vt-config-tab]') : null;
            if (!btn) return;
            activate(btn.getAttribute('data-vt-config-tab'), false);
        });
        function applyHash() {
            var hash = String(window.location.hash || '');
            if (!hash) return;
            var panel = null;
            try { panel = document.querySelector(hash); } catch (e) { panel = null; }
            if (panel && panel.hasAttribute('data-vt-config-panel')) {
                activate(panel.getAttribute('data-vt-config-panel'), false);
            }
        }
        applyHash();
        window.addEventListener('hashchange', applyHash);
    }

    function initAdmin() {
        initConfigTabs();
        initBrandSettingsPreview();
        initMemberReturnBanner();
        initExtraLinkFields();
        installPostTagDelegation();
        initSortableTables();
        initColorFields();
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
