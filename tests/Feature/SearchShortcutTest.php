<?php

use Filament\Grafite\GrafitePlugin;
use Filament\Panel;

function searchPanel(?array $bindings = null, ?string $suffix = null): Panel
{
    $panel = Panel::make()->id('loja')->path('loja');

    if ($bindings !== null) {
        $panel->globalSearchKeyBindings($bindings);
    }

    if ($suffix !== null) {
        $panel->globalSearchFieldSuffix($suffix);
    }

    return $panel;
}

function onPlatform(string $userAgent): void
{
    request()->headers->set('User-Agent', $userAgent);
}

const MAC = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15';
const WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36';

it('opens the search with Cmd+K / Ctrl+K and shows the key when the panel set none', function () {
    $panel = searchPanel();
    GrafitePlugin::make()->boot($panel);

    onPlatform(MAC);
    expect($panel->getGlobalSearchKeyBindings())->toBe(['command+k', 'ctrl+k'])
        ->and($panel->getGlobalSearchFieldSuffix())->toBe('⌘K');

    onPlatform(WINDOWS);
    expect($panel->getGlobalSearchFieldSuffix())->toBe('Ctrl K');
});

it('still shows the key when the panel set Cmd+K / Ctrl+K itself', function () {
    // The Portal de Fornecedores sets the bindings in each provider: the field
    // showed no key, while the theme preview showed ⌘K.
    $panel = searchPanel(['command+k', 'ctrl+k']);
    GrafitePlugin::make()->boot($panel);

    onPlatform(MAC);
    expect($panel->getGlobalSearchKeyBindings())->toBe(['command+k', 'ctrl+k'])
        ->and($panel->getGlobalSearchFieldSuffix())->toBe('⌘K');

    onPlatform(WINDOWS);
    expect($panel->getGlobalSearchFieldSuffix())->toBe('Ctrl K');
});

it('labels only the platform the panel bound K on', function () {
    $panel = searchPanel(['ctrl+k']);
    GrafitePlugin::make()->boot($panel);

    onPlatform(WINDOWS);
    expect($panel->getGlobalSearchFieldSuffix())->toBe('Ctrl K');

    onPlatform(MAC);
    expect($panel->getGlobalSearchFieldSuffix())->toBeNull();
});

it('keeps a suffix and bindings of the panel\'s own', function () {
    $panel = searchPanel(['command+k', 'ctrl+k'], 'Procurar');
    GrafitePlugin::make()->boot($panel);

    onPlatform(MAC);
    expect($panel->getGlobalSearchFieldSuffix())->toBe('Procurar');

    $panel = searchPanel(['command+/']);
    GrafitePlugin::make()->boot($panel);

    expect($panel->getGlobalSearchKeyBindings())->toBe(['command+/'])
        ->and($panel->getGlobalSearchFieldSuffix())->toBeNull();
});

it('leaves the search keys alone with searchShortcut(false)', function () {
    $panel = searchPanel();
    GrafitePlugin::make()->searchShortcut(false)->boot($panel);

    onPlatform(MAC);
    expect($panel->getGlobalSearchKeyBindings())->toBe([])
        ->and($panel->getGlobalSearchFieldSuffix())->toBeNull();
});
