import AxeBuilder from "@axe-core/playwright";
import { expect, test } from "@playwright/test";

// The Developer tools section of the Desiderio site
// (sitepackage:seed-developer-tools, translated with sitepackage:content:translate).
const PAGES = [
  "/developer-tools/",
  "/developer-tools/openidea-t3-idea/",
  "/developer-tools/t3-code/",
  "/developer-tools/local-models/",
  "/developer-tools/local-models/inkling-small/",
  "/developer-tools/local-models/qwen-4-35b/",
  "/developer-tools/local-models/hardware/",
];
const LANGUAGES = ["", "/de", "/zh", "/hu"];

for (const prefix of LANGUAGES) {
  for (const path of PAGES) {
    const url = `${prefix}${path}`;

    test(`${url} renders with one h1, its menu entry and no serious accessibility findings`, async ({ page }) => {
      const browserErrors = [];
      const failedRequests = [];
      page.on("pageerror", (error) => browserErrors.push(error.message));
      page.on("console", (message) => {
        if (message.type() === "error") {
          browserErrors.push(message.text());
        }
      });
      page.on("response", (response) => {
        const requested = new URL(response.url());
        if (requested.hostname.endsWith(".ddev.site") && response.status() >= 400) {
          failedRequests.push(`${response.status()} ${response.url()}`);
        }
      });

      const response = await page.goto(url, { waitUntil: "domcontentloaded" });
      expect(response, "navigation returned no response").not.toBeNull();
      test.skip(response.status() === 404, `${url} does not exist yet: run sitepackage:seed-developer-tools.`);
      expect(response.status()).toBe(200);

      await expect(page.locator("h1")).toHaveCount(1);
      // The section's entry in the main menu (in the bar, in "More" or in the burger panel).
      await expect(page.locator(`[data-d-primary-nav] a[href="${prefix}/developer-tools/"]`)).toHaveCount(1);
      await expect(page.locator("main")).toContainText(/Sources|Quellen|来源|Források/);

      await page.waitForLoadState("load");
      const accessibility = await new AxeBuilder({ page })
        .withTags(["wcag2a", "wcag2aa", "wcag21aa", "wcag22aa"])
        .analyze();
      const seriousViolations = accessibility.violations
        .filter((violation) => violation.impact === "serious" || violation.impact === "critical")
        .map((violation) => `${violation.id}: ${violation.nodes.map((node) => node.target.join(" ")).join(", ")}`);
      expect(seriousViolations).toEqual([]);

      expect(failedRequests).toEqual([]);
      expect(browserErrors).toEqual([]);
    });

    test(`${url} has no horizontal overflow at 390 px`, async ({ page }) => {
      await page.setViewportSize({ width: 390, height: 844 });
      const response = await page.goto(url, { waitUntil: "load" });
      test.skip(response?.status() === 404, `${url} does not exist yet: run sitepackage:seed-developer-tools.`);
      const horizontalOverflow = await page.evaluate(
        () => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
      );
      expect(horizontalOverflow).toBe(false);
    });
  }

  test(`${prefix || "/en"}: at 1280 px the header keeps one row and shows Developer tools in the bar`, async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    const response = await page.goto(`${prefix}/developer-tools/`, { waitUntil: "load" });
    test.skip(response?.status() === 404, "The Developer tools section has not been seeded.");
    await page.evaluate(() => document.fonts.ready);
    const header = await page.evaluate((href) => {
      const nav = document.querySelector("[data-d-primary-nav]");
      const list = nav.querySelector(".desiderio-header__nav-list");
      const link = nav.querySelector(`a[href="${href}"]`);
      const barItems = [...list.children].filter((item) => !item.hidden && !item.closest("[data-d-nav-more-list]"));
      return {
        inBar: link !== null && link.closest("[data-d-nav-more-list]") === null,
        rows: new Set(barItems.map((item) => Math.round(item.getBoundingClientRect().top))).size,
      };
    }, `${prefix}/developer-tools/`);
    expect(header.inBar).toBe(true);
    expect(header.rows).toBe(1);
  });
}
