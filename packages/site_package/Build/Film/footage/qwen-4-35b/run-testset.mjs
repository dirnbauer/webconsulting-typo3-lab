#!/usr/bin/env node
/**
 * Runs the TYPO3 test set (testset.json) against a local Qwen 4 through Ollama's API and keeps every answer.
 *
 *   node run-testset.mjs [--runs=3] [--only=q01-tca-select] [--model=qwen4] [--think=true]
 *
 * Settings: the model card's thinking-mode values that the Qwen page recommends (temperature 1.0, top_p 0.95,
 * top_k 20, min_p 0), context 16,384 tokens. Writes raw/testset/<id>-run<n>.json (the whole API response,
 * with thinking) and raw/testset/<id>-run<n>.md (prompt, answer, token counts), and appends a line per run to
 * raw/testset/runs.jsonl, in the film's raw records (LAB_INTERNAL_DIR, see lib/capture.mjs). Scoring is done by a person against testset.json, not by this script.
 */
import { mkdirSync, readFileSync, writeFileSync, appendFileSync, existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { loadavg } from 'node:os';
import { fileURLToPath } from 'node:url';
import { internal } from '../../lib/capture.mjs';

const HERE = dirname(fileURLToPath(import.meta.url));
const arg = (name, fallback) => process.argv.find((a) => a.startsWith(`--${name}=`))?.split('=')[1] ?? fallback;
const runs = Number(arg('runs', '1'));
const only = arg('only', null);
const model = arg('model', 'qwen4');
const think = arg('think', 'true') === 'true';
const first = Number(arg('first-run', '1'));
// --gate=false: no waiting for a quiet machine (correctness runs; the load is logged with every run, and their
// timings are not used as speed figures). Agreed with the planning thread on 2026-12-05.
const gate = arg('gate', 'true') === 'true';
const host = process.env.OLLAMA_HOST_URL ?? 'http://127.0.0.1:11434';
const OUT = internal('film/footage/qwen-4-35b/raw/testset');
mkdirSync(OUT, { recursive: true });

const options = { temperature: 1.0, top_p: 0.95, top_k: 20, min_p: 0, num_ctx: 16384, num_predict: 12000 };
const set = JSON.parse(readFileSync(join(HERE, 'testset.json'), 'utf8'));
const version = await (await fetch(`${host}/api/version`)).json();

// Runs only while the 1-minute load is below 8 (agreed for this shared machine): otherwise the model is
// unloaded and the runner checks again every two minutes. A run whose files exist is not repeated.
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
async function waitForQuiet() {
    if (!gate || loadavg()[0] < 8) return;
    await fetch(`${host}/api/generate`, { method: 'POST', body: JSON.stringify({ model, keep_alive: 0 }) });
    while (loadavg()[0] >= 8) { console.log(`# ${new Date().toISOString()} waiting, load ${loadavg()[0].toFixed(1)}`); await sleep(120000); }
}
for (const q of set.questions) {
    if (only && q.id !== only) continue;
    for (let n = first; n < first + runs; n++) {
        if (existsSync(join(OUT, `${q.id}-run${n}.json`))) continue;
        await waitForQuiet();
        const started = new Date().toISOString();
        const loadBefore = +loadavg()[0].toFixed(2);
        // Streamed, so a long answer never runs into fetch's five-minute header timeout; the chunks are joined
        // into the same shape as a non-streamed response (message.content, message.thinking, final counters).
        const res = await fetch(`${host}/api/chat`, {
            method: 'POST',
            headers: { 'content-type': 'application/json' },
            body: JSON.stringify({ model, stream: true, think, options, messages: [{ role: 'user', content: q.prompt }] }),
        });
        const body = { message: { role: 'assistant', content: '', thinking: '' } };
        let buffer = '';
        for await (const chunk of res.body) {
            buffer += Buffer.from(chunk).toString('utf8');
            let nl;
            while ((nl = buffer.indexOf('\n')) >= 0) {
                const line = buffer.slice(0, nl).trim();
                buffer = buffer.slice(nl + 1);
                if (!line) continue;
                const part = JSON.parse(line);
                body.message.content += part.message?.content ?? '';
                body.message.thinking += part.message?.thinking ?? '';
                if (part.done) Object.assign(body, part, { message: body.message });
            }
        }
        const m = body.message ?? {};
        const stats = {
            prompt_tokens: body.prompt_eval_count, prompt_s: body.prompt_eval_duration / 1e9,
            gen_tokens: body.eval_count, gen_s: body.eval_duration / 1e9,
            gen_tps: body.eval_count / (body.eval_duration / 1e9), load_s: body.load_duration / 1e9, total_s: body.total_duration / 1e9,
            done_reason: body.done_reason, load_1min_before: loadBefore, load_1min_after: +loadavg()[0].toFixed(2),
        };
        const file = `${q.id}-run${n}`;
        writeFileSync(join(OUT, `${file}.json`), JSON.stringify({ started, ollama: version.version, model, think, options, prompt: q.prompt, response: body }, null, 2));
        writeFileSync(join(OUT, `${file}.md`), [
            `# ${q.id}, run ${n}`, '',
            `Machine: MacBook Pro, Apple M1 Max, 64 GB. Ollama ${version.version}, model ${model}, think ${think}, ` +
            `temperature ${options.temperature}, top_p ${options.top_p}, top_k ${options.top_k}, min_p ${options.min_p}, num_ctx ${options.num_ctx}. Started ${started}.`, '',
            '## Prompt', '', q.prompt, '',
            '## Answer', '', m.content ?? '', '',
            '## Numbers', '', '```json', JSON.stringify(stats, null, 2), '```', '',
            '## Thinking', '', m.thinking ?? '(none)', '',
        ].join('\n'));
        appendFileSync(join(OUT, 'runs.jsonl'), JSON.stringify({ id: q.id, run: n, started, ...stats }) + '\n');
        console.log(`${file}: ${stats.gen_tokens} tokens in ${stats.gen_s.toFixed(1)} s (${stats.gen_tps.toFixed(1)} tok/s), ${stats.done_reason}`);
    }
}
