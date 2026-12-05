#!/usr/bin/env node
/**
 * Pictures of the ai film (films/remake/ai.mjs) from the lab. Backend parts need the one-run admin:
 *
 *   packages/site_package/Build/Film/footage/_tools/with-film-admin.sh \
 *       node packages/site_package/Build/Film/footage/ai/capture.mjs [--only=chat,skillflow,skillspector,mcp,abilities,llms,hub]
 *
 *   chat         the AI chat (nr-mcp-agent): one real request through the lab's configured provider, the
 *                proposal waiting for approval. The chat's own requests pass (create, send, stream, messages);
 *                approving is never sent, so nothing is changed. Every run is one model call (count them).
 *   skillflow    Skillflow's report of a review on a workspace draft (run 12: typo3-seo on page 1070 in
 *                workspace 1), opened from the Skills module
 *   skillspector Skillspector's report on one skill (php-modernization, its findings opened)
 *   mcp          the MCP server module, Tools tab
 *   abilities    the Abilities registry
 *   llms         /llms.txt as a visitor's browser shows it
 *   hub          the /ai/ hub page: the eleven tools
 *
 * PNGs at 2 device px into footage/ai/shots/.
 */

import { join } from 'node:path';
import { backend, chromium, module, noBrokenImages, open, scrollTo, shoot, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';

const DIR = shotsDir('ai');
const browser = await chromium.launch();
try {
    if (wanted('chat')) {
        const { page, held } = await backend(browser, { width: 1280, height: 800, pass: /\/ai-chat\/(conversations(\/(create|send|stream|messages|input))?|status|skills|page-title)(\?|$)/ });
        const frame = await module(page, '/typo3/module/nr/mcp/agent/chat', 'text=Open the chat');
        await frame.locator('text=Open the chat').first().click();
        await sleep(2500);
        await shoot(page, join(DIR, 'chat-open.png'));
        // The panel as large as it goes, then a new conversation (create passes: one empty conversation row).
        const labels = await page.locator('button:visible').evaluateAll((buttons) => buttons.map((b) => b.getAttribute('aria-label') || b.getAttribute('title') || '').filter(Boolean));
        console.log(`buttons: ${labels.join(' | ')}`);
        const grow = page.locator('button:visible[aria-label*="aximi" i], button:visible[title*="aximi" i], button:visible[aria-label*="expand" i], button:visible[title*="expand" i]').first();
        if (await grow.count()) { await grow.click(); await sleep(1200); }
        if (!(await page.locator('textarea:visible').count())) {
            await page.locator('button:visible:has-text("New chat"), button:visible[aria-label="New chat"]').first().click();
            await sleep(2500);
        }
        // The page's uid in the ask: without it the model asked once which "Desiderio" (one per language) was meant.
        const ask = process.env.FILM_CHAT_ASK ?? 'Create a new page "Summer party 2027" under the page "Desiderio" (uid 505).';
        const box = page.locator('textarea:visible').first();
        await box.click();
        await box.pressSequentially(ask, { delay: 25 });
        await sleep(500);
        await shoot(page, join(DIR, 'chat-typed.png'));
        await page.locator('button:visible[aria-label="Send"]').first().click();
        const sent = Date.now();
        const settle = async (pattern, name) => {
            try {
                await page.locator(`text=${pattern}`).last().waitFor({ timeout: 240000 });
            } catch (error) {
                await shoot(page, join(DIR, `${name}-timeout.png`));
                console.log(held.join('\n'));
                throw error;
            }
            console.log(`${name} after ${Date.now() - sent} ms`);
            await sleep(2500);
            await shoot(page, join(DIR, `${name}.png`));
        };
        // Model call 1: the chat restates the change and asks before it prepares anything (2026-12-05: "Proceed?",
        // with the buttons "Yes — create the page" and "No — cancel").
        await settle('/Waiting for your answer|Approval required/i', 'chat-proposal');
        if (!(await page.locator('text=/Approval required/i').count())) {
            // Model call 2: the answer "Yes" (conversations/input passes); the chat prepares the change and waits
            // for approval. The approve button is never clicked, and its request would be held.
            // The first offered answer ("Yes — create the page" on 2026-12-05).
            const yes = page.locator('button:visible:has-text("Yes"), button:visible:has-text("uid 505")').first();
            console.log(`answer: ${await yes.textContent()}`);
            await yes.click();
            await settle('/Approval required/i', 'chat-approval');
        }
        console.log(held.join('\n'));
        await page.context().close();
    }
    if (wanted('skillflow')) {
        const { page } = await backend(browser, { width: 1280, height: 800 });
        const frame = await module(page, '/typo3/module/content/skillflow', 'text=Reports');
        const link = frame.locator('tr:has-text("typo3-seo") a:has-text("Show report")').first();
        await link.click();
        await frame.locator('h2:has-text("Report")').first().waitFor({ timeout: 120000 });
        await sleep(2000);
        await shoot(page, join(DIR, 'skillflow-report.png'));
        await frame.locator('h2:has-text("Report")').first().evaluate((element) => { element.ownerDocument.scrollingElement.scrollTop += element.getBoundingClientRect().top - 60; });
        await sleep(800);
        await shoot(page, join(DIR, 'skillflow-report-findings.png'));
        await page.context().close();
    }
    if (wanted('skillspector')) {
        const { page } = await backend(browser, { width: 1600, height: 900 });
        const frame = await module(page, '/typo3/module/system/skillspector', 'text=Skills Inspector');
        const row = frame.locator('tr:has-text("php-modernization")').first();
        await row.locator('text=findings').first().click();
        await sleep(1200);
        await row.evaluate((element) => { element.ownerDocument.scrollingElement.scrollTop += element.getBoundingClientRect().top - 150; });
        await sleep(800);
        await shoot(page, join(DIR, 'skillspector-skill.png'));
        await frame.locator('text=Skills Inspector').first().evaluate((element) => { element.ownerDocument.scrollingElement.scrollTop = 0; });
        await sleep(600);
        await shoot(page, join(DIR, 'skillspector-top.png'));
        await page.context().close();
    }
    if (wanted('mcp')) {
        const { page } = await backend(browser, { width: Number(process.env.FILM_MCP_WIDTH ?? 1120), height: 900 });
        const frame = await module(page, '/typo3/module/user/mcp-server', 'text=Connect a client');
        await frame.locator('[role="tab"]:has-text("Tools"), a:has-text("Tools")').first().click();
        await sleep(2000);
        // A 1120 px window: the narrowest where every effect badge still fits; the table fits one crop whose text stays above 24 px in the film.
        await shoot(page, join(DIR, 'mcp-tools.png'));
        await page.context().close();
    }
    if (wanted('abilities')) {
        const { page } = await backend(browser, { width: 1280, height: 800 });
        await module(page, '/typo3/module/system/abilities', 'text=Abilities registry');
        await shoot(page, join(DIR, 'abilities-registry.png'));
        await page.context().close();
    }
    if (wanted('llms')) {
        // Plain text in the browser's own monospace: a narrower window at 3 device px makes it readable in the film.
        const context = await visitor(browser, { width: 680, height: 560, dsf: 3 });
        const page = await context.newPage();
        await open(page, '/llms.txt', { scroll: false });
        // The browser's plain-text view starts 8 px from the edge, which the film's slow push-in cuts: a wider margin
        // around the text (the file itself is shown unchanged).
        await page.addStyleTag({ content: 'body { margin: 28px !important; }' });
        await sleep(300);
        await shoot(page, join(DIR, 'llms-txt.png'));
        await context.close();
    }
    if (wanted('hub')) {
        // 3 device px: the "11 AI tools" badge is small text.
        const context = await visitor(browser, { width: 1280, height: 720, dsf: 3 });
        const page = await context.newPage();
        await open(page, '/ai/');
        await noBrokenImages(page, 'ai-hub-top');
        await shoot(page, join(DIR, 'ai-hub-top.png'));
        for (const [name, heading] of [['ai-hub-editors', 'AI your editors can control'], ['ai-hub-skills', 'Reusable skills, checked before they run'], ['ai-hub-agents', 'Open TYPO3 to agents']]) {
            await scrollTo(page, `h2:has-text("${heading}")`, 110);
            await noBrokenImages(page, name);
            await shoot(page, join(DIR, `${name}.png`));
        }
        await context.close();
    }
} finally {
    await browser.close();
}
