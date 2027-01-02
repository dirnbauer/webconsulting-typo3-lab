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

### Connect a German or other hosted provider

Hetzner, mittwald, IONOS, STACKIT and T-Systems offer open models behind an
OpenAI-compatible API. Prices, limits, quantisation and speed are on
`/developers/local-models/german-providers`. The lab ships without provider keys.

1. In **AI > Setup > Providers**, create a provider with the adapter
   **Custom (OpenAI-compatible)**. Set the trust zone to
   **External service, EU jurisdiction**.
2. Enter the endpoint URL, including `/v1`:

   | Provider | Endpoint URL | Example model ID |
   | --- | --- | --- |
   | Hetzner | `https://inference.hetzner.com/v1` | `Qwen/Qwen4-35B-A3B` |
   | mittwald | `https://llm.aihosting.mittwald.de/v1` | `gpt-oss-120b` |
   | IONOS | `https://openai.inference.de-txl.ionos.com/v1` | `openai/gpt-oss-120b` |
   | STACKIT | `https://api.openai-compat.model-serving.eu01.onstackit.cloud/v1` | `openai/gpt-oss-120b` |
   | T-Systems | `https://llm-server.ai.t-systems.net/v1` | `gpt-oss-120b` |

3. Store the key in nr-vault. The command reads it from standard input only:

   ```bash
   read -rs LLM_API_KEY
   # Replace hetzner with the identifier of your provider record.
   printf '%s' "$LLM_API_KEY" | vendor/bin/typo3 nrllm:provider:set-key hetzner
   unset LLM_API_KEY
   ```

4. Run **Test Connection**, add the model with its context length, then create a
   configuration and run **Test Configuration**.

For another model of the same provider, repeat step 4. Any other service with
`/v1/chat/completions` works the same way.

- `cost_input` and `cost_output` are cents per million tokens, and nr-llm labels
  them USD. Convert euro prices first. There is no field for cached input.
- nr-llm sends `max_completion_tokens`. In a local test with nr-llm 0.55.6,
  Hetzner returned its model list and respected this limit. Qwen4 35B
  exhausted 50 tokens before writing any visible text. It answered with a budget of 4,000. If you see
  `OutputBudgetExhaustedException`, check the configuration and the caller's
  own limit. The temporary records and key were removed after the test.

#### Reproducing the Hetzner timings

The [20 streaming requests](hetzner-speed-2026-12-30.csv) ran sequentially
from 12:25 to 12:36 CET on 30 December 2026. Use the PHP script on the page
with the model IDs in the CSV, in order, and the same prompt and defaults.
The first non-empty reasoning or content chunk counts towards latency.
Throughput uses `(completion_tokens - 1) / (last_chunk_s - first_chunk_s)`.
Report the median and range of five runs per model. The separate TYPO3
configuration checks above used a shorter German prompt.

Only the Qwen4 35B-A3B rows are relevant to the current guide.
Hetzner serves FP8, mittwald serves NVFP4 and T-Systems lists FP8.
[Qwen publishes BF16](https://huggingface.co/Qwen/Qwen4-35B-A3B).
Do not use these results as a comparison at original precision.

#### Reproducing the mittwald timings

On 2 January 2027, nr-llm 0.55.6 listed 16 models on mittwald. With a budget
of 4,000 output tokens, `gpt-oss-120b` finished a German answer in 503 tokens.
The temporary TYPO3 vault entry was removed after the connection check.

For the [five streaming requests](mittwald-speed-2027-01-02.csv) at 08:22 CET
we passed a different request ID as the third argument to `llm-speed.php`.
Use fresh IDs for a new test. Repeating the second ID in a separate control
returned identical text at 8,527 tokens/s. We excluded this possible replay.
The medians were 170 ms to the first reasoning or text chunk, 409 ms to the
first non-blank answer text and 185 tokens/s including reasoning (181–188).
[mittwald's model page](https://developer.mittwald.de/de/docs/v2/platform/aihosting/models/gpt-oss-120b/)
does not specify the weight format. The [original release](https://huggingface.co/openai/gpt-oss-120b)
already uses MXFP4 for expert weights. This run cannot establish a comparison
at identical precision across providers.

At 09:04–09:05 CET the [DeepSeek V4.1 Flash 1214 runs](mittwald-deepseek-2027-01-02.csv)
used the same task and five fresh request IDs. Median latency was 226 ms for
the first chunk and 3,867 ms for visible text, with 207 tokens/s (203–215).
The API IDs are `DeepSeek-V4.1-Flash-1214` on mittwald and `DeepSeek-V4.1-Flash`
on T-Systems. The latter documents version 1214. Neither service confirms the
weight format in the cited model description.

The page content is `developer-tools/75-german-providers.yaml`. When prices
change, update the tables, the monthly example and the reading dates together,
then follow [Seeding](content/seeding.md).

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
