"""Record the English voiceover with the Lab's homepage voice."""
import json
from pathlib import Path
from runpy import run_path

import numpy as np
import soundfile as sf

here = Path(__file__).parent
voice = run_path(str(here.parent / "narrate-kokoro.py"))
cache = Path.home() / ".cache/lab-films"
models = cache / "kokoro-v1.0"
work = cache / "footage/theme-editor-long"
work.mkdir(parents=True, exist_ok=True)
model = voice["Kokoro"](str(models / "kokoro-v1.0.onnx"), str(models / "voices-v1.0.bin"))
lines = json.loads((here / "lines.json").read_text())
for index, (at, text) in enumerate(lines):
    ipa = voice["phonemes"](model.tokenizer, text.replace("YAML", "yam mel"))
    samples, rate = model.create(ipa, voice=voice["homepage"](), speed=1.08, is_phonemes=True)
    audible = np.flatnonzero(abs(samples) > 0.007)
    samples = samples[max(0, audible[0] - 1400):audible[-1] + 2400]
    sf.write(work / f"{index}.wav", samples, rate)
    end = lines[index + 1][0] if index + 1 < len(lines) else 212000
    print(at, text, "gap", end - at - round(len(samples) * 1000 / rate))
