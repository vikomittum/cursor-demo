# Codebase Structure

**Analysis Date:** 2026-08-29

## Directory Layout

```
cursor-demo/
├── public/                 # Web docroot (only HTTP entry)
│   └── index.php           # Form UI + POST conversion
├── src/                    # PSR-4 App\ domain classes
│   └── MarkdownConverter.php
├── tests/                  # PSR-4 App\Tests\ PHPUnit tests
│   └── MarkdownConverterTest.php
├── vendor/                 # Composer install (gitignored)
├── .cursor/rules/          # Cursor project rules
│   └── proyecto.mdc
├── .planning/codebase/     # GSD maps (this folder)
├── composer.json           # PHP 8 + league/commonmark + phpunit
├── composer.lock           # Locked versions
├── composer.phar           # Local Composer binary (gitignored)
├── phpunit.xml             # Test runner config
└── .gitignore              # vendor/, composer.phar
```

## Directory Purposes

**public/:**
- Purpose: Web-accessible document root
- Contains: Single PHP front controller / view
- Key files: `public/index.php`
- Subdirectories: None

**src/:**
- Purpose: Application domain code (`namespace App`)
- Contains: One class per file, `final` PHP 8 classes
- Key files: `src/MarkdownConverter.php`
- Subdirectories: None — add sub-namespaces as folders if the domain grows (`src/Foo/Bar.php` → `App\Foo\Bar`)

**tests/:**
- Purpose: PHPUnit tests (`namespace App\Tests`)
- Contains: `*Test.php` files extending `PHPUnit\Framework\TestCase`
- Key files: `tests/MarkdownConverterTest.php`
- Subdirectories: None — mirror `src/` if you add namespaces

**vendor/:**
- Purpose: Composer dependencies and autoloader
- Contains: `league/commonmark`, `phpunit/phpunit`, `vendor/autoload.php`
- Key files: `vendor/autoload.php` (do not edit)
- Subdirectories: Generated package trees

**.cursor/rules/:**
- Purpose: Always-on project conventions for agents
- Contains: `.mdc` rules
- Key files: `.cursor/rules/proyecto.mdc` (PHP 8 / Magento constraint text, TDD, Spanish commits, no invented facts, no production-mirror DB)

**.planning/codebase/:**
- Purpose: GSD architecture/stack maps consumed by plan/execute
- Contains: `ARCHITECTURE.md`, `STRUCTURE.md`, and sibling maps
- Key files: this document

## Key File Locations

**Entry Points:**
- `public/index.php`: HTTP GET/POST Markdown preview page
- `vendor/bin/phpunit`: Test runner (via `phpunit.xml`)

**Configuration:**
- `composer.json`: PHP `^8.0`, `league/commonmark` `^2.6`, `phpunit/phpunit` `^10.5`, PSR-4 maps
- `composer.lock`: Locked dependency tree
- `phpunit.xml`: `bootstrap` = `vendor/autoload.php`, suite directory `tests`
- `.gitignore`: `/vendor/`, `/composer.phar`
- `.cursor/rules/proyecto.mdc`: Stack/process constraints
- `.env`: Not present

**Core Logic:**
- `src/MarkdownConverter.php`: CommonMark Environment + `toHtml()`
- `public/index.php`: Request handling and HTML/CSS UI

**Testing:**
- `tests/MarkdownConverterTest.php`: Conversion and XSS-escape cases
- `phpunit.xml`: Suite definition
- `.phpunit.result.cache`: PHPUnit cache (local)

**Documentation:**
- No `README.md` in the repo root
- `.cursor/rules/proyecto.mdc`: Developer constraints
- `.planning/codebase/`: Agent maps

## Naming Conventions

**Files:**
- PascalCase.php for classes: `MarkdownConverter.php`, `MarkdownConverterTest.php`
- `*Test.php` suffix for PHPUnit: `MarkdownConverterTest.php`
- kebab-case for Composer package name: `cursor-demo/markdown-preview` in `composer.json`
- UPPERCASE.md for GSD maps in `.planning/codebase/`
- `.mdc` for Cursor rules: `proyecto.mdc`

**Directories:**
- lowercase short names: `src/`, `public/`, `tests/`
- PSR-4 folder = namespace segment (when you add one)

**Special Patterns:**
- `declare(strict_types=1);` as first statement after `<?php`
- `final class` for application and test classes
- Test methods: `test` + Spanish camelCase (`testConvierteHeading`, `testNoEjecutaHtmlCrudo`)
- Alias League’s converter: `use League\CommonMark\MarkdownConverter as LeagueMarkdownConverter`
- No `index.php` barrels in `src/`

## Where to Add New Code

**New conversion / domain behavior:**
- Primary code: `src/` as `App\{Name}.php` (or a method on `src/MarkdownConverter.php` if it stays one responsibility)
- Tests: `tests/{Name}Test.php` under `App\Tests` — write the test first (`.cursor/rules/proyecto.mdc`)
- Do not put conversion setup in `public/index.php`

**New HTTP page or action:**
- Keep serving from `public/` (new `public/{page}.php` or extend `public/index.php` if it remains one screen)
- Wire `App\` classes the same way: `require` autoload, `use App\...`, `new` on the request
- Tests: prefer testing the `src/` class; add a second test file if you extract request parsing

**New Component/Module:**
- Implementation: `src/{Namespace}/{Class}.php` + `"App\\": "src/"` (already configured)
- Do not create Magento `app/code` modules in this tree unless Magento source actually lands here

**New Route/Command:**
- Definition: Not applicable — no router or CLI app
- If you add CLI: `bin/` + a small PHP script that uses `App\`
- Tests: `tests/`

**Utilities:**
- Shared helpers: `src/` (same PSR-4). No `src/Utils/` yet; create it only when a second consumer exists
- Type definitions: PHP 8 native types on methods; no `types/` directory

**Dependencies:**
- Runtime: add under `require` in `composer.json`, then `composer update`
- Test-only: `require-dev`
- Never commit `vendor/` or `composer.phar`

## Special Directories

**vendor/:**
- Purpose: Composer packages and autoloader
- Generated: Yes (`composer install`)
- Committed: No (listed in `.gitignore`)

**.planning/:**
- Purpose: GSD planning artifacts
- Generated: Written by GSD commands
- Committed: Depends on project policy; maps live under `.planning/codebase/`

**.cursor/:**
- Purpose: Cursor rules for this workspace
- Generated: No
- Committed: Yes (`proyecto.mdc`)

**public/:**
- Purpose: Only directory that should be the web root
- Generated: No
- Committed: Yes

---

*Structure analysis: 2026-08-29*
