/** Build after voice.py and capture.js. See ../README.md. */
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { homedir } from 'node:os';
import { join } from 'node:path';
import { bedFile } from '../lib/music.mjs';
import { mixDesign } from '../lib/sound.mjs';

const id = 'theme-editor';
const slug = '/desiderio/' + id;
const work = join(homedir(), '.cache/lab-films/footage', id);
const fixture = join(import.meta.dirname, '../../../Resources/Private/Fixtures/Films', id);
const json = name => JSON.parse(readFileSync(join(import.meta.dirname, name), 'utf8'));
const duration = 73500;
const movie = join(work, 'film.mp4');
const picture = join(work, 'screen.mp4');
const length = file => Math.round(Number(execFileSync('ffprobe', ['-v', 'error', '-show_entries',
    'format=duration', '-of', 'csv=p=0', file])) * 1000);
const lines = json('lines.json').map(([at, text], index) => {
    const file = join(work, index + '.wav');
    return { at, file, text, duration: length(file) };
});
if (!process.argv.includes('--captions')) {
    const [raw, offset] = process.argv.slice(2);
    if (!raw || !offset) throw Error('Supply recording path and lead-in in seconds');
    execFileSync('ffmpeg', ['-loglevel', 'error', '-y', '-ss', offset, '-i', raw, '-an', '-t', String(duration / 1000),
        '-vf', 'fps=30,scale=1920:1080:flags=lanczos:out_color_matrix=bt709:out_range=tv,format=yuv420p',
        '-colorspace', 'bt709', '-color_primaries', 'bt709', '-color_trc', 'bt709', '-color_range', 'tv',
        '-c:v', 'libx264', '-preset', 'fast', '-crf', '16', picture]);
    if (Math.abs(length(picture) - duration) > 40) throw Error('Recording ends too soon');
    console.log(mixDesign({ lines, duration, music: bedFile(work, 'bright', duration),
        picture, out: movie, work: join(work, 'mix') }));
}
mkdirSync(fixture, { recursive: true });
function publish(data, suffix) {
    const hash = createHash('sha256').update(data).digest('hex').slice(0, 8);
    const name = id + '-' + hash + '.' + suffix;
    writeFileSync(join(fixture, name), data);
    return name;
}
const mp4 = publish(readFileSync(movie), 'mp4');
const manifest = join(fixture, 'film.json');
const poster = existsSync(manifest) ? JSON.parse(readFileSync(manifest)).poster : id + '-poster-00000000.webp';
if (!existsSync(join(fixture, poster))) writeFileSync(join(fixture, poster), '');
const tracks = { en: lines.map(l => l.text), ...json('captions.json') };
const time = ms => new Date(ms).toISOString().slice(11, 23);
const captionTracks = {};
for (const [lang, text] of Object.entries(tracks)) {
    if (text.length !== lines.length) throw Error('Check caption count for ' + lang);
    const cues = lines.map((line, i) => {
        const end = Math.min(line.at + line.duration + 680, (lines[i + 1]?.at ?? duration) - 100);
        return time(line.at) + ' --> ' + time(end) + '\n' + text[i];
    });
    captionTracks[lang] = publish('WEBVTT\n\n' + cues.join('\n\n') + '\n', lang + '.vtt');
}
const size = name => statSync(join(fixture, name)).size;
const vtt = captionTracks.en;
const header = 'Watch the menu change as you edit';
writeFileSync(manifest, JSON.stringify({
    id, slug, placements: [{ slug }], title: header, header,
    description: '<p><a href="#theme-editor">Open the theme editor</a> and try a new look. Hover over Desiderio at the top to see your changes in the navigation. On a touch screen, close the editor first.</p><p>Start from any of the 15 designs on the <a href="{{page:themes}}">Themes</a> page. Save a copy in this browser or download the settings for TYPO3.</p>',
    mp4, poster, vtt, duration: duration / 1000, width: 1920, height: 1080, fps: 30, sound: true,
    alt: 'The Desiderio navigation beside the theme editor, with Themes highlighted in orange',
    transcript: lines.map(({ at, text }) => ({ at: time(at).slice(4, 8), text })),
    captions: { language: 'en', label: 'English', burnedIn: false, cueLines: lines.map((_, i) => i),
        languages: Object.keys(tracks) },
    bytes: { mp4: size(mp4), poster: size(poster), vtt: size(vtt),
        captionTracks: Object.fromEntries(Object.entries(captionTracks).map(([lang, track]) => [lang, size(track)])) },
    generator: 'packages/site_package/Build/Film/theme-editor/build.mjs', voice: 'Kokoro bm_george', captionTracks,
}, null, 2) + '\n');
