# AI content and image examples

The lab uses the current Lufox stack and keeps its demo records
reproducible through TYPO3 console commands:

| Package | Installed target |
|---|---:|
| `netresearch/nr-llm` | `0.55.2` |
| `netresearch/nr-vault` | `1.13.0` |

Lufox's `netresearch/t3-cowriter` is back since 2026-11-20 (it was
removed on 2026-09-26): the Desiderio preset and TYPO3's default preset carry
its buttons (`packages/site_package/Configuration/RTE/`), and its six tasks
come from `sitepackage:seed-ai-stack`.

The backend chat is Lufox's AI Chat (`netresearch/nr-mcp-agent`) on
nr-llm's agent runtime and built-in tools. See [AI Chat](ai-chat.md).

## Configure models and examples

Run this after installing extensions or importing a fresh database:

```bash
ddev typo3 sitepackage:configure-ai-examples
ddev typo3 cache:flush
```

For an existing lab database, apply just the Sol changes with the following command.
It leaves the global default, image settings, task records and tool permissions intact.

```bash
ddev typo3 sitepackage:configure-ai-examples --sol-only
```

This creates or updates the `gpt-6-2-sol` model record and the dedicated
`scheduler-advisor` configuration. It switches Scheduler Advisor from the
old `code-assistant` setting and preserves a blank or custom setting.
It also updates the existing `backend-ai-chat`, `backend-assistant`,
`content-assistant-fast` and `solr-search-query-enhancer` configurations.
The previous Mini and Luna model records remain available for historical usage reports.

The full setup also performs these steps.

- Set `gpt-5.6-terra` as the global default and route Content Assistant, summarization,
  translation, SEO, code and analytics to Terra.
- Create the fast content and backend assistant configurations on Sol if missing.
  The separate `sitepackage:seed-ai-stack` command creates the backend chat on Sol.
- Retire the ten old Cowriter tasks and replace the legacy RTE task with the
  backend assistant task.
- Copy the OpenAI provider's opaque nr-vault identifier to the image service,
  keeping the secret in nr-vault. Set `image-generation` to `gpt-image-2` and the
  image service timeout to 300 seconds.

The installed nr-llm adapter uses the Responses API for GPT-6 tool calls to OpenAI
and Chat Completions for plain text and JSON. The lab uses the standard adapter.
See [GPT-6.2 Sol](https://developers.openai.com/api/docs/models/gpt-6.2-sol)
for the model limits and token prices used by the setup command.

## TYPO3 settings

### nr-llm

Providers, models, configurations, and tasks are database-backed records in
**Administration → LLM**. `nr-llm` does not read `plugin.tx_nrllm` TypoScript,
so adding provider or model settings to a TypoScript template has no effect.

The lab command maintains these extension-level settings in
`config/system/settings.php`:

```php
'nr_llm' => [
    'circuitBreaker' => [
        'enabled' => '1',
        'failureThreshold' => '5',
        'cooldownSeconds' => '30',
    ],
    'image' => [
        'dalle' => [
            'defaultSize' => '1024x1024',
            'timeout' => '300',
        ],
    ],
    'privacy' => [
        'level' => 'metadata',
        'retentionDays' => '30',
    ],
    'providers' => [
        'openai' => [
            // Opaque nr-vault identifier, never the API key itself.
            'apiKeyIdentifier' => 'openai_api_key',
        ],
    ],
    'telemetry' => ['enabled' => '1'],
    'tools' => ['dataClassEnforcement' => 'enforce'],
],
```

The OpenAI provider record additionally uses a 120-second API timeout and the
`external, global` trust zone. Upgrade wizards
`nrLlm_providerApiTimeout120` and `nrLlm_stampProviderTrustZone` normalize those
values after updating from an older nr-llm release.

## The nr-llm manual

`/extensions/nr-llm-manual` ("nr-llm: one AI setup for every extension") is one
of the Desiderio /extensions pages. `desiderio:styleguide:seed` creates it with
the others, with live screenshots that
`packages/desiderio/Build/Scripts/capture-feature-screenshots.mjs` takes from
this lab. The former `sitepackage:seed-ai-manuals` command is gone.

## Generate images with GPT Image 2

The requested model spelling is `gpt-image-2` (not `image-gtp-2`). The example
command uses `nr-llm`'s OpenAI Images API service, resolves the
`image-generation` configuration, prepends its maintained image prompt, and
saves the returned base64 image under `var/generated-images/` by default.
The installed service does not consume its legacy extension-level
`defaultModel` key, so the example deliberately resolves the database
configuration and passes `gpt-image-2` explicitly.

Square website image:

```bash
ddev typo3 sitepackage:llm:generate-image \
  'Editorial photograph of a TYPO3 team planning a multilingual website, warm natural light, generous negative space'
```

Landscape hero image:

```bash
ddev typo3 sitepackage:llm:generate-image \
  'Abstract European digital-sovereignty infrastructure, calm blue and amber palette, no text' \
  --size=1536x1024 \
  --output=var/generated-images/sovereign-hero.png
```

Explicit model override:

```bash
ddev typo3 sitepackage:llm:generate-image \
  'Accessible editorial illustration of an author collaborating with an AI assistant, no text' \
  --model=gpt-image-2 \
  --size=1024x1536
```

The command does not run during setup or tests because image generation incurs
API cost. OpenAI may require organization verification before GPT Image models
can be used. The Image API is appropriate here because it guarantees the
specific `gpt-image-2` model; the Responses API image tool selects its own image
model.

See the official [GPT Image 2 model page](https://developers.openai.com/api/docs/models/gpt-image-2)
and [image generation guide](https://developers.openai.com/api/docs/guides/image-generation).

### Equivalent PHP service call

```php
use Netresearch\NrLlm\Specialized\Image\DallEImageService;
use Netresearch\NrLlm\Specialized\Option\ImageGenerationOptions;

$model = $imageService->resolveModelForConfiguration('image-generation', 'gpt-image-2');
$result = $imageService->generate(
    'A clean editorial illustration for a TYPO3 article, no text',
    new ImageGenerationOptions(
        model: $model,
        size: '1024x1024',
        quality: null,
        style: null,
        format: null,
        configuration: 'image-generation',
    ),
);

$result->saveToFile('/absolute/path/to/image.png');
```

`quality`, `style`, and `format` are deliberately `null` in this adapter-level
example. GPT Image 2 returns base64 data and the installed `nr-llm` service
currently delegates those newer output controls to the API defaults.
