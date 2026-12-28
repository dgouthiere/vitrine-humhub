const fs = require('fs');
const path = require('path');
const { test: setup, expect } = require('@playwright/test');

setup('authenticate admin', async ({ page }) => {
  const username = process.env.VITRINE_E2E_USER || 'admin';
  const password = process.env.VITRINE_E2E_PASSWORD || 'admin12345';
  let authenticated = false;

  // The two-step login stores the step-1 username in the DB-backed session.
  // On a very fast headless flow the redirect to step 2 can race the session
  // write and bounce back to step 1; retry the step cleanly.
  for (let attempt = 1; attempt <= 3 && !authenticated; attempt++) {
    await page.goto('/user/auth/login');

    if (await page.locator('#login_password').count() === 0) {
      await page.locator('#login_username').fill(username);
      await page.locator('#continue-button').click();

      try {
        await expect(page.locator('#login_password')).toBeVisible({ timeout: 8_000 });
      } catch (error) {
        continue;
      }
    }

    const passwordInput = page.locator('#login_password');
    await passwordInput.fill(password);
    const passwordForm = passwordInput.locator('xpath=ancestor::form');
    await passwordForm.locator('button[type="submit"]').first().click();

    try {
      await expect(page.locator('#login_password')).toHaveCount(0, { timeout: 8_000 });
      await expect(page.locator('#login_username')).toHaveCount(0, { timeout: 2_000 });
      authenticated = true;
    } catch (error) {
      authenticated = false;
    }
  }

  expect(authenticated, 'Connexion admin impossible après 3 tentatives').toBe(true);

  const stateFile = path.join(__dirname, '..', '.auth', 'admin.json');
  fs.mkdirSync(path.dirname(stateFile), { recursive: true });
  await page.context().storageState({ path: stateFile });
});
