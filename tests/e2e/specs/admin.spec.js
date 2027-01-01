const { test, expect } = require('@playwright/test');
const {
  collectErrors,
  hasHorizontalOverflow,
} = require('./helpers');

test('réglages Vitrine : identité, logo et police des titres', async ({ page }) => {
  const errors = collectErrors(page);
  await page.goto('/vitrine/config');

  await expect(page.locator('#vt-settings-title')).toHaveValue('Cercle Royal Photographique');
  await expect(page.locator('#vt-settings-logo')).toBeVisible();
  await expect(page.locator('#vt-settings-logo-position option')).toHaveText([
    'Sans logo',
    'Logo avant le nom',
    'Logo après le nom',
  ]);
  await expect(page.locator('#vt-settings-brand-font option')).toHaveCount(9);

  const preview = page.locator('[data-vt-brand-font-preview]');
  await expect(preview).toBeVisible();
  await page.locator('#vt-settings-brand-font').selectOption('jakarta-light');
  await expect(preview).toHaveCSS('font-family', /VtPlusJakartaSansLight/);

  expect(errors).toEqual([]);
});

test('hub Vitrine & Galeries : onglets, ancres, galeries et raccourcis HumHub', async ({ page }) => {
  const errors = collectErrors(page);

  await page.goto('/vitrine/admin');
  await expect(page.locator('.vt-hub-tabs .nav-link')).toHaveText([
    'Constructeur',
    'Bibliothèque éditoriale',
    'Membres',
    'Historique',
    'Mots-clés, Projets',
    'Réglage',
    'Paramètres généraux Humhub',
  ]);
  await expect(page.locator('.vt-hub-tabs .nav-link.active')).toHaveText('Constructeur');
  await expect(page.locator('.vt-admin .panel-heading')).toContainText('Pages du site public');
  await expect(page.locator('.vtb-root-title, .vtb-hub-bar')).toHaveCount(0);
  expect(await page.locator('a', { hasText: 'Constructeur Vitrine' }).count()).toBe(0);

  await page.goto('/vitrine/config');
  await expect(page.locator('.vt-hub-tabs .nav-link.active')).toHaveText('Réglage');

  await page.goto('/vitrine/admin/galleries');
  await expect(page.locator('.vt-hub-tabs .nav-link.active')).toHaveText('Mots-clés, Projets');
  const spaceRow = page.locator('[data-vt-hub-space]')
    .filter({ has: page.locator('a', { hasText: 'Réglages' }) })
    .first();
  await expect(spaceRow).toBeVisible();
  await expect(spaceRow.locator('a', { hasText: 'Réglages' })).toHaveAttribute('href', /\/gallery_plus\/space-config/);
  await expect(spaceRow.locator('a', { hasText: 'Mots-clés' })).toBeVisible();
  await expect(spaceRow.locator('a', { hasText: 'Projets' })).toBeVisible();

  await page.goto('/vitrine/text');
  await expect(page.locator('.vt-hub-tabs .nav-link.active')).toHaveText('Bibliothèque éditoriale');
  await expect(page.locator('tr[data-vt-text-id]').first()).toContainText('À propos du Cercle');
  await page.goto('/vitrine/text/edit?id=1');
  await expect(page.locator('#vt-text-title')).toHaveValue('À propos du Cercle');
  await expect(page.locator('[contenteditable="true"]').first()).toBeVisible();
  await page.goto('/vitrine/admin/edit?id=4');
  await expect(page.locator('.vtb-plan-block')).toHaveCount(2);
  await expect(page.locator('#vtb-inspector')).toContainText('Texte du Cercle');
  await expect(page.locator('#vtb-inspector')).toContainText('À propos du Cercle');

  await page.goto('/vitrine/admin/humhub');
  await expect(page.locator('.vt-hub-tabs .nav-link.active')).toHaveText('Paramètres généraux Humhub');
  const shortcuts = page.locator('.vt-hub-link a');
  await expect(shortcuts).toHaveCount(5);
  await expect(shortcuts.nth(0)).toHaveAttribute('href', /\/admin\/user/);
  await expect(shortcuts.nth(1)).toHaveAttribute('href', /\/admin\/user-profile/);
  await expect(shortcuts.nth(2)).toHaveAttribute('href', /\/admin\/space/);
  await expect(shortcuts.nth(3)).toHaveAttribute('href', /\/admin\/module/);
  await expect(shortcuts.nth(4)).toHaveAttribute('href', /\/admin\/setting/);

  await page.goto('/s/galerie-test/');
  expect(await page.locator('a', { hasText: 'Constructeur Vitrine' }).count()).toBe(0);

  expect(await hasHorizontalOverflow(page)).toBe(false);
  expect(errors).toEqual([]);
});

test('anciens écrans supprimés et redirection du constructeur classique', async ({ page }) => {
  const errors = collectErrors(page);
  const base = process.env.VITRINE_E2E_BASE_URL || 'http://127.0.0.1:8081';
  const legacyContainer = await page.request.get(new URL('/vitrine/admin/container?id=7', base).toString());
  expect(legacyContainer.status()).toBe(404);

  await page.goto('/vitrine/admin/edit?id=4&classic=1');
  await expect(page).toHaveURL(/\/vitrine\/admin\/edit\?id=4$/);
  await expect(page.locator('.vtb-plan-block')).toHaveCount(2);
  await expect(page.locator('a', { hasText: 'Édition complète' })).toHaveCount(0);
  await expect(page.locator('#vtb-inspector')).toContainText('Texte du Cercle');
  expect(errors).toEqual([]);
});

test('Réglage Vitrine : onglets internes, barre d’actions et état conservé', async ({ page }) => {
  const errors = collectErrors(page);
  await page.goto('/vitrine/config');
  await expect(page.locator('.vt-config-tabs [data-vt-config-tab]')).toHaveText([
    'Identité',
    'Accueil des membres',
    'Limites des membres',
    'Présentations',
  ]);
  await expect(page.locator('#vt-settings-identity')).toBeVisible();
  await expect(page.locator('#vt-settings-home')).toBeHidden();
  await expect(page.locator('#vt-settings-limits')).toBeHidden();
  await expect(page.locator('#vt-settings-presentations')).toBeHidden();
  await expect(page.locator('.vt-config-actions button[type="submit"]')).toContainText('Enregistrer les réglages');

  await page.locator('[data-vt-config-tab="presentations"]').click();
  await expect(page.locator('#vt-settings-presentations')).toBeVisible();
  await expect(page.locator('#vt-settings-identity')).toBeHidden();
  await expect(page.locator('[data-vt-config-active-tab]')).toHaveValue('presentations');

  await page.locator('[data-vt-config-tab="accueil"]').click();
  await expect(page.locator('#vt-settings-home')).toBeVisible();
  await expect(page.locator('#vt-settings-accueil, #vt-settings-limits')).not.toBeVisible();

  await page.goto('/vitrine/config?tab=limites');
  await expect(page.locator('#vt-settings-limits')).toBeVisible();
  await expect(page.locator('#vt-settings-identity')).toBeHidden();

  expect(errors).toEqual([]);
});

test('constructeur de pages Agenda : index des événements, textes et volet de réglages', async ({ page }) => {
  const errors = collectErrors(page);
  await page.goto('/vitrine/admin/edit?id=3');

  await expect(page.locator('.vtb-plan-agenda')).toBeVisible();
  const planRows = page.locator('.vtb-plan-agenda .vtb-jm-row');
  await expect(planRows.first()).toBeVisible();
  expect(await planRows.count()).toBeGreaterThan(0);
  await expect(page.locator('#vtb-inspector')).toContainText('Contenu');
  await expect(page.locator('#vtb-inspector')).not.toContainText('Options avancées');
  await expect(page.locator('#vtb-inspector .vtb-source-link')).toContainText('Gérer les événements');

  await page.locator('[data-vtb-action="toggle-agenda-index"]').click();
  await expect(page.locator('.vtb-plan-agenda .vtb-jm-body')).toBeHidden();
  await page.locator('[data-vtb-action="toggle-agenda-index"]').click();
  await expect(page.locator('.vtb-plan-agenda .vtb-jm-body')).toBeVisible();

  await planRows.first().click();
  await expect(page.locator('.vtb-source-modal')).toBeVisible();
  await expect(page.locator('.vtb-blog-detail-title')).toBeVisible();
  await expect(page.locator('.vtb-blog-detail-actions .vtb-blog-link')).toContainText('Ouvrir dans le Calendrier');
  const picker = page.locator('.vtb-source-modal [data-vt-picker-root]');
  await expect(picker).toBeVisible();
  await expect(picker.locator('.vtb-tpl-card')).toHaveCount(17);
  await expect(picker.locator('.vtb-tpl-card.is-selected')).toHaveCount(1);
  await expect(picker.locator('.w-event-classic')).toHaveCount(1);
  const preview = page.locator('[data-vtb-event-preview]');
  await expect(preview).not.toContainText('Chargement', { timeout: 20_000 });
  await expect(preview).not.toContainText('Mise à jour', { timeout: 20_000 });
  expect((await preview.innerHTML()).length).toBeGreaterThan(200);

  await picker.locator('.vtb-tpl-card[data-vt-pick-option="story"]').hover();
  await expect(preview).toHaveClass(/is-ghost-preview/);
  await expect(preview).toHaveAttribute('data-vt-ghost-label', /Fantôme/);
  await expect(picker.locator('.vtb-tpl-card.is-ghost')).toHaveCount(1);
  await page.mouse.move(5, 5);
  await expect(preview).not.toHaveClass(/is-ghost-preview/);

  const original = await picker.locator('.vtb-tpl-card.is-selected').getAttribute('data-vt-pick-option');
  const target = original === 'story' ? 'viewer' : 'story';
  await picker.locator(`.vtb-tpl-card[data-vt-pick-option="${target}"]`).click();
  await expect(page.locator(`[data-vtb-event-when="${target}"]`)).toBeVisible();
  await expect(page.locator('.vtb-source-modal')).toHaveClass(/has-dirty/);
  await expect(page.locator('.vtb-source-foot-note')).toContainText('Republier');

  const items = page.locator('.vtb-blog-item');
  if (await items.count() > 1) {
    await items.nth(1).click();
    await expect(items.nth(1)).toHaveClass(/is-active/);
    await items.first().click();
    await expect(picker.locator('.vtb-tpl-card.is-selected')).toHaveAttribute('data-vt-pick-option', target);
  }

  const toggle = page.locator('[data-vtb-action="event-toggle-selection"]');
  if (await toggle.count() && (await toggle.textContent()).includes('Retirer')) {
    await toggle.click();
    const confirm = page.locator('#vtb-confirm-modal');
    await expect(confirm).toBeVisible();
    await expect(confirm.locator('.vtb-confirm-message')).toContainText('Retirer');
    await confirm.locator('.vtb-btn[data-vtb-action="confirm-no"]').click();
    await expect(confirm).toBeHidden();
    await toggle.click();
    await confirm.locator('.vtb-btn[data-vtb-action="confirm-yes"]').click();
    await expect(page.locator('.vtb-event-badges')).toContainText('Retrait prévu');
    await expect(toggle).toContainText('Annuler le retrait');
    await toggle.click();
    await expect(toggle).toContainText('Retirer de l’Agenda');
  }

  await page.locator('.vtb-source-head .vtb-modal-close').click();
  await expect(page.locator('[data-vtb-action="source-discard"]')).toBeVisible();
  await page.locator('[data-vtb-action="source-discard"]').click();
  await expect(page.locator('.vtb-source-modal')).toHaveCount(0);
  await expect(planRows.first()).toBeVisible();

  expect(errors).toEqual([]);
});

test('membre publié : bouton Republier la présentation', async ({ page }) => {
  const errors = collectErrors(page);
  await page.goto('/vitrine/admin/member?id=16');

  await expect(page.locator('.alert-success')).toContainText('Ce membre est publié');
  await expect(page.getByRole('button', { name: 'Republier la présentation', exact: true })).toBeVisible();

  expect(errors).toEqual([]);
});

test('constructeur de pages : barre allégée, inspecteur Membres et modes', async ({ page }) => {
  const errors = collectErrors(page);
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.goto('/vitrine/admin/edit?id=4');
  await expect(page.locator('.vtb-plan-block').first()).toBeVisible();
  await expect(page.locator('#vtb-publish-btn')).toBeHidden();
  await expect(page.locator('.vtb-title-ext')).toHaveCount(0);

  await page.goto('/vitrine/admin/edit?id=7');
  const block = page.locator('.vtb-plan-block').first();
  await expect(block).toBeVisible();

  await expect(page.locator('#vtb-page-slug')).toHaveCount(0);
  await expect(page.locator('.vtb-topbar .vtw-crumbs')).toContainText('Vitrine');
  await expect(page.locator('.vtb-topbar .vtw-crumbs')).not.toContainText('Pages');
  await expect(page.locator('.vtb-topbar .vtw-crumb.is-current')).toHaveText('Nos membres');
  expect(await page.locator('.vtb-topbar #vtb-page-title').evaluate((el) => el.tagName)).toBe('H1');
  expect(await page.locator('.vtb-topbar #vtb-page-title').evaluate((el) => window.getComputedStyle(el).fontSize)).toBe('12px');
  await expect(page.locator('.vtb-app .vtw-depth')).toHaveCount(0);
  await expect(page.locator('.vtb-plan-panel .vtb-panel-head')).toHaveCount(0);
  await expect(page.locator('.vtb-stage-toolbar')).not.toContainText('Aperçu de la page');
  await expect(page.locator('.vtb-st-title')).toHaveCount(0);
  await expect(page.locator('.vtb-mode-btn.is-active')).toHaveText(['Édition', 'Bureau']);
  await expect(page.locator('#vtb-desktop-scale')).toHaveText(/^1280 px · \d+ %$/);

  await page.locator('[data-vtb-mode="mobile"]').click();
  await expect(page.locator('.vtb-mode-btn.is-active')).toHaveText(['Édition', 'Mobile']);
  await expect(page.locator('#vtb-desktop-scale')).toBeHidden();
  await expect(page.frameLocator('#vtb-preview-frame').locator('body')).toHaveClass(/vt-builder-editing/);
  await expect(page.frameLocator('#vtb-preview-frame').locator('body')).toHaveClass(/vt-builder-format-mobile/);

  await page.locator('[data-vtb-mode="preview"]').click();
  await expect(page.locator('.vtb-mode-btn.is-active')).toHaveText(['Aperçu', 'Mobile']);
  await expect(page.frameLocator('#vtb-preview-frame').locator('body')).toHaveClass(/vt-builder-previewing/);

  await page.locator('[data-vtb-mode="desktop"]').click();
  await page.locator('[data-vtb-mode="edit"]').click();
  await expect(page.locator('.vtb-mode-btn.is-active')).toHaveText(['Édition', 'Bureau']);

  await block.click();
  await expect(page.locator('.vtb-insp-head')).toHaveCount(0);
  await expect(page.locator('.vtb-insp-sub')).toHaveCount(0);
  await expect(page.locator('#vtb-inspector .vtb-seg[aria-label="Largeur du bloc"] .vtb-seg-btn')).toHaveText(['Étroit', 'Normal', 'Large']);
  await expect(page.locator('#vtb-inspector [data-vtb-action="move-up"], #vtb-inspector [data-vtb-action="move-down"], #vtb-inspector [data-vtb-action="duplicate"], #vtb-inspector [data-vtb-action="delete"]')).toHaveCount(0);
  await expect(page.locator('#vtb-inspector .vtb-card-title')).toHaveText(['Contenu', 'Mise en page']);
  await expect(page.locator('#vtb-inspector details.vtb-help')).toHaveCount(0);

  // Actions de bloc dans le plan : sélectionnée (une seule section → Monter / Descendre inactifs)
  await expect(block.locator('.vtb-pb-actions')).toBeVisible();
  await expect(block.locator('.vtb-pb-actions [data-vtb-action]')).toHaveCount(4);
  await expect(block.locator('[data-vtb-action="move-up"]')).toBeDisabled();
  await expect(block.locator('[data-vtb-action="move-down"]')).toBeDisabled();
  await expect(block.locator('[data-vtb-action="duplicate"]')).toBeEnabled();
  await expect(block.locator('[data-vtb-action="delete"]')).toBeEnabled();

  expect(errors).toEqual([]);
});

test('constructeur de pages : Contenu unique, aperçu lecture seule et navigation verrouillée', async ({ page }) => {
  const errors = collectErrors(page);
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.goto('/vitrine/admin/edit?id=1');
  const blocks = page.locator('.vtb-plan-block');
  await expect(blocks).toHaveCount(2);
  const textBlock = blocks.filter({ has: page.locator('.vtb-type-text') }).first();
  const galleryBlock = blocks.filter({ has: page.locator('.vtb-type-gallery') }).first();
  await expect(page.locator('.vtb-title-ext')).toHaveCount(0);
  const previewReady = () => page.waitForFunction(() => {
    const f = document.querySelector('#vtb-preview-frame');
    return !!(f && f.contentDocument && f.contentDocument.body && f.contentDocument.body.classList.contains('vt-in-builder'));
  }, null, { timeout: 25_000 });
  await previewReady();

  // Navigation neutralisée dans l'aperçu (Édition)
  const frame = page.frameLocator('#vtb-preview-frame');
  const previewUrl = await page.locator('#vtb-preview-frame').evaluate((el) => el.contentWindow.location.href);
  expect(await frame.locator('.vt-site a[href]:not([href^="#"])').first().evaluate((el) => getComputedStyle(el).cursor)).not.toBe('not-allowed');
  await frame.locator('.vt-site a[href]:not([href^="#"])').first().click({ force: true });
  await page.waitForTimeout(400);
  await expect(page.locator('.vtb-toast')).toHaveCount(0);
  expect(await page.locator('#vtb-preview-frame').evaluate((el) => el.contentWindow.location.href)).toBe(previewUrl);

  // Bloc Texte : une seule carte Contenu (sans volet source), puis Mise en page, sans entête
  await textBlock.click();
  await expect(page.locator('.vtb-insp-head')).toHaveCount(0);
  await expect(page.locator('#vtb-inspector .vtb-card-title')).toHaveText(['Contenu', 'Mise en page']);
  await expect(page.locator('#vtb-inspector .vtb-source-link')).toHaveCount(0);
  expect(await page.locator('#vtb-inspector .vtb-field label').allInnerTexts()).toEqual([
    'Sur-titre', 'Titre', 'Texte', 'Bouton — libellé (optionnel)', 'Bouton — lien (optionnel)',
  ]);
  await expect(page.locator('#vtb-inspector .vtb-seg[aria-label="Largeur du bloc"] .vtb-seg-btn')).toHaveText(['Étroit', 'Normal', 'Large']);

  // Enregistrement automatique + indication discrète (valeur restaurée ensuite)
  const titleInput = page.locator('#vtb-inspector input[data-vtb-bind="content.title"]');
  const originalTitle = await titleInput.inputValue();
  await titleInput.fill(originalTitle + ' x');
  await expect(page.locator('#vtb-save-state')).toHaveText(/Enregistré · \d{2}:\d{2}/, { timeout: 20_000 });
  await previewReady();
  await page.locator('#vtb-inspector input[data-vtb-bind="content.title"]').fill(originalTitle);
  await expect(page.locator('#vtb-save-state')).toHaveText(/Enregistré · \d{2}:\d{2}/, { timeout: 20_000 });
  await previewReady();

  // Bloc Photos : Contenu fusionné (Titre, Sous-titre + Gérer les photos), Mise en page (gabarits), Réglages
  await galleryBlock.click();
  await expect(page.locator('#vtb-inspector .vtb-card-title')).toHaveText(['Contenu', 'Mise en page', 'Réglages']);
  const galleryMode = (await page.locator('#vtb-inspector .vtb-tpl-card.is-selected').first().getAttribute('data-vtb-template')) || 'masonry';
  const expectedSubtitle = galleryMode === 'editorial'
    ? ['Texte d’interlude', 'Inséré entre les photos (interlude éditorial).']
    : (galleryMode === 'text_image'
      ? ['Texte latéral', 'Affiché dans la colonne texte du gabarit Texte + images.']
      : ['Sous-titre', 'Affiché sous le titre de la section.']);
  expect((await page.locator('#vtb-inspector .vtb-field label').allInnerTexts()).slice(0, 2)).toEqual(['Titre de la section', expectedSubtitle[0]]);
  await expect(page.locator('#vtb-inspector .vtb-ctrl-hint').first()).toHaveText(expectedSubtitle[1]);
  await expect(page.locator('#vtb-inspector .vtb-source-link')).toContainText('Gérer les photos');
  await expect(page.locator('#vtb-inspector .vtb-seg[aria-label="Largeur du bloc"] .vtb-seg-btn')).toHaveText(['Étroit', 'Normal', 'Large']);
  await expect(page.locator('#vtb-inspector .vtb-tpl-card')).toHaveCount(16);
  await expect(page.locator('#vtb-inspector .w-frame')).toHaveCount(1);
  const frameRender = await page.evaluate(async () => {
    const boot = JSON.parse(document.querySelector('#vtb-bootstrap').textContent);
    const c = boot.containers.find((x) => x.type === 'gallery');
    async function render(options) {
      const params = new URLSearchParams();
      params.append(boot.csrf.name, boot.csrf.token);
      params.append('settings', JSON.stringify(Object.assign({}, c.settings, { display: 'text_image_frame', presentation_options: options })));
      params.append('content', JSON.stringify({ image_ids: c.content.image_ids, title: c.content.title, subtitle: c.content.subtitle }));
      const r = await fetch(boot.urls.previewContainer + '?id=' + c.id, { method: 'POST', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: params.toString() });
      const j = await r.json();
      const d = document.createElement('div');
      d.innerHTML = j.html || '';
      const g = d.querySelector('.vt-frame-gallery');
      return { frames: d.querySelectorAll('.vt-frame-gallery__frame').length, imgs: d.querySelectorAll('.vt-frame-gallery__frame img').length, cls: g ? g.className : '', scale: g ? g.getAttribute('data-frame-scale') : null, style: g ? g.getAttribute('style') : '' };
    }
    return {
      square: await render({ frame_ratio: 'square' }),
      auto: await render({ frame_ratio: 'auto', frame_scale: 55 }),
    };
  });
  expect(frameRender.square.frames).toBeGreaterThan(0);
  expect(frameRender.square.imgs).toBe(frameRender.square.frames);
  expect(frameRender.square.cls).toContain('vt-frame-gallery--square');
  expect(frameRender.square.scale).toBe('100');
  expect(frameRender.auto.frames).toBe(frameRender.square.frames);
  expect(frameRender.auto.cls).toContain('vt-frame-gallery--auto');
  expect(frameRender.auto.scale).toBe('55');
  expect(frameRender.auto.style).toContain('--vt-frame-scale: 0.55');

  // Aperçu = lecture seule
  await page.locator('[data-vtb-mode="preview"]').click();
  await expect(page.locator('#vtb-inspector')).toContainText('Repassez en Édition pour modifier cette section');
  await expect(page.locator('#vtb-inspector input, #vtb-inspector textarea, #vtb-inspector select')).toHaveCount(0);
  await expect(page.locator('.vtb-pb-actions')).toHaveCount(2);
  await expect(page.locator('.vtb-pb-actions').first()).toBeHidden();
  await expect(page.locator('.vtb-insert-slot').first()).toBeHidden();
  await expect(page.locator('.vtb-plan-foot')).toBeHidden();
  await expect(page.locator('#vtb-save-state')).toBeHidden();
  const previewUrl2 = await page.locator('#vtb-preview-frame').evaluate((el) => el.contentWindow.location.href);
  await frame.locator('.vt-site a[href]:not([href^="#"])').first().click({ force: true });
  await page.waitForTimeout(400);
  expect(await page.locator('#vtb-preview-frame').evaluate((el) => el.contentWindow.location.href)).toBe(previewUrl2);

  await page.locator('[data-vtb-mode="edit"]').click();
  await expect(page.locator('#vtb-inspector .vtb-card-title')).toHaveText(['Contenu', 'Mise en page', 'Réglages']);
  await expect(galleryBlock.locator('.vtb-pb-actions')).toBeVisible();

  expect(errors).toEqual([]);
});

test('constructeur de pages : actions de bloc dans le plan et réordonnancement', async ({ page }) => {
  const errors = collectErrors(page);
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.goto('/vitrine/admin/edit?id=1');
  const blocks = page.locator('.vtb-plan-block');
  await expect(blocks).toHaveCount(2);
  const orderBefore = await blocks.evaluateAll((els) => els.map((el) => el.getAttribute('data-vtb-id')));
  const movedId = orderBefore[0];

  // Bloc sélectionné : Monter inactif, Descendre actif.
  const first = blocks.first();
  await expect(first.locator('[data-vtb-action="move-up"]')).toBeDisabled();
  await expect(first.locator('[data-vtb-action="move-down"]')).toBeEnabled();
  // Les actions apparaissent aussi au survol d'un autre bloc sans le sélectionner.
  await blocks.nth(1).hover();
  await expect(blocks.nth(1).locator('.vtb-pb-actions')).toBeVisible();

  await first.locator('[data-vtb-action="move-down"]').click();
  await page.waitForFunction((expected) => {
    const cur = Array.from(document.querySelectorAll('.vtb-plan-block')).map((el) => el.getAttribute('data-vtb-id'));
    return cur.length === expected.length && cur.every((id, i) => id === expected[i]);
  }, [orderBefore[1], orderBefore[0]], { timeout: 20_000 });
  const moved = page.locator('.vtb-plan-block[data-vtb-id="' + movedId + '"]');
  await expect(moved).toHaveClass(/is-selected/);
  await expect(moved.locator('.vtb-pb-num')).toHaveText('02');
  // Monter redevient actif après le déplacement (ancien bug : bouton resté désactivé).
  await expect(moved.locator('[data-vtb-action="move-up"]')).toBeEnabled();
  await expect(moved.locator('[data-vtb-action="move-down"]')).toBeDisabled();

  // Remise en ordre initiale (données de développement inchangées).
  await moved.locator('[data-vtb-action="move-up"]').click();
  await page.waitForFunction((expected) => {
    const cur = Array.from(document.querySelectorAll('.vtb-plan-block')).map((el) => el.getAttribute('data-vtb-id'));
    return cur.length === expected.length && cur.every((id, i) => id === expected[i]);
  }, orderBefore, { timeout: 20_000 });
  await expect(blocks.first().locator('[data-vtb-action="move-up"]')).toBeDisabled();

  expect(errors).toEqual([]);
});

test('constructeur de pages : fiche membre ouverte en modale depuis l’index', async ({ page, context }) => {
  const errors = collectErrors(page);
  let popups = 0;
  context.on('page', (other) => { if (other !== page) popups += 1; });
  await page.setViewportSize({ width: 1440, height: 1000 });

  await page.goto('/vitrine/admin/edit?id=7');
  const row = page.locator('.vtb-plan-members .vtb-pm-row').filter({ hasText: 'Béatrice Baudet' });
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#vtb-member-modal')).toBeVisible();
  await expect(page.locator('#vtb-member-modal-title')).toHaveText('Béatrice Baudet');
  await expect(page.locator('#vtb-member-frame')).toHaveAttribute('src', /embed=1/);
  const modalBox = await page.locator('#vtb-member-modal .vtb-modal').boundingBox();
  expect(Math.round(modalBox.width)).toBeGreaterThanOrEqual(1300);
  const frame = page.frameLocator('#vtb-member-frame');
  await expect(frame.locator('.vt-admin')).toBeVisible({ timeout: 25_000 });
  await expect(frame.locator('[data-vt-member-return]')).toHaveCount(0);
  await expect(frame.locator('.vt-hub-tabs')).toHaveCount(0);

  await frame.locator('.vtw-tab', { hasText: 'Historique' }).click();
  const currentRow = frame.locator('.vt-version-row').first();
  await expect(currentRow).toBeVisible();
  await expect(currentRow.locator('.vt-version-summary')).toHaveText(/\d+ série.*photo/);
  await expect(currentRow.locator('.badge')).toHaveText('Actuelle');
  await expect(currentRow.locator('.vt-version-actions')).toHaveCount(0);
  await expect(currentRow.locator('a, button, form')).toHaveCount(0);

  const olderRow = frame.locator('.vt-version-row').nth(1);
  await expect(olderRow).toBeVisible();
  await expect(olderRow.locator('.badge')).toHaveCount(0);
  await expect(olderRow.locator('a', { hasText: 'Voir cette version' })).toBeVisible();
  await expect(olderRow.locator('button', { hasText: 'Restaurer' })).toBeVisible();
  await olderRow.locator('a', { hasText: 'Voir cette version' }).click();
  await expect(frame.locator('.vt-admin-member-preview .vt-member-block')).toBeVisible({ timeout: 25_000 });
  const versionUrl = await page.locator('#vtb-member-frame').evaluate((el) => el.contentWindow.location.pathname + el.contentWindow.location.search);
  expect(versionUrl).toContain('/vitrine/admin/member-presentation');
  expect(versionUrl).toContain('embed=1');
  await expect(frame.locator('button', { hasText: 'Restaurer cette version' })).toBeVisible();
  await frame.locator('.vtw-preview-actions a', { hasText: 'Retour à la fiche' }).click();
  await expect(frame.locator('.vtw-settings')).toBeVisible({ timeout: 25_000 });
  await frame.locator('.vtw-tab', { hasText: 'Historique' }).click();
  await expect(frame.locator('.vt-version-list')).toBeVisible();

  await frame.locator('.vtw-tab', { hasText: 'Séries' }).click();
  await frame.locator('.vtw-series-row a', { hasText: 'Modifier' }).first().click();
  await expect(frame.locator('.vtw-series')).toBeVisible({ timeout: 25_000 });
  await expect(frame.locator('.vtw-settings .vt-series-presentation .vtb-tpl-card')).toHaveCount(16, { timeout: 25_000 });
  const frameUrl = await page.locator('#vtb-member-frame').evaluate((el) => el.contentWindow.location.pathname + el.contentWindow.location.search);
  expect(frameUrl).toContain('/vitrine/admin/member-series');
  expect(frameUrl).toContain('embed=1');

  const card = frame.locator('.vtw-settings .vtb-tpl-card').nth(1);
  await card.hover();
  const preview = frame.locator('.vtw-series-preview-slot [data-vt-composer-preview]');
  await expect(preview).toHaveClass(/is-ghost-preview/);
  const previewBox = await preview.boundingBox();
  const frameBox = await page.locator('#vtb-member-frame').boundingBox();
  expect(previewBox.y).toBeLessThan(frameBox.y + frameBox.height - 200);

  await frame.locator('body').press('Escape');
  await expect(page.locator('#vtb-member-modal')).toBeHidden();
  await expect(page.locator('.vtb-plan-block')).toHaveCount(1);

  await row.click();
  await expect(page.locator('#vtb-member-modal')).toBeVisible();
  await page.locator('#vtb-member-modal .vtb-modal-close').click();
  await expect(page.locator('#vtb-member-modal')).toBeHidden();
  expect(popups).toBe(0);
  expect(errors).toEqual([]);
});

test('constructeur Galerie : mise en page et sélection des photos', async ({ page }) => {
  const errors = collectErrors(page);
  await page.goto('/vitrine/admin/edit?id=1');
  await expect(page.locator('.vtb-plan-block')).toHaveCount(2);
  await page.locator('.vtb-plan-block').filter({ has: page.locator('.vtb-type-gallery') }).first().click();
  await expect(page.locator('#vtb-inspector')).toContainText('Mise en page');
  await expect(page.locator('#vtb-inspector .vtb-tpl-card')).toHaveCount(16);
  await expect(page.locator('#vtb-inspector .w-frame')).toHaveCount(1);
  const frameRender = await page.evaluate(async () => {
    const boot = JSON.parse(document.querySelector('#vtb-bootstrap').textContent);
    const c = boot.containers.find((x) => x.type === 'gallery');
    const params = new URLSearchParams();
    params.append(boot.csrf.name, boot.csrf.token);
    params.append('settings', JSON.stringify(Object.assign({}, c.settings, { display: 'text_image_frame', presentation_options: { frame_ratio: 'square' } })));
    params.append('content', JSON.stringify({ image_ids: c.content.image_ids, title: c.content.title, subtitle: c.content.subtitle }));
    const r = await fetch(boot.urls.previewContainer + '?id=' + c.id, { method: 'POST', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: params.toString() });
    const j = await r.json();
    const d = document.createElement('div'); d.innerHTML = j.html || '';
    return { frames: d.querySelectorAll('.vt-frame-gallery__frame').length, ratio: !!d.querySelector('.vt-frame-gallery--square'), imgs: d.querySelectorAll('.vt-frame-gallery__frame img').length };
  });
  expect(frameRender.frames).toBeGreaterThan(0);
  expect(frameRender.ratio).toBe(true);
  expect(frameRender.imgs).toBe(frameRender.frames);
  await expect(page.locator('#vtb-inspector .vtb-source-link')).toContainText('Gérer les photos');

  await page.locator('#vtb-inspector .vtb-source-link').click();
  await expect(page.locator('.vtb-source-modal')).toBeVisible();
  await expect(page.locator('.vtw-photos')).toBeVisible();
  await expect(page.locator('.vtw-photos .vtw-preview')).toBeVisible();
  await expect(page.locator('[data-vtb-gallery-source-preview] img').first()).toBeAttached({ timeout: 20_000 });
  const selectedPhotos = page.locator('.vtb-src-selected-list .vtb-src-photo-row');
  await expect(selectedPhotos.first()).toBeVisible();
  expect(await selectedPhotos.count()).toBeGreaterThan(0);

  expect(errors).toEqual([]);
});

test('édition de post : case Article Vitrine, confirmation annulée et rejeu Pjax', async ({ page }) => {
  const errors = collectErrors(page);
  await page.goto('/s/galerie-test/');

  const editLink = page.locator('.stream-entry-edit-link[data-action-url*="/post/post/edit?id="]').first();
  await editLink.waitFor({ state: 'attached', timeout: 20_000 });
  await editLink.evaluate((element) => element.click());

  const field = page.locator('[data-vt-post-vitrine-edit]').first();
  await expect(field).toBeVisible();
  const checkbox = field.locator('[data-vt-post-edit-tag]');
  const initialState = await checkbox.isChecked();

  await checkbox.click();
  const dialog = page.locator('dialog.vt-confirm-dialog');
  await expect(dialog).toBeVisible();
  await expect(dialog.locator('.vt-confirm-dialog__title')).toContainText('Vitrine');
  await dialog.getByRole('button', { name: 'Annuler', exact: true }).click();
  await expect(dialog).toHaveCount(0);
  expect(await checkbox.isChecked()).toBe(initialState);

  await page.evaluate(() => {
    if (window.jQuery) {
      window.jQuery(document).trigger('pjax:success');
    }
  });
  expect(await page.evaluate(() => window.vtPjaxBound === true)).toBe(true);
  expect(await hasHorizontalOverflow(page)).toBe(false);
  expect(errors).toEqual([]);
});

test('constructeur de pages : aperçu déplafonné et mode Bureau à l’échelle', async ({ page }) => {
  const errors = collectErrors(page);
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.goto('/vitrine/admin/edit?id=1');
  await expect(page.locator('#vtb-preview-shell')).toBeVisible();
  await page.waitForFunction(() => {
    const frame = document.querySelector('#vtb-preview-frame');
    return !!(frame && frame.contentDocument && frame.contentDocument.body
      && frame.contentDocument.body.classList.contains('vt-in-builder'));
  }, null, { timeout: 25_000 });
  await page.waitForTimeout(400);

  const edit = await page.evaluate(() => {
    const shell = document.querySelector('#vtb-preview-shell');
    return {
      width: Math.round(shell.getBoundingClientRect().width),
      maxWidth: window.getComputedStyle(shell).maxWidth,
    };
  });
  expect(edit.width).toBeGreaterThan(760);
  expect(edit.maxWidth).toBe('none');

  await page.locator('[data-vtb-mode="desktop"]').click();
  await expect(page.locator('#vtb-desktop-scale')).toHaveText(/^1280 px · \d+ %$/);
  await expect(page.frameLocator('#vtb-preview-frame').locator('body')).toHaveClass(/vt-builder-format-desktop/);
  await expect(page.frameLocator('#vtb-preview-frame').locator('body')).toHaveClass(/vt-builder-editing/);
  const desktop = await page.evaluate(() => ({
    frameWidth: document.querySelector('#vtb-preview-frame').contentWindow.innerWidth,
    transform: document.querySelector('#vtb-preview-shell').style.transform,
    wrapWidth: Math.round(document.querySelector('#vtb-preview-wrap').getBoundingClientRect().width),
    stageWidth: Math.round(document.querySelector('.vtb-stage-scroll').getBoundingClientRect().width),
  }));
  expect(desktop.frameWidth).toBeGreaterThanOrEqual(1270);
  expect(desktop.transform).toMatch(/^scale\(/);
  expect(desktop.wrapWidth).toBeLessThanOrEqual(desktop.stageWidth);

  const previewFit = () => page.evaluate(() => {
    const scroll = document.querySelector('.vtb-stage-scroll');
    const wrap = document.querySelector('#vtb-preview-wrap');
    const cs = window.getComputedStyle(scroll);
    const expected = scroll.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom);
    return { wrap: Math.round(wrap.getBoundingClientRect().height), expected: Math.round(expected) };
  });
  const fitBefore = await previewFit();
  expect(Math.abs(fitBefore.wrap - fitBefore.expected)).toBeLessThanOrEqual(1);
  await page.evaluate(() => { document.querySelector('#vtb-app').style.height = '760px'; });
  await expect.poll(async () => {
    const fit = await previewFit();
    return Math.abs(fit.wrap - fit.expected);
  }).toBeLessThanOrEqual(1);
  await page.evaluate(() => { document.querySelector('#vtb-app').style.height = ''; });

  await page.locator('[data-vtb-mode="mobile"]').click();
  await page.waitForTimeout(250);
  expect(await page.locator('#vtb-preview-shell').evaluate((el) => Math.round(el.getBoundingClientRect().width))).toBe(390);
  await expect(page.locator('#vtb-desktop-scale')).toBeHidden();

  expect(errors).toEqual([]);
});

test('constructeur de pages : options avancées retirées partout', async ({ page }) => {
  const errors = collectErrors(page);

  await page.goto('/vitrine/admin/edit?id=4');
  await expect(page.locator('.vtb-plan-block')).toHaveCount(2);
  await expect(page.locator('#vtb-inspector')).not.toContainText('Options avancées');
  await page.locator('.vtb-plan-block').nth(1).click();
  await expect(page.locator('#vtb-inspector')).toContainText('Contenu');
  await expect(page.locator('#vtb-inspector')).not.toContainText('Options avancées');
  await expect(page.locator('#vtb-inspector .vtb-adv-card')).toHaveCount(0);
  await expect(page.locator('#vtb-inspector')).toContainText('Titre de la section');
  await expect(page.locator('#vtb-inspector')).toContainText('Texte latéral');

  await page.goto('/vitrine/admin/edit?id=3');
  await expect(page.locator('.vtb-plan-block')).toHaveCount(1);
  await expect(page.locator('#vtb-inspector')).toContainText('Contenu');
  await expect(page.locator('#vtb-inspector')).not.toContainText('Options avancées');
  await expect(page.locator('#vtb-inspector .vtb-adv-card')).toHaveCount(0);
  await expect(page.locator('#vtb-inspector .vtb-source-link')).toContainText('Gérer les événements');

  expect(errors).toEqual([]);
});

test('constructeur de pages : conformité HumHub, base 14 px et sans blocs Aide', async ({ page }) => {
  const errors = collectErrors(page);
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.goto('/vitrine/admin/edit?id=2');
  await expect(page.locator('.vtb-plan-block').first()).toBeVisible();

  const style = await page.evaluate(() => {
    const app = document.querySelector('#vtb-app');
    const cs = window.getComputedStyle(app);
    const small = [];
    app.querySelectorAll('*').forEach((el) => {
      if (!el.childNodes.length) return;
      const hasText = [...el.childNodes].some((node) => node.nodeType === 3 && node.textContent.trim().length > 0);
      if (!hasText) return;
      const rect = el.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      if (parseFloat(window.getComputedStyle(el).fontSize) < 12) {
        small.push(el.textContent.trim().slice(0, 30));
      }
    });
    return {
      fontSize: cs.fontSize,
      accent: cs.getPropertyValue('--vtb-gold').trim(),
      primary: cs.getPropertyValue('--bs-primary').trim(),
      small,
    };
  });
  expect(style.fontSize).toBe('14px');
  expect(style.primary).not.toBe('');
  expect(style.accent).toBe(style.primary);
  expect(style.small).toEqual([]);

  await expect(page.locator('#vtb-inspector details.vtb-help')).toHaveCount(0);
  await expect(page.locator('#vtb-app details.vtb-help')).toHaveCount(0);
  await expect(page.locator('#vtb-app').getByText('Aide', { exact: true })).toHaveCount(0);

  expect(errors).toEqual([]);
});

test('constructeur série membre : sélecteur de présentation et aperçu fantôme', async ({ page }) => {
  const errors = collectErrors(page);
  await page.goto('/vitrine/admin/member-series?id=1&series=1');
  const picker = page.locator('.vt-series-presentation .vt-picker');
  await expect(picker).toBeVisible();
  await expect(picker.locator('.vtb-tpl-card')).toHaveCount(16);
  await expect(picker.locator('.w-ti .w-frame')).toHaveCount(1);
  const frameRatioOptions = page.locator('select[id$="-frame-ratio"]').first().locator('option');
  await expect(frameRatioOptions).toHaveText(['Auto (format de l’image)', 'Paysage 4:3', 'Carré 1:1', 'Portrait 3:4']);
  const frameScaleOptions = page.locator('select[id$="-frame-scale"]').first().locator('option');
  await expect(frameScaleOptions).toHaveText(['100 %', '85 %', '70 %', '55 %', '40 %', '30 %']);
  const selected = picker.locator('.vtb-tpl-card.is-selected');
  await expect(selected).toHaveCount(1);
  const original = await selected.getAttribute('data-vt-series-option');
  const preview = page.locator('[data-vt-composer-preview]');

  await picker.locator('.vtb-tpl-card[data-vt-series-option="polaroid"]').hover();
  await expect(picker.locator('.vtb-tpl-card.is-ghost')).toHaveCount(1);
  await expect(preview).toHaveClass(/is-ghost-preview/);
  await expect(preview).toHaveAttribute('data-vt-ghost-label', 'Fantôme');
  await page.mouse.move(5, 5);
  await expect(preview).not.toHaveClass(/is-ghost-preview/);
  await expect(picker.locator('.vtb-tpl-card.is-selected')).toHaveAttribute('data-vt-series-option', original);

  expect(errors).toEqual([]);
});

test('constructeur de pages Journal : plan sans doublon et deux niveaux dans le volet gauche', async ({ page }) => {
  const errors = collectErrors(page);
  await page.setViewportSize({ width: 1500, height: 1000 });
  await page.goto('/vitrine/admin/edit?id=2');

  await expect(page.locator('.vtb-plan-journal')).toBeVisible();
  await expect(page.locator('.vtb-jm-featured-label')).toHaveText('★ La Une');
  const planNames = page.locator('.vtb-plan-journal .vtb-jm-name');
  const planTitles = await planNames.allInnerTexts();
  expect(planTitles.length).toBeGreaterThan(1);
  expect(planTitles.length).toBe(new Set(planTitles).size); // un seul titre par article dans le plan
  await expect(page.locator('.vtb-jm-count')).toHaveText(String(planTitles.length - 1)); // groupe = autres articles
  await expect(page.locator('.vtb-plan-journal .vtb-jm-level-row, .vtb-plan-journal .vtb-jm-levels')).toHaveCount(0);
  const featuredTitle = planTitles[0];
  const otherTitle = planTitles[1];
  const featuredRow = page.locator('.vtb-jm-featured .vtb-jm-row--featured');
  const otherRow = page.locator('.vtb-plan-journal .vtb-jm-body .vtb-jm-row').first();
  await expect(featuredRow).toContainText(featuredTitle);
  await expect(otherRow).toContainText(otherTitle);
  await expect(page.locator('#vtb-inspector')).toContainText('Contenu');
  await expect(page.locator('#vtb-inspector')).not.toContainText('Options avancées');
  await expect(page.locator('#vtb-inspector .vtb-source-link')).toContainText('Gérer les articles');

  // ---- Article en Une : ouverture par le plan, niveau Principal (encart Une) ----
  await featuredRow.click();
  await expect(page.locator('.vtb-source-modal')).toBeVisible();
  const modalRectBefore = await page.locator('.vtb-source-modal').evaluate((el) => {
    const rect = el.getBoundingClientRect();
    return { x: Math.round(rect.x), width: Math.round(rect.width), height: Math.round(rect.height) };
  });
  expect(modalRectBefore.width).toBe(1440);
  expect(modalRectBefore.height).toBeGreaterThanOrEqual(850);

  // Modale à 3 zones : liste des articles à gauche, aperçu central, gabarits à droite
  const list = page.locator('.vtb-source-modal .vtw-list');
  const picker = page.locator('.vtb-source-modal [data-vt-picker-root]');
  const preview = page.locator('[data-vtb-blog-preview]');
  await expect(list).toBeVisible();
  await expect(picker).toBeVisible();
  await expect(page.locator('.vtb-source-modal .vtb-blog-item')).toHaveCount(planTitles.length);
  await expect(page.locator('.vtb-source-modal .vtb-blog-level')).toHaveCount(planTitles.length * 2);
  await expect(page.locator('.vtb-blog-placement, .vtb-blog-placement-btn')).toHaveCount(0);
  await expect(page.locator('.vtb-blog-item-une')).toHaveText('★ La Une');
  await expect(page.locator('.vtb-blog-detail-title')).toHaveText(featuredTitle);
  await expect(page.locator('.vtb-blog-detail-actions')).toContainText('Voir la page article');
  await expect(page.locator('.vtb-blog-detail-actions')).toContainText('Voir dans le fil');
  await expect(page.locator('.vtw-preview-label')).toHaveText('Aperçu principal — encart Une');
  await expect(page.locator('.vtb-blog-section-title', { hasText: 'Gabarit principal' })).toBeVisible();
  await expect(picker.locator('.vtb-tpl-card')).toHaveCount(17);
  await expect(picker.locator('.vtb-tpl-card.is-selected .vtb-tpl-name')).toHaveText('Classique (encart vedette)');
  await expect(picker.locator('.vtb-tpl-card.is-selected .w-event-classic')).toHaveCount(1);
  await expect(preview).not.toContainText('Chargement', { timeout: 20_000 });
  await expect(preview).not.toContainText('Mise à jour', { timeout: 20_000 });
  await expect(preview.locator('.vt-blog-featured')).toBeVisible();
  await expect(preview.locator('.vt-blog-featured-custom')).toHaveCount(0);
  expect((await preview.innerHTML()).length).toBeGreaterThan(200);

  // Aperçu fantôme du gabarit cadré dans l'encart Une (sans enregistrement)
  await picker.locator('.vtb-tpl-card[data-vt-pick-option="text_image_frame"]').hover();
  await expect(preview).toHaveClass(/is-ghost-preview/);
  await expect(preview.locator('.vt-blog-featured-custom .vt-frame-gallery')).toHaveCount(1);
  await page.mouse.move(5, 5);
  await expect(preview).not.toHaveClass(/is-ghost-preview/);
  await expect(preview.locator('.vt-blog-featured-custom')).toHaveCount(0);
  await expect(preview.locator('.vt-blog-featured')).toBeVisible();

  const modalRectAfter = await page.locator('.vtb-source-modal').evaluate((el) => {
    const rect = el.getBoundingClientRect();
    return { x: Math.round(rect.x), width: Math.round(rect.width), height: Math.round(rect.height) };
  });
  expect(modalRectAfter).toEqual(modalRectBefore);

  // ---- Bascule Détail dans le volet gauche pour le même article ----
  const featuredItem = page.locator('.vtb-source-modal .vtb-blog-item', { hasText: featuredTitle });
  await featuredItem.locator('.vtb-blog-level[data-vtb-level="detail"]').click();
  await expect(featuredItem.locator('.vtb-blog-level[data-vtb-level="detail"]')).toHaveClass(/is-active/);
  await expect(featuredItem).toHaveClass(/is-active/);
  await expect(page.locator('.vtb-blog-detail-title')).toHaveText(featuredTitle);
  await expect(page.locator('.vtw-preview-label')).toHaveText('Aperçu de la page de l’article');
  await expect(page.locator('.vtb-blog-section-title', { hasText: 'Gabarit du détail' })).toBeVisible();
  await expect(picker).toBeVisible();
  await expect(picker.locator('.vtb-tpl-card')).toHaveCount(17);
  await expect(picker.locator('.vtb-tpl-card.is-selected .vtb-tpl-name')).toHaveText('Texte + images cadrées');
  await expect(picker.locator('.w-blog-classic')).toHaveCount(1);
  await expect(picker.locator('.vtb-tpl-card.is-selected')).toHaveCount(1);
  await expect(preview).not.toContainText('Chargement', { timeout: 20_000 });
  await expect(preview).not.toContainText('Mise à jour', { timeout: 20_000 });
  expect((await preview.innerHTML()).length).toBeGreaterThan(200);
  await expect(page.locator('#vtb-blog-frame-ratio option')).toHaveText(['Auto (format de l’image)', 'Paysage 4:3', 'Carré 1:1', 'Portrait 3:4']);
  await expect(page.locator('#vtb-blog-frame-scale option')).toHaveText(['100 %', '85 %', '70 %', '55 %', '40 %', '30 %']);

  // Source de l'article : éditeur HumHub dans une iframe du constructeur
  await page.locator('[data-vtb-action="blog-edit-source"]').click();
  await expect(page.locator('#vtb-blog-source-modal')).toBeVisible();
  const sourceFrame = page.frameLocator('#vtb-blog-source-frame');
  await expect(sourceFrame.locator('.vt-article-source form')).toBeVisible({ timeout: 25_000 });
  await expect(sourceFrame.locator('[contenteditable="true"]').first()).toBeVisible();
  await sourceFrame.locator('[data-vt-article-source-close]').click();
  await expect(page.locator('#vtb-blog-source-modal')).toBeHidden();

  await picker.locator('.vtb-tpl-card[data-vt-pick-option="editorial"]').hover();
  await expect(preview).toHaveClass(/is-ghost-preview/);
  await expect(preview).toHaveAttribute('data-vt-ghost-label', /Fantôme/);
  await expect(picker.locator('.vtb-tpl-card.is-ghost')).toHaveCount(1);
  await page.mouse.move(5, 5);
  await expect(preview).not.toHaveClass(/is-ghost-preview/);

  // ---- Article hors Une : niveaux Principal (carte du Journal) et Détail ----
  const otherItem = page.locator('.vtb-source-modal .vtb-blog-item', { hasText: otherTitle });
  await otherItem.locator('.vtb-blog-level[data-vtb-level="principal"]').click();
  await expect(otherItem).toHaveClass(/is-active/);
  await expect(otherItem.locator('.vtb-blog-level[data-vtb-level="principal"]')).toHaveClass(/is-active/);
  await expect(page.locator('.vtb-blog-detail-title')).toHaveText(otherTitle);
  await expect(page.locator('.vtw-preview-label')).toHaveText('Aperçu principal — carte du Journal');
  await expect(page.locator('.vtb-blog-section-title', { hasText: 'Gabarit principal' })).toBeVisible();
  await expect(picker.locator('.vtb-tpl-card')).toHaveCount(17);
  await expect(picker.locator('.vtb-tpl-card.is-selected .vtb-tpl-name')).toHaveText('Classique (carte du Journal)');
  await expect(picker.locator('.vtb-tpl-card.is-selected .w-blog-card')).toHaveCount(1);
  await expect(preview).not.toContainText('Chargement', { timeout: 20_000 });
  await expect(preview.locator('.vt-blog-card')).toBeVisible();
  await expect(preview.locator('.vt-blog-card--custom')).toHaveCount(0);
  await picker.locator('.vtb-tpl-card[data-vt-pick-option="text_image_frame"]').hover();
  await expect(preview).toHaveClass(/is-ghost-preview/);
  await expect(preview.locator('.vt-blog-card--custom .vt-frame-gallery')).toHaveCount(1);
  await page.mouse.move(5, 5);
  await expect(preview.locator('.vt-blog-card--custom')).toHaveCount(0);

  // Modification non enregistrée : point sur la carte article puis abandon
  const original = await picker.locator('.vtb-tpl-card.is-selected').getAttribute('data-vt-pick-option');
  const target = original === 'story' ? 'viewer' : 'story';
  await picker.locator(`.vtb-tpl-card[data-vt-pick-option="${target}"]`).click();
  await expect(page.locator(`[data-vtb-blog-when="${target}"]`)).toBeVisible();
  await expect(page.locator('.vtb-source-modal')).toHaveClass(/has-dirty/);
  await expect(otherItem.locator('.vtb-blog-item-dot')).toBeVisible();
  await expect(page.locator('.vtb-source-foot-note')).toContainText('1 article modifié');
  await page.locator('.vtb-source-head .vtb-modal-close').click();
  await expect(page.locator('[data-vtb-action="source-discard"]')).toBeVisible();
  await page.locator('[data-vtb-action="source-discard"]').click();
  await expect(page.locator('.vtb-source-modal')).toHaveCount(0);
  await expect(otherRow).toBeVisible();

  // ---- Ouverture directe d'un article du groupe depuis le plan : niveau Détail ----
  await otherRow.click();
  await expect(page.locator('.vtb-source-modal')).toBeVisible();
  await expect(page.locator('.vtb-blog-detail-title')).toHaveText(otherTitle);
  await expect(page.locator('.vtw-preview-label')).toHaveText('Aperçu de la page de l’article');
  await expect(page.locator('[data-vtb-blog-preview] .vt-article')).toHaveCount(1);
  await expect(page.locator('.vtb-blog-item.is-active .vtb-blog-level[data-vtb-level="detail"]')).toHaveClass(/is-active/);
  await page.locator('.vtb-source-head .vtb-modal-close').click();
  await expect(page.locator('.vtb-source-modal')).toHaveCount(0);

  expect(errors).toEqual([]);
});
