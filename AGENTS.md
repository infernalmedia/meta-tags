# AGENTS.md

`infernalmedia/meta-tags` — Laravel package providing one Blade component,
`<x-infernal-meta-tags>`, that renders `<head>` meta tags (SEO, Open Graph,
Twitter Card, site verifications), a schema.org JSON-LD graph, and Google Tag
Manager snippets.

For internal data flow, the host-app contract, and known limitations, see
[ARCHITECTURE.md](ARCHITECTURE.md).

## Commands

- `composer analyse` — PHPStan level 5 via larastan (`src/` + `config/`)
- `composer format` — Laravel Pint
- No test suite exists (removed in 394ae37); `orchestra/testbench` is installed
  for future tests. CI (`.github/workflows/phpstan.yml`) runs PHPStan only.

## Layout

- `src/MetaTagsServiceProvider.php` — spatie/laravel-package-tools provider;
  registers config, views, and the component under the `infernal` prefix
- `src/Views/Components/MetaTags.php` — the component; all tag-building logic
  lives in its public methods
- `resources/views/components/meta-tags.blade.php` — the template; invokes the
  component's public methods as `$methodName()`
- `config/meta-tags.php` — every package setting; keys mix snake_case and
  camelCase, preserve existing names

## Gotchas

- Public component methods are the template's API: renaming one means updating
  the blade template, and vice versa.
- The template `@push`es into three Blade stacks the host layout must define:
  `head-js` (GTM script), `js` (JSON-LD), `top-body` (GTM noscript).
- Auto-generated breadcrumbs assume the host app names its homepage route
  `home`.
- Template leftovers from the spatie package skeleton: `composer.json` maps
  `database/factories/` and `workbench/app/` (absent) and declares a `MetaTags`
  facade alias (class doesn't exist); `MetaTags::DEFAULT_IMAGE` is unused; the
  README links a missing `CONTRIBUTING.md`.
