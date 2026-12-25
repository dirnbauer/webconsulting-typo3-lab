import { expect, test } from "@playwright/test";

const labels = {
  en: ["Before", "After"],
  de: ["Vorher", "Nachher"],
  zh: ["改版前", "改版后"],
  hu: ["Előtte", "Utána"],
};

const reports = [
  { slug: "saferinternet", count: 38, links: ["search", "brochures", "newsletter"] },
  { slug: "guetezeichen", count: 38, links: ["costs", "criteria", "directory"] },
  { slug: "combsol", count: 42, links: ["industry", "engineering", "locations"] },
];

for (const report of reports) {
  for (const [language, sides] of Object.entries(labels)) {
    checkComparisons(report, language, sides);
  }
}

function checkComparisons({ slug, count, links }, language, sides) {
  test(`${language} ${slug} shows ten comparisons and all ${count} changes in order`, async ({ page }) => {
    const prefix = language === "en" ? "" : "/" + language;
    await page.goto(`${prefix}/resources/typo3-14-in-practice/${slug}/`);
    if (slug !== "saferinternet") {
      await page.locator('main a[href="#changes"]').click();
      await expect(page).toHaveURL(/#changes$/);
      await expect(page.locator("#changes")).toBeInViewport();
    }
    for (const id of [...links, "more-changes"]) {
      await expect(page.locator('main a[href="#' + id + '"]')).toHaveCount(1);
      await expect(page.locator("#" + id)).toHaveCount(1);
    }
    await page.locator('main a[href="#more-changes"]').click();
    await expect(page).toHaveURL(/#more-changes$/);
    await expect(page.locator('main .textmedia__richtext strong').filter({ hasText: /^11\. / })).toBeInViewport();

    const pairs = page.locator("main .lab-comparison__pair");
    await expect(pairs).toHaveCount(10);
    await expect(page.locator("main .textmedia img")).toHaveCount(0);
    const numbers = await page.locator("main .lab-comparison__heading, main .textmedia__richtext strong")
      .evaluateAll(entries => entries.map(entry => entry.textContent.trim().match(/^(\d+)\. /)?.[1]).filter(Boolean).map(Number));
    expect(numbers).toEqual(Array.from({ length: count }, (_, index) => index + 1));
    expect(await pairs.locator("figcaption strong").allTextContents().then(texts => texts.map(text => text.trim())))
      .toEqual(Array(10).fill(sides).flat());
    const pictures = await pairs.locator("figure").evaluateAll(figures => Promise.all(figures.map(async figure => {
      const img = figure.querySelector("img");
      img.loading = "eager";
      await img.decode();
      return {
        src: figure.querySelector("a").href,
        alt: img.alt.trim(),
        caption: figure.querySelector("figcaption p").textContent.trim(),
        width: img.naturalWidth,
      };
    })));
    expect(new Set(pictures.map(picture => picture.src)).size).toBe(20);
    for (const [index, picture] of pictures.entries()) {
      expect(picture.src).toContain(index % 2 ? "-after.webp" : "-before.webp");
      expect(picture.alt.length).toBeGreaterThan(4);
      expect(picture.caption.length).toBeGreaterThan(10);
      expect(picture.width).toBeGreaterThan(250);
    }

    const first = pairs.first().getByRole("link").first();
    await expect(first).toHaveAttribute("aria-haspopup", "dialog");
    await first.focus();
    await page.keyboard.press("Enter");
    const dialog = page.locator("dialog.lab-comparison__dialog");
    await expect(dialog).toBeVisible();
    const image = dialog.getByRole("img");
    await expect(image).toHaveAttribute("src", pictures[0].src);
    await expect(dialog.getByRole("button", { name: sides[0], exact: true })).toBeFocused();
    await dialog.getByRole("button", { name: sides[1], exact: true }).click();
    await expect(image).toHaveAttribute("src", pictures[1].src);
    await expect(image).toHaveAttribute("alt", pictures[1].alt);
    await image.evaluate(img => img.decode());
    const zoom = dialog.getByText("1:1", { exact: true });
    await zoom.click();
    await expect(zoom).toHaveAttribute("aria-pressed", "true");
    expect(await image.evaluate(img => img.clientWidth === img.naturalWidth)).toBe(true);
    await page.keyboard.press("Escape");
    await expect(dialog).toHaveCount(0);
    await expect(first).toBeFocused();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
  });
}
