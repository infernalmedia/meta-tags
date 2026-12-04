<?php

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

namespace Infernalmedia\MetaTags\Tests\Feature;

use Infernalmedia\MetaTags\MetaTagsServiceProvider;
use Infernalmedia\MetaTags\Tests\TestCase;

class SitemapXmlTest extends TestCase
{
    public function test_sitemap_route_absent_when_indexing_enabled(): void
    {
        // TestCase enables indexing before boot — the route never registered.
        $this->get('/sitemap.xml')->assertNotFound();
    }

    public function test_sitemap_route_serves_empty_urlset_when_indexing_disabled(): void
    {
        config()->set('meta-tags.indexing.enabled', false);
        app()->register(MetaTagsServiceProvider::class, force: true);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $content = $response->getContent();

        $this->assertIsString($content);
        $this->assertStringContainsString('<urlset', $content);
        $this->assertStringNotContainsString('<url>', $content);
    }
}
