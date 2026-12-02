<?php

namespace Filament\Grafite\Livewire;

use Filament\Facades\Filament;
use Filament\Grafite\Models\Theme;
use Filament\Grafite\Models\UserTheme;
use Filament\Grafite\Themes\ThemeLibrary;
use Filament\Grafite\Themes\ThemeResolver;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Appearance, from the user menu: the theme and the mode of one person in one
 * panel. The theme is saved in the account. The mode is the browser's, as
 * with Filament's own switch, unless GrafitePlugin::themes(appearanceMode: true)
 * saves it in the account too. The theme part shows only when the panel lets
 * people choose and there is more than one theme to pick.
 */
class Appearance extends Component
{
    public string $panel = '';

    #[Locked]
    public bool $withMode = false;

    public function mount(): void
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $this->panel = (string) $panel?->getId();
        $this->withMode = $panel !== null && (bool) ThemeResolver::pluginOf($panel)?->hasAppearanceMode();
    }

    /**
     * Saves the pick, which the dialog already shows. The page reloads
     * afterwards when the theme changed (see the view).
     */
    public function save(int | string | null $theme, ?string $mode = null): bool
    {
        $user = Filament::auth()->user();
        $resolver = ThemeResolver::make();

        if ($user === null || ! array_key_exists($this->panel, $resolver->panels())) {
            return false;
        }

        $choice = $resolver->choice($this->panel, $user);
        $themeId = $choice?->theme_id;

        if ($resolver->allowsChoice($this->panel)) {
            $picked = is_numeric($theme) ? (int) $theme : null;
            $themeId = in_array($picked, $resolver->options($this->panel)->modelKeys(), true) ? $picked : null;
        }

        // Without appearanceMode the mode stays in the browser (the view writes it there): the saved one is left as it was.
        $mode = $this->withMode ? (in_array($mode, UserTheme::MODES, true) ? $mode : 'system') : $choice?->mode;

        $resolver->choose($this->panel, $user, $themeId, $mode);
        $resolver->forget();

        // The dialog already shows the pick (see the view); a new render here
        // would also work out the previews for the Livewire address, not the page's.
        $this->skipRender();

        return true;
    }

    public function render(): View
    {
        $resolver = ThemeResolver::make();
        $user = Filament::auth()->user();
        $current = $resolver->current($this->panel, $user);
        $own = $resolver->forPanel($this->panel);

        /** @var list<Theme> $options */
        $options = $resolver->allowsChoice($this->panel) ? $resolver->options($this->panel)->all() : [];

        $options = count($options) > 1 ? $options : [];
        $panel = Filament::getPanel($this->panel);
        $plugin = $panel === null ? null : ThemeResolver::pluginOf($panel);
        $previews = [];

        // What each theme looks like on this page, applied as soon as it is clicked.
        foreach ($plugin === null ? [] : $options as $option) {
            $previews[$option->getKey()] = $plugin->preview($panel, $option);
        }

        return view('filament-theme-grafite::appearance', [
            'options' => $options,
            'previews' => $previews,
            'own' => $own->getKey(),
            'selected' => $current['theme']->getKey(),
            'mode' => $this->withMode ? $current['mode'] : null,
            'withMode' => $this->withMode,
            'thumb' => fn (Theme $theme): string => ThemeLibrary::thumbStyle($theme),
        ]);
    }
}
