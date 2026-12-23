import { readFileSync } from "node:fs";
import { expect, test } from "@playwright/test";

const shop = "/desiderio/extensions/shop/";
const product = shop + "product/cove-reading-chair/";

async function open(page, url) {
  const response = await page.goto(url);
  expect(response.status()).toBe(200);
  await expect(page.locator("[data-nook]")).toBeVisible();
  expect(await page.locator('link[rel="stylesheet"], script[src]').evaluateAll(nodes =>
    nodes.map(node => node.href || node.src).filter(url => /bootstrap|ws_commerce.+\.(css|js)/i.test(url))
  )).toEqual([]);
  await page.evaluate(() => document.fonts.ready);
  expect(await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1);
}

test("browse the collection and search across all categories by a furnishing problem", async ({page}) => {
  await open(page, shop + "catalogue/");
  await expect(page.locator(".nook-categories a")).toHaveCount(11);
  await expect(page.locator(".nook-collection-title sup")).toHaveText("200");
  await expect(page.locator(".nook-card").first()).toBeVisible();
  await page.locator('.nook-categories a[href$="/shelving/"]').click();
  await expect(page.locator(".nook-categories [aria-current=page]")).toHaveText("Shelving");
  await expect(page.locator(".nook-collection-title sup")).toHaveText("20");
  await page.locator("[data-open-finder]").click();
  const dialog = page.locator(".nook-finder");
  await expect(dialog.locator("[data-result-count]")).toHaveText("200 pieces");
  const input = dialog.getByRole("searchbox");
  await expect(input).toBeFocused();
  await input.fill("nooktestnothingmatches");
  await expect(dialog.locator("[data-no-results]")).toBeVisible();
  await input.fill("block DOOR cove");
  await expect(dialog.locator("[data-result-count]")).toHaveText("1 piece");
  await input.press("ArrowDown");
  await expect(dialog.locator("li:visible a")).toBeFocused();
  await Promise.all([
    page.waitForURL(url => url.pathname === product),
    page.keyboard.press("Enter"),
  ]);
});

test("translated category pages keep the shop navigation and link to the same catalogue", async ({page}) => {
  for (const [prefix, title, label, bag] of [
    ["/de", "Möbelkatalog", "Regale", "Warenkorb"],
    ["/hu", "Bútorkatalógus", "Polcok", "Kosár"],
    ["/zh", "家具目录", "置物架", "购物袋"],
  ]) {
    await open(page, prefix + shop + "shelving/");
    await expect(page.locator(".desiderio-breadcrumb__list")).toContainText(title);
    await expect(page.locator(".desiderio-breadcrumb__page")).toHaveText(label);
    await expect(page.locator(".nook-categories [aria-current=page]")).toHaveText(label);
    const cart = page.locator(".nook-bag");
    await expect(cart).toHaveAccessibleName(bag);
    await expect(cart.locator("[data-count]")).toBeHidden();
    await expect(page.locator(".nook-card")).toHaveCount(20);
    await expect(page.locator(".nook-card-link").first()).toHaveAttribute("href", new RegExp("^" + prefix + shop + "product/"));
  }
});

const catalogue = locale => JSON.parse(readFileSync(
  new URL(`../../packages/site_package/Resources/Private/Data/Shop/${locale}.json`, import.meta.url), "utf8",
));

for (const [locale, material] of [["de", "Eiche"], ["hu", "tölgy"], ["zh", "橡木"]]) {
  test(`the ${locale} storefront carries translated product copy through search, reviews and bag`, async ({page}) => {
    const texts = catalogue(locale);
    const chair = texts["NK-021"];
    const shelf = texts["NK-001"];
    await open(page, "/" + locale + shop + "catalogue/");
    await expect(page.locator(".nook-note")).toContainText("Sven Wappler");
    const card = page.locator('.nook-card[data-sku="NK-001"]');
    await expect(card.locator("h3")).toHaveText(shelf.name);
    await expect(card.locator("img").last()).toHaveAttribute("alt", shelf.imageAlt[2]);
    await page.locator("[data-open-finder]").click();
    const finder = page.locator(".nook-finder");
    const search = finder.getByRole("searchbox");
    await search.fill(material + " NK-001");
    await expect(finder.locator("li:visible strong")).toHaveText(shelf.name);
    await search.fill(chair.name);
    await finder.locator("li:visible a").click();
    await expect(page.locator(".nook-title")).toHaveText(chair.name);
    await expect(page.locator(".nook-problem")).toHaveText(chair.problem);
    await expect(page.locator(".nook-problem + p")).toHaveText(chair.description);
    await expect(page.locator(".nook-facts dd")).toHaveText([chair.dimensions, chair.material, chair.color]);
    await expect(page.locator("[data-zoom] img").first()).toHaveAttribute("alt", chair.imageAlt[0]);
    const feedback = page.locator(".nook-feedback > li");
    await expect(feedback).toHaveCount(chair.reviews.length);
    for (const review of chair.reviews) {
      const item = feedback.filter({hasText: review.title});
      await expect(item.locator("p")).toHaveText(review.body);
      if (review.answer) await expect(item.locator("blockquote span")).toHaveText(review.answer);
    }
    await page.locator(".nook-detail [data-buy] [type=submit]").click();
    await expect(page.locator("[data-count]")).toHaveText("1");
    await page.locator(".nook-bag").click();
    await expect(page.locator(".nook-preview strong")).toHaveText(chair.name);
    await page.goto(shop + "cart/");
    await expect(page.locator(".nook-preview strong")).toHaveText("Cove Reading Chair");
  });
}

test("enlarged text keeps the mobile shop actions and search results in reach", async ({page}) => {
  await page.setViewportSize({width: 320, height: 740});
  await open(page, "/de" + shop + "catalogue/");
  await page.addStyleTag({content: "html { font-size: 125% !important; }"});
  await expect(page.getByRole("link", {name: "Warenkorb", exact: true})).toBeVisible();
  await page.locator("[data-open-finder]").click();
  await page.locator("[data-max-width]").fill("80");
  await expect(page.locator(".nook-results li:visible").first()).toBeVisible();
  const clipped = await page.locator(".nook-bar, .nook-intro .nook-btn, .nook-caption-link, .nook-finder, .nook-results")
    .evaluateAll(items => items.filter(item => item.scrollWidth > item.clientWidth + 2).map(item => item.className));
  expect(clipped).toEqual([]);
});

test("the finder uses product specifications and sorts matches by price and rating", async ({page}) => {
  await open(page, shop + "catalogue/");
  await page.locator("[data-open-finder]").click();
  const dialog = page.locator(".nook-finder");
  const input = dialog.getByRole("searchbox");
  await input.fill("boucle NK-021");
  await expect(dialog.locator("li:visible strong")).toHaveText("Cove Reading Chair");
  await input.fill("oak");
  const items = dialog.locator("li:visible");
  const count = await items.count();
  expect(count).toBeGreaterThan(10);
  for (const [mode, attr, direction] of [["high", "price", -1], ["low", "price", 1], ["rating", "score", -1]]) {
    await dialog.locator("select").selectOption(mode);
    await expect(items).toHaveCount(count);
    const values = await items.evaluateAll((nodes, key) => nodes.map(node => Number(node.dataset[key])), attr);
    expect(values).toEqual([...values].sort((a, b) => direction * (a - b)));
  }
  await input.press("ArrowDown");
  await page.keyboard.press("ArrowDown");
  await expect(items.nth(1).locator("a")).toBeFocused();
  await page.keyboard.press("ArrowUp");
  await page.keyboard.press("ArrowUp");
  await expect(input).toBeFocused();
});

test("the finder combines space, budget and search without excluding exact matches", async ({page}) => {
  await open(page, shop + "catalogue/");
  await expect(page.locator(".nook-results li")).toHaveCount(0);
  await page.locator("[data-open-finder]").click();
  const finder = page.getByRole("dialog");
  const width = finder.getByRole("spinbutton", {name: "Max. width cm"});
  const price = finder.getByRole("spinbutton", {name: "Max. price EUR"});
  const results = finder.locator("li:visible");
  await expect(finder.locator('li[data-width=""]')).toHaveCount(0);
  await price.fill("690");
  await width.fill("72");
  expect(await results.count()).toBeGreaterThan(30);
  expect(await results.evaluateAll(items => items.every(item =>
    Number(item.dataset.width) <= 72 && Number(item.dataset.price) <= 690
  ))).toBe(true);
  await finder.getByRole("searchbox").fill("cove reading");
  await expect(results).toHaveCount(1);
  await expect(results.locator(".nook-match-size")).toHaveText("72 × 76 × 74 cm");
  await width.fill("71");
  await expect(finder.locator("[data-no-results]")).toBeVisible();
  await width.fill("72");
  await price.fill("689");
  await expect(results).toHaveCount(0);
  await finder.getByRole("button", {name: "Reset"}).click();
  await expect(width).toHaveValue("");
  await expect(price).toHaveValue("");
  await expect(finder.getByRole("searchbox")).toBeFocused();
  await expect(results).toHaveCount(200);
  await page.keyboard.press("Escape");
  await page.locator("[data-open-finder]").click();
  await expect(results).toHaveCount(200);
});

test("switch between studio and room views across collection pages", async ({page}) => {
  await open(page, shop + "catalogue/");
  const control = page.locator(".nook-rooms");
  const card = page.locator(".nook-card").first();
  await expect(control).toHaveAttribute("aria-pressed", "false");
  await control.click();
  await expect(card.locator(".nook-alt")).toHaveCSS("opacity", "1");
  await expect.poll(() => card.locator(".nook-alt").evaluate(image => image.naturalWidth)).toBeGreaterThan(0);
  await expect(card.locator(".nook-alt")).toHaveAttribute("aria-hidden", "false");
  await expect(card.locator("img").first()).toHaveAttribute("aria-hidden", "true");
  await page.locator('.nook-pagination a[href*="collection-2/"]').first().click();
  await expect(control).toHaveAttribute("aria-pressed", "true");
  await control.click();
  await expect(card.locator(".nook-alt")).toHaveCSS("opacity", "0");
});

test("view all three photos, zoom the selected image, and close with Escape", async ({page}) => {
  await open(page, product);
  const gallery = page.locator("[data-gallery]");
  const photos = gallery.locator("[data-zoom] img");
  await expect(photos).toHaveCount(3);
  const sources = await photos.evaluateAll(nodes => nodes.map(node => node.src));
  expect(new Set(sources).size).toBe(3);
  for (const thumbnail of await gallery.locator("[data-index]").all()) {
    await thumbnail.click();
    await expect(thumbnail).toHaveAttribute("aria-pressed", "true");
    const alt = await thumbnail.locator("img").getAttribute("alt");
    expect(alt.length).toBeGreaterThan(10);
    await gallery.locator("[data-enlarge]").click();
    const zoom = gallery.locator("dialog img");
    await expect(zoom).toBeVisible();
    await expect(zoom).toHaveAttribute("alt", alt);
    await expect.poll(() => zoom.evaluate(node => node.naturalWidth)).toBeGreaterThanOrEqual(900);
    await page.keyboard.press("Escape");
    await expect(gallery.locator("dialog")).toBeHidden();
  }
  await gallery.locator("[data-enlarge]").click();
  const viewer = gallery.locator("dialog");
  await viewer.locator('[data-photo-step="1"]').click();
  await expect(viewer.locator("[data-photo-position]")).toHaveText("1");
  await page.keyboard.press("ArrowRight");
  await expect(viewer.locator("[data-photo-position]")).toHaveText("2");
  await expect(viewer.locator("img")).toHaveAttribute("alt", await photos.nth(1).getAttribute("alt"));
  await page.keyboard.press("Escape");
  await expect(gallery.locator("[data-index]").nth(1)).toHaveAttribute("aria-pressed", "true");
  await expect(page.locator(".nook-related .nook-card")).toHaveCount(4);
});

test("the rating links to the product's fictional reviews and matches their distribution", async ({page}) => {
  await open(page, product);
  await expect(page.locator('meta[name="robots"]')).toHaveAttribute("content", /noindex/);
  const metadata = await page.locator('script[type="application/ld+json"]').allTextContents();
  expect(metadata.join("")).toContain("WebSite");
  expect(metadata.join("")).not.toMatch(/aggregateRating|Nook Demo|NK-021/);
  const reviews = page.locator("#reviews");
  await page.locator('.nook-price-row a[href="#reviews"]').click();
  await expect(reviews).toBeInViewport();
  await expect(reviews.locator("h2")).toHaveText("Demo reviews");
  const feedback = reviews.locator(".nook-feedback > li");
  expect(await feedback.count()).toBeGreaterThanOrEqual(2);
  expect(await reviews.locator(".nook-distribution li > span:last-child").evaluateAll(nodes =>
    nodes.reduce((sum, node) => sum + Number(node.textContent), 0)
  )).toBe(await feedback.count());
  await expect(feedback.first().locator("h3")).toHaveText(/\S/);
  await expect(feedback.first().locator("p")).toHaveText(/\S/);
  await expect(reviews.locator("blockquote")).toContainText("Reply from Nook");
  await expect(reviews.locator("form")).toHaveCount(0);
  await page.emulateMedia({forcedColors: "active"});
  const stars = reviews.locator(".nook-score .nook-stars");
  const filled = await stars.locator(".nook-stars-fill").evaluate(star => getComputedStyle(star).color);
  await expect(stars.locator("span:first-child")).not.toHaveCSS("color", filled);
});

test("quick add, edit the quantity and finish the simulated checkout", async ({page}) => {
  await open(page, shop + "catalogue/");
  await page.locator(".nook-quick").first().click();
  await expect(page.locator("[data-count]")).toHaveText("1");
  await expect(page.locator(".nook-toast")).toBeInViewport();
  await expect(page.locator("[data-message]")).toHaveText(/added/i);
  await page.locator(".nook-toast a").click();
  await expect(page.locator(".nook-line")).toHaveCount(1);
  await page.locator('[data-step="1"]').click();
  await expect(page.locator("[data-stepper] input")).toHaveValue("2");
  await expect(page.locator(".nook-apply")).toBeVisible();
  await page.locator('.nook-edit-qty [type="submit"]').click();
  await expect(page.locator("[data-count]")).toHaveText("2");
  await expect(page.locator(".nook-apply")).toBeHidden();
  await page.locator(".nook-totals a").click();
  await expect(page).toHaveURL(url => url.pathname === shop + "checkout/");
  await expect(page.locator('.nook-order input:not([type="hidden"])')).toHaveCount(0);
  await page.locator(".nook-order button[type=submit]").click();
  await expect(page.locator(".nook-document")).toContainText("DEMO-INV-");
  await expect(page.locator(".nook-document")).toContainText("2 ×");
  await expect(page.locator(".nook-document")).toContainText("No payment");
  await page.locator(".nook-bag").click();
  await expect(page.locator(".nook-empty")).toBeVisible();
});

test("a narrow bag applies both quantity edits and removes only the chosen item", async ({page}) => {
  await page.setViewportSize({width: 320, height: 900});
  await open(page, shop + "catalogue/");
  for (const index of [0, 1]) {
    await page.locator(".nook-quick").nth(index).click();
    await expect(page.locator("[data-count]")).toHaveText(String(index + 1));
  }
  await page.locator(".nook-bag").click();
  const lines = page.locator(".nook-line");
  await expect(lines).toHaveCount(2);
  const quantities = page.locator(".nook-edit input[type=number]");
  await quantities.first().fill("99");
  await quantities.last().fill("3");
  await page.locator(".nook-totals a").click();
  const update = page.locator('.nook-edit-qty [type="submit"]').first();
  await expect(update).toBeFocused();
  await update.click();
  await expect(page.locator("[data-count]")).toHaveText("102");
  await expect(lines.first().locator(".nook-line-subtotal")).toHaveText("Subtotal (99)");
  await expect(lines.last().locator(".nook-line-subtotal")).toHaveText("Subtotal (3)");
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
  const title = await lines.first().locator(".nook-preview strong").innerText();
  await lines.first().getByRole("button", {name: "Remove " + title}).click();
  await expect(lines).toHaveCount(1);
  await expect(lines).not.toContainText(title);
  await expect(page.locator("[data-count]")).toHaveText("3");
});

test("the product, cart and remove forms work without JavaScript", async ({browser, baseURL}) => {
  const page = await browser.newPage({baseURL, javaScriptEnabled: false, ignoreHTTPSErrors: true});
  try {
    await open(page, product);
    await page.locator(".nook-detail input[type=number]").fill("3");
    await page.locator(".nook-detail [data-buy] [type=submit]").click();
    await expect(page.locator(".nook-edit input[type=number]")).toHaveValue("3");
    await page.getByRole("button", {name: "Remove Cove Reading Chair"}).click();
    await expect(page.locator(".nook-empty")).toBeVisible();
  } finally {
    await page.close();
  }
});

async function documentCopy(page, name, filename) {
  const [download] = await Promise.all([
    page.waitForEvent("download"),
    page.locator('[data-service="' + name + '"]').click(),
  ]);
  expect(download.suggestedFilename()).toMatch(filename);
  expect(readFileSync(await download.path()).subarray(0, 5).toString()).toBe("%PDF-");
}

test("German demo order, single cash receipt, confirmed withdrawal and full refund", async ({page, request}) => {
  const store = "/de" + shop;
  await open(page, store + "catalogue/");
  await expect(page.locator(".nook-service-links")).toContainText("Keine Zahlung");
  await expect(page.locator(".nook-service-links a").last()).toHaveAttribute("href", /\/cart\/#nook-withdraw$/);
  const warranty = page.locator(".nook-terms img");
  expect((await request.get(await warranty.getAttribute("src"))).ok()).toBeTruthy();
  await page.locator('.nook-card[data-sku="NK-001"] .nook-quick').click();
  await expect(page.locator("[data-count]")).toHaveText("1");
  await open(page, store + "checkout/");
  await expect(page.locator("[data-specs]")).toContainText("Eiche");
  const submit = page.locator("[data-finish]");
  const payload = await submit.evaluate(form => Object.fromEntries(new FormData(form)));
  await submit.locator("button").click();
  const order = page.locator(".nook-document");
  await expect(order).toContainText("DEMO-ORD-");
  await expect(order).toContainText("DEMO-INV-");
  await expect(order).toContainText("NK-001");
  await expect(order).toContainText(catalogue("de")["NK-001"].name);
  await page.goto(shop + "cart/");
  await expect(order).toContainText("Rill Window Bookcase");
  await page.goto(store + "cart/");
  await expect(order).toContainText(catalogue("de")["NK-001"].name);
  await expect(page.locator('[data-service="receipt"]')).toHaveCount(0);
  const cart = store + "cart/";
  await page.request.post(cart, {form: payload});
  await page.reload();
  await expect(order).toHaveCount(1);
  const invoice = await page.locator('[data-service="invoice"]').evaluate(button => Object.fromEntries(new FormData(button.form)));
  expect((await request.post(cart, {form: invoice})).status()).toBe(403);
  await documentCopy(page, "invoice", /^DEMO-INV-\d+-invoice.pdf$/);
  await expect(page.locator('[data-service="invoice"]')).toBeEnabled();
  await documentCopy(page, "invoice", /^DEMO-INV-\d+-invoice.pdf$/);
  await order.locator(".nook-mail summary").click();
  const mail = order.locator('[data-order-mail="invoice"]');
  expect((await request.post(cart, {form: {...invoice, channel: "eml"}})).status()).toBe(403);
  const [preview] = await Promise.all([
    page.context().waitForEvent("page"),
    mail.locator('[value="preview"]').click(),
  ]);
  await expect(preview.locator("body")).toContainText(catalogue("de")["NK-001"].name);
  await expect(preview.locator("img").first()).toHaveJSProperty("complete", true);
  expect(await preview.locator("img").first().evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
  expect(await preview.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1);
  await preview.close();
  const [message] = await Promise.all([
    page.waitForEvent("download"),
    mail.locator('[value="eml"]').click(),
  ]);
  expect(message.suggestedFilename()).toMatch(/^DEMO-ORD-\d+-invoice.eml$/);
  const mime = readFileSync(await message.path(), "utf8");
  expect(mime).toContain("Content-Type: text/plain");
  expect(mime).toContain("Content-Type: text/html");
  expect(mime).toContain("Content-ID: <mark@nook.invalid>");
  expect(mime.match(/Content-Type: application\/pdf/g)).toHaveLength(2);
  await expect(mail.locator('[value="eml"]')).toBeEnabled();
  const cash = page.locator('[data-service="cash"]');
  const pay = await cash.evaluate(button => Object.fromEntries(new FormData(button.form)));
  await cash.click();
  await expect(order).toContainText("DEMO-CASH-");
  const receipt = (await order.innerText()).match(/DEMO-CASH-\d+/)[0];
  await page.request.post(cart, {form: pay});
  await page.reload();
  await expect(order).toContainText(receipt);
  await expect(cash).toHaveCount(0);
  await documentCopy(page, "receipt", /^DEMO-CASH-\d+-receipt.pdf$/);
  await page.getByText("Vertrag widerrufen", {exact: true}).filter({visible: true}).last().click();
  await expect(page.locator(".nook-withdraw")).toContainText("alex@example.invalid");
  await page.getByRole("button", {name: "Widerruf bestätigen", exact: true}).click();
  await expect(order).toContainText("Widerruf eingegangen");
  await documentCopy(page, "ack", /^DEMO-ORD-\d+-ack.pdf$/);
  await page.locator('[data-service="refund"]').click();
  await expect(order).toContainText("DEMO-CR-");
  await expect(page.locator('[data-service="refund"]')).toHaveCount(0);
  await documentCopy(page, "credit", /^DEMO-CR-\d+-credit.pdf$/);
  expect(await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1);
});

for (const locale of ["zh", "hu"]) {
  test(locale + " demo invoice, contract and withdrawal before pickup", async ({page}) => {
    const store = "/" + locale + shop;
    await open(page, store + "catalogue/");
    await page.locator('.nook-card[data-sku="NK-001"] .nook-quick').click();
    await expect(page.locator("[data-count]")).toHaveText("1");
    await open(page, store + "checkout/");
    await page.locator("[data-finish] button").click();
    await expect(page.locator(".nook-document")).toContainText("DEMO-INV-");
    await expect(page.locator(".nook-document")).toContainText(catalogue(locale)["NK-001"].name);
    await documentCopy(page, "invoice", /^DEMO-INV-\d+-invoice.pdf$/);
    await documentCopy(page, "contract", /^DEMO-ORD-\d+-contract.pdf$/);
    await page.locator(".nook-withdraw summary").click();
    await page.locator('[data-service="withdraw"]').click();
    await expect(page.locator('[data-service="ack"]')).toBeVisible();
    await expect(page.locator('[data-service="cash"], [data-service="receipt"]')).toHaveCount(0);
  });
}

test("a stale checkout keeps the changed bag, and a fresh review works without JavaScript", async ({browser, baseURL}) => {
  const context = await browser.newContext({baseURL, javaScriptEnabled: false, ignoreHTTPSErrors: true});
  const page = await context.newPage();
  try {
    await open(page, product);
    await page.locator(".nook-detail [data-buy] [type=submit]").click();
    await page.locator(".nook-totals a").click();
    const reviewed = page.locator("[data-finish] button");
    await expect(reviewed).toBeVisible();
    const other = await page.context().newPage();
    await other.goto(shop + "cart/");
    await other.locator(".nook-edit input[type=number]").fill("2");
    await other.locator('.nook-edit-qty [type="submit"]').click();
    await expect(other.locator(".nook-edit input[type=number]")).toHaveValue("2");
    await other.close();
    await reviewed.click();
    await expect(page.locator("#nook-changed")).toBeVisible();
    await expect(page.locator(".nook-document")).toHaveCount(0);
    await page.locator(".nook-totals a").click();
    await reviewed.click();
    await expect(page.locator(".nook-document")).toContainText("2 ×");
    await documentCopy(page, "invoice", /^DEMO-INV-\d+-invoice.pdf$/);
    await page.locator(".nook-withdraw summary").click();
    await page.locator('[data-service="withdraw"]').click();
    await expect(page.locator('[data-service="ack"]')).toBeVisible();
  } finally {
    await context.close();
  }
});
