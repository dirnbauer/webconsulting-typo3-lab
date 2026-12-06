#!/usr/bin/env node
// Prints the TYPO3 test set's scores (scores.json): one line per question, R = right, w = wrong per run.
import { readFileSync } from 'node:fs';
const d = JSON.parse(readFileSync(new URL('./scores.json', import.meta.url), 'utf8'));
const topic = Object.fromEntries(JSON.parse(readFileSync(new URL('./testset.json', import.meta.url), 'utf8')).questions.map((q) => [q.id, q.topic]));
for (const [id, runs] of Object.entries(d.runs)) {
    console.log(`${runs.map((r) => (r.right ? 'R' : 'w')).join(' ')}   ${topic[id]}`);
}
console.log(`runs right: ${d.summary.runs_right}`);
console.log(`questions right in at least 2 of 3 runs: ${d.summary.questions_right_in_at_least_2_of_3_runs.split(':')[0]}`);
