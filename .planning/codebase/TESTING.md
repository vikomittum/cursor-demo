# Testing Patterns

**Analysis Date:** 2026-08-29

## Test Framework

**Runner:**
- PHPUnit 10.5.64 (`phpunit/phpunit` `^10.5` in `composer.json`; locked in `composer.lock`)
- Config: `phpunit.xml` (bootstrap `vendor/autoload.php`, `colors="true"`, suite `default` → `tests/`)

**Assertion Library:**
- PHPUnit `TestCase` assertions
- Matchers in use: `assertStringContainsString`, `assertStringNotContainsString`, `assertSame` (`tests/MarkdownConverterTest.php`)

**Run Commands:**
```bash
./vendor/bin/phpunit                              # Run all tests
./vendor/bin/phpunit --filter testConvierteHeading  # Single test method
./vendor/bin/phpunit tests/MarkdownConverterTest.php # Single file
./vendor/bin/phpunit --testdox                    # Readable method names
```

No Composer `scripts.test` entry in `composer.json`. No watch mode configured.

## Test File Organization

**Location:**
- Separate `tests/` tree (not collocated with `src/`)
- Autoload-dev: `App\Tests\` → `tests/` in `composer.json`

**Naming:**
- `{ClassUnderTest}Test.php` (`tests/MarkdownConverterTest.php` for `src/MarkdownConverter.php`)
- `final class {ClassUnderTest}Test extends TestCase`
- Test methods: `test` + Spanish behavior (`testConvierteHeading`, `testConvierteEnfasisNegrita`, `testConvierteListaYEnlace`, `testCadenaVaciaProduceHtmlVacioOWhitespace`, `testNoEjecutaHtmlCrudo`)

**Structure:**
```
src/
  MarkdownConverter.php
tests/
  MarkdownConverterTest.php
phpunit.xml
```

## Test Structure

**Suite Organization:**
```php
<?php

declare(strict_types=1);

namespace App\Tests;

use App\MarkdownConverter;
use PHPUnit\Framework\TestCase;

final class MarkdownConverterTest extends TestCase
{
    private MarkdownConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new MarkdownConverter();
    }

    public function testConvierteHeading(): void
    {
        $html = $this->converter->toHtml('# Hola');

        $this->assertStringContainsString('<h1>', $html);
        $this->assertStringContainsString('Hola', $html);
        $this->assertStringContainsString('</h1>', $html);
    }
}
```

**Patterns:**
- Use `setUp(): void` to construct the SUT (`MarkdownConverter`); no `tearDown` in `tests/MarkdownConverterTest.php`
- One public `test*` method per behavior; `: void` return type required
- Arrange as a Markdown string, act with `toHtml()`, assert HTML fragments (open tag, text, close tag)
- Multiple `assertStringContainsString` calls per test are the house style
- Empty input: `assertSame('', trim($html))` in `testCadenaVaciaProduceHtmlVacioOWhitespace`
- Spanish method names; do not switch new tests to English `it_should_*` or PHPUnit attributes unless the suite is migrated as a whole
- Workspace rule (`.cursor/rules/proyecto.mdc`): write the test before marking the task done

## Mocking

**Framework:**
- Not used. `tests/MarkdownConverterTest.php` instantiates the real `App\MarkdownConverter`, which builds a real League CommonMark `Environment`

**Patterns:**
```php
// Do not mock League\CommonMark. Exercise the wrapper end-to-end:
$html = $this->converter->toHtml('**negrita**');
$this->assertStringContainsString('<strong>', $html);
```

**What to Mock:**
- Not applicable for converter tests. If a future HTTP test appears, stub `$_POST` / `$_SERVER` at the `public/index.php` boundary rather than mocking `MarkdownConverter` internals

**What NOT to Mock:**
- `League\CommonMark` pipeline (`Environment`, `CommonMarkCoreExtension`, `MarkdownConverter`)
- `App\MarkdownConverter` itself when testing conversion behavior
- Pure string assertions against produced HTML

## Fixtures and Factories

**Test Data:**
```php
// Inline Markdown literals in the test method (current pattern)
$html = $this->converter->toHtml('# Hola');

// Multi-line Markdown as a local variable
$markdown = "- [Docs](https://example.com)\n";
$html = $this->converter->toHtml($markdown);
```

**Location:**
- No `tests/fixtures/` or factory helpers
- Keep short Markdown inline; add `tests/fixtures/` only if a sample would exceed a few lines and is reused

## Coverage

**Requirements:**
- None enforced. `phpunit.xml` has no `<source>` / `<coverage>` whitelist
- Project gate is “tests exist and pass”, not a percentage (`.cursor/rules/proyecto.mdc`)

**Configuration:**
- Cache file `.phpunit.result.cache` is present locally; do not treat it as a coverage report
- Coverage HTML/Clover is available via PHPUnit only if `ext-xdebug` or `ext-pcov` is installed; not wired in `phpunit.xml`

**View Coverage:**
```bash
./vendor/bin/phpunit --coverage-text
# Add a <source><include><directory>src</directory></include></source>
# block to phpunit.xml before relying on --coverage-html
```

## Test Types

**Unit Tests:**
- Scope: `App\MarkdownConverter::toHtml` with real CommonMark (`tests/MarkdownConverterTest.php`)
- Cases required for this wrapper: heading, emphasis, list+link, empty string, raw HTML must not execute (`testNoEjecutaHtmlCrudo`)
- Fast: existing methods run in milliseconds (see `.phpunit.result.cache` timings)

**Integration Tests:**
- Not a separate suite. Converter tests already include the League library
- `public/index.php` (POST handling, `htmlspecialchars` on the textarea) has no automated test

**E2E Tests:**
- Not used. No BrowserKit, Pest, or Playwright config

## Common Patterns

**Async Testing:**
```php
// Not applicable. PHPUnit tests are synchronous.
```

**Error Testing:**
```php
// Current suite asserts safe output, not thrown exceptions:
public function testNoEjecutaHtmlCrudo(): void
{
    $html = $this->converter->toHtml('<script>alert(1)</script>');

    $this->assertStringNotContainsString('<script>', $html);
    $this->assertStringNotContainsString('</script>', $html);
    $this->assertStringContainsString('alert(1)', $html);
}

// If a new method must reject input:
public function testRechazaEntradaInvalida(): void
{
    $this->expectException(\InvalidArgumentException::class);
    $this->converter->toHtml(/* invalid */);
}
```

**Snapshot Testing:**
- Not used. Assert HTML fragments, not full CommonMark document snapshots (output may include trailing newlines)

**New test checklist:**
1. Add `{Class}Test.php` under `tests/` in namespace `App\Tests`
2. `final class`, `setUp()` for the SUT, Spanish `test*` methods with `: void`
3. Cover happy path and the XSS/escape path whenever Markdown or HTML output changes
4. Run `./vendor/bin/phpunit` before considering the task done

---

*Testing analysis: 2026-08-29*
*Update when test patterns change*
