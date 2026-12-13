import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';

const tours = JSON.parse(readFileSync('packages/site_package/Resources/Private/Data/Walkthroughs.json', 'utf8'));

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
