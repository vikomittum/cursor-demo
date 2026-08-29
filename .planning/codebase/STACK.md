# Technology Stack

**Analysis Date:** 2026-08-29

## Languages

**Primary:**
- PHP 8.0+ (`^8.0` in `composer.json`) - All application code in `src/MarkdownConverter.php`, the HTTP front controller in `public/index.php`, and tests in `tests/MarkdownConverterTest.php`
- Use `declare(strict_types=1);` on every new PHP file

**Secondary:**
- HTML + inline CSS - Rendered by `public/index.php` (no template engine, no frontend build)
- XML - PHPUnit config only (`phpunit.xml`)
- JSON - Composer manifests (`composer.json`, `composer.lock`)

## Runtime

**Environment:**
- PHP CLI / built-in web server (PHP 8.3.25 on the analysis machine)
- Required Composer platform: PHP `^8.0` (`composer.lock` `platform.php`)
- Required PHP extension for Markdown: `ext-mbstring` (transitive require of `league/commonmark`)
- Required PHP extensions for tests: `ext-dom` and related PHPUnit XML extensions
- No Node.js, no browser JS runtime, no Magento runtime in this repo

**Package Manager:**
- Composer 2.x (Composer 2.10.3 on the analysis machine; `plugin-api-version` `2.9.0` in `composer.lock`)
- Lockfile: `composer.lock` present — always install with `composer install`, never invent versions
- Vendored installer: `composer.phar` exists locally and is gitignored via `.gitignore`

## Frameworks

**Core:**
- None (vanilla PHP 8 front controller). Do not introduce Magento, Symfony, Laravel, or a JS framework unless the task explicitly requires it.
- Workspace rule `.cursor/rules/proyecto.mdc` states "PHP 8 / Magento" as project convention; this repository's code and `composer.json` (`cursor-demo/markdown-preview`) are a standalone Markdown-to-HTML page, not a Magento module.

**Testing:**
- PHPUnit 10.5.64 (`phpunit/phpunit` `^10.5` in `composer.json`, locked in `composer.lock`)
- Config: `phpunit.xml` — suite `default` loads `tests/`, bootstrap `vendor/autoload.php`
- Run: `vendor/bin/phpunit`

**Build/Dev:**
- Composer autoload PSR-4 — `App\` → `src/`, `App\Tests\` → `tests/` (`composer.json`)
- No TypeScript, Vite, Webpack, or CSS preprocessor
- No Dockerfile, no `docker-compose`, no nginx/apache vhost in-repo

## Key Dependencies

**Critical:**
- `league/commonmark` 2.10.0 (`^2.6` in `composer.json`) - CommonMark Markdown parser used by `App\MarkdownConverter` in `src/MarkdownConverter.php`. Configure with `html_input => escape` and `CommonMarkCoreExtension` only (no GFM unless a task adds it).
- `phpunit/phpunit` 10.5.64 (dev) - Unit tests in `tests/MarkdownConverterTest.php`

**Infrastructure:**
- `league/config` 1.2.0 - Config schema used internally by CommonMark
- `nette/schema` 1.3.6 - Schema validation used by `league/config`
- `dflydev/dot-access-data` 3.0.3 - Dot-notation config access used by CommonMark
- Composer `vendor/autoload.php` - Loaded by `public/index.php` and `phpunit.xml`

## Configuration

**Environment:**
- No `.env`, `.env.example`, or `getenv()` usage. Do not add env vars unless a new integration requires them.
- Runtime config is hardcoded in `src/MarkdownConverter.php` (`html_input` = `escape`)
- HTTP input is `$_POST['markdown']` from `public/index.php` on POST only
- Workspace constraint in `.cursor/rules/proyecto.mdc`: do not touch a production-mirror database (none exists in this repo)

**Build:**
- `composer.json` - Package name, PHP constraint, PSR-4 autoload
- `composer.lock` - Locked dependency versions
- `phpunit.xml` - Test runner
- `.gitignore` - Ignores `/vendor/` and `/composer.phar`

## Platform Requirements

**Development:**
- Any OS with PHP 8.0+ CLI and Composer 2
- Serve the app with the PHP built-in server from the project root: `php -S localhost:8080 -t public`
- Install deps: `composer install` (creates `vendor/`)
- Tests: `vendor/bin/phpunit`
- No Docker, no local database, no Node toolchain

**Production:**
- Not detected. No deploy config, no hosting manifest, no CI workflow.
- If deployed, point the web root at `public/` so `public/index.php` is the only public entry point. Do not expose `src/`, `tests/`, `vendor/`, or `composer.lock` as document roots.

---

*Stack analysis: 2026-08-29*
*Update after major dependency changes*
