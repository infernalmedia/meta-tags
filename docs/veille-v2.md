# Veille technologique — meta-tags v2

Technology watch for the v2 redesign of `infernalmedia/meta-tags`.
Researched on **December 4, 2026** against primary sources (vendor docs, specs, Packagist/GitHub releases). All claims cite their source.

## Summary

- **AI crawler control is a `robots.txt` problem, not a `<head>` problem.** Every AI vendor that documents an opt-out uses robots.txt user-agent tokens. A `<head>` package can only ship a *generator/template* for robots.txt as a bonus — or stay out of it entirely.
- **The AI opt-out landscape shifted in Oct–Nov 2026**: Microsoft, Google, OpenAI and Anthropic are converging on the shared `__usage_ai-training` robots.txt token (Microsoft honors it from **Feb 1, 2027**, Google "early 2027"). Bing adds page-level `<meta name="Bingbot" content="ai-training:disallow">` / `ai-grounding:disallow` — the first vendor-backed page-level AI control worth emitting.
- **`noai`/`noimageai` remain vendorless.** No AI operator documents honoring them; Meta explicitly calls them "non-standard formats". Do not emit by default.
- **`nosnippet`/`max-snippet` are the only AI-adjacent meta directives with teeth**: they keep content out of Google AI Overviews / AI Mode direct input and Apple's world-knowledge answers.
- **Drop**: `rel="shortlink"` (never standardized, dead since ~2010), `og:updated_time` hardcoded to `null` (emit only when a real timestamp exists).
- **Keep**: `google-site-verification`, `facebook-domain-verification`, `twitter:card`/`summary_large_image`, GTM env params (`gtm_auth`/`gtm_preview`/`gtm_cookies_win` — still how GTM Environments works), Organization/WebSite/BreadcrumbList JSON-LD.
- **Do NOT emit** `WebSite.potentialAction` SearchAction: Google removed the sitelinks search box Nov 21, 2024. Google also removed FAQ (gone for all sites since May 7, 2026), HowTo, Q&A, PracticeProblem, Dataset, ClaimReview, CourseInfo, EstimatedSalary, LearningVideo, SpecialAnnouncement, VehicleListing.
- **Add**: canonical `<link rel="canonical">`, hreflang `<link rel="alternate" hreflang>` + `x-default`, `theme-color` (+`media` variants), `color-scheme`, `referrer`, `application-name`, `fediverse:creator`, `og:image` structured props (width/height/type/alt), `og:locale:alternate`, `twitter:image:alt`, TDMRep meta tags (`tdm-reservation`/`tdm-policy`, EU-legally meaningful), and optionally `mobile-web-app-capable` + `<link rel="manifest">`.
- **Fix in v1**: `og:locale` must use `fr_CA`-style `language_TERRITORY` (underscore), not `fr-CA`. v1 emits the wrong format.
- **Dependencies**: PHP `^8.5` (8.5 released Nov 20, 2025; 8.6 released Nov 19, 2026), `illuminate/* ^13.0`, `spatie/laravel-package-tools ^1.93`, `spatie/schema-org ^5.0` (schema.org v30, PHP 8.4+, `Quantity` removed), `orchestra/testbench ^11` for L13, `larastan/larastan ^3.15` (PHPStan 2.3.5+), `laravel/pint ^1.32`, `pestphp/pest ^5.0` or `phpunit ^12.5|^13`.
- **Laravel 13** (March 17, 2026; PHP ≥ 8.3): no breaking Blade/component changes for this package. `@pushOnce` (since 8.54) should replace `@push` for the GTM snippet. New `Illuminate\View\RawTemplate` (13.43) clarifies inline-component renders.

---

## 1. AI crawler control — state of the art, Dec 2026

### 1.1 Authoritative robots.txt user-agent tokens (vendor-documented)

| Token | Vendor | Purpose | Honors robots.txt | Source |
|---|---|---|---|---|
| `GPTBot` | OpenAI | Training crawl | Yes | https://developers.openai.com/api/docs/bots |
| `OAI-SearchBot` | OpenAI | ChatGPT search indexing | Yes (~24h propagation) | https://developers.openai.com/api/docs/bots |
| `OAI-AdsBot` | OpenAI | **New 2026** — validates ad landing pages on ChatGPT; "data collected is not used" for training | n/a (only visits submitted pages) | https://developers.openai.com/api/docs/bots ; https://help.openai.com/en/articles/20001243 |
| `ChatGPT-User` | OpenAI | User-triggered fetch | "robots.txt rules may not apply" (user-initiated) | https://developers.openai.com/api/docs/bots |
| `ClaudeBot` | Anthropic | Training crawl | Yes | https://support.claude.com/en/articles/8896518 |
| `Claude-SearchBot` | Anthropic | Search indexing | Yes | same |
| `Claude-User` | Anthropic | User-triggered fetch | Yes (documented) | same |
| `Claude-Agent` | Anthropic | **New** — Anthropic-hosted browsers (Claude Duet) acting for users | documented separately | https://support.claude.com/en/articles/8896518 ; https://promptlyfound.com/crawlers/directory |
| `Google-Extended` | Google | **Control token** (no crawler): restricts training + non-Search grounding (Gemini apps, Vertex AI). Does NOT affect Search inclusion/ranking, does NOT control AI Overviews/AI Mode | n/a | https://developers.google.com/crawling/docs/google-extended |
| `Google-CloudVertexBot` | Google | Vertex AI customer-triggered crawl | per Cloudflare bot ref | https://developers.cloudflare.com/ai-crawl-control/reference/bots/ |
| `Google-Agent` / `GoogleAgent-Mariner` / `GoogleAgent-URLContext` | Google | **New 2026** — user/agentic fetches (Gemini agent mode, Project Mariner, URL context tool) | reported tokens | https://promptlyfound.com/crawlers/directory |
| `Applebot-Extended` | Apple | Control token: opt out of Apple foundation-model training (data still crawled by `Applebot` for Spotlight/Siri/Safari) | n/a | https://support.apple.com/en-us/119829 |
| `meta-externalagent` | Meta | Training + product indexing | Yes | https://developers.facebook.com/documentation/sharing/webmasters/web-crawlers |
| `meta-webindexer` | Meta | Meta AI search/citations | Yes | same |
| `meta-externalfetcher` | Meta | User-triggered fetch | documented | same |
| `meta-externalads` | Meta | Ads integrity | documented | same |
| `facebookexternalhit` | Meta | Link previews (may bypass robots.txt for security checks) | partial | same |
| `FacebookBot` | Meta | **Removed from Meta's current docs** — keep only as legacy coverage | undocumented now | https://www.getpicked.app/ai-crawlers/facebookbot |
| `PerplexityBot` | Perplexity | Search index (not training — "does not build foundation models") | Yes | https://docs.perplexity.ai/docs/resources/perplexity-crawlers |
| `Perplexity-User` | Perplexity | User-triggered fetch | "generally ignores robots.txt" | same |
| `Bytespider` | ByteDance | Training crawl | nominally; **no official vendor page** | community lists: https://github.com/ai-robots-txt/ai.robots.txt |
| `Amazonbot` | Amazon | Products/services, "may be used to train Amazon AI models" | Yes | https://developer.amazon.com/docs/amazonbot/amazonbot |
| `Amzn-SearchBot` | Amazon | Search (Alexa), no gen-AI training | Yes | same |
| `Amzn-User` | Amazon | User-triggered fetch | "may not follow all robots.txt directives" | same |
| `CCBot` | Common Crawl | Open crawl corpus feeding many training sets | Yes (+ rDNS/IP JSON verification) | https://commoncrawl.org/ccbot |
| `cohere-ai`, `cohere-training-data-crawler` | Cohere | Community-listed; **Cohere's own page now lists zero bots** — "We do not use Cohere bots … to train generative AI foundation models at this time" | n/a | https://docs.cohere.com/docs/cohere-web-crawlers |
| `YouBot` | You.com | Search index | Yes (+ Crawl-delay) | https://about.you.com/youbot/ |
| `MistralAI-User` | Mistral | User-triggered fetch (Vibe) | Yes | https://docs.mistral.ai/robots |
| `MistralAI-Index` | Mistral | **New 2026** — search indexing only, "not used for generative AI training" | Yes | same |
| `MistralAI-Training` | Mistral | **New 2026** — training dataset crawl | Yes | same |
| `DuckAssistBot` | DuckDuckGo | Real-time fetch for AI-assisted answers; no training | Yes (~72h) | https://duckduckgo.com/duckduckgo-help-pages/results/duckassistbot/ |
| `Diffbot` / `Diffbot-User` | Diffbot | Knowledge-graph crawl (not AI training per Diffbot) | Yes (default; can be overridden by agreement) | https://www.diffbot.com/docs/crawl/faq/robots-txt |
| `Webzio`, `Webzio-Extended` (legacy: `Omgilibot`) | Webz.io | Data feeds; `-Extended` tags content for AI-use datasets | Yes | https://trainingoptout.com/guides/ai-crawler-list/ |
| `ImagesiftBot` | Hive/ImageSift | Image search + datasets; falls back to Googlebot rules if unnamed | Yes | https://trainingoptout.com/guides/ai-crawler-list/ |
| `PetalBot` | Huawei (Aspiegel) | Petal Search index | Yes | https://rainmojo.com/docs/aiso-crawlers/ |
| `Timpibot` | **Timpi** (NOT TikTok — corrected) | Decentralized search index | no official doc | https://depra.ai/ai-crawlers |
| `HatchFeed`, `ScryBot`, `ElevenlabsCrawler`, `AgentTimes` | various | **2026 additions** tracked by ai.robots.txt v2.2 | mixed | https://github.com/ai-robots-txt/ai.robots.txt/releases |
| `__usage_ai-training` | **shared/industry** | **New Oct 30, 2026**: shared AI-training opt-out token from an individual I-D (`draft-kelley-aipref-training-preference-signal`). Microsoft honors from **Feb 1, 2027**; Google "early 2027"; OpenAI and Anthropic committed/recognizing | emerging | https://blogs.bing.com/search/2026/10/your-content-your-choice-clearer-preferences-for-training-and-grounding/ ; https://ppc.land/google-microsoft-openai-and-anthropic-back-one-ai-training-opt-out/ ; https://www.searchenginejournal.com/google-microsoft-openai-shared-ai-training-opt-out/595387/ |

Corrections to the research brief's assumptions:

- `anthropic-ai` and `Claude-Web` are **dead** — Anthropic told 404 Media in July 2024 they were retired; neither appears on Anthropic's current page (https://invisit.dev/blog/claudebot-vs-claude-searchbot).
- `FacebookBot` was **dropped from Meta's crawler page**; the current five are FacebookExternalHit, Meta-WebIndexer, Meta-ExternalAds, Meta-ExternalAgent, Meta-ExternalFetcher (https://developers.facebook.com/documentation/sharing/webmasters/web-crawlers).
- `Timpibot` belongs to **Timpi**, not TikTok (https://timpi.io via https://depra.ai/ai-crawlers).
- `Google-Extended` is **still** the Gemini/Vertex training opt-out — and it is *not* a crawler, it's a product token. AI Overviews/AI Mode moved to a dedicated **Search Console "Search generative AI control"** (rolled out worldwide Aug 31, 2026) — see §1.2.

### 1.2 Meta-tag / header-level controls for AI usage

| Mechanism | Status Dec 2026 | Source |
|---|---|---|
| `<meta name="robots" content="noai, noimageai">` | **Still unsupported by any documented AI crawler** (checked Nov 2026 across OpenAI/Anthropic/Google/Apple/Perplexity/Common Crawl/Amazon/Microsoft). DeviantArt-invented (Nov 2022); Google ignores it ("other values are ignored"); Meta's crawler page explicitly prefers robots.txt "rather than non-standard formats like NoAI tags". Harmless to emit, toothless. | https://crawlerpeek.com/noai-meta-tag-and-ai-opt-out-signals ; https://aiscan.site/blog/noai-noimageai-meta-tag ; https://developers.facebook.com/documentation/sharing/webmasters/web-crawlers |
| `nosnippet` | Real effect: prevents content from being used as **direct input for AI Overviews and AI Mode** (Google) and opts out of Apple "broad world knowledge answers" | https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag ; https://support.apple.com/en-us/119829 |
| `max-snippet:N` | Limits how much content may feed AI Overviews / AI Mode direct input | https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag |
| `data-nosnippet` (HTML attr) | Section-level exclusion from snippets | same |
| Search Console **"Search generative AI control"** | **New — rolled out to all sites Aug 31, 2026.** Site-level include/exclude for AI Overviews, AI Mode, generative AI in Discover. Not a meta tag, but the primary switch Google now offers | https://support.google.com/webmasters/answer/16908024 ; https://developers.google.com/search/docs/fundamentals/gen-ai-controls |
| `<meta name="Bingbot" content="ai-training:disallow">` / `ai-grounding:disallow` / `ai-grounding:disallowextended` | **New Oct 30, 2026 (Microsoft), honored from Feb 1, 2027.** First vendor-backed page-level AI control; overrides robots.txt per-page; replaces `NoArchive`/`NoCache` for training/grounding | https://blogs.bing.com/search/2026/10/your-content-your-choice-clearer-preferences-for-training-and-grounding/ ; https://www2.bing.com/webmasters/help/new-ai-preferences-2t1cc16d |
| `X-Robots-Tag` HTTP header | Same directives as robots meta, for non-HTML assets; Bing form: `X-Robots-Tag: Bingbot: ai-training:disallow` | https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag ; https://ppc.land/google-microsoft-openai-and-anthropic-back-one-ai-training-opt-out/ |
| Amazon `noarchive` | Amazonbot docs: robots meta `noarchive` = "do not use the page for model training" | https://developer.amazon.com/docs/amazonbot/amazonbot (via https://approvalens.com/guides/noai-meta-tag) |
| TDMRep `tdm-reservation` / `tdm-policy` meta + `/.well-known/tdmrep.json` | W3C Community Group spec v3 (Aug 2024), still **not a W3C standard**. Deployment tiny: 28 of 7,282 observed hosts (Sep 2026 measurement; Bitkom cites <3%). **Legal significance in the EU**: Art. 4(3) DSM Directive machine-readable opt-out; AI Act Art. 53(1)(c) obliges GPAI providers to honor reservations — enforceable since Aug 2026. EU stakeholder consultation (Jan 2026) still identifying "generally-agreed state of the art" protocols | https://w3c-cg.github.io/tdm-reservation-protocol/spec/ ; https://www.w3.org/groups/cg/tdmrep/activity/2026/ ; https://digital-strategy.ec.europa.eu/en/faqs/stakeholder-consultation-ai-and-copyright-compliance ; https://www.edrlab.org/2026/11/18/reserving-ai-rights-tdmrep-registry/ |
| IETF AIPREF (`Content-Usage` in robots.txt + HTTP header) | **Still drafts, no RFC.** vocab-08 (Sep 14, 2026: `train-ai`, `ai-use`, `search`), attach-05 (Aug 19, 2026). IETF 127 (Nov 2026) created a design team to settle robots.txt spelling; interim Feb 2027. Viable forward-compat path, not deployable today | https://datatracker.ietf.org/doc/draft-ietf-aipref-vocab/ ; https://datatracker.ietf.org/group/aipref/documents/csv/ |
| Cloudflare `Content-Signal: ai-train=no, search=yes, ai-input=no` (robots.txt directive) | Cloudflare policy since Sep 24, 2025; **no AI operator documents honoring it** (Nov 2026 check) | https://contentsignals.org/ ; https://www.cloudflare.com/press/press-releases/2025/cloudflare-gives-creators-new-tool-to-control-use-of-their-content/ ; https://crawlerpeek.com/noai-meta-tag-and-ai-opt-out-signals |
| RSL — Really Simple Licensing | RSL-SPEC-1.0 published **Dec 10, 2025** (industry spec). Discovery via robots.txt `License:` directive, `Link: rel="license"` header, or HTML `<link rel="license">`. Licensing framework, not an opt-out; nobody is bound to honor it | https://rslstandard.org/rsl ; https://rslstandard.org/guide/web-crawlers |

### 1.3 llms.txt — status

- Still a **proposal**, now at **v2.1 (Aug 2026)** — Jeremy Howard updated it after two years of adoption. https://llmstxt.org/ ; https://llmstxt.org/changes.html
- v2 adds **`<head>` link relations** for discoverability: `rel="alternate" type="text/markdown"` (markdown version of the page) and `rel="describedby"` (link to the governing llms.txt) — the one part that touches a `<head>` package.
- Adoption reality (May 2026, Ahrefs, 137k domains): 28% publish one; **97% of files are never requested**; "no major AI platform has ever committed to reading it" (Google's John Mueller: you can skip it). https://ahrefs.com/blog/llmstxt-study/
- Common Crawl found 584k llms.txt files in the July 2026 crawl — plugin-generated, two thirds; some contain prompt injections. https://commoncrawl.org/blog/a-content-analysis-of-llms-txt-files-from-the-july-2026-crawl-archive
- Verdict: cheap to support via optional `<link rel="alternate" type="text/markdown">` + `<link rel="describedby">` emission when the app provides markdown variants; do not build the file itself.

### 1.4 ai.txt — dead

- Spawning's 2023 `/ai.txt` was never adopted: **0 of 616** responding Tranco top-1,000 domains serve it (Nov 13, 2026 check). A new individual I-D (`draft-car-ai-txt-wellknown-00`, June 2026) defines a different format at `/.well-known/ai.txt`, has no IETF standing, and **expires Dec 14, 2026**. Nothing in the IANA Well-Known URIs registry (last updated Oct 26, 2026). https://jnabear.com/what-is-ai-txt ; https://agenticweb.wiki/protocols/ai-txt/

### 1.5 What a `<head>`-generating package can and cannot do

**Can do (page level):**
- Emit `nosnippet` / `max-snippet:N` / `max-image-preview` / `max-video-preview` / `data-nosnippet`-adjacent directives (affects Google AI Overviews/AI Mode input + Apple answers).
- Emit Bing page-level AI controls (`<meta name="Bingbot" content="ai-training:disallow">`, `ai-grounding:*`) once effective Feb 1, 2027 — first-mover support is a differentiator.
- Emit TDMRep meta tags (`tdm-reservation`, `tdm-policy`) — legally meaningful under EU law even with low crawler uptake; directly relevant for a Québec/EU-adjacent agency.
- Emit llms.txt discovery links (`rel="alternate" type="text/markdown"`, `rel="describedby"`).
- Emit `<link rel="license">` for RSL if a client wants licensing signaling.

**Cannot do:** robots.txt user-agent blocks (GPTBot, ClaudeBot, Google-Extended, `__usage_ai-training`, …), the Google Search Console "Search generative AI control", IP/edge enforcement. v2 could ship a **robots.txt generator helper** (e.g., `MetaTags::robots()` / config-driven `robots:generate` artisan command) as an adjacent feature, but it must be clearly separate from the `<head>` component.

---

## 2. Dead/deprecated items in the v1 output

| v1 output | Verdict | Source |
|---|---|---|
| `<link rel="shortlink">` | **Drop.** Only ever a 2009 microformats "proposed" rel extension — never in the HTML spec link-type table; the WHATWG RelExtensions page that hosted it is itself obsolete. Nothing consumes it in 2026. | https://microformats.org/wiki/existing-rel-values ; https://microformats.org/wiki/rel-shortlink ; https://html.spec.whatwg.org/multipage/links.html |
| `og:updated_time` (always null) | Keep the property in the spec sense (still valid optional OGP metadata) but **emit only when a real ISO-8601 timestamp exists** — v1's hardcoded `null` means it never renders anyway. | https://ogp.me/ |
| `google-site-verification` | **Keep.** Still a documented Search Console verification method; appears in Google's current meta-tag example. | https://developers.google.com/search/docs/crawling-indexing/special-tags |
| `facebook-domain-verification` | **Keep.** Still a documented Meta Business domain-verification method (Business Settings → Brand Safety → Domains → meta-tag verification). | https://developers.facebook.com/docs/sharing/domain-verification/faq/ |
| GTM `gtm_auth` / `gtm_preview` / `gtm_cookies_win` env params | **Keep.** Still how GTM Environments snippets work in 2026 (Admin → Environments → Get Snippet). Caveat: they must only ship to non-production — leaking them to prod serves every visitor the unpublished workspace. | https://support.google.com/tagmanager/answer/6311518 ; https://stape.io/blog/custom-loader-with-gtm-environments ; https://www.tageasy.io/blog/gtm-preview-leaked-to-production |
| `twitter:*` namespace / `summary_large_image` | **Keep.** X removed card docs from its developer site but the tags still function; `summary_large_image` still valid; `twitter:title`/`description`/`image` fall back to `og:*` if absent — **but `twitter:card` has no fallback and must be emitted**. Photo/gallery card types retired. | https://patrickstox.com/technical-seo/on-page/meta-tags/twitter-cards/ ; https://convertica.org/twitter-card-validator/ |
| `article:publisher` | Still a **Facebook page URL** per OGP/Yoast spec. | https://developer.yoast.com/features/opengraph/functional-specification/ |
| `WebSite.potentialAction` SearchAction (sitelinks search box) | **Do not emit.** Google removed the feature globally Nov 21, 2024. | https://developers.google.com/search/blog/2024/10/sitelinks-search-box |
| Other schema.org types Google dropped | FAQ rich results **gone for all sites since May 7, 2026** (docs removed June 15, 2026); HowTo (2023); Q&A (2023); practice problem (Jan 2026); Dataset (Dataset Search only); Book Actions, Course Info, ClaimReview, EstimatedSalary, LearningVideo, SpecialAnnouncement, VehicleListing (phased out Sep 2025); breadcrumbs now **desktop-only** (Jan 2025). Organization, WebSite (name/logo/sitelinks), BreadcrumbList, Article, Product, LocalBusiness, Event, Video etc. still supported (~25 features in gallery). | https://developers.google.com/search/updates ; https://developers.google.com/search/blog/2025/06/simplifying-search-results ; https://developers.google.com/search/blog/2025/11/update-on-our-efforts ; https://nadiamohamed.me/insights/structured-data-in-seo/ |
| `noindex nofollow` robots toggle | Keep the config flag; also expose the full directive set (`max-snippet`, `max-image-preview`, `max-video-preview`, `noimageindex`, `unavailable_after`, `indexifembedded`). Google's default is `index,follow` — emit nothing when default is wanted. | https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag |
| Meta description length | No fixed limit from Google — snippets are generated primarily from page content and truncated by device. Keep ~150–160 chars as the practical authoring guidance, don't hard-truncate. | https://developers.google.com/search/docs/appearance/snippet |

---

## 3. Modern additions worth emitting

| Tag | Status/notes | Source |
|---|---|---|
| `<link rel="canonical" href>` | Strong canonicalization signal (after redirects, before sitemap). Emit when a canonical differs from/is the current URL. | https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls |
| `<link rel="alternate" hreflang="…">` + `hreflang="x-default"` | One of three equivalent methods (HTML/HTTP/sitemap); `x-default` points to the locale-neutral URL and aids URL discovery. Fully reciprocal annotations required. | https://developers.google.com/search/docs/specialty/international/localized-versions ; https://developers.google.com/search/blog/2023/05/x-default |
| `theme-color` (with `media="(prefers-color-scheme: …)"` variants) | Standard meta name; `media` attribute scopes light/dark variants. Not Baseline (limited browser support) but mainstream for brand-colored UI chrome. | https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/meta/name/theme-color ; https://html.spec.whatwg.org/multipage/semantics.html |
| `color-scheme` | Standard; declares light/dark support and preference order (`dark light`). | https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/meta/name/color-scheme |
| `referrer` | Standard; sets document referrer policy. | https://html.spec.whatwg.org/multipage/semantics.html ; https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/meta/name/referrer |
| `application-name` | Standard; one per language, only for actual web apps. | https://html.spec.whatwg.org/multipage/semantics.html |
| `format-detection` (`telephone=no` etc.) | Non-standard but supported extension for suppressing Safari auto-linking. | https://wiki.whatwg.org/wiki/MetaExtensions |
| `fediverse:creator` | **Now a formal FEP** (FEP-2345, submitted Jul 30, 2026) after shipping in Mastodon 4.3 (Oct 2024). `<meta name="fediverse:creator" content="@user@instance">`; author must allowlist the site domain in Mastodon preferences (Attribution). Worth emitting on article pages. | https://socialhub.activitypub.rocks/t/fep-2345-fediverse-creator/8844 ; https://github.com/mastodon/documentation/blob/main/content/en/user/profile.md ; https://github.com/mastodon/mastodon/pull/30398 |
| `og:locale:alternate` | In OGP optional metadata since forever; emit per alternate locale. Note OGP locale format is `language_TERRITORY` (underscore, e.g. `fr_CA`) — **v1 emits `fr-CA`, which is wrong**. | https://ogp.me/ |
| `og:image` structured props (`og:image:url`, `secure_url`, `type`, `width`, `height`, `alt`) | OGP structured properties; width/height/alt materially improve share-card rendering. | https://ogp.me/ |
| `twitter:image:alt` | Documented X card property; pair with `og:image:alt`. | https://patrickstox.com/technical-seo/on-page/meta-tags/twitter-cards/ |
| `mobile-web-app-capable` + `<link rel="manifest">` | `apple-mobile-web-app-capable` deprecated since iOS 17.4; vendor-neutral `mobile-web-app-capable` is the replacement, and the web app manifest's `display` member is the real standard. iOS 26 opens every home-screen site as a web app anyway — low priority. | https://github.com/joshbuchea/HEAD/blob/master/DEPRECATED.md ; https://github.com/vercel/next.js/pull/70363 |
| llms.txt discovery links | `rel="alternate" type="text/markdown"`, `rel="describedby"` (see §1.3). | https://llmstxt.org/ |
| TDMRep metas | `tdm-reservation` (0/1), `tdm-policy` (URL) — see §1.2. | https://w3c-cg.github.io/tdm-reservation-protocol/spec/ |
| Bing page-level AI prefs | `ai-training:disallow`, `ai-grounding:disallow|disallowextended` on `name="Bingbot"` — effective Feb 1, 2027 (see §1.2). | https://blogs.bing.com/search/2026/10/your-content-your-choice-clearer-preferences-for-training-and-grounding/ |

Nothing else materially new appeared in Google's "meta tags Google supports" list (description, robots/googlebot, notranslate, nopagereadaloud, google-site-verification, rating, referrer, refresh, viewport remain the set; `nositelinkssearchbox` is gone with its feature). https://developers.google.com/search/docs/crawling-indexing/special-tags

---

## 4. Dependency versions (checked Dec 4, 2026)

| Package | Latest | Notes | Source |
|---|---|---|---|
| PHP | **8.6.0 released Nov 19, 2026**; 8.5.0 released Nov 20, 2025. `"php": "^8.5"` ⇒ 8.5 + 8.6. Active support: 8.5 → Dec 2027, 8.6 → Dec 2028 | | https://www.php.net/supported-versions.php ; https://www.php.net/releases/8.6/en.php |
| Laravel | **13.0 released Mar 17, 2026** (PHP ≥ 8.3; bug fixes → Q3 2027, security → Mar 17, 2028). **14 expected ~Q1 2027** (PHP ≥ 8.4; no date announced) | | https://laravel.com/framework/docs/13.x/releases ; https://laravel-news.com/laravel-releases |
| spatie/laravel-package-tools | **1.93.3** (Sep 28, 2026). Laravel 13 support since 1.93.0 (Feb 21, 2026); illuminate/contracts ^10–^13 | | https://packagist.org/packages/spatie/laravel-package-tools ; https://github.com/spatie/laravel-package-tools/releases/tag/1.93.0 |
| spatie/schema-org | **5.0.2** (Sep 30, 2026). v5.0 (Aug 7, 2026): schema.org **v30.0**, **PHP 8.4+ required**, `Quantity` class removed (breaking), `Distance`/`Duration`/`Energy`/`Mass` lost `Thing` properties. 5.0.2 escapes nonce in `toScript()` | | https://packagist.org/packages/spatie/schema-org ; https://github.com/spatie/schema-org/blob/main/CHANGELOG.md |
| orchestra/testbench | **v11.3.1** (Dec 2, 2026) for Laravel 13 (`laravel/framework ^13.35`, PHP ^8.3, PHPUnit ^11.5.50\|^12.5.8\|^13.0.0). v10.x line = Laravel 12 | | https://packagist.org/packages/orchestra/testbench ; https://github.com/orchestral/testbench/releases/tag/v11.0.0 |
| PHPUnit | **13.x** current (13.4.x referenced by Pest/Testbench); Laravel 13 upgrade guide pins `^12.0` minimum for apps | | https://packagist.org/packages/orchestra/testbench ; https://laravel.com/framework/docs/13.x/upgrade |
| Pest | **v5.3.7** (Nov 16, 2026); Pest 5 released Jul 28, 2026 — PHP ≥ 8.4, built on PHPUnit 13. For a PHP-8.5 package use `^5.0` (or stay on PHPUnit directly) | | https://packagist.org/packages/pestphp/pest ; https://pestphp.com/docs/pest5-now-available |
| larastan/larastan | **v3.15.0** (Nov 11, 2026); needs `phpstan ^2.3.5`, Laravel 11–13, PHP ^8.2. README suggests `level: 5`; aim for **level 5–6 minimum, 9 for src/** on a small package. Larastan for a package requires testbench. | | https://packagist.org/packages/larastan/larastan ; https://github.com/larastan/larastan/ |
| laravel/pint | **v1.32.3** (Nov 11, 2026), PHP ^8.3. (php-cs-fixer 3.x still fine for packages too; Pint is the Laravel-idiomatic default.) | | https://packagist.org/packages/laravel/pint |

Suggested v2 `composer.json` core:

```json
"require": {
    "php": "^8.5",
    "illuminate/contracts": "^13.0",
    "illuminate/view": "^13.0",
    "illuminate/support": "^13.0",
    "spatie/laravel-package-tools": "^1.93",
    "spatie/schema-org": "^5.0"
},
"require-dev": {
    "larastan/larastan": "^3.15",
    "laravel/pint": "^1.32",
    "orchestra/testbench": "^11.0",
    "pestphp/pest": "^5.0"
}
```

(Keep `^12` illuminate/testbench-10 ranges only if you deliberately support Laravel 12 for one more year — security fixes until Feb 24, 2027.)

---

## 5. Laravel 13 specifics for this package

- **No breaking changes** for Blade components, stacks, or package discovery. The upgrade guide's high-impact items are CSRF (`PreventRequestForgery`), cache `serializable_classes`, and DB `upsert` — none affect this package. https://laravel.com/framework/docs/13.x/upgrade
- **`@pushOnce`** exists since **Laravel 8.54** — use it instead of `@push` for the GTM snippet + noscript so a page rendering the component twice (or alongside another injector) doesn't double-load gtm.js. `@pushIf`/`@elsePushIf` also exist for the robots-toggle pattern. https://laravel.com/framework/docs/9.x/blade ; https://github.com/laravel/framework/pull/30104
- **`render()` return types**: still `View|Closure|string|Htmlable`; **new `Illuminate\View\RawTemplate`** (v13.43, Nov 17, 2026) for inline templates — flags non-literal strings to PHPStan. v2 should type `render(): View` explicitly. https://laravel-news.com/laravel-13-43-0 ; https://github.com/laravel/framework/pull/62419
- **View namespaces** (`meta-tags::components.meta-tags`) still resolve via `loadViewsFrom`/`hasViews()` as before; v13.39 aligned namespace-hint resolution with view locations — behavior unchanged for packages. https://github.com/laravel/framework/pull/62005
- **Package discovery** unchanged (`extra.laravel.providers` in composer.json). https://laravel.com/framework/docs/13.x/packages
- **Config caching**: resolve `config('meta-tags.*')` inside component methods (as v1 does) or cache once in the constructor — never at provider registration. laravel-package-tools 1.93.3 added "skip config file checks when configuration is cached", relevant here. https://github.com/spatie/laravel-package-tools/releases/tag/1.93.3
- **Heads-up**: Laravel 13's headline features are AI SDK, JSON:API resources, `Queue::route()` — nothing meta-related. Also `@fonts` Blade directive (13.x) exists for font preloading if v2 wants to emit preload hints. https://laravel.com/framework/docs/13.x/releases ; https://github.com/laravel/framework/pull/59584
- **PHP version floor**: Laravel 13 needs PHP ≥ 8.3; the package's own `^8.5` floor is safe (Laravel 13 supports PHP 8.3–8.5 officially; Testbench 11.3 added *experimental* PHP 8.6 support). https://laravel.com/framework/docs/13.x/releases ; https://github.com/orchestral/testbench/releases

---

## 6. Recommended v2 surface (opinionated)

### Emit by default

```html
<title>{page}</title>
<meta name="description" content="…">
<link rel="canonical" href="…">                        <!-- only when meaningful -->
<meta name="robots" content="…">                       <!-- only when non-default; full directive set -->
<meta name="color-scheme" content="light dark">        <!-- if themed -->
<meta name="theme-color" content="#…" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#…" media="(prefers-color-scheme: dark)">
<link rel="alternate" hreflang="{locale}" href="…">    <!-- per locale + x-default -->
<!-- Open Graph -->
<meta property="og:title|og:description|og:type|og:url|og:site_name|og:locale|og:locale:alternate">
<meta property="og:image" + og:image:secure_url/:type/:width/:height/:alt>
<meta property="og:updated_time" content="…">          <!-- only with a real timestamp -->
<meta property="article:*">                            <!-- article pages only, incl. article:publisher (FB URL) -->
<!-- X/Twitter -->
<meta name="twitter:card" content="summary_large_image">  <!-- required; rest falls back to og:* -->
<meta name="twitter:site|twitter:creator" content="@handle">
<meta name="twitter:image:alt">
<!-- Fediverse -->
<meta name="fediverse:creator" content="@user@instance">  <!-- config-gated, article pages -->
<!-- EU TDM -->
<meta name="tdm-reservation" content="1">                <!-- config-gated -->
<meta name="tdm-policy" content="…">
<!-- Bing page-level AI prefs (effective Feb 1, 2027) -->
<meta name="Bingbot" content="ai-training:disallow">       <!-- config-gated -->
<meta name="Bingbot" content="ai-grounding:disallow">
<!-- Verification -->
<meta name="google-site-verification"> / <meta name="facebook-domain-verification">
<!-- JSON-LD: Organization, WebSite (no potentialAction), BreadcrumbList, Article -->
```

### Drop / do not emit

- `<link rel="shortlink">` — dead.
- `og:updated_time` without a timestamp.
- `WebSite.potentialAction` SearchAction — feature removed.
- FAQPage / HowTo / QAPage / PracticeProblem / ClaimReview / EstimatedSalary / LearningVideo / SpecialAnnouncement / VehicleListing / CourseInfo / Dataset schema for Google purposes.
- `noai` / `noimageai` — no documented reader; ship behind an opt-in config flag at most, documented as toothless.
- `google` `nositelinkssearchbox` meta — feature dead.
- `apple-mobile-web-app-capable` — deprecated (use manifest + `mobile-web-app-capable` if needed).

### Config keys (proposed)

```php
'ai' => [
    'robots_txt' => [                 // consumed by an optional robots generator, NOT <head>
        'block' => ['GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended',
                    'meta-externalagent', 'CCBot', 'Bytespider', 'Amazonbot',
                    'MistralAI-Training', 'Webzio-Extended', '__usage_ai-training'],
        'allow' => ['OAI-SearchBot', 'Claude-SearchBot', 'PerplexityBot',
                    'meta-webindexer', 'MistralAI-Index', 'DuckAssistBot'],
    ],
    'google_preview_directives' => true,   // nosnippet / max-snippet / max-image-preview knobs
    'bing_page_level' => true,             // ai-training / ai-grounding metas
    'tdm' => ['reservation' => false, 'policy_url' => null],
],
'fediverse' => ['creator' => null],
'gtm' => ['id' => env('GTM_ID'), 'auth' => env('GTM_AUTH'), 'preview' => env('GTM_PREVIEW')],
'hreflang' => ['locales' => [], 'x_default' => null],
'theme_color' => ['light' => null, 'dark' => null],
```

### Architecture notes for v2

- Fix `og:locale` to `language_TERRITORY` (underscore).
- Emit `twitter:card` unconditionally; emit other `twitter:*` only when they differ from `og:*` (X falls back).
- Wrap the GTM block in `@pushOnce`; keep env params strictly off production.
- Keep JSON-LD via `spatie/schema-org ^5` `Graph::toScript()` (escapes nonce since 5.0.2).
- Ship an **optional** `php artisan meta-tags:robots` generator or a published `robots.txt` stub — clearly separated from the `<head>` component, since AI opt-outs live there.
- Type `render(): View`; use constructor property promotion; add `RawTemplate` only if inline rendering is kept.
