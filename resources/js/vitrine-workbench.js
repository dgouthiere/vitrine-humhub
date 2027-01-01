humhub.module('vitrine.workbench', function (module, require, $) {
    'use strict';

    function init() {
        $(document)
            .off('click.vitrineWorkbenchTabs', '[data-vtw-tab]')
            .on('click.vitrineWorkbenchTabs', '[data-vtw-tab]', function () {
                var btn = this;
                var scope = btn.closest('[data-vtw-tab-scope]') || btn.closest('.vtw-settings') || btn.closest('.vtb-app') || document;
                var tab = btn.getAttribute('data-vtw-tab') || '';

                scope.querySelectorAll('[data-vtw-tab]').forEach(function (other) {
                    var active = other === btn;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                scope.querySelectorAll('[data-vtw-panel]').forEach(function (panel) {
                    panel.hidden = panel.getAttribute('data-vtw-panel') !== tab;
                });
            });
    }

    module.export({
        init: init,
        initOnPjaxLoad: true
    });

    init();
});
