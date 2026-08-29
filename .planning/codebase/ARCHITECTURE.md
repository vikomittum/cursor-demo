<!-- refreshed: 2026-08-29 -->
# Architecture

**Analysis Date:** 2026-08-29

## System Overview

```text
┌─────────────────────────────────────────────────────────────┐
│                 HTTP Presentation (front controller)         │
│                      `public/index.php`                      │
│   GET: empty form   │   POST: read `markdown`   │   HTML UI  │
└────────┬────────────┴────────────┬──────────────┴───────────┘
         │                         │
         │                         ▼
         │            ┌───────────────────────────────────────┐
         │            │         Domain service                │
         │            │     `src/MarkdownConverter.php`       │
         │            │            `App\`                     │
         │            └──────────────────┬────────────────────┘
         │                               │
         │                               ▼
         │            ┌───────────────────────────────────────┐
         │            │   League CommonMark (library)         │
         │            │   `vendor/league/commonmark`          │
         │            └───────────────────────────────────────┘
         ▼
┌─────────────────────────────────────────────────────────────┐
│  HTML response (inline CSS, no template engine, no store)   │
│  Preview output is converted HTML; textarea is escaped      │
└─────────────────────────────────────────────────────────────┘
```

## Component Responsibilities

| Component | Responsibility | File |
|-----------|----------------|------|
| Front controller / view | Autoload, read `$_POST['markdown']` on POST, echo HTML form + preview | `public/index.php` |
| Markdown domain service | Configure CommonMark (`html_input` = `escape`) and convert Markdown → HTML | `src/MarkdownConverter.php` |
| CommonMark core | Parse CommonMark and emit HTML | `vendor/league/commonmark` (via `League\CommonMark\*`) |
| Composer autoload | PSR-4 `App\` → `src/`, `App\Tests\` → `tests/` | `composer.json`, `vendor/autoload.php` |
| PHPUnit suite | Unit-test `MarkdownConverter` (headings, bold, list/link, empty, XSS escape) | `tests/MarkdownConverterTest.php`, `phpunit.xml` |
| Project constraints | PHP 8; do not touch production-mirror DB; write a test before considering work done | `.cursor/rules/proyecto.mdc` |

## Pattern Overview

**Overall:** Single-page PHP 8 monolith with a thin front controller and one domain service.

**Key Characteristics:**
- One HTTP entry (`public/index.php`); no router, no Magento module, no MVC framework in this repo
- Stateless request/response: no session, cache, or database
- Domain logic isolated in `App\MarkdownConverter`; presentation stays in `public/index.php`
- XSS defense: CommonMark `html_input` = `escape` for preview; `htmlspecialchars` for the textarea echo
- Tests live under `tests/` and target the service, not the HTML page

## Layers

**Presentation layer:**
- Purpose: Accept GET/POST, render the Spanish two-pane form (Markdown editor + HTML preview)
- Location: `public/index.php`
- Contains: Autoload require, `$_SERVER` / `$_POST` handling, inline CSS, HTML markup
- Depends on: `App\MarkdownConverter` and `vendor/autoload.php`
- Used by: PHP built-in server or any docroot pointed at `public/`

**Domain layer:**
- Purpose: Convert Markdown string to HTML string with escaped raw HTML input
- Location: `src/MarkdownConverter.php`
- Contains: `final class MarkdownConverter` wrapping League CommonMark
- Depends on: `League\CommonMark\Environment\Environment`, `CommonMarkCoreExtension`, `MarkdownConverter` (aliased as `LeagueMarkdownConverter`)
- Used by: `public/index.php` and `tests/MarkdownConverterTest.php`

**Library / vendor layer:**
- Purpose: Autoload and CommonMark implementation
- Location: `vendor/` (generated; gitignored)
- Contains: Composer packages (`league/commonmark`, `phpunit/phpunit` in require-dev)
- Depends on: PHP `^8.0`
- Used by: Domain layer and tests

**Test layer:**
- Purpose: Lock conversion behavior and XSS-escape guarantee
- Location: `tests/MarkdownConverterTest.php`
- Contains: PHPUnit `TestCase` subclasses under `App\Tests`
- Depends on: Domain layer only (does not boot `public/index.php`)
- Used by: `vendor/bin/phpunit` via `phpunit.xml`

## Data Flow

### Primary Request Path

1. Browser hits `public/index.php` (GET or POST). Autoload is required (`public/index.php:5`).
2. On GET, `$markdown` and `$html` stay empty (`public/index.php:9-10`). On POST, read `$_POST['markdown']` and call `(new MarkdownConverter())->toHtml()` (`public/index.php:12-15`).
3. `MarkdownConverter::__construct()` builds a CommonMark `Environment` with `html_input` => `escape` and `CommonMarkCoreExtension` (`src/MarkdownConverter.php:15-22`).
4. `toHtml()` returns `(string) $this->converter->convert($markdown)` (`src/MarkdownConverter.php:24-27`).
5. Textarea value is escaped with `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` (`public/index.php:17`). Preview prints `$html` unescaped (`public/index.php:86`) because the converter already escaped raw HTML.
6. Response is a single HTML document; no redirect, JSON, or persistence.

### Test Execution Path

1. `vendor/bin/phpunit` loads `phpunit.xml` (`bootstrap` = `vendor/autoload.php`).
2. `MarkdownConverterTest::setUp()` constructs `MarkdownConverter` (`tests/MarkdownConverterTest.php:14-17`).
3. Methods call `toHtml()` and assert tags, empty input, and absence of raw `<script>` (`tests/MarkdownConverterTest.php:19-62`).

**State Management:**
- Per-request local variables only (`$markdown`, `$html`, `$escapedMarkdown` in `public/index.php`)
- `MarkdownConverter` holds one private `LeagueMarkdownConverter` instance for the lifetime of that PHP object
- No cookies, sessions, files, or database writes
- Constraint from `.cursor/rules/proyecto.mdc`: do not touch the production-mirror database (none is used here)

## Key Abstractions

**MarkdownConverter (domain service):**
- Purpose: Single conversion API `toHtml(string $markdown): string`
- Examples: `src/MarkdownConverter.php`
- Pattern: Thin adapter / wrapper around League CommonMark; `final` class, constructed with `new` (no DI container)

**Front controller + view:**
- Purpose: HTTP boundary and UI
- Examples: `public/index.php`
- Pattern: Procedural script (not a class); instantiate the service only on POST

**PHPUnit test case:**
- Purpose: Behavioral contract for conversion and HTML escaping
- Examples: `tests/MarkdownConverterTest.php`
- Pattern: `final class` extending `PHPUnit\Framework\TestCase`; Spanish method names (`testConvierteHeading`, `testNoEjecutaHtmlCrudo`)

**PSR-4 namespace:**
- Purpose: Map `App\` to `src/` and `App\Tests\` to `tests/`
- Examples: `composer.json` autoload blocks
- Pattern: One class per file, namespace matches directory

## Entry Points

**HTTP page:**
- Location: `public/index.php`
- Triggers: Browser GET (empty form) or POST (`name="markdown"`)
- Responsibilities: Autoload, convert on POST, escape textarea, render preview

**CLI tests:**
- Location: `phpunit.xml` → `tests/`
- Triggers: `vendor/bin/phpunit`
- Responsibilities: Bootstrap autoload, run `App\Tests\*`

**Composer autoload:**
- Location: `vendor/autoload.php` (generated from `composer.json`)
- Triggers: Required by `public/index.php` and PHPUnit bootstrap
- Responsibilities: Resolve `App\` and vendor classes

## Architectural Constraints

- **Threading:** PHP-FPM / built-in server request model: one request, one process, no workers or queues in this repo
- **Global state:** None in `src/`. Presentation uses superglobals `$_SERVER` and `$_POST` only in `public/index.php`
- **Circular imports:** Not applicable (two application PHP files, one-way: `public/index.php` → `App\MarkdownConverter` → League)
- **No Magento runtime here:** `.cursor/rules/proyecto.mdc` names “PHP 8 / Magento”, but this tree has no `app/code`, modules, or Magento bootstrap. Add features as `App\` classes under `src/`, not as Magento modules, unless the tree grows Magento code
- **No database layer:** Do not introduce MySQL/PDO writes against a production-mirror DB. This app is in-memory conversion only
- **Docroot:** Serve `public/` only; do not expose `src/`, `tests/`, `vendor/`, or `composer.json` as the web root
- **strict_types:** All project PHP files use `declare(strict_types=1)`

## Anti-Patterns

### Business logic in the front controller

**What happens:** Conversion is already extracted, but request parsing, escaping, and HTML/CSS still live in one file (`public/index.php`).
**Why it's wrong:** New endpoints or a second view would duplicate POST handling and XSS rules.
**Do this instead:** Keep conversion in `src/MarkdownConverter.php` (or a new `src/` class). If the UI grows, extract a view/template; do not put CommonMark setup back into `public/index.php`.

### Instantiating the converter on every POST

**What happens:** `(new MarkdownConverter())` on each POST (`public/index.php:14`) rebuilds the CommonMark environment.
**Why it's wrong:** Harmless at current load; if you add more actions on the same request, reconstructing Environment is wasteful and hides dependencies.
**Do this instead:** Construct once at the top of the request (or inject in tests). Do not add a global singleton.

### Echoing converted HTML without a second escape

**What happens:** Preview uses `<?= $html ?>` (`public/index.php:86`).
**Why it's wrong:** Safe only while `MarkdownConverter` keeps `html_input` => `escape`. Removing that config opens XSS.
**Do this instead:** Change `html_input` only together with tests in `tests/MarkdownConverterTest.php` (`testNoEjecutaHtmlCrudo`). Do not `htmlspecialchars` the preview if you still want rendered headings/lists.

### Inventing Magento or DB access

**What happens:** Project rule mentions Magento and a production-mirror DB; the codebase has neither.
**Why it's wrong:** Magento modules or SQL would be invented architecture and risk the forbidden DB.
**Do this instead:** Extend `App\` + `public/index.php` + `tests/`. Ask before adding persistence.

## Error Handling

**Strategy:** No application-level try/catch. PHP type errors and CommonMark exceptions bubble to the SAPI error handler.

**Patterns:**
- Cast POST input with `(string) ($_POST['markdown'] ?? '')` so missing fields become `''` (`public/index.php:13`)
- `toHtml()` always returns `string`; empty Markdown yields empty/whitespace HTML (asserted in `testCadenaVaciaProduceHtmlVacioOWhitespace`)
- Do not add silent `catch` that swallows conversion failures; fail the request or test instead

## Cross-Cutting Concerns

**Logging:** None. Do not add `error_log` for happy-path conversion.

**Validation:** No schema library. Treat `markdown` as an arbitrary string. Length limits are not enforced.

**Authentication:** None. The page is public. Do not assume Magento customer/admin session.

**Security (XSS):**
- Converter: `'html_input' => 'escape'` in `src/MarkdownConverter.php:17-19`
- Form replay: `htmlspecialchars` on textarea (`public/index.php:17`)
- Keep `testNoEjecutaHtmlCrudo` when changing the Environment

**i18n:** UI copy is Spanish (`lang="es"`, labels in `public/index.php`). Keep new UI strings in Spanish.

**Testing gate:** `.cursor/rules/proyecto.mdc` requires a test before marking work done. New conversion behavior belongs in `tests/MarkdownConverterTest.php` (or a new `tests/*Test.php`) before the feature is complete.

---

*Architecture analysis: 2026-08-29*
