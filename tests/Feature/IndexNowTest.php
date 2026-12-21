<?php

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

namespace Infernalmedia\MetaTags\Tests\Feature;

use Illuminate\Support\Facades\Http;
use Illuminate\Testing\PendingCommand;
use Infernalmedia\MetaTags\MetaTagsServiceProvider;
use Infernalmedia\MetaTags\Tests\TestCase;

class IndexNowTest extends TestCase
{
    public function test_key_route_not_registered_without_key(): void
    {
        $this->get('/abc123.txt')->assertNotFound();
    }

    public function test_key_route_serves_the_key_file(): void
    {
        config()->set('meta-tags.indexnow.key', 'deadbeef1234');
        app()->register(MetaTagsServiceProvider::class, force: true);

        $response = $this->get('/deadbeef1234.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->assertSame('deadbeef1234', $response->getContent());
    }

    public function test_command_submits_url_list(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        config()->set('meta-tags.indexnow.key', 'deadbeef1234');
        config()->set('app.url', 'https://example.com');

        $this->indexNow(['urls' => ['https://example.com/a', 'https://example.com/b']])
            ->assertSuccessful();

        Http::assertSent(fn ($request) => $request->url() === 'https://api.indexnow.org/indexnow'
            && $request['host'] === 'example.com'
            && $request['key'] === 'deadbeef1234'
            && $request['keyLocation'] === 'https://example.com/deadbeef1234.txt'
            && $request['urlList'] === ['https://example.com/a', 'https://example.com/b']);
    }

    public function test_command_uses_config_urls_when_no_args(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        config()->set('meta-tags.indexnow.key', 'deadbeef1234');
        config()->set('meta-tags.indexnow.urls', ['https://example.com/a-propos']);

        $this->indexNow()->assertSuccessful();

        Http::assertSent(fn ($request) => $request['urlList'] === ['https://example.com/a-propos']);
    }

    public function test_command_fails_without_key(): void
    {
        Http::fake();

        $this->indexNow(['urls' => ['https://example.com/a']])->assertFailed();

        Http::assertNothingSent();
    }

    public function test_command_fails_without_any_urls(): void
    {
        Http::fake();

        config()->set('meta-tags.indexnow.key', 'deadbeef1234');

        $this->indexNow()->assertFailed();

        Http::assertNothingSent();
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function indexNow(array $arguments = []): PendingCommand
    {
        $command = $this->artisan('meta-tags:index-now', $arguments);

        $this->assertInstanceOf(PendingCommand::class, $command);

        return $command;
    }
}
