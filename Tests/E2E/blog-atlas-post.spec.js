import AxeBuilder from "@axe-core/playwright";
import { expect, test } from "@playwright/test";

// The post about the European Civilization Atlas on the TYPO3 v14 blog (site
// 14lts, root 69, English only). Its source is the "european-civilization-atlas"
// entry of packages/site_package/Build/Data/v14-blog/extension-posts.json,
// applied by sitepackage:content:apply (docs/content/seeding.md, step 11).
const POST = {
  path: "/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv",
  title: "European Civilization Atlas: official statistics on the map of Karpathy's usaciv",
  images: 4, // the featured image and three section screenshots
};
const ATLAS = "https://atlas.webconsulting.at/";

/** Scrolls to the end in steps, so every lazy image starts loading. */
async function scrollThrough(page) {
  await page.evaluate(async () => {
    for (let y = 0; y < document.documentElement.scrollHeight; y += 600) {
      window.scrollTo(0, y);
      await new Promise((resolve) => setTimeout(resolve, 60));
    }
    window.scrollTo(0, 0);
  });
}

function collectProblems(page) {
  const browserErrors = [];
  const failedAssets = [];
  page.on("console", (message) => {
    if (message.type() === "error") {
      browserErrors.push(message.text());
    }
  });
  page.on("pageerror", (error) => browserErrors.push(error.message));
  page.on("response", (response) => {
    const url = new URL(response.url());
    if (
      url.hostname.endsWith(".ddev.site")
      && response.status() >= 400
      && response.request().resourceType() !== "document"
    ) {
      failedAssets.push(`${response.status()} ${response.url()}`);
    }
  });
  return { browserErrors, failedAssets };
}

test("the Atlas post renders with its pictures and passes the accessibility check", async ({ page }) => {
  const { browserErrors, failedAssets } = collectProblems(page);

  const response = await page.goto(POST.path, { waitUntil: "domcontentloaded" });
  expect(response?.status()).toBe(200);

  const heading = page.locator("h1");
  await expect(heading).toHaveCount(1);
  await expect(heading).toHaveText(POST.title);

  // A plain link to the Atlas in the first section and again at the end.
  const atlasLinks = page.locator(`main a[href="${ATLAS}"]`);
  expect(await atlasLinks.count()).toBeGreaterThanOrEqual(2);

  await scrollThrough(page);
  const screenshots = page.locator('main img[src*="atlas-"]');
  expect(await screenshots.count()).toBeGreaterThanOrEqual(POST.images);
  await expect
    .poll(
      () => page.locator("img").evaluateAll((images) => images
        .filter((image) => new URL(image.currentSrc || image.src, location.href).origin === location.origin)
        .filter((image) => !image.complete || image.naturalWidth === 0)
        .map((image) => image.currentSrc || image.src)),
      { message: "same-origin images that did not load", timeout: 15_000 },
    )
    .toEqual([]);
  const missingAlt = await screenshots.evaluateAll(
    (images) => images.filter((image) => (image.getAttribute("alt") ?? "").trim().length < 20).length,
  );
  expect(missingAlt, "screenshots without a describing alternative text").toBe(0);

  const accessibility = await new AxeBuilder({ page })
    .withTags(["wcag2a", "wcag2aa", "wcag21aa", "wcag22aa"])
    .analyze();
  const seriousViolations = accessibility.violations.filter(
    (violation) => violation.impact === "serious" || violation.impact === "critical",
  );
  expect(seriousViolations).toEqual([]);
  expect(failedAssets).toEqual([]);
  expect(browserErrors).toEqual([]);
});

// Pictures and their rights: only openly licensed map data is shown, and each caption names what it shows.
// The EU map's boundaries (EuroGeographics via GISCO, non-commercial only) are named but not pictured.
test("the Atlas post's pictures carry their sources and licences", async ({ page }) => {
  const response = await page.goto(POST.path, { waitUntil: "domcontentloaded" });
  expect(response?.status()).toBe(200);
  await scrollThrough(page);

  const sources = await page.locator('main img[src*="atlas-"]').evaluateAll(
    (images) => images.map((image) => (image.currentSrc || image.src).split("/").pop()),
  );
  for (const name of ["atlas-at-dossier-", "atlas-at-unemployment-lens-", "atlas-at-graz-panel-", "atlas-at-reconciliation-"]) {
    expect(sources.some((source) => source.includes(name)), `picture ${name}`).toBe(true);
  }
  // No picture of the first versions (EU map, start page, full-map views) is left.
  expect(sources.filter((source) => /atlas-(eu-|start-page|austria-|graz-city-view|almanac-|at-unemployment-map)/.test(source))).toEqual([]);

  const captions = await page.locator("main figcaption").allTextContents();
  expect(captions).toHaveLength(3);
  for (const caption of captions) {
    // CC BY 4.0: the source's own attribution, the licence, that the picture is changed, and where the rest is.
    expect(caption).toContain("Datenquelle: Statistik Austria – data.statistik.gv.at");
    expect(caption).toContain("CC BY 4.0");
    expect(caption).toMatch(/cropped/);
    expect(caption).toContain("5 December 2026");
    expect(caption).toContain("full credits and licences under Links");
  }
  const lens = captions.find((caption) => caption.includes("unemployment lens")) ?? "";
  for (const notice of ["aggregated to hexagons by the Atlas", "BMLUK – data.gv.at, CC BY 4.0, redrawn by the Atlas", "Natural Earth", "Copernicus WorldDEM™-90"]) {
    expect(lens, `lens caption: ${notice}`).toContain(notice);
  }

  // The full credits under Links, on the same page: licence link, modification notes, Copernicus notice.
  const links = page.locator("main").getByText("Picture credits.", { exact: false });
  await expect(links).toHaveCount(1);
  const credits = await page.locator('main a[href="https://creativecommons.org/licenses/by/4.0/"]').count();
  expect(credits, "links to the CC BY 4.0 licence").toBeGreaterThanOrEqual(2);
  await expect(page.locator('main a[href="https://www.data.gv.at/katalog/dataset/c2287ccb-f44c-48cd-bf7c-ac107b771246"]')).toHaveCount(1);
  const text = await page.locator("main").innerText();
  expect(text).toContain("© EuroGeographics, free of charge for non-commercial use only");
  expect(text).toContain("licensed for non-commercial use only; the Austrian atlas lists none of them among its sources");
  for (const notice of [
    "Changed: the Atlas aggregates the municipalities to hexagons.",
    "Changed: the Atlas draws rivers with catchments of 500 km² or more on its hex map.",
    "Natural Earth: neighbouring land, lakes and rivers abroad, public domain.",
    "Relief produced using Copernicus WorldDEM™-90 © DLR e.V. 2010-2014 and © Airbus Defence and Space GmbH 2014-2018 provided under COPERNICUS by the European Union and ESA; all rights reserved.",
    "do not incur any liability for any use of the Copernicus WorldDEM™-90",
    "usaciv © 2026 Andrej Karpathy, MIT licence",
  ]) {
    expect(text, `credits: ${notice}`).toContain(notice);
  }
});

test("the Atlas post has no horizontal overflow at 390 px", async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  const response = await page.goto(POST.path, { waitUntil: "domcontentloaded" });
  expect(response?.status()).toBe(200);
  await scrollThrough(page);
  const overflow = await page.evaluate(
    () => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
  );
  expect(overflow).toBe(false);
});

test("the Atlas post is listed on the blog, its category, its tags and the feed", async ({ page, request }) => {
  await page.goto("/14/", { waitUntil: "domcontentloaded" });
  await expect(page.locator(`a[href="${POST.path}"]`).first()).toBeAttached();

  for (const listing of ["/14/category/open-data", "/14/tag/open-data", "/14/tag/maps"]) {
    const listingResponse = await request.get(listing, { ignoreHTTPSErrors: true });
    expect(listingResponse.status(), listing).toBe(200);
    expect(await listingResponse.text(), listing).toContain(POST.path);
  }

  const feed = await request.get("/14/?type=200", { ignoreHTTPSErrors: true });
  expect(feed.status()).toBe(200);
  expect(await feed.text()).toContain(POST.path);
});
