# Narrating the TYPO3 14 project reports

The [overview](updates/scenes.txt), [Saferinternet.at](saferinternet/scenes.txt),
[Gütezeichen Österreich](guetezeichen/scenes.txt) and
[Combustion Solutions](combsol/scenes.txt) use the
[Lab homepage narrator](../audio/remake/home/narration.json). The build uses
the same British English pronunciation for TYPO3, Kokoro voice, 1.08 base
speed, calm music bed and measured loudness. The player selects a subtitle
track for the page language. Every page also has a timed transcript.

## Sources

The WebP captures used in the films show the projects on 18 December 2026. They are local
captures of the public-facing templates at 2.5 device pixels per CSS pixel.
The shot names and measured crops are in [projects.mjs](projects.mjs).

- [Saferinternet.at teaching activities](https://www.saferinternet.at/zielgruppen/schulen/unterrichtsbeispiele)
  shows the search for “Passwort”, followed by the kindergarten filter. The
  [game](https://www.saferinternet.at/zielgruppen/schulen/unterrichtsbeispiele/safer-internet-im-kindergarten/angebot-ein-passwort-ist)
  supplies the material list, instructions and handbook. The screens use a
  1250 × 680 viewport. The search counts describe the recording.
- Combustion Solutions uses the original 16-second Blender animation at
  1920 × 1080 from the project checkout. The other views show
  [burners](https://www.comb-sol.com/en/solutions/burners),
  [industries](https://www.comb-sol.com/en/industries) and the
  [office map](https://www.comb-sol.com/en/company) before and after the
  Vienna office is focused. The viewports are 1230 CSS pixels wide.
- The overview film reuses the project shots, including both fee estimates from
  the [Gütezeichen production notes](guetezeichen/README.md).

## Page images

The overview hero uses the three original project SVGs in [logos](logos).
They come from `brand-saferinternet.svg`, `guetezeichen-logo.svg` and the
Combustion Solutions site package's `Logo.svg`. Rebuild the 16:10 image with
`node packages/site_package/Build/Film/practice/overview-hero.mjs`.

Each case study has ten pairs of screenshots in its practice YAML. The
Gütezeichen and Combustion Solutions comparisons use these sources.

| Project | Earlier TYPO3 12.4.45 site | Current public site |
| --- | --- | --- |
| Gütezeichen Österreich | Project revision `0f9df65d` and the 28 July 2026 database snapshot | [guetezeichen.at](https://www.guetezeichen.at/), 18 December 2026 |
| Combustion Solutions | Project revision `1b412fd` and the 27 July 2026 database snapshot | [comb-sol.com](https://www.comb-sol.com/), 18 December 2026 |

We opened the earlier public pages locally, using cached HTML or rendering
the original templates against isolated copies of the snapshots. The old
Combustion Solutions homepage uses a frame of the archived burner film.
Its product marks come from the original project PDFs. The new homepage
shows the public animation paused during the turn.

Use the German public view for both sides, with the same task and selections.
For the quote choose B2C and 11–30 employees. Leave personal details blank
and do not submit the form. Capture the open mobile menus at 390 × 844 CSS
pixels and export at double resolution. Keep the unlabelled WebPs in
`Resources/Public/Images/DeveloperTools`. Put each language's image
description and explanation in the YAML in before/after order. Only
public views belong in this repository. Keep database snapshots, restored
applications and customer configurations outside the checkout.

## Rebuild

Install the [film tools](../README.md), Composer and Node dependencies,
Playwright Chromium, FFmpeg and cwebp. The Python environment needs
`kokoro-onnx==0.4.9`, NumPy, SoundFile, PyYAML and Pillow. Use
`KOKORO_MODELS` for the directory containing `kokoro-v1.0.onnx` and
`voices-v1.0.bin`. It defaults to `$FILM_CACHE/kokoro-v1.0`, where
`FILM_CACHE` defaults to `~/.cache/lab-films`. Use `LAB_INTERNAL_DIR` for
a writable private review directory if the internal checkout is elsewhere.

The two cuts with moving footage read
`../combsol/packages/site_package/Resources/Public/Videos/Animation/burner-variant11-explode-turn.mp4`
relative to the Lab checkout. Set `COMBSOL_BURNER` to the file when the
checkout is elsewhere. The build extracts the 480 frames for the 30 fps
timeline into a temporary directory, preserving the existing clip catalogue.

From the Lab root, select the films you are changing.

```sh
practice=packages/site_package/Build/Film/practice
python3 "$practice/project_films.py" --review saferinternet combsol updates
python3 "$practice/project_films.py" saferinternet combsol updates
ddev exec php packages/site_package/Build/Scripts/build-developer-tools-memory.php --practice --check
node --test Tests/JavaScript/PracticeFilms.test.mjs Tests/JavaScript/FilmLibrary.test.mjs
```

Each scene in `scenes.txt` has five lines. First comes the chapter and
shot name, then the English narration and the German, Chinese and Hungarian
translations. Use `|` to match a cue split in a translation. The
`--captions-only` mode refreshes the translated cues, transcript and film
introduction for an unchanged English recording. Use the
[Gütezeichen script](guetezeichen/README.md) to refresh its article images too.

## Import

Seed the pages before the films on a new installation. Preview both steps
with `--dry-run` and check which page IDs are affected on that installation.

```sh
ddev exec vendor/bin/typo3 sitepackage:seed-developer-tools --practice
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=updates,saferinternet,combsol
```

Translate the affected IDs, flush the page caches and refresh their Solr
entries. Verify playback and the transcript with
`npx playwright test Tests/E2E/practice-films.spec.js Tests/E2E/guetezeichen.spec.js`.
Check the image pairs, keyboard controls, anchors and numbered text with
`npx playwright test Tests/E2E/practice-comparisons.spec.js`.
