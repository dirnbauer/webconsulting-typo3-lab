import { test, expect } from '@playwright/test';
import { mkdirSync, readFileSync } from 'node:fs';

const capture = process.env.AGENT_NEXUS_CAPTURE;
const live = process.env.AGENT_NEXUS_LIVE === '1';

test.describe('Agent Nexus playground', () => {
  test.use({ reducedMotion: 'reduce' });
  test.beforeEach(async ({ page }) => {
    const response = await page.goto('/agent-nexus/playground/');
    expect(response.status()).toBe(200);
    await expect(page.locator('[data-a2ui-presets] button').first()).toBeVisible();
  });

  test('all five widgets are available without starting a model run', async ({ page }) => {
    for (const selector of ['a2ui-inquiry', 'agui-assistant', 'a2a-concierge', 'ucp-checkout', 'ap2-surface']) {
      const widget = page.locator('[data-' + selector + ']');
      await expect(widget).toBeVisible();
      await expect(widget).toHaveAttribute('data-ce', /^[1-9]\d*$/);
    }
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1)).toBeTruthy();
  });

  test.describe('explicit live checks', () => {
    test.skip(!live, 'Opt in to model use and synthetic sandbox records with AGENT_NEXUS_LIVE=1.');
    test.describe.configure({ retries: 0, timeout: 90000 });
    async function shot(locator, name) {
      if (!capture) return;
      mkdirSync(capture, { recursive: true });
      await locator.screenshot({ path: capture + '/' + name + '.png', animations: 'disabled', caret: 'hide',
        style: '[data-d-site-header] { visibility: hidden !important } .agui-asst__thread, .a2a-cc__thread { max-height: none !important }', });
    }

    test('A2UI builds an editable workshop form', async ({ page }) => {
      const widget = page.locator('[data-a2ui-inquiry]');
      await page.locator('[data-a2ui-intent]').fill('Create a workshop registration form with just a workshop date and team size.');
      await shot(widget, 'form-prompt');
      await widget.locator('button[type=submit]').first().click();
      await expect(page.locator('[data-a2ui-provenance]')).toContainText('Live model', { timeout: 60000 });
      await expect(page.locator('[data-a2ui-live] input').first()).toBeEditable();
      await shot(widget, 'form-ready');
    });

    test('AG-UI recommends the right capacity and accepts a refusal', async ({ page }) => {
      const widget = page.locator('[data-agui-assistant]');
      await page.locator('[data-agui-intent]').fill('Which plan fits 12 people?');
      await page.locator('[data-agui-send]').click();
      await expect(widget.locator('.agui-asst__confirm')).toBeVisible({ timeout: 60000 });
      await shot(widget, 'plan');
      await expect(widget.locator('.agui-asst__provenance').first()).toContainText('Live model');
      await expect(widget.locator('.is-rec')).toContainText('Business');
      await widget.locator('.agui-asst__reject').click();
      await expect(widget.locator('.agui-asst__note')).toContainText('Nothing was sent.');
      await shot(widget, 'declined');
    });

    test('A2A returns a model-written onboarding plan', async ({ page }) => {
      const widget = page.locator('[data-a2a-concierge]');
      await widget.locator('[data-skill=plan_onboarding]').click();
      await widget.locator('[data-a2a-intent]').fill('Plan three short onboarding steps for our new TYPO3 editors. Focus on drafting, preview and approval.');
      await widget.locator('[data-a2a-send]').click();
      await expect(widget.locator('.a2a-cc__status--completed')).toBeVisible({ timeout: 60000 });
      await shot(widget, 'onboarding');
      await expect(widget.locator('.a2a-cc__artifact-source')).toContainText('Live model');
      await expect(widget.locator('.a2a-cc__artifact-body')).toContainText(/preview/i);
    });

    test('a consultation approval stays in the sandbox', async ({ page }) => {
      const widget = page.locator('[data-agui-assistant]');
      await widget.locator('[data-agui-intent]').fill('Book an introductory call');
      await widget.locator('[data-agui-send]').click();
      await expect(widget.locator('input[name=preferredTime]')).toBeVisible({ timeout: 60000 });
      await widget.locator('input[name=name]').fill('Alex Example');
      await widget.locator('input[name=email]').fill('alex@example.org');
      await widget.locator('input[name=preferredTime]').fill('Tuesday at 10 am');
      await shot(widget, 'call');
      await widget.locator('.agui-asst__approve').click();
      await expect(widget.locator('.agui-asst__success')).toContainText('No request was sent.', { timeout: 15000 });
      await shot(widget, 'approved');
    });

    test('a delegated email asks for the audience before drafting', async ({ page }) => {
      const widget = page.locator('[data-a2a-concierge]');
      await widget.locator('[data-skill=draft_outreach]').click();
      await widget.locator('[data-a2a-intent]').fill('Draft a short invitation to our free workshop on accessible TYPO3 websites.');
      await widget.locator('[data-a2a-send]').click();
      await expect(widget.locator('.a2a-cc__confirm-field')).toBeVisible({ timeout: 15000 });
      await widget.locator('.a2a-cc__confirm-field').fill('Content editors at small non-profits');
      await shot(widget, 'audience');
      await widget.locator('.a2a-cc__approve').click();
      await expect(widget.locator('.a2a-cc__status--completed')).toBeVisible({ timeout: 60000 });
      await shot(widget, 'draft');
      await expect(widget.locator('.a2a-cc__artifact-source')).toContainText('Live model');
    });

    test('UCP pauses before placing a sandbox order', async ({ page }) => {
      const widget = page.locator('[data-ucp-checkout]');
      await widget.locator('[data-intent=agency]').click();
      await widget.locator('[data-ucp-run]').click();
      await expect(widget.locator('[data-ucp-auth]')).toBeVisible({ timeout: 60000 });
      await shot(widget, 'cart');
      await expect(widget.locator('[data-ucp-provenance]')).toContainText('Live model');
      await widget.locator('[data-ucp-decline]').click();
      await expect(widget.locator('[data-ucp-receipt]')).toContainText('Nothing was ordered.', { timeout: 15000 });
      await shot(widget, 'cancelled');
    });

    test('AP2 verifies both sides of the spending cap', async ({ page }) => {
      const widget = page.locator('[data-ap2-surface]');
      for (const [mode, verdict] of [['within', 'authorised'], ['over', 'refused']]) {
        await widget.locator('[data-ap2-run=' + mode + ']').click();
        await expect(widget.locator('.ap2-ts__verdict')).toContainText('Payment ' + verdict, { timeout: 15000 });
        await shot(widget.locator('[data-ap2-result]'), verdict);
      }
    });
  });
});

for (const path of ['ucp', 'playground']) {
  test('UCP demo invoice after approval on ' + path, async ({ page }) => {
    test.skip(!live, 'Uses the UCP sandbox and a model call.');
    test.setTimeout(110000);
    await page.goto('/agent-nexus/' + path + '/');
    const widget = page.locator('[data-ucp-checkout]');
    await expect(widget.locator('.ucp-cc__sim')).toContainText('DEMO');
    await expect(widget.locator('[data-demo-invoice]')).toHaveCount(0);
    await widget.locator('[data-ucp-run]').click();
    await expect(widget.locator('[data-ucp-auth]')).toBeVisible({timeout: 60000});
    const email = widget.locator('[data-ucp-email]');
    if (await email.isVisible()) await expect(email).toHaveValue('alex@example.invalid');
    await widget.locator('[data-ucp-auth-form] button[type=submit]').click();
    const link = widget.locator('[data-demo-invoice]');
    await expect(link).toBeVisible({timeout: 25000});
    const [download] = await Promise.all([page.waitForEvent('download'), link.click()]);
    expect(download.suggestedFilename()).toMatch(/^DEMO-UCP-.*\.html$/);
    const copy = readFileSync(await download.path(), 'utf8');
    expect(copy).toContain('DEMO · No payment');
    expect(copy).toContain(await widget.locator('.ucp-cc__receipt-row b').first().innerText());
    expect(copy).not.toContain('alex@example.invalid');
  });
}
