# Architecture

Laravel package (PHP 8.5+, Laravel 13+) that emits everything a page `<head>`
needs: SEO/Open Graph/Twitter meta tags, canonical + hreflang links, site
verifications, a schema.org JSON-LD graph, tracking snippets (GTM, Facebook
Pixel, MS Clarity), plus a generated `robots.txt` with AI crawler policies
and an optional `llms.txt` endpoint.

Built on `spatie/laravel-package-tools`: `MetaTagsServiceProvider` registers
config, views (`meta-tags::`), the component under the `infernal` prefix
(`<x-infernal-meta-tags>`) plus a plain `<x-meta-tags>` alias
(`component.alias`), two singletons (`MetaTags`, `RobotsTxtGenerator`), the
`meta-tags:upgrade` command, and config-gated routes.

## Data flow

```
<x-meta-tags title description image type canonical updated-at
             breadcrumb article hreflang noindex schemas />
        │
        ▼
MetaTags component (src/Views/Components/MetaTags.php)
  thin shell — stores props, delegates everything to the service
        │
        ▼
MetaTags service (src/MetaTags.php, singleton)
  resolves each value: prop > config('meta-tags.*') > app config/route/URL
  public API: title, description, canonical, image, ogData, ogLocale(+Alternates),
  ogImage, twitterData, articleData, hrefLangLinks, robotsDirectives,
  verifications, standardMetas, gtm(+EnvParameters), facebookPixelId,
  msClarityId, aiMetas, llmsTxtUrl, humansTxtUrl, fediverseCreator,
  extraMetas/Links, organization, webSite, breadcrumbList, graph, toScript
        │
        ▼
meta-tags::components.meta-tags (blade + partials/)
  inline output: <title>, robots, description, verifications, credit metas
    (author/generator/designer/DC.*), canonical, hreflang, og:*, twitter:*,
    article:*, AI metas, link describedby (llms.txt), link author
    (humans.txt), extra_metas/links
  @pushOnce(config('meta-tags.stacks.json_ld'))    → JSON-LD graph
  @pushOnce(config('meta-tags.stacks.gtm_script')) → GTM <script>
  @pushOnce(config('meta-tags.stacks.gtm_noscript'))→ GTM <noscript>
  @pushOnce(config('meta-tags.stacks.facebook_pixel')) → FB Pixel
  @pushOnce(config('meta-tags.stacks.ms_clarity'))     → MS Clarity
  (stack value null → inline at component position)
```

Null semantics: `null` = "not emitted" for every config key and prop. A prop
set to `null` defers to config; a config `null` disables the tag.

Extension seam: service internals are `protected` — apps subclass `MetaTags`
and rebind `MetaTags::class` (the provider only binds when unbound). The
component, facade, `RobotsTxtController` and `EmitRobotsTagHeaders` all
resolve that abstract, so the subclass applies everywhere.

## Host-app contract

The package assumes the consuming app provides:

- Blade stacks matching `stacks.*` values (defaults: `head-js` in `<head>`,
  `js` before `</body>`, `top-body` after `<body>`), or remap/inline via config
- `config('app.name')` and `config('app.url')` — site name, schema URLs,
  `og:site_name` fallback
- a route named `breadcrumb.home_route` (default `home`) — the auto
  breadcrumb only appends the current page when not on it
- for `robots.txt`: `robots_txt.enabled = true` and **no** static
  `public/robots.txt` (a physical file is served before PHP ever runs)

## schema.org graph

`graph()` (spatie/schema-org v5) renders one JSON-LD `<script>` containing:

- `Organization` — config-driven name/legalName/alternateName/email/phone/
  url/sameAs/areaServed/slogan (`__()` translated), logo `ImageObject`,
  `PostalAddress`, `ContactPoint` with `OpeningHoursSpecification`;
  dropped entirely when `organization.enabled` is false
- `WebSite` — name, description, url, sameAs, `inLanguage` (app locale);
  gated by `website.enabled`
- `BreadcrumbList` — prop `BreadcrumbList` instance wins; else position 1 =
  app home, position 2+ = prop array entries, or the current page (skipped
  on the home route)
- any `Type`s passed via the `schemas` prop or `graph($schemas)` — host apps
  reuse `organization()` inside their own `blogPosting`/`jobPosting` nodes

## Indexing kill switch

`indexing.enabled` (`INDEXING_ENABLED`, default `false` — indexing is
opt-in) short-circuits every indexing surface when `false`:
`robotsDirectives()` returns `noindex_directives` unconditionally (meta tag
and `X-Robots-Tag` — the `noindex` prop cannot re-enable), a
`GET /sitemap.xml` route serving an empty urlset is registered (shadowing
the app's sitemap route; a static `public/sitemap.xml` still wins), and
`llms.txt` is suppressed (route and `<link>`) — no discovery manifest on a
hidden site. `RobotsTxtGenerator` deliberately stays permissive: a
`Disallow: /` would stop crawlers from ever reading the noindex signals,
leaving already-indexed URLs stuck ("Indexed, though blocked by robots.txt"
in Search Console). The publishable `ServeGeneratedRobotsTxt` middleware
intercepts `sitemap.xml` identically, independent of route order.

## robots.txt generation

`RobotsTxtGenerator::generate(?string $baseUrl)` builds the body:

1. `robots_txt.user_agents` — per-agent `Allow:`/`Disallow:` blocks
2. `ai.crawlers` map — `allow`/`disallow`/`null` per agent; the shipped
   preset blocks training crawlers and allows search/user-triggered ones,
   plus the shared `__usage_ai-training` token (`ai.usage_ai_training`)
3. `Sitemap:` lines — `robots_txt.sitemaps`: `null` → `{request
   host}/sitemap.xml`, `[]` → none, or an explicit list (relative entries
   resolved against the request scheme+host → multi-domain/tenant safe)
4. `Crawl-delay:` when set

Served three ways: auto-registered `GET /robots.txt` route
(`robots_txt.enabled`), publishable `ServeGeneratedRobotsTxt` middleware
(`vendor:publish --tag=meta-tags-middleware`), or directly via the generator.

## Known constraints

- `og:locale` requires `language_TERRITORY` (`fr_CA`) — dash locales are
  converted; a bare `fr` is emitted as-is (OGP tolerates it).
- `twitter:card` needs an image URL when `summary_large_image` is configured.
- `meta-tags:upgrade` only migrates the published config file; renamed blade
  props (`page-title` → `title`, `meta-image` → `image`,
  `custom-breadcrumb` → `breadcrumb`) are manual (see MIGRATION.md).
- schema-org v5 removed `Quantity`-typed props; `Type` is an interface —
  `getProperty`/`setProperty` live on `BaseType`.
