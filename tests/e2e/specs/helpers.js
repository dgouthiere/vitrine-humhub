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

module.exports = {
  collectErrors,
  hasHorizontalOverflow,
  visibleBrokenImages,
};
