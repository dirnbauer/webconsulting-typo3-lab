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
const components = 'https://github.com/dirnbauer/desiderio/tree/main/Resources/Private/Components';
const blocks = 'https://github.com/dirnbauer/desiderio/tree/main/ContentBlocks/ContentElements';
const theo = '<a href="https://www.youtube.com/watch?v=oPZLPUtmROo&amp;t=2090s" lang="en">Did AI Kill React Native? (34:50)</a>';
const homeIntro = {
    en: `Hundreds of pages across several sites and languages? That’s where we use Desiderio. TYPO3 has been refining the same idea for decades. The browser asks for a page and PHP sends back HTML.</p><p>Editors enter content in fields defined by <a href="${blocks}">Content Blocks</a>. Our <a href="${components}">Fluid components</a> render on the server. You never have to decide which part of a component runs in the browser.</p><p>When visitors arrive together, StaticFileCache serves the saved HTML without running PHP for each request. With ten parallel connections, our local test served 12,972 copies of the homepage per second, compared with 65 through uncached PHP. That’s about 200 times the throughput. The 300× figure in the film refers to response time in a separate test with one connection.</p><p>Theo makes a similar case for keeping internal tools simple with Rails in ${theo}.`,
    de: `Hunderte Seiten, mehrere Websites, viele Sprachen? Dann setzen wir auf Desiderio. TYPO3 entwickelt seit Jahrzehnten ein einfaches Prinzip weiter. Der Browser fragt eine Seite an, PHP liefert fertiges HTML.</p><p>Die Redaktion füllt die Felder aus, die wir mit <a href="${blocks}">Content Blocks</a> definieren. Unsere <a href="${components}">Fluid-Komponenten</a> laufen auf dem Server. Wir müssen den Code dafür also nicht zwischen Browser und Server aufteilen.</p><p>Wenn viele Besucher gleichzeitig kommen, liefert StaticFileCache das gespeicherte HTML direkt aus. PHP muss die Seite nicht für jeden Aufruf neu erzeugen. Mit zehn parallelen Verbindungen lieferte unser lokaler Testserver die Startseite 12.972-mal pro Sekunde aus, über PHP ohne Cache 65-mal. Das entspricht rund 200-mal so vielen Seiten pro Sekunde. Die 300× im Film beziehen sich auf die Antwortzeit in einem separaten Test mit einer Verbindung.</p><p>Wann für ein internes Tool eine einfache Rails-Anwendung reicht, erklärt Theo in ${theo}.`,
    hu: `Több száz oldal, több webhely, sok nyelv? Ilyenkor a Desideriót választjuk. A TYPO3 évtizedek óta egy egyszerű elvet fejleszt tovább. A böngésző lekéri az oldalt, a PHP kész HTML-t küld vissza.</p><p>A szerkesztők a <a href="${blocks}">Content Blocks</a> segítségével meghatározott mezőket töltik ki. A <a href="${components}">Fluid-komponensek</a> a szerveren futnak, így a kódot nem kell megosztani a böngésző és a szerver között.</p><p>Ha egyszerre sok látogató érkezik, a StaticFileCache a mentett HTML-t küldi el, így a PHP-nak nem kell minden kérésnél újra előállítania az oldalt. Tíz párhuzamos kapcsolattal a helyi tesztben másodpercenként 12 972 alkalommal szolgáltuk ki a főoldalt, gyorsítótár nélkül PHP-val 65 alkalommal. Ez közel 200-szoros áteresztőképesség. A filmben említett 300-szoros gyorsulás egy külön, egyetlen kapcsolattal végzett válaszidőmérés eredménye.</p><p>Mikor elég egy egyszerű Rails-alkalmazás egy belső eszközhöz? Erről beszél Theo ebben a videóban: ${theo}.`,
    zh: `数百个页面、多个网站、多种语言？这正是我们选择 Desiderio 的时候。几十年来，TYPO3 一直在完善一个简单的流程。浏览器请求页面，PHP 返回完整的 HTML。</p><p>编辑填写由 <a href="${blocks}">Content Blocks</a> 定义的字段。<a href="${components}">Fluid 组件</a>在服务器上渲染，无需在浏览器与服务器之间拆分组件代码。</p><p>大量访客同时访问时，StaticFileCache 直接返回已保存的 HTML，无需 PHP 为每次请求重新生成页面。在使用 10 个并发连接的本地测试中，StaticFileCache 每秒返回首页 12,972 次，而未使用缓存的 PHP 每秒返回 65 次，吞吐量约为原来的 200 倍。视频中的 300 倍指的是另一次单连接测试中的响应速度。</p><p>什么时候一个简单的 Rails 应用就能满足内部工具的需求？请看 Theo 的视频 ${theo}。`,
};
const description = (id, language, first) => id === 'home' ? '<p>' + homeIntro[language] + '</p>' : paragraph(first);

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
            memory[manifest.header] = language === 'zh' ? 'TYPO3 实验室' : 'TYPO3 Lab';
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
