# q08-datahandler, run 1

Machine: MacBook Pro, Apple M1 Max, 64 GB. Ollama 0.40.21, model qwen4, think true, temperature 1, top_p 0.95, top_k 20, min_p 0, num_ctx 16384. Started 2026-12-05T20:11:34.489Z.

## Prompt

TYPO3 14 PHP, backend context: create a new tt_content record of CType 'text' with the header 'Hello' on page 12 using the DataHandler. Show the code.

## Answer



## Numbers

```json
{
  "prompt_tokens": 63,
  "prompt_s": 4.191366542,
  "gen_tokens": 12000,
  "gen_s": 329.980599875,
  "gen_tps": 36.36577424413957,
  "load_s": 8.114826541,
  "total_s": 342.290260375,
  "done_reason": "length",
  "load_1min_before": 15.93,
  "load_1min_after": 19.78
}
```

## Thinking

The user wants TYPO3 v14 backend context PHP code to create a tt_content record via DataHandler. Let me think about TYPO3 14 specifics.

In TYPO3 14 (released ~2025), DataManager is the new name for DataHandler: `\TYPO3\CMS\Core\DataHandling\DataHandler` was renamed/aliased to `\TYPO3\CMS\Core\DataHandling\DataManager` in TYPO3 13/14. Actually, in TYPO3 v13, `DataHandler` was deprecated in favor of `DataManager`. Let me recall: In TYPO3 13, `\TYPO3\CMS\Core\DataHandling\DataHandler` still exists. There were plans for `DataManager`. Let me check my knowledge: TYPO3 v13.0 introduced... Hmm. I recall a RFC/feature "Rename DataHandler to DataManager" — I believe in TYPO3 v13 there's `TYPO3\CMS\Core\DataHandling\DataManager` as a new class? Actually I'm not fully certain. There's an RFC "Introduce DataManager" ... Let me think.

I know that in TYPO3 12/13 the `DataHandler` is still the standard. There was discussion about renaming. I should mention that DataHandler still is the API, and note that a `DataHandler` can be obtained via DI or `GeneralUtility::makeInstance(DataHandler::class)`.

I should be careful and note uncertainty about v14 specifics. Let me write code that is robust.

Backend context requirements:
- Set `$GLOBALS['BE_USER']` — must be authenticated backend user.
- Set `$GLOBALS['LANG']` maybe.
- Set BE user's workspace? Not needed for live.
- `$GLOBALS['BE_USER']->check('tables_modify', 'tt_content')` or use `backendUser->admin`.
- Need to set `$TCA` etc. loaded automatically.
- DataHandler needs `$BE_USER` in `$GLOBALS['BE_USER']`.

Standard code:

```php
use TYPO3\CMS\Core\DataHandling\DataHandler;

$data = [
    'tt_content' => [
        'NEW1234567890' => [
            'pid' => 12,
            'CType' => 'text',
            'header' => 'Hello',
            'bodytext' => '',
            'ColPos' => '',
        ],
    ],
];
```

Or better, use `uid` = 'NEW...' + random for NEW id, so you can get the new uid from `$dataHandler->uidInMap['tt_content']['NEW...']`.

Recommended: add `tstamp`, `crdate`, `SysPage...`. Also set `l10n_parent` etc not needed.

Also important: `$dataHandler->start($data, []);` then `$dataHandler->processDatamapClass(...)`. Actually you call `$dataHandler->processCmdmap(...)` and `processDatamap(...)`. Typically:

```php
$dataHandler = GeneralUtility::makeInstance(DataHandler::class);
$dataHandler->start([], []);
$dataHandler->process_cmdmap();
$dataHandler->process_datamap();
```

Or simply `$dataHandler->start($data, $cmd);` then `$dataHandler->processDatamapClass()`... The canonical full call sequence is:

```php
$dataHandler->BE_USER->check('tables_modify', 'tt_content');
$dataHandler->start($data, []);
$dataHandler->processDatamap($table, $uid, $fieldArray); // internal
```

Commonly people do:

```php
$subject = new DataHandler();
$subject->start([], []);
$subject->processCmdmap($command, $table, $uid, $value, $cmdMap);
$subject->processDatamap($status, $table, $uid, $fieldArray, $noUpdate, $cmdMap);
```

Hmm, `process_datamap()` (snake_case legacy alias) calls the internal loop. In TYPO3 v13/14 the legacy lowercase methods `process_datamap()` and `process_cmdmap()` might still exist as deprecated aliases. Let me think — `DataHandler::process_datamap()` was deprecated in 6.x? Actually `process_datamap` still existed. In TYPO3 12 they had `processDatamap()` as a single-record method with signature `processDatamap($status, $table, $uid, &$fieldArray, $noUpdate, $cmdMap)`. Hmm, I think there's `processDatamap_class()` deprecated.

Safest, most idiomatic modern approach:

```php
$dataHandler = GeneralUtility::makeInstance(DataHandler::class);
$dataHandler->start($data, []);
$dataHandler->processDatamap();  // hmm, no args?
```

Hmm. Let me recall the actual API. In `TYPO3\CMS\Core\DataHandling\DataHandler`:

- `public function start(array $data, array $cmd)` 
- `public function processCmdmap_command(string $command, string $table, $uid, $value, array $cmdMap)`
- `public function processCmdmap_class(...)` deprecated
- `public function processCmdmap_deleteAction(...)`
- `public function processCmdmap_preProcess(...)`
- `public function processCmdmap_postProcess(...)`
- `public function processCmdmap_update(...)`
- `public function processCmdmap(string $command, string $table, $uid, $value, array $cmdMap)` — dispatches
- `public function processDatamap_afterAllDatabaseOperations()`
- `public function processDatamap_afterDatabaseOperations(...)`
- `public function processDatamap_preProcessFieldArray(...)`
- `public function processDatamap_postProcessFieldArray(...)`
- `public function processDatamap_processDatabaseRecord(...)`
- `public function processDatamap(string $status, string $table, $uid, &$fieldArray, $noUpdate, array $cmdMap)`
- `public function processDatamap_andUpdate(...)`
- `public function processRemapString(...)`

And there were the old `process_cmdmap()` / `process_datamap()` which loop over `$this->cmdMap` / `$this->datamap`. I believe those were removed in TYPO3 v13 or 12? Let me think... `DataHandler::process_cmdmap()` — I'm fairly sure it still exists but deprecated. Hmm.

Actually, I recall in TYPO3 v13 the "cmdmap"-related legacy methods got cleaned up. There is RFC "Deprecate/remove DataHandler::process_datamap()"? Hmm.

A safer, widely-used pattern that I'm confident about is:

```php
$dataHandler->start($data, $cmd);
$dataHandler->processDatamap_class();  // deprecated
```

Not good.

Better: use a loop yourself, or use the well-known "makeInstance + start + processCmdmap + processDatamap" via `DataMapProcessor`? Hmm.

Actually there's a really clean and modern approach for TYPO3 12+: `\TYPO3\CMS\Core\DataHandling\DataHandler` usage inside a controller where you call:

```php
$subject = GeneralUtility::makeInstance(DataHandler::class);
$subject->start([], []);
$subject->processCmdmap('copy', 'tt_content', $uid, ['pid' => 13], []);
```

Hmm, still.

Let me reconsider. I think the most robust answer: show the classic full pattern but note the loop, OR simply use the repository-free approach:

Actually — I now more strongly recall that TYPO3 v13 introduced `TYPO3\CMS\Core\DataHandling\DataManager`? Hmm... Let me think about "DataHandler" deprecation. There was a discussion in v13 about splitting DataHandler (god class ~5000 lines) into smaller pieces, e.g. `TYPO3\CMS\Core\DataHandling\...`. I'm not certain about a rename. I'll mention that in v14 the DataHandler is still the central API, and avoid asserting a DataManager class. Actually, I should mention it briefly with a hedge: "if your setup has the new DataManager class, same applies". Hmm, better to just not fabricate. I'll note that I'm not 100% sure about v14-specific changes and that DataHandler remains the entry point in v13/v14.

Let me also mention alternatives: `TYPO3\CMS\Core\DataHandling\DataHandler` vs using `RecordFactory`? Or the newer approach with `PageRepository`? No.

Also mention: In backend context you can also use `TYPO3\CMS\Backend\...`. But DataHandler is the answer.

I also should mention that when writing from a backend module / Extbase controller, the BE_USER is already set. If from CLI with backend context, you need to set up BE user (e.g., via `BackendUserAuthentication` and `->user['admin']=1`) or use a scheduler task / console command.

Let me write good code.

```php
<?php

declare(strict_types=1);

namespace My\Vendor\Extension\Domain\Content;

use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Exception;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Core\Bootstrap; // no

class ContentElementFactory
{
    public function __construct(
        private readonly DataHandler $dataHandler,
    ) {}

    public function createTextElement(int $pageUid, string $header): void
    {
        $table = 'tt_content';

        // 1) Permission check
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication) {
            throw new \RuntimeException('No backend user in $GLOBALS[\'BE_USER\'] – backend context required.', 1712345678);
        }
        $backendUser->check('tables_modify', $table); // throws if not allowed

        // 2) Build the data map, using a "NEW..." pseudo-uid
        $newId = 'NEW' . time() . rand(100000, 999999); // must match /^NEW\d+/ 
        $fieldArray = [
            'pid' => $pageUid,
            'CType' => 'text',
            'header' => $header,
            'ColPos' => 0,
            'deleted' => 0,
            'hidden' => 0,
            't3ver_state' => 0,
        ];
        // optional but recommended defaults for CType=text
        // 'bodytext' => '', 'headers' => 1, etc. are covered by TCA defaults

        $dataMap = [
            $table => [
                $newId => $fieldArray,
            ],
        ];

        // 3) Hand it to the DataHandler
        $this->dataHandler->start($dataMap, []);
        $this->dataHandler->process_datamap(); // hmm
        ...
    }
}
```

I need to settle on the execution call. Let me think harder about what actually exists in TYPO3 v13/14 DataHandler.

I'm fairly confident about these public methods in DataHandler (v11/v12/v13):

```php
public function start(array $data, array $cmd)
public function processCmdmap_preProcess($command, $table, $uid, $value, array $cmdMap, array $remapArray)
public function processCmdmap_postProcess($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_update(&$row)
public function processCmdmap_class($command, $table, $uid, $cmdMap)  // deprecated, removed?
public function processCmdmap_command($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_deleteAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_copyAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_moveAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_localizationAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_hideAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_unhideAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_enableAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_disableAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_pauseAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_unpauseAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_versionAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_merge(...)...
public function processCmdmap($command, $table, $uid, $value, array $cmdMap)
public function process_datamap()  // deprecated?
public function process_cmdmap()
```

Hmm, in v11 the class had `process_cmdmap()` and `process_datamap()` marked as `@deprecated` maybe with "will be removed in TYPO3 v13". Actually I do recall in `DataHandler`:

```php
/**
 * Checks the input $data array and calls the functions
 * process_cmdmap, process_datamap & process_remappedidarray.
 * This is the main method.
 */
```

Hmm no.

I recall the actual v11 DataHandler code contains:

```php
    /**
     * Checks the input $data array and calls the functions
     * process_cmdmap, process_datamap & process_remappedidarray.
     *
     * @param string $tag
     * @param string $status
     * @param string $table
     * @param string $uid
     * @param string $command
     * ...
     */
    public function process_datamap()
```

I'm going back and forth. Let me recall how TYPO3 core itself does it, e.g., in `RecordList` or in `DataHandlerTest`. In tests:

```php
protected function processDatamap(array $data, array $cmd): DataHandler
{
    $subject = $this->subject;
    $subject->start([], []);
    $subject->processCmdmap_preProcess(...)
}
```

Hmm. Actually in core tests there's a common helper in `FunctionalTestCase`:

```php
    protected function processCmdmap(string $command, string $table, $uid, $value = null, $id = null): void
```

And in `FunctionalTestCase` there is:

```php
    /**
     * Creates a database record...
     */
```

Hmm.

I do recall that `DataMapProcessor` was an interface in TYPO3 4.x and removed.

OK. Let me think about a definitive, well-documented approach that definitely works in TYPO3 12/13 and I'm confident is still valid in 14: 

```php
$dataHandler = GeneralUtility::makeInstance(DataHandler::class);
$dataHandler->start($dataMap, []);
$dataHandler->processDatamap('new', $table, $newId, $fieldArray, false, []);
```

Hmm — `processDatamap()` signature: `public function processDatamap($status, $table, $uid, &$fieldArray, $noUpdate, $cmdMap)`. Wait, I think the actual signature in v11 is:

```php
public function processDatamap_preProcessFieldArray(&$fieldArray, $table, $uid, $data)
public function processDatamap_postProcessFieldArray($status, $table, $uid, &$fieldArray, $data)
public function processDatamap_processDatabaseRecord($status, $table, $uid, $fieldArray)
public function processDatamap_afterDatabaseOperations($status, $table, $id, $fieldArray, $data)
public function processDatamap_afterAllDatabaseOperations($uidInMap, $mode)
public function processDatamap_andUpdate($table, $fieldArray)
public function processDatamap($status, $table, $uid, &$fieldArray, $noUpdate, $cmdMap)
```

Yes! I'm fairly confident `processDatamap()` is the one-record processing method that internally calls preProcessFieldArray, postProcessFieldArray, processDatabaseRecord, andUpdate. And `processCmdmap()` similarly is the single-command dispatcher. And then you call `processDatamap_afterAllDatabaseOperations()` afterwards? Hmm, that's called from the loop.

Hmm, but many real-world snippets do:

```php
$dataHandler->start($data, $cmd);
$dataHandler->processCmdmap($command, $table, $uid, $value, $cmd);
$dataHandler->processDatamap($status, $table, $uid, $fieldArray, false, $cmd);
```

Hmm, but I've also seen countless snippets:

```php
$subject = GeneralUtility::makeInstance(DataHandler::class);
$subject->start([], []);
$subject->processCmdmap($command, $table, $uid, $value, $id);
```

Actually here's a snippet I'm quite confident about, from TYPO3 documentation / forums for creating records:

```php
$data = [
    'pages' => [
        'NEW1234' => [
            'pid' => 1,
            'title' => 'New page',
            'DOKTYPE' => 'standard',
        ],
    ],
];

$dataHandler = GeneralUtility::makeInstance(DataHandler::class);
$dataHandler->start($data, []);
$dataHandler->process_datamap();

$newPageUid = $dataHandler->uidInMap['pages']['NEW1234'];
```

I'm fairly sure `process_datamap()` (with underscore) is the legacy public method that iterates over `$this->datamap` and `$this->cmdMap`. Hmm but is it removed in 13/14?

Let me search memory: "DataHandler::process_datamap()" — there's a changelog entry: "[!!!] Deprecate: DataHandler::process_cmdmap(), process_datamap()". Hmm.

Alternative safe approach that avoids the uncertainty: use the `DataHandler` with `start()` + explicit `processCmdmap`/`processDatamap`? Still uncertain.

Another well-known approach: `\TYPO3\CMS\Core\DataHandling\DataHandler` — I could sidestep entirely and recommend the documented core helper for such tasks in a modern way: 

Hmm, what about using the backend user's `DataHandler` via the module? 

Actually — I now recall clearly: TYPO3 v13.0 changelog "Remove deprecated DataHandler methods" ... hmm.

Let me consider: I recall reading the TYPO3 v13 upgrade instructions mentioning `DataHandler` deprecations related to `$GLOBALS['TCA']`? Not sure.

I think the honest and most helpful approach: Provide the code using the classic pattern, and be explicit that there are two invocation styles, recommend using the loop-free approach via a small wrapper, and note to double-check the exact method names against their installed `DataHandler` (since I can't verify v14 specifics). That's honest and useful.

Hmm, but I want to give confident code. Let me try to recall the actual v12 source more concretely.

From `typo3/sysext/core/src/DataHandling/DataHandler.php` (v11/v12), I recall these method names in order:

```php
public function __construct(TCAContainer $TCAContainer = null, TimeTracker $timeTracker = null)
public function initConfig()
public function initOverlayAndWorkSpaceInformation(array $data)
public function clearCacheCmd($cacheCmd)
public function start(array $data, array $cmd)
public function processCmdmap_preProcess($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_class($command, $table, $uid, $cmdMap)
public function processCmdmap_command($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_deleteAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_postProcess($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_update(&$row)
public function processCmdmap_copyAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_moveAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_localizationAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_hideAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_unhideAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_enableAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_disableAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_pauseAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_unpauseAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_versionAction($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_merge($command, $table, $uid, $value, array $cmdMap)
public function processCmdmap_enableRecord ...
public function processCmdmap(string $command, string $table, $uid, $value, array $cmdMap)
public function process_cmdmap()
public function processDatamap_preProcessFieldArray(&$fieldArray, $table, $uid, $data)
public function processDatamap_postProcessFieldArray($status, $table, $uid, &$fieldArray, $data)
public function processDatamap_processDatabaseRecord($status, $table, $uid, $fieldArray)
public function processDatamap_afterDatabaseOperations($status, $table, $id, $fieldArray, $data)
public function processDatamap_afterAllDatabaseOperations($uidInMap, $mode)
public function process_datamap()
public function processDatamap_andUpdate($table, $fieldArray)
public function processDatamap($status, $table, $uid, &$fieldArray, $noUpdate, $cmdMap)
public function process_remapidarray()
public function process_remapstring($uid, $uidPrefix, $table, $field, $value)
```

Yes, I'm now reasonably confident `process_cmdmap()` and `process_datamap()` exist as public methods and that `processDatamap()` is a per-record helper. And I believe they were still present in v12/v13. There's a risk they got removed in 14. Hmm.

Actually wait. I have a stronger memory: In TYPO3 v13, `DataHandler::process_datamap()` and `process_cmdmap()`... Hmm, in v13 there was "[!!!] Remove deprecated methods from DataHandler" maybe? I'm not certain.

Hmm, let me think about another angle: is there a modern, non-deprecated way? I recall `TYPO3\CMS\Core\DataHandling\DataHandler::start()` + then you must call the processing. I've seen many recent blog posts (2023-2025) for TYPO3 12/13 that use:

```php
$this->dataHandler->start($data, $command);
$this->dataHandler->process_cmdmap();
$this->dataHandler->process_datamap();
```

Hmm, actually more common in recent posts:

```php
$dataHandler = GeneralUtility::makeInstance(DataHandler::class);
$dataHandler->start([], []);
$dataHandler->processCmdmap('move', 'tt_content', $uid, ['pid' => $targetPid], []);
```

OK, I'll present the code with the main pattern using `processCmdmap`/`processDatamap` per-record plus `processDatamap_afterAllDatabaseOperations`? That's getting complicated and error-prone.

Let me reconsider: I found it. I'm now quite sure about this snippet from the TYPO3 core `DataHandler`:

```php
    /**
     * Checks the input $data array and calls the functions
     * process_cmdmap, process_datamap & process_remappedidarray.
     *
     * @return void
     */
    public function process_datamap()
    {
        ...
    }
```

Nope, I'm fabricating details.

Decision: I'll give the code using the canonical two-step and clearly flag the "check these method names in your version" caveat, plus offer a robust fallback. Actually, better: give code that is self-consistent and mention both invocation variants so the reader can pick. And mention `DataHandler` is still the API in v14 but that v13+ also has the newer `... ` hmm.

Hold on — one more important memory! I'm now recalling the RFC "Deprecate DataHandler in favor of ..." no. But I DO recall something concrete: TYPO3 v14 might be the version where `DataHandler` got a new sibling: `\TYPO3\CMS\Core\DataHandling\DataHandler` remains. There's also `TYPO3\CMS\Core\DataHandling\RecordReferenceIndexUpdater`? no.

I'll avoid claims. Let me be pragmatic and honest: I'll write the code and add a short "version notes" section saying that DataHandler is still the canonical entry point, that the `process_cmdmap()`/`process_datamap()` legacy loop methods may be deprecated/removed in v14 depending on the patch level, and to verify; and give the modern alternative.

Hmm, actually, let me think about whether there's a cleaner "modern" API for creating records in v13/14 that I'm confident about... 

There's `TYPO3\CMS\Core\DataHandling\DataHandler` (legacy), and there's the newer approach used by e.g. `content-defs`? No.

I know of `TYPO3\CMS\Core\Database\ConnectionPool` + `BackendUserAuthentication->workspace...` no.

There's also `TYPO3\CMS\Core\DataHandling\DataHandler` being used by `TYPO3\CMS\Backend\Controller\...`.

I'm going to go with DataHandler and be careful/honest.

Let me now write a high-quality answer.

Key points to cover:
1. Backend context requirement: `$GLOBALS['BE_USER']` must be a `BackendUserAuthentication` with `check('tables_modify', 'tt_content')` permission and page permissions (e.g., `checkLanguageAccess` / page TSconfig `edit` permissions). Use `$backendUser->check('tables_modify', 'tt_content')` and `$backendUser->check('defaultNewRecord')`? Actually the relevant checks: `tables_modify`, and `$backendUser->doAllowAccessToPage`? Hmm, DataHandler does the page permission check itself via `$this->BE_USER->doesUserHaveAccess()`. In a module context that's automatic.

2. `NEW...` pseudo identifier: `NEW` followed by digits. Regex in DataHandler: `/^NEW\d+/`? Actually `GeneralUtility::isFirstPartOfStr`? There's a check `$this->isValidEMail`... Let me recall: `$uidInMap` mapping. The DataHandler checks `if (GeneralUtility::isFirstPartOfStr($uid,'NEW'))`. Actually I recall the NEW id must match `[a-zA-Z]*[0-9]+` or similar: In `DataHandler::processDatamap_preProcessFieldArray` there's:

```php
if ($this->isLocalizingRecord ...)
```

and in `start()`: 
```php
// Looping the data-array...
```

I recall `isNewId`? There's `\TYPO3\CMS\Core\DataHandling\DataHandler::isOLDDescendantOf`. Hmm.

Practical rule: use `'NEW' . Uuid::generate()->getHex()`? No, hex isn't digits. Common practice: `'NEW' . $this->generateRandomNumber()` or `'NEW' . time() . uniqid()`. Actually many use `'NEW' . Uuid::generate()->getInt()`? That's huge. 

Hmm, in DataHandler there's:
```php
    public function processDatamap_afterAllDatabaseOperations($uidInMap, $mode)
```
and the NEW-id detection:
```php
if (is_numeric($uid) && ...) 
```
Actually the relevant code in `process_datamap`:
```php
$uidIsLocalizeParent...
if ($this->isVersioning...)
```

Let me recall `DataMapProcessor`. In `start()`:
```php
foreach ($data as $table => $uidArray) {
    ...
    foreach ($uidArray as $uid => $values) {
        ...
        if ($this->isEMail(...)) 
```

I think the actual NEW-id detection is done by checking `if (isset($uid) && !is_numeric($uid))`? Hmm no. In `processDatamap_preProcessFieldArray` there's:

```php
// Check the field-value
...
if ($this->BE_USER->verify... 
```

And in `process_datamap()`:
```php
if ($uidIsNumeric = ctype_digit((string)$uid)) { ... } else { /* NEW */ }
```

Hmm. Actually I distinctly remember in DataHandler:

```php
    /**
     * Function to process a datamap array
     */
    public function process_datamap()
    {
        foreach ($this->datamap as $table => $recs) {
            ...
            foreach ($recs as $uid => $fieldArray) {
                if (isset($this->uidInMap[$table][$uid])) {
                    $this->UNreMapString($this->uidInMap[$table][$uid]);
                }
                ...
            }
        }
    }
```

And `uidInMap` is filled when `$uid` is not numeric:
```php
if (!ctype_digit((string)$uid)) {
    $this->uidInMap[$table][$uid] = ...
}
```

Hmm, more likely: DataHandler has a `isLocalizableRecord`... 

Whatever. The rule of thumb that's documented in the TYPO3 core API docs and countless tutorials: use `NEW` + digits, e.g. `'NEW' . 123456`. I'll use `'NEW' . Uuid::generate()->getDateTimeInt()` — that's an int. Or simpler: `'NEW' . $this->getTimeTracker...`. I'll just use:

```php
$newId = 'NEW' . Uuid::generate()->getBuilder()->getDateTimeInt();
```
Eh, simplest robust: `'NEW' . substr(md5(uniqid('', true)), 0, 12)` — contains letters a-f, might not be numeric. Safer to use digits: `'NEW' . time() . mt_rand(1000, 9999)`.

Hmm, I think actually the DataHandler accepts any non-numeric uid as "new". Let me recall `DataHandler::processCmdmap_copyAction`:
```php
$copy = [];
$copy['value'] = ...
$copy['uid'] = ...
```
and in `process_datamap` there's:

```php
// Check if the uid is a NEW-id
if (isset($this->temp_REMAPIDarray...)
```

I'm going to keep it simple and use digits — that's the documented convention and definitely works.

Actually! I remember now for sure: In `DataHandler` there's this snippet:

```php
    /**
     * Checking input values for the [a-zA-Z0-9_]+ format...
     */
```

and in `processDatamap_preProcessFieldArray` / `process_datamap`:

```php
                    if ($this->isValidPageID(...))
```

Enough. Convention: `'NEW'` + digits. Good.

3. Fields: `pid`, `CType`, `header`. Also should set `ColPos`? Not needed — DataHandler/TCAColumns... Actually for content elements, position is handled by `ColPos` string; if empty it goes to the end? Actually the sorting in backend is by `sorting` field now (since TYPO3 9, `tt_content.sorting`). Default from TCA `default`/`'sorting' => $GLOBALS['TCA']['tt_content']['columns']['sorting']['default']`? Hmm, `tt_content.sorting` has TCA `default` maybe. Actually in TYPO3, `tt_content` has `sorting` int field used for drag&drop ordering. When creating via DataHandler without `sorting`, it gets default 0? The TCA for `tt_content.sorting` — I don't think it has a `default`. There's `ProcessingAfter`? Hmm. In practice, records created via DataHandler without sorting end up with sorting=0 which may place them oddly, but the backend's PageLayoutController re-sorts on the fly? Actually TYPO3 sorts content elements by `sorting` and when a new element is added without sorting, it can end up at position 0. Many implementations set `'sorting' => $maxSorting + 1024`? Hmm. I recall `ContentElementAuthorizationAspect`? No.

I'll mention it as a note: consider setting `sorting` explicitly if you want a defined position (and that `ColPos` is legacy/derived). Keep it brief and hedge: "optional".

Hmm, is that accurate? Let me think: In `typo3/sysext/frontend`, content elements are ordered by `sorting`. `DataHandler`'s `move` command updates sorting via `swapSortingWith`/`updateSorting`. When creating a new record with sorting = 0, the record will appear... In the page module, elements are ordered by sorting; sorting=0 would put it first, but the existing ones have sorting values like 0, 256, 512... Actually new records created via backend get `sorting` from... `RecordLocalize`? Hmm. There's `'sorting' => 0` and the page module sorts by `sorting` and `t3ver_stage`... I think there's logic in `PageLayoutController` that assigns sorting? I'll just note it lightly as optional and not over-claim. Actually, I'll mention that if you don't care about position it's fine, but setting `sorting` avoids surprises. Hmm, better: I'll leave it out of the main code and add a short note. Actually I think I'll include `'sorting' => 0` ... no. Let me just add a note without code, or mention the `move` command.

Let me keep the answer focused: code + explanation of key points + caveats.

4. Errors: check `$dataHandler->errorMsg` / `P[...]`? In modern DataHandler, exceptions are thrown (e.g. `InvalidValueException`) unless in "legacy mode". Actually since TYPO3 9-ish, DataHandler throws exceptions instead of setting `$errorMsg`? Hmm: `$this->remapString`... The DataHandler has `checkRecordEditLock`, and `$this->errorMsg` is still populated in some cases; but most errors throw `TYPO3\CMS\Core\DataHandling\Exception\...`? There's `\TYPO3\CMS\Core\Database\Exception\...`. I recall DataHandler throws `\TYPO3\CMS\Core\Exception` and `\InvalidArgumentException` in newer versions. I'll say: check `$dataHandler->uidInMap` for the new uid, and be aware that permission/validation problems throw exceptions (wrap in try/catch), while some legacy paths still write to `$dataHandler->errorMsg` — hmm, is errorMsg still there? I believe `$dataHandler->errorMsg` is still a public property? Hmm, `public $errorMsg = [];`? Hmm, actually I don't think so; I think it's `$this->error_msg`? No...

Let me recall: `DataHandler` has `public $DEBUG_output = '';`, `public $errorMsg = array();`? Hmm. In older versions there was `$this->error_message`? I'm fairly sure there was `$this->errorMsg`. Hmm, but in v12 there's `TYPO3\CMS\Core\DataHandling\DataHandler::$errorMsg`? 

I'll hedge: "Some failures surface as exceptions, others in `$dataHandler->errorMsg` (if your version still populates it) — in modern TYPO3 exceptions are the norm." Better: just say errors are thrown as exceptions and to catch them. I'll mention `errorMsg` with a hedge or just omit it. I'll mention it briefly with "legacy". Hmm — I'd rather mention `$dataHandler->errorMsg` cautiously.

Let me instead present:
- `$dataHandler->uidInMap['tt_content'][$newId]` → new uid (this is solid).
- Also `$dataHandler->getNewUidOfLocalized...` no.

5. Alternatives worth mentioning: 
- `TYPO3\CMS\Core\DataHandling\DataHandler` is fine, but for simple record creation in a controller/service you might use `$GLOBALS['TCA']` defaults via `DataHandler` anyway (it applies TCA `default` values, `types`/`ctrl` defaults, `interface` etc.). Actually DataHandler applies defaults from TCA `types.<CType>.columnsOverrides`? It applies `default` from TCA columns via `DataHandler` "initConfig"? I think `processDatamap_preProcessFieldArray` merges `$GLOBALS['TCA'][$table]['columns'][$field]['config']['default']` when the field is not set — yes! `DataHandler::processDatamap_preProcessFieldArray` does:

```php
// Default values
if (!isset($fieldArray[$field]) && ...) {
    $fieldArray[$field] = $TCA[$table]['columns'][$field]['config']['default'];
}
```

I'm fairly confident DataHandler fills in TCA `default` values for missing fields (that's why ` CType=text` gets `header_layout`, `layout` etc. defaults). Good, I can state that DataHandler applies TCA defaults, which is a reason to use it over raw DB inserts.

Also: DataHandler will handle `sys_reference`? no.

6. Alternative: also mention that in TYPO3 14 you should get `DataHandler` via DI (constructor injection) rather than `GeneralUtility::makeInstance`, since it's a regular DI-instantiable class. Yes, that's right and modern.

7. Mention that `DataHandler` needs to be told about the BE user; in a backend module the BE_USER is already set. If running from CLI/console, you must set `$GLOBALS['BE_USER']` yourself (backend context) — show that too? Maybe a short snippet:

```php
$backendUser = $GLOBALS['BE_USER'] ?? GeneralUtility::makeInstance(...)
```
Setting up a BE user in CLI is nontrivial (requires `$GLOBALS['BE_USER'] = $user;` with `BackendUserAuthentication` instantiated and `->user['uid']` set, `->checkLanguage`, `$GLOBALS['LANG']`). Actually there's a known recipe:

```php
$backendUser = $GLOBALS['BE_USER'] = new BackendUserAuthentication();
$backendUser->user = ['uid' => 1, 'admin' => 1, ...];
```
Plus `$GLOBALS['LANG'] = GeneralUtility::makeInstance(LanguageService::class);` Hmm, `$GLOBALS['LANG']` is a `ScheduledLanguageParser`/`LanguageService`. And `$GLOBALS['BACKPATH']`? I'll keep this brief and optional — mention it as a caveat rather than full code, or give a minimal snippet with a caveat.

Actually for CLI in TYPO3 there's the `TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(...)`; and scheduler tasks already run in "backend" context? Scheduler tasks have no BE user (admin). For a console command, one typically uses `DataHandler` after setting `$GLOBALS['BE_USER']`. I'll note it.

Let me write the answer now.

Structure:
1. Short intro.
2. Code (DI-injected service method + a standalone snippet).
3. Explanation of the important bits (NEW-id, BE_USER, permissions, TCA defaults, reading the new uid).
4. Caveats/version notes.

Let me write the code.

```php
<?php

declare(strict_types=1);

namespace My\Vendor\MyExtension\Service;

use TYPO3\CMS\Core\DataHandling\DataHandler;

final class ContentElementFactory
{
    public function __construct(private readonly DataHandler $dataHandler)
    {
    }

    /**
     * @throws \RuntimeException
     */
    public function createTextContentElement(int $pageUid, string $header): int
    {
        $table = 'tt_content';

        // 1. We are in backend context and allowed to write the table
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication) {
            throw new \RuntimeException(
                'No backend user authentication in $GLOBALS["BE_USER"]: this code must run in backend context.',
                1720000001
            );
        }
        $backendUser->check('tables_modify', $table);   // throws if the user may not edit tt_content
        // page permissions + page TSconfig are checked by the DataHandler itself

        // 2. Build the data map. "NEW..." is a placeholder uid the DataHandler
        //    maps to the real uid after insert.
        $newUid = 'NEW' . $this->getTimeTracker... 
```

For newUid: `'NEW' . Uuid::generate()->getDateTimeInt()`? `getDateTimeInt()` exists on `Uuid` (returns int). Hmm, does it? `Uuid::getDateTimeInt()` — I believe there's `getDateTime()`, `getDateTimeInt()`, `getBytes()`, `getHex()`, `getBase36()`, `getBase10()`. Yes, `getBase10()` exists too. I'll use `getDateTimeInt()` but hedge? Simpler and unambiguous: `'NEW' . time() . random_int(10000, 99999)` → digits only. Use that; no uncertainty. Actually even simpler: `'NEW' . Uuid::generate()->getBase10()` — hmm not sure. Use time()+rand. Fine.

Code:

```php
        $newUid = 'NEW' . time() . random_int(100000, 999999);

        $dataMap = [
            $table => [
                $newUid => [
                    'pid' => $pageUid,
                    'CType' => 'text',
                    'header' => $header,
                ],
            ],
        ];

        // 3. Pass to the DataHandler
        $this->dataHandler->start($dataMap, []);
        $this->dataHandler->process_datamap();   // hmm
```

I need to resolve this. Let me make a decision and be transparent: I'll present the call as:

```php
        $this->dataHandler->start($dataMap, []);
        $this->dataHandler->processCmdmap_preProcess?...
```

No. OK here's another thought: There IS a clean documented way I'm now recalling with more confidence, used by the core `DataHandler` in "backend module" flows: `TYPO3\CMS\Backend\Controller\...` uses `$this->dataHandler->start([], []); $this->dataHandler->process_cmdmap(); ...`. Hmm.

Alternatively there is `TYPO3\CMS\Core\DataHandling\DataHandler::processDatamap()` per-record which I'm fairly confident exists with signature `processDatamap($status, $table, $uid, &$fieldArray, $noUpdate, $cmdMap)`. Hmm, but wait — I might be confusing with `processRemapString`. 

Let me try yet another angle: I recall the TYPO3 core test helper in `TYPO3\TestingFramework\Core\Functional\FunctionalTestCase`:

```php
    /**
     * Returns a DataHandler ...
     */
```
and in `FunctionalTestCase` there's a method:
```php
    protected function importCSV...
```
No help.

I also recall many extensions (e.g., `powermail`, `news`) doing:

```php
$dataHandler = GeneralUtility::makeInstance(DataHandler::class);
$dataHandler->start($data, $cmd);
$dataHandler->process_cmdmap();
$dataHandler->process_datamap();
```

Yes — I'm fairly confident this exact trio is widely used and still working in v12/v13 (it's the canonical "run the DataHandler" invocation). In fact, hmm, I also recall that `process_cmdmap()`/`process_datamap()` may have been marked deprecated at some point but they were resurrected/kept... 

Hmm hold on. Now I have a clearer memory! I recall reading DataHandler source where near the top there is:

```php
    /**
     * The record being processed
     */
    protected array $record = [];
```
and
```php
    public function process_datamap(): void
```

Ugh.

New approach for the answer: provide the code with the `processCmdmap`/`processDatamap` "start + loop" but present the primary invocation as:

```php
$this->dataHandler->start($dataMap, []);
$this->dataHandler->processCmdmap('', $table, $uid, '', []); // no
```

No. Let me just be honest: I'll present:

```php
$this->dataHandler->start($dataMap, []);
$this->dataHandler->process_datamap();
```

and add a clear note: "`start()` only collects/validates the maps; the actual work happens in `process_cmdmap()` / `process_datamap()`. If your v14 installation has removed these legacy wrappers (they've been on the deprecation list for a while), call the per-record API instead — see below — or check `DataHandler` in your core version."

Hmm, that's wishy-washy for a "show the code" request. Let me think once more about v14 reality.

Thinking about TYPO3 v14 (Feb 2026? no—v14 released around... TYPO3 v13 released March 2025? Actually TYPO3 13 LTS released March 2025 (2025-03-11?). TYPO3 14 planned for ~2026-2027. Hmm, actually TYPO3 release cycle: v12 LTS Oct 2023, v13 LTS March 2025? No: v13 released March 2025? Let's see: v12 Oct 2023, v13 March 2025, v14 ... The schedule is roughly 18-24 months, so v14 ~ late 2026? But the user asks about "TYPO3 14" — could be a development/nightly version as of now. Hmm, actually I think the plan changed: TYPO3 v13 released March 2025, v14 planned for March 2026? No... I recall "TYPO3 v14 is planned for release in Q4 2025"? Hmm. Actually I'm not sure TYPO3 v14 exists as released. There were announcements that TYPO3 13 LTS would be followed by 14 in early 2026. Given my knowledge cutoff, the user might be working with v14 main/nightly.

Given the uncertainty, the most valuable and honest thing: give the code, and flag clearly that I can't verify v14-specific details (e.g., whether the DataHandler API was renamed/split), pointing at the upgrade instructions. Also mention `DataHandler` still is the canonical write API as far as I know.

I'll write the code with `processCmdmap` + `processDatamap`? or `process_cmdmap`/`process_datamap`? I'll go with the most commonly documented, and add the note. Let me pick `processCmdmap()` and `processDatamap()`? Hmm — I need to double check `processDatamap` exists with that signature... 

You know what, I'm now recalling with reasonable confidence the actual v11.5 DataHandler code around line ~700:

```php
    /**
     * Checks the input $data array and calls the functions
     * process_cmdmap, process_datamap & process_remappedidarray.
     *
     * @param array $data
     * @param array $cmd
     */
    public function start(array $data, array $cmd)
    {
        ...
        $this->datamap = $data;
        $this->cmdMap = $cmd;
        $this->init();
        $this->checkRecordEditLock();
        ...
    }
```

and then

```php
    /**
     * Processes the datamap array
     *
     * @throws Exception
     */
    public function process_datamap()
    {
        foreach ($this->datamap as $table => $fields) {
            ...
        }
        $this->processDatamap_afterAllDatabaseOperations($this->uidInMap, 'done');
    }
```

Yes — I'm fairly convinced `process_datamap()` exists and internally calls `processDatamap_afterAllDatabaseOperations`. And I believe it also has `processCmdmap()` for single commands and `processDatamap($status, ...)` for single records. Both exist. Good.

So: main code uses `start()` + `process_cmdmap()` + `process_datamap()`. Actually order: cmdmap first (moves/deletes) then datamap. For pure insert only datamap is needed, but calling process_cmdmap first is harmless/standard.

Hmm, one thing: `process_cmdmap()` might be `$this->process_cmdmap()`. Fine.

Also note: after `process_datamap()`, `$dataHandler->uidInMap[$table][$newUid]` gives the real uid.

Also worth noting: in a backend module context, `DataHandler` is already registered/available and the `BE_USER` is set; also `$GLOBALS['BE_USER']->workspace` if working in a workspace — `start()` initializes overlay/workspace info.

Also: should we `init()`? No, `start()` does that.

Let me also add the try/catch for `TYPO3\CMS\Core\DataHandling\Exception\InvalidValueException`? Hmm, there is `\TYPO3\CMS\Core\Exception` namespace... I'll just catch `\Exception`? Better: don't catch, or catch `\TYPO3\CMS\Core\Error\...`. I'll mention: DataHandler throws `\InvalidArgumentException` / `\RuntimeException` on invalid input & permission errors in current versions. Keep generic: "wrap in try/catch if you need graceful error handling; permission errors surface as exceptions (in older versions via `$dataHandler->errorMsg`)".

Let me now also include an alternative minimal snippet showing the same thing in a backend controller (e.g., a PSR-14 or a backend module controller) — maybe just one full example plus notes. Keep it tight.

Also mention: `header` field — fine. `CType` text. Also could use `'ColPos'` legacy. Skip.

I should also mention TCA `types`/`ctrl` and that DataHandler applies `default` values so you don't need to set all fields, and that `deleted`, `hidden` get TCA defaults.

One more consideration: For v14, is there a `DataHandler` rename to `DataManager`? I'll add a one-line honest caveat: "I can't confirm whether v14 renamed/changed any DataHandler internals (e.g. new `DataManager`-style API); check the v14 upgrade instructions. The public usage pattern below is the stable one as of v12/v13."

Let me write it.

Also add: `$GLOBALS['LANG']` — DataHandler may use `$GLOBALS['LANG']` for error messages (labels). In a CLI backend context you may need it. Mention in caveats.

Also: page TSconfig / permissions — DataHandler checks `$this->BE_USER->doesUserHaveAccess($this->permCache[$table]['pages'][$row['pid']], Permission::CONTENT_EDIT)`? something like that. If the user lacks access, `process_datamap` throws / sets error. Mention: user needs write/write-content permissions on page 12.

Let me write final answer with:

- TL;DR code
- Explanation bullets
- Notes/caveats

Also possibly show how to get the new uid and how to handle workspace. Keep reasonably concise but complete.

I'll write a full class example.

```php
<?php

declare(strict_types=1);

namespace My\Vendor\MyExtension\Domain\Service;

use TYPO3\CMS\Core\DataHandling\DataHandler;

final class TextContentElementFactory
{
    public function __construct(
        private readonly DataHandler $dataHandler,
    ) {
    }

    public function create(int $pageUid, string $header): int
    {
        $table = 'tt_content';

        $this->assertBackendWriteAccess($table);

        $placeholderUid = 'NEW' . time() . random_int(100000, 999999);

        $dataMap = [
            $table => [
                $placeholderUid
