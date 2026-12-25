import { expect, test } from "@playwright/test";
import { readFile } from "node:fs/promises";

for (const [prefix, title, end] of [
  ["", "Theme editor", "You can save these settings for your site."],
  ["/de", "Theme-Editor", "Sie können diese Einstellungen für Ihre Website speichern."],
  ["/hu", "Témaszerkesztő", "Ezeket a beállításokat elmentheti a webhelyéhez."],
  ["/zh", "主题编辑器", "您可以为自己的网站保存这些设置。"],
]) {
  test(`${prefix || "en"} theme guide opens the editor and demonstrates the header menu`, async ({ page }) => {
    const path = prefix + "/desiderio/theme-editor/";
    expect((await page.goto(path)).status()).toBe(200);
    await expect(page.locator("main h1")).toHaveText(title);
    const dropdown = page.locator("#desiderio-subnav-2");
    const links = await dropdown.locator("a").evaluateAll(nodes => nodes.map(a => a.pathname));
    const themes = links.indexOf(prefix + "/desiderio/themes/");
    expect(themes).toBeGreaterThan(-1);
    expect(links.slice(themes + 1, themes + 3)).toEqual([path, prefix + "/desiderio/styleguide/"]);
    await expect(dropdown.locator(`a[href="${path}"] .desiderio-header__subnav-name`)).toHaveText(title);
    const film = JSON.parse(await readFile("packages/site_package/Resources/Private/Fixtures/Films/theme-editor/film.json", "utf8"));
    await expect(page.locator(`main source[src*="/films/theme-editor/${film.mp4}"]`)).toHaveCount(1);
    await expect(page.locator("main video track")).toHaveCount(4);
    for (const [language, file] of Object.entries(film.captionTracks)) {
      await expect(page.locator(`main video track[srclang="${language}"]`)).toHaveAttribute("src", new RegExp(file));
    }
    await expect(page.locator(".lab-transcript")).toContainText(end);
    await expect(page.locator('main img[src*="stills/theme-editor-"]')).toHaveCount(12);
    for (const example of ["none", "small", "medium", "large", "dark"]) {
      await expect(page.locator(`main img[src*="stills/theme-editor-shadow-${example}-"]`)).toHaveCount(1);
    }
    await expect(page.locator('.feature-video__intro a[href$="/pricing/"]')).toHaveCount(1);
    await expect(page.locator("main")).toContainText("desiderio.shadcn.menuColor: inverted-translucent");
    await page.locator('main a[href$="#theme-editor"]').click();
    const editor = page.getByRole("dialog", { name: title });
    await expect(editor).toBeVisible();
    await editor.locator('[name="shadcnPreset"]').selectOption("ember");
    if (await page.locator('[aria-controls="desiderio-subnav-2"]').isVisible()) {
      await page.locator('[aria-controls="desiderio-subnav-2"]').hover();
      await expect(dropdown).toBeVisible();
      await expect(editor).toBeVisible();
      await expect(dropdown.locator('[aria-current="page"] .desiderio-header__subnav-name')).toHaveText(title);
    }
  });
}

test("the preset cards preview every menu pair and keep Default neutral", async ({ page }) => {
  await page.goto("/de/desiderio/themes/");
  const editor = page.getByRole("dialog", { name: "Theme-Editor" });
  const body = page.locator("body");
  const cards = page.locator(".preset-card");
  await expect(cards.locator(".d-editor-try")).toHaveCount(15);
  const combinations = new Set();
  for (const card of await cards.all()) {
    await card.locator(".d-editor-try").click();
    await expect(editor).toBeVisible();
    const id = await card.getAttribute("data-shadcn-preset-sample");
    await expect(body).toHaveAttribute("data-shadcn-preset", id);
    const color = await body.getAttribute("data-menu-color");
    const accent = await body.getAttribute("data-menu-accent");
    if (id === "b0") expect([color, accent]).toEqual(["default", "subtle"]);
    combinations.add(color + "/" + accent);
    await expect(page.locator('[data-d-menu-lab-control="menuColor"]')).toHaveValue(color);
    await expect(page.locator('[data-d-menu-lab-control="menuAccent"]')).toHaveValue(accent);
    await page.keyboard.press("Escape");
  }
  expect(combinations.size).toBe(8);
  await page.reload();
  await expect(body).toHaveAttribute("data-shadcn-preset", "b0");
  const transcript = page.locator(".lab-transcript");
  await expect.poll(() => transcript.evaluate(el => parseFloat(getComputedStyle(el).paddingBottom))).toBeGreaterThanOrEqual(32);
});

test("save, reopen, export and remove a personal theme across pages", async ({ page }, testInfo) => {
  await page.goto("/de/desiderio/themes/");
  const body = page.locator("body");
  const open = page.locator("footer .d-editor-title");
  const editor = page.locator(".d-editor-panel");
  const field = key => editor.locator('select[name="' + key + '"]');
  await page.locator('[data-d-menu-lab-control="menuAccent"]').selectOption("bold");
  await open.click();
  await expect(field("menuAccent")).toHaveValue("bold");
  const settings = {
    shadcnPreset: "midnight", theme: "dark", menuColor: "inverted", menuAccent: "subtle",
    font: "nunito", heading: "mono", iconLibrary: "tabler", radius: "sm", controls: "compact",
    focusRing: "medium", elevation: "sm", density: "compact", container: "narrow",
    sectionSeam: "dots", headerStyle: "solid", footerStyle: "minimal",
  };
  for (const [key, value] of Object.entries(settings)) await field(key).selectOption(value);
  await editor.getByRole("textbox").fill("Sternenhimmel");
  await editor.locator(".d-editor-save").click();
  await expect(editor.getByRole("status")).toContainText("gespeichert");
  await editor.locator(".d-editor-scroll").evaluate(el => el.scrollTop = 0);
  await editor.screenshot({path: testInfo.outputPath("editor.png")});
  expect(await editor.evaluate(el => el.scrollWidth <= el.clientWidth)).toBeTruthy();
  const download = page.waitForEvent("download");
  await editor.locator(".d-editor-download").click();
  const yaml = await readFile(await (await download).path(), "utf8");
  expect(yaml.trim().split("\n")).toHaveLength(16);
  expect(yaml).toContain('desiderio.shadcn.menuColor: "inverted"');
  expect(yaml).toContain('desiderio.typography.fontHeading: "mono"');
  await page.goto("/de/");
  await expect(body).toHaveAttribute("data-shadcn-preset", "midnight");
  await expect(page.locator("html")).toHaveClass(/dark/);
  await page.goto("/de/desiderio/themes/");
  await open.click();
  for (const [key, value] of Object.entries(settings)) await expect(field(key)).toHaveValue(value);
  await expect(body).toHaveCSS("--d-control-h", "2rem");
  await expect(body).toHaveCSS("--d-ring-width", "2px");
  await editor.locator(".d-editor-reset").click();
  await expect(body).toHaveAttribute("data-shadcn-preset", "b0");
  await expect(page.locator("html")).not.toHaveClass(/dark/);
  await page.reload();
  await open.click();
  await expect(field("shadcnPreset")).toHaveValue("b0");
  await editor.getByLabel("Meine Themes").selectOption("Sternenhimmel");
  await expect(body).toHaveAttribute("data-shadcn-preset", "midnight");
  page.once("dialog", dialog => dialog.accept());
  await editor.locator(".d-editor-remove").click();
  await expect(editor.getByLabel("Meine Themes")).toBeHidden();
  await expect(body).toHaveAttribute("data-shadcn-preset", "b0");
});

test("blocked storage still allows a page preview and YAML export", async ({ page }) => {
  await page.addInitScript(() => {
    Object.defineProperty(window, "localStorage", {
      get() { throw new DOMException("Unavailable", "SecurityError"); },
    });
  });
  await page.goto("/desiderio/themes/");
  await page.locator("footer .d-editor-title").click();
  const panel = page.locator(".d-editor-panel");
  await panel.locator('[name="shadcnPreset"]').selectOption("aurora");
  await expect(page.locator("body")).toHaveAttribute("data-menu-accent", "bold");
  await panel.getByRole("textbox").fill("Aurora");
  await panel.locator(".d-editor-save").click();
  await expect(panel.getByRole("status")).toContainText("Storage unavailable");
  const download = page.waitForEvent("download");
  await panel.locator(".d-editor-download").click();
  expect((await download).suggestedFilename()).toBe("desiderio-theme.yaml");
  await panel.locator(".d-editor-reset").click();
  await expect(page.locator("body")).toHaveAttribute("data-shadcn-preset", "b0");
});

test("the header menu renders all eight combinations on the neutral canvas", async ({ page, isMobile }) => {
  await page.goto("/de/desiderio/themes/");
  const summary = page.locator("[data-d-theme-summary]");
  const menu = page.locator(".desiderio-theme-switch__list");
  const dropdown = page.locator("#desiderio-subnav-2");
  const trigger = page.locator('[aria-controls="desiderio-subnav-2"]');
  const navigation = new Set();
  const appearances = new Set();
  for (const surface of ["default", "inverted", "default-translucent", "inverted-translucent"]) {
    for (const accent of ["subtle", "bold"]) {
      await page.locator('[data-d-menu-lab-control="menuColor"]').selectOption(surface);
      await page.locator('[data-d-menu-lab-control="menuAccent"]').selectOption(accent);
      await summary.press("Enter");
      await expect(menu).toBeVisible();
      const colors = await menu.evaluate(el => [
        getComputedStyle(el).backgroundColor,
        getComputedStyle(el.querySelector('[aria-pressed="true"]')).backgroundColor,
      ]);
      appearances.add(colors.join("/"));
      await summary.press("Enter");
      if (!isMobile) {
        await trigger.press("Enter");
        await expect(dropdown).toBeVisible();
        const pair = await dropdown.evaluate(el => [
          getComputedStyle(el).backgroundColor,
          getComputedStyle(el.querySelector('[aria-current="page"]')).backgroundColor,
        ]);
        navigation.add(pair.join("/"));
        await page.keyboard.press("Escape");
      }
    }
  }
  expect(appearances.size).toBe(8);
  if (!isMobile) expect(navigation.size).toBe(8);
  await page.locator("[data-d-menu-lab-reset]").click();
  await expect(page.locator("body")).toHaveAttribute("data-menu-color", "default");
  await expect(page.locator("body")).toHaveAttribute("data-menu-accent", "subtle");
});
