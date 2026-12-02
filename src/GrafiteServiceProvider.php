<?php

namespace Filament\Grafite;

use Filament\Grafite\Livewire\Appearance;
use Filament\Grafite\Models\Theme;
use Filament\Grafite\Policies\ThemePolicy;
use Filament\Grafite\Themes\ThemeImages;
use Filament\Grafite\Themes\ThemeResolver;
use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class GrafiteServiceProvider extends PackageServiceProvider
{
    public const PACKAGE = 'anselmocossa/filament-theme-grafite';

    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-theme-grafite')
            ->hasViews()
            ->hasTranslations()
            ->hasMigrations(['2026_12_02_000001_create_grafite_theme_tables', '2026_12_03_000001_add_corners_to_grafite_themes'])
            ->runsMigrations();
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(ThemeResolver::class);
    }

    public function packageBooted(): void
    {
        // Registered here, not in the plugin, so `php artisan filament:assets`
        // publishes the files. `loadedOnRequest()` keeps them off every panel:
        // only a panel that uses GrafitePlugin links them (see GrafitePlugin::renderHead()).
        FilamentAsset::register([
            Css::make('grafite', __DIR__.'/../resources/css/grafite.css')->loadedOnRequest(),
            Js::make('grafite-charts', __DIR__.'/../resources/js/grafite-charts.js')->loadedOnRequest(),
            AlpineComponent::make('grafite-theme-editor', __DIR__.'/../resources/js/grafite-theme-editor.js'),
        ], static::PACKAGE);

        Livewire::component('grafite-appearance', Appearance::class);

        // The Theme model lives outside App\Models, where Laravel's policy
        // discovery does not look: registered here so Shield's permissions apply.
        Gate::policy(Theme::class, ThemePolicy::class);

        // The sample landscape of the editor's "Try the sample". Drawn for the
        // plugin, free to use.
        Route::get('grafite-theme/sample-background.jpg', fn () => response()->file(ThemeImages::samplePath(), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=604800',
        ]))->name('grafite.sample-background');
    }
}
