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
}
