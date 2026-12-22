# Changelog

All notable changes to `meta-tags` will be documented in this file.

## 2.5.0 - 2026-12-22

### Added

- `organization.type` — names the schema.org `@type` of the organization
  node (`null` → `Organization`). Set a `LocalBusiness` subtype such as
  `ProfessionalService` to make the node eligible for Google's local
  business rich result (requires `name` + `address`, both already
  config-driven).
- `organization.geo` (`latitude`/`longitude` → `GeoCoordinates`) and
  `organization.price_range` (`priceRange`), plus top-level
  `openingHoursSpecification` — emitted only when `organization.type`
  resolves to a `LocalBusiness` subtype, since they are off-spec on a
  generic `Organization`.
- `service()`-built nodes with the default org provider are collected and
  linked from the organization node as `hasOfferCatalog` → `OfferCatalog`
  (`itemListElement` carries `@id`-typed refs when available). Services
  with a custom `provider` are not collected; services built after
  `graph()` renders are not listed.

## 2.4.0 - 2026-12-21

### Added

- `faqPage($questions, $props)` page builder — `[question => …, answer => …]`
  pairs become nested `Question`/`Answer` nodes in `mainEntity`, pre-wired
  to the WebSite and Organization `@id`s like the other page types. Value
  is AI citability and entity clarity; Google restricts FAQ rich results
  to government and health sites since 2023.

## 2.3.0 - 2026-12-21

### Added

- `tracking.enabled` (`TRACKING_ENABLED`, default `false`) — master switch
  for the GTM, Facebook Pixel and MS Clarity snippets. An explicit opt-in
  rather than an APP_ENV inference, since staging deployments also run
  `APP_ENV=production`; replaces wrapping snippets in a layout
  `App::environment('production')` check.

## 2.2.0 - 2026-12-21

### Added

- Stable `@id`s on `Organization` (`organization.id`, default
  `{app.url}#organization`) and `WebSite` (`website.id`, `{app.url}#website`),
  plus `organizationRef()`/`webSiteRef()` returning `['@id' => …]` — custom
  schema nodes now link the shared entities instead of duplicating them
- Organization fields: `founding_date`, `knows_language`, `founder`
  (Person node); `WebSite` gains `publisher` → Organization `@id`
- Page-level schema builders, each pre-wired into the graph and accepting
  a `$props` array merged over the defaults: `webPage()`/`aboutPage()`/
  `contactPage()`/`collectionPage()` (`@id`,`url`,`name`,`inLanguage`,
  `isPartOf` → WebSite, `about` → Organization), `service()` and
  `softwareApplication($props, 'software'|'web'|'mobile')` (`provider` →
  Organization — covers product pages: apps, SaaS, widgets),
  `article()`/`blogPosting()` (`publisher`, `mainEntityOfPage`,
  `inLanguage`)
- IndexNow: `indexnow.key` (`INDEXNOW_KEY`) serves the verification file at
  `GET /{key}.txt`; `meta-tags:index-now {urls?*}` submits URLs to
  `indexnow.endpoint` (default `api.indexnow.org`), falling back to the
  `indexnow.urls` config list

### Changed

- `robots.txt`: named AI crawler groups now inherit the `*` block's
  `Allow`/`Disallow` paths (RFC 9309 — a named group doesn't fall back to
  `*`), so global exclusions keep applying to every bot — including the
  `__usage_ai-training` group when the training policy is `allow`
- `ai.crawlers` preset: removed retired tokens (`FacebookBot`, `cohere-*`),
  added `Applebot` to the allowed search crawlers — aligned with the
  crawler lists vendors actually publish

### Removed

- `llms.txt` endpoint (`ai.llms_txt`, `GET /llms.txt`,
  `<link rel="describedby">`, publishable stub) — no major engine fetches it

## 2.1.0 - 2026-12-07

### Added

- Site credit metas (`meta.*`): `author` (the one standard meta Google
  still reads, prop-overridable per page), `generator`, `designer`,
  `DC.creator`, `DC.publisher` — each env falls back to the shared
  `META_CREDIT` variable
- `humans_txt`: `GET /humans.txt` route serving a configured file +
  `<link rel="author">`; starter via `vendor:publish --tag=meta-tags-humans`.
  `{author}`/`{generator}`/`{designer}`/`{dc_*}`/`{app_*}`/`{twitter}`/
  `{agency_*}`/`{modified}` placeholders resolve at serve time. Not gated on
  `indexing.enabled` — a credit for people, not discovery
- `agency.*` config (`url`, `email`, `linkedin`, `facebook`) feeding the
  humans.txt tokens; `{agency_email}` renders `@` as ` [at] ` and
  `{agency_domain}` derives the bare host from `agency.url`
- Laravel Boost skill at `resources/boost/skills/meta-tags` — auto-discovered
  by Boost when the package is a direct dependency of the host app

## 2.0.0 - 2026-12-04

Full rewrite. Requires PHP 8.5+ and Laravel 13+. See MIGRATION.md.

### Added

- `MetaTags` singleton service + working `MetaTags` facade — the component is
  now a thin shell; controllers can reuse `organization()`, `webSite()`,
  `breadcrumbList()`, `graph()`, `toScript()`
- `<x-meta-tags>` alias (configurable via `component.alias`)
- New props: `type`, `canonical`, `updated-at`, `article`, `hreflang`,
  `noindex`, `schemas`
- `canonical` link (on by default, `URL::current()`)
- `og:image:width/height/alt/type`, `og:locale:alternate` (derived from
  hreflang), `article:*` properties, `fediverse:creator`, `extra_metas` /
  `extra_links` escape hatches
- `EmitRobotsTagHeaders` middleware (`X-Robots-Tag`)
- `indexing.enabled` kill switch (default `false` — indexing is opt-in,
  matching v1 semantics; honors the legacy `SHOW_WEBSITE_TO_ROBOTS` env var
  as fallback) — forces `noindex` meta+header, serves an empty
  `GET /sitemap.xml`, suppresses `llms.txt`, and keeps `robots.txt`
  permissive so crawlers can read noindex and deindex
- Generated `GET /robots.txt` (`robots_txt.enabled`) — per-agent rules,
  AI crawler policy map (`ai.crawlers`), shared `__usage_ai-training` token,
  `Sitemap:` lines resolved against the request host, `Crawl-delay`
- Publishable `ServeGeneratedRobotsTxt` middleware
  (`vendor:publish --tag=meta-tags-middleware`)
- `GET /llms.txt` endpoint (`ai.llms_txt`) + `<link rel="describedby">`;
  starter file via `vendor:publish --tag=meta-tags-llms`
- AI metas: `Bingbot` `ai-training`/`ai-grounding`, TDMRep
  `tdm-reservation`/`tdm-policy`
- Facebook Pixel + Microsoft Clarity snippets
- `meta-tags:upgrade` command migrating a published v1 config (`--dry-run`,
  idempotent, keeps `env()` calls)
- PHPUnit + testbench suite, PHPStan level 8

### Changed

- All config keys are snake_case; `null` = "not emitted" everywhere
- Blade stacks are configurable via `stacks.*` (`null` → inline); snippets
  emitted via `@pushOnce`
- `og:locale` emits `fr_CA` (was invalid `fr-CA`)
- `twitter:title` uses the resolved title (was omitted without a prop)
- `og:updated_time` wired to the `updated-at` prop / `og.updated_time` config
- Organization schema: phone now read from `organization.phone` (v1 read a
  nonexistent `meta-tags.phone`); added email/legal_name/alternate_name,
  configurable opening-hours days, `area_served`, logo dimensions

### Removed

- `rel="shortlink"`, dead `DEFAULT_IMAGE` constant, hardcoded
  `{app.url}/images/logo.png` default, `show_website_to_robots` toggle
  (mapped to `robots.directives`)
- Props renamed: `page-title` → `title`, `meta-image` → `image`,
  `custom-breadcrumb` → `breadcrumb`

## 1.0.0

- initial release: `<x-infernal-meta-tags>` component emitting SEO/OG/Twitter
  tags, JSON-LD graph and GTM snippets
