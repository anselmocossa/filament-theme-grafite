<?php

namespace Filament\Grafite\Resources\Themes\Widgets;

use Filament\Facades\Filament;
use Filament\Grafite\Models\PanelTheme;
use Filament\Grafite\Models\Theme;
use Filament\Grafite\Support\GrafitePermission;
use Filament\Grafite\Themes\ThemeLibrary;
use Filament\Grafite\Themes\ThemeResolver;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/**
 * Theme per panel: the theme each panel opens with, and whether its people
 * may switch it in Appearance. Changes apply at once.
 */
class PanelThemes extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected int | string | array $columnSpan = 'full';

    /**
     * @var array<string, array{label: string, path: string, theme: ?int, choice: bool}>|null
     */
    protected ?array $panels = null;

    /**
     * @return array<string, array{label: string, path: string, theme: ?int, choice: bool}>
     */
    protected function panels(): array
    {
        return $this->panels ??= ThemeLibrary::panels();
    }

    public function table(Table $table): Table
    {
        $canChange = GrafitePermission::check(Filament::auth()->user(), 'Update:Theme');

        return $table
            ->heading(__('filament-theme-grafite::themes.panels.heading'))
            ->description(__('filament-theme-grafite::themes.panels.description'))
            ->query(fn (): Builder => PanelTheme::query()->whereIn('panel', array_keys($this->panels())))
            ->defaultSort('id')
            ->paginated(false)
            ->columns([
                TextColumn::make('panel')
                    ->label(__('filament-theme-grafite::themes.panels.panel'))
                    ->weight('semibold')
                    ->formatStateUsing(fn (string $state): string => $this->panels()[$state]['label'] ?? $state)
                    ->description(fn (PanelTheme $record): string => $this->panels()[$record->panel]['path'] ?? ''),
                ViewColumn::make('thumb')
                    ->label(__('filament-theme-grafite::themes.panels.theme'))
                    ->view('filament-theme-grafite::themes.columns.panel-thumb'),
                SelectColumn::make('theme_id')
                    ->label('')
                    ->extraAttributes(['class' => 'g-panel-select'])
                    ->extraInputAttributes(['aria-label' => __('filament-theme-grafite::themes.panels.theme')])
                    ->options(fn (): array => $this->themeOptions())
                    ->disableOptionWhen(fn (string | int $value): bool => ! Theme::query()->whereKey($value)->published()->exists())
                    ->selectablePlaceholder(false)
                    ->getStateUsing(fn (PanelTheme $record): int => $record->theme_id ?? ThemeResolver::make()->builtIn()->getKey())
                    ->rules(['required', 'integer', Rule::exists('grafite_themes', 'id')->where('status', Theme::PUBLISHED)])
                    ->disabled(! $canChange)
                    ->afterStateUpdated(function (PanelTheme $record): void {
                        ThemeResolver::make()->forget();
                        $theme = ThemeResolver::make()->forPanel($record->panel);

                        Notification::make()
                            ->success()
                            ->title(__('filament-theme-grafite::themes.panels.changed', [
                                'panel' => $this->panels()[$record->panel]['label'] ?? $record->panel,
                                'theme' => $theme->name,
                            ]))
                            ->send();
                    }),
                ToggleColumn::make('user_choice')
                    ->label(__('filament-theme-grafite::themes.panels.choice'))
                    ->disabled(! $canChange)
                    ->afterStateUpdated(function (PanelTheme $record, bool $state): void {
                        ThemeResolver::make()->forget();

                        Notification::make()
                            ->success()
                            ->title(__($state ? 'filament-theme-grafite::themes.panels.choice_on' : 'filament-theme-grafite::themes.panels.choice_off', [
                                'panel' => $this->panels()[$record->panel]['label'] ?? $record->panel,
                            ]))
                            ->send();
                    }),
            ]);
    }

    /**
     * Every theme by name; drafts show but cannot be picked until published.
     *
     * @return array<int, string>
     */
    protected function themeOptions(): array
    {
        return Theme::query()
            ->orderByDesc('built_in')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Theme $theme): array => [
                $theme->getKey() => $theme->isPublished()
                    ? $theme->name
                    : __('filament-theme-grafite::themes.panels.draft_suffix', ['name' => $theme->name]),
            ])
            ->all();
    }
}
