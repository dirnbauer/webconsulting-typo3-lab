// Public, read-only smoke tests. Run this same file locally or in a Colab CPU session.
const { test, expect } = require('@playwright/test');
const base = 'https://typo3-lab.webconsulting.at';
const routes = [
  ['en', '/', '/search/'],
  ['de', '/de/', '/de/suche/'],
  ['hu', '/hu/', '/hu/kereses/'],
  ['zh', '/zh/', '/zh/search/'],
];
test.use({ extraHTTPHeaders: { DNT: '1' } });
test.setTimeout(75000);

for (const [label, width, height] of [['desktop', 1440, 900], ['mobile', 390, 844]]) {
  for (const [lang, home, search] of routes) {
    test(`${label} · ${lang} · homepage and Solr`, async ({ page }, testInfo) => {
      await page.setViewportSize({ width, height });
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      page.on('response', r => {
        if (new URL(r.url()).origin === base && r.status() >= 500) errors.push(`${r.status()} ${new URL(r.url()).pathname}`);
      });
      for (const path of [home, search + '?tx_solr%5Bq%5D=Desiderio']) {
        const response = await page.goto(base + path, { waitUntil: 'domcontentloaded', timeout: 30000 });
        expect(response.status()).toBe(200);
        expect(new URL(page.url()).origin).toBe(base);
        await expect(page.locator('html')).toHaveAttribute('lang', new RegExp('^' + lang + '(-|$)', 'i'));
        await expect(page.locator('main').first()).toBeVisible();
        if (path === home) {
          await expect(page.locator('main')).toContainText('Desiderio');
        } else {
          await expect(page.locator('.result-content').first()).toBeVisible();
          await expect(page.locator('.result-content')).toHaveCount(10);
        }
        await page.evaluate(() => document.fonts.ready.then(() => true));
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect.soft(overflow, 'Horizontal overflow on ' + path).toBeLessThanOrEqual(1);
        await testInfo.attach(path === home ? 'homepage' : 'search', {
          body: await page.screenshot({ animations: 'disabled', type: 'jpeg', quality: 85 }),
          contentType: 'image/jpeg',
        });
      }
      expect(errors).toEqual([]);
    });
  }
}
