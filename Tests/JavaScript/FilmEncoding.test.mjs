import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import test from 'node:test';
import {
    BT709_TAGS, DEFAULT_AUDIO_BITRATE, LIMITED_RANGE_FILTER, audioArgs, audioBitrate, intermediateArgs, webArgs,
} from '../../packages/site_package/Build/Film/lib/encode.mjs';

const hasFfmpeg = spawnSync('ffmpeg', ['-version']).status === 0 && spawnSync('ffprobe', ['-version']).status === 0;

test('both video encodes convert to limited range and tag BT.709', () => {
    const intermediate = intermediateArgs({ fps: 30, crf: 8, preset: 'veryfast', output: 'part.mp4' });
    assert.equal(intermediate[intermediate.indexOf('-vf') + 1], LIMITED_RANGE_FILTER);
    assert.match(LIMITED_RANGE_FILTER, /in_range=pc:out_range=tv/);
    assert.match(LIMITED_RANGE_FILTER, /in_color_matrix=bt601:out_color_matrix=bt709/);
    for (const args of [intermediate, webArgs({ input: 'master.mp4', crf: 30, output: 'web.mp4' })]) {
        const at = args.indexOf('-color_range');
        assert.deepEqual(args.slice(at, at + BT709_TAGS.length), BT709_TAGS);
        assert.equal(args.at(-1).endsWith('.mp4'), true, 'output stays last');
    }
});

test('audio bitrate is a named option with the committed value as default', () => {
    assert.equal(DEFAULT_AUDIO_BITRATE, '112k');
    assert.equal(audioBitrate(undefined), '112k');
    assert.equal(audioBitrate('80k'), '80k');
    assert.equal(audioBitrate('96000'), '96000');
    assert.throws(() => audioBitrate('8k'), /between 48k and 320k/);
    assert.throws(() => audioBitrate('fast'), /between 48k and 320k/);
    assert.deepEqual(audioArgs('80k'), ['-c:a', 'aac', '-b:a', '80k', '-ar', '44100']);
});

test('a frame through both encodes comes out limited range and tagged', { skip: !hasFfmpeg && 'ffmpeg/ffprobe not installed' }, (t) => {
    const dir = mkdtempSync(join(tmpdir(), 'film-encode-test-'));
    t.after(() => rmSync(dir, { recursive: true }));
    // Stage black (#060608) and white, as a full-range JPEG like Playwright's screenshots.
    const jpeg = join(dir, 'frame.jpg');
    const make = spawnSync('ffmpeg', ['-v', 'error', '-f', 'lavfi', '-i', 'color=c=0x060608:s=320x180,drawbox=x=160:y=0:w=160:h=180:color=white:t=fill',
        '-frames:v', '1', '-q:v', '2', jpeg]);
    assert.equal(make.status, 0, String(make.stderr));
    const frame = readFileSync(jpeg);
    const part = join(dir, 'part.mp4');
    const web = join(dir, 'web.mp4');
    const first = spawnSync('ffmpeg', ['-v', 'error', '-y', ...intermediateArgs({ fps: 30, crf: 8, preset: 'ultrafast', output: part })],
        { input: Buffer.concat([frame, frame, frame]) });
    assert.equal(first.status, 0, String(first.stderr));
    const second = spawnSync('ffmpeg', ['-v', 'error', '-y', ...webArgs({ input: part, crf: 30, output: web }).map((arg) => (arg === 'veryslow' ? 'ultrafast' : arg))]);
    assert.equal(second.status, 0, String(second.stderr));
    for (const file of [part, web]) {
        const probe = JSON.parse(spawnSync('ffprobe', ['-v', 'error', '-show_streams', '-of', 'json', file], { encoding: 'utf8' }).stdout).streams[0];
        assert.equal(probe.pix_fmt, 'yuv420p');
        assert.equal(probe.color_range, 'tv');
        assert.equal(probe.color_space, 'bt709');
        assert.equal(probe.color_primaries, 'bt709');
        assert.equal(probe.color_transfer, 'bt709');
    }
    const y = spawnSync('ffmpeg', ['-v', 'error', '-i', web, '-frames:v', '1', '-f', 'rawvideo', '-pix_fmt', 'yuv420p', '-'], { maxBuffer: 1 << 20 }).stdout; // Y plane first, values as stored
    const black = y[90 * 320 + 40];
    const white = y[90 * 320 + 280];
    assert.ok(black >= 16 && black <= 24, `stage black at Y=${black}, limited range starts at 16`);
    assert.ok(white >= 230 && white <= 236, `white at Y=${white}, limited range ends at 235`);
});
