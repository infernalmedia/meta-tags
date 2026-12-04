<?php

namespace Infernalmedia\MetaTags\Http\Controllers;

use Illuminate\Http\Response;

class LlmsTxtController
{
    public function __invoke(): Response
    {
        $path = config('meta-tags.ai.llms_txt');

        abort_unless(is_string($path) && $path !== '' && is_file($path), 404);

        $content = file_get_contents($path);

        abort_if($content === false, 404);

        return response(
            $content,
            200,
            ['Content-Type' => 'text/markdown; charset=UTF-8']
        );
    }
}
