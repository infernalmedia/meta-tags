<?php

namespace Infernalmedia\MetaTags;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Infernalmedia\MetaTags\Console\Commands\UpgradeConfigCommand;
use Infernalmedia\MetaTags\Http\Controllers\HumansTxtController;
use Infernalmedia\MetaTags\Http\Controllers\LlmsTxtController;
use Infernalmedia\MetaTags\Http\Controllers\RobotsTxtController;
use Infernalmedia\MetaTags\Http\Controllers\SitemapController;
use Infernalmedia\MetaTags\Support\RobotsTxtGenerator;
use Infernalmedia\MetaTags\Views\Components\MetaTags as MetaTagsComponent;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class MetaTagsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('meta-tags')
            ->hasConfigFile()
            ->hasViews()
            ->hasViewComponent('infernal', MetaTagsComponent::class)
            ->hasCommand(UpgradeConfigCommand::class);
    }

    public function packageRegistered(): void
    {
        // Respect an app-provided subclass bound earlier (register/boot).
        foreach ([MetaTags::class, RobotsTxtGenerator::class] as $abstract) {
            if (! $this->app->bound($abstract)) {
                $this->app->singleton($abstract);
            }
        }
    }

    public function packageBooted(): void
    {
        if ($alias = config('meta-tags.component.alias')) {
            Blade::component(MetaTagsComponent::class, $alias);
        }

        if (config('meta-tags.robots_txt.enabled')) {
            Route::get('robots.txt', RobotsTxtController::class)
                ->name('meta-tags.robots-txt');
        }

        if (! config('meta-tags.indexing.enabled', false)) {
            Route::get('sitemap.xml', SitemapController::class)
                ->name('meta-tags.sitemap');
        }

        if (config('meta-tags.ai.llms_txt') && config('meta-tags.indexing.enabled', false)) {
            Route::get('llms.txt', LlmsTxtController::class)
                ->name('meta-tags.llms-txt');
        }

        if (config('meta-tags.humans_txt')) {
            Route::get('humans.txt', HumansTxtController::class)
                ->name('meta-tags.humans-txt');
        }

        $this->publishes([
            __DIR__.'/../stubs/ServeGeneratedRobotsTxt.php.stub' => app_path('Http/Middleware/ServeGeneratedRobotsTxt.php'),
        ], 'meta-tags-middleware');

        $this->publishes([
            __DIR__.'/../stubs/llms.txt.stub' => base_path('llms.txt'),
        ], 'meta-tags-llms');

        $this->publishes([
            __DIR__.'/../stubs/humans.txt.stub' => base_path('humans.txt'),
        ], 'meta-tags-humans');
    }
}
