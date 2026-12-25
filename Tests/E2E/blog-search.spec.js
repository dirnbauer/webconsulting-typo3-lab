import { expect, test } from "@playwright/test";

for (const [home, search, term] of [
  ["/14/", "/14/search", "Innesto"],
  ["/blog/", "/blog/suche", "Ostern"],
  ["/blog/en/", "/blog/en/search", "Easter"],
  ["/blog/zh/", "/blog/zh/search", "复活节"],
  ["/blog/hu/", "/blog/hu/kereses", "húsvéti"],
]) {
  test(`header search on ${home} returns posts in the same blog and language`, async ({ page }) => {
    await page.goto(home);
    const form = page.locator("[data-d-header-search]");
    await expect(form).toHaveAttribute("action", search);
    await form.locator("[data-d-header-search-toggle]").click();
    const input = form.locator('input[type="search"]');
    await input.fill(term);
    await input.press("Enter");
    await expect(page).toHaveURL(url => url.pathname === search && url.searchParams.get("q") === term);
    await expect(page.locator("#tx-solr-search-form-pi-results")).toHaveAttribute("action", search);
    const links = page.locator('main article a[data-variant="title"]');
    await expect(links.first()).toBeVisible();
    const paths = await links.evaluateAll(items => items.map(item => item.pathname));
    for (const path of paths) {
      expect(path.match(/^\/(?:14|blog(?:\/(?:en|zh|hu))?)\//)?.[0]).toBe(home);
      expect(path).not.toBe(`${home}news/detail`);
    }
    if (home.startsWith("/blog/") && home !== "/blog/") {
      const news = links.and(page.locator('a[href*="/article/"]')).first();
      const headline = await news.innerText();
      await news.click();
      await expect(page.locator(".news-single h1")).toHaveText(headline);
    }
  });
}
