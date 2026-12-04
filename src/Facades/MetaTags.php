<?php

namespace Infernalmedia\MetaTags\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Infernalmedia\MetaTags\MetaTags
 */
class MetaTags extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Infernalmedia\MetaTags\MetaTags::class;
    }
}
