<?php

namespace Infernalmedia\MetaTags\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Infernalmedia\MetaTags\Support\RobotsTxtGenerator;

class RobotsTxtController
{
    public function __invoke(Request $request, RobotsTxtGenerator $robots): Response
    {
        return response(
            $robots->generate($request->getSchemeAndHttpHost()),
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }
}
