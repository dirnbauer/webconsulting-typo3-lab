"""Build the practice heroes and film fixtures from the repository root."""
import argparse
import hashlib
import html
import json
from pathlib import Path
import re
import subprocess
from tempfile import TemporaryDirectory

from PIL import Image, ImageDraw, ImageFont, ImageOps

HERE = Path(__file__).resolve().parent
PACKAGE = HERE.parents[2]
ROOT = PACKAGE.parents[1]
HERO = PACKAGE / 'Resources/Public/Images/DeveloperTools'
FIXTURES = PACKAGE / 'Resources/Private/Fixtures/Films'
DATA = PACKAGE / 'Resources/Private/Data'
BOCKI = ROOT.parent / 'torland/portal/public'
COMBSOL = ROOT.parent / 'combsol/packages/site_package/Resources/Public/Videos/Animation/burner-variant11-explode-turn.mp4'
LANGS = ('en', 'de', 'zh', 'hu')
SIZE = (1440, 810)
INK = '#101b2c'
PAPER = '#eef5fc'
MUTED = '#9eb6cc'
ACCENT = '#62e7d2'
KEYS = ('saferinternet', 'combsol', 'torlander', 'publicsites', 'factories', 'devin', 'updates')


def run(*args):
    subprocess.run(args, check=True)


def ff(*args):
    run('ffmpeg', '-hide_banner', '-loglevel', 'error', '-y', *args)


def font(size, bold=False):
    return ImageFont.truetype('/System/Library/Fonts/Supplemental/Arial'
                              + (' Bold' if bold else '') + '.ttf', size)


def cover(path, size, centering=(.5, .5)):
    with Image.open(path) as image:
        return ImageOps.fit(image.convert('RGB'), size, centering=centering)


def canvas():
    image = Image.new('RGB', SIZE, INK)
    draw = ImageDraw.Draw(image)
    for x in range(0, SIZE[0], 48):
        for y in range(0, SIZE[1], 48):
            draw.ellipse((x, y, x + 2, y + 2), fill='#32485b')
    return image, draw


def heroes(tmp):
    HERO.mkdir(parents=True, exist_ok=True)
    still = tmp / 'burner.png'
    ff('-ss', '3', '-i', COMBSOL, '-frames:v', '1', still)
    sources = {
        'saferinternet': HERE / 'saferinternet.png',
        'guetezeichen': HERE / 'guetezeichen.png',
        'combsol': still,
        'torlander': BOCKI / 'foto/bocki.png',
    }
    for key, source in sources.items():
        cover(source, SIZE, (.5, .38)).save(HERO / f'{key}.webp', quality=89)

    image, draw = canvas()
    geometry = json.loads((HERE / 'austria.geojson').read_text())['features'][0]['geometry']
    coordinates = geometry['coordinates'][0]
    points = [(170 + (lon - 9.5) * 112, 610 - (lat - 46.3) * 168)
              for lon, lat in coordinates]
    draw.polygon(points, fill='#214e67', outline=ACCENT, width=5)
    for lon, lat, name in [(16.37, 48.21, 'Wien'), (13.05, 47.8, 'Salzburg'),
                           (11.4, 47.26, 'Innsbruck'), (15.44, 47.07, 'Graz')]:
        x, y = 170 + (lon - 9.5) * 112, 610 - (lat - 46.3) * 168
        draw.ellipse((x-8, y-8, x+8, y+8), fill=ACCENT)
        draw.text((x+14, y+8), name, font=font(23), fill=PAPER)
    draw.text((165, 86), 'Österreich', font=font(54, True), fill=PAPER)
    image.save(HERO / 'publicsites.webp', quality=89)

    image, draw = canvas()
    draw.text((94, 132), 'Fluid template fix', font=font(64, True), fill=PAPER)
    for index, (label, detail) in enumerate([
        ('Task', 'Empty link'), ('Code', 'Guard the link'),
        ('Tests', 'Render both cases'), ('Approval', 'Review the diff'),
    ]):
        x = 94 + index * 320
        draw.rounded_rectangle((x, 330, x+292, 568), 24, fill='#203850', outline='#46667c', width=2)
        draw.text((x+22, 370), f'0{index+1}', font=font(27, True), fill=ACCENT)
        draw.text((x+22, 421), label, font=font(41, True), fill=PAPER)
        draw.text((x+22, 492), detail, font=font(24), fill=MUTED)
        if index < 3:
            draw.line((x+292, 449, x+320, 449), fill=ACCENT, width=4)
    image.save(HERO / 'factories.webp', quality=89)

    image, draw = canvas()
    draw.rounded_rectangle((92, 110, 1348, 705), 24, fill='#172c42', outline='#46667c', width=2)
    draw.text((140, 153), 'Guard empty links in the teaser', font=font(54, True), fill=PAPER)
    draw.text((140, 239), 'Pull request  /  Files changed', font=font(28), fill=MUTED)
    for y, line, background, color in [
        (326, '-  <f:link.typolink parameter="{link}">…</f:link.typolink>', '#472e40', '#ffc2cc'),
        (385, '+  <f:if condition="{link}">', '#1d474c', ACCENT),
        (444, '+    <f:link.typolink parameter="{link}">…</f:link.typolink>', '#1d474c', ACCENT),
        (503, '+  </f:if>', '#1d474c', ACCENT),
    ]:
        draw.rectangle((126, y, 1314, y+58), fill=background)
        draw.text((143, y+11), line, font=font(29), fill=color)
    draw.text((143, 618), 'Checks passed   ·   Human review requested', font=font(28, True), fill=PAPER)
    image.save(HERO / 'devin.webp', quality=89)

    image, draw = canvas()
    for i, (key, title) in enumerate([
        ('saferinternet', 'Saferinternet.at'), ('guetezeichen', 'Gütezeichen Österreich'), ('combsol', 'Combustion Solutions')
    ]):
        x = 40 + i * 460
        draw.rounded_rectangle((x, 132, x+440, 673), 22, fill='#203850')
        image.paste(cover(HERO / f'{key}.webp', (420, 400), (.32, .32)), (x+10, 151))
        draw.text((x+24, 589), title, font=font(30, True), fill=PAPER)
    image.save(HERO / 'updates.webp', quality=89)


def probe(path):
    result = subprocess.check_output(['ffprobe', '-v', 'error', '-show_streams',
                                      '-show_format', '-of', 'json', path])
    return json.loads(result)


def stamp(seconds):
    millis = round(seconds * 1000)
    minutes, millis = divmod(millis, 60000)
    seconds, millis = divmod(millis, 1000)
    return f'00:{minutes:02}:{seconds:02}.{millis:03}'


def timed_line(at, text):
    minutes, seconds = at.split(':')[1:]
    return {'at': f'{int(minutes)}:{seconds[:2]}', 'text': ' '.join(text.splitlines())}


def draw_title(draw, title, x, y, width, size):
    face = font(size, True)
    line = ''
    for word in title.split():
        trial = f'{line} {word}'.strip()
        if line and draw.textlength(trial, font=face) > width:
            draw.text((x, y), line, font=face, fill=PAPER)
            y += size + 8
            line = word
        else:
            line = trial
    draw.text((x, y), line, font=face, fill=PAPER)


def plate(title, key, label=None, number=0, total=1):
    image, draw = canvas()
    draw.line((70, 90, 177, 90), fill=ACCENT, width=5)
    draw.text((70, 111), 'WEBCONSULTING LAB', font=font(24, True), fill=ACCENT)
    draw_title(draw, title, 70, 209, 525, 66)
    if label:
        draw_title(draw, label, 70, 470, 520, 36)
        for index in range(total):
            x = 70 + index * 64
            draw.rectangle((x, 672, x+48, 678), fill=ACCENT if index == number else MUTED)
    portrait = key == 'torlander'
    art_size = (560, 630) if portrait else (760, 500)
    xy = (775, 90) if portrait else (610, 147)
    draw.rounded_rectangle((xy[0]-3, xy[1]-3, xy[0]+art_size[0]+3, xy[1]+art_size[1]+3),
                           12, fill='#45657a')
    image.paste(cover(HERO / f'{key}.webp', art_size, (.43, .22)), xy)
    return image


def scenes_for(key):
    source = (HERE / 'scenes.txt').read_text()
    block = dict(re.findall(r'^\[(\w+)\]\n([^\[]+)', source, re.M))[key].strip().splitlines()
    if key == 'torlander':
        return [line.split('|') for line in block]
    assert len(block) % 5 == 0
    return [block[index:index+5] for index in range(0, len(block), 5)]


def bocki(tmp, translations):
    source = BOCKI / 'film/bocki.mp4'
    video = tmp / 'film.mp4'
    ff('-i', source, '-vf', 'scale=720:-2,fps=30', '-c:v', 'libx264', '-crf', '22',
       '-pix_fmt', 'yuv420p', '-c:a', 'copy', '-movflags', '+faststart', video)
    german = (BOCKI / 'film/bocki.vtt').read_text()
    cues = re.findall(r'^(\d\d:[\d:.]+) --> (\d\d:[\d:.]+)\n(.+?)(?=\n\n|\Z)',
                      german.strip(), re.M | re.S)
    assert len(cues) == len(translations)
    rows = [(start, end, [en, de, zh, hu])
            for (start, end, de), (en, zh, hu) in zip(cues, translations)]
    return video, rows, german


def narrated(tmp, title, scenes):
    time = 0
    clips = []
    rows = []
    for index, (visual, *lines) in enumerate(scenes):
        label, key = visual.split('|')
        voice = tmp / f'{index}.aiff'
        still = tmp / f'{index}.png'
        clip = tmp / f'{index}.mp4'
        run('say', '-v', 'Samantha', '-r', '174', '-o', voice, lines[0])
        duration = float(probe(voice)['format']['duration'])
        frames = int((duration + 0.9) * 30 + .5)
        length = frames / 30
        plate(title, key, label, index, len(scenes)).save(still)
        args = ['-i', still]
        motion = ("[0:v]scale=2880:1620,zoompan=z='1+0.00032*on':"
                  "x='iw/2-iw/zoom/2':y='ih/2-ih/zoom/2':d="
                  f'{frames}:s=1440x810:fps=30,setsar=1')
        if key == 'combsol' and index == 0:
            args += ['-stream_loop', '-1', '-i', COMBSOL]
            motion += '[base];[1:v]scale=760:500:force_original_aspect_ratio=decrease,'
            motion += 'pad=760:500:(ow-iw)/2:(oh-ih)/2,setsar=1[burner];[base][burner]overlay=610:147'
        args += ['-i', voice]
        ff(*args, '-filter_complex', motion + '[v]', '-map', '[v]', '-map', '2:a' if len(args) > 4 else '1:a',
           '-af', 'adelay=300,apad', '-t', f'{length:.6f}', '-r', '30',
           '-c:v', 'libx264', '-preset', 'fast', '-crf', '20', '-pix_fmt', 'yuv420p',
           '-c:a', 'aac', '-b:a', '128k', clip)
        clips.append(clip)
        rows.append((stamp(time + .3), stamp(time + duration + .35), lines))
        time += length

    listing = tmp / 'clips.txt'
    listing.write_text(''.join(f"file '{clip.name}'\n" for clip in clips))
    video = tmp / 'film.mp4'
    ff('-f', 'concat', '-safe', '0', '-i', listing, '-c', 'copy', '-movflags', '+faststart', video)
    return video, rows, None


def write_json(path, value):
    path.write_text(json.dumps(value, ensure_ascii=False, indent=2) + '\n')


def hashed_asset(directory, key, suffix, data):
    digest = hashlib.sha256(data).hexdigest()[:12]
    name = f'{key}-{digest}{suffix}'
    (directory / name).write_bytes(data)
    return name


def build_film(key, tmp, strings):
    import yaml

    page_path = next(path for path in (DATA / 'Content').glob('*/*.yaml')
                     if path.read_text().startswith(f'key: {key}\n'))
    page = yaml.safe_load(page_path.read_text())
    hero = next(block for block in page['blocks'] if block['id'] == 'hero')
    assert hero['image']['file'] == f'{key}.webp'
    title = hero['header']
    description = {lang: f'<p>{html.escape(page["description"][lang], quote=False)}</p>'
                   for lang in LANGS}
    alt = hero['image']['alt']
    folder = FIXTURES / key
    folder.mkdir(parents=True, exist_ok=True)
    scenes = scenes_for(key)
    video, rows, german = bocki(tmp, scenes) if key == 'torlander' else narrated(tmp, title['en'], scenes)
    poster = tmp / 'poster.webp'
    plate(title['en'], key).save(poster, quality=91)
    media_files = {}
    transcripts = {}
    for index, lang in enumerate(LANGS):
        vtt = 'WEBVTT\n\n' + '\n\n'.join(f'{start} --> {end}\n{lines[index]}'
                                          for start, end, lines in rows) + '\n'
        if german is not None and lang == 'de':
            vtt = german
        media_files[lang] = hashed_asset(folder, key, f'.{lang}.vtt', vtt.encode())
        transcripts[lang] = [timed_line(start, lines[index]) for start, _, lines in rows]

    def transcript_html(lang):
        return ''.join(f'<p><strong>{line["at"]}</strong> {html.escape(line["text"], quote=False)}</p>'
                       for line in transcripts[lang])

    mp4 = hashed_asset(folder, key, '.mp4', video.read_bytes())
    poster_name = hashed_asset(folder, key, '.webp', poster.read_bytes())
    metadata = probe(video)
    picture = next(stream for stream in metadata['streams'] if stream['codec_type'] == 'video')
    assert any(stream['codec_type'] == 'audio' for stream in metadata['streams'])
    numerator, denominator = map(int, picture['r_frame_rate'].split('/'))
    original = 'de' if key == 'torlander' else 'en'
    # Sitewide source strings are English, including the primary transcript.
    film = dict(id=key, slug=page['slug'], title=title['en'], header=title['en'],
                description=description['en'], alt=alt['en'], mp4=mp4, poster=poster_name,
                vtt=media_files['en'], captionTracks=media_files, sound=True,
                width=picture['width'], height=picture['height'], fps=numerator / denominator,
                duration=float(metadata['format']['duration']), transcript=transcripts['en'],
                captions=dict(language=original, label='Deutsch' if original == 'de' else 'English',
                              burnedIn=False, languages=list(LANGS)),
                generator=str((HERE / 'build.py').relative_to(ROOT)))
    film['bytes'] = {field: (folder / film[field]).stat().st_size for field in ('mp4', 'poster', 'vtt')}
    film['bytes']['captionTracks'] = {lang: (folder / name).stat().st_size for lang, name in media_files.items()}
    manifest = folder / 'film.json'
    if manifest.exists():
        previous = json.loads(manifest.read_text())
        previous_assets = {previous[field] for field in ('mp4', 'poster', 'vtt')}
        previous_assets.update(previous['captionTracks'].values())
        for name in previous_assets - {mp4, poster_name, *media_files.values()}:
            (folder / name).unlink(missing_ok=True)
    write_json(manifest, film)
    for lang in LANGS[1:]:
        strings[lang].update({
            title['en']: title[lang], alt['en']: alt[lang],
            description['en']: description[lang],
            transcript_html('en'): transcript_html(lang),
        })


def main():
    import guetezeichen

    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--heroes-only', action='store_true')
    args = parser.parse_args()
    with TemporaryDirectory() as temporary:
        tmp = Path(temporary)
        heroes(tmp)
        guetezeichen.build(heroes_only=args.heroes_only)
        if args.heroes_only:
            return
        strings = {lang: {} for lang in LANGS[1:]}
        for key in KEYS:
            print(f'Building {key}', flush=True)
            build_film(key, tmp, strings)
        run('node', HERE.parent / 'posters.mjs', '--film=' + ','.join(KEYS))
        for lang, localized in strings.items():
            path = DATA / f'Translations/desiderio/{lang}.d/practice-films.json'
            write_json(path, dict(language=lang, source='en', site='desiderio', strings=localized))


if __name__ == '__main__':
    main()
