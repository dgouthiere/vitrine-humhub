const { test, expect } = require('@playwright/test');
const { collectErrors } = require('./helpers');

const writesEnabled = process.env.VITRINE_E2E_WRITES === '1';

test.describe('Écritures (base de test isolée uniquement)', () => {
  test.skip(!writesEnabled, 'Définir VITRINE_E2E_WRITES=1 sur une base de test isolée.');

  test('bascule Article Vitrine puis restaure l’état initial', async ({ page }) => {
    const postId = process.env.VITRINE_E2E_WRITE_POST_ID || '';
    test.skip(postId === '', 'Définir VITRINE_E2E_WRITE_POST_ID (post éligible de la base de test).');

    const feedUrl = process.env.VITRINE_E2E_FEED_URL || '/s/galerie-test/';
    const errors = collectErrors(page);
    await page.goto(feedUrl);

    const editLink = page.locator(`.stream-entry-edit-link[data-action-url*="/post/post/edit?id=${postId}"]`).first();
    await editLink.waitFor({ state: 'attached', timeout: 20_000 });
    await editLink.evaluate((element) => element.click());

    const field = page.locator('[data-vt-post-vitrine-edit]').first();
    await expect(field).toBeVisible();

    const checkbox = field.locator('[data-vt-post-edit-tag]');
    const initial = await checkbox.isChecked();

    await checkbox.click();
    let dialog = page.locator('dialog.vt-confirm-dialog');
    await expect(dialog).toBeVisible();
    await dialog.getByRole('button', { name: initial ? 'Retirer' : 'Publier', exact: true }).click();
    await expect(field.locator('[data-vt-post-edit-tag]')).toBeChecked({ checked: !initial });
    await expect(field.locator('[data-vt-post-edit-feedback]')).toHaveText('');

    // Restore initial state.
    await field.locator('[data-vt-post-edit-tag]').click();
    dialog = page.locator('dialog.vt-confirm-dialog');
    await expect(dialog).toBeVisible();
    await dialog.getByRole('button', { name: initial ? 'Publier' : 'Retirer', exact: true }).click();
    await expect(field.locator('[data-vt-post-edit-tag]')).toBeChecked({ checked: initial });
    await expect(field.locator('[data-vt-post-edit-feedback]')).toHaveText('');

    expect(errors).toEqual([]);
  });
});
