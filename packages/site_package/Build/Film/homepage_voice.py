"""Record slide films and English voiceovers with the Lab homepage voice."""

import argparse
import os
import re
import runpy
import subprocess
from datetime import date
from functools import cache
from pathlib import Path

import numpy as np
from kokoro_onnx import Kokoro

speech = runpy.run_path(str(Path(__file__).with_name('narrate-kokoro.py')))
VOICE = speech['homepage']()
RATE = 24000


@cache
def synthesizer():
    models = Path(os.environ.get('KOKORO_MODELS', Path.home() / '.cache/lab-films/kokoro-v1.0'))
    return Kokoro(str(models / 'kokoro-v1.0.onnx'), str(models / 'voices-v1.0.bin'))


def spoken(text):
    # The chart, transcript and WebVTT keep the raw benchmark values.
    text = re.sub(r'\b\d{4}-\d\d-\d\d\b', lambda m: date.fromisoformat(m[0]).strftime('%d %B %Y'), text)
    text = re.sub(r'\b0\.(\d\d) dollars\b', lambda m: f'{int(m[1])} cents', text)
    text = re.sub(r'\b(\d+)\.(\d+)\b', lambda m: m[1] + ' point ' + ' '.join(m[2]), text)
    return (
        text.replace('Qwen 4 35B', 'Kwen four, thirty-five B')
        .replace('xhigh', 'extra high')
        .replace('GPUs', 'G P U’s')
    )


def take(text, seconds=None):
    engine = synthesizer()
    ipa = speech['phonemes'](engine.tokenizer, spoken(text))
    speed = 1.08
    for attempt in range(2):
        wave, rate = engine.create(ipa, voice=VOICE, is_phonemes=True, speed=speed)
        active = np.flatnonzero(abs(wave) > 0.007)
        if not len(active) or rate != RATE:
            raise ValueError(f'Check speech for {text}')
        clip = wave[max(0, active[0] - 720) : active[-1] + 1440]
        if seconds is None:
            return clip
        ratio = len(clip) / (rate * seconds)
        if attempt or abs(ratio - 1) < 0.07:
            break
        speed = min(1.3, max(0.88, speed * ratio))
    # Keep pitch and speech onsets. Let the speaker pause in longer gaps.
    if ratio > 1.35:
        raise ValueError(f'Speech needs {ratio:.2f}x compression: {text}')
    print(f'{seconds:.3f}s at {speed:.2f}, tempo {max(0.88, ratio):.3f}  {text}', flush=True)
    padded = np.pad(clip.astype('<f4'), (0, 2400))
    fmt = ['-f', 'f32le', '-ar', str(rate), '-ac', '1']
    data = subprocess.check_output(
        ['ffmpeg', '-v', 'error', *fmt, '-i', '-', '-af', f'atempo={max(0.88, ratio)}', *fmt, '-'],
        input=padded.tobytes(),
    )
    return np.frombuffer(data, dtype='<f4')[: round(rate * seconds)]


def save(samples, path):
    # Measure the mono narration at the loudness it will have on stereo playback.
    subprocess.run(
        [
            'ffmpeg',
            '-v',
            'error',
            '-y',
            '-f',
            'f32le',
            '-ar',
            str(RATE),
            '-ac',
            '1',
            '-i',
            '-',
            '-af',
            'aformat=channel_layouts=stereo,loudnorm=I=-16:TP=-2.2:LRA=8',
            '-ar',
            '48000',
            '-ac',
            '2',
            path,
        ],
        input=samples.astype('<f4').tobytes(),
        check=True,
    )


def seconds(stamp):
    hours, minutes, value = stamp.split(':')
    return int(hours) * 3600 + int(minutes) * 60 + float(value)


def cues(text):
    # A subtitle can break in mid-sentence. Read it with the following
    # subtitle, also joining brief fragments that would sound rushed.
    previous = None
    for group in re.split(r'\n\s*\n', text.strip()):
        match = re.search(r'^([\d:.]+) --> ([\d:.]+)\n(.+)$', group, re.MULTILINE | re.DOTALL)
        if match:
            start, end = seconds(match[1]), seconds(match[2])
            line = ' '.join(match[3].splitlines())
            if previous:
                first, last, words = previous
                if 0 <= start - last < 0.08 and (last - first < 1.15 or words[-1] not in '.,:?!'):
                    start, line = first, words + ' ' + line
                else:
                    yield previous
            previous = start, end, line
    if previous:
        yield previous


def voiceover(rows, duration, path, sync=None):
    track = np.zeros(round(RATE * duration), dtype=np.float32)
    previous = 0
    for start, end, text in rows:
        if not previous <= start < end <= duration or not text:
            raise ValueError(f'Invalid cue at {start} s: {text}')
        voice = sync(text, start, end, take) if sync else take(text, end - start)
        pos = round(start * RATE)
        track[pos : pos + len(voice)] = voice
        previous = end
    if not previous:
        raise ValueError('No English cues')
    save(track, path)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('english_vtt', type=Path)
    parser.add_argument('duration', type=float)
    parser.add_argument('output', type=Path)
    parser.add_argument(
        '--presenter', type=Path, help='Clean presenter video for the timing of pauses and words'
    )
    args = parser.parse_args()
    sync = None
    if args.presenter:
        from talk.sync import reader

        sync = reader(args.presenter)
    voiceover(cues(args.english_vtt.read_text()), args.duration, args.output, sync)
