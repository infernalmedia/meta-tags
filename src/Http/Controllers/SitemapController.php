<?php

namespace Infernalmedia\MetaTags\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Serves an empty urlset — registered only when indexing.enabled is false,
 * so it shadows the app's real sitemap route (package routes boot before
 * the app's route files load).
 */
class SitemapController
{
    public function __invoke(): Response
    {
        return response(
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>',
            200,
            ['Content-Type' => 'application/xml; charset=UTF-8']
        );
    }
}
