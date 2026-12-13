# AI Assistant Guide: `gemvc/cli-base`

This document is for **AI coding assistants** and **human maintainers** who need a single place to understand **what this repository is**, **why it exists**, and **how to use it** without reading the whole tree.

> **AI coding assistants — required:** Read **this entire file** (`AI-Assistant.md`) before proposing edits, refactors, or new APIs in `gemvc/cli-base`. The sections **GEMVC framework context (HTTP + CLI + folders)**, **Quick API reference**, **Why this repository exists**, and **Guidance for AI-generated changes** are normative. The human-facing `README.md` points here on purpose.

**Package-level functions:** none (PHP API is **classes only**).

---

## GEMVC framework context (HTTP + CLI + folders)

Use this section when you need **GEMVC-wide** context, not only `gemvc/cli-base` internals. It helps AIs and future authors design **compatible** tooling (including separate Composer packages).

### HTTP / service architecture (four layers)

GEMVC applications follow a **strict pipeline**:

```
HTTP request → ApiService (app/api/) → Controller (app/controller/)
            → Model (app/model/) → Table (app/table/) → database
```

- **API (`app/api/`):** Validates input with schemas (`definePostSchema`, etc.), authenticates with `ProtectedApiService` / `requireAuth()`, then delegates with `callController()`.
- **Controller:** No direct SQL; coordinates models and responses.
- **Model:** Business validation and transformations; may call table layer.
- **Table:** Typed properties aligned with DB columns; fluent `select()` / `where()` / `run()` style operations.

**Routing:** URLs are **convention-based** (no Laravel-style routes file): e.g. `/api/User/create` maps to the **`User`** API class and its **`create()`** method. Exact rules live in the main **`gemvc/library`** documentation / `.cursorrules`.

### Repository / folder layout (mental model)

| Area | Location (typical consumer project) | Notes |
|------|-------------------------------------|--------|
| Application code | `app/api`, `app/controller`, `app/model`, `app/table` | Your microservice domain. |
| Project-only CLI | `app/CLI/commands/` | Classes under **`App\CLI\Commands\`**; must be autoloaded from **`composer.json`**. |
| Framework + default CLI | `vendor/gemvc/library/` | **`bin/gemvc`**, HTTP core, **`src/CLI/commands/`** → **`Gemvc\CLI\Commands\`**. |
| CLI shared bases | `vendor/gemvc/cli-base/` | This package: **`CliColor`**, **`CliLine`**, **`Command`**, **`FileSystemManager`**, generator abstracts, **`CliBoxShow`**, **`InstallControl`**. |

In the **GEMVC monorepo**, `gemvc/library` and `cli-base/` may exist side by side with a Composer **path** repository; published installs use Packagist versions under `vendor/`.

### How the stock `gemvc` CLI works

The **`gemvc`** binary (from **`gemvc/library`**) roughly:

1. Locates **`vendor/autoload.php`** (project root or relative to the script).
2. Reads **`$argv[1]`** as the **command string** (e.g. `create:service`, `db:migrate`, `init`). Special aliases exist (e.g. `init` → **`InitProject`**).
3. Converts **`foo:bar:baz`** → **`FooBarBaz`** class name (each segment `ucfirst(strtolower(...))`).
4. For each configured **context** (framework, then project), builds **`{Namespace}{ClassName}`** and checks **`class_exists`**; on first hit, runs **`new $class($args)`** where **`$args = array_slice($argv, 2)`**, then **`execute()`**.

So every CLI command is a **class** implementing **`execute()`**, almost always extending **`Gemvc\CLI\Command`** (directly or via **`AbstractBaseGenerator`** / **`AbstractBaseCrudGenerator`** in this package).

### Compatibility: building a **new CLI-focused Composer package**

**Compatible** with GEMVC means: same **contracts** (extend **`Gemvc\CLI\Command`**, respect **`$args` / `execute()`**, optional use of **`FileSystemManager`** and generator bases), and awareness of **template** resolution (see **Quick API** and **Extending `AbstractBaseGenerator`** below).

**Important limitation:** the **stock** `bin/gemvc` dispatcher only knows about:

- **`Gemvc\CLI\Commands\`** (files under the framework commands directory), and  
- **`App\CLI\Commands\`** (project `app/CLI/commands/`).

It does **not** automatically scan arbitrary third-party vendor namespaces. To expose commands from **another** package you typically:

1. **Project-level:** ship command classes under **`App\CLI\Commands\`** (or re-export thin wrappers that call into your package), with PSR-4 autoload in the app’s **`composer.json`**, **or**
2. **Framework-level:** contribute commands under **`gemvc/library`** `src/CLI/commands/` (or fork the library), **or**
3. **Custom entrypoint:** ship your own **`bin/your-tool`** in your package that `require`s Composer autoload and dispatches similarly (you can still **depend on `gemvc/cli-base`** for shared behavior).

**Composer direction:** **`gemvc/cli-base`** must **not** require **`gemvc/library`** (avoid circular dependencies). New packages should **`require gemvc/cli-base`** for bases and optionally **`require gemvc/library`** only if they truly need the full framework—not the other way around for bases.

### Terminal output stack (this package)

Layered responsibilities—use the right layer; do not duplicate ANSI codes in consumers:

```
CliColor   → typed palette; ansi() + reset()
CliLine    → box borders / horizontal rules (returns strings)
Command    → plain messages (write, info, warning, error, success)
CliBoxShow → composes CliLine into full boxes, then echoes
```

- **`Command::write()`** and box APIs take **`CliColor`**, not string color names.
- **`CliLine`** does not call **`echo`**; **`CliBoxShow`** and commands do.
- **`error()`** / **`success(true)`** call **`exit()`**—avoid in unit tests unless you accept separate-process runs.

**Rename note:** **`Gemvc\CLI\InstallationTest`** was renamed to **`InstallControl`** (class `InstallationTest` looked like a PHPUnit test). Update any **`gemvc/library`** call sites from **`InstallationTest::verify()`** to **`InstallControl::verify()`**.

---

## Quick API reference (signatures + returns)

Scannable index: **`Class::method(args): return`** — short description. Visibility: `pub` = public, `prot` = protected. **`[noreturn]`** = always terminates process (`exit`).

### `Gemvc\CLI\CliColor` *(enum)*

| Member | Signature | Notes |
|--------|-------------|--------|
| *(cases)* | `White`, `Green`, `Red`, `Yellow`, `Blue`, `Cyan`, `BrightYellow` | Typed CLI colors (no magic strings) |
| `ansi` | `pub ansi(): string` | ANSI escape sequence for this color |
| `reset` | `pub static reset(): string` | Resets terminal styling (`\033[0m`) |

### `Gemvc\CLI\CliLine` *(final)*

| Member | Signature | Notes |
|--------|-------------|--------|
| `stripAnsi` | `pub static stripAnsi(string $text): string` | Removes ANSI codes for measurement |
| `displayWidth` | `pub static displayWidth(string $text): int` | UTF-8 display width via `mb_strwidth` |
| `computeBoxWidth` | `pub static computeBoxWidth(string $title, array $lines, int $minWidth = 50): int` | Box inner width from title + lines |
| `horizontal` | `pub static horizontal(int $length, CliColor $color): string` | Colored horizontal rule (`─`) |
| `boxTop` | `pub static boxTop(string $title, int $boxWidth, CliColor $color): string` | Top border + title |
| `boxRow` | `pub static boxRow(string $content, int $boxWidth, CliColor $color): string` | Padded content row |
| `boxBottom` | `pub static boxBottom(int $boxWidth, CliColor $color): string` | Bottom border |

Returns **strings only** (no `echo`). Uses **`CliColor`** for borders.

### `Gemvc\CLI\Command` *(abstract)*

| Member | Signature | Notes |
|--------|-------------|--------|
| *(property)* | `$args: array<int, mixed>` | CLI argv-style positional args |
| *(property)* | `$options: array<string, mixed>` | Named options |
| `__construct` | `pub __construct(array $args = [], array $options = []): void` | Stores args/options |
| `execute` | `pub abstract execute(): bool` | Subclass entrypoint; return convention is caller-defined |
| `supportsAnsiColors` | `prot supportsAnsiColors(): bool` | Windows vs POSIX ANSI detection |
| `write` | `prot write(string $message, CliColor $color = CliColor::White): void` | Colored stdout via **`CliColor`** |
| `error` | `prot error(string $message): void` **`[noreturn]`** | Red message + **`exit(1)`** |
| `success` | `prot success(string $message, bool $shouldExit = true): void` | Green checkmark; **`exit(0)`** if `$shouldExit` |
| `info` | `prot info(string $message): void` | Blue “Info:” line |
| `warning` | `prot warning(string $message): void` | Yellow “Warning:” line |

### `Gemvc\CLI\FileSystemManager` *(extends `Command`)*

| Member | Signature | Notes |
|--------|-------------|--------|
| `__construct` | `pub __construct(bool $nonInteractive = false, bool $verbose = true): void` | Does **not** forward to `Command::__construct` (no args/options) |
| `execute` | `pub execute(): bool` | Calls **`error()`** — do not invoke; use methods below |
| `createDirectoryIfNotExists` | `pub createDirectoryIfNotExists(string $path): void` | `mkdir` 0755 recursive; **`RuntimeException`** on failure |
| `createDirectories` | `pub createDirectories(array $paths): void` | `array<string>` paths |
| `copyFileWithConfirmation` | `pub copyFileWithConfirmation(string $sourcePath, string $targetPath, string $fileName): void` | **`RuntimeException`** on copy failure; `composer.json` auto-backup + overwrite |
| `copyDirectoryContents` | `pub copyDirectoryContents(string $sourceDir, string $targetDir): void` | Recursive; files go through `copyFileWithConfirmation` |
| `writeFile` | `pub writeFile(string $path, string $content, string $fileType): void` | Overwrite prompt unless skipped; **`RuntimeException`** on write failure |
| `confirmFileOverwrite` | `pub confirmFileOverwrite(string $filePath): bool` | `y` on stdin = true; missing file = true |
| `ensureDirectoryExists` | `pub ensureDirectoryExists(string $path): void` | Creates dir if missing |
| `fileExists` | `pub fileExists(string $path): bool` | `file_exists` |
| `directoryExists` | `pub directoryExists(string $path): bool` | `is_dir` |
| `copyReadmeToRoot` | `pub copyReadmeToRoot(string $packagePath, string $basePath): void` | Finds `PROJECT_README.md` via `InstalledVersions('gemvc/library')` + fallbacks |
| `copyTemplatesFolder` | `pub copyTemplatesFolder(string $packagePath, string $basePath): void` | `{packagePath}/src/CLI/templates` → `{basePath}/templates` |
| `getFileContent` | `pub getFileContent(string $path): string` | **`RuntimeException`** if missing/unreadable |
| `setNonInteractive` | `pub setNonInteractive(bool $nonInteractive): void` | |
| `isNonInteractive` | `pub isNonInteractive(): bool` | |

### `Gemvc\CLI\Commands\CliBoxShow` *(extends `Command`)*

| Member | Signature | Notes |
|--------|-------------|--------|
| `displayBox` | `pub displayBox(string $title, array $lines, CliColor $color = CliColor::BrightYellow): void` | Composes **`CliLine`** box primitives then echoes |
| `displaySuccessBox` | `pub displaySuccessBox(string $title, array $lines): void` | Delegates to `displayBox` (semantic alias) |
| `displayInfoBox` | `pub displayInfoBox(string $title, array $lines): void` | Delegates to `displayBox` |
| `displayWarningBox` | `pub displayWarningBox(string $title, array $lines): void` | Delegates to `displayBox` |
| `displayErrorBox` | `pub displayErrorBox(string $title, array $lines): void` | Delegates to `displayBox` |
| `displayMessageBox` | `pub displayMessageBox(array $lines, CliColor $color = CliColor::BrightYellow): void` | Empty title box |
| `displayToolInstallationPrompt` | `pub displayToolInstallationPrompt(string $title, string $question, string $description, string $additionalInfo = ''): void` | Builds `$lines` then `displayBox` |
| `execute` | `pub execute(): bool` | Calls **`error()`** **`[noreturn]`** — utility only |

### `Gemvc\CLI\Commands\AbstractBaseGenerator` *(abstract extends `Command`)*

| Member | Signature | Notes |
|--------|-------------|--------|
| *(property)* | `$serviceName: string` | Set by concrete generator |
| *(property)* | `$basePath: string` | Project root for templates/paths |
| *(property)* | `$flags: array<string, bool>` | Concrete use |
| *(property)* | `$fileSystem: FileSystemManager` | Interactive FS helper |
| `__construct` | `pub __construct(array $args = [], array $options = []): void` | Parent + `new FileSystemManager(false)` |
| `formatServiceName` | `prot formatServiceName(string $name): string` | `ucfirst(strtolower($name))` |
| `createDirectories` | `prot createDirectories(array $directories): void` | `array<string>`; **`RuntimeException`** from FS |
| `confirmOverwrite` | `prot confirmOverwrite(string $path): bool` | Delegates to `$fileSystem` |
| `writeFile` | `prot writeFile(string $path, string $content, string $fileType): void` | Delegates to `$fileSystem` |
| `determineProjectRoot` | `prot determineProjectRoot(): string` | From `vendor/` parent or **`getcwd()`** |
| `getGemvcLibraryInstallPath` | `prot getGemvcLibraryInstallPath(): ?string` | `InstalledVersions::getInstallPath('gemvc/library')` or null |
| `getTemplate` | `prot getTemplate(string $templateName): string` | Loads `{name}.template`; project → vendor library → monorepo legacy; else **`RuntimeException`** |
| `replaceTemplateVariables` | `prot replaceTemplateVariables(string $content, array $variables): string` | `array<string,string>` replaces `{$key}` |
| `execute` | `pub abstract execute(): bool` | Concrete generator |

### `Gemvc\CLI\Commands\AbstractBaseCrudGenerator` *(abstract extends `AbstractBaseGenerator`)*

| Member | Signature | Notes |
|--------|-------------|--------|
| *(property)* | `$serviceName`, `$basePath`, `$flags` | Redeclared for CRUD generators |
| `parseFlags` | `prot parseFlags(): void` | Reads `$this->args[1]` for combined flags (`-cmt` → c/m/t) |
| `getBasePath` | `pub getBasePath(): string` | |
| `getRequiredDirectories` | `prot getRequiredDirectories(): array` | **`array<string>`**; uses **`ReflectionClass(static::class)->getShortName()`** matched to `CreateController`, `CreateCrud`, `CreateModel`, `CreateTable`, `CreateService` |
| `createService` | `prot createService(): void` | Template `service` → `app/api/{Service}.php` if `flags['controller']` |
| `createController` | `prot createController(): void` | Template `controller` if `flags['controller']` |
| `createModel` | `prot createModel(): void` | Template `model` if `flags['model']` |
| `createTable` | `prot createTable(): bool` | Template `table` if `flags['table']`; returns whether table branch ran |

### `Gemvc\CLI\InstallControl` *(final)*

| Member | Signature | Notes |
|--------|-------------|--------|
| `verify` | `pub static verify(): bool` | **`RuntimeException`** if autoload/classes/methods missing; else **`true`** |

---

## What this repository is

**`gemvc/cli-base`** is a small **Composer library** (PHP **^8.2**) that holds the **shared foundation** for the GEMVC framework’s command-line tooling:

| Area | Role |
|------|------|
| **`Gemvc\CLI\CliColor`** | Typed ANSI colors (enum); use instead of `'green'` / `'red'` strings. |
| **`Gemvc\CLI\CliLine`** | Build colored box lines and rules as **strings** (uses **`CliColor`**). |
| **`Gemvc\CLI\Command`** | Abstract base for CLI commands: colored output, errors, ANSI detection, `execute()` contract. |
| **`Gemvc\CLI\FileSystemManager`** | Create directories, copy/write files, interactive overwrite confirmation. |
| **`Gemvc\CLI\Commands\CliBoxShow`** | Framed terminal boxes via **`CliLine`**; semantic aliases (`displaySuccessBox`, etc.). |
| **`Gemvc\CLI\Commands\AbstractBaseGenerator`** | Base for **code generators**: project root detection, template loading, variable substitution, directory/file helpers. |
| **`Gemvc\CLI\Commands\AbstractBaseCrudGenerator`** | Extends the generator base with **CRUD/service scaffolding** conventions (flags like `-cmt`, required `app/` directories by generator short name). |
| **`Gemvc\CLI\InstallControl`** | Lightweight **smoke check** that autoload and expected methods/classes exist (not a substitute for full framework tests). |

**Namespaces** intentionally stay under **`Gemvc\CLI\`** and **`Gemvc\CLI\Commands\`** so **`gemvc/library`** can depend on this package **without renaming** every consumer class: concrete commands in the main library **extend** these bases the same way they did when the code lived only inside `gemvc/library`.

**This package does not ship:**

- The `gemvc` **binary** (`bin/gemvc` lives in **`gemvc/library`**).
- **Concrete** CLI commands (`CreateService`, `DbMigrate`, init flows, etc.) — those remain in the framework repo.
- **`AbstractInit`** / server bootstrap / Docker templates tied to “new project” installation — those belong to **`gemvc/library`** and its tests.

---

## Why this repository exists

### 1. Modular boundaries

GEMVC is moving toward a **clear split**: reusable, low-level CLI infrastructure in **`gemvc/cli-base`**, while **`gemvc/library`** keeps routing, HTTP, DB, startup, and **actual** `gemvc` commands that orchestrate end-user workflows.

### 2. Avoid circular Composer dependencies

**`gemvc/cli-base`** must **not** `require` **`gemvc/library`**. If it did, and **`gemvc/library`** also required **`gemvc/cli-base`**, you would have a **circular dependency**.

Instead:

- **`gemvc/library`** depends on **`gemvc/cli-base`** (normal direction).
- **Templates** for generators stay under **`gemvc/library`** (`src/CLI/templates/cli/`). Generators in this package resolve them at runtime via **`Composer\InstalledVersions::getInstallPath('gemvc/library')`** when the library is installed next to this package in `vendor/`.

### 3. Smaller, testable unit

Unit tests for **`Command`**, **`CliColor`**, **`CliLine`**, **`FileSystemManager`**, **`CliBoxShow`**, **`AbstractBaseGenerator`**, **`AbstractBaseCrudGenerator`** (with fixtures under **`tests/Fixtures/`**), and **`InstallControl`** live **in this package** (see **`tests/Unit/`**). Framework-specific CLI tests (e.g. **`AbstractInit`**, Swoole init) stay in **`gemvc/library`**.

### 4. Distribution hygiene

`composer.json` includes **`archive.exclude`** so **`composer archive`** omits dev-only paths. **`.gitattributes`** uses **`export-ignore`** so GitHub/GitLab **dist zips** used by **`composer install --prefer-dist`** typically **do not** ship `tests/` or `phpunit.xml` into consumers’ `vendor/` trees.

---

## How to install and use it

### As an application developer (typical)

You usually **do not** install **`gemvc/cli-base`** directly. You install **`gemvc/library`**, which declares a dependency on **`gemvc/cli-base`**; Composer pulls both into `vendor/`.

```bash
composer require gemvc/library
```

You still run the framework CLI via the binary provided by **`gemvc/library`** (e.g. `vendor/bin/gemvc`), not from this package.

### As a maintainer of another GEMVC package

If you build **internal** tooling that needs the same CLI primitives **without** pulling the full framework:

```bash
composer require gemvc/cli-base:^1.0
```

Then implement commands by extending **`Gemvc\CLI\Command`**, or generators by extending **`AbstractBaseGenerator`** / **`AbstractBaseCrudGenerator`**, following the same patterns as **`gemvc/library`**’s `src/CLI/commands/`.

### Extending `Command`

1. Subclass **`Gemvc\CLI\Command`**.
2. Implement **`execute(): bool`** (return success/failure as your dispatcher expects).
3. Use **`write()`**, **`error()`**, **`warning()`**, **`success()`** for terminal output. Pass **`CliColor`** to **`write()`** (e.g. **`CliColor::Green`**), not string color names.

**Note:** **`error()`** always calls **`exit(1)`** after printing. **`success()`** may call **`exit(0)`** when its second argument is left at default **`true`**. Prefer **`warning()`** / **`write()`** in code paths that must remain testable without process termination.

### Using `CliLine` and `CliBoxShow`

- Prefer **`CliBoxShow`** for standard success/info/warning/error boxes.
- Use **`CliLine::boxTop` / `boxRow` / `boxBottom`** directly when you need custom layout but the same border style.
- Use **`CliLine::horizontal($length, CliColor::…)`** for separators outside boxes.

### Extending `AbstractBaseGenerator`

1. Set **`$this->basePath`** (or rely on **`determineProjectRoot()`**) for path resolution.
2. Call **`getTemplate('name')`** to load a template file **`name.template`**.
3. Use **`replaceTemplateVariables()`** with placeholders like `{$serviceName}` in the template body.
4. Use **`createDirectories()`**, **`writeFile()`**, **`confirmOverwrite()`** as needed.

**Template resolution order** (simplified):

1. **`{projectRoot}/templates/cli/{name}.template`** — project overrides.
2. **`gemvc/library`** install path → `src/CLI/templates/cli/{name}.template` — vendor templates when **`gemvc/library`** is installed.
3. **Monorepo dev:** legacy path next to framework sources (when developing **`gemvc/library`** and **`cli-base`** together without a normal `vendor/` layout).

If none match, **`getTemplate()`** throws **`RuntimeException`**.

### Extending `AbstractBaseCrudGenerator`

- Call **`parseFlags()`** (or equivalent) so **`$this->flags`** reflects **`-cmt`**-style combined flags.
- **`getRequiredDirectories()`** uses the **short class name** of the concrete command (e.g. **`CreateService`** → ensures **`app/api`** exists among others). Your concrete generator class name should match the **GEMVC generator naming** you intend to mirror (`CreateController`, `CreateCrud`, etc.).

### `InstallControl::verify()`

Call **`Gemvc\CLI\InstallControl::verify()`** from bootstrap or a health command if you need a **quick sanity check** that **`gemvc/cli-base`** is on the autoloader and core APIs are present. It does **not** validate database, HTTP stack, or init layouts.

---

## Development and tests

### Inside this repo only

```bash
cd cli-base
composer install
composer test              # PHPUnit, tests/Unit
composer test:coverage     # text coverage for src/ (needs PCOV or Xdebug)
composer phpstan           # PHPStan level 9, phpstan.neon → src/
```

`phpunit.xml` scopes coverage to **`src/`** via **`<source><include>`**. **`tests/bootstrap.php`** loads Composer’s autoloader. Dev caches (**`.phpunit.cache`**, **`.phpstan-cache`**) and **`vendor/`** are gitignored.

### Inside the GEMVC monorepo (`gemvc/library` + `cli-base/` path repo)

The root **`gemvc/library`** `composer.json` may map **`Gemvc\CliBase\Tests\`** for dev autoload so PHPUnit can find test fixtures when running:

```bash
./vendor/bin/phpunit -c cli-base/phpunit.xml
```

(Exact wiring can change; if class-not-found errors appear for **`Gemvc\CliBase\Tests\*`**, run **`composer dump-autoload`** at the monorepo root with dev dependencies installed.)

---

## Files and conventions worth remembering

| Path | Purpose |
|------|---------|
| `src/CliColor.php` | Typed ANSI color enum |
| `src/CliLine.php` | Colored line/border builders (strings) |
| `src/Command.php` | CLI command abstract base |
| `src/FileSystemManager.php` | FS + interactive prompts |
| `src/Commands/CliBoxShow.php` | Box drawing |
| `src/Commands/AbstractBaseGenerator.php` | Generator + templates |
| `src/Commands/AbstractBaseCrudGenerator.php` | CRUD/service generator behavior |
| `src/InstallControl.php` | Smoke verification |
| `tests/` | PHPUnit tests + `Fixtures/` (excluded from dist via `archive` + `.gitattributes`) |
| `phpunit.xml` | PHPUnit config; coverage source = `src/` |
| `phpstan.neon` | PHPStan level 9, `tmpDir: .phpstan-cache` |
| `composer.json` | Scripts: `test`, `test:coverage`, `phpstan`; `archive.exclude` for archives |

---

## Guidance for AI-generated changes

- **Preserve** the **no dependency on `gemvc/library`** rule; use **`InstalledVersions`** or documented fallbacks for templates.
- **Do not** move **`AbstractInit`**, **`bin/gemvc`**, or concrete **`Create*`** / **`Db*`** / **`Init*`** commands into this package without an explicit architectural decision — they belong to **`gemvc/library`**.
- **Match** existing naming, **`declare(strict_types=1)`** on new/changed PHP files, and PHPStan-friendly signatures.
- Use **`CliColor`** for all new colored output; put drawable line/border logic in **`CliLine`**, not duplicated in commands.
- **Add or update tests** in **`cli-base/tests`** when changing behavior here; keep **`gemvc/library`** tests for framework-only flows.

---

## Summary

**`gemvc/cli-base`** is the **GEMVC CLI foundation package**: **`CliColor`** / **`CliLine`**, terminal command base, filesystem helpers, boxed output, abstract codegen bases, and **`InstallControl`**, with **template resolution** that can reach **`gemvc/library`** when both are installed. It exists to **modularize** the framework, **avoid circular Composer dependencies**, and host **focused tests**. Most users get it **transitively** via **`gemvc/library`**; extend its classes when building **new** internal CLI or generator tooling aligned with GEMVC conventions.
