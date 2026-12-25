// Rich text looks the same while it is edited as on the published page: in the Visual Editor (inline CKEditor
// in the page) and in the backend form (CKEditor with Desiderio's content stylesheets: rte-contents-desiderio.css
// for content-block fields, rte-contents-classic.css for core content, news and blog).
//
// Needs a backend login, so it runs only through the one-run admin wrapper and skips otherwise:
//
//   Tests/E2E/support/with-rte-parity-admin.sh npx playwright test Tests/E2E/rte-editing-parity.spec.js --project=chromium-desktop
//
// Desiderio's own Tests/JavaScript/RichTextEditing.test.mjs checks the generated CSS without a browser; this spec
// checks the result in the running lab: it fails when the editing DOM loses the rich-text rules again (a child
// combinator that no longer reaches .ck-content, a CKEditor or backend default that wins again).
import { expect, test } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { PROPS, SELECTORS, compare, formFrame, measure, sharedLookCss, visualEditorFrame } from './support/rte-parity-measure.mjs';
import { createScratch, removeScratch, rteCombinationsElement } from './support/rte-scratch.mjs';
import { roundTrip, roundTripTexts, unacceptedChanges } from './support/rte-roundtrip.mjs';

const user = process.env.RTE_PARITY_E2E_USER;
const passwordFile = process.env.RTE_PARITY_E2E_PASSWORD_FILE;
const wrapper = '.d-richtext, .ce-fsc__richtext, .ce-bodytext';

// What CKEditor's editing view writes differently from the saved HTML, so the same CSS cannot give the same values:
// it nests <strong><em> as <i><strong> and <cite><a> as <a><cite>, and it merges two adjacent lists of one type.
const CKEDITOR_DOM = new Set(['em fontWeight', 'em color', 'a fontStyle', 'a fontSize', 'a lineHeight', 'li marginTop']);
// CKEditor's editing affordance in the Visual Editor: the 1px frame of a table caption, which is a nested editable
// (measured on the regression page 1253, which has the seed table since the reseed).
const EDITOR_AFFORDANCE = new Set(['figcaption borderLeftWidth', 'figcaption borderLeftColor', 'figcaption borderRightWidth', 'figcaption borderRightColor', 'figcaption borderTopWidth', 'figcaption borderTopColor', 'figcaption borderBottomWidth', 'figcaption borderBottomColor']);
// Deliberate in the backend form only: a dotted underline marks text-part language spans (the page has none).
const FORM_ONLY = new Set(['span textDecorationLine']);

test.describe('rich text while it is edited', () => {
  // One login for all tests; the Visual Editor and the form are heavy pages.
  test.describe.configure({ mode: 'serial' });
  test.skip(!user || !passwordFile, 'needs Tests/E2E/support/with-rte-parity-admin.sh');
  test.skip(({ isMobile }) => isMobile, 'desktop only: the Visual Editor needs the module layout');
  test.setTimeout(120_000);

  let backend;
  test.beforeAll(async ({ browser }, testInfo) => {
    testInfo.setTimeout(90_000);
    const context = await browser.newContext({ baseURL: testInfo.project.use.baseURL, ignoreHTTPSErrors: true, viewport: { width: 1600, height: 1100 } });
    backend = await context.newPage();
    await backend.goto('/typo3/login?loginProvider=1433416747');
    await backend.fill('#t3-username', user);
    await backend.fill('#t3-password', readFileSync(passwordFile, 'utf8').trim());
    await Promise.all([backend.waitForURL(/\/typo3\/(main|module)/, { timeout: 45_000 }), backend.click('#t3-login-submit')]);
  });
  test.afterAll(async () => backend?.context().close());

  async function published(browser, path, width, testInfo) {
    const context = await browser.newContext({ baseURL: testInfo.project.use.baseURL, ignoreHTTPSErrors: true, viewport: { width, height: 1100 } });
    const page = await context.newPage();
    await page.goto(path, { waitUntil: 'networkidle' });
    await page.evaluate(() => document.fonts.ready);
    return { page, context };
  }

  function unexpected(diff, allowed) {
    expect(diff.missing, 'both sides measured').toBeUndefined();
    return Object.entries(diff.byProp).filter(([key]) => !allowed.has(key));
  }

  for (const [name, uid, path] of [
    ['Split Text & Media (desiderio preset)', 1253, '/desiderio/content-elements/rte-combinations'],
    ['classic text (default preset)', 1423, '/downloads'],
  ]) {
    test(`${name}: the Visual Editor shows the published look`, async ({ browser }, testInfo) => {
      const frame = await visualEditorFrame(backend, uid, path);
      const editor = await frame.evaluate(measure, { wrapper, selectors: SELECTORS, props: PROPS, pick: 'largest' });
      const { page, context } = await published(browser, path, editor.viewport, testInfo);
      const reference = await page.evaluate(measure, { wrapper, selectors: SELECTORS, props: PROPS, pick: 'largest' });
      await context.close();

      expect(editor.rootClass).toContain('ck-content');
      expect(editor.elements.length).toBeGreaterThan(20);
      // The text colour, the font and the alignment come from the page, not from CKEditor's defaults.
      for (const prop of ['color', 'fontFamily', 'fontSize', 'lineHeight', 'textAlign']) {
        expect(editor.root[prop], `editable root ${prop}`).toBe(reference.root[prop]);
      }
      const diff = compare(reference, editor);
      expect(diff.elementsCompared).toBeGreaterThan(20);
      expect(unexpected(diff, new Set([...CKEDITOR_DOM, ...EDITOR_AFFORDANCE])), 'values that differ between page and Visual Editor').toEqual([]);
    });
  }

  test('classic text: the backend form shows the published look', async ({ browser }, testInfo) => {
    const frame = await formFrame(backend, 73285);
    const form = await frame.evaluate(measure, { wrapper: 'typo3-rte-ckeditor-ckeditor5', selectors: SELECTORS, props: PROPS, pick: 'largest' });
    const { page, context } = await published(browser, '/downloads', 1360, testInfo);
    const reference = await page.evaluate(measure, { wrapper, selectors: SELECTORS, props: PROPS, pick: 'largest' });
    await context.close();
    const diff = compare(reference, form);
    expect(diff.elementsCompared).toBeGreaterThan(20);
    expect(unexpected(diff, new Set([...CKEDITOR_DOM, ...FORM_ONLY])), 'values that differ between page and form').toEqual([]);
    // The default preset keeps inline code (CKEditor's Code plugin): every <code> of the page is in the editor.
    const pageCode = reference.elements.filter((element) => element.label === 'code').length;
    expect(pageCode).toBeGreaterThan(10);
    expect(form.elements.filter((element) => element.label === 'code').length).toBe(pageCode);
  });

  test('Split Text & Media: the backend form shows the content blocks\' shared rich-text look, light and dark', async ({ browser }, testInfo) => {
    const frame = await formFrame(backend, rteCombinationsElement());
    // The reference: the element's saved HTML in a box on the published page, styled by the desiderio preset's
    // content stylesheet (the rich-text look most content blocks share), in this browser only. The form cannot know
    // which element a field belongs to; it shows that shared look, and nothing of the backend may leak into it.
    const { page, context } = await published(browser, '/desiderio/content-elements/rte-combinations', 1360, testInfo);
    const html = await page.evaluate(() => document.querySelector('.textmedia__richtext').innerHTML);
    await page.addStyleTag({ content: sharedLookCss() });
    await page.evaluate((markup) => {
      const box = document.createElement('div');
      box.className = 'rte-reference';
      box.innerHTML = markup;
      document.querySelector('main').prepend(box);
    }, html);
    await page.evaluate(() => document.fonts.ready);
    const reference = await page.evaluate(measure, { wrapper: '.rte-reference', selectors: SELECTORS, props: PROPS, pick: 'largest' });
    await context.close();

    const form = await frame.evaluate(measure, { wrapper: 'typo3-rte-ckeditor-ckeditor5', selectors: SELECTORS, props: PROPS, pick: 'largest' });
    const diff = compare(reference, form);
    expect(diff.elementsCompared).toBeGreaterThan(300);
    expect(unexpected(diff, new Set([...CKEDITOR_DOM, ...FORM_ONLY])), 'values that differ between reference and form').toEqual([]);

    // Dark backend scheme: the editing area turns dark and every text keeps at least 4.5:1.
    await frame.evaluate(() => document.documentElement.setAttribute('data-color-scheme', 'dark'));
    // Links fade their colour (transition: color 0.15s); measure after the switch has settled.
    await backend.waitForTimeout(600);
    const contrast = await frame.evaluate(() => {
      const toRgb = (value) => {
        const canvas = document.createElement('canvas').getContext('2d');
        canvas.fillStyle = value;
        canvas.fillRect(0, 0, 1, 1);
        return [...canvas.getImageData(0, 0, 1, 1).data].slice(0, 3);
      };
      const luminance = (rgb) => {
        const [r, g, b] = rgb.map((channel) => { const c = channel / 255; return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; });
        return 0.2126 * r + 0.7152 * g + 0.0722 * b;
      };
      const root = document.querySelector('.ck-content');
      const background = toRgb(getComputedStyle(root).backgroundColor);
      let worst = 21;
      for (const element of root.querySelectorAll('p, li, h2, h3, h4, h5, h6, blockquote, a, code, kbd')) {
        if (!element.textContent.trim() || element.closest('mark')) continue;
        const [l1, l2] = [luminance(toRgb(getComputedStyle(element).color)), luminance(background)].sort((a, b) => b - a);
        worst = Math.min(worst, (l1 + 0.05) / (l2 + 0.05));
      }
      return { worst, background };
    });
    await frame.evaluate(() => document.documentElement.removeAttribute('data-color-scheme'));
    expect(luminanceIsDark(contrast.background), 'the editing area is dark').toBe(true);
    expect(contrast.worst, 'lowest text contrast in the dark scheme').toBeGreaterThanOrEqual(4.5);
  });

  // A save changes only what the editor edited: italics stay <em>, no data-list-item-id, nothing but CKEditor's
  // accepted rewrites (merged lists, reordered nesting, dir on language spans, <li><p>), in both presets. On a
  // scratch page (support/rte-scratch.mjs), removed for good afterwards.
  test('a save without an edit changes nothing but the accepted rewrites, in both presets', async () => {
    test.setTimeout(240_000);
    const texts = roundTripTexts();
    const scratch = createScratch({ desiderioHtml: texts.desiderio, defaultHtml: texts.default });
    try {
      for (const [preset, uid, field, original] of [
        ['desiderio', scratch.desiderio, 'content', texts.desiderio],
        ['default', scratch.classic, 'bodytext', texts.default],
      ]) {
        const { savedA, savedB } = await roundTrip(backend, uid, field);
        for (const saved of [savedA, savedB]) {
          expect(unacceptedChanges(original, saved), `${preset} preset`).toEqual({});
          expect(saved).not.toContain('data-list-item-id');
          expect(saved).not.toMatch(/<i[ >]/);
        }
        expect(savedB, 'the seed table survives').toContain('<figcaption>Support desk hours</figcaption></figure>');
      }
    } finally {
      removeScratch(scratch);
    }
  });

  test('the Visual Editor\'s editor writes <em> and no list-item ids either', async () => {
    const frame = await visualEditorFrame(backend, 1253, '/desiderio/content-elements/rte-combinations');
    const data = await frame.evaluate(() => document.querySelector('.d-richtext .ck-editor__editable').ckeditorInstance.getData());
    expect(data).toContain('<em>');
    expect(data).not.toMatch(/<i[ >]/);
    expect(data).not.toContain('data-list-item-id');
  });
});

function luminanceIsDark([r, g, b]) {
  return (r + g + b) / 3 < 80;
}
