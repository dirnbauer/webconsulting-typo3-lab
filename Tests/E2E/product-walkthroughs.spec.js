import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';

const tours = JSON.parse(readFileSync('packages/site_package/Resources/Private/Data/Walkthroughs.json', 'utf8'));

test('TYPO3 in practice keeps all three screenshots in the transcript grid cell', async ({ page }) => {
  await page.goto('/resources/typo3-14-in-practice/');
  const transcript = page.locator('main .lab-transcript-card');
  const gallery = page.locator('main [data-lab-tour]');
  await expect(gallery).toHaveCount(1);
  const shots = gallery.locator('[data-shot] img');
  await expect(shots).toHaveCount(3);
  await gallery.scrollIntoViewIfNeeded();
  const card = await transcript.boundingBox();
  const area = await gallery.boundingBox();
  expect(area.y).toBeGreaterThanOrEqual(card.y + card.height);
  expect(area.width).toBeGreaterThan(page.viewportSize().width / 2);
  expect(Math.abs(area.x - card.x)).toBeLessThan(2);
  for (const shot of await shots.all()) {
    await shot.scrollIntoViewIfNeeded();
    await expect.poll(() => shot.evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
    const image = await shot.boundingBox();
    expect(image.width).toBeGreaterThan(180);
    expect(image.x + image.width).toBeLessThanOrEqual(area.x + area.width + 1);
  }
  await shots.first().click();
  await expect(gallery.getByRole('dialog')).toBeVisible();
  await page.keyboard.press('Escape');
  await expect(gallery.locator('[data-shot]').first()).toBeFocused();
});

for (const slug of ['addresses', 'events', 'glossary', 'jobs', 'members', 'downloads']) {
  test('Film screenshots on the extension page for ' + slug, async ({ page }) => {
    await page.goto('/desiderio/extensions/' + slug + '/');
    await expect(page.locator('main video')).toHaveCount(1);
    const stage = page.locator('main .lab-film-stage');
    const thumbnail = stage.locator('.hero__media img');
    await expect(stage.locator('.hero__headline')).toHaveCSS('text-align', 'center');
    await expect(thumbnail).toHaveAttribute('alt', /\S/);
    await expect.poll(() => thumbnail.evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
    const player = await stage.locator('.feature-video__player').boundingBox();
    const image = await thumbnail.boundingBox();
    if (page.viewportSize().width >= 896) {
      expect(image.x).toBeGreaterThan(player.x + player.width);
      expect(image.width).toBeLessThan(player.width / 2);
    } else {
      expect(image.y).toBeGreaterThan(player.y + player.height);
    }
    const branch = page.locator('[data-d-nav-sub]:has(> span > a[aria-current="page"])');
    const links = await branch.locator(':scope > div a').evaluateAll(nodes => nodes.map(a => a.href));
    expect(links.length).toBeGreaterThan(0);
    expect(await stage.locator('.hero__actions a').evaluateAll(nodes => nodes.map(a => a.href))).toEqual(links);
    const gallery = page.locator('main [data-lab-tour]');
    await expect(gallery).toHaveCount(1);
    await expect(gallery.locator('[data-shot]')).toHaveCount(3);
    await expect(gallery.locator('.lab-tour__try, video')).toHaveCount(0);
    await gallery.locator('[data-shot]').first().click();
    const dialog = gallery.getByRole('dialog');
    await expect(dialog).toBeVisible();
    await expect.poll(() => dialog.locator('img').evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
    await page.keyboard.press('ArrowRight');
    await expect(dialog.locator('[data-current]')).toHaveText(await gallery.locator('[data-caption]').nth(1).innerText());
    await page.keyboard.press('Escape');
    await expect(gallery.locator('[data-shot]').first()).toBeFocused();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1)).toBeTruthy();
  });
}

for (const [slug, tour] of Object.entries(tours)) {
  test('Product walkthrough ' + slug, async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const response = await page.goto(slug + '/');
    expect(response.status()).toBe(200);
    const section = page.locator('[data-lab-tour]');
    await expect(section).toHaveCount(1);
    await expect(section.getByRole('heading', { name: tour.title })).toBeVisible();
    const shots = section.locator('[data-shot]');
    await expect(shots).toHaveCount(tour.images.length);
    await section.scrollIntoViewIfNeeded();
    await expect.poll(() => shots.first().locator('img').evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
    if (process.env.WALKTHROUGH_CAPTURE) {
      await section.screenshot({path: process.env.WALKTHROUGH_CAPTURE + '/' + slug.split('/').pop() + '-' + page.viewportSize().width + '.png',
        style: '[data-d-site-header] {visibility: hidden !important}', animations:'disabled'});
    }
    await shots.first().click();
    const dialog = section.getByRole('dialog');
    await expect(dialog).toBeVisible();
    await expect(dialog.locator('img')).toHaveAttribute('src', /\.webp/);
    await expect.poll(() => dialog.locator('img').evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
    const zoom = dialog.getByRole('button', { name: 'Zoom screenshot' });
    await zoom.click();
    await expect(zoom).toHaveAttribute('aria-pressed', 'true');
    expect(await zoom.evaluate(button => button.offsetWidth > button.parentElement.clientWidth)).toBeTruthy();
    await page.keyboard.press('ArrowLeft');
    await expect(zoom).toHaveAttribute('aria-pressed', 'false');
    await expect(dialog.locator('[data-current]')).toHaveText(tour.images.at(-1).caption);
    await dialog.getByRole('button', { name: 'Next screenshot' }).click();
    await expect(dialog.locator('[data-current]')).toHaveText(tour.images[0].caption);
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(shots.first()).toBeFocused();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1)).toBeTruthy();
    if (tour.film) {
      const video = section.locator('video');
      await expect(video).toHaveAttribute('preload', 'none');
      await video.evaluate(async element => {
        element.muted = true;
        await element.play();
      });
      await expect.poll(() => video.evaluate(element => element.currentTime)).toBeGreaterThan(0);
      await expect.poll(() => video.evaluate(element => element.textTracks[0].cues?.length ?? 0)).toBeGreaterThan(0);
      await video.evaluate(element => element.pause());
    } else {
      await expect(section.locator('a.lab-tour__try')).toHaveAttribute('href', '/agent-nexus/playground/');
    }
    expect(errors).toEqual([]);
  });
}

for (const language of ['en', 'de', 'hu', 'zh']) {
  const translations = language === 'en' ? {} : JSON.parse(readFileSync(
    `packages/site_package/Resources/Private/Data/Walkthroughs.${language}.json`, 'utf8',
  ));
  const translate = value => language === 'en' ? value : translations[value];
  test(language + ' screenshots and summaries on the extensions overview', async ({ page }) => {
    const slug = '/desiderio/extensions';
    const prefix = language === 'en' ? '' : '/' + language;
    await page.goto(prefix + slug + '/');
    const gallery = page.locator('main [data-lab-tour]');
    await expect(gallery).toHaveAttribute('lang', language);
    await expect(gallery.getByRole('heading', { level: 2 })).toHaveText(translate('Screenshots'));
    const shots = JSON.parse(readFileSync('packages/site_package/Resources/Private/Data/FilmScreenshots.json', 'utf8'));
    await expect(gallery.locator('[data-caption]')).toHaveText(shots.menu_subpages[slug].map(shot => translate(shot.caption)));
    await expect(gallery.locator('[data-shot]')).toHaveCount(shots.menu_subpages[slug].length);
    const links = page.locator('main .ce-fsc-menu__link');
    await expect(links.first()).toBeVisible();
    await expect(links.filter({ hasNot: page.locator('.ce-fsc-menu__text').filter({ hasText: /\S/ }) })).toHaveCount(0);
  });

  for (const [slug, tour] of Object.entries(tours)) {
    test(`${language} walkthrough and caption language on ${slug}`, async ({ page }) => {
      const prefix = language === 'en' ? '' : '/' + language;
      const response = await page.goto(prefix + slug + '/');
      expect(response.status()).toBe(200);
      const section = page.locator('[data-lab-tour]');
      await expect(section).toHaveAttribute('lang', language);
      await expect(section.getByRole('heading', { level: 2 })).toHaveText(translate(tour.title));
      await expect(section.locator('[data-caption]')).toHaveText(tour.images.map(shot => translate(shot.caption)));
      await expect(section.locator('.lab-tour__intro')).toContainText(translate(tour.description));
      if (tour.steps) {
        await expect(section.locator('.lab-tour__gallery-heading')).toHaveText(translate('Screenshots'));
        const steps = section.locator('.lab-tour__steps li');
        await expect(steps.locator('h3')).toHaveText(tour.steps.map(step => translate(step.heading)));
        await expect(steps.locator('p')).toHaveText(tour.steps.map(step => translate(step.text)));
        // Check the exact command, including newlines, without changing the system clipboard.
        await page.evaluate(() => {
          navigator.clipboard.writeText = async text => { window.copiedSnippet = text; };
        });
        for (const [index, item] of tour.steps.entries()) {
          const step = steps.nth(index);
          const snippet = translate(item.snippet) ?? item.snippet;
          expect(await step.locator('code').textContent()).toBe(snippet);
          await step.getByRole('button', { name: translate('Copy') }).click();
          await expect(step.getByText(translate('Copied'), { exact: true }).first()).toBeVisible();
          expect(await page.evaluate(() => window.copiedSnippet)).toBe(snippet);
        }
      }
      if (tour.film) {
        const video = section.locator('video');
        const tracks = await video.evaluate(async element => {
          element.preload = 'metadata';
          return Promise.all([...element.querySelectorAll('track')].map(async track => {
            const loaded = new Promise((resolve, reject) => {
              track.addEventListener('load', resolve, { once: true });
              track.addEventListener('error', () => reject(new Error(track.src)), { once: true });
            });
            track.track.mode = track.default ? 'showing' : 'hidden';
            if (track.readyState !== 2) await loaded;
            return { code: track.srclang, selected: track.default, cues: [...track.track.cues].map(cue => cue.text) };
          }));
        });
        expect(tracks.map(track => track.code).sort()).toEqual(['de', 'en', 'hu', 'zh']);
        expect(tracks.filter(track => track.selected).map(track => track.code)).toEqual([language]);
        const captions = tracks.find(track => track.selected).cues;
        expect(captions.length).toBeGreaterThan(1);
        for (const track of tracks) expect(track.cues).toHaveLength(captions.length);
        const transcript = section.locator('.lab-transcript-card');
        await expect(transcript.getByRole('heading', { level: 3 })).toHaveText(translate('What the film says'));
        const trigger = transcript.getByRole('button', { name: translate('Read the transcript') });
        const lines = transcript.locator('.lab-transcript__line:visible');
        await expect(lines).toHaveCount(1);
        await expect(lines.first()).toContainText(captions[0]);
        await trigger.press('Enter');
        await expect(trigger).toHaveAttribute('aria-expanded', 'true');
        await expect(lines).toHaveCount(Math.ceil(captions.length / 4));
        await expect(lines.last()).toContainText(captions.at(-1));
      }
      await section.locator('[data-shot]').first().press('Enter');
      const dialog = section.getByRole('dialog');
      await expect(dialog).toHaveAccessibleName(translate('Screenshot viewer'));
      await expect(dialog.locator('[data-next]')).toHaveAccessibleName(translate('Next screenshot'));
      await expect(dialog.locator('[data-current]')).toHaveText(translate(tour.images[0].caption));
      await page.keyboard.press('Escape');
      expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1);
    });
  }
}
