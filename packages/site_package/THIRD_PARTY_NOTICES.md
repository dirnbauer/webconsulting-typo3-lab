# Third-party notices

`webconsulting/site-package` is licensed GPL-2.0-or-later (see `LICENSE`), copyright
webconsulting GmbH. The material below was not written by webconsulting and keeps its own
licence. Each notice travels with the package.

| Item | Upstream | Version | Licence | Where |
|---|---|---|---|---|
| [Hanken Grotesk](#hanken-grotesk) | [marcologous/hanken-grotesk](https://github.com/marcologous/hanken-grotesk) | not recorded | OFL-1.1 | `Resources/Public/Backend/Fonts/` |
| [Inter](#inter) | [rsms/inter](https://github.com/rsms/inter) | not recorded | OFL-1.1 | `Resources/Public/Css/Backend/fonts/` |
| [Archify viewer](#archify) | [tt-a1i/archify](https://github.com/tt-a1i/archify) | 3.2.0 (`208acba`) | MIT | `Resources/Public/Diagrams/typewright-create-content.html` |
| [JetBrains Mono](#jetbrains-mono) | [JetBrains/JetBrainsMono](https://github.com/JetBrains/JetBrainsMono) | Google Fonts revision v24 | OFL-1.1 | embedded in `Resources/Public/Diagrams/typewright-create-content.html` |

## Generated material

These files were made for the lab with generative services and are not third-party works.
Whether they are protected by copyright at all depends on the law where they are used.

| Files | What | Service | Date added |
|---|---|---|---|
| `Resources/Private/ContentImages/blog/lib-blog-*.webp` (31) | featured and inline images of the blog posts | OpenAI `gpt-image-2` (commits `5fe98205`, `a050b571`; `Build/Scripts/generate-library-images.mjs`) | 2026-09-23 |
| `Resources/Private/Fixtures/Films/*/*.mp4` (one per film) | overview films: screen recordings of the lab with narration in a synthetic voice (an ElevenLabs library voice) and a generated music bed | ElevenLabs text-to-speech and ElevenLabs Music through fal.ai (`Build/Film/generate-film-audio.mjs`); the voice takes and music stay in a local cache and are not distributed | 2026-10-26 to 2026-11-21 |

### Terms of the services, as published

- **OpenAI** (API), [OpenAI Services Agreement](https://openai.com/policies/services-agreement/),
  updated 1 December 2025, effective 1 January 2026, read 2026-12-05, section 4.1: "As between
  Customer and OpenAI, to the extent permitted by applicable law, Customer: (a) retains all
  ownership rights in Input; and (b) owns all Output. OpenAI hereby assigns to Customer all
  OpenAI's right, title, and interest, if any, in and to Output." The
  [Service Terms](https://openai.com/policies/service-terms/) and the
  [Usage Policies](https://openai.com/policies/usage-policies/) (effective 20 November 2026)
  require no label for generated images.
- **ElevenLabs through fal.ai** (models `fal-ai/elevenlabs/tts/multilingual-v2` and
  `fal-ai/elevenlabs/music`, both marked "Commercial use" on their fal.ai model pages, read
  2026-12-05). [fal.ai Terms of Service](https://fal.ai/terms), last updated 8 September 2026:
  "Company does not represent, warrant, or covenant that any Output Content will be original,
  will not infringe rights of any third party (including intellectual property rights), or
  otherwise entitle Company to any intellectual property rights in any Output Content."
  [ElevenLabs Terms of Service (EEA)](https://elevenlabs.io/terms-of-use-eu), last updated
  9 October 2026: "if you access or use our Services through a paid subscription plan (such a
  user, a "Paid User"), you may use the Services for commercial purposes". The
  [ElevenLabs Music Terms](https://elevenlabs.io/music-terms) (9 October 2026) allow, on every
  paid plan, "All online and offline commercial use … except film, TV, radio, and Studio Games"
  and prohibit "Music Library Creation and Distribution", a Music Library being "any
  collection of Output, in whole or in part, made available to third parties for those third
  parties to use, license, download, or incorporate into their content". Applied here: the
  music exists only mixed into the films, and no music file is distributed on its own. The
  [Prohibited Use Policy](https://elevenlabs.io/use-policy) (9 October 2026), section 10: "You
  must clearly disclose when people are interacting with AI where required by law or where
  failing to do so would materially mislead them." Applied here: the narration is named as a
  synthetic voice in this file. The films narrate product tours and are not presented as a
  person speaking, so the policy requires no label in the films themselves.

## Own material

- Screenshots taken by webconsulting of its own TYPO3 installations and tools:
  `Resources/Public/Images/Redaktion/`, `Resources/Public/Images/NetresearchTalk/`,
  `Resources/Public/Images/Blog/AiAssistant/` and `Resources/Private/ContentImages/blog/v14/blog-templates-*.webp`.
  They show the user interfaces of TYPO3 and of the extensions installed there, including
  Netresearch's AI extensions.
- SVG diagrams drawn for the lab: `Resources/Public/Images/DeveloperTools/`, `Resources/Public/Images/Poppy/`.
- `Resources/Public/Css/Backend/nr-chat-shadcn.css` is webconsulting's own stylesheet. It
  restyles the Netresearch AI Chat extension and contains none of its code.
- Content payloads under `Resources/Private/Data/Content/` refer to some files that live
  only in a site's `fileadmin` and are not part of this package.

## Screenshots of the European Civilization Atlas

`Resources/Private/ContentImages/blog/v14/atlas-at-*.webp` are screenshots of webconsulting's
European Civilization Atlas (Austrian atlas, <https://atlas.webconsulting.at/at>) for a blog post.
The Atlas's map artwork and interface come from usaciv, © 2026 Andrej Karpathy, MIT. Every
picture's caption names its sources; the post's report (`docs/reports/2026-12-overhaul/wp19-atlas-blog-post.md`)
lists them with the licence checked at each source.

| File | Shows | Third-party material in it | Licence |
|---|---|---|---|
| `atlas-at-dossier-45133928.webp` | the head of the data dossier | text only, no map | own text of the Atlas |
| `atlas-at-graz-panel-f103c2da.webp` | the Graz city panel alone | figures from Statistik Austria and Eurostat | Statistik Austria open data: CC BY 4.0; Eurostat: free reuse with acknowledgement |
| `atlas-at-reconciliation-5a577eba.webp` | the dossier's reconciliation table | figures from Statistik Austria and Eurostat | as above |
| `atlas-at-unemployment-lens-8f6e3c7d.webp` | the unemployment lens, roads, railways, resources and landmarks switched off | municipal boundaries of 1 January 2026 (Statistik Austria), Natural Earth, river network (BMLUK, Gesamtgewässernetz v17), relief (Copernicus WorldDEM™-90) | CC BY 4.0; public domain; CC BY 4.0; Copernicus WorldDEM™-90 licence (free use, notice and liability sentence required, both in the caption) |

None of the pictures shows the EU map, whose boundaries (Eurostat GISCO, © EuroGeographics) are
licensed for non-commercial use only; the Austrian atlas does not use them.

## Compatibility with GPL-2.0-or-later

MIT code may be distributed with GPL-2.0-or-later code. The fonts are separate works under
the SIL Open Font License 1.1, which allows bundling them with software under any licence; the
OFL covers the font files only.

<a id="hanken-grotesk"></a>

## Hanken Grotesk

- Source: <https://github.com/marcologous/hanken-grotesk>
- Licence: SIL Open Font License 1.1, Copyright 2021 The Hanken Grotesk Project Authors
- Used in: `Resources/Public/Backend/Fonts/hanken-grotesk-latin.woff2`,
  `hanken-grotesk-latin-ext.woff2`; the complete licence text is next to them in
  `Resources/Public/Backend/Fonts/OFL-HankenGrotesk.txt`

<a id="inter"></a>

## Inter

- Source: <https://github.com/rsms/inter>
- Licence: SIL Open Font License 1.1, Copyright 2016 The Inter Project Authors
- Used in: `Resources/Public/Css/Backend/fonts/inter-latin-wght-normal.woff2`,
  `inter-latin-ext-wght-normal.woff2`; the complete licence text is next to them in
  `Resources/Public/Css/Backend/fonts/OFL-Inter.txt`

<a id="archify"></a>

## Archify viewer

- Source: <https://github.com/tt-a1i/archify>, version 3.2.0 (the file's
  `<meta name="generator" content="archify 3.2.0">`), which is tag `v3.2.0`, commit
  `208acba8d412335185b2056fedf54b3405df43fb`. Archify moved to Apache-2.0 on 2026-10-25,
  after this release; 3.2.0 is MIT, and its licence text follows
- Licence: MIT, Copyright (c) 2026 tt-a1i (Archify), Copyright (c) 2025 Cocoon AI
- Used in: the viewer markup, styles and script of
  `Resources/Public/Diagrams/typewright-create-content.html`; the diagram content is
  webconsulting's own

```text
MIT License

Copyright (c) 2026 tt-a1i (Archify)
Copyright (c) 2025 Cocoon AI

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

<a id="jetbrains-mono"></a>

## JetBrains Mono

- Source: <https://github.com/JetBrains/JetBrainsMono>, variable WOFF2 subsets from Google
  Fonts service revision v24
- Licence: SIL Open Font License 1.1, Copyright 2020 The JetBrains Mono Project Authors
- Used in: embedded as `data:` URLs in `Resources/Public/Diagrams/typewright-create-content.html`;
  the complete OFL text and the copyright line are in the comment at the top of its
  `archify-fonts` style block
