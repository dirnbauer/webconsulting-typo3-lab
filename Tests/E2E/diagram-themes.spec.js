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
  "/dev-tools/t3-code/": ["t3-code-remote"],
  "/dev-tools/openidea-t3-idea/": ["openidea-t3-idea"],
  "/dev-tools/local-models/": ["local-model-stack"],
  "/dev-tools/local-models/hardware/": ["hardware-four-machines"],
  "/dev-tools/local-models/inkling-small/": ["inkling-small-routes"],
  "/dev-tools/local-models/qwen-4-35b/": ["qwen-4-35b-memory"],
  "/resources/hosting-with-coolify/": ["coolify-release-wc", "coolify-sites-wc", "coolify-servers-wc"],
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

test("architecture diagrams and their lightboxes follow the site theme", async ({ page }) => {
  await page.goto("/shadcn-architecture/", { waitUntil: "domcontentloaded" });
  for (const mode of ["dark", "light"]) {
    await selectTheme(page, mode);
    for (const name of ["registry", "rendering", "integration"]) {
      const image = page.locator(`main img[src*="shadcn-${name}"]`).first();
      await image.scrollIntoViewIfNeeded();
      if (mode === "dark") {
        await expect(image).not.toHaveAttribute("srcset");
        await expect(image).toHaveAttribute("src", /-dark-.*\.png$/);
      } else {
        await expect(image).toHaveAttribute("srcset", /_processed_/);
      }
      await image.click();
      const enlarged = page.locator(".d-lightbox-dialog__img");
      await expect(enlarged).toBeVisible();
      await expect(enlarged).toHaveAttribute("src", mode === "dark" ? /-dark-.*\.png$/ : /_processed_/);
      await expect.poll(() => enlarged.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
      await page.keyboard.press("Escape");
    }
  }
});

for (const url of [
  "/ai/typewright-connector/", "/desiderio/extensions/scorm/", "/resources/hosting-with-coolify/",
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
      await expect(page.locator("[data-anx-diagram-open]").first()).toHaveAttribute("href", new RegExp("theme=" + mode));
      // A theme switch can replace the iframe document between reads.
      // Let the locator reacquire its root throughout the CSS assertion.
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
    await page.goto(prefix + "/resources/hosting-with-coolify/", { waitUntil: "domcontentloaded" });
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

for (const [url, count] of [["/content-types/data-dashboards/", 11], ["/software/medatlas/", 3]]) {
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
