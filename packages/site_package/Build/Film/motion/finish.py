"""Apply the approved Remotion cues to the original masters exactly once."""
import argparse
import concurrent.futures
import hashlib
import json
from pathlib import Path
import subprocess

HERE = Path(__file__).resolve().parent
LAB = HERE.parents[4]
RES = LAB / 'packages/site_package/Resources'
FIX = RES / 'Private/Fixtures'
OUT = HERE / 'out'
BASE = '046d13372c830f32d6b2506f9c5cebd0370cf885'
# Films rendered after BASE, or reframed with --refresh-picture since, have no master in Git. Their first
# render is kept here before the first publish, as <id>/<file name of that render>. After a new render of
# such a film, delete its folder.
MASTERS = Path.home() / '.cache/lab-films/motion-masters'
NEW = {'visual-editor-news', 'home', 'newsletter', 'events', 'glossary', 'addresses', 'jobs', 'downloads', 'members',
       'powermail-studio',
       'innesto-demo', 'technical-features', 'civilization-atlas',
       'news', 'blog', 'workos', 't3-ops', 'x402', 'jev', 'agentation', 'agent-nexus', 'llms-txt', 'mcp-server',
       'nr-llm-manual', 'nr-vault', 'sg-apicore', 'skillflow', 'skillspector', 'typo3-abilities',
       'lab-overview', 'content-types', 'content-types-content-editorial', 'content-types-data-dashboards',
       'content-types-features-benefits', 'content-types-footers-utility-areas', 'content-types-hero-landing-intros',
       'content-types-leads-conversion', 'content-types-navigation-wayfinding', 'content-types-people-team',
       'content-types-plans-pricing', 'content-types-trust-social-proof'}
TEMPLATES = 'templates-film-a3dd8342.mp4'


def command(*args):
    return subprocess.check_output(args)


def original(key):
    # The source commit keeps the unmodified masters without duplicating
    # hundreds of MB in every checkout. Never encode a previous export.
    if key == 'templates':
        return LAB / 'vendor/webconsulting/webcon-templates/Resources/Private/Fixtures/Overview/film' / TEMPLATES
    if key.startswith('tour-'):
        path = RES / 'Public/Walkthroughs' / (key[5:] + '.mp4')
    else:
        directory = FIX / 'Films' / key
        if key == 'usability-slogans':
            directory /= 'long'
        if key in NEW:
            return directory / json.loads((directory / 'film.json').read_text())['mp4']
        manifest = (directory / 'film.json').relative_to(LAB)
        path = directory / json.loads(command('git', 'show', BASE + ':' + str(manifest)))['mp4']
    return path


def kept(key):
    """The untouched render of a film that is newer than BASE: kept once, before its first publish."""
    folder = MASTERS / key
    found = sorted(folder.glob('*.mp4')) if folder.is_dir() else []
    if found:
        return found[0]
    current = original(key)
    folder.mkdir(parents=True, exist_ok=True)
    (folder / current.name).write_bytes(current.read_bytes())
    return folder / current.name


def soundtrack(key):
    # Re-apply motion to the untouched picture but retain the latest approved narration.
    path = original(key)
    if key == 'templates' or key.startswith('tour-'):
        return path
    return path.with_name(json.loads(path.with_name('film.json').read_text())['mp4'])


def probe(path):
    return json.loads(command('ffprobe', '-v', 'error', '-select_streams', 'v:0',
                              '-show_entries', 'stream=width,height,r_frame_rate,nb_frames',
                              '-of', 'json', path))['streams'][0]


def audio(path):
    return command('ffmpeg', '-v', 'error', '-i', path, '-map', '0:a?', '-vn', '-c', 'copy',
                   '-f', 'hash', '-hash', 'sha256', '-') if command(
        'ffprobe', '-v', 'error', '-select_streams', 'a', '-show_entries',
        'stream=index', '-of', 'csv=p=0', path).strip() else None


def render(key):
    path = original(key)
    master = OUT / ('source-' + key + '.mp4')
    if key == 'templates':
        master = path
    elif key in NEW:
        master.write_bytes(kept(key).read_bytes())
    else:
        master.write_bytes(command('git', 'show', BASE + ':' + str(path.relative_to(LAB))))
    video = probe(master)
    fps, den = map(int, video['r_frame_rate'].split('/'))
    assert den == 1
    total = int(video['nb_frames'])
    talk = key == 'usability-slogans'
    width, height = (720, 340) if talk else (video['width'], video['height'])
    cues = [(i, c) for i, c in enumerate(reel) if c['id'] == key]
    source = master
    if key == 'image-workbench':
        # The capture switches between limited and full range after the
        # opening. Normalise before overlay so FFmpeg cannot reset the clock.
        source = OUT / 'workbench-limited.mp4'
        command('ffmpeg', '-nostdin', '-v', 'error', '-xerror', '-y', '-i', master,
                '-vf', 'scale=out_range=tv,format=yuv420p', '-c:v', 'libx264', '-qp', '0',
                '-preset', 'ultrafast', '-threads', '3', '-c:a', 'copy', source)
        assert probe(source) == video
    args = ['ffmpeg', '-nostdin', '-v', 'error', '-xerror', '-y', '-threads', '2', '-i', source]
    filters = ['[0:v]settb=1/'+str(fps)+',setpts=N[v0]']
    for j, (i, c) in enumerate(cues):
        args.extend(['-ss', str(i * c['frames'] / 30), '-threads', '1', '-t', str(c['frames'] / 30), '-i', OUT/'reel.mp4'])
        start, end = [round(c[k] * fps / 1000) for k in ('from', 'to')]
        if abs(end-total) < 3:
            end = total
        assert 0 <= start < end <= total, (key, end, total)
        following = j+1<len(cues) and cues[j+1][1]['from']==c['to']
        length = end-start
        # The previous graphic stays opaque behind a dissolving title.
        # This prevents the obsolete page flashing through between prices.
        hold = 9 if following else 0
        layer = (f'[{j+1}:v]fps={fps},scale={width}:{height}:flags=lanczos,setsar=1,'
                 f'format=yuva420p,tpad=stop_mode=clone:stop={length+hold},'
                 f'trim=end_frame={length+hold},settb=1/{fps},setpts=N')
        if start:
            layer += ',fade=in:s=0:n=7:alpha=1'
        if not following and end < total and not talk:
            layer += f',fade=out:s={length-9}:n=9:alpha=1'
        filters.append(layer + f',setpts=PTS+{start}[card{j}]')
        filters.append(f"[v{j}][card{j}]overlay=y={858 if talk else 0}:eof_action=pass:"
                       f"enable='between(n,{start},{end+hold-1})'[v{j+1}]")
    movie = OUT / (key + '.mp4')
    voice = soundtrack(key)
    if probe(voice) != video:
        raise ValueError(f'The cut has changed for {key}. Check the motion timings first.')
    command(*args, '-i', voice, '-filter_complex_threads', '2', '-filter_complex', ';'.join(filters),
            '-map', f'[v{len(cues)}]', '-map', f'{len(cues)+1}:a?', '-c:a', 'copy', '-c:v', 'libx264',
            '-crf', '24', '-preset', 'fast', '-threads', '4', '-pix_fmt', 'yuv420p',
            '-movflags', '+faststart', movie)
    assert probe(movie)==video and audio(voice)==audio(movie), key
    print(key, total, 'frames OK', flush=True)


def publish(key):
    path = original(key)
    movie = OUT / (key + '.mp4')
    data = movie.read_bytes()
    digest = hashlib.sha256(data).hexdigest()[:8]
    if key == 'templates':
        (FIX / 'templates-motion.mp4').write_bytes(data)
    elif key.startswith('tour-'):
        path.write_bytes(data)
    else:
        manifest = path.with_name('film.json')
        text = manifest.read_text()
        meta = json.loads(text)
        current = path.with_name(meta['mp4'])
        previous = meta['bytes']['mp4']
        text = text.replace(f'"mp4": {previous},', f'"mp4": {len(data)},')
        target = path.with_name(path.stem.rsplit('-', 1)[0] + '-' + digest + '.mp4')
        target.write_bytes(data)
        manifest.write_text(text.replace('"'+current.name+'"', '"'+target.name+'"'))
        if target != current:
            current.unlink()


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('ids', nargs='*')
    parser.add_argument('--publish', action='store_true', help='Install the reviewed exports')
    options = parser.parse_args()
    reel = json.loads((HERE / 'src/reel.json').read_text())
    assert int(probe(OUT / 'reel.mp4')['nb_frames']) == sum(c['frames'] for c in reel)
    keys = list(dict.fromkeys(c['id'] for c in reel))
    assert set(options.ids).issubset(keys)
    if options.publish:
        for key in options.ids or keys:
            master = original(key) if key == 'templates' else OUT / ('source-' + key + '.mp4')
            movie = OUT / (key + '.mp4')
            if not movie.is_file() or probe(movie) != probe(master) or audio(movie) != audio(soundtrack(key)):
                raise ValueError(f'Export failed validation: {key}')
    with concurrent.futures.ThreadPoolExecutor(3) as pool:
        list(pool.map(publish if options.publish else render, options.ids or keys))
