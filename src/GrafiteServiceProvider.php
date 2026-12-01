<?php

namespace Filament\Grafite;

use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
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
            ->hasTranslations();
    }

    public function packageBooted(): void
    {
        // Registered here, not in the plugin, so `php artisan filament:assets`
        // publishes the file. `loadedOnRequest()` keeps it off every panel:
        // only a panel that uses GrafitePlugin links it (see GrafitePlugin::register()).
        FilamentAsset::register([
            Css::make('grafite', __DIR__.'/../resources/css/grafite.css')->loadedOnRequest(),
        ], static::PACKAGE);
    }
}
