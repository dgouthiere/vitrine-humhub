const { test, expect } = require('@playwright/test');
const {
  collectErrors,
  hasHorizontalOverflow,
  expectPresentationAligned,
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

test('constructeur Journal : panneau, alignement, confirmation et modal source', async ({ page }) => {
  const errors = collectErrors(page);
  await page.goto('/vitrine/admin/container?id=19');

  const rows = page.locator('[data-vt-post-row]');
  await expect(rows.first()).toBeVisible();
  expect(await page.evaluate(() => [...document.scripts].some((script) => /vitrine-composer\.js/.test(script.src)))).toBe(false);
  const rowCount = await rows.count();
  expect(rowCount).toBeGreaterThan(0);

  const firstRow = rows.first();
  await firstRow.getByRole('button', { name: 'Modifier', exact: true }).click();
  await expect(firstRow.locator('.vt-post-row__details')).toBeVisible();
  await expectPresentationAligned(firstRow);

  await firstRow.locator('[data-vt-post-untag]').click();
  const confirmDialog = page.locator('dialog.vt-confirm-dialog');
  await expect(confirmDialog).toBeVisible();
  await expect(confirmDialog.locator('.vt-confirm-dialog__title')).toContainText('Retirer de la Vitrine');
  await confirmDialog.getByRole('button', { name: 'Annuler', exact: true }).click();
  await expect(confirmDialog).toHaveCount(0);
  await expect(rows).toHaveCount(rowCount);

  await firstRow.getByRole('button', { name: 'Ouvrir dans le fil', exact: true }).click();
  const sourceModal = page.locator('dialog.vt-source-modal');
  await expect(sourceModal).toBeVisible();
  await sourceModal.getByRole('button', { name: 'Fermer', exact: true }).click();
  await expect(sourceModal).toHaveCount(0);

  expect(await hasHorizontalOverflow(page)).toBe(false);
  expect(errors).toEqual([]);
});

test('constructeur Événements : panneau et alignement Présentation', async ({ page }) => {
  const errors = collectErrors(page);
  await page.goto('/vitrine/admin/container?id=6');

  const rows = page.locator('[data-vt-event-history-row]');
  await expect(rows.first()).toBeVisible();
  expect(await rows.count()).toBeGreaterThan(0);

  const firstRow = rows.first();
  await firstRow.getByRole('button', { name: 'Modifier', exact: true }).click();
  await expect(firstRow.locator('.vt-event-history-row__details')).toBeVisible();
  await expectPresentationAligned(firstRow);

  expect(errors).toEqual([]);
});

test('membre publié : bouton Republier la présentation', async ({ page }) => {
  const errors = collectErrors(page);
  await page.goto('/vitrine/admin/member?id=16');

  await expect(page.locator('.alert-success')).toContainText('Ce membre est publié');
  await expect(page.getByRole('button', { name: 'Republier la présentation', exact: true })).toBeVisible();

  expect(errors).toEqual([]);
});

test('constructeur Galerie : alignement Présentation et composeur initialisé', async ({ page }) => {
  const errors = collectErrors(page);
  await page.goto('/vitrine/admin/container?id=2');

  await expect(page.locator('.vt-presentation-row select').first()).toBeVisible();
  await expectPresentationAligned(page);

  const composer = page.locator('[data-vt-photo-composer]');
  await expect(composer).toHaveCount(1);
  await expect(composer).toHaveAttribute('data-vt-composer-initialized', '1');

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
