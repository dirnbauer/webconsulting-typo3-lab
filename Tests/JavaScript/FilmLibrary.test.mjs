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

test('the German newsletter walkthrough keeps the picture and has its own narration and captions', t => {
    const dir = join(library, 'newsletter-images');
    const film = json(join(dir, 'film.json'));
    const { strings } = json(join(library, '../../Data/Translations/desiderio/de.d/newsletter-images-film.json'));
    const dub = strings['file:/films/newsletter-images/' + film.mp4];
    const track = strings['file:/films/newsletter-images/' + film.captionTracks.de];
    assert.match(dub, /^newsletter-images-de-[a-f0-9]{8}\.mp4$/);
    assert.match(track, /^newsletter-images-de-[a-f0-9]{8}\.de\.vtt$/);
    assert.ok(statSync(join(dir, dub)).size > 0);
    const captions = readFileSync(join(dir, track), 'utf8').trim().split(/\n\n/).slice(1);
    const spoken = captions.map(cue => cue.split('\n').slice(2).join(' ')).join(' ');
    const transcript = Object.entries(strings).find(([key]) => key.startsWith('<p><strong>0:00'))[1];
    assert.equal(spoken, transcript.replace(/<strong>.*?<\/strong> /g, '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim());
    if (spawnSync('ffmpeg', ['-version']).error?.code === 'ENOENT') return t.diagnostic('Stream hashes need FFmpeg');
    const hash = (file, stream) => execFileSync('ffmpeg', ['-v', 'error', '-i', join(dir, file),
        '-map', '0:' + stream + ':0', '-c', 'copy', '-f', 'hash', '-hash', 'sha256', '-'], { encoding: 'utf8' }).trim();
    assert.equal(hash(dub, 'v'), hash(film.mp4, 'v'));
    assert.equal(hash(dub, 'a'), 'SHA256=05834bc9413cee9c5c4bb0b0dae4b8fda13a799e527536fc7b20c094006a8d86');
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

test('the homepage film text is short, has no links and exists in every language', () => {
    const { description } = json(join(library, 'home/film.json'));
    assert.ok(description.replace(/<[^>]+>/g, ' ').split(/\s+/).filter(Boolean).length <= 45);
    assert.doesNotMatch(description, /href=/);
    for (const language of ['de', 'hu', 'zh']) {
        const { strings } = json(join(library, '../../Data/Translations/desiderio', language + '.d/short-films.json'));
        assert.ok(strings[description], language);
    }
});
