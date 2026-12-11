#!/usr/bin/env node
/**
 * Prompt and generation speed of Qwen 4 in Ollama for a ~512-token and a ~4,096-token prompt (TYPO3 source as
 * the text), 128 tokens generated, thinking off, temperature 0, context 16,384; three repetitions each, after
 * one cold load whose load_duration is the load time. Writes raw/speed-ollama.json (in the film's raw records, LAB_INTERNAL_DIR) and prints a table.
 *   node speed-ollama.mjs <prompt512.txt> <prompt4096.txt>
 */
import { readFileSync, writeFileSync } from 'node:fs';
import { loadavg } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { internal } from '../../lib/capture.mjs';
const HERE = dirname(fileURLToPath(import.meta.url));
const host = 'http://127.0.0.1:11434';
const model = process.env.MODEL ?? 'qwen4';
const prompts = process.argv.slice(2).map((f) => ({ file: f, text: readFileSync(f, 'utf8') }));
const options = { temperature: 0, num_ctx: 16384, num_predict: 128, seed: 1 };
const gen = async (prompt, extra = {}) => (await fetch(`${host}/api/generate`, { method: 'POST', body: JSON.stringify({ model, prompt, stream: false, think: false, options: { ...options, ...extra }, keep_alive: '10m' }) })).json();
const version = (await (await fetch(`${host}/api/version`)).json()).version;
// cold load: unload first
await fetch(`${host}/api/generate`, { method: 'POST', body: JSON.stringify({ model, keep_alive: 0 }) });
await new Promise((r) => setTimeout(r, 3000));
const coldLoadBefore = loadavg()[0];
const t0 = Date.now();
const cold = await gen('Say OK.', { num_predict: 4 });
const coldWall = (Date.now() - t0) / 1000;
const rows = [];
for (const p of prompts) {
    for (let i = 1; i <= 3; i++) {
        // a different first line each repetition, so no prompt cache is reused
        const loadBefore = loadavg()[0];
        const r = await gen(`Repetition ${i}. ${p.text}`);
        rows.push({ load_1min_before: +loadBefore.toFixed(2), load_1min_after: +loadavg()[0].toFixed(2), prompt_file: p.file.split('/').pop(), rep: i, prompt_tokens: r.prompt_eval_count, prompt_tps: r.prompt_eval_count / (r.prompt_eval_duration / 1e9),
            gen_tokens: r.eval_count, gen_tps: r.eval_count / (r.eval_duration / 1e9), total_s: r.total_duration / 1e9 });
        console.log(JSON.stringify(rows.at(-1)));
    }
}
const ps = await (await fetch(`${host}/api/ps`)).json();
const out = { date: new Date().toISOString(), machine: 'MacBook Pro, Apple M1 Max, 64 GB', ollama: version, model, options, think: false,
    cold_load: { load_duration_s: cold.load_duration / 1e9, wall_s: coldWall, load_1min_before: +coldLoadBefore.toFixed(2), load_1min_after: +loadavg()[0].toFixed(2) }, ps, rows };
writeFileSync(internal('film/footage/qwen-4-35b/raw/speed-ollama.json'), JSON.stringify(out, null, 2));
console.log('load_duration_s', out.cold_load.load_duration_s, 'ps', JSON.stringify(ps.models?.map((m) => ({ name: m.name, size: m.size, size_vram: m.size_vram, context_length: m.context_length }))));
