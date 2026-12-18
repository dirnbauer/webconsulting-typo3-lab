import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { width } from '../../packages/site_package/Build/Film/lib/captions.mjs';

const root = new URL('../../packages/site_package/', import.meta.url);
const read = path => readFileSync(new URL(path, root), 'utf8');
const narration = id => JSON.parse(read('Build/Film/audio/remake/' + id + '/narration.json'));
const folder = 'Resources/Private/Fixtures/Films/guetezeichen/';
const film = JSON.parse(read(folder + 'film.json'));

test('Gütezeichen uses the homepage voice and real views across the website', () => {
    const home = narration('home');
    const take = narration(film.id);
    assert.equal(take.voice, home.voice);
    assert.equal(film.voice, home.voice);
    assert.equal(take.delivery.language, home.delivery.language);
    assert.equal(take.delivery.TYPO3, home.delivery.TYPO3);
    assert.deepEqual(take.lines.map(line => line.show), film.transcript.map(line => line.text));
    const shots = new Set(take.lines.map(line => line.shot));
    for (const shot of ['preis-klein', 'preis-gross', 'zertifikate-detail', 'zertifikat-detail', 'weg']) {
        assert.ok(shots.has(shot), shot);
    }
});

test('each caption track follows the cut and stays within two lines of 42 columns', () => {
    const timings = lang => read(folder + film.captionTracks[lang]).trim().split(/\n\n/).slice(1).map(block => {
        const [, time, ...lines] = block.split('\n');
        assert.ok(lines.length > 0 && lines.length <= 2, block);
        assert.ok(lines.every(line => width(line) <= 42), block);
        return time;
    });
    const english = timings('en');
    assert.equal(english.length, film.captions.cueLines.length);
    for (const lang of ['de', 'zh', 'hu']) assert.deepEqual(timings(lang), english);
});
