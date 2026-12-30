# Film pipeline

`film.html` draws a film frame by frame in headless Chromium, `render-films.mjs` steps through it at 30 fps and
encodes with ffmpeg (BT.709, limited range: `lib/encode.mjs`). A film is a specification in `films/`; its
narration timings are in `audio/<id>/narration.json`, the takes in `~/.cache/lab-films/audio/`; footage
(stills, clips) in `~/.cache/lab-films/footage/`, made by `capture-frontend.mjs`, `capture-backend.mjs`,
`capture-docx.mjs`. Review output goes to the review notes outside the public repository (see
[Raw records and review notes](#raw-records-and-review-notes)).

## Still images for film pages

Keep the existing screenshot gallery when a page already has one. Otherwise, add the source page slug
under `sitepackage_transcript` in `Resources/Private/Data/FilmScreenshots.json` and choose representative
captures from the film. The viewer follows the transcript. The extensions index uses `menu_subpages`
and the external talk uses `desiderio_featurevideo` because those pages have no Lab transcript.

Store both `<id>.webp` and `<id>-small.webp` under `Resources/Public/Walkthroughs/`. Use the same ID when
reusing an image. Add caption translations to `Resources/Private/Data/Walkthroughs.{de,hu,zh}.json`.
Run `node --test Tests/JavaScript/FilmLibrary.test.mjs` to check the files and caption coverage.

## Theme editor recording

Run these commands from this directory:

```sh
~/.cache/lab-films/kokoro-venv/bin/python theme-editor/voice.py
node theme-editor/record.mjs
T=~/.cache/lab-films/footage/theme-editor-long/takes
node theme-editor/build.mjs $T/menus.mp4 1.2 $T/cards.mp4 1.2 $T/layout.mp4 1.2
node posters.mjs --film=theme-editor
```

`record.mjs` opens the local site in a fresh browser (English, light mode, 1360 × 765 at 2×) and plays
`theme-editor/capture.js` on a fake clock, one film frame at a time. It records three parts, which build on each other:

1. `/desiderio/themes/`: five menu states in the header menu "Design system", then Copper is saved (50 s).
2. `/pricing/` with Copper: headings, fonts, icons, corners, the four shadow levels, None and Large again
   for the close-up, button sizes, the 1 px and 3 px outlines, Dark (80 s).
3. The same page: dividers, spacing, width, header, footer, three base designs, then Evening is saved (82 s).

It stops with the second and the reason when a control is missing. `--part=1` stops after the first part and
`--seconds=12` shortens every part for a test. Look at the printed `changes` and at the frames of each take.

The number after each take is its lead-in in seconds. For caption edits, run `node theme-editor/build.mjs --captions`
with the cached movie and WAV files. Retire superseded hashed files after checking the new manifest.

Take the gallery frames from the finished film, in seconds. Use 10.2, 17.2, 24.6, 31.2 and
38.3 for the five menu states. Use 86.33, 92.23, 94.45 and 98.1 for the four shadow levels
so the cards stay aligned. Use 123.56 for the focus ring, 128.65 for the dark cards and
209.8 for the saved theme. Export 1920 × 1080 and 720 × 405 WebP files and use the first
eight characters of the full-size file's SHA-256 digest in both filenames.

## Film designs

There are two designs:

| | old films | the design of 2026-12-05 |
|---|---|---|
| registry | `films/index.mjs` | `films/remake/index.mjs` |
| render with | `render-films.mjs --film=<id>` | `render-films.mjs --remake --film=<id>` |
| scenes | `hook`, `title`, `shot`, `montage`, `terminal`, `points`, … | `opening`, `askAnswer`, `close` |
| start card / end hold | 1.5 s / 0.8 s | none |
| sound | `score()` in `render-films.mjs` | `lib/sound.mjs` (R7) |

Old films render exactly as before. A film that is new in this design and replaces nothing (the films of the
section "Developer tools") passes `newFilm: true` to `hubFilm()`; its id must not exist in `films/index.mjs`.
A remake uses the same id and lives beside the old specification until it is
approved; then the old one is removed from `films/index.mjs` and the remake moves into it (and `audio` stays
`remake/<id>` or the takes are moved with it).

The rules behind the new design are in `docs/plans/2026-12-05-film-remake.md` (sections 2 and 6). Every number
is in `lib/design.mjs`; this file is all you need to write a film.

## Raw records and review notes

The raw records of the runs the films show (transcripts, logs, diffs: the run output each `footage/<film>/build.py`
reads) and the review notes (stills, contact sheets, checks, silent cuts and the notes on them) are kept outside
the public repository, in a private folder beside it: `LAB_INTERNAL_DIR`, by default the sibling folder
`../webconsulting-typo3-lab-internal` of the lab root, as `film/footage/<film>/raw/` and `film/reviews/<id>/`.
They hold run logs, local paths and review notes that are not for publication. The scripts find the folder
through `internal()` in `lib/capture.mjs`, `footage/_tools/internal.py` and `${LAB_INTERNAL_DIR:-…}` in the
shell scripts, and stop with one sentence when it is missing. What a film shows of a run is public: the answer
pages in `footage/<film>/pages/`, their pictures and `manifest.json`.

## Writing a film in the new design

Use the factories in `films/remake/design-film.mjs`: `skillFilm()` for a skill-group film, `hubFilm()` for an
overview film. Put the film in `films/remake/<id>.mjs` and add it to `films/remake/index.mjs`.

### The frame in three bands

| band | height | holds |
|---|---|---|
| top band | 0–86 px (8 %) | the ask (typing, then a 24 px chip) on the left; the label on the right, then the window title |
| answer band | 86–929 px (78 %), 96–1824 px wide (the safe width) | the answer, filling the band: nothing of the top band lies over it |
| caption area | 929–1080 px (14 %) | the player's captions; no label, no evidence |

### The parts of a film

**`opening`**: frame 0 is the film's strongest real picture, full frame, under a 55 % veil and blurred by 8 px
while the title shows (the picture's own text never competes with the title); it sharpens over 400 ms as the
title leaves, then the veil lifts. The title stands
bottom left (96 px, **at most two lines**: the render fails on a third), the audience line under it, on skill
films the clients line ("Claude Code · Codex · Cursor · Gemini", added by `skillFilm`). The voice starts at
0.3 s; the title is gone at 2.8 s and the picture stays as the first beat while the opening's voice finishes.

```js
opening: {
    picture: { image | clip | terminal, … },   // an answer part, see below; full frame
    say: 'The promise, and who it is for.',      // caption text; the voice reads it through lib/timeline.mjs SPOKEN
}
```

**`askAnswer`** (a beat): what you ask, then what you get.

```js
{
    chapter: 'Tokens, not colours',              // the label's head unless `label` says otherwise
    ask: 'These elements have hard-coded colours.', // 36 characters a second, at most 1.2 s: 43 characters; skill films only
    answer: part | [part, part, …],              // the real result; null + `pending` while the run is missing
    pending: 'what run is still missing',        // only with answer: null
    focus: 'left' | 'right' | 'top' | 'bottom' | [x, y, w, h],  // where the evidence is (required, here or on every part): the push-in's centre
    label: { eyebrow: 'typo3-shadcn-content-elements', head: 'Tokens, not colours' },  // one line in the top band: "eyebrow · head"; default: the chapter
    voiceAt: 'answer' | 'ask',                   // default 'answer': the voice starts when the answer is in
    say: 'One or more sentences about the answer.',
}
```

An **answer part** is exactly one of:

```js
{ image: 'stills/wp6d/x.png' | shot('Frontend/…webp') | 'vendor/…', crop: [x, y, w, h], textPx: 28 | evidence: 'visual', url?: 'window title' }
{ clip: 'wp6e-shadcn-presets', segments?: [[clipFromMs, clipToMs, speed], …], crop?, textPx | evidence: 'visual', url?, cursor?: false }
{ terminal: { title: 'Claude Code · project', prompt: 'the command that ran', lines: [ 'text', ['success', 'ok'], ['muted', '$ cmd'] ], px?: 36 } }
{ pending: 'what the production step must capture', was?: 'the picture it replaces', label?, cue? }   // a picture not yet usable
```

**Pictures are read, not glanced at.** A screenshot or clip names the rectangle that holds its evidence
(`crop`, fractions of the source) and the height of the text the voice points at in the source (`textPx`,
source pixels). The builder shows the rectangle whole and as large as the band allows, never above 1:1 of the
capture (where the push-in starts), and fills the rest of the band with the picture around it: no margins. The
render fails when `textPx × scale` is under 24 px, or when the capture is too small to fill the band without
enlarging it. Measure `textPx` on one line of the text the voice points at:

```sh
node packages/site_package/Build/Film/measure-text.mjs <picture> <x>,<y>,<w>,<h>   # a rectangle (fractions) around ONE line
# {"textPx":28,"width":2400,"height":1500,...}: ink height from the tallest letter to the lowest descender
```

`evidence: 'visual'` instead of `textPx` says the voice points at no text (a colour switch, a layout, a
photograph); the reviewer checks that claim. A picture that cannot reach 24 px from today's capture stays in the
specification as `{ pending: 'a closer capture of …' }`: the render refuses it, and `--skip-unanswered` leaves it
out of a review cut and lists it. A terminal is set in the film's own type, as large as the band allows (52 px
down to 30 px, never below), and centred in the band.

plus, on any part:

- `highlight`: the one piece of evidence the voice points at, `[x, y, w, h]` in fractions of the source picture,
  or `{ lines: [from, to] }` (indices into a terminal's `lines`). A 3 px outline in the accent; the rest of the
  picture goes to 85 %. **One per beat at most.**
- `focus`: as on the beat, for a picture of its own (hub films).
- `label`: `{ eyebrow, head }`, a label per picture (hub films).
- `cue`: the spoken word that brings this picture up (pictures after the first).

Rules the factories and the render enforce:

- Every beat has a real answer: a still or clip from a real run, a screenshot of the lab, or the lines a run
  really printed. **No answer, no beat**: the builder throws. While a run is missing, write the beat with
  `answer: null` and `pending: '…'`; `--skip-unanswered` leaves it out of a silent review cut and lists it.
- Every answer fills the answer band (1728 × 843 px). A terminal whose lines do not fit at 30 px fails: shorten
  the output to what the voice points at.
- The answer holds at least 2.5 s and at least its voice plus 0.4 s. Pictures in one beat hold 1.2 s each; a
  cue that comes sooner waits.
- The label is one line at 36 px in the top band, right-aligned; it must not touch the ask chip (shorten one of
  them); it leaves after 2.2 s, and the window title of the picture (`url`, `title` or the terminal's title,
  22 px) takes its place.
- In skill films every beat has an `ask` (R2); hub films have none.

**`close`**: at most 4 s. The line types in the centre, the address appears under it, the film ends 0.3 s after
the last word and the sound fades over 200 ms. When the close's voice is longer, the close starts at a sentence
boundary inside its line ("Open source. | Clone the skills…"): the first sentence is said over the last beat.
With no boundary that fits, the check `close-length` fails: shorten the line.

```js
close: { line: 'ddev start', address: 'typo3-lab.webconsulting.at/downloads/', say: '…' }
```

**`maxSeconds`**: skill films 75 (the factory's default), hub films 60 by default, `home` 105, `redaktion` 90. The render fails above it.

### Example: a skill film

```js
// films/remake/skills-design-system.mjs (abridged; the file is the complete proof film)
import { skillFilm } from './design-film.mjs';

export default Object.fromEntries([skillFilm({
    slug: 'design-system',                       // id skills-design-system, page /ai/agentic-skills/design-system
    name: 'Design system and frontend',          // the title, unless `title` is given
    audience: 'For frontend developers who bring a design system into TYPO3 v14.',
    music: 'bright',
    opening: {
        // The voice points at the colours switching; the recorded pointer is not drawn.
        picture: { clip: 'wp6e-shadcn-presets', segments: [[900, 6900, 1]], url: 'webconsulting-typo3-lab.ddev.site/content-types/plans-pricing/', evidence: 'visual', cursor: false },
        say: 'A design system only helps when it reaches the content elements. These four skills take it there.',
    },
    beats: [
        {
            chapter: 'Tokens, not colours',
            ask: 'These elements have hard-coded colours.',
            label: { eyebrow: 'typo3-shadcn-content-elements', head: 'Tokens, not colours' },
            answer: [
                { terminal: { title: 'Claude Code · webconsulting-typo3-lab', prompt: 'php …/audit-content-elements.php packages/desiderio | jq .summary',
                    lines: ['{', '  "elements": 244,', /* … what the run printed … */ ['muted', '$ … rg … | grep -vc …'], ['success', '0']] },
                  highlight: { lines: [13, 14] } },
                { clip: 'wp6e-shadcn-presets', segments: [[8200, 12600, 1]], url: '…/plans-pricing/', cue: 'switch', evidence: 'visual' },
            ],
            focus: 'bottom',
            say: 'shadcn/ui presets become Fluid content elements on semantic tokens. Switch the preset or go dark: every element follows.',
        },
        {
            chapter: 'A living style guide',
            ask: 'Build a style guide for this site.',
            answer: null,
            pending: 'a run of typo3-design-system-page: the page, design.md, tokens.json, the PDF',
            say: 'The agent builds a living style-guide page in your site, with design.md, tokens.json and a one-page PDF.',
        },
        // … one beat per step of the job
    ],
    // close: the clone line, github.com/dirnbauer/typo3-skills and "Open source. Clone the skills, and help us
    // improve them." are the default; pass close: { line, address, say } to change them.
})]);
```

### Example: a hub film

```js
// films/remake/lab-overview.mjs (abridged)
import { HOST, hubFilm, shot } from './design-film.mjs';

const tool = (image, head, eyebrow, cue, extra = {}) => ({ image, url: extra.url ?? '', label: { eyebrow, head }, ...(cue ? { cue } : {}), ...extra });
const closer = (head, eyebrow, cue, pending) => ({ pending, label: { eyebrow, head }, ...(cue ? { cue } : {}) });

export default Object.fromEntries([hubFilm({
    id: 'lab-overview',
    name: 'The webconsulting TYPO3 lab',
    title: 'Everything we build for TYPO3 v14',
    audience: 'One installation for agencies and their clients to click through, or download.',
    page: 2232, slug: '/resources', url: `${HOST}/`,
    music: 'bright',                             // maxSeconds: 60 by default
    opening: {
        picture: { image: shot('Frontend/frontend-feature-desiderio-home-hero-04e5dabd.webp'), url: 'webconsulting-typo3-lab.ddev.site/', textPx: 94 },
        say: 'Everything webconsulting builds for TYPO3 version 14 runs in one installation. Agencies and their clients can click through it, or download it.',
    },
    beats: [
        {
            chapter: 'Website tools',
            answer: [
                // Preset names 36 px in the source (measure-text.mjs …theme-presets….webp 0.135,0.042,0.12,0.03); the first row of presets.
                tool(shot('Frontend/frontend-feature-desiderio-theme-presets-f63d31b0.webp'), 'Desiderio: elements and themes', 'Website tools', null,
                    { focus: 'top', crop: [0.12, 0, 0.76, 0.46], textPx: 36 }),
                // Text 19–21 px at 1:1: cannot reach 24 px; the production step captures it closer.
                closer('Visual Editor', 'Website tools', 'editing', 'a closer capture of the Visual Editor on a page: toolbar and entries panel, text at least 24 px'),
                closer('Solr search', 'Website tools', 'search', 'a closer capture of the search suggestions'),
                closer('Powermail forms', 'Website tools', 'forms', 'a closer capture of the form list'),
            ],
            say: 'Website tools: 244 content elements in 15 themes, editing on the page, search and forms.',
        },
        // … AI tools, Software, Templates, Strategy
    ],
    close: { line: 'ddev start', address: `${HOST}/downloads/`, say: 'Download the lab and try it on your laptop.' },
})]);
```

## Rendering and reviewing

```sh
# Checks, one still per beat (plus the opening, the close and each beat with its label), contact sheet:
node packages/site_package/Build/Film/render-films.mjs --remake --film=<id> --review [--skip-unanswered]
# The same and a silent picture cut, for the planning thread, before any voice exists:
node packages/site_package/Build/Film/render-films.mjs --remake --film=<id> --silent [--skip-unanswered]
# The finished film with its sound, into Resources/Private/Fixtures/Films/<id>/ (needs every take):
node packages/site_package/Build/Film/render-films.mjs --remake --film=<id>
# Timings and checks of every remake, quickly:
node packages/site_package/Build/Film/render-films.mjs --remake --list
```

Output of `--review` and `--silent`, never in `Fixtures`, with the review notes (`$LAB_INTERNAL_DIR/film/`):

- `reviews/<id>/stills/NN-<chapter>-<ms>ms.png`: `00-opening` (title over the picture, 1.5 s), `01-first-beat`
  (the opening picture after the title), per beat its midpoint, `NN-…-label` (label and ask chip in place),
  `NNa…` per picture of a beat with several, `99-close` (the last frame);
- `reviews/<id>/contact-sheet.png`: all stills, three to a row so text can be judged, labelled with name and
  time (laid out in the browser: the host's ffmpeg has no `drawtext`);
- `reviews/<id>/checks.json`: failing checks, warnings, beats left out;
- `reviews/<id>/<id>-silent.mp4` with `--silent`.

### Checks

The render fails on each of these:

| check | where | rule |
|---|---|---|
| no answer | `lib/design.mjs` `answersOf` (builder throws) | R2 |
| a pending picture | `answersOf` (builder throws) | captured first |
| ask over 44 characters or 1.2 s | `askMs` | R2 |
| `answer-height`, `answer-fit` | `film.html`, measured | answer fills the 78 % band; terminal lines fit at 30 px |
| `text-size` | `film.html` via `readabilityProblems` | the text the voice points at ≥ 24 px in the frame; no enlargement beyond 1:1; terminals ≥ 30 px |
| `label` | `film.html` via `labelProblems` | one line in the top band, clear of the chip, text ≥ 36 px |
| `title-lines`, `title-caption` | `film.html` | title at most two lines, above the captions |
| `close-width`, `close-length` | `film.html`, `designTimeline` | the line fits the safe area; close ≤ 4 s |
| `max-seconds` | `designTimeline` | R4 |
| `tail` | `designTimeline`; on the sound: no silence (−70 dBFS) at the end longer than the voice's own | ≤ 0.3 s after the last word |
| loudness, true peak | `lib/sound.mjs`, measured after AAC encoding | −16 ± 0.5 LUFS, ≤ −1.5 dBTP |
| bed under the voice | `render-films.mjs`, the voice and the bed rendered alone through the same mix | ≥ 12 dB during speech |

`max-seconds`, `close-length` and `tail` rest on line lengths. While a line has no take its length is an
estimate (2.3 words a second): the problem is then printed and written to `checks.json` as an estimate and does
not stop a review cut. With the takes recorded it fails the render.

### Sound (R7)

`lib/sound.mjs`: the voice lines at their times, the voice alone brought to −16 LUFS; the music bed alone at
−22 LUFS, ducked by 12 dB under each line (250 ms attack, starting just before the line; 400 ms release); a
200 ms fade at the end; encoded to AAC, measured (`ebur128`, true peak), and when it misses, gain and limiter
ceiling are corrected and it is encoded again (at most three passes). A film still off target fails.

### Music

The music is the lab's own: `lib/music.mjs` synthesises every bed from the repository alone (plain JavaScript,
no dependency, no network, no sample; the same bed, length and seed give the same bytes). A film names its bed
with `music`: `calm` (90 bpm, D major), `focus` (84 bpm, A minor), `bright` (100 bpm, G major); `docx` is
`calm`. The render asks for a bed exactly as long as it plays (from `musicAt` to the film's end; old films: the
scenes), so its last chord, the tonic, rings out with the film. `check-music.mjs` measures the beds
(determinism, clicks, spectrum, pitches, loudness −20 LUFS, peak ≤ −3 dBFS, stereo, the ending) and exits
non-zero when one check fails:

```sh
node packages/site_package/Build/Film/check-music.mjs                    # every bed at 33, 60, 75 and 125 s
node packages/site_package/Build/Film/check-music.mjs --bed=calm --seconds=58.2
```

A finished film whose takes are no longer kept gets a new bed with `resound-film.mjs`: the voice is separated
from the film's soundtrack on this machine (Demucs in a Python environment of your own, `DEMUCS_PYTHON`),
silenced between the caption cues and mixed with the bed; the picture stream is copied. It replaces the film
only when the loudness stays within 1 LU of the old one and the bed is at least 12 dB under the voice. A film
with its takes is re-mixed with `render-films.mjs --remix` (old films) or `--remake --remix`; that writes the
English captions again, so run `translate-film-captions.mjs --film=<id>` after it.

### Narration of a remake

`skillFilm`/`hubFilm` set `audio: 'remake/<id>'`: `audio/remake/<id>/narration.json` and the takes in
`~/.cache/lab-films/audio/remake/<id>/`, so the old film's narration (and with it `--refresh-picture` of the old
film) stays intact. Use `narrate-kokoro.py` for these cuts. The historical paid generator
refuses to overwrite a recorded Kokoro script.

A new film has no earlier cut to fit: `python3 narrate-kokoro.py /path/to/models --new <id>` records first
takes of the spec's lines in the homepage voice and writes `narration.json`; it refuses when that file exists.
`motion/finish.py` treats such films (its `NEW` list) differently: there is no older picture, so the first render
is kept once in `~/.cache/lab-films/motion-masters/<id>/` as the master. After a new render of the film, delete
that folder before running `finish.py` again.

## Local screening of the 33 December cuts

The review registry selects the 33 films from the remake series. Run these commands from this directory
with the capture cache available and LAB_INTERNAL_DIR pointing to a fresh private workspace.
Outputs go to its film/reviews directory. Use a fresh directory to preserve older cuts.

```sh
node build-review.mjs --check
ids=$(node --input-type=module -e "import films from './films/remake/review.mjs'; console.log(Object.keys(films).join(','))")
node render-films.mjs --remake --spec=films/remake/review.mjs --film="$ids" --silent
node build-review.mjs
```

Open film/reviews/index.html locally. Keep the subdirectories alongside it. The player uses silent
MP4s and inline captions for file URLs. Each downloadable review MP4 also contains German and
English subtitle tracks. SPRECHERTEXTE.md pairs the English script with the German translation.
Timing is estimated until narration is recorded. Do not publish these review files.

## Narrated December series

Keep the same list of ids as above. With the recorded takes in the private audio cache,
run the following from this directory. The renderer writes the English manifests and films.
The localization pass uses the actual English speech intervals for German, Hungarian and Chinese.
It also builds the translation fragments used by the TYPO3 content translator.

```sh
node localize-series.mjs --check
node render-films.mjs --remake --film="$ids"
node localize-series.mjs
```

Run the full localization pass after any individual re-render. A partial pass with
`--film=<id>` updates the selected tracks and manifests and merges their translated texts. After deployment, seed the films
by id, then translate the affected pages and flush page caches. The home film replaces the
previous showcase video on the lab root. The old records remain hidden for rollback.

### Films of the extension topics

Events, glossary, addresses, jobs, downloads and members below `/features` have a hub film each
(`films/remake/<topic>.mjs`, pictures from `footage/<topic>/capture.mjs`). `region()` in
`footage/_tools/hub-capture.mjs` shoots a part of a page in the shape of the answer band and prints its
`textPx` and highlight rectangle, so the specification needs no crop. The downloads and members captures
register invented accounts on the demo page (`footage/_tools/demo-member.mjs`) and delete them in their
profile. Run `ddev typo3 sitepackage:purge-demo-members` afterwards; it removes the deleted rows. The form
accepts ten registrations per hour, and the members capture refuses a form that shows a newsletter field.

### Film posters

Run `node posters.mjs` to refresh the library, the portrait talk, the templates overview and the six recorded walkthroughs. For one cover use `--film=innesto` or `--film=tour-winter-tree`. Each entry in `lib/poster-topics.mjs` supplies the short topic, the Lucide glyph and an optional shorter title. When a film or walkthrough features a third-party extension, add its author or company to `extensionCredits` in the same file. Use the extension name in the credit for a task, integration or overview, with one entry per project. Check names against the feature page or the extension’s package metadata. The artwork uses the local webconsulting wordmark, Hanken Grotesk and the icon font shipped by Desiderio. It reserves the centre for the player button and fits titles before writing any images.

The renderer reads duration from the film manifest or from the walkthrough MP4 via ffprobe. It hashes library WebPs independently of the MP4. Audio, timing, subtitles and transcripts stay unchanged. Check the planned file changes with `ddev typo3 sitepackage:films:seed --posters-only --dry-run` before using `--posters-only`. The walkthroughs load their posters directly from the site package. Use `--sync-playback` only if you also intend to change autoplay settings.

### Expandable transcripts

Run `ddev typo3 sitepackage:films:seed --transcripts-only --dry-run` and then
`ddev typo3 sitepackage:films:seed --transcripts-only` to migrate the lab's
existing film records, including the translated templates overview. The dedicated
transcript block retains the original item relation so that timestamps, translations
and glossary entries stay editable. The first paragraph is always visible.
The remaining paragraphs use native details and summary elements.

### Desiderio home cut

Run `node footage/editorial/home.mjs` with the updated lab homepage in DDEV to
capture the homepage, three Desiderio presets, the skills list, three skill
searches and the [shadcn/ui Blocks directory](https://ui.shadcn.com/blocks).
The developer examples are retained for other cuts. The overview uses real
editor and page views to explain fields, layout and caching. The 237 demo
pages are the standard pages of the ten Webcon Templates sites, including
their home and error pages and excluding redirects.

For just the theme comparison, run `node footage/editorial/home.mjs --charts-only`.
This frames the dashboard's area chart and heatmap together in the style guide
and cycles through Aurora, Ember and Lagoon (dark). Both charts use the preset
tokens in this preview. The article keeps its own petrol palette. `lockFrame`
keeps the plots aligned and cuts directly between presets. Run
`node render-films.mjs --remake --film=home --refresh-picture` to update the
picture while preserving the original audio, captions and poster.

For the Innesto sequence, run this from the lab root with DDEV running before
rendering the home film on a fresh machine.

```sh
film=packages/site_package/Build/Film
bash "$film/footage/_tools/with-film-admin.sh" node "$film/footage/editorial/home-innesto.mjs"
```

The shot pairs [Blocks.so Stats 10](https://blocks.so/stats/stats-10) with
the shipped [Innesto demo](https://typo3-lab.webconsulting.at/innesto-demo/).
It captures the existing fields locally and records the heading change and
reset into the film cache. It never saves the edit or runs a new AI import.

The Lab uses the English Kokoro v1.0 voice `bm_george` from the
[homepage recording](audio/remake/home/narration.json). Model guides, practice slides,
the Lab campaign copy and the avatar talk use `homepage_voice.py`. Set
`KOKORO_MODELS` to the model directory, which defaults to `~/.cache/lab-films/kokoro-v1.0`.
To record a voiceover for an existing English subtitle track, run
`python3 homepage_voice.py captions.en.vtt 305.28 voice.wav` using the duration of
the original film in seconds. Always check pacing against the picture and the original cues.
When reapplying a motion graphic, `motion/finish.py` copies the current audio stream and
uses the original picture as the master.

The renderer checks the voice against the homepage and verifies checksums for
re-recorded takes. Run the recorder again if a cache still contains older files.

The phoneme override in `narrate-kokoro.py` reads both TYPO3 and the legacy
spoken form “typo three” with a long German o and English three. The captions keep
the product name. To refresh the voice of an unchanged cut, generate its takes and
run `node render-films.mjs --remake --refresh-audio --film=home`. The command checks
the timing, transcript and English cues before replacing the soundtrack. It preserves
the poster, video stream and caption tracks. Omit `--remake` for the older films with
opening and closing cards. Keep separately recorded walkthroughs on their own edit
timeline.

For an existing cut, use a Python
environment with kokoro-onnx 0.4.9, soundfile and numpy. Run
`python narrate-kokoro.py /path/to/models home desiderio innesto features how-we-earn`
from this directory with kokoro-v1.0.onnx and voices-v1.0.bin in the model
directory. The script applies a single pronunciation dictionary before
synthesis and fits each take to the original cue. Keep the names in their
normal spelling in the spec and subtitles. The existing word times describe
the cut, not a new forced alignment. Render home with `--workers=1` and
inspect the opening of the encoded MP4, including the title at 1.5 seconds,
the language panel at 3.7 seconds, the heading reset at 22.3 seconds and
the Element Library at 25 seconds.
Use `node posters.mjs --film=content-types` to refresh a single poster.

The cache example reports a local DDEV measurement on 13 December 2026.
ApacheBench used 50 sequential requests with keep-alive and gzip, directly
against Apache inside the web container. A warm StaticFileCache hit averaged
0.341 ms and the PHP path averaged 100.315 ms (294.2×, rounded to ≈300×).
These are server response times for this test only. Remeasure when updating
the figures. Warm the homepage and check that StaticFileCache wrote index.gz
before running the following inside DDEV.

```sh
for route in / '/?no_cache=1'; do
  ab -k -n 50 -c 1 -H 'Accept-Encoding: gzip' -H 'X-Forwarded-Port: 443' \
    -H 'X-Forwarded-Proto: https' -H 'Host: webconsulting-typo3-lab.ddev.site' \
    "http://127.0.0.1$route"
done
```

The throughput comparison uses the same local setup with ten concurrent
connections, three six-second runs per path. Use the median requests per second
for each path. On 13 December 2026 the warm file served 14,097.77, 10,306.33
and 12,971.82 responses/s. Uncached PHP served 57.97, 65.84 and 65.12.
The median ratio is 199.2×. All runs had zero failed requests and no non-2xx
responses. These counts measure homepage HTML, excluding assets, network
latency and browser rendering. They do not measure simultaneous users.

```sh
for run in 1 2 3; do
  for route in / '/?no_cache=1'; do
    ab -k -t 6 -n 200000 -c 10 -H 'Accept-Encoding: gzip' -H 'X-Forwarded-Port: 443' \
      -H 'X-Forwarded-Proto: https' -H 'Host: webconsulting-typo3-lab.ddev.site' \
      "http://127.0.0.1$route"
  done
done
```
