import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { width } from '../../packages/site_package/Build/Film/lib/captions.mjs';
import projects from '../../packages/site_package/Build/Film/practice/projects.mjs';

const root = new URL('../../packages/site_package/', import.meta.url);
const read = path => readFileSync(new URL(path, root));
const json = path => JSON.parse(read(path));
const take = id => json('Build/Film/audio/remake/' + id + '/narration.json');
const home = take('home');
const languages = ['en', 'de', 'zh', 'hu'];

for (const id of ['saferinternet', 'combsol', 'updates']) {
    const dir = 'Resources/Private/Fixtures/Films/' + id + '/';
    const film = json(dir + 'film.json');
    const recording = take(id);
    const script = read('Build/Film/practice/' + id + '/scenes.txt').toString().trim().split(/\r?\n/);

    test(id + ' uses the homepage voice and the published cut matches the recorded script', () => {
        assert.equal(recording.voice, home.voice);
        assert.equal(film.voice, home.voice);
        assert.equal(recording.delivery.language, home.delivery.language);
        assert.equal(recording.delivery.TYPO3, home.delivery.TYPO3);
        assert.equal(film.generator, 'packages/site_package/Build/Film/render-films.mjs');
        assert.equal(film.slug, projects[id].slug);
        assert.equal(film.sound, true);
        assert.equal(film.captions.burnedIn, false);
        assert.deepEqual([film.width, film.height, film.fps], [1920, 1080, 30]);
        const hash = createHash('sha256').update(read(dir + film.mp4)).digest('hex').slice(0, 8);
        assert.equal(film.mp4, id + '-' + hash + '.mp4');
        assert.equal(script.length, 5 * recording.lines.length);
        assert.deepEqual(recording.lines.map(line => line.show), film.transcript.map(line => line.text));
        for (const [i, line] of recording.lines.entries()) {
            assert.equal(script[i * 5], line.chapter + '|' + line.shot);
            assert.equal(line.show, script[i * 5 + 1]);
            assert.ok(line.duration > 0 && line.file.endsWith('.wav'));
        }
    });

    test(id + ' caption tracks follow the same cut and have a matching translation for every scene', () => {
        let timings;
        for (const [index, lang] of languages.entries()) {
            const file = film.captionTracks[lang];
            const blocks = read(dir + file).toString().trim().split(/\r?\n\r?\n/);
            assert.match(blocks.shift(), /^WEBVTT(?:[ \t].*)?$/);
            assert.equal(blocks.length, film.captions.cueLines.length);
            const translated = recording.lines.map((_, i) => script[5 * i + 1 + index]).flatMap(text => text.split('|'));
            assert.equal(translated.length, blocks.length);
            const times = blocks.map((block, i) => {
                const [number, time, ...lines] = block.split(/\r?\n/);
                assert.equal(Number(number), i + 1, file);
                assert.ok(lines.length > 0 && lines.length <= 2 && lines.every(line => width(line) <= 42), block);
                assert.equal(lines.join('').replace(/\s/g, ''), translated[i].replace(/\s/g, ''), file);
                return time;
            });
            timings ??= times;
            assert.deepEqual(times, timings, file);
            if (lang === 'en') continue;
            const path = 'Resources/Private/Data/Translations/desiderio/' + lang + '.d/' + id + '-film.json';
            const { strings } = json(path);
            for (const text of [film.header, film.description, film.alt]) assert.ok(strings[text], path);
            const transcript = Object.entries(strings).find(([key]) => key.startsWith('<p><strong>0:00</strong>'));
            assert.ok(transcript, path);
            for (const [i, { at, text }] of film.transcript.entries()) {
                const prefix = '<p><strong>' + at + '</strong> ';
                const copy = script[5 * i + 1 + index].replaceAll('|', lang === 'zh' ? '' : ' ');
                assert.ok(transcript[0].includes(prefix + text + '</p>'), text);
                assert.ok(transcript[1].includes(prefix + copy + '</p>'), copy);
            }
        }
    });
}

test('the burner moves in the project film and in the overview', () => {
    assert.equal(projects.combsol.scenes[0].picture.clip, 'combsol-burner');
    for (const id of ['combsol', 'updates']) {
        assert.ok(projects[id].scenes.some(scene => scene.answer?.clip === 'combsol-burner' && scene.answer.from > 0));
    }
});
