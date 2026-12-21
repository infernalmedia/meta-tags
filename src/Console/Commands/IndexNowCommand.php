<?php

namespace Infernalmedia\MetaTags\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class IndexNowCommand extends Command
{
    protected $signature = 'meta-tags:index-now
        {urls?* : URLs to submit (falls back to the indexnow.urls config)}';

    protected $description = 'Submit URLs to IndexNow so Bing/Copilot re-indexes updated content quickly';

    public function handle(): int
    {
        $key = config('meta-tags.indexnow.key');

        if (! $key) {
            $this->components->error('Set indexnow.key (INDEXNOW_KEY) before submitting — the key file must be reachable at /{key}.txt.');

            return self::FAILURE;
        }

        /** @var array<int, string> $urls */
        $urls = $this->argument('urls') ?: (array) config('meta-tags.indexnow.urls', []);

        if ($urls === []) {
            $this->components->error('No URLs to submit — pass them as arguments or fill indexnow.urls.');

            return self::FAILURE;
        }

        $base = rtrim((string) config('app.url'), '/');
        $host = config('meta-tags.indexnow.host') ?? parse_url($base, PHP_URL_HOST);

        $response = Http::asJson()
            ->timeout(15)
            ->post(
                (string) config('meta-tags.indexnow.endpoint', 'https://api.indexnow.org/indexnow'),
                [
                    'host' => $host,
                    'key' => $key,
                    'keyLocation' => "{$base}/{$key}.txt",
                    'urlList' => array_values($urls),
                ]
            );

        if (! $response->successful()) {
            $this->components->error("IndexNow rejected the submission (HTTP {$response->status()}).");

            return self::FAILURE;
        }

        $this->components->info(sprintf('Submitted %d URL(s) to IndexNow.', count($urls)));

        return self::SUCCESS;
    }
}
