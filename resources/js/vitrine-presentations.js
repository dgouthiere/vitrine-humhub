/* ==========================================================================
   Sélecteur de présentation partagé : vignettes, familles, aperçu fantôme
   ========================================================================== */
(function (window, document) {
    'use strict';

    var FAMILIES = [
        { id: 'all', label: 'Tous' },
        { id: 'seriel', label: 'Sériel' },
        { id: 'grille', label: 'Grille' },
        { id: 'artistique', label: 'Artistique' },
        { id: 'editorial', label: 'Éditorial' }
    ];
    var FAMILY_BY_ID = {
        row: 'seriel', carousel: 'seriel', film: 'seriel', story: 'seriel', viewer: 'seriel',
        masonry: 'grille', grid: 'grille', vellum_grid: 'grille',
        polaroid: 'artistique', fan: 'artistique', stack: 'artistique', vellum: 'artistique', book: 'artistique',
        text_image: 'editorial', text_image_frame: 'editorial', editorial: 'editorial', classic: 'editorial', featured_classic: 'editorial'
    };

    var WIRES = {
        row: '<div class="w-row"><i class="w-g" style="height:76%"></i><i class="w-g" style="height:56%"></i><i class="w-g" style="height:88%"></i><i class="w-g" style="height:64%"></i></div>',
        carousel: '<div class="w-car"><i class="w-g" style="width:34%"></i><i class="w-g" style="width:28%"></i><i class="w-g" style="width:22%"></i></div><span class="w-arrow">‹</span><span class="w-arrow r">›</span>',
        masonry: '<div class="w-masonry"><div><i class="w-g tall"></i><i class="w-g short"></i></div><div><i class="w-g short"></i><i class="w-g tall"></i></div><div><i class="w-g mid"></i><i class="w-g short"></i></div></div>',
        grid: '<div class="w-grid6"><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i></div>',
        vellum: '<div class="w-vellum"><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i></div>',
        vellum_grid: '<div class="w-grid6 w-veil"><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i></div>',
        film: '<div class="w-film"><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i></div>',
        polaroid: '<div class="w-pol"><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i></div>',
        fan: '<div class="w-fan"><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i></div>',
        text_image: '<div class="w-ti"><div class="w-lines"><b></b><b class="short"></b><b class="mid"></b></div><div class="w-grid4"><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i></div></div>',
        text_image_frame: '<div class="w-ti"><div class="w-lines"><b></b><b class="short"></b><b class="mid"></b></div><div class="w-frame"><i class="w-g"></i></div></div>',
        blog_classic: '<div class="w-blog-classic"><div class="w-textw"><span class="w-kicker"></span><span class="w-line w70"></span><span class="w-line w95"></span></div><div class="w-bc-grid"><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i></div></div>',
        card_classic: '<div class="w-blog-card"><div class="w-bc-media"><i class="w-g"></i></div><div class="w-textw"><span class="w-kicker"></span><span class="w-line w70"></span><span class="w-line w95"></span></div></div>',
        event_classic: '<div class="w-event-classic"><div class="w-frame"><i class="w-g"></i></div><div class="w-textw"><span class="w-kicker"></span><span class="w-line w70"></span><span class="w-line w95"></span><span class="w-line w55"></span></div></div>',
        featured_classic: '<div class="w-event-classic"><div class="w-frame"><i class="w-g"></i></div><div class="w-textw"><span class="w-kicker"></span><span class="w-line w70"></span><span class="w-line w95"></span><span class="w-line w55"></span></div></div>',
        editorial: '<div class="w-edit"><i class="w-g big"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g wide"></i></div>',
        story: '<div class="w-story"><i class="w-g tall"></i><i class="w-g short"></i><i class="w-g mid"></i></div>',
        viewer: '<div class="w-viewer"><i class="w-g hero"></i><div class="w-dots"><b></b><b></b><b></b></div></div>',
        stack: '<div class="w-stack"><i class="w-g s1"></i><i class="w-g s2"></i><i class="w-g s3"></i></div>',
        book: '<div class="w-book"><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i></div>',
        text: '<div class="w-textw"><span class="w-kicker"></span><span class="w-line w70"></span><span class="w-line w95"></span><span class="w-line w85"></span><span class="w-line w55"></span></div>',
        events: '<div class="w-event"><span class="w-date"></span><i class="w-g"></i><i class="w-g" style="flex:.6"></i></div>',
        members: '<div class="w-membersw"><i class="w-avatar"></i><i class="w-avatar"></i><i class="w-avatar"></i><i class="w-avatar"></i></div>',
        blog: '<div class="w-blogw"><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i></div>',
        classic: '<div class="w-classic"><div class="w-textw"><span class="w-kicker"></span><span class="w-line w70"></span><span class="w-line w95"></span></div><div class="w-grid6"><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i><i class="w-g"></i></div></div>',
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function recommendedModes(count) {
        var set = [];
        if (count <= 2) set = ['polaroid', 'book', 'text_image'];
        else if (count <= 5) set = ['masonry', 'editorial', 'polaroid'];
        else set = ['editorial', 'masonry', 'text_image'];
        return set;
    }

    function render(options) {
        options = options || {};
        var items = Array.isArray(options.items) ? options.items : [];
        var current = String(options.current || '');
        var families = Array.isArray(options.families) && options.families.length ? options.families : FAMILIES;
        var familyFilter = String(options.familyFilter || 'all');
        var optionAttr = options.optionAttr || 'data-vt-pick-option';
        var filterAttr = options.filterAttr || 'data-vt-pick-family';
        var recommended = Array.isArray(options.recommended) ? options.recommended : [];
        var showFamilies = options.showFamilies !== false;

        var familyHtml = '';
        if (showFamilies) {
            familyHtml = '<div class="vtb-family-row" role="group" aria-label="Familles de gabarits">' + families.map(function (f) {
                var active = String(f.id) === familyFilter;
                return '<button type="button" class="vtb-family-pill' + (active ? ' is-active' : '') + '" ' + filterAttr + '="' + escapeHtml(f.id) + '" aria-pressed="' + (active ? 'true' : 'false') + '">' + escapeHtml(f.label) + '</button>';
            }).join('') + '</div>';
        }

        var visible = items.filter(function (item) {
            return familyFilter === 'all' || (FAMILY_BY_ID[item.id] || item.family || 'editorial') === familyFilter;
        });
        var cards = visible.map(function (t) {
            var id = String(t.id);
            var active = id === current;
            var reco = recommended.indexOf(id) !== -1;
            var family = t.family || FAMILY_BY_ID[id] || 'editorial';
            return '<button type="button" class="vtb-tpl-card' + (active ? ' is-selected' : '') + '" ' + optionAttr + '="' + escapeHtml(id) + '" data-vt-family="' + escapeHtml(family) + '" aria-pressed="' + (active ? 'true' : 'false') + '" title="' + escapeHtml(String(t.label || id) + ' — ' + String(t.description || '')) + '">'
                + '<span class="vtb-tpl-check" aria-hidden="true">✓</span>'
                + '<span class="vtb-tpl-ghost" aria-hidden="true">Fantôme</span>'
                + (reco && !active ? '<span class="vtb-tpl-badge">Conseillé</span>' : '')
                + '<div class="vtb-wf">' + (WIRES[t.wire || id] || WIRES[id] || WIRES.masonry || '') + '</div>'
                + '<div class="vtb-tpl-name">' + escapeHtml(String(t.label || id)) + '</div>'
                + '</button>';
        }).join('');

        return '<div class="vt-picker" data-vt-picker-root>' + familyHtml + '<div class="vtb-tpl-grid">' + cards + '</div></div>';
    }

    function optionSelector(optionAttr) {
        return '[' + (optionAttr || 'data-vt-pick-option') + ']';
    }

    function setSelected(root, id, optionAttr) {
        if (!root) return;
        var wanted = String(id == null ? '' : id);
        root.querySelectorAll(optionSelector(optionAttr)).forEach(function (card) {
            var active = String(card.getAttribute(optionAttr || 'data-vt-pick-option') || '') === wanted;
            card.classList.toggle('is-selected', active);
            card.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    function setGhost(root, id, optionAttr) {
        if (!root) return;
        var wanted = id == null ? '' : String(id);
        root.querySelectorAll(optionSelector(optionAttr)).forEach(function (card) {
            card.classList.toggle('is-ghost', wanted !== '' && String(card.getAttribute(optionAttr || 'data-vt-pick-option') || '') === wanted);
        });
    }

    function bind(root, callbacks, options) {
        if (!root) return;
        callbacks = callbacks || {};
        options = options || {};
        var optionAttr = options.optionAttr || 'data-vt-pick-option';
        var filterAttr = options.filterAttr || 'data-vt-pick-family';

        root.querySelectorAll('[' + filterAttr + ']').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var family = btn.getAttribute(filterAttr) || 'all';
                root.querySelectorAll('[' + filterAttr + ']').forEach(function (other) {
                    var active = other === btn;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                root.querySelectorAll('[' + optionAttr + ']').forEach(function (card) {
                    card.hidden = family !== 'all' && card.getAttribute('data-vt-family') !== family;
                });
                if (callbacks.onFilter) callbacks.onFilter(family);
            });
        });

        root.querySelectorAll(optionSelector(optionAttr)).forEach(function (card) {
            var value = card.getAttribute(optionAttr) || '';
            card.addEventListener('click', function () {
                if (callbacks.onSelect) callbacks.onSelect(value);
            });
            card.addEventListener('mouseenter', function () {
                if (callbacks.onGhost) callbacks.onGhost(value);
            });
            card.addEventListener('mouseleave', function () {
                if (callbacks.onGhostEnd) callbacks.onGhostEnd(value);
            });
            card.addEventListener('focus', function () {
                if (callbacks.onGhost) callbacks.onGhost(value);
            });
            card.addEventListener('blur', function () {
                if (callbacks.onGhostEnd) callbacks.onGhostEnd(value);
            });
        });
    }

    function initSeriesPickers() {
        document.querySelectorAll('[data-vt-series-picker]').forEach(function (host) {
            if (host.getAttribute('data-vt-series-picker-init') === '1') return;
            var dataEl = host.querySelector('[data-vt-series-picker-data]');
            if (!dataEl) return;
            var data = null;
            try { data = JSON.parse(dataEl.textContent); } catch (e) { data = null; }
            if (!data || !Array.isArray(data.items)) return;
            host.setAttribute('data-vt-series-picker-init', '1');
            var mount = host.querySelector('[data-vt-series-picker-mount]');
            var select = host.getAttribute('data-vt-select') ? document.querySelector(host.getAttribute('data-vt-select')) : null;
            var composer = host.getAttribute('data-vt-composer') ? document.querySelector(host.getAttribute('data-vt-composer')) : null;
            if (!mount) return;

            function applyComposerGhost(mode) {
                if (!composer) return;
                if (typeof composer._vtSetPreviewMode === 'function') {
                    composer._vtSetPreviewMode(mode || '');
                }
            }

            function draw(selected) {
                mount.innerHTML = render({
                    items: data.items,
                    current: selected,
                    families: FAMILIES,
                    optionAttr: 'data-vt-series-option',
                    filterAttr: 'data-vt-series-filter'
                });
                bind(mount, {
                    onSelect: function (mode) {
                        setGhost(mount, '', 'data-vt-series-option');
                        applyComposerGhost('');
                        setSelected(mount, mode, 'data-vt-series-option');
                        if (select) {
                            select.value = mode;
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    },
                    onGhost: function (mode) {
                        setGhost(mount, mode, 'data-vt-series-option');
                        applyComposerGhost(mode);
                    },
                    onGhostEnd: function () {
                        setGhost(mount, '', 'data-vt-series-option');
                        applyComposerGhost('');
                    }
                }, { optionAttr: 'data-vt-series-option', filterAttr: 'data-vt-series-filter' });
            }

            draw(select ? select.value : (data.current || 'row'));
            if (select) {
                select.addEventListener('change', function () {
                    setSelected(mount, select.value, 'data-vt-series-option');
                });
            }
        });
    }

    window.VitrinePresentations = {
        WIRES: WIRES,
        FAMILIES: FAMILIES,
        familyFor: function (id) { return FAMILY_BY_ID[id] || 'editorial'; },
        recommendedModes: recommendedModes,
        escapeHtml: escapeHtml,
        render: render,
        bind: bind,
        setSelected: setSelected,
        setGhost: setGhost
    };

    window.VitrineExternalInitializers = window.VitrineExternalInitializers || [];
    if (window.VitrineExternalInitializers.indexOf(initSeriesPickers) === -1) {
        window.VitrineExternalInitializers.push(initSeriesPickers);
    }
    if (document.readyState !== 'loading') {
        try { initSeriesPickers(); } catch (e) {}
    }
}(window, document));
