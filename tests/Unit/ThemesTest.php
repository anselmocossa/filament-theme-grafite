<?php

use Filament\Grafite\Themes\Colour;
use Filament\Grafite\Themes\ThemeChecks;
use Filament\Grafite\Themes\ThemeCss;
use Filament\Grafite\Themes\ThemeValues;

it('measures contrast as WCAG does', function (): void {
    expect(round(Colour::ratio('#ffffff', '#000000'), 1))->toBe(21.0)
        ->and(round(Colour::ratio('#ffffff', '#18181b'), 1))->toBe(17.7)
        ->and(Colour::best('#1e3a5f'))->toBe(Colour::WHITE)
        ->and(Colour::best('#fde68a'))->toBe(Colour::INK)
        ->and(Colour::format(4.48))->toBe('4,4:1')
        ->and(Colour::format(4.5))->toBe('4,5:1')
        ->and(Colour::format(12.83, '.'))->toBe('12.8:1');
});

it('gives a coloured bar letters tinted with its own colour', function (): void {
    expect(Colour::ink('#0f2a4a'))->not->toBe(Colour::WHITE)
        ->and(Colour::ratio(Colour::ink('#0f2a4a'), '#0f2a4a'))->toBeGreaterThan(4.5)
        ->and(Colour::ink('#f4f4f5'))->toBe(Colour::INK);
});

it('lets the built-in Grafite through every check, in both modes', function (): void {
    expect(ThemeChecks::problems(ThemeValues::builtIn()))->toBe([]);
});

it('stops colours that cannot be read', function (): void {
    $values = ThemeValues::builtIn();
    $values['light']['secondary'] = '#e4e4e7';
    $values['light']['primary'] = '#facc15';
    $values['dark']['page'] = '#f4f4f5';

    expect(ThemeChecks::problems($values))->toContain('light.secondary')
        ->and(ThemeChecks::problems($values))->not->toContain('light.primary')
        ->and(ThemeChecks::problems($values))->toContain('dark.page');
});

it('warns, without stopping, when the bar and the page look the same', function (): void {
    $light = ThemeValues::builtIn()['light'];
    $light['bar'] = '#ffffff';

    expect(ThemeChecks::mode($light, 'light')['bar']['state'])->toBe('warn')
        ->and(ThemeChecks::problems(['light' => $light, 'dark' => ThemeValues::builtIn()['dark']]))->toBe([]);
});

it('keeps the bar and the frame around the page one colour', function (): void {
    $light = ['bar' => '#0f2a4a'] + ThemeValues::builtIn()['light'];
    $vars = ThemeCss::vars($light, 'light');

    expect($vars['canvas'])->toBe('#0f2a4a')
        ->and($vars['bar'])->toBe('#0f2a4a')
        ->and(ThemeCss::preview($light, 'light')['frame'])->toBe('#0f2a4a')
        ->and($vars['side-act-bg'])->toBe($vars['bar-item'])
        ->and(ThemeValues::clean(['frame' => '#eef2f7'] + $light, 'light'))->not->toHaveKey('frame');
});

it('measures the text over a background image through the veil', function (): void {
    $light = ThemeValues::builtIn()['light'];
    $black = str_repeat('000000', 48 * 27);

    $thin = ThemeChecks::mode($light, 'light', ['sample' => $black, 'veil' => ['light' => 0.2, 'dark' => 0.7]]);
    $thick = ThemeChecks::mode($light, 'light', ['sample' => $black, 'veil' => ['light' => 0.9, 'dark' => 0.7]]);

    expect($thin['veil']['state'])->toBe('bad')
        ->and($thick['veil']['state'])->toBe('ok')
        ->and(ThemeChecks::mode($light, 'light')['veil']['state'])->toBe('none');
});

it('lets the bar\'s active item take a colour of its own', function (): void {
    $navy = ['bar' => '#0f2a4a'] + ThemeValues::builtIn()['light'];
    $own = ThemeCss::vars(['active' => '#facc15'] + $navy, 'light');
    $auto = ThemeCss::vars($navy, 'light');

    expect($own['bar-active'])->toBe('#facc15')
        ->and($own['bar-active-text'])->toBe(Colour::ink('#facc15'))
        ->and($own['bar-active-ring'])->toBe('none')
        ->and($own['side-act-bg'])->toBe('#facc15')
        ->and($auto['bar-active'])->toBe($auto['bar-item'])
        ->and($auto['bar-active-text'])->toBe(Colour::ink('#0f2a4a'))
        ->and(ThemeCss::preview(['active' => '#facc15'] + $navy, 'light'))
        ->toMatchArray(['bar-active' => '#facc15', 'bar-active-ring' => 'none'])
        ->and(ThemeCss::css(['light' => ['active' => '#facc15'] + $navy, 'dark' => ThemeValues::builtIn()['dark']]))
        ->toContain('#facc15');
});

it('checks the active item: letters that read, and a step from the bar', function (): void {
    $navy = ['bar' => '#0f2a4a'] + ThemeValues::builtIn()['light'];
    $state = fn (?string $active): string => ThemeChecks::mode(['active' => $active] + $navy, 'light')['active']['state'];

    expect($state(null))->toBe('none')
        ->and($state('#facc15'))->toBe('ok')
        ->and($state('#13304f'))->toBe('warn')
        ->and($state('#777777'))->toBe('bad')
        ->and(ThemeChecks::problems(['light' => ['active' => '#777777'] + $navy, 'dark' => ThemeValues::builtIn()['dark']]))
        ->toBe(['light.active']);
});

it('drops the tint of the letters when it would not read', function (): void {
    expect(Colour::ink('#2563eb'))->toBe(Colour::WHITE)
        ->and(Colour::ratio(Colour::ink('#2563eb'), '#2563eb'))->toBeGreaterThan(4.5)
        ->and(Colour::ink('#0f2a4a'))->not->toBe(Colour::WHITE);
});

it('keeps cards raised over an image', function (): void {
    $light = ['cards' => 'flat', 'page' => '#eef2f7'] + ThemeValues::builtIn()['light'];

    expect(ThemeChecks::card($light, 'light'))->toBe('#eef2f7')
        ->and(ThemeChecks::card($light, 'light', image: true))->toBe(Colour::WHITE);
});

it('derives the dark colours the editor shows', function (): void {
    // The same light colours gave these in the editor's script (E2E, 02/12/2026).
    $dark = ThemeValues::deriveDark(['primary' => '#1e3a5f', 'secondary' => '#0e7490', 'bar' => '#0f2a4a', 'page' => '#ffffff', 'cards' => 'raised']);

    expect($dark)->toBe([
        'primary' => '#92b2dd',
        'secondary' => '#7dd1e8',
        'bar' => '#142234',
        'page' => '#0e1215',
        'active' => null,
        'cards' => 'raised',
    ]);
});

it('gives the active item a dark step of its own, or leaves it automatic', function (): void {
    expect(ThemeValues::deriveActive(['active' => '#dbeafe', 'bar' => '#0f2a4a']))->toBe('#243e60')
        ->and(ThemeValues::deriveActive(['active' => '#1e3a5f', 'bar' => '#f4f4f5']))->toBe('#0b131e')
        ->and(ThemeValues::deriveActive(['active' => null, 'bar' => '#f4f4f5']))->toBeNull()
        ->and(ThemeValues::deriveDark(['active' => '#dbeafe'] + ['bar' => '#0f2a4a'] + ThemeValues::builtIn()['light'])['active'])->toBe('#243e60');
});

it('cleans what comes from the browser', function (): void {
    $clean = ThemeValues::clean(['primary' => 'red', 'secondary' => '#0E7490', 'page' => '#fff', 'cards' => 'other'], 'light');

    expect($clean['primary'])->toBe('#18181b')
        ->and($clean['secondary'])->toBe('#0e7490')
        ->and($clean['cards'])->toBe('raised')
        ->and($clean['active'])->toBeNull()
        ->and(ThemeValues::clean(['active' => 'FACC15'], 'light')['active'])->toBe('#facc15')
        ->and(ThemeValues::clean(['active' => 'gold'], 'light')['active'])->toBeNull()
        ->and(ThemeValues::veil(1.4))->toBe(0.9)
        ->and(ThemeValues::veil(0.33))->toBe(0.35)
        ->and(ThemeValues::veil('x'))->toBe(0.6)
        ->and(ThemeValues::cleanBackground(['path' => 'a.jpg', 'where' => 'x', 'sample' => '<b>']))
        ->toMatchArray(['where' => 'home', 'login' => true, 'sample' => null]);
});

it('escapes an image address inside url()', function (): void {
    expect(ThemeCss::url("/a b/x'y\").jpg"))->toBe("'/a b/x%27y%22%29.jpg'");
});

it('writes the theme as variables for the panel', function (): void {
    $vars = ThemeCss::vars(ThemeValues::clean(['primary' => '#1e3a5f', 'bar' => '#0f2a4a'], 'light'), 'light');

    expect($vars)->toBeArray()
        ->and(ThemeCss::css(['light' => ThemeValues::clean(['bar' => '#0f2a4a'], 'light'), 'dark' => ThemeValues::builtIn()['dark']]))
        ->toContain('#0f2a4a');
});

it('knows two kinds of corners and draws only the square ones', function (): void {
    expect(ThemeValues::corners('square'))->toBe('square')
        ->and(ThemeValues::corners('rounded'))->toBe('rounded')
        ->and(ThemeValues::corners(null))->toBe('rounded')
        ->and(ThemeValues::corners('round-ish'))->toBe('rounded')
        ->and(ThemeCss::corners('rounded'))->toBe('')
        ->and(ThemeCss::corners('square'))->toBe(ThemeCss::SQUARE)
        ->and(ThemeCss::SQUARE)->toContain('--g-k:0', '--g-rc:0', '--radius-lg:0', '--lp-tile-radius:0', 'input[type=checkbox].fi-checkbox-input')
        ->and(ThemeCss::SQUARE)->not->toContain('fi-avatar', 'fi-toggle', 'fi-radio');
});

it('gives the preview the corners of the theme', function (): void {
    $light = ThemeValues::builtIn()['light'];

    expect(ThemeCss::preview($light, 'light')['k'])->toBe('1')
        ->and(ThemeCss::preview($light, 'light', corners: 'square')['k'])->toBe('0');
});

it('paints the global search field of a coloured bar, inner wrapper included', function (): void {
    // Filament 5 draws the field's white on the .fi-input-wrp inside .fi-global-search-field: without it the bar's
    // light letters were typed on white and could not be read.
    expect(ThemeCss::RULES)
        ->toContain('.fi-global-search-field .fi-input-wrp:not(.fi-disabled){background-color:var(--g-bar-field)}')
        ->toContain('.fi-global-search-field .fi-input{color:var(--g-bar-text)}');
});

it('paints only the rounded box of the search field, so no square corners show outside its border', function (): void {
    // The .fi-global-search-field around the wrapper has square corners: painted with the field colour, its white
    // corners stuck out of the rounded grey border on a coloured bar (ENH, 07/12/2026).
    preg_match_all('/([^{}]+)\{background-color:var\(--g-bar-field\)\}/', ThemeCss::RULES, $rules);

    $selectors = collect($rules[1])
        ->flatMap(fn (string $list): array => explode(',', $list))
        ->map(fn (string $selector): string => trim($selector));

    expect($selectors)->not->toBeEmpty()
        ->and($selectors->every(fn (string $selector): bool => str_contains($selector, '.fi-input-wrp')))->toBeTrue();
});

it('draws dark mode over its own background image, when it has one', function (): void {
    $values = ThemeValues::builtIn();
    $background = ['veil' => ['light' => 0.85, 'dark' => 0.7]];

    $own = ThemeCss::background($values, $background, '/fundo.jpg', false, '/fundo-escuro.jpg');
    $same = ThemeCss::background($values, $background, '/fundo.jpg');

    [$light, $dark] = explode('html.dark{', $own, 2);

    expect($light)->toContain("url('/fundo.jpg')")->not->toContain('fundo-escuro')
        ->and($dark)->toContain("url('/fundo-escuro.jpg')")->not->toContain("url('/fundo.jpg')")
        ->and(substr_count($same, "url('/fundo.jpg')"))->toBe(2);
});

it('keeps an image of dark mode\'s own in the background, and measures dark mode on it', function (): void {
    $white = str_repeat('ffffff', 48 * 27);
    $black = str_repeat('000000', 48 * 27);

    $background = ThemeValues::cleanBackground([
        'path' => 'claro.jpg', 'sample' => $white, 'veil' => ['light' => 0.2, 'dark' => 0.2],
        'dark' => ['path' => 'escuro.jpg', 'name' => 'escuro.jpg', 'sample' => $black],
    ]);

    expect($background['dark'])->toBe(['path' => 'escuro.jpg', 'name' => 'escuro.jpg', 'sample' => $black])
        ->and(ThemeValues::backgroundFor($background, 'dark')['path'])->toBe('escuro.jpg')
        ->and(ThemeValues::backgroundFor($background, 'light')['path'])->toBe('claro.jpg')
        ->and(ThemeValues::cleanBackground(['path' => 'claro.jpg', 'dark' => ['path' => '']])['dark'])->toBeNull()
        ->and(ThemeValues::cleanBackground(['path' => 'claro.jpg'])['dark'])->toBeNull();

    // White text over the black image of dark mode reads; over the white one of light mode it would not.
    $dark = ThemeValues::builtIn()['dark'];
    expect(ThemeChecks::mode($dark, 'dark', $background)['veil']['state'])->toBe('ok')
        ->and(ThemeChecks::mode($dark, 'dark', ['dark' => null] + $background)['veil']['state'])->toBe('bad');
});
