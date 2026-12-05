// Round trip of stored rich text through the backend form, for both RTE presets.
//
//   Tests/E2E/support/with-rte-parity-admin.sh node Tests/E2E/support/rte-roundtrip.mjs <out.json> [--keep]
//
// Creates the scratch page of rte-scratch.mjs with
//   - the desiderio preset: the stored text of page 1253 (tt_content 216114) plus a table with caption and header row,
//   - the default preset: the stored texts of the classic records that together use every tag and attribute that core
//     text elements and news in the lab use (found by query), plus the same table,
// and for each record: opens the form, reads what CKEditor holds (getData()), saves without a change (A), then opens it
// again, lets CKEditor write its own serialisation (setData(getData()), what any edit does) and saves (B). The stored
// HTML after each save is compared with the original. The scratch rows are deleted for good at the end.
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createScratch, removeScratch, sql, storedHtml } from './rte-scratch.mjs';
import { formFrame } from './rte-parity-measure.mjs';

const lab = join(dirname(fileURLToPath(import.meta.url)), '../../..');
const require = createRequire(join(lab, 'package.json'));
const { chromium } = require('@playwright/test');
const base = process.env.PLAYWRIGHT_BASE_URL ?? 'https://webconsulting-typo3-lab.ddev.site';
const [outFile = 'var/rte-roundtrip.json'] = process.argv.slice(2);

// The table of the styleguide seed (RteCombinationFixtures::TABLE_FIXTURE): caption and header row, in the form
// CKEditor stores. (Written as <table><caption>…, CKEditor rewrites it to this on the first save.)
export const TABLE_HTML = '<figure class="table"><table><thead><tr><th>Day</th><th>Hours</th><th>Channel</th></tr></thead>'
  + '<tbody><tr><td>Monday to Thursday</td><td>8:00–17:00</td><td>Phone and chat</td></tr>'
  + '<tr><td>Friday</td><td>8:00–13:00</td><td>Chat</td></tr></tbody></table>'
  + '<figcaption>Support desk hours</figcaption></figure>';

/** Every tag and every attribute (name, or name=value for class and lang) with its count. */
export function inventory(html) {
  const counts = {};
  const add = (key) => { counts[key] = (counts[key] ?? 0) + 1; };
  for (const match of html.matchAll(/<([a-z][a-z0-9]*)\b([^>]*)>/gi)) {
    const tag = match[1].toLowerCase();
    add(tag);
    for (const attribute of match[2].matchAll(/([a-z-]+)(?:="([^"]*)")?/gi)) {
      const name = attribute[1].toLowerCase();
      if (name === 'class') for (const value of (attribute[2] ?? '').split(/\s+/).filter(Boolean)) add(`${tag}.${value}`);
      else if (name === 'lang') add(`${tag}[lang]`);
      else if (name !== 'href') add(`${tag}[${name}]`);
    }
  }
  return counts;
}

export function inventoryDiff(before, after) {
  const keys = new Set([...Object.keys(before), ...Object.keys(after)]);
  const diff = {};
  for (const key of [...keys].sort()) if ((before[key] ?? 0) !== (after[key] ?? 0)) diff[key] = `${before[key] ?? 0} → ${after[key] ?? 0}`;
  return diff;
}

/** The classic records that together cover every tag and attribute of the default preset's content in the lab. */
export function classicSample() {
  const rows = sql(`SELECT CONCAT('tt_content:', uid), HEX(bodytext) FROM tt_content WHERE deleted = 0 AND CType IN ('text', 'textmedia', 'textpic') AND bodytext LIKE '%<%'
    UNION ALL SELECT CONCAT('news:', uid), HEX(bodytext) FROM tx_news_domain_model_news WHERE deleted = 0 AND bodytext LIKE '%<%'`)
    .trim().split('\n').filter(Boolean).map((line) => {
      const [id, body] = line.split('\t');
      return { id, html: Buffer.from(body, 'hex').toString('utf8') };
    });
  const features = new Map(rows.map((row) => [row.id, new Set(Object.keys(inventory(row.html)))]));
  const need = new Set(rows.flatMap((row) => [...features.get(row.id)]));
  const all = new Set(need);
  const chosen = [];
  while (need.size > 0) {
    const best = rows.reduce((a, b) => {
      const score = (row) => [...features.get(row.id)].filter((key) => need.has(key)).length;
      return score(b) > score(a) || (score(b) === score(a) && b.html.length < a.html.length) ? b : a;
    });
    chosen.push(best);
    for (const key of features.get(best.id)) need.delete(key);
  }
  return { records: rows.length, features: [...all].sort(), chosen: chosen.map((row) => row.id), html: chosen.map((row) => row.html).join('\n') };
}

async function openForm(page, uid) {
  const frame = await formFrame(page, uid);
  return frame;
}

async function editorData(frame, field) {
  return frame.evaluate((name) => {
    const host = [...document.querySelectorAll('typo3-rte-ckeditor-ckeditor5')].find((element) => element.querySelector(`textarea[name*="[${name}]"]`))
      ?? document.querySelector('typo3-rte-ckeditor-ckeditor5');
    const editor = host.querySelector('.ck-editor__editable').ckeditorInstance;
    return editor.getData();
  }, field);
}

async function save(page, frame) {
  await Promise.all([
    page.waitForResponse((response) => response.url().includes('/typo3/record/edit') && response.request().method() === 'POST', { timeout: 45_000 }),
    frame.click('button[name="_savedok"]'),
  ]);
  await page.waitForLoadState('networkidle');
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  const keep = process.argv.includes('--keep');
  const sample = classicSample();
  const desiderioOriginal = `${storedHtml('tt_content', 'content', 216114)}\n${TABLE_HTML}`;
  const defaultOriginal = `${sample.html}\n${TABLE_HTML}`;
  const report = { measuredAt: new Date().toISOString(), classicSample: { records: sample.records, features: sample.features, chosen: sample.chosen }, records: {} };
  const scratch = createScratch({ desiderioHtml: desiderioOriginal, defaultHtml: defaultOriginal });
  report.scratch = scratch;
  const browser = await chromium.launch();
  try {
    const context = await browser.newContext({ viewport: { width: 1600, height: 1100 }, ignoreHTTPSErrors: true });
    const page = await context.newPage();
    await page.goto(`${base}/typo3/login?loginProvider=1433416747`);
    await page.fill('#t3-username', process.env.RTE_PARITY_E2E_USER);
    await page.fill('#t3-password', readFileSync(process.env.RTE_PARITY_E2E_PASSWORD_FILE, 'utf8').trim());
    await Promise.all([page.waitForURL(/\/typo3\/(main|module)/, { timeout: 45_000 }), page.click('#t3-login-submit')]);
    for (const [preset, uid, field, original] of [
      ['desiderio', scratch.desiderio, 'content', desiderioOriginal],
      ['default', scratch.classic, 'bodytext', defaultOriginal],
    ]) {
      const entry = { uid, field, original: inventory(original) };
      let frame = await openForm(page, uid);
      const loaded = await editorData(frame, field);
      entry.loadedDiff = inventoryDiff(entry.original, inventory(loaded));
      await save(page, frame);
      const savedA = storedHtml('tt_content', field, uid);
      entry.plainSave = { identical: savedA === original, diff: inventoryDiff(entry.original, inventory(savedA)) };
      frame = await openForm(page, uid);
      await frame.evaluate((name) => {
        const host = [...document.querySelectorAll('typo3-rte-ckeditor-ckeditor5')].find((element) => element.querySelector(`textarea[name*="[${name}]"]`))
          ?? document.querySelector('typo3-rte-ckeditor-ckeditor5');
        const editor = host.querySelector('.ck-editor__editable').ckeditorInstance;
        editor.setData(editor.getData());
      }, field);
      await page.waitForTimeout(500);
      await save(page, frame);
      const savedB = storedHtml('tt_content', field, uid);
      entry.editorSave = { identical: savedB === original, diff: inventoryDiff(entry.original, inventory(savedB)) };
      entry.samples = { original: original.slice(-700), savedB: savedB.slice(-700) };
      entry.tableAfterSave = (savedB.match(/<(figure|table)[\s\S]*?<\/(figure|table)>\s*$/) ?? [''])[0];
      report.records[preset] = entry;
      writeFileSync(join(dirname(outFile), `roundtrip-${preset}-saved.html`), savedB);
      writeFileSync(join(dirname(outFile), `roundtrip-${preset}-original.html`), original);
      console.log(`${preset}: on load ${JSON.stringify(entry.loadedDiff)}; plain save identical ${entry.plainSave.identical}; editor save identical ${entry.editorSave.identical} ${JSON.stringify(entry.editorSave.diff)}`);
    }
    await context.close();
  } catch (error) {
    report.error = String(error?.stack ?? error);
    process.exitCode = 1;
    console.error(report.error);
  } finally {
    await browser.close();
    writeFileSync(outFile, JSON.stringify(report, null, 1));
    if (keep) console.log(`kept scratch page ${scratch.page}`);
    else removeScratch(scratch);
  }
}
