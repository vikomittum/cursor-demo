# External Integrations

**Analysis Date:** 2026-08-29

## APIs & External Services

**Payment Processing:**
- Not detected. No Stripe, PayPal, or billing SDK in `composer.json` or PHP sources.

**Email/SMS:**
- Not detected. No mailer package, SMTP client, or SMS SDK.

**External APIs:**
- Not detected. Application code in `src/MarkdownConverter.php` and `public/index.php` performs no HTTP client calls (`curl`, Guzzle, `file_get_contents` remote URLs). Markdown conversion is fully in-process via `league/commonmark`.
- Packagist / GitHub (Composer only) - Dependency download at install time, not at request time
  - Integration method: `composer install` using `composer.json` + `composer.lock`
  - Auth: none required for public packages
  - Do not call Packagist or GitHub from application request handlers

**Markdown rendering (library, not a network service):**
- league/commonmark 2.10.0 - Converts Markdown strings to HTML
  - SDK/Client: `League\CommonMark\MarkdownConverter` wrapped by `App\MarkdownConverter` in `src/MarkdownConverter.php`
  - Auth: none
  - Endpoints used: none (in-process)

## Data Storage

**Databases:**
- None. No PDO, mysqli, Magento resource models, or connection strings.
- Workspace rule `.cursor/rules/proyecto.mdc` forbids touching a production-mirror database. This repo has no DB client and no schema. Do not add MySQL/Magento DB access without an explicit task.

**File Storage:**
- Local filesystem only for source, tests, and Composer `vendor/`
- No S3, GCS, or upload handling
- Markdown is submitted in the POST body (`$_POST['markdown']` in `public/index.php`) and never persisted

**Caching:**
- None. No Redis, APCu, Magento cache, or file cache layer.

## Authentication & Identity

**Auth Provider:**
- None. `public/index.php` is an unauthenticated HTML form (GET shows empty form; POST converts Markdown).
- Do not add session, cookie, or JWT auth unless a task requires it.

**OAuth Integrations:**
- Not detected.

## Monitoring & Observability

**Error Tracking:**
- None. No Sentry, Bugsnag, or similar.

**Analytics:**
- None. No product analytics SDK or tracking pixels in `public/index.php`.

**Logs:**
- PHP default error logging only (runtime). Application code does not call `error_log()`, Monolog, or a logger package.
- PHPUnit writes `.phpunit.result.cache` at the repo root (local test cache, not an observability sink).

## CI/CD & Deployment

**Hosting:**
- Not detected. No Vercel, AWS, Magento Cloud, or Docker deploy files.
- Intended local serve path: PHP built-in server with document root `public/` (`public/index.php`).

**CI Pipeline:**
- None. No `.github/workflows/`, no GitLab CI, no Jenkinsfile.

## Environment Configuration

**Required env vars:**
- None. No `.env`, `.env.example`, or `getenv()` / `$_ENV` usage in application code.

**Secrets location:**
- Not applicable. No API keys, DB credentials, or secret files in-repo. Do not commit `.env` files if a future integration adds them; they are not currently gitignored because they do not exist (`.gitignore` only lists `/vendor/` and `/composer.phar`).

**Development:**
- Required env vars: none
- Secrets location: none
- Mock/stub services: not applicable — tests instantiate `App\MarkdownConverter` directly in `tests/MarkdownConverterTest.php` with no network doubles

**Staging:**
- Not detected. No staging-specific config or data store.

**Production:**
- Not detected. No production secrets manager, failover, or hosting env vars.

## Webhooks & Callbacks

**Incoming:**
- None. The only HTTP entry point is `public/index.php` (HTML form POST to `action=""`). Do not add webhook routes without signature verification.

**Outgoing:**
- None. No outbound HTTP, no CRM/webhook dispatch, no retry logic.

---

*Integration audit: 2026-08-29*
*Update when adding/removing external services*
