/** Finds the sample issue of /features/newsletter and opens the newsletter module for the captures. */
import { execFileSync } from 'node:child_process';
import { module } from '../_tools/hub-capture.mjs';

export const SAMPLE = 'Lab letter, January 2027';
export const ISSUES = '/typo3/module/content/newsletter/issues';

/** The newest issue with this name that is not deleted; 0 without one. */
export function issueUid(title) {
    const sql = `SELECT uid FROM tx_webconnewsletter_issue WHERE deleted = 0 AND title = '${title.replaceAll("'", "''")}' ORDER BY uid DESC LIMIT 1`;
    return Number(execFileSync('ddev', ['mysql', '-N', '-e', sql], { encoding: 'utf8' }).trim() || 0);
}

export function sampleIssue() {
    const uid = issueUid(SAMPLE);
    if (!uid) throw new Error('No sample issue: run sitepackage:seed-newsletter first.');
    return uid;
}

/** Opens a step of the wizard in the module frame. */
export async function wizard(page, issue, step) {
    return module(page, `${ISSUES}/wizard?site=desiderio&issue=${issue}&step=${step}`, 'form');
}
