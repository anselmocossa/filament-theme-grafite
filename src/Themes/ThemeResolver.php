<?php

namespace Filament\Grafite\Themes;

use Filament\Facades\Filament;
use Filament\Grafite\GrafitePlugin;
use Filament\Grafite\Models\PanelTheme;
use Filament\Grafite\Models\Theme;
use Filament\Grafite\Models\UserTheme;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/**
 * Which theme a person sees in a panel: their pick in Appearance when the
 * panel lets people pick and the theme is still published and offered,
 * otherwise the panel's own theme, otherwise the built-in Grafite.
 *
 * Bound as a scoped singleton, so the answer is worked out once per request.
 */
class ThemeResolver
{
    /**
     * @var array<string, array{theme: Theme, mode: ?string}>
     */
    protected array $resolved = [];

    /**
     * @var array<string, PanelTheme>
     */
    protected array $panelThemes = [];

    protected ?Theme $builtIn = null;

    public static function make(): self
    {
        return app(static::class);
    }

    /**
     * The panels that use Grafite themes, as id => [label, path].
     *
     * @return array<string, array{label: string, path: string}>
     */
    public function panels(): array
    {
        $panels = [];

        foreach (Filament::getPanels() as $panel) {
            $plugin = static::pluginOf($panel);

            if ($plugin === null || ! $plugin->hasThemes()) {
                continue;
            }

            $panels[$panel->getId()] = [
                'label' => $plugin->getThemesLabel() ?? Str::headline($panel->getId()),
                'path' => '/'.ltrim($panel->getPath(), '/'),
            ];
        }

        return $panels;
    }

    public static function pluginOf(Panel $panel): ?GrafitePlugin
    {
        try {
            if (! $panel->hasPlugin('grafite')) {
                return null;
            }

            $plugin = $panel->getPlugin('grafite');

            return $plugin instanceof GrafitePlugin ? $plugin : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function builtIn(): Theme
    {
        return $this->builtIn ??= Theme::builtIn();
    }

    public function panelTheme(string $panel): PanelTheme
    {
        return $this->panelThemes[$panel] ??= PanelTheme::for($panel);
    }

    /**
     * The theme a panel opens with: its own when published, else Grafite.
     */
    public function forPanel(string $panel): Theme
    {
        $theme = $this->panelTheme($panel)->theme;

        return $theme !== null && $theme->isPublished() ? $theme : $this->builtIn();
    }

    public function allowsChoice(string $panel): bool
    {
        return $this->panelTheme($panel)->user_choice;
    }

    /**
     * The themes a person can pick in Appearance in this panel: the panel's
     * own first, then Grafite and every published theme offered in Appearance.
     *
     * @return Collection<int, Theme>
     */
    public function options(string $panel): Collection
    {
        $own = $this->forPanel($panel);

        $others = Theme::query()
            ->published()
            ->where(fn ($query) => $query->where('in_appearance', true)->orWhere('built_in', true))
            ->whereKeyNot($own->getKey())
            ->orderByDesc('built_in')
            ->orderBy('name')
            ->get()
            ->filter(fn (Theme $theme): bool => $this->offersClassic($panel) || ! $theme->isClassic());

        return $others->prepend($own)->values();
    }

    /**
     * Whether the panel offers the built-in Clássico in Appearance
     * (GrafitePlugin::themes(classic: false) keeps it out).
     */
    public function offersClassic(string $panel): bool
    {
        try {
            return static::pluginOf(Filament::getPanel($panel))?->hasClassicTheme() ?? true;
        } catch (Throwable) {
            return true;
        }
    }

    public function choice(string $panel, ?Authenticatable $user): ?UserTheme
    {
        $key = static::userKey($user);

        if ($key === null) {
            return null;
        }

        return UserTheme::query()
            ->with('theme')
            ->where('user_type', $key[0])
            ->where('user_id', $key[1])
            ->where('panel', $panel)
            ->first();
    }

    /**
     * @return array{theme: Theme, mode: ?string}
     */
    public function current(string $panel, ?Authenticatable $user): array
    {
        $key = static::userKey($user);
        $cacheKey = $panel.'|'.($key === null ? '' : implode(':', $key));

        if (isset($this->resolved[$cacheKey])) {
            return $this->resolved[$cacheKey];
        }

        $theme = $this->forPanel($panel);
        $mode = null;

        if ($key !== null) {
            $choice = $this->choice($panel, $user);
            $picked = $this->allowsChoice($panel) ? $choice?->theme : null;

            $offered = $picked !== null && ($picked->in_appearance || $picked->built_in) && ($this->offersClassic($panel) || ! $picked->isClassic());

            if ($picked !== null && $picked->isPublished() && ($offered || $picked->is($theme))) {
                $theme = $picked;
            }

            // The mode is the person's own, whether or not the panel lets them pick a theme.
            $mode = in_array($choice?->mode, UserTheme::MODES, true) ? $choice->mode : null;
        }

        return $this->resolved[$cacheKey] = ['theme' => $theme, 'mode' => $mode];
    }

    /**
     * Saves a pick of Appearance. Picking the panel's own theme stores no
     * theme, so the person follows the panel if it changes later.
     */
    public function choose(string $panel, Authenticatable $user, ?int $themeId, ?string $mode): void
    {
        $key = static::userKey($user);

        if ($key === null) {
            return;
        }

        $own = $this->forPanel($panel);

        UserTheme::query()->updateOrCreate(
            ['user_type' => $key[0], 'user_id' => $key[1], 'panel' => $panel],
            [
                'theme_id' => $themeId === null || $themeId === $own->getKey() ? null : $themeId,
                'mode' => in_array($mode, UserTheme::MODES, true) ? $mode : null,
            ],
        );

        $this->forget();
    }

    public function forget(): void
    {
        $this->resolved = [];
        $this->panelThemes = [];
        $this->builtIn = null;
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    public static function userKey(?Authenticatable $user): ?array
    {
        if ($user === null) {
            return null;
        }

        $id = $user->getAuthIdentifier();

        if ($id === null) {
            return null;
        }

        return [$user instanceof Model ? $user->getMorphClass() : $user::class, (string) $id];
    }
}
