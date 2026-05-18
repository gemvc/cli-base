# Release notes

## 1.0.0 — 18 May 2026

First stable release of **`gemvc/cli-base`**, the shared CLI foundation for the [GEMVC](https://github.com/gemvc) PHP framework.

### Overview

This package extracts reusable command-line infrastructure from the framework so **`gemvc/library`** can depend on it without circular Composer dependencies. Application developers typically install it transitively via `composer require gemvc/library` (5.7+).

**Requirements:** PHP ^8.2, `ext-mbstring`, Composer 2.2+ (`composer-runtime-api`).

### What's included

| Component | Description |
|-----------|-------------|
| **`Gemvc\CLI\CliColor`** | Typed ANSI color enum (no magic color strings) |
| **`Gemvc\CLI\CliLine`** | Colored box borders, rows, and horizontal rules (returns strings) |
| **`Gemvc\CLI\Command`** | Abstract command base: `write`, `info`, `warning`, `error`, `success`, ANSI detection |
| **`Gemvc\CLI\FileSystemManager`** | Directories, copy/write with prompts, non-interactive mode, template/README helpers |
| **`Gemvc\CLI\Commands\CliBoxShow`** | Unicode terminal boxes built on **`CliLine`** |
| **`Gemvc\CLI\Commands\AbstractBaseGenerator`** | Template loading (project → `gemvc/library` → monorepo fallback), variable substitution |
| **`Gemvc\CLI\Commands\AbstractBaseCrudGenerator`** | CRUD scaffolding (`-cmt` flags, `app/api`, `app/controller`, `app/model`, `app/table`) |
| **`Gemvc\CLI\InstallControl`** | Static `verify()` smoke check for autoload and core APIs |

### Terminal output model

```
CliColor  →  palette / ANSI codes
CliLine   →  drawable lines (boxes, rules)
Command   →  plain CLI messages
CliBoxShow →  full boxes (composes CliLine)
```

Use **`CliColor::Green`** (and other cases) instead of string names like `'green'`.

### Developer experience

- **PHPUnit 10** test suite under `tests/Unit/` with fixtures in `tests/Fixtures/`
- **PHPStan** level 9 on `src/` (`phpstan.neon`)
- Composer scripts:
  - `composer test`
  - `composer test:coverage` (requires PCOV or Xdebug)
  - `composer phpstan`
- Documentation: `README.md`, `AI-Assistant.md` (canonical API reference for maintainers and AI assistants)

### Not in this package

- The `gemvc` binary (`bin/gemvc` remains in **`gemvc/library`**)
- Concrete commands (`CreateService`, `DbMigrate`, init flows, etc.)
- HTTP / database / routing runtime

### Installing

```bash
composer require gemvc/library
# or, for internal tooling only:
composer require gemvc/cli-base:^1.0
```

### Health check

```php
use Gemvc\CLI\InstallControl;

InstallControl::verify(); // throws RuntimeException if misconfigured
```

---

**Full API and architecture:** see [`AI-Assistant.md`](./AI-Assistant.md).
