<?php

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

namespace Infernalmedia\MetaTags\Tests\Feature;

use Infernalmedia\MetaTags\MetaTagsServiceProvider;
use Infernalmedia\MetaTags\Support\RobotsTxtGenerator;
use Infernalmedia\MetaTags\Tests\TestCase;

class RobotsTxtTest extends TestCase
{
    public function test_route_is_not_registered_when_disabled(): void
    {
        $this->get('/robots.txt')->assertNotFound();
    }

    public function test_route_serves_generated_robots_txt(): void
    {
        config()->set('meta-tags.robots_txt.enabled', true);
        app()->register(MetaTagsServiceProvider::class, force: true);

        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $content = $response->getContent();

        $this->assertIsString($content);
        $this->assertStringContainsString('User-agent: *', $content);
        $this->assertStringContainsString('User-agent: GPTBot', $content);
        $this->assertStringContainsString('User-agent: __usage_ai-training', $content);
    }

    public function test_generator_blocks_training_and_allows_search_bots(): void
    {
        $content = app(RobotsTxtGenerator::class)->generate('https://example.com');

        $this->assertStringContainsString("User-agent: GPTBot\nDisallow: /", $content);
        $this->assertStringContainsString("User-agent: ClaudeBot\nDisallow: /", $content);
        $this->assertStringContainsString("User-agent: CCBot\nDisallow: /", $content);
        $this->assertStringContainsString("User-agent: OAI-SearchBot\nAllow: /", $content);
        $this->assertStringContainsString("User-agent: PerplexityBot\nAllow: /", $content);
        $this->assertStringContainsString("User-agent: __usage_ai-training\nDisallow: /", $content);
    }

    public function test_allowed_ai_crawlers_inherit_star_rules(): void
    {
        config()->set('meta-tags.robots_txt.user_agents', [
            '*' => ['disallow' => ['/demo/*', '/romeo-test'], 'allow' => ['/public']],
        ]);

        $content = app(RobotsTxtGenerator::class)->generate('https://example.com');

        // An 'allow' group replaces the '*' group entirely (RFC 9309) — the
        // wildcard rules must be repeated or they'd stop applying to that bot.
        $this->assertStringContainsString(
            "User-agent: OAI-SearchBot\nAllow: /public\nDisallow: /demo/*\nDisallow: /romeo-test\nAllow: /",
            $content
        );

        // A 'disallow' group already covers every path — nothing to inherit.
        $this->assertStringContainsString("User-agent: GPTBot\nDisallow: /\n", $content);
        $this->assertStringNotContainsString("User-agent: GPTBot\nDisallow: /\nAllow", $content);
    }

    public function test_usage_token_group_inherits_star_rules_when_allowed(): void
    {
        config()->set('meta-tags.ai.usage_ai_training', 'allow');
        config()->set('meta-tags.robots_txt.user_agents', [
            '*' => ['disallow' => ['/demo/*'], 'allow' => []],
        ]);

        $content = app(RobotsTxtGenerator::class)->generate('https://example.com');

        $this->assertStringContainsString(
            "User-agent: __usage_ai-training\nDisallow: /demo/*\nAllow: /",
            $content
        );
    }

    public function test_crawler_policy_is_overridable(): void
    {
        config()->set('meta-tags.ai.crawlers.GPTBot', 'allow');
        config()->set('meta-tags.ai.crawlers.OAI-SearchBot', 'disallow');
        config()->set('meta-tags.ai.crawlers.PerplexityBot', null);

        $content = app(RobotsTxtGenerator::class)->generate('https://example.com');

        $this->assertStringContainsString("User-agent: GPTBot\nAllow: /", $content);
        $this->assertStringContainsString("User-agent: OAI-SearchBot\nDisallow: /", $content);
        $this->assertStringNotContainsString('PerplexityBot', $content);
    }

    public function test_all_ai_crawlers_can_be_disallowed(): void
    {
        config()->set('meta-tags.ai.crawlers', array_map(
            fn () => 'disallow',
            config('meta-tags.ai.crawlers')
        ));

        $content = app(RobotsTxtGenerator::class)->generate('https://example.com');

        $this->assertStringContainsString("User-agent: OAI-SearchBot\nDisallow: /", $content);
        $this->assertStringNotContainsString('Allow: /', $content);
    }

    public function test_ai_crawlers_can_be_excluded(): void
    {
        config()->set('meta-tags.robots_txt.include_ai_crawlers', false);

        $content = app(RobotsTxtGenerator::class)->generate('https://example.com');

        $this->assertStringNotContainsString('GPTBot', $content);
        $this->assertStringNotContainsString('__usage_ai-training', $content);
    }

    public function test_custom_user_agent_rules(): void
    {
        config()->set('meta-tags.robots_txt.user_agents', [
            '*' => ['disallow' => ['/admin', '/demo/*'], 'allow' => ['/public']],
        ]);

        $content = app(RobotsTxtGenerator::class)->generate('https://example.com');

        $this->assertStringContainsString("User-agent: *\nAllow: /public\nDisallow: /admin\nDisallow: /demo/*", $content);
    }

    public function test_sitemap_defaults_to_request_host(): void
    {
        $content = app(RobotsTxtGenerator::class)->generate('https://tenant.example.com');

        $this->assertStringContainsString('Sitemap: https://tenant.example.com/sitemap.xml', $content);
    }

    public function test_custom_sitemaps_list(): void
    {
        config()->set('meta-tags.robots_txt.sitemaps', ['sitemap.xml', 'https://cdn.example.com/other.xml']);

        $content = app(RobotsTxtGenerator::class)->generate('https://example.com');

        $this->assertStringContainsString('Sitemap: https://example.com/sitemap.xml', $content);
        $this->assertStringContainsString('Sitemap: https://cdn.example.com/other.xml', $content);
    }

    public function test_sitemaps_can_be_disabled(): void
    {
        config()->set('meta-tags.robots_txt.sitemaps', []);

        $this->assertStringNotContainsString('Sitemap:', app(RobotsTxtGenerator::class)->generate('https://example.com'));
    }

    public function test_crawl_delay(): void
    {
        config()->set('meta-tags.robots_txt.crawl_delay', 10);

        $this->assertStringContainsString('Crawl-delay: 10', app(RobotsTxtGenerator::class)->generate('https://example.com'));
    }

    public function test_indexing_kill_switch_keeps_robots_txt_permissive(): void
    {
        config()->set('meta-tags.indexing.enabled', false);

        $robotsTxt = app(RobotsTxtGenerator::class)->generate('https://example.com');

        // Crawling must stay open — a Disallow would hide the noindex signals
        // and prevent deindexing (Search Console "Indexed, though blocked").
        $this->assertStringNotContainsString("User-agent: *\nDisallow: /", $robotsTxt);
        $this->assertStringContainsString('Sitemap: https://example.com/sitemap.xml', $robotsTxt);
    }
}
