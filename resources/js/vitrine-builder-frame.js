(function (window, document) {
    'use strict';

    if (!window.parent || window.parent === window) {
        return;
    }

    var lastSelectedId = null;
    var builderState = { edition: 'edit', format: 'desktop' };

    function sectionById(id) {
        var clean = String(id || '').replace(/[^0-9]/g, '');
        if (clean === '') {
            return null;
        }
        return document.querySelector('[data-vt-container-id="' + clean + '"]');
    }

    function applyState(edition, format) {
        var nextEdition = edition === 'preview' ? 'preview' : 'edit';
        var nextFormat = format === 'mobile' ? 'mobile' : 'desktop';
        builderState.edition = nextEdition;
        builderState.format = nextFormat;
        document.body.classList.remove('vt-builder-editing', 'vt-builder-previewing', 'vt-builder-format-desktop', 'vt-builder-format-mobile');
        document.body.classList.add(nextEdition === 'edit' ? 'vt-builder-editing' : 'vt-builder-previewing');
        document.body.classList.add('vt-builder-format-' + nextFormat);
        if (nextEdition !== 'edit') {
            document.querySelectorAll('.vt-builder-selected').forEach(function (el) {
                el.classList.remove('vt-builder-selected');
            });
            lastSelectedId = null;
        }
    }

    function selectSection(id, scroll) {
        var clean = String(id || '').replace(/[^0-9]/g, '');
        var el = sectionById(clean);
        document.querySelectorAll('.vt-builder-selected').forEach(function (node) {
            if (node !== el) {
                node.classList.remove('vt-builder-selected');
            }
        });
        if (!el) {
            return;
        }
        el.classList.add('vt-builder-selected');
        if (scroll === false) {
            return;
        }
        var rect = el.getBoundingClientRect();
        var viewHeight = window.innerHeight || document.documentElement.clientHeight || 800;
        var absoluteTop = window.pageYOffset + rect.top;
        var target;
        if (rect.height >= viewHeight - 36) {
            target = absoluteTop - 18;
        } else {
            target = absoluteTop - Math.max(18, (viewHeight - rect.height) / 2);
        }
        var max = Math.max(0, document.documentElement.scrollHeight - viewHeight);
        target = Math.max(0, Math.min(max, Math.round(target)));
        try {
            window.scrollTo({ top: target, behavior: 'smooth' });
        } catch (e) {
            window.scrollTo(0, target);
        }
        lastSelectedId = clean;
    }

    window.addEventListener('message', function (event) {
        if (event.source !== window.parent) {
            return;
        }
        var data = event.data || {};
        if (data.type === 'vt-builder:mode') {
            applyState(
                data.edition != null ? data.edition : builderState.edition,
                data.format != null ? data.format : builderState.format
            );
        } else if (data.type === 'vt-builder:select') {
            selectSection(data.id, data.scroll !== false);
        } else if (data.type === 'vt-builder:scroll-top') {
            window.scrollTo(0, 0);
        }
    });

    function blockNavigation(event) {
        var link = event.target && event.target.closest ? event.target.closest('a[href]') : null;
        if (!link) {
            return;
        }
        var href = link.getAttribute('href') || '';
        if (href === '' || href.charAt(0) === '#') {
            return;
        }
        event.preventDefault();
    }
    document.addEventListener('click', blockNavigation, true);
    document.addEventListener('auxclick', blockNavigation, true);
    document.addEventListener('submit', function (event) {
        event.preventDefault();
    }, true);

    document.addEventListener('click', function (event) {
        var section = event.target.closest ? event.target.closest('[data-vt-container-id]') : null;
        if (!section || !document.body.classList.contains('vt-builder-editing')) {
            return;
        }
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }
        var interactive = event.target.closest('a, button, input, select, textarea');
        if (interactive) {
            event.preventDefault();
        }
        window.parent.postMessage({
            type: 'vt-builder:section-clicked',
            id: section.getAttribute('data-vt-container-id')
        }, '*');
    });

    document.body.classList.add('vt-in-builder');
    applyState('edit', 'desktop');
    window.parent.postMessage({ type: 'vt-builder:ready' }, '*');
}(window, document));
