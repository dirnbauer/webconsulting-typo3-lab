import { expect, test } from "@playwright/test";
import { readFileSync } from "node:fs";

const fixtures = "packages/site_package/Resources/Private/Fixtures/Films/";
const reports = ["updates", "saferinternet", "combsol"].map(
  id => JSON.parse(readFileSync(fixtures + id + "/film.json", "utf8")),
);

for (const lang of ["en", "de", "zh", "hu"]) {
  const prefix = lang === "en" ? "" : "/" + lang;
  for (const film of reports) {
    test(`${film.id} in ${lang} plays the homepage narrator with the selected captions and transcript`, async ({ page }) => {
      const expected = prefix + film.slug + "/";
      const response = await page.goto(expected);
      expect(response.status()).toBe(200);
      const main = page.getByRole("main");
      await expect(main.getByRole("heading", { level: 1 })).toHaveCount(1);
      const player = main.locator("video");
      await expect(player).toHaveCount(1);
      await expect(player.locator('source[type="video/mp4"]')).toHaveAttribute("src", new RegExp("/" + film.mp4 + "$"));
      await expect(player.locator("track[default]")).toHaveAttribute("srclang", lang);
      await expect(player.locator("track")).toHaveCount(4);
      const file = await player.locator(`track[srclang="${lang}"]`).getAttribute("src");
      const captions = await page.request.get(file);
      expect(await captions.text()).toBe(readFileSync(fixtures + film.id + "/" + film.captionTracks[lang], "utf8"));

      await main.locator(".lab-film-cover").click();
      await expect(player).toHaveJSProperty("controls", true);
      await expect.poll(() => player.evaluate(video => video.currentTime)).toBeGreaterThan(0);
      const meta = await player.evaluate(video => {
        video.pause();
        if (video.muted || !video.volume) throw new Error("Narration is muted");
        return [video.videoWidth, video.videoHeight, video.duration];
      });
      expect(meta.slice(0, 2)).toEqual([1920, 1080]);
      expect(meta[2]).toBeCloseTo(film.duration, 1);
      await player.evaluate(video => { video.currentTime = 1; });
      await expect.poll(() => player.evaluate(video => {
        const track = Array.from(video.textTracks).find(t => t.mode === "showing");
        return track?.activeCues?.length ? track.language : null;
      })).toBe(lang);

      const transcript = main.locator(".lab-transcript");
      const trigger = transcript.getByRole("button");
      const times = transcript.locator('[data-slot="badge"]:visible');
      await expect(times).toHaveText([film.transcript[0].at]);
      await trigger.press("Enter");
      await expect(trigger).toHaveAttribute("aria-expanded", "true");
      await expect(times).toHaveText(film.transcript.map(line => line.at));
      await trigger.press("Space");
      await expect(trigger).toHaveAttribute("aria-expanded", "false");
      await expect(times).toHaveText([film.transcript[0].at]);
      if (film.id === "updates") {
        const logos = main.locator('[data-sw="hero"] img.hero__image');
        await expect(logos).toBeVisible();
        await expect(logos).toHaveAttribute("alt", /Saferinternet\.at.*Combustion Solutions/);
        expect(await logos.evaluate(async image => {
          await image.decode();
          return image.naturalWidth / image.naturalHeight;
        })).toBeCloseTo(1.6, 2);
        for (const slug of ["saferinternet", "guetezeichen", "combsol"]) {
          await expect(main.locator(`a[href="${expected}${slug}/"]`).first()).toBeVisible();
        }
      }
    });
  }
}
