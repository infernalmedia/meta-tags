<?php

namespace Infernalmedia\MetaTags;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\SchemaOrg\AboutPage;
use Spatie\SchemaOrg\Article;
use Spatie\SchemaOrg\BaseType;
use Spatie\SchemaOrg\BlogPosting;
use Spatie\SchemaOrg\BreadcrumbList;
use Spatie\SchemaOrg\CollectionPage;
use Spatie\SchemaOrg\ContactPage;
use Spatie\SchemaOrg\ContactPoint;
use Spatie\SchemaOrg\Contracts\LocalBusinessContract;
use Spatie\SchemaOrg\FAQPage;
use Spatie\SchemaOrg\GeoCoordinates;
use Spatie\SchemaOrg\Graph;
use Spatie\SchemaOrg\ImageObject;
use Spatie\SchemaOrg\ListItem;
use Spatie\SchemaOrg\MobileApplication;
use Spatie\SchemaOrg\OfferCatalog;
use Spatie\SchemaOrg\OpeningHoursSpecification;
use Spatie\SchemaOrg\PostalAddress;
use Spatie\SchemaOrg\Schema;
use Spatie\SchemaOrg\Service;
use Spatie\SchemaOrg\SoftwareApplication;
use Spatie\SchemaOrg\Type;
use Spatie\SchemaOrg\WebApplication;
use Spatie\SchemaOrg\WebPage;
use Spatie\SchemaOrg\WebSite;

class MetaTags
{
    /**
     * Service nodes built through service() with the default org provider —
     * attached to the Organization node as hasOfferCatalog when graph()
     * materializes it.
     *
     * @var array<int, Service>
     */
    protected array $services = [];

    /**
     * Resolved title: explicit value > config default > app name.
     * The {app} | {title} format only applies to a real title.
     */
    public function title(?string $title = null): string
    {
        $title ??= $this->cfg('title.default');

        if ($title === null) {
            return html_entity_decode((string) config('app.name'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return strtr(
            (string) $this->cfg('title.format', '{app} | {title}'),
            ['{app}' => $this->decode((string) config('app.name')), '{title}' => $this->decode($title)]
        );
    }

    public function description(?string $description = null): ?string
    {
        $description = $this->decode($description ?? $this->cfg('description'));

        return is_string($description) ? $description : null;
    }

    /**
     * Prop false → off; prop string → that URL; null → config
     * (true → current URL, string → that URL, null/false → off).
     */
    public function canonical(string|bool|null $canonical = null): ?string
    {
        $canonical ??= $this->cfg('canonical');

        if ($canonical === true) {
            return URL::current();
        }

        $canonical = $this->decode($canonical);

        return is_string($canonical) && $canonical !== '' ? $canonical : null;
    }

    /**
     * Normalized image: prop (string|array) merged over config defaults.
     * Null when no src resolves — nothing should be emitted.
     *
     * @param  array<string, mixed>|string|null  $image
     * @return array<string, mixed>|null
     */
    public function image(string|array|null $image = null): ?array
    {
        if (is_string($image)) {
            $image = ['src' => $image];
        }

        $image = array_merge([
            'src' => $this->cfg('image.src'),
            'width' => $this->cfg('image.width'),
            'height' => $this->cfg('image.height'),
            'alt' => $this->cfg('image.alt'),
            'type' => $this->cfg('image.type'),
        ], array_filter($image ?? [], fn ($value) => $value !== null));

        $src = $image['src'] ?? null;

        if (! is_string($src) || $src === '') {
            return null;
        }

        $image['src'] = $src;

        return array_map($this->decode(...), array_filter($image, fn ($value) => $value !== null));
    }

    /**
     * @return array<string, mixed>
     */
    public function ogData(
        ?string $type = null,
        ?string $title = null,
        ?string $description = null,
        CarbonInterface|string|null $updatedAt = null
    ): array {
        return array_map($this->decode(...), array_filter([
            'type' => $type ?? $this->cfg('og.type'),
            'title' => $this->title($title),
            'description' => $this->description($description),
            'url' => URL::current(),
            'locale' => $this->ogLocale(),
            'site_name' => $this->cfg('og.site_name') ?? config('app.name'),
            'updated_time' => $this->isoDate($updatedAt ?? $this->cfg('og.updated_time')),
        ], fn ($value) => $value !== null));
    }

    public function ogLocale(): ?string
    {
        $locale = $this->cfg('og.locale') ?? app()->getLocale();

        return is_string($locale) && $locale !== ''
            ? str_replace('-', '_', $locale)
            : null;
    }

    /**
     * og:locale:alternate values: config list + hreflang locales minus the
     * current one and x-default.
     *
     * @param  array<string, string>|null  $hreflang
     * @return array<int, string>
     */
    public function ogLocaleAlternates(?array $hreflang = null): array
    {
        $alternates = (array) $this->cfg('og.locale_alternates', []);

        if ($hreflang) {
            $current = $this->ogLocale();
            $fromHreflang = collect(array_keys($hreflang))
                ->reject(fn ($locale) => $locale === 'x-default')
                ->map(fn ($locale) => str_replace('-', '_', (string) $locale))
                ->reject(fn ($locale) => $locale === $current);

            $alternates = array_merge($alternates, $fromHreflang->all());
        }

        return array_values(array_unique($alternates));
    }

    /**
     * @param  array<string, mixed>|string|null  $image
     * @return array<string, string>
     */
    public function ogImage(string|array|null $image = null): array
    {
        $image = $this->image($image);
        $src = $image['src'] ?? null;

        if (! is_string($src) || $src === '') {
            return [];
        }

        $tags = array_filter([
            'image' => $src,
            'image:width' => isset($image['width']) && is_scalar($image['width']) ? (string) $image['width'] : null,
            'image:height' => isset($image['height']) && is_scalar($image['height']) ? (string) $image['height'] : null,
            'image:alt' => isset($image['alt']) && is_scalar($image['alt']) ? (string) $image['alt'] : null,
            'image:type' => isset($image['type']) && is_scalar($image['type']) ? (string) $image['type'] : null,
        ], fn ($value) => $value !== null);

        if (Str::startsWith($src, 'https://')) {
            $tags['image:secure_url'] = $src;
        }

        return $tags;
    }

    /**
     * @param  array<string, mixed>|string|null  $image
     * @return array<string, string>
     */
    public function twitterData(
        ?string $title = null,
        ?string $description = null,
        string|array|null $image = null
    ): array {
        $image = $this->image($image);

        $tags = array_filter([
            'card' => $this->cfg('twitter.card'),
            'title' => $this->title($title),
            'site' => $this->cfg('twitter.site'),
            'creator' => $this->cfg('twitter.creator'),
            'description' => $this->description($description),
            'image' => $image['src'] ?? null,
            'image:alt' => $image['alt'] ?? null,
        ], fn ($value) => is_scalar($value));

        return array_map('strval', array_map($this->decode(...), $tags));
    }

    /**
     * article:* properties: prop entries merge over config defaults.
     *
     * @param  array<string, mixed>|null  $article
     * @return array<string, mixed>
     */
    public function articleData(?array $article = null): array
    {
        $article = array_merge((array) $this->cfg('article', []), $article ?? []);

        return array_map($this->decode(...), array_filter($article, fn ($value) => $value !== null));
    }

    /**
     * hreflang links: prop only; x-default is emitted last.
     *
     * @param  array<string, string>|null  $links
     * @return array<string, string>
     */
    public function hrefLangLinks(?array $links = null): array
    {
        if (! $links) {
            return [];
        }

        return collect($links)
            ->sortBy(fn ($url, $locale) => $locale === 'x-default' ? 1 : 0)
            ->all();
    }

    /**
     * null → no robots meta at all. indexing.enabled=false is the kill
     * switch; else the noindex prop can only force noindex.
     */
    public function robotsDirectives(?bool $noindex = null): ?string
    {
        if (! $this->cfg('indexing.enabled', false) || $noindex === true) {
            return $this->cfg('robots.noindex_directives');
        }

        return $this->cfg('robots.directives');
    }

    /**
     * Site credits: generic <meta name> tags (author, generator, designer,
     * Dublin Core). The component's author prop overrides the config.
     *
     * @return array<string, string>
     */
    public function standardMetas(?string $author = null): array
    {
        return array_map($this->decode(...), array_filter([
            'author' => $author ?? $this->cfg('meta.author'),
            'generator' => $this->cfg('meta.generator'),
            'designer' => $this->cfg('meta.designer'),
            'DC.creator' => $this->cfg('meta.dc_creator'),
            'DC.publisher' => $this->cfg('meta.dc_publisher'),
        ]));
    }

    /**
     * @return array<string, string>
     */
    public function verifications(): array
    {
        return array_filter([
            'google-site-verification' => $this->cfg('verification.google'),
            'facebook-domain-verification' => $this->cfg('verification.facebook'),
        ]);
    }

    /**
     * @return array{id: string, env: string}|null
     */
    public function gtm(): ?array
    {
        $id = $this->trackingAllowed() ? $this->cfg('tracking.gtm') : null;

        if (! $id) {
            return null;
        }

        return ['id' => $id, 'env' => $this->gtmEnvParameters()];
    }

    public function gtmEnvParameters(): string
    {
        $auth = $this->cfg('tracking.gtm_auth');
        $env = $this->cfg('tracking.gtm_env');

        if (! $auth || ! $env) {
            return '';
        }

        return "&gtm_auth={$auth}&gtm_preview={$env}&gtm_cookies_win=x";
    }

    public function facebookPixelId(): ?string
    {
        return $this->trackingAllowed() ? $this->cfg('tracking.facebook_pixel') : null;
    }

    public function msClarityId(): ?string
    {
        return $this->trackingAllowed() ? $this->cfg('tracking.ms_clarity') : null;
    }

    /**
     * Master switch for all tracking snippets: an explicit opt-in, not
     * inferred from APP_ENV (staging deployments also run production).
     */
    protected function trackingAllowed(): bool
    {
        return (bool) $this->cfg('tracking.enabled', false);
    }

    /**
     * AI-related <head> metas (Bing page-level controls, TDMRep).
     *
     * @return array<int, array{name: string, content: string}>
     */
    public function aiMetas(): array
    {
        $metas = [];

        if ($value = $this->cfg('ai.meta.bing_ai_training')) {
            $metas[] = ['name' => 'Bingbot', 'content' => "ai-training:{$value}"];
        }

        if ($value = $this->cfg('ai.meta.bing_ai_grounding')) {
            $metas[] = ['name' => 'Bingbot', 'content' => "ai-grounding:{$value}"];
        }

        if ($value = $this->cfg('ai.meta.tdm_reservation')) {
            $metas[] = ['name' => 'tdm-reservation', 'content' => $value];
        }

        if ($value = $this->cfg('ai.meta.tdm_policy')) {
            $metas[] = ['name' => 'tdm-policy', 'content' => $value];
        }

        return $metas;
    }

    public function humansTxtUrl(): ?string
    {
        return $this->cfg('humans_txt') ? url('humans.txt') : null;
    }

    public function fediverseCreator(): ?string
    {
        return $this->cfg('social.fediverse_creator');
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function extraMetas(): array
    {
        return (array) $this->cfg('extra_metas', []);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function extraLinks(): array
    {
        return (array) $this->cfg('extra_links', []);
    }

    /**
     * JSON-LD graph: Organization + WebSite + BreadcrumbList + host-provided
     * types (blogPosting, jobPosting, …) via $schemas.
     *
     * @param  Type|array<int, Type>|null  $schemas
     * @param  BreadcrumbList|array<int, array{name: string, url: string}>|null  $breadcrumb
     */
    public function graph(Type|array|null $schemas = null, BreadcrumbList|array|null $breadcrumb = null, ?string $pageTitle = null): Graph
    {
        $graph = new Graph;

        foreach ([$this->organization(), $this->webSite(), $this->breadcrumbList($breadcrumb, $pageTitle)] as $node) {
            if ($node !== null) {
                $graph->add($node);
            }
        }

        foreach (is_array($schemas) ? $schemas : [$schemas] as $schema) {
            if ($schema instanceof Type) {
                // The graph dedupes per class+identifier — use the node's
                // @id so several same-class nodes (e.g. Service) can coexist.
                $id = $schema instanceof BaseType ? $schema->getProperty('@id') : null;
                $graph->add($schema, is_string($id) && $id !== '' ? $id : Graph::IDENTIFIER_DEFAULT);
            }
        }

        return $graph;
    }

    /**
     * @param  Type|array<int, Type>|null  $schemas
     * @param  BreadcrumbList|array<int, array{name: string, url: string}>|null  $breadcrumb
     */
    public function toScript(Type|array|null $schemas = null, BreadcrumbList|array|null $breadcrumb = null, ?string $pageTitle = null): string
    {
        return $this->graph($schemas, $breadcrumb, $pageTitle)->toScript();
    }

    public function organization(): ?BaseType
    {
        if (! $this->cfg('organization.enabled')) {
            return null;
        }

        $founder = $this->cfg('organization.founder');
        $image = $this->cfg('organization.image');

        $organization = $this->fill($this->organizationType(), [
            '@id' => $this->organizationId(),
            'name' => $this->decode($this->cfg('organization.name') ?? config('app.name')),
            'legalName' => $this->decode($this->cfg('organization.legal_name')),
            'alternateName' => $this->decode($this->cfg('organization.alternate_name')),
            'description' => $this->decode($this->cfg('organization.description')),
            'email' => $this->cfg('organization.email'),
            'telephone' => $this->cfg('organization.phone'),
            'url' => config('app.url'),
            'sameAs' => $this->nonEmpty($this->cfg('organization.same_as') ?? $this->cfg('social.same_as')),
            'areaServed' => $this->cfg('organization.area_served'),
            'slogan' => $this->decode($this->translate($this->cfg('organization.slogan'))),
            'foundingDate' => $this->cfg('organization.founding_date'),
            'knowsLanguage' => $this->nonEmpty($this->cfg('organization.knows_language')),
            'logo' => $this->organizationLogo(),
            'image' => $image !== null ? Schema::imageObject()->url($image) : null,
            'address' => $this->postalAddress(),
            'contactPoint' => $this->contactPoint(),
            'founder' => $founder !== null ? Schema::person()->name($this->decode($founder)) : null,
        ]);

        if ($this->localBusinessTyped()) {
            $this->fill($organization, [
                'geo' => $this->geoCoordinates(),
                'priceRange' => $this->cfg('organization.price_range'),
                'openingHoursSpecification' => $this->openingHours(),
            ]);
        }

        if ($this->services !== []) {
            $organization->setProperty('hasOfferCatalog', $this->offerCatalog());
        }

        return $organization;
    }

    /**
     * Concrete node class for the organization graph node — 'Organization'
     * by default, or any schema.org subtype named by organization.type
     * ('ProfessionalService', 'LocalBusiness', 'Store', …). Setting a
     * LocalBusiness subtype makes the node eligible for Google's local
     * business rich result.
     */
    protected function organizationType(): BaseType
    {
        $type = $this->cfg('organization.type');
        $class = is_string($type) && $type !== '' ? 'Spatie\\SchemaOrg\\'.Str::studly($type) : null;

        return $class !== null && is_a($class, BaseType::class, true) ? new $class : Schema::organization();
    }

    /**
     * True when organization.type resolves to a LocalBusiness subtype —
     * gates the LocalBusiness-only properties (geo, priceRange,
     * openingHoursSpecification) that are off-spec on a generic
     * Organization.
     */
    protected function localBusinessTyped(): bool
    {
        return $this->organizationType() instanceof LocalBusinessContract;
    }

    protected function geoCoordinates(): ?GeoCoordinates
    {
        $geo = (array) $this->cfg('organization.geo', []);

        if (empty($geo['latitude']) || empty($geo['longitude'])) {
            return null;
        }

        return Schema::geoCoordinates()
            ->latitude($geo['latitude'])
            ->longitude($geo['longitude']);
    }

    /**
     * The org's service catalog — services built through service() with the
     * default provider get linked back here via @id refs. Google has no
     * dedicated feature for it, but the catalog makes the LocalBusiness
     * item carry its offers in validators and knowledge-graph consumers.
     */
    protected function offerCatalog(): OfferCatalog
    {
        return Schema::offerCatalog()->itemListElement(array_map(
            function (Service $service) {
                $id = $service->getProperty('@id');

                return is_string($id) && $id !== '' ? Schema::service()->setProperty('@id', $id) : $service;
            },
            $this->services
        ));
    }

    /**
     * Compact `{"@id": "…"}` reference to the Organization node — reuse it as
     * publisher/provider/hiringOrganization inside other schemas instead of
     * duplicating the full entity. Null when Organization is disabled.
     *
     * @return array{'@id': string}|null
     */
    public function organizationRef(): ?array
    {
        return $this->cfg('organization.enabled') ? ['@id' => $this->organizationId()] : null;
    }

    /**
     * @return array{'@id': string}|null
     */
    public function webSiteRef(): ?array
    {
        return $this->cfg('website.enabled') ? ['@id' => $this->webSiteId()] : null;
    }

    public function webSite(): ?WebSite
    {
        if (! $this->cfg('website.enabled')) {
            return null;
        }

        return $this->fill(Schema::webSite(), [
            '@id' => $this->webSiteId(),
            'name' => $this->decode($this->cfg('website.name') ?? config('app.name')),
            'description' => $this->decode($this->cfg('website.description')),
            'url' => config('app.url'),
            'sameAs' => $this->nonEmpty($this->cfg('website.same_as') ?? $this->cfg('social.same_as')),
            'inLanguage' => app()->getLocale(),
            'publisher' => $this->organizationRef(),
        ]);
    }

    /**
     * Page-type nodes for the current page — pick the concrete type that
     * matches the route (aboutPage, contactPage, collectionPage). Defaults
     * link the page to the WebSite and Organization via @id; pass $props
     * to override or extend (datePublished, dateModified, breadcrumb, …).
     *
     * @param  array<string, mixed>  $props
     */
    public function webPage(array $props = []): WebPage
    {
        return $this->pageNode(Schema::webPage(), $props);
    }

    /**
     * @param  array<string, mixed>  $props
     */
    public function aboutPage(array $props = []): AboutPage
    {
        return $this->pageNode(Schema::aboutPage(), $props);
    }

    /**
     * @param  array<string, mixed>  $props
     */
    public function contactPage(array $props = []): ContactPage
    {
        return $this->pageNode(Schema::contactPage(), $props);
    }

    /**
     * @param  array<string, mixed>  $props
     */
    public function collectionPage(array $props = []): CollectionPage
    {
        return $this->pageNode(Schema::collectionPage(), $props);
    }

    /**
     * FAQPage node — each `[question, answer]` pair becomes a nested
     * Question node with an Answer in mainEntity. Value for AI
     * citability and entity clarity; Google restricts FAQ rich
     * results to government and health sites since 2023.
     *
     * @param  array<int, array{question: string, answer: string}>  $questions
     * @param  array<string, mixed>  $props
     */
    public function faqPage(array $questions = [], array $props = []): FAQPage
    {
        return $this->pageNode(Schema::fAQPage(), array_merge([
            'mainEntity' => array_map(
                fn (array $item) => Schema::question()
                    ->name($this->decode($item['question']))
                    ->acceptedAnswer(Schema::answer()->text($this->decode($item['answer']))),
                $questions
            ),
        ], $props));
    }

    /**
     * Service node — provider defaults to the Organization @id. Services
     * carrying the default provider are collected into the org node's
     * hasOfferCatalog → OfferCatalog when the graph is built, so build
     * them before the component renders (the @php block of the page).
     *
     * @param  array<string, mixed>  $props
     */
    public function service(array $props = []): Service
    {
        $service = $this->fill(Schema::service(), array_merge([
            '@id' => $props['url'] ?? null,
            'provider' => $this->organizationRef(),
        ], $props));

        if ($service->getProperty('provider') === $this->organizationRef()) {
            $this->services[] = $service;
        }

        return $service;
    }

    /**
     * SoftwareApplication node for product pages — 'software' (default),
     * 'web' (WebApplication, SaaS/widgets) or 'mobile' (MobileApplication).
     * Provider defaults to the Organization @id.
     *
     * @param  array<string, mixed>  $props
     */
    public function softwareApplication(array $props = [], string $type = 'software'): SoftwareApplication|WebApplication|MobileApplication
    {
        $app = match ($type) {
            'web' => Schema::webApplication(),
            'mobile' => Schema::mobileApplication(),
            default => Schema::softwareApplication(),
        };

        return $this->fill($app, array_merge([
            '@id' => $props['url'] ?? null,
            'provider' => $this->organizationRef(),
        ], $props));
    }

    /**
     * Article node — publisher defaults to the Organization @id and
     * mainEntityOfPage to the current URL.
     *
     * @param  array<string, mixed>  $props
     */
    public function article(array $props = []): Article
    {
        return $this->articleNode(Schema::article(), $props);
    }

    /**
     * @param  array<string, mixed>  $props
     */
    public function blogPosting(array $props = []): BlogPosting
    {
        return $this->articleNode(Schema::blogPosting(), $props);
    }

    /**
     * @template T of BaseType
     *
     * @param  T  $page
     * @param  array<string, mixed>  $props
     * @return T
     */
    protected function pageNode(BaseType $page, array $props): BaseType
    {
        return $this->fill($page, array_merge([
            '@id' => URL::current(),
            'url' => URL::current(),
            'name' => $this->title(),
            'inLanguage' => app()->getLocale(),
            'isPartOf' => $this->webSiteRef(),
            'about' => $this->organizationRef(),
        ], $props));
    }

    /**
     * @template T of BaseType
     *
     * @param  T  $article
     * @param  array<string, mixed>  $props
     * @return T
     */
    protected function articleNode(BaseType $article, array $props): BaseType
    {
        return $this->fill($article, array_merge([
            'publisher' => $this->organizationRef(),
            'mainEntityOfPage' => ['@id' => URL::current()],
            'inLanguage' => app()->getLocale(),
        ], $props));
    }

    protected function organizationId(): string
    {
        return $this->cfg('organization.id') ?? rtrim((string) config('app.url'), '/').'#organization';
    }

    protected function webSiteId(): string
    {
        return $this->cfg('website.id') ?? rtrim((string) config('app.url'), '/').'#website';
    }

    /**
     * @param  BreadcrumbList|array<int, array{name: string, url: string}>|null  $custom
     */
    public function breadcrumbList(BreadcrumbList|array|null $custom = null, ?string $pageTitle = null): ?BreadcrumbList
    {
        if ($custom instanceof BreadcrumbList) {
            return $custom;
        }

        if (! $this->cfg('breadcrumb.enabled')) {
            return null;
        }

        return Schema::breadcrumbList()
            ->name(config('app.name'))
            ->itemListElement($this->breadcrumbItems(is_array($custom) ? $custom : null, $pageTitle));
    }

    /**
     * @param  array<int, array{name: string, url: string}>|null  $custom
     * @return array<int, ListItem>
     */
    protected function breadcrumbItems(?array $custom, ?string $pageTitle = null): array
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $items = [$this->breadcrumbEntry(1, (string) config('app.name'), $appUrl)];
        $position = 2;

        if (is_array($custom)) {
            foreach ($custom as $entry) {
                $items[] = $this->breadcrumbEntry($position++, $entry['name'], $entry['url']);
            }

            return $items;
        }

        if (Route::currentRouteName() !== $this->cfg('breadcrumb.home_route')) {
            $items[] = $this->breadcrumbEntry($position, $pageTitle ?? $this->title(), URL::current());
        }

        return $items;
    }

    protected function breadcrumbEntry(int $position, string $name, string $url): ListItem
    {
        return Schema::listItem()
            ->position($position)
            ->item(
                Schema::webPage()
                    ->name(html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                    ->url($url)
                    ->setProperty('@id', $url)
            );
    }

    protected function organizationLogo(): ?ImageObject
    {
        $src = $this->cfg('organization.logo.src');

        if (! $src) {
            return null;
        }

        return $this->fill(Schema::imageObject()->url($src), [
            'width' => $this->cfg('organization.logo.width'),
            'height' => $this->cfg('organization.logo.height'),
        ]);
    }

    protected function postalAddress(): ?PostalAddress
    {
        $address = (array) $this->cfg('organization.address', []);

        $props = [
            'streetAddress' => $this->nonEmpty($address['street'] ?? null),
            'addressLocality' => $address['city'] ?? null,
            'addressRegion' => $address['region'] ?? null,
            'postalCode' => $address['postal_code'] ?? null,
            'addressCountry' => $address['country'] ?? null,
            'telephone' => $this->cfg('organization.phone'),
        ];

        if (! array_filter($props)) {
            return null;
        }

        return $this->fill(Schema::postalAddress(), $props);
    }

    protected function contactPoint(): ?ContactPoint
    {
        $props = [
            'telephone' => $this->cfg('organization.phone'),
            'email' => $this->cfg('organization.email'),
            'hoursAvailable' => $this->openingHours(),
            'areaServed' => $this->cfg('organization.area_served'),
        ];

        if (! array_filter($props)) {
            return null;
        }

        return $this->fill(Schema::contactPoint(), $props);
    }

    protected function openingHours(): ?OpeningHoursSpecification
    {
        $hours = (array) $this->cfg('organization.opening_hours', []);
        $days = $hours['days'] ?? [];

        if (empty($days) || empty($hours['start']) || empty($hours['end'])) {
            return null;
        }

        return Schema::openingHoursSpecification()
            ->dayOfWeek($days)
            ->opens($hours['start'])
            ->closes($hours['end']);
    }

    /**
     * Set every non-null property on the type.
     *
     * @template T of BaseType
     *
     * @param  T  $type
     * @param  array<string, mixed>  $properties
     * @return T
     */
    protected function fill(BaseType $type, array $properties): BaseType
    {
        foreach ($properties as $property => $value) {
            if ($value !== null) {
                $type->setProperty($property, $value);
            }
        }

        return $type;
    }

    /**
     * Normalize stored entities (&eacute;, &amp;amp;, &quot;) to real
     * characters — Blade and the JSON-LD encoder re-escape what their
     * context requires. Non-strings pass through.
     */
    protected function decode(mixed $value): mixed
    {
        return is_string($value)
            ? html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')
            : $value;
    }

    protected function nonEmpty(mixed $value): mixed
    {
        return is_array($value) && $value === [] ? null : $value;
    }

    protected function translate(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $translated = __($value);

        return is_string($translated) ? $translated : null;
    }

    protected function isoDate(CarbonInterface|string|null $date): ?string
    {
        return match (true) {
            $date instanceof CarbonInterface => $date->toIso8601String(),
            is_string($date) && $date !== '' => $date,
            default => null,
        };
    }

    protected function cfg(string $key, mixed $default = null): mixed
    {
        return config("meta-tags.{$key}", $default);
    }
}
