# q09-content-blocks, run 3

Machine: MacBook Pro, Apple M1 Max, 64 GB. Ollama 0.40.21, model qwen4, think true, temperature 1, top_p 0.95, top_k 20, min_p 0, num_ctx 16384. Started 2026-12-05T20:33:28.668Z.

## Prompt

With friendsoftypo3/content-blocks 2.x in TYPO3 14, define a content element 'acme/teaser' with the existing header field and a new text field 'subline'. Give the folder path inside the extension and config.yaml.

## Answer

## First, a caveat you should know before the code

I can't verify the API of `friendsoftypo3/content-blocks` 2.x, and TYPO3 14 is newer than what I have reliable knowledge of. I don't want to invent YAML keys for a package I haven't seen — a plausible-looking but wrong `config.yaml` will cost you more time than it saves.

So treat what follows as **a structural sketch, not copy‑paste material**, and please confirm the details against the sources listed at the end.

## What I'm reasonably confident about

- The extension key/folder for a vendor like `acme` would conventionally be `acme_content_blocks` or `acme_teaser` (lowercase, underscores), placed in `typo3conf/ext/` or installed via Composer into `public/typo3conf/ext/`.
- `header` is already a core `tt_content` column, so it should not be redefined — only referenced. Only `subline` needs to be *declared* (and, if the block system doesn't auto-create columns, defined as a DB column).
- Core content element types are registered with an underscore CType (`acme_teaser`), while block identifiers in newer systems sometimes use the `vendor/name` slash syntax. Which one your package expects is exactly the kind of detail I can't confirm.

## Most likely folder layout (to be confirmed)

```
acme_content_blocks/
├── composer.json
├── Configuration/
└── ContentBlocks/
    └── Acme/
        └── Teaser/
            └── config.yaml
```

A flat variant (`ContentBlocks/teaser/config.yaml`) is equally plausible. Look at whichever the package's own example extension uses.

## Sketch of `config.yaml` (unverified)

```yaml
name: acme/teaser
title: Teaser
description: Teaser with header and subline.
icon: actions-document-abstract-page
group: common

fields:
  header:
    # reference the existing core column, do not redefine it
  subline:
    label: Subline
    config:
      type: input
      size: 60
      softref: 200
```

Things to check in the real package before using this:

1. Whether fields are declared under `fields:` or something like `columns:` / `properties:`.
2. Whether the config uses TYPO3 TCA syntax verbatim (`type: input`) or a reduced block-specific schema.
3. Whether referencing an existing field is done by name only, or needs an explicit `core: true` / `reference:` flag.
4. Whether a DB column definition (`.sql` file or inline column config) is still required for `subline`.

## Where to get the authoritative answer

- The package's GitHub repository: `github.com/FriendsOfTYPO3/content-blocks` — check `README.md`, the `Documentation/` folder, and any bundled example extension.
- Packagist page for `friendsoftypo3/content-blocks` → repository + release notes for 2.x (breaking changes from 1.x are usually documented there).
- docs.typo3.org for the TYPO3 14 release notes / upgrade guidance on content elements.
- Fastest local check: after `composer req friendsoftypo3/content-blocks`, inspect the installed package for a `Configuration/` or example directory, and grep the vendor code for `config.yaml` to see how it's parsed:

```bash
grep -rn "config.yaml" public/typo3conf/ext/content_blocks/ --include=*.php | head
```

If you paste me the package's README or one of its example block definitions, I can adapt the `acme/teaser` definition to the real syntax for you.

## Numbers

```json
{
  "prompt_tokens": 76,
  "prompt_s": 0.066541292,
  "gen_tokens": 2641,
  "gen_s": 61.226560833,
  "gen_tps": 43.13487421257457,
  "load_s": 0.021628417,
  "total_s": 61.366798708,
  "done_reason": "stop",
  "load_1min_before": 13.11,
  "load_1min_after": 10.97
}
```

## Thinking

The user asks about `friendsoftypo3/content-blocks` 2.x with TYPO3 14 (probably TYPO3 v14 doesn't exist yet — but let's go along; actually the latest is TYPO3 v13... but let's not be pedantic too much; maybe mention). Let's recall the friendsoftypo3/content-blocks extension.

The `friendsoftypo3/content-blocks` extension is a new (2024/2025) way of defining content elements — it's a "content blocks" approach where you define content elements via YAML/TSconfig? Let me recall.

Actually I recall `friendsoftypo3/content-blocks` is a package by the TYPO3 friends of TYPO3 team (Oliver Klee? no...). Hmm. Let me think. There's `TYPO3FLUID`... Actually I think "content-blocks" is a composer package `friendsoftypo3/content-blocks` that provides a way to define content elements as "content blocks" using TCA-like definitions in `ContentBlocks` — hmm.

I'm not confident about this extension's actual API. I know TYPO3 core has "content blocks"?? There is a concept in TYPO3 v13/14 discussions about "Content Blocks" as a new way to define content elements (a successor of "content elements"), maybe in the context of page builder / "Content Bender". Hmm.

I should be honest: I'm not certain about the exact API of friendsoftypo3/content-blocks 2.x, and TYPO3 14 may not be released/that extension's details may be beyond my knowledge. But the user wants a concrete answer. The safest approach: give the likely folder path and config.yaml, but flag uncertainty and recommend checking the docs.

Let me think harder about what I might know. There's "friendsoftypo3" vendor packages: `friendsoftypo3/extension-utils`, `friendsoftypo3/testing-...`? Hmm, "friends of TYPO3" is a company... Actually "FriendsOfTYPO3" is a GitHub org that maintains packages like `friendsoftypo3/extension-builder`? Hmm, there's `friends-of-typo3/extension-builder` (GitHub: FriendsOfTYPO3/extension_builder) — that's for building Tailwind-based extensions.

I genuinely don't have reliable knowledge of `friendsoftypo3/content-blocks`. There is a known thing: In TYPO3 v13/v14, "Content Blocks" might be a new concept replacing tt_content? Actually, I recall TYPO3 v14 roadmap discussions about "Content Elements 2.0"? Hmm.

Hmm, actually! I think I might recall: there's a package `friendsoftypo3/content-blocks` that provides a `ContentBlocks` registry where content blocks are defined via PHP classes with attributes, in a directory like `ContentBlocks/` inside the extension, each block having a `config.yaml`. Hmm, that seems plausible but I'd be fabricating.

Given the risk of hallucination, best approach: be upfront that I don't have reliable/verified knowledge of this specific extension's 2.x API and TYPO3 14 (which postdates my knowledge), then provide:
1. What I can reasonably infer / the general shape.
2. Ask for clarification or point to docs.

But the user wants a useful answer. Perhaps I can give a best-effort answer with clear caveats, and also provide the "core" way (TCA) as a fallback that definitely works in TYPO3 13/14.

Actually, let me reconsider — maybe I do have some vague knowledge. There is an RFC/discussion "Content Blocks" in TYPO3: a new way to define content elements where each element is defined in a YAML file, part of the "page content" concept for the new editor. I believe there's an epic in TYPO3 v14 about "Content Blocks" to modernize content elements — configurable via YAML instead of TCA/PHP. Hmm, I'm not sure.

Hmm, I think I might be conflating with "Content Elements" in Typo3 or with "Blocks" in Gutenberg.

Given uncertainty, I'll:
- State clearly that I can't verify the exact 2.x API for that package (my knowledge may not cover TYPO3 14 / this extension), so anything I give may be wrong in detail.
- Give the conventional structure that TYPO3 extensions use, and a best-guess based on how such a package likely works, clearly marked as a sketch.
- Recommend where to check: GitHub repo `FriendsOfTYPO3/content-blocks`, Packagist, docs.typo3.org, and the extension's `Documentation/` or `README.md`, plus examples.
- Also provide the guaranteed-correct core TCA alternative (tt_content columnsOverrides / TCA override in TYPO3 13+ using `TCA/Overrides/tt_content.php` and `Configuration/page.tsconfig`? no) — Actually in TYPO3 13+, the modern way to add a field to tt_content without CSH: use TCA override with `columnsOverrides` in a `.tca`? Hmm, there's also `Configuration/TCA/Overrides/tt_content.php` with `$GLOBALS['TCA']['tt_content']['types']['acme_teaser']['columnsOverrides']`. And for a new field you must add it to `ctrl`?? No—you need the column in DB (via ext_tables.sql or `TCA` "columns" with type text plus DB compare) — actually TYPO3 12+ has "TCA-only fields"?? Hmm, TYPO3 v12 introduced "dynamic columns"? Not really.

Actually TYPO3 v14 does have something: "TCA columns without database columns"? I don't think so.

I'll keep the core fallback brief and note it.

Let me structure the answer:

1. Caveat about knowledge cutoff / verification.
2. What I'd expect: folder path + config.yaml sketch.
3. How to verify quickly (commands / files to look at).

Hmm, but maybe I should lead with the honest caveat concisely, not too long, then give the best-effort. Let me write it.

For the folder path guess: For an extension `acme/teaser`, with a content-blocks package, a plausible layout:

```
acme_content_blocks/  (or acme_teaser)
├── composer.json
├── ext_emconf.php (not needed in v13+? still needed in 14? ext_emconf still used in TYPO3 13; TYPO3 14 might drop it)
├── Configuration/
└── ContentBlocks/
    └── teaser/
        └── config.yaml
```

Hmm. Alternatively `ContentBlocks/Acme/Teaser/config.yaml` with namespace-like nesting.

I'll present two plausible variants and say to check.

Actually — maybe better: be honest that I don't know, and refuse to invent config.yaml syntax. Providing fabricated YAML for an API I don't know could actively mislead and waste the user's time. But the user asked a direct question; a total refusal isn't great either. Middle ground: clearly label as "unverified sketch, do not copy blindly", plus give the verification steps and the parts I'm confident about (TYPO3 14 general facts, the header field being built-in so only subline needs defining).

I'll keep it fairly compact. Also mention: in TYPO3 13+, `header` is a core tt_content field (with `header_layout`, `date`, `links`, `subheader`, `bodytext`, `bullets`, `table_config`, etc.). And in TYPO3 14, TCA `types` for CType 'acme_teaser' — note that in TYPO3 the CType is usually `acme_teaser` (underscore) while `acme/teaser` might be the block id/name in the new system.

Let me write the answer with a short honest caveat, then best-effort, then verification.

I'll also note the naming: if the block key is `acme/teaser`, folder naming might use the vendor/split.

Let me write.

Also useful: mention `composer req friendsoftypo3/content-blocks` and that the package likely ships an examples dir; and to check `typo3/cms-core` deprecation... eh.

Keep it reasonably short with headings.
