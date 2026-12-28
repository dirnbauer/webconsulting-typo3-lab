import { expect, test } from "@playwright/test";

// Every page has exactly one h1. These are the pages where content renders
// the h1 itself and the theme's page-title h1 has to stand down
// (lib.pageHeadingOwnedByContent in Desiderio 4.4, registered by
// EXT:skillflow 1.8.1 for its detail plugin), plus the rich-text stress page
// whose fixture used to contain nine h1.
const pages = [
  { name: "skill detail", path: "/ai/agentic-skills/find/skill/typo3-testing/" },
  { name: "skill detail without a skill", path: "/ai/agentic-skills/find/skill/", status: 404 },
  { name: "former skill entry redirects to the finder", path: "/desiderio-corporate-starter/skill/", destination: "/ai/agentic-skills/find/" },
  { name: "news detail in a blog tree", path: "/blog/news/detail/article/basket-makers-see-early-easter-demand-from-local-markets" },
  { name: "news detail in a blog tree (en)", path: "/blog/en/news/detail/article/basket-makers-see-early-easter-demand-from-local-markets" },
  { name: "news detail", path: "/resources/news/article/inline-editing-for-every-element/" },
  { name: "RTE combinations", path: "/desiderio/content-elements/rte-combinations/" },
  { name: "content page", path: "/desiderio-corporate-starter/advisory-services/" },
];

for (const target of pages) {
  test(`${target.name} has exactly one h1`, async ({ page }) => {
    const response = await page.goto(target.path, { waitUntil: "domcontentloaded" });
    expect(response, "navigation returned no response").not.toBeNull();
    expect(response.status()).toBe(target.status ?? 200);
    if (target.destination) expect(new URL(page.url()).pathname).toBe(target.destination);

    await expect(page.locator("h1")).toHaveCount(1);
  });
}

// Heading order on the list pages of every blog and news site: each heading
// is at most one level below the one before it (h1 → h3 was the news list on
// /blog/news, whose item titles were a fixed h3; WP22 2026-12-05). Headings
// hidden from assistive technology (hidden, aria-hidden) are left out;
// screen-reader-only ones count, as a screen reader announces them.
const listPages = [
  ...["/blog/", "/blog/en/", "/blog/zh/", "/blog/hu/"].flatMap((root) => [
    root,
    `${root}category/category/typo3`,
    `${root}tag/tag/easter`,
    `${root}author/author/webconsulting-typo3-team`,
    `${root}archive/archive/2026`,
    `${root}news`,
  ]),
  "/blog/news/tag/news",
  "/14/",
  "/14/category/category/editing",
  "/14/tag/tag/fluid",
  "/14/author/",
  "/14/archive/archive/2026",
  "/typo3-blog/",
  "/typo3-blog/category/category/guides",
  "/typo3-blog/tag/tag/seo",
  "/typo3-blog/author/author/webconsulting-typo3-team",
  "/typo3-blog/archive/archive/2026",
  "/resources/news/",
  "/de/resources/news/",
];

for (const path of listPages) {
  test(`${path} has its headings in order`, async ({ page }) => {
    const response = await page.goto(path, { waitUntil: "domcontentloaded" });
    expect(response, "navigation returned no response").not.toBeNull();
    expect(response.status()).toBe(200);

    const levels = await page.evaluate(() =>
      [...document.querySelectorAll("h1, h2, h3, h4, h5, h6")]
        .filter((heading) => !heading.closest("[hidden], [aria-hidden='true']"))
        .map((heading) => `${heading.tagName[1]} ${heading.textContent.trim().slice(0, 40)}`),
    );
    const gaps = levels.filter((entry, index) =>
      index > 0 && Number(entry[0]) > Number(levels[index - 1][0]) + 1,
    );
    expect(levels[0]?.[0], "the first heading is the h1").toBe("1");
    expect(gaps, `headings that skip a level after ${levels.join(" | ")}`).toEqual([]);
  });
}

for (const [path, title] of [
  ["/blog/", "Blog classico"],
  ["/blog/en/", "Blog classico"],
  ["/blog/zh/", "Blog classico"],
  ["/blog/hu/", "Blog classico"],
  ["/14/", "TYPO3 v14 blog"],
  ["/camino/", "Camino"],
  ["/astryx-typo3/", "Astryx"],
  ["/astryx-typo3/de/", "Astryx"],
  ["/desiderio-corporate-starter/", "Northstar Advisory Group"],
  ["/mtug-camp-munich-2026/", "TYPO3 Camp München 2026"],
  ["/mtug-camp-munich-2026/en/", "TYPO3 Camp Munich 2026"],
  ["/mtug-camp-munich-2026/zh/", "TYPO3 Camp 慕尼黑 2026"],
  ["/mtug-camp-munich-2026/hu/", "TYPO3 Camp München 2026"],
]) {
  test(`${path} announces the site name once`, async ({ page }) => {
    await page.goto(path, { waitUntil: "domcontentloaded" });
    await expect(page).toHaveTitle(title);
  });
}

test("Yoga Fitness has one FAQ destination and a unique anchor for each group", async ({ page }) => {
  await page.goto("/templates/yoga-fitness/faq/");
  await expect(page.locator("#faq")).toHaveCount(1);
  const groups = page.locator("section:has(.faq__list)");
  await expect(groups).toHaveCount(4);
  for (const section of await groups.all()) {
    const label = await section.getAttribute("aria-labelledby");
    expect(label).toMatch(/^c\d+-h$/);
    await expect(page.locator(`#${label.slice(0, -2)}`)).toHaveCount(1);
    await expect(section.locator(`#${label}`)).toHaveCount(1);
  }
});

test("Camino shares the canonical article URL and its own description", async ({ page }) => {
  await page.goto("/camino/packing-list/");
  const canonical = await page.locator('link[rel="canonical"]').getAttribute("href");
  const description = await page.locator('meta[name="description"]').getAttribute("content");
  await expect(page.locator('meta[property="og:title"]')).toHaveAttribute("content", "Packing list");
  await expect(page.locator('meta[property="og:description"]')).toHaveAttribute("content", description);
  await expect(page.locator('meta[property="og:url"]')).toHaveAttribute("content", canonical);
  await expect(page).toHaveTitle("Camino: Packing list");
});

for (const [path, name, root] of [
  ["/camino/packing-list/", "Camino", "/camino/"],
  ["/astryx-typo3/", "Astryx", "/astryx-typo3/"],
  ["/astryx-typo3/de/", "Astryx", "/astryx-typo3/de/"],
]) {
  test(`${path} shares the localised website identity`, async ({ page }) => {
    await page.goto(path, { waitUntil: "domcontentloaded" });
    const icon = page.locator('link[rel="icon"]');
    await expect(icon).toHaveAttribute("type", "image/svg+xml");
    const iconUrl = new URL(await icon.getAttribute("href"), page.url());
    expect(iconUrl.origin).toBe(new URL(page.url()).origin);
    const response = await page.request.get(iconUrl.href);
    expect(response.status()).toBe(200);
    expect(response.headers()["content-type"]).toContain("image/svg+xml");
    const data = await page.locator('script[type="application/ld+json"]').textContent();
    expect(JSON.parse(data)).toEqual({
      "@context": "https://schema.org",
      "@type": "WebSite",
      name,
      url: new URL(root, page.url()).href,
    });
    await expect(page.locator('meta[property="og:site_name"]')).toHaveAttribute("content", name);
    await expect(page.locator('meta[property="og:title"]')).toHaveAttribute("content", /\S/);
    await expect(page.locator('meta[property="og:description"]')).toHaveAttribute("content", /\S/);
  });
}
