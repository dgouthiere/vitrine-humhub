humhub.module('vitrine.builder.state', function (module, require, $) {
    'use strict';

    var client = require('client');

    var ICONS = {
        up: '<i class="fa fa-arrow-up" aria-hidden="true"></i>',
        down: '<i class="fa fa-arrow-down" aria-hidden="true"></i>',
        copy: '<i class="fa fa-copy" aria-hidden="true"></i>',
        trash: '<i class="fa fa-trash" aria-hidden="true"></i>',
        edit: '<i class="fa fa-pencil" aria-hidden="true"></i>',
        eye: '<i class="fa fa-eye" aria-hidden="true"></i>',
        lock: '<i class="fa fa-lock" aria-hidden="true"></i>',
        dot: '<i class="fa fa-circle" aria-hidden="true"></i>',
        plus: '<i class="fa fa-plus" aria-hidden="true"></i>',
        chevron: '<i class="fa fa-chevron-down" aria-hidden="true"></i>',
        external: '<i class="fa fa-external-link" aria-hidden="true"></i>',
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

    function create() {
        var root = document.querySelector('[data-vtb-app]');
        if (!root || root.getAttribute('data-vtb-init') === '1') {
            return null;
        }
        var bootstrapEl = root.querySelector('#vtb-bootstrap');
        var boot = bootstrapEl ? parseJson(bootstrapEl.textContent, null) : null;
        if (!boot) {
            return null;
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

        return { root: root, state: state, els: els };
    }

    function bind(state) {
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


        return {
            containerById: containerById,
            selectedContainer: selectedContainer,
            selectedIndex: selectedIndex,
            getPath: getPath,
            setPath: setPath,
            slug: slug
        };
    }

    function postForm(state, url, pairs, extra) {
        var params = new URLSearchParams();
        (pairs || []).forEach(function (pair) { appendPairs(params, pair[0], pair[1]); });
        params.append(state.data.csrf.name, state.data.csrf.token);

        var request = client.post(url, {
            data: params.toString(),
            dataType: 'json',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'Accept': 'application/json'
            }
        });

        var wrapped = request.then(function (response) {
            var payload = response && response.response !== undefined ? response.response : response;
            if (!payload || typeof payload !== 'object') {
                throw new Error('Réponse inattendue du serveur (' + (response && response.status) + ').');
            }
            if (!payload.success) {
                var error = new Error(payload.message || 'Le serveur a refusé la modification.');
                error.payload = payload;
                throw error;
            }
            return payload;
        }, function (error) {
            if (error && typeof error.isAbort === 'function' && error.isAbort()) {
                var aborted = new Error('Requête annulée.');
                aborted.name = 'AbortError';
                throw aborted;
            }
            var payload = error && error.response !== undefined ? error.response : null;
            var message = (payload && payload.message) || (error && error.message) || 'Le serveur a refusé la modification.';
            var failure = new Error(message);
            failure.payload = payload;
            throw failure;
        });

        wrapped.abort = function () {
            if (request && typeof request.abort === 'function') {
                request.abort();
            }
        };
        return wrapped;
    }

    module.export({
        ICONS: ICONS,
        Pres: Pres,
        WIRES: WIRES,
        escapeHtml: escapeHtml,
        nowHM: nowHM,
        parseJson: parseJson,
        crumbsHtml: crumbsHtml,
        recommendedModes: recommendedModes,
        appendPairs: appendPairs,
        normalizeGeneric: normalizeGeneric,
        create: create,
        bind: bind,
        postForm: postForm
    });
});
