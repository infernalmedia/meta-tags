# Architecture

Single-purpose Laravel package: one Blade view component that emits everything
a page `<head>` needs — SEO, Open Graph and Twitter Card meta tags, site
verifications, a schema.org JSON-LD graph, and Google Tag Manager (script and
noscript).

Built on `spatie/laravel-package-tools` (`MetaTagsServiceProvider` registers the
config file, the views namespace `meta-tags::`, and the component under the
`infernal` prefix → `<x-infernal-meta-tags>`).

## Data flow

```
<x-infernal-meta-tags description page-title meta-image custom-breadcrumb />
        │
        ▼
MetaTags component (src/Views/Components/MetaTags.php)
  constructor stores the four props; public get* methods read
  config('meta-tags.*'), config('app.*'), current URL/route/locale
        │
        ▼
meta-tags::components.meta-tags (resources/views/components/meta-tags.blade.php)
  inline output: <title>, robots, description, verifications, og:*, twitter:*
  @push('head-js')  → GTM <script>            (when tag tracking enabled)
  @push('js')       → {!! $getSchema() !!}    (schema.org JSON-LD)
  @push('top-body') → GTM <noscript> iframe   (when tag tracking enabled)
```

The component class holds no state beyond the four constructor props; every
getter recomputes from config on each call, and the template calls them
directly (`$getTitle()`, `$getSchema()`, …).

## Host-app contract

The package assumes the consuming app provides:

- three Blade stacks in its layout: `@stack('head-js')` inside `<head>`,
  `@stack('js')` before `</body>`, `@stack('top-body')` right after `<body>`
- a route named `home` (breadcrumb generation only emits a second
  `ListItem` when `Route::currentRouteName() !== 'home'`)
- `config('app.name')` and `config('app.url')` (site name, schema URLs, logo)
- an image at `{app.url}/images/logo.png` (schema logo + default og image)
- optional: a `BreadcrumbList` built with `spatie/schema-org` passed as
  `custom-breadcrumb` to override the auto breadcrumb

## Configuration surface

`config/meta-tags.php` (publishable via `meta-tags-config` tag). Keys mix
snake_case and camelCase — historical, keep as-is:

| Key | Env | Effect |
| --- | --- | --- |
| `show_website_to_robots` | `SHOW_WEBSITE_TO_ROBOTS` | `false` → renders `noindex nofollow` |
| `enable_facebook_tracking` | `ENABLE_FACEBOOK_TRACKING` | gates `facebook-domain-verification` |
| `enable_google_tag_tracking` | `ENABLE_GOOGLE_TAG_TRACKING` | gates all GTM output |
| `opening_hours_start` / `opening_hours_end` | `OPENING_HOURS_*` | schema `OpeningHoursSpecification` (Mon–Fri, hardcoded days) |
| `social_networks.*` | — | `default_image`, `facebook`, `twitter` (`@sameAs`, twitter site/creator) |
| `slogan` | — | passed through `__()` for the Organization slogan |
| `googleSiteVerification` | `GOOGLE_SITE_VERIFICATION` | verification meta |
| `facebookDomainVerification` | `FACEBOOK_DOMAIN_VERIFICATION` | verification meta |
| `googleTagManager` / `googleTagManagerAuth` / `googleTagManagerEnv` | `GOOGLE_TAG_MANAGER*` | GTM id + optional env-preview query params |
| `organization.*` | — | `postalAddress` + `contactPoint` data (phone, postal code, address, city, region, country) |

## schema.org graph

`getSchema()` builds a `Spatie\SchemaOrg\Graph` rendered as one JSON-LD
`<script>` containing:

- `Organization` — name, description, logo, address, contactPoint with opening
  hours, `sameAs` social links, translated slogan; `areaServed` is hardcoded
  to `North_America`
- `WebSite` — name, description, url, `sameAs`, `inLanguage` from app locale
- `BreadcrumbList` — custom one if provided, else position 1 = app home page,
  position 2 = current page (skipped on the `home` route)

## Known limitations

- `contactPoint`/`Organization.telephone` read `meta-tags.phone`, but the
  phone actually lives under `meta-tags.organization.phone` → renders `null`.
- `twitter:title` uses the raw `$pageTitle` prop instead of `getTitle()`, so
  the tag is omitted when no title is passed.
- `og:updated_time` is always `null` (tag skipped).
- `DEFAULT_IMAGE` const, `meta-tags.phone` reads, and the `composer.json`
  autoload/alias entries listed in AGENTS.md are dead code.
- GTM environment name is spelled `getGoogleTagManagerEnvironnement`.
- No tests; verification is PHPStan level 5 + Pint only.
