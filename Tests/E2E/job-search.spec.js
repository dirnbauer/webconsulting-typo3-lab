import { expect, test } from "@playwright/test";

const search = "/desiderio/extensions/jobs/search/";
const results = "main .search-result";

test("search suggestions open postings and a new keyword preserves both filters", async ({ page }) => {
  await page.goto("/desiderio/extensions/jobs/");
  await page.locator(`main .hero__actions a[href="${search}"]`).click();
  const input = page.getByRole("combobox", { name: "Search jobs" });
  await expect(page.locator("main [data-slot=result-bar]")).toContainText("Found 40 results");
  await input.fill("PHP");
  const suggestions = page.locator("main .d-solr-suggest__option--document");
  await expect(suggestions).toHaveCount(2);
  await suggestions.filter({ hasText: "PHP Developer" }).click();
  await expect(page).toHaveURL(/\/desiderio\/extensions\/jobs\/detail\/php-developer-budapest\//);

  await page.goto(search);
  await page.getByRole("link", { name: "Part-time in Vienna" }).click();
  await expect(page.locator(results)).toHaveCount(2);
  await input.fill("PHP");
  await page.locator("main .tx-solr-submit").click();
  await expect(page.locator(results)).toHaveCount(1);
  await expect(page.locator(results)).toContainText("TYPO3 Developer");
  await expect(page.locator("#tx-solr-facets-in-use .remove-facet-option")).toHaveCount(2);
  await input.fill("xyzzzz123");
  await page.locator("main .tx-solr-submit").click();
  await expect(page.locator("main .d-solr-no-results")).toBeVisible();
  await page.getByRole("link", { name: "Show all jobs" }).click();
  await expect(page.locator("main [data-slot=result-bar]")).toContainText("Found 40 results");
});

test("category and remote filters narrow the same result set", async ({ page }) => {
  await page.goto(search);
  const filters = page.locator("main .d-solr-filters");
  async function select(name) {
    const toggle = filters.locator("summary").first();
    if (await toggle.isVisible() && !(await filters.evaluate(el => el.open))) await toggle.click();
    await filters.locator("label").filter({ hasText: name }).click();
  }
  await expect(filters.locator('input[name=facet-city][value=""]')).toHaveCount(0);
  await select(/Information technology/);
  await expect(page.locator(results)).toHaveCount(8);
  await select(/Remote possible/);
  await expect(page.locator(results)).toHaveCount(4);
  await expect(page.locator("main .search-result h3 a[href^='/desiderio/extensions/jobs/detail/']")).toHaveCount(4);
});

for (const language of ["de", "hu", "zh"]) {
  test(`quick searches use the indexed values in ${language}`, async ({ page }) => {
    await page.goto(`/${language}${search}`);
    const links = page.locator("main .d-solr-search__command nav a");
    for (const [index, count] of [2, 4, 1].entries()) {
      await links.nth(index).click();
      await expect(page.locator(results)).toHaveCount(count);
      await expect(page.locator(results).first().locator("h3 a")).toHaveAttribute("href", new RegExp(`^/${language}/desiderio/extensions/jobs/detail/`));
    }
  });
}
