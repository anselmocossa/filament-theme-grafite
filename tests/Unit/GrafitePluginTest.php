<?php

use Filament\Grafite\GrafitePlugin;
use Filament\Support\Icons\Heroicon;
use Filament\Support\View\SupportIconAlias;

it('treats the default charcoal as neutral and turns it near-white in dark mode', function (): void {
    $plugin = new GrafitePlugin;

    expect($plugin->isNeutral(GrafitePlugin::DEFAULT_PRIMARY))->toBeTrue();

    $tokens = $plugin->primaryTokens();

    expect($tokens['light']['p'])->toBe('#18181B')
        ->and($tokens['light']['on-p'])->toBe('#FAFAFA')
        ->and($tokens['dark']['p'])->toBe('#FAFAFA')
        ->and($tokens['dark']['on-p'])->toBe('#09090B');
});

it('keeps a brand colour in light mode and lightens it for dark mode', function (): void {
    $plugin = (new GrafitePlugin)->primaryColor('#0170B9');

    expect($plugin->isNeutral('#0170B9'))->toBeFalse();

    $tokens = $plugin->primaryTokens();

    expect($tokens['light']['p'])->toBe('#0170B9')
        ->and($tokens['light']['on-p'])->toBe('#FAFAFA')
        ->and($tokens['dark']['p'])->toBe('#4D9BCE')
        ->and($tokens['light']['ring'])->toBe('rgba(1,112,185,0.18)');
});

it('accepts a hex colour without the hash and normalises it', function (): void {
    expect((new GrafitePlugin)->primaryColor('2563eb')->getPrimaryColor())->toBe('#2563EB');
});

it('refuses anything that is not a 6-digit hex colour', function (): void {
    (new GrafitePlugin)->primaryColor('blue');
})->throws(InvalidArgumentException::class);

it('keeps the panel corners rounded unless told otherwise', function (): void {
    $plugin = new GrafitePlugin;

    expect($plugin->hasRoundedPanel())->toBeTrue()
        ->and($plugin->layoutCss())->toBe('');
});

it('squares the panel corners with roundedPanel(false)', function (): void {
    $plugin = (new GrafitePlugin)->roundedPanel(false);

    expect($plugin->hasRoundedPanel())->toBeFalse()
        ->and($plugin->layoutCss())->toBe(':root{--g-panel-r:0;}');
});

it('lets the panel fill the window with insetPanel(false), with straight corners', function (): void {
    $plugin = (new GrafitePlugin)->insetPanel(false);

    expect($plugin->hasInsetPanel())->toBeFalse()
        ->and($plugin->hasRoundedPanel())->toBeFalse()
        ->and($plugin->layoutCss())->toBe(':root{--g-panel-r:0;--g-panel-gap:0;--g-panel-shadow:none;--g-panel-edge:none;--g-panel-top:0;--g-page-x:16px;}');
});

it('draws no line between the logo and the navigation unless asked', function (): void {
    expect((new GrafitePlugin)->hasBrandDivider())->toBeFalse();
});

it('draws the line between the logo and the navigation with brandDivider()', function (): void {
    $plugin = (new GrafitePlugin)->brandDivider();

    expect($plugin->hasBrandDivider())->toBeTrue()
        ->and($plugin->layoutCss())->toBe(':root{--g-brand-divider:"";--g-brand-divider-gap:12px;--g-brand-divider-space:11px;}');
});

it('keeps the search on the right by default', function () {
    expect(GrafitePlugin::make()->layoutCss())->not->toContain('search');
});

it('puts the search in the middle of the topbar with centeredSearch()', function () {
    $plugin = GrafitePlugin::make()->centeredSearch();

    expect($plugin->hasCenteredSearch())->toBeTrue()
        ->and($plugin->layoutCss())->toBe(':root{--g-search-position:absolute;--g-search-shift:-50% 0;--g-search-width:min(560px, 50vw);'
            .'--g-search-results-inset:0;--g-search-results-width:auto;--g-search-results-max:none;}');
});

it('gives the Launchpad spaces menu the collapse icon of the design', function () {
    expect(GrafitePlugin::make()->iconAliases())
        ->toBe(['launchpad::spaces-menu' => 'heroicon-o-bars-3-bottom-left']);
});

it('keeps Filament\'s breadcrumb separator unless told otherwise', function () {
    expect(GrafitePlugin::make()->iconAliases())->not->toHaveKey(SupportIconAlias::BREADCRUMBS_SEPARATOR)
        ->and(GrafitePlugin::make()->getBreadcrumbSeparator())->toBe('chevron');
});

it('puts a slash, or any icon, between the breadcrumbs with breadcrumbSeparator()', function () {
    expect(GrafitePlugin::make()->breadcrumbSeparator('slash')->iconAliases())->toMatchArray([
        SupportIconAlias::BREADCRUMBS_SEPARATOR => Heroicon::Slash,
        SupportIconAlias::BREADCRUMBS_SEPARATOR_RTL => Heroicon::Slash,
    ])
        ->and(GrafitePlugin::make()->breadcrumbSeparator(Heroicon::MinusSmall)->iconAliases()[SupportIconAlias::BREADCRUMBS_SEPARATOR])
        ->toBe(Heroicon::MinusSmall);
});
