import { expect, test } from "@playwright/test";

test("the navigation title has room for descenders before the next section", async ({ page }) => {
  await page.goto("/desiderio/content-elements/navigation-wayfinding/");
  const title = page.locator('[data-slot="page-header"] h1');
  await expect(title).toBeVisible();
  const leading = await title.evaluate((node) => {
    const style = getComputedStyle(node);
    return parseFloat(style.lineHeight) / parseFloat(style.fontSize);
  });
  expect(leading).toBeGreaterThanOrEqual(1.15);
});

for (const path of ["/", "/extensions/"]) {
  test(`dark film frame keeps the player size on ${path}`, async ({ page }) => {
    await page.emulateMedia({ reducedMotion: "reduce" });
    await page.goto(path);
    const player = page.locator(".feature-video__player.lab-film").first();
    await expect(player).toBeVisible();
    const cover = player.locator(".lab-film-cover");
    await page.evaluate(() => document.documentElement.classList.remove("dark"));
    const width = await cover.evaluate((node) => node.offsetWidth);
    await page.evaluate(() => document.documentElement.classList.add("dark"));
    await expect(player).not.toHaveCSS("box-shadow", "none");
    expect(await player.evaluate((node) => getComputedStyle(node).getPropertyValue("--film-rim"))).toBeTruthy();
    expect(await cover.evaluate((node) => node.offsetWidth)).toBe(width);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);
  });
}
