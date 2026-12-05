# WP24 – Why the lab is slow whenever a cache is cold

Date: 2026-12-05, 21:05–22:15. Lab: branch `overhaul/2026-12`, DDEV on OrbStack (VM: 8 CPUs, 15 GB), TYPO3 14.3.12,
PHP 8.5.13, Content Blocks 2.4.10. Not committed. Nothing sent to production or to anyone outside; 11 anonymous GET
requests to public pages of the live site, no query strings.

Units: file sizes in bytes or MB (10^6); memory figures as PHP reports them (MiB, written "MB").

## Summary

| Question | Answer |
|---|---|
| Why 298 MB? | `tt_content` has **608 record types**. For each type the Core writes a sub-schema that holds a full copy of every field in that type's form, the `CType` field among them, and `CType` carries the item list of all **607** content elements (254 KB as written). 608 × 254 KB = **154.5 MB** for `CType` copies alone; the copied `ctrl` section (icon list of all 608 types, 58 palettes) adds 38.9 MB. The size grows with the **square** of the number of types. |
| Whose doing? | The Core's cache format: `TcaSchemaFactory` writes the schema with `var_export()`, which writes every copy in full. In memory the same schema takes **18 MB** and 0.15 s to build. Content Blocks registers in the normal way, and Desiderio already uses shared fields (`prefixFields: false` in all 244 blocks). The multiplier is the number of types: Astryx 250 + Desiderio 244 + 114 others. A plain TYPO3 14.3 with 22 system extensions writes 3.6 MB; adding 600 trivial types to it gives 219 MB. |
| What does it cost? | Loading the file without OPcache: **1.3–1.7 s and 1.19 GB peak** per request. From OPcache: **4–5 ms**, 5 MB. After an OPcache restart: 1.4 s (compiling from source) or 0.16 s (from the file cache). A whole request (`/typo3/login`): 1.5–2.6 s / 1.25 GB without OPcache, **60 ms** warm, 2.0 s for the first request after a restart, 0.32 s with the file cache. A request after a flush: **8.9 s**. |
| The 85 restarts | All are out-of-memory restarts (`oom_restarts` 86 at 21:12, 87 at 21:18; `hash_restarts` 0, `manual_restarts` 0). The schema takes **175 MB** of OPcache. Every rebuild leaves the old copy as waste. After a restart, code and schema hold ~410 MB of the 1024 MB, so the fourth rebuild runs out. Seen live: a full flush by another worker at 21:18:05, schema rewritten at 21:18:11, restart #87 at 21:18:13. |
| The `TypeError` | Not reproduced: 46 parallel cold requests with 5 forced restarts in an isolated server all answered 200. One of them peaked at **2,050 MB**, at the 2 GB `memory_limit`. |
| Production | mod_php prefork, at most 6 workers, OPcache **256 MB**, 32 MB interned strings, no file cache for Apache (CLI only), no preload. The schema fits in 256 MB only when it is compiled before most other code. After a rebuild while Apache runs it does not fit, and each request pays +1.4 s and 1.26 GB until OPcache restarts. |
| Changed | Lab OPcache 1024 → 2048 MB, applied at 22:27:54 by restarting PHP-FPM once (used 401, free 1,746 MB afterwards); production `php.ini` 256 → 1024 MB and interned strings 32 → 64 MB (**only with a later deploy**); `lab-db-cleanup` flushes only the page caches unless the schema step runs; four scripts that flushed without rebuilding now run `cache:warmup --group system`. |
| At the source | Core: a deduplicating exporter (prototype) cuts the file from 298.6 MB to **5.4 MB** (175 → 10.9 MB of OPcache) and loads an equal object graph. Lab: without Astryx 130 MB, without Desiderio 137 MB, without both 46 MB. Shorter labels: −20 to −24 %. |

## 1. What is in the 298 MB

Method: the file was copied to the host and loaded by a separate PHP 8.6 process. Stub classes turned every object
into an array, so the lab's PHP workers were not involved. Each part was measured with `var_export()`, the format of the
file; deeper nesting makes the file 7 % larger than the sum of its parts. Scripts: `a1.php` to `a5.php` in the
scratchpad (see "Files").

### Per table

| Table | Bytes (var_export) | Columns | Sub-schemata | Of which in sub-schemata |
|---|---:|---:|---:|---:|
| `tt_content` | 250,378,885 | 715 | 608 | 241,179,281 |
| `tx_scheduler_task` | 23,577,365 | 29 | 223 | 22,534,020 |
| `tx_powermail_domain_model_field` | 555,900 | 37 | 19 | 491,473 |
| `tx_news_domain_model_news` | 166,223 | 41 | 3 | 122,168 |
| 335 other tables | ≈ 5,000,000 | | | |
| **Total, 339 TCA tables** | **298,579,884** | | | |

(The database has 529 tables; 339 of them have TCA.)

### Inside `tt_content`

| Part | Bytes | Note |
|---|---:|---|
| Root fields (715) | 709,093 | Each column once. |
| Root `ctrl` and palettes | 61,156 | Of this, `typeicon_classes` (608 entries) 46,252 and palettes 11,888. |
| 608 sub-schemata, fields | 177,750,395 | 25.2 fields per type on average (11 to 37). |
| 608 sub-schemata, `schemaConfiguration` | 38,938,665 | Every type carries the root's `ctrl` in full, plus its own `showitem`. |
| One sub-schema | 353,888 to 390,266 | Median 369,852. Even `tt_content.1`, with 11 fields, has 354 KB. |

Of the 15,318 field definitions in the sub-schemata, **10,675 are identical to the root's** (161.3 MB). Only 4,643
differ through `columnsOverrides` or a label (2.5 MB).

### The ten largest repeated structures

| Structure | Copies | Bytes per copy | Total |
|---|---:|---:|---:|
| `CType` field: 607 items, 27 item groups | 608 | 254,037 | 154,454,496 |
| `ctrl.typeicon_classes`: one icon per type | 608 | ≈ 52,000 as written | ≈ 31,800,000 |
| `palettes` (58) | 608 | ≈ 11,900 | ≈ 7,200,000 |
| `space_before_class` field | 577 | 1,553 | 896,081 |
| `frame_class` field | 577 | 1,549 | 893,811 |
| `space_after_class` field | 577 | 1,385 | 799,145 |
| `colPos` field | 608 | 1,055 | 641,440 |
| `fe_group` field | 608 | 938 | 570,304 |
| `layout` field | 577 | 959 | 553,398 |
| `categories` field | 554 | 987 | 546,798 |

`tx_scheduler_task` is the same pattern on a smaller scale: 223 task types, one per console command, each with a
copy of the `tasktype` field (70,765 bytes) = 15.8 MB.

### By origin of the type (tt_content sub-schemata)

| Type prefix | Types | Bytes |
|---|---:|---:|
| `astryx_` | 250 | 92,547,421 |
| `desiderio_` | 244 | 90,271,519 |
| `innesto_` | 19 | 6,928,923 |
| `webcon_` | 18 | 6,763,931 |
| `blog_` | 14 | 5,180,083 |
| others (menus, Camino, News, Core …) | 63 | ≈ 39,500,000 |

### Why it is this large

`tt_content` has 608 record types and 715 columns. The schema writes one sub-schema per type. Each holds a full copy
of every field its form shows, among them `CType` with its item list of all 607 content elements (≈ 418 bytes per item
as written). Each also holds a full copy of the table's `ctrl` section with the icon list of all 608 types. So 608 ×
(254 KB + 52 KB + 12 KB) ≈ 194 MB grows with the square of the type count, and only ≈ 40 MB with the number of
fields. The fields that are actually different per type account for 2.5 MB.

## 2. Who makes it so

### The Core (14.3.12)

- `TcaSchemaBuilder::build()` (`vendor/typo3/cms-core/Classes/Schema/TcaSchemaBuilder.php`, lines 110–142) creates,
  for every entry of `types`, a `TcaSchema` with field objects for all fields in `showitem` and in the palettes it
  references. It merges `columnsOverrides` into them and passes `array_replace_recursive($schemaConfiguration,
  $subSchemaDefinition)` as the sub-schema's configuration. In memory, PHP shares the unchanged arrays (copy on
  write).
- `TcaSchemaFactory::load()` (`TcaSchemaFactory.php:106`) stores the result as `'return ' .
  var_export($this->schemata, true)`. `var_export` cannot express sharing, so every shared array is written in full.
- Measured in an isolated process (own `var/`, OPcache off) on the lab's TCA:

| Variant | Types | Built in | Held in memory | `var_export` size | `serialize()` size |
|---|---:|---:|---:|---:|---:|
| Full lab | 608 | 0.15 s | **18 MB** | **298,579,868** | 208,487,280 |
| Without Astryx | 358 | 0.11 s | 14 MB | 130,120,191 | |
| Without Desiderio | 364 | 0.09 s | 13 MB | 136,592,224 | |
| Without both | 114 | 0.15 s | 8 MB | 46,222,705 | |

`serialize()` does not help: it shares objects, not arrays.

### Baseline: plain TYPO3 14.3.12

Scratch project `composer create-project typo3/cms-base-distribution:^14.3` in the container (`/tmp/wp24plain`,
SQLite), then 18 more system extensions (scheduler, redirects, form, workspaces, …).

| Installation | TCA tables | tt_content types | Scheduler types | Schema file |
|---|---:|---:|---:|---:|
| Base distribution (24 extensions) | 22 | 25 | none | 2,139,454 |
| Plus 18 system extensions | 28 | 26 | 35 | 3,629,182 |
| The lab | 339 | 608 | 223 | 298,579,884 |

**Minimal reproduction for the Core** (`repro.php`; plain installation, N extra tt_content types with a two-field form,
item with label, icon, group and description, built with the Core's own `TcaSchemaBuilder`):

| Extra types | Types | Schema bytes | tt_content bytes | Bytes per type |
|---:|---:|---:|---:|---:|
| 0 | 26 | 3,629,166 | 1,235,945 | 47,536 |
| 100 | 126 | 12,888,941 | 9,842,520 | 78,115 |
| 200 | 226 | 32,802,841 | 28,383,220 | 125,589 |
| 400 | 426 | 104,550,641 | 95,224,620 | 223,531 |
| 600 | 626 | 218,858,441 | 201,746,020 | 322,277 |

Bytes per type grow linearly with the number of types, so the total grows with its square. No extension code is
needed.

### Content Blocks 2.4.10

`TcaGenerator` adds one `CType` item per block (`ExtensionManagementUtility::addTcaSelectItem`), one
`typeicon_classes` entry, and a `types` entry with `showitem` and `columnsOverrides` (577 types have overrides, 1.3 MB
of TCA). That is the Core's standard way of registering a type. It contributes the per-type data, not the
multiplication.

### Desiderio

All 244 blocks set `prefixFields: false`, so they already share columns (`header`, `variant`, `badge_text` …). Of the
715 columns, 164 start with `desiderio_` and 174 with `astryx`. Columns appear only in the sub-schemata of the types
that use them, so they grow linearly. Turning prefixed fields into shared ones would save well under 1 MB. **The
multiplier is the number of types, not the fields.**

### Verdict

The size is a property of the **Core's cache format** (full copies per type via `var_export`), multiplied by the
**number of record types** in this installation. Two complete design systems put 494 of the 608 types there. Content
Blocks and Desiderio's field definitions are not the cause.

## 3. What it costs

### Loading the schema file alone

Isolated CLI processes in the web container, each with its own OPcache (never the lab's FPM). Host load 5.2 (1 min),
VM load 2.8, 22:04.

| File | Size | No OPcache: time / heap held / peak | OPcache, run 1 = compile from source | OPcache, run 1 = from file cache | OPcache warm | In OPcache |
|---|---:|---|---|---|---|---:|
| Lab (full) | 298.6 MB | 1.31–1.70 s / 551 MB / **1,194 MB** | 1.43 s / 1,196 MB peak | 0.16 s / 176 MB peak | **4–5 ms / 5 MB** | **174.8 MB** |
| Without Astryx | 130.1 MB | 0.54–0.73 s / 245 / 542 MB | 0.63 s | 81 ms | 3 ms | 83.2 MB |
| Without Desiderio | 136.6 MB | 0.59–0.79 s / 254 / 563 MB | 0.71 s | 79 ms | 3.5–4 ms | 85.7 MB |
| Without both | 46.2 MB | 0.21–0.37 s / 90 / 211 MB | 0.27 s | 34 ms | 2.5 ms | 34.3 MB |
| Plain TYPO3 | 3.6 MB | 17–26 ms / 7 / 18 MB | 27 ms | 4 ms | 0.3 ms | 3.2 MB |
| Prototype exporter (lab) | 5.4 MB | 64–70 ms / 20 / 58 MB | 0.18 s | 17 ms | 2.3 ms | **10.9 MB** |

### A whole request

Isolated PHP built-in server, 2 workers sharing one OPcache, an isolated `var/` and its own file cache. Route
`/typo3/login` runs the full bootstrap, including the schema. The lab's frontend pages answered 500 there (image
processing folder outside the lab's own paths), so the frontend costs are not measured here. Host load 4.6, VM 2.7,
22:04–22:05.

| Situation | Request 1 | Requests 2–4 | Peak memory | OPcache used |
|---|---|---|---|---:|
| No OPcache | 2.58 s | 1.54–1.70 s | 1,252 MB every time | – |
| Lab settings, after an OPcache (re)start, no file cache | **1.98 s** | **59–68 ms** | 1,266 MB, then 32 MB | 330 MB |
| Lab settings, after a restart, file cache filled | **0.32 s** | 62–66 ms | 180 MB, then 32 MB | 330 MB |
| Production settings (256 MB), caches already built | 2.06 s | 98–115 ms | 1,266, then 46 MB | 256 MB (full) |
| Cold system caches (after a flush), lab settings | **8.88 s** (rebuilds DI, TCA, schema) | 1.81 s, then 54–71 ms | 768, 1,258, 32 MB | 455 MB |
| Cold system caches, production settings | 7.94 s | **1.37–1.67 s, every request** | **1,258 MB every time** | 220 MB, schema not cached |

The last row is the production trap. After the rebuild, the code compiled during the rebuild already fills the 256
MB, the new 175 MB schema no longer fits, and every request compiles the 298 MB file again.

Earlier figures from the same isolated app, under higher load: cold bootstrap in a CLI process 13.5 s, peak 862 MB
(host load 12); warm bootstrap without OPcache 2.83 s, peak 1,236 MB. `cache:warmup --group system` on empty caches:
11.5 s (host load 4.7).

### OPcache of the lab's PHP-FPM

A temporary probe (random 32-hex name, removed afterwards) read `opcache_get_status()` at 21:12:

| Value | 21:12 |
|---|---:|
| `memory_consumption` / used / free / wasted | 1024 / 756.7 / 32.4 / **284.7 MB (26.5 %)** |
| Interned strings | 69.8 of 96 MB, 289,740 strings |
| Cached scripts / keys | 10,514 / 20,042 of 65,407 |
| `oom_restarts` / `hash_restarts` / `manual_restarts` | **86** / 0 / 0 |
| Started / last restart | 06:01:20 / 20:59:24 |
| Hit rate | 99.96 % |

Largest cached scripts: `TcaSchema_*.php` **174.8 MB**, `ContentBlocks_Compiled.php` 15.5 MB, the DI container 7.8
MB, `tca_base_*.php` 7.3 MB, `ContentBlocks_Raw.php` 4.0 MB, `ContentBlocks_SimpleTcaSchema.php` 1.5 MB. Per area:
`var/cache/code/core` 205.7 MB, `fluid_template` 14.3 MB, all of `vendor/` and `packages/` together ≈ 200 MB.

A monitor polled every 20 s from 21:16 to 22:06 (150 samples):

| Time | Event | oom_restarts | used / free / wasted (MB) |
|---|---|---:|---|
| 21:16:17 | | 86 | 736 / 16 / 272 |
| 21:18:05 | a full flush by another worker rebuilds the DI container | | |
| 21:18:11 | `TcaSchema_*.php` rewritten | | |
| 21:18:13 | **restart** | 87 | 137 / 887 / 0 |
| 21:19 | code and schema compiled again | 87 | 410 / 614 / 0 |
| 22:06:04 | no further rewrite, no further restart | 87 | 449 / 571 / 3 |

**What the restarts are.** All 87 are out-of-memory restarts. None came from `opcache_reset()` or a full hash table.
The mechanism:
1. After a restart, code and schema hold ~410 MB.
2. Every rebuild of the schema (any `cache:flush` of all or `system`, a cache-clearing click in the backend, a
   `lab-link`, `ve-runtime`, `check-powermail` or `test-poppy` run, a Composer change) writes a new 298 MB file. PHP-FPM
   sees the new timestamp (`validate_timestamps`, `revalidate_freq=2`), compiles the new file and marks the old 175 MB
   as waste.
3. The third rebuild after a restart fills the remaining ~614 MB. Allocation fails, waste is above
   `max_wasted_percentage` (5 %), and OPcache restarts.

So 87 restarts in 15 hours mean on the order of 200–260 schema rebuilds (three per restart, fewer where other cache files added waste), roughly one every 3–5 minutes. Smaller cache files (DI
container, `ContentBlocks_*`, Fluid templates) add their own waste.

**Which actions trigger a restart.**
- A cache flush from the CLI does *not* reset the web server's OPcache: `opcache_reset()` in a CLI process only
  affects that process. The flush leads to a restart through the rebuild it causes.
- A cache flush from the backend runs `opcache_reset()` in PHP-FPM; it would count under `manual_restarts`, which
  stayed 0.
- Deleting `/tmp/opcache` (as `lab-link.sh` does) causes no restart. It only removes the file cache, so the next
  restart recompiles from source (2.0 s instead of 0.3 s for the first request).

**The window after a flush.** Verified in the isolated app: after `cache:flush` the `core` cache folder is empty. The
command loads the schema before it flushes, so its own boot does not write a new one. Until the next request or
`cache:warmup` rebuilds it (11.5 s from empty), every web request that arrives rebuilds the full schema itself: 8–9 s,
up to 1.4 GB each.

### The `TypeError` after a flush

- **Logs:** nine entries on 2026-12-05 between 18:28 and 18:38 (`var/log/typo3_*.log`), all in the window after a
  flush. The traces of the other workers end in `Bootstrap::init()` → `TcaSchemaFactory::rebuild()`.
- **Reproduction attempt** (22:06, host load 3.4): isolated built-in server, 3 workers sharing one OPcache of only 384
  MB (to force restarts), own file cache, `revalidate_freq=0`. Five rounds of: remove the isolated `var/cache/code`,
  then 9 parallel requests to `/typo3/login`. Result: 46 requests, **5 OOM restarts, all 200, no `TypeError`**.
  Requests took 6.5–11.6 s while rebuilding in parallel. **One request peaked at 2,050 MB**, at the 2 GB
  `memory_limit`.
- **Not tried:** requests of a logged-in administrator. All logged failures came through the admin panel's event
  dispatcher, and a test admin with a session was not set up for the isolated server.
- **Conclusion:** the evidence fits the earlier hypothesis (an OPcache restart, or a full OPcache, while other workers
  link classes in parallel cold rebuilds). It is still not proven. A search found related PHP reports (bugs #76451,
  #79055, #70435), none matching exactly.
- **Independent of the cause:** parallel cold rebuilds at up to 2 GB each can also simply exceed `memory_limit`. Both
  disappear when no web request has to rebuild the schema, which is what the warmup after each flush ensures (see
  section 5).

## 4. What production does (from the repository only)

| Setting | Live image (`Dockerfile.coolify`, `docker/coolify/`) |
|---|---|
| Server | `php:8.5.13-apache-trixie`, Apache prefork + mod_php |
| Workers | `MaxRequestWorkers` 6, `MaxConnectionsPerChild` 500, `KeepAlive Off` |
| `memory_limit` | 2G; container `mem_limit` 5632m, no swap |
| OPcache (Apache) | `memory_consumption=256`, `interned_strings_buffer=32`, `max_accelerated_files=50000`, JIT off, defaults otherwise (`validate_timestamps=1`, `revalidate_freq=2`, `max_wasted_percentage=5`) |
| File cache | CLI only (`php-cli.ini`); Apache has none; `/tmp/opcache` emptied at every start |
| Preload | none |
| Start | the entrypoint deletes `var/cache/code`. The following CLI steps (upgrade wizards, language packs, `cache:flush --group pages`) rebuild the system caches before Apache serves. There is no explicit `cache:warmup`. |

`origin/main` (d1fc0483, which production runs) has the same `php.ini` and installs both Astryx (`^2.7.0`) and
Desiderio (`^4.39.0`), so the live schema has the same order of size.

**What this implies.**
- After a start, the first request compiles the schema together with the rest. In the isolated test it was still
  cached, OPcache was full at 256 MB, and warm requests took ~100 ms (lab: ~60 ms, because some code stays
  uncompiled).
- When the schema is rebuilt while Apache runs (a backend cache flush, an extension change), the new file does not
  fit: +1.4 s and 1.26 GB per request. That lasts until the waste forces a restart, after which every worker
  recompiles from source (no file cache), ~2 s for the first requests.
- Each worker holds the schema in its own heap whenever OPcache does not have it. That is the "500–700 MB resident
  per worker" in `apache-mpm.conf`. Six such workers plus a CLI run are what the 5.5 GB limit was sized for.

**Live timings** (21:15–21:16, 11 requests in total):

| Page | Request | Time to first byte |
|---|---|---|
| `/` | 1 | 0.26 s |
| `/features/` | 1 | 0.14 s |
| `/content-types/` | 1 | 1.61 s |
| `/content-types/` | 2–4 | 0.12–0.20 s |
| `/robots.txt` | 1 | 0.56 s |
| `/robots.txt` | 2–3 | 0.15–0.19 s |

The first request of a page renders through PHP and the following ones come from the static file cache. From outside,
a slow render cannot be told apart from an uncached schema.

## 5. What can be done

### Lab PHP settings

| Option | Effect | Risk |
|---|---|---|
| **`memory_consumption` 1024 → 2048 (done)** | Room for ~9 schema rebuilds before a restart instead of 3, so about three times fewer restarts. Not zero. | Up to 1 GB more shared memory touched in a 15 GB VM; nothing else. |
| `max_wasted_percentage` higher | **Worse.** With waste below the threshold OPcache stops caching instead of restarting, and the new schema is compiled on every request (+1.4 s, 1.2 GB). | |
| Blacklist the schema file | **Worse:** 1.3–1.7 s and 1.2 GB per request. | |
| Drop `opcache.file_cache` | The first request after a restart goes from 0.32 s to 2.0 s, and every `typo3` CLI call gets slower. It would remove one suspect of the `TypeError`. **Kept.** | |
| `interned_strings_buffer` 96 | 70 MB used: enough. Kept. | |
| `validate_timestamps` off | Faster, but every code edit by the agents would need a manual reset. Not for a lab. | |

### Flushing during work

- **`lab-update`:** flush + `cache:warmup --group system`. Checked: the flush leaves no schema, and the warmup writes
  it in 11.5 s. Correct, and needed. The window of the warmup's duration remains.
- **`lab-db-cleanup` (changed):** a cleanup only changes rows, so it now flushes only `--group pages`. No schema
  rebuild, no 175 MB of OPcache waste, no window. With `--step=schema` it does the full flush and warmup as before.
- **`Build/Scripts/ve-runtime.sh` (3 places), `check-powermail.sh`, `test-poppy.sh` (2), `lab-link.sh` (3)
  (changed):** each full flush is now followed by `cache:warmup --group system`. Before, the next web request (often
  a Playwright browser with several parallel requests) rebuilt the schema itself. The files were replaced
  atomically, so instances already running keep reading their old copy.
- **Not changed:** `Build/Scripts/install.sh` and `sync-coolify.sh` (rare, and the latter already warms up on
  production). Anyone flushing by hand should use `ddev exec vendor/bin/typo3 cache:flush && ddev exec
  vendor/bin/typo3 cache:warmup --group system`.

### Production image (in the repository, takes effect only with a later deploy)

| Option | Effect | Risk |
|---|---|---|
| **`opcache.memory_consumption` 256 → 1024, `interned_strings_buffer` 32 → 64 (done in `docker/coolify/php.ini`)** | Schema and code fit even after a rebuild while Apache runs. Measured with lab-like settings: 1.8 s once, then 54–71 ms, instead of 1.4 s on every request. A worker serving from shared memory peaks at 32–46 MB instead of 1.26 GB. | 1 GB shared inside the 5.5 GB container limit, offset by much smaller workers. Check `apache-mpm.conf` and `mem_limit` comments after the deploy. |
| Explicit `cache:warmup --group system` in the entrypoint before Apache starts | Makes the warm start explicit instead of a side effect of the other CLI steps. | Entrypoint change, not PHP configuration: proposed only. |
| `opcache.file_cache` for Apache | Faster first request after a restart. | Adds a second cache directory to manage. Not needed once restarts are rare. |

### At the source

All sizes below are for the lab. The "in OPcache" column is what actually limits.

| Option | Schema file | In OPcache | Breaks |
|---|---:|---:|---|
| As now | 298.6 MB | 174.8 MB | – |
| **Core: write identical field objects and arrays once and reference them** (prototype `proto.php`: a pool `$p[]` of 6,829 values, the tree points into it) | **5.4 MB** | **10.9 MB** | Nothing in the content. The prototype loads an object graph that is `==` to the original. Sub-schemata then share field objects; they are immutable in practice, but the Core would have to confirm that. Needs a Core change. |
| Core: reference only the record-type field (`CType`, `tasktype`) instead of copying it | 72.9 MB | not measured | Same as above, smaller change. |
| Core: build sub-schemata lazily from the cached TCA | 5.2 MB | small | Sub-schemata cost build time on first use per request. Larger Core change. |
| Lab: install only one design system | 130.1 MB (no Astryx) / 136.6 MB (no Desiderio) | 83–86 MB | The removed system's content elements (rows, translations, showcase pages) stop rendering. A product decision. |
| Lab: neither design system | 46.2 MB | 34.3 MB | All of both catalogues. |
| Desiderio: fewer record types (for example one type per group with a "variant" field, 244 → ~25) | ≈ 140 MB (estimated from "without Desiderio" + 25 types) | ≈ 90 MB | Every existing `CType` value in `tt_content` and its translations needs migrating, plus templates, TypoScript, previews, the new-content wizard, Solr mappings, seeders and payloads. A major version. |
| Content Blocks/Desiderio: no `description` on the `CType` items, short translation domains instead of `LLL:EXT:…` paths | −20 % (no description) to −24 % of tt_content | similar | The wizard loses its descriptions. Gains little: the square stays. |
| Desiderio: shared instead of prefixed fields | < 1 MB | – | Already done (`prefixFields: false` everywhere). |

## For the owner to decide

1. **Core report** (not sent): the schema cache grows with the square of the record types because `var_export`
   writes a full copy of each sub-schema's fields and `ctrl`. Reproduction: the `repro.php` table above (plain 14.3.12,
   600 trivial types → 219 MB). Proposal: a deduplicating exporter (prototype: 298.6 → 5.4 MB, equal objects) or lazy
   sub-schemata. Whether and how to send it is the owner's call.
2. **Deploy** of the production `php.ini` change (256 → 1024 MB), and whether the entrypoint should get an explicit
   `cache:warmup --group system`.
3. **Both design systems in one installation:** they make up 494 of 608 types and ~80 % of the schema. Keeping both is
   a product decision; with the Core fix it would stop mattering.
4. **The `TypeError`:** a repeat of the reproduction with a logged-in admin on a quiet lab (steps in
   `wp21-lab-corrections.md` item 6). With the warmups in place it should not occur during normal work.
5. **Whether to keep** the `lab-db-cleanup` change (page caches only) and the warmup lines in the four test scripts.

## What I did to the lab, including one mistake

- **Mistake:** at 21:14:45 I ran `cache:flush` in the isolated app (own `var/`). That app shares the lab's database,
  so the run also emptied the lab's **database-backed caches**: `cache_pages`, `cache_hash`, `cache_rootline`,
  `cache_staticfilecache` (with its static files under `public/`), `cache_nrllm_*`, `cache_ttaddress_*`,
  `cache_tx_solr*` and the other `cache_*` tables. The lab's file caches (`var/cache/code`, TCA schema, DI container)
  were not touched. Everything in those tables is rebuilt on demand, but pages rendered more slowly until their caches
  filled again, and cached LLM responses and geocoding results are gone. After that I gave the isolated app a config
  copy with null backends for those caches, never ran a flush there again, and emptied the isolated cache folder by
  hand instead.
- **Isolated app:** `/tmp/wp24-<random>` in the web container (own `var/`, links to `vendor`, `packages`, `public`).
  **Scratch project:** `/tmp/wp24plain` (SQLite). Both are in the container's `/tmp` and outside the lab.
- **Probes:** `public/wp24-<32 hex>.php` and `…-m.php`, removed at the end (see below).
- **Restart:** PHP-FPM once, at 22:27:54 (next section).

## Restart

The new size was applied once, at **22:27:54**, by copying `.ddev/php/performance.ini` into the container's PHP
configuration and restarting **only PHP-FPM** (`supervisorctl restart php-fpm`, a few seconds; the container,
Mutagen and the database kept running). Conditions at that moment: host load 9.76, no Playwright or Chromium process.
From 22:07 to 22:22 film captures of this project were running, so I waited in 5-minute steps. The file in `.ddev/php/`
keeps the setting for the next `ddev restart`.

Right after the restart:

| Value | Before (21:12) | After (22:28) |
|---|---:|---:|
| `memory_consumption` | 1024 MB | **2048 MB** |
| Used / free / wasted | 757 / 32 / 285 MB | 401 / 1,746 / 0 MB |
| `oom_restarts` since start | 86 | 0 |
| `/` first request after the restart | | 2.48 s (compiles and renders), then 9 ms |
| `/typo3/login` | | 0.15 s |

With ~400 MB in use and 175 MB of waste per rebuild, about nine schema rebuilds now fit before a restart (before:
three). Whether the restart rate drops as predicted can only be seen over a working day: compare `oom_restarts` against
the number of flushes.

The probes `public/wp24-<hex>.php` and `…-m.php` were removed at 22:28; the isolated server is stopped.

## Files

- Scripts (scratchpad): `load.php`, `a1.php`–`a5.php` (analysis), `exp1.php`/`exp1b.php` (builds and variants),
  `exp2.php` (load cost), `proto.php` (deduplicating exporter), `repro.php` (Core reproduction), `suite-in.sh`
  (cost suite), `monitor.log`, `suite.log`. Container copies in `/tmp/wp24-scripts/`.
- Changed: `.ddev/php/performance.ini`, `docker/coolify/php.ini`, `.ddev/commands/host/lab-db-cleanup`,
  `Build/Scripts/ve-runtime.sh`, `Build/Scripts/check-powermail.sh`, `Build/Scripts/test-poppy.sh`,
  `Build/Scripts/lab-link.sh`.

---

# Round 2 (2026-12-05, 22:28–22:55)

Same rules as round 1. Nothing committed, nothing sent, nothing on production. No Composer run in the lab, no reseed,
no flush of the lab. All experiments ran in isolated copies in the web container: app A
(`/tmp/wp24-<hex>`, the lab's `vendor/` linked), app B (`/tmp/wp24b-<hex>`, its own **copy** of `vendor/` with
the patch applied), a Core clone (`/tmp/wp24core`) and the plain scratch project (`/tmp/wp24plain`).

## R2.1 The production image builds its system caches before Apache serves

**Changed** (takes effect only with the next deploy of the image):

| File | Change |
|---|---|
| `docker/coolify/entrypoint.sh` | New step `cache:warmup --group system` as `www-data`, with the image's own PHP settings (`php-cli.ini` + `zz-typo3-production.ini`, `-d memory_limit=1536M` like every other step). |
| `docker-compose.coolify.yml` | `TYPO3_CACHE_WARMUP: ${TYPO3_CACHE_WARMUP:-1}`. |
| `docs/coolify-deployment.md` | One paragraph describing the step. |

**Where the step runs.** It is the last command-line step, after `extension:setup`, the upgrade wizards, the
language packs, the page-cache flush, the chat settings and cleanup and the Agent Nexus cleanup. It runs before the
chat workers start and before `exec docker-php-entrypoint` starts Apache. The start empties `var/cache/code` near
its beginning. The earlier steps rebuild parts of it as a side effect, and this step rebuilds all system caches
explicitly, so nothing after it changes them.

**How it fails.** If the command fails, or if it succeeds without writing a `TcaSchema_*.php`, the entrypoint prints
an `ERROR` line and exits 1. The container does not start, and the deployment log says why. `TYPO3_CACHE_WARMUP=0`
skips the step in an emergency.

**Cost.** Measured with the image's CLI settings (OPcache on, 1024 MB, file cache, `memory_limit=1536M`) on the lab's
code: **13.0 s and 828 MB peak** from empty caches, 10.5 s and 772 MB when caches already exist. The deploy takes
about 13 s longer.

**Effect.** No visitor's request rebuilds the schema after a deploy. Apache's OPcache still compiles the 298 MB file
once, on the first request that needs it: 2.0 s for that request, then 60–70 ms. With 1024 MB the schema fits no
matter which request compiles it.

### RAM with the settings now in the repository

Six prefork workers, 1024 MB shared OPcache, unpatched Core. Measured in the isolated server with the new production
settings; private and shared memory from `/proc/<pid>/status`.

| Part | Memory |
|---|---|
| Shared OPcache, right after a start | 330–455 MB |
| Shared OPcache, ceiling (as rebuilds leave waste) | 1024 MB |
| Shared OPcache, cgroup accounting | counted once, not per worker |
| Per worker, warm: own memory (`RssAnon`) | 25–71 MB |
| Per worker, warm: shared OPcache pages it has touched | 175–259 MB (already counted above) |
| Per worker, warm: PHP's own peak | 32–46 MB |
| Per worker, while compiling the schema (first request, or the first after a rebuild) | **1.26–1.47 GB** (`VmHWM` 1,472 MB) |
| Two chat workers (`ai-chat:worker`, from `docker-compose.coolify.yml`'s own figures) | ~180 MB peak each |
| One CLI run (scheduler, a data run) | ~0.8–1.0 GB peak (warmup: 828 MB) |

**Totals:**
- **Steady state** (schema in OPcache): 1 GB shared + 6 × ~70 MB + 2 × ~180 MB ≈ **1.8 GB** at most. Today's
  comments assume 6 × ~700 MB = 4.2 GB, because without room in OPcache every worker kept the schema in its own heap.
- **Worst moment** (several workers compile the schema in the same 1–2 s, after a schema rebuild while Apache runs):
  1 GB + n × 1.47 GB. Two at once ≈ 4 GB; four would exceed the 5.5 GB `mem_limit`, and the kernel would kill a
  worker. The warmup removes this moment at a deploy, but a backend "flush all caches" on production can still cause
  it.
- **With the patch** (R2.2), compiling the schema takes ~0.2 GB instead of 1.47 GB, so even six at once stay below
  2.5 GB.
- **What the owner compares with the machine:** about 2 GB for the web container in normal operation (of 15.6 GB on
  the host and a 5.5 GB `mem_limit`), plus the short compile peaks above.

## R2.2 The deduplicating schema cache writer as a Core patch

**Form.** The lab applies patches with `cweagans/composer-patches` 2.0.0:
- a diff relative to the package root;
- declared under `extra.patches` in `composer.json`, with checksums in `patches.lock.json`;
- `composer-exit-on-patch-failure: true`.

The patch has that form:

- `docs/reports/2026-12-overhaul/wp24-patch/typo3-cms-core-tca-schema-cache-dedup.patch` (SHA-256 `9463ac73…aea8`).
  It changes one file, `Classes/Schema/TcaSchemaFactory.php`: 115 lines added, 1 removed. The reader is unchanged:
  the cache entry stays a PHP file returning the `SchemaCollection`.
- **Not applied in the lab.** To apply it later: copy it to `patches/`, add
  `"typo3/cms-core": {"TCA schema cache: write shared arrays once": "patches/typo3-cms-core-tca-schema-cache-dedup.patch"}`
  under `extra.patches`, run `composer patches-relock`, then `composer install`, then
  `cache:flush` + `cache:warmup --group system`.

**What it does.**
- `load()` calls `exportSchemata()` instead of `var_export()`.
- The exporter walks the collection. Each array that contains no object and whose code is longer than 512 bytes goes
  into a pool `$p[]` once and is referenced from everywhere it occurs. Objects are written as
  `\Class::__set_state([...])` with the same property names `var_export()` uses (taken from `(array)$object`), so
  each occurrence is still its own object.
- The code is wrapped in `return (static function (): SchemaCollection { $p = []; …; return …; })();`, so no variable
  leaks into `SimpleFileBackend::require()`.
- **Before anything is written,** the code is `eval`ed and compared strictly with the built collection (same classes,
  property names and order, keys and order, scalars with `===`, enums by identity). On any difference or exception
  the method returns the Core's original `var_export()` form. A wrong cache entry is never written.

**Proof.**

| Check | Result |
|---|---|
| File size, lab TCA | 298,579,884 → **11,969,178 bytes** (−96 %) |
| Equality, every table and record type | 339 tables and 906 record types compared with a strict structural comparison: freshly built = patched file = unpatched file, **0 differences** |
| `tt_content` with 1 type | equal, deduplicated format, 4.75 MB |
| `tt_content` with 0 types (no `types` key) | equal, deduplicated format, 4.74 MB |
| Only the `pages` table / empty TCA | equal / equal |
| Fallback (a `stdClass` placed in a column's config) | plain `var_export()` form written |
| Core unit tests `Tests/Unit/Schema` (v14.3.12 clone) | 86/86 pass, patched and unpatched |
| Core unit suite (all of `core/Tests/Unit`, 8,450 tests) | 3 errors + 19 failures, **the identical list unpatched and patched** (MFA recovery codes, locales, date formatter, rotating file writer, XML parser, one DataHandler test: environment) |
| Core functional tests (SQLite): `Functional/Schema`, `Functional/Domain`, `Functional/DataHandling/Regular` | 65 + 83 + 16 pass. All 17 schema cache files the test instances wrote are in the deduplicated format, so the new code ran. |
| Lab unit suite (`Build/UnitTests.xml`) in app B, Core class loaded from the patched copy | **527 tests, OK** |

**Costs, unpatched (A) and patched (B).** Same moment, host load 6–8, VM load 2–2.7, lab settings (2048 MB) unless
noted.

| Measurement | Unpatched | Patched |
|---|---:|---:|
| OPcache memory for the schema | 174.8 MB | **57.2 MB** |
| `require` without OPcache | 1.31–1.34 s, 1,194 MB peak | **0.13–0.16 s, 122 MB** |
| `require`, compile (as after a restart) | 1.40 s, 1,196 MB | 0.63 s, 179 MB |
| `require`, warm | 4.5–4.9 ms | 4.0–4.8 ms |
| `cache:warmup --group system` (CLI, OPcache off) | 10.8–11.5 s, 996 MB | 12.2 s, 535 MB |
| Request after an OPcache start (first, then warm) | 2.58 s / 66–72 ms | 1.17–1.79 s / 55–85 ms |
| Cold system caches, first two requests | 8.59 s (766 MB), 1.87 s (**1,258 MB**) | 8.71 s (315 MB), 0.84 s (**204 MB**) |
| Production settings (256 MB), cold caches, requests 2–4 | **1.57–1.77 s each, 1,258 MB** (schema not cached) | **0.17–0.18 s** (schema cached) |

**When the Core is updated and the patch no longer applies.** Shown in the plain project with composer-patches 2.0.0
and `composer-exit-on-patch-failure: true`:
1. The patch applies to 14.3.12.
2. A Core change to the replaced line was simulated by changing the patch's `-` line. The next `composer install`
   (Core reinstalled) stops with "No available patcher was able to apply patch … to typo3/cms-core" and **exit code
   1**. The Core in `vendor/` stays the unpatched original, which writes the correct, large format.

So an update cannot leave a wrong cache:
- either the patch applies exactly and the runtime check guards the output;
- or the install fails loudly and the Core stays original.

One caveat: `composer patches-repatch` reported the same failure but **exited 0**. Scripts must use `composer
install`'s exit code, as the Dockerfile does. A patch that still applies to a changed Core whose schema classes gained
new kinds of values is caught by the runtime comparison, which then writes the plain form.

## R2.3 Text for the Core team

`docs/reports/2026-12-overhaul/wp24-core-schema-cache-writeup.md`: the mechanism, the arithmetic, the minimal
reproduction (plain 14.3.12, 600 trivial types → 219 MB), the measurements, the fix in brief and the patch as an
attachment. It names no project and no owner. Not sent.

## R2.4 The `TypeError` with a logged-in administrator

**Setup** (app A, lab code unpatched, own `var/`, the lab's database):
- A one-run administrator `wp24-typeerror` (uid 347): random password in a 0600 file, never printed; admin panel
  switched on by user TSconfig (`admPanel.enable.all = 1`).
- Logged in through the login form; a backend session cookie was received (303).
- PHP built-in server with 3 workers sharing one OPcache, own file cache (as the lab has), `memory_limit=2G`.
- Each round: the isolated `var/cache/code` removed (a full flush of system caches), then 9 parallel requests with the
  session: page module, `/typo3/main` (×2), dashboard, the agentation AJAX proxy, media and site configuration
  modules, and `/`. Five rounds per configuration.
- Afterwards the user, its sessions, locks and log rows were deleted and the password file removed (checked: 0 rows
  left).

| Configuration | Requests | OPcache restarts | Max peak | Requests at 2 GB, died | `TypeError` |
|---|---:|---:|---:|---:|---:|
| Old lab: 1024 MB + file cache | 48 | 1 | 1,547 MB | 0 | 0 |
| New lab: 2048 MB + file cache | 48 | 0 | 1,378 MB | 0 | 0 |
| Forced restarts: 384 MB + file cache | 48 | 5 | **2,050 MB** | **13**: "Allowed memory size of 2147483648 bytes exhausted (tried to allocate 499564544 bytes)" in `SimpleFileBackend.php:278` (`require` of the schema) | 0 |
| Same, **patched Core** | 48 | 3 | **369 MB** | 0 | 0 |

The 401 responses come from the AJAX proxy without its token, and the 500 on `/` is the isolated server's image
folder issue from round 1. Neither is related.

**Result.**
- **The `TypeError` did not reproduce**, in 20 rounds and 180 parallel cold requests with a backend session, the
  admin panel on and up to 5 OPcache restarts.
- **What does reproduce, under one condition: memory exhaustion.** The condition is OPcache unable to hold the new
  schema (full or restarting) while several requests rebuild or compile it in parallel. Each such request compiles the
  298 MB file in its own memory, and with the file cache PHP allocates another 476 MB to write it there, so it passes
  2 GB and dies.
- **Do the new settings remove the condition?** They make it rarer, they don't remove it. 2048 MB had no restart in
  these rounds, but the condition comes back whenever waste fills the memory. The warmup after every flush (round 1)
  keeps web requests from rebuilding. The patch removes the condition: 369 MB peak with restarts forced.
- The logged `TypeError`s of 18:28–18:38 happened in exactly such windows. Whether they are a second face of the same
  state (a request whose class loading is cut short when another worker restarts OPcache) stays open. Repeating the
  test with real PHP-FPM workers is the next step if it recurs.

## R2.5 What my flush of 21:14 removed, and whether it matters

| Cache | Who reads it | Could a page view or a test now trigger an outside call to refill it? | Refill |
|---|---|---|---|
| `nrllm_responses` (model answers and embeddings) | nr-llm's `CacheMiddleware`. Chat/completion answers are cached only if the configuration's `answer_cache_ttl` > 0; embeddings only if the caller passes `cache_ttl` > 0. | **No new exposure.** All 12 configurations have `answer_cache_ttl = 0` (provider: OpenAI, paid), and no caller in the lab passes `cache_ttl`, so nothing durable was kept there; the default lifetime is 3600 s anyway. Agent Nexus demos and the backend AI features call the model on every request, with or without this cache, and Agent Nexus is budget-guarded by `LlmGuard`. | Not needed. |
| `nrllm_idempotency`, `nrllm_circuit`, `nrllm_health`, `nrllm_reachability` | Duplicate-request protection, circuit breaker, health and reachability probes | Transient state with lifetimes of seconds to minutes. Reachability is probed without tokens. | Not needed. |
| `ttaddress_geocoding` | Only `GeocodeService`, which only the CLI command `tt_address:geocode <google-key>` uses. No scheduler task, no web path. | **No.** Nothing in a page view or a test geocodes. The service stores only successful results, and those were also written into the `tt_address` rows (12 of 4,813 have coordinates and keep them). A future command run asks only for rows without coordinates, as before. | Not needed. |
| `cowriter_ratelimit` | Cowriter's per-user rate limit | The current window's counters reset: one window allows a few more requests. | Not needed. |
| `pages`, `hash`, `rootline`, `staticfilecache`, Solr configuration, news/address categories | Rendering | Refill on demand, at the first page view of each page. No outside calls. | Refilled by use. If wanted: `ddev warm`. |

**Answer.** The flush removed no paid result that would have been reused. A visitor's page view or a test cannot
trigger a paid model call or a geocoding request *because* of it. Where the lab makes paid model calls (Agent Nexus
demos, backend AI tools), it makes them whether or not these caches are full.

## Left in place for the owner

- Container `/tmp`: app A, app B (with its `vendor/` copy, 583 MB), `/tmp/wp24core` (the Core clone with dev
  dependencies) and `/tmp/wp24plain`. Their `patches/` copy is the deliberately broken one from the failure test. All
  can be deleted. Scripts are in `/tmp/wp24-scripts/` (`proof.php`, `te.sh`, `suite2-in.sh`).
- The patch: composer-patches stored its copy in the shared Composer cache
  (`/mnt/ddev-global-cache/composer/patches/<sha256>.patch`), as it does for every patch.
- No probe file is served, no isolated server is running, and the one-run administrator is gone.
