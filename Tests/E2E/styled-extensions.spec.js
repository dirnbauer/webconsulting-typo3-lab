import { expect, test } from "@playwright/test";

const section = "/desiderio/extensions/";

test("the public index links the demos and keeps the studio plan out of the navigation", async ({page}) => {
  await page.goto(section);
  for (const slug of ["open-data", "solr", "shop", "page-password", "autotranslate", "kuma-health"]) {
    const link = page.locator('main a[href="' + section + slug + '/"]');
    await expect(link).toHaveCount(1);
    await expect(link.locator(".ce-fsc-menu__text")).toHaveText(/\S/);
  }
  await expect(page.locator('a[href*="/page-password/unlock/"], a[href*="/page-password/secret/"]')).toHaveCount(0);
});

test("Solr explains and links to the list, filtered search and Open Data", async ({page}) => {
  await page.goto(section + "solr/");
  const main = page.locator("main");
  await expect(main).toContainText("One Solr plugin for lists and search");
  await expect(main).toContainText("A single point of truth for delivery");
  for (const slug of ["addresses/search/", "jobs/search/", "open-data/"]) {
    await expect(main.locator('a[href*="' + section + slug + '"]').first()).toBeVisible();
  }
});

test("the public request builder and the authenticated API agree on the available exports", async ({page}) => {
  await page.goto(section + "open-data/");
  const ui = page.locator("[data-od-catalog]");
  const endpoint = await ui.getAttribute("data-api");
  for (const name of ["addresses", "events", "jobs", "glossary"]) {
    await ui.locator('input[name="dataset"][value="' + name + '"]').check();
    for (const format of ["json", "csv", "xml"]) {
      await ui.locator('input[name="format"][value="' + format + '"]').check();
      const command = ui.locator("[data-command]");
      await expect(command).toContainText(name + "." + format);
      await expect(command).toContainText("$OPEN_DATA_TOKEN");
    }
  }
  const response = await page.request.get(endpoint + "events.csv?limit=1");
  expect(response.status()).toBe(401);
  expect(response.headers()["cache-control"]).toContain("no-store");
});

test("the public invitation copies its demo password without opening the plan", async ({page}) => {
  await page.addInitScript(() => {
    Object.defineProperty(navigator, "clipboard", {value: {
      writeText: async text => { window.copiedForTest = text; },
    }});
  });
  await page.goto(section + "page-password/");
  await expect(page.locator(".lab-studio__password")).toHaveText("Studio-27");
  await page.getByRole("button", {name: "Copy password"}).click();
  await expect(page.getByRole("button", {name: "Password copied"})).toBeVisible();
  expect(await page.evaluate(() => window.copiedForTest)).toBe("Studio-27");
  await page.getByRole("link", {name: "Open the studio notes"}).click();
  await expect(page.locator('main input[type="password"]')).toBeVisible();
  await expect(page.locator("#nook-plan-title")).toHaveCount(0);
});

test("the studio plan needs its own session even after another browser unlocked it", async ({page, browser, baseURL}) => {
  const target = section + "page-password/secret/";
  await page.goto(target);
  const field = page.locator('main input[type="password"]');
  await expect(field).toBeVisible();
  await field.fill("Studio-27");
  await field.press("Enter");
  await expect(page).toHaveURL(url => url.pathname === target);
  await expect(page.locator("main")).toContainText("A reading nook in 90 cm");
  await expect(page.getByRole("img", {name: /90 by 110 cm alcove/})).toBeVisible();
  const response = await page.reload();
  expect(response.headers()["cache-control"]).toContain("no-store");
  expect(response.headers()["x-robots-tag"]).toContain("noindex");
  const other = await browser.newPage({baseURL, ignoreHTTPSErrors: true});
  try {
    await other.goto(target);
    await expect(other.locator('main input[type="password"]')).toBeVisible();
    await expect(other.locator("main")).not.toContainText("A reading nook in 90 cm");
  } finally {
    await other.close();
  }
});

test("the one translated story has four image descriptions in each language", async ({page}) => {
  const descriptions = [];
  for (const [prefix, title] of [["", "The ferry that moved on paper"], ["/de", "Wie die Fähre auf dem Papier umzog"]]) {
    await page.goto(prefix + section + "autotranslate/");
    await expect(page.locator("main h1")).toHaveText(title);
    const images = page.locator('main img[alt]:not([alt=""])');
    await expect(images).toHaveCount(4);
    descriptions.push(await images.evaluateAll(nodes => nodes.map(node => node.alt)));
  }
  for (let i = 0; i < 4; i++) expect(descriptions[1][i]).not.toBe(descriptions[0][i]);
});

test("Kuma shows an example without sharing an operational heartbeat URL", async ({page}) => {
  for (const prefix of ["", "/de"]) {
    await page.goto(prefix + section + "kuma-health/");
    const main = page.locator("main");
    await expect(main).toContainText("Kuma Health");
    await expect(main).toContainText(/theat(er|re)/i);
    expect(await main.innerHTML()).not.toMatch(/api\/push\/|KUMA_HEALTH_PUSH_TOKEN/);
  }
});
