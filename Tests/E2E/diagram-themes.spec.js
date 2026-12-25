import { expect, test } from "@playwright/test";

// Keep the OS preference light. A dark diagram must follow the site's switch.
test.use({ colorScheme: "light", reducedMotion: "reduce" });

async function selectTheme(page, mode) {
  const button = page.locator(`[data-d-theme-option="${mode}"]`).first();
  await button.evaluate((element) => element.click());
  await expect(page.locator("html")).toHaveCSS("color-scheme", mode);
}

// Read the painted image. Drawing an SVG directly into a canvas can lose
// the embedding element's color scheme, so sample the screenshot instead.
async function background(image) {
  const bytes = await image.screenshot({ animations: "disabled" });
  return image.page().evaluate(async (png) => {
    const bitmap = new Image();
    bitmap.src = "data:image/png;base64," + png;
    await bitmap.decode();
    const canvas = document.createElement("canvas");
    canvas.width = bitmap.width;
    canvas.height = bitmap.height;
    const ctx = canvas.getContext("2d");
    ctx.drawImage(bitmap, 0, 0);
    const pixels = ctx.getImageData(0, 0, bitmap.width, bitmap.height).data;
    const counts = new Map();
    for (let i = 0; i < pixels.length; i += 16) {
      const rgb = pixels[i] * 65536 + pixels[i + 1] * 256 + pixels[i + 2];
      counts.set(rgb, (counts.get(rgb) ?? 0) + 1);
    }
    return [...counts].sort((a, b) => b[1] - a[1])[0][0].toString(16).padStart(6, "0");
  }, bytes.toString("base64"));
}

const diagrams = {
  "/developers/t3-code/": ["t3-code-remote"],
  "/developers/openidea-t3-idea/": ["openidea-t3-idea"],
  "/developers/local-models/": ["local-model-stack"],
  "/developers/local-models/hardware/": ["hardware-four-machines"],
  "/developers/local-models/inkling-small/": ["inkling-small-routes"],
  "/developers/local-models/qwen-4-35b/": ["qwen-4-35b-memory"],
  "/developers/hosting-with-coolify/": ["coolify-release-wc", "coolify-sites-wc", "coolify-servers-wc"],
  "/agent-nexus/poppy/": ["poppy-flow-v1"],
  "/ai/agentic-skills/": ["frontend-dev-companion-skills"],
  "/software/t3-ops/": ["frontend-feature-t3ops-illustration-release-flow", "frontend-feature-t3ops-illustration-workspace"],
};

for (const [url, names] of Object.entries(diagrams)) {
  test(`diagram colours on ${url}`, async ({ page }) => {
    await page.goto(url, { waitUntil: "domcontentloaded" });
    for (const mode of ["light", "dark", "light"]) {
      await selectTheme(page, mode);
      for (const name of names) {
        const image = page.locator(`img[src*="${name}"]`).first();
        await image.scrollIntoViewIfNeeded();
        // WebKit can cancel decode() when the theme changes a lazy image.
        await expect.poll(() => image.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
        expect(await image.evaluate(img => img.clientWidth <= document.documentElement.clientWidth)).toBe(true);
        await expect(image).toHaveAttribute("src", /\.svg(?:\?|$)/);
        const palette = mode === "light" ? ["f2f8fa", "ffffff"] : ["111618", "192429"];
        await expect.poll(() => background(image), { message: name + " " + mode }).toMatch(new RegExp(palette.join("|")));
        if (await image.evaluate(img => Boolean(img.closest("[data-d-lightbox]")))) {
          await image.click();
          const enlarged = page.locator(".d-lightbox-dialog__img");
          await expect(enlarged).toBeVisible();
          await expect(enlarged).toHaveAttribute("alt", await image.getAttribute("alt"));
          await expect.poll(() => background(enlarged)).toMatch(new RegExp(palette.join("|")));
          await page.keyboard.press("Escape");
        }
      }
    }
  });
}

test("Hungarian Archify controls in the full viewer", async ({ page }) => {
  await page.goto("/hu/desiderio/shadcn-architecture/", { waitUntil: "domcontentloaded" });
  const link = page.locator("main [data-anx-diagram-open]").first();
  await expect(link).toHaveAttribute("href", /archify\/typo3-registry-hu\.html/);
  await page.goto(await link.getAttribute("href"));
  await expect(page.locator("html")).toHaveAttribute("lang", "hu");
  await expect(page.locator("#btn-theme")).toHaveAccessibleName("Színtéma váltása");
  await expect(page.locator("#btn-theme")).toBeInViewport({ ratio: 1 });
  await page.locator("#btn-preset").click();
  await expect(page.locator("#preset-menu")).toContainText("Tervrajz");
  await page.keyboard.press("Escape");
  await page.keyboard.press("e");
  await expect(page.locator("#export-menu")).toBeVisible();
  await expect(page.locator("#export-menu")).toContainText("Diagram másolása");
  await page.keyboard.press("Escape");
  await page.keyboard.press("/");
  await expect(page.locator("#node-finder-input")).toHaveAttribute("placeholder", "Keresés címke vagy azonosító alapján");
  await expect(page.locator("#node-finder-input")).toBeFocused();
});

for (const language of ["en", "de", "zh", "hu"]) {
  test(`interactive architecture diagrams in ${language}`, async ({ page, isMobile }) => {
    const prefix = language === "en" ? "" : "/" + language;
    await page.goto(prefix + "/desiderio/shadcn-architecture/", { waitUntil: "domcontentloaded" });
    await expect(page.locator("main [data-anx-diagram]")).toHaveCount(3);
    const workflows = { registry: "tokens", rendering: "component", integration: "binding" };
    for (const mode of ["light", "dark"]) {
      await selectTheme(page, mode);
      for (const [name, id] of Object.entries(workflows)) {
        await expect(page.locator(`main img[src*="shadcn-${name}"]`)).toHaveCount(0);
        const figure = page.locator(`main .typewright-diagram--${name}`);
        const frame = figure.locator("[data-anx-diagram-frame]");
        await frame.scrollIntoViewIfNeeded();
        const reader = frame.contentFrame();
        await expect(frame).toHaveAttribute("src", new RegExp(`typo3-${name}-${language}[.]html`));
        await expect(reader.locator("html")).toHaveAttribute("lang", language === "zh" ? "zh-CN" : language);
        await expect(reader.locator("html")).toHaveAttribute("data-theme", mode);
        await expect(reader.locator("body")).toHaveAttribute("data-shadcn-preset", await page.locator("body").getAttribute("data-shadcn-preset"));
        expect(await reader.locator("head title").textContent()).toContain(await figure.locator("h2").innerText());
        const link = figure.locator("[data-anx-diagram-open]");
        await expect(link).toHaveAttribute("href", new RegExp(`/archify/typo3-${name}-${language}[.]html.*theme=${mode}`));
        const diagram = reader.locator("svg[data-layout-contract]");
        const node = diagram.locator(`[data-node-id="${id}"]`);
        if (isMobile) await node.tap();
        else await node.press("Enter");
        await expect(node).toHaveAttribute("aria-pressed", "true");
        await expect(diagram.locator("[data-edge-from][data-focus-match]")).toHaveCount(2);
        await page.keyboard.press("Escape");
        await expect(node).toHaveAttribute("aria-pressed", "false");
      }
    }
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
  });
}

for (const [language, locale, step, action, card] of [
  ["de", "de", "Entwurfs-Workspace wählen", "Diagramm exportieren", "Speichern in TYPO3"],
  ["zh", "zh-CN", "选择草稿工作区", "导出图表", "在 TYPO3 中保存"],
]) {
  test(`Typewright sequence and full viewer in ${language}`, async ({ page }) => {
    await page.goto(`/${language}/ai/typewright-connector/`, { waitUntil: "domcontentloaded" });
    const frame = page.locator("main [data-anx-diagram-frame]");
    await frame.scrollIntoViewIfNeeded();
    const reader = frame.contentFrame();
    await expect(reader.locator("html")).toHaveAttribute("lang", locale);
    await expect(reader.locator('[data-edge-id="workspace-selection"]')).toContainText(step);
    await expect(reader.locator("svg[data-sequence-column-fit] [data-edge-id]")).toHaveCount(14);
    await expect(page.locator("main figcaption")).not.toContainText(/englische Diagramm|英文图解/);
    await selectTheme(page, "dark");
    const link = page.locator("main [data-anx-diagram-open]");
    await expect(link).toHaveAttribute("href", new RegExp(`/archify/typewright-create-content-${language}[.]html.*theme=dark`));
    await page.goto(await link.getAttribute("href"));
    await expect(page.locator("html")).toHaveAttribute("lang", locale);
    await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");
    await expect(page.locator(".cards")).toContainText(card);
    await expect(page.locator("#btn-export")).toHaveAccessibleName(action);
    await expect(page.locator("#btn-theme")).toBeInViewport({ ratio: 1 });
  });
}

for (const url of [
  "/ai/typewright-connector/", "/hu/ai/typewright-connector/", "/extensions/scorm/", "/developers/hosting-with-coolify/",
  "/resources/ai-predictions-2027/",
  ...["", "/de", "/zh", "/hu"].map(prefix => prefix + "/resources/typo3-14-in-practice/"),
  ...["a2a", "a2ui", "ag-ui", "ap2", "ucp"].map(id => "/agent-nexus/" + id + "/"),
]) {
  test(`interactive diagram follows the page on ${url}`, async ({ page }) => {
    await page.goto(url, { waitUntil: "domcontentloaded" });
    const frame = page.locator("[data-anx-diagram-frame]").first();
    await frame.scrollIntoViewIfNeeded();
    for (const mode of ["light", "dark"]) {
      await selectTheme(page, mode);
      await expect(frame.contentFrame().locator("html")).toHaveAttribute("data-theme", mode);
      if (url.startsWith("/hu/")) {
        await expect(frame.contentFrame().locator("html")).toHaveAttribute("lang", "hu");
        await expect(frame.contentFrame().locator("#btn-export")).toHaveAttribute("aria-label", "Diagram exportálása");
      }
      await expect(page.locator("[data-anx-diagram-open]").first()).toHaveAttribute("href", new RegExp("theme=" + mode));
      // A theme switch can replace the iframe document between reads.
      // Let the locator reacquire its root throughout the CSS assertion.
      const preset = await page.locator("body").getAttribute("data-shadcn-preset");
      await expect(frame.contentFrame().locator("body")).toHaveAttribute("data-shadcn-preset", preset);
      await expect(frame.contentFrame().locator("body")).toHaveAttribute("data-node-shadow", /^(none|sm|md|lg)$/);
      await expect(page.locator("[data-anx-diagram-open]").first()).toHaveAttribute("href", new RegExp("shadcnPreset=" + preset));
      const canvas = frame.contentFrame().locator(".diagram-container").first();
      await expect(canvas).toHaveCSS("background-image", "none");
      await expect(canvas).toHaveCSS("background-color",
        mode === "light" ? "rgb(255, 255, 255)" : "rgb(22, 29, 32)");
      await expect(frame.contentFrame().locator("html")).toHaveCSS(
        "--arrow-emphasis", mode === "light" ? "#145e74" : "#74d4ef"
      );
      if (await frame.evaluate(el => el.closest("figure").matches('[class*="typewright-diagram--"]'))) {
        const svg = frame.contentFrame().locator("svg[data-layout-contract]");
        const margins = await svg.evaluate(el => {
          const viewport = el.getBoundingClientRect();
          const contents = Array.from(el.querySelectorAll(".c-lane, [data-edge-from]"), item => item.getBoundingClientRect());
          return [
            Math.min(...contents.map(rect => rect.top)) - viewport.top,
            viewport.bottom - Math.max(...contents.map(rect => rect.bottom)),
          ];
        });
        expect(margins[0]).toBeGreaterThan(0);
        expect(margins[0]).toBeCloseTo(margins[1], 0);
      }
      if (url.includes("typo3-14-in-practice")) {
        const svg = frame.contentFrame().locator("svg[data-layout-contract]");
        await expect(svg.locator(".a-emphasis").first()).toHaveCSS(
          "stroke", mode === "light" ? "rgb(20, 94, 116)" : "rgb(116, 212, 239)"
        );
        await expect(svg.locator('[data-node-id="compare"]')).toBeVisible();
      }
    }
  });
}

for (const language of ["en", "de", "zh", "hu"]) {
  test(`Kaniko workflow on the ${language} hosting guide`, async ({ page, isMobile }) => {
    const prefix = language === "en" ? "" : "/" + language;
    await page.goto(prefix + "/developers/hosting-with-coolify/", { waitUntil: "domcontentloaded" });
    const frame = page.locator("main [data-anx-diagram-frame]");
    await expect(frame).toHaveAttribute("src", new RegExp(`typo3-kaniko-${language}\\.html`));
    await frame.scrollIntoViewIfNeeded();
    const diagram = frame.contentFrame().locator("svg[data-layout-contract]");
    await expect(diagram).toHaveAttribute("role", "group");
    const kaniko = diagram.getByRole("button", { name: /Kaniko/ });
    await expect(kaniko).toContainText("Kaniko");
    await expect(diagram.locator('[data-node-id="coolify"]')).toContainText("Coolify");
    if (isMobile) await kaniko.tap();
    else await kaniko.press("Enter");
    await expect(kaniko).toHaveAttribute("aria-pressed", "true");
    const connections = diagram.locator("[data-edge-from][data-focus-match]");
    await expect(connections).toHaveCount(2);
    await expect(diagram.locator('[data-edge-from="runner"][data-edge-to="kaniko"]')).toHaveAttribute("data-focus-match");
    await expect(diagram.locator('[data-edge-from="kaniko"][data-edge-to="registry"]')).toHaveAttribute("data-focus-match");
    await page.keyboard.press("Escape");
    await expect(kaniko).toHaveAttribute("aria-pressed", "false");
    await expect(connections).toHaveCount(0);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
  });
}

for (const [url, count] of [["/desiderio/content-elements/data-dashboards/", 11], ["/software/medatlas/", 3]]) {
  test(`lab chart palette on ${url}`, async ({ page }) => {
    await page.goto(url, { waitUntil: "domcontentloaded" });
    const charts = page.locator('#main-content figure:is(.chart, [class^="chart-"])');
    await expect(charts).toHaveCount(count);
    for (const mode of ["light", "dark"]) {
      await selectTheme(page, mode);
      await expect(charts.locator(".chart-bar__canvas rect[fill]").first()).toHaveCSS(
        "fill", mode === "light" ? "rgb(20, 94, 116)" : "rgb(116, 212, 239)"
      );
      for (const chart of await charts.all()) {
        await expect(chart).toHaveCSS("--chart-1", /light-dark/);
      }
    }
  });
}

for (const url of ["/de/resources/typo3-14-in-practice/", "/ai/typewright-connector/", "/de/desiderio/shadcn-architecture/"]) {
  test(`Archify preview and full reader use the theme editor on ${url}`, async ({ page }) => {
    await page.goto(url, { waitUntil: "domcontentloaded" });
    const frame = page.locator("[data-anx-diagram-frame]").first();
    await frame.scrollIntoViewIfNeeded();
    const reader = frame.contentFrame();
    const node = "[data-node-id] > rect:not(.c-mask)";
    const box = reader.locator(node).first();
    const surface = frame.locator("..");
    const link = page.locator("[data-anx-diagram-open]").first();
    const choose = (key, value) => page.locator(`.d-editor-grid select[name="${key}"]`).selectOption(value);
    await expect(reader.locator("body")).toHaveAttribute("data-node-shadow", "none");
    // The embed sets the shadow before its stylesheet replaces the SVG's native radius.
    await expect.poll(() => reader.locator("link[data-lab-reader]").evaluate(link => Boolean(link.sheet))).toBe(true);
    const original = await box.evaluate(el => getComputedStyle(el).rx);
    await page.locator("footer .d-editor-title").click();
    await choose("shadcnPreset", "ember");
    await expect(box).toHaveCSS("rx", "12px");
    await expect(reader.locator("body")).toHaveAttribute("data-node-shadow", "md");
    await expect(surface).toHaveCSS("box-shadow", /0px 4px 6px -1px/);
    await choose("radius", "none");
    await choose("elevation", "none");
    await expect(box).toHaveCSS("rx", "0px");
    await expect(box).toHaveCSS("filter", "none");
    await expect(surface).toHaveCSS("border-top-left-radius", "0px");
    await expect(surface).toHaveCSS("box-shadow", /0px 0px 0px 0px/);
    await page.locator(".d-editor-reset").click();
    await expect(box).toHaveCSS("rx", original);

    for (const [key, value] of Object.entries({
      shadcnPreset: "forest", radius: "full", elevation: "lg", density: "spacious",
      font: "nunito", heading: "mono", controls: "compact", focusRing: "thick",
      menuColor: "inverted", menuAccent: "bold", container: "narrow",
    })) await choose(key, value);
    await expect(box).toHaveCSS("rx", "16px");
    await expect(box).toHaveCSS("filter", /drop-shadow.*6px/);
    await expect(reader.locator("rect.c-lane").first()).toHaveCSS("rx", "22.4px");
    await expect(reader.locator(".diagram-container").first()).toHaveCSS("padding-top", "10.6667px");
    await expect(reader.locator("text[data-node-label]").first()).toHaveCSS("font-family", /JetBrains Mono/);
    await expect(reader.locator("body")).toHaveCSS("font-family", /Nunito Sans/);
    await expect(surface).toHaveCSS("box-shadow", /0px 10px 15px -3px/);
    await expect(link).toHaveAttribute("href", /radius=full/);
    await page.goto(await link.getAttribute("href"));
    await expect(page.locator(node).first()).toHaveCSS("rx", "16px");
    await expect(page.locator(".diagram-container").first()).toHaveCSS("box-shadow", /0px 10px 15px -3px/);
    await expect(page.locator(".container").first()).toHaveCSS("max-width", "768px");
    await expect(page.locator("#btn-export")).toHaveCSS("font-size", "12px");
    await page.locator("#btn-preset").click();
    await expect(page.locator("#preset-menu")).toHaveCSS("color-scheme", "dark");
    await page.keyboard.press("Escape");
    await page.locator("#btn-theme").click();
    await expect(page.locator("html")).toHaveClass(/dark/);
    await expect(page.locator(node).first()).toHaveCSS("rx", "16px");
    await expect(page.locator(node).first()).toHaveCSS("filter", /drop-shadow.*6px/);
    await expect(page.locator(".diagram-container").first()).toHaveCSS("box-shadow", /0px 10px 15px -3px/);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
  });
}
