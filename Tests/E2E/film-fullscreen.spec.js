import { expect, test } from "@playwright/test";

test.use({ reducedMotion: "reduce" });

for (const [path, enter, leave] of [
  ["/", "Fullscreen", "Exit fullscreen"],
  ["/de/extensions/", "Vollbild", "Vollbild beenden"],
  ["/zh/extensions/", "全屏", "退出全屏"],
  ["/hu/extensions/", "Teljes képernyő", "Kilépés a teljes képernyőből"],
]) {
  test(`film fullscreen and return on ${path}`, async ({ page }) => {
    await page.goto(path, { waitUntil: "domcontentloaded" });
    const player = page.locator(".lab-film").first();
    const button = player.getByRole("button", { name: enter, exact: true });
    const video = player.locator("video");
    await expect(button).toBeVisible();
    await button.click();
    await expect.poll(() => player.evaluate(el => document.fullscreenElement === el)).toBe(true);
    const back = player.getByRole("button", { name: leave, exact: true });
    await expect(back).toBeInViewport();
    await expect.poll(() => video.evaluate(el => el.clientHeight >= innerHeight - 2)).toBe(true);
    await back.click();
    await expect(button).toBeVisible();
    await expect.poll(() => page.evaluate(() => document.fullscreenElement === null)).toBe(true);
    if (path === "/") {
      await player.locator(".lab-film-cover").click();
      await expect.poll(() => video.evaluate(el => el.currentTime)).toBeGreaterThan(0);
      await button.press("Enter");
      await expect(back).toBeVisible();
      await expect.poll(() => video.evaluate(el => el.controls && !el.paused)).toBe(true);
      await page.evaluate(() => document.exitFullscreen());
      await expect(button).toBeVisible();
      expect(await video.evaluate(el => el.currentTime > 0 && !el.paused)).toBe(true);
    }
  });
}

test("the YouTube player gets fullscreen after consent and keeps its frame", async ({ page }) => {
  await page.route("https://www.youtube-nocookie.com/**", route => route.fulfill({ contentType: "text/html", body: "<title>Video</title>" }));
  await page.goto("/resources/ai-predictions-2027/");
  const player = page.locator(".feature-video__embed");
  await expect(player.locator("iframe, .lab-film-fullscreen")).toHaveCount(0);
  await player.getByRole("button", { name: /YouTube/ }).click();
  await player.getByRole("button", { name: "Fullscreen" }).click();
  await player.getByRole("button", { name: "Exit fullscreen" }).click();
  await expect(player.locator("iframe")).toBeVisible();
});
