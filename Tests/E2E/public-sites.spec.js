import AxeBuilder from "@axe-core/playwright";
import { expect, test } from "@playwright/test";

const directory = "/resources/public-websites-austria/";
const updates = "/resources/typo3-14-in-practice/";
const campaign = "/resources/torlander-product-campaign/";
const pages = [updates, ...["saferinternet", "guetezeichen", "combsol"].map(slug => updates + slug + "/"), directory];

for (const language of ["en", "de", "zh", "hu"]) {
  const prefix = language === "en" ? "" : "/" + language;
  test(language + " hides the campaign and its resource link", async ({ page }) => {
    expect((await page.request.get(prefix + campaign)).status()).toBe(404);
    const response = await page.goto(prefix + "/resources/");
    expect(response.status()).toBe(200);
    await expect(page.locator('main a[href*="torlander-product-campaign"]')).toHaveCount(0);
  });

  for (const path of pages) {
    test(`${language} ${path} has one heading, a captioned film and no overflow`, async ({ page }) => {
      const errors = [];
      page.on("pageerror", error => errors.push(error.message));
      page.on("response", response => {
        if (response.status() >= 400 && new URL(response.url()).hostname.endsWith(".ddev.site")) {
          errors.push(response.url());
        }
      });
      const response = await page.goto(prefix + path);
      expect(response.status()).toBe(200);
      await expect(page.locator("h1")).toHaveCount(1);
      const film = page.locator("main video.feature-video__native");
      await expect(film).toHaveCount(1);
      await expect(film).toHaveAttribute("poster", /\.webp/);
      await expect(film.locator(`track[srclang="${language}"]`)).toHaveCount(1);
      const url = await film.locator('source[type="video/mp4"]').getAttribute("src");
      const media = await page.request.head(url);
      expect(media.ok()).toBeTruthy();
      if (path === updates) {
        const headline = page.locator('main [data-sw="hero"] .hero__headline');
        await expect(headline).toHaveCSS("text-align", "center");
        const logos = page.locator('main [data-sw="hero"] img');
        await expect(logos).toBeVisible();
        const player = await film.boundingBox();
        const width = page.viewportSize().width;
        const aboveLogos = width >= 768 && width < 1200
          ? player
          : await page.locator('main [data-sw="film"] .feature-video__intro').boundingBox();
        expect((await logos.boundingBox()).y).toBeGreaterThanOrEqual(aboveLogos.y + aboveLogos.height);
        expect(player.width).toBeGreaterThan(250);
        expect(player.y).toBeGreaterThan((await headline.boundingBox()).y);
        const diagram = page.locator("main iframe[data-anx-diagram-frame]");
        await expect(diagram).toHaveAttribute("src", new RegExp("typo3-upgrade-" + language + ".html"));
        await diagram.scrollIntoViewIfNeeded();
        await expect(diagram.contentFrame().locator("body")).toContainText("TYPO3");
      }
      if (path === directory) {
        await expect(page.locator("[data-results] li")).toHaveCount(10);
        await expect(page.locator("[data-public-sites]")).toHaveAttribute("data-language", language);
      }
      if (language === "de") {
        const issues = (await new AxeBuilder({ page })
          .withTags(["wcag2a", "wcag2aa", "wcag21aa", "wcag22aa"]).analyze()).violations;
        expect(issues.filter(v => ["critical", "serious"].includes(v.impact))
          .map(v => [v.id, v.nodes.map(n => n.target)])).toEqual([]);
      }
      await page.setViewportSize({ width: 390, height: 844 });
      await page.evaluate(() => document.fonts.ready);
      expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1)).toBe(true);
      expect(errors).toEqual([]);
    });
  }

  test(`${language} skills search keeps its own Solr facets`, async ({ page }) => {
    const response = await page.goto(prefix + "/ai/agentic-skills/find/");
    expect(response.status()).toBe(200);
    await expect(page.locator("main .sf-filters__label").first()).toBeAttached();
    await expect(page.locator('[data-facet-item-value="tx_sitepackage_publicsite"]')).toHaveCount(0);
  });

  test(`${language} Solr filters, pagination, a profile and browser back`, async ({ page }) => {
    await page.goto(prefix + directory);
    const list = page.locator("[data-public-sites]");
    const next = list.locator("[data-next]");
    await next.scrollIntoViewIfNeeded();
    await page.evaluate(() => document.fonts.ready);
    await next.click();
    await expect(list.locator("[data-previous]")).toBeEnabled({ timeout: 15000 });
    await list.locator('[name="region"]').selectOption("Wien");
    await list.locator('[name="category"]').selectOption("bildung");
    await list.locator('[name="q"]').fill("univie.ac.at");
    const result = list.locator('a[href*="/profile/univie-ac-at-"]').first();
    await expect(result).toBeVisible({ timeout: 15000 });
    await expect(page).toHaveURL(/q=univie\.ac\.at/);
    const url = page.url();
    await result.click();
    await expect(page.locator("h1")).toHaveCount(1);
    const article = page.locator("main .public-sites__profile");
    await expect(article.locator("h1")).toContainText("Universität Wien");
    await expect(article.locator("dl")).toContainText("Universität Wien");
    await expect(page.locator('meta[name="description"]')).toHaveAttribute("content", /univie\.ac\.at/);
    await expect(page.locator('meta[property="og:url"]')).toHaveAttribute("content", /profile\/univie-ac-at-/);
    await expect(article.locator('a[href*="univie.ac.at/impressum"]')).toHaveCount(1);
    await expect(article.locator("details li a").first()).toHaveAttribute("href", /^https?:/);
    await expect(page.locator("main video")).toHaveCount(0);
    await page.goBack();
    await expect(page).toHaveURL(url);
    await expect(list.locator('[name="q"]')).toHaveValue("univie.ac.at");
    await expect(result).toBeVisible({ timeout: 15000 });
    await list.locator('button[type="reset"]').click();
    await expect(list.locator("[data-results] li")).toHaveCount(10);
  });
}

test("global search shows the directory facet and links to the original profile", async ({ page }) => {
  await page.goto("/de/suche/?tx_solr%5Bq%5D=Graz");
  const facet = page.locator('[data-facet-item-value="tx_sitepackage_publicsite"]').first();
  await expect(facet).toContainText("Öffentliche Websites");
  await facet.locator("label").click();
  await expect(page).toHaveURL(/type%3Atx_sitepackage_publicsite/);
  const results = page.locator("main .d-solr-result-card");
  await expect(results.first().locator(".d-solr-result-card__type")).toHaveText("Öffentliche Websites");
  await results.first().locator("h3 a").click();
  await expect(page.locator("article.public-sites__profile")).toBeVisible();
  await expect(page.locator("h1")).toHaveCount(1);
});
