import { expect, test } from "@playwright/test";
import { readFile } from "node:fs/promises";

const section = "/desiderio/extensions/";

for (const [topic, child, example] of [
  ["page-password", "preview", ".lab-studio__password"],
  ["autotranslate", "story", "img[alt]"],
  ["kuma-health", "incident", ".timeline"],
  ["login", "form", 'input[type="password"]'],
  ["open-data", "catalogue", "[data-od-catalog]"],
  ["shop", "catalogue", "[data-nook]"],
]) {
  test(`${topic} explains the extension before opening its working example`, async ({page}) => {
    const path = section + topic + "/";
    await page.goto(path);
    const main = page.locator("main");
    await expect(main.locator(".benefit-cards__item")).toHaveCount(3);
    await expect(main.locator(example)).toHaveCount(0);
    const link = main.locator(".lab-extension-hero a");
    await expect(link).toHaveAttribute("href", path + child + "/");
    await link.click();
    await expect(page).toHaveURL(path + child + "/");
    await expect(main.locator(example).first()).toBeVisible();
    await expect(main.locator(`a[href="${path}"]`).first()).toBeVisible();
  });
}

for (const [topic, child, item] of [
  ["blog", "posts", 'article a[href^="/target-groups/success-stories/"]'],
  ["news", "list", 'a[href^="/resources/news/article/"]'],
]) {
  test(`${topic} opens a paginated example with full articles`, async ({page}) => {
    const path = section + topic + "/";
    const list = path + child + "/";
    await page.goto(path);
    await page.locator(`main .hero-saas__actions a[href="${list}"]`).click();
    const first = page.locator("main").locator(item).first();
    const initial = await first.getAttribute("href");
    await page.locator(`main a[href="${list}page-2/"]`).first().click();
    await expect(page).toHaveURL(list + "page-2/");
    await expect(first).not.toHaveAttribute("href", initial);
    const detail = await first.getAttribute("href");
    await first.click();
    await expect(page).toHaveURL(detail);
    await expect(page.locator("main h1")).toHaveText(/\S/);
  });
}

test("the Solr example keeps queries on its own search page", async ({page}) => {
  const search = section + "solr/search/";
  await page.goto(section + "solr/");
  await page.locator(`main .hero-saas__actions a[href="${search}"]`).click();
  const input = page.locator('main input[name="tx_solr[q]"]');
  await expect(page.locator("main .search-result").first()).toBeVisible();
  await input.fill("Desiderio");
  await input.press("Enter");
  await expect(page).toHaveURL(url => url.pathname === search && url.searchParams.get("tx_solr[q]") === "Desiderio");
  await expect(page.locator("main .search-result").first()).toBeVisible();
});

test("the public index links the demos and keeps the studio plan out of the navigation", async ({page}) => {
  await page.goto(section);
  for (const slug of ["open-data", "solr", "shop", "page-password", "autotranslate", "kuma-health", "scorm"]) {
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
  await page.addInitScript(() => {
    Object.defineProperty(navigator, "clipboard", {value: {
      writeText: async text => { window.copiedForTest = text; },
    }});
  });
  await page.goto(section + "open-data/catalogue/");
  const ui = page.locator("[data-od-catalog]");
  const endpoint = await ui.getAttribute("data-api");
  const datasets = ["addresses", "events", "jobs", "glossary", "pages", "tt_content",
    "news", "blog", "products", "reviews", "skills", "websites"];
  const command = ui.locator("[data-command]");
  const copyUrl = ui.locator('[data-od-action="url"]');
  const download = ui.locator('[data-od-action="download"]');
  const option = (name, value) => ui.locator(`input[name="${name}"][value="${value}"]`);
  await expect(option("scope", "dataset")).toBeChecked();
  await expect(ui.locator("[data-single]")).toBeVisible();
  await expect(ui.getByRole("link", {name: "Sign in to download"})).toBeVisible();
  await expect(command).toBeHidden();
  await ui.locator("details.od-developer > summary").click();
  await expect(option("mode", "sample")).toBeChecked();
  await expect(download).toBeHidden();
  await expect(ui.locator('input[name="dataset"]')).toHaveCount(datasets.length);
  for (const name of datasets) {
    await option("dataset", name).check();
    await expect(ui.locator("[data-fields]:visible")).toHaveAttribute("data-fields", name);
    await expect(command).toContainText(name + ".json?limit=10");
  }
  await option("dataset", "products").check();
  await expect(ui.locator('[data-fields="products"]')).toContainText("sku");
  await expect(ui.locator('[data-fields="products"]')).toContainText("imageAlt");
  await copyUrl.click();
  expect(await page.evaluate(() => window.copiedForTest)).toBe(endpoint + "products.json?limit=10");
  await option("mode", "script").check();
  for (const scope of ["dataset", "all"]) {
    await option("scope", scope).check();
    await expect(copyUrl).toBeHidden();
    await expect(ui.locator("[data-bulk-hint]")).toBeVisible();
    for (const format of ["csv", "xml", "json"]) {
      await option("format", format).check();
      await expect(ui.locator("[data-files]")).toContainText("-0001." + format);
      const script = await command.textContent();
      expect(script).toContain("mktemp -d");
      expect(script).toContain("$OPEN_DATA_TOKEN");
      expect(script).toContain("--retry");
      expect(script).toContain("X-Total-Count");
      expect(script).toContain("." + format + "?limit=500&offset=$offset");
      expect(script).toContain("offset=$((offset + 500))");
      expect(script).toContain('[ "$offset" -lt "$total" ] || break');
      expect(script).toContain("for dataset in " + (scope === "all" ? datasets.join(" ") : "products") + ";");
      const filename = `open-data-${scope === "all" ? "all" : "products"}-${format}.sh`;
      await expect(ui.locator("[data-run] code")).toHaveText("sh " + filename);
      const ready = page.waitForEvent("download");
      await download.click();
      const file = await ready;
      expect(file.suggestedFilename()).toBe(filename);
      expect(await readFile(await file.path(), "utf8")).toBe("#!/bin/sh\n" + script + "\n");
      await ui.locator('[data-od-action="request"]').click();
      expect(await page.evaluate(() => window.copiedForTest)).toBe(script);
      await expect(ui.getByRole("status")).toContainText("Copied");
    }
  }
  const all = await command.textContent();
  await option("dataset", "reviews").check();
  await expect(ui.locator("[data-fields]:visible")).toContainText("reply");
  expect(await command.textContent()).toBe(all);
  await option("scope", "dataset").check();
  await option("mode", "sample").check();
  await expect(copyUrl).toBeVisible();
  await expect(download).toBeHidden();
  await expect(ui.locator("[data-run]")).toBeHidden();
  await expect(ui.locator("[data-summary]")).toContainText("Demo reviews");
  await expect(command).toContainText("reviews.json?limit=10");
  await expect(ui.locator("input:not([type=radio])")).toHaveCount(0);
  expect(await ui.evaluate(node => node.scrollWidth <= node.clientWidth)).toBe(true);
  const response = await page.request.get(endpoint + "events.csv?limit=1");
  expect(response.status()).toBe(401);
  expect(response.headers()["cache-control"]).toContain("no-store");
});

test("the shared member can create, use and revoke a short-lived demo token", async ({page}) => {
  test.setTimeout(150_000);
  const tokenRequests = [];
  page.on("request", request => {
    if (new URL(request.url()).pathname.endsWith("/open-data/v1/tokens")) tokenRequests.push(request.method());
  });
  await page.goto(section + "members/profile/");
  const main = page.locator("main");
  await expect(main.locator("#open-data-tokens")).toHaveCount(0);
  await main.getByRole("link", {name: "Log in", exact: true}).click();
  const [username, password] = await main.locator(".callout__content code").allTextContents();
  expect(username).toBe("demo-member");
  await main.getByRole("textbox", {name: "Username"}).fill(username);
  await main.getByLabel("Password", {exact: true}).fill(password);
  await main.getByRole("button", {name: "Login", exact: true}).click();
  const overview = main.getByRole("navigation", {name: "Account settings"});
  await expect(main.locator("#femanager_field_gender option")).toHaveCount(6);
  await expect(overview.getByRole("link")).toHaveCount(7);
  await expect(overview.locator('[aria-current="location"]')).toHaveCount(1);
  await expect(overview.getByRole("link", {name: "Login details"})).toBeVisible();
  const deletion = main.locator('section[aria-labelledby="femanager-delete-title"]');
  const confirmation = deletion.locator("#femanager-delete-confirmation");
  const submit = deletion.locator('button[type="submit"]');
  await deletion.locator("summary").click();
  await expect(submit).toBeDisabled();
  await expect(deletion.locator("#femanager-delete-username")).toHaveText(username);
  await expect(deletion.locator("[data-delete-copy] button")).toBeVisible();
  await confirmation.fill(username.toUpperCase());
  await expect(submit).toBeDisabled();
  await expect(confirmation).toHaveAttribute("aria-invalid", "true");
  await confirmation.fill(username);
  await expect(submit).toBeEnabled();
  await deletion.locator("summary").click();
  await expect(confirmation).toHaveValue("");
  await expect(submit).toBeDisabled();
  await overview.getByRole("link", {name: "Open Data access tokens"}).click();
  await expect(page).toHaveURL(/\/members\/profile\/#open-data-tokens$/);
  const tokens = main.locator("#open-data-tokens");
  await expect(tokens).toBeInViewport();
  await expect(overview.locator('[aria-current="location"]')).toHaveAttribute("href", "#open-data-tokens");
  await expect(tokens.locator("[data-active]")).toHaveText("0");
  await expect(tokens.locator(".od-overview")).toContainText("15 min");
  await expect(tokens.locator("[data-empty]")).toContainText("No active access tokens");
  await expect(tokens.locator('select[name="days"]')).toHaveCount(0);
  const create = tokens.getByRole("button", {name: "Create demo token"});
  await create.click();
  await expect(tokens.locator("[data-active]")).toHaveText("1");
  await expect(tokens.locator("[data-issued]")).toBeVisible();
  expect(/od_[0-9a-f]{64}/.test(await page.content())).toBe(false);
  await tokens.locator('[data-od-action="dismiss"]').click();
  await expect(create).toBeHidden();
  expect(tokenRequests).toEqual(["GET", "POST"]);
  await tokens.getByRole("link", {name: "Download data"}).click();
  const ui = page.locator("[data-od-catalog]");
  const option = (name, value) => ui.locator('input[name="' + name + '"][value="' + value + '"]');
  await expect(ui.locator("select[name=credential]")).toContainText("Demo token");
  await expect(ui.locator("details")).not.toHaveAttribute("open");
  await option("dataset", "reviews").check();
  const saving = page.waitForEvent("download");
  await ui.locator('[data-od-action="file"]').click();
  const file = await saving;
  expect(file.suggestedFilename()).toBe("reviews.json");
  const rows = JSON.parse(await readFile(await file.path(), "utf8"));
  expect(rows.length).toBeGreaterThan(500);
  expect(new Set(rows.map(row => row.id)).size).toBe(rows.length);
  await option("scope", "all").check();
  await option("format", "xml").check();
  await expect(ui.locator("[data-archive]")).toBeVisible();
  const zipping = page.waitForEvent("download");
  await ui.locator('[data-od-action="zip"]').click();
  const archive = await zipping;
  expect(archive.suggestedFilename()).toBe("open-data-xml.zip");
  expect((await readFile(await archive.path())).subarray(0, 4).toString("hex")).toBe("504b0304");
  await ui.getByRole("link", {name: "Manage tokens"}).click();
  await expect(tokens.locator("[data-active]")).toHaveText("1");
  await expect(tokens.locator("[data-issued]")).toBeHidden();
  page.once("dialog", dialog => dialog.accept());
  await tokens.locator('[data-od-action="delete"]').click();
  await expect(create).toBeVisible();
  await expect(tokens.locator("[data-active]")).toHaveText("0");
  await main.getByRole("link", {name: "Back to overview"}).click();
  await expect(overview).toBeInViewport();
  await expect(page).toHaveURL(/#profile-overview$/);
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
});

test("the public invitation copies its demo password without opening the plan", async ({page}) => {
  await page.addInitScript(() => {
    Object.defineProperty(navigator, "clipboard", {value: {
      writeText: async text => { window.copiedForTest = text; },
    }});
  });
  await page.goto(section + "page-password/preview/");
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
    await page.goto(prefix + section + "autotranslate/story/");
    await expect(page.locator("main h1")).toHaveText(title);
    const images = page.locator('main img[alt]:not([alt=""])');
    await expect(images).toHaveCount(4);
    descriptions.push(await images.evaluateAll(nodes => nodes.map(node => node.alt)));
  }
  for (let i = 0; i < 4; i++) expect(descriptions[1][i]).not.toBe(descriptions[0][i]);
});

test("Kuma shows an example without sharing an operational heartbeat URL", async ({page}) => {
  for (const prefix of ["", "/de"]) {
    await page.goto(prefix + section + "kuma-health/incident/");
    const main = page.locator("main");
    await expect(main).toContainText("Kuma Health");
    await expect(main).toContainText(/theat(er|re)/i);
    expect(await main.innerHTML()).not.toMatch(/api\/push\/|KUMA_HEALTH_PUSH_TOKEN/);
  }
});
