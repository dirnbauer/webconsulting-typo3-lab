// Run with the private preview tunnel open and the secondary certificate pin.
const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const host = 'typo3-lab.webconsulting.at';
const pin = process.env.LAB_PREVIEW_SPKI;
assert.match(pin || '', /^[a-zA-Z0-9+/]{43}=$/);
(async () => {
  const browser = await chromium.launch({ args: [
    '--no-proxy-server',
    '--ignore-certificate-errors-spki-list=' + pin,
    '--host-resolver-rules=MAP ' + host + ':443 127.0.0.1:18443, MAP * ~NOTFOUND',
  ]});
  let failed = false;
  try {
    for (const width of [1440,390]) {
      const context = await browser.newContext({
        viewport: {width, height: width === 390 ? 844 : 900}, serviceWorkers:'block',
      });
      const base = 'https://' + host;
      const errors = new Set();
      const page = await context.newPage();
      await context.route('**/*', route => {
        if (new URL(route.request().url()).origin !== base || !['HEAD','GET'].includes(route.request().method())) return route.abort();
        return route.continue();
      });
      page.on('pageerror', e => errors.add(e.message.slice(0,120)));
      page.on('response', r => {
        if (r.status() >= 400) errors.add(r.status() + ' ' + new URL(r.url()).pathname);
      });
      for (const path of ['/', '/de/', '/hu/', '/zh/', '/pricing/', '/extensions/', '/developers/hosting-with-coolify/', '/desiderio/content-elements/navigation-wayfinding/']) {
        const res = await page.goto(base + path, {waitUntil:'domcontentloaded'});
        assert.equal(res.headers()['x-lab-standby'], 'read-only');
        assert.equal(res.status(), 200);
        assert.equal(await page.locator('form').count(),0);
        await page.locator('main').first().waitFor({state:'visible', timeout:5000});
        await page.evaluate(() => document.fonts.ready.then(() => null));
        await page.waitForTimeout(350);
        const metrics = await page.evaluate(() => ({
          overflow: document.documentElement.scrollWidth - innerWidth,
          styles: document.styleSheets.length,
          lang: document.documentElement.lang,
          banner: document.querySelector('body > aside[role=status]')?.innerText.length,
          failed: Array.from(document.images).filter(i => i.currentSrc && i.complete && !i.naturalWidth).length,
        }));
        console.log(width,path,JSON.stringify(metrics));
        if (metrics.overflow > 1 || metrics.styles < 3 || !metrics.banner || metrics.failed) failed = true;
        if (path === '/developers/hosting-with-coolify/') {
          for (const mode of ['light', 'dark']) {
            await page.evaluate(dark => document.documentElement.classList.toggle('dark',dark), mode === 'dark');
            await page.waitForFunction(mode => {
              const images = [...document.querySelectorAll('main img[src*="/vite/diagrams/"]')];
              images.forEach(i => i.loading='eager');
              return images.length >= 2 && images.every(i => i.src.includes('/'+mode+'/') && i.complete && i.naturalWidth);
            }, mode, {timeout:8000});
          }
        }
        if (process.env.LAB_CAPTURE && path === '/') {
          await page.screenshot({path:process.env.LAB_CAPTURE + '/standby-' + width + '.png'});
        }
      }
      if (errors.size) {
        console.log('Issues', Array.from(errors).slice(0,15));
        failed = true;
      }
      await context.close();
    }
  } finally {await browser.close();}
  if (failed) process.exitCode = 1;
})().catch(err => {console.error(err); process.exitCode = 1;});
