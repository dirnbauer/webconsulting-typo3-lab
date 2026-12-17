import { expect, test } from "@playwright/test";

for (const [path, width, target, request] of [
  ["/target-groups/success-stories/category/", 1350, "#main-content", "**/Components.entry-*.js"],
  ["/ai/agentic-skills/find/", 412, ".sf-search__region", "**/skill-finder.js*"],
  ["/camino/", 412, ".hero__image img", "**/fileadmin/**/*.webp"],
]) {
  test(`${path} reserves space before the first screen finishes loading`, async ({ page }) => {
    await page.setViewportSize({ width, height: 900 });
    let unblock;
    const ready = new Promise((resolve) => { unblock = resolve; });
    let intercepted = false;
    await page.route(request, async (route) => {
      intercepted = true;
      await ready;
      await route.continue();
    });
    try {
      await page.goto(path, { waitUntil: "commit" });
      const element = page.locator(target);
      await element.waitFor({ state: "attached" });
      await expect.poll(() => intercepted).toBe(true);
      await page.evaluate(() => document.fonts.ready);
      // Measure against the container so font changes in other sections do
      // not mask or inflate the shift of the element under test.
      const position = () => element.evaluate((el) => {
        if (el.matches(".sf-search__region")) {
          return el.getBoundingClientRect().top - el.closest(".sf-search").getBoundingClientRect().top;
        }
        if (el.matches("img")) return el.getBoundingClientRect().height;
        return el.getBoundingClientRect().top;
      });
      const before = await position();
      unblock();
      await page.waitForLoadState("load");
      expect(before).toBeGreaterThan(0);
      expect(Math.abs(await position() - before)).toBeLessThan(3);
      await expect(page.locator("html")).not.toHaveAttribute("data-d-booting", "");
    } finally {
      unblock();
    }
  });
}

test.describe("No scripts", () => {
  test.use({ javaScriptEnabled: false });
  test("navigation wraps and the mobile filters remain available", async ({ page }) => {
    await page.setViewportSize({ width: 1100, height: 860 });
    await page.goto("/target-groups/success-stories/category/");
    const list = page.locator(".desiderio-header__nav-list");
    await expect(list).toHaveCSS("flex-wrap", "wrap");
    await expect(list).toHaveCSS("max-height", "none");
    await page.setViewportSize({ width: 375, height: 860 });
    await page.goto("/ai/agentic-skills/find/");
    await expect(page.locator(".sf-search__aside .sf-filters__label")).toBeVisible();
  });
});

test("the T3 Ops hero serves a smaller source at phone width", async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 860 });
  await page.goto("/software/t3-ops/");
  const img = page.locator(".hero-saas__dashboard").first();
  await img.evaluate((el) => el.decode());
  expect(await img.evaluate((el) => el.srcset.split(",").length)).toBeGreaterThan(2);
  expect(await img.evaluate((el) => el.currentSrc !== el.src)).toBe(true);
});

test("Astryx honours the saved scheme before first paint without inline scripts", async ({ page }) => {
  await page.addInitScript(() => {
    localStorage.setItem("g-scheme", "dark");
    window.policyViolations = [];
    document.addEventListener("securitypolicyviolation", (event) => {
      if (event.blockedURI === "inline") window.policyViolations.push(event.effectiveDirective);
    });
    document.addEventListener("readystatechange", () => {
      if (document.readyState === "interactive") {
        window.earlyScheme = document.documentElement.classList.contains("dark");
      }
    });
  });
  await page.goto("/astryx-typo3/?utm_source=layout-test");
  const boot = page.locator('head script[src*="/scheme-boot.js"]');
  await expect(boot).toHaveAttribute("data-scheme", await page.locator("body").getAttribute("data-color-scheme"));
  expect(await page.evaluate(() => window.earlyScheme)).toBe(true);
  await expect(page.locator("p.site-trademark-notice")).toHaveCSS("font-size", "12px");
  expect(await page.evaluate(() => window.policyViolations)).toEqual([]);
});
