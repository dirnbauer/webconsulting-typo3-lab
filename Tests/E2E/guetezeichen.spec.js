import { expect, test } from "@playwright/test";
import { readFileSync } from "node:fs";

const fixtures = "packages/site_package/Resources/Private/Fixtures/Films/guetezeichen/";
const film = JSON.parse(readFileSync(fixtures + "film.json", "utf8"));
const heading = {
  en: "Relaunching the Gütezeichen Österreich website",
  de: "Website-Relaunch für Gütezeichen Österreich",
  zh: "奥地利电商认证网站全面改版",
  hu: "Megújult a Gütezeichen Österreich webhelye",
};

for (const [locale, title] of Object.entries(heading)) {
  test(`Gütezeichen relaunch in ${locale} covers both journeys and plays the narrated film`, async ({ page }) => {
    const prefix = locale === "en" ? "" : "/" + locale;
    const url = prefix + film.slug + "/";
    const result = await page.goto(url);
    expect(result.status()).toBe(200);
    const main = page.getByRole("main");
    await expect(main.getByRole("heading", { level: 1 })).toHaveText(title);
    await expect(main.locator(".hero__headline")).toHaveText(title);
    await expect(main).toContainText("11–30");
    await expect(main).toContainText("Content Blocks");
    await expect(main).toContainText("jQuery");
    await expect(main.locator(".lab-comparison__pair img")).toHaveCount(20);
    for (const path of ["registrieren", "zertifizierte-websites/guetezeichen", "unternehmen/kosten"]) {
      await expect(main.locator(`a[href="https://www.guetezeichen.at/${path}/"]`).first()).toBeVisible();
    }

    const player = main.locator("video");
    await expect(player.locator('source[type="video/mp4"]')).toHaveAttribute("src", new RegExp("/" + film.mp4 + "$"));
    await expect(player.locator("track[default]")).toHaveAttribute("srclang", locale);
    await expect(player.locator("track")).toHaveCount(4);
    const track = player.locator(`track[srclang="${locale}"]`);
    const caption = await page.request.get(await track.getAttribute("src"));
    expect(await caption.text()).toBe(readFileSync(fixtures + film.captionTracks[locale], "utf8"));
    await player.scrollIntoViewIfNeeded();
    const meta = await player.evaluate(async video => {
      video.muted = true;
      await video.play();
      video.pause();
      return { duration: video.duration, width: video.videoWidth, height: video.videoHeight };
    });
    expect(meta.duration).toBeCloseTo(film.duration, 1);
    expect([meta.width, meta.height]).toEqual([1920, 1080]);
    await expect(main.locator('.lab-transcript [data-slot="badge"]')).toHaveText(film.transcript.map(line => line.at));
    await page.goto(prefix + "/resources/typo3-14-in-practice/");
    await expect(page.locator(`main a[href="${url}"]`).first()).toBeVisible();
  });
}
