# AGENTS.md

`infernalmedia/meta-tags` — Laravel package (PHP 8.5+, Laravel 13+) providing
the `<x-meta-tags>` / `<x-infernal-meta-tags>` Blade components for `<head>`
meta tags (SEO, Open Graph, Twitter Card, verifications), a schema.org
JSON-LD graph, tracking snippets (GTM, Facebook Pixel, MS Clarity), a
generated `robots.txt` with AI crawler policies, and IndexNow submission.

For data flow, the host-app contract, and the config reference, see
[ARCHITECTURE.md](ARCHITECTURE.md). v1 → v2 upgrade path: [MIGRATION.md](MIGRATION.md).

## Commands

- `composer test` — PHPUnit 13 + orchestra/testbench (`tests/`, 125 tests)
- `composer analyse` — PHPStan level 8 via larastan (`src/`, `config/`,
  `tests/`); needs `--memory-limit=2G` on this codebase
- `composer format` — Laravel Pint

CI (`.github/workflows/`) runs PHPStan (phpstan.yml) and the test suite
(tests.yml), both on PHP 8.5.

## Layout

- `src/MetaTags.php` — the service (singleton): all tag-building logic
  (`title()`, `ogData()`, `robotsDirectives()`, `organization()`,
  `webSite()`, `breadcrumbList()`, `graph()`, `toScript()`, …) plus schema
  builders (`webPage()`/`aboutPage()`/`contactPage()`/`collectionPage()`,
  `service()`, `softwareApplication()`, `article()`/`blogPosting()`) and
  `@id` refs (`organizationRef()`, `webSiteRef()`). This is the API — the
  component and facade are thin shells around it.
- `src/Views/Components/MetaTags.php` — component: props only, delegates to
  the service.
- `resources/views/components/meta-tags.blade.php` + `partials/` — template;
  pushes via `@pushOnce` into stacks named by `stacks.*` config.
- `src/Support/RobotsTxtGenerator.php` — builds the robots.txt body from
  `robots_txt.*` + `ai.crawlers` config (host-aware via the request URL).
- `src/Http/Controllers/{RobotsTxtController,HumansTxtController,IndexNowKeyController}.php` —
  config-gated routes registered in the provider.
- `src/Http/Middleware/EmitRobotsTagHeaders.php` — optional `X-Robots-Tag`.
- `stubs/` — publishable `ServeGeneratedRobotsTxt` middleware and
  `humans.txt` starter.
- `resources/boost/skills/meta-tags/` — Laravel Boost skill, auto-discovered
  by Boost in host apps (must ship in the dist — do not export-ignore).
- `src/Console/Commands/UpgradeConfigCommand.php` — `meta-tags:upgrade`
  (v1→v2 config rewrite, `--dry-run`, idempotent).
- `src/Console/Commands/IndexNowCommand.php` — `meta-tags:index-now`
  (URL submission to Bing/IndexNow).
- `config/meta-tags.php` — snake_case keys, `null` = not emitted.
- `docs/` — `v2-spec.md` (v2 design), `veille-v2.md` (AI-search watch),
  `research.md` (Dec 2026 primary-source report behind the AI crawler
  policies and schema builders).

## Gotchas

- `spatie/schema-org` v5: `Type` is an interface — `getProperty`/`setProperty`
  live on `BaseType`, generated methods like `logo()` on concrete classes.
  Service methods return concrete types (`?Organization`, `?WebSite`), tests
  use `getProperty()` (no `__get` magic).
- `null` semantics: every config key and prop accepts `null` = "not emitted".
- Routes `/robots.txt`, `/humans.txt` and `/{indexnow.key}.txt` are
  registered in `packageBooted` from config — a static `public/robots.txt`
  always wins over the route.
- In tests, provider boot-time config must be set before boot; to re-read
  config mid-test, re-register with `app()->register(Provider::class, force: true)`.
- larastan resolves `config()`/`config()->set()` to literal values — assertions
  on dynamically-set values may need non-`assertSame` checks.
- `robots_txt` is opt-in (`enabled: false`); `canonical` is on by default.
- `component.alias` registers `<x-meta-tags>` — set `null` if the host app has
  its own `MetaTags` component.
- Extensibility seam: `src/MetaTags.php` internals are `protected` (not
  `private`) so apps subclass and rebind `MetaTags::class`; the provider skips
  its singleton when the abstract is already bound.
