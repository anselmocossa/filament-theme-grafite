<?php

namespace Filament\Grafite\Resources\Themes;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Grafite\GrafitePlugin;
use Filament\Grafite\Models\Theme;
use Filament\Grafite\Resources\Themes\Pages\EditTheme;
use Filament\Grafite\Resources\Themes\Pages\ListThemes;
use Filament\Grafite\Resources\Themes\Widgets\PanelThemes;
use Filament\Grafite\Resources\Themes\Widgets\ThemeStats;
use Filament\Grafite\Themes\ThemeLibrary;
use Filament\Grafite\Themes\ThemeResolver;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Throwable;
use UnitEnum;

/**
 * Settings > Themes: the list of themes, the theme each panel opens with,
 * and the editor of a theme.
 */
class ThemeResource extends Resource
{
    protected static ?string $model = Theme::class;

    protected static ?string $slug = 'themes';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $isGloballySearchable = false;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedSwatch;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return static::plugin()?->getThemesNavigationGroup() ?? __('filament-theme-grafite::themes.navigation.group');
    }

    public static function getNavigationSort(): ?int
    {
        return static::plugin()?->getThemesNavigationSort();
    }

    public static function getNavigationLabel(): string
    {
        return __('filament-theme-grafite::themes.navigation.label');
    }

    public static function getModelLabel(): string
    {
        return __('filament-theme-grafite::themes.model.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament-theme-grafite::themes.model.plural');
    }

    public static function plugin(): ?GrafitePlugin
    {
        try {
            return ThemeResolver::pluginOf(Filament::getCurrentOrDefaultPanel());
        } catch (Throwable) {
            return null;
        }
    }

    public static function table(Table $table): Table
    {
        $panels = null;
        $allPanels = function () use (&$panels): array {
            return $panels ??= ThemeLibrary::panels();
        };

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('choices'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('built_in')->orderBy('name'))
            ->columns([
                ViewColumn::make('name')
                    ->label(__('filament-theme-grafite::themes.list.columns.theme'))
                    ->view('filament-theme-grafite::themes.columns.theme')
                    ->searchable(),
                ViewColumn::make('colours')
                    ->label(__('filament-theme-grafite::themes.list.columns.colours'))
                    ->view('filament-theme-grafite::themes.columns.colours'),
                ViewColumn::make('panels')
                    ->label(__('filament-theme-grafite::themes.list.columns.panels'))
                    ->view('filament-theme-grafite::themes.columns.panels')
                    ->viewData(['panels' => $allPanels]),
                ViewColumn::make('status')
                    ->label(__('filament-theme-grafite::themes.list.columns.status'))
                    ->view('filament-theme-grafite::themes.columns.status'),
                TextColumn::make('choices_count')
                    ->label(__('filament-theme-grafite::themes.list.columns.people'))
                    ->numeric(),
                ViewColumn::make('updated_at')
                    ->label(__('filament-theme-grafite::themes.list.columns.updated'))
                    ->view('filament-theme-grafite::themes.columns.updated'),
            ])
            ->recordUrl(fn (Theme $record): ?string => (! $record->built_in && Gate::allows('update', $record)) ? EditTheme::getUrl(['record' => $record]) : null)
            ->recordAction(fn (Theme $record): ?string => $record->built_in ? 'duplicate' : null)
            ->recordActions([
                static::newThemeAction('duplicate')
                    ->label(__('filament-theme-grafite::themes.list.duplicate'))
                    ->link()
                    ->color('gray'),
                Action::make('edit')
                    ->label(__('filament-theme-grafite::themes.list.edit'))
                    ->link()
                    ->color('gray')
                    ->url(fn (Theme $record): string => EditTheme::getUrl(['record' => $record]))
                    ->visible(fn (Theme $record): bool => ! $record->built_in && Gate::allows('update', $record)),
            ])
            ->searchPlaceholder(__('filament-theme-grafite::themes.list.search'))
            ->emptyStateHeading(__('filament-theme-grafite::themes.list.empty'))
            ->paginated(false);
    }

    /**
     * "New theme" and a row's "Duplicate": a name and the theme to start
     * from, then the editor of the new draft.
     */
    public static function newThemeAction(string $name = 'newTheme'): Action
    {
        return Action::make($name)
            ->label(__('filament-theme-grafite::themes.new.button'))
            ->modalHeading(__('filament-theme-grafite::themes.new.heading'))
            ->modalDescription(__('filament-theme-grafite::themes.new.description'))
            ->modalSubmitActionLabel(__('filament-theme-grafite::themes.new.create'))
            ->modalWidth('lg')
            ->visible(fn (): bool => Gate::allows('create', Theme::class))
            ->fillForm(fn (?Theme $record): array => [
                'name' => ($record === null || $record->built_in) ? '' : __('filament-theme-grafite::themes.new.copy', ['name' => $record->name]),
                'base' => $record?->getKey() ?? ThemeResolver::make()->builtIn()->getKey(),
            ])
            ->schema([
                TextInput::make('name')
                    ->label(__('filament-theme-grafite::themes.new.name'))
                    ->required()
                    ->maxLength(40)
                    ->autocomplete(false)
                    ->validationMessages(['required' => __('filament-theme-grafite::themes.editor.saved.name')]),
                ViewField::make('base')
                    ->label(__('filament-theme-grafite::themes.new.base'))
                    ->view('filament-theme-grafite::themes.forms.base')
                    ->viewData(['themes' => fn (): array => Theme::query()->orderByDesc('built_in')->orderBy('name')->get()->all()])
                    ->required(),
            ])
            ->action(function (array $data, $livewire): void {
                $base = Theme::query()->find($data['base']) ?? ThemeResolver::make()->builtIn();
                $theme = ThemeLibrary::create($base, (string) $data['name']);

                Notification::make()
                    ->success()
                    ->title(__('filament-theme-grafite::themes.new.created', ['name' => $theme->name]))
                    ->send();

                $livewire->redirect(EditTheme::getUrl(['record' => $theme]));
            });
    }

    public static function getWidgets(): array
    {
        return [
            ThemeStats::class,
            PanelThemes::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListThemes::route('/'),
            'edit' => EditTheme::route('/{record}/edit'),
        ];
    }
}
