# Shot list: pictures only the owner's screens and machines can give (Developer tools films)

For the films `openidea-t3-idea` and `t3-code` and their pages: what an agent captures on this Mac. Written by
the film worker F7 on 2026-12-05. Usable in about half an hour by the owner, or by an agent he lets steer his
screen. On 2026-12-05 another agent started taking the OpenIDEA and T3 Code screenshots of sections A and B on
this machine; what it delivered is in `packages/site_package/Build/Film/footage/{openidea-t3-idea,t3-code}/shots/shots.md`.
Take from this list only what is still missing there.

## Rules for every picture

- **Window:** 1920 × 1200 points on a Retina display (3840 × 2400 pixels, "2x"), the app maximised to that size
  (not full screen with the menu bar hidden: the window title must show). Light theme. Font size of the editor
  at least 15 pt, so code is readable after the films crop to it.
- **Project:** the neutral demo project `~/projects/film-runs/dev-tools-demo/` (fictional "Alder & Pine
  Woodworks", git repository on `main`, no remote, `README.md` and `TASKS.md` say what is in it), or the lab's
  own files for OpenIDEA where noted.
- **Must not be visible:** tokens and API keys (OpenIDEA's MCP token, T3 Code pairing links and codes), any mail
  address, other projects' names in recent-project lists, sidebars or tabs, other T3 Code threads, usage and
  plan figures, notifications, the owner's commit panel of this lab. If one shows: take the picture again; crop,
  never paint over.
- **File names:** `NN-<slug>.png`; a step and its result as `NNa-…` and `NNb-…`. Save into
  `packages/site_package/Build/Film/footage/<film>/shots/` and add a line per picture to `shots.md` there:
  file, app and version, project file and line, what it shows, the rectangle of the evidence as fractions
  `x,y,w,h` of the picture.
- Capture with `⌘⇧4`, then Space, then click the window (window shadow off: hold ⌥ while clicking), or
  `screencapture -o -l <windowid> NN-slug.png`.

## A. OpenIDEA with T3-Idea 0.1.1 (film `openidea-t3-idea`, page `/developer-tools/openidea-t3-idea/`)

Open `~/projects/film-runs/dev-tools-demo/` as a project (File › Open). Wait until indexing ends (status bar).
T3-Idea's README and `plugin.toml` name the supported files: TypoScript and TSconfig, Fluid, XLIFF, TCA,
Services.yaml, PHP; one picture per file type at least.

| # | File | Steps | Evidence (what must be readable) |
|---|---|---|---|
| 01 | `Configuration/TypoScript/Drafts/footer.typoscript` | open the file; hover the problem marker at line 14 (or open the Problems view) | the problem marker and its message about the unclosed block; TYPO3's own syntax scanner reports `brace.missing` at line 14 |
| 02a/b | `Configuration/Sets/DemoSite/setup.typoscript` | put the cursor at the end of the comment line `# page.20: …`, new line, type `page.20 = ` and wait for completion | (a) the typed line; (b) the completion list of content object types |
| 03 | same file, line `footerNote.value = {$demoSite.footer.note}` | hover `{$demoSite.footer.note}` or ⌘-click it | that the constant resolves to the site setting in `settings.definitions.yaml` |
| 04 | `Configuration/Sets/DemoSite/page.tsconfig` | hover `TCEFORM` or complete a property under `mod.web_layout` | TSconfig is recognised (highlighting, hover or completion) |
| 05a/b | `Resources/Private/Templates/Pages/Default.fluid.html` | ⌘-click `partial="Teaser"` | (a) the cursor on the partial name; (b) `Partials/Teaser.fluid.html` open |
| 06 | same template | ⌘-click `<demo:readingTime` or hover it | navigation to `Classes/ViewHelpers/ReadingTimeViewHelper.php` or its arguments |
| 07 | `Resources/Private/Templates/Partials/Teaser.fluid.html` | hover `demo_site.messages:teaser.readmore` | the plugin's message that the label key does not exist (the file defines `teaser.readMore`) |
| 08 | `Resources/Private/Language/locallang.xlf` | look at the gutter of `teaser.readMore`, or hover it | that `it` lacks this translation |
| 09 | `Configuration/TCA/tx_demosite_teaser.php` | hover `'type' => 'link'` or complete a key under `'config'` | TCA support (hover text or completion) |
| 10 | `Configuration/Services.yaml` | put the cursor on the `event.listener` tag, open the quick fixes (⌥↩) | the action that moves the tag to a PHP attribute (0.1.1 change notes) |
| 11 | Settings › Plugins › T3-Idea | open the plugin's detail page | version 0.1.1, author, the two capabilities `project.read` and `events` with their reasons |
| 12 | (optional) Settings › Agents › MCP › IDE Server | switch the server on, do not reveal the token | the server on; then in a terminal `claude mcp add openidea …` as the page documents and one agent call of `get_file_problems` (keep the transcript) |

## B. T3 Code (film `t3-code`, page `/developer-tools/t3-code/`)

Add `~/projects/film-runs/dev-tools-demo/` as a project. Use a fresh window with no other project in the
sidebar (or hide the others). Agent: any installed coding agent; permission mode as noted.

| # | Steps | Evidence |
|---|---|---|
| 01 | New thread, type the task "Add a TCA column for the teaser image" (from `TASKS.md`), choose "new worktree", send | the thread with its worktree branch name |
| 02 | Second new thread, "Fix the teaser partial", new worktree, send | two threads in the sidebar, both running |
| 03 | When thread 1 has finished: open its diff | the diff of `tx_demosite_teaser.php` (the new `image` column) |
| 04 | Thread 2's diff | the partial: `{teaser.target_page}`, `teaser.readMore` |
| 05 | Thread 1: commit (the repo has no remote, so "Create pull request" is not available: show the commit) | the commit dialog or the committed state |
| 06 | Permission menu set to "Supervised"; ask thread 2 to run `php -l Resources/Private/Templates/Partials/Teaser.fluid.html`… or any command, so the approval card shows | the approval card with the command |
| 07 | Settings › About | the version |
| 08 (phone, optional) | Phone app connected to this host (T3 Connect or LAN pairing), the same approval card; screenshot on the phone | the card on the phone; **no pairing code, no account name** |

## C. Machines: not needed

The owner decided on 2026-12-05 that no measurement is taken on his machines (Mac Studio, DGX Sparks, MacBook Pro
M5 Max, Mac Pro). The films `inkling-small` and `hardware` are built from the pages, our diagrams and the
measurements others published, with their names and dates. The only local-model measurement of the project is the
Qwen 4 run on this MacBook Pro M1 Max 64 GB (report `films-f7-developer-tools-films.md`).
