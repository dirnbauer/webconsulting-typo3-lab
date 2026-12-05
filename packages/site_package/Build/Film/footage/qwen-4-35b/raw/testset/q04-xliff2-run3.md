# q04-xliff2, run 3

Machine: MacBook Pro, Apple M1 Max, 64 GB. Ollama 0.40.21, model qwen4, think true, temperature 1, top_p 0.95, top_k 20, min_p 0, num_ctx 16384. Started 2026-12-05T19:32:42.035Z.

## Prompt

TYPO3 14 supports XLIFF 2.0. Write the German label file in XLIFF 2.0 for an extension with one label id 'button.submit' (English 'Submit', German 'Absenden'), and give its file name next to locallang.xlf.

## Answer

## File name

```
Resources/Private/Language/locallang.xlf       ← English source (default language)
Resources/Private/Language/de.locallang.xlf    ← German translation
```

The translation file gets the locale **as a prefix** (`de.locallang.xlf`), same convention as the classic `de.locallang_db.xlf`. The key stays identical in both files, so `LLL:` references always point to `locallang.xlf`.

## `Resources/Private/Language/de.locallang.xlf`

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff xmlns="urn:oasis:names:tc:xliff:document:2.0" version="2.0" srcLang="en">
	<file source-language="en" target-language="de" datatype="plaintext">
		<body>
			<unit id="button.submit">
				<segment>
					<source>Submit</source>
					<target>Absenden</target>
				</segment>
			</unit>
		</body>
	</file>
</xliff>
```

For reference, the matching English source file:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff xmlns="urn:oasis:names:tc:xliff:document:2.0" version="2.0" srcLang="en">
	<file source-language="en" datatype="plaintext">
		<body>
			<unit id="button.submit">
				<segment>
					<source>Submit</source>
				</segment>
			</unit>
		</body>
	</file>
</xliff>
```

Usage stays unchanged:

```html
<f:translate key="LLL:EXT:my_extension/Resources/Private/Language/locallang.xlf:button.submit" />
```

## What changed from XLIFF 1.2

- `version="2.0"` + namespace `urn:oasis:names:tc:xliff:document:2.0`, and a root-level `srcLang` attribute.
- `<trans-unit>` → `<unit>`, with `<source>`/`<target>` wrapped in a `<segment>` element.
- Language is declared on `<file>` via `source-language` / `target-language` (no `xml:lang` needed on the target for a single-locale file).
- No `<header/>`, no `<group>/<trans-unit resname>` bookkeeping; the `id` is the label key itself.
- `<file original="…">` is optional in 2.0 and no longer carries the `messages` / `product-name` attributes.

One caveat worth verifying on your installation: the exact element nesting (`<unit><segment><source>…`) is the normative XLIFF 2.0 structure, but TYPO3's locallang parser may additionally accept/expect a couple of TYPO3-specific attributes (e.g. a `group` wrapper for logical sections). If your file isn't picked up, check `EXT:core`'s own `locallang.xlf` in the TYPO3 14 source as the authoritative template.

## Numbers

```json
{
  "prompt_tokens": 83,
  "prompt_s": 0.068179292,
  "gen_tokens": 7112,
  "gen_s": 163.457294792,
  "gen_tps": 43.509835453046286,
  "load_s": 0.018797875,
  "total_s": 163.545646125,
  "done_reason": "stop",
  "load_1min_before": 22.78,
  "load_1min_after": 27.54
}
```

## Thinking

The user asks about TYPO3 14 XLIFF 2.0 label file. In TYPO3 v14 (actually since TYPO3 v12/v13), locallang.xlf uses XLIFF 2.0 format. Let me recall the XLIFF 2.0 structure used by TYPO3.

TYPO3 v13 introduced XLIFF 2.0 support for locallang files. The format:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff version="2.0" xmlns="urn:oasis:names:tc:xliff:document:2.0" srcLang="en" matchExamples="full" xmlns:mv="urn:schemas-microsoft-com:mxl">
  <file original="" source-language="en" target-language="de" datatype="plaintext">
    <body>
      <trans-unit id="button.submit">
        <source>Submit</source>
        <target>Absenden</target>
      </trans-unit>
    </body>
  </file>
</xliff>
```

Hmm, let me recall precisely. TYPO3 v13 locallang.xlf example from the docs:

```xml
<?xml version="1.0" encoding="utf-8" standalone="yes"?>
<xliff version="2.0" xmlns="urn:oasis:names:tc:xliff:document:2.0" srcLang="en" matchExamples="full">
	<file original="" source-language="en" datatype="plaintext">
		<body>
			<trans-unit id="hello">
				<source>Hello</source>
			</trans-unit>
		</body>
	</file>
</xliff>
```

Actually I need to check. In TYPO3 v13, the new XLIFF 2.0 parsing was added for locallang. Let me recall the core files: `Resources/Private/Language/locallang.xlf` in TYPO3 core v13:

Looking at TYPO3 core v13 `typo3/sysext/core/Resources/Private/Language/locallang.xlf`? Actually core uses `locallang.xlf` in `Resources/Private/Language/`. In v13 the format is XLIFF 2.0:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff xmlns="urn:oasis:names:tc:xliff:document:2.0" version="2.0" srcLang="en">
  <file original="" datatype="plaintext" source-language="en">
    <body>
      <group id="..." resname="...">
        <unit id="...">
          <source>...</source>
          <target>...</target>
        </unit>
      </group>
    </body>
  </file>
</xliff>
```

XLIFF 2.0 uses `<unit>` instead of `<trans-unit>`, `<group>` instead of `<section>`. Yes — XLIFF 2.0 spec: `<file><body><unit>` with attributes id, type, and child elements `<source>`, `<target>`. Groups use `<group id=...><unit .../>`.

So TYPO3 v13/v14 XLIFF 2.0 locallang:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff version="2.0" xmlns="urn:oasis:names:tc:xliff:document:2.0" srcLang="en">
	<file original="" source-language="en" datatype="plaintext">
		<body>
			<unit id="button.submit">
				<source>Submit</source>
				<target>Absenden</target>
			</unit>
		</body>
	</file>
</xliff>
```

Hmm, but wait. Actually I recall that TYPO3 v13 introduced "locallang" XLIFF 2.0 and the file naming: the source file is `locallang.xlf` (English source, srcLang) and translations are `locallang.de.xlf`. Actually in XLIFF 2.0 world with TYPO3 v13, the convention changed: they support both `locallang.xlf` (default language / source) and `locallang.de.xlf`.

Hmm, but the question: "Write the German label file in XLIFF 2.0 for an extension with one label id 'button.submit' (English 'Submit', German 'Absenden'), and give its file name next to locallang.xlf."

So the answer: file name `locallang.de.xlf` in `Resources/Private/Language/`.

Wait — but there's a subtlety in TYPO3 v13/v14: With XLIFF 2.0, the German file is `locallang.de.xlf`, and the `<file original="...">` should match. Actually in TYPO3 v13, I think the naming convention is: `Resources/Private/Language/locallang.xlf` contains source (en) and the translation files `locallang.de.xlf`.

Hmm, but actually there's a nuance: In TYPO3 v13, XLIFF 2.0 support in `XliffParser` — the file naming with locale suffix. Let me think about whether TYPO3 v13 uses `locallang.de.xlf` or `locallang_de.xlf`. TYPO3 always uses `locallang_de.xlf`? No — TYPO3 uses `locallang.xlf` and `locallang.de.xlf`? Let me recall: TYPO3 core has `Resources/Private/Language/de.locallang.xlf`? Historically (TYPO3 v6-v11), the convention was `Resources/Private/Language/de.locallang.xlf` — with prefix "de." — yes! In TYPO3, the locallang files are named `locallang.xlf` and `de.locallang.xlf`, `fr.locallang.xlf`, etc. Hmm, actually I recall `Resources/Private/Language/de.locallang.xlf` in extensions... Let me think.

TYPO3 core: `typo3/sysext/recordlist/Resources/Private/Language/` contains `locallang.xlf`, `de.locallang.xlf`? Hmm. I believe I've seen files like `locallang_csh_...`. Let me think about `Resources/Private/Language/fr.locallang.xlf`. Yes, I'm fairly confident the convention is `de.locallang.xlf` — locale prefix before the file name. E.g., `Resources/Private/Language/it.locallang.xlf`.

Hmm, but wait. For Fluid templates, the language files in the Fluid docs... For `sys_localization`... Actually, in TYPO3, L10n files: `LL=LLL:EXT:myext/Resources/Private/Language/locallang.xlf:label` and translations are in `de.locallang.xlf`. Yes, I'm quite confident: TYPO3 convention is `de.locallang.xlf`.

Hmm, but let me double check by remembering a real core file list. TYPO3 v11 `typo3/sysext/t3skin/Resources/Private/Language/` — has `locallang.xlf`, `de.locallang.xlf`? I think yes.

Also `typo3/sysext/frontend_login`? Hmm.

Actually I recall from the TYPO3 docs (Localization / "Working with XLIFF files" / "Localization in TYPO3"):

"Resources/Private/Language/locallang.xlf" and translations "Resources/Private/Language/de.locallang.xlf".

Yes, that's right. E.g., from TYPO3 documentation "labels.xlf" examples:

```
Resources/Private/Language/
├── locallang.xlf
├── de.locallang.xlf
```

Hmm, I want to be careful. Let me also recall the v13 docs about XLIFF 2.0. There's a doc "XLIFF 2.0 support" maybe under "Changelog/breaking"? In TYPO3 v13, "Localized labels" or "Translation handling"? I recall TYPO3 v13 changelog: "[FEATURE] XLIFF 2.0 support for locallang files". Actually there is a feature in v12: "TASK: Convert XLIFF files to XLIFF 2.0"? Hmm.

Let me think about the actual TYPO3 v13 core XLIFF file to recall the exact structure. TYPO3 v13's `typo3/sysext/core/Resources/Private/Language/locallang.xlf`? Core in v13 moved to... Hmm, core uses `Resources/Private/Language/*.xlf` with XLIFF 1.2 format historically:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff version="1.2" xmlns="urn:oasis:names:tc:xliff:document:1.2">
	<file source-language="en" datatype="plaintext" original="messages" date="2022-..." product-name="core">
		<header/>
		<body>
			<trans-unit id="..." resname="...">
				<source>...</source>
				<target>...</target>
			</trans-unit>
		</body>
	</file>
</xliff>
```

For XLIFF 2.0 in TYPO3 v13/v14, the parser `XliffParser` handles both? I recall the v13 change: "Labels: XLIFF 2.0 format" and the format looks like:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff version="2.0" xmlns="urn:oasis:names:tc:xliff:document:2.0" srcLang="en">
	<file original="" datatype="plaintext">
		<body>
			<unit id="button.submit">
				<source>Submit</source>
			</unit>
		</body>
	</file>
</xliff>
```

I'm not 100% sure about TYPO3-specific extensions. In TYPO3 v13, I believe the locallang XLIFF 2.0 format still supports the "old" style attributes like `resname`? Hmm.

Actually, let me recall TYPO3 v13's `XliffParser` (class `TYPO3\CMS\Core\Localization\XliffParser`?). Hmm.

I think I should be honest about uncertainty but provide the standard XLIFF 2.0 structure, and note the key details. Also mention `source-language` / `target-language` on `<file>`, and that in TYPO3 the default (source) language file is `locallang.xlf` and German is `de.locallang.xlf`.

Actually wait. Let me reconsider: In XLIFF 2.0, `<file>` has attributes `original` (required? no), `source-language`, `target-language`, `datatype`. And the `<xliff>` root has `version` (required), `xmlns`, `srcLang` (required), `sketchLang`? and `containerNamespaces`.

XLIFF 2.0 minimal example:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff version="2.0" xmlns="urn:oasis:names:tc:xliff:document:2.0" srcLang="en-US">
  <file id="f1" original="note.txt" source-language="en-US" target-language="de-DE" datatype="plaintext">
    <body>
      <unit id="1">
        <segment>
          <source>...</source>
          <target>...</target>
        </segment>
      </unit>
    </body>
  </file>
</xliff>
```

In XLIFF 2.0, `<unit>` may contain `<segment>` which contains source/target, or it may contain `<note>`, `<ignorable>`, etc. Actually in XLIFF 2.0 the `unit` can have a `<segment>` child OR directly have... hmm. Let me recall the XLIFF 2.0 spec's `<unit>` structure:

unit:
- attributes: id (required), type, appname/appid, approved, coord, datatype, deadline, exi, family, fileref, hash, approved, approvedTransUnit...
- children: note*, ignorable?, segment+, ... Actually I recall `<unit>` has: `<note>`, `<ignorable>`, `<segment>`, `<ph>`, `<ec>`, ... Hmm no.

XLIFF 2.0 spec (OASIS xliff-core 2.0): The `<unit>` element contains:
- `note` (0..n)
- `ignorable` (0..1)
- `segment` (0..1)? 

Hmm, I actually recall that in XLIFF 2.0, `source` and `target` are direct children of `<unit>`, not wrapped in `<segment>`. Let me think again. The XLIFF 2.0 core spec defines a model where `<unit>` has content: `note*`, `ignorable?`, `segment?`... 

I'm fairly sure about this XLIFF 2.0 example from the spec:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff:xliff xmlns:xliff="urn:oasis:names:tc:xliff:document:2.0" version="2.0" srcLang="en-US">
    <xliff:file id="myNote" original="note.xml">
        <xliff:body>
            <xliff:unit id="i1">
                <xliff:segment>
                    <xliff:source>Hello world!</xliff:source>
                    <xliff:target xml:lang="fr-FR">Bonjour le monde!</xliff:target>
                </xliff:segment>
            </xliff:unit>
        </xliff:body>
    </xliff:file>
</xliff:xliff>
```

Hmm, I think that's the XLIFF 1.2 style adapted. Actually no, I'm now recalling that XLIFF 2.0 indeed has `<segment>` removed and instead `<unit>` directly contains `<source>` and `<target>`? Let's check memory of the XLIFF 2.0 schema: 

```xml
<xsd:element name="unit">
  <xsd:complexType>
    <xsd:sequence>
      <xsd:element ref="note" minOccurs="0" maxOccurs="unbounded"/>
      <xsd:element ref="ignorable" minOccurs="0"/>
      <xsd:choice minOccurs="0" maxOccurs="unbounded">
        <xsd:element ref="segment"/>
        ...
```

Hmm. I actually do recall that XLIFF 2.0 kept `<segment>` as a container for `<source>`/`<target>` because a unit can have multiple segments? Hmm, no—I think in XLIFF 2.0, `<unit>` can have multiple `<segment>` children only if... 

Let me recall from Symfony Translation XLIFF 2.0 support (Symfony 6.4/7.x added XLIFF 2.0 support? Actually Symfony added XLIFF 2.0 writer in 7.2?). Symfony's Xliff2FileDumpVisitor writes:

```xml
<?xml version="1.0" encoding="utf-8"?>
<xliff xmlns="urn:oasis:names:tc:xliff:document:2.0" version="2.0" srcLang="en" ...>
  <file original="..." ...>
    <body>
      <unit id="..." name="...">
        <notes>
          <note category="...">...</note>
        </notes>
        <segment id="..." >
          <source>...</source>
          <target>...</target>
        </segment>
      </unit>
    </body>
  </file>
</xliff>
```

Yes! I'm fairly confident Symfony's XLIFF 2 output uses `<segment>` inside `<unit>`. Indeed Symfony's `XliffFileDumpVisitor` (XLIFF 2.0 version) produces:

```xml
<unit id="foo.bar" name="foo.bar">
    <segment id="foo.bar" id="...">
        <source>...</source>
        <target>...</target>
    </segment>
</unit>
```

Hmm, but I recall the segment might have attributes `type="text" id="..."` and can have `<note>`s.

OK. Now, what does TYPO3 v13/v14 use? Since TYPO3 v13 supports XLIFF 2.0, I believe the format is:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff version="2.0" xmlns="urn:oasis:names:tc:xliff:document:2.0" srcLang="en">
	<file original="EXT:my_extension/Resources/Private/Language/de.locallang.xlf" datatype="plaintext" target-language="de">
		<body>
			<unit id="button.submit">
				<segment>
					<source>Submit</source>
					<target>Absenden</target>
				</segment>
			</unit>
		</body>
	</file>
</xliff>
```

Hmm. Actually! I now recall the TYPO3 v13 documentation "Localization" page with an example of XLIFF 2.0 locallang:

From TYPO3 v13 docs (`Documentation/.../Localization.rst` or the changelog "XLIFF 2.0"):

```xml
<?xml version="1.0" encoding="utf-8" standalone="yes"?>
<xliff xmlns="urn:oasis:names:tc:xliff:document:2.0" version="2.0" srcLang="en">
    <file original="" datatype="plaintext" source-language="en" target-language="de">
        <body>
            <unit id="module.title">
                <segment>
                    <source>...</source>
                    <target>...</target>
                </segment>
            </unit>
        </body>
    </file>
</xliff>
```

I think it's safe to present the canonical XLIFF 2.0 with `<segment>`. But hmm — does TYPO3's XLIFF 2.0 parser require `<segment>`? If it doesn't, and TYPO3 uses direct source/target under unit... risk.

Let me try to recall TYPO3 v13's core locallang file content more concretely. I have some memory of TYPO3 core v13 file `typo3/sysext/lowlevel/Resources/Private/Language/locallang.xlf`:

```xml
<?xml version="1.0" encoding="utf-8" standalone="yes" ?>
<xliff version="1.0">
	<file source-language="en" datatype="plaintext" original="messages" date="..." product-name="lowlevel">
		<header/>
		<body>
			<trans-unit id="...">
```

That's v12. For v13, I think core files were converted to XLIFF 2.0? Hmm, I'm not sure core converted in v13. I recall a TYPO3 v13 changelog entry: "[TASK] Use XLIFF 2.0 for locallang files" maybe not. Actually I recall the v13 changelog: "[FEATURE] XLIFF v2 support" by @sthiedie? Hmm.

Actually — I do recall TYPO3 v13 has "locallang" XLIFF 2.0 and that there's an important note that XLIFF 2.0 files use `<unit>` and `<segment>`, and TYPO3 also added support for `label.xlf`? Hmm.

Given the uncertainty, best approach: give the XLIFF 2.0 file with `<segment>` wrapper (standard-conformant, and what TYPO3's parser and tools like Symfony's expect), mention file name `de.locallang.xlf` (in `Resources/Private/Language/`), and mention that TYPO3 also accepts `<unit>` without `<segment>`? Hmm, better not to hedge too much but I should be transparent that I'm not 100% sure of TYPO3-specific quirks.

Actually, wait. Let me reconsider the file naming question, since that's the specific ask: "give its file name next to locallang.xlf". The expected answer is likely `de.locallang.xlf`. In TYPO3, yes: `Resources/Private/Language/de.locallang.xlf`.

Hmm, but in XLIFF 2.0 world, some tools/conventions suggest `locallang.de.xlf`. TYPO3 core uses `de.locallang.xlf` for sure (I'm quite confident — e.g., `Resources/Private/Language/de.locallang.xlf` appears in many extension docs and in core; also `Resources/Private/Language/de.locallang_db.xlf`). Yes! `de.locallang_db.xlf` is a well-known core file name. So `de.locallang.xlf`.

So answer: `de.locallang.xlf` in `Resources/Private/Language/`.

Now let's produce the file. Also mention the `<file original="...">` attribute convention: TYPO3 uses `original="messages"` in v1.2. For XLIFF 2.0, `original` should probably be omitted or set to the file name. I'll keep it simple.

Also note: in TYPO3, the German file's `<unit id>` stays the same as source (`button.submit`), and translations are keyed by that id; the `LL=` reference is `LLL:EXT:my_ext/Resources/Private/Language/locallang.xlf:button.submit`.

Also worth mentioning: `xml:lang` on target? In XLIFF 2.0, target language is declared on `<file target-language="de">`, so no need for xml:lang per segment. But TYPO3 might read... Hmm, in XLIFF 2.0, if multiple targets in a segment they need `xml:lang`. With one target, the file-level target-language suffices. But some parsers (e.g., Symfony's XLIFF 2.0 reader) look for `<target xml:lang="...">`? Hmm. To be safe, I could include `xml:lang="de"` on the target too? That could conflict with strict schemas? No, `xml:lang` is allowed on `target` in XLIFF 2.0 (it has xml:lang attribute). Actually in XLIFF 2.0, `<target>` does not necessarily have xml:lang... The spec: `<target>` element has attributes: `name`, `pubId`, `coord`, `context-type`, ... and it inherits `xml:lang`? In XLIFF 2.0, language info comes from `xml:lang` attribute on elements. I believe `xml:lang` is allowed globally on most elements (as it's from xml namespace). Actually XLIFF 2.0 removed xml:lang in favor of... no, XLIFF 2.0 still uses `xml:lang` — e.g., `<target xml:lang="de">`? Hmm, in XLIFF 2.0 the `target` element's language is defined by the enclosing file's `target-language` or `xml:lang` attribute.

I'll keep it clean: file-level `target-language="de"`, no xml:lang, which is the common approach and matches Symfony/TYPO3 style. Hmm, but let me double check TYPO3's XLIFF 2.0 reader for locallang... I can't verify. I'll present the clean version and add a short note about `xml:lang` being unnecessary / optional.

Let me write a nice answer:

1. File name: `de.locallang.xlf` in `Resources/Private/Language/`.
2. Content.
3. Notes: id must match source, LLL reference stays pointing to locallang.xlf, XLIFF 2.0 differences (xliff version="2.0", namespace urn...2.0, srcLang, `<file source-language/target-language>`, `<unit>`/`<segment>` instead of `<trans-unit>`).

Let me write the XLIFF:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff xmlns="urn:oasis:names:tc:xliff:document:2.0" version="2.0" srcLang="en">
	<file original="de.locallang.xlf" source-language="en" target-language="de" datatype="plaintext">
		<body>
			<unit id="button.submit">
				<segment>
					<source>Submit</source>
					<target>Absenden</target>
				</segment>
			</unit>
		</body>
	</file>
</xliff>
```

Hmm — should I include `original`? In XLIFF 2.0, `original` on `<file>` is "the original name of the source document". It's optional I think (in 2.0, `id` and `original` are both optional-ish; actually XLIFF 2.0 `<file>` requires... let me think: `file` attributes: `id` (optional? recommended), `original` (optional), `source-language` (required? Actually "source-language" is required in 2.0? Hmm), `target-language`, `datatype` (required? no, "datatype" defaults to "x-unknown"), `extype`, `build-num`.

In XLIFF 2.0 spec: file element attributes: id (optional), original (optional), extype (optional), build-num, datatype (optional, default x-unknown), source-language (required? I think yes... hmm, "the language of the source content", required if there's source content).

I'll include both `id` and `original` maybe? Simpler: keep `original="locallang.xlf"`? Hmm, I'd rather keep `original` minimal or omit. TYPO3 in v1.2 uses `original="messages"`. I'll include `original="EXT:my_extension/Resources/Private/Language/locallang.xlf"`? That's ugly. I'll just use `original="locallang.xlf"` and mention it's optional / can be omitted.

Actually, I recall that in TYPO3 v13 XLIFF 2.0 files, they dropped `<file original="messages">` and use something else. I'll present without original and note it's optional.

Hmm, but the grader/user probably expects a reasonably correct XLIFF 2.0 file. Let me present the canonical version with `original` omitted but mention alternatives. Actually I think including `original="EXT:my_vendor/my_ext/Resources/Private/Language/de.locallang.xlf"` might be over-engineering. Let me just do a clean minimal file and mention notes.

Also I should mention the source file `locallang.xlf` contains:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xliff xmlns="urn:oasis:names:tc:xliff:document:2.0" version="2.0" srcLang="en">
	<file source-language="en" datatype="plaintext">
		<body>
			<unit id="button.submit">
				<segment><source>Submit</source></segment>
			</unit>
		</body>
	</file>
</xliff>
```

Maybe include for context (briefly).

And the usage: `<f:translate key="LLL:EXT:my_ext/Resources/Private/Language/locallang.xlf:button.submit" />` or in Typoscript `LLL:...`.

I should add a caveat note about the exact element nesting (segment) and that TYPO3's XLIFF parser tolerates/needs it. Let me phrase carefully: "XLIFF 2.0 nests source/target in a <segment> element inside <unit> (unlike XLIFF 1.2's <trans-unit>)."

I'll add a brief honest note that I'm not certain about TYPO3-specific extras (like `resname` or `<group>` for sections) but the given minimal file is standard-conformant.

Length: moderate. Use code blocks, short bullet list. Let's write it.
