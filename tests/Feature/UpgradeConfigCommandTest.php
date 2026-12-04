<?php

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

namespace Infernalmedia\MetaTags\Tests\Feature;

use Illuminate\Testing\PendingCommand;
use Infernalmedia\MetaTags\Tests\TestCase;

class UpgradeConfigCommandTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = config_path('meta-tags.php');
        @unlink($this->path);
    }

    protected function tearDown(): void
    {
        @unlink($this->path);

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function upgradeCommand(array $options = []): PendingCommand
    {
        $command = $this->artisan('meta-tags:upgrade', $options);

        $this->assertInstanceOf(PendingCommand::class, $command);

        return $command;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function writeV1Config(array $overrides = []): void
    {
        $v1 = array_merge([
            'show_website_to_robots' => false,
            'enable_facebook_tracking' => true,
            'enable_google_tag_tracking' => true,
            'opening_hours_start' => '08:30:00',
            'opening_hours_end' => '18:30:00',
            'social_networks' => [
                'default_image' => '/images/og.jpg',
                'facebook' => 'https://facebook.com/site',
                'twitter' => '@site',
            ],
            'slogan' => 'Un slogan',
            'googleSiteVerification' => 'g-token',
            'facebookDomainVerification' => 'fb-token',
            'googleTagManager' => 'GTM-ABC',
            'googleTagManagerAuth' => 'auth-1',
            'googleTagManagerEnv' => 'env-2',
            'organization' => [
                'phone' => '(581) 703-0733',
                'postal_code' => 'G1N 4C2',
                'address' => '210 rue X',
                'city' => 'Québec',
                'region' => 'QC',
                'country' => 'Canada',
            ],
        ], $overrides);

        file_put_contents($this->path, '<?php return '.var_export($v1, true).';');
    }

    /**
     * @return array<string, mixed>
     */
    private function migratedConfig(): array
    {
        $migrated = include $this->path;

        $this->assertIsArray($migrated);

        return $migrated;
    }

    public function test_warns_when_no_published_config(): void
    {
        $this->upgradeCommand()
            ->expectsOutputToContain('No published config/meta-tags.php')
            ->assertSuccessful();
    }

    public function test_migrates_v1_config_preserving_values(): void
    {
        $this->writeV1Config();

        $this->upgradeCommand()->assertSuccessful();

        $migrated = $this->migratedConfig();

        $this->assertSame('noindex, nofollow', $migrated['robots']['directives']);
        $this->assertSame([], $migrated['robots']['noindex_environments']);
        $this->assertSame('g-token', $migrated['verification']['google']);
        $this->assertSame('fb-token', $migrated['verification']['facebook']);
        $this->assertSame('GTM-ABC', $migrated['tracking']['gtm']);
        $this->assertSame('/images/og.jpg', $migrated['image']['src']);
        $this->assertSame('Un slogan', $migrated['organization']['slogan']);
        $this->assertSame('(581) 703-0733', $migrated['organization']['phone']);
        $this->assertSame(['210 rue X'], $migrated['organization']['address']['street']);
        $this->assertSame('Québec', $migrated['organization']['address']['city']);
        $this->assertSame('08:30:00', $migrated['organization']['opening_hours']['start']);
        $this->assertSame('18:30:00', $migrated['organization']['opening_hours']['end']);
    }

    public function test_social_networks_map_to_same_as_and_twitter_handles(): void
    {
        $this->writeV1Config();

        $this->upgradeCommand()->assertSuccessful();

        $migrated = $this->migratedConfig();

        $this->assertContains('https://facebook.com/site', $migrated['social']['same_as']);
        $this->assertSame('@site', $migrated['twitter']['site']);
        $this->assertSame('@site', $migrated['twitter']['creator']);
    }

    public function test_env_calls_are_preserved_with_old_values_as_fallback(): void
    {
        $this->writeV1Config();

        $this->upgradeCommand()->assertSuccessful();

        $contents = file_get_contents($this->path);

        $this->assertIsString($contents);
        $this->assertStringContainsString("env('GOOGLE_SITE_VERIFICATION', 'g-token')", $contents);
        $this->assertStringContainsString("env('GOOGLE_TAG_MANAGER', 'GTM-ABC')", $contents);
        $this->assertStringContainsString("env('OPENING_HOURS_START', '08:30:00')", $contents);
    }

    public function test_tracking_gated_flags_produce_nulls(): void
    {
        $this->writeV1Config([
            'enable_facebook_tracking' => false,
            'enable_google_tag_tracking' => false,
        ]);

        $this->upgradeCommand()->assertSuccessful();

        $migrated = $this->migratedConfig();

        $this->assertNull($migrated['tracking']['gtm']);
        $this->assertNull($migrated['verification']['facebook']);
    }

    public function test_dry_run_does_not_write(): void
    {
        $this->writeV1Config();
        $before = file_get_contents($this->path);

        $this->upgradeCommand(['--dry-run' => true])
            ->expectsOutputToContain("'robots'")
            ->assertSuccessful();

        $this->assertSame($before, file_get_contents($this->path));
    }

    public function test_is_idempotent_on_v2_config(): void
    {
        $this->writeV1Config();

        $this->upgradeCommand()->assertSuccessful();
        $migrated = file_get_contents($this->path);

        $this->upgradeCommand()
            ->expectsOutputToContain('already uses the v2 structure')
            ->assertSuccessful();

        $this->assertSame($migrated, file_get_contents($this->path));
    }
}
