import { test, expect } from '@playwright/test';

async function login(page) {
  await page.goto('/typo3/');
  await page.getByLabel('Username').fill('admin');
  await page.getByLabel('Password').fill(process.env.TYPO3_ADMIN_PASSWORD);
  await page.getByRole('button', { name: 'Login' }).click();
  await expect(page.getByRole('button', { name: 'admin' })).toBeVisible();
}

function module(page) {
  return page.frameLocator('#typo3-contentIframe');
}

test.beforeEach(async ({ page }) => {
  await login(page);
  await page.goto('/typo3/module/content/recent-pages');
});

// Reported: "The filter forgets its value when I come back to the module."
test('the filter keeps its value when the editor comes back to the module', async ({ page }) => {
  const frame = module(page);
  // The editor leaves after the module had time to store the query (if it stores it at all).
  const stored = page.waitForResponse((response) => response.url().includes('usersettings')
    && response.request().method() === 'POST', { timeout: 3000 }).catch(() => null);
  await frame.getByLabel('Filter by title').fill('elements');
  await expect(frame.locator('tbody tr:visible')).toHaveCount(6);
  await stored;
  await page.goto('/typo3/module/content/records');
  await page.goto('/typo3/module/content/recent-pages');
  await expect(frame.getByLabel('Filter by title')).toHaveValue('elements');
  await expect(frame.locator('tbody tr:visible')).toHaveCount(6);
});
