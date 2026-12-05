import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import test from 'node:test';
import { measureText } from '../../packages/site_package/Build/Film/measure-text.mjs';

const hasFfmpeg = spawnSync('ffmpeg', ['-version']).status === 0;

test('measure-text returns the ink height of a line, in the picture\'s own pixels', { skip: !hasFfmpeg && 'ffmpeg missing' }, (t) => {
    const dir = mkdtempSync(join(tmpdir(), 'film-measure-test-'));
    t.after(() => rmSync(dir, { recursive: true }));
    const file = join(dir, 'line.png');
    // A white picture of 1000 × 400 with a dark "line of text" 20 px tall at y 100 (two words, a gap between).
    const made = spawnSync('ffmpeg', ['-v', 'error', '-y', '-f', 'lavfi', '-i', 'color=white:s=1000x400', '-frames:v', '1',
        '-vf', 'drawbox=x=100:y=100:w=200:h=20:color=black:t=fill,drawbox=x=340:y=104:w=150:h=16:color=black:t=fill', file]);
    assert.equal(made.status, 0, String(made.stderr));
    const result = measureText(file, [0.05, 0.2, 0.6, 0.15]);
    assert.equal(result.width, 1000);
    assert.equal(result.textPx, 20);
    assert.ok(result.background >= 250, 'white background');
});
