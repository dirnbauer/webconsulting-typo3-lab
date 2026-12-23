import { expect, test } from "@playwright/test";

const publicDemos = {
  "page-password": ["preview"],
  autotranslate: ["story"],
  "kuma-health": ["incident"],
  blog: ["posts"],
  news: ["list"],
  solr: ["search"],
  addresses: ["search", "directory"],
  events: ["list", "calendar", "search"],
  glossary: ["terms", "in-text", "previews"],
  jobs: ["list", "search", "apply"],
  login: ["form"],
  members: ["register", "profile"],
  downloads: ["public"],
  "open-data": ["catalogue"],
  scorm: ["family", "procrastination", "snack-safety", "klassenchat", "eltern", "unterricht"],
  shop: ["catalogue"],
};

for (const [prefix, tools, dev, integrations] of [
  ["", "TYPO3 tools", "Dev tools", "Styled extensions"],
  ["/de", "TYPO3-Tools", "Dev-Tools", "Angepasste Extensions"],
]) {
  test(`${prefix || "en"} navigation groups the themed extensions under Desiderio`, async ({ page }) => {
    const index = `${prefix}/desiderio/extensions/`;
    const response = await page.goto(index);
    expect(response.status()).toBe(200);
    await page.evaluate(() => document.fonts.ready);
    const nav = page.locator("[data-d-primary-nav]");
    const rootLinks = nav.locator('a.desiderio-header__nav-link');
    await expect(rootLinks).toHaveText(prefix
      ? ["Desiderio", tools, "KI & Agenten", "Software", dev, "Pakete", "Preise", "Lab"]
      : ["Desiderio", tools, "AI & agents", "Software", dev, "Packages", "Pricing", "Lab"]);
    const first = nav.locator('[data-d-nav-level="1"]').first();
    await expect(first.locator(".desiderio-header__nav-link")).toHaveAttribute("href", `${prefix}/desiderio/`);
    await expect(first.locator(".desiderio-header__nav-link")).toHaveClass(/nav-link--active/);
    for (const slug of ["themes", "templates", "desiderio/styleguide", "desiderio/innesto"]) {
      await expect(first.locator(`a[href="${prefix}/${slug}/"]`)).toHaveCount(1);
    }
    await expect(nav.locator(`a[href="${prefix}/features/"]`)).toHaveText(tools);
    await expect(nav.locator(`a[href="${prefix}/dev-tools/"]`)).toHaveText(dev);
    const group = first.locator('[data-d-nav-level="2"]').filter({ has: page.locator(`a[href="${index}"]`) });
    await expect(group.locator('[aria-current="page"]')).toHaveText(integrations);
    for (const slug of [...Object.keys(publicDemos), "powermail"]) {
      const selector = `a[href="${index}${slug}/"]`;
      await expect(group.locator(selector)).toHaveCount(1);
      await expect(page.locator(`main ${selector}`)).toHaveCount(1);
      await expect(page.locator(`main ${selector} .ce-fsc-menu__text`)).toHaveText(/\S/);
    }
    const mobile = page.locator("[data-d-menu-toggle]");
    if (await mobile.isVisible()) await mobile.click();
    for (const item of [first, group]) {
      const toggle = item.locator(":scope > span > [data-d-subnav-toggle]");
      if (await toggle.getAttribute("aria-expanded") !== "true") await toggle.click();
    }
    await expect(group.locator(`a[href="${index}jobs/"]`)).toBeVisible();
  });
}

for (const prefix of ["", "/de", "/hu", "/zh"]) {
  const jevForm = prefix === "/de" ? "support-triage-de" : "support-triage";

  test(`${prefix || "en"} overview cards link directly to the same examples as the menu`, async ({ page }) => {
    const index = `${prefix}/desiderio/extensions/`;
    await page.goto(index);
    await expect(page.locator("main .lab-extension-index .ce-fsc__subheadline")).toHaveText(/\S/);
    const cards = page.locator("main .ce-fsc-menu__card");
    const examples = { ...publicDemos, powermail: ["forms"] };
    await expect(cards).toHaveCount(Object.keys(examples).length);
    for (const [topic, children] of Object.entries(examples)) {
      const path = `${index}${topic}/`;
      const card = cards.filter({ has: page.locator(`a[href="${path}"]`) });
      const urls = children.map(child => topic === "powermail" ? `${prefix}/desiderio/forms/` : `${path}${child}/`);
      const links = card.locator("li a");
      expect(await links.evaluateAll(items => items.map(item => item.pathname))).toEqual(urls);
      for (const url of urls) {
        await expect(card.locator(`a[href="${url}"]`)).toHaveText(
          (await page.locator(`[data-d-primary-nav] a[href="${url}"]`).textContent()).trim(),
        );
      }
    }
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
  });

  test(`${prefix || "en"} styled extensions expose their public demos and searches`, async ({ page, isMobile }) => {
    const index = `${prefix}/desiderio/extensions/`;
    await page.goto(`${index}addresses/`);
    await page.evaluate(() => document.fonts.ready);
    const nav = page.locator("[data-d-primary-nav]");
    const branch = href => nav.locator(`[data-d-nav-sub]:has(> span > a[href="${href}"])`);
    const toggle = item => item.locator(":scope > span > [data-d-subnav-toggle]");

    const catalogue = { "": "244 Content elements", "/de": "244 Content-Elemente", "/hu": "244 tartalmi elem", "/zh": "244 个内容元素" };
    await expect(nav.locator(`a[href="${prefix}/content-types/"]`)).toHaveText(catalogue[prefix]);
    const forms = branch(`${index}powermail/`).locator('[data-d-nav-level="4"]');
    await expect(forms.locator(":scope > span > a")).toHaveAttribute("href", `${prefix}/desiderio/forms/`);
    await expect(forms.locator(":scope > div a")).toHaveCount(11);
    await expect(branch(`${prefix}/desiderio/innesto/`).locator(":scope > div a")).toHaveAttribute("href", `${prefix}/innesto-demo/`);

    for (const [topic, children] of Object.entries(publicDemos)) {
      const path = `${index}${topic}/`;
      const item = branch(path);
      await expect(item.locator(":scope > div a")).toHaveCount(children.length);
      for (const child of children) {
        await expect(item.locator(`a[href="${path}${child}/"]`)).toHaveCount(1);
      }
    }

    const addresses = branch(`${index}addresses/`);
    const buttons = page.locator(".lab-film-stage .hero__actions a");
    await expect(buttons).toHaveText((await addresses.locator(":scope > div a").allTextContents()).map(title => title.trim()));
    await expect(buttons.first()).toHaveAttribute("href", `${index}addresses/search/`);
    await expect(buttons.last()).toHaveAttribute("href", `${index}addresses/directory/`);
    if (isMobile) await page.locator("[data-d-menu-toggle]").click();
    for (const item of [branch(`${prefix}/desiderio/`), branch(index), addresses]) {
      if (isMobile) await toggle(item).click();
      else await item.locator(":scope > span").hover();
      await expect(toggle(item)).toHaveAttribute("aria-expanded", "true");
    }
    const search = addresses.locator(`a[href="${index}addresses/search/"]`);
    await expect(search).toBeVisible();
    await search.click();
    await expect(page).toHaveURL(`${index}addresses/search/`);
    await expect(nav.locator('[aria-current="page"]')).toHaveAttribute("href", `${index}addresses/search/`);
  });

  test(`${prefix || "en"} old routes preserve language, path and query`, async ({ request }) => {
    for (const [oldPath, newPath] of [
      ["/product/", "/desiderio/"],
      ["/features/login/", "/desiderio/extensions/login/form/"],
      ["/features/members/register/", "/desiderio/extensions/members/register/"],
      ["/features/scorm/", "/desiderio/extensions/scorm/"],
      ["/features/scorm/family/", "/desiderio/extensions/scorm/family/"],
      ["/desiderio/extensions/shop/collection-2/", "/desiderio/extensions/shop/catalogue/collection-2/"],
      ["/resources/desiderio-powermail-lab/", "/desiderio/forms/"],
      ["/resources/desiderio-powermail-jev/", "/desiderio/forms/"],
      ["/desiderio/forms/jev/", "/desiderio/forms/"],
      [`/resources/desiderio-powermail-jev/${jevForm}/`, `/desiderio/forms/jev/${jevForm}/`],
      ["/developer-tools/t3-code/", "/dev-tools/t3-code/"],
      ["/features/events/calendar/2027/3/", "/desiderio/extensions/events/calendar/2027/3/"],
    ]) {
      const redirect = await request.get(`${prefix}${oldPath}?from=test`, { maxRedirects: 0 });
      expect(redirect.status()).toBe(301);
      const target = new URL(redirect.headers().location, redirect.url());
      expect(target.origin).toBe(new URL(redirect.url()).origin);
      expect(target.pathname + target.search).toBe(`${prefix}${newPath}?from=test`);
    }
  });

  test(`${prefix || "en"} Jev forms are listed on the shared forms page`, async ({ request }) => {
    const forms = await request.get(`${prefix}/desiderio/forms/`, { maxRedirects: 0 });
    expect(forms.status()).toBe(200);
    const formPath = `${prefix}/desiderio/forms/jev/${jevForm}/`;
    expect(await forms.text()).toContain(`href="${formPath}"`);
    expect((await request.get(formPath, { maxRedirects: 0 })).status()).toBe(200);
  });
}

test("the fifth level stays reachable on a narrow laptop and Escape returns focus", async ({ page, isMobile }) => {
  test.skip(isMobile, "Desktop flyout positioning");
  await page.setViewportSize({ width: 1025, height: 720 });
  await page.goto("/desiderio/extensions/powermail/");
  await page.evaluate(() => document.fonts.ready);
  await expect(page.locator('.lab-film-stage a[href="/desiderio/forms/"]')).toBeVisible();
  const nav = page.locator("[data-d-primary-nav]");
  const toggles = ["Desiderio", "Styled extensions", "Powermail", "Demo forms"].map(title =>
    nav.getByRole("button", { name: `Submenu of ${title}`, exact: true })
  );
  for (const button of toggles) {
    await button.press("Enter");
    await expect(button).toHaveAttribute("aria-expanded", "true");
  }
  const last = nav.getByRole("link", { name: "Powermail 11", exact: false });
  await last.focus();
  await expect(last).toBeInViewport();
  await expect(toggles[2]).toBeInViewport();
  await toggles[2].click({ trial: true });
  await last.press("Escape");
  await expect(toggles[3]).toBeFocused();
  await expect(toggles[3]).toHaveAttribute("aria-expanded", "false");
  await expect(toggles[2]).toHaveAttribute("aria-expanded", "true");
});
