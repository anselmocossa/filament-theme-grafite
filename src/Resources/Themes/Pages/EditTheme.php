<?php

namespace Filament\Grafite\Resources\Themes\Pages;

use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Grafite\Models\Theme;
use Filament\Grafite\Resources\Themes\ThemeResource;
use Filament\Grafite\Themes\ThemeChecks;
use Filament\Grafite\Themes\ThemeImages;
use Filament\Grafite\Themes\ThemeLibrary;
use Filament\Grafite\Themes\ThemeResolver;
use Filament\Grafite\Themes\ThemeValues;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Icons\Heroicon;
use Filament\Support\View\ComponentAttributeBag as FilamentComponentAttributeBag;
use Filament\Support\View\SupportIconAlias;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

use function Filament\Support\generate_icon_html;

/**
 * The theme editor: the form on the left, the live preview on the right.
 *
 * The form lives in the browser (resources/js/grafite-theme-editor.js), so the
 * preview and the contrast checks answer as you type. It talks to this page
 * only to save: saveDraft() and publish() take the whole state, check it
 * again and write it. Images travel as Livewire uploads.
 *
 * @property Theme $record
 */
class EditTheme extends Page
{
    use InteractsWithRecord;
    use WithFileUploads;

    protected static string $resource = ThemeResource::class;

    protected string $view = 'filament-theme-grafite::themes.edit';

    /** @var TemporaryUploadedFile|null */
    public $backgroundUpload = null;

    /** @var TemporaryUploadedFile|null the background image of dark mode, when it has its own */
    public $backgroundDarkUpload = null;

    /** @var TemporaryUploadedFile|null */
    public $logoLightUpload = null;

    /** @var TemporaryUploadedFile|null */
    public $logoDarkUpload = null;

    public function mount(int | string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless(Gate::allows('update', $this->record), 403);
    }

    public function getTitle(): string | Htmlable
    {
        return $this->record->name;
    }

    public function getHeading(): string | Htmlable
    {
        return '';
    }

    /**
     * @return array<string, string>
     */
    /**
     * The separator Filament draws between breadcrumbs (its own alias, so
     * breadcrumbSeparator() and an app's own icon reach the editor too).
     */
    public static function crumbSeparator(): string
    {
        // Built as Filament's breadcrumbs component builds it (aria-hidden first, its
        // classes before the icon's), so the editor's separator is the same markup.
        $icon = fn (Heroicon $default, string $alias, string $dir): string => (string) generate_icon_html(
            $default,
            alias: $alias,
            attributes: (new FilamentComponentAttributeBag)->merge(['aria-hidden' => 'true'], escape: false)->class(['fi-breadcrumbs-item-separator '.$dir]),
        )?->toHtml();

        // Only the one for the page's direction: the editor's own styles would show both.
        return __('filament-panels::layout.direction') === 'rtl'
            ? $icon(Heroicon::ChevronLeft, SupportIconAlias::BREADCRUMBS_SEPARATOR_RTL, 'fi-rtl')
            : $icon(Heroicon::ChevronRight, SupportIconAlias::BREADCRUMBS_SEPARATOR, 'fi-ltr');
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function editorScript(): string
    {
        return FilamentAsset::getAlpineComponentSrc('grafite-theme-editor', 'anselmocossa/filament-theme-grafite');
    }

    /**
     * Everything the editor's script starts from.
     *
     * @return array<string, mixed>
     */
    public function editorConfig(): array
    {
        $theme = $this->record;
        $panels = ThemeLibrary::panels();
        $builtIn = ThemeResolver::make()->builtIn();
        $names = Theme::query()->pluck('name', 'id')->all();
        $panel = Filament::getCurrentOrDefaultPanel();
        $user = Filament::auth()->user();
        $userName = $user !== null ? Filament::getUserName($user) : '';

        $panelList = [];

        foreach ($panels as $id => $p) {
            $panelList[] = [
                'key' => $id,
                'name' => $p['label'],
                'path' => $p['path'],
                'theme' => $p['theme'] ?? $builtIn->getKey(),
                'themeName' => $names[$p['theme'] ?? $builtIn->getKey()] ?? $builtIn->name,
            ];
        }

        $state = $this->stateFor($theme);

        if ($state['panels'] === null) {
            $state['panels'] = array_keys(ThemeLibrary::panelsUsing($theme, $panels));
        }

        $list = ThemeResource::getUrl();

        return [
            'key' => $theme->getKey(),
            'listUrl' => $list,
            'crumbs' => [
                ['label' => (string) ThemeResource::getNavigationGroup(), 'url' => $list],
                ['label' => __('filament-theme-grafite::themes.list.title'), 'url' => $list],
            ],
            'crumbSeparator' => static::crumbSeparator(),
            'canDelete' => Gate::allows('delete', $theme),
            'builtInName' => $builtIn->name,
            'status' => $theme->status,
            'hasDraft' => $theme->hasDraft(),
            'state' => $state,
            'panels' => $panelList,
            'brand' => [
                'name' => (string) ($panel->getBrandName() ?: __('filament-theme-grafite::themes.sample.brand')),
                ...(ThemeResolver::pluginOf($panel)?->panelLogos($panel) ?? ['light' => null, 'dark' => null]),
            ],
            'initials' => Str::upper(collect(preg_split('/\s+/', trim($userName)) ?: [])->filter()->take(2)->map(fn (string $w): string => Str::substr($w, 0, 1))->implode('')) ?: 'A',
            'date' => Str::ucfirst(now()->translatedFormat('l, j \\d\\e F')),
            'dateEn' => now()->format('l, j F'),
            'sampleUrl' => route('grafite.sample-background'),
            'canProcess' => ThemeImages::canProcess(),
            'limits' => ['background' => ThemeImages::BACKGROUND_MAX, 'logo' => ThemeImages::LOGO_MAX],
            'homeName' => __('filament-theme-grafite::themes.editor.background.home_page'),
            'strings' => __('filament-theme-grafite::themes.editor'),
            'sample' => __('filament-theme-grafite::themes.sample'),
            'locale' => app()->getLocale(),
        ];
    }

    /**
     * The editable state of a theme with the URLs the browser shows.
     *
     * @return array<string, mixed>
     */
    protected function stateFor(Theme $theme): array
    {
        $state = $theme->editable();

        if ($state['background'] !== null) {
            $state['background']['source'] = 'stored';
            $state['background']['url'] = Theme::url($state['background']['path']);

            if ($state['background']['dark'] !== null) {
                $state['background']['dark']['source'] = 'stored';
                $state['background']['dark']['url'] = Theme::url($state['background']['dark']['path']);
            }
        }

        foreach (['light', 'dark'] as $kind) {
            if ($state['logos'][$kind] !== null) {
                $state['logos'][$kind]['source'] = 'stored';
                $state['logos'][$kind]['url'] = Theme::url($state['logos'][$kind]['path']);
            }
        }

        return $state;
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function saveDraft(array $state): array
    {
        return $this->save($state, publish: false);
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function publish(array $state): array
    {
        return $this->save($state, publish: true);
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    protected function save(array $state, bool $publish): array
    {
        $this->skipRender();

        $theme = $this->record->fresh() ?? $this->record;
        abort_unless(Gate::allows('update', $theme), 403);

        $name = Str::limit(trim((string) ($state['name'] ?? '')), 60, '');

        if ($name === '') {
            Notification::make()->danger()->title(__('filament-theme-grafite::themes.editor.saved.name'))->send();

            return ['ok' => false];
        }

        $values = [
            'light' => ThemeValues::clean(is_array($state['light'] ?? null) ? $state['light'] : null, 'light'),
            'dark' => ThemeValues::clean(is_array($state['dark'] ?? null) ? $state['dark'] : null, 'dark'),
        ];

        try {
            $background = $this->background($theme, is_array($state['background'] ?? null) ? $state['background'] : null);
            $logos = $this->logos($theme, is_array($state['logos'] ?? null) ? $state['logos'] : []);
        } catch (InvalidArgumentException $e) {
            Notification::make()->danger()->title($this->uploadMessage($e->getMessage()))->send();

            return ['ok' => false];
        }

        $known = array_keys(ThemeResolver::make()->panels());
        $panels = array_values(array_intersect($known, array_map('strval', Arr::wrap($state['panels'] ?? []))));

        $data = [
            'name' => $name,
            'corners' => ThemeValues::corners($state['corners'] ?? null),
            'in_appearance' => (bool) ($state['in_appearance'] ?? false),
            'light' => $values['light'],
            'dark' => $values['dark'],
            'background' => $background,
            'logos' => $logos,
            'panels' => $panels,
        ];

        if ($publish) {
            $problems = ThemeChecks::problems($values, $background);

            if ($problems !== []) {
                Notification::make()
                    ->danger()
                    ->title(__('filament-theme-grafite::themes.editor.saved.refused'))
                    ->body(__('filament-theme-grafite::themes.editor.fix'))
                    ->send();

                // Nothing is written: the uploads stay where they are, for the next try.
                return ['ok' => false, 'problems' => $problems];
            }

            $theme->fill(Arr::except($data, ['panels']));
            $theme->status = Theme::PUBLISHED;
            $theme->draft = null;
            $theme->panels = null;
            $theme->updated_by = ThemeLibrary::userName();
            $theme->save();

            ThemeLibrary::assignPanels($theme, $panels);
            $theme->deleteUnusedFiles();

            $opens = ThemeLibrary::panelsUsing($theme);

            Notification::make()
                ->success()
                ->title(__('filament-theme-grafite::themes.editor.saved.published', ['name' => $theme->name]))
                ->body(trim(($opens === [] ? '' : trans_choice('filament-theme-grafite::themes.editor.saved.opens', count($opens), ['panels' => ThemeLibrary::join($opens)]).' ')
                    .__('filament-theme-grafite::themes.editor.saved.reload')))
                ->send();
        } else {
            $this->keep($theme, $data);

            Notification::make()
                ->success()
                ->title(__('filament-theme-grafite::themes.editor.saved.draft'))
                ->send();
        }

        $this->record = $theme->fresh() ?? $theme;
        $this->reset(['backgroundUpload', 'backgroundDarkUpload', 'logoLightUpload', 'logoDarkUpload']);

        return [
            'ok' => true,
            'status' => $this->record->status,
            'hasDraft' => $this->record->hasDraft(),
            'state' => $this->stateFor($this->record),
        ];
    }

    /**
     * Saves without publishing: in the columns of a theme that was never
     * published, aside in `draft` for a published one.
     *
     * @param  array<string, mixed>  $data
     */
    protected function keep(Theme $theme, array $data): Theme
    {
        if ($theme->isPublished()) {
            $theme->draft = $data;
        } else {
            $theme->fill($data);
        }

        $theme->updated_by = ThemeLibrary::userName();
        $theme->save();

        return $theme;
    }

    /**
     * @param  array<string, mixed>|null  $state
     * @return array<string, mixed>|null
     */
    protected function background(Theme $theme, ?array $state): ?array
    {
        if ($state === null) {
            return null;
        }

        $settings = [
            'where' => ($state['where'] ?? 'home') === 'all' ? 'all' : 'home',
            'login' => (bool) ($state['login'] ?? true),
            'veil' => [
                'light' => ThemeValues::veil($state['veil']['light'] ?? 0.6),
                'dark' => ThemeValues::veil($state['veil']['dark'] ?? 0.7),
            ],
        ];

        $source = $state['source'] ?? 'stored';

        if ($source === 'upload' && $this->backgroundUpload instanceof TemporaryUploadedFile) {
            $image = ThemeImages::storeBackground($theme, $this->backgroundUpload);
        } elseif ($source === 'sample') {
            $image = ['name' => __('filament-theme-grafite::themes.editor.background.sample_name')] + ThemeImages::storeSample($theme);
        } else {
            $image = $this->storedBackground($theme, $state, fn (array $b): ?array => $b);
        }

        if ($image === null) {
            return null;
        }

        return $image + $settings + ['dark' => $this->darkBackground($theme, is_array($state['dark'] ?? null) ? $state['dark'] : null)];
    }

    /**
     * The image of dark mode, when it has one of its own: a new upload, or one
     * the theme already keeps. Null uses the light image in both modes.
     *
     * @param  array<string, mixed>|null  $state
     * @return array{path: string, name: string, sample: ?string}|null
     */
    protected function darkBackground(Theme $theme, ?array $state): ?array
    {
        if ($state === null) {
            return null;
        }

        if (($state['source'] ?? 'stored') === 'upload' && $this->backgroundDarkUpload instanceof TemporaryUploadedFile) {
            return ThemeImages::storeBackground($theme, $this->backgroundDarkUpload);
        }

        return $this->storedBackground($theme, $state, fn (array $b): ?array => is_array($b['dark'] ?? null) ? $b['dark'] : null);
    }

    /**
     * A stored image, only by a path the theme already owns.
     *
     * @param  array<string, mixed>  $state
     * @param  Closure(array<string, mixed>): ?array<string, mixed>  $pick  where the image sits in a saved background
     * @return array{path: string, name: string, sample: ?string}|null
     */
    protected function storedBackground(Theme $theme, array $state, Closure $pick): ?array
    {
        $path = (string) ($state['path'] ?? '');

        if ($path === '' || ! in_array($path, $theme->files(), true)) {
            return null;
        }

        $known = collect([$theme->background, $theme->draft['background'] ?? null])
            ->filter(fn ($b): bool => is_array($b))
            ->map(fn (array $b): ?array => $pick($b))
            ->first(fn (?array $image): bool => is_array($image) && ($image['path'] ?? null) === $path);

        $sample = is_array($known) ? ($known['sample'] ?? null) : null;

        return [
            'path' => $path,
            'name' => (string) ($known['name'] ?? basename($path)),
            'sample' => is_string($sample) ? $sample : ThemeImages::sampleOfFile($path),
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array{light: ?array{path: string, name: string}, dark: ?array{path: string, name: string}}
     */
    protected function logos(Theme $theme, array $state): array
    {
        $out = ['light' => null, 'dark' => null];

        foreach (['light', 'dark'] as $kind) {
            $logo = $state[$kind] ?? null;

            if (! is_array($logo)) {
                continue;
            }

            $upload = $kind === 'light' ? $this->logoLightUpload : $this->logoDarkUpload;

            if (($logo['source'] ?? null) === 'upload' && $upload instanceof TemporaryUploadedFile) {
                $out[$kind] = ThemeImages::storeLogo($theme, $upload, $kind);

                continue;
            }

            $path = (string) ($logo['path'] ?? '');

            if ($path !== '' && in_array($path, $theme->files(), true)) {
                $out[$kind] = ['path' => $path, 'name' => (string) ($logo['name'] ?? basename($path))];
            }
        }

        return $out;
    }

    protected function uploadMessage(string $code): string
    {
        return match ($code) {
            'background-type' => __('filament-theme-grafite::themes.editor.background.bad_type'),
            'background-size' => __('filament-theme-grafite::themes.editor.background.too_big'),
            'logo-size' => __('filament-theme-grafite::themes.editor.logos.too_big'),
            'logo-svg' => __('filament-theme-grafite::themes.editor.logos.unsafe'),
            default => __('filament-theme-grafite::themes.editor.logos.bad_type'),
        };
    }

    public function deleteAction(): Action
    {
        return Action::make('delete')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading(fn (): string => __('filament-theme-grafite::themes.editor.delete.heading', ['name' => $this->record->name]))
            ->modalDescription(fn (): string => $this->deleteDescription())
            ->modalSubmitActionLabel(__('filament-theme-grafite::themes.editor.actions.delete'))
            ->visible(fn (): bool => Gate::allows('delete', $this->record))
            ->action(function (): void {
                $theme = $this->record;
                $moved = $theme->choices()->count();
                $name = $theme->name;

                $theme->panelThemes()->update(['theme_id' => null]);
                $theme->delete();
                ThemeResolver::make()->forget();

                Notification::make()
                    ->success()
                    ->title(__('filament-theme-grafite::themes.editor.delete.done', ['name' => $name]))
                    ->body($moved > 0 ? trans_choice('filament-theme-grafite::themes.editor.delete.moved', $moved, ['count' => $moved]) : null)
                    ->send();

                // The editor's script leaves the page, so it does not ask
                // "Leave without saving?" about a theme that is gone. Nothing
                // to draw again: the theme is gone and the page is leaving.
                $this->dispatch('grafite-theme-leave', url: ThemeResource::getUrl());
                $this->skipRender();
            });
    }

    protected function deleteDescription(): string
    {
        $theme = $this->record;
        $panels = ThemeLibrary::panelsUsing($theme);
        $people = $theme->choices()->count();
        $parts = [];

        if ($panels !== []) {
            $parts[] = trans_choice('filament-theme-grafite::themes.editor.delete.panels', count($panels), ['panels' => ThemeLibrary::join($panels)]);
        }

        if ($people > 0) {
            $parts[] = trans_choice('filament-theme-grafite::themes.editor.delete.people', $people, ['count' => $people]);
        }

        $parts[] = __('filament-theme-grafite::themes.editor.delete.final');

        return implode(' ', $parts);
    }

    public function leaveAction(): Action
    {
        return Action::make('leave')
            ->requiresConfirmation()
            ->color('primary')
            ->icon(null)
            ->modalIcon(null)
            ->modalHeading(__('filament-theme-grafite::themes.editor.leave.heading'))
            ->modalDescription(__('filament-theme-grafite::themes.editor.leave.description'))
            ->modalSubmitActionLabel(__('filament-theme-grafite::themes.editor.leave.leave'))
            ->modalCancelActionLabel(__('filament-theme-grafite::themes.editor.leave.stay'))
            ->action(function (array $arguments): void {
                $url = $arguments['url'] ?? null;

                // Only an address of this site: the argument comes from the browser.
                if (! is_string($url) || ! (str_starts_with($url, url('/').'/') || $url === url('/') || (str_starts_with($url, '/') && ! str_starts_with($url, '//')))) {
                    $url = ThemeResource::getUrl();
                }

                $this->dispatch('grafite-theme-leave', url: $url);
            });
    }
}
