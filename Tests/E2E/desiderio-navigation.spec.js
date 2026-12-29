import { expect, test } from "@playwright/test";

/*
 * The menu comes from Resources/Private/Data/Navigation/desiderio.yaml. It has
 * two levels: a page in the bar, and grouped links in its panel. The Design system
 * panel also lists the ten categories from the content elements overview. See docs/navigation.md.
 */
const languages = {
  "": ["Extensions", "Design system", "AI & agents", "Developers", "Software", "Resources", "Pricing"],
  "/de": ["Extensions", "Designsystem", "KI & Agenten", "Entwicklung", "Software", "Ressourcen", "Preise"],
  "/zh": null,
  "/hu": null,
};
const credits = {
  "": { own: "By webconsulting", thirdParty: "By Georg Ringer", shopCreator: "By Sven Wappler", template: "Template by webconsulting" },
  "/de": { own: "Von webconsulting", thirdParty: "Von Georg Ringer", shopCreator: "Von Sven Wappler", template: "Template von webconsulting" },
  "/zh": { own: "作者：webconsulting", thirdParty: "作者：Georg Ringer", shopCreator: "作者：Sven Wappler", template: "模板：webconsulting" },
  "/hu": { own: "Készítő: webconsulting", thirdParty: "Készítő: Georg Ringer", shopCreator: "Készítő: Sven Wappler", template: "Sablon: webconsulting" },
};
const extensions = [
  "visual-editor", "easy-workspace", "records-list", "context-edit-records", "docx-editor", "image-workbench", "autotranslate",
  "blog", "news", "events", "jobs", "glossary", "addresses", "forschungsdatenbank", "scorm",
  "solr", "powermail", "powermail-studio", "newsletter",
  "shop", "x402-paywall",
  "login", "members", "workos", "page-password", "downloads",
  "open-data", "sg-apicore", "nr-vault", "kuma-health",
];
const paths = links => links.evaluateAll(items => items.map(item => item.pathname));

for (const [prefix, labels] of Object.entries(languages)) {
  const name = prefix || "en";

  test(`${name} menu lists every extension on the first dropdown level`, async ({ page }) => {
    expect((await page.goto(`${prefix}/extensions/`)).status()).toBe(200);
    const nav = page.locator("[data-d-primary-nav]");
    const bar = nav.locator("a.desiderio-header__nav-link");
    await expect(bar).toHaveCount(7);
    if (labels) await expect(bar).toHaveText(labels);
    await expect(bar.first()).toHaveAttribute("aria-current", "page");
    await expect(nav.locator('[data-d-nav-level="2"] [data-d-subnav-toggle], [data-d-nav-level="3"]')).toHaveCount(0);

    const panel = nav.locator("#desiderio-subnav-1");
    expect((await paths(panel.locator("a"))).sort()).toEqual(extensions.map(slug => `${prefix}/extensions/${slug}/`).sort());
    for (const list of await nav.locator(".desiderio-header__group-list").all()) {
      const title = page.locator(`[id="${await list.getAttribute("aria-labelledby")}"]`);
      await expect(title).toHaveText(/\S/);
      expect(await list.locator("a").count()).toBeLessThanOrEqual(8);
    }
    const every = await paths(nav.locator("a"));
    expect(new Set(every).size, "each page appears once").toBe(every.length);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
  });

  test(`${name} Design system links directly to all ten content element categories`, async ({ page, isMobile }) => {
    const overview = `${prefix}/desiderio/content-elements/`;
    await page.goto(overview);
    const panel = page.locator("#desiderio-subnav-2");
    const active = panel.locator(".desiderio-header__subnav-link--active");
    await expect(active).toHaveAttribute("href", overview);
    await expect(active).toHaveAttribute("aria-current", "page");
    const cards = await page.locator("main .benefit-cards__title-link").evaluateAll(links =>
      links.map(link => ({ path: link.pathname, title: link.textContent.trim() })),
    );
    expect(cards).toHaveLength(10);

    await page.goto(`${prefix}/extensions/`);
    if (isMobile) await page.locator("[data-d-menu-toggle]").click();
    await page.locator('[aria-controls="desiderio-subnav-2"]').click();
    const branch = panel.getByRole("group");
    await expect(panel.locator("a").first()).toHaveAttribute("href", overview);
    await expect(branch.locator("a").first()).toHaveAttribute("href", overview);
    await expect(branch.locator("a")).toHaveCount(cards.length + 1);
    await expect(branch.getByRole("list")).toHaveCount(2);
    for (const { path, title } of cards) {
      const link = branch.locator(`a[href="${path}"]`);
      await expect(link).toBeVisible();
      await expect(link.locator(".desiderio-header__subnav-name")).toHaveText(title);
    }
    await panel.locator(`a[href="${cards[0].path}"]`).click();
    await expect(page).toHaveURL(url => url.pathname === cards[0].path);
    await expect(active).toHaveAttribute("href", cards[0].path);
    await expect(active).toHaveAttribute("aria-current", "page");
  });

  test(`${name} feature list shows screenshots and creator credits identically on / and /extensions`, async ({ page }) => {
    const expected = credits[prefix];
    const snapshots = [];
    for (const url of [`${prefix}/extensions/`, `${prefix || ""}/`]) {
      await page.goto(url);
      const list = page.locator("main #features");
      const links = await paths(list.locator("a"));
      for (const slug of extensions) expect(links).toContain(`${prefix}/extensions/${slug}/`);
      expect(links).toHaveLength(48);
      await expect(list.locator("a img")).toHaveCount(48);
      await expect(list).toContainText("48");
      await expect(list.locator(".lab-catalogue__creator")).toHaveCount(48);

      const ownCard = list.locator(`a[href="${prefix}/extensions/easy-workspace/"]`);
      await expect(ownCard.locator(".lab-catalogue__creator")).toHaveText(expected.own);
      await expect(ownCard.locator(".lab-catalogue__contribution")).toHaveCount(0);

      const thirdPartyCard = list.locator(`a[href="${prefix}/extensions/context-edit-records/"]`);
      await expect(thirdPartyCard.locator(".lab-catalogue__creator")).toHaveText(expected.thirdParty);
      await expect(thirdPartyCard.locator(".lab-catalogue__contribution")).toHaveCount(0);

      const newsCard = list.locator(`a[href="${prefix}/extensions/news/"]`);
      await expect(newsCard.locator(".lab-catalogue__creator")).toHaveText(expected.thirdParty);
      await expect(newsCard.locator(".lab-catalogue__contribution")).toHaveText(expected.template);

      const shopCard = list.locator(`a[href="${prefix}/extensions/shop/"]`);
      await expect(shopCard.locator(".lab-catalogue__hint")).not.toContainText("Sven Wappler");
      await expect(shopCard.locator(".lab-catalogue__creator")).toHaveText(expected.shopCreator);
      await expect(shopCard.locator(".lab-catalogue__contribution")).toHaveText(expected.template);

      snapshots.push(
        await list.locator("a.lab-catalogue__card").evaluateAll(cards =>
          cards.map(card => ({
            href: card.getAttribute("href"),
            creator: card.querySelector(".lab-catalogue__creator")?.textContent?.trim() ?? "",
            contribution: card.querySelector(".lab-catalogue__contribution")?.textContent?.trim() ?? "",
          })),
        ),
      );
    }
    expect(snapshots[0]).toEqual(snapshots[1]);
  });

  test(`${name} catalogue keeps translated text visible and aligns credits across each row`, async ({ page, isMobile }) => {
    await page.goto(`${prefix}/extensions/`);
    await page.evaluate(() => document.fonts.ready);
    const cards = await page.locator("#features .lab-catalogue__card").evaluateAll(links => links.map(link => {
      const box = link.getBoundingClientRect();
      const image = link.querySelector("img").getBoundingClientRect();
      const title = link.querySelector("strong").getBoundingClientRect();
      const hint = link.querySelector(".lab-catalogue__hint").getBoundingClientRect();
      const credit = link.querySelector(".lab-catalogue__credit").getBoundingClientRect();
      return {
        path: link.pathname,
        fits: [title, hint, credit].every(rect => rect.left >= box.left && rect.right <= box.right && rect.bottom <= box.bottom)
          && link.scrollWidth <= link.clientWidth && link.scrollHeight <= link.clientHeight,
        beside: image.right <= title.left,
        row: box.top,
        lines: [title.top, hint.top, credit.top, box.bottom],
      };
    }));
    expect(cards).toHaveLength(48);
    expect(cards.filter(card => !card.fits)).toEqual([]);
    expect(cards[0].beside).toBe(isMobile);
    expect(cards[0].row === cards[1].row).toBe(!isMobile);
    const rows = new Map();
    for (const card of cards) {
      if (!rows.has(card.row)) rows.set(card.row, card.lines);
      expect(card.lines, card.path).toEqual(rows.get(card.row));
    }
  });

  test(`${name} old addresses lead to the new page and keep the query`, async ({ request }) => {
    for (const [oldPath, newPath] of [
      ["/features/", "/extensions/"],
      ["/features/visual-editor/", "/extensions/visual-editor/"],
      ["/desiderio/extensions/", "/extensions/"],
      ["/desiderio/extensions/shop/catalogue/", "/extensions/shop/catalogue/"],
      ["/desiderio/extensions/scorm/family/", "/extensions/scorm/family/"],
      ["/themes/", "/desiderio/themes/"],
      ["/dev-tools/t3-code/", "/developers/t3-code/"],
      ["/geo-ai-search/", "/ai/geo-ai-search/"],
      ["/product/", "/desiderio/"],
    ]) {
      const redirect = await request.get(`${prefix}${oldPath}?utm_source=test`, { maxRedirects: 0 });
      expect(redirect.status(), oldPath).toBe(301);
      const target = new URL(redirect.headers().location, redirect.url());
      expect(target.pathname).toBe(`${prefix}${newPath}`);
      expect(target.searchParams.get("utm_source")).toBe("test");
      expect((await request.get(target.pathname, { maxRedirects: 0 })).status(), newPath).toBe(200);
    }
  });
}

test("a panel opens with the keyboard and Escape returns the focus", async ({ page, isMobile }) => {
  test.skip(isMobile, "The phone menu opens its panels in place");
  await page.setViewportSize({ width: 1280, height: 720 });
  await page.goto("/pricing/");
  await page.evaluate(() => document.fonts.ready);
  const toggle = page.getByRole("button", { name: "Submenu of Extensions", exact: true });
  await toggle.press("Enter");
  await expect(toggle).toHaveAttribute("aria-expanded", "true");
  const panel = page.locator("#desiderio-subnav-1");
  await expect(panel).toBeVisible();
  const box = await panel.boundingBox();
  expect(box.x).toBeGreaterThanOrEqual(0);
  expect(box.x + box.width).toBeLessThanOrEqual(1280);
  for (const link of await panel.locator("a").all()) {
    expect((await link.boundingBox()).height).toBeGreaterThanOrEqual(24);
  }
  await panel.locator("a").first().focus();
  await page.keyboard.press("Escape");
  await expect(toggle).toBeFocused();
  await expect(toggle).toHaveAttribute("aria-expanded", "false");
});

test("the phone menu reaches an extension in three taps", async ({ page, isMobile }) => {
  test.skip(!isMobile, "Phone menu");
  await page.goto("/");
  await page.locator("[data-d-menu-toggle]").click();
  await page.getByRole("button", { name: "Submenu of Extensions", exact: true }).click();
  await page.locator('#desiderio-subnav-1 a[href="/extensions/shop/"]').click();
  await expect(page).toHaveURL(/\/extensions\/shop\/$/);
});
