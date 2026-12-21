# meta-tags v2 — spec

Decisions from grilling rounds 1–2 (2026-12-04). Target: `infernalmedia/meta-tags` 2.0,
breaking major. PHP `^8.5`, `illuminate/contracts ^13`, package-tools `^1.93`,
schema-org `^5.0`. Toolchain: testbench `^11` + PHPUnit, larastan `^3` level 8, Pint.
No Rector.

## Public surface

- Blade component `<x-meta-tags>` **and** `<x-infernal-meta-tags>` (v1 compat).
  Short alias gated by `component.alias` config (default `'meta-tags'`, `null` = prefix
  only — avoids silently shadowing an app's own `MetaTags` component).
- `Infernalmedia\MetaTags\MetaTags` service (container-bound) — the deep module.
  Public API: `title()`, `description()`, `canonical()`, `ogData()`, `ogImage()`,
  `twitterData()`, `articleData()`, `robotsDirectives()`, `verifications()`,
  `gtm()`, `aiMetas()`, `graph()`, `organization()`, `webSite()`, `breadcrumbList()`,
  `toScript()`. `graph()` returns the `Graph` so host code can add types then render —
  replaces the app's `new MetaTags()` hack.
- `Infernalmedia\MetaTags\Facades\MetaTags` real facade (restores composer alias).
- Thin component class `Views\Components\MetaTags`: stores props, delegates to service.
- Routes (config-gated): `GET /robots.txt`, `GET /llms.txt`.
- Console: `meta-tags:upgrade` (v1 config → v2, `--dry-run`, idempotent).
- Publishable middleware stub `ServeGeneratedRobotsTxt` (`vendor:publish
  --tag=meta-tags-middleware` → `app/Http/Middleware`, namespace `App\Http\Middleware`).
- Optional vendor middleware `Http\Middleware\EmitRobotsTagHeaders` — sets
  `X-Robots-Tag` with the computed directives (covers non-HTML responses).

## Component props (all nullable)

`title`, `description`, `image` (string|array `{src,width,height,alt,type}`),
`type` (`'website'|'article'`), `canonical` (string|false|null),
`updated_at` (string|Carbon → `og:updated_time`), `breadcrumb`
(`BreadcrumbList|array{name,url}[]`), `article` (array → `article:*`),
`hreflang` (array `locale => url`, incl. `x-default`), `noindex` (bool),
`schemas` (`Type|array<Type>` added to the Graph).
Old prop names are NOT aliased — MIGRATION.md + command warnings cover the rename
(`page-title→title`, `meta-image→image`, `custom-breadcrumb→breadcrumb`).

## config/meta-tags.php — all snake_case, every leaf nullable

```php
'component' => ['alias' => 'meta-tags'],
'title'     => ['default' => null, 'format' => '{app} | {title}'],  // format skipped when title = app.name
'description' => null,                    // prop → config → omit
'canonical' => true,                      // true → URL::current(); string URL; null/false → off; prop overrides
'image'     => ['src' => null, 'width' => 1200, 'height' => 630, 'alt' => null, 'type' => null],
'robots'    => [
    'directives' => 'index, follow',
    'noindex_directives' => 'noindex, nofollow',
    'noindex_environments' => ['local', 'staging', 'development', 'testing'],
    'header' => true,                     // EmitRobotsTagHeaders middleware reads this
],
'verification' => ['google' => env('GOOGLE_SITE_VERIFICATION'), 'facebook' => env('FACEBOOK_DOMAIN_VERIFICATION')],
'tracking' => [
    'gtm' => env('GOOGLE_TAG_MANAGER'), 'gtm_auth' => env('GOOGLE_TAG_MANAGER_AUTH'), 'gtm_env' => env('GOOGLE_TAG_MANAGER_ENV'),
    'facebook_pixel' => env('FACEBOOK_PIXEL_ID'), 'ms_clarity' => env('MS_CLARITY_ID'),
],
'og' => ['type' => 'website', 'site_name' => null, 'locale' => null /* → app locale, fr_CA */,
         'locale_alternates' => [], 'updated_time' => null],
'twitter' => ['card' => 'summary_large_image', 'site' => null, 'creator' => null],
'article' => null,                        // ['publisher','author','section','tag','published_time','modified_time']
'social' => ['same_as' => [], 'fediverse_creator' => null],
'organization' => [
    'name' => null, 'legal_name' => null, 'alternate_name' => null, 'description' => null,
    'email' => null, 'phone' => null,
    'logo' => ['src' => null, 'width' => null, 'height' => null], 'image' => null,
    'address' => ['street' => [], 'city' => null, 'region' => null, 'postal_code' => null, 'country' => null],
    'opening_hours' => ['days' => ['Monday','Tuesday','Wednesday','Thursday','Friday'],
                        'start' => env('OPENING_HOURS_START'), 'end' => env('OPENING_HOURS_END')],
    'area_served' => null, 'slogan' => null /* __() */, 'same_as' => null /* → social.same_as */,
],
'website' => ['name' => null, 'description' => null, 'same_as' => null],
'breadcrumb' => ['enabled' => true, 'home_route' => 'home'],
'stacks' => ['gtm_script' => 'head-js', 'gtm_noscript' => 'top-body',
             'facebook_pixel' => 'head-js', 'json_ld' => 'js'],
'extra_metas' => [],                      // [['name'|property' => x, 'content' => y]]
'ai' => [
    'crawlers' => [ /* default map below */ ],
    'usage_ai_training' => 'disallow',    // __usage_ai-training group in robots.txt
    'meta' => ['bing_ai_training' => null /* 'disallow' */,
               'bing_ai_grounding' => null /* 'disallow'|'disallowextended' */,
               'tdm_reservation' => null /* 'all'|'none' */, 'tdm_policy' => null /* URL */],
    'llms_txt' => null,                   // null=off; string = file path served at /llms.txt + <link rel=alternate>
],
'robots_txt' => [
    'enabled' => false,
    'user_agents' => ['*' => ['disallow' => [], 'allow' => []]],
    'include_ai_crawlers' => true,
    'sitemaps' => null,                   // null → [{app.url}/sitemap.xml]
    'crawl_delay' => null,
],
```

Null semantics: `null` = not emitted / disabled, everywhere (props and config).

## AI crawler defaults (`ai.crawlers`)

`disallow`: GPTBot, OAI-AdsBot, ClaudeBot, Claude-Agent, Google-Extended,
Applebot-Extended, Meta-ExternalAgent, Meta-ExternalFetcher, FacebookBot,
CCBot, Bytespider, cohere-training-data-crawler, Timpibot, ImagesiftBot,
MistralAI-Training, Diffbot, PetalBot.
`allow`: OAI-SearchBot, ChatGPT-User, Claude-User, Claude-SearchBot, Google-Agent,
PerplexityBot, Perplexity-User, YouBot, DuckAssistBot, MistralAI-User,
MistralAI-Index, Amazonbot.
Every entry overridable to `allow`/`disallow`/`null` (staging can block the
"allow" group too). Dead tokens dropped: anthropic-ai, Claude-Web, FacebookBot→kept
only in training list per current docs — verify at impl time against veille-v2.md.

## robots.txt generation

`Support\RobotsTxtGenerator`: `User-agent:` blocks (`*` rules + per-crawler
disallow), `__usage_ai-training` shared token group, `Sitemap:` lines,
optional `Crawl-delay`. Route `GET /robots.txt` when `robots_txt.enabled`.
Doc + publish-time warning: a static `public/robots.txt` wins over the route —
delete it. Middleware `ServeGeneratedRobotsTxt` = same generator, publishable.

## Blade template

Null-gated emission throughout; `@pushOnce($stacks[...])` with configured stack
names; `null` stack → inline at component location. Emits: title, description,
canonical, robots (computed), verifications, og:* (+image dims/alt, locale fr_CA,
locale:alternate, updated_time), twitter:* (+image:alt), article:*, hreflang,
bingbot/tdm metas, llms link, fediverse:creator, extra_metas, GTM (+noscript),
facebook pixel, ms clarity, JSON-LD graph.
Fixes: `fr-CA`→`fr_CA`; `meta-tags.phone`→`organization.phone`; twitter:title
uses resolved title; drops `shortlink`, `DEFAULT_IMAGE`, `show_website_to_robots`.

## meta-tags:upgrade

Reads published `config/meta-tags.php` (v1 camelCase) → maps to v2 structure →
renders new file from stub; env-backed keys keep `env('X', <old resolved>)`.
`--dry-run` prints the would-be file; idempotent (skips if already v2-shaped).
Key map: `show_website_to_robots=false` → `robots.directives='noindex, nofollow'`;
`enable_*_tracking` gates → null/id values; `social_networks.default_image` →
`image.src`; `social_networks.*` → `social.same_as`/`twitter.site`; `slogan`,
`opening_hours_*`, `organization.*` → nested `organization`. Warns to republish
views and rename props in host blades.

## Test suite (full — PHPUnit + testbench ^11)

Component render (every emitted tag family, null gating, env noindex, stacks
custom/inline), service unit tests (resolution order, graph contents, public
schema reuse), robots.txt + llms.txt routes, upgrade command (mapping, dry-run,
idempotent, env preservation), facade/binding. phpstan level 8 + Pint.

## Docs & cleanup

README v2 rewrite, MIGRATION.md (upgrade steps + key/prop map + removed list),
ARCHITECTURE/AGENTS refresh, CHANGELOG entry. composer.json already bumped;
dead autoloads/alias removed.
