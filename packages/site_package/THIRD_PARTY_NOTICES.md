# Third-party notices

`webconsulting/site-package` is licensed GPL-2.0-or-later (see `LICENSE`), copyright
webconsulting GmbH. The material below was not written by webconsulting and keeps its own
licence. Each notice travels with the package.

| Item | Upstream | Version | Licence | Where |
|---|---|---|---|---|
| [Hanken Grotesk](#hanken-grotesk) | [marcologous/hanken-grotesk](https://github.com/marcologous/hanken-grotesk) | not recorded | OFL-1.1 | `Resources/Public/Backend/Fonts/` |
| [Inter](#inter) | [rsms/inter](https://github.com/rsms/inter) | not recorded | OFL-1.1 | `Resources/Public/Css/Backend/fonts/` |
| [Archify viewer](#archify) | [tt-a1i/archify](https://github.com/tt-a1i/archify) | commit not recorded | MIT | `Resources/Public/Diagrams/typewright-create-content.html` |
| [JetBrains Mono](#jetbrains-mono) | [JetBrains/JetBrainsMono](https://github.com/JetBrains/JetBrainsMono) | Google Fonts revision v24 | OFL-1.1 | embedded in `Resources/Public/Diagrams/typewright-create-content.html` |

## What is not third-party material

- The images in `Resources/Private/ContentImages/` and `Resources/Public/Images/` were
  generated for the lab with image models, drawn as SVG, or are screenshots taken by
  webconsulting of its own TYPO3 installations (they show the user interfaces of TYPO3 and of
  the extensions installed there).
- The films in `Resources/Private/Fixtures/Films/` are screen recordings of the lab with
  narration from an ElevenLabs library voice and a generated music bed, both produced
  through the ElevenLabs models on fal.ai (`Build/Film/generate-film-audio.mjs`).
- `Resources/Public/Css/Backend/nr-chat-shadcn.css` is webconsulting's own stylesheet; it
  restyles the Netresearch AI Chat extension and contains none of its code.
- Content payloads under `Resources/Private/Data/Content/` refer to some files that live
  only in a site's `fileadmin` and are not part of this package.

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

- Source: <https://github.com/tt-a1i/archify>; the commit used for this file is not recorded
  (Agent Nexus renders its diagrams with commit `208acba8d412335185b2056fedf54b3405df43fb`,
  whose licence is the text below)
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
