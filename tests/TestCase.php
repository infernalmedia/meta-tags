<?php

namespace Infernalmedia\MetaTags\Tests;

use Infernalmedia\MetaTags\MetaTagsServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [MetaTagsServiceProvider::class];
    }

    /**
     * Indexing is opt-in (indexing.enabled defaults to false) — tests run in
     * "enabled" mode unless they exercise the kill switch itself. Set here
     * because this hook runs before providers boot (route registration).
     */
    protected function getEnvironmentSetUp($app): void
    {
        config()->set('meta-tags.indexing.enabled', true);
    }
}
