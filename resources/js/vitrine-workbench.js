/* Vitrine — onglets du composant workbench (Présentation / Photos, Profil / Séries / Apparence / Historique). */
(function (window, document) {
    'use strict';

    if (window.__vtwTabsBound) {
        return;
    }
    window.__vtwTabsBound = true;

    document.addEventListener('click', function (event) {
        var btn = event.target.closest ? event.target.closest('[data-vtw-tab]') : null;
        if (!btn) {
            return;
        }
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
}(window, document));
