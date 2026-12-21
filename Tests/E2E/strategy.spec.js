import { expect, test } from "@playwright/test";

const headings = {
  en: "Our strategy in 10 points",
  de: "Unsere Strategie in 10 Punkten",
  zh: "我们的 10 条策略",
  hu: "Stratégiánk 10 pontban",
};

const contextualChat = {
  en: "Offer chat in every view",
  de: "Chat in jeder Ansicht anbieten",
  zh: "在每个界面提供对话入口",
  hu: "Csevegés minden nézetben",
};

for (const [language, heading] of Object.entries(headings)) {
  const prefix = language === "en" ? "" : `/${language}`;
  test(`TYPO3 v14 strategy in ${language} shows the decisions, evidence and recovery steps`, async ({ page }) => {
    const response = await page.goto(`${prefix}/typo3-v14-strategy/`, { waitUntil: "domcontentloaded" });
    expect(response.status()).toBe(200);
    const main = page.getByRole("main");
    const intro = main.getByRole("note").filter({ hasText: "Elad Gil" });
    await expect(intro.locator('a[href="https://x.com/eladgil/status/2133665154470683001"]')).toBeVisible();
    await expect(intro.getByRole("link", { name: "Elad Gil" })).toHaveAttribute("href", "https://blog.eladgil.com/p/ai-10x-in-2027");
    const rules = main.locator(".feature-numbered");
    await main.locator('.hero-stats a[href$="#top-10"]').click();
    await expect(page).toHaveURL(`${prefix}/typo3-v14-strategy/#top-10`);
    await expect(rules.getByRole("heading", { name: heading, exact: true })).toBeInViewport();
    await expect(rules.locator("ol > li h3")).toHaveCount(10);
    const points = rules.locator("ol > li");
    await expect(points.first().locator("h3")).toHaveText(contextualChat[language]);
    const agentAccess = points.nth(1);
    await expect(agentAccess.locator("h3")).toContainText("Do it for the agents.");
    await expect(agentAccess.getByRole("link")).toHaveAttribute("href", "https://www.linkedin.com/pulse/apis-guillermo-rauch-aeupf");
    await expect(agentAccess).toContainText("API");
    await expect(agentAccess).toContainText(/token|令牌/i);
    const verification = points.nth(8);
    await expect(verification).toContainText("Lauren Tan");
    await expect(verification.getByRole("link")).toHaveAttribute("href", "#software-factory");
    const formExample = main.locator("section.textmedia").filter({ hasText: "@poteto" });
    await expect(formExample.locator('a[href="https://www.youtube.com/watch?v=O_zcc6Xl12g"]')).toBeVisible();
    await expect(formExample.locator("ol > li")).toHaveCount(4);
    await expect(rules.locator("ol > li p")).toHaveCount(10);
    await expect(rules.locator("ol > li a")).toHaveCount(10);
    const examples = rules.locator('a[href^="#"]');
    await expect(examples).toHaveCount(6);
    for (const id of await examples.evaluateAll(links => links.map(link => link.hash))) {
      await expect(main.locator(id)).toHaveCount(1);
    }
    await rules.locator('a[href="#durable-bots"]').click();
    await expect(main.locator(".feature-timeline h2")).toBeInViewport();
    await expect(main.locator(".feature-timeline li")).toHaveCount(4);
    await expect(main.locator("table tbody tr")).toHaveCount(10);
    await expect(main.locator("table tbody td")).toHaveCount(20);
    await expect(main.locator("video")).toHaveCount(1);
    await expect(main.locator("video track[default]")).toHaveAttribute("srclang", language);
    const sections = await main.locator(".feature-numbered ol, .comparison-table-section table, .feature-video video").evaluateAll(
      nodes => nodes.map(node => node.tagName),
    );
    expect(sections).toEqual(["OL", "TABLE", "VIDEO"]);

    // A standalone seed must resolve the callback before and after the navigation migration.
    const callbacks = main.locator('a[href*="/desiderio/forms/callback"], a[href*="/desiderio-powermail/callback"]');
    await expect(callbacks).toHaveCount(1);
    expect(await callbacks.first().getAttribute("href")).toMatch(new RegExp(`^${prefix}/`));
    await expect(main.locator('a[href*="/blog/ki-workshop"]')).toHaveCount(1);
    for (const id of [6778, 5532, 4020, 4159, 6877, 6173, 6650]) {
      await expect(main.locator(`a[href$="/knowledge-base/${id}"], a[href$="/wissensbasis/${id}"]`)).toHaveCount(1);
    }

    await expect(main.locator(`a[href="${prefix}/dev-tools/software-factories/"], a[href="${prefix}/developer-tools/software-factories/"]`)).toHaveCount(1);

    const cases = main.locator(".faq details");
    await expect(cases.locator('a[href^="https://www.reddit.com/r/"]')).toHaveCount(5);
    await cases.first().locator("summary").press("Enter");
    await expect(cases.first().getByRole("link")).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBeLessThanOrEqual(1);
  });
}
