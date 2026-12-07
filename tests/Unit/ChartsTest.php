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

it('names every chart type the script styles in full, the polar area included', function (): void {
    chartsTranslator('pt');

    $strings = GrafitePlugin::make()->chartSettings()['strings'];
    $script = file_get_contents(dirname(__DIR__, 2).'/resources/js/grafite-charts.js');

    preg_match("/var FULL = \[([^\]]*)\]/", $script, $full);
    $types = array_map(fn (string $t): string => trim($t, " '"), explode(',', $full[1]));

    expect($types)->toContain('polarArea');

    foreach ($types as $type) {
        expect($strings)->toHaveKey("type_{$type}");
    }

    expect($strings['type_polarArea'])->toBe('Gráfico de área polar');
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

it('lets a chart with maxHeight drop the ratio on Filament 4 and 5 alike', function (): void {
    // Filament 5 renamed the class of a chart with maxHeight; with the old name alone the plot kept 1.5:1 while the
    // canvas stopped at maxHeight, and the card had an empty band under the chart.
    $css = file_get_contents(__DIR__.'/../../resources/css/grafite.css');

    expect($css)
        ->toContain('.g-chart:not(.fi-wi-chart-canvas-ctn-no-aspect-ratio, .fi-wi-chart-frame-no-aspect-ratio) .g-chart-plot')
        ->toContain('.g-chart-doughnut:not(.fi-wi-chart-canvas-ctn-no-aspect-ratio, .fi-wi-chart-frame-no-aspect-ratio) .g-chart-plot');
});
