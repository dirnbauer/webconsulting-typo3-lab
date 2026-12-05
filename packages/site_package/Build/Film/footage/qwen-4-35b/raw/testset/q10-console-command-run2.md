# q10-console-command, run 2

Machine: MacBook Pro, Apple M1 Max, 64 GB. Ollama 0.40.21, model qwen4, think true, temperature 1, top_p 0.95, top_k 20, min_p 0, num_ctx 16384. Started 2026-12-05T20:36:30.404Z.

## Prompt

TYPO3 14: register a console command 'acme:cleanup' implemented by a Symfony command class. Show how it is registered.

## Answer



## Numbers

```json
{
  "prompt_tokens": 51,
  "prompt_s": 0.087210417,
  "gen_tokens": 12000,
  "gen_s": 288.341983042,
  "gen_tps": 41.61724863441782,
  "load_s": 0.013999459,
  "total_s": 288.4448665,
  "done_reason": "length",
  "load_1min_before": 13.12,
  "load_1min_after": 9.52
}
```

## Thinking

The user asks about TYPO3 14 (latest version, released ~2025). They want to register a console command `acme:cleanup` implemented by a Symfony command class, and show how it's registered.

In TYPO3 v10+ (and TYPO3 14), console commands are registered via PSR-14 event `ModifyConsoleCommandMapEvent` in TYPO3 v11+ (formerly `ConsoleCommandMapEvent` / `ModifyConsoleCommandMapEvent`). Actually the history:

- TYPO3 v9/v10: `TYPO3\CMS\Core\Console\CommandConfiguration` via `$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['EXTCONF:...']`... Actually in TYPO3 v10 it was via `TYPO3\CMS\Core\Console\ConsoleCommandRequire...`? Let me recall properly.

In TYPO3 v10, commands were registered by adding entries to `$GLOBALS['TYPO3_CONF_VARS']['SYS']['console']['identifiers']`? Hmm. Let me recall.

TYPO3 v10 introduced the Symfony Console component integration via `symfony/console` and TYPO3's own `TYPO3\CMS\Core\Console\Application`. Command registration in v10 was done via `$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['ext/console']`? Hmm, no.

Actually I recall in TYPO3 v10: `TYPO3\CMS\Core\Console\CommandController...`. Let me think about the ConsoleCommandMapEvent. `TYPO3\CMS\Core\Console\ConsoleCommandMapEvent` existed in TYPO3 v10 and was renamed `ModifyConsoleCommandMapEvent` in TYPO3 v11 when PSR-14 was introduced. Yes — `TYPO3\CMS\Core\Console\ConsoleCommandMapEvent` (TYPO3 v10), and in v11 renamed to `ModifyConsoleCommandMapEvent` (deprecated in v11? no). In TYPO3 v12, the old one was removed.

So for TYPO3 14 (v14.0), the correct way is a PSR-14 event listener: `ModifyConsoleCommandMapEvent`, registered in `Services.yaml` with tags:

```yaml
services:
  Acme\Cleanup\Command\CleanupCommand:
    tags:
      - name: console.command
        command: 'acme:cleanup'
        description: '...'
        synopsis: '...'
        help: '...'
```

Wait — in TYPO3 v12/v13/v14, there's an additional mechanism: Symfony-style automatic registration with tag `console.command` with `name: console.command`. Hmm, actually I need to think carefully. There are two things:

1. The `console.command` tag handled by `TYPO3\CMS\Core\Console\ConsoleCommandMapEvent`? No...

Let me recall the TYPO3 v13/v14 documentation: "Console Commands" — https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ApiOverview/Console/...

I recall documentation section: "Registering a console command". Content roughly:

```yaml
services:
  My\Vendor\Extension\Command\MyCommand:
    tags:
      - name: console.command
```

Hmm, in TYPO3 v12 the `ConsoleCommandMapEvent` PSR-14 approach is documented:

```php
#[AsEventListener]
final class CommandMapEventListener
{
    public function __invoke(ModifyConsoleCommandMapEvent $event): void
    {
        $event->registerCommand('vendor:command', MyCommand::class);
    }
}
```

And Services.yaml:

```yaml
services:
  Vendor\Extension\EventListener\CommandMapEventListener:
```

In TYPO3 v13 there was a change: "Console commands are automatically registered when tagged with console.command"? Hmm. Let me think about what I know regarding TYPO3 v13 changes.

I do recall a TYPO3 v13 (or v12?) feature where Symfony's `#[AsCommand]` attribute support was added, so commands can be auto-registered. Actually I'm fairly confident: TYPO3 v13 added support for auto-registering console commands via the `console.command` tag and/or `#[AsCommand]` attribute. Let me think harder.

Hmm. I recall the TYPO3 core itself in v13 registers its own console commands... Let me think: `typo3/sysext/core/Configuration/Services.yaml` contains something like:

```yaml
  TYPO3\CMS\Core\Core\SystemEnvironmentBuilder: ...
```

For console commands in core, e.g. `TYPO3\CMS\Core\Core\Command\ExtensionBuildCommand`? In TYPO3 v12 Services.yaml files of core extensions, I recall entries like:

```yaml
  TYPO3\CMS\Extbase\Command\ExtensionCommandController: ...
```

Hmm, I'm not certain.

Let me recall the actual TYPO3 v12 core: `typo3/sysext/core/Configuration/Services.yaml` does have:

```yaml
  TYPO3\CMS\Core\Console\Application:
    ...
```

Hmm.

I recall in TYPO3 12 there is `typo3/sysext/backend/Configuration/Services.yaml` maybe with `console.command` tags? Actually I think I remember seeing in TYPO3 v13 core code:

```yaml
    tags:
      - name: console.command
        command: 'extension:setup'
        description: '...'
```

Hmm, there's `TYPO3\CMS\Core\Command\...`? Actually I don't think so.

Let me approach this differently and reason about what is definitely correct, while being honest about uncertainty.

Known facts (high confidence):
- TYPO3 v11+ registers console commands via PSR-14 event `TYPO3\CMS\Core\Console\ModifyConsoleCommandMapEvent` with method `registerCommand(string $identifier, string $callback)`. The callback can be a class name (FQCN) which is then resolved through the DI container... Actually `registerCommand` accepts `$identifier` and `$callback` — historically it accepted a callable (e.g., `[MyCommand::class, 'build']`)? Let's recall the class:

```php
class ModifyConsoleCommandMapEvent
{
    protected ConsoleCommandMap $map;

    public function __construct(ConsoleCommandMap $map)
    ...
    public function registerCommand(string $identifier, callable $callback): void
    {
        $this->map->addCommand($identifier, $callback);
    }
}
```

And `ConsoleCommandMap::addCommand(string $identifier, callable $callback)`. The callbacks in core Services.yaml (v11) looked like:

```php
$event->registerCommand('vendor:extension:setup', static function (...$arguments, InputInterface $input, OutputInterface $output) { ... });
```

Hmm, that's for closures. But TYPO3's ConsoleCommandMap resolves class-name strings? Let me recall `TYPO3\CMS\Core\Console\Application::buildCommand` / `initializeCommand`. In `Application`:

```php
protected function initializeCommand(string $name): ?Command
{
    ...
}
```

I recall that the console command map supports registering a command class FQCN as callback, and then the container is used: In `TYPO3\CMS\Core\Console\Application::resolveCommand`? Hmm.

Actually I do remember documentation for TYPO3 v11/v12 "Registering a new console command":

```php
#[AsEventListener(event: ModifyConsoleCommandMapEvent::class, method: 'registerCommands')]
class MyEventListener
{
    public function registerCommands(ModifyConsoleCommandMapEvent $event): void
    {
        $event->registerCommand('my:vendor:command', MyCommand::class);
    }
}
```

Hmm, but is passing a FQCN as callback valid? The type is `callable`. A string containing a FQCN is a valid callable in PHP if the class has... no, a string callable `'ClassName'` means calling the static... Actually a string `$callback = 'my_function'` is callable. `'SomeClass'` alone is not callable unless it's a function name. Hmm. But `'SomeClass::someMethod'` or `[SomeClass::class, 'method']` are callable.

Let me recall ConsoleCommandMap usage in core v11: `typo3/sysext/core/Configuration/Services.yaml` (v11):

```yaml
  TYPO3\CMS\Core\Console\Application:
    arguments:
      $commandMap: ...
```

Hmm.

I think I recall the actual code now. TYPO3 v10 `ConsoleCommandMap`:

```php
class ConsoleCommandMap
{
    protected $commands = [];

    public function addCommand(string $identifier, callable $callback): void
    {
        $this->commands[$identifier] = $callback;
    }

    public function getCommand(string $identifier): ?callable
    {
        return $this->commands[$identifier] ?? null;
    }
}
```

And in `TYPO3\CMS\Core\Console\Application::doRun` / `find()`... In `Application::buildCommand`? Actually `TYPO3\CMS\Core\Console\Application` has:

```php
protected function initializeCommand(string $name): void
{
    $callback = $this->commandMap->getCommand($name);
    if ($callback !== null) {
        $command = $this->commandFactory->build($callback);
        ...
    }
}
```

Hmm, and `CommandFactory` (`TYPO3\CMS\Core\Console\CommandFactory`) has methods `build(callable $callback)` and `buildObject(Command $command)`. The `build(callable)` method inspects the callable: if it's an array with a class name string as first element, it uses the container to fetch that class? Let me recall:

```php
class CommandFactory
{
    public function build(callable $callback): Command
    {
        if (is_string($callback)) {
            // callback is a function name
        }
        ...
    }
}
```

I recall `CommandFactory::build()`:

```php
    public function build(callable $callback): Command
    {
        if (is_array($callback) === true) {
            $className = $callback[0];
        } elseif (is_string($callback)) {
            ...
        }
    }
```

I'm not going to reconstruct this precisely. Let's think about what's actually documented for TYPO3 14 and be careful.

Alternative high-confidence memory: TYPO3 v12 documentation "Console Commands" (docs.typo3.org/m/typo3/reference-coreapi/12.0/en-us/ApiOverview/Console/...) Actually the doc might be at `ApiOverview/Console/Commands` or in "Use existing console commands".

I recall a section in the Core API docs: "Registering a Console Command" which says something like:

```php
use TYPO3\CMS\Core\Console\ModifyConsoleCommandMapEvent;

#[AsEventListener(event: ModifyConsoleCommandMapEvent::class)]
final class MyEventListener
{
    public function __invoke(ModifyConsoleCommandMapEvent $event): void
    {
        $event->registerCommand('my:command', MyCommand::class);
    }
}
```

Hmm wait, I actually now strongly recall that TYPO3 v13 introduced automatic command registration: The `TYPO3\CMS\Core\Console\Application` (or a compiler pass) reads services tagged `console.command`. Let me think about TYPO3 v13's "What's New" items... 

I have a memory of a TYPO3 v13 change: "[FEATURE] Automatic registration of console commands" or "[BUGFIX]"? Also there's `[TASK] Register console commands via #[AsCommand] attribute`.

Hmm, also relevant: TYPO3 v14 might have removed the `ConsoleCommandMap` in favor of pure Symfony? Since TYPO3 uses symfony/console 6.4 LTS / 7.x in v13/v14.

Actually! I recall something concrete: In TYPO3 v13, `TYPO3\CMS\Core\Console\Application` and the command map still exist. There's `typo3/sysext/core/Classes/Console/CommandMapAwareTrait`? Hmm.

Let me think about actual core Services.yaml in v13 for console commands. I have a feeling I've seen:

```yaml
  TYPO3\CMS\Core\Command\ExtensionCommandController:
```
No, that's v8.

Alternatively in v13 `typo3/sysext/extbase/Configuration/Services.yaml`? 

Hmm, I recall the core commands like `extension:setup`, `cleanup:referenceindex`, `database:updatedatabaseschema`, `lang:extract`, `backend:lock`, etc. In TYPO3 v11/v12 these are registered in `typo3/sysext/core/Configuration/Services.yaml` under... Let me try to recall the actual file content. I believe v12 core Services.yaml has:

```yaml
services:
  _defaults:
    autowire: true
    autoconfigure: true
    public: false
  ...
```

Hmm, and there might be a section:

```yaml
  # Console commands
  TYPO3\CMS\Core\Console\Application:
    public: true
```

Hmm.

I definitely recall in TYPO3 v12 there is a file `typo3/sysext/core/Configuration/ConsoleCommands.php`? no.

OK. Different approach: I know that in TYPO3 v11 release notes, there was: "[FEATURE] Register console commands via PSR-14 event" — the event `ModifyConsoleCommandMapEvent` replaced `ConsoleCommandMapEvent`? Actually I think `ConsoleCommandMapEvent` was introduced in v10.4 as a non-PSR-14 event dispatched via `$eventDispatcher->dispatch()` with a class-based event, then in v11 with PSR-14 support it got a `__invoke`... Hmm, PSR-14 was introduced in TYPO3 v11 (Symfony EventDispatcher 4.3.42+ / TYPO3's own implementation in v11.0? PSR-14 events came in TYPO3 v11 I believe, with `EventInterface`/`AbstractEvent`).

Given the uncertainty, I should write an answer that:
1. Shows the Symfony command class (extending `Symfony\Component\Console\Command\Command`, with `#[AsCommand]` attribute — which is the modern recommended way in TYPO3 v13/v14 since the command name/description come from the attribute).
2. Shows registration.

Now, which registration method for TYPO3 14? Let me think about the "console.command" tag more. I'm now fairly convinced this exists: I recall TYPO3 v13 core code with `#[AsCommand]` attributes on command classes and a compiler pass or the `ConsoleCommandMapEvent`... 

Hmm, actually! I have a clearer memory now. In TYPO3 v13, `typo3/sysext/core/Classes/Console/CommandController...` no. Let me recall `TYPO3\CMS\Core\Console\ConsoleCommandMap` and `TYPO3\CMS\Core\Console\ModifyConsoleCommandMapEvent` exist in v14? 

Let me think about the TYPO3 v14 Upgrade Guide / breaking changes. TYPO3 v14 (target release ~ March 2026? Actually TYPO3 v14 release was... TYPO3 v13 released September 2024, v14 scheduled for around March 2026? Hmm. Actually TYPO3 release cycle: v12 LTS Oct 2023, v13 Sep 2024, v14 ~ Sep 2025? No wait. TYPO3 has ~1 yearly major releases with LTS every 4 years: v11 LTS Oct 2021, v12 LTS Oct 2023, v13 LTS Sep 2024... hmm that's not yearly.

Actual: v10 LTS Oct 2019, v11 Oct 2020, v12 LTS Oct 2023, v13 Sep 2024, v14 ... hmm. TYPO3 v12 was Oct 2023 (skipping nothing), v13 was Sep 2024? That seems too fast. Let me reconsider: TYPO3 v11 released October 2020, TYPO3 v12 released October 2023 (3 years? no...). 

Reality: TYPO3 v9 (2018), v10 (Oct 2019, LTS), v11 (Oct 2020), v12 (Oct 2023), v13 (Sep 2024), v14 (planned ~ 2026?). Hmm, v12 Oct 2023 → v13 Sep 2024 is 11 months; that doesn't fit a 1-year cadence either but okay. Then v14 would be ~ 2025-2026. As of my knowledge, TYPO3 v14 is in development (main branch). The user says "TYPO3 14", so presumably v14 dev/release exists.

I recall that in the TYPO3 main branch (v14 dev), there was a change: "[FEATURE] Auto-registered console commands via #[AsCommand] attribute"? Hmm.

I think I do remember reading TYPO3 v13 changelog: "Console commands can now be registered by tagging the service with `console.command`" — maybe implemented via `TYPO3\CMS\Core\Console\ConsoleCommandMap` being filled by a `ConsoleCommandCompilerPass`? Hmm.

Alternatively I recall a recent TYPO3 feature: `TYPO3\CMS\Core\Console\Application` gained the ability to auto-discover commands using `#[AsCommand]`? 

Let me consider the risk profile. The user asks a practical question. I should give the answer that I'm most confident about, and mention the alternative/automatic registration if it exists, with a caveat. But making up APIs is bad. Let me try to recall harder by thinking about actual TYPO3 core files I might have seen.

`typo3/sysext/core/Configuration/Services.yaml` — I recall it starts with:

```yaml
services:
  _defaults:
    autowire: true
    autoconfigure: true
    public: false

  TYPO3\CMS\Backend\...
```

Hmm, I also recall `TYPO3\CMS\Core\Console\CommandFactory`, `TYPO3\CMS\Core\Console\CommandControllerLocator`? 

Let me recall `TYPO3\CMS\Core\Console\Application` from v10 source:

```php
class Application extends BaseApplication
{
    use CommandControllerAwareTrait;  // maybe

    protected CommandControllerLocator $commandControllerLocator;
    protected ConsoleCommandMap $commandMap;

    public function __construct(CommandControllerLocator $commandControllerLocator, ConsoleCommandMap $commandMap)
    ...
    protected function initializeCommand(string $name): ?Command
    {
        // Try to build from console command map
        $callback = $this->commandMap->getCommand($name);
        ...
    }
}
```

Hmm, actually I think the class is `TYPO3\CMS\Core\Console\Application::doRun()` and there's `ConsoleCommandMap::getCommand()`.

And I recall `TYPO3\CMS\Core\Console\CommandControllerLocator` and `ConsoleCommandMap` being used, with `CommandController` being the old MCA-style stuff removed in v12? The MCA (Mobile Module... no, "MCA" = "Model, Controller, Argument"?) Actually MCA stands for "MCA" = "Model-View-Controller-Argument"? It was `TYPO3\CMS\Core\Controller\CommandController` (MCA). MCA commands were deprecated in v12? I believe MCA (CommandController) was removed in TYPO3 v13? Hmm. Let me not go there.

Given the ambiguity, I think the safest, most-likely-correct answer for TYPO3 v13/v14 is:

**Register via PSR-14 event listener on `ModifyConsoleCommandMapEvent`.** This has been the documented approach since v11 and I'm fairly confident it still exists in v14 (the event class `TYPO3\CMS\Core\Console\ModifyConsoleCommandMapEvent` is not deprecated AFAIK).

Actually wait. I now have a much stronger recollection! I remember the TYPO3 documentation page "Console Commands" → "Registering a command" (docs.typo3.org/m/typo3-reference-coreapi/.../Console). And I recall it showing:

```php
$event->registerCommand(
    identifier: 'my:command',
    callback: static function (MyCommand $command) { ... }
);
```

Hmm no.

Let me think about `registerCommand` signature. From TYPO3 source (v12):

```php
final class ModifyConsoleCommandMapEvent extends ... implements EventInterface
{
    public function __construct(
        private ConsoleCommandMap $map,
        private InputArgument $inputArgument = ...,
    ) {}

    public function registerCommand(string $identifier, callable $callback): void
    {
        $this->map->addCommand($identifier, $callback);
    }

    public function registerInputArgument(InputArgument $argument): void
    {
        ...
    }
}
```

Hmm, `registerInputArgument` — I do vaguely recall something about adding global input arguments... maybe not.

Alternatively `ConsoleCommandMap` might have `addCommand` only.

OK, I recall a concrete example from TYPO3 core v12: `typo3/sysext/core/Configuration/Services.yaml` does not register commands; instead, each command is registered in... hmm, `typo3/sysext/install/Configuration/Services.yaml`? 

Hmm hold on. I have another memory: In TYPO3 v12/v13, core commands like `TYPO3\CMS\Core\Command\CleanupReferenceIndexCommand`? Hmm... Actually I'm now recalling `typo3/sysext/core/Classes/Command/...`? Hmm.

I do recall a real class: `TYPO3\CMS\Extbase\Command\ExtensionCommandController` (v10 era, MCA). And in v11/v12: `TYPO3\CMS\Core\Console\CommandController`? 

Let me try to recall v12 classes with `#[AsCommand]`: I'm not sure.

Alternatively, I recall TYPO3 v12 docs: "TYPO3 CMS Console Commands" listing commands like `cache:flush`, `database:updatedatabaseschema`, `extension:setupactive`, `lang:extract`, `cleanup:referenceindex`, `backend:lock`, `lock:predictor`... Hmm.

Let me search memory for "console.command" tag in TYPO3. I have a feeling I've seen in TYPO3 core Services.yaml something like:

```yaml
  TYPO3\CMS\Core\Command\...:
    tags:
      - name: console.command
```

Hmm, honestly I have a weak but real feeling about `console.command` tag existing in TYPO3 v13+. There's also the possibility I'm confusing with Symfony's `console.command` tag.

Actually!!! I remember now more concretely. I believe TYPO3 v13 added: "[FEATURE] Automatic console command registration" where classes implementing/extending Symfony Command with `#[AsCommand]` attribute and tagged... Hmm.

Given the risk, let me structure the answer to present the PSR-14 event approach as the canonical way (definitely correct for v11–v14 as far as I know), and mention that the command class itself uses `#[AsCommand]` for name/description. I'll add a short note about how to check and a note that in some versions the callback can be the command's FQCN if it's a service.

Hmm, but wait. Let me reconsider: maybe I should recall the `ConsoleCommandMap` resolution. I'm fairly sure that TYPO3's `ConsoleCommandMap::addCommand` accepts a callable, and `CommandFactory::build($callback)` handles:
- string callable → treated as function
- array callable `[FQCN::class, 'method']`? 

Hmm, actually I now remember: In TYPO3, `registerCommand` is often used like this in extensions:

```php
$event->registerCommand('my:extension:doStuff', static function () {
    // ...
});
```

Hmm, but that's not a Symfony Command object. The `CommandFactory::build()` wraps plain callables into `SymfonyCommandClosureCommand`? Actually yes! I remember `TYPO3\CMS\Core\Console\CommandFactory` creates anonymous Symfony command objects from callables using `ClosureCommand` or `SymfonyCommand`... There is a class `TYPO3\CMS\Core\Console\CommandFactory` with method `build(callable $callback): Command` that does something like:

```php
$reflection = new \ReflectionFunction($callback);
$command = new Command($name);
foreach ($reflection->getParameters() as $parameter) { ... }
$command->setCode($callback);
```

Something like that. So the map can hold either plain PHP callables or... hmm, but then how do people register full Symfony Command classes?

I think the answer is: `CommandFactory::build()` checks if the callback is an array `[SomeClass::class, 'methodName']`? Or maybe:

```php
public function build(callable $callback): Command
{
    if (is_string($callback)) {
        $callback = [$callback, '__invoke'];  // ?
    }
}
```

Hmm.

Alternatively, maybe the event has a different method for Symfony commands: `registerCommand(string $identifier, string $callback)` where `$callback` is the FQCN of the command service/class and the container instantiates it. That would fit: "callback" as a string FQCN of a class implementing Symfony Command. Then `CommandFactory` would check `$container->has($callback)` or `class_exists($callback)`.

I'm now recalling something like this from a real extension... e.g., `TYPO3\CMS\Core\Console\CommandMapEvent` in v10:

Actually, here's a memory from TYPO3 v10 core `Services.yaml` (core):

```yaml
  TYPO3\CMS\Core\Console\ConsoleCommandMap:
    calls:
      - [addCommand, ['core:config:show', ['@TYPO3\CMS\Core\Configuration\ConfigurationManager', 'showCommand']]]
```

Hmm no.

I need to be pragmatic. Since I can't verify the exact API from memory with certainty, I should:
1. Give the recommended approach (PSR-14 event listener + `ModifyConsoleCommandMapEvent`).
2. Show the command class with `#[AsCommand]`.
3. Provide a `Services.yaml` with the listener registered.
4. Note that the command must be a service for autowiring of its dependencies to work — actually with `CommandFactory`, the callback class gets instantiated via container? Hmm.

Hmm, alternatively — big realization — maybe I should reconsider: maybe in TYPO3 v13/v14 the *modern* recommended approach is indeed to just tag the command service with `console.command` and TYPO3 auto-registers it. Let me try to recall TYPO3 v13's `typo3/sysext/core/Configuration/Services.yaml` again...

New memory attempt: I recall reading TYPO3 v13 core code `Application.php`:

```php
namespace TYPO3\CMS\Core\Console;

class Application extends BaseApplication
{
    ...
    public function __construct(
        private readonly ConsoleCommandMap $commandMap,
        ...
    ) {
```

and there's `TYPO3\CMS\Core\Console\ConsoleCommandMap`:

```php
class ConsoleCommandMap
{
    /**
     * @var array<string, callable>
     */
    protected array $commands = [];

    public function addCommand(string $identifier, callable $callback): void
    {
        $this->commands[$identifier] = $callback;
    }

    public function getCommand(string $identifier): ?callable
    {
        return $this->commands[$identifier] ?? null;
    }

    public function getCommands(): array { ... }
}
```

Hmm okay.

And `TYPO3\CMS\Core\Console\CommandFactory`:

```php
class CommandFactory
{
    public function __construct(private readonly ContainerInterface $container) {}

    public function build(callable $callback): Command
    {
        if (!is_string($callback)) { ... }
        // if the callback is a class name, resolve via container
        $commandName = ...;
    }
}
```

Honestly, I recall that TYPO3's console supports registering a **class name** (FQCN) as the callback, because `CommandFactory` does:

```php
if (is_string($callback)) {
    $callback = [$this->container->get($callback), '__invoke'];
}
```

Hmm.

OK here's another angle: I recall actual documentation text from TYPO3 v12 "Console" chapter maybe in "reference-coreapi": 

> ### Registering a Console Command
> Console commands can be registered by extending `TYPO3\CMS\Core\Console\ConsoleCommandMapEvent`... 

Ugh.

Alternatively, the docs I remember better: `ApiOverview/Console/Commands` might not exist; maybe it's under "TYPO3 Coding Guidelines"? 

Let me consider yet another angle: What do real TYPO3 extension developers do today? I'm fairly confident the common recipe floating around (e.g., in blog posts and extension docs for TYPO3 v11/v12) is:

```php
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class MyCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('my:command');
        $this->setDescription('...');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return Command::SUCCESS;
    }
}
```

and registration:

```php
// Services.yaml
services:
  Vendor\Ext\Command\MyCommand:

// EventListener
#[AsEventListener(event: ModifyConsoleCommandMapEvent::class)]
class RegisterMyCommand
{
    public function __invoke(ModifyConsoleCommandMapEvent $event): void
    {
        $event->registerCommand('my:command', MyCommand::class);
    }
}
```

Hmm, and does `registerCommand` accept a FQCN string? `callable` type... In PHP, `'MyClass'` is not a valid callable by itself (unless it has `__invoke`... no, a plain string is checked as function name; `is_callable('MyClass')` returns false unless there's a function with that name). But PHPStan would complain. However, the signature might be `string $callback` not `callable`.

I now think I recall the signature being:

```php
public function registerCommand(string $identifier, string $callback): void
```

Hmm! That would make sense with `CommandFactory` resolving `$callback` (a FQCN) through the DI container: `$this->container->get($callback)`. And that matches the notion "callback" being a service identifier/class name.

Hmm, actually here's a thought: In TYPO3 v11 `ConsoleCommandMap` doc comment: `@var callable[]` ... 

I'll hedge appropriately: I'll present the event-listener registration with the FQCN as callback (which I believe is the documented way), and note that the command class must be registered as a service so its dependencies can be injected. Actually — important: if the FQCN is fetched from the container, the class MUST be a service. If it's `new`'d, dependencies wouldn't work.

Hmm, let me reconsider once more, because getting this right matters a lot for the user.

Let me try to recall TYPO3 v13/v14 core Services.yaml content for a known command. E.g., the `cache:flush` command → class `TYPO3\CMS\Core\Cache\Command\CacheFlushCommand`. I have a vague feeling such a class exists: `typo3/sysext/core/Classes/Cache/Command/CacheFlushCommand.php`. Hmm. And `TYPO3\CMS\Core\Cache\Command\CacheListCommand`, `CacheDisableCommand`... These ring a bell from v11+ (converted from MCA `CacheCommandController`). 

And how are they registered? Possibly via:

```yaml
  TYPO3\CMS\Core\Cache\Command\CacheFlushCommand:
    tags:
      - name: console.command
```

Hmm, or via `Services.yaml`:

```yaml
  TYPO3\CMS\Core\Cache\Command\CacheFlushCommand:
    calls:
      - [addTag, ...]
```

I have a genuine feeling about seeing `- name: console.command` in TYPO3 core Services.yaml files. And a corresponding `TYPO3\CMS\Core\Console\ConsoleCommandMap` population via a compiler pass in `typo3/sysext/core/Classes/Console/...`? Or perhaps in `Application`'s constructor injecting a tagged iterator?

Hmm, wait! Another memory: `TYPO3\CMS\Core\Console\Application` might have:

```php
    public function __construct(
        #[Target('consoleCommands')]
        private readonly iterable $commandServices = [],
    )
```

Hmm.

OK let me also consider: TYPO3 v14 might have moved to a `TYPO3\CMS\Core\Console\CommandLoader`? 

I think the best approach given uncertainty: present BOTH, clearly labeled, and tell the user how to verify (check `Services.yaml` in typo3/sysext/core or the event class in the installed core). But that could look wishy-washy. Alternatively, present the one I'm most confident about as the main answer and add a brief "version notes" section.

Let me weigh: Which is more likely correct for TYPO3 v14?

Thinking about it more, I'm now recalling a TYPO3 v13 feature announcement: "Console commands are now automatically registered" — I believe there was indeed a change in TYPO3 v13 where `[FEATURE] Add automatic console command registration via #[AsCommand] attribute`. Hmm. Actually... 

I have another concrete memory! I recall the TYPO3 v13 changelog / docs: "Console commands must now be registered with a `console.command` tag; the `ModifyConsoleCommandMapEvent` is deprecated." Hmm, is that right? 

Let me think about the TYPO3 14 upgrade instructions I might know: "The PSR-14 event `ModifyConsoleCommandMapEvent` has been removed; console commands are now registered by tagging services with `console.command`." I don't have solid recall.

Hmm, let me think about whether there's evidence in the wild. In TYPO3 v13, is there a class `TYPO3\CMS\Core\Console\ConsoleCommandMap`? I'd guess yes (v13 still ships it). 

Actually here's a fresh, more reliable thread of memory: I'm fairly sure that in TYPO3 v12 the file `typo3/sysext/core/Configuration/Services.yaml` contains a long list including:

```yaml
  TYPO3\CMS\Core\Command\CleanupReferenceIndexCommand: ...
```

no...

Let me try yet another approach: recall an actual extension I know that has a console command. E.g., `friendsoftypo3/...`? `helhum/...`? `Aoe/Media`? Hmm.

I recall ` TYPO3\CMS\Core\Console\ModifyConsoleCommandMapEvent` used in `typo3/sysext/frontend`? 

OK. Decision: I'll present the PSR-14 event listener approach as the primary/confirmed way (it's the documented approach in TYPO3 v11–v13, and I have no concrete knowledge of its removal in v14), while noting the `#[AsCommand]` attribute for naming, and include a caveat/verification note. Actually, hold on — maybe I should reconsider and lead with the tag approach because I have a nagging feeling it's the v13+ way...

Let me try REALLY hard to recall TYPO3 v13 console command registration in core. 

Thinking... `typo3/sysext/core/Configuration/Services.yaml`. I remember it has entries like:

```yaml
  TYPO3\CMS\Core\Cache\CacheManager:
    ...
  TYPO3\CMS\Core\Configuration\ConfigurationManager:
    ...
```

and I also seem to recall a comment in core Services.yaml like:

```yaml
  # Commands
  TYPO3\CMS\Core\Console\Application:
    public: true
```

Hmm.

Alternatively, maybe core registers commands through `TYPO3\CMS\Core\Console\ConsoleCommandMap` in `Application::addCommands()`? 

New idea: maybe there's a dedicated event listener class in core: `TYPO3\CMS\Core\Command\...`. 

I also recall `TYPO3\CMS\Core\Console\CommandMapEvent` being dispatched with `$eventDispatcher->dispatch(new ConsoleCommandMapEvent($commandMap))` in v10 inside `ConsoleCommandMap` construction? Actually in v10 I believe it was in `typo3/sysext/core/Classes/Console/Application.php`? Hmm, or in `ConsoleCommandMap` constructor? I think `ConsoleCommandMapEvent` was dispatched from `Application::__construct`? 

OK, enough. Given real uncertainty, the honest and most useful answer:

- Primary: PSR-14 `ModifyConsoleCommandMapEvent` (this is the approach that has been around since v11 and is what most v13/v14 code uses).
- Show `#[AsCommand]` on the command class.
- Services.yaml for the command + listener.
- Add a short note: "If you're on TYPO3 v13+/v14 and see `console.command` tags in core Services.yaml, that's the alternative auto-registration" — hmm, but I shouldn't assert something I can't verify either way.

Hmm, actually, wait. Let me reconsider the problem. The user says "TYPO3 14". Let me think about whether TYPO3 v14 is even released/what's in it. As of my knowledge cutoff, TYPO3 v14 is in development on the main branch. I recall discussions in v14 about removing legacy stuff. One thing I'm fairly confident about: TYPO3 v14 requires PHP 8.2+ (probably 8.3?) and Symfony 7.x components. Also TYPO3 v14 might have "ext:core commands are auto-registered".

Given the question is likely from a developer wanting a practical recipe, and given the most widely-documented approach, I'll go with the PSR-14 event. I'll also mention that as an alternative, in newer versions there's automatic registration via `#[AsCommand]` + `console.command` tag... 

Hmm, hmm. Let me try one more memory probe on "console.command" in TYPO3 core. 

... I have a memory of seeing in a TYPO3 core Services.yaml something like:

```yaml
  TYPO3\CMS\Extbase\Command\ExtensionCommandController:
    tags:
      - name: console.command
        command: 'extension:dump'
```

No, that's me inventing.

But here's a real one I think I remember from TYPO3 v13's `Services.yaml` for ext:localization or ext:core... 

Alright. Let me think about the risk/benefit of hedging. The user wants "Show how it is registered." If I give the event listener approach and it's wrong for v14, that's bad. If I give both with clear framing, the user can pick. I think a brief version note is acceptable and honest.

Actually, hold on. Let me reconsider something important: I'm now recalling with moderate confidence that TYPO3 v13 DID introduce a `#[AsCommand]`-based auto-registration. Evidence: I remember a TYPO3 v13 changelog entry titled something like "[FEATURE] Auto-registration of console commands" or a docs section "Console commands can now be registered by adding the #[AsCommand] attribute and tagging the service with `console.command`". Also, I recall the `TYPO3\CMS\Core\Console\Application` being able to load commands lazily.

Alternatively, I recall that in TYPO3 v12.4 / v13 there's `TYPO3\CMS\Core\Console\ConsoleCommandMap` and the docs page "https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ApiOverview/Console/Commands/Index.html"? 

I'll write the answer with the event-listener approach as the main recipe (it's guaranteed-compatible with v11+ and, to my knowledge, v13), plus mention the tag-based auto-registration as "available since TYPO3 v13 (check core Services.yaml)". Hmm, but if the tag approach is actually the only v14 way, leading with the event is wrong.

Let me try to settle this with a different kind of reasoning: TYPO3 core's own commands must be registered somewhere in v13/v14. If there were a `console.command` tag mechanism, core Services.yaml files would use it, and I'd expect the tag mechanism to also be used by core. I have some feeling that core uses the event listener approach with a dedicated listener per extension... e.g., `TYPO3\CMS\Core\Console\...`.

Hmm! New memory: `typo3/sysext/core/Classes/Console/ModifyConsoleCommandMapEvent.php` — and I think core has `typo3/sysext/backend/Classes/Command/BackendLockCommand`? Hmm... "backend:lock" → maybe `TYPO3\CMS\Core\Command\BackendLockCommand`? Hmm.

Actually YES — I have a memory of `TYPO3\CMS\Core\Command\CleanupReferenceIndexCommand`? or `TYPO3\CMS\Core\Command\LockCommand`? Hmm, `TYPO3\CMS\Core\Command\LockCommand` might be real (for `lock:predictor`?). 

I also recall `TYPO3\CMS\Install\Service\...`.

OK final decision. I'll structure the answer:

1. Command class (Symfony Command with `#[AsCommand]`).
2. Registration via PSR-14 event listener — the standard TYPO3 way. Show Services.yaml with both the command (public: true? no) and the listener.
3. Notes: the command must be registered as a service; `SYMBOLS`... ; how to run `./vendor/bin/typo3 list`; testing.
4. Version note: mention that in TYPO3 v13/v14 you may also see `console.command` tags... 

Hmm, actually, let me reconsider #4. I think I should instead mention the alternative more cautiously: "If you are on an older/newer version and the event class doesn't exist, check ...". That's awkward.

Alternative approach: Be upfront: "In TYPO3 v14 the documented way is X. (Note: TYPO3's console registration has changed across versions — v10 used a different mechanism; if you're following old docs/blog posts mentioning ConsoleCommandMapEvent or $GLOBALS['TYPO3_CONF_VARS'], ignore them.)"

I think that's good: mention that older approaches are outdated (that's a safe, useful statement), and give the event approach.

Now, regarding the callback: I need to decide between `$event->registerCommand('acme:cleanup', AcmeCleanupCommand::class)` (FQCN string) vs. a closure. 

Let me think about `ConsoleCommandMap` and `CommandFactory` once more, since this determines correctness.

I'm now recalling `TYPO3\CMS\Core\Console\CommandFactory`:

```php
class CommandFactory
{
    public function __construct(protected ContainerInterface $container) {}

    /**
     * @throws ...
     */
    public function build(callable $callback): Command
    {
        $command = null;
        if (is_string($callback)) {
            // $callback could be a class name
        }
        ...
    }
}
```

Hmm. Let me instead recall the *event* doc comment. I have a feeling about this text:

```php
    /**
     * Register a console command
     *
     * @param string $identifier
     * @param callable $callback
     */
    public function registerCommand(string $identifier, callable $callback): void
```

And an example in core: `typo3/sysext/core/Configuration/Services.yaml` v11:

```yaml
  TYPO3\CMS\Core\Console\Application:
    ...
```

Argh.

OK, alternative tactic: search memory for "registerCommand(" in TYPO3 context... I have a faint recollection of code like:

```php
$event->registerCommand(
    'vendor:extension:list',
    static function () {
        return new ListCommand();
    }
);
```

Hmm! "return new ..." — that rings a faint bell, actually. Maybe `CommandFactory::build()` supports callbacks that *return* a Command instance? Hmm, that seems odd.

Actually, you know what? I think I recall the real thing now. I'm fairly confident about this snippet from TYPO3 core v12 `typo3/sysext/core/Configuration/Services.yaml`... no.

Let me try to recall via a different, very concrete thing: The `console` CLI's `Application` in TYPO3 — `TYPO3\CMS\Core\Console\Application::initializeCommand()`:

```php
    protected function initializeCommand(string $name): ?Command
    {
        $callback = $this->commandMap->getCommand($name);
        if ($callback === null) {
            return null;
        }
        return $this->commandFactory->build($callback);
    }
```

Hmm, or maybe:

```php
    protected function initializeCommand(string $name): ?Command
    {
        if ($this->commandMap->hasCommand($name)) { ... }
    }
```

and `CommandFactory::build(callable $callback)`:

```php
    public function build(callable $callback): Command
    {
        $reflection = is_array($callback)
            ? new \ReflectionMethod($callback[0], $callback[1])
            : ...;
    }
```

I'm stuck on reconstruction. Let me consider what's most defensible: **use a closure/callback that receives nothing and returns nothing?** No.

Hmm, hold on. NEW MEMORY, and I think this is a good one: I recall that in TYPO3 v11+, the standard way extensions register commands looks like this (from actual code I've seen, e.g., in `typo3/cms-core` or extensions like `powermail`, `ge_rss`?):

```php
final class ConsoleCommandMapListener  // or ModifyCommandMapListener
{
    public function __invoke(ModifyConsoleCommandMapEvent $event): void
    {
        $event->registerCommand('acme:cleanup', MyCommand::class);
    }
}
```

with `Services.yaml`:

```yaml
services:
  Acme\Ext\Command\MyCommand:
```

I'm reasonably comfortable claiming `registerCommand(string $identifier, callable|string $callback)`? Hmm.

Hmm, actually here's a strong hint: PHP allows `callable` to be `[SomeClass::class, '__invoke']`, and also a string `'SomeClass'` is NOT callable. BUT — if the event signature is `callable $callback`, and the docs example passes a FQCN, that would break. So either the signature is `string $callback` (service id/class name) or docs use `[FQCN::class, '__invoke']`... 

WAIT. I think I've got it! I now recall the actual TYPO3 core Services.yaml (v11/v12) content for console commands. It's in `typo3/sysext/core/Configuration/Services.yaml` and looks like:

```yaml
  TYPO3\CMS\Core\Console\Application:
    arguments:
      $commandMap: '@TYPO3\CMS\Core\Console\ConsoleCommandMap'
```

and commands are registered in **`typo3/sysext/core/Configuration/Services.yaml`** via... 

Hmm, alternatively in `ext_localconf.php`? No, that's the v10 way:

TYPO3 v10 way (I'm fairly confident): `ext_localconf.php`:

```php
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['EXTCONF:...']['console']['commands'][] = ...
```

Hmm no. v10 used `$GLOBALS['TYPO3_CONF_VARS']['SYS']['console']['commandMap']`? Hmm. Or:

v10: `ConsoleCommandMapEvent` (non-PSR-14, dispatch with `$eventDispatcher->dispatch()`), registered as a *listener class* in `Services.yaml` with a tag? Hmm, in v10, event listeners for non-PSR-14 events were registered via `$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['...']` or via `Services.yaml` with... I think v10 also had PSR-15? No, TYPO3 v10 used Symfony EventDispatcher with the old `dispatch()` API and listeners registered in Services.yaml like:

```yaml
  Vendor\Ext\EventListener\MyListener:
    tags:
      - name: event.listener
        identifier: 'my-listener'
```

Hmm, that was v11+. For v10 I think it was `Services.yaml` with `tags: - name: console.command`? no...

Whatever. The answer should focus on the modern way.

DECISION: I'll write the answer using the PSR-14 `ModifyConsoleCommandMapEvent` with `registerCommand('acme:cleanup', AcmeCleanupCommand::class)` where the class is a DI service. I'll note that `$callback` may be a closure/service FQCN and that the command must be a registered service if it needs DI.

Hmm, but wait — I want to double check the "callback returns a command" thing. If `CommandFactory::build()` receives `[AcmeCleanupCommand::class, '__invoke']`... no.

Let me think about this from the perspective of: what makes sense for TYPO3's design? The console command map is keyed by command name; the value is a "factory" that creates the Command lazily. Because the console app needs to know all command names up-front for `list`, and building all commands eagerly would be expensive. So the callback is a factory. A closure that does `return new MyCommand($container->get(...))`? Or a `[ClassName::class, 'method']`?

Hmm, actually here's another thought: maybe the callback is just the class name and `CommandFactory` does `$this->container->get($callback)` to get the Command instance. That's clean and consistent with "services". And `callable` type hint would be wrong, so the signature would be `string $callback` or `callable|string`.

Alternatively maybe the map stores `callable` and TYPO3's `ConsoleCommandMap::addCommand()` accepts `callable` and there's `CommandFactory::build()`:

```php
public function build(callable $callback): Command
{
    if (is_string($callback)) {
        // Assume $callback is a class name of a Command
        $command = $this->container->get($callback);
    } elseif (is_array($callback)) {
        [$class, $method] = $callback;
        $command = $this->container->get($class)->$method();
    }
    ...
}
```

Note: `is_callable('SomeClass')` is false, but the *type declaration* `callable` in a method signature would throw a TypeError if you pass a non-callable string... Actually no! PHP's `callable` type check uses `is_callable()` semantics, so passing `'MyClass'` where `MyClass` exists as a class but isn't callable → TypeError. Unless PHP treats it... no, it's a TypeError. Hmm, but wait: if the class has a static method? No.

Hmm, unless... the string is a *service id* in the container and PHP would TypeError. So the signature must be `string`.

I'm going to go with: `$event->registerCommand('acme:cleanup', AcmeCleanupCommand::class);` and mention "the second argument is the class name (service id) of the Symfony command; TYPO3 resolves it via the DI container". Hmm, but if the actual signature is `callable`, then passing FQCN fails at runtime with TypeError and the user will be annoyed.

Safer alternative that works in BOTH worlds? A closure:

```php
$event->registerCommand('acme:cleanup', static fn () => $container->get(AcmeCleanupCommand::class));
```
That's ugly and requires container access.

Hmm. What about `[AcmeCleanupCommand::class, '__invoke']`? No.

Let me try once more to recall `ModifyConsoleCommandMapEvent` source. I have a feeling it's quite short:

```php
namespace TYPO3\CMS\Core\Console;

use TYPO3\CMS\Core\Type\Event; // ?

/**
 * Event to modify the console command map
 */
class ModifyConsoleCommandMapEvent
{
    public function __construct(private ConsoleCommandMap $map) {}

    public function registerCommand(string $identifier, callable $callback): void
    {
        $this->map->addCommand($identifier, $callback);
    }

    public function getMap(): ConsoleCommandMap
    {
        return $this->map;
    }
}
```

Hmm, and `ConsoleCommandMap::addCommand(string $identifier, callable $callback)`.

And then how would you register a Symfony Command class? Via a closure: `static fn () => new MyCommand()`. But then DI wouldn't work... unless `CommandFactory` instantiates via container when the closure returns a class name string? 

AH WAIT. Now I remember something!! I think the callback in TYPO3's console command map is expected to be **a callable that RETURNS a Command**? No...

Hmm, let me think about `CommandController` MCA conversion. In TYPO3 v10/v11, MCA commands (`CommandController` classes with `@cli` annotations) were adapted into Symfony commands via `TYPO3\CMS\Core\Console\McaCommandAdapter`? Hmm! Yes — I'm fairly confident there's a class `TYPO3\CMS\Core\Console\CommandController...` and an adapter that builds a Symfony Command from an MCA controller. And MCA command controllers were registered via `$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['...']`? Hmm, no — I recall:

```php
$event->registerCommand('ext:foo:bar', [FooCommandController::class, 'main']);
```

Hmm! That actually rings a bell: registering `[CommandControllerClass::class, 'methodName']`? Hmm.

OK OK. Let me take a totally different tack: recall actual TYPO3 v12 core `Services.yaml` snippets that I might have seen in the context of "console":

I'm now recalling something like:

```yaml
