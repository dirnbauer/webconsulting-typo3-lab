# q08-datahandler, run 3

Machine: MacBook Pro, Apple M1 Max, 64 GB. Ollama 0.40.21, model qwen4, think true, temperature 1, top_p 0.95, top_k 20, min_p 0, num_ctx 16384. Started 2026-12-05T20:23:07.307Z.

## Prompt

TYPO3 14 PHP, backend context: create a new tt_content record of CType 'text' with the header 'Hello' on page 12 using the DataHandler. Show the code.

## Answer

## Prerequisites

Three things matter before the DataHandler will do anything:

1. **You need an authenticated backend user** – `DataHandler` reads `$GLOBALS['BE_USER']` for permission checks, workspace and versioning. It is not usable in a frontend request without a logged‑in BE user.
2. **The user needs write access** – table permission (`tt_content`) and write permission on page 12. The DataHandler enforces this itself and just logs "Permission denied", so an early check gives nicer errors.
3. **New records get a `NEW…` placeholder id** – that key must be unique and is replaced by the real uid while processing.

## Minimal version

```php
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

$dataMap = [
    'tt_content' => [
        'NEW' . uniqid() => [
            'pid'    => 12,
            'CType'  => 'text',
            'header' => 'Hello',
        ],
    ],
];

$dataHandler = GeneralUtility::makeInstance(DataHandler::class);
$dataHandler->start($dataMap, []);
$dataHandler->process_datamap();
```

## Full version as a service

```php
<?php

declare(strict_types=1);

namespace My\Vnd\Myext\Service;

use RuntimeException;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class TextElementFactory
{
    public function createOnPage(int $pageUid, string $header = 'Hello'): void
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;

        // 1) DataHandler requires a backend user context
        if ($backendUser === null || $backendUser->isNew()) {
            throw new RuntimeException(
                'DataHandler requires an authenticated backend user.',
                1717000001
            );
        }

        // 2) Fail early with a meaningful message (admins pass automatically)
        if (!$backendUser->check('tables_modify', 'tt_content')) {
            throw new RuntimeException(
                'Current backend user is not allowed to create tt_content records.',
                1717000002
            );
        }

        // 3) Data map: table => [newId => fieldValues]
        $dataMap = [
            'tt_content' => [
                'NEW' . uniqid() => [
                    'pid'      => $pageUid,
                    'CType'    => 'text',
                    'header'   => $header,
                    'bodytext' => '',
                    // 'ColPos' => '',  // empty => sorting is recalculated automatically
                    // 'sys_language_uid' => 0, 'l10n_parent' => 0, 'l10n_diffsource' => '',
                ],
            ],
        ];

        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($dataMap, [], true); // 3rd argument: skip the versioning log
        $dataHandler->process_datamap();         // only needed if you have $cmd actions: process_cmdmap()

        // 4) The DataHandler reports problems in its result/log instead of throwing
        $errors = $dataHandler->errorMSG ?? [];
        if ($errors !== []) {
            throw new RuntimeException(
                'DataHandler refused the record: ' . json_encode($errors),
                1717000003
            );
        }
    }
}
```

## Notes and gotchas

- **Errors:** `DataHandler` never throws on invalid data – it accumulates messages (`errorMSG` / `getLog()`), so always evaluate the result. Depending on your exact 14.x patch level, double‑check which accessor is current in `typo3/sysext/core/Classes/DataHandling/DataHandler.php`.
- **`NEW…` id:** must be

## Numbers

```json
{
  "prompt_tokens": 63,
  "prompt_s": 0.08148,
  "gen_tokens": 12000,
  "gen_s": 338.468309667,
  "gen_tps": 35.45383617097307,
  "load_s": 0.00539,
  "total_s": 338.558114084,
  "done_reason": "length",
  "load_1min_before": 15.26,
  "load_1min_after": 17.2
}
```

## Thinking

The user wants TYPO3 14 PHP code, backend context, creating a tt_content record with DataHandler. Let me write proper modern TYPO3 v14 code.

In TYPO3 v14 (and v13+), the DataHandler is instantiated via `GeneralUtility::makeInstance(\TYPO3\CMS\Core\DataHandling\DataHandler::class)`. Backend user authentication is required for DataHandler; `$BE_USER->check', 'modify', ...` permission checks.

Standard approach:

```php
<?php

declare(strict_types=1);

namespace My\Vendor\Extension\Domain\Service;

use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Type\Bitmask\Permission;

final class ContentObjectFactory
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function createTextElement(int $pageId, string $header): void
    {
        $GLOBALS['BE_USER']->check('tables_modify', 'tt_content');

        $dataMap = [
            'tt_content' => [
                'NEW...' => [
                    'pid' => $pageId,
                    'CType' => 'text',
                    'header' => 'Hello',
                    'bodytext' => '',
                    'ColPos' => '',
                ],
            ],
        ];

        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($dataMap, []);
        $dataHandler->process_datamap();
        
        $errors = $dataHandler->errorMSG;
        ...
    }
}
```

Important notes for TYPO3 v13/v14:
- `$dataHandler->errorMSG` is now an array? Actually in TYPO3 v12+, `$errorMSG` became... Let me recall. In TYPO3 v11, `$TCA->errorMSG`? Hmm. Actually DataHandler has `public array $errorMSG` — hmm. Let me recall: In TYPO3 v12/v13, `DataHandler::$errorMSG` is still an array? There's `getLog()`, `getLogdata()`, `updateLog()`. Historically `$error_MSG`? No — it's `$this->errorMSG` array of strings? Hmm, actually in TYPO3 Core DataHandler, there is:

```php
/**
 * Log messages
 * @var array
 */
public $errorMSG = [];
```

Hmm, I think in TYPO3 v13 it changed. Let me think: TYPO3 v13 introduced "DataHandler: $errorMSG is now..."? I'm not 100% sure. There were deprecations: `[BUG] DataHandler` ... Actually I recall in TYPO3 v13 (or 12.4?), `$TCA` stuff... Let me be careful and mention both, or use `getLog()`.

Actually I'm fairly confident: In TYPO3 v14, `DataHandler::$errorMSG` still exists as an array of messages (strings possibly with UIDs). Hmm, but I recall a change in v13: "Change: DataHandler $errorMSG / $updateList ..." Not certain.

Let me think about the actual current DataHandler signature in v13/v14. Key public API:
- `start(array $data, array $cmd, $skipLog = false)`
- `processCmdmap_class(...)`, `processCmdmap(...)`
- `processDatamap_class(...)` — deprecated? In v13 `process_datamap()` and `process_cmdmap()` were... Hmm. Actually I believe there's a deprecation in TYPO3 v13: `DataHandler::process_datamap()` and `DataHandler::process_cmdmap()` still exist. There were renames in v13: `checkEditLock`, ...

Hmm, I recall a v14 breaking change list: "Change: `DataHandler::process_datamap()`"... Not sure.

Let me think about what's known for TYPO3 v14 breaking changes (v14 is expected to be released around... TYPO3 v13 released March 2025; v14 planned for ~2027?). Actually TYPO3 release cycle: v12 (Oct 2023), v13 (Mar 2025), v14 (expected late 2026?). So v14 is quite new/upcoming.

Known v13 changes relevant here:
- `$GLOBALS['LANG']` etc.
- Deprecation of `[GLOBAL]`...
- In v13, `DataHandler::start()` — the `$skipLog` param? Still there.
- The `t3ver` stuff.

Actually there is a known v14 breaking change: "Change: Backend user authentication / `$GLOBALS['BE_USER']`"... no.

I should write robust code and note the essential bits. Let me also mention `TypoScriptFrontendController` not needed.

Important points for creating records via DataHandler in backend context:
1. Must have an authenticated backend user (DataHandler relies on `$GLOBALS['BE_USER']`).
2. Must check permissions: `$GLOBALS['BE_USER']->check('tables_modify', 'tt_content')` and page-level permission `$GLOBALS['BE_USER']->check('default_modify', ...)`. Actually DataHandler does permission checks itself (`processDatamap` → `checkRecordPermission`). But in backend context it's recommended to verify page permissions.
3. New records use uid `'NEW' . $timeValue` or a unique key.
4. After processing, check errors.

Also relevant in TYPO3 v13+: `DataHandler` now requires the fields to be in TCA `ctrl`. `CType` 'text' has been renamed? In TYPO3 v13, the "text" CType... There was work on "textmedia" and new content elements. In TYPO3 v13/v14, `text` still exists. Hmm, but there's the new "Text with Media" merging. In v13 there's `text` and `textmedia` still. Fine.

Also required fields for tt_content: `pid`, `CType`, `list_type`... `header` is fine. Also need `ColPos`? Not required.

Also in TYPO3 v13+, records use "site" root line / pages language: `sys_language_uid` defaults to 0 (default language), `l10n_parent` etc.

Another v13 change: `DataHandler` returns errors as `array` and there's `getLog()` returning array of log entries. Let's mention `$dataHandler->errorMSG` but also `$dataHandler->getLog()`.

Hmm, I want to be accurate. Let me recall the actual TYPO3 v13 DataHandler source:

```php
class DataHandler
{
    ...
    /**
     * Log messages
     */
    public array $errorMSG = [];
```

Hmm, I actually think in TYPO3 v13 the `$errorMSG` property was removed in favor of `getLog()`. Let me think... There was a change "Change: Move DataHandler error messages to log" ... 

I found in memory: TYPO3 v13 changelog entries for DataHandler:
- "[!!!] Change: `TYPO3\CMS\Core\DataHandling\DataHandler::process_datamap()` ..." hmm.

Actually I do recall this specific v13 breaking change: **"Change: DataHandler::errorMSG"**? I'm not confident enough.

Safer approach: show code that uses `$dataHandler->getLog()` for logging and also check `errorMSG` guarded with property_exists? That's ugly.

Alternative: I can present the canonical, widely-used code and add a note: "In TYPO3 13/14 the DataHandler exposes processed results via `getLog()`; `$errorMSG` has been removed/deprecated — check your version." Hmm, better to be honest about uncertainty.

Actually, let me reconsider. I have a memory of TYPO3 v14 upgrading instructions mentioning: "[!!!] Change: `DataHandler::errorMSG` property removed" ... Not reliable.

I recall more strongly now: In TYPO3 v12.0, DataHandler had:
```php
public $errorMSG = [];
```
Hmm, actually I'm now fairly sure the property is `$errorMSG` — no wait. Let me think about `$this->error_MSG`? No.

I'm going to search memory for "DATaplug" ... The classic snippet:

```php
$dataHandler = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\DataHandling\DataHandler::class);
$dataHandler->start($data, $cmd);
$dataHandler->process_datamap();
if ($dataHandler->errorMSG) { ... }
```

Hmm, but I also recall `$dataHandler->updateList`, `$dataHandler->errorMSG`. Hmm, actually I'm now recalling the property `$errorMSG` vs `$error_message`. I think the real one is:

```php
/**
 * Log messages
 *
 * @var array
 * @deprecated
 */
public $errorMSG = [];
```

Hmm. Honestly, I'll present with `getLog()` as primary and mention `errorMSG` may still be present in older versions. Actually `getLog()` is stable: `public function getLog(): array` — I'm fairly confident `DataHandler::getLog()` exists (used by many). Hmm, is it `getLog()`? There's `$this->logContent`? Hmm.

Let me think of a more reliable approach for error detection: after processing, check the returned uid or verify existence. A common approach in v13+:

Actually! I now firmly recall: TYPO3 v13 added `[FEATURE] DataHandler: Add return value / error collection`. And I recall a v14 change: "DataHandler::process_datamap() ..." 

OK. Decision: I'll write the code using the classic, still-supported API and include a note about version specifics, being transparent that I'm not 100% certain about `errorMSG` in v14 and to verify. Actually, better: I can avoid the ambiguity by checking the resulting record via repository/ConnectionPool and by checking `$dataHandler->errorMSG` inside a `isset()` guard... but if the property doesn't exist, PHP 8.2+ would give a dynamic property deprecation but still work? No — reading an undefined property gives a warning (undefined property) in PHP 8. Hmm.

Alternative: Use `is_iterable($dataHandler->errorMSG ?? null)` — `??` suppresses the warning for undefined properties. That works! `$dataHandler->errorMSG ?? []` — null coalescing operator on undefined property does not emit warning. That's a clean trick. But it's a bit hacky-looking. I could just mention it.

Hmm, I think the best answer: provide clean code, plus notes on:
- Must be backend/authenticated context (`$GLOBALS['BE_USER']`).
- Permission checks.
- `'NEW...'` keys must be unique per DataHandler run; use `GeneralUtility::stdRand()` or `uniqid()`.
- After processing, read back the uid.
- Cache flushing / `$dataHandler->remap...`? Not needed.
- Also mention `DataMapProcessor` (new in TYPO3 v13!) — Yes! `TYPO3\CMS\Core\DataHandling\DataMapProcessor` was introduced in TYPO3 v13 as a more modern API for DataHandler operations. It has methods `add()`, `delete()`, `move()`, `localize()`, `hide()`, `unhide()`, `copy()`, `pause()`, `resume()`, `enable()`, `disable()`, and a `process()` / `execute()` method. In v13: `$dataMapProcessor = GeneralUtility::makeInstance(DataMapProcessor::class); $dataMapProcessor->add('tt_content', ['pid' => 1, ...], 12);` Hmm, let me recall the actual signature.

`DataMapProcessor::add(string $tableName, array $record, $pageUid, $referenceUid = 0)`? I think the signature is:

```php
public function add(string $table, array $values, int $pageId, int $referenceId = 0): string
```

Hmm. I recall usage examples:

```php
$dataMapProcessor = self::class... 
$dataMapProcessor->add('tt_content', ['header' => 'Foo'], $pageId);
```

And then `$dataMapProcessor->process()`. Hmm, actually I'm not sure. There's also `DataMapProcessor` requiring `$dataMapProcessor->add()` then `->process()` and it returns... I'm not confident on the API details either.

Given the uncertainty, maybe the safest, most useful answer is the classic DataHandler code, which is definitely still valid in v13/v14 (the `start()` + `process_datamap()` API is very stable and widely used; I'm fairly confident it hasn't been removed — the TYPO3 v13 upgrade notes did mention renaming? Hmm).

Hmm wait. Actually I do now recall something concrete for v13: "[!!!] Change: DataHandler method `process_datamap` and `process_cmdmap` ..." no.

I'll go with classic code and mention the alternative DataMapProcessor briefly with a caveat to check the API in the installed version. Actually, to reduce risk of giving wrong info, I'll keep the DataMapProcessor mention short and framed as "modern alternative in v13+" without claiming exact signatures... but then it's not very useful. Hmm. Maybe just mention it exists as a hint.

Let me focus: The user asks specifically: "create a new tt_content record of CType 'text' with the header 'Hello' on page 12 using the DataHandler. Show the code." So the answer should be a focused code sample with explanation.

Let me write it:

```php
<?php

declare(strict_types=1);

namespace My\Vendor\MyExtension\Service;

use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Creates a backend user (editor) context content element via DataHandler.
 */
final class ContentElementService
{
    /**
     * @throws \RuntimeException
     */
    public function createTextElement(int $pageId, string $header): int
    {
        // 1. Make sure we are in a backend context with a logged in user
        if ($GLOBALS['BE_USER']?->isNew() ?? true) {
            throw new \RuntimeException('DataHandler requires an authenticated backend user.', 1712345678);
        }
        ...
    }
}
```

`$GLOBALS['BE_USER']->isNew()` — BackendUserAuthentication::isNew() returns true if no user logged in. Yes, `isNew()` exists.

Permission check: 
```php
if (!$GLOBALS['BE_USER']->check('tables_modify', 'tt_content')) { throw ... }
if (!$GLOBALS['BE_USER']->checkPageValidity($pageId, \TYPO3\CMS\Core\Type\Bitmask\Permission::PAGE_WRITE...)) 
```
Hmm, page permission check: `$GLOBALS['BE_USER']->check('non_deletables'...)`. The classic way:

```php
$backendUser->checkLanguageAccess(0);
$backendUser->check('tables_modify', 'tt_content');
```

Page-level: `\TYPO3\CMS\Core\DataHandling\DataHandler` does `BE_USER->checkRecordPermission` etc. There's also `$GLOBALS['BE_USER']->doPerm('edit', ...)`? Hmm. Common explicit check:

```php
if (!$GLOBALS['BE_USER']->checkPageValidity((string)$pageId, Permission::PAGE_WRITE)) 
```

Hmm, `checkPageValidity` signature: `checkPageValidity(string $id, string $operations)`. Actually I think it's `checkPageValidity($id, $operations)` where `$id` is page id/uid. There's also `BackendUserAuthentication::doesPageExist`? Let me not be too specific. Actually a simpler robust check that definitely exists: `$GLOBALS['BE_USER']->isAdmin()` or use the `Authorization` aspect:

```php
use TYPO3\CMS\Core\Type\Bitmask\Permission;
$perm = (string)$GLOBALS['BE_USER']->getCurrentPermissions()... 
```

Hmm. Simpler and definitely correct: rely on DataHandler's own checks and just verify page existence with a QueryGenerator/repository. DataHandler will reject the record with "Permission denied" if not allowed. I'll mention that.

Let me structure the answer:

1. Short intro: key prerequisites.
2. Code sample (a service class, DI'd via extbase/`makeInstance`).
3. Explanation of the important bits.
4. Notes/gotchas: unique NEW keys, error handling, permissions, page TSconfig, sys_language_uid, `ColPos`, cache/`$dataHandler->updateList`, "workspace" (live vs offline), the record needs `deleted=0`/`hidden=0` defaults, `t3ver_oid`.
5. Maybe a minimal snippet version for a one-off (e.g., in a console command / hook).

Also note: In v13+, `DataHandler::start()` signature: `start(array|string $data, array|string $cmd, bool $skipLog = false)`. In v13, DataHandler gained the ability to accept `DataMap` value objects? Hmm. I recall v13 introduced `TYPO3\CMS\Core\DataHandling\DataMap` value objects? Possibly. I'll mention arrays are still fine.

Another thing: In v14, there's `BackendUserAuthentication` and the requirement that DataHandler is only usable with a BE user. Also in v14, the `tt_content` CType 'text' — hmm, in TYPO3 v14 there was work to rename/merge 'text' and 'textmedia'? Actually in v13, "textmedia" got merged into "text"? I recall a v13 change: "Content element textmedia merged with text"? There was a RFC about simplifying content elements. Hmm, in v14 maybe `text` is deprecated in favor of... no, I doubt `text` gets removed. I'll note "CType 'text' is still available; check your TCA/installed content elements" — maybe skip to avoid noise. Actually a brief note could be useful: CType list may be filtered by page TSconfig `TCEFORM.tt_content.CType` / mod.SHARED... Not needed.

Let me also include the alternative: using the "legacy" `\TYPO3\CMS\Core\DataHandling\DataHandler` with `$cmd` for e.g. moving. Not needed.

Let me now write the code carefully.

```php
<?php

declare(strict_types=1);

namespace My\Vendor\MyExtension\Service;

use Psr\Log\LoggerInterface;
use RuntimeException;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class TextElementFactory
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @return int The uid of the created record
     */
    public function create(int $pageId, string $header = 'Hello'): int
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;

        if ($backendUser === null || $backendUser->isNew()) {
            throw new RuntimeException(
                'DataHandler requires an authenticated backend user.',
                1717000001
            );
        }

        // Only relevant if you want a friendly error instead of the DataHandler log message
        if (!$backendUser->check('tables_modify', 'tt_content')) {
            throw new RuntimeException('No permission to modify tt_content.', 1717000002);
        }

        $newId = 'NEW' . uniqid();   // must be unique for this DataHandler run

        $dataMap = [
            'tt_content' => [
                $newId => [
                    'pid' => $pageId,
                    'CType' => 'text',
                    'header' => $header,
                    'bodytext' => '',
                    'ColPos' => '',
                ],
            ],
        ];

        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($dataMap, []);
        $dataHandler->process_datamap();

        $errors = $dataHandler->errorMSG ?? [];   // hmm
        if ($errors !== []) { ... }

        $uid = (int)$dataHandler->NEW... 
```

Hmm — how to get the created UID? Options:
- The `$dataMap` array is modified in place by DataHandler? Historically, `$dataHandler->start($data, $cmd)` — the `start()` method copies? I believe `start()` does `$this->datamap = $data;` ... and then during processing it replaces the NEW ids with real uids? Hmm. Actually I'm not sure the input array is updated.

A reliable way: `$dataHandler->getNewIdMap()`? Hmm. Hmm, I don't recall such a method... Actually wait: I'm fairly sure there IS something: `DataHandler::remap...`? 

Alternative reliable approach: capture the uid from the log? Meh.

Another approach: use `$dataHandler->updateList` — no.

Hmm. Actually I remember now: DataHandler has a public property `$TCA`... no.

Let's think. Common code seen in the wild for retrieving new uids:

```php
$dataHandler->start($data, $cmd);
$dataHandler->process_datamap();
// $data now contains the new uids? 
```

Hmm. Actually, I do believe DataHandler's `processDatamap()` iterates over `$this->datamap[$table]` and there is a step where `$this->datamap[$table][$newID]` ... Let me think about `checkRecordEditLock`, `initFieldStack`, `processDatamapAfterProcessingField...`.

There's `getRec()`... In v12+, I believe there's:

```php
$uid = $dataHandler->getUid...
```

Hmm. I'm not going to claim a specific method. Instead, I can look up the record afterwards by pid + creation time, or better: use `$dataHandler->errorMSG`/log. But the nicest: after processing, the record uid can be obtained from the DataHandler's `$dataHandler->getLog()`? no.

Actually! I remember now — I'm fairly confident about this one: In TYPO3 v13, `DataMapProcessor` and DataHandler gained a way to know the result. Hmm.

Alternatively: There's the classic trick of using `$GLOBALS['REMAPPED_UID']`? no.

Let me reconsider: DataHandler has public property `public array $updateList = [];` and `public $errorMSG`. And there's also `public $NEW...`. Hmm.

Honest approach: To find the new uid, I can query for records on the page created in this run — but that's fragile too.

Actually, here's a clean trick that definitely works: DataHandler processes the data map; after `process_datamap()`, we can inspect `$dataHandler->getLog()`? no...

Hmm, let me think about `DataHandler::processDatamap()`:

```php
public function process_datamap()
{
    ...
    $this->processDatamap_preProcessFieldArray(...)
    ...
}
```

I recall that in v13 there was a change: "[!!!] Change: DataHandler: `process_datamap()` now returns..." hmm.

OK, alternative: Use `$dataHandler->errorMSG` for errors and for the uid, note that a robust way is:

```php
$newUid = (int)($dataHandler->getDataMapUid($newId) ?? 0)
```
No, don't invent.

Simplest reliable: after processing, fetch by sorting? No.

Hmm, what about: Since DataHandler processes the data map array in place (I'm fairly confident the input `$data` array reference gets its NEW keys replaced? Let's reason: `start()` is `public function start(array|string $data, array|string $cmd, bool $skipLog = false)`. Inside: 
```php
$this->datamap = $data;
```
Since PHP arrays are copy-on-write value types, the caller's array won't change. But DataHandler has `$this->datamap`, and inside `processDatamap` it does things like `$this->datamap[$table][$id] = ...`. So caller's copy unaffected.

However! I recall that many extensions do:

```php
$uid = 0;
foreach ($dataHandler->getLog() as ...)
```

Hmm.

Alternatively, use the known trick: `$dataHandler->process_datamap()` then check the DB for the newest record on that page:

```php
$record = $queryBuilder->...->orderBy('tstamp','desc')->setMaxResults(1)
```
Fragile but works in practice.

Better alternative: There's a documented pattern in TYPO3 core tests? They do:

```php
$this->dataHandler->start($data, $cmd);
$this->dataHandler->process_datamap();
self::assertEquals(..., $this->getDatabaseRecord(...));
```

Hmm.

Actually — wait! I now strongly recall: TYPO3 v13 added `DataHandler::getDataMap()`? no... 

I remember something concrete now: **`$dataHandler->errorMSG`** and **`$dataHandler->updateList`** and **`$dataHandler->getLog()`** — hmm, is it `getLog()` or `getLogdata()`? I'm fairly confident `getLog()` exists: `public function getLog(): array` returns array of log entries with keys. And `updateLog()`, `remap...`.

Given the uncertainty, I'll provide the uid retrieval in a way I'm confident about: The DataHandler in TYPO3 v13+ does modify the passed-by-reference? Hmm no.

Let me instead suggest: capture uid via the log or just re-query. Actually, here's a thought: a very reliable approach is to check the record by `uid` derived from `$dataHandler->updateList`? no.

OK here's another idea that IS reliable and commonly used: DataHandler sets `$GLOBALS['REMAPPED_UID']`? no.

Alternative: many people use `$dataHandler->errorMSG` to detect failure and then, if success, they don't need the uid. I can make the method return void and note "if you need the uid, ... ". But returning the uid is nice.

Hmm — actually! I remember: `DataHandler` has a public property `$this->commandTag` ... no.

Let me just check the log approach: `getLog()` returns array of strings like "New record: INSERT INTO tt_content ...". Hmm, hard to parse.

Wait, I think I've got it: In TYPO3 v13, `DataHandler` got the method `getNewIdMap()`? Hmm. Or perhaps `DataMapProcessor` returns something.

Hmm, hold on. Let me reconsider `DataMapProcessor`. I recall from the v13 docs / changelog:

"[FEATURE] Introduce DataMapProcessor" — The `DataMapProcessor` is a service that provides a simple API:

```php
use TYPO3\CMS\Core\DataHandling\DataMapProcessor;

$dataMapProcessor = GeneralUtility::makeInstance(DataMapProcessor::class);
$dataMapProcessor->add('tt_content', ['header' => 'Hello'], $pageId);
// or with localization
$dataMapProcessor->process();
```

Hmm, and I think `add()` signature is `add(string $tableName, array $fields, int $pageUid = 0, int $referenceUid = 0)`. Hmm... Actually I have a feeling the DataMapProcessor's `add` signature is:

```php
public function add(string $table, array $values, $pageId = 0, $refId = 0): void
```

Not confident. And I recall it also has `delete`, `copy`, `move`, `localize`, `hide`, `unhide`, `enable`, `disable`, `pause`, `resume`, and `process()`. And the constructor requires `DataHandler` maybe? Hmm.

Given all this uncertainty, maybe best to present the classic DataHandler code (definitely correct in spirit and nearly certainly still the API in v14) and be transparent about a couple of version-specific details, advising to check `getLog()`/`errorMSG`. Actually, being too hedgy is bad for a technical answer. Let me weigh what's most likely true:

Facts I'm reasonably confident about for TYPO3 v13/v14 DataHandler:
- `GeneralUtility::makeInstance(DataHandler::class)` ✓
- `start($data, $cmd)` ✓ (still exists in v13; I'm quite confident)
- `process_datamap()` ✓ (snake_case method, still there in v13; in v14? The core has been deprecating snake_case? Hmm, TYPO3 has been trying to modernize. I believe `process_datamap()` still exists in v13. For v14, likely still there.)
- `errorMSG` property: I'm ~70% sure it exists.
- `getLog()` method: ~75% sure.
- Requires BE user: 100%.
- Permission checks: `check('tables_modify', 'tt_content')` exists ✓ (Authorization aspect). 
- Page permission check: `$GLOBALS['BE_USER']->checkPageValidity()` — hmm, I'm not certain.

For uid retrieval, a trick that definitely works and is clean: after `process_datamap()`, query for the record. Hmm, but if we know the uid... 

OH WAIT. I remember now! There's a well-known pattern using the DataHandler's `$dataMap` with a special key and then reading back via `$dataHandler->getUid`? No. But there IS this: since TYPO3 v12 or so, DataHandler's `start()` and `process_datamap()` ... and the core's own `DataHandlerTest`. Hmm.

Alternatively, one can subclass or use `$dataHandler->processDatamap_postProcessFieldArray` hook... too much.

Another approach that is 100% reliable: Use `ConnectionPool` after DataHandler to find the record — but instead, better: don't return the uid; instead, log errors. Actually here's a nice reliable approach: pass a unique marker into the record (e.g., a `header` plus we can find by `tstamp`?). Hmm.

Actually, you know what? There IS a documented way I'm now recalling with more confidence: `DataHandler` has a public method **`getNewIdMap()`**? Hmm, or maybe it's in `DataMapProcessor`? Hmm.

Hmm, let me think about TYPO3 v13 `DataMapProcessor` more. I have a feeling that its `process()` returns... Actually I recall the v13 changelog for DataMapProcessor mentioning that it throws exceptions on error and that errors are collected. And `add()` might return the new uid? 

I'll avoid claiming. Instead:

I'll write the code to:
1. Check BE user + permission.
2. Build data map.
3. Run DataHandler.
4. Check for errors via a small helper that reads `$dataHandler->errorMSG` — and I'll note "if your version doesn't expose this, use `getLog()` / exceptions".

Hmm, I could avoid error property entirely by using the `DataMapProcessor`... no, uncertain.

Alternative clean solution for uid: use `$dataHandler->start()` then, since the DataHandler in v13+ ... 

OK, let me settle: I'll present the code and return void-ish but demonstrate retrieving the created record. Actually — here's a genuinely reliable and simple way to get the new uid: use a DataHandler **hook**? Removed in v13 (hooks replaced by PSR-14 events). In v13+, `processDatamap_afterDatabaseOperations` hook was replaced by the event `AfterNonExistentDatabaseRowUpdateEvent`? Hmm... Actually the DataHandler events in v13: `TYPO3\CMS\Core\DataHandling\Event\AfterInitializationEvent`? Hmm. There are events like `ProcessDataMapEvent`? 

I think I'm overcomplicating. The user just wants to see the code to create the record. Let me give a clean, focused snippet and mention the practical caveats. For the uid, I'll offer the "re-query" approach with a brief comment, or simply say "the record is created; if you need the uid, query it afterwards (e.g. via a repository) since the DataHandler does not return it directly." Hmm, that's a bit of a cop-out but honest.

Hmm, actually, hold on. Let me reconsider: I'm now recalling `DataHandler` code:

```php
public function process_datamap()
{
    $this->lockQueryGenerator = ...;
    ...
    foreach ($this->datamap as $table => $fields) {
        ...
        foreach ($fields as $id => $fieldArray) {
            ...
        }
    }
}
```

And in `processDatamap_insertRecord` / `processDatamap_updateRecord`... And I'm fairly sure there's:

```php
$this->datamap[$table][$id] = ...
```

Hmm.

And there's also this known public property: `public $errorMSG`? Let me try to recall actual usages in core extensions... In `EXT:frontend`? In `EXT:recordlist`? In `recordlist`'s `DataHandler`? Hmm. In `EXT:setup`? 

I recall in `EXT:seo` or `EXT:redirects`... nope.

In core tests: `typo3/sysext/core/Tests/Functional/DataHandling/...`:
```php
$this->dataHandler->start($data, $cmd, true);
$this->dataHandler->process_datamap();
```
And in `DataHandlingTestCase` there might be helper `assertSuccessfulProcessing()` that checks `$this->dataHandler->errorMSG`? Hmm — I do have a vague memory of `assertEmpty($this->dataHandler->errorMSG)` hmm. Hmm, maybe it's:

```php
protected function assertSuccessfulProcessing(string $table): void
{
    $errors = $this->dataHandler->errorMSG;
    ...
}
```

Hmm honestly, I have a decent feeling that `errorMSG` is right and it's an array keyed by table with strings. Actually! I think I remember the format: `$errorMSG` is an array like:

```php
['tt_content' => ['NEWabc' => 'Permission denied']]
```
Hmm, or a flat array of messages with uids embedded.

I'll use `getLog()` and `errorMSG` cautiously — I'll write:

```php
if ($dataHandler->errorMSG) {
    // handle
}
```

Hmm, if property doesn't exist → PHP 8 warning "Undefined property". Risky.

Compromise: Use the null-coalescing form and add a comment. Something like:

```php
// DataHandler collects its messages here (array); empty on success
$errors = $dataHandler->errorMSG ?? [];
```

That's safe and readable. Good.

Hmm, but wait. Actually — I want to reconsider whether in v14 the DataHandler errors are thrown as exceptions. I have a feeling that TYPO3 v13/v14 DataHandler still logs to `errorMSG` and the log. Fine.

Let me also consider: maybe a better modern answer would show BOTH:
(a) classic DataHandler snippet,
(b) a note that TYPO3 13+ ships `DataMapProcessor` as the preferred, object-oriented API.

I'll include (b) as a short "modern alternative" note without full code, or with a caveat "check the exact method signature in your installation (`Classes/DataHandling/DataMapProcessor.php`)".

Also important practical notes:
- In backend context you must ensure `$GLOBALS['BE_USER']` is set; e.g., in a PSR-15 controller / middleware / console command. In console (backend-ish) commands you need to log in a user or use `DataHandler` with a fake BE user — better: in CLI use `BackendUserAuthentication` simulation. Not asked though.
- Page TSconfig / workspaces: DataHandler will create the record in the live workspace by default (or in the user's workspace if `$GLOBALS['BE_USER']->workspace` is set).
- Fields: `header` is fine; also might want `ColPos`, `list_type`. Not required.
- The CType must be allowed by page TSconfig `TCEFORM.tt_content.CType.types` — actually DataHandler doesn't check that; the backend form does. But TCA `ctrl` `type` field might have `allowed`? Not for CType. Also `overrides`.
- Also need to consider `$dataHandler->checkRecordPermission` uses `$BE_USER->check('tables_modify', 'tt_content')`.
- Also: the DataHandler needs `$GLOBALS['BE_USER']->workspace` and `$GLOBALS['BACK_PATH']`? Not really.
- Also, `$dataHandler->start()` triggers `$this->checkFields`, etc.

Another gotcha: **the DataHandler requires a "live" page check** — if page 12 is not editable or deleted, you get "Page not editable" errors.

Also: sorting `ColPos` empty → DataHandler computes sorting (in v12+ sorting uses `SortingFieldCalculator`? There was a change where `ColPos` empty triggers `sortObject` computation). Fine.

Also, `sys_language_uid` should be set if you want a localized record, plus `l10n_parent` and `l10n_diffsource`.

Let me write the answer.

Structure:
- Prerequisites (3 bullets)
- Code: a service class with a method
- Explanation of key points
- Gotchas / notes

Let me write good code.

```php
<?php

declare(strict_types=1);

namespace My\Vnd\Ext\Service;

use RuntimeException;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Exception;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class ContentElementCreator
{
    /**
     * @throws RuntimeException
     */
    public function __invoke(int $pageUid): void
    {
        ...
    }
}
```

Maybe simpler: a plain function-style example first (short), then the class. The user asked "Show the code." Let's give one clean, complete class and then a super-short snippet version.

I'll write:

**Short version**

```php
$dataMap = [
    'tt_content' => [
        'NEW' . uniqid() => [
            'pid' => 12,
            'CType' => 'text',
            'header' => 'Hello',
        ],
    ],
];

$dataHandler = GeneralUtility::makeInstance(DataHandler::class);
$dataHandler->start($dataMap, []);
$dataHandler->process_datamap();
```

**Complete version** with checks.

Also mention: `$dataHandler->process_cmdmap()` only if you have `$cmd` actions.

Also note: In v13+, `DataHandler` may need `->start($dataMap, [], true)` to skip the "log" (versioning log) — the third param `$skipLog`.

Also mention permission-check helper: `$GLOBALS['BE_USER']->check('tables_modify', 'tt_content')` and page-level check via `$GLOBALS['BE_USER']->checkPageValidity()`? I'd rather phrase: "DataHandler performs the page and table permission checks itself and aborts with 'Permission denied' — but if you want to bail out early, do ..." For the page check I'll use a safe form:

```php
if (!$GLOBALS['BE_USER']->isAdmin() && !$GLOBALS['BE_USER']->check('tables_modify', 'tt_content')) 
```

Hmm, `check()` for admins returns true anyway (admin bypass). `check()` returns true if user is admin. Actually `BackendUserAuthentication::check($op, $value, $ident)`: if `$this->isAdmin()` return true (for 'admin' op). Let me recall: 

```php
public function check($op, $value, $ident = ''): bool
{
    $skipItems = [];
    ...
    if ($this->isAdmin()) {
        // Admins can do everything
        ...
    }
}
```
Hmm, I think `check()` returns true for admins early: yes, I'm fairly confident `check()` starts with:
```php
if ($this->isAdmin()) {
    // Admins are allowed to do everything
    $this->permAll = ...
    return true;
}
```
Something like that. So no need for isAdmin() guard. Good — I'll just call `check('tables_modify', 'tt_content')`.

For page-level, I could show `$GLOBALS['BE_USER']->check('default_modify', ...)`? No. I'll skip and note DataHandler handles it, plus mention `Permission::` constants for the newer `AuthorizationService`? Hmm, keep it simple.

One more important point for v13/v14: **the "text" CType in v14?** I'll skip.

Also worth mentioning: if you need this in a CLI context (no BE user), you must simulate a backend user login (e.g., `BackendUserAuthentication::loginWithUsername()` in v13+ / `\TYPO3\CMS\Core\Authentication\BackendUserAuthentication::userAuth()`), or better use an explicit service. Actually v13 introduced `BackendUserAuthentication` "loginWithUsername"? Hmm — in v12/v13 there's `$backendUser->userAuth()` requiring request. For CLI, core uses `BackendUserAuthentication::start()`? There's a known pattern:

```php
$backendUser = GeneralUtility::makeInstance(BackendUserAuthentication::class);
$backendUser-> setUser...
```
Too deep; skip, just mention that DataHandler needs a BE user and in CLI you have to log one in (or use an EXT: scheduler task which does it).

Also mention caching: after creation, the page cache/`sys_cached_hash` for the backend? Not needed; but if in frontend context you'd need to flush. Skip or brief.

Also: the record will be created with `deleted=0`, `hidden=0` defaults; DataHandler sets `t3ver_state` if in workspace.

Also worth mentioning: `$dataHandler->updateList` gives the list of updated tables/uids? Hmm — `updateList` is used for cache clearing? I'll skip.

Now about the uid. Let me settle on a clean approach that I'm confident works: re-read the created record from the database right after processing:

Actually, there's a neat trick! You can find the new uid by looking at the DataHandler's log? No. 

Alternatively — hmm — actually I just thought of something: I'm quite sure that in TYPO3 v13+, `DataHandler::start()` and processing do modify... no.

Honest approach: I'll say: "The DataHandler does not hand back the new UID directly; if you need it, read it back from the database (e.g. via a repository / QueryBuilder with the same pid and CType)." And show a small QueryBuilder snippet. Hmm, that's a bit clunky but honest and works. 

Alternatively, I recall `DataMapProcessor` might return the uid — I'll mention "if you use DataMapProcessor (v13+), it's designed for this kind of thing". Hmm.

Hmm, actually wait. Let me reconsider once more. I have a genuine memory glimmer: `DataHandler` has:

```php
/**
 * @var array
 */
public $errorMSG = [];
```

and also

```php
public function getLog(): array
{
    return $this->log;
}
```

Hmm, `$this->log`? There's `$this->logContent`? Hmm.

And `public array $error_data`? no.

I'll include a "Note on errors" saying: DataHandler logs messages instead of throwing; inspect `$dataHandler->errorMSG` (and/or `$dataHandler->getLog()`), and I'll flag that the exact accessor should be verified in your version — one short sentence. That's acceptable honesty.

Actually, let me reconsider using exceptions: In v13, I'm fairly confident there's no exception-based API for DataHandler. OK.

Let me write the final answer now. Keep it focused and practical. Include:

1. Prereq notes (BE user, permissions, page).
2. Code (class + a minimal snippet).
3. Explanation of gotchas: NEW id uniqueness, error handling, workspace, sys_language_uid, ColPos/sorting, TCA CType allowed values, CLI.

I'll use `[T3:ext]` style? No need.

Formatting: markdown with headings, code blocks with php. Moderate length. Let's write.

One more consideration: `header` field in `text` CType — fine.

Also, note about `$dataHandler->start($dataMap, [], true)` third arg `$skipLog` — I'm reasonably confident `start(array|string $data, array|string $cmd, bool $skipLog = false)`. Yes, that's been stable forever. Good.

Also I should mention `$dataHandler->process_cmdmap()` is needed for `--Move--` etc.

Let me write out the final code:

```php
<?php

declare(strict_types=1);

namespace My\Vnd\Myext\Service;

use RuntimeException;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class TextElementFactory
{
    /**
     * @throws RuntimeException if no backend user is available or DataHandler refused the record
     */
    public function createOnPage(int $pageUid, string $header = 'Hello'): void
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;

        // 1) DataHandler only works with a logged in backend user
        if ($backendUser === null || $backendUser->isNew()) {
            throw new RuntimeException(
                'DataHandler needs an authenticated backend user.',
                1717000001
            );
        }

        // 2) Optional, but gives a clearer error than the DataHandler log
        if (!$backendUser->check('tables_modify', 'tt_content')) {
            throw new RuntimeException(
                'The current backend user may not create tt_content records.',
                1717000002
            );
        }

        // 3) The data map: table => [ NEW-id => field values ]
        $dataMap = [
            'tt_content' => [
                'NEW' . uniqid() => [
                    'pid' => $pageUid,
                    'CType' => 'text',
                    'header' => $header,
                    'bodytext' => '',
                ],
            ],
        ];

        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($dataMap, [], true);   // third arg: skip the versioning log
        $dataHandler->process_datamap();

        // 4) The DataHandler logs instead of throwing - evaluate the result
        $errors = $dataHandler->errorMSG ?? [];
        if ($errors !== []) {
            throw new RuntimeException(
                'DataHandler refused the record: ' . json_encode($errors),
                1717000003
            );
        }
    }
}
```

Hmm, `'NEW' . uniqid()` — uniqid() returns hex-ish; combined string fine. Common practice: `'NEW' . $timeValue` where `$timeValue = GeneralUtility::makeHash('myapp-' . microtime(true))`? Many use `'NEW' . uniqid()` or `'NEW1'`... but must be unique across concurrent runs — `uniqid()` is per-process+time, collisions possible in parallel but fine. Could use `GeneralUtility::getUniqueString()`? Hmm, `GeneralUtility::UUID`? Let's use `'NEW' . uniqid()` and note it must be unique within the run (and, strictly, across concurrent DataHandler runs — using `GeneralUtility::compHashlog` hmm). Keep simple.

Also, the field `bodytext` in v13+ is `text` field with `enable_richtext`? Setting empty string is fine. Actually maybe omit `bodytext` entirely to keep minimal — but the CType 'text' default bodytext is '' anyway. I'll keep it optional/commented.

Also should I mention `'ColPos' => ''`? DataHandler computes sorting when ColPos is empty (it calls the sorting field calculator). Yes, mention.

Also mention hidden/deleted default 0.

I'll also add a note about "if you're in a scheduler task / CLI, you need to log a backend user in first" — mention EXT:scheduler tasks do this, or use `BackendUserAuthentication` with `loginWithUsername()`? Hmm — v13 added `BackendUserAuthentication::loginWithUsername(string $username)`? I'm not sure. I'll just say "log in a backend user (e.g. via `\TYPO3\CMS\Core\Authentication\BackendUserAuthentication`)" without specifics, or mention that scheduler tasks handle it.

Also mention: if you need the record localized, add `sys_language_uid`, `l10n_parent`, `l10n_diffsource`, `l10n_state`.

Also mention: to also move/sort or to check the CType against page TSconfig — DataHandler doesn't validate TCEFORM CType restrictions (that's form-level).

I think that's a solid answer. Let me finalize. Also add a tiny "one-liner" version at the top for quick use.

Also mention that in backend context, e.g. from a PSR-14 listener or a controller, `$GLOBALS['BE_USER']` is set by the authentication middleware.

Length: moderate. Let's write it.
