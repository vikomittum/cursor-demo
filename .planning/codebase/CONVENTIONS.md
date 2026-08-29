# Coding Conventions

**Analysis Date:** 2026-08-29

## Naming Patterns

**Files:**
- PascalCase for PHP class files matching the class name: `src/MarkdownConverter.php`, `tests/MarkdownConverterTest.php`
- Lowercase front-controller script: `public/index.php`
- Test files: `{ClassName}Test.php` under `tests/`, never collocated with `src/`

**Functions:**
- camelCase for methods (`toHtml` in `src/MarkdownConverter.php`)
- No `get`/`set` prefix unless the method is a true accessor
- No special prefix for methods that may allocate (constructor builds the League converter)
- Test methods: `test` + Spanish PascalCase describing the behavior (`testConvierteHeading`, `testNoEjecutaHtmlCrudo` in `tests/MarkdownConverterTest.php`)

**Variables:**
- camelCase for locals and properties (`$converter`, `$markdown`, `$escapedMarkdown` in `src/MarkdownConverter.php` and `public/index.php`)
- Typed properties, no underscore prefix for private members (`private LeagueMarkdownConverter $converter`)
- Alias colliding vendor types with `as`: `MarkdownConverter as LeagueMarkdownConverter` in `src/MarkdownConverter.php`

**Types:**
- PascalCase classes, no `I` prefix (`MarkdownConverter`)
- `final class` for application classes and test cases
- Namespace `App\` for `src/`, `App\Tests\` for `tests/` (`composer.json` PSR-4)
- Native PHP types on properties, parameters, and return values (`string $markdown): string`)

## Code Style

**Formatting:**
- No Prettier, Pint, php-cs-fixer, or EditorConfig detected
- Match existing PHP: `<?php` opener, `declare(strict_types=1);` immediately after, no closing `?>` in class files
- 4-space indentation (see `src/MarkdownConverter.php`, `public/index.php`, `tests/MarkdownConverterTest.php`)
- Single quotes for PHP strings (`'html_input' => 'escape'`)
- Semicolons required
- Blank line after `declare`, after `namespace`, after the `use` block, and between methods

**Linting:**
- Not detected (no PHPCS, PHPStan, Psalm, or ESLint config)
- Rely on `declare(strict_types=1)` and PHPUnit (`phpunit.xml`) as the quality gate
- Workspace rule in `.cursor/rules/proyecto.mdc`: write a test before marking work done; commit messages in Spanish, imperative, short

## Import Organization

**Order:**
1. `declare(strict_types=1);`
2. `namespace App;` or `namespace App\Tests;`
3. `use` statements (vendor first, then `App\`)
4. Class body

**Grouping:**
- One blank line between `namespace` and `use`, and between `use` block and `class`
- One `use` per type; alias when the short name collides (`LeagueMarkdownConverter` in `src/MarkdownConverter.php`)
- Front controller `public/index.php` has no namespace: `require` autoload, then `use App\MarkdownConverter`

**Path Aliases:**
- PSR-4 only: `App\` → `src/`, `App\Tests\` → `tests/` in `composer.json`
- No path aliases beyond Composer autoload

## Error Handling

**Patterns:**
- No custom exception classes and no `try`/`catch` in `src/MarkdownConverter.php` or `public/index.php`
- Treat missing request data as empty string, not as an exception: `(string) ($_POST['markdown'] ?? '')` in `public/index.php`
- Cast converter output to string: `return (string) $this->converter->convert($markdown);` in `src/MarkdownConverter.php`
- Escape user-facing echo of raw Markdown with `htmlspecialchars($markdown, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` in `public/index.php`
- Configure CommonMark `html_input` => `escape` in `src/MarkdownConverter.php` so raw HTML in Markdown is not executed

**Error Types:**
- Do not throw for empty Markdown; `toHtml('')` is valid and tested in `tests/MarkdownConverterTest.php`
- Do not invent Magento exception hierarchies; this app is a standalone PHP 8 converter despite the Magento mention in `.cursor/rules/proyecto.mdc`
- If a new boundary must fail, throw a native `\InvalidArgumentException` at that boundary and cover it with a PHPUnit assertion

## Logging

**Framework:**
- None. No `error_log`, logger package, or `console` equivalent in application PHP

**Patterns:**
- Do not add `echo`/`var_dump` in `src/` or `tests/`
- Keep `public/index.php` as the only HTML output surface
- If logging is required later, add it at the `public/index.php` request boundary, not inside `MarkdownConverter`

## Comments

**When to Comment:**
- Existing sources have no inline comments; prefer self-explanatory Spanish test names and typed signatures
- Comment only non-obvious security choices (e.g. why `html_input` is `escape`)

**JSDoc/TSDoc:**
- No PHPDoc on `MarkdownConverter` or tests. Do not add boilerplate `@param`/`@return` that repeats native types
- Add a short docblock only for public API that needs a security or encoding note

**TODO Comments:**
- Not detected in `src/`, `public/`, or `tests/`
- If needed: `// TODO: description` with no username

## Function Design

**Size:**
- Keep classes small and single-purpose (`MarkdownConverter` is constructor + one public method)
- Keep `public/index.php` as the HTTP + HTML shell; put conversion logic in `src/`

**Parameters:**
- Prefer one typed argument (`toHtml(string $markdown)`) over options objects unless a second concern appears
- Read `$_POST` only in `public/index.php`, never inside `src/`

**Return Values:**
- Always declare return types (`: string`, `: void` on tests)
- Return HTML as `string`; do not wrap in Result types
- Use early assignment + return; no implicit null

## Module Design

**Exports:**
- One public class per file under `src/`
- Mark application and test classes `final`
- Instantiation: `new MarkdownConverter()` at the call site (`public/index.php`, `tests/MarkdownConverterTest.php`); no DI container

**Barrel Files:**
- Not used. Import `App\MarkdownConverter` directly
- Do not add `src/index.php` re-exports

---

*Convention analysis: 2026-08-29*
*Update when patterns change*
