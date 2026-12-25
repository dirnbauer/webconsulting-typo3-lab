import { expect, test } from "@playwright/test";

const store = "/extensions/shop/";
const certificate = "#nook-certification";
async function checkLogo(promo, baseURL) {
  const host = new URL(baseURL).hostname;
  if (host === "typo3-lab.webconsulting.at" || host.endsWith(".ddev.site")) {
    const logo = promo.getByRole("img", {name: "Österreichisches E-Commerce-Gütezeichen"});
    await expect(logo).toBeVisible();
    await expect.poll(() => logo.evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
  }
}

const statuses = [
  ["", "not certified", "10%"],
  ["/de", "nicht zertifiziert", "10 %"],
  ["/hu", "nem rendelkezik tanúsítvánnyal", "10%"],
  ["/zh", "尚未获得认证", "九折"],
];

for (const [prefix, status, discount] of statuses) {
  test("Nook certification offer and legal links " + (prefix || "en"), async ({page, baseURL}) => {
    test.setTimeout(90000);
    await page.goto(prefix + store + "checkout/");
    const promo = page.locator(certificate);
    await expect(promo).toHaveCount(1);
    await expect(promo.getByRole("heading")).toContainText(status);
    await expect(promo).toContainText(discount);
    await expect(promo).toContainText("ecg2027");
    const email = new URL(await promo.locator('a[href^="mailto:"]').getAttribute("href"));
    expect(email.pathname).toBe("office@guetezeichen.at");
    expect(email.searchParams.get("body")).toContain("ecg2027");
    await expect(promo.locator('a[href="https://www.guetezeichen.at/unternehmen/kriterien-1/"]')).toBeVisible();
    await checkLogo(promo, baseURL);
    await expect(page.locator("#nook-terms")).toContainText("2026");
    await expect(page.locator("[data-model]")).toContainText("studio@nook.invalid");
    await expect(page.locator("[data-conditions]")).toContainText("20");
    expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1);
    const nav = page.locator(".nook-service-links");
    const privacy = await nav.locator('[href$="#nook-privacy"]').getAttribute("href");
    await nav.locator('[href$="#nook-operator"]').click();
    await expect(page.locator("#nook-operator")).toContainText("office@webconsulting.at");
    await expect(page.locator("main")).toContainText("ATU68140807");
    await page.goto(privacy);
    await expect(page.locator("#nook-privacy")).toContainText("__Host-nook-demo");
    await expect(page.locator("#nook-privacy")).toContainText("wsc_cart");
  });
}

test("the German terms print separately from the order and promotion", async ({page}) => {
  await page.goto("/de" + store + "product/cove-reading-chair/");
  await page.evaluate(() => { window.print = () => {}; });
  await page.locator("[data-print-terms]").click();
  await page.emulateMedia({media:"print"});
  await expect(page.locator(".nook-print-copy [data-model]")).toBeVisible();
  await expect(page.locator(".nook-print-copy [data-support]")).toBeVisible();
  await expect(page.locator(certificate)).toBeHidden();
  await expect(page.locator(".nook-detail")).toBeHidden();
  await page.evaluate(() => window.dispatchEvent(new Event("afterprint")));
  await expect(page.locator(".nook-print-copy")).toHaveCount(0);
});

test("one consistent notice on the German shop and Gütezeichen pages", async ({page, baseURL}) => {
  test.setTimeout(90000);
  for (const path of [store, store + "catalogue/", store + "cart/", "/resources/typo3-14-in-practice/guetezeichen/"]) {
    await page.goto("/de" + path);
    await checkLogo(page.locator(certificate), baseURL);
    await expect(page.locator(certificate)).toContainText("nicht zertifiziert");
    await expect(page.locator(certificate)).toContainText("10 %");
    await expect(page.locator(certificate)).toContainText("ecg2027");
  }
});

test("the order must use the language of the reviewed terms", async ({page}) => {
  test.setTimeout(90000);
  await page.goto("/de" + store + "product/cove-reading-chair/");
  await page.locator(".nook-detail [data-buy] [type=submit]").click();
  await expect(page.locator("[data-count]")).toHaveText("1", {timeout: 20000});
  await page.goto("/de" + store + "checkout/");
  const form = await page.locator("[data-finish]").evaluate(node => Object.fromEntries(new FormData(node)));
  const changed = await page.request.post(store + "cart/", {form, maxRedirects: 0});
  expect(changed.headers().location).toContain("#nook-changed");
  await page.locator("[data-finish] button").click();
  await expect(page.locator("[data-service=contract]")).toHaveCount(1, {timeout: 20000});
  await expect(page.locator("[name=emailAck]")).toHaveCount(0);
});
