import { expect, test } from "@playwright/test";
import { readFile } from "node:fs/promises";

const settings = {
  shadcnPreset: ["shadcn.preset", "b4hb38Fyj b0 b3IWPgRwnI b6G5977cw b27GcrRo aurora marine forest ember bloom lagoon gold midnight blossom citrus"],
  menuColor: ["shadcn.menuColor", "default inverted default-translucent inverted-translucent"],
  theme: ["theme.darkModeDefault", "light dark system"],
  menuAccent: ["shadcn.menuAccent", "subtle bold"],
  font: ["typography.fontSans", "preset inter geist nunito mono system serif"],
  heading: ["typography.fontHeading", "preset inherit inter geist nunito mono serif"],
  iconLibrary: ["shadcn.iconLibrary", "lucide tabler hugeicons phosphor remixicon"],
  radius: ["layout.radius", "preset none sm md lg full"],
  controls: ["layout.controls", "preset compact regular large"],
  focusRing: ["layout.focusRing", "preset thin medium thick"],
  elevation: ["layout.elevation", "preset none sm md lg"],
  density: ["layout.density", "compact comfortable spacious"],
  container: ["layout.container", "narrow wide full"],
  sectionSeam: ["layout.sectionSeam", "notch dots line none"],
  headerStyle: ["header.style", "solid transparent glass sticky"],
  footerStyle: ["footer.style", "columns centered minimal mega"],
};
const fields = Object.keys(settings);
const options = key => settings[key][1].split(" ");
const choose = (page, key, value) => page.locator(`.d-editor-grid select[name="${key}"]`).selectOption(value);
const open = page => page.locator("footer .d-editor-title").click();

test("every editor option is offered, saved, reloaded and exported to its TYPO3 key", async ({ page }) => {
  test.setTimeout(180_000);
  await page.goto("/desiderio/themes/");
  await open(page);
  const panel = page.locator(".d-editor-panel");
  await expect(panel.locator(".d-editor-grid select")).toHaveCount(fields.length);
  for (const key of fields) {
    const actual = await panel.locator(`[name="${key}"] option`).evaluateAll(opts => opts.map(opt => opt.value));
    expect(actual.sort(), key).toEqual(options(key).sort());
  }
  // One named theme per base. Cycle through every value of the other
  // selectors, applying the base first because it resets the overrides.
  for (const [i, preset] of options("shadcnPreset").entries()) {
    const selected = {};
    for (const key of fields) {
      const values = options(key);
      selected[key] = values[i % values.length];
      await choose(page, key, selected[key]);
    }
    await panel.getByRole("textbox").fill(preset);
    await panel.locator(".d-editor-save").click();
    await expect(panel.getByRole("status")).toHaveText("Saved in this browser");
    await page.reload();
    await open(page);
    const restored = await panel.locator(".d-editor-grid select").evaluateAll(
      items => Object.fromEntries(items.map(item => [item.name, item.value])),
    );
    expect(restored, preset).toEqual(selected);
    const download = page.waitForEvent("download");
    await panel.locator(".d-editor-download").click();
    const yaml = await readFile(await (await download).path(), "utf8");
    expect(yaml.trim().split("\n").sort(), preset).toEqual(
      fields.map(key => `desiderio.${settings[key][0]}: "${selected[key]}"`).sort(),
    );
  }
});

test("shadows, corners, controls and focus reach actual plan cards", async ({ page, isMobile }) => {
  await page.goto("/pricing/");
  const plan = page.locator(".pricing-four-tier [data-slot=card]").first();
  const original = await plan.evaluate(el => getComputedStyle(el).boxShadow);
  await open(page);
  await choose(page, "shadcnPreset", "ember");
  const button = plan.locator("[data-slot=button]");
  const menu = page.locator(isMobile ? ".desiderio-theme-switch__list" : "#desiderio-subnav-1");
  // The wide, soft layer distinguishes the manual choices from Ember's default.
  const shadows = {
    none: /0px 0px 0px 0px/,
    sm: /0px 4px 8px -2px/,
    md: /0px 9px 18px -5px/,
    lg: /0px 20px 36px -8px/,
    preset: /0px 4px 6px -1px/,
  };
  const surfaces = [plan, menu, page.locator(".d-editor-preview .d-menu-popover")];
  await choose(page, "theme", "light");
  for (const elevation of ["none", "lg", "sm", "md", "preset"]) {
    await choose(page, "elevation", elevation);
    for (const surface of surfaces) {
      await expect(surface).toHaveCSS("box-shadow", shadows[elevation]);
    }
    if (elevation === "none") {
      await expect(menu).toHaveCSS("box-shadow", /(?:rgba\(0, 0, 0, 0\)|\/ 0\))/);
      await expect(plan).not.toHaveCSS("box-shadow", / [1-9]\d*px [1-9]\d*px /);
    }
    if (!isMobile && ["none", "lg"].includes(elevation)) {
      const featured = page.locator(".pricing-four-tier__plan--featured");
      await featured.hover({ position: { x: 16, y: 120 } });
      await expect(page.locator(".pricing-four-tier__plan--featured:hover")).toHaveCount(1);
      if (elevation === "none") await expect(featured).not.toHaveCSS("box-shadow", / [1-9]\d*px [1-9]\d*px /);
      else await expect(featured).toHaveCSS("box-shadow", shadows.lg);
      await page.locator(".d-editor-preview").hover();
    }
  }
  await choose(page, "theme", "dark");
  for (const [level, opacity] of Object.entries({ sm: "0.05", md: "0.1", lg: "0.16" })) {
    await choose(page, "elevation", level);
    for (const surface of surfaces) {
      await expect(surface).toHaveCSS("box-shadow", shadows[level]);
      await expect.poll(() => surface.evaluate(el => getComputedStyle(el).boxShadow))
        .toContain(`rgba(255, 255, 255, ${opacity}) 0px 1px 0px 0px inset`);
    }
  }
  await choose(page, "theme", "light");
  for (const [radius, px] of Object.entries({ none: 0, sm: 9, md: 15, lg: 18, full: 24 })) {
    await choose(page, "radius", radius);
    await expect(plan).toHaveCSS("border-top-left-radius", px + "px");
  }
  for (const [size, height] of Object.entries({ compact: 32, regular: 36, large: 40 })) {
    await choose(page, "controls", size);
    await expect(button).toHaveCSS("height", height + "px");
  }
  for (const [i, width] of ["thin", "medium", "thick"].entries()) {
    await choose(page, "focusRing", width);
    await page.keyboard.press("Escape");
    await page.keyboard.press("Tab");
    await button.focus();
    await expect(button).toHaveCSS("outline-style", "solid");
    await expect(button).toHaveCSS("outline-width", i + 1 + "px");
    await open(page);
  }
  await choose(page, "elevation", "lg");
  await expect(plan).toHaveCSS("box-shadow", shadows.lg);
  await page.locator(".d-editor-reset").click();
  await expect(plan).toHaveCSS("box-shadow", original);
});

test("the icon selector previews the artwork used on actual plan cards", async ({ page }) => {
  await page.goto("/pricing/");
  const marker = page.locator(".pricing-four-tier .d-checked-list-item__marker").first().locator(".d-icon:visible");
  const original = await page.locator("body").getAttribute("data-icon-library");
  const sample = page.locator(".d-editor-icons");
  const shapes = new Set();
  await open(page);
  await page.locator('.d-editor-grid [name="iconLibrary"]').scrollIntoViewIfNeeded();
  await expect(sample).toBeInViewport();
  await expect(sample.locator("[id]")).toHaveCount(0);
  await expect(sample.locator(".d-icon:visible")).toHaveCount(4);
  for (const library of options("iconLibrary")) {
    await choose(page, "iconLibrary", library);
    await expect(marker).toHaveAttribute("data-icon-library", library);
    await expect(sample.locator(`[data-icon-library="${library}"]:visible`)).toHaveCount(4);
    const path = await marker.locator("path").first().getAttribute("d");
    expect(path).toBeTruthy();
    await expect(sample.locator('[data-icon-name="check"]:visible path').first()).toHaveAttribute("d", path);
    shapes.add(path);
  }
  expect(shapes.size).toBe(options("iconLibrary").length);
  await page.locator(".d-editor-reset").click();
  await expect(sample.locator(`[data-icon-library="${original}"]:visible`)).toHaveCount(4);
});

test("body text and headings use their selected faces independently, including on films", async ({ page, isMobile }) => {
  if (!isMobile) await page.setViewportSize({ width: 1360, height: 765 });
  await page.goto("/desiderio/themes/");
  await open(page);
  const families = { inter: "Inter Variable", geist: "Geist Variable", nunito: "Nunito Sans Variable",
    mono: "JetBrains Mono Variable", system: "ui-sans-serif", serif: "ui-serif" };
  const title = page.locator("main h1");
  const heading = page.locator(".feature-video h2");
  const copy = page.locator(".feature-video__intro p").last();
  await choose(page, "heading", "mono");
  for (const [name, face] of Object.entries(families)) {
    await choose(page, "font", name);
    await expect(copy).toHaveCSS("font-family", new RegExp(face));
    await expect(title).toHaveCSS("font-family", /JetBrains Mono/);
    if (!isMobile) {
      await page.evaluate(() => document.fonts.ready);
      const links = page.locator("[data-d-primary-nav] .desiderio-header__nav-list > li:visible");
      await expect.poll(() => links.evaluateAll(items => new Set(items.map(el => el.offsetTop)).size)).toBe(1);
    }
  }
  await choose(page, "font", "nunito");
  for (const name of options("heading").filter(name => name !== "preset")) {
    await choose(page, "heading", name);
    const face = new RegExp(name === "inherit" ? families.nunito : families[name]);
    await expect(title).toHaveCSS("font-family", face);
    await expect(heading).toHaveCSS("font-family", face);
    await expect(copy).toHaveCSS("font-family", /Nunito Sans/);
  }
  await choose(page, "shadcnPreset", "b3IWPgRwnI");
  await expect(title).toHaveCSS("font-family", /JetBrains Mono/);
  await expect(copy).toHaveCSS("font-family", /Geist/);
  await choose(page, "shadcnPreset", "b0");
  await expect(title).toHaveCSS("font-family", /Inter/);
  for (const [key, width] of Object.entries({ full: "none", narrow: "768px", wide: "1152px" })) {
    await choose(page, "container", key);
    await expect(page.locator(".feature-video > .desiderio-container")).toHaveCSS("max-width", width);
  }
  const gaps = [];
  for (const mode of options("density")) {
    await choose(page, "density", mode);
    gaps.push(await page.locator(".lab-transcript").evaluate(e => parseFloat(getComputedStyle(e).paddingBottom)));
  }
  expect(gaps[0]).toBeLessThan(gaps[1]);
  expect(gaps[2]).toBeGreaterThan(gaps[1]);
});

test("colour scheme, dividers, rhythm, width, header and footer change page layout", async ({ page, isMobile }) => {
  await page.emulateMedia({ colorScheme: "dark" });
  await page.goto("/pricing/");
  await open(page);
  const body = page.locator("body");
  const plans = page.locator(".pricing-four-tier");
  await choose(page, "theme", "light");
  const light = await body.evaluate(e => getComputedStyle(e).backgroundColor);
  await choose(page, "theme", "dark");
  await expect(body).not.toHaveCSS("background-color", light);
  await choose(page, "theme", "system");
  await expect(body).not.toHaveCSS("background-color", light);
  await page.emulateMedia({ colorScheme: "light" });
  await expect(body).toHaveCSS("background-color", light);
  for (const [style, parts] of Object.entries({ notch: [true, true], dots: [false, true], line: [true, false], none: [false, false] })) {
    await choose(page, "sectionSeam", style);
    expect(await plans.evaluate(el => ["::before", "::after"].map(p => getComputedStyle(el, p).content !== "none")), style).toEqual(parts);
    if (style === "dots") expect(await plans.evaluate(el => getComputedStyle(el, "::after").boxShadow)).not.toBe("none");
  }
  for (const [i, style] of options("density").entries()) {
    await choose(page, "density", style);
    await expect(plans).toHaveCSS("padding-top", (isMobile ? [32, 40, 48] : [64, 96, 128])[i] + "px");
  }
  for (const [key, width] of Object.entries({ full: "none", narrow: "768px", wide: "1280px" })) {
    await choose(page, "container", key);
    await expect(plans.locator(".desiderio-container")).toHaveCSS("max-width", width);
    if (key === "narrow" && !isMobile) {
      expect(await plans.locator(".pricing-four-tier__grid").evaluate(el => getComputedStyle(el).gridTemplateColumns.split(" "))).toHaveLength(2);
    }
  }
  const header = page.locator(".desiderio-header");
  for (const [style, position] of Object.entries({ solid: "relative", transparent: "absolute", sticky: "sticky", glass: "sticky" })) {
    await choose(page, "headerStyle", style);
    await expect(header).toHaveCSS("position", position);
    await expect(header).toHaveCSS("backdrop-filter", style === "glass" ? /blur/ : "none");
    if (style === "transparent") await expect(header).toHaveCSS("background-color", "rgba(0, 0, 0, 0)");
  }
  const footer = page.locator(".desiderio-footer");
  for (const style of options("footerStyle")) {
    await choose(page, "footerStyle", style);
    await expect(footer.locator(".desiderio-footer__inner")).toHaveCSS("display", style === "minimal" ? "flex" : "grid");
    await expect(footer.locator(".desiderio-footer__brand")).toHaveCSS("display", style === "minimal" ? "none" : "block");
    if (style === "centered") await expect(footer.locator(".desiderio-footer__brand")).toHaveCSS("justify-self", "center");
    if (style === "mega") await expect(footer).toHaveCSS("padding-top", "64px");
  }
});
