const path = require('path');
const { defineConfig, devices } = require('@playwright/test');

const baseURL = process.env.VITRINE_E2E_BASE_URL || 'http://127.0.0.1:8081';

module.exports = defineConfig({
  testDir: './specs',
  timeout: 45_000,
  expect: { timeout: 10_000 },
  fullyParallel: false,
  workers: 1,
  retries: 0,
  reporter: [
    ['list'],
    ['html', { outputFolder: 'playwright-report', open: 'never' }],
  ],
  outputDir: 'test-results',
  use: {
    baseURL,
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
    video: 'off',
  },
  projects: [
    {
      name: 'setup',
      testMatch: /auth\.setup\.js/,
    },
    {
      name: 'public-desktop',
      testMatch: /public\.spec\.js/,
      use: { ...devices['Desktop Chrome'] },
    },
    {
      name: 'public-mobile',
      testMatch: /public\.spec\.js/,
      use: { ...devices['Pixel 5'] },
    },
    {
      name: 'admin-desktop',
      testMatch: [/admin\.spec\.js/, /writes\.spec\.js/],
      dependencies: ['setup'],
      use: {
        ...devices['Desktop Chrome'],
        storageState: path.join(__dirname, '.auth', 'admin.json'),
      },
    },
  ],
});
