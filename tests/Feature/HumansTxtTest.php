<?php

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

namespace Infernalmedia\MetaTags\Tests\Feature;

use Infernalmedia\MetaTags\MetaTagsServiceProvider;
use Infernalmedia\MetaTags\Tests\TestCase;

class HumansTxtTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();

        $this->file = sys_get_temp_dir().'/humans-'.uniqid().'.txt';
        file_put_contents($this->file, "/* TEAM */\nInfernal Média");
    }

    protected function tearDown(): void
    {
        @unlink($this->file);

        parent::tearDown();
    }

    public function test_route_not_registered_when_disabled(): void
    {
        $this->get('/humans.txt')->assertNotFound();
    }

    public function test_route_registered_even_when_indexing_disabled(): void
    {
        config()->set('meta-tags.humans_txt', $this->file);
        config()->set('meta-tags.indexing.enabled', false);
        app()->register(MetaTagsServiceProvider::class, force: true);

        $this->get('/humans.txt')->assertOk();
    }

    public function test_route_serves_plain_text_file(): void
    {
        config()->set('meta-tags.humans_txt', $this->file);
        app()->register(MetaTagsServiceProvider::class, force: true);

        $response = $this->get('/humans.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $content = $response->getContent();

        $this->assertIsString($content);
        $this->assertStringContainsString('Infernal Média', $content);
    }

    public function test_route_substitutes_modified_placeholder(): void
    {
        file_put_contents($this->file, "/* SITE */\nLast update: {modified}");

        config()->set('meta-tags.humans_txt', $this->file);
        app()->register(MetaTagsServiceProvider::class, force: true);

        $response = $this->get('/humans.txt');

        $response->assertOk();

        $mtime = filemtime($this->file);

        $this->assertNotFalse($mtime);
        $this->assertStringContainsString('Last update: '.date('Y/m/d', $mtime), (string) $response->getContent());
        $this->assertStringNotContainsString('{modified}', (string) $response->getContent());
    }

    public function test_route_substitutes_config_tokens(): void
    {
        file_put_contents($this->file, "Author: {author}\nSite: {app_url}\nAgency: {agency_url}\nContact: {agency_email}\nLinkedIn: {linkedin_agency_url}\nFacebook: {fb_agency_url}\nTwitter: {twitter}\nSoftware: {generator}\nDC: {dc_creator}");

        config()->set('app.url', 'https://example.test');
        config()->set('meta-tags.agency', [
            'url' => 'https://infernal.media',
            'email' => 'bonjour@infernal.media',
            'linkedin' => 'https://linkedin.com/company/infernal-media',
            'facebook' => 'https://facebook.com/infernalmedia',
        ]);
        config()->set('meta-tags.twitter.creator', '@infernalmedia');
        config()->set('meta-tags.meta', [
            'author' => 'Infernal Média',
            'generator' => null,
            'designer' => null,
            'dc_creator' => 'Infernal Média inc.',
            'dc_publisher' => null,
        ]);
        config()->set('meta-tags.humans_txt', $this->file);
        app()->register(MetaTagsServiceProvider::class, force: true);

        $content = (string) $this->get('/humans.txt')->getContent();

        $this->assertStringContainsString('Author: Infernal Média', $content);
        $this->assertStringContainsString('Site: https://example.test', $content);
        $this->assertStringContainsString('Agency: https://infernal.media', $content);
        $this->assertStringContainsString('Contact: bonjour [at] infernal.media', $content);
        $this->assertStringNotContainsString('bonjour@infernal.media', $content);
        $this->assertStringContainsString('LinkedIn: https://linkedin.com/company/infernal-media', $content);
        $this->assertStringContainsString('Facebook: https://facebook.com/infernalmedia', $content);
        $this->assertStringContainsString('Twitter: @infernalmedia', $content);
        $this->assertStringContainsString('DC: Infernal Média inc.', $content);
        $this->assertStringContainsString('Software: ', $content);
        $this->assertStringNotContainsString('{generator}', $content);
    }

    public function test_route_404s_when_file_missing(): void
    {
        config()->set('meta-tags.humans_txt', '/nonexistent/humans.txt');
        app()->register(MetaTagsServiceProvider::class, force: true);

        $this->get('/humans.txt')->assertNotFound();
    }
}
