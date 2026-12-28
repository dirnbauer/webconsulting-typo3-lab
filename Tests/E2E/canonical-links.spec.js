import { test, expect } from "@playwright/test";

for (const path of [
  "/blog/willkommen-im-blog-classico",
  "/blog/en/news",
  "/14/search",
  "/typo3-blog/first-blog-post",
  "/mtug-camp-munich-2026/en/accessibility",
]) {
  test(`canonical and language links omit an empty pagination suffix on ${path}`, async ({ page }) => {
    for (const suffix of ["/", "/page"]) {
      const response = await page.goto(path + suffix, { waitUntil: "domcontentloaded" });
      expect(response.status()).toBe(200);
      const canonical = await page.locator('link[rel="canonical"]').getAttribute("href");
      expect(new URL(canonical).pathname).toBe(path);
      await expect(page.locator('link[hreflang][href$="/page"]')).toHaveCount(0);
    }
  });
}

for (const path of ["/resources/news/page-2/", "/blog/news/page-2"]) {
  test(`numbered pagination remains available on ${path}`, async ({ page }) => {
    const response = await page.goto(path, { waitUntil: "domcontentloaded" });
    expect(response.status()).toBe(200);
    const canonical = await page.locator('link[rel="canonical"]').getAttribute("href");
    expect(new URL(canonical).pathname).toBe(path);
    await expect(page.locator('main a[href*="/article/"]').first()).toBeAttached();
  });
}

test("sharing previews reference an absolute image URL with a working resource", async ({ page, request }) => {
  await page.goto("/");
  for (const selector of ['meta[property="og:image"]', 'meta[name="twitter:image"]']) {
    const image = await page.locator(selector).first().getAttribute("content");
    expect(new URL(image).origin).toBe(new URL(page.url()).origin);
    const response = await request.head(image);
    expect(response.ok()).toBe(true);
    expect(response.headers()["content-type"]).toMatch(/^image\//);
  }
});

test("sitemaps exclude the recording parent, paid articles and the separate blog tree", async ({ request }) => {
  for (const [prefix, omit] of [
    ["", "/winter-guide"],
    ["/de", "/winter-guide"],
    ["/blog", "/wintersachen-richtig-verstauen"],
    ["/blog/en", "/storing-winter-clothes-properly"],
    ["/blog/hu", "/igy-tegyuk-el-a-teli-ruhakat"],
    ["/14", "/typo3-blog/"],
  ]) {
    const response = await request.get(prefix + "/sitemap-type/pages/sitemap.xml");
    expect(response.ok()).toBe(true);
    const xml = await response.text();
    expect(xml).toContain("<urlset");
    expect(xml).toContain("<loc>");
    expect(xml).not.toContain(omit);
  }
});
