import { expect, test } from "@playwright/test";

for (const language of ["en", "de", "zh", "hu"]) {
  test(`${language} predictions and review workflow precede the video sources`, async ({ page }) => {
    const prefix = language === "en" ? "" : "/" + language;
    await page.goto(prefix + "/resources/ai-predictions-2027/");
    const main = page.locator("main");
    for (const id of ["chapters", "practice"]) {
      await expect(main.locator(`a[href="#${id}"]`)).toBeVisible();
      await expect(main.locator(`#${id}`)).toHaveCount(1);
    }
    await expect(main.locator("h3 + p")).toHaveCount(7);
    await expect(main.locator("h3 + p a")).toHaveCount(0);
    const frame = main.locator("iframe[data-anx-diagram-frame]");
    await expect(frame).toHaveAttribute("src", new RegExp(`typo3-review-${language}\\.html`));
    await frame.scrollIntoViewIfNeeded();
    await expect(frame.contentFrame().locator("svg[data-layout-contract]")).toHaveAttribute("role", "group");
    const sections = main.locator('#chapters, #practice, [data-anx-diagram], a[href*="youtube.com/watch"], #film');
    expect(await sections.evaluateAll(nodes => nodes.map(node =>
      node.id || (node.href ? new URL(node.href).searchParams.get("t") : "diagram")
    ))).toEqual(["chapters", "practice", "diagram", "58s", "173s", "301s", "418s", "615s", "734s", "887s", "film"]);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
  });
}
