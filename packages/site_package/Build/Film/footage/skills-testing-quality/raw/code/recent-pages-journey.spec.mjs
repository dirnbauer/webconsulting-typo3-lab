import { test, expect } from '@playwright/test';

// Coverage registry, EXT:film_v14_demo backend:
//   module entry in Content ........ 'the module is in the Content menu and opens'
//   filter (pointer) ............... 'typing narrows the list; clearing shows every page'
//   filter (keyboard) .............. 'the filter works from the keyboard alone'
//   kept filter (reported defect) .. recent-pages.spec.mjs
//   editor role .................... not covered: the module is admin-only and the instance has no editor user

async function login(page) {
  await page.goto('/typo3/');
  await page.getByLabel('Username').fill('admin');
  await page.getByLabel('Password').fill(process.env.TYPO3_ADMIN_PASSWORD);
  await page.getByRole('button', { name: 'Login' }).click();
  await expect(page.getByRole('button', { name: 'admin' })).toBeVisible();
}

const frame = (page) => page.frameLocator('#typo3-contentIframe');

async function clearStoredFilter(page) {
  const field = frame(page).getByLabel('Filter by title');
  if ((await field.inputValue()) !== '') {
    const stored = page.waitForResponse((r) => r.url().includes('usersettings') && r.request().method() === 'POST');
    await field.fill('');
    await stored;
  }
}

test.beforeEach(async ({ page }) => {
  await login(page);
  await page.goto('/typo3/module/content/recent-pages');
  await clearStoredFilter(page);
});

test('the module is in the Content menu and opens', async ({ page }) => {
  await page.goto('/typo3/module/content/records');
  await page.getByRole('menuitem', { name: 'Recent pages' }).click();
  await expect(frame(page).getByRole('heading', { name: 'Recent pages' })).toBeVisible();
  await expect(frame(page).locator('tbody tr')).toHaveCount(10);
});

test('typing narrows the list; clearing shows every page', async ({ page }) => {
  const field = frame(page).getByLabel('Filter by title');
  await field.fill('ctrl');
  await expect(frame(page).locator('tbody tr:visible')).toHaveCount(2);
  await expect(frame(page).locator('tbody tr:visible').first()).toContainText('ctrl');
  await field.fill('');
  await expect(frame(page).locator('tbody tr:visible')).toHaveCount(10);
});

test('the filter works from the keyboard alone', async ({ page }) => {
  const field = frame(page).getByLabel('Filter by title');
  await field.focus();
  await page.keyboard.type('rte');
  await expect(frame(page).locator('tbody tr:visible')).toHaveCount(1);
  await page.keyboard.press('Escape');
  await expect(field).toBeFocused();
});
