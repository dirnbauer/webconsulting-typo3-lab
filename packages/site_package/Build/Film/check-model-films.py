#!/usr/bin/env python3
"""Check the model fixtures and their localized copy without a database."""
import hashlib
import json
import re
import subprocess
from pathlib import Path

HERE = Path(__file__).resolve().parent
PRIVATE = HERE.parents[1] / "Resources/Private"


def seconds(stamp):
    hours, minutes, remainder = stamp.split(":")
    return int(hours) * 3600 + int(minutes) * 60 + float(remainder)


def probe(path):
    return json.loads(subprocess.check_output(
        ["ffprobe", "-v", "error", "-show_format", "-show_streams", "-show_chapters", "-of", "json", str(path)],
        text=True,
    ))


def check(directory, memories, copy):
    film = json.loads((directory / "film.json").read_text())
    expected = hashlib.sha256((PRIVATE / "Data/Content/model-benchmarks.yaml").read_bytes()
                              + json.dumps(copy, sort_keys=True).encode()).hexdigest()
    assert film.get("inputSha256") == expected, f"{directory.name} is stale. Run ddev lab-models."
    home = json.loads((HERE / "audio/remake/home/narration.json").read_text())
    assert film.get("voice") == home["voice"], f"{directory.name} uses a different voice"
    assert film["id"] == directory.name
    assert film["slug"].endswith("/" + film["id"])
    media = probe(directory / film["mp4"])
    video, audio = next(s for s in media["streams"] if s["codec_type"] == "video"), next(
        s for s in media["streams"] if s["codec_type"] == "audio")
    assert video["codec_name"] == "h264" and video["pix_fmt"] == "yuv420p"
    assert audio["codec_name"] == "aac"
    assert (video["width"], video["height"]) == (film["width"], film["height"])
    assert abs(float(video["duration"]) - float(audio["duration"])) < 0.15
    assert [chapter["tags"]["title"] for chapter in media["chapters"]] == [
        "Overview", "Artificial Analysis", "Local setup"]
    poster = probe(directory / film["poster"])["streams"][0]
    assert (poster["codec_name"], poster["width"], poster["height"]) == ("webp", film["width"], film["height"])
    assert set(film["captionTracks"]) == {"en", "de", "zh", "hu"}
    for language, filename in film["captionTracks"].items():
        track = directory / filename
        text = track.read_text()
        assert text.startswith("WEBVTT\n") and filename.endswith(f".{language}.vtt")
        cues = re.findall(r"^([\d:.]+) --> ([\d:.]+)$", text, re.M)
        assert len(cues) >= 3
        previous_end = 0
        for start, end in cues:
            assert previous_end <= seconds(start) < seconds(end) <= film["duration"]
            previous_end = seconds(end)
        assert film["duration"] - previous_end < 0.15
        assert track.stat().st_size == film["bytes"]["captionTracks"][language]
    for field in ("mp4", "poster", "vtt"):
        assert (directory / film[field]).stat().st_size == film["bytes"][field]
    for memory in memories:
        for field in ("title", "header", "alt", "description"):
            assert memory[film[field]]
        assert any(source.startswith("<p><strong>0:00</strong> " + film["transcript"][0]["text"])
                   for source in memory)
    print(f'{film["id"]}: H.264 + AAC, poster, three chapters, four caption tracks and localized copy')


def main():
    directory = PRIVATE / "Data/Translations/desiderio"
    memories = []
    for lang in ("de", "zh", "hu"):
        fragment = directory / f"{lang}.d/model-films.json"
        memory = json.loads(fragment.read_text())["strings"]
        for path in [directory / f"{lang}.json", *fragment.parent.glob("*.json")]:
            if path == fragment:
                continue
            data = json.loads(path.read_text())
            other = data.get("strings", data)
            for key in memory.keys() & other.keys():
                assert memory[key] == other[key], (path, key)
        memories.append(memory)
    for guide, copy in json.loads((HERE / "model-film-copy.json").read_text()).items():
        check(PRIVATE / "Fixtures/Films" / guide, memories, copy)


if __name__ == "__main__":
    main()
