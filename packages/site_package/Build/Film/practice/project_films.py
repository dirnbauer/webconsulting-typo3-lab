"""Measure the new cut with the same voice, speed and pronunciation as the Lab homepage."""
import argparse
import hashlib
import html
import json
import os
from pathlib import Path
import runpy
import subprocess
from tempfile import TemporaryDirectory

import yaml

FILM = Path(__file__).resolve().parents[1]
RESOURCES = FILM.parents[1] / 'Resources'
DATA = RESOURCES / 'Private/Data'
PAGES = {'updates': '10-updates.yaml', 'saferinternet': '11-saferinternet.yaml',
         'guetezeichen': '12-guetezeichen.yaml', 'combsol': '13-combsol.yaml'}
CACHE = Path(os.environ.get('FILM_CACHE', Path.home() / '.cache/lab-films')).resolve()
BURNER = FILM.parents[4] / 'combsol/packages/site_package/Resources/Public/Videos/Animation/burner-variant11-explode-turn.mp4'
LANGUAGES = ('en', 'de', 'zh', 'hu')


def narrate(key, scenes):
    from kokoro_onnx import Kokoro
    import numpy as np
    import soundfile as sf

    audio = Path('remake') / key
    models = Path(os.environ.get('KOKORO_MODELS', CACHE / 'kokoro-v1.0'))
    speech = runpy.run_path(str(FILM / 'narrate-kokoro.py'))
    home = json.loads((FILM / 'audio/remake/home/narration.json').read_text())
    voice = home['voice'].removeprefix('Kokoro ')
    if not home['voice'].startswith('Kokoro ') or speech['TYPO3_IPA'] != home['delivery']['TYPO3']:
        raise ValueError('Check the homepage voice and TYPO3 pronunciation before recording.')
    model = Kokoro(str(models / 'kokoro-v1.0.onnx'), str(models / 'voices-v1.0.bin'))
    output = CACHE / 'audio' / audio
    output.mkdir(parents=True, exist_ok=True)
    lines = []
    for i, (visual, show, *_) in enumerate(scenes):
        chapter, shot = visual.split('|')
        # With British eSpeak, “ay” becomes /aɪ/. “eh tee” reads the Austrian domain as /eɪ tiː/.
        say = show.replace('TYPO3 14', 'TYPO3 fourteen').replace('Saferinternet.at', 'Safer Internet dot eh tee')
        ipa = speech['phonemes'](model.tokenizer, say)
        samples, rate = model.create(ipa, voice=voice, speed=1.08, is_phonemes=True)
        voiced = np.flatnonzero(abs(samples) > .007)
        if not len(voiced):
            raise ValueError(f'No speech in {key}, line {i + 1}')
        clip = samples[max(0, voiced[0] - 1400):voiced[-1] + 2400]
        filename = f'voice-{i+1:02}.wav'
        sf.write(output / filename, clip, rate)
        lines.append(dict(show=show, say=say, scene=i, chapter=chapter, shot=shot,
                          file=filename, duration=round(len(clip) * 1000 / rate)))
    path = FILM / 'audio' / audio / 'narration.json'
    path.parent.mkdir(parents=True, exist_ok=True)
    delivery = dict(language=home['delivery']['language'], speed=1.08, TYPO3=speech['TYPO3_IPA'])
    path.write_text(json.dumps(dict(voice=home['voice'], delivery=delivery, lines=lines),
                               ensure_ascii=False, indent=2) + '\n')


def burner_source():
    return Path(os.environ.get('COMBSOL_BURNER', BURNER)).resolve()


def prepare_burner(cache):
    """Supply the original Blender animation to the Lab player in its own frame catalogue."""
    source = burner_source()
    if not source.is_file():
        raise FileNotFoundError(f'Set COMBSOL_BURNER to the original burner-variant11-explode-turn.mp4. Tried {source}')
    frames = cache / 'footage/combsol-burner'
    frames.mkdir(parents=True)
    subprocess.run(['ffmpeg', '-v', 'error', '-i', source, '-an', '-vf', 'fps=30',
                    '-q:v', '1', '-start_number', '0', frames / '%04d.jpg'], check=True)
    count = len(list(frames.glob('*.jpg')))
    if count != 480:
        raise ValueError(f'Expected the 16-second animation, got {count} frames at 30 fps')
    catalog = {'combsol-burner': dict(width=1920, height=1080, frames=count, fps=30)}
    (frames.parent / 'footage.json').write_text(json.dumps(catalog))


def render(key, scenes, review):
    """Keep the original footage catalogue intact, including when rebuilding several films."""
    narrate(key, scenes)
    spec = 'guetezeichen.mjs' if key == 'guetezeichen' else 'projects.mjs'
    args = ['node', FILM / 'render-films.mjs', '--remake', f'--film={key}',
            '--spec=' + str(FILM / 'practice' / spec), '--crf=21']
    if review:
        args.append('--review')
    if key not in ('combsol', 'updates'):
        subprocess.run(args, check=True)
        return
    with TemporaryDirectory(dir=CACHE) as temporary:
        cache = Path(temporary)
        (cache / 'audio').symlink_to(CACHE / 'audio', target_is_directory=True)
        prepare_burner(cache)
        subprocess.run(args, env={**os.environ, 'FILM_CACHE': str(cache)}, check=True)


def localize(key, scenes):
    """Package the current cut without changing its audio or picture."""
    fixtures = RESOURCES / 'Private/Fixtures/Films' / key
    page = yaml.safe_load((DATA / 'Content/practice' / PAGES[key]).read_text())
    copy = page['film']
    copy['description'] = {lang: f'<p>{html.escape(text, quote=False)}</p>'
                           for lang, text in copy['description'].items()}
    manifest = fixtures / 'film.json'
    film = json.loads(manifest.read_text())
    if film['slug'] != page['slug'] or [line['text'] for line in film['transcript']] != [s[1] for s in scenes]:
        raise ValueError('The English narration changed. Rebuild the picture and sound first.')
    previous = set(film.get('captionTracks', {}).values())
    film.update({field: values['en'] for field, values in copy.items()})
    film['title'] = film['header']
    film['voice'] = json.loads((FILM / 'audio/remake' / key / 'narration.json').read_text())['voice']
    film['captionTracks'] = {'en': film['vtt']}
    cues = (fixtures / film['vtt']).read_text().strip().split('\n\n')[1:]
    timing = [block.splitlines()[1] for block in cues]
    translations = {}
    for index, lang in enumerate(LANGUAGES[1:], 2):
        lines = [scene[index].split('|') for scene in scenes]
        if [i for i, parts in enumerate(lines) for _ in parts] != film['captions']['cueLines']:
            raise ValueError(f'{key}: {lang} cue breaks do not match the narration')
        translations[lang] = [part for parts in lines for part in parts]
    # The shared wrapper balances two lines and accounts for double-width CJK characters.
    wrapped = subprocess.check_output(['node', '--input-type=module', '-e', """
        import { readFileSync } from 'node:fs';
        import { fits, wrapCaption } from './lib/captions.mjs';
        const translations = JSON.parse(readFileSync(0, 'utf8'));
        for (const [lang, texts] of Object.entries(translations)) {
            translations[lang] = texts.map(text => {
                if (!fits(text)) throw Error(lang + ': shorten ' + text);
                return wrapCaption(text);
            });
        }
        console.log(JSON.stringify(translations));
    """], cwd=FILM, input=json.dumps(translations).encode())
    for lang, blocks in json.loads(wrapped).items():
        vtt = 'WEBVTT\n\n' + '\n\n'.join('\n'.join([str(i+1), stamp, *lines])
                                         for i, (stamp, lines) in enumerate(zip(timing, blocks, strict=True))) + '\n'
        digest = hashlib.sha256(vtt.encode()).hexdigest()[:12]
        name = f'{key}-{digest}.{lang}.vtt'
        (fixtures / name).write_text(vtt)
        film['captionTracks'][lang] = name
    film['captions']['languages'] = list(LANGUAGES)
    film['bytes']['captionTracks'] = {lang: (fixtures / name).stat().st_size
                                     for lang, name in film['captionTracks'].items()}
    manifest.write_text(json.dumps(film, ensure_ascii=False, indent=2) + '\n')
    for name in previous - set(film['captionTracks'].values()):
        if Path(name).name == name and name.startswith(f'{key}-') and name.endswith('.vtt'):
            (fixtures / name).unlink(missing_ok=True)

    def transcript(index, separator):
        return ''.join(f'<p><strong>{line["at"]}</strong> {html.escape(scene[index].replace("|", separator), quote=False)}</p>'
                       for line, scene in zip(film['transcript'], scenes, strict=True))

    for index, lang in enumerate(LANGUAGES[1:], 2):
        strings = {values['en']: values[lang] for values in copy.values()}
        strings[transcript(1, ' ')] = transcript(index, '' if lang == 'zh' else ' ')
        fragment = DATA / f'Translations/desiderio/{lang}.d/{key}-film.json'
        memory = dict(language=lang, source='en', site='desiderio', strings=strings)
        fragment.write_text(json.dumps(memory, ensure_ascii=False, indent=2) + '\n')


def build(key, *, captions_only=False, review=False):
    lines = (FILM / 'practice' / key / 'scenes.txt').read_text().splitlines()
    if not lines or len(lines) % 5 or any(not line.strip() for line in lines):
        raise ValueError(f'{key}: each scene needs a shot and four caption lines.')
    scenes = [lines[i:i+5] for i in range(0, len(lines), 5)]
    if not captions_only:
        render(key, scenes, review)
    if not review:
        localize(key, scenes)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('films', choices=list(PAGES), nargs='+')
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument('--review', action='store_true', help='Record the lines and review stills without publishing a cut')
    mode.add_argument('--captions-only', action='store_true')
    args = parser.parse_args()
    for film in args.films:
        build(film, captions_only=args.captions_only, review=args.review)
