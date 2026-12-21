<?php

namespace Infernalmedia\MetaTags\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Serves the IndexNow key verification file at /{key}.txt — registered only
 * when indexnow.key is set.
 */
class IndexNowKeyController
{
    public function __invoke(): Response
    {
        return response(
            (string) config('meta-tags.indexnow.key'),
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }
}
