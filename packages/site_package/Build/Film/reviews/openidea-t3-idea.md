# Film review: openidea-t3-idea

## Pictures-only test, iteration 1 (2026-12-05, film worker F7)

A fresh general-purpose subagent (Claude Code `Agent` tool, Opus 5.5) got only the review stills of the silent cut,
without the label stills, renamed 01.png to 10.png in an anonymous folder (`~/lab-backups/2026-12-05/f7-blind/case-k/`),
no film name, no transcript. Prompt:

> You are shown a short video as still frames only, in order, with no sound and no text about it. That is all you get: do not open, list or search any other file or folder, and do not use the web. […] Answer in this form, and nothing else: 1. What is this about, and for whom? (two or three sentences) 2. What could you not read or not understand? List each item with the frame number.

Answer, verbatim:

> 1. This video introduces t3-idea, a TYPO3 plugin by Patrick Gaumond for OpenIDEA. OpenIDEA is a desktop IDE in the style of IntelliJ, built in Rust and published by l0ng-ai. The video lists what the plugin adds for TypoScript, Fluid, XLIFF labels, TCA and Services.yaml, and shows that it asks for only two permissions. It also thanks the author and shows how to install OpenIDEA with Homebrew. It is aimed at TYPO3 developers, especially those who use IntelliJ-style IDEs or coding agents.
>
> 2. What I could not read or understand:
> - Frame 1: The background page and diagram are blurred, so I could not read them. Only the title and subtitle are legible.
> - Frame 2: The diagram's text is very small. The arrow labels "project.read" and "MCP (stdio)" are cramped and partly overlap the boxes. "MCP (stdio)" is never explained. I could not tell whether the publisher is "l0ng-ai" (lower-case L and zero) or "10ng-ai".
> - Frame 3: The list starts with no heading, so I had to guess that it covers TypoScript. The first line is cut off at the top. The last bullet is cut off at the bottom: "Quick fix: <INCLUDE_TYPOSCRIPT: to @import offered only when it loads the same…".
> - Frame 4: Again there is no section heading, so I had to guess Fluid. A stray bullet is cut off at the top. A character after "{namespace}" is clipped at the right edge. The last bullet is cut off: "missing partial or layout, missing required argument. Templates whose roots come…".
> - Frame 5: The left edge clips the headings ("abels (XLIFF)", "CA, Services.yaml and PHP"). The last line is cut off.
> - Frame 6: The last bullet is cut off mid-list after "composer.json: $GLOBALS['TSFE'], @inject, ObjectManager, Extbase doc…". The list of checks is incomplete.
> - Frame 7: The sed command is hard to follow unless you know shell. Nothing explains where plugin.toml lives or how to open it.
> - Frame 8: The URL is a local .ddev.site address, which viewers probably cannot reach. It is unclear why the thank-you comes before the install step.
> - Frame 9: The command line ("brew info --cask l0ng-ai/tap/openidea") is faint and partly covered by the green highlight box. Part of the output is left out with "…".
> - Frame 10: It shows only how to install OpenIDEA. No frame shows how to install the t3-idea plugin itself or how to connect it to a coding agent. The URL is again the local .ddev.site address.
> - Several frames: Terms such as TCA, XLIFF, TSconfig, stdWrap, ViewHelper and MCP are never explained, so a viewer has to know them already.

### Fixes after iteration 1

- README sections recaptured (1100 CSS px, 4 device px, 130 px white margins of the GitHub page, `readme-sections.mjs`);
  every crop starts with the section heading, ends between whole bullets and has the answer band's aspect, so no
  cut line shows (frames 3 to 6). The Labels section is shorter than the band's aspect: its capture was put on a
  taller white canvas (`readme-labels-xliff-padded.png`, no content changed).
- The 24 px side margin keeps the push-in from clipping first letters (frame 5).
- The install terminal has no highlight over the command any more (frame 9).
- Not changed: the blurred opening (the design: the title is read, not the page behind it), the local lab address
  (it is the lab's address; the films show addresses as they are, plan section 6), jargon (the voice explains each
  beat; the test has no sound), and that the plugin's own install is not shown as a picture (the voice says it:
  "then T3-Idea from its plugin list"; the screenshot A 11 joins this beat when it exists).

## Pictures-only test, iteration 2 (2026-12-05, after the fixes)

Same set-up, new fresh subagent, new anonymous folder `case-p` (10 stills). Answer, verbatim:

> 1. This video presents t3-idea, a TYPO3 plugin by Patrick Gaumond, running inside OpenIDEA, a new open-source desktop IDE written in Rust and modelled on IntelliJ IDEA. It walks through what the plugin does for TypoScript/TSconfig, Fluid, XLIFF labels, TCA, Services.yaml and PHP, shows that it asks for only two permissions, thanks the author, and ends with the Homebrew install command. It is for TYPO3 developers, especially those who use IntelliJ-style IDEs or AI coding agents.
>
> 2. What I could not read or understand:
> - **Frame 01:** The paragraph and the diagram behind the title are blurred too much to read. Frame 02 seems to show the same content clearly.
> - **Frame 01 / frame 02:** The title says "T3-Idea", but the diagram, the GitHub link and frame 08 say "t3-idea". I can't tell whether these are the same name.
> - **Frame 02:** I can't tell whether the publisher is "I0ng-ai" (capital I) or "l0ng-ai" (lowercase L). In this font they look the same. Frames 09 and 10 suggest "l0ng-ai".
> - **Frame 02:** The diagram's small print is barely readable at video size: the arrow labels "project.read" and "MCP (stdio)", the box details, and the footer "Diagram: webconsulting, from the projects' documentation (5 Dec 2026)". The "project.read" label also overlaps the edge of a box.
> - **Frame 02:** It is unclear how version 0.1.1 (t3-idea) relates to 0.1.57 (OpenIDEA) without reading closely.
> - **Frame 02:** I don't understand the "MCP (stdio)" link to the coding agent and what the agent can actually do. Nothing explains it.
> - **Frames 03 and 06:** The list touches the bottom edge of the box, so there may be more items that are cut off.
> - **Frames 03 to 06:** These are dense pages from the GitHub README, with many inline code terms (TCEFORM, `{$`, `EXT:`, `*RootPaths`, `<trans-unit>`, `$GLOBALS['TSFE']`). They are too much to read in the time one frame is likely on screen.
> - **Frame 05:** "XLIFF" is never explained.
> - **Frame 06:** "TCA" is never written out.
> - **Frame 07:** The `sed` command with escaped regular expressions is hard to parse. It is also unclear what "events" means as a permission, beyond the explanation in the file.
> - **Frame 07:** It is unclear why the plugin folder is marked "(read only)" and whether that matters.
> - **Frames 03 to 06 and 08:** The "gaumondp" in the GitHub link and "Patrick Gaumond" are the same person only by inference.
> - **Frames 08 and 10:** The address `webconsulting-typo3-lab.ddev.site` looks like a local development domain, so viewers probably cannot open it.
> - **Frame 09:** The "…" hides part of the `brew info` output. The "Install" label in the top right gives no context.
> - **Frame 10:** It isn't shown how to install the t3-idea plugin itself, only OpenIDEA.

Result: every picture's text was read; the cut lines of iteration 1 are gone. What remains is density and jargon
(the voice carries the beat), the "T3-Idea"/"t3-idea" spelling (the plugin's manifest names it T3-Idea, the
repository t3-idea; the page uses both, so the film does), and the small print of our diagram in the opening's
second picture, which the voice does not point at. For the planning thread: the README beats are dense by nature;
the real screenshots (shot list A) are the better pictures for beats 2 to 5 and replace them without a new line.
