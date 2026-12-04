<?php

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

namespace Infernalmedia\MetaTags\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Infernalmedia\MetaTags\Http\Middleware\EmitRobotsTagHeaders;
use Infernalmedia\MetaTags\Tests\TestCase;

class EmitRobotsTagHeadersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(EmitRobotsTagHeaders::class)->get('/_test-page', fn () => 'ok');
    }

    public function test_sets_x_robots_tag_header(): void
    {
        $this->get('/_test-page')->assertHeader('X-Robots-Tag', 'index, follow');
    }

    public function test_indexing_kill_switch_forces_noindex_header(): void
    {
        config()->set('meta-tags.indexing.enabled', false);

        $this->get('/_test-page')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_no_header_when_disabled_or_null(): void
    {
        config()->set('meta-tags.robots.header', false);

        $this->get('/_test-page')->assertHeaderMissing('X-Robots-Tag');

        config()->set('meta-tags.robots.header', true);
        config()->set('meta-tags.robots.directives', null);

        $this->get('/_test-page')->assertHeaderMissing('X-Robots-Tag');
    }
}
