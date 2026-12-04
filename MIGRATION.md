# Migrating from v1 to v2

v2 is a rewrite: PHP 8.5+, Laravel 13+, a `MetaTags` service behind the
component, snake_case config keys, generated `robots.txt`/`llms.txt`, and AI
crawler policies.

## Automated config migration

Publish your v1 config first if you haven't (`vendor:publish
--tag=meta-tags-config`), then run:

```bash
php artisan meta-tags:upgrade            # rewrites config/meta-tags.php in place
php artisan meta-tags:upgrade --dry-run  # prints the result without writing
```

The command maps every v1 key to its v2 location, preserves your values (env
calls keep the old value as their fallback), and is idempotent. It does **not**
touch your blade views — see prop renames below.

## Config key map

| v1 key | v2 key | Notes |
| --- | --- | --- |
| `show_website_to_robots` | `indexing.enabled` | `false` → noindex meta+header, empty `/sitemap.xml`, `llms.txt` suppressed; `robots.txt` stays permissive so crawlers can read noindex and deindex. The `SHOW_WEBSITE_TO_ROBOTS` env var still works as fallback when `INDEXING_ENABLED` is unset, and the implicit `false` default is preserved — indexing stays opt-in |
| `enable_facebook_tracking` | *(gates)* | `false` → `verification.facebook` and pixel stay `null` |
| `enable_google_tag_tracking` | *(gates)* | `false` → `tracking.gtm` stays `null` |
| `googleSiteVerification` | `verification.google` | `env('GOOGLE_SITE_VERIFICATION', <old>)` |
| `facebookDomainVerification` | `verification.facebook` | idem |
| `googleTagManager` | `tracking.gtm` | idem |
| `googleTagManagerAuth` | `tracking.gtm_auth` | idem |
| `googleTagManagerEnv` | `tracking.gtm_env` | idem |
| `social_networks.default_image` | `image.src` | now also feeds `og:image:width/height` from `image.*` |
| `social_networks.facebook`, other URLs | `social.same_as[]` | profile URLs |
| `social_networks.twitter` (`@handle`) | `twitter.site` + `twitter.creator` | |
| `slogan` | `organization.slogan` | still run through `__()` |
| `opening_hours_start` / `opening_hours_end` | `organization.opening_hours.start` / `end` | days now configurable (`opening_hours.days`) |
| `organization.phone` | `organization.phone` | v1 bug fixed: it was read from `meta-tags.phone` and rendered `null` |
| `organization.address` | `organization.address.street` | now an array of lines |
| `organization.city` / `region` / `postal_code` / `country` | `organization.address.{city,region,postal_code,country}` | |

## Blade prop renames

| v1 | v2 |
| --- | --- |
| `page-title` | `title` |
| `meta-image` | `image` (string or `['src' =>, 'width' =>, 'height' =>, 'alt' =>]`) |
| `custom-breadcrumb` | `breadcrumb` (`BreadcrumbList` or `[['name' =>, 'url' =>]]`) |
| `description` | `description` (unchanged) |

New props: `type`, `canonical`, `updated-at`, `article`, `hreflang`, `noindex`,
`schemas`.

## Removed

- `<link rel="shortlink">` — never standardized, unused.
- `{app.url}/images/logo.png` default image — set `image.src` and
  `organization.logo.src` explicitly.
- Hardcoded Blade stacks — `stacks.*` now maps each feature to a stack name;
  `null` renders inline. Keep `@stack('head-js')`, `@stack('js')` and
  `@stack('top-body')` in your layout, or remap.
- The `MetaTags` facade alias pointing to a nonexistent class — the facade now
  proxies the real service (`Infernalmedia\MetaTags\MetaTags`).

## Behavior changes

- `og:locale` emits `fr_CA` (underscore) — v1 emitted `fr-CA`, invalid per OGP.
- `twitter:title` uses the resolved title — v1 omitted the tag without a prop.
- `canonical` is on by default (`URL::current()`); disable per page with
  `:canonical="false"` or globally via config.
- JSON-LD and GTM snippets are emitted via `@pushOnce` — safe to render the
  component twice.
- `<x-meta-tags>` is now also available (component alias — set
  `component.alias` to `null` if your app defines its own `MetaTags`).

## New in v2

- `MetaTags` service + facade for programmatic access (`graph()`,
  `organization()`, `webSite()`, `breadcrumbList()`, `toScript()`, …) —
  controllers can inject their own schema.org types.
- Generated `GET /robots.txt` (`robots_txt.enabled`) with per-agent AI crawler
  policies and `Sitemap:` lines; optional publishable middleware
  `ServeGeneratedRobotsTxt` (`vendor:publish --tag=meta-tags-middleware`) for
  the infernal-app pattern.
- Optional `GET /llms.txt` (`ai.llms_txt`) + `<link rel="describedby">`;
  starter file via `vendor:publish --tag=meta-tags-llms`.
- AI metas: `Bingbot` (`ai-training`/`ai-grounding`) and TDMRep
  (`tdm-reservation`/`tdm-policy`).
- `X-Robots-Tag` middleware (`EmitRobotsTagHeaders`),
  `og:image:width/height/alt`, `article:*`, `fediverse:creator`,
  `extra_metas`/`extra_links` escape hatches.
