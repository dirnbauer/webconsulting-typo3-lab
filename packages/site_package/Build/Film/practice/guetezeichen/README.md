# Gütezeichen Österreich website relaunch

The film uses the Lab homepage voice from [its narration file](../../audio/remake/home/narration.json),
the shared TYPO3 pronunciation, the Lab renderer and the calm soundtrack.
The eight WebP captures show the public website on 18 December 2026.

- [Costs and services](https://www.guetezeichen.at/unternehmen/kosten/) supplies the opening and the sections for editors.
- [Criteria](https://www.guetezeichen.at/unternehmen/kriterien-1/) shows the PDF panel.
- [The quote form](https://www.guetezeichen.at/registrieren/) shows 1–3 and 11–30 employees at the same scroll position. No request was submitted.
- [The directory](https://www.guetezeichen.at/zertifizierte-websites/guetezeichen/), [a public certificate](https://www.guetezeichen.at/zertifikate/shopzertifikat/wwwbrillenladende/) and [the blog](https://www.guetezeichen.at/blog/) use a 1100 × 496 CSS pixel viewport at 2×. The other captures use 1440 × 910 at 2×.

## Rebuild

Install the Lab dependencies and the [film tools](../../README.md), including
Chromium, FFmpeg and cwebp. The Python environment needs Pillow, PyYAML,
kokoro-onnx 0.4.9, NumPy and SoundFile. Set `KOKORO_MODELS` to a directory
with `kokoro-v1.0.onnx` and `voices-v1.0.bin`. It defaults to
`~/.cache/lab-films/kokoro-v1.0` when `FILM_CACHE` is unset.
Run from the Lab root.

```sh
python3 packages/site_package/Build/Film/practice/guetezeichen.py
ddev exec php packages/site_package/Build/Scripts/build-developer-tools-memory.php --practice
node --test Tests/JavaScript/GuetezeichenFilm.test.mjs
```

Each group of five lines in [scenes.txt](scenes.txt) contains the chapter
and shot, followed by English, German, Chinese and Hungarian. The English
line is spoken. A vertical bar in a translation marks a cue break within
one spoken line. Use `--captions-only` for translation or introduction
changes and `--heroes-only` for article images. Review the cut before
importing the page and the film into TYPO3.

```sh
ddev exec vendor/bin/typo3 sitepackage:seed-developer-tools --practice --dry-run
ddev exec vendor/bin/typo3 sitepackage:seed-developer-tools --practice
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=guetezeichen
```

Translate the affected page IDs reported by the seed, flush their page caches
and refresh their Solr entries. Verify the article and the overview with
`npx playwright test Tests/E2E/guetezeichen.spec.js`.
