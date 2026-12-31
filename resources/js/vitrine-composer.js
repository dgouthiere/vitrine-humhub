(function (window, document) {
    'use strict';

    if (!window.VitrineRuntime) {
        return;
    }

    var bindLiveControl = window.VitrineRuntime.bindLiveControl;
    var initViewers = window.VitrineRuntime.initViewers;
    var initStacks = window.VitrineRuntime.initStacks;
    var initBooks = window.VitrineRuntime.initBooks;

    function initPhotoComposers() {
        var MODE_KEYS = ['row', 'carousel', 'masonry', 'grid', 'vellum', 'vellum_grid', 'film', 'polaroid', 'fan', 'text_image', 'text_image_frame', 'editorial', 'story', 'viewer', 'stack', 'book', 'classic'];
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

        var FRAME_RATIOS = ['auto', 'landscape', 'square', 'portrait'];

        function normalizeFrameRatio(value) {
            value = String(value || '');
            return FRAME_RATIOS.indexOf(value) !== -1 ? value : 'landscape';
        }

        function normalizeFrameScale(value) {
            var scale = parseInt(value, 10);
            if (!isFinite(scale)) {
                return 100;
            }
            scale = Math.round(scale / 5) * 5;
            return Math.max(30, Math.min(100, scale));
        }

        document.querySelectorAll('[data-vt-photo-composer]').forEach(function (root) {
            if (root.dataset.vtComposerInitialized === '1') {
                return;
            }
            root.dataset.vtComposerInitialized = '1';

            var ribbon = root.querySelector('[data-vt-composer-ribbon]');
            var previewTargetSelector = root.getAttribute('data-preview-target') || '';
            var previewWrap = root.querySelector('[data-vt-composer-preview]');
            if (previewTargetSelector && previewWrap) {
                var previewTargetEl = document.querySelector(previewTargetSelector);
                var previewSectionEl = root.querySelector('.vt-photo-composer__preview-section');
                if (previewTargetEl && previewSectionEl) {
                    previewTargetEl.appendChild(previewSectionEl);
                }
            }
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
            var frameRatioInput = root.getAttribute('data-frame-ratio-input') ? document.querySelector(root.getAttribute('data-frame-ratio-input')) : null;
            var frameScaleInput = root.getAttribute('data-frame-scale-input') ? document.querySelector(root.getAttribute('data-frame-scale-input')) : null;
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
            var ghostMode = null;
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
            var frameRatio = normalizeFrameRatio(root.getAttribute('data-frame-ratio'));
            var frameScale = normalizeFrameScale(root.getAttribute('data-frame-scale'));
            var dragId = null;
            var dragSource = null;
            var dropTargetId = null;
            var dropAfter = false;
            var pendingFocusId = null;
            var pendingFocusSelector = null;
            var pendingAddedId = null;
            var statusTimer = null;

            function readExternalControls() {
                if (modeSelect && !ghostMode) {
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
                if (frameRatioInput) {
                    frameRatio = normalizeFrameRatio(frameRatioInput.value);
                }
                if (frameScaleInput) {
                    frameScale = normalizeFrameScale(frameScaleInput.value);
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
                var isFrame = mode === 'text_image_frame';
                var gallery = document.createElement('div');
                if (isFrame) {
                    gallery.className = 'vt-frame-gallery vt-frame-gallery--' + frameRatio;
                    gallery.style.setProperty('--vt-frame-scale', String(frameScale / 100));
                    gallery.setAttribute('data-frame-ratio', frameRatio);
                    gallery.setAttribute('data-frame-scale', String(frameScale));
                } else {
                    gallery.className = 'vt-masonry vt-text-image__gallery';
                }
                selected.forEach(function (id, index) {
                    var item = isFrame
                        ? createItem(id, index, 'vt-frame-gallery__photo', '')
                        : createItem(id, index, 'vt-masonry__item', '');
                    if (item) {
                        if (isFrame) {
                            var frame = document.createElement('figure');
                            frame.className = 'vt-frame-gallery__frame';
                            frame.appendChild(item);
                            gallery.appendChild(frame);
                        } else {
                            gallery.appendChild(item);
                        }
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
                var frameGallery = wrapper.querySelector('.vt-frame-gallery');
                if (frameGallery) {
                    frameGallery.style.setProperty('--vt-frame-scale', String(frameScale / 100));
                    frameGallery.setAttribute('data-frame-scale', String(frameScale));
                }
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
                previewWrap.className = 'vt-photo-composer__preview' + (ghostMode ? ' is-ghost-preview' : '');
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

                if (mode !== 'editorial' && mode !== 'text_image' && mode !== 'text_image_frame' && introOutsideEditorial && intro.trim() !== '') {
                    var introBlock = document.createElement('p');
                    introBlock.className = 'vt-series-intro';
                    introBlock.textContent = intro.trim();
                    previewWrap.appendChild(introBlock);
                }

                if (composerContext === 'article' && mode !== 'text_image' && mode !== 'text_image_frame' && intro.trim() !== '') {
                    previewWrap.appendChild(createArticleBodyElement());
                }

                if (mode === 'text_image' || mode === 'text_image_frame') {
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
                        || mode === 'text_image_frame'
                        || introOutsideEditorial) {
                        renderPreview();
                    } else if (composerContext === 'page') {
                        renderPreviewHeader();
                    }
                });
            }
            [textSideInput, textWidthInput, frameScaleInput].forEach(function (input) {
                if (input) {
                    bindLiveControl(input, function () {
                        readExternalControls();
                        if (mode === 'text_image' || mode === 'text_image_frame') {
                            updateTextImageLayout();
                        }
                    });
                }
            });
            [storyFormatInput, showCaptionsInput, viewerDelayInput, frameRatioInput].forEach(function (input) {
                if (input) {
                    bindLiveControl(input, function () {
                        readExternalControls();
                        if (mode === 'story' || mode === 'viewer' || mode === 'text_image_frame') {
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

            root._vtSetPreviewMode = function (value) {
                var raw = String(value || '');
                if (raw !== '') {
                    ghostMode = normalizeMode(raw, defaultMode);
                    mode = ghostMode;
                } else {
                    ghostMode = null;
                    readExternalControls();
                }
                previewWrap.classList.toggle('is-ghost-preview', !!ghostMode);
                if (ghostMode) {
                    previewWrap.setAttribute('data-vt-ghost-label', 'Fantôme');
                } else {
                    previewWrap.removeAttribute('data-vt-ghost-label');
                }
                renderPreview();
            };
        });
    }

    window.VitrineExternalInitializers = window.VitrineExternalInitializers || [];
    if (window.VitrineExternalInitializers.indexOf(initPhotoComposers) === -1) {
        window.VitrineExternalInitializers.push(initPhotoComposers);
    }

    // If the core script already ran its initializers before this bundle was
    // loaded (e.g. scripts emitted in interactive state), initialize now.
    if (document.readyState !== 'loading') {
        try {
            initPhotoComposers();
        } catch (error) {
            if (window.console && typeof window.console.error === 'function') {
                window.console.error(error);
            }
        }
    }
}(window, document));
