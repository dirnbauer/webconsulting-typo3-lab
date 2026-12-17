# Webconsulting film titles

The edit list is keyed by the Lab film ID. Each cue contains the start and
exclusive end in milliseconds, headline, optional detail, figure, unit and
section label. The default section and Lucide glyph come from the poster
catalogue. The opening, explanation and closing graphics use local assets.
Only the title strip changes in the portrait talk. The pricing film replaces
all five shots, including the Studio example at 16 seconds.

From this directory, with the project's Composer packages, Git history,
Node, Python 3, FFmpeg and ffprobe available:

```sh
npm ci
npm run lint
npm run dev
npm run build
python3 finish.py how-we-earn
python3 finish.py --publish how-we-earn
```

Studio shows the animated parts in sequence. The production renderer
generates a shared 30 fps reel. The finishing pass holds the last frame of
each animation for the remaining cue, dissolves at the cut, then copies the
original audio stream. Run the two Python commands without IDs for the
whole catalogue. Check the exports in out/ before publishing. The publish
step updates the local fixtures only. The TYPO3 command
`sitepackage:films:seed --pictures-only --dry-run` previews FAL updates for
all translations without rewriting the copy.

The baseline in finish.py pins the approved pre-title masters in Git.
The separate Templates master comes from Composer. When narration, footage
or cue times change, update the source revision and edit list together.
Keep the duration, frame rate, caption files and audio in sync. Check
subtitles and controls at phone size and in fullscreen. In wide shots leave
the bottom quarter clear. The Remotion dependencies are build tools only.
