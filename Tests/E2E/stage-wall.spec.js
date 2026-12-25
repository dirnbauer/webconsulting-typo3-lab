import { expect, test } from "@playwright/test";

/*
 * The Desiderio start page "Stage and Wall" (site_package Templates/Pages/
 * StageWall, Classes/StartPage/StageWallPlan, Resources/Public/StageWall).
 * Presentation only: the elements, their order, the reading and tab order
 * stay the ones of the plain start page; the plan places them by the
 * editor's widths.
 */

const wall = ".desiderio-stage-wall";

async function open(page, path = "/") {
  const response = await page.goto(path, { waitUntil: "load" });
  expect(response?.status()).toBe(200);
}

for (const path of ["/", "/de/", "/zh/", "/hu/"]) {
  test(`${path} is Stage and Wall in the English look`, async ({ page }) => {
    await open(page, path);
    await expect(page).toHaveTitle(/^Desiderio \| .+/);
    await expect(page.locator(wall)).toHaveAttribute("data-sw-stage", "film");
    expect(await page.evaluate(() => document.body.dataset.shadcnPreset)).toBe("b0");
    await expect(page.locator("h1")).toHaveCount(1);
    await expect(page.locator("h1")).toHaveClass(/sr-only/);
    await expect(page.locator(`${wall} > [data-sw="hero"]`)).toHaveCount(1);
    await expect(page.locator(`${wall} > [data-sw="film"]`)).toHaveCount(1);
    // Every element is placed, and every element keeps its anchor.
    const counts = await page.evaluate((selector) => {
      const root = document.querySelector(selector);
      const children = [...root.children].filter((el) => el.tagName !== "A");
      return {
        elements: children.length,
        placed: children.filter((el) => el.hasAttribute("data-sw")).length,
        anchors: root.querySelectorAll(":scope > a[id^='c'][data-sw-anchor]").length,
      };
    }, wall);
    expect(counts.elements).toBeGreaterThan(2);
    expect(counts.placed).toBe(counts.elements);
    expect(counts.anchors).toBe(counts.elements);
  });
}

for (const width of [390, 820, 1440, 1920]) {
  test(`no horizontal scroll at ${width} px`, async ({ page }) => {
    await page.setViewportSize({ width, height: 900 });
    await open(page);
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow).toBeLessThanOrEqual(0);
  });
}

test("the compact opening keeps the film above its caption or alongside it", async ({ page }) => {
  await open(page);
  await page.evaluate(() => document.fonts.ready);
  for (const width of [390, 895, 896, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    const hero = page.locator(`${wall} [data-sw="hero"] .hero__headline`);
    expect(await hero.evaluate(el => parseFloat(getComputedStyle(el).fontSize))).toBeLessThanOrEqual(48);
    const film = await page.locator(`${wall} [data-sw="film"] .feature-video__player`).boundingBox();
    const caption = await page.locator(`${wall} [data-sw="film"] .feature-video__intro`).boundingBox();
    expect(film.width).toBeLessThanOrEqual(680);
    if (width < 896) {
      expect(film.y + film.height).toBeLessThan(caption.y);
    } else {
      expect(film.x + film.width).toBeLessThan(caption.x);
    }
  }
});

test("the published sections fill consecutive grid rows below the film", async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await open(page);
  const cells = page.locator(`${wall} > :is([data-sw="tile"], [data-sw="connector"])`);
  const items = await cells.evaluateAll(nodes => nodes.map(node => {
    const { swRow, swRows, swCol, swSpan } = node.dataset;
    const { left, right, top, bottom } = node.getBoundingClientRect();
    return { row: Number(swRow), height: Number(swRows ?? 1), col: Number(swCol), span: Number(swSpan), left, right, top, bottom };
  }));
  expect(items.length).toBeGreaterThan(2);
  // Editors can split a row. A tall tile fills the rows beside its neighbour's connectors.
  const columns = Array.from({ length: 12 }, () => ({ nextRow: 4, bottom: 0 }));
  for (const item of items) {
    expect(item.col).toBeGreaterThanOrEqual(1);
    expect(item.span).toBeGreaterThan(0);
    expect(item.col + item.span).toBeLessThanOrEqual(13);
    expect(item.height).toBeGreaterThan(0);
    expect(item.bottom).toBeGreaterThan(item.top);
    for (const column of columns.slice(item.col - 1, item.col - 1 + item.span)) {
      expect(item.row).toBe(column.nextRow);
      expect(item.top).toBeGreaterThanOrEqual(column.bottom - 1);
      column.nextRow += item.height;
      column.bottom = item.bottom;
    }
    const previous = items.find(other => other.row === item.row && other.col + other.span === item.col);
    if (previous) expect(item.left).toBeGreaterThanOrEqual(previous.right - 1);
  }
  expect(new Set(columns.map(column => column.nextRow)).size).toBe(1);
});

test("desktop layout fixture: tiles share rows and connectors dock under their tile", async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await open(page);
  // Exercise a known two-column plan regardless of the current editorial layout.
  await page.locator(wall).evaluate(root => {
    const tiles = root.querySelectorAll(".feature-cards[data-sw]");
    const connectors = root.querySelectorAll(".cta-inline[data-sw]");
    for (const [index, col, span, size] of [[0, "1", "7", "medium"], [1, "8", "5", "narrow"]]) {
      const tile = tiles[index % tiles.length].cloneNode(true);
      const connector = connectors[index % connectors.length].cloneNode(true);
      for (const el of [tile, connector]) {
        Object.assign(el.dataset, { swCol: col, swSpan: span, swSize: size });
        el.querySelectorAll("[id]").forEach(node => node.removeAttribute("id"));
      }
      Object.assign(tile.dataset, { swRow: "20", swDock: "" });
      Object.assign(connector.dataset, { sw: "connector", swRow: "21" });
      root.append(tile, connector);
    }
  });
  const boxes = await page.evaluate((selector) => [...document.querySelectorAll(`${selector} > [data-sw]`)].map((el) => {
    const r = el.getBoundingClientRect();
    return { sw: el.dataset.sw, row: el.dataset.swRow, col: el.dataset.swCol, x: Math.round(r.left), y: Math.round(r.top + scrollY), w: Math.round(r.width), bottom: Math.round(r.bottom + scrollY) };
  }), wall);
  const wallItems = boxes.filter((box) => box.sw === "tile" || box.sw === "connector");
  // Tiles of one row start at the same height.
  const byRow = Object.groupBy(wallItems.filter((box) => box.sw === "tile" && box.row), (box) => box.row);
  for (const tiles of Object.values(byRow)) {
    expect(new Set(tiles.map((tile) => tile.y)).size).toBe(1);
  }
  expect(Object.values(byRow).some((tiles) => tiles.length > 1)).toBe(true);
  // A connector sits right under the tile before it, in the same columns.
  const connectors = boxes.map((box, index) => [box, boxes[index - 1]]).filter(([box]) => box.sw === "connector");
  expect(connectors.length).toBeGreaterThan(0);
  for (const [connector] of connectors) {
    const tile = wallItems.find((box) => box.sw === "tile" && box.col === connector.col && box.bottom <= connector.y + 1 && box.bottom >= connector.y - 2);
    expect(tile, JSON.stringify(connector)).toBeTruthy();
    expect(tile.w).toBe(connector.w);
  }
  // No tile overlaps another.
  for (const a of wallItems) {
    for (const b of wallItems) {
      if (a === b) continue;
      const overlap = a.x < b.x + b.w - 1 && b.x < a.x + a.w - 1 && a.y < b.bottom - 1 && b.y < a.bottom - 1;
      expect(overlap, `${JSON.stringify(a)} / ${JSON.stringify(b)}`).toBe(false);
    }
  }
});

test("the tab order follows the page order", async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await open(page);
  await page.locator("main").evaluate((main) => main.setAttribute("tabindex", "-1"));
  await page.locator("main").focus();
  const order = [];
  for (let i = 0; i < 40; i++) {
    await page.keyboard.press("Tab");
    const index = await page.evaluate((selector) => {
      const active = document.activeElement;
      const root = document.querySelector(selector);
      if (!root || !root.contains(active)) return null;
      return [...root.querySelectorAll("*")].indexOf(active);
    }, wall);
    if (index === null) break;
    order.push(index);
  }
  expect(order.length).toBeGreaterThan(20);
  expect(order).toEqual([...order].sort((a, b) => a - b));
});

test("the film starts from its cover with keyboard focus and captions", async ({ page }) => {
  await open(page);
  const film = page.locator(`${wall} [data-sw="film"] video`);
  const cover = page.locator(`${wall} [data-sw="film"] .lab-film-cover`);
  await expect(film).toHaveCount(1);
  await expect(cover).toHaveAccessibleName(/Play video.*Desiderio/);
  await expect(film).toHaveJSProperty("paused", true);
  await cover.press("Enter");
  await expect(film).toHaveJSProperty("controls", true);
  await expect(film).toBeFocused();
  await expect.poll(() => film.evaluate((video) => video.currentTime)).toBeGreaterThan(0);
  await expect.poll(() => film.evaluate((video) =>
    [...video.textTracks].some(track => track.language === "en" && track.cues?.length > 0),
  )).toBe(true);
  await film.evaluate(video => {
    video.pause();
    video.currentTime = video.duration - 0.3;
    return video.play();
  });
  await expect(cover).toBeFocused();
  await expect(cover).not.toHaveAttribute("inert");
});

test("the gallery switches and its lightbox opens and closes", async ({ page }) => {
  await open(page, "/desiderio/content-elements/content-editorial/");
  const thumbs = page.locator(".gallery__thumb");
  await thumbs.nth(2).scrollIntoViewIfNeeded();
  await thumbs.nth(2).click();
  await expect(thumbs.nth(2)).toHaveAttribute("aria-current", "true");
  await page.locator(".gallery__featured .d-lightbox").click();
  await expect(page.locator("dialog[open]")).toHaveCount(1);
  await page.keyboard.press("Escape");
  await expect(page.locator("dialog[open]")).toHaveCount(0);
});

test("feature screenshots offer smaller files and retain high density sources", async ({ page }) => {
  await open(page, "/desiderio/content-elements/features-benefits/");
  const screenshots = page.locator(".feature-alternating__image");
  await expect(screenshots.first()).toHaveAttribute("sizes", /^auto,/);
  for (const image of await screenshots.all()) {
    await expect(image).toHaveAttribute("srcset", /320w, .*640w, .*1280w/);
    await expect(image).toHaveAttribute("loading", "lazy");
  }
});

test("reduced motion: the film stands still on the stage", async ({ page }) => {
  await page.emulateMedia({ reducedMotion: "reduce" });
  await open(page);
  const animation = await page.locator(`${wall} [data-sw="film"] .feature-video__player`).evaluate((el) => getComputedStyle(el).animationName);
  expect(animation).toBe("none");
});

test("the layout does not shift while the page loads", async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.addInitScript(() => {
    window.__shift = 0;
    new PerformanceObserver((list) => {
      for (const entry of list.getEntries()) {
        if (!entry.hadRecentInput) window.__shift += entry.value;
      }
    }).observe({ type: "layout-shift", buffered: true });
  });
  await open(page);
  await page.waitForTimeout(2500);
  expect(await page.evaluate(() => window.__shift)).toBeLessThan(0.1);
});
