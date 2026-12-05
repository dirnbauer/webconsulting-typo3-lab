# Film review: local-models

## Pictures-only test, iteration 1 (2026-12-05, film worker F7)

A fresh general-purpose subagent (Claude Code `Agent` tool, Opus 5.5) got only the review stills of the silent cut,
without the label stills, renamed 01.png to 11.png in an anonymous folder (`~/lab-backups/2026-12-05/f7-blind/case-s/`),
no film name, no transcript, with the prompt recorded in reviews/developer-tools.md.

Answer, verbatim:

> 1. This video is about running an open-weight AI model on your own computer and connecting it to TYPO3. It shows how much memory a model needs, Ollama listing and loading the Qwen 4 model on a MacBook Pro M1 Max, Ollama added as a provider in the TYPO3 backend, and a successful test of the Backend AI Chat on that local model. It is for TYPO3 developers and integrators, and perhaps agencies, who want to use AI in TYPO3 without a cloud service and are comfortable in a terminal.
>
> 2. What I could not read or understand:
> - Frame 01: The page behind the title is blurred, including the small label at the top and the card texts at the bottom. A faint ghost letter shows just right of "work" in the big title.
> - Frame 02: The three cards (Inkling Small, Qwen 4 35B, Hardware) are cut off at the bottom edge. Their descriptions stop mid-sentence ("with 3 billion …", "the right …"). Some icons look the same, so I couldn't tell what they mean.
> - Frame 03: The dark card at the right is cut off: "A local model in…", "Weights, a runtime with an Op…", and under "01 Model weights" a half-visible "Inkling Small". The text says 35 billion parameters at 4 bits come to about 17.5 GB, but the frame never says which model or quantisation the video goes on to use. "Unsloth" is not explained.
> - Frames 04–05: The two frames are identical, so nothing seems to happen. The "ago" of "26 seconds ago" wraps onto its own line, so the table looks broken. Unlike frames 06 and 09, these frames have no "Local models · …" chapter label, so their purpose isn't stated.
> - Frames 04–06 together: The numbers don't fit together. Frame 03 says about 17.5 GB, `ollama list` shows 35 GB and `ollama ps` shows 24 GB. Nothing says why they differ, or whether 35 GB fits the "Memory first" rule on a 64 GB Mac.
> - Frame 06: The column headers wrap onto two lines (CONTEXT, RUNNER, UNTIL sit under NAME). The green highlight box runs off the right edge. Without explanation, "16384", "mlx" and "4 minutes from now" mean little.
> - Frames 07–08: These two are also almost identical. The labels "Identifier" and "Name" are cut off at the top, and the Name help text is cut off at the right ("this provi…"). The description "Film run F7, 5 Dec 2026 …" reads like an internal production note, not something meant for the viewer. The connection itself (host URL or port for host.docker.internal) is never shown, so I can't see how TYPO3 actually reaches Ollama.
> - Frame 09: The table behind the modal is cut off and dimmed: "Configuration for the E…", "Chat (EXT:nr_mcp_age…", "Kept by sit…", "content-assistant", "GPT-5.6 Luna" and a status badge. A stray ")" sits at the left edge. The modal only says "Model: qwen4", so it isn't clear it came from the local Ollama provider set up in frames 07–08.
> - Frame 10: The jump to "Thank you, Mia" comes without any lead-in. It's unclear what Inkling Small on two DGX Sparks has to do with the Mac and Qwen example shown before.
> - Frame 11: The closing install command works on macOS and Linux only. Windows, mentioned in frame 02, gets no command. The URL appears to be a local DDEV address (ddev.site), which an outside viewer probably can't open.

### What was changed, and what not

- Frame 03: the memory paragraph is now cropped over the full width, so our diagram beside it shows whole.
- Not changed: the terminal lines wrap because they are shown verbatim (verify-film-lines.mjs) at 30 px or more; the
  numbers 17.5 / 35 / 24 GB are explained by the voice (rule of thumb, Ollama's list, what was in memory); the
  provider's description is the real record of the run, and it names host.docker.internal (the provider's endpoint
  field sits on the form's second tab, which the capture did not open; the records were removed afterwards).

## F5 round 7 (2026-12-05, finishing worker F5)

Bed `focus` (developer films share it with the skill films, `ai` and `agentic-skills`; `calm` stays with the client and editor films). Blind test A (ten frames at (i+0.5)·D/10 with the captions) and pictures-only test B (the same frames, nothing else) by fresh general-purpose subagents; frames in `~/lab-backups/2026-12-05/f5-blind/case-q2/`.

- Render `local-models-36da7535.mp4`: 44.81 s, −16.0 LUFS, −1.8 dBTP, LRA 2.7 (`focus-2`: −16.0 / −1.9). Captions 13 cues,
  widest 40/40/40/38, shortest 1.72 s. "Mia's AI Lab" stays in one cue (caption rule of round 7). Loop clean.
- Terminal numbers match the voice: `ollama list` 35 GB, `ollama ps` 24 GB, 100% GPU.
- Fixed: the nr-llm provider form's crop started inside the label "Identifier" (cut at the top); now y 0.485.
- Not fixable by crop: the form's right column hint "Human-readable display name for this prov…" is cut by the crop
  itself; a wider crop goes under 24 px. Needs a narrower capture of the form (e.g. 1100 CSS px) if it matters.
- Test A: "a guide page that shows how to run a language model on your own computer (Ollama with Qwen 4 35B) and connect
  it to TYPO3 through nr-llm, for TYPO3 developers who want AI help without sending client code to a cloud." Its points:
  `ollama list` wraps "ago", `ollama ps` wraps its header (the terminal's own lines at 52 px); the dialog names
  EXT:nr_mcp_agent while the voice says nr-llm; the thank-you card speaks of Inkling Small.
- Test B: every beat read (needs, install, in memory at 24 GB, provider form, successful test, thanks).

## F5 round 8 (2026-12-05, finishing worker F5)

- Picture refresh `local-models-c0fee851.mp4` (new opening, "Memory first", the corrected Mia card, the whole provider
  form). Against round 7's `36da7535`: the AAC stream is bit-identical (md5 of the copied stream), 1344 = 1344 frames,
  44.814 s = 44.814 s, all four caption tracks byte-identical. Every changed beat looked at at its last frame: nothing
  cut; "Memory first" sits close to the panel's top and bottom but is whole; the form shows both hints whole.
