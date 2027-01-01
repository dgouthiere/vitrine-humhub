/* ==========================================================================
   Constructeur de pages Vitrine — espace de travail unifié
   - Plan + aperçu (iframe publique) + inspecteur
   - Enregistrement automatique des conteneurs par AJAX
   - Volet « Modifier la source » (texte, texte du Cercle, photos, événements)
   - Compatible Pjax / bfcache, aucun confirm/alert/prompt natif
   ========================================================================== */

humhub.module('vitrine.builder', function (module, require, $) {
    'use strict';

    var State = require('vitrine.builder.state');
    var Bridge = require('vitrine.builder.bridge');
    var Inspector = require('vitrine.builder.inspector');

    var ICONS = State.ICONS;
    var Pres = State.Pres;
    var WIRES = State.WIRES;
    var escapeHtml = State.escapeHtml;
    var nowHM = State.nowHM;
    var parseJson = State.parseJson;
    var crumbsHtml = State.crumbsHtml;
    var recommendedModes = State.recommendedModes;
    var normalizeGeneric = State.normalizeGeneric;
    var appendPairs = State.appendPairs;
    var sendToFrame = Bridge.sendToFrame;
    var sendSelect = Bridge.sendSelect;
    var sendMode = Bridge.sendMode;

    function initBuilder() {
        var workspace = State.create();
        if (!workspace) {
            return;
        }
        var root = workspace.root;
        var state = workspace.state;
        var els = workspace.els;
        var stateApi = State.bind(state);
        var containerById = stateApi.containerById;
        var selectedContainer = stateApi.selectedContainer;
        var selectedIndex = stateApi.selectedIndex;
        var getPath = stateApi.getPath;
        var setPath = stateApi.setPath;
        var slug = stateApi.slug;

        function postForm(url, pairs, extra) {
            return State.postForm(state, url, pairs, extra);
        }

        var inspector = Inspector.create({
            state: state,
            els: els,
            root: root,
            ICONS: ICONS,
            Pres: Pres,
            WIRES: WIRES,
            escapeHtml: escapeHtml,
            nowHM: nowHM,
            recommendedModes: recommendedModes,
            postForm: postForm,
            containerById: containerById,
            selectedContainer: selectedContainer,
            setPath: setPath,
            slug: slug,
            showToast: showToast,
            renderPlan: renderPlan,
            reloadPreview: reloadPreview,
            renderSourceModal: renderSourceModal,
            bindTemplateHover: bindTemplateHover
        });
        var presentationById = inspector.presentationById;
        var presentationLabel = inspector.presentationLabel;
        var segHtml = inspector.segHtml;
        var fieldHtml = inspector.fieldHtml;
        var checkHtml = inspector.checkHtml;
        var tagHtml = inspector.tagHtml;
        var cardHtml = inspector.cardHtml;
        var sourceRowHtml = inspector.sourceRowHtml;
        var subtitleInfo = inspector.subtitleInfo;
        var subtitleFieldHtml = inspector.subtitleFieldHtml;
        var widthFieldHtml = inspector.widthFieldHtml;
        var contentCardHtml = inspector.contentCardHtml;
        var layoutCardHtml = inspector.layoutCardHtml;
        var settingsCardHtml = inspector.settingsCardHtml;
        var renderInspector = inspector.renderInspector;
        var galleryImagesMap = inspector.galleryImagesMap;
        var blogArticlesFor = inspector.blogArticlesFor;
        var blogArticleFor = inspector.blogArticleFor;
        var blogDraftFor = inspector.blogDraftFor;
        var blogIsFeaturedArticle = inspector.blogIsFeaturedArticle;
        var blogCurrentLevel = inspector.blogCurrentLevel;
        var blogPreviewPlacement = inspector.blogPreviewPlacement;
        var blogPreviewKey = inspector.blogPreviewKey;
        var blogFeaturedOptions = inspector.blogFeaturedOptions;
        var blogDirtyCount = inspector.blogDirtyCount;
        var blogOptionHtml = inspector.blogOptionHtml;
        var frameScaleOptionsHtml = inspector.frameScaleOptionsHtml;
        var presentationItemsFor = inspector.presentationItemsFor;
        var presentationPickerHtml = inspector.presentationPickerHtml;
        var pickerLabelFor = inspector.pickerLabelFor;
        var blogMetaPairs = inspector.blogMetaPairs;
        var blogFooterNote = inspector.blogFooterNote;
        var blogSyncModalState = inspector.blogSyncModalState;
        var syncBlogContextDom = inspector.syncBlogContextDom;
        var selectBlogPresentation = inspector.selectBlogPresentation;
        var requestBlogGhostPreview = inspector.requestBlogGhostPreview;
        var clearBlogGhostPreview = inspector.clearBlogGhostPreview;
        var bindBlogPresentationPicker = inspector.bindBlogPresentationPicker;
        var requestBlogPreview = inspector.requestBlogPreview;
        var scheduleBlogPreview = inspector.scheduleBlogPreview;
        var handleBlogFieldChange = inspector.handleBlogFieldChange;
        var blogEditorBodyHtml = inspector.blogEditorBodyHtml;
        var removeBlogArticle = inspector.removeBlogArticle;
        var eventEntriesFor = inspector.eventEntriesFor;
        var eventEntryFor = inspector.eventEntryFor;
        var eventDraftFor = inspector.eventDraftFor;
        var eventCanSelect = inspector.eventCanSelect;
        var eventDirtyCount = inspector.eventDirtyCount;
        var eventSelectionChanged = inspector.eventSelectionChanged;
        var eventItemDirty = inspector.eventItemDirty;
        var eventFooterNote = inspector.eventFooterNote;
        var eventSyncModalState = inspector.eventSyncModalState;
        var syncEventContextDom = inspector.syncEventContextDom;
        var eventPreviewPairs = inspector.eventPreviewPairs;
        var eventSavePairs = inspector.eventSavePairs;
        var selectEventPresentation = inspector.selectEventPresentation;
        var requestEventGhostPreview = inspector.requestEventGhostPreview;
        var clearEventGhostPreview = inspector.clearEventGhostPreview;
        var bindEventPresentationPicker = inspector.bindEventPresentationPicker;
        var requestEventPreview = inspector.requestEventPreview;
        var scheduleEventPreview = inspector.scheduleEventPreview;
        var handleEventFieldChange = inspector.handleEventFieldChange;
        var eventEditorBodyHtml = inspector.eventEditorBodyHtml;

        function showToast(message, tone) {
            if (!els.toasts) return;
            var el = document.createElement('div');
            el.className = 'vtb-toast' + (tone === 'error' ? ' error' : (tone === 'info' ? ' info' : ''));
            el.textContent = message;
            els.toasts.appendChild(el);
            window.setTimeout(function () {
                el.classList.add('leaving');
                window.setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 240);
            }, 3200);
        }

        /* ------------------------------------------------------------ Chrome */
        function updateChrome() {
            var page = state.data.page;
            var pillClass = 'vtb-status-pill ';
            var label = '';
            if (page.status === 'draft') {
                pillClass += 'draft';
                label = 'Brouillon';
            } else if (page.status === 'published' && !state.localDirty) {
                pillClass += 'clean';
                label = 'Publié · à jour';
            } else {
                pillClass += 'pending';
                label = 'Publié · modifications en attente';
            }
            els.statusPill.className = pillClass;
            els.statusLabel.textContent = label;

            els.pageTitle.textContent = page.title;

            var canPublish = page.status !== 'published' || state.localDirty;
            els.publishBtn.hidden = !canPublish;
            els.publishBtn.disabled = !canPublish;
            els.publishBtn.textContent = page.status === 'draft' ? 'Publier la page' : 'Republier la page';

            root.querySelectorAll('[data-vtb-mode]').forEach(function (btn) {
                var value = btn.getAttribute('data-vtb-mode');
                var active = (value === 'edit' || value === 'preview')
                    ? value === state.edition
                    : value === state.format;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            root.classList.toggle('is-previewing', state.edition === 'preview');
            if (els.saveState) {
                var saveText = '';
                if (state.edition === 'edit') {
                    if (state.isSaving || state.saveTimer) saveText = 'Enregistrement…';
                    else if (state.lastSaved) saveText = 'Enregistré · ' + state.lastSaved;
                }
                els.saveState.textContent = saveText;
                els.saveState.hidden = !saveText;
            }
            els.shell.className = 'vtb-preview-shell format-' + state.format;
            layoutDesktopPreview();
        }

        /* ------------------------------------------- Aperçu Bureau à l'échelle */
        var desktopPreviewRaf = 0;
        function scheduleDesktopPreview() {
            if (desktopPreviewRaf) return;
            desktopPreviewRaf = window.requestAnimationFrame(function () {
                desktopPreviewRaf = 0;
                layoutDesktopPreview();
            });
        }
        function layoutDesktopPreview() {
            var desktop = state.format === 'desktop';
            if (!desktop) {
                els.previewWrap.classList.remove('format-desktop');
                els.previewWrap.style.width = '';
                els.previewWrap.style.height = '';
                els.shell.style.width = '';
                els.shell.style.height = '';
                els.shell.style.transform = '';
                if (els.desktopScale) {
                    els.desktopScale.hidden = true;
                    els.desktopScale.textContent = '';
                }
                return;
            }
            if (!els.previewWrap || !els.stageScroll) return;
            var cs = window.getComputedStyle(els.stageScroll);
            var availW = els.stageScroll.clientWidth - (parseFloat(cs.paddingLeft) || 0) - (parseFloat(cs.paddingRight) || 0);
            var availH = els.stageScroll.clientHeight - (parseFloat(cs.paddingTop) || 0) - (parseFloat(cs.paddingBottom) || 0);
            if (availW <= 0 || availH <= 0) return;
            var logicalW = 1280;
            var scale = Math.min(1, availW / logicalW);
            var visualW = Math.max(1, Math.round(logicalW * scale));
            var visualH = Math.max(1, Math.round(availH));
            var logicalH = Math.max(480, Math.round(visualH / scale));
            els.previewWrap.classList.add('format-desktop');
            els.previewWrap.style.width = visualW + 'px';
            els.previewWrap.style.height = visualH + 'px';
            els.shell.style.width = logicalW + 'px';
            els.shell.style.height = logicalH + 'px';
            els.shell.style.transform = 'scale(' + scale + ')';
            if (els.desktopScale) {
                els.desktopScale.hidden = false;
                els.desktopScale.textContent = logicalW + ' px · ' + Math.round(scale * 100) + ' %';
            }
        }

        /* ------------------------------------------------------------- Plan */
        function planTitle(c) { return c.title || c.label || 'Section'; }
        function wireFor(c, ghost) {
            if (ghost) return WIRES[ghost] || '';
            if (c.type === 'gallery') return WIRES[c.settings.display] || WIRES.masonry || '';
            if (c.type === 'text' || c.type === 'editorial_text') return WIRES.text || '';
            if (c.type === 'events') return WIRES.events || '';
            if (c.type === 'members') return WIRES.members || '';
            if (c.type === 'blog') return WIRES.blog || '';
            return WIRES.text || '';
        }
        function planMeta(c, ghost) {
            if (ghost) {
                var tpl = presentationById(ghost);
                return 'Aperçu : ' + (tpl ? tpl.label : ghost) + ' · ' + (c.content.image_ids || []).length + ' photo' + ((c.content.image_ids || []).length > 1 ? 's' : '');
            }
            return c.meta || '';
        }
        function memberIndexHtml(c) {
            var members = Array.isArray(state.data.publishedMembers) ? state.data.publishedMembers : [];
            if (!members.length) {
                return '';
            }
            var id = String(c.id);
            var collapsed = !!state.memberIndexCollapsed[id];
            var listId = 'vtb-pm-body-' + (parseInt(id, 10) || 0);
            var html = '<div class="vtb-plan-members' + (collapsed ? ' is-collapsed' : '') + '" data-vtb-member-index="' + escapeHtml(id) + '">';
            html += '<button type="button" class="vtb-pm-head" data-vtb-action="toggle-member-index" data-vtb-container-id="' + escapeHtml(id) + '" aria-expanded="' + (collapsed ? 'false' : 'true') + '" aria-controls="' + escapeHtml(listId) + '">';
            html += '<span class="vtb-pm-chevron" aria-hidden="true">' + ICONS.chevron + '</span>';
            html += '<span class="vtb-pm-title">Fiches membres</span>';
            html += '<span class="vtb-pm-count">' + members.length + '</span>';
            html += '<span class="vtb-pm-sort">A→Z</span>';
            html += '</button>';
            html += '<div class="vtb-pm-body" id="' + escapeHtml(listId) + '"' + (collapsed ? ' hidden' : '') + '>';
            html += '<ul class="vtb-pm-list">';
            members.forEach(function (member) {
                var name = String(member.name || '');
                html += '<li><button type="button" class="vtb-pm-row" data-vtb-action="open-member" data-vtb-member-url="' + escapeHtml(String(member.url || '')) + '" data-vtb-member-name="' + escapeHtml(name) + '" title="Ouvrir la fiche de ' + escapeHtml(name) + '">';
                html += '<span class="vtb-pm-name">' + escapeHtml(name) + '</span><span class="vtb-pm-open" aria-hidden="true">' + ICONS.edit + '</span></button></li>';
            });
            html += '</ul></div></div>';
            return html;
        }
        function toggleMemberIndex(id) {
            var key = String(id || '');
            if (!key) return;
            var group = els.planSheet.querySelector('[data-vtb-member-index="' + key.replace(/"/g, '') + '"]');
            if (!group) return;
            var collapsed = !group.classList.contains('is-collapsed');
            state.memberIndexCollapsed[key] = collapsed;
            group.classList.toggle('is-collapsed', collapsed);
            var btn = group.querySelector('[data-vtb-action="toggle-member-index"]');
            var body = group.querySelector('.vtb-pm-body');
            if (btn) btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            if (body) body.hidden = collapsed;
        }
        function memberEmbedUrl(raw) {
            if (!raw) return '';
            try {
                var url = new URL(raw, window.location.href);
                url.searchParams.set('embed', '1');
                url.searchParams.delete('from');
                url.searchParams.delete('returnPage');
                url.searchParams.delete('preview');
                return url.toString();
            } catch (e) {
                return raw + (raw.indexOf('?') >= 0 ? '&' : '?') + 'embed=1';
            }
        }
        function showMemberModalError() {
            if (!els.memberLoading || !els.memberError || !els.memberFrame) return;
            els.memberLoading.hidden = true;
            els.memberFrame.hidden = true;
            els.memberError.hidden = false;
        }
        function openMemberModal(rawUrl, name) {
            if (!els.memberModal || !els.memberFrame) return;
            var embedUrl = memberEmbedUrl(rawUrl || '');
            if (!embedUrl) return;
            state.memberModalOpen = true;
            state.memberModalUrl = embedUrl;
            if (state.memberModalTimer) window.clearTimeout(state.memberModalTimer);
            state.memberModalName = name || 'Fiche membre';
            els.memberSub.textContent = 'Sous-section du bloc Membres';
            if (els.memberCrumbs) {
                els.memberCrumbs.innerHTML = crumbsHtml([
                    { label: 'Vitrine', url: state.data.urls.index || '/vitrine/admin' },
                    { label: state.data.page.title || 'Page', action: 'close-member-modal' },
                    { label: 'Membres', action: 'close-member-modal' },
                    { label: state.memberModalName, current: true, id: 'vtb-member-modal-title' },
                ]);
            }
            els.memberModal.hidden = false;
            els.memberLoading.hidden = false;
            els.memberError.hidden = true;
            els.memberFrame.hidden = true;
            els.memberFrame.src = embedUrl;
            state.memberModalTimer = window.setTimeout(function () {
                if (state.memberModalOpen && els.memberLoading && !els.memberLoading.hidden) {
                    showMemberModalError();
                }
            }, 20000);
        }
        function closeMemberModal() {
            if (!els.memberModal) return;
            state.memberModalOpen = false;
            state.memberModalUrl = '';
            if (state.memberModalTimer) {
                window.clearTimeout(state.memberModalTimer);
                state.memberModalTimer = null;
            }
            els.memberModal.hidden = true;
            if (els.memberLoading) els.memberLoading.hidden = false;
            if (els.memberError) els.memberError.hidden = true;
            if (els.memberFrame) {
                els.memberFrame.hidden = true;
                els.memberFrame.src = 'about:blank';
            }
        }
        function retryMemberModal() {
            if (!state.memberModalUrl) return;
            openMemberModal(state.memberModalUrl, state.memberModalName || 'Fiche membre');
        }
        if (els.memberFrame) {
            els.memberFrame.addEventListener('load', function () {
                if (!state.memberModalOpen) return;
                var src = els.memberFrame.getAttribute('src') || '';
                if (src === '' || src === 'about:blank') return;
                if (state.memberModalTimer) {
                    window.clearTimeout(state.memberModalTimer);
                    state.memberModalTimer = null;
                }
                els.memberLoading.hidden = true;
                els.memberError.hidden = true;
                els.memberFrame.hidden = false;
            });
        }
        function journalIndexHtml(c) {
            var articles = (c.extras && Array.isArray(c.extras.articles)) ? c.extras.articles : [];
            if (!articles.length) {
                return '';
            }
            var id = String(c.id);
            var collapsed = !!state.journalIndexCollapsed[id];
            var listId = 'vtb-journal-body-' + (parseInt(id, 10) || 0);

            function articleRow(article, featured) {
                var aid = escapeHtml(String(article.id || 0));
                var title = String(article.title || 'Article sans titre');
                var flag = article.eligible === false
                    ? '<span class="vtb-jm-flag" title="Non public — masqué sur la Vitrine">!</span>'
                    : '';
                return '<button type="button" class="vtb-jm-row' + (featured ? ' vtb-jm-row--featured' : '') + '" data-vtb-action="open-article" data-vtb-container-id="' + escapeHtml(id) + '" data-vtb-post-id="' + aid + '" data-vtb-placement="' + (featured ? 'featured' : 'detail') + '" title="Ouvrir l’article — ' + escapeHtml(title) + '">'
                    + '<span class="vtb-jm-name">' + escapeHtml(title) + '</span>'
                    + flag
                    + '<span class="vtb-jm-open" aria-hidden="true">' + ICONS.edit + '</span></button>';
            }

            var featured = articles[0];
            var rest = articles.slice(1);
            var html = '<div class="vtb-plan-journal' + (collapsed ? ' is-collapsed' : '') + '" data-vtb-journal-index="' + escapeHtml(id) + '">';
            html += '<div class="vtb-jm-featured">';
            html += '<span class="vtb-jm-featured-label">★ La Une</span>';
            html += articleRow(featured, true);
            html += '</div>';
            if (rest.length) {
                html += '<button type="button" class="vtb-jm-head" data-vtb-action="toggle-journal-index" data-vtb-container-id="' + escapeHtml(id) + '" aria-expanded="' + (collapsed ? 'false' : 'true') + '" aria-controls="' + escapeHtml(listId) + '">';
                html += '<span class="vtb-jm-chevron" aria-hidden="true">' + ICONS.chevron + '</span>';
                html += '<span class="vtb-jm-title">Articles du Journal</span>';
                html += '<span class="vtb-jm-count">' + rest.length + '</span>';
                html += '</button>';
                html += '<div class="vtb-jm-body" id="' + escapeHtml(listId) + '"' + (collapsed ? ' hidden' : '') + '>';
                html += '<ul class="vtb-jm-list">';
                rest.forEach(function (article) {
                    html += '<li>' + articleRow(article, false) + '</li>';
                });
                html += '</ul></div>';
            }
            html += '</div>';
            return html;
        }
        function toggleJournalIndex(id) {
            var key = String(id || '');
            if (!key) return;
            var group = els.planSheet.querySelector('[data-vtb-journal-index="' + key.replace(/"/g, '') + '"]');
            if (!group) return;
            var collapsed = !group.classList.contains('is-collapsed');
            state.journalIndexCollapsed[key] = collapsed;
            group.classList.toggle('is-collapsed', collapsed);
            var btn = group.querySelector('[data-vtb-action="toggle-journal-index"]');
            var body = group.querySelector('.vtb-jm-body');
            if (btn) btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            if (body) body.hidden = collapsed;
        }
        function agendaIndexHtml(c) {
            var entries = (c.extras && Array.isArray(c.extras.events)) ? c.extras.events : [];
            if (!entries.length) {
                return '';
            }
            var id = String(c.id);
            var collapsed = !!state.agendaIndexCollapsed[id];
            var listId = 'vtb-agenda-body-' + (parseInt(id, 10) || 0);
            var html = '<div class="vtb-plan-journal vtb-plan-agenda' + (collapsed ? ' is-collapsed' : '') + '" data-vtb-agenda-index="' + escapeHtml(id) + '">';
            html += '<button type="button" class="vtb-jm-head" data-vtb-action="toggle-agenda-index" data-vtb-container-id="' + escapeHtml(id) + '" aria-expanded="' + (collapsed ? 'false' : 'true') + '" aria-controls="' + escapeHtml(listId) + '">';
            html += '<span class="vtb-jm-chevron" aria-hidden="true">' + ICONS.chevron + '</span>';
            html += '<span class="vtb-jm-title">Événements de l’Agenda</span>';
            html += '<span class="vtb-jm-count">' + entries.length + '</span>';
            html += '</button>';
            html += '<div class="vtb-jm-body" id="' + escapeHtml(listId) + '"' + (collapsed ? ' hidden' : '') + '>';
            html += '<ul class="vtb-jm-list">';
            entries.forEach(function (entry) {
                var title = String(entry.title || 'Événement sans titre');
                var flag = '';
                if (entry.missing) flag = 'Introuvable dans Calendar';
                else if (entry.cancelled) flag = 'Événement annulé';
                else if (entry.pending_removal) flag = 'Retrait prévu à la prochaine publication';
                html += '<li><button type="button" class="vtb-jm-row" data-vtb-action="open-event" data-vtb-container-id="' + escapeHtml(id) + '" data-vtb-event-id="' + escapeHtml(String(entry.id || 0)) + '" title="Régler ' + escapeHtml(title) + '">';
                html += '<span class="vtb-jm-name">' + escapeHtml(title) + '</span>';
                if (flag !== '') {
                    html += '<span class="vtb-jm-flag" title="' + escapeHtml(flag) + '">!</span>';
                }
                html += '<span class="vtb-jm-open" aria-hidden="true">' + ICONS.edit + '</span></button></li>';
            });
            html += '</ul></div></div>';
            return html;
        }
        function toggleAgendaIndex(id) {
            var key = String(id || '');
            if (!key) return;
            var group = els.planSheet.querySelector('[data-vtb-agenda-index="' + key.replace(/"/g, '') + '"]');
            if (!group) return;
            var collapsed = !group.classList.contains('is-collapsed');
            state.agendaIndexCollapsed[key] = collapsed;
            group.classList.toggle('is-collapsed', collapsed);
            var btn = group.querySelector('[data-vtb-action="toggle-agenda-index"]');
            var body = group.querySelector('.vtb-jm-body');
            if (btn) btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            if (body) body.hidden = collapsed;
        }
        function renderPlan() {
            var scrollTop = els.planScroll.scrollTop;
            var html = '<div class="vtb-sheet-head"><span class="vtb-sheet-brand"><span class="vtb-sheet-logo" aria-hidden="true"></span><span class="vtb-sheet-brandlines"><i></i><i></i></span></span><span class="vtb-sheet-navdots"><i></i><i></i><i></i><i></i></span></div>';
            if (!state.data.containers.length) {
                html += '<div class="vtb-plan-empty">Cette page n’a encore aucune section.<br>Utilisez « Ajouter une section » pour commencer.</div>';
            }
            var totalContainers = state.data.containers.length;
            state.data.containers.forEach(function (c, i) {
                var isSelected = String(c.id) === String(state.selectedId);
                var ghost = isSelected ? state.ghostTemplate : null;
                var blockTitle = planTitle(c);
                var busy = !!state.reordering;
                html += '<div class="vtb-insert-slot"><button type="button" class="vtb-insert-btn" data-vtb-action="open-add" data-before-id="' + c.id + '" data-after-id="0" aria-label="Insérer une section avant ' + escapeHtml(blockTitle) + '" title="Insérer ici">+</button></div>';
                var canDrag = !busy && state.edition === 'edit';
                html += '<div class="vtb-plan-block' + (isSelected ? ' is-selected' : '') + (ghost ? ' is-ghost' : '') + '" data-vtb-select="' + c.id + '" data-vtb-id="' + c.id + '" draggable="' + (canDrag ? 'true' : 'false') + '" tabindex="0" role="button" aria-pressed="' + (isSelected ? 'true' : 'false') + '">';
                html += '<div class="vtb-pb-head"><span class="vtb-pb-handle" aria-hidden="true">⋮⋮</span><span class="vtb-pb-num">' + (i + 1 < 10 ? '0' : '') + (i + 1) + '</span><span class="vtb-pb-type-icon vtb-type-' + escapeHtml(c.type) + '" title="' + escapeHtml(c.label) + '">' + escapeHtml(c.glyph || '') + '</span><span class="vtb-pb-title">' + escapeHtml(blockTitle) + '</span></div>';
                html += '<div class="vtb-pb-wire vtb-wf">' + wireFor(c, ghost) + '</div>';
                html += '<div class="vtb-pb-meta">' + escapeHtml(planMeta(c, ghost)) + '</div>';
                html += ghost ? '<span class="vtb-pb-ghost-tag">Fantôme</span>' : '';
                html += '<div class="vtb-pb-actions">'
                    + '<button type="button" class="vtb-pb-act" data-vtb-action="move-up" data-vtb-id="' + c.id + '" title="Monter la section" aria-label="Monter la section « ' + escapeHtml(blockTitle) + ' »"' + (i === 0 || busy ? ' disabled' : '') + '>' + ICONS.up + '</button>'
                    + '<button type="button" class="vtb-pb-act" data-vtb-action="move-down" data-vtb-id="' + c.id + '" title="Descendre la section" aria-label="Descendre la section « ' + escapeHtml(blockTitle) + ' »"' + (i === totalContainers - 1 || busy ? ' disabled' : '') + '>' + ICONS.down + '</button>'
                    + '<button type="button" class="vtb-pb-act" data-vtb-action="duplicate" data-vtb-id="' + c.id + '" title="Dupliquer la section" aria-label="Dupliquer la section « ' + escapeHtml(blockTitle) + ' »"' + (busy ? ' disabled' : '') + '>' + ICONS.copy + '</button>'
                    + '<button type="button" class="vtb-pb-act vtb-danger" data-vtb-action="delete" data-vtb-id="' + c.id + '" title="Supprimer la section" aria-label="Supprimer la section « ' + escapeHtml(blockTitle) + ' »"' + (busy ? ' disabled' : '') + '>' + ICONS.trash + '</button>'
                    + '</div>';
                html += '</div>';
                if (c.type === 'members') {
                    html += memberIndexHtml(c);
                } else if (c.type === 'blog') {
                    html += journalIndexHtml(c);
                } else if (c.type === 'events') {
                    html += agendaIndexHtml(c);
                }
            });
            if (state.data.containers.length) {
                var last = state.data.containers[state.data.containers.length - 1];
                html += '<div class="vtb-insert-slot"><button type="button" class="vtb-insert-btn" data-vtb-action="open-add" data-before-id="0" data-after-id="' + last.id + '" aria-label="Ajouter une section en fin de page" title="Ajouter ici">+</button></div>';
            }
            els.planSheet.innerHTML = html;
            els.planScroll.scrollTop = scrollTop;
            bindPlanDrag();
        }

        function bindPlanDrag() {
            var blocks = Array.prototype.slice.call(els.planSheet.querySelectorAll('.vtb-plan-block'));
            blocks.forEach(function (block) {
                block.addEventListener('dragstart', function (event) {
                    if (state.edition !== 'edit' || state.reordering) {
                        event.preventDefault();
                        return;
                    }
                    state.dragId = block.getAttribute('data-vtb-id');
                    if (event.dataTransfer) {
                        event.dataTransfer.effectAllowed = 'move';
                        try { event.dataTransfer.setData('text/plain', state.dragId); } catch (e) {}
                    }
                    block.classList.add('is-dragging');
                });
                block.addEventListener('dragend', function () {
                    state.dragId = null;
                    block.classList.remove('is-dragging');
                    blocks.forEach(function (b) { b.classList.remove('drop-before', 'drop-after'); });
                });
                block.addEventListener('dragover', function (event) {
                    if (!state.dragId || state.dragId === block.getAttribute('data-vtb-id')) return;
                    event.preventDefault();
                    if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';
                    var rect = block.getBoundingClientRect();
                    var before = event.clientY < rect.top + rect.height / 2;
                    block.classList.toggle('drop-before', before);
                    block.classList.toggle('drop-after', !before);
                });
                block.addEventListener('dragleave', function (event) {
                    if (!block.contains(event.relatedTarget)) block.classList.remove('drop-before', 'drop-after');
                });
                block.addEventListener('drop', function (event) {
                    event.preventDefault();
                    if (!state.dragId || state.dragId === block.getAttribute('data-vtb-id')) return;
                    var rect = block.getBoundingClientRect();
                    var before = event.clientY < rect.top + rect.height / 2;
                    var movedId = state.dragId;
                    var ids = state.data.containers.map(function (c) { return String(c.id); });
                    ids = ids.filter(function (id) { return id !== movedId; });
                    var targetIndex = ids.indexOf(String(block.getAttribute('data-vtb-id')));
                    if (targetIndex < 0) targetIndex = ids.length - 1;
                    if (!before) targetIndex += 1;
                    ids.splice(targetIndex, 0, movedId);
                    state.dragId = null;
                    state.reordering = true;
                    renderPlan();
                    reorderContainers(ids);
                });
                block.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        selectContainer(block.getAttribute('data-vtb-id'), { scroll: true });
                    }
                });
            });
        }

        function reorderContainers(ids) {
            postForm(state.data.urls.reorder, [['order', ids]]).then(function (payload) {
                state.data = payload.data;
                state.reordering = false;
                state.localDirty = false;
                state.lastSaved = nowHM();
                renderAll();
                reloadPreview(state.selectedId);
            }).catch(function (error) {
                state.reordering = false;
                renderPlan();
                showToast(error.message || 'Impossible d’enregistrer l’ordre des sections.', 'error');
            });
        }

        /* ----------------------------------------------------------- Preview */
        function applyPreviewField(c, bind, value) {
            if (!c || !els.iframe) return false;
            var doc = null;
            try {
                doc = els.iframe.contentDocument;
            } catch (e) {
                doc = null;
            }
            if (!doc) return false;
            var section = doc.querySelector('[data-vt-container-id="' + c.id + '"]');
            if (!section) return false;
            var text = value == null ? '' : String(value);

            if (bind === 'content.title') {
                var titleEl = section.querySelector('.vt-hero__title, .vt-section__title');
                if (!titleEl) return false;
                titleEl.textContent = text;
                return true;
            }
            if (bind === 'content.eyebrow') {
                var eyebrowEl = section.querySelector('.vt-eyebrow');
                if (!eyebrowEl) return false;
                eyebrowEl.textContent = text;
                return true;
            }
            if (bind === 'content.subtitle') {
                var subtitleEl = section.querySelector('.vt-section__subtitle, .vt-editorial__interlude, .vt-series-intro');
                if (!subtitleEl) return false;
                subtitleEl.textContent = text;
                return true;
            }
            if (bind === 'content.button_label') {
                var buttonEl = section.querySelector('.vt-actions .vt-button');
                if (!buttonEl) return false;
                buttonEl.textContent = text;
                return true;
            }
            if (bind === 'content.body') {
                var bodyEl = section.querySelector('.vt-text');
                if (!bodyEl) return false;
                var paragraphs = text.replace(/\r\n/g, '\n').split(/\n\s*\n/);
                bodyEl.innerHTML = '';
                paragraphs.forEach(function (paragraph) {
                    paragraph = paragraph.trim();
                    if (paragraph === '') return;
                    var p = doc.createElement('p');
                    var lines = paragraph.split('\n');
                    lines.forEach(function (line, index) {
                        if (index > 0) p.appendChild(doc.createElement('br'));
                        p.appendChild(doc.createTextNode(line));
                    });
                    bodyEl.appendChild(p);
                });
                return true;
            }
            return false;
        }

        function replacePreviewContainer(id, html) {
            if (!id || !html) return false;
            try {
                var doc = els.iframe.contentDocument;
                if (!doc) return false;
                var node = doc.querySelector('[data-vt-container-id="' + id + '"]');
                if (!node || !node.parentNode) return false;
                var temp = doc.createElement('div');
                temp.innerHTML = String(html).trim();
                var fresh = temp.firstElementChild;
                if (!fresh) return false;
                node.parentNode.replaceChild(fresh, node);
                return true;
            } catch (e) {
                return false;
            }
        }

        function reloadPreview(scrollId) {
            state.frameReady = false;
            state.ghostTemplate = null;
            clearGhostPreview(true);
            els.loader.hidden = false;
            var url = state.data.urls.preview;
            url += (url.indexOf('?') >= 0 ? '&' : '?') + 'vtb=' + Date.now();
            els.iframe.src = url;
        }
        function guardPreviewLocation() {
            try {
                var expected = new URL(state.data.urls.preview, window.location.href);
                var actual = new URL(els.iframe.contentWindow.location.href);
                if (actual.pathname !== expected.pathname) return false;
                var expectedSlug = expected.searchParams.get('slug');
                if (expectedSlug && actual.searchParams.get('slug') !== expectedSlug) return false;
                return true;
            } catch (e) {
                return true;
            }
        }
        function onFrameReady() {
            if (!guardPreviewLocation()) {
                reloadPreview(state.selectedId);
                return;
            }
            state.frameReady = true;
            els.loader.hidden = true;
            scheduleDesktopPreview();
            sendMode();
            if (state.selectedId) sendSelect(state.selectedId, true);
        }
        els.iframe.addEventListener('load', function () {
            if (!guardPreviewLocation()) {
                reloadPreview(state.selectedId);
                return;
            }
            state.frameReady = true;
            els.loader.hidden = true;
            scheduleDesktopPreview();
            window.setTimeout(function () {
                sendMode();
                if (state.selectedId) sendSelect(state.selectedId, true);
            }, 40);
        });

        /* -------------------------------------------------- Aperçu fantôme */
        function clearGhostPreview(restore) {
            if (state.ghostAbort) {
                try { state.ghostAbort.abort(); } catch (e) {}
                state.ghostAbort = null;
            }
            if (restore && state.ghostPreview) {
                try {
                    var doc = els.iframe.contentDocument;
                    var node = doc ? doc.querySelector('[data-vt-container-id="' + state.ghostPreview.id + '"]') : null;
                    if (node && state.ghostPreview.originalHtml) node.outerHTML = state.ghostPreview.originalHtml;
                } catch (e) {}
            }
            state.ghostPreview = null;
        }
        function setGhostTemplate(mode) {
            var c = selectedContainer();
            if (!c || c.type !== 'gallery' || !presentationById(mode)) return;
            if (mode === c.settings.display) return;
            if (state.ghostTemplate === mode) return;
            state.ghostTemplate = mode;
            syncGhostClasses();
            renderPlan();
            clearGhostPreview(true);
            if (!state.frameReady) {
                sendSelect(c.id, true);
                return;
            }
            var settings = JSON.parse(JSON.stringify(c.settings || {}));
            settings.display = mode;
            var previewRequest = postForm(state.data.urls.previewContainer + '?id=' + c.id, [['settings', JSON.stringify(settings)]]);
            state.ghostAbort = previewRequest;
            previewRequest
                .then(function (payload) {
                    if (state.ghostTemplate !== mode) return;
                    var doc = els.iframe.contentDocument;
                    if (!doc) return;
                    var node = doc.querySelector('[data-vt-container-id="' + c.id + '"]');
                    if (!node) return;
                    state.ghostPreview = { id: c.id, originalHtml: node.outerHTML };
                    node.outerHTML = payload.html;
                    var fresh = doc.querySelector('[data-vt-container-id="' + c.id + '"]');
                    if (fresh) fresh.classList.add('vt-builder-ghost');
                    sendToFrame({ type: 'vt-builder:select', id: String(c.id), scroll: true });
                }).catch(function (error) {
                    if (error && error.name === 'AbortError') return;
                });
        }
        function clearGhostTemplate(mode) {
            if (!state.ghostTemplate) return;
            if (mode && state.ghostTemplate !== mode) return;
            state.ghostTemplate = null;
            syncGhostClasses();
            renderPlan();
            clearGhostPreview(true);
            if (state.selectedId) sendToFrame({ type: 'vt-builder:select', id: String(state.selectedId), scroll: false });
        }
        function syncGhostClasses() {
            els.inspector.querySelectorAll('.vtb-tpl-card').forEach(function (card) {
                card.classList.toggle('is-ghost', card.getAttribute('data-vtb-template') === state.ghostTemplate);
            });
        }
        function bindTemplateHover() {
            els.inspector.querySelectorAll('.vtb-tpl-card').forEach(function (card) {
                var mode = card.getAttribute('data-vtb-template');
                card.addEventListener('mouseenter', function () { setGhostTemplate(mode); });
                card.addEventListener('mouseleave', function () { clearGhostTemplate(mode); });
                card.addEventListener('focus', function () { setGhostTemplate(mode); });
                card.addEventListener('blur', function () { clearGhostTemplate(mode); });
            });
        }

        /* --------------------------------------------------------- Inspecteur */
        function renderAll() {
            renderPlan();
            renderInspector();
            updateChrome();
        }

        /* --------------------------------------------------- Enregistrement */
        function containerPairs(c) {
            var pairs = [];
            var s = c.settings || {};
            var ct = c.content || {};
            if (c.type === 'text') {
                pairs.push(['eyebrow', ct.eyebrow || '']);
                pairs.push(['title', ct.title || '']);
                pairs.push(['body', ct.body || '']);
                pairs.push(['button_label', ct.button_label || '']);
                pairs.push(['button_url', ct.button_url || '']);
                pairs.push(['width', s.width || 'normal']);
                pairs.push(['align', s.align || 'left']);
            } else if (c.type === 'gallery') {
                var opts = s.presentation_options || {};
                pairs.push(['title', ct.title || '']);
                pairs.push(['subtitle', ct.subtitle || '']);
                pairs.push(['width', s.width || 'wide']);
                pairs.push(['display', s.display || 'masonry']);
                pairs.push(['columns', s.columns || 3]);
                pairs.push(['text_side', s.text_side || 'left']);
                pairs.push(['text_width', s.text_width || 40]);
                pairs.push(['presentation_options[story_format]', opts.story_format || 'wide']);
                pairs.push(['presentation_options[show_captions]', opts.show_captions == null ? 1 : opts.show_captions]);
                pairs.push(['presentation_options[viewer_delay]', opts.viewer_delay || 0]);
                pairs.push(['presentation_options[frame_ratio]', opts.frame_ratio || 'landscape']);
                pairs.push(['presentation_options[frame_scale]', parseInt(opts.frame_scale, 10) || 100]);
                (ct.image_ids || []).forEach(function (id) { pairs.push(['image_ids[]', id]); });
            } else if (c.type === 'events') {
                pairs.push(['title', ct.title || '']);
                pairs.push(['subtitle', ct.subtitle || '']);
                pairs.push(['width', s.width || 'normal']);
                pairs.push(['limit', ct.limit || 3]);
                pairs.push(['days', ct.days || 365]);
                pairs.push(['show_cancelled', Number(ct.show_cancelled) === 1 ? 1 : 0]);
                pairs.push(['show_link', Number(ct.show_link) === 1 ? 1 : 0]);
                (ct.event_ids || []).forEach(function (id) { pairs.push(['event_ids[]', id]); });
            } else if (c.type === 'blog') {
                pairs.push(['title', ct.title || '']);
                pairs.push(['subtitle', ct.subtitle || '']);
                pairs.push(['width', s.width || 'wide']);
                pairs.push(['limit', ct.limit || 9]);
                pairs.push(['show_filter', Number(ct.show_filter) === 1 ? 1 : 0]);
            } else if (c.type === 'members') {
                pairs.push(['title', ct.title || '']);
                pairs.push(['subtitle', ct.subtitle || '']);
                pairs.push(['width', s.width || 'wide']);
            } else if (c.type === 'editorial_text') {
                pairs.push(['text_id', ct.text_id || 0]);
                pairs.push(['eyebrow', ct.eyebrow || '']);
                pairs.push(['title', ct.title || '']);
                pairs.push(['width', s.width || 'normal']);
                pairs.push(['align', s.align || 'left']);
            }
            return pairs;
        }

        function applyWorkspaceData(payload) {
            state.data = payload.data;
            state.lastSaved = nowHM();
        }

        function saveContainerNow(c, handlers) {
            handlers = handlers || {};
            return postForm(state.data.urls.save + '?id=' + c.id, containerPairs(c)).then(function (payload) {
                state.data = payload.data;
                state.lastSaved = nowHM();
                if (handlers.onSuccess) {
                    try { handlers.onSuccess(payload); } catch (err) { if (window.console) window.console.error(err); }
                }
                return payload;
            }, function (error) {
                if (handlers.onError) {
                    try { handlers.onError(error); } catch (err) { if (window.console) window.console.error(err); }
                } else {
                    showToast(error.message || 'Enregistrement impossible.', 'error');
                }
                return null;
            });
        }

        function markDirtyAndQueue(delay, opts) {
            opts = opts || {};
            state.editVersion += 1;
            state.localDirty = true;
            updateChrome();
            if (state.saveTimer) window.clearTimeout(state.saveTimer);
            if (state.isSaving) {
                state.saveQueued = {
                    rerenderInspector: !!(state.saveQueued && state.saveQueued.rerenderInspector) || !!opts.rerenderInspector,
                    skipPreviewReload: !!(state.saveQueued && state.saveQueued.skipPreviewReload) && !!opts.skipPreviewReload
                };
                return;
            }
            if (opts.immediate) {
                state.saveTimer = null;
                flushSave(opts);
                return;
            }
            state.saveTimer = window.setTimeout(function () {
                state.saveTimer = null;
                flushSave(opts);
            }, delay == null ? 650 : delay);
        }

        function flushSave(opts) {
            opts = opts || {};
            if (state.saveTimer) { window.clearTimeout(state.saveTimer); state.saveTimer = null; }
            if (state.isSaving) {
                state.saveQueued = {
                    rerenderInspector: !!(state.saveQueued && state.saveQueued.rerenderInspector) || !!opts.rerenderInspector,
                    skipPreviewReload: !!(state.saveQueued && state.saveQueued.skipPreviewReload) && !!opts.skipPreviewReload
                };
                return;
            }
            var c = selectedContainer();
            if (!c) { state.localDirty = false; updateChrome(); return; }
            var version = state.editVersion;
            state.isSaving = true;
            updateChrome();
            saveContainerNow(c, {
                onSuccess: function (payload) {
                    state.isSaving = false;
                    if (state.editVersion === version) state.localDirty = false;
                    if (opts.rerenderInspector) {
                        renderPlan();
                        renderInspector();
                    } else {
                        renderPlan();
                        var titleEl = els.inspector.querySelector('.vtb-insp-title');
                        if (titleEl) titleEl.textContent = planTitle(c);
                        if (c.type !== 'editorial_text') {
                            var nameEl = els.inspector.querySelector('.vtb-card .vtb-source-name');
                            if (nameEl) nameEl.textContent = (c.content && c.content.title) ? c.content.title : c.label;
                        }
                    }
                    updateChrome();
                    var patched = payload && payload.preview_html
                        ? replacePreviewContainer(c.id, payload.preview_html)
                        : false;
                    if (patched) {
                        sendSelect(c.id, false);
                    } else if (!opts.skipPreviewReload) {
                        reloadPreview(c.id);
                    }
                    if (state.saveQueued) {
                        var queued = state.saveQueued;
                        state.saveQueued = null;
                        flushSave({
                            rerenderInspector: queued.rerenderInspector,
                            skipPreviewReload: queued.skipPreviewReload
                        });
                    }
                },
                onError: function (error) {
                    state.isSaving = false;
                    state.localDirty = true;
                    state.saveQueued = null;
                    updateChrome();
                    showToast(error.message || 'Enregistrement impossible.', 'error');
                },
            });
        }

        function waitForPendingSave(callback) {
            if (state.saveTimer) { flushSave({}); }
            if (!state.isSaving) { callback(); return; }
            var attempts = 0;
            var timer = window.setInterval(function () {
                attempts += 1;
                if (!state.isSaving || attempts > 80) {
                    window.clearInterval(timer);
                    callback();
                }
            }, 100);
        }

        /* ---------------------------------------------------- Sélection/mode */
        function selectContainer(id, opts) {
            if (!containerById(id)) return;
            opts = opts || {};
            if (String(state.selectedId) === String(id)) {
                if (state.edition === 'edit') sendSelect(id, true);
                return;
            }
            state.selectedId = parseInt(id, 10) || id;
            state.ghostTemplate = null;
            state.familyFilter = 'all';
            clearGhostPreview(true);
            renderAll();
            els.inspector.scrollTop = 0;
            if (state.edition === 'edit') sendSelect(id, true);
            if (opts.scrollPlan !== false) {
                window.requestAnimationFrame(function () {
                    var pb = els.planSheet.querySelector('.vtb-plan-block.is-selected');
                    if (pb && pb.scrollIntoView) pb.scrollIntoView({ block: 'nearest' });
                });
            }
        }

        function setEdition(edition) {
            if (edition !== 'edit' && edition !== 'preview') edition = 'edit';
            if (state.edition === edition) return;
            state.edition = edition;
            state.ghostTemplate = null;
            clearGhostPreview(true);
            updateChrome();
            renderInspector();
            sendMode();
            if (edition === 'edit' && state.selectedId) sendSelect(state.selectedId, true);
        }
        function setFormat(format) {
            if (format !== 'desktop' && format !== 'mobile') format = 'desktop';
            if (state.format === format) return;
            state.format = format;
            state.ghostTemplate = null;
            clearGhostPreview(true);
            updateChrome();
            sendMode();
            if (state.edition === 'edit' && state.selectedId) sendSelect(state.selectedId, true);
        }
        function setModeButton(value) {
            if (value === 'edit' || value === 'preview') setEdition(value);
            else if (value === 'desktop' || value === 'mobile') setFormat(value);
        }

        /* ------------------------------------------ Modale « Ajouter » */
        function availableGalleryImages() {
            return (state.data.galleryImages || []).filter(function (img) { return img.available !== false; });
        }
        function openAddModal(beforeId, afterId) {
            var available = availableGalleryImages();
            var preselected = available.slice(0, 3).map(function (img) { return parseInt(img.id, 10); });
            state.addModal = {
                type: 'text', beforeId: parseInt(beforeId, 10) || 0, afterId: parseInt(afterId, 10) || 0,
                textTitle: 'Titre de la section', textEyebrow: '',
                photoIds: preselected, textId: state.data.texts.length ? parseInt(state.data.texts[0].id, 10) : 0,
                error: '',
            };
            renderAddModal();
        }
        function closeAddModal() {
            state.addModal = null;
            els.addModal.hidden = true;
            els.addContent.innerHTML = '';
        }
        function insertionLabel(m) {
            var list = state.data.containers;
            if (m.beforeId) {
                for (var i = 0; i < list.length; i += 1) if (String(list[i].id) === String(m.beforeId)) return 'Insertion avant « ' + planTitle(list[i]) + ' ».';
            }
            if (m.afterId) {
                for (var j = 0; j < list.length; j += 1) if (String(list[j].id) === String(m.afterId)) return 'Insertion après « ' + planTitle(list[j]) + ' ».';
            }
            return 'Insertion en fin de page.';
        }
        var ADD_TYPES = [
            ['text', 'T', 'Texte', 'Titre, sur-titre, texte libre et bouton optionnel.'],
            ['gallery', '▧', 'Photos', 'Une sélection de photos de la Vitrine. Minimum 1 photo.'],
            ['events', '◷', 'Événements', 'Événements du calendrier tagués « Vitrine ».'],
            ['blog', '▤', 'Journal', 'Articles du Journal tagués « Article Vitrine », résolus en direct.'],
            ['members', '◎', 'Membres', 'Liste des membres publiés sur la vitrine, résolue en direct.'],
            ['editorial_text', '✎', 'Bloc éditorial', 'Un texte de la bibliothèque du Cercle, résolu en direct.'],
        ];
        function renderAddModal() {
            var m = state.addModal;
            if (!m) return;
            var opts = ADD_TYPES.map(function (t) {
                return '<button type="button" class="vtb-source-option' + (m.type === t[0] ? ' is-active' : '') + '" data-vtb-action="add-type" data-type="' + t[0] + '" aria-pressed="' + (m.type === t[0] ? 'true' : 'false') + '"><span class="vtb-so-icon">' + t[1] + '</span><span class="vtb-so-text"><span class="vtb-so-name">' + t[2] + '</span><span class="vtb-so-desc">' + t[3] + '</span></span></button>';
            }).join('');
            var config = '';
            var disabled = false;
            var note = 'La section est ajoutée à l’emplacement choisi.';
            if (m.type === 'text') {
                config += fieldHtml('Titre de la section', 'add.textTitle', m.textTitle, { placeholder: 'Titre de la section' });
                config += fieldHtml('Sur-titre (optionnel)', 'add.textEyebrow', m.textEyebrow, { placeholder: 'ex. LE CERCLE' });
                config += '<div class="vtb-info-box"><div class="vtb-info-row"><span class="vtb-info-ic">T</span><div><strong>Texte libre</strong><span class="vtb-muted">Le contenu détaillé et les boutons se règlent ensuite dans l’inspecteur ou via « Modifier la source ».</span></div></div></div>';
            } else if (m.type === 'gallery') {
                var available = availableGalleryImages();
                var selected = m.photoIds.map(String);
                var cards = available.map(function (img) {
                    var active = selected.indexOf(String(img.id)) !== -1;
                    return '<button type="button" class="vtb-pick-photo' + (active ? ' is-selected' : '') + '" data-vtb-action="add-toggle-photo" data-id="' + img.id + '" aria-pressed="' + (active ? 'true' : 'false') + '"><img src="' + escapeHtml(img.thumb) + '" alt=""><span class="vtb-pick-name">' + escapeHtml(img.title || 'Photo') + '</span><span class="vtb-pick-check" aria-hidden="true">✓</span></button>';
                }).join('');
                if (!available.length) cards = '<div class="vtb-pick-warning">Aucune photo « Photo Vitrine » n’est disponible pour le moment.</div>';
                config += '<div class="vtb-field"><label>Choisir les photos</label><div class="vtb-picker-grid">' + cards + '</div><div class="vtb-pick-info"><span><strong>' + m.photoIds.length + '</strong> photo' + (m.photoIds.length > 1 ? 's' : '') + ' sélectionnée' + (m.photoIds.length > 1 ? 's' : '') + '</span><span>Minimum 1 photo</span></div>' + (m.photoIds.length === 0 ? '<div class="vtb-pick-warning">Sélectionnez au moins une photo pour créer une section Photos.</div>' : '') + '</div>';
                config += '<div class="vtb-info-box"><div class="vtb-info-row"><span class="vtb-info-ic">▧</span><div><strong>Gabarit Mosaïque (colonnes) par défaut</strong><span class="vtb-muted">Vous pourrez changer de présentation et modifier la sélection dans l’inspecteur.</span></div></div></div>';
                if (m.photoIds.length === 0) { disabled = true; note = 'Ajoutez au moins une photo pour continuer.'; }
                else note = 'Créée avec le gabarit Mosaïque (colonnes), modifiable ensuite.';
            } else if (m.type === 'editorial_text') {
                if (!state.data.texts.length) {
                    config += '<div class="vtb-pick-warning">Aucun texte dans la bibliothèque du Cercle. <a href="' + escapeHtml(state.data.urls.textIndex) + '" target="_blank" rel="noopener">Créer un texte</a> avant d’utiliser un bloc éditorial.</div>';
                    disabled = true;
                    note = 'Créez d’abord un texte dans la bibliothèque.';
                } else {
                    var topts = state.data.texts.map(function (t) { return [t.id, t.title]; });
                    config += fieldHtml('Texte du Cercle', 'add.textId', m.textId, { select: topts, structural: false });
                    config += '<div class="vtb-info-box"><div class="vtb-info-row"><span class="vtb-info-ic">✎</span><div><strong>Contenu résolu en direct</strong><span class="vtb-muted">Le texte est stocké dans la bibliothèque du Cercle : le modifier met à jour toutes les pages qui l’utilisent.</span></div></div></div>';
                }
            } else if (m.type === 'events') {
                config += '<div class="vtb-info-box"><div class="vtb-info-row"><span class="vtb-info-ic">◷</span><div><strong>Agenda</strong><span class="vtb-muted">La section est créée avec les réglages par défaut. Utilisez ensuite « Gérer les événements » pour choisir les événements, leur illustration et leur présentation.</span></div></div></div>';
            } else if (m.type === 'blog') {
                config += '<div class="vtb-info-box"><div class="vtb-info-row"><span class="vtb-info-ic">▤</span><div><strong>Journal</strong><span class="vtb-muted">Les articles tagués « Article Vitrine » sont résolus en direct. La mise en page de chaque article se règle ensuite dans « Gérer les articles ».</span></div></div></div>';
            } else {
                config += '<div class="vtb-ctrl-hint">Les fiches publiées apparaissent automatiquement, sans republication de la page.</div>';
            }
            var typeLabel = m.type === 'editorial_text' ? 'Bloc éditorial' : (m.type === 'gallery' ? 'Photos' : (m.type === 'events' ? 'Événements' : (m.type === 'blog' ? 'Journal' : (m.type === 'members' ? 'Membres' : 'Texte'))));
            var html = '<div class="vtb-modal vtb-add-modal" role="dialog" aria-modal="true" aria-labelledby="vtb-add-title"><div class="vtb-modal-head"><div><h2 class="vtb-modal-title" id="vtb-add-title">Ajouter une section</h2><div class="vtb-modal-sub">' + escapeHtml(insertionLabel(m)) + '</div></div><button type="button" class="vtb-modal-close" data-vtb-action="close-add" aria-label="Fermer">×</button></div><div class="vtb-add-body"><div class="vtb-source-list"><div class="vtb-step-label">Type de section</div>' + opts + '</div><div class="vtb-add-config"><div class="vtb-step-label">' + escapeHtml(typeLabel) + '</div>' + config + '</div></div><div class="vtb-modal-foot"><span class="vtb-modal-note">' + escapeHtml(note) + '</span><div class="vtb-modal-actions"><button type="button" class="vtb-btn vtb-btn-ghost" data-vtb-action="close-add">Annuler</button><button type="button" class="vtb-btn vtb-btn-primary" data-vtb-action="create-add"' + (disabled ? ' disabled' : '') + '>Créer la section</button></div></div></div>';
            els.addModal.hidden = false;
            els.addContent.innerHTML = html;
        }
        function createAddSection() {
            var m = state.addModal;
            if (!m) return;
            if (m.type === 'gallery' && !m.photoIds.length) return;
            if (m.type === 'editorial_text' && !m.textId) return;
            var pairs = [['type', m.type], ['before_id', m.beforeId || 0], ['after_id', m.afterId || 0]];
            if (m.type === 'text') {
                pairs.push(['title', m.textTitle || 'Titre de la section']);
                pairs.push(['eyebrow', m.textEyebrow || '']);
                pairs.push(['body', '']);
            } else if (m.type === 'gallery') {
                pairs.push(['title', 'Photographies']);
                m.photoIds.forEach(function (id) { pairs.push(['image_ids[]', id]); });
            } else if (m.type === 'editorial_text') {
                pairs.push(['text_id', m.textId]);
            }
            var btn = els.addContent.querySelector('[data-vtb-action="create-add"]');
            if (btn) btn.disabled = true;
            postForm(state.data.urls.add, pairs).then(function (payload) {
                var newId = payload.container_id;
                state.data = payload.data;
                state.localDirty = false;
                state.lastSaved = nowHM();
                closeAddModal();
                state.selectedId = newId;
                state.familyFilter = 'all';
                state.editVersion += 1;
                renderAll();
                els.inspector.scrollTop = 0;
                reloadPreview(newId);
                showToast('Section ajoutée.', 'success');
            }).catch(function (error) {
                if (btn) btn.disabled = false;
                m.error = error.message || 'Impossible de créer la section.';
                renderAddModalWithError(m.error);
            });
        }
        function renderAddModalWithError(message) {
            renderAddModal();
            var cfg = els.addContent.querySelector('.vtb-add-config');
            if (cfg) {
                var err = document.createElement('div');
                err.className = 'vtb-source-error';
                err.setAttribute('role', 'alert');
                err.textContent = message;
                cfg.insertBefore(err, cfg.firstChild);
            }
        }

        /* ------------------------------------------- Volet « Modifier la source » */
        function openSourceEditor(focusId, level) {
            var c = selectedContainer();
            if (!c) return;
            if (c.type === 'text') {
                state.sourceEditor = { containerId: c.id, type: 'text', dirty: false, confirm: false, error: '', draft: { eyebrow: c.content.eyebrow || '', title: c.content.title || '', body: c.content.body || '', button_label: c.content.button_label || '', button_url: c.content.button_url || '' } };
            } else if (c.type === 'gallery') {
                state.sourceEditor = { containerId: c.id, type: 'gallery', dirty: false, confirm: false, error: '', draft: { ids: (c.content.image_ids || []).map(function (id) { return parseInt(id, 10); }), search: '', gallery: 'all' } };
            } else if (c.type === 'events') {
                var eventList = (c.extras && c.extras.events) ? c.extras.events : [];
                var eventDrafts = {};
                var eventSelection = {};
                var eventInitialSelection = {};
                var eventEntryIds = [];
                eventList.forEach(function (ev) {
                    var eid = String(ev.id);
                    eventDrafts[eid] = JSON.parse(JSON.stringify(ev.meta || {}));
                    eventSelection[eid] = !!ev.selected;
                    eventInitialSelection[eid] = !!ev.selected || (!!ev.in_content && !eventCanSelect(ev));
                    eventEntryIds.push(eid);
                });
                var focusEventId = parseInt(focusId, 10) || 0;
                if (!eventDrafts[String(focusEventId)]) {
                    focusEventId = eventList.length ? parseInt(eventList[0].id, 10) : 0;
                }
                state.sourceEditor = {
                    containerId: c.id, type: 'events', selectedEventId: focusEventId,
                    drafts: eventDrafts, entryIds: eventEntryIds,
                    selection: eventSelection, initialSelection: eventInitialSelection,
                    dirtyEvents: {}, dirty: false, confirm: false, error: '',
                    previewHtml: {}, previewDirty: {}, previewToken: 0, previewTimer: null, saving: false,
                    ghostMode: null, ghostKey: '', ghostToken: 0, ghostCache: {},
                };
            } else if (c.type === 'editorial_text') {
                var textId = parseInt(c.content.text_id, 10) || 0;
                var text = null;
                (state.data.texts || []).forEach(function (t) { if (parseInt(t.id, 10) === textId) text = t; });
                if (!text) { showToast('Aucun texte du Cercle n’est sélectionné pour ce bloc.', 'info'); return; }
                state.sourceEditor = { containerId: c.id, type: 'editorial_text', textId: textId, dirty: false, confirm: false, error: '', draft: { title: text.title || '', subtitle: text.subtitle || '', body: text.body || '' } };
            } else if (c.type === 'blog') {
                var journalArticles = (c.extras && c.extras.articles) ? c.extras.articles : [];
                var articleDrafts = {};
                journalArticles.forEach(function (article) {
                    articleDrafts[String(article.id)] = JSON.parse(JSON.stringify(article.meta || {}));
                });
                var focusPostId = parseInt(focusId, 10) || 0;
                if (!articleDrafts[String(focusPostId)]) {
                    focusPostId = journalArticles.length ? parseInt(journalArticles[0].id, 10) : 0;
                }
                var firstArticle = journalArticles.length ? journalArticles[0] : null;
                var focusIsFeatured = !!(firstArticle && String(firstArticle.id) === String(focusPostId));
                var initialLevel = level === 'principal' || level === 'detail'
                    ? level
                    : (focusIsFeatured ? 'principal' : 'detail');
                state.sourceEditor = {
                    containerId: c.id, type: 'blog', selectedPostId: focusPostId,
                    level: initialLevel,
                    drafts: articleDrafts, dirtyPosts: {}, dirty: false, confirm: false,
                    error: '', previewHtml: {}, previewDirty: {}, previewToken: 0,
                    previewTimer: null, saving: false,
                    ghostMode: null, ghostKey: '', ghostToken: 0, ghostCache: {},
                };
            } else {
                return;
            }
            if (state.sourceEditor.type === 'events') {
                eventSyncModalState();
            }
            renderSourceModal();
        }
        function closeSourceEditor() {
            state.sourceEditor = null;
            els.sourceModal.hidden = true;
            els.sourceContent.innerHTML = '';
        }
        function requestCloseSource() {
            var ed = state.sourceEditor;
            if (!ed) return;
            if (ed.dirty) {
                ed.confirm = true;
                renderSourceModal();
            } else {
                closeSourceEditor();
            }
        }
        function closeBlogSourceModal() {
            if (!els.blogSourceModal) return;
            state.blogSourcePostId = 0;
            els.blogSourceModal.hidden = true;
            if (els.blogSourceFrame) els.blogSourceFrame.src = 'about:blank';
        }
        function refreshAfterBlogSourceChange(postId) {
            var containerId = state.sourceEditor && state.sourceEditor.type === 'blog' ? state.sourceEditor.containerId : state.selectedId;
            var previousLevel = state.sourceEditor && state.sourceEditor.type === 'blog' ? state.sourceEditor.level : 'detail';
            var refreshUrl = (state.data.urls && state.data.urls.refresh) || ('/vitrine/admin/builder-refresh?id=' + encodeURIComponent(String(state.data.page && state.data.page.id || 0)));
            fetch(refreshUrl, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(function (res) { return res.json(); })
                .then(function (payload) {
                    if (!payload || !payload.success || !payload.data) throw new Error('refresh');
                    state.data = payload.data;
                    if (containerId && containerById(containerId)) state.selectedId = containerId;
                    closeSourceEditor();
                    renderAll();
                    reloadPreview(state.selectedId);
                    if (containerId && containerById(containerId)) openSourceEditor(postId, previousLevel);
                    showToast('Article mis à jour.', 'success');
                })
                .catch(function () {
                    showToast('Article enregistré — rechargez le constructeur pour voir les changements.', 'success');
                });
        }
        function openBlogSourceModal(postId) {
            if (!els.blogSourceModal || !els.blogSourceFrame) return;
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'blog') return;
            var c = containerById(ed.containerId);
            var pid = parseInt(postId, 10) || parseInt(ed.selectedPostId, 10) || 0;
            var article = c ? blogArticleFor(c, pid) : null;
            if (!article || !article.edit_url) { showToast('Édition de l’article indisponible.', 'error'); return; }
            var base = (state.data.urls && state.data.urls.articleSource) || '/vitrine/admin/article-source';
            state.blogSourcePostId = pid;
            if (els.blogSourceSub) els.blogSourceSub.textContent = 'Texte, photos et catégorie sont édités dans HumHub · ' + (article.title || 'Article');
            els.blogSourceModal.hidden = false;
            els.blogSourceFrame.src = base + (base.indexOf('?') >= 0 ? '&' : '?') + 'id=' + encodeURIComponent(String(pid));
        }

        function markSourceDirty() {
            var ed = state.sourceEditor;
            if (!ed) return;
            ed.error = '';
            if (!ed.dirty) {
                ed.dirty = true;
                var modal = els.sourceContent.querySelector('.vtb-source-modal');
                if (modal) modal.classList.add('has-dirty');
            }
        }
        function toggleEventSelection(eventId) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'events') return;
            var c = containerById(ed.containerId);
            var entry = eventEntryFor(c, eventId);
            if (!entry) return;
            if (!eventCanSelect(entry) && !ed.selection[String(eventId)]) return;
            var key = String(eventId);
            if (ed.selection[key] && entry.published) {
                openConfirm('Retirer « ' + (entry.title || 'cet événement') + ' » de ce bloc ? Le retrait sera appliqué à la prochaine publication de la page.', function () {
                    ed.selection[key] = false;
                    ed.confirm = false;
                    ed.error = '';
                    eventSyncModalState();
                    renderSourceModal();
                });
                return;
            }
            ed.selection[key] = !ed.selection[key];
            ed.error = '';
            eventSyncModalState();
            renderSourceModal();
        }
        function sourceModalHtml(ed) {
            var c = containerById(ed.containerId);
            if (!c) return '';
            var title = '';
            var sub = '';
            var badge = '';
            var body = '';
            var footNote = '';
            var saveLabel = 'Enregistrer';
            var errorBanner = '<div class="vtb-source-error" data-vtb-source-error role="alert"' + (ed.error ? '' : ' hidden') + '>' + escapeHtml(ed.error || '') + '</div>';
            if (ed.type === 'text') {
                title = ed.draft.title || 'Texte';
                sub = 'Texte libre propre à cette section';
                badge = '<span class="vtb-tag frozen">Nécessite republication</span>';
                body = '<div class="vtb-source-body"><div class="vtb-source-grid two"><div class="vtb-source-main"><div class="vtb-field-row"><div class="vtb-field"><label for="vtb-src-eyebrow">Sur-titre</label><input class="vtb-text-input" id="vtb-src-eyebrow" type="text" data-vtb-src-field="eyebrow" value="' + escapeHtml(ed.draft.eyebrow) + '" autocomplete="off"></div><div class="vtb-field"><label for="vtb-src-title">Titre</label><input class="vtb-text-input" id="vtb-src-title" type="text" data-vtb-src-field="title" value="' + escapeHtml(ed.draft.title) + '" autocomplete="off"></div></div><div class="vtb-field"><label for="vtb-src-body">Texte</label><textarea class="vtb-textarea" id="vtb-src-body" rows="11" data-vtb-src-field="body">' + escapeHtml(ed.draft.body) + '</textarea><div class="vtb-ctrl-hint">Une ligne vide crée un nouveau paragraphe.</div></div><div class="vtb-field-row"><div class="vtb-field"><label for="vtb-src-btn-label">Bouton — libellé (optionnel)</label><input class="vtb-text-input" id="vtb-src-btn-label" type="text" data-vtb-src-field="button_label" value="' + escapeHtml(ed.draft.button_label) + '" autocomplete="off"></div><div class="vtb-field"><label for="vtb-src-btn-url">Bouton — lien (optionnel)</label><input class="vtb-text-input" id="vtb-src-btn-url" type="text" data-vtb-src-field="button_url" value="' + escapeHtml(ed.draft.button_url) + '" autocomplete="off"></div></div>' + errorBanner + '</div><aside class="vtb-source-side"><div class="vtb-side-card"><h4>Texte propre à la section</h4><ul class="vtb-usage-list"><li><span class="vtb-usage-ic">▤</span><span>Cette page uniquement</span></li></ul></div><div class="vtb-side-callout warn">' + ICONS.lock + '<span>Le texte est enregistré dans le brouillon de la page. <strong>Republier</strong> est nécessaire pour le rendre public.</span></div></aside></div></div>';
                footNote = 'Le texte est enregistré dans le brouillon de la page. Republier pour le rendre public.';
                saveLabel = 'Enregistrer le texte';
            } else if (ed.type === 'editorial_text') {
                title = ed.draft.title || 'Texte du Cercle';
                sub = 'Bibliothèque de textes du Cercle';
                badge = '<span class="vtb-tag direct">Visible immédiatement</span>';
                var tObj = null;
                (state.data.texts || []).forEach(function (t) { if (parseInt(t.id, 10) === ed.textId) tObj = t; });
                var usage = (tObj && tObj.used_pages) ? tObj.used_pages : [];
                var usageHtml = usage.length ? usage.map(function (p) { return '<li><span class="vtb-usage-ic">▤</span><span>' + escapeHtml(p.title) + '</span></li>'; }).join('') : '<li><span class="vtb-usage-ic">▤</span><span>Aucune page pour le moment</span></li>';
                body = '<div class="vtb-source-body"><div class="vtb-source-grid two"><div class="vtb-source-main"><div class="vtb-field-row"><div class="vtb-field"><label for="vtb-src-subtitle">Sur-titre</label><input class="vtb-text-input" id="vtb-src-subtitle" type="text" data-vtb-src-field="subtitle" value="' + escapeHtml(ed.draft.subtitle) + '" autocomplete="off"></div><div class="vtb-field"><label for="vtb-src-title">Titre du texte</label><input class="vtb-text-input" id="vtb-src-title" type="text" data-vtb-src-field="title" value="' + escapeHtml(ed.draft.title) + '" autocomplete="off"></div></div><div class="vtb-field"><label for="vtb-src-body">Contenu (texte enrichi HumHub)</label><textarea class="vtb-textarea" id="vtb-src-body" rows="12" data-vtb-src-field="body">' + escapeHtml(ed.draft.body) + '</textarea><div class="vtb-ctrl-hint">Le texte est stocké dans la bibliothèque du Cercle. La mise en forme enrichie (gras, liens, listes) peut être complétée depuis l’onglet Textes.</div></div>' + errorBanner + '</div><aside class="vtb-source-side"><div class="vtb-side-card"><h4>Utilisé sur ' + usage.length + ' page' + (usage.length > 1 ? 's' : '') + '</h4><ul class="vtb-usage-list">' + usageHtml + '</ul></div><div class="vtb-side-callout live">' + ICONS.dot + '<span>Résolu en direct : l’enregistrement met à jour toutes les pages qui utilisent ce texte, sans republication.</span></div></aside></div></div>';
                footNote = 'Les pages utilisatrices sont mises à jour immédiatement. Aucune republication n’est nécessaire.';
                saveLabel = 'Enregistrer le texte';
            } else if (ed.type === 'gallery') {
                var map = galleryImagesMap(c);
                var selectedIds = ed.draft.ids.slice();
                var selectedSet = {};
                selectedIds.forEach(function (id) { selectedSet[String(id)] = true; });
                title = c.content.title || 'Photos';
                sub = 'Sélection de la section · minimum 1 photo';
                badge = '<span class="vtb-tag frozen">Nécessite republication</span>';
                var rows = selectedIds.map(function (id, index) {
                    var img = map[String(id)];
                    if (!img) return '';
                    return '<div class="vtb-src-photo-row"><div class="vtb-src-thumb"><img src="' + escapeHtml(img.thumb) + '" alt=""></div><div class="vtb-src-info"><div class="vtb-src-item-title">' + escapeHtml(img.title || 'Photo') + '</div><div class="vtb-src-item-meta">' + escapeHtml((img.author || '') + (img.author && img.gallery_title ? ' · ' : '') + (img.gallery_title || '')) + '</div></div><div class="vtb-src-row-actions"><button type="button" class="vtb-mini-icon" data-vtb-action="source-photo-up" data-id="' + img.id + '" title="Monter" aria-label="Monter"' + (index === 0 ? ' disabled' : '') + '>' + ICONS.up + '</button><button type="button" class="vtb-mini-icon" data-vtb-action="source-photo-down" data-id="' + img.id + '" title="Descendre" aria-label="Descendre"' + (index === selectedIds.length - 1 ? ' disabled' : '') + '>' + ICONS.down + '</button><button type="button" class="vtb-mini-icon vtb-danger" data-vtb-action="source-photo-remove" data-id="' + img.id + '" title="Retirer de la sélection" aria-label="Retirer">' + ICONS.trash + '</button></div></div>';
                }).join('');
                var allImages = (c.extras && c.extras.images) ? c.extras.images : [];
                var available = allImages.filter(function (img) { return img.available !== false && !selectedSet[String(img.id)]; });
                var galleries = [];
                allImages.forEach(function (img) { if (img.gallery_title && galleries.indexOf(img.gallery_title) === -1) galleries.push(img.gallery_title); });
                var galleryOptions = '<option value="all">Toutes les galeries</option>' + galleries.map(function (g) { return '<option value="' + escapeHtml(g) + '"' + (ed.draft.gallery === g ? ' selected' : '') + '>' + escapeHtml(g) + '</option>'; }).join('');
                var cards = available.map(function (img) {
                    var hay = normalizeGeneric([img.title, img.gallery_title, img.author, img.format].join(' '));
                    return '<button type="button" class="vtb-src-avail-card" data-vtb-action="source-photo-add" data-id="' + img.id + '" data-search="' + escapeHtml(hay) + '" data-gallery="' + escapeHtml(img.gallery_title || '') + '" title="Ajouter ' + escapeHtml(img.title || 'Photo') + '"><img src="' + escapeHtml(img.thumb) + '" alt=""><span class="vtb-src-avail-plus" aria-hidden="true">+</span><span class="vtb-src-avail-name">' + escapeHtml(img.title || 'Photo') + '</span><span class="vtb-src-avail-meta">' + escapeHtml((img.author || '') + (img.author && img.gallery_title ? ' · ' : '') + (img.gallery_title || '')) + '</span></button>';
                }).join('');
                var galleryPreview = ed.previewHtml || '<div class="vtw-preview-empty">Chargement de l’aperçu…</div>';
                body = '<div class="vtb-source-body vtb-blog-source-body"><div class="vtw vtw-photos">'
                    + '<aside class="vtw-list" aria-label="Photos sélectionnées"><div class="vtw-list-head"><h3 class="vtw-list-title">Sélection <span class="vtb-src-count">' + selectedIds.length + '</span></h3><div class="vtw-list-sub">Ces photos composent la section. Utilisez les flèches pour les réordonner.</div></div><div class="vtw-list-scroll" data-vtb-scroll="selected">' + errorBanner + '<div class="vtb-src-selected-list">' + rows + '</div></div></aside>'
                    + '<section class="vtw-preview" aria-label="Aperçu de la section"><div class="vtw-preview-label"><span>Aperçu de la section</span></div><div class="vtw-preview-canvas" data-vtb-gallery-source-preview>' + galleryPreview + '</div></section>'
                    + '<aside class="vtw-settings" aria-label="Photos disponibles"><div class="vtw-list-head"><h3 class="vtw-list-title">Disponibles <span class="vtb-src-count" data-vtb-avail-count>' + available.length + '</span></h3><div class="vtb-src-tools"><div class="vtb-search-wrap"><input type="search" data-vtb-src-search placeholder="Rechercher une photo…" value="' + escapeHtml(ed.draft.search) + '" aria-label="Rechercher une photo" autocomplete="off"></div><select data-vtb-src-gallery aria-label="Filtrer par galerie">' + galleryOptions + '</select></div></div><div class="vtw-list-scroll" data-vtb-scroll="available"><div class="vtb-src-avail-grid">' + cards + '<div class="vtb-src-empty" data-vtb-avail-empty' + (available.length ? ' hidden' : '') + '>Aucune photo disponible avec ces critères.</div></div></div></aside>'
                    + '</div></div>';
                footNote = ed.draft.ids.length + ' photo' + (ed.draft.ids.length > 1 ? 's' : '') + ' sélectionnée' + (ed.draft.ids.length > 1 ? 's' : '') + ' · minimum 1 · modifications visibles après republication';
                saveLabel = 'Enregistrer la sélection';
            } else if (ed.type === 'events') {
                title = c.content.title || 'Agenda';
                sub = 'Événements publiés, candidats et mise en page par événement';
                badge = '<span class="vtb-tag frozen">Nécessite republication</span>';
                body = eventEditorBodyHtml(ed, c);
                footNote = eventFooterNote(ed);
                saveLabel = 'Enregistrer les modifications';
            } else if (ed.type === 'blog') {
                title = c.content.title || 'Journal';
                sub = 'Articles tagués « Article Vitrine » · mise en page de chaque article';
                badge = '<span class="vtb-tag direct">Résolu en direct</span>';
                body = blogEditorBodyHtml(ed, c);
                footNote = blogFooterNote(ed);
                saveLabel = 'Enregistrer les réglages';
            }
            var crumbCurrent = '';
            if (ed.type === 'blog') {
                var crumbArticle = blogArticleFor(c, ed.selectedPostId);
                crumbCurrent = crumbArticle ? (crumbArticle.title || 'Article') : 'Articles';
            } else if (ed.type === 'events') {
                var crumbEvent = eventEntryFor(c, ed.selectedEventId);
                crumbCurrent = crumbEvent ? (crumbEvent.title || 'Événement') : 'Événements';
            } else if (ed.type === 'gallery') {
                crumbCurrent = 'Photos';
            } else if (ed.type === 'editorial_text') {
                crumbCurrent = ed.draft.title || 'Texte du Cercle';
            } else {
                crumbCurrent = ed.draft.title || 'Texte';
            }
            var crumbPage = state.data.page.title || 'Page';
            var crumbSection = c.title || c.label || 'Section';
            var crumbLabel = crumbCurrent || crumbSection;
            var pageKey = crumbPage.toLowerCase();
            var sectionKey = crumbSection.toLowerCase();
            var currentKey = crumbLabel.toLowerCase();
            var sourceCrumbItems = [{ label: 'Vitrine', url: state.data.urls.index || '/vitrine/admin' }];
            if (sectionKey === pageKey) {
                var pageIsCurrent = currentKey === pageKey;
                sourceCrumbItems.push({ label: crumbPage, action: pageIsCurrent ? null : 'source-close', current: pageIsCurrent, id: pageIsCurrent ? 'vtb-source-title' : null });
                if (!pageIsCurrent) sourceCrumbItems.push({ label: crumbLabel, current: true, id: 'vtb-source-title' });
            } else {
                sourceCrumbItems.push({ label: crumbPage, action: 'source-close' });
                if (currentKey === sectionKey) {
                    sourceCrumbItems.push({ label: crumbSection, current: true, id: 'vtb-source-title' });
                } else {
                    sourceCrumbItems.push({ label: crumbSection, action: 'source-close' });
                    sourceCrumbItems.push({ label: crumbLabel, current: true, id: 'vtb-source-title' });
                }
            }
            var sourceCrumbs = crumbsHtml(sourceCrumbItems);
            var confirm = ed.confirm;
            var actions = confirm
                ? '<button type="button" class="vtb-btn vtb-btn-ghost" data-vtb-action="source-stay">Continuer l’édition</button><button type="button" class="vtb-btn vtb-btn-danger" data-vtb-action="source-discard">Abandonner</button>'
                : '<button type="button" class="vtb-btn vtb-btn-ghost" data-vtb-action="close-source">Annuler</button><button type="button" class="vtb-btn vtb-btn-primary" data-vtb-action="save-source">' + saveLabel + '</button>';
            // Correct typo-proof action names (data attributes use source-* consistently)
            actions = confirm
                ? '<button type="button" class="vtb-btn vtb-btn-ghost" data-vtb-action="source-stay">Continuer l’édition</button><button type="button" class="vtb-btn vtb-btn-danger" data-vtb-action="source-discard">Abandonner</button>'
                : '<button type="button" class="vtb-btn vtb-btn-ghost" data-vtb-action="source-close">Annuler</button><button type="button" class="vtb-btn vtb-btn-primary" data-vtb-action="source-save">' + saveLabel + '</button>';
            return '<div class="vtb-source-modal' + (ed.dirty ? ' has-dirty' : '') + '" role="dialog" aria-modal="true" aria-labelledby="vtb-source-title"><div class="vtb-source-head"><div class="vtb-source-head-main">' + sourceCrumbs + '<div class="vtb-source-sub">' + escapeHtml(sub) + '</div></div><div class="vtb-source-head-side">' + badge + '<button type="button" class="vtb-modal-close" data-vtb-action="source-close" aria-label="Fermer">×</button></div></div>' + body + '<div class="vtb-source-foot"><div class="vtb-source-foot-meta"><span class="vtb-save-indicator">Modifications non enregistrées</span><span class="vtb-source-foot-note">' + escapeHtml(confirm ? 'Abandonner les modifications non enregistrées ?' : footNote) + '</span></div><div class="vtb-source-foot-actions">' + actions + '</div></div></div>';
        }
        function renderSourceModal() {
            var ed = state.sourceEditor;
            if (!ed) { els.sourceModal.hidden = true; els.sourceContent.innerHTML = ''; return; }
            var scrolls = {};
            els.sourceContent.querySelectorAll('[data-vtb-scroll]').forEach(function (el) { scrolls[el.getAttribute('data-vtb-scroll')] = el.scrollTop; });
            els.sourceModal.hidden = false;
            els.sourceContent.innerHTML = sourceModalHtml(ed);
            els.sourceContent.querySelectorAll('[data-vtb-scroll]').forEach(function (el) {
                var key = el.getAttribute('data-vtb-scroll');
                if (scrolls[key] != null) el.scrollTop = scrolls[key];
            });
            if (ed.type === 'gallery') filterSourcePhotos();
            if (ed.type === 'gallery') requestGallerySourcePreview();
            if (ed.type === 'blog') {
                bindBlogPresentationPicker();
                syncBlogContextDom();
                requestBlogPreview(false);
            }
            if (ed.type === 'events') {
                bindEventPresentationPicker();
                syncEventContextDom();
                requestEventPreview(false);
            }
        }
        function requestGallerySourcePreview() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'gallery') return;
            var c = containerById(ed.containerId);
            if (!c) return;
            var seq = (ed.previewSeq || 0) + 1;
            ed.previewSeq = seq;
            var content = {
                image_ids: ed.draft.ids.slice(),
                title: (c.content && c.content.title) || '',
                subtitle: (c.content && c.content.subtitle) || ''
            };
            postForm(state.data.urls.previewContainer + '?id=' + c.id, [['settings', JSON.stringify(c.settings || {})], ['content', JSON.stringify(content)]]).then(function (payload) {
                if (state.sourceEditor !== ed || ed.previewSeq !== seq) return;
                ed.previewHtml = payload.html || '';
                var box = els.sourceContent.querySelector('[data-vtb-gallery-source-preview]');
                if (box) box.innerHTML = ed.previewHtml;
            }).catch(function () {
                if (state.sourceEditor !== ed || ed.previewSeq !== seq) return;
                var box = els.sourceContent.querySelector('[data-vtb-gallery-source-preview]');
                if (box && !ed.previewHtml) box.innerHTML = '<div class="vtw-preview-empty">Aperçu indisponible.</div>';
            });
        }

        function filterSourcePhotos() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'gallery') return;
            var q = normalizeGeneric(ed.draft.search || '').trim();
            var gallery = ed.draft.gallery || 'all';
            var count = 0;
            els.sourceContent.querySelectorAll('.vtb-src-avail-card').forEach(function (card) {
                var hay = card.getAttribute('data-search') || '';
                var gal = card.getAttribute('data-gallery') || '';
                var ok = (gallery === 'all' || gal === gallery) && (!q || hay.indexOf(q) !== -1);
                card.hidden = !ok;
                if (ok) count += 1;
            });
            var countEl = els.sourceContent.querySelector('[data-vtb-avail-count]');
            if (countEl) countEl.textContent = String(count);
            var empty = els.sourceContent.querySelector('[data-vtb-avail-empty]');
            if (empty) empty.hidden = count > 0;
        }
        function setSourceError(message) {
            var ed = state.sourceEditor;
            if (!ed) return;
            ed.error = message || '';
            renderSourceModal();
        }
        function saveSourceEditor() {
            var ed = state.sourceEditor;
            if (!ed) return;
            var c = containerById(ed.containerId);
            if (!c) { closeSourceEditor(); return; }
            if (ed.type === 'events') {
                if (!ed.dirty) { closeSourceEditor(); return; }
                var saveBtnEvents = els.sourceContent.querySelector('[data-vtb-action="source-save"]');
                if (saveBtnEvents) saveBtnEvents.disabled = true;
                postForm(state.data.urls.save + '?id=' + c.id, eventSavePairs(c, ed)).then(function (payload) {
                    state.data = payload.data;
                    state.lastSaved = nowHM();
                    state.localDirty = false;
                    closeSourceEditor();
                    renderAll();
                    reloadPreview(c.id);
                    showToast('Agenda enregistré — publiez la page pour appliquer les changements.', 'success');
                }).catch(function (error) {
                    if (saveBtnEvents) saveBtnEvents.disabled = false;
                    setSourceError(error.message || 'Enregistrement impossible.');
                });
                return;
            }
            if (ed.type === 'blog') {
                var dirtyIds = Object.keys(ed.dirtyPosts || {});
                if (!dirtyIds.length) { closeSourceEditor(); return; }
                var saveBtnBlog = els.sourceContent.querySelector('[data-vtb-action="source-save"]');
                if (saveBtnBlog) saveBtnBlog.disabled = true;
                var editorRef = ed;
                var savedCount = 0;
                var remaining = dirtyIds.slice();
                var saveNextDraft = function () {
                    if (!remaining.length) {
                        state.localDirty = false;
                        state.lastSaved = nowHM();
                        if (state.sourceEditor === editorRef) closeSourceEditor();
                        renderAll();
                        reloadPreview(c.id);
                        showToast(savedCount + ' article' + (savedCount > 1 ? 's' : '') + ' mis à jour' + (savedCount > 1 ? 's' : '') + ' — appliqué immédiatement sur la Vitrine.', 'success');
                        return;
                    }
                    var pid = remaining.shift();
                    var draft = editorRef.drafts[pid];
                    if (!draft) { saveNextDraft(); return; }
                    postForm(state.data.urls.savePost + '?id=' + c.id, blogMetaPairs(draft, true, pid)).then(function (payload) {
                        state.data = payload.data;
                        state.lastSaved = nowHM();
                        savedCount += 1;
                        delete editorRef.dirtyPosts[pid];
                        editorRef.dirty = blogDirtyCount(editorRef) > 0;
                        var freshContainer = containerById(editorRef.containerId);
                        var updatedArticle = blogArticleFor(freshContainer, pid);
                        if (updatedArticle) {
                            editorRef.drafts[pid] = JSON.parse(JSON.stringify(updatedArticle.meta || draft));
                            ['featured', 'card', 'detail'].forEach(function (pl) {
                                var changedKey = blogPreviewKey(pid, pl);
                                delete editorRef.previewHtml[changedKey];
                                editorRef.previewDirty[changedKey] = true;
                            });
                        }
                        saveNextDraft();
                    }).catch(function (error) {
                        if (state.sourceEditor === editorRef) {
                            editorRef.error = error.message || 'Enregistrement impossible.';
                            renderSourceModal();
                        } else {
                            renderAll();
                            reloadPreview(c.id);
                            showToast(error.message || 'Enregistrement impossible.', 'error');
                        }
                    });
                };
                saveNextDraft();
                return;
            }
            if (ed.type === 'editorial_text') {
                var title = String(ed.draft.title || '').trim();
                if (!title) { setSourceError('Le titre du texte est obligatoire.'); return; }
                var btn = els.sourceContent.querySelector('[data-vtb-action="source-save"]');
                if (btn) btn.disabled = true;
                postForm(state.data.urls.saveText + '?id=' + ed.textId, [['page_id', state.data.page.id], ['title', title], ['subtitle', ed.draft.subtitle || ''], ['body', ed.draft.body || '']]).then(function (payload) {
                    state.data = payload.data;
                    state.lastSaved = nowHM();
                    state.localDirty = false;
                    closeSourceEditor();
                    renderAll();
                    reloadPreview(state.selectedId);
                    showToast('Texte du Cercle enregistré — visible immédiatement sur les pages utilisatrices.', 'success');
                }).catch(function (error) {
                    if (btn) btn.disabled = false;
                    setSourceError(error.message || 'Enregistrement impossible.');
                });
                return;
            }
            if (ed.type === 'text') {
                c.content.eyebrow = String(ed.draft.eyebrow || '').trim();
                c.content.title = String(ed.draft.title || '').trim();
                c.content.body = String(ed.draft.body || '');
                c.content.button_label = String(ed.draft.button_label || '').trim();
                c.content.button_url = String(ed.draft.button_url || '').trim();
            } else if (ed.type === 'gallery') {
                if (!ed.draft.ids.length) { setSourceError('Une section Photos doit conserver au moins une photo.'); return; }
                c.content.image_ids = ed.draft.ids.slice();
            } else if (ed.type === 'events') {
                c.content.event_ids = ed.draft.ids.slice();
            }
            var saveBtn = els.sourceContent.querySelector('[data-vtb-action="source-save"]');
            if (saveBtn) saveBtn.disabled = true;
            state.editVersion += 1;
            saveContainerNow(c, {
                onSuccess: function () {
                    state.editVersion += 0;
                    state.localDirty = false;
                    closeSourceEditor();
                    renderAll();
                    reloadPreview(c.id);
                    showToast('Source enregistrée.', 'success');
                },
                onError: function (error) {
                    if (saveBtn) saveBtn.disabled = false;
                    setSourceError(error.message || 'Enregistrement impossible.');
                },
            });
        }

        /* ---------------------------------------- Confirmations internes */
        function openConfirm(message, onYes) {
            state.confirm = { message: message, onYes: onYes };
            renderConfirm();
        }
        function closeConfirm() {
            state.confirm = null;
            var existing = root.querySelector('#vtb-confirm-modal');
            if (existing && existing.parentNode) existing.parentNode.removeChild(existing);
        }
        function renderConfirm() {
            closeConfirmElementOnly();
            if (!state.confirm) return;
            var wrap = document.createElement('div');
            wrap.className = 'vtb-modal-backdrop';
            wrap.id = 'vtb-confirm-modal';
            wrap.innerHTML = '<div class="vtb-modal vtb-confirm-modal" role="alertdialog" aria-modal="true" aria-labelledby="vtb-confirm-title"><div class="vtb-modal-head"><div><h2 class="vtb-modal-title" id="vtb-confirm-title">Confirmer l’action</h2></div><button type="button" class="vtb-modal-close" data-vtb-action="confirm-no" aria-label="Fermer">×</button></div><div class="vtb-modal-body"><p class="vtb-confirm-message">' + escapeHtml(state.confirm.message) + '</p></div><div class="vtb-modal-foot"><span class="vtb-modal-note"></span><div class="vtb-modal-actions"><button type="button" class="vtb-btn vtb-btn-ghost" data-vtb-action="confirm-no">Annuler</button><button type="button" class="vtb-btn vtb-btn-danger" data-vtb-action="confirm-yes">Confirmer</button></div></div></div>';
            root.appendChild(wrap);
        }
        function closeConfirmElementOnly() {
            var existing = root.querySelector('#vtb-confirm-modal');
            if (existing && existing.parentNode) existing.parentNode.removeChild(existing);
        }

        /* ----------------------------------------- Actions conteneur */
        function applyMutation(payload, selectId, message) {
            state.data = payload.data;
            state.localDirty = false;
            state.lastSaved = nowHM();
            state.ghostTemplate = null;
            if (selectId != null) state.selectedId = selectId;
            if (state.selectedId && !containerById(state.selectedId)) state.selectedId = state.data.containers.length ? state.data.containers[0].id : null;
            renderAll();
            if (state.selectedId) sendSelect(state.selectedId, true);
            reloadPreview(state.selectedId);
            if (message) showToast(message, 'success');
        }
        function prepareBlockAction(blockId) {
            var clean = parseInt(blockId, 10) || blockId;
            var c = containerById(clean);
            if (!c) return null;
            if (String(state.selectedId) !== String(clean)) {
                selectContainer(clean, { scrollPlan: false });
                c = selectedContainer();
            }
            return c;
        }
        function moveSelected(delta, blockId) {
            if (state.reordering) return;
            var c = blockId != null ? prepareBlockAction(blockId) : selectedContainer();
            if (!c) return;
            var idx = selectedIndex();
            var target = idx + delta;
            if (idx < 0 || target < 0 || target >= state.data.containers.length) return;
            state.reordering = true;
            renderPlan();
            var ids = state.data.containers.map(function (item) { return String(item.id); });
            var moved = ids.splice(idx, 1)[0];
            ids.splice(target, 0, moved);
            reorderContainers(ids);
        }
        function duplicateSelected(blockId) {
            if (state.reordering) return;
            var c = blockId != null ? prepareBlockAction(blockId) : selectedContainer();
            if (!c) return;
            waitForPendingSave(function () {
                postForm(state.data.urls.duplicate + '?id=' + c.id, []).then(function (payload) {
                    var newId = payload.container_id;
                    closeGhostPreview();
                    applyMutation(payload, newId, 'Section dupliquée.');
                    els.inspector.scrollTop = 0;
                }).catch(function (error) {
                    showToast(error.message || 'Impossible de dupliquer la section.', 'error');
                });
            });
        }
        function deleteSelected(blockId) {
            if (state.reordering) return;
            var c = blockId != null ? prepareBlockAction(blockId) : selectedContainer();
            if (!c) return;
            var idx = selectedIndex();
            var next = state.data.containers[idx + 1] || state.data.containers[idx - 1] || null;
            openConfirm('Supprimer la section « ' + planTitle(c) + ' » ? Cette action est définitive.', function () {
                closeConfirm();
                waitForPendingSave(function () {
                    postForm(state.data.urls.delete + '?id=' + c.id, []).then(function (payload) {
                        applyMutation(payload, next ? next.id : null, 'Section supprimée.');
                    }).catch(function (error) {
                        showToast(error.message || 'Impossible de supprimer la section.', 'error');
                    });
                });
            });
        }

        /* ------------------------------------------ Sélection image source */
        function togglePhotoInGallerySource(id) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'gallery') return;
            if (ed.draft.ids.indexOf(id) === -1) ed.draft.ids.push(id);
            markSourceDirty();
            renderSourceModal();
        }
        function removePhotoFromGallerySource(id) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'gallery') return;
            if (ed.draft.ids.length <= 1) {
                ed.error = 'Une section Photos doit conserver au moins une photo. Retirez une autre photo ou ajoutez-en une nouvelle avant de retirer celle-ci.';
                renderSourceModal();
                return;
            }
            ed.draft.ids = ed.draft.ids.filter(function (x) { return parseInt(x, 10) !== parseInt(id, 10); });
            ed.error = '';
            markSourceDirty();
            renderSourceModal();
        }
        function movePhotoInGallerySource(id, delta) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'gallery') return;
            var idx = ed.draft.ids.map(String).indexOf(String(id));
            var target = idx + delta;
            if (idx < 0 || target < 0 || target >= ed.draft.ids.length) return;
            var moved = ed.draft.ids.splice(idx, 1)[0];
            ed.draft.ids.splice(target, 0, moved);
            ed.error = '';
            markSourceDirty();
            renderSourceModal();
        }

        /* ------------------------------------------ Événements & textes */
        function persistTemplate(mode) {
            var c = selectedContainer();
            if (!c || c.type !== 'gallery') return;
            if (c.settings.display === mode) return;
            clearGhostPreview(true);
            state.ghostTemplate = null;
            c.settings.display = mode;
            state.editVersion += 1;
            state.localDirty = true;
            updateChrome();
            saveContainerNow(c, {
                onSuccess: function () {
                    state.localDirty = false;
                    renderPlan();
                    renderInspector();
                    updateChrome();
                    reloadPreview(c.id);
                    showToast('Gabarit appliqué : ' + presentationLabel(mode) + '.', 'success');
                },
                onError: function (error) {
                    showToast(error.message || 'Impossible de changer de présentation.', 'error');
                    renderAll();
                    reloadPreview(c.id);
                },
            });
        }

        function closeGhostPreview() { clearGhostPreview(true); state.ghostTemplate = null; }

        /* --------------------------------------------------- Gestion clic */
        function handleAction(action, el) {
            if (state.edition !== 'edit') {
                var editOnly = ['open-add', 'add-type', 'add-toggle-photo', 'create-add', 'move-up', 'move-down', 'duplicate', 'delete', 'open-source', 'open-article', 'open-event', 'open-member'];
                if (editOnly.indexOf(action) !== -1) return;
            }
            switch (action) {
                case 'open-page-settings':
                    els.pageModal.hidden = false;
                    break;
                case 'open-add':
                    openAddModal(el.getAttribute('data-before-id'), el.getAttribute('data-after-id'));
                    break;
                case 'close-add':
                    closeAddModal();
                    break;
                case 'add-type': {
                    if (!state.addModal) return;
                    state.addModal.type = el.getAttribute('data-type') || 'text';
                    state.addModal.error = '';
                    renderAddModal();
                    break;
                }
                case 'add-toggle-photo': {
                    if (!state.addModal) return;
                    var pid = parseInt(el.getAttribute('data-id'), 10);
                    var idx = state.addModal.photoIds.indexOf(pid);
                    if (idx === -1) state.addModal.photoIds.push(pid); else state.addModal.photoIds.splice(idx, 1);
                    renderAddModal();
                    break;
                }
                case 'create-add':
                    createAddSection();
                    break;
                case 'move-up':
                    moveSelected(-1, el.getAttribute('data-vtb-id'));
                    break;
                case 'move-down':
                    moveSelected(1, el.getAttribute('data-vtb-id'));
                    break;
                case 'duplicate':
                    duplicateSelected(el.getAttribute('data-vtb-id'));
                    break;
                case 'delete':
                    deleteSelected(el.getAttribute('data-vtb-id'));
                    break;
                case 'toggle-member-index':
                    toggleMemberIndex(el.getAttribute('data-vtb-container-id'));
                    break;
                case 'open-member':
                    openMemberModal(el.getAttribute('data-vtb-member-url'), el.getAttribute('data-vtb-member-name'));
                    break;
                case 'close-member-modal':
                    closeMemberModal();
                    break;
                case 'retry-member':
                    retryMemberModal();
                    break;
                case 'toggle-journal-index':
                    toggleJournalIndex(el.getAttribute('data-vtb-container-id'));
                    break;
                case 'toggle-agenda-index':
                    toggleAgendaIndex(el.getAttribute('data-vtb-container-id'));
                    break;
                case 'open-event': {
                    var eventContainerId = el.getAttribute('data-vtb-container-id');
                    var eventRootId = el.getAttribute('data-vtb-event-id');
                    if (eventContainerId) selectContainer(eventContainerId, { scroll: true });
                    openSourceEditor(eventRootId);
                    break;
                }
                case 'open-article': {
                    var articleContainerId = el.getAttribute('data-vtb-container-id');
                    var articlePostId = el.getAttribute('data-vtb-post-id');
                    if (articleContainerId) selectContainer(articleContainerId, { scroll: true });
                    var articleLevel = el.getAttribute('data-vtb-level')
                        || (el.getAttribute('data-vtb-placement') === 'featured' ? 'principal' : 'detail');
                    openSourceEditor(articlePostId, articleLevel);
                    break;
                }
                case 'open-source':
                    openSourceEditor();
                    break;
                case 'blog-edit-source':
                    openBlogSourceModal(el.getAttribute('data-vtb-post-id'));
                    break;
                case 'close-blog-source':
                    closeBlogSourceModal();
                    break;
                case 'blog-select-level': {
                    var levelEd = state.sourceEditor;
                    if (!levelEd || levelEd.type !== 'blog') return;
                    var nextPostId = parseInt(el.getAttribute('data-vtb-post-id'), 10) || 0;
                    var nextLevel = el.getAttribute('data-vtb-level') === 'principal' ? 'principal' : 'detail';
                    if (levelEd.selectedPostId === nextPostId && levelEd.level === nextLevel) return;
                    levelEd.selectedPostId = nextPostId;
                    levelEd.level = nextLevel;
                    levelEd.confirm = false;
                    levelEd.error = '';
                    levelEd.ghostMode = null;
                    levelEd.ghostKey = '';
                    levelEd.ghostToken = (levelEd.ghostToken || 0) + 1;
                    renderSourceModal();
                    break;
                }
                case 'event-select': {
                    var eventEd = state.sourceEditor;
                    if (!eventEd || eventEd.type !== 'events') return;
                    eventEd.selectedEventId = parseInt(el.getAttribute('data-vtb-event-id'), 10) || 0;
                    eventEd.confirm = false;
                    eventEd.error = '';
                    eventEd.ghostMode = null;
                    eventEd.ghostKey = '';
                    eventEd.ghostToken = (eventEd.ghostToken || 0) + 1;
                    renderSourceModal();
                    break;
                }
                case 'event-toggle-selection': {
                    var selEd = state.sourceEditor;
                    if (!selEd || selEd.type !== 'events') return;
                    toggleEventSelection(selEd.selectedEventId);
                    break;
                }
                case 'blog-untag': {
                    var untagEd = state.sourceEditor;
                    if (!untagEd || untagEd.type !== 'blog') return;
                    var untagContainer = containerById(untagEd.containerId);
                    var untagArticle = blogArticleFor(untagContainer, untagEd.selectedPostId);
                    if (!untagContainer || !untagArticle) return;
                    openConfirm('Retirer « ' + (untagArticle.title || 'cet article') + ' » de la Vitrine ? Le post reste dans le fil HumHub.', function () {
                        removeBlogArticle(untagContainer.id, untagArticle.id);
                    });
                    break;
                }
                case 'source-close':
                case 'close-source':
                    requestCloseSource();
                    break;
                case 'source-save':
                case 'save-source':
                    saveSourceEditor();
                    break;
                case 'source-stay':
                    if (state.sourceEditor) { state.sourceEditor.confirm = false; renderSourceModal(); }
                    break;
                case 'source-discard':
                    closeSourceEditor();
                    break;
                case 'source-photo-add':
                    togglePhotoInGallerySource(parseInt(el.getAttribute('data-id'), 10));
                    break;
                case 'source-photo-remove':
                    removePhotoFromGallerySource(parseInt(el.getAttribute('data-id'), 10));
                    break;
                case 'source-photo-up':
                    movePhotoInGallerySource(parseInt(el.getAttribute('data-id'), 10), -1);
                    break;
                case 'source-photo-down':
                    movePhotoInGallerySource(parseInt(el.getAttribute('data-id'), 10), 1);
                    break;
                case 'confirm-no':
                    closeConfirm();
                    break;
                case 'confirm-yes':
                    if (state.confirm && typeof state.confirm.onYes === 'function') {
                        var fn = state.confirm.onYes;
                        closeConfirmElementOnly();
                        state.confirm = null;
                        fn();
                    }
                    break;
                default:
                    break;
            }
        }

        /* ------------------------------------------- Écouteurs sur root */
        root.addEventListener('click', function (event) {
            var target = event.target;
            var actionEl = target.closest ? target.closest('[data-vtb-action]') : null;
            if (actionEl && root.contains(actionEl)) {
                if (actionEl.disabled) return;
                handleAction(actionEl.getAttribute('data-vtb-action'), actionEl);
                return;
            }
            var closeModal = target.closest ? target.closest('[data-vtb-close-modal]') : null;
            if (closeModal) {
                var modal = root.querySelector('#' + closeModal.getAttribute('data-vtb-close-modal'));
                if (modal) modal.hidden = true;
                return;
            }
            if (target === els.addModal) { closeAddModal(); return; }
            if (target === els.sourceModal) { requestCloseSource(); return; }
            if (els.blogSourceModal && target === els.blogSourceModal) { closeBlogSourceModal(); return; }
            if (els.memberModal && target === els.memberModal) { closeMemberModal(); return; }
            if (target === els.pageModal) { els.pageModal.hidden = true; return; }

            var modeEl = target.closest ? target.closest('[data-vtb-mode]') : null;
            if (modeEl) { setModeButton(modeEl.getAttribute('data-vtb-mode')); return; }

            var filterEl = target.closest ? target.closest('[data-vtb-filter]') : null;
            if (filterEl) {
                state.familyFilter = filterEl.getAttribute('data-vtb-filter') || 'all';
                state.ghostTemplate = null;
                clearGhostPreview(true);
                renderInspector();
                return;
            }

            var tplEl = target.closest ? target.closest('[data-vtb-template]') : null;
            if (tplEl) { persistTemplate(tplEl.getAttribute('data-vtb-template')); return; }

            var setEl = target.closest ? target.closest('[data-vtb-set]') : null;
            if (setEl) {
                var c = selectedContainer();
                if (!c) return;
                var bind = setEl.getAttribute('data-vtb-set');
                var raw = setEl.getAttribute('data-vtb-value');
                var numericKeys = ['columns', 'text_width', 'viewer_delay', 'limit', 'days', 'show_filter', 'show_cancelled', 'show_link', 'show_captions', 'text_id'];
                var lastKey = bind.split('.').pop();
                var value = raw;
                if (bind.indexOf('presentation_options.') === 0) {
                    if (['viewer_delay', 'show_captions', 'frame_scale'].indexOf(lastKey) !== -1) value = parseInt(raw, 10);
                } else if (numericKeys.indexOf(lastKey) !== -1) value = parseInt(raw, 10);
                setPath(c, bind, value);
                renderInspector();
                markDirtyAndQueue(0, { immediate: bind === 'content.text_id' || bind === 'settings.display', rerenderInspector: bind === 'content.text_id' });
                return;
            }

            var selectEl = target.closest ? target.closest('[data-vtb-select]') : null;
            if (selectEl) {
                selectContainer(selectEl.getAttribute('data-vtb-select'), { scroll: true });
            }
        });

        root.addEventListener('input', function (event) {
            var target = event.target;
            if (!target) return;
            if (target.id === 'vtb-page-title' || target.closest('.vtb-page-modal')) return;
            // Add modal fields
            if (state.addModal && target.closest('#vtb-add-content')) {
                if (target.getAttribute('data-vtb-bind') === 'add.textTitle') state.addModal.textTitle = target.value;
                else if (target.getAttribute('data-vtb-bind') === 'add.textEyebrow') state.addModal.textEyebrow = target.value;
                return;
            }
            // Source modal fields
            if (state.sourceEditor && target.closest('#vtb-source-content')) {
                if (target.hasAttribute('data-vtb-blog-field') || target.hasAttribute('data-vtb-blog-cover')) {
                    handleBlogFieldChange(target);
                    return;
                }
                if (target.hasAttribute('data-vtb-event-field') || target.hasAttribute('data-vtb-event-cover')) {
                    handleEventFieldChange(target);
                    return;
                }
                if (target.hasAttribute('data-vtb-src-field')) {
                    var field = target.getAttribute('data-vtb-src-field');
                    state.sourceEditor.draft[field] = target.value;
                    if (field === 'title') {
                        var titleEl = els.sourceContent.querySelector('#vtb-source-title');
                        if (titleEl) titleEl.textContent = (state.sourceEditor.type === 'editorial_text' ? 'Texte du Cercle — ' : 'Texte — ') + (target.value || 'Sans titre');
                    }
                    markSourceDirty();
                    return;
                }
                if (target.hasAttribute('data-vtb-src-search')) {
                    state.sourceEditor.draft.search = target.value;
                    filterSourcePhotos();
                    return;
                }
                return;
            }
            // Inspector bound fields
            if (target.hasAttribute('data-vtb-bind')) {
                var bind = target.getAttribute('data-vtb-bind');
                if (bind.indexOf('add.') === 0) return;
                var c = selectedContainer();
                if (!c) return;
                var lastKey = bind.split('.').pop();
                var isCheck = target.type === 'checkbox';
                var raw = isCheck ? (target.checked ? 1 : 0) : target.value;
                var numericKeys = ['columns', 'text_width', 'limit', 'days', 'viewer_delay', 'show_filter', 'show_cancelled', 'show_link', 'show_captions', 'story_format', 'text_id'];
                var value = raw;
                if (bind.indexOf('presentation_options.') === 0) {
                    if (['viewer_delay', 'show_captions', 'frame_scale'].indexOf(lastKey) !== -1) value = parseInt(raw, 10) || 0;
                } else if (!isCheck && numericKeys.indexOf(lastKey) !== -1) value = parseInt(raw, 10) || 0;
                setPath(c, bind, value);
                if (target.hasAttribute('data-vtb-output-target')) {
                    var out = els.inspector.querySelector('[data-vtb-output="' + target.getAttribute('data-vtb-output-target') + '"]');
                    if (out) out.textContent = raw + ' %';
                }
                var optimistic = false;
                if (!isCheck && bind.indexOf('content.') === 0) {
                    optimistic = applyPreviewField(c, bind, value);
                }
                var structuralSelect = target.tagName === 'SELECT' || bind === 'content.text_id';
                if (structuralSelect) {
                    markDirtyAndQueue(0, { immediate: true, rerenderInspector: true });
                } else {
                    markDirtyAndQueue(bind === 'content.body' ? 500 : 250, { skipPreviewReload: optimistic });
                }
            }
        });

        root.addEventListener('change', function (event) {
            var target = event.target;
            if (!target) return;
            if (target.id === 'vtb-page-title' || target.closest('.vtb-page-modal')) return;
            if (state.sourceEditor && target.closest('#vtb-source-content')) {
                if (target.hasAttribute('data-vtb-blog-field') || target.hasAttribute('data-vtb-blog-cover')) {
                    handleBlogFieldChange(target);
                    return;
                }
                if (target.hasAttribute('data-vtb-event-field') || target.hasAttribute('data-vtb-event-cover')) {
                    handleEventFieldChange(target);
                    return;
                }
                if (target.hasAttribute('data-vtb-event-include')) {
                    if (state.sourceEditor && state.sourceEditor.type === 'events') {
                        var includeKey = String(state.sourceEditor.selectedEventId);
                        state.sourceEditor.selection[includeKey] = !!target.checked;
                        state.sourceEditor.error = '';
                        eventSyncModalState();
                        renderSourceModal();
                    }
                    return;
                }
                if (target.hasAttribute('data-vtb-src-gallery')) {
                    state.sourceEditor.draft.gallery = target.value || 'all';
                    filterSourcePhotos();
                    return;
                }
                if (target.hasAttribute('data-vtb-src-event')) {
                    var id = parseInt(target.getAttribute('data-vtb-src-event'), 10);
                    var ids = state.sourceEditor.draft.ids.slice();
                    if (target.checked) { if (ids.indexOf(id) === -1) ids.push(id); }
                    else ids = ids.filter(function (x) { return parseInt(x, 10) !== id; });
                    state.sourceEditor.draft.ids = ids;
                    var row = target.closest('.vtb-event-edit-row');
                    if (row) row.classList.toggle('is-selected', target.checked);
                    var evNote = els.sourceContent.querySelector('.vtb-source-foot-note');
                    if (evNote) {
                        evNote.textContent = ids.length + ' événement' + (ids.length > 1 ? 's' : '') + ' sélectionné' + (ids.length > 1 ? 's' : '') + ' · modifications visibles après republication';
                    }
                    markSourceDirty();
                    return;
                }
                return;
            }
            if (target.hasAttribute('data-vtb-bind') && target.getAttribute('data-vtb-bind') === 'content.text_id') {
                return;
            }
            if (target.hasAttribute('data-vtb-bind') && target.getAttribute('data-vtb-bind').indexOf('add.') === 0) {
                if (state.addModal) {
                    var bindAdd = target.getAttribute('data-vtb-bind');
                    if (bindAdd === 'add.textId') state.addModal.textId = parseInt(target.value, 10) || 0;
                }
                return;
            }
            if (target.hasAttribute('data-vtb-output-target') || target.type === 'range') {
                // Commit the range value immediately and recentre
                if (target.hasAttribute('data-vtb-bind')) {
                    var c = selectedContainer();
                    if (c) {
                        var bind = target.getAttribute('data-vtb-bind');
                        setPath(c, bind, parseInt(target.value, 10) || 0);
                        markDirtyAndQueue(0, { immediate: true });
                    }
                }
            }
        });

        root.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') return;
            var input = event.target;
            if (input && input.id === 'vtb-page-title') return;
            if (input && input.tagName === 'INPUT' && !input.closest('#vtb-page-modal')) {
                if (input.hasAttribute('data-vtb-bind') || input.hasAttribute('data-vtb-src-field') || input.hasAttribute('data-vtb-bind')) {
                    // Allow Enter to blur and commit instead of submitting an enclosing form
                    event.preventDefault();
                    input.blur();
                }
            }
        });

        // Page settings modal: ignore its inputs for inspector shortcuts; already covered by closest check.

        // Publish: wait for pending autosave before submitting
        els.publishForm.addEventListener('submit', function (event) {
            if (state.isSaving || state.saveTimer) {
                event.preventDefault();
                var needs = !!state.saveTimer;
                waitForPendingSave(function () {
                    els.publishForm.submit();
                });
            }
        });

        var desktopResizeTimer = null;
        window.addEventListener('resize', function () {
            if (state.format !== 'desktop') return;
            window.clearTimeout(desktopResizeTimer);
            desktopResizeTimer = window.setTimeout(scheduleDesktopPreview, 80);
        });

        // The preview height depends on the stage size, which can change without
        // a window resize (tab revealed, admin layout, panel resized...).
        if (typeof window.ResizeObserver === 'function' && els.stageScroll) {
            if (root._vtbStageResizeObserver) {
                try { root._vtbStageResizeObserver.disconnect(); } catch (e) {}
            }
            var stageResizeObserver = new window.ResizeObserver(scheduleDesktopPreview);
            stageResizeObserver.observe(els.stageScroll);
            root._vtbStageResizeObserver = stageResizeObserver;
        }

        // Drag & drop ghost preview cleanup on window blur
        window.addEventListener('blur', function () { if (state.ghostTemplate) clearGhostTemplate(); });

        /* ------------------------------------------- API globale */
        Bridge.configure({
            state: state,
            els: els,
            root: root,
            isActive: function () { return document.body.contains(root); },
            onFrameReady: onFrameReady,
            onSectionClick: function (id) {
                if (state.edition === 'edit') selectContainer(id, { scroll: false });
            },
            onMemberClose: closeMemberModal,
            onBlogSourceClose: closeBlogSourceModal,
            onBlogSourceSaved: function () {
                var savedPid = state.blogSourcePostId;
                closeBlogSourceModal();
                if (savedPid) refreshAfterBlogSourceChange(savedPid);
            },
            onKeydown: function (event) {
                if (event.key !== 'Escape') return;
                if (state.confirm) { closeConfirm(); return; }
                if (state.sourceEditor) {
                    if (state.sourceEditor.confirm) {
                        state.sourceEditor.confirm = false;
                        renderSourceModal();
                    } else {
                        requestCloseSource();
                    }
                    return;
                }
                if (state.addModal) { closeAddModal(); return; }
                if (els.blogSourceModal && !els.blogSourceModal.hidden) { closeBlogSourceModal(); return; }
                if (els.memberModal && !els.memberModal.hidden) { closeMemberModal(); return; }
                var openModal = root.querySelector('.vtb-modal-backdrop:not([hidden])');
                if (openModal) { openModal.hidden = true; return; }
                if (state.ghostTemplate) clearGhostTemplate();
            }
        });


        /* ------------------------------------------- Démarrage */
        renderPlan();
        renderInspector();
        updateChrome();
        window.requestAnimationFrame(scheduleDesktopPreview);
        window.addEventListener('load', scheduleDesktopPreview, { once: true });
        if (document.fonts && document.fonts.ready && typeof document.fonts.ready.then === 'function') {
            document.fonts.ready.then(scheduleDesktopPreview).catch(function () {});
        }
        function syncInitialFrame() {
            if (state.frameReady) return;
            sendMode();
            if (state.selectedId) sendSelect(state.selectedId, true);
        }
        [100, 350, 800, 1500, 2400].forEach(function (delay) {
            window.setTimeout(syncInitialFrame, delay);
        });
    }

    window.VitrineExternalInitializers = window.VitrineExternalInitializers || [];
    if (window.VitrineExternalInitializers.indexOf(initBuilder) === -1) {
        window.VitrineExternalInitializers.push(initBuilder);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBuilder);
    } else {
        initBuilder();
    }
});
