<?php

use Filament\Facades\Filament;
use Filament\Grafite\Livewire\Appearance;
use Filament\Grafite\Models\PanelTheme;
use Filament\Grafite\Models\Theme;
use Filament\Grafite\Models\UserTheme;
use Filament\Grafite\Resources\Themes\Pages\EditTheme;
use Filament\Grafite\Resources\Themes\Pages\ListThemes;
use Filament\Grafite\Themes\ThemeLibrary;
use Filament\Grafite\Themes\ThemeResolver;
use Filament\Grafite\Themes\ThemeValues;
use Filament\Support\Facades\FilamentIcon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    Storage::fake('public');
});

function newTheme(string $name = 'Marinho'): Theme
{
    return ThemeLibrary::create(ThemeResolver::make()->builtIn(), $name);
}

/**
 * Appearance with the mode next to the theme, as ->themes(appearanceMode: true).
 */
function withAppearanceMode(): void
{
    Filament::getPanel('admin')->getPlugin('grafite')->themes(appearanceMode: true);
}

it('ships the built-in Grafite as a published theme', function (): void {
    $grafite = Theme::builtIn();

    expect($grafite->built_in)->toBeTrue()
        ->and($grafite->isPublished())->toBeTrue()
        ->and(Theme::query()->where('built_in', true)->count())->toBe(1)
        ->and($grafite->delete())->toBeFalse()
        ->and(Theme::query()->whereKey($grafite->getKey())->exists())->toBeTrue();
});

it('starts a new theme as a draft with the colours of the one it copies', function (): void {
    $theme = newTheme();

    expect($theme->status)->toBe(Theme::DRAFT)
        ->and($theme->values())->toBe(ThemeResolver::make()->builtIn()->values());
});

it('opens Settings > Themes and the editor', function (): void {
    signIn();
    $theme = newTheme();

    Livewire::test(ListThemes::class)->assertOk()->assertSee('Marinho');
    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])->assertOk()->assertSee('grafiteThemeEditor', false);
});

it('keeps a never-published theme in its own columns when saving a draft', function (): void {
    signIn();
    $theme = newTheme();

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])->call('saveDraft', navyState());

    $theme->refresh();

    expect($theme->status)->toBe(Theme::DRAFT)
        ->and($theme->light['bar'])->toBe('#0f2a4a')
        ->and($theme->panels)->toBe(['admin'])
        ->and($theme->updated_by)->toBe('Helena Macuácua')
        ->and(ThemeResolver::make()->forPanel('admin')->built_in)->toBeTrue();
});

it('publishes, and the panels it was given open with it', function (): void {
    signIn();
    $theme = newTheme();

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])->call('publish', navyState());

    $theme->refresh();
    ThemeResolver::make()->forget();

    expect($theme->isPublished())->toBeTrue()
        ->and($theme->draft)->toBeNull()
        ->and($theme->panels)->toBeNull()
        ->and(PanelTheme::for('admin')->theme_id)->toBe($theme->getKey())
        ->and(ThemeResolver::make()->forPanel('admin')->is($theme))->toBeTrue();
});

it('refuses to publish colours that cannot be read', function (): void {
    signIn();
    $theme = newTheme();

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])
        ->call('publish', navyState(['light' => ['secondary' => '#e4e4e7']]));

    expect($theme->refresh()->status)->toBe(Theme::DRAFT)
        ->and(PanelTheme::for('admin')->theme_id)->toBeNull();
});

it('keeps the changes to a published theme aside until Publish', function (): void {
    signIn();
    $theme = newTheme();
    $page = Livewire::test(EditTheme::class, ['record' => $theme->getKey()]);
    $page->call('publish', navyState());

    $page->call('saveDraft', navyState(['name' => 'Marinho escuro', 'light' => ['bar' => '#1e3a5f']]));
    $theme->refresh();

    expect($theme->name)->toBe('Marinho')
        ->and($theme->light['bar'])->toBe('#0f2a4a')
        ->and($theme->hasDraft())->toBeTrue()
        ->and($theme->editable()['name'])->toBe('Marinho escuro')
        ->and($theme->editable()['light']['bar'])->toBe('#1e3a5f');
});

it('takes a panel back to Grafite when it is unticked', function (): void {
    signIn();
    $theme = newTheme();
    $page = Livewire::test(EditTheme::class, ['record' => $theme->getKey()]);
    $page->call('publish', navyState());
    $page->call('publish', navyState(['panels' => []]));

    expect(PanelTheme::for('admin')->theme_id)->toBeNull();
});

it('ignores panels it does not know', function (): void {
    signIn();
    $theme = newTheme();

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])->call('saveDraft', navyState(['panels' => ['admin', 'other']]));

    expect($theme->refresh()->panels)->toBe(['admin']);
});

it('stores the sample background as the theme\'s own copy, with its sample for the checks', function (): void {
    signIn();
    $theme = newTheme();

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])
        ->call('publish', navyState(['background' => ['source' => 'sample', 'where' => 'all', 'login' => false, 'veil' => ['light' => 0.6, 'dark' => 0.7]]]));

    $background = $theme->refresh()->backgroundImage();

    expect($background)->not->toBeNull()
        ->and($background['where'])->toBe('all')
        ->and($background['login'])->toBeFalse()
        ->and(Storage::disk('public')->exists($background['path']))->toBeTrue()
        ->and(str_starts_with($background['path'], 'grafite/themes/'.$theme->getKey().'/'))->toBeTrue();

    if (function_exists('imagecreatefromstring')) {
        expect(strlen((string) $background['sample']) % 6)->toBe(0)
            ->and(strlen((string) $background['sample']))->toBeGreaterThan(6 * 48);
    }
});

it('only takes a stored image by a path the theme owns', function (): void {
    signIn();
    $theme = newTheme();
    Storage::disk('public')->put('elsewhere/secret.jpg', 'x');

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])
        ->call('saveDraft', navyState(['background' => ['source' => 'stored', 'path' => 'elsewhere/secret.jpg', 'veil' => ['light' => 0.6, 'dark' => 0.7]]]));

    expect($theme->refresh()->background)->toBeNull();
});

it('removes the images nobody uses any more when publishing', function (): void {
    signIn();
    $theme = newTheme();
    $page = Livewire::test(EditTheme::class, ['record' => $theme->getKey()]);
    $page->call('publish', navyState(['background' => ['source' => 'sample', 'veil' => ['light' => 0.6, 'dark' => 0.7]]]));
    $old = $theme->refresh()->backgroundImage()['path'];

    $page->call('publish', navyState(['background' => null]));

    expect(Storage::disk('public')->exists($old))->toBeFalse();
});

it('serves a person their own pick in Appearance, when the panel allows it', function (): void {
    withAppearanceMode();
    $user = signIn();
    $theme = newTheme();
    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])->call('publish', navyState(['panels' => []]));

    Livewire::test(Appearance::class)->call('save', $theme->getKey(), 'dark');
    ThemeResolver::make()->forget();

    $current = ThemeResolver::make()->current('admin', $user);
    expect($current['theme']->is($theme))->toBeTrue()
        ->and($current['mode'])->toBe('dark');

    PanelTheme::for('admin')->update(['user_choice' => false]);
    ThemeResolver::make()->forget();

    expect(ThemeResolver::make()->current('admin', $user)['theme']->built_in)->toBeTrue();
});

it('never serves a theme that is not offered in Appearance', function (): void {
    $user = signIn();
    $theme = newTheme();
    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])->call('publish', navyState(['panels' => [], 'in_appearance' => false]));

    Livewire::test(Appearance::class)->call('save', $theme->getKey(), 'light');
    ThemeResolver::make()->forget();

    expect(UserTheme::query()->first()->theme_id)->toBeNull()
        ->and(ThemeResolver::make()->current('admin', $user)['theme']->built_in)->toBeTrue();
});

it('stores no theme when a person picks the panel\'s own', function (): void {
    withAppearanceMode();
    signIn();

    Livewire::test(Appearance::class)->call('save', ThemeResolver::make()->builtIn()->getKey(), 'system');

    expect(UserTheme::query()->first())
        ->theme_id->toBeNull()
        ->mode->toBe('system');
});

it('deletes a theme: its panels go back to Grafite and its people to the panel\'s theme', function (): void {
    $user = signIn();
    $theme = newTheme();
    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])
        ->call('publish', navyState(['background' => ['source' => 'sample', 'veil' => ['light' => 0.6, 'dark' => 0.7]]]));
    Livewire::test(Appearance::class)->call('save', $theme->getKey(), 'dark');
    $folder = $theme->directory();

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])
        ->callAction('delete')
        ->assertDispatched('grafite-theme-leave');

    expect(Theme::query()->whereKey($theme->getKey())->exists())->toBeFalse()
        ->and(PanelTheme::for('admin')->theme_id)->toBeNull()
        ->and(UserTheme::query()->where('user_id', $user->getKey())->first()->theme_id)->toBeNull()
        ->and(Storage::disk('public')->allFiles($folder))->toBe([]);
});

it('sends "leave without saving" only to an address of this site', function (): void {
    signIn();
    $theme = newTheme();

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])
        ->callAction('leave', arguments: ['url' => 'https://evil.example/x'])
        ->assertDispatched('grafite-theme-leave', url: ListThemes::getUrl());
});

it('keeps the editor closed to people without Update:Theme once Shield made it', function (): void {
    $theme = newTheme();
    Permission::query()->create(['name' => 'Update:Theme', 'guard_name' => 'web']);
    signIn('Sem acesso');

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])->assertForbidden();
});

it('keeps Filament\'s mode switch and offers the theme alone by default', function (): void {
    $user = signIn();
    $theme = newTheme();
    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])->call('publish', navyState(['panels' => []]));
    UserTheme::query()->create(['user_type' => $user->getMorphClass(), 'user_id' => $user->getKey(), 'panel' => 'admin', 'theme_id' => null, 'mode' => 'dark']);
    ThemeResolver::make()->forget();

    Livewire::test(Appearance::class)
        ->assertSet('withMode', false)
        ->assertSee(__('filament-theme-grafite::themes.appearance.theme_heading'))
        ->assertSee(__('filament-theme-grafite::themes.appearance.modes.dark'))
        ->call('save', $theme->getKey(), 'light');

    expect(UserTheme::query()->first())
        ->theme_id->toBe($theme->getKey())
        ->mode->toBe('dark');

    ThemeResolver::make()->forget();

    $this->get('/admin')->assertOk()
        ->assertSee('g-ap-item', false)
        ->assertDontSee('fi-theme-switcher){display:none}', false)
        ->assertDontSee('localStorage.setItem("theme"', false);
});

it('hides the theme item when there is nothing to pick', function (): void {
    signIn();
    newTheme();

    expect(Filament::getPanel('admin')->getPlugin('grafite')->canPickTheme(Filament::getPanel('admin')))->toBeFalse();
    $this->get('/admin')->assertOk()->assertDontSee('grafite-appearance', false);
});

it('puts the mode in Appearance and hides Filament\'s switch with appearanceMode', function (): void {
    withAppearanceMode();
    signIn();

    Livewire::test(Appearance::class)->assertSet('withMode', true)->call('save', null, 'dark');

    expect(UserTheme::query()->first()->mode)->toBe('dark');

    ThemeResolver::make()->forget();

    $this->get('/admin')->assertOk()
        ->assertSee('fi-theme-switcher){display:none}', false)
        ->assertSee('localStorage.setItem("theme",m)', false);
});

it('writes the theme of the panel in the page head', function (): void {
    signIn();
    $theme = newTheme();
    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])->call('publish', navyState());
    ThemeResolver::make()->forget();

    $this->get('/admin')->assertOk()->assertSee('#0f2a4a', false);
});

it('keeps the active item\'s own colour and puts it on the bar', function (): void {
    signIn();
    $theme = newTheme();
    $light = ['active' => '#facc15'] + navyState()['light'];
    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])
        ->call('publish', navyState(['light' => $light, 'dark' => ThemeValues::deriveDark($light)]));
    ThemeResolver::make()->forget();

    expect($theme->refresh()->light['active'])->toBe('#facc15')
        ->and($theme->dark['active'])->toBe(ThemeValues::deriveActive($light));

    $this->get('/admin')->assertOk()->assertSee('--g-bar-active:#facc15', false);
});

it('refuses to publish an active item whose letters cannot be read', function (): void {
    signIn();
    $theme = newTheme();

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])
        ->call('publish', navyState(['light' => ['active' => '#777777']]));

    expect($theme->refresh()->status)->toBe(Theme::DRAFT);
});

it('draws the editor\'s breadcrumbs with the separator of every other page', function (string $separator): void {
    $plugin = Filament::getPanel('admin')->getPlugin('grafite')->breadcrumbSeparator($separator);
    FilamentIcon::register($plugin->iconAliases());

    $native = Blade::render('<x-filament::breadcrumbs :breadcrumbs="[\'/admin\' => \'Settings\', \'Themes\']" />');
    $editor = EditTheme::crumbSeparator();

    expect($editor)->toContain('fi-breadcrumbs-item-separator fi-ltr')
        ->and(substr_count($editor, '<svg'))->toBe(1)
        ->and($native)->toContain($editor);
})->with(['chevron', 'slash']);
