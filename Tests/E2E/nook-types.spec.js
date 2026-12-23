import { readFileSync } from "node:fs";
import { expect, test } from "@playwright/test";

// Each flow exercises several real Commerce requests, including PDF delivery.
test.setTimeout(120_000);

const store = "/de/desiderio/extensions/shop/";
const catalogue = JSON.parse(readFileSync(
  new URL("../../packages/site_package/Resources/Private/Data/Shop/products.json", import.meta.url), "utf8",
));
const slugs = new Map(catalogue.map(item => [item.sku, item.slug]));
const line = (page, sku) => page.locator('.nook-line[data-sku="' + sku + '"]');

async function fits(page) {
  await page.evaluate(() => document.fonts.ready);
  expect(await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1);
}

async function example(page, sku, type) {
  const response = await page.goto(store + "product/" + slugs.get(sku) + "/");
  expect(response.status()).toBe(200);
  const options = page.locator('.nook-detail [data-options="' + type + '"]');
  await expect(options).toBeVisible();
  await fits(page);
  return options;
}

async function add(page) {
  const button = page.locator(".nook-detail .nook-add-row [type=submit]");
  await button.click();
  await expect(page.locator(".nook-toast:visible, .nook-line").first()).toBeVisible({timeout: 20000});
  if (!page.url().endsWith("/cart/")) await expect(button).toBeEnabled();
}

async function review(page) {
  await page.locator(".nook-totals a").click();
  await expect(page.locator("[data-finish] button")).toBeVisible();
  await fits(page);
}

async function place(page) {
  await page.locator("[data-finish] button").click();
  const order = page.locator(".nook-document");
  await expect(order).toContainText("DEMO-ORD-");
  await fits(page);
  return order;
}

test("a variant sells the selected child and grouped tables stay independently editable", async ({page}) => {
  const variants = await example(page, "NK-117", "configurable");
  await expect(variants.locator("input[required]")).toHaveCount(4);
  await expect(variants.locator("output")).toBeHidden();
  await variants.locator("label").filter({hasText: "NK-204"}).click();
  await expect(variants.locator("output")).toHaveText(/258,00/);
  await add(page);
  const grouped = await example(page, "NK-046", "grouped");
  const quantities = grouped.locator(".nook-part input");
  await expect(quantities).toHaveCount(2);
  for (const q of await quantities.all()) {
    await expect(q).toHaveValue("1");
    await q.fill("0");
  }
  await expect(grouped.locator("output")).toBeHidden();
  await quantities.first().fill("2");
  await quantities.last().fill("1");
  await add(page);
  await page.goto(store + "cart/");
  await expect(page.locator(".nook-line")).toHaveCount(3);
  await expect(line(page, "NK-204")).toContainText("258,00");
  await expect(line(page, "NK-205").locator("input")).toHaveValue("2");
  await line(page, "NK-206").locator(".nook-remove").click();
  await expect(page.locator(".nook-line")).toHaveCount(2);
  await review(page);
  const order = await place(page);
  await expect(order).toContainText("NK-204");
  await expect(order).toContainText("NK-205");
  await expect(order).not.toContainText("NK-206");
  await expect(order.locator(".nook-order-total")).toContainText("528,00");
});

test("simple personalisation and both bundle pricing models agree with checkout", async ({page}) => {
  const simple = await example(page, "NK-119", "simple");
  await expect(simple.locator("select")).toHaveJSProperty("required", true);
  await simple.locator("select").selectOption({index: 2});
  await simple.locator("input[type=text]").fill("Alex & Kim");
  await simple.locator("textarea").fill("Für <Alex> & Kim");
  await expect(simple.locator("output")).toHaveText(/102,00/);
  await add(page);
  const fixed = await example(page, "NK-187", "bundle");
  await expect(fixed.locator("output")).toHaveText(/95,00/);
  await fixed.locator("select").selectOption({index: 2});
  await fixed.locator("label").filter({has: page.locator("input[type=radio]")}).last().click();
  await expect(fixed.locator("output")).toHaveText(/105,75/);
  await add(page);
  const dynamic = await example(page, "NK-140", "bundle");
  await expect(dynamic.locator("output")).toHaveText(/155,00/);
  const base = dynamic.locator("label").filter({hasText: "Relay Unterbau"});
  await base.click();
  await expect(dynamic.locator("output")).toBeHidden();
  await base.click();
  const accessories = dynamic.locator('[data-required="0"] .nook-choice');
  await expect(accessories).toHaveCount(3);
  await accessories.nth(1).click();
  await expect(dynamic.locator("output")).toHaveText(/187,00/);
  await expect(dynamic.locator("[data-bundle-qty]:visible")).toHaveCount(1);
  await expect(accessories.nth(1).locator("input")).toBeChecked();
  await expect(dynamic.locator("[data-bundle-qty]:visible")).toContainText("Menge");
  await accessories.nth(1).click();
  await expect(dynamic.locator("output")).toHaveText(/155,00/);
  await expect(dynamic.locator("[data-bundle-qty]:visible")).toHaveCount(0);
  await accessories.nth(1).click();
  await accessories.first().click();
  await accessories.last().click();
  await expect(dynamic.locator("[data-bundle-qty]:visible")).toHaveCount(3);
  await dynamic.locator("[data-bundle-qty]:visible input").first().fill("2");
  await expect(dynamic.locator("output")).toHaveText(/420,00/);
  await add(page);
  await page.goto(store + "cart/");
  await expect(page.locator(".nook-line")).toHaveCount(3);
  await expect(page.locator(".nook-lines")).toContainText("Für <Alex> & Kim");
  await expect(page.locator(".nook-line .nook-bundle-part")).toHaveCount(6);
  await review(page);
  const order = await place(page);
  await expect(order).toContainText("Alex & Kim");
  await expect(order.locator(".nook-order-total")).toContainText("627,75");
});

async function payForPlan(page) {
  await example(page, "NK-176", "downloadable");
  await add(page);
  await page.goto(store + "cart/");
  await review(page);
  await expect(page.locator(".nook-order")).toContainText("Kein Versand und keine Abholung erforderlich");
  await expect(page.locator(".nook-order")).toContainText("Downloadlinks");
  const order = await place(page);
  await expect(order.locator(".nook-delivery")).toContainText("Nach der simulierten Zahlung");
  await expect(order.locator(".nook-delivery a")).toHaveCount(0);
  const pay = order.locator('[data-service="cash"]');
  await expect(pay).toContainText("Zahlung simulieren");
  await pay.click();
  const file = order.locator('[data-download-state="active"]');
  await expect(file).toContainText("5 / 5");
  await expect(file).toContainText("Gültig bis");
  return file.locator("a").getAttribute("href");
}

test("virtual appointment and private plan use a digital guest checkout, with five real downloads", async ({page}) => {
  const virtual = await example(page, "NK-093", "virtual");
  await virtual.locator('input[type="date"]').fill("2035-09-10");
  await virtual.locator(".nook-choice").filter({hasText: "Sichtachsen"}).click();
  await virtual.locator(".nook-choice").filter({hasText: "Tageslicht"}).click();
  await add(page);
  const href = await payForPlan(page);
  await expect(page.locator(".nook-document")).toContainText("Tageslicht");
  await expect(page.locator(".nook-order-total")).toContainText("87,00");
  const receipt = page.locator('[data-order-mail="receipt"]');
  const preview = await receipt.evaluate(async form => {
    const data = new FormData(form);
    data.set("channel", "preview");
    const response = await fetch(form.action, {method: "POST", body: data});
    return new DOMParser().parseFromString(await response.text(), "text/html").body.textContent;
  });
  expect(preview).toContain("Tageslicht");
  expect(preview).toContain("Downloads");
  expect((await page.request.head(href)).status()).toBe(200);
  // A server error page must never be saved as a plan or decrement the counter.
  await page.route(href, route => route.fulfill({status: 200, contentType: "text/html", body: "<p>Unavailable</p>"}), {times: 1});
  await page.locator('[data-download-state="active"] a').click();
  await expect(page.locator(".nook-delivery [role=alert]")).toContainText("PDF");
  await page.locator(".nook-refresh").click();
  await expect(page.locator(".nook-delivery")).toContainText("5 / 5");
  const plan = readFileSync(new URL("../../packages/site_package/Resources/Private/Data/Shop/nook-fjord-1-20.pdf", import.meta.url));
  for (let i = 1; i <= 5; i++) {
    const [download] = await Promise.all([
      page.waitForEvent("download", {timeout: 15000}),
      page.locator('[data-download-state="active"] a').click(),
    ]);
    expect(download.suggestedFilename()).toBe("nook-fjord-1-20.pdf");
    expect(readFileSync(await download.path()).equals(plan)).toBe(true);
    if (i < 5) await expect(page.locator(".nook-delivery")).toContainText((5 - i) + " / 5");
    if (i === 1) {
      await page.reload();
      await expect(page.locator(".nook-delivery")).toContainText("4 / 5");
    }
  }
  await expect(page.locator('[data-download-state="exhausted"]')).toBeVisible();
  expect((await page.request.get(href)).status()).toBe(410);
  await page.reload();
  await expect(page.locator('[data-download-state="exhausted"]')).toBeVisible();
  await expect(page.locator(".nook-delivery a")).toHaveCount(0);
});

test("withdrawing a paid download revokes the already issued link", async ({page}) => {
  const href = await payForPlan(page);
  await page.locator(".nook-withdraw summary").click();
  await page.locator('[data-service="withdraw"]').click();
  await expect(page.locator('[data-download-state="revoked"]')).toBeVisible();
  expect((await page.request.get(href)).status()).toBe(404);
  await expect(page.locator(".nook-delivery a")).toHaveCount(0);
  await page.locator('[data-service="refund"]').click();
  await expect(page.locator('[data-service="credit"]')).toBeVisible();
});

test("the product type navigator links to seven purchasable examples in the active language", async ({page}) => {
  await page.goto(store + "catalogue/");
  const examples = page.locator(".nook-types a[data-kind]");
  await expect(examples).toHaveCount(7);
  const links = await examples.evaluateAll(nodes => nodes.map(a => [a.dataset.productType, a.pathname]));
  expect(links).toEqual([
    ["simple", "NK-119"], ["configurable", "NK-117"], ["grouped", "NK-046"],
    ["bundle", "NK-187"], ["bundle", "NK-140"], ["virtual", "NK-093"], ["downloadable", "NK-176"],
  ].map(([type, sku]) => [type, store + "product/" + slugs.get(sku) + "/"]));
  await fits(page);
});

test("mixed pickup and digital orders also work with JavaScript disabled", async ({browser, baseURL}) => {
  const page = await browser.newPage({baseURL, javaScriptEnabled: false, ignoreHTTPSErrors: true});
  try {
    await example(page, "NK-176", "downloadable");
    await page.locator(".nook-detail .nook-add-row [type=submit]").click();
    await expect(line(page, "NK-176")).toBeVisible();
    const variants = await example(page, "NK-117", "configurable");
    await variants.locator("label").filter({hasText: "NK-202"}).click();
    await page.locator(".nook-detail .nook-add-row [type=submit]").click();
    await expect(line(page, "NK-202")).toBeVisible();
    await review(page);
    await expect(page.locator(".nook-order")).toContainText("Abholung in Wien");
    const order = await place(page);
    await expect(order.locator(".nook-order-total")).toContainText("230,00");
    await expect(order.locator(".nook-delivery a")).toHaveCount(0);
    await order.locator('[data-service="cash"]').click();
    await expect(order.locator('[data-download-state="active"]')).toBeVisible();
    await page.goto("/zh/desiderio/extensions/shop/cart/");
    await expect(order).toContainText("单幅宽度");
    await expect(order).toContainText("摆放图");
    await expect(order.locator('[data-download-state="active"]')).toBeVisible();
  } finally {
    await page.close();
  }
});
