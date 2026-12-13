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
  { name: "news detail", path: "/news/article/inline-editing-for-every-element/" },
  { name: "RTE combinations", path: "/content-types/rte-combinations/" },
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
  ...["/blog/", "/blog/en/", "/blog/zh/"].flatMap((root) => [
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
  "/news/",
  "/de/news/",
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
  ["/14/", "TYPO3 v14 blog"],
]) {
  test(`${path} announces the blog name once`, async ({ page }) => {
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
