"""Re-record an existing film to its cut, keeping captions and scene timings.

With --new, record the first takes of a film in films/remake/ that has no narration yet: one take per line
of its spec, at the homepage voice's speed, and a new audio/remake/<id>/narration.json (its word times are
estimated by lib/timeline.mjs until a forced alignment exists). The film then times itself by these takes.
"""
import argparse
import hashlib
import json
import os
import re
from pathlib import Path
import subprocess
from tempfile import TemporaryDirectory

from kokoro_onnx import Kokoro
import numpy as np
import soundfile as sf

# Kokoro uses the eSpeak stress convention (mark the stressed vowel).
NAMES = {"Desiderio": "dezidˈɛɾjo", "Innesto": "innˈɛsto", "Kanti": "kˈanti", "Graz": "ɡɹˈaːts"}


# "Teipo thrie": the German long o, followed by English three. Keep the
# spelling in captions, spoken overrides, package names and URLs intact.
TYPO3 = re.compile(r"typo(?:3| three)", re.IGNORECASE)
TYPO3_IPA = "tˈaɪpoː θɹˈiː"


def phonemes(tokenizer, text):
    def british(value):
        return tokenizer.phonemize(value, lang="en-gb")

    def fragment(value):
        if not value.strip():
            return " " if value else ""
        return (" " if value[0].isspace() else "") + british(value) + (" " if value[-1].isspace() else "")

    result = TYPO3_IPA.join(fragment(part) for part in TYPO3.split(text))
    for name, pronunciation in NAMES.items():
        if name in text:
            original = british(name)
            if original not in result:
                raise ValueError(f"Check pronunciation for {name} in {result}")
            result = result.replace(original, pronunciation)
    return result


def homepage():
    manifest = json.loads((Path(__file__).parent / "audio/remake/home/narration.json").read_text())
    if not manifest["voice"].startswith("Kokoro ") or manifest["delivery"]["TYPO3"] != TYPO3_IPA:
        raise ValueError("Check the homepage voice and product pronunciation first.")
    return manifest["voice"].removeprefix("Kokoro ")


def record(model, film, work):
    voice = homepage()
    key = Path("remake") / film
    if not (Path(__file__).parent / "audio" / key).is_dir():
        key = Path(film)
    manifest = Path(__file__).parent / "audio" / key / "narration.json"
    data = json.loads(manifest.read_text())
    cache = Path(os.environ.get("FILM_CACHE", Path.home() / ".cache/lab-films"))
    output = cache / "audio" / key
    output.mkdir(parents=True, exist_ok=True)
    for line in data["lines"]:
        text = line["say"]
        ipa = phonemes(model.tokenizer, text)
        limit = line.get("end", line["duration"])
        target = min(limit, line["words"][-1]["end"] + 85 if line.get("words") else limit)
        speed = 1.08
        for attempt in range(2):
            samples, rate = model.create(ipa, voice=voice, speed=speed, is_phonemes=True)
            active = np.where(abs(samples) > 0.007)[0]
            clip = samples[max(0, active[0] - 1400):active[-1] + 2400]
            ratio = len(clip) / rate * 1000 / target
            if abs(ratio - 1) < 0.08 or attempt:
                break
            speed = min(1.25, max(0.85, speed * ratio))
        if not 0.70 < ratio < 1.35:
            raise ValueError(f"Review pacing of {film} / {text}: {ratio}")
        sf.write(work / "take.wav", clip, rate)
        print(film, line["file"], round(ratio, 3), ipa, flush=True)
        subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", work / "take.wav",
                        "-af", f"atempo={ratio},apad,atrim=0:{line['duration']/1000}",
                        "-ar", "44100", "-b:a", "160k", work / line["file"]], check=True)
    for line in data["lines"]:
        line["sha256"] = hashlib.sha256((work / line["file"]).read_bytes()).hexdigest()
        line.pop("heard", None)
        (work / line["file"]).replace(output / line["file"])
    data["voice"] = "Kokoro " + voice
    data["delivery"] = {"language": "en-gb", "timing": "fit to original cues", "TYPO3": TYPO3_IPA}
    manifest.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n")


def first_takes(model, film, work):
    """The first recording of a new remake film: the lines come from its spec, the timing from the takes."""
    voice = homepage()
    folder = Path(__file__).parent
    manifest = folder / "audio" / "remake" / film / "narration.json"
    if manifest.exists():
        raise ValueError(f"{manifest} exists: re-record it without --new")
    script = ("import { remakes } from './films/remake/index.mjs'; import { linesOf } from './lib/timeline.mjs';"
              f" const spec = remakes[{json.dumps(film)}]; if (!spec) throw new Error('no remake film ' + {json.dumps(film)});"
              " console.log(JSON.stringify(linesOf(spec)));")
    lines = json.loads(subprocess.run(["node", "--input-type=module", "-e", script], cwd=folder,
                                      check=True, capture_output=True, text=True).stdout)
    cache = Path(os.environ.get("FILM_CACHE", Path.home() / ".cache/lab-films"))
    output = cache / "audio" / "remake" / film
    output.mkdir(parents=True, exist_ok=True)
    recorded = []
    for number, line in enumerate(lines, start=1):
        ipa = phonemes(model.tokenizer, line["say"])
        samples, rate = model.create(ipa, voice=voice, speed=1.08, is_phonemes=True)
        active = np.where(abs(samples) > 0.007)[0]
        if not len(active):
            raise ValueError(f"No speech in {film}, line {number}")
        clip = samples[max(0, active[0] - 1400):active[-1] + 2400]
        sf.write(work / "take.wav", clip, rate)
        name = f"voice-{number:02}.mp3"
        subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", work / "take.wav", "-ar", "44100", "-b:a", "160k",
                        work / name], check=True)
        duration = round(len(clip) / rate * 1000)
        recorded.append({"say": line["say"], "show": line["show"], "file": name, "duration": duration,
                         "sha256": hashlib.sha256((work / name).read_bytes()).hexdigest()})
        (work / name).replace(output / name)
        print(film, name, duration, ipa, flush=True)
    manifest.parent.mkdir(parents=True, exist_ok=True)
    data = {"voice": "Kokoro " + voice,
            "delivery": {"language": "en-gb", "timing": "first takes", "TYPO3": TYPO3_IPA},
            "lines": recorded}
    manifest.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("models", type=Path)
    parser.add_argument("films", nargs="+")
    parser.add_argument("--new", action="store_true", help="first takes of a new film in films/remake/")
    args = parser.parse_args()
    if any(Path(film).name != film or film in ("", "..") for film in args.films):
        parser.error("Pass film IDs without paths")
    model = Kokoro(str(args.models / "kokoro-v1.0.onnx"), str(args.models / "voices-v1.0.bin"))
    with TemporaryDirectory() as folder:
        for film in args.films:
            (first_takes if args.new else record)(model, film, Path(folder))
