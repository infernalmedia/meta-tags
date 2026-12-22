<?php

return [
    /*
     * Alias registered for the component: <x-meta-tags> when set, or null to
     * only keep the guaranteed <x-infernal-meta-tags> prefix. Set to null if
     * your app already defines its own MetaTags component.
     */
    'component' => [
        'alias' => 'meta-tags',
    ],

    /*
     * Resolved title: prop > 'default' > config('app.name'). 'format' is only
     * applied when a real title is provided (avoids "App | App").
     */
    'title' => [
        'default' => null,
        'format' => '{app} | {title}',
    ],

    // Meta description: prop > this value > omitted.
    'description' => null,

    // true → <link rel="canonical" href="current URL">; string → that URL;
    // null/false → off. The component's canonical prop overrides.
    'canonical' => true,

    // Fallback image for og:image / twitter:image when the component's image
    // prop is not set. src null → no image tags emitted.
    'image' => [
        'src' => null,
        'width' => 1200,
        'height' => 630,
        'alt' => null,
        'type' => null,
    ],

    /*
     * Indexing is OFF unless explicitly enabled — set INDEXING_ENABLED=true
     * in the production .env. While off: <meta name="robots"> and
     * X-Robots-Tag emit noindex_directives and GET /sitemap.xml serves an
     * empty urlset. robots.txt stays permissive on
     * purpose — a Disallow would hide the noindex signals and prevent Google
     * from deindexing already-indexed URLs ("Indexed, though blocked").
     * The noindex prop cannot override it back on.
     *
     * Set per-deployment (.env) — works where env names are unreliable, e.g.
     * staging sites running APP_ENV=production.
     * Falls back to v1's SHOW_WEBSITE_TO_ROBOTS, itself defaulting to off.
     */
    'indexing' => [
        'enabled' => (bool) env('INDEXING_ENABLED', env('SHOW_WEBSITE_TO_ROBOTS', false)),
    ],

    'robots' => [
        // Base content of <meta name="robots"> (null → tag omitted).
        'directives' => 'index, follow',
        // Emitted instead when noindex applies (kill switch or noindex prop).
        'noindex_directives' => 'noindex, nofollow',
        // EmitRobotsTagHeaders middleware only acts when this is true.
        'header' => true,
    ],

    /*
     * Site credits as generic <meta name="…"> tags; null → omitted.
     * author is the only standard meta Google still reads (byline on
     * editorial content; pair it with Article.author JSON-LD). generator
     * is the de-facto "made by" convention (software semantics, repurposed
     * — no stack disclosure since you control the value). designer and the
     * Dublin Core pair are honorary signatures read by archival tools.
     * The component's author prop overrides meta.author per page.
     * Each key falls back to META_CREDIT — one variable when the same
     * signature applies everywhere.
     */
    'meta' => [
        'author' => env('META_AUTHOR', env('META_CREDIT')),
        'generator' => env('META_GENERATOR', env('META_CREDIT')),
        'designer' => env('META_DESIGNER', env('META_CREDIT')),
        'dc_creator' => env('META_DC_CREATOR', env('META_CREDIT')),
        'dc_publisher' => env('META_DC_PUBLISHER', env('META_CREDIT')),
    ],

    /*
     * Agency identity — feeds the humans.txt tokens {agency_url},
     * {agency_domain}, {agency_email}, {linkedin_agency_url} and
     * {fb_agency_url}. email renders with " [at] " instead of "@"
     * (harvester-obfuscation, matching humans.txt conventions).
     */
    'agency' => [
        'url' => env('AGENCY_URL'),
        'email' => env('AGENCY_EMAIL'),
        'linkedin' => env('AGENCY_LINKEDIN_URL'),
        'facebook' => env('AGENCY_FACEBOOK_URL'),
    ],

    'verification' => [
        'google' => env('GOOGLE_SITE_VERIFICATION'),
        'facebook' => env('FACEBOOK_DOMAIN_VERIFICATION'),
    ],

    'tracking' => [
        // Master switch: snippets emit only when enabled — an opt-in flag,
        // not inferred from APP_ENV (staging also runs APP_ENV=production).
        'enabled' => env('TRACKING_ENABLED', false),
        // GTM container id (GTM-XXXXXX); null → all GTM output off.
        'gtm' => env('GOOGLE_TAG_MANAGER'),
        // GTM Environments: only ever set on non-production deployments.
        'gtm_auth' => env('GOOGLE_TAG_MANAGER_AUTH'),
        'gtm_env' => env('GOOGLE_TAG_MANAGER_ENV'),
        'facebook_pixel' => env('FACEBOOK_PIXEL_ID'),
        'ms_clarity' => env('MS_CLARITY_ID'),
    ],

    'og' => [
        'type' => 'website',
        'site_name' => null, // → config('app.name')
        'locale' => null, // → app locale, language_TERRITORY (fr_CA)
        'locale_alternates' => [],
        'updated_time' => null, // ISO-8601 string; prop updated_at overrides
    ],

    'twitter' => [
        'card' => 'summary_large_image',
        'site' => null, // @handle
        'creator' => null, // @handle
    ],

    // Default article:* properties for type="article" pages; the component's
    // article prop merges over these.
    'article' => null,

    'social' => [
        // Public profile URLs → Organization/WebSite sameAs.
        'same_as' => [],
        'fediverse_creator' => null, // @handle@domain → <meta name="fediverse:creator">
    ],

    // Set 'enabled' => false to drop Organization from the JSON-LD graph.
    'organization' => [
        'enabled' => true,
        'id' => null, // → '{app.url}#organization' — reused by *Ref() helpers
        /*
         * schema.org @type for the node — null → 'Organization'. Name a
         * LocalBusiness subtype ('ProfessionalService', 'Store',
         * 'Restaurant', …) to make it eligible for Google's local business
         * rich result and unlock the geo/price_range/opening_hours
         * properties below (off-spec on a generic Organization).
         */
        'type' => null,
        'name' => null, // → config('app.name')
        'legal_name' => null,
        'alternate_name' => null,
        'founding_date' => null, // ISO-8601 date or year
        'knows_language' => [], // e.g. ['fr', 'en']
        'founder' => null, // person name → founder Person node
        'description' => null,
        'email' => null,
        'phone' => null,
        'logo' => [
            'src' => null,
            'width' => null,
            'height' => null,
        ],
        'image' => null,
        'address' => [
            'street' => [],
            'city' => null,
            'region' => null,
            'postal_code' => null,
            'country' => null,
        ],
        'opening_hours' => [
            'days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
            'start' => env('OPENING_HOURS_START'),
            'end' => env('OPENING_HOURS_END'),
        ],
        // LocalBusiness fields — emitted only when 'type' is a LocalBusiness
        // subtype. Google wants ≥5 decimal places on the coordinates.
        'geo' => [
            'latitude' => null,
            'longitude' => null,
        ],
        'price_range' => null, // e.g. '$$'
        'area_served' => null,
        'slogan' => null, // run through __()
        'same_as' => null, // → social.same_as
    ],

    // Set 'enabled' => false to drop WebSite from the JSON-LD graph.
    'website' => [
        'enabled' => true,
        'id' => null, // → '{app.url}#website'
        'name' => null, // → config('app.name')
        'description' => null,
        'same_as' => null, // → social.same_as
    ],

    'breadcrumb' => [
        'enabled' => true,
        'home_route' => 'home',
    ],

    // Keys = usage (stable), values = @stack names the host layout defines.
    // null → content rendered inline where the component sits.
    'stacks' => [
        'gtm_script' => 'head-js',
        'gtm_noscript' => 'top-body',
        'facebook_pixel' => 'head-js',
        'ms_clarity' => 'head-js',
        'json_ld' => 'js',
    ],

    // Arbitrary extra tags: [['name'|property' => ..., 'content' => ...]]
    'extra_metas' => [],
    // Arbitrary extra links: [['rel' => ..., 'href' => ..., 'type'? => ...]]
    'extra_links' => [],

    'ai' => [
        /*
         * robots.txt rules per AI crawler: 'allow' | 'disallow' | null
         * (null → agent omitted). The defaults implement a "block training,
         * allow search/user-triggered" policy — every entry is overridable,
         * e.g. staging can set the whole map to 'disallow'.
         */
        'crawlers' => [
            // Training / dataset crawlers
            'GPTBot' => 'disallow',
            'ClaudeBot' => 'disallow',
            'Claude-Agent' => 'disallow',
            'Google-Extended' => 'disallow',
            'Google-CloudVertexBot' => 'disallow',
            'Applebot-Extended' => 'disallow',
            'meta-externalagent' => 'disallow',
            'meta-externalads' => 'disallow',
            'CCBot' => 'disallow',
            'Bytespider' => 'disallow',
            'Amazonbot' => 'disallow',
            'MistralAI-Training' => 'disallow',
            'Diffbot' => 'disallow',
            'Webzio' => 'disallow',
            'Webzio-Extended' => 'disallow',
            'ImagesiftBot' => 'disallow',
            'HatchFeed' => 'disallow',
            'ScryBot' => 'disallow',
            'ElevenlabsCrawler' => 'disallow',
            'AgentTimes' => 'disallow',
            // Search index / user-triggered fetchers
            'OAI-SearchBot' => 'allow',
            'ChatGPT-User' => 'allow',
            'Claude-User' => 'allow',
            'Claude-SearchBot' => 'allow',
            'Google-Agent' => 'allow',
            'GoogleAgent-Mariner' => 'allow',
            'GoogleAgent-URLContext' => 'allow',
            'meta-webindexer' => 'allow',
            'meta-externalfetcher' => 'allow',
            'facebookexternalhit' => 'allow',
            'PerplexityBot' => 'allow',
            'Perplexity-User' => 'allow',
            'YouBot' => 'allow',
            'Applebot' => 'allow',
            'MistralAI-User' => 'allow',
            'MistralAI-Index' => 'allow',
            'DuckAssistBot' => 'allow',
            'Amzn-SearchBot' => 'allow',
            'Amzn-User' => 'allow',
            'PetalBot' => 'allow',
            'Timpibot' => 'allow',
        ],
        // Shared AI-training opt-out token (honored by Microsoft from Feb
        // 2027, Google "early 2027"; OpenAI/Anthropic committed).
        'usage_ai_training' => 'disallow', // 'disallow' | 'allow' | null
        'meta' => [
            // First vendor-backed page-level AI controls (Bing, from Feb 2027).
            'bing_ai_training' => null, // 'disallow'
            'bing_ai_grounding' => null, // 'disallow' | 'disallowextended'
            // TDMRep — legally meaningful under EU AI Act Art. 53.
            'tdm_reservation' => null, // 'all' | 'none'
            'tdm_policy' => null, // URL to a TDM policy file
        ],
    ],

    /*
     * IndexNow — ping Bing/Copilot when content changes so citations stay
     * fresh. key enables GET /{key}.txt (the verification file IndexNow
     * requires). Submit with `php artisan meta-tags:index-now {urls?*}` —
     * urls is the default list when the command gets no arguments (point it
     * at a closure/class resolving fresh URLs on your app if you want).
     */
    'indexnow' => [
        'key' => env('INDEXNOW_KEY'), // filename-safe token; null → off
        'host' => null, // → host of config('app.url')
        'endpoint' => 'https://api.indexnow.org/indexnow',
        'urls' => [],
    ],

    'robots_txt' => [
        // Registers GET /robots.txt (delete any static public/robots.txt).
        'enabled' => false,
        // Rules for the "User-agent: *" block (plus any extra named agents).
        'user_agents' => [
            '*' => [
                'disallow' => [],
                'allow' => [],
            ],
        ],
        // Emit the ai.crawlers map as additional user-agent blocks.
        'include_ai_crawlers' => true,
        // null → [ '{request host}/sitemap.xml' ]; [] → none; or URL list.
        'sitemaps' => null,
        'crawl_delay' => null,
    ],

    /*
     * Path to a humans.txt file: registers GET /humans.txt and emits
     * <link rel="author"> — the humans.txt convention for crediting the
     * team/agency behind the site. null → off. Not gated on
     * indexing.enabled: it's a credit for people who arrive, not a
     * discovery manifest.
     */
    'humans_txt' => null,
];
