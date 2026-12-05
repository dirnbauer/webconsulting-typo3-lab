# TCA schema cache grows with the square of the number of record types

TYPO3 14.3.12, PHP 8.5. Written for the TYPO3 Core team. Not sent.

## What happens

`TcaSchemaFactory::load()` stores the built schema as
`'return ' . var_export($this->schemata, true) . ';'` in the `core` cache.

`TcaSchemaBuilder` gives every entry of `types` its own sub-schema:
- the field objects of all fields in that type's `showitem` and palettes;
- a configuration made from `array_replace_recursive($ctrl, $typeDefinition)`.

In memory PHP shares these arrays (copy on write), so the built schema is small. `var_export()` cannot express
sharing, so every sub-schema is written with full copies of:
- the record-type field's configuration (`tt_content.CType`, including the item list of every type);
- the `ctrl` section (including `typeicon_classes`, with one entry per type, and all palettes).

So each type's sub-schema grows with the number of types, and the file grows with the square of it.

## Arithmetic (one installation with 608 `tt_content` types)

| Part | Size |
|---|---:|
| `CType` configuration (607 items) | 254 KB per copy |
| Copies of it | 608 |
| `CType` copies in total | 154 MB |
| `ctrl` (type icons and palettes) per copy | ≈ 64 KB |
| `ctrl` copies in total | ≈ 39 MB |
| Fields that actually differ per type | 2.5 MB |
| **Whole cache file** | **298.6 MB** |

The same schema takes 18 MB in memory and builds in 0.15 s. The scheduler table shows the same pattern: 223 task
types × the `tasktype` field (71 KB) = 16 MB.

## Minimal reproduction (plain TYPO3 14.3.12, no third-party extensions)

1. Set up `typo3/cms-base-distribution:^14.3`.
2. Add N `tt_content` types, each with:
   - one `CType` item with `label`, `value`, `icon`, `group` and `description`;
   - one `typeicon_classes` entry;
   - a `showitem` of `--palette--;;general,header,bodytext,--div--;core.form.tabs:access,--palette--;;hidden`.
3. Build the schema with `TcaSchemaBuilder::buildFromStructure()` and measure `strlen(var_export($schemata, true))`.

| Extra types | Types | Cache entry | `tt_content` part | Per type |
|---:|---:|---:|---:|---:|
| 0 | 26 | 3.6 MB | 1.2 MB | 47.5 KB |
| 100 | 126 | 12.9 MB | 9.8 MB | 78.1 KB |
| 200 | 226 | 32.8 MB | 28.4 MB | 125.6 KB |
| 400 | 426 | 104.6 MB | 95.2 MB | 223.5 KB |
| 600 | 626 | 218.9 MB | 201.7 MB | 322.3 KB |

The size per type grows linearly with the number of types. Installations that use content-element libraries (for
example Content Blocks catalogues) reach several hundred types.

## Measurements (the 608-type installation, PHP 8.5)

| | Plain export (now) | Proposed export |
|---|---:|---:|
| Cache file | 298.6 MB | 12.0 MB |
| OPcache memory for the file | 174.8 MB | 57.2 MB |
| `require` without OPcache | 1.3 s, 1.19 GB peak | 0.13–0.16 s, 122 MB peak |
| `require` from OPcache | 4–5 ms | 4–5 ms |
| Compile after an OPcache restart (no file cache) | 1.4 s, 1.2 GB peak | 0.63 s, 179 MB peak |
| `cache:warmup --group system` | 11.2 s, 996 MB peak | 12.2 s, 535 MB peak |
| First backend request after a cold cache, then the next | 8.6 s, then 1.8 s at 1.26 GB | 8.7 s, then 0.84 s at 204 MB |
| Requests while OPcache is too small for the file (256 MB) | 1.4–1.6 s and 1.26 GB on every request | 0.17–0.18 s |

Further effects:
- Every rebuild leaves the old 175 MB compiled copy as OPcache waste. With `opcache.memory_consumption=1024` this
  caused 87 out-of-memory restarts in 15 hours of development work.
- With restarts forced during parallel cold requests, 13 of 45 requests exceeded a 2 GB `memory_limit` inside
  `SimpleFileBackend::require()`. Each was compiling the file and allocating another 476 MB.
- With the proposed export, the same test peaked at 369 MB.

## Idea of the fix

Write each data-only array (an array without objects inside) once into a pool at the top of the cache file, and
reference it from every place it occurs. Objects are still created per occurrence through `__set_state()`, exactly as
`var_export()` creates them now. Arrays are values in PHP, so the loaded schema is the same.

Before writing, the generated code is evaluated and compared strictly with the built collection (classes, property
names, keys and their order, scalars with `===`). On any difference or error the current `var_export()` form is
written instead.

An alternative with a larger change: keep only the root schemata in the cache and build sub-schemata on first use
(5.2 MB for the same installation).

## Proof done for the patch

- **Structural comparison:** the loaded schema equals both the freshly built one and the plain export's, for all 339
  tables and 906 record types.
- **Edge cases:** zero types (no `types` key), one type, a single table and an empty TCA all come out equal.
- **Fallback:** a value that cannot be exported leads to the plain form.
- **Core unit tests:**
  - `typo3/sysext/core/Tests/Unit/Schema`: 86 tests pass.
  - The whole core unit suite: the same 22 environment-related failures with and without the patch, none of them in
    the schema code.
- **Core functional tests** (SQLite) pass:

  | Directory | Tests |
  |---|---:|
  | `typo3/sysext/core/Tests/Functional/Schema` | 65 |
  | `…/Domain` | 83 |
  | `…/DataHandling/Regular` | 16 |

## Attachment

`wp24-patch/typo3-cms-core-tca-schema-cache-dedup.patch`: a diff of `Classes/Schema/TcaSchemaFactory.php`
against 14.3.12: 115 lines added, 1 removed. No change to the reader is needed: the cache entry stays a PHP file that returns
the collection.
