<?php

namespace Infernalmedia\MetaTags\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Infernalmedia\MetaTags\MetaTags;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optional middleware: sets X-Robots-Tag with the same directives the
 * component computes — covers non-HTML responses too. Register it in the
 * app's middleware stack when wanted.
 */
class EmitRobotsTagHeaders
{
    public function __construct(private readonly MetaTags $metaTags) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (config('meta-tags.robots.header')) {
            if ($directives = $this->metaTags->robotsDirectives()) {
                $response->headers->set('X-Robots-Tag', $directives);
            }
        }

        return $response;
    }
}
