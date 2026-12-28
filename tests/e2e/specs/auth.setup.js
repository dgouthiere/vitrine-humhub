const fs = require('fs');
const path = require('path');
const { test: setup, expect } = require('@playwright/test');

setup('authenticate admin', async ({ page }) => {
  const username = process.env.VITRINE_E2E_USER || 'admin';
  const password = process.env.VITRINE_E2E_PASSWORD || 'admin12345';

  await page.goto('/user/auth/login');
  await page.locator('#login_username').fill(username);
  await page.locator('#continue-button').click();

  const passwordInput = page.locator('#login_password');
  await expect(passwordInput).toBeVisible({ timeout: 20_000 });
  await passwordInput.fill(password);
  const passwordForm = passwordInput.locator('xpath=ancestor::form');
  await passwordForm.locator('button[type="submit"]').first().click();

  await expect(page.locator('#login_password')).toHaveCount(0, { timeout: 20_000 });

  const stateFile = path.join(__dirname, '..', '.auth', 'admin.json');
  fs.mkdirSync(path.dirname(stateFile), { recursive: true });
  await page.context().storageState({ path: stateFile });
});
