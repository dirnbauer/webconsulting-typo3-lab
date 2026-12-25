/** Convert the private 1440 × 840 recording into the lab renderer's 30 fps clips.
 * node footage/visual-editor-news/prepare.mjs /path/to/recordings
 */
import { execFileSync } from 'node:child_process';
import { mkdirSync, readdirSync, unlinkSync } from 'node:fs';
import { join } from 'node:path';
import { FOOTAGE, remember } from '../../lib/capture.mjs';

const directory = process.argv[2];
if (!directory) throw new Error('Supply the recording directory');
function prepare(name, source, x, y, w, speed = 1, start = 0, end = 10) {
    const key = 'visual-editor-news-' + name;
    const dest = join(FOOTAGE, key);
    mkdirSync(dest, { recursive: true });
    for (const file of readdirSync(dest).filter(f => /^\d{4}\.jpg$/.test(f))) unlinkSync(join(dest, file));
    const [width, height] = name === 'initial' ? [1920, 1080] : [1728, 843];
    const h = Math.round(w * height / width / 2) * 2;
    const filters = [
        ...(source.endsWith('.mp4') ? [`trim=start=${start}:end=${end}`, `setpts=(PTS-STARTPTS)/${speed}`, 'fps=30'] : []),
        `crop=${w}:${h}:${x}:${y}`, `scale=${width}:${height}:flags=lanczos`, 'setsar=1',
    ];
    execFileSync('ffmpeg', ['-nostdin', '-v', 'error', '-y', '-i', join(directory, source),
        '-vf', filters.join(','), '-q:v', '2', '-pix_fmt', 'yuvj444p', '-start_number', '0', join(dest, '%04d.jpg')]);
    const frames = readdirSync(dest).filter(f => f.endsWith('.jpg')).length;
    if (!frames) throw new Error('Empty clip ' + name);
    remember(key, { width, height, frames });
}
prepare('initial', 'initial.png', 0, 0, 1440);
prepare('tree', 'tree.png', 0, 76, 764);
prepare('filter', 'filter.png', 0, 76, 764);
prepare('browse', 'browse.mp4', 0, 80, 1280, 1.14);
prepare('headline', 'headline.mp4', 244, 282, 626, 1.22, 0.15);
prepare('save1', 'save1.mp4', 162, 80, 876, 1.1, 0.32);
prepare('open', 'open.mp4', 244, 282, 626, 1, 0, 3.4);
prepare('go', 'go.mp4', 244, 282, 626, 1, 0, 1.85);
prepare('lead', 'lead.mp4', 324, 302, 858, 1.07, 0, 6.12);
prepare('write', 'write.mp4', 326, 350, 890, 1.1);
prepare('bold', 'bold.mp4', 326, 350, 890);
prepare('save2', 'save2.mp4', 192, 80, 936, 0.9, 0, 2.85);
prepare('confirmed', 'saved.png', 314, 268, 1124);
prepare('result', 'result.png', 208, 144, 970);
