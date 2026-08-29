<!-- refreshed: 2026-08-29 -->
# Codebase Concerns

**Analysis Date:** 2026-08-29

## Tech Debt

**Regla de proyecto desalineada con el código real:**
- Issue: `.cursor/rules/proyecto.mdc` declara stack "PHP 8 / Magento" y prohíbe tocar "la BBDD espejo de producción". Este repo no contiene Magento, módulos, `app/etc`, ni capa de persistencia.
- Files: `.cursor/rules/proyecto.mdc`, `composer.json`, `src/MarkdownConverter.php`, `public/index.php`
- Why: La regla se copió como plantilla de otro contexto VIKO; el código es un preview Markdown aislado (`cursor-demo/markdown-preview`).
- Impact: Agentes y humanos buscarán paths Magento, rechazarán cambios válidos o evitarán trabajo por miedo a una BBDD que no existe. El constraint "no tocar BBDD" no tiene objeto aquí.
- Fix approach: Reescribir `.cursor/rules/proyecto.mdc` para este repo: PHP 8 + `league/commonmark`, front controller en `public/index.php`, conversión en `src/MarkdownConverter.php`, tests en `tests/`. Mantener "test antes de dar por hecha" y "si falta info, preguntar".

**Front controller mezcla HTTP, conversión y vista:**
- Issue: `public/index.php` lee `$_POST`, instancia el conversor, escapa el textarea, y emite HTML+CSS inline en un solo script de 92 líneas.
- Files: `public/index.php`
- Why: Superficie mínima para un demo.
- Impact: Cualquier cambio de UI, CSRF, límites de input o cabeceras de seguridad toca el mismo archivo que el flujo POST. No hay capa de request/response reutilizable ni plantilla extraíble.
- Fix approach: Extraer render a `src/` o `views/preview.php`, dejar en `public/index.php` solo bootstrap + dispatch. No añadir Magento ni un framework; mantener el conversor en `src/MarkdownConverter.php`.

**Constraint de PHP inconsistente con PHPUnit:**
- Issue: `composer.json` pide `"php": "^8.0"`. PHPUnit 10.5.64 en `composer.lock` requiere `php >=8.1`.
- Files: `composer.json`, `composer.lock`
- Why: El manifiesto se escribió para PHP 8.0; `require-dev` tiró de PHPUnit 10.
- Impact: `composer install` en PHP 8.0 falla en dependencias de desarrollo. El runtime real del test suite es 8.1+.
- Fix approach: Subir el constraint a `"php": "^8.1"` (o `"^8.2"` si ese es el runtime del equipo) y documentarlo en README. No bajar PHPUnit a 9 para "encajar" 8.0.

**Caché de PHPUnit no ignorada:**
- Issue: `.phpunit.result.cache` existe en la raíz y no está en `.gitignore`.
- Files: `.phpunit.result.cache`, `.gitignore`
- Why: PHPUnit 10 escribe caché por defecto; `.gitignore` solo cubre `/vendor/` y `/composer.phar`.
- Impact: El archivo de caché se puede commitear y generar ruido en diffs.
- Fix approach: Añadir `/.phpunit.result.cache` a `.gitignore`. No commitear el fichero.

**Sin scripts Composer ni punto de entrada documentado:**
- Issue: `composer.json` no define `scripts`. No hay `README.md` ni `CLAUDE.md` de proyecto.
- Files: `composer.json`
- Why: Repo demo mínimo, historial git vacío (branch `main` sin commits).
- Impact: No hay comando canónico (`composer test`). Un agente no sabe cómo arrancar el server (`php -S localhost:8080 -t public`) ni el constraint de no-BBDD.
- Fix approach: Añadir `"test": "phpunit"` en `composer.json` y un README con arranque, tests y el aviso de que no hay Magento ni BBDD.

## Known Bugs

**Enlaces `javascript:` / `data:` se renderizan clicables:**
- Symptoms: `[x](javascript:alert(1))` produce `<a href="javascript:alert(1)">`. Al pulsar el enlace en la vista previa se ejecuta script en el origen de la página.
- Files: `src/MarkdownConverter.php` (config del `Environment`), `public/index.php` (echo crudo de `$html` en `.preview`)
- Trigger: POST con markdown `[click](javascript:alert(1))` o `![](javascript:alert(1))` y clic en la preview.
- Workaround: No pulsar enlaces de la preview. No hay mitigación en código.
- Root cause: `league/commonmark` 2.10.0 deja `allow_unsafe_links` en `true` por defecto (`vendor/league/commonmark/src/Environment/Environment.php`). `MarkdownConverter` solo fija `html_input => escape`. `LinkRenderer` / `ImageRenderer` emiten `href`/`src` inseguros cuando el flag está activo.
- Blocked by: Nada. Fix: pasar `'allow_unsafe_links' => false` en el array del `Environment` en `src/MarkdownConverter.php` y cubrir con test en `tests/MarkdownConverterTest.php`.

**No hay bugs funcionales documentados en el conversor básico:**
- Symptoms: Headings, énfasis, listas y HTML crudo escapado se comportan según `tests/MarkdownConverterTest.php`.
- Trigger: Not applicable
- Workaround: Not applicable
- Root cause: La suite actual no falla. Los huecos están en seguridad HTTP y en esquemas de URL, no en el happy path de CommonMark core.

## Security Considerations

**Vista previa imprime HTML sin escapar:**
- Risk: XSS almacenado/reflejado en el origen PHP. El textarea sí usa `htmlspecialchars` (`public/index.php`); el div `.preview` hace `<?= $html ?>` sin escape.
- Files: `public/index.php`, `src/MarkdownConverter.php`
- Current mitigation: `html_input => escape` en `src/MarkdownConverter.php`. `tests/MarkdownConverterTest.php` (`testNoEjecutaHtmlCrudo`) comprueba que `<script>alert(1)</script>` no sobrevive como tag. El textarea se rellena con `$escapedMarkdown`.
- Recommendations: Mantener `html_input => escape`. Añadir `'allow_unsafe_links' => false`. No cambiar el echo de `$html` a `htmlspecialchars` (rompería la preview). Añadir CSP `default-src 'none'; style-src 'unsafe-inline';` (el CSS es inline en `public/index.php`) y `form-action 'self'`.

**POST sin CSRF ni autenticación:**
- Risk: Un sitio tercero puede forzar un POST al endpoint y hacer que un usuario vea HTML generado (y, con `javascript:` activo, ejecutar script al hacer clic).
- Files: `public/index.php` (form `method="post"` sin token)
- Current mitigation: Ninguna. La app no tiene sesión ni usuarios.
- Recommendations: Si se publica más allá de localhost, añadir token CSRF en el form de `public/index.php`. Para un demo local, documentar que el endpoint es abierto y no desplegarlo expuesto.

**Input Markdown sin techo:**
- Risk: POST de megabytes de Markdown satura CPU/memoria. `max_nesting_level` de CommonMark queda en `PHP_INT_MAX` (default del vendor).
- Files: `public/index.php` (lee `$_POST['markdown']` entero), `src/MarkdownConverter.php` (no pasa `max_nesting_level`)
- Current mitigation: Ninguna. Depende de `post_max_size` / `memory_limit` de PHP.
- Recommendations: Rechazar cuerpos por encima de un límite (p. ej. 100 KB) en `public/index.php` antes de convertir. Fijar `'max_nesting_level' => 100` (o similar) en `src/MarkdownConverter.php`.

**Cabeceras de seguridad ausentes:**
- Risk: Sin `X-Content-Type-Options`, `Referrer-Policy`, `Content-Security-Policy` ni `X-Frame-Options`, la preview se puede iframar y el CSS/JS inline queda abierto.
- Files: `public/index.php`
- Current mitigation: `charset=UTF-8` en el HTML. Nada más.
- Recommendations: Emitir cabeceras al inicio de `public/index.php` antes de cualquier output. No añadir cookies ni sesiones sin HTTPS.

**Secretos y BBDD:**
- Risk: No hay `.env`, credenciales ni conexión a MySQL en este repo. El riesgo real es que un agente "proteja" una BBDD Magento inexistente o, al contrario, introduzca credenciales por la regla stale.
- Files: `.cursor/rules/proyecto.mdc`, `composer.json`
- Current mitigation: No hay capa de datos. `.gitignore` no lista `.env*` (tampoco hay ficheros `.env`).
- Recommendations: No añadir BBDD. Si se añade config, ignorar `.env` y nunca commitear secretos. No conectar a ningún espejo de producción.

## Performance Bottlenecks

**Nuevo `Environment` + converter en cada POST:**
- Problem: Cada submit construye `Environment`, registra `CommonMarkCoreExtension` y crea `LeagueMarkdownConverter`.
- Files: `src/MarkdownConverter.php` (`__construct`), `public/index.php` (`new MarkdownConverter()`)
- Measurement: Not measured. Cinco tests de unidad en `.phpunit.result.cache` tardan ~0.03s en el caso más lento (`testConvierteHeading`).
- Cause: El conversor no se reutiliza entre requests (PHP-FPM/built-in server: un proceso por request de todos modos; el coste es setup, no I/O).
- Improvement path: Irrelevante en el built-in server. Si se pasa a un worker persistente, cachear el converter como servicio. No optimizar antes de medir.

**Conversión acotada solo por PHP:**
- Problem: Un documento Markdown enorme o muy anidado se parsea entero en un request síncrono.
- Files: `public/index.php`, `src/MarkdownConverter.php`
- Measurement: Not measured. No hay benchmarks ni logs de tiempo.
- Cause: Sin límite de bytes ni `max_nesting_level`.
- Improvement path: Límite de tamaño + nesting (ver Security). No añadir cola/job para un demo de un request.

## Fragile Areas

**Config de sanitización de CommonMark:**
- Files: `src/MarkdownConverter.php`
- Why fragile: La seguridad XSS del preview depende de dos claves del `Environment`. Solo `html_input` está fijada. El default de `allow_unsafe_links` es inseguro. El default de `html_input` en vendor es `allow` — si alguien borra la clave, el HTML crudo vuelve a ejecutarse.
- Common failures: Quitar o "simplificar" el constructor a `new LeagueMarkdownConverter()` sin `Environment`. Añadir extensiones (GFM, Attributes) sin revisar sanitización.
- Safe modification: Cualquier cambio al constructor debe ir acompañado de tests en `tests/MarkdownConverterTest.php` para: HTML crudo, `javascript:` y `data:`. No instanciar el converter de League sin el `Environment` configurado.
- Test coverage: Cubierto HTML crudo. No cubierto `javascript:`, imágenes inseguras, ni el front controller.

**`public/index.php` como único endpoint HTTP:**
- Files: `public/index.php`
- Why fragile: Routing, escape del textarea, echo de HTML y CSS viven juntos. Un error de escape en el textarea o un `echo` antes de cabeceras rompe CSRF/CSP futuros.
- Common failures: Sustituir `$escapedMarkdown` por `$markdown` en el textarea (XSS reflejado). Escapar `$html` (preview rota). Añadir output antes de `header()`.
- Safe modification: Cambiar markup solo tras un test HTTP o un smoke manual POST. No interpolar `$_POST` crudo en HTML.
- Test coverage: Cero tests sobre `public/index.php`.

**Regla Magento/BBDD vs árbol real:**
- Files: `.cursor/rules/proyecto.mdc`
- Why fragile: `alwaysApply: true`. Todo agente en este workspace hereda la prohibición de BBDD y el stack Magento.
- Common failures: Negarse a editar archivos válidos; buscar `vendor/magento`; inventar un módulo.
- Safe modification: Corregir la regla (ver Tech Debt). Hasta entonces, tratar Magento/BBDD como no aplicables: no hay schema ni credenciales en este repo.
- Test coverage: Not applicable

## Scaling Limits

**Servidor PHP built-in / un request a la vez:**
- Current capacity: Un proceso, un documento por POST. Sin caché, sin cola, sin workers.
- Limit: CPU/memoria del proceso PHP y `post_max_size`. Concurrencia = 1 en `php -S`.
- Symptoms at limit: Request lento o 500 por memory exhaust; el built-in server encola o rechaza.
- Scaling path: No escalar este demo. Si se necesita multi-usuario, no reutilizar `public/index.php` como está; añadir límites y un runtime (php-fpm) aparte. No hay BBDD que escalar.

**Superficie de producto:**
- Current capacity: Un formulario, un conversor, cinco tests.
- Limit: CommonMark core only (sin GFM, tablas, task lists). Extender el dialecto implica nuevas extensiones y nueva superficie XSS.
- Symptoms at limit: Markdown GFM se renderiza como texto plano o listas rotas.
- Scaling path: Añadir extensiones League de forma explícita en `src/MarkdownConverter.php` + tests de sanitización por extensión.

## Dependencies at Risk

**phpunit/phpunit 10.5.x vs constraint PHP 8.0:**
- Risk: Incompatibilidad de plataforma. PHPUnit 10 no instala en PHP 8.0; PHPUnit 10 está en mantenimiento, no en línea activa (11/12).
- Impact: `composer update` de `require-dev` puede tirar a PHPUnit 11 y exigir PHP más nuevo, o fallar en 8.0.
- Migration plan: Fijar `"php": "^8.1"` (o el runtime real). Pin explícito `"phpunit/phpunit": "^10.5"` hasta que se decida subir. Correr `./vendor/bin/phpunit` tras cada bump.

**league/commonmark 2.10.0:**
- Risk: Bajo. Paquete mantenido. El riesgo no es deprecación, sino defaults inseguros si se instancia sin config.
- Impact: Cambiar de major o resetear el `Environment` reabre XSS.
- Migration plan: Al actualizar, re-leer defaults de `html_input` y `allow_unsafe_links` en `vendor/league/commonmark/src/Environment/Environment.php` y re-ejecutar `tests/MarkdownConverterTest.php`. No sustituir por Parsedown/cebe.

**Ausencia de análisis estático:**
- Risk: No hay phpstan, psalm ni phpcs en `composer.json`.
- Impact: Regresiones de tipos/escape solo las pillan los 5 tests o revisión humana.
- Migration plan: Si el repo crece, añadir `phpstan/phpstan` en `require-dev` nivel 5 sobre `src/` y `public/`. No es bloqueante con el tamaño actual (`src/MarkdownConverter.php` ~29 líneas).

## Missing Critical Features

**README y comando de test:**
- Problem: No hay instrucciones de arranque, ni script Composer, ni descripción de que esto no es Magento.
- Current workaround: Leer `composer.json` + `public/index.php` + `.cursor/rules/proyecto.mdc`.
- Blocks: Onboarding y ejecución GSD sin adivinar el server.
- Implementation complexity: Baja. README + `"scripts": { "test": "phpunit" }` en `composer.json`.

**`allow_unsafe_links => false`:**
- Problem: El conversor no bloquea esquemas peligrosos.
- Current workaround: Confiar en que nadie pulse enlaces de la preview.
- Blocks: Preview segura en un origen compartido.
- Implementation complexity: Baja. Una clave en `src/MarkdownConverter.php` + un test.

**Límite de input y CSRF:**
- Problem: POST abierto e ilimitado.
- Current workaround: No exponer el puerto. Depender de `post_max_size`.
- Blocks: Despliegue mínimo responsable.
- Implementation complexity: Baja–media. Token en form + `strlen`/`mb_strlen` check en `public/index.php`.

**Cobertura HTTP / PHPUnit coverage:**
- Problem: `phpunit.xml` no define `<source>` / coverage. No hay test del front controller.
- Current workaround: Tests unitarios del conversor.
- Blocks: Detectar XSS del textarea o rotura del form en CI.
- Implementation complexity: Media. Añadir un test que incluya `public/index.php` vía output buffering o extraer el handler a una clase testeable.

**CI:**
- Problem: No hay `.github/workflows` ni otro pipeline. El repo aún no tiene commits.
- Current workaround: Correr PHPUnit a mano.
- Blocks: Gate automático post-execute.
- Implementation complexity: Baja una vez exista remote.

## Test Coverage Gaps

**Front controller HTTP:**
- What's not tested: Método GET vs POST, lectura de `$_POST['markdown']`, escape del textarea, echo de `$html`, markup del form.
- Files: `public/index.php`
- Risk: XSS en el textarea, preview vacía/rota, o CSRF token mal puesto pasan desapercibidos.
- Priority: High
- Difficulty to test: Media. Extraer un handler testeable es más limpio que incluir el script (emite HTML y asume SAPI).

**Esquemas de URL inseguros:**
- What's not tested: `javascript:`, `data:text/html`, y ofuscaciones (`java\tscript:`).
- Files: `src/MarkdownConverter.php`, `tests/MarkdownConverterTest.php`
- Risk: El default inseguro de CommonMark permanece; un refactor del constructor lo empeora.
- Priority: High
- Difficulty to test: Baja. Añadir asserts `assertStringNotContainsString('javascript:', …)` tras fijar `allow_unsafe_links`.

**Imágenes, blockquotes, código y anidación:**
- What's not tested: `![alt](url)`, fences, blockquotes, nesting profundo. GFM no aplica (no hay extensión).
- Files: `src/MarkdownConverter.php`, `tests/MarkdownConverterTest.php`
- Risk: Añadir GFM o Attributes sin tests de sanitización.
- Priority: Medium
- Difficulty to test: Baja para casos unitarios; media si se añade GFM.

**Coverage reporting:**
- What's not tested: `phpunit.xml` no habilita coverage. No hay umbral.
- Files: `phpunit.xml`
- Risk: No se ve que `public/index.php` está al 0%.
- Priority: Low
- Difficulty to test: Baja. Añadir `<source><include><directory>src</directory></include></source>` y, si se extrae el handler, incluirlo.

**Regresión de `html_input`:**
- What's not tested: El test de script cubre el síntoma, no que la clave siga en `escape` (vs `strip`/`allow`).
- Files: `src/MarkdownConverter.php`, `tests/MarkdownConverterTest.php`
- Risk: Cambiar a `allow` rompe XSS; cambiar a `strip` puede seguir siendo aceptable pero cambia output.
- Priority: Medium
- Difficulty to test: Baja. Mantener `testNoEjecutaHtmlCrudo` y no instanciar League sin `Environment`.

---

*Concerns audit: 2026-08-29*
*Update as issues are fixed or new ones discovered*
