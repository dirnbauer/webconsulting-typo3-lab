import { expect, test } from "@playwright/test";

const TALK = "/ai/netresearch-talk/";
const SECTIONS = [
  "possibilities",
  "questions-before-you-start",
  "answers-and-limits",
  "agent-paths",
  "context-and-exchange",
  "modular-ai-stack",
  "sources-and-links",
];
const LANGUAGES = ["", "/de", "/zh", "/hu"];

const targets = [
  ...LANGUAGES.map((prefix) => ({ path: `${prefix}${TALK}`, talk: true })),
  { path: "/ai/ai-assistant/", pending: false },
  { path: "/de/ai/ai-assistant/", pending: false },
];

for (const target of targets) {
  test(`${target.path} renders`, async ({ page }) => {
    const browserErrors = [];
    const failedRequests = [];
    page.on("pageerror", (error) => browserErrors.push(error.message));
    page.on("console", (message) => {
      if (message.type() === "error") {
        browserErrors.push(message.text());
      }
    });
    page.on("response", (response) => {
      const url = new URL(response.url());
      if (url.hostname.endsWith(".ddev.site") && response.status() >= 400) {
        failedRequests.push(`${response.status()} ${response.url()}`);
      }
    });

    const response = await page.goto(target.path, { waitUntil: "domcontentloaded" });
    expect(response, "navigation returned no response").not.toBeNull();
    test.skip(
      target.talk && response.status() === 404,
      `${target.path} does not exist yet: run sitepackage:seed-netresearch-talk.`,
    );
    expect(response.status()).toBe(200);

    await expect(page.locator("h1")).toHaveCount(1);
    const html = await page.content();
    expect(html).not.toContain("{{page:");
    expect(html).not.toContain("{{site:");

    if (target.talk) {
      await expect(page.locator("main .nav-toc__link")).toHaveCount(SECTIONS.length);
      for (const section of SECTIONS) {
        await expect(page.locator(`main .nav-toc__link[href="#${section}"]`)).toBeVisible();
        await expect(page.locator(`main [id="${section}"]`)).toHaveCount(1);
      }
      await expect(page.locator('main [id="technical-details"]')).toHaveCount(1);
    }

    // Lazy images load once they are near the viewport: scroll through, then
    // every content image must have decoded.
    await page.evaluate(async () => {
      for (let y = 0; y < document.body.scrollHeight; y += window.innerHeight / 2) {
        window.scrollTo(0, y);
        await new Promise((resolve) => setTimeout(resolve, 50));
      }
    });
    const broken = await page.locator("main img").evaluateAll((images) => images
      .filter((image) => image.checkVisibility() && image.complete && image.naturalWidth === 0)
      .map((image) => image.currentSrc || image.src));
    expect(broken).toEqual([]);

    const horizontalOverflow = await page.evaluate(
      () => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
    );
    expect(horizontalOverflow).toBe(false);
    expect(failedRequests).toEqual([]);
    expect(browserErrors).toEqual([]);
  });
}

for (const prefix of LANGUAGES) {
  test(`${prefix}${TALK} redirects its former subpages to sections`, async ({ request }) => {
    const hub = `${prefix}${TALK}`;
    const response = await request.get(hub);
    test.skip(response.status() === 404, "The Netresearch talk has not been seeded.");
    expect(response.status()).toBe(200);

    const oldSlugs = [...SECTIONS, "technical-details"];
    for (const section of oldSlugs) {
      for (const suffix of ["", "/"]) {
        const old = await request.get(`${hub}${section}${suffix}`, { maxRedirects: 0 });
        expect(old.status(), old.url()).toBe(301);
        const target = new URL(old.headers().location, old.url());
        expect(target.origin).toBe(new URL(old.url()).origin);
        expect(target.pathname + target.hash).toBe(`${hub}#${section}`);
      }
    }
  });
}
