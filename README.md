# Laravel Meta-Tags Automatic Generation

[![Latest Version on Packagist](https://img.shields.io/packagist/v/infernalmedia/meta-tags.svg?style=flat-square)](https://packagist.org/packages/infernalmedia/meta-tags)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/infernalmedia/meta-tags/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/infernalmedia/meta-tags/actions?query=workflow%3Atests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/infernalmedia/meta-tags/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/infernalmedia/meta-tags/actions?query=workflow%3Afix-php-code-style-issues.yml+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/infernalmedia/meta-tags.svg?style=flat-square)](https://packagist.org/packages/infernalmedia/meta-tags)

A Laravel package that generates everything a page `<head>` needs: SEO,
Open Graph and Twitter Card meta tags, canonical and hreflang links, site
verifications, a schema.org JSON-LD graph (Organization, WebSite,
BreadcrumbList + your own types), analytics snippets (GTM, Facebook Pixel,
Microsoft Clarity), and — optionally — a generated `robots.txt` with AI
crawler policies and IndexNow submission.

Requires PHP 8.5+ and Laravel 13+. Upgrading from v1? See [MIGRATION.md](MIGRATION.md).

```blade
<head>
    <x-meta-tags :title="$pageTitle ?? null"
                 :description="$pageDescription ?? null"
                 :image="$seoImage ?? null"
                 :breadcrumb="$breadcrumb ?? null" />
</head>
```

## Installation

```bash
composer require infernalmedia/meta-tags
php artisan vendor:publish --tag="meta-tags-config"
```

Optionally publish the views:

```bash
php artisan vendor:publish --tag="meta-tags-views"
```

## Usage

Two tags are registered: `<x-meta-tags>` (alias, disable via
`component.alias`) and the guaranteed `<x-infernal-meta-tags>`.

Every prop is nullable — `null` falls back to config, then to nothing emitted.

| Prop | Type | Effect |
| --- | --- | --- |
| `title` | `?string` | Page title; formatted via `title.format` (`'{app} | {title}'`) |
| `description` | `?string` | `meta[name=description]` + `og:`/`twitter:` descriptions |
| `image` | `string\|array` | `og:image`/`twitter:image`, merged over `image.*` config defaults |
| `type` | `?string` | `og:type` (`website`, `article`, …) |
| `canonical` | `string\|bool\|null` | Canonical link; `false` disables |
| `updated-at` | `Carbon\|string` | `og:updated_time` |
| `breadcrumb` | `BreadcrumbList\|array` | Custom breadcrumb (`[['name'=>, 'url'=>]]`) |
| `article` | `?array` | `article:*` properties |
| `hreflang` | `?array` | `locale => url` map (`x-default` emitted last) |
| `noindex` | `?bool` | Forces `noindex, nofollow` |
| `schemas` | `Type\|Type[]` | Extra schema.org types added to the JSON-LD graph |

### Programmatic access

The `MetaTags` service (and `MetaTags` facade) exposes the same logic —
useful in controllers to reuse the Organization/WebSite nodes inside your
own schemas:

```php
use Infernalmedia\MetaTags\MetaTags;
use Spatie\SchemaOrg\Schema;

Route::get('/blog/{post}', function (MetaTags $meta) {
    $graph = $meta->graph(
        $meta->blogPosting(['headline' => '…', 'author' => Schema::person()->name('Jane')]),
        breadcrumb: [['name' => 'Blog', 'url' => '/blog']],
    );

    return view('post', ['schema' => $graph->toScript()]);
});
```

### Schema builders

Beyond `organization()`, `webSite()` and `breadcrumbList()`, the service
ships builders for the common page-level types — each pre-wired into the
graph via stable `@id`s, so `publisher`/`provider`/`isPartOf` reference the
entity instead of duplicating it:

- `webPage()` / `aboutPage()` / `contactPage()` / `collectionPage()` —
  `@id`+`url` = current URL, `name`, `inLanguage`, `isPartOf` → WebSite,
  `about` → Organization
- `service()` — `provider` → Organization
- `softwareApplication($props, 'software'|'web'|'mobile')` —
  `SoftwareApplication`/`WebApplication`/`MobileApplication`, `provider` →
  Organization (product pages: apps, SaaS, widgets)
- `article()` / `blogPosting()` — `publisher` → Organization,
  `mainEntityOfPage` and `inLanguage` prefilled
- `faqPage($questions, $props)` — `[question => …, answer => …]` pairs
  become nested `Question`/`Answer` nodes in `mainEntity` (AI citability;
  Google limits FAQ rich results to government and health sites)

Every builder takes a `$props` array merged over the defaults (spatie
`setProperty` semantics, `snake_case` or `camelCase` keys). For custom
nodes, `organizationRef()` / `webSiteRef()` return `['@id' => …]` arrays
to link your own types to the shared entities.

### robots.txt

Set `robots_txt.enabled` to `true` to register `GET /robots.txt` (delete any
static `public/robots.txt`). The generated file contains:

- your `robots_txt.user_agents` rules (defaults to a permissive `*` block),
- AI crawler policies from `ai.crawlers` — default preset blocks training
  crawlers (`GPTBot`, `ClaudeBot`, `CCBot`, `Bytespider`, `Google-Extended`, …)
  while allowing search/user-triggered agents (`OAI-SearchBot`,
  `PerplexityBot`, …). Every entry accepts `allow`/`disallow`/`null`.
  Named AI groups inherit the `*` block's `Allow`/`Disallow` paths (RFC
  9309: a named group doesn't fall back to `*`), so your site's global
  exclusions keep applying to every bot,
- the shared `__usage_ai-training` token,
- `Sitemap:` lines (defaults to `{request host}/sitemap.xml` — multi-domain
  safe).

Prefer a middleware (e.g. to intercept other paths too)? Publish ours:

```bash
php artisan vendor:publish --tag="meta-tags-middleware"  # app/Http/Middleware/ServeGeneratedRobotsTxt.php
```

### IndexNow

[IndexNow](https://www.indexnow.org/) pings Bing (and Copilot's grounding
index) when content changes so citations stay fresh. Set `indexnow.key`
(`INDEXNOW_KEY` env — any filename-safe token): the package serves the
required verification file at `GET /{key}.txt`. Submit URLs on deploy or
publish:

```bash
php artisan meta-tags:index-now https://example.com/new-page
php artisan meta-tags:index-now   # submits the indexnow.urls default list
```

`indexnow.host` defaults to the host of `app.url`; `indexnow.endpoint`
points at `api.indexnow.org`.

### AI page-level controls

`ai.meta.*` emits the vendor-backed controls: `Bingbot` `ai-training` /
`ai-grounding` directives and TDMRep `tdm-reservation` / `tdm-policy`.

### Site credits

`meta.*` emits generic `<meta name>` credit tags — `author` (the one
standard meta Google still reads), `generator` (the de-facto "made by"
convention), `designer`, `DC.creator` and `DC.publisher`. Each env var
(`META_AUTHOR`, …) falls back to the shared `META_CREDIT`, so one variable
signs the whole site. The `author` component prop overrides `meta.author`
per page — e.g. article authors.

`humans_txt` points to a file served as `GET /humans.txt` (the humans.txt
convention for team/agency credits) and emits `<link rel="author">`.
Placeholders are resolved at serve time: `{author}`, `{generator}`,
`{designer}`, `{dc_creator}`, `{dc_publisher}` (the `meta.*` values),
`{app_name}`, `{app_url}`, `{agency_url}` / `{agency_domain}` / `{agency_email}` / `{linkedin_agency_url}` / `{fb_agency_url}` (`agency.*` config / `AGENCY_*` envs — `{agency_domain}` is the bare host of `agency.url`; `{agency_email}` renders `name@domain` as `name [at] domain`), `{twitter}` (`twitter.creator` — the TEAM section credits the builders), and `{modified}` (the file's own mtime —
`Last update:` tracks edits automatically). It stays live when indexing is
off — it's for people who arrive, not for discovery:

```bash
php artisan vendor:publish --tag="meta-tags-humans"  # starter humans.txt
```

### Stacks

Snippets are pushed to Blade stacks via `@pushOnce`. `stacks.*` maps each
feature to a stack your layout defines (`null` → rendered inline):

```php
'stacks' => [
    'gtm_script' => 'head-js',
    'gtm_noscript' => 'top-body',
    'facebook_pixel' => 'head-js',
    'ms_clarity' => 'head-js',
    'json_ld' => 'js',
],
```

### Indexing kill switch

`indexing.enabled` (`INDEXING_ENABLED` env) is the indexing kill switch —
**off by default**, so sites don't index until `INDEXING_ENABLED=true` is set
in the deployment's `.env` (opt-in, matching v1's `show_website_to_robots`
semantics; the legacy `SHOW_WEBSITE_TO_ROBOTS` env var is honored as a
fallback). It doesn't rely on `APP_ENV`, so it also protects staging sites
that run `APP_ENV=production`. While off:

- `<meta name="robots">` and `X-Robots-Tag` emit `robots.noindex_directives`
  everywhere (the `noindex` prop can't turn it back on),
- `robots.txt` stays **permissive** — a `Disallow` would hide the noindex
  signals and prevent deindexing ("Indexed, though blocked by robots.txt"
  in Search Console); AI-crawler rules and `Sitemap:` lines still apply,
- `GET /sitemap.xml` serves an empty urlset — the route is only registered
  in this state, so it shadows the app's real sitemap (a static
  `public/sitemap.xml` still wins, as for `robots.txt`),
- `ServeGeneratedRobotsTxt` intercepts `sitemap.xml` the same way, with no
  dependence on route order.

### Middleware

`Infernalmedia\MetaTags\Http\Middleware\EmitRobotsTagHeaders` adds
`X-Robots-Tag` (same directives as the meta tag) to any response — register
it where needed; gated by `robots.header`.

### Extending

Every building block on the service is `public` or `protected` — subclass it
and rebind the container to customize any piece (the provider respects an
existing binding, so bind in `register()` or `boot()`):

```php
use Infernalmedia\MetaTags\MetaTags;

class AppMetaTags extends MetaTags
{
    protected function organizationLogo(): ?ImageObject
    {
        return Schema::imageObject()->url(asset('images/logo.png'));
    }
}

// AppServiceProvider
$this->app->singleton(MetaTags::class, fn () => new AppMetaTags);
```

The component, facade, controllers and middleware all resolve
`MetaTags::class`, so the subclass is used everywhere.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Jean Lalande](https://github.com/jlalande)
- [Guillaume Ernst](https://github.com/guillaume-infernal)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
