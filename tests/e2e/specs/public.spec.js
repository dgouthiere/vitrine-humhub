const { test, expect } = require('@playwright/test');
const {
  collectErrors,
  hasHorizontalOverflow,
  visibleBrokenImages,
} = require('./helpers');

const pages = [
  { name: 'accueil', path: '/vitrine', heading: /Regards/ },
  { name: 'journal', path: '/vitrine/page?slug=journal' },
  { name: 'article', path: '/vitrine/journal/expo-doisneau', heading: /Expo Doisneau/ },
  { name: 'membres', path: '/vitrine/membres', heading: /Nos membres/ },
];

for (const item of pages) {
  test(`page publique ${item.name}`, async ({ page }) => {
    const errors = collectErrors(page);
    const response = await page.goto(item.path);

    expect(response, `Réponse HTTP absente pour ${item.path}`).not.toBeNull();
    expect(response.status()).toBe(200);
    await page.waitForLoadState('networkidle');

    if (item.heading) {
      await expect(page.locator('h1').first()).toContainText(item.heading);
    }
    await expect(page.locator('body')).toBeVisible();
    expect(await visibleBrokenImages(page)).toBe(0);
    expect(await hasHorizontalOverflow(page)).toBe(false);
    expect(errors).toEqual([]);
  });
}

test('accueil : blocs galerie et Agenda et lightbox', async ({ page }) => {
  const errors = collectErrors(page);
  const response = await page.goto('/vitrine');
  expect(response.status()).toBe(200);
  await page.waitForLoadState('networkidle');

  const photos = page.locator('[data-vt-lightbox]');
  const events = page.locator('.vt-events .vt-event');
  await expect(photos.first()).toBeVisible();
  await expect(events.first()).toBeVisible();
  expect(await photos.count()).toBeGreaterThan(0);
  expect(await events.count()).toBeGreaterThan(0);

  await photos.first().click();
  const lightbox = page.locator('dialog.vt-dialog');
  await expect(lightbox).toBeVisible();
  await lightbox.locator('.vt-dialog__close').click();
  await expect(lightbox).not.toBeVisible();

  expect(await visibleBrokenImages(page)).toBe(0);
  expect(await hasHorizontalOverflow(page)).toBe(false);
  expect(errors).toEqual([]);
});

test('page membre : séries et dialogue de série', async ({ page }) => {
  const errors = collectErrors(page);
  const response = await page.goto('/vitrine/membres/mauro-chapelles');
  expect(response.status()).toBe(200);
  await page.waitForLoadState('networkidle');

  await expect(page.locator('[data-vt-member-page]')).toBeVisible();
  await expect(page.locator('.vt-member-hero__name')).toBeVisible();
  const cards = page.locator('.vt-series-card');
  await expect(cards.first()).toBeVisible();
  expect(await cards.count()).toBeGreaterThan(0);

  await cards.first().click();
  const dialog = page.locator('dialog[data-vt-series-dialog][open]');
  await expect(dialog).toBeVisible();
  await expect(dialog.locator('.vt-series-dialog__title')).toBeVisible();
  await expect(page).toHaveURL(/[?&]serie=/);

  await dialog.locator('[data-vt-dialog-close]').first().click();
  await expect(dialog).toHaveCount(0);
  await expect(page).not.toHaveURL(/[?&]serie=/);

  expect(await visibleBrokenImages(page)).toBe(0);
  expect(await hasHorizontalOverflow(page)).toBe(false);
  expect(errors).toEqual([]);
});
