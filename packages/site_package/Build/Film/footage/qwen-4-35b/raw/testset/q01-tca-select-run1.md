# q01-tca-select, run 1

Machine: MacBook Pro, Apple M1 Max, 64 GB. Ollama 0.40.21, model qwen4, think true, temperature 1, top_p 0.95, top_k 20, min_p 0, num_ctx 16384. Started 2026-12-05T18:15:50.141Z.

## Prompt

For TYPO3 14, write the TCA 'columns' entry for a field 'layout' of type select with renderType selectSingle and two options: 'Default' (value 0) and 'Wide' (value 1). Only the PHP array, no explanation.

## Answer

```php
'columns' => [
    'layout' => [
        'exclude' => true,
        'label' => 'LLL:EXT:my_ext/Resources/Private/Language/locallang_db.xlf:tt_content.layout',
        'config' => [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'items' => [
                ['Default', 0],
                ['Wide', 1],
            ],
            'default' => 0,
        ],
    ],
],
```

## Numbers

```json
{
  "prompt_tokens": 80,
  "prompt_s": 3.569251125,
  "gen_tokens": 298,
  "gen_s": 7.879043625,
  "gen_tps": 37.82184922221445,
  "load_s": 9.312342833,
  "total_s": 20.761774208,
  "done_reason": "stop",
  "load_1min_before": 7.99,
  "load_1min_after": 11.2
}
```

## Thinking

We need TCA for TYPO3 14. The field 'layout' select, renderType 'selectSingle', items with 'Default' => 0 and 'Wide' => 1. Also typically 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => [...], 'default' => 0].

In TYPO3 14 (and 13), TCA uses 'items' with arrays [label, value] — the older 'label'/'value' associative syntax was deprecated/removed. Actually in TYPO3 v13, the ['label' => ..., 'value' => ...] syntax is deprecated in favor of ['label', value] lists. Let's use the list syntax.

Only the PHP array, no explanation. Provide the 'columns' entry.
