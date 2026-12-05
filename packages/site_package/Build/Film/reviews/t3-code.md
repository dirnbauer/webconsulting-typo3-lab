# Film review: t3-code

## Pictures-only test, iteration 1 (2026-12-05, film worker F7)

A fresh general-purpose subagent (Claude Code `Agent` tool, Opus 5.5) got only the review stills of the silent cut,
without the label stills, renamed 01.png to 11.png in an anonymous folder (`~/lab-backups/2026-12-05/f7-blind/case-m/`),
no film name, no transcript, with the same prompt as for `openidea-t3-idea` (reviews/openidea-t3-idea.md).

Answer, verbatim:

> 1. This is a short walkthrough of T3 Code, an open-source app for running coding agents such as Claude Code and Codex. One host computer runs the agents, and you follow the same threads on desktop, web and phone. It is aimed at TYPO3 developers and agencies who already pay for those agents. It covers installing with Homebrew, one thread and worktree per task, permission modes, reviewing the diff before a commit, and connecting a phone through T3 Connect. It ends with a thank-you to Theo and the install command.
>
> 2. What I could not read or understand:
> - Frame 1: The page behind the title is blurred, so its text and diagram can't be read.
> - Frame 1: The name "T3 Code" is easy to confuse with TYPO3, which is often shortened to "T3". Until frame 2 I couldn't tell if this was a TYPO3 product or a separate tool.
> - Frame 2: The heading at the top is cut off. Only "What T3 Code is" can be pieced together.
> - Frame 2: The diagram is small enough that its labels are hard to read at normal viewing size.
> - Frame 2: "ACP agent" is not explained.
> - Frame 3: The command line `$ brew info --cask t3-code` is faint and partly hidden behind the green highlight box.
> - Frame 3: It is unclear whether this is a beta. The terminal shows "T3 Code (Beta).app", while frame 2 says "current release 0.1.13".
> - Frame 4: The steps start at 2, so step 1 is never shown.
> - Frame 4: The address ends in "#install", but the content is about how to work with it, not how to install it.
> - Frame 4: "the TCA change" and "the template fix" appear as if already introduced, but no earlier frame mentions them.
> - Frame 4: These terms are not explained: TCA, worktree, "reseed in DDEV", and "Auto lets the provider's own review decide".
> - Frame 4: "test a worktree's change there once you have brought it in" doesn't say how you bring it in.
> - Frame 5: The heading of step 2 is cut off at the top.
> - Frame 5: Step 4 is cut off at the bottom, mid-sentence.
> - Frame 6: "Extbase controller" and "Fluid template" are TYPO3 jargon and are not explained.
> - Frame 6: "let Claude hand a task to Codex" doesn't say how this is done.
> - Frames 7 and 8: The diagram is cropped on the left, so "T3 Code" shows as "3 Code", "One" as "ne" and "The" as "he". In frame 8 the right edge of the boxes is cut off too.
> - Frames 7 and 8: The two frames look almost the same, and there is no visible reason for showing both.
> - Frames 7 and 8: "T3 Connect", "Tailscale", "LAN pairing" and "needs HTTPS route" are not explained.
> - Frame 9: The heading is cut off at the top.
> - Frame 9: The text of step 3 is cut off at the bottom.
> - Frame 9: It is unclear what "t3 up" is, or where it is run.
> - Frame 9: The "pick the host's environment" step is unclear.
> - Frame 9: The green "T3 Code · Connect your phone" label is a different style from the web addresses shown in other frames.
> - Frame 10: Theo is not introduced before this frame, so "Theo (t3.gg)" means nothing without prior knowledge.
> - Frame 10: The "T3 Code on GitHub" button has no visible link address.
> - Frame 11: The address shown is a local ".ddev.site" development address. Viewers probably can't open it.
> - Frame 11: The install command is for macOS only. There is no command for Windows or Linux, although frames 2, 7 and 8 list those platforms.

### Fixes after iteration 1

- The opening crop starts above its heading; the steps beats show steps 2 to 4 whole (the page is 2880 px wide, so
  a window is at most 1405 px tall; it now ends between whole steps); the phone steps show heading to step 3 whole;
  the diagram is no longer cropped at its sides; the install terminal has no highlight over the command; the steps
  beats no longer name the `#install` anchor.
- Not changed: the blurred opening, the lab's address, jargon, and that only the macOS command is typed in the
  close (the voice says "Windows and Linux: see the page"; the beat before names winget and the .deb as the page does).

## Pictures-only test, iteration 2 (2026-12-05, after the fixes)

Same set-up, new fresh subagent, new anonymous folder `case-q` (11 stills). Answer, verbatim:

> 1. What is this about, and for whom?
> The video introduces T3 Code, an open-source desktop, web and phone app from T3 Tools (MIT licence) that controls coding agents such as Claude Code and Codex. It explains threads, worktrees, permission modes, review and commit, and connecting a phone through T3 Connect, and it ends with a thank-you to Theo and the Homebrew install command. It is aimed at TYPO3 developers and agencies that already pay for Claude or Codex and want to run several agents side by side from any device.
>
> 2. What could you not read or not understand?
> - Frame 1: The text and diagram behind the title are blurred and cannot be read. This looks deliberate.
> - Frame 2: Several agent names mean nothing without context: "fx", "Pi", "Muse Code" and "any ACP agent". ACP is never explained.
> - Frame 2: The diagram on the right is too small to read comfortably here. It only becomes readable in frames 7 and 8.
> - Frame 3: The "…" means part of the brew output was left out, so I cannot tell what is missing. It is also unclear why the app is called "(Beta)" when the version shown is 0.1.13.
> - Frames 4 and 5: The steps start at 2. Step 1 is never shown, so I don't know what comes first or what this list of steps is called.
> - Frames 4 and 5: Some terms are never explained: "TCA", "reseed in DDEV", and "the template fix" (which template?). I also don't understand how "Auto lets the provider's own review decide" differs from Full access.
> - Frame 4: The last sentence is unclear. I don't know how you "bring in" a worktree's change to the main checkout.
> - Frame 5: This is the same screen as frame 4, only greyed out with step 3 highlighted. Without sound I cannot tell why step 3 is singled out.
> - Frame 6: The page assumes the viewer knows "Extbase controller" and "Fluid template". I also don't know which site has "all four languages".
> - Frames 7 and 8: These show the same diagram twice. The host box is numbered "01", but there is no 02, so the numbering seems pointless. The caption "the projects' documentation" does not say which projects.
> - Frame 9: "run t3 up" is given without saying where the `t3` command comes from. The heading in the top right is a styled label, while the other frames show a URL there.
> - Frame 10: "Theo (t3.gg)" assumes the viewer knows who Theo is. "Treat a dropped frame as a bug" is unclear to anyone outside UI work.
> - Frames 4–6, 10 and 11: The URL webconsulting-typo3-lab.ddev.site looks like a local DDEV address. Viewers probably cannot open it.

Result: every picture was read; the cut headings and steps of iteration 1 are gone. What remains is the page's own
wording (jargon, "Beta" in the app's name as Homebrew records it), the intended repetition of beat 3's picture with
step 3 highlighted (the voice says why), and the diagram shown as two stills of one beat. Open point for the page
(not the film): the diagram's "01" without a "02" (WP10's diagram).
