<?php

use Filament\Facades\Filament;
use Filament\Grafite\Livewire\Appearance;
use Filament\Grafite\Models\PanelTheme;
use Filament\Grafite\Models\Theme;
use Filament\Grafite\Models\UserTheme;
use Filament\Grafite\Resources\Themes\Pages\EditTheme;
use Filament\Grafite\Resources\Themes\Pages\ListThemes;
use Filament\Grafite\Themes\ThemeCss;
use Filament\Grafite\Themes\ThemeLibrary;
use Filament\Grafite\Themes\ThemeResolver;
use Filament\Grafite\Themes\ThemeValues;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentIcon;
use Illuminate\Http\UploadedFile;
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
        ->and($grafite->corners())->toBe(ThemeValues::ROUNDED)
        ->and($grafite->isClassic())->toBeFalse()
        ->and(Theme::query()->where('built_in', true)->count())->toBe(2)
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

it('gives the dialog each theme as the page shows it, so a click shows it at once', function (): void {
    $user = signIn();
    $theme = newTheme();
    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])->call('publish', navyState(['panels' => []]));
    ThemeResolver::make()->forget();

    $previews = Livewire::test(Appearance::class)->viewData('previews');
    $grafite = Theme::query()->where('built_in', true)->value('id');

    expect($previews)->toHaveKeys([$theme->getKey(), $grafite])
        ->and($previews[$theme->getKey()]['css'])->toContain('#0f2a4a')
        ->and($previews[$grafite]['css'])->not->toContain('#0f2a4a')
        ->and($previews[$theme->getKey()]['primary'])->toContain('--primary-600:oklch(')
        ->and($previews[$grafite]['primary'])->toContain('--primary-600:'.Color::Zinc[900]);

    // The head of the page, once the pick is saved, holds the very same colours.
    UserTheme::query()->create(['user_type' => $user->getMorphClass(), 'user_id' => $user->getKey(), 'panel' => 'admin', 'theme_id' => $theme->getKey(), 'mode' => null]);
    ThemeResolver::make()->forget();

    $this->get('/admin')->assertOk()->assertSee('<style id="grafite-primary">'.$previews[$theme->getKey()]['css'].'</style>', false);
});

it('hides the theme item when there is nothing to pick', function (): void {
    Filament::getPanel('admin')->getPlugin('grafite')->themes(classic: false);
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

it('ships Clássico: Grafite\'s colours with square corners', function (): void {
    $classic = Theme::classic();

    expect($classic->built_in)->toBeTrue()
        ->and($classic->isClassic())->toBeTrue()
        ->and($classic->name)->toBe('Clássico')
        ->and($classic->corners())->toBe(ThemeValues::SQUARE)
        ->and($classic->isPublished())->toBeTrue()
        ->and($classic->in_appearance)->toBeTrue()
        ->and($classic->values())->toBe(Theme::builtIn()->values())
        ->and($classic->is(Theme::builtIn()))->toBeFalse()
        ->and($classic->delete())->toBeFalse()
        ->and(Theme::classic()->is($classic))->toBeTrue();
});

it('offers Clássico in the user menu and draws it square as soon as it is clicked', function (): void {
    $user = signIn();
    $classic = Theme::classic();
    $grafite = Theme::builtIn();

    expect(ThemeResolver::make()->options('admin')->modelKeys())->toBe([$grafite->getKey(), $classic->getKey()])
        ->and(Filament::getPanel('admin')->getPlugin('grafite')->canPickTheme(Filament::getPanel('admin')))->toBeTrue();

    $previews = Livewire::test(Appearance::class)->viewData('previews');

    expect($previews[$classic->getKey()]['css'])->toContain(ThemeCss::SQUARE)
        ->and($previews[$grafite->getKey()]['css'])->not->toContain('--g-k:0')
        ->and($previews[$classic->getKey()]['primary'])->toBe($previews[$grafite->getKey()]['primary']);

    Livewire::test(Appearance::class)->call('save', $classic->getKey(), null);
    ThemeResolver::make()->forget();

    expect(ThemeResolver::make()->current('admin', $user)['theme']->is($classic))->toBeTrue();
    $this->get('/admin')->assertOk()->assertSee('<style id="grafite-primary">'.$previews[$classic->getKey()]['css'].'</style>', false);
});

it('keeps Clássico out of the user menu with themes(classic: false)', function (): void {
    $user = signIn();
    $classic = Theme::classic();
    UserTheme::query()->create(['user_type' => $user->getMorphClass(), 'user_id' => $user->getKey(), 'panel' => 'admin', 'theme_id' => $classic->getKey(), 'mode' => null]);

    Filament::getPanel('admin')->getPlugin('grafite')->themes(classic: false);
    ThemeResolver::make()->forget();

    expect(ThemeResolver::make()->options('admin')->modelKeys())->not->toContain($classic->getKey())
        ->and(ThemeResolver::make()->current('admin', $user)['theme']->is(Theme::builtIn()))->toBeTrue();

    // A panel may still open with it, set in Settings > Themes.
    PanelTheme::for('admin')->update(['theme_id' => $classic->getKey()]);
    ThemeResolver::make()->forget();

    expect(ThemeResolver::make()->current('admin', $user)['theme']->is($classic))->toBeTrue();
});

it('saves the corners of a theme, aside until Publish when it is published', function (): void {
    signIn();
    $theme = newTheme();
    $page = Livewire::test(EditTheme::class, ['record' => $theme->getKey()]);

    $page->call('saveDraft', navyState(['corners' => 'square']));
    expect($theme->fresh()->corners())->toBe(ThemeValues::SQUARE);

    $page->call('publish', navyState(['corners' => 'square']));
    $page->call('saveDraft', navyState(['corners' => 'rounded']));
    $theme->refresh();

    expect($theme->corners())->toBe(ThemeValues::SQUARE)
        ->and($theme->editable()['corners'])->toBe(ThemeValues::ROUNDED);

    $page->call('publish', navyState(['corners' => 'anything']));

    expect($theme->fresh()->corners())->toBe(ThemeValues::ROUNDED);
});

it('copies the corners of the theme it starts from', function (): void {
    $copy = ThemeLibrary::create(Theme::classic(), 'Clássico azul');

    expect($copy->corners())->toBe(ThemeValues::SQUARE)
        ->and($copy->isClassic())->toBeFalse()
        ->and(ThemeLibrary::thumbStyle($copy))->toContain('--s-k:0')
        ->and(ThemeLibrary::thumbStyle(Theme::builtIn()))->toContain('--s-k:1');
});

it('does not count Clássico as the theme of a panel with none of its own', function (): void {
    expect(ThemeLibrary::panelsUsing(Theme::classic()))->toBe([])
        ->and(ThemeLibrary::panelsUsing(Theme::builtIn()))->toHaveKey('admin');
});

it('gives dark mode a background image of its own, kept on the next save and dropped when asked', function (): void {
    signIn();
    $theme = newTheme();
    $page = Livewire::test(EditTheme::class, ['record' => $theme->getKey()]);
    $veil = ['light' => 0.85, 'dark' => 0.7];

    $page->set('backgroundDarkUpload', UploadedFile::fake()->image('escuro.jpg', 300, 200))
        ->call('publish', navyState(['background' => ['source' => 'sample', 'where' => 'all', 'veil' => $veil, 'dark' => ['source' => 'upload']]]));

    $background = $theme->refresh()->backgroundImage();
    $dark = $background['dark'];

    expect($dark)->not->toBeNull()
        ->and($dark['name'])->toBe('escuro.jpg')
        ->and($dark['path'])->not->toBe($background['path'])
        ->and(str_starts_with($dark['path'], 'grafite/themes/'.$theme->getKey().'/'))->toBeTrue()
        ->and(Storage::disk('public')->exists($dark['path']))->toBeTrue()
        ->and($theme->files())->toContain($dark['path']);

    // Saved again as the editor sends it: the stored image stays.
    $page->call('publish', navyState(['background' => ['source' => 'stored', 'path' => $background['path'], 'where' => 'all', 'veil' => $veil, 'dark' => ['source' => 'stored', 'path' => $dark['path']]]]));
    expect($theme->refresh()->backgroundImage()['dark']['path'])->toBe($dark['path']);

    // "Use the light one": dark mode goes back to the shared image, and the file goes.
    $page->call('publish', navyState(['background' => ['source' => 'stored', 'path' => $background['path'], 'where' => 'all', 'veil' => $veil, 'dark' => null]]));
    expect($theme->refresh()->backgroundImage()['dark'])->toBeNull()
        ->and($theme->backgroundImage()['path'])->toBe($background['path'])
        ->and(Storage::disk('public')->exists($dark['path']))->toBeFalse();
});

it('only takes a stored dark image by a path the theme owns', function (): void {
    signIn();
    $theme = newTheme();
    Storage::disk('public')->put('elsewhere/secret.jpg', 'x');

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])
        ->call('saveDraft', navyState(['background' => ['source' => 'sample', 'veil' => ['light' => 0.6, 'dark' => 0.7], 'dark' => ['source' => 'stored', 'path' => 'elsewhere/secret.jpg']]]));

    expect($theme->refresh()->editable()['background']['dark'])->toBeNull();
});

it('copies dark mode\'s own image with the theme', function (): void {
    signIn();
    $theme = newTheme();

    Livewire::test(EditTheme::class, ['record' => $theme->getKey()])
        ->set('backgroundDarkUpload', UploadedFile::fake()->image('escuro.jpg', 300, 200))
        ->call('publish', navyState(['background' => ['source' => 'sample', 'veil' => ['light' => 0.6, 'dark' => 0.7], 'dark' => ['source' => 'upload']]]));

    $copy = ThemeLibrary::create($theme->refresh(), 'Marinho (cópia)');
    $dark = $copy->backgroundImage()['dark'];

    expect($dark)->not->toBeNull()
        ->and($dark['path'])->not->toBe($theme->backgroundImage()['dark']['path'])
        ->and(str_starts_with($dark['path'], 'grafite/themes/'.$copy->getKey().'/'))->toBeTrue()
        ->and(Storage::disk('public')->exists($dark['path']))->toBeTrue();
});
