import { readFile } from "node:fs/promises";
import { expect, test } from "@playwright/test";

test("Desiderio guide previews a preset and downloads both matching Markdown files", async ({ page }) => {
  await page.goto("/resources/desiderio-styleguide/");
  const guide = page.locator(".dg");
  await expect(guide.locator("select option")).toHaveCount(15);
  await guide.locator("select").selectOption("lagoon");
  const sample = guide.locator(".dg-preview");
  const background = () => sample.evaluate(el => getComputedStyle(el).backgroundColor);
  await guide.locator('[data-mode="light"]').click();
  const light = await background();
  await guide.locator('[data-mode="dark"]').click();
  expect(await background()).not.toBe(light);
  for (const name of ["design", "tokens"]) {
    await guide.locator('[data-file="' + name + '"]').click();
    const text = await guide.locator("pre code").textContent();
    expect(text).toContain("Lagoon");
    expect(text).toContain("--primary");
    expect(text).not.toContain("undefined");
    const [download] = await Promise.all([
      page.waitForEvent("download"),
      guide.locator('[download="' + name + '.md"]').click(),
    ]);
    expect(download.suggestedFilename()).toBe(name + ".md");
    expect(await readFile(await download.path(), "utf8")).toBe(text);
  }
  await guide.locator("select").selectOption("forest");
  await expect(guide.locator("pre")).toContainText("Forest");
});
