import AxeBuilder from "@axe-core/playwright";
import { expect, test } from "@playwright/test";

const pages = [
  {
    name: "records list",
    path: "/extensions/records-list/",
    modernHeading: true,
    heroHeading: true,
    featureFilm: true,
  },
  {
    name: "Powermail support",
    path: "/extensions/powermail/forms/support/",
    modernHeading: true,
  },
  {
    name: "blog",
    path: "/extensions/blog",
    modernHeading: true,
    heroHeading: true,
    featureFilm: true,
  },
  {
    name: "Astryx",
    path: "/astryx-typo3/",
  },
  // New in the 2026-11-05 round (desiderio 4.29): the model page with its film
  // (how-we-earn) and the talk page with the long cut of the usability talk.
  // `pending`: the test skips while the page answers 404 (the round's
  // styleguide seed has not run yet) and runs in full once it exists.
  {
    name: "How we earn",
    path: "/pricing/how-we-earn/",
    featureFilm: true,
    pending: true,
  },
  {
    name: "Usability slogans",
    path: "/resources/usability-slogans/",
    featureFilm: true,
    pending: true,
  },
];

/** The round's pages exist once the styleguide seed of 2026-11-05 has run. */
const ROUND_PAGE = "/pricing/how-we-earn/";
async function roundSeeded(request) {
  const response = await request.get(ROUND_PAGE, { ignoreHTTPSErrors: true, maxRedirects: 0 });
  return response.status() !== 404;
}

const videoExtensionPattern = /\.(?:m4v|mov|mp4|og[gv]|webm)(?:[?#"']|$)/i;

/** Upper bound for <link rel="preload" as="font"> per page (see the Vite block below). */
const MAX_FONT_PRELOADS = 4;

for (const language of ["en", "de", "zh", "hu"]) {
  test(`blog hero opens Blog classico (${language})`, async ({ page }) => {
    const prefix = language === "en" ? "" : "/" + language;
    await page.goto(prefix + "/extensions/blog/");
    const path = language === "de" ? "/blog/" : `/blog/${language}/`;
    await page.locator("main .hero-saas__actions a[data-variant='outline']").click();
    await expect(page).toHaveURL(path);
    await expect(page).toHaveTitle("Blog classico");
  });

  test(`blog screenshots follow the page language (${language})`, async ({ page }) => {
    const prefix = language === "en" ? "" : "/" + language;
    await page.goto(prefix + "/extensions/blog/");
    const suffix = language === "en" ? "" : "-" + language;
    const featured = page.locator("main .gallery__featured-image");
    for (const [index, shot] of ["list", "post", "comments"].entries()) {
      const image = index === 0 ? page.locator("main .hero-saas__dashboard") : featured;
      if (index > 0) await page.locator("main .gallery__thumb").nth(index - 1).click();
      await expect(image).toHaveAttribute("src", new RegExp(`frontend-feature-blog-${shot}${suffix}-[a-f0-9]{8}`));
      await expect(image).toHaveAttribute("alt", /\S/);
      await image.scrollIntoViewIfNeeded();
      await image.evaluate(element => element.decode());
    }
  });
}

for (const target of pages) {
  test(`${target.name} renders its complete styled page`, async ({ page, request }) => {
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

    const response = await page.goto(target.path, { waitUntil: "domcontentloaded" });
    expect(response, "navigation returned no response").not.toBeNull();
    test.skip(
      Boolean(target.pending) && response.status() === 404,
      `${target.path} does not exist yet: run the styleguide seed of the 2026-11-05 round (desiderio 4.29).`,
    );
    expect(response.status()).toBeLessThan(400);

    const heading = page.locator("h1");
    await expect(heading).toHaveCount(1);
    // Since Desiderio 4.26.2 a page that opens with a hero keeps its page title as
    // a screen-reader-only h1 (tx_desiderio_h1_sronly); the hero headline is the
    // visible heading and carries the h1 typography.
    const visibleHeading = target.heroHeading
      ? page.locator('main [data-slot="typography"][data-variant="h1"]').first()
      : heading;
    if (target.heroHeading) {
      await expect(heading).toHaveClass(/(?:^|\s)sr-only(?:\s|$)/);
    }
    await expect(visibleHeading).toBeVisible();
    await expect(page.locator("body")).not.toHaveCSS("font-family", "Times");

    const stylesheetUrls = await page.locator('link[rel="stylesheet"]').evaluateAll(
      (links) => links.map((link) => link.href),
    );
    expect(stylesheetUrls.some((url) => url.includes("/_assets/vite/assets/Main-"))).toBe(true);
    expect(stylesheetUrls.some((url) => url.includes("vite-webconsulting-typo3-lab"))).toBe(false);

    for (const stylesheetUrl of stylesheetUrls) {
      const stylesheetResponse = await request.get(stylesheetUrl, { ignoreHTTPSErrors: true });
      expect(stylesheetResponse.status(), stylesheetUrl).toBeLessThan(400);
      expect(stylesheetResponse.headers()["content-type"] ?? "", stylesheetUrl).toContain("text/css");
    }

    // The theme's script entry comes from the compiled manifest, never from a
    // dev server, and every preload hint vite-asset-collector 2 adds
    // (modulepreload for imports, preload for woff2 fonts) must resolve.
    const viteScriptUrls = await page.locator('script[type="module"][src]').evaluateAll(
      (scripts) => scripts.map((script) => script.src),
    );
    expect(viteScriptUrls.some((url) => url.includes("/_assets/vite/assets/Components.entry-"))).toBe(true);
    expect(viteScriptUrls.some((url) => url.includes("@vite/client"))).toBe(false);
    const preloadUrls = await page.locator('link[rel="modulepreload"], link[rel="preload"]').evaluateAll(
      (links) => links.map((link) => link.href),
    );
    for (const preloadUrl of preloadUrls) {
      const preloadResponse = await request.get(preloadUrl, { ignoreHTTPSErrors: true });
      expect(preloadResponse.status(), preloadUrl).toBeLessThan(400);
    }
    // Collector 2 preloads every woff2 a CSS entry references by default:
    // 22 for Desiderio and 48 for Astryx, the fonts of every preset, on every
    // page. The themes opt out (<vite:asset.font preload="{false}" />) or name
    // the few fonts worth it; more than MAX_FONT_PRELOADS means they did not.
    const fontPreloads = await page.locator('link[rel="preload"][as="font"]').count();
    expect(fontPreloads, "font preload hints").toBeLessThanOrEqual(MAX_FONT_PRELOADS);

    if (target.modernHeading) {
      await expect(visibleHeading).toHaveAttribute("data-slot", "typography");
      await expect(visibleHeading).toHaveAttribute("data-variant", "h1");

      const headingStyle = await visibleHeading.evaluate((element) => {
        const style = getComputedStyle(element);
        return {
          fontSize: Number.parseFloat(style.fontSize),
          fontWeight: Number.parseInt(style.fontWeight, 10),
        };
      });
      const viewportWidth = page.viewportSize()?.width ?? 1280;
      expect(headingStyle.fontSize).toBeGreaterThanOrEqual(viewportWidth < 640 ? 30 : 40);
      expect(headingStyle.fontWeight).toBeGreaterThanOrEqual(600);
    }

    if (target.heroHeading && target.featureFilm) {
      const stage = page.locator("main .lab-film-stage");
      const screenshot = stage.locator(".hero-saas__dashboard");
      await expect(screenshot).toBeVisible();
      await screenshot.evaluate(image => image.decode());
      await expect(visibleHeading).toHaveCSS("text-align", "center");
      const title = await visibleHeading.boundingBox();
      const width = page.viewportSize().width;
      expect(Math.abs(title.x + title.width / 2 - width / 2)).toBeLessThan(12);
      const player = await stage.locator(".feature-video__player").boundingBox();
      const caption = await stage.locator(".feature-video__intro").boundingBox();
      const image = await screenshot.boundingBox();
      expect(player.y).toBeGreaterThan(title.y + title.height);
      if (width < 768 || width >= 1200) {
        expect(image.y).toBeGreaterThanOrEqual(caption.y + caption.height);
      }
      if (width >= 1200) {
        expect(image.x).toBeGreaterThan(player.x + player.width);
      } else {
        expect(caption.y).toBeGreaterThan(player.y + player.height);
      }
    }

    if (target.featureFilm) {
      // The cover starts playback. The native controls appear on the first frame.
      const film = page.locator("main video");
      await expect(film).toHaveCount(1);
      await expect(film).toHaveAttribute("poster", /\S/);
      await expect(film).toHaveJSProperty("paused", true);
      await expect(page.locator("main .lab-film-cover")).toHaveAccessibleName(/Play video/);
      await expect(page.locator("video")).toHaveCount(1);
    } else {
      await expect(page.locator("video")).toHaveCount(0);
      await expect(page.locator('source[type^="video/"]')).toHaveCount(0);
      expect(videoExtensionPattern.test(await page.content())).toBe(false);
    }

    const horizontalOverflow = await page.evaluate(
      () => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
    );
    expect(horizontalOverflow).toBe(false);

    const accessibility = await new AxeBuilder({ page })
      .withTags(["wcag2a", "wcag2aa", "wcag21aa", "wcag22aa"])
      .analyze();
    const seriousViolations = accessibility.violations.filter(
      (violation) => violation.impact === "serious" || violation.impact === "critical",
    );
    expect(seriousViolations).toEqual([]);
    if (target.featureFilm) {
      const film = page.locator("main video");
      await page.locator("main .lab-film-cover").click();
      await expect(film).toHaveJSProperty("controls", true);
      await expect.poll(() => film.evaluate(video => video.currentTime)).toBeGreaterThan(0);
      await film.evaluate(video => video.pause());
    }
    expect(failedAssets).toEqual([]);
    expect(browserErrors).toEqual([]);
  });
}

// The home page sells Desiderio (plan 2026-11-05, D5–D7): of its films only the
// product film stays. The strategy film stays on /ai/typo3-v14-strategy, the lab
// film moves to /resources and the usability talk to /resources/usability-slogans.
test("the home page carries one film block, the product film", async ({ page, request }) => {
  test.skip(
    !(await roundSeeded(request)),
    `${ROUND_PAGE} does not exist yet, so the home page still has four films: run the styleguide seed of the 2026-11-05 round.`,
  );
  const response = await page.goto("/", { waitUntil: "domcontentloaded" });
  expect(response, "navigation returned no response").not.toBeNull();
  expect(response.status()).toBe(200);
  await expect(page.locator("h1")).toHaveCount(1);
  await expect(page.locator("main section.feature-video")).toHaveCount(1);
  await expect(page.locator("main video")).toHaveCount(1);
  await expect(page.locator('main video source[type="video/mp4"]')).toHaveAttribute("src", /\/fileadmin\/films\/home\//);
});

// Lab and resources (plan 2026-11-05, 5.5): the lab overview film after the hero.
test("the lab and resources page plays the lab overview film", async ({ page, request }) => {
  test.skip(
    !(await roundSeeded(request)),
    `${ROUND_PAGE} does not exist yet, so the lab film is still on the home page: run the styleguide seed and sitepackage:films:seed.`,
  );
  const response = await page.goto("/resources/", { waitUntil: "domcontentloaded" });
  expect(response, "navigation returned no response").not.toBeNull();
  expect(response.status()).toBe(200);
  await expect(page.locator("h1")).toHaveCount(1);
  await expect(page.locator("main video")).toHaveCount(1);
  await expect(page.locator('main video source[src*="/films/lab-overview/"]')).toHaveCount(1);
});

test("Fluid comments show literal delimiters and the copy button preserves the source", async ({ page }) => {
  await page.goto("/desiderio/technology/");
  const code = page.locator('code[data-astro-filename$="feature-grid-3/templates/frontend.html"]');
  const comments = code.locator(".token.comment");
  await expect(comments).toHaveText([/^<!-- config\.yaml .* -->$/, /^<!-- The template .* -->$/]);
  await expect(comments.first()).toHaveCSS("font-variant-ligatures", "none");
  await expect(comments.first()).toHaveCSS("font-style", "italic");
  const source = await code.getAttribute("data-astro-source");
  expect(source).toContain(" -> f:render.text");
  // Capture the copy request without touching the system clipboard.
  await page.evaluate(() => {
    navigator.clipboard.writeText = async text => { window.copiedSample = text; };
  });
  await page.locator(".code-block").filter({ has: code }).locator("[data-astro-copy]").click();
  await expect.poll(() => page.evaluate(() => window.copiedSample)).toBe(source);
});

test("the blog highlight keeps equal padding after the film transcript", async ({ page }) => {
  await page.goto("/de/extensions/blog/");
  const highlight = page.locator("main .lab-transcript ~ .content-highlight--muted");
  await expect(highlight).toBeVisible();
  for (const density of ["comfortable", "compact", "spacious"]) {
    await page.locator("body").evaluate((body, value) => body.dataset.density = value, density);
    const [top, bottom] = await highlight.evaluate(section => {
      const style = getComputedStyle(section);
      return [style.paddingTop, style.paddingBottom];
    });
    expect(top, density).toBe(bottom);
  }
});

test("the Innesto steps keep their panel padding after the film transcript", async ({ page }) => {
  await page.goto("/desiderio/innesto/demo/");
  const steps = page.locator("main .lab-transcript ~ .how-to-steps");
  await expect(steps.locator(".how-to-steps__headline")).toBeVisible();
  for (const density of ["comfortable", "compact", "spacious"]) {
    await page.locator("body").evaluate((body, value) => body.dataset.density = value, density);
    const { top, bottom } = await steps.evaluate(section => {
      const style = getComputedStyle(section);
      const panel = getComputedStyle(section, "::before");
      return {
        top: parseFloat(style.paddingTop) - parseFloat(panel.top),
        bottom: parseFloat(style.paddingBottom) - parseFloat(panel.bottom),
      };
    });
    expect(top, density).toBeGreaterThanOrEqual(24);
    expect(top, density).toBeCloseTo(bottom);
  }
});

test("German context editing pairs the opening film with its screenshot and an expandable transcript", async ({ page }) => {
  const response = await page.goto("/de/extensions/context-edit-records/");
  expect(response.status()).toBe(200);
  const stage = page.locator("main .lab-film-stage");
  await expect(stage.locator(".hero-saas__headline")).toHaveCSS("text-align", "center");
  await expect(stage.locator(".hero-saas__dashboard")).toBeVisible();
  await expect(stage.locator("video")).toHaveCount(1);
  const card = page.locator("main .lab-transcript-card");
  const lines = card.locator(".lab-transcript__line:visible");
  await expect(lines).toHaveCount(1);
  const lead = lines.first().locator(".lab-transcript__text");
  const continuation = lead.locator(".lab-transcript__continuation");
  await expect(lead).toHaveCSS("mask-image", /^linear-gradient/);
  await expect(continuation).toBeVisible();
  const trigger = card.getByRole("button", { name: /Transkript lesen/ });
  await trigger.press("Enter");
  await expect(trigger).toHaveAttribute("aria-expanded", "true");
  await expect(lead).toHaveCSS("mask-image", "none");
  await expect(continuation).toBeHidden();
  await expect(lines.nth(1)).toBeVisible();
  await trigger.press("Space");
  await expect(lead).toHaveCSS("mask-image", /^linear-gradient/);
  await expect(lines).toHaveCount(1);
});

test("Hungarian Blog classico keeps the article, author and comment form in Hungarian", async ({ page }) => {
  await page.goto("/blog/hu/");
  const title = "Fűszernövények vetése az erkélyen";
  await page.getByRole("link", { name: title, exact: true }).first().click();
  await expect(page).toHaveURL("/blog/hu/fuszernovenyek-vetese-az-erkelyen");
  await expect(page.locator("html")).toHaveAttribute("lang", "hu-HU");
  await expect(page.locator("h1")).toHaveText(title);
  await expect(page.getByText("Fűszernövények kezdőknek", { exact: true })).toBeVisible();
  const author = page.locator("[data-blog-author] [itemprop=description]");
  await expect(author).toHaveAttribute("lang", "hu-HU");
  await expect(author).toContainText("A Desiderio blogsablonjait");
  await expect(page.getByRole("button", { name: "Hozzászólás küldése" })).toBeVisible();
});
