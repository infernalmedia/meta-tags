<?php

namespace Infernalmedia\MetaTags\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class UpgradeConfigCommand extends Command
{
    protected $signature = 'meta-tags:upgrade
        {--dry-run : Print the migrated config without writing it}
        {--force : Rewrite even when the published config already looks like v2}';

    protected $description = 'Migrate a published v1 config/meta-tags.php (camelCase keys) to the v2 snake_case structure';

    /**
     * v2 keys written as env() calls, preserving the old resolved value as the
     * env fallback.
     *
     * @var array<string, string>
     */
    private const ENV_KEYS = [
        'verification.google' => 'GOOGLE_SITE_VERIFICATION',
        'verification.facebook' => 'FACEBOOK_DOMAIN_VERIFICATION',
        'tracking.gtm' => 'GOOGLE_TAG_MANAGER',
        'tracking.gtm_auth' => 'GOOGLE_TAG_MANAGER_AUTH',
        'tracking.gtm_env' => 'GOOGLE_TAG_MANAGER_ENV',
        'tracking.facebook_pixel' => 'FACEBOOK_PIXEL_ID',
        'tracking.ms_clarity' => 'MS_CLARITY_ID',
        'organization.opening_hours.start' => 'OPENING_HOURS_START',
        'organization.opening_hours.end' => 'OPENING_HOURS_END',
    ];

    public function handle(): int
    {
        $path = config_path('meta-tags.php');

        if (! file_exists($path)) {
            $this->components->warn('No published config/meta-tags.php — run vendor:publish --tag=meta-tags-config first.');

            return self::SUCCESS;
        }

        $old = include $path;

        if (! is_array($old)) {
            $this->components->error('config/meta-tags.php does not return an array.');

            return self::FAILURE;
        }

        if ($this->isV2($old) && ! $this->option('force')) {
            $this->components->info('config/meta-tags.php already uses the v2 structure — nothing to do.');

            return self::SUCCESS;
        }

        $contents = $this->render($this->map($old));

        if ($this->option('dry-run')) {
            $this->line($contents);

            return self::SUCCESS;
        }

        file_put_contents($path, $contents);

        $this->formatWithPint($path);

        $this->components->info('config/meta-tags.php migrated to the v2 structure.');

        $this->components->bulletList([
            'Republish the views if you customized them: vendor:publish --tag=meta-tags-views',
            'Props were renamed in blades: page-title→title, meta-image→image, custom-breadcrumb→breadcrumb',
            'show_website_to_robots was mapped to robots.directives; env-based noindex is off by default',
            'See MIGRATION.md for the full key map and new features',
        ]);

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function isV2(array $config): bool
    {
        return array_key_exists('robots_txt', $config)
            || array_key_exists('tracking', $config)
            || array_key_exists('verification', $config);
    }

    /**
     * @param  array<string, mixed>  $old
     * @return array<string, mixed>
     */
    private function map(array $old): array
    {
        $new = include __DIR__.'/../../../config/meta-tags.php';

        $new['robots']['directives'] = ($old['show_website_to_robots'] ?? false)
            ? 'index, follow'
            : 'noindex, nofollow';
        // v1 had no environment-based noindex — keep that exact behavior.
        $new['robots']['noindex_environments'] = [];

        $new['verification']['google'] = $old['googleSiteVerification'] ?? null;
        $new['verification']['facebook'] = ($old['enable_facebook_tracking'] ?? false)
            ? ($old['facebookDomainVerification'] ?? null)
            : null;

        $new['tracking']['gtm'] = ($old['enable_google_tag_tracking'] ?? false)
            ? ($old['googleTagManager'] ?? null)
            : null;
        $new['tracking']['gtm_auth'] = $old['googleTagManagerAuth'] ?? null;
        $new['tracking']['gtm_env'] = $old['googleTagManagerEnv'] ?? null;

        $socialNetworks = (array) ($old['social_networks'] ?? []);
        $new['image']['src'] = $socialNetworks['default_image'] ?? null;

        $sameAs = [];

        foreach ($socialNetworks as $network => $url) {
            if ($network === 'default_image' || ! $url) {
                continue;
            }

            if ($network === 'twitter') {
                if (is_string($url) && ! str_starts_with($url, 'http')) {
                    $new['twitter']['site'] = $url;
                    $new['twitter']['creator'] = $url;

                    continue;
                }
            }

            $sameAs[] = $url;
        }

        $new['social']['same_as'] = $sameAs;

        $new['organization']['slogan'] = $old['slogan'] ?? null;
        $new['organization']['phone'] = $old['organization']['phone'] ?? null;
        $new['organization']['address'] = [
            'street' => array_filter([(string) ($old['organization']['address'] ?? '')]),
            'city' => $old['organization']['city'] ?? null,
            'region' => $old['organization']['region'] ?? null,
            'postal_code' => $old['organization']['postal_code'] ?? null,
            'country' => $old['organization']['country'] ?? null,
        ];
        $new['organization']['opening_hours']['start'] = $old['opening_hours_start'] ?? null;
        $new['organization']['opening_hours']['end'] = $old['opening_hours_end'] ?? null;

        return $new;
    }

    /**
     * @param  array<string, mixed>  $new
     */
    private function render(array $new): string
    {
        $envCalls = [];

        foreach (self::ENV_KEYS as $dot => $env) {
            $envCalls[$env] = data_get($new, $dot);
            data_set($new, $dot, "%%ENV:{$env}%%");
        }

        $exported = var_export($new, true);

        foreach ($envCalls as $env => $value) {
            $exported = str_replace(
                "'%%ENV:{$env}%%'",
                $value === null
                    ? "env('{$env}')"
                    : "env('{$env}', ".var_export($value, true).')',
                $exported
            );
        }

        return "<?php\n\nreturn ".$exported.";\n";
    }

    private function formatWithPint(string $path): void
    {
        $pint = base_path('vendor/bin/pint');

        if (! is_file($pint)) {
            return;
        }

        Process::run([$pint, $path])->throw();
    }
}
