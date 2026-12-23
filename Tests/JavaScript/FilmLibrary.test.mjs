import assert from 'node:assert/strict';
import { execFileSync, spawnSync } from 'node:child_process';
import { existsSync, readFileSync, readdirSync, statSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import test from 'node:test';

const library = fileURLToPath(new URL('../../packages/site_package/Resources/Private/Fixtures/Films/', import.meta.url));
const manifests = readdirSync(library, { recursive: true }).filter(file => file.endsWith('/film.json'));

const json = file => JSON.parse(readFileSync(file, 'utf8'));
const audio = join(library, '../../../../Build/Film/audio');
const recordings = json(join(audio, 'recordings.json'));

test('film screenshots have thumbnails, full-size images and translated captions', () => {
    const data = join(library, '../../Data');
    const pages = json(join(data, 'FilmScreenshots.json'));
    const captions = new Set(['Screenshots', 'Select a screenshot to enlarge it.']);
    for (const [slug, shots] of Object.values(pages).flatMap(Object.entries)) {
        assert.ok(shots.length >= 2, slug);
        assert.equal(new Set(shots.map(shot => shot.id)).size, shots.length, slug);
        for (const { id, caption } of shots) {
            assert.ok(caption.trim(), slug);
            captions.add(caption);
            for (const suffix of ['-small.webp', '.webp']) {
                const file = join(library, '../../../Public/Walkthroughs', id + suffix);
                assert.equal(readFileSync(file).toString('ascii', 8, 12), 'WEBP', file);
            }
        }
    }
    for (const language of ['de', 'hu', 'zh']) {
        const strings = json(join(data, 'Walkthroughs.' + language + '.json'));
        for (const caption of captions) assert.ok(strings[caption]?.trim(), language + ' ' + caption);
    }
});

test('every narrated cut uses the homepage voice and the matching script', () => {
    const home = json(join(audio, 'remake/home/narration.json'));
    assert.match(home.voice, /^Kokoro /);
    for (const file of manifests) {
        const film = json(join(library, file));
        assert.equal(film.sound, true, file);
        if (film.source === 'recording') {
            assert.ok(recordings.audioSha256[film.id], film.id);
        } else if (film.generator?.endsWith('/render-films.mjs')) {
            const remake = join(audio, 'remake', film.id, 'narration.json');
            const takes = json(existsSync(remake) ? remake : join(audio, film.id, 'narration.json'));
            assert.equal(takes.voice, home.voice, film.id);
            if (takes.lines.some(line => /typo(?:3| three)/i.test(line.say))) {
                assert.equal(takes.delivery.TYPO3, home.delivery.TYPO3, film.id);
            }
            assert.deepEqual(takes.lines.map(line => line.show), film.transcript.map(line => line.text), film.id);
        } else {
            assert.equal(film.voice, home.voice, film.id);
        }
    }
});

test('recorded walkthroughs and the templates overview keep their verified narration', t => {
    assert.equal(recordings.voice, json(join(audio, 'remake/home/narration.json')).voice);
    const files = { templates: join(library, '../templates-motion.mp4') };
    for (const file of manifests) {
        const film = json(join(library, file));
        if (film.source === 'recording') files[film.id] = join(library, dirname(file), film.mp4);
    }
    const tours = join(library, '../../../Public/Walkthroughs');
    for (const name of readdirSync(tours).filter(name => name.endsWith('.mp4'))) {
        files['tour-' + name.slice(0, -4)] = join(tours, name);
    }
    assert.deepEqual(Object.keys(files).sort(), Object.keys(recordings.audioSha256).sort());
    // The Node-only CI image need not install the media toolchain.
    if (spawnSync('ffmpeg', ['-version']).error?.code === 'ENOENT') return t.diagnostic('Audio hashes need FFmpeg');
    for (const [id, file] of Object.entries(files)) {
        const hash = execFileSync('ffmpeg', ['-v', 'error', '-i', file, '-map', '0:a:0', '-c:a', 'copy',
            '-f', 'hash', '-hash', 'sha256', '-'], { encoding: 'utf8' });
        assert.equal(hash.trim(), 'SHA256=' + recordings.audioSha256[id], id);
    }
});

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

test('each film and walkthrough has its own cover in the orientation of its video', async () => {
    const { topics } = await import('../../packages/site_package/Build/Film/lib/poster-topics.mjs');
    const { createHash } = await import('node:crypto');
    const digests = new Set();
    function check(id, file, portrait = false) {
        assert.ok(topics[id], id);
        const bytes = readFileSync(file);
        assert.equal(bytes.toString('ascii', 8, 16), 'WEBPVP8 ', id);
        const width = bytes.readUInt16LE(26) & 0x3fff;
        const height = bytes.readUInt16LE(28) & 0x3fff;
        assert.deepEqual([width, height], portrait ? [720, 1280] : [1600, 900], id);
        const digest = createHash('sha256').update(bytes).digest('hex');
        assert.ok(!digests.has(digest), 'Repeated poster: ' + id);
        digests.add(digest);
    }
    for (const file of manifests) {
        const film = JSON.parse(readFileSync(join(library, file), 'utf8'));
        check(film.id, join(library, dirname(file), film.poster), film.width < film.height);
    }
    check('templates', join(library, '../templates-film-poster.webp'));
    const tours = JSON.parse(readFileSync(join(library, '../../Data/Walkthroughs.json'), 'utf8'));
    for (const { film } of Object.values(tours)) {
        if (film) check('tour-' + film, join(library, '../../../Public/Walkthroughs', film + '.webp'));
    }
});

test('the homepage tour keeps its demo links in every translation', () => {
    const { description } = json(join(library, 'home/film.json'));
    const destinations = Array.from(description.matchAll(/href="{{page:([^}]+)}}"/g), match => match[1]);
    assert.deepEqual(destinations, [
        'desiderio/extensions/addresses/search', 'desiderio/extensions/events/calendar',
        'desiderio/extensions/jobs/list', 'desiderio/extensions/glossary/terms',
        'desiderio/extensions/members/register', 'desiderio/extensions/login/form', 'desiderio/extensions/downloads',
        'desiderio/extensions/scorm', 'features/forschungsdatenbank/forschungsatlas', 'features/newsletter',
        'features', 'desiderio/extensions',
    ]);
    const normalize = text => text.replace(/{{page:[^}]+}}|t3:\/\/[^"]+/g, 't3://');
    const targets = text => text.match(/t3:\/\/page\?uid=\d+/g)?.sort();
    for (const language of ['de', 'hu', 'zh']) {
        const { strings } = json(join(library, '../../Data/Translations/desiderio', language + '.d/short-films.json'));
        const key = Object.keys(strings).find(text => normalize(text) === normalize(description));
        assert.ok(key, language);
        assert.equal(new Set(targets(key)).size, destinations.length);
        assert.deepEqual(targets(strings[key]), targets(key), language);
    }
});
