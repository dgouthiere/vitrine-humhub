/* ==========================================================================
   Constructeur de pages Vitrine — espace de travail unifié
   - Plan + aperçu (iframe publique) + inspecteur
   - Enregistrement automatique des conteneurs par AJAX
   - Volet « Modifier la source » (texte, texte du Cercle, photos, événements)
   - Compatible Pjax / bfcache, aucun confirm/alert/prompt natif
   ========================================================================== */
(function (window, document) {
    'use strict';

    var ICONS = {
        up: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>',
        down: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12l7 7 7-7"/></svg>',
        copy: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>',
        trash: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>',
        edit: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h4L18.5 9.5l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>',
        eye: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.6"/></svg>',
        lock: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>',
        dot: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="5"/></svg>',
        plus: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>',
        chevron: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>',
        external: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>',
    };

    var Pres = window.VitrinePresentations || null;
    var WIRES = Pres ? Pres.WIRES : {};

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function nowHM() {
        try {
            return new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
        } catch (e) {
            return '';
        }
    }

    function parseJson(value, fallback) {
        try {
            var parsed = JSON.parse(value);
            return parsed == null ? fallback : parsed;
        } catch (e) {
            return fallback;
        }
    }

    function crumbsHtml(items) {
        if (!items || !items.length) return '';
        var html = '<nav class="vtw-crumbs" aria-label="Fil d’Ariane"><ol>';
        items.forEach(function (item) {
            var cls = 'vtw-crumb' + (item.current ? ' is-current' : '');
            var idAttr = item.id ? ' id="' + escapeHtml(item.id) + '"' : '';
            var inner;
            if (item.current) {
                inner = '<span class="' + cls + '"' + idAttr + ' aria-current="page">' + escapeHtml(item.label) + '</span>';
            } else if (item.action) {
                inner = '<button type="button" class="' + cls + '" data-vtb-action="' + escapeHtml(item.action) + '">' + escapeHtml(item.label) + '</button>';
            } else if (item.url) {
                inner = '<a class="' + cls + '" href="' + escapeHtml(item.url) + '">' + escapeHtml(item.label) + '</a>';
            } else {
                inner = '<span class="' + cls + '">' + escapeHtml(item.label) + '</span>';
            }
            html += '<li>' + inner + '</li>';
        });
        return html + '</ol></nav>';
    }

    function recommendedModes(count) {
        var set = [];
        if (count <= 2) set = ['polaroid', 'book', 'text_image'];
        else if (count <= 5) set = ['masonry', 'editorial', 'polaroid'];
        else set = ['editorial', 'masonry', 'text_image'];
        return set;
    }

    function appendPairs(params, prefix, value) {
        if (value === null || typeof value === 'undefined') {
            params.append(prefix, '');
            return;
        }
        if (Array.isArray(value)) {
            value.forEach(function (item) { params.append(prefix + '[]', String(item)); });
            return;
        }
        if (typeof value === 'object') {
            Object.keys(value).forEach(function (key) { appendPairs(params, prefix + '[' + key + ']', value[key]); });
            return;
        }
        params.append(prefix, String(value));
    }

    function normalizeGeneric(value) {
        var text = String(value == null ? '' : value).toLowerCase();
        return text
            .replace(/[\u00c0-\u00c5]/g, 'a').replace(/[\u00c8-\u00cb]/g, 'e').replace(/[\u00cc-\u00cf]/g, 'i')
            .replace(/[\u00d2-\u00d6]/g, 'o').replace(/[\u00d9-\u00dc]/g, 'u').replace(/\u00e7/g, 'c').replace(/\u0153/g, 'oe')
            .replace(/[\u00e0-\u00e5]/g, 'a').replace(/[\u00e8-\u00eb]/g, 'e').replace(/[\u00ec-\u00ef]/g, 'i')
            .replace(/[\u00f2-\u00f6]/g, 'o').replace(/[\u00f9-\u00fc]/g, 'u');
    }

    function initBuilder() {
        var root = document.querySelector('[data-vtb-app]');
        if (!root || root.getAttribute('data-vtb-init') === '1') {
            return;
        }
        var bootstrapEl = root.querySelector('#vtb-bootstrap');
        var boot = bootstrapEl ? parseJson(bootstrapEl.textContent, null) : null;
        if (!boot) {
            return;
        }
        root.setAttribute('data-vtb-init', '1');

        var state = {
            data: boot,
            selectedId: boot.containers.length ? boot.containers[0].id : null,
            ghostTemplate: null,
            familyFilter: 'all',
            edition: 'edit',
            format: 'desktop',
            reordering: false,
            memberModalName: '',
            localDirty: false,
            isSaving: false,
            saveQueued: null,
            saveTimer: null,
            editVersion: 0,
            lastSaved: '',
            ghostAbort: null,
            addModal: null,
            sourceEditor: null,
            confirm: null,
            frameReady: false,
            userModeSwitch: false,
            memberIndexCollapsed: {},
            journalIndexCollapsed: {},
            agendaIndexCollapsed: {},
            memberModalOpen: false,
            memberModalUrl: '',
            memberModalTimer: null,
            blogSourcePostId: 0,
        };

        var els = {
            planSheet: root.querySelector('#vtb-plan-sheet'),
            planScroll: root.querySelector('#vtb-plan-scroll'),
            inspector: root.querySelector('#vtb-inspector'),
            iframe: root.querySelector('#vtb-preview-frame'),
            previewWrap: root.querySelector('#vtb-preview-wrap'),
            stageScroll: root.querySelector('.vtb-stage-scroll'),
            desktopScale: root.querySelector('#vtb-desktop-scale'),
            shell: root.querySelector('#vtb-preview-shell'),
            loader: root.querySelector('#vtb-preview-loader'),
            statusPill: root.querySelector('#vtb-status-pill'),
            statusLabel: root.querySelector('#vtb-status-label'),
            pageTitle: root.querySelector('#vtb-page-title'),
            publishForm: root.querySelector('#vtb-publish-form'),
            publishBtn: root.querySelector('#vtb-publish-btn'),
            saveState: root.querySelector('#vtb-save-state'),
            addModal: root.querySelector('#vtb-add-modal'),
            addContent: root.querySelector('#vtb-add-content'),
            sourceModal: root.querySelector('#vtb-source-modal'),
            sourceContent: root.querySelector('#vtb-source-content'),
            pageModal: root.querySelector('#vtb-page-modal'),
            memberModal: root.querySelector('#vtb-member-modal'),
            memberSub: root.querySelector('#vtb-member-modal-sub'),
            memberCrumbs: root.querySelector('#vtb-member-crumbs'),
            memberLoading: root.querySelector('#vtb-member-loading'),
            memberError: root.querySelector('#vtb-member-error'),
            memberFrame: root.querySelector('#vtb-member-frame'),
            blogSourceModal: root.querySelector('#vtb-blog-source-modal'),
            blogSourceFrame: root.querySelector('#vtb-blog-source-frame'),
            blogSourceSub: root.querySelector('#vtb-blog-source-sub'),
            toasts: root.querySelector('#vtb-toasts'),
        };

        function containerById(id) {
            var clean = parseInt(id, 10) || 0;
            for (var i = 0; i < state.data.containers.length; i += 1) {
                if (parseInt(state.data.containers[i].id, 10) === clean) return state.data.containers[i];
            }
            return null;
        }
        function selectedContainer() { return state.selectedId ? containerById(state.selectedId) : null; }
        function selectedIndex() {
            for (var i = 0; i < state.data.containers.length; i += 1) {
                if (String(state.data.containers[i].id) === String(state.selectedId)) return i;
            }
            return -1;
        }
        function getPath(obj, path) {
            return String(path).split('.').reduce(function (acc, key) { return acc == null ? undefined : acc[key]; }, obj);
        }
        function setPath(obj, path, value) {
            var keys = String(path).split('.');
            var cur = obj;
            keys.forEach(function (key, index) {
                if (index === keys.length - 1) { cur[key] = value; return; }
                if (cur[key] == null || typeof cur[key] !== 'object') cur[key] = {};
                cur = cur[key];
            });
        }
        function slug(s) { return normalizeGeneric(s).replace(/[^a-z0-9]+/g, '-'); }

        /* -------------------------------------------------------------- POST */
        function postForm(url, pairs, extra) {
            var params = new URLSearchParams();
            (pairs || []).forEach(function (pair) { appendPairs(params, pair[0], pair[1]); });
            params.append(state.data.csrf.name, state.data.csrf.token);
            var options = {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                },
                body: params.toString(),
            };
            if (extra && extra.signal) options.signal = extra.signal;
            return fetch(url, options).then(function (response) {
                return response.text().then(function (text) {
                    var payload = null;
                    try { payload = JSON.parse(text); } catch (e) { payload = null; }
                    if (!payload) {
                        throw new Error('Réponse inattendue du serveur (' + response.status + ').');
                    }
                    if (!response.ok || !payload.success) {
                        var error = new Error(payload.message || 'Le serveur a refusé la modification.');
                        error.payload = payload;
                        throw error;
                    }
                    return payload;
                });
            });
        }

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
            window.addEventListener('message', function (event) {
                if (event.origin !== window.location.origin) return;
                if (!els.memberFrame || event.source !== els.memberFrame.contentWindow) return;
                if (event.data && event.data.type === 'vt-member-embed:close') {
                    closeMemberModal();
                }
            });
        }
        window.addEventListener('message', function (event) {
            if (event.origin !== window.location.origin) return;
            if (!els.blogSourceFrame || !els.blogSourceModal || els.blogSourceModal.hidden) return;
            if (event.source !== els.blogSourceFrame.contentWindow) return;
            var data = event.data || {};
            if (data.type === 'vt-article-source:close') {
                closeBlogSourceModal();
            } else if (data.type === 'vt-article-source:saved') {
                var savedPid = state.blogSourcePostId;
                closeBlogSourceModal();
                if (savedPid) refreshAfterBlogSourceChange(savedPid);
            }
        });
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
        function frameOrigin() {
            try { return new URL(els.iframe.src, window.location.href).origin; } catch (e) { return window.location.origin; }
        }
        function sendToFrame(message) {
            try {
                if (els.iframe.contentWindow) els.iframe.contentWindow.postMessage(message, frameOrigin());
            } catch (e) {}
        }
        function sendSelect(id, scroll) {
            if (!id) return;
            sendToFrame({ type: 'vt-builder:select', id: String(id), scroll: scroll !== false && state.edition === 'edit' });
        }
        function sendMode() { sendToFrame({ type: 'vt-builder:mode', edition: state.edition, format: state.format }); }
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
            var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
            state.ghostAbort = controller;
            postForm(state.data.urls.previewContainer + '?id=' + c.id, [['settings', JSON.stringify(settings)]], controller ? { signal: controller.signal } : null)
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
        function presentationById(id) {
            var list = state.data.presentations || [];
            for (var i = 0; i < list.length; i += 1) if (list[i].id === id) return list[i];
            return null;
        }
        function presentationLabel(id) {
            var tpl = presentationById(id);
            return tpl ? tpl.label : id;
        }
        function segHtml(label, bind, options, current, hint) {
            var buttons = options.map(function (opt) {
                var active = String(opt[0]) === String(current);
                return '<button type="button" class="vtb-seg-btn' + (active ? ' is-active' : '') + '" data-vtb-set="' + escapeHtml(bind) + '" data-vtb-value="' + escapeHtml(opt[0]) + '" aria-pressed="' + (active ? 'true' : 'false') + '">' + escapeHtml(opt[1]) + '</button>';
            }).join('');
            return '<div class="vtb-ctrl"><div class="vtb-ctrl-label"><span>' + escapeHtml(label) + '</span></div><div class="vtb-seg" role="group" aria-label="' + escapeHtml(label) + '">' + buttons + '</div>' + (hint ? '<div class="vtb-ctrl-hint">' + escapeHtml(hint) + '</div>' : '') + '</div>';
        }
        function fieldHtml(label, bind, value, options) {
            options = options || {};
            var attrs = 'data-vtb-bind="' + escapeHtml(bind) + '"';
            if (options.type) attrs += ' type="' + escapeHtml(options.type) + '"';
            if (options.structural) attrs += ' data-vtb-structural="1"';
            if (options.min != null) attrs += ' min="' + escapeHtml(options.min) + '"';
            if (options.max != null) attrs += ' max="' + escapeHtml(options.max) + '"';
            if (options.placeholder) attrs += ' placeholder="' + escapeHtml(options.placeholder) + '"';
            var control = options.textarea
                ? '<textarea class="vtb-textarea" rows="' + (options.rows || 6) + '" ' + attrs + '>' + escapeHtml(value == null ? '' : value) + '</textarea>'
                : (options.select
                    ? '<select class="vtb-select" ' + attrs + '>' + options.select.map(function (opt) {
                        return '<option value="' + escapeHtml(opt[0]) + '"' + (String(opt[0]) === String(value) ? ' selected' : '') + '>' + escapeHtml(opt[1]) + '</option>';
                    }).join('') + '</select>'
                    : '<input class="vtb-text-input" ' + attrs + ' value="' + escapeHtml(value == null ? '' : value) + '" autocomplete="off">');
            return '<div class="vtb-field"><label>' + escapeHtml(label) + '</label>' + control + '</div>';
        }
        function checkHtml(label, bind, checked) {
            return '<label class="vtb-check"><input type="checkbox" data-vtb-bind="' + escapeHtml(bind) + '"' + (checked ? ' checked' : '') + '><span>' + escapeHtml(label) + '</span></label>';
        }
        function tagHtml(c) {
            if (!c.tag) return '';
            return '<span class="vtb-tag ' + (c.tag_tone === 'direct' ? 'direct' : 'frozen') + '">' + escapeHtml(c.tag) + '</span>';
        }
        function cardHtml(title, bodyHtml, tag) {
            var head = '<div class="vtb-card-head"><span class="vtb-card-title">' + title + '</span>';
            if (tag) head += '<span class="vtb-push">' + tag + '</span>';
            head += '</div>';
            return '<div class="vtb-card">' + head + bodyHtml + '</div>';
        }
        function sourceRowHtml(name, meta, buttonLabel, action) {
            return '<div class="vtb-source-box vtb-source-row"><div class="vtb-source-info"><div class="vtb-source-name">' + escapeHtml(name) + '</div><div class="vtb-source-meta">' + escapeHtml(meta) + '</div></div><button type="button" class="vtb-source-link" data-vtb-action="' + escapeHtml(action || 'open-source') + '">' + ICONS.edit + ' ' + escapeHtml(buttonLabel) + '</button></div>';
        }
        function subtitleInfo(c) {
            var mode = c.type === 'gallery' ? String((c.settings && c.settings.display) || 'masonry') : '';
            if (mode === 'editorial') {
                return { label: 'Texte d’interlude', hint: 'Inséré entre les photos (interlude éditorial).', placeholder: 'Texte inséré entre les photos' };
            }
            if (mode === 'text_image') {
                return { label: 'Texte latéral', hint: 'Affiché dans la colonne texte du gabarit Texte + images.', placeholder: 'Texte de la colonne latérale' };
            }
            return { label: 'Sous-titre', hint: 'Affiché sous le titre de la section.', placeholder: 'Sous-titre (optionnel)' };
        }
        function subtitleFieldHtml(c) {
            var ct = c.content || {};
            var info = subtitleInfo(c);
            return '<div class="vtb-field"><label>' + escapeHtml(info.label) + '</label><input class="vtb-text-input" data-vtb-bind="content.subtitle" value="' + escapeHtml(ct.subtitle || '') + '" placeholder="' + escapeHtml(info.placeholder) + '" autocomplete="off"><div class="vtb-ctrl-hint">' + escapeHtml(info.hint) + '</div></div>';
        }
        function widthFieldHtml(c, defaultWidth) {
            var s = c.settings || {};
            return segHtml('Largeur du bloc', 'settings.width', [['narrow', 'Étroit'], ['normal', 'Normal'], ['wide', 'Large']], s.width || defaultWidth || 'normal', 'Le bloc reste centré dans la largeur de la page.');
        }
        function contentCardHtml(c) {
            var ct = c.content || {};
            if (c.type === 'text') {
                var body = '';
                body += fieldHtml('Sur-titre', 'content.eyebrow', ct.eyebrow || '', { placeholder: 'ex. NOTRE HISTOIRE' });
                body += fieldHtml('Titre', 'content.title', ct.title || '', { placeholder: 'Titre de la section' });
                body += fieldHtml('Texte', 'content.body', ct.body || '', { textarea: true, rows: 6, placeholder: 'Une ligne vide crée un nouveau paragraphe.' });
                body += fieldHtml('Bouton — libellé (optionnel)', 'content.button_label', ct.button_label || '', { placeholder: 'ex. Découvrir le Cercle' });
                body += fieldHtml('Bouton — lien (optionnel)', 'content.button_url', ct.button_url || '', { placeholder: '/vitrine/page?slug=...' });
                return cardHtml('Contenu', body);
            }
            if (c.type === 'gallery') {
                var count = (ct.image_ids || []).length;
                var gBody = '';
                gBody += fieldHtml('Titre de la section', 'content.title', ct.title || '', { placeholder: 'Titre affiché au-dessus du bloc' });
                gBody += subtitleFieldHtml(c);
                gBody += sourceRowHtml('Photos de la section', count + ' photo' + (count > 1 ? 's' : '') + ' sélectionnée' + (count > 1 ? 's' : ''), 'Gérer les photos');
                return cardHtml('Contenu', gBody, tagHtml(c));
            }
            if (c.type === 'events') {
                var evEntries = (c.extras && Array.isArray(c.extras.events)) ? c.extras.events : [];
                var selectedCount = 0;
                evEntries.forEach(function (entry) { if (entry.selected) selectedCount += 1; });
                var eBody = '';
                eBody += fieldHtml('Titre de la section', 'content.title', ct.title || '', { placeholder: 'Titre affiché au-dessus du bloc' });
                eBody += subtitleFieldHtml(c);
                eBody += sourceRowHtml('Événements de l’Agenda', evEntries.length + ' événement' + (evEntries.length > 1 ? 's' : '') + ' · ' + selectedCount + ' sélectionné' + (selectedCount > 1 ? 's' : ''), 'Gérer les événements');
                return cardHtml('Contenu', eBody, tagHtml(c));
            }
            if (c.type === 'blog') {
                var arts = (c.extras && c.extras.articles) ? c.extras.articles : [];
                var bBody = '';
                bBody += fieldHtml('Titre de la section', 'content.title', ct.title || '', { placeholder: 'Titre affiché au-dessus du bloc' });
                bBody += subtitleFieldHtml(c);
                bBody += sourceRowHtml('Articles du Journal', arts.length + ' article' + (arts.length !== 1 ? 's' : ''), 'Gérer les articles');
                return cardHtml('Contenu', bBody, tagHtml(c));
            }
            if (c.type === 'members') {
                var mBody = '';
                mBody += fieldHtml('Titre de la section', 'content.title', ct.title || '', { placeholder: 'Titre affiché au-dessus du bloc' });
                mBody += subtitleFieldHtml(c);
                return cardHtml('Contenu', mBody, tagHtml(c));
            }
            if (c.type === 'editorial_text') {
                var t = c.extras ? c.extras.text : null;
                var options = (state.data.texts || []).map(function (item) { return [item.id, item.title]; });
                var tBody = '';
                tBody += '<div class="vtb-ctrl">' + fieldHtml('Texte du Cercle', 'content.text_id', ct.text_id || '', { select: options.length ? options : [['', 'Aucun texte disponible']], structural: true }) + '</div>';
                if (t) tBody += sourceRowHtml('Texte du Cercle', t.title || 'Texte sélectionné', 'Modifier la source');
                tBody += fieldHtml('Titre affiché sur cette page (optionnel)', 'content.title', ct.title || '', { placeholder: 'Titre du texte de la bibliothèque' });
                tBody += fieldHtml('Sur-titre affiché sur cette page (optionnel)', 'content.eyebrow', ct.eyebrow || '', { placeholder: 'Sur-titre du texte de la bibliothèque' });
                return cardHtml('Contenu', tBody, tagHtml(c));
            }
            return '';
        }
        function layoutCardHtml(c) {
            var s = c.settings || {};
            if (c.type === 'gallery') {
                var count = (c.content.image_ids || []).length;
                var pickerHtml = window.VitrinePresentations ? window.VitrinePresentations.render({
                    items: state.data.presentations || [],
                    current: s.display || '',
                    families: state.data.presentationFamilies || window.VitrinePresentations.FAMILIES,
                    familyFilter: state.familyFilter,
                    recommended: recommendedModes(count),
                    optionAttr: 'data-vtb-template',
                    filterAttr: 'data-vtb-filter'
                }) : '';
                return cardHtml('Mise en page', pickerHtml);
            }
            var content = '';
            if (c.type === 'text') {
                content += widthFieldHtml(c, 'normal');
                content += segHtml('Alignement', 'settings.align', [['left', 'À gauche'], ['center', 'Centré']], s.align || 'left');
                return cardHtml('Mise en page', content);
            }
            if (c.type === 'events') {
                content += widthFieldHtml(c, 'normal');
                content += '<div class="vtb-field-row">' + fieldHtml('Limite d’événements', 'content.limit', c.content.limit, { type: 'number', min: 1, max: 12 }) + fieldHtml('Fenêtre (jours)', 'content.days', c.content.days, { type: 'number', min: 1, max: 730 }) + '</div>';
                content += '<div class="vtb-ctrl">' + checkHtml('Afficher les événements annulés', 'content.show_cancelled', Number(c.content.show_cancelled) === 1) + '</div>';
                content += '<div class="vtb-ctrl">' + checkHtml('Afficher le lien vers l’événement', 'content.show_link', Number(c.content.show_link) === 1) + '</div>';
                return cardHtml('Mise en page &amp; affichage', content);
            }
            if (c.type === 'blog') {
                content += widthFieldHtml(c, 'wide');
                content += fieldHtml('Nombre d’articles affichés', 'content.limit', c.content.limit, { type: 'number', min: 1, max: 24 });
                content += '<div class="vtb-ctrl">' + checkHtml('Afficher le filtre par catégorie', 'content.show_filter', Number(c.content.show_filter) === 1) + '</div>';
                return cardHtml('Mise en page', content);
            }
            if (c.type === 'members') {
                content += widthFieldHtml(c, 'wide');
                return cardHtml('Mise en page', content);
            }
            if (c.type === 'editorial_text') {
                content += widthFieldHtml(c, 'normal');
                content += segHtml('Alignement', 'settings.align', [['left', 'À gauche'], ['center', 'Centré']], s.align || 'left');
                return cardHtml('Mise en page', content);
            }
            return '';
        }
        function settingsCardHtml(c) {
            if (c.type !== 'gallery') return '';
            var s = c.settings || {};
            var mode = s.display || 'masonry';
            var options = s.presentation_options || {};
            var controls = '';
            controls += widthFieldHtml(c, 'wide');
            if (['masonry', 'grid', 'vellum_grid'].indexOf(mode) !== -1) {
                controls += segHtml('Colonnes', 'settings.columns', [[2, '2'], [3, '3'], [4, '4']], s.columns || 3, mode === 'masonry' ? 'Nombre de colonnes de la mosaïque.' : 'Nombre de colonnes de la grille.');
            }
            if (mode === 'text_image' || mode === 'text_image_frame') {
                controls += segHtml('Position du texte', 'settings.text_side', [['left', 'À gauche'], ['right', 'À droite']], s.text_side || 'left');
                var tw = parseInt(s.text_width, 10) || 40;
                controls += '<div class="vtb-ctrl"><div class="vtb-ctrl-label"><span>Largeur de la colonne texte</span><output data-vtb-output="settings.text_width">' + tw + ' %</output></div><div class="vtb-range-row"><span>20 %</span><input type="range" data-vtb-bind="settings.text_width" data-vtb-output-target="settings.text_width" min="20" max="80" step="5" value="' + tw + '" aria-label="Largeur de la colonne texte"><span>80 %</span></div></div>';
            }
            if (mode === 'text_image_frame') {
                controls += segHtml('Format du cadre', 'settings.presentation_options.frame_ratio', [['auto', 'Auto'], ['landscape', 'Paysage'], ['square', 'Carré'], ['portrait', 'Portrait']], options.frame_ratio || 'landscape', 'Paysage 4:3, Carré 1:1, Portrait 3:4 · Auto : le cadre épouse le format de l’image.');
                var fs = parseInt(options.frame_scale, 10);
                if (!isFinite(fs) || fs < 30 || fs > 100) fs = 100;
                controls += '<div class="vtb-ctrl"><div class="vtb-ctrl-label"><span>Taille de l’image dans le cadre</span><output data-vtb-output="settings.presentation_options.frame_scale">' + fs + ' %</output></div><div class="vtb-range-row"><span>30 %</span><input type="range" data-vtb-bind="settings.presentation_options.frame_scale" data-vtb-output-target="settings.presentation_options.frame_scale" min="30" max="100" step="5" value="' + fs + '" aria-label="Taille de l’image dans le cadre"><span>100 %</span></div></div>';
            }
            if (mode === 'story') {
                controls += segHtml('Format', 'settings.presentation_options.story_format', [['wide', 'Pleine largeur'], ['fullheight', 'Pleine hauteur']], options.story_format || 'wide');
            }
            if (mode === 'viewer') {
                controls += segHtml('Défilement auto', 'settings.presentation_options.viewer_delay', [[0, 'Désactivé'], [3, '3 s'], [5, '5 s'], [8, '8 s']], options.viewer_delay != null ? options.viewer_delay : 0);
            }
            controls += '<div class="vtb-ctrl">' + checkHtml('Afficher les légendes', 'settings.presentation_options.show_captions', String(options.show_captions == null ? 1 : options.show_captions) === '1') + '</div>';
            return cardHtml('Réglages', controls);
        }

        function renderInspector() {
            var c = selectedContainer();
            if (!c) {
                els.inspector.innerHTML = '<div class="vtb-insp-empty"><strong>Aucune section sélectionnée.</strong><br>Ajoutez une section depuis le plan de page pour commencer à composer cette page.</div>';
                return;
            }
            if (state.edition === 'preview') {
                els.inspector.innerHTML = '<div class="vtb-insp-readonly"><strong>Aperçu</strong><br>Repassez en <b>Édition</b> pour modifier cette section.</div>';
                return;
            }
            var top = els.inspector.scrollTop;
            var html = contentCardHtml(c) + layoutCardHtml(c) + settingsCardHtml(c);
            els.inspector.innerHTML = html;
            els.inspector.scrollTop = top;
            bindTemplateHover();
        }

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
                state.saveQueued = { rerenderInspector: !!(state.saveQueued && state.saveQueued.rerenderInspector) || !!opts.rerenderInspector };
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
                state.saveQueued = { rerenderInspector: !!(state.saveQueued && state.saveQueued.rerenderInspector) || !!opts.rerenderInspector };
                return;
            }
            var c = selectedContainer();
            if (!c) { state.localDirty = false; updateChrome(); return; }
            var version = state.editVersion;
            state.isSaving = true;
            updateChrome();
            saveContainerNow(c, {
                onSuccess: function () {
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
                    reloadPreview(c.id);
                    if (state.saveQueued) {
                        var queued = state.saveQueued;
                        state.saveQueued = null;
                        flushSave({ rerenderInspector: queued.rerenderInspector });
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
        function galleryImagesMap(c) {
            var map = {};
            ((c.extras && c.extras.images) || []).forEach(function (e) { map[String(e.id)] = e; });
            return map;
        }
        function blogArticlesFor(c) {
            return (c && c.extras && Array.isArray(c.extras.articles)) ? c.extras.articles : [];
        }
        function blogArticleFor(c, postId) {
            var wanted = parseInt(postId, 10) || 0;
            var list = blogArticlesFor(c);
            for (var i = 0; i < list.length; i += 1) {
                if ((parseInt(list[i].id, 10) || 0) === wanted) return list[i];
            }
            return null;
        }
        function blogDraftFor(ed, postId) {
            return ed && ed.drafts ? ed.drafts[String(postId)] : null;
        }
        function blogIsFeaturedArticle(c, postId) {
            var list = blogArticlesFor(c);
            return !!(list.length && String(list[0].id) === String(postId));
        }
        function blogCurrentLevel(ed, c, postId) {
            if (ed && (ed.level === 'principal' || ed.level === 'detail')) {
                return ed.level;
            }
            return blogIsFeaturedArticle(c, postId) ? 'principal' : 'detail';
        }
        function blogPreviewPlacement(c, postId, level) {
            if (level === 'detail') {
                return 'detail';
            }
            return blogIsFeaturedArticle(c, postId) ? 'featured' : 'card';
        }
        function blogPreviewKey(postId, placement) {
            var previewPlacement = (placement === 'featured' || placement === 'card') ? placement : 'detail';
            return String(postId) + '|' + previewPlacement;
        }
        function blogFeaturedOptions(meta) {
            var opts = (meta && meta.featured_presentation_options) || {};
            return {
                story_format: opts.story_format || 'wide',
                show_captions: opts.show_captions == null ? 1 : parseInt(opts.show_captions, 10),
                viewer_delay: parseInt(opts.viewer_delay, 10) || 0,
                frame_ratio: opts.frame_ratio || 'landscape',
                frame_scale: parseInt(opts.frame_scale, 10) || 100,
            };
        }
        function blogDirtyCount(ed) {
            return ed && ed.dirtyPosts ? Object.keys(ed.dirtyPosts).length : 0;
        }
        function blogOptionHtml(value, label, current) {
            return '<option value="' + escapeHtml(String(value)) + '"' + (String(value) === String(current) ? ' selected' : '') + '>' + escapeHtml(String(label)) + '</option>';
        }
        function frameScaleOptionsHtml(current) {
            var scale = parseInt(current, 10);
            if (!isFinite(scale) || scale < 30 || scale > 100) scale = 100;
            return [100, 85, 70, 55, 40, 30].map(function (v) {
                return blogOptionHtml(String(v), v + ' %', String(scale));
            }).join('');
        }
        function presentationItemsFor(c, extrasKey) {
            var options = (c.extras && c.extras[extrasKey]) || {};
            var families = {};
            (state.data.presentations || []).forEach(function (t) { families[t.id] = t.family; });
            return Object.keys(options).map(function (id) {
                var opt = options[id] || {};
                return {
                    id: id,
                    label: opt.label || id,
                    description: opt.description || '',
                    family: id === 'classic' ? 'editorial' : (families[id] || (Pres ? Pres.familyFor(id) : 'editorial')),
                    wire: id === 'classic'
                        ? (extrasKey === 'postPresentationOptions'
                            ? 'blog_classic'
                            : (extrasKey === 'postFeaturedPresentationOptions'
                                ? 'featured_classic'
                                : (extrasKey === 'postCardPresentationOptions'
                                    ? 'card_classic'
                                    : (extrasKey === 'eventPresentationOptions' ? 'event_classic' : null))))
                        : null,
                };
            });
        }
        function presentationPickerHtml(c, extrasKey, current) {
            if (!Pres) return '';
            return Pres.render({
                items: presentationItemsFor(c, extrasKey),
                current: current,
                families: state.data.presentationFamilies || Pres.FAMILIES,
                optionAttr: 'data-vt-pick-option',
                filterAttr: 'data-vt-pick-family',
            });
        }
        function pickerLabelFor(c, extrasKey, id) {
            var options = (c.extras && c.extras[extrasKey]) || {};
            return (options[id] && options[id].label) || id;
        }
        function blogMetaPairs(meta, includePostId, postId) {
            meta = meta || {};
            var opts = meta.presentation_options || {};
            var pairs = [];
            if (includePostId) pairs.push(['post_id', parseInt(postId, 10) || 0]);
            pairs.push(['presentation', meta.presentation || 'classic']);
            pairs.push(['text_side', meta.text_side || 'left']);
            pairs.push(['text_width', parseInt(meta.text_width, 10) || 40]);
            pairs.push(['presentation_options[story_format]', opts.story_format || 'wide']);
            pairs.push(['presentation_options[show_captions]', opts.show_captions == null ? 1 : (parseInt(opts.show_captions, 10) || 0)]);
            pairs.push(['presentation_options[viewer_delay]', parseInt(opts.viewer_delay, 10) || 0]);
            pairs.push(['presentation_options[frame_ratio]', opts.frame_ratio || 'landscape']);
            pairs.push(['presentation_options[frame_scale]', parseInt(opts.frame_scale, 10) || 100]);
            var fopts = blogFeaturedOptions(meta);
            pairs.push(['featured_presentation', meta.featured_presentation || 'classic']);
            pairs.push(['featured_text_side', meta.featured_text_side || 'left']);
            pairs.push(['featured_text_width', parseInt(meta.featured_text_width, 10) || 40]);
            pairs.push(['featured_presentation_options[story_format]', fopts.story_format]);
            pairs.push(['featured_presentation_options[show_captions]', fopts.show_captions]);
            pairs.push(['featured_presentation_options[viewer_delay]', fopts.viewer_delay]);
            pairs.push(['featured_presentation_options[frame_ratio]', fopts.frame_ratio]);
            pairs.push(['featured_presentation_options[frame_scale]', fopts.frame_scale]);
            pairs.push(['cover_file_id', parseInt(meta.cover_file_id, 10) || 0]);
            pairs.push(['show_other_images', Number(meta.show_other_images) === 1 ? 1 : 0]);
            pairs.push(['category', meta.category || '']);
            pairs.push(['featured_image_width', parseInt(meta.featured_image_width, 10) || 30]);
            pairs.push(['slug', meta.slug || '']);
            return pairs;
        }
        function blogFooterNote(ed) {
            var count = blogDirtyCount(ed);
            if (ed.confirm) return 'Abandonner les modifications non enregistrées ?';
            if (count > 0) {
                return count + ' article' + (count > 1 ? 's' : '') + ' modifié' + (count > 1 ? 's' : '') + ' · réglages appliqués immédiatement sur la Vitrine';
            }
            return 'Réglages appliqués immédiatement sur la Vitrine · texte et photos dans le fil HumHub';
        }
        function blogSyncModalState() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'blog') return;
            var count = blogDirtyCount(ed);
            ed.dirty = count > 0;
            var modal = els.sourceContent.querySelector('.vtb-source-modal');
            if (modal) modal.classList.toggle('has-dirty', ed.dirty);
            var note = els.sourceContent.querySelector('.vtb-source-foot-note');
            if (note) note.textContent = blogFooterNote(ed);
            els.sourceContent.querySelectorAll('[data-vtb-blog-item]').forEach(function (btn) {
                var pid = btn.getAttribute('data-vtb-blog-item');
                var dirty = !!ed.dirtyPosts[pid];
                btn.classList.toggle('is-dirty', dirty);
                var dot = btn.querySelector('.vtb-blog-item-dot');
                if (dot) dot.hidden = !dirty;
            });
        }
        function syncBlogContextDom() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'blog') return;
            var c = containerById(ed.containerId);
            var meta = blogDraftFor(ed, ed.selectedPostId);
            if (!c || !meta) return;
            var level = blogCurrentLevel(ed, c, ed.selectedPostId);
            var isPrincipal = level === 'principal';
            var pres = isPrincipal
                ? String(meta.featured_presentation || 'classic')
                : String(meta.presentation || 'classic');
            els.sourceContent.querySelectorAll('[data-vtb-blog-when]').forEach(function (el) {
                var when = el.getAttribute('data-vtb-blog-when');
                el.hidden = !(when === pres || (when === 'text_image' && pres === 'text_image_frame'));
            });
            var desc = els.sourceContent.querySelector('[data-vtb-blog-desc]');
            if (desc) {
                var principalKey = blogIsFeaturedArticle(c, ed.selectedPostId)
                    ? 'postFeaturedPresentationOptions'
                    : 'postCardPresentationOptions';
                var presOptions = (c.extras && (isPrincipal
                    ? c.extras[principalKey]
                    : c.extras.postPresentationOptions)) || {};
                desc.textContent = (presOptions[pres] && presOptions[pres].description) || '';
            }
            var out = els.sourceContent.querySelector('[data-vtb-blog-width-out]');
            if (out) {
                out.textContent = (parseInt(isPrincipal ? meta.featured_text_width : meta.text_width, 10) || 40) + ' %';
            }
            var article = blogArticleFor(c, ed.selectedPostId);
            var imageCount = article && article.images ? article.images.length : 0;
            var coverId = parseInt(meta.cover_file_id, 10) || 0;
            var canOther = coverId > 0 && imageCount > 1;
            var other = els.sourceContent.querySelector('[data-vtb-blog-other]');
            if (other) {
                other.disabled = !canOther;
                other.checked = canOther && Number(meta.show_other_images) === 1;
            }
            var hint = els.sourceContent.querySelector('[data-vtb-blog-other-hint]');
            if (hint) {
                hint.textContent = imageCount > 1
                    ? (canOther ? 'Les autres photos seront affichées avec l’illustration dans l’article.' : 'Choisissez une illustration pour afficher les autres photos.')
                    : 'Aucune autre photo jointe à ce post.';
            }
        }
        function selectBlogPresentation(mode) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'blog') return;
            var c = containerById(ed.containerId);
            var postId = String(ed.selectedPostId);
            var meta = blogDraftFor(ed, postId);
            if (!meta || !c) return;
            var level = blogCurrentLevel(ed, c, postId);
            if (level === 'principal') {
                meta.featured_presentation = mode;
            } else {
                meta.presentation = mode;
            }
            ed.error = '';
            ed.dirtyPosts[postId] = true;
            ed.previewDirty[blogPreviewKey(postId, blogPreviewPlacement(c, postId, level))] = true;
            var picker = els.sourceContent.querySelector('[data-vt-picker-root]');
            if (Pres) Pres.setSelected(picker, mode);
            blogSyncModalState();
            syncBlogContextDom();
            scheduleBlogPreview();
        }
        function requestBlogGhostPreview(mode) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'blog') return;
            var c = containerById(ed.containerId);
            var postId = String(ed.selectedPostId);
            var meta = blogDraftFor(ed, postId);
            var box = els.sourceContent.querySelector('[data-vtb-blog-preview]');
            if (!c || !meta || !box) return;
            var level = blogCurrentLevel(ed, c, postId);
            var placement = blogPreviewPlacement(c, postId, level);
            var extrasKey = level === 'principal'
                ? (blogIsFeaturedArticle(c, postId) ? 'postFeaturedPresentationOptions' : 'postCardPresentationOptions')
                : 'postPresentationOptions';
            var picker = els.sourceContent.querySelector('[data-vt-picker-root]');
            if (Pres) Pres.setGhost(picker, mode);
            var ghostMeta = JSON.parse(JSON.stringify(meta));
            if (level === 'principal') {
                ghostMeta.featured_presentation = mode;
            } else {
                ghostMeta.presentation = mode;
            }
            var pairs = blogMetaPairs(ghostMeta, false).concat([['placement', placement]]);
            var key = postId + '|' + placement + '|' + mode + '|' + JSON.stringify(pairs);
            ed.ghostMode = mode;
            ed.ghostKey = key;
            ed.ghostToken = (ed.ghostToken || 0) + 1;
            var token = ed.ghostToken;
            box.classList.add('is-ghost-preview');
            box.setAttribute('data-vt-ghost-label', 'Fantôme · ' + pickerLabelFor(c, extrasKey, mode));
            if (ed.ghostCache && ed.ghostCache[key] != null) {
                box.innerHTML = ed.ghostCache[key];
                return;
            }
            postForm(state.data.urls.postPreview + '?id=' + encodeURIComponent(postId), pairs).then(function (payload) {
                if (!ed.ghostCache) ed.ghostCache = {};
                ed.ghostCache[key] = payload.html || '';
                if (state.sourceEditor !== ed || ed.type !== 'blog' || ed.ghostToken !== token || ed.ghostKey !== key || String(ed.selectedPostId) !== postId) return;
                var target = els.sourceContent.querySelector('[data-vtb-blog-preview]');
                if (target) target.innerHTML = payload.html || '';
            }).catch(function () {});
        }
        function clearBlogGhostPreview() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'blog' || !ed.ghostMode) return;
            ed.ghostMode = null;
            ed.ghostKey = '';
            ed.ghostToken = (ed.ghostToken || 0) + 1;
            var picker = els.sourceContent.querySelector('[data-vt-picker-root]');
            if (Pres) Pres.setGhost(picker, '');
            var box = els.sourceContent.querySelector('[data-vtb-blog-preview]');
            if (!box) return;
            box.classList.remove('is-ghost-preview');
            box.removeAttribute('data-vt-ghost-label');
            var c = containerById(ed.containerId);
            var postId = String(ed.selectedPostId);
            var previewKey = blogPreviewKey(postId, blogPreviewPlacement(c, postId, blogCurrentLevel(ed, c, postId)));
            if (ed.previewHtml[previewKey] != null) {
                box.innerHTML = ed.previewHtml[previewKey];
            } else {
                box.innerHTML = '<p class="vtb-blog-preview-loading">Mise à jour de l’aperçu…</p>';
                requestBlogPreview(true);
            }
        }
        function bindBlogPresentationPicker() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'blog' || !Pres) return;
            var root = els.sourceContent.querySelector('[data-vt-picker-root]');
            if (!root) return;
            Pres.bind(root, {
                onSelect: selectBlogPresentation,
                onGhost: requestBlogGhostPreview,
                onGhostEnd: clearBlogGhostPreview
            });
        }
        function requestBlogPreview(force) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'blog' || !ed.selectedPostId) return;
            if (ed.ghostMode) return;
            var postId = String(ed.selectedPostId);
            var meta = blogDraftFor(ed, postId);
            if (!meta) return;
            var box = els.sourceContent.querySelector('[data-vtb-blog-preview]');
            if (!box) return;
            var requestContainer = containerById(ed.containerId);
            if (!requestContainer) return;
            var level = blogCurrentLevel(ed, requestContainer, postId);
            var placement = blogPreviewPlacement(requestContainer, postId, level);
            var previewKey = blogPreviewKey(postId, placement);
            if (!force && ed.previewHtml[previewKey] && !ed.previewDirty[previewKey]) {
                box.innerHTML = ed.previewHtml[previewKey];
                return;
            }
            if (box.getAttribute('data-vtb-preview-key') !== previewKey || !box.innerHTML || force) {
                box.innerHTML = '<p class="vtb-blog-preview-loading">Mise à jour de l’aperçu…</p>';
            }
            ed.previewToken = (ed.previewToken || 0) + 1;
            var token = ed.previewToken;
            var requestEditor = ed;
            postForm(state.data.urls.postPreview + '?id=' + encodeURIComponent(postId), blogMetaPairs(meta, false).concat([['placement', placement]])).then(function (payload) {
                if (state.sourceEditor !== requestEditor) return;
                requestEditor.previewHtml[previewKey] = payload.html || '';
                requestEditor.previewDirty[previewKey] = false;
                if (String(requestEditor.selectedPostId) !== postId || token !== requestEditor.previewToken || requestEditor.ghostMode) return;
                var target = els.sourceContent.querySelector('[data-vtb-blog-preview]');
                if (target) {
                    target.setAttribute('data-vtb-preview-key', previewKey);
                    target.innerHTML = payload.html || '';
                }
            }).catch(function (error) {
                if (state.sourceEditor !== requestEditor || String(requestEditor.selectedPostId) !== postId || requestEditor.ghostMode) return;
                var target = els.sourceContent.querySelector('[data-vtb-blog-preview]');
                if (target) {
                    target.innerHTML = '<div class="vtb-pick-warning">' + escapeHtml(error.message || 'Aperçu indisponible.') + '</div>';
                }
            });
        }
        function scheduleBlogPreview() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'blog') return;
            if (ed.previewTimer) window.clearTimeout(ed.previewTimer);
            ed.previewTimer = window.setTimeout(function () {
                var current = state.sourceEditor;
                if (!current || current !== ed || current.type !== 'blog') return;
                current.previewTimer = null;
                requestBlogPreview(true);
            }, 380);
        }
        function handleBlogFieldChange(target) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'blog') return false;
            var field = target.getAttribute('data-vtb-blog-field');
            if (!field && !target.hasAttribute('data-vtb-blog-cover')) return false;
            var postId = String(ed.selectedPostId);
            var meta = blogDraftFor(ed, postId);
            if (!meta) return true;
            if (field) {
                var value;
                if (target.type === 'checkbox') {
                    value = target.checked ? 1 : 0;
                } else if (['text_width', 'featured_text_width', 'featured_image_width', 'presentation_options.viewer_delay', 'presentation_options.frame_scale', 'featured_presentation_options.viewer_delay', 'featured_presentation_options.frame_scale'].indexOf(field) !== -1) {
                    value = parseInt(target.value, 10) || 0;
                } else {
                    value = target.value;
                }
                setPath(meta, field, value);
                if (field === 'cover_file_id' && (parseInt(value, 10) || 0) <= 0) {
                    meta.show_other_images = 0;
                }
            } else {
                meta.cover_file_id = parseInt(target.value, 10) || 0;
                if (meta.cover_file_id <= 0) meta.show_other_images = 0;
            }
            ed.error = '';
            ed.dirtyPosts[postId] = true;
            var fieldContainer = containerById(ed.containerId);
            var fieldLevel = blogCurrentLevel(ed, fieldContainer, postId);
            ed.previewDirty[blogPreviewKey(postId, blogPreviewPlacement(fieldContainer, postId, fieldLevel))] = true;
            blogSyncModalState();
            syncBlogContextDom();
            scheduleBlogPreview();
            return true;
        }
        function blogEditorBodyHtml(ed, c) {
            var articles = blogArticlesFor(c);
            var postId = parseInt(ed.selectedPostId, 10) || 0;
            var currentId = String(postId);
            var currentLevel = blogCurrentLevel(ed, c, postId);
            var listHtml = articles.map(function (article, index) {
                var aid = String(article.id);
                var featured = index === 0;
                var activeArticle = parseInt(article.id, 10) === postId;
                var dirty = !!ed.dirtyPosts[aid];
                var metaBits = [];
                if (article.date) metaBits.push(article.date);
                if (article.category_label) metaBits.push(article.category_label);
                if (article.eligible === false) metaBits.push('Non public');
                var levels = '<div class="vtb-blog-item-levels" role="group" aria-label="Niveau de ' + escapeHtml(String(article.title || 'Article sans titre')) + '">'
                    + '<button type="button" class="vtb-blog-level' + (activeArticle && currentLevel === 'principal' ? ' is-active' : '') + '" data-vtb-action="blog-select-level" data-vtb-post-id="' + escapeHtml(aid) + '" data-vtb-level="principal" aria-pressed="' + (activeArticle && currentLevel === 'principal' ? 'true' : 'false') + '">Principal</button>'
                    + '<button type="button" class="vtb-blog-level' + (activeArticle && currentLevel === 'detail' ? ' is-active' : '') + '" data-vtb-action="blog-select-level" data-vtb-post-id="' + escapeHtml(aid) + '" data-vtb-level="detail" aria-pressed="' + (activeArticle && currentLevel === 'detail' ? 'true' : 'false') + '">Détail</button>'
                    + '</div>';
                return '<div class="vtb-blog-item' + (activeArticle ? ' is-active' : '') + (dirty ? ' is-dirty' : '') + '" data-vtb-blog-item="' + escapeHtml(aid) + '">'
                    + (featured ? '<span class="vtb-blog-item-une">★ La Une</span>' : '')
                    + '<div class="vtb-blog-item-head">'
                    + '<span class="vtb-blog-item-title">' + escapeHtml(String(article.title || 'Article sans titre')) + '</span>'
                    + '<span class="vtb-blog-item-meta">' + escapeHtml(metaBits.join(' · ')) + '</span>'
                    + '<span class="vtb-blog-item-dot"' + (dirty ? '' : ' hidden') + ' title="Modifications non enregistrées"></span>'
                    + '</div>'
                    + levels
                    + '</div>';
            }).join('');
            if (!listHtml) {
                listHtml = '<div class="vtb-blog-empty">Aucun article tagué « Article Vitrine » dans le fil HumHub pour le moment.</div>';
            }
            var article = blogArticleFor(c, postId);
            var meta = blogDraftFor(ed, postId);
            var detail = '';
            if (article && meta) {
                var level = currentLevel;
                var isPrincipal = level === 'principal';
                var isFeatured = blogIsFeaturedArticle(c, postId);
                var presOptions = (c.extras && c.extras.postPresentationOptions) || {};
                var featuredPresOptions = (c.extras && c.extras.postFeaturedPresentationOptions) || {};
                var cardPresOptions = (c.extras && c.extras.postCardPresentationOptions) || {};
                var principalExtrasKey = isFeatured ? 'postFeaturedPresentationOptions' : 'postCardPresentationOptions';
                var principalPresOptions = isFeatured ? featuredPresOptions : cardPresOptions;
                var categories = (c.extras && c.extras.postCategories) || {};
                var featuredWidths = (c.extras && c.extras.featuredImageWidths) || {};
                var sideOptions = (c.extras && c.extras.textSideOptions) || { left: 'À gauche', right: 'À droite' };
                var pres = String(meta.presentation || 'classic');
                var fpres = String(meta.featured_presentation || 'classic');
                var opts = meta.presentation_options || {};
                var po = {
                    story_format: opts.story_format || 'wide',
                    show_captions: opts.show_captions == null ? 1 : parseInt(opts.show_captions, 10),
                    viewer_delay: parseInt(opts.viewer_delay, 10) || 0,
                    frame_ratio: opts.frame_ratio || 'landscape',
                    frame_scale: parseInt(opts.frame_scale, 10) || 100,
                };
                var fpo = blogFeaturedOptions(meta);
                var textWidth = parseInt(meta.text_width, 10) || 40;
                var featuredTextWidth = parseInt(meta.featured_text_width, 10) || 40;
                var featuredWidth = parseInt(meta.featured_image_width, 10) || 30;
                var coverId = parseInt(meta.cover_file_id, 10) || 0;
                var images = Array.isArray(article.images) ? article.images : [];
                var blogPicker = presentationPickerHtml(c, isPrincipal ? principalExtrasKey : 'postPresentationOptions', isPrincipal ? fpres : pres);
                var sideSelect = Object.keys(sideOptions).map(function (key) {
                    return blogOptionHtml(key, sideOptions[key], isPrincipal ? (meta.featured_text_side || 'left') : (meta.text_side || 'left'));
                }).join('');
                var categorySelect = blogOptionHtml('', 'Sans catégorie', meta.category || '') + Object.keys(categories).map(function (key) {
                    return blogOptionHtml(key, categories[key], meta.category || '');
                }).join('');
                var featuredSelect = Object.keys(featuredWidths).map(function (key) {
                    return blogOptionHtml(key, featuredWidths[key], featuredWidth);
                }).join('');
                var coverTiles = '<label class="vtb-blog-cover vtb-blog-cover--none"><input type="radio" name="vtb-blog-cover-radio" value="" data-vtb-blog-cover' + (coverId <= 0 ? ' checked' : '') + '><span class="vtb-blog-cover-none">Aucune</span></label>';
                coverTiles += images.map(function (image) {
                    var isChecked = parseInt(image.id, 10) === coverId;
                    return '<label class="vtb-blog-cover' + (isChecked ? ' is-checked' : '') + '"><input type="radio" name="vtb-blog-cover-radio" value="' + escapeHtml(String(image.id)) + '" data-vtb-blog-cover' + (isChecked ? ' checked' : '') + '><img src="' + escapeHtml(String(image.thumb || '')) + '" alt=""><span class="vtb-blog-cover-title">' + escapeHtml(String(image.title || 'Photo')) + '</span></label>';
                }).join('');
                var previewPlacement = blogPreviewPlacement(c, postId, level);
                var previewKey = blogPreviewKey(currentId, previewPlacement);
                var previewHtml = ed.previewHtml[previewKey] || '<p class="vtb-blog-preview-loading">Chargement de l’aperçu…</p>';
                detail += '<div class="vtb-blog-detail-head">';
                detail += '<div class="vtb-blog-detail-title-wrap"><h3 class="vtb-blog-detail-title">' + escapeHtml(article.title || 'Article sans titre') + '</h3>';
                detail += '<div class="vtb-blog-detail-meta">' + escapeHtml([article.date || '', article.category_label || ''].filter(Boolean).join(' · ')) + '</div></div>';
                detail += '<div class="vtb-blog-detail-actions">';
                if (article.public_url) {
                    detail += '<a class="vtb-blog-link" href="' + escapeHtml(String(article.public_url)) + '" target="_blank" rel="noopener">Voir la page article ' + ICONS.external + '</a>';
                }
                detail += '<a class="vtb-blog-link" href="' + escapeHtml(String(article.feed_url || '#')) + '" target="_blank" rel="noopener">Voir dans le fil ' + ICONS.external + '</a>';
                detail += '<button type="button" class="vtb-blog-remove" data-vtb-action="blog-untag">Retirer de la Vitrine</button></div></div>';
                if (article.eligible === false) {
                    detail += '<div class="vtb-pick-warning">Cet article n’est pas public (brouillon ou visibilité restreinte) : il est masqué sur la Vitrine.</div>';
                }
                detail += '<div class="vtb-source-error" data-vtb-source-error role="alert"' + (ed.error ? '' : ' hidden') + '>' + escapeHtml(ed.error || '') + '</div>';

                var settings = '<div class="vtb-blog-settings">';
                settings += '<div class="vtb-blog-section"><div class="vtb-blog-section-title">Source de l’article</div>';
                settings += '<p class="vtb-ctrl-hint">Texte, photos jointes et catégorie sont édités dans HumHub ; le gabarit principal (page Journal) et celui du détail se règlent ici.</p>';
                settings += '<div class="vtb-blog-source-actions"><button type="button" class="vtb-btn vtb-btn-primary" data-vtb-action="blog-edit-source" data-vtb-post-id="' + escapeHtml(currentId) + '">' + ICONS.edit + ' Modifier le contenu de l’article</button></div></div>';

                if (isPrincipal) {
                    settings += '<div class="vtb-blog-section"><div class="vtb-blog-section-title">Gabarit principal</div>';
                    settings += '<div class="vtb-field vtb-blog-picker-field"><label>' + (isFeatured ? 'Encart « La Une » du Journal' : 'Carte dans la grille du Journal') + '</label>' + blogPicker + '<div class="vtb-ctrl-hint" data-vtb-blog-desc>' + escapeHtml((principalPresOptions[fpres] && principalPresOptions[fpres].description) || '') + '</div></div>';
                    settings += '<div class="vtb-blog-row" data-vtb-blog-when="text_image"' + ((fpres === 'text_image' || fpres === 'text_image_frame') ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-featured-text-side">Position du texte</label><select class="vtb-select" id="vtb-blog-featured-text-side" data-vtb-blog-field="featured_text_side">' + sideSelect + '</select></div>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-featured-text-width">Largeur de la colonne texte <output data-vtb-blog-width-out>' + featuredTextWidth + ' %</output></label><input type="range" id="vtb-blog-featured-text-width" class="vtb-blog-range" min="20" max="80" step="5" value="' + featuredTextWidth + '" data-vtb-blog-field="featured_text_width"></div>';
                    settings += '</div>';
                    settings += '<div class="vtb-blog-row" data-vtb-blog-when="text_image_frame"' + (fpres === 'text_image_frame' ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-featured-frame-ratio">Format du cadre</label><select class="vtb-select" id="vtb-blog-featured-frame-ratio" data-vtb-blog-field="featured_presentation_options.frame_ratio">' + blogOptionHtml('auto', 'Auto (format de l’image)', fpo.frame_ratio) + blogOptionHtml('landscape', 'Paysage 4:3', fpo.frame_ratio) + blogOptionHtml('square', 'Carré 1:1', fpo.frame_ratio) + blogOptionHtml('portrait', 'Portrait 3:4', fpo.frame_ratio) + '</select></div>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-featured-frame-scale">Taille de l’image dans le cadre</label><select class="vtb-select" id="vtb-blog-featured-frame-scale" data-vtb-blog-field="featured_presentation_options.frame_scale">' + frameScaleOptionsHtml(fpo.frame_scale) + '</select></div>';
                    settings += '</div>';
                    settings += '<div class="vtb-blog-row" data-vtb-blog-when="story"' + (fpres === 'story' ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-featured-story-format">Cadrage du récit</label><select class="vtb-select" id="vtb-blog-featured-story-format" data-vtb-blog-field="featured_presentation_options.story_format">' + blogOptionHtml('wide', 'Pleine largeur', fpo.story_format) + blogOptionHtml('fullheight', 'Pleine hauteur', fpo.story_format) + '</select></div>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-featured-show-captions">Légendes sous les photos</label><select class="vtb-select" id="vtb-blog-featured-show-captions" data-vtb-blog-field="featured_presentation_options.show_captions">' + blogOptionHtml('1', 'Affichées (titre + auteur)', fpo.show_captions) + blogOptionHtml('0', 'Masquées', fpo.show_captions) + '</select></div>';
                    settings += '</div>';
                    settings += '<div class="vtb-blog-row" data-vtb-blog-when="viewer"' + (fpres === 'viewer' ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-featured-viewer-delay">Défilement automatique</label><select class="vtb-select" id="vtb-blog-featured-viewer-delay" data-vtb-blog-field="featured_presentation_options.viewer_delay">' + blogOptionHtml('0', 'Désactivé', fpo.viewer_delay) + blogOptionHtml('3', '3 s', fpo.viewer_delay) + blogOptionHtml('5', '5 s', fpo.viewer_delay) + blogOptionHtml('8', '8 s', fpo.viewer_delay) + '</select></div>';
                    settings += '</div></div>';
                } else {
                    settings += '<div class="vtb-blog-section"><div class="vtb-blog-section-title">Gabarit du détail</div>';
                    settings += '<div class="vtb-field vtb-blog-picker-field"><label>Mise en page de l’article</label>' + blogPicker + '<div class="vtb-ctrl-hint" data-vtb-blog-desc>' + escapeHtml((presOptions[pres] && presOptions[pres].description) || '') + '</div></div>';
                    settings += '<div class="vtb-blog-row" data-vtb-blog-when="text_image"' + ((pres === 'text_image' || pres === 'text_image_frame') ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-text-side">Position du texte</label><select class="vtb-select" id="vtb-blog-text-side" data-vtb-blog-field="text_side">' + sideSelect + '</select></div>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-text-width">Largeur de la colonne texte <output data-vtb-blog-width-out>' + textWidth + ' %</output></label><input type="range" id="vtb-blog-text-width" class="vtb-blog-range" min="20" max="80" step="5" value="' + textWidth + '" data-vtb-blog-field="text_width"></div>';
                    settings += '</div>';
                    settings += '<div class="vtb-blog-row" data-vtb-blog-when="text_image_frame"' + (pres === 'text_image_frame' ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-frame-ratio">Format du cadre</label><select class="vtb-select" id="vtb-blog-frame-ratio" data-vtb-blog-field="presentation_options.frame_ratio">' + blogOptionHtml('auto', 'Auto (format de l’image)', po.frame_ratio) + blogOptionHtml('landscape', 'Paysage 4:3', po.frame_ratio) + blogOptionHtml('square', 'Carré 1:1', po.frame_ratio) + blogOptionHtml('portrait', 'Portrait 3:4', po.frame_ratio) + '</select></div>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-frame-scale">Taille de l’image dans le cadre</label><select class="vtb-select" id="vtb-blog-frame-scale" data-vtb-blog-field="presentation_options.frame_scale">' + frameScaleOptionsHtml(po.frame_scale) + '</select></div>';
                    settings += '</div>';
                    settings += '<div class="vtb-blog-row" data-vtb-blog-when="story"' + (pres === 'story' ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-story-format">Cadrage du récit</label><select class="vtb-select" id="vtb-blog-story-format" data-vtb-blog-field="presentation_options.story_format">' + blogOptionHtml('wide', 'Pleine largeur', po.story_format) + blogOptionHtml('fullheight', 'Pleine hauteur', po.story_format) + '</select></div>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-show-captions">Légendes sous les photos</label><select class="vtb-select" id="vtb-blog-show-captions" data-vtb-blog-field="presentation_options.show_captions">' + blogOptionHtml('1', 'Affichées (titre + auteur)', po.show_captions) + blogOptionHtml('0', 'Masquées', po.show_captions) + '</select></div>';
                    settings += '</div>';
                    settings += '<div class="vtb-blog-row" data-vtb-blog-when="viewer"' + (pres === 'viewer' ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-blog-viewer-delay">Défilement automatique</label><select class="vtb-select" id="vtb-blog-viewer-delay" data-vtb-blog-field="presentation_options.viewer_delay">' + blogOptionHtml('0', 'Désactivé', po.viewer_delay) + blogOptionHtml('3', '3 s', po.viewer_delay) + blogOptionHtml('5', '5 s', po.viewer_delay) + blogOptionHtml('8', '8 s', po.viewer_delay) + '</select></div>';
                    settings += '</div></div>';
                }

                settings += '<div class="vtb-blog-section"><div class="vtb-blog-section-title">Illustration</div>';
                if (images.length) {
                    settings += '<div class="vtb-blog-covers" role="radiogroup" aria-label="Illustration de l’article">' + coverTiles + '</div>';
                } else {
                    settings += '<div class="vtb-ctrl-hint">Aucune photo jointe à ce post.</div>';
                }
                settings += '<label class="vtb-check vtb-blog-other"><input type="checkbox" data-vtb-blog-field="show_other_images" data-vtb-blog-other' + (Number(meta.show_other_images) === 1 && coverId > 0 && images.length > 1 ? ' checked' : '') + '><span>Afficher les autres photos jointes</span></label>';
                settings += '<div class="vtb-ctrl-hint" data-vtb-blog-other-hint></div>';
                settings += '</div>';

                settings += '<div class="vtb-blog-section"><div class="vtb-blog-section-title">Classement et lien</div>';
                settings += '<div class="vtb-blog-row">';
                settings += '<div class="vtb-field"><label for="vtb-blog-category">Catégorie</label><select class="vtb-select" id="vtb-blog-category" data-vtb-blog-field="category">' + categorySelect + '</select></div>';
                settings += '<div class="vtb-field"><label for="vtb-blog-featured-width">Largeur de la couverture « À la une »</label><select class="vtb-select" id="vtb-blog-featured-width" data-vtb-blog-field="featured_image_width">' + featuredSelect + '</select></div>';
                settings += '</div>';
                settings += '<div class="vtb-field" style="margin-top:9px"><label for="vtb-blog-slug">Identifiant dans l’URL (slug)</label><input class="vtb-text-input" id="vtb-blog-slug" type="text" data-vtb-blog-field="slug" value="' + escapeHtml(String(meta.slug || '')) + '" placeholder="ex. exposition-annuelle-2026" autocomplete="off"><div class="vtb-ctrl-hint">Laissez vide pour générer automatiquement un identifiant à partir du titre.</div></div>';
                settings += '</div>';

                settings += '</div>';
                var previewLabel = isPrincipal
                    ? (isFeatured ? 'Aperçu principal — encart Une' : 'Aperçu principal — carte du Journal')
                    : 'Aperçu de la page de l’article';
                var previewBlock = '<div class="vtw-preview-label"><span>' + previewLabel + '</span></div>';
                previewBlock += '<div class="vtw-preview-canvas"><div class="vtb-blog-preview" data-vtb-blog-preview data-vtb-preview-post="' + escapeHtml(currentId) + '" data-vtb-preview-key="' + escapeHtml(previewKey) + '">' + previewHtml + '</div></div>';
            } else {
                detail = '<div class="vtb-blog-empty vtb-blog-empty--detail">Aucun article à régler. Les articles du Journal sont les posts du fil HumHub tagués « Article Vitrine ».</div>';
            }
            var hasItem = !!(article && meta);
            var headHtml = hasItem ? detail : '';
            var emptyHtml = hasItem ? '' : '<div class="vtw-preview-empty">Aucun article à régler. Les articles du Journal sont les posts du fil HumHub tagués « Article Vitrine ».</div>';
            return '<div class="vtb-source-body vtb-blog-source-body"><div class="vtw">'
                + '<aside class="vtw-list" aria-label="Articles du Journal"><div class="vtw-list-head"><h3 class="vtw-list-title">Articles <span class="vtb-src-count">' + articles.length + '</span></h3><div class="vtw-list-sub">Posts tagués « Article Vitrine »</div></div><div class="vtw-list-scroll" data-vtb-scroll="blog-articles">' + listHtml + '</div></aside>'
                + '<section class="vtw-preview" aria-label="Aperçu de l’article">' + headHtml + previewBlock + emptyHtml + '</section>'
                + '<aside class="vtw-settings" aria-label="Réglages de l’article">' + (hasItem && settings ? settings : '') + '</aside>'
                + '</div></div>';
        }
        function removeBlogArticle(containerId, postId) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'blog') return;
            postForm(state.data.urls.removePost + '?id=' + containerId, [['post_id', postId]]).then(function (payload) {
                state.data = payload.data;
                state.lastSaved = nowHM();
                var c = containerById(containerId);
                if (state.sourceEditor !== ed) {
                    renderPlan();
                    reloadPreview(containerId);
                    return;
                }
                delete ed.drafts[String(postId)];
                delete ed.dirtyPosts[String(postId)];
                Object.keys(ed.previewHtml || {}).forEach(function (k) {
                    if (k.indexOf(String(postId) + '|') === 0) delete ed.previewHtml[k];
                });
                Object.keys(ed.previewDirty || {}).forEach(function (k) {
                    if (k.indexOf(String(postId) + '|') === 0) delete ed.previewDirty[k];
                });
                ed.dirty = blogDirtyCount(ed) > 0;
                if (!blogArticleFor(c, ed.selectedPostId)) {
                    var rest = blogArticlesFor(c);
                    ed.selectedPostId = rest.length ? parseInt(rest[0].id, 10) : 0;
                }
                ed.confirm = false;
                ed.error = '';
                renderPlan();
                reloadPreview(containerId);
                renderSourceModal();
                showToast('Article retiré de la Vitrine.', 'success');
            }).catch(function (error) {
                ed.error = error.message || 'Retrait impossible.';
                renderSourceModal();
            });
        }
        function eventEntriesFor(c) {
            return (c && c.extras && Array.isArray(c.extras.events)) ? c.extras.events : [];
        }
        function eventEntryFor(c, eventId) {
            var wanted = parseInt(eventId, 10) || 0;
            var list = eventEntriesFor(c);
            for (var i = 0; i < list.length; i += 1) {
                if ((parseInt(list[i].id, 10) || 0) === wanted) return list[i];
            }
            return null;
        }
        function eventDraftFor(ed, eventId) {
            return ed && ed.drafts ? ed.drafts[String(eventId)] : null;
        }
        function eventCanSelect(entry) {
            return !!entry && !entry.missing && entry.tagged !== false;
        }
        function eventDirtyCount(ed) {
            return ed && ed.dirtyEvents ? Object.keys(ed.dirtyEvents).length : 0;
        }
        function eventSelectionChanged(ed) {
            if (!ed || !ed.entryIds) return false;
            for (var i = 0; i < ed.entryIds.length; i += 1) {
                var id = ed.entryIds[i];
                if (!!ed.selection[id] !== !!ed.initialSelection[id]) return true;
            }
            return false;
        }
        function eventItemDirty(ed, id) {
            var key = String(id);
            return !!(ed.dirtyEvents && ed.dirtyEvents[key]) || (!!ed.selection[key] !== !!ed.initialSelection[key]);
        }
        function eventFooterNote(ed) {
            if (ed.confirm) return 'Abandonner les modifications non enregistrées ?';
            if (eventDirtyCount(ed) > 0 || eventSelectionChanged(ed)) {
                return 'Modifications à enregistrer · Republier la page pour les appliquer.';
            }
            return 'Événements et mise en page gérés dans le brouillon ; publication de la page requise.';
        }
        function eventSyncModalState() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'events') return;
            ed.dirty = eventDirtyCount(ed) > 0 || eventSelectionChanged(ed);
            var modal = els.sourceContent.querySelector('.vtb-source-modal');
            if (modal) modal.classList.toggle('has-dirty', ed.dirty);
            var note = els.sourceContent.querySelector('.vtb-source-foot-note');
            if (note) note.textContent = eventFooterNote(ed);
            els.sourceContent.querySelectorAll('[data-vtb-event-item]').forEach(function (btn) {
                var eid = btn.getAttribute('data-vtb-event-item');
                var dirty = eventItemDirty(ed, eid);
                btn.classList.toggle('is-dirty', dirty);
                var dot = btn.querySelector('.vtb-blog-item-dot');
                if (dot) dot.hidden = !dirty;
            });
        }
        function syncEventContextDom() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'events') return;
            var c = containerById(ed.containerId);
            var meta = eventDraftFor(ed, ed.selectedEventId);
            var entry = eventEntryFor(c, ed.selectedEventId);
            if (!c || !meta) return;
            var pres = String(meta.presentation || 'classic');
            els.sourceContent.querySelectorAll('[data-vtb-event-when]').forEach(function (el) {
                var when = el.getAttribute('data-vtb-event-when');
                el.hidden = !(when === pres || (when === 'text_image' && pres === 'text_image_frame'));
            });
            var presOptions = (c.extras && c.extras.eventPresentationOptions) || {};
            var desc = els.sourceContent.querySelector('[data-vtb-event-desc]');
            if (desc) desc.textContent = (presOptions[pres] && presOptions[pres].description) || '';
            var out = els.sourceContent.querySelector('[data-vtb-event-width-out]');
            if (out) out.textContent = (parseInt(meta.text_width, 10) || 40) + ' %';

            var images = entry && Array.isArray(entry.images) ? entry.images : [];
            var documents = entry && Array.isArray(entry.documents) ? entry.documents : [];
            var illustrationId = parseInt(meta.illustration_file_id, 10) || 0;
            var position = els.sourceContent.querySelector('[data-vtb-event-position]');
            if (position) position.disabled = illustrationId <= 0;
            var gallery = els.sourceContent.querySelector('[data-vtb-event-gallery]');
            var canGallery = illustrationId > 0 && images.length > 1;
            if (gallery) {
                gallery.disabled = !canGallery;
                gallery.checked = canGallery && Number(meta.show_gallery) === 1;
            }
            var galleryHint = els.sourceContent.querySelector('[data-vtb-event-gallery-hint]');
            if (galleryHint) {
                galleryHint.textContent = images.length > 1
                    ? (canGallery ? 'Les autres photos seront affichées sous la description.' : 'Choisissez une illustration pour afficher les autres photos.')
                    : 'Aucune autre photo jointe à cet événement.';
            }
            var files = els.sourceContent.querySelector('[data-vtb-event-files]');
            if (files) {
                files.disabled = documents.length <= 0;
                files.checked = documents.length > 0 && Number(meta.show_files) === 1;
            }
            var filesHint = els.sourceContent.querySelector('[data-vtb-event-files-hint]');
            if (filesHint) {
                filesHint.textContent = documents.length > 0
                    ? 'Les documents seront proposés en téléchargement sous l’événement.'
                    : 'Aucun document joint à cet événement.';
            }
        }
        function eventPreviewPairs(meta, eventId, c) {
            meta = meta || {};
            var opts = meta.presentation_options || {};
            return [
                ['presentation', meta.presentation || 'classic'],
                ['text_side', meta.text_side || 'left'],
                ['text_width', parseInt(meta.text_width, 10) || 40],
                ['position', meta.position || 'left'],
                ['event_presentation_options[' + eventId + '][story_format]', opts.story_format || 'wide'],
                ['event_presentation_options[' + eventId + '][show_captions]', opts.show_captions == null ? 1 : (parseInt(opts.show_captions, 10) || 0)],
                ['event_presentation_options[' + eventId + '][viewer_delay]', parseInt(opts.viewer_delay, 10) || 0],
                ['event_presentation_options[' + eventId + '][frame_ratio]', opts.frame_ratio || 'landscape'],
                ['event_presentation_options[' + eventId + '][frame_scale]', parseInt(opts.frame_scale, 10) || 100],
                ['illustration_file_id', parseInt(meta.illustration_file_id, 10) || 0],
                ['show_gallery', Number(meta.show_gallery) === 1 ? 1 : 0],
                ['show_files', Number(meta.show_files) === 1 ? 1 : 0],
                ['show_link', c && c.content && Number(c.content.show_link) === 1 ? 1 : 0],
            ];
        }
        function eventSavePairs(c, ed) {
            var s = c.settings || {};
            var ct = c.content || {};
            var pairs = [
                ['title', ct.title || ''],
                ['subtitle', ct.subtitle || ''],
                ['width', s.width || 'normal'],
                ['limit', ct.limit || 3],
                ['days', ct.days || 365],
                ['show_cancelled', Number(ct.show_cancelled) === 1 ? 1 : 0],
                ['show_link', Number(ct.show_link) === 1 ? 1 : 0],
            ];
            var entries = eventEntriesFor(c);
            entries.forEach(function (entry) {
                var eid = parseInt(entry.id, 10) || 0;
                if (!eid) return;
                var key = String(eid);
                if (ed.selection[key] && eventCanSelect(entry)) pairs.push(['event_ids[]', eid]);
                if (entry.missing) return;
                var meta = eventDraftFor(ed, key) || entry.meta || {};
                var opts = meta.presentation_options || {};
                pairs.push(['event_illustrations[' + eid + ']', parseInt(meta.illustration_file_id, 10) || '']);
                pairs.push(['event_poster_positions[' + eid + ']', meta.position || 'left']);
                pairs.push(['event_show_gallery[' + eid + ']', Number(meta.show_gallery) === 1 ? 1 : 0]);
                pairs.push(['event_show_files[' + eid + ']', Number(meta.show_files) === 1 ? 1 : 0]);
                pairs.push(['event_presentations[' + eid + ']', meta.presentation || 'classic']);
                pairs.push(['event_text_sides[' + eid + ']', meta.text_side || 'left']);
                pairs.push(['event_text_widths[' + eid + ']', parseInt(meta.text_width, 10) || 40]);
                pairs.push(['event_presentation_options[' + eid + '][story_format]', opts.story_format || 'wide']);
                pairs.push(['event_presentation_options[' + eid + '][show_captions]', opts.show_captions == null ? 1 : (parseInt(opts.show_captions, 10) || 0)]);
                pairs.push(['event_presentation_options[' + eid + '][viewer_delay]', parseInt(opts.viewer_delay, 10) || 0]);
                pairs.push(['event_presentation_options[' + eid + '][frame_ratio]', opts.frame_ratio || 'landscape']);
                pairs.push(['event_presentation_options[' + eid + '][frame_scale]', parseInt(opts.frame_scale, 10) || 100]);
            });
            return pairs;
        }
        function selectEventPresentation(mode) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'events') return;
            var eventId = String(ed.selectedEventId);
            var meta = eventDraftFor(ed, eventId);
            if (!meta) return;
            meta.presentation = mode;
            ed.error = '';
            ed.dirtyEvents[eventId] = true;
            ed.previewDirty[eventId] = true;
            var picker = els.sourceContent.querySelector('[data-vt-picker-root]');
            if (Pres) Pres.setSelected(picker, mode);
            eventSyncModalState();
            syncEventContextDom();
            scheduleEventPreview();
        }
        function requestEventGhostPreview(mode) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'events') return;
            var eventId = String(ed.selectedEventId);
            var c = containerById(ed.containerId);
            var entry = eventEntryFor(c, eventId);
            var meta = eventDraftFor(ed, eventId);
            var box = els.sourceContent.querySelector('[data-vtb-event-preview]');
            if (!c || !entry || !meta || !box || entry.missing || !entry.event_id) return;
            var picker = els.sourceContent.querySelector('[data-vt-picker-root]');
            if (Pres) Pres.setGhost(picker, mode);
            var ghostMeta = JSON.parse(JSON.stringify(meta));
            ghostMeta.presentation = mode;
            var pairs = eventPreviewPairs(ghostMeta, eventId, c);
            var key = eventId + '|' + mode + '|' + JSON.stringify(pairs);
            ed.ghostMode = mode;
            ed.ghostKey = key;
            ed.ghostToken = (ed.ghostToken || 0) + 1;
            var token = ed.ghostToken;
            box.classList.add('is-ghost-preview');
            box.setAttribute('data-vt-ghost-label', 'Fantôme · ' + pickerLabelFor(c, 'eventPresentationOptions', mode));
            if (ed.ghostCache && ed.ghostCache[key] != null) {
                box.innerHTML = ed.ghostCache[key];
                return;
            }
            postForm(state.data.urls.eventPreview + '?id=' + encodeURIComponent(String(entry.event_id)), pairs).then(function (payload) {
                if (!ed.ghostCache) ed.ghostCache = {};
                ed.ghostCache[key] = payload.html || '';
                if (state.sourceEditor !== ed || ed.type !== 'events' || ed.ghostToken !== token || ed.ghostKey !== key || String(ed.selectedEventId) !== eventId) return;
                var target = els.sourceContent.querySelector('[data-vtb-event-preview]');
                if (target) target.innerHTML = payload.html || '';
            }).catch(function () {});
        }
        function clearEventGhostPreview() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'events' || !ed.ghostMode) return;
            ed.ghostMode = null;
            ed.ghostKey = '';
            ed.ghostToken = (ed.ghostToken || 0) + 1;
            var picker = els.sourceContent.querySelector('[data-vt-picker-root]');
            if (Pres) Pres.setGhost(picker, '');
            var box = els.sourceContent.querySelector('[data-vtb-event-preview]');
            if (!box) return;
            box.classList.remove('is-ghost-preview');
            box.removeAttribute('data-vt-ghost-label');
            var eventId = String(ed.selectedEventId);
            if (ed.previewHtml[eventId] != null) {
                box.innerHTML = ed.previewHtml[eventId];
            } else {
                box.innerHTML = '<p class="vtb-blog-preview-loading">Mise à jour de l’aperçu…</p>';
                requestEventPreview(true);
            }
        }
        function bindEventPresentationPicker() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'events' || !Pres) return;
            var root = els.sourceContent.querySelector('[data-vt-picker-root]');
            if (!root) return;
            Pres.bind(root, {
                onSelect: selectEventPresentation,
                onGhost: requestEventGhostPreview,
                onGhostEnd: clearEventGhostPreview
            });
        }
        function requestEventPreview(force) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'events' || !ed.selectedEventId) return;
            if (ed.ghostMode) return;
            var eventId = String(ed.selectedEventId);
            var c = containerById(ed.containerId);
            var entry = eventEntryFor(c, eventId);
            var meta = eventDraftFor(ed, eventId);
            var box = els.sourceContent.querySelector('[data-vtb-event-preview]');
            if (!c || !entry || !meta || entry.missing || !entry.event_id || !box) return;
            if (!force && ed.previewHtml[eventId] && !ed.previewDirty[eventId]) {
                box.innerHTML = ed.previewHtml[eventId];
                return;
            }
            if (force || box.getAttribute('data-vtb-preview-event') !== eventId || !box.innerHTML) {
                box.innerHTML = '<p class="vtb-blog-preview-loading">Mise à jour de l’aperçu…</p>';
            }
            ed.previewToken = (ed.previewToken || 0) + 1;
            var token = ed.previewToken;
            var requestEditor = ed;
            postForm(state.data.urls.eventPreview + '?id=' + encodeURIComponent(String(entry.event_id)), eventPreviewPairs(meta, eventId, c)).then(function (payload) {
                if (state.sourceEditor !== requestEditor) return;
                requestEditor.previewHtml[eventId] = payload.html || '';
                requestEditor.previewDirty[eventId] = false;
                if (String(requestEditor.selectedEventId) !== eventId || token !== requestEditor.previewToken || requestEditor.ghostMode) return;
                var target = els.sourceContent.querySelector('[data-vtb-event-preview]');
                if (target) {
                    target.setAttribute('data-vtb-preview-event', eventId);
                    target.innerHTML = payload.html || '';
                }
            }).catch(function (error) {
                if (state.sourceEditor !== requestEditor || String(requestEditor.selectedEventId) !== eventId || requestEditor.ghostMode) return;
                var target = els.sourceContent.querySelector('[data-vtb-event-preview]');
                if (target) target.innerHTML = '<div class="vtb-pick-warning">' + escapeHtml(error.message || 'Aperçu indisponible.') + '</div>';
            });
        }
        function scheduleEventPreview() {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'events') return;
            if (ed.previewTimer) window.clearTimeout(ed.previewTimer);
            ed.previewTimer = window.setTimeout(function () {
                var current = state.sourceEditor;
                if (!current || current !== ed || current.type !== 'events') return;
                current.previewTimer = null;
                requestEventPreview(true);
            }, 380);
        }
        function handleEventFieldChange(target) {
            var ed = state.sourceEditor;
            if (!ed || ed.type !== 'events') return false;
            var field = target.getAttribute('data-vtb-event-field');
            if (!field && !target.hasAttribute('data-vtb-event-cover')) return false;
            var eventId = String(ed.selectedEventId);
            var meta = eventDraftFor(ed, eventId);
            if (!meta) return true;
            if (field) {
                var value;
                if (target.type === 'checkbox') {
                    value = target.checked ? 1 : 0;
                } else if (field === 'text_width' || field === 'presentation_options.viewer_delay' || field === 'presentation_options.frame_scale') {
                    value = parseInt(target.value, 10) || 0;
                } else {
                    value = target.value;
                }
                setPath(meta, field, value);
                if (field === 'illustration_file_id' && (parseInt(value, 10) || 0) <= 0) {
                    meta.show_gallery = 0;
                }
            } else {
                meta.illustration_file_id = parseInt(target.value, 10) || 0;
                if (meta.illustration_file_id <= 0) meta.show_gallery = 0;
            }
            ed.error = '';
            ed.dirtyEvents[eventId] = true;
            ed.previewDirty[eventId] = true;
            eventSyncModalState();
            syncEventContextDom();
            scheduleEventPreview();
            return true;
        }
        function eventEditorBodyHtml(ed, c) {
            var entries = eventEntriesFor(c);
            var selectedId = parseInt(ed.selectedEventId, 10) || 0;
            var listHtml = entries.map(function (entry) {
                var eid = String(entry.id);
                var active = parseInt(entry.id, 10) === selectedId;
                var dirty = eventItemDirty(ed, eid);
                var metaBits = [];
                if (entry.date) metaBits.push(entry.date);
                if (entry.location) metaBits.push(entry.location);
                if (entry.published) {
                    metaBits.push((entry.pending_removal || !ed.selection[eid]) ? 'Retrait prévu' : 'Publié');
                } else {
                    metaBits.push(ed.selection[eid] ? 'À publier' : 'Candidat');
                }
                if (entry.cancelled) metaBits.push('Annulé');
                return '<button type="button" class="vtb-blog-item' + (active ? ' is-active' : '') + (dirty ? ' is-dirty' : '') + '" data-vtb-action="event-select" data-vtb-event-item="' + escapeHtml(eid) + '" data-vtb-event-id="' + escapeHtml(eid) + '" aria-pressed="' + (active ? 'true' : 'false') + '">'
                    + '<span class="vtb-blog-item-title">' + escapeHtml(entry.title || 'Événement sans titre') + '</span>'
                    + '<span class="vtb-blog-item-meta">' + escapeHtml(metaBits.join(' · ')) + '</span>'
                    + '<span class="vtb-blog-item-dot"' + (dirty ? '' : ' hidden') + ' title="Modifications non enregistrées"></span>'
                    + '</button>';
            }).join('');
            if (!entries.length) {
                listHtml = '<div class="vtb-blog-empty">Aucun événement tagué « Vitrine » à venir ou publié dans ce bloc pour le moment.</div>';
            }
            var entry = eventEntryFor(c, selectedId);
            var meta = eventDraftFor(ed, selectedId);
            var detail = '';
            if (entry && meta) {
                var eid = String(entry.id);
                var presOptions = (c.extras && c.extras.eventPresentationOptions) || {};
                var positionOptions = (c.extras && c.extras.eventPositionOptions) || { left: 'À gauche', right: 'À droite' };
                var sideOptions = (c.extras && c.extras.eventTextSideOptions) || { left: 'À gauche', right: 'À droite' };
                var pres = String(meta.presentation || 'classic');
                var opts = meta.presentation_options || {};
                var po = {
                    story_format: opts.story_format || 'wide',
                    show_captions: opts.show_captions == null ? 1 : parseInt(opts.show_captions, 10),
                    viewer_delay: parseInt(opts.viewer_delay, 10) || 0,
                    frame_ratio: opts.frame_ratio || 'landscape',
                    frame_scale: parseInt(opts.frame_scale, 10) || 100,
                };
                var textWidth = parseInt(meta.text_width, 10) || 40;
                var illustrationId = parseInt(meta.illustration_file_id, 10) || 0;
                var images = Array.isArray(entry.images) ? entry.images : [];
                var documents = Array.isArray(entry.documents) ? entry.documents : [];
                var eventPicker = presentationPickerHtml(c, 'eventPresentationOptions', pres);
                var positionSelect = Object.keys(positionOptions).map(function (key) {
                    return blogOptionHtml(key, positionOptions[key], meta.position || 'left');
                }).join('');
                var sideSelect = Object.keys(sideOptions).map(function (key) {
                    return blogOptionHtml(key, sideOptions[key], meta.text_side || 'left');
                }).join('');

                var badges = [];
                if (entry.cancelled) badges.push('<span class="vtb-event-badge vtb-event-badge--danger">Annulé</span>');
                if (entry.is_past) badges.push('<span class="vtb-event-badge">Terminé</span>');
                if (entry.missing) badges.push('<span class="vtb-event-badge">Introuvable dans Calendar</span>');
                else if (entry.published && !entry.tagged) badges.push('<span class="vtb-event-badge vtb-event-badge--warn">Hors tag Vitrine</span>');
                if ((entry.pending_removal || (entry.published && !ed.selection[eid]))) badges.push('<span class="vtb-event-badge vtb-event-badge--warn">Retrait prévu à la prochaine publication</span>');
                if (!entry.published && ed.selection[eid]) badges.push('<span class="vtb-event-badge">À publier</span>');
                if (!entry.published && entry.reserved) badges.push('<span class="vtb-event-badge">Réservé</span>');

                detail += '<div class="vtb-blog-detail-head"><div class="vtb-blog-detail-title-wrap"><h3 class="vtb-blog-detail-title">' + escapeHtml(entry.title || 'Événement sans titre') + '</h3>';
                detail += '<div class="vtb-blog-detail-meta">' + escapeHtml([entry.date || '', entry.location || ''].filter(Boolean).join(' · ')) + '</div></div>';
                detail += '<div class="vtb-blog-detail-actions">';
                if (entry.url) detail += '<a class="vtb-blog-link" href="' + escapeHtml(String(entry.url)) + '" target="_blank" rel="noopener">Ouvrir dans le Calendrier ' + ICONS.external + '</a>';
                if (entry.published && (eventCanSelect(entry) || ed.selection[eid])) {
                    detail += '<button type="button" class="vtb-blog-remove" data-vtb-action="event-toggle-selection">' + (ed.selection[eid] ? 'Retirer de l’Agenda' : 'Annuler le retrait') + '</button>';
                }
                detail += '</div></div>';
                if (badges.length) detail += '<div class="vtb-event-badges">' + badges.join('') + '</div>';
                if (!entry.published) {
                    detail += '<label class="vtb-check vtb-event-include"><input type="checkbox" data-vtb-event-include' + (ed.selection[eid] ? ' checked' : '') + '><span>Publier dans l’Agenda</span></label>';
                    detail += '<div class="vtb-ctrl-hint" style="margin-bottom:9px">Coché, l’événement sera ajouté à la prochaine publication de la page ; décoché, il reste proposé ici avec sa présentation.</div>';
                }
                detail += '<div class="vtb-source-error" data-vtb-source-error role="alert"' + (ed.error ? '' : ' hidden') + '>' + escapeHtml(ed.error || '') + '</div>';
                if (entry.missing || !entry.event_id) {
                    detail += '<div class="vtb-pick-warning">Événement introuvable dans Calendar : sa présentation ne peut pas être modifiée.</div>';
                } else {
                    var settings = '<div class="vtb-blog-settings">';
                    settings += '<div class="vtb-blog-section"><div class="vtb-blog-section-title">Présentation</div>';
                    settings += '<div class="vtb-field vtb-blog-picker-field"><label>Mise en page de l’événement</label>' + eventPicker + '<div class="vtb-ctrl-hint" data-vtb-event-desc>' + escapeHtml((presOptions[pres] && presOptions[pres].description) || '') + '</div></div>';
                    settings += '<div class="vtb-blog-row" data-vtb-event-when="text_image"' + ((pres === 'text_image' || pres === 'text_image_frame') ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-event-text-side">Position du texte</label><select class="vtb-select" id="vtb-event-text-side" data-vtb-event-field="text_side">' + sideSelect + '</select></div>';
                    settings += '<div class="vtb-field"><label for="vtb-event-text-width">Largeur de la colonne texte <output data-vtb-event-width-out>' + textWidth + ' %</output></label><input type="range" id="vtb-event-text-width" class="vtb-blog-range" min="20" max="80" step="5" value="' + textWidth + '" data-vtb-event-field="text_width"></div>';
                    settings += '</div>';
                    settings += '<div class="vtb-blog-row" data-vtb-event-when="text_image_frame"' + (pres === 'text_image_frame' ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-event-frame-ratio">Format du cadre</label><select class="vtb-select" id="vtb-event-frame-ratio" data-vtb-event-field="presentation_options.frame_ratio">' + blogOptionHtml('auto', 'Auto (format de l’image)', po.frame_ratio) + blogOptionHtml('landscape', 'Paysage 4:3', po.frame_ratio) + blogOptionHtml('square', 'Carré 1:1', po.frame_ratio) + blogOptionHtml('portrait', 'Portrait 3:4', po.frame_ratio) + '</select></div>';
                    settings += '<div class="vtb-field"><label for="vtb-event-frame-scale">Taille de l’image dans le cadre</label><select class="vtb-select" id="vtb-event-frame-scale" data-vtb-event-field="presentation_options.frame_scale">' + frameScaleOptionsHtml(po.frame_scale) + '</select></div>';
                    settings += '</div>';
                    settings += '<div class="vtb-blog-row" data-vtb-event-when="story"' + (pres === 'story' ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-event-story-format">Cadrage du récit</label><select class="vtb-select" id="vtb-event-story-format" data-vtb-event-field="presentation_options.story_format">' + blogOptionHtml('wide', 'Pleine largeur', po.story_format) + blogOptionHtml('fullheight', 'Pleine hauteur', po.story_format) + '</select></div>';
                    settings += '<div class="vtb-field"><label for="vtb-event-show-captions">Légendes sous les photos</label><select class="vtb-select" id="vtb-event-show-captions" data-vtb-event-field="presentation_options.show_captions">' + blogOptionHtml('1', 'Affichées (titre + auteur)', po.show_captions) + blogOptionHtml('0', 'Masquées', po.show_captions) + '</select></div>';
                    settings += '</div>';
                    settings += '<div class="vtb-blog-row" data-vtb-event-when="viewer"' + (pres === 'viewer' ? '' : ' hidden') + '>';
                    settings += '<div class="vtb-field"><label for="vtb-event-viewer-delay">Défilement automatique</label><select class="vtb-select" id="vtb-event-viewer-delay" data-vtb-event-field="presentation_options.viewer_delay">' + blogOptionHtml('0', 'Désactivé', po.viewer_delay) + blogOptionHtml('3', '3 s', po.viewer_delay) + blogOptionHtml('5', '5 s', po.viewer_delay) + blogOptionHtml('8', '8 s', po.viewer_delay) + '</select></div>';
                    settings += '</div></div>';

                    settings += '<div class="vtb-blog-section"><div class="vtb-blog-section-title">Illustration et médias</div>';
                    if (images.length) {
                        var coverTiles = '<label class="vtb-blog-cover vtb-blog-cover--none"><input type="radio" name="vtb-event-cover-radio" value="" data-vtb-event-cover' + (illustrationId <= 0 ? ' checked' : '') + '><span class="vtb-blog-cover-none">Aucune</span></label>';
                        coverTiles += images.map(function (image) {
                            var checked = parseInt(image.id, 10) === illustrationId;
                            return '<label class="vtb-blog-cover"><input type="radio" name="vtb-event-cover-radio" value="' + escapeHtml(String(image.id)) + '" data-vtb-event-cover' + (checked ? ' checked' : '') + '><img src="' + escapeHtml(String(image.thumb || '')) + '" alt=""><span class="vtb-blog-cover-title">' + escapeHtml(String(image.title || 'Photo')) + '</span></label>';
                        }).join('');
                        settings += '<div class="vtb-blog-covers" role="radiogroup" aria-label="Illustration de l’événement">' + coverTiles + '</div>';
                    } else {
                        settings += '<div class="vtb-ctrl-hint">Aucune photo jointe à cet événement.</div>';
                    }
                    settings += '<div class="vtb-blog-row">';
                    settings += '<div class="vtb-field"><label for="vtb-event-position">Position de l’illustration</label><select class="vtb-select" id="vtb-event-position" data-vtb-event-field="position" data-vtb-event-position' + (illustrationId <= 0 ? ' disabled' : '') + '>' + positionSelect + '</select></div>';
                    settings += '<div class="vtb-field"><label class="vtb-check vtb-event-check"><input type="checkbox" data-vtb-event-field="show_gallery" data-vtb-event-gallery' + (Number(meta.show_gallery) === 1 && illustrationId > 0 && images.length > 1 ? ' checked' : '') + '><span>Afficher les autres photos jointes</span></label><div class="vtb-ctrl-hint" data-vtb-event-gallery-hint></div></div>';
                    settings += '</div>';
                    if (documents.length) {
                        settings += '<div class="vtb-event-docs"><strong>Documents joints :</strong> ' + documents.map(function (doc) {
                            var info = [doc.type_label || '', doc.size_label || ''].filter(Boolean).join(' · ');
                            return escapeHtml(String(doc.title || 'Document')) + (info ? ' (' + escapeHtml(info) + ')' : '');
                        }).join(' ; ') + '</div>';
                    }
                    settings += '<label class="vtb-check vtb-event-check"><input type="checkbox" data-vtb-event-field="show_files" data-vtb-event-files' + (Number(meta.show_files) === 1 && documents.length > 0 ? ' checked' : '') + '><span>Afficher les documents joints</span></label>';
                    settings += '<div class="vtb-ctrl-hint" data-vtb-event-files-hint></div></div>';

                    var previewHtml = ed.previewHtml[eid] || '<p class="vtb-blog-preview-loading">Chargement de l’aperçu…</p>';
                    settings += '</div>';
                    var previewBlock = '<div class="vtw-preview-label"><span>Aperçu de l’événement</span></div>';
                    previewBlock += '<div class="vtw-preview-canvas"><div class="vtb-blog-preview" data-vtb-event-preview data-vtb-preview-event="' + escapeHtml(eid) + '">' + previewHtml + '</div></div>';
                }
            } else {
                detail = '<div class="vtb-blog-empty vtb-blog-empty--detail">Aucun événement à régler. Les événements de l’Agenda sont les événements du calendrier HumHub tagués « Vitrine ».</div>';
            }
            var hasItem = typeof previewBlock !== 'undefined' && previewBlock !== '';
            var headHtml = hasItem ? detail : '';
            var emptyHtml = hasItem ? '' : '<div class="vtw-preview-empty">' + (detail || 'Aucun événement à régler.') + '</div>';
            return '<div class="vtb-source-body vtb-blog-source-body"><div class="vtw">'
                + '<aside class="vtw-list" aria-label="Événements de l’Agenda"><div class="vtw-list-head"><h3 class="vtw-list-title">Événements <span class="vtb-src-count">' + entries.length + '</span></h3><div class="vtw-list-sub">Publiés, à venir et candidats</div></div><div class="vtw-list-scroll">' + listHtml + '</div></aside>'
                + '<section class="vtw-preview" aria-label="Aperçu de l’événement">' + headHtml + previewBlock + emptyHtml + '</section>'
                + '<aside class="vtw-settings" aria-label="Réglages de l’événement">' + (hasItem && settings ? settings : '') + '</aside>'
                + '</div></div>';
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
                if (bind === 'content.title') {
                    // The plan is re-rendered when the debounced save completes.
                }
                var structuralSelect = target.tagName === 'SELECT' || bind === 'content.text_id';
                if (structuralSelect) {
                    markDirtyAndQueue(0, { immediate: true, rerenderInspector: true });
                } else {
                    markDirtyAndQueue(bind === 'content.body' ? 850 : 650, {});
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
        var api = {
            onMessage: function (event) {
                if (event.source !== els.iframe.contentWindow) return;
                var msg = event.data || {};
                if (msg.type === 'vt-builder:ready') {
                    onFrameReady();
                } else if (msg.type === 'vt-builder:section-clicked') {
                    if (state.edition === 'edit') selectContainer(msg.id, { scroll: false });
                }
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
            },
            isActive: function () { return document.body.contains(root); },
        };
        window.__vtbBuilderActive = api;

        if (!window.__vtbBuilderGlobalBound) {
            window.__vtbBuilderGlobalBound = true;
            window.addEventListener('message', function (event) {
                var active = window.__vtbBuilderActive;
                if (active && active.isActive()) active.onMessage(event);
            });
            document.addEventListener('keydown', function (event) {
                var active = window.__vtbBuilderActive;
                if (active && active.isActive()) active.onKeydown(event);
            });
        }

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
}(window, document));
