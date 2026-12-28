function collectErrors(page) {
  const errors = [];
  page.on('pageerror', (error) => {
    errors.push(`pageerror: ${error.message}`);
  });
  page.on('console', (message) => {
    if (message.type() === 'error') {
      errors.push(`console: ${message.text()}`);
    }
  });
  return errors;
}

async function hasHorizontalOverflow(page) {
  return page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
}

async function visibleBrokenImages(page) {
  return page.evaluate(() => [...document.querySelectorAll('img')].filter((img) => {
    if (!img.getAttribute('src')) {
      return false;
    }
    if (!img.getClientRects().length) {
      return false;
    }
    return img.complete && img.naturalWidth === 0;
  }).length);
}

async function expectPresentationAligned(scope) {
  const row = scope.locator('.vt-presentation-row').first();
  await row.locator('select').first().waitFor({ state: 'visible' });
  const boxes = await row.locator('select, .vt-presentation-help').evaluateAll((elements) => elements.slice(0, 2).map((element) => {
    const rect = element.getBoundingClientRect();
    return { height: rect.height, top: rect.top };
  }));

  if (boxes.length < 2) {
    throw new Error('Le champ Présentation ou son explication est introuvable.');
  }
  if (Math.abs(boxes[0].height - boxes[1].height) > 1 || Math.abs(boxes[0].top - boxes[1].top) > 1) {
    throw new Error(`Présentation et explication non alignées : ${JSON.stringify(boxes)}`);
  }
}

module.exports = {
  collectErrors,
  hasHorizontalOverflow,
  visibleBrokenImages,
  expectPresentationAligned,
};
