<?php

namespace Filament\Grafite\Tests;

use Filament\Grafite\GrafitePlugin;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->default()
            ->path('admin')
            ->brandName('Farmácia Polana')
            ->pages([Dashboard::class])
            ->plugin(GrafitePlugin::make()->themes());
    }
}
