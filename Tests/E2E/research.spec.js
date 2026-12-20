import { expect, test } from "@playwright/test";
import AxeBuilder from "@axe-core/playwright";

const portal = "/de/resources/forschungsportal/";

test.beforeEach(async ({ page }) => {
  // Isolate automated runs from upstream availability, quota and changing titles.
  await page.route(/r%5Brelated%5D=/i, route => route.fulfill({ json: {
    topic: "Stadtklima", fetched: "2026-10-10T09:00:00Z",
    items: [{ institution: "Testinstitut", title: "Urban heat", date: "2026-10-01", url: "https://example.org/", language: "en" }],
  } }));
  await page.goto(portal);
});

test("Editorial picks lead one paged list and filters search the entire index", async ({ page }) => {
  const panel = page.locator(".research");
  const count = panel.locator('[data-slot="result-bar"]');
  const cards = panel.locator("article");
  await expect(count).toContainText("300 Treffer");
  await expect(cards).toHaveCount(10);
  await expect(cards.first()).toContainText("Wie viel Schatten braucht ein Schulhof?");
  await expect(cards.nth(5)).toContainText("Top Pick");
  await expect(cards.nth(6)).not.toContainText("Top Pick");
  await expect(panel.locator("aside")).toContainText("Testinstitut");
  const topics = panel.locator(".research-topics [data-slot=badge]");
  const counts = (await topics.allTextContents()).map(s => parseInt(s, 10));
  expect(counts).toEqual([60, 55, 52, 47, 46, 40]);
  const water = panel.getByRole("checkbox", { name: /Sauberes Trinkwasser/ });
  await water.focus();
  await water.press("Space");
  await panel.getByRole("button", { name: "Filter anwenden" }).press("Enter");
  await expect(count).toContainText("55 Treffer");
  await expect(water).toBeChecked();
  const first = await cards.first().locator("h3").textContent();
  await panel.locator('nav a').first().press("Enter");
  await expect(count).toContainText("Seite 2 von 6");
  await expect(cards.first()).not.toContainText(first.trim());
  await expect(water).toBeChecked();
  await panel.getByRole("checkbox", { name: /Forschungsprojekte/ }).check();
  await panel.getByLabel("Datum von").fill("2018-01-01");
  await panel.getByLabel("Datum bis").fill("2024-12-31");
  await panel.getByRole("button", { name: "Suchen", exact: true }).click();
  await expect(count).toContainText("11 Treffer");
  await expect(cards.filter({ hasText: "Publikation" })).toHaveCount(0);
  await panel.getByLabel("Datum von").fill("2025-01-01");
  await panel.getByRole("button", { name: "Suchen", exact: true }).click();
  await expect(panel.getByRole("alert")).toContainText("Startdatum");
});

test("Free text, empty results and reset work by keyboard", async ({ page }) => {
  const panel = page.locator(".research");
  const q = panel.getByRole("searchbox");
  await q.fill("Wasser");
  await q.press("Enter");
  await expect(panel.locator('[data-slot="result-bar"]')).toContainText("56 Treffer");
  await q.fill("keineergebnissehier");
  await q.press("Enter");
  await expect(panel).toContainText("Keine Treffer.");
  await panel.getByText("Filter löschen · Top Picks zuerst", { exact: true }).press("Enter");
  await expect(panel).toContainText("300 Treffer");
  await expect(q).toHaveValue("");
});

test("WCAG AA checks and reflow across colour schemes", async ({ page }) => {
  test.setTimeout(90000);
  const width = page.viewportSize().width < 700 ? 320 : 1360;
  await page.setViewportSize({ width, height: 900 });
  for (const mode of ["light", "dark"]) {
    const switcher = page.locator("[data-d-theme-switch]");
    await switcher.locator("summary").press("Enter");
    await switcher.locator(`[data-d-theme-option="${mode}"]`).press("Enter");
    await expect(page.locator("html")).toHaveCSS("color-scheme", mode);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
    const results = await new AxeBuilder({ page })
      .withTags(["wcag2a", "wcag2aa", "wcag21a", "wcag21aa", "wcag22aa"]).analyze();
    expect(results.violations).toEqual([]);
  }
});

test.describe("Server-rendered portal", () => {
  test.use({ javaScriptEnabled: false });
  test("combines topics and includes the end date without scripts", async ({ page }) => {
    const panel = page.locator(".research");
    await panel.getByRole("checkbox", { name: /Hitze in der Stadt/ }).check();
    await panel.getByRole("checkbox", { name: /Sauberes Trinkwasser/ }).check();
    await panel.getByRole("button", { name: "Filter anwenden" }).click();
    await expect(panel.locator('[data-slot="result-bar"]')).toContainText("115 Treffer");
    await panel.getByLabel("Datum von").fill("2026-10-05");
    await panel.getByLabel("Datum bis").fill("2026-10-05");
    await panel.getByRole("button", { name: "Filter anwenden" }).click();
    await expect(panel.locator("article").first()).toContainText("05.10.2026");
  });
});
