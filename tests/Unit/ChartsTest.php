<?php

use Filament\Grafite\GrafitePlugin;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;

function chartsLangPath(): string
{
    return dirname(__DIR__, 2).'/resources/lang';
}

function chartsTranslator(string $locale): void
{
    $loader = new FileLoader(new Filesystem, chartsLangPath());
    $loader->addNamespace('filament-theme-grafite', chartsLangPath());

    $container = new Container;
    $container->instance('translator', new Translator($loader, $locale));
    Container::setInstance($container);
}

afterEach(function (): void {
    Container::setInstance(null);
});

it('turns the charts on for every chart widget by default, without the extras', function (): void {
    chartsTranslator('en');

    $plugin = GrafitePlugin::make();

    expect($plugin->hasCharts())->toBeTrue()
        ->and($plugin->chartSettings())->toMatchArray([
            'palette' => true,
            'animate' => true,
            'table' => true,
            'extras' => false,
        ]);
});

it('passes each chart option on to the script', function (): void {
    chartsTranslator('en');

    $settings = GrafitePlugin::make()
        ->charts(palette: false, animate: false, table: false, extras: true)
        ->chartSettings();

    expect($settings)->toMatchArray([
        'palette' => false,
        'animate' => false,
        'table' => false,
        'extras' => true,
    ]);
});

it('leaves the charts to Filament with charts(false)', function (): void {
    $plugin = GrafitePlugin::make()->charts(false);

    expect($plugin->hasCharts())->toBeFalse()
        ->and($plugin->renderChartsScript())->toBe('');
});

it('draws the Launchpad sparklines in the chart colour unless the palette is off', function (): void {
    expect(GrafitePlugin::make()->layoutCss())->toBe('')
        ->and(GrafitePlugin::make()->charts(palette: false)->layoutCss())->toBe(':root:root:root{--lp-sparkline:initial;}')
        ->and(GrafitePlugin::make()->charts(false)->layoutCss())->toBe(':root:root:root{--lp-sparkline:initial;}');
});

it('hands the script its strings in the panel language', function (): void {
    chartsTranslator('pt');

    $strings = GrafitePlugin::make()->chartSettings()['strings'];

    expect($strings['none'])->toBe('sem dados')
        ->and($strings['table'])->not->toBe('table')
        ->and($strings)->toHaveKeys(['series', 'empty_title', 'insight_best', 'summary_range']);
});

it('keeps the same chart strings in every language', function (): void {
    $keys = fn (string $locale): array => array_keys(require chartsLangPath()."/{$locale}/charts.php");

    expect($keys('pt'))->toEqualCanonicalizing($keys('en'))
        ->and($keys('pt_PT'))->toEqualCanonicalizing($keys('en'));
});

it('writes no em dash in the chart strings', function (string $locale): void {
    $text = implode(' ', require chartsLangPath()."/{$locale}/charts.php");

    expect($text)->not->toContain("\u{2014}");
})->with(['en', 'pt', 'pt_PT']);
