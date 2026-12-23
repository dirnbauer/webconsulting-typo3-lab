import { expect, test } from "@playwright/test";

const extensions = "/de/desiderio/extensions/";
const trail = "main .desiderio-breadcrumb";
const current = '[aria-current="page"]';

async function openTrail(page, url) {
  const response = await page.goto(url, { waitUntil: "domcontentloaded" });
  expect(response.status()).toBe(200);
  const breadcrumb = page.locator(trail);
  await expect(breadcrumb.locator(current)).toHaveCount(1);
  await expect(breadcrumb.locator("a" + current)).toHaveCount(0);
  return breadcrumb;
}

for (const [prefix, title] of [
  ["", "Cove Reading Chair"],
  ["/de", "Cove Lesefauteuil"],
  ["/hu", "Cove olvasófotel"],
  ["/zh", "Cove 阅读椅"],
]) {
  test(`product breadcrumb uses the localized product name for ${prefix || "English"}`, async ({ page }) => {
    const shop = prefix + "/desiderio/extensions/shop/";
    const breadcrumb = await openTrail(page, shop + "product/cove-reading-chair/");
    await expect(breadcrumb.locator(current)).toHaveText(title);
    await expect(breadcrumb.locator("a").last()).toHaveAttribute("href", shop + "catalogue/");
    await expect(page.locator("h1")).toHaveText(title);
    expect(await breadcrumb.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true);
  });
}

for (const url of [
  "/de/resources/news/article/desiderio-2-6-adds-theme-presets-per-page/",
  "/blog/news/detail/article/round-egg-layouts-prove-popular-for-small-gatherings",
  extensions + "events/event/ai-zurich-2027/",
  extensions + "events/registration/ai-berlin-2027/",
  extensions + "jobs/detail/php-developer-budapest/",
  extensions + "addresses/directory/aeloria-nightwind/",
  extensions + "glossary/terms/accessibility-tree/",
  "/ai/agentic-skills/find/skill/typo3-upgrade-run/",
  "/resources/public-websites-austria/profile/abfaltersbach-at-498aa4a4/",
]) {
  test(`breadcrumb matches the rendered record at ${url}`, async ({ page }) => {
    const breadcrumb = await openTrail(page, url);
    const heading = await page.locator("h1").innerText();
    expect(heading.trim()).not.toBe("");
    await expect(breadcrumb.locator(current)).toHaveText(heading);
    expect(await breadcrumb.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true);
  });
}

for (const [path, title] of [
  ["shop/catalogue/collection-2/", "Möbelkatalog"],
  ["events/list/events-2/", "Liste mit Filtern"],
  ["jobs/list/", "Stellenliste"],
  ["addresses/directory/", "Verzeichnis"],
  ["news/list/", "Nachrichtenliste"],
  ["jobs/apply/php-developer-budapest/", "Bewerbung für: PHP-Entwickler:in"],
  ["/de/resources/news/page-2/", "News und Releases"],
  ["/blog/category/category/news", "News"],
  ["/blog/tag/tag/eggs", "Eier"],
  ["/blog/archive/archive/2026/mai", "Mai 2026"],
]) {
  test(`breadcrumb preserves the view label at ${path}`, async ({ page }) => {
    const breadcrumb = await openTrail(page, path.startsWith("/") ? path : extensions + path);
    await expect(breadcrumb.locator(current)).toHaveText(title);
  });
}
