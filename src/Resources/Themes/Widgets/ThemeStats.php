<?php

namespace Filament\Grafite\Resources\Themes\Widgets;

use Filament\Facades\Filament;
use Filament\Grafite\Models\Theme;
use Filament\Grafite\Models\UserTheme;
use Filament\Grafite\Themes\ThemeLibrary;
use Filament\Grafite\Themes\ThemeResolver;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Published themes, panels and the themes they open with, and how many
 * people picked a theme of their own in Appearance.
 */
class ThemeStats extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    protected int | string | array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $published = Theme::query()->published()->orderByDesc('built_in')->orderBy('name')->pluck('name');
        $panels = ThemeLibrary::panels();
        $builtIn = ThemeResolver::make()->builtIn()->getKey();
        $inUse = collect($panels)->map(fn (array $panel): int => (int) ($panel['theme'] ?? $builtIn))->unique()->count();

        $chose = UserTheme::query()->whereNotNull('theme_id')->toBase()->select(['user_type', 'user_id'])->distinct()->get()->count();
        $total = $this->people();

        return [
            Stat::make(__('filament-theme-grafite::themes.stats.published'), $published->count())
                ->description($published->implode(', ')),
            Stat::make(__('filament-theme-grafite::themes.stats.panels'), count($panels))
                ->description(trans_choice('filament-theme-grafite::themes.stats.in_use', $inUse, ['count' => $inUse])),
            Stat::make(
                __('filament-theme-grafite::themes.stats.chose'),
                $total === null ? (string) $chose : new HtmlString(e((string) $chose).' <small>'.e(__('filament-theme-grafite::themes.stats.of', ['total' => $total])).'</small>'),
            )->description(__('filament-theme-grafite::themes.stats.people')),
        ];
    }

    /**
     * Everyone who can sign in to the panel, counted on its user model.
     */
    protected function people(): ?int
    {
        try {
            $provider = Filament::auth()->getProvider();

            if (! method_exists($provider, 'createModel')) {
                return null;
            }

            return $provider->createModel()->newQuery()->count();
        } catch (Throwable) {
            return null;
        }
    }
}
