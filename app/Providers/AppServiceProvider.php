<?php

namespace App\Providers;

use App\Support\TemplateCompiler;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\DynamicComponent;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Wie im ViewServiceProvider von Laravel, nur mit eigener Klasse
        $this->app->singleton('blade.compiler', fn ($app) => tap(new TemplateCompiler(
            $app['files'],
            $app['config']['view.compiled'],
            $app['config']->get('view.relative_hash', false) ? $app->basePath() : '',
            $app['config']->get('view.cache', true),
            $app['config']->get('view.compiled_extension', 'php'),
            $app['config']->get('view.check_cache_timestamps', true),
        ), fn (TemplateCompiler $blade) => $blade->component('dynamic-component', DynamicComponent::class)));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.force_url')) {
            URL::useOrigin(config('app.url'));
            URL::forceScheme(parse_url(config('app.url'), PHP_URL_SCHEME));
        }
    }
}
