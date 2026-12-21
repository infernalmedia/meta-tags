# AI search engines & machine-readable signals — research for infernal.media ticket

Researched: December 2026. Primary sources preferred; secondary sources are flagged `[secondary]`.
Current site state: JSON-LD (Organization+WebSite+BreadcrumbList sitewide, BlogPosting, JobPosting), OG/Twitter meta, hreflang, XML sitemaps, robots.txt AI sections using outdated tokens, all groups only disallowing `/demo/*`.

## TL;DR

- Citations in AI answers are still governed by each engine's search index + crawler access. Keep the current JSON-LD (no AI-specific markup exists; Google says none is required, Bing says structured content helps and "increases the chances of your being cited"). Ensure markup mirrors visible content.
- The robots.txt AI sections are stale: `Claude-Web` and `anthropic-ai` are retired Anthropic tokens; `FacebookBot` is no longer documented by Meta. Missing: `OAI-SearchBot` (the token that actually controls ChatGPT search citations), `ClaudeBot`, `Claude-SearchBot`, `Claude-User`, `Claude-Agent`, `Perplexity-User`, `Applebot-Extended`, `Meta-ExternalAgent`, `Meta-WebIndexer`, `Meta-ExternalFetcher`, `Amzn-SearchBot`, `Amzn-User`.
- Oct 30, 2026 was a watershed: Google, Microsoft, OpenAI and Anthropic all moved toward a shared robots.txt training opt-out `User-Agent: __usage_ai-training` (IETF aipref work). Google treats it like a `Google-Extended` disallow (support "early 2027"); Bing honors it plus new `ai-training:`/`ai-grounding:` page meta from Feb 1, 2027. Worth adding now.
- llms.txt: still no evidence any major AI engine reads it; Google says it never will. Optional artifact only.
- "Markdown for agents" via `Accept: text/markdown` is real but a Cloudflare-network feature (Feb 2026); no standard, no documented citation benefit. Skip unless behind Cloudflare.
- Dead/skip list: `speakable` (US-English news beta), `ai.txt` (~0.24% adoption), TDMRep (~0.56%), `noai`/`noimageai` (no vendor honors), NLWeb (stalled pilots), WebMCP (origin trial; for transactional tools, not content sites).

## 1. Structured data → AI visibility

- Google: "Structured data isn't required for generative AI search, and there's no special schema.org markup you need to add… it's a good idea to continue using it as part of your overall SEO strategy, as it helps with being eligible for rich results." — https://developers.google.com/search/docs/fundamentals/ai-optimization-guide (resource announced May 15, 2026: https://developers.google.com/search/blog/2026/05/a-new-resource-for-optimizing)
- Google: to be eligible for generative AI features a page "must be indexed and eligible to be shown in Google Search with a snippet"; "There are no additional requirements to appear in AI Overviews or AI Mode, nor other special optimizations necessary." — https://developers.google.com/search/docs/fundamentals/ai-optimization-guide
- Google: generative AI features use RAG/grounding over the normal Search index plus "query fan-out" — same core ranking systems as classic SEO. — https://developers.google.com/search/docs/fundamentals/ai-optimization-guide
- Google: "Make sure structured data matches the visible content" — best practice restated for AI features. — https://developers.google.com/search/blog/2025/05/succeeding-in-ai-search
- Bing Webmaster Guidelines (rewritten Feb 2026, now covering Copilot/grounding): "Structured data may support clearer grounding but does not guarantee visibility or grounding traffic. Markup must accurately reflect visible content." `[secondary corroboration]` — https://www.bing.com/webmasters/help/webmaster-guidelines-30fba23a ; https://www.searchenginejournal.com/bing-adds-geo-to-official-guidelines-expands-ai-abuse-definitions/568442/
- Microsoft (K. Madhavan, Oct 8, 2025): "Schema is a type of code that helps search engines and AI systems understand your content." — https://about.ads.microsoft.com/en/blog/post/october-2025/optimizing-your-content-for-inclusion-in-ai-search-answers
- Bing Webmaster Blog (Nov 20, 2025): "Structured content, like schema-marked product pages, FAQs, and comparison tables, helps AI systems interpret and summarize your content more effectively… increases the chances of your being cited." Strongest vendor claim linking markup→citations; still a blog statement, no measured effect size. `[primary claim, no supporting data published]` — https://blogs.bing.com/search/ (post: "How AI Search Is Changing the Way Conversions are Measured"; URL of specific post not verified) — corroborated: https://seohandbook.co.uk/ai-search/microsoft-copilot-optimisation/ `[secondary]`
- OpenAI: crawler/publisher docs contain no schema.org guidance for web pages; structured data matters only for commerce product feeds. — https://developers.openai.com/api/docs/bots ; https://developers.openai.com/commerce/specs
- Perplexity: documents crawlers and domain-level "Trusted/Academic/Government" source labels; publishes no markup or selection criteria. — https://docs.perplexity.ai/docs/resources/perplexity-crawlers ; https://www.perplexity.ai/help-center/en/articles/20260806-understanding-source-labels
- Anthropic: `Claude-SearchBot` "navigates the web to improve search result quality" — the only published lever is allowing the crawler; no markup guidance. — https://support.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler

## 2. llms.txt / llms-full.txt

- Spec is a community proposal (Answer.AI / Jeremy Howard, Sept 2024), not an IETF/W3C standard; it is a curated markdown index of important pages, not a crawl-control file. — https://llmstxt.org
- Google: John Mueller (Jun 17, 2025): "FWIW no AI system currently uses llms.txt… none of them fetch the llms.txt file." — https://bsky.app/profile/johnmu.com/post/3lrsq7ao5fs2x
- Google: Gary Illyes (Jul 2025, Search Central Deep Dive APAC): Google "doesn't support LLMs.txt and isn't planning to." `[secondary, direct reporting]` — https://searchengineland.com/google-says-normal-seo-works-for-ranking-in-ai-overviews-and-llms-txt-wont-be-used-459422
- Log evidence (Nov 2026): OAI-SearchBot 7,137 requests, Googlebot 3,669, ClaudeBot 524, PerplexityBot 284 — zero llms.txt fetches among 21,003 requests; only Bingbot (1) and Amazonbot (4) fetched it. `[secondary]` — https://www.digraph.dev/blog/does-llms-txt-work
- Log evidence (Oct 2026, 8 sites): 126,310 requests from OpenAI/Anthropic/Perplexity/Google crawlers, zero llms.txt or llms-full.txt fetches. `[secondary]` — https://elmrank.com/blog/does-llms-txt-work
- Ahrefs (May 2026, 137,210 sites): ~38,000 had a valid llms.txt; 97% received zero requests in the month; most fetches were SEO audit tools, not AI crawlers. `[secondary]` — summarized at https://oravify.com/blog/does-llms-txt-work/
- Vendors publish their own llms.txt for docs (e.g. https://docs.perplexity.ai/llms.txt; Anthropic lists one under "Resources for AI ingestion") — publishing ≠ consuming. `[secondary]` — https://oravify.com/blog/does-llms-txt-work/
- Verdict: not worth prioritizing; if added, treat as a free, low-effort artifact with no measurable downside, not a discoverability lever.

## 3. AI crawler user-agents (canonical tokens as of Dec 2026)

- OpenAI documents four UAs: `OAI-SearchBot` (surfaces sites in ChatGPT search answers; opt-out sites "will not be shown in ChatGPT search answers, though can still appear as navigational links"); `GPTBot` (training only); `ChatGPT-User` (user-triggered fetch — "Because these actions are initiated by a user, robots.txt rules may not apply"); `OAI-AdsBot` (ad landing-page validation). — https://developers.openai.com/api/docs/bots
- OpenAI publisher FAQ: disallowing `OAI-SearchBot` removes summaries/snippets but a URL may still surface as link+title (use `noindex` to fully exclude); GPTBot opt-out also covers Atlas browse content; referrals carry `utm_source=chatgpt.com`. — https://help.openai.com/en/articles/12627856-publishers-and-developers-faq
- Anthropic documents three robots: `ClaudeBot` (training), `Claude-SearchBot` (search index → answer visibility), `Claude-User` (user-directed fetches); plus `Claude-Agent` for hosted-browser agentic traffic (separate prefs, IPs at claude.com/.well-known/sail). — https://support.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler ; https://support.claude.com/en/articles/18234133-how-do-anthropic-hosted-browsers-identify-themselves-when-they-browse-the-web-on-a-user-s-behalf
- `Claude-Web` and `anthropic-ai` are 2023-era tokens no longer in Anthropic's docs — retired; replace with `ClaudeBot` family. (Current doc lists only the three above.) — https://support.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler
- `Google-Extended`: standalone robots.txt token controlling Gemini/Vertex model training + non-Search grounding; "doesn't impact a site's inclusion in Google Search nor is it used as a ranking signal." — https://developers.google.com/crawling/docs/google-extended
- Google: grounding in Search generative AI (AI Overviews/AI Mode/Discover) is controlled by the new Search Console "Search generative AI control," NOT by Google-Extended; page-level levers remain `nosnippet`, `max-snippet`, `data-nosnippet`, `noindex`. — https://developers.google.com/search/docs/fundamentals/gen-ai-controls
- `GoogleOther` = generic crawler for one-off/research fetches, "don't affect any specific product." — https://developers.google.com/crawling/docs/crawlers-fetchers/google-common-crawlers
- Google user-triggered fetchers (`Gemini-Deep-Research`, `Google-NotebookLM`, `Google-Agent`/`GoogleAgent-Mariner`) "generally ignore robots.txt rules" — robots entries for them are documentation, not control. — https://developers.google.com/crawling/docs/crawlers-fetchers/google-user-triggered-fetchers
- Perplexity: `PerplexityBot` (search index, "not used to crawl content for AI foundation models"); `Perplexity-User` (user-requested fetches; "generally ignores robots.txt rules"). Perplexity says it does not train foundation models. — https://docs.perplexity.ai/docs/resources/perplexity-crawlers ; https://www.perplexity.ai/help-center/en/articles/10354969-how-does-perplexity-follow-robots-txt
- Apple: `Applebot` feeds Spotlight/Siri/Safari AND "may also be used to help train Apple foundation models"; `Applebot-Extended` is the training opt-out token (never crawls; pages remain in Apple search); `nosnippet` opts content out of Siri world-knowledge answers. — https://support.apple.com/en-us/119829
- Meta's current page lists: `FacebookExternalHit` (link previews), `Meta-WebIndexer` ("navigates the web to improve AI search result quality… helps us cite and link to your content"), `Meta-ExternalAds`, `Meta-ExternalAgent` (training + indexing), `Meta-ExternalFetcher` (user-requested fetches, may bypass robots). `FacebookBot` is NOT listed — outdated token. — https://developers.facebook.com/documentation/sharing/webmasters/web-crawlers
- Amazon: `Amazonbot` (products/services, "may be used to train Amazon AI models"), `Amzn-SearchBot` (Alexa/search surfaces, no training), `Amzn-User` (user-initiated fetches, "may not follow all robots.txt directives"); page-level `noarchive` = training opt-out. — https://developer.amazon.com/amazonbot
- `CCBot` = Common Crawl corpus (a training-data feedstock for many models); honors robots.txt; no consumer-answer product of its own. — https://commoncrawl.org/ccbot
- `Bytespider` = ByteDance/Toutiao Search crawler; first-party docs exist only in Chinese on zhanzhang.toutiao.com (robots-matching semantics documented); widely blocked elsewhere. — https://zhanzhang.toutiao.com/ `[partially documented; flag weak English sourcing]`
- `YouBot` = You.com search index crawler; claims full robots.txt compliance (~30-min cache). — https://you.com/docs/youbot
- New shared token: `User-Agent: __usage_ai-training` + `Disallow:` expresses a cross-vendor training opt-out (IETF aipref individual draft by Anthropic's Kevin Kelley); Google will treat it as a `Google-Extended` disallow unless Google-Extended is explicitly allowed; wildcard `User-Agent: *` groups never match it. — https://developers.google.com/search/blog/2026/10/ai-training-control ; https://blogs.bing.com/search/2026/10/your-content-your-choice-clearer-preferences-for-training-and-grounding/ ; https://ietf-wg-aipref.github.io/drafts/draft-ietf-aipref-vocab.html

## 4. Serving markdown to agents

- Cloudflare "Markdown for Agents" (Feb 12, 2026): edge-side real-time HTML→Markdown conversion when clients send `Accept: text/markdown`; responses carry `content-type: text/markdown`, `vary: accept`, `x-markdown-tokens`, and `content-signal` headers. — https://blog.cloudflare.com/markdown-for-agents/ ; https://developers.cloudflare.com/fundamentals/reference/markdown-for-agents/
- Cloudflare claims "major bots like Claude Code and ChatGPT Search already do" send the Accept preference — vendor statement, no independent verification found. `[secondary]` — https://www.cloudflare.com/lp/pg-markdown-for-agents/
- No spec/standardization track found; it is a Cloudflare-network feature, not portable behavior. On a self-hosted origin it would require custom content negotiation with no documented consumer adoption or citation benefit. `[assessment]`

## 5. Other machine-readable signals

- `nosnippet` "applies to all forms of search results (…AI Overviews, AI Mode) and will also prevent the content from being used as a direct input for AI Overviews and AI Mode"; `max-snippet` similarly limits input; `noindex` removes entirely. — https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag ; https://developers.google.com/search/docs/fundamentals/gen-ai-attribution-factuality
- Bing: `NOARCHIVE` prevents content use in Copilot/grounding and `NOCACHE` limits it to URL+title+snippet — until Mar 1, 2027, when Bing stops reading them for AI prefs; replaced by `ai-training:disallow` (robots.txt shared token or Bingbot meta/X-Robots-Tag) and `ai-grounding:disallow|disallowextended` (page-level only). — https://blogs.bing.com/search/2026/10/your-content-your-choice-clearer-preferences-for-training-and-grounding/ `[secondary detail corroboration]` — https://www.seroundtable.com/microsoft-bing-ai-controls-42429.html
- IETF aipref WG: still drafting — vocab draft `-09` updated 2026-12-14 (intended Proposed Standard), attach draft `-05` (Aug 2026); attachment mechanism for robots.txt still under design (IETF 127 minutes discuss `__usage_*` tokens). Not finalized; the `__usage_ai-training` token is the only deployed piece. — https://datatracker.ietf.org/doc/draft-ietf-aipref-vocab/ ; https://datatracker.ietf.org/group/aipref/documents/ ; https://ietfminutes.org/minutes/ietf127/aipref.html
- Cloudflare Content Signals (Sep 24, 2025): `Content-Signal: ai-train=no, search=yes, ai-input=yes` robots.txt directive + policy comment framing it as an EU DSM Art.4 rights reservation; honoring is voluntary and no AI vendor documents support. — https://blog.cloudflare.com/content-signals-policy/ ; https://contentsignals.org/
- `ai.txt` (Spawning): ~0.24% of observed hosts (Dec 2026 measurement) — effectively dead, no vendor support. `[secondary measurement]` — https://github.com/flober81/ai-discovery-radar
- TDMRep (W3C Community Group Final Report May 2024): opt-out via `/.well-known/tdmrep.json` or headers; ~0.38–0.56% of hosts, mostly EU/FR publishers; not a documented control of any major AI engine. — https://www.w3.org/community/reports/tdmrep/CG-FINAL-tdmrep-20240510/ ; https://github.com/w3c-cg/tdm-reservation-protocol/issues/62
- `noai`/`noimageai` meta: DeviantArt 2022 convention; none of the 8 major operators' docs acknowledge it. `[secondary audit]` — https://aiscan.site/blog/noai-noimageai-meta-tag
- `speakable`: still BETA, Google Home US-English news publishers only — irrelevant to a marketing site. — https://developers.google.com/search/docs/appearance/structured-data/speakable
- NLWeb (Microsoft, Build 2025): conversational `/ask` + MCP endpoints over schema.org; launch partners only, repo quiet since ~Jun 2026, adoption assessed as "receding." — https://github.com/microsoft/NLWeb `[adoption read: secondary]` https://agentic-readiness.lumar.io/docs/capabilities/nl-web
- WebMCP (Chrome, doc updated Oct 2026): proposed standard to declare on-page `tool`s for agents; Origin trial / "Intent to Experiment"; Opera shipped support Dec 10, 2026. Useful for transactional/agentic flows — not a citation/discovery signal for a content site. — https://developer.chrome.com/docs/ai/webmcp

## 6. What actually improves citation — sourced findings

Primary/documented:

- Eligibility = normal indexing: a page must be crawled, indexed and snippet-eligible in the engine's own index (Googlebot/Bingbot/OAI-SearchBot/Claude-SearchBot/PerplexityBot/Meta-WebIndexer/Amzn-SearchBot). — https://developers.google.com/search/docs/fundamentals/ai-optimization-guide ; https://developers.openai.com/api/docs/bots
- Bing & Copilot "rely on the same core crawling, indexing, and ranking foundation as traditional search" — normal SEO is the documented route. — https://www.bing.com/webmasters/help/webmaster-guidelines-30fba23a
- Answer-ready formatting: Copilot parses content "into smaller, structured pieces that can be evaluated for authority and relevance" — self-contained, semantically clear passages, headings, FAQ/list structures. — https://about.ads.microsoft.com/en/blog/post/october-2025/optimizing-your-content-for-inclusion-in-ai-search-answers
- Freshness: Microsoft states AI systems favor "fresh, authoritative, structured, and semantically clear" content; Bing guidelines push accurate sitemap `lastmod` + IndexNow to reduce stale citations. — https://about.ads.microsoft.com/en/blog/post/october-2025/optimizing-your-content-for-inclusion-in-ai-search-answers ; https://www.bing.com/webmasters/help/webmaster-guidelines-30fba23a
- Unique, non-commodity content demonstrating expertise/experience; multimodal assets (images/video) feed multimodal AI queries (1 in 5 AI Mode searches). — https://developers.google.com/search/blog/2026/12/the-ai-search-conversation
- ChatGPT search ranking: OpenAI says only that it "ranks search results using multiple factors intended to help users find relevant, reliable information; placement is not guaranteed." — https://help.openai.com/en/articles/12627856-publishers-and-developers-faq
- Honesty rule: markup must describe visible content; inaccurate markup "may be ignored" (Bing) / violates Google's spam guidance. — https://www.bing.com/webmasters/help/webmaster-guidelines-30fba23a ; https://developers.google.com/search/blog/2025/05/succeeding-in-ai-search

Secondary/weak (label as such):

- SIGIR-2026 observational study (Dec 2025 SERP data): sites disallowing `Google-Extended` were ~14pp less likely to appear as AI Overview sources — correlation, conflicts with Google's documented claim that it doesn't affect Search inclusion. `[secondary, observational]` — https://liamvi.com/blog/does-blocking-google-extended-affect-ai-overviews
- AI crawlers reliably fetch robots.txt (hundreds–thousands of hits/month) but not llms.txt — see §2 log studies. `[secondary]`
- "Answer-first"/freshness citation-boost claims in the GEO industry literature (Profound, SE Ranking, Ahrefs prompt-observation studies) are inference from observed citations, not vendor documentation. `[secondary]`

## Recommendations for the ticket

1. Rewrite the robots.txt AI sections around purpose (training vs. search-index vs. user-fetch):
   - Search-index crawlers (keep allowed; these control citations): `OAI-SearchBot`, `Claude-SearchBot`, `PerplexityBot`, `Meta-WebIndexer`, `Amzn-SearchBot`, `Bingbot`, `Applebot`, `YouBot`.
   - User-triggered fetchers (robots.txt mostly advisory but declare anyway): `ChatGPT-User`, `Claude-User`, `Perplexity-User`, `Meta-ExternalFetcher`, `Amzn-User`, `Claude-Agent`.
   - Training crawlers (decide stance; current file effectively allows): `GPTBot`, `ClaudeBot`, `Google-Extended`, `Applebot-Extended`, `Meta-ExternalAgent`, `Amazonbot`, `CCBot`, `Bytespider`.
   - Remove/replace deprecated tokens: `anthropic-ai`, `Claude-Web` → `ClaudeBot` family; `FacebookBot` → the three `Meta-*` tokens.
   - Add `User-Agent: __usage_ai-training` group once the training stance is decided (Google interprets it like `Google-Extended` from early 2027; Bing from Feb 1, 2027). Note an explicit `Google-Extended` group overrides it for Google.
2. Keep everything snippet-eligible: don't add `nosnippet`/`noindex` on public pages; leave the new Search Console "Search generative AI control" at its default (allowed).
3. Keep current JSON-LD (it mirrors page content; no AI-specific types exist). If anything, strengthen `Organization`/`Person`/`sameAs` consistency for entity clarity — that's the documented value of schema for understanding, not citations.
4. Optionally add a Cloudflare Content Signals comment block (`search=yes, ai-input=yes, ai-train=<stance>`) — cheap policy statement, no vendor has committed to honor it.
5. Add IndexNow ping on deploy/publish for Bing freshness (cheap, documented benefit for Copilot citations of updated URLs).
6. llms.txt: optional, lowest priority — no documented consumption; if kept, generate a short curated index linking the key pages.
7. Markdown negotiation: skip (Cloudflare-only feature; revisit if the site ever sits behind Cloudflare).
8. Measurement: segment `utm_source=chatgpt.com` (and perplexity.ai referrals) in analytics; check server logs for OAI-SearchBot/Claude-SearchBot hits after robots.txt changes (~24h propagation for OpenAI/Perplexity).
