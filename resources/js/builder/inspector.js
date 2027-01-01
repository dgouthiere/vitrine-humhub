humhub.module('vitrine.builder.inspector', function (module, require, $) {
    'use strict';

    function create(ctx) {
        var state = ctx.state;
        var els = ctx.els;
        var root = ctx.root;
        var ICONS = ctx.ICONS;
        var Pres = ctx.Pres;
        var WIRES = ctx.WIRES || {};
        var escapeHtml = ctx.escapeHtml;
        var nowHM = ctx.nowHM;
        var recommendedModes = ctx.recommendedModes;
        var postForm = ctx.postForm;
        var containerById = ctx.containerById;
        var selectedContainer = ctx.selectedContainer;
        var setPath = ctx.setPath;
        var slug = ctx.slug;
        var showToast = ctx.showToast;
        var renderPlan = ctx.renderPlan;
        var reloadPreview = ctx.reloadPreview;
        var renderSourceModal = ctx.renderSourceModal;
        var bindTemplateHover = ctx.bindTemplateHover;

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

        return {
            presentationById: presentationById,
            presentationLabel: presentationLabel,
            segHtml: segHtml,
            fieldHtml: fieldHtml,
            checkHtml: checkHtml,
            tagHtml: tagHtml,
            cardHtml: cardHtml,
            sourceRowHtml: sourceRowHtml,
            subtitleInfo: subtitleInfo,
            subtitleFieldHtml: subtitleFieldHtml,
            widthFieldHtml: widthFieldHtml,
            contentCardHtml: contentCardHtml,
            layoutCardHtml: layoutCardHtml,
            settingsCardHtml: settingsCardHtml,
            renderInspector: renderInspector,
            galleryImagesMap: galleryImagesMap,
            blogArticlesFor: blogArticlesFor,
            blogArticleFor: blogArticleFor,
            blogDraftFor: blogDraftFor,
            blogIsFeaturedArticle: blogIsFeaturedArticle,
            blogCurrentLevel: blogCurrentLevel,
            blogPreviewPlacement: blogPreviewPlacement,
            blogPreviewKey: blogPreviewKey,
            blogFeaturedOptions: blogFeaturedOptions,
            blogDirtyCount: blogDirtyCount,
            blogOptionHtml: blogOptionHtml,
            frameScaleOptionsHtml: frameScaleOptionsHtml,
            presentationItemsFor: presentationItemsFor,
            presentationPickerHtml: presentationPickerHtml,
            pickerLabelFor: pickerLabelFor,
            blogMetaPairs: blogMetaPairs,
            blogFooterNote: blogFooterNote,
            blogSyncModalState: blogSyncModalState,
            syncBlogContextDom: syncBlogContextDom,
            selectBlogPresentation: selectBlogPresentation,
            requestBlogGhostPreview: requestBlogGhostPreview,
            clearBlogGhostPreview: clearBlogGhostPreview,
            bindBlogPresentationPicker: bindBlogPresentationPicker,
            requestBlogPreview: requestBlogPreview,
            scheduleBlogPreview: scheduleBlogPreview,
            handleBlogFieldChange: handleBlogFieldChange,
            blogEditorBodyHtml: blogEditorBodyHtml,
            removeBlogArticle: removeBlogArticle,
            eventEntriesFor: eventEntriesFor,
            eventEntryFor: eventEntryFor,
            eventDraftFor: eventDraftFor,
            eventCanSelect: eventCanSelect,
            eventDirtyCount: eventDirtyCount,
            eventSelectionChanged: eventSelectionChanged,
            eventItemDirty: eventItemDirty,
            eventFooterNote: eventFooterNote,
            eventSyncModalState: eventSyncModalState,
            syncEventContextDom: syncEventContextDom,
            eventPreviewPairs: eventPreviewPairs,
            eventSavePairs: eventSavePairs,
            selectEventPresentation: selectEventPresentation,
            requestEventGhostPreview: requestEventGhostPreview,
            clearEventGhostPreview: clearEventGhostPreview,
            bindEventPresentationPicker: bindEventPresentationPicker,
            requestEventPreview: requestEventPreview,
            scheduleEventPreview: scheduleEventPreview,
            handleEventFieldChange: handleEventFieldChange,
            eventEditorBodyHtml: eventEditorBodyHtml
        };
    }

    module.export({ create: create });
});
