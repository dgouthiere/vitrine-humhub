const { test, expect } = require('@playwright/test');
const { collectErrors } = require('./helpers');

const writesEnabled = process.env.VITRINE_E2E_WRITES === '1';

async function readBuilderBootstrap(page) {
  return page.evaluate(() => {
    const el = document.querySelector('#vtb-bootstrap');
    return el ? JSON.parse(el.textContent) : null;
  });
}

async function postBuilderForm(page, url, csrf, pairs) {
  const params = new URLSearchParams();
  for (const [key, value] of pairs) {
    params.append(key, String(value));
  }
  params.append(csrf.name, csrf.token);

  const absoluteUrl = new URL(url, page.url()).toString();
  const response = await page.request.post(absoluteUrl, {
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
      'X-Requested-With': 'XMLHttpRequest',
      'Accept': 'application/json',
    },
    data: params.toString(),
  });

  expect(response.ok(), `POST ${absoluteUrl} a échoué (${response.status()})`).toBeTruthy();
  const payload = await response.json();
  expect(payload.success, payload.message || `POST ${absoluteUrl} refusé`).toBeTruthy();
  return payload;
}

async function restoreTextContainer(page, boot, container) {
  const content = container.content || {};
  const settings = container.settings || {};
  const pairs = [
    ['eyebrow', content.eyebrow || ''],
    ['title', content.title || ''],
    ['body', content.body || ''],
    ['button_label', content.button_label || ''],
    ['button_url', content.button_url || ''],
    ['width', settings.width || 'normal'],
    ['align', settings.align || 'left'],
  ];

  return postBuilderForm(page, boot.urls.save + '?id=' + container.id, boot.csrf, pairs);
}

async function restoreContainerOrder(page, boot) {
  const pairs = (boot.containers || []).map((container) => ['order[]', container.id]);
  return postBuilderForm(page, boot.urls.reorder, boot.csrf, pairs);
}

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

    let confirm = page.locator('#globalModalConfirm');
    await checkbox.click();
    await expect(confirm).toBeVisible();
    await confirm.locator('[data-modal-confirm]').click();
    await expect(confirm).toBeHidden();
    await expect(field.locator('[data-vt-post-edit-tag]')).toBeChecked({ checked: !initial });
    await expect(field.locator('[data-vt-post-edit-feedback]')).toHaveText('');

    // Restore initial state.
    await field.locator('[data-vt-post-edit-tag]').click();
    confirm = page.locator('#globalModalConfirm');
    await expect(confirm).toBeVisible();
    await confirm.locator('[data-modal-confirm]').click();
    await expect(confirm).toBeHidden();
    await expect(field.locator('[data-vt-post-edit-tag]')).toBeChecked({ checked: initial });
    await expect(field.locator('[data-vt-post-edit-feedback]')).toHaveText('');

    expect(errors).toEqual([]);
  });

  test('constructeur : autosave du titre d’une section puis restauration', async ({ page }) => {
    const errors = collectErrors(page);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto('/vitrine/admin/edit?id=1');

    const textBlock = page.locator('.vtb-plan-block').filter({ has: page.locator('.vtb-type-text') }).first();
    await expect(textBlock).toBeVisible();
    await textBlock.click();

    const titleInput = page.locator('#vtb-inspector input[data-vtb-bind="content.title"]');
    await expect(titleInput).toBeVisible();
    const originalTitle = await titleInput.inputValue();

    const boot = await readBuilderBootstrap(page);
    expect(boot).not.toBeNull();
    const originalText = (boot.containers || []).find((container) => container.type === 'text');
    expect(originalText, 'Bloc texte de la page Accueil introuvable').toBeTruthy();

    try {
      const saveResponse = page.waitForResponse((response) => (
        response.request().method() === 'POST'
        && response.url().includes('/vitrine/admin/builder-save')
        && response.ok()
      ));

      await titleInput.fill(originalTitle + ' x');
      const response = await saveResponse;
      const payload = await response.json();
      expect(payload.success).toBeTruthy();
      const saved = (payload.data.containers || []).find((container) => container.type === 'text');
      expect(saved.content.title).toBe(originalTitle + ' x');
      await expect(titleInput).toHaveValue(originalTitle + ' x');
    } finally {
      await restoreTextContainer(page, boot, originalText);
    }

    await page.reload();
    await page.locator('.vtb-plan-block').filter({ has: page.locator('.vtb-type-text') }).first().click();
    await expect(page.locator('#vtb-inspector input[data-vtb-bind="content.title"]')).toHaveValue(originalTitle);

    expect(errors).toEqual([]);
  });

  test('constructeur : réordonnancement des blocs puis restauration', async ({ page }) => {
    const errors = collectErrors(page);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto('/vitrine/admin/edit?id=1');

    const blocks = page.locator('.vtb-plan-block');
    await expect(blocks).toHaveCount(2);
    const orderBefore = await blocks.evaluateAll((els) => els.map((el) => el.getAttribute('data-vtb-id')));
    const movedId = orderBefore[0];

    const boot = await readBuilderBootstrap(page);
    expect(boot).not.toBeNull();
    expect((boot.containers || []).map((container) => String(container.id))).toEqual(orderBefore.map(String));

    const first = blocks.first();
    await expect(first.locator('[data-vtb-action="move-up"]')).toBeDisabled();
    await expect(first.locator('[data-vtb-action="move-down"]')).toBeEnabled();

    try {
      const reorderResponse = page.waitForResponse((response) => (
        response.request().method() === 'POST'
        && response.url().includes('/vitrine/admin/builder-reorder')
        && response.ok()
      ));

      await first.locator('[data-vtb-action="move-down"]').click();
      const response = await reorderResponse;
      const payload = await response.json();
      expect(payload.success).toBeTruthy();
      const reorderedIds = (payload.data.containers || []).map((container) => String(container.id));
      expect(reorderedIds).toEqual([orderBefore[1], orderBefore[0]]);

      await page.waitForFunction((expected) => {
        const current = Array.from(document.querySelectorAll('.vtb-plan-block')).map((el) => el.getAttribute('data-vtb-id'));
        return current.length === expected.length && current.every((id, index) => id === expected[index]);
      }, [orderBefore[1], orderBefore[0]], { timeout: 20_000 });

      const moved = page.locator('.vtb-plan-block[data-vtb-id="' + movedId + '"]');
      await expect(moved).toHaveClass(/is-selected/);
      await expect(moved.locator('.vtb-pb-num')).toHaveText('02');
      await expect(moved.locator('[data-vtb-action="move-up"]')).toBeEnabled();
      await expect(moved.locator('[data-vtb-action="move-down"]')).toBeDisabled();
    } finally {
      await restoreContainerOrder(page, boot);
    }

    await page.reload();
    const restoredOrder = await page.locator('.vtb-plan-block').evaluateAll((els) => els.map((el) => el.getAttribute('data-vtb-id')));
    expect(restoredOrder).toEqual(orderBefore);
    await expect(page.locator('.vtb-plan-block').first().locator('[data-vtb-action="move-up"]')).toBeDisabled();

    expect(errors).toEqual([]);
  });
});
