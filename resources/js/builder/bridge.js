humhub.module('vitrine.builder.bridge', function (module, require, $) {
    'use strict';

    var ctx = null;
    var attached = false;

    function isActive() {
        return !!(ctx && typeof ctx.isActive === 'function' && ctx.isActive());
    }

    function frameOrigin() {
        try {
            return new URL(ctx.els.iframe.src, window.location.href).origin;
        } catch (e) {
            return window.location.origin;
        }
    }

    function sendToFrame(message) {
        if (!ctx || !ctx.els || !ctx.els.iframe) {
            return;
        }
        try {
            if (ctx.els.iframe.contentWindow) {
                ctx.els.iframe.contentWindow.postMessage(message, frameOrigin());
            }
        } catch (e) {}
    }

    function sendSelect(id, scroll) {
        if (!ctx || !id) {
            return;
        }
        sendToFrame({
            type: 'vt-builder:select',
            id: String(id),
            scroll: scroll !== false && ctx.state.edition === 'edit'
        });
    }

    function sendMode() {
        if (!ctx) {
            return;
        }
        sendToFrame({
            type: 'vt-builder:mode',
            edition: ctx.state.edition,
            format: ctx.state.format
        });
    }

    function onWindowMessage(event) {
        if (!ctx || !isActive()) {
            return;
        }
        var state = ctx.state;
        var els = ctx.els;

        if (els.iframe && event.source === els.iframe.contentWindow) {
            var msg = event.data || {};
            if (msg.type === 'vt-builder:ready') {
                ctx.onFrameReady();
            } else if (msg.type === 'vt-builder:section-clicked') {
                if (state.edition === 'edit') {
                    ctx.onSectionClick(msg.id);
                }
            }
        }

        if (event.origin === window.location.origin
            && els.memberFrame
            && event.source === els.memberFrame.contentWindow) {
            if (event.data && event.data.type === 'vt-member-embed:close') {
                ctx.onMemberClose();
            }
        }

        if (event.origin === window.location.origin
            && els.blogSourceFrame
            && els.blogSourceModal
            && !els.blogSourceModal.hidden
            && event.source === els.blogSourceFrame.contentWindow) {
            var data = event.data || {};
            if (data.type === 'vt-article-source:close') {
                ctx.onBlogSourceClose();
            } else if (data.type === 'vt-article-source:saved') {
                ctx.onBlogSourceSaved();
            }
        }
    }

    function onDocumentKeydown(event) {
        if (!isActive()) {
            return;
        }
        ctx.onKeydown(event);
    }

    function attach() {
        if (attached) {
            return;
        }
        attached = true;
        window.addEventListener('message', onWindowMessage);
        document.addEventListener('keydown', onDocumentKeydown);
    }

    function detach() {
        if (!attached) {
            return;
        }
        attached = false;
        window.removeEventListener('message', onWindowMessage);
        document.removeEventListener('keydown', onDocumentKeydown);
    }

    function configure(options) {
        ctx = options || null;
        detach();
        if (ctx) {
            attach();
        }
    }

    function init() {
        if (ctx) {
            attach();
        }
    }

    function unload() {
        detach();
    }

    module.initOnPjaxLoad = true;
    module.export({
        configure: configure,
        init: init,
        unload: unload,
        attach: attach,
        detach: detach,
        frameOrigin: frameOrigin,
        sendToFrame: sendToFrame,
        sendSelect: sendSelect,
        sendMode: sendMode
    });
});
