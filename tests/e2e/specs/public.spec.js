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
