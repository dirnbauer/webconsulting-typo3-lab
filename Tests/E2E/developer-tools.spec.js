import AxeBuilder from "@axe-core/playwright";
import { expect, test } from "@playwright/test";

// The Developer tools section of the Desiderio site
// (sitepackage:seed-developer-tools, translated with sitepackage:content:translate).
const PAGES = [
  "/developers/",
  "/developers/openidea-t3-idea/",
  "/developers/t3-code/",
  "/developers/software-factories/",
  "/developers/software-factories/devin/",
  "/developers/local-models/",
  "/developers/local-models/inkling-small/",
  "/developers/local-models/qwen-4-35b/",
  "/developers/local-models/deepseek-v4-1-flash-1214/",
  "/developers/local-models/mistral-5-flash/",
  "/developers/local-models/mistral-5-nano/",
  "/developers/local-models/hardware/",
  "/developers/local-models/german-providers/",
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
      await expect(page.locator(`[data-d-primary-nav] a[href="${prefix}/developers/"]`)).toHaveCount(1);
      await expect(page.locator("main")).toContainText(/Sources|Quellen|来源|Források/);

      await page.waitForLoadState("load");
      if (path === "/developers/local-models/") {
        await expect(page.locator('main a[href="' + prefix + path + 'german-providers/"]').first()).toBeVisible();
      }
      if (path === "/developers/local-models/german-providers/") {
        const main = page.locator("main");
        await expect(main).toContainText("GLM 5.3 Flash");
        await expect(main).toContainText("78–114");
        await expect(main).toContainText("203–215");
        await expect(main).toContainText("DeepSeek V4.1 Flash 1214");
        await expect(main).toContainText("Qwen4 35B-A3B");
        await expect(main).not.toContainText(/Qwen3|GLM[ -]5\.3(?![ -]Flash)|Bienenelfe|gpt-oss|Mistral|Kolibri/i);
        const catalogue = main.locator("table").filter({ hasText: "GLM 5.3 Flash" }).filter({ hasText: "NVFP4" });
        const missing = { "": "Not listed", "/de": "Nicht gelistet", "/zh": "未列出", "/hu": "Nem szerepel" }[prefix];
        const unknown = { "": "Not disclosed", "/de": "Keine Angabe", "/zh": "未说明", "/hu": "Nincs adat" }[prefix];
        await expect(catalogue.getByRole("rowheader")).toHaveText(["DeepSeek V4.1 Flash 1214", "Qwen4 35B-A3B", "GLM 5.3 Flash"]);
        await expect(catalogue.getByRole("cell")).toHaveText([
          missing, unknown, missing, missing, unknown,
          "FP8", "NVFP4", missing, missing, "FP8",
          "NVFP4", missing, missing, missing, missing,
        ]);
        for (const anchor of ["speed", "setup"]) {
          await expect(main.locator("#" + anchor)).toHaveCount(1);
        }
      }
      if (path.startsWith("/developers/local-models/") && !/\/(hardware|german-providers)\/$/.test(path)) {
        if (path !== "/developers/local-models/") {
          const main = page.locator("main");
          await expect(main.locator(".stats__grid").first().locator(".stats__item")).toHaveCount(3);
          const video = main.locator("video.feature-video__native");
          await expect(video).toHaveCount(1);
          await expect(video).toHaveAttribute("poster", /\S+/);
          await expect(video.locator('source[type="video/mp4"]')).toHaveAttribute("src", /\.mp4$/);
          for (const language of ["en", "de", "zh", "hu"]) {
            await expect(video.locator(`track[srclang="${language}"]`)).toHaveCount(1);
          }
          const contentOrder = await main.locator(".hero-saas, video.feature-video__native, .lab-comparison").evaluateAll(
            (elements) => elements.map((element) => ["hero-saas", "feature-video__native", "lab-comparison"]
              .find((className) => element.classList.contains(className))),
          );
          expect(contentOrder).toEqual(["hero-saas", "feature-video__native", "lab-comparison"]);
        }
        const comparison = page.locator(".lab-comparison");
        await expect(comparison.locator("figure")).toHaveCount(2);
        await expect(comparison.getByRole("combobox")).toBeVisible();
        await expect(comparison.locator(".lab-ranking li.is-active").first()).toBeVisible();
        await expect(comparison.locator(".lab-dot.is-active").first()).toBeVisible();
        await expect(comparison.locator(".lab-scatter polyline")).toHaveAttribute("points", /\d+,\d+/);
        if (path.includes("mistral-5-")) {
          const model = path.includes("flash") ? "Mistral 5 Flash" : "Mistral 5 Nano";
          await expect(comparison.locator(".lab-ranking li.is-active")).toContainText(model);
          await expect(comparison.locator(".lab-dot.is-active")).toContainText(model);
          await expect(page.locator('main a[href="#intelligence"]')).toHaveCount(1);
        }
      }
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
    const response = await page.goto(`${prefix}/developers/`, { waitUntil: "load" });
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
    }, `${prefix}/developers/`);
    expect(header.inBar).toBe(true);
    expect(header.rows).toBe(1);
  });
}

test("choosing a model changes the highlight in both figures", async ({ page }) => {
  const response = await page.goto("/de/developers/local-models/mistral-5-flash/");
  test.skip(response?.status() === 404, "The model guides have not been seeded.");
  const chart = page.locator(".lab-comparison");
  const picker = chart.getByRole("combobox", { name: "Modell hervorheben" });
  const nano = picker.locator("option").filter({ hasText: "Mistral 5 Nano" });
  await picker.selectOption(await nano.getAttribute("value"));
  await expect(chart.locator(".lab-ranking li.is-active")).toContainText("Mistral 5 Nano");
  await expect(chart.locator(".lab-dot.is-active")).toContainText("Mistral 5 Nano");
  await expect(chart.locator(".lab-dot.is-active span")).toBeVisible();
});

test("the T3 Code guide stays legible when scrolling stops mid-reveal", async ({ page }) => {
  await page.emulateMedia({ reducedMotion: "no-preference" });
  const response = await page.goto("/developers/t3-code/");
  test.skip(response?.status() === 404, "The Developer tools section has not been seeded.");
  const section = page.locator(".textmedia--media-left > .desiderio-container").first();
  await expect(section).toBeAttached();
  const opacity = await section.evaluate(async (container) => {
    await document.fonts.ready;
    // The animation runs for the first 28% of entry. The heading can be
    // below the illustration on mobile, so measure their shared container.
    const entry = Math.min(innerHeight, container.offsetHeight);
    window.scrollBy({ top: container.getBoundingClientRect().top - innerHeight + entry * 0.14, behavior: "instant" });
    await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
    return getComputedStyle(container).opacity;
  });
  await expect(section).toBeInViewport();
  expect(opacity).toBe("1");
  const heading = section.getByRole("heading").first();
  await heading.scrollIntoViewIfNeeded();
  await expect(heading).toBeInViewport();
  await expect(section).toHaveCSS("opacity", "1");
});
