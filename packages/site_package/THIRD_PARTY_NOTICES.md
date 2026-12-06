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
| [TYPO3 Dev Companion diagram](#dev-companion-diagram) (adapted) | [news.typo3.com article](https://news.typo3.com/article/meet-the-typo3-dev-companion-typo3-knowledge-for-your-coding-agent), Benjamin Kott / TYPO3 | 5 October 2026 | MIT | `Build/Film/footage/agentic-skills/shots/hub-diagram.png`, `hub-companion.png`; shown in the film `Resources/Private/Fixtures/Films/agentic-skills/` |
| [T3-Idea README](#t3-idea-readme) | [gaumondp/t3-idea](https://github.com/gaumondp/t3-idea), Patrick Gaumond | as fetched on 2026-12-05 | Apache-2.0 | `Build/Film/footage/openidea-t3-idea-f7/t3-idea-README.md`, `shots/readme-*.png` beside it |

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

<a id="dev-companion-diagram"></a>

## TYPO3 Dev Companion diagram (adapted)

- Source: the diagram "One line leaves the machine" in Benjamin Kott's article "Meet the TYPO3
  Dev Companion" on news.typo3.com, 5 October 2026,
  <https://news.typo3.com/article/meet-the-typo3-dev-companion-typo3-knowledge-for-your-coding-agent>
- Author and licence: the article's "Media Licenses" list names it "Benjamin Kott / TYPO3 (MIT)",
  linking <https://opensource.org/license/mit>. The Dev Companion's repository
  <https://github.com/TYPO3/dev-companion> carries the MIT licence text below with the
  copyright line of the TYPO3 Project
- Adapted: redrawn in TYPO3 colours with AI by webconsulting, wording shortened, one card for
  typo3-skills added; the credit stands in the picture, in its caption and in the text beside it
- Used in: the screenshots `Build/Film/footage/agentic-skills/shots/hub-diagram.png` and
  `hub-companion.png` of the page /ai/agentic-skills/, and the film made from them
  (`Resources/Private/Fixtures/Films/agentic-skills/`); the picture itself ships with
  `webconsulting/desiderio`

```text
MIT License

Copyright (c) 2026 The TYPO3 Project (http://www.typo3.org/)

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

<a id="t3-idea-readme"></a>

## T3-Idea README

- Source: the README of T3-Idea, a TYPO3 plugin for OpenIDEA by Patrick Gaumond,
  <https://github.com/gaumondp/t3-idea>, as fetched on 2026-12-05
- Licence: Apache License 2.0, as the README's own "Licence" section states; its text follows
- Used in: `Build/Film/footage/openidea-t3-idea-f7/t3-idea-README.md`, copied unchanged apart
  from the source line added at its top, and the screenshots of its sections
  `Build/Film/footage/openidea-t3-idea-f7/shots/readme-*.png`, which the film
  `openidea-t3-idea` (`Build/Film/films/remake/openidea-t3-idea.mjs`) shows with the
  repository named on screen
- Kept apart: a document and pictures beside the package's GPL code, not combined with it

```text
                                 Apache License
                           Version 2.0, January 2004
                        http://www.apache.org/licenses/

   TERMS AND CONDITIONS FOR USE, REPRODUCTION, AND DISTRIBUTION

   1. Definitions.

      "License" shall mean the terms and conditions for use, reproduction,
      and distribution as defined by Sections 1 through 9 of this document.

      "Licensor" shall mean the copyright owner or entity authorized by
      the copyright owner that is granting the License.

      "Legal Entity" shall mean the union of the acting entity and all
      other entities that control, are controlled by, or are under common
      control with that entity. For the purposes of this definition,
      "control" means (i) the power, direct or indirect, to cause the
      direction or management of such entity, whether by contract or
      otherwise, or (ii) ownership of fifty percent (50%) or more of the
      outstanding shares, or (iii) beneficial ownership of such entity.

      "You" (or "Your") shall mean an individual or Legal Entity
      exercising permissions granted by this License.

      "Source" form shall mean the preferred form for making modifications,
      including but not limited to software source code, documentation
      source, and configuration files.

      "Object" form shall mean any form resulting from mechanical
      transformation or translation of a Source form, including but
      not limited to compiled object code, generated documentation,
      and conversions to other media types.

      "Work" shall mean the work of authorship, whether in Source or
      Object form, made available under the License, as indicated by a
      copyright notice that is included in or attached to the work
      (an example is provided in the Appendix below).

      "Derivative Works" shall mean any work, whether in Source or Object
      form, that is based on (or derived from) the Work and for which the
      editorial revisions, annotations, elaborations, or other modifications
      represent, as a whole, an original work of authorship. For the purposes
      of this License, Derivative Works shall not include works that remain
      separable from, or merely link (or bind by name) to the interfaces of,
      the Work and Derivative Works thereof.

      "Contribution" shall mean any work of authorship, including
      the original version of the Work and any modifications or additions
      to that Work or Derivative Works thereof, that is intentionally
      submitted to Licensor for inclusion in the Work by the copyright owner
      or by an individual or Legal Entity authorized to submit on behalf of
      the copyright owner. For the purposes of this definition, "submitted"
      means any form of electronic, verbal, or written communication sent
      to the Licensor or its representatives, including but not limited to
      communication on electronic mailing lists, source code control systems,
      and issue tracking systems that are managed by, or on behalf of, the
      Licensor for the purpose of discussing and improving the Work, but
      excluding communication that is conspicuously marked or otherwise
      designated in writing by the copyright owner as "Not a Contribution."

      "Contributor" shall mean Licensor and any individual or Legal Entity
      on behalf of whom a Contribution has been received by Licensor and
      subsequently incorporated within the Work.

   2. Grant of Copyright License. Subject to the terms and conditions of
      this License, each Contributor hereby grants to You a perpetual,
      worldwide, non-exclusive, no-charge, royalty-free, irrevocable
      copyright license to reproduce, prepare Derivative Works of,
      publicly display, publicly perform, sublicense, and distribute the
      Work and such Derivative Works in Source or Object form.

   3. Grant of Patent License. Subject to the terms and conditions of
      this License, each Contributor hereby grants to You a perpetual,
      worldwide, non-exclusive, no-charge, royalty-free, irrevocable
      (except as stated in this section) patent license to make, have made,
      use, offer to sell, sell, import, and otherwise transfer the Work,
      where such license applies only to those patent claims licensable
      by such Contributor that are necessarily infringed by their
      Contribution(s) alone or by combination of their Contribution(s)
      with the Work to which such Contribution(s) was submitted. If You
      institute patent litigation against any entity (including a
      cross-claim or counterclaim in a lawsuit) alleging that the Work
      or a Contribution incorporated within the Work constitutes direct
      or contributory patent infringement, then any patent licenses
      granted to You under this License for that Work shall terminate
      as of the date such litigation is filed.

   4. Redistribution. You may reproduce and distribute copies of the
      Work or Derivative Works thereof in any medium, with or without
      modifications, and in Source or Object form, provided that You
      meet the following conditions:

      (a) You must give any other recipients of the Work or
          Derivative Works a copy of this License; and

      (b) You must cause any modified files to carry prominent notices
          stating that You changed the files; and

      (c) You must retain, in the Source form of any Derivative Works
          that You distribute, all copyright, patent, trademark, and
          attribution notices from the Source form of the Work,
          excluding those notices that do not pertain to any part of
          the Derivative Works; and

      (d) If the Work includes a "NOTICE" text file as part of its
          distribution, then any Derivative Works that You distribute must
          include a readable copy of the attribution notices contained
          within such NOTICE file, excluding those notices that do not
          pertain to any part of the Derivative Works, in at least one
          of the following places: within a NOTICE text file distributed
          as part of the Derivative Works; within the Source form or
          documentation, if provided along with the Derivative Works; or,
          within a display generated by the Derivative Works, if and
          wherever such third-party notices normally appear. The contents
          of the NOTICE file are for informational purposes only and
          do not modify the License. You may add Your own attribution
          notices within Derivative Works that You distribute, alongside
          or as an addendum to the NOTICE text from the Work, provided
          that such additional attribution notices cannot be construed
          as modifying the License.

      You may add Your own copyright statement to Your modifications and
      may provide additional or different license terms and conditions
      for use, reproduction, or distribution of Your modifications, or
      for any such Derivative Works as a whole, provided Your use,
      reproduction, and distribution of the Work otherwise complies with
      the conditions stated in this License.

   5. Submission of Contributions. Unless You explicitly state otherwise,
      any Contribution intentionally submitted for inclusion in the Work
      by You to the Licensor shall be under the terms and conditions of
      this License, without any additional terms or conditions.
      Notwithstanding the above, nothing herein shall supersede or modify
      the terms of any separate license agreement you may have executed
      with Licensor regarding such Contributions.

   6. Trademarks. This License does not grant permission to use the trade
      names, trademarks, service marks, or product names of the Licensor,
      except as required for reasonable and customary use in describing the
      origin of the Work and reproducing the content of the NOTICE file.

   7. Disclaimer of Warranty. Unless required by applicable law or
      agreed to in writing, Licensor provides the Work (and each
      Contributor provides its Contributions) on an "AS IS" BASIS,
      WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or
      implied, including, without limitation, any warranties or conditions
      of TITLE, NON-INFRINGEMENT, MERCHANTABILITY, or FITNESS FOR A
      PARTICULAR PURPOSE. You are solely responsible for determining the
      appropriateness of using or redistributing the Work and assume any
      risks associated with Your exercise of permissions under this License.

   8. Limitation of Liability. In no event and under no legal theory,
      whether in tort (including negligence), contract, or otherwise,
      unless required by applicable law (such as deliberate and grossly
      negligent acts) or agreed to in writing, shall any Contributor be
      liable to You for damages, including any direct, indirect, special,
      incidental, or consequential damages of any character arising as a
      result of this License or out of the use or inability to use the
      Work (including but not limited to damages for loss of goodwill,
      work stoppage, computer failure or malfunction, or any and all
      other commercial damages or losses), even if such Contributor
      has been advised of the possibility of such damages.

   9. Accepting Warranty or Additional Liability. While redistributing
      the Work or Derivative Works thereof, You may choose to offer,
      and charge a fee for, acceptance of support, warranty, indemnity,
      or other liability obligations and/or rights consistent with this
      License. However, in accepting such obligations, You may act only
      on Your own behalf and on Your sole responsibility, not on behalf
      of any other Contributor, and only if You agree to indemnify,
      defend, and hold each Contributor harmless for any liability
      incurred by, or claims asserted against, such Contributor by reason
      of your accepting any such warranty or additional liability.

   END OF TERMS AND CONDITIONS
```
