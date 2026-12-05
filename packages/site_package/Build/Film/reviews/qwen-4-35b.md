# Film review: qwen-4-35b

## Pictures-only test, iteration 1 (2026-12-05, film worker F7)

A fresh general-purpose subagent (Claude Code `Agent` tool, Opus 5.5) got only the review stills of the silent cut,
without the label stills, renamed 01.png to 13.png in an anonymous folder (`~/lab-backups/2026-12-05/f7-blind/case-t/`),
no film name, no transcript, with the prompt recorded in reviews/developer-tools.md.

Answer, verbatim:

> 1. This is a short demo of running the open-weight model Qwen 4 35B on your own computer with Ollama or llama.cpp. It covers the key numbers, which machines can run it, measured speeds, and a test of how well it answers TYPO3 14 questions. Its point is that you should check what the model says: it got 4 of 10 TYPO3 questions right in at least two of three runs, and it gives outdated answers with confidence. It is for TYPO3 developers who want a local coding assistant and know their way around a terminal.
>
> 2. What I could not read or understand:
> - Frame 1: The page behind the title is blurred, so I cannot read it. That is fine for a title card. The title says "on a laptop", but every terminal shot is on a 64 GB MacBook Pro M1 Max. Frame 3's table only lists a 32 GB laptop and a 128 GB MacBook Pro, so the machine actually used is not in the table.
> - Frames 4 and 5: `ollama show` gives 56.8B parameters, while frame 2 says 35 billion. Nothing explains the gap. I can only guess that it adds the 20-billion n-gram table and the 2-billion multi-token part. The size is also 35 GB here but 37.0 GB in frame 2. "26 seconds ago" wraps, so "ago" sits alone on the next line. The two frames are identical, so this shot holds for a long time.
> - Frame 6: The `ollama ps` header breaks across two lines ("CONTEXT RUNNER UNTIL" on the second), so the columns no longer line up with the values. The green box runs off the right edge. I cannot tell which "first answer" the caption "after the first answer" means. The runner is "mlx", although frame 3 recommends llama.cpp for small machines. The 24 GB here also does not clearly match any row in frame 3.
> - Frames 7 and 8: The highlighted `['', '']` is marked as wrong, but this shot does not say why. I only understood it after frame 9. Nothing explains why a short answer took 7925 tokens; I guess the hidden thinking, given `--hidethinking`. The two frames are identical.
> - Frame 9: The `sed` output starts in the middle of a sentence. You need to know TYPO3 to see that it is a deprecation message which proves frame 7's answer is the old style. "Lines 1430–1432" and "the lab's DDEV container" mean nothing to an outsider.
> - Frame 10: The Date column is cut off ("4 Decer"). "MTP", "draft depth" and "RTX Spark" are not explained, and the note itself says the source never explains "RTX Spark". There is a lot of small text for a single frame.
> - Frame 11: Nothing explains "w" and "R". I assume wrong and right. `score-table.mjs` and "the TYPO3 test set" are not introduced.
> - Frame 12: Nothing marks the FLUIDTEMPLATE answer as wrong. I could only guess it is wrong because frame 11 lists PAGEVIEW and the model scored "w w w" on it. Nothing explains what `ollama launch claude` does (an agent running on the local model?). The raw `**` markdown is left in the output.
> - Frame 13: Readable; the ending is clear.

### Result

The pictures alone carried the film's point ("check what it says"; 4 of 10). What it could not get without sound
(why `['', '']` is wrong, why FLUIDTEMPLATE is wrong, what "w"/"R" mean) is what the voice says over those beats.
Terminal lines wrap because they are verbatim; the page's tables run past 960 px (the page scrolls them), which is
the page's matter. Not changed.

## F5 round 7 (2026-12-05, finishing worker F5)

Bed `focus` (developer films share it with the skill films, `ai` and `agentic-skills`; `calm` stays with the client and editor films). Blind test A (ten frames at (i+0.5)·D/10 with the captions) and pictures-only test B (the same frames, nothing else) by fresh general-purpose subagents; frames in `~/lab-backups/2026-12-05/f5-blind/case-j5/`.

- Not finished: the render fails its sound check, "576 ms of silence at the end; at most 300 ms". The film is 74.95 s
  (limit 75, the generator's estimate was 72.5 s). The `focus` bed is audible to 73.55 s (`focus-1`; `focus-2` to 71.66 s,
  `calm` to about 73.0 s), so its last 1.4 s have no music and the close take's own 286 ms of quiet shows. Every beat ends
  400 ms after its voice; there is no picture time to take out.
- Proposed (voice, not changed by me), together about 2.3 s, to about 72.7 s:
  - line 3: "With Ollama it is one command. It lists 35 gigabytes; on this 64-gigabyte MacBook Pro it took 24 in memory."
    (instead of "Ollama lists the model at 35 gigabytes", about 1.3 s);
  - line 7: "As your coding agent's model, asked about TYPO3 14, it said FLUIDTEMPLATE; the answer is PAGEVIEW."
    (instead of "It can also be your coding agent's model. Asked about …", about 1.0 s).
- Terminal numbers match the voice: 35 GB listed, 24 GB in memory, 41.20 tokens/s, "4 of 10".
- Tests on the scored file of 22:51 (the picture has been changed since: new opening and speeds table):
  - A: "Qwen 4 35B, an open model, and a page on running it locally for TYPO3 work, for TYPO3 developers; it runs,
    but its TYPO3 14 knowledge is unreliable." Its points: `ollama show` says 56.8B parameters against 35B in the name;
    the card's 37.0 GB against 35 GB listed (GB vs GiB, not said); the speeds table's date column cut ("4 Decem…",
    replaced since); the R/w grid has no legend.
  - B: every beat read, including 41.20 tokens/s, "4 of 10" and the FLUIDTEMPLATE answer read as wrong.

## F5 round 8 (2026-12-05, finishing worker F5)

- Render `qwen-4-35b-afba4c95.mp4` with the three shorter lines: 71.74 s (limit 75; the bed is audible to 73.55 s),
  −16.0 LUFS, −1.9 dBTP, LRA 2.5; ends 89 ms after the last sound (limit 300). With the other take `focus-2` it would
  end 576 ms after: that take is not used. Captions 18 cues in en, de, zh, hu, widest 42/40/42/42, shortest 1.97 s.
  Loop: no decode error, no dead beat, no silent tail.
- Terminal numbers match the voice: 35 GB listed, 24 GB in memory, 41.20 tokens/s; the speeds table shows the lab's
  40.1–45.2 and 43.9–44.3 tok/s ("our M1 Max wrote 40 to 45"); "4 of 10".
- The speeds table at the end of its push-in: outermost text 9 px inside the panel's left edge and 14 px inside its
  right edge (1920 frame), with the 96 px black margin outside: whole and readable. More margin would take the rows
  under 24 px, so it stays.
- Test A (case-j8): "Qwen 4 35B, an open model you can run on your own computer, presented through a guide page for
  TYPO3 developers; it runs at 40–45 tokens/s but gets only 4 of 10 TYPO3 questions right, so check what it says."
  Points: the card's 37.0 GB against 35 GB listed; "RTX Spark" against "DGX Spark" (the page's own wording); no
  legend for R/w; the right answer PAGEVIEW is only spoken.
- Test B: every beat read (figures, which machines, installed at 35 GB, 41 tok/s answer, speeds incl. the lab's rows,
  4 of 10, FLUIDTEMPLATE read as wrong).
