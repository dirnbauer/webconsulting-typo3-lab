import { expect, test } from "@playwright/test";

test("the first keyboard stop skips the shared page header", async ({ page }) => {
  // "load", not "networkidle": the start page's film plays in the first
  // screen on phones and keeps the network busy while it streams.
  await page.goto("/", { waitUntil: "load" });

  await page.keyboard.press("Tab");
  await expect(page.locator(".d-skip-link")).toBeFocused();
  await page.keyboard.press("Enter");
  await expect(page.locator("main#main-content")).toBeFocused();
  await expect(page.locator("main")).toHaveCount(1);
});

test("keyboard users enter the mobile navigation and dismiss one level at a time", async ({ page }) => {
  test.skip((page.viewportSize()?.width ?? 1280) > 1024, "The menu toggle is only shown below the desktop breakpoint.");
  // "load", not "networkidle": the start page's film plays in the first
  // screen on phones and keeps the network busy while it streams.
  await page.goto("/", { waitUntil: "load" });

  const menuToggle = page.locator("[data-d-menu-toggle]");
  const nav = page.locator("[data-d-primary-nav]");
  await menuToggle.focus();
  await menuToggle.press("Enter");
  await expect(menuToggle).toHaveAttribute("aria-expanded", "true");
  await expect(nav.locator("a[href]").first()).toBeFocused();

  const submenuToggle = nav.locator("[data-d-subnav-toggle]:visible").first();
  await submenuToggle.focus();
  await submenuToggle.press("Enter");
  await expect(submenuToggle).toHaveAttribute("aria-expanded", "true");
  await page.keyboard.press("Tab");
  await page.keyboard.press("Escape");
  await expect(submenuToggle).toHaveAttribute("aria-expanded", "false");
  await expect(submenuToggle).toBeFocused();
  await expect(menuToggle).toHaveAttribute("aria-expanded", "true");

  await page.keyboard.press("Escape");
  await expect(menuToggle).toHaveAttribute("aria-expanded", "false");
  await expect(menuToggle).toBeFocused();
  await expect(nav).toBeHidden();
});

test("the legal navigation announces the current page", async ({ page }) => {
  // "load", not "networkidle": the start page's film plays in the first
  // screen on phones and keeps the network busy while it streams.
  await page.goto("/", { waitUntil: "load" });
  const legalLink = page.locator(".desiderio-footer__legal-link").first();
  const href = await legalLink.getAttribute("href");
  expect(href).toBeTruthy();
  await page.goto(href, { waitUntil: "networkidle" });
  await expect(page.locator('.desiderio-footer__legal-link[aria-current="page"]')).toHaveCount(1);
});

test("selecting a colour scheme restores focus to its disclosure", async ({ page }) => {
  // "load", not "networkidle": the start page's film plays in the first
  // screen on phones and keeps the network busy while it streams.
  await page.goto("/", { waitUntil: "load" });
  const switcher = page.locator("[data-d-theme-switch]");
  const summary = switcher.locator("summary");
  await summary.focus();
  await summary.press("Enter");
  const darkOption = switcher.locator('[data-d-theme-option="dark"]');
  await darkOption.focus();
  await darkOption.press("Enter");
  await expect(darkOption).toHaveAttribute("aria-pressed", "true");
  await expect(switcher).not.toHaveAttribute("open");
  await expect(summary).toBeFocused();
});

test("the edition appears only in the footer on desktop and mobile", async ({ page }) => {
  await page.goto("/", { waitUntil: "domcontentloaded" });
  const edition = selector => page.locator(selector).evaluate(node => getComputedStyle(node, "::after").content);
  for (const width of [1440, 1025, 1024, 390, 320]) {
    await page.setViewportSize({ width, height: 900 });
    expect(await edition(".desiderio-header__logo")).not.toContain("1214");
    expect(await edition(".desiderio-footer__wordmark")).toContain("1214");
    expect(await edition(".desiderio-header__actions")).not.toContain("1214");
  }
});

test("the Desiderio wordmark fits with mobile search closed and open", async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 800 });
  await page.goto("/", { waitUntil: "domcontentloaded" });
  await page.evaluate(() => document.fonts.ready);
  const header = page.locator(".desiderio-header");
  const wordmark = header.locator(".desiderio-header__wordmark");
  await expect(wordmark).toHaveText("Desiderio");
  for (const expanded of [false, true]) {
    if (expanded) {
      await header.locator("[data-d-header-search-toggle]").click();
      await expect(header.locator(".desiderio-header__search-input")).toBeVisible();
    }
    for (const width of [240, 280, 320, 350, 390, 420]) {
      await page.setViewportSize({ width, height: 800 });
      await expect(wordmark).toBeVisible();
      await expect.poll(() => wordmark.evaluate(node => node.scrollWidth - node.clientWidth)).toBeLessThanOrEqual(1);
      await expect.poll(() => header.evaluate(node => node.scrollWidth - innerWidth)).toBeLessThanOrEqual(1);
    }
  }
});

test("wrapped feature tabs keep separate touch targets", async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 800 });
  await page.goto("/de/software/typewright/");
  await page.evaluate(() => document.fonts.ready);
  const tabs = page.locator(".feature-tabs__trigger");
  expect(await tabs.count()).toBeGreaterThan(1);
  for (const tab of await tabs.all()) {
    await tab.scrollIntoViewIfNeeded();
    const box = await tab.boundingBox();
    expect(box.height).toBeGreaterThanOrEqual(24);
    expect(box.width).toBeGreaterThanOrEqual(24);
    expect(await tab.evaluate((el) => {
      const { left, top, bottom, width } = el.getBoundingClientRect();
      return [top + 2, bottom - 2].every((y) => el.contains(document.elementFromPoint(left + width / 2, y)));
    })).toBe(true);
    await tab.click();
    await expect(tab).toHaveAttribute("aria-selected", "true");
  }
});

for (const [site, url, row, title, snippet] of [
  ["Desiderio", "/search/?tx_solr%5Bq%5D=desiderio", ".d-solr-result-card", "h3 a", ".result-content"],
  ["Astryx", "/astryx-typo3/search/?tx_solr%5Bq%5D=astryx", ".g-search__result", ".g-search__result-title a", ".g-search__result-snippet"],
]) {
  test(`${site} Solr keeps titles linked without a separate path line`, async ({ page }) => {
    await page.goto(url);
    const results = page.locator(`main ${row}`);
    await expect(results.first().locator(title)).toHaveAttribute("href", /\S/);
    await expect(results.first().locator(snippet)).toHaveText(/\S/);
    const printedPaths = await results.evaluateAll((cards, selector) => cards.flatMap(card => {
      const link = card.querySelector(selector);
      return card.innerText.split("\n").filter(line => [link.href, link.pathname].includes(line.trim()));
    }), title);
    expect(printedPaths).toEqual([]);
  });
}

test("address autocomplete suggests Budapest and its directory entries", async ({ page }) => {
  await page.goto("/desiderio/extensions/addresses/search/?tx_solr%5Bq%5D=Budapest");
  const form = page.locator("#tx-solr-search-form-pi-results");
  const input = form.getByRole("combobox");
  await input.focus();
  await expect(form.locator(".d-solr-suggest__term").first()).toHaveText(/budapest/i);
  await input.fill("Bud");
  await expect(form.locator(".d-solr-suggest__mark").first()).toHaveText(/^bud$/i);
  await expect(form.locator(".d-solr-suggest__document").first()).toBeVisible();
  await input.press("Escape");
  await expect(form.getByRole("listbox")).toBeHidden();
});

test("Chinese address autocomplete completes the whole city name", async ({ page }) => {
  await page.goto("/zh/desiderio/extensions/addresses/search/");
  const form = page.locator("#tx-solr-search-form-pi-results");
  const input = form.getByRole("combobox");
  await input.fill("布达");
  await expect(form.locator(".d-solr-suggest__term").first()).toHaveText("布达佩斯");
  await input.fill("布达佩");
  await expect(form.locator(".d-solr-suggest__mark").first()).toHaveText("布达佩");
});

test("the address sort button reflects the applied field and direction", async ({ page }) => {
  await page.goto("/desiderio/extensions/addresses/search/");
  const menu = page.locator("#tx-solr-sorting");
  const button = menu.locator("summary");
  const current = menu.locator('a[aria-current="true"]');
  await expect(button).toContainText("Name");
  await expect(button).toContainText("ascending");

  for (const [choice, sort, direction] of [
    ["Name", "title desc", "descending"],
    ["City", "city asc", "ascending"],
    ["City", "city desc", "descending"],
    ["Best match", "relevance desc", ""],
  ]) {
    await button.click();
    await menu.getByRole("link", { name: new RegExp(choice) }).click();
    await expect(page).toHaveURL(url => url.searchParams.get("tx_solr[sort]") === sort);
    await expect(menu).not.toHaveAttribute("open");
    await expect(button).toContainText(choice);
    await expect(current).toHaveText([choice, direction].filter(Boolean).join(" "));
    if (direction) await expect(button).toContainText(direction);
    else await expect(button).not.toContainText(/ascending|descending/);
  }
});

test("the address contact card keeps long links readable on narrow screens", async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 900 });
  await page.goto("/desiderio/extensions/addresses/directory/alistair-elderwick/");
  const card = page.locator(".desiderio-address aside");
  await expect(card.getByRole("heading", { name: "Contact" })).toBeVisible();
  await expect(card.locator('a[href^="tel:"]')).toBeVisible();
  await expect(card.locator('a[href^="mailto:"]')).toBeVisible();
  await expect(card).toContainText("Opening hours");
  expect(await card.evaluate(el => el.scrollWidth <= el.clientWidth && el.getBoundingClientRect().right <= innerWidth)).toBe(true);
});

test("address filters expand and collapse the extra industry and city options", async ({ page }) => {
  await page.goto("/desiderio/extensions/addresses/search/");
  const sidebar = page.locator(".d-solr-create__sidebar");
  const summary = sidebar.locator("summary.d-solr-filters__summary");
  if (await summary.isVisible()) await summary.click();

  for (const name of ["Industry", "City"]) {
    const group = sidebar.getByRole("group", { name, exact: true });
    const toggle = group.locator(".d-facet-group__toggle");
    const options = group.locator(".d-facet-option__checkbox");
    const visible = group.getByRole("checkbox");
    const total = await options.count();
    expect(total).toBeGreaterThan(10);
    await expect(toggle).toHaveText("Show more");
    await expect(visible).toHaveCount(10);
    await toggle.press("Enter");
    await expect(toggle).toHaveText("Show fewer");
    await expect(visible).toHaveCount(total);
    await expect(toggle).toBeFocused();
    await toggle.press("Enter");
    await expect(toggle).toHaveText("Show more");
    await expect(visible).toHaveCount(10);
  }
});

test("Astryx gives labelled search facets a group role", async ({ page }) => {
  await page.goto("/astryx-typo3/search/");
  const facets = page.locator("div.g-search__facet[aria-labelledby]");
  for (const facet of await facets.all()) {
    await expect(facet).toHaveRole("group");
    await expect(facet).toHaveAccessibleName(/\S/);
  }
});

test("the Parley price table announces the selected plan at phone widths", async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 800 });
  await page.goto("/templates/parley/pricing/");
  const table = page.locator(".ctable__table");
  const picker = page.locator(".ctable__picker");
  await picker.locator("summary").click();
  const options = picker.locator(".ctable__option");
  expect(await options.count()).toBeGreaterThan(1);
  for (const option of await options.all()) {
    await option.click();
    const label = (await option.textContent()).trim();
    await expect(table.getByRole("columnheader")).toHaveCount(2);
    await expect(table.getByRole("columnheader", { name: label, exact: true })).toHaveCount(1);
    await expect(table.locator("tbody tr:has(td)").first().getByRole("cell")).toHaveCount(1);
  }
  await page.setViewportSize({ width: 1440, height: 900 });
  await expect(table.getByRole("columnheader")).toHaveCount((await options.count()) + 1);
});

for (const article of ["chef", "growers"]) {
  test(`Ombra ${article} identifies inline journal links without relying on colour`, async ({ page }) => {
    await page.goto(`/templates/ombra/${article}/`);
    const inline = page.locator('main p a[href*="/journal/"]').first();
    await expect(inline).toHaveCSS("text-decoration-line", "underline");
  });
}

for (const path of [
  "/features/workos/frontend-plugins/",
  "/de/features/workos/frontend-plugins/login/",
  "/hu/features/workos/frontend-plugins/team-administration/",
  "/zh/features/workos/frontend-plugins/account-center/",
  "/mtug-camp-munich-2026/impressum/",
  "/mtug-camp-munich-2026/en/privacy/",
  "/content-types/visual-editor-inline/",
]) {
  test(`one visible introductory title on ${path}`, async ({ page }) => {
    const response = await page.goto(path, { waitUntil: "domcontentloaded" });
    expect(response?.status()).toBe(200);
    const title = page.getByRole("heading", { level: 1 });
    await expect(title).toHaveCount(1);
    const text = (await title.textContent()).trim();
    expect(text).not.toBe("");
    // A clipped heading is exposed to assistive technology and matches :visible.
    // Count only headings with an actual text-sized box on the page.
    const headings = page.getByRole("heading", { name: text, exact: true });
    const painted = await headings.evaluateAll(nodes => nodes.filter(node => {
      const box = node.getBoundingClientRect();
      return box.width > 1 && box.height > 1;
    }).length);
    expect(painted).toBe(1);
  });
}
