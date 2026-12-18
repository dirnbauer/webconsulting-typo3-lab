#!/usr/bin/env python3
"""Build the five local-model films and their translation memories."""
import hashlib
import html
import json
import os
import subprocess
import tempfile
import textwrap
from pathlib import Path

import homepage_voice
from PIL import Image, ImageDraw, ImageFont

HERE = Path(__file__).resolve().parent
SITE = HERE.parents[1]
ROOT = SITE.parents[1]
PRIVATE = SITE / "Resources/Private"
COPY = json.loads((HERE / "model-film-copy.json").read_text())
WIDTH, HEIGHT, FPS = 1600, 900, 30
LANGS = ("en", "de", "zh", "hu")
ACCENT = "#79ead6"
MUTED = "#b5c8dc"


def run(*args):
    return subprocess.check_output(args, cwd=ROOT, text=True)


def dump(path, payload):
    path.write_text(json.dumps(payload, ensure_ascii=False, indent=2) + "\n")


def probe(path):
    return json.loads(run("ffprobe", "-v", "error", "-show_format", "-show_streams", "-of", "json", str(path)))


def chart_data(guide):
    php = r"""
require 'vendor/autoload.php';
use Webconsulting\SitePackage\DeveloperTools\ModelBenchmarks;
echo json_encode(ModelBenchmarks::charts(ModelBenchmarks::snapshot(), $argv[1], 'en'), JSON_THROW_ON_ERROR);
"""
    binary = os.environ.get("LAB_MODEL_PHP", "php")
    command = ["ddev", "exec", "--raw", "--", "php"] if binary == "ddev" else [binary]
    return json.loads(run(*command, "-r", php, guide))


def card(name, chapter, label, charts=None):
    image = Image.new("RGB", (WIDTH, HEIGHT), "#102035")
    draw = ImageDraw.Draw(image)

    def put(x, y, value, size=28, fill=MUTED, bold=False):
        face = "Arial Bold" if bold else "Arial"
        font = ImageFont.truetype(f"/System/Library/Fonts/Supplemental/{face}.ttf", size)
        draw.text((x, y), value, font=font, fill=fill)

    draw.rectangle((0, 0, 15, HEIGHT), fill=ACCENT)
    put(76, 52, "WEBCONSULTING LAB   /   LOCAL MODELS", 26, ACCENT, True)
    put(72, 101, name, 70, "white", True)
    put(76, 205, chapter, 34, ACCENT, True)
    if charts is None:
        for x in range(80, 1530, 40):
            for y in range(300, 740, 40):
                draw.ellipse((x, y, x + 3, y + 3), fill="#294461")
        draw.rounded_rectangle((76, 390, 1524, 565), radius=20, fill="#192f49", outline="#385776", width=2)
        put(109, 438, label, 58, "white", True)
        return image

    put(76, 254, label, 28, "white")
    draw.rounded_rectangle((76, 318, 785, 740), 16, fill="#192f49")
    draw.rounded_rectangle((815, 318, 1524, 740), 16, fill="#192f49")
    put(102, 337, "Intelligence Index · selected models", 27, "white", True)
    put(841, 337, "Intelligence Index vs. cost per task", 27, "white", True)

    rows = [model for model in charts["models"] if model.get("guide") or model is charts["models"][0]]
    if len(rows) > 10:
        raise ValueError("Too many rows for one chart. Split the film ranking into two views.")
    for index, model in enumerate(rows):
        y = 395 + index * min(51, 323 // max(1, len(rows) - 1))
        color = ACCENT if model["active"] else MUTED
        put(102, y, model["name"], 23, color, model["active"])
        if model.get("height") is not None:
            draw.rectangle((408, y + 5, 408 + model["height"] * 3, y + 22), fill=color)
            put(724, y, str(model["score"]), 22, color)

    def xy(x, y):
        return 908 + 5.7 * x, 660 - 2.64 * y

    for level in charts["levels"]:
        x, y = xy(0, level["at"])
        draw.line((x, y, 1478, y), fill="#385776")
        put(855, y - 11, str(level["label"]), 19)
    for tick in charts["ticks"]:
        x, y = xy(tick["at"], 0)
        if tick["major"] or tick["label"] == "0.1":
            draw.line((x, y, x, 396), fill="#385776")
            put(x - 10, y + 9, tick["label"], 19)
    if charts["frontier"]:
        frontier = [tuple(map(float, item.split(","))) for item in charts["frontier"].split()]
        draw.line([xy(x, 100 - y) for x, y in frontier], fill="#6489a5", width=3)
    for model in sorted(charts["models"], key=lambda model: model["active"]):
        if "left" in model:
            x, y = xy(model["left"], model["height"])
            radius = 10 if model["active"] else 5
            draw.ellipse((x - radius, y - radius, x + radius, y + radius),
                         fill=ACCENT if model["active"] else MUTED)
    put(1050, 696, "USD per task · log scale", 21)
    put(76, 768, f"Artificial Analysis  /  v{charts['version']}  /  {charts['date']}", 25, "white")
    put(76, 803, charts["source"], 23)
    return image


def benchmark_copy(row):
    score, price, effort = row.get("score"), row.get("price"), row.get("effort")
    return {
        "en": f"Intelligence Index: {score if score is not None else 'unavailable'}. Cost per task: {price + ' dollars' if price and price != '—' else 'unavailable'}. Reasoning effort: {effort or 'unlisted'}.",
        "de": f"Intelligence Index: {score if score is not None else 'keine Angabe'}. Kosten je Aufgabe: {price.replace('.', ',') + ' US-Dollar' if price and price != '—' else 'keine Angabe'}. Denkstufe: {effort or 'keine Angabe'}.",
        "zh": f"智能指数：{score if score is not None else '无数据'}。每项任务成本：{price + ' 美元' if price and price != '—' else '无数据'}。推理强度：{effort or '未注明'}。",
        "hu": f"Intelligenciaindex: {score if score is not None else 'nincs adat'}. Feladatonkénti költség: {price.replace('.', ',') + ' USD' if price and price != '—' else 'nincs adat'}. Gondolkodási szint: {effort or 'nincs megadva'}.",
    }


def stamp(seconds):
    millis = round(seconds * 1000)
    return f"{millis // 3600000:02}:{millis // 60000 % 60:02}:{millis // 1000 % 60:02}.{millis % 1000:03}"


def transcript(lines):
    return "".join(f"<p><strong>{line['at']}</strong> {html.escape(line['text'], quote=False)}</p>" for line in lines)


def name_asset(path, target, suffix):
    digest = hashlib.sha256(path.read_bytes()).hexdigest()[:12]
    name = f"{target.name}-{digest}{suffix}"
    path.rename(target / name)
    return name


def build(guide, copy, target, work, memories):
    charts = chart_data(guide)
    row = next((model for model in charts["models"] if model["active"]), None)
    if row is None:
        raise ValueError(f"{guide} has no matching guide entry in model-benchmarks.yaml")
    benchmark = benchmark_copy(row)
    slug = f"/developer-tools/local-models/{guide}"
    name = {
        "inkling-small": "Inkling Small",
        "qwen-4-35b": "Qwen 4 35B",
        "deepseek-v4-1-flash-1214": "DeepSeek V4.1 Flash 1214",
        "mistral-5-flash": "Mistral 5 Flash",
        "mistral-5-nano": "Mistral 5 Nano",
    }[guide]
    title = f"{name} · Local Models film"
    header = f"{name} on film"
    alt = f"{name} film with English narration and selectable captions"
    old = target / "film.json"
    previous = json.loads(old.read_text()) if old.exists() else {}
    target.mkdir(exist_ok=True)
    score = row.get("score")
    price = row.get("price", "—")
    score_label = f"{score} points" if score is not None else "Score unavailable"
    price_label = f"USD {price} per task" if price != "—" else "Cost unavailable"
    label = f"{score_label}   /   {price_label}   /   Effort: {row.get('effort') or 'unlisted'}"
    images = [
        card(name, "Overview", copy["cards"][0]),
        card(name, "Artificial Analysis", label, charts),
        card(name, "Local setup", copy["cards"][1]),
    ]
    date = charts["date"]
    benchmark_intro = {
        "en": f"Artificial Analysis snapshot, {date}.",
        "de": f"Artificial Analysis, Stand {date}.",
        "zh": f"Artificial Analysis，数据日期为 {date}。",
        "hu": f"Artificial Analysis, az adatok dátuma {date}.",
    }
    texts = {lang: [copy[lang][0], benchmark_intro[lang] + " " + benchmark[lang], copy[lang][1]] for lang in LANGS}
    starts = [0]
    for index, image in enumerate(images):
        still, audio = work / f"{index}.png", work / f"{index}.wav"
        image.save(still)
        homepage_voice.save(homepage_voice.take(texts["en"][index]), audio)
        seconds = float(probe(audio)["format"]["duration"])
        frames = int(seconds * FPS) + FPS
        run("ffmpeg", "-y", "-loglevel", "error", "-loop", "1", "-framerate", str(FPS), "-i", str(still),
            "-i", str(audio), "-af", "apad",
            "-t", f"{frames / FPS:.6f}", "-c:v", "libx264", "-threads", "4", "-preset", "fast",
            "-crf", "20", "-pix_fmt", "yuv420p", "-c:a", "aac", "-b:a", "128k", str(work / f"{index}.mp4"))
        starts.append(starts[-1] + frames / FPS)
    playlist = work / "playlist.txt"
    playlist.write_text("".join(f"file '{index}.mp4'\n" for index in range(len(images))))
    chapters = work / "chapters.txt"
    chapter_names = ("Overview", "Artificial Analysis", "Local setup")
    chapters.write_text(";FFMETADATA1\n" + "".join(
        f"[CHAPTER]\nTIMEBASE=1/1000\nSTART={round(start * 1000)}\n"
        f"END={round(end * 1000)}\ntitle={chapter}\n"
        for start, end, chapter in zip(starts[:-1], starts[1:], chapter_names, strict=True)
    ))
    video = work / "video.mp4"
    run("ffmpeg", "-y", "-loglevel", "error", "-f", "concat", "-safe", "0", "-i", str(playlist),
        "-f", "ffmetadata", "-i", str(chapters), "-map_chapters", "1",
        "-c", "copy", "-movflags", "+faststart", str(video))
    duration = float(probe(video)["format"]["duration"])
    poster = work / "poster.webp"
    images[0].save(poster, quality=86)
    media = name_asset(video, target, ".mp4")
    cover = name_asset(poster, target, ".webp")
    tracks = {}
    transcripts = {}
    cue_lines = []
    for lang in LANGS:
        cues = ["WEBVTT\n"]
        transcripts[lang] = []
        for index, line in enumerate(texts[lang]):
            start, end = starts[index:index + 2]
            second = int(start)
            transcripts[lang].append({"at": f"{second // 60}:{second % 60:02}", "text": line})
            lines = textwrap.wrap(line, width=22 if lang == "zh" else 42, break_on_hyphens=False)
            chunks = ["\n".join(lines[i:i + 2]) for i in range(0, len(lines), 2)]
            for number, chunk in enumerate(chunks):
                first = start + (end - start) * number / len(chunks)
                last = start + (end - start) * (number + 1) / len(chunks)
                cues.append(f"{stamp(first)} --> {stamp(last)}\n{chunk}\n")
                if lang == "en":
                    cue_lines.append(index)
        cue = work / f"captions.{lang}.vtt"
        cue.write_text("\n".join(cues))
        tracks[lang] = name_asset(cue, target, f".{lang}.vtt")
    descriptions = {lang: f"<p>{copy[lang][0]} {copy[lang][1]}</p>" for lang in LANGS}
    manifest = {
        "id": guide, "slug": slug, "placements": [{"slug": slug, "after": {"header": name}}],
        "title": title, "header": header, "description": descriptions["en"], "alt": alt,
        "mp4": media, "poster": cover, "vtt": tracks["en"], "captionTracks": tracks,
        "duration": duration, "width": WIDTH, "height": HEIGHT, "fps": FPS, "sound": True,
        "voice": "Kokoro " + homepage_voice.VOICE,
        "transcript": transcripts["en"],
        "captions": {"language": "en", "label": "English", "burnedIn": False, "languages": list(LANGS), "cueLines": cue_lines},
        "bytes": {
            "mp4": (target / media).stat().st_size, "poster": (target / cover).stat().st_size,
            "vtt": (target / tracks["en"]).stat().st_size,
            "captionTracks": {lang: (target / track).stat().st_size for lang, track in tracks.items()},
        },
        "generator": str(Path(__file__).resolve().relative_to(ROOT)),
        "inputSha256": hashlib.sha256((PRIVATE / "Data/Content/model-benchmarks.yaml").read_bytes()
                                      + json.dumps(copy, sort_keys=True).encode()).hexdigest(),
    }
    if "page" in previous:
        manifest["page"] = previous["page"]
    dump(old, manifest)
    assets = {previous.get("mp4"), previous.get("poster"), previous.get("vtt"), *previous.get("captionTracks", {}).values()}
    for filename in assets - {None, media, cover, *tracks.values()}:
        (target / filename).unlink(missing_ok=True)
    localized = {
        "de": (f"{name} im Film", f"Film über {name} mit englischem Sprechertext und wählbaren Untertiteln"),
        "zh": (f"{name} 视频简介", f"{name} 视频，配有英文旁白和可选字幕"),
        "hu": (f"{name} videón", f"{name} videó angol narrációval és választható felirattal"),
    }
    for lang, (heading, alternative) in localized.items():
        memories[lang].update({
            title: heading, header: heading, alt: alternative,
            descriptions["en"]: descriptions[lang],
            transcript(transcripts["en"]): transcript(transcripts[lang]),
        })
    print(f"{guide}: {duration:.1f} s", flush=True)


def main():
    memories = {lang: {} for lang in LANGS[1:]}
    for guide, copy in COPY.items():
        with tempfile.TemporaryDirectory() as work:
            build(guide, copy, PRIVATE / "Fixtures/Films" / guide, Path(work), memories)
    for lang, strings in memories.items():
        path = PRIVATE / f"Data/Translations/desiderio/{lang}.d/model-films.json"
        dump(path, {"language": lang, "source": "en", "site": "desiderio", "strings": strings})


if __name__ == "__main__":
    main()
