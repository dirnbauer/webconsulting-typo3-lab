import { expect, test } from "@playwright/test";

const examples = [
  ["/resources/ai-predictions-2027/", "www.youtube-nocookie.com"],
  ["/content-types/navigation-wayfinding/", "www.openstreetmap.org"],
];

for (const [path, host] of examples) {
  for (const language of ["", "/de", "/hu", "/zh"]) {
    test(`${language}${path} connects to ${host} only on activation`, async ({ page }) => {
      const requests = [];
      await page.route(`https://${host}/**`, async (route) => {
        requests.push(route.request().url());
        await route.fulfill({ contentType: "text/html", body: "<title>External media test</title>" });
      });
      await page.goto(language + path);
      const panel = page.locator(".lab-external-media");
      await panel.scrollIntoViewIfNeeded();
      const button = panel.getByRole("button");
      await expect(button).toBeVisible();
      await expect(button).toHaveAccessibleName(/YouTube|OpenStreetMap/);
      expect(requests).toEqual([]);
      const frame = page.locator(`iframe[src^="https://${host}/"]`);
      await expect(frame).toHaveCount(0);
      await button.focus();
      await page.keyboard.press("Enter");
      await expect(frame).toBeVisible();
      await expect.poll(() => requests.length).toBe(1);
      expect(await frame.evaluate((el) => el === document.activeElement)).toBe(true);
    });
  }
}

test("the native home film needs no third-party player or loader", async ({ page }) => {
  await page.goto("/");
  await expect(page.locator("video track[kind=captions]").first()).toBeAttached();
  await expect(page.locator('script[src*="external-media"],link[href*="external-media"],.lab-external-media')).toHaveCount(0);
});
