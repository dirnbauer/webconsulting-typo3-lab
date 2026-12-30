import { test, expect } from '@playwright/test';

for (const [prefix, option, warning] of [
  ['/', 'Also translate', 'without a separate editorial review'],
  ['/de/', 'Auch übersetzen', 'ohne weitere redaktionelle Prüfung'],
  ['/hu/', 'Also translate', 'külön szerkesztői ellenőrzés nélkül'],
  ['/zh/', 'Also translate', '发布前不会再由编辑审核译文'],
]) {
  test('Easy Workspace explains automatic publication at ' + prefix, async ({ page }) => {
    await page.goto(prefix + 'extensions/easy-workspace/');
    await expect(page.locator('main .hero-saas')).toContainText('Autotranslate');
    const notice = page.locator('main .content-highlight');
    await expect(notice.getByText(option, { exact: true })).toBeVisible();
    await expect(notice.getByText(warning, { exact: true })).toBeVisible();
  });
}
