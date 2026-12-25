import { expect, test } from "@playwright/test";

test("a focused chart keeps focus but leaves the tab order when it fits", async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 900 });
  const response = await page.goto("/desiderio/content-elements/data-dashboards/");
  test.skip(response?.status() === 404, "The dashboard examples have not been seeded.");
  const chart = page.locator(".chart-area__figure[data-d-scroll-region]").first();
  const overflows = () => chart.evaluate((el) => el.scrollWidth > el.clientWidth + 1);
  await expect.poll(overflows).toBe(true);
  await expect(chart).toHaveAttribute("tabindex", "0");
  await chart.focus();
  await page.keyboard.press("ArrowRight");
  await expect.poll(() => chart.evaluate((el) => el.scrollLeft)).toBeGreaterThan(0);

  await page.setViewportSize({ width: 1440, height: 900 });
  await expect.poll(overflows).toBe(false);
  await expect(chart).not.toHaveAttribute("tabindex", "0");
  await expect(chart).toBeFocused();
  await page.keyboard.press("Tab");
  await expect(chart).not.toBeFocused();
  await expect(chart).not.toHaveAttribute("tabindex", "0");

  await page.setViewportSize({ width: 320, height: 900 });
  await expect.poll(overflows).toBe(true);
  await expect(chart).toHaveAttribute("tabindex", "0");
});
