<?php

namespace Infernalmedia\MetaTags\Http\Controllers;

use Illuminate\Http\Response;
use Infernalmedia\MetaTags\MetaTags;

class HumansTxtController
{
    public function __invoke(MetaTags $meta): Response
    {
        $path = config('meta-tags.humans_txt');

        abort_unless(is_string($path) && $path !== '' && is_file($path), 404);

        $content = file_get_contents($path);

        abort_if($content === false, 404);

        $standards = $meta->standardMetas();

        $replacements = [
            'app_name' => (string) config('app.name'),
            'app_url' => (string) config('app.url'),
            'agency_url' => (string) config('meta-tags.agency.url'),
            'agency_domain' => (string) parse_url((string) config('meta-tags.agency.url'), PHP_URL_HOST),
            'agency_email' => str_replace('@', ' [at] ', (string) config('meta-tags.agency.email')),
            'linkedin_agency_url' => (string) config('meta-tags.agency.linkedin'),
            'fb_agency_url' => (string) config('meta-tags.agency.facebook'),
            'twitter' => (string) config('meta-tags.twitter.creator'),
            'author' => $standards['author'] ?? '',
            'generator' => $standards['generator'] ?? '',
            'designer' => $standards['designer'] ?? '',
            'dc_creator' => $standards['DC.creator'] ?? '',
            'dc_publisher' => $standards['DC.publisher'] ?? '',
        ];

        if (($modified = filemtime($path)) !== false) {
            $replacements['modified'] = date('Y/m/d', $modified);
        }

        foreach ($replacements as $token => $value) {
            $content = str_replace('{'.$token.'}', $value, $content);
        }

        return response(
            $content,
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }
}
