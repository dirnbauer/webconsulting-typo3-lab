import { expect, test } from "@playwright/test";

test.describe.configure({ timeout: 60_000 });

const search = "/de/desiderio/extensions/events/search/";
const records = "main [data-slot=record-grid] a[data-variant=title]";
const pager = "main [data-slot=pagination]";

test("Berlin finds the conference by city in suggestions and the event search", async ({ page }) => {
  await page.goto(search);
  const input = page.locator("#event-search");
  await input.fill("Berlin");
  const option = page.locator("main [role=option]").filter({ hasText: "KI im Rathaus" });
  await expect(option).toBeVisible();
  await input.press("ArrowDown");
  await expect(option).toHaveAttribute("aria-selected", "true");
  await input.press("Escape");
  await expect(input).toHaveAttribute("aria-expanded", "false");
  await expect(input).toHaveValue("Berlin");
  await input.press("Enter");
  await expect(page.locator(records)).toHaveCount(1);
  await expect(page.locator(records)).toHaveAttribute("href", "/de/desiderio/extensions/events/event/ai-berlin-2027/");
});

test("a date-only search keeps both limits on the next page", async ({ page }) => {
  await page.goto(search);
  const start = page.locator("#event-search-start");
  const end = page.locator("#event-search-end");
  await start.fill("2027-03-01");
  await end.fill("2027-10-31");
  await page.locator("main form:has(#event-search) button[type=submit]").click();
  const links = page.locator(records);
  await expect(links).toHaveCount(9);
  const urls = nodes => nodes.map(node => node.href);
  const first = await links.evaluateAll(urls);
  await page.locator(pager).locator('a[rel="next"]').click();
  await expect(start).toHaveValue("2027-03-01");
  await expect(end).toHaveValue("2027-10-31");
  await expect(links).toHaveCount(9);
  expect(new Set([...first, ...await links.evaluateAll(urls)]).size).toBe(18);
  await expect(page.locator(pager).locator('a[rel="next"]')).toHaveCount(0);
});

test("the address directory keeps its page size and fits a narrow screen", async ({ page, isMobile }) => {
  if (isMobile) await page.setViewportSize({ width: 320, height: 800 });
  await page.goto("/desiderio/extensions/addresses/directory/");
  const menu = page.locator("main [data-slot=result-bar] details");
  const links = page.locator(records);
  await expect(links).toHaveCount(20);
  const row = page.locator(pager).first().locator("ul");
  await expect(row).toBeVisible();
  expect(await row.evaluate(el => new Set([...el.children]
    .filter(item => item.offsetWidth).map(item => item.offsetTop)).size)).toBe(1);
  await menu.locator("summary").click();
  await expect(menu.getByRole("link")).toHaveText(["20 per page", "50 per page", "100 per page", "500 per page"]);
  await menu.getByRole("link", { name: "50 per page" }).click();
  await expect(links).toHaveCount(50);
  const first = await links.first().getAttribute("href");
  await page.locator(pager).first().locator('a[rel="next"]').click();
  await expect(menu.locator("summary")).toHaveText("50 per page");
  await expect(links).toHaveCount(50);
  await expect(links.first()).not.toHaveAttribute("href", first);
});
