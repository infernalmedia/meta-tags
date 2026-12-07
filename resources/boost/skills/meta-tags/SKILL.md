---
name: meta-tags
description: "Use when working on <head> output in a Laravel app using infernalmedia/meta-tags: the <x-meta-tags>/<x-infernal-meta-tags> Blade components, SEO/OG/Twitter/article meta tags, canonical and hreflang links, site verifications, the schema.org JSON-LD graph, tracking snippets (GTM, Facebook Pixel, MS Clarity), the indexing.enabled kill switch (INDEXING_ENABLED / SHOW_WEBSITE_TO_ROBOTS env), generated robots.txt with ai.crawlers policies, llms.txt and humans.txt endpoints, credit metas (author/generator/designer/DC.*), the meta-tags:upgrade command, or anything config/meta-tags.php. Do not use for generic HTML meta work in apps without this package."
license: MIT
metadata:
    author: infernalmedia
---

# Meta Tags

`infernalmedia/meta-tags` renders everything a page `<head>` needs. The public API is the `MetaTags` service (singleton, also via facade) plus a thin Blade component; every config key and prop defaults to `null` = "not emitted".

## Render a page's head

```blade
<x-meta-tags
    title="Services"              {{-- resolved: "{app} | {title}" --}}
    description="Page description"
    :image="['src' => asset('img/og.jpg'), 'width' => 1200, 'height' => 630]"
    type="article"
    :article="['author' => 'Jane', 'section' => 'Tech']"
    :breadcrumb="[['name' => 'Home', 'url' => '/'], ['name' => 'Services', 'url' => '/services']]"
/>
```

Use `<x-infernal-meta-tags>` if `component.alias` is `null` (app has its own `MetaTags` component). Other props: `canonical`, `updated-at`, `hreflang`, `author`, `noindex`, `schemas` (spatie/schema-org `Type`s appended to the graph).

Controllers can drive the same logic through `MetaTags::` (facade) or `app(MetaTags::class)`: `organization()`, `webSite()`, `breadcrumbList()`, `graph()`, `toScript()`.

## Config essentials

`config/meta-tags.php` (publish: `vendor:publish --tag=meta-tags-config`). snake_case keys, all overridable by `env()`:

- `meta.*` — credit tags `author`/`generator`/`designer`/`dc_creator`/`dc_publisher`; each env falls back to shared `META_CREDIT`
- `agency.*` — `url`/`email`/`linkedin`/`facebook`, feeding humans.txt tokens
- `indexing.enabled` — see warning below
- `robots_txt.*` — generated `GET /robots.txt` (opt-in: `enabled => true` + delete any static `public/robots.txt`); `ai.crawlers` maps agents to `allow`/`disallow`/`null`
- `ai.llms_txt` — path → `GET /llms.txt` + `<link rel="describedby">`
- `humans_txt` — path → `GET /humans.txt` + `<link rel="author">`; file may use `{author}` `{generator}` `{app_url}` `{agency_*}` `{twitter}` `{modified}` placeholders
- `stacks.*` — Blade stack names for snippet output (`null` → inline)

## Production warning

`indexing.enabled` defaults to `false`: `<meta name="robots">` + `X-Robots-Tag` emit `noindex, nofollow`, `/sitemap.xml` serves an empty urlset, `/llms.txt` is suppressed (robots.txt stays permissive on purpose so crawlers can read noindex and deindex). **Production `.env` must set `INDEXING_ENABLED=true`** (or v1's `SHOW_WEBSITE_TO_ROBOTS=true`) or the site gets deindexed.

## Upgrading v1 configs

`php artisan meta-tags:upgrade` rewrites a published v1 `config/meta-tags.php` in place (`--dry-run`, idempotent, keeps `env()` fallbacks). Blade prop renames (`page-title`→`title`, `meta-image`→`image`, `custom-breadcrumb`→`breadcrumb`) are manual — see MIGRATION.md.
