// A scratch page with two rich-text records, for round trips and the table cases of the rich-text parity work.
//
// The page is a copy of page 1253 (RTE combinations) next to it, hidden in menus, published, without page TSconfig:
//   - a desiderio_textmedia element (field "content", preset "desiderio") with the given HTML;
//   - a core "text" element (field "bodytext", preset "default") with the given HTML.
// Rows are written with INSERT … SELECT in one MySQL session, so the HTML never passes a shell as text (it travels as
// hex). removeScratch() deletes the rows for good (no soft-deleted row is left) together with what a save through
// DataHandler adds: history, log, reference index, record locks, Solr and StaticFileCache queue rows.
import { execFileSync } from 'node:child_process';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const lab = join(dirname(fileURLToPath(import.meta.url)), '../../..');
export const SCRATCH_SLUG = '/desiderio/content-elements/rte-parity-scratch';

export function sql(query) {
  return execFileSync('ddev', ['mysql', '-N', '-B', '-e', query], { cwd: lab, encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 });
}

const hex = (text) => `CONVERT(UNHEX('${Buffer.from(text, 'utf8').toString('hex')}') USING utf8mb4)`;

/** The stored HTML of a record field, exactly (hex, so no client escaping is involved). */
export function storedHtml(table, field, uid) {
  const out = sql(`SELECT HEX(${field}) FROM ${table} WHERE uid = ${Number(uid)}`).trim();
  return Buffer.from(out, 'hex').toString('utf8');
}

/**
 * The Split Text & Media element of page 1253 (RTE combinations). Looked up, not hard-coded: a reseed gives the
 * element a new uid (216114 until the reseed of 2026-12-05).
 */
export function rteCombinationsElement() {
  const uid = Number(sql(`SELECT uid FROM tt_content WHERE pid = 1253 AND CType = 'desiderio_textmedia' AND sys_language_uid = 0
    AND deleted = 0 AND t3ver_wsid = 0 ORDER BY sorting LIMIT 1`).trim());
  if (!uid) throw new Error('page 1253 has no Split Text & Media element: reseed the styleguide first');
  return uid;
}

function maxUid(table) {
  return Number(sql(`SELECT COALESCE(MAX(uid), 0) FROM ${table}`).trim());
}

/**
 * @param {{ desiderioHtml: string, defaultHtml: string }} html
 * @returns {{ page: number, desiderio: number, classic: number, marks: Record<string, number> }}
 */
export function createScratch({ desiderioHtml, defaultHtml }) {
  const leftover = sql(`SELECT uid FROM pages WHERE slug = '${SCRATCH_SLUG}'`).trim();
  if (leftover !== '') removeScratch({ page: Number(leftover.split('\n')[0]), desiderio: 0, classic: 0, marks: {} });
  const marks = Object.fromEntries(['tx_solr_eventqueue_item', 'tx_staticfilecache_queue', 'sys_redirect'].map((table) => [table, maxUid(table)]));
  const out = sql(`
    CREATE TEMPORARY TABLE rte_scratch_page AS SELECT * FROM pages WHERE uid = 1253;
    UPDATE rte_scratch_page SET uid = 0, title = 'RTE parity scratch', slug = '${SCRATCH_SLUG}', TSconfig = '',
      nav_hide = 1, hidden = 0, sorting = sorting + 1, tstamp = UNIX_TIMESTAMP(), crdate = UNIX_TIMESTAMP();
    INSERT INTO pages SELECT * FROM rte_scratch_page;
    SET @page = LAST_INSERT_ID();
    CREATE TEMPORARY TABLE rte_scratch_d AS SELECT * FROM tt_content WHERE uid = ${rteCombinationsElement()};
    UPDATE rte_scratch_d SET uid = 0, pid = @page, sorting = 256, header = 'RTE parity scratch: desiderio preset',
      content = ${hex(desiderioHtml)}, tstamp = UNIX_TIMESTAMP(), crdate = UNIX_TIMESTAMP();
    INSERT INTO tt_content SELECT * FROM rte_scratch_d;
    SET @desiderio = LAST_INSERT_ID();
    CREATE TEMPORARY TABLE rte_scratch_c AS SELECT * FROM tt_content WHERE uid = 73285;
    UPDATE rte_scratch_c SET uid = 0, pid = @page, sorting = 512, header = 'RTE parity scratch: default preset',
      bodytext = ${hex(defaultHtml)}, tstamp = UNIX_TIMESTAMP(), crdate = UNIX_TIMESTAMP();
    INSERT INTO tt_content SELECT * FROM rte_scratch_c;
    SET @classic = LAST_INSERT_ID();
    SELECT @page, @desiderio, @classic;`).trim().split('\n').pop().split('\t').map(Number);
  const [page, desiderio, classic] = out;
  return { page, desiderio, classic, marks };
}

export function removeScratch({ page, desiderio, classic, marks }) {
  const content = [desiderio, classic, ...sql(`SELECT uid FROM tt_content WHERE pid = ${Number(page)}`).trim().split('\n').filter(Boolean).map(Number)]
    .filter((uid) => uid > 0);
  const uids = [...new Set(content)].join(',') || '0';
  const queue = (table, column, condition) => (marks[table] !== undefined ? `DELETE FROM ${table} WHERE uid > ${marks[table]} AND (${condition});` : '');
  sql(`
    DELETE FROM tt_content WHERE uid IN (${uids}) OR pid = ${Number(page)};
    DELETE FROM pages WHERE uid = ${Number(page)};
    DELETE FROM sys_history WHERE (tablename = 'tt_content' AND recuid IN (${uids})) OR (tablename = 'pages' AND recuid = ${Number(page)});
    DELETE FROM sys_log WHERE (tablename = 'tt_content' AND recuid IN (${uids})) OR (tablename = 'pages' AND recuid = ${Number(page)});
    DELETE FROM sys_refindex WHERE (tablename = 'tt_content' AND recuid IN (${uids})) OR (tablename = 'pages' AND recuid = ${Number(page)})
      OR (ref_table = 'tt_content' AND ref_uid IN (${uids})) OR (ref_table = 'pages' AND ref_uid = ${Number(page)});
    DELETE FROM sys_lockedrecords WHERE (record_table = 'tt_content' AND record_uid IN (${uids})) OR (record_table = 'pages' AND record_uid = ${Number(page)});
    DELETE FROM tx_solr_indexqueue_item WHERE (item_type = 'tt_content' AND item_uid IN (${uids})) OR (item_type = 'pages' AND item_uid = ${Number(page)});
    ${queue('tx_staticfilecache_queue', 'page_uid', `page_uid = ${Number(page)}`)}
    ${queue('tx_solr_eventqueue_item', 'event', `event LIKE '%rte-parity-scratch%' OR event LIKE '%"${Number(page)}"%' OR event LIKE '%i:${Number(page)};%'`)}
    ${queue('sys_redirect', 'source_path', `source_path LIKE '${SCRATCH_SLUG}%'`)}`);
  const left = sql(`SELECT (SELECT COUNT(*) FROM pages WHERE uid = ${Number(page)}) + (SELECT COUNT(*) FROM tt_content WHERE uid IN (${uids}) OR pid = ${Number(page)})`).trim();
  if (left !== '0') throw new Error(`scratch rows left: ${left}`);
}
