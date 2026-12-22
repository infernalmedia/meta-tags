<?php

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

namespace Infernalmedia\MetaTags\Tests\Feature;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\URL;
use Infernalmedia\MetaTags\Facades\MetaTags as MetaTagsFacade;
use Infernalmedia\MetaTags\MetaTags;
use Infernalmedia\MetaTags\Tests\TestCase;
use Spatie\SchemaOrg\Contracts\LocalBusinessContract;
use Spatie\SchemaOrg\GeoCoordinates;
use Spatie\SchemaOrg\ListItem;
use Spatie\SchemaOrg\OfferCatalog;
use Spatie\SchemaOrg\Person;
use Spatie\SchemaOrg\PostalAddress;
use Spatie\SchemaOrg\Schema;
use Spatie\SchemaOrg\WebPage;

class MetaTagsServiceTest extends TestCase
{
    private MetaTags $metaTags;

    protected function setUp(): void
    {
        parent::setUp();

        $this->metaTags = app(MetaTags::class);
    }

    public function test_title_falls_back_to_app_name(): void
    {
        config()->set('app.name', 'Mon Site');

        $this->assertSame('Mon Site', $this->metaTags->title());
    }

    public function test_title_applies_format_to_explicit_value(): void
    {
        config()->set('app.name', 'Mon Site');

        $this->assertSame('Mon Site | Services', $this->metaTags->title('Services'));
    }

    public function test_title_uses_config_default_then_format(): void
    {
        config()->set('app.name', 'Mon Site');
        config()->set('meta-tags.title.default', 'Accueil');
        config()->set('meta-tags.title.format', '{title} — {app}');

        $this->assertSame('Accueil — Mon Site', $this->metaTags->title());
    }

    public function test_title_prop_beats_config_default(): void
    {
        config()->set('app.name', 'Mon Site');
        config()->set('meta-tags.title.default', 'Accueil');

        $this->assertSame('Mon Site | Services', $this->metaTags->title('Services'));
    }

    public function test_description_prefers_prop_then_config_then_null(): void
    {
        $this->assertNull($this->metaTags->description());

        config()->set('meta-tags.description', 'Description globale');
        $this->assertSame('Description globale', $this->metaTags->description());
        $this->assertSame('Prop', $this->metaTags->description('Prop'));
    }

    public function test_canonical_defaults_to_current_url(): void
    {
        $this->assertSame(URL::current(), $this->metaTags->canonical());
    }

    public function test_canonical_accepts_url_and_can_be_disabled(): void
    {
        $this->assertSame('https://example.com/page', $this->metaTags->canonical('https://example.com/page'));
        $this->assertNull($this->metaTags->canonical(false));

        config()->set('meta-tags.canonical', null);
        $this->assertNull($this->metaTags->canonical());
    }

    public function test_image_accepts_string_and_merges_config_dimensions(): void
    {
        $image = $this->metaTags->image('https://example.com/og.jpg');

        $this->assertNotNull($image);
        $this->assertSame('https://example.com/og.jpg', $image['src']);
        $this->assertSame(1200, $image['width']);
        $this->assertSame(630, $image['height']);
    }

    public function test_image_falls_back_to_config_src(): void
    {
        config()->set('meta-tags.image.src', 'https://example.com/default.jpg');

        $image = $this->metaTags->image();

        $this->assertNotNull($image);
        $this->assertSame('https://example.com/default.jpg', $image['src']);
    }

    public function test_image_is_null_without_src(): void
    {
        $this->assertNull($this->metaTags->image());
        $this->assertNull($this->metaTags->image(['width' => 800]));
    }

    public function test_image_prop_overrides_config(): void
    {
        config()->set('meta-tags.image', ['src' => 'https://example.com/default.jpg', 'width' => 1, 'height' => 1]);

        $image = $this->metaTags->image(['src' => 'https://example.com/og.jpg', 'alt' => 'Alt']);

        $this->assertNotNull($image);
        $this->assertSame('https://example.com/og.jpg', $image['src']);
        $this->assertSame(1, $image['width']);
        $this->assertSame('Alt', $image['alt']);
    }

    public function test_og_locale_uses_underscore_format(): void
    {
        app()->setLocale('fr-CA');

        $this->assertSame('fr_CA', $this->metaTags->ogData()['locale']);
    }

    public function test_og_locale_config_override(): void
    {
        config()->set('meta-tags.og.locale', 'en_US');

        $this->assertSame('en_US', $this->metaTags->ogData()['locale']);
    }

    public function test_og_data_contains_type_title_url_and_site_name(): void
    {
        config()->set('app.name', 'Mon Site');

        $og = $this->metaTags->ogData('article', 'Services');

        $this->assertSame('article', $og['type']);
        $this->assertSame('Mon Site | Services', $og['title']);
        $this->assertSame(URL::current(), $og['url']);
        $this->assertSame('Mon Site', $og['site_name']);
    }

    public function test_og_updated_time_from_prop_and_config(): void
    {
        $this->assertArrayNotHasKey('updated_time', $this->metaTags->ogData());

        $this->assertSame('2026-01-01', $this->metaTags->ogData(updatedAt: '2026-01-01')['updated_time']);
        $this->assertSame(
            Carbon::parse('2026-06-01')->toIso8601String(),
            $this->metaTags->ogData(updatedAt: Carbon::parse('2026-06-01'))['updated_time']
        );
    }

    public function test_og_locale_alternates_from_hreflang(): void
    {
        app()->setLocale('fr');

        $alternates = $this->metaTags->ogLocaleAlternates(['fr' => 'https://a/fr', 'en' => 'https://a/en', 'x-default' => 'https://a']);

        $this->assertSame(['en'], $alternates);
    }

    public function test_og_image_emits_dimensions_and_secure_url(): void
    {
        $tags = $this->metaTags->ogImage('https://example.com/og.jpg');

        $this->assertSame('https://example.com/og.jpg', $tags['image']);
        $this->assertSame('https://example.com/og.jpg', $tags['image:secure_url']);
        $this->assertSame('1200', $tags['image:width']);
        $this->assertSame('630', $tags['image:height']);
    }

    public function test_twitter_title_uses_resolved_title(): void
    {
        config()->set('app.name', 'Mon Site');

        $this->assertSame('Mon Site | Services', $this->metaTags->twitterData('Services')['title']);
    }

    public function test_article_data_merges_prop_over_config(): void
    {
        config()->set('meta-tags.article', ['publisher' => 'https://facebook.com/page', 'section' => 'Blog']);

        $data = $this->metaTags->articleData(['section' => 'Tech', 'tag' => 'php']);

        $this->assertSame('Tech', $data['section']);
        $this->assertSame('php', $data['tag']);
        $this->assertSame('https://facebook.com/page', $data['publisher']);
    }

    public function test_hreflang_puts_x_default_last(): void
    {
        $links = $this->metaTags->hrefLangLinks(['x-default' => 'https://a', 'en' => 'https://a/en', 'fr' => 'https://a/fr']);

        $this->assertSame('x-default', array_key_last($links));
        $this->assertSame([], $this->metaTags->hrefLangLinks());
    }

    public function test_stored_entities_decode_to_real_characters(): void
    {
        config()->set('app.name', 'Caf&eacute; &amp;co');

        $this->assertSame('Café &co | Le début', $this->metaTags->title('Le d&eacute;but'));
        // &amp;amp; is the encoding of the literal text "&amp;" — one decode level.
        $this->assertSame('A &amp; B', $this->metaTags->description('A &amp;amp; B'));
    }

    public function test_robots_directives_default_config(): void
    {
        $this->assertSame('index, follow', $this->metaTags->robotsDirectives());
        $this->assertSame('noindex, nofollow', $this->metaTags->robotsDirectives(true));
    }

    public function test_robots_directives_null_omits_tag(): void
    {
        config()->set('meta-tags.robots.directives', null);

        $this->assertNull($this->metaTags->robotsDirectives());
    }

    public function test_verifications_filtered(): void
    {
        config()->set('meta-tags.verification', ['google' => 'g-token', 'facebook' => null]);

        $this->assertSame(['google-site-verification' => 'g-token'], $this->metaTags->verifications());
    }

    public function test_standard_metas_filtered_and_decoded(): void
    {
        config()->set('meta-tags.meta', [
            'author' => 'Infernal M&eacute;dia',
            'generator' => 'Infernal Média',
            'designer' => null,
            'dc_creator' => 'Infernal Média inc.',
            'dc_publisher' => null,
        ]);

        $this->assertSame([
            'author' => 'Infernal Média',
            'generator' => 'Infernal Média',
            'DC.creator' => 'Infernal Média inc.',
        ], $this->metaTags->standardMetas());
    }

    public function test_standard_metas_author_prop_overrides_config(): void
    {
        config()->set('meta-tags.meta.author', 'Config Author');

        $this->assertSame('Config Author', $this->metaTags->standardMetas()['author']);
        $this->assertSame('Jane Doe', $this->metaTags->standardMetas('Jane Doe')['author']);
    }

    public function test_humans_txt_url_only_when_configured(): void
    {
        $this->assertNull($this->metaTags->humansTxtUrl());

        config()->set('meta-tags.humans_txt', '/tmp/humans.txt');
        $this->assertSame(url('humans.txt'), $this->metaTags->humansTxtUrl());
    }

    public function test_gtm_off_when_no_id(): void
    {
        $this->assertNull($this->metaTags->gtm());
    }

    public function test_gtm_returns_id_and_env_parameters(): void
    {
        config()->set('meta-tags.tracking.enabled', true);
        config()->set('meta-tags.tracking.gtm', 'GTM-ABC');
        $this->assertSame(['id' => 'GTM-ABC', 'env' => ''], $this->metaTags->gtm());

        config()->set('meta-tags.tracking.gtm_auth', 'auth-x');
        config()->set('meta-tags.tracking.gtm_env', 'env-2');

        $gtm = $this->metaTags->gtm();

        $this->assertStringStartsWith('&gtm_auth=auth-x', (string) $gtm['env']);
        $this->assertStringEndsWith('&gtm_cookies_win=x', (string) $gtm['env']);
    }

    public function test_tracking_suppressed_when_not_enabled(): void
    {
        config()->set('meta-tags.tracking.gtm', 'GTM-ABC');
        config()->set('meta-tags.tracking.facebook_pixel', '123');
        config()->set('meta-tags.tracking.ms_clarity', 'abc');

        $this->assertNull($this->metaTags->gtm());
        $this->assertNull($this->metaTags->facebookPixelId());
        $this->assertNull($this->metaTags->msClarityId());
    }

    public function test_tracking_emitted_when_enabled(): void
    {
        config()->set('meta-tags.tracking.enabled', true);
        config()->set('meta-tags.tracking.gtm', 'GTM-ABC');
        config()->set('meta-tags.tracking.facebook_pixel', '123');
        config()->set('meta-tags.tracking.ms_clarity', 'abc');

        $this->assertSame(['id' => 'GTM-ABC', 'env' => ''], $this->metaTags->gtm());
        $this->assertSame('123', $this->metaTags->facebookPixelId());
        $this->assertSame('abc', $this->metaTags->msClarityId());
    }

    public function test_ai_metas_emit_bing_and_tdm(): void
    {
        config()->set('meta-tags.ai.meta.bing_ai_training', 'disallow');
        config()->set('meta-tags.ai.meta.bing_ai_grounding', 'disallowextended');
        config()->set('meta-tags.ai.meta.tdm_reservation', 'all');
        config()->set('meta-tags.ai.meta.tdm_policy', 'https://example.com/tdm.json');

        $this->assertSame([
            ['name' => 'Bingbot', 'content' => 'ai-training:disallow'],
            ['name' => 'Bingbot', 'content' => 'ai-grounding:disallowextended'],
            ['name' => 'tdm-reservation', 'content' => 'all'],
            ['name' => 'tdm-policy', 'content' => 'https://example.com/tdm.json'],
        ], $this->metaTags->aiMetas());
    }

    public function test_organization_builds_full_type(): void
    {
        config()->set('app.name', 'Infernal');
        config()->set('meta-tags.organization', [
            'enabled' => true,
            'name' => 'Infernal Média',
            'legal_name' => 'INFERNAL MÉDIA INC.',
            'email' => 'a@b.c',
            'phone' => '+15817030733',
            'logo' => ['src' => 'https://a/logo.png', 'width' => 200, 'height' => 200],
            'address' => ['street' => ['1 rue X'], 'city' => 'Québec', 'region' => 'QC', 'postal_code' => 'G1N', 'country' => 'Canada'],
            'opening_hours' => ['days' => ['Monday'], 'start' => '08:30', 'end' => '18:30'],
            'area_served' => 'North_America',
            'slogan' => 'Slogan',
            'same_as' => ['https://fb.com/x'],
        ]);

        $org = $this->metaTags->organization();

        $this->assertNotNull($org);
        $props = $org->getProperties();

        $this->assertSame('Infernal Média', $props['name']);
        $this->assertSame('INFERNAL MÉDIA INC.', $props['legalName']);
        $this->assertSame('+15817030733', $props['telephone']);
        $this->assertSame('https://fb.com/x', $props['sameAs'][0]);
        $this->assertInstanceOf(PostalAddress::class, $props['address']);
        $this->assertSame('Québec', $props['address']->getProperty('addressLocality'));
        $this->assertNotNull($props['contactPoint']);
    }

    public function test_organization_emits_stable_id(): void
    {
        config()->set('app.url', 'https://example.com');

        $org = $this->metaTags->organization();

        $this->assertNotNull($org);
        $this->assertSame('https://example.com#organization', $org->getProperty('@id'));
    }

    public function test_organization_extended_fields(): void
    {
        config()->set('meta-tags.organization.founding_date', '2009');
        config()->set('meta-tags.organization.knows_language', ['fr', 'en']);
        config()->set('meta-tags.organization.founder', 'Jean Lalande');

        $org = $this->metaTags->organization();

        $this->assertNotNull($org);
        $props = $org->getProperties();

        $this->assertSame('2009', $props['foundingDate']);
        $this->assertSame(['fr', 'en'], $props['knowsLanguage']);
        $this->assertInstanceOf(Person::class, $props['founder']);
        $this->assertSame('Jean Lalande', $props['founder']->getProperty('name'));
    }

    public function test_organization_type_switches_to_named_subtype(): void
    {
        $org = $this->metaTags->organization();
        $this->assertNotNull($org);
        $this->assertSame('Organization', $org->getType());

        config()->set('meta-tags.organization.type', 'ProfessionalService');

        $org = $this->metaTags->organization();

        $this->assertNotNull($org);
        $this->assertSame('ProfessionalService', $org->getType());
        $this->assertInstanceOf(LocalBusinessContract::class, $org);
    }

    public function test_organization_local_business_fields(): void
    {
        config()->set('meta-tags.organization.type', 'ProfessionalService');
        config()->set('meta-tags.organization.geo', ['latitude' => 46.791008, 'longitude' => -71.287232]);
        config()->set('meta-tags.organization.price_range', '$$');
        config()->set('meta-tags.organization.opening_hours', [
            'days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
            'start' => '08:30:00',
            'end' => '18:00:00',
        ]);

        $org = $this->metaTags->organization();

        $this->assertNotNull($org);
        $props = $org->getProperties();

        $this->assertInstanceOf(GeoCoordinates::class, $props['geo']);
        $this->assertSame(46.791008, $props['geo']->getProperty('latitude'));
        $this->assertSame(-71.287232, $props['geo']->getProperty('longitude'));
        $this->assertSame('$$', $props['priceRange']);
        $this->assertSame('08:30:00', $props['openingHoursSpecification']->getProperty('opens'));
    }

    public function test_organization_skips_local_business_fields_on_plain_organization(): void
    {
        config()->set('meta-tags.organization.geo', ['latitude' => 46.791008, 'longitude' => -71.287232]);
        config()->set('meta-tags.organization.price_range', '$$');
        config()->set('meta-tags.organization.opening_hours', [
            'days' => ['Monday'],
            'start' => '08:30:00',
            'end' => '18:00:00',
        ]);

        $org = $this->metaTags->organization();

        $this->assertNotNull($org);
        $props = $org->getProperties();

        $this->assertSame('Organization', $org->getType());
        $this->assertArrayNotHasKey('geo', $props);
        $this->assertArrayNotHasKey('priceRange', $props);
        $this->assertArrayNotHasKey('openingHoursSpecification', $props);
    }

    public function test_organization_offer_catalog_lists_org_provided_services(): void
    {
        config()->set('app.url', 'https://example.com');

        $this->metaTags->service(['name' => 'A', 'url' => 'https://example.com/services#a']);
        $this->metaTags->service(['name' => 'B']); // no url → no @id → embedded
        $this->metaTags->service([
            'name' => 'C',
            'url' => 'https://example.com/services#c',
            'provider' => ['@id' => 'https://other.example#org'],
        ]);

        $org = $this->metaTags->organization();

        $this->assertNotNull($org);
        $catalog = $org->getProperty('hasOfferCatalog');

        $this->assertInstanceOf(OfferCatalog::class, $catalog);
        $items = $catalog->getProperty('itemListElement');
        $this->assertCount(2, $items);
        $this->assertSame('Service', $items[0]->getType());
        $this->assertSame('https://example.com/services#a', $items[0]->getProperty('@id'));
        $this->assertSame('B', $items[1]->getProperty('name'));
    }

    public function test_organization_has_no_offer_catalog_without_services(): void
    {
        $org = $this->metaTags->organization();

        $this->assertNotNull($org);
        $this->assertNull($org->getProperty('hasOfferCatalog'));
    }

    public function test_organization_ref_returns_id_link(): void
    {
        config()->set('app.url', 'https://example.com');

        $this->assertSame(['@id' => 'https://example.com#organization'], $this->metaTags->organizationRef());

        config()->set('meta-tags.organization.enabled', false);

        $this->assertNull($this->metaTags->organizationRef());
    }

    public function test_website_links_to_organization(): void
    {
        config()->set('app.url', 'https://example.com');

        $site = $this->metaTags->webSite();

        $this->assertNotNull($site);
        $this->assertSame('https://example.com#website', $site->getProperty('@id'));
        $this->assertSame(['@id' => 'https://example.com#organization'], $site->getProperty('publisher'));
    }

    public function test_website_has_no_publisher_without_organization(): void
    {
        config()->set('meta-tags.organization.enabled', false);

        $site = $this->metaTags->webSite();

        $this->assertNotNull($site);
        $this->assertNull($site->getProperty('publisher'));
    }

    public function test_web_page_builder_defaults(): void
    {
        config()->set('app.url', 'https://example.com');
        config()->set('app.name', 'Mon Site');
        app()->setLocale('fr');

        $page = $this->metaTags->webPage();

        $this->assertSame('http://localhost', $page->getProperty('@id'));
        $this->assertSame('http://localhost', $page->getProperty('url'));
        $this->assertSame('fr', $page->getProperty('inLanguage'));
        $this->assertSame(['@id' => 'https://example.com#website'], $page->getProperty('isPartOf'));
        $this->assertSame(['@id' => 'https://example.com#organization'], $page->getProperty('about'));
    }

    public function test_page_type_builders_return_concrete_types(): void
    {
        $this->assertSame('AboutPage', $this->metaTags->aboutPage()->getType());
        $this->assertSame('ContactPage', $this->metaTags->contactPage()->getType());
        $this->assertSame('CollectionPage', $this->metaTags->collectionPage()->getType());
    }

    public function test_service_builder_links_provider_to_organization(): void
    {
        config()->set('app.url', 'https://example.com');

        $service = $this->metaTags->service([
            'name' => 'Conception Web',
            'serviceType' => 'Web design',
            'url' => 'https://example.com/services#web',
        ]);

        $this->assertSame('Conception Web', $service->getProperty('name'));
        $this->assertSame('Web design', $service->getProperty('serviceType'));
        $this->assertSame('https://example.com/services#web', $service->getProperty('@id'));
        $this->assertSame(['@id' => 'https://example.com#organization'], $service->getProperty('provider'));
    }

    public function test_same_type_nodes_need_distinct_ids_to_share_a_graph(): void
    {
        $graph = $this->metaTags->graph([
            $this->metaTags->service(['name' => 'A', 'url' => 'https://example.com#a']),
            $this->metaTags->service(['name' => 'B', 'url' => 'https://example.com#b']),
        ]);

        $this->assertStringContainsString('https://example.com#a', $graph->toScript());
        $this->assertStringContainsString('https://example.com#b', $graph->toScript());
    }

    public function test_software_application_builder(): void
    {
        config()->set('app.url', 'https://example.com');

        $app = $this->metaTags->softwareApplication([
            'name' => 'Alfred',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
        ]);

        $this->assertSame('SoftwareApplication', $app->getType());
        $this->assertSame('Alfred', $app->getProperty('name'));
        $this->assertSame('BusinessApplication', $app->getProperty('applicationCategory'));
        $this->assertSame(['@id' => 'https://example.com#organization'], $app->getProperty('provider'));

        $this->assertSame('WebApplication', $this->metaTags->softwareApplication([], 'web')->getType());
        $this->assertSame('MobileApplication', $this->metaTags->softwareApplication([], 'mobile')->getType());
    }

    public function test_faq_page_builder_maps_questions_to_main_entity(): void
    {
        config()->set('app.url', 'https://example.com');
        app()->setLocale('fr');

        $faq = $this->metaTags->faqPage([
            ['question' => 'Combien de temps pour activer Alfred ?', 'answer' => 'Deux semaines.'],
            ['question' => 'Est-ce compatible avec mon CRM ?', 'answer' => 'Oui, Activix.'],
        ]);

        $this->assertSame('FAQPage', $faq->getType());
        $this->assertSame('fr', $faq->getProperty('inLanguage'));
        $this->assertSame(['@id' => 'https://example.com#website'], $faq->getProperty('isPartOf'));
        $this->assertSame(['@id' => 'https://example.com#organization'], $faq->getProperty('about'));

        $questions = $faq->getProperty('mainEntity');
        $this->assertCount(2, $questions);
        $this->assertSame('Question', $questions[0]->getType());
        $this->assertSame('Combien de temps pour activer Alfred ?', $questions[0]->getProperty('name'));
        $this->assertSame('Answer', $questions[0]->getProperty('acceptedAnswer')->getType());
        $this->assertSame('Deux semaines.', $questions[0]->getProperty('acceptedAnswer')->getProperty('text'));
    }

    public function test_article_builders_default_publisher_and_page(): void
    {
        config()->set('app.url', 'https://example.com');
        app()->setLocale('en');

        $post = $this->metaTags->blogPosting(['headline' => 'An article']);

        $this->assertSame('BlogPosting', $post->getType());
        $this->assertSame('An article', $post->getProperty('headline'));
        $this->assertSame(['@id' => 'https://example.com#organization'], $post->getProperty('publisher'));
        $this->assertSame(['@id' => 'http://localhost'], $post->getProperty('mainEntityOfPage'));
        $this->assertSame('en', $post->getProperty('inLanguage'));

        $this->assertSame('Article', $this->metaTags->article()->getType());
    }

    public function test_indexing_kill_switch_forces_noindex_and_cannot_be_overridden(): void
    {
        config()->set('meta-tags.indexing.enabled', false);

        $this->assertSame('noindex, nofollow', $this->metaTags->robotsDirectives());
        $this->assertSame('noindex, nofollow', $this->metaTags->robotsDirectives(false));
    }

    public function test_organization_disabled_returns_null(): void
    {
        config()->set('meta-tags.organization.enabled', false);

        $this->assertNull($this->metaTags->organization());
    }

    public function test_organization_minimal_still_emits_app_name(): void
    {
        config()->set('app.name', 'Mon Site');

        $org = $this->metaTags->organization();

        $this->assertNotNull($org);
        $this->assertSame('Mon Site', $org->getProperty('name'));
    }

    public function test_website_disabled_returns_null(): void
    {
        config()->set('meta-tags.website.enabled', false);

        $this->assertNull($this->metaTags->webSite());
    }

    public function test_breadcrumb_custom_list_passthrough(): void
    {
        $custom = Schema::breadcrumbList()->name('X');

        $this->assertSame($custom, $this->metaTags->breadcrumbList($custom));
    }

    public function test_breadcrumb_disabled_returns_null(): void
    {
        config()->set('meta-tags.breadcrumb.enabled', false);

        $this->assertNull($this->metaTags->breadcrumbList());
    }

    public function test_breadcrumb_array_entries_after_homepage(): void
    {
        config()->set('app.url', 'https://example.com');
        config()->set('app.name', 'Mon Site');

        $list = $this->metaTags->breadcrumbList([
            ['name' => 'Blog', 'url' => 'https://example.com/blog'],
            ['name' => 'Post', 'url' => 'https://example.com/blog/post'],
        ]);

        $this->assertNotNull($list);
        $items = $list->getProperty('itemListElement');

        $this->assertIsArray($items);
        $this->assertCount(3, $items);
        $this->assertInstanceOf(ListItem::class, $items[1]);
        $this->assertSame(2, $items[1]->getProperty('position'));
        $this->assertInstanceOf(WebPage::class, $items[1]->getProperty('item'));
        $this->assertSame('Blog', $items[1]->getProperty('item')->getProperty('name'));
    }

    public function test_graph_contains_default_nodes_and_custom_schemas(): void
    {
        config()->set('app.name', 'Mon Site');

        $graph = $this->metaTags->graph(Schema::blogPosting()->headline('Un article'));
        $types = array_map(
            fn ($node) => $node->getType(),
            Arr::flatten($graph->getNodes())
        );

        $this->assertContains('Organization', $types);
        $this->assertContains('WebSite', $types);
        $this->assertContains('BreadcrumbList', $types);
        $this->assertContains('BlogPosting', $types);
    }

    public function test_to_script_renders_ld_json_script(): void
    {
        config()->set('app.name', 'Mon Site');

        $script = $this->metaTags->toScript();

        $this->assertStringContainsString('application/ld+json', $script);
        $this->assertStringContainsString('Organization', $script);
    }

    public function test_facade_resolves_service(): void
    {
        config()->set('app.name', 'Mon Site');

        $this->assertSame('Mon Site', MetaTagsFacade::title());
    }

    public function test_graph_without_optional_nodes(): void
    {
        config()->set('meta-tags.organization.enabled', false);
        config()->set('meta-tags.website.enabled', false);
        config()->set('meta-tags.breadcrumb.enabled', false);

        $graph = $this->metaTags->graph();

        $this->assertEmpty($graph->getNodes());
    }
}
