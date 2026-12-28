/*
 * Mesure des performances JS (baseline / comparaison) pour Vitrine.
 *
 * Usage (depuis tests/e2e) :
 *   node perf/measure.cjs --out perf/baseline.json
 *   PERF_RUNS=3 PERF_MODES=cold node perf/measure.cjs --out perf/after.json
 */

const fs = require('fs');
const path = require('path');
const { chromium } = require('@playwright/test');

const baseURL = process.env.VITRINE_E2E_BASE_URL || 'http://127.0.0.1:8081';
const username = process.env.VITRINE_E2E_USER || 'admin';
const password = process.env.VITRINE_E2E_PASSWORD || 'admin12345';
const runs = Math.max(1, parseInt(process.env.PERF_RUNS || '3', 10) || 3);
const settleMs = parseInt(process.env.PERF_SETTLE_MS || '1500', 10) || 1500;
const modes = (process.env.PERF_MODES || 'normal,throttle4')
  .split(',')
  .map((value) => value.trim())
  .filter(Boolean);

const outIndex = process.argv.indexOf('--out');
const outFile = outIndex >= 0 && process.argv[outIndex + 1]
  ? path.resolve(process.argv[outIndex + 1])
  : path.resolve(__dirname, 'baseline.json');

const pages = [
  { key: 'public-home', label: 'Accueil', path: '/vitrine', auth: false },
  { key: 'public-journal', label: 'Journal', path: '/vitrine/page?slug=journal', auth: false },
  { key: 'public-article', label: 'Article', path: '/vitrine/journal/expo-doisneau', auth: false },
  { key: 'public-member', label: 'Page membre', path: '/vitrine/membres/mauro-chapelles', auth: false },
  { key: 'admin-journal', label: 'Constructeur Journal', path: '/vitrine/admin/container?id=19', auth: true },
  { key: 'admin-events', label: 'Constructeur Événements', path: '/vitrine/admin/container?id=6', auth: true },
  { key: 'admin-gallery', label: 'Constructeur Galerie', path: '/vitrine/admin/container?id=2', auth: true },
];

async function loginState(browser) {
  const context = await browser.newContext({ baseURL });
  const page = await context.newPage();
  let authenticated = false;

  for (let attempt = 1; attempt <= 3 && !authenticated; attempt++) {
    await page.goto('/user/auth/login');

    if (await page.locator('#login_password').count() === 0) {
      await page.locator('#login_username').fill(username);
      await page.locator('#continue-button').click();
      try {
        await page.locator('#login_password').waitFor({ state: 'visible', timeout: 8000 });
      } catch (error) {
        continue;
      }
    }

    const passwordInput = page.locator('#login_password');
    await passwordInput.fill(password);
    const passwordForm = passwordInput.locator('xpath=ancestor::form');
    await passwordForm.locator('button[type="submit"]').first().click();

    try {
      await page.locator('#login_password').waitFor({ state: 'detached', timeout: 8000 });
      await page.locator('#login_username').waitFor({ state: 'detached', timeout: 2000 });
      authenticated = true;
    } catch (error) {
      authenticated = false;
    }
  }

  if (!authenticated) {
    await context.close();
    throw new Error('Connexion admin impossible pour la mesure de performance.');
  }

  const state = await context.storageState();
  await context.close();
  return state;
}

const initScript = () => {
  window.__perfLongTasks = [];
  window.__perfLcp = 0;
  window.__perfCls = 0;

  try {
    new PerformanceObserver((list) => {
      for (const entry of list.getEntries()) {
        window.__perfLongTasks.push({ start: entry.startTime, duration: entry.duration });
      }
    }).observe({ type: 'longtask', buffered: true });
  } catch (error) {}

  try {
    new PerformanceObserver((list) => {
      for (const entry of list.getEntries()) {
        window.__perfLcp = Math.max(window.__perfLcp, entry.startTime);
      }
    }).observe({ type: 'largest-contentful-paint', buffered: true });
  } catch (error) {}

  try {
    new PerformanceObserver((list) => {
      for (const entry of list.getEntries()) {
        if (!entry.hadRecentInput) {
          window.__perfCls += entry.value;
        }
      }
    }).observe({ type: 'layout-shift', buffered: true });
  } catch (error) {}
};

async function measureOne(browser, spec, mode, storageState) {
  const context = await browser.newContext({
    baseURL,
    storageState: spec.auth ? storageState : undefined,
    viewport: { width: 1280, height: 900 },
  });
  const page = await context.newPage();
  const client = await context.newCDPSession(page);
  const errors = [];

  page.on('pageerror', (error) => errors.push(`pageerror: ${error.message}`));
  page.on('console', (message) => {
    if (message.type() === 'error') {
      errors.push(`console: ${message.text()}`);
    }
  });

  await client.send('Network.enable');
  await client.send('Network.setCacheDisabled', { cacheDisabled: true });
  await client.send('Performance.enable');

  if (mode === 'throttle4') {
    await client.send('Emulation.setCPUThrottlingRate', { rate: 4 });
  }

  await page.addInitScript(initScript);

  const started = Date.now();
  await page.goto(spec.path, { waitUntil: 'load', timeout: 60000 });
  await page.waitForTimeout(settleMs);

  const metricsResponse = await client.send('Performance.getMetrics');
  const metrics = {};
  for (const metric of metricsResponse.metrics || []) {
    metrics[metric.name] = metric.value;
  }

  const data = await page.evaluate(() => {
    const nav = performance.getEntriesByType('navigation')[0];
    const resources = performance.getEntriesByType('resource');
    const scripts = resources.filter((entry) => {
      const url = entry.name || '';
      return entry.initiatorType === 'script' || /\.js(\?|$)/.test(url);
    }).map((entry) => ({
      name: entry.name,
      transferSize: entry.transferSize || 0,
      encodedBodySize: entry.encodedBodySize || 0,
      decodedBodySize: entry.decodedBodySize || 0,
      duration: entry.duration || 0,
    }));
    const longTasks = Array.isArray(window.__perfLongTasks) ? window.__perfLongTasks : [];
    const tbtMs = longTasks.reduce((sum, item) => sum + Math.max(0, item.duration - 50), 0);
    const fcpEntry = performance.getEntriesByName('first-contentful-paint')[0];

    return {
      navigation: nav ? {
        domContentLoaded: nav.domContentLoadedEventEnd || 0,
        load: nav.loadEventEnd || 0,
        responseEnd: nav.responseEnd || 0,
        transferSize: nav.transferSize || 0,
        decodedBodySize: nav.decodedBodySize || 0,
      } : null,
      fcp: fcpEntry ? fcpEntry.startTime : 0,
      lcp: window.__perfLcp || 0,
      cls: window.__perfCls || 0,
      longTaskCount: longTasks.length,
      longTaskTotalMs: longTasks.reduce((sum, item) => sum + item.duration, 0),
      tbtMsApprox: tbtMs,
      scripts,
    };
  });

  await context.close();

  const scriptTransfer = data.scripts.reduce((sum, item) => sum + item.transferSize, 0);
  const scriptEncoded = data.scripts.reduce((sum, item) => sum + item.encodedBodySize, 0);
  const scriptDecoded = data.scripts.reduce((sum, item) => sum + item.decodedBodySize, 0);
  const vitrineScripts = data.scripts.filter((item) => /vitrine/i.test(item.name));

  return {
    page: spec.key,
    label: spec.label,
    path: spec.path,
    mode,
    wallMs: Date.now() - started,
    scriptCount: data.scripts.length,
    scriptTransferBytes: scriptTransfer,
    scriptEncodedBytes: scriptEncoded,
    scriptDecodedBytes: scriptDecoded,
    vitrineScriptCount: vitrineScripts.length,
    vitrineTransferBytes: vitrineScripts.reduce((sum, item) => sum + item.transferSize, 0),
    vitrineDecodedBytes: vitrineScripts.reduce((sum, item) => sum + item.decodedBodySize, 0),
    scriptDurationMs: Math.round((metrics.ScriptDuration || 0) * 1000 * 10) / 10,
    taskDurationMs: Math.round((metrics.TaskDuration || 0) * 1000 * 10) / 10,
    layoutDurationMs: Math.round((metrics.LayoutDuration || 0) * 1000 * 10) / 10,
    recalcStyleDurationMs: Math.round((metrics.RecalcStyleDuration || 0) * 1000 * 10) / 10,
    jsHeapUsedBytes: metrics.JSHeapUsedSize || 0,
    domNodes: metrics.Nodes || 0,
    fcpMs: Math.round(data.fcp * 10) / 10,
    lcpMs: Math.round(data.lcp * 10) / 10,
    cls: Math.round(data.cls * 10000) / 10000,
    longTaskCount: data.longTaskCount,
    longTaskTotalMs: Math.round(data.longTaskTotalMs * 10) / 10,
    tbtMsApprox: Math.round(data.tbtMsApprox * 10) / 10,
    navigation: data.navigation,
    vitrineScripts: vitrineScripts.map((item) => ({
      name: path.basename(new URL(item.name).pathname),
      transferSize: item.transferSize,
      encodedBodySize: item.encodedBodySize,
      decodedBodySize: item.decodedBodySize,
    })),
    errors,
  };
}

function median(values) {
  if (!values.length) return 0;
  const sorted = [...values].sort((a, b) => a - b);
  const middle = Math.floor(sorted.length / 2);
  return sorted.length % 2 === 0
    ? Math.round(((sorted[middle - 1] + sorted[middle]) / 2) * 10) / 10
    : sorted[middle];
}

function summarize(samples) {
  const numericFields = [
    'scriptCount', 'scriptTransferBytes', 'scriptEncodedBytes', 'scriptDecodedBytes',
    'vitrineScriptCount', 'vitrineTransferBytes', 'vitrineDecodedBytes',
    'scriptDurationMs', 'taskDurationMs', 'layoutDurationMs', 'recalcStyleDurationMs',
    'jsHeapUsedBytes', 'domNodes', 'fcpMs', 'lcpMs', 'cls',
    'longTaskCount', 'longTaskTotalMs', 'tbtMsApprox', 'wallMs',
  ];
  const result = {};
  for (const field of numericFields) {
    result[field] = median(samples.map((sample) => Number(sample[field] || 0)));
  }
  return result;
}

async function main() {
  const browser = await chromium.launch();
  try {
    const storageState = await loginState(browser);
    const results = [];

    for (const spec of pages) {
      for (const mode of modes) {
        const samples = [];
        for (let run = 1; run <= runs; run++) {
          const sample = await measureOne(browser, spec, mode, storageState);
          samples.push(sample);
          process.stdout.write(`. ${spec.key} [${mode}] run ${run}/${runs} : ${sample.scriptDurationMs} ms script, ${Math.round(sample.scriptDecodedBytes / 1024)} Ko décodés\n`);
        }
        results.push({
          page: spec.key,
          label: spec.label,
          path: spec.path,
          mode,
          runs,
          median: summarize(samples),
          samples,
        });
      }
    }

    const payload = {
      generatedAt: new Date().toISOString(),
      baseURL,
      runs,
      modes,
      settleMs,
      results,
    };
    fs.mkdirSync(path.dirname(outFile), { recursive: true });
    fs.writeFileSync(outFile, JSON.stringify(payload, null, 2), 'utf8');
    console.log(`Résultats écrits : ${outFile}`);
  } finally {
    await browser.close();
  }
}

main().catch((error) => {
  console.error(error);
  process.exit(1);
});
