import { expect, test } from "@playwright/test";

const headings = {
  en: "Our strategy in 11 principles",
  de: "Unsere Strategie in 11 Prinzipien",
  zh: "我们的 11 项战略原则",
  hu: "Stratégiánk 11 alapelvben",
};

const contextualChat = {
  en: "Offer chat in every view",
  de: "Chat in jeder Ansicht anbieten",
  zh: "在每个界面提供对话入口",
  hu: "Csevegés minden nézetben",
};

const editorialDecision = {
  en: "editors decide what goes live.",
  de: "die Redaktion über jede Veröffentlichung entscheidet.",
  zh: "哪些内容上线由编辑决定。",
  hu: "a közzétételről pedig a szerkesztők döntenek.",
};

for (const [language, heading] of Object.entries(headings)) {
  const prefix = language === "en" ? "" : `/${language}`;
  test(`TYPO3 v14 strategy in ${language} follows the clear structure, evidence and safeguards`, async ({ page }) => {
    const response = await page.goto(`${prefix}/ai/typo3-v14-strategy/`, { waitUntil: "domcontentloaded" });
    expect(response.status()).toBe(200);
    const main = page.getByRole("main");

    // 1. Clean split hero with concise intro (no stats card clutter)
    const hero = main.locator(".hero--split");
    await expect(hero).toHaveCount(1);
    await expect(hero.locator(".hero__subheadline")).toContainText(editorialDecision[language]);
    await expect(main.locator(".hero-stats")).toHaveCount(0);

    // 2. Core thesis with Elad Gil hook
    const thesis = main.locator(".content-highlight").filter({ hasText: "Elad Gil" });
    await expect(thesis).toHaveCount(1);
    await expect(thesis.locator('a[href="https://x.com/eladgil/status/2133665154470683001"]')).toBeVisible();
    await expect(thesis.getByRole("link", { name: "Elad Gil" })).toHaveAttribute("href", "https://blog.eladgil.com/p/ai-10x-in-2027");

    // 3. Eleven principles in logical order, with working anchor links
    const rules = main.locator(".feature-numbered");
    await hero.locator('a[href$="#principles"]').click();
    await expect(page).toHaveURL(`${prefix}/ai/typo3-v14-strategy/#principles`);
    await expect(rules.getByRole("heading", { name: heading, exact: true })).toBeInViewport();
    const points = rules.locator("ol > li");
    await expect(points).toHaveCount(11);
    await expect(points.first().locator("h3")).toHaveText(contextualChat[language]);

    const agentAccess = points.nth(1);
    await expect(agentAccess.locator("h3")).toContainText("Do it for the agents.");
    await expect(agentAccess.getByRole("link")).toHaveAttribute("href", "https://www.linkedin.com/pulse/apis-guillermo-rauch-aeupf");
    await expect(agentAccess).toContainText("API");
    await expect(agentAccess).toContainText(/token|令牌/i);

    const verification = points.nth(6);
    await expect(verification).toContainText("Lauren Tan");
    await expect(verification.getByRole("link")).toHaveAttribute("href", "#verification");

    // The last principle: a system that is down cannot report, so silence counts as failure.
    await expect(points.last().getByRole("link")).toHaveAttribute("href", /\/software\/t3-ops/);

    await expect(rules.locator("ol > li p")).toHaveCount(11);
    await expect(rules.locator("ol > li a")).toHaveCount(11);
    const anchors = rules.locator('a[href^="#"]');
    await expect(anchors).toHaveCount(6);
    for (const id of await anchors.evaluateAll(links => links.map(link => link.hash))) {
      await expect(main.locator(id)).toHaveCount(1);
    }

    // 4. Durable bots timeline (4 steps)
    await rules.locator('a[href="#durable-bots"]').click();
    await expect(main.locator(".feature-timeline h2")).toBeInViewport();
    await expect(main.locator(".feature-timeline li")).toHaveCount(4);

    // 5. Verifiable trust section with Lauren Tan (@poteto) & 4 steps
    const formExample = main.locator("section.textmedia").filter({ hasText: "@poteto" });
    await expect(formExample.locator('a[href="https://www.youtube.com/watch?v=O_zcc6Xl12g"]')).toBeVisible();
    await expect(formExample.locator("ol > li")).toHaveCount(4);

    // 6. Lab status table followed by overview video with localized captions
    await expect(main.locator("table tbody tr")).toHaveCount(10);
    await expect(main.locator("table tbody td")).toHaveCount(20);
    await expect(main.locator("video")).toHaveCount(1);
    await expect(main.locator("video track[default]")).toHaveAttribute("srclang", language);
    const sections = await main.locator(".feature-numbered ol, .comparison-table-section table, .feature-video video").evaluateAll(
      nodes => nodes.map(node => node.tagName),
    );
    expect(sections).toEqual(["OL", "TABLE", "VIDEO"]);

    // 7. Required internal and webconsulting knowledge base links
    const callbacks = main.locator('a[href*="/extensions/powermail/forms/callback"], a[href*="/desiderio-powermail/callback"]');
    await expect(callbacks).toHaveCount(1);
    expect(await callbacks.first().getAttribute("href")).toMatch(new RegExp(`^${prefix}/`));
    await expect(main.locator('a[href*="/blog/ki-workshop"]')).toHaveCount(1);
    for (const id of [6778, 5532, 4020, 4159, 6877, 6173, 6650]) {
      await expect(main.locator(`a[href$="/knowledge-base/${id}"], a[href$="/wissensbasis/${id}"]`)).toHaveCount(1);
    }
    await expect(main.locator(`a[href="${prefix}/developers/software-factories/"], a[href="${prefix}/developer-tools/software-factories/"]`)).toHaveCount(1);

    // 8. Safeguards FAQ (5 Reddit cases + go-live readiness)
    const cases = main.locator(".faq details");
    await expect(cases).toHaveCount(6);
    await expect(cases.locator('a[href^="https://www.reddit.com/r/"]')).toHaveCount(5);
    await cases.first().locator("summary").press("Enter");
    await expect(cases.first().getByRole("link")).toBeVisible();

    expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBeLessThanOrEqual(1);
  });
}
