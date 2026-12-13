import { expect, test } from "@playwright/test";

test("Skillflow keeps its filters beside the list or behind the mobile toggle", async ({ page }) => {
  await page.goto("/ai/agentic-skills/find/");
  const finder = page.locator(".sf-search--site");
  const aside = finder.locator(".sf-search__aside");
  const toggle = finder.locator(".sf-finder-toggle");
  const mobile = page.viewportSize().width < 960;
  if (mobile) {
    await expect(aside).toBeHidden();
    await toggle.click();
  } else {
    await expect(toggle).toBeHidden();
    const sidebar = await aside.boundingBox();
    const list = await finder.locator(".sf-list").boundingBox();
    expect(sidebar.x + sidebar.width).toBeLessThan(list.x);
  }
  await expect(aside.locator(".sf-topics")).toBeVisible();
  await expect(aside.locator(".sf-filter")).toHaveCount(5);
  await finder.locator("[data-skillflow-search-input]").fill("security");
  await expect(finder.locator("[data-skillflow-search-status]")).toContainText("security", { timeout: 15000 });
  await expect(aside).toBeVisible();
  await aside.locator('[data-skillflow-filter="audience"] summary').click();
  await aside.locator('[data-skillflow-filter="audience"] .sf-option').first().click();
  await expect(finder.locator(".sf-active__chip").first()).toBeVisible();
  if (mobile) await toggle.click();
  await finder.locator(".sf-sort summary").click();
  const panel = await finder.locator(".sf-sort .sf-filter__panel").boundingBox();
  expect(panel.x).toBeGreaterThanOrEqual(0);
  expect(panel.x + panel.width).toBeLessThanOrEqual(page.viewportSize().width);
  await expect(finder.locator(".sf-row__link").first()).toHaveAttribute("href", /\/find\/skill\//);
});
