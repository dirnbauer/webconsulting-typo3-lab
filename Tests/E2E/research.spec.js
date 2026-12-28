import { expect, test } from "@playwright/test";
import AxeBuilder from "@axe-core/playwright";

const guide = "extensions/forschungsdatenbank/";
const atlas = guide + "forschungsatlas/";
const portal = "/de/" + atlas;

test.beforeEach(async ({ page }) => {
  // Isolate automated runs from upstream availability, quota and changing titles.
  await page.route(/r%5Brelated%5D=/i, route => route.fulfill({ json: {
    topic: "Stadtklima", fetched: "2026-10-10T09:00:00Z",
    items: [{ institution: "Testinstitut", title: "Urban heat", date: "2026-10-01", url: "https://example.org/", language: "en" }],
  } }));
  await page.goto(portal);
});

async function openFilters(panel) {
  const toggle = panel.locator(".d-solr-filters > summary");
  if (await toggle.isVisible() && !(await panel.locator(".d-solr-filters").evaluate(el => el.open))) {
    await toggle.press("Enter");
  }
}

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
  await openFilters(panel);
  const water = panel.getByRole("checkbox", { name: /Sauberes Trinkwasser/ });
  await water.focus();
  await water.press("Space");
  await expect(count).toContainText("55 Treffer");
  await expect(water).toBeFocused();
  await expect(water).toBeInViewport();
  await expect(panel.locator("[data-research-status][role=status]")).toContainText("55 Treffer");
  await expect(panel.locator(".list-facet:has(:focus-visible)")).toHaveCSS("outline-style", "solid");
  await expect(panel.locator('nav[aria-label="Ergebnisseiten"] li')).toHaveCount(6);
  await openFilters(panel);
  await expect(water).toBeChecked();
  const first = await cards.first().locator("h3").textContent();
  await panel.locator('nav a').first().press("Enter");
  await expect(count).toContainText("Seite 2 von 6");
  await expect(cards.first()).not.toContainText(first.trim());
  await openFilters(panel);
  await expect(water).toBeChecked();
  await panel.getByRole("checkbox", { name: /Forschungsprojekte/ }).check();
  await panel.getByLabel("Datum von").fill("2018-01-01");
  await panel.getByLabel("Datum bis").fill("2024-12-31");
  await expect(count).toContainText("11 Treffer");
  await expect(cards.filter({ hasText: "Publikation" })).toHaveCount(0);
  await openFilters(panel);
  await panel.getByLabel("Datum von").fill("2025-01-01");
  await expect(panel.getByRole("alert")).toContainText("Startdatum");
});

test("Icon facets keep the German labels on one line and counts aligned", async ({ page }) => {
  const width = page.viewportSize().width < 900 ? 320 : 900;
  await page.setViewportSize({ width, height: 800 });
  const panel = page.locator(".research");
  await openFilters(panel);
  const labels = panel.locator(".list-facet > span[lang]");
  await expect(labels).toHaveCount(8);
  await page.evaluate(() => document.fonts.ready);
  const wrapped = await labels.evaluateAll(items => items
    .filter(item => item.offsetHeight > Math.ceil(parseFloat(getComputedStyle(item).lineHeight))
      || item.scrollWidth > item.clientWidth)
    .map(item => item.textContent));
  expect(wrapped).toEqual([]);
  const counts = panel.locator(".list-facet [data-slot=badge]");
  const edges = await counts.evaluateAll(items => items.map(item => item.getBoundingClientRect().right));
  expect(new Set(edges).size).toBe(1);
});

test("Facet changes update in place, keep spacing and restore picks on deselection", async ({ page }) => {
  const panel = page.locator(".research");
  const bar = panel.locator('[data-slot="result-bar"]');
  await openFilters(panel);
  const heat = panel.getByRole("checkbox", { name: /Hitze in der Stadt/ });
  const water = panel.getByRole("checkbox", { name: /Sauberes Trinkwasser/ });
  await heat.check();
  await water.check();
  await expect(bar).toContainText("115 Treffer");
  await expect(panel.locator(".d-solr-filters")).toHaveJSProperty("open", true);
  for (const group of await panel.locator("fieldset:has(.list-facet)").all()) {
    const gap = await group.locator(".list-facet").evaluateAll(rows =>
      rows[1].getBoundingClientRect().top - rows[0].getBoundingClientRect().bottom);
    expect(gap).toBeGreaterThanOrEqual(4);
  }
  await heat.uncheck();
  await expect(bar).toContainText("55 Treffer");
  await water.uncheck();
  await expect(bar).toContainText("300 Treffer");
  await expect(panel.locator("article").first()).toContainText("Top Pick");
  await page.goBack();
  await expect(bar).toContainText("55 Treffer");
  await openFilters(panel);
  await expect(water).toBeChecked();
});

test("Research pagination shows up to ten consecutive pages without extra jump links", async ({ page }) => {
  const panel = page.locator(".research");
  const nav = panel.getByRole("navigation", { name: "Ergebnisseiten" });
  for (const [current, first] of [[3, 1], [15, 11], [30, 21]]) {
    await page.goto(portal + "?r%5Bp%5D=" + current);
    await expect(nav.getByRole("listitem")).toHaveCount(10);
    await expect(nav.locator('[aria-current="page"]')).toContainText(`Seite ${current} von 30`);
    const numbers = await nav.locator("li").evaluateAll(items => items.map(item => parseInt(item.innerText, 10)));
    expect(numbers).toEqual(Array.from({ length: 10 }, (_, i) => first + i));
    await expect(panel.locator('a[href="#suche"], a[href="#vergleich"]')).toHaveCount(0);
  }
  await nav.locator("a").first().click();
  await expect(panel.locator('[data-slot="result-bar"]')).toContainText("Seite 21 von 30");
});

test("Free text, empty results and reset work by keyboard", async ({ page }) => {
  const panel = page.locator(".research");
  const q = panel.getByRole("combobox", { name: "Suchbegriff" });
  await q.fill("Wasser");
  await q.press("Enter");
  await expect(panel.locator('[data-slot="result-bar"]')).toContainText("57 Treffer");
  await q.fill("keineergebnissehier");
  await q.press("Enter");
  await expect(panel).toContainText("Keine Treffer.");
  await expect(panel.locator('[data-slot="pagination"]')).toHaveCount(0);
  await panel.getByText("Filter löschen · Top Picks zuerst", { exact: true }).press("Enter");
  await expect(panel).toContainText("300 Treffer");
  await expect(q).toHaveValue("");
});

test("WCAG AA checks and reflow across colour schemes", async ({ page }) => {
  test.setTimeout(90000);
  await checkBothSchemes(page);
  const panel = page.locator(".research");
  await openFilters(panel);
  await expect(panel.locator("[data-filter-hint]")).toContainText("automatisch");
  await panel.getByRole("checkbox", { name: /Forschungsprojekte/ }).press("Space");
  await expect(panel.locator("[data-research-status]")).toContainText("102 Treffer");
  await checkBothSchemes(page);
});

test.describe("Server-rendered portal", () => {
  test.use({ javaScriptEnabled: false });
  test("combines topics and includes the end date without scripts", async ({ page }) => {
    const panel = page.locator(".research");
    await openFilters(panel);
    await panel.getByRole("checkbox", { name: /Hitze in der Stadt/ }).check();
    await panel.getByRole("checkbox", { name: /Sauberes Trinkwasser/ }).check();
    await panel.getByRole("button", { name: "Filter anwenden" }).click();
    await expect(panel.locator('[data-slot="result-bar"]')).toContainText("115 Treffer");
    await openFilters(panel);
    await panel.getByLabel("Datum von").fill("2026-10-05");
    await panel.getByLabel("Datum bis").fill("2026-10-05");
    await panel.getByRole("button", { name: "Filter anwenden" }).click();
    await expect(panel.locator("article").first()).toContainText("05.10.2026");
  });
});

test("Every card has a lead and routes to its own page or a named external source", async ({ page }) => {
  const panel = page.locator(".research");
  await expect(panel.locator("header h1")).toHaveText(/Wir forschen/);
  await expect(panel.locator("header p").last()).toContainText("Schulhof");
  const cards = panel.locator("article");
  await expect(cards.locator("h3 a")).toHaveCount(10);
  await expect(cards.locator(".research-lead").filter({ hasText: /\S/ })).toHaveCount(10);
  const external = cards.nth(3).getByRole("link");
  await expect(external).toHaveAccessibleName(/Safeguarding European wild pollinators.*Extern · doi.org/);
  await expect(external).toHaveAttribute("href", "https://doi.org/10.3030/101003476");
  const internal = cards.first().getByRole("link");
  const title = (await internal.textContent()).trim();
  const lead = await cards.first().locator(".research-lead").textContent();
  await internal.press("Enter");
  await expect(page).toHaveTitle(/Schulhof/);
  // Desiderio registers the keyboard handlers for the tabs on DOMContentLoaded.
  await page.waitForLoadState("domcontentloaded");
  await expect(page.locator("h1")).toHaveText(title);
  await expect(panel.locator(".research-detail .research-lead")).toHaveText(lead);
  await expect(panel.locator(".research-body")).toContainText("Schattenverlauf");
  await expect.poll(() => panel.locator(".research-intro img").evaluate(image => image.naturalWidth)).toBeGreaterThan(0);
  await expect(panel.locator(".research-more article")).toHaveCount(2);
  await expect(panel.locator(".research-more")).not.toContainText(title);
  await expect(panel.locator(".research-story")).toContainText("Sitzbank");
  await panel.getByRole("tab", { name: "9 Uhr" }).press("ArrowRight");
  await expect(panel.getByRole("tabpanel")).toContainText("45");
  await panel.getByText("Alle Werte als Tabelle").press("Enter");
  await expect(panel.getByRole("table")).toContainText("49");
  await expect(panel.locator("aside")).toContainText("Testinstitut");
  await checkBothSchemes(page);
  await panel.getByRole("link", { name: /Zum Forschungsatlas/ }).press("Enter");
  await expect(cards.first()).toContainText(title);
  const missing = await page.goto(portal + "?r%5Bid%5D=0");
  expect(missing.status()).toBe(404);
  await expect(page.locator("h1")).toHaveText("Beitrag nicht gefunden");
});

async function checkBothSchemes(page) {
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
}

test("Manual research selections keep editorial order and link to localised detail pages", async ({ page }) => {
  const titles = [
    "Nachtfalter im Licht der Straßenlaternen",
    "Wie viel Schatten braucht ein Schulhof?",
    "Wie viel Brot braucht ein Dorf?",
  ];
  for (const prefix of ["de/", "", "hu/", "zh/"]) {
    await page.goto("/" + prefix + guide);
    const list = page.locator("main .research-selection");
    const cards = list.locator("li[data-slot=card]");
    await expect(cards.locator("h3")).toHaveText(titles);
    await expect(cards.locator("img:visible")).toHaveCount(titles.length);
    expect(await cards.evaluateAll(rows => rows.every(row => row.scrollWidth <= row.clientWidth))).toBe(true);
    const links = list.getByRole("link");
    await expect(links).toHaveCount(titles.length);
    for (const link of await links.all()) {
      const url = new URL(await link.getAttribute("href"), page.url());
      expect(url.pathname).toBe("/" + prefix + atlas);
      expect(url.searchParams.get("r[id]")).toMatch(/^[1-9]\d*$/);
    }
    await links.first().press("Enter");
    await expect(page.locator(".research-detail h1")).toHaveText(titles[0]);
  }
});

test("Website tools includes the captioned research walkthrough and transcript", async ({ page }) => {
  await page.goto("/de/" + guide);
  const main = page.locator("main");
  await expect(main.getByRole("heading", { level: 1 })).toHaveText("Forschungsatlas in TYPO3");
  await expect(main.getByRole("link", { name: /Forschungsatlas öffnen/ })).toHaveAttribute("href", portal);
  const movie = main.locator("video");
  await expect(movie.locator('track[default]')).toHaveAttribute('srclang', 'de');
  await expect(movie.locator('track')).toHaveCount(4);
  await expect(main).toContainText("Mit „Übernehmen“ wird der Beitrag öffentlich.");
  await checkBothSchemes(page);
  await main.getByRole("button", { name: /Video abspielen/ }).press("Enter");
  await expect.poll(() => movie.evaluate(video => video.currentTime)).toBeGreaterThan(0);
  for (const language of ['de', 'en', 'hu', 'zh']) {
    const track = movie.locator(`track[srclang="${language}"]`);
    // Browsers load disabled caption tracks only after they are selected.
    await track.evaluate(element => {
      if (element.track.mode === 'disabled') element.track.mode = 'hidden';
    });
    await expect.poll(() => track.evaluate(element => element.track.cues?.length)).toBe(20);
  }
});

test("Desiderio Solr suggestions, active filters, sort and page size", async ({ page }) => {
  const panel = page.locator(".research");
  const input = panel.getByRole("combobox", { name: "Suchbegriff" });
  await input.fill("Schulhof");
  await expect(panel.getByRole("option").first()).toContainText("Wie viel Schatten braucht ein Schulhof?");
  await input.press("ArrowDown");
  await input.press("Enter");
  await expect(panel.locator(".research-detail h1")).toHaveText("Wie viel Schatten braucht ein Schulhof?");
  await panel.getByRole("link", { name: /Zum Forschungsatlas/ }).click();
  await expect(input).toHaveValue("Schulhof");
  await input.fill("Trinkwasser");
  await input.press("Enter");
  await expect(panel.locator(".results-highlight").first()).toHaveText(/trinkwasser/i);
  await panel.getByRole("link", { name: /Filter entfernen .*Trinkwasser/ }).click();
  await expect(panel.locator('[data-slot="result-bar"]')).toContainText("300 Treffer");
  await panel.locator(".research-actions summary").first().click();
  await panel.getByRole("link", { name: "Älteste zuerst" }).click();
  await expect(panel.locator("article time").first()).toHaveText("05.01.2017");
  await panel.locator(".research-actions summary").last().click();
  await panel.getByRole("link", { name: "20 pro Seite" }).click();
  await expect(panel.locator(".research-cards article")).toHaveCount(20);
  await expect(panel.locator('[data-slot="result-bar"]')).toContainText("Seite 1 von 15");
  await panel.locator('[data-slot="pagination"] a').last().click();
  await expect(panel.locator('[data-slot="result-bar"]')).toContainText("Seite 10 von 15");
  await expect(panel.locator(".research-cards article")).toHaveCount(20);
  await expect(panel.locator(".research-actions summary").first()).toContainText("Älteste zuerst");
});

test("Former atlas links retain their language, project and search term", async ({ request }) => {
  for (const prefix of ["de/", "", "hu/", "zh/"]) {
    for (const name of ["forschungsatlas", "forschungsatlas/", "forschungsportal", "forschungsportal/"]) {
      const response = await request.get("/" + prefix + "resources/" + name + "?r%5Bid%5D=10&r%5Bq%5D=Schulhof", { maxRedirects: 0 });
      expect(response.status()).toBe(301);
      const url = new URL(response.headers().location, response.url());
      expect(url.origin).toBe(new URL(response.url()).origin);
      expect(url.pathname).toBe("/" + prefix + atlas);
      expect(url.searchParams.has("cHash")).toBe(false);
      expect(url.searchParams.get("r[id]")).toBe("10");
      expect(url.searchParams.get("r[q]")).toBe("Schulhof");
    }
  }
});

test("Atlas topics and interface follow the site language while source texts keep theirs", async ({ page }) => {
  for (const [prefix, title, topic, count] of [
    ["de/", "Forschungsatlas", "Hitze in der Stadt", "300 Treffer"],
    ["", "Research Atlas", "Urban heat", "300 results"],
    ["hu/", "Kutatási atlasz", "Városi hőség", "300 találat"],
    ["zh/", "科研图谱", "城市高温", "300 条结果"],
  ]) {
    await page.goto("/" + prefix + atlas);
    await expect(page.locator('[data-slot="breadcrumb"] a').last()).toHaveAttribute("href", "/" + prefix + guide);
    const panel = page.locator(".research");
    await expect(panel.locator(".research-kicker")).toHaveText(title);
    await expect(panel.locator("[data-slot=result-bar]")).toContainText(count);
    await expect(panel.locator(".research-topic").first()).toContainText(topic);
    await expect(panel.locator(".research-topic svg:visible")).toHaveCount(10);
    await openFilters(panel);
    await expect(panel.locator(".list-facet svg:visible")).toHaveCount(8);
    await expect(panel.locator(".research-topic").first().locator("svg:visible")).toHaveAttribute("data-icon-name", "sun");
    await expect(panel.locator("article").nth(3).locator("h3 span[lang=en]")).toContainText("Safeguarding European wild pollinators");
    await expect(panel.locator("article").nth(3).locator(".research-lead span[lang=de]")).toHaveCount(1);
    await panel.locator("article h3 a").first().click();
    await expect(panel.locator(".research-detail .research-topic")).toContainText(topic);
  }
});

test("Solr updates keep the search field and restore the query and results through history", async ({ page }) => {
  const panel = page.locator(".research");
  const input = panel.getByRole("combobox");
  await input.evaluate(el => el.dataset.kept = "yes");
  await input.fill("Wasser");
  await input.press("Enter");
  const bar = panel.locator("[data-slot=result-bar]");
  await expect(bar).toContainText("57 Treffer");
  await expect(input).toHaveAttribute("data-kept", "yes");
  await expect(page).toHaveURL(/Wasser/);
  await panel.locator(".d-pagination a").first().click();
  await expect(bar).toContainText("Seite 2 von 6");
  await page.goBack();
  await expect(bar).toContainText("Seite 1 von 6");
  await page.goBack();
  await expect(bar).toContainText("300 Treffer");
  await expect(input).toHaveValue("");
  await page.goForward();
  await expect(input).toHaveValue("Wasser");
  await expect(bar).toContainText("57 Treffer");
  await expect(input).toHaveAttribute("data-kept", "yes");
});
