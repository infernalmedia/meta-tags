<?php

namespace Infernalmedia\MetaTags\Support;

use Illuminate\Support\Str;

class RobotsTxtGenerator
{
    /**
     * Build the robots.txt body. $baseUrl is the request's
     * scheme+host (multi-domain safe) — falls back to config('app.url').
     *
     * Deliberately permissive even when indexing is off: a Disallow here
     * would stop crawlers from ever reading the noindex meta/header, so
     * already-indexed URLs could never deindex (Google's documented
     * behavior). Crawling must stay open for "Excluded by noindex" to work.
     */
    public function generate(?string $baseUrl = null): string
    {
        $lines = [];
        $userAgents = (array) config('meta-tags.robots_txt.user_agents', []);

        foreach ($userAgents as $agent => $rules) {
            $block = ["User-agent: {$agent}"];

            foreach ((array) ($rules['allow'] ?? []) as $path) {
                $block[] = "Allow: {$path}";
            }

            foreach ((array) ($rules['disallow'] ?? []) as $path) {
                $block[] = "Disallow: {$path}";
            }

            $lines[] = implode("\n", $block);
        }

        if (config('meta-tags.robots_txt.include_ai_crawlers')) {
            $starAllow = (array) ($userAgents['*']['allow'] ?? []);
            $starDisallow = (array) ($userAgents['*']['disallow'] ?? []);

            foreach ((array) config('meta-tags.ai.crawlers', []) as $agent => $policy) {
                if (! in_array($policy, ['allow', 'disallow'], true)) {
                    continue;
                }

                if ($policy === 'disallow') {
                    $lines[] = "User-agent: {$agent}\nDisallow: /";

                    continue;
                }

                // A named group replaces the '*' group entirely (RFC 9309) —
                // repeat its rules so allowed bots can't crawl excluded paths.
                $block = ["User-agent: {$agent}"];

                foreach ($starAllow as $path) {
                    $block[] = "Allow: {$path}";
                }

                foreach ($starDisallow as $path) {
                    $block[] = "Disallow: {$path}";
                }

                $block[] = 'Allow: /';
                $lines[] = implode("\n", $block);
            }

            $usage = config('meta-tags.ai.usage_ai_training');

            if ($usage === 'disallow') {
                $lines[] = "User-agent: __usage_ai-training\nDisallow: /";
            } elseif ($usage === 'allow') {
                $block = array_merge(
                    ['User-agent: __usage_ai-training'],
                    array_map(fn ($path) => "Allow: {$path}", $starAllow),
                    array_map(fn ($path) => "Disallow: {$path}", $starDisallow),
                    ['Allow: /'],
                );
                $lines[] = implode("\n", $block);
            }
        }

        foreach ($this->sitemaps($baseUrl) as $sitemap) {
            $lines[] = "Sitemap: {$sitemap}";
        }

        if ($delay = config('meta-tags.robots_txt.crawl_delay')) {
            $lines[] = "Crawl-delay: {$delay}";
        }

        return implode("\n\n", $lines)."\n";
    }

    /**
     * @return array<int, string>
     */
    private function sitemaps(?string $baseUrl): array
    {
        $sitemaps = config('meta-tags.robots_txt.sitemaps');

        if ($sitemaps === null) {
            $sitemaps = ['sitemap.xml'];
        }

        return array_values(array_filter(
            array_map(fn ($sitemap) => $this->absoluteUrl((string) $sitemap, $baseUrl), (array) $sitemaps)
        ));
    }

    private function absoluteUrl(string $sitemap, ?string $baseUrl): ?string
    {
        if ($sitemap === '') {
            return null;
        }

        if (Str::startsWith($sitemap, ['http://', 'https://'])) {
            return $sitemap;
        }

        $base = rtrim($baseUrl ?? (string) config('app.url'), '/');

        return $base.'/'.ltrim($sitemap, '/');
    }
}
