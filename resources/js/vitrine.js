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

    function escapeConfirmHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getHumhubModal() {
        try {
            if (window.humhub && typeof window.humhub.require === 'function') {
                var modal = window.humhub.require('ui.modal');
                if (modal && typeof modal.confirm === 'function') {
                    return modal;
                }
            }
        } catch (exception) {
            return null;
        }

        return null;
    }

    function configureGlobalConfirmCancel(singleButton) {
        var modal = document.getElementById('globalModalConfirm');

        if (!modal) {
            return;
        }

        var cancel = modal.querySelector('[data-modal-cancel]');

        if (!cancel) {
            return;
        }

        cancel.hidden = !!singleButton;

        if (singleButton) {
            var restore = function () {
                cancel.hidden = false;
                modal.removeEventListener('hidden.bs.modal', restore);
            };
            modal.addEventListener('hidden.bs.modal', restore);
        }
    }

    function askConfirm(message, options) {
        options = options || {};

        var humhubModal = getHumhubModal();
        if (humhubModal) {
            return new Promise(function (resolve) {
                configureGlobalConfirmCancel(!!options.singleButton);

                var config = {
                    header: escapeConfirmHtml(options.title || "Confirmer l'action"),
                    body: '<p class="mb-0">' + escapeConfirmHtml(message) + '</p>',
                    confirmText: options.confirmText || options.okText || 'Confirmer',
                    cancelText: options.cancelText || 'Annuler'
                };

                try {
                    humhubModal.confirm(config).then(function (confirmed) {
                        resolve(!!confirmed);
                    }, function () {
                        resolve(false);
                    });
                } catch (exception) {
                    resolve(false);
                }
            });
        }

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

    window.VitrineRuntime = {
        bindLiveControl: bindLiveControl,
        askConfirm: askConfirm,
        askAlert: askAlert,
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
            initMemberVeils,
            initCarousels,
            initDurationInputs,
            initVellumSeries,
            initMemberDialogs,
            initMemberSearch,
            initMemberContact,
            runExternalInitializers,
            function () { initViewers(document); },
            function () { initStacks(document); },
            function () { initBooks(document); },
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
