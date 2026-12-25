import { expect, test } from "@playwright/test";

test.describe.configure({ timeout: 90_000 });

const events = "/extensions/events/";
const search = events + "solr-search/";
const results = "main .search-result";
const quick = "main .d-solr-search__command nav";

test("the Solr list pages through conferences by date and suggests event details", async ({ page }) => {
  await page.goto(events);
  await page.locator(`main .benefit-cards__title-link[href="${search}"]`).click();
  await expect(page.locator("main [data-slot=result-bar]")).toContainText("Found 24 results");
  const links = page.locator(results + " h3 a");
  await expect(links.first()).toHaveAttribute("href", events + "event/ai-zurich-2027/");
  const urls = [];
  for (const count of [10, 10, 4]) {
    if (urls.length) await page.locator('main .solr-pagination a[rel="next"]').click();
    await expect(links).toHaveCount(count);
    urls.push(...await links.evaluateAll(nodes => nodes.map(node => node.pathname)));
  }
  expect(new Set(urls).size).toBe(24);
  expect(urls.every(url => url.startsWith(events + "event/"))).toBe(true);
  await page.goto(search);
  const sorting = page.locator("#tx-solr-sorting");
  await sorting.locator("summary").click();
  await sorting.getByRole("link", { name: /Start date/ }).click();
  await expect(links.first()).toHaveAttribute("href", urls.at(-1));
  await page.getByRole("combobox", { name: "Search events" }).fill("Berlin");
  const options = page.locator("main .d-solr-suggest__option--document");
  await expect(options).toHaveCount(1);
  await options.filter({ hasText: "AI in the Town Hall" }).click();
  await expect(page).toHaveURL(/\/events\/event\/ai-berlin-2027\/$/);
});

test("month and price filters can be combined from the filter panel", async ({ page }) => {
  await page.goto(search);
  const filters = page.locator("main .d-solr-filters");
  for (const [label, count] of [["February 2027", 2], ["Free of charge", 1]]) {
    const toggle = filters.locator("summary").first();
    if (await toggle.isVisible() && !(await filters.evaluate(el => el.open))) await toggle.click();
    await filters.locator("label").filter({ hasText: label }).click();
    await expect(page.locator(results)).toHaveCount(count);
  }
  await expect(page.locator(results)).toContainText("AI in the Town Hall");
  await expect(page.locator("#tx-solr-facets-in-use .remove-facet-option")).toHaveCount(2);
});

test("a new query preserves filters, and an empty result offers a reset", async ({ page }) => {
  await page.goto(search);
  await page.locator(quick).getByRole("link", { name: "February 2027" }).click();
  await expect(page.locator(results)).toHaveCount(2);
  const input = page.getByRole("combobox", { name: "Search events" });
  await input.fill("Berlin");
  await page.locator("main .tx-solr-submit").click();
  await expect(page.locator(results)).toHaveCount(1);
  await expect(page.locator(results)).toContainText("AI in the Town Hall");
  await expect(page.locator("#tx-solr-facets-in-use .remove-facet-option")).toHaveCount(1);
  await input.fill("xyzzzz123");
  await page.locator("main .tx-solr-submit").click();
  await expect(page.locator("main .d-solr-no-results")).toBeVisible();
  await page.getByRole("link", { name: "Show all events" }).click();
  await expect(page.locator("main [data-slot=result-bar]")).toContainText("Found 24 results");
});

for (const [prefix, labels] of [
  ["", ["List with filters", "Month calendar", "Keyword and date search", "Solr search with filters"]],
  ["/de", ["Liste mit Filtern", "Monatskalender", "Stichwort- und Datumssuche", "Solr-Suche mit Filtern"]],
  ["/zh", ["带筛选的列表", "月历", "按关键词和日期搜索", "Solr 多条件搜索"]],
  ["/hu", ["Szűrhető lista", "Havi naptár", "Kulcsszó és dátum szerinti keresés", "Solr-keresés szűrőkkel"]],
]) {
  test(`event navigation and filters in ${prefix || "English"}`, async ({ page, isMobile }) => {
    if (isMobile) await page.setViewportSize({ width: 320, height: 800 });
    // The menu stops at the event calendar; its page leads to the four views.
    await page.goto(prefix + events);
    await expect(page.locator(".lab-film-stage .hero__actions a")).toHaveText(labels);
    await page.goto(prefix + search);
    const examples = page.locator(quick + " a");
    for (const [index, count] of [1, 2, 7].entries()) {
      await examples.nth(index).click();
      await expect(page.locator(results)).toHaveCount(count);
      await expect(page.locator(results + " h3 a").first()).toHaveAttribute("href", new RegExp("^" + prefix + events + "event/"));
      expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
    }
  });
}
