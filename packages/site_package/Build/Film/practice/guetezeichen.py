"""Measure the new cut with the same voice, speed and pronunciation as the Lab homepage."""
import argparse
import hashlib
import html
import json
import os
from pathlib import Path
import runpy
import subprocess

import yaml

FILM = Path(__file__).resolve().parents[1]
AUDIO = Path('remake/guetezeichen')
RESOURCES = FILM.parents[1] / 'Resources'
DATA = RESOURCES / 'Private/Data'
FIXTURES = RESOURCES / 'Private/Fixtures/Films/guetezeichen'
LANGUAGES = ('en', 'de', 'zh', 'hu')


def narrate(scenes):
    from kokoro_onnx import Kokoro
    import numpy as np
    import soundfile as sf

    cache = Path(os.environ.get('FILM_CACHE', Path.home() / '.cache/lab-films'))
    models = Path(os.environ.get('KOKORO_MODELS', cache / 'kokoro-v1.0'))
    speech = runpy.run_path(str(FILM / 'narrate-kokoro.py'))
    home = json.loads((FILM / 'audio/remake/home/narration.json').read_text())
    voice = home['voice'].removeprefix('Kokoro ')
    model = Kokoro(str(models / 'kokoro-v1.0.onnx'), str(models / 'voices-v1.0.bin'))
    output = cache / 'audio' / AUDIO
    output.mkdir(parents=True, exist_ok=True)
    lines = []
    for i, (visual, show, *_) in enumerate(scenes):
        chapter, shot = visual.split('|')
        say = show.replace('TYPO3 14', 'TYPO3 fourteen')
        ipa = speech['phonemes'](model.tokenizer, say)
        samples, rate = model.create(ipa, voice=voice, speed=1.08, is_phonemes=True)
        voiced = np.flatnonzero(abs(samples) > .007)
        clip = samples[max(0, voiced[0] - 1400):voiced[-1] + 2400]
        filename = f'voice-{i+1:02}.wav'
        sf.write(output / filename, clip, rate)
        lines.append(dict(show=show, say=say, scene=i, chapter=chapter, shot=shot,
                          file=filename, duration=round(len(clip) * 1000 / rate)))
    path = FILM / 'audio' / AUDIO / 'narration.json'
    path.parent.mkdir(parents=True, exist_ok=True)
    delivery = dict(language='en-gb', speed=1.08, TYPO3=speech['TYPO3_IPA'])
    path.write_text(json.dumps(dict(voice=home['voice'], delivery=delivery, lines=lines),
                               ensure_ascii=False, indent=2) + '\n')


def screenshots(hero):
    """Use the same public captures for the article and the film."""
    from PIL import Image

    hero.mkdir(parents=True, exist_ok=True)
    for name, shot, rect in [
        ('kosten', 'kosten', (0, 0, 2840, 1820)),
        ('angebot', 'preis-gross', (270, 320, 1886, 1123)),
        ('verzeichnis', 'zertifikate-detail', (120, 0, 2056, 982)),
        ('leistungen', 'weg', (190, 24, 1930, 1810)),
    ]:
        with Image.open(FILM / 'practice/guetezeichen' / f'{shot}.webp') as screen:
            image = screen.crop(rect).convert('RGB')
            image.thumbnail((1600, 1600), Image.Resampling.LANCZOS)
            image.save(hero / f'guetezeichen-{name}.webp', quality=94)


def render(scenes):
    """Use the homepage renderer, sound mix and caption timing, including split lines."""
    narrate(scenes)
    subprocess.run(['node', FILM / 'render-films.mjs', '--remake', '--film=guetezeichen',
                    '--spec=' + str(FILM / 'practice/guetezeichen.mjs'), '--crf=21'], check=True)


def localize(scenes):
    """Package the current cut without changing its audio or picture."""
    page = yaml.safe_load((DATA / 'Content/practice/12-guetezeichen.yaml').read_text())
    copy = page['film']
    copy['description'] = {lang: f'<p>{html.escape(text, quote=False)}</p>'
                           for lang, text in copy['description'].items()}
    manifest = FIXTURES / 'film.json'
    film = json.loads(manifest.read_text())
    if film['slug'] != page['slug'] or [line['text'] for line in film['transcript']] != [s[1] for s in scenes]:
        raise ValueError('The English narration changed. Rebuild the picture and sound first.')
    previous = set(film.get('captionTracks', {}).values())
    film.update({key: values['en'] for key, values in copy.items()})
    film['title'] = film['header']
    film['voice'] = json.loads((FILM / 'audio' / AUDIO / 'narration.json').read_text())['voice']
    film['captionTracks'] = {'en': film['vtt']}
    cues = (FIXTURES / film['vtt']).read_text().strip().split('\n\n')[1:]
    timing = [block.splitlines()[1] for block in cues]
    translations = {}
    for index, lang in enumerate(LANGUAGES[1:], 2):
        lines = [scene[index].split('|') for scene in scenes]
        assert [i for i, parts in enumerate(lines) for _ in parts] == film['captions']['cueLines'], lang
        translations[lang] = [part for parts in lines for part in parts]
    # The shared wrapper balances two lines and accounts for double-width CJK characters.
    wrapped = subprocess.check_output(['node', '--input-type=module', '-e', """
        import { readFileSync } from 'node:fs';
        import { wrapCaption } from './lib/captions.mjs';
        const translations = JSON.parse(readFileSync(0, 'utf8'));
        for (const [lang, texts] of Object.entries(translations)) {
            translations[lang] = texts.map(text => {
                const lines = wrapCaption(text);
                if (lines.length > 2) throw Error(lang + ': shorten ' + text);
                return lines;
            });
        }
        console.log(JSON.stringify(translations));
    """], cwd=FILM, input=json.dumps(translations).encode())
    for lang, blocks in json.loads(wrapped).items():
        vtt = 'WEBVTT\n\n' + '\n\n'.join('\n'.join([str(i+1), stamp, *lines])
                                         for i, (stamp, lines) in enumerate(zip(timing, blocks, strict=True))) + '\n'
        digest = hashlib.sha256(vtt.encode()).hexdigest()[:12]
        name = f'guetezeichen-{digest}.{lang}.vtt'
        (FIXTURES / name).write_text(vtt)
        film['captionTracks'][lang] = name
    film['captions']['languages'] = list(LANGUAGES)
    film['bytes']['captionTracks'] = {lang: (FIXTURES / name).stat().st_size
                                     for lang, name in film['captionTracks'].items()}
    manifest.write_text(json.dumps(film, ensure_ascii=False, indent=2) + '\n')
    for name in previous - set(film['captionTracks'].values()):
        if Path(name).name == name and name.startswith('guetezeichen-') and name.endswith('.vtt'):
            (FIXTURES / name).unlink(missing_ok=True)

    def transcript(index, separator):
        return ''.join(f'<p><strong>{line["at"]}</strong> {html.escape(scene[index].replace("|", separator), quote=False)}</p>'
                       for line, scene in zip(film['transcript'], scenes, strict=True))

    for index, lang in enumerate(LANGUAGES[1:], 2):
        strings = {values['en']: values[lang] for values in copy.values()}
        strings[transcript(1, ' ')] = transcript(index, '' if lang == 'zh' else ' ')
        fragment = DATA / f'Translations/desiderio/{lang}.d/guetezeichen-film.json'
        memory = dict(language=lang, source='en', site='desiderio', strings=strings)
        fragment.write_text(json.dumps(memory, ensure_ascii=False, indent=2) + '\n')


def build(*, heroes_only=False, captions_only=False):
    if not captions_only:
        screenshots(RESOURCES / 'Public/Images/DeveloperTools')
    if heroes_only:
        return
    lines = (FILM / 'practice/guetezeichen/scenes.txt').read_text().splitlines()
    if not lines or len(lines) % 5:
        raise ValueError('Each scene needs a shot and four caption lines.')
    scenes = [lines[i:i+5] for i in range(0, len(lines), 5)]
    if not captions_only:
        render(scenes)
    localize(scenes)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument('--heroes-only', action='store_true')
    mode.add_argument('--captions-only', action='store_true')
    build(**vars(parser.parse_args()))
