# Film review: developer-tools

## Pictures-only test, iteration 1 (2026-12-05, film worker F7)

A fresh general-purpose subagent (Claude Code `Agent` tool, Opus 5.5) got only the review stills of the silent cut,
without the label stills, renamed 01.png to 07.png in an anonymous folder (`~/lab-backups/2026-12-05/f7-blind/case-r/`),
no film name, no transcript. Prompt:

> You are shown a short video as still frames only, in order, with no sound and no text about it. That is all you get: do not open, list or search any other file or folder, and do not use the web. […] Answer in this form, and nothing else: 1. What is this about, and for whom? (two or three sentences) 2. What could you not read or not understand? List each item with the frame number.

Answer, verbatim:

> 1. **What is this about, and for whom?**
> The video introduces three developer tools for TYPO3. The first is OpenIDEA, a desktop IDE, with a t3-idea plugin that adds TypoScript, Fluid, XLIFF and TCA support. The second is T3 Code, one place to run coding agents such as Claude Code and Codex, which you can also follow from the web or a phone. The third is local open-weight models run with Ollama, shown on a MacBook Pro. It is meant for TYPO3 developers and integrators who want to work with AI coding agents and local models, and it points them to a "developer-tools" page of a webconsulting TYPO3 lab.
>
> 2. **What I could not read or understand:**
> - Frame 01: the three cards behind the title are blurred too much to read. This is probably on purpose, since frame 02 shows them sharp. "One desk for coding agents" is a figure of speech, and I only understood it after frame 04.
> - Frame 02: the left card is cut off at the left edge of the picture and the right card at the right edge. T3 Code and Local models use the same sparkle icon, so the icons don't tell them apart. I don't know "Inkling Small" or "Qwen 4 35B", and I don't know who Patrick Gaumond is.
> - Frame 03: the label "project.read" runs into the arrowhead and the border of box 02. The label "MCP (stdio)" sits on the border of box 02, so "MCP" is partly covered. MCP itself is never explained. The second capability, "events", is not explained either. The lower half of all three boxes is empty.
> - Frame 04: I don't know what "T3 Connect", "Tailscale" or "LAN pairing" mean, and "needs HTTPS route" is unclear: what route, set up by whom? Only the host box has a number (01), while the three app boxes have none, unlike frame 03. All arrows point from the host to the apps, but the phone app is supposed to send approvals back.
> - Frame 05: the command runs "qwen4" with no size, while frame 02 names "Qwen 4 35B", so I can't tell whether this is the same model. The answer is only a three-line piece between "..." marks, so I can't judge whether the TCA it wrote is correct. The prompt line is small and grey, while the code fragment is very large and pushed far to the right. "eval rate: 41.20 tokens/s" means nothing to a viewer without a comparison: is it fast or slow? I don't know the "--hidethinking" flag.
> - Frame 06: the right column runs past the edge of the panel, and "themes." in the desiderio row is clipped. None of the three tools from frames 02 to 04 appears in this table, so I don't see how it connects to the rest of the video. "nr-llm", "Content Blocks", "Fluid 5" and DDEV are not explained.
> - Frame 07: the ending shows only "ollama run qwen4", which covers one of the three tools. The address ends in ".ddev.site", which looks like a local development address, so I doubt a viewer could open it.

### Fixes after iteration 1

- Frame 02: the opening crop now takes the page's full width, so the push-in no longer cuts the outer cards.
- Frame 06: the table crop ends just before the third column and keeps "themes." whole.
- Diagram details (arrow labels in our diagrams of WP10, "01" without "02") are the diagrams' own; noted for the
  diagrams' owner, not changed here. Jargon and the meaning of the numbers are carried by the voice.

## F5 round 7 (2026-12-05, finishing worker F5)

Bed `focus` (developer films share it with the skill films, `ai` and `agentic-skills`; `calm` stays with the client and editor films). Blind test A (ten frames at (i+0.5)·D/10 with the captions) and pictures-only test B (the same frames, nothing else) by fresh general-purpose subagents; frames in `~/lab-backups/2026-12-05/f5-blind/case-y1/`.

- Render `developer-tools-8c45279f.mp4`: 50.70 s, −16.1 LUFS, −1.8 dBTP, LRA 2.4 (`focus-2`: −16.0 / −1.8). Captions 15 cues
  in en, de, zh, hu, widest 40/40/36/42 columns, shortest 1.86 s. Loop: no decode errors, no dead beat, no silent tail,
  largest 0.1 s brightness step −39.1 at 11.6 s (the opening's veil lifting).
- Fixed: the packages table. At 0.875 its second column touched the right edge at the end of the push-in; at 0.9 the
  third column (cut by the page itself, the table scrolls there) peeked in. The crop is now 0.874 wide and the push-in is
  centred on it (`focus` = the crop), so the right edge stays between the second column's ink (0.8583) and the third's
  (0.8764) for the whole beat; text 28 px.
- The terminal shows "eval rate: 41.20 tokens/s", as the voice says.
- Test A: "a set of three developer tools for TYPO3 — OpenIDEA with t3-idea, T3 Code and local models — for TYPO3
  developers who use or want AI coding agents." Its points: blurred title background (intended); T3 Code and Local
  models share one icon on the overview card (page); the diff is named, never shown; the local DDEV address.
- Test B: all ten frames read, every beat named (overview, OpenIDEA diagram, T3 Code diagram, Ollama on a laptop at
  41 tokens/s, the packages table); "Check what it says" has no picture of a check (voice only).
- Open: the two diagrams may be replaced by application screenshots (planned picture refresh).
