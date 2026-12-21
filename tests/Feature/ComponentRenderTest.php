<?php

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

namespace Infernalmedia\MetaTags\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Infernalmedia\MetaTags\MetaTags as MetaTagsService;
use Infernalmedia\MetaTags\Tests\TestCase;

class ComponentRenderTest extends TestCase
{
    private function render(string $component = '<x-infernal-meta-tags />'): string
    {
        return Blade::render($component);
    }

    public function test_meta_values_are_html_escaped(): void
    {
        $payload = '"><script>alert(1)</script>';

        $html = Blade::render(
            '<x-infernal-meta-tags :title="$evil" :article="[\'author\' => $evil]" />',
            ['evil' => $payload]
        );

        $this->assertStringNotContainsString($payload, $html);
        $this->assertStringContainsString('&quot;&gt;&lt;script&gt;', $html);
    }

    public function test_stored_entities_render_as_real_characters(): void
    {
        $html = $this->render('<x-infernal-meta-tags title="Caf&eacute; &amp; Restaurant" />');

        $this->assertStringContainsString('Café &amp; Restaurant', $html);
        $this->assertStringNotContainsString('&eacute;', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }

    public function test_renders_title_from_app_name(): void
    {
        config()->set('app.name', 'Mon Site');

        $this->assertStringContainsString('<title>Mon Site</title>', $this->render());
    }

    public function test_renders_credit_metas(): void
    {
        config()->set('meta-tags.meta', [
            'author' => 'Infernal Média',
            'generator' => 'Infernal Média',
            'designer' => null,
            'dc_creator' => 'Infernal Média inc.',
            'dc_publisher' => null,
        ]);

        $html = $this->render();

        $this->assertStringContainsString('<meta name="author"', $html);
        $this->assertStringContainsString('content="Infernal Média"', $html);
        $this->assertStringContainsString('<meta name="generator"', $html);
        $this->assertStringContainsString('<meta name="DC.creator"', $html);
        $this->assertStringNotContainsString('name="designer"', $html);
        $this->assertStringNotContainsString('name="DC.publisher"', $html);
    }

    public function test_author_prop_overrides_config(): void
    {
        config()->set('meta-tags.meta.author', 'Config Author');

        $html = $this->render('<x-infernal-meta-tags author="Jane Doe" />');

        $this->assertStringContainsString('content="Jane Doe"', $html);
        $this->assertStringNotContainsString('Config Author', $html);
    }

    public function test_renders_humans_txt_link_when_configured(): void
    {
        config()->set('meta-tags.humans_txt', '/tmp/humans.txt');

        $html = $this->render();

        $this->assertStringContainsString('rel="author"', $html);
        $this->assertStringContainsString('type="text/plain"', $html);
        $this->assertStringContainsString('humans.txt', $html);
    }

    public function test_renders_formatted_title_prop(): void
    {
        config()->set('app.name', 'Mon Site');

        $this->assertStringContainsString('<title>Mon Site | Services</title>', $this->render('<x-infernal-meta-tags title="Services" />'));
    }

    public function test_omits_description_when_unset(): void
    {
        $this->assertStringNotContainsString('name="description"', $this->render());
    }

    public function test_renders_description(): void
    {
        $html = $this->render('<x-infernal-meta-tags description="Ma description" />');

        $this->assertStringContainsString('name="description"', $html);
        $this->assertStringContainsString('Ma description', $html);
    }

    public function test_renders_canonical_by_default(): void
    {
        $this->assertStringContainsString('rel="canonical"', $this->render());
    }

    public function test_canonical_can_be_disabled_per_page(): void
    {
        $this->assertStringNotContainsString('rel="canonical"', $this->render('<x-infernal-meta-tags :canonical="false" />'));
    }

    public function test_renders_index_by_default(): void
    {
        $this->assertStringContainsString('content="index, follow"', $this->render());
    }

    public function test_noindex_prop_forces_directives(): void
    {
        $this->assertStringContainsString('content="noindex, nofollow"', $this->render('<x-infernal-meta-tags :noindex="true" />'));
    }

    public function test_indexing_kill_switch_renders_noindex(): void
    {
        config()->set('meta-tags.indexing.enabled', false);

        $this->assertStringContainsString('content="noindex, nofollow"', $this->render());
    }

    public function test_renders_verification_tags(): void
    {
        config()->set('meta-tags.verification', ['google' => 'g-token', 'facebook' => 'fb-token']);

        $html = $this->render();

        $this->assertStringContainsString('name="google-site-verification"', $html);
        $this->assertStringContainsString('name="facebook-domain-verification"', $html);
    }

    public function test_renders_hreflang_with_x_default_last(): void
    {
        $html = $this->render('<x-infernal-meta-tags :hreflang="[\'x-default\' => \'https://a\', \'en\' => \'https://a/en\', \'fr\' => \'https://a/fr\']" />');

        $this->assertStringContainsString('hreflang="en"', $html);
        $this->assertStringContainsString('hreflang="x-default"', $html);
        $this->assertLessThan(
            strpos($html, 'hreflang="x-default"'),
            strpos($html, 'hreflang="en"')
        );
    }

    public function test_renders_og_tags(): void
    {
        config()->set('app.name', 'Mon Site');

        $html = $this->render('<x-infernal-meta-tags title="Services" />');

        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('Mon Site | Services', $html);
        $this->assertStringContainsString('property="og:type"', $html);
        $this->assertStringContainsString('property="og:locale"', $html);
        $this->assertStringContainsString('property="og:site_name"', $html);
    }

    public function test_og_locale_uses_underscore(): void
    {
        app()->setLocale('fr-CA');

        $this->assertStringContainsString('content="fr_CA"', $this->render());
    }

    public function test_renders_og_locale_alternates_from_hreflang(): void
    {
        app()->setLocale('fr');

        $html = $this->render('<x-infernal-meta-tags :hreflang="[\'fr\' => \'https://a/fr\', \'en\' => \'https://a/en\']" />');

        $this->assertStringContainsString('property="og:locale:alternate"', $html);
        $this->assertStringContainsString('content="en"', $html);
    }

    public function test_renders_og_image_with_dimensions(): void
    {
        $html = $this->render('<x-infernal-meta-tags :image="[\'src\' => \'https://a/og.jpg\', \'alt\' => \'Couverture\']" />');

        $this->assertStringContainsString('property="og:image"', $html);
        $this->assertStringContainsString('property="og:image:width"', $html);
        $this->assertStringContainsString('property="og:image:alt"', $html);
    }

    public function test_no_og_image_without_src(): void
    {
        $this->assertStringNotContainsString('og:image', $this->render());
    }

    public function test_renders_twitter_card_with_resolved_title(): void
    {
        config()->set('app.name', 'Mon Site');
        config()->set('meta-tags.twitter.site', '@infernal');

        $html = $this->render('<x-infernal-meta-tags title="Services" />');

        $this->assertStringContainsString('name="twitter:card"', $html);
        $this->assertStringContainsString('Mon Site | Services', $html);
        $this->assertStringContainsString('content="@infernal"', $html);
    }

    public function test_renders_article_tags(): void
    {
        $html = $this->render('<x-infernal-meta-tags :article="[\'published_time\' => \'2026-01-01\', \'section\' => \'Blog\']" />');

        $this->assertStringContainsString('property="article:published_time"', $html);
        $this->assertStringContainsString('property="article:section"', $html);
    }

    public function test_renders_ai_metas(): void
    {
        config()->set('meta-tags.ai.meta.bing_ai_training', 'disallow');
        config()->set('meta-tags.ai.meta.tdm_reservation', 'all');

        $html = $this->render();

        $this->assertStringContainsString('content="ai-training:disallow"', $html);
        $this->assertStringContainsString('name="tdm-reservation"', $html);
    }

    public function test_renders_fediverse_creator(): void
    {
        config()->set('meta-tags.social.fediverse_creator', '@a@b.c');

        $this->assertStringContainsString('name="fediverse:creator"', $this->render());
    }

    public function test_renders_extra_metas_and_links(): void
    {
        config()->set('meta-tags.extra_metas', [['name' => 'theme-color', 'content' => '#ff0000']]);
        config()->set('meta-tags.extra_links', [['rel' => 'manifest', 'href' => '/site.webmanifest']]);

        $html = $this->render();

        $this->assertStringContainsString('name="theme-color"', $html);
        $this->assertStringContainsString('rel="manifest"', $html);
    }

    public function test_pushes_json_ld_to_default_js_stack(): void
    {
        $html = Blade::render('<x-infernal-meta-tags />@stack("js")');

        $this->assertStringContainsString('application/ld+json', $html);
        $this->assertStringContainsString('BreadcrumbList', $html);
    }

    public function test_json_ld_inline_when_stack_null(): void
    {
        config()->set('meta-tags.stacks.json_ld', null);

        $html = $this->render();

        $this->assertStringContainsString('application/ld+json', $html);
    }

    public function test_json_ld_custom_stack_name(): void
    {
        config()->set('meta-tags.stacks.json_ld', 'scripts');

        $html = Blade::render('<x-infernal-meta-tags />@stack("scripts")');

        $this->assertStringContainsString('application/ld+json', $html);
    }

    public function test_renders_gtm_on_configured_stack(): void
    {
        config()->set('meta-tags.tracking.enabled', true);
        config()->set('meta-tags.tracking.gtm', 'GTM-ABC123');

        $html = Blade::render('<x-infernal-meta-tags />@stack("head-js")@stack("top-body")');

        $this->assertStringContainsString('googletagmanager.com/gtm.js', $html);
        $this->assertStringContainsString('googletagmanager.com/ns.html', $html);
        $this->assertStringContainsString('GTM-ABC123', $html);
    }

    public function test_gtm_inline_when_stack_null(): void
    {
        config()->set('meta-tags.tracking.enabled', true);
        config()->set('meta-tags.tracking.gtm', 'GTM-ABC123');
        config()->set('meta-tags.stacks.gtm_script', null);
        config()->set('meta-tags.stacks.gtm_noscript', null);

        $html = $this->render();

        $this->assertStringContainsString('googletagmanager.com/gtm.js', $html);
        $this->assertStringContainsString('googletagmanager.com/ns.html', $html);
    }

    public function test_renders_facebook_pixel(): void
    {
        config()->set('meta-tags.tracking.enabled', true);
        config()->set('meta-tags.tracking.facebook_pixel', '12345');
        config()->set('meta-tags.stacks.facebook_pixel', null);

        $html = $this->render();

        $this->assertStringContainsString('fbq', $html);
        $this->assertStringContainsString('12345', $html);
    }

    public function test_renders_ms_clarity(): void
    {
        config()->set('meta-tags.tracking.enabled', true);
        config()->set('meta-tags.tracking.ms_clarity', 'abc123');
        config()->set('meta-tags.stacks.ms_clarity', null);

        $html = $this->render();

        $this->assertStringContainsString('clarity.ms/tag', $html);
        $this->assertStringContainsString('abc123', $html);
    }

    public function test_custom_schemas_are_added_to_graph(): void
    {
        config()->set('meta-tags.stacks.json_ld', null);

        $html = Blade::render(
            '<x-infernal-meta-tags :schemas="\Spatie\SchemaOrg\Schema::blogPosting()->headline(\'Un article\')" />'
        );

        $this->assertStringContainsString('BlogPosting', $html);
        $this->assertStringContainsString('Un article', $html);
    }

    public function test_short_alias_renders(): void
    {
        config()->set('app.name', 'Mon Site');

        $this->assertStringContainsString('<title>Mon Site</title>', $this->render('<x-meta-tags />'));
    }

    public function test_component_uses_a_bound_service_subclass(): void
    {
        app()->instance(MetaTagsService::class, new class extends MetaTagsService
        {
            public function title(?string $title = null): string
            {
                return 'Titre custom';
            }

            protected function breadcrumbItems(?array $custom, ?string $pageTitle = null): array
            {
                return [];
            }
        });

        $html = Blade::render('<x-infernal-meta-tags />@stack("js")');

        $this->assertStringContainsString('<title>Titre custom</title>', $html);
        $this->assertStringNotContainsString('ListItem', $html);
    }
}
