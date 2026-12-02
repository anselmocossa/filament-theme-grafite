<?php

namespace Filament\Grafite\Resources\Themes\Pages;

use Filament\Grafite\Models\Theme;
use Filament\Grafite\Resources\Themes\ThemeResource;
use Filament\Grafite\Resources\Themes\Widgets\PanelThemes;
use Filament\Grafite\Resources\Themes\Widgets\ThemeStats;
use Filament\Grafite\Themes\ThemeResolver;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class ListThemes extends ListRecords
{
    protected static string $resource = ThemeResource::class;

    public function mount(): void
    {
        // The built-in Grafite is always on the list, even if its row went.
        ThemeResolver::make()->builtIn();

        parent::mount();
    }

    public function getTitle(): string | Htmlable
    {
        return __('filament-theme-grafite::themes.list.title');
    }

    public function getSubheading(): string | Htmlable | null
    {
        return __('filament-theme-grafite::themes.list.subheading');
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            ThemeResource::getUrl() => (string) ThemeResource::getNavigationGroup(),
            __('filament-theme-grafite::themes.list.title'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            ThemeResource::newThemeAction()->icon('heroicon-m-plus'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ThemeStats::class,
            PanelThemes::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int | array
    {
        return 1;
    }

    public function getTabs(): array
    {
        $drafts = fn (Builder $query): Builder => $query->where(fn (Builder $q): Builder => $q->where('status', Theme::DRAFT)->orWhereNotNull('draft'));

        return [
            'all' => Tab::make(__('filament-theme-grafite::themes.list.tabs.all'))
                ->badge(Theme::query()->count()),
            'published' => Tab::make(__('filament-theme-grafite::themes.list.tabs.published'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', Theme::PUBLISHED))
                ->badge(Theme::query()->where('status', Theme::PUBLISHED)->count()),
            'drafts' => Tab::make(__('filament-theme-grafite::themes.list.tabs.drafts'))
                ->modifyQueryUsing($drafts)
                ->badge($drafts(Theme::query())->count()),
        ];
    }
}
