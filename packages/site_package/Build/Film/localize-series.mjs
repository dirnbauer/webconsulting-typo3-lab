/** Build the four selectable tracks and site translation fragments for the approved short films. */
import assert from 'node:assert/strict';
import { readFileSync, writeFileSync, statSync } from 'node:fs';
import { join } from 'node:path';
import { FILM, argument } from './lib/capture.mjs';
import { timeline } from './lib/timeline.mjs';
import { captionCues, cueProblems, fits, width, wrapCaption } from './lib/captions.mjs';
import films from './films/remake/review.mjs';

const read = file => JSON.parse(readFileSync(file, 'utf8'));
const write = (file, data) => writeFileSync(file, JSON.stringify(data, null, 2) + '\n');
const resources = join(FILM, '../../Resources/Private');
const languages = ['de', 'hu', 'zh'];
const texts = Object.fromEntries(languages.map(lang => [lang, read(join(FILM, 'films/remake/review.' + lang + '.json'))]));
const check = process.argv.includes('--check');
const selected = argument('film')?.split(',') ?? Object.keys(films);
const titles = {
    home: { de: 'TYPO3 Lab im Überblick', hu: 'A TYPO3 Lab bemutatása', zh: 'TYPO3 实验室概览' },
    'docx-editor': { de: 'DOCX Editor im Überblick', hu: 'A DOCX Editor bemutatása', zh: 'DOCX Editor 概览' },
    'how-we-earn': { de: 'Wie wir mit freier Software Geld verdienen', hu: 'Hogyan keresünk pénzt szabad szoftverrel?', zh: '我们如何通过自由软件获得收入' },
    'typo3-v14-strategy': { de: 'Unsere Strategie für TYPO3 v14', hu: 'Stratégiánk a TYPO3 v14-hez', zh: '我们的 TYPO3 v14 战略' },
};
const memories = Object.fromEntries(languages.map(lang => [lang, {}]));
const clock = ms => new Date(Math.round(ms)).toISOString().slice(11, 23);
const escape = s => s.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
const paragraph = s => '<p>' + escape(s) + '</p>';

// Keep each translated sentence group within the measured English take. Balance long
// groups around punctuation, with separate rules for Chinese and Latin word breaks.
function split(text, lang) {
    if (fits(text)) return [text];
    const candidates = [];
    for (let i = 1; i < text.length; i++) {
        if (lang === 'zh' ? !/[\u4e00-\u9fff，。！？、]/u.test(text[i-1]) || /^[，。、！？”]/u.test(text[i]) : text[i] !== ' ') continue;
        const left = text.slice(0, i).trim(), right = text.slice(i).trim();
        if (!left || !right) continue;
        const bias = /[。！？.!?]$/u.test(left) ? 28 : /[，,]$/u.test(left) ? 15 : 0;
        candidates.push({ left, right, score: Math.abs(width(left)-width(right)) - bias });
    }
    const best = candidates.sort((a,b) => a.score-b.score)[0];
    assert(best, text);
    return [...split(best.left, lang), ...split(best.right, lang)];
}

function track(en, localized, lang) {
    return localized.flatMap((text, line) => {
        const original = en.filter(c => c.line === line);
        const first = original[0].start, last = original.at(-1).end;
        const parts = split(text, lang);
        const total = parts.reduce((sum, p) => sum + width(p), 0);
        let start = first, used = 0;
        return parts.map((part, i) => {
            used += width(part);
            const end = Math.min(last - 1000 * (parts.length - i - 1), Math.max(start + 1000, Math.round(first + (last-first)*used/total)));
            const cue = { start, end, text: part };
            start = end;
            return cue;
        });
    });
}

// The editorial introduction can change independently of the recorded narration.
const homeIntro = {
    en: `<p><strong>One homepage, three themes.</strong> We built this entire site with Desiderio content elements. Watch the colours, fonts and buttons change while the content stays the same.</p>\n<p><strong>Let visitors request a demo.</strong> Add “Demo Request” from the Visual Editor’s Element Library. The form is already set up.</p>\n<p><strong>Choose what goes live.</strong> With Easy Workspace, you can publish the form today and keep tomorrow’s article in draft.</p>`,
    de: `<p><strong>Eine Startseite, drei Designs.</strong> Wir haben die ganze Website mit Desiderio-Inhaltselementen gebaut. Beim Themewechsel ändern sich Farben, Schriften und Buttons. Die Inhalte bleiben gleich.</p>\n<p><strong>Demo-Anfragen direkt auf der Seite.</strong> Wählen Sie im Visual Editor „Demo Request“ aus der Elementbibliothek. Das Formular ist schon eingerichtet.</p>\n<p><strong>Sie entscheiden, was online geht.</strong> Mit Easy Workspace veröffentlichen Sie heute das Formular. Der Artikel für morgen bleibt im Entwurf.</p>`,
    hu: `<p><strong>Egy kezdőlap, három téma.</strong> A teljes webhelyet a Desiderio tartalmi elemeiből építettük fel. Témaváltáskor a színek, a betűtípusok és a gombok változnak, a tartalom ugyanaz marad.</p>\n<p><strong>A látogatók az oldalon kérhetnek bemutatót.</strong> Válassza ki a Visual Editor elemtárából a „Demo Request” elemet. Az űrlap már használatra kész.</p>\n<p><strong>Ön dönti el, mi jelenjen meg.</strong> Az Easy Workspace segítségével ma közzéteheti az űrlapot, miközben a holnapi cikk piszkozat marad.</p>`,
    zh: `<p><strong>同一个首页，三种主题。</strong>整个网站都由 Desiderio 内容元素搭建而成。切换主题时，配色、字体和按钮样式随之改变，内容保持不变。</p>\n<p><strong>演示申请表已经配好了。</strong>在可视化编辑器的元素库中选择“Demo Request”，就能将表单添加到当前页面。</p>\n<p><strong>由您决定哪些内容先上线。</strong>通过 Easy Workspace，您可以今天就发布表单，把明天要发的文章留在草稿里。</p>`,
};
const description = (id, language, first) => id === 'home' ? homeIntro[language] : paragraph(first);

for (const id of selected) {
    const spec = films[id];
    const folder = join(resources, 'Fixtures/Films', id);
    const manifestFile = join(folder, 'film.json');
    const manifest = check ? null : read(manifestFile);
    const { lines, duration } = timeline(spec, check ? null : read(join(FILM, 'audio', spec.audio, 'narration.json')));
    const en = captionCues(lines, duration);
    const transcript = list => list.map((text, i) => '<p><strong>' + manifest.transcript[i].at + '</strong> ' + escape(text) + '</p>').join('');
    const english = lines.map(l => l.show);
    if (!check) {
        assert.equal(manifest.duration, duration/1000, id);
        assert.deepEqual(manifest.transcript.map(l => l.text), english, id);
        manifest.captionTracks = { en: manifest.vtt };
        if (id === 'home') manifest.header = 'Desiderio in 100 seconds';
        manifest.description = description(id, 'en', english[0]);
    }
    for (const language of languages) {
        const local = texts[language][id];
        assert.equal(local.length, lines.length, id);
        const cues = track(en, local, language);
        assert.deepEqual(cueProblems(cues), [], id + ' ' + language);
        if (check) continue;
        const name = manifest.vtt.replace(/\.en\.vtt$/, '.' + language + '.vtt');
        const body = cues.map(({ start, end, text }, i) => (i+1) + '\n' + clock(start) + ' --> ' + clock(end) + '\n' + wrapCaption(text).join('\n') + '\n');
        writeFileSync(join(folder, name), 'WEBVTT - ' + manifest.title + ' (' + language + ')\n\n' + body.join('\n'));
        manifest.captionTracks[language] = name;
        const memory = memories[language];
        if (id === 'home') {
            memory[manifest.header] = { de: 'Desiderio in 100 Sekunden', hu: 'Desiderio 100 másodpercben', zh: '100 秒了解 Desiderio' }[language];
        }
        if (titles[id]) memory[manifest.title] = titles[id][language];
        memory[transcript(english)] = transcript(local);
        memory[manifest.description] = description(id, language, local[0]);
        memory[manifest.alt] = local[0];
    }
    if (check) continue;
    manifest.captions.languages = Object.keys(manifest.captionTracks);
    manifest.bytes.captionTracks = Object.fromEntries(Object.entries(manifest.captionTracks).map(([lang, name]) => [lang, statSync(join(folder, name)).size]));
    write(manifestFile, manifest);
}
// Only a complete build replaces the shared translation fragments.
if (!check && !argument('film')) {
    for (const language of languages) {
        write(join(resources, 'Data/Translations/desiderio', language + '.d', 'short-films.json'), {
            language, source: 'en', site: 'desiderio', strings: memories[language],
        });
    }
}
console.log(selected.length + ' films checked in English, German, Hungarian and Chinese.');
