/** Build after voice.py and record.mjs. See ../README.md. */
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { homedir } from 'node:os';
import { join } from 'node:path';
import { bedFile } from '../lib/music.mjs';
import { mixDesign } from '../lib/sound.mjs';

const id = 'theme-editor';
const slug = '/desiderio/' + id;
const work = join(homedir(), '.cache/lab-films/footage', id + '-long');
const fixture = join(import.meta.dirname, '../../../Resources/Private/Fixtures/Films', id);
const json = name => JSON.parse(readFileSync(join(import.meta.dirname, name), 'utf8'));
const parts = [50, 80, 82];
const duration = parts.reduce((sum, seconds) => sum + seconds, 0) * 1000;
const movie = join(work, 'film.mp4');
const picture = join(work, 'screen.mp4');
const length = file => Math.round(Number(execFileSync('ffprobe', ['-v', 'error', '-show_entries',
    'format=duration', '-of', 'csv=p=0', file])) * 1000);
const lines = json('lines.json').map(([at, text], index) => {
    const file = join(work, index + '.wav');
    return { at, file, text, duration: length(file) };
});
if (!process.argv.includes('--captions')) {
    const args = process.argv.slice(2);
    if (args.length !== parts.length * 2) throw Error('Supply three recordings, each followed by its lead-in in seconds');
    const inputs = [];
    const filters = parts.map((seconds, i) => {
        const [file, offset] = args.slice(i * 2, i * 2 + 2);
        if (length(file) < (seconds + Number(offset)) * 1000) throw Error('Short recording: ' + file);
        inputs.push('-ss', offset, '-t', String(seconds + 0.2), '-i', file);
        return '[' + i + ':v]fps=30,scale=1920:1080:flags=lanczos:out_color_matrix=bt709:out_range=tv,' +
            'format=yuv420p,setsar=1,trim=duration=' + seconds + ',setpts=PTS-STARTPTS[v' + i + ']';
    });
    // Repeat the None / Large comparison in a close view of the same two card edges.
    filters.push('[v1]split[page][cards]',
        '[cards]crop=960:540:28:482,scale=1920:1080:flags=lanczos[detail]',
        "[page][detail]overlay=0:0:enable='between(t,49.5,56.6)'[compare]",
        '[v0][compare][v2]concat=n=3:v=1:a=0[video]');
    execFileSync('ffmpeg', ['-loglevel', 'error', '-y', ...inputs, '-an',
        '-filter_complex', filters.join(';'), '-map', '[video]',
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
const header = 'Try all 16 theme settings';
writeFileSync(manifest, JSON.stringify({
    id, slug, placements: [{ slug }], title: header, header,
    description: '<p><a href="#theme-editor">Open the theme editor</a> and choose Ember. Hover over Design system at the top to see your menu and accent together. On a touch screen, close the editor first.</p><p>Save a copy, then open <a href="{{page:pricing}}">Pricing</a>. Switch Shadow from None to Large and look below the plan cards. Tab to a button to check the focus ring. Compare all 15 base designs on <a href="{{page:desiderio/themes}}">Themes</a>.</p>',
    mp4, poster, vtt, duration: duration / 1000, width: 1920, height: 1080, fps: 30, sound: true,
    alt: 'The Design system menu beside the theme editor, with Navigation highlighted in orange',
    transcript: lines.map(({ at, text }) => ({ at: time(at).slice(4, 8), text })),
    captions: { language: 'en', label: 'English', burnedIn: false, cueLines: lines.map((_, i) => i),
        languages: Object.keys(tracks) },
    bytes: { mp4: size(mp4), poster: size(poster), vtt: size(vtt),
        captionTracks: Object.fromEntries(Object.entries(captionTracks).map(([lang, track]) => [lang, size(track)])) },
    generator: 'packages/site_package/Build/Film/theme-editor/build.mjs', voice: 'Kokoro bm_george', captionTracks,
}, null, 2) + '\n');
