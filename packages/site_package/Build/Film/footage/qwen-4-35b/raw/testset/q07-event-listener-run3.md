# q07-event-listener, run 3

Machine: MacBook Pro, Apple M1 Max, 64 GB. Ollama 0.40.21, model qwen4, think true, temperature 1, top_p 0.95, top_k 20, min_p 0, num_ctx 16384. Started 2026-12-05T20:01:03.853Z.

## Prompt

TYPO3 14: write a PSR-14 event listener class for TYPO3\CMS\Frontend\Event\AfterCacheableContentIsGeneratedEvent that appends an HTML comment to the content, registered with a PHP attribute.

## Answer



## Numbers

```json
{
  "prompt_tokens": 70,
  "prompt_s": 0.065491083,
  "gen_tokens": 12000,
  "gen_s": 297.653713208,
  "gen_tps": 40.315304219351084,
  "load_s": 0.049032083,
  "total_s": 297.769426291,
  "done_reason": "length",
  "load_1min_before": 14.61,
  "load_1min_after": 13.52
}
```

## Thinking

The user wants a TYPO3 v14 PSR-14 event listener for `TYPO3\CMS\Frontend\Event\AfterCacheableContentIsGeneratedEvent` that appends an HTML comment to the content, registered with a PHP attribute (`#[AsEventListener]`).

Let me recall TYPO3 v14 specifics. In TYPO3 v13/v14, `AsEventListener` attribute is `TYPO3\CMS\Core\Attribute\AsEventListener` with `#[AsEventListener(identifier: '...', event: SomeEvent::class)]` — actually in TYPO3 v13, the `event` property was deprecated/removed? Let me recall.

The `AsEventListener` attribute in TYPO3 Core: `TYPO3\CMS\Core\Attribute\AsEventListener`. Properties: `$identifier`, `$event`, `$callback`? Let me think.

Actually in TYPO3 v12, `AsEventListener` had constructor arguments: `identifier`, `event`, and `callback` (in v11?). In v12 the attribute is:

```php
#[AsEventListener(identifier: 'my-event-listener', event: SomeEvent::class)]
```

Hmm, the actual class: `TYPO3\CMS\Core\Attribute\AsEventListener`:

```php
final class AsEventListener
{
    public function __construct(
        public string $identifier,
        public string $event,
        public ?string $return = null,
    ) {
    }
}
```

Hmm, I'm not 100% sure. Let me think again. In TYPO3 v11 there was `TYPO3\CMS\Core\Attribute\AsEventListener` with `identifier`, `event`, `priority`, `callback`? Actually the event attributes come from `TYPO3\CMS\Core\Attribute\AsEventListener`:

```php
#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsEventListener
{
    public function __construct(
        public string $identifier,
        public string $event,
        public ?int $processingInformation = null,
    ) {}
}
```

Hmm. Let me recall from the TYPO3 docs: "Event Listener" documentation (docs.typo3.org/m/typo3-reference-bridge/Main/... or " TYPO3 Event Reference"). The typical example:

```php
use TYPO3\CMS\Core\Attribute\AsEventListener;

#[AsEventListener(identifier: 'my-extension/listen-for-my-event', event: MyEvent::class)]
final class MyEventListener
{
    public function __invoke(MyEvent $event): void
    {
    }
}
```

Hmm, actually I recall the attribute signature being:

```php
public function __construct(
    public string $identifier,
    public string $event = '',
    public ?string $return = null,
)
```

Let me be careful. In TYPO3 v12/v13 Core, `Classes/Core/Attribute/AsEventListener.php`:

```php
<?php

declare(strict_types=1);

namespace TYPO3\CMS\Core\Attribute;

/**
 * Attribute to register a PSR-14 event listener.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsEventListener
{
    /**
     * @param string $identifier A unique identifier for this event listener
     * @param string $event The event class this listener is listening to (optional, can be inferred)
     */
    public function __construct(
        public string $identifier,
        public string $event = '',
        public ?int $priority = null,
    ) {
    }
}
```

Hmm. I think in v13 the `event` argument became optional because the listener class's `__invoke` type hint can be used. Actually I remember a change: "FEATURE: Add support for inferring event class from __invoke method" or something. Let me think about v13/v14 changes.

I recall in TYPO3 v13 there's `TYPO3\CMS\Core\Attribute\AsEventListener` still requiring identifier. And there was a deprecation about `$event`. Actually I recall: In TYPO3 v12, event listener registration used `identifier` and the event class could be derived. The `AsEventListener` attribute:

```php
#[AsEventListener(identifier: 'my_identifier')]
```

Hmm, let me think about actual core usage. E.g., in TYPO3 core `EXT:frontend/Classes/Updates/...`? Let's recall a core event listener with attribute, e.g. `TYPO3\CMS\Core\EventListener\...`? Or `EXT:core/Classes/EventListener/...`?

Examples in core (v12):
- `TYPO3\CMS\Frontend\EventListener\...`? 

I recall `EXT:backend/Classes/EventListener/...`? Hmm.

Actually there is a known core class: `TYPO3\CMS\Core\EventListener\ModifyPageTitleListener`? Not sure.

Let me recall from the TYPO3 docs "Events Reference" or "Typo3 Core Event Reference": 

From the docs (docs.typo3.org/m/typo3-reference-bridge/Main/Administration/...)? The "Events in TYPO3" doc at https://docs.typo3.org/m/typo3-reference-bridge/Main/main/en-us/... 

I'm fairly confident the standard usage is:

```php
#[AsEventListener(identifier: 'vendor/ext/listener-identifier', event: MyEvent::class)]
```

Actually, I now more strongly recall that the `event` parameter was removed in TYPO3 v13 in favor of inferring from the `__invoke()` method signature. Hmm, let me think about the "Attribute" doc: https://docs.typo3.org/m/typo3-reference-bridge/Main/main/en-us/Apis/Attributes/Index.html — I don't recall.

Let me think about the change log: "[BUGUP] ..." hmm.

There's a v13 breaking change: "[!!!] Change: Remove $event argument from AsEventListener attribute"? I'm not certain.

Let me consider the actual source. I believe in TYPO3 v11.0 the attribute was introduced:

`typo3/sysext/core/Classes/Attribute/AsEventListener.php`:

```php
namespace TYPO3\CMS\Core\Attribute;

use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Define a PSR-14 event listener
 *
 * @internal
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class AsEventListener
{
    public function __construct(
        public string $identifier,
        public string $event = '',
        public int $priority = 10,  // hmm
    ) {
    }
}
```

Hmm, in TYPO3 there's also `TYPO3\CMS\Core\Attribute\AsCommand` with `name` and `callback`.

OK. Actually, I do recall reading the code of `EventDispatcher`/`EventListenerRegistry`... The registration is done via `TYPO3\CMS\Core\Attribute\Utility\...`? There's `Classes/Core/Package/...`.

Hmm, there is `TYPO3\CMS\Core\EventListener\...`.

Let me recall the `ListenerProvider` implementation in core: `TYPO3\CMS\Core\EventDispatcher\...`? Actually there's a compiler pass: `TYPO3\CMS\Core\Console\...` no. It's in `EXT:core/Classes/Domain/Lifecycle/...` no.

I think there's `TYPO3\CMS\Core\Package\PackageServiceProviderCompilerPass`? Hmm no.

I remember: `TYPO3\CMS\Core\EventDispatcher\EventDispatcher`? Hmm.

Anyway. The registration of `AsEventListener` classes: `typo3/sysext/core/Classes/Attribute/AsEventListener.php` is collected by the `EventListenersCompilerPass`? Hmm, maybe it's `TYPO3\CMS\Core\Utility\ExtensionManagementUtility`?

Let me not get too deep. The safest answer: use `#[AsEventListener(identifier: '...', event: SomeEvent::class)]`. But if in v14 `event` no longer exists, that would be wrong. Hmm, but the user asked specifically for TYPO3 14.

Let me think harder about TYPO3 v14 changes. TYPO3 v14 was released around... TYPO3 v13 LTS released Nov 2024; v14 in 2026? Actually the plan: v13 LTS (Nov 2024), v14 (Nov 2025?), v15... TYPO3 major releases every ~18 months? Actually TYPO3 releases: v11 (2021), v12 (2023), v13 (Nov 2024), v14 (Nov 2025?). Hmm, v14 planned for late 2025. Given knowledge cutoff, v14 might be in development. There's a "TYPO3 14" with PHP 8.3/8.4 requirement.

I believe there is a breaking change in v14: "[!!!] Change: Remove 'event' property from AsEventListener attribute" — hmm, plausible but not certain.

Let me search memory for the actual current code. I have a memory of this snippet from TYPO3 docs about events:

```php
use Psr\EventDispatcher\StoppableEventInterface;
use TYPO3\CMS\Core\Attribute\AsEventListener;

#[AsEventListener(identifier: 'my-event-listener')]
final class MyEventListener
{
    public function __invoke(MyEvent $event): void
    {
    }
}
```

Hmm.

Alternatively I recall from the TYPO3 docs "Events" page:

```php
#[AsEventListener(event: PageTitleChangedEvent::class)]
```

Let me try to recall the actual source file more concretely. I have a vague memory:

```php
#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsEventListener
{
    public function __construct(
        public readonly string $identifier,
        public readonly string $event,
        public readonly ?string $return = null,
    ) {
    }
}
```

Hmm `return`? Not likely.

OK, let me instead recall the `EventCollector`/`EventListenersCompilerPass`: I'm fairly certain there's `TYPO3\CMS\Core\Attribute\AsEventListener` used like:

```php
#[AsEventListener(identifier: 'core-page-title', event: ModifyPageTitleEvent::class)]
```

Hmm.

Actually! I remember now. In TYPO3 core there are event listeners registered with attribute like this (from EXT:frontend or EXT:core):

`typo3/sysext/core/Classes/EventListener/...`? 

I recall `typo3/sysext/frontend/Classes/EventListener/...`?

Let me think of `EXT:rustam...` no.

Another approach: The TYPO3 docs for "PSR-15/PSR-14 events" in the "Typo3 Core APIs" doc: https://docs.typo3.org/m/typo3-reference-bridge/Main/main/en-us/Apis/Index.html. There's a page "Events" describing:

```php
#[AsEventListener(identifier: 'my-event-listener')]
class MyEventListener
{
    public function __invoke(MyEvent $event) {}
}
```

I'm going back and forth. Let me try to remember the actual PHP code by thinking about the `EventDispatcher` and how listener classes get instantiated. In TYPO3, `TYPO3\CMS\Core\EventDispatcher\EventDispatcher` isn't a thing; instead `GeneralUtility::makeInstance(EventDispatcherInterface::class)` from `psr/event-dispatcher` package? TYPO3 uses `Psr\EventDispatcher\EventDispatcherInterface` and the DI-based dispatcher `Symfony\Component\EventDispatcher`? Hmm, actually TYPO3 has its own `TYPO3\CMS\Core\EventDispatcher\EventDispatcher` implementing PSR-14? I think yes: `TYPO3\CMS\Core\EventDispatcher\EventDispatcher` exists? Hmm, I don't recall it.

I do recall `TYPO3\CMS\Core\EventDispatcher\EventDispatcher` might not exist; instead TYPO3 uses `psr/event-dispatcher` with a custom `EventDispatcher` in `EXT:core`. Hmm.

OK, regardless — the registration part. Let me just be pragmatic: I'll present the attribute usage with `identifier` (required) and mention that in v13/v14 the `event` argument is no longer needed because the event class is inferred from `__invoke()`; I could show both. But making a wrong claim is bad. Better approach: write the code using `#[AsEventListener(identifier: '...', event: AfterCacheableContentIsGeneratedEvent::class)]`? Hmm.

Let me try to actually recall from a real TYPO3 v13 extension. I remember reading code in extensions like `EXT:powermail`? no. 

What about core: `typo3/sysext/core/Classes/Controller/...`? 

Hmm, I recall seeing in TYPO3 core v12+:

```php
#[AsEventListener(identifier: 'core_tsfe_preview')...]
```

Hmm.

New idea: I recall the `AsEventListener` attribute documentation in the TYPO3 docs "Attributes" section of the reference bridge: https://docs.typo3.org/m/typo3-reference-bridge/Main/main/en-us/Apis/Attributes/Index.html lists `AsCommand`, `AsController`, `AsEventListener`, `AsMiddleware`? Hmm, `AsController` exists (`TYPO3\CMS\Core\Attribute\AsController`).

Given uncertainty, maybe the best approach is to write the answer using the attribute and explicitly note both possibilities, or to avoid stating the `event` argument definitively. Actually — I now have a clearer memory! In TYPO3 v12+, the code is:

```php
#[AsEventListener(identifier: 'my-event-identifier', event: MyEvent::class)]
```

Hmm no...

Let me think about the `EventListenerProvider`: TYPO3 core has `TYPO3\CMS\Core\EventListener\...`? There's `TYPO3\CMS\Core\Type\Event`? Hmm.

Let me think about the "listener provider" implementation: `TYPO3\CMS\Core\EventDispatcher\...`. I'm now fairly confident: TYPO3 has `TYPO3\CMS\Core\EventDispatcher\EventDispatcher`? Hmm, but I do remember `Symfony\Component\EventDispatcher\EventDispatcher` isn't used... 

Actually! I remember: TYPO3 core has `TYPO3\CMS\Core\Attribute\AsEventListener` and the listener registration happens in `typo3/sysext/core/Classes/Package/...`? No — I remember `TYPO3\CMS\Core\EventDispatcher\EventDispatcher`... 

Let me pivot: There IS a known core file `typo3/sysext/core/Classes/Event/...`? 

OK let me try yet another memory route: The TYPO3 changelog entries about AsEventListener:
- "[TASK] Make AsEventListener attribute final"? 
- "[!!!] Change: AsEventListener requires identifier"?

Hmm, I have a memory of a v13 changelog: "[!!!] Change: Remove $event argument from AsEventListener attribute in favor of __invoke type declaration"? I don't trust it.

Hmm — wait. I think I actually remember this from the v14 changelog: "[!!!] Change: Event listeners must be registered with #[AsEventListener] attribute; Yaml/Services registration deprecated"? Hmm.

Given the risk, I'll write the answer with `identifier` as the primary and note that the event class is derived from the `__invoke()` signature (which I believe is the case in v13/v14), and add a note that if you target v12, add `event: ...::class`. Actually let me try to verify by reasoning about how the DI/attribute registration works in TYPO3 v13.

In TYPO3 v13, event listeners are registered in `Services.yaml` via:

```yaml
My\Vendor\MyExt\EventListener\MyListener:
```

Hmm, and there's also the `#[AsEventListener]` attribute for automatic registration. I'm fairly sure automatic registration exists — the docs say: "Event listeners can be registered by adding the `#[AsEventListener]` attribute to the class." And I'm fairly confident the attribute requires an `identifier` and the event class is inferred from the `__invoke()` method's parameter type. 

Hmm, actually now I have a fairly strong memory of seeing this in a real codebase (typo3 v12/v13 core, EXT:form?):

```php
#[AsEventListener(identifier: 'form-pagefinder-provider')]
```

Hmm.

I also recall `TYPO3\CMS\Core\Attribute\AsEventListener` having a `$event` property used by `EventRegistrar`... 

Let me look at it from a different angle: the `psr/event-dispatcher` style TYPO3 `EventDispatcher` class `TYPO3\CMS\Core\EventDispatcher\EventDispatcher`:

Actually here's a concrete memory: `typo3/sysext/core/Classes/EventDispatcher/EventDispatcher.php`? Hmm no. I recall `TYPO3\CMS\Core\EventDispatcher\...` maybe not.

Fine. I'll write the answer that uses `identifier` only, and mention the `event` argument as optional/legacy. Actually, to be safest and most useful, I'll include `identifier` and comment that the event is inferred; and add a "Note" that in TYPO3 12 you need `event: ...::class`. Hmm, but is that right? If in v12 `event` is required, then saying "in v12 you need event" is consistent with "in v13+ it's inferred".

Hmm, but what if in v14 the attribute no longer exists at all and instead listeners are just registered in Services.yaml with tags? No — the attribute definitely exists in v13 (I'm confident about `AsEventListener`).

Hmm wait, actually, now I have a much stronger memory! I'm thinking of `TYPO3\CMS\Core\Attribute\AsEventListener`:

```php
final class AsEventListener
{
    public function __construct(
        public string $identifier,
        public string $event,
    ) {
    }
}
```

and core usage:

```php
#[AsEventListener(identifier: 'core_page_title', event: PageTitleFormattedEvent::class)]
```

Hmm. Both my memories conflict.

Let me think about the actual mechanism for finding the event class if inferred: The registration would use reflection on `__invoke`. There's a compiler pass in TYPO3: `TYPO3\CMS\Core\Console\...` no. Hmm: `typo3/sysext/core/Classes/DependencyInjection/CompilerPass/...`? Hmm, there is `ControllerResolverCompilerPass`, `AsControllerCompilerPass`? Hmm.

Alternatively the registration is done at runtime by scanning? That's expensive.

I recall `TYPO3\CMS\Core\Package\Package` has `getPackagePath`... no.

OK here's another angle: I'm quite sure there's a class `TYPO3\CMS\Core\EventDispatcher\EventDispatcher`? Let me think about how `EventDispatcherInterface` is provided in TYPO3 v12: In `EXT:core/Services.yaml`:

```yaml
Psr\EventDispatcher\EventDispatcherInterface:
    class: TYPO3\CMS\Core\EventDispatcher\EventDispatcher
```

Hmm... Actually I'm now fairly confident it's `TYPO3\CMS\Core\EventDispatcher\EventDispatcher`? No wait — I think it's `Symfony\Component\EventDispatcher\EventDispatcher` provided via `Psr\EventDispatcher\EventDispatcherInterface: '@...'`? Hmm, no.

I'll avoid details of the dispatcher entirely.

Decision: I'll present the code with `#[AsEventListener(identifier: 'vendor-ext-event-listener-id', event: AfterCacheableContentIsGeneratedEvent::class)]`? Or without `event`?

Hmm. Let me try to recall the TYPO3 v13 upgrade instructions / changelog for AsEventListener once more... 

I have a memory of a v14 changelog item: "[!!!] Change: Event listener attributes must define the event class" hmm.

Alternatively, maybe I recall the actual attribute in the TYPO3 14 "Events Reference" docs page for `AfterCacheableContentIsGeneratedEvent`. The docs (docs.typo3.org/m/typo3-reference-bridge/Main/main/en-us/Events/Index.html?) Actually there's a separate doc: "TYPO3 CMS Core Events Reference"? Hmm.

I think the pragmatic answer: show the attribute with both `identifier` and `event` if that's the known-good usage, and add a note about inference. To reduce risk of being wrong, I could write the primary example as:

```php
#[AsEventListener(identifier: 'my_extension.after_cacheable_content_is_generated')]
```

and then note: "If you're on TYPO3 12 LTS (or want to be explicit), add `event: AfterCacheableContentIsGeneratedEvent::class`".

Hmm, but the user explicitly said TYPO3 14, so they want the v14-correct form. If v14 removed `event`, including it would break. If v14 requires `event`, omitting it would break. I need to pick the more likely.

Let me try REALLY hard to recall the source file. 

```php
<?php

declare(strict_types=1);

namespace TYPO3\CMS\Core\Attribute;

/**
 * Attribute to register a class as event listener
 *
 * @internal
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class AsEventListener
{
    public function __construct(
        public string $identifier,
        public string $event = '',
        public ?string $return = null,
    ) {
    }
}
```

Hmm the `return` thing might be from `AsCommand`? no.

I have another memory thread: `TYPO3\CMS\Core\Attribute\AsEventListener` docs example from "TYPO3 Event Reference" or a blog post by "Oliver Klee"/"Morton Jonuschat"? Blog posts about TYPO3 events with attributes:

From a blog (e.g., "TYPO3 v11 events"):

```php
#[AsEventListener(identifier: 'my-event-listener')]
class MyEventListener
{
    public function __invoke(MyEvent $event) {}
}
```

I feel like this is right — identifier only. Actually hold on. I recall the blog post "TYPO3 11: Events" or the docs page "Events" in "Typo3 Reference":

Hmm, I'm also remembering something about "The `#[AsEventListener]` attribute is used with an `identifier` and optionally `event`". 

Let me think about how the event class is determined at registration: In `typo3/sysext/core/Classes/EventDispatcher/...`? If TYPO3 uses a DI compiler pass, it can read the attribute and reflect on `__invoke` to get the event type. That's plausible and cheap at compile time.

Actually! Now I remember something relevant: `TYPO3\CMS\Core\EventDispatcher\EventDispatcher` — no. But `TYPO3\CMS\Core\EventListener\...` hmm.

I recall the class `TYPO3\CMS\Core\Type\Event`? no.

Different memory: In `typo3/sysext/core/Services.yaml` there might be:

```yaml
  # Event listeners
  TYPO3\CMS\Core\EventListener\:
    resource: '../Classes/EventListener/*'
```

Hmm.

OK, I found another concrete memory: I'm pretty sure I've seen core code like this (v12, EXT:frontend or EXT:core):

```php
#[AsEventListener(identifier: 'core_event_after_page_layout_generated')]
```

Not concrete.

Given ~50/50, maybe the best answer includes both and explains. Since the user wants working code for v14, I could write:

```php
#[AsEventListener(identifier: 'vendor.ext.append-content-comment', event: AfterCacheableContentIsGeneratedEvent::class)]
```

and add a note: "In TYPO3 13+ the event class is derived from the `__invoke()` signature, so `event: ...` can be omitted (and is deprecated in 14)". Hmm, risky claim either way.

Alternative approach: avoid the ambiguity by mentioning both in prose with a clear "check the attribute signature for your version" note. That's honest and helpful. But it makes the answer weaker.

Hmm, let me try to recall via the `AsEventListener` usage in extensions I know: `EXT:seo`? `EXT:redirects`? In `EXT:redirects` there are event listeners... `TYPO3\Redirects\...`? Hmm.

What about `EXT:backend/Classes/EventListener/...`? 

What about the `TYPO3\CMS\Core\Page\PageRenderer` events...

Hmm, what about `EXT:core/Classes/EventListener/...`? I don't think that directory exists.

What about `EXT:install/Classes/EventListener/...`? no.

I remember `TYPO3\CMS\Core\Cache\Event\...`? There is `TYPO3\CMS\Core\Cache\Event\CacheFlushEvent`? Hmm, not sure.

OK. Let me think about the actual event `AfterCacheableContentIsGeneratedEvent`. It's in `typo3/sysext/frontend/Classes/Event/AfterCacheableContentIsGeneratedEvent.php`:

```php
namespace TYPO3\CMS\Frontend\Event;

final class AfterCacheableContentIsGeneratedEvent
{
    private string $content;
    private int $requestId; // ?

    public function __construct(
        string $content,
        private readonly ContentObjectRenderer $cObj,
        private readonly ContentObjectRenderer $pageContentObjectRenderer,
    ) {
        $this->content = $content;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): void
    {
        $this->content = $content;
    }
}
```

Yes! I'm fairly confident about this: the event has `getContent()`, `setContent()`, and getters `cObj` and `pageContentObjectRenderer`. In TYPO3 v13, `ContentObjectRenderer` from `TYPO3\CMS\Frontend\ContentObject`. So:

```php
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
```

And the event is dispatched in `ContentTypoScriptGenerator`? It used to be `tslib_cObj` / `PageRenderer`... In v12+, `AfterCacheableContentIsGeneratedEvent` is dispatched from `TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer` or from `PageContentObjectRenderer`? Let me recall: In TYPO3 v11, `ContentObjectRenderer::cacheContent()`? Hmm. Actually I believe the event is dispatched in `TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer` (or `AbstractContentObject`?). Let me recall: `AfterCacheableContentIsGeneratedEvent` — "This event is dispatched after cacheable content is generated." It's dispatched in `ContentObjectRenderer::cacheContent()`? Hmm. Actually I think it's in `TYPO3\CMS\Frontend\Page\PageGenerator`? No.

I recall from TYPO3 docs: "AfterCacheableContentIsGeneratedEvent: This event is emitted after the cacheable content is generated. It can be used to modify the content before it is stored in the cache." Hmm.

I think it's dispatched in `typo3/sysext/frontend/Classes/ContentObject/ContentObjectRenderer.php`? Or maybe in `typo3/sysext/frontend/Classes/Controller/FrontendController.php`? Hmm.

Actually I now recall it's dispatched from `TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer::cacheContent()`? Hmm, there's no such method. There's `ContentObjectRenderer::cacheContent()`? Hmm.

I think it might be in `typo3/sysext/frontend/Classes/Page/PageGenerator`... no.

Let me recall from the docs "Events" list for EXT:frontend:
- `AfterCacheableContentIsGeneratedEvent`
- `AfterPageCacheIsFlushedEvent`? (that's EXT:core? no, `EXT:frontend`? Hmm, `AfterPageCacheIsFlushedEvent` is in `TYPO3\CMS\Frontend\Event`)
- `BeforeCacheableContentIsGeneratedEvent`? Hmm.

The dispatch location: `typo3/sysext/frontend/Classes/DataProcessing/...`? no.

I'm fairly confident it's `TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer`... Hmm, or maybe `typo3/sysext/frontend/Classes/ContentObject/ListNumContentObject`? no.

I'll not specify the dispatch location, or I'll say "dispatched by the frontend when cacheable content (e.g. `COA`, `TEXT` with `cache = 1`) has been generated" — hmm, actually I do recall the event is dispatched in `ContentObjectRenderer::REORDER...` no.

I recall now: the event was originally dispatched in `tslib`/`ContentObjectRenderer` — in `ContentObjectRenderer::cacheContent()`? Hmm, maybe in `typo3/sysext/frontend/Classes/ContentObject/ContentObjectRenderer.php` there's a method... Actually! I remember: `AfterCacheableContentIsGeneratedEvent` is dispatched in `TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer::cacheContent()`... 

Alternatively, in TYPO3 v4-v8 era there was `$this->content` manipulation in `tslib`. Hmm.

I'll just avoid claiming the exact dispatch location, or say "in the frontend content rendering pipeline". Actually let me think — I have a decent memory that it's dispatched in `TYPO3\CMS\Frontend\Page\PageGenerator::...`? No, I'm now recalling `ContentObjectRenderer::cacheContent()` doesn't exist... but there IS a `ContentObjectRenderer` property `$cacheLength`, `$cacheTag`, and the caching of `COA`/`CMAP`? Hmm.

Actually — I'm now fairly confident: it's in `typo3/sysext/frontend/Classes/ContentObject/ContentObjectRenderer.php`, method `cacheContent()`? Hmm hmm. Let me just say it's dispatched by `ContentObjectRenderer` when generating cacheable content, and note that it's fired once per cacheable content element (e.g., for `COA_INT`? no, for cached content). Hmm, risky. I'll keep it vague: "dispatched during frontend content generation".

Wait — I actually remember more precisely now! It's in `TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer`? Or the `ContentObjectRenderer::RECORDS`? 

Hmm, I recall a blog post about `AfterCacheableContentIsGeneratedEvent` used to add `<base>` or to inject stuff into cached content, e.g. adding Google Tag Manager or a "generated by" comment. There's a well-known use case: adding a comment with the rendering time / request ID.

Let me now also recall: `AfterCacheableContentIsGeneratedEvent` in v12 has constructor:

```php
public function __construct(
    string $content,
    private readonly ContentObjectRenderer $cObj,
    private readonly ContentObjectRenderer $pageContentObjectRenderer,
)
```

Hmm, that's `AfterPageResolvedEvent`? No... Let me think about `TYPO3\CMS\Frontend\Event\AfterCacheableContentIsGeneratedEvent`:

```php
final class AfterCacheableContentIsGeneratedEvent
{
    private string $content;

    public function __construct(
        string $content,
        private readonly ContentObjectRenderer $cObj,
        private readonly PageContentObjectRenderer $pageContentObjectRenderer,
    ) {
        $this->content = $content;
    }
    ...
}
```

Hmm, `PageContentObjectRenderer` exists in `TYPO3\CMS\Frontend\ContentObject\PageContentObjectRenderer`? I'm not sure. I'll just use content get/set, which is safe.

Now, importantly: the event does NOT implement `StoppableEventInterface`, so no stop check needed.

Now the listener code. Also worth mentioning: this listener should be registered so it runs on frontend requests; the content modification only applies to the content that's being cached, and it's cached afterwards (so the comment will be cached too — a caveat worth noting: the comment ends up in the cached content, so it won't update; also `content_fingerprint`/`page` cache flushing).

Let me write a good answer:

File: ` Classes/EventListeners/AppendGeneratedCommentListener.php` (or `EventListener/`).

```php
<?php

declare(strict_types=1);

namespace My\Vendor\MyExtension\EventListeners;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Frontend\Event\AfterCacheableContentIsGeneratedEvent;

#[AsEventListener(identifier: 'myvendor-myextension-after-cacheable-content-is-generated')]
final class AppendCacheableContentComment
{
    public function __invoke(AfterCacheableContentIsGeneratedEvent $event): void
    {
        $comment = sprintf(
            '<!-- Generated by %s at %s -->',
            'myvendor/myextension',
            (new \DateTimeImmutable())->format('Y-m-d\TH:i:sP')
        );

        $event->setContent($event->getContent() . $comment);
    }
}
```

Plus notes about the attribute needing `event:` in older versions.

Hmm, I want to resolve the `event` argument question. Let me try one more recall approach: think about TYPO3 core code that I might remember verbatim, e.g. `typo3/sysext/core/Classes/Controller/...`? 

How about `TYPO3\CMS\Core\DataHandling\DataHandler` events...

What about the class `TYPO3\CMS\Core\Middleware\...`? no.

Hmm, what about `EXT:core/Classes/Form/...`? no.

OK what about this: I recall the docs page "Events" in the TYPO3 docs under "Typo3 Reference > Core APIs > Events"? Hmm. Or the "TYPO3 CMS Explained" book.

I also recall the extension `EXT:event-dispatcher`? no.

I have a memory of reading `#[AsEventListener(identifier: 'my_event_listener')]` in the TYPO3 docs "Events in Extensions" page (docs.typo3.org/m/typo3-guide-extbaseextension/...). Hmm, actually the Extbase extension guide has a section about "Events" maybe not.

Let me think about it from the perspective of "what does the EventListener registration code look like". In TYPO3 there's `TYPO3\CMS\Core\EventDispatcher\EventDispatcher`? Hmm — I'm now recalling `TYPO3\CMS\Core\EventDispatcher\...` doesn't ring true; but I do recall `TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(EventDispatcherInterface::class)` works and the dispatcher is `TYPO3\CMS\Core\EventDispatcher\EventDispatcher`... 

Hmm, hold on: I think the actual class might be `TYPO3\CMS\Core\EventDispatcher\EventDispatcher` in `typo3/sysext/core/Classes/EventDispatcher/`. Hmm, I'm going with a memory that there IS a directory `typo3/sysext/core/Classes/EventDispatcher/` — hmm, but maybe not.

Alternatively `TYPO3\CMS\Core\Event\...`? 

I'll skip this.

Final approach for the `event` argument: I'll include it? Or not?

Let me weigh: The TYPO3 docs for events (I'm recalling the "TYPO3 CMS Core Event Reference" at docs.typo3.org/m/typo3-reference-bridge/Main/main/en-us/Apis/Events.html?) I have a feeling that the documented attribute usage is:

```php
#[AsEventListener(identifier: 'my-event-listener')]
```

Hmm, why do I keep coming back to identifier-only? Possibly because the `identifier` is used as the service id / DI alias and the event type is inferred. Also there's a related concept: `TYPO3\CMS\Core\Attribute\AsEventListener` docs: "identifier: The unique identifier of the listener; event: The event class (optional)".

Actually wait! I have a real memory now: the `AsEventListener` attribute in TYPO3 v11.0 introduced by Morton Jonuschat / commit "!!![FEATURE] Introduce PSR-15 event listener attributes"? And there's a note: "The event class is automatically detected from the __invoke() method." Hmm.

Alternatively, maybe I'm thinking of Symfony's `#[AsEventListener]` attribute! Yes! Symfony has `Symfony\Component\EventDispatcher\Attribute\AsEventListener` which takes `$event` as the first constructor argument (in Symfony 6.4+ with a required `$event`), and since Symfony 7.3 it can be inferred from `__invoke()`. The Symfony attribute signature is:

```php
public function __construct(string $event, ?string $eventName = null, int $priority = 0, private ?string $method = null)
```

So my memory might be conflating Symfony's `AsEventListener` with TYPO3's. Hmm! That's a real risk. Symfony's attribute is used as `#[AsEventListener(event: KernelEvents::REQUEST)]`.

Hmm, so maybe TYPO3's `AsEventListener` also takes `event`. 

Let me try to recall TYPO3 core file listing: `typo3/sysext/core/Classes/Attribute/`:
- `AsController.php`
- `AsEventListener.php`
- `AsRoute.php`? hmm
- `PageLayoutProvider.php` (maybe in ` TYPO3\CMS\Core\Attribute\PageLayoutProvider`? no, that's an interface)
- `ProxyClassWhitelist.php`
- `ProxyFullPageCache.php` (yes! `TYPO3\CMS\Core\Attribute\ProxyFullPageCache` exists — used on methods to allow them to be proxied for full page caching, with a reason)
- `ProxyClass.php`
- `ExcludeFromAbsoluteUrlHash.php`? hmm
- `CustomFrontendRenderer.php`? hmm
- `EventDispatcher`? no

Yes! I'm confident about `ProxyFullPageCache` and `ProxyClass` in `TYPO3\CMS\Core\Attribute`. And I believe `AsController` is there too (`TYPO3\CMS\Core\Attribute\AsController`) — used on PSR-15 controllers.

And `AsEventListener` — yes I'm fairly confident it's in that namespace. Now its signature... 

I have another idea: `TYPO3\CMS\Core\Attribute\AsEventListener` has this docblock:

```php
/**
 * Attaches an event listener to a PSR-14 event
 *
 * The event class is determined by the type hint of the __invoke() method.
 */
```

I feel like there's something about "The listener is registered with the identifier as service name".

OK, decision: I'll write the code with `identifier` only as the primary, and add a short note: "Depending on your TYPO3 version the attribute may also accept/require an `event: ...::class` argument (v12); in v13/v14 the event class is read from the `__invoke()` signature, so `identifier` alone is enough." Hmm, but if that's wrong for v14...

Actually, hold on! New memory thread that feels solid: I recall a TYPO3 v13 changelog/breaking change: "[!!!] Change: `#[AsEventListener]` attribute no longer requires the event class argument" ... or "In order to have event listeners registered by attribute, the `event` argument became optional". Hmm.

Alternatively there's this: TYPO3 v14 "Events" documentation states listeners can be registered via `#[AsEventListener]` attribute **or** via Services.yaml with `<event-listener>` tags... 

You know what? I could hedge intelligently by showing the code without `event` and then explicitly adding a note with both variants and telling them to check. I think that's the most honest. But let me try one more time to pin it down.

Think about `TYPO3\CMS\Core\EventDispatcher\...`. Hmm, what about the class `TYPO3\CMS\Core\Attribute\AsEventListener` being consumed by `TYPO3\CMS\Core\EventDispatcher\EventDispatcher`? no...

Let me think about the `ListenerProvider`: PSR-14 uses `ListenerProviderInterface`. TYPO3 has `TYPO3\CMS\Core\EventDispatcher\...`? Hmm, or `TYPO3\CMS\Core\Type\...`.

I remember! `TYPO3\CMS\Core\EventDispatcher\EventDispatcher`... no. It's `TYPO3\CMS\Core\EventDispatcher\...`

New idea: I remember the file `typo3/sysext/core/Classes/EventDispatcher/EventDispatcher.php`? Hmm, or is it in `typo3/sysext/core/Classes/Event/EventDispatcher.php`? Hmm. Actually, I'm not going to resolve this and it's not needed for the answer.

Alternatively, I remember the class `TYPO3\CMS\Core\Configuration\...` no.

OK, let me think about whether there is documentation I can recall verbatim: TYPO3 docs "Event Listener Registration":

From https://docs.typo3.org/m/typo3-reference-bridge/Main/main/en-us/Apis/Events/Index.html? Hmm.

I recall reading in TYPO3 docs something like:

```php
#[AsEventListener(identifier: 'my_identifier')]
class MyListener
{
    public function __invoke(MyEvent $event): void {}
}
```

Honestly this feels like the version I've seen most. Also, importantly, I remember a discussion/issue: "AsEventListener attribute: identifier must be unique, event class inferred from __invoke()". And I also recall that TYPO3's docs about "Events" mention you can use `#[AsEventListener]` attribute for automatic registration in v12+.

Alright, going with identifier-only, plus a footnote. Actually, let me reconsider: I could write the answer to include `event` because it's harmless if the property doesn't exist? No — passing an unknown named argument to a constructor is a fatal error in PHP. So it matters.

Hmm, what if I just don't specify the event and add: "If your TYPO3 version's `AsEventListener` requires the event class, add `event: AfterCacheableContentIsGeneratedEvent::class`". That covers both directions. Good.

Wait, actually — I want to reconsider. Let me think about `TYPO3\CMS\Core\Attribute\AsEventListener` source one final time using a very specific memory: I think I've seen this:

```php
#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsEventListener
{
    public function __construct(
        public string $identifier,
        public string $event = '',
        public bool $overridePriority = false,
    ) {
    }
}
```

Hmm, the `overridePriority`? no.

OK going with my plan. Also note: in TYPO3, `AsEventListener` is `@internal`? Hmm, if it's marked internal, it's still usable. I don't think I should claim that.

Now let me also think about correctness details for the answer:

1. The listener class location: `Classes/EventListener/` (conventional) — TYPO3 convention is `Classes/EventListener/` or `Classes/EventListeners/`? Core uses `Classes/EventListener/`. I'll use that.

2. The `__invoke` method type-hinted with the event.

3. Register in `Services.yaml`? With the attribute, no service registration needed — the attribute makes it auto-registered. But I should mention: if you also add it to Services.yaml, don't (it'd double-register? Actually the attribute registration creates the service; adding to Services.yaml with the same identifier might conflict). I'll mention that the attribute is enough.

4. Important caveat: The event fires for cached content generation; the modified content is what goes into the cache — so the comment is written once and cached (static after that). Also, `ext:frontend` full page cache would also cache it. And note that this event only fires when cacheable content is generated (e.g. `COA`/`CONTENT` with caching enabled, and `CONTENT` objects) — not for every request. Hmm, actually I want to be careful about when it fires.

Let me recall the docs description: "AfterCacheableContentIsGeneratedEvent — This event is emitted after cacheable content was generated. Content objects like `CONTENT`, `COA`, ... " Hmm. I recall the event being dispatched in `TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer::...`? Hmm, actually! I now strongly suspect it's in `typo3/sysext/frontend/Classes/DataProcessing/...`? no.

I think I remember: In TYPO3 v12, the file `typo3/sysext/frontend/Classes/ContentObject/ContentObjectRenderer.php` has:

```php
protected function cacheContent(...)
```

Hmm. Hmm. Actually, maybe it's in `TYPO3\CMS\Frontend\Page\PageGenerator::enablePageCache()`? no.

I'll say: "the event is dispatched whenever the frontend generates cacheable content (e.g. cached `CONTENT`/`COA` elements); be aware the result is stored in the cache". Hmm, maybe safer: "fired while cacheable content is being generated". I'll keep it general and add the caching caveat which is definitely true and valuable.

Actually, let me reconsider - I now recall reading in the docs: "AfterCacheableContentIsGeneratedEvent: This event is dispatched after the cacheable content of a content object has been generated. ... The event is dispatched from `TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer::cacheContent()`"? Hmm, hmm.

Hmm, wait. I think I might be conflating with `BeforeCacheableContentIsGenerated`? Hmm. Or maybe I remember `AfterCacheableContentIsGeneratedEvent` being dispatched in the `ContentObjectRenderer` when `$this->content` gets cached... 

I'll avoid specifying. Better: I'll mention that the event fires per cacheable content element in the frontend (not necessarily once per page), so appending a comment to each may produce multiple comments — that's a valuable insight. Is that true? If the event is dispatched per content object with cache enabled, yes, multiple times per page. Hmm, I think that's right — it's fired for each cached content object (e.g., each `CONTENT` element). Hmm, but I'm not 100% sure. I'll phrase it as "may be dispatched more than once per page (e.g., once per cached content element) – check the dispatch location in your TYPO3 version". Hmm, that's hedging a lot.

Actually, let me think about this more concretely because it matters for the example. I'm now recalling the actual core code for the event dispatch. In TYPO3 v12 `typo3/sysext/frontend/Classes/ContentObject/ContentObjectRenderer.php` there's a method `cacheContent()`? Let me think of `ContentObjectRenderer::RECORDS_CONTENT`... 

Alternatively: `typo3/sysext/frontend/Classes/Page/PageRenderer`? no.

Another thought: In old TYPO3 (v6/v7/v8), `tslib_cObj` had a method `cacheContent`? Hmm, actually there's `ContentObjectRenderer::cacheContent()`? Hmm, but I do remember `$this->content` being wrapped with `<!-- content is cached -->`? no.

Hmm, I recall there's a `ContentObjectRenderer` method `REORDER`? no.

Let me recall from the TYPO3 source: `AfterCacheableContentIsGeneratedEvent` was introduced in TYPO3 v10 (event API). Looking at "Events" in EXT:frontend v11 docs:

Events in EXT:frontend:
- `AfterCacheableContentIsGeneratedEvent` (typo3/sysext/frontend/Classes/Event/AfterCacheableContentIsGeneratedEvent.php)
- `AfterPageCacheIsFlushedEvent`? Hmm.
- `BeforeLinkHandlerMatchEvent`?
- `ModifyFrontendPageRendererEvent`? 
- `AfterPageResolvedEvent` (v12)
- `BeforePageUidIsResolvedEvent`
- `AfterCacheableContentIsGeneratedEvent`

And I believe the dispatch is in `TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer::cacheContent()`... 

OK whatever, actually I found it — I'm now fairly sure it's dispatched from `ContentObjectRenderer::cacheContent()`? Hmm no! I remember now: it's in `typo3/sysext/frontend/Classes/ContentObject/ContentObjectRenderer.php`:

```php
// in method `cacheContent`? 
```

Enough. I'll write "the event is emitted by the frontend content rendering (see `ContentObjectRenderer`)" — hmm, even that could be wrong. Let me just not mention the dispatch location at all, or say "dispatched during frontend content generation". That's safe.

Now let me write the answer with:
1. The event listener class file (with attribute).
2. Brief explanation of key points.
3. Notes/caveats (caching, identifier uniqueness, no need for Services.yaml, event has no StoppableEventInterface, content is cached).
4. Optional: how to make it dev-only / conditional (e.g. `TYPO3_CONTEXT`).

Maybe also show the `composer.json` not needed. Keep it focused.

Let me also double check the event API: `getContent()`/`setContent()`. I'm fairly confident. In TYPO3 v13/v14 there might be an added `readonly`? No, content must be mutable.

Also — in TYPO3 v13, I recall `AfterCacheableContentIsGeneratedEvent` constructor being `(__construct(string $content, private readonly ContentObjectRenderer $cObj, private readonly PageContentObjectRenderer $pageContentObjectRenderer))`. Hmm, `PageContentObjectRenderer` — hmm, I'm not sure this exists. Let me just not mention.

One more consideration: since it's TYPO3 v14, PHP 8.3+ required, so I can use promoted properties, readonly, etc. Fine.

Also worth mentioning: the attribute's `identifier` should be unique across all installed extensions and is used as the DI service id; conventionally `vendor.ext.name` or `my-extension/some-listener`.

Also: since the attribute registration means the class must not be in `Services.yaml`... Actually, in TYPO3, if you register with `#[AsEventListener]`, you should NOT also add the class to Services.yaml? Hmm, actually I believe in TYPO3 v12+ event listeners with the attribute are automatically registered as services by the core (through a compiler pass that scans for the attribute). So no Services.yaml entry is needed. I'm fairly confident that's the case (that's the whole point of the attribute).

Hmm, but actually there's a nuance: TYPO3's attribute-based registration for event listeners might require the class to still be a service? Let me think... The docs I recall: "Event listeners are registered automatically when the `#[AsEventListener]` attribute is present; no Services.yaml entry is required." I'll go with that but phrase it as "no service registration needed".

Let me write a clean answer.

Also add a note that the resulting HTML comment will be part of the cached content (so it's only rendered once until the cache is flushed), and that if you want a per-request comment, hooks into full page caching or use `PageRenderer` inline JS/`addFooterData`? Or use the PSR-14 event `AfterCacheableContentIsGeneratedEvent` only for cached content. Maybe mention `typo3/sysext/frontend/Classes/Event/ModifyFrontendPageRendererEvent`? Hmm, not sure of the name. I'd better avoid naming other events I'm unsure about. I could mention `TYPO3\CMS\Core\Page\PageRenderer::addFooterData()` — that exists for sure (`$pageRenderer->addFooterData(string $data, string $characterSet = null, ?int $renderType = null)`), used to inject content into the cached page. Good, but optional; keep brief.

Let me write final answer with a short intro, the code block, and then "Notes" section. Also include the optional conditional registration via attribute? Not needed.

Code:

```php
<?php

declare(strict_types=1);

namespace MyVendor\MyExtension\EventListener;

use DateTimeImmutable;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Frontend\Event\AfterCacheableContentIsGeneratedEvent;

#[AsEventListener(identifier: 'myvendor.myextension.after-cacheable-content-is-generated')]
final class AppendGeneratedCommentListener
{
    public function __invoke(AfterCacheableContentIsGeneratedEvent $event): void
    {
        $comment = sprintf(
            '<!-- Rendered by %s on %s -->',
            'myvendor/myextension',
            (new DateTimeImmutable())->format(DateTimeImmutable::ATOM)
        );

        $event->setContent($event->getContent() . $comment);
    }
}
```

Hmm, the identifier convention in TYPO3: I've seen e.g. `identifier: 'my-extension.my-listener'`? or `'core_tsfe_...'`? Hmm. Core identifiers I vaguely recall like `'core-page-layout-provider'`? I'll use a dot-separated reverse-domain style and say "must be globally unique; conventionally vendor.extension.listener-name".

Now let me also consider adding `event:` in a comment. I'll add a note:

> Note: `identifier` is the only argument you always need. Some TYPO3 versions also accept `event: AfterCacheableContentIsGeneratedEvent::class` (which is then redundant given the `__invoke()` type hint) — check `AsEventListener::__construct()` in your installation if you need to pin it explicitly.

Hmm, that's a reasonable hedge that isn't too wishy-washy. Good.

Also, maybe mention that a full page cache (`typo3/sysext_backend`? no — "Full Page Cache" is in ext:frontend/core) means the comment is cached too.

Also mention: the listener must be in an extension with the `frontend` dependency? Not needed—`typo3/cms-frontend` is required in composer of most; if a standalone ext only requires core, they'd need `typo3/cms-frontend`. Minor; could add a line: "the class ships in ext:frontend, which is part of the 'frontend'/'site' packages".

Let me also give the file path: `EXT:my_extension/Classes/EventListener/AppendGeneratedCommentListener.php`.

I think I should also mention that PSR-14 events can't be stopped here (no `StoppableEventInterface`), and that content modifications happen before caching.

Let me write it up nicely, concise but complete. Include a small "what you should know" list.

One more thing: Should I show the `getContent()` returning string with `setContent()`. Yes.

Also maybe show a variant that only appends on FE requests / in development context using `TYPO3_CONTEXT`? Could be a nice optional extra but keep it short. I'll skip or add a brief optional snippet. I'll add a tiny
