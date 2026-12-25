import { expect, test } from "@playwright/test";

const examples = [
  ["/resources/ai-predictions-2027/", "www.youtube-nocookie.com"],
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
      await expect(button).toHaveAccessibleName(/YouTube/);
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

for (const path of [
  ...["", "/de", "/hu", "/zh"].map(lang => lang + "/content-types/navigation-wayfinding/"),
  "/desiderio/extensions/addresses/directory/alistair-elderwick/",
]) {
  test(`map on ${path} loads locally without activation`, async ({ page }) => {
    const external = [];
    await page.route(/https?:\/\/([^.]+\.)*openstreetmap\.org\//, async route => {
      external.push(route.request().url());
      await route.abort();
    });
    // Avoid accessing public tile servers during automated tests.
    await page.route("**/lab-map/**", route => route.fulfill({
      contentType: "image/png",
      body: Buffer.from("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=", "base64"),
    }));
    await page.goto(path);
    if (path.startsWith("/desiderio/extensions/addresses/")) {
      const open = page.locator(".desiderio-address__map .map-embed__open");
      await expect(open).toBeVisible();
      await expect(open).toHaveAttribute("href", /^https:\/\/www\.openstreetmap\.org\//);
      await expect(open).toHaveAttribute("target", "_blank");
      await expect(open).toHaveAttribute("rel", /\bnoopener\b/);
      await expect(open).toHaveAttribute("rel", /\bnoreferrer\b/);
    }
    const map = page.locator(".lab-map").first();
    await map.scrollIntoViewIfNeeded();
    await expect(map.locator(".leaflet-tile-loaded").first()).toBeVisible();
    await expect(map.locator(".leaflet-tile").first()).toHaveCSS("border-top-width", "0px");
    await expect(map.locator(".leaflet-control-attribution")).toContainText("OpenStreetMap");
    await expect(page.locator('iframe[src*="openstreetmap"],.lab-external-media[data-provider="OpenStreetMap"]')).toHaveCount(0);
    const nextZoom = Number(await map.getAttribute("data-zoom")) + 1;
    await map.locator(".leaflet-control-zoom-in").click();
    await expect(map.locator(`img[src*="/${nextZoom}/"].leaflet-tile-loaded`).first()).toBeVisible();
    expect(external).toEqual([]);
  });
}
