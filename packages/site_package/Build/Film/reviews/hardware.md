# Film review: hardware

## Pictures-only test, round 2 (2026-12-05, film worker F7, after the rebuild around the diagram)

A fresh general-purpose subagent (Claude Code `Agent` tool, Opus 5.5) got only the review stills of the silent cut,
without the label stills, renamed 01.png to 09.png in an anonymous folder (`~/lab-backups/2026-12-05/f7-blind/case-u/`),
no film name, no transcript, with the prompt recorded in reviews/developer-tools.md.

Answer, verbatim:

> 1. This is about which of four machines (Mac Studio, two DGX Sparks, MacBook Pro M5 Max, and a Mac Pro 5,1 with an RTX 3090) can hold which local language model in memory, and which TYPO3 job each one suits. It is for TYPO3 developers or agencies who want to run models like "Inkling Small" or Qwen 4 on their own hardware rather than in the cloud. It ends with an Ollama command and a link to the full page.
>
> 2. What I could not read or understand:
>    - **Frame 01:** The background is too blurred to read. Only the title and subtitle over it are legible.
>    - **Frame 02:** The zoom crops the left edge, so the machine names and specs are cut off ("ac Studio", "3 unified", "vo DGX Sparks", "acBook Pro", "x, 128 GB", "090 and DDR3"). "Spa…" on the right is cut off too, and so is the source line at the bottom.
>    - **Frames 02–07:** These terms are never explained:
>      - "Inkling Small": I don't know what model this is.
>      - NVFP4, MXFP4 and BF16.
>      - The "ConnectX-7 cable".
>      - "the n-gram table".
>      - "as the page gives it": it is unclear which page is meant.
>    - **Frames 02–07, Mac Pro row:** The "card 24 GB" box has a green outline but no green fill, and it shows no size. I can't tell how much of Qwen 4 fits on the card, or whether the outline means "fits" or something else.
>    - **Frames 03–07:** The source line at the bottom is very small, low-contrast grey and hard to read. The URL at the top right is small too.
>    - **Frames 04–07:** The highlight moves MacBook Pro (03), then Mac Studio (01), then DGX Sparks (02), then Mac Pro (04). Without sound I can't see why it follows that order instead of 01 to 04. In some frames the bars also switch between two shades of green, and it isn't clear whether that means anything.
>    - **Frame 08:** "nr-llm" is not explained. The sudden switch to a white table is jarring, but the text is readable.
>    - **Frame 09:**
>      - The command `ollama run qwen4 --verbose` shows no output.
>      - It doesn't say which machine it runs on.
>      - It doesn't say what `--verbose` adds.
>      - The domain shown here (typo3-lab.webconsulting.at) differs from the one in frames 03–08 (webconsulting-typo3-lab.ddev.site). It is unclear which one is the real address.

### Fixed after it

- Frame 02 (the opening picture filling the whole 16:9 frame cut the diagram's sides): the opening now uses the
  diagram on a 16:9 canvas of its own background colour (`hardware-four-machines-16x9@3x.png`); names whole.
- Not changed: the order of the highlights follows the voice (laptop first, as the page's job table); the two shades
  of green are the builder's 85 % dimming outside the highlight; the Mac Pro's card has no fill because the page gives
  no size for the build there (the outline marks that Qwen 4 fits on the card, as the row's text says).

## F5 round 7 (2026-12-05, finishing worker F5)

Bed `focus` (developer films share it with the skill films, `ai` and `agentic-skills`; `calm` stays with the client and editor films). Blind test A (ten frames at (i+0.5)·D/10 with the captions) and pictures-only test B (the same frames, nothing else) by fresh general-purpose subagents; frames in `~/lab-backups/2026-12-05/f5-blind/case-r8/`.

- Bed changed from `calm` to `focus` (developer film). Render `hardware-702cf96b.mp4`: 54.11 s, −16.1 LUFS, −1.8 dBTP, LRA 2.7
  (`focus-2`: −16.0 / −1.9). Captions 12 cues, widest 42/40/40/41, shortest 1.67 s (de: "Zwei verkabelte DGX Sparks sind
  der stets laufende Modellserver eines Teams." to fit). Loop clean; no text cut at an edge.
- Phone size (frames scaled to 390 px wide), per beat, from the label, the caption and the large text alone:
  - Memory first: no machine outlined; the label "What fits into the memory" and the caption say what the bars are;
    "Green: the build's download size" is too small to read. Partly.
  - MacBook Pro: outline clear, the label names the machine and 128 GB, the bar's "37 GB" is just readable; that it is
    Qwen 4 comes from the caption only (the grey line under the row cannot be read). Machine and bar yes, figure partly.
  - Mac Studio: outline, label and the bar's "Inkling Small, NVFP4: 170.8 GB" readable; the caption's "largest model"
    is tied to it by the bar. Yes.
  - Two DGX Sparks: outline, label and "≈ 85 GB" on each bar readable, Spark 1 to Spark 2 joined; which model is split
    (Inkling Small) is only in the grey line. Machine and bar yes, model no.
  - Mac Pro: outline and label clear; "card 24 GB" next to an empty outlined box reads as "nothing here", and what fits
    (Qwen 4 at 3 or 4 bits) is only in the grey line. Machine yes, bar and figure no.
  - Which machine for which job: the table reads at 390 px. Yes.
  The labels carry the machine for 2.2 s, then only the outline and the 6 px bold name do. Suggestion for the diagram's
  owner: put what fits into the bar (as the Mac Studio row does: "Inkling Small, NVFP4: 170.8 GB") for the other rows,
  and give the Mac Pro card a fill with its figure.
- Test A: "a page about which of four machines can hold which local model and which TYPO3 job each suits, for TYPO3
  developers and agencies." Its points: the empty Mac Pro boxes; "measured on an M1 Max" in the M5 Max row; 37 GB versus
  ~25 GB; unexplained NVFP4/MXFP4/ConnectX-7.
- Test B: all four highlights and the jobs table read, in the voice's order (03, 01, 02, 04).

## F5 round 8 (2026-12-05, finishing worker F5)

- Picture refresh, twice. First `4db6a3c0` with the capture worker's pictures; then the page worker changed three
  texts of `hardware-four-machines.svg` (23:23, newer than the 23:16 render): the key line, the MacBook line and the
  Mac Pro line. Re-rendered the SVG alone the way `capture/svg-png.mjs` does (viewBox size, 3 device px, transparent)
  and rebuilt the two canvases (band 4579 × 2234 at (129, 67), 16:9 4320 × 2432 at (0, 166), colour #111827; the
  rebuild reproduces the old canvases pixel for pixel from the old render). Only three text bands changed, each
  inside its own row, so the outlines still sit on their rows and the sizes hold.
- `hardware-9b7899bc.mp4` against round 7's `702cf96b`: AAC stream bit-identical, 1623 = 1623 frames, 54.105 s,
  all four caption tracks byte-identical.
- The film's diagram and the page's file agree: the film shows "Green: the build, with the size the page gives.",
  "Ollama; the 25 GB measured on an M1 Max · Inkling Small does not fit at 4 bits" and "llama.cpp; 20.5 GB in memory,
  the n-gram table stays outside the card", as the SVG's text elements do; all other texts unchanged and equal.
- 390 px, per beat: Memory first: the key line is still too small; partly. MacBook Pro: "Qwen 4" in the bar and
  "37 GB download, ≈ 25 GB in memory" beside it: yes. Mac Studio: yes. Two DGX Sparks: "Inkling Small ≈ 85 GB" in
  each bar: yes. Mac Pro: filled card with "card 24 GB: Qwen 4 UD-IQ4_XS, 20.5 GB": yes (the build name is small).
  Job table: yes.
