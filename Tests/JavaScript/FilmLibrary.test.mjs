import assert from 'node:assert/strict';
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import test from 'node:test';

const library = fileURLToPath(new URL('../../packages/site_package/Resources/Private/Fixtures/Films/', import.meta.url));
const manifests = readdirSync(library, { recursive: true }).filter(file => file.endsWith('/film.json'));

function milliseconds(stamp) {
    const [hours, minutes, seconds] = stamp.split(':').map(Number);
    return Math.round((hours * 3600 + minutes * 60 + seconds) * 1000);
}

test('published films have complete media and selectable captions in all four site languages', () => {
    assert.ok(manifests.length > 0);
    for (const file of manifests) {
        const dir = dirname(join(library, file));
        const film = JSON.parse(readFileSync(join(library, file), 'utf8'));
        for (const asset of ['mp4', 'poster', 'vtt']) {
            assert.equal(statSync(join(dir, film[asset])).size, film.bytes[asset], film[asset]);
        }
        assert.equal(film.captionTracks?.en, film.vtt, file);
        for (const lang of ['en', 'de', 'hu', 'zh']) {
            const name = film.captionTracks[lang];
            assert.ok(name?.endsWith(`.${lang}.vtt`), `${file} / ${lang}`);
            const vtt = readFileSync(join(dir, name), 'utf8');
            assert.equal(Buffer.byteLength(vtt), film.bytes.captionTracks[lang], name);
            const [header, ...cues] = vtt.trim().split(/\r?\n\r?\n/);
            assert.ok(header.startsWith('WEBVTT') && cues.length, name);
            let previous = 0;
            for (const cue of cues) {
                const match = cue.match(/^(\d{2}:\d{2}:\d{2}\.\d{3}) --> (\d{2}:\d{2}:\d{2}\.\d{3})\r?\n\S/m);
                const context = name + '\n' + cue;
                assert.ok(match, context);
                const start = milliseconds(match[1]);
                const end = milliseconds(match[2]);
                assert.ok(previous <= start && start < end && end <= film.duration * 1000 + 100, context);
                previous = end;
            }
        }
    }
});
