import { expect, test } from "@playwright/test";

const extensions = ["blog", "news", "powermail", "solr", "addresses", "events", "glossary", "jobs", "login", "members", "downloads"];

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
      ? ["Desiderio", tools, "KI & Agenten", "Software", dev, "Pakete", "Preise", "Labor"]
      : ["Desiderio", tools, "AI & agents", "Software", dev, "Packages", "Pricing", "Lab"]);
    const first = nav.locator('[data-d-nav-level="1"]').first();
    await expect(first.locator(".desiderio-header__nav-link")).toHaveAttribute("href", `${prefix}/desiderio/`);
    await expect(first.locator(".desiderio-header__nav-link")).toHaveClass(/nav-link--active/);
    for (const slug of ["content-types", "themes", "templates", "desiderio/forms", "desiderio/styleguide", "desiderio/innesto"]) {
      await expect(first.locator(`a[href="${prefix}/${slug}/"]`)).toHaveCount(1);
    }
    await expect(nav.locator(`a[href="${prefix}/features/"]`)).toHaveText(tools);
    await expect(nav.locator(`a[href="${prefix}/dev-tools/"]`)).toHaveText(dev);
    const group = first.locator('[data-d-nav-level="2"]').filter({ has: page.locator(`a[href="${index}"]`) });
    await expect(group.locator('[aria-current="page"]')).toHaveText(integrations);
    for (const slug of extensions) {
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

  test(`${prefix || "en"} old routes preserve language, path and query`, async ({ request }) => {
    for (const [oldPath, newPath] of [
      ["/product/", "/desiderio/"],
      ["/features/members/register/", "/desiderio/extensions/members/register/"],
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
