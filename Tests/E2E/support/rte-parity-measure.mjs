// Measures how rich text looks on the published page, in the Visual Editor and in the backend form.
//
//   Tests/E2E/support/with-rte-parity-admin.sh node Tests/E2E/support/rte-parity-measure.mjs <out dir> [page uid] [content uid] [path]
//
// Writes <out dir>/report.json (computed styles, per selector and per element, and their differences)
// and screenshots. The backend login comes from with-rte-parity-admin.sh (RTE_PARITY_E2E_USER,
// RTE_PARITY_E2E_PASSWORD_FILE). Nothing is saved: the script never presses a save button.
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const lab = join(dirname(fileURLToPath(import.meta.url)), '../../..');
const require = createRequire(join(lab, 'package.json'));
const { chromium } = require('@playwright/test');

const base = process.env.PLAYWRIGHT_BASE_URL ?? 'https://webconsulting-typo3-lab.ddev.site';
const [out = 'var/rte-parity', pageUidArg = '1253', contentUidArg = '216114', pathArg = '/desiderio/content-elements/rte-combinations'] = process.argv.slice(2);
const pageUid = Number(pageUidArg);
const contentUid = Number(contentUidArg);
const shots = process.env.RTE_PARITY_SHOTS !== '0';

export const SELECTORS = ['p', 'p.lead', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ul > li', 'ol', 'ol > li', 'blockquote', 'blockquote p',
  'table', 'th', 'td', 'caption', 'figcaption', 'a', 'code', 'pre', 'strong', 'em', 'mark', 'kbd', 'samp', 'small', 'cite', 'del', 'ins',
  'abbr', 'hr', 'sub', 'sup', 'span[lang]', '.text-center', '.text-end', '.text-justify', '.text-muted'];
export const PROPS = ['fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'lineHeight', 'color', 'backgroundColor', 'marginTop', 'marginBottom',
  'paddingLeft', 'paddingTop', 'listStyleType', 'listStylePosition', 'display', 'borderLeftWidth', 'borderLeftColor', 'borderBottomWidth',
  'borderTopWidth', 'textDecorationLine', 'letterSpacing', 'textAlign', 'textTransform'];

// Runs in the page. The rich text root: the .ck-content inside the wrapper when an editor is mounted.
export function measure({ wrapper, selectors, props, pick }) {
  const wrappers = [...document.querySelectorAll(wrapper)];
  if (wrappers.length === 0) return { found: 0 };
  const chosen = pick === 'largest' ? wrappers.reduce((a, b) => (b.textContent.length > a.textContent.length ? b : a)) : wrappers[0];
  const root = chosen.querySelector('.ck-content') ?? chosen;
  const style = (element) => {
    const computed = getComputedStyle(element);
    return Object.fromEntries(props.map((prop) => [prop, computed[prop]]));
  };
  // CKEditor's editing DOM adds wrappers and fillers the page does not have.
  const skip = (element) => element.matches('br[data-cke-filler], .ck-widget__type-around, .ck-widget__selection-handle, .ck-table-column-resizer, .ck-fake-selection-container, [data-ck-unsafe-element]');
  const unwrap = (element) => element.classList.contains('ck-list-bogus-paragraph') || element.classList.contains('ck-table-bogus-paragraph');
  const elements = [];
  const walk = (parent) => {
    for (const child of parent.children) {
      if (skip(child)) continue;
      if (unwrap(child)) { walk(child); continue; }
      elements.push(child);
      walk(child);
    }
  };
  walk(root);
  // CKEditor's editing view writes italics as <i>; the saved HTML and the page have <em>.
  const tag = (element) => ({ i: 'em', b: 'strong' })[element.tagName.toLowerCase()] ?? element.tagName.toLowerCase();
  const label = (element) => tag(element) + [...element.classList].filter((name) => !name.startsWith('ck')).sort().map((name) => `.${name}`).join('');
  return {
    found: wrappers.length,
    rootClass: String(root.className),
    root: style(root),
    width: Math.round(root.getBoundingClientRect().width),
    viewport: window.innerWidth,
    bySelector: Object.fromEntries(selectors.map((selector) => {
      const element = root.querySelector(`:scope ${selector}`);
      return element ? [selector, style(element)] : null;
    }).filter(Boolean)),
    elements: elements.map((element) => ({ label: label(element), style: style(element) })),
  };
}

/**
 * The content stylesheet of the desiderio preset, rooted at ".rte-reference" instead of the editor, for a box on a
 * published page (in the measuring browser only): what the backend form should show, without the backend around it.
 */
export function sharedLookCss({ tokens = true } = {}) {
  let css = readFileSync(join(lab, 'packages/desiderio/Resources/Public/Css/rte-contents-desiderio.css'), 'utf8');
  // Without tokens the box takes the page's own (a page may run another theme preset than Desiderio's default,
  // which is what the form shows: the backend does not know the page).
  if (!tokens) css = css.replace(/:root\{[^}]*\}/, '');
  return css.replaceAll('body:not(#desiderio-rte)', '.rte-reference:not(#desiderio-rte)').replace(/:root\{/g, '.rte-reference{');
}

export function compare(reference, other) {
  const result = { selectors: {}, selectorDiffs: 0, elementDiffs: 0, elementsCompared: 0, byProp: {}, aligned: true };
  if (!reference?.bySelector || !other?.bySelector) return { missing: true };
  for (const [selector, style] of Object.entries(reference.bySelector)) {
    const otherStyle = other.bySelector[selector];
    if (!otherStyle) { result.selectors[selector] = 'missing'; result.selectorDiffs++; continue; }
    const diffs = Object.keys(style).filter((prop) => style[prop] !== otherStyle[prop]).map((prop) => `${prop}: ${style[prop]} → ${otherStyle[prop]}`);
    if (diffs.length) { result.selectors[selector] = diffs; result.selectorDiffs += diffs.length; }
  }
  result.elementCounts = [reference.elements.length, other.elements.length];
  // Pairs the elements by their labels (longest common subsequence): an element only one side has
  // (a filler, a widget part) is counted, not compared, and does not shift the rest.
  const a = reference.elements.map((element) => element.label);
  const b = other.elements.map((element) => element.label);
  const lengths = Array.from({ length: a.length + 1 }, () => new Uint16Array(b.length + 1));
  for (let i = a.length - 1; i >= 0; i--) {
    for (let j = b.length - 1; j >= 0; j--) {
      lengths[i][j] = a[i] === b[j] ? lengths[i + 1][j + 1] + 1 : Math.max(lengths[i + 1][j], lengths[i][j + 1]);
    }
  }
  const pairs = [];
  result.unmatched = { reference: [], other: [] };
  for (let i = 0, j = 0; i < a.length || j < b.length;) {
    if (i < a.length && j < b.length && a[i] === b[j]) { pairs.push([i++, j++]); continue; }
    if (j >= b.length || (i < a.length && lengths[i + 1][j] >= lengths[i][j + 1])) result.unmatched.reference.push(a[i++]);
    else result.unmatched.other.push(b[j++]);
  }
  result.aligned = result.unmatched.reference.length === 0 && result.unmatched.other.length === 0;
  for (const [i, j] of pairs) {
    const a = reference.elements[i];
    const b = other.elements[j];
    result.elementsCompared++;
    for (const prop of Object.keys(a.style)) {
      if (a.style[prop] !== b.style[prop]) {
        result.elementDiffs++;
        const key = `${a.label.replace(/\..*/, '')} ${prop}`;
        result.byProp[key] = (result.byProp[key] ?? 0) + 1;
      }
    }
  }
  return result;
}

export async function login(context) {
  const page = await context.newPage();
  const password = readFileSync(process.env.RTE_PARITY_E2E_PASSWORD_FILE, 'utf8').trim();
  await page.goto(`${base}/typo3/login?loginProvider=1433416747`);
  await page.fill('#t3-username', process.env.RTE_PARITY_E2E_USER);
  await page.fill('#t3-password', password);
  await Promise.all([page.waitForURL(/\/typo3\/(main|module)/, { timeout: 45000 }), page.click('#t3-login-submit')]);
  return page;
}

export async function visualEditorFrame(page, pageUid, path) {
  await page.goto(`${base}/typo3/module/web/edit?id=${pageUid}&languages%5B0%5D=0`);
  const deadline = Date.now() + 45000;
  while (Date.now() < deadline) {
    const frame = page.frames().find((candidate) => candidate.url().includes(path.replace(/\/$/, '')));
    if (frame && await frame.evaluate(() => document.querySelectorAll('ve-editable-rich-text .ck-content').length).catch(() => 0) > 0) {
      await frame.evaluate(() => document.fonts.ready);
      return frame;
    }
    await page.waitForTimeout(500);
  }
  throw new Error(`no editable rich text in the Visual Editor for page ${pageUid}`);
}

export async function formFrame(page, contentUid) {
  await page.goto(`${base}/typo3/record/edit?edit%5Btt_content%5D%5B${contentUid}%5D=edit`);
  const deadline = Date.now() + 45000;
  while (Date.now() < deadline) {
    for (const frame of page.frames()) {
      const ready = await frame.evaluate(() => [...document.querySelectorAll('.ck-content')].some((element) => element.textContent.trim().length > 0)).catch(() => false);
      if (ready) {
        await frame.evaluate(() => document.fonts.ready);
        await page.waitForTimeout(300);
        return frame;
      }
    }
    await page.waitForTimeout(500);
  }
  throw new Error(`no rich text editor in the form of tt_content ${contentUid}`);
}

async function setBackendScheme(frame, scheme) {
  await frame.evaluate((value) => {
    for (const doc of [document, window.top.document]) doc.documentElement.setAttribute('data-color-scheme', value);
  }, scheme);
  await frame.page().waitForTimeout(300);
}

if (process.argv[1] === fileURLToPath(import.meta.url) && process.env.RTE_PARITY_RECOMPARE) {
  const report = JSON.parse(readFileSync(join(out, 'report.json'), 'utf8'));
  report.diff = {
    visualEditor: compare(report.frontend, report.visualEditor),
    visualEditorFocused: compare(report.frontend, report.visualEditorFocused),
    form: compare(report.frontend, report['form-light']),
  };
  writeFileSync(join(out, 'report.json'), JSON.stringify(report, null, 1));
  for (const [key, diff] of Object.entries(report.diff)) console.log(key, diff.selectorDiffs, diff.elementDiffs, diff.elementsCompared, diff.unmatched.reference.length, diff.unmatched.other.length);
} else if (process.argv[1] === fileURLToPath(import.meta.url)) {
  mkdirSync(out, { recursive: true });
  const browser = await chromium.launch();
  const report = { pageUid, contentUid, path: pathArg, measuredAt: new Date().toISOString() };
  try {
    const context = await browser.newContext({ viewport: { width: 1600, height: 1100 }, ignoreHTTPSErrors: true, reducedMotion: 'reduce' });
    const backend = await login(context);
    const ve = await visualEditorFrame(backend, pageUid, pathArg);
    report.visualEditor = await ve.evaluate(measure, { wrapper: '.d-richtext, .ce-fsc__richtext, .ce-bodytext', selectors: SELECTORS, props: PROPS, pick: 'largest' });
    if (shots) {
      await ve.evaluate(() => { const all = [...document.querySelectorAll('ve-editable-rich-text')]; all.reduce((a, b) => (b.textContent.length > a.textContent.length ? b : a)).scrollIntoView({ block: 'start' }); });
      await backend.waitForTimeout(400);
      await backend.screenshot({ path: join(out, 'visual-editor.png') });
    }
    // Click into the text, as an editor does: the toolbar and the focus ring appear.
    const point = await ve.evaluate(() => {
      const all = [...document.querySelectorAll('ve-editable-rich-text .ck-content')];
      const target = all.reduce((a, b) => (b.textContent.length > a.textContent.length ? b : a));
      const first = target.querySelector('p, li, h2, h3') ?? target;
      first.scrollIntoView({ block: 'center' });
      const box = first.getBoundingClientRect();
      return { x: box.left + Math.min(30, box.width / 2), y: box.top + box.height / 2 };
    });
    const frameBox = await (await ve.frameElement()).boundingBox();
    await backend.mouse.click(frameBox.x + point.x, frameBox.y + point.y);
    await backend.waitForTimeout(1500);
    report.visualEditorFocused = await ve.evaluate(measure, { wrapper: '.d-richtext, .ce-fsc__richtext, .ce-bodytext', selectors: SELECTORS, props: PROPS, pick: 'largest' });
    if (shots) await backend.screenshot({ path: join(out, 'visual-editor-focused.png') });

    // The published page at the width of the Visual Editor's frame, so vw-based sizes compare.
    const frontContext = await browser.newContext({ viewport: { width: report.visualEditor.viewport, height: 1100 }, ignoreHTTPSErrors: true, reducedMotion: 'reduce' });
    const front = await frontContext.newPage();
    await front.goto(base + pathArg, { waitUntil: 'networkidle' });
    await front.evaluate(() => document.fonts.ready);
    report.frontend = await front.evaluate(measure, { wrapper: '.d-richtext, .ce-fsc__richtext, .ce-bodytext', selectors: SELECTORS, props: PROPS, pick: 'largest' });
    if (shots) {
      await front.evaluate(() => { const all = [...document.querySelectorAll('.d-richtext, .ce-fsc__richtext')]; all.reduce((a, b) => (b.textContent.length > a.textContent.length ? b : a)).scrollIntoView({ block: 'start' }); });
      await front.screenshot({ path: join(out, 'frontend.png') });
    }

    // The form shows Desiderio's shared rich-text typography (classic content, .ce-fsc__richtext), not the
    // element's own. Its reference: the same HTML in that wrapper, on a classic page, in this browser only.
    const html = await front.evaluate(() => {
      const all = [...document.querySelectorAll('.d-richtext, .ce-fsc__richtext, .ce-bodytext')];
      return all.reduce((a, b) => (b.textContent.length > a.textContent.length ? b : a)).innerHTML;
    });
    const classic = await frontContext.newPage();
    await classic.goto(`${base}${process.env.RTE_PARITY_CLASSIC_PATH ?? '/downloads'}`, { waitUntil: 'networkidle' });
    report.frontendClassic = await classic.evaluate(({ html, args }) => {
      const all = [...document.querySelectorAll('.ce-fsc__richtext')];
      all.reduce((a, b) => (b.textContent.length > a.textContent.length ? b : a)).innerHTML = html;
      return null;
    }, { html, args: null });
    await classic.evaluate(() => document.fonts.ready);
    report.frontendClassic = await classic.evaluate(measure, { wrapper: '.ce-fsc__richtext', selectors: SELECTORS, props: PROPS, pick: 'largest' });

    // And the same HTML in a box with the desiderio preset's content stylesheet, on the published page.
    await classic.goto(base + pathArg, { waitUntil: 'networkidle' });
    await classic.addStyleTag({ content: sharedLookCss() });
    await classic.evaluate((markup) => {
      const box = document.createElement('div');
      box.className = 'rte-reference';
      box.innerHTML = markup;
      document.querySelector('main')?.prepend(box) ?? document.body.prepend(box);
    }, html);
    await classic.evaluate(() => document.fonts.ready);
    report.frontendShared = await classic.evaluate(measure, { wrapper: '.rte-reference', selectors: SELECTORS, props: PROPS, pick: 'largest' });

    const form = await context.newPage();
    const editor = await formFrame(form, contentUid);
    report.formContentsCss = await editor.evaluate(() => document.adoptedStyleSheets.map((sheet) => sheet.cssRules.length));
    for (const scheme of ['light', 'dark']) {
      await setBackendScheme(editor, scheme);
      report[`form-${scheme}`] = await editor.evaluate(measure, { wrapper: 'typo3-rte-ckeditor-ckeditor5', selectors: SELECTORS, props: PROPS, pick: 'largest' });
      if (shots) {
        await editor.evaluate(() => document.querySelector('.ck-content')?.scrollIntoView({ block: 'start' }));
        await form.waitForTimeout(300);
        await form.screenshot({ path: join(out, `backend-form-${scheme}.png`) });
      }
    }
    await setBackendScheme(editor, 'light');

    report.diff = {
      visualEditor: compare(report.frontend, report.visualEditor),
      visualEditorFocused: compare(report.frontend, report.visualEditorFocused),
      form: compare(report.frontend, report['form-light']),
      formAgainstClassic: compare(report.frontendClassic, report['form-light']),
      formAgainstShared: compare(report.frontendShared, report['form-light']),
    };
    await frontContext.close();
    await context.close();
  } catch (error) {
    report.error = String(error?.stack ?? error);
    process.exitCode = 1;
  } finally {
    writeFileSync(join(out, 'report.json'), JSON.stringify(report, null, 1));
    await browser.close();
  }
  const summary = (diff) => diff && !diff.missing ? `${diff.selectorDiffs} selector values, ${diff.elementDiffs} element values (${diff.elementsCompared} elements${diff.aligned ? '' : `, unpaired ${diff.unmatched.reference.length}/${diff.unmatched.other.length}`})` : 'n/a';
  console.log(`report written to ${out}`);
  if (report.diff) for (const [key, diff] of Object.entries(report.diff)) console.log(`${key}: ${summary(diff)}`);
  if (report.error) console.error(report.error);
}
