<?php

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

namespace Infernalmedia\MetaTags\Tests\Feature;

use Infernalmedia\MetaTags\MetaTagsServiceProvider;
use Infernalmedia\MetaTags\Tests\TestCase;

class LlmsTxtTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();

        $this->file = sys_get_temp_dir().'/llms-'.uniqid().'.txt';
        file_put_contents($this->file, "# Test\n\n> A llms.txt file.");
    }

    protected function tearDown(): void
    {
        @unlink($this->file);

        parent::tearDown();
    }

    public function test_route_not_registered_when_disabled(): void
    {
        $this->get('/llms.txt')->assertNotFound();
    }

    public function test_route_not_registered_when_indexing_disabled(): void
    {
        config()->set('meta-tags.ai.llms_txt', $this->file);
        config()->set('meta-tags.indexing.enabled', false);
        app()->register(MetaTagsServiceProvider::class, force: true);

        $this->get('/llms.txt')->assertNotFound();
    }

    public function test_route_serves_markdown_file(): void
    {
        config()->set('meta-tags.ai.llms_txt', $this->file);
        app()->register(MetaTagsServiceProvider::class, force: true);

        $response = $this->get('/llms.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');

        $content = $response->getContent();

        $this->assertIsString($content);
        $this->assertStringContainsString('A llms.txt file', $content);
    }

    public function test_route_404s_when_file_missing(): void
    {
        config()->set('meta-tags.ai.llms_txt', '/nonexistent/llms.txt');
        app()->register(MetaTagsServiceProvider::class, force: true);

        $this->get('/llms.txt')->assertNotFound();
    }
}
